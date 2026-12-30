<?php
/**
 * Plugin Name:       WBW Post Grid and Blog Widgets for Elementor
 * Plugin URI:        https://webbuilderwordpress.com/wbw-post-grid-plugin/
 * Description:       26 blog widgets for Elementor's free version: post grids, lists, cards, masonry, magazine layouts, carousels and sliders, a query builder for all post types, filters and pages without reloading, your own post cards and post pages. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-post-grid
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWBW_VERSION', '1.0.0' );
define( 'WBWBW_SLUG', 'wbw-post-grid' );
define( 'WBWBW_FILE', __FILE__ );
define( 'WBWBW_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWBW_URL', plugin_dir_url( __FILE__ ) );

require_once WBWBW_DIR . 'inc/class-wbw-license-client.php';

WBW_License_Client::register(
	array(
		'slug' => WBWBW_SLUG,
		'name' => 'WBW Post Grid',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the widgets show nothing. */
function wbwbw_licensed() {
	return WBW_License_Client::is_active( WBWBW_SLUG );
}

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		if ( ! wbwbw_licensed() ) {
			WBW_License_Client::lock_down( WBWBW_SLUG, array() );
			return;
		}
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Post Grid needs Elementor (the free version is enough). Install and activate it to use the widgets.', 'wbw-post-grid' ) . '</p></div>';
					}
				}
			);
			return;
		}
		foreach ( array( 'options', 'data', 'parts', 'card', 'front', 'pages' ) as $f ) {
			require_once WBWBW_DIR . 'includes/class-wbwbw-' . $f . '.php';
		}
		WBWBW_Front::init();
		WBWBW_Pages::init();
		if ( is_admin() ) {
			require_once WBWBW_DIR . 'includes/class-wbwbw-designs.php';
			require_once WBWBW_DIR . 'includes/class-wbwbw-admin.php';
			WBWBW_Admin::init();
		}
	},
	1
);
