<?php
/**
 * Plugin Name:       WBW Property Alerts
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-alerts-plugin/
 * Description:       Email alerts for home seekers: "Save this search" on your property search, new matching homes by email (right away, daily or weekly), price-drop and "sold / rented" alerts for saved properties, one-click unsubscribe and a page where visitors manage their alerts. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-alerts
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPropertyAlerts
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWAL_VERSION', '1.0.0' );
define( 'WBWAL_SLUG', 'wbw-property-alerts' );
define( 'WBWAL_FILE', __FILE__ );
define( 'WBWAL_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWAL_URL', plugin_dir_url( __FILE__ ) );

require_once WBWAL_DIR . 'inc/class-wbw-license-client.php';
require_once WBWAL_DIR . 'includes/class-wbwal-store.php';
require_once WBWAL_DIR . 'includes/class-wbwal-core.php';
require_once WBWAL_DIR . 'includes/class-wbwal-mail.php';
require_once WBWAL_DIR . 'includes/class-wbwal-front.php';
require_once WBWAL_DIR . 'includes/class-wbwal-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWAL_SLUG,
		'name' => 'WBW Property Alerts',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise no alerts are sent and the
 * buttons are hidden. Saved searches are kept.
 */
function wbwal_licensed() {
	return WBW_License_Client::is_active( WBWAL_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

register_activation_hook( WBWAL_FILE, array( 'WBWAL_Store', 'install' ) );
register_deactivation_hook( WBWAL_FILE, array( 'WBWAL_Core', 'unschedule' ) );

if ( wbwal_licensed() ) {
	WBWAL_Store::init();
	WBWAL_Core::init();
	WBWAL_Front::init();
	WBWAL_Admin::init();
} else {
	WBWAL_Core::unschedule();
	WBW_License_Client::lock_down(
		WBWAL_SLUG,
		array(
			'shortcodes' => array( 'wbw_save_search', 'wbw_property_alerts' ),
			'reason'     => WBW_License_Client::is_active( WBWAL_SLUG ) ? 'WBW Property Alerts is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-alerts', false, dirname( plugin_basename( WBWAL_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Property Alerts needs the free WBW Property Manager plugin.', 'wbw-property-alerts' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-alerts' ) . '</a></p></div>';
	}
);
