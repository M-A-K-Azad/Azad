<?php
/**
 * Every setting in one list: it gives the defaults, the checks and the fields of the settings page.
 *
 * @package WBWSizeChart
 */

defined( 'ABSPATH' ) || exit;

class WBWSZ_Options {

	const OPTION = 'wbwsz_options';

	private static $cache = null;

	public static function places() {
		return array(
			'size'   => __( 'Below the size selector', 'wbw-size-chart' ),
			'before' => __( 'Above the selectors and the button', 'wbw-size-chart' ),
			'button' => __( 'Below the “Add to cart” button', 'wbw-size-chart' ),
			'price'  => __( 'Below the price', 'wbw-size-chart' ),
			'meta'   => __( 'Below SKU and categories', 'wbw-size-chart' ),
			'tab'    => __( 'In a tab beside the description', 'wbw-size-chart' ),
			'under'  => __( 'Open on the page, below the product', 'wbw-size-chart' ),
			'none'   => __( 'Nowhere, I use the shortcode or Elementor', 'wbw-size-chart' ),
		);
	}

	public static function layouts() {
		return array(
			'popup' => __( 'Popup in the middle', 'wbw-size-chart' ),
			'side'  => __( 'Panel at the side', 'wbw-size-chart' ),
			'wide'  => __( 'Wide popup, drawing beside the table', 'wbw-size-chart' ),
			'full'  => __( 'Whole screen', 'wbw-size-chart' ),
		);
	}

	/**
	 * Key => array( tab, kind, default, label, extra ).
	 * Kinds: check, select (choices), number (min, max), text, color, css. 'var' names a CSS variable, 'group' a heading above the field.
	 */
	public static function schema() {
		return array(
			'enabled'     => array( 'general', 'check', 1, __( 'Show size charts in my store', 'wbw-size-chart' ) ),
			'place'       => array( 'general', 'select', 'size', __( 'Place on the product page', 'wbw-size-chart' ), array( 'choices' => self::places(), 'help' => __( 'A chart can have its own place. Products without a size selector show the button above “Add to cart”.', 'wbw-size-chart' ) ) ),
			'attrs'       => array( 'general', 'text', 'size, sizes, shoe size', __( 'Names of my size attributes', 'wbw-size-chart' ), array( 'help' => __( 'With commas between them. Used to find the size selector and the size the shopper chose.', 'wbw-size-chart' ) ) ),
			'many'        => array( 'general', 'select', 'one', __( 'When several charts fit a product', 'wbw-size-chart' ), array( 'choices' => array( 'one' => __( 'One button, charts to choose from inside', 'wbw-size-chart' ), 'each' => __( 'One button for each chart', 'wbw-size-chart' ), 'first' => __( 'Only the first chart of my list', 'wbw-size-chart' ) ) ) ),
			't_button'    => array( 'general', 'text', '', __( 'Text of the button', 'wbw-size-chart' ), array( 'hint' => __( 'Size guide', 'wbw-size-chart' ) ) ),
			't_tab'       => array( 'general', 'text', '', __( 'Name of the product tab', 'wbw-size-chart' ), array( 'hint' => __( 'Size guide', 'wbw-size-chart' ) ) ),
			'switch'      => array( 'general', 'check', 1, __( 'Let shoppers switch between cm and inches', 'wbw-size-chart' ), array( 'group' => __( 'Units and countries', 'wbw-size-chart' ), 'help' => __( 'You enter one unit; the other one is calculated. Works for cm, mm, inches, kg and pounds.', 'wbw-size-chart' ) ) ),
			'start'       => array( 'general', 'select', 'auto', __( 'Unit shown first', 'wbw-size-chart' ), array( 'choices' => array( 'auto' => __( 'By the region of the browser: inches for the USA, otherwise as entered', 'wbw-size-chart' ), 'own' => __( 'As entered', 'wbw-size-chart' ), 'met' => __( 'cm and kg', 'wbw-size-chart' ), 'imp' => __( 'Inches and pounds', 'wbw-size-chart' ) ), 'help' => __( 'A shopper who switches sees the same unit next time.', 'wbw-size-chart' ) ) ),
			'r_met'       => array( 'general', 'select', '0.5', __( 'Round calculated cm, mm and kg to', 'wbw-size-chart' ), array( 'choices' => array( '1' => '1', '0.5' => '0.5', '0.1' => '0.1' ) ) ),
			'r_imp'       => array( 'general', 'select', '0.1', __( 'Round calculated inches and pounds to', 'wbw-size-chart' ), array( 'choices' => array( '1' => '1', '0.5' => '0.5', '0.25' => '0.25', '0.1' => '0.1' ) ) ),
			'country'     => array( 'general', 'check', 1, __( 'Open the table for the shopper’s country first', 'wbw-size-chart' ), array( 'help' => __( 'For charts where tables have countries. The region of the browser is used; nothing is sent anywhere.', 'wbw-size-chart' ) ) ),
			'mark'        => array( 'general', 'check', 1, __( 'Highlight the size the shopper has chosen', 'wbw-size-chart' ) ),

			'btn'         => array( 'design', 'select', 'link', __( 'Style', 'wbw-size-chart' ), array( 'group' => __( 'Button', 'wbw-size-chart' ), 'choices' => array( 'link' => __( 'Link', 'wbw-size-chart' ), 'line' => __( 'Outline', 'wbw-size-chart' ), 'fill' => __( 'Filled', 'wbw-size-chart' ), 'pill' => __( 'Filled, round', 'wbw-size-chart' ) ) ) ),
			'icon'        => array( 'design', 'select', 'ruler', __( 'Icon', 'wbw-size-chart' ), array( 'choices' => array( 'ruler' => __( 'Ruler', 'wbw-size-chart' ), 'tape' => __( 'Measuring tape', 'wbw-size-chart' ), 'shirt' => __( 'T-shirt', 'wbw-size-chart' ), 'table' => __( 'Table', 'wbw-size-chart' ), 'none' => __( 'None', 'wbw-size-chart' ) ) ) ),
			'c_btn'       => array( 'design', 'color', '#0f766e', __( 'Button', 'wbw-size-chart' ), array( 'var' => '--wbwsz-b' ) ),
			'c_btn_t'     => array( 'design', 'color', '#ffffff', __( 'Text of filled buttons', 'wbw-size-chart' ), array( 'var' => '--wbwsz-bt' ) ),
			'f_btn'       => array( 'design', 'number', 15, __( 'Letters (px)', 'wbw-size-chart' ), array( 'min' => 10, 'max' => 28, 'var' => '--wbwsz-bf', 'unit' => 'px' ) ),
			'layout'      => array( 'design', 'select', 'popup', __( 'On computers', 'wbw-size-chart' ), array( 'group' => __( 'Popup', 'wbw-size-chart' ), 'choices' => self::layouts() ) ),
			'm_layout'    => array( 'design', 'select', 'sheet', __( 'On phones', 'wbw-size-chart' ), array( 'choices' => array( 'sheet' => __( 'Sheet from the bottom', 'wbw-size-chart' ), 'full' => __( 'Whole screen', 'wbw-size-chart' ) ) ) ),
			'side'        => array( 'design', 'select', 'end', __( 'Side of the panel', 'wbw-size-chart' ), array( 'choices' => array( 'end' => __( 'Right', 'wbw-size-chart' ), 'start' => __( 'Left', 'wbw-size-chart' ) ) ) ),
			'width'       => array( 'design', 'number', 720, __( 'Width (px)', 'wbw-size-chart' ), array( 'min' => 320, 'max' => 1400, 'var' => '--wbwsz-w', 'unit' => 'px' ) ),
			'radius'      => array( 'design', 'number', 16, __( 'Corners (px)', 'wbw-size-chart' ), array( 'min' => 0, 'max' => 40, 'var' => '--wbwsz-r', 'unit' => 'px' ) ),
			'anim'        => array( 'design', 'select', 'rise', __( 'Movement', 'wbw-size-chart' ), array( 'choices' => array( 'rise' => __( 'Slide in', 'wbw-size-chart' ), 'zoom' => __( 'Zoom in', 'wbw-size-chart' ), 'fade' => __( 'Fade in', 'wbw-size-chart' ), 'none' => __( 'None', 'wbw-size-chart' ) ) ) ),
			'c_bg'        => array( 'design', 'color', '#ffffff', __( 'Background', 'wbw-size-chart' ), array( 'var' => '--wbwsz-bg' ) ),
			'c_text'      => array( 'design', 'color', '#1f2937', __( 'Text', 'wbw-size-chart' ), array( 'var' => '--wbwsz-t' ) ),
			'c_main'      => array( 'design', 'color', '#0f766e', __( 'Tabs, letters and chosen size', 'wbw-size-chart' ), array( 'var' => '--wbwsz-m' ) ),
			'c_veil'      => array( 'design', 'number', 55, __( 'Darkness behind the popup (%)', 'wbw-size-chart' ), array( 'min' => 0, 'max' => 90, 'var' => '--wbwsz-v', 'unit' => '%' ) ),
			'table'       => array( 'design', 'select', 'stripe', __( 'Style', 'wbw-size-chart' ), array( 'group' => __( 'Table', 'wbw-size-chart' ), 'choices' => array( 'stripe' => __( 'Stripes', 'wbw-size-chart' ), 'lines' => __( 'Lines', 'wbw-size-chart' ), 'grid' => __( 'Grid', 'wbw-size-chart' ), 'cards' => __( 'Separate rows', 'wbw-size-chart' ), 'plain' => __( 'Plain', 'wbw-size-chart' ) ) ) ),
			'm_table'     => array( 'design', 'select', 'scroll', __( 'On phones', 'wbw-size-chart' ), array( 'choices' => array( 'scroll' => __( 'Scroll sideways, sizes stay in view', 'wbw-size-chart' ), 'cards' => __( 'One card for each size', 'wbw-size-chart' ) ) ) ),
			'align'       => array( 'design', 'select', 'center', __( 'Values', 'wbw-size-chart' ), array( 'choices' => array( 'center' => __( 'Centred', 'wbw-size-chart' ), 'start' => __( 'Left', 'wbw-size-chart' ) ) ) ),
			'cross'       => array( 'design', 'check', 1, __( 'Highlight row and column under the mouse', 'wbw-size-chart' ) ),
			'f_table'     => array( 'design', 'number', 15, __( 'Letters (px)', 'wbw-size-chart' ), array( 'min' => 10, 'max' => 24, 'var' => '--wbwsz-f', 'unit' => 'px' ) ),
			'pad'         => array( 'design', 'number', 11, __( 'Space in cells (px)', 'wbw-size-chart' ), array( 'min' => 3, 'max' => 30, 'var' => '--wbwsz-p', 'unit' => 'px' ) ),
			'c_head'      => array( 'design', 'color', '#111827', __( 'Heading row', 'wbw-size-chart' ), array( 'var' => '--wbwsz-h' ) ),
			'c_head_t'    => array( 'design', 'color', '#ffffff', __( 'Text of the heading row', 'wbw-size-chart' ), array( 'var' => '--wbwsz-ht' ) ),
			'c_stripe'    => array( 'design', 'color', '#f3f4f6', __( 'Stripes and cards', 'wbw-size-chart' ), array( 'var' => '--wbwsz-s' ) ),
			'c_line'      => array( 'design', 'color', '#e5e7eb', __( 'Lines', 'wbw-size-chart' ), array( 'var' => '--wbwsz-l' ) ),

			'css'         => array( 'advanced', 'css', '', __( 'Additional CSS', 'wbw-size-chart' ), array( 'help' => __( 'Only administrators can change it.', 'wbw-size-chart' ) ) ),
			'delete_data' => array( 'advanced', 'check', 0, __( 'When the plugin is deleted, also delete all size charts, settings and the license key', 'wbw-size-chart' ) ),
		);
	}

	/** Ready-made designs: name and what they change. */
	public static function designs() {
		return array(
			'standard' => array( __( 'Standard', 'wbw-size-chart' ), array() ),
			'light'    => array( __( 'Light', 'wbw-size-chart' ), array( 'btn' => 'link', 'table' => 'lines', 'c_btn' => '#111827', 'c_main' => '#111827', 'c_head' => '#ffffff', 'c_head_t' => '#111827', 'radius' => 4 ) ),
			'soft'     => array( __( 'Soft', 'wbw-size-chart' ), array( 'btn' => 'pill', 'table' => 'cards', 'c_btn' => '#9d174d', 'c_main' => '#9d174d', 'c_head' => '#fce7f3', 'c_head_t' => '#831843', 'c_stripe' => '#fdf2f8', 'c_line' => '#fbcfe8', 'c_text' => '#3f1d2e', 'radius' => 24, 'layout' => 'side', 'width' => 560 ) ),
			'sport'    => array( __( 'Sport', 'wbw-size-chart' ), array( 'btn' => 'fill', 'table' => 'grid', 'c_btn' => '#1d4ed8', 'c_main' => '#1d4ed8', 'c_head' => '#1d4ed8', 'c_stripe' => '#eff6ff', 'c_line' => '#bfdbfe', 'radius' => 8, 'layout' => 'wide', 'width' => 1000 ) ),
			'dark'     => array( __( 'Dark', 'wbw-size-chart' ), array( 'btn' => 'line', 'table' => 'stripe', 'c_btn' => '#111827', 'c_bg' => '#111827', 'c_text' => '#f3f4f6', 'c_main' => '#fbbf24', 'c_head' => '#fbbf24', 'c_head_t' => '#111827', 'c_stripe' => '#1f2937', 'c_line' => '#374151' ) ),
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

	/** Other values for this request only: the preview shows what is not saved yet. */
	public static function pretend( $values ) {
		self::$cache = $values;
	}

	/** Checks every value. Used for the form, for imports, the preview and anything else that saves the option. */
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
				case 'text':
					$out[ $key ] = null === $v ? $f[2] : mb_substr( sanitize_text_field( (string) $v ), 0, 200 );
					break;
				case 'color':
					$color       = sanitize_hex_color( (string) $v );
					$out[ $key ] = $color ? $color : $f[2];
					break;
				case 'css':
					// No tags, so the text cannot leave the style element. Shop managers keep the administrator's text.
					$out[ $key ] = current_user_can( 'manage_options' ) || ! did_action( 'admin_init' )
						? ( null === $v ? '' : trim( str_replace( '<', '', wp_strip_all_tags( (string) $v ) ) ) )
						: ( is_array( $was ) && isset( $was[ $key ] ) ? $was[ $key ] : '' );
					break;
			}
		}
		self::$cache = null;
		return $out;
	}

	/** A text of the settings, or the plugin's own words when it is empty. */
	public static function text( $key ) {
		$v = self::get( $key );
		return '' !== $v ? $v : self::schema()[ $key ][4]['hint'];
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
