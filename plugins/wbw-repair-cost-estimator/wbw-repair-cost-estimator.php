<?php
/**
 * Plugin Name:       WBW Car Repair Cost Estimator – Price Ranges for Garages
 * Plugin URI:        https://webbuilderwordpress.com/wbw-repair-cost-estimator-plugin/
 * Description:       Visitors choose their vehicle type and repairs and see a preliminary price range with labour, parts and time. They can ask your garage for an official quotation. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-repair-cost-estimator
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWRC
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWRC_VERSION', '1.0.0' );
define( 'WBWRC_SLUG', 'wbw-repair-cost-estimator' );
define( 'WBWRC_FILE', __FILE__ );
define( 'WBWRC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWRC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWRC_DIR . 'inc/class-wbw-license-client.php';
require_once WBWRC_DIR . 'includes/class-wbwrc-plugin.php';
require_once WBWRC_DIR . 'includes/class-wbwrc-kit.php';
require_once WBWRC_DIR . 'includes/class-wbwrc-records.php';
require_once WBWRC_DIR . 'includes/class-wbwrc-forms.php';
require_once WBWRC_DIR . 'includes/class-wbwrc-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWRC_SLUG,
		'name' => 'WBW Car Repair Cost Estimator',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwrc_licensed() {
	return WBW_License_Client::is_active( WBWRC_SLUG );
}

if ( wbwrc_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWRC_Kit::init();
			WBWRC_Records::init();
			WBWRC_Forms::init();
			if ( is_admin() ) {
				WBWRC_Settings::init();
			}
			if ( method_exists( 'WBWRC_Plugin', 'init' ) ) {
				WBWRC_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWRC_SLUG, array( 'shortcodes' => array( 'wbw_repair_cost_estimator' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_repair_cost_estimator' ) as $wbwrc_tag ) {
			add_shortcode( $wbwrc_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwrc_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwrc_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwrc_rules' );
		wp_clear_scheduled_hook( 'wbwrc_cron' );
		flush_rewrite_rules();
	}
);
