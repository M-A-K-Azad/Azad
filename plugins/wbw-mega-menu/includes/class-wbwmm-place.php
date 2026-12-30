<?php
/**
 * Where the menu is shown outside Elementor pages: a bar on every page, the place of a menu of the theme, and a shortcode.
 *
 * @package WBWMegaMenu
 */

defined( 'ABSPATH' ) || exit;

class WBWMM_Place {

	public static function init() {
		add_shortcode( 'wbw_mega_menu', array( __CLASS__, 'shortcode' ) );
		add_filter( 'pre_wp_nav_menu', array( __CLASS__, 'theme_menu' ), 20, 2 );
		add_filter( 'has_nav_menu', array( __CLASS__, 'has' ), 20, 2 );
		add_action( 'wp_body_open', array( __CLASS__, 'bar' ), 8 );
		// Full-width pages of Elementor in block themes never reach wp_body_open.
		add_action( 'elementor/page_templates/header-footer/before_content', array( __CLASS__, 'bar' ), 8 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'files' ), 20 );
	}

	private static function on() {
		return ! is_admin() && ! is_feed() && ! ( isset( $_GET['elementor-preview'] ) && 'elementor_library' === get_post_type( absint( $_GET['elementor-preview'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only decides what is shown.
	}

	private static function bar_on() {
		$o = WBWMM_Options::get();
		return $o['bar'] && self::on() && ( 'all' === $o['bar_for'] || is_front_page() ) ? (int) $o['bar'] : 0;
	}

	/** Styles in the head when the menu is on every page, so that it does not jump. */
	public static function files() {
		$ids = array_filter( array_merge( array( self::bar_on() ), array_values( WBWMM_Options::get( 'places' ) ) ) );
		if ( ! $ids || ! self::on() ) {
			return;
		}
		wp_enqueue_style( 'wbwmm' );
		\Elementor\Plugin::$instance->frontend->enqueue_styles();
		foreach ( array_unique( $ids ) as $id ) {
			if ( 'publish' === get_post_status( $id ) ) {
				\Elementor\Core\Files\CSS\Post::create( $id )->enqueue();
			}
		}
	}

	public static function bar() {
		static $done = false;
		$id = $done ? 0 : self::bar_on();
		if ( $id ) {
			$done = true;
			echo '<div class="wbwmm-bar">' . WBWMM_Blocks::template( $id ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by Elementor.
		}
	}

	public static function theme_menu( $html, $args ) {
		$loc = isset( $args->theme_location ) ? $args->theme_location : '';
		$all = WBWMM_Options::get( 'places' );
		if ( null !== $html || '' === $loc || empty( $all[ $loc ] ) || ! self::on() ) {
			return $html;
		}
		$new = WBWMM_Blocks::template( $all[ $loc ] );
		return $new ? '<div class="wbwmm-place">' . $new . '</div>' : $html;
	}

	/** Themes ask first whether a menu was chosen for the place. */
	public static function has( $has, $location ) {
		return $has || ( ! is_admin() && ! empty( WBWMM_Options::get( 'places' )[ $location ] ) );
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'template' => 0 ), $atts, 'wbw_mega_menu' );
		return WBWMM_Blocks::template( $atts['template'] );
	}
}
