<?php
/**
 * What the fuel economy comparison asks and says. The sums are in assets/app.js.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const MAX = 4;

	public static function menu() {
		return __( 'Fuel Economy', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-chart-bar';
	}

	public static function about() {
		return __( 'Lets visitors compare the fuel cost of up to four vehicles.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#4d7c0f', __( 'Olive', 'wbw-qq-slug' ) );
	}

	public static function fields() {
		static $all = null;
		if ( null !== $all ) {
			return $all;
		}
		$fuels = array(
			'petrol'   => __( 'Petrol', 'wbw-qq-slug' ),
			'diesel'   => __( 'Diesel', 'wbw-qq-slug' ),
			'hybrid'   => __( 'Hybrid', 'wbw-qq-slug' ),
			'lpg'      => __( 'LPG', 'wbw-qq-slug' ),
			'electric' => __( 'Electric', 'wbw-qq-slug' ),
		);
		$units = array(
			'l100'   => __( 'L/100 km', 'wbw-qq-slug' ),
			'kml'    => __( 'km/L', 'wbw-qq-slug' ),
			'mpgus'  => __( 'mpg (US)', 'wbw-qq-slug' ),
			'mpguk'  => __( 'mpg (UK)', 'wbw-qq-slug' ),
			'k100'   => __( 'kWh/100 km', 'wbw-qq-slug' ),
			'kmk'    => __( 'km/kWh', 'wbw-qq-slug' ),
			'mik'    => __( 'mi/kWh', 'wbw-qq-slug' ),
			'k100mi' => __( 'kWh/100 mi', 'wbw-qq-slug' ),
		);
		$all   = array(
			'distance' => array( 'type' => 'whole', 'label' => __( 'Distance per year', 'wbw-qq-slug' ), 'min' => 1, 'max' => 999999, 'required' => true, 'default' => 15000 ),
			'dunit'    => array( 'type' => 'choice', 'label' => __( 'Distance unit', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'km', 'options' => array( 'km' => __( 'Kilometres (km)', 'wbw-qq-slug' ), 'mi' => __( 'Miles (mi)', 'wbw-qq-slug' ) ) ),
			'volume'   => array( 'type' => 'choice', 'label' => __( 'Fuel is sold per', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'l', 'help' => __( 'Electricity is always per kWh.', 'wbw-qq-slug' ), 'options' => array( 'l' => __( 'Litre', 'wbw-qq-slug' ), 'us' => __( 'US gallon', 'wbw-qq-slug' ), 'uk' => __( 'UK gallon', 'wbw-qq-slug' ) ) ),
		);
		$start = array(
			1 => array( __( 'Car A', 'wbw-qq-slug' ), 'petrol', '7.5', 'l100', '1.7' ),
			2 => array( __( 'Car B', 'wbw-qq-slug' ), 'hybrid', '5', 'l100', '1.7' ),
			3 => array( '', 'diesel', '', 'l100', '' ),
			4 => array( '', 'electric', '', 'k100', '' ),
		);
		for ( $i = 1; $i <= self::MAX; $i++ ) {
			$s    = $start[ $i ];
			$all += array(
				/* translators: %d: number of the vehicle */
				'name' . $i  => array( 'set' => $i, 'type' => 'text', 'max' => 60, 'label' => __( 'Vehicle name', 'wbw-qq-slug' ), 'default' => $s[0] ),
				'fuel' . $i  => array( 'set' => $i, 'type' => 'choice', 'label' => __( 'Fuel type', 'wbw-qq-slug' ), 'empty' => false, 'options' => $fuels, 'default' => $s[1] ),
				'eff' . $i   => array( 'set' => $i, 'type' => 'number', 'label' => __( 'Fuel economy', 'wbw-qq-slug' ), 'min' => 0.1, 'max' => 1000, 'default' => $s[2] ),
				'unit' . $i  => array( 'set' => $i, 'type' => 'choice', 'label' => __( 'Measured in', 'wbw-qq-slug' ), 'empty' => false, 'options' => $units, 'default' => $s[3] ),
				'price' . $i => array( 'set' => $i, 'type' => 'number', 'label' => __( 'Fuel price', 'wbw-qq-slug' ), 'unit' => __( 'per litre', 'wbw-qq-slug' ), 'max' => 100000, 'default' => $s[4] ),
			);
		}
		return $all;
	}

	/** On the settings screen and in the block, every name says which vehicle it belongs to. */
	private static function named() {
		$out = array();
		foreach ( self::fields() as $key => $f ) {
			if ( isset( $f['set'] ) ) {
				/* translators: 1: number of the vehicle, 2: name of the field */
				$f['label'] = sprintf( __( 'Vehicle %1$d: %2$s', 'wbw-qq-slug' ), $f['set'], $f['label'] );
				unset( $f['unit'] );
			}
			$out[ $key ] = $f;
		}
		return $out;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'General', 'wbw-qq-slug' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Fuel economy comparison', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'note'  => array( 'type' => 'area', 'label' => __( 'Note under the calculator', 'wbw-qq-slug' ), 'default' => __( 'Enter the figures of your own vehicles. The first numbers are only examples. Real fuel use depends on driving style, load and weather.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Calc::currency_fields(),
			),
			'values'  => array(
				'label'  => __( 'Starting values', 'wbw-qq-slug' ),
				'intro'  => __( 'Visitors see these examples first and type their own numbers over them. A vehicle appears at the start when it has a name or a fuel economy.', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Calc::setting_fields( self::named() ),
			),
		);
	}

	public static function shortcodes() {
		static $s = null;
		if ( null === $s ) {
			$s = array(
				'wbw_fuel_economy_comparison' => array(
					'title'    => __( 'WBW Fuel Economy Comparison', 'wbw-qq-slug' ),
					'about'    => __( 'The fuel cost of up to four vehicles.', 'wbw-qq-slug' ),
					'call'     => array( __CLASS__, 'calculator' ),
					'examples' => array( '[wbw_fuel_economy_comparison distance="12000" dunit="mi" volume="us" eff1="28" unit1="mpgus" price1="3.4" eff2="45" unit2="mpgus" price2="3.4"]' ),
					'atts'     => WBWQQ_Calc::atts( self::named() ),
				),
			);
		}
		return $s;
	}

	public static function calculator( $atts ) {
		$atts   = (array) $atts;
		$fields = self::fields();
		$values = WBWQQ_Calc::values( $fields, $atts );
		$sets   = array();
		$shown  = array();
		for ( $i = 1; $i <= self::MAX; $i++ ) {
			/* translators: %d: number of the vehicle */
			$sets[ $i ] = sprintf( __( 'Vehicle %d', 'wbw-qq-slug' ), $i );
			if ( $i < 3 || '' !== (string) $values[ 'name' . $i ] || '' !== (string) $values[ 'eff' . $i ] ) {
				$shown[] = $i;
			}
		}
		return WBWQQ_Calc::render(
			WBWQQ_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWQQ_Kit::opt( 'title' ) ),
			$fields,
			$values,
			array(
				'sets'  => $sets,
				'shown' => $shown,
				'note'  => WBWQQ_Kit::opt( 'note' ),
			)
		);
	}

	public static function js_text() {
		return array(
			'add'     => __( 'Add a vehicle', 'wbw-qq-slug' ),
			'remove'  => __( 'Remove', 'wbw-qq-slug' ),
			'vehicle' => __( 'Vehicle', 'wbw-qq-slug' ),
			'number'  => __( 'Vehicle {n}', 'wbw-qq-slug' ),
			'l'       => __( 'per litre', 'wbw-qq-slug' ),
			'us'      => __( 'per US gallon', 'wbw-qq-slug' ),
			'uk'      => __( 'per UK gallon', 'wbw-qq-slug' ),
			'kwh'     => __( 'per kWh', 'wbw-qq-slug' ),
			'u_l'     => __( 'litres', 'wbw-qq-slug' ),
			'u_us'    => __( 'US gal', 'wbw-qq-slug' ),
			'u_uk'    => __( 'UK gal', 'wbw-qq-slug' ),
			'u_kwh'   => __( 'kWh', 'wbw-qq-slug' ),
			'need'    => __( 'Enter the fuel economy and the fuel price of at least two vehicles.', 'wbw-qq-slug' ),
			'saves'   => __( '{name} costs least to run', 'wbw-qq-slug' ),
			'less'    => __( '{amount} less per year than {name}', 'wbw-qq-slug' ),
			'same'    => __( 'These vehicles cost the same to run', 'wbw-qq-slug' ),
			'fuel'    => __( 'Fuel per year', 'wbw-qq-slug' ),
			'cost'    => __( 'Cost per year', 'wbw-qq-slug' ),
			/* translators: {unit} is km or mi */
			'per'     => __( 'Cost per {unit}', 'wbw-qq-slug' ),
			'more'    => __( 'More per year', 'wbw-qq-slug' ),
			'years'   => __( 'More in 5 years', 'wbw-qq-slug' ),
			'lowest'  => __( 'Lowest', 'wbw-qq-slug' ),
			'chart'   => __( 'Fuel cost per year', 'wbw-qq-slug' ),
			'chart2'  => __( 'Fuel cost per 100 {unit}', 'wbw-qq-slug' ),
		);
	}

	public static function preview() {
		return self::calculator( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose the currency', 'wbw-qq-slug' ), __( 'On the General tab, set your currency sign and decide if visitors can change it.', 'wbw-qq-slug' ) ),
			array( __( 'Set the starting values', 'wbw-qq-slug' ), __( 'On the Starting values tab, choose kilometres or miles, how fuel is sold, and your local fuel prices.', 'wbw-qq-slug' ) ),
			array( __( 'Add the calculator', 'wbw-qq-slug' ), __( 'Add the “WBW Fuel Economy Comparison” block or the shortcode to a page.', 'wbw-qq-slug' ) ),
			array( __( 'Compare real cars', 'wbw-qq-slug' ), __( 'Use shortcode options to start with cars from an article. Take the fuel economy from a source you trust.', 'wbw-qq-slug' ) ),
		);
	}
}
