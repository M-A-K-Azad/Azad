<?php
/**
 * Plugin Name:       WBW Fuel Economy Converter – km/L, L/100 km, US MPG and UK MPG
 * Plugin URI:        https://webbuilderwordpress.com/wbw-fuel-economy-converter-plugin/
 * Description:       Convert fuel economy between km/L, L/100 km, US MPG and UK MPG, with a swap button, conversion examples and the difference between US and UK gallons. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-fuel-economy-converter
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWFuelEconomy
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWMPG_VERSION', '1.0.0' );
define( 'WBWMPG_SLUG', 'wbw-fuel-economy-converter' );
define( 'WBWMPG_FILE', __FILE__ );
define( 'WBWMPG_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWMPG_URL', plugin_dir_url( __FILE__ ) );

require_once WBWMPG_DIR . 'inc/class-wbw-license-client.php';
require_once WBWMPG_DIR . 'includes/class-wbwmpg-core.php';
require_once WBWMPG_DIR . 'includes/class-wbwmpg-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWMPG_SLUG,
		'name' => 'WBW Fuel Economy Converter',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwmpg_licensed() {
	return WBW_License_Client::is_active( WBWMPG_SLUG );
}

if ( wbwmpg_licensed() ) {
	WBWMPG_Core::init();
	WBWMPG_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWMPG_SLUG, array( 'shortcodes' => array( WBWMPG_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWMPG_Core::SHORTCODE, '__return_empty_string' );
}
