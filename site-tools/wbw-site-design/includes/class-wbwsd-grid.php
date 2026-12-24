<?php
/**
 * Grids: 4 columns on desktop, 2 on phones, for the blog and for product landing pages.
 *
 * [wbw_product_grid type="plugin"]  Cards for every enabled product of that type in the
 *                                   WBW License Manager list (plugin, theme, template or all).
 *                                   New products appear automatically, newest first.
 *                                   Hand-written <article class="wbwsd-card"> cards placed between
 *                                   [wbw_product_grid] and [/wbw_product_grid] are added after them.
 *
 * @package WBW_Site_Design
 */

defined( 'ABSPATH' ) || exit;

class WBWSD_Grid {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'page_excerpts' ) );
		add_shortcode( 'wbw_product_grid', array( __CLASS__, 'product_grid' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'render_block_core/post-featured-image', array( __CLASS__, 'placeholder' ), 10, 3 );
		add_filter( 'render_block_data', array( __CLASS__, 'latest_posts_grid' ) );
	}

	/** "Latest Posts" blocks in grid mode: 4 columns and a full row of posts (4, 8, …). */
	public static function latest_posts_grid( $block ) {
		if ( isset( $block['blockName'] ) && 'core/latest-posts' === $block['blockName'] && isset( $block['attrs']['postLayout'] ) && 'grid' === $block['attrs']['postLayout'] ) {
			$show = isset( $block['attrs']['postsToShow'] ) ? (int) $block['attrs']['postsToShow'] : 5;
			$block['attrs']['columns']              = 4;
			$block['attrs']['postsToShow']          = max( 4, (int) ( ceil( $show / 4 ) * 4 ) );
			$block['attrs']['featuredImageSizeSlug'] = 'medium_large';
		}
		return $block;
	}

	/** Lets each product page carry a short summary (its excerpt) for the cards. */
	public static function page_excerpts() {
		add_post_type_support( 'page', 'excerpt' );
	}

	public static function assets() {
		wp_enqueue_style( 'wbwsd', WBWSD_URL . 'assets/site-design.css', array(), WBWSD_VERSION );
	}

	/** A post in a grid without a featured image (yet) still gets a designed thumbnail. */
	public static function placeholder( $html, $block, $instance = null ) {
		// Only inside a Query Loop (blog, archives), never the single post or page header.
		if ( '' !== trim( (string) $html ) || ! $instance || empty( $instance->context['postId'] ) || ! isset( $instance->context['queryId'] ) ) {
			return $html;
		}
		$id    = (int) $instance->context['postId'];
		$title = WBWSD_Thumbs::title( $id );
		$link  = ! empty( $block['attrs']['isLink'] );
		$inner = '<span class="wbwsd-ph__title">' . esc_html( $title ) . '</span>';
		$tag   = $link ? 'a href="' . esc_url( get_permalink( $id ) ) . '" tabindex="-1" aria-hidden="true"' : 'div';
		$end   = $link ? 'a' : 'div';
		return '<figure class="wp-block-post-featured-image wbwsd-ph"><' . $tag . ' class="wbwsd-ph__box">' . $inner . '</' . $end . '></figure>';
	}

	/** Products from the License Manager list, newest product page first. */
	public static function products( $type ) {
		$all = get_option( 'wbwlm_products', array() );
		$all = is_array( $all ) ? $all : array();
		$out = array();
		foreach ( $all as $slug => $p ) {
			if ( empty( $p['enabled'] ) || empty( $p['name'] ) ) {
				continue;
			}
			if ( 'all' !== $type && ( empty( $p['type'] ) || $p['type'] !== $type ) ) {
				continue;
			}
			$page = ! empty( $p['tutorial'] ) ? url_to_postid( $p['tutorial'] ) : 0;
			$out[] = array(
				'slug'  => $slug,
				'name'  => $p['name'],
				'type'  => isset( $p['type'] ) ? $p['type'] : 'plugin',
				'url'   => ! empty( $p['tutorial'] ) ? $p['tutorial'] : '',
				'page'  => $page,
				'date'  => $page ? get_post_time( 'U', true, $page ) : 0,
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $b['date'] <=> $a['date'];
			}
		);
		return $out;
	}

	public static function product_grid( $atts, $content = '' ) {
		$atts  = shortcode_atts(
			array(
				'type'    => 'plugin',
				'exclude' => '',
				'limit'   => 0,
			),
			$atts,
			'wbw_product_grid'
		);
		$skip  = array_filter( array_map( 'trim', explode( ',', $atts['exclude'] ) ) );
		$items = array();
		foreach ( self::products( sanitize_key( $atts['type'] ) ) as $p ) {
			if ( ! in_array( $p['slug'], $skip, true ) ) {
				$items[] = $p;
			}
		}
		if ( (int) $atts['limit'] > 0 ) {
			$items = array_slice( $items, 0, (int) $atts['limit'] );
		}
		// Cards written between [wbw_product_grid] and [/wbw_product_grid] join the same grid.
		$extra = trim( (string) $content ) ? do_shortcode( shortcode_unautop( $content ) ) : '';
		if ( ! $items && ! $extra ) {
			return '';
		}
		$labels = array(
			'plugin'   => 'Free Plugin',
			'theme'    => 'Free Theme',
			'template' => 'Free Template',
		);
		$key_url = home_url( '/get-license-key/' );
		$html    = '<div class="wbwsd-grid">';
		foreach ( $items as $p ) {
			$label = isset( $labels[ $p['type'] ] ) ? $labels[ $p['type'] ] : 'Free';
			$img   = '';
			if ( $p['page'] ) {
				$att = WBWSD_Thumbs::card_for_page( $p['page'], $p['name'], $label, $p['slug'] );
				if ( $att ) {
					$img = wp_get_attachment_image(
						$att,
						'medium_large',
						false,
						array(
							'class'   => 'wbwsd-card__img',
							'alt'     => $p['name'],
							'loading' => 'lazy',
						)
					);
				}
			}
			if ( ! $img ) {
				$img = '<span class="wbwsd-ph__box"><span class="wbwsd-ph__title">' . esc_html( $p['name'] ) . '</span></span>';
			}
			$summary = self::summary( $p['page'] );
			$zip     = self::download_url( $p['slug'] );
			$new     = $p['date'] && ( time() - $p['date'] ) < 30 * DAY_IN_SECONDS;

			$html .= '<article class="wbwsd-card wbwsd-card--' . esc_attr( $p['type'] ) . '">';
			$html .= '<a class="wbwsd-card__media" href="' . esc_url( $p['url'] ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>';
			$html .= '<div class="wbwsd-card__body">';
			$html .= '<div class="wbwsd-card__meta"><span class="wbwsd-card__type">' . esc_html( $label ) . '</span>' . ( $new ? '<span class="wbwsd-card__new">New</span>' : '' ) . '</div>';
			$html .= '<h3 class="wbwsd-card__title"><a href="' . esc_url( $p['url'] ) . '">' . esc_html( $p['name'] ) . '</a></h3>';
			if ( $summary ) {
				$html .= '<p class="wbwsd-card__text">' . esc_html( $summary ) . '</p>';
			}
			$html .= '<div class="wbwsd-card__actions">';
			if ( $zip ) {
				$html .= '<a class="wbwsd-btn wbwsd-btn--primary" href="' . esc_url( $zip ) . '">Download free</a>';
			}
			$html .= '<a class="wbwsd-btn" href="' . esc_url( $p['url'] ) . '">Details &amp; tutorial</a>';
			$html .= '<a class="wbwsd-btn wbwsd-btn--ghost" href="' . esc_url( add_query_arg( 'product', $p['slug'], $key_url ) ) . '">Get your free key</a>';
			$html .= '</div></div></article>';
		}
		return $html . $extra . '</div>';
	}

	private static function summary( $page_id ) {
		if ( ! $page_id ) {
			return '';
		}
		$post = get_post( $page_id );
		if ( ! $post ) {
			return '';
		}
		$text = $post->post_excerpt ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		return wp_trim_words( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ), 26, '…' );
	}

	/** The /downloads/ URL when WBW Product Files holds a ZIP for this product. */
	private static function download_url( $slug ) {
		$file = WP_PLUGIN_DIR . '/wbw-product-files/files/' . $slug . '.zip';
		return file_exists( $file ) ? home_url( '/downloads/' . $slug . '.zip' ) : '';
	}
}
