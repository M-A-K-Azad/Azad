<?php
/**
 * Plugin Name:       WBW Wheel Offset Calculator – ET, Inner Clearance and Wheel Position
 * Plugin URI:        https://webbuilderwordpress.com/wbw-wheel-offset-calculator-plugin/
 * Description:       Compare the width and offset (ET) of two wheels on automotive websites: how far the new wheel sticks out, how much inner clearance changes and where the wheel sits, in mm and inches, with a cross-section drawing. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-wheel-offset-calculator
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWWheelOffset
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWWO_VERSION', '1.0.0' );
define( 'WBWWO_SLUG', 'wbw-wheel-offset-calculator' );
define( 'WBWWO_FILE', __FILE__ );
define( 'WBWWO_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWWO_URL', plugin_dir_url( __FILE__ ) );

require_once WBWWO_DIR . 'inc/class-wbw-license-client.php';
require_once WBWWO_DIR . 'includes/class-wbwwo-core.php';
require_once WBWWO_DIR . 'includes/class-wbwwo-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWWO_SLUG,
		'name' => 'WBW Wheel Offset Calculator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwwo_licensed() {
	return WBW_License_Client::is_active( WBWWO_SLUG );
}

if ( wbwwo_licensed() ) {
	WBWWO_Core::init();
	WBWWO_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWWO_SLUG, array( 'shortcodes' => array( WBWWO_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWWO_Core::SHORTCODE, '__return_empty_string' );
}
