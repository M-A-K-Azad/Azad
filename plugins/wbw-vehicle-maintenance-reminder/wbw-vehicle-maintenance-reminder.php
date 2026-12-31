<?php
/**
 * Plugin Name:       WBW Vehicle Maintenance Reminder – Car Service Alerts
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-maintenance-reminder-plugin/
 * Description:       Members save their vehicles and get reminders by e-mail for oil, brakes, tires, insurance, registration and their own tasks, by date, mileage or both. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-maintenance-reminder
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWVR
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWVR_VERSION', '1.0.0' );
define( 'WBWVR_SLUG', 'wbw-vehicle-maintenance-reminder' );
define( 'WBWVR_FILE', __FILE__ );
define( 'WBWVR_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWVR_URL', plugin_dir_url( __FILE__ ) );

require_once WBWVR_DIR . 'inc/class-wbw-license-client.php';
require_once WBWVR_DIR . 'includes/class-wbwvr-plugin.php';
require_once WBWVR_DIR . 'includes/class-wbwvr-kit.php';
require_once WBWVR_DIR . 'includes/class-wbwvr-records.php';
require_once WBWVR_DIR . 'includes/class-wbwvr-forms.php';
require_once WBWVR_DIR . 'includes/class-wbwvr-portal.php';
require_once WBWVR_DIR . 'includes/class-wbwvr-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWVR_SLUG,
		'name' => 'WBW Vehicle Maintenance Reminder',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwvr_licensed() {
	return WBW_License_Client::is_active( WBWVR_SLUG );
}

if ( wbwvr_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWVR_Kit::init();
			WBWVR_Records::init();
			WBWVR_Forms::init();
			WBWVR_Portal::init();
			if ( is_admin() ) {
				WBWVR_Settings::init();
			}
			if ( method_exists( 'WBWVR_Plugin', 'init' ) ) {
				WBWVR_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWVR_SLUG, array( 'shortcodes' => array( 'wbw_vehicle_reminders' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_vehicle_reminders' ) as $wbwvr_tag ) {
			add_shortcode( $wbwvr_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwvr_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwvr_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwvr_rules' );
		wp_clear_scheduled_hook( 'wbwvr_cron' );
		flush_rewrite_rules();
	}
);
