<?php
/**
 * The settings: their list, their standard values and their checks.
 *
 * @package WBWCheckoutFieldEditor
 */

defined( 'ABSPATH' ) || exit;

class WBWCF_Options {

	const OPTION = 'wbwcf_options';

	private static $cache = null;

	/** key => tab, kind, standard value, label, extra. */
	public static function schema() {
		$px = array( 'unit' => 'px' );
		return array(
			'full'        => array( 'settings', 'check', 0, __( 'Use the classic checkout form, where all features work', 'wbw-checkout-field-editor' ), array( 'help' => __( 'For stores whose checkout page has the newer WooCommerce checkout block. The page itself is not changed: turn this off and the block is back.', 'wbw-checkout-field-editor' ) ) ),
			'show_prices' => array( 'settings', 'check', 1, __( 'Show the extra price behind fields and choices, such as (+$5.00)', 'wbw-checkout-field-editor' ) ),
			'no_optional' => array( 'settings', 'check', 0, __( 'Do not write “(optional)” behind fields that may stay empty', 'wbw-checkout-field-editor' ) ),
			'live'        => array( 'settings', 'check', 1, __( 'Show mistakes under a field as soon as the customer leaves it', 'wbw-checkout-field-editor' ) ),
			'title'       => array( 'settings', 'text', '', __( 'Heading in emails and on order pages', 'wbw-checkout-field-editor' ), array( 'hint' => __( 'Additional details', 'wbw-checkout-field-editor' ) ) ),
			'mb'          => array( 'settings', 'number', 10, __( 'Largest file a customer can upload (MB)', 'wbw-checkout-field-editor' ), array( 'min' => 1, 'max' => 500, 'help' => __( 'Your server may allow less. Each upload field can have a lower limit.', 'wbw-checkout-field-editor' ) ) ),
			'files_days'  => array( 'settings', 'number', 0, __( 'Delete uploaded files this many days after the order', 'wbw-checkout-field-editor' ), array( 'min' => 0, 'max' => 3650, 'help' => __( '0 keeps them. Files of orders that were never placed are deleted after one day.', 'wbw-checkout-field-editor' ) ) ),
			'look'        => array( 'style', 'select', 'theme', __( 'Look of the fields', 'wbw-checkout-field-editor' ), array( 'choices' => array( 'theme' => __( 'As in your theme', 'wbw-checkout-field-editor' ), 'own' => __( 'My own, set below', 'wbw-checkout-field-editor' ) ) ) ),
			'accent'      => array( 'style', 'color', '#0f766e', __( 'Highlight colour', 'wbw-checkout-field-editor' ), array( 'var' => '--wbwcf-a', 'help' => __( 'For chosen buttons, the upload box and the field in use. It is used with the look of your theme too.', 'wbw-checkout-field-editor' ) ) ),
			'bg'          => array( 'style', 'color', '#ffffff', __( 'Field background', 'wbw-checkout-field-editor' ), array( 'var' => '--wbwcf-bg' ) ),
			'ink'         => array( 'style', 'color', '#111827', __( 'Text in the fields', 'wbw-checkout-field-editor' ), array( 'var' => '--wbwcf-c' ) ),
			'line'        => array( 'style', 'color', '#9ca3af', __( 'Border', 'wbw-checkout-field-editor' ), array( 'var' => '--wbwcf-l' ) ),
			'radius'      => array( 'style', 'number', 8, __( 'Corners (px)', 'wbw-checkout-field-editor' ), array( 'min' => 0, 'max' => 40, 'var' => '--wbwcf-r' ) + $px ),
			'height'      => array( 'style', 'number', 46, __( 'Height of the fields (px)', 'wbw-checkout-field-editor' ), array( 'min' => 32, 'max' => 80, 'var' => '--wbwcf-h' ) + $px ),
			'font'        => array( 'style', 'number', 16, __( 'Text size (px)', 'wbw-checkout-field-editor' ), array( 'min' => 12, 'max' => 24, 'var' => '--wbwcf-f', 'help' => __( 'With less than 16, iPhones zoom in when a field is tapped.', 'wbw-checkout-field-editor' ) ) + $px ),
			'delete_data' => array( 'tools', 'check', 0, __( 'When this plugin is deleted, also delete its settings, the answers in orders and the uploaded files', 'wbw-checkout-field-editor' ) ),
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
				default:
					$out[ $key ] = null === $v ? '' : sanitize_text_field( (string) $v );
			}
		}
		self::flush();
		return $out;
	}

	public static function css() {
		$o   = self::all();
		$css = '';
		foreach ( self::schema() as $key => $f ) {
			if ( isset( $f[4]['var'] ) ) {
				$css .= $f[4]['var'] . ':' . $o[ $key ] . ( isset( $f[4]['unit'] ) ? $f[4]['unit'] : '' ) . ';';
			}
		}
		$css = ':root{' . $css . '}';
		if ( $o['no_optional'] ) {
			$css .= 'form.checkout .optional{display:none}';
		}
		if ( 'own' === $o['look'] ) {
			$in   = 'form.checkout .form-row :is(input.input-text,select,textarea,.select2-selection)';
			$css .= $in . '{box-sizing:border-box;min-height:var(--wbwcf-h);padding:8px 14px;border:1px solid var(--wbwcf-l);border-radius:var(--wbwcf-r);background-color:var(--wbwcf-bg);color:var(--wbwcf-c);font-size:var(--wbwcf-f);box-shadow:none}form.checkout .form-row .select2-selection .select2-selection__rendered{padding:0;color:inherit;line-height:calc(var(--wbwcf-h) - 18px)}form.checkout .form-row .select2-selection .select2-selection__arrow{height:100%}' . $in . ':focus{border-color:var(--wbwcf-a);outline:2px solid var(--wbwcf-a);outline-offset:0}';
		}
		return $css;
	}
}
