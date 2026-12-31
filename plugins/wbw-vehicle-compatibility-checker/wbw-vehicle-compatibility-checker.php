<?php
/**
 * Plugin Name:       WBW Vehicle Compatibility Checker – Does This Part Fit?
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-compatibility-checker-plugin/
 * Description:       Customers choose their vehicle, enter a part number and see whether you listed the part as compatible, not compatible or unverified. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-compatibility-checker
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWCK
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWCK_VERSION', '1.0.0' );
define( 'WBWCK_SLUG', 'wbw-vehicle-compatibility-checker' );
define( 'WBWCK_FILE', __FILE__ );
define( 'WBWCK_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWCK_URL', plugin_dir_url( __FILE__ ) );

require_once WBWCK_DIR . 'inc/class-wbw-license-client.php';
require_once WBWCK_DIR . 'includes/class-wbwck-plugin.php';
require_once WBWCK_DIR . 'includes/class-wbwck-kit.php';
require_once WBWCK_DIR . 'includes/class-wbwck-records.php';
require_once WBWCK_DIR . 'includes/class-wbwck-fitment.php';
require_once WBWCK_DIR . 'includes/class-wbwck-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWCK_SLUG,
		'name' => 'WBW Vehicle Compatibility Checker',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwck_licensed() {
	return WBW_License_Client::is_active( WBWCK_SLUG );
}

if ( wbwck_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWCK_Kit::init();
			WBWCK_Records::init();
			WBWCK_Fitment::init();
			if ( is_admin() ) {
				WBWCK_Settings::init();
			}
			if ( method_exists( 'WBWCK_Plugin', 'init' ) ) {
				WBWCK_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWCK_SLUG, array( 'shortcodes' => array( 'wbw_vehicle_compatibility_checker' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_vehicle_compatibility_checker' ) as $wbwck_tag ) {
			add_shortcode( $wbwck_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwck_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwck_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwck_rules' );
		wp_clear_scheduled_hook( 'wbwck_cron' );
		flush_rewrite_rules();
	}
);
