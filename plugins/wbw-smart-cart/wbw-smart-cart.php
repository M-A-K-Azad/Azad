<?php
/**
 * Plugin Name:       WBW Smart Cart – Quantity, Add to Cart & Buy Now
 * Plugin URI:        https://webbuilderwordpress.com/wbw-smart-cart-plugin/
 * Description:       One modern, animated quantity control with Add to Cart and Buy Now for every WooCommerce product. Pick your own colours for the − / + buttons, Add to Cart and Buy Now. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.2.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       wbw-smart-cart
 * Requires at least: 5.8
 * Requires PHP:      7.2
 * Requires Plugins:  woocommerce
 * WC requires at least: 6.0
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWSC_VERSION', '1.2.0' );
define( 'WBWSC_SLUG', 'wbw-smart-cart' );
define( 'WBWSC_FILE', __FILE__ );
define( 'WBWSC_PATH', plugin_dir_path( __FILE__ ) );
define( 'WBWSC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWSC_PATH . 'inc/class-wbw-license-client.php';
WBW_License_Client::register(
	array(
		'slug' => WBWSC_SLUG,
		'name' => 'WBW Smart Cart',
		'type' => 'plugin',
	)
);

final class WBW_Smart_Cart {

	const OPT    = 'wbwsc_options';
	const LEGACY = 'bsc_options';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/* ------------------------------------------------------------------ */
	/* Options                                                            */
	/* ------------------------------------------------------------------ */

	public static function defaults() {
		return array(
			'enabled'       => 'yes',
			'show_buy_now'  => 'yes',
			'hide_others'   => 'yes',
			'buy_redirect'  => 'checkout',
			'color_cart_1'  => '#2f6bff',
			'color_cart_2'  => '#7a3cf0',
			'color_buy_1'   => '#ff9500',
			'color_buy_2'   => '#ff3d71',
			'cart_style'    => 'gradient',
			'buy_style'     => 'gradient',
			'color_cart_text' => '#ffffff',
			'color_buy_text'  => '#ffffff',
			'color_minus_bg'  => '#00b8a9',
			'color_minus_ic'  => '#ffffff',
			'color_plus_bg'   => '#00b8a9',
			'color_plus_ic'   => '#ffffff',
			'color_qty_num'   => '#1d2147',
			'color_qty_bg'    => '#ffffff',
			'color_qty_border'=> '#b3ebe6',
			'color_ok'      => '#12b76a',
			'color_text'    => '#1d2147',
			'radius'        => '14',
			'label_cart'    => 'Add to cart',
			'label_buy'     => 'Buy now',
			'label_added'   => 'Added',
			'label_select'  => 'Select options',
			'label_view'    => 'View product',
			'ignore'        => '',
		);
	}

	public static function opts() {
		$saved = get_option( self::OPT, null );
		if ( null === $saved ) {
			$saved = self::import_legacy();
		}
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * First run: take over the settings of the older "Borno Smart Cart" plugin, if any.
	 */
	private static function import_legacy() {
		$old = get_option( self::LEGACY, array() );
		$new = array();
		if ( is_array( $old ) && $old ) {
			$new = $old;
			if ( ! empty( $old['color_qty'] ) ) {
				$new['color_minus_bg'] = $old['color_qty'];
				$new['color_plus_bg']  = $old['color_qty'];
			}
			unset( $new['color_qty'] );
		}
		update_option( self::OPT, $new );
		return $new;
	}

	/** True while the WBW license key is valid. Otherwise the plugin is disabled. */
	public static function licensed() {
		return WBW_License_Client::is_active( WBWSC_SLUG );
	}

	/** Retire the older Borno Smart Cart so two controls never show. */
	public static function retire_old() {
		$old = 'borno-smart-cart/borno-smart-cart.php';
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( is_plugin_active( $old ) ) {
			deactivate_plugins( $old, true );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Boot                                                               */
	/* ------------------------------------------------------------------ */

	private function __construct() {
		add_action( 'before_woocommerce_init', array( $this, 'declare_compat' ) );
		add_action( 'plugins_loaded', array( $this, 'boot' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWSC_FILE ), array( $this, 'action_links' ) );
		register_activation_hook( WBWSC_FILE, array( __CLASS__, 'retire_old' ) );
		add_action( 'admin_init', array( __CLASS__, 'retire_old' ) );
	}

	public function declare_compat() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WBWSC_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WBWSC_FILE, true );
		}
	}

	public function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'options-general.php?page=wbw-smart-cart' ) ) . '">' . esc_html__( 'Settings', 'wbw-smart-cart' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'options-general.php?page=wbw-smart-cart#how-to' ) ) . '">' . esc_html__( 'How to use', 'wbw-smart-cart' ) . '</a>'
		);
		return $links;
	}

	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', function () {
				echo '<div class="notice notice-error"><p><strong>WBW Smart Cart</strong> needs WooCommerce to be active.</p></div>';
			} );
			return;
		}

		if ( is_admin() ) {
			require_once WBWSC_PATH . 'includes/admin.php';
			new WBW_Smart_Cart_Admin();
		}

		// Product data endpoint (public – only exposes data that is already public on the product page).
		add_action( 'wp_ajax_wbwsc_products', array( $this, 'ajax_products' ) );
		add_action( 'wp_ajax_nopriv_wbwsc_products', array( $this, 'ajax_products' ) );

		// Buy Now → redirect to checkout (or cart) after the item is added.
		add_filter( 'woocommerce_add_to_cart_redirect', array( $this, 'buy_now_redirect' ), 99 );

		$o = self::opts();
		if ( 'yes' !== $o['enabled'] || ! self::licensed() || class_exists( 'Borno_Smart_Cart' ) ) {
			return;
		}

		add_action( 'wp_head', array( $this, 'head_output' ), 1 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 99 );
	}

	/* ------------------------------------------------------------------ */
	/* Front-end                                                          */
	/* ------------------------------------------------------------------ */

	private function should_run() {
		if ( is_admin() || is_feed() ) {
			return false;
		}
		// Page builders' editors.
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['et_fb'] ) || isset( $_GET['fl_builder'] ) || isset( $_GET['ct_builder'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return false;
		}
		return true;
	}

	private static function rgb( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			return array( 0, 0, 0 );
		}
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	private static function shade( $hex, $pct ) {
		list( $r, $g, $b ) = self::rgb( $hex );
		$f = ( 100 + $pct ) / 100;
		$r = max( 0, min( 255, (int) round( $r * $f ) ) );
		$g = max( 0, min( 255, (int) round( $g * $f ) ) );
		$b = max( 0, min( 255, (int) round( $b * $f ) ) );
		return sprintf( '#%02x%02x%02x', $r, $g, $b );
	}

	public function head_output() {
		if ( ! $this->should_run() ) {
			return;
		}
		$o = self::opts();

		$vars = array(
			'--wbwsc-c1'     => $o['color_cart_1'],
			'--wbwsc-c2'     => 'solid' === $o['cart_style'] ? $o['color_cart_1'] : $o['color_cart_2'],
			'--wbwsc-b1'     => $o['color_buy_1'],
			'--wbwsc-b2'     => 'solid' === $o['buy_style'] ? $o['color_buy_1'] : $o['color_buy_2'],
			'--wbwsc-mb'     => $o['color_minus_bg'],
			'--wbwsc-mb2'    => self::shade( $o['color_minus_bg'], -18 ),
			'--wbwsc-mi'     => $o['color_minus_ic'],
			'--wbwsc-pb'     => $o['color_plus_bg'],
			'--wbwsc-pb2'    => self::shade( $o['color_plus_bg'], -18 ),
			'--wbwsc-pi'     => $o['color_plus_ic'],
			'--wbwsc-qn'     => $o['color_qty_num'],
			'--wbwsc-qbg'    => $o['color_qty_bg'],
			'--wbwsc-qbd'    => $o['color_qty_border'],
			'--wbwsc-ct'     => $o['color_cart_text'],
			'--wbwsc-bt'     => $o['color_buy_text'],
			'--wbwsc-mb-rgb' => implode( ',', self::rgb( $o['color_minus_bg'] ) ),
			'--wbwsc-pb-rgb' => implode( ',', self::rgb( $o['color_plus_bg'] ) ),
			'--wbwsc-ok'     => $o['color_ok'],
			'--wbwsc-text'   => $o['color_text'],
			'--wbwsc-c1-rgb' => implode( ',', self::rgb( $o['color_cart_1'] ) ),
			'--wbwsc-b1-rgb' => implode( ',', self::rgb( $o['color_buy_1'] ) ),
			'--wbwsc-ok-rgb' => implode( ',', self::rgb( $o['color_ok'] ) ),
			'--wbwsc-r'      => absint( $o['radius'] ) . 'px',
		);
		$css = ':root{';
		foreach ( $vars as $k => $v ) {
			$css .= $k . ':' . esc_attr( $v ) . ';';
		}
		$css .= '}';

		// Early hiding (prevents a flash of the theme's own buttons). Each rule is separate so one
		// unsupported selector can never break the others. Cards that the plugin cannot handle get
		// [data-wbwsc-fail] from the script and are shown again.
		if ( 'yes' === $o['hide_others'] ) {
			$sels = array(
				'.add_to_cart_button',
				'a.ajax_add_to_cart',
				'a.added_to_cart',
				'li.product .quantity',
				'form.cart:not(.grouped_form) .quantity',
				'form.cart:not(.grouped_form) .single_add_to_cart_button',
				'form.cart:not(.grouped_form) button[name="add-to-cart"]',
				'.wp-block-woocommerce-product-button',
				'.wc-block-grid__product-add-to-cart',
				'.wc-block-components-product-button',
			);
			foreach ( $sels as $s ) {
				$css .= 'html.wbwsc-js ' . $s . ':not([data-wbwsc-fail] *):not(.wbwsc-ignore *){display:none!important}';
			}
		}

		echo "<style id=\"wbwsc-early\">" . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		echo "<script>document.documentElement.classList.add('wbwsc-js');setTimeout(function(){if(!window.__wbwscOk){document.documentElement.classList.remove('wbwsc-js');}},8000);</script>\n";
	}

	public function enqueue() {
		if ( ! $this->should_run() ) {
			return;
		}
		$o = self::opts();

		$ver = WBWSC_VERSION;
		$f   = WBWSC_PATH . 'assets/wbwsc.js';
		if ( file_exists( $f ) ) {
			$ver .= '.' . filemtime( $f );
		}

		wp_register_script( 'wbwsc', WBWSC_URL . 'assets/wbwsc.js', array(), $ver, true );

		$data = array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
			'wcAjax'     => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
			'homeUrl'    => home_url( '/' ),
			'cartUrl'    => wc_get_cart_url(),
			'checkoutUrl'=> wc_get_checkout_url(),
			'showBuy'    => 'yes' === $o['show_buy_now'],
			'hideOthers' => 'yes' === $o['hide_others'],
			'ignore'     => trim( (string) $o['ignore'] ),
			'labels'     => array(
				'cart'   => $o['label_cart'],
				'buy'    => $o['label_buy'],
				'added'  => $o['label_added'],
				'select' => $o['label_select'],
				'view'   => $o['label_view'],
			),
			'i18n'       => array(
				'inc'           => __( 'Increase quantity', 'wbw-smart-cart' ),
				'dec'           => __( 'Decrease quantity', 'wbw-smart-cart' ),
				'qty'           => __( 'Quantity', 'wbw-smart-cart' ),
				/* translators: %s: number */
				'max'           => __( 'Only %s available.', 'wbw-smart-cart' ),
				/* translators: %s: number */
				'min'           => __( 'Minimum quantity is %s.', 'wbw-smart-cart' ),
				'error'         => __( 'Could not add this item. Please try again.', 'wbw-smart-cart' ),
				'added_msg'     => __( 'Added to your cart.', 'wbw-smart-cart' ),
				'view_cart'     => __( 'View cart', 'wbw-smart-cart' ),
				'select_option' => __( 'Please choose the product options first.', 'wbw-smart-cart' ),
				'unavailable'   => __( 'Sorry, this combination is not available.', 'wbw-smart-cart' ),
				'oos'           => __( 'Out of stock', 'wbw-smart-cart' ),
				'external'      => __( 'Buy product', 'wbw-smart-cart' ),
			),
		);

		wp_add_inline_script( 'wbwsc', 'window.WBWSC=' . wp_json_encode( $data ) . ';', 'before' );
		wp_enqueue_script( 'wbwsc' );
	}

	/* ------------------------------------------------------------------ */
	/* AJAX: product facts                                                */
	/* ------------------------------------------------------------------ */

	public function ajax_products() {
		nocache_headers();
		$ids = isset( $_POST['ids'] ) ? (array) wp_unslash( $_POST['ids'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
		$ids = array_slice( array_unique( array_filter( array_map( 'absint', $ids ) ) ), 0, 100 );
		$out = array();

		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( ! $p ) {
				continue;
			}
			if ( 'publish' !== get_post_status( $p->get_id() ) && ! current_user_can( 'edit_post', $p->get_id() ) ) {
				continue;
			}

			$max  = $p->get_max_purchase_quantity();
			$min  = $p->get_min_purchase_quantity();
			$step = apply_filters( 'woocommerce_quantity_input_step', 1, $p );

			$out[ $id ] = array(
				'type'        => $p->get_type(),
				'purchasable' => (bool) $p->is_purchasable(),
				'in_stock'    => (bool) $p->is_in_stock(),
				'min'         => is_numeric( $min ) ? (float) $min : 1,
				'max'         => is_numeric( $max ) ? (float) $max : -1,
				'step'        => is_numeric( $step ) && $step > 0 ? (float) $step : 1,
				'single'      => (bool) $p->is_sold_individually(),
				'url'         => $p->get_permalink(),
				'ext'         => $p->is_type( 'external' ) ? $p->get_product_url() : '',
			);
		}

		wp_send_json_success( $out );
	}

	/* ------------------------------------------------------------------ */
	/* Buy Now redirect                                                   */
	/* ------------------------------------------------------------------ */

	public function buy_now_redirect( $url ) {
		if ( ! empty( $_REQUEST['wbwsc_buy_now'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$o = self::opts();
			return 'cart' === $o['buy_redirect'] ? wc_get_cart_url() : wc_get_checkout_url();
		}
		return $url;
	}
}

WBW_Smart_Cart::instance();
