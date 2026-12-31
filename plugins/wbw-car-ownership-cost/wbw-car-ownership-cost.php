<?php
/**
 * Plugin Name:       WBW Total Car Ownership Cost Calculator – True Cost of a Car
 * Plugin URI:        https://webbuilderwordpress.com/wbw-car-ownership-cost-plugin/
 * Description:       Show what a car really costs: loss in value, loan interest, insurance, fuel, maintenance, repairs, tax and parking, per month, per year and per km or mile, with a cost breakdown and chart. 30 currencies. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-car-ownership-cost
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWCarOwnershipCost
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWOC_VERSION', '1.0.0' );
define( 'WBWOC_SLUG', 'wbw-car-ownership-cost' );
define( 'WBWOC_FILE', __FILE__ );
define( 'WBWOC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWOC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWOC_DIR . 'inc/class-wbw-license-client.php';
require_once WBWOC_DIR . 'includes/class-wbwoc-core.php';
require_once WBWOC_DIR . 'includes/class-wbwoc-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWOC_SLUG,
		'name' => 'WBW Total Car Ownership Cost Calculator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwoc_licensed() {
	return WBW_License_Client::is_active( WBWOC_SLUG );
}

if ( wbwoc_licensed() ) {
	WBWOC_Core::init();
	WBWOC_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWOC_SLUG, array( 'shortcodes' => array( WBWOC_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWOC_Core::SHORTCODE, '__return_empty_string' );
}
