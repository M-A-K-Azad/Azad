<?php
/**
 * Plugin Name:       WBW Advanced Content Widgets for Elementor
 * Plugin URI:        https://webbuilderwordpress.com/wbw-advanced-content-plugin/
 * Description:       18 content widgets for Elementor’s free version: accordion, tabs, content switcher, icon boxes, flip boxes, notices, counters, countdown, before and after, timeline, testimonials, team and more. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-advanced-content
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWAC_VERSION', '1.0.0' );
define( 'WBWAC_SLUG', 'wbw-advanced-content' );
define( 'WBWAC_FILE', __FILE__ );
define( 'WBWAC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWAC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWAC_DIR . 'inc/class-wbw-license-client.php';

WBW_License_Client::register(
	array(
		'slug' => WBWAC_SLUG,
		'name' => 'WBW Advanced Content',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the widgets show nothing. */
function wbwac_licensed() {
	return WBW_License_Client::is_active( WBWAC_SLUG );
}

/**
 * Elementor keeps finished pages for a day. When widgets come or go (key, switches, new version), these copies must be made again.
 *
 * @param string $state What can be shown now.
 */
function wbwac_refresh( $state ) {
	if ( get_option( 'wbwac_state' ) === $state ) {
		return;
	}
	update_option( 'wbwac_state', $state );
	add_action(
		'wp_loaded',
		static function () {
			if ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
				\Elementor\Plugin::$instance->files_manager->clear_cache();
			}
		}
	);
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwac_state' );
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		if ( ! wbwac_licensed() ) {
			WBW_License_Client::lock_down( WBWAC_SLUG, array() );
			wbwac_refresh( 'locked' );
			return;
		}
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Advanced Content needs Elementor (the free version is enough). Install and activate it to use the widgets.', 'wbw-advanced-content' ) . '</p></div>';
					}
				}
			);
			return;
		}
		foreach ( array( 'styles', 'options', 'icons', 'front' ) as $f ) {
			require_once WBWAC_DIR . 'includes/class-wbwac-' . $f . '.php';
		}
		WBWAC_Front::init();
		wbwac_refresh( WBWAC_VERSION . implode( ',', WBWAC_Options::get( 'off' ) ) );
		if ( is_admin() ) {
			require_once WBWAC_DIR . 'includes/class-wbwac-kit.php';
			require_once WBWAC_DIR . 'includes/class-wbwac-designs.php';
			require_once WBWAC_DIR . 'includes/class-wbwac-screens.php';
			require_once WBWAC_DIR . 'includes/class-wbwac-admin.php';
			WBWAC_Admin::init();
		}
	},
	1
);
