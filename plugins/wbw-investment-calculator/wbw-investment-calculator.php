<?php
/**
 * Plugin Name:       WBW Property Investment Calculator – Rental Yield, ROI and Cash Flow
 * Plugin URI:        https://webbuilderwordpress.com/wbw-investment-calculator-plugin/
 * Description:       Rental property investment calculator: purchase price, down payment, loan, rent, vacancy, expenses, maintenance, management fee and appreciation give gross and net yield, monthly cash flow, cash-on-cash ROI, break-even, a 10-year value and equity chart and a printable report. Fills in the price and rent on WBW property pages. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-investment-calculator
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWInvestmentCalculator
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWIC_VERSION', '1.0.0' );
define( 'WBWIC_SLUG', 'wbw-investment-calculator' );
define( 'WBWIC_FILE', __FILE__ );
define( 'WBWIC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWIC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWIC_DIR . 'inc/class-wbw-license-client.php';
require_once WBWIC_DIR . 'includes/class-wbwic-core.php';
require_once WBWIC_DIR . 'includes/class-wbwic-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWIC_SLUG,
		'name' => 'WBW Property Investment Calculator',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid. It works on any site;
 * WBW Property Manager is optional (it adds the calculator to property pages).
 */
function wbwic_licensed() {
	return WBW_License_Client::is_active( WBWIC_SLUG );
}

if ( wbwic_licensed() ) {
	WBWIC_Core::init();
	WBWIC_Settings::init();
} else {
	WBW_License_Client::lock_down( WBWIC_SLUG, array( 'shortcodes' => array( 'wbw_property_investment_calculator', 'wbw_investment_calculator' ) ) );
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-investment-calculator', false, dirname( plugin_basename( WBWIC_FILE ) ) . '/languages' );
	}
);
