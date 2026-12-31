<?php
/**
 * Plugin Name:       WBW Restaurant Food Ordering – Pickup and Delivery Orders
 * Plugin URI:        https://webbuilderwordpress.com/wbw-restaurant-food-ordering-plugin/
 * Description:       Guests choose dishes and send an order for pickup or delivery. They pay on the spot. You accept orders on a live board, print kitchen tickets and set delivery areas. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-restaurant-food-ordering
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWFO
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWFO_VERSION', '1.0.0' );
define( 'WBWFO_SLUG', 'wbw-restaurant-food-ordering' );
define( 'WBWFO_FILE', __FILE__ );
define( 'WBWFO_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWFO_URL', plugin_dir_url( __FILE__ ) );

require_once WBWFO_DIR . 'inc/class-wbw-license-client.php';
require_once WBWFO_DIR . 'includes/class-wbwfo-plugin.php';
require_once WBWFO_DIR . 'includes/class-wbwfo-kit.php';
require_once WBWFO_DIR . 'includes/class-wbwfo-records.php';
require_once WBWFO_DIR . 'includes/class-wbwfo-forms.php';
require_once WBWFO_DIR . 'includes/class-wbwfo-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWFO_SLUG,
		'name' => 'WBW Restaurant Food Ordering',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwfo_licensed() {
	return WBW_License_Client::is_active( WBWFO_SLUG );
}

if ( wbwfo_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWFO_Kit::init();
			WBWFO_Records::init();
			WBWFO_Forms::init();
			if ( is_admin() ) {
				WBWFO_Settings::init();
			}
			if ( method_exists( 'WBWFO_Plugin', 'init' ) ) {
				WBWFO_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWFO_SLUG, array( 'shortcodes' => array( 'wbw_food_ordering' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_food_ordering' ) as $wbwfo_tag ) {
			add_shortcode( $wbwfo_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwfo_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwfo_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwfo_rules' );
		wp_clear_scheduled_hook( 'wbwfo_cron' );
		flush_rewrite_rules();
	}
);
