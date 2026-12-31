<?php
/**
 * Plugin Name:       WBW Restaurant Opening Hours – Open Now and Holidays
 * Plugin URI:        https://webbuilderwordpress.com/wbw-restaurant-opening-hours-plugin/
 * Description:       Show your opening hours with a live “Open now” label, breaks, hours past midnight, last kitchen orders, and holidays with their own hours. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-restaurant-opening-hours
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWOH
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWOH_VERSION', '1.0.0' );
define( 'WBWOH_SLUG', 'wbw-restaurant-opening-hours' );
define( 'WBWOH_FILE', __FILE__ );
define( 'WBWOH_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWOH_URL', plugin_dir_url( __FILE__ ) );

require_once WBWOH_DIR . 'inc/class-wbw-license-client.php';
require_once WBWOH_DIR . 'includes/class-wbwoh-plugin.php';
require_once WBWOH_DIR . 'includes/class-wbwoh-kit.php';
require_once WBWOH_DIR . 'includes/class-wbwoh-records.php';
require_once WBWOH_DIR . 'includes/class-wbwoh-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWOH_SLUG,
		'name' => 'WBW Restaurant Opening Hours',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwoh_licensed() {
	return WBW_License_Client::is_active( WBWOH_SLUG );
}

if ( wbwoh_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWOH_Kit::init();
			WBWOH_Records::init();
			if ( is_admin() ) {
				WBWOH_Settings::init();
			}
			if ( method_exists( 'WBWOH_Plugin', 'init' ) ) {
				WBWOH_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWOH_SLUG, array( 'shortcodes' => array( 'wbw_opening_hours', 'wbw_open_now' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_opening_hours', 'wbw_open_now' ) as $wbwoh_tag ) {
			add_shortcode( $wbwoh_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwoh_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwoh_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwoh_rules' );
		wp_clear_scheduled_hook( 'wbwoh_cron' );
		flush_rewrite_rules();
	}
);
