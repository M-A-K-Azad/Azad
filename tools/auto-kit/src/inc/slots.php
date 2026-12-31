<?php
/**
 * Bookings: opening hours, free times, no double bookings, the customer's own booking page, e-mails and the calendar.
 *
 * The plugin tells what is needed for a booking:
 * what( $raw ) – the clean choice of the customer, or a WP_Error; length( $what ) – minutes;
 * fits( $what, $date, $from, $to, $busy ) – extra values for the booking (who and where), or false when nothing is free;
 * clash( $id, $values ) – why a booking cannot stay at its time, or ''; when( $values ) – the time as text.
 * arrivals() – makes the opening hours the first and the last arrival; more_states() – further states: key => array( name, button ).
 * A plugin that rents by the day has days() and quote() instead of fits() and length().
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Slots {

	const TYPE = 'wbwqq_booking';

	/** Bookings with these states take a place. */
	const TAKEN = array( 'pending', 'approved', 'done' );

	private static $hook = '';

	public static function init() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . 'wbwqq_slots', array( __CLASS__, 'ajax' ) );
		}
		add_action( 'init', array( __CLASS__, 'register' ), 12 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 21 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwqq_state', array( __CLASS__, 'set_state' ) );
		add_action( 'wbwqq_cron', array( __CLASS__, 'remind' ) );
		add_action( 'template_redirect', array( __CLASS__, 'private_page' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	public static function register() {
		wp_register_style( 'wbwqq-slots', WBWQQ_URL . 'assets/slots.css', array(), WBWQQ_VERSION );
		wp_register_script( 'wbwqq-slots', WBWQQ_URL . 'assets/slots.js', array( 'wbwqq' ), WBWQQ_VERSION, true );
	}

	/* ------------------------------------------------------------ settings */

	private static function weekdays() {
		return array(
			1 => __( 'Monday', 'wbw-qq-slug' ),
			2 => __( 'Tuesday', 'wbw-qq-slug' ),
			3 => __( 'Wednesday', 'wbw-qq-slug' ),
			4 => __( 'Thursday', 'wbw-qq-slug' ),
			5 => __( 'Friday', 'wbw-qq-slug' ),
			6 => __( 'Saturday', 'wbw-qq-slug' ),
			7 => __( 'Sunday', 'wbw-qq-slug' ),
		);
	}

	/** Opening hours for each weekday, and how far apart the times are. */
	public static function hour_fields( $hours = '09:00-17:00' ) {
		$out = array();
		foreach ( self::weekdays() as $n => $day ) {
			$out[ 'day_' . $n ] = array( 'type' => 'text', 'label' => $day, 'default' => $n < 6 ? $hours : '', 'max' => 100, 'resolve' => array( __CLASS__, 'clean_hours' ) );
		}
		$out['day_1']['help'] = __( 'For example 09:00-17:00, or 09:00-12:00, 13:00-18:00 with a break. Empty: closed.', 'wbw-qq-slug' );
		$out['step']          = array( 'type' => 'choice', 'label' => __( 'A time every', 'wbw-qq-slug' ), 'default' => '30', 'options' => array() );
		foreach ( array( 10, 15, 20, 30, 45, 60, 90, 120, 180, 240 ) as $m ) {
			$out['step']['options'][ (string) $m ] = self::span( $m );
		}
		$out['notice'] = array( 'type' => 'whole', 'label' => __( 'Book at least this long before', 'wbw-qq-slug' ), 'unit' => __( 'hours', 'wbw-qq-slug' ), 'default' => 12, 'min' => 0, 'max' => 2000 );
		return $out + self::date_fields();
	}

	public static function date_fields() {
		return array(
			'ahead'  => array( 'type' => 'whole', 'label' => __( 'Bookings are open for the next', 'wbw-qq-slug' ), 'unit' => __( 'days', 'wbw-qq-slug' ), 'default' => 60, 'min' => 1, 'max' => 730 ),
			'closed' => array( 'type' => 'lines', 'label' => __( 'Holidays and closed dates', 'wbw-qq-slug' ), 'default' => '', 'rows' => 5, 'max' => 10000, 'help' => __( 'One on each line: 2027-05-01, or 2027-07-10 to 2027-07-24, or 12-25 for every year. You can add a note: 12-25 | Christmas.', 'wbw-qq-slug' ) ),
		);
	}

	/** Approval, changes by customers and e-mails. */
	public static function rule_fields( $can_move = true ) {
		return array(
			'auto'        => array( 'type' => 'check', 'label' => __( 'Approval', 'wbw-qq-slug' ), 'text' => __( 'Confirm new bookings automatically', 'wbw-qq-slug' ), 'default' => 0 ),
			'self'        => array( 'type' => 'check', 'label' => __( 'Changes by customers', 'wbw-qq-slug' ), 'text' => $can_move ? __( 'Customers can cancel their booking or choose another time', 'wbw-qq-slug' ) : __( 'Customers can cancel their booking', 'wbw-qq-slug' ), 'default' => 1 ),
			'until_hours' => array( 'type' => 'whole', 'label' => __( 'Changes are possible until', 'wbw-qq-slug' ), 'unit' => __( 'hours before', 'wbw-qq-slug' ), 'default' => 24, 'min' => 0, 'max' => 2000 ),
			'tell'        => array( 'type' => 'check', 'label' => __( 'News for customers', 'wbw-qq-slug' ), 'text' => __( 'E-mail customers when their booking is confirmed, rejected, moved or cancelled', 'wbw-qq-slug' ), 'default' => 1 ),
			'remind'      => array( 'type' => 'whole', 'label' => __( 'Reminder e-mail', 'wbw-qq-slug' ), 'unit' => __( 'hours before', 'wbw-qq-slug' ), 'default' => 24, 'min' => 0, 'max' => 336, 'help' => __( 'For confirmed bookings. 0 sends none.', 'wbw-qq-slug' ) ),
		);
	}

	/** "9-12:30,13:00 – 17" becomes "09:00-12:30, 13:00-17:00". */
	public static function clean_hours( $v ) {
		$out  = array();
		$last = -1;
		foreach ( explode( ',', $v ) as $part ) {
			if ( ! preg_match( '/^\s*(\d{1,2})(?:[:.](\d{2}))?\s*(?:-|–|—|to)\s*(\d{1,2})(?:[:.](\d{2}))?\s*$/uD', $part, $m ) ) {
				return new WP_Error( 'wbwqq', __( 'Write hours like 09:00-17:00.', 'wbw-qq-slug' ) );
			}
			$a = (int) $m[1] * 60 + (int) $m[2];
			$b = (int) $m[3] * 60 + ( isset( $m[4] ) ? (int) $m[4] : 0 );
			if ( $a >= $b || $b > 1440 || $a < $last || (int) $m[2] > 59 || ( isset( $m[4] ) && (int) $m[4] > 59 ) ) {
				return new WP_Error( 'wbwqq', __( 'The hours must follow each other, like 09:00-12:00, 13:00-17:00.', 'wbw-qq-slug' ) );
			}
			$last  = $b;
			$out[] = self::clock( $a ) . '-' . self::clock( $b );
		}
		return implode( ', ', $out );
	}

	/** One line of closed dates as array( from, to ), or null. Yearly dates have no year. */
	private static function period( $line ) {
		$line = trim( strtok( $line, '|' ) );
		if ( preg_match( '/^(\d{2})-(\d{2})$/D', $line, $m ) && checkdate( (int) $m[1], (int) $m[2], 2024 ) ) {
			return array( $line, $line );
		}
		if ( ! preg_match( '/^(\d{4}-\d{2}-\d{2})(?:\s*(?:-|–|—|to|\.\.)\s*(\d{4}-\d{2}-\d{2}))?$/uD', $line, $m ) ) {
			return null;
		}
		$to = isset( $m[2] ) ? $m[2] : $m[1];
		return WBWQQ_Kit::date( $m[1] ) && WBWQQ_Kit::date( $to ) && $to >= $m[1] ? array( $m[1], $to ) : null;
	}

	public static function is_closed( $date, $lines ) {
		foreach ( array_filter( explode( "\n", (string) $lines ) ) as $line ) {
			$p = self::period( $line );
			if ( $p && ( 5 === strlen( $p[0] ) ? substr( $date, 5 ) === $p[0] : ( $date >= $p[0] && $date <= $p[1] ) ) ) {
				return true;
			}
		}
		return false;
	}

	/** The lines that cannot be read. */
	public static function bad_lines( $lines ) {
		return array_filter(
			array_filter( explode( "\n", (string) $lines ) ),
			static function ( $line ) {
				return null === self::period( $line );
			}
		);
	}

	/** Names lines of closed dates that cannot be read, after the settings are saved. */
	public static function check_settings( $out ) {
		$bad = self::bad_lines( isset( $out['closed'] ) ? $out['closed'] : '' );
		if ( $bad && function_exists( 'add_settings_error' ) ) {
			/* translators: %s: lines of text */
			add_settings_error( WBWQQ_Kit::OPTION, 'wbwqq_closed', sprintf( __( 'These closed dates cannot be read and are not used: %s', 'wbw-qq-slug' ), implode( '; ', array_slice( $bad, 0, 5 ) ) ) );
		}
		return $out;
	}

	/* ------------------------------------------------------------ time */

	public static function minutes( $time ) {
		return (int) substr( $time, 0, 2 ) * 60 + (int) substr( $time, 3, 2 );
	}

	public static function clock( $minutes ) {
		return sprintf( '%02d:%02d', intdiv( $minutes, 60 ), $minutes % 60 );
	}

	/** 90 as "1 h 30 min". */
	public static function span( $m ) {
		$m   = (int) $m;
		$out = array();
		if ( $m >= 60 ) {
			/* translators: %s: number of hours */
			$out[] = sprintf( __( '%s h', 'wbw-qq-slug' ), number_format_i18n( intdiv( $m, 60 ) ) );
		}
		if ( $m % 60 || ! $out ) {
			/* translators: %s: number of minutes */
			$out[] = sprintf( __( '%s min', 'wbw-qq-slug' ), number_format_i18n( $m % 60 ) );
		}
		return implode( ' ', $out );
	}

	/** The moment a booking starts, in the time zone of the website. */
	private static function start( $v ) {
		return WBWQQ_Kit::date( $v['date'] ) ? new DateTimeImmutable( $v['date'] . ' ' . ( empty( $v['time'] ) ? '00:00' : $v['time'] ), wp_timezone() ) : null;
	}

	public static function last_day() {
		return gmdate( 'Y-m-d', strtotime( WBWQQ_Kit::today() . ' 12:00:00 UTC' ) + DAY_IN_SECONDS * (int) WBWQQ_Kit::opt( 'ahead' ) );
	}

	/** Opening hours of a date in minutes: list of array( from, to ). */
	private static function windows( $date, $what ) {
		if ( self::is_closed( $date, WBWQQ_Kit::opt( 'closed' ) ) || ( method_exists( 'WBWQQ_Plugin', 'open_on' ) && ! WBWQQ_Plugin::open_on( $what, $date ) ) ) {
			return array();
		}
		$out = array();
		foreach ( array_filter( explode( ', ', (string) WBWQQ_Kit::opt( 'day_' . gmdate( 'N', strtotime( $date . ' 12:00:00 UTC' ) ) ) ) ) as $part ) {
			$out[] = array( self::minutes( $part ), self::minutes( substr( $part, 6 ) ) );
		}
		return $out;
	}

	/** Bookings that take a place between two dates: list of values with their id. */
	public static function busy( $from, $to, $skip = 0, $states = self::TAKEN ) {
		$fields = WBWQQ_Records::type( self::TYPE )['fields'];
		$meta   = isset( $fields['until'] ) ? array( array( 'key' => '_wbwqq_date', 'value' => $to, 'compare' => '<=' ), array( 'key' => '_wbwqq_until', 'value' => $from, 'compare' => '>=' ) ) : array( array( 'key' => '_wbwqq_date', 'value' => array( $from, $to ), 'compare' => 'BETWEEN' ) );
		$out    = array();
		foreach ( get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'meta_query' => $meta ) ) as $p ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			$v = array( 'id' => $p->ID ) + WBWQQ_Records::all( $p->ID );
			if ( $p->ID !== (int) $skip && in_array( $v['status'], $states, true ) ) {
				$out[] = $v;
			}
		}
		return $out;
	}

	/** The bookings of a list that meet a time on a date. */
	public static function meet( $busy, $date, $from, $to ) {
		return array_filter(
			$busy,
			static function ( $b ) use ( $date, $from, $to ) {
				$a = self::minutes( $b['time'] );
				return $b['date'] === $date && $a < $to && $a + max( 1, (int) $b['minutes'] ) > $from;
			}
		);
	}

	/** Free times of one date. */
	private static function free( $what, $date, $busy ) {
		$out  = array();
		$len  = max( 1, (int) WBWQQ_Plugin::length( $what ) );
		$step = max( 5, (int) WBWQQ_Kit::opt( 'step' ) );
		$soon = time() + HOUR_IN_SECONDS * (int) WBWQQ_Kit::opt( 'notice' );
		if ( $date < WBWQQ_Kit::today() || $date > self::last_day() ) {
			return $out;
		}
		foreach ( self::windows( $date, $what ) as $w ) {
			// A restaurant takes guests until the last arrival, however long they stay.
			$last = method_exists( 'WBWQQ_Plugin', 'arrivals' ) ? min( $w[1], 1439 ) : $w[1] - $len;
			for ( $t = $w[0]; $t <= $last; $t += $step ) {
				if ( self::start( array( 'date' => $date, 'time' => self::clock( $t ) ) )->getTimestamp() >= $soon && false !== WBWQQ_Plugin::fits( $what, $date, $t, $t + $len, $busy ) ) {
					$out[] = self::clock( $t );
				}
			}
		}
		return $out;
	}

	/** What a customer chose, checked again at the moment of booking: values for the booking, or a WP_Error. */
	public static function take( $what, $date, $time, $skip = 0 ) {
		$busy  = self::busy( $date, $date, $skip );
		$times = self::free( $what, $date, $busy );
		if ( ! in_array( $time, $times, true ) ) {
			$text = $times
				/* translators: %s: list of times */
				? sprintf( __( 'This time is not free. Free times on this day: %s.', 'wbw-qq-slug' ), implode( ', ', array_map( array( 'WBWQQ_Kit', 'hour' ), array_slice( $times, 0, 20 ) ) ) )
				: __( 'There are no free times on this day. Please choose another day.', 'wbw-qq-slug' );
			return new WP_Error( 'wbwqq', $text, array( 'when' => $text ) );
		}
		$len = (int) WBWQQ_Plugin::length( $what );
		$at  = self::minutes( $time );
		return array( 'date' => $date, 'time' => $time, 'minutes' => (string) $len ) + WBWQQ_Plugin::fits( $what, $date, $at, $at + $len, $busy );
	}

	/** Free times of a month, for the calendar on the page. Shows no details of other bookings. */
	public static function ajax() {
		nocache_headers();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reading only.
		$raw   = isset( $_GET['what'] ) && is_array( $_GET['what'] ) ? map_deep( wp_unslash( $_GET['what'] ), 'sanitize_text_field' ) : array();
		$month = isset( $_GET['month'] ) && is_string( $_GET['month'] ) ? sanitize_text_field( wp_unslash( $_GET['month'] ) ) : '';
		$key   = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		// phpcs:enable
		$id   = self::by_key( $key );
		$what = $id && method_exists( 'WBWQQ_Plugin', 'what_of' ) ? WBWQQ_Plugin::what_of( WBWQQ_Records::all( $id ) ) : WBWQQ_Plugin::what( $raw );
		if ( is_wp_error( $what ) ) {
			wp_send_json( array( 'ok' => false, 'message' => $what->get_error_message() ) );
		}
		if ( isset( $_GET['quote'] ) && method_exists( 'WBWQQ_Plugin', 'quote' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$html = WBWQQ_Plugin::quote( $what, WBWQQ_Kit::get( 'from' ), WBWQQ_Kit::get( 'to' ) );
			wp_send_json( is_wp_error( $html ) ? array( 'ok' => false, 'message' => $html->get_error_message() ) : array( 'ok' => true, 'html' => $html ) );
		}
		$first = WBWQQ_Kit::date( $month . '-01' );
		if ( ! $first ) {
			wp_send_json( array( 'ok' => false, 'message' => __( 'Choose a month.', 'wbw-qq-slug' ) ) );
		}
		$from = max( $first, WBWQQ_Kit::today() );
		$to   = min( gmdate( 'Y-m-t', strtotime( $first . ' 12:00:00 UTC' ) ), self::last_day() );
		$days = array();
		if ( $from <= $to ) {
			// The day before the first one matters for vehicles that come back on the first day.
			$busy = self::busy( gmdate( 'Y-m-d', strtotime( $from . ' 12:00:00 UTC' ) - DAY_IN_SECONDS ), $to, $id );
			if ( method_exists( 'WBWQQ_Plugin', 'days' ) ) {
				$days = WBWQQ_Plugin::days( $what, $from, $to, $busy );
			} else {
				foreach ( self::dates( $from, $to ) as $date ) {
					$times = self::free( $what, $date, $busy );
					if ( $times ) {
						$days[ $date ] = array_map(
							static function ( $t ) {
								return array( $t, WBWQQ_Kit::hour( $t ) );
							},
							$times
						);
					}
				}
			}
		}
		wp_send_json( array( 'ok' => true, 'days' => (object) $days ) );
	}

	/** Every date from one to another. */
	public static function dates( $from, $to ) {
		$out = array();
		$a   = strtotime( $from . ' 12:00:00 UTC' );
		$b   = strtotime( $to . ' 12:00:00 UTC' );
		for ( ; $a <= $b && count( $out ) < 1000; $a += DAY_IN_SECONDS ) {
			$out[] = gmdate( 'Y-m-d', $a );
		}
		return $out;
	}

	/* ------------------------------------------------------------ the choice of a time on the page */

	/**
	 * Date and time. With JavaScript this becomes a calendar with the free times.
	 *
	 * @param array  $values date and time (or date and until) to start with.
	 * @param string $wrong  What was wrong.
	 * @param string $key    The secret of a booking that is moved.
	 * @param bool   $range  Two dates instead of a date and a time.
	 */
	public static function picker( $values = array(), $wrong = '', $key = '', $range = false ) {
		wp_enqueue_style( 'wbwqq-slots' );
		wp_enqueue_script( 'wbwqq-slots' );
		if ( ! wp_scripts()->get_data( 'wbwqq-slots', 'data' ) ) {
			wp_localize_script(
				'wbwqq-slots',
				'WBWQQ_SLOTS',
				array(
					'prev'    => __( 'Earlier month', 'wbw-qq-slug' ),
					'next'    => __( 'Later month', 'wbw-qq-slug' ),
					'loading' => __( 'Looking for free times…', 'wbw-qq-slug' ),
					'none'    => __( 'Nothing is free in this month. Try the next one.', 'wbw-qq-slug' ),
					'day'     => __( 'Choose a day.', 'wbw-qq-slug' ),
					/* translators: {day} is replaced by a date */
					'times'   => __( 'Free times on {day}', 'wbw-qq-slug' ),
					/* translators: 1: {day} is replaced by a date, {time} by a time */
					'chosen'  => __( 'Chosen: {day}, {time}', 'wbw-qq-slug' ),
					'busy'    => __( 'not free', 'wbw-qq-slug' ),
					'back'    => __( 'only to return', 'wbw-qq-slug' ),
					'start'   => __( 'Choose the first day.', 'wbw-qq-slug' ),
					'end'     => __( 'Now choose the last day.', 'wbw-qq-slug' ),
					/* translators: {a} and {b} are replaced by dates */
					'range'   => __( 'Chosen: {a} to {b}', 'wbw-qq-slug' ),
					'gap'     => __( 'One of the days between is not free. Choose the first day again.', 'wbw-qq-slug' ),
					'failed'  => __( 'The calendar could not be loaded. Reload the page.', 'wbw-qq-slug' ),
				)
			);
		}
		$date = array( 'type' => 'date', 'label' => $range ? __( 'Pickup date', 'wbw-qq-slug' ) : __( 'Date', 'wbw-qq-slug' ), 'required' => true, 'min' => WBWQQ_Kit::today(), 'max' => self::last_day() );
		$in   = WBWQQ_Kit::field( 'date', $date, isset( $values['date'] ) ? $values['date'] : '' );
		if ( $range ) {
			$in .= WBWQQ_Kit::field( 'until', array( 'label' => __( 'Return date', 'wbw-qq-slug' ) ) + $date, isset( $values['until'] ) ? $values['until'] : '' );
		} else {
			$all = array();
			for ( $n = 1; $n < 8; $n++ ) {
				foreach ( array_filter( explode( ', ', (string) WBWQQ_Kit::opt( 'day_' . $n ) ) ) as $part ) {
					for ( $t = self::minutes( $part ); $t < min( 1440, self::minutes( substr( $part, 6 ) ) + ( method_exists( 'WBWQQ_Plugin', 'arrivals' ) ? 1 : 0 ) ); $t += max( 5, (int) WBWQQ_Kit::opt( 'step' ) ) ) {
						$all[ self::clock( $t ) ] = WBWQQ_Kit::hour( self::clock( $t ) );
					}
				}
			}
			ksort( $all );
			$in .= WBWQQ_Kit::field( 'time', array( 'type' => 'choice', 'label' => __( 'Time', 'wbw-qq-slug' ), 'required' => true, 'options' => $all ), isset( $values['time'] ) ? $values['time'] : '' );
		}
		return '<div class="wbwqq-when" data-field="when" data-wbwqq-when="' . ( $range ? 'range' : 'time' ) . '" data-from="' . esc_attr( WBWQQ_Kit::today() ) . '" data-to="' . esc_attr( self::last_day() ) . '" data-week="' . (int) get_option( 'start_of_week' ) . '" data-key="' . esc_attr( $key ) . '" data-month="' . esc_attr( $key ? substr( (string) WBWQQ_Records::get( self::by_key( $key ), 'date' ), 0, 7 ) : '' ) . '"><div class="wbwqq-grid" data-plain>' . $in . '</div><p class="wbwqq-err"' . ( $wrong ? '' : ' hidden' ) . '>' . esc_html( $wrong ) . '</p></div>';
	}

	/** The date and time that were typed: values, or what is wrong. */
	public static function chosen( $raw ) {
		$date = WBWQQ_Kit::date( isset( $raw['date'] ) ? $raw['date'] : '' );
		$time = isset( $raw['time'] ) && is_string( $raw['time'] ) && preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/D', $raw['time'] ) ? $raw['time'] : '';
		return array( $date, $time );
	}

	/* ------------------------------------------------------------ bookings */

	public static function states() {
		return array(
			'pending'   => __( 'Waiting for approval', 'wbw-qq-slug' ),
			'approved'  => __( 'Confirmed', 'wbw-qq-slug' ),
			'done'      => __( 'Done', 'wbw-qq-slug' ),
			'rejected'  => __( 'Rejected', 'wbw-qq-slug' ),
			'cancelled' => __( 'Cancelled', 'wbw-qq-slug' ),
		) + wp_list_pluck( self::more_states(), 0 );
	}

	private static function more_states() {
		return method_exists( 'WBWQQ_Plugin', 'more_states' ) ? WBWQQ_Plugin::more_states() : array();
	}

	public static function work_fields() {
		return array(
			'status' => array( 'group' => 'work', 'type' => 'choice', 'label' => __( 'Status', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'approved', 'column' => true, 'filter' => true, 'options' => self::states() ),
			'extra'  => array( 'group' => 'work', 'type' => 'area', 'label' => __( 'Message to the customer', 'wbw-qq-slug' ), 'rows' => 3, 'max' => 2000, 'help' => __( 'Goes into the next e-mail about this booking, for example why it was rejected or moved.', 'wbw-qq-slug' ) ),
			'note'   => array( 'group' => 'work', 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-qq-slug' ), 'rows' => 3, 'help' => __( 'The customer does not see them.', 'wbw-qq-slug' ) ),
		);
	}

	public static function person_fields() {
		return array(
			'name'    => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 100 ),
			'email'   => array( 'group' => 'person', 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ), 'help' => __( 'Without it the customer gets no e-mails.', 'wbw-qq-slug' ) ),
			'phone'   => array( 'group' => 'person', 'type' => 'tel', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'column' => true ),
			'message' => array( 'group' => 'person', 'type' => 'area', 'label' => __( 'Message from the customer', 'wbw-qq-slug' ), 'rows' => 3 ),
		);
	}

	/**
	 * Stores a booking while nobody else can take the same place.
	 *
	 * @param array    $values Checked values from the form.
	 * @param callable $find   Returns the values for time and place, or a WP_Error.
	 */
	public static function book( $values, $find ) {
		$lock = WBWQQ_Kit::lock( 'booking' );
		if ( ! $lock ) {
			return new WP_Error( 'wbwqq', __( 'Many people are booking right now. Please send it again.', 'wbw-qq-slug' ) );
		}
		$more = call_user_func( $find );
		if ( is_wp_error( $more ) ) {
			WBWQQ_Kit::unlock( $lock );
			return $more;
		}
		$id = WBWQQ_Records::add( self::TYPE, array( 'status' => WBWQQ_Kit::opt( 'auto' ) ? 'approved' : 'pending' ) + $more + $values );
		WBWQQ_Kit::unlock( $lock );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwqq', __( 'Your booking could not be saved. Please call us.', 'wbw-qq-slug' ) );
		}
		$page = isset( $_POST['wbwqq_page'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['wbwqq_page'] ) ), '' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WBWQQ_Forms checked the nonce.
		if ( $page ) {
			update_post_meta( $id, '_wbwqq_home', remove_query_arg( array( 'wbwqq_back', 'wbwqq_booking' ), $page ) );
		}
		$v = WBWQQ_Records::all( $id );
		self::team( $id, __( 'New booking', 'wbw-qq-slug' ) );
		if ( WBWQQ_Kit::opt( 'send_copy' ) ) {
			self::tell( $id, $v['status'], true );
		}
		if ( 'approved' === $v['status'] ) {
			self::staff( $id );
		}
		return $id;
	}

	/** What the customer sees after booking. */
	public static function thanks( $id ) {
		return array( 'message' => WBWQQ_Kit::opt( 'thanks' ), 'html' => self::sheet( $id ) . '<p class="wbwqq-noprint"><a href="' . esc_url( self::link( $id ) ) . '">' . esc_html__( 'Open your booking page', 'wbw-qq-slug' ) . '</a> – ' . esc_html__( 'keep this address to see, change or print your booking.', 'wbw-qq-slug' ) . '</p>' );
	}

	/* ------------------------------------------------------------ the customer's own page */

	private static function secret( $id ) {
		$key = (string) get_post_meta( $id, '_wbwqq_secret', true );
		if ( '' === $key ) {
			$key = wp_generate_password( 32, false );
			update_post_meta( $id, '_wbwqq_secret', $key );
		}
		return $key;
	}

	/** The address where a customer sees the booking. Nobody can guess it. */
	public static function link( $id ) {
		$home = (string) get_post_meta( $id, '_wbwqq_home', true );
		if ( '' === $home ) {
			$page = (int) get_option( 'wbwqq_store' );
			$home = $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : home_url( '/' );
		}
		return add_query_arg( 'wbwqq_booking', self::secret( $id ), $home );
	}

	/** Remembers a page with the form, for bookings that are added in the dashboard. */
	private static function remember() {
		$id = is_singular() ? (int) get_queried_object_id() : 0;
		if ( $id && 'publish' === get_post_status( $id ) && 'publish' !== get_post_status( (int) get_option( 'wbwqq_store' ) ) ) {
			update_option( 'wbwqq_store', $id, false );
		}
	}

	public static function by_key( $key ) {
		if ( ! is_string( $key ) || ! preg_match( '/^[A-Za-z0-9]{32}$/D', $key ) ) {
			return 0;
		}
		$ids = get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wbwqq_secret', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return $ids && hash_equals( (string) get_post_meta( $ids[0], '_wbwqq_secret', true ), $key ) ? $ids[0] : 0;
	}

	public static function private_page() {
		if ( '' !== WBWQQ_Kit::get( 'wbwqq_booking' ) ) {
			nocache_headers();
			header( 'Referrer-Policy: no-referrer' );
		}
	}

	/** One booking is private, so search engines leave out that address. The page itself is not affected. */
	public static function robots( $robots ) {
		if ( '' !== WBWQQ_Kit::get( 'wbwqq_booking' ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	/** Details of a booking for the customer. */
	public static function sheet( $id ) {
		$s    = WBWQQ_Records::get( $id, 'status' );
		$tone = array( 'pending' => 'warn', 'approved' => 'good', 'done' => 'plain', 'rejected' => 'bad', 'cancelled' => 'bad' );
		return '<div class="wbwqq-booking"><p>' . WBWQQ_Kit::badge( self::states()[ $s ], isset( $tone[ $s ] ) ? $tone[ $s ] : 'plain' ) . '</p>' . WBWQQ_Kit::facts( WBWQQ_Plugin::facts_of( $id ), 'is-box' ) . '<p class="wbwqq-noprint">' . WBWQQ_Kit::print_button( __( 'Print booking', 'wbw-qq-slug' ) ) . '</p></div>';
	}

	private static function may_change( $id ) {
		$v = WBWQQ_Records::all( $id );
		$s = self::start( $v );
		return WBWQQ_Kit::opt( 'self' ) && $s && in_array( $v['status'], array( 'pending', 'approved' ), true ) && $s->getTimestamp() - time() >= HOUR_IN_SECONDS * (int) WBWQQ_Kit::opt( 'until_hours' ) && $s->getTimestamp() > time();
	}

	/** The booking page of a customer, or '' when the normal page is asked for. */
	public static function own_page() {
		self::remember();
		$key = WBWQQ_Kit::get( 'wbwqq_booking' );
		if ( '' === $key ) {
			return '';
		}
		$id  = self::by_key( $key );
		$new = '<p class="wbwqq-noprint wbwqq-again"><a href="' . esc_url( WBWQQ_Kit::address() ) . '">' . esc_html__( 'Make a new booking', 'wbw-qq-slug' ) . '</a></p>';
		if ( ! $id ) {
			return '<p class="wbwqq-say is-bad">' . esc_html__( 'This booking does not exist any more.', 'wbw-qq-slug' ) . '</p>' . $new;
		}
		$out = '<h2 class="wbwqq-title">' . esc_html__( 'Your booking', 'wbw-qq-slug' ) . '</h2>' . self::sheet( $id );
		if ( self::may_change( $id ) ) {
			$forms = WBWQQ_Plugin::forms();
			if ( isset( $forms['move'] ) ) {
				$back = WBWQQ_Forms::back( 'move' );
				$out .= '<details class="wbwqq-panel wbwqq-noprint"' . ( $back ? ' open' : '' ) . '><summary>' . esc_html__( 'Choose another time', 'wbw-qq-slug' ) . '</summary>' . WBWQQ_Forms::render( 'move', array(), array( 'key' => $key ), array( 'before' => self::picker( $back ? $back['values'] : array(), $back && isset( $back['wrong']['when'] ) ? $back['wrong']['when'] : '', $key ) ) ) . '</details>';
			}
			$out .= '<div class="wbwqq-noprint">' . WBWQQ_Forms::render( 'cancel', array(), array( 'key' => $key ), array( 'sure' => __( 'Cancel this booking?', 'wbw-qq-slug' ), 'quiet' => true ) ) . '</div>';
		} elseif ( in_array( WBWQQ_Records::get( $id, 'status' ), array( 'pending', 'approved' ), true ) ) {
			$out .= '<p>' . esc_html__( 'To change this booking, please contact us.', 'wbw-qq-slug' ) . '</p>';
		}
		return $out . $new;
	}

	/** Forms on the booking page of a customer. */
	public static function own_forms( $can_move = true ) {
		$out = array(
			'cancel' => array( 'button' => __( 'Cancel booking', 'wbw-qq-slug' ), 'fields' => array(), 'consent' => false, 'call' => array( __CLASS__, 'cancel' ) ),
		);
		return $can_move ? $out + array( 'move' => array( 'button' => __( 'Move booking', 'wbw-qq-slug' ), 'fields' => array(), 'consent' => false, 'call' => array( __CLASS__, 'move' ) ) ) : $out;
	}

	private static function mine( $raw ) {
		$id = self::by_key( isset( $raw['key'] ) ? $raw['key'] : '' );
		return $id && self::may_change( $id ) ? $id : new WP_Error( 'wbwqq', __( 'This booking cannot be changed here any more. Please contact us.', 'wbw-qq-slug' ) );
	}

	public static function cancel( $v, $raw ) {
		$id = self::mine( $raw );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		WBWQQ_Records::set( $id, 'status', 'cancelled' );
		self::team( $id, __( 'Cancelled by the customer', 'wbw-qq-slug' ) );
		self::tell( $id, 'cancelled' );
		return array( 'message' => __( 'Your booking is cancelled.', 'wbw-qq-slug' ), 'url' => self::link( $id ) );
	}

	public static function move( $v, $raw ) {
		$id = self::mine( $raw );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		list( $date, $time ) = self::chosen( $raw );
		if ( ! $date || ! $time ) {
			$text = __( 'Choose a day and a time.', 'wbw-qq-slug' );
			return new WP_Error( 'wbwqq', $text, array( 'when' => $text ) );
		}
		$lock = WBWQQ_Kit::lock( 'booking' );
		$new  = $lock ? self::take( WBWQQ_Plugin::what_of( WBWQQ_Records::all( $id ) ), $date, $time, $id ) : new WP_Error( 'wbwqq', __( 'Many people are booking right now. Please send it again.', 'wbw-qq-slug' ) );
		if ( ! is_wp_error( $new ) ) {
			foreach ( $new + array( 'status' => WBWQQ_Kit::opt( 'auto' ) ? 'approved' : 'pending' ) as $key => $value ) {
				WBWQQ_Records::set( $id, $key, $value );
			}
		}
		WBWQQ_Kit::unlock( $lock );
		if ( is_wp_error( $new ) ) {
			return $new;
		}
		self::team( $id, __( 'Moved by the customer', 'wbw-qq-slug' ) );
		self::tell( $id, 'moved' );
		return array( 'message' => __( 'Your booking has a new time.', 'wbw-qq-slug' ), 'url' => self::link( $id ) );
	}

	/* ------------------------------------------------------------ e-mails */

	private static function team( $id, $what ) {
		$v = WBWQQ_Records::all( $id );
		WBWQQ_Kit::mail( WBWQQ_Kit::team(), $what . ': ' . WBWQQ_Kit::name( $id ) . ' – {site}', WBWQQ_Kit::lines( array( __( 'Status', 'wbw-qq-slug' ) => self::states()[ $v['status'] ] ) + WBWQQ_Plugin::facts_of( $id ) ) . "\n" . __( 'Open it:', 'wbw-qq-slug' ) . ' ' . admin_url( 'post.php?action=edit&post=' . $id ) . "\n", array(), $v['email'] );
	}

	/** Tells the person who does the work. */
	private static function staff( $id ) {
		$to = method_exists( 'WBWQQ_Plugin', 'staff_mail' ) ? WBWQQ_Plugin::staff_mail( WBWQQ_Records::all( $id ) ) : '';
		if ( $to ) {
			WBWQQ_Kit::mail( $to, __( 'A booking for you', 'wbw-qq-slug' ) . ': ' . WBWQQ_Kit::name( $id ) . ' – {site}', WBWQQ_Kit::lines( WBWQQ_Plugin::facts_of( $id ) ) );
		}
	}

	/** Tells the customer. $what: a state, moved or remind. Returns what the dashboard says about it. */
	public static function tell( $id, $what, $always = false ) {
		$text = array(
			'pending'   => array( __( 'We received your booking', 'wbw-qq-slug' ), __( 'Thank you for your booking. It is not confirmed yet. We will check it and send you an e-mail.', 'wbw-qq-slug' ) ),
			'approved'  => array( __( 'Your booking is confirmed', 'wbw-qq-slug' ), __( 'Your booking is confirmed. We look forward to seeing you.', 'wbw-qq-slug' ) ),
			'rejected'  => array( __( 'About your booking', 'wbw-qq-slug' ), __( 'We are sorry, we cannot accept your booking. Please choose another time or contact us.', 'wbw-qq-slug' ) ),
			'cancelled' => array( __( 'Your booking is cancelled', 'wbw-qq-slug' ), __( 'Your booking is cancelled.', 'wbw-qq-slug' ) ),
			'moved'     => array( __( 'Your booking has a new time', 'wbw-qq-slug' ), __( 'Your booking was moved. This is the new time.', 'wbw-qq-slug' ) ),
			'remind'    => array( __( 'A reminder of your booking', 'wbw-qq-slug' ), __( 'This is a reminder of your booking.', 'wbw-qq-slug' ) ),
		);
		$v    = WBWQQ_Records::all( $id );
		if ( ! isset( $text[ $what ] ) || ! $v['email'] || ( ! $always && 'remind' !== $what && ! WBWQQ_Kit::opt( 'tell' ) ) ) {
			return '';
		}
		$open = in_array( $v['status'], array( 'pending', 'approved' ), true );
		if ( 'moved' === $what && 'pending' === $v['status'] ) {
			$text['moved'][1] .= ' ' . __( 'It is not confirmed yet.', 'wbw-qq-slug' );
		}
		/* translators: %s: name of the customer */
		$body = sprintf( __( 'Hello %s,', 'wbw-qq-slug' ), $v['name'] ) . "\n\n" . $text[ $what ][1] . "\n\n" . ( '' !== $v['extra'] ? $v['extra'] . "\n\n" : '' ) . WBWQQ_Kit::lines( WBWQQ_Plugin::facts_of( $id ) );
		$body .= $open ? "\n" . __( 'See, change or print your booking:', 'wbw-qq-slug' ) . "\n" . self::link( $id ) . "\n" : '';
		$sent  = WBWQQ_Kit::mail( $v['email'], $text[ $what ][0] . ' – {site}', $body . "\n{site}\n{url}\n", array(), WBWQQ_Kit::team()[0] );
		if ( ! $sent ) {
			return __( 'Saved, but this website could not send the e-mail to the customer.', 'wbw-qq-slug' );
		}
		if ( 'remind' !== $what ) {
			WBWQQ_Records::set( $id, 'extra', '' );
		}
		/* translators: %s: e-mail address */
		return sprintf( __( 'The customer was told by e-mail: %s', 'wbw-qq-slug' ), $v['email'] );
	}

	/** Reminders for confirmed bookings, each time only once. */
	public static function remind() {
		$hours = (int) WBWQQ_Kit::opt( 'remind' );
		if ( $hours < 1 ) {
			return;
		}
		$end = gmdate( 'Y-m-d', strtotime( WBWQQ_Kit::today() . ' 12:00:00 UTC' ) + HOUR_IN_SECONDS * $hours + DAY_IN_SECONDS );
		foreach ( self::busy( WBWQQ_Kit::today(), $end, 0, array( 'approved' ) ) as $b ) {
			$left = self::start( $b )->getTimestamp() - time();
			$mark = $b['date'] . ' ' . ( isset( $b['time'] ) ? $b['time'] : '' );
			if ( $left > 0 && $left <= HOUR_IN_SECONDS * $hours && get_post_meta( $b['id'], '_wbwqq_reminded', true ) !== $mark ) {
				update_post_meta( $b['id'], '_wbwqq_reminded', $mark );
				// Who booked a moment ago has just had an e-mail.
				if ( time() - get_post_time( 'U', true, $b['id'] ) > 6 * HOUR_IN_SECONDS ) {
					self::tell( $b['id'], 'remind' );
				}
			}
		}
	}

	/* ------------------------------------------------------------ dashboard */

	/** After a booking was saved on its edit screen. The plugin calls this from saved(). */
	public static function saved( $id, $v, $old ) {
		if ( 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		$new   = '' === (string) $old['date'];
		$diff  = array();
		foreach ( $v as $key => $value ) {
			if ( (string) ( is_array( $value ) ? wp_json_encode( $value ) : $value ) !== (string) ( is_array( $old[ $key ] ) ? wp_json_encode( $old[ $key ] ) : $old[ $key ] ) ) {
				$diff[] = $key;
			}
		}
		$place = array_intersect( $diff, WBWQQ_Plugin::place_keys() );
		$again = in_array( 'status', $diff, true ) && ! in_array( $old['status'], self::TAKEN, true );
		if ( in_array( $v['status'], self::TAKEN, true ) && ( $new || $place || $again ) ) {
			$lock = WBWQQ_Kit::lock( 'booking' );
			$why  = WBWQQ_Plugin::clash( $id, $v );
			if ( $why ) {
				if ( $new ) {
					global $wpdb;
					$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- wp_update_post() would save the form a second time.
					clean_post_cache( $id );
				} else {
					foreach ( array_merge( WBWQQ_Plugin::place_keys(), array( 'status' ) ) as $key ) {
						WBWQQ_Records::set( $id, $key, $old[ $key ] );
					}
				}
			}
			WBWQQ_Kit::unlock( $lock );
			if ( $why ) {
				return $why . ' ' . ( $new ? __( 'The booking is saved as a draft and takes no place. Choose another time and publish it.', 'wbw-qq-slug' ) : __( 'The time, the place and the status were not changed.', 'wbw-qq-slug' ) );
			}
		}
		$moved = array_intersect( $diff, array( 'date', 'time', 'until' ) );
		if ( 'approved' === $v['status'] && ( $new || $place || in_array( 'status', $diff, true ) ) ) {
			self::staff( $id );
		}
		if ( $new || in_array( 'status', $diff, true ) ) {
			return self::tell( $id, $v['status'] );
		}
		return $moved && in_array( $v['status'], array( 'pending', 'approved' ), true ) ? self::tell( $id, 'moved' ) : '';
	}

	public static function row_actions( $actions, $post ) {
		if ( self::TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return $actions;
		}
		$s    = WBWQQ_Records::get( $post->ID, 'status' );
		$list = array();
		if ( 'approved' !== $s && 'done' !== $s ) {
			$list['approved'] = __( 'Approve', 'wbw-qq-slug' );
		}
		if ( 'pending' === $s ) {
			$list['rejected'] = __( 'Reject', 'wbw-qq-slug' );
		}
		if ( 'approved' === $s ) {
			$list['done']      = __( 'Done', 'wbw-qq-slug' );
			$list['cancelled'] = __( 'Cancel', 'wbw-qq-slug' );
			$list             += wp_list_pluck( self::more_states(), 1 );
		}
		foreach ( $list as $to => $label ) {
			$actions[ 'wbwqq_' . $to ] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwqq_state&to=' . $to . '&id=' . $post->ID ), 'wbwqq_state' ) ) . '">' . esc_html( $label ) . '</a>';
		}
		$actions['wbwqq_page'] = '<a target="_blank" rel="noopener" href="' . esc_url( self::link( $post->ID ) ) . '">' . esc_html__( 'Customer page', 'wbw-qq-slug' ) . '</a>';
		return $actions;
	}

	public static function set_state() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$to = isset( $_GET['to'] ) ? sanitize_key( $_GET['to'] ) : '';
		check_admin_referer( 'wbwqq_state' );
		if ( ! current_user_can( 'edit_others_posts' ) || self::TYPE !== get_post_type( $id ) || ! isset( self::states()[ $to ] ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-qq-slug' ), 403 );
		}
		$v    = WBWQQ_Records::all( $id );
		$lock = WBWQQ_Kit::lock( 'booking' );
		$why  = in_array( $to, self::TAKEN, true ) && ! in_array( $v['status'], self::TAKEN, true ) ? WBWQQ_Plugin::clash( $id, $v ) : '';
		if ( ! $why && $v['status'] !== $to ) {
			WBWQQ_Records::set( $id, 'status', $to );
		}
		WBWQQ_Kit::unlock( $lock );
		$text = $why;
		if ( ! $why && $v['status'] !== $to ) {
			$told = self::tell( $id, $to );
			$text = WBWQQ_Kit::name( $id ) . ': ' . self::states()[ $to ] . '. ' . $told;
			if ( 'approved' === $to ) {
				self::staff( $id );
			}
		}
		if ( $text ) {
			set_transient( 'wbwqq_notes_' . get_current_user_id(), array( 'more' => $text ), 5 * MINUTE_IN_SECONDS );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=' . self::TYPE ) );
		exit;
	}

	public static function menu() {
		self::$hook = add_submenu_page( 'edit.php?post_type=' . key( WBWQQ_Plugin::types() ), __( 'Calendar', 'wbw-qq-slug' ), __( 'Calendar', 'wbw-qq-slug' ), 'edit_others_posts', 'wbwqq-calendar', array( __CLASS__, 'calendar' ), 1 );
	}

	public static function assets( $hook ) {
		if ( $hook === self::$hook ) {
			wp_enqueue_style( 'wbwqq-slots' );
			wp_enqueue_style( 'wbwqq-admin', WBWQQ_URL . 'assets/admin.css', array(), WBWQQ_VERSION );
		}
	}

	/** The month with all bookings. */
	public static function calendar() {
		$month = WBWQQ_Kit::get( 'month' );
		$first = WBWQQ_Kit::date( $month . '-01' );
		$first = $first ? $first : substr( WBWQQ_Kit::today(), 0, 8 ) . '01';
		$last  = gmdate( 'Y-m-t', strtotime( $first . ' 12:00:00 UTC' ) );
		$url   = admin_url( 'edit.php?post_type=' . key( WBWQQ_Plugin::types() ) . '&page=wbwqq-calendar' );
		$today = WBWQQ_Kit::today();
		$week  = gmdate( 'Y-m-d', strtotime( $today . ' 12:00:00 UTC' ) + 6 * DAY_IN_SECONDS );
		$wait  = count( get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_wbwqq_status', 'meta_value' => 'pending' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$tiles = array(
			array( $wait, __( 'waiting for approval', 'wbw-qq-slug' ), admin_url( 'edit.php?post_type=' . self::TYPE . '&wbwqq_by_status=pending' ) ),
			array( count( self::busy( $today, $today, 0, array( 'pending', 'approved' ) ) ), __( 'today', 'wbw-qq-slug' ), '' ),
			array( count( self::busy( $today, $week, 0, array( 'pending', 'approved' ) ) ), __( 'in the next 7 days', 'wbw-qq-slug' ), '' ),
		);
		$by    = array();
		foreach ( self::busy( $first, $last ) as $b ) {
			foreach ( isset( $b['until'] ) ? self::dates( max( $first, $b['date'] ), min( $last, $b['until'] ) ) : array( $b['date'] ) as $d ) {
				$by[ $d ][] = $b;
			}
		}
		$at    = static function ( $n ) use ( $first, $url ) {
			return add_query_arg( 'month', substr( WBWQQ_Kit::add_months( $first, $n ), 0, 7 ), $url );
		};
		echo '<div class="wrap wbwqq-cal"><h1 class="wp-heading-inline">' . esc_html__( 'Calendar', 'wbw-qq-slug' ) . '</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::TYPE ) ) . '">' . esc_html__( 'Add booking', 'wbw-qq-slug' ) . '</a><hr class="wp-header-end"><ul class="wbwqq-tiles">';
		foreach ( $tiles as $t ) {
			echo '<li><strong>' . esc_html( number_format_i18n( $t[0] ) ) . '</strong> ' . ( $t[2] ? '<a href="' . esc_url( $t[2] ) . '">' . esc_html( $t[1] ) . '</a>' : esc_html( $t[1] ) ) . '</li>';
		}
		echo '</ul><div class="wbwqq-month"><a class="button" href="' . esc_url( $at( -1 ) ) . '">← ' . esc_html__( 'Earlier', 'wbw-qq-slug' ) . '</a><h2>' . esc_html( WBWQQ_Kit::day( $first, 'F Y' ) ) . '</h2><a class="button" href="' . esc_url( $at( 1 ) ) . '">' . esc_html__( 'Later', 'wbw-qq-slug' ) . ' →</a></div><table class="widefat"><thead><tr>';
		$start = (int) get_option( 'start_of_week' );
		for ( $i = 0; $i < 7; $i++ ) {
			$n = ( $start + $i ) % 7;
			echo '<th scope="col">' . esc_html( self::weekdays()[ $n ? $n : 7 ] ) . '</th>';
		}
		echo '</tr></thead><tbody><tr>';
		$lead = ( (int) gmdate( 'w', strtotime( $first . ' 12:00:00 UTC' ) ) - $start + 7 ) % 7;
		echo $lead ? '<td class="is-out" colspan="' . (int) $lead . '"></td>' : '';
		$col = $lead;
		foreach ( self::dates( $first, $last ) as $d ) {
			if ( 7 === $col ) {
				echo '</tr><tr>';
				$col = 0;
			}
			++$col;
			echo '<td class="' . ( $d === $today ? 'is-today' : '' ) . ( self::is_closed( $d, WBWQQ_Kit::opt( 'closed' ) ) ? ' is-closed' : '' ) . '"><span class="wbwqq-date">' . (int) substr( $d, 8 ) . ( self::is_closed( $d, WBWQQ_Kit::opt( 'closed' ) ) ? ' <small>' . esc_html__( 'closed', 'wbw-qq-slug' ) . '</small>' : '' ) . '</span>';
			$list = isset( $by[ $d ] ) ? $by[ $d ] : array();
			usort(
				$list,
				static function ( $a, $b ) {
					return strcmp( isset( $a['time'] ) ? $a['time'] : '', isset( $b['time'] ) ? $b['time'] : '' );
				}
			);
			foreach ( $list as $b ) {
				echo '<a class="wbwqq-item is-' . esc_attr( $b['status'] ) . '" href="' . esc_url( admin_url( 'post.php?action=edit&post=' . $b['id'] ) ) . '">' . esc_html( WBWQQ_Plugin::short( $b, $d ) ) . '<span class="screen-reader-text"> (' . esc_html( self::states()[ $b['status'] ] ) . ')</span></a>';
			}
			echo '</td>';
		}
		echo $col < 7 ? '<td class="is-out" colspan="' . (int) ( 7 - $col ) . '"></td>' : '';
		echo '</tr></tbody></table><p class="wbwqq-key"><span class="wbwqq-item is-pending">' . esc_html( self::states()['pending'] ) . '</span> <span class="wbwqq-item is-approved">' . esc_html( self::states()['approved'] ) . '</span> <span class="wbwqq-item is-done">' . esc_html( self::states()['done'] ) . '</span></p></div>';
	}
}
