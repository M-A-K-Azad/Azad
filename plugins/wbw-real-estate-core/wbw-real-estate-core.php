<?php
/**
 * Plugin Name:       WBW Real Estate Core and Integrations
 * Plugin URI:        https://webbuilderwordpress.com/wbw-real-estate-core-plugin/
 * Description:       The control centre of the WBW Real Estate suite: one dashboard for all 30 plugins (installed, active, versions, keys, tutorials), shared integrations (maps keys, email and SMTP, SMS, WhatsApp, payments links, Google Analytics and Meta Pixel, AI key), one brand colour for every plugin, notifications with a log, a real estate manager role, system status, duplicate library clean-up and a developer API. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-real-estate-core
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWCore
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWCORE_VERSION', '1.0.0' );
define( 'WBWCORE_SLUG', 'wbw-real-estate-core' );
define( 'WBWCORE_FILE', __FILE__ );
define( 'WBWCORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWCORE_URL', plugin_dir_url( __FILE__ ) );

require_once WBWCORE_DIR . 'inc/class-wbw-license-client.php';
require_once WBWCORE_DIR . 'includes/class-wbwcore-suite.php';
require_once WBWCORE_DIR . 'includes/class-wbwcore-settings.php';
require_once WBWCORE_DIR . 'includes/class-wbwcore-services.php';
require_once WBWCORE_DIR . 'includes/class-wbwcore-admin.php';
require_once WBWCORE_DIR . 'includes/functions.php';

WBW_License_Client::register(
	array(
		'slug' => WBWCORE_SLUG,
		'name' => 'WBW Real Estate Core and Integrations',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's own key is valid. Core does not need WBW Property Manager,
 * so it can also be the first plugin you install.
 */
function wbwcore_licensed() {
	return WBW_License_Client::is_active( WBWCORE_SLUG );
}

register_activation_hook( WBWCORE_FILE, array( 'WBWCORE_Services', 'activate' ) );
register_deactivation_hook( WBWCORE_FILE, array( 'WBWCORE_Services', 'deactivate' ) );

// The dashboard, the suite overview and system status always work, so you can see what is missing.
WBWCORE_Admin::init();

if ( wbwcore_licensed() ) {
	WBWCORE_Services::init();
} else {
	WBW_License_Client::lock_down(
		WBWCORE_SLUG,
		array(
			'shortcodes' => array( 'wbw_whatsapp_link' ),
			'reason'     => '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-real-estate-core', false, dirname( plugin_basename( WBWCORE_FILE ) ) . '/languages' );
		/**
		 * Fires when WBW Real Estate Core is loaded. Other plugins can use the wbw_re_* functions from here on.
		 *
		 * @param bool $licensed Whether its key is valid (integrations and services are on).
		 */
		do_action( 'wbw_re_core_loaded', wbwcore_licensed() );
	},
	20
);
