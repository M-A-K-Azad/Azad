<?php
/**
 * Plugin Name:       WBW Lease vs Buy Calculator – Compare Car Leasing and Buying
 * Plugin URI:        https://webbuilderwordpress.com/wbw-lease-vs-buy-calculator-plugin/
 * Description:       Visitors compare leasing a car with buying it: money paid, value left, net cost, cost per month and a chart, side by side. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-lease-vs-buy-calculator
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWLB
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWLB_VERSION', '1.0.0' );
define( 'WBWLB_SLUG', 'wbw-lease-vs-buy-calculator' );
define( 'WBWLB_FILE', __FILE__ );
define( 'WBWLB_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWLB_URL', plugin_dir_url( __FILE__ ) );

require_once WBWLB_DIR . 'inc/class-wbw-license-client.php';
require_once WBWLB_DIR . 'includes/class-wbwlb-plugin.php';
require_once WBWLB_DIR . 'includes/class-wbwlb-kit.php';
require_once WBWLB_DIR . 'includes/class-wbwlb-calc.php';
require_once WBWLB_DIR . 'includes/class-wbwlb-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWLB_SLUG,
		'name' => 'WBW Lease vs Buy Calculator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwlb_licensed() {
	return WBW_License_Client::is_active( WBWLB_SLUG );
}

if ( wbwlb_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWLB_Kit::init();
			if ( is_admin() ) {
				WBWLB_Settings::init();
			}
			if ( method_exists( 'WBWLB_Plugin', 'init' ) ) {
				WBWLB_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWLB_SLUG, array( 'shortcodes' => array( 'wbw_lease_vs_buy' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_lease_vs_buy' ) as $wbwlb_tag ) {
			add_shortcode( $wbwlb_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwlb_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwlb_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwlb_rules' );
		wp_clear_scheduled_hook( 'wbwlb_cron' );
		flush_rewrite_rules();
	}
);
