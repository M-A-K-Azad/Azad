<?php
/**
 * QR codes for tables: short links, a welcome line, printed cards, Wi-Fi codes and scan counts.
 *
 * @package WBWQM
 */

defined( 'ABSPATH' ) || exit;

class WBWQM_Plugin {

	const CODE = 'wbwqm_code';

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
			add_action( 'admin_post_wbwqm_svg', array( __CLASS__, 'download' ) );
		}
	}

	public static function menu() {
		return __( 'QR Code Menu', 'wbw-restaurant-qr-code-menu' );
	}

	public static function icon() {
		return 'dashicons-screenoptions';
	}

	public static function about() {
		return __( 'QR codes for your tables that open your menu, printed cards, short links and scan counts.', 'wbw-restaurant-qr-code-menu' );
	}

	public static function colours() {
		return array( '#0f766e', __( 'Teal', 'wbw-restaurant-qr-code-menu' ) );
	}

	public static function presets() {
		return array(
			__( 'Charcoal', 'wbw-restaurant-qr-code-menu' ) => array( '#1f2937', '#ffffff', '#111827' ),
			__( 'Tomato', 'wbw-restaurant-qr-code-menu' )   => array( '#c2410c', '#fffaf5', '#2b1a10' ),
			__( 'Olive', 'wbw-restaurant-qr-code-menu' )    => array( '#4d5d1e', '#fffdf5', '#1f2410' ),
			__( 'Night', 'wbw-restaurant-qr-code-menu' )    => array( '#5eead4', '#0f172a', '#f1f5f9' ),
		);
	}

	/* ------------------------------------------------------------ entries */

	private static function kinds() {
		return array(
			'table' => __( 'Table', 'wbw-restaurant-qr-code-menu' ),
			'place' => __( 'Other place: bar, window, flyer', 'wbw-restaurant-qr-code-menu' ),
			'wifi'  => __( 'Wi-Fi login', 'wbw-restaurant-qr-code-menu' ),
		);
	}

	private static function targets() {
		return array(
			'menu'  => __( 'Your menu', 'wbw-restaurant-qr-code-menu' ),
			'order' => __( 'Your order page', 'wbw-restaurant-qr-code-menu' ),
			'url'   => __( 'Another address', 'wbw-restaurant-qr-code-menu' ),
		);
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$types = array(
			self::CODE => array(
				'one'     => __( 'QR code', 'wbw-restaurant-qr-code-menu' ),
				'many'    => __( 'QR codes', 'wbw-restaurant-qr-code-menu' ),
				'title'   => array( 'name' ),
				'csv'     => 'both',
				'intro'   => __( 'Give each table its own code, for example Table 1, Table 2 and Terrace 1. Then print them all under QR Code Menu → Print codes.', 'wbw-restaurant-qr-code-menu' ),
				'box'     => __( 'QR code', 'wbw-restaurant-qr-code-menu' ),
				'columns' => array(
					'qr'    => __( 'Code', 'wbw-restaurant-qr-code-menu' ),
					'link'  => __( 'Leads to', 'wbw-restaurant-qr-code-menu' ),
					'scans' => __( 'Scans', 'wbw-restaurant-qr-code-menu' ),
				),
				'groups'  => array(
					'code' => __( 'Code', 'wbw-restaurant-qr-code-menu' ),
					'goes' => __( 'Where it leads (tables and other places)', 'wbw-restaurant-qr-code-menu' ),
					'wifi' => __( 'Wi-Fi (only for Wi-Fi login codes)', 'wbw-restaurant-qr-code-menu' ),
				),
				'fields'  => array(
					'name'     => array( 'group' => 'code', 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-qr-code-menu' ), 'required' => true, 'max' => 60, 'help' => __( 'For example: Table 5. Printed under the code and shown to the guest.', 'wbw-restaurant-qr-code-menu' ) ),
					'kind'     => array( 'group' => 'code', 'type' => 'choice', 'label' => __( 'Kind', 'wbw-restaurant-qr-code-menu' ), 'empty' => false, 'default' => 'table', 'column' => true, 'filter' => true, 'options' => self::kinds() ),
					'area'     => array( 'group' => 'code', 'type' => 'text', 'label' => __( 'Area', 'wbw-restaurant-qr-code-menu' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true, 'help' => __( 'For example: Terrace. Codes are printed by area.', 'wbw-restaurant-qr-code-menu' ) ),
					'status'   => array( 'group' => 'code', 'type' => 'choice', 'label' => __( 'In use', 'wbw-restaurant-qr-code-menu' ), 'empty' => false, 'default' => 'on', 'filter' => true, 'options' => array( 'on' => __( 'Yes', 'wbw-restaurant-qr-code-menu' ), 'off' => __( 'No, open the home page', 'wbw-restaurant-qr-code-menu' ) ) ),
					'heading'  => array( 'group' => 'code', 'type' => 'text', 'label' => __( 'Own heading on the card', 'wbw-restaurant-qr-code-menu' ), 'max' => 60, 'help' => __( 'Leave empty for the heading in the settings.', 'wbw-restaurant-qr-code-menu' ) ),
					'target'   => array( 'group' => 'goes', 'type' => 'choice', 'label' => __( 'Opens', 'wbw-restaurant-qr-code-menu' ), 'empty' => false, 'default' => 'menu', 'options' => self::targets() ),
					'url'      => array( 'group' => 'goes', 'type' => 'url', 'label' => __( 'Other address', 'wbw-restaurant-qr-code-menu' ), 'max' => 300, 'help' => __( 'Only for “Another address”, for example your Google reviews.', 'wbw-restaurant-qr-code-menu' ) ),
					'ssid'     => array( 'group' => 'wifi', 'type' => 'text', 'label' => __( 'Network name', 'wbw-restaurant-qr-code-menu' ), 'max' => 32 ),
					'password' => array( 'group' => 'wifi', 'type' => 'text', 'label' => __( 'Password', 'wbw-restaurant-qr-code-menu' ), 'max' => 63, 'help' => __( 'Anyone who sees the printed code can join. Use a guest network.', 'wbw-restaurant-qr-code-menu' ) ),
					'security' => array( 'group' => 'wifi', 'type' => 'choice', 'label' => __( 'Security', 'wbw-restaurant-qr-code-menu' ), 'empty' => false, 'default' => 'WPA', 'options' => array( 'WPA' => 'WPA / WPA2 / WPA3', 'WEP' => 'WEP', 'nopass' => __( 'No password', 'wbw-restaurant-qr-code-menu' ) ) ),
					'hidden'   => array( 'group' => 'wifi', 'type' => 'check', 'label' => __( 'Hidden network', 'wbw-restaurant-qr-code-menu' ), 'text' => __( 'The network name is not broadcast', 'wbw-restaurant-qr-code-menu' ) ),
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
			$say[] = __( 'A Wi-Fi code needs the network name.', 'wbw-restaurant-qr-code-menu' );
		} elseif ( 'wifi' !== $kind && 'url' === $values['target'] && '' === trim( (string) $values['url'] ) ) {
			$say[] = __( 'Type the other address, or choose another place for the code to open.', 'wbw-restaurant-qr-code-menu' );
		} elseif ( 'wifi' !== $kind && ! self::target_url( $id, false ) ) {
			$say[] = 'order' === $values['target'] ? __( 'Choose your order page under QR Code Menu → Settings. Until then the code opens your home page.', 'wbw-restaurant-qr-code-menu' ) : __( 'No page with your menu was found. Choose it under QR Code Menu → Settings. Until then the code opens your home page.', 'wbw-restaurant-qr-code-menu' );
		}
		if ( ! WBWQM_QR::matrix( self::payload( $id ), WBWQM_Kit::opt( 'level' ) ) ) {
			$say[] = __( 'The address is too long for a QR code. Turn on short links in the settings, or use a shorter address.', 'wbw-restaurant-qr-code-menu' );
		}
		return implode( ' ', $say );
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		$hex = array( 'pattern' => '/^#[0-9a-fA-F]{6}$/D', 'wrong' => __( 'Enter a colour like #111111.', 'wbw-restaurant-qr-code-menu' ), 'class' => 'small-text' );
		return array(
			'codes' => array(
				'label'  => __( 'Codes', 'wbw-restaurant-qr-code-menu' ),
				'fields' => array(
					'menu_page'    => array( 'type' => 'page', 'label' => __( 'Page with your menu', 'wbw-restaurant-qr-code-menu' ), 'help' => __( 'Codes open this page. If you choose nothing, the plugin looks for a page with WBW Restaurant Menu.', 'wbw-restaurant-qr-code-menu' ) ),
					'order_page'   => array( 'type' => 'page', 'label' => __( 'Page where guests order', 'wbw-restaurant-qr-code-menu' ), 'help' => __( 'Optional, for codes that open “Your order page”, for example with WBW Restaurant Food Ordering.', 'wbw-restaurant-qr-code-menu' ) ),
					'short'        => array( 'type' => 'check', 'label' => __( 'Short links', 'wbw-restaurant-qr-code-menu' ), 'text' => __( 'Codes open a short address on your website first', 'wbw-restaurant-qr-code-menu' ), 'default' => 1, 'help' => __( 'Then you can change where a code leads without printing it again, and scans are counted. Without short links, printed codes keep working even when the plugin is switched off.', 'wbw-restaurant-qr-code-menu' ) ),
					'add_table'    => array( 'type' => 'check', 'label' => __( 'Table in the address', 'wbw-restaurant-qr-code-menu' ), 'text' => __( 'Add the table name to the address, for example ?table=Table 5', 'wbw-restaurant-qr-code-menu' ), 'default' => 1 ),
					'welcome'      => array( 'type' => 'check', 'label' => __( 'Welcome line', 'wbw-restaurant-qr-code-menu' ), 'text' => __( 'Show a welcome line with the table name at the top of that page', 'wbw-restaurant-qr-code-menu' ), 'default' => 1 ),
					'welcome_text' => array( 'type' => 'text', 'label' => __( 'Text of the welcome line', 'wbw-restaurant-qr-code-menu' ), 'default' => __( 'Welcome at {table}. Enjoy your meal!', 'wbw-restaurant-qr-code-menu' ), 'max' => 160, 'help' => __( '{table} becomes the name of the code.', 'wbw-restaurant-qr-code-menu' ) ),
				),
			),
			'cards' => array(
				'label'  => __( 'Printed cards', 'wbw-restaurant-qr-code-menu' ),
				'fields' => array(
					'brand'    => array( 'type' => 'text', 'label' => __( 'Name on the cards', 'wbw-restaurant-qr-code-menu' ), 'max' => 60, 'help' => __( 'Leave empty for the name of your website.', 'wbw-restaurant-qr-code-menu' ) ),
					'heading'  => array( 'type' => 'text', 'label' => __( 'Heading', 'wbw-restaurant-qr-code-menu' ), 'default' => __( 'Scan for our menu', 'wbw-restaurant-qr-code-menu' ), 'max' => 60 ),
					'line'     => array( 'type' => 'text', 'label' => __( 'Line under the code', 'wbw-restaurant-qr-code-menu' ), 'default' => __( 'Open the camera of your phone and point it at the code.', 'wbw-restaurant-qr-code-menu' ), 'max' => 120 ),
					'foot'     => array( 'type' => 'text', 'label' => __( 'Small line at the bottom', 'wbw-restaurant-qr-code-menu' ), 'max' => 120, 'help' => __( 'For example: Free Wi-Fi: Garden-Guest. Leave empty to hide it.', 'wbw-restaurant-qr-code-menu' ) ),
					'per_page' => array( 'type' => 'choice', 'label' => __( 'Cards on one A4 sheet', 'wbw-restaurant-qr-code-menu' ), 'options' => self::sizes(), 'default' => '4' ),
					'dark'     => array( 'type' => 'text', 'label' => __( 'Colour of the code', 'wbw-restaurant-qr-code-menu' ), 'default' => '#111111', 'help' => __( 'Dark colours on white scan best.', 'wbw-restaurant-qr-code-menu' ) ) + $hex,
					'level'    => array( 'type' => 'choice', 'label' => __( 'Protection against damage', 'wbw-restaurant-qr-code-menu' ), 'default' => 'M', 'options' => array( 'L' => __( 'Low: the simplest code', 'wbw-restaurant-qr-code-menu' ), 'M' => __( 'Medium (recommended)', 'wbw-restaurant-qr-code-menu' ), 'Q' => __( 'High: still scans with a stain or a crease', 'wbw-restaurant-qr-code-menu' ) ) ),
				),
			),
			'scans' => array(
				'label'  => __( 'Scans', 'wbw-restaurant-qr-code-menu' ),
				'fields' => array(
					'count' => array( 'type' => 'check', 'label' => __( 'Count scans', 'wbw-restaurant-qr-code-menu' ), 'text' => __( 'Count how often each code is scanned', 'wbw-restaurant-qr-code-menu' ), 'default' => 1, 'help' => __( 'Only a number for each code and day is saved, nothing about the guests. Needs short links.', 'wbw-restaurant-qr-code-menu' ) ),
					'staff' => array( 'type' => 'check', 'label' => __( 'Your own scans', 'wbw-restaurant-qr-code-menu' ), 'text' => __( 'Do not count scans by people who are logged in', 'wbw-restaurant-qr-code-menu' ), 'default' => 1 ),
				),
			),
		);
	}

	private static function sizes() {
		return array(
			'1' => __( '1 large poster', 'wbw-restaurant-qr-code-menu' ),
			'2' => __( '2 table tents', 'wbw-restaurant-qr-code-menu' ),
			'4' => __( '4 cards', 'wbw-restaurant-qr-code-menu' ),
			'6' => __( '6 cards', 'wbw-restaurant-qr-code-menu' ),
			'9' => __( '9 small stickers', 'wbw-restaurant-qr-code-menu' ),
		);
	}

	public static function js_text() {
		return array(
			'copied' => __( 'Copied', 'wbw-restaurant-qr-code-menu' ),
			'copy'   => __( 'Copy', 'wbw-restaurant-qr-code-menu' ),
		);
	}

	/* ------------------------------------------------------------ addresses */

	/** Short key of a code, made when it is first needed. */
	public static function key( $id ) {
		$key = (string) get_post_meta( $id, '_wbwqm_key', true );
		if ( preg_match( '/^[a-z2-9]{6}$/', $key ) ) {
			return $key;
		}
		do {
			$key = '';
			for ( $i = 0; $i < 6; $i++ ) {
				$key .= self::LETTERS[ wp_rand( 0, strlen( self::LETTERS ) - 1 ) ];
			}
		} while ( self::find( $key ) );
		update_post_meta( $id, '_wbwqm_key', $key );
		return $key;
	}

	private static function find( $key ) {
		$ids = get_posts(
			array(
				'post_type'      => self::CODE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'meta_key'       => '_wbwqm_key', // phpcs:ignore WordPress.DB.SlowDBQuery -- one indexed key.
				'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	public static function short_url( $id ) {
		return add_query_arg( 'wbwqm', self::key( $id ), home_url( '/' ) );
	}

	/** The page with WBW Restaurant Menu, when none is chosen. */
	private static function menu_page() {
		$id = (int) WBWQM_Kit::opt( 'menu_page' );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return $id;
		}
		$found = get_transient( 'wbwqm_menu_page' );
		if ( false === $found ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- cached for an hour below.
			$found = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND ( post_content LIKE '%[wbw_restaurant_menu%' OR post_content LIKE '%wp:wbw/restaurant-menu%' ) ORDER BY menu_order, ID LIMIT 1" );
			set_transient( 'wbwqm_menu_page', $found, HOUR_IN_SECONDS );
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
		$where = WBWQM_Records::get( $id, 'target' );
		$url   = '';
		if ( 'url' === $where ) {
			$url = (string) WBWQM_Records::get( $id, 'url' );
		} else {
			$page = 'order' === $where ? (int) WBWQM_Kit::opt( 'order_page' ) : self::menu_page();
			$url  = $page && 'publish' === get_post_status( $page ) ? (string) get_permalink( $page ) : '';
		}
		if ( '' === $url ) {
			return $home ? home_url( '/' ) : '';
		}
		if ( 'table' === WBWQM_Records::get( $id, 'kind' ) && 'url' !== $where && WBWQM_Kit::opt( 'add_table' ) ) {
			$url = add_query_arg( 'table', rawurlencode( (string) WBWQM_Records::get( $id, 'name' ) ), $url );
		}
		return $url;
	}

	/** What the QR code holds. */
	public static function payload( $id ) {
		if ( 'wifi' === WBWQM_Records::get( $id, 'kind' ) ) {
			$esc  = static function ( $s ) {
				return preg_replace( '/([\\\\;,:"])/', '\\\\$1', (string) $s );
			};
			$sec  = WBWQM_Records::get( $id, 'security' );
			$text = 'WIFI:T:' . ( $sec ? $sec : 'WPA' ) . ';S:' . $esc( WBWQM_Records::get( $id, 'ssid' ) ) . ';';
			$text .= 'nopass' !== $sec ? 'P:' . $esc( WBWQM_Records::get( $id, 'password' ) ) . ';' : '';
			return $text . ( WBWQM_Records::get( $id, 'hidden' ) ? 'H:true;' : '' ) . ';';
		}
		return WBWQM_Kit::opt( 'short' ) ? self::short_url( $id ) : self::target_url( $id );
	}

	public static function svg( $id, $size = 0, $label = true ) {
		return WBWQM_QR::svg(
			self::payload( $id ),
			array(
				'dark'  => WBWQM_Kit::opt( 'dark' ),
				'level' => WBWQM_Kit::opt( 'level' ),
				'size'  => $size,
				/* translators: %s: name of the code, for example Table 5 */
				'label' => $label ? sprintf( __( 'QR code: %s', 'wbw-restaurant-qr-code-menu' ), WBWQM_Records::get( $id, 'name' ) ) : '',
			)
		);
	}

	/* ------------------------------------------------------------ a scan */

	/** A short link was opened: count it and go on. */
	public static function go() {
		$key = strtolower( WBWQM_Kit::get( 'wbwqm' ) );
		if ( '' === $key ) {
			return;
		}
		$id = preg_match( '/^[a-z2-9]{6}$/', $key ) ? self::find( $key ) : 0;
		$to = home_url( '/' );
		if ( $id && 'publish' === get_post_status( $id ) && 'off' !== WBWQM_Records::get( $id, 'status' ) && 'wifi' !== WBWQM_Records::get( $id, 'kind' ) ) {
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
		if ( ! WBWQM_Kit::opt( 'count' ) || 'HEAD' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared only.
			return false;
		}
		if ( WBWQM_Kit::opt( 'staff' ) && is_user_logged_in() ) {
			return false;
		}
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return ! preg_match( '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|curl|wget/i', $agent );
	}

	private static function count( $id ) {
		$lock = 'scan' . $id;
		$got  = WBWQM_Kit::lock( $lock );
		$days = get_post_meta( $id, '_wbwqm_days', true );
		$days = is_array( $days ) ? $days : array();
		$day  = WBWQM_Kit::today();
		$days[ $day ] = ( isset( $days[ $day ] ) ? (int) $days[ $day ] : 0 ) + 1;
		ksort( $days );
		$days = array_slice( $days, -self::KEEP, null, true );
		update_post_meta( $id, '_wbwqm_days', $days );
		update_post_meta( $id, '_wbwqm_scans', (int) get_post_meta( $id, '_wbwqm_scans', true ) + 1 );
		update_post_meta( $id, '_wbwqm_last', time() );
		if ( $got ) {
			WBWQM_Kit::unlock( $lock );
		}
	}

	/** Scans of a code in the last $n days, today included. */
	private static function scans( $id, $n = 0 ) {
		if ( ! $n ) {
			return (int) get_post_meta( $id, '_wbwqm_scans', true );
		}
		$days = get_post_meta( $id, '_wbwqm_days', true );
		$from = gmdate( 'Y-m-d', strtotime( WBWQM_Kit::today() . ' -' . ( $n - 1 ) . ' days' ) );
		$sum  = 0;
		foreach ( is_array( $days ) ? $days : array() as $d => $c ) {
			$sum += $d >= $from ? (int) $c : 0;
		}
		return $sum;
	}

	/* ------------------------------------------------------------ welcome */

	/** Name of a table code, when the address names one. */
	private static function table() {
		$name = mb_substr( WBWQM_Kit::get( 'table' ), 0, 60 );
		if ( '' === $name ) {
			return '';
		}
		foreach ( self::codes() as $id ) {
			if ( 'wifi' !== WBWQM_Records::get( $id, 'kind' ) && 0 === strcasecmp( (string) WBWQM_Records::get( $id, 'name' ), $name ) ) {
				return (string) WBWQM_Records::get( $id, 'name' );
			}
		}
		return '';
	}

	private static function welcome_html() {
		$name = self::table();
		if ( '' === $name ) {
			return '';
		}
		$text = str_replace( '{table}', '%s', str_replace( '%', '%%', esc_html( WBWQM_Kit::opt( 'welcome_text' ) ) ) );
		$text = false === strpos( $text, '%s' ) ? $text . ' <b>%s</b>' : $text;
		return WBWQM_Kit::open( 'wbwqm-hello' ) . '<p class="wbwqm-welcome"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" d="M4 3v7a3 3 0 0 0 6 0V3M7 3v18M17 21V3c-2.5 1-4 4-4 8h4"/></svg><span>' . sprintf( $text, '<b>' . esc_html( $name ) . '</b>' ) . '</span></p>' . WBWQM_Kit::close();
	}

	public static function welcome_on_page( $content ) {
		if ( ! WBWQM_Kit::opt( 'welcome' ) || ! is_singular() || ! in_the_loop() || ! is_main_query() || '' === WBWQM_Kit::get( 'table' ) || false !== strpos( $content, 'wbwqm-welcome' ) || has_shortcode( $content, 'wbw_qr_welcome' ) ) {
			return $content;
		}
		$id = get_the_ID();
		if ( $id !== self::menu_page() && $id !== (int) WBWQM_Kit::opt( 'order_page' ) ) {
			return $content;
		}
		return self::welcome_html() . $content;
	}

	/* ------------------------------------------------------------ blocks */

	public static function shortcodes() {
		return array(
			'wbw_qr_code'    => array(
				'title'    => __( 'WBW QR Code', 'wbw-restaurant-qr-code-menu' ),
				'about'    => __( 'One of your QR codes, the address of this page or any address as a QR code.', 'wbw-restaurant-qr-code-menu' ),
				'icon'     => 'screenoptions',
				'words'    => array( 'qr', 'code', 'table' ),
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_qr_code code="Table 5"]', '[wbw_qr_code code="this" caption="Open this page on your phone" size="160"]', '[wbw_qr_code code="Wi-Fi"]' ),
				'atts'     => array(
					'code'    => array( __( 'Code', 'wbw-restaurant-qr-code-menu' ), __( 'Name of one of your codes, “this” for this page, or an address.', 'wbw-restaurant-qr-code-menu' ) ),
					'size'    => array( __( 'Size in pixels', 'wbw-restaurant-qr-code-menu' ), __( 'For example: 200', 'wbw-restaurant-qr-code-menu' ) ),
					'caption' => array( __( 'Text under the code', 'wbw-restaurant-qr-code-menu' ), __( 'Type none to hide it.', 'wbw-restaurant-qr-code-menu' ) ),
				),
			),
			'wbw_qr_welcome' => array(
				'title'    => __( 'WBW QR Welcome Line', 'wbw-restaurant-qr-code-menu' ),
				'about'    => __( 'The welcome line with the table name, for a guest who came with a table code.', 'wbw-restaurant-qr-code-menu' ),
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
				$c = strnatcasecmp( (string) WBWQM_Records::get( $a, 'area' ), (string) WBWQM_Records::get( $b, 'area' ) );
				return $c ? $c : strnatcasecmp( (string) WBWQM_Records::get( $a, 'name' ), (string) WBWQM_Records::get( $b, 'name' ) );
			}
		);
		return $ids;
	}

	public static function show( $atts ) {
		$a    = array_map( 'trim', array_map( 'strval', array_filter( (array) $atts, 'is_scalar' ) ) ) + array( 'code' => '', 'size' => '', 'caption' => '' );
		$size = max( 80, min( 1000, (int) $a['size'] ? (int) $a['size'] : 220 ) );
		$text = '';
		$name = '';
		$args = array( 'dark' => WBWQM_Kit::opt( 'dark' ), 'level' => WBWQM_Kit::opt( 'level' ), 'size' => $size );
		if ( '' === $a['code'] || 'this' === strtolower( $a['code'] ) ) {
			$text = is_singular() ? (string) get_permalink() : WBWQM_Kit::address();
			$name = __( 'Open this page on your phone', 'wbw-restaurant-qr-code-menu' );
		} elseif ( preg_match( '#^https?://#i', $a['code'] ) ) {
			$text = esc_url_raw( $a['code'] );
		} else {
			foreach ( self::codes() as $id ) {
				if ( 0 === strcasecmp( (string) WBWQM_Records::get( $id, 'name' ), $a['code'] ) ) {
					$text = self::payload( $id );
					$name = (string) WBWQM_Records::get( $id, 'name' );
					break;
				}
			}
		}
		$out = WBWQM_Kit::open( 'wbwqm-one-code' );
		/* translators: %s: name of the code */
		$args['label'] = sprintf( __( 'QR code: %s', 'wbw-restaurant-qr-code-menu' ), '' !== $name ? $name : $text );
		$svg = '' !== $text ? WBWQM_QR::svg( $text, $args ) : '';
		if ( '' === $svg ) {
			return $out . WBWQM_Kit::hint( __( 'This code was not found or the address is too long. Check the name of the code.', 'wbw-restaurant-qr-code-menu' ) ) . WBWQM_Kit::close();
		}
		$cap = 'none' === strtolower( $a['caption'] ) ? '' : ( '' !== $a['caption'] ? $a['caption'] : $name );
		return $out . '<figure class="wbwqm-qr" style="max-width:' . (int) $size . 'px">' . $svg . ( '' !== $cap ? '<figcaption>' . esc_html( $cap ) . '</figcaption>' : '' ) . '</figure>' . WBWQM_Kit::close();
	}

	public static function welcome() {
		$html = self::welcome_html();
		return '' !== $html ? $html : ( WBWQM_Kit::get( 'table' ) ? '' : WBWQM_Kit::hint( __( 'Guests who scan a table code see the welcome line here.', 'wbw-restaurant-qr-code-menu' ) ) );
	}

	/* ------------------------------------------------------------ dashboard */

	public static function admin_menu() {
		$base                  = 'edit.php?post_type=' . self::CODE;
		self::$hooks['print']  = add_submenu_page( $base, __( 'Print codes', 'wbw-restaurant-qr-code-menu' ), __( 'Print codes', 'wbw-restaurant-qr-code-menu' ), 'edit_others_posts', 'wbwqm-print', array( __CLASS__, 'print_page' ), 1 );
		self::$hooks['scans']  = add_submenu_page( $base, __( 'Scans', 'wbw-restaurant-qr-code-menu' ), __( 'Scans', 'wbw-restaurant-qr-code-menu' ), 'edit_others_posts', 'wbwqm-scans', array( __CLASS__, 'scans_page' ), 2 );
	}

	public static function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( in_array( $hook, self::$hooks, true ) || ( $screen && self::CODE === $screen->post_type ) ) {
			wp_enqueue_style( 'wbwqm-admin', WBWQM_URL . 'assets/admin.css', array(), WBWQM_VERSION );
			wp_enqueue_style( 'wbwqm-app' );
			wp_enqueue_script( 'wbwqm-app' );
			wp_localize_script( 'wbwqm-app', 'wbwqmQR', self::js_text() );
		}
	}

	public static function boxes( $post ) {
		add_meta_box( 'wbwqm-qr', __( 'Your QR code', 'wbw-restaurant-qr-code-menu' ), array( __CLASS__, 'code_box' ), self::CODE, 'side', 'high' );
	}

	public static function code_box( $post ) {
		if ( 'publish' !== $post->post_status ) {
			echo '<p>' . esc_html__( 'Publish the code to see it here.', 'wbw-restaurant-qr-code-menu' ) . '</p>';
			return;
		}
		$id = $post->ID;
		echo '<div class="wbwqm-box-qr">' . self::svg( $id ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made with escaped parts.
		if ( 'wifi' !== WBWQM_Records::get( $id, 'kind' ) ) {
			$short = WBWQM_Kit::opt( 'short' );
			echo '<p><label for="wbwqm-link">' . esc_html( $short ? __( 'Short link in the code', 'wbw-restaurant-qr-code-menu' ) : __( 'Address in the code', 'wbw-restaurant-qr-code-menu' ) ) . '</label><span class="wbwqm-copy"><input id="wbwqm-link" type="text" readonly value="' . esc_attr( self::payload( $id ) ) . '"> <button type="button" class="button" data-copy="wbwqm-link">' . esc_html__( 'Copy', 'wbw-restaurant-qr-code-menu' ) . '</button></span></p>';
			echo '<p class="description">' . esc_html__( 'Opens:', 'wbw-restaurant-qr-code-menu' ) . ' <a href="' . esc_url( self::target_url( $id ) ) . '" target="_blank" rel="noopener">' . esc_html( self::target_url( $id ) ) . '</a></p>';
			/* translators: 1: scans in total, 2: scans in the last 7 days */
			echo $short && WBWQM_Kit::opt( 'count' ) ? '<p>' . esc_html( sprintf( __( 'Scans: %1$s, last 7 days: %2$s', 'wbw-restaurant-qr-code-menu' ), number_format_i18n( self::scans( $id ) ), number_format_i18n( self::scans( $id, 7 ) ) ) ) . '</p>' : '';
		}
		echo '<p class="wbwqm-box-acts"><a class="button" href="' . esc_url( self::download_url( $id ) ) . '">' . esc_html__( 'Download SVG', 'wbw-restaurant-qr-code-menu' ) . '</a> <a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=' . self::CODE . '&page=wbwqm-print&ids[]=' . $id ) ) . '">' . esc_html__( 'Print this code', 'wbw-restaurant-qr-code-menu' ) . '</a></p>';
	}

	public static function column( $key, $id ) {
		if ( 'qr' === $key ) {
			return '<span class="wbwqm-mini">' . self::svg( $id, 56, false ) . '</span>';
		}
		if ( 'link' === $key ) {
			if ( 'wifi' === WBWQM_Records::get( $id, 'kind' ) ) {
				/* translators: %s: name of a Wi-Fi network */
				return esc_html( sprintf( __( 'Wi-Fi: %s', 'wbw-restaurant-qr-code-menu' ), WBWQM_Records::get( $id, 'ssid' ) ) );
			}
			$off = 'off' === WBWQM_Records::get( $id, 'status' );
			$to  = $off ? home_url( '/' ) : self::target_url( $id );
			return ( $off ? '<span class="wbwqm-state is-off">' . esc_html__( 'Not in use', 'wbw-restaurant-qr-code-menu' ) . '</span> ' : '' ) . '<a href="' . esc_url( $to ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://#', '', $to ) ) . '</a>';
		}
		if ( 'scans' === $key ) {
			if ( 'wifi' === WBWQM_Records::get( $id, 'kind' ) ) {
				return '—';
			}
			$last = (int) get_post_meta( $id, '_wbwqm_last', true );
			/* translators: %s: number of scans */
			return '<b>' . esc_html( number_format_i18n( self::scans( $id ) ) ) . '</b><br><small>' . esc_html( sprintf( __( '%s in 7 days', 'wbw-restaurant-qr-code-menu' ), number_format_i18n( self::scans( $id, 7 ) ) ) ) . ( $last ? '<br>' . esc_html( human_time_diff( $last ) ) . ' ' . esc_html__( 'ago', 'wbw-restaurant-qr-code-menu' ) : '' ) . '</small>';
		}
		return '';
	}

	public static function row_actions( $actions, $post ) {
		if ( self::CODE === $post->post_type && 'publish' === $post->post_status ) {
			$actions['wbwqm_print'] = '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . self::CODE . '&page=wbwqm-print&ids[]=' . $post->ID ) ) . '">' . esc_html__( 'Print', 'wbw-restaurant-qr-code-menu' ) . '</a>';
			$actions['wbwqm_svg']   = '<a href="' . esc_url( self::download_url( $post->ID ) ) . '">' . esc_html__( 'Download SVG', 'wbw-restaurant-qr-code-menu' ) . '</a>';
		}
		return $actions;
	}

	private static function download_url( $id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wbwqm_svg&id=' . $id ), 'wbwqm_svg_' . $id );
	}

	public static function download() {
		$id = absint( WBWQM_Kit::get( 'id' ) );
		if ( ! $id || self::CODE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( sanitize_key( WBWQM_Kit::get( '_wpnonce' ) ), 'wbwqm_svg_' . $id ) ) {
			wp_die( esc_html__( 'This link is too old. Go back and try again.', 'wbw-restaurant-qr-code-menu' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		$name = sanitize_file_name( 'qr-' . WBWQM_Records::get( $id, 'name' ) . '.svg' );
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
		return isset( $_GET['wbwqm_go'] ) ? mb_substr( WBWQM_Kit::get( 'c_' . $key ), 0, 120 ) : (string) WBWQM_Kit::opt( $key );
	}

	public static function print_page() {
		$all   = self::codes();
		$ids   = self::chosen();
		$ids   = $ids ? $ids : $all;
		$per   = (string) WBWQM_Kit::get( 'c_per' );
		$per   = isset( self::sizes()[ $per ] ) ? $per : (string) WBWQM_Kit::opt( 'per_page' );
		$brand = self::card_opt( 'brand' );
		$brand = '' !== $brand ? $brand : get_bloginfo( 'name' );
		$base  = admin_url( 'edit.php' );
		echo '<div class="wrap wbwqm-print-wrap"><h1 class="wp-heading-inline">' . esc_html__( 'Print codes', 'wbw-restaurant-qr-code-menu' ) . '</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::CODE ) ) . '">' . esc_html__( 'Add QR code', 'wbw-restaurant-qr-code-menu' ) . '</a><hr class="wp-header-end">';
		if ( ! $all ) {
			echo '<p class="wbwqm-empty">' . esc_html__( 'You have no QR codes yet. Add one for each table, for example Table 1, Table 2 and Terrace 1.', 'wbw-restaurant-qr-code-menu' ) . '</p></div>';
			return;
		}
		echo '<form method="get" action="' . esc_url( $base ) . '" class="wbwqm-print-form"><input type="hidden" name="post_type" value="' . esc_attr( self::CODE ) . '"><input type="hidden" name="page" value="wbwqm-print"><input type="hidden" name="wbwqm_go" value="1">';
		echo '<fieldset class="wbwqm-pick" data-codes><legend>' . esc_html__( 'Codes', 'wbw-restaurant-qr-code-menu' ) . ' <button type="button" class="button-link" data-all>' . esc_html__( 'All', 'wbw-restaurant-qr-code-menu' ) . '</button> · <button type="button" class="button-link" data-none>' . esc_html__( 'None', 'wbw-restaurant-qr-code-menu' ) . '</button></legend>';
		$area = null;
		foreach ( $all as $id ) {
			$here = (string) WBWQM_Records::get( $id, 'area' );
			if ( $here !== $area ) {
				echo null !== $area ? '</div>' : '';
				echo '<div class="wbwqm-pick-area"><b>' . esc_html( '' !== $here ? $here : __( 'Without an area', 'wbw-restaurant-qr-code-menu' ) ) . '</b>';
				$area = $here;
			}
			echo '<label><input type="checkbox" name="ids[]" value="' . (int) $id . '"' . checked( in_array( $id, $ids, true ), true, false ) . '> ' . esc_html( WBWQM_Records::get( $id, 'name' ) ) . '</label>';
		}
		echo '</div></fieldset><div class="wbwqm-print-opts">';
		$field = static function ( $key, $label, $value ) {
			echo '<p><label for="wbwqm-c-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label><input type="text" id="wbwqm-c-' . esc_attr( $key ) . '" name="c_' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" maxlength="120"></p>';
		};
		$field( 'brand', __( 'Name on the cards', 'wbw-restaurant-qr-code-menu' ), $brand );
		$field( 'heading', __( 'Heading', 'wbw-restaurant-qr-code-menu' ), self::card_opt( 'heading' ) );
		$field( 'line', __( 'Line under the code', 'wbw-restaurant-qr-code-menu' ), self::card_opt( 'line' ) );
		$field( 'foot', __( 'Small line at the bottom', 'wbw-restaurant-qr-code-menu' ), self::card_opt( 'foot' ) );
		echo '<p><label for="wbwqm-c-per">' . esc_html__( 'Cards on one A4 sheet', 'wbw-restaurant-qr-code-menu' ) . '</label><select id="wbwqm-c-per" name="c_per">';
		foreach ( self::sizes() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $per, (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p><p class="wbwqm-print-btns"><button type="submit" class="button">' . esc_html__( 'Show the sheets', 'wbw-restaurant-qr-code-menu' ) . '</button> <button type="button" class="button button-primary" data-print>' . esc_html__( 'Print', 'wbw-restaurant-qr-code-menu' ) . '</button></p>';
		/* translators: 1: number of codes, 2: number of sheets */
		echo '<p class="description">' . esc_html( sprintf( __( '%1$s codes on %2$s sheets. In the print window, choose A4 and 100%% size.', 'wbw-restaurant-qr-code-menu' ), number_format_i18n( count( $ids ) ), number_format_i18n( (int) ceil( count( $ids ) / (int) $per ) ) ) ) . '</p></div></form>';
		echo '<div class="wbwqm-sheets is-' . esc_attr( $per ) . '" style="--wbwqm-accent:' . esc_attr( WBWQM_Kit::opt( 'accent' ) ? WBWQM_Kit::opt( 'accent' ) : '#0f766e' ) . '">';
		foreach ( array_chunk( $ids, (int) $per ) as $page ) {
			echo '<div class="wbwqm-sheet">';
			foreach ( $page as $id ) {
				echo self::card( $id, $brand ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in card().
			}
			echo '</div>';
		}
		echo '</div></div>';
	}

	private static function card( $id, $brand ) {
		$wifi = 'wifi' === WBWQM_Records::get( $id, 'kind' );
		$own  = (string) WBWQM_Records::get( $id, 'heading' );
		$head = '' !== $own ? $own : ( $wifi ? __( 'Free Wi-Fi', 'wbw-restaurant-qr-code-menu' ) : self::card_opt( 'heading' ) );
		$line = $wifi ? __( 'Scan the code to join the network.', 'wbw-restaurant-qr-code-menu' ) : self::card_opt( 'line' );
		$foot = self::card_opt( 'foot' );
		$out  = '<div class="wbwqm-card">' . ( '' !== $brand ? '<p class="wbwqm-brand">' . esc_html( $brand ) . '</p>' : '' );
		$out .= '' !== $head ? '<p class="wbwqm-head">' . esc_html( $head ) . '</p>' : '';
		$out .= '<div class="wbwqm-code">' . self::svg( $id ) . '</div>';
		$out .= '<p class="wbwqm-name">' . esc_html( $wifi ? WBWQM_Records::get( $id, 'ssid' ) : WBWQM_Records::get( $id, 'name' ) ) . '</p>';
		$out .= '' !== $line ? '<p class="wbwqm-line">' . esc_html( $line ) . '</p>' : '';
		return $out . ( '' !== $foot ? '<p class="wbwqm-foot">' . esc_html( $foot ) . '</p>' : '' ) . '</div>';
	}

	public static function scans_page() {
		$ids   = array_values(
			array_filter(
				self::codes(),
				static function ( $id ) {
					return 'wifi' !== WBWQM_Records::get( $id, 'kind' );
				}
			)
		);
		$today = WBWQM_Kit::today();
		$chart = array();
		for ( $i = 29; $i >= 0; $i-- ) {
			$chart[ gmdate( 'Y-m-d', strtotime( $today . ' -' . $i . ' days' ) ) ] = 0;
		}
		$rows = array();
		foreach ( $ids as $id ) {
			$days = get_post_meta( $id, '_wbwqm_days', true );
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
		echo '<div class="wrap wbwqm-scans-wrap"><h1>' . esc_html__( 'Scans', 'wbw-restaurant-qr-code-menu' ) . '</h1>';
		if ( ! WBWQM_Kit::opt( 'count' ) || ! WBWQM_Kit::opt( 'short' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Scans are not counted now. Turn on short links and counting under QR Code Menu → Settings.', 'wbw-restaurant-qr-code-menu' ) . '</p></div>';
		}
		$tiles = array(
			array( $chart[ $today ], __( 'today', 'wbw-restaurant-qr-code-menu' ) ),
			array( $sum( 1 ), __( 'last 7 days', 'wbw-restaurant-qr-code-menu' ) ),
			array( $sum( 2 ), __( 'last 30 days', 'wbw-restaurant-qr-code-menu' ) ),
			array( $sum( 3 ), __( 'since the start', 'wbw-restaurant-qr-code-menu' ) ),
		);
		echo '<div class="wbwqm-tiles">';
		foreach ( $tiles as $t ) {
			echo '<div class="wbwqm-tile"><b>' . esc_html( number_format_i18n( $t[0] ) ) . '</b><span>' . esc_html( $t[1] ) . '</span></div>';
		}
		echo '</div>';
		$top = max( 1, max( $chart ) );
		echo '<figure class="wbwqm-chart"><figcaption>' . esc_html__( 'Scans in the last 30 days', 'wbw-restaurant-qr-code-menu' ) . '</figcaption><ol role="list">';
		foreach ( $chart as $d => $c ) {
			/* translators: 1: date, 2: number of scans */
			$label = sprintf( __( '%1$s: %2$s scans', 'wbw-restaurant-qr-code-menu' ), WBWQM_Kit::day( $d ), number_format_i18n( $c ) );
			echo '<li title="' . esc_attr( $label ) . '"><span style="height:' . esc_attr( round( 100 * $c / $top, 1 ) ) . '%"></span><em class="screen-reader-text">' . esc_html( $label ) . '</em></li>';
		}
		echo '</ol><p class="wbwqm-chart-ends"><span>' . esc_html( WBWQM_Kit::day( key( $chart ) ) ) . '</span><span>' . esc_html__( 'Today', 'wbw-restaurant-qr-code-menu' ) . '</span></p></figure>';
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No codes yet.', 'wbw-restaurant-qr-code-menu' ) . '</p></div>';
			return;
		}
		echo '<table class="widefat striped wbwqm-scan-table"><thead><tr><th>' . esc_html__( 'Code', 'wbw-restaurant-qr-code-menu' ) . '</th><th>' . esc_html__( 'Area', 'wbw-restaurant-qr-code-menu' ) . '</th><th class="num">' . esc_html__( '7 days', 'wbw-restaurant-qr-code-menu' ) . '</th><th class="num">' . esc_html__( '30 days', 'wbw-restaurant-qr-code-menu' ) . '</th><th class="num">' . esc_html__( 'In total', 'wbw-restaurant-qr-code-menu' ) . '</th><th>' . esc_html__( 'Last scan', 'wbw-restaurant-qr-code-menu' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$last = (int) get_post_meta( $r[0], '_wbwqm_last', true );
			echo '<tr><td><a href="' . esc_url( get_edit_post_link( $r[0] ) ) . '">' . esc_html( WBWQM_Records::get( $r[0], 'name' ) ) . '</a></td><td>' . esc_html( WBWQM_Records::get( $r[0], 'area' ) ) . '</td><td class="num">' . esc_html( number_format_i18n( $r[1] ) ) . '</td><td class="num">' . esc_html( number_format_i18n( $r[2] ) ) . '</td><td class="num"><b>' . esc_html( number_format_i18n( $r[3] ) ) . '</b></td><td>' . esc_html( $last ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $last ) : '—' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		$ids = self::codes();
		if ( $ids ) {
			return self::show( array( 'code' => WBWQM_Records::get( $ids[0], 'name' ), 'size' => '200' ) );
		}
		return WBWQM_Kit::open( 'wbwqm-one-code' ) . '<figure class="wbwqm-qr" style="max-width:200px">' . WBWQM_QR::svg( home_url( '/' ), array( 'dark' => WBWQM_Kit::opt( 'dark' ), 'size' => 200 ) ) . '<figcaption>' . esc_html__( 'Table 1', 'wbw-restaurant-qr-code-menu' ) . '</figcaption></figure>' . WBWQM_Kit::close();
	}

	public static function steps() {
		return array(
			array( __( 'Show your menu on a page', 'wbw-restaurant-qr-code-menu' ), __( 'For example with WBW Restaurant Menu. Choose that page on the Codes tab, or let the plugin find it.', 'wbw-restaurant-qr-code-menu' ) ),
			array( __( 'Add a code for each table', 'wbw-restaurant-qr-code-menu' ), __( 'QR Code Menu → Add QR code. Type the name, for example Table 1, and the area. Or fill in the CSV template under Import / Export.', 'wbw-restaurant-qr-code-menu' ) ),
			array( __( 'Print them all', 'wbw-restaurant-qr-code-menu' ), __( 'QR Code Menu → Print codes. Choose the codes and how many cards go on one A4 sheet, then click Print.', 'wbw-restaurant-qr-code-menu' ) ),
			array( __( 'Scan to test', 'wbw-restaurant-qr-code-menu' ), __( 'Scan a card with your phone. The menu opens with a welcome line for that table.', 'wbw-restaurant-qr-code-menu' ) ),
			array( __( 'Wi-Fi for guests', 'wbw-restaurant-qr-code-menu' ), __( 'Add a code with the kind Wi-Fi login, type the name and password of your guest network and print it.', 'wbw-restaurant-qr-code-menu' ) ),
			array( __( 'See what is used', 'wbw-restaurant-qr-code-menu' ), __( 'QR Code Menu → Scans shows how often each code was scanned. Change where a code leads at any time: the printed card stays the same.', 'wbw-restaurant-qr-code-menu' ) ),
		);
	}
}
