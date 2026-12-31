<?php
/**
 * Files and widgets.
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

class WBWAF_Front {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
	}

	/** Registered here, loaded only with a widget. */
	public static function files() {
		if ( wp_style_is( 'wbwaf', 'registered' ) ) {
			return;
		}
		wp_register_style( 'wbwaf', WBWAF_URL . 'assets/front.css', array(), WBWAF_VERSION );
		wp_add_inline_style( 'wbwaf', ':root{--wbwaf-site:' . WBWAF_Options::get( 'main' ) . '}' );
		wp_register_script( 'wbwaf', WBWAF_URL . 'assets/front.js', array(), WBWAF_VERSION, true );
		wp_localize_script(
			'wbwaf',
			'wbwafData',
			array(
				'ajax' => admin_url( 'admin-ajax.php' ),
				'stats' => (int) WBWAF_Options::get( 'stats' ),
				'cap' => WBWAF_Spam::script(),
				't' => WBWAF_Fields::texts(),
			)
		);
	}

	public static function category( $manager ) {
		$manager->add_category( 'wbwaf', array( 'title' => __( 'WBW Advanced Forms', 'wbw-advanced-forms' ), 'icon' => 'eicon-apps' ) );
	}

	public static function widgets( $manager ) {
		foreach ( array( 'widget', 'widgets' ) as $f ) {
			require_once WBWAF_DIR . 'includes/class-wbwaf-' . $f . '.php';
		}
		$off = WBWAF_Options::get( 'off' );
		foreach ( WBWAF_Options::keys() as $key ) {
			$class = 'WBWAF_W_' . $key;
			if ( ! in_array( $key, $off, true ) && class_exists( $class ) ) {
				$manager->register( new $class() );
			}
		}
	}
}
