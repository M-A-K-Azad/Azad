<?php
/**
 * Plugin Name:       WBW Restaurant QR Code Menu – Table QR Codes
 * Plugin URI:        https://webbuilderwordpress.com/wbw-restaurant-qr-code-menu-plugin/
 * Description:       A QR code for each table that opens your menu on the phone of the guest. Print cards for all tables at once, change where a code leads without printing it again, and see how often each code is scanned. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-restaurant-qr-code-menu
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWQM
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWQM_VERSION', '1.0.0' );
define( 'WBWQM_SLUG', 'wbw-restaurant-qr-code-menu' );
define( 'WBWQM_FILE', __FILE__ );
define( 'WBWQM_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWQM_URL', plugin_dir_url( __FILE__ ) );

require_once WBWQM_DIR . 'inc/class-wbw-license-client.php';
require_once WBWQM_DIR . 'includes/class-wbwqm-plugin.php';
require_once WBWQM_DIR . 'includes/class-wbwqm-kit.php';
require_once WBWQM_DIR . 'includes/class-wbwqm-records.php';
require_once WBWQM_DIR . 'includes/class-wbwqm-settings.php';
require_once WBWQM_DIR . 'includes/class-wbwqm-qr.php';

WBW_License_Client::register(
	array(
		'slug' => WBWQM_SLUG,
		'name' => 'WBW Restaurant QR Code Menu',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwqm_licensed() {
	return WBW_License_Client::is_active( WBWQM_SLUG );
}

if ( wbwqm_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWQM_Kit::init();
			WBWQM_Records::init();
			if ( is_admin() ) {
				WBWQM_Settings::init();
			}
			if ( method_exists( 'WBWQM_Plugin', 'init' ) ) {
				WBWQM_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWQM_SLUG, array( 'shortcodes' => array( 'wbw_qr_code', 'wbw_qr_welcome' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_qr_code', 'wbw_qr_welcome' ) as $wbwqm_tag ) {
			add_shortcode( $wbwqm_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwqm_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwqm_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwqm_rules' );
		wp_clear_scheduled_hook( 'wbwqm_cron' );
		flush_rewrite_rules();
	}
);
