<?php
/**
 * Plugin Name:       WBW Tire and Wheel Comparison Calculator – Diameter, Speedometer and Ground Clearance
 * Plugin URI:        https://webbuilderwordpress.com/wbw-tire-wheel-comparison-plugin/
 * Description:       Compare two tire and wheel sizes on automotive websites: overall diameter, circumference and sidewall, the difference in mm and percent, the speedometer difference and the ground clearance change, with a drawing to scale and a warning above your own limit. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-tire-wheel-comparison
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWTireComparison
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWTC_VERSION', '1.0.0' );
define( 'WBWTC_SLUG', 'wbw-tire-wheel-comparison' );
define( 'WBWTC_FILE', __FILE__ );
define( 'WBWTC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWTC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWTC_DIR . 'inc/class-wbw-license-client.php';
require_once WBWTC_DIR . 'includes/class-wbwtc-core.php';
require_once WBWTC_DIR . 'includes/class-wbwtc-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWTC_SLUG,
		'name' => 'WBW Tire and Wheel Comparison Calculator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwtc_licensed() {
	return WBW_License_Client::is_active( WBWTC_SLUG );
}

if ( wbwtc_licensed() ) {
	WBWTC_Core::init();
	WBWTC_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWTC_SLUG, array( 'shortcodes' => array( WBWTC_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWTC_Core::SHORTCODE, '__return_empty_string' );
}
