<?php
/**
 * Vehicles, locations, staff and the test drive form of a dealership.
 *
 * @package WBWTD
 */

defined( 'ABSPATH' ) || exit;

class WBWTD_Plugin {

	const VEHICLE  = 'wbwtd_vehicle';
	const LOCATION = 'wbwtd_location';
	const STAFF    = 'wbwtd_staff';

	public static function menu() {
		return __( 'Test Drives', 'wbw-test-drive-booking' );
	}

	public static function icon() {
		return 'dashicons-car';
	}

	public static function about() {
		return __( 'Test drive appointments for your dealership, with vehicles, locations, staff and approval.', 'wbw-test-drive-booking' );
	}

	public static function colours() {
		return array( '#4338ca', __( 'Showroom Indigo', 'wbw-test-drive-booking' ) );
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		// The names of the locations are only needed on the edit screens.
		$places = is_admin() ? WBWTD_Kit::posts( self::LOCATION ) : array();
		$where  = array( 'type' => 'checks', 'label' => __( 'Locations', 'wbw-test-drive-booking' ), 'options' => $places, 'help' => __( 'None ticked: at all locations.', 'wbw-test-drive-booking' ) );
		$off    = array( 'type' => 'lines', 'label' => __( 'Not available on', 'wbw-test-drive-booking' ), 'rows' => 4, 'help' => __( 'One on each line: 2027-05-01, or 2027-07-10 to 2027-07-24.', 'wbw-test-drive-booking' ) );
		$types  = array(
			WBWTD_Slots::TYPE => array(
				'one'    => __( 'Test drive', 'wbw-test-drive-booking' ),
				'many'   => __( 'Test drives', 'wbw-test-drive-booking' ),
				'title'  => array( 'name' ),
				'csv'    => 'export',
				'intro'  => __( 'Test drives come from the form. You can also add one yourself, for example after a call.', 'wbw-test-drive-booking' ),
				'groups' => array(
					'work'   => __( 'Your work', 'wbw-test-drive-booking' ),
					'when'   => __( 'Appointment', 'wbw-test-drive-booking' ),
					'person' => __( 'Customer', 'wbw-test-drive-booking' ),
				),
				'fields' => WBWTD_Slots::work_fields() + array(
					'vehicle'  => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::VEHICLE, 'label' => __( 'Vehicle', 'wbw-test-drive-booking' ), 'required' => true, 'column' => true, 'filter' => true ),
					'date'     => array( 'group' => 'when', 'type' => 'date', 'label' => __( 'Date', 'wbw-test-drive-booking' ), 'required' => true, 'column' => true ),
					'time'     => array( 'group' => 'when', 'type' => 'time', 'label' => __( 'Time', 'wbw-test-drive-booking' ), 'required' => true, 'column' => true ),
					'minutes'  => array( 'group' => 'when', 'type' => 'whole', 'label' => __( 'Duration', 'wbw-test-drive-booking' ), 'unit' => __( 'minutes', 'wbw-test-drive-booking' ), 'min' => 5, 'max' => 1440, 'help' => __( 'Empty: the usual duration for this vehicle.', 'wbw-test-drive-booking' ) ),
					'location' => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::LOCATION, 'label' => __( 'Location', 'wbw-test-drive-booking' ), 'empty' => __( 'None', 'wbw-test-drive-booking' ), 'filter' => true ),
					'staff'    => array( 'group' => 'when', 'type' => 'post', 'post_type' => self::STAFF, 'label' => __( 'Staff', 'wbw-test-drive-booking' ), 'empty' => __( 'Nobody yet', 'wbw-test-drive-booking' ), 'column' => true, 'filter' => true ),
				) + WBWTD_Slots::person_fields() + array(
					'license' => array( 'group' => 'person', 'type' => 'check', 'label' => __( 'Driving license', 'wbw-test-drive-booking' ), 'text' => __( 'The customer confirmed to have a valid driving license', 'wbw-test-drive-booking' ) ),
				),
			),
			self::VEHICLE     => array(
				'one'     => __( 'Vehicle', 'wbw-test-drive-booking' ),
				'many'    => __( 'Vehicles', 'wbw-test-drive-booking' ),
				'title'   => array( 'vehicle' ),
				'picture' => true,
				'csv'     => 'both',
				'fields'  => array(
					'vehicle' => array( 'type' => 'text', 'label' => __( 'Vehicle name', 'wbw-test-drive-booking' ), 'required' => true, 'max' => 120, 'help' => __( 'For example: 2027 Sample Comet GT.', 'wbw-test-drive-booking' ) ),
					'stock'   => array( 'type' => 'text', 'label' => __( 'Stock number', 'wbw-test-drive-booking' ), 'max' => 40, 'column' => true, 'help' => __( 'Only for you.', 'wbw-test-drive-booking' ) ),
					'minutes' => array( 'type' => 'whole', 'label' => __( 'Duration of a test drive', 'wbw-test-drive-booking' ), 'unit' => __( 'minutes', 'wbw-test-drive-booking' ), 'min' => 5, 'max' => 1440, 'help' => __( 'Empty: the usual duration from the settings.', 'wbw-test-drive-booking' ) ),
					'about'   => array( 'type' => 'area', 'label' => __( 'Short description', 'wbw-test-drive-booking' ), 'rows' => 3, 'max' => 600 ),
					'places'  => $where,
					'off'     => $off,
				),
			),
			self::LOCATION    => array(
				'one'    => __( 'Location', 'wbw-test-drive-booking' ),
				'many'   => __( 'Locations', 'wbw-test-drive-booking' ),
				'title'  => array( 'place' ),
				'intro'  => __( 'Optional. With two or more, customers choose one.', 'wbw-test-drive-booking' ),
				'fields' => array(
					'place'   => array( 'type' => 'text', 'label' => __( 'Name of the location', 'wbw-test-drive-booking' ), 'required' => true, 'max' => 120 ),
					'address' => array( 'type' => 'area', 'label' => __( 'Address', 'wbw-test-drive-booking' ), 'rows' => 3, 'max' => 300 ),
					'tel'     => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-test-drive-booking' ), 'column' => true ),
					'post'    => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-test-drive-booking' ), 'help' => __( 'Gets an e-mail for each confirmed test drive here. Leave empty for none.', 'wbw-test-drive-booking' ) ),
					'off'     => array( 'label' => __( 'Closed on', 'wbw-test-drive-booking' ) ) + $off,
				),
			),
			self::STAFF       => array(
				'one'    => __( 'Staff member', 'wbw-test-drive-booking' ),
				'many'   => __( 'Staff', 'wbw-test-drive-booking' ),
				'title'  => array( 'person' ),
				'intro'  => __( 'Optional. Each person takes one test drive at a time. Visitors do not see the names.', 'wbw-test-drive-booking' ),
				'fields' => array(
					'person' => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-test-drive-booking' ), 'required' => true, 'max' => 100 ),
					'post'   => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-test-drive-booking' ), 'column' => true, 'help' => __( 'Gets an e-mail for each confirmed test drive. Leave empty for none.', 'wbw-test-drive-booking' ) ),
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
				'label'  => __( 'Form', 'wbw-test-drive-booking' ),
				'fields' => array(
					'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-test-drive-booking' ), 'default' => __( 'Book a test drive', 'wbw-test-drive-booking' ), 'help' => __( 'Leave empty to hide it.', 'wbw-test-drive-booking' ) ),
					'intro'   => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-test-drive-booking' ), 'default' => '' ),
					'license' => array( 'type' => 'text', 'label' => __( 'Text for the driving license', 'wbw-test-drive-booking' ), 'default' => __( 'I have a valid driving license and will bring it with me.', 'wbw-test-drive-booking' ), 'max' => 300, 'help' => __( 'Customers must tick it. The plugin does not ask for a license number.', 'wbw-test-drive-booking' ) ),
					'show'    => array( 'type' => 'check', 'label' => __( 'Vehicle', 'wbw-test-drive-booking' ), 'text' => __( 'Show picture and description of the chosen vehicle', 'wbw-test-drive-booking' ), 'default' => 1 ),
				),
			),
			'hours'   => array(
				'label'  => __( 'Dates and times', 'wbw-test-drive-booking' ),
				'intro'  => __( 'Times are in the time zone of your website (Settings → General).', 'wbw-test-drive-booking' ),
				'fields' => array(
					'minutes' => array( 'type' => 'whole', 'label' => __( 'Duration of a test drive', 'wbw-test-drive-booking' ), 'unit' => __( 'minutes', 'wbw-test-drive-booking' ), 'default' => 30, 'min' => 5, 'max' => 1440 ),
					'gap'     => array( 'type' => 'whole', 'label' => __( 'Break between two test drives', 'wbw-test-drive-booking' ), 'unit' => __( 'minutes', 'wbw-test-drive-booking' ), 'default' => 15, 'min' => 0, 'max' => 600, 'help' => __( 'For the same vehicle or the same person, for example to clean the vehicle.', 'wbw-test-drive-booking' ) ),
				) + WBWTD_Slots::hour_fields( '10:00-18:00' ),
			),
			'rules'   => array(
				'label'  => __( 'Approval and changes', 'wbw-test-drive-booking' ),
				'fields' => WBWTD_Slots::rule_fields(),
			),
			'inquiry' => array(
				'label'  => __( 'E-mail and privacy', 'wbw-test-drive-booking' ),
				'fields' => WBWTD_Kit::mail_fields( __( 'Thank you for your booking. We sent the details to your e-mail address.', 'wbw-test-drive-booking' ) ),
			),
		);
	}

	public static function check_settings( $out ) {
		return WBWTD_Slots::check_settings( $out );
	}

	/* ------------------------------------------------------------ who and where */

	public static function place_keys() {
		return array( 'date', 'time', 'minutes', 'vehicle', 'location', 'staff' );
	}

	/** Locations where something is: ids, all of them when nothing is ticked. */
	private static function places( $id ) {
		$all  = array_keys( WBWTD_Kit::posts( self::LOCATION ) );
		$only = array_filter( array_map( 'intval', (array) WBWTD_Records::get( $id, 'places' ) ) );
		return $only ? array_values( array_intersect( $all, $only ) ) : $all;
	}

	/** The chosen vehicle and location. */
	public static function what( $raw ) {
		$id  = isset( $raw['vehicle'] ) && is_scalar( $raw['vehicle'] ) ? absint( $raw['vehicle'] ) : 0;
		$at  = isset( $raw['location'] ) && is_scalar( $raw['location'] ) ? absint( $raw['location'] ) : 0;
		$bad = static function ( $text, $key ) {
			return new WP_Error( 'wbwtd', $text, array( $key => $text ) );
		};
		if ( ! $id || self::VEHICLE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return $bad( __( 'Choose a vehicle first.', 'wbw-test-drive-booking' ), 'vehicle' );
		}
		$can = self::places( $id );
		if ( ! $at && count( $can ) > 1 ) {
			return $bad( __( 'Choose a location.', 'wbw-test-drive-booking' ), 'location' );
		}
		if ( $at && ! in_array( $at, $can, true ) ) {
			$names = array_map( array( 'WBWTD_Kit', 'name' ), $can );
			/* translators: %s: list of locations */
			return $bad( $names ? sprintf( __( 'This vehicle is at: %s.', 'wbw-test-drive-booking' ), implode( ', ', $names ) ) : __( 'This vehicle is not available at the moment.', 'wbw-test-drive-booking' ), 'location' );
		}
		return array( 'vehicle' => $id, 'location' => $at ? $at : ( $can ? $can[0] : 0 ) );
	}

	/** The same choice of a booking that exists. */
	public static function what_of( $v ) {
		return array( 'vehicle' => (int) $v['vehicle'], 'location' => (int) $v['location'], 'minutes' => (int) $v['minutes'] );
	}

	public static function length( $what ) {
		$m = empty( $what['minutes'] ) ? (int) WBWTD_Records::get( $what['vehicle'], 'minutes' ) : $what['minutes'];
		return $m > 0 ? $m : max( 5, (int) WBWTD_Kit::opt( 'minutes' ) );
	}

	/** Vehicle and location can have their own dates off. */
	public static function open_on( $what, $date ) {
		return ! WBWTD_Slots::is_closed( $date, WBWTD_Records::get( $what['vehicle'], 'off' ) ) && ! ( $what['location'] && WBWTD_Slots::is_closed( $date, WBWTD_Records::get( $what['location'], 'off' ) ) );
	}

	/** Staff for a location on a date, or null when the dealership has no staff list. */
	private static function team( $location, $date ) {
		static $all = null;
		if ( null === $all ) {
			$all = array();
			foreach ( array_keys( WBWTD_Kit::posts( self::STAFF ) ) as $id ) {
				$all[ $id ] = array( array_filter( array_map( 'intval', (array) WBWTD_Records::get( $id, 'places' ) ) ), WBWTD_Records::get( $id, 'off' ) );
			}
		}
		if ( ! $all ) {
			return null;
		}
		$out = array();
		foreach ( $all as $id => $p ) {
			if ( ( ! $p[0] || ! $location || in_array( $location, $p[0], true ) ) && ! WBWTD_Slots::is_closed( $date, $p[1] ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	public static function fits( $what, $date, $from, $to, $busy ) {
		$gap     = (int) WBWTD_Kit::opt( 'gap' );
		$at_once = WBWTD_Slots::meet( $busy, $date, $from - $gap, $to + $gap );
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
		$from    = WBWTD_Slots::minutes( $v['time'] );
		$at_once = WBWTD_Slots::meet( WBWTD_Slots::busy( $v['date'], $v['date'], $id ), $v['date'], $from, $from + max( 1, (int) $v['minutes'] ) );
		foreach ( array( 'vehicle' => __( 'This vehicle already has a test drive at this time.', 'wbw-test-drive-booking' ), 'staff' => __( 'This staff member already has a test drive at this time.', 'wbw-test-drive-booking' ) ) as $key => $text ) {
			if ( $v[ $key ] && in_array( (string) $v[ $key ], array_map( 'strval', wp_list_pluck( $at_once, $key ) ), true ) ) {
				return $text;
			}
		}
		return '';
	}

	/** Staff and location get the confirmed test drives. */
	public static function staff_mail( $v ) {
		return array_values( array_unique( array_filter( array( $v['staff'] ? (string) WBWTD_Records::get( (int) $v['staff'], 'post' ) : '', $v['location'] ? (string) WBWTD_Records::get( (int) $v['location'], 'post' ) : '' ) ) ) );
	}

	/** What customers and the e-mails say about a booking. */
	public static function facts_of( $id ) {
		$v  = WBWTD_Records::all( $id );
		$at = (int) $v['location'];
		return array_filter(
			array(
				__( 'Vehicle', 'wbw-test-drive-booking' )  => WBWTD_Records::show( $id, 'vehicle' ),
				__( 'Date', 'wbw-test-drive-booking' )     => WBWTD_Kit::day( $v['date'], 'l, ' . get_option( 'date_format' ) ),
				__( 'Time', 'wbw-test-drive-booking' )     => WBWTD_Kit::hour( $v['time'] ),
				__( 'Duration', 'wbw-test-drive-booking' ) => sprintf( /* translators: %s: for example 1 h 30 min */ __( 'about %s', 'wbw-test-drive-booking' ), WBWTD_Slots::span( $v['minutes'] ) ),
				__( 'Location', 'wbw-test-drive-booking' ) => $at && get_post( $at ) ? implode( ', ', array_filter( array( WBWTD_Kit::name( $at ), str_replace( "\n", ', ', (string) WBWTD_Records::get( $at, 'address' ) ), (string) WBWTD_Records::get( $at, 'tel' ) ) ) ) : '',
			),
			'strlen'
		) + WBWTD_Records::rows( $id, array( 'name', 'email', 'phone', 'message' ) ) + ( $v['license'] ? array( __( 'Driving license', 'wbw-test-drive-booking' ) => __( 'Confirmed. Please bring it with you.', 'wbw-test-drive-booking' ) ) : array() );
	}

	/** One line in the calendar of the dashboard. */
	public static function short( $v ) {
		return WBWTD_Kit::hour( $v['time'] ) . ' ' . WBWTD_Kit::name( (int) $v['vehicle'] ) . ' · ' . $v['name'] . ( $v['staff'] && get_post( (int) $v['staff'] ) ? ' · ' . WBWTD_Kit::name( (int) $v['staff'] ) : '' );
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_test_drive_booking' => array(
				'title'    => __( 'WBW Test Drive Booking', 'wbw-test-drive-booking' ),
				'about'    => __( 'Visitors choose a vehicle and a free time for a test drive.', 'wbw-test-drive-booking' ),
				'icon'     => 'car',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_test_drive_booking vehicle="2027 Sample Comet GT"]', '[wbw_test_drive_booking title="none"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-test-drive-booking' ), __( 'Type none to hide it.', 'wbw-test-drive-booking' ) ),
					'vehicle' => array( __( 'Only this vehicle', 'wbw-test-drive-booking' ), __( 'Its name or its number, for a page about one vehicle.', 'wbw-test-drive-booking' ) ),
				),
			),
		);
	}

	public static function forms() {
		return array(
			'book' => array(
				'button' => __( 'Request test drive', 'wbw-test-drive-booking' ),
				'fields' => self::person() + array(
					'license' => array( 'type' => 'check', 'label' => __( 'Driving license', 'wbw-test-drive-booking' ), 'text' => WBWTD_Kit::opt( 'license' ), 'required' => true, 'wide' => true ),
				),
				'check'  => array( __CLASS__, 'check' ),
				'call'   => array( __CLASS__, 'book' ),
			),
		) + WBWTD_Slots::own_forms();
	}

	private static function person() {
		$out                    = WBWTD_Forms::person( true );
		$out['name']['heading'] = __( 'Your details', 'wbw-test-drive-booking' );
		return $out + array( 'message' => array( 'type' => 'area', 'label' => __( 'Message', 'wbw-test-drive-booking' ), 'max' => 2000, 'rows' => 3 ) );
	}

	public static function check( $v, $raw ) {
		$what                = self::what( $raw );
		$wrong               = is_wp_error( $what ) ? (array) $what->get_error_data() : array();
		list( $date, $time ) = WBWTD_Slots::chosen( $raw );
		if ( ! $date || ! $time ) {
			$wrong['when'] = __( 'Choose a day and a time.', 'wbw-test-drive-booking' );
		}
		return $wrong;
	}

	public static function book( $v, $raw ) {
		$what                = self::what( $raw );
		list( $date, $time ) = WBWTD_Slots::chosen( $raw );
		$id                  = WBWTD_Slots::book(
			$v + array( 'vehicle' => (string) $what['vehicle'] ),
			static function () use ( $what, $date, $time ) {
				return WBWTD_Slots::take( $what, $date, $time );
			}
		);
		return is_wp_error( $id ) ? $id : WBWTD_Slots::thanks( $id );
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'vehicle' => '' );
		$own  = is_admin() ? '' : WBWTD_Slots::own_page();
		if ( $own ) {
			return WBWTD_Kit::open() . $own . WBWTD_Kit::close();
		}
		$list = WBWTD_Kit::posts( self::VEHICLE );
		$only = trim( $atts['vehicle'] );
		if ( '' !== $only ) {
			$hit = isset( $list[ $only ] ) ? (int) $only : 0;
			foreach ( $list as $id => $name ) {
				$hit = 0 === strcasecmp( $name, $only ) ? $id : $hit;
			}
			$list = $hit ? array( $hit => $list[ $hit ] ) : array();
		}
		if ( ! $list ) {
			return WBWTD_Kit::hint( '' !== $only ? __( 'The vehicle in this block or shortcode does not exist. Check its name under Test Drives → Vehicles.', 'wbw-test-drive-booking' ) : __( 'The test drive form appears here when you have added vehicles under Test Drives → Vehicles.', 'wbw-test-drive-booking' ) );
		}
		$back   = WBWTD_Forms::back( 'book' );
		$values = $back ? $back['values'] : array();
		$wrong  = $back ? $back['wrong'] : array();
		$first  = 1 === count( $list ) ? (string) key( $list ) : ( isset( $values['vehicle'] ) ? $values['vehicle'] : WBWTD_Kit::get( 'wbwtd_vehicle' ) );
		$places = WBWTD_Kit::posts( self::LOCATION );
		$before = '<div class="wbwtd-grid">' . WBWTD_Kit::field( 'vehicle', array( 'type' => 'choice', 'label' => __( 'Vehicle', 'wbw-test-drive-booking' ), 'options' => $list, 'required' => true, 'wide' => count( $places ) < 2, 'data' => 'vehicle', 'empty' => 1 === count( $list ) ? false : __( 'Choose a vehicle…', 'wbw-test-drive-booking' ) ), $first, 'wbwtd', isset( $wrong['vehicle'] ) ? $wrong['vehicle'] : '' );
		if ( count( $places ) > 1 ) {
			$before .= WBWTD_Kit::field( 'location', array( 'type' => 'choice', 'label' => __( 'Location', 'wbw-test-drive-booking' ), 'options' => $places, 'data' => 'location', 'empty' => __( 'Choose a location…', 'wbw-test-drive-booking' ) ), isset( $values['location'] ) ? $values['location'] : '', 'wbwtd', isset( $wrong['location'] ) ? $wrong['location'] : '' );
		}
		$before .= '</div>' . ( WBWTD_Kit::opt( 'show' ) ? self::cars( array_keys( $list ) ) : '' )
			. '<h3 class="wbwtd-part">' . esc_html__( 'Date and time', 'wbw-test-drive-booking' ) . '</h3>' . WBWTD_Slots::picker( $values, isset( $wrong['when'] ) ? $wrong['when'] : '' );
		$intro   = (string) WBWTD_Kit::opt( 'intro' );
		return WBWTD_Kit::open() . WBWTD_Kit::title( $atts['title'], WBWTD_Kit::opt( 'title' ) ) . ( '' === $intro ? '' : '<p>' . nl2br( esc_html( $intro ) ) . '</p>' )
			. WBWTD_Forms::render( 'book', array(), array(), array( 'before' => $before, 'more' => WBWTD_Kit::whatsapp( __( 'Hello, I would like to book a test drive.', 'wbw-test-drive-booking' ) ) ) ) . WBWTD_Kit::close();
	}

	/** Pictures and descriptions. The script shows only the chosen vehicle. */
	private static function cars( $ids ) {
		$out = '';
		foreach ( $ids as $id ) {
			$pic   = get_the_post_thumbnail( $id, 'medium_large', array( 'alt' => '', 'loading' => 'lazy' ) );
			$text  = (string) WBWTD_Records::get( $id, 'about' );
			$out  .= $pic || '' !== $text ? '<li data-for="' . (int) $id . '">' . $pic . '<div><strong>' . esc_html( WBWTD_Kit::name( $id ) ) . '</strong>' . ( '' === $text ? '' : '<p>' . nl2br( esc_html( $text ) ) . '</p>' ) . '</div></li>' : '';
		}
		return $out ? '<ul class="wbwtd-chosen" role="list">' . $out . '</ul>' : '';
	}

	/* ------------------------------------------------------------ dashboard */

	public static function saved( $id, $type, $v, $old ) {
		if ( WBWTD_Slots::TYPE !== $type ) {
			$bad = isset( $v['off'] ) ? WBWTD_Slots::bad_lines( $v['off'] ) : array();
			/* translators: %s: lines of text */
			return $bad ? sprintf( __( 'These dates cannot be read and are not used: %s', 'wbw-test-drive-booking' ), implode( '; ', $bad ) ) : '';
		}
		if ( '' === $v['minutes'] && $v['vehicle'] ) {
			$v['minutes'] = (string) self::length( array( 'vehicle' => (int) $v['vehicle'] ) );
			WBWTD_Records::set( $id, 'minutes', $v['minutes'] );
		}
		return WBWTD_Slots::saved( $id, $v, $old );
	}

	public static function row_actions( $actions, $post ) {
		return WBWTD_Slots::row_actions( $actions, $post );
	}

	public static function preview() {
		$out = self::show( array() );
		return $out ? $out : WBWTD_Kit::hint( __( 'Add a vehicle first.', 'wbw-test-drive-booking' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set dates and times', 'wbw-test-drive-booking' ), __( 'On the Dates and times tab: hours for each weekday, duration, the break between two test drives, and closed dates.', 'wbw-test-drive-booking' ) ),
			array( __( 'Add your vehicles', 'wbw-test-drive-booking' ), __( 'Test Drives → Vehicles, with a picture. Or fill in the CSV template under Import / Export.', 'wbw-test-drive-booking' ) ),
			array( __( 'Add locations and staff (optional)', 'wbw-test-drive-booking' ), __( 'With staff, a time is free only when somebody is free. The plugin gives each test drive to the person with the fewest that day.', 'wbw-test-drive-booking' ) ),
			array( __( 'Add the form to a page', 'wbw-test-drive-booking' ), __( 'Add the “WBW Test Drive Booking” block or the shortcode. For a page about one vehicle, enter its name in the block.', 'wbw-test-drive-booking' ) ),
			array( __( 'Answer bookings', 'wbw-test-drive-booking' ), __( 'Approve or reject with one click. To move a test drive, open it and change date or time. The customer gets an e-mail.', 'wbw-test-drive-booking' ) ),
			array( __( 'See your month', 'wbw-test-drive-booking' ), __( 'Test Drives → Calendar shows all appointments.', 'wbw-test-drive-booking' ) ),
		);
	}
}
