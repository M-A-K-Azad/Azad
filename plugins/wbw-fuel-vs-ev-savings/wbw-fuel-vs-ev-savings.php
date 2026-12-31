<?php
/**
 * Plugin Name:       WBW Fuel vs EV Savings Calculator – Petrol or Electric Car Cost Comparison
 * Plugin URI:        https://webbuilderwordpress.com/wbw-fuel-vs-ev-savings-plugin/
 * Description:       Compare a petrol or diesel car with an electric car: fuel, electricity and maintenance per year, total savings, the break-even point, a cost chart and a yearly table. Visitors use their own numbers. 30 currencies. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-fuel-vs-ev-savings
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWFuelVsEV
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWFE_VERSION', '1.0.0' );
define( 'WBWFE_SLUG', 'wbw-fuel-vs-ev-savings' );
define( 'WBWFE_FILE', __FILE__ );
define( 'WBWFE_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWFE_URL', plugin_dir_url( __FILE__ ) );

require_once WBWFE_DIR . 'inc/class-wbw-license-client.php';
require_once WBWFE_DIR . 'includes/class-wbwfe-core.php';
require_once WBWFE_DIR . 'includes/class-wbwfe-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWFE_SLUG,
		'name' => 'WBW Fuel vs EV Savings Calculator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwfe_licensed() {
	return WBW_License_Client::is_active( WBWFE_SLUG );
}

if ( wbwfe_licensed() ) {
	WBWFE_Core::init();
	WBWFE_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWFE_SLUG, array( 'shortcodes' => array( WBWFE_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWFE_Core::SHORTCODE, '__return_empty_string' );
}
