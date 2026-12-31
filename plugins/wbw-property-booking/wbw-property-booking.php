<?php
/**
 * Plugin Name:       WBW Property Appointment Booking – Book a Viewing
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-booking-plugin/
 * Description:       Let visitors book a property viewing in a few taps: your opening hours and each agent's availability, a date and time picker, instant confirmation emails, reschedule and cancel links, reminders and a list of all viewings. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-booking
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPropertyBooking
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWBK_VERSION', '1.0.0' );
define( 'WBWBK_SLUG', 'wbw-property-booking' );
define( 'WBWBK_FILE', __FILE__ );
define( 'WBWBK_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWBK_URL', plugin_dir_url( __FILE__ ) );

require_once WBWBK_DIR . 'inc/class-wbw-license-client.php';
require_once WBWBK_DIR . 'includes/class-wbwbk-core.php';
require_once WBWBK_DIR . 'includes/class-wbwbk-front.php';
require_once WBWBK_DIR . 'includes/class-wbwbk-admin.php';
require_once WBWBK_DIR . 'includes/class-wbwbk-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWBK_SLUG,
		'name' => 'WBW Property Appointment Booking',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise the plugin is disabled.
 */
function wbwbk_licensed() {
	return WBW_License_Client::is_active( WBWBK_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

if ( wbwbk_licensed() ) {
	WBWBK_Core::init();
	WBWBK_Front::init();
	WBWBK_Admin::init();
	WBWBK_Settings::init();
} else {
	WBW_License_Client::lock_down(
		WBWBK_SLUG,
		array(
			'shortcodes' => array( 'wbw_booking', 'wbw_booking_manage' ),
			'reason'     => WBW_License_Client::is_active( WBWBK_SLUG ) ? 'WBW Property Appointment Booking is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

register_activation_hook(
	__FILE__,
	static function () {
		if ( ! wp_next_scheduled( 'wbwbk_reminders' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'wbwbk_reminders' );
		}
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'wbwbk_reminders' );
	}
);

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-booking', false, dirname( plugin_basename( WBWBK_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Property Appointment Booking needs the free WBW Property Manager plugin.', 'wbw-property-booking' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-booking' ) . '</a></p></div>';
	}
);
