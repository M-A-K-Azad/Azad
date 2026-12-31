<?php
/**
 * Plugin Name:       WBW Car Depreciation Calculator – Future Car Value Estimate
 * Plugin URI:        https://webbuilderwordpress.com/wbw-car-depreciation-plugin/
 * Description:       Estimate how much value a car loses: value now, future value, loss per year and month, with a value chart and a yearly table. Straight-line and declining-balance methods, one rate or a rate for each year. 30 currencies. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-car-depreciation
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWCarDepreciation
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWCD_VERSION', '1.0.0' );
define( 'WBWCD_SLUG', 'wbw-car-depreciation' );
define( 'WBWCD_FILE', __FILE__ );
define( 'WBWCD_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWCD_URL', plugin_dir_url( __FILE__ ) );

require_once WBWCD_DIR . 'inc/class-wbw-license-client.php';
require_once WBWCD_DIR . 'includes/class-wbwcd-core.php';
require_once WBWCD_DIR . 'includes/class-wbwcd-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWCD_SLUG,
		'name' => 'WBW Car Depreciation Calculator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwcd_licensed() {
	return WBW_License_Client::is_active( WBWCD_SLUG );
}

if ( wbwcd_licensed() ) {
	WBWCD_Core::init();
	WBWCD_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWCD_SLUG, array( 'shortcodes' => array( WBWCD_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWCD_Core::SHORTCODE, '__return_empty_string' );
}
