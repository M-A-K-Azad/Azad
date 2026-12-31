<?php
/**
 * Settings: defaults, item catalogue, presets and sanitising.
 *
 * Everything lives in one option, `wbwfb_settings`:
 * - `layout`  list of footer items (type, row, column, on/off, show on phones, own options)
 * - `content` brand, contact details, social links, newsletter and payment methods
 * - `style`   row colours, columns, spacing, brand colours
 * - `general` master on/off switch, width, phone layout, back-to-top, extra selectors to hide
 *
 * @package WBWFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWFB_Settings {

	const OPT = 'wbwfb_settings';

	/** @var array|null */
	private static $cache = null;

	public static function rows() {
		return array(
			'top'    => __( 'Above footer', 'wbw-footer-builder' ),
			'main'   => __( 'Primary footer', 'wbw-footer-builder' ),
			'bottom' => __( 'Below footer', 'wbw-footer-builder' ),
		);
	}

	/** Most columns each row can have. */
	public static function max_cols() {
		return array(
			'top'    => 4,
			'main'   => 6,
			'bottom' => 3,
		);
	}

	/**
	 * Item types: label, icon, description, own options.
	 * Shared details (phone, social links, logo …) are on the Content tab.
	 */
	public static function types() {
		return array(
			'brand'      => array( __( 'Brand introduction', 'wbw-footer-builder' ), 'image', __( 'Your logo (or site title) and a short text about your business.', 'wbw-footer-builder' ), array() ),
			'social'     => array( __( 'Social icons', 'wbw-footer-builder' ), 'facebook', __( 'Icons for every social link you fill in on the Content tab.', 'wbw-footer-builder' ), array( 'title', 'shape' ) ),
			'highlights' => array( __( 'Highlights', 'wbw-footer-builder' ), 'award', __( 'Short selling points with icons, such as Free shipping or 24/7 support.', 'wbw-footer-builder' ), array( 'title', 'lines' ) ),
			'newsletter' => array( __( 'Newsletter', 'wbw-footer-builder' ), 'send', __( 'Email sign-up form. Saves subscribers here or sends them to Mailchimp and others.', 'wbw-footer-builder' ), array( 'title', 'txt' ) ),
			'promo'      => array( __( 'Promotion', 'wbw-footer-builder' ), 'megaphone', __( 'A highlighted box with a heading, text and a button: an offer, an app or a free consultation.', 'wbw-footer-builder' ), array( 'title', 'txt', 'btn_text', 'btn_url', 'icon' ) ),
			'menu'       => array( __( 'Main navigation (menu)', 'wbw-footer-builder' ), 'menu', __( 'One of your WordPress menus, as a list of links.', 'wbw-footer-builder' ), array( 'title', 'menu' ) ),
			'links'      => array( __( 'Link list', 'wbw-footer-builder' ), 'link', __( 'A heading with your own links: services, resources, useful links …', 'wbw-footer-builder' ), array( 'title', 'lines' ) ),
			'contact'    => array( __( 'Contact information', 'wbw-footer-builder' ), 'phone', __( 'Phone, email, WhatsApp, address and opening hours from the Content tab.', 'wbw-footer-builder' ), array( 'title' ) ),
			'text'       => array( __( 'Text', 'wbw-footer-builder' ), 'text', __( 'A heading and a paragraph.', 'wbw-footer-builder' ), array( 'title', 'txt' ) ),
			'html'       => array( __( 'Custom HTML', 'wbw-footer-builder' ), 'code', __( 'Anything else: a map, a badge, a shortcode.', 'wbw-footer-builder' ), array( 'title', 'html' ) ),
			'copyright'  => array( __( 'Copyright', 'wbw-footer-builder' ), 'copyright', __( 'Copyright line. {year} and {site} are filled in for you.', 'wbw-footer-builder' ), array( 'txt' ) ),
			'legal'      => array( __( 'Legal links', 'wbw-footer-builder' ), 'shield', __( 'Privacy policy, terms, cookies … in one line.', 'wbw-footer-builder' ), array( 'lines' ) ),
			'payments'   => array( __( 'Payment methods', 'wbw-footer-builder' ), 'card', __( 'Badges for the payment methods you accept (chosen on the Content tab).', 'wbw-footer-builder' ), array( 'title' ) ),
		);
	}

	/** Icons offered for highlights and the promotion box. */
	public static function icon_choices() {
		return array( 'truck', 'shield', 'headset', 'refresh', 'award', 'lock', 'gift', 'star', 'rocket', 'zap', 'leaf', 'tag', 'card', 'clock', 'phone', 'mail', 'heart', 'cart', 'bag', 'book', 'briefcase', 'tool', 'globe', 'megaphone', 'check' );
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
			'whatsapp'  => 'WhatsApp',
			'telegram'  => 'Telegram',
		);
	}

	private static function item( $id, $type, $row, $col, $on, $extra = array() ) {
		return array_merge(
			array(
				'id'     => $id,
				'type'   => $type,
				'row'    => $row,
				'col'    => $col,
				'on'     => $on,
				'mobile' => 1,
			),
			$extra
		);
	}

	public static function default_layout() {
		$home = home_url( '/' );
		return array(
			// Above footer.
			self::item( 'top-brand', 'brand', 'top', 1, 1 ),
			self::item( 'top-social', 'social', 'top', 1, 1, array( 'title' => '', 'shape' => 'round' ) ),
			self::item(
				'top-highlights',
				'highlights',
				'top',
				2,
				1,
				array(
					'title' => __( 'Why choose us', 'wbw-footer-builder' ),
					'lines' => __( "truck | Free shipping | On orders over $50\nshield | Secure payment | 100% protected checkout\nheadset | 24/7 support | Real people, fast answers\nrefresh | Easy returns | 30-day money-back guarantee", 'wbw-footer-builder' ),
				)
			),
			self::item(
				'top-newsletter',
				'newsletter',
				'top',
				3,
				1,
				array(
					'title' => __( 'Join our newsletter', 'wbw-footer-builder' ),
					'txt'   => __( 'Tips, new arrivals and exclusive offers. No spam – unsubscribe any time.', 'wbw-footer-builder' ),
				)
			),
			self::item(
				'top-promo',
				'promo',
				'top',
				3,
				0,
				array(
					'title'    => __( 'Get 10% off your first order', 'wbw-footer-builder' ),
					'txt'      => __( 'Use code WELCOME10 at checkout.', 'wbw-footer-builder' ),
					'btn_text' => __( 'Shop now', 'wbw-footer-builder' ),
					'btn_url'  => $home,
					'icon'     => 'gift',
				)
			),
			// Primary footer.
			self::item( 'main-menu', 'menu', 'main', 1, 1, array( 'title' => __( 'Main navigation', 'wbw-footer-builder' ), 'menu' => 0 ) ),
			self::item(
				'main-services',
				'links',
				'main',
				2,
				1,
				array(
					'title' => __( 'Our services', 'wbw-footer-builder' ),
					'lines' => __( "Web design | /services/\nWordPress development | /services/\nE-commerce stores | /services/\nSEO & marketing | /services/\nWebsite care | /services/", 'wbw-footer-builder' ),
				)
			),
			self::item(
				'main-resources',
				'links',
				'main',
				3,
				1,
				array(
					'title' => __( 'Resources', 'wbw-footer-builder' ),
					'lines' => __( "Blog | /blog/\nTutorials | /blog/\nFree plugins | /free-plugins/\nFAQ | /faq/\nHelp center | /contact/", 'wbw-footer-builder' ),
				)
			),
			self::item( 'main-contact', 'contact', 'main', 4, 1, array( 'title' => __( 'Contact us', 'wbw-footer-builder' ) ) ),
			self::item(
				'main-useful',
				'links',
				'main',
				5,
				1,
				array(
					'title' => __( 'Useful links', 'wbw-footer-builder' ),
					'lines' => __( "About us | /about/\nShop | /shop/\nMy account | /my-account/\nTrack order | /my-account/\nCareers | /careers/", 'wbw-footer-builder' ),
				)
			),
			self::item( 'main-text', 'text', 'main', 5, 0, array( 'title' => __( 'About', 'wbw-footer-builder' ), 'txt' => '' ) ),
			// Below footer.
			self::item( 'bottom-copyright', 'copyright', 'bottom', 1, 1, array( 'txt' => __( '© {year} {site}. All rights reserved.', 'wbw-footer-builder' ) ) ),
			self::item( 'bottom-legal', 'legal', 'bottom', 2, 1, array( 'lines' => __( "Privacy policy | /privacy-policy/\nTerms of service | /terms/\nCookie policy | /cookies/\nRefund policy | /refund-policy/", 'wbw-footer-builder' ) ) ),
			self::item( 'bottom-payments', 'payments', 'bottom', 3, 1, array( 'title' => '' ) ),
			self::item( 'bottom-social', 'social', 'bottom', 3, 1, array( 'title' => '', 'shape' => 'plain' ) ),
		);
	}

	/**
	 * Colour presets, in the order of preset_keys():
	 * above bg, above text, above headings, primary bg, primary text, primary headings,
	 * below bg, below text, accent, button bg, button text.
	 */
	public static function presets() {
		return array(
			'wbw'    => array( 'WBW', array( '#f3f6ff', '#3c4466', '#1d2147', '#1d2147', '#c9cde6', '#ffffff', '#141834', '#a9aed0', '#2f6bff', '#ff9500', '#ffffff' ) ),
			'ocean'  => array( 'Ocean', array( '#e0f2fe', '#164e63', '#0c4a6e', '#0c4a6e', '#bae6fd', '#ffffff', '#082f49', '#7dd3fc', '#38bdf8', '#0ea5e9', '#ffffff' ) ),
			'sunset' => array( 'Sunset', array( '#fff7ed', '#7c2d12', '#431407', '#431407', '#fed7aa', '#ffffff', '#2a0e05', '#fdba74', '#fb923c', '#ea580c', '#ffffff' ) ),
			'forest' => array( 'Forest', array( '#f0fdf4', '#166534', '#052e16', '#052e16', '#bbf7d0', '#ffffff', '#021a0c', '#86efac', '#4ade80', '#16a34a', '#ffffff' ) ),
			'candy'  => array( 'Candy', array( '#fdf2f8', '#9d174d', '#500724', '#500724', '#fbcfe8', '#ffffff', '#2e0414', '#f9a8d4', '#f472b6', '#a855f7', '#ffffff' ) ),
			'light'  => array( 'Light', array( '#ffffff', '#4b5563', '#111827', '#f8fafc', '#4b5563', '#111827', '#f1f5f9', '#64748b', '#2563eb', '#2563eb', '#ffffff' ) ),
			'mono'   => array( 'Mono', array( '#f5f5f5', '#404040', '#111111', '#111111', '#d4d4d4', '#ffffff', '#000000', '#a3a3a3', '#ffffff', '#ffffff', '#111111' ) ),
			'dark'   => array( 'Dark', array( '#111827', '#cbd5e1', '#f8fafc', '#0b1120', '#94a3b8', '#f8fafc', '#05070d', '#64748b', '#38bdf8', '#38bdf8', '#0f172a' ) ),
		);
	}

	public static function preset_keys() {
		return array( 'top_bg', 'top_color', 'top_head', 'main_bg', 'main_color', 'main_head', 'bottom_bg', 'bottom_color', 'accent', 'btn_bg', 'btn_text' );
	}

	public static function defaults() {
		return array(
			'general' => array(
				'enabled'      => 0,
				'container'    => 1240,
				'full_width'   => 0,
				'breakpoint'   => 768,
				'accordion'    => 1,
				'backtop'      => 1,
				'hide_extra'   => '',
				'exclude_ids'  => '',
				'show_preview' => 1,
			),
			'content' => array(
				'logo_id'        => 0,
				'logo_width'     => 150,
				'show_title'     => 'auto',
				'about'          => __( 'We build fast, beautiful websites that help small businesses grow online. Friendly support, honest prices.', 'wbw-footer-builder' ),
				'phone'          => '+1 (555) 010-2030',
				'email'          => 'hello@example.com',
				'whatsapp'       => '',
				'address'        => '221 Market Street, Springfield',
				'hours'          => __( 'Mon–Sat 9:00–18:00', 'wbw-footer-builder' ),
				'social'         => array(
					'facebook'  => 'https://facebook.com/',
					'instagram' => 'https://instagram.com/',
					'x'         => 'https://x.com/',
					'youtube'   => 'https://youtube.com/',
					'linkedin'  => 'https://linkedin.com/',
					'tiktok'    => '',
					'pinterest' => '',
					'whatsapp'  => '',
					'telegram'  => '',
				),
				'social_newtab'  => 1,
				'nl_mode'        => 'save',
				'nl_action'      => '',
				'nl_field'       => 'EMAIL',
				'nl_placeholder' => __( 'Your email address', 'wbw-footer-builder' ),
				'nl_button'      => __( 'Subscribe', 'wbw-footer-builder' ),
				'nl_success'     => __( 'Thank you! You are subscribed.', 'wbw-footer-builder' ),
				'nl_notify'      => 0,
				'payments'       => array( 'visa', 'mastercard', 'amex', 'paypal', 'applepay', 'googlepay' ),
			),
			'style'   => array(
				'preset'       => 'wbw',
				'top_on'       => 1,
				'top_bg'       => '#f3f6ff',
				'top_color'    => '#3c4466',
				'top_head'     => '#1d2147',
				'top_cols'     => 3,
				'top_pad'      => 48,
				'main_on'      => 1,
				'main_bg'      => '#1d2147',
				'main_color'   => '#c9cde6',
				'main_head'    => '#ffffff',
				'main_cols'    => 5,
				'main_pad'     => 56,
				'main_wide'    => 0,
				'bottom_on'    => 1,
				'bottom_bg'    => '#141834',
				'bottom_color' => '#a9aed0',
				'bottom_cols'  => 3,
				'bottom_pad'   => 18,
				'accent'       => '#2f6bff',
				'btn_bg'       => '#ff9500',
				'btn_text'     => '#ffffff',
				'font'         => 15,
				'head_font'    => 17,
				'radius'       => 10,
				'gap'          => 32,
				'divider'      => 1,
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
		$out['content']['social']   = wp_parse_args( (array) $out['content']['social'], $d['content']['social'] );
		$out['content']['payments'] = (array) $out['content']['payments'];
		$out['layout']              = ! empty( $raw['layout'] ) && is_array( $raw['layout'] ) ? $raw['layout'] : $d['layout'];
		self::$cache                = $out;
		return $out;
	}

	public static function flush() {
		self::$cache = null;
	}

	public static function enabled() {
		$s = self::get();
		return ! empty( $s['general']['enabled'] );
	}

	/* ------------------------------------------------------------ helpers */

	/**
	 * "Label | URL" (or "icon | Title | Text") lines to arrays.
	 *
	 * @return array[]
	 */
	public static function parse_lines( $text, $parts = 2 ) {
		$out = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$bits = array_map( 'trim', explode( '|', $line, $parts ) );
			$out[] = array_pad( $bits, $parts, '' );
		}
		return $out;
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

	/** Sanitise one footer item coming from the builder. */
	public static function sanitize_item( $it ) {
		$types = self::types();
		if ( ! is_array( $it ) || empty( $it['type'] ) || ! isset( $types[ $it['type'] ] ) ) {
			return null;
		}
		$id = isset( $it['id'] ) ? preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $it['id'] ) ) : '';
		if ( '' === $id ) {
			return null;
		}
		$row = isset( $it['row'] ) && isset( self::rows()[ $it['row'] ] ) ? $it['row'] : 'main';
		$max = self::max_cols();
		$out = array(
			'id'     => substr( $id, 0, 40 ),
			'type'   => $it['type'],
			'row'    => $row,
			'col'    => max( 1, min( $max[ $row ], isset( $it['col'] ) ? (int) $it['col'] : 1 ) ),
			'on'     => self::bool( $it, 'on' ),
			'mobile' => self::bool( $it, 'mobile' ),
		);
		foreach ( $types[ $it['type'] ][3] as $f ) {
			$v = isset( $it[ $f ] ) ? $it[ $f ] : '';
			switch ( $f ) {
				case 'menu':
					$out[ $f ] = absint( $v );
					break;
				case 'btn_url':
					$out[ $f ] = esc_url_raw( trim( (string) $v ) );
					break;
				case 'icon':
					$out[ $f ] = in_array( $v, self::icon_choices(), true ) ? $v : 'gift';
					break;
				case 'shape':
					$out[ $f ] = in_array( $v, array( 'round', 'square', 'plain' ), true ) ? $v : 'round';
					break;
				case 'lines':
				case 'txt':
					$out[ $f ] = sanitize_textarea_field( (string) $v );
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
			'container'    => self::num( $g, 'container', 1240, 800, 2400 ),
			'full_width'   => self::bool( $g, 'full_width' ),
			'breakpoint'   => self::num( $g, 'breakpoint', 768, 480, 1200 ),
			'accordion'    => self::bool( $g, 'accordion' ),
			'backtop'      => self::bool( $g, 'backtop' ),
			'hide_extra'   => isset( $g['hide_extra'] ) ? sanitize_text_field( $g['hide_extra'] ) : '',
			'exclude_ids'  => isset( $g['exclude_ids'] ) ? implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $g['exclude_ids'] ) ) ) ) : '',
			'show_preview' => self::bool( $g, 'show_preview' ),
		);

		// Content.
		$c              = isset( $in['content'] ) && is_array( $in['content'] ) ? $in['content'] : array();
		$cd             = $d['content'];
		$out['content'] = array();
		foreach ( array( 'phone', 'email', 'whatsapp', 'address', 'hours', 'nl_field', 'nl_placeholder', 'nl_button', 'nl_success', 'show_title', 'nl_mode' ) as $k ) {
			$out['content'][ $k ] = isset( $c[ $k ] ) ? sanitize_text_field( $c[ $k ] ) : $cd[ $k ];
		}
		$out['content']['email']         = sanitize_email( $out['content']['email'] );
		$out['content']['nl_field']      = preg_replace( '/[^A-Za-z0-9_\-\[\]]/', '', $out['content']['nl_field'] );
		$out['content']['nl_field']      = '' !== $out['content']['nl_field'] ? $out['content']['nl_field'] : 'EMAIL';
		$out['content']['nl_mode']       = in_array( $out['content']['nl_mode'], array( 'save', 'action' ), true ) ? $out['content']['nl_mode'] : 'save';
		$out['content']['nl_action']     = isset( $c['nl_action'] ) ? esc_url_raw( trim( $c['nl_action'] ) ) : '';
		$out['content']['nl_notify']     = self::bool( $c, 'nl_notify' );
		$out['content']['about']         = isset( $c['about'] ) ? sanitize_textarea_field( $c['about'] ) : '';
		$out['content']['logo_id']       = isset( $c['logo_id'] ) ? absint( $c['logo_id'] ) : 0;
		$out['content']['logo_width']    = self::num( $c, 'logo_width', 150, 30, 500 );
		$out['content']['social_newtab'] = self::bool( $c, 'social_newtab' );
		if ( ! in_array( $out['content']['show_title'], array( 'auto', 'yes', 'no' ), true ) ) {
			$out['content']['show_title'] = 'auto';
		}
		$out['content']['social'] = array();
		foreach ( array_keys( self::socials() ) as $net ) {
			$out['content']['social'][ $net ] = isset( $c['social'][ $net ] ) ? esc_url_raw( trim( $c['social'][ $net ] ) ) : '';
		}
		$pays                       = isset( $c['payments'] ) && is_array( $c['payments'] ) ? $c['payments'] : array();
		$out['content']['payments'] = array_values( array_intersect( array_keys( WBWFB_Icons::payments() ), $pays ) );

		// Style.
		$s            = isset( $in['style'] ) && is_array( $in['style'] ) ? $in['style'] : array();
		$sd           = $d['style'];
		$max          = self::max_cols();
		$out['style'] = array(
			'preset'    => isset( $s['preset'] ) ? sanitize_key( $s['preset'] ) : 'custom',
			'font'      => self::num( $s, 'font', 15, 11, 22 ),
			'head_font' => self::num( $s, 'head_font', 17, 12, 30 ),
			'radius'    => self::num( $s, 'radius', 10, 0, 40 ),
			'gap'       => self::num( $s, 'gap', 32, 8, 80 ),
			'divider'   => self::bool( $s, 'divider' ),
			'main_wide' => self::bool( $s, 'main_wide' ),
		);
		foreach ( array( 'top_bg', 'top_color', 'top_head', 'main_bg', 'main_color', 'main_head', 'bottom_bg', 'bottom_color', 'accent', 'btn_bg', 'btn_text' ) as $k ) {
			$out['style'][ $k ] = self::color( $s, $k, $sd[ $k ] );
		}
		$pads = array(
			'top'    => array( 16, 120 ),
			'main'   => array( 16, 140 ),
			'bottom' => array( 8, 60 ),
		);
		foreach ( $pads as $r => $lim ) {
			$out['style'][ $r . '_on' ]   = self::bool( $s, $r . '_on' );
			$out['style'][ $r . '_cols' ] = self::num( $s, $r . '_cols', $sd[ $r . '_cols' ], 1, $max[ $r ] );
			$out['style'][ $r . '_pad' ]  = self::num( $s, $r . '_pad', $sd[ $r . '_pad' ], $lim[0], $lim[1] );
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
