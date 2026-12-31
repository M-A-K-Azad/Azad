<?php
/**
 * Plugin Name:       WBW Vehicle Service History Manager – Car Service Records
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-service-history-plugin/
 * Description:       Customers keep the service records of their vehicles: date, mileage, work, parts, costs, workshop and invoices, with search, totals, print and export. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-service-history
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWSH
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWSH_VERSION', '1.0.0' );
define( 'WBWSH_SLUG', 'wbw-vehicle-service-history' );
define( 'WBWSH_FILE', __FILE__ );
define( 'WBWSH_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWSH_URL', plugin_dir_url( __FILE__ ) );

require_once WBWSH_DIR . 'inc/class-wbw-license-client.php';
require_once WBWSH_DIR . 'includes/class-wbwsh-plugin.php';
require_once WBWSH_DIR . 'includes/class-wbwsh-kit.php';
require_once WBWSH_DIR . 'includes/class-wbwsh-records.php';
require_once WBWSH_DIR . 'includes/class-wbwsh-forms.php';
require_once WBWSH_DIR . 'includes/class-wbwsh-portal.php';
require_once WBWSH_DIR . 'includes/class-wbwsh-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWSH_SLUG,
		'name' => 'WBW Vehicle Service History Manager',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwsh_licensed() {
	return WBW_License_Client::is_active( WBWSH_SLUG );
}

if ( wbwsh_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWSH_Kit::init();
			WBWSH_Records::init();
			WBWSH_Forms::init();
			WBWSH_Portal::init();
			if ( is_admin() ) {
				WBWSH_Settings::init();
			}
			if ( method_exists( 'WBWSH_Plugin', 'init' ) ) {
				WBWSH_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWSH_SLUG, array( 'shortcodes' => array( 'wbw_vehicle_service_history' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_vehicle_service_history' ) as $wbwsh_tag ) {
			add_shortcode( $wbwsh_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwsh_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwsh_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwsh_rules' );
		wp_clear_scheduled_hook( 'wbwsh_cron' );
		flush_rewrite_rules();
	}
);
