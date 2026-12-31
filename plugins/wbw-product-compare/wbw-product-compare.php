<?php
/**
 * Plugin Name:       WBW Product Compare for WooCommerce
 * Plugin URI:        https://webbuilderwordpress.com/wbw-product-compare-plugin/
 * Description:       Shoppers compare products side by side: prices, ratings, stock, attributes and your own fields, with differences highlighted, share links, saved comparisons and Elementor widgets. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-product-compare
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 *
 * @package WBWProductCompare
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWPC_VERSION', '1.0.0' );
define( 'WBWPC_SLUG', 'wbw-product-compare' );
define( 'WBWPC_FILE', __FILE__ );
define( 'WBWPC_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWPC_URL', plugin_dir_url( __FILE__ ) );

require_once WBWPC_DIR . 'inc/class-wbw-license-client.php';
foreach ( array( 'options', 'fields', 'list', 'buttons', 'table', 'page', 'privacy', 'admin', 'settings' ) as $wbwpc_part ) {
	require_once WBWPC_DIR . 'includes/class-wbwpc-' . $wbwpc_part . '.php';
}

WBW_License_Client::register(
	array(
		'slug' => WBWPC_SLUG,
		'name' => 'WBW Product Compare',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it no buttons and no comparison are shown. */
function wbwpc_licensed() {
	return WBW_License_Client::is_active( WBWPC_SLUG );
}

// Orders and the cart are only touched through WooCommerce itself.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WBWPC_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WBWPC_FILE, true );
		}
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		WBWPC_Privacy::init(); // Without a key as well: customers can always see or erase their data.

		$tags = array( 'wbw_product_compare', 'wbw_product_compare_button', 'wbw_product_compare_count' );
		if ( ! wbwpc_licensed() ) {
			WBW_License_Client::lock_down( WBWPC_SLUG, array( 'shortcodes' => $tags ) );
			return;
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			foreach ( $tags as $tag ) {
				add_shortcode( $tag, '__return_empty_string' );
			}
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Product Compare needs WooCommerce. Install and activate WooCommerce to use it.', 'wbw-product-compare' ) . '</p></div>';
					}
				}
			);
			return;
		}
		WBWPC_List::init();
		WBWPC_Buttons::init();
		WBWPC_Page::init();
		if ( is_admin() ) {
			WBWPC_Admin::init();
			WBWPC_Settings::init();
		}
		add_action(
			'elementor/widgets/register',
			static function ( $manager ) {
				require_once WBWPC_DIR . 'includes/class-wbwpc-elementor.php';
				$manager->register( new WBWPC_Elementor_Table() );
				$manager->register( new WBWPC_Elementor_Button() );
				$manager->register( new WBWPC_Elementor_Count() );
			}
		);
	},
	1
);
