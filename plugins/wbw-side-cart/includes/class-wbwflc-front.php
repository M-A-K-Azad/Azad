<?php
/**
 * The floating button, the frame of the side cart, the shortcode and the rules where they show.
 *
 * @package WBWSideCart
 */

defined( 'ABSPATH' ) || exit;

class WBWFLC_Front {

	private static $show = null;
	private static $used = false;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ), 5 );
		add_action( 'elementor/editor/after_enqueue_styles', array( __CLASS__, 'register' ) );
		add_shortcode( 'wbw_side_cart', array( __CLASS__, 'shortcode' ) );
		add_filter( 'wp_speculation_rules_href_exclude_paths', array( __CLASS__, 'no_preload' ) );
		if ( '' !== WBWFLC_Options::get( 'menu' ) ) {
			add_filter( 'wp_nav_menu_items', array( __CLASS__, 'menu' ), 20, 2 );
		}
	}

	/**
	 * WordPress lets browsers load a page as soon as its link is pressed. For the cart and the checkout that is too early:
	 * the last change in the side cart is still being saved. The browser compares addresses, so a class at our links is not
	 * enough when the menu has a link to the checkout too.
	 */
	public static function no_preload( $paths ) {
		foreach ( array( wc_get_cart_url(), wc_get_checkout_url() ) as $url ) {
			$path = (string) wp_parse_url( $url, PHP_URL_PATH );
			if ( '' !== trim( $path, '/' ) && untrailingslashit( $path ) !== untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ) ) {
				$paths[] = untrailingslashit( $path ) . '*';
			}
		}
		return $paths;
	}

	public static function shop_url() {
		$id = wc_get_page_id( 'shop' );
		return $id > 0 ? (string) get_permalink( $id ) : home_url( '/' );
	}

	/** The owner's own content, with shortcodes. */
	public static function own( $key ) {
		$html = WBWFLC_Options::get( $key );
		return '' === $html ? '' : '<div class="wbwflc-own">' . do_shortcode( shortcode_unautop( wpautop( wp_kses_post( $html ) ) ) ) . '</div>';
	}

	/* ------------------------------------------------------------ icons */

	public static function paths() {
		return array(
			'cart'    => '<circle cx="9.5" cy="20" r="1.5"/><circle cx="17.5" cy="20" r="1.5"/><path d="M2.5 3.5h2.6l2.4 12h11l2-8.5H6"/>',
			'bag'     => '<path d="M5 8h14l1 12.5H4z"/><path d="M8.5 10.5V7a3.5 3.5 0 0 1 7 0v3.5"/>',
			'basket'  => '<path d="M3 9.5h18l-2 10.5H5z"/><path d="M7.5 9.5 11 3.5M16.5 9.5 13 3.5M9.5 13v3.5M14.5 13v3.5"/>',
			'trolley' => '<path d="M2.5 4H5v11.5h14.5M7.5 6h11v7h-11zM13 6v7"/><circle cx="7.5" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
			'box'     => '<path d="M12 3 20.5 7v10L12 21l-8.5-4V7z"/><path d="M3.5 7 12 11l8.5-4M12 11v10"/>',
			'close'   => '<path d="M6 6l12 12M18 6 6 18"/>',
			'minus'   => '<path d="M6 12h12"/>',
			'plus'    => '<path d="M6 12h12M12 6v12"/>',
			'trash'   => '<path d="M4.5 6.5h15M9.5 6V3.5h5V6M6.5 6.5l1 14h9l1-14M10.5 10.5v6M13.5 10.5v6"/>',
			'tag'     => '<path d="M3.5 12.5v-9h9l8 8-9 9z"/><circle cx="8" cy="8" r="1.2"/>',
			'pen'     => '<path d="M4 20l1-4.5L16.5 4 20 7.5 8.5 19z"/>',
		);
	}

	public static function svg( $name, $class = '' ) {
		$all = self::paths();
		return '<svg' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . ' viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ( isset( $all[ $name ] ) ? $all[ $name ] : $all['cart'] ) . '</svg>';
	}

	/** The chosen icon, or the owner's own picture. */
	public static function icon( $name = '' ) {
		$own = '' === $name ? (int) WBWFLC_Options::get( 'icon_img' ) : 0;
		$src = $own ? wp_get_attachment_image_url( $own, 'thumbnail' ) : '';
		return $src ? '<img class="wbwflc-ic" src="' . esc_url( $src ) . '" alt="">' : self::svg( $name ? $name : WBWFLC_Options::get( 'icon' ), 'wbwflc-ic' );
	}

	/* ------------------------------------------------------------ where */

	/** The kind of the page, as in the settings. */
	private static function kind() {
		if ( is_checkout() ) {
			return 'checkout';
		}
		if ( is_cart() ) {
			return 'cart';
		}
		if ( is_account_page() ) {
			return 'account';
		}
		if ( is_shop() ) {
			return 'shop';
		}
		if ( is_front_page() ) {
			return 'home';
		}
		if ( is_product() ) {
			return 'product';
		}
		if ( is_product_taxonomy() ) {
			return 'cat';
		}
		if ( is_home() || is_singular( 'post' ) || is_category() || is_tag() || is_author() || is_date() ) {
			return 'blog';
		}
		return 'page';
	}

	private static function in_address( $lines, $url ) {
		foreach ( array_filter( explode( "\n", $lines ) ) as $line ) {
			if ( false !== stripos( $url, $line ) ) {
				return true;
			}
		}
		return false;
	}

	private static function in_cats( $cats ) {
		if ( ! $cats ) {
			return false;
		}
		$now = is_product() ? wc_get_product_term_ids( get_queried_object_id(), 'product_cat' ) : ( is_product_category() ? array( get_queried_object_id() ) : array() );
		foreach ( $now as $id ) {
			if ( array_intersect( array_merge( array( $id ), get_ancestors( $id, 'product_cat', 'taxonomy' ) ), $cats ) ) {
				return true;
			}
		}
		return false;
	}

	/** Does the side cart belong on this page, for this visitor? */
	public static function shown() {
		if ( null === self::$show ) {
			$o    = WBWFLC_Options::all();
			$url  = isset( $_SERVER['REQUEST_URI'] ) ? rawurldecode( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ) : '';
			$show = $o['enabled']
				&& ! in_array( self::kind(), $o['hide_on'], true )
				&& ! ( $o['hide_pages'] && in_array( is_shop() ? wc_get_page_id( 'shop' ) : get_queried_object_id(), $o['hide_pages'], true ) && ( is_page() || is_shop() || is_home() ) )
				&& ! self::in_address( $o['hide_urls'], $url )
				&& ( '' === $o['only_urls'] || self::in_address( $o['only_urls'], $url ) )
				&& ! self::in_cats( $o['hide_cats'] )
				&& ( 'all' === $o['users'] || ( 'user' === $o['users'] ) === is_user_logged_in() );
			self::$show = (bool) apply_filters( 'wbwflc_show', $show );
		}
		return self::$show;
	}

	/* ------------------------------------------------------------ files */

	public static function register() {
		if ( wp_style_is( 'wbwflc', 'registered' ) ) {
			return;
		}
		wp_register_style( 'wbwflc', WBWFLC_URL . 'assets/side-cart.css', array(), WBWFLC_VERSION );
		wp_style_add_data( 'wbwflc', 'rtl', false );
		wp_add_inline_style( 'wbwflc', WBWFLC_Options::css() );
		wp_register_script( 'wbwflc', WBWFLC_URL . 'assets/side-cart.js', array( 'jquery' ), WBWFLC_VERSION, true );
	}

	public static function enqueue() {
		if ( self::shown() ) {
			self::need();
		}
	}

	private static function need() {
		self::register();
		wp_enqueue_style( 'wbwflc' );
		wp_enqueue_script( 'wbwflc' );
	}

	/** Settings for the script. For visitors without an account it is always the same, so pages can be cached. */
	private static function config() {
		$o   = WBWFLC_Options::all();
		$out = array(
			'url'    => WC_AJAX::get_endpoint( 'wbwflc' ),
			'cart'   => wc_get_cart_url(),
			'pay'    => wc_get_checkout_url(),
			'drawer' => self::shown(),
			// What was remembered is only good for the same settings, language, currency and account.
			'v'      => substr( md5( wp_json_encode( array( $o, WBWFLC_VERSION, determine_locale(), get_woocommerce_currency(), get_current_user_id(), wp_get_theme()->get_stylesheet() ) ) ), 0, 10 ),
			'after'  => $o['after'],
			'ajax'   => $o['ajax'] && 'yes' !== get_option( 'woocommerce_cart_redirect_after_add' ),
			'links'  => (bool) $o['links'],
			'fab'    => $o['fab'],
			'from'   => (float) $o['from'],
			'device' => $o['device'],
			'anim'   => $o['anim_add'],
			'speed'  => 'none' === $o['anim'] ? 0 : (int) $o['speed'],
			'layout' => $o['layout'],
			'mFab'   => $o['m_fab'],
			'swipe'  => (bool) $o['m_swipe'],
			'back'   => (bool) $o['m_back'],
			'time'   => (int) $o['n_time'],
			'lazy'   => (bool) $o['recs_empty'],
			'added'  => did_action( 'woocommerce_add_to_cart' ) && ! wp_doing_ajax(),
			't'      => array(
				'added'  => WBWFLC_Options::text( 't_added' ),
				'open'   => __( 'View cart', 'wbw-side-cart' ),
				'pay'    => WBWFLC_Options::text( 't_go' ),
				'undo'   => __( 'Undo', 'wbw-side-cart' ),
				'fail'   => __( 'Something went wrong. Please check your connection and try again.', 'wbw-side-cart' ),
				'clear'  => __( 'Remove all products from your cart?', 'wbw-side-cart' ),
				'close'  => __( 'Close', 'wbw-side-cart' ),
				/* translators: %s: number of products. */
				'label'  => __( 'Open cart, products: %s', 'wbw-side-cart' ),
				'change' => __( 'Your cart was changed.', 'wbw-side-cart' ),
			),
		);
		return apply_filters( 'wbwflc_script', $out );
	}

	/* ------------------------------------------------------------ parts */

	/** A link to the cart page that the script turns into the button of the side cart. */
	public static function button( $a, $class ) {
		$label = isset( $a['text'] ) ? trim( (string) $a['text'] ) : '';
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( wc_get_cart_url() ) . '" data-wbwflc="open"' . ( empty( $a['dialog'] ) ? '' : ' aria-haspopup="dialog"' ) . ' aria-label="' . esc_attr__( 'Open cart', 'wbw-side-cart' ) . '">'
			. '<span class="wbwflc-face">' . ( isset( $a['icon'] ) && 'none' === $a['icon'] ? '' : self::icon( isset( $a['icon'] ) ? $a['icon'] : '' ) )
			. ( empty( $a['count'] ) ? '' : '<span class="wbwflc-n" data-wbwflc-n hidden>0</span>' ) . '</span>'
			. ( '' !== $label ? '<span class="wbwflc-lb">' . esc_html( $label ) . '</span>' : '' )
			. ( empty( $a['sum'] ) ? '' : '<span class="wbwflc-sum" data-wbwflc-sum></span>' ) . '</a>';
	}

	public static function fab() {
		$o     = WBWFLC_Options::all();
		$class = 'wbwflc-fab wbwflc-p-' . $o['place'] . ' wbwflc-mp-' . $o['m_place'] . ' wbwflc-sh-' . $o['shape'] . ' wbwflc-mb-' . $o['m_fab'] . ' wbwflc-dv-' . $o['device'] . ( $o['sum'] ? ' has-sum' : '' ) . ( '' !== $o['label'] ? ' has-label' : '' );
		return self::button( array( 'icon' => '', 'text' => $o['label'], 'count' => $o['count'], 'sum' => $o['sum'], 'dialog' => 1 ), $class );
	}

	public static function classes() {
		$o = WBWFLC_Options::all();
		return 'wbwflc-l-' . $o['layout'] . ' wbwflc-s-' . $o['side'] . ' wbwflc-m-' . $o['m_layout'] . ' wbwflc-a-' . $o['anim'] . ' wbwflc-i-' . $o['items'] . ' wbwflc-q-' . $o['stepper'] . ' wbwflc-t-' . $o['fit'] . ' wbwflc-f-' . $o['family'] . ( $o['cascade'] ? ' wbwflc-cas' : '' );
	}

	/** The frame. It starts with the empty cart, which is the same for everybody. */
	public static function frame( $content ) {
		return '<div class="wbwflc-back" data-do="close"></div><div class="wbwflc-box" role="dialog" aria-modal="true" aria-labelledby="wbwflc-title" tabindex="-1">'
			. '<header class="wbwflc-head"><h2 id="wbwflc-title">' . esc_html( WBWFLC_Options::text( 't_title' ) ) . ' <span class="wbwflc-hn" data-wbwflc-hn></span></h2><button type="button" class="wbwflc-close" data-do="close" aria-label="' . esc_attr__( 'Close cart', 'wbw-side-cart' ) . '">' . self::svg( 'close' ) . '</button></header>'
			. '<div class="wbwflc-msg" role="status" aria-live="polite"></div><div class="wbwflc-in">' . $content . '</div></div>';
	}

	private static function nothing() {
		return WBWFLC_Cart::html( array( 'items' => array(), 'empty' => true, 'sums' => array(), 'goal' => null, 'recs' => array(), 'coupon' => false, 'offers' => array(), 'note' => '', 'bad' => false ) );
	}

	public static function footer() {
		if ( ! self::shown() && ! self::$used ) {
			return;
		}
		self::need();
		$o = WBWFLC_Options::all();
		wp_add_inline_script( 'wbwflc', 'window.WBWFLC=' . wp_json_encode( self::config() ) . ';', 'before' );
		if ( ! self::shown() ) {
			return; // Only a counter from the shortcode: it leads to the cart page.
		}
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
		if ( 'never' !== $o['fab'] ) {
			echo self::fab();
		}
		echo '<div id="wbwflc" class="wbwflc-root ' . esc_attr( self::classes() ) . '" hidden>' . self::frame( self::nothing() ) . '</div>';
		echo '<div class="wbwflc-toast wbwflc-tp-' . esc_attr( $o['n_place'] ) . ' wbwflc-f-' . esc_attr( $o['family'] ) . '" role="status" aria-live="polite"></div>';
		// phpcs:enable
	}

	/* ------------------------------------------------------------ shortcode and menu */

	/** [wbw_side_cart icon="bag" text="Cart" count="yes" sum="yes"] */
	public static function shortcode( $atts ) {
		$a = shortcode_atts( array( 'icon' => '', 'text' => '', 'count' => 'yes', 'sum' => 'no' ), $atts, 'wbw_side_cart' );
		if ( ! WBWFLC_Options::get( 'enabled' ) || is_admin() && ! wp_doing_ajax() ) {
			return '';
		}
		self::$used = true;
		self::need();
		$names = array_keys( WBWFLC_Options::schema()['icon'][4]['choices'] );
		return self::button(
			array(
				'icon'  => in_array( $a['icon'], array_merge( $names, array( 'none' ) ), true ) ? $a['icon'] : '',
				'text'  => sanitize_text_field( $a['text'] ),
				'count' => in_array( $a['count'], array( 'yes', '1', 'true' ), true ),
				'sum'   => in_array( $a['sum'], array( 'yes', '1', 'true' ), true ),
			),
			'wbwflc-link'
		);
	}

	public static function menu( $items, $args ) {
		if ( isset( $args->theme_location ) && WBWFLC_Options::get( 'menu' ) === $args->theme_location ) {
			$items .= '<li class="menu-item wbwflc-menu">' . self::shortcode( array() ) . '</li>';
		}
		return $items;
	}
}
