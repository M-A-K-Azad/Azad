<?php
/**
 * Plugin Name:       WBW Vehicle Dimension Converter – Car Sizes in mm, cm, m, Inches and Feet
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-dimension-converter-plugin/
 * Description:       Convert the length, width, height, wheelbase, ground clearance and cargo volume of a vehicle into every common unit, and compare two vehicles. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-dimension-converter
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWVehicleDimensions
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWVD_VERSION', '1.0.0' );
define( 'WBWVD_SLUG', 'wbw-vehicle-dimension-converter' );
define( 'WBWVD_FILE', __FILE__ );
define( 'WBWVD_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWVD_URL', plugin_dir_url( __FILE__ ) );

require_once WBWVD_DIR . 'inc/class-wbw-license-client.php';
require_once WBWVD_DIR . 'includes/class-wbwvd-core.php';
require_once WBWVD_DIR . 'includes/class-wbwvd-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWVD_SLUG,
		'name' => 'WBW Vehicle Dimension Converter',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwvd_licensed() {
	return WBW_License_Client::is_active( WBWVD_SLUG );
}

if ( wbwvd_licensed() ) {
	WBWVD_Core::init();
	WBWVD_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWVD_SLUG, array( 'shortcodes' => array( WBWVD_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWVD_Core::SHORTCODE, '__return_empty_string' );
}
