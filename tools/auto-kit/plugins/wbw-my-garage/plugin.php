<?php
/**
 * The garage of a member: vehicles, services and reminders in one place.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const CAR      = 'wbwqq_vehicle';
	const SERVICE  = 'wbwqq_service';
	const REMINDER = 'wbwqq_reminder';

	public static function menu() {
		return __( 'My Garage', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-car';
	}

	public static function about() {
		return __( 'A private garage for every registered user.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#7c2d12', __( 'Garage Red', 'wbw-qq-slug' ) );
	}

	private static function fuels() {
		return array(
			'petrol'   => __( 'Petrol', 'wbw-qq-slug' ),
			'diesel'   => __( 'Diesel', 'wbw-qq-slug' ),
			'hybrid'   => __( 'Hybrid', 'wbw-qq-slug' ),
			'electric' => __( 'Electric', 'wbw-qq-slug' ),
			'gas'      => __( 'Gas (LPG, CNG)', 'wbw-qq-slug' ),
			'other'    => __( 'Other', 'wbw-qq-slug' ),
		);
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$unit  = WBWQQ_Kit::opt( 'distance' );
		$extra = array(
			'fuel' => array( 'type' => 'choice', 'label' => __( 'Fuel type', 'wbw-qq-slug' ), 'options' => self::fuels(), 'column' => true, 'filter' => true ),
		);
		if ( WBWQQ_Kit::opt( 'vin' ) ) {
			$extra['vin'] = array( 'type' => 'text', 'label' => __( 'VIN', 'wbw-qq-slug' ), 'upper' => true, 'private' => true, 'pattern' => '/^[A-HJ-NPR-Z0-9]{17}$/D', 'wrong' => __( 'A VIN has 17 letters and digits, without I, O and Q.', 'wbw-qq-slug' ), 'help' => __( 'Optional. Only you and the team of this website see it.', 'wbw-qq-slug' ) );
		}
		$extra['monthly'] = WBWQQ_Portal::monthly_field();
		$extra['notes']   = array( 'type' => 'area', 'label' => __( 'Notes', 'wbw-qq-slug' ), 'max' => 2000, 'rows' => 3 );
		$types            = array(
			self::CAR      => WBWQQ_Portal::car_type( $extra ),
			self::SERVICE  => array(
				'one'    => __( 'Service', 'wbw-qq-slug' ),
				'many'   => __( 'Services', 'wbw-qq-slug' ),
				'title'  => array( 'what' ),
				'owned'  => true,
				'csv'    => 'export',
				'fields' => array(
					'vehicle' => WBWQQ_Portal::car_field(),
					'what'    => array( 'type' => 'text', 'label' => __( 'What was done', 'wbw-qq-slug' ), 'required' => true, 'max' => 150 ),
					'date'    => array( 'type' => 'date', 'label' => __( 'Date', 'wbw-qq-slug' ), 'required' => true, 'column' => true, 'max' => WBWQQ_Kit::today() ),
					'mileage' => array( 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-qq-slug' ), 'unit' => $unit, 'max' => 9999999, 'column' => true ),
					'cost'    => array( 'type' => 'money', 'label' => __( 'Cost', 'wbw-qq-slug' ), 'column' => true ),
					'notes'   => array( 'type' => 'area', 'label' => __( 'Notes', 'wbw-qq-slug' ), 'max' => 2000, 'rows' => 3 ),
				),
			),
			self::REMINDER => array(
				'one'    => __( 'Reminder', 'wbw-qq-slug' ),
				'many'   => __( 'Reminders', 'wbw-qq-slug' ),
				'title'  => array( 'what' ),
				'owned'  => true,
				'csv'    => 'export',
				'fields' => array(
					'vehicle' => WBWQQ_Portal::car_field(),
					'what'    => array( 'type' => 'text', 'label' => __( 'What', 'wbw-qq-slug' ), 'required' => true, 'max' => 150, 'help' => __( 'For example oil change, inspection or insurance.', 'wbw-qq-slug' ), 'wide' => true ),
					'date'    => array( 'type' => 'date', 'label' => __( 'Due on', 'wbw-qq-slug' ), 'column' => true ),
					'km'      => array( 'type' => 'whole', 'label' => __( 'Due at a mileage of', 'wbw-qq-slug' ), 'unit' => $unit, 'max' => 9999999, 'column' => true ),
				),
			),
		);
		return $types;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'Garage', 'wbw-qq-slug' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'My garage', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'vin'   => array( 'type' => 'check', 'label' => __( 'VIN', 'wbw-qq-slug' ), 'text' => __( 'Members can save the VIN of a vehicle', 'wbw-qq-slug' ), 'default' => 1, 'help' => __( 'It is always optional. Without the tick, saved VINs are hidden, not deleted.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Portal::setting_fields() + WBWQQ_Kit::currency_fields( '2' ),
			),
			'mail'    => array(
				'label'  => __( 'E-mails', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Portal::mail_settings(),
			),
		);
	}

	/* ------------------------------------------------------------ the garage */

	public static function shortcodes() {
		return array(
			'wbw_my_garage' => array(
				'title'    => __( 'WBW My Garage', 'wbw-qq-slug' ),
				'about'    => __( 'The private garage of the member.', 'wbw-qq-slug' ),
				'icon'     => 'car',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_my_garage title="Your cars"]' ),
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
		return array(
			'parts' => array(
				self::SERVICE  => array( 'add' => __( 'Add a service', 'wbw-qq-slug' ), 'title' => __( 'Service', 'wbw-qq-slug' ) ),
				self::REMINDER => array( 'add' => __( 'Add a reminder', 'wbw-qq-slug' ), 'title' => __( 'Reminder', 'wbw-qq-slug' ) ),
			),
		);
	}

	public static function forms() {
		return WBWQQ_Portal::forms();
	}

	public static function start( $type ) {
		return self::SERVICE === $type ? array( 'date' => WBWQQ_Kit::today() ) : array();
	}

	public static function before_save( $type, $v ) {
		$bad = array();
		if ( self::REMINDER === $type && '' === $v['date'] && '' === $v['km'] ) {
			$bad['date'] = __( 'Enter a date or a mileage.', 'wbw-qq-slug' );
		} elseif ( self::SERVICE === $type && $v['date'] > WBWQQ_Kit::today() ) {
			$bad['date'] = __( 'This day is in the future.', 'wbw-qq-slug' );
		}
		return $bad ? new WP_Error( 'wbwqq', __( 'Some details need your attention.', 'wbw-qq-slug' ), $bad ) : $v;
	}

	public static function says() {
		return array( 'done' => __( 'Done. You find it in the service history now.', 'wbw-qq-slug' ) );
	}

	/** A reminder that is done becomes a service of today. */
	public static function act( $do, $id ) {
		if ( 'done' !== $do || self::REMINDER !== get_post_type( $id ) ) {
			return null;
		}
		$car = WBWQQ_Portal::car_of( $id );
		$km  = WBWQQ_Portal::km_now( $car );
		$new = WBWQQ_Records::add( self::SERVICE, array( 'vehicle' => (string) $car, 'what' => WBWQQ_Records::get( $id, 'what' ), 'date' => WBWQQ_Kit::today(), 'mileage' => null === $km ? '' : (string) $km ), array( 'post_author' => (int) get_post_field( 'post_author', $car ) ) );
		if ( is_wp_error( $new ) ) {
			return $new;
		}
		wp_delete_post( $id, true );
		return WBWQQ_Portal::done( 'done', $car );
	}

	public static function due( $id ) {
		if ( self::REMINDER !== get_post_type( $id ) ) {
			return array();
		}
		$r = WBWQQ_Records::all( $id );
		return array( array( $r['what'], $r['date'], $r['km'] ) );
	}

	private static function services( $car ) {
		$out = array();
		foreach ( WBWQQ_Portal::parts( $car, self::SERVICE ) as $id ) {
			$out[ $id ] = WBWQQ_Records::all( $id );
		}
		uksort(
			$out,
			static function ( $a, $b ) use ( $out ) {
				return array( $out[ $b ]['date'], $b ) <=> array( $out[ $a ]['date'], $a );
			}
		);
		return $out;
	}

	public static function card( $car ) {
		$d = WBWQQ_Portal::dues( $car );
		return WBWQQ_Records::rows( $car, array( 'fuel' ) ) + ( $d ? array( __( 'Next', 'wbw-qq-slug' ) => $d[0]['title'] ) : array() );
	}

	public static function section( $car ) {
		$out = array();
		foreach ( array_slice( WBWQQ_Portal::dues( $car ), 0, 5 ) as $d ) {
			$out[ $d['title'] ] = $d['text'] ? $d['text'] : WBWQQ_Portal::when( $d['date'], $d['km'] );
		}
		return $out;
	}

	public static function car_page( $car, $edit ) {
		$out  = '<section class="wbwqq-part-of">' . WBWQQ_Portal::head( __( 'Reminders', 'wbw-qq-slug' ), self::REMINDER, $car, $edit ) . '<div class="wbwqq-items">';
		$dues = WBWQQ_Portal::dues( $car );
		foreach ( $dues as $d ) {
			$out .= '<article class="wbwqq-item is-' . esc_attr( $d['tone'] ) . '"><h4><span>' . esc_html( $d['title'] ) . '</span>' . ( $d['text'] ? WBWQQ_Kit::badge( $d['text'], $d['tone'] ) : '' ) . '</h4><p>' . esc_html( WBWQQ_Portal::when( $d['date'], $d['km'] ) ) . '</p>' . ( $edit ? '<div class="wbwqq-tools wbwqq-noprint">' . WBWQQ_Portal::button( 'done', $d['id'], __( 'Done', 'wbw-qq-slug' ), '', false ) . WBWQQ_Portal::tools( $d['id'] ) . '</div>' : '' ) . '</article>';
		}
		$out .= ( $dues ? '' : '<p class="wbwqq-none">' . esc_html__( 'No reminders.', 'wbw-qq-slug' ) . '</p>' ) . '</div></section>';
		$out .= '<section class="wbwqq-part-of">' . WBWQQ_Portal::head( __( 'Service history', 'wbw-qq-slug' ), self::SERVICE, $car, $edit ) . '<div class="wbwqq-items">';
		$all  = self::services( $car );
		$sum  = 0;
		foreach ( $all as $id => $r ) {
			$sum += (float) $r['cost'];
			$out .= '<article class="wbwqq-item"><h4><span>' . esc_html( $r['what'] ) . '</span>' . ( '' !== $r['cost'] ? '<span>' . esc_html( WBWQQ_Kit::money( $r['cost'] ) ) . '</span>' : '' ) . '</h4><p>' . esc_html( WBWQQ_Portal::when( $r['date'], $r['mileage'] ) ) . '</p>' . ( $r['notes'] ? '<p>' . nl2br( esc_html( $r['notes'] ) ) . '</p>' : '' ) . ( $edit ? WBWQQ_Portal::tools( $id ) : '' ) . '</article>';
		}
		$out .= ( $all ? '' : '<p class="wbwqq-none">' . esc_html__( 'No services yet.', 'wbw-qq-slug' ) . '</p>' ) . '</div>';
		return $out . ( $sum > 0 ? '<ul class="wbwqq-lines wbwqq-sum"><li class="is-sum"><span>' . esc_html__( 'Total cost', 'wbw-qq-slug' ) . '</span><span>' . esc_html( WBWQQ_Kit::money( $sum ) ) . '</span></li></ul>' : '' ) . '</section>';
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Add the garage to a page', 'wbw-qq-slug' ), __( 'Add the “WBW My Garage” block or the shortcode. Members must be logged in.', 'wbw-qq-slug' ) ),
			array( __( 'Let people register', 'wbw-qq-slug' ), __( 'Settings → General → Membership, or your own membership plugin. You can also allow only some user roles.', 'wbw-qq-slug' ) ),
			array( __( 'Choose what is saved', 'wbw-qq-slug' ), __( 'On the Garage tab: VIN on or off, number of vehicles, kilometres or miles.', 'wbw-qq-slug' ) ),
			array( __( 'Add the other WBW tools (optional)', 'wbw-qq-slug' ), __( 'Vehicle Maintenance Reminder, Vehicle Service History Manager and Tire Replacement Reminder show their entries in the garage, and share the mileage.', 'wbw-qq-slug' ) ),
			array( __( 'Look after the entries', 'wbw-qq-slug' ), __( 'My Garage shows everything. In a vehicle you can change the owner and give other users access.', 'wbw-qq-slug' ) ),
		);
	}
}
