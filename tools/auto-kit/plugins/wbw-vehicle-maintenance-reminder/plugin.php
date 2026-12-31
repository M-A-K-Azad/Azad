<?php
/**
 * Maintenance reminders of members.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const CAR      = 'wbwqq_vehicle';
	const REMINDER = 'wbwqq_reminder';

	public static function menu() {
		return __( 'Vehicle Reminders', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-bell';
	}

	public static function about() {
		return __( 'Members keep their vehicles and get reminders by date, mileage or both.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#0e7490', __( 'Road Blue', 'wbw-qq-slug' ) );
	}

	/** Task => array( name, months, distance ). The intervals are only starting values for the settings. */
	private static function tasks() {
		return array(
			'oil'          => array( __( 'Engine oil', 'wbw-qq-slug' ), 12, 10000 ),
			'oil_filter'   => array( __( 'Oil filter', 'wbw-qq-slug' ), 12, 10000 ),
			'rotation'     => array( __( 'Tire rotation', 'wbw-qq-slug' ), 12, 10000 ),
			'brakes'       => array( __( 'Brake inspection', 'wbw-qq-slug' ), 12, 20000 ),
			'battery'      => array( __( 'Battery replacement', 'wbw-qq-slug' ), 48, '' ),
			'air_filter'   => array( __( 'Air filter', 'wbw-qq-slug' ), 24, 30000 ),
			'coolant'      => array( __( 'Coolant', 'wbw-qq-slug' ), 60, 100000 ),
			'insurance'    => array( __( 'Insurance renewal', 'wbw-qq-slug' ), 12, '' ),
			'registration' => array( __( 'Registration renewal', 'wbw-qq-slug' ), 12, '' ),
			'custom'       => array( __( 'Something else', 'wbw-qq-slug' ), '', '' ),
		);
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$unit  = WBWQQ_Kit::opt( 'distance' );
		$car   = WBWQQ_Portal::car_type( array( 'monthly' => WBWQQ_Portal::monthly_field() ) );
		$types = array(
			self::REMINDER => array(
				'one'    => __( 'Reminder', 'wbw-qq-slug' ),
				'many'   => __( 'Reminders', 'wbw-qq-slug' ),
				'title'  => array( 'task', 'what' ),
				'glue'   => ': ',
				'owned'  => true,
				'csv'    => 'export',
				'fields' => array(
					'vehicle' => WBWQQ_Portal::car_field(),
					'task'    => array( 'type' => 'choice', 'label' => __( 'What', 'wbw-qq-slug' ), 'options' => wp_list_pluck( self::tasks(), 0 ), 'required' => true, 'filter' => true, 'data' => 'task' ),
					'what'    => array( 'type' => 'text', 'label' => __( 'Your own name for it', 'wbw-qq-slug' ), 'max' => 100, 'help' => __( 'Needed for “Something else”.', 'wbw-qq-slug' ) ),
					'date'    => array( 'type' => 'date', 'label' => __( 'Due on', 'wbw-qq-slug' ), 'column' => true ),
					'km'      => array( 'type' => 'whole', 'label' => __( 'Due at a mileage of', 'wbw-qq-slug' ), 'unit' => $unit, 'max' => 9999999, 'column' => true ),
					'every_m' => array( 'type' => 'whole', 'label' => __( 'Repeat every (months)', 'wbw-qq-slug' ), 'max' => 240, 'data' => 'm' ),
					'every_k' => array( 'type' => 'whole', 'label' => __( 'Repeat after a distance of', 'wbw-qq-slug' ), 'unit' => $unit, 'max' => 500000, 'data' => 'k' ),
					'notes'   => array( 'type' => 'area', 'label' => __( 'Notes', 'wbw-qq-slug' ), 'max' => 1000, 'rows' => 3 ),
					'status'  => array( 'type' => 'choice', 'label' => __( 'Status', 'wbw-qq-slug' ), 'options' => array( 'open' => __( 'Open', 'wbw-qq-slug' ), 'done' => __( 'Done', 'wbw-qq-slug' ) ), 'default' => 'open', 'empty' => false, 'column' => true, 'filter' => true, 'staff' => true ),
					'done'    => array( 'type' => 'date', 'label' => __( 'Done on', 'wbw-qq-slug' ), 'staff' => true ),
					'done_km' => array( 'type' => 'whole', 'label' => __( 'Done at', 'wbw-qq-slug' ), 'unit' => $unit, 'max' => 9999999, 'staff' => true ),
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
				$unit[ 'm_' . $key ] = array( 'type' => 'whole', 'label' => sprintf( __( '%s: months', 'wbw-qq-slug' ), $t[0] ), 'default' => $t[1], 'max' => 240 );
				/* translators: %s: task, for example Engine oil */
				$unit[ 'k_' . $key ] = array( 'type' => 'whole', 'label' => sprintf( __( '%s: distance', 'wbw-qq-slug' ), $t[0] ), 'default' => $t[2], 'max' => 500000 );
			}
		}
		return array(
			'general'   => array(
				'label'  => __( 'Dashboard', 'wbw-qq-slug' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'My vehicle reminders', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Portal::setting_fields(),
			),
			'intervals' => array(
				'label'  => __( 'Intervals', 'wbw-qq-slug' ),
				'intro'  => __( 'Suggested when a member adds a reminder. They can change them. The numbers are only examples: the manual of the vehicle counts. An empty box means no interval.', 'wbw-qq-slug' ),
				'fields' => $unit,
			),
			'mail'      => array(
				'label'  => __( 'E-mails', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Portal::mail_settings(),
			),
		);
	}

	/* ------------------------------------------------------------ the dashboard of the member */

	public static function shortcodes() {
		return array(
			'wbw_vehicle_reminders' => array(
				'title'    => __( 'WBW Vehicle Reminders', 'wbw-qq-slug' ),
				'about'    => __( 'The private dashboard with vehicles and reminders.', 'wbw-qq-slug' ),
				'icon'     => 'bell',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_reminders title="My car"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '' );
		return WBWQQ_Portal::show( $atts['title'] );
	}

	public static function portal() {
		return array( 'parts' => array( self::REMINDER => array( 'add' => __( 'Add a reminder', 'wbw-qq-slug' ), 'title' => __( 'Reminder', 'wbw-qq-slug' ) ) ) );
	}

	public static function forms() {
		$unit = WBWQQ_Kit::opt( 'distance' );
		return WBWQQ_Portal::forms() + array(
			'finish' => array(
				'login'  => true,
				'button' => __( 'Mark as done', 'wbw-qq-slug' ),
				'fields' => array(
					'done'    => array( 'type' => 'date', 'label' => __( 'Done on', 'wbw-qq-slug' ), 'required' => true, 'max' => WBWQQ_Kit::today() ),
					'done_km' => array( 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-qq-slug' ), 'unit' => $unit, 'max' => 9999999 ),
				),
				'call'   => array( __CLASS__, 'finish' ),
			),
			'later'  => array(
				'login'  => true,
				'button' => __( 'Move', 'wbw-qq-slug' ),
				'fields' => array(
					'date' => array( 'type' => 'date', 'label' => __( 'New date', 'wbw-qq-slug' ) ),
					'km'   => array( 'type' => 'whole', 'label' => __( 'New mileage', 'wbw-qq-slug' ), 'unit' => $unit, 'max' => 9999999 ),
				),
				'call'   => array( __CLASS__, 'later' ),
			),
		);
	}

	public static function js_text() {
		$out = array();
		foreach ( array_keys( self::tasks() ) as $key ) {
			$out[ $key ] = 'custom' === $key ? array( '', '' ) : array( (string) WBWQQ_Kit::opt( 'm_' . $key ), (string) WBWQQ_Kit::opt( 'k_' . $key ) );
		}
		return array( 'every' => $out );
	}

	public static function says() {
		return array(
			'done'  => __( 'Well done. It is marked as done.', 'wbw-qq-slug' ),
			'again' => __( 'Marked as done. The next reminder is planned.', 'wbw-qq-slug' ),
			'moved' => __( 'The reminder was moved.', 'wbw-qq-slug' ),
		);
	}

	/** Works out the due date and mileage when only an interval is given. */
	public static function before_save( $type, $v, $id, $car ) {
		if ( self::REMINDER !== $type ) {
			return $v;
		}
		if ( 'custom' === $v['task'] && '' === $v['what'] ) {
			return new WP_Error( 'wbwqq', __( 'Some details need your attention.', 'wbw-qq-slug' ), array( 'what' => __( 'Please fill this in.', 'wbw-qq-slug' ) ) );
		}
		if ( '' === $v['date'] && '' === $v['km'] ) {
			if ( ! (int) $v['every_m'] && ! (int) $v['every_k'] && 'custom' !== $v['task'] ) {
				$v['every_m'] = (string) WBWQQ_Kit::opt( 'm_' . $v['task'] );
				$v['every_k'] = (string) WBWQQ_Kit::opt( 'k_' . $v['task'] );
			}
			$v   = self::ahead( $v, WBWQQ_Kit::today(), WBWQQ_Portal::km_now( $car ) );
			$bad = __( 'Enter a date, a mileage or an interval.', 'wbw-qq-slug' );
			if ( '' === $v['date'] && '' === $v['km'] ) {
				return new WP_Error( 'wbwqq', $bad, array( 'date' => $bad ) );
			}
		}
		return $v;
	}

	/** Date and mileage one interval later. */
	private static function ahead( $v, $day, $km ) {
		$v['date'] = (int) $v['every_m'] ? WBWQQ_Kit::add_months( $day, (int) $v['every_m'] ) : '';
		$v['km']   = (int) $v['every_k'] && null !== $km && '' !== $km ? (string) ( (int) $km + (int) $v['every_k'] ) : '';
		return $v;
	}

	private static function open_one( $raw ) {
		$id = isset( $raw['id'] ) && is_scalar( $raw['id'] ) ? absint( $raw['id'] ) : 0;
		return WBWQQ_Portal::may_use() && self::REMINDER === get_post_type( $id ) && WBWQQ_Portal::can( $id, true ) && 'open' === WBWQQ_Records::get( $id, 'status' ) ? $id : 0;
	}

	private static function gone() {
		return new WP_Error( 'wbwqq', __( 'This reminder is not open any more. Reload the page.', 'wbw-qq-slug' ) );
	}

	/** Done. With an interval, the next reminder follows by itself. */
	public static function finish( $v, $raw ) {
		$id = self::open_one( $raw );
		if ( ! $id ) {
			return self::gone();
		}
		if ( $v['done'] > WBWQQ_Kit::today() ) {
			return new WP_Error( 'wbwqq', __( 'Some details need your attention.', 'wbw-qq-slug' ), array( 'done' => __( 'This day is in the future.', 'wbw-qq-slug' ) ) );
		}
		$car  = WBWQQ_Portal::car_of( $id );
		$r    = WBWQQ_Records::all( $id );
		$next = self::ahead( $r, $v['done'], '' !== $v['done_km'] ? $v['done_km'] : WBWQQ_Portal::km_now( $car ) );
		WBWQQ_Records::change( $id, array( 'status' => 'done', 'done' => $v['done'], 'done_km' => $v['done_km'] ) );
		WBWQQ_Portal::seen( $car, $v['done_km'] );
		if ( '' === $next['date'] && '' === $next['km'] ) {
			return WBWQQ_Portal::done( 'done', $car );
		}
		$next['status'] = 'open';
		WBWQQ_Records::add( self::REMINDER, $next, array( 'post_author' => (int) get_post_field( 'post_author', $car ) ) );
		return WBWQQ_Portal::done( 'again', $car );
	}

	public static function later( $v, $raw ) {
		$id = self::open_one( $raw );
		if ( ! $id ) {
			return self::gone();
		}
		if ( '' === $v['date'] && '' === $v['km'] ) {
			$bad = __( 'Enter a date or a mileage.', 'wbw-qq-slug' );
			return new WP_Error( 'wbwqq', $bad, array( 'date' => $bad ) );
		}
		WBWQQ_Records::change( $id, $v );
		return WBWQQ_Portal::done( 'moved', WBWQQ_Portal::car_of( $id ) );
	}

	/** Open reminders for the e-mails and the badges. */
	public static function due( $id ) {
		$r = WBWQQ_Records::all( $id );
		return 'open' === $r['status'] ? array( array( self::label( $id ), $r['date'], $r['km'] ) ) : array();
	}

	private static function label( $id ) {
		$what = WBWQQ_Records::get( $id, 'what' );
		return 'custom' === WBWQQ_Records::get( $id, 'task' ) && '' !== $what ? $what : WBWQQ_Kit::name( $id );
	}

	public static function card( $car ) {
		$d = WBWQQ_Portal::dues( $car );
		return $d ? array( __( 'Next', 'wbw-qq-slug' ) => $d[0]['title'] ) : array();
	}

	public static function section( $car ) {
		$out = array();
		foreach ( array_slice( WBWQQ_Portal::dues( $car ), 0, 5 ) as $d ) {
			$out[ $d['title'] ] = $d['text'] ? $d['text'] : WBWQQ_Portal::when( $d['date'], $d['km'] );
		}
		return $out;
	}

	public static function car_page( $car, $edit ) {
		$out = WBWQQ_Portal::head( __( 'Open reminders', 'wbw-qq-slug' ), self::REMINDER, $car, $edit ) . '<div class="wbwqq-items">';
		$all = WBWQQ_Portal::dues( $car );
		$now = WBWQQ_Portal::km_now( $car );
		foreach ( $all as $d ) {
			$r     = WBWQQ_Records::all( $d['id'] );
			$every = implode( ' / ', array_filter( array(
				/* translators: %s: number of months */
				(int) $r['every_m'] ? sprintf( _n( '%s month', '%s months', (int) $r['every_m'], 'wbw-qq-slug' ), number_format_i18n( (int) $r['every_m'] ) ) : '',
				(int) $r['every_k'] ? number_format_i18n( (int) $r['every_k'] ) . ' ' . WBWQQ_Kit::opt( 'distance' ) : '',
			) ) );
			$out .= '<article class="wbwqq-item is-' . esc_attr( $d['tone'] ) . '"><h4><span>' . esc_html( $d['title'] ) . '</span>' . ( $d['text'] ? WBWQQ_Kit::badge( $d['text'], $d['tone'] ) : '' ) . '</h4><p>' . esc_html( WBWQQ_Portal::when( $d['date'], $d['km'] ) . ( $every ? ' · ' . __( 'repeats every', 'wbw-qq-slug' ) . ' ' . $every : '' ) ) . '</p>';
			$out .= $r['notes'] ? '<p>' . nl2br( esc_html( $r['notes'] ) ) . '</p>' : '';
			if ( $edit ) {
				$out .= '<details class="wbwqq-noprint"><summary>' . esc_html__( 'Done', 'wbw-qq-slug' ) . '</summary>' . WBWQQ_Forms::render( 'finish', array( 'done' => WBWQQ_Kit::today(), 'done_km' => null === $now ? '' : (string) $now ), array( 'id' => $d['id'] ) ) . '</details>';
				$out .= '<details class="wbwqq-noprint"><summary>' . esc_html__( 'Move to another day or mileage', 'wbw-qq-slug' ) . '</summary>' . WBWQQ_Forms::render( 'later', array( 'date' => $r['date'], 'km' => $r['km'] ), array( 'id' => $d['id'] ) ) . '</details>' . WBWQQ_Portal::tools( $d['id'] );
			}
			$out .= '</article>';
		}
		$out .= ( $all ? '' : '<p class="wbwqq-none">' . esc_html__( 'No open reminders.', 'wbw-qq-slug' ) . '</p>' ) . '</div>';
		$rows = array();
		foreach ( WBWQQ_Portal::parts( $car, self::REMINDER ) as $id ) {
			$r = WBWQQ_Records::all( $id );
			if ( 'done' === $r['status'] ) {
				$rows[ $r['done'] . sprintf( '%012d', $id ) ] = array( self::label( $id ), WBWQQ_Kit::day( $r['done'] ), WBWQQ_Records::show( $id, 'done_km' ), array( 'html' => $edit ? WBWQQ_Portal::button( 'delete', $id, __( 'Delete', 'wbw-qq-slug' ), __( 'Delete this for good?', 'wbw-qq-slug' ) ) : '' ) );
			}
		}
		krsort( $rows );
		return $out . ( $rows ? '<h3>' . esc_html__( 'Done', 'wbw-qq-slug' ) . '</h3><div class="wbwqq-stack">' . WBWQQ_Kit::table( array( __( 'What', 'wbw-qq-slug' ), __( 'Date', 'wbw-qq-slug' ), __( 'Mileage', 'wbw-qq-slug' ), '' ), $rows ) . '</div>' : '' );
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Add the dashboard to a page', 'wbw-qq-slug' ), __( 'Add the “WBW Vehicle Reminders” block or the shortcode. Members must be logged in.', 'wbw-qq-slug' ) ),
			array( __( 'Let people register', 'wbw-qq-slug' ), __( 'Settings → General → Membership, or your own membership plugin.', 'wbw-qq-slug' ) ),
			array( __( 'Check the intervals', 'wbw-qq-slug' ), __( 'On the Intervals tab. They are suggested when a member adds a reminder.', 'wbw-qq-slug' ) ),
			array( __( 'Check the e-mail', 'wbw-qq-slug' ), __( 'On the E-mails tab: how early to remind, how often to repeat, subject and text.', 'wbw-qq-slug' ) ),
			array( __( 'Look after the entries', 'wbw-qq-slug' ), __( 'Vehicle Reminders shows everything. In a vehicle you can change the owner and give other users access.', 'wbw-qq-slug' ) ),
		);
	}
}
