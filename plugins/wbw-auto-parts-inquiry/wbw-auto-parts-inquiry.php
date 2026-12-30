<?php
/**
 * Plugin Name:       WBW Auto Parts Inquiry and Quotation Form
 * Plugin URI:        https://webbuilderwordpress.com/wbw-auto-parts-inquiry-plugin/
 * Description:       Customers ask for car parts with their vehicle, VIN, part number, quantity and pictures. You answer with a quotation from the dashboard. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-auto-parts-inquiry
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPI
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWPI_VERSION', '1.0.0' );
define( 'WBWPI_SLUG', 'wbw-auto-parts-inquiry' );
define( 'WBWPI_FILE', __FILE__ );
define( 'WBWPI_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWPI_URL', plugin_dir_url( __FILE__ ) );

require_once WBWPI_DIR . 'inc/class-wbw-license-client.php';
require_once WBWPI_DIR . 'includes/class-wbwpi-plugin.php';
require_once WBWPI_DIR . 'includes/class-wbwpi-kit.php';
require_once WBWPI_DIR . 'includes/class-wbwpi-records.php';
require_once WBWPI_DIR . 'includes/class-wbwpi-forms.php';
require_once WBWPI_DIR . 'includes/class-wbwpi-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWPI_SLUG,
		'name' => 'WBW Auto Parts Inquiry and Quotation Form',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwpi_licensed() {
	return WBW_License_Client::is_active( WBWPI_SLUG );
}

if ( wbwpi_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWPI_Kit::init();
			WBWPI_Records::init();
			WBWPI_Forms::init();
			if ( is_admin() ) {
				WBWPI_Settings::init();
			}
			if ( method_exists( 'WBWPI_Plugin', 'init' ) ) {
				WBWPI_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWPI_SLUG, array( 'shortcodes' => array( 'wbw_auto_parts_inquiry' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_auto_parts_inquiry' ) as $wbwpi_tag ) {
			add_shortcode( $wbwpi_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwpi_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwpi_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwpi_rules' );
		wp_clear_scheduled_hook( 'wbwpi_cron' );
		flush_rewrite_rules();
	}
);
