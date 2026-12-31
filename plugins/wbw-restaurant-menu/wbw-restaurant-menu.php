<?php
/**
 * Plugin Name:       WBW Restaurant Menu – Food and Drink Menus
 * Plugin URI:        https://webbuilderwordpress.com/wbw-restaurant-menu-plugin/
 * Description:       Show your food and drink menus: sections, photos, prices and sizes, allergens, dietary labels, search and filters, and a page for every dish. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-restaurant-menu
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWRM
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWRM_VERSION', '1.0.0' );
define( 'WBWRM_SLUG', 'wbw-restaurant-menu' );
define( 'WBWRM_FILE', __FILE__ );
define( 'WBWRM_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWRM_URL', plugin_dir_url( __FILE__ ) );

require_once WBWRM_DIR . 'inc/class-wbw-license-client.php';
require_once WBWRM_DIR . 'includes/class-wbwrm-plugin.php';
require_once WBWRM_DIR . 'includes/class-wbwrm-kit.php';
require_once WBWRM_DIR . 'includes/class-wbwrm-records.php';
require_once WBWRM_DIR . 'includes/class-wbwrm-single.php';
require_once WBWRM_DIR . 'includes/class-wbwrm-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWRM_SLUG,
		'name' => 'WBW Restaurant Menu',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwrm_licensed() {
	return WBW_License_Client::is_active( WBWRM_SLUG );
}

if ( wbwrm_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWRM_Kit::init();
			WBWRM_Records::init();
			WBWRM_Single::init();
			if ( is_admin() ) {
				WBWRM_Settings::init();
			}
			if ( method_exists( 'WBWRM_Plugin', 'init' ) ) {
				WBWRM_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWRM_SLUG, array( 'shortcodes' => array( 'wbw_restaurant_menu' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_restaurant_menu' ) as $wbwrm_tag ) {
			add_shortcode( $wbwrm_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwrm_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwrm_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwrm_rules' );
		wp_clear_scheduled_hook( 'wbwrm_cron' );
		flush_rewrite_rules();
	}
);
