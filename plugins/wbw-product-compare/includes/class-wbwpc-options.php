<?php
/**
 * Every setting in one list: it gives the defaults, the checks and the fields of the settings page.
 *
 * @package WBWProductCompare
 */

defined( 'ABSPATH' ) || exit;

class WBWPC_Options {

	const OPTION = 'wbwpc_options';
	const PAGE   = 'wbwpc_page';

	private static $cache = null;

	/**
	 * Key => array( tab, kind, default, label, extra ).
	 * Kinds: check, select (choices), number (min, max), color, text (hint: the standard text), css.
	 */
	public static function schema() {
		$px     = array( 'unit' => 'px' );
		$styles = array(
			'icon' => __( 'Icon only', 'wbw-product-compare' ),
			'both' => __( 'Icon and text', 'wbw-product-compare' ),
			'text' => __( 'Text only', 'wbw-product-compare' ),
		);
		$menus  = array( '' => __( 'Nowhere', 'wbw-product-compare' ) );
		foreach ( get_registered_nav_menus() as $place => $label ) {
			$menus[ $place ] = $label;
		}
		return array(
			'enabled'      => array( 'general', 'check', 1, __( 'Shoppers can compare products', 'wbw-product-compare' ) ),
			'open'         => array( 'general', 'select', 'popup', __( 'The comparison opens', 'wbw-product-compare' ), array( 'choices' => array( 'popup' => __( 'In a popup on the same page', 'wbw-product-compare' ), 'page' => __( 'On the comparison page', 'wbw-product-compare' ) ) ) ),
			'max'          => array( 'general', 'number', 4, __( 'Products in one comparison', 'wbw-product-compare' ), array( 'min' => 0, 'max' => 40, 'help' => __( '0 means no limit. A table with more than 5 products is hard to read.', 'wbw-product-compare' ) ) ),
			'full'         => array( 'general', 'select', 'tell', __( 'When it is full', 'wbw-product-compare' ), array( 'choices' => array( 'tell' => __( 'Ask the shopper to remove a product first', 'wbw-product-compare' ), 'swap' => __( 'The newest takes the place of the oldest', 'wbw-product-compare' ) ) ) ),
			'after'        => array( 'general', 'select', 'stay', __( 'After a product is added', 'wbw-product-compare' ), array( 'choices' => array( 'stay' => __( 'Stay on the page', 'wbw-product-compare' ), 'open' => __( 'Open the comparison from the second product on', 'wbw-product-compare' ) ) ) ),
			'again'        => array( 'general', 'select', 'remove', __( 'A click on a product that is already added', 'wbw-product-compare' ), array( 'choices' => array( 'remove' => __( 'Removes it', 'wbw-product-compare' ), 'open' => __( 'Opens the comparison', 'wbw-product-compare' ) ) ) ),
			'tray'         => array( 'general', 'select', 'bar', __( 'Show the chosen products', 'wbw-product-compare' ), array( 'choices' => array( 'bar' => __( 'In a bar at the bottom of the screen', 'wbw-product-compare' ), 'right' => __( 'As a round button, bottom right', 'wbw-product-compare' ), 'left' => __( 'As a round button, bottom left', 'wbw-product-compare' ), 'none' => __( 'Only a short message', 'wbw-product-compare' ) ) ) ),
			'menu'         => array( 'general', 'select', '', __( 'Counter at the end of a menu', 'wbw-product-compare' ), array( 'choices' => $menus, 'help' => __( 'In block themes, use the shortcode [wbw_product_compare_count] instead.', 'wbw-product-compare' ) ) ),
			'share'        => array( 'general', 'check', 1, __( 'Shoppers can share a comparison with a link', 'wbw-product-compare' ) ),
			'print'        => array( 'general', 'check', 1, __( 'Shoppers can print a comparison', 'wbw-product-compare' ) ),
			'save'         => array( 'general', 'check', 1, __( 'Customers with an account can save comparisons', 'wbw-product-compare' ) ),
			'history'      => array( 'general', 'check', 1, __( 'Show customers with an account their latest comparisons', 'wbw-product-compare' ) ),
			'days'         => array( 'general', 'number', 30, __( 'Remember the chosen products for (days)', 'wbw-product-compare' ), array( 'min' => 1, 'max' => 365 ) ),

			'loop_place'   => array( 'button', 'select', 'after', __( 'In product lists', 'wbw-product-compare' ), array( 'choices' => array( 'after' => __( 'Below the cart button', 'wbw-product-compare' ), 'before' => __( 'Above the cart button', 'wbw-product-compare' ), 'right' => __( 'On the picture, right corner', 'wbw-product-compare' ), 'left' => __( 'On the picture, left corner', 'wbw-product-compare' ), 'none' => __( 'Nowhere', 'wbw-product-compare' ) ) ) ),
			'loop_style'   => array( 'button', 'select', 'both', __( 'Show there', 'wbw-product-compare' ), array( 'choices' => $styles ) ),
			'single_place' => array( 'button', 'select', 'after', __( 'On product pages', 'wbw-product-compare' ), array( 'choices' => array( 'after' => __( 'Below the cart button', 'wbw-product-compare' ), 'before' => __( 'Above the cart button', 'wbw-product-compare' ), 'none' => __( 'Nowhere', 'wbw-product-compare' ) ) ) ),
			'single_style' => array( 'button', 'select', 'both', __( 'Show there', 'wbw-product-compare' ), array( 'choices' => $styles ) ),
			'design'       => array( 'button', 'select', 'plain', __( 'Design', 'wbw-product-compare' ), array( 'choices' => array( 'plain' => __( 'Plain', 'wbw-product-compare' ), 'outline' => __( 'With a border', 'wbw-product-compare' ), 'filled' => __( 'Filled', 'wbw-product-compare' ), 'check' => __( 'Tick box', 'wbw-product-compare' ) ), 'help' => __( 'Buttons on the picture always have a background.', 'wbw-product-compare' ) ) ),
			'icon'         => array( 'button', 'select', 'arrows', __( 'Icon', 'wbw-product-compare' ), array( 'choices' => array( 'arrows' => __( 'Two arrows', 'wbw-product-compare' ), 'scales' => __( 'Scales', 'wbw-product-compare' ), 'columns' => __( 'Columns', 'wbw-product-compare' ), 'plus' => __( 'Plus', 'wbw-product-compare' ) ) ) ),
			't_add'        => array( 'button', 'text', '', __( 'Text', 'wbw-product-compare' ), array( 'hint' => __( 'Compare', 'wbw-product-compare' ) ) ),
			't_added'      => array( 'button', 'text', '', __( 'Text after it is added', 'wbw-product-compare' ), array( 'hint' => __( 'In comparison', 'wbw-product-compare' ) ) ),
			'size'         => array( 'button', 'number', 18, __( 'Icon size (px)', 'wbw-product-compare' ), array( 'min' => 10, 'max' => 50, 'var' => '--wbwpc-i' ) + $px ),
			'font'         => array( 'button', 'number', 15, __( 'Text size (px)', 'wbw-product-compare' ), array( 'min' => 10, 'max' => 30, 'var' => '--wbwpc-f' ) + $px ),
			'radius'       => array( 'button', 'number', 8, __( 'Corners (px)', 'wbw-product-compare' ), array( 'min' => 0, 'max' => 99, 'var' => '--wbwpc-r' ) + $px ),
			'c_text'       => array( 'button', 'color', '#1f2937', __( 'Icon and text', 'wbw-product-compare' ), array( 'var' => '--wbwpc-ct' ) ),
			'c_bg'         => array( 'button', 'color', '#ffffff', __( 'Background', 'wbw-product-compare' ), array( 'var' => '--wbwpc-cb' ) ),
			'c_border'     => array( 'button', 'color', '#9ca3af', __( 'Border', 'wbw-product-compare' ), array( 'var' => '--wbwpc-cl' ) ),
			'c_on'         => array( 'button', 'color', '#0f766e', __( 'Colour after it is added', 'wbw-product-compare' ), array( 'var' => '--wbwpc-on' ) ),

			'layout'       => array( 'table', 'select', 'columns', __( 'Layout', 'wbw-product-compare' ), array( 'choices' => self::layouts() ) ),
			'look'         => array( 'table', 'select', 'lines', __( 'Style', 'wbw-product-compare' ), array( 'choices' => array( 'lines' => __( 'Lines between the rows', 'wbw-product-compare' ), 'stripes' => __( 'Every second row tinted', 'wbw-product-compare' ), 'boxes' => __( 'Lines around every cell', 'wbw-product-compare' ), 'clean' => __( 'No lines', 'wbw-product-compare' ) ) ) ),
			'image'        => array( 'table', 'check', 1, __( 'Pictures', 'wbw-product-compare' ) ),
			'gallery'      => array( 'table', 'check', 1, __( 'More pictures of each product (gallery)', 'wbw-product-compare' ) ),
			'switches'     => array( 'table', 'check', 1, __( 'Shoppers can switch “Highlight differences” and “Only show differences”', 'wbw-product-compare' ) ),
			'marked'       => array( 'table', 'check', 1, __( 'Differences are highlighted from the beginning', 'wbw-product-compare' ) ),
			'only'         => array( 'table', 'check', 0, __( 'Rows that are the same are hidden from the beginning', 'wbw-product-compare' ) ),
			'prices'       => array( 'table', 'select', 'low', __( 'Mark prices', 'wbw-product-compare' ), array( 'choices' => array( 'low' => __( 'The lowest', 'wbw-product-compare' ), 'both' => __( 'The lowest and the highest', 'wbw-product-compare' ), 'none' => __( 'None', 'wbw-product-compare' ) ) ) ),
			'sticky'       => array( 'table', 'check', 1, __( 'Product names stay in view while scrolling', 'wbw-product-compare' ) ),
			'cart_end'     => array( 'table', 'check', 0, __( 'Repeat the cart buttons at the end of the table', 'wbw-product-compare' ) ),
			'words'        => array( 'table', 'number', 30, __( 'Shorten descriptions to this many words', 'wbw-product-compare' ), array( 'min' => 0, 'max' => 300, 'help' => __( '0 shows all of it.', 'wbw-product-compare' ) ) ),
			'col'          => array( 'table', 'number', 190, __( 'Smallest width of a product (px)', 'wbw-product-compare' ), array( 'min' => 100, 'max' => 500, 'var' => '--wbwpc-w' ) + $px ),
			'first'        => array( 'table', 'number', 170, __( 'Width of the column with the row names (px)', 'wbw-product-compare' ), array( 'min' => 60, 'max' => 400, 'var' => '--wbwpc-w1' ) + $px ),
			'pic'          => array( 'table', 'number', 180, __( 'Largest width of a picture (px)', 'wbw-product-compare' ), array( 'min' => 40, 'max' => 500, 'var' => '--wbwpc-p' ) + $px ),
			'round'        => array( 'table', 'number', 12, __( 'Corners (px)', 'wbw-product-compare' ), array( 'min' => 0, 'max' => 40, 'var' => '--wbwpc-br' ) + $px ),
			'space'        => array( 'table', 'number', 14, __( 'Space in the cells (px)', 'wbw-product-compare' ), array( 'min' => 2, 'max' => 40, 'var' => '--wbwpc-pd' ) + $px ),
			'align'        => array( 'table', 'select', 'start', __( 'Text in the cells', 'wbw-product-compare' ), array( 'choices' => array( 'start' => __( 'At the start', 'wbw-product-compare' ), 'center' => __( 'In the middle', 'wbw-product-compare' ) ), 'var' => '--wbwpc-al' ) ),
			'c_body'       => array( 'table', 'color', '#1f2937', __( 'Text', 'wbw-product-compare' ), array( 'var' => '--wbwpc-tt' ) ),
			'c_back'       => array( 'table', 'color', '#ffffff', __( 'Background', 'wbw-product-compare' ), array( 'var' => '--wbwpc-tb' ) ),
			'c_label'      => array( 'table', 'color', '#f3f4f6', __( 'Background of the row names', 'wbw-product-compare' ), array( 'var' => '--wbwpc-th' ) ),
			'c_line'       => array( 'table', 'color', '#e5e7eb', __( 'Lines', 'wbw-product-compare' ), array( 'var' => '--wbwpc-tl' ) ),
			'c_diff'       => array( 'table', 'color', '#fef9e7', __( 'Background of differences', 'wbw-product-compare' ), array( 'var' => '--wbwpc-td' ) ),
			'c_low'        => array( 'table', 'color', '#047857', __( 'Lowest price', 'wbw-product-compare' ), array( 'var' => '--wbwpc-lo' ) ),
			'c_high'       => array( 'table', 'color', '#b91c1c', __( 'Highest price', 'wbw-product-compare' ), array( 'var' => '--wbwpc-hi' ) ),
			'c_btn'        => array( 'table', 'color', '#111827', __( 'Buttons', 'wbw-product-compare' ), array( 'var' => '--wbwpc-bb' ) ),
			'c_btn_t'      => array( 'table', 'color', '#ffffff', __( 'Text on buttons', 'wbw-product-compare' ), array( 'var' => '--wbwpc-bt' ) ),
			'f_title'      => array( 'table', 'number', 17, __( 'Product name size (px)', 'wbw-product-compare' ), array( 'min' => 12, 'max' => 40, 'var' => '--wbwpc-ft' ) + $px ),
			'w_title'      => array( 'table', 'select', '600', __( 'Product name weight', 'wbw-product-compare' ), array( 'choices' => array( '400' => __( 'Normal', 'wbw-product-compare' ), '500' => __( 'Medium', 'wbw-product-compare' ), '600' => __( 'Semi-bold', 'wbw-product-compare' ), '700' => __( 'Bold', 'wbw-product-compare' ) ), 'var' => '--wbwpc-wt' ) ),
			'f_body'       => array( 'table', 'number', 15, __( 'Text size (px)', 'wbw-product-compare' ), array( 'min' => 11, 'max' => 24, 'var' => '--wbwpc-fb' ) + $px ),

			'm_layout'     => array( 'mobile', 'select', 'stack', __( 'Table with products side by side', 'wbw-product-compare' ), array( 'choices' => array( 'stack' => __( 'Row names above the values', 'wbw-product-compare' ), 'scroll' => __( 'Row names stay at the side', 'wbw-product-compare' ) ), 'help' => __( 'Both can be swiped sideways. The layouts with one product per row become cards on phones.', 'wbw-product-compare' ) ) ),
			'm_col'        => array( 'mobile', 'number', 150, __( 'Smallest width of a product (px)', 'wbw-product-compare' ), array( 'min' => 90, 'max' => 400, 'var' => '--wbwpc-mw' ) + $px ),
			'm_first'      => array( 'mobile', 'number', 100, __( 'Width of the row names at the side (px)', 'wbw-product-compare' ), array( 'min' => 50, 'max' => 250, 'var' => '--wbwpc-m1' ) + $px ),
			'm_font'       => array( 'mobile', 'number', 14, __( 'Text size (px)', 'wbw-product-compare' ), array( 'min' => 11, 'max' => 22, 'var' => '--wbwpc-mf' ) + $px ),
			'm_loop'       => array( 'mobile', 'check', 1, __( 'Show the button in product lists on phones', 'wbw-product-compare' ) ),
			'm_tray'       => array( 'mobile', 'select', 'same', __( 'The chosen products on phones', 'wbw-product-compare' ), array( 'choices' => array( 'same' => __( 'As on computers', 'wbw-product-compare' ), 'round' => __( 'Always as a round button', 'wbw-product-compare' ) ) ) ),

			'on_shop'      => array( 'rules', 'check', 1, __( 'Button on the shop page', 'wbw-product-compare' ) ),
			'on_cats'      => array( 'rules', 'check', 1, __( 'Button on category, tag and brand pages', 'wbw-product-compare' ) ),
			'on_search'    => array( 'rules', 'check', 1, __( 'Button in search results', 'wbw-product-compare' ) ),
			'on_product'   => array( 'rules', 'check', 1, __( 'Button in related products and upsells on product pages', 'wbw-product-compare' ) ),
			'on_other'     => array( 'rules', 'check', 1, __( 'Button in product lists on all other pages, such as the home page', 'wbw-product-compare' ) ),
			'cats_only'    => array( 'rules', 'check', 0, __( 'Only for categories where I allow it', 'wbw-product-compare' ), array( 'help' => __( 'Edit a product category to show or hide the button for its products. The same choice is on each product, under Product data → Compare.', 'wbw-product-compare' ) ) ),
			'same'         => array( 'rules', 'check', 0, __( 'Only products of the same main category can be compared', 'wbw-product-compare' ), array( 'help' => __( 'So nobody compares a T-shirt with a salt shaker.', 'wbw-product-compare' ) ) ),
			'hide_sold'    => array( 'rules', 'check', 0, __( 'Not for products that are out of stock', 'wbw-product-compare' ) ),
			'who'          => array( 'rules', 'select', 'all', __( 'Show it to', 'wbw-product-compare' ), array( 'choices' => array( 'all' => __( 'Everybody', 'wbw-product-compare' ), 'in' => __( 'Customers who are logged in', 'wbw-product-compare' ), 'out' => __( 'Visitors who are not logged in', 'wbw-product-compare' ) ) ) ),
			'similar'      => array( 'rules', 'number', 0, __( 'On product pages, compare with this many related products', 'wbw-product-compare' ), array( 'min' => 0, 'max' => 6, 'help' => __( 'Adds a table “Compare with similar products” below the product. 0 turns it off.', 'wbw-product-compare' ) ) ),

			'everywhere'   => array( 'advanced', 'check', 1, __( 'Show the chosen products on all pages of my website', 'wbw-product-compare' ), array( 'help' => __( 'Without it, only on the pages of the store and where you use a shortcode or widget.', 'wbw-product-compare' ) ) ),
			'css'          => array( 'advanced', 'css', '', __( 'Additional CSS', 'wbw-product-compare' ), array( 'help' => __( 'Only administrators can change it.', 'wbw-product-compare' ) ) ),
			'delete_data'  => array( 'advanced', 'check', 0, __( 'When the plugin is deleted, also delete all settings, the values of my own fields, saved comparisons and the license key', 'wbw-product-compare' ) ),
		);
	}

	public static function layouts() {
		return array(
			'columns' => __( 'Table: products side by side', 'wbw-product-compare' ),
			'rows'    => __( 'Table: one product per row', 'wbw-product-compare' ),
			'cards'   => __( 'Cards', 'wbw-product-compare' ),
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

	/** Most products in one comparison. "No limit" still has an end, so nobody can ask for a table of the whole store. */
	public static function max() {
		return self::get( 'max' ) ? max( 2, self::get( 'max' ) ) : 40;
	}

	public static function flush() {
		self::$cache = null;
	}

	/* ------------------------------------------------------------ comparison page */

	/** Made once. A page that the owner deletes does not come back. */
	public static function make_page() {
		if ( false !== get_option( self::PAGE ) || ! add_option( self::PAGE, 0 ) ) {
			return;
		}
		$id = wp_insert_post(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'post_title'     => __( 'Compare products', 'wbw-product-compare' ),
				'post_content'   => "<!-- wp:shortcode -->\n[wbw_product_compare]\n<!-- /wp:shortcode -->",
				'comment_status' => 'closed',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_option( self::PAGE, $id );
		}
	}

	public static function page_id() {
		return (int) apply_filters( 'wpml_object_id', (int) get_option( self::PAGE ), 'page', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the page in the language of the visitor.
	}

	/** '' when there is no published comparison page; then the popup is used and nothing can be shared. */
	public static function page_url() {
		$id = self::page_id();
		return $id && 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : '';
	}

	/* ------------------------------------------------------------ checks */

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

	/** The CSS variables and the owner's own CSS. */
	public static function css() {
		$o   = self::all();
		$css = '';
		foreach ( self::schema() as $key => $f ) {
			if ( isset( $f[4]['var'] ) ) {
				$css .= $f[4]['var'] . ':' . $o[ $key ] . ( isset( $f[4]['unit'] ) ? $f[4]['unit'] : '' ) . ';';
			}
		}
		return ':root{' . $css . '}' . $o['css'];
	}
}
