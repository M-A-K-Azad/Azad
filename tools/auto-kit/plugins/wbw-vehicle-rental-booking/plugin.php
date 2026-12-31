<?php
/**
 * Rental vehicles, their rates and free dates, and the bookings.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const VEHICLE  = 'wbwqq_vehicle';
	const LOCATION = 'wbwqq_location';

	public static function menu() {
		return __( 'Vehicle Rental', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-calendar-alt';
	}

	public static function about() {
		return __( 'Vehicles for rent with rates, free dates, prices and bookings.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#c2410c', __( 'Road Orange', 'wbw-qq-slug' ) );
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		// The names of the locations are only needed on the edit screens.
		$places = is_admin() ? WBWQQ_Kit::posts( self::LOCATION ) : array();
		$types  = array(
			WBWQQ_Slots::TYPE => array(
				'one'    => __( 'Booking', 'wbw-qq-slug' ),
				'many'   => __( 'Bookings', 'wbw-qq-slug' ),
				'title'  => array( 'name' ),
				'csv'    => 'export',
				'intro'  => __( 'Bookings come from the form. You can also add one yourself, for example after a call.', 'wbw-qq-slug' ),
				'groups' => array(
					'work'   => __( 'Your work', 'wbw-qq-slug' ),
					'when'   => __( 'Rental', 'wbw-qq-slug' ),
					'person' => __( 'Customer', 'wbw-qq-slug' ),
				),
				'fields' => WBWQQ_Slots::work_fields() + array(
					'vehicle'  => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::VEHICLE, 'label' => __( 'Vehicle', 'wbw-qq-slug' ), 'required' => true, 'column' => true, 'filter' => true ),
					'date'     => array( 'group' => 'when', 'type' => 'date', 'label' => __( 'Pickup date', 'wbw-qq-slug' ), 'required' => true, 'column' => __( 'Pickup', 'wbw-qq-slug' ) ),
					'time'     => array( 'group' => 'when', 'type' => 'time', 'label' => __( 'Pickup time', 'wbw-qq-slug' ) ),
					'until'    => array( 'group' => 'when', 'type' => 'date', 'label' => __( 'Return date', 'wbw-qq-slug' ), 'required' => true, 'column' => __( 'Return', 'wbw-qq-slug' ) ),
					'location' => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::LOCATION, 'label' => __( 'Pickup location', 'wbw-qq-slug' ), 'empty' => __( 'None', 'wbw-qq-slug' ), 'filter' => true ),
					'price'    => array( 'group' => 'when', 'type' => 'money', 'label' => __( 'Rental price', 'wbw-qq-slug' ), 'column' => __( 'Price', 'wbw-qq-slug' ), 'help' => __( 'Worked out from the rates when empty, and again when you change the dates. Your own price stays.', 'wbw-qq-slug' ) ),
					'deposit'  => array( 'group' => 'when', 'type' => 'money', 'label' => __( 'Security deposit', 'wbw-qq-slug' ) ),
					'paid'     => array( 'group' => 'when', 'type' => 'check', 'label' => __( 'Payment', 'wbw-qq-slug' ), 'text' => __( 'Paid', 'wbw-qq-slug' ), 'help' => __( 'Only a note for you.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Slots::person_fields(),
			),
			self::VEHICLE     => array(
				'one'     => __( 'Vehicle', 'wbw-qq-slug' ),
				'many'    => __( 'Vehicles', 'wbw-qq-slug' ),
				'public'  => true,
				'base'    => 'base',
				'title'   => array( 'vehicle' ),
				'editor'  => true,
				'picture' => true,
				'gallery' => true,
				'csv'     => 'both',
				'intro'   => __( 'Only the name and the daily rate are needed. Empty fields are not shown to visitors.', 'wbw-qq-slug' ),
				'groups'  => array(
					'main'  => __( 'Vehicle', 'wbw-qq-slug' ),
					'rates' => __( 'Rates', 'wbw-qq-slug' ),
					'free'  => __( 'Availability', 'wbw-qq-slug' ),
				),
				'fields'  => array(
					'vehicle'      => array( 'group' => 'main', 'type' => 'text', 'label' => __( 'Vehicle name', 'wbw-qq-slug' ), 'required' => true, 'max' => 120, 'help' => __( 'For example: Sample Comet or similar.', 'wbw-qq-slug' ) ),
					'category'     => array( 'group' => 'main', 'type' => 'text', 'label' => __( 'Category', 'wbw-qq-slug' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true, 'help' => __( 'For example: Small car, SUV, Van.', 'wbw-qq-slug' ) ),
					'seats'        => array( 'group' => 'main', 'type' => 'whole', 'label' => __( 'Seats', 'wbw-qq-slug' ), 'min' => 1, 'max' => 100 ),
					'doors'        => array( 'group' => 'main', 'type' => 'whole', 'label' => __( 'Doors', 'wbw-qq-slug' ), 'min' => 0, 'max' => 10 ),
					'bags'         => array( 'group' => 'main', 'type' => 'whole', 'label' => __( 'Suitcases', 'wbw-qq-slug' ), 'min' => 0, 'max' => 100 ),
					'transmission' => array( 'group' => 'main', 'type' => 'choice', 'label' => __( 'Transmission', 'wbw-qq-slug' ), 'options' => array( 'automatic' => __( 'Automatic', 'wbw-qq-slug' ), 'manual' => __( 'Manual', 'wbw-qq-slug' ) ) ),
					'fuel'         => array( 'group' => 'main', 'type' => 'choice', 'label' => __( 'Fuel type', 'wbw-qq-slug' ), 'options' => array( 'petrol' => __( 'Petrol', 'wbw-qq-slug' ), 'diesel' => __( 'Diesel', 'wbw-qq-slug' ), 'hybrid' => __( 'Hybrid', 'wbw-qq-slug' ), 'electric' => __( 'Electric', 'wbw-qq-slug' ), 'other' => __( 'Other', 'wbw-qq-slug' ) ) ),
					'features'     => array( 'group' => 'main', 'type' => 'lines', 'label' => __( 'Equipment', 'wbw-qq-slug' ), 'help' => __( 'One on each line.', 'wbw-qq-slug' ) ),
					'day'          => array( 'group' => 'rates', 'type' => 'money', 'label' => __( 'Per day', 'wbw-qq-slug' ), 'required' => true, 'column' => true ),
					'week'         => array( 'group' => 'rates', 'type' => 'money', 'label' => __( 'Per week (7 days)', 'wbw-qq-slug' ) ),
					'month'        => array( 'group' => 'rates', 'type' => 'money', 'label' => __( 'Per month (30 days)', 'wbw-qq-slug' ) ),
					'deposit'      => array( 'group' => 'rates', 'type' => 'money', 'label' => __( 'Security deposit', 'wbw-qq-slug' ), 'help' => __( 'Empty: the deposit from the settings.', 'wbw-qq-slug' ) ),
					'units'        => array( 'group' => 'free', 'type' => 'whole', 'label' => __( 'Number of these vehicles', 'wbw-qq-slug' ), 'default' => '1', 'min' => 0, 'max' => 1000, 'column' => __( 'Number', 'wbw-qq-slug' ), 'help' => __( '0: not for rent at the moment.', 'wbw-qq-slug' ) ),
					'places'       => array( 'group' => 'free', 'type' => 'checks', 'label' => __( 'Pickup locations', 'wbw-qq-slug' ), 'options' => $places, 'help' => __( 'None ticked: all locations.', 'wbw-qq-slug' ) ),
					'off'          => array( 'group' => 'free', 'type' => 'lines', 'label' => __( 'Not for rent on', 'wbw-qq-slug' ), 'rows' => 4, 'help' => __( 'One on each line: 2027-05-01, or 2027-07-10 to 2027-07-24.', 'wbw-qq-slug' ) ),
				),
			),
			self::LOCATION    => array(
				'one'    => __( 'Location', 'wbw-qq-slug' ),
				'many'   => __( 'Locations', 'wbw-qq-slug' ),
				'title'  => array( 'place' ),
				'intro'  => __( 'Optional. With two or more, customers choose where they pick up the vehicle.', 'wbw-qq-slug' ),
				'fields' => array(
					'place'   => array( 'type' => 'text', 'label' => __( 'Name of the location', 'wbw-qq-slug' ), 'required' => true, 'max' => 120 ),
					'address' => array( 'type' => 'area', 'label' => __( 'Address', 'wbw-qq-slug' ), 'rows' => 3, 'max' => 300 ),
					'tel'     => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'column' => true ),
					'post'    => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ), 'help' => __( 'Gets an e-mail for each confirmed booking here. Leave empty for none.', 'wbw-qq-slug' ) ),
				),
			),
		);
		return $types;
	}

	private static function sorts() {
		return array(
			'day_asc'  => __( 'Lowest price', 'wbw-qq-slug' ),
			'day_desc' => __( 'Highest price', 'wbw-qq-slug' ),
			'name'     => __( 'Name', 'wbw-qq-slug' ),
			'date'     => __( 'Newest', 'wbw-qq-slug' ),
		);
	}

	public static function settings() {
		$days = array( 1 => __( 'Monday', 'wbw-qq-slug' ), 2 => __( 'Tuesday', 'wbw-qq-slug' ), 3 => __( 'Wednesday', 'wbw-qq-slug' ), 4 => __( 'Thursday', 'wbw-qq-slug' ), 5 => __( 'Friday', 'wbw-qq-slug' ), 6 => __( 'Saturday', 'wbw-qq-slug' ), 7 => __( 'Sunday', 'wbw-qq-slug' ) );
		return array(
			'general' => array(
				'label'  => __( 'Vehicle list', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Browse::setting_fields( array( 'category' => __( 'Category', 'wbw-qq-slug' ), 'transmission' => __( 'Transmission', 'wbw-qq-slug' ), 'fuel' => __( 'Fuel type', 'wbw-qq-slug' ), 'seats' => __( 'Seats', 'wbw-qq-slug' ), 'day' => __( 'Price per day', 'wbw-qq-slug' ) ), self::sorts(), __( 'Rent a vehicle', 'wbw-qq-slug' ) ) + array(
					'page' => array( 'type' => 'post', 'post_type' => 'page', 'label' => __( 'Page with the list', 'wbw-qq-slug' ), 'default' => '', 'help' => __( 'For the link “All vehicles” on each vehicle page.', 'wbw-qq-slug' ) ),
					'base' => array( 'type' => 'text', 'label' => __( 'Address of vehicle pages', 'wbw-qq-slug' ), 'default' => 'rental', 'max' => 40, 'resolve' => 'sanitize_title', 'help' => __( 'For example rental gives example.com/rental/sample-comet/.', 'wbw-qq-slug' ) ),
				),
			),
			'rates'   => array(
				'label'  => __( 'Prices and terms', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::currency_fields() + array(
					'count'    => array( 'type' => 'choice', 'label' => __( 'Rental days', 'wbw-qq-slug' ), 'default' => 'span', 'empty' => false, 'options' => array( 'span' => __( 'Monday to Wednesday is 2 days', 'wbw-qq-slug' ), 'every' => __( 'Monday to Wednesday is 3 days', 'wbw-qq-slug' ) ) ),
					'deposit'  => array( 'type' => 'money', 'label' => __( 'Security deposit', 'wbw-qq-slug' ), 'default' => '', 'help' => __( 'For vehicles without their own deposit. It is shown apart from the price.', 'wbw-qq-slug' ) ),
					'under'    => array( 'type' => 'text', 'label' => __( 'Text under the price', 'wbw-qq-slug' ), 'default' => __( 'Estimated price. You pay when you pick up the vehicle.', 'wbw-qq-slug' ), 'max' => 300 ),
					'terms'    => array( 'type' => 'area', 'label' => __( 'Rental terms', 'wbw-qq-slug' ), 'default' => '', 'rows' => 8, 'max' => 20000, 'help' => __( 'Customers must accept them. Leave empty if you have none.', 'wbw-qq-slug' ) ),
				),
			),
			'hours'   => array(
				'label'  => __( 'Dates', 'wbw-qq-slug' ),
				'fields' => array(
					'week_days' => array( 'type' => 'checks', 'label' => __( 'Pickup and return on', 'wbw-qq-slug' ), 'options' => $days, 'default' => array( '1', '2', '3', '4', '5', '6', '7' ) ),
					'at'        => array( 'type' => 'time', 'label' => __( 'Pickup from', 'wbw-qq-slug' ), 'default' => '10:00' ),
					'back_by'   => array( 'type' => 'time', 'label' => __( 'Return until', 'wbw-qq-slug' ), 'default' => '10:00' ),
					'turn'      => array( 'type' => 'check', 'label' => __( 'Day of return', 'wbw-qq-slug' ), 'text' => __( 'The next customer can pick up the vehicle on the same day', 'wbw-qq-slug' ), 'default' => 1 ),
					'min_days'  => array( 'type' => 'whole', 'label' => __( 'Shortest rental', 'wbw-qq-slug' ), 'unit' => __( 'days', 'wbw-qq-slug' ), 'default' => 1, 'min' => 1, 'max' => 365 ),
					'max_days'  => array( 'type' => 'whole', 'label' => __( 'Longest rental', 'wbw-qq-slug' ), 'unit' => __( 'days', 'wbw-qq-slug' ), 'default' => 60, 'min' => 1, 'max' => 365 ),
					'lead'      => array( 'type' => 'whole', 'label' => __( 'Book at least this long before', 'wbw-qq-slug' ), 'unit' => __( 'days', 'wbw-qq-slug' ), 'default' => 1, 'min' => 0, 'max' => 365 ),
				) + array_merge(
					WBWQQ_Slots::date_fields(),
					array( 'black' => array( 'type' => 'lines', 'label' => __( 'Blackout dates', 'wbw-qq-slug' ), 'default' => '', 'rows' => 4, 'max' => 10000, 'help' => __( 'No vehicle is rented out on these dates. Same format. On holidays and closed dates above, only pickup and return are not possible.', 'wbw-qq-slug' ) ) )
				),
			),
			'rules'   => array(
				'label'  => __( 'Approval and changes', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Slots::rule_fields( false ),
			),
			'inquiry' => array(
				'label'  => __( 'E-mail and privacy', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::mail_fields( __( 'Thank you for your booking. We sent the details to your e-mail address.', 'wbw-qq-slug' ) ),
			),
		);
	}

	public static function check_settings( $out ) {
		WBWQQ_Slots::check_settings( array( 'closed' => ( isset( $out['closed'] ) ? $out['closed'] : '' ) . "\n" . ( isset( $out['black'] ) ? $out['black'] : '' ) ) );
		return $out;
	}

	/* ------------------------------------------------------------ price */

	/** Number of days that are charged. */
	private static function count( $from, $to ) {
		$n = (int) round( ( strtotime( $to . ' 12:00:00 UTC' ) - strtotime( $from . ' 12:00:00 UTC' ) ) / DAY_IN_SECONDS );
		return max( 1, 'every' === WBWQQ_Kit::opt( 'count' ) ? $n + 1 : $n );
	}

	/** The cheapest mix of months, weeks and days: array( price, months, weeks, days ). */
	public static function price( $id, $n ) {
		$rate = array( 30 => WBWQQ_Records::get( $id, 'month' ), 7 => WBWQQ_Records::get( $id, 'week' ), 1 => WBWQQ_Records::get( $id, 'day' ) );
		$best = array( array( 0, array( 30 => 0, 7 => 0, 1 => 0 ) ) );
		for ( $i = 1; $i <= $n; $i++ ) {
			foreach ( $rate as $days => $r ) {
				if ( '' === (string) $r ) {
					continue;
				}
				$was = $best[ max( 0, $i - $days ) ];
				if ( ! isset( $best[ $i ] ) || $was[0] + (float) $r < $best[ $i ][0] - 0.0001 ) {
					++$was[1][ $days ];
					$best[ $i ] = array( $was[0] + (float) $r, $was[1] );
				}
			}
			if ( ! isset( $best[ $i ] ) ) {
				return null;
			}
		}
		return array( $best[ $n ][0], $best[ $n ][1][30], $best[ $n ][1][7], $best[ $n ][1][1] );
	}

	private static function deposit( $id ) {
		$own = (string) WBWQQ_Records::get( $id, 'deposit' );
		return '' === $own ? (string) WBWQQ_Kit::opt( 'deposit' ) : $own;
	}

	private static function days_text( $n ) {
		/* translators: %s: number of days */
		return sprintf( _n( '%s day', '%s days', $n, 'wbw-qq-slug' ), number_format_i18n( $n ) );
	}

	/* ------------------------------------------------------------ free dates */

	/** The chosen vehicle. */
	public static function what( $raw ) {
		$id = isset( $raw['vehicle'] ) && is_scalar( $raw['vehicle'] ) ? absint( $raw['vehicle'] ) : 0;
		return self::for_rent( $id ) ? array( 'vehicle' => $id ) : new WP_Error( 'wbwqq', __( 'This vehicle is not for rent at the moment.', 'wbw-qq-slug' ) );
	}

	private static function for_rent( $id ) {
		return $id && self::VEHICLE === get_post_type( $id ) && 'publish' === get_post_status( $id ) && (int) WBWQQ_Records::get( $id, 'units' ) > 0 && '' !== (string) WBWQQ_Records::get( $id, 'day' );
	}

	/** Bookings of a vehicle for each date: date => number. */
	private static function taken( $id, $busy ) {
		$out = array();
		foreach ( $busy as $b ) {
			if ( (int) $b['vehicle'] !== (int) $id ) {
				continue;
			}
			$days = WBWQQ_Slots::dates( $b['date'], max( $b['date'], $b['until'] ) );
			if ( WBWQQ_Kit::opt( 'turn' ) && count( $days ) > 1 ) {
				array_pop( $days );
			}
			foreach ( $days as $d ) {
				$out[ $d ] = isset( $out[ $d ] ) ? $out[ $d ] + 1 : 1;
			}
		}
		return $out;
	}

	/** Each date: 1 free, 2 only to return, 3 only between pickup and return. Other dates are left out. */
	public static function days( $what, $from, $to, $busy ) {
		$id    = $what['vehicle'];
		$units = (int) WBWQQ_Records::get( $id, 'units' );
		$taken = self::taken( $id, $busy );
		$off   = WBWQQ_Records::get( $id, 'off' ) . "\n" . WBWQQ_Kit::opt( 'black' );
		$week  = array_map( 'intval', (array) WBWQQ_Kit::opt( 'week_days' ) );
		$first = gmdate( 'Y-m-d', strtotime( WBWQQ_Kit::today() . ' 12:00:00 UTC' ) + DAY_IN_SECONDS * (int) WBWQQ_Kit::opt( 'lead' ) );
		$out   = array();
		foreach ( WBWQQ_Slots::dates( $from, $to ) as $d ) {
			$free = $d >= $first && $d <= WBWQQ_Slots::last_day() && ( isset( $taken[ $d ] ) ? $taken[ $d ] : 0 ) < $units && ! WBWQQ_Slots::is_closed( $d, $off );
			$open = in_array( (int) gmdate( 'N', strtotime( $d . ' 12:00:00 UTC' ) ), $week, true ) && ! WBWQQ_Slots::is_closed( $d, WBWQQ_Kit::opt( 'closed' ) );
			if ( $free ) {
				$out[ $d ] = $open ? 1 : 3;
			} elseif ( $open && WBWQQ_Kit::opt( 'turn' ) && $d > $first && $d <= WBWQQ_Slots::last_day() && ! WBWQQ_Slots::is_closed( $d, $off ) ) {
				// Somebody else picks it up on this day. It can still be brought back when the day before is free.
				$eve = gmdate( 'Y-m-d', strtotime( $d . ' 12:00:00 UTC' ) - DAY_IN_SECONDS );
				if ( ( isset( $taken[ $eve ] ) ? $taken[ $eve ] : 0 ) < $units && ! WBWQQ_Slots::is_closed( $eve, $off ) ) {
					$out[ $d ] = 2;
				}
			}
		}
		return $out;
	}

	/** Why two dates cannot be booked, or ''. */
	private static function why_not( $id, $from, $to ) {
		if ( ! WBWQQ_Kit::date( $from ) || ! WBWQQ_Kit::date( $to ) ) {
			return __( 'Choose pickup and return date.', 'wbw-qq-slug' );
		}
		if ( $to < $from ) {
			return __( 'The return date is before the pickup date.', 'wbw-qq-slug' );
		}
		$n   = self::count( $from, $to );
		$min = (int) WBWQQ_Kit::opt( 'min_days' );
		$max = (int) WBWQQ_Kit::opt( 'max_days' );
		if ( $n < $min ) {
			/* translators: %s: for example 3 days */
			return sprintf( __( 'The shortest rental is %s.', 'wbw-qq-slug' ), self::days_text( $min ) );
		}
		if ( $n > $max ) {
			/* translators: %s: for example 30 days */
			return sprintf( __( 'The longest rental is %s.', 'wbw-qq-slug' ), self::days_text( $max ) );
		}
		// The day before decides whether a vehicle can be brought back on a day when somebody else picks it up.
		$eve  = gmdate( 'Y-m-d', strtotime( $from . ' 12:00:00 UTC' ) - DAY_IN_SECONDS );
		$days = self::days( array( 'vehicle' => $id ), $from, $to, WBWQQ_Slots::busy( $eve, $to ) );
		foreach ( WBWQQ_Slots::dates( $from, $to ) as $d ) {
			$s  = isset( $days[ $d ] ) ? $days[ $d ] : 0;
			$ok = $d === $from ? 1 === $s : ( $d === $to ? 1 === $s || 2 === $s : 1 === $s || 3 === $s );
			if ( ! $ok ) {
				/* translators: %s: date */
				return sprintf( $d === $from ? __( 'The vehicle cannot be picked up on %s. Please choose another day.', 'wbw-qq-slug' ) : ( $d === $to ? __( 'The vehicle cannot be returned on %s. Please choose another day.', 'wbw-qq-slug' ) : __( 'The vehicle is not free on %s. Please choose other dates.', 'wbw-qq-slug' ) ), WBWQQ_Kit::day( $d ) );
			}
		}
		return '';
	}

	/** The price for two dates, as HTML, or a WP_Error. */
	public static function quote( $what, $from, $to ) {
		$id  = $what['vehicle'];
		$why = self::why_not( $id, $from, $to );
		if ( $why ) {
			return new WP_Error( 'wbwqq', $why );
		}
		$n    = self::count( $from, $to );
		$p    = self::price( $id, $n );
		$mix  = array();
		$part = array(
			/* translators: %s: number of months */
			array( $p[1], _n( '%s month', '%s months', $p[1], 'wbw-qq-slug' ), 'month' ),
			/* translators: %s: number of weeks */
			array( $p[2], _n( '%s week', '%s weeks', $p[2], 'wbw-qq-slug' ), 'week' ),
			/* translators: %s: number of days */
			array( $p[3], _n( '%s day', '%s days', $p[3], 'wbw-qq-slug' ), 'day' ),
		);
		foreach ( $part as $x ) {
			if ( $x[0] ) {
				$mix[] = sprintf( $x[1], number_format_i18n( $x[0] ) ) . ' × ' . WBWQQ_Kit::money( WBWQQ_Records::get( $id, $x[2] ) );
			}
		}
		$deposit = self::deposit( $id );
		$under   = (string) WBWQQ_Kit::opt( 'under' );
		return '<div class="wbwqq-panel wbwqq-sum"><p class="wbwqq-price">' . esc_html( WBWQQ_Kit::money( $p[0] ) ) . ' <small>' . esc_html( self::days_text( $n ) ) . '</small></p><p>' . esc_html( implode( ' + ', $mix ) ) . '</p>'
			. ( (float) $deposit > 0 ? '<p>' . esc_html__( 'Security deposit, paid back after the return:', 'wbw-qq-slug' ) . ' <strong>' . esc_html( WBWQQ_Kit::money( $deposit ) ) . '</strong></p>' : '' )
			. ( '' === $under ? '' : '<p class="wbwqq-help">' . esc_html( $under ) . '</p>' ) . '</div>';
	}

	/** Why a booking cannot keep its dates. You may book on closed and blackout dates yourself. */
	public static function clash( $id, $v ) {
		if ( $v['until'] < $v['date'] ) {
			return __( 'The return date is before the pickup date.', 'wbw-qq-slug' );
		}
		$units = max( 1, (int) WBWQQ_Records::get( (int) $v['vehicle'], 'units' ) );
		$taken = self::taken( $v['vehicle'], WBWQQ_Slots::busy( $v['date'], $v['until'], $id ) );
		$mine  = self::taken( $v['vehicle'], array( $v ) );
		foreach ( array_keys( $mine ) as $d ) {
			if ( isset( $taken[ $d ] ) && $taken[ $d ] >= $units ) {
				/* translators: %s: date */
				return sprintf( __( 'This vehicle is already rented on %s.', 'wbw-qq-slug' ), WBWQQ_Kit::day( $d ) );
			}
		}
		return '';
	}

	public static function place_keys() {
		return array( 'date', 'until', 'vehicle' );
	}

	public static function staff_mail( $v ) {
		return $v['location'] ? (string) WBWQQ_Records::get( (int) $v['location'], 'post' ) : '';
	}

	/** What customers and the e-mails say about a booking. */
	public static function facts_of( $id ) {
		$v    = WBWQQ_Records::all( $id );
		$at   = (int) $v['location'];
		$day  = static function ( $date, $time, $text ) {
			return WBWQQ_Kit::day( $date, 'l, ' . get_option( 'date_format' ) ) . ( $time ? ', ' . sprintf( $text, WBWQQ_Kit::hour( $time ) ) : '' );
		};
		return array_filter(
			array(
				__( 'Vehicle', 'wbw-qq-slug' )          => WBWQQ_Records::show( $id, 'vehicle' ),
				/* translators: %s: time */
				__( 'Pickup', 'wbw-qq-slug' )           => $day( $v['date'], $v['time'], __( 'from %s', 'wbw-qq-slug' ) ),
				/* translators: %s: time */
				__( 'Return', 'wbw-qq-slug' )           => $day( $v['until'], WBWQQ_Kit::opt( 'back_by' ), __( 'until %s', 'wbw-qq-slug' ) ),
				__( 'Rental days', 'wbw-qq-slug' )      => WBWQQ_Kit::date( $v['date'] ) && WBWQQ_Kit::date( $v['until'] ) ? number_format_i18n( self::count( $v['date'], $v['until'] ) ) : '',
				__( 'Location', 'wbw-qq-slug' )         => $at && get_post( $at ) ? implode( ', ', array_filter( array( WBWQQ_Kit::name( $at ), str_replace( "\n", ', ', (string) WBWQQ_Records::get( $at, 'address' ) ), (string) WBWQQ_Records::get( $at, 'tel' ) ) ) ) : '',
				__( 'Rental price', 'wbw-qq-slug' )     => '' === $v['price'] ? '' : WBWQQ_Kit::money( $v['price'] ),
				__( 'Security deposit', 'wbw-qq-slug' ) => (float) $v['deposit'] > 0 ? WBWQQ_Kit::money( $v['deposit'] ) : '',
			),
			'strlen'
		) + WBWQQ_Records::rows( $id, array( 'name', 'email', 'phone', 'message' ) );
	}

	/** One line in the calendar of the dashboard. */
	public static function short( $v, $day = '' ) {
		return ( $day === $v['date'] ? '→ ' : ( $day === $v['until'] ? '← ' : '' ) ) . WBWQQ_Kit::name( (int) $v['vehicle'] ) . ' · ' . $v['name'];
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_vehicle_rental' => array(
				'title'    => __( 'WBW Vehicle Rental', 'wbw-qq-slug' ),
				'about'    => __( 'Vehicles for rent. Each one has a page with free dates and the booking form.', 'wbw-qq-slug' ),
				'icon'     => 'calendar-alt',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_rental category="SUV" columns="2"]', '[wbw_vehicle_rental vehicle="Sample Comet"]' ),
				'atts'     => array(
					'title'    => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'vehicle'  => array( __( 'Only the booking form of this vehicle', 'wbw-qq-slug' ), __( 'Its name or its number.', 'wbw-qq-slug' ) ),
					'category' => array( __( 'Only this category', 'wbw-qq-slug' ), '' ),
					'columns'  => array( __( 'Columns', 'wbw-qq-slug' ), '', array( '' => __( 'As in the settings', 'wbw-qq-slug' ), '1' => '1', '2' => '2', '3' => '3', '4' => '4' ) ),
					'per_page' => array( __( 'Entries per page', 'wbw-qq-slug' ), '' ),
					'search'   => array( __( 'Search', 'wbw-qq-slug' ), '', array( '' => __( 'As in the settings', 'wbw-qq-slug' ), 'yes' => __( 'Yes', 'wbw-qq-slug' ), 'no' => __( 'No', 'wbw-qq-slug' ) ) ),
				),
			),
		);
	}

	public static function browse() {
		return array(
			'type'    => self::VEHICLE,
			'choices' => array( 'category', 'transmission', 'fuel', 'seats' ),
			'ranges'  => array( 'day' ),
			'fixed'   => array( 'category' ),
			'sorts'   => self::sorts(),
			'search'  => __( 'Vehicle, category or equipment', 'wbw-qq-slug' ),
			'where'   => array( array( 'key' => '_wbwqq_units', 'value' => 0, 'type' => 'NUMERIC', 'compare' => '>' ) ),
			'noun'    => static function ( $n ) {
				/* translators: %s: number of vehicles */
				return sprintf( _n( '%s vehicle', '%s vehicles', $n, 'wbw-qq-slug' ), number_format_i18n( $n ) );
			},
			'card'    => array( __CLASS__, 'card' ),
		);
	}

	private static function rates( $id ) {
		$out = array();
		foreach ( array( 'day' => __( 'day', 'wbw-qq-slug' ), 'week' => __( 'week', 'wbw-qq-slug' ), 'month' => __( 'month', 'wbw-qq-slug' ) ) as $key => $word ) {
			$r = (string) WBWQQ_Records::get( $id, $key );
			if ( '' !== $r ) {
				$out[ $key ] = '<strong>' . esc_html( WBWQQ_Kit::money( $r ) ) . '</strong> <small>/ ' . esc_html( $word ) . '</small>';
			}
		}
		return $out;
	}

	public static function card( $id, $level ) {
		$r   = self::rates( $id );
		$cat = (string) WBWQQ_Records::get( $id, 'category' );
		return WBWQQ_Single::card_picture( $id, '' === $cat ? '' : WBWQQ_Kit::badge( $cat ) ) . '<div class="wbwqq-text"><h' . $level . '><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( WBWQQ_Kit::name( $id ) ) . '</a></h' . $level . '><p class="wbwqq-price">' . ( isset( $r['day'] ) ? $r['day'] : '' ) . '</p>'
			. ( count( $r ) > 1 ? '<p class="wbwqq-more-rates">' . implode( ' · ', array_slice( $r, 1 ) ) . '</p>' : '' )
			. WBWQQ_Kit::facts( WBWQQ_Records::rows( $id, array( 'seats', 'bags', 'transmission', 'fuel' ) ) ) . '</div>';
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'vehicle' => '' );
		$own  = is_admin() ? '' : WBWQQ_Slots::own_page();
		if ( $own ) {
			return WBWQQ_Kit::open() . $own . WBWQQ_Kit::close();
		}
		$only = trim( $atts['vehicle'] );
		if ( '' === $only ) {
			return WBWQQ_Browse::render( $atts, WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::opt( 'title' ) ) );
		}
		$hit = 0;
		foreach ( WBWQQ_Kit::posts( self::VEHICLE ) as $id => $name ) {
			$hit = (string) $id === $only || 0 === strcasecmp( $name, $only ) ? $id : $hit;
		}
		if ( ! $hit ) {
			return WBWQQ_Kit::hint( __( 'The vehicle in this block or shortcode does not exist. Check its name under Vehicle Rental → Vehicles.', 'wbw-qq-slug' ) );
		}
		return WBWQQ_Kit::open() . WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::name( $hit ) ) . '<p class="wbwqq-price">' . implode( ' · ', self::rates( $hit ) ) . '</p>' . self::form( $hit ) . WBWQQ_Kit::close();
	}

	public static function single( $id, $content ) {
		$own = WBWQQ_Slots::own_page();
		if ( $own ) {
			return WBWQQ_Kit::open() . $own . WBWQQ_Kit::close();
		}
		$out  = WBWQQ_Kit::open( 'wbwqq-one' ) . WBWQQ_Single::back_link( (int) WBWQQ_Kit::opt( 'page' ), __( 'All vehicles', 'wbw-qq-slug' ) );
		$out .= WBWQQ_Single::gallery( $id ) . '<p class="wbwqq-price">' . implode( ' · ', self::rates( $id ) ) . '</p>';
		$out .= WBWQQ_Kit::facts( WBWQQ_Records::rows( $id, array( 'category', 'seats', 'doors', 'bags', 'transmission', 'fuel' ) ), 'is-box' );
		$out .= WBWQQ_Kit::close() . ( '' !== trim( $content ) ? $content : '' ) . WBWQQ_Kit::open( 'wbwqq-one' );
		$list = array_filter( explode( "\n", (string) WBWQQ_Records::get( $id, 'features' ) ) );
		if ( $list ) {
			$out .= '<section class="wbwqq-specs"><h2>' . esc_html__( 'Equipment', 'wbw-qq-slug' ) . '</h2><ul class="wbwqq-have"><li>' . implode( '</li><li>', array_map( 'esc_html', $list ) ) . '</li></ul></section>';
		}
		return $out . '<section id="wbwqq-book"><h2>' . esc_html__( 'Book this vehicle', 'wbw-qq-slug' ) . '</h2>' . self::form( $id ) . '</section>' . WBWQQ_Kit::close();
	}

	/** Locations where a vehicle can be picked up. */
	private static function places( $id ) {
		$all  = WBWQQ_Kit::posts( self::LOCATION );
		$only = array_filter( array_map( 'intval', (array) WBWQQ_Records::get( $id, 'places' ) ) );
		return $only ? array_intersect_key( $all, array_flip( $only ) ) : $all;
	}

	private static function form( $id ) {
		if ( ! self::for_rent( $id ) ) {
			return '<p class="wbwqq-say">' . esc_html__( 'This vehicle is not for rent at the moment.', 'wbw-qq-slug' ) . '</p>';
		}
		$back   = WBWQQ_Forms::back( 'book' );
		$values = $back ? $back['values'] : array();
		$wrong  = $back ? $back['wrong'] : array();
		$places = self::places( $id );
		$before = '<input type="hidden" name="wbwqq[vehicle]" value="' . (int) $id . '" data-k="vehicle">';
		if ( count( $places ) > 1 ) {
			$before .= '<div class="wbwqq-grid">' . WBWQQ_Kit::field( 'location', array( 'type' => 'choice', 'label' => __( 'Pickup location', 'wbw-qq-slug' ), 'options' => $places, 'required' => true, 'wide' => true, 'empty' => __( 'Choose a location…', 'wbw-qq-slug' ) ), isset( $values['location'] ) ? $values['location'] : '', 'wbwqq', isset( $wrong['location'] ) ? $wrong['location'] : '' ) . '</div>';
		}
		$before .= '<h3 class="wbwqq-part">' . esc_html__( 'Pickup and return', 'wbw-qq-slug' ) . '</h3>' . WBWQQ_Slots::picker( $values, isset( $wrong['when'] ) ? $wrong['when'] : '', '', true ) . '<div data-wbwqq-quote aria-live="polite"></div>';
		$terms   = (string) WBWQQ_Kit::opt( 'terms' );
		$after   = '' === $terms ? '' : '<details class="wbwqq-terms"><summary>' . esc_html__( 'Rental terms', 'wbw-qq-slug' ) . '</summary><div>' . nl2br( esc_html( $terms ) ) . '</div></details>';
		/* translators: %s: vehicle */
		$ask = sprintf( __( 'Hello, I would like to rent the %s.', 'wbw-qq-slug' ), WBWQQ_Kit::name( $id ) );
		return WBWQQ_Forms::render( 'book', array(), array(), array( 'before' => $before, 'after' => $after, 'more' => WBWQQ_Kit::whatsapp( $ask ) ) );
	}

	public static function forms() {
		$person                    = WBWQQ_Forms::person( true );
		$person['name']['heading'] = __( 'Your details', 'wbw-qq-slug' );
		$person['message']         = array( 'type' => 'area', 'label' => __( 'Message', 'wbw-qq-slug' ), 'max' => 2000, 'rows' => 3 );
		if ( '' !== (string) WBWQQ_Kit::opt( 'terms' ) ) {
			$person['terms'] = array( 'type' => 'check', 'label' => __( 'Rental terms', 'wbw-qq-slug' ), 'text' => __( 'I accept the rental terms.', 'wbw-qq-slug' ), 'required' => true, 'wide' => true );
		}
		return array(
			'book' => array(
				'button' => __( 'Send booking', 'wbw-qq-slug' ),
				'fields' => $person,
				'check'  => array( __CLASS__, 'check' ),
				'call'   => array( __CLASS__, 'book' ),
			),
		) + WBWQQ_Slots::own_forms( false );
	}

	/** The two dates that were typed. */
	private static function span( $raw ) {
		return array( WBWQQ_Kit::date( isset( $raw['date'] ) ? $raw['date'] : '' ), WBWQQ_Kit::date( isset( $raw['until'] ) ? $raw['until'] : '' ) );
	}

	public static function check( $v, $raw ) {
		$wrong = array();
		$what  = self::what( $raw );
		if ( is_wp_error( $what ) ) {
			return array( 'when' => $what->get_error_message() );
		}
		list( $from, $to ) = self::span( $raw );
		if ( ! $from || ! $to ) {
			$wrong['when'] = __( 'Choose pickup and return date.', 'wbw-qq-slug' );
		}
		$places = self::places( $what['vehicle'] );
		if ( count( $places ) > 1 && ( empty( $raw['location'] ) || ! is_scalar( $raw['location'] ) || ! isset( $places[ absint( $raw['location'] ) ] ) ) ) {
			$wrong['location'] = __( 'Choose a location.', 'wbw-qq-slug' );
		}
		return $wrong;
	}

	public static function book( $v, $raw ) {
		$what              = self::what( $raw );
		$car               = $what['vehicle'];
		$places            = self::places( $car );
		list( $from, $to ) = self::span( $raw );
		$at                = count( $places ) > 1 ? absint( $raw['location'] ) : (int) key( $places );
		$id                = WBWQQ_Slots::book(
			array_diff_key( $v, array( 'terms' => 1 ) ) + array( 'vehicle' => (string) $car, 'location' => $at ? (string) $at : '', 'deposit' => self::deposit( $car ), 'time' => (string) WBWQQ_Kit::opt( 'at' ) ),
			static function () use ( $car, $from, $to ) {
				$why = self::why_not( $car, $from, $to );
				if ( $why ) {
					return new WP_Error( 'wbwqq', $why, array( 'when' => $why ) );
				}
				$p = self::price( $car, self::count( $from, $to ) );
				return array( 'date' => $from, 'until' => $to, 'price' => (string) $p[0] );
			}
		);
		return is_wp_error( $id ) ? $id : WBWQQ_Slots::thanks( $id );
	}

	/* ------------------------------------------------------------ dashboard */

	public static function saved( $id, $type, $v, $old ) {
		if ( WBWQQ_Slots::TYPE !== $type ) {
			$bad = isset( $v['off'] ) ? WBWQQ_Slots::bad_lines( $v['off'] ) : array();
			/* translators: %s: lines of text */
			return $bad ? sprintf( __( 'These dates cannot be read and are not used: %s', 'wbw-qq-slug' ), implode( '; ', $bad ) ) : '';
		}
		// A booking that was added by hand takes price, deposit and time from the rates and the settings.
		if ( '' === $old['date'] && $v['vehicle'] && $v['date'] && $v['until'] >= $v['date'] ) {
			$p    = self::price( (int) $v['vehicle'], self::count( $v['date'], $v['until'] ) );
			$auto = array( 'price' => $p ? (string) $p[0] : '', 'deposit' => self::deposit( (int) $v['vehicle'] ), 'time' => (string) WBWQQ_Kit::opt( 'at' ) );
			foreach ( $auto as $key => $value ) {
				if ( '' === $v[ $key ] ) {
					$v[ $key ] = $value;
					WBWQQ_Records::set( $id, $key, $value );
				}
			}
		}
		// New dates or another vehicle: the price follows, unless you entered your own price.
		if ( '' !== $old['date'] && $old['vehicle'] && $v['vehicle'] && $v['until'] >= $v['date'] && array( $v['date'], $v['until'], $v['vehicle'] ) !== array( $old['date'], $old['until'], $old['vehicle'] ) && (string) $v['price'] === (string) $old['price'] ) {
			$was = self::price( (int) $old['vehicle'], self::count( $old['date'], $old['until'] ) );
			$now = self::price( (int) $v['vehicle'], self::count( $v['date'], $v['until'] ) );
			if ( $was && $now && abs( $was[0] - (float) $old['price'] ) < 0.005 ) {
				$v['price'] = (string) $now[0];
				WBWQQ_Records::set( $id, 'price', $v['price'] );
				$told = WBWQQ_Slots::saved( $id, $v, $old );
				$kept = WBWQQ_Records::get( $id, 'date' ) === $v['date'] && WBWQQ_Records::get( $id, 'until' ) === $v['until'] && (string) WBWQQ_Records::get( $id, 'vehicle' ) === (string) $v['vehicle'];
				if ( ! $kept ) {
					WBWQQ_Records::set( $id, 'price', $old['price'] );
				}
				return $told;
			}
		}
		return WBWQQ_Slots::saved( $id, $v, $old );
	}

	public static function row_actions( $actions, $post ) {
		return WBWQQ_Slots::row_actions( $actions, $post );
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Set prices and dates', 'wbw-qq-slug' ), __( 'Currency, deposit and rental terms, then the days for pickup and return, holidays and blackout dates.', 'wbw-qq-slug' ) ),
			array( __( 'Add your vehicles', 'wbw-qq-slug' ), __( 'Vehicle Rental → Vehicles, with pictures and rates. Or fill in the CSV template under Import / Export.', 'wbw-qq-slug' ) ),
			array( __( 'Add locations (optional)', 'wbw-qq-slug' ), __( 'With two or more, customers choose where they pick up the vehicle.', 'wbw-qq-slug' ) ),
			array( __( 'Add the list to a page', 'wbw-qq-slug' ), __( 'Add the “WBW Vehicle Rental” block or the shortcode. Then choose this page on the Vehicle list tab.', 'wbw-qq-slug' ) ),
			array( __( 'Answer bookings', 'wbw-qq-slug' ), __( 'Approve or reject with one click. To change dates, open the booking. The customer gets an e-mail.', 'wbw-qq-slug' ) ),
			array( __( 'See your month', 'wbw-qq-slug' ), __( 'Vehicle Rental → Calendar shows which vehicle is away on which day.', 'wbw-qq-slug' ) ),
		);
	}
}
