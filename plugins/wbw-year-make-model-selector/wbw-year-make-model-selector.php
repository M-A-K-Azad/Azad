<?php
/**
 * Plugin Name:       WBW Year Make Model Selector – Vehicle Filter for Parts Shops
 * Plugin URI:        https://webbuilderwordpress.com/wbw-year-make-model-selector-plugin/
 * Description:       Visitors choose year, make, model, trim and engine and see the products that you listed for that vehicle. Works with WooCommerce, posts or pages. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-year-make-model-selector
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWYM
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWYM_VERSION', '1.0.0' );
define( 'WBWYM_SLUG', 'wbw-year-make-model-selector' );
define( 'WBWYM_FILE', __FILE__ );
define( 'WBWYM_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWYM_URL', plugin_dir_url( __FILE__ ) );

require_once WBWYM_DIR . 'inc/class-wbw-license-client.php';
require_once WBWYM_DIR . 'includes/class-wbwym-plugin.php';
require_once WBWYM_DIR . 'includes/class-wbwym-kit.php';
require_once WBWYM_DIR . 'includes/class-wbwym-records.php';
require_once WBWYM_DIR . 'includes/class-wbwym-fitment.php';
require_once WBWYM_DIR . 'includes/class-wbwym-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWYM_SLUG,
		'name' => 'WBW Year Make Model Selector',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwym_licensed() {
	return WBW_License_Client::is_active( WBWYM_SLUG );
}

if ( wbwym_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWYM_Kit::init();
			WBWYM_Records::init();
			WBWYM_Fitment::init();
			if ( is_admin() ) {
				WBWYM_Settings::init();
			}
			if ( method_exists( 'WBWYM_Plugin', 'init' ) ) {
				WBWYM_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWYM_SLUG, array( 'shortcodes' => array( 'wbw_ymm_selector' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_ymm_selector' ) as $wbwym_tag ) {
			add_shortcode( $wbwym_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwym_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwym_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwym_rules' );
		wp_clear_scheduled_hook( 'wbwym_cron' );
		flush_rewrite_rules();
	}
);
