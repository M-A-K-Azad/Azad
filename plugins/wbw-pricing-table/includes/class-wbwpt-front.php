<?php
/**
 * Files and widgets.
 *
 * @package WBWPricingTable
 */

defined( 'ABSPATH' ) || exit;

class WBWPT_Front {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
	}

	/** Registered here, loaded only with a widget. */
	public static function files() {
		if ( wp_style_is( 'wbwpt', 'registered' ) ) {
			return;
		}
		wp_register_style( 'wbwpt', WBWPT_URL . 'assets/front.css', array(), WBWPT_VERSION );
		wp_add_inline_style( 'wbwpt', WBWPT_Styles::css() );
		wp_register_script( 'wbwpt', WBWPT_URL . 'assets/front.js', array(), WBWPT_VERSION, true );
		wp_localize_script(
			'wbwpt',
			'wbwptData',
			array(
				/* translators: %s: billing period, such as Yearly */
				'now' => __( 'Prices shown: %s', 'wbw-pricing-table' ),
			)
		);
	}

	public static function category( $manager ) {
		$manager->add_category( 'wbwpt', array( 'title' => __( 'WBW Pricing Table', 'wbw-pricing-table' ), 'icon' => 'eicon-apps' ) );
	}

	public static function widgets( $manager ) {
		foreach ( array( 'widget', 'base', 'widgets' ) as $f ) {
			require_once WBWPT_DIR . 'includes/class-wbwpt-' . $f . '.php';
		}
		$off = WBWPT_Options::get( 'off' );
		foreach ( WBWPT_Options::keys() as $key ) {
			$class = 'WBWPT_W_' . $key;
			if ( ! in_array( $key, $off, true ) && class_exists( $class ) ) {
				$manager->register( new $class() );
			}
		}
	}
}
