<?php
/**
 * Settings, the contact channels for the page being viewed, office hours,
 * "Call me back" requests and click counts.
 *
 * @package WBWContactButtons
 */

defined( 'ABSPATH' ) || exit;

class WBWCB_Core {

	const OPTION    = 'wbwcb_settings';
	const CALLBACKS = 'wbwcb_callbacks';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
		add_action( 'wp_ajax_wbwcb_click', array( __CLASS__, 'ajax_click' ) );
		add_action( 'wp_ajax_nopriv_wbwcb_click', array( __CLASS__, 'ajax_click' ) );
		add_action( 'wp_ajax_wbwcb_callback', array( __CLASS__, 'ajax_callback' ) );
		add_action( 'wp_ajax_nopriv_wbwcb_callback', array( __CLASS__, 'ajax_callback' ) );
	}

	/* ------------------------------------------------------------ settings */

	/** The channels, in the order they are shown: key => [label, icon colour]. */
	public static function channels() {
		return array(
			'whatsapp'  => array( __( 'WhatsApp', 'wbw-contact-buttons' ), '#25d366' ),
			'call'      => array( __( 'Call', 'wbw-contact-buttons' ), '#2563eb' ),
			'sms'       => array( __( 'SMS', 'wbw-contact-buttons' ), '#7c3aed' ),
			'email'     => array( __( 'Email', 'wbw-contact-buttons' ), '#ea580c' ),
			'messenger' => array( __( 'Messenger', 'wbw-contact-buttons' ), '#0866ff' ),
			'telegram'  => array( __( 'Telegram', 'wbw-contact-buttons' ), '#229ed9' ),
			'callback'  => array( __( 'Call me back', 'wbw-contact-buttons' ), '#0e7c66' ),
		);
	}

	public static function defaults() {
		return array(
			'on'            => array( 'whatsapp' => 1, 'call' => 1, 'sms' => 0, 'email' => 1, 'messenger' => 0, 'telegram' => 0, 'callback' => 1 ),
			'whatsapp'      => '',
			'phone'         => '',
			'email'         => get_option( 'admin_email' ),
			'messenger'     => '',
			'telegram'      => '',
			'wa_text'       => __( 'Hello! I found you on {site}. I have a question.', 'wbw-contact-buttons' ),
			'wa_property'   => __( 'Hello! I am interested in {title} ({code}): {url}', 'wbw-contact-buttons' ),
			'use_agent'     => 1,
			'title'         => __( 'Talk to us', 'wbw-contact-buttons' ),
			'subtitle'      => __( 'We usually reply within minutes.', 'wbw-contact-buttons' ),
			'greeting'      => __( 'Hi! 👋 Looking for a home? Ask us anything.', 'wbw-contact-buttons' ),
			'greet_after'   => 6,
			'position'      => 'right',
			'offset'        => 20,
			'mobile'        => 'bar', // bar | float | hide.
			'bar_items'     => array( 'call', 'whatsapp', 'callback' ),
			'accent'        => '#0e7c66',
			'size'          => 60,
			'pulse'         => 1,
			'show_on'       => 'all', // all | property | pages.
			'pages'         => '',
			'hide_pages'    => '',
			'hours_on'      => 0,
			'days'          => array( 0, 1, 2, 3, 4, 6 ),
			'from'          => '09:00',
			'to'            => '18:00',
			'closed_note'   => __( 'We are closed now. Leave your number and we will call you back.', 'wbw-contact-buttons' ),
			'cb_notify'     => 1,
			'cb_to'         => '',
			'track'         => 1,
		);
	}

	public static function options() {
		$o = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		$o['on'] = wp_parse_args( (array) $o['on'], self::defaults()['on'] );
		return $o;
	}

	/* ------------------------------------------------------------ clicks table */

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wbwcb_clicks';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::table();
		dbDelta(
			"CREATE TABLE $t (
			day date NOT NULL,
			channel varchar(20) NOT NULL,
			property_id bigint(20) unsigned NOT NULL DEFAULT 0,
			clicks int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (day,channel,property_id)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'wbwcb_db_version', '1' );
	}

	public static function maybe_install() {
		if ( '1' !== get_option( 'wbwcb_db_version' ) ) {
			self::install();
		}
	}

	public static function count_click( $channel, $property_id ) {
		global $wpdb;
		$t   = self::table();
		$day = wp_date( 'Y-m-d' );
		$n   = $wpdb->query( $wpdb->prepare( "UPDATE $t SET clicks = clicks + 1 WHERE day = %s AND channel = %s AND property_id = %d", $day, $channel, $property_id ) ); // phpcs:ignore WordPress.DB
		if ( ! $n ) {
			$wpdb->insert( $t, array( 'day' => $day, 'channel' => $channel, 'property_id' => $property_id, 'clicks' => 1 ) ); // phpcs:ignore WordPress.DB
		}
	}

	/** Clicks per channel and the most-asked-about properties for the last $days days. */
	public static function stats( $days = 30 ) {
		global $wpdb;
		$t    = self::table();
		$from = wp_date( 'Y-m-d', time() - ( $days - 1 ) * DAY_IN_SECONDS );
		$by   = $wpdb->get_results( $wpdb->prepare( "SELECT channel, SUM(clicks) AS n FROM $t WHERE day >= %s GROUP BY channel ORDER BY n DESC", $from ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$top  = $wpdb->get_results( $wpdb->prepare( "SELECT property_id, SUM(clicks) AS n FROM $t WHERE day >= %s AND property_id > 0 GROUP BY property_id ORDER BY n DESC LIMIT 10", $from ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$daily = $wpdb->get_results( $wpdb->prepare( "SELECT day, SUM(clicks) AS n FROM $t WHERE day >= %s GROUP BY day", $from ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$days_out = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$days_out[ wp_date( 'Y-m-d', time() - $i * DAY_IN_SECONDS ) ] = 0;
		}
		foreach ( (array) $daily as $r ) {
			if ( isset( $days_out[ $r['day'] ] ) ) {
				$days_out[ $r['day'] ] = (int) $r['n'];
			}
		}
		return array( 'channels' => wp_list_pluck( (array) $by, 'n', 'channel' ), 'top' => (array) $top, 'daily' => $days_out );
	}

	/* ------------------------------------------------------------ where and when */

	private static function ids( $csv ) {
		return array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) $csv ) ) );
	}

	public static function show_here() {
		if ( is_admin() || is_feed() || is_embed() ) {
			return false;
		}
		$o  = self::options();
		$id = get_queried_object_id();
		if ( $id && in_array( $id, self::ids( $o['hide_pages'] ), true ) ) {
			return false;
		}
		if ( 'property' === $o['show_on'] ) {
			$ok = is_singular( 'wbw_property' ) || is_post_type_archive( 'wbw_property' ) || is_tax( get_object_taxonomies( 'wbw_property' ) );
		} elseif ( 'pages' === $o['show_on'] ) {
			$ok = $id && in_array( $id, self::ids( $o['pages'] ), true );
		} else {
			$ok = true;
		}
		return (bool) apply_filters( 'wbwcb_show', $ok );
	}

	/** Is the office open now? (Always "open" when office hours are off.) */
	public static function is_open() {
		$o = self::options();
		if ( ! $o['hours_on'] ) {
			return true;
		}
		$now = (int) wp_date( 'Hi' );
		$day = (int) wp_date( 'w' );
		$f   = (int) str_replace( ':', '', $o['from'] );
		$t   = (int) str_replace( ':', '', $o['to'] );
		return in_array( $day, array_map( 'intval', (array) $o['days'] ), true ) && ( $f <= $t ? ( $now >= $f && $now < $t ) : ( $now >= $f || $now < $t ) );
	}

	/* ------------------------------------------------------------ channels for this page */

	public static function digits( $phone ) {
		return preg_replace( '/\D+/', '', (string) $phone );
	}

	/**
	 * Contact details for the current page: on a property page the property's
	 * agent (if they have the detail), else the site's own.
	 */
	public static function context( $property_id = 0 ) {
		$o   = self::options();
		$pid = $property_id ? (int) $property_id : ( is_singular( 'wbw_property' ) ? get_queried_object_id() : 0 );
		$c   = array(
			'property' => $pid,
			'name'     => get_bloginfo( 'name' ),
			'photo'    => has_site_icon() ? get_site_icon_url( 96 ) : '',
			'whatsapp' => $o['whatsapp'] ? $o['whatsapp'] : $o['phone'],
			'phone'    => $o['phone'],
			'email'    => $o['email'],
			'title'    => '',
			'code'     => '',
			'url'      => '',
			'agent'    => false,
		);
		if ( $pid && class_exists( 'WBWPM_Data' ) ) {
			$d          = class_exists( 'WBWPM_Data' ) ? WBWPM_Data::get( $pid ) : array();
			$c['title'] = get_the_title( $pid );
			$c['code']  = (string) ( $d['code'] ?? '' );
			$c['url']   = get_permalink( $pid );
			if ( $o['use_agent'] && ! empty( $d['agent_name'] ) && ( ! empty( $d['agent_phone'] ) || ! empty( $d['agent_whatsapp'] ) || ! empty( $d['agent_email'] ) ) ) {
				$c['agent'] = true;
				$c['name']  = $d['agent_name'];
				$c['photo'] = ! empty( $d['agent_photo'] ) ? wp_get_attachment_image_url( (int) $d['agent_photo'], 'thumbnail' ) : $c['photo'];
				$c['phone'] = ! empty( $d['agent_phone'] ) ? $d['agent_phone'] : $c['phone'];
				$c['whatsapp'] = ! empty( $d['agent_whatsapp'] ) ? $d['agent_whatsapp'] : ( ! empty( $d['agent_phone'] ) ? $d['agent_phone'] : $c['whatsapp'] );
				$c['email'] = ! empty( $d['agent_email'] ) ? $d['agent_email'] : $c['email'];
			}
		} elseif ( $pid ) {
			$c['title'] = get_the_title( $pid );
			$c['url']   = get_permalink( $pid );
		}
		return apply_filters( 'wbwcb_context', $c, $pid );
	}

	/** The buttons to show: key => [label, href, colour, note]. */
	public static function links( $c ) {
		$o    = self::options();
		$open = self::is_open();
		$text = $c['property'] ? $o['wa_property'] : $o['wa_text'];
		$text = strtr( $text, array( '{site}' => get_bloginfo( 'name' ), '{title}' => $c['title'], '{code}' => $c['code'] ? $c['code'] : ( $c['property'] ? '#' . $c['property'] : '' ), '{url}' => $c['url'] ) );
		$text = trim( preg_replace( '/\s*\(\s*\)/', '', $text ) );
		$out  = array();
		$ch   = self::channels();
		foreach ( $ch as $k => $def ) {
			if ( empty( $o['on'][ $k ] ) ) {
				continue;
			}
			$href = '';
			$note = '';
			switch ( $k ) {
				case 'whatsapp':
					$href = self::digits( $c['whatsapp'] ) ? 'https://wa.me/' . self::digits( $c['whatsapp'] ) . '?text=' . rawurlencode( $text ) : '';
					$note = __( 'Chat now', 'wbw-contact-buttons' );
					break;
				case 'call':
					// Outside office hours "Call" is hidden; "Call me back" stays.
					$href = $open && self::digits( $c['phone'] ) ? 'tel:' . preg_replace( '/[^\d+]/', '', $c['phone'] ) : '';
					$note = $c['phone'];
					break;
				case 'sms':
					$href = self::digits( $c['phone'] ) ? 'sms:' . preg_replace( '/[^\d+]/', '', $c['phone'] ) . '?body=' . rawurlencode( $text ) : '';
					$note = __( 'Send a text', 'wbw-contact-buttons' );
					break;
				case 'email':
					$subject = $c['title'] ? $c['title'] . ( $c['code'] ? ' (' . $c['code'] . ')' : '' ) : get_bloginfo( 'name' );
					$href    = is_email( $c['email'] ) ? 'mailto:' . antispambot( $c['email'] ) . '?subject=' . rawurlencode( $subject ) . '&body=' . rawurlencode( $text ) : '';
					$note    = antispambot( $c['email'] );
					break;
				case 'messenger':
					$href = $o['messenger'] ? 'https://m.me/' . rawurlencode( ltrim( preg_replace( '#^https?://(www\.)?(m\.me|facebook\.com|fb\.com)/#i', '', $o['messenger'] ), '/' ) ) : '';
					$note = __( 'Facebook Messenger', 'wbw-contact-buttons' );
					break;
				case 'telegram':
					$href = $o['telegram'] ? 'https://t.me/' . rawurlencode( ltrim( preg_replace( '#^https?://t\.me/#i', '', $o['telegram'] ), '@/' ) ) : '';
					$note = __( 'Telegram chat', 'wbw-contact-buttons' );
					break;
				case 'callback':
					$href = '#wbwcb-callback';
					$note = __( 'Leave your number', 'wbw-contact-buttons' );
					break;
			}
			if ( $href ) {
				$out[ $k ] = array( $def[0], $href, $def[1], $note );
			}
		}
		return apply_filters( 'wbwcb_links', $out, $c );
	}

	/* ------------------------------------------------------------ ajax */

	public static function ajax_click() {
		$o = self::options();
		$k = isset( $_POST['channel'] ) ? sanitize_key( $_POST['channel'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- anonymous counter.
		if ( $o['track'] && isset( self::channels()[ $k ] ) ) {
			$pid = isset( $_POST['property'] ) ? absint( $_POST['property'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			if ( $pid && ! get_post( $pid ) ) {
				$pid = 0;
			}
			// One count per visitor, channel and property every 30 minutes.
			$key = 'wbwcb_' . md5( ( $_SERVER['REMOTE_ADDR'] ?? '' ) . $k . $pid ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( ! get_transient( $key ) ) {
				set_transient( $key, 1, 30 * MINUTE_IN_SECONDS );
				self::count_click( $k, $pid );
				if ( $pid ) {
					update_post_meta( $pid, '_wbwcb_clicks', (int) get_post_meta( $pid, '_wbwcb_clicks', true ) + 1 );
				}
			}
		}
		wp_send_json_success();
	}

	public static function ajax_callback() {
		check_ajax_referer( 'wbwcb', 'nonce' );
		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$when  = isset( $_POST['when'] ) ? sanitize_text_field( wp_unslash( $_POST['when'] ) ) : '';
		$pid   = isset( $_POST['property'] ) ? absint( $_POST['property'] ) : 0;
		if ( ! empty( $_POST['website'] ) || ( isset( $_POST['t'] ) && time() - (int) $_POST['t'] < 3 ) ) {
			wp_send_json_success( array( 'message' => __( 'Thank you! We will call you soon.', 'wbw-contact-buttons' ) ) ); // Looks like a robot: pretend it worked.
		}
		if ( '' === $name || strlen( self::digits( $phone ) ) < 6 ) {
			wp_send_json_error( array( 'message' => __( 'Please enter your name and phone number.', 'wbw-contact-buttons' ) ) );
		}
		$ip  = 'wbwcb_cb_' . md5( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$hits = (int) get_transient( $ip );
		if ( $hits >= 4 ) {
			wp_send_json_error( array( 'message' => __( 'We already have your request. We will call you soon.', 'wbw-contact-buttons' ) ) );
		}
		set_transient( $ip, $hits + 1, HOUR_IN_SECONDS );
		$pid = $pid && 'publish' === get_post_status( $pid ) ? $pid : 0;
		$msg = __( 'Please call me back.', 'wbw-contact-buttons' ) . ( $when ? ' ' . sprintf( /* translators: %s: time */ __( 'Best time: %s.', 'wbw-contact-buttons' ), $when ) : '' );
		$row = array( 'time' => time(), 'name' => $name, 'phone' => $phone, 'when' => $when, 'property' => $pid, 'done' => 0 );
		$all = (array) get_option( self::CALLBACKS, array() );
		array_unshift( $all, $row );
		update_option( self::CALLBACKS, array_slice( $all, 0, 200 ), false );
		if ( class_exists( 'WBWIQ_Core' ) ) {
			WBWIQ_Core::create( array( 'name' => $name, 'phone' => $phone, 'message' => $msg, 'type' => 'other', 'property_id' => $pid, 'source' => 'other', 'extra' => __( 'Call-back request from WBW Contact Buttons.', 'wbw-contact-buttons' ) ), ! self::options()['cb_notify'], false ); // One email is enough: ours, below, when it is on.
		}
		$o = self::options();
		if ( $o['cb_notify'] ) {
			$to = is_email( $o['cb_to'] ) ? $o['cb_to'] : get_option( 'admin_email' );
			$c  = self::context( $pid );
			if ( $c['agent'] && is_email( $c['email'] ) ) {
				$to = array( $to, $c['email'] );
			}
			/* translators: %s: name */
			$subject = sprintf( __( 'Call-back request from %s', 'wbw-contact-buttons' ), $name );
			$body    = sprintf( "%s\n\n%s: %s\n%s: %s\n%s: %s\n%s", $msg, __( 'Name', 'wbw-contact-buttons' ), $name, __( 'Phone', 'wbw-contact-buttons' ), $phone, __( 'Best time', 'wbw-contact-buttons' ), $when ? $when : '—', $pid ? get_the_title( $pid ) . ' – ' . get_permalink( $pid ) : '' );
			wp_mail( $to, $subject, $body );
		}
		do_action( 'wbwcb_callback', $row );
		wp_send_json_success( array( 'message' => __( 'Thank you! We will call you soon.', 'wbw-contact-buttons' ) ) );
	}
}
