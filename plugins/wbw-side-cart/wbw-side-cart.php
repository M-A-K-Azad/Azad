<?php
/**
 * Plugin Name:       WBW Side Cart and Floating Cart for WooCommerce
 * Plugin URI:        https://webbuilderwordpress.com/wbw-side-cart-plugin/
 * Description:       A floating cart button and a cart that slides in on every page. Change quantities, use coupons, see how much is missing for free shipping and get product suggestions without reloading. Four layouts, phone settings and Elementor widget. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.1
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-side-cart
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 *
 * @package WBWSideCart
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWFLC_VERSION', '1.0.1' );
define( 'WBWFLC_SLUG', 'wbw-side-cart' );
define( 'WBWFLC_FILE', __FILE__ );
define( 'WBWFLC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWFLC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWFLC_DIR . 'inc/class-wbw-license-client.php';
require_once WBWFLC_DIR . 'includes/class-wbwflc-options.php';
require_once WBWFLC_DIR . 'includes/class-wbwflc-offers.php';
require_once WBWFLC_DIR . 'includes/class-wbwflc-cart.php';
require_once WBWFLC_DIR . 'includes/class-wbwflc-front.php';
require_once WBWFLC_DIR . 'includes/class-wbwflc-note.php';
require_once WBWFLC_DIR . 'includes/class-wbwflc-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWFLC_SLUG,
		'name' => 'WBW Side Cart',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it no button and no side cart are shown. */
function wbwflc_licensed() {
	return WBW_License_Client::is_active( WBWFLC_SLUG );
}

// The cart and orders are only touched through WooCommerce itself.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WBWFLC_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WBWFLC_FILE, true );
		}
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		if ( ! wbwflc_licensed() ) {
			WBW_License_Client::lock_down( WBWFLC_SLUG, array( 'shortcodes' => array( 'wbw_side_cart' ) ) );
			return;
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_shortcode( 'wbw_side_cart', '__return_empty_string' );
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Side Cart needs WooCommerce. Install and activate WooCommerce to use it.', 'wbw-side-cart' ) . '</p></div>';
					}
				}
			);
			return;
		}
		WBWFLC_Cart::init();
		WBWFLC_Front::init();
		WBWFLC_Note::init();
		if ( is_admin() ) {
			WBWFLC_Settings::init();
		}
		add_action(
			'elementor/widgets/register',
			static function ( $manager ) {
				require_once WBWFLC_DIR . 'includes/class-wbwflc-elementor.php';
				$manager->register( new WBWFLC_Elementor_Button() );
			}
		);
	},
	1
);
