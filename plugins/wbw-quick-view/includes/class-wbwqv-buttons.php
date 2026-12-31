<?php
/**
 * The quick view button in product lists, the shortcode, and the scripts.
 *
 * Buttons are links to the product page, so they also work without JavaScript and in a new tab.
 *
 * @package WBWQuickView
 */

defined( 'ABSPATH' ) || exit;

class WBWQV_Buttons {

	/** Product number => true when the button of this card is already printed by a block. */
	private static $done = array();

	private static $rules = array();

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ), 15 ); // After other plugins have registered their files.
		add_shortcode( 'wbw_quick_view', array( __CLASS__, 'shortcode' ) );
		if ( ! WBWQV_Options::get( 'enabled' ) ) {
			return;
		}
		$place = WBWQV_Options::get( 'place' );
		if ( 'none' === $place ) {
			return;
		}
		$hook = array( 'woocommerce_before_shop_loop_item', 4 );
		if ( 'before' === $place ) { // Astra prints the whole card in one step, with its own hooks around the button.
			$hook = defined( 'ASTRA_THEME_VERSION' ) ? array( 'astra_woo_shop_add_to_cart_before', 12 ) : array( 'woocommerce_after_shop_loop_item', 9 );
		} elseif ( 'after' === $place ) {
			$hook = defined( 'ASTRA_THEME_VERSION' ) ? array( 'astra_woo_shop_add_to_cart_after', 8 ) : array( 'woocommerce_after_shop_loop_item', 22 );
		}
		add_action( $hook[0], array( __CLASS__, 'loop' ), $hook[1] );
		add_filter( 'render_block_woocommerce/product-' . ( self::over() ? 'image' : 'button' ), array( __CLASS__, 'loop_block' ), 12, 3 );
		add_filter( 'woocommerce_blocks_product_grid_item_html', array( __CLASS__, 'grid_block' ), 12, 3 );
	}

	/** True when the button lies on the picture. */
	private static function over() {
		return ! in_array( WBWQV_Options::get( 'place' ), array( 'before', 'after' ), true );
	}

	/* ------------------------------------------------------------ rules */

	/** '', 'yes' or 'no' from the nearest category upwards. */
	private static function category_rule( $term_id ) {
		for ( $i = 0; $term_id && $i < 20; $i++ ) {
			$rule = (string) get_term_meta( $term_id, 'wbwqv_show', true );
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
		$id = $product->get_id();
		if ( ! isset( self::$rules[ $id ] ) ) {
			$own = (string) get_post_meta( $id, '_wbwqv_show', true );
			if ( 'yes' === $own || 'no' === $own ) {
				$show = 'yes' === $own;
			} else {
				$rules = array_map( array( __CLASS__, 'category_rule' ), wc_get_product_term_ids( $id, 'product_cat' ) );
				$show  = ! in_array( 'no', $rules, true ) && ( ! WBWQV_Options::get( 'cats_only' ) || in_array( 'yes', $rules, true ) );
			}
			$who = WBWQV_Options::get( 'who' );
			if ( ( 'in' === $who && ! is_user_logged_in() ) || ( 'out' === $who && is_user_logged_in() ) || ( WBWQV_Options::get( 'hide_sold' ) && ! $product->is_in_stock() ) ) {
				$show = false;
			}
			self::$rules[ $id ] = $show;
		}
		return (bool) apply_filters( 'wbwqv_show_button', self::$rules[ $id ], $id );
	}

	/** Is quick view wanted in the lists of this kind of page? */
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
		return (bool) WBWQV_Options::get( $key );
	}

	/* ------------------------------------------------------------ button */

	public static function icons() {
		return array(
			'eye'    => 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
			'search' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM21 21l-5-5',
			'expand' => 'M14 4h6v6M20 4l-7 7M10 20H4v-6M4 20l7-7',
			'plus'   => 'M12 5v14M5 12h14',
			'bag'    => 'M5 8h14l1 12H4zM9 8V7a3 3 0 0 1 6 0v1',
		);
	}

	public static function icon( $name = '' ) {
		$all = self::icons();
		$img = isset( $all[ $name ] ) ? 0 : (int) WBWQV_Options::get( 'icon_img' );
		$src = $img ? wp_get_attachment_image_url( $img, 'thumbnail' ) : '';
		if ( $src ) {
			return '<img class="wbwqv-ic" src="' . esc_url( $src ) . '" alt="">';
		}
		$name = isset( $all[ $name ] ) ? $name : WBWQV_Options::get( 'icon' );
		return '<svg class="wbwqv-ic" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $all[ $name ] . '"/></svg>';
	}

	/**
	 * @param WC_Product|null $product Null for an example.
	 * @param string          $style   icon, both or text.
	 * @param string          $class   Extra classes of the wrapper.
	 */
	public static function button( $product, $style, $class = '', $icon = '', $text = '' ) {
		self::enqueue();
		$text = '' !== $text ? $text : WBWQV_Options::text( 't_button' );
		return '<div class="wbwqv ' . esc_attr( trim( 'wbwqv-st-' . $style . ' wbwqv-mst-' . WBWQV_Options::get( 'm_style' ) . ' wbwqv-mb-' . WBWQV_Options::get( 'm_button' ) . ' ' . $class ) ) . '">'
			. '<a class="wbwqv-btn" role="button" href="' . esc_url( $product ? $product->get_permalink() : '#' ) . '" data-wbwqv="' . ( $product ? (int) $product->get_id() : 0 ) . '" aria-haspopup="dialog" aria-label="' . esc_attr( wp_strip_all_tags( $product ? $text . ': ' . $product->get_name() : $text ) ) . '" title="' . esc_attr( $text ) . '">'
			. self::icon( $icon ) . '<span class="wbwqv-tx">' . esc_html( $text ) . '</span></a></div>';
	}

	/** [wbw_quick_view id="12" style="both" text="Look closer" icon="search"], or without id for the product of the card or page. */
	public static function shortcode( $atts ) {
		$atts  = shortcode_atts( array( 'id' => 0, 'style' => '', 'icon' => '', 'text' => '' ), $atts, 'wbw_quick_view' );
		$p     = wc_get_product( absint( $atts['id'] ) ? absint( $atts['id'] ) : get_the_ID() );
		$style = in_array( $atts['style'], array( 'icon', 'both', 'text' ), true ) ? $atts['style'] : WBWQV_Options::get( 'style' );
		return $p && WBWQV_Popup::allowed( $p ) && self::shown( $p ) ? self::button( $p, $style, 'wbwqv-inline', $atts['icon'], sanitize_text_field( $atts['text'] ) ) : '';
	}

	private static function loop_html( $product ) {
		if ( ! $product instanceof WC_Product || ! self::here() || ! self::shown( $product ) ) {
			return '';
		}
		$place = WBWQV_Options::get( 'place' );
		return self::button( $product, WBWQV_Options::get( 'style' ), ( self::over() ? 'wbwqv-over wbwqv-rv-' . WBWQV_Options::get( 'reveal' ) : 'wbwqv-loop' ) . ' wbwqv-p-' . $place );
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

	/** Block themes: the button goes on the picture block or beside the button block. */
	public static function loop_block( $html, $block, $instance ) {
		$id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;
		$p  = $id && '' !== trim( $html ) ? wc_get_product( $id ) : null;
		if ( ! $p || ( is_product() && get_queried_object_id() === $p->get_id() ) ) {
			return $html;
		}
		$button = self::loop_html( $p );
		if ( ! $button ) {
			return $html;
		}
		self::$done[ $id ] = true;
		if ( self::over() ) {
			return '<div class="wbwqv-pic">' . $html . $button . '</div>';
		}
		return 'before' === WBWQV_Options::get( 'place' ) ? $button . $html : $html . $button;
	}

	/** The older product blocks: best sellers, on sale, by category and so on. */
	public static function grid_block( $html, $data, $product ) {
		$at = strrpos( $html, '</li>' );
		return false === $at ? $html : substr_replace( $html, self::loop_html( $product ), $at, 0 );
	}

	/* ------------------------------------------------------------ files */

	public static function register() {
		wp_register_style( 'wbwqv', WBWQV_URL . 'assets/quick-view.css', array(), WBWQV_VERSION );
		wp_add_inline_style( 'wbwqv', WBWQV_Options::css() );
		wp_register_script( 'wbwqv', WBWQV_URL . 'assets/quick-view.js', array( 'jquery', 'wc-add-to-cart-variation' ), WBWQV_VERSION, true );
		wp_add_inline_script( 'wbwqv', 'window.WBWQV=' . wp_json_encode( self::config(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
		if ( WBWQV_Options::get( 'everywhere' ) || ( WBWQV_Options::get( 'enabled' ) && is_woocommerce() ) ) {
			self::enqueue(); // In the head, so the buttons do not jump.
		}
	}

	public static function enqueue() {
		if ( ! did_action( 'wp_enqueue_scripts' ) || ( doing_action( 'wp_enqueue_scripts' ) && ! wp_script_is( 'wbwqv', 'registered' ) ) ) {
			if ( ! has_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) ) ) {
				add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 ); // Block themes make the page before its head.
			}
			return;
		}
		wp_enqueue_style( 'wbwqv' );
		wp_enqueue_script( 'wbwqv' );
		// The popup can show swatches and a heart, which need their own files on this page.
		foreach ( array( 'wbwsw', 'wbwwl' ) as $handle ) {
			if ( wp_script_is( $handle, 'registered' ) ) {
				wp_enqueue_style( $handle );
				wp_enqueue_script( $handle );
			}
		}
		do_action( 'wbwqv_enqueue' );
	}

	private static function config() {
		$o = WBWQV_Options::all();
		return array(
			'url'      => WC_AJAX::get_endpoint( 'wbwqv' ),
			'cartAjax' => $o['ajax'] ? WC_AJAX::get_endpoint( 'wbwqv_cart' ) : '',
			'cart'     => wc_get_cart_url(),
			'checkout' => wc_get_checkout_url(),
			'after'    => $o['after'],
			'nav'      => (int) $o['nav'],
			'picClick' => (int) $o['pic_click'],
			'preload'  => (int) $o['preload'],
			'speed'    => (int) $o['speed'],
			'zoom'     => $o['zoom'],
			'mButton'  => $o['m_button'],
			'mBar'     => (int) $o['m_bar'],
			'mSwipe'   => (int) $o['m_swipe'],
			'mBack'    => (int) $o['m_back'],
			'shell'    => WBWQV_Popup::shell(),
			't'        => array(
				'error'    => __( 'This product could not be loaded.', 'wbw-quick-view' ),
				'retry'    => __( 'Try again', 'wbw-quick-view' ),
				'open'     => __( 'Open the product page', 'wbw-quick-view' ),
				'failed'   => __( 'The product could not be added. Please try again.', 'wbw-quick-view' ),
				'added'    => __( 'Added to your cart.', 'wbw-quick-view' ),
				'cart'     => __( 'View cart', 'wbw-quick-view' ),
				'checkout' => __( 'Checkout', 'wbw-quick-view' ),
				/* translators: 1: number of this product, 2: number of products */
				'of'       => __( '%1$d of %2$d', 'wbw-quick-view' ),
				/* translators: %d: number of the picture */
				'pic'      => __( 'Picture %d', 'wbw-quick-view' ),
				'prevPic'  => __( 'Previous picture', 'wbw-quick-view' ),
				'nextPic'  => __( 'Next picture', 'wbw-quick-view' ),
				'less'     => __( 'One less', 'wbw-quick-view' ),
				'more'     => __( 'One more', 'wbw-quick-view' ),
				'options'  => __( 'Choose options', 'wbw-quick-view' ),
			),
		);
	}
}
