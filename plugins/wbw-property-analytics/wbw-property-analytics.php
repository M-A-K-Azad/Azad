<?php
/**
 * Plugin Name:       WBW Property Analytics – Views, Leads and Reports for Real Estate
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-analytics-plugin/
 * Description:       See how every property performs: views, unique visitors, listing impressions, favourite and compare clicks, phone and WhatsApp clicks, inquiries and viewing requests. Dashboard with charts, popular properties, agent performance and monthly totals; date, property and agent filters; CSV export and printable reports. Privacy-friendly: no cookies, anonymous daily visitor codes, consent and retention settings. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-analytics
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWAnalytics
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWAN_VERSION', '1.0.0' );
define( 'WBWAN_SLUG', 'wbw-property-analytics' );
define( 'WBWAN_FILE', __FILE__ );
define( 'WBWAN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWAN_URL', plugin_dir_url( __FILE__ ) );

require_once WBWAN_DIR . 'inc/class-wbw-license-client.php';
require_once WBWAN_DIR . 'includes/class-wbwan-core.php';
require_once WBWAN_DIR . 'includes/class-wbwan-report.php';
require_once WBWAN_DIR . 'includes/class-wbwan-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWAN_SLUG,
		'name' => 'WBW Property Analytics',
		'type' => 'plugin',
	)
);

/** True while this plugin's key AND WBW Property Manager's key are valid. */
function wbwan_licensed() {
	return WBW_License_Client::is_active( WBWAN_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

/**
 * Record an event from your own code, e.g. wbw_analytics_track( 'phone', 123 ).
 *
 * @param string $event       One of WBWAN_Core::events().
 * @param int    $property_id Property ID (0 for none).
 * @return bool
 */
function wbw_analytics_track( $event, $property_id = 0 ) {
	return wbwan_licensed() ? WBWAN_Core::record( $event, $property_id ) : false;
}

register_activation_hook( WBWAN_FILE, array( 'WBWAN_Core', 'install' ) );
register_deactivation_hook( WBWAN_FILE, array( 'WBWAN_Core', 'unschedule' ) );

if ( wbwan_licensed() ) {
	WBWAN_Core::init();
	WBWAN_Admin::init();
} else {
	WBWAN_Core::unschedule();
	WBW_License_Client::lock_down(
		WBWAN_SLUG,
		array(
			'shortcodes' => array( 'wbw_property_stats' ),
			'reason'     => WBW_License_Client::is_active( WBWAN_SLUG ) ? 'WBW Property Analytics is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-analytics', false, dirname( plugin_basename( WBWAN_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Property Analytics needs WBW Property Manager. Please install and activate it.', 'wbw-property-analytics' ) . '</p></div>';
	}
);
