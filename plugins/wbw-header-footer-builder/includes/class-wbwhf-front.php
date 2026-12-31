<?php
/**
 * Shows the templates on the website and takes the header and footer of the theme away while they are shown.
 *
 * Headers are printed as the first thing in the page and footers as the last, outside the theme's own boxes,
 * so a sticky header works in every theme. Nothing of the theme is changed or deleted.
 *
 * @package WBWHeaderFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWHF_Front {

	/** Functions of popular themes that print the header or footer. */
	private static $hooks = array(
		'header' => array( 'astra_header', 'generate_header', 'generate_before_header', 'generate_after_header', 'kadence_header', 'kadence_top_header', 'ocean_header', 'ocean_top_bar', 'storefront_header', 'storefront_before_header', 'neve_do_header', 'neve_do_top_bar', 'blocksy:header:render', 'sydney_header', 'hestia_do_header', 'zakra_action_header', 'colormag_action_header', 'woodmart_header', 'botiga_header', 'flatsome_header', 'go_header' ),
		'footer' => array( 'astra_footer', 'astra_footer_content', 'generate_footer', 'generate_before_footer_content', 'kadence_footer', 'ocean_footer', 'storefront_footer', 'storefront_before_footer', 'neve_do_footer', 'blocksy:footer:render', 'sydney_footer', 'hestia_do_footer', 'zakra_action_footer', 'colormag_action_footer', 'woodmart_footer', 'botiga_footer', 'flatsome_footer', 'go_footer', 'twentytwenty_footer' ),
	);

	/** Usual boxes of headers and footers in themes and other builders, for themes that are not in the list above. */
	private static $boxes = array(
		'header' => array( '#masthead', '#site-header', '.site-header', 'body > header', '#page > header', '.site > header', '#wrapper > header', '.wp-site-blocks > header', 'header.wp-block-template-part', '.elementor-location-header', '#ast-desktop-header', '#ast-mobile-header', '.ast-mobile-header-wrap', '#main-header', '#top-header', '.et-l--header', '.fusion-header-wrapper', '.fusion-secondary-header', '.whb-header', '.ct-header', '#ehf-header', '.hfe-header', '.site-top-bar', '#wbwhb' ),
		'footer' => array( '#colophon', '#site-footer', '.site-footer', '#main-footer', 'body > footer', '#page > footer', '.site > footer', '#wrapper > footer', '.wp-site-blocks > footer', 'footer.wp-block-template-part', '.elementor-location-footer', '.ast-small-footer', '.et-l--footer', '#et-footer-nav', '.fusion-footer', '.ct-footer', '#ehf-footer', '.hfe-footer', '.footer-wrapper', '#wbwfb' ),
	);

	/** @var array Place => ( template id => devices ). */
	private static $show = array();

	/** @var array Place => html. */
	private static $html = array();

	/** @var array Ids that are being printed. */
	private static $open = array();

	public static function init() {
		add_action( 'wp', array( __CLASS__, 'choose' ), 99 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'build' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'css' ), 99 );
		add_action( 'wp_body_open', array( __CLASS__, 'top' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'bottom' ), 1 );
		add_filter( 'pre_render_block', array( __CLASS__, 'block_theme' ), 10, 2 );
		add_filter( 'hello_elementor_header_footer', array( __CLASS__, 'hello' ), 99 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 81 );
		add_shortcode( 'wbw_template', array( __CLASS__, 'shortcode' ) );
		add_filter( 'show_admin_bar', array( __CLASS__, 'shot' ) );
	}

	/** The small pictures in the list of templates have no admin bar. */
	public static function shot( $show ) {
		return isset( $_GET['wbwhf_shot'] ) ? false : $show; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	public static function options() {
		$o = get_option( 'wbwhf_options' );
		return ( is_array( $o ) ? $o : array() ) + array( 'hide_header' => '', 'hide_footer' => '', 'canvas' => 0, 'delete_data' => 0 );
	}

	/* ------------------------------------------------------------ which templates */

	public static function choose() {
		self::$show = array();
		if ( is_admin() || is_feed() || is_embed() || is_robots() || is_singular( WBWHF_Templates::TYPE ) || is_singular( 'elementor_library' ) ) {
			return;
		}
		// “Elementor Canvas” is an empty page on purpose, for example for landing pages.
		if ( is_singular() && 'elementor_canvas' === get_page_template_slug( get_queried_object_id() ) && ! self::options()['canvas'] ) {
			return;
		}
		foreach ( array( 'above', 'header', 'before', 'footer' ) as $place ) {
			$found = WBWHF_Rules::find( $place );
			if ( $found ) {
				self::$show[ $place ] = $found;
			}
		}
		self::$show = (array) apply_filters( 'wbwhf_templates', self::$show );
		foreach ( self::$hooks as $place => $hooks ) {
			if ( self::covers( $place ) ) {
				foreach ( (array) apply_filters( 'wbwhf_theme_hooks', $hooks, $place ) as $hook ) {
					remove_all_actions( $hook );
				}
			}
		}
	}

	/** Does a template take the place of the theme's header or footer on every device? */
	private static function covers( $place ) {
		return ! empty( self::$show[ $place ] ) && 3 === count( array_unique( array_merge( ...array_values( self::$show[ $place ] ) ) ) );
	}

	public static function body_class( $classes ) {
		foreach ( self::$show as $place => $x ) {
			$classes[] = 'wbwhf-has-' . $place;
		}
		if ( function_exists( 'WC' ) && WC()->cart && WC()->cart->display_prices_including_tax() ) {
			$classes[] = 'wbwhf-tax'; // The cart widget shows amounts as the store does.
		}
		if ( is_singular( WBWHF_Templates::TYPE ) ) {
			$t         = WBWHF_Templates::get( get_queried_object_id() );
			$classes[] = 'wbwhf-canvas';
			if ( $t && $t['over'] && 'header' === $t['type'] ) {
				$classes[] = 'wbwhf-canvas-dark'; // White letters of a transparent header can be read while designing.
			}
		}
		return $classes;
	}

	/* ------------------------------------------------------------ header and footer of the theme */

	public static function block_theme( $html, $block ) {
		if ( null !== $html || 'core/template-part' !== $block['blockName'] || ! self::$show ) {
			return $html;
		}
		$a    = $block['attrs'];
		$slug = isset( $a['slug'] ) ? (string) $a['slug'] : '';
		$area = isset( $a['tagName'] ) && in_array( $a['tagName'], array( 'header', 'footer' ), true ) ? $a['tagName'] : '';
		if ( ! $area && $slug ) {
			$part = get_block_template( ( isset( $a['theme'] ) ? $a['theme'] : get_stylesheet() ) . '//' . $slug, 'wp_template_part' );
			$area = $part && in_array( $part->area, array( 'header', 'footer' ), true ) ? $part->area : '';
		}
		return $area && self::covers( $area ) ? '' : $html;
	}

	/** Hello Elementor asks once for the header and once for the footer. */
	public static function hello( $show ) {
		return self::covers( did_action( 'get_footer' ) ? 'footer' : 'header' ) ? false : $show;
	}

	/* ------------------------------------------------------------ output */

	/** Only the files; they are loaded with the templates and widgets. */
	public static function assets() {
		wp_register_style( 'wbwhf', WBWHF_URL . 'assets/front.css', array(), WBWHF_VERSION );
		wp_register_script( 'wbwhf', WBWHF_URL . 'assets/front.js', array(), WBWHF_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script(
			'wbwhf',
			'wbwhfData',
			array(
				'search' => esc_url_raw( rest_url( 'wp/v2/search' ) ),
				'store'  => class_exists( 'WooCommerce' ) ? esc_url_raw( rest_url( 'wc/store/v1/' ) ) : '',
				'none'   => __( 'Nothing found', 'wbw-header-footer-builder' ),
				/* translators: %d: number of results */
				'found'  => __( 'Results: %d', 'wbw-header-footer-builder' ),
				'all'    => __( 'Show all results', 'wbw-header-footer-builder' ),
			)
		);
		if ( is_singular( WBWHF_Templates::TYPE ) ) {
			wp_enqueue_style( 'wbwhf' );
			if ( ! self::shot( true ) ) { // Only the template, without round buttons of other plugins.
				wp_add_inline_style( 'wbwhf', 'body *{visibility:hidden}.elementor,.elementor *{visibility:visible}' );
			}
		}
	}

	/** The design of one template. */
	public static function design( $id ) {
		$id = (int) $id;
		if ( isset( self::$open[ $id ] ) || WBWHF_Templates::TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		self::$open[ $id ] = true;
		$front             = \Elementor\Plugin::$instance->frontend;
		$html              = $front->get_builder_content_for_display( $id, ! doing_action( 'wp_enqueue_scripts' ) && did_action( 'wp_head' ) );
		unset( self::$open[ $id ] );
		return $html;
	}

	/** Before the head is printed, so that the styles of the templates are in the head. */
	public static function build() {
		self::$html = array();
		if ( ! self::$show ) {
			return;
		}
		wp_enqueue_style( 'wbwhf' );
		wp_enqueue_script( 'wbwhf' );
		\Elementor\Plugin::$instance->frontend->enqueue_styles();
		foreach ( self::$show as $place => $list ) {
			$html = '';
			foreach ( $list as $id => $dev ) {
				$design = self::design( $id );
				$t      = WBWHF_Templates::get( $id );
				if ( '' !== $design && $t ) {
					$html .= self::wrap( $place, $t, $design );
				}
			}
			self::$html[ $place ] = $html;
		}
	}

	private static function wrap( $place, $t, $design ) {
		$tag   = array( 'header' => 'header', 'footer' => 'footer' );
		$tag   = isset( $tag[ $place ] ) ? $tag[ $place ] : 'div';
		$class = 'wbwhf-t wbwhf-' . $place;
		$move  = in_array( $place, array( 'above', 'header' ), true );
		if ( $move && $t['sticky'] && $t['sdev'] ) {
			$class .= ' s-' . $t['sticky'] . ( $t['shadow'] ? ' has-shadow' : '' ) . ( $t['sbg'] ? ' has-sbg' : '' ) . ( $t['stext'] ? ' has-stext' : '' ) . ( '' !== $t['spad'] ? ' has-spad' : '' ) . ( $t['slogo'] ? ' has-slogo' : '' );
		}
		if ( 'header' === $place && $t['over'] ) {
			$class .= ' is-over';
		}
		return '<' . $tag . ' id="wbwhf-' . $place . '-' . (int) $t['id'] . '" class="' . esc_attr( $class ) . '"><div class="wbwhf-in">' . $design . '</div></' . $tag . '>';
	}

	/** Media query of devices, with the breakpoints of Elementor. */
	private static function media( $devices ) {
		$bp = \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints();
		$p  = isset( $bp['mobile'] ) ? (int) $bp['mobile']->get_value() : 767;
		$t  = isset( $bp['tablet'] ) ? (int) $bp['tablet']->get_value() : 1024;
		$q  = array( 'p' => "(max-width:{$p}px)", 't' => '(min-width:' . ( $p + 1 ) . "px) and (max-width:{$t}px)", 'd' => '(min-width:' . ( $t + 1 ) . 'px)' );
		return implode( ',', array_intersect_key( $q, array_flip( $devices ) ) );
	}

	private static function hide( $place, $devices ) {
		$list  = (array) apply_filters( 'wbwhf_hide_selectors', self::$boxes[ $place ], $place );
		$name  = static function ( $one ) use ( $place ) {
			return 'body.wbwhf-has-' . $place . ' ' . preg_replace( '/^body\s*>/', '>', $one ) . ':not(.wbwhf-t)';
		};
		$css   = implode( ',', array_map( $name, $list ) ) . '{display:none!important}';
		// One rule for each box of the owner, so that a typing mistake does not break the others.
		foreach ( explode( ',', self::options()[ 'hide_' . $place ] ) as $one ) {
			$one = trim( $one );
			if ( '' !== $one && false === strpbrk( $one, '{}<;@' ) ) {
				$css .= $name( $one ) . '{display:none!important}';
			}
		}
		return 3 === count( $devices ) ? $css : '@media ' . self::media( $devices ) . '{' . $css . '}';
	}

	public static function css() {
		if ( ! self::$show ) {
			return;
		}
		$css = '';
		$all = array( 'd', 't', 'p' );
		foreach ( self::$show as $place => $list ) {
			if ( isset( self::$boxes[ $place ] ) && ! empty( self::$html[ $place ] ) ) {
				$css .= self::hide( $place, array_unique( array_merge( ...array_values( $list ) ) ) );
			}
			foreach ( $list as $id => $dev ) {
				$t   = WBWHF_Templates::get( $id );
				$sel = '#wbwhf-' . $place . '-' . (int) $id;
				if ( ! $t ) {
					continue;
				}
				$not = array_diff( $all, $dev );
				if ( $not ) {
					$css .= '@media ' . self::media( $not ) . '{' . $sel . '{display:none!important}}';
				}
				$css .= $sel . '{--wbwhf-z:' . (int) $t['z'] . ( $t['sbg'] ? ';--wbwhf-sbg:' . $t['sbg'] : '' ) . ( $t['stext'] ? ';--wbwhf-stext:' . $t['stext'] : '' ) . ( '' !== $t['spad'] ? ';--wbwhf-spad:' . (int) $t['spad'] . 'px' : '' ) . ( $t['slogo'] ? ';--wbwhf-slogo:' . (int) $t['slogo'] . 'px' : '' ) . '}';
				if ( $t['sticky'] && $t['sdev'] && in_array( $place, array( 'above', 'header' ), true ) ) {
					$css .= '@media ' . self::media( $t['sdev'] ) . '{' . $sel . '{position:sticky;top:calc(var(--wbwhf-top,0px) + var(--wbwhf-bar,0px))}}';
				}
			}
		}
		if ( is_admin_bar_showing() ) {
			$css .= ':root{--wbwhf-bar:32px}@media(max-width:782px){:root{--wbwhf-bar:46px}}@media(max-width:600px){:root{--wbwhf-bar:0px}}';
		}
		echo '<style id="wbwhf-css">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numbers, checked colours and selectors without braces.
	}

	private static function out( $place ) {
		if ( ! empty( self::$html[ $place ] ) ) {
			echo self::$html[ $place ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by Elementor.
			self::$html[ $place ] = '';
		}
	}

	public static function top() {
		self::out( 'above' );
		self::out( 'header' );
	}

	public static function bottom() {
		if ( ! did_action( 'wp_body_open' ) && ( ! empty( self::$html['above'] ) || ! empty( self::$html['header'] ) ) ) {
			// Themes from before WordPress 5.2: the header is moved to the top.
			self::top();
			echo '<script>document.querySelectorAll(".wbwhf-header,.wbwhf-above").forEach(function(e,i){document.body.insertBefore(e,document.body.children[i])})</script>';
		}
		self::out( 'before' );
		self::out( 'footer' );
	}

	public static function shortcode( $atts ) {
		$a = shortcode_atts( array( 'id' => 0 ), $atts, 'wbw_template' );
		return self::block( absint( $a['id'] ) );
	}

	/** A template inside a page, a widget or a mega menu. */
	public static function block( $id ) {
		$html = $id ? self::design( $id ) : '';
		if ( '' !== $html ) {
			wp_enqueue_style( 'wbwhf' );
			wp_enqueue_script( 'wbwhf' );
		}
		return $html;
	}

	/* ------------------------------------------------------------ admin bar */

	/** Which templates are on this page, with links to change them. */
	public static function admin_bar( $bar ) {
		if ( is_admin() || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$bar->add_node( array( 'id' => 'wbwhf', 'title' => __( 'Header & Footer', 'wbw-header-footer-builder' ), 'href' => admin_url( 'admin.php?page=wbwhf' ) ) );
		$types = WBWHF_Templates::types();
		foreach ( self::$show as $place => $list ) {
			foreach ( array_keys( $list ) as $id ) {
				$bar->add_node( array( 'parent' => 'wbwhf', 'id' => 'wbwhf-' . $id, 'title' => esc_html( $types[ $place ] . ': ' . get_the_title( $id ) ), 'href' => self::edit_url( $id ) ) );
			}
		}
		if ( ! self::$show && ! is_singular( WBWHF_Templates::TYPE ) ) {
			$bar->add_node( array( 'parent' => 'wbwhf', 'id' => 'wbwhf-none', 'title' => esc_html__( 'This page uses the header and footer of the theme', 'wbw-header-footer-builder' ) ) );
		}
	}

	public static function edit_url( $id ) {
		return add_query_arg( array( 'post' => (int) $id, 'action' => 'elementor' ), admin_url( 'post.php' ) );
	}
}
