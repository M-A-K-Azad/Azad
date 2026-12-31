<?php
/**
 * What the maintenance schedule asks and says. The sums are in assets/app.js.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	public static function menu() {
		return __( 'Maintenance Schedule', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-calendar-alt';
	}

	public static function about() {
		return __( 'Shows visitors when their next services are due, by date and by mileage.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#047857', __( 'Workshop Green', 'wbw-qq-slug' ) );
	}

	/** The parts: key => name, distance, months. Three more can be named in the settings. */
	private static function parts() {
		static $p = null;
		if ( null === $p ) {
			$p = array(
				'oil'     => array( __( 'Engine oil', 'wbw-qq-slug' ), 10000, 12 ),
				'filter'  => array( __( 'Oil filter', 'wbw-qq-slug' ), 10000, 12 ),
				'air'     => array( __( 'Air filter', 'wbw-qq-slug' ), 30000, 24 ),
				'cabin'   => array( __( 'Cabin filter', 'wbw-qq-slug' ), 20000, 12 ),
				'brakes'  => array( __( 'Brake inspection', 'wbw-qq-slug' ), 20000, 12 ),
				'fluid'   => array( __( 'Brake fluid', 'wbw-qq-slug' ), '', 24 ),
				'coolant' => array( __( 'Coolant', 'wbw-qq-slug' ), 100000, 60 ),
				'spark'   => array( __( 'Spark plugs', 'wbw-qq-slug' ), 60000, 48 ),
				'gear'    => array( __( 'Transmission fluid', 'wbw-qq-slug' ), 60000, 48 ),
				'tires'   => array( __( 'Tire rotation', 'wbw-qq-slug' ), 10000, 12 ),
				'battery' => array( __( 'Battery inspection', 'wbw-qq-slug' ), '', 12 ),
			);
			foreach ( array( 1, 2, 3 ) as $n ) {
				$name = trim( WBWQQ_Kit::raw( 'own' . $n, '' ) );
				if ( '' !== $name ) {
					$p[ 'own' . $n ] = array( $name, '', '' );
				}
			}
		}
		return $p;
	}

	private static function main_fields() {
		$unit = WBWQQ_Kit::raw( 'distance', 'km' );
		return array(
			'car'     => array( 'type' => 'text', 'label' => __( 'Vehicle make and model', 'wbw-qq-slug' ), 'max' => 80, 'default' => '', 'wide' => true ),
			'year'    => array( 'type' => 'whole', 'label' => __( 'Year made', 'wbw-qq-slug' ), 'min' => 1900, 'max' => (int) gmdate( 'Y' ) + 1, 'default' => '' ),
			'mileage' => array( 'type' => 'whole', 'label' => __( 'Mileage now', 'wbw-qq-slug' ), 'unit' => $unit, 'max' => 9999999, 'required' => true, 'default' => 48000 ),
			'service' => array( 'type' => 'whole', 'label' => __( 'Mileage at the last service', 'wbw-qq-slug' ), 'unit' => $unit, 'max' => 9999999, 'required' => true, 'default' => 40000 ),
			'date'    => array( 'type' => 'date', 'label' => __( 'Date of the last service', 'wbw-qq-slug' ), 'default' => '', 'max' => WBWQQ_Kit::today() ),
			'yearly'  => array( 'type' => 'whole', 'label' => __( 'Distance per year', 'wbw-qq-slug' ), 'unit' => $unit, 'min' => 0, 'max' => 500000, 'default' => 15000, 'help' => __( 'Used to guess the date when a mileage is reached.', 'wbw-qq-slug' ) ),
		);
	}

	/** The intervals. $long: with the name of the part, for the settings and the options. */
	private static function interval_fields( $long ) {
		$unit   = WBWQQ_Kit::raw( 'distance', 'km' );
		$months = __( 'months', 'wbw-qq-slug' );
		$out    = array();
		foreach ( self::parts() as $key => $p ) {
			$name               = $long ? $p[0] . ': ' : '';
			$out[ $key . '_km' ] = array( 'type' => 'whole', 'label' => $name . __( 'Every', 'wbw-qq-slug' ), 'unit' => $unit, 'min' => 100, 'max' => 1000000, 'default' => $p[1], 'set' => $key );
			$out[ $key . '_mo' ] = array( 'type' => 'whole', 'label' => $name . __( 'Or every', 'wbw-qq-slug' ), 'unit' => $months, 'min' => 1, 'max' => 600, 'default' => $p[2], 'set' => $key );
		}
		return $out;
	}

	/** The fields on the page. */
	private static function fields() {
		$unit = WBWQQ_Kit::raw( 'distance', 'km' );
		$out  = self::main_fields();
		$int  = self::interval_fields( false );
		foreach ( array_keys( self::parts() ) as $key ) {
			$out[ $key . '_km' ] = $int[ $key . '_km' ];
			$out[ $key . '_mo' ] = $int[ $key . '_mo' ];
			$out[ $key . '_at' ] = array( 'type' => 'whole', 'label' => __( 'Last done at', 'wbw-qq-slug' ), 'unit' => $unit, 'max' => 9999999, 'set' => $key );
			$out[ $key . '_on' ] = array( 'type' => 'date', 'label' => __( 'Last done on', 'wbw-qq-slug' ), 'max' => WBWQQ_Kit::today(), 'set' => $key );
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
			$own[ 'own' . $n ] = array( 'type' => 'text', 'label' => sprintf( __( 'Your own part %s', 'wbw-qq-slug' ), $n ), 'max' => 60, 'help' => 3 === $n ? __( 'For example a timing belt. Save, then enter its interval at the end of this list.', 'wbw-qq-slug' ) : '' );
		}
		$s = array(
			'general'   => array(
				'label'  => __( 'General', 'wbw-qq-slug' ),
				'fields' => array(
					'title'     => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'When is my next service due?', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'note'      => array( 'type' => 'area', 'label' => __( 'Your own note', 'wbw-qq-slug' ), 'default' => '', 'help' => __( 'For example how to book a service with you. The line about the owner’s manual is always shown.', 'wbw-qq-slug' ) ),
					'distance'  => array( 'help' => __( 'If you change this, also change the intervals: numbers are not converted.', 'wbw-qq-slug' ) ) + WBWQQ_Kit::distance_field(),
					'soon'      => array( 'type' => 'whole', 'label' => __( '“Due soon” from this distance before', 'wbw-qq-slug' ), 'default' => 1000, 'min' => 0, 'max' => 100000 ),
					'soon_days' => array( 'type' => 'whole', 'label' => __( '“Due soon” from this many days before', 'wbw-qq-slug' ), 'default' => 30, 'min' => 0, 'max' => 365 ),
				),
			),
			'intervals' => array(
				'label'  => __( 'Intervals', 'wbw-qq-slug' ),
				'intro'  => __( 'These intervals are only examples and do not come from a car maker. Change them to suit the vehicles you work with. Leave both fields of a part empty to leave it out. Visitors can change the numbers for their own car.', 'wbw-qq-slug' ),
				'fields' => $own + WBWQQ_Calc::setting_fields( self::interval_fields( true ) ),
			),
			'values'    => array(
				'label'  => __( 'Starting values', 'wbw-qq-slug' ),
				'intro'  => __( 'Visitors see these examples first and type their own numbers over them. An empty date means six months ago.', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Calc::setting_fields( array_diff_key( $main, array( 'date' => 1 ) ) ),
			),
		);
		return $s;
	}

	public static function shortcodes() {
		static $s = null;
		if ( null === $s ) {
			$s = array(
				'wbw_vehicle_maintenance_schedule' => array(
					'title'    => __( 'WBW Vehicle Maintenance Schedule', 'wbw-qq-slug' ),
					'about'    => __( 'Next service by date and by mileage.', 'wbw-qq-slug' ),
					'icon'     => 'calendar-alt',
					'call'     => array( __CLASS__, 'schedule' ),
					'examples' => array( '[wbw_vehicle_maintenance_schedule car="Your model" oil_km="15000" oil_mo="12"]' ),
					'atts'     => WBWQQ_Calc::atts( self::main_fields() + self::interval_fields( true ) ),
				),
			);
		}
		return $s;
	}

	public static function schedule( $atts ) {
		$atts   = (array) $atts;
		$fields = self::fields();
		$values = WBWQQ_Calc::values( $fields, $atts );
		if ( '' === (string) $values['date'] ) {
			$values['date'] = WBWQQ_Kit::add_months( WBWQQ_Kit::today(), -6 );
		}
		$sets = array();
		foreach ( self::parts() as $key => $p ) {
			$sets[ $key ] = $p[0];
		}
		return WBWQQ_Calc::render(
			WBWQQ_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWQQ_Kit::opt( 'title' ) ),
			$fields,
			$values,
			array(
				'fold'  => __( 'Change the intervals to match your owner’s manual', 'wbw-qq-slug' ),
				'sets'  => $sets,
				'shown' => array_keys( $sets ),
				'data'  => array( 'parts' => $sets ),
				'note'  => WBWQQ_Kit::opt( 'note' ),
			)
		);
	}

	public static function js_text() {
		return array(
			'unit'      => WBWQQ_Kit::opt( 'distance' ),
			'soonKm'    => (int) WBWQQ_Kit::opt( 'soon' ),
			'soonDays'  => (int) WBWQQ_Kit::opt( 'soon_days' ),
			'next'      => __( 'Next service', 'wbw-qq-slug' ),
			'late'      => __( 'Service is due now', 'wbw-qq-slug' ),
			'nothing'   => __( 'Enter at least one interval to see the schedule.', 'wbw-qq-slug' ),
			'part'      => __( 'Part', 'wbw-qq-slug' ),
			'at'        => __( 'Due at', 'wbw-qq-slug' ),
			'by'        => __( 'Due by', 'wbw-qq-slug' ),
			'state'     => __( 'Status', 'wbw-qq-slug' ),
			'due'       => __( 'Due now', 'wbw-qq-slug' ),
			'soon'      => __( 'Due soon', 'wbw-qq-slug' ),
			'ok'        => __( 'Not yet', 'wbw-qq-slug' ),
			'miles'     => __( 'Coming up by mileage', 'wbw-qq-slug' ),
			'around'    => __( 'around {date}', 'wbw-qq-slug' ),
			'now'       => __( 'now', 'wbw-qq-slug' ),
			'manual'    => __( 'The owner’s manual of your vehicle comes first. These are general estimates: follow the manual where it differs, and have warning lights, leaks or noises checked at once.', 'wbw-qq-slug' ),
			'more'      => __( 'The mileage now cannot be lower than at the last service.', 'wbw-qq-slug' ),
			'future'    => __( 'Choose a date that is not in the future.', 'wbw-qq-slug' ),
			'date'      => __( 'Enter the date of the last service.', 'wbw-qq-slug' ),
			'above'     => __( 'This is more than the mileage now.', 'wbw-qq-slug' ),
		);
	}

	public static function preview() {
		return self::schedule( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose kilometres or miles', 'wbw-qq-slug' ), __( 'On the General tab. Do this first, because numbers are not converted.', 'wbw-qq-slug' ) ),
			array( __( 'Check the intervals', 'wbw-qq-slug' ), __( 'On the Intervals tab, enter a distance, a number of months or both for each part. The earlier one counts.', 'wbw-qq-slug' ) ),
			array( __( 'Add your own parts', 'wbw-qq-slug' ), __( 'Name up to three more parts on the same tab, save, and enter their intervals.', 'wbw-qq-slug' ) ),
			array( __( 'Add the schedule', 'wbw-qq-slug' ), __( 'Add the “WBW Vehicle Maintenance Schedule” block or the shortcode to a page.', 'wbw-qq-slug' ) ),
			array( __( 'One page for each model', 'wbw-qq-slug' ), __( 'Every interval is also a shortcode option, so a page about one model can use the intervals from its manual.', 'wbw-qq-slug' ) ),
		);
	}
}
