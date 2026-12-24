<?php
/**
 * Plugin Name:       WBW Property Listings – Real Estate Grid, List & Carousel
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-listings-plugin/
 * Description:       Show your properties in beautiful cards: grid, list, masonry, carousel, featured and compact layouts, Featured / Verified / New badges, WhatsApp and call buttons, quick view popup, AJAX load more and sorting, and your own colours. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.1.1
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-listings
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPropertyListings
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWPL_VERSION', '1.1.1' );
define( 'WBWPL_SLUG', 'wbw-property-listings' );
define( 'WBWPL_FILE', __FILE__ );
define( 'WBWPL_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWPL_URL', plugin_dir_url( __FILE__ ) );

require_once WBWPL_DIR . 'inc/class-wbw-license-client.php';
require_once WBWPL_DIR . 'includes/class-wbwpl-render.php';
require_once WBWPL_DIR . 'includes/class-wbwpl-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWPL_SLUG,
		'name' => 'WBW Property Listings',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise the plugin is disabled.
 */
function wbwpl_licensed() {
	return WBW_License_Client::is_active( WBWPL_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

if ( wbwpl_licensed() ) {
	WBWPL_Render::init();
	WBWPL_Settings::init();
} else {
	WBW_License_Client::lock_down(
		WBWPL_SLUG,
		array(
			'shortcodes' => array( 'wbw_property_list', 'wbw_property_listings' ),
			'reason'     => WBW_License_Client::is_active( WBWPL_SLUG ) ? 'WBW Property Listings is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-listings', false, dirname( plugin_basename( WBWPL_FILE ) ) . '/languages' );
	}
);

/** Clear dependency notice when WBW Property Manager is missing. */
add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'WBW Property Listings needs WBW Property Manager.', 'wbw-property-listings' ) . '</strong> ' . esc_html__( 'Install and activate the free WBW Property Manager plugin to add the properties that Listings shows.', 'wbw-property-listings' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-listings' ) . '</a></p></div>';
	}
);
