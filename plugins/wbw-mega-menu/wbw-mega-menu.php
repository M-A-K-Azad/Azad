<?php
/**
 * Plugin Name:       WBW Mega Menu Builder for Elementor
 * Plugin URI:        https://webbuilderwordpress.com/wbw-mega-menu-plugin/
 * Description:       Mega menus for Elementor's free version: drop-downs with columns, pictures, products and your own Elementor templates, icons and badges, side menus, a sticky bar and a menu for phones. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-mega-menu
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 *
 * @package WBWMegaMenu
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWMM_VERSION', '1.0.0' );
define( 'WBWMM_SLUG', 'wbw-mega-menu' );
define( 'WBWMM_FILE', __FILE__ );
define( 'WBWMM_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWMM_URL', plugin_dir_url( __FILE__ ) );

require_once WBWMM_DIR . 'inc/class-wbw-license-client.php';

WBW_License_Client::register(
	array(
		'slug' => WBWMM_SLUG,
		'name' => 'WBW Mega Menu',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the widgets show nothing. */
function wbwmm_licensed() {
	return WBW_License_Client::is_active( WBWMM_SLUG );
}

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		if ( ! wbwmm_licensed() ) {
			WBW_License_Client::lock_down( WBWMM_SLUG, array() );
			return;
		}
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Mega Menu needs Elementor (the free version is enough). Install and activate it to use the widgets.', 'wbw-mega-menu' ) . '</p></div>';
					}
				}
			);
			return;
		}
		foreach ( array( 'options', 'icons', 'menu', 'blocks', 'front', 'place' ) as $f ) {
			require_once WBWMM_DIR . 'includes/class-wbwmm-' . $f . '.php';
		}
		WBWMM_Front::init();
		WBWMM_Menu::init();
		WBWMM_Place::init();
		if ( is_admin() ) {
			require_once WBWMM_DIR . 'includes/class-wbwmm-kit.php';
			require_once WBWMM_DIR . 'includes/class-wbwmm-designs.php';
			require_once WBWMM_DIR . 'includes/class-wbwmm-screens.php';
			require_once WBWMM_DIR . 'includes/class-wbwmm-admin.php';
			WBWMM_Admin::init();
		}
	},
	1
);
