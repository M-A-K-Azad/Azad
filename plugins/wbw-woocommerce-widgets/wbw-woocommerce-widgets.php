<?php
/**
 * Plugin Name:       WBW WooCommerce Widgets for Elementor
 * Plugin URI:        https://webbuilderwordpress.com/wbw-woocommerce-widgets-plugin/
 * Description:       34 WooCommerce widgets for Elementor's free version: product grids, lists, carousels, sliders and masonry, a query builder, filters without reloading, your own product cards, countdowns, galleries, tabs, bought together and your own product page. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.2
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-woocommerce-widgets
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce, elementor
 * WC requires at least: 8.0
 * WC tested up to:   11.4
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWEW_VERSION', '1.0.2' );
define( 'WBWEW_SLUG', 'wbw-woocommerce-widgets' );
define( 'WBWEW_FILE', __FILE__ );
define( 'WBWEW_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWEW_URL', plugin_dir_url( __FILE__ ) );

require_once WBWEW_DIR . 'inc/class-wbw-license-client.php';

WBW_License_Client::register(
	array(
		'slug' => WBWEW_SLUG,
		'name' => 'WBW WooCommerce Widgets',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the widgets show nothing. */
function wbwew_licensed() {
	return WBW_License_Client::is_active( WBWEW_SLUG );
}

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WBWEW_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WBWEW_FILE, true );
		}
	}
);

/**
 * Elementor keeps finished pages for a day. When widgets come or go (key, switches, WooCommerce, new version), these copies must be made again.
 *
 * @param string $state What can be shown now.
 */
function wbwew_refresh( $state ) {
	if ( get_option( 'wbwew_state' ) === $state ) {
		return;
	}
	update_option( 'wbwew_state', $state );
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
		delete_option( 'wbwew_state' );
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		if ( ! wbwew_licensed() ) {
			WBW_License_Client::lock_down( WBWEW_SLUG, array() );
			wbwew_refresh( 'locked' );
			return;
		}
		if ( ! class_exists( 'WooCommerce' ) || ! did_action( 'elementor/loaded' ) ) {
			wbwew_refresh( 'waiting' );
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW WooCommerce Widgets needs WooCommerce and Elementor (the free version is enough). Install and activate both to use the widgets.', 'wbw-woocommerce-widgets' ) . '</p></div>';
					}
				}
			);
			return;
		}
		foreach ( array( 'options', 'data', 'parts', 'card', 'front', 'pages' ) as $f ) {
			require_once WBWEW_DIR . 'includes/class-wbwew-' . $f . '.php';
		}
		WBWEW_Front::init();
		wbwew_refresh( WBWEW_VERSION . implode( ',', WBWEW_Options::get( 'off' ) ) );
		WBWEW_Pages::init();
		if ( is_admin() ) {
			require_once WBWEW_DIR . 'includes/class-wbwew-designs.php';
			require_once WBWEW_DIR . 'includes/class-wbwew-admin.php';
			WBWEW_Admin::init();
		}
	},
	1
);
