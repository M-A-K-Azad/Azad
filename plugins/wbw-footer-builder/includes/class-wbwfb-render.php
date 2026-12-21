<?php
/**
 * Front-end output of the three footer rows and the back-to-top button.
 *
 * @package WBWFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWFB_Render {

	/** @var bool */
	private static $printed = false;

	/** @var array Settings used by the current render (saved ones, or unsaved ones in the admin preview). */
	private static $s = array();

	/** @var bool Admin preview: show items even when their data is missing. */
	private static $preview = false;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'print_footer' ), 1 );
	}

	/** Should the footer show on this request? */
	public static function active() {
		if ( is_admin() || ! WBWFB_Settings::enabled() || is_feed() || is_embed() ) {
			return false;
		}
		if ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) {
			return false;
		}
		$s = WBWFB_Settings::get();
		if ( $s['general']['exclude_ids'] && is_singular() ) {
			$ids = array_map( 'absint', explode( ',', $s['general']['exclude_ids'] ) );
			if ( in_array( get_queried_object_id(), $ids, true ) ) {
				return false;
			}
		}
		return (bool) apply_filters( 'wbwfb_active', true );
	}

	public static function assets() {
		if ( ! self::active() ) {
			return;
		}
		$s = WBWFB_Settings::get();
		wp_enqueue_style( 'wbwfb', WBWFB_URL . 'assets/css/wbwfb.css', array(), WBWFB_VERSION );
		wp_add_inline_style( 'wbwfb', self::css_vars( $s ) );
		wp_enqueue_script( 'wbwfb', WBWFB_URL . 'assets/js/wbwfb.js', array(), WBWFB_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'wbwfb',
			'WBWFB',
			array(
				'url' => admin_url( 'admin-post.php' ),
				'err' => __( 'Please enter a valid email address.', 'wbw-footer-builder' ),
			)
		);
	}

	/** Brand colours and sizes as CSS variables, plus the phone layout at the chosen breakpoint. */
	public static function css_vars( $s ) {
		$st   = $s['style'];
		$vars = array(
			'--wbwfb-top-bg'  => $st['top_bg'],
			'--wbwfb-top-c'   => $st['top_color'],
			'--wbwfb-top-h'   => $st['top_head'],
			'--wbwfb-top-p'   => $st['top_pad'] . 'px',
			'--wbwfb-main-bg' => $st['main_bg'],
			'--wbwfb-main-c'  => $st['main_color'],
			'--wbwfb-main-h'  => $st['main_head'],
			'--wbwfb-main-p'  => $st['main_pad'] . 'px',
			'--wbwfb-bot-bg'  => $st['bottom_bg'],
			'--wbwfb-bot-c'   => $st['bottom_color'],
			'--wbwfb-bot-p'   => $st['bottom_pad'] . 'px',
			'--wbwfb-accent'  => $st['accent'],
			'--wbwfb-btn-bg'  => $st['btn_bg'],
			'--wbwfb-btn-c'   => $st['btn_text'],
			'--wbwfb-fs'      => $st['font'] . 'px',
			'--wbwfb-hfs'     => $st['head_font'] . 'px',
			'--wbwfb-r'       => $st['radius'] . 'px',
			'--wbwfb-gap'     => $st['gap'] . 'px',
			'--wbwfb-w'       => $s['general']['full_width'] ? '100%' : $s['general']['container'] . 'px',
			'--wbwfb-logo-w'  => $s['content']['logo_width'] . 'px',
		);
		$out = '';
		foreach ( $vars as $k => $v ) {
			$out .= $k . ':' . $v . ';';
		}
		$bp  = (int) $s['general']['breakpoint'];
		$css = '#wbwfb,.wbwfb-top-btn{' . $out . '}';
		// Tablets: at most two columns.
		$css .= '@media (max-width:' . ( $bp + 260 ) . 'px){#wbwfb .wbwfb-grid{grid-template-columns:repeat(min(var(--cols),2),minmax(0,1fr))}#wbwfb .wbwfb-grid[style*="--cols:1;"]{grid-template-columns:1fr}#wbwfb .wbwfb-bottom .wbwfb-grid{display:flex;flex-direction:column;align-items:center}#wbwfb .wbwfb-bottom .wbwfb-col{justify-content:center!important;text-align:center}#wbwfb .wbwfb-bottom .wbwfb-legal{justify-content:center}}';
		// Phones: one column, optional accordion.
		$css .= '@media (max-width:' . $bp . 'px){#wbwfb .wbwfb-grid{grid-template-columns:1fr;gap:calc(var(--wbwfb-gap)*.75)}#wbwfb .wbwfb-hide-m{display:none!important}#wbwfb .wbwfb-highlights{grid-template-columns:1fr 1fr}'
			. '#wbwfb.wbwfb-acc .wbwfb-main .wbwfb-fold>.wbwfb-h{display:flex;justify-content:space-between;align-items:center;cursor:pointer;margin:0;padding:12px 0;border-bottom:1px solid rgba(255,255,255,.12)}'
			. '#wbwfb.wbwfb-acc .wbwfb-main .wbwfb-fold>.wbwfb-h::after{content:"+";font-weight:400;font-size:1.3em;line-height:1}'
			. '#wbwfb.wbwfb-acc .wbwfb-main .wbwfb-fold.is-open>.wbwfb-h::after{content:"–"}'
			. '#wbwfb.wbwfb-acc .wbwfb-main .wbwfb-fold>.wbwfb-body{display:none;padding-top:10px}'
			. '#wbwfb.wbwfb-acc .wbwfb-main .wbwfb-fold.is-open>.wbwfb-body{display:block}'
			. '#wbwfb.wbwfb-acc .wbwfb-main .wbwfb-grid{gap:0}#wbwfb.wbwfb-acc .wbwfb-main .wbwfb-item{margin:0}}';
		return $css;
	}

	public static function print_footer() {
		if ( self::$printed || ! self::active() ) {
			return;
		}
		self::$printed = true;
		$html          = self::markup( WBWFB_Settings::get() );
		if ( '' === $html ) {
			return;
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building.
		// Keep the footer a direct child of <body>, so no theme wrapper can hide or squeeze it.
		echo '<script>(function(){var f=document.getElementById("wbwfb");if(f&&f.parentNode!==document.body){document.body.appendChild(f);}})();</script>' . "\n";
	}

	/* ------------------------------------------------------------------ markup */

	/**
	 * Full footer markup for the given settings.
	 *
	 * @param array $s       Settings.
	 * @param bool  $preview Admin preview (unsaved settings).
	 */
	public static function markup( $s, $preview = false ) {
		self::$s       = $s;
		self::$preview = $preview;
		$licensed      = wbwfb_licensed();
		$st            = $s['style'];
		$html          = '';

		foreach ( array_keys( WBWFB_Settings::rows() ) as $row ) {
			if ( empty( $st[ $row . '_on' ] ) || ( 'top' === $row && ! $licensed ) ) {
				continue;
			}
			$html .= self::row( $row );
		}
		if ( '' === $html ) {
			return '';
		}
		$cls = array( 'wbwfb' );
		if ( $s['general']['accordion'] ) {
			$cls[] = 'wbwfb-acc';
		}
		if ( $st['divider'] ) {
			$cls[] = 'wbwfb-lines';
		}
		$out = '<footer id="wbwfb" class="' . esc_attr( implode( ' ', $cls ) ) . '">' . $html . '</footer>';
		if ( $s['general']['backtop'] ) {
			$out .= '<button type="button" class="wbwfb-top-btn" aria-label="' . esc_attr__( 'Back to top', 'wbw-footer-builder' ) . '">' . WBWFB_Icons::get( 'arrow-up' ) . '</button>';
		}
		return $out;
	}

	private static function row( $row ) {
		$st   = self::$s['style'];
		$cols = (int) $st[ $row . '_cols' ];
		$bins = array_fill( 1, $cols, '' );
		foreach ( self::$s['layout'] as $it ) {
			if ( empty( $it['on'] ) || $it['row'] !== $row ) {
				continue;
			}
			$col = max( 1, min( $cols, (int) $it['col'] ) );
			$bins[ $col ] .= self::item( $it, $row );
		}
		if ( '' === implode( '', $bins ) ) {
			return '';
		}
		$tpl = 'repeat(var(--cols),minmax(0,1fr))';
		if ( 'main' === $row && ! empty( $st['main_wide'] ) && $cols > 1 ) {
			$tpl = '1.6fr repeat(' . ( $cols - 1 ) . ',minmax(0,1fr))';
		}
		$out = '<div class="wbwfb-row wbwfb-' . esc_attr( $row ) . '"><div class="wbwfb-in"><div class="wbwfb-grid" style="--cols:' . $cols . ';--wbwfb-tpl:' . esc_attr( $tpl ) . '">';
		foreach ( $bins as $i => $inner ) {
			$align = '';
			if ( 'bottom' === $row ) {
				$align = 1 === $cols ? 'center' : ( 1 === $i ? 'start' : ( $cols === $i ? 'end' : 'center' ) );
			}
			$out .= '<div class="wbwfb-col"' . ( $align ? ' style="justify-content:' . $align . '"' : '' ) . '>' . $inner . '</div>';
		}
		return $out . '</div></div></div>';
	}

	private static function item( $it, $row ) {
		$m = 'render_' . $it['type'];
		if ( ! method_exists( __CLASS__, $m ) ) {
			return '';
		}
		$inner = self::$m( $it, $row );
		if ( '' === $inner ) {
			return '';
		}
		$cls = 'wbwfb-item wbwfb-t-' . $it['type'] . ( empty( $it['mobile'] ) ? ' wbwfb-hide-m' : '' );
		return '<div class="' . esc_attr( $cls ) . '">' . $inner . '</div>';
	}

	/* ------------------------------------------------------------------ helpers */

	private static function heading( $it ) {
		return ! empty( $it['title'] ) ? '<h2 class="wbwfb-h">' . esc_html( $it['title'] ) . '</h2>' : '';
	}

	/** A heading with a collapsible body (accordion on phones in the primary footer). */
	private static function fold( $it, $body ) {
		if ( empty( $it['title'] ) ) {
			return $body;
		}
		return '<div class="wbwfb-fold">' . self::heading( $it ) . '<div class="wbwfb-body">' . $body . '</div></div>';
	}

	/** Turn "/about/" into a full site link; keep full URLs, mailto: and tel:. */
	private static function url( $u ) {
		$u = trim( (string) $u );
		if ( '' === $u ) {
			return '';
		}
		if ( '/' === $u[0] && ( ! isset( $u[1] ) || '/' !== $u[1] ) ) {
			$u = home_url( $u );
		} elseif ( '#' !== $u[0] && ! preg_match( '#^(https?:|mailto:|tel:)#i', $u ) ) {
			$u = 'https://' . $u;
		}
		return esc_url( $u );
	}

	private static function link_list( $lines, $class = 'wbwfb-links' ) {
		$li = '';
		foreach ( WBWFB_Settings::parse_lines( $lines ) as $l ) {
			list( $label, $url ) = $l;
			if ( '' === $label ) {
				continue;
			}
			$li .= '<li>' . ( $url ? '<a href="' . self::url( $url ) . '">' . esc_html( $label ) . '</a>' : '<span>' . esc_html( $label ) . '</span>' ) . '</li>';
		}
		return $li ? '<ul class="' . esc_attr( $class ) . '">' . $li . '</ul>' : '';
	}

	/* ------------------------------------------------------------------ item types */

	private static function render_brand( $it, $row ) {
		$c     = self::$s['content'];
		$logo  = '';
		$id    = (int) $c['logo_id'];
		$theme = (int) get_theme_mod( 'custom_logo' );
		if ( $id || $theme ) {
			$logo = wp_get_attachment_image( $id ? $id : $theme, 'medium', false, array( 'class' => 'wbwfb-logo-img', 'alt' => get_bloginfo( 'name' ) ) );
		}
		$title = 'yes' === $c['show_title'] || ( 'auto' === $c['show_title'] && '' === $logo );
		$out   = '<a class="wbwfb-logo" href="' . esc_url( home_url( '/' ) ) . '">' . $logo . ( $title ? '<span class="wbwfb-site">' . esc_html( get_bloginfo( 'name' ) ) . '</span>' : '' ) . '</a>';
		if ( $c['about'] ) {
			$out .= '<p class="wbwfb-about">' . nl2br( esc_html( $c['about'] ) ) . '</p>';
		}
		return $out;
	}

	private static function render_social( $it, $row ) {
		$c   = self::$s['content'];
		$out = '';
		foreach ( WBWFB_Settings::socials() as $net => $name ) {
			$u = isset( $c['social'][ $net ] ) ? $c['social'][ $net ] : '';
			if ( ! $u ) {
				continue;
			}
			$out .= '<a href="' . esc_url( $u ) . '" aria-label="' . esc_attr( $name ) . '"' . ( $c['social_newtab'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . WBWFB_Icons::get( $net ) . '</a>';
		}
		if ( '' === $out ) {
			return '';
		}
		$shape = isset( $it['shape'] ) ? $it['shape'] : 'round';
		return self::heading( $it ) . '<div class="wbwfb-social is-' . esc_attr( $shape ) . '">' . $out . '</div>';
	}

	private static function render_highlights( $it, $row ) {
		$li = '';
		foreach ( WBWFB_Settings::parse_lines( isset( $it['lines'] ) ? $it['lines'] : '', 3 ) as $l ) {
			list( $icon, $title, $text ) = $l;
			if ( ! in_array( $icon, WBWFB_Settings::icon_choices(), true ) ) {
				// "Title | Text" without an icon.
				$text  = $title;
				$title = $icon;
				$icon  = 'check';
			}
			$li .= '<li><span class="wbwfb-hl-ic">' . WBWFB_Icons::get( $icon ) . '</span><span><strong>' . esc_html( $title ) . '</strong>' . ( $text ? '<small>' . esc_html( $text ) . '</small>' : '' ) . '</span></li>';
		}
		return $li ? self::heading( $it ) . '<ul class="wbwfb-highlights">' . $li . '</ul>' : '';
	}

	private static function render_newsletter( $it, $row ) {
		$c   = self::$s['content'];
		$out = self::heading( $it );
		if ( ! empty( $it['txt'] ) ) {
			$out .= '<p class="wbwfb-nl-txt">' . esc_html( $it['txt'] ) . '</p>';
		}
		$fid = 'wbwfb-nl-' . esc_attr( $it['id'] );
		if ( 'action' === $c['nl_mode'] && $c['nl_action'] ) {
			$out .= '<form class="wbwfb-nl" action="' . esc_url( $c['nl_action'] ) . '" method="post" target="_blank">';
			$out .= '<label class="screen-reader-text" for="' . $fid . '">' . esc_html( $c['nl_placeholder'] ) . '</label>';
			$out .= '<input id="' . $fid . '" type="email" name="' . esc_attr( $c['nl_field'] ) . '" required placeholder="' . esc_attr( $c['nl_placeholder'] ) . '">';
		} else {
			$out .= '<form class="wbwfb-nl" data-ajax="1" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post">';
			$out .= '<input type="hidden" name="action" value="wbwfb_subscribe">';
			$out .= '<span class="wbwfb-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></span>';
			$out .= '<label class="screen-reader-text" for="' . $fid . '">' . esc_html( $c['nl_placeholder'] ) . '</label>';
			$out .= '<input id="' . $fid . '" type="email" name="email" required placeholder="' . esc_attr( $c['nl_placeholder'] ) . '">';
		}
		$out .= '<button type="submit">' . esc_html( $c['nl_button'] ) . '</button>';
		$out .= '<p class="wbwfb-nl-msg" role="status" aria-live="polite" data-ok="' . esc_attr( $c['nl_success'] ) . '">';
		if ( ! self::$preview && isset( $_GET['wbwfb_nl'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$out .= 'ok' === $_GET['wbwfb_nl'] ? esc_html( $c['nl_success'] ) : esc_html__( 'Please enter a valid email address.', 'wbw-footer-builder' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		return $out . '</p></form>';
	}

	private static function render_promo( $it, $row ) {
		if ( empty( $it['title'] ) && empty( $it['txt'] ) ) {
			return '';
		}
		$out = '<div class="wbwfb-promo"><span class="wbwfb-promo-ic">' . WBWFB_Icons::get( ! empty( $it['icon'] ) ? $it['icon'] : 'gift' ) . '</span><div>';
		if ( ! empty( $it['title'] ) ) {
			$out .= '<strong>' . esc_html( $it['title'] ) . '</strong>';
		}
		if ( ! empty( $it['txt'] ) ) {
			$out .= '<p>' . esc_html( $it['txt'] ) . '</p>';
		}
		if ( ! empty( $it['btn_text'] ) ) {
			$out .= '<a class="wbwfb-btn" href="' . ( ! empty( $it['btn_url'] ) ? esc_url( $it['btn_url'] ) : '#' ) . '">' . esc_html( $it['btn_text'] ) . WBWFB_Icons::get( 'arrow' ) . '</a>';
		}
		return $out . '</div></div>';
	}

	private static function render_menu( $it, $row ) {
		$args = array(
			'container'   => false,
			'menu_class'  => 'wbwfb-links',
			'depth'       => 1,
			'echo'        => false,
			'fallback_cb' => false,
		);
		if ( ! empty( $it['menu'] ) ) {
			$args['menu'] = (int) $it['menu'];
		} elseif ( has_nav_menu( 'wbwfb-main' ) ) {
			$args['theme_location'] = 'wbwfb-main';
		} else {
			$menus = wp_get_nav_menus();
			if ( $menus ) {
				$args['menu'] = $menus[0]->term_id;
			}
		}
		$html = ! empty( $args['menu'] ) || ! empty( $args['theme_location'] ) ? wp_nav_menu( $args ) : '';
		if ( ! $html ) {
			// No menu yet: list the main pages.
			$pages = get_pages(
				array(
					'number'      => 6,
					'sort_column' => 'menu_order,post_title',
					'parent'      => 0,
				)
			);
			$li = '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'wbw-footer-builder' ) . '</a></li>';
			foreach ( $pages as $p ) {
				$li .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>';
			}
			$html = '<ul class="wbwfb-links">' . $li . '</ul>';
		}
		return self::fold( $it, $html );
	}

	private static function render_links( $it, $row ) {
		$list = self::link_list( isset( $it['lines'] ) ? $it['lines'] : '' );
		return $list ? self::fold( $it, $list ) : '';
	}

	private static function render_contact( $it, $row ) {
		$c  = self::$s['content'];
		$li = '';
		if ( $c['phone'] ) {
			$li .= '<li>' . WBWFB_Icons::get( 'phone' ) . '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $c['phone'] ) ) . '">' . esc_html( $c['phone'] ) . '</a></li>';
		}
		if ( $c['email'] ) {
			$li .= '<li>' . WBWFB_Icons::get( 'mail' ) . '<a href="mailto:' . esc_attr( antispambot( $c['email'] ) ) . '">' . esc_html( antispambot( $c['email'] ) ) . '</a></li>';
		}
		if ( $c['whatsapp'] ) {
			$li .= '<li>' . WBWFB_Icons::get( 'whatsapp' ) . '<a href="https://wa.me/' . esc_attr( preg_replace( '/[^0-9]/', '', $c['whatsapp'] ) ) . '" target="_blank" rel="noopener">WhatsApp</a></li>';
		}
		if ( $c['address'] ) {
			$li .= '<li>' . WBWFB_Icons::get( 'map-pin' ) . '<a href="https://www.google.com/maps/search/?api=1&amp;query=' . rawurlencode( $c['address'] ) . '" target="_blank" rel="noopener">' . esc_html( $c['address'] ) . '</a></li>';
		}
		if ( $c['hours'] ) {
			$li .= '<li>' . WBWFB_Icons::get( 'clock' ) . '<span>' . esc_html( $c['hours'] ) . '</span></li>';
		}
		return $li ? self::fold( $it, '<ul class="wbwfb-contact">' . $li . '</ul>' ) : '';
	}

	private static function render_text( $it, $row ) {
		if ( empty( $it['txt'] ) && empty( $it['title'] ) ) {
			return '';
		}
		return self::heading( $it ) . ( ! empty( $it['txt'] ) ? '<p class="wbwfb-text">' . nl2br( esc_html( $it['txt'] ) ) . '</p>' : '' );
	}

	private static function render_html( $it, $row ) {
		if ( empty( $it['html'] ) ) {
			return '';
		}
		return self::heading( $it ) . '<div class="wbwfb-html">' . do_shortcode( wp_kses_post( $it['html'] ) ) . '</div>';
	}

	private static function render_copyright( $it, $row ) {
		$t = ! empty( $it['txt'] ) ? $it['txt'] : '© {year} {site}';
		$t = str_replace( array( '{year}', '{site}' ), array( wp_date( 'Y' ), get_bloginfo( 'name' ) ), $t );
		return '<p class="wbwfb-copy">' . esc_html( $t ) . '</p>';
	}

	private static function render_legal( $it, $row ) {
		$lines = isset( $it['lines'] ) ? $it['lines'] : '';
		$html  = self::link_list( $lines, 'wbwfb-legal' );
		if ( '' === $html && has_nav_menu( 'wbwfb-legal' ) ) {
			$html = wp_nav_menu(
				array(
					'theme_location' => 'wbwfb-legal',
					'container'      => false,
					'menu_class'     => 'wbwfb-legal',
					'depth'          => 1,
					'echo'           => false,
				)
			);
		}
		return (string) $html;
	}

	private static function render_payments( $it, $row ) {
		$out = '';
		foreach ( self::$s['content']['payments'] as $p ) {
			$out .= WBWFB_Icons::payment( $p );
		}
		return $out ? self::heading( $it ) . '<div class="wbwfb-pays">' . $out . '</div>' : '';
	}
}
