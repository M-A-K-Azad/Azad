<?php
/**
 * Settings: defaults, element catalogue, presets and sanitising.
 *
 * Everything lives in one option, `wbwhb_settings`:
 * - `layout`  list of header items (type, row, zone, on/off, show on mobile, own options)
 * - `content` phone, email, social links, announcement and other shared text
 * - `style`   row colours, sizes, brand colours
 * - `general` master on/off switch, sticky header, extra theme selectors to hide
 *
 * @package WBWHeaderBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWHB_Settings {

	const OPT = 'wbwhb_settings';

	/** @var array|null */
	private static $cache = null;

	public static function rows() {
		return array(
			'top'    => __( 'Top bar (above header)', 'wbw-header-builder' ),
			'main'   => __( 'Main header', 'wbw-header-builder' ),
			'bottom' => __( 'Below header', 'wbw-header-builder' ),
		);
	}

	public static function zones() {
		return array(
			'left'   => __( 'Left', 'wbw-header-builder' ),
			'center' => __( 'Center', 'wbw-header-builder' ),
			'right'  => __( 'Right', 'wbw-header-builder' ),
		);
	}

	/**
	 * Element types. `opts` are the options each item of that type has on its own
	 * (shared details such as the phone number are on the Content tab).
	 */
	public static function types() {
		return array(
			'logo'         => array( __( 'Site logo', 'wbw-header-builder' ), 'image', __( 'Your logo, or the site title if there is no logo.', 'wbw-header-builder' ), array() ),
			'site_icon'    => array( __( 'Site icon', 'wbw-header-builder' ), 'star', __( 'The small square site icon (favicon).', 'wbw-header-builder' ), array() ),
			'menu'         => array( __( 'Site links (menu)', 'wbw-header-builder' ), 'menu', __( 'Your menu, with drop-downs. On phones it moves into the side drawer.', 'wbw-header-builder' ), array( 'menu', 'mega' ) ),
			'search'       => array( __( 'Search icon', 'wbw-header-builder' ), 'search', __( 'Opens a full-screen search box.', 'wbw-header-builder' ), array() ),
			'searchbar'    => array( __( 'Search bar', 'wbw-header-builder' ), 'search', __( 'A wide search box with a button.', 'wbw-header-builder' ), array() ),
			'categories'   => array( __( 'Categories menu', 'wbw-header-builder' ), 'grid', __( 'Drop-down list of product (or post) categories.', 'wbw-header-builder' ), array() ),
			'account'      => array( __( 'My Account', 'wbw-header-builder' ), 'user', __( 'Login / My Account link with icon.', 'wbw-header-builder' ), array() ),
			'wishlist'     => array( __( 'Wishlist', 'wbw-header-builder' ), 'heart', __( 'Wishlist link with icon and count (YITH and TI Wishlist detected).', 'wbw-header-builder' ), array() ),
			'cart'         => array( __( 'Cart', 'wbw-header-builder' ), 'cart', __( 'Cart icon with live item count (WooCommerce).', 'wbw-header-builder' ), array() ),
			'button'       => array( __( 'Button', 'wbw-header-builder' ), 'quote', __( 'A call-to-action button, such as Get a Quote.', 'wbw-header-builder' ), array( 'btn_text', 'btn_url', 'btn_icon', 'btn_newtab', 'btn_style' ) ),
			'phone'        => array( __( 'Phone number', 'wbw-header-builder' ), 'phone', __( 'Click-to-call phone number with icon.', 'wbw-header-builder' ), array() ),
			'email'        => array( __( 'Email', 'wbw-header-builder' ), 'mail', __( 'Click-to-email address with icon.', 'wbw-header-builder' ), array() ),
			'whatsapp'     => array( __( 'WhatsApp', 'wbw-header-builder' ), 'whatsapp', __( 'Opens a WhatsApp chat.', 'wbw-header-builder' ), array() ),
			'address'      => array( __( 'Address', 'wbw-header-builder' ), 'map-pin', __( 'Your address, linked to Google Maps.', 'wbw-header-builder' ), array() ),
			'hours'        => array( __( 'Opening hours', 'wbw-header-builder' ), 'clock', __( 'For example Mon–Fri 9am–6pm.', 'wbw-header-builder' ), array() ),
			'social'       => array( __( 'Social icons', 'wbw-header-builder' ), 'facebook', __( 'Icons for every social link you fill in.', 'wbw-header-builder' ), array() ),
			'announcement' => array( __( 'Announcement (scrolling)', 'wbw-header-builder' ), 'megaphone', __( 'Messages that run from right to left.', 'wbw-header-builder' ), array() ),
			'text'         => array( __( 'Text with icon', 'wbw-header-builder' ), 'text', __( 'A short line such as “Free shipping over $50”.', 'wbw-header-builder' ), array( 'txt', 'icon', 'url' ) ),
			'language'     => array( __( 'Language switcher', 'wbw-header-builder' ), 'globe', __( 'Drop-down of your languages. Polylang, WPML and TranslatePress are detected; otherwise use the list on the Content tab.', 'wbw-header-builder' ), array() ),
			'countdown'    => array( __( 'Countdown timer', 'wbw-header-builder' ), 'clock', __( 'Counts down to the end of a sale, then hides itself.', 'wbw-header-builder' ), array( 'txt', 'cd_end', 'url' ) ),
			'html'         => array( __( 'Custom HTML', 'wbw-header-builder' ), 'code', __( 'Anything else: a language switcher shortcode, a badge, a small image.', 'wbw-header-builder' ), array( 'html' ) ),
		);
	}

	/** Icons offered for the Button and Text items. */
	public static function icon_choices() {
		return array( '', 'quote', 'arrow', 'phone', 'mail', 'truck', 'gift', 'star', 'globe', 'megaphone', 'clock', 'map-pin', 'user', 'heart', 'cart', 'bag', 'search' );
	}

	public static function socials() {
		return array(
			'facebook'  => 'Facebook',
			'instagram' => 'Instagram',
			'x'         => 'X (Twitter)',
			'youtube'   => 'YouTube',
			'linkedin'  => 'LinkedIn',
			'tiktok'    => 'TikTok',
			'pinterest' => 'Pinterest',
			'telegram'  => 'Telegram',
		);
	}

	private static function item( $id, $type, $row, $zone, $on, $mobile = 0, $text = 1, $extra = array() ) {
		return array_merge(
			array(
				'id'     => $id,
				'type'   => $type,
				'row'    => $row,
				'zone'   => $zone,
				'on'     => $on,
				'mobile' => $mobile,
				'text'   => $text,
			),
			$extra
		);
	}

	/** Local date and time a number of days from now, as the builder's date field wants it (Y-m-d\TH:i). */
	public static function in_days( $days ) {
		return wp_date( 'Y-m-d\TH:i', time() + (int) $days * DAY_IN_SECONDS );
	}

	public static function default_layout() {
		$quote = array(
			'btn_text'   => __( 'Get a Quote', 'wbw-header-builder' ),
			'btn_url'    => home_url( '/contact/' ),
			'btn_icon'   => 'quote',
			'btn_newtab' => 0,
			'btn_style'  => 'filled',
		);
		return array(
			// Top bar.
			self::item( 'top-phone', 'phone', 'top', 'left', 1, 0 ),
			self::item( 'top-email', 'email', 'top', 'left', 1, 0 ),
			self::item( 'top-address', 'address', 'top', 'left', 0, 0 ),
			self::item( 'top-hours', 'hours', 'top', 'left', 0, 0 ),
			self::item( 'top-announcement', 'announcement', 'top', 'center', 1, 1 ),
			self::item( 'top-text', 'text', 'top', 'center', 0, 0, 1, array( 'txt' => __( 'Free shipping on orders over $50', 'wbw-header-builder' ), 'icon' => 'truck', 'url' => '' ) ),
			self::item( 'top-countdown', 'countdown', 'top', 'center', 0, 1, 1, array( 'txt' => __( 'Sale ends in', 'wbw-header-builder' ), 'cd_end' => self::in_days( 7 ), 'url' => '' ) ),
			self::item( 'top-language', 'language', 'top', 'right', 0, 0 ),
			self::item( 'top-social', 'social', 'top', 'right', 1, 0, 0 ),
			self::item( 'top-whatsapp', 'whatsapp', 'top', 'right', 0, 0 ),
			self::item( 'top-account', 'account', 'top', 'right', 1, 0 ),
			self::item( 'top-wishlist', 'wishlist', 'top', 'right', 0, 0 ),
			self::item( 'top-cart', 'cart', 'top', 'right', 0, 0 ),
			self::item( 'top-menu', 'menu', 'top', 'right', 0, 0, 1, array( 'menu' => 0, 'mega' => 0 ) ),
			self::item( 'top-html', 'html', 'top', 'right', 0, 0, 1, array( 'html' => '' ) ),
			// Main header.
			self::item( 'main-logo', 'logo', 'main', 'left', 1, 1 ),
			self::item( 'main-site_icon', 'site_icon', 'main', 'left', 0, 0 ),
			self::item( 'main-menu', 'menu', 'main', 'center', 1, 1, 1, array( 'menu' => 0, 'mega' => 0 ) ),
			self::item( 'main-search', 'search', 'main', 'right', 1, 1, 0 ),
			self::item( 'main-account', 'account', 'main', 'right', 1, 0, 0 ),
			self::item( 'main-wishlist', 'wishlist', 'main', 'right', 1, 0, 0 ),
			self::item( 'main-cart', 'cart', 'main', 'right', 1, 1, 0 ),
			self::item( 'main-phone', 'phone', 'main', 'right', 0, 0 ),
			self::item( 'main-button', 'button', 'main', 'right', 1, 0, 1, $quote ),
			self::item( 'main-social', 'social', 'main', 'right', 0, 0, 0 ),
			self::item( 'main-html', 'html', 'main', 'right', 0, 0, 1, array( 'html' => '' ) ),
			// Below header.
			self::item( 'bottom-categories', 'categories', 'bottom', 'left', 1, 0 ),
			self::item( 'bottom-menu', 'menu', 'bottom', 'left', 0, 0, 1, array( 'menu' => 0, 'mega' => 0 ) ),
			self::item( 'bottom-searchbar', 'searchbar', 'bottom', 'center', 1, 1 ),
			self::item( 'bottom-text', 'text', 'bottom', 'right', 1, 0, 1, array( 'txt' => __( 'Free delivery over $50', 'wbw-header-builder' ), 'icon' => 'truck', 'url' => '' ) ),
			self::item( 'bottom-phone', 'phone', 'bottom', 'right', 0, 0 ),
			self::item( 'bottom-email', 'email', 'bottom', 'right', 0, 0 ),
			self::item( 'bottom-button', 'button', 'bottom', 'right', 0, 0, 1, array_merge( $quote, array( 'btn_text' => __( 'Track order', 'wbw-header-builder' ), 'btn_icon' => 'truck', 'btn_style' => 'outline' ) ) ),
			self::item( 'bottom-social', 'social', 'bottom', 'right', 0, 0, 0 ),
		);
	}

	/** Colour presets: top bg, top text, main bg, main text, accent, accent text, bottom bg, bottom text, button bg, button text. */
	public static function presets() {
		return array(
			'wbw'    => array( 'WBW', array( '#1d2147', '#ffffff', '#ffffff', '#1d2147', '#2f6bff', '#ffffff', '#f3f6ff', '#1d2147', '#ff9500', '#ffffff' ) ),
			'ocean'  => array( 'Ocean', array( '#0c4a6e', '#e0f2fe', '#ffffff', '#0f172a', '#0284c7', '#ffffff', '#e0f2fe', '#0c4a6e', '#0ea5e9', '#ffffff' ) ),
			'sunset' => array( 'Sunset', array( '#7c2d12', '#fff7ed', '#fffaf5', '#431407', '#ea580c', '#ffffff', '#ffedd5', '#7c2d12', '#facc15', '#422006' ) ),
			'forest' => array( 'Forest', array( '#14532d', '#dcfce7', '#ffffff', '#052e16', '#16a34a', '#ffffff', '#f0fdf4', '#14532d', '#15803d', '#ffffff' ) ),
			'candy'  => array( 'Candy', array( '#831843', '#fce7f3', '#ffffff', '#500724', '#db2777', '#ffffff', '#fdf2f8', '#831843', '#a855f7', '#ffffff' ) ),
			'mono'   => array( 'Mono', array( '#111111', '#f5f5f5', '#ffffff', '#111111', '#111111', '#ffffff', '#f5f5f5', '#111111', '#111111', '#ffffff' ) ),
			'dark'   => array( 'Dark', array( '#05060a', '#cbd5e1', '#0f172a', '#f8fafc', '#38bdf8', '#0f172a', '#111827', '#e5e7eb', '#38bdf8', '#0f172a' ) ),
		);
	}

	public static function preset_keys() {
		return array( 'top_bg', 'top_color', 'main_bg', 'main_color', 'accent', 'accent_text', 'bottom_bg', 'bottom_color', 'btn_bg', 'btn_text' );
	}

	public static function defaults() {
		$wc = class_exists( 'WooCommerce' );
		return array(
			'general' => array(
				'enabled'      => 0,
				'sticky'       => 'main',   // none | main | all | smart.
				'shadow'       => 1,
				'container'    => 1240,
				'full_width'   => 0,
				'breakpoint'   => 960,
				'hide_extra'   => '',
				'exclude_ids'  => '',
				'show_preview' => 1,
				'transparent'  => 0,
				'top_close'    => 0,
			),
			'content' => array(
				'phone'              => '+1 (555) 010-2030',
				'email'              => 'hello@example.com',
				'address'            => '221 Market Street, Springfield',
				'hours'              => __( 'Mon–Sat 9:00–18:00', 'wbw-header-builder' ),
				'whatsapp'           => '',
				'whatsapp_label'     => __( 'Chat with us', 'wbw-header-builder' ),
				'social'             => array(
					'facebook'  => 'https://facebook.com/',
					'instagram' => 'https://instagram.com/',
					'x'         => 'https://x.com/',
					'youtube'   => 'https://youtube.com/',
					'linkedin'  => '',
					'tiktok'    => '',
					'pinterest' => '',
					'telegram'  => '',
				),
				'social_newtab'      => 1,
				'announce'           => __( "🎉 Grand opening sale – 20% off everything with code WELCOME20\n🚚 Free shipping on orders over $50\n⭐ Rated 4.9/5 by 2,000+ happy customers", 'wbw-header-builder' ),
				'announce_url'       => '',
				'announce_speed'     => 30,
				'announce_dir'       => 'rtl',
				'announce_pause'     => 1,
				'account_label'      => __( 'My Account', 'wbw-header-builder' ),
				'login_label'        => __( 'Login / Register', 'wbw-header-builder' ),
				'account_url'        => '',
				'wishlist_label'     => __( 'Wishlist', 'wbw-header-builder' ),
				'wishlist_url'       => '',
				'cart_label'         => __( 'Cart', 'wbw-header-builder' ),
				'cart_url'           => '',
				'cart_total'         => 0,
				'logo_id'            => 0,
				'logo_width'         => 150,
				'logo_width_m'       => 120,
				'show_title'         => 'auto',
				'show_tagline'       => 0,
				'search_placeholder' => $wc ? __( 'Search for products…', 'wbw-header-builder' ) : __( 'Search…', 'wbw-header-builder' ),
				'search_button'      => __( 'Search', 'wbw-header-builder' ),
				'search_products'    => $wc ? 1 : 0,
				'cats_label'         => __( 'All Categories', 'wbw-header-builder' ),
				'cats_max'           => 12,
				'languages'          => '',
				'login_popup'        => 0,
			),
			'style'   => array(
				'preset'        => 'wbw',
				'top_bg'        => '#1d2147',
				'top_color'     => '#ffffff',
				'top_height'    => 40,
				'top_font'      => 13,
				'top_on'        => 1,
				'top_mobile'    => 1,
				'main_bg'       => '#ffffff',
				'main_color'    => '#1d2147',
				'main_height'   => 76,
				'main_font'     => 15,
				'main_on'       => 1,
				'bottom_bg'     => '#f3f6ff',
				'bottom_color'  => '#1d2147',
				'bottom_height' => 56,
				'bottom_font'   => 14,
				'bottom_on'     => 1,
				'bottom_mobile' => 1,
				'accent'        => '#2f6bff',
				'accent_text'   => '#ffffff',
				'btn_bg'        => '#ff9500',
				'btn_text'      => '#ffffff',
				'border'        => 1,
				'radius'        => 10,
				'trans_color'   => '#ffffff',
			),
			'layout'  => self::default_layout(),
		);
	}

	public static function get() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$d   = self::defaults();
		$raw = get_option( self::OPT, array() );
		$raw = is_array( $raw ) ? $raw : array();
		$out = array();
		foreach ( array( 'general', 'content', 'style' ) as $g ) {
			$out[ $g ] = wp_parse_args( isset( $raw[ $g ] ) && is_array( $raw[ $g ] ) ? $raw[ $g ] : array(), $d[ $g ] );
		}
		$out['content']['social'] = wp_parse_args( (array) $out['content']['social'], $d['content']['social'] );
		$out['layout']            = ! empty( $raw['layout'] ) && is_array( $raw['layout'] ) ? $raw['layout'] : $d['layout'];
		self::$cache              = $out;
		return $out;
	}

	public static function flush() {
		self::$cache = null;
	}

	public static function enabled() {
		$s = self::get();
		return ! empty( $s['general']['enabled'] );
	}

	/* ------------------------------------------------------------ sanitising */

	private static function bool( $a, $k ) {
		return ! empty( $a[ $k ] ) && 'no' !== $a[ $k ] ? 1 : 0;
	}

	private static function num( $a, $k, $def, $min, $max ) {
		$v = isset( $a[ $k ] ) && '' !== $a[ $k ] ? (int) $a[ $k ] : $def;
		return max( $min, min( $max, $v ) );
	}

	private static function color( $a, $k, $def ) {
		$c = isset( $a[ $k ] ) ? sanitize_hex_color( $a[ $k ] ) : '';
		return $c ? $c : $def;
	}

	/** Sanitise one header item coming from the builder. */
	public static function sanitize_item( $it ) {
		$types = self::types();
		if ( ! is_array( $it ) || empty( $it['type'] ) || ! isset( $types[ $it['type'] ] ) ) {
			return null;
		}
		$id = isset( $it['id'] ) ? preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $it['id'] ) ) : '';
		if ( '' === $id ) {
			return null;
		}
		$out = array(
			'id'     => substr( $id, 0, 40 ),
			'type'   => $it['type'],
			'row'    => isset( $it['row'] ) && isset( self::rows()[ $it['row'] ] ) ? $it['row'] : 'main',
			'zone'   => isset( $it['zone'] ) && isset( self::zones()[ $it['zone'] ] ) ? $it['zone'] : 'right',
			'on'     => self::bool( $it, 'on' ),
			'mobile' => self::bool( $it, 'mobile' ),
			'text'   => self::bool( $it, 'text' ),
		);
		foreach ( $types[ $it['type'] ][3] as $f ) {
			$v = isset( $it[ $f ] ) ? $it[ $f ] : '';
			switch ( $f ) {
				case 'menu':
					$out[ $f ] = absint( $v );
					break;
				case 'btn_url':
				case 'url':
					$out[ $f ] = esc_url_raw( trim( (string) $v ) );
					break;
				case 'btn_newtab':
				case 'mega':
					$out[ $f ] = self::bool( $it, $f );
					break;
				case 'cd_end':
					$v         = trim( (string) $v );
					$out[ $f ] = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $v ) ? $v : '';
					break;
				case 'btn_style':
					$out[ $f ] = 'outline' === $v ? 'outline' : 'filled';
					break;
				case 'btn_icon':
				case 'icon':
					$out[ $f ] = in_array( $v, self::icon_choices(), true ) ? $v : '';
					break;
				case 'html':
					$out[ $f ] = current_user_can( 'unfiltered_html' ) ? (string) $v : wp_kses_post( (string) $v );
					break;
				default:
					$out[ $f ] = sanitize_text_field( (string) $v );
			}
		}
		return $out;
	}

	public static function sanitize( $in ) {
		$d   = self::defaults();
		$in  = is_array( $in ) ? $in : array();
		$out = array();

		// General.
		$g              = isset( $in['general'] ) && is_array( $in['general'] ) ? $in['general'] : array();
		$out['general'] = array(
			'enabled'      => self::bool( $g, 'enabled' ),
			'sticky'       => isset( $g['sticky'] ) && in_array( $g['sticky'], array( 'none', 'main', 'all', 'smart' ), true ) ? $g['sticky'] : 'main',
			'shadow'       => self::bool( $g, 'shadow' ),
			'container'    => self::num( $g, 'container', 1240, 800, 2400 ),
			'full_width'   => self::bool( $g, 'full_width' ),
			'breakpoint'   => self::num( $g, 'breakpoint', 960, 600, 1400 ),
			'hide_extra'   => isset( $g['hide_extra'] ) ? sanitize_text_field( $g['hide_extra'] ) : '',
			'exclude_ids'  => isset( $g['exclude_ids'] ) ? implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $g['exclude_ids'] ) ) ) ) : '',
			'show_preview' => self::bool( $g, 'show_preview' ),
			'transparent'  => self::bool( $g, 'transparent' ),
			'top_close'    => self::bool( $g, 'top_close' ),
		);

		// Content.
		$c              = isset( $in['content'] ) && is_array( $in['content'] ) ? $in['content'] : array();
		$cd             = $d['content'];
		$out['content'] = array();
		foreach ( array( 'phone', 'email', 'address', 'hours', 'whatsapp', 'whatsapp_label', 'account_label', 'login_label', 'wishlist_label', 'cart_label', 'search_placeholder', 'search_button', 'cats_label', 'show_title' ) as $k ) {
			$out['content'][ $k ] = isset( $c[ $k ] ) ? sanitize_text_field( $c[ $k ] ) : $cd[ $k ];
		}
		$out['content']['email'] = sanitize_email( $out['content']['email'] );
		foreach ( array( 'announce_url', 'account_url', 'wishlist_url', 'cart_url' ) as $k ) {
			$out['content'][ $k ] = isset( $c[ $k ] ) ? esc_url_raw( trim( $c[ $k ] ) ) : '';
		}
		$out['content']['announce']        = isset( $c['announce'] ) ? sanitize_textarea_field( $c['announce'] ) : '';
		$out['content']['languages']       = isset( $c['languages'] ) ? sanitize_textarea_field( $c['languages'] ) : '';
		$out['content']['login_popup']     = self::bool( $c, 'login_popup' );
		$out['content']['announce_speed']  = self::num( $c, 'announce_speed', 30, 5, 120 );
		$out['content']['announce_dir']    = isset( $c['announce_dir'] ) && in_array( $c['announce_dir'], array( 'rtl', 'ltr', 'static' ), true ) ? $c['announce_dir'] : 'rtl';
		$out['content']['announce_pause']  = self::bool( $c, 'announce_pause' );
		$out['content']['social_newtab']   = self::bool( $c, 'social_newtab' );
		$out['content']['cart_total']      = self::bool( $c, 'cart_total' );
		$out['content']['show_tagline']    = self::bool( $c, 'show_tagline' );
		$out['content']['search_products'] = self::bool( $c, 'search_products' );
		$out['content']['logo_id']         = isset( $c['logo_id'] ) ? absint( $c['logo_id'] ) : 0;
		$out['content']['logo_width']      = self::num( $c, 'logo_width', 150, 30, 600 );
		$out['content']['logo_width_m']    = self::num( $c, 'logo_width_m', 120, 30, 400 );
		$out['content']['cats_max']        = self::num( $c, 'cats_max', 12, 1, 60 );
		if ( ! in_array( $out['content']['show_title'], array( 'auto', 'yes', 'no' ), true ) ) {
			$out['content']['show_title'] = 'auto';
		}
		$out['content']['social'] = array();
		foreach ( array_keys( self::socials() ) as $net ) {
			$out['content']['social'][ $net ] = isset( $c['social'][ $net ] ) ? esc_url_raw( trim( $c['social'][ $net ] ) ) : '';
		}

		// Style.
		$s            = isset( $in['style'] ) && is_array( $in['style'] ) ? $in['style'] : array();
		$sd           = $d['style'];
		$out['style'] = array(
			'preset' => isset( $s['preset'] ) ? sanitize_key( $s['preset'] ) : 'custom',
			'border' => self::bool( $s, 'border' ),
			'radius' => self::num( $s, 'radius', 10, 0, 40 ),
		);
		foreach ( array( 'top_bg', 'top_color', 'main_bg', 'main_color', 'bottom_bg', 'bottom_color', 'accent', 'accent_text', 'btn_bg', 'btn_text', 'trans_color' ) as $k ) {
			$out['style'][ $k ] = self::color( $s, $k, $sd[ $k ] );
		}
		$limits = array(
			'top'    => array( 28, 80 ),
			'main'   => array( 50, 160 ),
			'bottom' => array( 36, 110 ),
		);
		foreach ( $limits as $r => $lim ) {
			$out['style'][ $r . '_height' ] = self::num( $s, $r . '_height', $sd[ $r . '_height' ], $lim[0], $lim[1] );
			$out['style'][ $r . '_font' ]   = self::num( $s, $r . '_font', $sd[ $r . '_font' ], 10, 22 );
			$out['style'][ $r . '_on' ]     = 'main' === $r ? 1 : self::bool( $s, $r . '_on' );
			if ( 'main' !== $r ) {
				$out['style'][ $r . '_mobile' ] = self::bool( $s, $r . '_mobile' );
			}
		}

		// Layout (JSON from the drag-and-drop builder).
		$layout = array();
		$raw    = isset( $in['layout'] ) ? $in['layout'] : '';
		if ( is_string( $raw ) ) {
			$raw = json_decode( $raw, true );
		}
		if ( is_array( $raw ) ) {
			$seen = array();
			foreach ( $raw as $it ) {
				$clean = self::sanitize_item( $it );
				if ( $clean && ! isset( $seen[ $clean['id'] ] ) ) {
					$seen[ $clean['id'] ] = 1;
					$layout[]             = $clean;
				}
			}
		}
		$out['layout'] = $layout ? $layout : $d['layout'];

		self::flush();
		return $out;
	}
}
