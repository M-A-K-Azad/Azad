<?php
/**
 * Tables, table bookings, the booking form and the day plan of a restaurant.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const TABLE = 'wbwqq_table';

	/** Published tables, read once: id => array( min, max, area, with, off, name ). */
	private static $tables = null;
	private static $hook   = '';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'plan_menu' ), 22 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'plan_assets' ) );
	}

	public static function menu() {
		return __( 'Table Bookings', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-food';
	}

	public static function about() {
		return __( 'Online table booking with tables, seating areas, approval, reminders and a day plan.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#92400e', __( 'Warm Wood', 'wbw-qq-slug' ) );
	}

	public static function presets() {
		return array(
			__( 'Red Wine', 'wbw-qq-slug' )     => array( '#9f1239', '#ffffff', '#1f2937' ),
			__( 'Olive', 'wbw-qq-slug' )        => array( '#4d6318', '#fdfdf7', '#1f2413' ),
			__( 'Candlelight', 'wbw-qq-slug' )  => array( '#fbbf24', '#1c1917', '#fafaf9' ),
			__( 'Harbour Blue', 'wbw-qq-slug' ) => array( '#075985', '#ffffff', '#0f172a' ),
		);
	}

	/** The hours in the settings are the first and the last arrival. */
	public static function arrivals() {
		return true;
	}

	public static function more_states() {
		return array( 'noshow' => array( __( 'Did not come', 'wbw-qq-slug' ), __( 'Did not come', 'wbw-qq-slug' ) ) );
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		// The names of the tables are only needed on the edit screens.
		$tables = is_admin() ? WBWQQ_Kit::posts( self::TABLE ) : array();
		$types  = array(
			WBWQQ_Slots::TYPE => array(
				'one'    => __( 'Booking', 'wbw-qq-slug' ),
				'many'   => __( 'Bookings', 'wbw-qq-slug' ),
				'title'  => array( 'name' ),
				'csv'    => 'export',
				'intro'  => __( 'Bookings come from the form. You can also add one yourself, for example after a call.', 'wbw-qq-slug' ),
				'groups' => array(
					'work'   => __( 'Your work', 'wbw-qq-slug' ),
					'when'   => __( 'Table and time', 'wbw-qq-slug' ),
					'person' => __( 'Guest', 'wbw-qq-slug' ),
				),
				'fields' => WBWQQ_Slots::work_fields() + array(
					'date'     => array( 'group' => 'when', 'type' => 'date', 'label' => __( 'Date', 'wbw-qq-slug' ), 'required' => true, 'column' => true ),
					'time'     => array( 'group' => 'when', 'type' => 'time', 'label' => __( 'Time', 'wbw-qq-slug' ), 'required' => true, 'column' => true ),
					'guests'   => array( 'group' => 'when', 'type' => 'whole', 'label' => __( 'Guests', 'wbw-qq-slug' ), 'required' => true, 'min' => 1, 'max' => 500, 'column' => true ),
					'minutes'  => array( 'group' => 'when', 'type' => 'whole', 'label' => __( 'Duration', 'wbw-qq-slug' ), 'unit' => __( 'minutes', 'wbw-qq-slug' ), 'min' => 5, 'max' => 1440, 'help' => __( 'Empty: the duration from the settings.', 'wbw-qq-slug' ) ),
					'table'    => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::TABLE, 'label' => __( 'Table', 'wbw-qq-slug' ), 'empty' => __( 'Choose for me', 'wbw-qq-slug' ), 'column' => true, 'filter' => true ),
					'table2'   => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::TABLE, 'label' => __( 'Second table', 'wbw-qq-slug' ), 'empty' => __( 'None', 'wbw-qq-slug' ), 'help' => __( 'For a larger group at two tables.', 'wbw-qq-slug' ) ),
					'area'     => array( 'group' => 'when', 'type' => 'text', 'label' => __( 'Area the guest asked for', 'wbw-qq-slug' ), 'max' => 60 ),
					'occasion' => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Occasion', 'wbw-qq-slug' ), 'max' => 100 ),
					'wishes'   => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Wishes', 'wbw-qq-slug' ), 'max' => 300 ),
				) + WBWQQ_Slots::person_fields(),
			),
			self::TABLE       => array(
				'one'    => __( 'Table', 'wbw-qq-slug' ),
				'many'   => __( 'Tables', 'wbw-qq-slug' ),
				'title'  => array( 'table' ),
				'csv'    => 'both',
				'intro'  => __( 'Each booking gets the smallest free table that fits. Guests do not see the names of the tables.', 'wbw-qq-slug' ),
				'fields' => array(
					'table' => array( 'type' => 'text', 'label' => __( 'Name or number', 'wbw-qq-slug' ), 'required' => true, 'max' => 60 ),
					'area'  => array( 'type' => 'text', 'label' => __( 'Area', 'wbw-qq-slug' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true, 'help' => __( 'For example Inside, Terrace or Bar. With two or more areas, guests can choose one.', 'wbw-qq-slug' ) ),
					'max'   => array( 'type' => 'whole', 'label' => __( 'Seats', 'wbw-qq-slug' ), 'required' => true, 'min' => 1, 'max' => 500, 'column' => true ),
					'min'   => array( 'type' => 'whole', 'label' => __( 'For at least', 'wbw-qq-slug' ), 'unit' => __( 'guests', 'wbw-qq-slug' ), 'default' => '1', 'min' => 1, 'max' => 500, 'column' => __( 'At least', 'wbw-qq-slug' ), 'help' => __( 'Keeps a large table free for larger groups.', 'wbw-qq-slug' ) ),
					'with'  => array( 'type' => 'checks', 'label' => __( 'Can be pushed together with', 'wbw-qq-slug' ), 'options' => $tables, 'help' => __( 'Used for groups that no single table fits. It is enough to tick this at one of the two tables.', 'wbw-qq-slug' ) ),
					'off'   => array( 'type' => 'lines', 'label' => __( 'Not available on', 'wbw-qq-slug' ), 'rows' => 4, 'help' => __( 'One on each line: 2027-05-01, or 2027-07-10 to 2027-07-24.', 'wbw-qq-slug' ) ),
				),
			),
		);
		return $types;
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		$hours                    = WBWQQ_Slots::hour_fields( '12:00-14:00, 18:00-21:00' );
		$hours['day_6']['default'] = '12:00-14:00, 18:00-21:30';
		$hours['day_7']['default'] = '12:00-14:00, 18:00-21:00';
		$hours['day_1']['help']    = __( 'First and last arrival, for example 18:00-21:00, or 12:00-14:00, 18:00-21:00 for lunch and dinner. Empty: closed.', 'wbw-qq-slug' );
		$hours['notice']['default'] = 2;
		$rules                     = WBWQQ_Slots::rule_fields();
		$rules['auto']['help']     = __( 'A booking is only possible when a table is free, so you can switch this on.', 'wbw-qq-slug' );
		$rules['until_hours']['default'] = 3;
		$stay                      = array( 'type' => 'whole', 'unit' => __( 'minutes', 'wbw-qq-slug' ), 'min' => 15, 'max' => 1440 );
		return array(
			'general' => array(
				'label'  => __( 'Form', 'wbw-qq-slug' ),
				'fields' => array(
					'title'     => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Book a table', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'intro'     => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-qq-slug' ), 'default' => '' ),
					'most'      => array( 'type' => 'whole', 'label' => __( 'Largest group in the form', 'wbw-qq-slug' ), 'unit' => __( 'guests', 'wbw-qq-slug' ), 'default' => 8, 'min' => 1, 'max' => 100 ),
					'call'      => array( 'type' => 'tel', 'label' => __( 'Phone number for larger groups', 'wbw-qq-slug' ), 'default' => '', 'help' => __( 'Guests with a larger group are asked to call it. Leave empty to show nothing.', 'wbw-qq-slug' ) ),
					'occasions' => array( 'type' => 'lines', 'label' => __( 'Occasions', 'wbw-qq-slug' ), 'rows' => 4, 'max' => 1000, 'default' => __( "Birthday\nAnniversary\nBusiness meal", 'wbw-qq-slug' ), 'help' => __( 'One on each line. Leave empty to leave out the question.', 'wbw-qq-slug' ) ),
					'wishes'    => array( 'type' => 'lines', 'label' => __( 'Wishes to tick', 'wbw-qq-slug' ), 'rows' => 4, 'max' => 1000, 'default' => __( "High chair\nStep-free access\nWe bring a dog", 'wbw-qq-slug' ), 'help' => __( 'One on each line. Leave empty to leave out the question.', 'wbw-qq-slug' ) ),
				),
			),
			'hours'   => array(
				'label'  => __( 'Hours and holidays', 'wbw-qq-slug' ),
				'intro'  => __( 'Times are in the time zone of your website (Settings → General).', 'wbw-qq-slug' ),
				'fields' => $hours,
			),
			'seats'   => array(
				'label'  => __( 'Seating', 'wbw-qq-slug' ),
				'fields' => array(
					'stay_2'    => array( 'label' => __( 'Time at the table, 1 or 2 guests', 'wbw-qq-slug' ), 'default' => 90 ) + $stay,
					'stay_4'    => array( 'label' => __( 'Time at the table, 3 or 4 guests', 'wbw-qq-slug' ), 'default' => 120 ) + $stay,
					'stay_more' => array( 'label' => __( 'Time at the table, 5 guests or more', 'wbw-qq-slug' ), 'default' => 150 ) + $stay,
					'show_stay' => array( 'type' => 'check', 'label' => __( 'Tell the guest', 'wbw-qq-slug' ), 'text' => __( 'Show how long the table is booked', 'wbw-qq-slug' ), 'default' => 1 ),
					'gap'       => array( 'type' => 'whole', 'label' => __( 'Break between two bookings at a table', 'wbw-qq-slug' ), 'unit' => __( 'minutes', 'wbw-qq-slug' ), 'default' => 0, 'min' => 0, 'max' => 240 ),
					'pace'      => array( 'type' => 'whole', 'label' => __( 'Guests who can arrive at the same time', 'wbw-qq-slug' ), 'default' => 0, 'min' => 0, 'max' => 1000, 'help' => __( 'Helps the kitchen: further guests get the next time. 0: no limit.', 'wbw-qq-slug' ) ),
					'seats'     => array( 'type' => 'whole', 'label' => __( 'Seats in total', 'wbw-qq-slug' ), 'default' => 30, 'min' => 1, 'max' => 5000, 'help' => __( 'Only used while you have not added tables.', 'wbw-qq-slug' ) ),
				),
			),
			'rules'   => array(
				'label'  => __( 'Approval and changes', 'wbw-qq-slug' ),
				'fields' => $rules,
			),
			'inquiry' => array(
				'label'  => __( 'E-mail and privacy', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::mail_fields( __( 'Thank you for your booking. We sent the details to your e-mail address.', 'wbw-qq-slug' ) ),
			),
		);
	}

	public static function check_settings( $out ) {
		return WBWQQ_Slots::check_settings( $out );
	}

	/** Lines of a setting as options: text => text. */
	private static function lines( $key ) {
		$list = array_filter( array_map( 'trim', explode( "\n", (string) WBWQQ_Kit::opt( $key ) ) ), 'strlen' );
		return $list ? array_combine( $list, $list ) : array();
	}

	/* ------------------------------------------------------------ which table */

	public static function place_keys() {
		return array( 'date', 'time', 'minutes', 'guests', 'table', 'table2' );
	}

	private static function tables() {
		if ( null === self::$tables ) {
			self::$tables = array();
			foreach ( WBWQQ_Kit::posts( self::TABLE ) as $id => $name ) {
				$v                    = WBWQQ_Records::all( $id );
				self::$tables[ $id ] = array(
					'min'  => max( 1, (int) $v['min'] ),
					'max'  => max( 1, (int) $v['max'] ),
					'area' => (string) $v['area'],
					'with' => array_map( 'intval', (array) $v['with'] ),
					'off'  => (string) $v['off'],
					'name' => $name,
				);
			}
			uasort(
				self::$tables,
				static function ( $a, $b ) {
					return $a['max'] === $b['max'] ? strnatcasecmp( $a['name'], $b['name'] ) : $a['max'] - $b['max'];
				}
			);
		}
		return self::$tables;
	}

	/** The areas guests can choose from. */
	private static function areas() {
		$out = array_unique( array_filter( wp_list_pluck( self::tables(), 'area' ), 'strlen' ) );
		natcasesort( $out );
		return array_combine( $out, $out );
	}

	/** The largest group that can be booked online. */
	private static function largest( $area = '' ) {
		$most = max( 1, (int) WBWQQ_Kit::opt( 'most' ) );
		$all  = self::in_area( self::tables(), $area );
		if ( ! $all ) {
			return self::tables() ? $most : min( $most, (int) WBWQQ_Kit::opt( 'seats' ) );
		}
		$fit = max( wp_list_pluck( $all, 'max' ) );
		foreach ( self::pairs( $all ) as $p ) {
			$fit = max( $fit, $p[2] );
		}
		return min( $most, $fit );
	}

	private static function in_area( $tables, $area ) {
		return '' === (string) $area ? $tables : array_filter(
			$tables,
			static function ( $t ) use ( $area ) {
				return 0 === strcasecmp( $t['area'], $area );
			}
		);
	}

	/** Tables that can be pushed together: list of array( id, id, seats ), the smallest first. */
	private static function pairs( $tables ) {
		$out = array();
		foreach ( $tables as $a => $t ) {
			foreach ( $t['with'] as $b ) {
				if ( $b !== $a && isset( $tables[ $b ] ) ) {
					$out[ min( $a, $b ) . '-' . max( $a, $b ) ] = array( $a, $b, $t['max'] + $tables[ $b ]['max'] );
				}
			}
		}
		usort(
			$out,
			static function ( $x, $y ) {
				return $x[2] - $y[2];
			}
		);
		return $out;
	}

	/** The smallest table for a group, or two tables: array( id, id or '' ), or null. */
	private static function best( $free, $guests ) {
		foreach ( $free as $id => $t ) {
			if ( $t['max'] >= $guests && $t['min'] <= $guests ) {
				return array( $id, '' );
			}
		}
		foreach ( self::pairs( $free ) as $p ) {
			if ( $p[2] >= $guests ) {
				// The larger one of the two comes first.
				return $free[ $p[0] ]['max'] >= $free[ $p[1] ]['max'] ? array( $p[0], $p[1] ) : array( $p[1], $p[0] );
			}
		}
		return null;
	}

	/** Bookings that need their table during this time, with the break between two bookings. */
	private static function at_once( $busy, $date, $from, $to ) {
		$gap = (int) WBWQQ_Kit::opt( 'gap' );
		return WBWQQ_Slots::meet( $busy, $date, $from - $gap, $to + $gap );
	}

	/** Tables that nobody has during this time. */
	private static function free_tables( $at_once, $date ) {
		$free = array_filter(
			self::tables(),
			static function ( $t ) use ( $date ) {
				return ! WBWQQ_Slots::is_closed( $date, $t['off'] );
			}
		);
		$wait = array();
		foreach ( $at_once as $b ) {
			$has = array_intersect( array( (int) $b['table'], (int) $b['table2'] ), array_keys( self::tables() ) );
			if ( ! $has ) {
				$wait[] = $b;
			}
			$free = array_diff_key( $free, array_flip( $has ) );
		}
		// Bookings from before the tables were added also need one.
		foreach ( $wait as $b ) {
			$one  = self::best( self::in_area( $free, $b['area'] ), max( 1, (int) $b['guests'] ) );
			$one  = $one ? $one : self::best( $free, max( 1, (int) $b['guests'] ) );
			$free = $one ? array_diff_key( $free, array_flip( array_filter( $one ) ) ) : $free;
		}
		return $free;
	}

	public static function fits( $what, $date, $from, $to, $busy, $limit = true ) {
		$guests = (int) $what['guests'];
		$pace   = $limit ? (int) WBWQQ_Kit::opt( 'pace' ) : 0;
		if ( $pace ) {
			$same = wp_list_filter( $busy, array( 'date' => $date, 'time' => WBWQQ_Slots::clock( $from ) ) );
			$come = array_sum( array_map( 'intval', wp_list_pluck( $same, 'guests' ) ) );
			// One group that is larger than the limit can come when nobody else does.
			if ( $come && $come + $guests > $pace ) {
				return false;
			}
		}
		$at_once = self::at_once( $busy, $date, $from, $to );
		if ( ! self::tables() ) {
			return array_sum( array_map( 'intval', wp_list_pluck( $at_once, 'guests' ) ) ) + $guests > (int) WBWQQ_Kit::opt( 'seats' ) ? false : array( 'table' => '', 'table2' => '' );
		}
		$one = self::best( self::in_area( self::free_tables( $at_once, $date ), $what['area'] ), $guests );
		return $one ? array( 'table' => (string) $one[0], 'table2' => (string) $one[1] ) : false;
	}

	/** The number of guests and the area. */
	public static function what( $raw ) {
		$n    = isset( $raw['guests'] ) && is_scalar( $raw['guests'] ) ? absint( $raw['guests'] ) : 0;
		$area = isset( $raw['area'] ) && is_scalar( $raw['area'] ) ? trim( (string) $raw['area'] ) : '';
		foreach ( '' === $area ? array() : self::areas() as $a ) {
			if ( 0 === strcasecmp( $a, $area ) ) {
				return self::group( $n, $a );
			}
		}
		return '' === $area ? self::group( $n, '' ) : new WP_Error( 'wbwqq', __( 'Choose one of the areas.', 'wbw-qq-slug' ) );
	}

	private static function group( $n, $area ) {
		if ( $n < 1 ) {
			return new WP_Error( 'wbwqq', __( 'Choose the number of guests first.', 'wbw-qq-slug' ) );
		}
		$max = self::largest( $area );
		if ( $n > $max ) {
			/* translators: %s: number of guests */
			$text = sprintf( _n( 'Here you can book for up to %s guest.', 'Here you can book for up to %s guests.', $max, 'wbw-qq-slug' ), number_format_i18n( $max ) );
			return new WP_Error( 'wbwqq', trim( $text . ' ' . ( '' === $area || self::largest() < $n ? self::call_us() : __( 'Try another area.', 'wbw-qq-slug' ) ) ) );
		}
		return array( 'guests' => $n, 'area' => $area );
	}

	private static function call_us() {
		$tel = (string) WBWQQ_Kit::opt( 'call' );
		/* translators: %s: phone number */
		return '' === $tel ? '' : sprintf( __( 'For a larger group, please call us: %s', 'wbw-qq-slug' ), $tel );
	}

	/** The same choice of a booking that exists. */
	public static function what_of( $v ) {
		return array( 'guests' => max( 1, (int) $v['guests'] ), 'area' => (string) $v['area'], 'minutes' => (int) $v['minutes'] );
	}

	public static function length( $what ) {
		if ( ! empty( $what['minutes'] ) ) {
			return (int) $what['minutes'];
		}
		return (int) WBWQQ_Kit::opt( $what['guests'] < 3 ? 'stay_2' : ( $what['guests'] < 5 ? 'stay_4' : 'stay_more' ) );
	}

	/** Why a booking cannot be at this time. The restaurant may book outside its hours and seat more guests than usual. */
	public static function clash( $id, $v ) {
		$from    = WBWQQ_Slots::minutes( $v['time'] );
		$to      = $from + max( 1, (int) $v['minutes'] );
		$busy    = WBWQQ_Slots::busy( $v['date'], $v['date'], $id );
		$at_once = self::at_once( $busy, $v['date'], $from, $to );
		$mine    = array_filter( array( (int) $v['table'], (int) $v['table2'] ) );
		if ( count( $mine ) > 1 && $mine[0] === $mine[1] ) {
			return __( 'Choose two different tables.', 'wbw-qq-slug' );
		}
		foreach ( $at_once as $b ) {
			foreach ( $mine as $t ) {
				if ( in_array( $t, array( (int) $b['table'], (int) $b['table2'] ), true ) ) {
					/* translators: 1: name of a table, 2: name of a guest, 3: time */
					return sprintf( __( '%1$s is taken by %2$s at %3$s.', 'wbw-qq-slug' ), WBWQQ_Kit::name( $t ), $b['name'], WBWQQ_Kit::hour( $b['time'] ) );
				}
			}
		}
		return ! $mine && false === self::fits( self::what_of( $v ), $v['date'], $from, $to, $busy, false ) ? __( 'No table is free at this time for so many guests.', 'wbw-qq-slug' ) : '';
	}

	/* ------------------------------------------------------------ texts about a booking */

	/** The names of the tables of a booking. */
	private static function seats_of( $v ) {
		$out = array();
		foreach ( array( 'table', 'table2' ) as $key ) {
			if ( $v[ $key ] && self::TABLE === get_post_type( (int) $v[ $key ] ) ) {
				$out[] = WBWQQ_Kit::name( (int) $v[ $key ] );
			}
		}
		return implode( ' + ', $out );
	}

	/** What guests and the e-mails say about a booking. */
	public static function facts_of( $id ) {
		$v = WBWQQ_Records::all( $id );
		return array_filter(
			array(
				__( 'Date', 'wbw-qq-slug' )   => WBWQQ_Kit::day( $v['date'], 'l, ' . get_option( 'date_format' ) ),
				__( 'Time', 'wbw-qq-slug' )   => WBWQQ_Kit::hour( $v['time'] ),
				__( 'Guests', 'wbw-qq-slug' ) => WBWQQ_Records::show( $id, 'guests' ),
				__( 'Area', 'wbw-qq-slug' )   => $v['area'],
				__( 'Table booked for', 'wbw-qq-slug' ) => WBWQQ_Kit::opt( 'show_stay' ) && $v['minutes'] ? WBWQQ_Slots::span( $v['minutes'] ) : '',
			),
			'strlen'
		) + WBWQQ_Records::rows( $id, array( 'occasion', 'wishes', 'name', 'email', 'phone', 'message' ) );
	}

	/** One line in the calendar of the dashboard. */
	public static function short( $v ) {
		$at = self::seats_of( $v );
		return WBWQQ_Kit::hour( $v['time'] ) . ' ' . self::guests( $v['guests'] ) . ' · ' . $v['name'] . ( '' === $at ? '' : ' · ' . $at );
	}

	private static function guests( $n ) {
		/* translators: %s: number of guests */
		return sprintf( _n( '%s guest', '%s guests', (int) $n, 'wbw-qq-slug' ), number_format_i18n( (int) $n ) );
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_table_reservation' => array(
				'title'    => __( 'WBW Table Reservation', 'wbw-qq-slug' ),
				'about'    => __( 'Guests book a table at a free time.', 'wbw-qq-slug' ),
				'icon'     => 'food',
				'words'    => array( 'restaurant', 'booking' ),
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_table_reservation area="Terrace"]', '[wbw_table_reservation guests="4" title="Your table with us"]' ),
				'atts'     => array(
					'title'  => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'guests' => array( __( 'Guests chosen at first', 'wbw-qq-slug' ), __( 'A number. Usually 2.', 'wbw-qq-slug' ) ),
					'area'   => array( __( 'Only this area', 'wbw-qq-slug' ), '' ),
				),
			),
		);
	}

	public static function forms() {
		$more      = array();
		$occasions = self::lines( 'occasions' );
		$wishes    = self::lines( 'wishes' );
		if ( $occasions ) {
			$more['occasion'] = array( 'type' => 'choice', 'label' => __( 'Occasion', 'wbw-qq-slug' ), 'options' => $occasions, 'empty' => __( 'None', 'wbw-qq-slug' ) );
		}
		if ( $wishes ) {
			$more['wishes'] = array( 'type' => 'checks', 'label' => __( 'We need', 'wbw-qq-slug' ), 'options' => $wishes );
		}
		$person                    = WBWQQ_Forms::person( true );
		$person['name']['heading'] = __( 'Your details', 'wbw-qq-slug' );
		return array(
			'book' => array(
				'button' => __( 'Book table', 'wbw-qq-slug' ),
				'fields' => $person + $more + array(
					'message' => array( 'type' => 'area', 'label' => __( 'Message to the restaurant', 'wbw-qq-slug' ), 'max' => 2000, 'rows' => 3 ),
				),
				'check'  => array( __CLASS__, 'check' ),
				'call'   => array( __CLASS__, 'book' ),
			),
		) + WBWQQ_Slots::own_forms();
	}

	public static function check( $v, $raw ) {
		$wrong = array();
		$what  = self::what( $raw );
		if ( is_wp_error( $what ) ) {
			$wrong['guests'] = $what->get_error_message();
		}
		list( $date, $time ) = WBWQQ_Slots::chosen( $raw );
		if ( ! $date || ! $time ) {
			$wrong['when'] = __( 'Choose a day and a time.', 'wbw-qq-slug' );
		}
		return $wrong;
	}

	public static function book( $v, $raw ) {
		$what                = self::what( $raw );
		list( $date, $time ) = WBWQQ_Slots::chosen( $raw );
		if ( isset( $v['wishes'] ) ) {
			$v['wishes'] = implode( ', ', (array) $v['wishes'] );
		}
		$id = WBWQQ_Slots::book(
			$v + array( 'guests' => (string) $what['guests'], 'area' => $what['area'] ),
			static function () use ( $what, $date, $time ) {
				return WBWQQ_Slots::take( $what, $date, $time );
			}
		);
		return is_wp_error( $id ) ? $id : WBWQQ_Slots::thanks( $id );
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'guests' => '', 'area' => '' );
		$own  = is_admin() ? '' : WBWQQ_Slots::own_page();
		if ( $own ) {
			return WBWQQ_Kit::open() . $own . WBWQQ_Kit::close();
		}
		$areas = self::areas();
		$only  = trim( $atts['area'] );
		foreach ( $areas as $a ) {
			$only = 0 === strcasecmp( $a, $only ) ? $a : $only;
		}
		if ( '' !== $only && ! isset( $areas[ $only ] ) ) {
			/* translators: %s: name of an area */
			return WBWQQ_Kit::hint( sprintf( __( 'There is no table in the area “%s”. Check the name under Table Bookings → Tables.', 'wbw-qq-slug' ), $only ) );
		}
		$back  = WBWQQ_Forms::back( 'book' );
		$had   = $back ? $back['values'] : array();
		$wrong = $back ? $back['wrong'] : array();
		$max   = self::largest( $only );
		$list  = array();
		for ( $n = 1; $n <= $max; $n++ ) {
			$list[ $n ] = self::guests( $n );
		}
		$first  = isset( $had['guests'] ) ? (int) $had['guests'] : (int) $atts['guests'];
		$first  = isset( $list[ $first ] ) ? $first : min( 2, $max );
		$before = WBWQQ_Kit::field( 'guests', array( 'type' => 'choice', 'label' => __( 'Guests', 'wbw-qq-slug' ), 'options' => $list, 'required' => true, 'data' => 'guests', 'empty' => false ), (string) $first, 'wbwqq', isset( $wrong['guests'] ) ? $wrong['guests'] : '' );
		if ( '' !== $only ) {
			$before .= '<input type="hidden" name="wbwqq[area]" data-k="area" value="' . esc_attr( $only ) . '">';
		} elseif ( count( $areas ) > 1 ) {
			$before .= WBWQQ_Kit::field( 'area', array( 'type' => 'choice', 'label' => __( 'Where would you like to sit?', 'wbw-qq-slug' ), 'options' => $areas, 'data' => 'area', 'empty' => __( 'No preference', 'wbw-qq-slug' ) ), isset( $had['area'] ) ? $had['area'] : '' );
		}
		$tel    = (string) WBWQQ_Kit::opt( 'call' );
		$before = '<div class="wbwqq-grid">' . $before . '</div>'
			/* translators: %s: number of guests */
			. ( '' === $tel ? '' : '<p class="wbwqq-larger">' . esc_html( sprintf( _n( 'More than %s guest?', 'More than %s guests?', $max, 'wbw-qq-slug' ), number_format_i18n( $max ) ) ) . ' ' . esc_html__( 'Please call us:', 'wbw-qq-slug' ) . ' <a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $tel ) ) . '">' . esc_html( $tel ) . '</a></p>' )
			. '<h3 class="wbwqq-part">' . esc_html__( 'Date and time', 'wbw-qq-slug' ) . '</h3>' . WBWQQ_Slots::picker( $had, isset( $wrong['when'] ) ? $wrong['when'] : '' );
		$intro  = (string) WBWQQ_Kit::opt( 'intro' );
		return WBWQQ_Kit::open() . WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::opt( 'title' ) ) . ( '' === $intro ? '' : '<p>' . nl2br( esc_html( $intro ) ) . '</p>' )
			. WBWQQ_Forms::render( 'book', array(), array(), array( 'before' => $before, 'more' => WBWQQ_Kit::whatsapp( __( 'Hello, I would like to book a table.', 'wbw-qq-slug' ) ) ) ) . WBWQQ_Kit::close();
	}

	/* ------------------------------------------------------------ dashboard */

	public static function saved( $id, $type, $v, $old ) {
		if ( WBWQQ_Slots::TYPE !== $type ) {
			self::$tables = null;
			$say          = array();
			if ( (int) $v['min'] > (int) $v['max'] ) {
				$say[] = __( 'This table is for more guests than it has seats, so no booking can get it.', 'wbw-qq-slug' );
			}
			$bad = WBWQQ_Slots::bad_lines( $v['off'] );
			if ( $bad ) {
				/* translators: %s: lines of text */
				$say[] = sprintf( __( 'These dates cannot be read and are not used: %s', 'wbw-qq-slug' ), implode( '; ', $bad ) );
			}
			return implode( ' ', $say );
		}
		if ( '' === $v['minutes'] ) {
			$v['minutes'] = (string) self::length( self::what_of( $v ) );
			WBWQQ_Records::set( $id, 'minutes', $v['minutes'] );
		}
		// A booking without a table gets one, when one is free.
		if ( ! $v['table'] && ! $v['table2'] && self::tables() && 'publish' === get_post_status( $id ) && in_array( $v['status'], array( 'pending', 'approved' ), true ) && WBWQQ_Kit::date( $v['date'] ) ) {
			$lock = WBWQQ_Kit::lock( 'booking' );
			$from = WBWQQ_Slots::minutes( $v['time'] );
			$busy = WBWQQ_Slots::busy( $v['date'], $v['date'], $id );
			$one  = self::fits( self::what_of( $v ), $v['date'], $from, $from + (int) $v['minutes'], $busy, false );
			foreach ( $one ? $one : array() as $key => $value ) {
				$v[ $key ] = $value;
				WBWQQ_Records::set( $id, $key, $value );
			}
			WBWQQ_Kit::unlock( $lock );
		}
		return WBWQQ_Slots::saved( $id, $v, $old );
	}

	public static function row_actions( $actions, $post ) {
		return WBWQQ_Slots::row_actions( $actions, $post );
	}

	public static function plan_menu() {
		self::$hook = add_submenu_page( 'edit.php?post_type=' . WBWQQ_Slots::TYPE, __( 'Day plan', 'wbw-qq-slug' ), __( 'Day plan', 'wbw-qq-slug' ), 'edit_others_posts', 'wbwqq-plan', array( __CLASS__, 'plan' ), 1 );
	}

	public static function plan_assets( $hook ) {
		if ( $hook === self::$hook ) {
			wp_enqueue_style( 'wbwqq-slots' );
			wp_enqueue_style( 'wbwqq-app' );
		}
	}

	/** All bookings of one day: a time line with the tables, and a list for the service. */
	public static function plan() {
		$date = WBWQQ_Kit::date( WBWQQ_Kit::get( 'day' ) );
		$date = $date ? $date : WBWQQ_Kit::today();
		$url  = admin_url( 'edit.php?post_type=' . WBWQQ_Slots::TYPE . '&page=wbwqq-plan' );
		$list = WBWQQ_Slots::busy( $date, $date, 0, array( 'pending', 'approved', 'done', 'noshow' ) );
		usort(
			$list,
			static function ( $a, $b ) {
				return strcmp( $a['time'] . $a['name'], $b['time'] . $b['name'] );
			}
		);
		$here = wp_list_filter( $list, array( 'status' => 'noshow' ), 'NOT' );
		$go   = static function ( $n ) use ( $date, $url ) {
			return add_query_arg( 'day', gmdate( 'Y-m-d', strtotime( $date . ' 12:00:00 UTC' ) + $n * DAY_IN_SECONDS ), $url );
		};
		echo '<div class="wrap wbwqq-plan"><h1 class="wp-heading-inline">' . esc_html__( 'Day plan', 'wbw-qq-slug' ) . '</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . WBWQQ_Slots::TYPE ) ) . '">' . esc_html__( 'Add booking', 'wbw-qq-slug' ) . '</a><hr class="wp-header-end">';
		echo '<div class="wbwqq-daybar"><a class="button" href="' . esc_url( $go( -1 ) ) . '">← ' . esc_html__( 'Day before', 'wbw-qq-slug' ) . '</a><h2>' . esc_html( WBWQQ_Kit::day( $date, 'l, ' . get_option( 'date_format' ) ) ) . '</h2><a class="button" href="' . esc_url( $go( 1 ) ) . '">' . esc_html__( 'Next day', 'wbw-qq-slug' ) . ' →</a>';
		echo '<form method="get" action="' . esc_url( admin_url( 'edit.php' ) ) . '"><input type="hidden" name="post_type" value="' . esc_attr( WBWQQ_Slots::TYPE ) . '"><input type="hidden" name="page" value="wbwqq-plan"><label class="screen-reader-text" for="wbwqq-day">' . esc_html__( 'Day', 'wbw-qq-slug' ) . '</label><input type="date" id="wbwqq-day" name="day" value="' . esc_attr( $date ) . '"> <button class="button">' . esc_html__( 'Show', 'wbw-qq-slug' ) . '</button></form><button type="button" class="button" onclick="window.print()">' . esc_html__( 'Print', 'wbw-qq-slug' ) . '</button></div>';
		echo '<ul class="wbwqq-tiles"><li><strong>' . esc_html( number_format_i18n( count( $here ) ) ) . '</strong> ' . esc_html__( 'bookings', 'wbw-qq-slug' ) . '</li><li><strong>' . esc_html( number_format_i18n( array_sum( array_map( 'intval', wp_list_pluck( $here, 'guests' ) ) ) ) ) . '</strong> ' . esc_html__( 'guests', 'wbw-qq-slug' ) . '</li><li><strong>' . esc_html( number_format_i18n( count( wp_list_filter( $list, array( 'status' => 'pending' ) ) ) ) ) . '</strong> ' . esc_html__( 'waiting for approval', 'wbw-qq-slug' ) . '</li></ul>';
		if ( WBWQQ_Slots::is_closed( $date, WBWQQ_Kit::opt( 'closed' ) ) ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'You are closed on this day.', 'wbw-qq-slug' ) . '</p></div>';
		}
		if ( ! $list ) {
			echo '<p>' . esc_html__( 'No bookings on this day.', 'wbw-qq-slug' ) . '</p></div>';
			return;
		}
		if ( self::tables() ) {
			self::time_line( $here );
		}
		echo '<table class="widefat striped wbwqq-service"><thead><tr>';
		foreach ( array( __( 'Time', 'wbw-qq-slug' ), __( 'Guests', 'wbw-qq-slug' ), __( 'Name', 'wbw-qq-slug' ), __( 'Table', 'wbw-qq-slug' ), __( 'Phone', 'wbw-qq-slug' ), __( 'Wishes and notes', 'wbw-qq-slug' ), __( 'Status', 'wbw-qq-slug' ) ) as $h ) {
			echo '<th scope="col">' . esc_html( $h ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		$no = '<span aria-hidden="true">–</span>';
		foreach ( $list as $b ) {
			$does = WBWQQ_Slots::row_actions( array(), get_post( $b['id'] ) );
			unset( $does['wbwqq_page'] );
			$say = array_filter( array( $b['occasion'], $b['wishes'], $b['message'], $b['note'] ), 'strlen' );
			$at  = self::seats_of( $b );
			echo '<tr><td><strong>' . esc_html( WBWQQ_Kit::hour( $b['time'] ) ) . '</strong></td><td>' . (int) $b['guests'] . '<span class="wbwqq-word"> ' . esc_html__( 'guests', 'wbw-qq-slug' ) . '</span></td><td><a href="' . esc_url( admin_url( 'post.php?action=edit&post=' . $b['id'] ) ) . '">' . esc_html( $b['name'] ) . '</a></td><td>' . ( '' === $at ? $no : esc_html( $at ) ) . '</td><td>' . ( '' === $b['phone'] ? $no : '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $b['phone'] ) ) . '">' . esc_html( $b['phone'] ) . '</a>' ) . '</td><td>' . ( $say ? nl2br( esc_html( implode( "\n", $say ) ) ) : $no ) . '</td><td><span class="wbwqq-item is-' . esc_attr( $b['status'] ) . '">' . esc_html( WBWQQ_Slots::states()[ $b['status'] ] ) . '</span><span class="wbwqq-does">' . implode( ' | ', $does ) . '</span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped.
		}
		echo '</tbody></table></div>';
	}

	/** One row for each table, one bar for each booking. */
	private static function time_line( $list ) {
		if ( ! $list ) {
			return;
		}
		$from = 1440;
		$to   = 0;
		$rows = array_fill_keys( array_keys( self::tables() ), array() );
		uksort(
			$rows,
			static function ( $a, $b ) {
				$t = self::tables();
				return strnatcasecmp( $t[ $a ]['area'] . ' ' . $t[ $a ]['name'], $t[ $b ]['area'] . ' ' . $t[ $b ]['name'] );
			}
		);
		foreach ( $list as $b ) {
			$a    = WBWQQ_Slots::minutes( $b['time'] );
			$from = min( $from, $a );
			$to   = max( $to, $a + max( 15, (int) $b['minutes'] ) );
			$has  = array_intersect( array( (int) $b['table'], (int) $b['table2'] ), array_keys( $rows ) );
			foreach ( $has ? $has : array( 'none-' . $b['id'] ) as $t ) {
				$rows[ $t ][] = $b;
			}
		}
		$from = 60 * intdiv( $from, 60 );
		$to   = 60 * (int) ceil( $to / 60 );
		$all  = max( 60, $to - $from );
		$pos  = static function ( $m ) use ( $from, $all ) {
			return round( 100 * ( $m - $from ) / $all, 3 );
		};
		echo '<div class="wbwqq-line" role="group" tabindex="0" aria-label="' . esc_attr__( 'Tables and times', 'wbw-qq-slug' ) . '"><div class="wbwqq-row is-head"><span></span><div style="--n:' . (int) ( $all / 60 ) . '">';
		for ( $m = $from; $m < $to; $m += 60 ) {
			echo '<i style="left:' . esc_attr( $pos( $m ) ) . '%">' . esc_html( WBWQQ_Kit::hour( WBWQQ_Slots::clock( $m % 1440 ) ) ) . '</i>';
		}
		echo '</div></div>';
		foreach ( $rows as $t => $bookings ) {
			$x = isset( self::tables()[ $t ] ) ? self::tables()[ $t ] : null;
			echo '<div class="wbwqq-row"><span><strong>' . esc_html( $x ? $x['name'] : __( 'No table yet', 'wbw-qq-slug' ) ) . '</strong>' . ( $x ? ' <small>' . esc_html( trim( $x['area'] . ', ' . sprintf( /* translators: %s: number of seats */ _n( '%s seat', '%s seats', $x['max'], 'wbw-qq-slug' ), number_format_i18n( $x['max'] ) ), ', ' ) ) . '</small>' : '' ) . '</span><div style="--n:' . (int) ( $all / 60 ) . '">';
			foreach ( $bookings as $b ) {
				$a = WBWQQ_Slots::minutes( $b['time'] );
				$s = WBWQQ_Kit::hour( $b['time'] ) . ' ' . $b['name'] . ', ' . self::guests( $b['guests'] );
				echo '<a class="wbwqq-item is-' . esc_attr( $b['status'] ) . '" title="' . esc_attr( $s ) . '" style="left:' . esc_attr( $pos( $a ) ) . '%;width:' . esc_attr( round( 100 * max( 15, (int) $b['minutes'] ) / $all, 3 ) ) . '%" href="' . esc_url( admin_url( 'post.php?action=edit&post=' . $b['id'] ) ) . '">' . esc_html( $b['name'] . ' (' . number_format_i18n( (int) $b['guests'] ) . ')' ) . '<span class="screen-reader-text"> ' . esc_html( $s . ', ' . WBWQQ_Slots::states()[ $b['status'] ] ) . '</span></a>';
			}
			echo '</div></div>';
		}
		echo '</div>';
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Set your hours', 'wbw-qq-slug' ), __( 'On the Hours and holidays tab: the first and the last arrival for each weekday, for lunch and dinner, and closed dates.', 'wbw-qq-slug' ) ),
			array( __( 'Add your tables', 'wbw-qq-slug' ), __( 'Table Bookings → Tables, with seats and area. Tick which tables you can push together for larger groups. Or fill in the CSV template under Import / Export.', 'wbw-qq-slug' ) ),
			array( __( 'Check the seating times', 'wbw-qq-slug' ), __( 'On the Seating tab: how long small and large groups stay, and how many guests can arrive at the same time.', 'wbw-qq-slug' ) ),
			array( __( 'Add the form to a page', 'wbw-qq-slug' ), __( 'Add the “WBW Table Reservation” block or the shortcode.', 'wbw-qq-slug' ) ),
			array( __( 'Answer bookings', 'wbw-qq-slug' ), __( 'Approve or reject under Bookings with one click, or let the plugin confirm them. The guest gets an e-mail.', 'wbw-qq-slug' ) ),
			array( __( 'Use the day plan', 'wbw-qq-slug' ), __( 'Table Bookings → Day plan shows who sits where and when. Print it for the service.', 'wbw-qq-slug' ) ),
		);
	}
}
