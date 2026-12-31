<?php
/**
 * What the maintenance schedule asks and says. The sums are in assets/app.js.
 *
 * @package WBWMS
 */

defined( 'ABSPATH' ) || exit;

class WBWMS_Plugin {

	public static function menu() {
		return __( 'Maintenance Schedule', 'wbw-vehicle-maintenance-schedule' );
	}

	public static function icon() {
		return 'dashicons-calendar-alt';
	}

	public static function about() {
		return __( 'Shows visitors when their next services are due, by date and by mileage.', 'wbw-vehicle-maintenance-schedule' );
	}

	public static function colours() {
		return array( '#047857', __( 'Workshop Green', 'wbw-vehicle-maintenance-schedule' ) );
	}

	/** The parts: key => name, distance, months. Three more can be named in the settings. */
	private static function parts() {
		static $p = null;
		if ( null === $p ) {
			$p = array(
				'oil'     => array( __( 'Engine oil', 'wbw-vehicle-maintenance-schedule' ), 10000, 12 ),
				'filter'  => array( __( 'Oil filter', 'wbw-vehicle-maintenance-schedule' ), 10000, 12 ),
				'air'     => array( __( 'Air filter', 'wbw-vehicle-maintenance-schedule' ), 30000, 24 ),
				'cabin'   => array( __( 'Cabin filter', 'wbw-vehicle-maintenance-schedule' ), 20000, 12 ),
				'brakes'  => array( __( 'Brake inspection', 'wbw-vehicle-maintenance-schedule' ), 20000, 12 ),
				'fluid'   => array( __( 'Brake fluid', 'wbw-vehicle-maintenance-schedule' ), '', 24 ),
				'coolant' => array( __( 'Coolant', 'wbw-vehicle-maintenance-schedule' ), 100000, 60 ),
				'spark'   => array( __( 'Spark plugs', 'wbw-vehicle-maintenance-schedule' ), 60000, 48 ),
				'gear'    => array( __( 'Transmission fluid', 'wbw-vehicle-maintenance-schedule' ), 60000, 48 ),
				'tires'   => array( __( 'Tire rotation', 'wbw-vehicle-maintenance-schedule' ), 10000, 12 ),
				'battery' => array( __( 'Battery inspection', 'wbw-vehicle-maintenance-schedule' ), '', 12 ),
			);
			foreach ( array( 1, 2, 3 ) as $n ) {
				$name = trim( WBWMS_Kit::raw( 'own' . $n, '' ) );
				if ( '' !== $name ) {
					$p[ 'own' . $n ] = array( $name, '', '' );
				}
			}
		}
		return $p;
	}

	private static function main_fields() {
		$unit = WBWMS_Kit::raw( 'distance', 'km' );
		return array(
			'car'     => array( 'type' => 'text', 'label' => __( 'Vehicle make and model', 'wbw-vehicle-maintenance-schedule' ), 'max' => 80, 'default' => '', 'wide' => true ),
			'year'    => array( 'type' => 'whole', 'label' => __( 'Year made', 'wbw-vehicle-maintenance-schedule' ), 'min' => 1900, 'max' => (int) gmdate( 'Y' ) + 1, 'default' => '' ),
			'mileage' => array( 'type' => 'whole', 'label' => __( 'Mileage now', 'wbw-vehicle-maintenance-schedule' ), 'unit' => $unit, 'max' => 9999999, 'required' => true, 'default' => 48000 ),
			'service' => array( 'type' => 'whole', 'label' => __( 'Mileage at the last service', 'wbw-vehicle-maintenance-schedule' ), 'unit' => $unit, 'max' => 9999999, 'required' => true, 'default' => 40000 ),
			'date'    => array( 'type' => 'date', 'label' => __( 'Date of the last service', 'wbw-vehicle-maintenance-schedule' ), 'default' => '', 'max' => WBWMS_Kit::today() ),
			'yearly'  => array( 'type' => 'whole', 'label' => __( 'Distance per year', 'wbw-vehicle-maintenance-schedule' ), 'unit' => $unit, 'min' => 0, 'max' => 500000, 'default' => 15000, 'help' => __( 'Used to guess the date when a mileage is reached.', 'wbw-vehicle-maintenance-schedule' ) ),
		);
	}

	/** The intervals. $long: with the name of the part, for the settings and the options. */
	private static function interval_fields( $long ) {
		$unit   = WBWMS_Kit::raw( 'distance', 'km' );
		$months = __( 'months', 'wbw-vehicle-maintenance-schedule' );
		$out    = array();
		foreach ( self::parts() as $key => $p ) {
			$name               = $long ? $p[0] . ': ' : '';
			$out[ $key . '_km' ] = array( 'type' => 'whole', 'label' => $name . __( 'Every', 'wbw-vehicle-maintenance-schedule' ), 'unit' => $unit, 'min' => 100, 'max' => 1000000, 'default' => $p[1], 'set' => $key );
			$out[ $key . '_mo' ] = array( 'type' => 'whole', 'label' => $name . __( 'Or every', 'wbw-vehicle-maintenance-schedule' ), 'unit' => $months, 'min' => 1, 'max' => 600, 'default' => $p[2], 'set' => $key );
		}
		return $out;
	}

	/** The fields on the page. */
	private static function fields() {
		$unit = WBWMS_Kit::raw( 'distance', 'km' );
		$out  = self::main_fields();
		$int  = self::interval_fields( false );
		foreach ( array_keys( self::parts() ) as $key ) {
			$out[ $key . '_km' ] = $int[ $key . '_km' ];
			$out[ $key . '_mo' ] = $int[ $key . '_mo' ];
			$out[ $key . '_at' ] = array( 'type' => 'whole', 'label' => __( 'Last done at', 'wbw-vehicle-maintenance-schedule' ), 'unit' => $unit, 'max' => 9999999, 'set' => $key );
			$out[ $key . '_on' ] = array( 'type' => 'date', 'label' => __( 'Last done on', 'wbw-vehicle-maintenance-schedule' ), 'max' => WBWMS_Kit::today(), 'set' => $key );
		}
		return $out;
	}

	public static function settings() {
		static $s = null;
		if ( null !== $s ) {
			return $s;
		}
		$main = self::main_fields();
		$own  = array();
		foreach ( array( 1, 2, 3 ) as $n ) {
			/* translators: %s: number */
			$own[ 'own' . $n ] = array( 'type' => 'text', 'label' => sprintf( __( 'Your own part %s', 'wbw-vehicle-maintenance-schedule' ), $n ), 'max' => 60, 'help' => 3 === $n ? __( 'For example a timing belt. Save, then enter its interval at the end of this list.', 'wbw-vehicle-maintenance-schedule' ) : '' );
		}
		$s = array(
			'general'   => array(
				'label'  => __( 'General', 'wbw-vehicle-maintenance-schedule' ),
				'fields' => array(
					'title'     => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-vehicle-maintenance-schedule' ), 'default' => __( 'When is my next service due?', 'wbw-vehicle-maintenance-schedule' ), 'help' => __( 'Leave empty to hide it.', 'wbw-vehicle-maintenance-schedule' ) ),
					'note'      => array( 'type' => 'area', 'label' => __( 'Your own note', 'wbw-vehicle-maintenance-schedule' ), 'default' => '', 'help' => __( 'For example how to book a service with you. The line about the owner’s manual is always shown.', 'wbw-vehicle-maintenance-schedule' ) ),
					'distance'  => array( 'help' => __( 'If you change this, also change the intervals: numbers are not converted.', 'wbw-vehicle-maintenance-schedule' ) ) + WBWMS_Kit::distance_field(),
					'soon'      => array( 'type' => 'whole', 'label' => __( '“Due soon” from this distance before', 'wbw-vehicle-maintenance-schedule' ), 'default' => 1000, 'min' => 0, 'max' => 100000 ),
					'soon_days' => array( 'type' => 'whole', 'label' => __( '“Due soon” from this many days before', 'wbw-vehicle-maintenance-schedule' ), 'default' => 30, 'min' => 0, 'max' => 365 ),
				),
			),
			'intervals' => array(
				'label'  => __( 'Intervals', 'wbw-vehicle-maintenance-schedule' ),
				'intro'  => __( 'These intervals are only examples and do not come from a car maker. Change them to suit the vehicles you work with. Leave both fields of a part empty to leave it out. Visitors can change the numbers for their own car.', 'wbw-vehicle-maintenance-schedule' ),
				'fields' => $own + WBWMS_Calc::setting_fields( self::interval_fields( true ) ),
			),
			'values'    => array(
				'label'  => __( 'Starting values', 'wbw-vehicle-maintenance-schedule' ),
				'intro'  => __( 'Visitors see these examples first and type their own numbers over them. An empty date means six months ago.', 'wbw-vehicle-maintenance-schedule' ),
				'fields' => WBWMS_Calc::setting_fields( array_diff_key( $main, array( 'date' => 1 ) ) ),
			),
		);
		return $s;
	}

	public static function shortcodes() {
		static $s = null;
		if ( null === $s ) {
			$s = array(
				'wbw_vehicle_maintenance_schedule' => array(
					'title'    => __( 'WBW Vehicle Maintenance Schedule', 'wbw-vehicle-maintenance-schedule' ),
					'about'    => __( 'Next service by date and by mileage.', 'wbw-vehicle-maintenance-schedule' ),
					'icon'     => 'calendar-alt',
					'call'     => array( __CLASS__, 'schedule' ),
					'examples' => array( '[wbw_vehicle_maintenance_schedule car="Your model" oil_km="15000" oil_mo="12"]' ),
					'atts'     => WBWMS_Calc::atts( self::main_fields() + self::interval_fields( true ) ),
				),
			);
		}
		return $s;
	}

	public static function schedule( $atts ) {
		$atts   = (array) $atts;
		$fields = self::fields();
		$values = WBWMS_Calc::values( $fields, $atts );
		if ( '' === (string) $values['date'] ) {
			$values['date'] = WBWMS_Kit::add_months( WBWMS_Kit::today(), -6 );
		}
		$sets = array();
		foreach ( self::parts() as $key => $p ) {
			$sets[ $key ] = $p[0];
		}
		return WBWMS_Calc::render(
			WBWMS_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWMS_Kit::opt( 'title' ) ),
			$fields,
			$values,
			array(
				'fold'  => __( 'Change the intervals to match your owner’s manual', 'wbw-vehicle-maintenance-schedule' ),
				'sets'  => $sets,
				'shown' => array_keys( $sets ),
				'data'  => array( 'parts' => $sets ),
				'note'  => WBWMS_Kit::opt( 'note' ),
			)
		);
	}

	public static function js_text() {
		return array(
			'unit'      => WBWMS_Kit::opt( 'distance' ),
			'soonKm'    => (int) WBWMS_Kit::opt( 'soon' ),
			'soonDays'  => (int) WBWMS_Kit::opt( 'soon_days' ),
			'next'      => __( 'Next service', 'wbw-vehicle-maintenance-schedule' ),
			'late'      => __( 'Service is due now', 'wbw-vehicle-maintenance-schedule' ),
			'nothing'   => __( 'Enter at least one interval to see the schedule.', 'wbw-vehicle-maintenance-schedule' ),
			'part'      => __( 'Part', 'wbw-vehicle-maintenance-schedule' ),
			'at'        => __( 'Due at', 'wbw-vehicle-maintenance-schedule' ),
			'by'        => __( 'Due by', 'wbw-vehicle-maintenance-schedule' ),
			'state'     => __( 'Status', 'wbw-vehicle-maintenance-schedule' ),
			'due'       => __( 'Due now', 'wbw-vehicle-maintenance-schedule' ),
			'soon'      => __( 'Due soon', 'wbw-vehicle-maintenance-schedule' ),
			'ok'        => __( 'Not yet', 'wbw-vehicle-maintenance-schedule' ),
			'miles'     => __( 'Coming up by mileage', 'wbw-vehicle-maintenance-schedule' ),
			'around'    => __( 'around {date}', 'wbw-vehicle-maintenance-schedule' ),
			'now'       => __( 'now', 'wbw-vehicle-maintenance-schedule' ),
			'manual'    => __( 'The owner’s manual of your vehicle comes first. These are general estimates: follow the manual where it differs, and have warning lights, leaks or noises checked at once.', 'wbw-vehicle-maintenance-schedule' ),
			'more'      => __( 'The mileage now cannot be lower than at the last service.', 'wbw-vehicle-maintenance-schedule' ),
			'future'    => __( 'Choose a date that is not in the future.', 'wbw-vehicle-maintenance-schedule' ),
			'date'      => __( 'Enter the date of the last service.', 'wbw-vehicle-maintenance-schedule' ),
			'above'     => __( 'This is more than the mileage now.', 'wbw-vehicle-maintenance-schedule' ),
		);
	}

	public static function preview() {
		return self::schedule( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose kilometres or miles', 'wbw-vehicle-maintenance-schedule' ), __( 'On the General tab. Do this first, because numbers are not converted.', 'wbw-vehicle-maintenance-schedule' ) ),
			array( __( 'Check the intervals', 'wbw-vehicle-maintenance-schedule' ), __( 'On the Intervals tab, enter a distance, a number of months or both for each part. The earlier one counts.', 'wbw-vehicle-maintenance-schedule' ) ),
			array( __( 'Add your own parts', 'wbw-vehicle-maintenance-schedule' ), __( 'Name up to three more parts on the same tab, save, and enter their intervals.', 'wbw-vehicle-maintenance-schedule' ) ),
			array( __( 'Add the schedule', 'wbw-vehicle-maintenance-schedule' ), __( 'Add the “WBW Vehicle Maintenance Schedule” block or the shortcode to a page.', 'wbw-vehicle-maintenance-schedule' ) ),
			array( __( 'One page for each model', 'wbw-vehicle-maintenance-schedule' ), __( 'Every interval is also a shortcode option, so a page about one model can use the intervals from its manual.', 'wbw-vehicle-maintenance-schedule' ) ),
		);
	}
}
