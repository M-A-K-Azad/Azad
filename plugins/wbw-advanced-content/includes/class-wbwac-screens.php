<?php
/**
 * The parts of the dashboard that only this plugin has: style presets.
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

class WBWAC_Screens {

	public static function init() {
		add_action( 'admin_post_wbwac_styles', array( __CLASS__, 'post_styles' ) );
	}

	public static function tabs() {
		return array( 'styles' => __( 'Style presets', 'wbw-advanced-content' ) );
	}

	public static function kinds() {
		return array(
			'page' => array( __( 'Pages', 'wbw-advanced-content' ), __( 'They are made as a draft, so nobody sees them until you publish.', 'wbw-advanced-content' ) ),
			'part' => array( __( 'Parts of a page', 'wbw-advanced-content' ), __( 'They become an Elementor template. Insert it on any page with the folder button in Elementor.', 'wbw-advanced-content' ) ),
		);
	}

	public static function steps() {
		return array(
			array( __( 'Your first widget', 'wbw-advanced-content' ), array( __( 'Open a page in Elementor and look for “WBW Advanced Content” on the left.', 'wbw-advanced-content' ), __( 'Drag a widget onto the page. It comes with examples that you replace with your own texts.', 'wbw-advanced-content' ), __( 'Under “Look” you choose the style, and under “Style” colours, fonts and spaces.', 'wbw-advanced-content' ) ) ),
			array( __( 'Questions and answers', 'wbw-advanced-content' ), array( __( 'Drag “Accordion” onto the page and write your questions and answers.', 'wbw-advanced-content' ), __( 'Turn on “Belongs to the entry above” to put an entry inside another one.', 'wbw-advanced-content' ), __( 'Give an entry an address, such as “delivery”. Then a link to #delivery opens it.', 'wbw-advanced-content' ) ) ),
			array( __( 'Tabs from your posts', 'wbw-advanced-content' ), array( __( 'In “Tabs” choose “Posts, pages or products” or “Categories with their newest posts” under “Entries”.', 'wbw-advanced-content' ), __( 'Choose the kind and the categories. New posts appear by themselves.', 'wbw-advanced-content' ), __( 'Accordion and Timeline can show your posts too.', 'wbw-advanced-content' ) ) ),
			array( __( 'More than text inside', 'wbw-advanced-content' ), array( __( 'Make a template under Templates > Saved Templates, for example with a table or a form.', 'wbw-advanced-content' ), __( 'Choose “Elementor template” as the content of a tab, an accordion entry, a switch or the hidden text.', 'wbw-advanced-content' ), __( 'If you change the template, every place that shows it changes.', 'wbw-advanced-content' ) ) ),
			array( __( 'One look everywhere', 'wbw-advanced-content' ), array( __( 'Under “Style presets” make a style with your colours.', 'wbw-advanced-content' ), __( 'Choose it in each widget under “Look”.', 'wbw-advanced-content' ), __( 'Change the style here later, and all widgets that use it change with it.', 'wbw-advanced-content' ) ) ),
		);
	}

	/* ------------------------------------------------------------ style presets */

	private static function fields() {
		return array( 1 => __( 'Accent', 'wbw-advanced-content' ), 2 => __( 'Box', 'wbw-advanced-content' ), 3 => __( 'Text', 'wbw-advanced-content' ), 4 => __( 'Small text', 'wbw-advanced-content' ), 5 => __( 'Button', 'wbw-advanced-content' ) );
	}

	/** A small picture of a style. */
	private static function sample( $v ) {
		return '<span class="wbwac-sample" aria-hidden="true" style="' . esc_attr( WBWAC_Styles::vars( $v ) ) . '"><span class="wbwac-s-w"><span class="wbwac-s-n"></span><span class="wbwac-s-l"></span><span class="wbwac-s-l"></span><span class="wbwac-s-b"></span></span><span class="wbwac-s-p">+</span></span>';
	}

	private static function editor( $key, $v ) {
		$n = 'styles[' . $key . ']';
		echo '<li class="wbwac-style" data-style>' . self::sample( $v ) . '<div class="wbwac-style-f"><label class="is-name">' . esc_html__( 'Name', 'wbw-advanced-content' ) . '<input type="text" maxlength="40" name="' . esc_attr( $n ) . '[0]" value="' . esc_attr( $v[0] ) . '"></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		foreach ( self::fields() as $i => $label ) {
			echo '<label><input type="color" data-c="' . (int) $i . '" name="' . esc_attr( $n . '[' . $i . ']' ) . '" value="' . esc_attr( $v[ $i ] ) . '"> ' . esc_html( $label ) . '</label>';
		}
		echo '<label>' . esc_html__( 'Round corners', 'wbw-advanced-content' ) . ' <input type="number" min="0" max="60" data-c="6" name="' . esc_attr( $n ) . '[6]" value="' . (int) $v[6] . '"></label><p class="wbwac-warn" role="status" data-warn></p><button type="button" class="button-link is-del" data-del>' . esc_html__( 'Remove this style', 'wbw-advanced-content' ) . '</button></div></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function tab_styles() {
		$own = WBWAC_Options::get( 'styles' );
		$all = WBWAC_Styles::own_and_ready();
		echo '<h2>' . esc_html__( 'Your styles', 'wbw-advanced-content' ) . '</h2><p>' . esc_html__( 'Choose a style in each widget under “Look”. If you change it here, all widgets that use it change with it.', 'wbw-advanced-content' ) . '</p>';
		WBWAC_Admin::form( 'styles' );
		echo '<ul class="wbwac-styles" data-styles data-max="' . (int) WBWAC_Styles::MAX . '" data-low="' . esc_attr__( 'Hard to read: these colours are too similar.', 'wbw-advanced-content' ) . '">';
		foreach ( $own as $k => $v ) {
			self::editor( $k, $v );
		}
		echo '</ul><p data-none' . ( $own ? ' hidden' : '' ) . '>' . esc_html__( 'You have no style of your own yet.', 'wbw-advanced-content' ) . '</p><p class="wbwac-add"><label>' . esc_html__( 'Begin with', 'wbw-advanced-content' ) . ' <select data-from>';
		foreach ( $all as $v ) {
			echo '<option value="' . esc_attr( wp_json_encode( $v ) ) . '">' . esc_html( $v[0] ) . '</option>';
		}
		echo '</select></label> <button type="button" class="button" data-new>' . esc_html__( 'Add a style', 'wbw-advanced-content' ) . '</button></p><template data-tpl>';
		self::editor( 'KEY', reset( $all ) );
		echo '</template>';
		WBWAC_Admin::save();
		echo '<h2>' . esc_html__( 'Styles that are included', 'wbw-advanced-content' ) . '</h2><ul class="wbwac-ready">';
		foreach ( array_diff_key( $all, $own ) as $v ) {
			echo '<li>' . self::sample( $v ) . '<b>' . esc_html( $v[0] ) . '</b></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</ul>';
	}

	public static function post_styles() {
		WBWAC_Admin::check( 'styles' );
		$raw = isset( $_POST['styles'] ) && is_array( $_POST['styles'] ) ? wp_unslash( $_POST['styles'] ) : array(); // phpcs:ignore WordPress.Security -- checked above, cleaned in WBWAC_Styles::clean().
		WBWAC_Options::save( array( 'styles' => $raw ) );
		WBWAC_Admin::back( 'saved', 'styles' );
	}

	/* ------------------------------------------------------------ settings */

	public static function settings_in() {
		return array();
	}

	public static function settings_out() {
	}
}
