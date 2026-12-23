<?php
/**
 * Plugin Name:       WBW Agent and Agency Manager – Real Estate Agents
 * Plugin URI:        https://webbuilderwordpress.com/wbw-agent-manager-plugin/
 * Description:       Agent and agency profiles with photo, contact buttons, verified badge and their properties; an agent directory with search; assign an agent to each property so the property pages show the right contact. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-agent-manager
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWAgentManager
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWAG_VERSION', '1.0.0' );
define( 'WBWAG_SLUG', 'wbw-agent-manager' );
define( 'WBWAG_FILE', __FILE__ );
define( 'WBWAG_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWAG_URL', plugin_dir_url( __FILE__ ) );

require_once WBWAG_DIR . 'inc/class-wbw-license-client.php';
require_once WBWAG_DIR . 'includes/class-wbwag-core.php';
require_once WBWAG_DIR . 'includes/class-wbwag-front.php';
require_once WBWAG_DIR . 'includes/class-wbwag-admin.php';
require_once WBWAG_DIR . 'includes/class-wbwag-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWAG_SLUG,
		'name' => 'WBW Agent and Agency Manager',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise the plugin is disabled.
 */
function wbwag_licensed() {
	return WBW_License_Client::is_active( WBWAG_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

if ( wbwag_licensed() ) {
	WBWAG_Core::init();
	WBWAG_Front::init();
	WBWAG_Admin::init();
	WBWAG_Settings::init();
} else {
	WBW_License_Client::lock_down(
		WBWAG_SLUG,
		array(
			'shortcodes' => array( 'wbw_agents', 'wbw_agencies', 'wbw_agent_card' ),
			'reason'     => WBW_License_Client::is_active( WBWAG_SLUG ) ? 'WBW Agent and Agency Manager is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

register_activation_hook(
	__FILE__,
	static function () {
		WBWAG_Core::register();
		flush_rewrite_rules();
	}
);

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-agent-manager', false, dirname( plugin_basename( WBWAG_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Agent and Agency Manager needs the free WBW Property Manager plugin – agents are assigned to the properties you add there.', 'wbw-agent-manager' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-agent-manager' ) . '</a></p></div>';
	}
);
