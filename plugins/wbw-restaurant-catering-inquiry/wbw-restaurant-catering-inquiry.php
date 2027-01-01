<?php
/**
 * Plugin Name:       WBW Restaurant Catering Inquiry – Catering Requests and Quotes
 * Plugin URI:        https://webbuilderwordpress.com/wbw-restaurant-catering-inquiry-plugin/
 * Description:       Guests ask for catering: event, date, guests, service, budget, dietary needs and menu wishes, with an estimate from your packages. Your team sends quotes and keeps track of every event. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-restaurant-catering-inquiry
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWCI
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWCI_VERSION', '1.0.0' );
define( 'WBWCI_SLUG', 'wbw-restaurant-catering-inquiry' );
define( 'WBWCI_FILE', __FILE__ );
define( 'WBWCI_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWCI_URL', plugin_dir_url( __FILE__ ) );

require_once WBWCI_DIR . 'inc/class-wbw-license-client.php';
require_once WBWCI_DIR . 'includes/class-wbwci-plugin.php';
require_once WBWCI_DIR . 'includes/class-wbwci-kit.php';
require_once WBWCI_DIR . 'includes/class-wbwci-records.php';
require_once WBWCI_DIR . 'includes/class-wbwci-forms.php';
require_once WBWCI_DIR . 'includes/class-wbwci-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWCI_SLUG,
		'name' => 'WBW Restaurant Catering Inquiry',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwci_licensed() {
	return WBW_License_Client::is_active( WBWCI_SLUG );
}

if ( wbwci_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWCI_Kit::init();
			WBWCI_Records::init();
			WBWCI_Forms::init();
			if ( is_admin() ) {
				WBWCI_Settings::init();
			}
			if ( method_exists( 'WBWCI_Plugin', 'init' ) ) {
				WBWCI_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWCI_SLUG, array( 'shortcodes' => array( 'wbw_catering_inquiry', 'wbw_catering_packages' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_catering_inquiry', 'wbw_catering_packages' ) as $wbwci_tag ) {
			add_shortcode( $wbwci_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwci_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwci_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwci_rules' );
		wp_clear_scheduled_hook( 'wbwci_cron' );
		flush_rewrite_rules();
	}
);
