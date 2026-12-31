<?php
/**
 * Plugin Name:       WBW Restaurant Table Reservation – Online Table Booking
 * Plugin URI:        https://webbuilderwordpress.com/wbw-restaurant-table-reservation-plugin/
 * Description:       Guests book a table online. The plugin finds a free table that fits, joins tables for larger groups, sends e-mails and reminders, and shows a day plan. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-restaurant-table-reservation
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWTA
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWTA_VERSION', '1.0.0' );
define( 'WBWTA_SLUG', 'wbw-restaurant-table-reservation' );
define( 'WBWTA_FILE', __FILE__ );
define( 'WBWTA_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWTA_URL', plugin_dir_url( __FILE__ ) );

require_once WBWTA_DIR . 'inc/class-wbw-license-client.php';
require_once WBWTA_DIR . 'includes/class-wbwta-plugin.php';
require_once WBWTA_DIR . 'includes/class-wbwta-kit.php';
require_once WBWTA_DIR . 'includes/class-wbwta-records.php';
require_once WBWTA_DIR . 'includes/class-wbwta-forms.php';
require_once WBWTA_DIR . 'includes/class-wbwta-slots.php';
require_once WBWTA_DIR . 'includes/class-wbwta-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWTA_SLUG,
		'name' => 'WBW Restaurant Table Reservation',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwta_licensed() {
	return WBW_License_Client::is_active( WBWTA_SLUG );
}

if ( wbwta_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWTA_Kit::init();
			WBWTA_Records::init();
			WBWTA_Forms::init();
			WBWTA_Slots::init();
			if ( is_admin() ) {
				WBWTA_Settings::init();
			}
			if ( method_exists( 'WBWTA_Plugin', 'init' ) ) {
				WBWTA_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWTA_SLUG, array( 'shortcodes' => array( 'wbw_table_reservation' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_table_reservation' ) as $wbwta_tag ) {
			add_shortcode( $wbwta_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwta_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwta_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwta_rules' );
		wp_clear_scheduled_hook( 'wbwta_cron' );
		flush_rewrite_rules();
	}
);
