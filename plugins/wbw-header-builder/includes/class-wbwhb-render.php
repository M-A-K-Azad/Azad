<?php
/**
 * Front-end output of the three header rows, the phone drawer and the search overlay.
 *
 * @package WBWHeaderBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWHB_Render {

	/** @var bool */
	private static $printed = false;

	/** @var array Settings used by the current render (saved ones, or unsaved ones in the admin preview). */
	private static $s = array();

	/** @var bool Admin preview: show items even when their data is missing. */
	private static $preview = false;

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'wp_body_open', array( __CLASS__, 'print_header' ), 1 );
		add_action( 'wp_footer', array( __CLASS__, 'fallback' ), 1 );
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'cart_fragments' ) );
	}

	/** Should the header show on this request? */
	public static function active() {
		if ( is_admin() || ! WBWHB_Settings::enabled() || is_feed() || is_embed() ) {
			return false;
		}
		if ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) {
			return false;
		}
		$s = WBWHB_Settings::get();
		if ( $s['general']['exclude_ids'] && is_singular() ) {
			$ids = array_map( 'absint', explode( ',', $s['general']['exclude_ids'] ) );
			if ( in_array( get_queried_object_id(), $ids, true ) ) {
				return false;
			}
		}
		return (bool) apply_filters( 'wbwhb_active', true );
	}

	public static function assets() {
		if ( ! self::active() ) {
			return;
		}
		self::enqueue( WBWHB_Settings::get() );
	}

	public static function enqueue( $s ) {
		wp_enqueue_style( 'wbwhb', WBWHB_URL . 'assets/css/wbwhb.css', array(), WBWHB_VERSION );
		wp_enqueue_style( 'wbwhb-mobile', WBWHB_URL . 'assets/css/wbwhb-mobile.css', array( 'wbwhb' ), WBWHB_VERSION, '(max-width: ' . (int) $s['general']['breakpoint'] . 'px)' );
		wp_add_inline_style( 'wbwhb', self::css_vars( $s ) );
		wp_enqueue_script( 'wbwhb', WBWHB_URL . 'assets/js/wbwhb.js', array(), WBWHB_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	/** Brand colours and sizes as CSS variables. */
	public static function css_vars( $s ) {
		$st   = $s['style'];
		$c    = $s['content'];
		$vars = array(
			'--wbwhb-top-bg'     => $st['top_bg'],
			'--wbwhb-top-c'      => $st['top_color'],
			'--wbwhb-top-h'      => $st['top_height'] . 'px',
			'--wbwhb-top-fs'     => $st['top_font'] . 'px',
			'--wbwhb-main-bg'    => $st['main_bg'],
			'--wbwhb-main-c'     => $st['main_color'],
			'--wbwhb-main-h'     => $st['main_height'] . 'px',
			'--wbwhb-main-fs'    => $st['main_font'] . 'px',
			'--wbwhb-bot-bg'     => $st['bottom_bg'],
			'--wbwhb-bot-c'      => $st['bottom_color'],
			'--wbwhb-bot-h'      => $st['bottom_height'] . 'px',
			'--wbwhb-bot-fs'     => $st['bottom_font'] . 'px',
			'--wbwhb-accent'     => $st['accent'],
			'--wbwhb-accent-c'   => $st['accent_text'],
			'--wbwhb-btn-bg'     => $st['btn_bg'],
			'--wbwhb-btn-c'      => $st['btn_text'],
			'--wbwhb-r'          => $st['radius'] . 'px',
			'--wbwhb-w'          => $s['general']['full_width'] ? '100%' : $s['general']['container'] . 'px',
			'--wbwhb-logo-w'     => $c['logo_width'] . 'px',
			'--wbwhb-logo-w-m'   => $c['logo_width_m'] . 'px',
			'--wbwhb-ann-speed'  => $c['announce_speed'] . 's',
			'--wbwhb-trans-c'    => $st['trans_color'],
		);
		$out = '';
		foreach ( $vars as $k => $v ) {
			$out .= $k . ':' . $v . ';';
		}
		return '#wbwhb,.wbwhb-drawer,.wbwhb-search-ov,.wbwhb-login{' . $out . '}';
	}

	public static function print_header() {
		if ( self::$printed || ! self::active() ) {
			return;
		}
		self::$printed = true;
		echo self::markup( WBWHB_Settings::get() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while building.
	}

	/**
	 * Themes without wp_body_open(): print the header in the footer and let the
	 * script move it to the top of the page.
	 */
	public static function fallback() {
		if ( self::$printed || ! self::active() ) {
			return;
		}
		self::$printed = true;
		echo '<template id="wbwhb-late">' . self::markup( WBWHB_Settings::get() ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/* ------------------------------------------------------------------ markup */

	/**
	 * Full header markup for the given settings.
	 *
	 * @param array $s       Settings.
	 * @param bool  $preview Admin preview (unsaved settings).
	 */
	public static function markup( $s, $preview = false ) {
		self::$s       = $s;
		self::$preview = $preview;
		$licensed      = wbwhb_licensed();
		$st            = $s['style'];
		$rows          = array();

		foreach ( array_keys( WBWHB_Settings::rows() ) as $row ) {
			if ( 'main' !== $row && ( ! $licensed || empty( $st[ $row . '_on' ] ) ) ) {
				continue;
			}
			$html = self::row( $row );
			if ( '' !== $html ) {
				$rows[ $row ] = $html;
			}
		}
		if ( ! $rows ) {
			return '';
		}

		$sticky  = $s['general']['sticky'];
		$classes = array( 'wbwhb', 'wbwhb--sticky-' . $sticky );
		if ( $s['general']['shadow'] ) {
			$classes[] = 'wbwhb--shadow';
		}
		if ( ! empty( $st['border'] ) ) {
			$classes[] = 'wbwhb--lines';
		}
		if ( isset( $rows['top'] ) ) {
			$classes[] = 'wbwhb--has-top';
		}
		if ( ! $preview && ! empty( $s['general']['transparent'] ) && is_front_page() ) {
			$classes[] = 'wbwhb--transparent';
		}

		$out  = '<header id="wbwhb" class="' . esc_attr( implode( ' ', $classes ) ) . '" role="banner" data-sticky="' . esc_attr( $sticky ) . '">';
		$out .= implode( '', $rows );
		$out .= '</header>';
		if ( isset( $rows['top'] ) && ! empty( $s['general']['top_close'] ) && ! $preview ) {
			// Hide a top bar the visitor closed before the page paints (no flash).
			$out .= '<script>try{if(localStorage.getItem("wbwhb-top-' . esc_js( self::top_key() ) . '")){document.getElementById("wbwhb").classList.add("wbwhb--top-closed")}}catch(e){}</script>';
		}
		$out .= self::drawer();
		$out .= self::search_overlay();
		$out .= self::login_popup();
		return $out;
	}

	private static function items_for( $row ) {
		$items = array();
		foreach ( self::$s['layout'] as $it ) {
			if ( $it['row'] === $row && ! empty( $it['on'] ) ) {
				$items[] = $it;
			}
		}
		return $items;
	}

	private static function row( $row ) {
		$zones = array(
			'left'   => '',
			'center' => '',
			'right'  => '',
		);
		$grow  = array();
		$any_m = false;
		foreach ( self::items_for( $row ) as $it ) {
			$html = self::item( $it );
			if ( '' === $html ) {
				continue;
			}
			$zones[ $it['zone'] ] .= $html;
			if ( in_array( $it['type'], array( 'announcement', 'searchbar' ), true ) ) {
				$grow[ $it['zone'] ] = true;
			}
			if ( ! empty( $it['mobile'] ) ) {
				$any_m = true;
			}
		}
		if ( '' === implode( '', $zones ) ) {
			return '';
		}

		$st     = self::$s['style'];
		$cls    = array( 'wbwhb-row', 'wbwhb-' . $row );
		$mobile = 'main' === $row ? true : ! empty( $st[ $row . '_mobile' ] );
		if ( ! $mobile || ( 'main' !== $row && ! $any_m ) ) {
			$cls[] = 'wbwhb-m-hide';
		}
		if ( '' !== $zones['center'] ) {
			$cls[] = 'has-center';
		}

		$out = '<div class="' . esc_attr( implode( ' ', $cls ) ) . '"><div class="wbwhb-wrap">';
		foreach ( $zones as $zone => $html ) {
			if ( '' === $html && 'center' === $zone ) {
				continue;
			}
			$out .= '<div class="wbwhb-zone wbwhb-' . $zone . ( isset( $grow[ $zone ] ) ? ' has-grow' : '' ) . '">' . $html . '</div>';
		}
		if ( 'top' === $row && ! empty( self::$s['general']['top_close'] ) ) {
			$out .= '<button type="button" class="wbwhb-top-close" data-key="' . esc_attr( self::top_key() ) . '" aria-label="' . esc_attr__( 'Close this bar', 'wbw-header-builder' ) . '">' . WBWHB_Icons::get( 'close' ) . '</button>';
		}
		if ( 'main' === $row && self::has_drawer() ) {
			$out .= '<button type="button" class="wbwhb-burger" aria-controls="wbwhb-drawer" aria-expanded="false" aria-label="' . esc_attr__( 'Open menu', 'wbw-header-builder' ) . '">' . WBWHB_Icons::get( 'menu' ) . '</button>';
		}
		$out .= '</div></div>';
		return $out;
	}

	/** Wrapper for one item. */
	private static function wrap( $it, $html, $extra = '' ) {
		if ( '' === $html ) {
			return '';
		}
		$cls = 'wbwhb-item wbwhb-it-' . $it['type'] . ( empty( $it['mobile'] ) ? ' wbwhb-m-hide' : '' ) . ( $extra ? ' ' . $extra : '' );
		return '<div class="' . esc_attr( $cls ) . '">' . $html . '</div>';
	}

	private static function label( $it, $text ) {
		if ( empty( $it['text'] ) || '' === $text ) {
			return '';
		}
		return '<span class="wbwhb-lbl">' . esc_html( $text ) . '</span>';
	}

	private static function link( $url, $icon, $inner, $attrs = '', $class = 'wbwhb-link' ) {
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . $attrs . '>' . WBWHB_Icons::get( $icon ) . $inner . '</a>';
	}

	public static function item( $it ) {
		$c    = self::$s['content'];
		$type = $it['type'];
		switch ( $type ) {
			case 'logo':
				return self::wrap( $it, self::logo() );

			case 'site_icon':
				$url = get_site_icon_url( 96 );
				if ( ! $url ) {
					return self::$preview ? self::wrap( $it, '<span class="wbwhb-siteicon wbwhb-siteicon--empty">' . WBWHB_Icons::get( 'star' ) . '</span>' ) : '';
				}
				return self::wrap( $it, '<a class="wbwhb-siteicon" href="' . esc_url( home_url( '/' ) ) . '"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '" width="40" height="40"></a>' );

			case 'menu':
				$menu = self::menu( $it, 'wbwhb-menu' );
				return $menu ? self::wrap( $it, '<nav class="wbwhb-nav" aria-label="' . esc_attr( 'main' === $it['row'] ? __( 'Main menu', 'wbw-header-builder' ) : __( 'Secondary menu', 'wbw-header-builder' ) ) . '">' . $menu . '</nav>' ) : '';

			case 'search':
				return self::wrap( $it, '<button type="button" class="wbwhb-link wbwhb-search-btn" aria-controls="wbwhb-search" aria-expanded="false" aria-label="' . esc_attr__( 'Search', 'wbw-header-builder' ) . '">' . WBWHB_Icons::get( 'search' ) . self::label( $it, __( 'Search', 'wbw-header-builder' ) ) . '</button>' );

			case 'searchbar':
				return self::wrap( $it, self::search_form( 'wbwhb-sbar' ) );

			case 'categories':
				return self::wrap( $it, self::categories() );

			case 'account':
				$in    = is_user_logged_in();
				$label = $in ? $c['account_label'] : $c['login_label'];
				$attrs = ' aria-label="' . esc_attr( $label ) . '"';
				if ( ! $in && ! empty( $c['login_popup'] ) ) {
					$attrs .= ' data-wbwhb-login aria-haspopup="dialog" aria-controls="wbwhb-login"';
				}
				return self::wrap( $it, self::link( self::account_url(), 'user', self::label( $it, $label ), $attrs ) );

			case 'wishlist':
				$count = self::wishlist_count();
				$badge = null === $count ? '' : '<span class="wbwhb-count wbwhb-wl-count">' . (int) $count . '</span>';
				return self::wrap( $it, self::link( self::wishlist_url(), 'heart', $badge . self::label( $it, $c['wishlist_label'] ), ' aria-label="' . esc_attr( $c['wishlist_label'] ) . '"', 'wbwhb-link wbwhb-badged' ) );

			case 'cart':
				$url = self::cart_url();
				if ( ! $url ) {
					return '';
				}
				$total = $c['cart_total'] ? '<span class="wbwhb-cart-total">' . wp_kses_post( self::cart_total() ) . '</span>' : '';
				$badge = '<span class="wbwhb-count wbwhb-cart-count">' . (int) self::cart_count() . '</span>';
				return self::wrap( $it, self::link( $url, 'cart', $badge . self::label( $it, $c['cart_label'] ) . $total, ' aria-label="' . esc_attr( $c['cart_label'] ) . '"', 'wbwhb-link wbwhb-badged' ) );

			case 'button':
				$text = isset( $it['btn_text'] ) ? $it['btn_text'] : '';
				if ( '' === $text ) {
					return '';
				}
				$attrs = ! empty( $it['btn_newtab'] ) ? ' target="_blank" rel="noopener"' : '';
				$cls   = 'wbwhb-btn' . ( isset( $it['btn_style'] ) && 'outline' === $it['btn_style'] ? ' wbwhb-btn--outline' : '' );
				return self::wrap( $it, '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $it['btn_url'] ? $it['btn_url'] : home_url( '/' ) ) . '"' . $attrs . '>' . ( ! empty( $it['btn_icon'] ) ? WBWHB_Icons::get( $it['btn_icon'] ) : '' ) . '<span>' . esc_html( $text ) . '</span></a>' );

			case 'phone':
				if ( '' === $c['phone'] ) {
					return '';
				}
				return self::wrap( $it, self::link( 'tel:' . preg_replace( '/[^0-9+]/', '', $c['phone'] ), 'phone', self::label( $it, $c['phone'] ), ' aria-label="' . esc_attr( $c['phone'] ) . '"' ) );

			case 'email':
				if ( '' === $c['email'] ) {
					return '';
				}
				$mail = antispambot( $c['email'] );
				return self::wrap( $it, '<a class="wbwhb-link" href="mailto:' . esc_attr( $mail ) . '" aria-label="' . esc_attr__( 'Email', 'wbw-header-builder' ) . '">' . WBWHB_Icons::get( 'mail' ) . ( empty( $it['text'] ) ? '' : '<span class="wbwhb-lbl">' . esc_html( $mail ) . '</span>' ) . '</a>' );

			case 'whatsapp':
				$num = preg_replace( '/[^0-9]/', '', $c['whatsapp'] ? $c['whatsapp'] : ( self::$preview ? $c['phone'] : '' ) );
				if ( '' === $num ) {
					return '';
				}
				return self::wrap( $it, self::link( 'https://wa.me/' . $num, 'whatsapp', self::label( $it, $c['whatsapp_label'] ), ' target="_blank" rel="noopener" aria-label="WhatsApp"' ) );

			case 'address':
				if ( '' === $c['address'] ) {
					return '';
				}
				return self::wrap( $it, self::link( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $c['address'] ), 'map-pin', self::label( $it, $c['address'] ), ' target="_blank" rel="noopener" aria-label="' . esc_attr( $c['address'] ) . '"' ) );

			case 'hours':
				if ( '' === $c['hours'] ) {
					return '';
				}
				return self::wrap( $it, '<span class="wbwhb-link">' . WBWHB_Icons::get( 'clock' ) . '<span class="wbwhb-lbl">' . esc_html( $c['hours'] ) . '</span></span>' );

			case 'social':
				return self::wrap( $it, self::social() );

			case 'announcement':
				return self::wrap( $it, self::announcement() );

			case 'text':
				$txt = isset( $it['txt'] ) ? $it['txt'] : '';
				if ( '' === $txt ) {
					return '';
				}
				$inner = ( ! empty( $it['icon'] ) ? WBWHB_Icons::get( $it['icon'] ) : '' ) . '<span class="wbwhb-lbl">' . esc_html( $txt ) . '</span>';
				return self::wrap( $it, ! empty( $it['url'] ) ? '<a class="wbwhb-link" href="' . esc_url( $it['url'] ) . '">' . $inner . '</a>' : '<span class="wbwhb-link">' . $inner . '</span>' );

			case 'language':
				return self::wrap( $it, self::language( $it ) );

			case 'countdown':
				return self::wrap( $it, self::countdown( $it ) );

			case 'html':
				$html = isset( $it['html'] ) ? trim( $it['html'] ) : '';
				if ( '' === $html ) {
					return '';
				}
				return self::wrap( $it, '<div class="wbwhb-html">' . do_shortcode( $html ) . '</div>' );
		}
		return '';
	}

	/* ------------------------------------------------------------------ parts */

	private static function logo() {
		$c     = self::$s['content'];
		$id    = $c['logo_id'] ? $c['logo_id'] : (int) get_theme_mod( 'custom_logo' );
		$name  = get_bloginfo( 'name' );
		$img   = $id ? wp_get_attachment_image( $id, 'medium', false, array( 'class' => 'wbwhb-logo-img', 'alt' => $name, 'loading' => 'eager', 'decoding' => 'async' ) ) : '';
		$title = 'yes' === $c['show_title'] || ( 'auto' === $c['show_title'] && ! $img );
		$out   = '<a class="wbwhb-logo" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . $img;
		if ( $title || $c['show_tagline'] ) {
			$out .= '<span class="wbwhb-brand">';
			if ( $title ) {
				$out .= '<span class="wbwhb-title">' . esc_html( $name ) . '</span>';
			}
			if ( $c['show_tagline'] && get_bloginfo( 'description' ) ) {
				$out .= '<span class="wbwhb-tagline">' . esc_html( get_bloginfo( 'description' ) ) . '</span>';
			}
			$out .= '</span>';
		}
		return $out . '</a>';
	}

	/** Which menu an item shows: its own choice, the row's location, then sensible fallbacks. */
	private static function menu_id( $it ) {
		if ( ! empty( $it['menu'] ) && is_nav_menu( $it['menu'] ) ) {
			return (int) $it['menu'];
		}
		$locs = get_nav_menu_locations();
		$map  = array(
			'main'   => 'wbwhb-primary',
			'top'    => 'wbwhb-top',
			'bottom' => 'wbwhb-bottom',
		);
		$loc  = $map[ $it['row'] ];
		if ( ! empty( $locs[ $loc ] ) && is_nav_menu( $locs[ $loc ] ) ) {
			return (int) $locs[ $loc ];
		}
		if ( 'main' !== $it['row'] ) {
			return 0;
		}
		foreach ( array( 'primary', 'menu-1', 'main', 'main-menu', 'header', 'header-menu', 'primary-menu', 'top' ) as $theme_loc ) {
			if ( ! empty( $locs[ $theme_loc ] ) && is_nav_menu( $locs[ $theme_loc ] ) ) {
				return (int) $locs[ $theme_loc ];
			}
		}
		$menus = wp_get_nav_menus();
		return $menus ? (int) $menus[0]->term_id : -1; // -1 = list pages.
	}

	private static function menu( $it, $class ) {
		$id = self::menu_id( $it );
		if ( 'wbwhb-menu' === $class && ! empty( $it['mega'] ) ) {
			$class .= ' wbwhb-menu--mega';
		}
		if ( $id > 0 ) {
			return wp_nav_menu(
				array(
					'menu'        => $id,
					'container'   => false,
					'menu_class'  => $class,
					'depth'       => 3,
					'echo'        => false,
					'fallback_cb' => false,
				)
			);
		}
		if ( -1 === $id ) {
			$pages = wp_list_pages(
				array(
					'title_li' => '',
					'depth'    => 2,
					'echo'     => false,
					'number'   => 8,
					'sort_column' => 'menu_order,post_title',
				)
			);
			if ( $pages ) {
				return '<ul class="' . esc_attr( $class ) . '"><li class="page_item"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'wbw-header-builder' ) . '</a></li>' . $pages . '</ul>';
			}
		}
		if ( self::$preview ) {
			return '<ul class="' . esc_attr( $class ) . '"><li><a href="#">' . esc_html__( 'Help', 'wbw-header-builder' ) . '</a></li><li><a href="#">' . esc_html__( 'Track order', 'wbw-header-builder' ) . '</a></li></ul>';
		}
		return '';
	}

	public static function search_form( $class ) {
		$c   = self::$s['content'];
		$wc  = $c['search_products'] && post_type_exists( 'product' );
		$out = '<form role="search" method="get" class="' . esc_attr( $class ) . '" action="' . esc_url( home_url( '/' ) ) . '">';
		$out .= '<label class="screen-reader-text" for="' . esc_attr( $class ) . '-q">' . esc_html__( 'Search for:', 'wbw-header-builder' ) . '</label>';
		$out .= WBWHB_Icons::get( 'search', 'wbwhb-i wbwhb-sicon' );
		$out .= '<input id="' . esc_attr( $class ) . '-q" type="search" name="s" value="' . esc_attr( get_search_query() ) . '" placeholder="' . esc_attr( $c['search_placeholder'] ) . '" autocomplete="off">';
		if ( $wc ) {
			$out .= '<input type="hidden" name="post_type" value="product">';
		}
		$out .= '<button type="submit">' . esc_html( $c['search_button'] ) . '</button></form>';
		return $out;
	}

	private static function categories() {
		$c   = self::$s['content'];
		$tax = taxonomy_exists( 'product_cat' ) ? 'product_cat' : 'category';
		$terms = get_terms(
			array(
				'taxonomy'   => $tax,
				'parent'     => 0,
				'hide_empty' => ! self::$preview,
				'number'     => $c['cats_max'],
				'exclude'    => array( (int) get_option( 'product_cat' === $tax ? 'default_product_cat' : 'default_category' ) ),
			)
		);
		$list = '';
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$list .= '<li><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( $t->name ) . '</a></li>';
			}
		}
		if ( '' === $list ) {
			if ( ! self::$preview ) {
				return '';
			}
			foreach ( array( __( 'Clothing', 'wbw-header-builder' ), __( 'Electronics', 'wbw-header-builder' ), __( 'Home & Kitchen', 'wbw-header-builder' ) ) as $n ) {
				$list .= '<li><a href="#">' . esc_html( $n ) . '</a></li>';
			}
		}
		return '<div class="wbwhb-cats"><button type="button" class="wbwhb-cats-btn" aria-expanded="false">' . WBWHB_Icons::get( 'grid' ) . '<span>' . esc_html( $c['cats_label'] ) . '</span>' . WBWHB_Icons::get( 'chevron', 'wbwhb-i wbwhb-chev' ) . '</button><ul class="wbwhb-cats-list">' . $list . '</ul></div>';
	}

	private static function social() {
		$c   = self::$s['content'];
		$out = '';
		foreach ( WBWHB_Settings::socials() as $net => $name ) {
			$url = isset( $c['social'][ $net ] ) ? $c['social'][ $net ] : '';
			if ( '' === $url ) {
				continue;
			}
			$out .= '<a class="wbwhb-soc wbwhb-soc-' . esc_attr( $net ) . '" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $name ) . '"' . ( $c['social_newtab'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . WBWHB_Icons::get( $net ) . '</a>';
		}
		return $out ? '<div class="wbwhb-socials">' . $out . '</div>' : '';
	}

	private static function announcement() {
		$c     = self::$s['content'];
		$lines = array_filter( array_map( 'trim', explode( "\n", (string) $c['announce'] ) ) );
		if ( ! $lines ) {
			return '';
		}
		$set = '';
		foreach ( $lines as $line ) {
			$set .= '<span class="wbwhb-ann-msg">' . esc_html( $line ) . '</span>';
		}
		if ( $c['announce_url'] ) {
			$set = '<a href="' . esc_url( $c['announce_url'] ) . '">' . $set . '</a>';
		}
		$dir = $c['announce_dir'];
		if ( 'static' === $dir ) {
			return '<div class="wbwhb-ann wbwhb-ann--static"><div class="wbwhb-ann-track"><span class="wbwhb-ann-set">' . $set . '</span></div></div>';
		}
		return '<div class="wbwhb-ann wbwhb-ann--' . esc_attr( $dir ) . ( $c['announce_pause'] ? ' wbwhb-ann--pause' : '' ) . '" role="marquee" aria-label="' . esc_attr( implode( ' · ', $lines ) ) . '"><div class="wbwhb-ann-track"><span class="wbwhb-ann-set">' . $set . '</span><span class="wbwhb-ann-set" aria-hidden="true">' . $set . '</span></div></div>';
	}

	/**
	 * Languages for the switcher: from Polylang, WPML or TranslatePress, else the list on the Content tab.
	 *
	 * @return array[] Each: name, code, url, current.
	 */
	private static function languages() {
		$out = array();
		if ( function_exists( 'pll_the_languages' ) ) {
			$raw = pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 0 ) );
			foreach ( (array) $raw as $l ) {
				$out[] = array( 'name' => $l['name'], 'code' => $l['slug'], 'url' => $l['url'], 'current' => ! empty( $l['current_lang'] ) );
			}
		} elseif ( has_filter( 'wpml_active_languages' ) ) {
			$raw = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
			foreach ( (array) $raw as $l ) {
				$out[] = array( 'name' => $l['native_name'], 'code' => $l['code'], 'url' => $l['url'], 'current' => ! empty( $l['active'] ) );
			}
		} elseif ( function_exists( 'trp_custom_language_switcher' ) ) {
			$cur = get_locale();
			foreach ( (array) trp_custom_language_switcher() as $l ) {
				$out[] = array( 'name' => $l['language_name'], 'code' => $l['short_language_name'], 'url' => $l['current_page_url'], 'current' => $l['language_code'] === $cur );
			}
		} else {
			// Manual list: one "Name | link" per line. The current one is the longest link the page address starts with.
			$here  = self::current_url();
			$lines = array_filter( array_map( 'trim', explode( "\n", (string) self::$s['content']['languages'] ) ) );
			$best  = -1;
			foreach ( $lines as $line ) {
				$parts = array_map( 'trim', explode( '|', $line, 2 ) );
				if ( '' === $parts[0] ) {
					continue;
				}
				$url   = isset( $parts[1] ) && '' !== $parts[1] ? $parts[1] : home_url( '/' );
				$code  = strtoupper( substr( preg_replace( '/[^\p{L}]/u', '', $parts[0] ), 0, 2 ) );
				$out[] = array( 'name' => $parts[0], 'code' => $code, 'url' => $url, 'current' => false );
				$u     = set_url_scheme( $url );
				if ( 0 === strpos( $here, untrailingslashit( $u ) ) && strlen( $u ) > $best ) {
					$best = strlen( $u );
					$cur  = count( $out ) - 1;
				}
			}
			if ( $out ) {
				$out[ isset( $cur ) ? $cur : 0 ]['current'] = true;
			}
		}
		if ( ! $out && self::$preview ) {
			$out = array(
				array( 'name' => 'English', 'code' => 'en', 'url' => '#', 'current' => true ),
				array( 'name' => 'Español', 'code' => 'es', 'url' => '#', 'current' => false ),
				array( 'name' => 'Deutsch', 'code' => 'de', 'url' => '#', 'current' => false ),
			);
		}
		return $out;
	}

	private static function language( $it ) {
		$langs = self::languages();
		if ( count( $langs ) < 2 && ! self::$preview ) {
			return '';
		}
		$current = $langs ? $langs[0] : null;
		$list    = '';
		foreach ( $langs as $l ) {
			if ( $l['current'] ) {
				$current = $l;
			}
			$list .= '<li><a href="' . esc_url( $l['url'] ) . '" hreflang="' . esc_attr( strtolower( $l['code'] ) ) . '"' . ( $l['current'] ? ' aria-current="true" class="is-current"' : '' ) . '>' . esc_html( $l['name'] ) . '</a></li>';
		}
		if ( ! $current ) {
			return '';
		}
		$shown = empty( $it['text'] ) ? strtoupper( $current['code'] ) : $current['name'];
		return '<div class="wbwhb-dd wbwhb-lang"><button type="button" class="wbwhb-link wbwhb-dd-btn" aria-expanded="false" aria-label="' . esc_attr__( 'Language', 'wbw-header-builder' ) . ': ' . esc_attr( $current['name'] ) . '">' . WBWHB_Icons::get( 'globe' ) . '<span class="wbwhb-lang-cur">' . esc_html( $shown ) . '</span>' . WBWHB_Icons::get( 'chevron', 'wbwhb-i wbwhb-chev' ) . '</button><ul class="wbwhb-dd-list">' . $list . '</ul></div>';
	}

	private static function countdown( $it ) {
		$end = isset( $it['cd_end'] ) ? $it['cd_end'] : '';
		if ( '' === $end ) {
			return '';
		}
		$dt = date_create_immutable( $end, wp_timezone() );
		if ( ! $dt ) {
			return '';
		}
		$ts   = $dt->getTimestamp();
		$left = $ts - time();
		if ( $left <= 0 ) {
			if ( ! self::$preview ) {
				return '';
			}
			$left = 0;
		}
		$units = array(
			'd' => array( (int) floor( $left / DAY_IN_SECONDS ), _x( 'd', 'days, short', 'wbw-header-builder' ) ),
			'h' => array( (int) floor( $left % DAY_IN_SECONDS / HOUR_IN_SECONDS ), _x( 'h', 'hours, short', 'wbw-header-builder' ) ),
			'm' => array( (int) floor( $left % HOUR_IN_SECONDS / MINUTE_IN_SECONDS ), _x( 'm', 'minutes, short', 'wbw-header-builder' ) ),
			's' => array( $left % MINUTE_IN_SECONDS, _x( 's', 'seconds, short', 'wbw-header-builder' ) ),
		);
		$time = '';
		foreach ( $units as $u => $v ) {
			$time .= '<span class="wbwhb-cd-u"><b data-u="' . $u . '">' . sprintf( '%02d', $v[0] ) . '</b>' . esc_html( $v[1] ) . '</span>';
		}
		$txt   = isset( $it['txt'] ) && '' !== $it['txt'] ? '<span class="wbwhb-lbl">' . esc_html( $it['txt'] ) . '</span>' : '';
		$inner = WBWHB_Icons::get( 'clock' ) . $txt . '<span class="wbwhb-cd-t" role="timer">' . $time . '</span>';
		$attrs = ' class="wbwhb-cd" data-end="' . esc_attr( $ts ) . '"';
		return ! empty( $it['url'] ) ? '<a href="' . esc_url( $it['url'] ) . '"' . $attrs . '>' . $inner . '</a>' : '<span' . $attrs . '>' . $inner . '</span>';
	}

	/** Address of the page being shown. */
	private static function current_url() {
		$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : wp_parse_url( home_url(), PHP_URL_HOST );
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		return set_url_scheme( 'http://' . $host . $uri );
	}

	/** Key that changes when the top bar's content changes, so a closed bar comes back with new news. */
	private static function top_key() {
		$bits = self::$s['content']['announce'];
		foreach ( self::items_for( 'top' ) as $it ) {
			$bits .= wp_json_encode( $it );
		}
		return substr( md5( $bits ), 0, 8 );
	}

	/** Login popup for logged-out visitors (the account link still works without JavaScript). */
	private static function login_popup() {
		if ( empty( self::$s['content']['login_popup'] ) || ( is_user_logged_in() && ! self::$preview ) ) {
			return '';
		}
		$has = false;
		foreach ( self::$s['layout'] as $it ) {
			if ( 'account' === $it['type'] && ! empty( $it['on'] ) ) {
				$has = true;
			}
		}
		if ( ! $has ) {
			return '';
		}
		$here = self::current_url();
		$form = wp_login_form(
			array(
				'echo'           => false,
				'redirect'       => $here,
				'form_id'        => 'wbwhb-loginform',
				'id_username'    => 'wbwhb-user',
				'id_password'    => 'wbwhb-pass',
				'id_remember'    => 'wbwhb-remember',
				'id_submit'      => 'wbwhb-submit',
				'label_username' => __( 'Username or email', 'wbw-header-builder' ),
				'label_log_in'   => __( 'Log in', 'wbw-header-builder' ),
				'remember'       => true,
			)
		);
		$links = '<a href="' . esc_url( wp_lostpassword_url( $here ) ) . '">' . esc_html__( 'Lost your password?', 'wbw-header-builder' ) . '</a>';
		if ( get_option( 'users_can_register' ) || ( function_exists( 'wc_get_page_permalink' ) && 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) ) {
			$links .= '<a href="' . esc_url( self::account_url() !== wp_login_url() ? self::account_url() : wp_registration_url() ) . '">' . esc_html__( 'Create an account', 'wbw-header-builder' ) . '</a>';
		}
		return '<div class="wbwhb-login" id="wbwhb-login" hidden><div class="wbwhb-login-bg" data-wbwhb-close></div><div class="wbwhb-login-box" role="dialog" aria-modal="true" aria-labelledby="wbwhb-login-h"><button type="button" class="wbwhb-close" data-wbwhb-close aria-label="' . esc_attr__( 'Close', 'wbw-header-builder' ) . '">' . WBWHB_Icons::get( 'close' ) . '</button><div class="wbwhb-login-ic">' . WBWHB_Icons::get( 'user' ) . '</div><h2 id="wbwhb-login-h">' . esc_html__( 'Welcome back', 'wbw-header-builder' ) . '</h2>' . $form . '<p class="wbwhb-login-links">' . $links . '</p></div></div>';
	}

	/* ---------------------------------------------------------- drawer & search */

	private static function drawer_items() {
		$menus = array();
		$extra = array();
		foreach ( self::$s['layout'] as $it ) {
			if ( empty( $it['on'] ) ) {
				continue;
			}
			if ( 'menu' === $it['type'] && ( 'main' === $it['row'] || wbwhb_licensed() ) ) {
				$menus[] = $it;
			} elseif ( in_array( $it['type'], array( 'button', 'phone', 'email', 'whatsapp', 'account', 'social' ), true ) && empty( $it['mobile'] ) ) {
				$extra[ $it['type'] . ( 'button' === $it['type'] ? $it['id'] : '' ) ] = $it;
			}
		}
		return array( $menus, $extra );
	}

	private static function has_drawer() {
		list( $menus, $extra ) = self::drawer_items();
		return (bool) ( $menus || $extra );
	}

	private static function drawer() {
		list( $menus, $extra ) = self::drawer_items();
		if ( ! $menus && ! $extra ) {
			return '';
		}
		$out = '<div class="wbwhb-drawer" id="wbwhb-drawer" hidden><div class="wbwhb-drawer-bg" data-wbwhb-close></div><div class="wbwhb-drawer-panel" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Menu', 'wbw-header-builder' ) . '">';
		$out .= '<div class="wbwhb-drawer-head">' . self::logo() . '<button type="button" class="wbwhb-close" data-wbwhb-close aria-label="' . esc_attr__( 'Close menu', 'wbw-header-builder' ) . '">' . WBWHB_Icons::get( 'close' ) . '</button></div>';
		$out .= self::search_form( 'wbwhb-dsearch' );
		foreach ( $menus as $it ) {
			$menu = self::menu( $it, 'wbwhb-dmenu' );
			if ( $menu ) {
				$out .= '<nav class="wbwhb-dnav" aria-label="' . esc_attr__( 'Menu', 'wbw-header-builder' ) . '">' . $menu . '</nav>';
			}
		}
		if ( $extra ) {
			$out .= '<div class="wbwhb-dextra">';
			foreach ( $extra as $it ) {
				$it['text']   = 'social' === $it['type'] ? 0 : 1;
				$it['mobile'] = 1;
				$out         .= self::item( $it );
			}
			$out .= '</div>';
		}
		return $out . '</div></div>';
	}

	private static function search_overlay() {
		$has = false;
		foreach ( self::$s['layout'] as $it ) {
			if ( 'search' === $it['type'] && ! empty( $it['on'] ) ) {
				$has = true;
			}
		}
		if ( ! $has ) {
			return '';
		}
		return '<div class="wbwhb-search-ov" id="wbwhb-search" hidden><div class="wbwhb-search-box" role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Search', 'wbw-header-builder' ) . '">' . self::search_form( 'wbwhb-osearch' ) . '<button type="button" class="wbwhb-close" data-wbwhb-close aria-label="' . esc_attr__( 'Close search', 'wbw-header-builder' ) . '">' . WBWHB_Icons::get( 'close' ) . '</button></div></div>';
	}

	/* ------------------------------------------------------------ shop links */

	private static function account_url() {
		$c = self::$s['content'];
		if ( $c['account_url'] ) {
			return $c['account_url'];
		}
		if ( function_exists( 'wc_get_page_permalink' ) ) {
			$u = wc_get_page_permalink( 'myaccount' );
			if ( $u && home_url( '/' ) !== $u ) {
				return $u;
			}
		}
		return is_user_logged_in() ? admin_url( 'profile.php' ) : wp_login_url();
	}

	private static function wishlist_url() {
		$c = self::$s['content'];
		if ( $c['wishlist_url'] ) {
			return $c['wishlist_url'];
		}
		if ( function_exists( 'YITH_WCWL' ) && method_exists( YITH_WCWL(), 'get_wishlist_url' ) ) {
			return YITH_WCWL()->get_wishlist_url();
		}
		if ( function_exists( 'tinv_url_wishlist_default' ) ) {
			return tinv_url_wishlist_default();
		}
		return home_url( '/wishlist/' );
	}

	private static function wishlist_count() {
		if ( function_exists( 'yith_wcwl_count_all_products' ) ) {
			return (int) yith_wcwl_count_all_products();
		}
		return self::$preview ? 0 : null;
	}

	private static function cart_url() {
		$c = self::$s['content'];
		if ( $c['cart_url'] ) {
			return $c['cart_url'];
		}
		if ( function_exists( 'wc_get_cart_url' ) ) {
			return wc_get_cart_url();
		}
		return self::$preview ? '#' : '';
	}

	private static function cart_count() {
		if ( function_exists( 'WC' ) && WC()->cart ) {
			return WC()->cart->get_cart_contents_count();
		}
		return 0;
	}

	private static function cart_total() {
		if ( function_exists( 'WC' ) && WC()->cart ) {
			return WC()->cart->get_cart_subtotal();
		}
		return '';
	}

	/** Live cart count and total after "Add to cart" (WooCommerce fragments). */
	public static function cart_fragments( $fragments ) {
		if ( ! WBWHB_Settings::enabled() ) {
			return $fragments;
		}
		$fragments['span.wbwhb-cart-count'] = '<span class="wbwhb-count wbwhb-cart-count">' . (int) self::cart_count() . '</span>';
		$fragments['span.wbwhb-cart-total'] = '<span class="wbwhb-cart-total">' . wp_kses_post( self::cart_total() ) . '</span>';
		return $fragments;
	}
}
