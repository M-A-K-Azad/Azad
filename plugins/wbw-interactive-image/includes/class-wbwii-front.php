<?php
/**
 * Files and widgets.
 *
 * @package WBWInteractiveImage
 */

defined( 'ABSPATH' ) || exit;

class WBWII_Front {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
	}

	/** Registered here, loaded only with a widget. */
	public static function files() {
		if ( wp_style_is( 'wbwii', 'registered' ) ) {
			return;
		}
		wp_register_style( 'wbwii', WBWII_URL . 'assets/front.css', array(), WBWII_VERSION );
		wp_add_inline_style( 'wbwii', WBWII_Styles::css() );
		wp_register_script( 'wbwii', WBWII_URL . 'assets/front.js', array(), WBWII_VERSION, true );
		wp_localize_script(
			'wbwii',
			'wbwiiData',
			array(
				'add'    => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : '',
				'cart'   => WBWII_Products::woo() ? wc_get_cart_url() : '',
				'busy'   => __( 'One moment…', 'wbw-interactive-image' ),
				'done'   => __( 'In the cart', 'wbw-interactive-image' ),
				'toCart' => __( 'Go to the cart', 'wbw-interactive-image' ),
				'fail'   => __( 'This did not work. Please open the product.', 'wbw-interactive-image' ),
				'newp'   => __( 'New point', 'wbw-interactive-image' ),
				'close'  => __( 'Close', 'wbw-interactive-image' ),
			)
		);
	}

	public static function category( $manager ) {
		$manager->add_category( 'wbwii', array( 'title' => __( 'WBW Interactive Image', 'wbw-interactive-image' ), 'icon' => 'eicon-apps' ) );
	}

	public static function widgets( $manager ) {
		foreach ( array( 'widget', 'base', 'widgets' ) as $f ) {
			require_once WBWII_DIR . 'includes/class-wbwii-' . $f . '.php';
		}
		$off = WBWII_Options::get( 'off' );
		foreach ( WBWII_Options::keys() as $key ) {
			$class = 'WBWII_W_' . $key;
			if ( ! in_array( $key, $off, true ) && class_exists( $class ) ) {
				$manager->register( new $class() );
			}
		}
	}
}
