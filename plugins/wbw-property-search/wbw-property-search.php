<?php
/**
 * Plugin Name:       WBW Property Search and Filter – Real Estate Search
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-search-plugin/
 * Description:       Property search form with Buy / Rent tabs, keyword and Property ID search, type, location, price, bedrooms and advanced filters, instant AJAX results, sorting, filter chips, shareable search links and a mobile filter drawer. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.1.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-search
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPropertySearch
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWPS_VERSION', '1.1.0' );
define( 'WBWPS_SLUG', 'wbw-property-search' );
define( 'WBWPS_FILE', __FILE__ );
define( 'WBWPS_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWPS_URL', plugin_dir_url( __FILE__ ) );

require_once WBWPS_DIR . 'inc/class-wbw-license-client.php';
require_once WBWPS_DIR . 'includes/class-wbwps-search.php';
require_once WBWPS_DIR . 'includes/class-wbwps-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWPS_SLUG,
		'name' => 'WBW Property Search and Filter',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise the plugin is disabled.
 */
function wbwps_licensed() {
	return WBW_License_Client::is_active( WBWPS_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

if ( wbwps_licensed() ) {
	WBWPS_Search::init();
	WBWPS_Settings::init();
} else {
	WBW_License_Client::lock_down(
		WBWPS_SLUG,
		array(
			'shortcodes' => array( 'wbw_property_search', 'wbw_property_search_results' ),
			'reason'     => WBW_License_Client::is_active( WBWPS_SLUG ) ? 'WBW Property Search and Filter is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-search', false, dirname( plugin_basename( WBWPS_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'WBW Property Search and Filter needs WBW Property Manager.', 'wbw-property-search' ) . '</strong> ' . esc_html__( 'Install and activate the free WBW Property Manager plugin to add the properties that visitors search.', 'wbw-property-search' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-search' ) . '</a></p></div>';
	}
);
