<?php
/**
 * Plugin Name:       WBW Restaurant Daily Specials – Dish of the Day and Lunch Plan
 * Plugin URI:        https://webbuilderwordpress.com/wbw-restaurant-daily-specials-plugin/
 * Description:       Show your dish of the day, soup of the day and lunch specials: on a date or on the same weekdays every week, with a weekly lunch plan to print, a bar on every page and sold out for today. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-restaurant-daily-specials
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWDS
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWDS_VERSION', '1.0.0' );
define( 'WBWDS_SLUG', 'wbw-restaurant-daily-specials' );
define( 'WBWDS_FILE', __FILE__ );
define( 'WBWDS_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWDS_URL', plugin_dir_url( __FILE__ ) );

require_once WBWDS_DIR . 'inc/class-wbw-license-client.php';
require_once WBWDS_DIR . 'includes/class-wbwds-plugin.php';
require_once WBWDS_DIR . 'includes/class-wbwds-kit.php';
require_once WBWDS_DIR . 'includes/class-wbwds-records.php';
require_once WBWDS_DIR . 'includes/class-wbwds-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWDS_SLUG,
		'name' => 'WBW Restaurant Daily Specials',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwds_licensed() {
	return WBW_License_Client::is_active( WBWDS_SLUG );
}

if ( wbwds_licensed() ) {
	// On init, so that translations are ready.
	add_action(
		'init',
		static function () {
			WBWDS_Kit::init();
			WBWDS_Records::init();
			if ( is_admin() ) {
				WBWDS_Settings::init();
			}
			if ( method_exists( 'WBWDS_Plugin', 'init' ) ) {
				WBWDS_Plugin::init();
			}
		},
		0
	);
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWDS_SLUG, array( 'shortcodes' => array( 'wbw_daily_specials', 'wbw_lunch_plan', 'wbw_todays_special' ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( 'wbw_daily_specials', 'wbw_lunch_plan', 'wbw_todays_special' ) as $wbwds_tag ) {
			add_shortcode( $wbwds_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwds_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwds_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwds_rules' );
		wp_clear_scheduled_hook( 'wbwds_cron' );
		flush_rewrite_rules();
	}
);
