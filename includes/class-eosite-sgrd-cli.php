<?php
/**
 * WP-CLI commands for EOSITE ShelfDeck.
 *
 * @package Eosite_ShelfDeck_Affiliate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Eosite_Sgrd_Cli
 */
class Eosite_Sgrd_Cli {

	/**
	 * Register WP-CLI command namespace.
	 */
	public static function init() {
		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' ) ) {
			WP_CLI::add_command( 'eosite-sgrd', __CLASS__ );
		}
	}

	/**
	 * Run link compliance and optional image probe audit.
	 *
	 * ## OPTIONS
	 * [--probe-images]
	 * : Send HTTP HEAD probes to external product thumbnail URLs.
	 *
	 * @param array<int, string>   $args       Positional args.
	 * @param array<string, mixed> $assoc_args Flags.
	 */
	public function audit( $args, $assoc_args ) {
		$rep = Eosite_Sgrd_Catalog::run_health_audit( ! empty( $assoc_args['probe-images'] ) );
		WP_CLI::log( sprintf( 'EOSITE ShelfDeck v%s | Posts: %d | Links Checked: %d | Healthy: %d | Issues: %d', EOSITE_SGRD_VERSION, $rep['posts_checked'], $rep['links_checked'], $rep['healthy_links'], count( $rep['issues'] ) ) );
	}
}
