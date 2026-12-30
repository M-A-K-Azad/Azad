<?php
/**
 * Plugin Name:       WBW Pricing Table Widgets for Elementor
 * Plugin URI:        https://webbuilderwordpress.com/wbw-pricing-table-plugin/
 * Description:       Pricing tables for Elementor's free version: monthly and yearly prices, comparison tables, tooltips, ribbons, WooCommerce prices, price lists and style presets for the whole website. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-pricing-table
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 *
 * @package WBWPricingTable
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWPT_VERSION', '1.0.0' );
define( 'WBWPT_SLUG', 'wbw-pricing-table' );
define( 'WBWPT_FILE', __FILE__ );
define( 'WBWPT_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWPT_URL', plugin_dir_url( __FILE__ ) );

require_once WBWPT_DIR . 'inc/class-wbw-license-client.php';

WBW_License_Client::register(
	array(
		'slug' => WBWPT_SLUG,
		'name' => 'WBW Pricing Table',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the widgets show nothing. */
function wbwpt_licensed() {
	return WBW_License_Client::is_active( WBWPT_SLUG );
}

/**
 * Elementor keeps finished pages for a day. When widgets come or go (key, switches, new version), these copies must be made again.
 *
 * @param string $state What can be shown now.
 */
function wbwpt_refresh( $state ) {
	if ( get_option( 'wbwpt_state' ) === $state ) {
		return;
	}
	update_option( 'wbwpt_state', $state );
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
		delete_option( 'wbwpt_state' );
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		if ( ! wbwpt_licensed() ) {
			WBW_License_Client::lock_down( WBWPT_SLUG, array() );
			wbwpt_refresh( 'locked' );
			return;
		}
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Pricing Table needs Elementor (the free version is enough). Install and activate it to use the widgets.', 'wbw-pricing-table' ) . '</p></div>';
					}
				}
			);
			return;
		}
		foreach ( array( 'price', 'styles', 'options', 'icons', 'front' ) as $f ) {
			require_once WBWPT_DIR . 'includes/class-wbwpt-' . $f . '.php';
		}
		WBWPT_Front::init();
		wbwpt_refresh( WBWPT_VERSION . implode( ',', WBWPT_Options::get( 'off' ) ) );
		if ( is_admin() ) {
			require_once WBWPT_DIR . 'includes/class-wbwpt-kit.php';
			require_once WBWPT_DIR . 'includes/class-wbwpt-designs.php';
			require_once WBWPT_DIR . 'includes/class-wbwpt-screens.php';
			require_once WBWPT_DIR . 'includes/class-wbwpt-admin.php';
			WBWPT_Admin::init();
		}
	},
	1
);
