<?php
/**
 * The shopper's note: kept with the cart, filled in at the checkout and saved with the order as WooCommerce's customer note.
 *
 * @package WBWSideCart
 */

defined( 'ABSPATH' ) || exit;

class WBWFLC_Note {

	const KEY = 'wbwflc_note';
	const MAX = 1000;

	public static function init() {
		if ( ! WBWFLC_Options::get( 'note' ) ) {
			return;
		}
		add_filter( 'woocommerce_checkout_get_value', array( __CLASS__, 'field' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'classic' ), 20, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'block' ), 20 );
		add_action( 'woocommerce_cart_emptied', array( __CLASS__, 'forget' ) );
	}

	public static function get() {
		return WC()->session ? (string) WC()->session->get( self::KEY, '' ) : '';
	}

	public static function set( $text ) {
		if ( ! WBWFLC_Options::get( 'note' ) || ! WC()->session ) {
			return;
		}
		$text = trim( wp_html_excerpt( sanitize_textarea_field( $text ), self::MAX ) );
		$was  = self::get();
		WC()->session->set( self::KEY, '' === $text ? null : $text );
		// Newer versions of the checkout block start with this text.
		if ( in_array( (string) WC()->session->get( 'store_api_customer_note', '' ), array( '', $was ), true ) ) {
			WC()->session->set( 'store_api_customer_note', '' === $text ? null : $text );
		}
	}

	public static function forget() {
		if ( WC()->session ) {
			if ( '' !== self::get() && WC()->session->get( 'store_api_customer_note' ) === self::get() ) {
				WC()->session->set( 'store_api_customer_note', null );
			}
			WC()->session->set( self::KEY, null );
		}
	}

	/** The usual checkout: the note stands in the field “Order notes”, where the shopper can still change it. */
	public static function field( $value, $name ) {
		return 'order_comments' === $name && ( null === $value || '' === $value ) && '' !== self::get() ? self::get() : $value;
	}

	public static function classic( $order, $data ) {
		if ( ! isset( $data['order_comments'] ) ) { // Stores without that field.
			self::join( $order );
		}
	}

	public static function block( $order ) {
		self::join( $order );
	}

	private static function join( $order ) {
		$note = self::get();
		$has  = (string) $order->get_customer_note();
		if ( '' === $note || false !== strpos( $has, $note ) ) {
			return;
		}
		if ( '' === $has ) {
			$order->set_customer_note( $note );
		} elseif ( ! method_exists( '\Automattic\WooCommerce\StoreApi\Routes\V1\Checkout', 'update_session_from_request' ) ) {
			$order->set_customer_note( $has . "\n" . $note ); // The checkout block did not show our note, so this one is a second text.
		}
	}
}
