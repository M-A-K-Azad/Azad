<?php
/**
 * The list of widgets and the settings.
 *
 * @package WBWMegaMenu
 */

defined( 'ABSPATH' ) || exit;

class WBWMM_Options {

	const KEY = 'wbwmm_options';

	/** Key => name, what it does, icon. The order is the order in the dashboard. */
	public static function widgets() {
		return array(
			'menu' => array(
				'title' => __( 'Menus', 'wbw-mega-menu' ),
				'items' => array(
					'nav' => array( __( 'Mega Menu', 'wbw-mega-menu' ), __( 'A WordPress menu in a row or as a column, with drop-downs, mega menus and a menu for phones.', 'wbw-mega-menu' ), 'eicon-nav-menu' ),
					'side' => array( __( 'Off-Canvas Menu', 'wbw-mega-menu' ), __( 'A button that opens the menu from the side or on the whole screen, on every device.', 'wbw-mega-menu' ), 'eicon-menu-bar' ),
				),
			),
			'in' => array(
				'title' => __( 'For inside a mega menu', 'wbw-mega-menu' ),
				'items' => array(
					'links' => array( __( 'Menu Links', 'wbw-mega-menu' ), __( 'A column of links with heading, icons, descriptions and badges.', 'wbw-mega-menu' ), 'eicon-editor-list-ul' ),
					'cats' => array( __( 'Menu Categories', 'wbw-mega-menu' ), __( 'Product or post categories with pictures, or with their subcategories below.', 'wbw-mega-menu' ), 'eicon-product-categories' ),
					'products' => array( __( 'Menu Products', 'wbw-mega-menu' ), __( 'New, featured, reduced or best-selling WooCommerce products.', 'wbw-mega-menu' ), 'eicon-products' ),
					'banner' => array( __( 'Menu Banner', 'wbw-mega-menu' ), __( 'A picture with text and a button.', 'wbw-mega-menu' ), 'eicon-image-box' ),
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
		return array( 'off' => array(), 'main' => '#0e7490', 'places' => array(), 'bar' => 0, 'bar_for' => 'all', 'delete_data' => 0 );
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
		foreach ( is_array( $raw['places'] ?? null ) ? $raw['places'] : array() as $loc => $tpl ) {
			if ( is_string( $loc ) && is_scalar( $tpl ) && 'elementor_library' === get_post_type( absint( $tpl ) ) ) {
				$c['places'][ sanitize_text_field( $loc ) ] = absint( $tpl );
			}
		}
		$bar           = is_scalar( $raw['bar'] ?? null ) ? absint( $raw['bar'] ) : 0;
		$c['bar']      = $bar && 'elementor_library' === get_post_type( $bar ) ? $bar : 0;
		$c['bar_for']  = 'home' === ( $raw['bar_for'] ?? '' ) ? 'home' : 'all';
		return $c;
	}
}
