<?php
/**
 * Plugin Name:       WBW Vehicle Gallery and 360 Viewer – Car Photos and Spin View
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-gallery-plugin/
 * Description:       Show vehicles with front, side, rear and interior pictures, a full-screen view with zoom, and a 360° view that visitors turn with the mouse or a finger. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-gallery
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWVG
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWVG_VERSION', '1.0.0' );
define( 'WBWVG_SLUG', 'wbw-vehicle-gallery' );
define( 'WBWVG_FILE', __FILE__ );
define( 'WBWVG_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWVG_URL', plugin_dir_url( __FILE__ ) );

require_once WBWVG_DIR . 'inc/class-wbw-license-client.php';
require_once WBWVG_DIR . 'includes/class-wbwvg-plugin.php';
require_once WBWVG_DIR . 'includes/class-wbwvg-kit.php';
require_once WBWVG_DIR . 'includes/class-wbwvg-records.php';
require_once WBWVG_DIR . 'includes/class-wbwvg-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWVG_SLUG,
		'name' => 'WBW Vehicle Gallery and 360 Viewer',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwvg_licensed() {
	return WBW_License_Client::is_active( WBWVG_SLUG );
}

if ( wbwvg_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWVG_Kit::init();
			WBWVG_Records::init();
			if ( is_admin() ) {
				WBWVG_Settings::init();
			}
			if ( method_exists( 'WBWVG_Plugin', 'init' ) ) {
				WBWVG_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWVG_SLUG, array( 'shortcodes' => array( 'wbw_vehicle_gallery' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_vehicle_gallery' ) as $wbwvg_tag ) {
			add_shortcode( $wbwvg_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwvg_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwvg_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwvg_rules' );
		wp_clear_scheduled_hook( 'wbwvg_cron' );
		flush_rewrite_rules();
	}
);
