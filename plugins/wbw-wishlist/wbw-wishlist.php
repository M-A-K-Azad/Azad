<?php
/**
 * Plugin Name:       WBW Wishlist for WooCommerce
 * Plugin URI:        https://webbuilderwordpress.com/wbw-wishlist-plugin/
 * Description:       Shoppers save products they like and buy them later. Several wishlists per customer, share links, price-drop and back-in-stock emails with consent, statistics and Elementor widgets. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-wishlist
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 *
 * @package WBWWishlist
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWWL_VERSION', '1.0.0' );
define( 'WBWWL_SLUG', 'wbw-wishlist' );
define( 'WBWWL_FILE', __FILE__ );
define( 'WBWWL_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWWL_URL', plugin_dir_url( __FILE__ ) );

require_once WBWWL_DIR . 'inc/class-wbw-license-client.php';
require_once WBWWL_DIR . 'includes/class-wbwwl-options.php';
require_once WBWWL_DIR . 'includes/class-wbwwl-store.php';
require_once WBWWL_DIR . 'includes/class-wbwwl-buttons.php';
require_once WBWWL_DIR . 'includes/class-wbwwl-page.php';
require_once WBWWL_DIR . 'includes/class-wbwwl-ajax.php';
require_once WBWWL_DIR . 'includes/class-wbwwl-mail.php';
require_once WBWWL_DIR . 'includes/class-wbwwl-privacy.php';
require_once WBWWL_DIR . 'includes/class-wbwwl-admin.php';
require_once WBWWL_DIR . 'includes/class-wbwwl-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWWL_SLUG,
		'name' => 'WBW Wishlist',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it no hearts and no wishlist are shown. */
function wbwwl_licensed() {
	return WBW_License_Client::is_active( WBWWL_SLUG );
}

// Orders and the cart are only touched through WooCommerce itself.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WBWWL_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WBWWL_FILE, true );
		}
	}
);

register_deactivation_hook( WBWWL_FILE, array( 'WBWWL_Mail', 'unschedule' ) );

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		// These two work without a key as well: a customer can always stop the emails and see or erase their data.
		WBWWL_Mail::unsubscribe_init();
		WBWWL_Privacy::init();

		$tags = array( 'wbw_wishlist', 'wbw_wishlist_button', 'wbw_wishlist_count', 'wbw_wishlist_directory' );
		if ( ! wbwwl_licensed() ) {
			WBW_License_Client::lock_down( WBWWL_SLUG, array( 'shortcodes' => $tags ) );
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
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Wishlist needs WooCommerce. Install and activate WooCommerce to use it.', 'wbw-wishlist' ) . '</p></div>';
					}
				}
			);
			return;
		}
		WBWWL_Store::init();
		WBWWL_Buttons::init();
		WBWWL_Page::init();
		WBWWL_Ajax::init();
		WBWWL_Mail::init();
		if ( is_admin() ) {
			WBWWL_Admin::init();
			WBWWL_Settings::init();
		}
		add_action(
			'elementor/widgets/register',
			static function ( $manager ) {
				require_once WBWWL_DIR . 'includes/class-wbwwl-elementor.php';
				$manager->register( new WBWWL_Elementor_List() );
				$manager->register( new WBWWL_Elementor_Button() );
				$manager->register( new WBWWL_Elementor_Count() );
			}
		);
	},
	1
);
