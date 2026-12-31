<?php
/**
 * Plugin Name:       WBW Checkout Field Editor for WooCommerce
 * Plugin URI:        https://webbuilderwordpress.com/wbw-checkout-field-editor-plugin/
 * Description:       Add, edit, remove and reorder the fields of your WooCommerce checkout, with conditions, own sections, file uploads, extra prices and checks. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-checkout-field-editor
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 *
 * @package WBWCheckoutFieldEditor
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWCF_VERSION', '1.0.0' );
define( 'WBWCF_SLUG', 'wbw-checkout-field-editor' );
define( 'WBWCF_FILE', __FILE__ );
define( 'WBWCF_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWCF_URL', plugin_dir_url( __FILE__ ) );

require_once WBWCF_DIR . 'inc/class-wbw-license-client.php';
foreach ( array( 'options', 'fields', 'rules', 'form', 'files', 'order', 'privacy', 'block', 'settings' ) as $wbwcf_part ) {
	require_once WBWCF_DIR . 'includes/class-wbwcf-' . $wbwcf_part . '.php';
}

WBW_License_Client::register(
	array(
		'slug' => WBWCF_SLUG,
		'name' => 'WBW Checkout Field Editor',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the checkout is WooCommerce's own again. */
function wbwcf_licensed() {
	return WBW_License_Client::is_active( WBWCF_SLUG );
}

/** The answer of one field in an order, as text. For themes and other plugins: wbwcf_get( $order, 'gift_note' ). */
function wbwcf_get( $order, $id ) {
	$order = is_object( $order ) ? $order : ( function_exists( 'wc_get_order' ) ? wc_get_order( $order ) : null );
	return $order ? WBWCF_Order::answer( $order, $id ) : '';
}

// Orders are only read and written through WooCommerce itself.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WBWCF_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WBWCF_FILE, true );
		}
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'wbwcf_clean' );
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			if ( wbwcf_licensed() ) {
				add_action(
					'admin_notices',
					static function () {
						if ( current_user_can( 'activate_plugins' ) ) {
							echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Checkout Field Editor needs WooCommerce. Install and activate WooCommerce to use it.', 'wbw-checkout-field-editor' ) . '</p></div>';
						}
					}
				);
			}
			return;
		}
		// Without a key as well: what customers have already answered belongs to the store and stays visible.
		WBWCF_Order::init();
		WBWCF_Files::init();
		WBWCF_Privacy::init();
		if ( ! wbwcf_licensed() ) {
			return;
		}
		WBWCF_Form::init();
		WBWCF_Block::init();
		if ( is_admin() ) {
			WBWCF_Settings::init();
		}
	},
	1
);
