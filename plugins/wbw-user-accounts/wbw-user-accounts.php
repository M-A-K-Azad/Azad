<?php
/**
 * Plugin Name:       WBW Real Estate User Accounts
 * Plugin URI:        https://webbuilderwordpress.com/wbw-user-accounts-plugin/
 * Description:       Front-end login, registration and password recovery for real estate websites, with buyer, tenant, owner and agent accounts, email verification, profiles with photos and one "My Account" dashboard for saved homes, enquiries, viewings, listings, messages and alerts. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.1
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-user-accounts
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWUserAccounts
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWUA_VERSION', '1.0.1' );
define( 'WBWUA_SLUG', 'wbw-user-accounts' );
define( 'WBWUA_FILE', __FILE__ );
define( 'WBWUA_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWUA_URL', plugin_dir_url( __FILE__ ) );

require_once WBWUA_DIR . 'inc/class-wbw-license-client.php';
require_once WBWUA_DIR . 'includes/class-wbwua-core.php';
require_once WBWUA_DIR . 'includes/class-wbwua-forms.php';
require_once WBWUA_DIR . 'includes/class-wbwua-dashboard.php';
require_once WBWUA_DIR . 'includes/class-wbwua-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWUA_SLUG,
		'name' => 'WBW Real Estate User Accounts',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise the plugin is disabled and
 * WordPress's own login pages are used again.
 */
function wbwua_licensed() {
	return WBW_License_Client::is_active( WBWUA_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

/** The account roles are added on activation, so the site never has users with a missing role. */
register_activation_hook( WBWUA_FILE, array( 'WBWUA_Core', 'add_roles' ) );

if ( wbwua_licensed() ) {
	WBWUA_Core::init();
	WBWUA_Forms::init();
	WBWUA_Dashboard::init();
	WBWUA_Settings::init();
} else {
	WBW_License_Client::lock_down(
		WBWUA_SLUG,
		array(
			'shortcodes' => array( 'wbw_account', 'wbw_login', 'wbw_register', 'wbw_account_link' ),
			'reason'     => WBW_License_Client::is_active( WBWUA_SLUG ) ? 'WBW Real Estate User Accounts is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-user-accounts', false, dirname( plugin_basename( WBWUA_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Real Estate User Accounts needs the free WBW Property Manager plugin.', 'wbw-user-accounts' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-user-accounts' ) . '</a></p></div>';
	}
);
