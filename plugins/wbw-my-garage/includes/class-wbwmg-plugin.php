<?php
/**
 * The garage of a member: vehicles, services and reminders in one place.
 *
 * @package WBWMG
 */

defined( 'ABSPATH' ) || exit;

class WBWMG_Plugin {

	const CAR      = 'wbwmg_vehicle';
	const SERVICE  = 'wbwmg_service';
	const REMINDER = 'wbwmg_reminder';

	public static function menu() {
		return __( 'My Garage', 'wbw-my-garage' );
	}

	public static function icon() {
		return 'dashicons-car';
	}

	public static function about() {
		return __( 'A private garage for every registered user.', 'wbw-my-garage' );
	}

	public static function colours() {
		return array( '#7c2d12', __( 'Garage Red', 'wbw-my-garage' ) );
	}

	private static function fuels() {
		return array(
			'petrol'   => __( 'Petrol', 'wbw-my-garage' ),
			'diesel'   => __( 'Diesel', 'wbw-my-garage' ),
			'hybrid'   => __( 'Hybrid', 'wbw-my-garage' ),
			'electric' => __( 'Electric', 'wbw-my-garage' ),
			'gas'      => __( 'Gas (LPG, CNG)', 'wbw-my-garage' ),
			'other'    => __( 'Other', 'wbw-my-garage' ),
		);
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$unit  = WBWMG_Kit::opt( 'distance' );
		$extra = array(
			'fuel' => array( 'type' => 'choice', 'label' => __( 'Fuel type', 'wbw-my-garage' ), 'options' => self::fuels(), 'column' => true, 'filter' => true ),
		);
		if ( WBWMG_Kit::opt( 'vin' ) ) {
			$extra['vin'] = array( 'type' => 'text', 'label' => __( 'VIN', 'wbw-my-garage' ), 'upper' => true, 'private' => true, 'pattern' => '/^[A-HJ-NPR-Z0-9]{17}$/D', 'wrong' => __( 'A VIN has 17 letters and digits, without I, O and Q.', 'wbw-my-garage' ), 'help' => __( 'Optional. Only you and the team of this website see it.', 'wbw-my-garage' ) );
		}
		$extra['monthly'] = WBWMG_Portal::monthly_field();
		$extra['notes']   = array( 'type' => 'area', 'label' => __( 'Notes', 'wbw-my-garage' ), 'max' => 2000, 'rows' => 3 );
		$types            = array(
			self::CAR      => WBWMG_Portal::car_type( $extra ),
			self::SERVICE  => array(
				'one'    => __( 'Service', 'wbw-my-garage' ),
				'many'   => __( 'Services', 'wbw-my-garage' ),
				'title'  => array( 'what' ),
				'owned'  => true,
				'csv'    => 'export',
				'fields' => array(
					'vehicle' => WBWMG_Portal::car_field(),
					'what'    => array( 'type' => 'text', 'label' => __( 'What was done', 'wbw-my-garage' ), 'required' => true, 'max' => 150 ),
					'date'    => array( 'type' => 'date', 'label' => __( 'Date', 'wbw-my-garage' ), 'required' => true, 'column' => true, 'max' => WBWMG_Kit::today() ),
					'mileage' => array( 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-my-garage' ), 'unit' => $unit, 'max' => 9999999, 'column' => true ),
					'cost'    => array( 'type' => 'money', 'label' => __( 'Cost', 'wbw-my-garage' ), 'column' => true ),
					'notes'   => array( 'type' => 'area', 'label' => __( 'Notes', 'wbw-my-garage' ), 'max' => 2000, 'rows' => 3 ),
				),
			),
			self::REMINDER => array(
				'one'    => __( 'Reminder', 'wbw-my-garage' ),
				'many'   => __( 'Reminders', 'wbw-my-garage' ),
				'title'  => array( 'what' ),
				'owned'  => true,
				'csv'    => 'export',
				'fields' => array(
					'vehicle' => WBWMG_Portal::car_field(),
					'what'    => array( 'type' => 'text', 'label' => __( 'What', 'wbw-my-garage' ), 'required' => true, 'max' => 150, 'help' => __( 'For example oil change, inspection or insurance.', 'wbw-my-garage' ), 'wide' => true ),
					'date'    => array( 'type' => 'date', 'label' => __( 'Due on', 'wbw-my-garage' ), 'column' => true ),
					'km'      => array( 'type' => 'whole', 'label' => __( 'Due at a mileage of', 'wbw-my-garage' ), 'unit' => $unit, 'max' => 9999999, 'column' => true ),
				),
			),
		);
		return $types;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'Garage', 'wbw-my-garage' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-my-garage' ), 'default' => __( 'My garage', 'wbw-my-garage' ), 'help' => __( 'Leave empty to hide it.', 'wbw-my-garage' ) ),
					'vin'   => array( 'type' => 'check', 'label' => __( 'VIN', 'wbw-my-garage' ), 'text' => __( 'Members can save the VIN of a vehicle', 'wbw-my-garage' ), 'default' => 1, 'help' => __( 'It is always optional. Without the tick, saved VINs are hidden, not deleted.', 'wbw-my-garage' ) ),
				) + WBWMG_Portal::setting_fields() + WBWMG_Kit::currency_fields( '2' ),
			),
			'mail'    => array(
				'label'  => __( 'E-mails', 'wbw-my-garage' ),
				'fields' => WBWMG_Portal::mail_settings(),
			),
		);
	}

	/* ------------------------------------------------------------ the garage */

	public static function shortcodes() {
		return array(
			'wbw_my_garage' => array(
				'title'    => __( 'WBW My Garage', 'wbw-my-garage' ),
				'about'    => __( 'The private garage of the member.', 'wbw-my-garage' ),
				'icon'     => 'car',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_my_garage title="Your cars"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-my-garage' ), __( 'Type none to hide it.', 'wbw-my-garage' ) ),
				),
			),
		);
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '' );
		return WBWMG_Portal::show( $atts['title'] );
	}

	public static function portal() {
		return array(
			'parts' => array(
				self::SERVICE  => array( 'add' => __( 'Add a service', 'wbw-my-garage' ), 'title' => __( 'Service', 'wbw-my-garage' ) ),
				self::REMINDER => array( 'add' => __( 'Add a reminder', 'wbw-my-garage' ), 'title' => __( 'Reminder', 'wbw-my-garage' ) ),
			),
		);
	}

	public static function forms() {
		return WBWMG_Portal::forms();
	}

	public static function start( $type ) {
		return self::SERVICE === $type ? array( 'date' => WBWMG_Kit::today() ) : array();
	}

	public static function before_save( $type, $v ) {
		$bad = array();
		if ( self::REMINDER === $type && '' === $v['date'] && '' === $v['km'] ) {
			$bad['date'] = __( 'Enter a date or a mileage.', 'wbw-my-garage' );
		} elseif ( self::SERVICE === $type && $v['date'] > WBWMG_Kit::today() ) {
			$bad['date'] = __( 'This day is in the future.', 'wbw-my-garage' );
		}
		return $bad ? new WP_Error( 'wbwmg', __( 'Some details need your attention.', 'wbw-my-garage' ), $bad ) : $v;
	}

	public static function says() {
		return array( 'done' => __( 'Done. You find it in the service history now.', 'wbw-my-garage' ) );
	}

	/** A reminder that is done becomes a service of today. */
	public static function act( $do, $id ) {
		if ( 'done' !== $do || self::REMINDER !== get_post_type( $id ) ) {
			return null;
		}
		$car = WBWMG_Portal::car_of( $id );
		$km  = WBWMG_Portal::km_now( $car );
		$new = WBWMG_Records::add( self::SERVICE, array( 'vehicle' => (string) $car, 'what' => WBWMG_Records::get( $id, 'what' ), 'date' => WBWMG_Kit::today(), 'mileage' => null === $km ? '' : (string) $km ), array( 'post_author' => (int) get_post_field( 'post_author', $car ) ) );
		if ( is_wp_error( $new ) ) {
			return $new;
		}
		wp_delete_post( $id, true );
		return WBWMG_Portal::done( 'done', $car );
	}

	public static function due( $id ) {
		if ( self::REMINDER !== get_post_type( $id ) ) {
			return array();
		}
		$r = WBWMG_Records::all( $id );
		return array( array( $r['what'], $r['date'], $r['km'] ) );
	}

	private static function services( $car ) {
		$out = array();
		foreach ( WBWMG_Portal::parts( $car, self::SERVICE ) as $id ) {
			$out[ $id ] = WBWMG_Records::all( $id );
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
		$d = WBWMG_Portal::dues( $car );
		return WBWMG_Records::rows( $car, array( 'fuel' ) ) + ( $d ? array( __( 'Next', 'wbw-my-garage' ) => $d[0]['title'] ) : array() );
	}

	public static function section( $car ) {
		$out = array();
		foreach ( array_slice( WBWMG_Portal::dues( $car ), 0, 5 ) as $d ) {
			$out[ $d['title'] ] = $d['text'] ? $d['text'] : WBWMG_Portal::when( $d['date'], $d['km'] );
		}
		return $out;
	}

	public static function car_page( $car, $edit ) {
		$out  = '<section class="wbwmg-part-of">' . WBWMG_Portal::head( __( 'Reminders', 'wbw-my-garage' ), self::REMINDER, $car, $edit ) . '<div class="wbwmg-items">';
		$dues = WBWMG_Portal::dues( $car );
		foreach ( $dues as $d ) {
			$out .= '<article class="wbwmg-item is-' . esc_attr( $d['tone'] ) . '"><h4><span>' . esc_html( $d['title'] ) . '</span>' . ( $d['text'] ? WBWMG_Kit::badge( $d['text'], $d['tone'] ) : '' ) . '</h4><p>' . esc_html( WBWMG_Portal::when( $d['date'], $d['km'] ) ) . '</p>' . ( $edit ? '<div class="wbwmg-tools wbwmg-noprint">' . WBWMG_Portal::button( 'done', $d['id'], __( 'Done', 'wbw-my-garage' ), '', false ) . WBWMG_Portal::tools( $d['id'] ) . '</div>' : '' ) . '</article>';
		}
		$out .= ( $dues ? '' : '<p class="wbwmg-none">' . esc_html__( 'No reminders.', 'wbw-my-garage' ) . '</p>' ) . '</div></section>';
		$out .= '<section class="wbwmg-part-of">' . WBWMG_Portal::head( __( 'Service history', 'wbw-my-garage' ), self::SERVICE, $car, $edit ) . '<div class="wbwmg-items">';
		$all  = self::services( $car );
		$sum  = 0;
		foreach ( $all as $id => $r ) {
			$sum += (float) $r['cost'];
			$out .= '<article class="wbwmg-item"><h4><span>' . esc_html( $r['what'] ) . '</span>' . ( '' !== $r['cost'] ? '<span>' . esc_html( WBWMG_Kit::money( $r['cost'] ) ) . '</span>' : '' ) . '</h4><p>' . esc_html( WBWMG_Portal::when( $r['date'], $r['mileage'] ) ) . '</p>' . ( $r['notes'] ? '<p>' . nl2br( esc_html( $r['notes'] ) ) . '</p>' : '' ) . ( $edit ? WBWMG_Portal::tools( $id ) : '' ) . '</article>';
		}
		$out .= ( $all ? '' : '<p class="wbwmg-none">' . esc_html__( 'No services yet.', 'wbw-my-garage' ) . '</p>' ) . '</div>';
		return $out . ( $sum > 0 ? '<ul class="wbwmg-lines wbwmg-sum"><li class="is-sum"><span>' . esc_html__( 'Total cost', 'wbw-my-garage' ) . '</span><span>' . esc_html( WBWMG_Kit::money( $sum ) ) . '</span></li></ul>' : '' ) . '</section>';
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Add the garage to a page', 'wbw-my-garage' ), __( 'Add the “WBW My Garage” block or the shortcode. Members must be logged in.', 'wbw-my-garage' ) ),
			array( __( 'Let people register', 'wbw-my-garage' ), __( 'Settings → General → Membership, or your own membership plugin. You can also allow only some user roles.', 'wbw-my-garage' ) ),
			array( __( 'Choose what is saved', 'wbw-my-garage' ), __( 'On the Garage tab: VIN on or off, number of vehicles, kilometres or miles.', 'wbw-my-garage' ) ),
			array( __( 'Add the other WBW tools (optional)', 'wbw-my-garage' ), __( 'Vehicle Maintenance Reminder, Vehicle Service History Manager and Tire Replacement Reminder show their entries in the garage, and share the mileage.', 'wbw-my-garage' ) ),
			array( __( 'Look after the entries', 'wbw-my-garage' ), __( 'My Garage shows everything. In a vehicle you can change the owner and give other users access.', 'wbw-my-garage' ) ),
		);
	}
}
