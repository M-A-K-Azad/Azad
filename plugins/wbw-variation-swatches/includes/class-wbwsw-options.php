<?php
/**
 * Every setting in one list: it gives the defaults, the checks and the fields of the settings page.
 *
 * @package WBWVariationSwatches
 */

defined( 'ABSPATH' ) || exit;

class WBWSW_Options {

	const OPTION = 'wbwsw_options';
	const TYPES  = 'wbwsw_types'; // Attribute name => swatch type.

	private static $cache = null;

	/**
	 * Key => array( tab, kind, default, label, extra ).
	 * Kinds: check, select (choices), number (min, max), color, css.
	 */
	public static function schema() {
		$marks = array(
			'cross' => __( 'Crossed out', 'wbw-variation-swatches' ),
			'line'  => __( 'One diagonal line', 'wbw-variation-swatches' ),
			'fade'  => __( 'Faded', 'wbw-variation-swatches' ),
			'hide'  => __( 'Hidden', 'wbw-variation-swatches' ),
		);
		$align = array(
			'flex-start' => __( 'Start', 'wbw-variation-swatches' ),
			'center'     => __( 'Centre', 'wbw-variation-swatches' ),
			'flex-end'   => __( 'End', 'wbw-variation-swatches' ),
		);
		return array(
			'enabled'          => array( 'general', 'check', 1, __( 'Show swatches in my store', 'wbw-variation-swatches' ) ),
			'auto'             => array( 'general', 'check', 1, __( 'Turn every variation dropdown into swatches', 'wbw-variation-swatches' ), array( 'help' => __( 'Off: only attributes for which you chose a swatch type yourself.', 'wbw-variation-swatches' ) ) ),
			'guess'            => array( 'general', 'check', 1, __( 'Fill in known colours by their name, such as Red or Navy', 'wbw-variation-swatches' ), array( 'help' => __( 'Used only where you did not choose a colour.', 'wbw-variation-swatches' ) ) ),
			'variation_images' => array( 'general', 'check', 1, __( 'Use the variation picture when an image swatch has no picture', 'wbw-variation-swatches' ) ),
			'clear'            => array( 'general', 'check', 1, __( 'Click a chosen swatch again to clear it', 'wbw-variation-swatches' ) ),

			'chosen'           => array( 'display', 'check', 1, __( 'Show the chosen value next to the attribute name', 'wbw-variation-swatches' ) ),
			'label'            => array( 'display', 'select', 'above', __( 'Attribute name', 'wbw-variation-swatches' ), array( 'choices' => array( 'theme' => __( 'Where the theme puts it', 'wbw-variation-swatches' ), 'above' => __( 'Above the swatches', 'wbw-variation-swatches' ), 'hidden' => __( 'Hidden (still read by screen readers)', 'wbw-variation-swatches' ) ) ) ),
			'names'            => array( 'display', 'check', 0, __( 'Show the name under colour and image swatches', 'wbw-variation-swatches' ) ),
			'align'            => array( 'display', 'select', 'flex-start', __( 'Position of the swatches', 'wbw-variation-swatches' ), array( 'choices' => $align ) ),
			'limit'            => array( 'display', 'number', 0, __( 'Swatches before a “+ more” button', 'wbw-variation-swatches' ), array( 'min' => 0, 'max' => 100, 'help' => __( '0 shows all of them.', 'wbw-variation-swatches' ) ) ),
			'oos'              => array( 'display', 'select', 'cross', __( 'Out of stock', 'wbw-variation-swatches' ), array( 'choices' => $marks ) ),
			'oos_click'        => array( 'display', 'check', 1, __( 'Out-of-stock swatches can be chosen, so shoppers see the stock message', 'wbw-variation-swatches' ) ),
			'none'             => array( 'display', 'select', 'fade', __( 'Combination does not exist', 'wbw-variation-swatches' ), array( 'choices' => $marks ) ),

			'shape'            => array( 'style', 'select', 'circle', __( 'Shape', 'wbw-variation-swatches' ), array( 'choices' => array( 'circle' => __( 'Circle', 'wbw-variation-swatches' ), 'square' => __( 'Square', 'wbw-variation-swatches' ), 'rounded' => __( 'Rounded', 'wbw-variation-swatches' ), 'pill' => __( 'Pill', 'wbw-variation-swatches' ), 'custom' => __( 'Custom corners', 'wbw-variation-swatches' ) ) ) ),
			'radius'           => array( 'style', 'number', 10, __( 'Custom corners (px)', 'wbw-variation-swatches' ), array( 'min' => 0, 'max' => 100, 'var' => '--wbwsw-cr', 'unit' => 'px' ) ),
			'width'            => array( 'style', 'number', 38, __( 'Colour and label width (px)', 'wbw-variation-swatches' ), array( 'min' => 16, 'max' => 160, 'var' => '--wbwsw-w', 'unit' => 'px' ) ),
			'height'           => array( 'style', 'number', 38, __( 'Colour and label height (px)', 'wbw-variation-swatches' ), array( 'min' => 16, 'max' => 160, 'var' => '--wbwsw-h', 'unit' => 'px' ) ),
			'img_width'        => array( 'style', 'number', 56, __( 'Image width (px)', 'wbw-variation-swatches' ), array( 'min' => 16, 'max' => 240, 'var' => '--wbwsw-iw', 'unit' => 'px' ) ),
			'img_height'       => array( 'style', 'number', 56, __( 'Image height (px)', 'wbw-variation-swatches' ), array( 'min' => 16, 'max' => 240, 'var' => '--wbwsw-ih', 'unit' => 'px' ) ),
			'font'             => array( 'style', 'number', 14, __( 'Text size (px)', 'wbw-variation-swatches' ), array( 'min' => 10, 'max' => 30, 'var' => '--wbwsw-f', 'unit' => 'px' ) ),
			'gap'              => array( 'style', 'number', 10, __( 'Space between swatches (px)', 'wbw-variation-swatches' ), array( 'min' => 0, 'max' => 40, 'var' => '--wbwsw-g', 'unit' => 'px' ) ),
			'border'           => array( 'style', 'number', 1, __( 'Border (px)', 'wbw-variation-swatches' ), array( 'min' => 0, 'max' => 6, 'var' => '--wbwsw-bw', 'unit' => 'px' ) ),
			'mark'             => array( 'style', 'select', 'ring', __( 'Chosen swatch', 'wbw-variation-swatches' ), array( 'choices' => array( 'ring' => __( 'Ring', 'wbw-variation-swatches' ), 'check' => __( 'Check mark', 'wbw-variation-swatches' ), 'both' => __( 'Ring and check mark', 'wbw-variation-swatches' ) ) ) ),
			'motion'           => array( 'style', 'select', 'lift', __( 'Animation', 'wbw-variation-swatches' ), array( 'choices' => array( 'none' => __( 'None', 'wbw-variation-swatches' ), 'lift' => __( 'Lift', 'wbw-variation-swatches' ), 'grow' => __( 'Grow', 'wbw-variation-swatches' ), 'pulse' => __( 'Pulse when chosen', 'wbw-variation-swatches' ) ) ) ),
			'c_border'         => array( 'style', 'color', '#c4c9d1', __( 'Border colour', 'wbw-variation-swatches' ), array( 'var' => '--wbwsw-cb' ) ),
			'c_hover'          => array( 'style', 'color', '#6b7280', __( 'Border colour on hover', 'wbw-variation-swatches' ), array( 'var' => '--wbwsw-ch' ) ),
			'c_selected'       => array( 'style', 'color', '#111827', __( 'Ring of the chosen swatch', 'wbw-variation-swatches' ), array( 'var' => '--wbwsw-cs' ) ),
			'c_bg'             => array( 'style', 'color', '#ffffff', __( 'Label background', 'wbw-variation-swatches' ), array( 'var' => '--wbwsw-bg' ) ),
			'c_text'           => array( 'style', 'color', '#1f2937', __( 'Label text', 'wbw-variation-swatches' ), array( 'var' => '--wbwsw-t' ) ),
			'c_sel_bg'         => array( 'style', 'color', '#111827', __( 'Chosen label background', 'wbw-variation-swatches' ), array( 'var' => '--wbwsw-sb' ) ),
			'c_sel_text'       => array( 'style', 'color', '#ffffff', __( 'Chosen label text', 'wbw-variation-swatches' ), array( 'var' => '--wbwsw-st' ) ),
			'tablet'           => array( 'style', 'number', 100, __( 'Size on tablets (%)', 'wbw-variation-swatches' ), array( 'min' => 50, 'max' => 200 ) ),
			'phone'            => array( 'style', 'number', 105, __( 'Size on phones (%)', 'wbw-variation-swatches' ), array( 'min' => 50, 'max' => 200 ) ),
			'phone_scroll'     => array( 'style', 'check', 0, __( 'On phones: one row that scrolls sideways', 'wbw-variation-swatches' ) ),

			'tip'              => array( 'tooltip', 'check', 1, __( 'Show a tooltip', 'wbw-variation-swatches' ) ),
			'tip_text'         => array( 'tooltip', 'select', 'name', __( 'Text', 'wbw-variation-swatches' ), array( 'choices' => array( 'name' => __( 'Name, such as Blue', 'wbw-variation-swatches' ), 'both' => __( 'Attribute and name, such as Colour: Blue', 'wbw-variation-swatches' ) ) ) ),
			'tip_image'        => array( 'tooltip', 'check', 1, __( 'Show the picture of the option, if it has one', 'wbw-variation-swatches' ) ),
			'tip_size'         => array( 'tooltip', 'number', 110, __( 'Picture size (px)', 'wbw-variation-swatches' ), array( 'min' => 40, 'max' => 300, 'var' => '--wbwsw-ti', 'unit' => 'px' ) ),
			'tip_pos'          => array( 'tooltip', 'select', 'top', __( 'Position', 'wbw-variation-swatches' ), array( 'choices' => array( 'top' => __( 'Above the swatch', 'wbw-variation-swatches' ), 'bottom' => __( 'Below the swatch', 'wbw-variation-swatches' ) ) ) ),
			'tip_font'         => array( 'tooltip', 'number', 13, __( 'Text size (px)', 'wbw-variation-swatches' ), array( 'min' => 10, 'max' => 24, 'var' => '--wbwsw-tf', 'unit' => 'px' ) ),
			'tip_bg'           => array( 'tooltip', 'color', '#111827', __( 'Background', 'wbw-variation-swatches' ), array( 'var' => '--wbwsw-tb' ) ),
			'tip_color'        => array( 'tooltip', 'color', '#ffffff', __( 'Text colour', 'wbw-variation-swatches' ), array( 'var' => '--wbwsw-tc' ) ),

			'loop'             => array( 'archive', 'check', 1, __( 'Show swatches in product lists', 'wbw-variation-swatches' ) ),
			'loop_shop'        => array( 'archive', 'check', 1, __( 'On the shop page and in product search', 'wbw-variation-swatches' ) ),
			'loop_tax'         => array( 'archive', 'check', 1, __( 'On category, tag and brand pages', 'wbw-variation-swatches' ) ),
			'loop_related'     => array( 'archive', 'check', 1, __( 'In lists on product pages, such as related products', 'wbw-variation-swatches' ) ),
			'loop_other'       => array( 'archive', 'check', 1, __( 'In product lists on other pages', 'wbw-variation-swatches' ) ),
			'loop_place'       => array( 'archive', 'select', 'before', __( 'Place', 'wbw-variation-swatches' ), array( 'choices' => array( 'before' => __( 'Above the button', 'wbw-variation-swatches' ), 'after' => __( 'Below the button', 'wbw-variation-swatches' ), 'top' => __( 'Above the picture', 'wbw-variation-swatches' ), 'none' => __( 'Only where I put the shortcode', 'wbw-variation-swatches' ) ) ) ),
			'loop_attrs'       => array( 'archive', 'select', 'all', __( 'Attributes', 'wbw-variation-swatches' ), array( 'choices' => array( 'all' => __( 'All', 'wbw-variation-swatches' ), 'visual' => __( 'Only colours and images', 'wbw-variation-swatches' ), 'first' => __( 'Only the first one', 'wbw-variation-swatches' ) ) ) ),
			'loop_click'       => array( 'archive', 'select', 'choose', __( 'When a swatch is clicked', 'wbw-variation-swatches' ), array( 'choices' => array( 'choose' => __( 'Choose it in the list: picture and price change', 'wbw-variation-swatches' ), 'link' => __( 'Open the product page with it chosen', 'wbw-variation-swatches' ) ) ) ),
			'loop_cart'        => array( 'archive', 'check', 1, __( 'Add to cart from the list once every option is chosen', 'wbw-variation-swatches' ) ),
			'loop_names'       => array( 'archive', 'check', 0, __( 'Show the attribute names', 'wbw-variation-swatches' ) ),
			'loop_limit'       => array( 'archive', 'number', 6, __( 'Swatches per attribute before “+ more”', 'wbw-variation-swatches' ), array( 'min' => 0, 'max' => 100, 'help' => __( '0 shows all of them.', 'wbw-variation-swatches' ) ) ),
			'loop_size'        => array( 'archive', 'number', 75, __( 'Size (%)', 'wbw-variation-swatches' ), array( 'min' => 40, 'max' => 150, 'help' => __( 'Compared with the product page.', 'wbw-variation-swatches' ) ) ),
			'loop_align'       => array( 'archive', 'select', 'auto', __( 'Position of the swatches', 'wbw-variation-swatches' ), array( 'choices' => array( 'auto' => __( 'Like the text of the product card', 'wbw-variation-swatches' ) ) + $align ) ),

			'gallery'          => array( 'advanced', 'check', 1, __( 'Variation gallery: more pictures for each variation', 'wbw-variation-swatches' ), array( 'help' => __( 'Add them in the product, under Variations. The product gallery changes with the choice. WooCommerce 11.1 and newer do this themselves; there, this setting is only for pictures that were added with an older version.', 'wbw-variation-swatches' ) ) ),
			'threshold'        => array( 'advanced', 'number', 100, __( 'Load variations with the page, up to', 'wbw-variation-swatches' ), array( 'min' => 1, 'max' => 500, 'help' => __( 'Products with more variations ask the server after each choice (AJAX). Their swatches cannot be marked as out of stock in advance, and in product lists they open the product page.', 'wbw-variation-swatches' ) ) ),
			'css'              => array( 'advanced', 'css', '', __( 'Additional CSS', 'wbw-variation-swatches' ) ),
			'delete_data'      => array( 'advanced', 'check', 0, __( 'When the plugin is deleted, also delete its settings, swatch colours, images and license key', 'wbw-variation-swatches' ) ),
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

	public static function flush() {
		self::$cache = null;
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
				case 'css':
					// No tags, so the text cannot leave the style element.
					$out[ $key ] = null === $v ? '' : trim( str_replace( '<', '', wp_strip_all_tags( (string) $v ) ) );
					break;
			}
		}
		self::flush();
		return $out;
	}

	/* ------------------------------------------------------------ swatch types */

	public static function types() {
		return array(
			''       => __( 'Automatic', 'wbw-variation-swatches' ),
			'color'  => __( 'Colour', 'wbw-variation-swatches' ),
			'image'  => __( 'Image', 'wbw-variation-swatches' ),
			'label'  => __( 'Label', 'wbw-variation-swatches' ),
			'button' => __( 'Button (wide)', 'wbw-variation-swatches' ),
			'select' => __( 'Normal dropdown', 'wbw-variation-swatches' ),
		);
	}

	public static function clean_type( $type ) {
		return is_string( $type ) && isset( self::types()[ $type ] ) ? $type : '';
	}

	/** @param string $name Attribute name without pa_. */
	public static function attribute_type( $name ) {
		$all = get_option( self::TYPES, array() );
		return is_array( $all ) && isset( $all[ $name ] ) ? self::clean_type( $all[ $name ] ) : '';
	}

	public static function save_attribute_type( $name, $type, $old = '' ) {
		$all = get_option( self::TYPES, array() );
		$all = is_array( $all ) ? $all : array();
		if ( $old && $old !== $name ) {
			unset( $all[ $old ] );
		}
		$all[ $name ] = self::clean_type( $type );
		update_option( self::TYPES, array_filter( $all ) );
	}

	/* ------------------------------------------------------------ styles */

	/** The CSS variables, sizes for tablets and phones, and the owner's own CSS. */
	public static function css() {
		$o   = self::all();
		$css = '';
		foreach ( self::schema() as $key => $f ) {
			if ( isset( $f[4]['var'] ) ) {
				$css .= $f[4]['var'] . ':' . $o[ $key ] . ( isset( $f[4]['unit'] ) ? $f[4]['unit'] : '' ) . ';';
			}
		}
		$css  = ':root{' . $css . '--wbwsw-al:' . $o['align'] . ';--wbwsw-la:' . ( 'auto' === $o['loop_align'] ? 'flex-start' : $o['loop_align'] ) . ';--wbwsw-ls:' . $o['loop_size'] / 100 . ';--wbwsw-z:1}';
		$css .= '@media(max-width:1024px){:root{--wbwsw-z:' . $o['tablet'] / 100 . '}}@media(max-width:767px){:root{--wbwsw-z:' . $o['phone'] / 100 . '}}';
		return $css . $o['css'];
	}

	/** Classes that carry the look. The same ones are used in the preview of the settings page. */
	public static function classes() {
		$o = self::all();
		$c = array( 'wbwsw-s-' . $o['shape'], 'wbwsw-m-' . $o['mark'], 'wbwsw-a-' . $o['motion'], 'wbwsw-o-' . $o['oos'], 'wbwsw-n-' . $o['none'] );
		if ( $o['names'] ) {
			$c[] = 'wbwsw-names';
		}
		if ( $o['phone_scroll'] ) {
			$c[] = 'wbwsw-scroll';
		}
		return implode( ' ', $c );
	}
}
