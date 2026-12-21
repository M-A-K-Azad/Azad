<?php
/**
 * Plugin Name:       WBW Mortgage and EMI Calculator – Home Loan Calculator
 * Plugin URI:        https://webbuilderwordpress.com/wbw-mortgage-calculator-plugin/
 * Description:       Mortgage / home loan EMI calculator: property price, down payment, interest rate and loan term give the monthly installment, total interest, total payment, a principal vs interest chart and a year-by-year schedule. Fills in the price on WBW property pages automatically. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-mortgage-calculator
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWMortgageCalculator
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWMC_VERSION', '1.0.0' );
define( 'WBWMC_SLUG', 'wbw-mortgage-calculator' );
define( 'WBWMC_FILE', __FILE__ );
define( 'WBWMC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWMC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWMC_DIR . 'inc/class-wbw-license-client.php';
require_once WBWMC_DIR . 'includes/class-wbwmc-core.php';
require_once WBWMC_DIR . 'includes/class-wbwmc-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWMC_SLUG,
		'name' => 'WBW Mortgage and EMI Calculator',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid. It works on any site;
 * WBW Property Manager is optional (it adds the calculator to property pages).
 */
function wbwmc_licensed() {
	return WBW_License_Client::is_active( WBWMC_SLUG );
}

if ( wbwmc_licensed() ) {
	WBWMC_Core::init();
	WBWMC_Settings::init();
} else {
	WBW_License_Client::lock_down( WBWMC_SLUG, array( 'shortcodes' => array( 'wbw_mortgage_calculator', 'wbw_emi_calculator' ) ) );
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-mortgage-calculator', false, dirname( plugin_basename( WBWMC_FILE ) ) . '/languages' );
	}
);
