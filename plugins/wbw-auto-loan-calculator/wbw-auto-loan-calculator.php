<?php
/**
 * Plugin Name:       WBW Auto Loan and EMI Calculator – Car Finance Calculator
 * Plugin URI:        https://webbuilderwordpress.com/wbw-auto-loan-calculator-plugin/
 * Description:       Car loan / EMI calculator for dealerships and automotive websites: vehicle price, down payment, interest rate, loan term and fees give the monthly installment, total interest, total cost and a month-by-month schedule. 30 currencies, print, your own colours. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-auto-loan-calculator
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWAutoLoan
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWAL_VERSION', '1.0.0' );
define( 'WBWAL_SLUG', 'wbw-auto-loan-calculator' );
define( 'WBWAL_FILE', __FILE__ );
define( 'WBWAL_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWAL_URL', plugin_dir_url( __FILE__ ) );

require_once WBWAL_DIR . 'inc/class-wbw-license-client.php';
require_once WBWAL_DIR . 'includes/class-wbwal-core.php';
require_once WBWAL_DIR . 'includes/class-wbwal-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWAL_SLUG,
		'name' => 'WBW Auto Loan and EMI Calculator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwal_licensed() {
	return WBW_License_Client::is_active( WBWAL_SLUG );
}

if ( wbwal_licensed() ) {
	WBWAL_Core::init();
	WBWAL_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWAL_SLUG, array( 'shortcodes' => array( WBWAL_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWAL_Core::SHORTCODE, '__return_empty_string' );
}
