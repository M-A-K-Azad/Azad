<?php
/**
 * Plugin Name:       WBW Real Estate SEO – Meta, Schema, Breadcrumbs and Sitemaps for Properties
 * Plugin URI:        https://webbuilderwordpress.com/wbw-real-estate-seo-plugin/
 * Description:       Search engine optimisation made for property websites: SEO title and meta description templates, custom titles per property, agent and location, canonical URLs, Open Graph and X (Twitter) cards with share images, RealEstateListing, RealEstateAgent, Organization and BreadcrumbList structured data, breadcrumbs, sitemap control, noindex for sold, rented or expired listings, property URLs with location, type or purpose, and duplicate title warnings. Works on its own or together with Yoast SEO, Rank Math, All in One SEO, SEOPress and The SEO Framework without duplicate tags or schema. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-real-estate-seo
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWSEO
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWSEO_VERSION', '1.0.0' );
define( 'WBWSEO_SLUG', 'wbw-real-estate-seo' );
define( 'WBWSEO_FILE', __FILE__ );
define( 'WBWSEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWSEO_URL', plugin_dir_url( __FILE__ ) );

require_once WBWSEO_DIR . 'inc/class-wbw-license-client.php';
require_once WBWSEO_DIR . 'includes/class-wbwseo-core.php';
require_once WBWSEO_DIR . 'includes/class-wbwseo-schema.php';
require_once WBWSEO_DIR . 'includes/class-wbwseo-urls.php';
require_once WBWSEO_DIR . 'includes/class-wbwseo-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWSEO_SLUG,
		'name' => 'WBW Real Estate SEO',
		'type' => 'plugin',
	)
);

/** True while this plugin's key AND WBW Property Manager's key are valid. */
function wbwseo_licensed() {
	return WBW_License_Client::is_active( WBWSEO_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

register_activation_hook(
	WBWSEO_FILE,
	static function () {
		update_option( 'wbwseo_flush', 1, false );
	}
);
register_deactivation_hook( WBWSEO_FILE, 'flush_rewrite_rules' );

if ( wbwseo_licensed() ) {
	WBWSEO_Core::init();
	WBWSEO_Schema::init();
	WBWSEO_Urls::init();
	WBWSEO_Admin::init();
} else {
	WBW_License_Client::lock_down(
		WBWSEO_SLUG,
		array(
			'shortcodes' => array( 'wbw_breadcrumbs' ),
			'reason'     => WBW_License_Client::is_active( WBWSEO_SLUG ) ? 'WBW Real Estate SEO is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-real-estate-seo', false, dirname( plugin_basename( WBWSEO_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Real Estate SEO needs WBW Property Manager. Please install and activate it.', 'wbw-real-estate-seo' ) . '</p></div>';
	}
);
