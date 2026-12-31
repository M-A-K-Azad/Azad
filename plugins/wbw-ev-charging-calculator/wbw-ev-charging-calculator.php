<?php
/**
 * Plugin Name:       WBW EV Charging Cost Calculator – Electric Car Charging Cost and Time
 * Plugin URI:        https://webbuilderwordpress.com/wbw-ev-charging-calculator-plugin/
 * Description:       EV charging cost calculator for automotive websites: battery size, charge level, charging efficiency and electricity price give the energy needed, the grid use, the charging cost and time, and the cost per 100 km or 100 miles. Home and public charging presets, 30 currencies. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-ev-charging-calculator
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWEVCharging
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWEV_VERSION', '1.0.0' );
define( 'WBWEV_SLUG', 'wbw-ev-charging-calculator' );
define( 'WBWEV_FILE', __FILE__ );
define( 'WBWEV_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWEV_URL', plugin_dir_url( __FILE__ ) );

require_once WBWEV_DIR . 'inc/class-wbw-license-client.php';
require_once WBWEV_DIR . 'includes/class-wbwev-core.php';
require_once WBWEV_DIR . 'includes/class-wbwev-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWEV_SLUG,
		'name' => 'WBW EV Charging Cost Calculator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwev_licensed() {
	return WBW_License_Client::is_active( WBWEV_SLUG );
}

if ( wbwev_licensed() ) {
	WBWEV_Core::init();
	WBWEV_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWEV_SLUG, array( 'shortcodes' => array( WBWEV_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWEV_Core::SHORTCODE, '__return_empty_string' );
}
