<?php
/**
 * Plugin Name:       WBW Variation Swatches for WooCommerce
 * Plugin URI:        https://webbuilderwordpress.com/wbw-variation-swatches-plugin/
 * Description:       Turns WooCommerce variation dropdowns into colour, image, label and button swatches, on product pages and in the shop. With tooltips, stock marks, variation galleries and add to cart from the shop. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-variation-swatches
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 *
 * @package WBWVariationSwatches
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWSW_VERSION', '1.0.0' );
define( 'WBWSW_SLUG', 'wbw-variation-swatches' );
define( 'WBWSW_FILE', __FILE__ );
define( 'WBWSW_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWSW_URL', plugin_dir_url( __FILE__ ) );

require_once WBWSW_DIR . 'inc/class-wbw-license-client.php';
require_once WBWSW_DIR . 'includes/class-wbwsw-options.php';
require_once WBWSW_DIR . 'includes/class-wbwsw-data.php';
require_once WBWSW_DIR . 'includes/class-wbwsw-front.php';
require_once WBWSW_DIR . 'includes/class-wbwsw-loop.php';
require_once WBWSW_DIR . 'includes/class-wbwsw-gallery.php';
require_once WBWSW_DIR . 'includes/class-wbwsw-admin.php';
require_once WBWSW_DIR . 'includes/class-wbwsw-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWSW_SLUG,
		'name' => 'WBW Variation Swatches',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the normal WooCommerce dropdowns are shown. */
function wbwsw_licensed() {
	return WBW_License_Client::is_active( WBWSW_SLUG );
}

// Orders and the cart are only touched through WooCommerce itself.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WBWSW_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WBWSW_FILE, true );
		}
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		if ( ! wbwsw_licensed() ) {
			if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
				WBW_License_Client::lock_down( WBWSW_SLUG, array( 'shortcodes' => array( 'wbw_variation_swatches' ) ) );
			} else {
				add_shortcode( 'wbw_variation_swatches', '__return_empty_string' );
			}
			return;
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_shortcode( 'wbw_variation_swatches', '__return_empty_string' );
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Variation Swatches needs WooCommerce. Install and activate WooCommerce to use it.', 'wbw-variation-swatches' ) . '</p></div>';
					}
				}
			);
			return;
		}
		WBWSW_Front::init();
		WBWSW_Loop::init();
		WBWSW_Gallery::init();
		if ( is_admin() ) {
			WBWSW_Admin::init();
			WBWSW_Settings::init();
		}
	},
	1
);
