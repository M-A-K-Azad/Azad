<?php
/**
 * Plugin Name:       WBW Real Estate Contact Buttons
 * Plugin URI:        https://webbuilderwordpress.com/wbw-contact-buttons-plugin/
 * Description:       Floating WhatsApp, Call, Email, SMS, Messenger and Telegram buttons with a "Call me back" form, a sticky contact bar on phones, office hours and click counts. On property pages it uses the property's agent and a ready-made WhatsApp message with the property ID. Works on any site; uses WBW Property Manager when it is there. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-contact-buttons
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWContactButtons
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWCB_VERSION', '1.0.0' );
define( 'WBWCB_SLUG', 'wbw-contact-buttons' );
define( 'WBWCB_FILE', __FILE__ );
define( 'WBWCB_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWCB_URL', plugin_dir_url( __FILE__ ) );

require_once WBWCB_DIR . 'inc/class-wbw-license-client.php';
require_once WBWCB_DIR . 'includes/class-wbwcb-core.php';
require_once WBWCB_DIR . 'includes/class-wbwcb-front.php';
require_once WBWCB_DIR . 'includes/class-wbwcb-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWCB_SLUG,
		'name' => 'WBW Real Estate Contact Buttons',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid. The buttons work on any
 * website, so they do not need a WBW Property Manager key.
 */
function wbwcb_licensed() {
	return WBW_License_Client::is_active( WBWCB_SLUG );
}

register_activation_hook( WBWCB_FILE, array( 'WBWCB_Core', 'install' ) );

if ( wbwcb_licensed() ) {
	WBWCB_Core::init();
	WBWCB_Front::init();
	WBWCB_Admin::init();
} else {
	WBW_License_Client::lock_down(
		WBWCB_SLUG,
		array(
			'shortcodes' => array( 'wbw_contact_buttons' ),
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-contact-buttons', false, dirname( plugin_basename( WBWCB_FILE ) ) . '/languages' );
	}
);
