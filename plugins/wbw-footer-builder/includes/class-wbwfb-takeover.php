<?php
/**
 * Replaces the footer of the active theme (block or classic) and of other footer plugins.
 *
 * Nothing is deleted: when WBW Footer is switched off, the old footer comes back as it was.
 *
 * Three layers, from most to least precise:
 * 1. Block themes: the "footer" template part is not rendered at all.
 * 2. Popular themes with their own footer hooks: those hooks are emptied.
 * 3. A small CSS rule hides the usual footer containers of other themes and
 *    footer builders, plus any selector the site owner adds.
 *
 * @package WBWFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWFB_Takeover {

	/** Footer hooks of popular themes: emptying them removes the theme footer without touching anything else. */
	private static $theme_hooks = array(
		'astra_footer',
		'astra_footer_content',
		'generate_footer',
		'generate_before_footer_content',
		'generate_footer_widgets',
		'kadence_footer',
		'ocean_footer',
		'storefront_footer',
		'storefront_before_footer',
		'neve_do_footer',
		'blocksy:footer:render',
		'sydney_footer',
		'hestia_do_footer',
		'zakra_action_footer',
		'colormag_action_footer',
		'woodmart_footer',
		'botiga_footer',
		'flatsome_footer',
		'go_footer',
		'hello_elementor_footer',
		'twentytwenty_footer',
	);

	/** Usual footer containers of themes and footer builders. Our own footer is #wbwfb. */
	private static $selectors = array(
		'#colophon',
		'#site-footer',
		'.site-footer',
		'#footer',
		'#main-footer',
		'#footer-widgets',
		'.footer-widgets',
		'.footer-widget-area',
		'body > footer',
		'#page > footer',
		'.site > footer',
		'#wrapper > footer',
		'.wp-site-blocks > footer',
		'footer.wp-block-template-part',
		'.elementor-location-footer',
		'.ast-small-footer',
		'.site-primary-footer-wrap',
		'.site-below-footer-wrap',
		'.site-above-footer-wrap',
		'.site-info',
		'.et-l--footer',
		'#et-footer-nav',
		'.fusion-footer',
		'.ct-footer',
		'#ehf-footer',
		'.hfe-footer',
		'footer#footer',
		'.footer-wrapper',
		'#ocean-footer',
		'.oceanwp-footer',
	);

	public static function init() {
		add_filter( 'render_block', array( __CLASS__, 'block_theme_footer' ), 10, 2 );
		add_action( 'wp', array( __CLASS__, 'remove_theme_hooks' ), 99 );
		add_action( 'wp_head', array( __CLASS__, 'hide_css' ), 1 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/** Block themes: skip the footer template part. */
	public static function block_theme_footer( $content, $block ) {
		if ( empty( $block['blockName'] ) || 'core/template-part' !== $block['blockName'] || ! WBWFB_Render::active() ) {
			return $content;
		}
		$a    = isset( $block['attrs'] ) ? $block['attrs'] : array();
		$slug = isset( $a['slug'] ) ? (string) $a['slug'] : '';
		$tag  = isset( $a['tagName'] ) ? (string) $a['tagName'] : '';
		$area = isset( $a['area'] ) ? (string) $a['area'] : '';
		if ( 'footer' === $tag || 'footer' === $area || preg_match( '/(^|-)footer($|-)/', $slug ) ) {
			return '';
		}
		return $content;
	}

	public static function remove_theme_hooks() {
		if ( ! WBWFB_Render::active() ) {
			return;
		}
		foreach ( apply_filters( 'wbwfb_theme_footer_hooks', self::$theme_hooks ) as $hook ) {
			remove_all_actions( $hook );
		}
	}

	public static function selectors() {
		$list = apply_filters( 'wbwfb_hide_selectors', self::$selectors );
		$s    = WBWFB_Settings::get();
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
		if ( ! WBWFB_Render::active() ) {
			return;
		}
		$sel = array();
		foreach ( self::selectors() as $one ) {
			$sel[] = 'body.wbwfb-on ' . $one . ':not(#wbwfb)';
		}
		echo '<style id="wbwfb-takeover">' . implode( ',', $sel ) . '{display:none!important}</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selectors are filtered above.
	}

	public static function body_class( $classes ) {
		if ( WBWFB_Render::active() ) {
			$classes[] = 'wbwfb-on';
		}
		return $classes;
	}

	/**
	 * Footers that will be hidden when WBW Footer is switched on, for the confirmation box.
	 *
	 * @return string[]
	 */
	public static function detect() {
		$theme = wp_get_theme();
		$found = array();
		$type  = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ? __( 'block theme', 'wbw-footer-builder' ) : __( 'classic theme', 'wbw-footer-builder' );
		/* translators: 1: theme name, 2: block theme / classic theme */
		$found[] = sprintf( __( 'The footer of your theme: %1$s (%2$s)', 'wbw-footer-builder' ), $theme->get( 'Name' ), $type );

		if ( is_active_sidebar( 'footer-1' ) || is_active_sidebar( 'sidebar-2' ) || is_active_sidebar( 'footer' ) ) {
			$found[] = __( 'Footer widget areas of your theme', 'wbw-footer-builder' );
		}

		$plugins = array(
			'ELEMENTOR_PRO_VERSION'     => __( 'Elementor Pro Theme Builder footer', 'wbw-footer-builder' ),
			'HFE_VER'                   => __( 'Elementor Header & Footer Builder footer', 'wbw-footer-builder' ),
			'ASTRA_EXT_VER'             => __( 'Astra Pro footer', 'wbw-footer-builder' ),
			'ET_BUILDER_PLUGIN_VERSION' => __( 'Divi Builder footer', 'wbw-footer-builder' ),
			'BRIZY_VERSION'             => __( 'Brizy footer', 'wbw-footer-builder' ),
			'ELEMENTSKIT_LITE_VERSION'  => __( 'ElementsKit footer template', 'wbw-footer-builder' ),
		);
		foreach ( $plugins as $const => $label ) {
			if ( defined( $const ) ) {
				$found[] = $label;
			}
		}
		return apply_filters( 'wbwfb_detected_footers', $found );
	}
}
