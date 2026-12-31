<?php
/**
 * Plugin Name:       WBW Garage and My Vehicles Manager – My Garage for Members
 * Plugin URI:        https://webbuilderwordpress.com/wbw-my-garage-plugin/
 * Description:       Registered users keep a private garage: several vehicles with picture, mileage, fuel type, optional registration number and VIN, service history and reminders. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-my-garage
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWMG
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWMG_VERSION', '1.0.0' );
define( 'WBWMG_SLUG', 'wbw-my-garage' );
define( 'WBWMG_FILE', __FILE__ );
define( 'WBWMG_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWMG_URL', plugin_dir_url( __FILE__ ) );

require_once WBWMG_DIR . 'inc/class-wbw-license-client.php';
require_once WBWMG_DIR . 'includes/class-wbwmg-plugin.php';
require_once WBWMG_DIR . 'includes/class-wbwmg-kit.php';
require_once WBWMG_DIR . 'includes/class-wbwmg-records.php';
require_once WBWMG_DIR . 'includes/class-wbwmg-forms.php';
require_once WBWMG_DIR . 'includes/class-wbwmg-portal.php';
require_once WBWMG_DIR . 'includes/class-wbwmg-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWMG_SLUG,
		'name' => 'WBW Garage and My Vehicles Manager',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwmg_licensed() {
	return WBW_License_Client::is_active( WBWMG_SLUG );
}

if ( wbwmg_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWMG_Kit::init();
			WBWMG_Records::init();
			WBWMG_Forms::init();
			WBWMG_Portal::init();
			if ( is_admin() ) {
				WBWMG_Settings::init();
			}
			if ( method_exists( 'WBWMG_Plugin', 'init' ) ) {
				WBWMG_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWMG_SLUG, array( 'shortcodes' => array( 'wbw_my_garage' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_my_garage' ) as $wbwmg_tag ) {
			add_shortcode( $wbwmg_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwmg_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwmg_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwmg_rules' );
		wp_clear_scheduled_hook( 'wbwmg_cron' );
		flush_rewrite_rules();
	}
);
