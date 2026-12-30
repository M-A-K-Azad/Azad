<?php
/**
 * The parts of the dashboard that only this plugin has: style presets and the way prices are written.
 *
 * @package WBWPricingTable
 */

defined( 'ABSPATH' ) || exit;

class WBWPT_Screens {

	public static function init() {
		add_action( 'admin_post_wbwpt_styles', array( __CLASS__, 'post_styles' ) );
	}

	public static function tabs() {
		return array( 'styles' => __( 'Style presets', 'wbw-pricing-table' ) );
	}

	public static function kinds() {
		return array(
			'page'  => array( __( 'Pages with prices', 'wbw-pricing-table' ), __( 'They are made as a draft, so nobody sees them until you publish.', 'wbw-pricing-table' ) ),
			'table' => array( __( 'Tables and lists', 'wbw-pricing-table' ), __( 'They become an Elementor template. Insert it on any page with the folder button in Elementor.', 'wbw-pricing-table' ) ),
		);
	}

	public static function steps() {
		return array(
			array( __( 'Your first pricing table', 'wbw-pricing-table' ), array( __( 'Open a page in Elementor and drag “Pricing Table” onto it, or begin with a design under Templates.', 'wbw-pricing-table' ), __( 'Open a plan on the left: name, features, button, price and look. Write one feature per line; “- ” in front means not included.', 'wbw-pricing-table' ), __( 'Set a link for every button and publish the page.', 'wbw-pricing-table' ) ) ),
			array( __( 'Monthly and yearly', 'wbw-pricing-table' ), array( __( 'Under “Billing periods” choose two or three periods and name them.', 'wbw-pricing-table' ), __( 'Leave the second price empty to have it calculated with your reduction, or write your own price.', 'wbw-pricing-table' ), __( 'Several tables on one page change together. Give them different groups if they should not.', 'wbw-pricing-table' ) ) ),
			array( __( 'Prices from WooCommerce', 'wbw-pricing-table' ), array( __( 'In the plan open “Price” and choose “WooCommerce product”.', 'wbw-pricing-table' ), __( 'Choose a product for each period. Price, reduced price and currency follow the product.', 'wbw-pricing-table' ), __( 'The button puts the product into the cart, unless you write a link of your own.', 'wbw-pricing-table' ) ) ),
			array( __( 'One look everywhere', 'wbw-pricing-table' ), array( __( 'Under “Style presets” make a style with your colours.', 'wbw-pricing-table' ), __( 'Choose it in each widget under “Look”.', 'wbw-pricing-table' ), __( 'Change the style here later, and all tables that use it change with it.', 'wbw-pricing-table' ) ) ),
		);
	}

	/* ------------------------------------------------------------ style presets */

	private static function fields() {
		return array( 1 => __( 'Main colour', 'wbw-pricing-table' ), 2 => __( 'Card', 'wbw-pricing-table' ), 3 => __( 'Text', 'wbw-pricing-table' ), 4 => __( 'Small text', 'wbw-pricing-table' ), 5 => __( 'Lines', 'wbw-pricing-table' ), 6 => __( 'Highlighted card', 'wbw-pricing-table' ), 7 => __( 'Text on it', 'wbw-pricing-table' ) );
	}

	/** A small picture of a style. */
	private static function sample( $v ) {
		$c = '<span class="wbwpt-s-n"></span><span class="wbwpt-s-p">$19</span><span class="wbwpt-s-l"></span><span class="wbwpt-s-l"></span><span class="wbwpt-s-b"></span>';
		return '<span class="wbwpt-sample" aria-hidden="true" style="' . esc_attr( WBWPT_Styles::vars( $v ) ) . '"><span>' . $c . '</span><span class="is-top">' . $c . '</span></span>';
	}

	private static function editor( $key, $v ) {
		$n = 'styles[' . $key . ']';
		echo '<li class="wbwpt-style" data-style>' . self::sample( $v ) . '<div class="wbwpt-style-f"><label class="is-name">' . esc_html__( 'Name', 'wbw-pricing-table' ) . '<input type="text" maxlength="40" name="' . esc_attr( $n ) . '[0]" value="' . esc_attr( $v[0] ) . '"></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		foreach ( self::fields() as $i => $label ) {
			echo '<label><input type="color" data-c="' . (int) $i . '" name="' . esc_attr( $n . '[' . $i . ']' ) . '" value="' . esc_attr( $v[ $i ] ) . '"> ' . esc_html( $label ) . '</label>';
		}
		echo '<label>' . esc_html__( 'Round corners', 'wbw-pricing-table' ) . ' <input type="number" min="0" max="60" data-c="8" name="' . esc_attr( $n ) . '[8]" value="' . (int) $v[8] . '"></label><p class="wbwpt-warn" role="status" data-warn></p><button type="button" class="button-link is-del" data-del>' . esc_html__( 'Remove this style', 'wbw-pricing-table' ) . '</button></div></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function tab_styles() {
		$own = WBWPT_Options::get( 'styles' );
		$all = WBWPT_Styles::own_and_ready();
		echo '<h2>' . esc_html__( 'Your styles', 'wbw-pricing-table' ) . '</h2><p>' . esc_html__( 'Choose a style in each widget under “Look”. If you change it here, all tables that use it change with it.', 'wbw-pricing-table' ) . '</p>';
		WBWPT_Admin::form( 'styles' );
		echo '<ul class="wbwpt-styles" data-styles data-max="' . (int) WBWPT_Styles::MAX . '" data-low="' . esc_attr__( 'Hard to read: these colours are too similar.', 'wbw-pricing-table' ) . '">';
		foreach ( $own as $k => $v ) {
			self::editor( $k, $v );
		}
		echo '</ul><p data-none' . ( $own ? ' hidden' : '' ) . '>' . esc_html__( 'You have no style of your own yet.', 'wbw-pricing-table' ) . '</p><p class="wbwpt-add"><label>' . esc_html__( 'Begin with', 'wbw-pricing-table' ) . ' <select data-from>';
		foreach ( $all as $k => $v ) {
			echo '<option value="' . esc_attr( wp_json_encode( $v ) ) . '">' . esc_html( $v[0] ) . '</option>';
		}
		echo '</select></label> <button type="button" class="button" data-new>' . esc_html__( 'Add a style', 'wbw-pricing-table' ) . '</button></p><template data-tpl>';
		self::editor( 'KEY', reset( $all ) );
		echo '</template>';
		WBWPT_Admin::save();
		echo '<h2>' . esc_html__( 'Styles that are included', 'wbw-pricing-table' ) . '</h2><ul class="wbwpt-ready">';
		foreach ( array_diff_key( $all, $own ) as $v ) {
			echo '<li>' . self::sample( $v ) . '<b>' . esc_html( $v[0] ) . '</b></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</ul>';
	}

	public static function post_styles() {
		WBWPT_Admin::check( 'styles' );
		$raw = isset( $_POST['styles'] ) && is_array( $_POST['styles'] ) ? wp_unslash( $_POST['styles'] ) : array(); // phpcs:ignore WordPress.Security -- checked above, cleaned in WBWPT_Styles::clean().
		WBWPT_Options::save( array( 'styles' => $raw ) );
		WBWPT_Admin::back( 'saved', 'styles' );
	}

	/* ------------------------------------------------------------ settings */

	public static function settings_in() {
		$out = array();
		foreach ( array( 'cur', 'pos', 'fmt' ) as $k ) {
			$out[ $k ] = isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked by WBWPT_Admin.
		}
		return $out;
	}

	private static function select( $label, $name, $options ) {
		$now = WBWPT_Options::get( $name );
		echo '<p><label class="wbwpt-set"><span>' . esc_html( $label ) . '</span><select name="' . esc_attr( $name ) . '">';
		foreach ( $options as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $k, $now, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select></label></p>';
	}

	public static function settings_out() {
		$cur = array();
		foreach ( WBWPT_Price::currencies() as $k => $v ) {
			$cur[ $k ] = $k . ' (' . $v . ')';
		}
		echo '<h2>' . esc_html__( 'How prices are written', 'wbw-pricing-table' ) . '</h2><p>' . esc_html__( 'For all tables. Each widget can have its own currency.', 'wbw-pricing-table' ) . '</p>';
		self::select( __( 'Currency', 'wbw-pricing-table' ), 'cur', $cur );
		self::select( __( 'Place of the sign', 'wbw-pricing-table' ), 'pos', WBWPT_Price::places() );
		self::select( __( 'Numbers', 'wbw-pricing-table' ), 'fmt', WBWPT_Price::formats() );
	}
}
