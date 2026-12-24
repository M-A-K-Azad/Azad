<?php
/**
 * Plugin Name:       WBW Property Details Pro – Single Property Page
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-details-plugin/
 * Description:       Beautiful single property pages: 5 layouts, photo gallery with lightbox, key facts, details table, amenities, video, 360° virtual tour, floor plans, OpenStreetMap map, nearby places, agent card with call / WhatsApp / enquiry form, share, print, brochure and similar properties. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.1.2
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-details
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPropertyDetails
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWPD_VERSION', '1.1.2' );
define( 'WBWPD_SLUG', 'wbw-property-details' );
define( 'WBWPD_FILE', __FILE__ );
define( 'WBWPD_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWPD_URL', plugin_dir_url( __FILE__ ) );

require_once WBWPD_DIR . 'inc/class-wbw-license-client.php';
require_once WBWPD_DIR . 'includes/class-wbwpd-render.php';
require_once WBWPD_DIR . 'includes/class-wbwpd-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWPD_SLUG,
		'name' => 'WBW Property Details Pro',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise the plugin is disabled.
 */
function wbwpd_licensed() {
	return WBW_License_Client::is_active( WBWPD_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

if ( wbwpd_licensed() ) {
	WBWPD_Render::init();
	WBWPD_Settings::init();
} else {
	WBW_License_Client::lock_down(
		WBWPD_SLUG,
		array(
			'shortcodes' => array( 'wbw_property_details' ),
			'reason'     => WBW_License_Client::is_active( WBWPD_SLUG ) ? 'WBW Property Details Pro is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-details', false, dirname( plugin_basename( WBWPD_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'WBW Property Details Pro needs WBW Property Manager.', 'wbw-property-details' ) . '</strong> ' . esc_html__( 'Install and activate the free WBW Property Manager plugin to add the properties that Details Pro designs.', 'wbw-property-details' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-details' ) . '</a></p></div>';
	}
);
