<?php
/**
 * Plugin Name:       WBW Property Verification – Verify Owners, Agents, Agencies and Listings
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-verification-plugin/
 * Description:       A secure review workflow for verifying property owners, agents, agencies, property documents and listing details. Applicants send documents through a private form; your team reviews them, approves, rejects or asks for more, and chooses exactly which checks were done. Verified badges on profiles and listings show what was checked and when – never a claim that a legal title is genuine. Private document storage, file validation, secure deletion, history, expiry and re-verification. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-verification
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWVerification
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWPV_VERSION', '1.0.0' );
define( 'WBWPV_SLUG', 'wbw-property-verification' );
define( 'WBWPV_FILE', __FILE__ );
define( 'WBWPV_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWPV_URL', plugin_dir_url( __FILE__ ) );

require_once WBWPV_DIR . 'inc/class-wbw-license-client.php';
require_once WBWPV_DIR . 'includes/class-wbwpv-core.php';
require_once WBWPV_DIR . 'includes/class-wbwpv-files.php';
require_once WBWPV_DIR . 'includes/class-wbwpv-front.php';
require_once WBWPV_DIR . 'includes/class-wbwpv-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWPV_SLUG,
		'name' => 'WBW Property Verification',
		'type' => 'plugin',
	)
);

/** True while this plugin's key AND WBW Property Manager's key are valid. */
function wbwpv_licensed() {
	return WBW_License_Client::is_active( WBWPV_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

/**
 * What was verified for a property, agent, agency or user – for your own templates.
 *
 * @param string $kind property|agent|agency|user.
 * @param int    $id   ID.
 * @return array|null { checks: string[], date: int, expires: int }
 */
function wbw_verification_for( $kind, $id ) {
	return class_exists( 'WBWPV_Core' ) ? WBWPV_Core::verified( $kind, $id ) : null;
}

register_activation_hook( WBWPV_FILE, array( 'WBWPV_Core', 'activate' ) );
register_deactivation_hook( WBWPV_FILE, array( 'WBWPV_Core', 'deactivate' ) );

if ( wbwpv_licensed() ) {
	WBWPV_Core::init();
	WBWPV_Files::init();
	WBWPV_Front::init();
	WBWPV_Admin::init();
} else {
	WBWPV_Core::deactivate();
	WBW_License_Client::lock_down(
		WBWPV_SLUG,
		array(
			'shortcodes' => array( 'wbw_verification', 'wbw_verified_badge', 'wbw_verification_details' ),
			'reason'     => WBW_License_Client::is_active( WBWPV_SLUG ) ? 'WBW Property Verification is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-verification', false, dirname( plugin_basename( WBWPV_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Property Verification needs WBW Property Manager. Please install and activate it.', 'wbw-property-verification' ) . '</p></div>';
	}
);
