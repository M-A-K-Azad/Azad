<?php
/**
 * Plugin Name:       WBW Auto Loan and EMI Calculator – Car Finance Calculator
 * Plugin URI:        https://webbuilderwordpress.com/wbw-auto-loan-calculator-plugin/
 * Description:       Car loan / EMI calculator for dealerships and automotive websites: vehicle price, down payment, interest rate, loan term and fees give the monthly installment, total interest, total cost and a month-by-month schedule. 30 currencies, print, your own colours. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.1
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

define( 'WBWLN_VERSION', '1.0.1' );
define( 'WBWLN_SLUG', 'wbw-auto-loan-calculator' );
define( 'WBWLN_FILE', __FILE__ );
define( 'WBWLN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWLN_URL', plugin_dir_url( __FILE__ ) );

require_once WBWLN_DIR . 'inc/class-wbw-license-client.php';
require_once WBWLN_DIR . 'includes/class-wbwln-core.php';
require_once WBWLN_DIR . 'includes/class-wbwln-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWLN_SLUG,
		'name' => 'WBW Auto Loan and EMI Calculator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwln_licensed() {
	return WBW_License_Client::is_active( WBWLN_SLUG );
}

WBWLN_Core::migrate();

if ( wbwln_licensed() ) {
	WBWLN_Core::init();
	WBWLN_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWLN_SLUG, array( 'shortcodes' => array( WBWLN_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWLN_Core::SHORTCODE, '__return_empty_string' );
}
