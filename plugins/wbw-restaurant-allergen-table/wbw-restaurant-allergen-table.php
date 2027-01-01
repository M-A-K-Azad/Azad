<?php
/**
 * Plugin Name:       WBW Restaurant Allergen Table – Allergen Chart for Your Menu
 * Plugin URI:        https://webbuilderwordpress.com/wbw-restaurant-allergen-table-plugin/
 * Description:       Show which dishes contain the 14 main allergens and which may contain traces, in one chart guests can filter and you can print. Reads the dishes of WBW Restaurant Menu. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-restaurant-allergen-table
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWAT
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWAT_VERSION', '1.0.0' );
define( 'WBWAT_SLUG', 'wbw-restaurant-allergen-table' );
define( 'WBWAT_FILE', __FILE__ );
define( 'WBWAT_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWAT_URL', plugin_dir_url( __FILE__ ) );

require_once WBWAT_DIR . 'inc/class-wbw-license-client.php';
require_once WBWAT_DIR . 'includes/class-wbwat-plugin.php';
require_once WBWAT_DIR . 'includes/class-wbwat-kit.php';
require_once WBWAT_DIR . 'includes/class-wbwat-records.php';
require_once WBWAT_DIR . 'includes/class-wbwat-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWAT_SLUG,
		'name' => 'WBW Restaurant Allergen Table',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwat_licensed() {
	return WBW_License_Client::is_active( WBWAT_SLUG );
}

if ( wbwat_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWAT_Kit::init();
			WBWAT_Records::init();
			if ( is_admin() ) {
				WBWAT_Settings::init();
			}
			if ( method_exists( 'WBWAT_Plugin', 'init' ) ) {
				WBWAT_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWAT_SLUG, array( 'shortcodes' => array( 'wbw_allergen_table', 'wbw_allergen_list' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_allergen_table', 'wbw_allergen_list' ) as $wbwat_tag ) {
			add_shortcode( $wbwat_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwat_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwat_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwat_rules' );
		wp_clear_scheduled_hook( 'wbwat_cron' );
		flush_rewrite_rules();
	}
);
