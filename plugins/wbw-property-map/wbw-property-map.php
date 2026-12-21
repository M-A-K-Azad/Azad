<?php
/**
 * Plugin Name:       WBW Property Map – Interactive Real Estate Map
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-map-plugin/
 * Description:       Interactive property map with price markers, clustering, map + list view, "search this area", "near me" discovery and a nearby-properties map on each property page. Free OpenStreetMap tiles – no API key – or your Mapbox style. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-map
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPropertyMap
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWMAP_VERSION', '1.0.0' );
define( 'WBWMAP_SLUG', 'wbw-property-map' );
define( 'WBWMAP_FILE', __FILE__ );
define( 'WBWMAP_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWMAP_URL', plugin_dir_url( __FILE__ ) );

require_once WBWMAP_DIR . 'inc/class-wbw-license-client.php';
require_once WBWMAP_DIR . 'includes/class-wbwmap-core.php';
require_once WBWMAP_DIR . 'includes/class-wbwmap-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWMAP_SLUG,
		'name' => 'WBW Property Map',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise the plugin is disabled.
 */
function wbwmap_licensed() {
	return WBW_License_Client::is_active( WBWMAP_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

if ( wbwmap_licensed() ) {
	WBWMAP_Core::init();
	WBWMAP_Settings::init();
} else {
	WBW_License_Client::lock_down(
		WBWMAP_SLUG,
		array(
			'shortcodes' => array( 'wbw_property_map' ),
			'reason'     => WBW_License_Client::is_active( WBWMAP_SLUG ) ? 'WBW Property Map is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-map', false, dirname( plugin_basename( WBWMAP_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Property Map needs the free WBW Property Manager plugin – the map shows the properties you add there.', 'wbw-property-map' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-map' ) . '</a></p></div>';
	}
);
