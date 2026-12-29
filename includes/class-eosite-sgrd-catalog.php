<?php
/**
 * Product catalog, branded /go/ link cloaker, geo-routing, cookieless click stats, and link compliance auditor.
 *
 * @package Eosite_ShelfDeck_Affiliate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Eosite_Sgrd_Catalog
 */
class Eosite_Sgrd_Catalog {

	/**
	 * Supported storefront regions for optional 10-character ASIN routing.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function get_storefronts() {
		return array(
			'us' => array( 'label' => 'United States', 'host' => 'www.amazon.com', 'cur' => '$' ),
			'uk' => array( 'label' => 'United Kingdom', 'host' => 'www.amazon.co.uk', 'cur' => '£' ),
			'ca' => array( 'label' => 'Canada', 'host' => 'www.amazon.ca', 'cur' => 'CA$' ),
			'de' => array( 'label' => 'Germany', 'host' => 'www.amazon.de', 'cur' => '€' ),
			'fr' => array( 'label' => 'France', 'host' => 'www.amazon.fr', 'cur' => '€' ),
			'es' => array( 'label' => 'Spain', 'host' => 'www.amazon.es', 'cur' => '€' ),
			'au' => array( 'label' => 'Australia', 'host' => 'www.amazon.com.au', 'cur' => 'A$' ),
			'in' => array( 'label' => 'India', 'host' => 'www.amazon.in', 'cur' => '₹' ),
			'jp' => array( 'label' => 'Japan', 'host' => 'www.amazon.co.jp', 'cur' => '¥' ),
		);
	}

	/**
	 * Default configuration values.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings() {
		return array(
			'cloak_enabled'    => true,
			'cloak_prefix'     => 'go',
			'redirect_code'    => 307,
			'default_tag'      => '',
			'default_store'    => 'us',
			'geo_tags'         => array(),
			'auto_geo_locale'  => true,
			'show_disclosure'  => true,
			'disclosure_text'  => 'Disclosure: Some links on this page are affiliate links. We may earn a commission on qualifying purchases at no extra cost to you.',
			'default_cta'          => 'Check Current Price',
			'subtag_prefix'        => 'sgrd',
			'weekly_audit_enabled' => false,
			'audit_digest_email'   => '',
		);
	}

	/**
	 * Fetch settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings() {
		$saved = get_option( EOSITE_SGRD_OPT_CFG, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$merged = wp_parse_args( $saved, self::get_default_settings() );
		if ( ! is_array( $merged['geo_tags'] ) ) {
			$merged['geo_tags'] = array();
		}
		return $merged;
	}

	/**
	 * Sanitize incoming settings.
	 *
	 * @param array<string, mixed> $input Raw payload.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( $input ) {
		$in     = is_array( $input ) ? $input : array();
		$out    = self::get_default_settings();
		$stores = self::get_storefronts();

		$out['cloak_enabled']   = ! empty( $in['cloak_enabled'] );
		$prefix                 = isset( $in['cloak_prefix'] ) ? sanitize_key( (string) $in['cloak_prefix'] ) : 'go';
		$out['cloak_prefix']    = '' !== $prefix ? $prefix : 'go';
		$code                   = isset( $in['redirect_code'] ) ? absint( $in['redirect_code'] ) : 307;
		$out['redirect_code']   = in_array( $code, array( 301, 302, 307 ), true ) ? $code : 307;
		$out['default_tag']     = isset( $in['default_tag'] ) ? sanitize_text_field( trim( (string) $in['default_tag'] ) ) : '';
		$store                  = isset( $in['default_store'] ) ? sanitize_key( (string) $in['default_store'] ) : 'us';
		$out['default_store']   = isset( $stores[ $store ] ) ? $store : 'us';
		$out['auto_geo_locale'] = ! empty( $in['auto_geo_locale'] );
		$out['show_disclosure'] = ! empty( $in['show_disclosure'] );
		$out['disclosure_text'] = isset( $in['disclosure_text'] ) ? sanitize_text_field( (string) $in['disclosure_text'] ) : $out['disclosure_text'];
		$out['default_cta']     = isset( $in['default_cta'] ) ? sanitize_text_field( (string) $in['default_cta'] ) : $out['default_cta'];
		$sub                         = isset( $in['subtag_prefix'] ) ? sanitize_key( (string) $in['subtag_prefix'] ) : 'sgrd';
		$out['subtag_prefix']        = '' !== $sub ? $sub : 'sgrd';
		$out['weekly_audit_enabled'] = ! empty( $in['weekly_audit_enabled'] );
		$digest_email                = isset( $in['audit_digest_email'] ) ? sanitize_email( trim( (string) $in['audit_digest_email'] ) ) : '';
		$out['audit_digest_email']   = is_email( $digest_email ) ? $digest_email : '';

		$geo = array();
		if ( ! empty( $in['geo_tags'] ) && is_array( $in['geo_tags'] ) ) {
			foreach ( $in['geo_tags'] as $k => $v ) {
				$ck = sanitize_key( (string) $k );
				$cv = sanitize_text_field( trim( (string) $v ) );
				if ( isset( $stores[ $ck ] ) && '' !== $cv ) {
					$geo[ $ck ] = $cv;
				}
			}
		}
		$out['geo_tags'] = $geo;

		return $out;
	}

	/**
	 * Validate 10-character alphanumeric ASIN.
	 *
	 * @param string $raw Raw input.
	 * @return string
	 */
	public static function sanitize_asin( $raw ) {
		$clean = strtoupper( (string) preg_replace( '/[^A-Za-z0-9]/', '', trim( (string) $raw ) ) );
		return preg_match( '/^[A-Z0-9]{10}$/', $clean ) ? $clean : '';
	}

	/**
	 * Normalize a product catalog entry (supports custom retailer URL or ASIN).
	 *
	 * @param array<string, mixed> $item Raw product array.
	 * @return array<string, mixed>|null
	 */
	public static function normalize_product( $item ) {
		if ( ! is_array( $item ) ) {
			return null;
		}
		$stores       = self::get_storefronts();
		$asin         = self::sanitize_asin( isset( $item['asin'] ) ? (string) $item['asin'] : '' );
		$merchant_url = isset( $item['merchant_url'] ) ? esc_url_raw( trim( (string) $item['merchant_url'] ) ) : '';
		if ( '' !== $merchant_url && ! wp_http_validate_url( $merchant_url ) ) {
			$merchant_url = '';
		}
		$raw_slug = isset( $item['slug'] ) ? (string) $item['slug'] : ( '' !== $asin ? strtolower( $asin ) : '' );
		$slug     = sanitize_key( $raw_slug );
		if ( '' === $slug ) {
			return null;
		}
		$store = isset( $item['store'] ) ? sanitize_key( (string) $item['store'] ) : '';
		if ( '' !== $store && ! isset( $stores[ $store ] ) ) {
			$store = '';
		}

		return array(
			'slug'         => $slug,
			'asin'         => $asin,
			'merchant_url' => $merchant_url,
			'title'        => sanitize_text_field( (string) ( $item['title'] ?? '' ) ),
			'badge'        => sanitize_text_field( (string) ( $item['badge'] ?? '' ) ),
			'store'        => $store,
			'image'        => esc_url_raw( trim( (string) ( $item['image'] ?? '' ) ) ),
			'price'        => sanitize_text_field( (string) ( $item['price'] ?? '' ) ),
			'rating'       => sanitize_text_field( (string) ( $item['rating'] ?? '' ) ),
			'cta'          => sanitize_text_field( (string) ( $item['cta'] ?? '' ) ),
			'specs'        => sanitize_textarea_field( (string) ( $item['specs'] ?? '' ) ),
			'pros'         => sanitize_textarea_field( (string) ( $item['pros'] ?? '' ) ),
			'cons'         => sanitize_textarea_field( (string) ( $item['cons'] ?? '' ) ),
			'category'     => sanitize_text_field( (string) ( $item['category'] ?? 'General' ) ),
			'updated'      => gmdate( 'Y-m-d' ),
		);
	}

	/**
	 * Fetch normalized catalog keyed by lowercase slug.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_catalog() {
		$raw = get_option( EOSITE_SGRD_OPT_CATALOG, array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$out = array();
		foreach ( $raw as $k => $row ) {
			if ( is_array( $row ) && empty( $row['slug'] ) ) {
				$row['slug'] = (string) $k;
			}
			$norm = self::normalize_product( $row );
			if ( $norm ) {
				$out[ $norm['slug'] ] = $norm;
			}
		}
		return $out;
	}

	/**
	 * Resolve a product by slug OR ASIN.
	 *
	 * @param string $id Slug or ASIN.
	 * @return array<string, mixed>|null
	 */
	public static function find_product( $id ) {
		$catalog = self::get_catalog();
		$key     = sanitize_key( (string) $id );
		if ( isset( $catalog[ $key ] ) ) {
			return $catalog[ $key ];
		}
		$asin = self::sanitize_asin( (string) $id );
		if ( '' !== $asin ) {
			foreach ( $catalog as $item ) {
				if ( $item['asin'] === $asin ) {
					return $item;
				}
			}
		}
		return null;
	}

	/**
	 * Resolve storefront region via override, Accept-Language header, or default setting.
	 *
	 * @param string $preferred Explicit store override.
	 * @return string
	 */
	public static function resolve_store( $preferred = '' ) {
		$stores = self::get_storefronts();
		$cfg    = self::get_settings();
		$pref   = sanitize_key( (string) $preferred );
		if ( '' !== $pref && isset( $stores[ $pref ] ) ) {
			return $pref;
		}
		if ( ! empty( $cfg['auto_geo_locale'] ) && ! empty( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) {
			$lang = strtolower( sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) );
			$map  = array(
				'en-gb' => 'uk',
				'en-ca' => 'ca',
				'en-au' => 'au',
				'en-in' => 'in',
				'de'    => 'de',
				'fr'    => 'fr',
				'es'    => 'es',
				'ja'    => 'jp',
			);
			foreach ( $map as $needle => $code ) {
				if ( 0 === strpos( $lang, $needle ) && ! empty( $cfg['geo_tags'][ $code ] ) ) {
					return $code;
				}
			}
		}
		return isset( $stores[ $cfg['default_store'] ] ) ? $cfg['default_store'] : 'us';
	}

	/**
	 * Build the direct outbound destination URL for a product (custom merchant URL or geo-localized ASIN URL).
	 *
	 * @param array<string, mixed> $prod  Product array.
	 * @param string               $slot  Placement slot.
	 * @param string               $store Optional region override.
	 * @return string
	 */
	public static function build_destination_url( $prod, $slot = 'box', $store = '' ) {
		if ( ! empty( $prod['merchant_url'] ) ) {
			return (string) $prod['merchant_url'];
		}
		$asin = self::sanitize_asin( isset( $prod['asin'] ) ? (string) $prod['asin'] : '' );
		if ( '' === $asin ) {
			return '';
		}
		$cfg    = self::get_settings();
		$stores = self::get_storefronts();
		$region = self::resolve_store( '' !== $store ? $store : (string) ( $prod['store'] ?? '' ) );
		$host   = $stores[ $region ]['host'] ?? 'www.amazon.com';
		$base   = 'https://' . $host . '/dp/' . $asin . '/';

		$tag = ! empty( $cfg['geo_tags'][ $region ] ) ? (string) $cfg['geo_tags'][ $region ] : (string) $cfg['default_tag'];
		$args = array();
		if ( '' !== $tag ) {
			$args['tag'] = sanitize_text_field( $tag );
		}
		$prefix = sanitize_key( (string) $cfg['subtag_prefix'] );
		if ( '' !== $prefix ) {
			$args['ascsubtag'] = sprintf( '%s-%s', $prefix, sanitize_key( (string) $slot ) );
		}
		return empty( $args ) ? $base : add_query_arg( $args, $base );
	}

	/**
	 * Return either the branded cloaked link (/go/{slug}) or the direct outbound URL.
	 *
	 * @param array<string, mixed> $prod  Product array.
	 * @param string               $slot  Placement slot.
	 * @param string               $store Optional region override.
	 * @return string
	 */
	public static function get_public_url( $prod, $slot = 'box', $store = '' ) {
		$cfg = self::get_settings();
		if ( ! empty( $cfg['cloak_enabled'] ) && ! empty( $prod['slug'] ) ) {
			$prefix = sanitize_key( (string) $cfg['cloak_prefix'] );
			return home_url( '/' . ( $prefix ? $prefix : 'go' ) . '/' . rawurlencode( (string) $prod['slug'] ) . '/' );
		}
		return self::build_destination_url( $prod, $slot, $store );
	}

	/**
	 * Hook branded /go/{slug} link cloaker and weekly compliance audit cron.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_handle_cloaked_redirect' ), 1 );
		add_action( 'eosite_sgrd_weekly_audit', array( __CLASS__, 'run_scheduled_audit_digest' ) );
	}

	/**
	 * Synchronize weekly WP-Cron audit schedule with saved settings.
	 *
	 * @param array<string, mixed> $cfg Plugin settings.
	 */
	public static function sync_cron_schedule( $cfg ) {
		wp_clear_scheduled_hook( 'eosite_sgrd_weekly_audit' );
		if ( ! empty( $cfg['weekly_audit_enabled'] ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', 'eosite_sgrd_weekly_audit' );
		}
	}

	/**
	 * Execute weekly affiliate compliance & 404 thumbnail audit and send email digest when issues exist.
	 *
	 * @return array<string, mixed>
	 */
	public static function run_scheduled_audit_digest() {
		$report = self::run_health_audit( true );
		$cfg    = self::get_settings();
		$to     = ! empty( $cfg['audit_digest_email'] ) ? (string) $cfg['audit_digest_email'] : (string) get_option( 'admin_email', '' );
		$issues = is_array( $report['issues'] ?? null ) ? $report['issues'] : array();

		if ( ! empty( $issues ) && '' !== $to && is_email( $to ) ) {
			$site    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
			$subject = sprintf( '[EOSITE ShelfDeck] Weekly Affiliate Compliance Digest — %s (%d issue(s))', $site, count( $issues ) );
			$lines   = array(
				sprintf( 'Site: %s', home_url() ),
				sprintf( 'Scanned at: %s', (string) ( $report['scanned_at'] ?? '' ) ),
				sprintf( 'Posts scanned: %d | Links checked: %d | Broken thumbnails (4xx/5xx): %d | Issues: %d', absint( $report['posts_checked'] ?? 0 ), absint( $report['links_checked'] ?? 0 ), absint( $report['broken_images'] ?? 0 ), count( $issues ) ),
				'',
				'Top flagged items:',
			);
			foreach ( array_slice( $issues, 0, 20 ) as $iss ) {
				$lines[] = sprintf( '- [%s] %s — %s', strtoupper( (string) ( $iss['severity'] ?? 'medium' ) ), (string) ( $iss['target'] ?? '' ), (string) ( $iss['detail'] ?? '' ) );
			}
			$sent = (bool) wp_mail( $to, $subject, implode( "\n", $lines ) );
			if ( $sent ) {
				$report['digest_sent_at'] = gmdate( 'Y-m-d H:i:s' ) . ' UTC';
				update_option( EOSITE_SGRD_OPT_HEALTH, $report, false );
			}
		}

		return $report;
	}

	/**
	 * Format and neutralize a single RFC 4180 CSV cell against formula injection.
	 *
	 * @param mixed $value Raw cell value.
	 * @return string
	 */
	public static function format_csv_cell( $value ) {
		$str = (string) $value;
		if ( '' !== $str && in_array( $str[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$str = "'" . $str;
		}
		return '"' . str_replace( '"', '""', $str ) . '"';
	}

	/**
	 * Catalog columns used for CSV export/import.
	 *
	 * @return array<int, string>
	 */
	public static function get_csv_columns() {
		return array(
			'slug',
			'title',
			'merchant_url',
			'asin',
			'badge',
			'store',
			'image',
			'price',
			'rating',
			'cta',
			'specs',
			'pros',
			'cons',
			'category',
		);
	}

	/**
	 * Build a pure in-memory RFC 4180 CSV export of the affiliate catalog.
	 *
	 * @return string
	 */
	public static function build_catalog_csv() {
		$catalog = self::get_catalog();
		$cols    = self::get_csv_columns();
		$lines   = array();
		$lines[] = implode( ',', array_map( array( __CLASS__, 'format_csv_cell' ), $cols ) );

		foreach ( $catalog as $prod ) {
			$row = array();
			foreach ( $cols as $col ) {
				$row[] = (string) ( $prod[ $col ] ?? '' );
			}
			$lines[] = implode( ',', array_map( array( __CLASS__, 'format_csv_cell' ), $row ) );
		}

		return implode( "\r\n", $lines ) . "\r\n";
	}

	/**
	 * Export catalog as structured JSON payload.
	 *
	 * @return array<string, mixed>
	 */
	public static function export_catalog_json() {
		$catalog = array_values( self::get_catalog() );
		return array(
			'plugin'      => 'eosite-shelfdeck-affiliate',
			'version'     => EOSITE_SGRD_VERSION,
			'exported_at' => gmdate( 'c' ),
			'count'       => count( $catalog ),
			'catalog'     => $catalog,
		);
	}

	/**
	 * Split raw RFC 4180 CSV text into logical records cleanly (preserving quoted newlines, pure in-memory).
	 *
	 * @param string $csv_text Raw CSV payload.
	 * @return array<int, array<int, string|null>>
	 */
	public static function parse_csv_records( $csv_text ) {
		$text = (string) $csv_text;
		if ( 0 === strpos( $text, "\xEF\xBB\xBF" ) ) {
			$text = substr( $text, 3 );
		}
		$text = str_replace( array( "\r\n", "\r" ), "\n", trim( $text ) );
		if ( '' === $text ) {
			return array();
		}

		$records = array();
		$len     = strlen( $text );
		$in_q    = false;
		$start   = 0;

		for ( $i = 0; $i < $len; $i++ ) {
			$ch = $text[ $i ];
			if ( '"' === $ch ) {
				if ( $in_q && ( $i + 1 ) < $len && '"' === $text[ $i + 1 ] ) {
					++$i;
					continue;
				}
				$in_q = ! $in_q;
			} elseif ( "\n" === $ch && ! $in_q ) {
				$line = substr( $text, $start, $i - $start );
				if ( '' !== trim( $line ) ) {
					$records[] = str_getcsv( $line );
				}
				$start = $i + 1;
			}
		}

		if ( $start < $len ) {
			$tail = substr( $text, $start );
			if ( '' !== trim( $tail ) ) {
				$records[] = str_getcsv( $tail );
			}
		}

		return $records;
	}

	/**
	 * Bulk import catalog items from raw CSV text using str_getcsv() in memory.
	 *
	 * @param string $csv_text Raw CSV content with header row.
	 * @param bool   $replace  Whether to replace existing catalog instead of merging.
	 * @return array<string, mixed>
	 */
	public static function import_catalog_csv( $csv_text, $replace = false ) {
		$records = self::parse_csv_records( $csv_text );
		if ( count( $records ) < 2 ) {
			return array(
				'ok'       => false,
				'imported' => 0,
				'skipped'  => 0,
				'message'  => __( 'CSV must include a header row and at least one product row.', 'eosite-shelfdeck-affiliate' ),
			);
		}

		$header_raw = array_shift( $records );
		$headers    = array();
		foreach ( $header_raw as $idx => $col ) {
			$headers[ $idx ] = sanitize_key( str_replace( ' ', '_', strtolower( trim( (string) $col ) ) ) );
		}

		$catalog  = $replace ? array() : self::get_catalog();
		$imported = 0;
		$skipped  = 0;

		foreach ( $records as $row ) {
			$item = array();
			foreach ( $headers as $idx => $key ) {
				if ( '' !== $key && isset( $row[ $idx ] ) ) {
					$val = (string) $row[ $idx ];
					if ( strlen( $val ) > 1 && "'" === $val[0] && in_array( $val[1], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
						$val = substr( $val, 1 );
					}
					$item[ $key ] = $val;
				}
			}
			$norm = self::normalize_product( $item );
			if ( ! $norm || ( '' === $norm['merchant_url'] && '' === $norm['asin'] ) ) {
				++$skipped;
				continue;
			}
			$catalog[ $norm['slug'] ] = $norm;
			++$imported;
		}

		update_option( EOSITE_SGRD_OPT_CATALOG, $catalog, false );

		return array(
			'ok'       => $imported > 0,
			'imported' => $imported,
			'skipped'  => $skipped,
			'count'    => count( $catalog ),
			'message'  => sprintf(
				/* translators: 1: imported count, 2: skipped count */
				__( 'Imported %1$d product(s) (%2$d skipped).', 'eosite-shelfdeck-affiliate' ),
				$imported,
				$skipped
			),
		);
	}

	/**
	 * Match a request path against the configured cloak prefix and return matched product slug or empty string.
	 *
	 * @param string $request_uri Request path.
	 * @return string
	 */
	public static function parse_cloaked_slug( $request_uri ) {
		$cfg = self::get_settings();
		if ( empty( $cfg['cloak_enabled'] ) ) {
			return '';
		}
		$prefix = sanitize_key( (string) $cfg['cloak_prefix'] );
		if ( '' === $prefix ) {
			$prefix = 'go';
		}
		$path = trim( (string) wp_parse_url( (string) $request_uri, PHP_URL_PATH ), '/' );
		if ( preg_match( '#^' . preg_quote( $prefix, '#' ) . '/([a-z0-9_\-]+)/?$#i', $path, $m ) ) {
			return sanitize_key( $m[1] );
		}
		return '';
	}

	/**
	 * Intercept /go/{slug} requests, record a cookieless click, emit noindex headers, and redirect.
	 */
	public static function maybe_handle_cloaked_redirect() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$slug = self::parse_cloaked_slug( $uri );
		if ( '' === $slug ) {
			return;
		}
		$prod = self::find_product( $slug );
		if ( ! $prod ) {
			return;
		}
		$dest = self::build_destination_url( $prod, 'cloak', '' );
		if ( '' === $dest || ! wp_http_validate_url( $dest ) ) {
			return;
		}

		self::record_click( $prod['slug'], 'cloak' );
		$cfg  = self::get_settings();
		$code = in_array( (int) $cfg['redirect_code'], array( 301, 302, 307 ), true ) ? (int) $cfg['redirect_code'] : 307;

		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
			header( 'Cache-Control: no-store, private', true );
		}
		wp_redirect( $dest, $code ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Intentional outbound affiliate merchant redirect validated via wp_http_validate_url().
		exit;
	}

	/**
	 * Increment zero-cookie daily aggregate click counter (capped to last 90 days, zero PII).
	 *
	 * @param string $product_slug Product slug or ASIN.
	 * @param string $slot         Placement slot (box, picks, compare, verdict, cloak).
	 */
	public static function record_click( $product_slug, $slot = 'box' ) {
		$slug = sanitize_key( (string) $product_slug );
		$sl   = sanitize_key( (string) $slot );
		if ( '' === $slug ) {
			return;
		}
		if ( '' === $sl ) {
			$sl = 'box';
		}
		$stats = get_option( EOSITE_SGRD_OPT_CLICKS, array() );
		if ( ! is_array( $stats ) ) {
			$stats = array();
		}
		$today = gmdate( 'Y-m-d' );
		if ( ! isset( $stats[ $today ] ) || ! is_array( $stats[ $today ] ) ) {
			$stats[ $today ] = array();
		}
		$bucket                     = $slug . '|' . $sl;
		$stats[ $today ][ $bucket ] = (int) ( $stats[ $today ][ $bucket ] ?? 0 ) + 1;

		krsort( $stats );
		$stats = array_slice( $stats, 0, 90, true );
		update_option( EOSITE_SGRD_OPT_CLICKS, $stats, false );
	}

	/**
	 * Summarize last 30 days cookieless click telemetry by product & slot.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_click_summary() {
		$stats      = get_option( EOSITE_SGRD_OPT_CLICKS, array() );
		$cutoff     = gmdate( 'Y-m-d', time() - ( 30 * DAY_IN_SECONDS ) );
		$total      = 0;
		$by_product = array();
		$by_slot    = array();

		if ( is_array( $stats ) ) {
			foreach ( $stats as $date => $buckets ) {
				if ( (string) $date < $cutoff || ! is_array( $buckets ) ) {
					continue;
				}
				foreach ( $buckets as $key => $cnt ) {
					$n      = absint( $cnt );
					$parts  = explode( '|', (string) $key, 2 );
					$p_slug = $parts[0] ?? 'unknown';
					$slot   = $parts[1] ?? 'box';
					$total += $n;

					$by_product[ $p_slug ] = ( $by_product[ $p_slug ] ?? 0 ) + $n;
					$by_slot[ $slot ]      = ( $by_slot[ $slot ] ?? 0 ) + $n;
				}
			}
		}

		arsort( $by_product );
		arsort( $by_slot );

		return array(
			'total_30d'  => $total,
			'by_product' => array_slice( $by_product, 0, 12, true ),
			'by_slot'    => array_slice( $by_slot, 0, 8, true ),
		);
	}

	/**
	 * Scan published posts and catalog items for affiliate link compliance and optional image health.
	 *
	 * @param bool $probe_images Whether to send wp_safe_remote_head() to catalog image URLs.
	 * @return array<string, mixed>
	 */
	public static function run_health_audit( $probe_images = false ) {
		$catalog = self::get_catalog();
		$posts   = get_posts(
			array(
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'no_found_rows'  => true,
			)
		);

		$issues        = array();
		$links_checked = 0;
		$healthy_links = 0;
		$broken_images = 0;

		foreach ( (array) $posts as $post ) {
			$content = (string) ( $post->post_content ?? '' );

			if ( preg_match_all( '/<a\b[^>]*href=["\'](https?:\/\/(?:www\.)?(?:amazon\.[a-z.]{2,6}|amzn\.to)\/[^"\']+)["\'][^>]*>/i', $content, $matches, PREG_SET_ORDER ) ) {
				foreach ( $matches as $m ) {
					++$links_checked;
					$has_sponsored = false !== stripos( $m[0], 'sponsored' );
					if ( ! $has_sponsored ) {
						$issues[] = array(
							'post_id'  => (int) $post->ID,
							'severity' => 'medium',
							'target'   => $m[1],
							'detail'   => __( 'Affiliate link lacks rel="sponsored" disclosure attribute.', 'eosite-shelfdeck-affiliate' ),
						);
					} else {
						++$healthy_links;
					}
				}
			}

			if ( preg_match_all( '/\[eosite_sgrd_[a-z_]+[^\]]*(?:id|ids)=["\']([^"\']+)["\']/', $content, $sc ) ) {
				foreach ( $sc[1] as $list ) {
					foreach ( array_filter( array_map( 'trim', explode( ',', $list ) ) ) as $ref ) {
						++$links_checked;
						if ( ! self::find_product( $ref ) ) {
							$issues[] = array(
								'post_id'  => (int) $post->ID,
								'severity' => 'high',
								'target'   => $ref,
								'detail'   => __( 'Shortcode references a product slug/ASIN not found in ShelfDeck Catalog.', 'eosite-shelfdeck-affiliate' ),
							);
						} else {
							++$healthy_links;
						}
					}
				}
			}
		}

		foreach ( $catalog as $slug => $item ) {
			if ( '' === $item['image'] ) {
				$issues[] = array(
					'post_id'  => 0,
					'severity' => 'low',
					'target'   => $slug,
					'detail'   => __( 'Catalog item has no product thumbnail URL set.', 'eosite-shelfdeck-affiliate' ),
				);
			} elseif ( $probe_images && wp_http_validate_url( $item['image'] ) ) {
				$resp = wp_safe_remote_head(
					$item['image'],
					array(
						'timeout'     => 5,
						'redirection' => 2,
					)
				);
				$code = is_wp_error( $resp ) ? 0 : (int) wp_remote_retrieve_response_code( $resp );
				if ( $code < 200 || $code >= 400 ) {
					++$broken_images;
					$issues[] = array(
						'post_id'  => 0,
						'severity' => 'high',
						'target'   => $slug,
						/* translators: %d: HTTP status code */
						'detail'   => sprintf( __( 'Catalog product image returned HTTP %d.', 'eosite-shelfdeck-affiliate' ), $code ),
					);
				}
			}
		}

		$report = array(
			'scanned_at'    => gmdate( 'Y-m-d H:i:s' ) . ' UTC',
			'posts_checked' => count( (array) $posts ),
			'links_checked' => $links_checked,
			'healthy_links' => $healthy_links,
			'broken_images' => $broken_images,
			'issues'        => array_slice( $issues, 0, 80 ),
		);
		update_option( EOSITE_SGRD_OPT_HEALTH, $report, false );
		return $report;
	}
}
