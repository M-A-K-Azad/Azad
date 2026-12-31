<?php
/**
 * Services, mechanics, service bays and the booking form of a garage.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const SERVICE  = 'wbwqq_service';
	const MECHANIC = 'wbwqq_mechanic';
	const BAY      = 'wbwqq_bay';

	public static function menu() {
		return __( 'Service Bookings', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-calendar-alt';
	}

	public static function about() {
		return __( 'Appointments for your garage, with services, mechanics, service bays and approval.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#0f766e', __( 'Workshop Teal', 'wbw-qq-slug' ) );
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		// The names of the services are only needed on the edit screens.
		$services = is_admin() ? WBWQQ_Kit::posts( self::SERVICE ) : array();
		$only     = array( 'type' => 'checks', 'label' => __( 'Only for these services', 'wbw-qq-slug' ), 'options' => $services, 'help' => __( 'None ticked: for all services.', 'wbw-qq-slug' ) );
		$off      = array( 'type' => 'lines', 'label' => __( 'Not available on', 'wbw-qq-slug' ), 'rows' => 4, 'help' => __( 'One on each line: 2027-05-01, or 2027-07-10 to 2027-07-24.', 'wbw-qq-slug' ) );
		$types    = array(
			WBWQQ_Slots::TYPE => array(
				'one'    => __( 'Booking', 'wbw-qq-slug' ),
				'many'   => __( 'Bookings', 'wbw-qq-slug' ),
				'title'  => array( 'name', 'car' ),
				'glue'   => ' – ',
				'csv'    => 'export',
				'intro'  => __( 'Bookings come from the form. You can also add one yourself, for example after a call.', 'wbw-qq-slug' ),
				'groups' => array(
					'work'   => __( 'Your work', 'wbw-qq-slug' ),
					'when'   => __( 'Appointment', 'wbw-qq-slug' ),
					'car'    => __( 'Vehicle', 'wbw-qq-slug' ),
					'person' => __( 'Customer', 'wbw-qq-slug' ),
				),
				'fields' => WBWQQ_Slots::work_fields() + array(
					'service'  => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::SERVICE, 'label' => __( 'Service', 'wbw-qq-slug' ), 'required' => true, 'column' => true, 'filter' => true ),
					'date'     => array( 'group' => 'when', 'type' => 'date', 'label' => __( 'Date', 'wbw-qq-slug' ), 'required' => true, 'column' => __( 'Appointment', 'wbw-qq-slug' ) ),
					'time'     => array( 'group' => 'when', 'type' => 'time', 'label' => __( 'Time', 'wbw-qq-slug' ), 'required' => true, 'column' => true ),
					'minutes'  => array( 'group' => 'when', 'type' => 'whole', 'label' => __( 'Duration', 'wbw-qq-slug' ), 'unit' => __( 'minutes', 'wbw-qq-slug' ), 'min' => 5, 'max' => 1440, 'help' => __( 'Empty: the duration of the service.', 'wbw-qq-slug' ) ),
					'mechanic' => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::MECHANIC, 'label' => __( 'Mechanic', 'wbw-qq-slug' ), 'empty' => __( 'Nobody yet', 'wbw-qq-slug' ), 'column' => true, 'filter' => true ),
					'bay'      => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::BAY, 'label' => __( 'Service bay', 'wbw-qq-slug' ), 'empty' => __( 'None yet', 'wbw-qq-slug' ), 'filter' => true ),
					'price'    => array( 'group' => 'when', 'type' => 'money', 'label' => __( 'Price', 'wbw-qq-slug' ) ),
					'car'      => array( 'group' => 'car', 'type' => 'text', 'label' => __( 'Make and model', 'wbw-qq-slug' ), 'required' => true, 'max' => 120 ),
					'year'     => array( 'group' => 'car', 'type' => 'year', 'label' => __( 'Year', 'wbw-qq-slug' ) ),
					'plate'    => array( 'group' => 'car', 'type' => 'text', 'label' => __( 'Registration number', 'wbw-qq-slug' ), 'max' => 20 ),
				) + WBWQQ_Slots::person_fields(),
			),
			self::SERVICE     => array(
				'one'    => __( 'Service', 'wbw-qq-slug' ),
				'many'   => __( 'Services', 'wbw-qq-slug' ),
				'title'  => array( 'service' ),
				'csv'    => 'both',
				'fields' => array(
					'service'  => array( 'type' => 'text', 'label' => __( 'Service name', 'wbw-qq-slug' ), 'required' => true, 'max' => 120 ),
					'category' => array( 'type' => 'text', 'label' => __( 'Category', 'wbw-qq-slug' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true ),
					'minutes'  => array( 'type' => 'whole', 'label' => __( 'Duration', 'wbw-qq-slug' ), 'unit' => __( 'minutes', 'wbw-qq-slug' ), 'required' => true, 'default' => '60', 'min' => 5, 'max' => 1440, 'column' => __( 'Minutes', 'wbw-qq-slug' ), 'help' => __( 'It must fit into your opening hours without a break.', 'wbw-qq-slug' ) ),
					'price'    => array( 'type' => 'money', 'label' => __( 'Price', 'wbw-qq-slug' ), 'column' => true, 'help' => __( 'Empty: no price is shown.', 'wbw-qq-slug' ) ),
					'from'     => array( 'type' => 'check', 'label' => __( 'Starting price', 'wbw-qq-slug' ), 'text' => __( 'Show “from” before the price', 'wbw-qq-slug' ) ),
					'about'    => array( 'type' => 'area', 'label' => __( 'Description', 'wbw-qq-slug' ), 'rows' => 3, 'max' => 600 ),
				),
			),
			self::MECHANIC    => array(
				'one'    => __( 'Mechanic', 'wbw-qq-slug' ),
				'many'   => __( 'Mechanics', 'wbw-qq-slug' ),
				'title'  => array( 'person' ),
				'intro'  => __( 'Each mechanic does one booking at a time. Visitors do not see the names.', 'wbw-qq-slug' ),
				'fields' => array(
					'person' => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 100 ),
					'post'   => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ), 'column' => true, 'help' => __( 'Gets an e-mail for each confirmed booking. Leave empty for none.', 'wbw-qq-slug' ) ),
					'only'   => $only,
					'off'    => $off,
				),
			),
			self::BAY         => array(
				'one'    => __( 'Service bay', 'wbw-qq-slug' ),
				'many'   => __( 'Service bays', 'wbw-qq-slug' ),
				'title'  => array( 'bay' ),
				'intro'  => __( 'One vehicle at a time stands in each bay.', 'wbw-qq-slug' ),
				'fields' => array(
					'bay'  => array( 'type' => 'text', 'label' => __( 'Name of the bay', 'wbw-qq-slug' ), 'required' => true, 'max' => 100 ),
					'only' => $only,
					'off'  => $off,
				),
			),
		);
		return $types;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'Form', 'wbw-qq-slug' ),
				'fields' => array(
					'title'  => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Book a car service', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'intro'  => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-qq-slug' ), 'default' => '' ),
					'places' => array( 'type' => 'whole', 'label' => __( 'Vehicles at the same time', 'wbw-qq-slug' ), 'default' => 1, 'min' => 1, 'max' => 100, 'help' => __( 'Only used while you have no mechanics and no service bays. With them, a time is free when a mechanic and a bay are free.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Kit::currency_fields(),
			),
			'hours'   => array(
				'label'  => __( 'Hours and holidays', 'wbw-qq-slug' ),
				'intro'  => __( 'Times are in the time zone of your website (Settings → General).', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Slots::hour_fields(),
			),
			'rules'   => array(
				'label'  => __( 'Approval and changes', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Slots::rule_fields(),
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

	/* ------------------------------------------------------------ who and where */

	public static function place_keys() {
		return array( 'date', 'time', 'minutes', 'service', 'mechanic', 'bay' );
	}

	/** The chosen service. */
	public static function what( $raw ) {
		$id = isset( $raw['service'] ) && is_scalar( $raw['service'] ) ? absint( $raw['service'] ) : 0;
		return $id && self::SERVICE === get_post_type( $id ) && 'publish' === get_post_status( $id ) ? array( 'service' => $id ) : new WP_Error( 'wbwqq', __( 'Choose a service first.', 'wbw-qq-slug' ) );
	}

	/** The same choice of a booking that exists. */
	public static function what_of( $v ) {
		return array( 'service' => (int) $v['service'], 'minutes' => (int) $v['minutes'] );
	}

	public static function length( $what ) {
		$m = empty( $what['minutes'] ) ? (int) WBWQQ_Records::get( $what['service'], 'minutes' ) : $what['minutes'];
		return $m > 0 ? $m : 60;
	}

	/** Mechanics or bays that can do a service on a date: list of ids, or null when the garage has none at all. */
	private static function people( $type, $service, $date ) {
		static $all = array();
		if ( ! isset( $all[ $type ] ) ) {
			$all[ $type ] = array();
			foreach ( array_keys( WBWQQ_Kit::posts( $type ) ) as $id ) {
				$all[ $type ][ $id ] = array( WBWQQ_Records::get( $id, 'only' ), WBWQQ_Records::get( $id, 'off' ) );
			}
		}
		if ( ! $all[ $type ] ) {
			return null;
		}
		$out = array();
		foreach ( $all[ $type ] as $id => $p ) {
			if ( ( ! is_array( $p[0] ) || ! $p[0] || in_array( (string) $service, array_map( 'strval', $p[0] ), true ) ) && ! WBWQQ_Slots::is_closed( $date, $p[1] ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	/** One who is free, '' when the garage has none of this kind, or false. */
	private static function free_one( $type, $key, $service, $date, $at_once, $busy ) {
		$can = self::people( $type, $service, $date );
		if ( null === $can ) {
			return '';
		}
		$taken   = array_filter( array_map( 'intval', wp_list_pluck( $at_once, $key ) ) );
		$free    = array_values( array_diff( $can, $taken ) );
		// Bookings that have nobody yet also need someone.
		$waiting = count( $at_once ) - count( $taken );
		if ( count( $free ) <= $waiting ) {
			return false;
		}
		// The one with the fewest bookings on this day.
		$load = array_count_values( array_filter( array_map( 'intval', wp_list_pluck( wp_list_filter( $busy, array( 'date' => $date ) ), $key ) ) ) );
		usort(
			$free,
			static function ( $a, $b ) use ( $load ) {
				return ( isset( $load[ $a ] ) ? $load[ $a ] : 0 ) - ( isset( $load[ $b ] ) ? $load[ $b ] : 0 );
			}
		);
		return (string) $free[0];
	}

	public static function fits( $what, $date, $from, $to, $busy ) {
		$at_once  = WBWQQ_Slots::meet( $busy, $date, $from, $to );
		$mechanic = self::free_one( self::MECHANIC, 'mechanic', $what['service'], $date, $at_once, $busy );
		$bay      = false === $mechanic ? false : self::free_one( self::BAY, 'bay', $what['service'], $date, $at_once, $busy );
		if ( false === $mechanic || false === $bay || ( '' === $mechanic && '' === $bay && count( $at_once ) >= (int) WBWQQ_Kit::opt( 'places' ) ) ) {
			return false;
		}
		return array( 'mechanic' => $mechanic, 'bay' => $bay );
	}

	/** Why a booking cannot be at this time. The garage may book outside its opening hours. */
	public static function clash( $id, $v ) {
		$from    = WBWQQ_Slots::minutes( $v['time'] );
		$at_once = WBWQQ_Slots::meet( WBWQQ_Slots::busy( $v['date'], $v['date'], $id ), $v['date'], $from, $from + max( 1, (int) $v['minutes'] ) );
		foreach ( array( 'mechanic' => __( 'This mechanic already has a booking at this time.', 'wbw-qq-slug' ), 'bay' => __( 'This service bay is already taken at this time.', 'wbw-qq-slug' ) ) as $key => $text ) {
			if ( $v[ $key ] && in_array( (string) $v[ $key ], array_map( 'strval', wp_list_pluck( $at_once, $key ) ), true ) ) {
				return $text;
			}
		}
		if ( ! $v['mechanic'] && ! $v['bay'] && false === self::fits( self::what_of( $v ), $v['date'], $from, $from + max( 1, (int) $v['minutes'] ), $at_once ) ) {
			return __( 'Nothing is free at this time.', 'wbw-qq-slug' );
		}
		return '';
	}

	public static function staff_mail( $v ) {
		return $v['mechanic'] ? (string) WBWQQ_Records::get( (int) $v['mechanic'], 'post' ) : '';
	}

	/** What customers and the e-mails say about a booking. */
	public static function facts_of( $id ) {
		$v = WBWQQ_Records::all( $id );
		return array_filter(
			array(
				__( 'Service', 'wbw-qq-slug' )  => WBWQQ_Records::show( $id, 'service' ),
				__( 'Date', 'wbw-qq-slug' )     => WBWQQ_Kit::day( $v['date'], 'l, ' . get_option( 'date_format' ) ),
				__( 'Time', 'wbw-qq-slug' )     => WBWQQ_Kit::hour( $v['time'] ),
				__( 'Duration', 'wbw-qq-slug' ) => sprintf( /* translators: %s: for example 1 h 30 min */ __( 'about %s', 'wbw-qq-slug' ), WBWQQ_Slots::span( $v['minutes'] ) ),
				__( 'Price', 'wbw-qq-slug' )    => '' === $v['price'] ? '' : self::price( (int) $v['service'], $v['price'] ),
				__( 'Vehicle', 'wbw-qq-slug' )  => trim( $v['year'] . ' ' . $v['car'] ),
			),
			'strlen'
		) + WBWQQ_Records::rows( $id, array( 'plate', 'name', 'email', 'phone', 'message' ) );
	}

	/** One line in the calendar of the dashboard. */
	public static function short( $v ) {
		return WBWQQ_Kit::hour( $v['time'] ) . ' ' . WBWQQ_Kit::name( (int) $v['service'] ) . ' · ' . $v['name'] . ( $v['mechanic'] && get_post( (int) $v['mechanic'] ) ? ' · ' . WBWQQ_Kit::name( (int) $v['mechanic'] ) : '' );
	}

	private static function price( $service, $n ) {
		/* translators: %s: price */
		return WBWQQ_Records::get( $service, 'from' ) ? sprintf( __( 'from %s', 'wbw-qq-slug' ), WBWQQ_Kit::money( $n ) ) : WBWQQ_Kit::money( $n );
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_car_service_booking' => array(
				'title'    => __( 'WBW Car Service Booking', 'wbw-qq-slug' ),
				'about'    => __( 'Customers choose a service and a free time.', 'wbw-qq-slug' ),
				'icon'     => 'calendar-alt',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_car_service_booking category="Tires"]', '[wbw_car_service_booking service="Oil change" title="Book an oil change"]' ),
				'atts'     => array(
					'title'    => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'service'  => array( __( 'Service chosen at first', 'wbw-qq-slug' ), __( 'Its name or its number.', 'wbw-qq-slug' ) ),
					'category' => array( __( 'Only this category', 'wbw-qq-slug' ), '' ),
				),
			),
		);
	}

	public static function forms() {
		return array(
			'book' => array(
				'button' => __( 'Send booking', 'wbw-qq-slug' ),
				'fields' => array(
					'car'   => array( 'type' => 'text', 'label' => __( 'Vehicle make and model', 'wbw-qq-slug' ), 'required' => true, 'max' => 120, 'heading' => __( 'Your vehicle', 'wbw-qq-slug' ) ),
					'year'  => array( 'type' => 'year', 'label' => __( 'Year', 'wbw-qq-slug' ), 'required' => true ),
					'plate' => array( 'type' => 'text', 'label' => __( 'Registration number (optional)', 'wbw-qq-slug' ), 'max' => 20 ),
				) + self::person() + array(
					'message' => array( 'type' => 'area', 'label' => __( 'More information', 'wbw-qq-slug' ), 'max' => 2000, 'rows' => 3 ),
				),
				'check'  => array( __CLASS__, 'check' ),
				'call'   => array( __CLASS__, 'book' ),
			),
		) + WBWQQ_Slots::own_forms();
	}

	private static function person() {
		$out                    = WBWQQ_Forms::person( true );
		$out['name']['heading'] = __( 'Your details', 'wbw-qq-slug' );
		return $out;
	}

	public static function check( $v, $raw ) {
		$wrong = array();
		if ( is_wp_error( self::what( $raw ) ) ) {
			$wrong['service'] = __( 'Choose a service.', 'wbw-qq-slug' );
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
		$id                  = WBWQQ_Slots::book(
			$v + array( 'service' => (string) $what['service'], 'price' => (string) WBWQQ_Records::get( $what['service'], 'price' ) ),
			static function () use ( $what, $date, $time ) {
				return WBWQQ_Slots::take( $what, $date, $time );
			}
		);
		return is_wp_error( $id ) ? $id : WBWQQ_Slots::thanks( $id );
	}

	/** Published services: id => label for the drop-down. */
	private static function services( $category ) {
		$out = array();
		foreach ( WBWQQ_Kit::posts( self::SERVICE ) as $id => $name ) {
			if ( '' === $category || 0 === strcasecmp( $category, (string) WBWQQ_Records::get( $id, 'category' ) ) ) {
				$p          = (string) WBWQQ_Records::get( $id, 'price' );
				$out[ $id ] = $name . ' (' . WBWQQ_Slots::span( self::length( array( 'service' => $id ) ) ) . ( '' === $p ? '' : ', ' . self::price( $id, $p ) ) . ')';
			}
		}
		return $out;
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'service' => '', 'category' => '' );
		$own  = is_admin() ? '' : WBWQQ_Slots::own_page();
		if ( $own ) {
			return WBWQQ_Kit::open() . $own . WBWQQ_Kit::close();
		}
		$list = self::services( trim( $atts['category'] ) );
		if ( ! $list ) {
			return WBWQQ_Kit::hint( __( 'The booking form appears here when you have added services under Service Bookings → Services.', 'wbw-qq-slug' ) );
		}
		$back  = WBWQQ_Forms::back( 'book' );
		$first = $back && isset( $back['values']['service'] ) ? $back['values']['service'] : trim( $atts['service'] );
		if ( '' !== $first && ! isset( $list[ $first ] ) ) {
			foreach ( array_keys( $list ) as $id ) {
				$first = 0 === strcasecmp( WBWQQ_Kit::name( $id ), $first ) ? (string) $id : $first;
			}
		}
		$wrong  = $back ? $back['wrong'] : array();
		$about  = '';
		foreach ( array_keys( $list ) as $id ) {
			$text   = (string) WBWQQ_Records::get( $id, 'about' );
			$about .= '' === $text ? '' : '<li data-for="' . (int) $id . '"><strong>' . esc_html( WBWQQ_Kit::name( $id ) ) . ':</strong> ' . nl2br( esc_html( $text ) ) . '</li>';
		}
		$before = '<div class="wbwqq-grid">' . WBWQQ_Kit::field( 'service', array( 'type' => 'choice', 'label' => __( 'Service', 'wbw-qq-slug' ), 'options' => $list, 'required' => true, 'wide' => true, 'data' => 'service', 'empty' => __( 'Choose a service…', 'wbw-qq-slug' ) ), 1 === count( $list ) ? (string) key( $list ) : $first, 'wbwqq', isset( $wrong['service'] ) ? $wrong['service'] : '' ) . '</div>'
			. ( $about ? '<ul class="wbwqq-about">' . $about . '</ul>' : '' )
			. '<h3 class="wbwqq-part">' . esc_html__( 'Date and time', 'wbw-qq-slug' ) . '</h3>' . WBWQQ_Slots::picker( $back ? $back['values'] : array(), isset( $wrong['when'] ) ? $wrong['when'] : '' );
		$intro  = (string) WBWQQ_Kit::opt( 'intro' );
		return WBWQQ_Kit::open() . WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::opt( 'title' ) ) . ( '' === $intro ? '' : '<p>' . nl2br( esc_html( $intro ) ) . '</p>' )
			. WBWQQ_Forms::render( 'book', array(), array(), array( 'before' => $before, 'more' => WBWQQ_Kit::whatsapp( __( 'Hello, I would like to book a car service.', 'wbw-qq-slug' ) ) ) ) . WBWQQ_Kit::close();
	}

	/* ------------------------------------------------------------ dashboard */

	public static function saved( $id, $type, $v, $old ) {
		if ( WBWQQ_Slots::TYPE !== $type ) {
			foreach ( array( 'off' ) as $key ) {
				$bad = isset( $v[ $key ] ) ? WBWQQ_Slots::bad_lines( $v[ $key ] ) : array();
				if ( $bad ) {
					/* translators: %s: lines of text */
					return sprintf( __( 'These dates cannot be read and are not used: %s', 'wbw-qq-slug' ), implode( '; ', $bad ) );
				}
			}
			return '';
		}
		// A booking that was added by hand takes duration and price from the service.
		$service = (int) $v['service'];
		if ( '' === $v['minutes'] && $service ) {
			$v['minutes'] = (string) self::length( array( 'service' => $service ) );
			WBWQQ_Records::set( $id, 'minutes', $v['minutes'] );
		}
		if ( '' === $v['price'] && '' === $old['date'] && $service ) {
			$v['price'] = (string) WBWQQ_Records::get( $service, 'price' );
			WBWQQ_Records::set( $id, 'price', $v['price'] );
		}
		return WBWQQ_Slots::saved( $id, $v, $old );
	}

	public static function row_actions( $actions, $post ) {
		return WBWQQ_Slots::row_actions( $actions, $post );
	}

	public static function preview() {
		$out = self::show( array() );
		return $out ? $out : WBWQQ_Kit::hint( __( 'Add a service first.', 'wbw-qq-slug' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set your hours', 'wbw-qq-slug' ), __( 'On the Hours and holidays tab: opening hours for each weekday, how often a booking can start, and closed dates.', 'wbw-qq-slug' ) ),
			array( __( 'Add your services', 'wbw-qq-slug' ), __( 'Service Bookings → Services, with duration and price. Or fill in the CSV template under Import / Export.', 'wbw-qq-slug' ) ),
			array( __( 'Add mechanics and bays (optional)', 'wbw-qq-slug' ), __( 'A time is then free only when a mechanic and a bay are free. The plugin gives each booking to the one with the fewest bookings that day.', 'wbw-qq-slug' ) ),
			array( __( 'Add the form to a page', 'wbw-qq-slug' ), __( 'Add the “WBW Car Service Booking” block or the shortcode.', 'wbw-qq-slug' ) ),
			array( __( 'Answer bookings', 'wbw-qq-slug' ), __( 'Approve or reject under Bookings with one click. To move a booking, open it and change date or time. The customer gets an e-mail.', 'wbw-qq-slug' ) ),
			array( __( 'See your week', 'wbw-qq-slug' ), __( 'Service Bookings → Calendar shows all bookings of a month.', 'wbw-qq-slug' ) ),
		);
	}
}
