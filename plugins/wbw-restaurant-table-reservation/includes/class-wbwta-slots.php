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
 * @package WBWTA
 */

defined( 'ABSPATH' ) || exit;

class WBWTA_Slots {

	const TYPE = 'wbwta_booking';

	/** Bookings with these states take a place. */
	const TAKEN = array( 'pending', 'approved', 'done' );

	private static $hook = '';

	public static function init() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . 'wbwta_slots', array( __CLASS__, 'ajax' ) );
		}
		add_action( 'init', array( __CLASS__, 'register' ), 12 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 21 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwta_state', array( __CLASS__, 'set_state' ) );
		add_action( 'wbwta_cron', array( __CLASS__, 'remind' ) );
		add_action( 'template_redirect', array( __CLASS__, 'private_page' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	public static function register() {
		wp_register_style( 'wbwta-slots', WBWTA_URL . 'assets/slots.css', array(), WBWTA_VERSION );
		wp_register_script( 'wbwta-slots', WBWTA_URL . 'assets/slots.js', array( 'wbwta' ), WBWTA_VERSION, true );
	}

	/* ------------------------------------------------------------ settings */

	private static function weekdays() {
		return array(
			1 => __( 'Monday', 'wbw-restaurant-table-reservation' ),
			2 => __( 'Tuesday', 'wbw-restaurant-table-reservation' ),
			3 => __( 'Wednesday', 'wbw-restaurant-table-reservation' ),
			4 => __( 'Thursday', 'wbw-restaurant-table-reservation' ),
			5 => __( 'Friday', 'wbw-restaurant-table-reservation' ),
			6 => __( 'Saturday', 'wbw-restaurant-table-reservation' ),
			7 => __( 'Sunday', 'wbw-restaurant-table-reservation' ),
		);
	}

	/** Opening hours for each weekday, and how far apart the times are. */
	public static function hour_fields( $hours = '09:00-17:00' ) {
		$out = array();
		foreach ( self::weekdays() as $n => $day ) {
			$out[ 'day_' . $n ] = array( 'type' => 'text', 'label' => $day, 'default' => $n < 6 ? $hours : '', 'max' => 100, 'resolve' => array( __CLASS__, 'clean_hours' ) );
		}
		$out['day_1']['help'] = __( 'For example 09:00-17:00, or 09:00-12:00, 13:00-18:00 with a break. Empty: closed.', 'wbw-restaurant-table-reservation' );
		$out['step']          = array( 'type' => 'choice', 'label' => __( 'A time every', 'wbw-restaurant-table-reservation' ), 'default' => '30', 'options' => array() );
		foreach ( array( 10, 15, 20, 30, 45, 60, 90, 120, 180, 240 ) as $m ) {
			$out['step']['options'][ (string) $m ] = self::span( $m );
		}
		$out['notice'] = array( 'type' => 'whole', 'label' => __( 'Book at least this long before', 'wbw-restaurant-table-reservation' ), 'unit' => __( 'hours', 'wbw-restaurant-table-reservation' ), 'default' => 12, 'min' => 0, 'max' => 2000 );
		return $out + self::date_fields();
	}

	public static function date_fields() {
		return array(
			'ahead'  => array( 'type' => 'whole', 'label' => __( 'Bookings are open for the next', 'wbw-restaurant-table-reservation' ), 'unit' => __( 'days', 'wbw-restaurant-table-reservation' ), 'default' => 60, 'min' => 1, 'max' => 730 ),
			'closed' => array( 'type' => 'lines', 'label' => __( 'Holidays and closed dates', 'wbw-restaurant-table-reservation' ), 'default' => '', 'rows' => 5, 'max' => 10000, 'help' => __( 'One on each line: 2027-05-01, or 2027-07-10 to 2027-07-24, or 12-25 for every year. You can add a note: 12-25 | Christmas.', 'wbw-restaurant-table-reservation' ) ),
		);
	}

	/** Approval, changes by customers and e-mails. */
	public static function rule_fields( $can_move = true ) {
		return array(
			'auto'        => array( 'type' => 'check', 'label' => __( 'Approval', 'wbw-restaurant-table-reservation' ), 'text' => __( 'Confirm new bookings automatically', 'wbw-restaurant-table-reservation' ), 'default' => 0 ),
			'self'        => array( 'type' => 'check', 'label' => __( 'Changes by customers', 'wbw-restaurant-table-reservation' ), 'text' => $can_move ? __( 'Customers can cancel their booking or choose another time', 'wbw-restaurant-table-reservation' ) : __( 'Customers can cancel their booking', 'wbw-restaurant-table-reservation' ), 'default' => 1 ),
			'until_hours' => array( 'type' => 'whole', 'label' => __( 'Changes are possible until', 'wbw-restaurant-table-reservation' ), 'unit' => __( 'hours before', 'wbw-restaurant-table-reservation' ), 'default' => 24, 'min' => 0, 'max' => 2000 ),
			'tell'        => array( 'type' => 'check', 'label' => __( 'News for customers', 'wbw-restaurant-table-reservation' ), 'text' => __( 'E-mail customers when their booking is confirmed, rejected, moved or cancelled', 'wbw-restaurant-table-reservation' ), 'default' => 1 ),
			'remind'      => array( 'type' => 'whole', 'label' => __( 'Reminder e-mail', 'wbw-restaurant-table-reservation' ), 'unit' => __( 'hours before', 'wbw-restaurant-table-reservation' ), 'default' => 24, 'min' => 0, 'max' => 336, 'help' => __( 'For confirmed bookings. 0 sends none.', 'wbw-restaurant-table-reservation' ) ),
		);
	}

	/** "9-12:30,13:00 – 17" becomes "09:00-12:30, 13:00-17:00". */
	public static function clean_hours( $v ) {
		$out  = array();
		$last = -1;
		foreach ( explode( ',', $v ) as $part ) {
			if ( ! preg_match( '/^\s*(\d{1,2})(?:[:.](\d{2}))?\s*(?:-|–|—|to)\s*(\d{1,2})(?:[:.](\d{2}))?\s*$/uD', $part, $m ) ) {
				return new WP_Error( 'wbwta', __( 'Write hours like 09:00-17:00.', 'wbw-restaurant-table-reservation' ) );
			}
			$a = (int) $m[1] * 60 + (int) $m[2];
			$b = (int) $m[3] * 60 + ( isset( $m[4] ) ? (int) $m[4] : 0 );
			if ( $a >= $b || $b > 1440 || $a < $last || (int) $m[2] > 59 || ( isset( $m[4] ) && (int) $m[4] > 59 ) ) {
				return new WP_Error( 'wbwta', __( 'The hours must follow each other, like 09:00-12:00, 13:00-17:00.', 'wbw-restaurant-table-reservation' ) );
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
		return WBWTA_Kit::date( $m[1] ) && WBWTA_Kit::date( $to ) && $to >= $m[1] ? array( $m[1], $to ) : null;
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
			add_settings_error( WBWTA_Kit::OPTION, 'wbwta_closed', sprintf( __( 'These closed dates cannot be read and are not used: %s', 'wbw-restaurant-table-reservation' ), implode( '; ', array_slice( $bad, 0, 5 ) ) ) );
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
			$out[] = sprintf( __( '%s h', 'wbw-restaurant-table-reservation' ), number_format_i18n( intdiv( $m, 60 ) ) );
		}
		if ( $m % 60 || ! $out ) {
			/* translators: %s: number of minutes */
			$out[] = sprintf( __( '%s min', 'wbw-restaurant-table-reservation' ), number_format_i18n( $m % 60 ) );
		}
		return implode( ' ', $out );
	}

	/** The moment a booking starts, in the time zone of the website. */
	private static function start( $v ) {
		return WBWTA_Kit::date( $v['date'] ) ? new DateTimeImmutable( $v['date'] . ' ' . ( empty( $v['time'] ) ? '00:00' : $v['time'] ), wp_timezone() ) : null;
	}

	public static function last_day() {
		return gmdate( 'Y-m-d', strtotime( WBWTA_Kit::today() . ' 12:00:00 UTC' ) + DAY_IN_SECONDS * (int) WBWTA_Kit::opt( 'ahead' ) );
	}

	/** Opening hours of a date in minutes: list of array( from, to ). */
	private static function windows( $date, $what ) {
		if ( self::is_closed( $date, WBWTA_Kit::opt( 'closed' ) ) || ( method_exists( 'WBWTA_Plugin', 'open_on' ) && ! WBWTA_Plugin::open_on( $what, $date ) ) ) {
			return array();
		}
		$out = array();
		foreach ( array_filter( explode( ', ', (string) WBWTA_Kit::opt( 'day_' . gmdate( 'N', strtotime( $date . ' 12:00:00 UTC' ) ) ) ) ) as $part ) {
			$out[] = array( self::minutes( $part ), self::minutes( substr( $part, 6 ) ) );
		}
		return $out;
	}

	/** Bookings that take a place between two dates: list of values with their id. */
	public static function busy( $from, $to, $skip = 0, $states = self::TAKEN ) {
		$fields = WBWTA_Records::type( self::TYPE )['fields'];
		$meta   = isset( $fields['until'] ) ? array( array( 'key' => '_wbwta_date', 'value' => $to, 'compare' => '<=' ), array( 'key' => '_wbwta_until', 'value' => $from, 'compare' => '>=' ) ) : array( array( 'key' => '_wbwta_date', 'value' => array( $from, $to ), 'compare' => 'BETWEEN' ) );
		$out    = array();
		foreach ( get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'meta_query' => $meta ) ) as $p ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			$v = array( 'id' => $p->ID ) + WBWTA_Records::all( $p->ID );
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
		$len  = max( 1, (int) WBWTA_Plugin::length( $what ) );
		$step = max( 5, (int) WBWTA_Kit::opt( 'step' ) );
		$soon = time() + HOUR_IN_SECONDS * (int) WBWTA_Kit::opt( 'notice' );
		if ( $date < WBWTA_Kit::today() || $date > self::last_day() ) {
			return $out;
		}
		foreach ( self::windows( $date, $what ) as $w ) {
			// A restaurant takes guests until the last arrival, however long they stay.
			$last = method_exists( 'WBWTA_Plugin', 'arrivals' ) ? min( $w[1], 1439 ) : $w[1] - $len;
			for ( $t = $w[0]; $t <= $last; $t += $step ) {
				if ( self::start( array( 'date' => $date, 'time' => self::clock( $t ) ) )->getTimestamp() >= $soon && false !== WBWTA_Plugin::fits( $what, $date, $t, $t + $len, $busy ) ) {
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
				? sprintf( __( 'This time is not free. Free times on this day: %s.', 'wbw-restaurant-table-reservation' ), implode( ', ', array_map( array( 'WBWTA_Kit', 'hour' ), array_slice( $times, 0, 20 ) ) ) )
				: __( 'There are no free times on this day. Please choose another day.', 'wbw-restaurant-table-reservation' );
			return new WP_Error( 'wbwta', $text, array( 'when' => $text ) );
		}
		$len = (int) WBWTA_Plugin::length( $what );
		$at  = self::minutes( $time );
		return array( 'date' => $date, 'time' => $time, 'minutes' => (string) $len ) + WBWTA_Plugin::fits( $what, $date, $at, $at + $len, $busy );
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
		$what = $id && method_exists( 'WBWTA_Plugin', 'what_of' ) ? WBWTA_Plugin::what_of( WBWTA_Records::all( $id ) ) : WBWTA_Plugin::what( $raw );
		if ( is_wp_error( $what ) ) {
			wp_send_json( array( 'ok' => false, 'message' => $what->get_error_message() ) );
		}
		if ( isset( $_GET['quote'] ) && method_exists( 'WBWTA_Plugin', 'quote' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$html = WBWTA_Plugin::quote( $what, WBWTA_Kit::get( 'from' ), WBWTA_Kit::get( 'to' ) );
			wp_send_json( is_wp_error( $html ) ? array( 'ok' => false, 'message' => $html->get_error_message() ) : array( 'ok' => true, 'html' => $html ) );
		}
		$first = WBWTA_Kit::date( $month . '-01' );
		if ( ! $first ) {
			wp_send_json( array( 'ok' => false, 'message' => __( 'Choose a month.', 'wbw-restaurant-table-reservation' ) ) );
		}
		$from = max( $first, WBWTA_Kit::today() );
		$to   = min( gmdate( 'Y-m-t', strtotime( $first . ' 12:00:00 UTC' ) ), self::last_day() );
		$days = array();
		if ( $from <= $to ) {
			// The day before the first one matters for vehicles that come back on the first day.
			$busy = self::busy( gmdate( 'Y-m-d', strtotime( $from . ' 12:00:00 UTC' ) - DAY_IN_SECONDS ), $to, $id );
			if ( method_exists( 'WBWTA_Plugin', 'days' ) ) {
				$days = WBWTA_Plugin::days( $what, $from, $to, $busy );
			} else {
				foreach ( self::dates( $from, $to ) as $date ) {
					$times = self::free( $what, $date, $busy );
					if ( $times ) {
						$days[ $date ] = array_map(
							static function ( $t ) {
								return array( $t, WBWTA_Kit::hour( $t ) );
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
		wp_enqueue_style( 'wbwta-slots' );
		wp_enqueue_script( 'wbwta-slots' );
		if ( ! wp_scripts()->get_data( 'wbwta-slots', 'data' ) ) {
			wp_localize_script(
				'wbwta-slots',
				'WBWTA_SLOTS',
				array(
					'prev'    => __( 'Earlier month', 'wbw-restaurant-table-reservation' ),
					'next'    => __( 'Later month', 'wbw-restaurant-table-reservation' ),
					'loading' => __( 'Looking for free times…', 'wbw-restaurant-table-reservation' ),
					'none'    => __( 'Nothing is free in this month. Try the next one.', 'wbw-restaurant-table-reservation' ),
					'day'     => __( 'Choose a day.', 'wbw-restaurant-table-reservation' ),
					/* translators: {day} is replaced by a date */
					'times'   => __( 'Free times on {day}', 'wbw-restaurant-table-reservation' ),
					/* translators: 1: {day} is replaced by a date, {time} by a time */
					'chosen'  => __( 'Chosen: {day}, {time}', 'wbw-restaurant-table-reservation' ),
					'busy'    => __( 'not free', 'wbw-restaurant-table-reservation' ),
					'back'    => __( 'only to return', 'wbw-restaurant-table-reservation' ),
					'start'   => __( 'Choose the first day.', 'wbw-restaurant-table-reservation' ),
					'end'     => __( 'Now choose the last day.', 'wbw-restaurant-table-reservation' ),
					/* translators: {a} and {b} are replaced by dates */
					'range'   => __( 'Chosen: {a} to {b}', 'wbw-restaurant-table-reservation' ),
					'gap'     => __( 'One of the days between is not free. Choose the first day again.', 'wbw-restaurant-table-reservation' ),
					'failed'  => __( 'The calendar could not be loaded. Reload the page.', 'wbw-restaurant-table-reservation' ),
				)
			);
		}
		$date = array( 'type' => 'date', 'label' => $range ? __( 'Pickup date', 'wbw-restaurant-table-reservation' ) : __( 'Date', 'wbw-restaurant-table-reservation' ), 'required' => true, 'min' => WBWTA_Kit::today(), 'max' => self::last_day() );
		$in   = WBWTA_Kit::field( 'date', $date, isset( $values['date'] ) ? $values['date'] : '' );
		if ( $range ) {
			$in .= WBWTA_Kit::field( 'until', array( 'label' => __( 'Return date', 'wbw-restaurant-table-reservation' ) ) + $date, isset( $values['until'] ) ? $values['until'] : '' );
		} else {
			$all = array();
			for ( $n = 1; $n < 8; $n++ ) {
				foreach ( array_filter( explode( ', ', (string) WBWTA_Kit::opt( 'day_' . $n ) ) ) as $part ) {
					for ( $t = self::minutes( $part ); $t < min( 1440, self::minutes( substr( $part, 6 ) ) + ( method_exists( 'WBWTA_Plugin', 'arrivals' ) ? 1 : 0 ) ); $t += max( 5, (int) WBWTA_Kit::opt( 'step' ) ) ) {
						$all[ self::clock( $t ) ] = WBWTA_Kit::hour( self::clock( $t ) );
					}
				}
			}
			ksort( $all );
			$in .= WBWTA_Kit::field( 'time', array( 'type' => 'choice', 'label' => __( 'Time', 'wbw-restaurant-table-reservation' ), 'required' => true, 'options' => $all ), isset( $values['time'] ) ? $values['time'] : '' );
		}
		return '<div class="wbwta-when" data-field="when" data-wbwta-when="' . ( $range ? 'range' : 'time' ) . '" data-from="' . esc_attr( WBWTA_Kit::today() ) . '" data-to="' . esc_attr( self::last_day() ) . '" data-week="' . (int) get_option( 'start_of_week' ) . '" data-key="' . esc_attr( $key ) . '" data-month="' . esc_attr( $key ? substr( (string) WBWTA_Records::get( self::by_key( $key ), 'date' ), 0, 7 ) : '' ) . '"><div class="wbwta-grid" data-plain>' . $in . '</div><p class="wbwta-err"' . ( $wrong ? '' : ' hidden' ) . '>' . esc_html( $wrong ) . '</p></div>';
	}

	/** The date and time that were typed: values, or what is wrong. */
	public static function chosen( $raw ) {
		$date = WBWTA_Kit::date( isset( $raw['date'] ) ? $raw['date'] : '' );
		$time = isset( $raw['time'] ) && is_string( $raw['time'] ) && preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/D', $raw['time'] ) ? $raw['time'] : '';
		return array( $date, $time );
	}

	/* ------------------------------------------------------------ bookings */

	public static function states() {
		return array(
			'pending'   => __( 'Waiting for approval', 'wbw-restaurant-table-reservation' ),
			'approved'  => __( 'Confirmed', 'wbw-restaurant-table-reservation' ),
			'done'      => __( 'Done', 'wbw-restaurant-table-reservation' ),
			'rejected'  => __( 'Rejected', 'wbw-restaurant-table-reservation' ),
			'cancelled' => __( 'Cancelled', 'wbw-restaurant-table-reservation' ),
		) + wp_list_pluck( self::more_states(), 0 );
	}

	private static function more_states() {
		return method_exists( 'WBWTA_Plugin', 'more_states' ) ? WBWTA_Plugin::more_states() : array();
	}

	public static function work_fields() {
		return array(
			'status' => array( 'group' => 'work', 'type' => 'choice', 'label' => __( 'Status', 'wbw-restaurant-table-reservation' ), 'empty' => false, 'default' => 'approved', 'column' => true, 'filter' => true, 'options' => self::states() ),
			'extra'  => array( 'group' => 'work', 'type' => 'area', 'label' => __( 'Message to the customer', 'wbw-restaurant-table-reservation' ), 'rows' => 3, 'max' => 2000, 'help' => __( 'Goes into the next e-mail about this booking, for example why it was rejected or moved.', 'wbw-restaurant-table-reservation' ) ),
			'note'   => array( 'group' => 'work', 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-restaurant-table-reservation' ), 'rows' => 3, 'help' => __( 'The customer does not see them.', 'wbw-restaurant-table-reservation' ) ),
		);
	}

	public static function person_fields() {
		return array(
			'name'    => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-table-reservation' ), 'required' => true, 'max' => 100 ),
			'email'   => array( 'group' => 'person', 'type' => 'email', 'label' => __( 'E-mail', 'wbw-restaurant-table-reservation' ), 'help' => __( 'Without it the customer gets no e-mails.', 'wbw-restaurant-table-reservation' ) ),
			'phone'   => array( 'group' => 'person', 'type' => 'tel', 'label' => __( 'Phone', 'wbw-restaurant-table-reservation' ), 'column' => true ),
			'message' => array( 'group' => 'person', 'type' => 'area', 'label' => __( 'Message from the customer', 'wbw-restaurant-table-reservation' ), 'rows' => 3 ),
		);
	}

	/**
	 * Stores a booking while nobody else can take the same place.
	 *
	 * @param array    $values Checked values from the form.
	 * @param callable $find   Returns the values for time and place, or a WP_Error.
	 */
	public static function book( $values, $find ) {
		$lock = WBWTA_Kit::lock( 'booking' );
		if ( ! $lock ) {
			return new WP_Error( 'wbwta', __( 'Many people are booking right now. Please send it again.', 'wbw-restaurant-table-reservation' ) );
		}
		$more = call_user_func( $find );
		if ( is_wp_error( $more ) ) {
			WBWTA_Kit::unlock( $lock );
			return $more;
		}
		$id = WBWTA_Records::add( self::TYPE, array( 'status' => WBWTA_Kit::opt( 'auto' ) ? 'approved' : 'pending' ) + $more + $values );
		WBWTA_Kit::unlock( $lock );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwta', __( 'Your booking could not be saved. Please call us.', 'wbw-restaurant-table-reservation' ) );
		}
		$page = isset( $_POST['wbwta_page'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['wbwta_page'] ) ), '' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WBWTA_Forms checked the nonce.
		if ( $page ) {
			update_post_meta( $id, '_wbwta_home', remove_query_arg( array( 'wbwta_back', 'wbwta_booking' ), $page ) );
		}
		$v = WBWTA_Records::all( $id );
		self::team( $id, __( 'New booking', 'wbw-restaurant-table-reservation' ) );
		if ( WBWTA_Kit::opt( 'send_copy' ) ) {
			self::tell( $id, $v['status'], true );
		}
		if ( 'approved' === $v['status'] ) {
			self::staff( $id );
		}
		return $id;
	}

	/** What the customer sees after booking. */
	public static function thanks( $id ) {
		return array( 'message' => WBWTA_Kit::opt( 'thanks' ), 'html' => self::sheet( $id ) . '<p class="wbwta-noprint"><a href="' . esc_url( self::link( $id ) ) . '">' . esc_html__( 'Open your booking page', 'wbw-restaurant-table-reservation' ) . '</a> – ' . esc_html__( 'keep this address to see, change or print your booking.', 'wbw-restaurant-table-reservation' ) . '</p>' );
	}

	/* ------------------------------------------------------------ the customer's own page */

	private static function secret( $id ) {
		$key = (string) get_post_meta( $id, '_wbwta_secret', true );
		if ( '' === $key ) {
			$key = wp_generate_password( 32, false );
			update_post_meta( $id, '_wbwta_secret', $key );
		}
		return $key;
	}

	/** The address where a customer sees the booking. Nobody can guess it. */
	public static function link( $id ) {
		$home = (string) get_post_meta( $id, '_wbwta_home', true );
		if ( '' === $home ) {
			$page = (int) get_option( 'wbwta_store' );
			$home = $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : home_url( '/' );
		}
		return add_query_arg( 'wbwta_booking', self::secret( $id ), $home );
	}

	/** Remembers a page with the form, for bookings that are added in the dashboard. */
	private static function remember() {
		$id = is_singular() ? (int) get_queried_object_id() : 0;
		if ( $id && 'publish' === get_post_status( $id ) && 'publish' !== get_post_status( (int) get_option( 'wbwta_store' ) ) ) {
			update_option( 'wbwta_store', $id, false );
		}
	}

	public static function by_key( $key ) {
		if ( ! is_string( $key ) || ! preg_match( '/^[A-Za-z0-9]{32}$/D', $key ) ) {
			return 0;
		}
		$ids = get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wbwta_secret', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return $ids && hash_equals( (string) get_post_meta( $ids[0], '_wbwta_secret', true ), $key ) ? $ids[0] : 0;
	}

	public static function private_page() {
		if ( '' !== WBWTA_Kit::get( 'wbwta_booking' ) ) {
			nocache_headers();
			header( 'Referrer-Policy: no-referrer' );
		}
	}

	/** One booking is private, so search engines leave out that address. The page itself is not affected. */
	public static function robots( $robots ) {
		if ( '' !== WBWTA_Kit::get( 'wbwta_booking' ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	/** Details of a booking for the customer. */
	public static function sheet( $id ) {
		$s    = WBWTA_Records::get( $id, 'status' );
		$tone = array( 'pending' => 'warn', 'approved' => 'good', 'done' => 'plain', 'rejected' => 'bad', 'cancelled' => 'bad' );
		return '<div class="wbwta-booking"><p>' . WBWTA_Kit::badge( self::states()[ $s ], isset( $tone[ $s ] ) ? $tone[ $s ] : 'plain' ) . '</p>' . WBWTA_Kit::facts( WBWTA_Plugin::facts_of( $id ), 'is-box' ) . '<p class="wbwta-noprint">' . WBWTA_Kit::print_button( __( 'Print booking', 'wbw-restaurant-table-reservation' ) ) . '</p></div>';
	}

	private static function may_change( $id ) {
		$v = WBWTA_Records::all( $id );
		$s = self::start( $v );
		return WBWTA_Kit::opt( 'self' ) && $s && in_array( $v['status'], array( 'pending', 'approved' ), true ) && $s->getTimestamp() - time() >= HOUR_IN_SECONDS * (int) WBWTA_Kit::opt( 'until_hours' ) && $s->getTimestamp() > time();
	}

	/** The booking page of a customer, or '' when the normal page is asked for. */
	public static function own_page() {
		self::remember();
		$key = WBWTA_Kit::get( 'wbwta_booking' );
		if ( '' === $key ) {
			return '';
		}
		$id  = self::by_key( $key );
		$new = '<p class="wbwta-noprint wbwta-again"><a href="' . esc_url( WBWTA_Kit::address() ) . '">' . esc_html__( 'Make a new booking', 'wbw-restaurant-table-reservation' ) . '</a></p>';
		if ( ! $id ) {
			return '<p class="wbwta-say is-bad">' . esc_html__( 'This booking does not exist any more.', 'wbw-restaurant-table-reservation' ) . '</p>' . $new;
		}
		$out = '<h2 class="wbwta-title">' . esc_html__( 'Your booking', 'wbw-restaurant-table-reservation' ) . '</h2>' . self::sheet( $id );
		if ( self::may_change( $id ) ) {
			$forms = WBWTA_Plugin::forms();
			if ( isset( $forms['move'] ) ) {
				$back = WBWTA_Forms::back( 'move' );
				$out .= '<details class="wbwta-panel wbwta-noprint"' . ( $back ? ' open' : '' ) . '><summary>' . esc_html__( 'Choose another time', 'wbw-restaurant-table-reservation' ) . '</summary>' . WBWTA_Forms::render( 'move', array(), array( 'key' => $key ), array( 'before' => self::picker( $back ? $back['values'] : array(), $back && isset( $back['wrong']['when'] ) ? $back['wrong']['when'] : '', $key ) ) ) . '</details>';
			}
			$out .= '<div class="wbwta-noprint">' . WBWTA_Forms::render( 'cancel', array(), array( 'key' => $key ), array( 'sure' => __( 'Cancel this booking?', 'wbw-restaurant-table-reservation' ), 'quiet' => true ) ) . '</div>';
		} elseif ( in_array( WBWTA_Records::get( $id, 'status' ), array( 'pending', 'approved' ), true ) ) {
			$out .= '<p>' . esc_html__( 'To change this booking, please contact us.', 'wbw-restaurant-table-reservation' ) . '</p>';
		}
		return $out . $new;
	}

	/** Forms on the booking page of a customer. */
	public static function own_forms( $can_move = true ) {
		$out = array(
			'cancel' => array( 'button' => __( 'Cancel booking', 'wbw-restaurant-table-reservation' ), 'fields' => array(), 'consent' => false, 'call' => array( __CLASS__, 'cancel' ) ),
		);
		return $can_move ? $out + array( 'move' => array( 'button' => __( 'Move booking', 'wbw-restaurant-table-reservation' ), 'fields' => array(), 'consent' => false, 'call' => array( __CLASS__, 'move' ) ) ) : $out;
	}

	private static function mine( $raw ) {
		$id = self::by_key( isset( $raw['key'] ) ? $raw['key'] : '' );
		return $id && self::may_change( $id ) ? $id : new WP_Error( 'wbwta', __( 'This booking cannot be changed here any more. Please contact us.', 'wbw-restaurant-table-reservation' ) );
	}

	public static function cancel( $v, $raw ) {
		$id = self::mine( $raw );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		WBWTA_Records::set( $id, 'status', 'cancelled' );
		self::team( $id, __( 'Cancelled by the customer', 'wbw-restaurant-table-reservation' ) );
		self::tell( $id, 'cancelled' );
		return array( 'message' => __( 'Your booking is cancelled.', 'wbw-restaurant-table-reservation' ), 'url' => self::link( $id ) );
	}

	public static function move( $v, $raw ) {
		$id = self::mine( $raw );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		list( $date, $time ) = self::chosen( $raw );
		if ( ! $date || ! $time ) {
			$text = __( 'Choose a day and a time.', 'wbw-restaurant-table-reservation' );
			return new WP_Error( 'wbwta', $text, array( 'when' => $text ) );
		}
		$lock = WBWTA_Kit::lock( 'booking' );
		$new  = $lock ? self::take( WBWTA_Plugin::what_of( WBWTA_Records::all( $id ) ), $date, $time, $id ) : new WP_Error( 'wbwta', __( 'Many people are booking right now. Please send it again.', 'wbw-restaurant-table-reservation' ) );
		if ( ! is_wp_error( $new ) ) {
			foreach ( $new + array( 'status' => WBWTA_Kit::opt( 'auto' ) ? 'approved' : 'pending' ) as $key => $value ) {
				WBWTA_Records::set( $id, $key, $value );
			}
		}
		WBWTA_Kit::unlock( $lock );
		if ( is_wp_error( $new ) ) {
			return $new;
		}
		self::team( $id, __( 'Moved by the customer', 'wbw-restaurant-table-reservation' ) );
		self::tell( $id, 'moved' );
		return array( 'message' => __( 'Your booking has a new time.', 'wbw-restaurant-table-reservation' ), 'url' => self::link( $id ) );
	}

	/* ------------------------------------------------------------ e-mails */

	private static function team( $id, $what ) {
		$v = WBWTA_Records::all( $id );
		WBWTA_Kit::mail( WBWTA_Kit::team(), $what . ': ' . WBWTA_Kit::name( $id ) . ' – {site}', WBWTA_Kit::lines( array( __( 'Status', 'wbw-restaurant-table-reservation' ) => self::states()[ $v['status'] ] ) + WBWTA_Plugin::facts_of( $id ) ) . "\n" . __( 'Open it:', 'wbw-restaurant-table-reservation' ) . ' ' . admin_url( 'post.php?action=edit&post=' . $id ) . "\n", array(), $v['email'] );
	}

	/** Tells the person who does the work. */
	private static function staff( $id ) {
		$to = method_exists( 'WBWTA_Plugin', 'staff_mail' ) ? WBWTA_Plugin::staff_mail( WBWTA_Records::all( $id ) ) : '';
		if ( $to ) {
			WBWTA_Kit::mail( $to, __( 'A booking for you', 'wbw-restaurant-table-reservation' ) . ': ' . WBWTA_Kit::name( $id ) . ' – {site}', WBWTA_Kit::lines( WBWTA_Plugin::facts_of( $id ) ) );
		}
	}

	/** Tells the customer. $what: a state, moved or remind. Returns what the dashboard says about it. */
	public static function tell( $id, $what, $always = false ) {
		$text = array(
			'pending'   => array( __( 'We received your booking', 'wbw-restaurant-table-reservation' ), __( 'Thank you for your booking. It is not confirmed yet. We will check it and send you an e-mail.', 'wbw-restaurant-table-reservation' ) ),
			'approved'  => array( __( 'Your booking is confirmed', 'wbw-restaurant-table-reservation' ), __( 'Your booking is confirmed. We look forward to seeing you.', 'wbw-restaurant-table-reservation' ) ),
			'rejected'  => array( __( 'About your booking', 'wbw-restaurant-table-reservation' ), __( 'We are sorry, we cannot accept your booking. Please choose another time or contact us.', 'wbw-restaurant-table-reservation' ) ),
			'cancelled' => array( __( 'Your booking is cancelled', 'wbw-restaurant-table-reservation' ), __( 'Your booking is cancelled.', 'wbw-restaurant-table-reservation' ) ),
			'moved'     => array( __( 'Your booking has a new time', 'wbw-restaurant-table-reservation' ), __( 'Your booking was moved. This is the new time.', 'wbw-restaurant-table-reservation' ) ),
			'remind'    => array( __( 'A reminder of your booking', 'wbw-restaurant-table-reservation' ), __( 'This is a reminder of your booking.', 'wbw-restaurant-table-reservation' ) ),
		);
		$v    = WBWTA_Records::all( $id );
		if ( ! isset( $text[ $what ] ) || ! $v['email'] || ( ! $always && 'remind' !== $what && ! WBWTA_Kit::opt( 'tell' ) ) ) {
			return '';
		}
		$open = in_array( $v['status'], array( 'pending', 'approved' ), true );
		if ( 'moved' === $what && 'pending' === $v['status'] ) {
			$text['moved'][1] .= ' ' . __( 'It is not confirmed yet.', 'wbw-restaurant-table-reservation' );
		}
		/* translators: %s: name of the customer */
		$body = sprintf( __( 'Hello %s,', 'wbw-restaurant-table-reservation' ), $v['name'] ) . "\n\n" . $text[ $what ][1] . "\n\n" . ( '' !== $v['extra'] ? $v['extra'] . "\n\n" : '' ) . WBWTA_Kit::lines( WBWTA_Plugin::facts_of( $id ) );
		$body .= $open ? "\n" . __( 'See, change or print your booking:', 'wbw-restaurant-table-reservation' ) . "\n" . self::link( $id ) . "\n" : '';
		$sent  = WBWTA_Kit::mail( $v['email'], $text[ $what ][0] . ' – {site}', $body . "\n{site}\n{url}\n", array(), WBWTA_Kit::team()[0] );
		if ( ! $sent ) {
			return __( 'Saved, but this website could not send the e-mail to the customer.', 'wbw-restaurant-table-reservation' );
		}
		if ( 'remind' !== $what ) {
			WBWTA_Records::set( $id, 'extra', '' );
		}
		/* translators: %s: e-mail address */
		return sprintf( __( 'The customer was told by e-mail: %s', 'wbw-restaurant-table-reservation' ), $v['email'] );
	}

	/** Reminders for confirmed bookings, each time only once. */
	public static function remind() {
		$hours = (int) WBWTA_Kit::opt( 'remind' );
		if ( $hours < 1 ) {
			return;
		}
		$end = gmdate( 'Y-m-d', strtotime( WBWTA_Kit::today() . ' 12:00:00 UTC' ) + HOUR_IN_SECONDS * $hours + DAY_IN_SECONDS );
		foreach ( self::busy( WBWTA_Kit::today(), $end, 0, array( 'approved' ) ) as $b ) {
			$left = self::start( $b )->getTimestamp() - time();
			$mark = $b['date'] . ' ' . ( isset( $b['time'] ) ? $b['time'] : '' );
			if ( $left > 0 && $left <= HOUR_IN_SECONDS * $hours && get_post_meta( $b['id'], '_wbwta_reminded', true ) !== $mark ) {
				update_post_meta( $b['id'], '_wbwta_reminded', $mark );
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
		$place = array_intersect( $diff, WBWTA_Plugin::place_keys() );
		$again = in_array( 'status', $diff, true ) && ! in_array( $old['status'], self::TAKEN, true );
		if ( in_array( $v['status'], self::TAKEN, true ) && ( $new || $place || $again ) ) {
			$lock = WBWTA_Kit::lock( 'booking' );
			$why  = WBWTA_Plugin::clash( $id, $v );
			if ( $why ) {
				if ( $new ) {
					global $wpdb;
					$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- wp_update_post() would save the form a second time.
					clean_post_cache( $id );
				} else {
					foreach ( array_merge( WBWTA_Plugin::place_keys(), array( 'status' ) ) as $key ) {
						WBWTA_Records::set( $id, $key, $old[ $key ] );
					}
				}
			}
			WBWTA_Kit::unlock( $lock );
			if ( $why ) {
				return $why . ' ' . ( $new ? __( 'The booking is saved as a draft and takes no place. Choose another time and publish it.', 'wbw-restaurant-table-reservation' ) : __( 'The time, the place and the status were not changed.', 'wbw-restaurant-table-reservation' ) );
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
		$s    = WBWTA_Records::get( $post->ID, 'status' );
		$list = array();
		if ( 'approved' !== $s && 'done' !== $s ) {
			$list['approved'] = __( 'Approve', 'wbw-restaurant-table-reservation' );
		}
		if ( 'pending' === $s ) {
			$list['rejected'] = __( 'Reject', 'wbw-restaurant-table-reservation' );
		}
		if ( 'approved' === $s ) {
			$list['done']      = __( 'Done', 'wbw-restaurant-table-reservation' );
			$list['cancelled'] = __( 'Cancel', 'wbw-restaurant-table-reservation' );
			$list             += wp_list_pluck( self::more_states(), 1 );
		}
		foreach ( $list as $to => $label ) {
			$actions[ 'wbwta_' . $to ] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwta_state&to=' . $to . '&id=' . $post->ID ), 'wbwta_state' ) ) . '">' . esc_html( $label ) . '</a>';
		}
		$actions['wbwta_page'] = '<a target="_blank" rel="noopener" href="' . esc_url( self::link( $post->ID ) ) . '">' . esc_html__( 'Customer page', 'wbw-restaurant-table-reservation' ) . '</a>';
		return $actions;
	}

	public static function set_state() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$to = isset( $_GET['to'] ) ? sanitize_key( $_GET['to'] ) : '';
		check_admin_referer( 'wbwta_state' );
		if ( ! current_user_can( 'edit_others_posts' ) || self::TYPE !== get_post_type( $id ) || ! isset( self::states()[ $to ] ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-restaurant-table-reservation' ), 403 );
		}
		$v    = WBWTA_Records::all( $id );
		$lock = WBWTA_Kit::lock( 'booking' );
		$why  = in_array( $to, self::TAKEN, true ) && ! in_array( $v['status'], self::TAKEN, true ) ? WBWTA_Plugin::clash( $id, $v ) : '';
		if ( ! $why && $v['status'] !== $to ) {
			WBWTA_Records::set( $id, 'status', $to );
		}
		WBWTA_Kit::unlock( $lock );
		$text = $why;
		if ( ! $why && $v['status'] !== $to ) {
			$told = self::tell( $id, $to );
			$text = WBWTA_Kit::name( $id ) . ': ' . self::states()[ $to ] . '. ' . $told;
			if ( 'approved' === $to ) {
				self::staff( $id );
			}
		}
		if ( $text ) {
			set_transient( 'wbwta_notes_' . get_current_user_id(), array( 'more' => $text ), 5 * MINUTE_IN_SECONDS );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=' . self::TYPE ) );
		exit;
	}

	public static function menu() {
		self::$hook = add_submenu_page( 'edit.php?post_type=' . key( WBWTA_Plugin::types() ), __( 'Calendar', 'wbw-restaurant-table-reservation' ), __( 'Calendar', 'wbw-restaurant-table-reservation' ), 'edit_others_posts', 'wbwta-calendar', array( __CLASS__, 'calendar' ), 1 );
	}

	public static function assets( $hook ) {
		if ( $hook === self::$hook ) {
			wp_enqueue_style( 'wbwta-slots' );
			wp_enqueue_style( 'wbwta-admin', WBWTA_URL . 'assets/admin.css', array(), WBWTA_VERSION );
		}
	}

	/** The month with all bookings. */
	public static function calendar() {
		$month = WBWTA_Kit::get( 'month' );
		$first = WBWTA_Kit::date( $month . '-01' );
		$first = $first ? $first : substr( WBWTA_Kit::today(), 0, 8 ) . '01';
		$last  = gmdate( 'Y-m-t', strtotime( $first . ' 12:00:00 UTC' ) );
		$url   = admin_url( 'edit.php?post_type=' . key( WBWTA_Plugin::types() ) . '&page=wbwta-calendar' );
		$today = WBWTA_Kit::today();
		$week  = gmdate( 'Y-m-d', strtotime( $today . ' 12:00:00 UTC' ) + 6 * DAY_IN_SECONDS );
		$wait  = count( get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_wbwta_status', 'meta_value' => 'pending' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$tiles = array(
			array( $wait, __( 'waiting for approval', 'wbw-restaurant-table-reservation' ), admin_url( 'edit.php?post_type=' . self::TYPE . '&wbwta_by_status=pending' ) ),
			array( count( self::busy( $today, $today, 0, array( 'pending', 'approved' ) ) ), __( 'today', 'wbw-restaurant-table-reservation' ), '' ),
			array( count( self::busy( $today, $week, 0, array( 'pending', 'approved' ) ) ), __( 'in the next 7 days', 'wbw-restaurant-table-reservation' ), '' ),
		);
		$by    = array();
		foreach ( self::busy( $first, $last ) as $b ) {
			foreach ( isset( $b['until'] ) ? self::dates( max( $first, $b['date'] ), min( $last, $b['until'] ) ) : array( $b['date'] ) as $d ) {
				$by[ $d ][] = $b;
			}
		}
		$at    = static function ( $n ) use ( $first, $url ) {
			return add_query_arg( 'month', substr( WBWTA_Kit::add_months( $first, $n ), 0, 7 ), $url );
		};
		echo '<div class="wrap wbwta-cal"><h1 class="wp-heading-inline">' . esc_html__( 'Calendar', 'wbw-restaurant-table-reservation' ) . '</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::TYPE ) ) . '">' . esc_html__( 'Add booking', 'wbw-restaurant-table-reservation' ) . '</a><hr class="wp-header-end"><ul class="wbwta-tiles">';
		foreach ( $tiles as $t ) {
			echo '<li><strong>' . esc_html( number_format_i18n( $t[0] ) ) . '</strong> ' . ( $t[2] ? '<a href="' . esc_url( $t[2] ) . '">' . esc_html( $t[1] ) . '</a>' : esc_html( $t[1] ) ) . '</li>';
		}
		echo '</ul><div class="wbwta-month"><a class="button" href="' . esc_url( $at( -1 ) ) . '">← ' . esc_html__( 'Earlier', 'wbw-restaurant-table-reservation' ) . '</a><h2>' . esc_html( WBWTA_Kit::day( $first, 'F Y' ) ) . '</h2><a class="button" href="' . esc_url( $at( 1 ) ) . '">' . esc_html__( 'Later', 'wbw-restaurant-table-reservation' ) . ' →</a></div><table class="widefat"><thead><tr>';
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
			echo '<td class="' . ( $d === $today ? 'is-today' : '' ) . ( self::is_closed( $d, WBWTA_Kit::opt( 'closed' ) ) ? ' is-closed' : '' ) . '"><span class="wbwta-date">' . (int) substr( $d, 8 ) . ( self::is_closed( $d, WBWTA_Kit::opt( 'closed' ) ) ? ' <small>' . esc_html__( 'closed', 'wbw-restaurant-table-reservation' ) . '</small>' : '' ) . '</span>';
			$list = isset( $by[ $d ] ) ? $by[ $d ] : array();
			usort(
				$list,
				static function ( $a, $b ) {
					return strcmp( isset( $a['time'] ) ? $a['time'] : '', isset( $b['time'] ) ? $b['time'] : '' );
				}
			);
			foreach ( $list as $b ) {
				echo '<a class="wbwta-item is-' . esc_attr( $b['status'] ) . '" href="' . esc_url( admin_url( 'post.php?action=edit&post=' . $b['id'] ) ) . '">' . esc_html( WBWTA_Plugin::short( $b, $d ) ) . '<span class="screen-reader-text"> (' . esc_html( self::states()[ $b['status'] ] ) . ')</span></a>';
			}
			echo '</td>';
		}
		echo $col < 7 ? '<td class="is-out" colspan="' . (int) ( 7 - $col ) . '"></td>' : '';
		echo '</tr></tbody></table><p class="wbwta-key"><span class="wbwta-item is-pending">' . esc_html( self::states()['pending'] ) . '</span> <span class="wbwta-item is-approved">' . esc_html( self::states()['approved'] ) . '</span> <span class="wbwta-item is-done">' . esc_html( self::states()['done'] ) . '</span></p></div>';
	}
}
