<?php
/**
 * Every setting in one list: it gives the defaults, the checks and the fields of the settings page.
 *
 * @package WBWWishlist
 */

defined( 'ABSPATH' ) || exit;

class WBWWL_Options {

	const OPTION = 'wbwwl_options';
	const PAGE   = 'wbwwl_page'; // Number of the wishlist page.

	private static $cache = null;

	/**
	 * Key => array( tab, kind, default, label, extra ).
	 * Kinds: check, select (choices), number (min, max), color, text (hint: the standard text), css.
	 */
	public static function schema() {
		$locations = array( '' => __( 'Do not add', 'wbw-wishlist' ) ) + get_registered_nav_menus();
		$styles    = array(
			'icon' => __( 'Icon only', 'wbw-wishlist' ),
			'both' => __( 'Icon and text', 'wbw-wishlist' ),
			'text' => __( 'Text only', 'wbw-wishlist' ),
		);
		$columns   = array( 'min' => 1, 'max' => 6 );
		return array(
			'enabled'       => array( 'general', 'check', 1, __( 'Show the wishlist button in my store', 'wbw-wishlist' ) ),
			'cats_only'     => array( 'general', 'check', 0, __( 'Only for categories where I allow it', 'wbw-wishlist' ), array( 'help' => __( 'Edit a product category to show or hide the button for its products. The same choice is on each product, in the Advanced tab.', 'wbw-wishlist' ) ) ),
			'multi'         => array( 'general', 'check', 1, __( 'Customers with an account can have several wishlists', 'wbw-wishlist' ) ),
			'ask'           => array( 'general', 'check', 1, __( 'Ask which wishlist, when a customer has more than one', 'wbw-wishlist' ), array( 'help' => __( 'Off: products go to the first wishlist.', 'wbw-wishlist' ) ) ),
			'again'         => array( 'general', 'select', 'remove', __( 'Click on a saved product', 'wbw-wishlist' ), array( 'choices' => array( 'remove' => __( 'Removes it from the wishlist', 'wbw-wishlist' ), 'open' => __( 'Opens the wishlist', 'wbw-wishlist' ) ) ) ),
			'after'         => array( 'general', 'select', 'stay', __( 'After a product is added', 'wbw-wishlist' ), array( 'choices' => array( 'stay' => __( 'Show a short message', 'wbw-wishlist' ), 'open' => __( 'Open the wishlist', 'wbw-wishlist' ) ) ) ),
			'account'       => array( 'general', 'check', 1, __( 'Add “Wishlist” to the My account menu', 'wbw-wishlist' ) ),
			'menu'          => array( 'general', 'select', '', __( 'Add the wishlist counter to a menu', 'wbw-wishlist' ), array( 'choices' => $locations, 'help' => __( 'For themes with classic menus. Elsewhere use the shortcode [wbw_wishlist_count].', 'wbw-wishlist' ) ) ),
			'max'           => array( 'general', 'number', 200, __( 'Most products in one wishlist', 'wbw-wishlist' ), array( 'min' => 10, 'max' => 2000 ) ),

			'single_place'  => array( 'buttons', 'select', 'after', __( 'Product page', 'wbw-wishlist' ), array( 'choices' => array( 'after' => __( 'Below Add to cart', 'wbw-wishlist' ), 'before' => __( 'Above Add to cart', 'wbw-wishlist' ), 'none' => __( 'Only where I put the shortcode', 'wbw-wishlist' ) ) ) ),
			'single_style'  => array( 'buttons', 'select', 'both', __( 'Product page: show', 'wbw-wishlist' ), array( 'choices' => $styles ) ),
			'loop_place'    => array( 'buttons', 'select', 'right', __( 'Shop, category and other product lists', 'wbw-wishlist' ), array( 'choices' => array( 'right' => __( 'On the picture, right corner', 'wbw-wishlist' ), 'left' => __( 'On the picture, left corner', 'wbw-wishlist' ), 'before' => __( 'Above the cart button', 'wbw-wishlist' ), 'after' => __( 'Below the cart button', 'wbw-wishlist' ), 'none' => __( 'Only where I put the shortcode', 'wbw-wishlist' ) ) ) ),
			'loop_style'    => array( 'buttons', 'select', 'icon', __( 'Product lists: show', 'wbw-wishlist' ), array( 'choices' => $styles ) ),
			'icon'          => array( 'buttons', 'select', 'heart', __( 'Icon', 'wbw-wishlist' ), array( 'choices' => array( 'heart' => __( 'Heart', 'wbw-wishlist' ), 'star' => __( 'Star', 'wbw-wishlist' ), 'bookmark' => __( 'Bookmark', 'wbw-wishlist' ) ) ) ),
			'design'        => array( 'buttons', 'select', 'outline', __( 'Look of the button', 'wbw-wishlist' ), array( 'choices' => array( 'plain' => __( 'Plain', 'wbw-wishlist' ), 'outline' => __( 'With a border', 'wbw-wishlist' ), 'filled' => __( 'Filled', 'wbw-wishlist' ) ) ) ),
			'motion'        => array( 'buttons', 'select', 'pop', __( 'Animation', 'wbw-wishlist' ), array( 'choices' => array( 'none' => __( 'None', 'wbw-wishlist' ), 'pop' => __( 'Pop when added', 'wbw-wishlist' ), 'beat' => __( 'Beat on hover', 'wbw-wishlist' ) ) ) ),
			't_add'         => array( 'buttons', 'text', '', __( 'Text', 'wbw-wishlist' ), array( 'hint' => __( 'Add to wishlist', 'wbw-wishlist' ) ) ),
			't_added'       => array( 'buttons', 'text', '', __( 'Text when saved', 'wbw-wishlist' ), array( 'hint' => __( 'Saved to wishlist', 'wbw-wishlist' ) ) ),
			'size'          => array( 'buttons', 'number', 20, __( 'Icon size (px)', 'wbw-wishlist' ), array( 'min' => 10, 'max' => 60, 'var' => '--wbwwl-i', 'unit' => 'px' ) ),
			'font'          => array( 'buttons', 'number', 15, __( 'Text size (px)', 'wbw-wishlist' ), array( 'min' => 10, 'max' => 30, 'var' => '--wbwwl-f', 'unit' => 'px' ) ),
			'radius'        => array( 'buttons', 'number', 99, __( 'Corners (px)', 'wbw-wishlist' ), array( 'min' => 0, 'max' => 99, 'var' => '--wbwwl-r', 'unit' => 'px' ) ),
			'c_icon'        => array( 'buttons', 'color', '#4b5563', __( 'Icon', 'wbw-wishlist' ), array( 'var' => '--wbwwl-ci' ) ),
			'c_added'       => array( 'buttons', 'color', '#e11d48', __( 'Icon when saved', 'wbw-wishlist' ), array( 'var' => '--wbwwl-ca' ) ),
			'c_text'        => array( 'buttons', 'color', '#1f2937', __( 'Text colour', 'wbw-wishlist' ), array( 'var' => '--wbwwl-ct' ) ),
			'c_bg'          => array( 'buttons', 'color', '#ffffff', __( 'Background', 'wbw-wishlist' ), array( 'var' => '--wbwwl-cb' ) ),
			'c_border'      => array( 'buttons', 'color', '#d1d5db', __( 'Border colour', 'wbw-wishlist' ), array( 'var' => '--wbwwl-cl' ) ),
			'c_hover'       => array( 'buttons', 'color', '#e11d48', __( 'Icon and border on hover', 'wbw-wishlist' ), array( 'var' => '--wbwwl-ch' ) ),

			'layout'        => array( 'page', 'select', 'table', __( 'Layout', 'wbw-wishlist' ), array( 'choices' => self::layouts() ) ),
			'switch'        => array( 'page', 'check', 1, __( 'Shoppers can change the layout', 'wbw-wishlist' ) ),
			'cols'          => array( 'page', 'number', 4, __( 'Grid columns on computers', 'wbw-wishlist' ), $columns + array( 'var' => '--wbwwl-n', 'unit' => '' ) ),
			'cols_t'        => array( 'page', 'number', 3, __( 'Grid columns on tablets', 'wbw-wishlist' ), $columns ),
			'cols_p'        => array( 'page', 'number', 2, __( 'Grid columns on phones', 'wbw-wishlist' ), $columns ),
			'price'         => array( 'page', 'check', 1, __( 'Show the price', 'wbw-wishlist' ) ),
			'drop'          => array( 'page', 'check', 1, __( 'Show how much the price fell since the product was added', 'wbw-wishlist' ) ),
			'stock'         => array( 'page', 'check', 1, __( 'Show the stock status', 'wbw-wishlist' ) ),
			'qty'           => array( 'page', 'check', 1, __( 'Show the quantity', 'wbw-wishlist' ) ),
			'date'          => array( 'page', 'check', 0, __( 'Show the date it was added', 'wbw-wishlist' ) ),
			'cart'          => array( 'page', 'check', 1, __( 'Show Add to cart', 'wbw-wishlist' ) ),
			'cart_all'      => array( 'page', 'check', 1, __( 'Show “Add all to cart”', 'wbw-wishlist' ) ),
			'cart_remove'   => array( 'page', 'check', 0, __( 'Remove a product from the wishlist when it goes to the cart', 'wbw-wishlist' ) ),
			'csv'           => array( 'page', 'check', 1, __( 'Customers can download their wishlist as a CSV file', 'wbw-wishlist' ) ),
			't_empty'       => array( 'page', 'text', '', __( 'Text for an empty wishlist', 'wbw-wishlist' ), array( 'hint' => __( 'Nothing saved yet. Click the heart on a product to keep it here.', 'wbw-wishlist' ) ) ),

			'guest'         => array( 'guests', 'check', 1, __( 'Shoppers without an account can use the wishlist', 'wbw-wishlist' ), array( 'help' => __( 'Off: the button asks them to log in.', 'wbw-wishlist' ) ) ),
			'guest_days'    => array( 'guests', 'number', 30, __( 'Keep a guest wishlist for (days)', 'wbw-wishlist' ), array( 'min' => 1, 'max' => 365, 'help' => __( 'Counted from the last change. After that it is deleted.', 'wbw-wishlist' ) ) ),
			'guest_merge'   => array( 'guests', 'check', 1, __( 'Move the guest wishlist to the account after login or registration', 'wbw-wishlist' ) ),
			'guest_note'    => array( 'guests', 'check', 1, __( 'On the wishlist page, tell guests that an account keeps their wishlist', 'wbw-wishlist' ) ),

			'share'         => array( 'sharing', 'check', 1, __( 'Shoppers can share a wishlist with a link', 'wbw-wishlist' ), array( 'help' => __( 'Every wishlist is private until its owner changes that. Making it private again ends the old link.', 'wbw-wishlist' ) ) ),
			'public'        => array( 'sharing', 'check', 0, __( 'Shoppers can also make a wishlist public', 'wbw-wishlist' ), array( 'help' => __( 'Public wishlists are listed by name where you put [wbw_wishlist_directory], and search engines may show them.', 'wbw-wishlist' ) ) ),
			'n_facebook'    => array( 'sharing', 'check', 1, 'Facebook' ),
			'n_x'           => array( 'sharing', 'check', 1, 'X' ),
			'n_whatsapp'    => array( 'sharing', 'check', 1, 'WhatsApp' ),
			'n_telegram'    => array( 'sharing', 'check', 1, 'Telegram' ),
			'n_pinterest'   => array( 'sharing', 'check', 1, 'Pinterest' ),
			'n_email'       => array( 'sharing', 'check', 1, __( 'Email', 'wbw-wishlist' ) ),

			'm_price'       => array( 'notify', 'check', 1, __( 'Offer price-drop emails', 'wbw-wishlist' ), array( 'help' => __( 'Emails go only to customers with an account who tick the box on their wishlist page. Each email has a link to stop them.', 'wbw-wishlist' ) ) ),
			'm_percent'     => array( 'notify', 'number', 5, __( 'Smallest price drop (%)', 'wbw-wishlist' ), array( 'min' => 1, 'max' => 90 ) ),
			'm_stock'       => array( 'notify', 'check', 1, __( 'Offer back-in-stock emails', 'wbw-wishlist' ) ),
			'm_promo'       => array( 'notify', 'check', 1, __( 'Offer emails with offers for saved products', 'wbw-wishlist' ), array( 'help' => __( 'You write and send these below.', 'wbw-wishlist' ) ) ),
			'm_hours'       => array( 'notify', 'number', 24, __( 'At least this many hours between two alert emails to one customer', 'wbw-wishlist' ), array( 'min' => 1, 'max' => 720, 'help' => __( 'News is collected in one email. Prices and stock are checked once an hour.', 'wbw-wishlist' ) ) ),
			't_subject'     => array( 'notify', 'text', '', __( 'Subject of alert emails', 'wbw-wishlist' ), array( 'hint' => __( 'News about your wishlist', 'wbw-wishlist' ) ) ),

			'stats'         => array( 'analytics', 'check', 1, __( 'Count how often products are saved, removed and put in the cart', 'wbw-wishlist' ), array( 'help' => __( 'Daily totals per product, without names or addresses.', 'wbw-wishlist' ) ) ),

			'css'           => array( 'advanced', 'css', '', __( 'Additional CSS', 'wbw-wishlist' ) ),
			'delete_data'   => array( 'advanced', 'check', 0, __( 'When the plugin is deleted, also delete all wishlists, statistics, settings and the license key', 'wbw-wishlist' ) ),
		);
	}

	public static function layouts() {
		return array(
			'table'   => __( 'Table', 'wbw-wishlist' ),
			'grid'    => __( 'Grid', 'wbw-wishlist' ),
			'compact' => __( 'Compact list', 'wbw-wishlist' ),
		);
	}

	public static function defaults() {
		return array_map(
			static function ( $f ) {
				return $f[2];
			},
			self::schema()
		);
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			$defaults    = self::defaults();
			self::$cache = array_intersect_key( ( is_array( $saved ) ? $saved : array() ) + $defaults, $defaults );
		}
		return self::$cache;
	}

	public static function get( $key ) {
		return self::all()[ $key ];
	}

	/** The owner's text, or the standard one in the language of the page. */
	public static function text( $key ) {
		$own = self::get( $key );
		return '' !== $own ? $own : self::schema()[ $key ][4]['hint'];
	}

	public static function flush() {
		self::$cache = null;
	}

	public static function page_id() {
		return (int) apply_filters( 'wbwwl_page_id', absint( get_option( self::PAGE ) ) );
	}

	public static function page_url() {
		$id = self::page_id();
		return $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : wc_get_page_permalink( 'shop' );
	}

	/** Checks every value. Used for the form, for imports and for anything else that saves the option. */
	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$out = array();
		foreach ( self::schema() as $key => $f ) {
			$extra = isset( $f[4] ) ? $f[4] : array();
			$v     = isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? $in[ $key ] : null;
			switch ( $f[1] ) {
				case 'check':
					$out[ $key ] = empty( $v ) ? 0 : 1;
					break;
				case 'number':
					$out[ $key ] = is_numeric( $v ) ? min( $extra['max'], max( $extra['min'], (int) round( (float) $v ) ) ) : $f[2];
					break;
				case 'select':
					$out[ $key ] = null !== $v && isset( $extra['choices'][ $v ] ) ? (string) $v : $f[2];
					break;
				case 'color':
					$c           = null === $v ? '' : sanitize_hex_color( trim( (string) $v ) );
					$out[ $key ] = $c ? $c : $f[2];
					break;
				case 'text':
					$out[ $key ] = null === $v ? '' : sanitize_text_field( (string) $v );
					break;
				case 'css':
					// No tags, so the text cannot leave the style element.
					$out[ $key ] = null === $v ? '' : trim( str_replace( '<', '', wp_strip_all_tags( (string) $v ) ) );
					break;
			}
		}
		self::flush();
		return $out;
	}

	/** The CSS variables, grid columns for tablets and phones, and the owner's own CSS. */
	public static function css() {
		$o   = self::all();
		$css = '';
		foreach ( self::schema() as $key => $f ) {
			if ( isset( $f[4]['var'] ) ) {
				$css .= $f[4]['var'] . ':' . $o[ $key ] . ( isset( $f[4]['unit'] ) ? $f[4]['unit'] : '' ) . ';';
			}
		}
		return ':root{' . $css . '}@media(max-width:1024px){:root{--wbwwl-n:' . $o['cols_t'] . '}}@media(max-width:767px){:root{--wbwwl-n:' . $o['cols_p'] . '}}' . $o['css'];
	}
}
