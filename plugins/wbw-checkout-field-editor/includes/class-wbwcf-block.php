<?php
/**
 * The newer WooCommerce checkout block. It lets plugins add simple fields only, so that is what it gets:
 * labels, "required" and on/off of WooCommerce's address fields, and the owner's text, drop-down and tick box fields.
 *
 * @package WBWCheckoutFieldEditor
 */

defined( 'ABSPATH' ) || exit;

class WBWCF_Block {

	/** True while WooCommerce knows the owner's fields and shows their answers. */
	public static $on = false;

	/** True while the plain fields of WooCommerce are read. */
	public static $raw = false;

	public static function init() {
		if ( WBWCF_Options::get( 'full' ) || ! self::used() ) {
			return;
		}
		add_filter( 'woocommerce_get_country_locale', array( __CLASS__, 'locale' ), 1000 );
		if ( function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			self::register(); // init 1 is after woocommerce_init.
		}
	}

	/** Does the checkout page have the block? */
	public static function used() {
		$id = wc_get_page_id( 'checkout' );
		return $id > 0 && has_block( 'woocommerce/checkout', $id );
	}

	/** Can the block show this field of the owner? */
	public static function can( $f ) {
		return ! $f['core'] && $f['on'] && in_array( $f['type'], array( 'text', 'email', 'tel', 'number', 'url', 'select', 'checkbox' ), true ) && ! $f['cond']['rules'] && ! WBWCF_Rules::has_price( $f ) && ( 'select' !== $f['type'] || $f['opts'] );
	}

	public static function register() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done     = true;
		self::$on = true;
		foreach ( WBWCF_Fields::all() as $s ) {
			foreach ( $s['cond']['rules'] ? array() : $s['fields'] as $f ) {
				if ( ! self::can( $f ) ) {
					continue;
				}
				$x = array(
					'id'                         => 'wbwcf/' . $f['id'],
					'label'                      => wp_strip_all_tags( $f['label'] ),
					'location'                   => in_array( $s['id'], array( 'billing', 'shipping' ), true ) ? 'address' : 'order',
					'type'                       => in_array( $f['type'], array( 'select', 'checkbox' ), true ) ? $f['type'] : 'text',
					'required'                   => '1' === $f['req'],
					'show_in_order_confirmation' => (bool) $f['show']['order'],
				);
				if ( 'select' === $f['type'] ) {
					$x['options'] = array_map(
						static function ( $o ) {
							return array( 'value' => $o['v'], 'label' => $o['l'] );
						},
						$f['opts']
					);
				} elseif ( 'text' === $x['type'] ) {
					$x['validate_callback'] = static function ( $v ) use ( $f ) {
						$bad = is_string( $v ) ? WBWCF_Rules::check( $f, WBWCF_Rules::clean( $f, $v ) ) : '';
						return $bad ? new WP_Error( 'wbwcf_' . $f['id'], wp_strip_all_tags( $bad ) ) : null;
					};
				}
				try {
					woocommerce_register_additional_checkout_field( $x );
				} catch ( \Throwable $e ) { // One field that WooCommerce does not take must not stop the checkout.
					wc_get_logger()->warning( $f['id'] . ': ' . $e->getMessage(), array( 'source' => 'wbw-checkout-field-editor' ) );
				}
			}
		}
	}

	/** The block takes labels and "required" of address fields from the list of countries. WooCommerce reads it once per page, so it is changed for the whole site. */
	public static function locale( $all ) {
		if ( self::$raw ) {
			return $all;
		}
		$set = array();
		foreach ( WBWCF_Fields::flat() as $id => $f ) {
			if ( ! $f['core'] || 'billing' !== $f['sec'] ) {
				continue;
			}
			$key = substr( $id, 8 );
			if ( in_array( $key, array( 'country', 'email', 'phone', 'company', 'address_2' ), true ) && ! $f['on'] ) {
				if ( 'country' !== $key && 'email' !== $key ) {
					$set[ $key ] = array( 'hidden' => true, 'required' => false );
				}
				continue;
			}
			if ( ! $f['on'] ) {
				$set[ $key ] = array( 'hidden' => true, 'required' => false );
				continue;
			}
			if ( in_array( $key, array( 'phone', 'company', 'address_2' ), true ) ) {
				$set[ $key ]['hidden'] = false;
			}
			if ( '' !== $f['label'] ) {
				$set[ $key ]['label'] = wp_strip_all_tags( $f['label'] );
			}
			if ( 'auto' !== $f['req'] && ! in_array( $key, array( 'country', 'email' ), true ) ) {
				$set[ $key ]['required'] = '1' === $f['req'];
			}
		}
		if ( $set ) {
			foreach ( array_unique( array_merge( array_keys( WC()->countries->get_allowed_countries() + WC()->countries->get_shipping_countries() ), array_keys( $all ) ) ) as $c ) {
				$all[ $c ] = array_replace_recursive( isset( $all[ $c ] ) ? $all[ $c ] : array(), $set );
			}
		}
		return $all;
	}
}
