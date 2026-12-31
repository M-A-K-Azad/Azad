<?php
/**
 * The parts of the dashboard that only this plugin has: style presets.
 *
 * @package WBWInteractiveImage
 */

defined( 'ABSPATH' ) || exit;

class WBWII_Screens {

	public static function init() {
		add_action( 'admin_post_wbwii_styles', array( __CLASS__, 'post_styles' ) );
	}

	public static function tabs() {
		return array( 'styles' => __( 'Style presets', 'wbw-interactive-image' ) );
	}

	public static function kinds() {
		return array(
			'page'  => array( __( 'Pages', 'wbw-interactive-image' ), __( 'They are made as a draft, so nobody sees them until you publish.', 'wbw-interactive-image' ) ),
			'image' => array( __( 'Pictures with points', 'wbw-interactive-image' ), __( 'They become an Elementor template. Insert it on any page with the folder button in Elementor, and replace the picture with your own.', 'wbw-interactive-image' ) ),
		);
	}

	public static function steps() {
		return array(
			array( __( 'Your first picture with points', 'wbw-interactive-image' ), array( __( 'Open a page in Elementor and drag “Interactive Image” onto it. Choose your picture.', 'wbw-interactive-image' ), __( 'Double-click on the picture to add a point, and drag points to their place.', 'wbw-interactive-image' ), __( 'Open the point on the left under “Points” and write its title and text.', 'wbw-interactive-image' ) ) ),
			array( __( 'Products from WooCommerce', 'wbw-interactive-image' ), array( __( 'In the point choose “WooCommerce product” and then the product. Name, price, picture and button follow it.', 'wbw-interactive-image' ), __( 'Use “Shop the Look” if you also want a list next to the picture and one button for all products.', 'wbw-interactive-image' ), __( 'Products that need a choice, such as a size, get a button to their page.', 'wbw-interactive-image' ) ) ),
			array( __( 'From picture to picture', 'wbw-interactive-image' ), array( __( 'Drag “Linked Pictures” onto the page and add your pictures.', 'wbw-interactive-image' ), __( 'Give every point the number of its picture. Choose “Show another picture” for points that lead on.', 'wbw-interactive-image' ), __( 'With “Show in the editor” you choose the picture you are working on.', 'wbw-interactive-image' ) ) ),
			array( __( 'Phones', 'wbw-interactive-image' ), array( __( 'Points keep their place in the picture on every screen, also if you cut the picture with “Shape”.', 'wbw-interactive-image' ), __( 'To place a point differently on phones, choose the phone view in Elementor and drag it there.', 'wbw-interactive-image' ), __( 'Under “Small windows” you can let them open at the bottom of the screen on phones.', 'wbw-interactive-image' ) ) ),
			array( __( 'One look everywhere', 'wbw-interactive-image' ), array( __( 'Under “Style presets” make a style with your colours.', 'wbw-interactive-image' ), __( 'Choose it in each widget under “Look of the points”.', 'wbw-interactive-image' ), __( 'Change the style here later, and all pictures that use it change with it.', 'wbw-interactive-image' ) ) ),
		);
	}

	/* ------------------------------------------------------------ style presets */

	private static function fields() {
		return array( 1 => __( 'Points', 'wbw-interactive-image' ), 2 => __( 'Window', 'wbw-interactive-image' ), 3 => __( 'Text', 'wbw-interactive-image' ), 4 => __( 'Small text', 'wbw-interactive-image' ), 5 => __( 'Button', 'wbw-interactive-image' ) );
	}

	/** A small picture of a style. */
	private static function sample( $v ) {
		return '<span class="wbwii-sample" aria-hidden="true" style="' . esc_attr( WBWII_Styles::vars( $v ) ) . '"><span class="wbwii-s-w"><span class="wbwii-s-n"></span><span class="wbwii-s-l"></span><span class="wbwii-s-l"></span><span class="wbwii-s-b"></span></span><span class="wbwii-s-p">+</span></span>';
	}

	private static function editor( $key, $v ) {
		$n = 'styles[' . $key . ']';
		echo '<li class="wbwii-style" data-style>' . self::sample( $v ) . '<div class="wbwii-style-f"><label class="is-name">' . esc_html__( 'Name', 'wbw-interactive-image' ) . '<input type="text" maxlength="40" name="' . esc_attr( $n ) . '[0]" value="' . esc_attr( $v[0] ) . '"></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		foreach ( self::fields() as $i => $label ) {
			echo '<label><input type="color" data-c="' . (int) $i . '" name="' . esc_attr( $n . '[' . $i . ']' ) . '" value="' . esc_attr( $v[ $i ] ) . '"> ' . esc_html( $label ) . '</label>';
		}
		echo '<label>' . esc_html__( 'Round corners', 'wbw-interactive-image' ) . ' <input type="number" min="0" max="60" data-c="6" name="' . esc_attr( $n ) . '[6]" value="' . (int) $v[6] . '"></label><p class="wbwii-warn" role="status" data-warn></p><button type="button" class="button-link is-del" data-del>' . esc_html__( 'Remove this style', 'wbw-interactive-image' ) . '</button></div></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function tab_styles() {
		$own = WBWII_Options::get( 'styles' );
		$all = WBWII_Styles::own_and_ready();
		echo '<h2>' . esc_html__( 'Your styles', 'wbw-interactive-image' ) . '</h2><p>' . esc_html__( 'Choose a style in each widget under “Look of the points”. If you change it here, all pictures that use it change with it.', 'wbw-interactive-image' ) . '</p>';
		WBWII_Admin::form( 'styles' );
		echo '<ul class="wbwii-styles" data-styles data-max="' . (int) WBWII_Styles::MAX . '" data-low="' . esc_attr__( 'Hard to read: these colours are too similar.', 'wbw-interactive-image' ) . '">';
		foreach ( $own as $k => $v ) {
			self::editor( $k, $v );
		}
		echo '</ul><p data-none' . ( $own ? ' hidden' : '' ) . '>' . esc_html__( 'You have no style of your own yet.', 'wbw-interactive-image' ) . '</p><p class="wbwii-add"><label>' . esc_html__( 'Begin with', 'wbw-interactive-image' ) . ' <select data-from>';
		foreach ( $all as $v ) {
			echo '<option value="' . esc_attr( wp_json_encode( $v ) ) . '">' . esc_html( $v[0] ) . '</option>';
		}
		echo '</select></label> <button type="button" class="button" data-new>' . esc_html__( 'Add a style', 'wbw-interactive-image' ) . '</button></p><template data-tpl>';
		self::editor( 'KEY', reset( $all ) );
		echo '</template>';
		WBWII_Admin::save();
		echo '<h2>' . esc_html__( 'Styles that are included', 'wbw-interactive-image' ) . '</h2><ul class="wbwii-ready">';
		foreach ( array_diff_key( $all, $own ) as $v ) {
			echo '<li>' . self::sample( $v ) . '<b>' . esc_html( $v[0] ) . '</b></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</ul>';
	}

	public static function post_styles() {
		WBWII_Admin::check( 'styles' );
		$raw = isset( $_POST['styles'] ) && is_array( $_POST['styles'] ) ? wp_unslash( $_POST['styles'] ) : array(); // phpcs:ignore WordPress.Security -- checked above, cleaned in WBWII_Styles::clean().
		WBWII_Options::save( array( 'styles' => $raw ) );
		WBWII_Admin::back( 'saved', 'styles' );
	}

	/* ------------------------------------------------------------ settings */

	public static function settings_in() {
		return array();
	}

	public static function settings_out() {
	}
}
