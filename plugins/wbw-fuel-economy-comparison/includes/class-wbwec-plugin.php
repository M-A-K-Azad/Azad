<?php
/**
 * What the fuel economy comparison asks and says. The sums are in assets/app.js.
 *
 * @package WBWEC
 */

defined( 'ABSPATH' ) || exit;

class WBWEC_Plugin {

	const MAX = 4;

	public static function menu() {
		return __( 'Fuel Economy', 'wbw-fuel-economy-comparison' );
	}

	public static function icon() {
		return 'dashicons-chart-bar';
	}

	public static function about() {
		return __( 'Lets visitors compare the fuel cost of up to four vehicles.', 'wbw-fuel-economy-comparison' );
	}

	public static function colours() {
		return array( '#4d7c0f', __( 'Olive', 'wbw-fuel-economy-comparison' ) );
	}

	public static function fields() {
		static $all = null;
		if ( null !== $all ) {
			return $all;
		}
		$fuels = array(
			'petrol'   => __( 'Petrol', 'wbw-fuel-economy-comparison' ),
			'diesel'   => __( 'Diesel', 'wbw-fuel-economy-comparison' ),
			'hybrid'   => __( 'Hybrid', 'wbw-fuel-economy-comparison' ),
			'lpg'      => __( 'LPG', 'wbw-fuel-economy-comparison' ),
			'electric' => __( 'Electric', 'wbw-fuel-economy-comparison' ),
		);
		$units = array(
			'l100'   => __( 'L/100 km', 'wbw-fuel-economy-comparison' ),
			'kml'    => __( 'km/L', 'wbw-fuel-economy-comparison' ),
			'mpgus'  => __( 'mpg (US)', 'wbw-fuel-economy-comparison' ),
			'mpguk'  => __( 'mpg (UK)', 'wbw-fuel-economy-comparison' ),
			'k100'   => __( 'kWh/100 km', 'wbw-fuel-economy-comparison' ),
			'kmk'    => __( 'km/kWh', 'wbw-fuel-economy-comparison' ),
			'mik'    => __( 'mi/kWh', 'wbw-fuel-economy-comparison' ),
			'k100mi' => __( 'kWh/100 mi', 'wbw-fuel-economy-comparison' ),
		);
		$all   = array(
			'distance' => array( 'type' => 'whole', 'label' => __( 'Distance per year', 'wbw-fuel-economy-comparison' ), 'min' => 1, 'max' => 999999, 'required' => true, 'default' => 15000 ),
			'dunit'    => array( 'type' => 'choice', 'label' => __( 'Distance unit', 'wbw-fuel-economy-comparison' ), 'empty' => false, 'default' => 'km', 'options' => array( 'km' => __( 'Kilometres (km)', 'wbw-fuel-economy-comparison' ), 'mi' => __( 'Miles (mi)', 'wbw-fuel-economy-comparison' ) ) ),
			'volume'   => array( 'type' => 'choice', 'label' => __( 'Fuel is sold per', 'wbw-fuel-economy-comparison' ), 'empty' => false, 'default' => 'l', 'help' => __( 'Electricity is always per kWh.', 'wbw-fuel-economy-comparison' ), 'options' => array( 'l' => __( 'Litre', 'wbw-fuel-economy-comparison' ), 'us' => __( 'US gallon', 'wbw-fuel-economy-comparison' ), 'uk' => __( 'UK gallon', 'wbw-fuel-economy-comparison' ) ) ),
		);
		$start = array(
			1 => array( __( 'Car A', 'wbw-fuel-economy-comparison' ), 'petrol', '7.5', 'l100', '1.7' ),
			2 => array( __( 'Car B', 'wbw-fuel-economy-comparison' ), 'hybrid', '5', 'l100', '1.7' ),
			3 => array( '', 'diesel', '', 'l100', '' ),
			4 => array( '', 'electric', '', 'k100', '' ),
		);
		for ( $i = 1; $i <= self::MAX; $i++ ) {
			$s    = $start[ $i ];
			$all += array(
				/* translators: %d: number of the vehicle */
				'name' . $i  => array( 'set' => $i, 'type' => 'text', 'max' => 60, 'label' => __( 'Vehicle name', 'wbw-fuel-economy-comparison' ), 'default' => $s[0] ),
				'fuel' . $i  => array( 'set' => $i, 'type' => 'choice', 'label' => __( 'Fuel type', 'wbw-fuel-economy-comparison' ), 'empty' => false, 'options' => $fuels, 'default' => $s[1] ),
				'eff' . $i   => array( 'set' => $i, 'type' => 'number', 'label' => __( 'Fuel economy', 'wbw-fuel-economy-comparison' ), 'min' => 0.1, 'max' => 1000, 'default' => $s[2] ),
				'unit' . $i  => array( 'set' => $i, 'type' => 'choice', 'label' => __( 'Measured in', 'wbw-fuel-economy-comparison' ), 'empty' => false, 'options' => $units, 'default' => $s[3] ),
				'price' . $i => array( 'set' => $i, 'type' => 'number', 'label' => __( 'Fuel price', 'wbw-fuel-economy-comparison' ), 'unit' => __( 'per litre', 'wbw-fuel-economy-comparison' ), 'max' => 100000, 'default' => $s[4] ),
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
				$f['label'] = sprintf( __( 'Vehicle %1$d: %2$s', 'wbw-fuel-economy-comparison' ), $f['set'], $f['label'] );
				unset( $f['unit'] );
			}
			$out[ $key ] = $f;
		}
		return $out;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'General', 'wbw-fuel-economy-comparison' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-fuel-economy-comparison' ), 'default' => __( 'Fuel economy comparison', 'wbw-fuel-economy-comparison' ), 'help' => __( 'Leave empty to hide it.', 'wbw-fuel-economy-comparison' ) ),
					'note'  => array( 'type' => 'area', 'label' => __( 'Note under the calculator', 'wbw-fuel-economy-comparison' ), 'default' => __( 'Enter the figures of your own vehicles. The first numbers are only examples. Real fuel use depends on driving style, load and weather.', 'wbw-fuel-economy-comparison' ) ),
				) + WBWEC_Calc::currency_fields(),
			),
			'values'  => array(
				'label'  => __( 'Starting values', 'wbw-fuel-economy-comparison' ),
				'intro'  => __( 'Visitors see these examples first and type their own numbers over them. A vehicle appears at the start when it has a name or a fuel economy.', 'wbw-fuel-economy-comparison' ),
				'fields' => WBWEC_Calc::setting_fields( self::named() ),
			),
		);
	}

	public static function shortcodes() {
		static $s = null;
		if ( null === $s ) {
			$s = array(
				'wbw_fuel_economy_comparison' => array(
					'title'    => __( 'WBW Fuel Economy Comparison', 'wbw-fuel-economy-comparison' ),
					'about'    => __( 'The fuel cost of up to four vehicles.', 'wbw-fuel-economy-comparison' ),
					'call'     => array( __CLASS__, 'calculator' ),
					'examples' => array( '[wbw_fuel_economy_comparison distance="12000" dunit="mi" volume="us" eff1="28" unit1="mpgus" price1="3.4" eff2="45" unit2="mpgus" price2="3.4"]' ),
					'atts'     => WBWEC_Calc::atts( self::named() ),
				),
			);
		}
		return $s;
	}

	public static function calculator( $atts ) {
		$atts   = (array) $atts;
		$fields = self::fields();
		$values = WBWEC_Calc::values( $fields, $atts );
		$sets   = array();
		$shown  = array();
		for ( $i = 1; $i <= self::MAX; $i++ ) {
			/* translators: %d: number of the vehicle */
			$sets[ $i ] = sprintf( __( 'Vehicle %d', 'wbw-fuel-economy-comparison' ), $i );
			if ( $i < 3 || '' !== (string) $values[ 'name' . $i ] || '' !== (string) $values[ 'eff' . $i ] ) {
				$shown[] = $i;
			}
		}
		return WBWEC_Calc::render(
			WBWEC_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWEC_Kit::opt( 'title' ) ),
			$fields,
			$values,
			array(
				'sets'  => $sets,
				'shown' => $shown,
				'note'  => WBWEC_Kit::opt( 'note' ),
			)
		);
	}

	public static function js_text() {
		return array(
			'add'     => __( 'Add a vehicle', 'wbw-fuel-economy-comparison' ),
			'remove'  => __( 'Remove', 'wbw-fuel-economy-comparison' ),
			'vehicle' => __( 'Vehicle', 'wbw-fuel-economy-comparison' ),
			'number'  => __( 'Vehicle {n}', 'wbw-fuel-economy-comparison' ),
			'l'       => __( 'per litre', 'wbw-fuel-economy-comparison' ),
			'us'      => __( 'per US gallon', 'wbw-fuel-economy-comparison' ),
			'uk'      => __( 'per UK gallon', 'wbw-fuel-economy-comparison' ),
			'kwh'     => __( 'per kWh', 'wbw-fuel-economy-comparison' ),
			'u_l'     => __( 'litres', 'wbw-fuel-economy-comparison' ),
			'u_us'    => __( 'US gal', 'wbw-fuel-economy-comparison' ),
			'u_uk'    => __( 'UK gal', 'wbw-fuel-economy-comparison' ),
			'u_kwh'   => __( 'kWh', 'wbw-fuel-economy-comparison' ),
			'need'    => __( 'Enter the fuel economy and the fuel price of at least two vehicles.', 'wbw-fuel-economy-comparison' ),
			'saves'   => __( '{name} costs least to run', 'wbw-fuel-economy-comparison' ),
			'less'    => __( '{amount} less per year than {name}', 'wbw-fuel-economy-comparison' ),
			'same'    => __( 'These vehicles cost the same to run', 'wbw-fuel-economy-comparison' ),
			'fuel'    => __( 'Fuel per year', 'wbw-fuel-economy-comparison' ),
			'cost'    => __( 'Cost per year', 'wbw-fuel-economy-comparison' ),
			/* translators: {unit} is km or mi */
			'per'     => __( 'Cost per {unit}', 'wbw-fuel-economy-comparison' ),
			'more'    => __( 'More per year', 'wbw-fuel-economy-comparison' ),
			'years'   => __( 'More in 5 years', 'wbw-fuel-economy-comparison' ),
			'lowest'  => __( 'Lowest', 'wbw-fuel-economy-comparison' ),
			'chart'   => __( 'Fuel cost per year', 'wbw-fuel-economy-comparison' ),
			'chart2'  => __( 'Fuel cost per 100 {unit}', 'wbw-fuel-economy-comparison' ),
		);
	}

	public static function preview() {
		return self::calculator( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose the currency', 'wbw-fuel-economy-comparison' ), __( 'On the General tab, set your currency sign and decide if visitors can change it.', 'wbw-fuel-economy-comparison' ) ),
			array( __( 'Set the starting values', 'wbw-fuel-economy-comparison' ), __( 'On the Starting values tab, choose kilometres or miles, how fuel is sold, and your local fuel prices.', 'wbw-fuel-economy-comparison' ) ),
			array( __( 'Add the calculator', 'wbw-fuel-economy-comparison' ), __( 'Add the “WBW Fuel Economy Comparison” block or the shortcode to a page.', 'wbw-fuel-economy-comparison' ) ),
			array( __( 'Compare real cars', 'wbw-fuel-economy-comparison' ), __( 'Use shortcode options to start with cars from an article. Take the fuel economy from a source you trust.', 'wbw-fuel-economy-comparison' ) ),
		);
	}
}
