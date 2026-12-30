<?php
/**
 * Plugin Name:       WBW Vehicle Inspection Checklist – Reports for Garages
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vehicle-inspection-checklist-plugin/
 * Description:       An interactive checklist for vehicle inspections: pass, fail or not applicable, notes, photos, a summary and a report to print or save as PDF. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vehicle-inspection-checklist
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWIP
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWIP_VERSION', '1.0.0' );
define( 'WBWIP_SLUG', 'wbw-vehicle-inspection-checklist' );
define( 'WBWIP_FILE', __FILE__ );
define( 'WBWIP_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWIP_URL', plugin_dir_url( __FILE__ ) );

require_once WBWIP_DIR . 'inc/class-wbw-license-client.php';
require_once WBWIP_DIR . 'includes/class-wbwip-plugin.php';
require_once WBWIP_DIR . 'includes/class-wbwip-kit.php';
require_once WBWIP_DIR . 'includes/class-wbwip-records.php';
require_once WBWIP_DIR . 'includes/class-wbwip-forms.php';
require_once WBWIP_DIR . 'includes/class-wbwip-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWIP_SLUG,
		'name' => 'WBW Vehicle Inspection Checklist',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwip_licensed() {
	return WBW_License_Client::is_active( WBWIP_SLUG );
}

if ( wbwip_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWIP_Kit::init();
			WBWIP_Records::init();
			WBWIP_Forms::init();
			if ( is_admin() ) {
				WBWIP_Settings::init();
			}
			if ( method_exists( 'WBWIP_Plugin', 'init' ) ) {
				WBWIP_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWIP_SLUG, array( 'shortcodes' => array( 'wbw_vehicle_inspection' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_vehicle_inspection' ) as $wbwip_tag ) {
			add_shortcode( $wbwip_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwip_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwip_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwip_rules' );
		wp_clear_scheduled_hook( 'wbwip_cron' );
		flush_rewrite_rules();
	}
);
