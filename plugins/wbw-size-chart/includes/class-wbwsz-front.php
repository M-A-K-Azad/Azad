<?php
/**
 * Size charts in the store: the places on the product page, the shortcode and the files.
 *
 * @package WBWSizeChart
 */

defined( 'ABSPATH' ) || exit;

class WBWSZ_Front {

	private static $later = array();
	private static $done  = array();
	private static $form  = false;
	private static $n     = 0;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ), 15 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'early' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'flush' ), 5 );
		add_shortcode( 'wbw_size_chart', array( __CLASS__, 'shortcode' ) );
		if ( ! WBWSZ_Options::get( 'enabled' ) ) {
			return;
		}
		add_action( 'wbwqv_enqueue', array( __CLASS__, 'enqueue' ) ); // WBW Quick View loads product forms into other pages.
		add_action( 'woocommerce_before_add_to_cart_form', array( __CLASS__, 'before_form' ), 5 );
		add_action( 'woocommerce_after_add_to_cart_form', array( __CLASS__, 'after_form' ), 5 );
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( __CLASS__, 'selector' ), 110, 2 ); // After swatches.
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'price' ), 11 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'no_form' ), 35 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'meta' ), 45 );
		add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'under' ), 12 );
		add_filter( 'woocommerce_product_tabs', array( __CLASS__, 'tabs' ) );
	}

	/* ------------------------------------------------------------ files */

	public static function register() {
		wp_register_style( 'wbwsz', WBWSZ_URL . 'assets/size-chart.css', array(), WBWSZ_VERSION );
		wp_add_inline_style( 'wbwsz', WBWSZ_Options::css() );
		wp_register_script( 'wbwsz', WBWSZ_URL . 'assets/size-chart.js', array(), WBWSZ_VERSION, true );
		wp_localize_script( 'wbwsz', 'WBWSZ', array( 'attrs' => self::names(), 'yours' => __( 'Your choice', 'wbw-size-chart' ) ) );
	}

	/** In the head where it is known that a chart may follow, so nothing jumps. */
	public static function early() {
		$post = get_post();
		if ( ( WBWSZ_Options::get( 'enabled' ) && is_product() && WBWSZ_Charts::of( wc_get_product( $post ) ) ) || ( is_singular() && $post && has_shortcode( $post->post_content, 'wbw_size_chart' ) ) ) {
			self::enqueue();
		}
	}

	public static function enqueue() {
		if ( ! wp_style_is( 'wbwsz', 'registered' ) ) {
			if ( ! did_action( 'wp_enqueue_scripts' ) && ! is_admin() && ! wp_doing_ajax() ) { // Block themes make the page before its head.
				add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
				return;
			}
			self::register();
		}
		wp_enqueue_style( 'wbwsz' );
		wp_enqueue_script( 'wbwsz' );
	}

	/** Names of size attributes, in small letters. */
	public static function names() {
		return array_values( array_filter( array_map( 'trim', explode( ',', mb_strtolower( WBWSZ_Options::get( 'attrs' ) ) ) ), 'strlen' ) );
	}

	private static function is_size( $attribute, $product ) {
		$names = self::names();
		return in_array( mb_strtolower( wc_attribute_label( $attribute, $product ) ), $names, true ) || in_array( mb_strtolower( str_replace( array( 'pa_', '-', '_' ), array( '', ' ', ' ' ), $attribute ) ), $names, true );
	}

	private static function has_size( $product ) {
		if ( $product->is_type( 'variable' ) && ( $product->is_purchasable() || $product->get_visible_children() ) ) {
			foreach ( array_keys( $product->get_variation_attributes() ) as $attribute ) {
				if ( self::is_size( $attribute, $product ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/* ------------------------------------------------------------ popups */

	/** Is only a part of a page being made, for example by a quick view? Then there is no footer to wait for. */
	private static function part() {
		return isset( $_GET['wbwqv'] ) || isset( $_REQUEST['wc-ajax'] ) || wp_doing_ajax() || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/** Buttons and their popups. The popups are printed at the end of the page, away from the styles of the theme's form. */
	private static function buttons( $charts, $text = '', $a = array(), $now = false ) {
		self::enqueue();
		$sets = 'each' === WBWSZ_Options::get( 'many' ) && count( $charts ) > 1 ? array_map( static function ( $c ) { return array( $c ); }, $charts ) : array( $charts );
		$html = '';
		foreach ( $sets as $set ) {
			$one   = 1 === count( $set ) ? $set[0] : null;
			$label = '' !== $text && 1 === count( $sets ) ? $text : ( $one && '' !== $one['button'] ? $one['button'] : ( count( $sets ) > 1 ? $one['title'] : WBWSZ_Options::text( 't_button' ) ) );
			$id    = 'wbwsz-' . ( self::part() ? 'p' . wp_rand( 1000, 999999 ) . '-' : '' ) . ( ++self::$n );
			$html .= WBWSZ_View::button( $id, $label, $a );
			self::$later[] = WBWSZ_View::dialog( $id, $set );
		}
		$html = '<div class="wbwsz-btns">' . $html . '</div>';
		return $now ? $html . self::rest() : $html;
	}

	private static function rest() {
		$html        = implode( '', self::$later );
		self::$later = array();
		return $html;
	}

	public static function flush() {
		echo self::rest(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWSZ_View.
	}

	/* ------------------------------------------------------------ product page */

	/** The charts of the product for one place. */
	private static function at( $product, $place ) {
		return array_values(
			array_filter(
				WBWSZ_Charts::of( $product ),
				static function ( $c ) use ( $place ) {
					return ( $c['place'] ? $c['place'] : WBWSZ_Options::get( 'place' ) ) === $place;
				}
			)
		);
	}

	/** Prints the button of a place once for each product. */
	private static function show( $place, $charts = null ) {
		global $product;
		if ( ! $product instanceof WC_Product || isset( self::$done[ $product->get_id() ][ $place ] ) ) {
			return '';
		}
		$charts = null === $charts ? self::at( $product, $place ) : $charts;
		if ( ! $charts ) {
			return '';
		}
		self::$done[ $product->get_id() ][ $place ] = 1;
		return self::buttons( $charts );
	}

	public static function before_form() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		self::$form = $product->get_id();
		$quick      = isset( $_GET['wbwqv'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $quick ) {
			self::$done = array();
			$charts     = array_merge( self::at( $product, 'before' ), self::at( $product, 'price' ), self::at( $product, 'meta' ), self::at( $product, 'tab' ), self::at( $product, 'under' ) );
		} else {
			$charts = self::at( $product, 'before' );
		}
		if ( ! self::has_size( $product ) ) {
			$charts = array_merge( $charts, self::at( $product, 'size' ) );
			self::$done[ $product->get_id() ]['size'] = 1;
		}
		echo self::show( 'before', $charts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWSZ_View.
	}

	public static function after_form() {
		self::$form = false;
		// Forms made of blocks have no size selector to hook into, so the button follows the form there.
		echo self::show( 'button' ) . self::show( 'size' ) . ( self::part() ? self::rest() : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWSZ_View.
	}

	/** Below the size selector. Cards with swatches in the shop use the same selectors, but not inside a product form. */
	public static function selector( $html, $args ) {
		$p = isset( $args['product'] ) ? $args['product'] : null;
		if ( ! $p instanceof WC_Product || self::$form !== $p->get_id() || ! self::is_size( (string) $args['attribute'], $p ) ) {
			return $html;
		}
		return $html . self::show( 'size' );
	}

	public static function price() {
		echo self::show( 'price' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWSZ_View.
	}

	public static function meta() {
		echo self::show( 'meta' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWSZ_View.
	}

	/** Simple products that are sold out or have no price have no form. Block themes run this before the form. */
	public static function no_form() {
		global $product;
		if ( ! $product instanceof WC_Product || ( wp_is_block_theme() && ( ! $product->is_type( 'simple' ) || ( $product->is_purchasable() && $product->is_in_stock() ) ) ) ) {
			return;
		}
		foreach ( array( 'size', 'before', 'button' ) as $place ) {
			echo self::show( $place ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWSZ_View.
		}
	}

	private static function open( $charts, $title = true ) {
		self::enqueue();
		return '<div class="wbwsz-open">' . ( $title ? '<h2>' . esc_html( WBWSZ_View::title( $charts ) ) . '</h2>' : '' ) . WBWSZ_View::body( $charts ) . '</div>';
	}

	public static function under() {
		global $product;
		$charts = $product instanceof WC_Product ? self::at( $product, 'under' ) : array();
		if ( $charts && ! isset( self::$done[ $product->get_id() ]['under'] ) ) {
			self::$done[ $product->get_id() ]['under'] = 1;
			echo self::open( $charts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWSZ_View.
		}
	}

	public static function tabs( $tabs ) {
		global $product;
		$charts = $product instanceof WC_Product ? self::at( $product, 'tab' ) : array();
		if ( $charts ) {
			$tabs['wbwsz'] = array(
				'title'    => WBWSZ_Options::text( 't_tab' ),
				'priority' => 25,
				'callback' => static function () use ( $charts ) {
					echo self::open( $charts ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWSZ_View.
				},
			);
		}
		return $tabs;
	}

	/* ------------------------------------------------------------ shortcode */

	/** [wbw_size_chart id="12" show="button|open" text="Size guide" product="34"]. Also used by the Elementor widget. */
	public static function shortcode( $a ) {
		$a      = shortcode_atts( array( 'id' => '', 'product' => '', 'show' => 'button', 'text' => '', 'title' => 'yes', 'btn' => '', 'icon' => '', 'now' => '' ), $a, 'wbw_size_chart' );
		$charts = array();
		if ( '' !== $a['id'] ) {
			foreach ( array_filter( array_map( 'absint', explode( ',', $a['id'] ) ) ) as $id ) {
				$c = WBWSZ_Charts::get( $id );
				if ( $c && $c['on'] && WBWSZ_Charts::filled( $c ) ) {
					$charts[] = $c;
				}
			}
		} else {
			global $product;
			$p      = $a['product'] ? wc_get_product( absint( $a['product'] ) ) : ( $product instanceof WC_Product ? $product : ( 'product' === get_post_type() ? wc_get_product( get_the_ID() ) : null ) );
			$charts = $p && 'publish' === get_post_status( $p->get_id() ) || $p && current_user_can( 'edit_post', $p->get_id() ) ? WBWSZ_Charts::of( $p ) : array();
		}
		if ( ! $charts ) {
			return '';
		}
		return 'open' === $a['show'] ? self::open( $charts, 'no' !== $a['title'] ) : self::buttons( $charts, sanitize_text_field( $a['text'] ), array( 'btn' => sanitize_key( $a['btn'] ), 'icon' => sanitize_key( $a['icon'] ) ), $a['now'] || self::part() );
	}
}
