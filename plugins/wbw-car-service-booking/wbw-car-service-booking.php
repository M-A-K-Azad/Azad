<?php
/**
 * Plugin Name:       WBW Car Service Booking System – Appointments for Garages
 * Plugin URI:        https://webbuilderwordpress.com/wbw-car-service-booking-plugin/
 * Description:       Customers choose a service and a free time in a calendar. Your garage approves, moves or cancels bookings, with mechanics, service bays, holidays and e-mails. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-car-service-booking
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWSB
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWSB_VERSION', '1.0.0' );
define( 'WBWSB_SLUG', 'wbw-car-service-booking' );
define( 'WBWSB_FILE', __FILE__ );
define( 'WBWSB_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWSB_URL', plugin_dir_url( __FILE__ ) );

require_once WBWSB_DIR . 'inc/class-wbw-license-client.php';
require_once WBWSB_DIR . 'includes/class-wbwsb-plugin.php';
require_once WBWSB_DIR . 'includes/class-wbwsb-kit.php';
require_once WBWSB_DIR . 'includes/class-wbwsb-records.php';
require_once WBWSB_DIR . 'includes/class-wbwsb-forms.php';
require_once WBWSB_DIR . 'includes/class-wbwsb-slots.php';
require_once WBWSB_DIR . 'includes/class-wbwsb-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWSB_SLUG,
		'name' => 'WBW Car Service Booking System',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwsb_licensed() {
	return WBW_License_Client::is_active( WBWSB_SLUG );
}

if ( wbwsb_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWSB_Kit::init();
			WBWSB_Records::init();
			WBWSB_Forms::init();
			WBWSB_Slots::init();
			if ( is_admin() ) {
				WBWSB_Settings::init();
			}
			if ( method_exists( 'WBWSB_Plugin', 'init' ) ) {
				WBWSB_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWSB_SLUG, array( 'shortcodes' => array( 'wbw_car_service_booking' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_car_service_booking' ) as $wbwsb_tag ) {
			add_shortcode( $wbwsb_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwsb_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwsb_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwsb_rules' );
		wp_clear_scheduled_hook( 'wbwsb_cron' );
		flush_rewrite_rules();
	}
);
