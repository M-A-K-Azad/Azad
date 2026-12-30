<?php
/**
 * Files and widgets.
 *
 * @package WBWMegaMenu
 */

defined( 'ABSPATH' ) || exit;

class WBWMM_Front {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
	}

	/** Registered here, loaded only with a widget. */
	public static function files() {
		if ( wp_style_is( 'wbwmm', 'registered' ) ) {
			return;
		}
		wp_register_style( 'wbwmm', WBWMM_URL . 'assets/front.css', array(), WBWMM_VERSION );
		wp_add_inline_style( 'wbwmm', ':root{--wbwmm-main:' . WBWMM_Options::get( 'main' ) . '}' );
		wp_register_script( 'wbwmm', WBWMM_URL . 'assets/front.js', array(), WBWMM_VERSION, true );
		wp_localize_script(
			'wbwmm',
			'wbwmmData',
			array(
			)
		);
	}

	public static function category( $manager ) {
		$manager->add_category( 'wbwmm', array( 'title' => __( 'WBW Mega Menu', 'wbw-mega-menu' ), 'icon' => 'eicon-apps' ) );
	}

	public static function widgets( $manager ) {
		foreach ( array( 'widget', 'widgets' ) as $f ) {
			require_once WBWMM_DIR . 'includes/class-wbwmm-' . $f . '.php';
		}
		$off = WBWMM_Options::get( 'off' );
		foreach ( WBWMM_Options::keys() as $key ) {
			$class = 'WBWMM_W_' . $key;
			if ( ! in_array( $key, $off, true ) && class_exists( $class ) ) {
				$manager->register( new $class() );
			}
		}
	}
}
