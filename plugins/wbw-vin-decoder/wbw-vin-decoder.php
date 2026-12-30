<?php
/**
 * Plugin Name:       WBW VIN Decoder Integration – Decode a VIN on Your Website
 * Plugin URI:        https://webbuilderwordpress.com/wbw-vin-decoder-plugin/
 * Description:       Visitors enter a 17-character VIN and see make, model, model year and technical details from the decoding service that you choose. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-vin-decoder
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWVN
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWVN_VERSION', '1.0.0' );
define( 'WBWVN_SLUG', 'wbw-vin-decoder' );
define( 'WBWVN_FILE', __FILE__ );
define( 'WBWVN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWVN_URL', plugin_dir_url( __FILE__ ) );

require_once WBWVN_DIR . 'inc/class-wbw-license-client.php';
require_once WBWVN_DIR . 'includes/class-wbwvn-plugin.php';
require_once WBWVN_DIR . 'includes/class-wbwvn-kit.php';
require_once WBWVN_DIR . 'includes/class-wbwvn-forms.php';
require_once WBWVN_DIR . 'includes/class-wbwvn-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWVN_SLUG,
		'name' => 'WBW VIN Decoder Integration',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwvn_licensed() {
	return WBW_License_Client::is_active( WBWVN_SLUG );
}

if ( wbwvn_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWVN_Kit::init();
			WBWVN_Forms::init();
			if ( is_admin() ) {
				WBWVN_Settings::init();
			}
			if ( method_exists( 'WBWVN_Plugin', 'init' ) ) {
				WBWVN_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWVN_SLUG, array( 'shortcodes' => array( 'wbw_vin_decoder' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_vin_decoder' ) as $wbwvn_tag ) {
			add_shortcode( $wbwvn_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwvn_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwvn_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwvn_rules' );
		wp_clear_scheduled_hook( 'wbwvn_cron' );
		flush_rewrite_rules();
	}
);
