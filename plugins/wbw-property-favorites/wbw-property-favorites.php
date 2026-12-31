<?php
/**
 * Plugin Name:       WBW Property Favorites – Real Estate Wishlist
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-favorites-plugin/
 * Description:       Heart buttons on property cards and detail pages, a saved-properties page for every visitor, a header counter, guest favorites kept privately in the browser and moved to the account at login, and "saved" counts for each property. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-favorites
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPropertyFavorites
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWFAV_VERSION', '1.0.0' );
define( 'WBWFAV_SLUG', 'wbw-property-favorites' );
define( 'WBWFAV_FILE', __FILE__ );
define( 'WBWFAV_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWFAV_URL', plugin_dir_url( __FILE__ ) );

require_once WBWFAV_DIR . 'inc/class-wbw-license-client.php';
require_once WBWFAV_DIR . 'includes/class-wbwfav-core.php';
require_once WBWFAV_DIR . 'includes/class-wbwfav-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWFAV_SLUG,
		'name' => 'WBW Property Favorites',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise the plugin is disabled.
 */
function wbwfav_licensed() {
	return WBW_License_Client::is_active( WBWFAV_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

if ( wbwfav_licensed() ) {
	WBWFAV_Core::init();
	WBWFAV_Settings::init();
} else {
	WBW_License_Client::lock_down(
		WBWFAV_SLUG,
		array(
			'shortcodes' => array( 'wbw_favorites', 'wbw_favorite_button', 'wbw_favorites_count' ),
			'reason'     => WBW_License_Client::is_active( WBWFAV_SLUG ) ? 'WBW Property Favorites is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-favorites', false, dirname( plugin_basename( WBWFAV_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Property Favorites needs the free WBW Property Manager plugin – visitors save the properties you add there.', 'wbw-property-favorites' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-favorites' ) . '</a></p></div>';
	}
);
