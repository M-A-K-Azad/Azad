<?php
/**
 * Plugin Name:       WBW Vehicle Fuel Economy Comparison – Compare Fuel Costs
 * Plugin URI:        https://webbuilderwordpress.com/wbw-fuel-economy-comparison-plugin/
 * Description:       Visitors compare the yearly fuel use and fuel cost of up to four vehicles, in L/100 km, km/L, mpg or kWh, with a table and charts. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-fuel-economy-comparison
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWEC
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWEC_VERSION', '1.0.0' );
define( 'WBWEC_SLUG', 'wbw-fuel-economy-comparison' );
define( 'WBWEC_FILE', __FILE__ );
define( 'WBWEC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWEC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWEC_DIR . 'inc/class-wbw-license-client.php';
require_once WBWEC_DIR . 'includes/class-wbwec-plugin.php';
require_once WBWEC_DIR . 'includes/class-wbwec-kit.php';
require_once WBWEC_DIR . 'includes/class-wbwec-calc.php';
require_once WBWEC_DIR . 'includes/class-wbwec-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWEC_SLUG,
		'name' => 'WBW Vehicle Fuel Economy Comparison',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwec_licensed() {
	return WBW_License_Client::is_active( WBWEC_SLUG );
}

if ( wbwec_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWEC_Kit::init();
			if ( is_admin() ) {
				WBWEC_Settings::init();
			}
			if ( method_exists( 'WBWEC_Plugin', 'init' ) ) {
				WBWEC_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWEC_SLUG, array( 'shortcodes' => array( 'wbw_fuel_economy_comparison' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_fuel_economy_comparison' ) as $wbwec_tag ) {
			add_shortcode( $wbwec_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwec_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwec_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwec_rules' );
		wp_clear_scheduled_hook( 'wbwec_cron' );
		flush_rewrite_rules();
	}
);
