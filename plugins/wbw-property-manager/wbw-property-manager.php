<?php
/**
 * Plugin Name:       WBW Property Manager – Real Estate Listings for WordPress
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-manager-plugin/
 * Description:       Add and manage property listings: property types, Sale / Rent / Lease, statuses, locations, amenities, price, bedrooms, size, gallery, floor plans, video, agent contact, automatic Property IDs, CSV import / export and listing expiry. The foundation of the WBW Real Estate suite. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.1.1
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-manager
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPropertyManager
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWPM_VERSION', '1.1.1' );
define( 'WBWPM_SLUG', 'wbw-property-manager' );
define( 'WBWPM_FILE', __FILE__ );
define( 'WBWPM_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWPM_URL', plugin_dir_url( __FILE__ ) );

require_once WBWPM_DIR . 'inc/class-wbw-license-client.php';
require_once WBWPM_DIR . 'includes/class-wbwpm-data.php';
require_once WBWPM_DIR . 'includes/class-wbwpm-admin.php';
require_once WBWPM_DIR . 'includes/class-wbwpm-settings.php';
require_once WBWPM_DIR . 'includes/class-wbwpm-frontend.php';

WBW_License_Client::register(
	array(
		'slug' => WBWPM_SLUG,
		'name' => 'WBW Property Manager',
		'type' => 'plugin',
	)
);

/**
 * True while the WBW license key is valid. When it is not, the plugin is
 * disabled: properties are hidden (never deleted) until a new key is added.
 */
function wbwpm_licensed() {
	return WBW_License_Client::is_active( WBWPM_SLUG );
}

if ( wbwpm_licensed() ) {
	define( 'WBWPM_RUNNING', true );
	WBWPM_Data::init();
	WBWPM_Admin::init();
	WBWPM_Settings::init();
	WBWPM_Frontend::init();
} else {
	WBW_License_Client::lock_down( WBWPM_SLUG, array( 'shortcodes' => array( 'wbw_property_list' ) ) );
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-manager', false, dirname( plugin_basename( WBWPM_FILE ) ) . '/languages' );
		do_action( 'wbw_pm_loaded' );
	}
);

/** Flush permalinks after the property URL changes. */
add_action(
	'init',
	static function () {
		if ( get_option( 'wbwpm_flush' ) ) {
			delete_option( 'wbwpm_flush' );
			flush_rewrite_rules();
		}
	},
	99
);

register_activation_hook(
	__FILE__,
	static function () {
		WBWPM_Data::register();
		WBWPM_Data::seed_terms();
		if ( false === get_option( WBWPM_Data::OPTION, false ) ) {
			add_option( WBWPM_Data::OPTION, WBWPM_Data::defaults() );
		}
		update_option( 'wbwpm_flush', 1 );
		set_transient( 'wbwpm_welcome', 1, MINUTE_IN_SECONDS * 5 );
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( WBWPM_Data::CRON );
		flush_rewrite_rules();
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( ! get_transient( 'wbwpm_welcome' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		delete_transient( 'wbwpm_welcome' );
		if ( ! wbwpm_licensed() ) {
			echo '<div class="notice notice-info is-dismissible"><p><strong>' . esc_html__( 'WBW Property Manager is installed.', 'wbw-property-manager' ) . '</strong> ' . esc_html__( 'Add your license key from webbuilderwordpress.com to switch it on.', 'wbw-property-manager' ) . ' <a href="' . esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ) . '">' . esc_html__( 'Add key →', 'wbw-property-manager' ) . '</a></p></div>';
			return;
		}
		echo '<div class="notice notice-success is-dismissible"><p><strong>' . esc_html__( 'WBW Property Manager is active.', 'wbw-property-manager' ) . '</strong> ' . esc_html__( 'Add your first property under Properties → Add Property, and see the How to Use tab for a quick start.', 'wbw-property-manager' ) . ' <a href="' . esc_url( WBWPM_Settings::url( 'how-to' ) ) . '">' . esc_html__( 'How to Use →', 'wbw-property-manager' ) . '</a></p></div>';
	}
);
