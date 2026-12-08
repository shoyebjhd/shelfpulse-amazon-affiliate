<?php
/**
 * Plugin Name:       EOSITE ShelfGrid – Affiliate Product Cards & Link Cloaker
 * Plugin URI:        https://eosite.com/open-source/
 * Description:       Lightweight affiliate showcase suite with responsive product boxes, comparison tables, pros/cons buyer verdicts, branded /go/ link cloaking, multi-region storefront routing, link compliance auditing, and cookieless click analytics.
 * Version:           2.6.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Abdullah Al Shoyeb
 * Author URI:        https://eosite.com/about/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eosite-shelfgrid-affiliate
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EOSITE_SGRD_VERSION', '2.6.0' );
define( 'EOSITE_SGRD_PATH', plugin_dir_path( __FILE__ ) );
define( 'EOSITE_SGRD_URL', plugin_dir_url( __FILE__ ) );
define( 'EOSITE_SGRD_BASENAME', plugin_basename( __FILE__ ) );
define( 'EOSITE_SGRD_OPT_CFG', 'eosite_sgrd_settings' );
define( 'EOSITE_SGRD_OPT_CATALOG', 'eosite_sgrd_catalog' );
define( 'EOSITE_SGRD_OPT_CLICKS', 'eosite_sgrd_click_stats' );
define( 'EOSITE_SGRD_OPT_HEALTH', 'eosite_sgrd_health_report' );

require_once EOSITE_SGRD_PATH . 'includes/class-eosite-sgrd-catalog.php';
require_once EOSITE_SGRD_PATH . 'includes/class-eosite-sgrd-shortcodes.php';
require_once EOSITE_SGRD_PATH . 'includes/class-eosite-sgrd-rest.php';
require_once EOSITE_SGRD_PATH . 'includes/class-eosite-sgrd-admin.php';
require_once EOSITE_SGRD_PATH . 'includes/class-eosite-sgrd-cli.php';

/**
 * Retrieve ShelfGrid settings merged with safe defaults.
 *
 * @return array<string, mixed>
 */
function eosite_sgrd_get_settings() {
	return Eosite_Sgrd_Catalog::get_settings();
}

/**
 * Activation hook: seed non-autoloaded settings cleanly.
 */
function eosite_sgrd_activate() {
	if ( false === get_option( EOSITE_SGRD_OPT_CFG, false ) ) {
		add_option( EOSITE_SGRD_OPT_CFG, Eosite_Sgrd_Catalog::get_default_settings(), '', false );
	}
	Eosite_Sgrd_Catalog::sync_cron_schedule( Eosite_Sgrd_Catalog::get_settings() );
}
register_activation_hook( __FILE__, 'eosite_sgrd_activate' );

/**
 * Deactivation hook: unschedule weekly compliance digest cleanly.
 */
function eosite_sgrd_deactivate() {
	wp_clear_scheduled_hook( 'eosite_sgrd_weekly_audit' );
}
register_deactivation_hook( __FILE__, 'eosite_sgrd_deactivate' );

/**
 * Boot ShelfGrid modules.
 */
function eosite_sgrd_boot() {
	Eosite_Sgrd_Catalog::init();
	Eosite_Sgrd_Shortcodes::init();
	Eosite_Sgrd_Rest::init();
	if ( is_admin() ) {
		Eosite_Sgrd_Admin::init();
	}
	Eosite_Sgrd_Cli::init();
}
add_action( 'plugins_loaded', 'eosite_sgrd_boot' );
