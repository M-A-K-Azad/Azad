<?php
/**
 * Plugin Name:       WBW Product Badges and Labels for WooCommerce
 * Plugin URI:        https://webbuilderwordpress.com/wbw-product-badges-plugin/
 * Description:       Sale, new, low stock, best seller and your own badges on WooCommerce product pictures, made in a visual designer with live preview. Real discounts, rules, dates, shapes, pictures and animations. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-product-badges
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 *
 * @package WBWProductBadges
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWPB_VERSION', '1.0.0' );
define( 'WBWPB_SLUG', 'wbw-product-badges' );
define( 'WBWPB_FILE', __FILE__ );
define( 'WBWPB_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWPB_URL', plugin_dir_url( __FILE__ ) );

require_once WBWPB_DIR . 'inc/class-wbw-license-client.php';
require_once WBWPB_DIR . 'includes/class-wbwpb-options.php';
require_once WBWPB_DIR . 'includes/class-wbwpb-badges.php';
require_once WBWPB_DIR . 'includes/class-wbwpb-rules.php';
require_once WBWPB_DIR . 'includes/class-wbwpb-show.php';
require_once WBWPB_DIR . 'includes/class-wbwpb-admin.php';
require_once WBWPB_DIR . 'includes/class-wbwpb-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWPB_SLUG,
		'name' => 'WBW Product Badges',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it no badges are shown. */
function wbwpb_licensed() {
	return WBW_License_Client::is_active( WBWPB_SLUG );
}

// Orders are only counted, through WooCommerce's own statistics tables.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WBWPB_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WBWPB_FILE, true );
		}
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		if ( ! wbwpb_licensed() ) {
			WBW_License_Client::lock_down( WBWPB_SLUG, array( 'shortcodes' => array( 'wbw_product_badges' ) ) );
			return;
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_shortcode( 'wbw_product_badges', '__return_empty_string' );
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Product Badges needs WooCommerce. Install and activate WooCommerce to use it.', 'wbw-product-badges' ) . '</p></div>';
					}
				}
			);
			return;
		}
		WBWPB_Show::init();
		if ( is_admin() ) {
			WBWPB_Admin::init();
			WBWPB_Settings::init();
		}
		add_action(
			'elementor/widgets/register',
			static function ( $manager ) {
				require_once WBWPB_DIR . 'includes/class-wbwpb-elementor.php';
				$manager->register( new WBWPB_Elementor() );
			}
		);
	},
	1
);
