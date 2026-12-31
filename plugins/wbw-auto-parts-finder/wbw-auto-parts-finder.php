<?php
/**
 * Plugin Name:       WBW Auto Parts Finder – Searchable Parts Catalogue
 * Plugin URI:        https://webbuilderwordpress.com/wbw-auto-parts-finder-plugin/
 * Description:       A parts catalogue that customers search by name, OEM number or vehicle, with brand and category filters, a page for every part and an inquiry form. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-auto-parts-finder
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWAP
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWAP_VERSION', '1.0.0' );
define( 'WBWAP_SLUG', 'wbw-auto-parts-finder' );
define( 'WBWAP_FILE', __FILE__ );
define( 'WBWAP_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWAP_URL', plugin_dir_url( __FILE__ ) );

require_once WBWAP_DIR . 'inc/class-wbw-license-client.php';
require_once WBWAP_DIR . 'includes/class-wbwap-plugin.php';
require_once WBWAP_DIR . 'includes/class-wbwap-kit.php';
require_once WBWAP_DIR . 'includes/class-wbwap-records.php';
require_once WBWAP_DIR . 'includes/class-wbwap-forms.php';
require_once WBWAP_DIR . 'includes/class-wbwap-browse.php';
require_once WBWAP_DIR . 'includes/class-wbwap-single.php';
require_once WBWAP_DIR . 'includes/class-wbwap-fitment.php';
require_once WBWAP_DIR . 'includes/class-wbwap-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWAP_SLUG,
		'name' => 'WBW Auto Parts Finder',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwap_licensed() {
	return WBW_License_Client::is_active( WBWAP_SLUG );
}

if ( wbwap_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWAP_Kit::init();
			WBWAP_Records::init();
			WBWAP_Forms::init();
			WBWAP_Single::init();
			WBWAP_Fitment::init();
			if ( is_admin() ) {
				WBWAP_Settings::init();
			}
			if ( method_exists( 'WBWAP_Plugin', 'init' ) ) {
				WBWAP_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWAP_SLUG, array( 'shortcodes' => array( 'wbw_auto_parts_finder' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_auto_parts_finder' ) as $wbwap_tag ) {
			add_shortcode( $wbwap_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwap_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwap_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwap_rules' );
		wp_clear_scheduled_hook( 'wbwap_cron' );
		flush_rewrite_rules();
	}
);
