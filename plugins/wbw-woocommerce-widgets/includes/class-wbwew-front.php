<?php
/**
 * Files, widgets, and what the scripts of the website ask for.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

class WBWEW_Front {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
		add_action( 'elementor/controls/register', array( __CLASS__, 'control' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( __CLASS__, 'editor' ) );
		add_action( 'wp_ajax_wbwew_find', array( __CLASS__, 'find' ) );
		add_action( 'wc_ajax_wbwew_add', array( __CLASS__, 'add' ) );
		add_action( 'wc_ajax_wbwew_form', array( __CLASS__, 'form' ) );
		add_filter( 'woocommerce_add_to_cart_redirect', array( __CLASS__, 'buy_now' ), 99 );
		add_filter( 'pre_option_woocommerce_cart_redirect_after_add', array( __CLASS__, 'stay' ) );
	}

	/** Registered here, loaded only with a widget. */
	public static function files() {
		if ( wp_style_is( 'wbwew', 'registered' ) ) {
			return;
		}
		wp_register_style( 'wbwew', WBWEW_URL . 'assets/front.css', array(), WBWEW_VERSION );
		wp_add_inline_style( 'wbwew', ':root{--wbwew-main:' . WBWEW_Options::get( 'main' ) . '}' );
		wp_register_script( 'wbwew', WBWEW_URL . 'assets/front.js', array( 'jquery' ), WBWEW_VERSION, true );
		wp_localize_script(
			'wbwew',
			'wbwewData',
			array(
				'ajax'  => WC_AJAX::get_endpoint( '%%endpoint%%' ),
				'store' => rest_url( 'wc/store/v1/products' ),
				'cart'  => wc_get_cart_url(),
				'money' => array( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ), html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ), wc_get_price_decimals(), wc_get_price_decimal_separator(), wc_get_price_thousand_separator() ),
				't'     => array(
					'more'    => __( 'Show all results', 'wbw-woocommerce-widgets' ),
					'none'    => __( 'No products found', 'wbw-woocommerce-widgets' ),
					/* translators: %d: number of results */
					'found'   => __( '%d results. Use the arrow keys.', 'wbw-woocommerce-widgets' ),
					/* translators: %d: number of a slide */
					'slide'   => __( 'Go to part %d', 'wbw-woocommerce-widgets' ),
					'pause'   => __( 'Stop moving', 'wbw-woocommerce-widgets' ),
					'play'    => __( 'Start moving', 'wbw-woocommerce-widgets' ),
					'added'   => __( 'Added to your cart.', 'wbw-woocommerce-widgets' ),
					'view'    => __( 'View cart', 'wbw-woocommerce-widgets' ),
					'error'   => __( 'That did not work. Please try again.', 'wbw-woocommerce-widgets' ),
					'choose'  => __( 'Please choose the options first.', 'wbw-woocommerce-widgets' ),
					'minus'   => __( 'One less', 'wbw-woocommerce-widgets' ),
					'plus'    => __( 'One more', 'wbw-woocommerce-widgets' ),
					'close'   => __( 'Close', 'wbw-woocommerce-widgets' ),
					'prev'    => __( 'Picture before', 'wbw-woocommerce-widgets' ),
					'next'    => __( 'Next picture', 'wbw-woocommerce-widgets' ),
					'list'    => __( 'The list was changed.', 'wbw-woocommerce-widgets' ),
				),
			)
		);
	}

	public static function category( $manager ) {
		$manager->add_category( 'wbwew', array( 'title' => __( 'WBW WooCommerce', 'wbw-woocommerce-widgets' ), 'icon' => 'eicon-woocommerce' ) );
	}

	public static function control( $manager ) {
		require_once WBWEW_DIR . 'includes/class-wbwew-control.php';
		$manager->register( new WBWEW_Control() );
	}

	public static function widgets( $manager ) {
		require_once WBWEW_DIR . 'includes/class-wbwew-widget.php';
		require_once WBWEW_DIR . 'includes/class-wbwew-lists.php';
		require_once WBWEW_DIR . 'includes/class-wbwew-shop.php';
		require_once WBWEW_DIR . 'includes/class-wbwew-single.php';
		$off = WBWEW_Options::get( 'off' );
		foreach ( WBWEW_Options::keys() as $key ) {
			$class = 'WBWEW_W_' . $key;
			if ( ! in_array( $key, $off, true ) && class_exists( $class ) ) {
				$manager->register( new $class() );
			}
		}
	}

	/* ------------------------------------------------------------ editor */

	public static function editor() {
		wp_enqueue_script( 'wbwew-editor', WBWEW_URL . 'assets/editor.js', array( 'elementor-editor' ), WBWEW_VERSION, true );
		wp_localize_script( 'wbwew-editor', 'wbwewEditor', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'wbwew_find' ), 'hint' => __( 'Type a name', 'wbw-woocommerce-widgets' ) ) );
	}

	/** Products and terms for the choices in the editor: by name, or the names of numbers. */
	public static function find() {
		check_ajax_referer( 'wbwew_find' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( null, 403 );
		}
		$kind = isset( $_POST['kind'] ) ? sanitize_key( $_POST['kind'] ) : '';
		$q    = isset( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
		$ids  = isset( $_POST['ids'] ) ? array_slice( array_filter( array_map( 'absint', (array) $_POST['ids'] ) ), 0, 200 ) : array();
		$out  = array();
		if ( 'product' === $kind ) {
			$args = array( 'limit' => 20, 'status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' );
			if ( $ids ) {
				$args = array( 'include' => $ids, 'limit' => -1, 'status' => 'publish' );
			} elseif ( '' !== $q ) {
				$args['include'] = WC_Data_Store::load( 'product' )->search_products( $q, '', false, false, 20 );
				$args['include'] = array_filter( $args['include'] ) ? array_filter( $args['include'] ) : array( 0 );
			}
			foreach ( wc_get_products( $args ) as $p ) {
				$out[] = array( 'id' => $p->get_id(), 'text' => wp_strip_all_tags( $p->get_name() ) . ( '' !== $p->get_sku() ? ' (' . $p->get_sku() . ')' : '' ) );
			}
		} else {
			$tax = 'attribute' === $kind ? wc_get_attribute_taxonomy_names() : array_filter( array( WBWEW_Data::taxonomy( $kind ) ), 'taxonomy_exists' );
			$l   = $tax ? get_terms( array( 'taxonomy' => array_values( $tax ), 'hide_empty' => false ) + ( $ids ? array( 'include' => $ids ) : array( 'number' => 30, 'search' => $q ) ) ) : array();
			foreach ( is_array( $l ) ? $l : array() as $t ) {
				$up    = $t->parent ? get_term( $t->parent ) : null;
				$out[] = array( 'id' => $t->term_id, 'text' => html_entity_decode( ( 'attribute' === $kind ? wc_attribute_label( $t->taxonomy ) . ': ' : '' ) . ( $up instanceof WP_Term ? $up->name . ' › ' : '' ) . $t->name, ENT_QUOTES, 'UTF-8' ) );
			}
		}
		wp_send_json_success( $out );
	}

	/* ------------------------------------------------------------ cart */

	/** Puts several products into the visitor's own cart, in the way WooCommerce's own button does. */
	public static function add() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- like WooCommerce's add_to_cart: works on cached pages and changes only the visitor's own cart.
		$items = isset( $_POST['items'] ) && is_array( $_POST['items'] ) ? array_slice( array_map( 'absint', $_POST['items'] ), 0, 12 ) : array();
		// phpcs:enable
		wc_clear_notices();
		$done = 0;
		foreach ( array_filter( $items ) as $id ) {
			$p = wc_get_product( $id );
			$v = $p && $p->is_type( 'variation' );
			if ( ! $p || ! ( $v || $p->is_type( 'simple' ) ) || 'publish' !== $p->get_status() || 'publish' !== get_post_status( $v ? $p->get_parent_id() : $id ) || post_password_required( $v ? $p->get_parent_id() : $id ) ) {
				continue;
			}
			$parent = $v ? $p->get_parent_id() : $id;
			$atts   = $v ? $p->get_variation_attributes() : array();
			$qty    = max( 1, (int) $p->get_min_purchase_quantity() );
			if ( in_array( '', $atts, true ) || ! apply_filters( 'woocommerce_add_to_cart_validation', true, $parent, $qty, $v ? $id : 0, $atts ) ) {
				continue;
			}
			if ( false !== WC()->cart->add_to_cart( $parent, $qty, $v ? $id : 0, $atts ) ) {
				do_action( 'woocommerce_ajax_added_to_cart', $parent );
				++$done;
			}
		}
		self::answer( $done, count( array_filter( $items ) ) );
	}

	/** A cart form was sent without reloading. WooCommerce has already handled it on wp_loaded, like any other form. */
	public static function form() {
		self::answer( wc_notice_count( 'error' ) ? 0 : (int) ( did_action( 'woocommerce_add_to_cart' ) > 0 ), 1 );
	}

	private static function answer( $done, $asked ) {
		$say = array();
		foreach ( wc_get_notices( 'error' ) as $n ) {
			$say[] = wp_strip_all_tags( html_entity_decode( is_array( $n ) ? $n['notice'] : $n, ENT_QUOTES, 'UTF-8' ) );
		}
		wc_clear_notices();
		ob_start();
		woocommerce_mini_cart();
		$mini = ob_get_clean();
		wp_send_json(
			array(
				'done'      => $done,
				'asked'     => $asked,
				'errors'    => $say,
				'fragments' => apply_filters( 'woocommerce_add_to_cart_fragments', array( 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>' ) ),
				'cart_hash' => WC()->cart->get_cart_hash(),
			)
		);
	}

	private static function quiet() {
		return isset( $_GET['wc-ajax'] ) && 'wbwew_form' === $_GET['wc-ajax']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/** An answer for a script must not be sent on to the cart page. */
	public static function stay( $v ) {
		return self::quiet() ? 'no' : $v;
	}

	public static function buy_now( $url ) {
		if ( self::quiet() ) {
			return '';
		}
		return isset( $_REQUEST['wbwew_buy'] ) && WC()->cart && ! WC()->cart->is_empty() ? wc_get_checkout_url() : $url; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
}
