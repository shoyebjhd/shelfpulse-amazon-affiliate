<?php
/**
 * Admin Studio UI for EOSITE ShelfDeck.
 *
 * @package Eosite_ShelfDeck_Affiliate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Eosite_Sgrd_Admin
 */
class Eosite_Sgrd_Admin {

	/**
	 * Hook into WP Admin.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_eosite_sgrd_export_csv', array( __CLASS__, 'handle_export_csv' ) );
		add_filter( 'plugin_action_links_' . EOSITE_SGRD_BASENAME, array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Stream pure in-memory RFC 4180 CSV download of the product catalog.
	 */
	public static function handle_export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions to export catalog.', 'eosite-shelfdeck-affiliate' ), 403 );
		}
		check_admin_referer( 'eosite_sgrd_export_csv' );

		$csv      = Eosite_Sgrd_Catalog::build_catalog_csv();
		$filename = 'shelfdeck-catalog-' . gmdate( 'Y-m-d' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Cache-Control: no-store, private' );

		echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- RFC 4180 CSV download payload with formula-injection neutralization.
		exit;
	}

	/**
	 * Register submenu under Tools.
	 */
	public static function register_menu() {
		add_management_page(
			__( 'EOSITE ShelfDeck', 'eosite-shelfdeck-affiliate' ),
			__( 'ShelfDeck Affiliate', 'eosite-shelfdeck-affiliate' ),
			'manage_options',
			'eosite-shelfdeck-affiliate',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Add Studio link on Plugins list.
	 *
	 * @param array<int, string> $links Existing links.
	 * @return array<int, string>
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'tools.php?page=eosite-shelfdeck-affiliate' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Affiliate Studio', 'eosite-shelfdeck-affiliate' ) . '</a>' );
		return $links;
	}

	/**
	 * Enqueue Studio CSS & JS strictly on this page.
	 *
	 * @param string $hook Current admin hook.
	 */
	public static function enqueue_assets( $hook ) {
		if ( 'tools_page_eosite-shelfdeck-affiliate' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'eosite-sgrd-admin', EOSITE_SGRD_URL . 'assets/admin.css', array(), EOSITE_SGRD_VERSION );
		wp_enqueue_script( 'eosite-sgrd-admin', EOSITE_SGRD_URL . 'assets/admin.js', array(), EOSITE_SGRD_VERSION, true );

		wp_localize_script(
			'eosite-sgrd-admin',
			'eositeSgrdData',
			array(
				'restUrl' => esc_url_raw( rest_url( 'eosite-sgrd/v1/' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'i18n'    => array(
					'saved'       => __( 'Settings saved cleanly.', 'eosite-shelfdeck-affiliate' ),
					'prodSaved'   => __( 'Affiliate product saved to catalog.', 'eosite-shelfdeck-affiliate' ),
					'prodDeleted' => __( 'Product removed from catalog.', 'eosite-shelfdeck-affiliate' ),
					'auditing'    => __( 'Scanning posts and catalog links...', 'eosite-shelfdeck-affiliate' ),
					'auditDone'   => __( 'Link compliance audit finished.', 'eosite-shelfdeck-affiliate' ),
					'exported'    => __( 'Catalog JSON exported.', 'eosite-shelfdeck-affiliate' ),
					'imported'    => __( 'CSV catalog imported.', 'eosite-shelfdeck-affiliate' ),
					'emptyCsv'    => __( 'Select a CSV file or paste CSV rows first.', 'eosite-shelfdeck-affiliate' ),
					'copied'      => __( 'Shortcode copied to clipboard.', 'eosite-shelfdeck-affiliate' ),
					'error'       => __( 'Request failed. Check required fields and retry.', 'eosite-shelfdeck-affiliate' ),
				),
			)
		);
	}

	/**
	 * Render Studio v2 UI.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$cfg       = Eosite_Sgrd_Catalog::get_settings();
		$catalog   = Eosite_Sgrd_Catalog::get_catalog();
		$clicks    = Eosite_Sgrd_Catalog::get_click_summary();
		$health    = get_option( EOSITE_SGRD_OPT_HEALTH, array() );
		$stores    = Eosite_Sgrd_Catalog::get_storefronts();
		$issues    = ( is_array( $health ) && ! empty( $health['issues'] ) ) ? $health['issues'] : array();
		$csv_url   = wp_nonce_url( admin_url( 'admin-post.php?action=eosite_sgrd_export_csv' ), 'eosite_sgrd_export_csv' );
		$next_cron = wp_next_scheduled( 'eosite_sgrd_weekly_audit' );
		?>
		<div class="wrap eosite-sgrd-studio">
			<div class="eosite-sgrd-hero">
				<div>
					<div class="eosite-sgrd-kicker">
						<span class="eosite-sgrd-dot"></span>
						<span><?php esc_html_e( 'EOSITE AFFILIATE PUBLISHING STUDIO', 'eosite-shelfdeck-affiliate' ); ?></span>
						<span class="eosite-sgrd-ver">v<?php echo esc_html( EOSITE_SGRD_VERSION ); ?></span>
					</div>
					<h1><?php esc_html_e( 'EOSITE ShelfDeck – Affiliate Product Cards & Link Cloaker', 'eosite-shelfdeck-affiliate' ); ?></h1>
					<p><?php esc_html_e( 'Create high-converting product cards, comparison tables, pros/cons buyer verdicts, branded /go/ cloaked redirects, and zero-cookie click analytics for any merchant or ASIN.', 'eosite-shelfdeck-affiliate' ); ?></p>
				</div>
				<div class="eosite-sgrd-hero-actions">
					<button type="button" class="eosite-sgrd-btn eosite-sgrd-btn-primary" id="eosite-sgrd-audit-btn"><?php esc_html_e( 'Run Link Compliance Audit', 'eosite-shelfdeck-affiliate' ); ?></button>
				</div>
			</div>

			<div class="eosite-sgrd-checklist">
				<div class="eosite-sgrd-step <?php echo ! empty( $catalog ) ? 'is-done' : ''; ?>">
					<span class="eosite-sgrd-step-num">1</span>
					<div>
						<strong><?php esc_html_e( 'Add Products to Your Catalog', 'eosite-shelfdeck-affiliate' ); ?></strong>
						<span><?php esc_html_e( 'Supports custom affiliate URLs or 10-char geo-routed ASINs.', 'eosite-shelfdeck-affiliate' ); ?></span>
					</div>
				</div>
				<div class="eosite-sgrd-step <?php echo ! empty( $cfg['cloak_enabled'] ) ? 'is-done' : ''; ?>">
					<span class="eosite-sgrd-step-num">2</span>
					<div>
						<strong><?php esc_html_e( 'Enable Branded /go/ Link Cloaker', 'eosite-shelfdeck-affiliate' ); ?></strong>
						<span><?php esc_html_e( 'Redirects cleanly with noindex headers and zero cookies.', 'eosite-shelfdeck-affiliate' ); ?></span>
					</div>
				</div>
				<div class="eosite-sgrd-step <?php echo ! empty( $cfg['show_disclosure'] ) ? 'is-done' : ''; ?>">
					<span class="eosite-sgrd-step-num">3</span>
					<div>
						<strong><?php esc_html_e( 'Embed Shortcodes & Track Clicks', 'eosite-shelfdeck-affiliate' ); ?></strong>
						<span><?php esc_html_e( 'Automatic FTC disclosure and rel="sponsored" compliance.', 'eosite-shelfdeck-affiliate' ); ?></span>
					</div>
				</div>
			</div>

			<div class="eosite-sgrd-kpi-grid">
				<div class="eosite-sgrd-card">
					<div class="eosite-sgrd-kpi-lbl"><?php esc_html_e( 'Catalog Products', 'eosite-shelfdeck-affiliate' ); ?></div>
					<div class="eosite-sgrd-kpi-val"><?php echo count( $catalog ); ?></div>
					<div class="eosite-sgrd-kpi-sub"><?php esc_html_e( 'Reusable across boxes & tables', 'eosite-shelfdeck-affiliate' ); ?></div>
				</div>
				<div class="eosite-sgrd-card">
					<div class="eosite-sgrd-kpi-lbl"><?php esc_html_e( '30-Day Outbound Clicks', 'eosite-shelfdeck-affiliate' ); ?></div>
					<div class="eosite-sgrd-kpi-val"><?php echo absint( $clicks['total_30d'] ); ?></div>
					<div class="eosite-sgrd-kpi-sub"><?php esc_html_e( 'Cookieless & GDPR-clean aggregates', 'eosite-shelfdeck-affiliate' ); ?></div>
				</div>
				<div class="eosite-sgrd-card">
					<div class="eosite-sgrd-kpi-lbl"><?php esc_html_e( 'Link Cloaker Base', 'eosite-shelfdeck-affiliate' ); ?></div>
					<div class="eosite-sgrd-kpi-val">/<?php echo esc_html( (string) $cfg['cloak_prefix'] ); ?>/</div>
					<div class="eosite-sgrd-kpi-sub">HTTP <?php echo absint( $cfg['redirect_code'] ); ?> · X-Robots-Tag: noindex</div>
				</div>
				<div class="eosite-sgrd-card">
					<div class="eosite-sgrd-kpi-lbl"><?php esc_html_e( 'Compliance Issues', 'eosite-shelfdeck-affiliate' ); ?></div>
					<div class="eosite-sgrd-kpi-val"><?php echo count( $issues ); ?></div>
					<div class="eosite-sgrd-kpi-sub"><?php echo ! empty( $health['scanned_at'] ) ? esc_html( (string) $health['scanned_at'] ) : esc_html__( 'Run link audit', 'eosite-shelfdeck-affiliate' ); ?></div>
				</div>
			</div>

			<div class="eosite-sgrd-tabs" role="tablist">
				<button type="button" class="eosite-sgrd-tab is-active" data-tab="catalog" role="tab" aria-selected="true"><?php esc_html_e( 'Product Catalog & Cloaked Links', 'eosite-shelfdeck-affiliate' ); ?></button>
				<button type="button" class="eosite-sgrd-tab" data-tab="telemetry" role="tab" aria-selected="false"><?php esc_html_e( 'Click Telemetry', 'eosite-shelfdeck-affiliate' ); ?></button>
				<button type="button" class="eosite-sgrd-tab" data-tab="health" role="tab" aria-selected="false"><?php esc_html_e( 'Link Compliance Audit', 'eosite-shelfdeck-affiliate' ); ?></button>
				<button type="button" class="eosite-sgrd-tab" data-tab="settings" role="tab" aria-selected="false"><?php esc_html_e( 'Cloaker, Geo & FTC Settings', 'eosite-shelfdeck-affiliate' ); ?></button>
			</div>

			<section class="eosite-sgrd-tab-pane is-active" data-pane="catalog">
				<div class="eosite-sgrd-two-col">
					<div class="eosite-sgrd-panel">
						<div class="eosite-sgrd-panel-head">
							<h2><?php esc_html_e( 'Add or Update Affiliate Product', 'eosite-shelfdeck-affiliate' ); ?></h2>
						</div>
						<div class="eosite-sgrd-form">
							<label><span><?php esc_html_e( 'Cloaked Slug (e.g. cloud-host-pro)', 'eosite-shelfdeck-affiliate' ); ?></span><input type="text" id="eosite-sgrd-slug" placeholder="sony-wh1000xm5"></label>
							<label><span><?php esc_html_e( 'Product Title', 'eosite-shelfdeck-affiliate' ); ?></span><input type="text" id="eosite-sgrd-title" placeholder="Sony WH-1000XM5 Wireless Headphones"></label>
							<label><span><?php esc_html_e( 'Direct Affiliate URL (any network: Impact, CJ, PartnerStack, SaaS)', 'eosite-shelfdeck-affiliate' ); ?></span><input type="url" id="eosite-sgrd-url" placeholder="https://partner.example.com/offer?ref=eosite"></label>
							<label><span><?php esc_html_e( 'OR 10-Char ASIN (for automatic multi-region storefront routing)', 'eosite-shelfdeck-affiliate' ); ?></span><input type="text" id="eosite-sgrd-asin" placeholder="B09XS7JWHH"></label>
							<div class="eosite-sgrd-inline-2">
								<label><span><?php esc_html_e( 'Badge', 'eosite-shelfdeck-affiliate' ); ?></span><input type="text" id="eosite-sgrd-badge" placeholder="Editor's Pick"></label>
								<label><span><?php esc_html_e( 'Price / Rating', 'eosite-shelfdeck-affiliate' ); ?></span><input type="text" id="eosite-sgrd-price" placeholder="$348 · 4.8/5"></label>
							</div>
							<label><span><?php esc_html_e( 'Thumbnail Image URL', 'eosite-shelfdeck-affiliate' ); ?></span><input type="url" id="eosite-sgrd-image" placeholder="https://example.com/wp-content/uploads/product.webp"></label>
							<label><span><?php esc_html_e( 'Key Specs (one per line)', 'eosite-shelfdeck-affiliate' ); ?></span><textarea rows="3" id="eosite-sgrd-specs" placeholder="30-hour battery life&#10;Industry-leading ANC"></textarea></label>
							<div class="eosite-sgrd-inline-2">
								<label><span><?php esc_html_e( 'Pros (one per line)', 'eosite-shelfdeck-affiliate' ); ?></span><textarea rows="2" id="eosite-sgrd-pros"></textarea></label>
								<label><span><?php esc_html_e( 'Cons (one per line)', 'eosite-shelfdeck-affiliate' ); ?></span><textarea rows="2" id="eosite-sgrd-cons"></textarea></label>
							</div>
							<button type="button" class="eosite-sgrd-btn eosite-sgrd-btn-primary" id="eosite-sgrd-save-prod-btn"><?php esc_html_e( 'Save Product to Catalog', 'eosite-shelfdeck-affiliate' ); ?></button>
						</div>
					</div>

					<div class="eosite-sgrd-panel">
						<div class="eosite-sgrd-panel-head">
							<h2><?php esc_html_e( 'Saved Products & Shortcodes', 'eosite-shelfdeck-affiliate' ); ?></h2>
							<div class="eosite-sgrd-row-actions">
								<a class="eosite-sgrd-btn-sm" href="<?php echo esc_url( $csv_url ); ?>"><?php esc_html_e( 'Export CSV', 'eosite-shelfdeck-affiliate' ); ?></a>
								<button type="button" class="eosite-sgrd-btn-sm" id="eosite-sgrd-export-json-btn"><?php esc_html_e( 'Export JSON', 'eosite-shelfdeck-affiliate' ); ?></button>
							</div>
						</div>
						<div class="eosite-sgrd-table-wrap">
							<table class="eosite-sgrd-table">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Product / Cloaked Link', 'eosite-shelfdeck-affiliate' ); ?></th>
										<th><?php esc_html_e( 'Shortcode', 'eosite-shelfdeck-affiliate' ); ?></th>
										<th><?php esc_html_e( 'Action', 'eosite-shelfdeck-affiliate' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php if ( empty( $catalog ) ) : ?>
										<tr><td colspan="3"><?php esc_html_e( 'No catalog products saved yet.', 'eosite-shelfdeck-affiliate' ); ?></td></tr>
									<?php else : ?>
										<?php foreach ( $catalog as $prod ) : ?>
											<?php $sc = '[eosite_sgrd_box id="' . $prod['slug'] . '"]'; ?>
											<tr>
												<td>
													<strong><?php echo esc_html( $prod['title'] ); ?></strong>
													<div><code>/<?php echo esc_html( (string) $cfg['cloak_prefix'] . '/' . $prod['slug'] ); ?>/</code></div>
												</td>
												<td><code><?php echo esc_html( $sc ); ?></code></td>
												<td class="eosite-sgrd-row-actions">
													<button type="button" class="eosite-sgrd-btn-sm eosite-sgrd-copy-sc" data-sc="<?php echo esc_attr( $sc ); ?>"><?php esc_html_e( 'Copy', 'eosite-shelfdeck-affiliate' ); ?></button>
													<button type="button" class="eosite-sgrd-btn-sm eosite-sgrd-btn-warn eosite-sgrd-del-prod" data-slug="<?php echo esc_attr( $prod['slug'] ); ?>"><?php esc_html_e( 'Delete', 'eosite-shelfdeck-affiliate' ); ?></button>
												</td>
											</tr>
										<?php endforeach; ?>
									<?php endif; ?>
								</tbody>
							</table>
						</div>
					</div>
				</div>

				<div class="eosite-sgrd-panel eosite-sgrd-panel-top">
					<div class="eosite-sgrd-panel-head">
						<h2><?php esc_html_e( 'Bulk CSV Catalog Import', 'eosite-shelfdeck-affiliate' ); ?></h2>
					</div>
					<div class="eosite-sgrd-form">
						<label>
							<span><?php esc_html_e( 'Upload .csv File or Paste CSV Content (header: slug,title,merchant_url,asin,badge,store,image,price,rating,cta,specs,pros,cons,category)', 'eosite-shelfdeck-affiliate' ); ?></span>
							<input type="file" id="eosite-sgrd-import-csv-file" accept=".csv,text/csv">
						</label>
						<textarea rows="4" id="eosite-sgrd-import-csv-text" placeholder="slug,title,merchant_url,asin,badge,price&#10;cloud-host,Cloud Host Pro,https://partner.example.com/host,,Top Pick,$12/mo"></textarea>
						<label class="eosite-sgrd-inline-check">
							<input type="checkbox" id="eosite-sgrd-import-replace">
							<span><?php esc_html_e( 'Replace existing catalog instead of merging by slug', 'eosite-shelfdeck-affiliate' ); ?></span>
						</label>
						<div>
							<button type="button" class="eosite-sgrd-btn eosite-sgrd-btn-primary" id="eosite-sgrd-import-csv-btn"><?php esc_html_e( 'Import CSV Catalog', 'eosite-shelfdeck-affiliate' ); ?></button>
						</div>
					</div>
				</div>
			</section>

			<section class="eosite-sgrd-tab-pane" data-pane="telemetry">
				<div class="eosite-sgrd-two-col">
					<div class="eosite-sgrd-panel">
						<div class="eosite-sgrd-panel-head"><h2><?php esc_html_e( 'Top Performing Products (30 Days)', 'eosite-shelfdeck-affiliate' ); ?></h2></div>
						<table class="eosite-sgrd-table">
							<thead><tr><th><?php esc_html_e( 'Product Slug', 'eosite-shelfdeck-affiliate' ); ?></th><th><?php esc_html_e( 'Clicks', 'eosite-shelfdeck-affiliate' ); ?></th></tr></thead>
							<tbody>
								<?php if ( empty( $clicks['by_product'] ) ) : ?>
									<tr><td colspan="2"><?php esc_html_e( 'No outbound clicks recorded in the last 30 days.', 'eosite-shelfdeck-affiliate' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $clicks['by_product'] as $slug => $cnt ) : ?>
										<tr><td><code><?php echo esc_html( (string) $slug ); ?></code></td><td><strong><?php echo absint( $cnt ); ?></strong></td></tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
					<div class="eosite-sgrd-panel">
						<div class="eosite-sgrd-panel-head"><h2><?php esc_html_e( 'Clicks by Placement Slot', 'eosite-shelfdeck-affiliate' ); ?></h2></div>
						<table class="eosite-sgrd-table">
							<thead><tr><th><?php esc_html_e( 'Slot', 'eosite-shelfdeck-affiliate' ); ?></th><th><?php esc_html_e( 'Clicks', 'eosite-shelfdeck-affiliate' ); ?></th></tr></thead>
							<tbody>
								<?php if ( empty( $clicks['by_slot'] ) ) : ?>
									<tr><td colspan="2"><?php esc_html_e( 'No slot attribution data yet.', 'eosite-shelfdeck-affiliate' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $clicks['by_slot'] as $slot => $cnt ) : ?>
										<tr><td><span class="eosite-sgrd-pill"><?php echo esc_html( strtoupper( (string) $slot ) ); ?></span></td><td><strong><?php echo absint( $cnt ); ?></strong></td></tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div class="eosite-sgrd-panel eosite-sgrd-panel-top">
					<div class="eosite-sgrd-panel-head">
						<h2><?php esc_html_e( 'Bulk CSV Catalog Import', 'eosite-shelfdeck-affiliate' ); ?></h2>
					</div>
					<div class="eosite-sgrd-form">
						<label>
							<span><?php esc_html_e( 'Upload .csv File or Paste CSV Content (header: slug,title,merchant_url,asin,badge,store,image,price,rating,cta,specs,pros,cons,category)', 'eosite-shelfdeck-affiliate' ); ?></span>
							<input type="file" id="eosite-sgrd-import-csv-file" accept=".csv,text/csv">
						</label>
						<textarea rows="4" id="eosite-sgrd-import-csv-text" placeholder="slug,title,merchant_url,asin,badge,price&#10;cloud-host,Cloud Host Pro,https://partner.example.com/host,,Top Pick,$12/mo"></textarea>
						<label class="eosite-sgrd-inline-check">
							<input type="checkbox" id="eosite-sgrd-import-replace">
							<span><?php esc_html_e( 'Replace existing catalog instead of merging by slug', 'eosite-shelfdeck-affiliate' ); ?></span>
						</label>
						<div>
							<button type="button" class="eosite-sgrd-btn eosite-sgrd-btn-primary" id="eosite-sgrd-import-csv-btn"><?php esc_html_e( 'Import CSV Catalog', 'eosite-shelfdeck-affiliate' ); ?></button>
						</div>
					</div>
				</div>
			</section>

			<section class="eosite-sgrd-tab-pane" data-pane="health">
				<div class="eosite-sgrd-panel">
					<div class="eosite-sgrd-panel-head">
						<h2><?php esc_html_e( 'Affiliate Compliance & Image Health Report', 'eosite-shelfdeck-affiliate' ); ?></h2>
						<label class="eosite-sgrd-inline-check" style="font-size:12.5px;">
							<input type="checkbox" id="eosite-sgrd-probe-imgs">
							<span><?php esc_html_e( 'Also HTTP HEAD probe external product thumbnails', 'eosite-shelfdeck-affiliate' ); ?></span>
						</label>
					</div>
					<div class="eosite-sgrd-table-wrap">
						<table class="eosite-sgrd-table">
							<thead><tr><th><?php esc_html_e( 'Severity', 'eosite-shelfdeck-affiliate' ); ?></th><th><?php esc_html_e( 'Target', 'eosite-shelfdeck-affiliate' ); ?></th><th><?php esc_html_e( 'Detail', 'eosite-shelfdeck-affiliate' ); ?></th></tr></thead>
							<tbody>
								<?php if ( empty( $issues ) ) : ?>
									<tr><td colspan="3"><?php esc_html_e( 'Clean — no affiliate compliance or broken image issues found.', 'eosite-shelfdeck-affiliate' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $issues as $iss ) : ?>
										<tr>
											<td><span class="eosite-sgrd-pill <?php echo 'high' === $iss['severity'] ? 'is-crit' : 'is-warn'; ?>"><?php echo esc_html( strtoupper( (string) $iss['severity'] ) ); ?></span></td>
											<td><code><?php echo esc_html( (string) $iss['target'] ); ?></code></td>
											<td><?php echo esc_html( (string) $iss['detail'] ); ?></td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>
				</div>

				<div class="eosite-sgrd-panel eosite-sgrd-panel-top">
					<div class="eosite-sgrd-panel-head">
						<h2><?php esc_html_e( 'Bulk CSV Catalog Import', 'eosite-shelfdeck-affiliate' ); ?></h2>
					</div>
					<div class="eosite-sgrd-form">
						<label>
							<span><?php esc_html_e( 'Upload .csv File or Paste CSV Content (header: slug,title,merchant_url,asin,badge,store,image,price,rating,cta,specs,pros,cons,category)', 'eosite-shelfdeck-affiliate' ); ?></span>
							<input type="file" id="eosite-sgrd-import-csv-file" accept=".csv,text/csv">
						</label>
						<textarea rows="4" id="eosite-sgrd-import-csv-text" placeholder="slug,title,merchant_url,asin,badge,price&#10;cloud-host,Cloud Host Pro,https://partner.example.com/host,,Top Pick,$12/mo"></textarea>
						<label class="eosite-sgrd-inline-check">
							<input type="checkbox" id="eosite-sgrd-import-replace">
							<span><?php esc_html_e( 'Replace existing catalog instead of merging by slug', 'eosite-shelfdeck-affiliate' ); ?></span>
						</label>
						<div>
							<button type="button" class="eosite-sgrd-btn eosite-sgrd-btn-primary" id="eosite-sgrd-import-csv-btn"><?php esc_html_e( 'Import CSV Catalog', 'eosite-shelfdeck-affiliate' ); ?></button>
						</div>
					</div>
				</div>
			</section>

			<section class="eosite-sgrd-tab-pane" data-pane="settings">
				<div class="eosite-sgrd-panel">
					<div class="eosite-sgrd-panel-head"><h2><?php esc_html_e( 'Link Cloaker, Storefront Routing & FTC Disclosure', 'eosite-shelfdeck-affiliate' ); ?></h2></div>
					<div class="eosite-sgrd-form" style="max-width:680px;">
						<label class="eosite-sgrd-inline-check"><input type="checkbox" id="eosite-sgrd-cloak-en" <?php checked( ! empty( $cfg['cloak_enabled'] ) ); ?>><span><?php esc_html_e( 'Enable Branded Link Cloaker Redirects', 'eosite-shelfdeck-affiliate' ); ?></span></label>
						<div class="eosite-sgrd-inline-2">
							<label><span><?php esc_html_e( 'Cloak URL Prefix (e.g. go, out, visit)', 'eosite-shelfdeck-affiliate' ); ?></span><input type="text" id="eosite-sgrd-cloak-pfx" value="<?php echo esc_attr( (string) $cfg['cloak_prefix'] ); ?>"></label>
							<label><span><?php esc_html_e( 'HTTP Redirect Code', 'eosite-shelfdeck-affiliate' ); ?></span>
								<select id="eosite-sgrd-redir-code">
									<option value="307" <?php selected( (int) $cfg['redirect_code'], 307 ); ?>>307 Temporary (Recommended)</option>
									<option value="302" <?php selected( (int) $cfg['redirect_code'], 302 ); ?>>302 Found</option>
									<option value="301" <?php selected( (int) $cfg['redirect_code'], 301 ); ?>>301 Permanent</option>
								</select>
							</label>
						</div>
						<div class="eosite-sgrd-inline-2">
							<label><span><?php esc_html_e( 'Default Storefront Tag (optional)', 'eosite-shelfdeck-affiliate' ); ?></span><input type="text" id="eosite-sgrd-def-tag" value="<?php echo esc_attr( (string) $cfg['default_tag'] ); ?>"></label>
							<label><span><?php esc_html_e( 'Default Region', 'eosite-shelfdeck-affiliate' ); ?></span>
								<select id="eosite-sgrd-def-store">
									<?php foreach ( $stores as $sk => $sm ) : ?>
										<option value="<?php echo esc_attr( $sk ); ?>" <?php selected( $cfg['default_store'], $sk ); ?>><?php echo esc_html( $sm['label'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
						</div>
						<label><span><?php esc_html_e( 'Default CTA Button Label', 'eosite-shelfdeck-affiliate' ); ?></span><input type="text" id="eosite-sgrd-def-cta" value="<?php echo esc_attr( (string) $cfg['default_cta'] ); ?>"></label>
						<label class="eosite-sgrd-inline-check"><input type="checkbox" id="eosite-sgrd-show-disc" <?php checked( ! empty( $cfg['show_disclosure'] ) ); ?>><span><?php esc_html_e( 'Display Automatic FTC Affiliate Disclosure Below First Card', 'eosite-shelfdeck-affiliate' ); ?></span></label>
						<label><span><?php esc_html_e( 'FTC Disclosure Copy', 'eosite-shelfdeck-affiliate' ); ?></span><textarea rows="2" id="eosite-sgrd-disc-text"><?php echo esc_textarea( (string) $cfg['disclosure_text'] ); ?></textarea></label>
						<label class="eosite-sgrd-inline-check"><input type="checkbox" id="eosite-sgrd-weekly-audit" <?php checked( ! empty( $cfg['weekly_audit_enabled'] ) ); ?>><span><?php esc_html_e( 'Enable Weekly WP-Cron Broken Link & 404 Thumbnail Email Digest', 'eosite-shelfdeck-affiliate' ); ?></span></label>
						<label>
							<span>
								<?php
								esc_html_e( 'Weekly Audit Digest Email (defaults to WordPress admin email if blank)', 'eosite-shelfdeck-affiliate' );
								if ( $next_cron ) {
									/* translators: %s: UTC scheduled run time */
									echo ' · ' . esc_html( sprintf( __( 'Next run: %s UTC', 'eosite-shelfdeck-affiliate' ), gmdate( 'Y-m-d H:i', (int) $next_cron ) ) );
								}
								?>
							</span>
							<input type="email" id="eosite-sgrd-digest-email" value="<?php echo esc_attr( (string) $cfg['audit_digest_email'] ); ?>" placeholder="editor@example.com">
						</label>
						<button type="button" class="eosite-sgrd-btn eosite-sgrd-btn-primary" id="eosite-sgrd-save-cfg-btn"><?php esc_html_e( 'Save ShelfDeck Settings', 'eosite-shelfdeck-affiliate' ); ?></button>
					</div>
				</div>

				<div class="eosite-sgrd-panel eosite-sgrd-panel-top">
					<div class="eosite-sgrd-panel-head">
						<h2><?php esc_html_e( 'Bulk CSV Catalog Import', 'eosite-shelfdeck-affiliate' ); ?></h2>
					</div>
					<div class="eosite-sgrd-form">
						<label>
							<span><?php esc_html_e( 'Upload .csv File or Paste CSV Content (header: slug,title,merchant_url,asin,badge,store,image,price,rating,cta,specs,pros,cons,category)', 'eosite-shelfdeck-affiliate' ); ?></span>
							<input type="file" id="eosite-sgrd-import-csv-file" accept=".csv,text/csv">
						</label>
						<textarea rows="4" id="eosite-sgrd-import-csv-text" placeholder="slug,title,merchant_url,asin,badge,price&#10;cloud-host,Cloud Host Pro,https://partner.example.com/host,,Top Pick,$12/mo"></textarea>
						<label class="eosite-sgrd-inline-check">
							<input type="checkbox" id="eosite-sgrd-import-replace">
							<span><?php esc_html_e( 'Replace existing catalog instead of merging by slug', 'eosite-shelfdeck-affiliate' ); ?></span>
						</label>
						<div>
							<button type="button" class="eosite-sgrd-btn eosite-sgrd-btn-primary" id="eosite-sgrd-import-csv-btn"><?php esc_html_e( 'Import CSV Catalog', 'eosite-shelfdeck-affiliate' ); ?></button>
						</div>
					</div>
				</div>
			</section>

			<div class="eosite-sgrd-toast" id="eosite-sgrd-toast" role="status" aria-live="polite"></div>
		</div>
		<?php
	}
}
