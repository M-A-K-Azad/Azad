<?php
/**
 * Plugin Name:       WBW Featured Property Manager – Promote and Sell Featured Listings
 * Plugin URI:        https://webbuilderwordpress.com/wbw-featured-properties-plugin/
 * Description:       Feature properties for a set number of days, schedule start dates, limit featured spots with a waiting line, sell featured days through WBW Real Estate Payments, include featured listings in membership plans, show featured properties first everywhere, and see impressions and views. Shortcodes for featured grids and carousels, and an owner "Promote" page. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-featured-properties
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWFeatured
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWFT_VERSION', '1.0.0' );
define( 'WBWFT_SLUG', 'wbw-featured-properties' );
define( 'WBWFT_FILE', __FILE__ );
define( 'WBWFT_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWFT_URL', plugin_dir_url( __FILE__ ) );

require_once WBWFT_DIR . 'inc/class-wbw-license-client.php';
require_once WBWFT_DIR . 'includes/class-wbwft-core.php';
require_once WBWFT_DIR . 'includes/class-wbwft-front.php';
require_once WBWFT_DIR . 'includes/class-wbwft-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWFT_SLUG,
		'name' => 'WBW Featured Property Manager',
		'type' => 'plugin',
	)
);

/** True while this plugin's key AND WBW Property Manager's key are valid. */
function wbwft_licensed() {
	return WBW_License_Client::is_active( WBWFT_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

/**
 * Feature a property for a number of days (developers).
 *
 * @return int|false History entry ID.
 */
function wbw_feature_property( $property_id, $days, $source = 'admin' ) {
	return wbwft_licensed() ? WBWFT_Core::start( $property_id, $days, $source ) : false;
}

register_activation_hook( WBWFT_FILE, array( 'WBWFT_Core', 'install' ) );
register_deactivation_hook( WBWFT_FILE, array( 'WBWFT_Core', 'unschedule' ) );

if ( wbwft_licensed() ) {
	WBWFT_Core::init();
	WBWFT_Front::init();
	WBWFT_Admin::init();
} else {
	WBWFT_Core::unschedule();
	WBW_License_Client::lock_down(
		WBWFT_SLUG,
		array(
			'shortcodes' => array( 'wbw_featured_properties', 'wbw_featured_carousel', 'wbw_feature_property' ),
			'reason'     => WBW_License_Client::is_active( WBWFT_SLUG ) ? 'WBW Featured Property Manager is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-featured-properties', false, dirname( plugin_basename( WBWFT_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Featured Property Manager needs WBW Property Manager. Please install and activate it.', 'wbw-featured-properties' ) . '</p></div>';
	}
);
