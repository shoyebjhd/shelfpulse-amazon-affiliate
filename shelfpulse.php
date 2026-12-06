<?php
/**
 * Plugin Name:       ShelfPulse
 * Plugin URI:        https://eosite.com/open-source/
 * Description:       Open-source AAWP & Lasso alternative: build Amazon affiliate product boxes, comparison tables, buyer verdicts, geo-localized links, ASIN & CDN health audits, and zero-cookie click telemetry with zero PA-API keys required.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Abdullah Al Shoyeb
 * Author URI:        https://eosite.com/about/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       shelfpulse
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SHELFPULSE_VERSION', '1.0.0' );
define( 'SHELFPULSE_PATH', plugin_dir_path( __FILE__ ) );
define( 'SHELFPULSE_URL', plugin_dir_url( __FILE__ ) );
define( 'SHELFPULSE_BASENAME', plugin_basename( __FILE__ ) );
define( 'SHELFPULSE_OPT_SETTINGS', 'shelfpulse_settings' );
define( 'SHELFPULSE_OPT_CATALOG', 'shelfpulse_catalog' );
define( 'SHELFPULSE_OPT_HEALTH', 'shelfpulse_health_report' );

require_once SHELFPULSE_PATH . 'includes/class-shelfpulse-telemetry.php';
require_once SHELFPULSE_PATH . 'includes/class-shelfpulse-health.php';
require_once SHELFPULSE_PATH . 'includes/class-shelfpulse-shortcodes.php';
require_once SHELFPULSE_PATH . 'includes/class-shelfpulse-admin.php';

/**
 * Retrieve Amazon storefront host map keyed by 2-letter region code.
 *
 * @return array<string, array<string, string>>
 */
function shelfpulse_get_storefronts() {
	return array(
		'us' => array(
			'label' => 'United States',
			'host'  => 'www.amazon.com',
			'cur'   => '$',
		),
		'uk' => array(
			'label' => 'United Kingdom',
			'host'  => 'www.amazon.co.uk',
			'cur'   => '£',
		),
		'ca' => array(
			'label' => 'Canada',
			'host'  => 'www.amazon.ca',
			'cur'   => 'CA$',
		),
		'de' => array(
			'label' => 'Germany',
			'host'  => 'www.amazon.de',
			'cur'   => '€',
		),
		'fr' => array(
			'label' => 'France',
			'host'  => 'www.amazon.fr',
			'cur'   => '€',
		),
		'es' => array(
			'label' => 'Spain',
			'host'  => 'www.amazon.es',
			'cur'   => '€',
		),
		'au' => array(
			'label' => 'Australia',
			'host'  => 'www.amazon.com.au',
			'cur'   => 'A$',
		),
		'in' => array(
			'label' => 'India',
			'host'  => 'www.amazon.in',
			'cur'   => '₹',
		),
		'jp' => array(
			'label' => 'Japan',
			'host'  => 'www.amazon.co.jp',
			'cur'   => '¥',
		),
	);
}

/**
 * Retrieve plugin settings merged with defaults.
 *
 * @return array<string, mixed>
 */
function shelfpulse_get_settings() {
	$defaults = array(
		'default_tag'       => '',
		'default_store'     => 'us',
		'geo_tags'          => array(),
		'auto_geo_locale'   => 1,
		'auto_tag_content'  => 1,
		'weekly_asin_cron'  => 1,
		'check_cdn_images'  => 0,
		'disclosure_text'   => 'Disclosure: As an Amazon Associate we earn from qualifying purchases at no extra cost to you.',
		'show_disclosure'   => 1,
		'default_cta'       => 'Check Price on Amazon',
		'subtag_prefix'     => 'sp',
	);

	$saved = get_option( SHELFPULSE_OPT_SETTINGS, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	$merged = wp_parse_args( $saved, $defaults );
	if ( ! is_array( $merged['geo_tags'] ) ) {
		$merged['geo_tags'] = array();
	}
	return $merged;
}

/**
 * Retrieve stored affiliate product catalog indexed by sanitized uppercase ASIN.
 *
 * @return array<string, array<string, mixed>>
 */
function shelfpulse_get_catalog() {
	$raw = get_option( SHELFPULSE_OPT_CATALOG, array() );
	if ( ! is_array( $raw ) ) {
		return array();
	}
	$clean = array();
	foreach ( $raw as $key => $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$asin = shelfpulse_sanitize_asin( isset( $item['asin'] ) ? (string) $item['asin'] : (string) $key );
		if ( '' === $asin ) {
			continue;
		}
		$clean[ $asin ] = shelfpulse_normalize_product( $item );
	}
	return $clean;
}

/**
 * Validate and normalize a 10-character Amazon ASIN.
 *
 * @param string $raw Raw input string.
 * @return string Uppercase 10-char ASIN or empty string if invalid.
 */
function shelfpulse_sanitize_asin( $raw ) {
	$clean = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', trim( (string) $raw ) ) );
	return preg_match( '/^[A-Z0-9]{10}$/', $clean ) ? $clean : '';
}

/**
 * Normalize a product record structure cleanly.
 *
 * @param array<string, mixed> $item Raw product array.
 * @return array<string, mixed>
 */
function shelfpulse_normalize_product( $item ) {
	$stores = shelfpulse_get_storefronts();
	$store  = isset( $item['store'] ) ? strtolower( sanitize_key( (string) $item['store'] ) ) : 'us';
	if ( ! isset( $stores[ $store ] ) ) {
		$store = 'us';
	}

	return array(
		'asin'     => shelfpulse_sanitize_asin( isset( $item['asin'] ) ? (string) $item['asin'] : '' ),
		'title'    => sanitize_text_field( (string) ( $item['title'] ?? '' ) ),
		'badge'    => sanitize_text_field( (string) ( $item['badge'] ?? '' ) ),
		'store'    => $store,
		'image'    => esc_url_raw( (string) ( $item['image'] ?? '' ) ),
		'price'    => sanitize_text_field( (string) ( $item['price'] ?? '' ) ),
		'rating'   => sanitize_text_field( (string) ( $item['rating'] ?? '' ) ),
		'cta'      => sanitize_text_field( (string) ( $item['cta'] ?? '' ) ),
		'specs'    => sanitize_textarea_field( (string) ( $item['specs'] ?? '' ) ),
		'pros'     => sanitize_textarea_field( (string) ( $item['pros'] ?? '' ) ),
		'cons'     => sanitize_textarea_field( (string) ( $item['cons'] ?? '' ) ),
		'category' => sanitize_text_field( (string) ( $item['category'] ?? 'General' ) ),
		'updated'  => sanitize_text_field( (string) ( $item['updated'] ?? gmdate( 'Y-m-d' ) ) ),
	);
}

/**
 * Resolve best storefront code based on explicit override, Geo locale header, or plugin default.
 *
 * @param string $preferred Explicit store override.
 * @return string
 */
function shelfpulse_resolve_store( $preferred = '' ) {
	$stores   = shelfpulse_get_storefronts();
	$settings = shelfpulse_get_settings();
	$pref     = strtolower( trim( (string) $preferred ) );

	if ( '' !== $pref && isset( $stores[ $pref ] ) ) {
		return $pref;
	}

	if ( ! empty( $settings['auto_geo_locale'] ) && ! empty( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) {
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
			if ( 0 === strpos( $lang, $needle ) && ! empty( $settings['geo_tags'][ $code ] ) ) {
				return $code;
			}
		}
	}

	$def = strtolower( (string) ( $settings['default_store'] ?? 'us' ) );
	return isset( $stores[ $def ] ) ? $def : 'us';
}

/**
 * Build canonical Amazon /dp/{ASIN} affiliate URL with Store Tag and ascsubtag attribution.
 *
 * @param string $asin  10-character Amazon ASIN.
 * @param string $slot  Placement context (box, picks, compare, verdict, bom).
 * @param string $store Optional region code override.
 * @return string
 */
function shelfpulse_build_url( $asin, $slot = 'box', $store = '' ) {
	$clean_asin = shelfpulse_sanitize_asin( $asin );
	if ( '' === $clean_asin ) {
		return '';
	}

	$settings   = shelfpulse_get_settings();
	$stores     = shelfpulse_get_storefronts();
	$region     = shelfpulse_resolve_store( $store );
	$host       = $stores[ $region ]['host'] ?? 'www.amazon.com';
	$base_url   = 'https://' . $host . '/dp/' . $clean_asin . '/';

	$tag = '';
	if ( ! empty( $settings['geo_tags'][ $region ] ) ) {
		$tag = trim( (string) $settings['geo_tags'][ $region ] );
	}
	if ( '' === $tag ) {
		$tag = trim( (string) ( $settings['default_tag'] ?? '' ) );
	}

	$args = array();
	if ( '' !== $tag ) {
		$args['tag'] = sanitize_text_field( $tag );
	}

	$post_id = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
	$prefix  = sanitize_key( (string) ( $settings['subtag_prefix'] ?? 'sp' ) );
	$slot_id = sanitize_key( (string) $slot );
	if ( '' !== $prefix ) {
		$args['ascsubtag'] = sprintf( '%s-%s-%d', $prefix, $slot_id ? $slot_id : 'box', $post_id );
	}

	return empty( $args ) ? $base_url : add_query_arg( $args, $base_url );
}

/**
 * Register weekly cron schedule and database schema on plugin activation.
 */
function shelfpulse_activate() {
	ShelfPulse_Telemetry::create_table();
	if ( false === get_option( SHELFPULSE_OPT_SETTINGS, false ) ) {
		add_option( SHELFPULSE_OPT_SETTINGS, shelfpulse_get_settings(), '', 'no' );
	}
	if ( ! wp_next_scheduled( 'shelfpulse_weekly_health_cron' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', 'shelfpulse_weekly_health_cron' );
	}
}
register_activation_hook( __FILE__, 'shelfpulse_activate' );

/**
 * Clear cron schedule on deactivation cleanly.
 */
function shelfpulse_deactivate() {
	wp_clear_scheduled_hook( 'shelfpulse_weekly_health_cron' );
}
register_deactivation_hook( __FILE__, 'shelfpulse_deactivate' );

/**
 * Register Weekly schedule interval fallback cleanly and wire cron callback.
 */
add_filter(
	'cron_schedules',
	function ( $schedules ) {
		if ( ! isset( $schedules['weekly'] ) ) {
			$schedules['weekly'] = array(
				'interval' => WEEK_IN_SECONDS,
				'display'  => __( 'Once Weekly', 'shelfpulse' ),
			);
		}
		return $schedules;
	}
);

add_action(
	'shelfpulse_weekly_health_cron',
	function () {
		$settings = shelfpulse_get_settings();
		if ( ! empty( $settings['weekly_asin_cron'] ) ) {
			ShelfPulse_Health::run_scan( ! empty( $settings['check_cdn_images'] ) );
		}
	}
);

/**
 * Add direct Studio link in Plugins list.
 *
 * @param array<int, string> $links Plugin action links.
 * @return array<int, string>
 */
function shelfpulse_action_links( $links ) {
	array_unshift(
		$links,
		sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=shelfpulse' ) ),
			esc_html__( 'Affiliate Studio', 'shelfpulse' )
		)
	);
	return $links;
}
add_filter( 'plugin_action_links_' . SHELFPULSE_BASENAME, 'shelfpulse_action_links' );

ShelfPulse_Telemetry::init();
ShelfPulse_Shortcodes::init();
if ( is_admin() ) {
	ShelfPulse_Admin::init();
}
