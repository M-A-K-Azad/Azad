<?php
/**
 * The list of badges: what a badge can hold, the checks, the ready designs, and how one is drawn.
 *
 * @package WBWProductBadges
 */

defined( 'ABSPATH' ) || exit;

class WBWPB_Badges {

	const OPTION = 'wbwpb_badges';

	private static $cache = null;

	public static function kinds() {
		return array(
			'sale'     => __( 'The product is on sale', 'wbw-product-badges' ),
			'new'      => __( 'The product is new', 'wbw-product-badges' ),
			'featured' => __( 'The product is featured', 'wbw-product-badges' ),
			'soldout'  => __( 'The product is out of stock', 'wbw-product-badges' ),
			'low'      => __( 'Only a few are left', 'wbw-product-badges' ),
			'popular'  => __( 'The product sells well', 'wbw-product-badges' ),
			'any'      => __( 'Always, for the products chosen under Rules', 'wbw-product-badges' ),
		);
	}

	/** The standard text of a badge without its own text, in the language of the page. */
	public static function hints() {
		return array(
			'sale'     => __( 'Sale', 'wbw-product-badges' ),
			'new'      => __( 'New', 'wbw-product-badges' ),
			'featured' => __( 'Featured', 'wbw-product-badges' ),
			'soldout'  => __( 'Sold out', 'wbw-product-badges' ),
			'low'      => __( 'Only {stock} left', 'wbw-product-badges' ),
			'popular'  => __( 'Best seller', 'wbw-product-badges' ),
			'any'      => __( 'Our choice', 'wbw-product-badges' ),
		);
	}

	public static function places() {
		return array(
			'tl' => __( 'Top left', 'wbw-product-badges' ),
			'tc' => __( 'Top middle', 'wbw-product-badges' ),
			'tr' => __( 'Top right', 'wbw-product-badges' ),
			'cc' => __( 'Middle', 'wbw-product-badges' ),
			'bl' => __( 'Bottom left', 'wbw-product-badges' ),
			'bc' => __( 'Bottom middle', 'wbw-product-badges' ),
			'br' => __( 'Bottom right', 'wbw-product-badges' ),
		);
	}

	public static function groups() {
		return array(
			'what'  => __( 'Text and occasion', 'wbw-product-badges' ),
			'look'  => __( 'Shape and colours', 'wbw-product-badges' ),
			'type'  => __( 'Letters', 'wbw-product-badges' ),
			'place' => __( 'Position and size', 'wbw-product-badges' ),
			'move'  => __( 'Animation', 'wbw-product-badges' ),
			'rules' => __( 'Rules', 'wbw-product-badges' ),
			'time'  => __( 'Dates', 'wbw-product-badges' ),
		);
	}

	/**
	 * Key => array( group, kind, default, label, extra ).
	 * Kinds: text, select (choices), number (min, max), price (may be empty), color (may be empty when the default is), check, image, date, terms (tax), products.
	 * var and unit: the CSS variable of the value. if: shown in the designer only for these values of another field.
	 */
	public static function schema() {
		$px  = array( 'unit' => 'px' );
		$txt = array( 'if' => 'look=text' );
		$box = array( 'if' => 'shape=square|round|pill|flag|arrow' );
		return array(
			'name'      => array( 'what', 'text', '', __( 'Name in your list', 'wbw-product-badges' ) ),
			'when'      => array( 'what', 'select', 'any', __( 'Show it when', 'wbw-product-badges' ), array( 'choices' => self::kinds() ) ),
			'new_days'  => array( 'what', 'number', 14, __( 'New for how many days', 'wbw-product-badges' ), array( 'min' => 1, 'max' => 730, 'if' => 'when=new' ) ),
			'low_at'    => array( 'what', 'number', 5, __( 'This number or fewer in stock', 'wbw-product-badges' ), array( 'min' => 0, 'max' => 9999, 'if' => 'when=low', 'help' => __( '0 uses the low stock number of WooCommerce. Needs a stock quantity on the product.', 'wbw-product-badges' ) ) ),
			'pop_min'   => array( 'what', 'number', 10, __( 'Sold at least', 'wbw-product-badges' ), array( 'min' => 1, 'max' => 1000000, 'if' => 'when=popular' ) ),
			'pop_days'  => array( 'what', 'number', 30, __( 'In the last days', 'wbw-product-badges' ), array( 'min' => 0, 'max' => 730, 'if' => 'when=popular', 'help' => __( '0 counts all sales. Paid orders are counted, once an hour.', 'wbw-product-badges' ) ) ),
			'look'      => array( 'what', 'select', 'text', __( 'The badge is', 'wbw-product-badges' ), array( 'choices' => array( 'text' => __( 'Text', 'wbw-product-badges' ), 'image' => __( 'A picture', 'wbw-product-badges' ) ) ) ),
			'text'      => array( 'what', 'text', '', __( 'Text', 'wbw-product-badges' ), array( 'help' => __( '{percent} and {amount} give the real discount, {upto} writes “Up to” when variations differ, {stock} the number left, {sold} the number sold, {price} the price now.', 'wbw-product-badges' ) ) ),
			'image'     => array( 'what', 'image', 0, __( 'Picture', 'wbw-product-badges' ), array( 'if' => 'look=image', 'help' => __( 'The text above is read out by screen readers.', 'wbw-product-badges' ) ) ),
			'image_w'   => array( 'what', 'number', 70, __( 'Width of the picture (px)', 'wbw-product-badges' ), array( 'min' => 16, 'max' => 400, 'var' => '--wb-iw', 'if' => 'look=image' ) + $px ),

			'shape'     => array( 'look', 'select', 'round', __( 'Shape', 'wbw-product-badges' ), array( 'choices' => array( 'square' => __( 'Square', 'wbw-product-badges' ), 'round' => __( 'Rounded', 'wbw-product-badges' ), 'pill' => __( 'Pill', 'wbw-product-badges' ), 'circle' => __( 'Circle', 'wbw-product-badges' ), 'ribbon' => __( 'Ribbon across the corner', 'wbw-product-badges' ), 'flag' => __( 'Flag', 'wbw-product-badges' ), 'arrow' => __( 'Arrow', 'wbw-product-badges' ), 'burst' => __( 'Star', 'wbw-product-badges' ) ) ) + $txt ),
			'bg'        => array( 'look', 'color', '#b91c1c', __( 'Background', 'wbw-product-badges' ), array( 'var' => '--wb-bg' ) + $txt ),
			'bg2'       => array( 'look', 'color', '', __( 'Second colour', 'wbw-product-badges' ), array( 'var' => '--wb-bg2', 'help' => __( 'The background goes over into this colour. Empty: one colour.', 'wbw-product-badges' ) ) + $txt ),
			'color'     => array( 'look', 'color', '#ffffff', __( 'Text', 'wbw-product-badges' ), array( 'var' => '--wb-c' ) + $txt ),
			'line'      => array( 'look', 'number', 0, __( 'Border (px)', 'wbw-product-badges' ), array( 'min' => 0, 'max' => 8, 'var' => '--wb-l', 'if' => 'shape=square|round|pill|circle' ) + $px ),
			'line_c'    => array( 'look', 'color', '#ffffff', __( 'Colour of the border', 'wbw-product-badges' ), array( 'var' => '--wb-lc', 'if' => 'shape=square|round|pill|circle' ) ),
			'radius'    => array( 'look', 'number', 6, __( 'Corners (px)', 'wbw-product-badges' ), array( 'min' => 0, 'max' => 60, 'var' => '--wb-r', 'if' => 'shape=round' ) + $px ),
			'shadow'    => array( 'look', 'check', 0, __( 'Shadow', 'wbw-product-badges' ) ),
			'opacity'   => array( 'look', 'number', 100, __( 'Strength (%)', 'wbw-product-badges' ), array( 'min' => 20, 'max' => 100, 'var' => '--wb-o', 'unit' => '%' ) ),

			'size'      => array( 'type', 'number', 14, __( 'Size (px)', 'wbw-product-badges' ), array( 'min' => 9, 'max' => 60, 'var' => '--wb-f' ) + $px + $txt ),
			'weight'    => array( 'type', 'select', '700', __( 'Weight', 'wbw-product-badges' ), array( 'choices' => array( '400' => __( 'Normal', 'wbw-product-badges' ), '600' => __( 'Half bold', 'wbw-product-badges' ), '700' => __( 'Bold', 'wbw-product-badges' ), '900' => __( 'Extra bold', 'wbw-product-badges' ) ), 'var' => '--wb-w' ) + $txt ),
			'font'      => array( 'type', 'select', 'inherit', __( 'Font', 'wbw-product-badges' ), array( 'choices' => array( 'inherit' => __( 'As in your theme', 'wbw-product-badges' ), 'system-ui,sans-serif' => __( 'Plain', 'wbw-product-badges' ), 'Georgia,serif' => __( 'Classic, with serifs', 'wbw-product-badges' ), 'Impact,Haettenschweiler,sans-serif' => __( 'Narrow poster letters', 'wbw-product-badges' ), 'ui-monospace,Menlo,monospace' => __( 'Typewriter', 'wbw-product-badges' ) ), 'var' => '--wb-ff' ) + $txt ),
			'upper'     => array( 'type', 'check', 0, __( 'Capital letters', 'wbw-product-badges' ), $txt ),
			'italic'    => array( 'type', 'check', 0, __( 'Italic', 'wbw-product-badges' ), $txt ),
			'spacing'   => array( 'type', 'number', 0, __( 'Space between letters (px)', 'wbw-product-badges' ), array( 'min' => 0, 'max' => 10, 'var' => '--wb-ls' ) + $px + $txt ),

			'place'     => array( 'place', 'select', 'tl', __( 'Place on the picture', 'wbw-product-badges' ), array( 'choices' => self::places(), 'help' => __( 'Or drag the badge in the preview.', 'wbw-product-badges' ) ) ),
			'x'         => array( 'place', 'number', 10, __( 'From the side (px)', 'wbw-product-badges' ), array( 'min' => -40, 'max' => 200, 'var' => '--wb-x' ) + $px ),
			'y'         => array( 'place', 'number', 10, __( 'From the top or bottom (px)', 'wbw-product-badges' ), array( 'min' => -40, 'max' => 200, 'var' => '--wb-y' ) + $px ),
			'pad_x'     => array( 'place', 'number', 11, __( 'Space inside, left and right (px)', 'wbw-product-badges' ), array( 'min' => 0, 'max' => 60, 'var' => '--wb-px' ) + $px + $box ),
			'pad_y'     => array( 'place', 'number', 5, __( 'Space inside, top and bottom (px)', 'wbw-product-badges' ), array( 'min' => 0, 'max' => 40, 'var' => '--wb-py' ) + $px + array( 'if' => 'shape=square|round|pill|flag|arrow|ribbon' ) ),
			'dia'       => array( 'place', 'number', 64, __( 'Size of the circle, star or ribbon (px)', 'wbw-product-badges' ), array( 'min' => 30, 'max' => 260, 'var' => '--wb-d', 'if' => 'shape=circle|burst|ribbon' ) + $px ),
			'turn'      => array( 'place', 'number', 0, __( 'Turn (degrees)', 'wbw-product-badges' ), array( 'min' => -180, 'max' => 180, 'var' => '--wb-t', 'unit' => 'deg' ) ),
			'm_hide'    => array( 'place', 'check', 0, __( 'Not on phones', 'wbw-product-badges' ) ),

			'anim'      => array( 'move', 'select', 'none', __( 'Animation', 'wbw-product-badges' ), array( 'choices' => array( 'none' => __( 'None', 'wbw-product-badges' ), 'pulse' => __( 'Pulse', 'wbw-product-badges' ), 'bounce' => __( 'Bounce', 'wbw-product-badges' ), 'shake' => __( 'Shake', 'wbw-product-badges' ), 'swing' => __( 'Swing', 'wbw-product-badges' ), 'shine' => __( 'Shine', 'wbw-product-badges' ), 'fade' => __( 'Fade in', 'wbw-product-badges' ) ) ) ),
			'anim_on'   => array( 'move', 'select', 'hover', __( 'It moves', 'wbw-product-badges' ), array( 'choices' => array( 'hover' => __( 'When the mouse is on the product', 'wbw-product-badges' ), 'always' => __( 'All the time', 'wbw-product-badges' ) ), 'if' => 'anim=pulse|bounce|shake|swing|shine', 'help' => __( 'Visitors who prefer less motion on their device see none.', 'wbw-product-badges' ) ) ),
			'anim_s'    => array( 'move', 'number', 20, __( 'Length of one round (tenths of a second)', 'wbw-product-badges' ), array( 'min' => 3, 'max' => 100, 'if' => 'anim=pulse|bounce|shake|swing|shine|fade' ) ),

			'cats'      => array( 'rules', 'terms', array(), __( 'Only in these categories', 'wbw-product-badges' ), array( 'tax' => 'product_cat', 'help' => __( 'Their subcategories are included. Empty: all products.', 'wbw-product-badges' ) ) ),
			'cats_not'  => array( 'rules', 'terms', array(), __( 'Not in these categories', 'wbw-product-badges' ), array( 'tax' => 'product_cat' ) ),
			'tags'      => array( 'rules', 'terms', array(), __( 'Only with these tags', 'wbw-product-badges' ), array( 'tax' => 'product_tag' ) ),
			'ids'       => array( 'rules', 'products', array(), __( 'Only these products', 'wbw-product-badges' ) ),
			'ids_not'   => array( 'rules', 'products', array(), __( 'Not on these products', 'wbw-product-badges' ) ),
			'price_min' => array( 'rules', 'price', '', __( 'Price from', 'wbw-product-badges' ) ),
			'price_max' => array( 'rules', 'price', '', __( 'Price up to', 'wbw-product-badges' ) ),
			'off_min'   => array( 'rules', 'number', 0, __( 'Discount of at least (%)', 'wbw-product-badges' ), array( 'min' => 0, 'max' => 99, 'help' => __( '0: no matter.', 'wbw-product-badges' ) ) ),
			'stock_min' => array( 'rules', 'price', '', __( 'In stock from', 'wbw-product-badges' ) ),
			'stock_max' => array( 'rules', 'price', '', __( 'In stock up to', 'wbw-product-badges' ), array( 'help' => __( 'For products with a stock quantity.', 'wbw-product-badges' ) ) ),
			'sold_no'   => array( 'rules', 'check', 0, __( 'Not when the product is out of stock', 'wbw-product-badges' ) ),
			'who'       => array( 'rules', 'select', 'all', __( 'Show it to', 'wbw-product-badges' ), array( 'choices' => array( 'all' => __( 'Everybody', 'wbw-product-badges' ), 'in' => __( 'Customers who are logged in', 'wbw-product-badges' ), 'out' => __( 'Visitors who are not logged in', 'wbw-product-badges' ) ) ) ),
			'where'     => array( 'rules', 'select', 'all', __( 'Show it in', 'wbw-product-badges' ), array( 'choices' => array( 'all' => __( 'Lists and product pages', 'wbw-product-badges' ), 'lists' => __( 'Lists only', 'wbw-product-badges' ), 'single' => __( 'Product pages only', 'wbw-product-badges' ) ) ) ),
			'alone'     => array( 'rules', 'check', 0, __( 'Show no other badges beside this one', 'wbw-product-badges' ) ),

			'from'      => array( 'time', 'date', '', __( 'From', 'wbw-product-badges' ) ),
			'till'      => array( 'time', 'date', '', __( 'Until', 'wbw-product-badges' ), array( 'help' => __( 'In the time zone of your website. Empty: no limit.', 'wbw-product-badges' ) ) ),
		);
	}

	public static function defaults() {
		return array( 'id' => '', 'on' => 1 ) + array_map(
			static function ( $f ) {
				return $f[2];
			},
			self::schema()
		);
	}

	/** Ready designs. Each is a badge with only the values that differ from the standard. */
	public static function designs() {
		return array(
			'percent'  => array( 'name' => __( 'Discount in percent', 'wbw-product-badges' ), 'when' => 'sale', 'text' => '-{percent}%', 'sold_no' => 1 ),
			'saving'   => array( 'name' => __( 'Discount in money', 'wbw-product-badges' ), 'when' => 'sale', 'text' => __( 'Save {amount}', 'wbw-product-badges' ), 'shape' => 'flag', 'bg' => '#9a3412', 'x' => 0, 'sold_no' => 1 ),
			'sale'     => array( 'name' => __( 'Sale', 'wbw-product-badges' ), 'when' => 'sale', 'shape' => 'pill', 'bg' => '#be123c', 'sold_no' => 1 ),
			'star'     => array( 'name' => __( 'Discount star', 'wbw-product-badges' ), 'when' => 'sale', 'text' => '-{percent}%', 'shape' => 'burst', 'bg' => '#facc15', 'color' => '#111827', 'dia' => 78, 'size' => 17, 'weight' => '900', 'turn' => -12, 'sold_no' => 1 ),
			'new'      => array( 'name' => __( 'New', 'wbw-product-badges' ), 'when' => 'new', 'bg' => '#0f766e' ),
			'ribbon'   => array( 'name' => __( 'New, as a ribbon', 'wbw-product-badges' ), 'when' => 'new', 'shape' => 'ribbon', 'bg' => '#1d4ed8', 'place' => 'tr', 'dia' => 96, 'upper' => 1, 'spacing' => 1 ),
			'featured' => array( 'name' => __( 'Featured', 'wbw-product-badges' ), 'when' => 'featured', 'shape' => 'arrow', 'bg' => '#4338ca', 'x' => 0 ),
			'low'      => array( 'name' => __( 'Low stock', 'wbw-product-badges' ), 'when' => 'low', 'bg' => '#fef3c7', 'color' => '#78350f', 'place' => 'bl', 'size' => 13 ),
			'soldout'  => array( 'name' => __( 'Sold out', 'wbw-product-badges' ), 'when' => 'soldout', 'shape' => 'square', 'bg' => '#111827', 'place' => 'cc', 'pad_x' => 18, 'pad_y' => 9, 'opacity' => 90, 'alone' => 1 ),
			'best'     => array( 'name' => __( 'Best seller', 'wbw-product-badges' ), 'when' => 'popular', 'shape' => 'pill', 'bg' => '#7c2d12', 'bg2' => '#b45309' ),
			'round'    => array( 'name' => __( 'Your own circle', 'wbw-product-badges' ), 'text' => __( 'Hand made', 'wbw-product-badges' ), 'shape' => 'circle', 'bg' => '#ffffff', 'color' => '#111827', 'line' => 2, 'line_c' => '#111827', 'dia' => 72, 'size' => 13 ),
			'offer'    => array( 'name' => __( 'Offer with dates', 'wbw-product-badges' ), 'text' => __( 'Weekend offer', 'wbw-product-badges' ), 'shape' => 'pill', 'bg' => '#be185d', 'bg2' => '#6d28d9', 'place' => 'bc', 'anim' => 'shine', 'anim_on' => 'always', 'anim_s' => 30 ),
		);
	}

	/** The badges of a new store. */
	private static function first() {
		$out = array();
		foreach ( array( 'soldout' => 1, 'percent' => 1, 'new' => 1, 'low' => 1, 'featured' => 0, 'best' => 0 ) as $id => $on ) {
			$out[] = array( 'id' => $id, 'on' => $on ) + self::designs()[ $id ] + self::defaults();
		}
		return $out;
	}

	/** @return array{badges:array,designs:array} The owner's badges in order, and the owner's saved designs. */
	public static function data() {
		if ( null === self::$cache ) {
			$saved = get_option( self::OPTION, null );
			$full  = static function ( $b ) {
				return array_intersect_key( $b + self::defaults(), self::defaults() );
			};
			self::$cache = is_array( $saved ) && isset( $saved['badges'], $saved['designs'] )
				? array( 'badges' => array_map( $full, array_filter( $saved['badges'], 'is_array' ) ), 'designs' => array_map( $full, array_filter( $saved['designs'], 'is_array' ) ) )
				: array( 'badges' => self::first(), 'designs' => array() );
		}
		return self::$cache;
	}

	public static function all() {
		return self::data()['badges'];
	}

	public static function flush() {
		self::$cache = null;
	}

	/* ------------------------------------------------------------ checks */

	/** For the form (a JSON text), for imports and for anything else that saves the option. */
	public static function sanitize( $in ) {
		if ( is_string( $in ) ) {
			$in = json_decode( $in, true );
		}
		if ( ! is_array( $in ) || ! isset( $in['badges'] ) || ! is_array( $in['badges'] ) ) {
			return self::data(); // A broken request must not delete the badges.
		}
		$out = array( 'badges' => array(), 'designs' => array() );
		foreach ( array( 'badges' => 100, 'designs' => 50 ) as $list => $most ) {
			$ids = array();
			foreach ( array_slice( isset( $in[ $list ] ) && is_array( $in[ $list ] ) ? array_values( $in[ $list ] ) : array(), 0, $most ) as $b ) {
				if ( is_array( $b ) ) {
					$b  = self::clean( $b );
					$id = $b['id'];
					while ( '' === $id || isset( $ids[ $id ] ) ) {
						$id = 'b' . strtolower( wp_generate_password( 8, false ) );
					}
					$ids[ $id ]     = 1;
					$b['id']        = $id;
					$out[ $list ][] = $b;
				}
			}
		}
		self::flush();
		return $out;
	}

	public static function date( $v ) {
		$v = is_string( $v ) ? substr( $v, 0, 16 ) : '';
		$d = DateTime::createFromFormat( '!Y-m-d\TH:i', $v );
		return $d && $d->format( 'Y-m-d\TH:i' ) === $v ? $v : '';
	}

	public static function clean( $in ) {
		$out = array( 'id' => isset( $in['id'] ) && is_scalar( $in['id'] ) ? substr( sanitize_key( $in['id'] ), 0, 20 ) : '', 'on' => empty( $in['on'] ) ? 0 : 1 );
		foreach ( self::schema() as $key => $f ) {
			$extra = isset( $f[4] ) ? $f[4] : array();
			$v     = isset( $in[ $key ] ) ? $in[ $key ] : null;
			if ( 'terms' === $f[1] || 'products' === $f[1] ) {
				$out[ $key ] = array_values( array_unique( array_filter( array_map( 'absint', array_filter( (array) $v, 'is_scalar' ) ) ) ) );
				continue;
			}
			$v = is_scalar( $v ) ? $v : null;
			switch ( $f[1] ) {
				case 'check':
					$out[ $key ] = empty( $v ) ? 0 : 1;
					break;
				case 'number':
					$out[ $key ] = is_numeric( $v ) ? min( $extra['max'], max( $extra['min'], (int) round( (float) $v ) ) ) : $f[2];
					break;
				case 'price':
					$out[ $key ] = is_numeric( $v ) && $v >= 0 ? (string) (float) $v : '';
					break;
				case 'select':
					$out[ $key ] = null !== $v && isset( $extra['choices'][ $v ] ) ? (string) $v : $f[2];
					break;
				case 'color':
					$c           = null === $v ? '' : sanitize_hex_color( trim( (string) $v ) );
					$out[ $key ] = $c ? $c : $f[2];
					break;
				case 'image':
					$out[ $key ] = null !== $v && wp_attachment_is_image( absint( $v ) ) ? absint( $v ) : 0;
					break;
				case 'date':
					$out[ $key ] = self::date( $v );
					break;
				default:
					// sanitize_text_field() would remove "%20"-like parts, such as in "-{percent}%off".
					$out[ $key ] = null === $v ? '' : mb_substr( trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $v ) ) ), 0, 120 );
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------ drawing */

	/** Key => array( CSS variable, unit ), shared with the designer. */
	public static function vars() {
		static $vars = null;
		if ( null === $vars ) {
			$vars = array();
			foreach ( self::schema() as $key => $f ) {
				if ( isset( $f[4]['var'] ) ) {
					$vars[ $key ] = array( $f[4]['var'], isset( $f[4]['unit'] ) ? $f[4]['unit'] : '' );
				}
			}
		}
		return $vars;
	}

	/** The designer draws the same markup in assets/admin.js. */
	public static function html( $b, $text, $attr = '' ) {
		$css = '';
		foreach ( self::vars() as $key => $v ) {
			if ( '' !== $b[ $key ] ) {
				$css .= $v[0] . ':' . $b[ $key ] . $v[1] . ';';
			}
		}
		$css  .= '--wb-s:' . ( $b['anim_s'] / 10 ) . 's';
		$src   = 'image' === $b['look'] && $b['image'] ? wp_get_attachment_image_src( $b['image'], 'medium' ) : false;
		$class = 'wbwpb-b wbwpb-s-' . ( $src ? 'image' : $b['shape'] ) . ' wbwpb-a-' . $b['anim'] . ' wbwpb-on-' . ( 'fade' === $b['anim'] ? 'always' : $b['anim_on'] );
		foreach ( array( 'shadow', 'upper', 'italic', 'm_hide' ) as $key ) {
			$class .= $b[ $key ] ? ' wbwpb-' . $key : '';
		}
		return '<span class="' . esc_attr( $class ) . '" style="' . esc_attr( $css ) . '"' . $attr . '><span class="wbwpb-i">'
			. ( $src ? '<img src="' . esc_url( $src[0] ) . '" width="' . (int) $src[1] . '" height="' . (int) $src[2] . '" alt="' . esc_attr( $text ) . '">' : '<span class="wbwpb-x">' . esc_html( $text ) . '</span>' ) . '</span></span>';
	}
}
