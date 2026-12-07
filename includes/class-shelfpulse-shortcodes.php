<?php
/**
 * ShelfPulse Shortcodes & Content Filter Renderer
 *
 * @package ShelfPulse
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ShelfPulse_Shortcodes {

	/**
	 * Track whether frontend styles/scripts need to be enqueued.
	 *
	 * @var bool
	 */
	private static $assets_needed = false;

	/**
	 * Track whether disclosure banner has already been output on current page.
	 *
	 * @var bool
	 */
	private static $disclosure_shown = false;

	/**
	 * Register frontend shortcodes and asset enqueue hooks.
	 */
	public static function init() {
		add_shortcode( 'shelfpulse_box', array( __CLASS__, 'render_box' ) );
		add_shortcode( 'shelfpulse_picks', array( __CLASS__, 'render_picks' ) );
		add_shortcode( 'shelfpulse_compare', array( __CLASS__, 'render_compare' ) );
		add_shortcode( 'shelfpulse_verdict', array( __CLASS__, 'render_verdict' ) );
		add_shortcode( 'shelfpulse_bom', array( __CLASS__, 'render_bom' ) );
		add_shortcode( 'shelfpulse_cta', array( __CLASS__, 'render_cta' ) );
		add_shortcode( 'shelfpulse_sticky', array( __CLASS__, 'render_sticky' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_filter( 'the_content', array( __CLASS__, 'auto_tag_content_links' ), 20 );
	}

	/**
	 * Register zero-bloat CSS & click-beacon JS.
	 */
	public static function register_assets() {
		wp_register_style(
			'shelfpulse-front',
			SHELFPULSE_URL . 'assets/front.css',
			array(),
			SHELFPULSE_VERSION
		);
		wp_register_script(
			'shelfpulse-front',
			SHELFPULSE_URL . 'assets/front.js',
			array(),
			SHELFPULSE_VERSION,
			true
		);
		wp_localize_script(
			'shelfpulse-front',
			'ShelfPulseFront',
			array(
				'endpoint' => esc_url_raw( rest_url( 'shelfpulse/v1/hit' ) ),
				'postId'   => is_singular() ? (int) get_queried_object_id() : 0,
			)
		);
	}

	/**
	 * Enqueue frontend stylesheet & beacon script once per rendered shortcode.
	 */
	private static function enqueue_assets() {
		if ( ! self::$assets_needed ) {
			wp_enqueue_style( 'shelfpulse-front' );
			wp_enqueue_script( 'shelfpulse-front' );
			self::$assets_needed = true;
		}
	}

	/**
	 * Optional automatic tag= + rel="sponsored" enrichment on bare Amazon links inside posts.
	 *
	 * @param string $content Post content HTML.
	 * @return string
	 */
	public static function auto_tag_content_links( $content ) {
		$settings = shelfpulse_get_settings();
		if ( empty( $settings['auto_tag_content'] ) || '' === trim( (string) $settings['default_tag'] ) || ! is_string( $content ) ) {
			return $content;
		}
		if ( false === stripos( $content, 'amazon.' ) ) {
			return $content;
		}

		$tag = trim( (string) $settings['default_tag'] );
		return (string) preg_replace_callback(
			'/<a\b([^>]*?)href=["\'](https?:\/\/(?:www\.)?amazon\.[a-z.]{2,6}\/[^"\']+)["\']([^>]*)>/i',
			function ( $m ) use ( $tag ) {
				$url   = $m[2];
				$attrs = $m[1] . 'href="' . esc_url( false === stripos( $url, 'tag=' ) ? add_query_arg( 'tag', $tag, $url ) : $url ) . '"' . $m[3];
				if ( false === stripos( $attrs, 'rel=' ) ) {
					$attrs .= ' rel="sponsored noopener noreferrer"';
				} elseif ( false === stripos( $attrs, 'sponsored' ) ) {
					$attrs = preg_replace( '/rel=["\']([^"\']*)["\']/i', 'rel="$1 sponsored noopener"', $attrs );
				}
				return '<a' . $attrs . '>';
			},
			$content
		);
	}

	/**
	 * Resolve product entry from catalog or build fallback object from shortcode attributes.
	 *
	 * @param string               $asin Sanitized ASIN.
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return array<string, mixed>
	 */
	private static function resolve_product( $asin, $atts = array() ) {
		$catalog = shelfpulse_get_catalog();
		$base    = isset( $catalog[ $asin ] ) ? $catalog[ $asin ] : shelfpulse_normalize_product( array( 'asin' => $asin ) );

		foreach ( array( 'title', 'badge', 'price', 'cta', 'image', 'store', 'rating' ) as $field ) {
			if ( ! empty( $atts[ $field ] ) ) {
				$base[ $field ] = ( 'image' === $field ) ? esc_url_raw( (string) $atts[ $field ] ) : sanitize_text_field( (string) $atts[ $field ] );
			}
		}
		if ( '' === $base['title'] ) {
			/* translators: %s: 10-character Amazon ASIN identifier. */
			$base['title'] = sprintf( __( 'Featured Product (%s)', 'shelfpulse' ), $asin );
		}
		return $base;
	}

	/**
	 * Optional subtle disclosure note output once per page.
	 *
	 * @return string
	 */
	private static function maybe_disclosure() {
		if ( self::$disclosure_shown ) {
			return '';
		}
		$settings = shelfpulse_get_settings();
		if ( empty( $settings['show_disclosure'] ) || '' === trim( (string) $settings['disclosure_text'] ) ) {
			return '';
		}
		self::$disclosure_shown = true;
		return '<p class="sp-disclosure">' . esc_html( (string) $settings['disclosure_text'] ) . '</p>';
	}

	/**
	 * Render `[shelfpulse_box id="ASIN"]` showcase card.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_box( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => '',
				'store' => '',
				'title' => '',
				'badge' => '',
				'price' => '',
				'cta'   => '',
				'image' => '',
			),
			$atts,
			'shelfpulse_box'
		);
		$asin = shelfpulse_sanitize_asin( (string) $atts['id'] );
		if ( '' === $asin ) {
			return '';
		}

		self::enqueue_assets();
		$settings = shelfpulse_get_settings();
		$prod     = self::resolve_product( $asin, $atts );
		$url      = shelfpulse_build_url( $asin, 'box', (string) $atts['store'] );
		$cta      = '' !== $prod['cta'] ? $prod['cta'] : (string) $settings['default_cta'];
		$specs    = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n|\|/', (string) $prod['specs'] ) ) );

		ob_start();
		?>
		<aside class="sp-box" data-sp-asin="<?php echo esc_attr( $asin ); ?>" data-sp-slot="box">
			<?php if ( '' !== $prod['badge'] ) : ?>
				<span class="sp-badge"><?php echo esc_html( $prod['badge'] ); ?></span>
			<?php endif; ?>
			<div class="sp-box-grid">
				<?php if ( '' !== $prod['image'] ) : ?>
					<a class="sp-box-media" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sp-track="1">
						<img src="<?php echo esc_url( $prod['image'] ); ?>" alt="<?php echo esc_attr( $prod['title'] ); ?>" loading="lazy" decoding="async">
					</a>
				<?php endif; ?>
				<div class="sp-box-body">
					<h3 class="sp-title"><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sp-track="1"><?php echo esc_html( $prod['title'] ); ?></a></h3>
					<?php if ( ! empty( $specs ) ) : ?>
						<ul class="sp-specs">
							<?php foreach ( array_slice( $specs, 0, 5 ) as $line ) : ?>
								<li><?php echo esc_html( $line ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<div class="sp-box-foot">
						<?php if ( '' !== $prod['price'] ) : ?>
							<span class="sp-price"><?php echo esc_html( $prod['price'] ); ?></span>
						<?php endif; ?>
						<a class="sp-cta" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sp-track="1"><?php echo esc_html( $cta ); ?></a>
					</div>
				</div>
			</div>
		</aside>
		<?php
		return (string) ob_get_clean() . self::maybe_disclosure();
	}

	/**
	 * Render `[shelfpulse_picks ids="ASIN1,ASIN2,ASIN3"]` responsive Quick-Picks Grid.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_picks( $atts ) {
		$atts = shortcode_atts(
			array(
				'ids'   => '',
				'store' => '',
				'title' => __( 'Top Recommended Picks', 'shelfpulse' ),
			),
			$atts,
			'shelfpulse_picks'
		);
		$asins = array_values( array_filter( array_map( 'shelfpulse_sanitize_asin', explode( ',', (string) $atts['ids'] ) ) ) );
		if ( empty( $asins ) ) {
			return '';
		}

		self::enqueue_assets();
		$settings = shelfpulse_get_settings();

		ob_start();
		?>
		<section class="sp-picks-wrap">
			<?php if ( '' !== trim( (string) $atts['title'] ) ) : ?>
				<div class="sp-section-head">
					<h3><?php echo esc_html( (string) $atts['title'] ); ?></h3>
				</div>
			<?php endif; ?>
			<div class="sp-picks-grid">
				<?php foreach ( array_slice( $asins, 0, 4 ) as $asin ) : ?>
					<?php
					$prod  = self::resolve_product( $asin );
					$url   = shelfpulse_build_url( $asin, 'picks', (string) $atts['store'] );
					$cta   = '' !== $prod['cta'] ? $prod['cta'] : (string) $settings['default_cta'];
					$specs = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n|\|/', (string) $prod['specs'] ) ) );
					?>
					<article class="sp-pick-card" data-sp-asin="<?php echo esc_attr( $asin ); ?>" data-sp-slot="picks">
						<?php if ( '' !== $prod['badge'] ) : ?>
							<span class="sp-badge"><?php echo esc_html( $prod['badge'] ); ?></span>
						<?php endif; ?>
						<?php if ( '' !== $prod['image'] ) : ?>
							<a class="sp-pick-img" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sp-track="1">
								<img src="<?php echo esc_url( $prod['image'] ); ?>" alt="<?php echo esc_attr( $prod['title'] ); ?>" loading="lazy" decoding="async">
							</a>
						<?php endif; ?>
						<h4 class="sp-pick-title"><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sp-track="1"><?php echo esc_html( $prod['title'] ); ?></a></h4>
						<?php if ( ! empty( $specs ) ) : ?>
							<p class="sp-pick-note"><?php echo esc_html( $specs[0] ); ?></p>
						<?php endif; ?>
						<div class="sp-pick-foot">
							<?php if ( '' !== $prod['price'] ) : ?>
								<span class="sp-price"><?php echo esc_html( $prod['price'] ); ?></span>
							<?php endif; ?>
							<a class="sp-cta sp-cta-sm" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sp-track="1"><?php echo esc_html( $cta ); ?></a>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
		return (string) ob_get_clean() . self::maybe_disclosure();
	}

	/**
	 * Render `[shelfpulse_compare ids="ASIN1,ASIN2,ASIN3"]` responsive comparison table.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_compare( $atts ) {
		$atts = shortcode_atts(
			array(
				'ids'       => '',
				'store'     => '',
				'highlight' => '',
			),
			$atts,
			'shelfpulse_compare'
		);
		$asins = array_values( array_filter( array_map( 'shelfpulse_sanitize_asin', explode( ',', (string) $atts['ids'] ) ) ) );
		if ( empty( $asins ) ) {
			return '';
		}
		$highlight = shelfpulse_sanitize_asin( (string) $atts['highlight'] );
		if ( '' === $highlight ) {
			$highlight = $asins[0];
		}

		self::enqueue_assets();
		$settings = shelfpulse_get_settings();
		$items    = array();
		foreach ( array_slice( $asins, 0, 5 ) as $asin ) {
			$items[ $asin ] = self::resolve_product( $asin );
		}

		ob_start();
		?>
		<div class="sp-compare-wrap">
			<table class="sp-compare-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Product', 'shelfpulse' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Key Highlight', 'shelfpulse' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Rating / Price', 'shelfpulse' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Action', 'shelfpulse' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $items as $asin => $prod ) : ?>
						<?php
						$url   = shelfpulse_build_url( $asin, 'compare', (string) $atts['store'] );
						$cta   = '' !== $prod['cta'] ? $prod['cta'] : (string) $settings['default_cta'];
						$specs = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n|\|/', (string) $prod['specs'] ) ) );
						$row_c = ( $asin === $highlight ) ? 'sp-row-highlight' : '';
						?>
						<tr class="<?php echo esc_attr( $row_c ); ?>" data-sp-asin="<?php echo esc_attr( $asin ); ?>" data-sp-slot="compare">
							<td>
								<div class="sp-cmp-prod">
									<?php if ( '' !== $prod['image'] ) : ?>
										<img src="<?php echo esc_url( $prod['image'] ); ?>" alt="<?php echo esc_attr( $prod['title'] ); ?>" loading="lazy" width="56" height="56">
									<?php endif; ?>
									<div>
										<?php if ( '' !== $prod['badge'] ) : ?>
											<span class="sp-badge sp-badge-inline"><?php echo esc_html( $prod['badge'] ); ?></span>
										<?php endif; ?>
										<a class="sp-cmp-title" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sp-track="1"><?php echo esc_html( $prod['title'] ); ?></a>
									</div>
								</div>
							</td>
							<td><?php echo esc_html( ! empty( $specs ) ? implode( ' · ', array_slice( $specs, 0, 2 ) ) : '—' ); ?></td>
							<td>
								<?php if ( '' !== $prod['rating'] ) : ?>
									<span class="sp-rating"><?php echo esc_html( $prod['rating'] ); ?> ★</span>
								<?php endif; ?>
								<?php if ( '' !== $prod['price'] ) : ?>
									<div class="sp-price-sm"><?php echo esc_html( $prod['price'] ); ?></div>
								<?php endif; ?>
							</td>
							<td>
								<a class="sp-cta sp-cta-sm" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sp-track="1"><?php echo esc_html( $cta ); ?></a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		return (string) ob_get_clean() . self::maybe_disclosure();
	}

	/**
	 * Render `[shelfpulse_verdict id="ASIN"]` Pros/Cons editorial verdict card.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_verdict( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'      => '',
				'store'   => '',
				'heading' => __( 'Editor Verdict', 'shelfpulse' ),
				'summary' => '',
			),
			$atts,
			'shelfpulse_verdict'
		);
		$asin = shelfpulse_sanitize_asin( (string) $atts['id'] );
		if ( '' === $asin ) {
			return '';
		}
		self::enqueue_assets();
		$prod     = self::resolve_product( $asin );
		$url      = shelfpulse_build_url( $asin, 'verdict', (string) $atts['store'] );
		$settings = shelfpulse_get_settings();
		$cta      = '' !== $prod['cta'] ? $prod['cta'] : (string) $settings['default_cta'];
		$pros     = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n|\|/', (string) $prod['pros'] ) ) );
		$cons     = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n|\|/', (string) $prod['cons'] ) ) );

		ob_start();
		?>
		<aside class="sp-verdict" data-sp-asin="<?php echo esc_attr( $asin ); ?>" data-sp-slot="verdict">
			<div class="sp-verdict-head">
				<span class="sp-badge"><?php echo esc_html( (string) $atts['heading'] ); ?></span>
				<h3><?php echo esc_html( $prod['title'] ); ?></h3>
				<?php if ( '' !== trim( (string) $atts['summary'] ) ) : ?>
					<p><?php echo esc_html( (string) $atts['summary'] ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( ! empty( $pros ) || ! empty( $cons ) ) : ?>
				<div class="sp-pros-cons">
					<?php if ( ! empty( $pros ) ) : ?>
						<div class="sp-col sp-pros">
							<strong><?php esc_html_e( 'Why It Wins', 'shelfpulse' ); ?></strong>
							<ul>
								<?php foreach ( $pros as $p ) : ?>
									<li><?php echo esc_html( $p ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $cons ) ) : ?>
						<div class="sp-col sp-cons">
							<strong><?php esc_html_e( 'Tradeoffs', 'shelfpulse' ); ?></strong>
							<ul>
								<?php foreach ( $cons as $c ) : ?>
									<li><?php echo esc_html( $c ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="sp-verdict-foot">
				<a class="sp-cta" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sp-track="1"><?php echo esc_html( $cta ); ?></a>
			</div>
		</aside>
		<?php
		return (string) ob_get_clean() . self::maybe_disclosure();
	}

	/**
	 * Render `[shelfpulse_bom ids="ASIN1,ASIN2"]` compact Bill-of-Materials checklist.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_bom( $atts ) {
		$atts = shortcode_atts(
			array(
				'ids'   => '',
				'store' => '',
				'title' => __( 'Build & Gear Bill of Materials', 'shelfpulse' ),
			),
			$atts,
			'shelfpulse_bom'
		);
		$asins = array_values( array_filter( array_map( 'shelfpulse_sanitize_asin', explode( ',', (string) $atts['ids'] ) ) ) );
		if ( empty( $asins ) ) {
			return '';
		}
		self::enqueue_assets();

		ob_start();
		?>
		<aside class="sp-bom">
			<h4><?php echo esc_html( (string) $atts['title'] ); ?></h4>
			<ul class="sp-bom-list">
				<?php foreach ( $asins as $asin ) : ?>
					<?php
					$prod = self::resolve_product( $asin );
					$url  = shelfpulse_build_url( $asin, 'bom', (string) $atts['store'] );
					?>
					<li data-sp-asin="<?php echo esc_attr( $asin ); ?>" data-sp-slot="bom">
						<span class="sp-bom-name"><?php echo esc_html( $prod['title'] ); ?></span>
						<span class="sp-bom-right">
							<?php if ( '' !== $prod['price'] ) : ?>
								<em><?php echo esc_html( $prod['price'] ); ?></em>
							<?php endif; ?>
							<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sp-track="1"><?php esc_html_e( 'View ->', 'shelfpulse' ); ?></a>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</aside>
		<?php
		return (string) ob_get_clean() . self::maybe_disclosure();
	}

	/**
	 * Render `[shelfpulse_cta id="ASIN"]` compact conversion button shortcode inline.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_cta( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => '',
				'store' => '',
				'label' => '',
				'price' => '',
			),
			$atts,
			'shelfpulse_cta'
		);
		$asin = shelfpulse_sanitize_asin( (string) $atts['id'] );
		if ( '' === $asin ) {
			return '';
		}
		self::enqueue_assets();
		$settings = shelfpulse_get_settings();
		$prod     = self::resolve_product( $asin, $atts );
		$url      = shelfpulse_build_url( $asin, 'cta', (string) $atts['store'] );
		$label    = '' !== trim( (string) $atts['label'] ) ? (string) $atts['label'] : ( '' !== $prod['cta'] ? $prod['cta'] : (string) $settings['default_cta'] );
		$price    = '' !== trim( (string) $prod['price'] ) ? ' (' . $prod['price'] . ')' : '';

		return sprintf(
			'<a class="sp-cta sp-cta-inline" data-sp-asin="%1$s" data-sp-slot="cta" data-sp-track="1" href="%2$s" target="_blank" rel="sponsored noopener noreferrer">%3$s%4$s</a>',
			esc_attr( $asin ),
			esc_url( $url ),
			esc_html( $label ),
			esc_html( $price )
		);
	}

	/**
	 * Render `[shelfpulse_sticky id="ASIN"]` sticky product bar pinned cleanly to bottom viewport.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_sticky( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => '',
				'store' => '',
				'label' => '',
			),
			$atts,
			'shelfpulse_sticky'
		);
		$asin = shelfpulse_sanitize_asin( (string) $atts['id'] );
		if ( '' === $asin ) {
			return '';
		}
		self::enqueue_assets();
		$settings = shelfpulse_get_settings();
		$prod     = self::resolve_product( $asin, $atts );
		$url      = shelfpulse_build_url( $asin, 'sticky', (string) $atts['store'] );
		$label    = '' !== trim( (string) $atts['label'] ) ? (string) $atts['label'] : ( '' !== $prod['cta'] ? $prod['cta'] : (string) $settings['default_cta'] );

		ob_start();
		?>
		<div class="sp-sticky-bar" data-sp-asin="<?php echo esc_attr( $asin ); ?>" data-sp-slot="sticky">
			<div class="sp-sticky-info">
				<?php if ( '' !== $prod['badge'] ) : ?>
					<span class="sp-badge sp-badge-inline"><?php echo esc_html( $prod['badge'] ); ?></span>
				<?php endif; ?>
				<strong><?php echo esc_html( $prod['title'] ); ?></strong>
			</div>
			<div class="sp-sticky-act">
				<?php if ( '' !== $prod['price'] ) : ?>
					<span class="sp-price"><?php echo esc_html( $prod['price'] ); ?></span>
				<?php endif; ?>
				<a class="sp-cta sp-cta-sm" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sp-track="1"><?php echo esc_html( $label ); ?></a>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
