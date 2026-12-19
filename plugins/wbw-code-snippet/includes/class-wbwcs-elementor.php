<?php
/**
 * Elementor integration. The widget class is defined lazily, only when
 * Elementor is active, because it extends an Elementor base class.
 *
 * @package WBWCodeSnippet
 */

defined( 'ABSPATH' ) || exit;

class WBWCS_Elementor {

	public static function init() {
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widget' ) );
	}

	public static function register_widget( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}
		require_once WBWCS_DIR . 'includes/class-wbwcs-elementor-widget.php';
		$widgets_manager->register( new WBWCS_Elementor_Widget() );

		if ( ! wbwcs_old_plugin_loaded() ) {
			require_once WBWCS_DIR . 'includes/class-wbwcs-elementor-legacy-widget.php';
			$widgets_manager->register( new WBWCS_Elementor_Legacy_Widget() );
		}
	}
}
