<?php
/**
 * Plugin Name:       WBW Virtual Property Tour
 * Plugin URI:        https://webbuilderwordpress.com/wbw-virtual-tour-plugin/
 * Description:       360° virtual tours for property pages: upload panorama photos, link rooms with clickable doors and info points, auto-rotate, fullscreen and phone motion. Also embeds Matterport, Kuula and 360° YouTube tours. Replaces the tour section of WBW Property Details Pro. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-virtual-tour
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWVirtualTour
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWVT_VERSION', '1.0.0' );
define( 'WBWVT_SLUG', 'wbw-virtual-tour' );
define( 'WBWVT_FILE', __FILE__ );
define( 'WBWVT_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWVT_URL', plugin_dir_url( __FILE__ ) );

require_once WBWVT_DIR . 'inc/class-wbw-license-client.php';
require_once WBWVT_DIR . 'includes/class-wbwvt-core.php';
require_once WBWVT_DIR . 'includes/class-wbwvt-render.php';
require_once WBWVT_DIR . 'includes/class-wbwvt-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWVT_SLUG,
		'name' => 'WBW Virtual Property Tour',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwvt_licensed() {
	return WBW_License_Client::is_active( WBWVT_SLUG );
}

if ( wbwvt_licensed() ) {
	WBWVT_Render::init();
	WBWVT_Admin::init();
} else {
	WBW_License_Client::lock_down( WBWVT_SLUG, array( 'shortcodes' => array( 'wbw_virtual_tour' ) ) );
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-virtual-tour', false, dirname( plugin_basename( WBWVT_FILE ) ) . '/languages' );
	}
);
