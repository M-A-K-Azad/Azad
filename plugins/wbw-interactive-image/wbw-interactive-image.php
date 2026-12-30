<?php
/**
 * Plugin Name:       WBW Interactive Image Widgets for Elementor
 * Plugin URI:        https://webbuilderwordpress.com/wbw-interactive-image-plugin/
 * Description:       Interactive images for Elementor's free version: hotspots with tooltips and windows, shop the look with WooCommerce prices, several linked pictures, labelled pictures and style presets for the whole website. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-interactive-image
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 *
 * @package WBWInteractiveImage
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWII_VERSION', '1.0.0' );
define( 'WBWII_SLUG', 'wbw-interactive-image' );
define( 'WBWII_FILE', __FILE__ );
define( 'WBWII_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWII_URL', plugin_dir_url( __FILE__ ) );

require_once WBWII_DIR . 'inc/class-wbw-license-client.php';

WBW_License_Client::register(
	array(
		'slug' => WBWII_SLUG,
		'name' => 'WBW Interactive Image',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the widgets show nothing. */
function wbwii_licensed() {
	return WBW_License_Client::is_active( WBWII_SLUG );
}

/**
 * Elementor keeps finished pages for a day. When widgets come or go (key, switches, new version), these copies must be made again.
 *
 * @param string $state What can be shown now.
 */
function wbwii_refresh( $state ) {
	if ( get_option( 'wbwii_state' ) === $state ) {
		return;
	}
	update_option( 'wbwii_state', $state );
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
		delete_option( 'wbwii_state' );
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		if ( ! wbwii_licensed() ) {
			WBW_License_Client::lock_down( WBWII_SLUG, array() );
			wbwii_refresh( 'locked' );
			return;
		}
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Interactive Image needs Elementor (the free version is enough). Install and activate it to use the widgets.', 'wbw-interactive-image' ) . '</p></div>';
					}
				}
			);
			return;
		}
		foreach ( array( 'styles', 'options', 'icons', 'products', 'front' ) as $f ) {
			require_once WBWII_DIR . 'includes/class-wbwii-' . $f . '.php';
		}
		WBWII_Front::init();
		wbwii_refresh( WBWII_VERSION . implode( ',', WBWII_Options::get( 'off' ) ) );
		if ( is_admin() ) {
			require_once WBWII_DIR . 'includes/class-wbwii-kit.php';
			require_once WBWII_DIR . 'includes/class-wbwii-designs.php';
			require_once WBWII_DIR . 'includes/class-wbwii-screens.php';
			require_once WBWII_DIR . 'includes/class-wbwii-admin.php';
			WBWII_Admin::init();
		}
	},
	1
);
