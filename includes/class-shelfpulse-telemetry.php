<?php
/**
 * ShelfPulse Zero-Cookie Aggregate Click Telemetry & REST API
 *
 * @package ShelfPulse
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ShelfPulse_Telemetry {

	/**
	 * Register REST API endpoint for cookieless click attribution.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Create custom telemetry table via dbDelta.
	 */
	public static function create_table() {
		global $wpdb;
		$table_name      = $wpdb->prefix . 'shelfpulse_clicks';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			hit_date date NOT NULL,
			asin varchar(16) NOT NULL DEFAULT '',
			slot varchar(32) NOT NULL DEFAULT 'box',
			post_id bigint(20) unsigned NOT NULL DEFAULT 0,
			clicks int(11) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_metric (hit_date, asin, slot, post_id),
			KEY idx_date (hit_date),
			KEY idx_asin (asin)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Register REST API route `/shelfpulse/v1/hit`.
	 */
	public static function register_routes() {
		register_rest_route(
			'shelfpulse/v1',
			'/hit',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'record_hit' ),
				'args'                => array(
					'asin'    => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'shelfpulse_sanitize_asin',
					),
					'slot'    => array(
						'required'          => false,
						'type'              => 'string',
						'default'           => 'box',
						'sanitize_callback' => 'sanitize_key',
					),
					'post_id' => array(
						'required'          => false,
						'type'              => 'integer',
						'default'           => 0,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Increment daily click counter with zero cookies or PII stored.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response
	 */
	public static function record_hit( $request ) {
		global $wpdb;
		$asin    = shelfpulse_sanitize_asin( (string) $request->get_param( 'asin' ) );
		$slot    = sanitize_key( (string) $request->get_param( 'slot' ) );
		$post_id = absint( $request->get_param( 'post_id' ) );

		if ( '' === $asin ) {
			return new WP_REST_Response( array( 'ok' => false ), 400 );
		}
		if ( '' === $slot ) {
			$slot = 'box';
		}

		$table = $wpdb->prefix . 'shelfpulse_clicks';
		$today = gmdate( 'Y-m-d' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cookieless aggregate telemetry write.
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (hit_date, asin, slot, post_id, clicks) VALUES (%s, %s, %s, %d, 1) ON DUPLICATE KEY UPDATE clicks = clicks + 1',
				$table,
				$today,
				$asin,
				substr( $slot, 0, 32 ),
				$post_id
			)
		);

		delete_transient( 'shelfpulse_telemetry_summary' );

		return new WP_REST_Response( array( 'ok' => true ), 202 );
	}

	/**
	 * Retrieve last 30 days aggregated summary for WP-Admin Studio charts.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_summary() {
		$cached = get_transient( 'shelfpulse_telemetry_summary' );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'shelfpulse_clicks';
		$since = gmdate( 'Y-m-d', strtotime( '-30 days' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached via transient cleanly.
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
		if ( $exists !== $table ) {
			return array(
				'total_30d' => 0,
				'by_asin'   => array(),
				'by_slot'   => array(),
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached via transient.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT COALESCE(SUM(clicks), 0) FROM %i WHERE hit_date >= %s', $table, $since )
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached via transient.
		$by_asin = $wpdb->get_results(
			$wpdb->prepare( 'SELECT asin, SUM(clicks) AS total_clicks FROM %i WHERE hit_date >= %s GROUP BY asin ORDER BY total_clicks DESC LIMIT 10', $table, $since ),
			ARRAY_A
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached via transient.
		$by_slot = $wpdb->get_results(
			$wpdb->prepare( 'SELECT slot, SUM(clicks) AS total_clicks FROM %i WHERE hit_date >= %s GROUP BY slot ORDER BY total_clicks DESC LIMIT 8', $table, $since ),
			ARRAY_A
		);

		$summary = array(
			'total_30d' => $total,
			'by_asin'   => is_array( $by_asin ) ? $by_asin : array(),
			'by_slot'   => is_array( $by_slot ) ? $by_slot : array(),
		);
		set_transient( 'shelfpulse_telemetry_summary', $summary, 5 * MINUTE_IN_SECONDS );
		return $summary;
	}
}
