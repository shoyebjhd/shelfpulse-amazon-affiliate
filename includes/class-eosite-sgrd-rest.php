<?php
/**
 * REST API endpoints for EOSITE ShelfDeck Studio & cookieless click beacon.
 *
 * @package Eosite_ShelfDeck_Affiliate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Eosite_Sgrd_Rest
 */
class Eosite_Sgrd_Rest {

	/**
	 * Register REST init hook.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Admin capability check.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Register routes under eosite-sgrd/v1.
	 */
	public static function register_routes() {
		register_rest_route(
			'eosite-sgrd/v1',
			'/hit',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'record_hit' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'eosite-sgrd/v1',
			'/settings',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'save_settings' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);

		register_rest_route(
			'eosite-sgrd/v1',
			'/product',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'save_product' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);

		register_rest_route(
			'eosite-sgrd/v1',
			'/product-delete',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'delete_product' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);

		register_rest_route(
			'eosite-sgrd/v1',
			'/audit',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'run_audit' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);

		register_rest_route(
			'eosite-sgrd/v1',
			'/export-catalog',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'export_catalog' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);

		register_rest_route(
			'eosite-sgrd/v1',
			'/import-csv',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'import_csv' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
			)
		);
	}

	/**
	 * Public cookieless aggregate click beacon (POST /hit).
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response
	 */
	public static function record_hit( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$slug   = isset( $params['slug'] ) ? sanitize_key( (string) $params['slug'] ) : '';
		$slot   = isset( $params['slot'] ) ? sanitize_key( (string) $params['slot'] ) : 'box';

		if ( '' === $slug || ! Eosite_Sgrd_Catalog::find_product( $slug ) ) {
			return new WP_REST_Response( array( 'ok' => false ), 400 );
		}

		Eosite_Sgrd_Catalog::record_click( $slug, $slot );
		return new WP_REST_Response( array( 'ok' => true ), 202 );
	}

	/**
	 * POST /settings
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function save_settings( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$clean  = Eosite_Sgrd_Catalog::sanitize_settings( is_array( $params ) ? $params : array() );
		update_option( EOSITE_SGRD_OPT_CFG, $clean, false );
		Eosite_Sgrd_Catalog::sync_cron_schedule( $clean );
		return rest_ensure_response(
			array(
				'saved'    => true,
				'settings' => $clean,
				'next_run' => wp_next_scheduled( 'eosite_sgrd_weekly_audit' ),
			)
		);
	}

	/**
	 * POST /product
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function save_product( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$norm   = Eosite_Sgrd_Catalog::normalize_product( is_array( $params ) ? $params : array() );
		if ( ! $norm || ( '' === $norm['merchant_url'] && '' === $norm['asin'] ) ) {
			return new WP_Error( 'invalid_product', __( 'Provide a valid slug plus either a custom merchant URL or 10-character ASIN.', 'eosite-shelfdeck-affiliate' ), array( 'status' => 400 ) );
		}

		$catalog                  = Eosite_Sgrd_Catalog::get_catalog();
		$catalog[ $norm['slug'] ] = $norm;
		update_option( EOSITE_SGRD_OPT_CATALOG, $catalog, false );

		return rest_ensure_response(
			array(
				'saved'   => true,
				'product' => $norm,
				'count'   => count( $catalog ),
			)
		);
	}

	/**
	 * POST /product-delete
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function delete_product( WP_REST_Request $request ) {
		$params  = $request->get_json_params();
		$slug    = isset( $params['slug'] ) ? sanitize_key( (string) $params['slug'] ) : '';
		$catalog = Eosite_Sgrd_Catalog::get_catalog();
		unset( $catalog[ $slug ] );
		update_option( EOSITE_SGRD_OPT_CATALOG, $catalog, false );

		return rest_ensure_response(
			array(
				'deleted' => true,
				'count'   => count( $catalog ),
			)
		);
	}

	/**
	 * POST /audit
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response
	 */
	public static function run_audit( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$probe  = ! empty( $params['probe_images'] );
		return rest_ensure_response( Eosite_Sgrd_Catalog::run_health_audit( $probe ) );
	}

	/**
	 * GET /export-catalog
	 *
	 * @return WP_REST_Response
	 */
	public static function export_catalog() {
		return rest_ensure_response( Eosite_Sgrd_Catalog::export_catalog_json() );
	}

	/**
	 * POST /import-csv
	 *
	 * @param WP_REST_Request $request Request object.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function import_csv( WP_REST_Request $request ) {
		$params  = $request->get_json_params();
		$csv     = is_array( $params ) && isset( $params['csv'] ) ? (string) $params['csv'] : '';
		$replace = is_array( $params ) && ! empty( $params['replace'] );

		if ( '' === trim( $csv ) ) {
			return new WP_Error( 'empty_csv', __( 'Provide CSV catalog text to import.', 'eosite-shelfdeck-affiliate' ), array( 'status' => 400 ) );
		}

		$res = Eosite_Sgrd_Catalog::import_catalog_csv( $csv, $replace );
		if ( empty( $res['ok'] ) ) {
			return new WP_Error( 'csv_import_failed', (string) $res['message'], array( 'status' => 400 ) );
		}
		return rest_ensure_response( $res );
	}
}
