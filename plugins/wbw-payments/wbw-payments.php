<?php
/**
 * Plugin Name:       WBW Real Estate Payments – Stripe, PayPal, SSLCommerz, bKash and WooCommerce
 * Plugin URI:        https://webbuilderwordpress.com/wbw-payments-plugin/
 * Description:       Payments for real estate sites: membership plans, featured listings and listing fees. Checkout page, Stripe, PayPal, SSLCommerz, WooCommerce and manual bank / bKash / Nagad payments, test and live mode, verified webhooks, tax, printable invoices and receipts, payment history and a status dashboard with logs. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-payments
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPayments
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWPAY_VERSION', '1.0.0' );
define( 'WBWPAY_SLUG', 'wbw-payments' );
define( 'WBWPAY_FILE', __FILE__ );
define( 'WBWPAY_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWPAY_URL', plugin_dir_url( __FILE__ ) );

require_once WBWPAY_DIR . 'inc/class-wbw-license-client.php';
require_once WBWPAY_DIR . 'includes/class-wbwpay-store.php';
require_once WBWPAY_DIR . 'includes/class-wbwpay-core.php';
require_once WBWPAY_DIR . 'includes/class-wbwpay-gateways.php';
require_once WBWPAY_DIR . 'includes/class-wbwpay-front.php';
require_once WBWPAY_DIR . 'includes/class-wbwpay-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWPAY_SLUG,
		'name' => 'WBW Real Estate Payments',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid. Payments works on any
 * site; WBW Property Manager is optional.
 */
function wbwpay_licensed() {
	return WBW_License_Client::is_active( WBWPAY_SLUG );
}

/**
 * Start a payment for something on the site. Other plugins (Membership,
 * Featured Property Manager) call this, then send the visitor to the URL.
 *
 * @param array $args user_id, item_type, item_id, property_id, description, amount, meta, return_url.
 * @return array|WP_Error The transaction, with 'checkout_url'.
 */
function wbw_payments_create( $args ) {
	if ( ! wbwpay_licensed() ) {
		return new WP_Error( 'wbwpay_off', __( 'Payments are switched off on this site.', 'wbw-payments' ) );
	}
	return WBWPAY_Core::create( $args );
}

/** True when payments can be taken (licensed and at least one payment method switched on). */
function wbw_payments_ready() {
	return wbwpay_licensed() && (bool) WBWPAY_Gateways::available();
}

register_activation_hook( WBWPAY_FILE, array( 'WBWPAY_Store', 'install' ) );

if ( wbwpay_licensed() ) {
	WBWPAY_Store::init();
	WBWPAY_Core::init();
	WBWPAY_Gateways::init();
	WBWPAY_Front::init();
	WBWPAY_Admin::init();
} else {
	WBW_License_Client::lock_down( WBWPAY_SLUG, array( 'shortcodes' => array( 'wbw_checkout', 'wbw_payment_history' ) ) );
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-payments', false, dirname( plugin_basename( WBWPAY_FILE ) ) . '/languages' );
	}
);
