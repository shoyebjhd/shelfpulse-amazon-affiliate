<?php
/**
 * ShelfPulse Admin Studio Controller & AJAX Handlers
 *
 * @package ShelfPulse
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ShelfPulse_Admin {

	/**
	 * Register WP-Admin menu, scripts, and AJAX endpoints.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_ajax_shelfpulse_save_settings', array( __CLASS__, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_shelfpulse_save_product', array( __CLASS__, 'ajax_save_product' ) );
		add_action( 'wp_ajax_shelfpulse_delete_product', array( __CLASS__, 'ajax_delete_product' ) );
		add_action( 'wp_ajax_shelfpulse_seed_demo', array( __CLASS__, 'ajax_seed_demo' ) );
		add_action( 'wp_ajax_shelfpulse_import_json', array( __CLASS__, 'ajax_import_json' ) );
		add_action( 'wp_ajax_shelfpulse_run_health', array( __CLASS__, 'ajax_run_health' ) );
		add_action( 'wp_ajax_shelfpulse_repair_post', array( __CLASS__, 'ajax_repair_post' ) );
	}

	/**
	 * Add top-level ShelfPulse Studio admin page.
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'ShelfPulse', 'shelfpulse' ),
			__( 'ShelfPulse', 'shelfpulse' ),
			'manage_options',
			'shelfpulse',
			array( __CLASS__, 'render_page' ),
			'dashicons-cart',
			64
		);
	}

	/**
	 * Enqueue Studio CSS and JS cleanly on ShelfPulse screen only.
	 *
	 * @param string $hook Current admin hook suffix.
	 */
	public static function enqueue_assets( $hook ) {
		if ( 'toplevel_page_shelfpulse' !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'shelfpulse-admin',
			SHELFPULSE_URL . 'assets/admin.css',
			array(),
			SHELFPULSE_VERSION
		);
		wp_enqueue_style(
			'shelfpulse-front-preview',
			SHELFPULSE_URL . 'assets/front.css',
			array(),
			SHELFPULSE_VERSION
		);
		wp_enqueue_script(
			'shelfpulse-admin',
			SHELFPULSE_URL . 'assets/admin.js',
			array(),
			SHELFPULSE_VERSION,
			true
		);
		wp_localize_script(
			'shelfpulse-admin',
			'ShelfPulseAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'shelfpulse_nonce' ),
				'catalog' => array_values( shelfpulse_get_catalog() ),
			)
		);
	}

	/**
	 * AJAX: Save global Amazon tags, geo map, and automation toggles.
	 */
	public static function ajax_save_settings() {
		check_ajax_referer( 'shelfpulse_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'shelfpulse' ) ), 403 );
		}
		$raw = wp_unslash( $_POST );

		$stores   = shelfpulse_get_storefronts();
		$geo_tags = array();
		if ( isset( $raw['geo_tags'] ) && is_array( $raw['geo_tags'] ) ) {
			foreach ( $stores as $code => $meta ) {
				$val = isset( $raw['geo_tags'][ $code ] ) ? trim( sanitize_text_field( (string) $raw['geo_tags'][ $code ] ) ) : '';
				if ( '' !== $val ) {
					$geo_tags[ $code ] = $val;
				}
			}
		}

		$default_store = isset( $raw['default_store'] ) ? strtolower( sanitize_key( (string) $raw['default_store'] ) ) : 'us';
		if ( ! isset( $stores[ $default_store ] ) ) {
			$default_store = 'us';
		}

		$clean = array(
			'default_tag'      => trim( sanitize_text_field( (string) ( $raw['default_tag'] ?? '' ) ) ),
			'default_store'    => $default_store,
			'geo_tags'         => $geo_tags,
			'auto_geo_locale'  => ! empty( $raw['auto_geo_locale'] ) ? 1 : 0,
			'auto_tag_content' => ! empty( $raw['auto_tag_content'] ) ? 1 : 0,
			'weekly_asin_cron' => ! empty( $raw['weekly_asin_cron'] ) ? 1 : 0,
			'check_cdn_images' => ! empty( $raw['check_cdn_images'] ) ? 1 : 0,
			'show_disclosure'  => ! empty( $raw['show_disclosure'] ) ? 1 : 0,
			'disclosure_text'  => sanitize_text_field( (string) ( $raw['disclosure_text'] ?? '' ) ),
			'default_cta'      => sanitize_text_field( (string) ( $raw['default_cta'] ?? 'Check Price on Amazon' ) ),
			'subtag_prefix'    => sanitize_key( (string) ( $raw['subtag_prefix'] ?? 'sp' ) ),
		);

		update_option( SHELFPULSE_OPT_SETTINGS, $clean, false );
		wp_send_json_success( array( 'message' => __( 'Affiliate settings saved.', 'shelfpulse' ) ) );
	}

	/**
	 * AJAX: Save or update a catalog product by ASIN.
	 */
	public static function ajax_save_product() {
		check_ajax_referer( 'shelfpulse_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'shelfpulse' ) ), 403 );
		}
		$raw  = wp_unslash( $_POST );
		$asin = shelfpulse_sanitize_asin( (string) ( $raw['asin'] ?? '' ) );
		if ( '' === $asin ) {
			wp_send_json_error( array( 'message' => __( 'Enter a valid 10-character Amazon ASIN.', 'shelfpulse' ) ), 400 );
		}

		$product = shelfpulse_normalize_product(
			array(
				'asin'     => $asin,
				'title'    => (string) ( $raw['title'] ?? '' ),
				'badge'    => (string) ( $raw['badge'] ?? '' ),
				'store'    => (string) ( $raw['store'] ?? 'us' ),
				'image'    => (string) ( $raw['image'] ?? '' ),
				'price'    => (string) ( $raw['price'] ?? '' ),
				'rating'   => (string) ( $raw['rating'] ?? '' ),
				'cta'      => (string) ( $raw['cta'] ?? '' ),
				'specs'    => (string) ( $raw['specs'] ?? '' ),
				'pros'     => (string) ( $raw['pros'] ?? '' ),
				'cons'     => (string) ( $raw['cons'] ?? '' ),
				'category' => (string) ( $raw['category'] ?? 'General' ),
				'updated'  => gmdate( 'Y-m-d' ),
			)
		);
		if ( '' === $product['title'] ) {
			wp_send_json_error( array( 'message' => __( 'Product title is required.', 'shelfpulse' ) ), 400 );
		}

		$catalog          = shelfpulse_get_catalog();
		$catalog[ $asin ] = $product;
		update_option( SHELFPULSE_OPT_CATALOG, $catalog, false );

		wp_send_json_success(
			array(
				'message' => __( 'Catalog product saved.', 'shelfpulse' ),
				'product' => $product,
			)
		);
	}

	/**
	 * AJAX: Delete a product from catalog by ASIN.
	 */
	public static function ajax_delete_product() {
		check_ajax_referer( 'shelfpulse_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'shelfpulse' ) ), 403 );
		}
		$asin = shelfpulse_sanitize_asin( (string) wp_unslash( $_POST['asin'] ?? '' ) );
		if ( '' === $asin ) {
			wp_send_json_error( array( 'message' => __( 'Invalid ASIN.', 'shelfpulse' ) ), 400 );
		}
		$catalog = shelfpulse_get_catalog();
		unset( $catalog[ $asin ] );
		update_option( SHELFPULSE_OPT_CATALOG, $catalog, false );
		wp_send_json_success( array( 'message' => __( 'Product removed from catalog.', 'shelfpulse' ) ) );
	}

	/**
	 * AJAX: Seed 3 realistic demo gear products so new users can preview immediately.
	 */
	public static function ajax_seed_demo() {
		check_ajax_referer( 'shelfpulse_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'shelfpulse' ) ), 403 );
		}
		$catalog = shelfpulse_get_catalog();
		$samples = array(
			'B09V3KXJPB' => array(
				'asin'     => 'B09V3KXJPB',
				'title'    => 'LG UltraFine 27" 4K USB-C Developer Display',
				'badge'    => 'Editor Pick',
				'store'    => 'us',
				'image'    => '',
				'price'    => '$399',
				'rating'   => '4.8',
				'cta'      => 'Check Price on Amazon',
				'specs'    => "27-inch IPS 4K UHD (3840x2160)\n90W USB-C Power Delivery\nFactory color calibrated DCI-P3",
				'pros'     => "Razor-sharp HiDPI text for IDEs\nSingle-cable MacBook charging",
				'cons'     => "60Hz refresh rate\nBasic built-in speakers",
				'category' => 'Desk Gear',
			),
			'B0B1Q7G2R4' => array(
				'asin'     => 'B0B1Q7G2R4',
				'title'    => 'Keychron K2 Pro Wireless Mechanical Keyboard',
				'badge'    => 'Best Overall',
				'store'    => 'us',
				'image'    => '',
				'price'    => '$99',
				'rating'   => '4.7',
				'cta'      => 'View Keyboard Deal',
				'specs'    => "QMK/VIA programmable layers\nHot-swappable tactile switches\nPBT keycaps + Bluetooth 5.1",
				'pros'     => "Mac & Windows physical toggle\nSolid aluminum frame",
				'cons'     => "Tall front typing height",
				'category' => 'Desk Gear',
			),
			'B07S92QBCJ' => array(
				'asin'     => 'B07S92QBCJ',
				'title'    => 'Logitech MX Master 3S Performance Mouse',
				'badge'    => 'Quiet Click',
				'store'    => 'us',
				'image'    => '',
				'price'    => '$94',
				'rating'   => '4.8',
				'cta'      => 'Check Amazon Offer',
				'specs'    => "8,000 DPI Darkfield sensor\nMagSpeed electromagnetic wheel\nUSB-C multi-device pairing (3x)",
				'pros'     => "Silent tactile switches\nHorizontal thumb scroll wheel",
				'cons'     => "Right-handed ergonomic shape only",
				'category' => 'Desk Gear',
			),
		);

		foreach ( $samples as $asin => $row ) {
			if ( ! isset( $catalog[ $asin ] ) ) {
				$catalog[ $asin ] = shelfpulse_normalize_product( $row );
			}
		}
		update_option( SHELFPULSE_OPT_CATALOG, $catalog, false );
		wp_send_json_success(
			array(
				'message' => __( 'Demo affiliate kit loaded. Copy any shortcode to preview.', 'shelfpulse' ),
				'count'   => count( $catalog ),
			)
		);
	}

	/**
	 * AJAX: Bulk import catalog items from a JSON array payload.
	 */
	public static function ajax_import_json() {
		check_ajax_referer( 'shelfpulse_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'shelfpulse' ) ), 403 );
		}
		$raw_json = (string) wp_unslash( $_POST['payload'] ?? '' );
		$decoded  = json_decode( $raw_json, true );
		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid JSON format. Expected an array of product objects.', 'shelfpulse' ) ), 400 );
		}

		$catalog  = shelfpulse_get_catalog();
		$imported = 0;
		foreach ( $decoded as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$asin = shelfpulse_sanitize_asin( (string) ( $row['asin'] ?? '' ) );
			if ( '' === $asin ) {
				continue;
			}
			$norm = shelfpulse_normalize_product( $row );
			if ( '' === $norm['title'] ) {
				continue;
			}
			$catalog[ $asin ] = $norm;
			++$imported;
		}
		if ( 0 === $imported ) {
			wp_send_json_error( array( 'message' => __( 'No valid ASIN + title entries found inside JSON.', 'shelfpulse' ) ), 400 );
		}
		update_option( SHELFPULSE_OPT_CATALOG, $catalog, false );
		wp_send_json_success(
			array(
				'imported' => $imported,
				'message'  => sprintf(
					/* translators: %d: number of Amazon catalog products imported via JSON. */
					__( 'Imported %d product(s) into ShelfPulse catalog.', 'shelfpulse' ),
					$imported
				),
			)
		);
	}

	/**
	 * AJAX: Execute immediate ASIN & affiliate link compliance audit.
	 */
	public static function ajax_run_health() {
		check_ajax_referer( 'shelfpulse_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'shelfpulse' ) ), 403 );
		}
		$probe  = ! empty( wp_unslash( $_POST['probe_images'] ?? '' ) );
		$report = ShelfPulse_Health::run_scan( $probe );
		wp_send_json_success(
			array(
				'message' => __( 'ASIN & link health scan complete.', 'shelfpulse' ),
				'report'  => $report,
			)
		);
	}

	/**
	 * AJAX: Auto-repair bare Amazon links inside a post.
	 */
	public static function ajax_repair_post() {
		check_ajax_referer( 'shelfpulse_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'shelfpulse' ) ), 403 );
		}
		$post_id = absint( wp_unslash( $_POST['post_id'] ?? 0 ) );
		if ( $post_id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid post ID.', 'shelfpulse' ) ), 400 );
		}
		$fixed = ShelfPulse_Health::repair_post_links( $post_id );
		wp_send_json_success(
			array(
				'fixed'   => $fixed,
				'message' => sprintf(
					/* translators: %d: number of Amazon links repaired inside the post. */
					__( 'Repaired %d Amazon link(s) in post.', 'shelfpulse' ),
					$fixed
				),
			)
		);
	}

	/**
	 * Render ShelfPulse Affiliate Studio interface.
	 */
	public static function render_page() {
		$settings  = shelfpulse_get_settings();
		$catalog   = shelfpulse_get_catalog();
		$stores    = shelfpulse_get_storefronts();
		$report    = get_option( SHELFPULSE_OPT_HEALTH, array() );
		$telemetry = ShelfPulse_Telemetry::get_summary();

		$issues        = is_array( $report ) && isset( $report['issues'] ) && is_array( $report['issues'] ) ? $report['issues'] : array();
		$links_checked = is_array( $report ) ? (int) ( $report['links_checked'] ?? 0 ) : 0;
		$healthy_links = is_array( $report ) ? (int) ( $report['healthy_links'] ?? 0 ) : 0;
		$score         = $links_checked > 0 ? (int) round( ( $healthy_links / $links_checked ) * 100 ) : ( '' !== $settings['default_tag'] ? 100 : 75 );
		$dash_off      = 175.9 - ( 175.9 * min( 100, max( 0, $score ) ) / 100 );
		$tone_class    = $score >= 90 ? 'sp-tone-good' : ( $score >= 70 ? 'sp-tone-warn' : 'sp-tone-crit' );
		$active_geos   = count( array_filter( (array) $settings['geo_tags'] ) ) + ( '' !== $settings['default_tag'] ? 1 : 0 );
		$max_asin_hits = 1;
		foreach ( (array) $telemetry['by_asin'] as $row ) {
			$max_asin_hits = max( $max_asin_hits, (int) ( $row['total_clicks'] ?? 0 ) );
		}
		$sample_ids = implode( ',', array_slice( array_keys( $catalog ), 0, 3 ) );
		?>
		<div class="wrap sp-studio">
			<div class="sp-hero">
				<div>
					<div class="sp-kicker">
						<span class="sp-dot"></span>
						<span><?php esc_html_e( 'Open-Source Amazon Affiliate Studio', 'shelfpulse' ); ?></span>
						<span class="sp-ver"><?php echo esc_html( 'v' . SHELFPULSE_VERSION ); ?></span>
					</div>
					<h1><?php esc_html_e( 'ShelfPulse Monetization Engine', 'shelfpulse' ); ?></h1>
					<p><?php esc_html_e( 'Build zero-API Amazon product boxes, comparison tables, pros/cons verdicts, weekly ASIN link audits, geo-localized storefronts, and GDPR-safe click telemetry.', 'shelfpulse' ); ?></p>
				</div>
				<div class="sp-hero-actions">
					<button type="button" class="sp-btn sp-btn-primary" id="sp-run-health-btn"><?php esc_html_e( 'Scan ASIN Health', 'shelfpulse' ); ?></button>
					<button type="button" class="sp-btn sp-btn-ghost" id="sp-seed-demo-btn"><?php esc_html_e( 'Load Demo Kit', 'shelfpulse' ); ?></button>
					<button type="button" class="sp-btn sp-btn-ghost" id="sp-export-json-btn"><?php esc_html_e( 'Export JSON', 'shelfpulse' ); ?></button>
				</div>
			</div>

			<div class="sp-kpi-grid">
				<div class="sp-card sp-gauge-card <?php echo esc_attr( $tone_class ); ?>">
					<svg class="sp-ring" viewBox="0 0 68 68" aria-hidden="true">
						<circle class="sp-ring-bg" cx="34" cy="34" r="28"></circle>
						<circle class="sp-ring-fg" cx="34" cy="34" r="28" stroke-dasharray="175.9" stroke-dashoffset="<?php echo esc_attr( number_format( $dash_off, 1 ) ); ?>"></circle>
					</svg>
					<div>
						<div class="sp-kpi-lbl"><?php esc_html_e( 'Link Compliance', 'shelfpulse' ); ?></div>
						<div class="sp-kpi-val"><?php echo esc_html( (string) $score ); ?><span>%</span></div>
						<div class="sp-kpi-sub"><?php echo esc_html( '' !== $settings['default_tag'] ? $settings['default_tag'] : __( 'Set Associates Tag', 'shelfpulse' ) ); ?></div>
					</div>
				</div>
				<div class="sp-card">
					<div class="sp-kpi-lbl"><?php esc_html_e( 'Catalog ASINs', 'shelfpulse' ); ?></div>
					<div class="sp-kpi-val"><?php echo esc_html( (string) count( $catalog ) ); ?></div>
					<div class="sp-kpi-sub">
						<?php
						/* translators: %d: number of configured regional Amazon Associates store tags. */
						echo esc_html( sprintf( __( '%d regional store tag(s) active', 'shelfpulse' ), $active_geos ) );
						?>
					</div>
				</div>
				<div class="sp-card">
					<div class="sp-kpi-lbl"><?php esc_html_e( '30-Day Outbound Clicks', 'shelfpulse' ); ?></div>
					<div class="sp-kpi-val"><?php echo esc_html( (string) (int) $telemetry['total_30d'] ); ?></div>
					<div class="sp-kpi-sub"><?php esc_html_e( 'Zero-cookie aggregate beacon', 'shelfpulse' ); ?></div>
				</div>
				<div class="sp-card">
					<div class="sp-kpi-lbl"><?php esc_html_e( 'Audit Findings', 'shelfpulse' ); ?></div>
					<div class="sp-kpi-val"><?php echo esc_html( (string) count( $issues ) ); ?></div>
					<div class="sp-kpi-sub"><?php echo esc_html( is_array( $report ) && ! empty( $report['scanned_at'] ) ? $report['scanned_at'] . ' UTC' : __( 'Run scan to audit posts', 'shelfpulse' ) ); ?></div>
				</div>
			</div>

			<div class="sp-tabs" role="tablist">
				<button type="button" class="sp-tab is-active" data-tab="catalog"><?php esc_html_e( 'Catalog & Shortcodes', 'shelfpulse' ); ?></button>
				<button type="button" class="sp-tab" data-tab="preview"><?php esc_html_e( 'Live Shortcode Preview', 'shelfpulse' ); ?></button>
				<button type="button" class="sp-tab" data-tab="health"><?php esc_html_e( 'ASIN Health Scanner', 'shelfpulse' ); ?></button>
				<button type="button" class="sp-tab" data-tab="telemetry"><?php esc_html_e( 'Click Telemetry', 'shelfpulse' ); ?></button>
				<button type="button" class="sp-tab" data-tab="settings"><?php esc_html_e( 'Geo-Tags & Settings', 'shelfpulse' ); ?></button>
			</div>

			<section class="sp-pane is-active" data-pane="catalog">
				<div class="sp-two-col">
					<form id="sp-product-form" class="sp-panel">
						<div class="sp-panel-head">
							<h2><?php esc_html_e( 'Add or Update Catalog Product', 'shelfpulse' ); ?></h2>
							<button type="button" class="sp-btn-sm" id="sp-clear-form-btn"><?php esc_html_e( 'Reset Form', 'shelfpulse' ); ?></button>
						</div>
						<div class="sp-form-grid">
							<label>
								<span><?php esc_html_e( 'Amazon ASIN (10 chars)*', 'shelfpulse' ); ?></span>
								<input type="text" name="asin" maxlength="10" required placeholder="B09V3KXJPB">
							</label>
							<label>
								<span><?php esc_html_e( 'Default Storefront', 'shelfpulse' ); ?></span>
								<select name="store">
									<?php foreach ( $stores as $code => $meta ) : ?>
										<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( strtoupper( $code ) . ' — ' . $meta['host'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<label class="sp-col-span-2">
								<span><?php esc_html_e( 'Product Title*', 'shelfpulse' ); ?></span>
								<input type="text" name="title" required placeholder="Keychron K2 Pro Wireless Mechanical Keyboard">
							</label>
							<label>
								<span><?php esc_html_e( 'Badge Ribbon', 'shelfpulse' ); ?></span>
								<input type="text" name="badge" placeholder="Best Overall">
							</label>
							<label>
								<span><?php esc_html_e( 'Display Price Hint (Optional)', 'shelfpulse' ); ?></span>
								<input type="text" name="price" placeholder="$99">
							</label>
							<label>
								<span><?php esc_html_e( 'Editor Rating (e.g. 4.8)', 'shelfpulse' ); ?></span>
								<input type="text" name="rating" placeholder="4.8">
							</label>
							<label>
								<span><?php esc_html_e( 'CTA Button Label', 'shelfpulse' ); ?></span>
								<input type="text" name="cta" placeholder="Check Price on Amazon">
							</label>
							<label class="sp-col-span-2">
								<span><?php esc_html_e( 'Product Image URL (Amazon CDN or Media Library)', 'shelfpulse' ); ?></span>
								<input type="url" name="image" placeholder="https://m.media-amazon.com/images/I/...">
							</label>
							<label class="sp-col-span-2">
								<span><?php esc_html_e( 'Key Specifications (1 per line)', 'shelfpulse' ); ?></span>
								<textarea name="specs" rows="3" placeholder="QMK/VIA programmable&#10;Hot-swappable tactile switches"></textarea>
							</label>
							<label>
								<span><?php esc_html_e( 'Pros (1 per line)', 'shelfpulse' ); ?></span>
								<textarea name="pros" rows="3" placeholder="Aluminum frame&#10;Mac + Windows switch"></textarea>
							</label>
							<label>
								<span><?php esc_html_e( 'Cons / Tradeoffs (1 per line)', 'shelfpulse' ); ?></span>
								<textarea name="cons" rows="3" placeholder="No wrist rest included"></textarea>
							</label>
						</div>
						<div class="sp-form-actions">
							<button type="submit" class="sp-btn sp-btn-primary"><?php esc_html_e( 'Save to Catalog', 'shelfpulse' ); ?></button>
						</div>
					</form>

					<div class="sp-panel">
						<div class="sp-panel-head">
							<h2><?php esc_html_e( 'Catalog Library & Shortcode Builder', 'shelfpulse' ); ?></h2>
							<div class="sp-row-actions">
								<button type="button" class="sp-btn-sm" id="sp-import-toggle-btn"><?php esc_html_e( 'Import JSON', 'shelfpulse' ); ?></button>
								<?php if ( '' !== $sample_ids ) : ?>
									<button type="button" class="sp-btn-sm sp-copy-btn" data-copy='[shelfpulse_compare ids="<?php echo esc_attr( $sample_ids ); ?>"]'><?php esc_html_e( 'Copy Compare Table Shortcode', 'shelfpulse' ); ?></button>
								<?php endif; ?>
							</div>
						</div>
						<div id="sp-import-box" class="sp-import-box" hidden>
							<label for="sp-import-json-txt"><strong><?php esc_html_e( 'Paste ShelfPulse JSON Array:', 'shelfpulse' ); ?></strong></label>
							<textarea id="sp-import-json-txt" rows="4" placeholder='[{"asin":"B09V3KXJPB","title":"4K Studio Monitor","badge":"Top Pick","price":"$399"}]'></textarea>
							<div class="sp-row-actions">
								<button type="button" class="sp-btn-sm" id="sp-import-run-btn"><?php esc_html_e( 'Import Catalog Items', 'shelfpulse' ); ?></button>
							</div>
						</div>
						<?php if ( empty( $catalog ) ) : ?>
							<div class="sp-empty">
								<p><?php esc_html_e( 'Your ShelfPulse catalog is empty. Click "Load Demo Kit" above or save your first ASIN on the left.', 'shelfpulse' ); ?></p>
							</div>
						<?php else : ?>
							<div class="sp-search-bar">
								<input type="search" id="sp-catalog-search" placeholder="<?php esc_attr_e( 'Filter catalog by ASIN, title, or badge...', 'shelfpulse' ); ?>" aria-label="<?php esc_attr_e( 'Filter ShelfPulse catalog', 'shelfpulse' ); ?>">
							</div>
							<div class="sp-table-wrap">
								<table class="sp-table" id="sp-catalog-table">
									<thead>
										<tr>
											<th><?php esc_html_e( 'ASIN', 'shelfpulse' ); ?></th>
											<th><?php esc_html_e( 'Product', 'shelfpulse' ); ?></th>
											<th><?php esc_html_e( 'Shortcodes', 'shelfpulse' ); ?></th>
											<th><?php esc_html_e( 'Manage', 'shelfpulse' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $catalog as $asin => $item ) : ?>
											<tr data-sp-row="<?php echo esc_attr( strtolower( $asin . ' ' . $item['title'] . ' ' . $item['badge'] ) ); ?>">
												<td><code><?php echo esc_html( $asin ); ?></code></td>
												<td>
													<strong><?php echo esc_html( $item['title'] ); ?></strong>
													<?php if ( '' !== $item['badge'] ) : ?>
														<span class="sp-tag-pill"><?php echo esc_html( $item['badge'] ); ?></span>
													<?php endif; ?>
												</td>
												<td>
													<div class="sp-row-actions">
														<button type="button" class="sp-btn-sm sp-copy-btn" data-copy='[shelfpulse_box id="<?php echo esc_attr( $asin ); ?>"]'>[box]</button>
														<button type="button" class="sp-btn-sm sp-copy-btn" data-copy='[shelfpulse_verdict id="<?php echo esc_attr( $asin ); ?>"]'>[verdict]</button>
													</div>
												</td>
												<td>
													<div class="sp-row-actions">
														<button type="button" class="sp-btn-sm sp-edit-prod-btn" data-asin="<?php echo esc_attr( $asin ); ?>"><?php esc_html_e( 'Edit', 'shelfpulse' ); ?></button>
														<button type="button" class="sp-btn-sm sp-btn-danger sp-del-prod-btn" data-asin="<?php echo esc_attr( $asin ); ?>"><?php esc_html_e( 'Delete', 'shelfpulse' ); ?></button>
													</div>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
						<div class="sp-shortcode-cheatsheet">
							<strong><?php esc_html_e( 'Available Shortcodes:', 'shelfpulse' ); ?></strong>
							<code>[shelfpulse_box id="ASIN"]</code>
							<code>[shelfpulse_picks ids="ASIN1,ASIN2,ASIN3"]</code>
							<code>[shelfpulse_compare ids="ASIN1,ASIN2,ASIN3"]</code>
							<code>[shelfpulse_verdict id="ASIN"]</code>
							<code>[shelfpulse_bom ids="ASIN1,ASIN2"]</code>
						</div>
					</div>
				</div>
			</section>

			<section class="sp-pane" data-pane="preview">
				<div class="sp-panel">
					<div class="sp-panel-head">
						<h2><?php esc_html_e( 'Frontend Component Visual Preview', 'shelfpulse' ); ?></h2>
						<span class="sp-kpi-sub"><?php esc_html_e( 'Zero external CSS/JS libraries · Renders identically inside Gutenberg or Classic Editor', 'shelfpulse' ); ?></span>
					</div>
					<?php if ( empty( $catalog ) ) : ?>
						<p><?php esc_html_e( 'Add at least one catalog item or click "Load Demo Kit" to preview rendered frontend comparison tables and product cards.', 'shelfpulse' ); ?></p>
					<?php else : ?>
						<?php echo wp_kses_post( ShelfPulse_Shortcodes::render_picks( array( 'ids' => $sample_ids ) ) ); ?>
						<?php echo wp_kses_post( ShelfPulse_Shortcodes::render_compare( array( 'ids' => $sample_ids ) ) ); ?>
					<?php endif; ?>
				</div>
			</section>

			<section class="sp-pane" data-pane="health">
				<div class="sp-panel">
					<div class="sp-panel-head">
						<h2><?php esc_html_e( 'Amazon ASIN & Associate Link Compliance Scanner', 'shelfpulse' ); ?></h2>
						<label class="sp-inline-check">
							<input type="checkbox" id="sp-probe-images-chk" <?php checked( ! empty( $settings['check_cdn_images'] ) ); ?>>
							<span><?php esc_html_e( 'Probe product image URLs (HTTP HEAD)', 'shelfpulse' ); ?></span>
						</label>
					</div>
					<div id="sp-health-results">
						<?php if ( empty( $issues ) ) : ?>
							<p class="sp-kpi-sub"><?php esc_html_e( 'No compliance errors logged yet. Click "Scan ASIN Health" in the top hero to audit all published posts and catalog items.', 'shelfpulse' ); ?></p>
						<?php else : ?>
							<div class="sp-table-wrap">
								<table class="sp-table">
									<thead>
										<tr>
											<th><?php esc_html_e( 'Severity', 'shelfpulse' ); ?></th>
											<th><?php esc_html_e( 'Source Post', 'shelfpulse' ); ?></th>
											<th><?php esc_html_e( 'Target', 'shelfpulse' ); ?></th>
											<th><?php esc_html_e( 'Diagnostic', 'shelfpulse' ); ?></th>
											<th><?php esc_html_e( 'Action', 'shelfpulse' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $issues as $row ) : ?>
											<tr>
												<td><span class="sp-sev sp-sev-<?php echo esc_attr( $row['severity'] ?? 'medium' ); ?>"><?php echo esc_html( strtoupper( (string) ( $row['severity'] ?? 'medium' ) ) ); ?></span></td>
												<td><?php echo esc_html( (string) ( $row['post_title'] ?? '' ) ); ?></td>
												<td><code><?php echo esc_html( (string) ( $row['target'] ?? '' ) ); ?></code></td>
												<td><?php echo esc_html( (string) ( $row['detail'] ?? '' ) ); ?></td>
												<td>
													<?php if ( ! empty( $row['post_id'] ) ) : ?>
														<div class="sp-row-actions">
															<button type="button" class="sp-btn-sm sp-repair-post-btn" data-post="<?php echo esc_attr( (string) (int) $row['post_id'] ); ?>"><?php esc_html_e( 'Auto-Repair Tag', 'shelfpulse' ); ?></button>
															<a class="sp-btn-sm" href="<?php echo esc_url( get_edit_post_link( (int) $row['post_id'] ) ); ?>"><?php esc_html_e( 'Edit Post', 'shelfpulse' ); ?></a>
														</div>
													<?php endif; ?>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</section>

			<section class="sp-pane" data-pane="telemetry">
				<div class="sp-two-col">
					<div class="sp-panel">
						<div class="sp-panel-head">
							<h2><?php esc_html_e( 'Top Performing ASINs (Last 30 Days)', 'shelfpulse' ); ?></h2>
						</div>
						<?php if ( empty( $telemetry['by_asin'] ) ) : ?>
							<p class="sp-kpi-sub"><?php esc_html_e( 'Zero clicks recorded yet. Clicks on frontend ShelfPulse CTAs automatically log cookieless counts here via navigator.sendBeacon().', 'shelfpulse' ); ?></p>
						<?php else : ?>
							<div class="sp-bars">
								<?php foreach ( $telemetry['by_asin'] as $row ) : ?>
									<?php $pct = (int) round( ( (int) $row['total_clicks'] / $max_asin_hits ) * 100 ); ?>
									<div class="sp-bar-row">
										<div class="sp-bar-meta">
											<code><?php echo esc_html( (string) $row['asin'] ); ?></code>
											<strong><?php echo esc_html( (string) (int) $row['total_clicks'] ); ?></strong>
										</div>
										<div class="sp-bar-track"><div class="sp-bar-fill" data-width="<?php echo esc_attr( (string) $pct ); ?>"></div></div>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
					<div class="sp-panel">
						<div class="sp-panel-head">
							<h2><?php esc_html_e( 'Clicks by Conversion Slot (ascsubtag)', 'shelfpulse' ); ?></h2>
						</div>
						<?php if ( empty( $telemetry['by_slot'] ) ) : ?>
							<p class="sp-kpi-sub"><?php esc_html_e( 'Slot breakdown appears once visitors click [shelfpulse_box], [shelfpulse_picks], [shelfpulse_compare], or [shelfpulse_verdict].', 'shelfpulse' ); ?></p>
						<?php else : ?>
							<div class="sp-bars">
								<?php foreach ( $telemetry['by_slot'] as $row ) : ?>
									<div class="sp-bar-row">
										<div class="sp-bar-meta">
											<span><?php echo esc_html( ucwords( str_replace( '_', ' ', (string) $row['slot'] ) ) ); ?></span>
											<strong><?php echo esc_html( (string) (int) $row['total_clicks'] ); ?></strong>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</section>

			<section class="sp-pane" data-pane="settings">
				<form id="sp-settings-form" class="sp-panel">
					<div class="sp-panel-head">
						<h2><?php esc_html_e( 'Storefront Tags, Geo-Localization & Automation', 'shelfpulse' ); ?></h2>
					</div>
					<div class="sp-form-grid">
						<label>
							<span><?php esc_html_e( 'Primary Amazon Associates Tag', 'shelfpulse' ); ?></span>
							<input type="text" name="default_tag" value="<?php echo esc_attr( (string) $settings['default_tag'] ); ?>" placeholder="yoursite-20">
						</label>
						<label>
							<span><?php esc_html_e( 'Primary Storefront', 'shelfpulse' ); ?></span>
							<select name="default_store">
								<?php foreach ( $stores as $code => $meta ) : ?>
									<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $settings['default_store'], $code ); ?>><?php echo esc_html( $meta['label'] . ' (' . $meta['host'] . ')' ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label>
							<span><?php esc_html_e( 'Default CTA Button Text', 'shelfpulse' ); ?></span>
							<input type="text" name="default_cta" value="<?php echo esc_attr( (string) $settings['default_cta'] ); ?>">
						</label>
						<label>
							<span><?php esc_html_e( 'Subtag Prefix (ascsubtag)', 'shelfpulse' ); ?></span>
							<input type="text" name="subtag_prefix" value="<?php echo esc_attr( (string) $settings['subtag_prefix'] ); ?>" placeholder="sp">
						</label>
						<label class="sp-col-span-2">
							<span><?php esc_html_e( 'FTC Affiliate Disclosure Notice', 'shelfpulse' ); ?></span>
							<input type="text" name="disclosure_text" value="<?php echo esc_attr( (string) $settings['disclosure_text'] ); ?>">
						</label>
					</div>

					<h3><?php esc_html_e( 'Regional Store Geo-Tags (Optional)', 'shelfpulse' ); ?></h3>
					<div class="sp-form-grid">
						<?php foreach ( $stores as $code => $meta ) : ?>
							<label>
								<span><?php echo esc_html( strtoupper( $code ) . ' (' . $meta['host'] . ')' ); ?></span>
								<input type="text" name="geo_tags[<?php echo esc_attr( $code ); ?>]" value="<?php echo esc_attr( (string) ( $settings['geo_tags'][ $code ] ?? '' ) ); ?>" placeholder="optional-tag">
							</label>
						<?php endforeach; ?>
					</div>

					<div class="sp-toggle-grid">
						<label class="sp-toggle-card">
							<input type="checkbox" name="auto_geo_locale" value="1" <?php checked( ! empty( $settings['auto_geo_locale'] ) ); ?>>
							<div>
								<strong><?php esc_html_e( 'Automatic Visitor Geo-Tag Routing', 'shelfpulse' ); ?></strong>
								<span><?php esc_html_e( 'Route UK/CA/DE/AU/IN visitors to your matching storefront tag via Accept-Language.', 'shelfpulse' ); ?></span>
							</div>
						</label>
						<label class="sp-toggle-card">
							<input type="checkbox" name="auto_tag_content" value="1" <?php checked( ! empty( $settings['auto_tag_content'] ) ); ?>>
							<div>
								<strong><?php esc_html_e( 'Enforce Tag & rel="sponsored" on Content Links', 'shelfpulse' ); ?></strong>
								<span><?php esc_html_e( 'Safely inject missing Associate tags onto bare amazon.* anchors in post content.', 'shelfpulse' ); ?></span>
							</div>
						</label>
						<label class="sp-toggle-card">
							<input type="checkbox" name="weekly_asin_cron" value="1" <?php checked( ! empty( $settings['weekly_asin_cron'] ) ); ?>>
							<div>
								<strong><?php esc_html_e( 'Weekly Background ASIN Health Cron', 'shelfpulse' ); ?></strong>
								<span><?php esc_html_e( 'Automatically audit affiliate links and shortcodes every 7 days.', 'shelfpulse' ); ?></span>
							</div>
						</label>
						<label class="sp-toggle-card">
							<input type="checkbox" name="show_disclosure" value="1" <?php checked( ! empty( $settings['show_disclosure'] ) ); ?>>
							<div>
								<strong><?php esc_html_e( 'Render FTC Affiliate Disclosure Note', 'shelfpulse' ); ?></strong>
								<span><?php esc_html_e( 'Displays one clean disclosure line beneath the first ShelfPulse module on the page.', 'shelfpulse' ); ?></span>
							</div>
						</label>
					</div>

					<div class="sp-form-actions">
						<button type="submit" class="sp-btn sp-btn-primary"><?php esc_html_e( 'Save Settings', 'shelfpulse' ); ?></button>
					</div>
				</form>
			</section>
			<div class="sp-toast" id="sp-toast" role="status" aria-live="polite"></div>
		</div>
		<?php
	}
}
