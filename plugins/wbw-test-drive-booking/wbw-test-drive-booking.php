<?php
/**
 * Plugin Name:       WBW Test Drive Booking System – Dealership Appointments
 * Plugin URI:        https://webbuilderwordpress.com/wbw-test-drive-booking-plugin/
 * Description:       Visitors choose a vehicle and a free time for a test drive. Your dealership approves, moves or cancels appointments, with locations, staff and e-mails. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-test-drive-booking
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWTD
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWTD_VERSION', '1.0.0' );
define( 'WBWTD_SLUG', 'wbw-test-drive-booking' );
define( 'WBWTD_FILE', __FILE__ );
define( 'WBWTD_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWTD_URL', plugin_dir_url( __FILE__ ) );

require_once WBWTD_DIR . 'inc/class-wbw-license-client.php';
require_once WBWTD_DIR . 'includes/class-wbwtd-plugin.php';
require_once WBWTD_DIR . 'includes/class-wbwtd-kit.php';
require_once WBWTD_DIR . 'includes/class-wbwtd-records.php';
require_once WBWTD_DIR . 'includes/class-wbwtd-forms.php';
require_once WBWTD_DIR . 'includes/class-wbwtd-slots.php';
require_once WBWTD_DIR . 'includes/class-wbwtd-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWTD_SLUG,
		'name' => 'WBW Test Drive Booking System',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwtd_licensed() {
	return WBW_License_Client::is_active( WBWTD_SLUG );
}

if ( wbwtd_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWTD_Kit::init();
			WBWTD_Records::init();
			WBWTD_Forms::init();
			WBWTD_Slots::init();
			if ( is_admin() ) {
				WBWTD_Settings::init();
			}
			if ( method_exists( 'WBWTD_Plugin', 'init' ) ) {
				WBWTD_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWTD_SLUG, array( 'shortcodes' => array( 'wbw_test_drive_booking' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_test_drive_booking' ) as $wbwtd_tag ) {
			add_shortcode( $wbwtd_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwtd_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwtd_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwtd_rules' );
		wp_clear_scheduled_hook( 'wbwtd_cron' );
		flush_rewrite_rules();
	}
);
