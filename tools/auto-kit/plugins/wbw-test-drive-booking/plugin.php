<?php
/**
 * Vehicles, locations, staff and the test drive form of a dealership.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const VEHICLE  = 'wbwqq_vehicle';
	const LOCATION = 'wbwqq_location';
	const STAFF    = 'wbwqq_staff';

	public static function menu() {
		return __( 'Test Drives', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-car';
	}

	public static function about() {
		return __( 'Test drive appointments for your dealership, with vehicles, locations, staff and approval.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#4338ca', __( 'Showroom Indigo', 'wbw-qq-slug' ) );
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		// The names of the locations are only needed on the edit screens.
		$places = is_admin() ? WBWQQ_Kit::posts( self::LOCATION ) : array();
		$where  = array( 'type' => 'checks', 'label' => __( 'Locations', 'wbw-qq-slug' ), 'options' => $places, 'help' => __( 'None ticked: at all locations.', 'wbw-qq-slug' ) );
		$off    = array( 'type' => 'lines', 'label' => __( 'Not available on', 'wbw-qq-slug' ), 'rows' => 4, 'help' => __( 'One on each line: 2027-05-01, or 2027-07-10 to 2027-07-24.', 'wbw-qq-slug' ) );
		$types  = array(
			WBWQQ_Slots::TYPE => array(
				'one'    => __( 'Test drive', 'wbw-qq-slug' ),
				'many'   => __( 'Test drives', 'wbw-qq-slug' ),
				'title'  => array( 'name' ),
				'csv'    => 'export',
				'intro'  => __( 'Test drives come from the form. You can also add one yourself, for example after a call.', 'wbw-qq-slug' ),
				'groups' => array(
					'work'   => __( 'Your work', 'wbw-qq-slug' ),
					'when'   => __( 'Appointment', 'wbw-qq-slug' ),
					'person' => __( 'Customer', 'wbw-qq-slug' ),
				),
				'fields' => WBWQQ_Slots::work_fields() + array(
					'vehicle'  => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::VEHICLE, 'label' => __( 'Vehicle', 'wbw-qq-slug' ), 'required' => true, 'column' => true, 'filter' => true ),
					'date'     => array( 'group' => 'when', 'type' => 'date', 'label' => __( 'Date', 'wbw-qq-slug' ), 'required' => true, 'column' => true ),
					'time'     => array( 'group' => 'when', 'type' => 'time', 'label' => __( 'Time', 'wbw-qq-slug' ), 'required' => true, 'column' => true ),
					'minutes'  => array( 'group' => 'when', 'type' => 'whole', 'label' => __( 'Duration', 'wbw-qq-slug' ), 'unit' => __( 'minutes', 'wbw-qq-slug' ), 'min' => 5, 'max' => 1440, 'help' => __( 'Empty: the usual duration for this vehicle.', 'wbw-qq-slug' ) ),
					'location' => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::LOCATION, 'label' => __( 'Location', 'wbw-qq-slug' ), 'empty' => __( 'None', 'wbw-qq-slug' ), 'filter' => true ),
					'staff'    => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::STAFF, 'label' => __( 'Staff', 'wbw-qq-slug' ), 'empty' => __( 'Nobody yet', 'wbw-qq-slug' ), 'column' => true, 'filter' => true ),
				) + WBWQQ_Slots::person_fields() + array(
					'license' => array( 'group' => 'person', 'type' => 'check', 'label' => __( 'Driving license', 'wbw-qq-slug' ), 'text' => __( 'The customer confirmed to have a valid driving license', 'wbw-qq-slug' ) ),
				),
			),
			self::VEHICLE     => array(
				'one'     => __( 'Vehicle', 'wbw-qq-slug' ),
				'many'    => __( 'Vehicles', 'wbw-qq-slug' ),
				'title'   => array( 'vehicle' ),
				'picture' => true,
				'csv'     => 'both',
				'fields'  => array(
					'vehicle' => array( 'type' => 'text', 'label' => __( 'Vehicle name', 'wbw-qq-slug' ), 'required' => true, 'max' => 120, 'help' => __( 'For example: 2027 Sample Comet GT.', 'wbw-qq-slug' ) ),
					'stock'   => array( 'type' => 'text', 'label' => __( 'Stock number', 'wbw-qq-slug' ), 'max' => 40, 'column' => true, 'help' => __( 'Only for you.', 'wbw-qq-slug' ) ),
					'minutes' => array( 'type' => 'whole', 'label' => __( 'Duration of a test drive', 'wbw-qq-slug' ), 'unit' => __( 'minutes', 'wbw-qq-slug' ), 'min' => 5, 'max' => 1440, 'help' => __( 'Empty: the usual duration from the settings.', 'wbw-qq-slug' ) ),
					'about'   => array( 'type' => 'area', 'label' => __( 'Short description', 'wbw-qq-slug' ), 'rows' => 3, 'max' => 600 ),
					'places'  => $where,
					'off'     => $off,
				),
			),
			self::LOCATION    => array(
				'one'    => __( 'Location', 'wbw-qq-slug' ),
				'many'   => __( 'Locations', 'wbw-qq-slug' ),
				'title'  => array( 'place' ),
				'intro'  => __( 'Optional. With two or more, customers choose one.', 'wbw-qq-slug' ),
				'fields' => array(
					'place'   => array( 'type' => 'text', 'label' => __( 'Name of the location', 'wbw-qq-slug' ), 'required' => true, 'max' => 120 ),
					'address' => array( 'type' => 'area', 'label' => __( 'Address', 'wbw-qq-slug' ), 'rows' => 3, 'max' => 300 ),
					'tel'     => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'column' => true ),
					'post'    => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ), 'help' => __( 'Gets an e-mail for each confirmed test drive here. Leave empty for none.', 'wbw-qq-slug' ) ),
					'off'     => array( 'label' => __( 'Closed on', 'wbw-qq-slug' ) ) + $off,
				),
			),
			self::STAFF       => array(
				'one'    => __( 'Staff member', 'wbw-qq-slug' ),
				'many'   => __( 'Staff', 'wbw-qq-slug' ),
				'title'  => array( 'person' ),
				'intro'  => __( 'Optional. Each person takes one test drive at a time. Visitors do not see the names.', 'wbw-qq-slug' ),
				'fields' => array(
					'person' => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 100 ),
					'post'   => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ), 'column' => true, 'help' => __( 'Gets an e-mail for each confirmed test drive. Leave empty for none.', 'wbw-qq-slug' ) ),
					'places' => $where,
					'off'    => $off,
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
					'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Book a test drive', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'intro'   => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-qq-slug' ), 'default' => '' ),
					'license' => array( 'type' => 'text', 'label' => __( 'Text for the driving license', 'wbw-qq-slug' ), 'default' => __( 'I have a valid driving license and will bring it with me.', 'wbw-qq-slug' ), 'max' => 300, 'help' => __( 'Customers must tick it. The plugin does not ask for a license number.', 'wbw-qq-slug' ) ),
					'show'    => array( 'type' => 'check', 'label' => __( 'Vehicle', 'wbw-qq-slug' ), 'text' => __( 'Show picture and description of the chosen vehicle', 'wbw-qq-slug' ), 'default' => 1 ),
				),
			),
			'hours'   => array(
				'label'  => __( 'Dates and times', 'wbw-qq-slug' ),
				'intro'  => __( 'Times are in the time zone of your website (Settings → General).', 'wbw-qq-slug' ),
				'fields' => array(
					'minutes' => array( 'type' => 'whole', 'label' => __( 'Duration of a test drive', 'wbw-qq-slug' ), 'unit' => __( 'minutes', 'wbw-qq-slug' ), 'default' => 30, 'min' => 5, 'max' => 1440 ),
					'gap'     => array( 'type' => 'whole', 'label' => __( 'Break between two test drives', 'wbw-qq-slug' ), 'unit' => __( 'minutes', 'wbw-qq-slug' ), 'default' => 15, 'min' => 0, 'max' => 600, 'help' => __( 'For the same vehicle or the same person, for example to clean the vehicle.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Slots::hour_fields( '10:00-18:00' ),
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
		return array( 'date', 'time', 'minutes', 'vehicle', 'location', 'staff' );
	}

	/** Locations where something is: ids, all of them when nothing is ticked. */
	private static function places( $id ) {
		$all  = array_keys( WBWQQ_Kit::posts( self::LOCATION ) );
		$only = array_filter( array_map( 'intval', (array) WBWQQ_Records::get( $id, 'places' ) ) );
		return $only ? array_values( array_intersect( $all, $only ) ) : $all;
	}

	/** The chosen vehicle and location. */
	public static function what( $raw ) {
		$id  = isset( $raw['vehicle'] ) && is_scalar( $raw['vehicle'] ) ? absint( $raw['vehicle'] ) : 0;
		$at  = isset( $raw['location'] ) && is_scalar( $raw['location'] ) ? absint( $raw['location'] ) : 0;
		$bad = static function ( $text, $key ) {
			return new WP_Error( 'wbwqq', $text, array( $key => $text ) );
		};
		if ( ! $id || self::VEHICLE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return $bad( __( 'Choose a vehicle first.', 'wbw-qq-slug' ), 'vehicle' );
		}
		$can = self::places( $id );
		if ( ! $at && count( $can ) > 1 ) {
			return $bad( __( 'Choose a location.', 'wbw-qq-slug' ), 'location' );
		}
		if ( $at && ! in_array( $at, $can, true ) ) {
			$names = array_map( array( 'WBWQQ_Kit', 'name' ), $can );
			/* translators: %s: list of locations */
			return $bad( $names ? sprintf( __( 'This vehicle is at: %s.', 'wbw-qq-slug' ), implode( ', ', $names ) ) : __( 'This vehicle is not available at the moment.', 'wbw-qq-slug' ), 'location' );
		}
		return array( 'vehicle' => $id, 'location' => $at ? $at : ( $can ? $can[0] : 0 ) );
	}

	/** The same choice of a booking that exists. */
	public static function what_of( $v ) {
		return array( 'vehicle' => (int) $v['vehicle'], 'location' => (int) $v['location'], 'minutes' => (int) $v['minutes'] );
	}

	public static function length( $what ) {
		$m = empty( $what['minutes'] ) ? (int) WBWQQ_Records::get( $what['vehicle'], 'minutes' ) : $what['minutes'];
		return $m > 0 ? $m : max( 5, (int) WBWQQ_Kit::opt( 'minutes' ) );
	}

	/** Vehicle and location can have their own dates off. */
	public static function open_on( $what, $date ) {
		return ! WBWQQ_Slots::is_closed( $date, WBWQQ_Records::get( $what['vehicle'], 'off' ) ) && ! ( $what['location'] && WBWQQ_Slots::is_closed( $date, WBWQQ_Records::get( $what['location'], 'off' ) ) );
	}

	/** Staff for a location on a date, or null when the dealership has no staff list. */
	private static function team( $location, $date ) {
		static $all = null;
		if ( null === $all ) {
			$all = array();
			foreach ( array_keys( WBWQQ_Kit::posts( self::STAFF ) ) as $id ) {
				$all[ $id ] = array( array_filter( array_map( 'intval', (array) WBWQQ_Records::get( $id, 'places' ) ) ), WBWQQ_Records::get( $id, 'off' ) );
			}
		}
		if ( ! $all ) {
			return null;
		}
		$out = array();
		foreach ( $all as $id => $p ) {
			if ( ( ! $p[0] || ! $location || in_array( $location, $p[0], true ) ) && ! WBWQQ_Slots::is_closed( $date, $p[1] ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	public static function fits( $what, $date, $from, $to, $busy ) {
		$gap     = (int) WBWQQ_Kit::opt( 'gap' );
		$at_once = WBWQQ_Slots::meet( $busy, $date, $from - $gap, $to + $gap );
		if ( in_array( (int) $what['vehicle'], array_map( 'intval', wp_list_pluck( $at_once, 'vehicle' ) ), true ) ) {
			return false;
		}
		$out  = array( 'location' => $what['location'] ? (string) $what['location'] : '', 'staff' => '' );
		$team = self::team( $what['location'], $date );
		if ( null === $team ) {
			return $out;
		}
		$taken = array_filter( array_map( 'intval', wp_list_pluck( $at_once, 'staff' ) ) );
		$free  = array_values( array_diff( $team, $taken ) );
		// Test drives that have nobody yet also need someone.
		if ( count( $free ) <= count( $at_once ) - count( $taken ) ) {
			return false;
		}
		// The one with the fewest test drives on this day.
		$load = array_count_values( array_filter( array_map( 'intval', wp_list_pluck( wp_list_filter( $busy, array( 'date' => $date ) ), 'staff' ) ) ) );
		usort(
			$free,
			static function ( $a, $b ) use ( $load ) {
				return ( isset( $load[ $a ] ) ? $load[ $a ] : 0 ) - ( isset( $load[ $b ] ) ? $load[ $b ] : 0 );
			}
		);
		return array( 'staff' => (string) $free[0] ) + $out;
	}

	/** Why a booking cannot be at this time. The dealership may book outside its hours and without the break. */
	public static function clash( $id, $v ) {
		$from    = WBWQQ_Slots::minutes( $v['time'] );
		$at_once = WBWQQ_Slots::meet( WBWQQ_Slots::busy( $v['date'], $v['date'], $id ), $v['date'], $from, $from + max( 1, (int) $v['minutes'] ) );
		foreach ( array( 'vehicle' => __( 'This vehicle already has a test drive at this time.', 'wbw-qq-slug' ), 'staff' => __( 'This staff member already has a test drive at this time.', 'wbw-qq-slug' ) ) as $key => $text ) {
			if ( $v[ $key ] && in_array( (string) $v[ $key ], array_map( 'strval', wp_list_pluck( $at_once, $key ) ), true ) ) {
				return $text;
			}
		}
		return '';
	}

	/** Staff and location get the confirmed test drives. */
	public static function staff_mail( $v ) {
		return array_values( array_unique( array_filter( array( $v['staff'] ? (string) WBWQQ_Records::get( (int) $v['staff'], 'post' ) : '', $v['location'] ? (string) WBWQQ_Records::get( (int) $v['location'], 'post' ) : '' ) ) ) );
	}

	/** What customers and the e-mails say about a booking. */
	public static function facts_of( $id ) {
		$v  = WBWQQ_Records::all( $id );
		$at = (int) $v['location'];
		return array_filter(
			array(
				__( 'Vehicle', 'wbw-qq-slug' )  => WBWQQ_Records::show( $id, 'vehicle' ),
				__( 'Date', 'wbw-qq-slug' )     => WBWQQ_Kit::day( $v['date'], 'l, ' . get_option( 'date_format' ) ),
				__( 'Time', 'wbw-qq-slug' )     => WBWQQ_Kit::hour( $v['time'] ),
				__( 'Duration', 'wbw-qq-slug' ) => sprintf( /* translators: %s: for example 1 h 30 min */ __( 'about %s', 'wbw-qq-slug' ), WBWQQ_Slots::span( $v['minutes'] ) ),
				__( 'Location', 'wbw-qq-slug' ) => $at && get_post( $at ) ? implode( ', ', array_filter( array( WBWQQ_Kit::name( $at ), str_replace( "\n", ', ', (string) WBWQQ_Records::get( $at, 'address' ) ), (string) WBWQQ_Records::get( $at, 'tel' ) ) ) ) : '',
			),
			'strlen'
		) + WBWQQ_Records::rows( $id, array( 'name', 'email', 'phone', 'message' ) ) + ( $v['license'] ? array( __( 'Driving license', 'wbw-qq-slug' ) => __( 'Confirmed. Please bring it with you.', 'wbw-qq-slug' ) ) : array() );
	}

	/** One line in the calendar of the dashboard. */
	public static function short( $v ) {
		return WBWQQ_Kit::hour( $v['time'] ) . ' ' . WBWQQ_Kit::name( (int) $v['vehicle'] ) . ' · ' . $v['name'] . ( $v['staff'] && get_post( (int) $v['staff'] ) ? ' · ' . WBWQQ_Kit::name( (int) $v['staff'] ) : '' );
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_test_drive_booking' => array(
				'title'    => __( 'WBW Test Drive Booking', 'wbw-qq-slug' ),
				'about'    => __( 'Visitors choose a vehicle and a free time for a test drive.', 'wbw-qq-slug' ),
				'icon'     => 'car',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_test_drive_booking vehicle="2027 Sample Comet GT"]', '[wbw_test_drive_booking title="none"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'vehicle' => array( __( 'Only this vehicle', 'wbw-qq-slug' ), __( 'Its name or its number, for a page about one vehicle.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	public static function forms() {
		return array(
			'book' => array(
				'button' => __( 'Request test drive', 'wbw-qq-slug' ),
				'fields' => self::person() + array(
					'license' => array( 'type' => 'check', 'label' => __( 'Driving license', 'wbw-qq-slug' ), 'text' => WBWQQ_Kit::opt( 'license' ), 'required' => true, 'wide' => true ),
				),
				'check'  => array( __CLASS__, 'check' ),
				'call'   => array( __CLASS__, 'book' ),
			),
		) + WBWQQ_Slots::own_forms();
	}

	private static function person() {
		$out                    = WBWQQ_Forms::person( true );
		$out['name']['heading'] = __( 'Your details', 'wbw-qq-slug' );
		return $out + array( 'message' => array( 'type' => 'area', 'label' => __( 'Message', 'wbw-qq-slug' ), 'max' => 2000, 'rows' => 3 ) );
	}

	public static function check( $v, $raw ) {
		$what                = self::what( $raw );
		$wrong               = is_wp_error( $what ) ? (array) $what->get_error_data() : array();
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
			$v + array( 'vehicle' => (string) $what['vehicle'] ),
			static function () use ( $what, $date, $time ) {
				return WBWQQ_Slots::take( $what, $date, $time );
			}
		);
		return is_wp_error( $id ) ? $id : WBWQQ_Slots::thanks( $id );
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'vehicle' => '' );
		$own  = is_admin() ? '' : WBWQQ_Slots::own_page();
		if ( $own ) {
			return WBWQQ_Kit::open() . $own . WBWQQ_Kit::close();
		}
		$list = WBWQQ_Kit::posts( self::VEHICLE );
		$only = trim( $atts['vehicle'] );
		if ( '' !== $only ) {
			$hit = isset( $list[ $only ] ) ? (int) $only : 0;
			foreach ( $list as $id => $name ) {
				$hit = 0 === strcasecmp( $name, $only ) ? $id : $hit;
			}
			$list = $hit ? array( $hit => $list[ $hit ] ) : array();
		}
		if ( ! $list ) {
			return WBWQQ_Kit::hint( '' !== $only ? __( 'The vehicle in this block or shortcode does not exist. Check its name under Test Drives → Vehicles.', 'wbw-qq-slug' ) : __( 'The test drive form appears here when you have added vehicles under Test Drives → Vehicles.', 'wbw-qq-slug' ) );
		}
		$back   = WBWQQ_Forms::back( 'book' );
		$values = $back ? $back['values'] : array();
		$wrong  = $back ? $back['wrong'] : array();
		$first  = 1 === count( $list ) ? (string) key( $list ) : ( isset( $values['vehicle'] ) ? $values['vehicle'] : WBWQQ_Kit::get( 'wbwqq_vehicle' ) );
		$places = WBWQQ_Kit::posts( self::LOCATION );
		$before = '<div class="wbwqq-grid">' . WBWQQ_Kit::field( 'vehicle', array( 'type' => 'choice', 'label' => __( 'Vehicle', 'wbw-qq-slug' ), 'options' => $list, 'required' => true, 'wide' => count( $places ) < 2, 'data' => 'vehicle', 'empty' => 1 === count( $list ) ? false : __( 'Choose a vehicle…', 'wbw-qq-slug' ) ), $first, 'wbwqq', isset( $wrong['vehicle'] ) ? $wrong['vehicle'] : '' );
		if ( count( $places ) > 1 ) {
			$before .= WBWQQ_Kit::field( 'location', array( 'type' => 'choice', 'label' => __( 'Location', 'wbw-qq-slug' ), 'options' => $places, 'data' => 'location', 'empty' => __( 'Choose a location…', 'wbw-qq-slug' ) ), isset( $values['location'] ) ? $values['location'] : '', 'wbwqq', isset( $wrong['location'] ) ? $wrong['location'] : '' );
		}
		$before .= '</div>' . ( WBWQQ_Kit::opt( 'show' ) ? self::cars( array_keys( $list ) ) : '' )
			. '<h3 class="wbwqq-part">' . esc_html__( 'Date and time', 'wbw-qq-slug' ) . '</h3>' . WBWQQ_Slots::picker( $values, isset( $wrong['when'] ) ? $wrong['when'] : '' );
		$intro   = (string) WBWQQ_Kit::opt( 'intro' );
		return WBWQQ_Kit::open() . WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::opt( 'title' ) ) . ( '' === $intro ? '' : '<p>' . nl2br( esc_html( $intro ) ) . '</p>' )
			. WBWQQ_Forms::render( 'book', array(), array(), array( 'before' => $before, 'more' => WBWQQ_Kit::whatsapp( __( 'Hello, I would like to book a test drive.', 'wbw-qq-slug' ) ) ) ) . WBWQQ_Kit::close();
	}

	/** Pictures and descriptions. The script shows only the chosen vehicle. */
	private static function cars( $ids ) {
		$out = '';
		foreach ( $ids as $id ) {
			$pic   = get_the_post_thumbnail( $id, 'medium_large', array( 'alt' => '', 'loading' => 'lazy' ) );
			$text  = (string) WBWQQ_Records::get( $id, 'about' );
			$out  .= $pic || '' !== $text ? '<li data-for="' . (int) $id . '">' . $pic . '<div><strong>' . esc_html( WBWQQ_Kit::name( $id ) ) . '</strong>' . ( '' === $text ? '' : '<p>' . nl2br( esc_html( $text ) ) . '</p>' ) . '</div></li>' : '';
		}
		return $out ? '<ul class="wbwqq-chosen" role="list">' . $out . '</ul>' : '';
	}

	/* ------------------------------------------------------------ dashboard */

	public static function saved( $id, $type, $v, $old ) {
		if ( WBWQQ_Slots::TYPE !== $type ) {
			$bad = isset( $v['off'] ) ? WBWQQ_Slots::bad_lines( $v['off'] ) : array();
			/* translators: %s: lines of text */
			return $bad ? sprintf( __( 'These dates cannot be read and are not used: %s', 'wbw-qq-slug' ), implode( '; ', $bad ) ) : '';
		}
		if ( '' === $v['minutes'] && $v['vehicle'] ) {
			$v['minutes'] = (string) self::length( array( 'vehicle' => (int) $v['vehicle'] ) );
			WBWQQ_Records::set( $id, 'minutes', $v['minutes'] );
		}
		return WBWQQ_Slots::saved( $id, $v, $old );
	}

	public static function row_actions( $actions, $post ) {
		return WBWQQ_Slots::row_actions( $actions, $post );
	}

	public static function preview() {
		$out = self::show( array() );
		return $out ? $out : WBWQQ_Kit::hint( __( 'Add a vehicle first.', 'wbw-qq-slug' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set dates and times', 'wbw-qq-slug' ), __( 'On the Dates and times tab: hours for each weekday, duration, the break between two test drives, and closed dates.', 'wbw-qq-slug' ) ),
			array( __( 'Add your vehicles', 'wbw-qq-slug' ), __( 'Test Drives → Vehicles, with a picture. Or fill in the CSV template under Import / Export.', 'wbw-qq-slug' ) ),
			array( __( 'Add locations and staff (optional)', 'wbw-qq-slug' ), __( 'With staff, a time is free only when somebody is free. The plugin gives each test drive to the person with the fewest that day.', 'wbw-qq-slug' ) ),
			array( __( 'Add the form to a page', 'wbw-qq-slug' ), __( 'Add the “WBW Test Drive Booking” block or the shortcode. For a page about one vehicle, enter its name in the block.', 'wbw-qq-slug' ) ),
			array( __( 'Answer bookings', 'wbw-qq-slug' ), __( 'Approve or reject with one click. To move a test drive, open it and change date or time. The customer gets an e-mail.', 'wbw-qq-slug' ) ),
			array( __( 'See your month', 'wbw-qq-slug' ), __( 'Test Drives → Calendar shows all appointments.', 'wbw-qq-slug' ) ),
		);
	}
}
