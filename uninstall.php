<?php
/**
 * Uninstall cleanup for ShelfPulse.
 *
 * @package ShelfPulse
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'shelfpulse_settings' );
delete_option( 'shelfpulse_catalog' );
delete_option( 'shelfpulse_health_report' );
delete_transient( 'shelfpulse_telemetry_summary' );
wp_clear_scheduled_hook( 'shelfpulse_weekly_health_cron' );

global $wpdb;
$table = $wpdb->prefix . 'shelfpulse_clicks';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Clean plugin uninstall drop.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
