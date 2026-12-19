<?php
/**
 * Replaces the header of the active theme (block or classic) and of other header plugins.
 *
 * Nothing is deleted: when WBW Header is switched off, the old header comes back as it was.
 *
 * Three layers, from most to least precise:
 * 1. Block themes: the "header" template part is not rendered at all.
 * 2. Popular themes with their own header hooks: those hooks are emptied.
 * 3. A small CSS rule hides the usual header containers of other themes and
 *    header builders, plus any selector the site owner adds.
 *
 * @package WBWHeaderBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWHB_Takeover {

	/** Header hooks of popular themes: emptying them removes the theme header without touching anything else. */
	private static $theme_hooks = array(
		'astra_header',
		'generate_header',
		'generate_before_header',
		'kadence_header',
		'kadence_top_header',
		'ocean_header',
		'ocean_top_bar',
		'storefront_header',
		'storefront_before_header',
		'neve_do_header',
		'neve_do_top_bar',
		'blocksy:header:render',
		'sydney_header',
		'hestia_do_header',
		'zakra_action_header',
		'colormag_action_header',
		'woodmart_header',
		'botiga_header',
		'flatsome_header',
		'go_header',
	);

	/** Usual header containers of themes and header builders. Our own header only uses .wbwhb classes. */
	private static $selectors = array(
		'#masthead',
		'#site-header',
		'.site-header',
		'#header:not(.wbwhb)',
		'body > header:not(.wbwhb)',
		'#page > header',
		'.site > header',
		'#wrapper > header',
		'.wp-site-blocks > header',
		'header.wp-block-template-part',
		'.elementor-location-header',
		'#ast-desktop-header',
		'#ast-mobile-header',
		'.ast-mobile-header-wrap',
		'#main-header',
		'#top-header',
		'.et-l--header',
		'.fusion-header-wrapper',
		'.fusion-secondary-header',
		'.whb-header',
		'#mobile-header',
		'.header-wrapper#header',
		'.ct-header',
		'#ehf-header',
		'.hfe-header',
		'.site-top-bar',
		'#top-bar',
	);

	public static function init() {
		add_filter( 'render_block', array( __CLASS__, 'block_theme_header' ), 10, 2 );
		add_action( 'wp', array( __CLASS__, 'remove_theme_hooks' ), 99 );
		add_action( 'wp_head', array( __CLASS__, 'hide_css' ), 1 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/** Block themes: skip the header template part. */
	public static function block_theme_header( $content, $block ) {
		if ( empty( $block['blockName'] ) || 'core/template-part' !== $block['blockName'] || ! WBWHB_Render::active() ) {
			return $content;
		}
		$a    = isset( $block['attrs'] ) ? $block['attrs'] : array();
		$slug = isset( $a['slug'] ) ? (string) $a['slug'] : '';
		$tag  = isset( $a['tagName'] ) ? (string) $a['tagName'] : '';
		$area = isset( $a['area'] ) ? (string) $a['area'] : '';
		if ( 'header' === $tag || 'header' === $area || preg_match( '/(^|-)header($|-)/', $slug ) ) {
			return '';
		}
		return $content;
	}

	public static function remove_theme_hooks() {
		if ( ! WBWHB_Render::active() ) {
			return;
		}
		foreach ( apply_filters( 'wbwhb_theme_header_hooks', self::$theme_hooks ) as $hook ) {
			remove_all_actions( $hook );
		}
	}

	public static function selectors() {
		$list = apply_filters( 'wbwhb_hide_selectors', self::$selectors );
		$s    = WBWHB_Settings::get();
		if ( $s['general']['hide_extra'] ) {
			foreach ( explode( ',', $s['general']['hide_extra'] ) as $sel ) {
				$sel = trim( wp_strip_all_tags( $sel ) );
				if ( '' !== $sel && false === strpbrk( $sel, '{}<>;' ) ) {
					$list[] = $sel;
				}
			}
		}
		return $list;
	}

	public static function hide_css() {
		if ( ! WBWHB_Render::active() ) {
			return;
		}
		$sel = array();
		foreach ( self::selectors() as $one ) {
			$sel[] = 'body.wbwhb-on ' . $one . ':not(#wbwhb):not(.wbwhb-row)';
		}
		echo '<style id="wbwhb-takeover">' . implode( ',', $sel ) . '{display:none!important}body.wbwhb-on{padding-top:0!important}</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selectors are filtered above.
	}

	public static function body_class( $classes ) {
		if ( WBWHB_Render::active() ) {
			$classes[] = 'wbwhb-on';
		}
		return $classes;
	}

	/**
	 * Headers that will be hidden when WBW Header is switched on, for the confirmation box.
	 *
	 * @return string[]
	 */
	public static function detect() {
		$theme = wp_get_theme();
		$found = array();
		$type  = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ? __( 'block theme', 'wbw-header-builder' ) : __( 'classic theme', 'wbw-header-builder' );
		/* translators: 1: theme name, 2: block theme / classic theme */
		$found[] = sprintf( __( 'The header of your theme: %1$s (%2$s)', 'wbw-header-builder' ), $theme->get( 'Name' ), $type );

		$plugins = array(
			'ELEMENTOR_PRO_VERSION'   => __( 'Elementor Pro Theme Builder header', 'wbw-header-builder' ),
			'HFE_VER'                 => __( 'Elementor Header & Footer Builder header', 'wbw-header-builder' ),
			'ASTRA_EXT_VER'           => __( 'Astra Pro header', 'wbw-header-builder' ),
			'ET_BUILDER_PLUGIN_VERSION' => __( 'Divi Builder header', 'wbw-header-builder' ),
			'BRIZY_VERSION'           => __( 'Brizy header', 'wbw-header-builder' ),
			'SHIFTNAV_VERSION'        => __( 'ShiftNav mobile header', 'wbw-header-builder' ),
		);
		foreach ( $plugins as $const => $label ) {
			if ( defined( $const ) ) {
				$found[] = $label;
			}
		}
		return apply_filters( 'wbwhb_detected_headers', $found );
	}
}
