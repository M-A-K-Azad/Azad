<?php
/**
 * Plugin Name:       WBW Vehicle Specification Database – Car Specs Directory
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-specification-database-plugin/
 * Description:       Keep vehicle specifications in WordPress: make, model, year, engine, fuel economy, dimensions, safety features and pictures. With a searchable directory, a page for every vehicle, and CSV import and export. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-specification-database
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWVehicleSpecs
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWVS_VERSION', '1.0.0' );
define( 'WBWVS_SLUG', 'wbw-vehicle-specification-database' );
define( 'WBWVS_FILE', __FILE__ );
define( 'WBWVS_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWVS_URL', plugin_dir_url( __FILE__ ) );

require_once WBWVS_DIR . 'inc/class-wbw-license-client.php';
require_once WBWVS_DIR . 'includes/class-wbwvs-data.php';
require_once WBWVS_DIR . 'includes/class-wbwvs-front.php';
require_once WBWVS_DIR . 'includes/class-wbwvs-admin.php';
require_once WBWVS_DIR . 'includes/class-wbwvs-csv.php';
require_once WBWVS_DIR . 'includes/class-wbwvs-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWVS_SLUG,
		'name' => 'WBW Vehicle Specification Database',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it vehicles are hidden, never deleted. */
function wbwvs_licensed() {
	return WBW_License_Client::is_active( WBWVS_SLUG );
}

if ( wbwvs_licensed() ) {
	WBWVS_Data::init();
	WBWVS_Front::init();
	if ( is_admin() ) {
		WBWVS_Admin::init();
		WBWVS_CSV::init();
		WBWVS_Settings::init();
	}
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWVS_SLUG, array( 'shortcodes' => array( 'wbw_vehicle_database', 'wbw_vehicle_specs' ) ) );
	wbwvs_close_pages();
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
	add_shortcode( 'wbw_vehicle_database', '__return_empty_string' );
	add_shortcode( 'wbw_vehicle_specs', '__return_empty_string' );
	wbwvs_close_pages();
}

/** Takes the addresses of the vehicle pages out of WordPress once. They come back with a new key. */
function wbwvs_close_pages() {
	if ( get_option( 'wbwvs_rules' ) ) {
		delete_option( 'wbwvs_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwvs_rules' );
		if ( post_type_exists( WBWVS_Data::TYPE ) ) {
			unregister_post_type( WBWVS_Data::TYPE );
		}
		flush_rewrite_rules();
	}
);
