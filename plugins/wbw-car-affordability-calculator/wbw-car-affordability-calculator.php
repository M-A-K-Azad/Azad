<?php
/**
 * Plugin Name:       WBW Car Affordability Calculator – How Much Car Can I Afford
 * Plugin URI:        https://webbuilderwordpress.com/wbw-car-affordability-calculator-plugin/
 * Description:       Visitors enter income, expenses and loan details and see the car price, loan and monthly cost that fit their budget. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-car-affordability-calculator
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWBY
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWBY_VERSION', '1.0.0' );
define( 'WBWBY_SLUG', 'wbw-car-affordability-calculator' );
define( 'WBWBY_FILE', __FILE__ );
define( 'WBWBY_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWBY_URL', plugin_dir_url( __FILE__ ) );

require_once WBWBY_DIR . 'inc/class-wbw-license-client.php';
require_once WBWBY_DIR . 'includes/class-wbwby-plugin.php';
require_once WBWBY_DIR . 'includes/class-wbwby-kit.php';
require_once WBWBY_DIR . 'includes/class-wbwby-calc.php';
require_once WBWBY_DIR . 'includes/class-wbwby-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWBY_SLUG,
		'name' => 'WBW Car Affordability Calculator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwby_licensed() {
	return WBW_License_Client::is_active( WBWBY_SLUG );
}

if ( wbwby_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWBY_Kit::init();
			if ( is_admin() ) {
				WBWBY_Settings::init();
			}
			if ( method_exists( 'WBWBY_Plugin', 'init' ) ) {
				WBWBY_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWBY_SLUG, array( 'shortcodes' => array( 'wbw_car_affordability' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_car_affordability' ) as $wbwby_tag ) {
			add_shortcode( $wbwby_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwby_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwby_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwby_rules' );
		wp_clear_scheduled_hook( 'wbwby_cron' );
		flush_rewrite_rules();
	}
);
