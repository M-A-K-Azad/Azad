<?php
/**
 * Plugin Name:       WBW Vehicle Inquiry and Lead Management – Car Dealer Leads
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-inquiry-plugin/
 * Description:       Visitors ask about price, availability, financing, details or a callback for a vehicle. Your team works on the leads with status, salesperson, notes and follow-up dates. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-inquiry
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWLD
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWLD_VERSION', '1.0.0' );
define( 'WBWLD_SLUG', 'wbw-vehicle-inquiry' );
define( 'WBWLD_FILE', __FILE__ );
define( 'WBWLD_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWLD_URL', plugin_dir_url( __FILE__ ) );

require_once WBWLD_DIR . 'inc/class-wbw-license-client.php';
require_once WBWLD_DIR . 'includes/class-wbwld-plugin.php';
require_once WBWLD_DIR . 'includes/class-wbwld-kit.php';
require_once WBWLD_DIR . 'includes/class-wbwld-records.php';
require_once WBWLD_DIR . 'includes/class-wbwld-forms.php';
require_once WBWLD_DIR . 'includes/class-wbwld-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWLD_SLUG,
		'name' => 'WBW Vehicle Inquiry and Lead Management',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwld_licensed() {
	return WBW_License_Client::is_active( WBWLD_SLUG );
}

if ( wbwld_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWLD_Kit::init();
			WBWLD_Records::init();
			WBWLD_Forms::init();
			if ( is_admin() ) {
				WBWLD_Settings::init();
			}
			if ( method_exists( 'WBWLD_Plugin', 'init' ) ) {
				WBWLD_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWLD_SLUG, array( 'shortcodes' => array( 'wbw_vehicle_inquiry' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_vehicle_inquiry' ) as $wbwld_tag ) {
			add_shortcode( $wbwld_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwld_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwld_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwld_rules' );
		wp_clear_scheduled_hook( 'wbwld_cron' );
		flush_rewrite_rules();
	}
);
