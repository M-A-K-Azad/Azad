<?php
/**
 * Every setting in one list: it gives the defaults, the checks and the fields of the settings page.
 *
 * @package WBWQuickView
 */

defined( 'ABSPATH' ) || exit;

class WBWQV_Options {

	const OPTION = 'wbwqv_options';

	private static $cache = null;

	/**
	 * Key => array( tab, kind, default, label, extra ).
	 * Kinds: check, select (choices), number (min, max), color (may be empty when the default is), text (hint: the standard text), image, css.
	 */
	public static function schema() {
		$px     = array( 'unit' => 'px' );
		$styles = array(
			'icon' => __( 'Icon only', 'wbw-quick-view' ),
			'both' => __( 'Icon and text', 'wbw-quick-view' ),
			'text' => __( 'Text only', 'wbw-quick-view' ),
		);
		$theme  = array( 'help' => __( 'Empty: as in your theme.', 'wbw-quick-view' ) );
		return array(
			'enabled'     => array( 'general', 'check', 1, __( 'Show the quick view button in my store', 'wbw-quick-view' ) ),
			'on_shop'     => array( 'general', 'check', 1, __( 'On the shop page', 'wbw-quick-view' ) ),
			'on_cats'     => array( 'general', 'check', 1, __( 'On category, tag and brand pages', 'wbw-quick-view' ) ),
			'on_search'   => array( 'general', 'check', 1, __( 'In search results', 'wbw-quick-view' ) ),
			'on_product'  => array( 'general', 'check', 1, __( 'In related products and upsells on product pages', 'wbw-quick-view' ) ),
			'on_other'    => array( 'general', 'check', 1, __( 'In product lists on all other pages, such as the home page', 'wbw-quick-view' ) ),
			'cats_only'   => array( 'general', 'check', 0, __( 'Only for categories where I allow it', 'wbw-quick-view' ), array( 'help' => __( 'Edit a product category to show or hide the button for its products. The same choice is on each product, in the Advanced tab.', 'wbw-quick-view' ) ) ),
			'hide_sold'   => array( 'general', 'check', 0, __( 'Not for products that are out of stock', 'wbw-quick-view' ) ),
			'who'         => array( 'general', 'select', 'all', __( 'Show it to', 'wbw-quick-view' ), array( 'choices' => array( 'all' => __( 'Everybody', 'wbw-quick-view' ), 'in' => __( 'Customers who are logged in', 'wbw-quick-view' ), 'out' => __( 'Visitors who are not logged in', 'wbw-quick-view' ) ) ) ),
			'nav'         => array( 'general', 'check', 1, __( 'Next and previous product', 'wbw-quick-view' ), array( 'help' => __( 'Goes through the products of the page, also with the arrow keys.', 'wbw-quick-view' ) ) ),
			'pic_click'   => array( 'general', 'check', 0, __( 'A click on the product picture opens the popup too', 'wbw-quick-view' ) ),
			'ajax'        => array( 'general', 'check', 1, __( 'Add to cart without leaving the popup', 'wbw-quick-view' ) ),
			'after'       => array( 'general', 'select', 'stay', __( 'After a product is added', 'wbw-quick-view' ), array( 'choices' => array( 'stay' => __( 'Show a message in the popup', 'wbw-quick-view' ), 'close' => __( 'Close the popup', 'wbw-quick-view' ), 'cart' => __( 'Go to the cart', 'wbw-quick-view' ), 'checkout' => __( 'Go to the checkout', 'wbw-quick-view' ) ) ) ),

			'place'       => array( 'button', 'select', 'bottom', __( 'Place', 'wbw-quick-view' ), array( 'choices' => array( 'bottom' => __( 'On the picture, at the bottom', 'wbw-quick-view' ), 'center' => __( 'On the picture, in the middle', 'wbw-quick-view' ), 'right' => __( 'On the picture, right corner', 'wbw-quick-view' ), 'left' => __( 'On the picture, left corner', 'wbw-quick-view' ), 'before' => __( 'Above the cart button', 'wbw-quick-view' ), 'after' => __( 'Below the cart button', 'wbw-quick-view' ), 'none' => __( 'Only where I put the shortcode', 'wbw-quick-view' ) ) ) ),
			'reveal'      => array( 'button', 'select', 'hover', __( 'On the picture, show it', 'wbw-quick-view' ), array( 'choices' => array( 'hover' => __( 'When the mouse is on the product', 'wbw-quick-view' ), 'always' => __( 'Always', 'wbw-quick-view' ) ), 'help' => __( 'Touch screens have no mouse, so there it always shows.', 'wbw-quick-view' ) ) ),
			'style'       => array( 'button', 'select', 'both', __( 'Show', 'wbw-quick-view' ), array( 'choices' => $styles ) ),
			'icon'        => array( 'button', 'select', 'eye', __( 'Icon', 'wbw-quick-view' ), array( 'choices' => array( 'eye' => __( 'Eye', 'wbw-quick-view' ), 'search' => __( 'Magnifier', 'wbw-quick-view' ), 'expand' => __( 'Arrows', 'wbw-quick-view' ), 'plus' => __( 'Plus', 'wbw-quick-view' ), 'bag' => __( 'Bag', 'wbw-quick-view' ) ) ) ),
			'icon_img'    => array( 'button', 'image', 0, __( 'Your own icon', 'wbw-quick-view' ), array( 'help' => __( 'A small square picture. It takes the place of the icon above.', 'wbw-quick-view' ) ) ),
			't_button'    => array( 'button', 'text', '', __( 'Text', 'wbw-quick-view' ), array( 'hint' => __( 'Quick view', 'wbw-quick-view' ) ) ),
			'size'        => array( 'button', 'number', 18, __( 'Icon size (px)', 'wbw-quick-view' ), array( 'min' => 10, 'max' => 60, 'var' => '--wbwqv-i' ) + $px ),
			'font'        => array( 'button', 'number', 14, __( 'Text size (px)', 'wbw-quick-view' ), array( 'min' => 10, 'max' => 30, 'var' => '--wbwqv-f' ) + $px ),
			'radius'      => array( 'button', 'number', 99, __( 'Corners (px)', 'wbw-quick-view' ), array( 'min' => 0, 'max' => 99, 'var' => '--wbwqv-r' ) + $px ),
			'c_bg'        => array( 'button', 'color', '#ffffff', __( 'Background', 'wbw-quick-view' ), array( 'var' => '--wbwqv-cb' ) ),
			'c_text'      => array( 'button', 'color', '#111827', __( 'Icon and text', 'wbw-quick-view' ), array( 'var' => '--wbwqv-ct' ) ),
			'c_border'    => array( 'button', 'color', '#d1d5db', __( 'Border', 'wbw-quick-view' ), array( 'var' => '--wbwqv-cl' ) ),
			'c_bg_h'      => array( 'button', 'color', '#111827', __( 'Background on hover', 'wbw-quick-view' ), array( 'var' => '--wbwqv-hb' ) ),
			'c_text_h'    => array( 'button', 'color', '#ffffff', __( 'Icon and text on hover', 'wbw-quick-view' ), array( 'var' => '--wbwqv-ht' ) ),

			'layout'      => array( 'popup', 'select', 'left', __( 'Layout', 'wbw-quick-view' ), array( 'choices' => array( 'left' => __( 'Picture on the left', 'wbw-quick-view' ), 'right' => __( 'Picture on the right', 'wbw-quick-view' ), 'top' => __( 'Picture on top', 'wbw-quick-view' ), 'side' => __( 'Panel at the side of the screen', 'wbw-quick-view' ), 'full' => __( 'Full screen', 'wbw-quick-view' ) ) ) ),
			'width'       => array( 'popup', 'number', 960, __( 'Width (px)', 'wbw-quick-view' ), array( 'min' => 320, 'max' => 1600, 'var' => '--wbwqv-w', 'help' => __( 'The panel at the side is never wider than 640 px, and the layout with the picture on top never wider than 720 px.', 'wbw-quick-view' ) ) + $px ),
			'height'      => array( 'popup', 'number', 88, __( 'Greatest height (% of the screen)', 'wbw-quick-view' ), array( 'min' => 40, 'max' => 100, 'var' => '--wbwqv-h', 'unit' => '%' ) ),
			'share'       => array( 'popup', 'number', 48, __( 'Width of the picture (%)', 'wbw-quick-view' ), array( 'min' => 25, 'max' => 70, 'var' => '--wbwqv-p', 'unit' => '%' ) ),
			'pad'         => array( 'popup', 'number', 32, __( 'Space around the content (px)', 'wbw-quick-view' ), array( 'min' => 0, 'max' => 80, 'var' => '--wbwqv-pd' ) + $px ),
			'round'       => array( 'popup', 'number', 16, __( 'Corners (px)', 'wbw-quick-view' ), array( 'min' => 0, 'max' => 60, 'var' => '--wbwqv-br' ) + $px ),
			'shade'       => array( 'popup', 'number', 60, __( 'Darkness of the page behind (%)', 'wbw-quick-view' ), array( 'min' => 0, 'max' => 95, 'var' => '--wbwqv-so', 'unit' => '%' ) ),
			'c_shade'     => array( 'popup', 'color', '#111827', __( 'Colour of the page behind', 'wbw-quick-view' ), array( 'var' => '--wbwqv-sc' ) ),
			'c_pop'       => array( 'popup', 'color', '#ffffff', __( 'Popup background', 'wbw-quick-view' ), array( 'var' => '--wbwqv-pb' ) ),
			'c_body'      => array( 'popup', 'color', '#374151', __( 'Text colour', 'wbw-quick-view' ), array( 'var' => '--wbwqv-pc' ) ),
			'c_title'     => array( 'popup', 'color', '#111827', __( 'Product name colour', 'wbw-quick-view' ), array( 'var' => '--wbwqv-tc' ) ),
			'c_price'     => array( 'popup', 'color', '#111827', __( 'Price colour', 'wbw-quick-view' ), array( 'var' => '--wbwqv-rc' ) ),
			'c_cart'      => array( 'popup', 'color', '', __( 'Cart button background', 'wbw-quick-view' ), $theme ),
			'c_cart_t'    => array( 'popup', 'color', '', __( 'Cart button text', 'wbw-quick-view' ), $theme ),
			'f_title'     => array( 'popup', 'number', 26, __( 'Product name size (px)', 'wbw-quick-view' ), array( 'min' => 14, 'max' => 60, 'var' => '--wbwqv-ft' ) + $px ),
			'w_title'     => array( 'popup', 'select', '700', __( 'Product name weight', 'wbw-quick-view' ), array( 'choices' => array( '400' => __( 'Normal', 'wbw-quick-view' ), '500' => __( 'Medium', 'wbw-quick-view' ), '600' => __( 'Semi-bold', 'wbw-quick-view' ), '700' => __( 'Bold', 'wbw-quick-view' ) ), 'var' => '--wbwqv-wt' ) ),
			'f_price'     => array( 'popup', 'number', 22, __( 'Price size (px)', 'wbw-quick-view' ), array( 'min' => 12, 'max' => 50, 'var' => '--wbwqv-fp' ) + $px ),
			'f_body'      => array( 'popup', 'number', 16, __( 'Text size (px)', 'wbw-quick-view' ), array( 'min' => 12, 'max' => 24, 'var' => '--wbwqv-fb' ) + $px ),

			's_image'     => array( 'content', 'check', 1, __( 'Picture', 'wbw-quick-view' ) ),
			's_gallery'   => array( 'content', 'check', 1, __( 'More pictures of the product (gallery)', 'wbw-quick-view' ) ),
			'thumbs'      => array( 'content', 'select', 'bottom', __( 'Small pictures', 'wbw-quick-view' ), array( 'choices' => array( 'bottom' => __( 'Below the picture', 'wbw-quick-view' ), 'side' => __( 'Beside the picture', 'wbw-quick-view' ), 'none' => __( 'None, only arrows', 'wbw-quick-view' ) ) ) ),
			'zoom'        => array( 'content', 'select', 'hover', __( 'Zoom', 'wbw-quick-view' ), array( 'choices' => array( 'hover' => __( 'When the mouse is on the picture, or with a tap', 'wbw-quick-view' ), 'click' => __( 'With a click or tap', 'wbw-quick-view' ), 'none' => __( 'No zoom', 'wbw-quick-view' ) ) ) ),
			's_sale'      => array( 'content', 'check', 1, __( 'Sale badge', 'wbw-quick-view' ) ),
			's_title'     => array( 'content', 'check', 1, __( 'Name', 'wbw-quick-view' ) ),
			's_rating'    => array( 'content', 'check', 1, __( 'Rating', 'wbw-quick-view' ) ),
			's_price'     => array( 'content', 'check', 1, __( 'Price', 'wbw-quick-view' ) ),
			's_stock'     => array( 'content', 'check', 1, __( 'Stock status', 'wbw-quick-view' ) ),
			's_excerpt'   => array( 'content', 'check', 1, __( 'Short description', 'wbw-quick-view' ) ),
			'words'       => array( 'content', 'number', 0, __( 'Shorten it to this many words', 'wbw-quick-view' ), array( 'min' => 0, 'max' => 300, 'help' => __( '0 shows all of it.', 'wbw-quick-view' ) ) ),
			's_cart'      => array( 'content', 'check', 1, __( 'Add to cart, with the choices of variable products', 'wbw-quick-view' ) ),
			's_qty'       => array( 'content', 'check', 1, __( 'Quantity', 'wbw-quick-view' ) ),
			's_wish'      => array( 'content', 'check', 1, __( 'Wishlist button, when WBW Wishlist is active', 'wbw-quick-view' ) ),
			's_meta'      => array( 'content', 'check', 0, __( 'SKU, categories and tags', 'wbw-quick-view' ) ),
			's_link'      => array( 'content', 'check', 1, __( 'Link to the product page', 'wbw-quick-view' ) ),
			't_link'      => array( 'content', 'text', '', __( 'Text of this link', 'wbw-quick-view' ), array( 'hint' => __( 'View full details', 'wbw-quick-view' ) ) ),
			's_desc'      => array( 'content', 'check', 1, __( 'Tab: description', 'wbw-quick-view' ) ),
			's_info'      => array( 'content', 'check', 1, __( 'Tab: additional information', 'wbw-quick-view' ) ),
			's_reviews'   => array( 'content', 'check', 1, __( 'Tab: latest reviews', 'wbw-quick-view' ) ),
			'related'     => array( 'content', 'select', 'related', __( 'More products at the bottom', 'wbw-quick-view' ), array( 'choices' => array( 'none' => __( 'None', 'wbw-quick-view' ), 'related' => __( 'Related products', 'wbw-quick-view' ), 'upsells' => __( 'Upsells chosen on the product', 'wbw-quick-view' ) ) ) ),
			'related_n'   => array( 'content', 'number', 4, __( 'How many', 'wbw-quick-view' ), array( 'min' => 1, 'max' => 12 ) ),

			'anim'        => array( 'motion', 'select', 'zoom', __( 'The popup opens with', 'wbw-quick-view' ), array( 'choices' => array( 'none' => __( 'No animation', 'wbw-quick-view' ), 'fade' => __( 'Fade', 'wbw-quick-view' ), 'zoom' => __( 'Zoom', 'wbw-quick-view' ), 'up' => __( 'Slide up', 'wbw-quick-view' ), 'down' => __( 'Slide down', 'wbw-quick-view' ), 'flip' => __( 'Flip', 'wbw-quick-view' ) ), 'help' => __( 'The panel at the side always slides in from the side. Visitors who prefer less motion on their device see none.', 'wbw-quick-view' ) ) ),
			'speed'       => array( 'motion', 'number', 260, __( 'Speed (thousandths of a second)', 'wbw-quick-view' ), array( 'min' => 50, 'max' => 1500, 'var' => '--wbwqv-ms', 'unit' => 'ms' ) ),
			'loader'      => array( 'motion', 'select', 'shape', __( 'While the product loads', 'wbw-quick-view' ), array( 'choices' => array( 'shape' => __( 'Grey shapes of the content', 'wbw-quick-view' ), 'ring' => __( 'Turning ring', 'wbw-quick-view' ) ) ) ),
			'preload'     => array( 'motion', 'check', 1, __( 'Start loading when the mouse rests on the button', 'wbw-quick-view' ), array( 'help' => __( 'The popup opens faster. It means a few more requests to your website.', 'wbw-quick-view' ) ) ),

			'm_button'    => array( 'mobile', 'select', 'popup', __( 'The button on phones', 'wbw-quick-view' ), array( 'choices' => array( 'popup' => __( 'Opens the popup', 'wbw-quick-view' ), 'page' => __( 'Opens the product page', 'wbw-quick-view' ), 'hide' => __( 'Is hidden', 'wbw-quick-view' ) ) ) ),
			'm_style'     => array( 'mobile', 'select', 'icon', __( 'Show', 'wbw-quick-view' ), array( 'choices' => $styles, 'help' => __( 'For buttons on the picture.', 'wbw-quick-view' ) ) ),
			'm_layout'    => array( 'mobile', 'select', 'sheet', __( 'Popup on phones', 'wbw-quick-view' ), array( 'choices' => array( 'sheet' => __( 'Comes up from the bottom', 'wbw-quick-view' ), 'full' => __( 'Full screen', 'wbw-quick-view' ), 'card' => __( 'In the middle', 'wbw-quick-view' ) ) ) ),
			'm_pad'       => array( 'mobile', 'number', 18, __( 'Space around the content (px)', 'wbw-quick-view' ), array( 'min' => 0, 'max' => 40, 'var' => '--wbwqv-mp' ) + $px ),
			'm_title'     => array( 'mobile', 'number', 21, __( 'Product name size (px)', 'wbw-quick-view' ), array( 'min' => 14, 'max' => 40, 'var' => '--wbwqv-mt' ) + $px ),
			'm_bar'       => array( 'mobile', 'check', 1, __( 'Keep the cart button in view at the bottom', 'wbw-quick-view' ) ),
			'm_swipe'     => array( 'mobile', 'check', 1, __( 'Swipe left or right for the next product', 'wbw-quick-view' ) ),
			'm_back'      => array( 'mobile', 'check', 1, __( 'The Back button of the phone closes the popup', 'wbw-quick-view' ) ),

			'everywhere'  => array( 'advanced', 'check', 0, __( 'Load the popup on all pages', 'wbw-quick-view' ), array( 'help' => __( 'Only needed for your own links and menu items to #wbwqv-12, where 12 is the number of the product. Pages with quick view buttons load it by themselves.', 'wbw-quick-view' ) ) ),
			'css'         => array( 'advanced', 'css', '', __( 'Additional CSS', 'wbw-quick-view' ), array( 'help' => __( 'Only administrators can change it.', 'wbw-quick-view' ) ) ),
			'delete_data' => array( 'advanced', 'check', 0, __( 'When the plugin is deleted, also delete all settings and the license key', 'wbw-quick-view' ) ),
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

	/** Checks every value. Used for the form, for imports and for anything else that saves the option. */
	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$out = array();
		$was = get_option( self::OPTION, array() );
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
				case 'image':
					$out[ $key ] = null !== $v && wp_attachment_is_image( absint( $v ) ) ? absint( $v ) : 0;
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
					// No tags, so the text cannot leave the style element. Shop managers keep the administrator's text.
					$out[ $key ] = current_user_can( 'manage_options' ) || ! did_action( 'admin_init' )
						? ( null === $v ? '' : trim( str_replace( '<', '', wp_strip_all_tags( (string) $v ) ) ) )
						: ( is_array( $was ) && isset( $was[ $key ] ) ? $was[ $key ] : '' );
					break;
			}
		}
		self::flush();
		return $out;
	}

	/** The CSS variables, the colours that otherwise come from the theme, and the owner's own CSS. */
	public static function css() {
		$o   = self::all();
		$css = '';
		foreach ( self::schema() as $key => $f ) {
			if ( isset( $f[4]['var'] ) ) {
				$css .= $f[4]['var'] . ':' . $o[ $key ] . ( isset( $f[4]['unit'] ) ? $f[4]['unit'] : '' ) . ';';
			}
		}
		$css  = ':root{' . $css . '}';
		$cart = ( $o['c_cart'] ? 'background:' . $o['c_cart'] . '!important;border-color:' . $o['c_cart'] . '!important;' : '' ) . ( $o['c_cart_t'] ? 'color:' . $o['c_cart_t'] . '!important;' : '' );
		return $css . ( $cart ? '.wbwqv-root .single_add_to_cart_button,.wbwqv-root .wbwqv-bar button{' . $cart . '}' : '' ) . $o['css'];
	}
}
