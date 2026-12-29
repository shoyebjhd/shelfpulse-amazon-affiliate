<?php
/**
 * Uninstall cleanup for EOSITE ShelfDeck.
 *
 * @package Eosite_ShelfDeck_Affiliate
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

wp_clear_scheduled_hook( 'eosite_sgrd_weekly_audit' );
delete_option( 'eosite_sgrd_settings' );
delete_option( 'eosite_sgrd_catalog' );
delete_option( 'eosite_sgrd_click_stats' );
delete_option( 'eosite_sgrd_health_report' );
