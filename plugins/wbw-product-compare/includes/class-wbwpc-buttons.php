<?php
/**
 * The compare button on product pages and in product lists, the counter, and the scripts.
 *
 * Buttons are printed in the same way for everybody and marked by the script, so page caches do no harm.
 *
 * @package WBWProductCompare
 */

defined( 'ABSPATH' ) || exit;

class WBWPC_Buttons {

	/** Product number => true when the button of this card or page is already printed by a block. */
	private static $done = array();

	private static $rules = array();

	/** Block theme that shows products with WooCommerce's classic templates. */
	private static $classic = false;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ), 5 );
		add_shortcode( 'wbw_product_compare_button', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'wbw_product_compare_count', array( __CLASS__, 'count' ) );
		if ( ! WBWPC_Options::get( 'enabled' ) ) {
			return;
		}
		if ( WBWPC_Options::get( 'menu' ) ) {
			add_filter( 'wp_nav_menu_items', array( __CLASS__, 'menu' ), 10, 2 );
		}

		$loop = WBWPC_Options::get( 'loop_place' );
		if ( 'none' !== $loop ) {
			$hooks = array(
				'right'  => array( 'woocommerce_before_shop_loop_item', 6 ),
				'left'   => array( 'woocommerce_before_shop_loop_item', 6 ),
				'before' => array( 'woocommerce_after_shop_loop_item', 7 ),
				'after'  => array( 'woocommerce_after_shop_loop_item', 26 ),
			);
			if ( defined( 'ASTRA_THEME_VERSION' ) ) { // Astra prints the whole card in one step, with its own hooks around the button.
				$hooks['before'] = array( 'astra_woo_shop_add_to_cart_before', 10 );
				$hooks['after']  = array( 'astra_woo_shop_add_to_cart_after', 10 );
			}
			add_action( $hooks[ $loop ][0], array( __CLASS__, 'loop' ), $hooks[ $loop ][1] );
			add_filter( 'render_block_woocommerce/product-' . ( self::corner() ? 'image' : 'button' ), array( __CLASS__, 'loop_block' ), 11, 3 );
			add_filter( 'woocommerce_blocks_product_grid_item_html', array( __CLASS__, 'grid_block' ), 11, 3 );
		}

		$single = WBWPC_Options::get( 'single_place' );
		if ( 'none' !== $single ) {
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'single' ), 'before' === $single ? 28 : 32 );
			add_filter( 'pre_render_block', array( __CLASS__, 'classic' ), 10, 2 );
			add_filter( 'render_block_woocommerce/add-to-cart-form', array( __CLASS__, 'single_block' ), 11, 3 );
			add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( __CLASS__, 'single_block' ), 11, 3 );
			add_action( 'wbwqv_after_cart', array( __CLASS__, 'quick_view' ) );
		}
	}

	private static function corner() {
		return in_array( WBWPC_Options::get( 'loop_place' ), array( 'right', 'left' ), true );
	}

	/* ------------------------------------------------------------ rules */

	/** '', 'yes' or 'no' from the nearest category upwards. */
	private static function category_rule( $term_id ) {
		for ( $i = 0; $term_id && $i < 20; $i++ ) {
			$rule = (string) get_term_meta( $term_id, 'wbwpc_show', true );
			if ( 'yes' === $rule || 'no' === $rule ) {
				return $rule;
			}
			$term    = get_term( $term_id, 'product_cat' );
			$term_id = $term && ! is_wp_error( $term ) ? $term->parent : 0;
		}
		return '';
	}

	/** The product's own choice goes first, then its categories, then the general setting. */
	public static function shown( $product ) {
		$id = $product->get_parent_id() && $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		if ( ! isset( self::$rules[ $id ] ) ) {
			$own = (string) get_post_meta( $id, '_wbwpc_show', true );
			if ( 'yes' === $own || 'no' === $own ) {
				$show = 'yes' === $own;
			} else {
				$rules = array_map( array( __CLASS__, 'category_rule' ), wc_get_product_term_ids( $id, 'product_cat' ) );
				$show  = ! in_array( 'no', $rules, true ) && ( ! WBWPC_Options::get( 'cats_only' ) || in_array( 'yes', $rules, true ) );
			}
			$who = WBWPC_Options::get( 'who' );
			if ( ( 'in' === $who && ! is_user_logged_in() ) || ( 'out' === $who && is_user_logged_in() ) || ( WBWPC_Options::get( 'hide_sold' ) && ! $product->is_in_stock() ) ) {
				$show = false;
			}
			self::$rules[ $id ] = $show;
		}
		return (bool) apply_filters( 'wbwpc_show_button', self::$rules[ $id ], $id );
	}

	/** Are buttons wanted in the lists of this kind of page? */
	private static function here() {
		if ( is_product() ) {
			$key = 'on_product';
		} elseif ( is_search() ) {
			$key = 'on_search';
		} elseif ( is_shop() ) {
			$key = 'on_shop';
		} elseif ( is_product_taxonomy() ) {
			$key = 'on_cats';
		} else {
			$key = 'on_other';
		}
		return (bool) WBWPC_Options::get( $key );
	}

	/* ------------------------------------------------------------ button */

	public static function icons() {
		return array(
			'arrows'  => 'M4 8h15M15 4l4 4-4 4M20 16H5M9 12l-4 4 4 4',
			'scales'  => 'M12 4v16M7 20h10M5 7h14M5 7l-3 7a3.2 3.2 0 0 0 6 0zM19 7l-3 7a3.2 3.2 0 0 0 6 0z',
			'columns' => 'M4 4h6v16H4zM14 4h6v16h-6z',
			'plus'    => 'M12 5v14M5 12h14',
		);
	}

	public static function icon( $name = '' ) {
		$all  = self::icons();
		$name = isset( $all[ $name ] ) ? $name : WBWPC_Options::get( 'icon' );
		return '<svg class="wbwpc-ic" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $all[ $name ] . '"/></svg>';
	}

	/**
	 * @param WC_Product|null $product Null for an example.
	 * @param string          $style   icon, both or text.
	 * @param string          $class   Extra classes of the wrapper.
	 */
	public static function button( $product, $style, $class = '', $icon = '', $text = '' ) {
		self::enqueue();
		$add   = '' !== $text ? $text : WBWPC_Options::text( 't_add' );
		$added = WBWPC_Options::text( 't_added' );
		return '<div class="wbwpc ' . esc_attr( trim( 'wbwpc-d-' . WBWPC_Options::get( 'design' ) . ' wbwpc-st-' . $style . ' ' . $class ) ) . '">'
			. '<button type="button" class="wbwpc-btn" data-wbwpc="' . ( $product ? (int) $product->get_id() : 0 ) . '" aria-pressed="false" aria-label="' . esc_attr( wp_strip_all_tags( $product ? $add . ': ' . $product->get_name() : $add ) ) . '"' . ( 'icon' === $style ? ' title="' . esc_attr( $add ) . '"' : '' ) . '>'
			. '<span class="wbwpc-box" aria-hidden="true"></span>'
			. ( 'text' === $style ? '' : self::icon( $icon ) )
			. ( 'icon' === $style ? '' : '<span class="wbwpc-tx" data-on="' . esc_attr( $added ) . '" data-off="' . esc_attr( $add ) . '">' . esc_html( $add ) . '</span>' )
			. '</button></div>';
	}

	/** [wbw_product_compare_button id="12" style="both"], or without id for the product of the card or page. */
	public static function shortcode( $atts ) {
		$atts  = shortcode_atts( array( 'id' => 0, 'style' => '', 'icon' => '', 'text' => '' ), $atts, 'wbw_product_compare_button' );
		$p     = wc_get_product( absint( $atts['id'] ) ? absint( $atts['id'] ) : get_the_ID() );
		$style = in_array( $atts['style'], array( 'icon', 'both', 'text' ), true ) ? $atts['style'] : WBWPC_Options::get( 'single_style' );
		return $p && WBWPC_Options::get( 'enabled' ) && WBWPC_List::product( (string) $p->get_id() ) && self::shown( $p ) ? self::button( $p, $style, 'wbwpc-inline', $atts['icon'], sanitize_text_field( $atts['text'] ) ) : '';
	}

	/** In the popup of WBW Quick View. */
	public static function quick_view( $product ) {
		if ( $product instanceof WC_Product && self::shown( $product ) ) {
			echo self::button( $product, WBWPC_Options::get( 'single_style' ), 'wbwpc-single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
		}
	}

	private static function loop_html( $product ) {
		if ( ! $product instanceof WC_Product || ! self::here() || ! self::shown( $product ) ) {
			return '';
		}
		return self::button( $product, WBWPC_Options::get( 'loop_style' ), 'wbwpc-loop wbwpc-p-' . WBWPC_Options::get( 'loop_place' ) . ( WBWPC_Options::get( 'm_loop' ) ? '' : ' wbwpc-nophone' ) );
	}

	public static function loop() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		if ( isset( self::$done[ $product->get_id() ] ) ) {
			unset( self::$done[ $product->get_id() ] );
			return;
		}
		echo self::loop_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
	}

	private static function block_product( $html, $instance ) {
		$id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;
		return $id && '' !== trim( $html ) ? wc_get_product( $id ) : null;
	}

	/** Block themes: the button goes on the picture block or beside the button block. */
	public static function loop_block( $html, $block, $instance ) {
		$p = self::block_product( $html, $instance );
		if ( ! $p || ( is_product() && get_queried_object_id() === $p->get_id() ) ) {
			return $html;
		}
		$button = self::loop_html( $p );
		if ( ! $button ) {
			return $html;
		}
		self::$done[ $p->get_id() ] = true;
		if ( self::corner() ) {
			return '<div class="wbwpc-pic">' . $html . $button . '</div>';
		}
		return 'before' === WBWPC_Options::get( 'loop_place' ) ? $button . $html : $html . $button;
	}

	/** The older product blocks: best sellers, on sale, by category and so on. */
	public static function grid_block( $html, $data, $product ) {
		$at = strrpos( $html, '</li>' );
		return false === $at ? $html : substr_replace( $html, self::loop_html( $product ), $at, 0 );
	}

	public static function classic( $html, $block ) {
		self::$classic = self::$classic || 'woocommerce/legacy-template' === $block['blockName'];
		return $html;
	}

	public static function single() {
		global $product;
		if ( wp_is_block_theme() && ! self::$classic ) {
			return; // WooCommerce runs this action above the cart form there; single_block() finds the right place.
		}
		if ( $product instanceof WC_Product && ! isset( self::$done[ 'p' . $product->get_id() ] ) && self::shown( $product ) ) {
			self::$done[ 'p' . $product->get_id() ] = true;
			echo self::button( $product, WBWPC_Options::get( 'single_style' ), 'wbwpc-single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
		}
	}

	public static function single_block( $html, $block, $instance ) {
		$p = self::block_product( $html, $instance );
		if ( ! $p || isset( self::$done[ 'p' . $p->get_id() ] ) || ! self::shown( $p ) ) {
			return $html;
		}
		self::$done[ 'p' . $p->get_id() ] = true;
		$button                           = self::button( $p, WBWPC_Options::get( 'single_style' ), 'wbwpc-single' );
		return 'before' === WBWPC_Options::get( 'single_place' ) ? $button . $html : $html . $button;
	}

	/* ------------------------------------------------------------ counter */

	/** [wbw_product_compare_count text="Compare"] */
	public static function count( $atts = array() ) {
		$atts = shortcode_atts( array( 'text' => '', 'icon' => '' ), $atts, 'wbw_product_compare_count' );
		if ( ! WBWPC_Options::get( 'enabled' ) ) {
			return '';
		}
		self::enqueue();
		$url = WBWPC_Options::page_url();
		return '<a class="wbwpc-count" href="' . esc_url( $url ? $url : wc_get_page_permalink( 'shop' ) ) . '" aria-label="' . esc_attr( $atts['text'] ? $atts['text'] : WBWPC_Options::text( 't_add' ) ) . '">' . self::icon( $atts['icon'] )
			. ( $atts['text'] ? '<span>' . esc_html( $atts['text'] ) . '</span>' : '' ) . '<span class="wbwpc-num" hidden>0</span></a>';
	}

	public static function menu( $items, $args ) {
		if ( isset( $args->theme_location ) && WBWPC_Options::get( 'menu' ) === $args->theme_location ) {
			$items .= '<li class="menu-item wbwpc-menu">' . self::count() . '</li>';
		}
		return $items;
	}

	/* ------------------------------------------------------------ files */

	public static function register() {
		wp_register_style( 'wbwpc', WBWPC_URL . 'assets/compare.css', array(), WBWPC_VERSION );
		wp_add_inline_style( 'wbwpc', WBWPC_Options::css() );
		wp_register_script( 'wbwpc', WBWPC_URL . 'assets/compare.js', array( 'jquery', 'wc-add-to-cart' ), WBWPC_VERSION, true );
		wp_add_inline_script( 'wbwpc', 'window.WBWPC=' . wp_json_encode( self::config(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
		if ( WBWPC_Options::get( 'enabled' ) && ( WBWPC_Options::get( 'everywhere' ) || is_woocommerce() || is_cart() ) ) {
			self::enqueue(); // In the head, so the buttons do not jump.
		}
	}

	public static function enqueue() {
		if ( did_action( 'wp_enqueue_scripts' ) ) {
			wp_enqueue_style( 'wbwpc' );
			wp_enqueue_script( 'wbwpc' );
		} elseif ( ! has_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) ) ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 ); // Block themes make the page before its head.
		}
	}

	private static function config() {
		$o    = WBWPC_Options::all();
		$page = WBWPC_Options::page_url();
		return array(
			'ajax'  => WC_AJAX::get_endpoint( 'wbwpc' ),
			'page'  => $page,
			'popup' => 'popup' === $o['open'] || ! $page,
			'path'  => COOKIEPATH ? COOKIEPATH : '/',
			'dom'   => (string) COOKIE_DOMAIN,
			'days'  => $o['days'],
			'nonce' => is_user_logged_in() ? wp_create_nonce( 'wbwpc' ) : '',
			'lang'  => determine_locale(),
			'max'   => WBWPC_Options::max(),
			'limit' => (bool) $o['max'],
			'after' => $o['after'],
			'again' => $o['again'],
			'tray'  => $o['enabled'] ? $o['tray'] : 'none',
			'mTray' => $o['m_tray'],
			'icon'  => self::icon(),
			't'     => array(
				'title'   => __( 'Compare products', 'wbw-product-compare' ),
				'go'      => __( 'Compare', 'wbw-product-compare' ),
				'clear'   => __( 'Clear all', 'wbw-product-compare' ),
				'bar'     => __( 'Products to compare', 'wbw-product-compare' ),
				/* translators: %s: product */
				'remove'  => __( 'Remove %s', 'wbw-product-compare' ),
				/* translators: 1: number of products chosen, 2: largest number */
				'of'      => __( '%1$d of %2$d', 'wbw-product-compare' ),
				/* translators: %s: product */
				'gone'    => __( '%s was removed from your comparison.', 'wbw-product-compare' ),
				'cleared' => __( 'Your comparison is empty.', 'wbw-product-compare' ),
				'close'   => __( 'Close', 'wbw-product-compare' ),
				'view'    => __( 'View comparison', 'wbw-product-compare' ),
				'fresh'   => __( 'Start a new one', 'wbw-product-compare' ),
				'error'   => __( 'That did not work. Please try again.', 'wbw-product-compare' ),
				'copied'  => __( 'Link copied.', 'wbw-product-compare' ),
				'copy'    => __( 'Copy this link:', 'wbw-product-compare' ),
				'load'    => __( 'Loading…', 'wbw-product-compare' ),
			),
		);
	}
}
