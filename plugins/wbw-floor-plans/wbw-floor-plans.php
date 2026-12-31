<?php
/**
 * Plugin Name:       WBW Property Floor Plans
 * Plugin URI:        https://webbuilderwordpress.com/wbw-floor-plans-plugin/
 * Description:       Floor plans for every floor of a property: image or PDF plans, room sizes, tabs, accordion or thumbnail layouts, a zoom viewer, downloads and "View in 360°" links to WBW Virtual Property Tour. Replaces the floor plans section of WBW Property Details Pro. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-floor-plans
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWFloorPlans
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWFP_VERSION', '1.0.0' );
define( 'WBWFP_SLUG', 'wbw-floor-plans' );
define( 'WBWFP_FILE', __FILE__ );
define( 'WBWFP_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWFP_URL', plugin_dir_url( __FILE__ ) );

require_once WBWFP_DIR . 'inc/class-wbw-license-client.php';
require_once WBWFP_DIR . 'includes/class-wbwfp-core.php';
require_once WBWFP_DIR . 'includes/class-wbwfp-render.php';
require_once WBWFP_DIR . 'includes/class-wbwfp-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWFP_SLUG,
		'name' => 'WBW Property Floor Plans',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwfp_licensed() {
	return WBW_License_Client::is_active( WBWFP_SLUG );
}

if ( wbwfp_licensed() ) {
	WBWFP_Render::init();
	WBWFP_Admin::init();
} else {
	WBW_License_Client::lock_down( WBWFP_SLUG, array( 'shortcodes' => array( 'wbw_property_floor_plans' ) ) );
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-floor-plans', false, dirname( plugin_basename( WBWFP_FILE ) ) . '/languages' );
	}
);
