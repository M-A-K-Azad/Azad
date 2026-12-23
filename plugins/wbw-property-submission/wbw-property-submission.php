<?php
/**
 * Plugin Name:       WBW Property Submission – Front-end Listings
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-submission-plugin/
 * Description:       Let owners and agents add properties from the front end: a step-by-step form with photo upload, a My Properties dashboard to edit, mark as sold or delete, and approve / reject with a reason in the admin. Emails at every step. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-submission
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPropertySubmission
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWSUB_VERSION', '1.0.0' );
define( 'WBWSUB_SLUG', 'wbw-property-submission' );
define( 'WBWSUB_FILE', __FILE__ );
define( 'WBWSUB_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWSUB_URL', plugin_dir_url( __FILE__ ) );

require_once WBWSUB_DIR . 'inc/class-wbw-license-client.php';
require_once WBWSUB_DIR . 'includes/class-wbwsub-core.php';
require_once WBWSUB_DIR . 'includes/class-wbwsub-front.php';
require_once WBWSUB_DIR . 'includes/class-wbwsub-admin.php';
require_once WBWSUB_DIR . 'includes/class-wbwsub-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWSUB_SLUG,
		'name' => 'WBW Property Submission',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise the plugin is disabled.
 */
function wbwsub_licensed() {
	return WBW_License_Client::is_active( WBWSUB_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

if ( wbwsub_licensed() ) {
	WBWSUB_Core::init();
	WBWSUB_Front::init();
	WBWSUB_Admin::init();
	WBWSUB_Settings::init();
} else {
	WBW_License_Client::lock_down(
		WBWSUB_SLUG,
		array(
			'shortcodes' => array( 'wbw_submit_property', 'wbw_my_properties' ),
			'reason'     => WBW_License_Client::is_active( WBWSUB_SLUG ) ? 'WBW Property Submission is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-submission', false, dirname( plugin_basename( WBWSUB_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Property Submission needs the free WBW Property Manager plugin.', 'wbw-property-submission' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-submission' ) . '</a></p></div>';
	}
);
