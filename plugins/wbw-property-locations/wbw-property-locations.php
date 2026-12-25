<?php
/**
 * Plugin Name:       WBW Property Locations – Location Pages, Directories and Area Guides
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-locations-plugin/
 * Description:       Turn your property locations into a full location guide: country, division or state, district or city, area and neighbourhood, each with a photo, description, map position and property count. Beautiful location cards, a searchable location directory, popular locations and a landing page for every location with its properties, sub-areas, numbers and map. Your own words for every level, bulk import, and SEO titles. Works with WBW Property Manager, Search and Filter, Listings and Map. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-locations
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWLocations
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWLOC_VERSION', '1.0.0' );
define( 'WBWLOC_SLUG', 'wbw-property-locations' );
define( 'WBWLOC_FILE', __FILE__ );
define( 'WBWLOC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWLOC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWLOC_DIR . 'inc/class-wbw-license-client.php';
require_once WBWLOC_DIR . 'includes/class-wbwloc-core.php';
require_once WBWLOC_DIR . 'includes/class-wbwloc-front.php';
require_once WBWLOC_DIR . 'includes/class-wbwloc-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWLOC_SLUG,
		'name' => 'WBW Property Locations',
		'type' => 'plugin',
	)
);

/** True while this plugin's key AND WBW Property Manager's key are valid. */
function wbwloc_licensed() {
	return WBW_License_Client::is_active( WBWLOC_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

/**
 * Everything about one location – for your own templates.
 *
 * @param int|string|WP_Term $term Term, ID or slug.
 * @return array|null { id, name, slug, url, level, level_label, parent, path, description, image, image_url, lat, lng, count, popular }
 */
function wbw_location( $term ) {
	return class_exists( 'WBWLOC_Core' ) ? WBWLOC_Core::get( $term ) : null;
}

/**
 * Number of published properties in a location and all its sub-areas.
 *
 * @param int $term_id Location term ID.
 * @return int
 */
function wbw_location_count( $term_id ) {
	return class_exists( 'WBWLOC_Core' ) ? WBWLOC_Core::count( $term_id ) : 0;
}

register_activation_hook( WBWLOC_FILE, array( 'WBWLOC_Core', 'activate' ) );
register_deactivation_hook( WBWLOC_FILE, array( 'WBWLOC_Core', 'deactivate' ) );

if ( wbwloc_licensed() ) {
	WBWLOC_Core::init();
	WBWLOC_Front::init();
	WBWLOC_Admin::init();
} else {
	WBW_License_Client::lock_down(
		WBWLOC_SLUG,
		array(
			'shortcodes' => array( 'wbw_property_locations', 'wbw_location_properties', 'wbw_popular_locations', 'wbw_location_search', 'wbw_location_page' ),
			'reason'     => WBW_License_Client::is_active( WBWLOC_SLUG ) ? 'WBW Property Locations is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-locations', false, dirname( plugin_basename( WBWLOC_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Property Locations needs WBW Property Manager. Please install and activate it.', 'wbw-property-locations' ) . '</p></div>';
	}
);
