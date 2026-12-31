<?php
/**
 * What the affordability calculator asks and says. The sums are in assets/app.js.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	public static function menu() {
		return __( 'Car Affordability', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-calculator';
	}

	public static function about() {
		return __( 'Shows visitors the car price and loan that fit their monthly budget.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#0f766e', __( 'Lagoon', 'wbw-qq-slug' ) );
	}

	public static function fields() {
		static $f = null;
		if ( null === $f ) {
			$month = __( 'per month', 'wbw-qq-slug' );
			$f     = array(
				'income'      => array( 'type' => 'money', 'label' => __( 'Income after tax', 'wbw-qq-slug' ), 'per' => $month, 'required' => true, 'default' => '4000', 'heading' => __( 'Your month', 'wbw-qq-slug' ) ),
				'expenses'    => array( 'type' => 'money', 'label' => __( 'Living expenses', 'wbw-qq-slug' ), 'per' => $month, 'default' => '2300', 'help' => __( 'Rent, food, bills. Without car costs.', 'wbw-qq-slug' ) ),
				'loans'       => array( 'type' => 'money', 'label' => __( 'Other loan payments', 'wbw-qq-slug' ), 'per' => $month, 'default' => '200' ),
				'payment'     => array( 'type' => 'money', 'label' => __( 'Car payment you want', 'wbw-qq-slug' ), 'per' => $month, 'default' => '', 'help' => __( 'Leave empty to see the highest that fits.', 'wbw-qq-slug' ) ),
				'down'        => array( 'type' => 'money', 'label' => __( 'Down payment', 'wbw-qq-slug' ), 'default' => '3000', 'heading' => __( 'The loan', 'wbw-qq-slug' ) ),
				'rate'        => array( 'type' => 'number', 'label' => __( 'Interest rate', 'wbw-qq-slug' ), 'unit' => __( '% per year', 'wbw-qq-slug' ), 'max' => 100, 'default' => '7' ),
				'months'      => array( 'type' => 'whole', 'label' => __( 'Loan duration', 'wbw-qq-slug' ), 'unit' => __( 'months', 'wbw-qq-slug' ), 'min' => 1, 'max' => 180, 'required' => true, 'default' => 60 ),
				'insurance'   => array( 'type' => 'money', 'label' => __( 'Insurance', 'wbw-qq-slug' ), 'per' => $month, 'default' => '100', 'more' => true ),
				'maintenance' => array( 'type' => 'money', 'label' => __( 'Maintenance', 'wbw-qq-slug' ), 'per' => $month, 'default' => '50', 'more' => true ),
				'fuel'        => array( 'type' => 'money', 'label' => __( 'Fuel or charging', 'wbw-qq-slug' ), 'per' => $month, 'default' => '120', 'more' => true ),
				'share'       => array( 'type' => 'number', 'label' => __( 'Highest share of income for the car', 'wbw-qq-slug' ), 'unit' => '%', 'min' => 1, 'max' => 100, 'default' => '20', 'required' => true, 'more' => true, 'help' => __( 'All car costs together. Change it to what feels right for you.', 'wbw-qq-slug' ) ),
				'fees'        => array( 'type' => 'number', 'label' => __( 'Tax and fees on the price', 'wbw-qq-slug' ), 'unit' => '%', 'max' => 100, 'default' => '0', 'more' => true ),
			);
		}
		return $f;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'General', 'wbw-qq-slug' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'How much car can I afford?', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'note'  => array( 'type' => 'area', 'label' => __( 'Note under the calculator', 'wbw-qq-slug' ), 'default' => __( 'This is an estimate from the numbers you enter. It is not a loan offer, financial approval or lending advice.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Calc::currency_fields(),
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
				'wbw_car_affordability' => array(
					'title'    => __( 'WBW Car Affordability Calculator', 'wbw-qq-slug' ),
					'about'    => __( 'The car price that fits a monthly budget.', 'wbw-qq-slug' ),
					'call'     => array( __CLASS__, 'calculator' ),
					'examples' => array( '[wbw_car_affordability rate="5.9" months="48" title="none"]' ),
					'atts'     => WBWQQ_Calc::atts( self::fields() ),
				),
			);
		}
		return $s;
	}

	public static function calculator( $atts ) {
		$atts = (array) $atts;
		return WBWQQ_Calc::render( WBWQQ_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWQQ_Kit::opt( 'title' ) ), self::fields(), WBWQQ_Calc::values( self::fields(), $atts ), array( 'more' => __( 'Running costs and assumptions', 'wbw-qq-slug' ), 'note' => WBWQQ_Kit::opt( 'note' ) ) );
	}

	public static function js_text() {
		return array(
			'price'    => __( 'Estimated car price you can afford', 'wbw-qq-slug' ),
			'none'     => __( 'With these numbers there is no room for a car payment. Lower the costs or raise the share of income.', 'wbw-qq-slug' ),
			'less'     => __( 'The payment you want ({want}) is more than fits. The result uses {payment}.', 'wbw-qq-slug' ),
			'by_share' => __( 'Limited by the share of income you set.', 'wbw-qq-slug' ),
			'by_left'  => __( 'Limited by what is left after your expenses and loans.', 'wbw-qq-slug' ),
			'by_want'  => __( 'Based on the car payment you want.', 'wbw-qq-slug' ),
			'budget'   => __( 'Monthly vehicle budget', 'wbw-qq-slug' ),
			'loan'     => __( 'Loan you can afford', 'wbw-qq-slug' ),
			'down'     => __( 'Down payment', 'wbw-qq-slug' ),
			'fees'     => __( 'Tax and fees', 'wbw-qq-slug' ),
			'interest' => __( 'Interest over the whole loan', 'wbw-qq-slug' ),
			'payment'  => __( 'Car payment', 'wbw-qq-slug' ),
			'running'  => __( 'Insurance, maintenance and fuel', 'wbw-qq-slug' ),
			'total'    => __( 'Total per month', 'wbw-qq-slug' ),
			'left'     => __( 'Left each month after the car', 'wbw-qq-slug' ),
			'monthly'  => __( 'Every month', 'wbw-qq-slug' ),
			'purchase' => __( 'The purchase', 'wbw-qq-slug' ),
			'uses'     => __( '{share}% of your income', 'wbw-qq-slug' ),
		);
	}

	public static function preview() {
		return self::calculator( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose the currency', 'wbw-qq-slug' ), __( 'On the General tab, set your currency sign and decide if visitors can change it.', 'wbw-qq-slug' ) ),
			array( __( 'Set the starting values', 'wbw-qq-slug' ), __( 'On the Starting values tab, enter numbers that are usual for your visitors, for example your loan rate.', 'wbw-qq-slug' ) ),
			array( __( 'Add the calculator', 'wbw-qq-slug' ), __( 'Add the “WBW Car Affordability Calculator” block or the shortcode to a page.', 'wbw-qq-slug' ) ),
			array( __( 'Different pages, different numbers', 'wbw-qq-slug' ), __( 'Every field is also a shortcode option, so each page can start with its own values.', 'wbw-qq-slug' ) ),
		);
	}
}
