<?php
/**
 * Every setting in one list: it gives the defaults, the checks and the fields of the settings page.
 *
 * @package WBWProductBadges
 */

defined( 'ABSPATH' ) || exit;

class WBWPB_Options {

	const OPTION = 'wbwpb_options';

	private static $cache = null;

	/**
	 * Key => array( tab, kind, default, label, extra ).
	 * Kinds: check, select (choices), number (min, max), css.
	 */
	public static function schema() {
		return array(
			'enabled'     => array( 'general', 'check', 1, __( 'Show badges in my store', 'wbw-product-badges' ) ),
			'on_shop'     => array( 'general', 'check', 1, __( 'On the shop page', 'wbw-product-badges' ) ),
			'on_cats'     => array( 'general', 'check', 1, __( 'On category, tag and brand pages', 'wbw-product-badges' ) ),
			'on_search'   => array( 'general', 'check', 1, __( 'In search results', 'wbw-product-badges' ) ),
			'on_single'   => array( 'general', 'check', 1, __( 'On the main picture of product pages', 'wbw-product-badges' ) ),
			'on_product'  => array( 'general', 'check', 1, __( 'In related products and upsells on product pages', 'wbw-product-badges' ) ),
			'on_other'    => array( 'general', 'check', 1, __( 'In product lists on all other pages, such as the home page', 'wbw-product-badges' ) ),
			'on_quick'    => array( 'general', 'check', 1, __( 'In the popup of WBW Quick View, when it is active', 'wbw-product-badges' ) ),
			'no_sale'     => array( 'general', 'check', 1, __( 'Hide the sale badge of my theme', 'wbw-product-badges' ), array( 'help' => __( 'Where your own badges are shown, so a product does not say “Sale” twice.', 'wbw-product-badges' ) ) ),
			'no_sold'     => array( 'general', 'check', 1, __( 'Hide the “Out of stock” label that Astra puts on pictures', 'wbw-product-badges' ) ),
			'most'        => array( 'general', 'number', 3, __( 'Most badges on one product', 'wbw-product-badges' ), array( 'min' => 1, 'max' => 10, 'help' => __( 'The badges higher in your list go first.', 'wbw-product-badges' ) ) ),
			'gap'         => array( 'general', 'number', 6, __( 'Space between badges in the same corner (px)', 'wbw-product-badges' ), array( 'min' => 0, 'max' => 40, 'var' => '--wbwpb-gap', 'unit' => 'px' ) ),
			'vary'        => array( 'general', 'select', 'max', __( 'Discount of a product with variations', 'wbw-product-badges' ), array( 'choices' => array( 'max' => __( 'The highest', 'wbw-product-badges' ), 'min' => __( 'The lowest', 'wbw-product-badges' ) ), 'help' => __( 'On the product page the badge follows the variation the shopper chooses.', 'wbw-product-badges' ) ) ),
			'round'       => array( 'general', 'select', 'round', __( 'Percentages', 'wbw-product-badges' ), array( 'choices' => array( 'round' => __( 'Round to the nearest number', 'wbw-product-badges' ), 'floor' => __( 'Always round down', 'wbw-product-badges' ) ) ) ),
			'm_scale'     => array( 'general', 'number', 85, __( 'Size of badges on phones (%)', 'wbw-product-badges' ), array( 'min' => 50, 'max' => 120 ) ),
			'css'         => array( 'advanced', 'css', '', __( 'Additional CSS', 'wbw-product-badges' ), array( 'help' => __( 'Only administrators can change it.', 'wbw-product-badges' ) ) ),
			'delete_data' => array( 'advanced', 'check', 0, __( 'When the plugin is deleted, also delete all badges, settings and the license key', 'wbw-product-badges' ) ),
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
		$o = self::all();
		return ':root{--wbwpb-gap:' . (int) $o['gap'] . 'px;--wbwpb-m:' . ( (int) $o['m_scale'] / 100 ) . '}' . $o['css'];
	}
}
