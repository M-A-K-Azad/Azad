<?php
/**
 * The list of widgets and the settings.
 *
 * @package WBWInteractiveImage
 */

defined( 'ABSPATH' ) || exit;

class WBWII_Options {

	const KEY = 'wbwii_options';

	/** Key => name, what it does, icon. The order is the order in the dashboard. */
	public static function widgets() {
		return array(
			'one' => array(
				'title' => __( 'Pictures with points', 'wbw-interactive-image' ),
				'items' => array(
					'image' => array( __( 'Interactive Image', 'wbw-interactive-image' ), __( 'One picture with as many points as you like. Each point opens a text, a product, a link or a window.', 'wbw-interactive-image' ), 'eicon-image-hotspot' ),
					'scenes' => array( __( 'Linked Pictures', 'wbw-interactive-image' ), __( 'Several pictures in one place, such as rooms or views. A point can lead to the next picture.', 'wbw-interactive-image' ), 'eicon-slider-push' ),
				),
			),
			'more' => array(
				'title' => __( 'Pictures with a list', 'wbw-interactive-image' ),
				'items' => array(
					'look' => array( __( 'Shop the Look', 'wbw-interactive-image' ), __( 'A picture and the list of the products in it, with prices and one button for all.', 'wbw-interactive-image' ), 'eicon-products' ),
					'notes' => array( __( 'Labelled Picture', 'wbw-interactive-image' ), __( 'Lines lead from the parts of a picture to their names. On phones they become numbers.', 'wbw-interactive-image' ), 'eicon-text-align-justify' ),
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
		return array( 'off' => array(), 'main' => '#be185d', 'styles' => array(), 'delete_data' => 0 );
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
		$c['styles'] = WBWII_Styles::clean( $raw['styles'] ?? array() );
		return $c;
	}
}
