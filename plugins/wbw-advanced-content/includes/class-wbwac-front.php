<?php
/**
 * Files and widgets.
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

class WBWAC_Front {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
	}

	/** Registered here, loaded only with a widget. */
	public static function files() {
		if ( wp_style_is( 'wbwac', 'registered' ) ) {
			return;
		}
		wp_register_style( 'wbwac', WBWAC_URL . 'assets/front.css', array(), WBWAC_VERSION );
		wp_add_inline_style( 'wbwac', WBWAC_Styles::css() );
		wp_register_script( 'wbwac', WBWAC_URL . 'assets/front.js', array(), WBWAC_VERSION, true );
		wp_localize_script(
			'wbwac',
			'wbwacData',
			array(
				'pause' => __( 'Stop the movement', 'wbw-advanced-content' ),
				'play' => __( 'Start the movement', 'wbw-advanced-content' ),
				'page' => __( 'Go to page %d', 'wbw-advanced-content' ),
			)
		);
	}

	public static function category( $manager ) {
		$manager->add_category( 'wbwac', array( 'title' => __( 'WBW Advanced Content', 'wbw-advanced-content' ), 'icon' => 'eicon-apps' ) );
	}

	public static function widgets( $manager ) {
		foreach ( array( 'widget', 'base', 'panels', 'boxes', 'numbers', 'people' ) as $f ) {
			require_once WBWAC_DIR . 'includes/class-wbwac-' . $f . '.php';
		}
		$off = WBWAC_Options::get( 'off' );
		foreach ( WBWAC_Options::keys() as $key ) {
			$class = 'WBWAC_W_' . $key;
			if ( ! in_array( $key, $off, true ) && class_exists( $class ) ) {
				$manager->register( new $class() );
			}
		}
	}
}
