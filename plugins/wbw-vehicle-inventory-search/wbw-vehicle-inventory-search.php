<?php
/**
 * Plugin Name:       WBW Vehicle Inventory Search – Car Dealer Listings
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-inventory-search-plugin/
 * Description:       Show the vehicles you sell: pictures, price, mileage and condition, with search, filters, sorting, grid and list views, a page for every vehicle and an inquiry form. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-inventory-search
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWVI
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWVI_VERSION', '1.0.0' );
define( 'WBWVI_SLUG', 'wbw-vehicle-inventory-search' );
define( 'WBWVI_FILE', __FILE__ );
define( 'WBWVI_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWVI_URL', plugin_dir_url( __FILE__ ) );

require_once WBWVI_DIR . 'inc/class-wbw-license-client.php';
require_once WBWVI_DIR . 'includes/class-wbwvi-plugin.php';
require_once WBWVI_DIR . 'includes/class-wbwvi-kit.php';
require_once WBWVI_DIR . 'includes/class-wbwvi-records.php';
require_once WBWVI_DIR . 'includes/class-wbwvi-forms.php';
require_once WBWVI_DIR . 'includes/class-wbwvi-browse.php';
require_once WBWVI_DIR . 'includes/class-wbwvi-single.php';
require_once WBWVI_DIR . 'includes/class-wbwvi-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWVI_SLUG,
		'name' => 'WBW Vehicle Inventory Search',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwvi_licensed() {
	return WBW_License_Client::is_active( WBWVI_SLUG );
}

if ( wbwvi_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWVI_Kit::init();
			WBWVI_Records::init();
			WBWVI_Forms::init();
			WBWVI_Single::init();
			if ( is_admin() ) {
				WBWVI_Settings::init();
			}
			if ( method_exists( 'WBWVI_Plugin', 'init' ) ) {
				WBWVI_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWVI_SLUG, array( 'shortcodes' => array( 'wbw_vehicle_inventory' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_vehicle_inventory' ) as $wbwvi_tag ) {
			add_shortcode( $wbwvi_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwvi_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwvi_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwvi_rules' );
		wp_clear_scheduled_hook( 'wbwvi_cron' );
		flush_rewrite_rules();
	}
);
