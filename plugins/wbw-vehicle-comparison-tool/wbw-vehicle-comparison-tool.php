<?php
/**
 * Plugin Name:       WBW Vehicle Comparison Tool – Compare Cars Side by Side
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-comparison-tool-plugin/
 * Description:       Visitors choose two to four vehicles and compare price, engine, fuel economy, dimensions, safety and more side by side, with differences marked, print and a link to share. Uses the WBW Vehicle Specification Database, or its own list of vehicles. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-comparison-tool
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWVehicleComparison
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWVC_VERSION', '1.0.0' );
define( 'WBWVC_SLUG', 'wbw-vehicle-comparison-tool' );
define( 'WBWVC_FILE', __FILE__ );
define( 'WBWVC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWVC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWVC_DIR . 'inc/class-wbw-license-client.php';
require_once WBWVC_DIR . 'includes/class-wbwvc-data.php';
require_once WBWVC_DIR . 'includes/class-wbwvc-front.php';
require_once WBWVC_DIR . 'includes/class-wbwvc-admin.php';
require_once WBWVC_DIR . 'includes/class-wbwvc-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWVC_SLUG,
		'name' => 'WBW Vehicle Comparison Tool',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the comparison is hidden, nothing is deleted. */
function wbwvc_licensed() {
	return WBW_License_Client::is_active( WBWVC_SLUG );
}

if ( wbwvc_licensed() ) {
	WBWVC_Data::init();
	WBWVC_Front::init();
	if ( is_admin() ) {
		WBWVC_Admin::init();
		WBWVC_Settings::init();
	}
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWVC_SLUG, array( 'shortcodes' => array( 'wbw_vehicle_comparison' ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( 'wbw_vehicle_comparison', '__return_empty_string' );
}
