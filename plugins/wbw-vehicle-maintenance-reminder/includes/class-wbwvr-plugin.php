<?php
/**
 * Maintenance reminders of members.
 *
 * @package WBWVR
 */

defined( 'ABSPATH' ) || exit;

class WBWVR_Plugin {

	const CAR      = 'wbwvr_vehicle';
	const REMINDER = 'wbwvr_reminder';

	public static function menu() {
		return __( 'Vehicle Reminders', 'wbw-vehicle-maintenance-reminder' );
	}

	public static function icon() {
		return 'dashicons-bell';
	}

	public static function about() {
		return __( 'Members keep their vehicles and get reminders by date, mileage or both.', 'wbw-vehicle-maintenance-reminder' );
	}

	public static function colours() {
		return array( '#0e7490', __( 'Road Blue', 'wbw-vehicle-maintenance-reminder' ) );
	}

	/** Task => array( name, months, distance ). The intervals are only starting values for the settings. */
	private static function tasks() {
		return array(
			'oil'          => array( __( 'Engine oil', 'wbw-vehicle-maintenance-reminder' ), 12, 10000 ),
			'oil_filter'   => array( __( 'Oil filter', 'wbw-vehicle-maintenance-reminder' ), 12, 10000 ),
			'rotation'     => array( __( 'Tire rotation', 'wbw-vehicle-maintenance-reminder' ), 12, 10000 ),
			'brakes'       => array( __( 'Brake inspection', 'wbw-vehicle-maintenance-reminder' ), 12, 20000 ),
			'battery'      => array( __( 'Battery replacement', 'wbw-vehicle-maintenance-reminder' ), 48, '' ),
			'air_filter'   => array( __( 'Air filter', 'wbw-vehicle-maintenance-reminder' ), 24, 30000 ),
			'coolant'      => array( __( 'Coolant', 'wbw-vehicle-maintenance-reminder' ), 60, 100000 ),
			'insurance'    => array( __( 'Insurance renewal', 'wbw-vehicle-maintenance-reminder' ), 12, '' ),
			'registration' => array( __( 'Registration renewal', 'wbw-vehicle-maintenance-reminder' ), 12, '' ),
			'custom'       => array( __( 'Something else', 'wbw-vehicle-maintenance-reminder' ), '', '' ),
		);
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$unit  = WBWVR_Kit::opt( 'distance' );
		$car   = WBWVR_Portal::car_type( array( 'monthly' => WBWVR_Portal::monthly_field() ) );
		$types = array(
			self::REMINDER => array(
				'one'    => __( 'Reminder', 'wbw-vehicle-maintenance-reminder' ),
				'many'   => __( 'Reminders', 'wbw-vehicle-maintenance-reminder' ),
				'title'  => array( 'task', 'what' ),
				'glue'   => ': ',
				'owned'  => true,
				'csv'    => 'export',
				'fields' => array(
					'vehicle' => WBWVR_Portal::car_field(),
					'task'    => array( 'type' => 'choice', 'label' => __( 'What', 'wbw-vehicle-maintenance-reminder' ), 'options' => wp_list_pluck( self::tasks(), 0 ), 'required' => true, 'filter' => true, 'data' => 'task' ),
					'what'    => array( 'type' => 'text', 'label' => __( 'Your own name for it', 'wbw-vehicle-maintenance-reminder' ), 'max' => 100, 'help' => __( 'Needed for “Something else”.', 'wbw-vehicle-maintenance-reminder' ) ),
					'date'    => array( 'type' => 'date', 'label' => __( 'Due on', 'wbw-vehicle-maintenance-reminder' ), 'column' => true ),
					'km'      => array( 'type' => 'whole', 'label' => __( 'Due at a mileage of', 'wbw-vehicle-maintenance-reminder' ), 'unit' => $unit, 'max' => 9999999, 'column' => true ),
					'every_m' => array( 'type' => 'whole', 'label' => __( 'Repeat every (months)', 'wbw-vehicle-maintenance-reminder' ), 'max' => 240, 'data' => 'm' ),
					'every_k' => array( 'type' => 'whole', 'label' => __( 'Repeat after a distance of', 'wbw-vehicle-maintenance-reminder' ), 'unit' => $unit, 'max' => 500000, 'data' => 'k' ),
					'notes'   => array( 'type' => 'area', 'label' => __( 'Notes', 'wbw-vehicle-maintenance-reminder' ), 'max' => 1000, 'rows' => 3 ),
					'status'  => array( 'type' => 'choice', 'label' => __( 'Status', 'wbw-vehicle-maintenance-reminder' ), 'options' => array( 'open' => __( 'Open', 'wbw-vehicle-maintenance-reminder' ), 'done' => __( 'Done', 'wbw-vehicle-maintenance-reminder' ) ), 'default' => 'open', 'empty' => false, 'column' => true, 'filter' => true, 'staff' => true ),
					'done'    => array( 'type' => 'date', 'label' => __( 'Done on', 'wbw-vehicle-maintenance-reminder' ), 'staff' => true ),
					'done_km' => array( 'type' => 'whole', 'label' => __( 'Done at', 'wbw-vehicle-maintenance-reminder' ), 'unit' => $unit, 'max' => 9999999, 'staff' => true ),
				),
			),
			self::CAR      => $car,
		);
		return $types;
	}

	public static function settings() {
		$unit = array();
		foreach ( self::tasks() as $key => $t ) {
			if ( 'custom' !== $key ) {
				/* translators: %s: task, for example Engine oil */
				$unit[ 'm_' . $key ] = array( 'type' => 'whole', 'label' => sprintf( __( '%s: months', 'wbw-vehicle-maintenance-reminder' ), $t[0] ), 'default' => $t[1], 'max' => 240 );
				/* translators: %s: task, for example Engine oil */
				$unit[ 'k_' . $key ] = array( 'type' => 'whole', 'label' => sprintf( __( '%s: distance', 'wbw-vehicle-maintenance-reminder' ), $t[0] ), 'default' => $t[2], 'max' => 500000 );
			}
		}
		return array(
			'general'   => array(
				'label'  => __( 'Dashboard', 'wbw-vehicle-maintenance-reminder' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-vehicle-maintenance-reminder' ), 'default' => __( 'My vehicle reminders', 'wbw-vehicle-maintenance-reminder' ), 'help' => __( 'Leave empty to hide it.', 'wbw-vehicle-maintenance-reminder' ) ),
				) + WBWVR_Portal::setting_fields(),
			),
			'intervals' => array(
				'label'  => __( 'Intervals', 'wbw-vehicle-maintenance-reminder' ),
				'intro'  => __( 'Suggested when a member adds a reminder. They can change them. The numbers are only examples: the manual of the vehicle counts. An empty box means no interval.', 'wbw-vehicle-maintenance-reminder' ),
				'fields' => $unit,
			),
			'mail'      => array(
				'label'  => __( 'E-mails', 'wbw-vehicle-maintenance-reminder' ),
				'fields' => WBWVR_Portal::mail_settings(),
			),
		);
	}

	/* ------------------------------------------------------------ the dashboard of the member */

	public static function shortcodes() {
		return array(
			'wbw_vehicle_reminders' => array(
				'title'    => __( 'WBW Vehicle Reminders', 'wbw-vehicle-maintenance-reminder' ),
				'about'    => __( 'The private dashboard with vehicles and reminders.', 'wbw-vehicle-maintenance-reminder' ),
				'icon'     => 'bell',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_reminders title="My car"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-vehicle-maintenance-reminder' ), __( 'Type none to hide it.', 'wbw-vehicle-maintenance-reminder' ) ),
				),
			),
		);
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '' );
		return WBWVR_Portal::show( $atts['title'] );
	}

	public static function portal() {
		return array( 'parts' => array( self::REMINDER => array( 'add' => __( 'Add a reminder', 'wbw-vehicle-maintenance-reminder' ), 'title' => __( 'Reminder', 'wbw-vehicle-maintenance-reminder' ) ) ) );
	}

	public static function forms() {
		$unit = WBWVR_Kit::opt( 'distance' );
		return WBWVR_Portal::forms() + array(
			'finish' => array(
				'login'  => true,
				'button' => __( 'Mark as done', 'wbw-vehicle-maintenance-reminder' ),
				'fields' => array(
					'done'    => array( 'type' => 'date', 'label' => __( 'Done on', 'wbw-vehicle-maintenance-reminder' ), 'required' => true, 'max' => WBWVR_Kit::today() ),
					'done_km' => array( 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-vehicle-maintenance-reminder' ), 'unit' => $unit, 'max' => 9999999 ),
				),
				'call'   => array( __CLASS__, 'finish' ),
			),
			'later'  => array(
				'login'  => true,
				'button' => __( 'Move', 'wbw-vehicle-maintenance-reminder' ),
				'fields' => array(
					'date' => array( 'type' => 'date', 'label' => __( 'New date', 'wbw-vehicle-maintenance-reminder' ) ),
					'km'   => array( 'type' => 'whole', 'label' => __( 'New mileage', 'wbw-vehicle-maintenance-reminder' ), 'unit' => $unit, 'max' => 9999999 ),
				),
				'call'   => array( __CLASS__, 'later' ),
			),
		);
	}

	public static function js_text() {
		$out = array();
		foreach ( array_keys( self::tasks() ) as $key ) {
			$out[ $key ] = 'custom' === $key ? array( '', '' ) : array( (string) WBWVR_Kit::opt( 'm_' . $key ), (string) WBWVR_Kit::opt( 'k_' . $key ) );
		}
		return array( 'every' => $out );
	}

	public static function says() {
		return array(
			'done'  => __( 'Well done. It is marked as done.', 'wbw-vehicle-maintenance-reminder' ),
			'again' => __( 'Marked as done. The next reminder is planned.', 'wbw-vehicle-maintenance-reminder' ),
			'moved' => __( 'The reminder was moved.', 'wbw-vehicle-maintenance-reminder' ),
		);
	}

	/** Works out the due date and mileage when only an interval is given. */
	public static function before_save( $type, $v, $id, $car ) {
		if ( self::REMINDER !== $type ) {
			return $v;
		}
		if ( 'custom' === $v['task'] && '' === $v['what'] ) {
			return new WP_Error( 'wbwvr', __( 'Some details need your attention.', 'wbw-vehicle-maintenance-reminder' ), array( 'what' => __( 'Please fill this in.', 'wbw-vehicle-maintenance-reminder' ) ) );
		}
		if ( '' === $v['date'] && '' === $v['km'] ) {
			if ( ! (int) $v['every_m'] && ! (int) $v['every_k'] && 'custom' !== $v['task'] ) {
				$v['every_m'] = (string) WBWVR_Kit::opt( 'm_' . $v['task'] );
				$v['every_k'] = (string) WBWVR_Kit::opt( 'k_' . $v['task'] );
			}
			$v   = self::ahead( $v, WBWVR_Kit::today(), WBWVR_Portal::km_now( $car ) );
			$bad = __( 'Enter a date, a mileage or an interval.', 'wbw-vehicle-maintenance-reminder' );
			if ( '' === $v['date'] && '' === $v['km'] ) {
				return new WP_Error( 'wbwvr', $bad, array( 'date' => $bad ) );
			}
		}
		return $v;
	}

	/** Date and mileage one interval later. */
	private static function ahead( $v, $day, $km ) {
		$v['date'] = (int) $v['every_m'] ? WBWVR_Kit::add_months( $day, (int) $v['every_m'] ) : '';
		$v['km']   = (int) $v['every_k'] && null !== $km && '' !== $km ? (string) ( (int) $km + (int) $v['every_k'] ) : '';
		return $v;
	}

	private static function open_one( $raw ) {
		$id = isset( $raw['id'] ) && is_scalar( $raw['id'] ) ? absint( $raw['id'] ) : 0;
		return WBWVR_Portal::may_use() && self::REMINDER === get_post_type( $id ) && WBWVR_Portal::can( $id, true ) && 'open' === WBWVR_Records::get( $id, 'status' ) ? $id : 0;
	}

	private static function gone() {
		return new WP_Error( 'wbwvr', __( 'This reminder is not open any more. Reload the page.', 'wbw-vehicle-maintenance-reminder' ) );
	}

	/** Done. With an interval, the next reminder follows by itself. */
	public static function finish( $v, $raw ) {
		$id = self::open_one( $raw );
		if ( ! $id ) {
			return self::gone();
		}
		if ( $v['done'] > WBWVR_Kit::today() ) {
			return new WP_Error( 'wbwvr', __( 'Some details need your attention.', 'wbw-vehicle-maintenance-reminder' ), array( 'done' => __( 'This day is in the future.', 'wbw-vehicle-maintenance-reminder' ) ) );
		}
		$car  = WBWVR_Portal::car_of( $id );
		$r    = WBWVR_Records::all( $id );
		$next = self::ahead( $r, $v['done'], '' !== $v['done_km'] ? $v['done_km'] : WBWVR_Portal::km_now( $car ) );
		WBWVR_Records::change( $id, array( 'status' => 'done', 'done' => $v['done'], 'done_km' => $v['done_km'] ) );
		WBWVR_Portal::seen( $car, $v['done_km'] );
		if ( '' === $next['date'] && '' === $next['km'] ) {
			return WBWVR_Portal::done( 'done', $car );
		}
		$next['status'] = 'open';
		WBWVR_Records::add( self::REMINDER, $next, array( 'post_author' => (int) get_post_field( 'post_author', $car ) ) );
		return WBWVR_Portal::done( 'again', $car );
	}

	public static function later( $v, $raw ) {
		$id = self::open_one( $raw );
		if ( ! $id ) {
			return self::gone();
		}
		if ( '' === $v['date'] && '' === $v['km'] ) {
			$bad = __( 'Enter a date or a mileage.', 'wbw-vehicle-maintenance-reminder' );
			return new WP_Error( 'wbwvr', $bad, array( 'date' => $bad ) );
		}
		WBWVR_Records::change( $id, $v );
		return WBWVR_Portal::done( 'moved', WBWVR_Portal::car_of( $id ) );
	}

	/** Open reminders for the e-mails and the badges. */
	public static function due( $id ) {
		$r = WBWVR_Records::all( $id );
		return 'open' === $r['status'] ? array( array( self::label( $id ), $r['date'], $r['km'] ) ) : array();
	}

	private static function label( $id ) {
		$what = WBWVR_Records::get( $id, 'what' );
		return 'custom' === WBWVR_Records::get( $id, 'task' ) && '' !== $what ? $what : WBWVR_Kit::name( $id );
	}

	public static function card( $car ) {
		$d = WBWVR_Portal::dues( $car );
		return $d ? array( __( 'Next', 'wbw-vehicle-maintenance-reminder' ) => $d[0]['title'] ) : array();
	}

	public static function section( $car ) {
		$out = array();
		foreach ( array_slice( WBWVR_Portal::dues( $car ), 0, 5 ) as $d ) {
			$out[ $d['title'] ] = $d['text'] ? $d['text'] : WBWVR_Portal::when( $d['date'], $d['km'] );
		}
		return $out;
	}

	public static function car_page( $car, $edit ) {
		$out = WBWVR_Portal::head( __( 'Open reminders', 'wbw-vehicle-maintenance-reminder' ), self::REMINDER, $car, $edit ) . '<div class="wbwvr-items">';
		$all = WBWVR_Portal::dues( $car );
		$now = WBWVR_Portal::km_now( $car );
		foreach ( $all as $d ) {
			$r     = WBWVR_Records::all( $d['id'] );
			$every = implode( ' / ', array_filter( array(
				/* translators: %s: number of months */
				(int) $r['every_m'] ? sprintf( _n( '%s month', '%s months', (int) $r['every_m'], 'wbw-vehicle-maintenance-reminder' ), number_format_i18n( (int) $r['every_m'] ) ) : '',
				(int) $r['every_k'] ? number_format_i18n( (int) $r['every_k'] ) . ' ' . WBWVR_Kit::opt( 'distance' ) : '',
			) ) );
			$out .= '<article class="wbwvr-item is-' . esc_attr( $d['tone'] ) . '"><h4><span>' . esc_html( $d['title'] ) . '</span>' . ( $d['text'] ? WBWVR_Kit::badge( $d['text'], $d['tone'] ) : '' ) . '</h4><p>' . esc_html( WBWVR_Portal::when( $d['date'], $d['km'] ) . ( $every ? ' · ' . __( 'repeats every', 'wbw-vehicle-maintenance-reminder' ) . ' ' . $every : '' ) ) . '</p>';
			$out .= $r['notes'] ? '<p>' . nl2br( esc_html( $r['notes'] ) ) . '</p>' : '';
			if ( $edit ) {
				$out .= '<details class="wbwvr-noprint"><summary>' . esc_html__( 'Done', 'wbw-vehicle-maintenance-reminder' ) . '</summary>' . WBWVR_Forms::render( 'finish', array( 'done' => WBWVR_Kit::today(), 'done_km' => null === $now ? '' : (string) $now ), array( 'id' => $d['id'] ) ) . '</details>';
				$out .= '<details class="wbwvr-noprint"><summary>' . esc_html__( 'Move to another day or mileage', 'wbw-vehicle-maintenance-reminder' ) . '</summary>' . WBWVR_Forms::render( 'later', array( 'date' => $r['date'], 'km' => $r['km'] ), array( 'id' => $d['id'] ) ) . '</details>' . WBWVR_Portal::tools( $d['id'] );
			}
			$out .= '</article>';
		}
		$out .= ( $all ? '' : '<p class="wbwvr-none">' . esc_html__( 'No open reminders.', 'wbw-vehicle-maintenance-reminder' ) . '</p>' ) . '</div>';
		$rows = array();
		foreach ( WBWVR_Portal::parts( $car, self::REMINDER ) as $id ) {
			$r = WBWVR_Records::all( $id );
			if ( 'done' === $r['status'] ) {
				$rows[ $r['done'] . sprintf( '%012d', $id ) ] = array( self::label( $id ), WBWVR_Kit::day( $r['done'] ), WBWVR_Records::show( $id, 'done_km' ), array( 'html' => $edit ? WBWVR_Portal::button( 'delete', $id, __( 'Delete', 'wbw-vehicle-maintenance-reminder' ), __( 'Delete this for good?', 'wbw-vehicle-maintenance-reminder' ) ) : '' ) );
			}
		}
		krsort( $rows );
		return $out . ( $rows ? '<h3>' . esc_html__( 'Done', 'wbw-vehicle-maintenance-reminder' ) . '</h3><div class="wbwvr-stack">' . WBWVR_Kit::table( array( __( 'What', 'wbw-vehicle-maintenance-reminder' ), __( 'Date', 'wbw-vehicle-maintenance-reminder' ), __( 'Mileage', 'wbw-vehicle-maintenance-reminder' ), '' ), $rows ) . '</div>' : '' );
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Add the dashboard to a page', 'wbw-vehicle-maintenance-reminder' ), __( 'Add the “WBW Vehicle Reminders” block or the shortcode. Members must be logged in.', 'wbw-vehicle-maintenance-reminder' ) ),
			array( __( 'Let people register', 'wbw-vehicle-maintenance-reminder' ), __( 'Settings → General → Membership, or your own membership plugin.', 'wbw-vehicle-maintenance-reminder' ) ),
			array( __( 'Check the intervals', 'wbw-vehicle-maintenance-reminder' ), __( 'On the Intervals tab. They are suggested when a member adds a reminder.', 'wbw-vehicle-maintenance-reminder' ) ),
			array( __( 'Check the e-mail', 'wbw-vehicle-maintenance-reminder' ), __( 'On the E-mails tab: how early to remind, how often to repeat, subject and text.', 'wbw-vehicle-maintenance-reminder' ) ),
			array( __( 'Look after the entries', 'wbw-vehicle-maintenance-reminder' ), __( 'Vehicle Reminders shows everything. In a vehicle you can change the owner and give other users access.', 'wbw-vehicle-maintenance-reminder' ) ),
		);
	}
}
