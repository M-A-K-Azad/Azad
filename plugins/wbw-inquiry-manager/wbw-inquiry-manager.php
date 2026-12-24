<?php
/**
 * Plugin Name:       WBW Property Inquiry Manager – Real Estate Leads
 * Plugin URI:        https://webbuilderwordpress.com/wbw-inquiry-manager-plugin/
 * Description:       Every property enquiry in one place: buyer, renter and seller inquiry forms, a leads list with statuses (New → Contacted → Viewing → Negotiating → Won / Lost), assign leads to agents, notes, email alerts, auto-reply and CSV export. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-inquiry-manager
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWInquiryManager
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWIQ_VERSION', '1.0.0' );
define( 'WBWIQ_SLUG', 'wbw-inquiry-manager' );
define( 'WBWIQ_FILE', __FILE__ );
define( 'WBWIQ_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWIQ_URL', plugin_dir_url( __FILE__ ) );

require_once WBWIQ_DIR . 'inc/class-wbw-license-client.php';
require_once WBWIQ_DIR . 'includes/class-wbwiq-core.php';
require_once WBWIQ_DIR . 'includes/class-wbwiq-front.php';
require_once WBWIQ_DIR . 'includes/class-wbwiq-admin.php';
require_once WBWIQ_DIR . 'includes/class-wbwiq-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWIQ_SLUG,
		'name' => 'WBW Property Inquiry Manager',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise the plugin is disabled.
 */
function wbwiq_licensed() {
	return WBW_License_Client::is_active( WBWIQ_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

if ( wbwiq_licensed() ) {
	WBWIQ_Core::init();
	WBWIQ_Front::init();
	WBWIQ_Admin::init();
	WBWIQ_Settings::init();
} else {
	WBW_License_Client::lock_down(
		WBWIQ_SLUG,
		array(
			'shortcodes' => array( 'wbw_inquiry_form' ),
			'reason'     => WBW_License_Client::is_active( WBWIQ_SLUG ) ? 'WBW Property Inquiry Manager is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-inquiry-manager', false, dirname( plugin_basename( WBWIQ_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Property Inquiry Manager needs the free WBW Property Manager plugin.', 'wbw-inquiry-manager' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-inquiry-manager' ) . '</a></p></div>';
	}
);
