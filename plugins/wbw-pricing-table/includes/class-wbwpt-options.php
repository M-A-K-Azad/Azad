<?php
/**
 * The list of widgets and the settings.
 *
 * @package WBWPricingTable
 */

defined( 'ABSPATH' ) || exit;

class WBWPT_Options {

	const KEY = 'wbwpt_options';

	/** Key => name, what it does, icon. The order is the order in the dashboard. */
	public static function widgets() {
		return array(
			'plans' => array(
				'title' => __( 'Pricing tables', 'wbw-pricing-table' ),
				'items' => array(
					'table' => array( __( 'Pricing Table', 'wbw-pricing-table' ), __( 'As many plans as you like next to each other, with a switch for monthly and yearly prices.', 'wbw-pricing-table' ), 'eicon-price-table' ),
					'single' => array( __( 'Pricing Card', 'wbw-pricing-table' ), __( 'One plan with its own icon for every feature.', 'wbw-pricing-table' ), 'eicon-single-product' ),
					'compare' => array( __( 'Comparison Table', 'wbw-pricing-table' ), __( 'All features of all plans, row by row. Phones show one plan at a time.', 'wbw-pricing-table' ), 'eicon-table' ),
				),
			),
			'more' => array(
				'title' => __( 'Around the prices', 'wbw-pricing-table' ),
				'items' => array(
					'switch' => array( __( 'Billing Switch', 'wbw-pricing-table' ), __( 'A switch of its own that changes all pricing tables of the page.', 'wbw-pricing-table' ), 'eicon-dual-button' ),
					'list' => array( __( 'Price List', 'wbw-pricing-table' ), __( 'Names and prices with a dotted line, for services, menus and extras.', 'wbw-pricing-table' ), 'eicon-price-list' ),
				),
			),
		);
	}

	/** One entry of the list above: name, text, icon. */
	public static function widget( $key ) {
		foreach ( self::widgets() as $group ) {
			if ( isset( $group['items'][ $key ] ) ) {
				return $group['items'][ $key ];
			}
		}
		return array( $key, '', 'eicon-posts-grid' );
	}

	public static function keys() {
		$out = array();
		foreach ( self::widgets() as $group ) {
			$out = array_merge( $out, array_keys( $group['items'] ) );
		}
		return $out;
	}

	public static function defaults() {
		return array( 'off' => array(), 'main' => '#15803d', 'cur' => 'USD', 'pos' => 'b', 'fmt' => 'en', 'styles' => array(), 'delete_data' => 0 );
	}

	public static function get( $key = '' ) {
		$o = get_option( self::KEY, array() );
		$o = ( is_array( $o ) ? $o : array() ) + self::defaults();
		return '' === $key ? $o : $o[ $key ];
	}

	public static function save( $new ) {
		update_option( self::KEY, self::clean( $new + self::get() ) );
	}

	public static function clean( $raw ) {
		$c       = self::defaults();
		$strings = static function ( $v ) {
			return array_filter( is_array( $v ) ? $v : array(), 'is_scalar' );
		};
		$c['off']  = array_values( array_intersect( self::keys(), $strings( $raw['off'] ?? array() ) ) );
		$main      = is_string( $raw['main'] ?? null ) ? sanitize_hex_color( $raw['main'] ) : '';
		$c['main'] = $main ? $main : $c['main'];
		$c['delete_data'] = empty( $raw['delete_data'] ) ? 0 : 1;
		$c['cur']   = isset( WBWPT_Price::currencies()[ $raw['cur'] ?? '' ] ) ? $raw['cur'] : 'USD';
		$c['pos']   = isset( WBWPT_Price::places()[ $raw['pos'] ?? '' ] ) ? $raw['pos'] : 'b';
		$c['fmt']   = isset( WBWPT_Price::formats()[ $raw['fmt'] ?? '' ] ) ? $raw['fmt'] : 'en';
		$c['styles'] = WBWPT_Styles::clean( $raw['styles'] ?? array() );
		return $c;
	}
}
