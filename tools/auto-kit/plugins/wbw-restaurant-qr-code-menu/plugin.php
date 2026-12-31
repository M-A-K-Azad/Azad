<?php
/**
 * QR codes for tables: short links, a welcome line, printed cards, Wi-Fi codes and scan counts.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const CODE = 'wbwqq_code';

	/** Letters of short links: no 0/o, 1/l/i, so a code typed by hand is still right. */
	const LETTERS = 'abcdefghjkmnpqrstuvwxyz23456789';

	/** Days of scan counts that are kept. */
	const KEEP = 120;

	private static $hooks = array();

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'go' ), 0 );
		add_filter( 'the_content', array( __CLASS__, 'welcome_on_page' ), 5 );
		if ( is_admin() ) {
			add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ), 20 );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
			add_action( 'admin_post_wbwqq_svg', array( __CLASS__, 'download' ) );
		}
	}

	public static function menu() {
		return __( 'QR Code Menu', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-screenoptions';
	}

	public static function about() {
		return __( 'QR codes for your tables that open your menu, printed cards, short links and scan counts.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#0f766e', __( 'Teal', 'wbw-qq-slug' ) );
	}

	public static function presets() {
		return array(
			__( 'Charcoal', 'wbw-qq-slug' ) => array( '#1f2937', '#ffffff', '#111827' ),
			__( 'Tomato', 'wbw-qq-slug' )   => array( '#c2410c', '#fffaf5', '#2b1a10' ),
			__( 'Olive', 'wbw-qq-slug' )    => array( '#4d5d1e', '#fffdf5', '#1f2410' ),
			__( 'Night', 'wbw-qq-slug' )    => array( '#5eead4', '#0f172a', '#f1f5f9' ),
		);
	}

	/* ------------------------------------------------------------ entries */

	private static function kinds() {
		return array(
			'table' => __( 'Table', 'wbw-qq-slug' ),
			'place' => __( 'Other place: bar, window, flyer', 'wbw-qq-slug' ),
			'wifi'  => __( 'Wi-Fi login', 'wbw-qq-slug' ),
		);
	}

	private static function targets() {
		return array(
			'menu'  => __( 'Your menu', 'wbw-qq-slug' ),
			'order' => __( 'Your order page', 'wbw-qq-slug' ),
			'url'   => __( 'Another address', 'wbw-qq-slug' ),
		);
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$types = array(
			self::CODE => array(
				'one'     => __( 'QR code', 'wbw-qq-slug' ),
				'many'    => __( 'QR codes', 'wbw-qq-slug' ),
				'title'   => array( 'name' ),
				'csv'     => 'both',
				'intro'   => __( 'Give each table its own code, for example Table 1, Table 2 and Terrace 1. Then print them all under QR Code Menu → Print codes.', 'wbw-qq-slug' ),
				'box'     => __( 'QR code', 'wbw-qq-slug' ),
				'columns' => array(
					'qr'    => __( 'Code', 'wbw-qq-slug' ),
					'link'  => __( 'Leads to', 'wbw-qq-slug' ),
					'scans' => __( 'Scans', 'wbw-qq-slug' ),
				),
				'groups'  => array(
					'code' => __( 'Code', 'wbw-qq-slug' ),
					'goes' => __( 'Where it leads (tables and other places)', 'wbw-qq-slug' ),
					'wifi' => __( 'Wi-Fi (only for Wi-Fi login codes)', 'wbw-qq-slug' ),
				),
				'fields'  => array(
					'name'     => array( 'group' => 'code', 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 60, 'help' => __( 'For example: Table 5. Printed under the code and shown to the guest.', 'wbw-qq-slug' ) ),
					'kind'     => array( 'group' => 'code', 'type' => 'choice', 'label' => __( 'Kind', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'table', 'column' => true, 'filter' => true, 'options' => self::kinds() ),
					'area'     => array( 'group' => 'code', 'type' => 'text', 'label' => __( 'Area', 'wbw-qq-slug' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true, 'help' => __( 'For example: Terrace. Codes are printed by area.', 'wbw-qq-slug' ) ),
					'status'   => array( 'group' => 'code', 'type' => 'choice', 'label' => __( 'In use', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'on', 'filter' => true, 'options' => array( 'on' => __( 'Yes', 'wbw-qq-slug' ), 'off' => __( 'No, open the home page', 'wbw-qq-slug' ) ) ),
					'heading'  => array( 'group' => 'code', 'type' => 'text', 'label' => __( 'Own heading on the card', 'wbw-qq-slug' ), 'max' => 60, 'help' => __( 'Leave empty for the heading in the settings.', 'wbw-qq-slug' ) ),
					'target'   => array( 'group' => 'goes', 'type' => 'choice', 'label' => __( 'Opens', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'menu', 'options' => self::targets() ),
					'url'      => array( 'group' => 'goes', 'type' => 'url', 'label' => __( 'Other address', 'wbw-qq-slug' ), 'max' => 300, 'help' => __( 'Only for “Another address”, for example your Google reviews.', 'wbw-qq-slug' ) ),
					'ssid'     => array( 'group' => 'wifi', 'type' => 'text', 'label' => __( 'Network name', 'wbw-qq-slug' ), 'max' => 32 ),
					'password' => array( 'group' => 'wifi', 'type' => 'text', 'label' => __( 'Password', 'wbw-qq-slug' ), 'max' => 63, 'help' => __( 'Anyone who sees the printed code can join. Use a guest network.', 'wbw-qq-slug' ) ),
					'security' => array( 'group' => 'wifi', 'type' => 'choice', 'label' => __( 'Security', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'WPA', 'options' => array( 'WPA' => 'WPA / WPA2 / WPA3', 'WEP' => 'WEP', 'nopass' => __( 'No password', 'wbw-qq-slug' ) ) ),
					'hidden'   => array( 'group' => 'wifi', 'type' => 'check', 'label' => __( 'Hidden network', 'wbw-qq-slug' ), 'text' => __( 'The network name is not broadcast', 'wbw-qq-slug' ) ),
				),
			),
		);
		return $types;
	}

	/** Warnings after saving. */
	public static function saved( $id, $type, $values, $old ) {
		if ( self::CODE !== $type ) {
			return '';
		}
		$say  = array();
		$kind = $values['kind'];
		if ( 'wifi' === $kind && '' === trim( (string) $values['ssid'] ) ) {
			$say[] = __( 'A Wi-Fi code needs the network name.', 'wbw-qq-slug' );
		} elseif ( 'wifi' !== $kind && 'url' === $values['target'] && '' === trim( (string) $values['url'] ) ) {
			$say[] = __( 'Type the other address, or choose another place for the code to open.', 'wbw-qq-slug' );
		} elseif ( 'wifi' !== $kind && ! self::target_url( $id, false ) ) {
			$say[] = 'order' === $values['target'] ? __( 'Choose your order page under QR Code Menu → Settings. Until then the code opens your home page.', 'wbw-qq-slug' ) : __( 'No page with your menu was found. Choose it under QR Code Menu → Settings. Until then the code opens your home page.', 'wbw-qq-slug' );
		}
		if ( ! WBWQQ_QR::matrix( self::payload( $id ), WBWQQ_Kit::opt( 'level' ) ) ) {
			$say[] = __( 'The address is too long for a QR code. Turn on short links in the settings, or use a shorter address.', 'wbw-qq-slug' );
		}
		return implode( ' ', $say );
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		$hex = array( 'pattern' => '/^#[0-9a-fA-F]{6}$/D', 'wrong' => __( 'Enter a colour like #111111.', 'wbw-qq-slug' ), 'class' => 'small-text' );
		return array(
			'codes' => array(
				'label'  => __( 'Codes', 'wbw-qq-slug' ),
				'fields' => array(
					'menu_page'    => array( 'type' => 'page', 'label' => __( 'Page with your menu', 'wbw-qq-slug' ), 'help' => __( 'Codes open this page. If you choose nothing, the plugin looks for a page with WBW Restaurant Menu.', 'wbw-qq-slug' ) ),
					'order_page'   => array( 'type' => 'page', 'label' => __( 'Page where guests order', 'wbw-qq-slug' ), 'help' => __( 'Optional, for codes that open “Your order page”, for example with WBW Restaurant Food Ordering.', 'wbw-qq-slug' ) ),
					'short'        => array( 'type' => 'check', 'label' => __( 'Short links', 'wbw-qq-slug' ), 'text' => __( 'Codes open a short address on your website first', 'wbw-qq-slug' ), 'default' => 1, 'help' => __( 'Then you can change where a code leads without printing it again, and scans are counted. Without short links, printed codes keep working even when the plugin is switched off.', 'wbw-qq-slug' ) ),
					'add_table'    => array( 'type' => 'check', 'label' => __( 'Table in the address', 'wbw-qq-slug' ), 'text' => __( 'Add the table name to the address, for example ?table=Table 5', 'wbw-qq-slug' ), 'default' => 1 ),
					'welcome'      => array( 'type' => 'check', 'label' => __( 'Welcome line', 'wbw-qq-slug' ), 'text' => __( 'Show a welcome line with the table name at the top of that page', 'wbw-qq-slug' ), 'default' => 1 ),
					'welcome_text' => array( 'type' => 'text', 'label' => __( 'Text of the welcome line', 'wbw-qq-slug' ), 'default' => __( 'Welcome at {table}. Enjoy your meal!', 'wbw-qq-slug' ), 'max' => 160, 'help' => __( '{table} becomes the name of the code.', 'wbw-qq-slug' ) ),
				),
			),
			'cards' => array(
				'label'  => __( 'Printed cards', 'wbw-qq-slug' ),
				'fields' => array(
					'brand'    => array( 'type' => 'text', 'label' => __( 'Name on the cards', 'wbw-qq-slug' ), 'max' => 60, 'help' => __( 'Leave empty for the name of your website.', 'wbw-qq-slug' ) ),
					'heading'  => array( 'type' => 'text', 'label' => __( 'Heading', 'wbw-qq-slug' ), 'default' => __( 'Scan for our menu', 'wbw-qq-slug' ), 'max' => 60 ),
					'line'     => array( 'type' => 'text', 'label' => __( 'Line under the code', 'wbw-qq-slug' ), 'default' => __( 'Open the camera of your phone and point it at the code.', 'wbw-qq-slug' ), 'max' => 120 ),
					'foot'     => array( 'type' => 'text', 'label' => __( 'Small line at the bottom', 'wbw-qq-slug' ), 'max' => 120, 'help' => __( 'For example: Free Wi-Fi: Garden-Guest. Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'per_page' => array( 'type' => 'choice', 'label' => __( 'Cards on one A4 sheet', 'wbw-qq-slug' ), 'options' => self::sizes(), 'default' => '4' ),
					'dark'     => array( 'type' => 'text', 'label' => __( 'Colour of the code', 'wbw-qq-slug' ), 'default' => '#111111', 'help' => __( 'Dark colours on white scan best.', 'wbw-qq-slug' ) ) + $hex,
					'level'    => array( 'type' => 'choice', 'label' => __( 'Protection against damage', 'wbw-qq-slug' ), 'default' => 'M', 'options' => array( 'L' => __( 'Low: the simplest code', 'wbw-qq-slug' ), 'M' => __( 'Medium (recommended)', 'wbw-qq-slug' ), 'Q' => __( 'High: still scans with a stain or a crease', 'wbw-qq-slug' ) ) ),
				),
			),
			'scans' => array(
				'label'  => __( 'Scans', 'wbw-qq-slug' ),
				'fields' => array(
					'count' => array( 'type' => 'check', 'label' => __( 'Count scans', 'wbw-qq-slug' ), 'text' => __( 'Count how often each code is scanned', 'wbw-qq-slug' ), 'default' => 1, 'help' => __( 'Only a number for each code and day is saved, nothing about the guests. Needs short links.', 'wbw-qq-slug' ) ),
					'staff' => array( 'type' => 'check', 'label' => __( 'Your own scans', 'wbw-qq-slug' ), 'text' => __( 'Do not count scans by people who are logged in', 'wbw-qq-slug' ), 'default' => 1 ),
				),
			),
		);
	}

	private static function sizes() {
		return array(
			'1' => __( '1 large poster', 'wbw-qq-slug' ),
			'2' => __( '2 table tents', 'wbw-qq-slug' ),
			'4' => __( '4 cards', 'wbw-qq-slug' ),
			'6' => __( '6 cards', 'wbw-qq-slug' ),
			'9' => __( '9 small stickers', 'wbw-qq-slug' ),
		);
	}

	public static function js_text() {
		return array(
			'copied' => __( 'Copied', 'wbw-qq-slug' ),
			'copy'   => __( 'Copy', 'wbw-qq-slug' ),
		);
	}

	/* ------------------------------------------------------------ addresses */

	/** Short key of a code, made when it is first needed. */
	public static function key( $id ) {
		$key = (string) get_post_meta( $id, '_wbwqq_key', true );
		if ( preg_match( '/^[a-z2-9]{6}$/', $key ) ) {
			return $key;
		}
		do {
			$key = '';
			for ( $i = 0; $i < 6; $i++ ) {
				$key .= self::LETTERS[ wp_rand( 0, strlen( self::LETTERS ) - 1 ) ];
			}
		} while ( self::find( $key ) );
		update_post_meta( $id, '_wbwqq_key', $key );
		return $key;
	}

	private static function find( $key ) {
		$ids = get_posts(
			array(
				'post_type'      => self::CODE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'meta_key'       => '_wbwqq_key', // phpcs:ignore WordPress.DB.SlowDBQuery -- one indexed key.
				'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	public static function short_url( $id ) {
		return add_query_arg( 'wbwqq', self::key( $id ), home_url( '/' ) );
	}

	/** The page with WBW Restaurant Menu, when none is chosen. */
	private static function menu_page() {
		$id = (int) WBWQQ_Kit::opt( 'menu_page' );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return $id;
		}
		$found = get_transient( 'wbwqq_menu_page' );
		if ( false === $found ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- cached for an hour below.
			$found = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND ( post_content LIKE '%[wbw_restaurant_menu%' OR post_content LIKE '%wp:wbw/restaurant-menu%' ) ORDER BY menu_order, ID LIMIT 1" );
			set_transient( 'wbwqq_menu_page', $found, HOUR_IN_SECONDS );
		}
		return (int) $found;
	}

	/**
	 * Where a code leads, without the short link.
	 *
	 * @param int  $id   Code.
	 * @param bool $home Give the home page when nothing fits.
	 * @return string
	 */
	public static function target_url( $id, $home = true ) {
		$where = WBWQQ_Records::get( $id, 'target' );
		$url   = '';
		if ( 'url' === $where ) {
			$url = (string) WBWQQ_Records::get( $id, 'url' );
		} else {
			$page = 'order' === $where ? (int) WBWQQ_Kit::opt( 'order_page' ) : self::menu_page();
			$url  = $page && 'publish' === get_post_status( $page ) ? (string) get_permalink( $page ) : '';
		}
		if ( '' === $url ) {
			return $home ? home_url( '/' ) : '';
		}
		if ( 'table' === WBWQQ_Records::get( $id, 'kind' ) && 'url' !== $where && WBWQQ_Kit::opt( 'add_table' ) ) {
			$url = add_query_arg( 'table', rawurlencode( (string) WBWQQ_Records::get( $id, 'name' ) ), $url );
		}
		return $url;
	}

	/** What the QR code holds. */
	public static function payload( $id ) {
		if ( 'wifi' === WBWQQ_Records::get( $id, 'kind' ) ) {
			$esc  = static function ( $s ) {
				return preg_replace( '/([\\\\;,:"])/', '\\\\$1', (string) $s );
			};
			$sec  = WBWQQ_Records::get( $id, 'security' );
			$text = 'WIFI:T:' . ( $sec ? $sec : 'WPA' ) . ';S:' . $esc( WBWQQ_Records::get( $id, 'ssid' ) ) . ';';
			$text .= 'nopass' !== $sec ? 'P:' . $esc( WBWQQ_Records::get( $id, 'password' ) ) . ';' : '';
			return $text . ( WBWQQ_Records::get( $id, 'hidden' ) ? 'H:true;' : '' ) . ';';
		}
		return WBWQQ_Kit::opt( 'short' ) ? self::short_url( $id ) : self::target_url( $id );
	}

	public static function svg( $id, $size = 0, $label = true ) {
		return WBWQQ_QR::svg(
			self::payload( $id ),
			array(
				'dark'  => WBWQQ_Kit::opt( 'dark' ),
				'level' => WBWQQ_Kit::opt( 'level' ),
				'size'  => $size,
				/* translators: %s: name of the code, for example Table 5 */
				'label' => $label ? sprintf( __( 'QR code: %s', 'wbw-qq-slug' ), WBWQQ_Records::get( $id, 'name' ) ) : '',
			)
		);
	}

	/* ------------------------------------------------------------ a scan */

	/** A short link was opened: count it and go on. */
	public static function go() {
		$key = strtolower( WBWQQ_Kit::get( 'wbwqq' ) );
		if ( '' === $key ) {
			return;
		}
		$id = preg_match( '/^[a-z2-9]{6}$/', $key ) ? self::find( $key ) : 0;
		$to = home_url( '/' );
		if ( $id && 'publish' === get_post_status( $id ) && 'off' !== WBWQQ_Records::get( $id, 'status' ) && 'wifi' !== WBWQQ_Records::get( $id, 'kind' ) ) {
			$to = self::target_url( $id );
			if ( self::counts() ) {
				self::count( $id );
			}
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex' );
		wp_redirect( $to, 302, 'WBW QR Code Menu' ); // phpcs:ignore WordPress.Security.SafeRedirect -- the owner chose the address.
		exit;
	}

	private static function counts() {
		if ( ! WBWQQ_Kit::opt( 'count' ) || 'HEAD' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared only.
			return false;
		}
		if ( WBWQQ_Kit::opt( 'staff' ) && is_user_logged_in() ) {
			return false;
		}
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return ! preg_match( '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|curl|wget/i', $agent );
	}

	private static function count( $id ) {
		$lock = 'scan' . $id;
		$got  = WBWQQ_Kit::lock( $lock );
		$days = get_post_meta( $id, '_wbwqq_days', true );
		$days = is_array( $days ) ? $days : array();
		$day  = WBWQQ_Kit::today();
		$days[ $day ] = ( isset( $days[ $day ] ) ? (int) $days[ $day ] : 0 ) + 1;
		ksort( $days );
		$days = array_slice( $days, -self::KEEP, null, true );
		update_post_meta( $id, '_wbwqq_days', $days );
		update_post_meta( $id, '_wbwqq_scans', (int) get_post_meta( $id, '_wbwqq_scans', true ) + 1 );
		update_post_meta( $id, '_wbwqq_last', time() );
		if ( $got ) {
			WBWQQ_Kit::unlock( $lock );
		}
	}

	/** Scans of a code in the last $n days, today included. */
	private static function scans( $id, $n = 0 ) {
		if ( ! $n ) {
			return (int) get_post_meta( $id, '_wbwqq_scans', true );
		}
		$days = get_post_meta( $id, '_wbwqq_days', true );
		$from = gmdate( 'Y-m-d', strtotime( WBWQQ_Kit::today() . ' -' . ( $n - 1 ) . ' days' ) );
		$sum  = 0;
		foreach ( is_array( $days ) ? $days : array() as $d => $c ) {
			$sum += $d >= $from ? (int) $c : 0;
		}
		return $sum;
	}

	/* ------------------------------------------------------------ welcome */

	/** Name of a table code, when the address names one. */
	private static function table() {
		$name = mb_substr( WBWQQ_Kit::get( 'table' ), 0, 60 );
		if ( '' === $name ) {
			return '';
		}
		foreach ( self::codes() as $id ) {
			if ( 'wifi' !== WBWQQ_Records::get( $id, 'kind' ) && 0 === strcasecmp( (string) WBWQQ_Records::get( $id, 'name' ), $name ) ) {
				return (string) WBWQQ_Records::get( $id, 'name' );
			}
		}
		return '';
	}

	private static function welcome_html() {
		$name = self::table();
		if ( '' === $name ) {
			return '';
		}
		$text = str_replace( '{table}', '%s', str_replace( '%', '%%', esc_html( WBWQQ_Kit::opt( 'welcome_text' ) ) ) );
		$text = false === strpos( $text, '%s' ) ? $text . ' <b>%s</b>' : $text;
		return WBWQQ_Kit::open( 'wbwqq-hello' ) . '<p class="wbwqq-welcome"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M4 3v7a3 3 0 0 0 6 0V3M7 3v18M17 21V3c-2.5 1-4 4-4 8h4"/></svg><span>' . sprintf( $text, '<b>' . esc_html( $name ) . '</b>' ) . '</span></p>' . WBWQQ_Kit::close();
	}

	public static function welcome_on_page( $content ) {
		if ( ! WBWQQ_Kit::opt( 'welcome' ) || ! is_singular() || ! in_the_loop() || ! is_main_query() || '' === WBWQQ_Kit::get( 'table' ) || false !== strpos( $content, 'wbwqq-welcome' ) || has_shortcode( $content, 'wbw_qr_welcome' ) ) {
			return $content;
		}
		$id = get_the_ID();
		if ( $id !== self::menu_page() && $id !== (int) WBWQQ_Kit::opt( 'order_page' ) ) {
			return $content;
		}
		return self::welcome_html() . $content;
	}

	/* ------------------------------------------------------------ blocks */

	public static function shortcodes() {
		return array(
			'wbw_qr_code'    => array(
				'title'    => __( 'WBW QR Code', 'wbw-qq-slug' ),
				'about'    => __( 'One of your QR codes, the address of this page or any address as a QR code.', 'wbw-qq-slug' ),
				'icon'     => 'screenoptions',
				'words'    => array( 'qr', 'code', 'table' ),
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_qr_code code="Table 5"]', '[wbw_qr_code code="this" caption="Open this page on your phone" size="160"]', '[wbw_qr_code code="Wi-Fi"]' ),
				'atts'     => array(
					'code'    => array( __( 'Code', 'wbw-qq-slug' ), __( 'Name of one of your codes, “this” for this page, or an address.', 'wbw-qq-slug' ) ),
					'size'    => array( __( 'Size in pixels', 'wbw-qq-slug' ), __( 'For example: 200', 'wbw-qq-slug' ) ),
					'caption' => array( __( 'Text under the code', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
				),
			),
			'wbw_qr_welcome' => array(
				'title'    => __( 'WBW QR Welcome Line', 'wbw-qq-slug' ),
				'about'    => __( 'The welcome line with the table name, for a guest who came with a table code.', 'wbw-qq-slug' ),
				'icon'     => 'smiley',
				'words'    => array( 'qr', 'table', 'welcome' ),
				'call'     => array( __CLASS__, 'welcome' ),
				'examples' => array( '[wbw_qr_welcome]' ),
				'atts'     => array(),
			),
		);
	}

	/** Published codes, by area and then by name in natural order (Table 2 before Table 10). */
	public static function codes() {
		static $ids = null;
		if ( null !== $ids ) {
			return $ids;
		}
		$ids = get_posts( array( 'post_type' => self::CODE, 'post_status' => 'publish', 'numberposts' => 2000, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) );
		update_meta_cache( 'post', $ids );
		usort(
			$ids,
			static function ( $a, $b ) {
				$c = strnatcasecmp( (string) WBWQQ_Records::get( $a, 'area' ), (string) WBWQQ_Records::get( $b, 'area' ) );
				return $c ? $c : strnatcasecmp( (string) WBWQQ_Records::get( $a, 'name' ), (string) WBWQQ_Records::get( $b, 'name' ) );
			}
		);
		return $ids;
	}

	public static function show( $atts ) {
		$a    = array_map( 'trim', array_map( 'strval', array_filter( (array) $atts, 'is_scalar' ) ) ) + array( 'code' => '', 'size' => '', 'caption' => '' );
		$size = max( 80, min( 1000, (int) $a['size'] ? (int) $a['size'] : 220 ) );
		$text = '';
		$name = '';
		$args = array( 'dark' => WBWQQ_Kit::opt( 'dark' ), 'level' => WBWQQ_Kit::opt( 'level' ), 'size' => $size );
		if ( '' === $a['code'] || 'this' === strtolower( $a['code'] ) ) {
			$text = is_singular() ? (string) get_permalink() : WBWQQ_Kit::address();
			$name = __( 'Open this page on your phone', 'wbw-qq-slug' );
		} elseif ( preg_match( '#^https?://#i', $a['code'] ) ) {
			$text = esc_url_raw( $a['code'] );
		} else {
			foreach ( self::codes() as $id ) {
				if ( 0 === strcasecmp( (string) WBWQQ_Records::get( $id, 'name' ), $a['code'] ) ) {
					$text = self::payload( $id );
					$name = (string) WBWQQ_Records::get( $id, 'name' );
					break;
				}
			}
		}
		$out = WBWQQ_Kit::open( 'wbwqq-one-code' );
		/* translators: %s: name of the code */
		$args['label'] = sprintf( __( 'QR code: %s', 'wbw-qq-slug' ), '' !== $name ? $name : $text );
		$svg = '' !== $text ? WBWQQ_QR::svg( $text, $args ) : '';
		if ( '' === $svg ) {
			return $out . WBWQQ_Kit::hint( __( 'This code was not found or the address is too long. Check the name of the code.', 'wbw-qq-slug' ) ) . WBWQQ_Kit::close();
		}
		$cap = 'none' === strtolower( $a['caption'] ) ? '' : ( '' !== $a['caption'] ? $a['caption'] : $name );
		return $out . '<figure class="wbwqq-qr" style="max-width:' . (int) $size . 'px">' . $svg . ( '' !== $cap ? '<figcaption>' . esc_html( $cap ) . '</figcaption>' : '' ) . '</figure>' . WBWQQ_Kit::close();
	}

	public static function welcome() {
		$html = self::welcome_html();
		return '' !== $html ? $html : ( WBWQQ_Kit::get( 'table' ) ? '' : WBWQQ_Kit::hint( __( 'Guests who scan a table code see the welcome line here.', 'wbw-qq-slug' ) ) );
	}

	/* ------------------------------------------------------------ dashboard */

	public static function admin_menu() {
		$base                  = 'edit.php?post_type=' . self::CODE;
		self::$hooks['print']  = add_submenu_page( $base, __( 'Print codes', 'wbw-qq-slug' ), __( 'Print codes', 'wbw-qq-slug' ), 'edit_others_posts', 'wbwqq-print', array( __CLASS__, 'print_page' ), 1 );
		self::$hooks['scans']  = add_submenu_page( $base, __( 'Scans', 'wbw-qq-slug' ), __( 'Scans', 'wbw-qq-slug' ), 'edit_others_posts', 'wbwqq-scans', array( __CLASS__, 'scans_page' ), 2 );
	}

	public static function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( in_array( $hook, self::$hooks, true ) || ( $screen && self::CODE === $screen->post_type ) ) {
			wp_enqueue_style( 'wbwqq-admin', WBWQQ_URL . 'assets/admin.css', array(), WBWQQ_VERSION );
			wp_enqueue_style( 'wbwqq-app' );
			wp_enqueue_script( 'wbwqq-app' );
			wp_localize_script( 'wbwqq-app', 'wbwqqQR', self::js_text() );
		}
	}

	public static function boxes( $post ) {
		add_meta_box( 'wbwqq-qr', __( 'Your QR code', 'wbw-qq-slug' ), array( __CLASS__, 'code_box' ), self::CODE, 'side', 'high' );
	}

	public static function code_box( $post ) {
		if ( 'publish' !== $post->post_status ) {
			echo '<p>' . esc_html__( 'Publish the code to see it here.', 'wbw-qq-slug' ) . '</p>';
			return;
		}
		$id = $post->ID;
		echo '<div class="wbwqq-box-qr">' . self::svg( $id ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made with escaped parts.
		if ( 'wifi' !== WBWQQ_Records::get( $id, 'kind' ) ) {
			$short = WBWQQ_Kit::opt( 'short' );
			echo '<p><label for="wbwqq-link">' . esc_html( $short ? __( 'Short link in the code', 'wbw-qq-slug' ) : __( 'Address in the code', 'wbw-qq-slug' ) ) . '</label><span class="wbwqq-copy"><input id="wbwqq-link" type="text" readonly value="' . esc_attr( self::payload( $id ) ) . '"> <button type="button" class="button" data-copy="wbwqq-link">' . esc_html__( 'Copy', 'wbw-qq-slug' ) . '</button></span></p>';
			echo '<p class="description">' . esc_html__( 'Opens:', 'wbw-qq-slug' ) . ' <a href="' . esc_url( self::target_url( $id ) ) . '" target="_blank" rel="noopener">' . esc_html( self::target_url( $id ) ) . '</a></p>';
			/* translators: 1: scans in total, 2: scans in the last 7 days */
			echo $short && WBWQQ_Kit::opt( 'count' ) ? '<p>' . esc_html( sprintf( __( 'Scans: %1$s, last 7 days: %2$s', 'wbw-qq-slug' ), number_format_i18n( self::scans( $id ) ), number_format_i18n( self::scans( $id, 7 ) ) ) ) . '</p>' : '';
		}
		echo '<p class="wbwqq-box-acts"><a class="button" href="' . esc_url( self::download_url( $id ) ) . '">' . esc_html__( 'Download SVG', 'wbw-qq-slug' ) . '</a> <a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . self::CODE . '&page=wbwqq-print&ids[]=' . $id ) ) . '">' . esc_html__( 'Print this code', 'wbw-qq-slug' ) . '</a></p>';
	}

	public static function column( $key, $id ) {
		if ( 'qr' === $key ) {
			return '<span class="wbwqq-mini">' . self::svg( $id, 56, false ) . '</span>';
		}
		if ( 'link' === $key ) {
			if ( 'wifi' === WBWQQ_Records::get( $id, 'kind' ) ) {
				/* translators: %s: name of a Wi-Fi network */
				return esc_html( sprintf( __( 'Wi-Fi: %s', 'wbw-qq-slug' ), WBWQQ_Records::get( $id, 'ssid' ) ) );
			}
			$off = 'off' === WBWQQ_Records::get( $id, 'status' );
			$to  = $off ? home_url( '/' ) : self::target_url( $id );
			return ( $off ? '<span class="wbwqq-state is-off">' . esc_html__( 'Not in use', 'wbw-qq-slug' ) . '</span> ' : '' ) . '<a href="' . esc_url( $to ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://#', '', $to ) ) . '</a>';
		}
		if ( 'scans' === $key ) {
			if ( 'wifi' === WBWQQ_Records::get( $id, 'kind' ) ) {
				return '—';
			}
			$last = (int) get_post_meta( $id, '_wbwqq_last', true );
			/* translators: %s: number of scans */
			return '<b>' . esc_html( number_format_i18n( self::scans( $id ) ) ) . '</b><br><small>' . esc_html( sprintf( __( '%s in 7 days', 'wbw-qq-slug' ), number_format_i18n( self::scans( $id, 7 ) ) ) ) . ( $last ? '<br>' . esc_html( human_time_diff( $last ) ) . ' ' . esc_html__( 'ago', 'wbw-qq-slug' ) : '' ) . '</small>';
		}
		return '';
	}

	public static function row_actions( $actions, $post ) {
		if ( self::CODE === $post->post_type && 'publish' === $post->post_status ) {
			$actions['wbwqq_print'] = '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . self::CODE . '&page=wbwqq-print&ids[]=' . $post->ID ) ) . '">' . esc_html__( 'Print', 'wbw-qq-slug' ) . '</a>';
			$actions['wbwqq_svg']   = '<a href="' . esc_url( self::download_url( $post->ID ) ) . '">' . esc_html__( 'Download SVG', 'wbw-qq-slug' ) . '</a>';
		}
		return $actions;
	}

	private static function download_url( $id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wbwqq_svg&id=' . $id ), 'wbwqq_svg_' . $id );
	}

	public static function download() {
		$id = absint( WBWQQ_Kit::get( 'id' ) );
		if ( ! $id || self::CODE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( sanitize_key( WBWQQ_Kit::get( '_wpnonce' ) ), 'wbwqq_svg_' . $id ) ) {
			wp_die( esc_html__( 'This link is too old. Go back and try again.', 'wbw-qq-slug' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		$name = sanitize_file_name( 'qr-' . WBWQQ_Records::get( $id, 'name' ) . '.svg' );
		nocache_headers();
		header( 'Content-Type: image/svg+xml; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . self::svg( $id, 1000 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG made with escaped parts.
		exit;
	}

	/** Ids from the address of the print page. */
	private static function chosen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only chooses what is shown.
		$raw = isset( $_GET['ids'] ) && is_array( $_GET['ids'] ) ? array_map( 'absint', wp_unslash( $_GET['ids'] ) ) : array();
		return array_values( array_intersect( self::codes(), $raw ) );
	}

	/** Setting, or the same field of the print page's form. */
	private static function card_opt( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only changes what is shown.
		return isset( $_GET['wbwqq_go'] ) ? mb_substr( WBWQQ_Kit::get( 'c_' . $key ), 0, 120 ) : (string) WBWQQ_Kit::opt( $key );
	}

	public static function print_page() {
		$all   = self::codes();
		$ids   = self::chosen();
		$ids   = $ids ? $ids : $all;
		$per   = (string) WBWQQ_Kit::get( 'c_per' );
		$per   = isset( self::sizes()[ $per ] ) ? $per : (string) WBWQQ_Kit::opt( 'per_page' );
		$brand = self::card_opt( 'brand' );
		$brand = '' !== $brand ? $brand : get_bloginfo( 'name' );
		$base  = admin_url( 'edit.php' );
		echo '<div class="wrap wbwqq-print-wrap"><h1 class="wp-heading-inline">' . esc_html__( 'Print codes', 'wbw-qq-slug' ) . '</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::CODE ) ) . '">' . esc_html__( 'Add QR code', 'wbw-qq-slug' ) . '</a><hr class="wp-header-end">';
		if ( ! $all ) {
			echo '<p class="wbwqq-empty">' . esc_html__( 'You have no QR codes yet. Add one for each table, for example Table 1, Table 2 and Terrace 1.', 'wbw-qq-slug' ) . '</p></div>';
			return;
		}
		echo '<form method="get" action="' . esc_url( $base ) . '" class="wbwqq-print-form"><input type="hidden" name="post_type" value="' . esc_attr( self::CODE ) . '"><input type="hidden" name="page" value="wbwqq-print"><input type="hidden" name="wbwqq_go" value="1">';
		echo '<fieldset class="wbwqq-pick" data-codes><legend>' . esc_html__( 'Codes', 'wbw-qq-slug' ) . ' <button type="button" class="button-link" data-all>' . esc_html__( 'All', 'wbw-qq-slug' ) . '</button> · <button type="button" class="button-link" data-none>' . esc_html__( 'None', 'wbw-qq-slug' ) . '</button></legend>';
		$area = null;
		foreach ( $all as $id ) {
			$here = (string) WBWQQ_Records::get( $id, 'area' );
			if ( $here !== $area ) {
				echo null !== $area ? '</div>' : '';
				echo '<div class="wbwqq-pick-area"><b>' . esc_html( '' !== $here ? $here : __( 'Without an area', 'wbw-qq-slug' ) ) . '</b>';
				$area = $here;
			}
			echo '<label><input type="checkbox" name="ids[]" value="' . (int) $id . '"' . checked( in_array( $id, $ids, true ), true, false ) . '> ' . esc_html( WBWQQ_Records::get( $id, 'name' ) ) . '</label>';
		}
		echo '</div></fieldset><div class="wbwqq-print-opts">';
		$field = static function ( $key, $label, $value ) {
			echo '<p><label for="wbwqq-c-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label><input type="text" id="wbwqq-c-' . esc_attr( $key ) . '" name="c_' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" maxlength="120"></p>';
		};
		$field( 'brand', __( 'Name on the cards', 'wbw-qq-slug' ), $brand );
		$field( 'heading', __( 'Heading', 'wbw-qq-slug' ), self::card_opt( 'heading' ) );
		$field( 'line', __( 'Line under the code', 'wbw-qq-slug' ), self::card_opt( 'line' ) );
		$field( 'foot', __( 'Small line at the bottom', 'wbw-qq-slug' ), self::card_opt( 'foot' ) );
		echo '<p><label for="wbwqq-c-per">' . esc_html__( 'Cards on one A4 sheet', 'wbw-qq-slug' ) . '</label><select id="wbwqq-c-per" name="c_per">';
		foreach ( self::sizes() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $per, (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p><p class="wbwqq-print-btns"><button type="submit" class="button">' . esc_html__( 'Show the sheets', 'wbw-qq-slug' ) . '</button> <button type="button" class="button button-primary" data-print>' . esc_html__( 'Print', 'wbw-qq-slug' ) . '</button></p>';
		/* translators: 1: number of codes, 2: number of sheets */
		echo '<p class="description">' . esc_html( sprintf( __( '%1$s codes on %2$s sheets. In the print window, choose A4 and 100%% size.', 'wbw-qq-slug' ), number_format_i18n( count( $ids ) ), number_format_i18n( (int) ceil( count( $ids ) / (int) $per ) ) ) ) . '</p></div></form>';
		echo '<div class="wbwqq-sheets is-' . esc_attr( $per ) . '" style="--wbwqq-accent:' . esc_attr( WBWQQ_Kit::opt( 'accent' ) ? WBWQQ_Kit::opt( 'accent' ) : '#0f766e' ) . '">';
		foreach ( array_chunk( $ids, (int) $per ) as $page ) {
			echo '<div class="wbwqq-sheet">';
			foreach ( $page as $id ) {
				echo self::card( $id, $brand ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in card().
			}
			echo '</div>';
		}
		echo '</div></div>';
	}

	private static function card( $id, $brand ) {
		$wifi = 'wifi' === WBWQQ_Records::get( $id, 'kind' );
		$own  = (string) WBWQQ_Records::get( $id, 'heading' );
		$head = '' !== $own ? $own : ( $wifi ? __( 'Free Wi-Fi', 'wbw-qq-slug' ) : self::card_opt( 'heading' ) );
		$line = $wifi ? __( 'Scan the code to join the network.', 'wbw-qq-slug' ) : self::card_opt( 'line' );
		$foot = self::card_opt( 'foot' );
		$out  = '<div class="wbwqq-card">' . ( '' !== $brand ? '<p class="wbwqq-brand">' . esc_html( $brand ) . '</p>' : '' );
		$out .= '' !== $head ? '<p class="wbwqq-head">' . esc_html( $head ) . '</p>' : '';
		$out .= '<div class="wbwqq-code">' . self::svg( $id ) . '</div>';
		$out .= '<p class="wbwqq-name">' . esc_html( $wifi ? WBWQQ_Records::get( $id, 'ssid' ) : WBWQQ_Records::get( $id, 'name' ) ) . '</p>';
		$out .= '' !== $line ? '<p class="wbwqq-line">' . esc_html( $line ) . '</p>' : '';
		return $out . ( '' !== $foot ? '<p class="wbwqq-foot">' . esc_html( $foot ) . '</p>' : '' ) . '</div>';
	}

	public static function scans_page() {
		$ids   = array_values(
			array_filter(
				self::codes(),
				static function ( $id ) {
					return 'wifi' !== WBWQQ_Records::get( $id, 'kind' );
				}
			)
		);
		$today = WBWQQ_Kit::today();
		$chart = array();
		for ( $i = 29; $i >= 0; $i-- ) {
			$chart[ gmdate( 'Y-m-d', strtotime( $today . ' -' . $i . ' days' ) ) ] = 0;
		}
		$rows = array();
		foreach ( $ids as $id ) {
			$days = get_post_meta( $id, '_wbwqq_days', true );
			foreach ( is_array( $days ) ? $days : array() as $d => $c ) {
				if ( isset( $chart[ $d ] ) ) {
					$chart[ $d ] += (int) $c;
				}
			}
			$rows[] = array( $id, self::scans( $id, 7 ), self::scans( $id, 30 ), self::scans( $id ) );
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				return $b[2] - $a[2] ? $b[2] - $a[2] : $b[3] - $a[3];
			}
		);
		$sum = static function ( $col ) use ( $rows ) {
			return array_sum( wp_list_pluck( $rows, $col ) );
		};
		echo '<div class="wrap wbwqq-scans-wrap"><h1>' . esc_html__( 'Scans', 'wbw-qq-slug' ) . '</h1>';
		if ( ! WBWQQ_Kit::opt( 'count' ) || ! WBWQQ_Kit::opt( 'short' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Scans are not counted now. Turn on short links and counting under QR Code Menu → Settings.', 'wbw-qq-slug' ) . '</p></div>';
		}
		$tiles = array(
			array( $chart[ $today ], __( 'today', 'wbw-qq-slug' ) ),
			array( $sum( 1 ), __( 'last 7 days', 'wbw-qq-slug' ) ),
			array( $sum( 2 ), __( 'last 30 days', 'wbw-qq-slug' ) ),
			array( $sum( 3 ), __( 'since the start', 'wbw-qq-slug' ) ),
		);
		echo '<div class="wbwqq-tiles">';
		foreach ( $tiles as $t ) {
			echo '<div class="wbwqq-tile"><b>' . esc_html( number_format_i18n( $t[0] ) ) . '</b><span>' . esc_html( $t[1] ) . '</span></div>';
		}
		echo '</div>';
		$top = max( 1, max( $chart ) );
		echo '<figure class="wbwqq-chart"><figcaption>' . esc_html__( 'Scans in the last 30 days', 'wbw-qq-slug' ) . '</figcaption><ol role="list">';
		foreach ( $chart as $d => $c ) {
			/* translators: 1: date, 2: number of scans */
			$label = sprintf( __( '%1$s: %2$s scans', 'wbw-qq-slug' ), WBWQQ_Kit::day( $d ), number_format_i18n( $c ) );
			echo '<li title="' . esc_attr( $label ) . '"><span style="height:' . esc_attr( round( 100 * $c / $top, 1 ) ) . '%"></span><em class="screen-reader-text">' . esc_html( $label ) . '</em></li>';
		}
		echo '</ol><p class="wbwqq-chart-ends"><span>' . esc_html( WBWQQ_Kit::day( key( $chart ) ) ) . '</span><span>' . esc_html__( 'Today', 'wbw-qq-slug' ) . '</span></p></figure>';
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No codes yet.', 'wbw-qq-slug' ) . '</p></div>';
			return;
		}
		echo '<table class="widefat striped wbwqq-scan-table"><thead><tr><th>' . esc_html__( 'Code', 'wbw-qq-slug' ) . '</th><th>' . esc_html__( 'Area', 'wbw-qq-slug' ) . '</th><th class="num">' . esc_html__( '7 days', 'wbw-qq-slug' ) . '</th><th class="num">' . esc_html__( '30 days', 'wbw-qq-slug' ) . '</th><th class="num">' . esc_html__( 'In total', 'wbw-qq-slug' ) . '</th><th>' . esc_html__( 'Last scan', 'wbw-qq-slug' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$last = (int) get_post_meta( $r[0], '_wbwqq_last', true );
			echo '<tr><td><a href="' . esc_url( get_edit_post_link( $r[0] ) ) . '">' . esc_html( WBWQQ_Records::get( $r[0], 'name' ) ) . '</a></td><td>' . esc_html( WBWQQ_Records::get( $r[0], 'area' ) ) . '</td><td class="num">' . esc_html( number_format_i18n( $r[1] ) ) . '</td><td class="num">' . esc_html( number_format_i18n( $r[2] ) ) . '</td><td class="num"><b>' . esc_html( number_format_i18n( $r[3] ) ) . '</b></td><td>' . esc_html( $last ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $last ) : '—' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		$ids = self::codes();
		if ( $ids ) {
			return self::show( array( 'code' => WBWQQ_Records::get( $ids[0], 'name' ), 'size' => '200' ) );
		}
		return WBWQQ_Kit::open( 'wbwqq-one-code' ) . '<figure class="wbwqq-qr" style="max-width:200px">' . WBWQQ_QR::svg( home_url( '/' ), array( 'dark' => WBWQQ_Kit::opt( 'dark' ), 'size' => 200 ) ) . '<figcaption>' . esc_html__( 'Table 1', 'wbw-qq-slug' ) . '</figcaption></figure>' . WBWQQ_Kit::close();
	}

	public static function steps() {
		return array(
			array( __( 'Show your menu on a page', 'wbw-qq-slug' ), __( 'For example with WBW Restaurant Menu. Choose that page on the Codes tab, or let the plugin find it.', 'wbw-qq-slug' ) ),
			array( __( 'Add a code for each table', 'wbw-qq-slug' ), __( 'QR Code Menu → Add QR code. Type the name, for example Table 1, and the area. Or fill in the CSV template under Import / Export.', 'wbw-qq-slug' ) ),
			array( __( 'Print them all', 'wbw-qq-slug' ), __( 'QR Code Menu → Print codes. Choose the codes and how many cards go on one A4 sheet, then click Print.', 'wbw-qq-slug' ) ),
			array( __( 'Scan to test', 'wbw-qq-slug' ), __( 'Scan a card with your phone. The menu opens with a welcome line for that table.', 'wbw-qq-slug' ) ),
			array( __( 'Wi-Fi for guests', 'wbw-qq-slug' ), __( 'Add a code with the kind Wi-Fi login, type the name and password of your guest network and print it.', 'wbw-qq-slug' ) ),
			array( __( 'See what is used', 'wbw-qq-slug' ), __( 'QR Code Menu → Scans shows how often each code was scanned. Change where a code leads at any time: the printed card stays the same.', 'wbw-qq-slug' ) ),
		);
	}
}
