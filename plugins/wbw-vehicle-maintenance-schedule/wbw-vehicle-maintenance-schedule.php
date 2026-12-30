<?php
/**
 * Plugin Name:       WBW Vehicle Maintenance Schedule – Next Service Date and Mileage
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-maintenance-schedule-plugin/
 * Description:       Visitors enter their car, its mileage and the last service, and see when oil, filters, brakes, coolant and other parts are due next, by date and by mileage. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-maintenance-schedule
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWMS
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWMS_VERSION', '1.0.0' );
define( 'WBWMS_SLUG', 'wbw-vehicle-maintenance-schedule' );
define( 'WBWMS_FILE', __FILE__ );
define( 'WBWMS_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWMS_URL', plugin_dir_url( __FILE__ ) );

require_once WBWMS_DIR . 'inc/class-wbw-license-client.php';
require_once WBWMS_DIR . 'includes/class-wbwms-plugin.php';
require_once WBWMS_DIR . 'includes/class-wbwms-kit.php';
require_once WBWMS_DIR . 'includes/class-wbwms-calc.php';
require_once WBWMS_DIR . 'includes/class-wbwms-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWMS_SLUG,
		'name' => 'WBW Vehicle Maintenance Schedule',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwms_licensed() {
	return WBW_License_Client::is_active( WBWMS_SLUG );
}

if ( wbwms_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWMS_Kit::init();
			if ( is_admin() ) {
				WBWMS_Settings::init();
			}
			if ( method_exists( 'WBWMS_Plugin', 'init' ) ) {
				WBWMS_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWMS_SLUG, array( 'shortcodes' => array( 'wbw_vehicle_maintenance_schedule' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_vehicle_maintenance_schedule' ) as $wbwms_tag ) {
			add_shortcode( $wbwms_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwms_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwms_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwms_rules' );
		wp_clear_scheduled_hook( 'wbwms_cron' );
		flush_rewrite_rules();
	}
);
