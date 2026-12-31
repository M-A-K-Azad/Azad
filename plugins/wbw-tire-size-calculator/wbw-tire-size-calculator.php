<?php
/**
 * Plugin Name:       WBW Tire Size Calculator – Tire Diameter, Sidewall and Revolutions
 * Plugin URI:        https://webbuilderwordpress.com/wbw-tire-size-calculator-plugin/
 * Description:       Tire size calculator for automotive websites: type a size such as 225/45R17, or enter the width, aspect ratio and rim, and see the sidewall height, overall diameter, circumference and revolutions per km and mile, with a drawing and a plain explanation of each measurement. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-tire-size-calculator
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWTireSize
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWTS_VERSION', '1.0.0' );
define( 'WBWTS_SLUG', 'wbw-tire-size-calculator' );
define( 'WBWTS_FILE', __FILE__ );
define( 'WBWTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWTS_URL', plugin_dir_url( __FILE__ ) );

require_once WBWTS_DIR . 'inc/class-wbw-license-client.php';
require_once WBWTS_DIR . 'includes/class-wbwts-core.php';
require_once WBWTS_DIR . 'includes/class-wbwts-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWTS_SLUG,
		'name' => 'WBW Tire Size Calculator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwts_licensed() {
	return WBW_License_Client::is_active( WBWTS_SLUG );
}

if ( wbwts_licensed() ) {
	WBWTS_Core::init();
	WBWTS_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWTS_SLUG, array( 'shortcodes' => array( WBWTS_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWTS_Core::SHORTCODE, '__return_empty_string' );
}
