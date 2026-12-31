<?php
/**
 * Trade-in requests, and the estimate from the rules of the dealer.
 *
 * @package WBWTV
 */

defined( 'ABSPATH' ) || exit;

class WBWTV_Plugin {

	const REQUEST  = 'wbwtv_request';
	const CATEGORY = 'wbwtv_category';
	const MODEL    = 'wbwtv_model';

	public static function init() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . 'wbwtv_value', array( __CLASS__, 'ajax' ) );
		}
	}

	public static function menu() {
		return __( 'Trade-Ins', 'wbw-trade-in-valuation-estimator' );
	}

	public static function icon() {
		return 'dashicons-update';
	}

	public static function about() {
		return __( 'Trade-in requests with a first estimate from your own rules.', 'wbw-trade-in-valuation-estimator' );
	}

	public static function colours() {
		return array( '#047857', __( 'Deal Green', 'wbw-trade-in-valuation-estimator' ) );
	}

	/* ------------------------------------------------------------ entries */

	private static function lists() {
		return array(
			'condition'    => array(
				'excellent' => __( 'Excellent: like new, no repairs needed', 'wbw-trade-in-valuation-estimator' ),
				'good'      => __( 'Good: small signs of use', 'wbw-trade-in-valuation-estimator' ),
				'fair'      => __( 'Fair: visible wear or small repairs needed', 'wbw-trade-in-valuation-estimator' ),
				'poor'      => __( 'Poor: larger repairs needed', 'wbw-trade-in-valuation-estimator' ),
			),
			'accident'     => array(
				'none'  => __( 'No accident', 'wbw-trade-in-valuation-estimator' ),
				'minor' => __( 'Small accident, repaired', 'wbw-trade-in-valuation-estimator' ),
				'major' => __( 'Serious accident', 'wbw-trade-in-valuation-estimator' ),
			),
			'transmission' => array(
				'automatic' => __( 'Automatic', 'wbw-trade-in-valuation-estimator' ),
				'manual'    => __( 'Manual', 'wbw-trade-in-valuation-estimator' ),
			),
			'fuel'         => array(
				'petrol'   => __( 'Petrol', 'wbw-trade-in-valuation-estimator' ),
				'diesel'   => __( 'Diesel', 'wbw-trade-in-valuation-estimator' ),
				'hybrid'   => __( 'Hybrid', 'wbw-trade-in-valuation-estimator' ),
				'electric' => __( 'Electric', 'wbw-trade-in-valuation-estimator' ),
				'other'    => __( 'Other', 'wbw-trade-in-valuation-estimator' ),
			),
		);
	}

	/** The fields about the vehicle, for the form and for the stored request. */
	private static function car_fields() {
		$l   = self::lists();
		$out = array(
			'make'         => array( 'type' => 'text', 'label' => __( 'Make', 'wbw-trade-in-valuation-estimator' ), 'required' => true, 'max' => 60 ),
			'model'        => array( 'type' => 'text', 'label' => __( 'Model', 'wbw-trade-in-valuation-estimator' ), 'required' => true, 'max' => 60 ),
			'year'         => array( 'type' => 'year', 'label' => __( 'Year', 'wbw-trade-in-valuation-estimator' ), 'required' => true ),
			'trim'         => array( 'type' => 'text', 'label' => __( 'Trim', 'wbw-trade-in-valuation-estimator' ), 'max' => 60 ),
			'mileage'      => array( 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-trade-in-valuation-estimator' ), 'unit' => WBWTV_Kit::opt( 'distance' ), 'max' => 9999999, 'required' => true ),
			'category'     => array( 'type' => 'post', 'post_type' => self::CATEGORY, 'label' => __( 'Kind of vehicle', 'wbw-trade-in-valuation-estimator' ) ),
			'condition'    => array( 'type' => 'choice', 'label' => __( 'Condition', 'wbw-trade-in-valuation-estimator' ), 'required' => true, 'options' => $l['condition'] ),
			'accident'     => array( 'type' => 'choice', 'label' => __( 'Accident history (optional)', 'wbw-trade-in-valuation-estimator' ), 'options' => $l['accident'], 'empty' => __( 'I would rather not say', 'wbw-trade-in-valuation-estimator' ) ),
			'transmission' => array( 'type' => 'choice', 'label' => __( 'Transmission', 'wbw-trade-in-valuation-estimator' ), 'options' => $l['transmission'] ),
			'fuel'         => array( 'type' => 'choice', 'label' => __( 'Fuel type', 'wbw-trade-in-valuation-estimator' ), 'options' => $l['fuel'] ),
		);
		return $out;
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$car = array();
		foreach ( self::car_fields() + array(
			'details' => array( 'type' => 'area', 'label' => __( 'More details', 'wbw-trade-in-valuation-estimator' ), 'max' => 3000 ),
			'photos'  => array( 'type' => 'file', 'label' => __( 'Photos', 'wbw-trade-in-valuation-estimator' ), 'many' => 6 ),
		) as $key => $f ) {
			$car[ $key ] = array( 'group' => 'car' ) + $f;
		}
		$car['year']['column']    = true;
		$car['mileage']['column'] = true;
		$car['category']['filter'] = true;
		unset( $car['mileage']['required'], $car['condition']['required'] );
		$types = array(
			self::REQUEST  => array(
				'one'    => __( 'Trade-in request', 'wbw-trade-in-valuation-estimator' ),
				'many'   => __( 'Trade-in requests', 'wbw-trade-in-valuation-estimator' ),
				'title'  => array( 'year', 'make', 'model', 'trim' ),
				'csv'    => 'export',
				'groups' => array(
					'answer' => __( 'Your valuation', 'wbw-trade-in-valuation-estimator' ),
					'guess'  => __( 'Automatic estimate', 'wbw-trade-in-valuation-estimator' ),
					'car'    => __( 'Vehicle', 'wbw-trade-in-valuation-estimator' ),
					'person' => __( 'Customer', 'wbw-trade-in-valuation-estimator' ),
				),
				'fields' => array(
					'status' => array( 'group' => 'answer', 'type' => 'choice', 'label' => __( 'Status', 'wbw-trade-in-valuation-estimator' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'options' => array( 'new' => __( 'New', 'wbw-trade-in-valuation-estimator' ), 'working' => __( 'Being checked', 'wbw-trade-in-valuation-estimator' ), 'answered' => __( 'Valuation sent', 'wbw-trade-in-valuation-estimator' ), 'won' => __( 'Traded in', 'wbw-trade-in-valuation-estimator' ), 'lost' => __( 'Closed', 'wbw-trade-in-valuation-estimator' ) ) ),
					'price'  => array( 'group' => 'answer', 'type' => 'money', 'label' => __( 'Your official value', 'wbw-trade-in-valuation-estimator' ), 'column' => __( 'Official value', 'wbw-trade-in-valuation-estimator' ) ),
					'take'   => array( 'group' => 'answer', 'type' => 'check', 'label' => __( 'Approve the estimate', 'wbw-trade-in-valuation-estimator' ), 'text' => __( 'Use the middle of the automatic estimate as my official value', 'wbw-trade-in-valuation-estimator' ) ),
					'valid'  => array( 'group' => 'answer', 'type' => 'date', 'label' => __( 'Valid until', 'wbw-trade-in-valuation-estimator' ) ),
				) + WBWTV_Forms::answer_fields() + array(
					'note'  => array( 'group' => 'answer', 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-trade-in-valuation-estimator' ), 'help' => __( 'The customer does not see them.', 'wbw-trade-in-valuation-estimator' ) ),
					'low'   => array( 'group' => 'guess', 'type' => 'money', 'label' => __( 'Estimate from', 'wbw-trade-in-valuation-estimator' ), 'column' => true ),
					'high'  => array( 'group' => 'guess', 'type' => 'money', 'label' => __( 'Estimate to', 'wbw-trade-in-valuation-estimator' ), 'column' => true ),
					'again' => array( 'group' => 'guess', 'type' => 'check', 'label' => __( 'Work it out again', 'wbw-trade-in-valuation-estimator' ), 'text' => __( 'Use the details below and today’s rules when I save', 'wbw-trade-in-valuation-estimator' ) ),
					'steps' => array( 'group' => 'guess', 'type' => 'area', 'label' => __( 'How it was worked out', 'wbw-trade-in-valuation-estimator' ), 'rows' => 9, 'help' => __( 'Only for you.', 'wbw-trade-in-valuation-estimator' ) ),
				) + $car + array(
					'name'  => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Name', 'wbw-trade-in-valuation-estimator' ), 'required' => true, 'max' => 100, 'column' => __( 'Customer', 'wbw-trade-in-valuation-estimator' ) ),
					'email' => array( 'group' => 'person', 'type' => 'email', 'label' => __( 'E-mail', 'wbw-trade-in-valuation-estimator' ) ),
					'phone' => array( 'group' => 'person', 'type' => 'tel', 'label' => __( 'Phone', 'wbw-trade-in-valuation-estimator' ) ),
				),
			),
			self::CATEGORY => array(
				'one'    => __( 'Vehicle category', 'wbw-trade-in-valuation-estimator' ),
				'many'   => __( 'Vehicle categories', 'wbw-trade-in-valuation-estimator' ),
				'title'  => array( 'kind' ),
				'csv'    => 'both',
				'intro'  => __( 'For example: Small car, SUV, Pickup. The percentages say how fast such a vehicle loses its value.', 'wbw-trade-in-valuation-estimator' ),
				'fields' => array(
					'kind'   => array( 'type' => 'text', 'label' => __( 'Name of the category', 'wbw-trade-in-valuation-estimator' ), 'required' => true, 'max' => 80 ),
					'new'    => array( 'type' => 'money', 'label' => __( 'Usual price when new', 'wbw-trade-in-valuation-estimator' ), 'column' => true, 'help' => __( 'Used when there is no rule for the model. Empty: then no estimate is shown.', 'wbw-trade-in-valuation-estimator' ) ),
					'first'  => array( 'type' => 'number', 'label' => __( 'Loss in the first year', 'wbw-trade-in-valuation-estimator' ), 'unit' => '%', 'default' => '20', 'required' => true, 'max' => 90, 'column' => __( 'First year', 'wbw-trade-in-valuation-estimator' ) ),
					'yearly' => array( 'type' => 'number', 'label' => __( 'Loss in each later year', 'wbw-trade-in-valuation-estimator' ), 'unit' => '%', 'default' => '12', 'required' => true, 'max' => 90, 'column' => __( 'Later years', 'wbw-trade-in-valuation-estimator' ), 'help' => __( 'Of the value at the start of that year.', 'wbw-trade-in-valuation-estimator' ) ),
					'floor'  => array( 'type' => 'number', 'label' => __( 'Age takes it no lower than', 'wbw-trade-in-valuation-estimator' ), 'unit' => __( '% of the new price', 'wbw-trade-in-valuation-estimator' ), 'default' => '8', 'max' => 100 ),
				),
			),
			self::MODEL    => array(
				'one'    => __( 'Model rule', 'wbw-trade-in-valuation-estimator' ),
				'many'   => __( 'Model rules', 'wbw-trade-in-valuation-estimator' ),
				'title'  => array( 'make', 'model', 'trim', 'from' ),
				'csv'    => 'both',
				'intro'  => __( 'Optional. The price when new of a model you know. It is used instead of the price of the category. The rule with the most details wins.', 'wbw-trade-in-valuation-estimator' ),
				'fields' => array(
					'make'     => array( 'type' => 'text', 'label' => __( 'Make', 'wbw-trade-in-valuation-estimator' ), 'required' => true, 'max' => 60, 'suggest' => true, 'filter' => true ),
					'model'    => array( 'type' => 'text', 'label' => __( 'Model', 'wbw-trade-in-valuation-estimator' ), 'required' => true, 'max' => 60 ),
					'trim'     => array( 'type' => 'text', 'label' => __( 'Trim', 'wbw-trade-in-valuation-estimator' ), 'max' => 60, 'help' => __( 'Empty: every trim.', 'wbw-trade-in-valuation-estimator' ) ),
					'from'     => array( 'type' => 'year', 'label' => __( 'From year', 'wbw-trade-in-valuation-estimator' ), 'column' => true ),
					'to'       => array( 'type' => 'year', 'label' => __( 'To year', 'wbw-trade-in-valuation-estimator' ), 'column' => true ),
					'new'      => array( 'type' => 'money', 'label' => __( 'Price when new', 'wbw-trade-in-valuation-estimator' ), 'required' => true, 'column' => true ),
					'category' => array( 'type' => 'post', 'post_type' => self::CATEGORY, 'label' => __( 'Vehicle category', 'wbw-trade-in-valuation-estimator' ), 'required' => true, 'column' => true, 'filter' => true, 'help' => __( 'For the loss of value.', 'wbw-trade-in-valuation-estimator' ) ),
				),
			),
		);
		return $types;
	}

	public static function settings() {
		$l       = self::lists();
		$percent = static function ( $label, $default, $help = '' ) {
			return array( 'type' => 'number', 'label' => $label, 'unit' => '%', 'default' => $default, 'min' => -100, 'max' => 100, 'help' => $help );
		};
		$short   = static function ( $text ) {
			return trim( strtok( $text, ':' ) );
		};
		$rules   = array();
		foreach ( array( 'excellent' => 5, 'good' => 0, 'fair' => -15, 'poor' => -40 ) as $key => $n ) {
			$rules[ 'condition_' . $key ] = $percent( __( 'Condition', 'wbw-trade-in-valuation-estimator' ) . ': ' . $short( $l['condition'][ $key ] ), $n, 'excellent' === $key ? __( 'Added to the value, or taken off with a minus.', 'wbw-trade-in-valuation-estimator' ) : '' );
		}
		$rules['accident_minor'] = $percent( $l['accident']['minor'], -8 );
		$rules['accident_major'] = $percent( $l['accident']['major'], -30 );
		foreach ( array( 'transmission', 'fuel' ) as $group ) {
			foreach ( $l[ $group ] as $key => $label ) {
				$rules[ $group . '_' . $key ] = $percent( ( 'fuel' === $group ? __( 'Fuel type', 'wbw-trade-in-valuation-estimator' ) : __( 'Transmission', 'wbw-trade-in-valuation-estimator' ) ) . ': ' . $label, 0 );
			}
		}
		return array(
			'general' => array(
				'label'  => __( 'Form', 'wbw-trade-in-valuation-estimator' ),
				'fields' => array(
					'title'  => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-trade-in-valuation-estimator' ), 'default' => __( 'What is your vehicle worth?', 'wbw-trade-in-valuation-estimator' ), 'help' => __( 'Leave empty to hide it.', 'wbw-trade-in-valuation-estimator' ) ),
					'intro'  => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-trade-in-valuation-estimator' ), 'default' => '' ),
					'show'   => array( 'type' => 'check', 'label' => __( 'Estimate', 'wbw-trade-in-valuation-estimator' ), 'text' => __( 'Show the automatic estimate to customers', 'wbw-trade-in-valuation-estimator' ), 'default' => 1, 'help' => __( 'Without it, only you see the estimate.', 'wbw-trade-in-valuation-estimator' ) ),
					'photos' => array( 'type' => 'check', 'label' => __( 'Photos', 'wbw-trade-in-valuation-estimator' ), 'text' => __( 'Customers can add up to 6 photos', 'wbw-trade-in-valuation-estimator' ), 'default' => 1 ),
					'notice' => array( 'type' => 'area', 'label' => __( 'Notice under the estimate', 'wbw-trade-in-valuation-estimator' ), 'default' => __( 'This is an automatic estimate from our own rules. It is not a live market price and not an offer. You get our official value after we have checked your vehicle.', 'wbw-trade-in-valuation-estimator' ), 'max' => 1000, 'help' => __( 'When you empty it, this standard text is used.', 'wbw-trade-in-valuation-estimator' ) ),
				) + WBWTV_Kit::currency_fields() + array( 'distance' => WBWTV_Kit::distance_field() ),
			),
			'rules'   => array(
				'label'  => __( 'Valuation rules', 'wbw-trade-in-valuation-estimator' ),
				'intro'  => __( 'The estimate starts with the price when new, takes off the loss of value for the age (see Vehicle categories), and then uses these rules. The numbers are examples: enter your own.', 'wbw-trade-in-valuation-estimator' ),
				'fields' => array(
					'usual'  => array( 'type' => 'whole', 'label' => __( 'Usual distance in one year', 'wbw-trade-in-valuation-estimator' ), 'default' => 15000, 'min' => 0, 'max' => 200000 ),
					'per'    => array( 'type' => 'number', 'label' => __( 'For each 1,000 more or less', 'wbw-trade-in-valuation-estimator' ), 'unit' => '%', 'default' => '0.4', 'min' => 0, 'max' => 20 ),
					'most'   => array( 'type' => 'number', 'label' => __( 'Mileage changes the value by at most', 'wbw-trade-in-valuation-estimator' ), 'unit' => '%', 'default' => 25, 'min' => 0, 'max' => 90 ),
				) + $rules + array(
					'margin' => array( 'type' => 'number', 'label' => __( 'Taken off for your costs and profit', 'wbw-trade-in-valuation-estimator' ), 'unit' => '%', 'default' => 10, 'min' => 0, 'max' => 90 ),
					'range'  => array( 'type' => 'number', 'label' => __( 'Range below and above', 'wbw-trade-in-valuation-estimator' ), 'unit' => '%', 'default' => 8, 'min' => 0, 'max' => 50 ),
					'round'  => array( 'type' => 'choice', 'label' => __( 'Round to', 'wbw-trade-in-valuation-estimator' ), 'default' => '50', 'empty' => false, 'options' => array( '1' => '1', '10' => '10', '50' => '50', '100' => '100', '500' => '500', '1000' => '1000' ) ),
				),
			),
			'inquiry' => array(
				'label'  => __( 'E-mail and privacy', 'wbw-trade-in-valuation-estimator' ),
				'fields' => WBWTV_Kit::mail_fields( __( 'Thank you. We received your request and will send you our official valuation.', 'wbw-trade-in-valuation-estimator' ) ),
			),
		);
	}

	/* ------------------------------------------------------------ the estimate */

	/** The best rule for a model, or null. */
	private static function rule( $v ) {
		$best  = null;
		$score = -1;
		$same  = static function ( $a, $b ) {
			return mb_strtolower( trim( preg_replace( '/[\s-]+/u', ' ', (string) $a ) ) ) === mb_strtolower( trim( preg_replace( '/[\s-]+/u', ' ', (string) $b ) ) );
		};
		foreach ( array_keys( WBWTV_Kit::posts( self::MODEL ) ) as $id ) {
			$r = WBWTV_Records::all( $id );
			if ( ! $same( $r['make'], $v['make'] ) || ! $same( $r['model'], $v['model'] ) || ( $r['trim'] && ! $same( $r['trim'], $v['trim'] ) ) || ( $r['from'] && $v['year'] < $r['from'] ) || ( $r['to'] && $v['year'] > $r['to'] ) ) {
				continue;
			}
			$n = ( $r['trim'] ? 4 : 0 ) + ( $r['from'] ? 1 : 0 ) + ( $r['to'] ? 1 : 0 );
			if ( $n > $score ) {
				$best  = $r;
				$score = $n;
			}
		}
		return $best;
	}

	/** The estimate for clean values: array( low, high, steps ), or null when the rules say nothing about this vehicle. */
	public static function estimate( $v ) {
		$v += array_fill_keys( array( 'make', 'model', 'trim', 'year', 'mileage', 'category', 'condition', 'accident', 'transmission', 'fuel' ), '' );
		if ( '' === $v['year'] || '' === $v['mileage'] || '' === $v['condition'] ) {
			return null;
		}
		$rule = self::rule( $v );
		$cat  = $rule ? (int) $rule['category'] : (int) $v['category'];
		$cat  = $cat && self::CATEGORY === get_post_type( $cat ) && 'publish' === get_post_status( $cat ) ? $cat : 0;
		$new  = $rule ? $rule['new'] : ( $cat ? WBWTV_Records::get( $cat, 'new' ) : '' );
		if ( ! $cat || (float) $new <= 0 ) {
			return null;
		}
		$c     = WBWTV_Records::all( $cat );
		$age   = max( 0, (int) substr( WBWTV_Kit::today(), 0, 4 ) - (int) $v['year'] );
		$first = (float) $c['first'] / 100;
		// In the year of the model, half of the first year is over on average.
		$left  = $age ? ( 1 - $first ) * pow( 1 - (float) $c['yearly'] / 100, $age - 1 ) : 1 - $first / 2;
		$left  = max( $left, (float) $c['floor'] / 100 );
		$value = (float) $new * $left;
		$steps = array(
			( $rule ? __( 'Price when new, from the model rule', 'wbw-trade-in-valuation-estimator' ) : __( 'Price when new, from the category', 'wbw-trade-in-valuation-estimator' ) ) . ': ' . WBWTV_Kit::money( $new ),
			/* translators: 1: number of years, 2: name of a category, 3: amount */
			sprintf( __( 'Age %1$s, category %2$s: %3$s', 'wbw-trade-in-valuation-estimator' ), number_format_i18n( $age ), WBWTV_Kit::name( $cat ), WBWTV_Kit::money( $value ) ),
		);
		$usual = (float) WBWTV_Kit::opt( 'usual' ) * max( 0.5, $age );
		$most  = (float) WBWTV_Kit::opt( 'most' );
		$parts = array( __( 'Mileage', 'wbw-trade-in-valuation-estimator' ) => max( -$most, min( $most, ( $usual - (float) $v['mileage'] ) / 1000 * (float) WBWTV_Kit::opt( 'per' ) ) ) );
		$names = array( 'condition' => __( 'Condition', 'wbw-trade-in-valuation-estimator' ), 'accident' => __( 'Accident', 'wbw-trade-in-valuation-estimator' ), 'transmission' => __( 'Transmission', 'wbw-trade-in-valuation-estimator' ), 'fuel' => __( 'Fuel type', 'wbw-trade-in-valuation-estimator' ) );
		foreach ( $names as $key => $label ) {
			if ( '' !== (string) $v[ $key ] && 'none' !== $v[ $key ] ) {
				$parts[ $label ] = (float) WBWTV_Kit::opt( $key . '_' . $v[ $key ] );
			}
		}
		$parts[ __( 'Costs and profit', 'wbw-trade-in-valuation-estimator' ) ] = - (float) WBWTV_Kit::opt( 'margin' );
		foreach ( $parts as $label => $p ) {
			if ( abs( $p ) >= 0.005 ) {
				$value  *= max( 0, 1 + $p / 100 );
				$steps[] = $label . ' ' . ( $p > 0 ? '+' : '−' ) . number_format_i18n( abs( $p ), abs( $p - round( $p ) ) < 0.005 ? 0 : 1 ) . '%: ' . WBWTV_Kit::money( $value );
			}
		}
		$round = max( 1, (int) WBWTV_Kit::opt( 'round' ) );
		$range = (float) WBWTV_Kit::opt( 'range' ) / 100;
		$low   = max( 0, round( $value * ( 1 - $range ) / $round ) * $round );
		$high  = max( $low, round( $value * ( 1 + $range ) / $round ) * $round );
		return $high > 0 ? array( $low, $high, implode( "\n", $steps ) ) : null;
	}

	private static function span( $low, $high ) {
		return (float) $low === (float) $high ? WBWTV_Kit::money( $low ) : WBWTV_Kit::money( $low ) . ' – ' . WBWTV_Kit::money( $high );
	}

	private static function notice() {
		$text = trim( (string) WBWTV_Kit::opt( 'notice' ) );
		return '' !== $text ? $text : __( 'This is an automatic estimate from our own rules. It is not a live market price and not an offer. You get our official value after we have checked your vehicle.', 'wbw-trade-in-valuation-estimator' );
	}

	/** What the customer sees: the range, always with the word estimate. */
	private static function result( $e ) {
		if ( ! $e ) {
			return '<p class="wbwtv-say">' . esc_html__( 'We cannot estimate this vehicle automatically. Send us the details and we will value it for you.', 'wbw-trade-in-valuation-estimator' ) . '</p>';
		}
		return '<div class="wbwtv-big"><p>' . esc_html__( 'Preliminary estimate', 'wbw-trade-in-valuation-estimator' ) . '</p><strong>' . esc_html( self::span( $e[0], $e[1] ) ) . '</strong></div><p class="wbwtv-note">' . esc_html( self::notice() ) . '</p>';
	}

	/** Cleans the vehicle fields. Wrong values become empty. */
	private static function car( $raw ) {
		$out = array();
		foreach ( self::car_fields() as $key => $f ) {
			$v           = WBWTV_Kit::clean( $f, isset( $raw[ $key ] ) ? $raw[ $key ] : '' );
			$out[ $key ] = is_wp_error( $v ) ? '' : $v;
		}
		return $out;
	}

	/** The estimate while the customer types. Nothing is stored. */
	public static function ajax() {
		nocache_headers();
		$raw = isset( $_GET['car'] ) && is_array( $_GET['car'] ) ? map_deep( wp_unslash( $_GET['car'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading only.
		wp_send_json( WBWTV_Kit::opt( 'show' ) ? array( 'ok' => true, 'html' => self::result( self::estimate( self::car( $raw ) ) ) ) : array( 'ok' => false ) );
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_trade_in_valuation' => array(
				'title'    => __( 'WBW Trade-In Valuation', 'wbw-trade-in-valuation-estimator' ),
				'about'    => __( 'Customers describe their vehicle, see an estimate and ask for your valuation.', 'wbw-trade-in-valuation-estimator' ),
				'icon'     => 'update',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_trade_in_valuation title="Trade in your car"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-trade-in-valuation-estimator' ), __( 'Type none to hide it.', 'wbw-trade-in-valuation-estimator' ) ),
				),
			),
		);
	}

	public static function forms() {
		$car                    = self::car_fields();
		$car['make']['heading'] = __( 'Your vehicle', 'wbw-trade-in-valuation-estimator' );
		$kinds                  = WBWTV_Kit::posts( self::CATEGORY );
		if ( $kinds ) {
			$car['category']['required'] = true;
			$car['category']['options']  = $kinds;
			$car['category']['empty']    = __( 'Choose…', 'wbw-trade-in-valuation-estimator' );
		} else {
			unset( $car['category'] );
		}
		foreach ( array_keys( $car ) as $key ) {
			$car[ $key ]['data'] = $key;
		}
		$more = array( 'details' => array( 'type' => 'area', 'label' => __( 'More details', 'wbw-trade-in-valuation-estimator' ), 'max' => 3000, 'rows' => 3, 'help' => __( 'For example equipment, service history or known faults.', 'wbw-trade-in-valuation-estimator' ) ) );
		if ( WBWTV_Kit::opt( 'photos' ) ) {
			$more['photos'] = array( 'type' => 'file', 'label' => __( 'Photos', 'wbw-trade-in-valuation-estimator' ), 'many' => 6, 'mb' => 5, 'types' => array( 'jpg', 'jpeg', 'png', 'webp' ), 'help' => __( 'Up to 6 photos, 5 MB each: JPG, PNG or WEBP.', 'wbw-trade-in-valuation-estimator' ) );
		}
		$person                    = WBWTV_Forms::person();
		$person['name']['heading'] = __( 'Ask for our official valuation', 'wbw-trade-in-valuation-estimator' );
		return array(
			'value' => array(
				'button' => __( 'Request official valuation', 'wbw-trade-in-valuation-estimator' ),
				'fields' => $car + $more + $person,
				'call'   => array( __CLASS__, 'receive' ),
			),
		);
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '' );
		$tip  = WBWTV_Kit::posts( self::CATEGORY ) ? '' : WBWTV_Kit::hint( __( 'Add vehicle categories under Trade-Ins, so that the form can show an estimate.', 'wbw-trade-in-valuation-estimator' ) );
		$text = (string) WBWTV_Kit::opt( 'intro' );
		$out  = $tip . WBWTV_Kit::open( 'wbwtv-trade' ) . WBWTV_Kit::title( $atts['title'], WBWTV_Kit::opt( 'title' ) ) . ( '' === $text ? '' : '<p>' . nl2br( esc_html( $text ) ) . '</p>' );
		$box  = '';
		if ( ! $tip && WBWTV_Kit::opt( 'show' ) ) {
			$box = '<div class="wbwtv-worth" aria-live="polite" data-wait="' . esc_attr__( 'Fill in year, mileage, kind of vehicle and condition to see an estimate.', 'wbw-trade-in-valuation-estimator' ) . '"><p class="wbwtv-say">' . esc_html__( 'You see the estimate after you send the form.', 'wbw-trade-in-valuation-estimator' ) . '</p></div>';
		}
		return $out . WBWTV_Forms::render( 'value', array(), array(), array( 'after' => $box, 'more' => WBWTV_Kit::whatsapp( __( 'Hello, I would like to trade in my vehicle.', 'wbw-trade-in-valuation-estimator' ) ) ) ) . WBWTV_Kit::close();
	}

	/** Stores a request with the estimate of this moment. */
	public static function receive( $v ) {
		$e  = self::estimate( $v );
		$id = WBWTV_Records::add( self::REQUEST, array( 'status' => 'new', 'low' => $e ? (string) $e[0] : '', 'high' => $e ? (string) $e[1] : '', 'steps' => $e ? $e[2] : '' ) + $v );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwtv', __( 'Your request could not be saved. Please call us.', 'wbw-trade-in-valuation-estimator' ) );
		}
		$show = (bool) WBWTV_Kit::opt( 'show' );
		$name = WBWTV_Kit::name( $id );
		$rows = WBWTV_Records::rows( $id, array_merge( array_keys( self::car_fields() ), array( 'details' ) ) );
		$team = $rows + ( $e ? array( __( 'Preliminary estimate', 'wbw-trade-in-valuation-estimator' ) => self::span( $e[0], $e[1] ) ) : array() ) + ( empty( $v['photos'] ) ? array() : array( __( 'Photos', 'wbw-trade-in-valuation-estimator' ) => number_format_i18n( count( $v['photos'] ) ) ) ) + WBWTV_Records::rows( $id, array( 'name', 'email', 'phone' ) );
		/* translators: %s: vehicle */
		WBWTV_Forms::announce( $id, sprintf( __( 'Trade-in: %s', 'wbw-trade-in-valuation-estimator' ), $name ), $team, $v['email'] );
		if ( WBWTV_Kit::opt( 'send_copy' ) ) {
			/* translators: %s: vehicle */
			WBWTV_Kit::mail( $v['email'], sprintf( __( 'Your trade-in request: %s', 'wbw-trade-in-valuation-estimator' ), $name ), WBWTV_Kit::opt( 'thanks' ) . "\n\n" . WBWTV_Kit::lines( $rows ) . ( $show && $e ? "\n" . __( 'Preliminary estimate', 'wbw-trade-in-valuation-estimator' ) . ': ' . self::span( $e[0], $e[1] ) . "\n" . self::notice() . "\n" : '' ) . "\n{site}\n{url}\n" );
		}
		return array( 'message' => WBWTV_Kit::opt( 'thanks' ), 'html' => ( $show ? self::result( $e ) : '' ) . WBWTV_Kit::facts( $rows, 'is-box' ) );
	}

	/* ------------------------------------------------------------ dashboard */

	public static function saved( $id, $type, $v ) {
		if ( self::REQUEST !== $type ) {
			return '';
		}
		$say = array();
		if ( ! empty( $v['again'] ) ) {
			WBWTV_Records::set( $id, 'again', 0 );
			$e          = self::estimate( $v );
			$v['low']   = $e ? (string) $e[0] : '';
			$v['high']  = $e ? (string) $e[1] : '';
			WBWTV_Records::set( $id, 'low', $v['low'] );
			WBWTV_Records::set( $id, 'high', $v['high'] );
			WBWTV_Records::set( $id, 'steps', $e ? $e[2] : '' );
			/* translators: %s: price range */
			$say[] = $e ? sprintf( __( 'New estimate: %s.', 'wbw-trade-in-valuation-estimator' ), self::span( $e[0], $e[1] ) ) : __( 'No estimate: year, mileage, condition or a category with a price is missing.', 'wbw-trade-in-valuation-estimator' );
		}
		if ( ! empty( $v['take'] ) ) {
			WBWTV_Records::set( $id, 'take', 0 );
			if ( '' !== $v['low'] && '' !== $v['high'] ) {
				$v['price'] = (string) round( ( (float) $v['low'] + (float) $v['high'] ) / 2, 2 );
				WBWTV_Records::set( $id, 'price', $v['price'] );
				/* translators: %s: price */
				$say[] = sprintf( __( 'Your official value is now %s.', 'wbw-trade-in-valuation-estimator' ), WBWTV_Kit::money( $v['price'] ) );
			} else {
				$say[] = __( 'There is no estimate to use. Enter your own value.', 'wbw-trade-in-valuation-estimator' );
			}
		}
		$rows = array( __( 'Vehicle', 'wbw-trade-in-valuation-estimator' ) => WBWTV_Kit::name( $id ) ) + WBWTV_Records::rows( $id, array( 'mileage', 'price', 'valid' ) );
		/* translators: %s: vehicle */
		$say[] = WBWTV_Forms::answer( $id, $v, sprintf( __( 'Our valuation: %s', 'wbw-trade-in-valuation-estimator' ), WBWTV_Kit::name( $id ) ), $rows );
		return implode( ' ', array_filter( $say ) );
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Add vehicle categories', 'wbw-trade-in-valuation-estimator' ), __( 'Trade-Ins → Vehicle categories: a usual price when new, and how much value is lost each year.', 'wbw-trade-in-valuation-estimator' ) ),
			array( __( 'Check the valuation rules', 'wbw-trade-in-valuation-estimator' ), __( 'On the Valuation rules tab: mileage, condition, accidents, your costs and the range. The numbers at the start are only examples.', 'wbw-trade-in-valuation-estimator' ) ),
			array( __( 'Add model rules (optional)', 'wbw-trade-in-valuation-estimator' ), __( 'Trade-Ins → Model rules: the price when new of the models you see most. Or fill in the CSV template under Import / Export.', 'wbw-trade-in-valuation-estimator' ) ),
			array( __( 'Add the form to a page', 'wbw-trade-in-valuation-estimator' ), __( 'Add the “WBW Trade-In Valuation” block or the shortcode.', 'wbw-trade-in-valuation-estimator' ) ),
			array( __( 'Send your official value', 'wbw-trade-in-valuation-estimator' ), __( 'Open the request. Approve the estimate or enter your own value, write an answer, tick “E-mail this answer” and save.', 'wbw-trade-in-valuation-estimator' ) ),
		);
	}
}
