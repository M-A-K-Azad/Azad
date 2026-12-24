<?php
/**
 * Plugin Name:       WBW Fuel Cost Calculator – Mileage and Fuel Expense Calculator
 * Plugin URI:        https://webbuilderwordpress.com/wbw-fuel-cost-calculator-plugin/
 * Description:       Fuel cost calculator for automotive websites: driving distance, fuel economy and fuel price give the daily, weekly, monthly and yearly fuel use and cost, and the cost per kilometre or mile. Petrol, diesel, CNG and your own fuel types, km/L, L/100 km and MPG, 30 currencies. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-fuel-cost-calculator
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWFuelCost
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWFC_VERSION', '1.0.0' );
define( 'WBWFC_SLUG', 'wbw-fuel-cost-calculator' );
define( 'WBWFC_FILE', __FILE__ );
define( 'WBWFC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWFC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWFC_DIR . 'inc/class-wbw-license-client.php';
require_once WBWFC_DIR . 'includes/class-wbwfc-core.php';
require_once WBWFC_DIR . 'includes/class-wbwfc-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWFC_SLUG,
		'name' => 'WBW Fuel Cost Calculator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwfc_licensed() {
	return WBW_License_Client::is_active( WBWFC_SLUG );
}

if ( wbwfc_licensed() ) {
	WBWFC_Core::init();
	WBWFC_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWFC_SLUG, array( 'shortcodes' => array( WBWFC_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWFC_Core::SHORTCODE, '__return_empty_string' );
}
