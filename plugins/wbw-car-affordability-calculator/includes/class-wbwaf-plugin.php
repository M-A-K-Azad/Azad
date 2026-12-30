<?php
/**
 * What the affordability calculator asks and says. The sums are in assets/app.js.
 *
 * @package WBWAF
 */

defined( 'ABSPATH' ) || exit;

class WBWAF_Plugin {

	public static function menu() {
		return __( 'Car Affordability', 'wbw-car-affordability-calculator' );
	}

	public static function icon() {
		return 'dashicons-calculator';
	}

	public static function about() {
		return __( 'Shows visitors the car price and loan that fit their monthly budget.', 'wbw-car-affordability-calculator' );
	}

	public static function colours() {
		return array( '#0f766e', __( 'Lagoon', 'wbw-car-affordability-calculator' ) );
	}

	public static function fields() {
		static $f = null;
		if ( null === $f ) {
			$month = __( 'per month', 'wbw-car-affordability-calculator' );
			$f     = array(
				'income'      => array( 'type' => 'money', 'label' => __( 'Income after tax', 'wbw-car-affordability-calculator' ), 'per' => $month, 'required' => true, 'default' => '4000', 'heading' => __( 'Your month', 'wbw-car-affordability-calculator' ) ),
				'expenses'    => array( 'type' => 'money', 'label' => __( 'Living expenses', 'wbw-car-affordability-calculator' ), 'per' => $month, 'default' => '2300', 'help' => __( 'Rent, food, bills. Without car costs.', 'wbw-car-affordability-calculator' ) ),
				'loans'       => array( 'type' => 'money', 'label' => __( 'Other loan payments', 'wbw-car-affordability-calculator' ), 'per' => $month, 'default' => '200' ),
				'payment'     => array( 'type' => 'money', 'label' => __( 'Car payment you want', 'wbw-car-affordability-calculator' ), 'per' => $month, 'default' => '', 'help' => __( 'Leave empty to see the highest that fits.', 'wbw-car-affordability-calculator' ) ),
				'down'        => array( 'type' => 'money', 'label' => __( 'Down payment', 'wbw-car-affordability-calculator' ), 'default' => '3000', 'heading' => __( 'The loan', 'wbw-car-affordability-calculator' ) ),
				'rate'        => array( 'type' => 'number', 'label' => __( 'Interest rate', 'wbw-car-affordability-calculator' ), 'unit' => __( '% per year', 'wbw-car-affordability-calculator' ), 'max' => 100, 'default' => '7' ),
				'months'      => array( 'type' => 'whole', 'label' => __( 'Loan duration', 'wbw-car-affordability-calculator' ), 'unit' => __( 'months', 'wbw-car-affordability-calculator' ), 'min' => 1, 'max' => 180, 'required' => true, 'default' => 60 ),
				'insurance'   => array( 'type' => 'money', 'label' => __( 'Insurance', 'wbw-car-affordability-calculator' ), 'per' => $month, 'default' => '100', 'more' => true ),
				'maintenance' => array( 'type' => 'money', 'label' => __( 'Maintenance', 'wbw-car-affordability-calculator' ), 'per' => $month, 'default' => '50', 'more' => true ),
				'fuel'        => array( 'type' => 'money', 'label' => __( 'Fuel or charging', 'wbw-car-affordability-calculator' ), 'per' => $month, 'default' => '120', 'more' => true ),
				'share'       => array( 'type' => 'number', 'label' => __( 'Highest share of income for the car', 'wbw-car-affordability-calculator' ), 'unit' => '%', 'min' => 1, 'max' => 100, 'default' => '20', 'required' => true, 'more' => true, 'help' => __( 'All car costs together. Change it to what feels right for you.', 'wbw-car-affordability-calculator' ) ),
				'fees'        => array( 'type' => 'number', 'label' => __( 'Tax and fees on the price', 'wbw-car-affordability-calculator' ), 'unit' => '%', 'max' => 100, 'default' => '0', 'more' => true ),
			);
		}
		return $f;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'General', 'wbw-car-affordability-calculator' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-car-affordability-calculator' ), 'default' => __( 'How much car can I afford?', 'wbw-car-affordability-calculator' ), 'help' => __( 'Leave empty to hide it.', 'wbw-car-affordability-calculator' ) ),
					'note'  => array( 'type' => 'area', 'label' => __( 'Note under the calculator', 'wbw-car-affordability-calculator' ), 'default' => __( 'This is an estimate from the numbers you enter. It is not a loan offer, financial approval or lending advice.', 'wbw-car-affordability-calculator' ) ),
				) + WBWAF_Calc::currency_fields(),
			),
			'values'  => array(
				'label'  => __( 'Starting values', 'wbw-car-affordability-calculator' ),
				'intro'  => __( 'Visitors see these examples first and type their own numbers over them. Empty is allowed.', 'wbw-car-affordability-calculator' ),
				'fields' => WBWAF_Calc::setting_fields( self::fields() ),
			),
		);
	}

	public static function shortcodes() {
		static $s = null;
		if ( null === $s ) {
			$s = array(
				'wbw_car_affordability' => array(
					'title'    => __( 'WBW Car Affordability Calculator', 'wbw-car-affordability-calculator' ),
					'about'    => __( 'The car price that fits a monthly budget.', 'wbw-car-affordability-calculator' ),
					'call'     => array( __CLASS__, 'calculator' ),
					'examples' => array( '[wbw_car_affordability rate="5.9" months="48" title="none"]' ),
					'atts'     => WBWAF_Calc::atts( self::fields() ),
				),
			);
		}
		return $s;
	}

	public static function calculator( $atts ) {
		$atts = (array) $atts;
		return WBWAF_Calc::render( WBWAF_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWAF_Kit::opt( 'title' ) ), self::fields(), WBWAF_Calc::values( self::fields(), $atts ), array( 'more' => __( 'Running costs and assumptions', 'wbw-car-affordability-calculator' ), 'note' => WBWAF_Kit::opt( 'note' ) ) );
	}

	public static function js_text() {
		return array(
			'price'    => __( 'Estimated car price you can afford', 'wbw-car-affordability-calculator' ),
			'none'     => __( 'With these numbers there is no room for a car payment. Lower the costs or raise the share of income.', 'wbw-car-affordability-calculator' ),
			'less'     => __( 'The payment you want ({want}) is more than fits. The result uses {payment}.', 'wbw-car-affordability-calculator' ),
			'by_share' => __( 'Limited by the share of income you set.', 'wbw-car-affordability-calculator' ),
			'by_left'  => __( 'Limited by what is left after your expenses and loans.', 'wbw-car-affordability-calculator' ),
			'by_want'  => __( 'Based on the car payment you want.', 'wbw-car-affordability-calculator' ),
			'budget'   => __( 'Monthly vehicle budget', 'wbw-car-affordability-calculator' ),
			'loan'     => __( 'Loan you can afford', 'wbw-car-affordability-calculator' ),
			'down'     => __( 'Down payment', 'wbw-car-affordability-calculator' ),
			'fees'     => __( 'Tax and fees', 'wbw-car-affordability-calculator' ),
			'interest' => __( 'Interest over the whole loan', 'wbw-car-affordability-calculator' ),
			'payment'  => __( 'Car payment', 'wbw-car-affordability-calculator' ),
			'running'  => __( 'Insurance, maintenance and fuel', 'wbw-car-affordability-calculator' ),
			'total'    => __( 'Total per month', 'wbw-car-affordability-calculator' ),
			'left'     => __( 'Left each month after the car', 'wbw-car-affordability-calculator' ),
			'monthly'  => __( 'Every month', 'wbw-car-affordability-calculator' ),
			'purchase' => __( 'The purchase', 'wbw-car-affordability-calculator' ),
			'uses'     => __( '{share}% of your income', 'wbw-car-affordability-calculator' ),
		);
	}

	public static function preview() {
		return self::calculator( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose the currency', 'wbw-car-affordability-calculator' ), __( 'On the General tab, set your currency sign and decide if visitors can change it.', 'wbw-car-affordability-calculator' ) ),
			array( __( 'Set the starting values', 'wbw-car-affordability-calculator' ), __( 'On the Starting values tab, enter numbers that are usual for your visitors, for example your loan rate.', 'wbw-car-affordability-calculator' ) ),
			array( __( 'Add the calculator', 'wbw-car-affordability-calculator' ), __( 'Add the “WBW Car Affordability Calculator” block or the shortcode to a page.', 'wbw-car-affordability-calculator' ) ),
			array( __( 'Different pages, different numbers', 'wbw-car-affordability-calculator' ), __( 'Every field is also a shortcode option, so each page can start with its own values.', 'wbw-car-affordability-calculator' ) ),
		);
	}
}
