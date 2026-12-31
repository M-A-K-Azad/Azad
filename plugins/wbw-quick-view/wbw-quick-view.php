<?php
/**
 * Plugin Name:       WBW Quick View for WooCommerce
 * Plugin URI:        https://webbuilderwordpress.com/wbw-quick-view-plugin/
 * Description:       Shoppers open a product in a popup and buy it without leaving the shop page. Picture gallery with zoom, variations, AJAX cart, next and previous product, five layouts, phone settings and Elementor widget. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-quick-view
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 *
 * @package WBWQuickView
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWQV_VERSION', '1.0.0' );
define( 'WBWQV_SLUG', 'wbw-quick-view' );
define( 'WBWQV_FILE', __FILE__ );
define( 'WBWQV_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWQV_URL', plugin_dir_url( __FILE__ ) );

require_once WBWQV_DIR . 'inc/class-wbw-license-client.php';
require_once WBWQV_DIR . 'includes/class-wbwqv-options.php';
require_once WBWQV_DIR . 'includes/class-wbwqv-buttons.php';
require_once WBWQV_DIR . 'includes/class-wbwqv-popup.php';
require_once WBWQV_DIR . 'includes/class-wbwqv-admin.php';
require_once WBWQV_DIR . 'includes/class-wbwqv-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWQV_SLUG,
		'name' => 'WBW Quick View',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it no buttons and no popup are shown. */
function wbwqv_licensed() {
	return WBW_License_Client::is_active( WBWQV_SLUG );
}

// Orders and the cart are only touched through WooCommerce itself.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WBWQV_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WBWQV_FILE, true );
		}
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		if ( ! wbwqv_licensed() ) {
			WBW_License_Client::lock_down( WBWQV_SLUG, array( 'shortcodes' => array( 'wbw_quick_view' ) ) );
			return;
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_shortcode( 'wbw_quick_view', '__return_empty_string' );
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Quick View needs WooCommerce. Install and activate WooCommerce to use it.', 'wbw-quick-view' ) . '</p></div>';
					}
				}
			);
			return;
		}
		WBWQV_Buttons::init();
		WBWQV_Popup::init();
		if ( is_admin() ) {
			WBWQV_Admin::init();
			WBWQV_Settings::init();
		}
		add_action(
			'elementor/widgets/register',
			static function ( $manager ) {
				require_once WBWQV_DIR . 'includes/class-wbwqv-elementor.php';
				$manager->register( new WBWQV_Elementor_Button() );
			}
		);
	},
	1
);
