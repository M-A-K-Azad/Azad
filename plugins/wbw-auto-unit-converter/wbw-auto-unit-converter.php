<?php
/**
 * Plugin Name:       WBW Automotive Unit Converter – Pressure, Torque, Power, Distance and More
 * Plugin URI:        https://webbuilderwordpress.com/wbw-automotive-unit-converter-plugin/
 * Description:       Convert the units car owners need on automotive websites: mm and inches, km and miles, kg and lb, liters and gallons, Nm and lb-ft, hp and kW, kPa, bar and PSI, Celsius and Fahrenheit. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-auto-unit-converter
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWAutoUnits
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWUC_VERSION', '1.0.0' );
define( 'WBWUC_SLUG', 'wbw-auto-unit-converter' );
define( 'WBWUC_FILE', __FILE__ );
define( 'WBWUC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWUC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWUC_DIR . 'inc/class-wbw-license-client.php';
require_once WBWUC_DIR . 'includes/class-wbwuc-core.php';
require_once WBWUC_DIR . 'includes/class-wbwuc-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWUC_SLUG,
		'name' => 'WBW Automotive Unit Converter',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwuc_licensed() {
	return WBW_License_Client::is_active( WBWUC_SLUG );
}

if ( wbwuc_licensed() ) {
	WBWUC_Core::init();
	WBWUC_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWUC_SLUG, array( 'shortcodes' => array( WBWUC_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWUC_Core::SHORTCODE, '__return_empty_string' );
}
