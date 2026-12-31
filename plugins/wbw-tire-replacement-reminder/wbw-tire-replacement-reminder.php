<?php
/**
 * Plugin Name:       WBW Tire Replacement Reminder – Tire Tracker for Cars
 * Plugin URI:        https://webbuilderwordpress.com/wbw-tire-replacement-reminder-plugin/
 * Description:       Vehicle owners keep track of every tire: brand, size, position, mileage, rotations, inspections and replacements, with reminders by date and mileage. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-tire-replacement-reminder
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWTR
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWTR_VERSION', '1.0.0' );
define( 'WBWTR_SLUG', 'wbw-tire-replacement-reminder' );
define( 'WBWTR_FILE', __FILE__ );
define( 'WBWTR_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWTR_URL', plugin_dir_url( __FILE__ ) );

require_once WBWTR_DIR . 'inc/class-wbw-license-client.php';
require_once WBWTR_DIR . 'includes/class-wbwtr-plugin.php';
require_once WBWTR_DIR . 'includes/class-wbwtr-kit.php';
require_once WBWTR_DIR . 'includes/class-wbwtr-records.php';
require_once WBWTR_DIR . 'includes/class-wbwtr-forms.php';
require_once WBWTR_DIR . 'includes/class-wbwtr-portal.php';
require_once WBWTR_DIR . 'includes/class-wbwtr-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWTR_SLUG,
		'name' => 'WBW Tire Replacement Reminder',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwtr_licensed() {
	return WBW_License_Client::is_active( WBWTR_SLUG );
}

if ( wbwtr_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWTR_Kit::init();
			WBWTR_Records::init();
			WBWTR_Forms::init();
			WBWTR_Portal::init();
			if ( is_admin() ) {
				WBWTR_Settings::init();
			}
			if ( method_exists( 'WBWTR_Plugin', 'init' ) ) {
				WBWTR_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWTR_SLUG, array( 'shortcodes' => array( 'wbw_tire_replacement_reminder' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_tire_replacement_reminder' ) as $wbwtr_tag ) {
			add_shortcode( $wbwtr_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwtr_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwtr_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwtr_rules' );
		wp_clear_scheduled_hook( 'wbwtr_cron' );
		flush_rewrite_rules();
	}
);
