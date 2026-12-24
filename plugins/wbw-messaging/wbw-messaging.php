<?php
/**
 * Plugin Name:       WBW Real Estate Messaging
 * Plugin URI:        https://webbuilderwordpress.com/wbw-messaging-plugin/
 * Description:       Private messages between buyers or tenants and the agent or owner of a property: a "Message the agent" button on every property, an inbox with conversations, photos and PDFs, unread counts, email alerts and moderation for the site owner. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-messaging
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWMessaging
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWMSG_VERSION', '1.0.0' );
define( 'WBWMSG_SLUG', 'wbw-messaging' );
define( 'WBWMSG_FILE', __FILE__ );
define( 'WBWMSG_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWMSG_URL', plugin_dir_url( __FILE__ ) );

require_once WBWMSG_DIR . 'inc/class-wbw-license-client.php';
require_once WBWMSG_DIR . 'includes/class-wbwmsg-store.php';
require_once WBWMSG_DIR . 'includes/class-wbwmsg-core.php';
require_once WBWMSG_DIR . 'includes/class-wbwmsg-front.php';
require_once WBWMSG_DIR . 'includes/class-wbwmsg-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWMSG_SLUG,
		'name' => 'WBW Real Estate Messaging',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise the plugin is disabled and
 * the inbox and buttons are hidden. Conversations are kept.
 */
function wbwmsg_licensed() {
	return WBW_License_Client::is_active( WBWMSG_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

/** The two tables are made on activation (and checked on every update). */
register_activation_hook( WBWMSG_FILE, array( 'WBWMSG_Store', 'install' ) );

if ( wbwmsg_licensed() ) {
	WBWMSG_Store::init();
	WBWMSG_Core::init();
	WBWMSG_Front::init();
	WBWMSG_Admin::init();
} else {
	WBW_License_Client::lock_down(
		WBWMSG_SLUG,
		array(
			'shortcodes' => array( 'wbw_messages', 'wbw_message_button' ),
			'reason'     => WBW_License_Client::is_active( WBWMSG_SLUG ) ? 'WBW Real Estate Messaging is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-messaging', false, dirname( plugin_basename( WBWMSG_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Real Estate Messaging needs the free WBW Property Manager plugin.', 'wbw-messaging' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-messaging' ) . '</a></p></div>';
	}
);
