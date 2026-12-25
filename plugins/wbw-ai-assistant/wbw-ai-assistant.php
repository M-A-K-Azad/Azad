<?php
/**
 * Plugin Name:       WBW AI Property Assistant – Chatbot for Property Search, Questions and Leads
 * Plugin URI:        https://webbuilderwordpress.com/wbw-ai-property-assistant-plugin/
 * Description:       A floating AI chat assistant for your real estate website. Visitors ask in their own words ("3 bed flat for rent in Gulshan under 60,000") and get matching listings from your site, answers about a property, budget and area suggestions, and a quick way to send an enquiry or talk to a person. Works with Claude (Anthropic), OpenAI-compatible APIs or Google Gemini – or with no AI at all in Smart Search mode. API keys stay on your server. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-ai-assistant
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWAIAssistant
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWAI_VERSION', '1.0.0' );
define( 'WBWAI_SLUG', 'wbw-ai-assistant' );
define( 'WBWAI_FILE', __FILE__ );
define( 'WBWAI_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWAI_URL', plugin_dir_url( __FILE__ ) );

require_once WBWAI_DIR . 'inc/class-wbw-license-client.php';
require_once WBWAI_DIR . 'includes/class-wbwai-core.php';
require_once WBWAI_DIR . 'includes/class-wbwai-tools.php';
require_once WBWAI_DIR . 'includes/class-wbwai-providers.php';
require_once WBWAI_DIR . 'includes/class-wbwai-front.php';
require_once WBWAI_DIR . 'includes/class-wbwai-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWAI_SLUG,
		'name' => 'WBW AI Property Assistant',
		'type' => 'plugin',
	)
);

/** True while this plugin's key AND WBW Property Manager's key are valid. */
function wbwai_licensed() {
	return WBW_License_Client::is_active( WBWAI_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

register_activation_hook( WBWAI_FILE, array( 'WBWAI_Core', 'install' ) );
register_deactivation_hook( WBWAI_FILE, array( 'WBWAI_Core', 'unschedule' ) );

if ( wbwai_licensed() ) {
	WBWAI_Core::init();
	WBWAI_Front::init();
	WBWAI_Admin::init();
} else {
	WBWAI_Core::unschedule();
	WBW_License_Client::lock_down(
		WBWAI_SLUG,
		array(
			'shortcodes' => array( 'wbw_ai_assistant' ),
			'reason'     => WBW_License_Client::is_active( WBWAI_SLUG ) ? 'WBW AI Property Assistant is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-ai-assistant', false, dirname( plugin_basename( WBWAI_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( ! defined( 'WBWPM_VERSION' ) && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW AI Property Assistant needs WBW Property Manager to be installed and active – it searches the properties that plugin manages.', 'wbw-ai-assistant' ) . '</p></div>';
		}
	}
);
