<?php
/**
 * Plugin Name:       WBW Vehicle Inventory Alerts – Car Alerts by E-mail
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-inventory-alerts-plugin/
 * Description:       Visitors save a vehicle search and get an e-mail when a matching vehicle is added: make, model, year, price, body, fuel and transmission, with confirmation and unsubscribe links. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-inventory-alerts
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWIA
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWIA_VERSION', '1.0.0' );
define( 'WBWIA_SLUG', 'wbw-vehicle-inventory-alerts' );
define( 'WBWIA_FILE', __FILE__ );
define( 'WBWIA_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWIA_URL', plugin_dir_url( __FILE__ ) );

require_once WBWIA_DIR . 'inc/class-wbw-license-client.php';
require_once WBWIA_DIR . 'includes/class-wbwia-plugin.php';
require_once WBWIA_DIR . 'includes/class-wbwia-kit.php';
require_once WBWIA_DIR . 'includes/class-wbwia-records.php';
require_once WBWIA_DIR . 'includes/class-wbwia-forms.php';
require_once WBWIA_DIR . 'includes/class-wbwia-single.php';
require_once WBWIA_DIR . 'includes/class-wbwia-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWIA_SLUG,
		'name' => 'WBW Vehicle Inventory Alerts',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwia_licensed() {
	return WBW_License_Client::is_active( WBWIA_SLUG );
}

if ( wbwia_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWIA_Kit::init();
			WBWIA_Records::init();
			WBWIA_Forms::init();
			WBWIA_Single::init();
			if ( is_admin() ) {
				WBWIA_Settings::init();
			}
			if ( method_exists( 'WBWIA_Plugin', 'init' ) ) {
				WBWIA_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWIA_SLUG, array( 'shortcodes' => array( 'wbw_vehicle_inventory_alerts' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_vehicle_inventory_alerts' ) as $wbwia_tag ) {
			add_shortcode( $wbwia_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwia_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwia_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwia_rules' );
		wp_clear_scheduled_hook( 'wbwia_cron' );
		flush_rewrite_rules();
	}
);
