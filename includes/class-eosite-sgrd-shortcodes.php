<?php
/**
 * Responsive zero-bloat shortcodes for EOSITE ShelfDeck.
 *
 * @package Eosite_ShelfDeck_Affiliate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Eosite_Sgrd_Shortcodes
 */
class Eosite_Sgrd_Shortcodes {

	/**
	 * Track whether frontend CSS/JS has been enqueued for current page.
	 *
	 * @var bool
	 */
	private static $assets_enqueued = false;

	/**
	 * Track whether FTC disclosure was already printed on current page.
	 *
	 * @var bool
	 */
	private static $disclosure_shown = false;

	/**
	 * Register shortcodes, native Gutenberg block & conditional asset registration.
	 */
	public static function init() {
		add_shortcode( 'eosite_sgrd_box', array( __CLASS__, 'render_box' ) );
		add_shortcode( 'eosite_sgrd_picks', array( __CLASS__, 'render_picks' ) );
		add_shortcode( 'eosite_sgrd_compare', array( __CLASS__, 'render_compare' ) );
		add_shortcode( 'eosite_sgrd_verdict', array( __CLASS__, 'render_verdict' ) );
		add_action( 'init', array( __CLASS__, 'register_block' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register native Gutenberg dynamic block via block.json.
	 */
	public static function register_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		register_block_type(
			EOSITE_SGRD_PATH . 'blocks/shelfdeck',
			array(
				'render_callback' => array( __CLASS__, 'render_block' ),
			)
		);
	}

	/**
	 * Server-side render callback for eosite-shelfdeck/product-showcase block.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$layout    = isset( $attributes['layout'] ) ? sanitize_key( (string) $attributes['layout'] ) : 'box';
		$ids       = isset( $attributes['ids'] ) ? sanitize_text_field( (string) $attributes['ids'] ) : '';
		$highlight = isset( $attributes['highlight'] ) ? sanitize_key( (string) $attributes['highlight'] ) : '';
		$store     = isset( $attributes['store'] ) ? sanitize_key( (string) $attributes['store'] ) : '';
		$title     = isset( $attributes['title'] ) ? sanitize_text_field( (string) $attributes['title'] ) : '';

		if ( '' === trim( $ids ) ) {
			return '';
		}
		$first = trim( explode( ',', $ids )[0] );

		switch ( $layout ) {
			case 'picks':
				return self::render_picks( array( 'ids' => $ids, 'store' => $store, 'title' => $title ) );
			case 'compare':
				return self::render_compare( array( 'ids' => $ids, 'store' => $store, 'highlight' => $highlight ) );
			case 'verdict':
				return self::render_verdict( array( 'id' => $first, 'store' => $store ) );
			default:
				return self::render_box( array( 'id' => $first, 'store' => $store ) );
		}
	}

	/**
	 * Register lightweight frontend stylesheet & click beacon script.
	 */
	public static function register_assets() {
		wp_register_style( 'eosite-sgrd-front', EOSITE_SGRD_URL . 'assets/front.css', array(), EOSITE_SGRD_VERSION );
		wp_register_script( 'eosite-sgrd-front', EOSITE_SGRD_URL . 'assets/front.js', array(), EOSITE_SGRD_VERSION, true );
		wp_localize_script(
			'eosite-sgrd-front',
			'eositeSgrdFront',
			array(
				'endpoint' => esc_url_raw( rest_url( 'eosite-sgrd/v1/hit' ) ),
			)
		);
	}

	/**
	 * Enqueue assets only when a ShelfDeck shortcode renders on screen.
	 */
	private static function enqueue_once() {
		if ( ! self::$assets_enqueued ) {
			wp_enqueue_style( 'eosite-sgrd-front' );
			wp_enqueue_script( 'eosite-sgrd-front' );
			self::$assets_enqueued = true;
		}
	}

	/**
	 * Output FTC disclosure banner once per page when enabled.
	 *
	 * @return string
	 */
	private static function maybe_disclosure() {
		if ( self::$disclosure_shown ) {
			return '';
		}
		$cfg = Eosite_Sgrd_Catalog::get_settings();
		if ( empty( $cfg['show_disclosure'] ) || '' === trim( (string) $cfg['disclosure_text'] ) ) {
			return '';
		}
		self::$disclosure_shown = true;
		return '<p class="eosite-sgrd-disclosure">' . esc_html( (string) $cfg['disclosure_text'] ) . '</p>';
	}

	/**
	 * Render [eosite_sgrd_box id="slug"] showcase card.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_box( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => '',
				'store' => '',
			),
			$atts,
			'eosite_sgrd_box'
		);
		$prod = Eosite_Sgrd_Catalog::find_product( (string) $atts['id'] );
		if ( ! $prod ) {
			return '';
		}
		self::enqueue_once();
		$cfg   = Eosite_Sgrd_Catalog::get_settings();
		$url   = Eosite_Sgrd_Catalog::get_public_url( $prod, 'box', (string) $atts['store'] );
		$cta   = '' !== $prod['cta'] ? $prod['cta'] : (string) $cfg['default_cta'];
		$specs = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n|\|/', (string) $prod['specs'] ) ) );

		ob_start();
		?>
		<aside class="eosite-sgrd-box" data-sgrd-slug="<?php echo esc_attr( $prod['slug'] ); ?>" data-sgrd-slot="box">
			<?php if ( '' !== $prod['badge'] ) : ?>
				<span class="eosite-sgrd-badge"><?php echo esc_html( $prod['badge'] ); ?></span>
			<?php endif; ?>
			<div class="eosite-sgrd-box-grid">
				<?php if ( '' !== $prod['image'] ) : ?>
					<a class="eosite-sgrd-media" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sgrd-track="1">
						<img src="<?php echo esc_url( $prod['image'] ); ?>" alt="<?php echo esc_attr( $prod['title'] ); ?>" loading="lazy" decoding="async">
					</a>
				<?php endif; ?>
				<div class="eosite-sgrd-body">
					<h3><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sgrd-track="1"><?php echo esc_html( $prod['title'] ); ?></a></h3>
					<?php if ( ! empty( $specs ) ) : ?>
						<ul class="eosite-sgrd-specs">
							<?php foreach ( array_slice( $specs, 0, 5 ) as $sp ) : ?>
								<li><?php echo esc_html( $sp ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<div class="eosite-sgrd-foot">
						<?php if ( '' !== $prod['price'] ) : ?>
							<span class="eosite-sgrd-price"><?php echo esc_html( $prod['price'] ); ?></span>
						<?php endif; ?>
						<?php if ( '' !== $prod['rating'] ) : ?>
							<span class="eosite-sgrd-rating"><?php echo esc_html( $prod['rating'] ); ?></span>
						<?php endif; ?>
						<a class="eosite-sgrd-cta" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sgrd-track="1"><?php echo esc_html( $cta ); ?></a>
					</div>
				</div>
			</div>
		</aside>
		<?php
		return (string) ob_get_clean() . self::maybe_disclosure();
	}

	/**
	 * Render [eosite_sgrd_picks ids="a,b,c"] Quick-Picks Grid.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_picks( $atts ) {
		$atts = shortcode_atts(
			array(
				'ids'   => '',
				'store' => '',
				'title' => __( 'Top Recommended Picks', 'eosite-shelfdeck-affiliate' ),
			),
			$atts,
			'eosite_sgrd_picks'
		);
		$refs  = array_filter( array_map( 'trim', explode( ',', (string) $atts['ids'] ) ) );
		$items = array();
		foreach ( array_slice( $refs, 0, 4 ) as $ref ) {
			$p = Eosite_Sgrd_Catalog::find_product( $ref );
			if ( $p ) {
				$items[] = $p;
			}
		}
		if ( empty( $items ) ) {
			return '';
		}
		self::enqueue_once();
		$cfg = Eosite_Sgrd_Catalog::get_settings();

		ob_start();
		?>
		<section class="eosite-sgrd-picks">
			<?php if ( '' !== trim( (string) $atts['title'] ) ) : ?>
				<h3 class="eosite-sgrd-heading"><?php echo esc_html( (string) $atts['title'] ); ?></h3>
			<?php endif; ?>
			<div class="eosite-sgrd-picks-grid">
				<?php foreach ( $items as $prod ) : ?>
					<?php
					$url = Eosite_Sgrd_Catalog::get_public_url( $prod, 'picks', (string) $atts['store'] );
					$cta = '' !== $prod['cta'] ? $prod['cta'] : (string) $cfg['default_cta'];
					?>
					<article class="eosite-sgrd-pick-card" data-sgrd-slug="<?php echo esc_attr( $prod['slug'] ); ?>" data-sgrd-slot="picks">
						<?php if ( '' !== $prod['badge'] ) : ?>
							<span class="eosite-sgrd-badge"><?php echo esc_html( $prod['badge'] ); ?></span>
						<?php endif; ?>
						<h4><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sgrd-track="1"><?php echo esc_html( $prod['title'] ); ?></a></h4>
						<div class="eosite-sgrd-foot">
							<?php if ( '' !== $prod['price'] ) : ?>
								<span class="eosite-sgrd-price"><?php echo esc_html( $prod['price'] ); ?></span>
							<?php endif; ?>
							<a class="eosite-sgrd-cta" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sgrd-track="1"><?php echo esc_html( $cta ); ?></a>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
		return (string) ob_get_clean() . self::maybe_disclosure();
	}

	/**
	 * Render [eosite_sgrd_compare ids="a,b,c" highlight="a"] comparison table.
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
			'eosite_sgrd_compare'
		);
		$refs  = array_filter( array_map( 'trim', explode( ',', (string) $atts['ids'] ) ) );
		$items = array();
		foreach ( array_slice( $refs, 0, 6 ) as $ref ) {
			$p = Eosite_Sgrd_Catalog::find_product( $ref );
			if ( $p ) {
				$items[] = $p;
			}
		}
		if ( empty( $items ) ) {
			return '';
		}
		self::enqueue_once();
		$cfg       = Eosite_Sgrd_Catalog::get_settings();
		$highlight = sanitize_key( (string) $atts['highlight'] );
		if ( '' === $highlight ) {
			$highlight = $items[0]['slug'];
		}

		ob_start();
		?>
		<div class="eosite-sgrd-compare-wrap">
			<table class="eosite-sgrd-compare-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Product', 'eosite-shelfdeck-affiliate' ); ?></th>
						<th><?php esc_html_e( 'Key Highlight', 'eosite-shelfdeck-affiliate' ); ?></th>
						<th><?php esc_html_e( 'Price / Rating', 'eosite-shelfdeck-affiliate' ); ?></th>
						<th><?php esc_html_e( 'Action', 'eosite-shelfdeck-affiliate' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $items as $prod ) : ?>
						<?php
						$url   = Eosite_Sgrd_Catalog::get_public_url( $prod, 'compare', (string) $atts['store'] );
						$cta   = '' !== $prod['cta'] ? $prod['cta'] : (string) $cfg['default_cta'];
						$specs = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n|\|/', (string) $prod['specs'] ) ) );
						?>
						<tr class="<?php echo $prod['slug'] === $highlight ? 'is-highlighted' : ''; ?>" data-sgrd-slug="<?php echo esc_attr( $prod['slug'] ); ?>" data-sgrd-slot="compare">
							<td>
								<strong><?php echo esc_html( $prod['title'] ); ?></strong>
								<?php if ( '' !== $prod['badge'] ) : ?>
									<span class="eosite-sgrd-badge"><?php echo esc_html( $prod['badge'] ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo ! empty( $specs ) ? esc_html( $specs[0] ) : '—'; ?></td>
							<td><?php echo esc_html( trim( $prod['price'] . ' ' . $prod['rating'] ) ); ?></td>
							<td><a class="eosite-sgrd-cta" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sgrd-track="1"><?php echo esc_html( $cta ); ?></a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
		return (string) ob_get_clean() . self::maybe_disclosure();
	}

	/**
	 * Render [eosite_sgrd_verdict id="slug"] Pros & Cons Editorial Verdict Card.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_verdict( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => '',
				'store' => '',
			),
			$atts,
			'eosite_sgrd_verdict'
		);
		$prod = Eosite_Sgrd_Catalog::find_product( (string) $atts['id'] );
		if ( ! $prod ) {
			return '';
		}
		self::enqueue_once();
		$cfg  = Eosite_Sgrd_Catalog::get_settings();
		$url  = Eosite_Sgrd_Catalog::get_public_url( $prod, 'verdict', (string) $atts['store'] );
		$cta  = '' !== $prod['cta'] ? $prod['cta'] : (string) $cfg['default_cta'];
		$pros = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $prod['pros'] ) ) );
		$cons = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $prod['cons'] ) ) );

		ob_start();
		?>
		<section class="eosite-sgrd-verdict" data-sgrd-slug="<?php echo esc_attr( $prod['slug'] ); ?>" data-sgrd-slot="verdict">
			<div class="eosite-sgrd-verdict-head">
				<h3><?php echo esc_html( $prod['title'] ); ?></h3>
				<a class="eosite-sgrd-cta" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="sponsored noopener noreferrer" data-sgrd-track="1"><?php echo esc_html( $cta ); ?></a>
			</div>
			<div class="eosite-sgrd-verdict-cols">
				<div>
					<h4><?php esc_html_e( 'Pros', 'eosite-shelfdeck-affiliate' ); ?></h4>
					<ul>
						<?php foreach ( $pros as $line ) : ?>
							<li>+ <?php echo esc_html( $line ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
				<div>
					<h4><?php esc_html_e( 'Cons', 'eosite-shelfdeck-affiliate' ); ?></h4>
					<ul>
						<?php foreach ( $cons as $line ) : ?>
							<li>− <?php echo esc_html( $line ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</section>
		<?php
		return (string) ob_get_clean() . self::maybe_disclosure();
	}
}
