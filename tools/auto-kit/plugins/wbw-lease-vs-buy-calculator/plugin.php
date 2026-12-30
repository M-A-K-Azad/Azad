<?php
/**
 * What the lease or buy calculator asks and says. The sums are in assets/app.js.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	public static function menu() {
		return __( 'Lease vs Buy', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-image-flip-horizontal';
	}

	public static function about() {
		return __( 'Lets visitors compare leasing a car with buying it.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#4338ca', __( 'Indigo Night', 'wbw-qq-slug' ) );
	}

	public static function fields() {
		static $f = null;
		if ( null === $f ) {
			$month  = __( 'per month', 'wbw-qq-slug' );
			$months = __( 'months', 'wbw-qq-slug' );
			$unit   = WBWQQ_Kit::raw( 'distance', 'km' );
			$f      = array(
				'lease_months' => array( 'type' => 'whole', 'label' => __( 'Lease duration', 'wbw-qq-slug' ), 'unit' => $months, 'min' => 1, 'max' => 120, 'required' => true, 'default' => 36, 'heading' => __( 'Leasing', 'wbw-qq-slug' ), 'help' => __( 'Both options are compared over this time.', 'wbw-qq-slug' ) ),
				'lease_down'   => array( 'type' => 'money', 'label' => __( 'Lease down payment', 'wbw-qq-slug' ), 'default' => '2500' ),
				'lease_pay'    => array( 'type' => 'money', 'label' => __( 'Lease payment', 'wbw-qq-slug' ), 'per' => $month, 'required' => true, 'default' => '380' ),
				'lease_fees'   => array( 'type' => 'money', 'label' => __( 'Other lease fees', 'wbw-qq-slug' ), 'default' => '600', 'help' => __( 'Start and return fees together.', 'wbw-qq-slug' ) ),
				'price'        => array( 'type' => 'money', 'label' => __( 'Vehicle price', 'wbw-qq-slug' ), 'required' => true, 'default' => '30000', 'heading' => __( 'Buying', 'wbw-qq-slug' ) ),
				'buy_down'     => array( 'type' => 'money', 'label' => __( 'Purchase down payment', 'wbw-qq-slug' ), 'default' => '5000' ),
				'rate'         => array( 'type' => 'number', 'label' => __( 'Loan interest rate', 'wbw-qq-slug' ), 'unit' => __( '% per year', 'wbw-qq-slug' ), 'max' => 100, 'default' => '6.5' ),
				'loan_months'  => array( 'type' => 'whole', 'label' => __( 'Loan duration', 'wbw-qq-slug' ), 'unit' => $months, 'min' => 1, 'max' => 180, 'required' => true, 'default' => 60 ),
				'resale'       => array( 'type' => 'money', 'label' => __( 'Resale value when the lease would end', 'wbw-qq-slug' ), 'default' => '17500', 'help' => __( 'Your estimate of what the bought car is worth then.', 'wbw-qq-slug' ) ),
				'buy_fees'     => array( 'type' => 'money', 'label' => __( 'Tax and fees when buying', 'wbw-qq-slug' ), 'default' => '900', 'help' => __( 'Paid at the start.', 'wbw-qq-slug' ) ),
				'distance'     => array( 'type' => 'whole', 'label' => __( 'Distance you drive per year', 'wbw-qq-slug' ), 'unit' => $unit, 'max' => 999999, 'default' => 15000, 'more' => true, 'heading' => __( 'Driving', 'wbw-qq-slug' ) ),
				'allowed'      => array( 'type' => 'whole', 'label' => __( 'Distance the lease allows per year', 'wbw-qq-slug' ), 'unit' => $unit, 'max' => 999999, 'default' => 15000, 'more' => true, 'help' => __( 'Empty: no limit.', 'wbw-qq-slug' ) ),
				/* translators: %s: km or mi */
				'extra'        => array( 'type' => 'number', 'label' => sprintf( __( 'Charge for each extra %s', 'wbw-qq-slug' ), $unit ), 'max' => 1000, 'default' => '0.15', 'more' => true ),
				'lease_run'    => array( 'type' => 'money', 'label' => __( 'Maintenance, leased car', 'wbw-qq-slug' ), 'per' => $month, 'default' => '20', 'more' => true, 'heading' => __( 'Maintenance and insurance', 'wbw-qq-slug' ) ),
				'buy_run'      => array( 'type' => 'money', 'label' => __( 'Maintenance, bought car', 'wbw-qq-slug' ), 'per' => $month, 'default' => '45', 'more' => true ),
				'lease_ins'    => array( 'type' => 'money', 'label' => __( 'Insurance, leased car', 'wbw-qq-slug' ), 'per' => $month, 'default' => '110', 'more' => true ),
				'buy_ins'      => array( 'type' => 'money', 'label' => __( 'Insurance, bought car', 'wbw-qq-slug' ), 'per' => $month, 'default' => '100', 'more' => true ),
			);
		}
		return $f;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'General', 'wbw-qq-slug' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Lease or buy?', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'note'  => array( 'type' => 'area', 'label' => __( 'Note under the calculator', 'wbw-qq-slug' ), 'default' => __( 'This is an estimate from the numbers you enter, not an offer or financial advice. Read the lease and loan contracts before you decide.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Calc::currency_fields() + array( 'distance' => WBWQQ_Kit::distance_field() ),
			),
			'values'  => array(
				'label'  => __( 'Starting values', 'wbw-qq-slug' ),
				'intro'  => __( 'Visitors see these examples first and type their own numbers over them. Empty is allowed.', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Calc::setting_fields( self::fields() ),
			),
		);
	}

	public static function shortcodes() {
		static $s = null;
		if ( null === $s ) {
			$s = array(
				'wbw_lease_vs_buy' => array(
					'title'    => __( 'WBW Lease vs Buy Calculator', 'wbw-qq-slug' ),
					'about'    => __( 'Leasing and buying a car, side by side.', 'wbw-qq-slug' ),
					'call'     => array( __CLASS__, 'calculator' ),
					'examples' => array( '[wbw_lease_vs_buy price="42000" lease_pay="520" resale="25000"]' ),
					'atts'     => WBWQQ_Calc::atts( self::fields() ),
				),
			);
		}
		return $s;
	}

	public static function calculator( $atts ) {
		$atts = (array) $atts;
		return WBWQQ_Calc::render( WBWQQ_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWQQ_Kit::opt( 'title' ) ), self::fields(), WBWQQ_Calc::values( self::fields(), $atts ), array( 'more' => __( 'Driving, maintenance and insurance', 'wbw-qq-slug' ), 'note' => WBWQQ_Kit::opt( 'note' ) ) );
	}

	public static function js_text() {
		return array(
			'lease'    => __( 'Leasing', 'wbw-qq-slug' ),
			'buy'      => __( 'Buying', 'wbw-qq-slug' ),
			'wins_l'   => __( 'Leasing costs less by', 'wbw-qq-slug' ),
			'wins_b'   => __( 'Buying costs less by', 'wbw-qq-slug' ),
			'same'     => __( 'Both cost about the same', 'wbw-qq-slug' ),
			'over'     => __( 'Net cost over {months} months, with your numbers', 'wbw-qq-slug' ),
			'cost'     => __( 'Cost', 'wbw-qq-slug' ),
			'down'     => __( 'Down payment', 'wbw-qq-slug' ),
			'pays'     => __( 'Monthly payments', 'wbw-qq-slug' ),
			'fees'     => __( 'Tax and fees', 'wbw-qq-slug' ),
			'extra'    => __( 'Extra distance', 'wbw-qq-slug' ),
			'run'      => __( 'Maintenance and insurance', 'wbw-qq-slug' ),
			'paid'     => __( 'Total paid', 'wbw-qq-slug' ),
			'resale'   => __( 'Resale value', 'wbw-qq-slug' ),
			'owed'     => __( 'Loan still owed', 'wbw-qq-slug' ),
			'equity'   => __( 'Value that stays yours', 'wbw-qq-slug' ),
			'net'      => __( 'Net cost', 'wbw-qq-slug' ),
			'month'    => __( 'Net cost per month', 'wbw-qq-slug' ),
			/* translators: {unit} is km or mi */
			'per'      => __( 'Net cost per {unit}', 'wbw-qq-slug' ),
			'chart'    => __( 'Net cost', 'wbw-qq-slug' ),
			'chart2'   => __( 'Total paid', 'wbw-qq-slug' ),
			'loan'     => __( 'Loan payment: {payment} per month for {months} months.', 'wbw-qq-slug' ),
			'under'    => __( 'When the lease would end, the loan is larger than the resale value. The difference is counted as a cost.', 'wbw-qq-slug' ),
			'toomuch'  => __( 'The down payment is more than the price.', 'wbw-qq-slug' ),
			'unit'     => WBWQQ_Kit::opt( 'distance' ),
		);
	}

	public static function preview() {
		return self::calculator( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose currency and distance', 'wbw-qq-slug' ), __( 'On the General tab, set your currency sign and kilometres or miles.', 'wbw-qq-slug' ) ),
			array( __( 'Set the starting values', 'wbw-qq-slug' ), __( 'On the Starting values tab, enter a usual car, lease and loan for your visitors.', 'wbw-qq-slug' ) ),
			array( __( 'Add the calculator', 'wbw-qq-slug' ), __( 'Add the “WBW Lease vs Buy Calculator” block or the shortcode to a page.', 'wbw-qq-slug' ) ),
			array( __( 'One calculator for each car', 'wbw-qq-slug' ), __( 'Every field is also a shortcode option, so each page can start with the numbers of its own car.', 'wbw-qq-slug' ) ),
		);
	}
}
