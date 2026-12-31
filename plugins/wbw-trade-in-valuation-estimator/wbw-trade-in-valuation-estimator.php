<?php
/**
 * Plugin Name:       WBW Trade-In Valuation Estimator – Car Trade-In Form
 * Plugin URI:        https://webbuilderwordpress.com/wbw-trade-in-valuation-estimator-plugin/
 * Description:       Customers describe the vehicle they want to trade in, see a first estimate from your own rules and ask for your official valuation, with photos. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-trade-in-valuation-estimator
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWTV
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWTV_VERSION', '1.0.0' );
define( 'WBWTV_SLUG', 'wbw-trade-in-valuation-estimator' );
define( 'WBWTV_FILE', __FILE__ );
define( 'WBWTV_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWTV_URL', plugin_dir_url( __FILE__ ) );

require_once WBWTV_DIR . 'inc/class-wbw-license-client.php';
require_once WBWTV_DIR . 'includes/class-wbwtv-plugin.php';
require_once WBWTV_DIR . 'includes/class-wbwtv-kit.php';
require_once WBWTV_DIR . 'includes/class-wbwtv-records.php';
require_once WBWTV_DIR . 'includes/class-wbwtv-forms.php';
require_once WBWTV_DIR . 'includes/class-wbwtv-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWTV_SLUG,
		'name' => 'WBW Trade-In Valuation Estimator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwtv_licensed() {
	return WBW_License_Client::is_active( WBWTV_SLUG );
}

if ( wbwtv_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWTV_Kit::init();
			WBWTV_Records::init();
			WBWTV_Forms::init();
			if ( is_admin() ) {
				WBWTV_Settings::init();
			}
			if ( method_exists( 'WBWTV_Plugin', 'init' ) ) {
				WBWTV_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWTV_SLUG, array( 'shortcodes' => array( 'wbw_trade_in_valuation' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_trade_in_valuation' ) as $wbwtv_tag ) {
			add_shortcode( $wbwtv_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwtv_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwtv_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwtv_rules' );
		wp_clear_scheduled_hook( 'wbwtv_cron' );
		flush_rewrite_rules();
	}
);
