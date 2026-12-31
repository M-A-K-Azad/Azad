<?php
/**
 * Plugin Name:       WBW Vehicle Rental Booking System – Car Rental
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-rental-booking-plugin/
 * Description:       Rent out cars, vans or bikes: vehicles with pictures and daily, weekly and monthly rates, free dates in a calendar, the price at once, approval, deposits and e-mails. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-rental-booking
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWRB
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWRB_VERSION', '1.0.0' );
define( 'WBWRB_SLUG', 'wbw-vehicle-rental-booking' );
define( 'WBWRB_FILE', __FILE__ );
define( 'WBWRB_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWRB_URL', plugin_dir_url( __FILE__ ) );

require_once WBWRB_DIR . 'inc/class-wbw-license-client.php';
require_once WBWRB_DIR . 'includes/class-wbwrb-plugin.php';
require_once WBWRB_DIR . 'includes/class-wbwrb-kit.php';
require_once WBWRB_DIR . 'includes/class-wbwrb-records.php';
require_once WBWRB_DIR . 'includes/class-wbwrb-forms.php';
require_once WBWRB_DIR . 'includes/class-wbwrb-browse.php';
require_once WBWRB_DIR . 'includes/class-wbwrb-single.php';
require_once WBWRB_DIR . 'includes/class-wbwrb-slots.php';
require_once WBWRB_DIR . 'includes/class-wbwrb-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWRB_SLUG,
		'name' => 'WBW Vehicle Rental Booking System',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwrb_licensed() {
	return WBW_License_Client::is_active( WBWRB_SLUG );
}

if ( wbwrb_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWRB_Kit::init();
			WBWRB_Records::init();
			WBWRB_Forms::init();
			WBWRB_Single::init();
			WBWRB_Slots::init();
			if ( is_admin() ) {
				WBWRB_Settings::init();
			}
			if ( method_exists( 'WBWRB_Plugin', 'init' ) ) {
				WBWRB_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWRB_SLUG, array( 'shortcodes' => array( 'wbw_vehicle_rental' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_vehicle_rental' ) as $wbwrb_tag ) {
			add_shortcode( $wbwrb_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwrb_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwrb_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwrb_rules' );
		wp_clear_scheduled_hook( 'wbwrb_cron' );
		flush_rewrite_rules();
	}
);
