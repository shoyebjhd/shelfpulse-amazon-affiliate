<?php
/**
 * ShelfPulse ASIN, Link Tag Compliance & CDN Image Health Monitor
 *
 * @package ShelfPulse
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ShelfPulse_Health {

	/**
	 * Scan published posts, pages, and catalog items for affiliate compliance issues.
	 *
	 * @param bool $probe_images Whether to execute HTTP HEAD requests against catalog images.
	 * @return array<string, mixed>
	 */
	public static function run_scan( $probe_images = false ) {
		$settings = shelfpulse_get_settings();
		$catalog  = shelfpulse_get_catalog();

		$allowed_tags = array();
		if ( '' !== trim( (string) $settings['default_tag'] ) ) {
			$allowed_tags[] = strtolower( trim( (string) $settings['default_tag'] ) );
		}
		foreach ( (array) $settings['geo_tags'] as $g_tag ) {
			if ( '' !== trim( (string) $g_tag ) ) {
				$allowed_tags[] = strtolower( trim( (string) $g_tag ) );
			}
		}
		$allowed_tags = array_unique( $allowed_tags );

		$post_types = get_post_types( array( 'public' => true ) );
		unset( $post_types['attachment'] );

		$posts = get_posts(
			array(
				'post_type'      => array_values( $post_types ),
				'post_status'    => 'publish',
				'posts_per_page' => 250,
				'no_found_rows'  => true,
			)
		);

		$issues        = array();
		$scanned_links = 0;
		$healthy_links = 0;

		foreach ( $posts as $post ) {
			$content = (string) $post->post_content;

			// Scan raw Amazon anchor links inside content.
			if ( preg_match_all( '/<a\b[^>]*href=["\'](https?:\/\/(?:www\.)?(?:amazon\.[a-z.]{2,6}|amzn\.to)\/[^"\']+)["\'][^>]*>/i', $content, $matches, PREG_SET_ORDER ) ) {
				foreach ( $matches as $match ) {
					$full_tag = $match[0];
					$url      = $match[1];
					++$scanned_links;

					$is_short = false !== stripos( $url, 'amzn.to/' );
					$tag_ok   = $is_short || ( preg_match( '/[?&]tag=([a-zA-Z0-9._-]+)/', $url, $t_match ) && ( empty( $allowed_tags ) || in_array( strtolower( $t_match[1] ), $allowed_tags, true ) ) );
					$rel_ok   = false !== stripos( $full_tag, 'sponsored' );

					$asin = '';
					if ( preg_match( '/\/(?:dp|gp\/product)\/([A-Z0-9]{10})/i', $url, $a_match ) ) {
						$asin = strtoupper( $a_match[1] );
					}

					if ( ! $tag_ok ) {
						$issues[] = array(
							'post_id'    => (int) $post->ID,
							'post_title' => $post->post_title,
							'severity'   => 'high',
							'type'       => 'missing_tag',
							'target'     => $url,
							'detail'     => __( 'Amazon URL is missing or mismatched Associates tag= parameter.', 'shelfpulse' ),
						);
					} elseif ( ! $rel_ok ) {
						$issues[] = array(
							'post_id'    => (int) $post->ID,
							'post_title' => $post->post_title,
							'severity'   => 'medium',
							'type'       => 'missing_sponsored',
							'target'     => $url,
							'detail'     => __( 'Affiliate link lacks rel="sponsored" attribute.', 'shelfpulse' ),
						);
					} elseif ( '' === $asin && ! $is_short ) {
						$issues[] = array(
							'post_id'    => (int) $post->ID,
							'post_title' => $post->post_title,
							'severity'   => 'low',
							'type'       => 'non_canonical',
							'target'     => $url,
							'detail'     => __( 'Amazon link does not use canonical /dp/{ASIN}/ structure.', 'shelfpulse' ),
						);
					} else {
						++$healthy_links;
					}
				}
			}

			// Scan ShelfPulse shortcode ASIN references against catalog.
			if ( preg_match_all( '/\[shelfpulse_[a-z_]+[^\]]*(?:id|ids)=["\']([^"\']+)["\']/', $content, $sc_matches ) ) {
				foreach ( $sc_matches[1] as $id_list ) {
					$parts = array_filter( array_map( 'trim', explode( ',', $id_list ) ) );
					foreach ( $parts as $raw_id ) {
						++$scanned_links;
						$clean = shelfpulse_sanitize_asin( $raw_id );
						if ( '' === $clean ) {
							$issues[] = array(
								'post_id'    => (int) $post->ID,
								'post_title' => $post->post_title,
								'severity'   => 'high',
								'type'       => 'invalid_asin',
								'target'     => $raw_id,
								'detail'     => __( 'Shortcode references a malformed ASIN (must be 10 alphanumeric characters).', 'shelfpulse' ),
							);
						} elseif ( ! isset( $catalog[ $clean ] ) ) {
							$issues[] = array(
								'post_id'    => (int) $post->ID,
								'post_title' => $post->post_title,
								'severity'   => 'medium',
								'type'       => 'uncataloged_asin',
								'target'     => $clean,
								'detail'     => __( 'Shortcode ASIN is not saved in ShelfPulse Catalog yet; renders fallback box.', 'shelfpulse' ),
							);
						} else {
							++$healthy_links;
						}
					}
				}
			}
		}

		// Check catalog records & optional CDN image probe.
		$broken_images = 0;
		foreach ( $catalog as $asin => $item ) {
			if ( '' === $item['image'] ) {
				$issues[] = array(
					'post_id'    => 0,
					'post_title' => __( 'Catalog Item', 'shelfpulse' ),
					'severity'   => 'low',
					'type'       => 'missing_image',
					'target'     => $asin,
					'detail'     => __( 'Catalog product has no image URL configured.', 'shelfpulse' ),
				);
			} elseif ( $probe_images ) {
				$resp = wp_remote_head(
					$item['image'],
					array(
						'timeout'     => 4,
						'redirection' => 2,
					)
				);
				$code = is_wp_error( $resp ) ? 0 : (int) wp_remote_retrieve_response_code( $resp );
				if ( $code < 200 || $code >= 400 ) {
					++$broken_images;
					$issues[] = array(
						'post_id'    => 0,
						'post_title' => $item['title'],
						'severity'   => 'high',
						'type'       => 'broken_image',
						'target'     => $asin,
						'detail'     => sprintf(
							/* translators: %d: HTTP status code returned by product CDN image check. */
							__( 'Product CDN image returned HTTP %d.', 'shelfpulse' ),
							$code
						),
					);
				}
			}
		}

		$report = array(
			'scanned_at'    => current_time( 'mysql', true ),
			'posts_checked' => count( $posts ),
			'links_checked' => $scanned_links,
			'healthy_links' => $healthy_links,
			'broken_images' => $broken_images,
			'issues'        => array_slice( $issues, 0, 100 ),
		);

		update_option( SHELFPULSE_OPT_HEALTH, $report, false );
		return $report;
	}

	/**
	 * Auto-repair raw Amazon links inside a post to ensure tag= and rel="sponsored noopener noreferrer".
	 *
	 * @param int $post_id Post ID to repair.
	 * @return int Number of links updated.
	 */
	public static function repair_post_links( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return 0;
		}
		$settings = shelfpulse_get_settings();
		$tag      = trim( (string) ( $settings['default_tag'] ?? '' ) );
		if ( '' === $tag ) {
			return 0;
		}

		$fixed   = 0;
		$content = (string) $post->post_content;
		$updated = preg_replace_callback(
			'/<a\b([^>]*?)href=["\'](https?:\/\/(?:www\.)?amazon\.[a-z.]{2,6}\/[^"\']+)["\']([^>]*)>/i',
			function ( $m ) use ( $tag, &$fixed ) {
				$before = $m[1];
				$url    = $m[2];
				$after  = $m[3];

				$changed = false;
				if ( ! preg_match( '/[?&]tag=/i', $url ) ) {
					$url     = add_query_arg( 'tag', $tag, $url );
					$changed = true;
				}
				$attrs = $before . 'href="' . esc_url( $url ) . '"' . $after;
				if ( false === stripos( $attrs, 'rel=' ) ) {
					$attrs  .= ' rel="sponsored noopener noreferrer"';
					$changed = true;
				} elseif ( false === stripos( $attrs, 'sponsored' ) ) {
					$attrs   = preg_replace( '/rel=["\']([^"\']*)["\']/i', 'rel="$1 sponsored noopener"', $attrs );
					$changed = true;
				}
				if ( $changed ) {
					++$fixed;
				}
				return '<a' . $attrs . '>';
			},
			$content
		);

		if ( $fixed > 0 && is_string( $updated ) && $updated !== $content ) {
			wp_update_post(
				array(
					'ID'           => (int) $post_id,
					'post_content' => wp_slash( $updated ),
				)
			);
		}
		return $fixed;
	}
}
