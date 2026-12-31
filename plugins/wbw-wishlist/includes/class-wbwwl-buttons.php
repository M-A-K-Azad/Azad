<?php
/**
 * The wishlist button on product pages and in product lists, the counter, and the scripts.
 *
 * Buttons are printed in the same way for everybody and marked by the script, so page caches do no harm.
 *
 * @package WBWWishlist
 */

defined( 'ABSPATH' ) || exit;

class WBWWL_Buttons {

	/** Product number => true when the button of this card or page is already printed by a block. */
	private static $done = array();

	private static $rules = array();

	/** Block theme that shows products with WooCommerce's classic templates. */
	private static $classic = false;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ), 5 );
		add_shortcode( 'wbw_wishlist_button', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'wbw_wishlist_count', array( __CLASS__, 'count' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'account_item' ) );
		add_filter( 'woocommerce_get_endpoint_url', array( __CLASS__, 'account_url' ), 10, 2 );
		if ( WBWWL_Options::get( 'menu' ) ) {
			add_filter( 'wp_nav_menu_items', array( __CLASS__, 'menu' ), 10, 2 );
		}
		if ( ! WBWWL_Options::get( 'enabled' ) ) {
			return;
		}

		$loop = WBWWL_Options::get( 'loop_place' );
		if ( 'none' !== $loop ) {
			$hooks = array(
				'right'  => array( 'woocommerce_before_shop_loop_item', 5 ),
				'left'   => array( 'woocommerce_before_shop_loop_item', 5 ),
				'before' => array( 'woocommerce_after_shop_loop_item', 8 ),
				'after'  => array( 'woocommerce_after_shop_loop_item', 24 ),
			);
			if ( defined( 'ASTRA_THEME_VERSION' ) ) { // Astra prints the whole card in one step, with its own hooks around the button.
				$hooks['before'] = array( 'astra_woo_shop_add_to_cart_before', 11 );
				$hooks['after']  = array( 'astra_woo_shop_add_to_cart_after', 9 );
			}
			add_action( $hooks[ $loop ][0], array( __CLASS__, 'loop' ), $hooks[ $loop ][1] );
			add_filter( 'render_block_woocommerce/product-' . ( self::corner() ? 'image' : 'button' ), array( __CLASS__, 'loop_block' ), 10, 3 );
			add_filter( 'woocommerce_blocks_product_grid_item_html', array( __CLASS__, 'grid_block' ), 10, 3 );
		}

		$single = WBWWL_Options::get( 'single_place' );
		if ( 'none' !== $single ) {
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'single' ), 'before' === $single ? 29 : 31 );
			add_filter( 'pre_render_block', array( __CLASS__, 'classic' ), 10, 2 );
			add_filter( 'render_block_woocommerce/add-to-cart-form', array( __CLASS__, 'single_block' ), 10, 3 );
			add_filter( 'render_block_woocommerce/add-to-cart-with-options', array( __CLASS__, 'single_block' ), 10, 3 );
		}
	}

	private static function corner() {
		return in_array( WBWWL_Options::get( 'loop_place' ), array( 'right', 'left' ), true );
	}

	/* ------------------------------------------------------------ rules */

	/** '', 'yes' or 'no' from the nearest category upwards. */
	private static function category_rule( $term_id ) {
		for ( $i = 0; $term_id && $i < 20; $i++ ) {
			$rule = (string) get_term_meta( $term_id, 'wbwwl_show', true );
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
			$own = (string) get_post_meta( $id, '_wbwwl_show', true );
			if ( 'yes' === $own || 'no' === $own ) {
				$show = 'yes' === $own;
			} else {
				$rules = array_map( array( __CLASS__, 'category_rule' ), wc_get_product_term_ids( $id, 'product_cat' ) );
				$show  = ! in_array( 'no', $rules, true ) && ( ! WBWWL_Options::get( 'cats_only' ) || in_array( 'yes', $rules, true ) );
			}
			self::$rules[ $id ] = $show;
		}
		return (bool) apply_filters( 'wbwwl_show_button', self::$rules[ $id ], $id );
	}

	/* ------------------------------------------------------------ button */

	public static function icons() {
		return array(
			'heart'    => 'M12 20.6 4.3 13a5 5 0 0 1 0-7.1 5 5 0 0 1 7.1 0l.6.6.6-.6a5 5 0 0 1 7.1 0 5 5 0 0 1 0 7.1z',
			'star'     => 'm12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-2.9-5.6 2.9 1.1-6.2L3 9.6l6.2-.9z',
			'bookmark' => 'M6 3.5h12v17l-6-4.3-6 4.3z',
		);
	}

	public static function icon( $name = '' ) {
		$all  = self::icons();
		$name = isset( $all[ $name ] ) ? $name : WBWWL_Options::get( 'icon' );
		return '<svg class="wbwwl-ic" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $all[ $name ] . '"/></svg>';
	}

	private static function texts() {
		static $t = null;
		if ( null === $t ) {
			$t = array( WBWWL_Options::text( 't_add' ), WBWWL_Options::text( 't_added' ) );
		}
		return $t;
	}

	/**
	 * @param string $style icon, both or text.
	 * @param string $class Extra classes of the wrapper.
	 */
	public static function button( $product_id, $style, $class = '', $icon = '' ) {
		list( $add, $added ) = self::texts();
		self::enqueue();
		$name = $product_id ? get_the_title( $product_id ) : '';
		return '<div class="wbwwl ' . esc_attr( trim( 'wbwwl-d-' . WBWWL_Options::get( 'design' ) . ' wbwwl-a-' . WBWWL_Options::get( 'motion' ) . ' wbwwl-st-' . $style . ' ' . $class ) ) . '">'
			. '<button type="button" class="wbwwl-btn" data-wbwwl="' . (int) $product_id . '" aria-pressed="false" aria-label="' . esc_attr( wp_strip_all_tags( $name ? $add . ': ' . $name : $add ) ) . '"' . ( 'icon' === $style ? ' title="' . esc_attr( $add ) . '"' : '' ) . '>'
			. ( 'text' === $style ? '' : self::icon( $icon ) )
			. ( 'icon' === $style ? '' : '<span class="wbwwl-tx" data-on="' . esc_attr( $added ) . '" data-off="' . esc_attr( $add ) . '">' . esc_html( $add ) . '</span>' )
			. '</button></div>';
	}

	/** [wbw_wishlist_button id="12" style="both"], or without id for the product of the card or page. */
	public static function shortcode( $atts ) {
		$atts  = shortcode_atts( array( 'id' => 0, 'style' => '', 'icon' => '' ), $atts, 'wbw_wishlist_button' );
		$p     = wc_get_product( absint( $atts['id'] ) ? absint( $atts['id'] ) : get_the_ID() );
		$style = in_array( $atts['style'], array( 'icon', 'both', 'text' ), true ) ? $atts['style'] : WBWWL_Options::get( 'single_style' );
		return $p && 'publish' === $p->get_status() && self::shown( $p ) ? self::button( $p->get_id(), $style, '', $atts['icon'] ) : '';
	}

	private static function loop_html( $product ) {
		if ( ! $product instanceof WC_Product || ! self::shown( $product ) ) {
			return '';
		}
		return self::button( $product->get_id(), WBWWL_Options::get( 'loop_style' ), 'wbwwl-loop wbwwl-p-' . WBWWL_Options::get( 'loop_place' ) );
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
			return '<div class="wbwwl-pic">' . $html . $button . '</div>';
		}
		return 'before' === WBWWL_Options::get( 'loop_place' ) ? $button . $html : $html . $button;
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
			echo self::button( $product->get_id(), WBWWL_Options::get( 'single_style' ), 'wbwwl-single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
		}
	}

	public static function single_block( $html, $block, $instance ) {
		$p = self::block_product( $html, $instance );
		if ( ! $p || isset( self::$done[ 'p' . $p->get_id() ] ) || ! self::shown( $p ) ) {
			return $html;
		}
		self::$done[ 'p' . $p->get_id() ] = true;
		$button                           = self::button( $p->get_id(), WBWWL_Options::get( 'single_style' ), 'wbwwl-single' );
		return 'before' === WBWWL_Options::get( 'single_place' ) ? $button . $html : $html . $button;
	}

	/* ------------------------------------------------------------ counter */

	/** [wbw_wishlist_count text="Wishlist"] */
	public static function count( $atts = array() ) {
		$atts = shortcode_atts( array( 'text' => '', 'icon' => '' ), $atts, 'wbw_wishlist_count' );
		self::enqueue();
		return '<a class="wbwwl-count" href="' . esc_url( WBWWL_Options::page_url() ) . '" aria-label="' . esc_attr( $atts['text'] ? $atts['text'] : __( 'Wishlist', 'wbw-wishlist' ) ) . '">' . self::icon( $atts['icon'] )
			. ( $atts['text'] ? '<span class="wbwwl-count-t">' . esc_html( $atts['text'] ) . '</span>' : '' ) . '<span class="wbwwl-num" hidden>0</span></a>';
	}

	public static function menu( $items, $args ) {
		if ( isset( $args->theme_location ) && WBWWL_Options::get( 'menu' ) === $args->theme_location ) {
			$items .= '<li class="menu-item wbwwl-menu">' . self::count() . '</li>';
		}
		return $items;
	}

	public static function account_item( $items ) {
		if ( ! WBWWL_Options::get( 'account' ) ) {
			return $items;
		}
		$out = array();
		foreach ( $items as $key => $label ) {
			if ( 'customer-logout' === $key ) {
				$out['wbw-wishlist'] = __( 'Wishlist', 'wbw-wishlist' );
			}
			$out[ $key ] = $label;
		}
		return $out + array( 'wbw-wishlist' => __( 'Wishlist', 'wbw-wishlist' ) );
	}

	public static function account_url( $url, $endpoint ) {
		return 'wbw-wishlist' === $endpoint ? WBWWL_Options::page_url() : $url;
	}

	/* ------------------------------------------------------------ files */

	public static function register() {
		wp_register_style( 'wbwwl', WBWWL_URL . 'assets/wishlist.css', array(), WBWWL_VERSION );
		wp_add_inline_style( 'wbwwl', WBWWL_Options::css() );
		wp_register_script( 'wbwwl', WBWWL_URL . 'assets/wishlist.js', array(), WBWWL_VERSION, true );
		wp_add_inline_script( 'wbwwl', 'window.WBWWL=' . wp_json_encode( self::config() ) . ';', 'before' );
		if ( WBWWL_Options::get( 'enabled' ) && ( is_woocommerce() || is_cart() ) ) {
			self::enqueue(); // In the head, so the hearts do not jump.
		}
	}

	public static function enqueue() {
		if ( did_action( 'wp_enqueue_scripts' ) ) {
			wp_enqueue_style( 'wbwwl' );
			wp_enqueue_script( 'wbwwl' );
		} elseif ( ! has_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) ) ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 ); // Block themes make the page before its head.
		}
	}

	private static function config() {
		return array(
			'ajax'  => WC_AJAX::get_endpoint( 'wbwwl' ),
			'page'  => WBWWL_Options::page_url(),
			'cart'  => wc_get_cart_url(),
			'path'  => COOKIEPATH ? COOKIEPATH : '/',
			'ask'   => WBWWL_Options::get( 'multi' ) && WBWWL_Options::get( 'ask' ),
			'again' => WBWWL_Options::get( 'again' ),
			'after' => WBWWL_Options::get( 'after' ),
			't'     => array(
				'added'   => __( 'Saved to your wishlist.', 'wbw-wishlist' ),
				'removed' => __( 'Removed from your wishlist.', 'wbw-wishlist' ),
				'view'    => __( 'View wishlist', 'wbw-wishlist' ),
				'login'   => __( 'Log in', 'wbw-wishlist' ),
				'cart'    => __( 'View cart', 'wbw-wishlist' ),
				'error'   => __( 'That did not work. Please try again.', 'wbw-wishlist' ),
				'choose'  => __( 'Save to', 'wbw-wishlist' ),
				'done'    => __( 'Done', 'wbw-wishlist' ),
				'cancel'  => __( 'Cancel', 'wbw-wishlist' ),
				'save'    => __( 'Save', 'wbw-wishlist' ),
				'new'     => __( 'New wishlist', 'wbw-wishlist' ),
				'name'    => __( 'Name of the wishlist', 'wbw-wishlist' ),
				'rename'  => __( 'Rename wishlist', 'wbw-wishlist' ),
				'delete'  => __( 'Delete this wishlist and everything in it?', 'wbw-wishlist' ),
				'del'     => __( 'Delete', 'wbw-wishlist' ),
				'copied'  => __( 'Link copied.', 'wbw-wishlist' ),
				'close'   => __( 'Close', 'wbw-wishlist' ),
			),
		);
	}
}
