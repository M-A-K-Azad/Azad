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
 * [wbw_product_grid category="automotive"]  Only the plugins of one category.
 * [wbw_category_grid]               One card per plugin category. exclude="automotive" leaves one out.
 * [wbw_product_finder]              Every plugin, with a search box and category buttons.
 *
 * @package WBW_Site_Design
 */

defined( 'ABSPATH' ) || exit;

class WBWSD_Grid {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'page_excerpts' ) );
		add_shortcode( 'wbw_product_grid', array( __CLASS__, 'product_grid' ) );
		add_shortcode( 'wbw_category_grid', array( __CLASS__, 'category_grid' ) );
		add_shortcode( 'wbw_product_finder', array( __CLASS__, 'finder' ) );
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

	/** Cards for products of one type and, if set, one category. */
	public static function product_grid( $atts, $content = '' ) {
		$atts  = shortcode_atts(
			array(
				'type'     => 'plugin',
				'category' => '',
				'exclude'  => '',
				'limit'    => 0,
			),
			$atts,
			'wbw_product_grid'
		);
		$items = self::pick( $atts );
		// Cards written between [wbw_product_grid] and [/wbw_product_grid] join the same grid.
		$extra = trim( (string) $content ) ? do_shortcode( shortcode_unautop( $content ) ) : '';
		return $items || $extra ? self::cards( $items, '' === $atts['category'], $extra ) : '';
	}

	private static function pick( $atts ) {
		$type  = sanitize_key( $atts['type'] );
		$cat   = isset( $atts['category'] ) ? sanitize_key( $atts['category'] ) : '';
		$skip  = isset( $atts['exclude'] ) ? array_filter( array_map( 'trim', explode( ',', $atts['exclude'] ) ) ) : array();
		$items = array();
		foreach ( WBWSD_Catalog::all() as $p ) {
			if ( ( 'all' === $type || $p['type'] === $type ) && ( '' === $cat || $p['category'] === $cat ) && ! in_array( $p['slug'], $skip, true ) ) {
				$items[] = $p;
			}
		}
		return ! empty( $atts['limit'] ) && (int) $atts['limit'] > 0 ? array_slice( $items, 0, (int) $atts['limit'] ) : $items;
	}

	/** [wbw_category_grid exclude="automotive"]: one card per plugin category. */
	public static function category_grid( $atts ) {
		$atts = shortcode_atts( array( 'exclude' => '' ), $atts, 'wbw_category_grid' );
		$html = '';
		foreach ( WBWSD_Catalog::categories() as $c ) {
			if ( $c['key'] === $atts['exclude'] ) {
				continue;
			}
			$img   = $c['page'] ? get_the_post_thumbnail( $c['page'], 'medium_large', array( 'class' => 'wbwsd-card__img', 'alt' => '' ) ) : '';
			$html .= '<article class="wbwsd-card wbwsd-card--category">';
			$html .= '<a class="wbwsd-card__media" href="' . esc_url( $c['url'] ) . '" tabindex="-1" aria-hidden="true">' . ( $img ? $img : self::drawn( $c['title'] ) ) . '</a>';
			$html .= '<div class="wbwsd-card__body"><div class="wbwsd-card__meta"><span class="wbwsd-card__type">' . esc_html( self::count_label( $c['count'] ) ) . '</span></div>';
			$html .= '<h3 class="wbwsd-card__title"><a href="' . esc_url( $c['url'] ) . '">' . esc_html( $c['title'] ) . '</a></h3>';
			$html .= $c['summary'] ? '<p class="wbwsd-card__text">' . esc_html( $c['summary'] ) . '</p>' : '';
			$html .= '<div class="wbwsd-card__actions"><a class="wbwsd-btn wbwsd-btn--primary" href="' . esc_url( $c['url'] ) . '">See all<span class="screen-reader-text"> ' . esc_html( $c['title'] ) . '</span></a></div>';
			$html .= '</div></article>';
		}
		return $html ? '<div class="wbwsd-grid">' . $html . '</div>' : '';
	}

	private static function count_label( $n ) {
		return 1 === (int) $n ? '1 plugin' : (int) $n . ' plugins';
	}

	/** [wbw_product_finder]: search box, category buttons and every plugin. */
	public static function finder() {
		$items = self::pick( array( 'type' => 'plugin' ) );
		if ( ! $items ) {
			return '';
		}
		wp_enqueue_script( 'wbwsd-finder', WBWSD_URL . 'assets/finder.js', array(), WBWSD_VERSION, true );
		$chips = '<button type="button" class="wbwsd-chip" data-cat="" aria-pressed="true">All <span>' . count( $items ) . '</span></button>';
		foreach ( WBWSD_Catalog::categories() as $c ) {
			$chips .= '<button type="button" class="wbwsd-chip" data-cat="' . esc_attr( $c['key'] ) . '" aria-pressed="false">' . esc_html( $c['name'] ) . ' <span>' . (int) $c['count'] . '</span></button>';
		}
		return '<div class="wbwsd-finder"><div class="wbwsd-finder__bar" hidden>'
			. '<label for="wbwsd-find">Search the plugins</label>'
			. '<input type="search" id="wbwsd-find" placeholder="For example: car loan, property map, cart" autocomplete="off">'
			. '<div class="wbwsd-chips" role="group" aria-label="Category">' . $chips . '</div>'
			. '<p class="wbwsd-finder__count" role="status">' . esc_html( self::count_label( count( $items ) ) ) . '</p></div>'
			. self::cards( $items, true )
			. '<p class="wbwsd-finder__none" hidden>No plugin matches. <button type="button" class="wbwsd-finder__clear" data-clear>Show all plugins</button></p></div>';
	}

	/** A card image drawn with CSS, for a page without a featured image. */
	private static function drawn( $title ) {
		return '<span class="wbwsd-ph__box"><span class="wbwsd-ph__title">' . esc_html( $title ) . '</span></span>';
	}

	/** Product cards. With $show_category, the card names its category and links to it. */
	public static function cards( $items, $show_category = false, $extra = '' ) {
		$labels  = array(
			'plugin'   => 'Free Plugin',
			'theme'    => 'Free Theme',
			'template' => 'Free Template',
		);
		$cats    = $show_category ? WBWSD_Catalog::categories() : array();
		$key_url = home_url( '/get-license-key/' );
		$html    = '<div class="wbwsd-grid">';
		foreach ( $items as $p ) {
			$label = isset( $labels[ $p['type'] ] ) ? $labels[ $p['type'] ] : 'Free';
			$cat   = isset( $cats[ $p['category'] ] ) ? $cats[ $p['category'] ] : null;
			$img   = '';
			if ( $p['image'] ) {
				$img = '<img class="wbwsd-card__img" src="' . esc_url( $p['image'] ) . '" alt="' . esc_attr( $p['name'] ) . '" width="1200" height="630" loading="lazy" decoding="async">';
			} elseif ( $p['page'] ) {
				$att = WBWSD_Thumbs::card_for_page( $p['page'], $p['name'], $label, $p['slug'] );
				$img = $att ? wp_get_attachment_image(
					$att,
					'medium_large',
					false,
					array(
						'class'   => 'wbwsd-card__img',
						'alt'     => $p['name'],
						'loading' => 'lazy',
					)
				) : '';
			}
			$new   = $p['date'] && ( time() - $p['date'] ) < 30 * DAY_IN_SECONDS;
			$html .= '<article class="wbwsd-card wbwsd-card--' . esc_attr( $p['type'] ) . '" data-category="' . esc_attr( $p['category'] ) . '" data-find="' . esc_attr( $p['name'] . ' ' . $p['summary'] . ' ' . ( $cat ? $cat['name'] : '' ) ) . '">';
			$html .= '<a class="wbwsd-card__media" href="' . esc_url( $p['url'] ) . '" tabindex="-1" aria-hidden="true">' . ( $img ? $img : self::drawn( $p['name'] ) ) . '</a>';
			$html .= '<div class="wbwsd-card__body">';
			$html .= '<div class="wbwsd-card__meta">' . ( $cat ? '<a class="wbwsd-card__type" href="' . esc_url( $cat['url'] ) . '">' . esc_html( $cat['name'] ) . '</a>' : '<span class="wbwsd-card__type">' . esc_html( $label ) . '</span>' ) . ( $new ? '<span class="wbwsd-card__new">New</span>' : '' ) . '</div>';
			$html .= '<h3 class="wbwsd-card__title"><a href="' . esc_url( $p['url'] ) . '">' . esc_html( $p['name'] ) . '</a></h3>';
			if ( $p['summary'] ) {
				$html .= '<p class="wbwsd-card__text">' . esc_html( $p['summary'] ) . '</p>';
			}
			$html .= '<div class="wbwsd-card__actions">';
			if ( $p['zip'] ) {
				$html .= '<a class="wbwsd-btn wbwsd-btn--primary" href="' . esc_url( $p['zip'] ) . '">Download free</a>';
			}
			$html .= '<a class="wbwsd-btn" href="' . esc_url( $p['url'] ) . '">Details &amp; tutorial</a>';
			if ( $p['key'] ) {
				$html .= '<a class="wbwsd-btn wbwsd-btn--ghost" href="' . esc_url( add_query_arg( 'product', $p['slug'], $key_url ) ) . '">Get your free key</a>';
			}
			$html .= '</div></div></article>';
		}
		return $html . $extra . '</div>';
	}
}
