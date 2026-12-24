<?php
/**
 * Bookings: storage, opening hours and agent availability, free time slots,
 * status changes, emails, reminders and the manage-your-booking page.
 *
 * @package WBWPropertyBooking
 */

defined( 'ABSPATH' ) || exit;

class WBWBK_Core {

	const CPT    = 'wbw_booking';
	const OPTION = 'wbwbk_settings';
	const P      = '_wbwbk_';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wbwbk_reminders', array( __CLASS__, 'send_reminders' ) );
		add_action( 'init', array( __CLASS__, 'ensure_cron' ), 20 );
	}

	public static function ensure_cron() {
		if ( ! wp_next_scheduled( 'wbwbk_reminders' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'wbwbk_reminders' );
		}
	}

	public static function defaults() {
		return array(
			'days'          => array( 0, 1, 2, 3, 4, 6 ),
			'start'         => '10:00',
			'end'           => '18:00',
			'slot'          => 30,
			'buffer'        => 0,
			'notice'        => 3,
			'window'        => 30,
			'per_slot'      => 1,
			'holidays'      => '',
			'auto_confirm'  => 0,
			'button'        => __( 'Book a viewing', 'wbw-property-booking' ),
			'title'         => __( 'Book a viewing', 'wbw-property-booking' ),
			'success'       => __( 'Thank you! Your viewing request is in. We have emailed you the details.', 'wbw-property-booking' ),
			'on_property'   => 1,
			'ask_email'     => 1,
			'accent'        => '#0e7c66',
			'notify_admin'  => 1,
			'admin_emails'  => '',
			'notify_agent'  => 1,
			'reminder'      => 24,
			'manage_page'   => 0,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		$o['days'] = array_values( array_intersect( array_map( 'intval', (array) $o['days'] ), range( 0, 6 ) ) );
		return $o;
	}

	public static function statuses() {
		return array(
			'wbwbk_pending'   => __( 'Waiting for confirmation', 'wbw-property-booking' ),
			'wbwbk_confirmed' => __( 'Confirmed', 'wbw-property-booking' ),
			'wbwbk_completed' => __( 'Completed', 'wbw-property-booking' ),
			'wbwbk_cancelled' => __( 'Cancelled', 'wbw-property-booking' ),
		);
	}

	public static function short_status( $s ) {
		$m = array(
			'wbwbk_pending'   => __( 'Pending', 'wbw-property-booking' ),
			'wbwbk_confirmed' => __( 'Confirmed', 'wbw-property-booking' ),
			'wbwbk_completed' => __( 'Completed', 'wbw-property-booking' ),
			'wbwbk_cancelled' => __( 'Cancelled', 'wbw-property-booking' ),
		);
		return $m[ $s ] ?? $s;
	}

	public static function register() {
		$parent = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property' : true;
		register_post_type(
			self::CPT,
			array(
				'labels'             => array(
					'name'               => __( 'Viewings', 'wbw-property-booking' ),
					'singular_name'      => __( 'Viewing', 'wbw-property-booking' ),
					'menu_name'          => __( 'Viewings', 'wbw-property-booking' ),
					'all_items'          => __( 'Viewings', 'wbw-property-booking' ),
					'add_new'            => __( 'Add Viewing', 'wbw-property-booking' ),
					'add_new_item'       => __( 'Add Viewing', 'wbw-property-booking' ),
					'edit_item'          => __( 'Viewing', 'wbw-property-booking' ),
					'search_items'       => __( 'Search viewings', 'wbw-property-booking' ),
					'not_found'          => __( 'No viewings yet. They appear here as soon as a visitor books one.', 'wbw-property-booking' ),
					'not_found_in_trash' => __( 'No viewings in the trash.', 'wbw-property-booking' ),
				),
				'public'             => false,
				'show_ui'            => true,
				'show_in_menu'       => $parent,
				'show_in_rest'       => false,
				'publicly_queryable' => false,
				'exclude_from_search' => true,
				'supports'           => array( 'title' ),
				'capability_type'    => 'post',
				'map_meta_cap'       => true,
				'rewrite'            => false,
				'query_var'          => false,
			)
		);
		foreach ( self::statuses() as $key => $label ) {
			$short = self::short_status( $key );
			register_post_status(
				$key,
				array(
					'label'                     => $short,
					'public'                    => false,
					'protected'                 => true,
					'exclude_from_search'       => true,
					'show_in_admin_all_list'    => 'wbwbk_cancelled' !== $key,
					'show_in_admin_status_list' => true,
					'label_count'               => array(
						'singular' => $short . ' <span class="count">(%s)</span>',
						'plural'   => $short . ' <span class="count">(%s)</span>',
						'context'  => null,
						'domain'   => null,
					),
				)
			);
		}
	}

	/* ------------------------------------------------------------ availability */

	public static function day_names() {
		global $wp_locale;
		$out = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$out[ $i ] = $wp_locale->get_weekday( $i );
		}
		return $out;
	}

	private static function dates_list( $text ) {
		preg_match_all( '/\d{4}-\d{2}-\d{2}/', (string) $text, $m );
		return array_values( array_unique( $m[0] ) );
	}

	public static function property_agent( $property_id ) {
		$a = absint( get_post_meta( $property_id, '_wbw_agent_id', true ) );
		return ( $a && 'wbw_agent' === get_post_type( $a ) ) ? $a : 0;
	}

	/** Opening days, hours and days off for an agent (their own hours, or the site's). */
	public static function schedule( $agent_id = 0 ) {
		$o   = self::options();
		$sch = array(
			'days'  => $o['days'],
			'start' => $o['start'],
			'end'   => $o['end'],
			'off'   => self::dates_list( $o['holidays'] ),
		);
		if ( $agent_id ) {
			if ( get_post_meta( $agent_id, self::P . 'own', true ) ) {
				$days         = get_post_meta( $agent_id, self::P . 'days', true );
				$sch['days']  = is_array( $days ) ? array_map( 'intval', $days ) : $sch['days'];
				$sch['start'] = self::clean_time( get_post_meta( $agent_id, self::P . 'start', true ), $sch['start'] );
				$sch['end']   = self::clean_time( get_post_meta( $agent_id, self::P . 'end', true ), $sch['end'] );
			}
			$sch['off'] = array_values( array_unique( array_merge( $sch['off'], self::dates_list( get_post_meta( $agent_id, self::P . 'off', true ) ) ) ) );
		}
		return apply_filters( 'wbwbk_schedule', $sch, $agent_id );
	}

	public static function clean_time( $t, $fallback = '10:00' ) {
		return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $t ) ? $t : $fallback;
	}

	private static function minutes( $hhmm ) {
		list( $h, $m ) = array_map( 'intval', explode( ':', $hhmm ) );
		return $h * 60 + $m;
	}

	/** A local date + time as a timestamp, or 0. */
	public static function ts( $date, $time ) {
		$dt = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $date . ' ' . $time, wp_timezone() );
		return $dt ? $dt->getTimestamp() : 0;
	}

	public static function today() {
		return ( new DateTimeImmutable( 'now', wp_timezone() ) )->format( 'Y-m-d' );
	}

	/** The next days visitors can choose from, with open / closed. */
	public static function days( $property_id ) {
		$o     = self::options();
		$sch   = self::schedule( self::property_agent( $property_id ) );
		$tz    = wp_timezone();
		$d     = new DateTimeImmutable( 'today', $tz );
		$out   = array();
		$limit = max( 1, (int) $o['window'] );
		for ( $i = 0; $i < $limit; $i++ ) {
			$day   = $d->modify( "+$i day" );
			$key   = $day->format( 'Y-m-d' );
			$open  = in_array( (int) $day->format( 'w' ), $sch['days'], true ) && ! in_array( $key, $sch['off'], true );
			if ( $open && 0 === $i ) {
				$open = (bool) self::slots( $property_id, $key );
			}
			$out[] = array(
				'date'  => $key,
				'dow'   => wp_date( 'D', $day->getTimestamp() ),
				'day'   => $day->format( 'j' ),
				'month' => wp_date( 'M', $day->getTimestamp() ),
				'open'  => $open,
			);
		}
		return $out;
	}

	/** Bookings that take a place in the diary on a date (for an agent, or a property without one). */
	private static function taken( $property_id, $agent_id, $date, $exclude = 0 ) {
		$meta = array(
			array( 'key' => self::P . 'date', 'value' => $date ),
			$agent_id ? array( 'key' => self::P . 'agent_id', 'value' => $agent_id ) : array( 'key' => self::P . 'property_id', 'value' => $property_id ),
		);
		$ids  = get_posts(
			array(
				'post_type'   => self::CPT,
				'post_status' => array( 'wbwbk_pending', 'wbwbk_confirmed' ),
				'numberposts' => -1,
				'fields'      => 'ids',
				'meta_query'  => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
				'exclude'     => $exclude ? array( $exclude ) : array(),
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$s = (int) get_post_meta( $id, self::P . 'start', true );
			$out[] = array( $s, $s + 60 * max( 5, (int) get_post_meta( $id, self::P . 'duration', true ) ) );
		}
		return $out;
	}

	/**
	 * Free start times (HH:MM) on a date.
	 *
	 * @param int    $property_id Property.
	 * @param string $date        Y-m-d.
	 * @param int    $exclude     A booking to ignore (when it is being moved).
	 */
	public static function slots( $property_id, $date, $exclude = 0 ) {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $date ) ) {
			return array();
		}
		$o     = self::options();
		$agent = self::property_agent( $property_id );
		$sch   = self::schedule( $agent );
		$tz    = wp_timezone();
		$day   = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, $tz );
		$today = new DateTimeImmutable( 'today', $tz );
		if ( ! $day || $day < $today || $day > $today->modify( '+' . max( 1, (int) $o['window'] ) . ' day' ) ) {
			return array();
		}
		if ( ! in_array( (int) $day->format( 'w' ), $sch['days'], true ) || in_array( $date, $sch['off'], true ) ) {
			return array();
		}
		$len   = max( 5, (int) $o['slot'] );
		$step  = $len + max( 0, (int) $o['buffer'] );
		$from  = self::minutes( $sch['start'] );
		$to    = self::minutes( $sch['end'] );
		$early = time() + HOUR_IN_SECONDS * max( 0, (float) $o['notice'] );
		$taken = self::taken( $property_id, $agent, $date, $exclude );
		$cap   = max( 1, (int) $o['per_slot'] );
		$out   = array();
		for ( $m = $from; $m + $len <= $to; $m += $step ) {
			$time = sprintf( '%02d:%02d', intdiv( $m, 60 ), $m % 60 );
			$ts   = self::ts( $date, $time );
			if ( $ts < $early ) {
				continue;
			}
			$used = 0;
			foreach ( $taken as $t ) {
				if ( $t[0] < $ts + $len * 60 && $t[1] > $ts ) {
					++$used;
				}
			}
			if ( $used < $cap ) {
				$out[] = $time;
			}
		}
		return apply_filters( 'wbwbk_slots', $out, $property_id, $date );
	}

	/* ------------------------------------------------------------ bookings */

	public static function meta( $id, $key ) {
		return get_post_meta( $id, self::P . $key, true );
	}

	public static function get( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::CPT !== $post->post_type ) {
			return null;
		}
		$pid = absint( self::meta( $id, 'property_id' ) );
		$aid = absint( self::meta( $id, 'agent_id' ) );
		$b   = array(
			'id'          => (int) $post->ID,
			'name'        => $post->post_title,
			'note'        => $post->post_content,
			'status'      => isset( self::statuses()[ $post->post_status ] ) ? $post->post_status : 'wbwbk_pending',
			'phone'       => (string) self::meta( $id, 'phone' ),
			'email'       => (string) self::meta( $id, 'email' ),
			'date'        => (string) self::meta( $id, 'date' ),
			'time'        => (string) self::meta( $id, 'time' ),
			'start'       => (int) self::meta( $id, 'start' ),
			'duration'    => max( 5, (int) self::meta( $id, 'duration' ) ),
			'token'       => (string) self::meta( $id, 'token' ),
			'property_id' => $pid,
			'agent_id'    => $aid,
		);
		$b['when']           = $b['start'] ? self::fmt( $b['start'] ) : '';
		$b['property_title'] = $pid ? get_the_title( $pid ) : '';
		$b['property_url']   = $pid ? get_permalink( $pid ) : '';
		$b['property_code']  = $pid ? (string) get_post_meta( $pid, '_wbw_code', true ) : '';
		$b['address']        = $pid ? (string) get_post_meta( $pid, '_wbw_address', true ) : '';
		$b['agent_name']     = $aid ? get_the_title( $aid ) : ( $pid ? (string) get_post_meta( $pid, '_wbw_agent_name', true ) : '' );
		$b['agent_phone']    = $aid ? (string) get_post_meta( $aid, '_wbwag_phone', true ) : ( $pid ? (string) get_post_meta( $pid, '_wbw_agent_phone', true ) : '' );
		$b['agent_email']    = $aid ? (string) get_post_meta( $aid, '_wbwag_email', true ) : ( $pid ? (string) get_post_meta( $pid, '_wbw_agent_email', true ) : '' );
		return $b;
	}

	/** "Saturday, 26 December 2026 at 11:30" in the site's formats. */
	public static function fmt( $ts ) {
		/* translators: 1: weekday 2: date 3: time */
		return sprintf( __( '%1$s, %2$s at %3$s', 'wbw-property-booking' ), wp_date( 'l', $ts ), wp_date( get_option( 'date_format' ), $ts ), wp_date( get_option( 'time_format' ), $ts ) );
	}

	public static function by_token( $token ) {
		$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $token );
		if ( strlen( $token ) < 20 ) {
			return 0;
		}
		$ids = get_posts(
			array(
				'post_type'   => self::CPT,
				'post_status' => array_keys( self::statuses() ),
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => self::P . 'token', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $token, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Book a viewing. Returns the booking ID or a WP_Error.
	 *
	 * @param array $d property_id, date, time, name, phone, email, note.
	 */
	public static function create( $d ) {
		$o   = self::options();
		$pid = absint( $d['property_id'] ?? 0 );
		if ( 'wbw_property' !== get_post_type( $pid ) || 'publish' !== get_post_status( $pid ) ) {
			return new WP_Error( 'wbwbk_property', __( 'Property not found.', 'wbw-property-booking' ) );
		}
		$date = (string) ( $d['date'] ?? '' );
		$time = (string) ( $d['time'] ?? '' );
		if ( ! in_array( $time, self::slots( $pid, $date ), true ) ) {
			return new WP_Error( 'wbwbk_slot', __( 'Sorry, that time has just been taken. Please choose another one.', 'wbw-property-booking' ) );
		}
		$agent  = self::property_agent( $pid );
		$status = $o['auto_confirm'] ? 'wbwbk_confirmed' : 'wbwbk_pending';
		$id     = wp_insert_post(
			array(
				'post_type'    => self::CPT,
				'post_status'  => $status,
				'post_title'   => sanitize_text_field( $d['name'] ?? '' ),
				'post_content' => sanitize_textarea_field( $d['note'] ?? '' ),
				'post_author'  => $agent ? absint( get_post_meta( $agent, '_wbwag_user', true ) ) : 0,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$meta = array(
			'property_id' => $pid,
			'agent_id'    => $agent,
			'date'        => $date,
			'time'        => $time,
			'start'       => self::ts( $date, $time ),
			'duration'    => max( 5, (int) $o['slot'] ),
			'phone'       => sanitize_text_field( $d['phone'] ?? '' ),
			'email'       => sanitize_email( $d['email'] ?? '' ),
			'token'       => wp_generate_password( 32, false, false ),
		);
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, self::P . $k, $v );
		}
		self::add_note( $id, $o['auto_confirm'] ? __( 'Booked online and confirmed automatically', 'wbw-property-booking' ) : __( 'Booked online', 'wbw-property-booking' ), 0 );
		$b = self::get( $id );
		self::mail_customer( $b, $o['auto_confirm'] ? 'confirmed' : 'received' );
		self::mail_staff( $b, 'new' );

		// WBW Property Inquiry Manager: keep the lead in the same list (it does not email again).
		if ( has_action( 'wbw_inquiry_create' ) ) {
			do_action(
				'wbw_inquiry_create',
				array(
					'name'        => $b['name'],
					'phone'       => $b['phone'],
					'email'       => $b['email'],
					'message'     => $b['note'],
					'property_id' => $pid,
					'agent_id'    => $agent,
					'type'        => 'viewing',
					'source'      => 'booking',
					/* translators: %s: date and time */
					'extra'       => sprintf( __( 'Viewing booked for %s', 'wbw-property-booking' ), $b['when'] ),
					'notify'      => false,
					'reply'       => false,
				)
			);
		}
		do_action( 'wbwbk_booked', $id, $b );
		return (int) $id;
	}

	public static function add_note( $id, $text, $user_id = null ) {
		$n   = self::notes( $id );
		$n[] = array(
			't'    => time(),
			'u'    => null === $user_id ? get_current_user_id() : (int) $user_id,
			'text' => sanitize_textarea_field( $text ),
		);
		update_post_meta( $id, self::P . 'notes', $n );
	}

	public static function notes( $id ) {
		$n = get_post_meta( $id, self::P . 'notes', true );
		return is_array( $n ) ? $n : array();
	}

	/**
	 * Change the status. $by is 'staff' or 'customer'; the other side is emailed.
	 */
	public static function set_status( $id, $status, $by = 'staff', $mail = true ) {
		if ( ! isset( self::statuses()[ $status ] ) || get_post_status( $id ) === $status ) {
			return false;
		}
		wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
		$who = 'customer' === $by ? __( 'by the visitor', 'wbw-property-booking' ) : '';
		/* translators: 1: status 2: "by the visitor" or nothing */
		self::add_note( $id, trim( sprintf( __( 'Status changed to %1$s %2$s', 'wbw-property-booking' ), self::short_status( $status ), $who ) ), 'customer' === $by ? 0 : null );
		$b = self::get( $id );
		if ( $mail ) {
			if ( 'wbwbk_confirmed' === $status ) {
				self::mail_customer( $b, 'confirmed' );
			} elseif ( 'wbwbk_cancelled' === $status ) {
				if ( 'customer' === $by ) {
					self::mail_staff( $b, 'cancelled' );
				}
				self::mail_customer( $b, 'cancelled' );
			}
		}
		do_action( 'wbwbk_status_changed', $id, $status, $by );
		return true;
	}

	/** Move a booking to another free time. */
	public static function reschedule( $id, $date, $time, $by = 'staff' ) {
		$b = self::get( $id );
		if ( ! $b ) {
			return new WP_Error( 'wbwbk_missing', __( 'Booking not found.', 'wbw-property-booking' ) );
		}
		if ( ! in_array( $time, self::slots( $b['property_id'], $date, $id ), true ) ) {
			return new WP_Error( 'wbwbk_slot', __( 'Sorry, that time is not free. Please choose another one.', 'wbw-property-booking' ) );
		}
		$old = $b['when'];
		update_post_meta( $id, self::P . 'date', $date );
		update_post_meta( $id, self::P . 'time', $time );
		update_post_meta( $id, self::P . 'start', self::ts( $date, $time ) );
		delete_post_meta( $id, self::P . 'reminded' );
		$o = self::options();
		if ( 'customer' === $by && ! $o['auto_confirm'] && 'wbwbk_confirmed' === $b['status'] ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'wbwbk_pending' ) );
		}
		$b = self::get( $id );
		/* translators: 1: old date and time 2: new date and time */
		self::add_note( $id, sprintf( __( 'Moved from %1$s to %2$s', 'wbw-property-booking' ), $old, $b['when'] ) . ( 'customer' === $by ? ' ' . __( 'by the visitor', 'wbw-property-booking' ) : '' ), 'customer' === $by ? 0 : null );
		self::mail_customer( $b, 'rescheduled' );
		if ( 'customer' === $by ) {
			self::mail_staff( $b, 'rescheduled' );
		}
		return true;
	}

	/* ------------------------------------------------------------ manage page + email */

	/** The page where visitors see, move or cancel their booking (made automatically if missing). */
	public static function manage_page() {
		$o  = self::options();
		$id = (int) $o['manage_page'];
		if ( $id && 'publish' === get_post_status( $id ) ) {
			return $id;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Your viewing', 'wbw-property-booking' ),
				'post_name'    => 'your-viewing',
				'post_content' => '<!-- wp:shortcode -->[wbw_booking_manage]<!-- /wp:shortcode -->',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$o['manage_page'] = (int) $id;
			update_option( self::OPTION, $o );
			return (int) $id;
		}
		return 0;
	}

	public static function manage_url( $b ) {
		$page = self::manage_page();
		return add_query_arg( 'booking', $b['token'], $page ? get_permalink( $page ) : home_url( '/' ) );
	}

	private static function details( $b ) {
		$l = array(
			__( 'Property:', 'wbw-property-booking' ) . ' ' . $b['property_title'] . ( $b['property_code'] ? ' (' . $b['property_code'] . ')' : '' ),
			__( 'When:', 'wbw-property-booking' ) . ' ' . $b['when'],
		);
		if ( $b['address'] ) {
			$l[] = __( 'Address:', 'wbw-property-booking' ) . ' ' . $b['address'];
		}
		if ( $b['agent_name'] ) {
			$l[] = __( 'Agent:', 'wbw-property-booking' ) . ' ' . $b['agent_name'] . ( $b['agent_phone'] ? ' · ' . $b['agent_phone'] : '' );
		}
		$l[] = $b['property_url'];
		return implode( "\n", $l );
	}

	public static function mail_customer( $b, $kind ) {
		if ( ! is_email( $b['email'] ) ) {
			return false;
		}
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		switch ( $kind ) {
			case 'confirmed':
				/* translators: %s: date and time */
				$subject = sprintf( __( 'Your viewing is confirmed: %s', 'wbw-property-booking' ), $b['when'] );
				$intro   = __( 'Good news – your property viewing is confirmed. See you there!', 'wbw-property-booking' );
				break;
			case 'cancelled':
				$subject = __( 'Your viewing has been cancelled', 'wbw-property-booking' );
				$intro   = __( 'Your property viewing has been cancelled. You are welcome to book another time on our website.', 'wbw-property-booking' );
				break;
			case 'rescheduled':
				/* translators: %s: date and time */
				$subject = sprintf( __( 'Your viewing has moved to %s', 'wbw-property-booking' ), $b['when'] );
				$intro   = 'wbwbk_confirmed' === $b['status'] ? __( 'Your property viewing has a new time.', 'wbw-property-booking' ) : __( 'Your property viewing has a new time. We will confirm it shortly.', 'wbw-property-booking' );
				break;
			case 'reminder':
				/* translators: %s: date and time */
				$subject = sprintf( __( 'Reminder: your viewing on %s', 'wbw-property-booking' ), $b['when'] );
				$intro   = __( 'A friendly reminder of your property viewing.', 'wbw-property-booking' );
				break;
			default:
				$subject = __( 'We have received your viewing request', 'wbw-property-booking' );
				$intro   = __( 'Thank you! We have received your viewing request and will confirm it shortly.', 'wbw-property-booking' );
		}
		/* translators: %s: visitor name */
		$body = sprintf( __( 'Hi %s,', 'wbw-property-booking' ), $b['name'] ) . "\n\n" . $intro . "\n\n" . self::details( $b ) . "\n\n";
		if ( 'cancelled' !== $kind ) {
			$body .= __( 'Need to change or cancel? Use this link:', 'wbw-property-booking' ) . "\n" . self::manage_url( $b ) . "\n\n";
		}
		$body   .= $site;
		$headers = is_email( $b['agent_email'] ) ? array( 'Reply-To: ' . $b['agent_email'] ) : array();
		return wp_mail( $b['email'], $subject, $body, $headers );
	}

	private static function staff_to() {
		$o    = self::options();
		$list = array_filter( array_map( 'trim', explode( ',', (string) $o['admin_emails'] ) ), 'is_email' );
		return $list ? $list : array( get_option( 'admin_email' ) );
	}

	public static function mail_staff( $b, $kind ) {
		$o  = self::options();
		$to = $o['notify_admin'] ? self::staff_to() : array();
		if ( $o['notify_agent'] && is_email( $b['agent_email'] ) && ! in_array( $b['agent_email'], $to, true ) ) {
			$to[] = $b['agent_email'];
		}
		if ( ! $to ) {
			return false;
		}
		$map     = array(
			/* translators: 1: date and time 2: property */
			'new'         => __( 'New viewing: %1$s – %2$s', 'wbw-property-booking' ),
			/* translators: 1: date and time 2: property */
			'cancelled'   => __( 'Viewing cancelled: %1$s – %2$s', 'wbw-property-booking' ),
			/* translators: 1: date and time 2: property */
			'rescheduled' => __( 'Viewing moved to %1$s – %2$s', 'wbw-property-booking' ),
		);
		$subject = sprintf( $map[ $kind ] ?? $map['new'], $b['when'], $b['property_title'] );
		$body    = implode(
			"\n",
			array(
				__( 'Visitor:', 'wbw-property-booking' ) . ' ' . $b['name'],
				__( 'Phone:', 'wbw-property-booking' ) . ' ' . ( $b['phone'] ? $b['phone'] : '—' ),
				__( 'Email:', 'wbw-property-booking' ) . ' ' . ( $b['email'] ? $b['email'] : '—' ),
				__( 'Status:', 'wbw-property-booking' ) . ' ' . self::statuses()[ $b['status'] ],
				'',
				self::details( $b ),
				'',
				$b['note'],
				'',
				__( 'Confirm or change it:', 'wbw-property-booking' ) . ' ' . admin_url( 'post.php?post=' . $b['id'] . '&action=edit' ),
			)
		);
		$headers = is_email( $b['email'] ) ? array( 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>' ), '', $b['name'] ) . ' <' . $b['email'] . '>' ) : array();
		return wp_mail( $to, $subject, $body, $headers );
	}

	/** Hourly: remind visitors (and agents) of confirmed viewings coming up. */
	public static function send_reminders() {
		$o     = self::options();
		$hours = (int) $o['reminder'];
		if ( $hours <= 0 ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'wbwbk_confirmed',
				'numberposts' => 100,
				'fields'      => 'ids',
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => self::P . 'start',
						'value'   => array( time(), time() + $hours * HOUR_IN_SECONDS ),
						'compare' => 'BETWEEN',
						'type'    => 'NUMERIC',
					),
					array(
						'key'     => self::P . 'reminded',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			$b = self::get( $id );
			self::mail_customer( $b, 'reminder' );
			if ( $o['notify_agent'] && is_email( $b['agent_email'] ) ) {
				/* translators: 1: date and time 2: visitor name */
				wp_mail( $b['agent_email'], sprintf( __( 'Viewing reminder: %1$s with %2$s', 'wbw-property-booking' ), $b['when'], $b['name'] ), self::details( $b ) . "\n\n" . $b['name'] . ' · ' . $b['phone'] );
			}
			update_post_meta( $id, self::P . 'reminded', time() );
			self::add_note( $id, __( 'Reminder sent', 'wbw-property-booking' ), 0 );
		}
	}

	public static function counts() {
		$c   = wp_count_posts( self::CPT );
		$out = array();
		foreach ( array_keys( self::statuses() ) as $s ) {
			$out[ $s ] = isset( $c->$s ) ? (int) $c->$s : 0;
		}
		return $out;
	}
}
