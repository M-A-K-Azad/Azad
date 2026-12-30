<?php
/**
 * What the lease or buy calculator asks and says. The sums are in assets/app.js.
 *
 * @package WBWLB
 */

defined( 'ABSPATH' ) || exit;

class WBWLB_Plugin {

	public static function menu() {
		return __( 'Lease vs Buy', 'wbw-lease-vs-buy-calculator' );
	}

	public static function icon() {
		return 'dashicons-image-flip-horizontal';
	}

	public static function about() {
		return __( 'Lets visitors compare leasing a car with buying it.', 'wbw-lease-vs-buy-calculator' );
	}

	public static function colours() {
		return array( '#4338ca', __( 'Indigo Night', 'wbw-lease-vs-buy-calculator' ) );
	}

	public static function fields() {
		static $f = null;
		if ( null === $f ) {
			$month  = __( 'per month', 'wbw-lease-vs-buy-calculator' );
			$months = __( 'months', 'wbw-lease-vs-buy-calculator' );
			$unit   = WBWLB_Kit::raw( 'distance', 'km' );
			$f      = array(
				'lease_months' => array( 'type' => 'whole', 'label' => __( 'Lease duration', 'wbw-lease-vs-buy-calculator' ), 'unit' => $months, 'min' => 1, 'max' => 120, 'required' => true, 'default' => 36, 'heading' => __( 'Leasing', 'wbw-lease-vs-buy-calculator' ), 'help' => __( 'Both options are compared over this time.', 'wbw-lease-vs-buy-calculator' ) ),
				'lease_down'   => array( 'type' => 'money', 'label' => __( 'Lease down payment', 'wbw-lease-vs-buy-calculator' ), 'default' => '2500' ),
				'lease_pay'    => array( 'type' => 'money', 'label' => __( 'Lease payment', 'wbw-lease-vs-buy-calculator' ), 'per' => $month, 'required' => true, 'default' => '380' ),
				'lease_fees'   => array( 'type' => 'money', 'label' => __( 'Other lease fees', 'wbw-lease-vs-buy-calculator' ), 'default' => '600', 'help' => __( 'Start and return fees together.', 'wbw-lease-vs-buy-calculator' ) ),
				'price'        => array( 'type' => 'money', 'label' => __( 'Vehicle price', 'wbw-lease-vs-buy-calculator' ), 'required' => true, 'default' => '30000', 'heading' => __( 'Buying', 'wbw-lease-vs-buy-calculator' ) ),
				'buy_down'     => array( 'type' => 'money', 'label' => __( 'Purchase down payment', 'wbw-lease-vs-buy-calculator' ), 'default' => '5000' ),
				'rate'         => array( 'type' => 'number', 'label' => __( 'Loan interest rate', 'wbw-lease-vs-buy-calculator' ), 'unit' => __( '% per year', 'wbw-lease-vs-buy-calculator' ), 'max' => 100, 'default' => '6.5' ),
				'loan_months'  => array( 'type' => 'whole', 'label' => __( 'Loan duration', 'wbw-lease-vs-buy-calculator' ), 'unit' => $months, 'min' => 1, 'max' => 180, 'required' => true, 'default' => 60 ),
				'resale'       => array( 'type' => 'money', 'label' => __( 'Resale value when the lease would end', 'wbw-lease-vs-buy-calculator' ), 'default' => '17500', 'help' => __( 'Your estimate of what the bought car is worth then.', 'wbw-lease-vs-buy-calculator' ) ),
				'buy_fees'     => array( 'type' => 'money', 'label' => __( 'Tax and fees when buying', 'wbw-lease-vs-buy-calculator' ), 'default' => '900', 'help' => __( 'Paid at the start.', 'wbw-lease-vs-buy-calculator' ) ),
				'distance'     => array( 'type' => 'whole', 'label' => __( 'Distance you drive per year', 'wbw-lease-vs-buy-calculator' ), 'unit' => $unit, 'max' => 999999, 'default' => 15000, 'more' => true, 'heading' => __( 'Driving', 'wbw-lease-vs-buy-calculator' ) ),
				'allowed'      => array( 'type' => 'whole', 'label' => __( 'Distance the lease allows per year', 'wbw-lease-vs-buy-calculator' ), 'unit' => $unit, 'max' => 999999, 'default' => 15000, 'more' => true, 'help' => __( 'Empty: no limit.', 'wbw-lease-vs-buy-calculator' ) ),
				/* translators: %s: km or mi */
				'extra'        => array( 'type' => 'number', 'label' => sprintf( __( 'Charge for each extra %s', 'wbw-lease-vs-buy-calculator' ), $unit ), 'max' => 1000, 'default' => '0.15', 'more' => true ),
				'lease_run'    => array( 'type' => 'money', 'label' => __( 'Maintenance, leased car', 'wbw-lease-vs-buy-calculator' ), 'per' => $month, 'default' => '20', 'more' => true, 'heading' => __( 'Maintenance and insurance', 'wbw-lease-vs-buy-calculator' ) ),
				'buy_run'      => array( 'type' => 'money', 'label' => __( 'Maintenance, bought car', 'wbw-lease-vs-buy-calculator' ), 'per' => $month, 'default' => '45', 'more' => true ),
				'lease_ins'    => array( 'type' => 'money', 'label' => __( 'Insurance, leased car', 'wbw-lease-vs-buy-calculator' ), 'per' => $month, 'default' => '110', 'more' => true ),
				'buy_ins'      => array( 'type' => 'money', 'label' => __( 'Insurance, bought car', 'wbw-lease-vs-buy-calculator' ), 'per' => $month, 'default' => '100', 'more' => true ),
			);
		}
		return $f;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'General', 'wbw-lease-vs-buy-calculator' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-lease-vs-buy-calculator' ), 'default' => __( 'Lease or buy?', 'wbw-lease-vs-buy-calculator' ), 'help' => __( 'Leave empty to hide it.', 'wbw-lease-vs-buy-calculator' ) ),
					'note'  => array( 'type' => 'area', 'label' => __( 'Note under the calculator', 'wbw-lease-vs-buy-calculator' ), 'default' => __( 'This is an estimate from the numbers you enter, not an offer or financial advice. Read the lease and loan contracts before you decide.', 'wbw-lease-vs-buy-calculator' ) ),
				) + WBWLB_Calc::currency_fields() + array( 'distance' => WBWLB_Kit::distance_field() ),
			),
			'values'  => array(
				'label'  => __( 'Starting values', 'wbw-lease-vs-buy-calculator' ),
				'intro'  => __( 'Visitors see these examples first and type their own numbers over them. Empty is allowed.', 'wbw-lease-vs-buy-calculator' ),
				'fields' => WBWLB_Calc::setting_fields( self::fields() ),
			),
		);
	}

	public static function shortcodes() {
		static $s = null;
		if ( null === $s ) {
			$s = array(
				'wbw_lease_vs_buy' => array(
					'title'    => __( 'WBW Lease vs Buy Calculator', 'wbw-lease-vs-buy-calculator' ),
					'about'    => __( 'Leasing and buying a car, side by side.', 'wbw-lease-vs-buy-calculator' ),
					'call'     => array( __CLASS__, 'calculator' ),
					'examples' => array( '[wbw_lease_vs_buy price="42000" lease_pay="520" resale="25000"]' ),
					'atts'     => WBWLB_Calc::atts( self::fields() ),
				),
			);
		}
		return $s;
	}

	public static function calculator( $atts ) {
		$atts = (array) $atts;
		return WBWLB_Calc::render( WBWLB_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWLB_Kit::opt( 'title' ) ), self::fields(), WBWLB_Calc::values( self::fields(), $atts ), array( 'more' => __( 'Driving, maintenance and insurance', 'wbw-lease-vs-buy-calculator' ), 'note' => WBWLB_Kit::opt( 'note' ) ) );
	}

	public static function js_text() {
		return array(
			'lease'    => __( 'Leasing', 'wbw-lease-vs-buy-calculator' ),
			'buy'      => __( 'Buying', 'wbw-lease-vs-buy-calculator' ),
			'wins_l'   => __( 'Leasing costs less by', 'wbw-lease-vs-buy-calculator' ),
			'wins_b'   => __( 'Buying costs less by', 'wbw-lease-vs-buy-calculator' ),
			'same'     => __( 'Both cost about the same', 'wbw-lease-vs-buy-calculator' ),
			'over'     => __( 'Net cost over {months} months, with your numbers', 'wbw-lease-vs-buy-calculator' ),
			'cost'     => __( 'Cost', 'wbw-lease-vs-buy-calculator' ),
			'down'     => __( 'Down payment', 'wbw-lease-vs-buy-calculator' ),
			'pays'     => __( 'Monthly payments', 'wbw-lease-vs-buy-calculator' ),
			'fees'     => __( 'Tax and fees', 'wbw-lease-vs-buy-calculator' ),
			'extra'    => __( 'Extra distance', 'wbw-lease-vs-buy-calculator' ),
			'run'      => __( 'Maintenance and insurance', 'wbw-lease-vs-buy-calculator' ),
			'paid'     => __( 'Total paid', 'wbw-lease-vs-buy-calculator' ),
			'resale'   => __( 'Resale value', 'wbw-lease-vs-buy-calculator' ),
			'owed'     => __( 'Loan still owed', 'wbw-lease-vs-buy-calculator' ),
			'equity'   => __( 'Value that stays yours', 'wbw-lease-vs-buy-calculator' ),
			'net'      => __( 'Net cost', 'wbw-lease-vs-buy-calculator' ),
			'month'    => __( 'Net cost per month', 'wbw-lease-vs-buy-calculator' ),
			/* translators: {unit} is km or mi */
			'per'      => __( 'Net cost per {unit}', 'wbw-lease-vs-buy-calculator' ),
			'chart'    => __( 'Net cost', 'wbw-lease-vs-buy-calculator' ),
			'chart2'   => __( 'Total paid', 'wbw-lease-vs-buy-calculator' ),
			'loan'     => __( 'Loan payment: {payment} per month for {months} months.', 'wbw-lease-vs-buy-calculator' ),
			'under'    => __( 'When the lease would end, the loan is larger than the resale value. The difference is counted as a cost.', 'wbw-lease-vs-buy-calculator' ),
			'toomuch'  => __( 'The down payment is more than the price.', 'wbw-lease-vs-buy-calculator' ),
			'unit'     => WBWLB_Kit::opt( 'distance' ),
		);
	}

	public static function preview() {
		return self::calculator( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose currency and distance', 'wbw-lease-vs-buy-calculator' ), __( 'On the General tab, set your currency sign and kilometres or miles.', 'wbw-lease-vs-buy-calculator' ) ),
			array( __( 'Set the starting values', 'wbw-lease-vs-buy-calculator' ), __( 'On the Starting values tab, enter a usual car, lease and loan for your visitors.', 'wbw-lease-vs-buy-calculator' ) ),
			array( __( 'Add the calculator', 'wbw-lease-vs-buy-calculator' ), __( 'Add the “WBW Lease vs Buy Calculator” block or the shortcode to a page.', 'wbw-lease-vs-buy-calculator' ) ),
			array( __( 'One calculator for each car', 'wbw-lease-vs-buy-calculator' ), __( 'Every field is also a shortcode option, so each page can start with the numbers of its own car.', 'wbw-lease-vs-buy-calculator' ) ),
		);
	}
}
