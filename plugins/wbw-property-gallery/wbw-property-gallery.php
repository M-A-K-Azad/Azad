<?php
/**
 * Plugin Name:       WBW Property Gallery
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-gallery-plugin/
 * Description:       Beautiful property photo and video galleries: grid, masonry, thumbnails, full-width slider, carousel and before-and-after layouts, a lightbox with zoom, fullscreen, keyboard and swipe, captions, lazy loading and WebP / AVIF images. Replaces the photo area of WBW Property Details Pro. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-gallery
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPropertyGallery
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWPG_VERSION', '1.0.0' );
define( 'WBWPG_SLUG', 'wbw-property-gallery' );
define( 'WBWPG_FILE', __FILE__ );
define( 'WBWPG_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWPG_URL', plugin_dir_url( __FILE__ ) );

require_once WBWPG_DIR . 'inc/class-wbw-license-client.php';
require_once WBWPG_DIR . 'includes/class-wbwpg-core.php';
require_once WBWPG_DIR . 'includes/class-wbwpg-render.php';
require_once WBWPG_DIR . 'includes/class-wbwpg-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWPG_SLUG,
		'name' => 'WBW Property Gallery',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid. Galleries of chosen images
 * work on any site; property galleries also need WBW Property Manager.
 */
function wbwpg_licensed() {
	return WBW_License_Client::is_active( WBWPG_SLUG );
}

if ( wbwpg_licensed() ) {
	WBWPG_Core::init();
	WBWPG_Render::init();
	WBWPG_Admin::init();
} else {
	WBW_License_Client::lock_down( WBWPG_SLUG, array( 'shortcodes' => array( 'wbw_property_gallery' ) ) );
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-gallery', false, dirname( plugin_basename( WBWPG_FILE ) ) . '/languages' );
	}
);
