<?php
/**
 * Trade-in requests, and the estimate from the rules of the dealer.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const REQUEST  = 'wbwqq_request';
	const CATEGORY = 'wbwqq_category';
	const MODEL    = 'wbwqq_model';

	public static function init() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . 'wbwqq_value', array( __CLASS__, 'ajax' ) );
		}
	}

	public static function menu() {
		return __( 'Trade-Ins', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-update';
	}

	public static function about() {
		return __( 'Trade-in requests with a first estimate from your own rules.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#047857', __( 'Deal Green', 'wbw-qq-slug' ) );
	}

	/* ------------------------------------------------------------ entries */

	private static function lists() {
		return array(
			'condition'    => array(
				'excellent' => __( 'Excellent: like new, no repairs needed', 'wbw-qq-slug' ),
				'good'      => __( 'Good: small signs of use', 'wbw-qq-slug' ),
				'fair'      => __( 'Fair: visible wear or small repairs needed', 'wbw-qq-slug' ),
				'poor'      => __( 'Poor: larger repairs needed', 'wbw-qq-slug' ),
			),
			'accident'     => array(
				'none'  => __( 'No accident', 'wbw-qq-slug' ),
				'minor' => __( 'Small accident, repaired', 'wbw-qq-slug' ),
				'major' => __( 'Serious accident', 'wbw-qq-slug' ),
			),
			'transmission' => array(
				'automatic' => __( 'Automatic', 'wbw-qq-slug' ),
				'manual'    => __( 'Manual', 'wbw-qq-slug' ),
			),
			'fuel'         => array(
				'petrol'   => __( 'Petrol', 'wbw-qq-slug' ),
				'diesel'   => __( 'Diesel', 'wbw-qq-slug' ),
				'hybrid'   => __( 'Hybrid', 'wbw-qq-slug' ),
				'electric' => __( 'Electric', 'wbw-qq-slug' ),
				'other'    => __( 'Other', 'wbw-qq-slug' ),
			),
		);
	}

	/** The fields about the vehicle, for the form and for the stored request. */
	private static function car_fields() {
		$l   = self::lists();
		$out = array(
			'make'         => array( 'type' => 'text', 'label' => __( 'Make', 'wbw-qq-slug' ), 'required' => true, 'max' => 60 ),
			'model'        => array( 'type' => 'text', 'label' => __( 'Model', 'wbw-qq-slug' ), 'required' => true, 'max' => 60 ),
			'year'         => array( 'type' => 'year', 'label' => __( 'Year', 'wbw-qq-slug' ), 'required' => true ),
			'trim'         => array( 'type' => 'text', 'label' => __( 'Trim', 'wbw-qq-slug' ), 'max' => 60 ),
			'mileage'      => array( 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-qq-slug' ), 'unit' => WBWQQ_Kit::opt( 'distance' ), 'max' => 9999999, 'required' => true ),
			'category'     => array( 'type' => 'post', 'post_type' => self::CATEGORY, 'label' => __( 'Kind of vehicle', 'wbw-qq-slug' ) ),
			'condition'    => array( 'type' => 'choice', 'label' => __( 'Condition', 'wbw-qq-slug' ), 'required' => true, 'options' => $l['condition'] ),
			'accident'     => array( 'type' => 'choice', 'label' => __( 'Accident history (optional)', 'wbw-qq-slug' ), 'options' => $l['accident'], 'empty' => __( 'I would rather not say', 'wbw-qq-slug' ) ),
			'transmission' => array( 'type' => 'choice', 'label' => __( 'Transmission', 'wbw-qq-slug' ), 'options' => $l['transmission'] ),
			'fuel'         => array( 'type' => 'choice', 'label' => __( 'Fuel type', 'wbw-qq-slug' ), 'options' => $l['fuel'] ),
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
			'details' => array( 'type' => 'area', 'label' => __( 'More details', 'wbw-qq-slug' ), 'max' => 3000 ),
			'photos'  => array( 'type' => 'file', 'label' => __( 'Photos', 'wbw-qq-slug' ), 'many' => 6 ),
		) as $key => $f ) {
			$car[ $key ] = array( 'group' => 'car' ) + $f;
		}
		$car['year']['column']    = true;
		$car['mileage']['column'] = true;
		$car['category']['filter'] = true;
		unset( $car['mileage']['required'], $car['condition']['required'] );
		$types = array(
			self::REQUEST  => array(
				'one'    => __( 'Trade-in request', 'wbw-qq-slug' ),
				'many'   => __( 'Trade-in requests', 'wbw-qq-slug' ),
				'title'  => array( 'year', 'make', 'model', 'trim' ),
				'csv'    => 'export',
				'groups' => array(
					'answer' => __( 'Your valuation', 'wbw-qq-slug' ),
					'guess'  => __( 'Automatic estimate', 'wbw-qq-slug' ),
					'car'    => __( 'Vehicle', 'wbw-qq-slug' ),
					'person' => __( 'Customer', 'wbw-qq-slug' ),
				),
				'fields' => array(
					'status' => array( 'group' => 'answer', 'type' => 'choice', 'label' => __( 'Status', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'options' => array( 'new' => __( 'New', 'wbw-qq-slug' ), 'working' => __( 'Being checked', 'wbw-qq-slug' ), 'answered' => __( 'Valuation sent', 'wbw-qq-slug' ), 'won' => __( 'Traded in', 'wbw-qq-slug' ), 'lost' => __( 'Closed', 'wbw-qq-slug' ) ) ),
					'price'  => array( 'group' => 'answer', 'type' => 'money', 'label' => __( 'Your official value', 'wbw-qq-slug' ), 'column' => __( 'Official value', 'wbw-qq-slug' ) ),
					'take'   => array( 'group' => 'answer', 'type' => 'check', 'label' => __( 'Approve the estimate', 'wbw-qq-slug' ), 'text' => __( 'Use the middle of the automatic estimate as my official value', 'wbw-qq-slug' ) ),
					'valid'  => array( 'group' => 'answer', 'type' => 'date', 'label' => __( 'Valid until', 'wbw-qq-slug' ) ),
				) + WBWQQ_Forms::answer_fields() + array(
					'note'  => array( 'group' => 'answer', 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-qq-slug' ), 'help' => __( 'The customer does not see them.', 'wbw-qq-slug' ) ),
					'low'   => array( 'group' => 'guess', 'type' => 'money', 'label' => __( 'Estimate from', 'wbw-qq-slug' ), 'column' => true ),
					'high'  => array( 'group' => 'guess', 'type' => 'money', 'label' => __( 'Estimate to', 'wbw-qq-slug' ), 'column' => true ),
					'again' => array( 'group' => 'guess', 'type' => 'check', 'label' => __( 'Work it out again', 'wbw-qq-slug' ), 'text' => __( 'Use the details below and today’s rules when I save', 'wbw-qq-slug' ) ),
					'steps' => array( 'group' => 'guess', 'type' => 'area', 'label' => __( 'How it was worked out', 'wbw-qq-slug' ), 'rows' => 9, 'help' => __( 'Only for you.', 'wbw-qq-slug' ) ),
				) + $car + array(
					'name'  => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 100, 'column' => __( 'Customer', 'wbw-qq-slug' ) ),
					'email' => array( 'group' => 'person', 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ) ),
					'phone' => array( 'group' => 'person', 'type' => 'tel', 'label' => __( 'Phone', 'wbw-qq-slug' ) ),
				),
			),
			self::CATEGORY => array(
				'one'    => __( 'Vehicle category', 'wbw-qq-slug' ),
				'many'   => __( 'Vehicle categories', 'wbw-qq-slug' ),
				'title'  => array( 'kind' ),
				'csv'    => 'both',
				'intro'  => __( 'For example: Small car, SUV, Pickup. The percentages say how fast such a vehicle loses its value.', 'wbw-qq-slug' ),
				'fields' => array(
					'kind'   => array( 'type' => 'text', 'label' => __( 'Name of the category', 'wbw-qq-slug' ), 'required' => true, 'max' => 80 ),
					'new'    => array( 'type' => 'money', 'label' => __( 'Usual price when new', 'wbw-qq-slug' ), 'column' => true, 'help' => __( 'Used when there is no rule for the model. Empty: then no estimate is shown.', 'wbw-qq-slug' ) ),
					'first'  => array( 'type' => 'number', 'label' => __( 'Loss in the first year', 'wbw-qq-slug' ), 'unit' => '%', 'default' => '20', 'required' => true, 'max' => 90, 'column' => __( 'First year', 'wbw-qq-slug' ) ),
					'yearly' => array( 'type' => 'number', 'label' => __( 'Loss in each later year', 'wbw-qq-slug' ), 'unit' => '%', 'default' => '12', 'required' => true, 'max' => 90, 'column' => __( 'Later years', 'wbw-qq-slug' ), 'help' => __( 'Of the value at the start of that year.', 'wbw-qq-slug' ) ),
					'floor'  => array( 'type' => 'number', 'label' => __( 'Age takes it no lower than', 'wbw-qq-slug' ), 'unit' => __( '% of the new price', 'wbw-qq-slug' ), 'default' => '8', 'max' => 100 ),
				),
			),
			self::MODEL    => array(
				'one'    => __( 'Model rule', 'wbw-qq-slug' ),
				'many'   => __( 'Model rules', 'wbw-qq-slug' ),
				'title'  => array( 'make', 'model', 'trim', 'from' ),
				'csv'    => 'both',
				'intro'  => __( 'Optional. The price when new of a model you know. It is used instead of the price of the category. The rule with the most details wins.', 'wbw-qq-slug' ),
				'fields' => array(
					'make'     => array( 'type' => 'text', 'label' => __( 'Make', 'wbw-qq-slug' ), 'required' => true, 'max' => 60, 'suggest' => true, 'filter' => true ),
					'model'    => array( 'type' => 'text', 'label' => __( 'Model', 'wbw-qq-slug' ), 'required' => true, 'max' => 60 ),
					'trim'     => array( 'type' => 'text', 'label' => __( 'Trim', 'wbw-qq-slug' ), 'max' => 60, 'help' => __( 'Empty: every trim.', 'wbw-qq-slug' ) ),
					'from'     => array( 'type' => 'year', 'label' => __( 'From year', 'wbw-qq-slug' ), 'column' => true ),
					'to'       => array( 'type' => 'year', 'label' => __( 'To year', 'wbw-qq-slug' ), 'column' => true ),
					'new'      => array( 'type' => 'money', 'label' => __( 'Price when new', 'wbw-qq-slug' ), 'required' => true, 'column' => true ),
					'category' => array( 'type' => 'post', 'post_type' => self::CATEGORY, 'label' => __( 'Vehicle category', 'wbw-qq-slug' ), 'required' => true, 'column' => true, 'filter' => true, 'help' => __( 'For the loss of value.', 'wbw-qq-slug' ) ),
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
			$rules[ 'condition_' . $key ] = $percent( __( 'Condition', 'wbw-qq-slug' ) . ': ' . $short( $l['condition'][ $key ] ), $n, 'excellent' === $key ? __( 'Added to the value, or taken off with a minus.', 'wbw-qq-slug' ) : '' );
		}
		$rules['accident_minor'] = $percent( $l['accident']['minor'], -8 );
		$rules['accident_major'] = $percent( $l['accident']['major'], -30 );
		foreach ( array( 'transmission', 'fuel' ) as $group ) {
			foreach ( $l[ $group ] as $key => $label ) {
				$rules[ $group . '_' . $key ] = $percent( ( 'fuel' === $group ? __( 'Fuel type', 'wbw-qq-slug' ) : __( 'Transmission', 'wbw-qq-slug' ) ) . ': ' . $label, 0 );
			}
		}
		return array(
			'general' => array(
				'label'  => __( 'Form', 'wbw-qq-slug' ),
				'fields' => array(
					'title'  => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'What is your vehicle worth?', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'intro'  => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-qq-slug' ), 'default' => '' ),
					'show'   => array( 'type' => 'check', 'label' => __( 'Estimate', 'wbw-qq-slug' ), 'text' => __( 'Show the automatic estimate to customers', 'wbw-qq-slug' ), 'default' => 1, 'help' => __( 'Without it, only you see the estimate.', 'wbw-qq-slug' ) ),
					'photos' => array( 'type' => 'check', 'label' => __( 'Photos', 'wbw-qq-slug' ), 'text' => __( 'Customers can add up to 6 photos', 'wbw-qq-slug' ), 'default' => 1 ),
					'notice' => array( 'type' => 'area', 'label' => __( 'Notice under the estimate', 'wbw-qq-slug' ), 'default' => __( 'This is an automatic estimate from our own rules. It is not a live market price and not an offer. You get our official value after we have checked your vehicle.', 'wbw-qq-slug' ), 'max' => 1000, 'help' => __( 'When you empty it, this standard text is used.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Kit::currency_fields() + array( 'distance' => WBWQQ_Kit::distance_field() ),
			),
			'rules'   => array(
				'label'  => __( 'Valuation rules', 'wbw-qq-slug' ),
				'intro'  => __( 'The estimate starts with the price when new, takes off the loss of value for the age (see Vehicle categories), and then uses these rules. The numbers are examples: enter your own.', 'wbw-qq-slug' ),
				'fields' => array(
					'usual'  => array( 'type' => 'whole', 'label' => __( 'Usual distance in one year', 'wbw-qq-slug' ), 'default' => 15000, 'min' => 0, 'max' => 200000 ),
					'per'    => array( 'type' => 'number', 'label' => __( 'For each 1,000 more or less', 'wbw-qq-slug' ), 'unit' => '%', 'default' => '0.4', 'min' => 0, 'max' => 20 ),
					'most'   => array( 'type' => 'number', 'label' => __( 'Mileage changes the value by at most', 'wbw-qq-slug' ), 'unit' => '%', 'default' => 25, 'min' => 0, 'max' => 90 ),
				) + $rules + array(
					'margin' => array( 'type' => 'number', 'label' => __( 'Taken off for your costs and profit', 'wbw-qq-slug' ), 'unit' => '%', 'default' => 10, 'min' => 0, 'max' => 90 ),
					'range'  => array( 'type' => 'number', 'label' => __( 'Range below and above', 'wbw-qq-slug' ), 'unit' => '%', 'default' => 8, 'min' => 0, 'max' => 50 ),
					'round'  => array( 'type' => 'choice', 'label' => __( 'Round to', 'wbw-qq-slug' ), 'default' => '50', 'empty' => false, 'options' => array( '1' => '1', '10' => '10', '50' => '50', '100' => '100', '500' => '500', '1000' => '1000' ) ),
				),
			),
			'inquiry' => array(
				'label'  => __( 'E-mail and privacy', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::mail_fields( __( 'Thank you. We received your request and will send you our official valuation.', 'wbw-qq-slug' ) ),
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
		foreach ( array_keys( WBWQQ_Kit::posts( self::MODEL ) ) as $id ) {
			$r = WBWQQ_Records::all( $id );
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
		$new  = $rule ? $rule['new'] : ( $cat ? WBWQQ_Records::get( $cat, 'new' ) : '' );
		if ( ! $cat || (float) $new <= 0 ) {
			return null;
		}
		$c     = WBWQQ_Records::all( $cat );
		$age   = max( 0, (int) substr( WBWQQ_Kit::today(), 0, 4 ) - (int) $v['year'] );
		$first = (float) $c['first'] / 100;
		// In the year of the model, half of the first year is over on average.
		$left  = $age ? ( 1 - $first ) * pow( 1 - (float) $c['yearly'] / 100, $age - 1 ) : 1 - $first / 2;
		$left  = max( $left, (float) $c['floor'] / 100 );
		$value = (float) $new * $left;
		$steps = array(
			( $rule ? __( 'Price when new, from the model rule', 'wbw-qq-slug' ) : __( 'Price when new, from the category', 'wbw-qq-slug' ) ) . ': ' . WBWQQ_Kit::money( $new ),
			/* translators: 1: number of years, 2: name of a category, 3: amount */
			sprintf( __( 'Age %1$s, category %2$s: %3$s', 'wbw-qq-slug' ), number_format_i18n( $age ), WBWQQ_Kit::name( $cat ), WBWQQ_Kit::money( $value ) ),
		);
		$usual = (float) WBWQQ_Kit::opt( 'usual' ) * max( 0.5, $age );
		$most  = (float) WBWQQ_Kit::opt( 'most' );
		$parts = array( __( 'Mileage', 'wbw-qq-slug' ) => max( -$most, min( $most, ( $usual - (float) $v['mileage'] ) / 1000 * (float) WBWQQ_Kit::opt( 'per' ) ) ) );
		$names = array( 'condition' => __( 'Condition', 'wbw-qq-slug' ), 'accident' => __( 'Accident', 'wbw-qq-slug' ), 'transmission' => __( 'Transmission', 'wbw-qq-slug' ), 'fuel' => __( 'Fuel type', 'wbw-qq-slug' ) );
		foreach ( $names as $key => $label ) {
			if ( '' !== (string) $v[ $key ] && 'none' !== $v[ $key ] ) {
				$parts[ $label ] = (float) WBWQQ_Kit::opt( $key . '_' . $v[ $key ] );
			}
		}
		$parts[ __( 'Costs and profit', 'wbw-qq-slug' ) ] = - (float) WBWQQ_Kit::opt( 'margin' );
		foreach ( $parts as $label => $p ) {
			if ( abs( $p ) >= 0.005 ) {
				$value  *= max( 0, 1 + $p / 100 );
				$steps[] = $label . ' ' . ( $p > 0 ? '+' : '−' ) . number_format_i18n( abs( $p ), abs( $p - round( $p ) ) < 0.005 ? 0 : 1 ) . '%: ' . WBWQQ_Kit::money( $value );
			}
		}
		$round = max( 1, (int) WBWQQ_Kit::opt( 'round' ) );
		$range = (float) WBWQQ_Kit::opt( 'range' ) / 100;
		$low   = max( 0, round( $value * ( 1 - $range ) / $round ) * $round );
		$high  = max( $low, round( $value * ( 1 + $range ) / $round ) * $round );
		return $high > 0 ? array( $low, $high, implode( "\n", $steps ) ) : null;
	}

	private static function span( $low, $high ) {
		return (float) $low === (float) $high ? WBWQQ_Kit::money( $low ) : WBWQQ_Kit::money( $low ) . ' – ' . WBWQQ_Kit::money( $high );
	}

	private static function notice() {
		$text = trim( (string) WBWQQ_Kit::opt( 'notice' ) );
		return '' !== $text ? $text : __( 'This is an automatic estimate from our own rules. It is not a live market price and not an offer. You get our official value after we have checked your vehicle.', 'wbw-qq-slug' );
	}

	/** What the customer sees: the range, always with the word estimate. */
	private static function result( $e ) {
		if ( ! $e ) {
			return '<p class="wbwqq-say">' . esc_html__( 'We cannot estimate this vehicle automatically. Send us the details and we will value it for you.', 'wbw-qq-slug' ) . '</p>';
		}
		return '<div class="wbwqq-big"><p>' . esc_html__( 'Preliminary estimate', 'wbw-qq-slug' ) . '</p><strong>' . esc_html( self::span( $e[0], $e[1] ) ) . '</strong></div><p class="wbwqq-note">' . esc_html( self::notice() ) . '</p>';
	}

	/** Cleans the vehicle fields. Wrong values become empty. */
	private static function car( $raw ) {
		$out = array();
		foreach ( self::car_fields() as $key => $f ) {
			$v           = WBWQQ_Kit::clean( $f, isset( $raw[ $key ] ) ? $raw[ $key ] : '' );
			$out[ $key ] = is_wp_error( $v ) ? '' : $v;
		}
		return $out;
	}

	/** The estimate while the customer types. Nothing is stored. */
	public static function ajax() {
		nocache_headers();
		$raw = isset( $_GET['car'] ) && is_array( $_GET['car'] ) ? map_deep( wp_unslash( $_GET['car'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading only.
		wp_send_json( WBWQQ_Kit::opt( 'show' ) ? array( 'ok' => true, 'html' => self::result( self::estimate( self::car( $raw ) ) ) ) : array( 'ok' => false ) );
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_trade_in_valuation' => array(
				'title'    => __( 'WBW Trade-In Valuation', 'wbw-qq-slug' ),
				'about'    => __( 'Customers describe their vehicle, see an estimate and ask for your valuation.', 'wbw-qq-slug' ),
				'icon'     => 'update',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_trade_in_valuation title="Trade in your car"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	public static function forms() {
		$car                    = self::car_fields();
		$car['make']['heading'] = __( 'Your vehicle', 'wbw-qq-slug' );
		$kinds                  = WBWQQ_Kit::posts( self::CATEGORY );
		if ( $kinds ) {
			$car['category']['required'] = true;
			$car['category']['options']  = $kinds;
			$car['category']['empty']    = __( 'Choose…', 'wbw-qq-slug' );
		} else {
			unset( $car['category'] );
		}
		foreach ( array_keys( $car ) as $key ) {
			$car[ $key ]['data'] = $key;
		}
		$more = array( 'details' => array( 'type' => 'area', 'label' => __( 'More details', 'wbw-qq-slug' ), 'max' => 3000, 'rows' => 3, 'help' => __( 'For example equipment, service history or known faults.', 'wbw-qq-slug' ) ) );
		if ( WBWQQ_Kit::opt( 'photos' ) ) {
			$more['photos'] = array( 'type' => 'file', 'label' => __( 'Photos', 'wbw-qq-slug' ), 'many' => 6, 'mb' => 5, 'types' => array( 'jpg', 'jpeg', 'png', 'webp' ), 'help' => __( 'Up to 6 photos, 5 MB each: JPG, PNG or WEBP.', 'wbw-qq-slug' ) );
		}
		$person                    = WBWQQ_Forms::person();
		$person['name']['heading'] = __( 'Ask for our official valuation', 'wbw-qq-slug' );
		return array(
			'value' => array(
				'button' => __( 'Request official valuation', 'wbw-qq-slug' ),
				'fields' => $car + $more + $person,
				'call'   => array( __CLASS__, 'receive' ),
			),
		);
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '' );
		$tip  = WBWQQ_Kit::posts( self::CATEGORY ) ? '' : WBWQQ_Kit::hint( __( 'Add vehicle categories under Trade-Ins, so that the form can show an estimate.', 'wbw-qq-slug' ) );
		$text = (string) WBWQQ_Kit::opt( 'intro' );
		$out  = $tip . WBWQQ_Kit::open( 'wbwqq-trade' ) . WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::opt( 'title' ) ) . ( '' === $text ? '' : '<p>' . nl2br( esc_html( $text ) ) . '</p>' );
		$box  = '';
		if ( ! $tip && WBWQQ_Kit::opt( 'show' ) ) {
			$box = '<div class="wbwqq-worth" aria-live="polite" data-wait="' . esc_attr__( 'Fill in year, mileage, kind of vehicle and condition to see an estimate.', 'wbw-qq-slug' ) . '"><p class="wbwqq-say">' . esc_html__( 'You see the estimate after you send the form.', 'wbw-qq-slug' ) . '</p></div>';
		}
		return $out . WBWQQ_Forms::render( 'value', array(), array(), array( 'after' => $box, 'more' => WBWQQ_Kit::whatsapp( __( 'Hello, I would like to trade in my vehicle.', 'wbw-qq-slug' ) ) ) ) . WBWQQ_Kit::close();
	}

	/** Stores a request with the estimate of this moment. */
	public static function receive( $v ) {
		$e  = self::estimate( $v );
		$id = WBWQQ_Records::add( self::REQUEST, array( 'status' => 'new', 'low' => $e ? (string) $e[0] : '', 'high' => $e ? (string) $e[1] : '', 'steps' => $e ? $e[2] : '' ) + $v );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwqq', __( 'Your request could not be saved. Please call us.', 'wbw-qq-slug' ) );
		}
		$show = (bool) WBWQQ_Kit::opt( 'show' );
		$name = WBWQQ_Kit::name( $id );
		$rows = WBWQQ_Records::rows( $id, array_merge( array_keys( self::car_fields() ), array( 'details' ) ) );
		$team = $rows + ( $e ? array( __( 'Preliminary estimate', 'wbw-qq-slug' ) => self::span( $e[0], $e[1] ) ) : array() ) + ( empty( $v['photos'] ) ? array() : array( __( 'Photos', 'wbw-qq-slug' ) => number_format_i18n( count( $v['photos'] ) ) ) ) + WBWQQ_Records::rows( $id, array( 'name', 'email', 'phone' ) );
		/* translators: %s: vehicle */
		WBWQQ_Forms::announce( $id, sprintf( __( 'Trade-in: %s', 'wbw-qq-slug' ), $name ), $team, $v['email'] );
		if ( WBWQQ_Kit::opt( 'send_copy' ) ) {
			/* translators: %s: vehicle */
			WBWQQ_Kit::mail( $v['email'], sprintf( __( 'Your trade-in request: %s', 'wbw-qq-slug' ), $name ), WBWQQ_Kit::opt( 'thanks' ) . "\n\n" . WBWQQ_Kit::lines( $rows ) . ( $show && $e ? "\n" . __( 'Preliminary estimate', 'wbw-qq-slug' ) . ': ' . self::span( $e[0], $e[1] ) . "\n" . self::notice() . "\n" : '' ) . "\n{site}\n{url}\n" );
		}
		return array( 'message' => WBWQQ_Kit::opt( 'thanks' ), 'html' => ( $show ? self::result( $e ) : '' ) . WBWQQ_Kit::facts( $rows, 'is-box' ) );
	}

	/* ------------------------------------------------------------ dashboard */

	public static function saved( $id, $type, $v ) {
		if ( self::REQUEST !== $type ) {
			return '';
		}
		$say = array();
		if ( ! empty( $v['again'] ) ) {
			WBWQQ_Records::set( $id, 'again', 0 );
			$e          = self::estimate( $v );
			$v['low']   = $e ? (string) $e[0] : '';
			$v['high']  = $e ? (string) $e[1] : '';
			WBWQQ_Records::set( $id, 'low', $v['low'] );
			WBWQQ_Records::set( $id, 'high', $v['high'] );
			WBWQQ_Records::set( $id, 'steps', $e ? $e[2] : '' );
			/* translators: %s: price range */
			$say[] = $e ? sprintf( __( 'New estimate: %s.', 'wbw-qq-slug' ), self::span( $e[0], $e[1] ) ) : __( 'No estimate: year, mileage, condition or a category with a price is missing.', 'wbw-qq-slug' );
		}
		if ( ! empty( $v['take'] ) ) {
			WBWQQ_Records::set( $id, 'take', 0 );
			if ( '' !== $v['low'] && '' !== $v['high'] ) {
				$v['price'] = (string) round( ( (float) $v['low'] + (float) $v['high'] ) / 2, 2 );
				WBWQQ_Records::set( $id, 'price', $v['price'] );
				/* translators: %s: price */
				$say[] = sprintf( __( 'Your official value is now %s.', 'wbw-qq-slug' ), WBWQQ_Kit::money( $v['price'] ) );
			} else {
				$say[] = __( 'There is no estimate to use. Enter your own value.', 'wbw-qq-slug' );
			}
		}
		$rows = array( __( 'Vehicle', 'wbw-qq-slug' ) => WBWQQ_Kit::name( $id ) ) + WBWQQ_Records::rows( $id, array( 'mileage', 'price', 'valid' ) );
		/* translators: %s: vehicle */
		$say[] = WBWQQ_Forms::answer( $id, $v, sprintf( __( 'Our valuation: %s', 'wbw-qq-slug' ), WBWQQ_Kit::name( $id ) ), $rows );
		return implode( ' ', array_filter( $say ) );
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Add vehicle categories', 'wbw-qq-slug' ), __( 'Trade-Ins → Vehicle categories: a usual price when new, and how much value is lost each year.', 'wbw-qq-slug' ) ),
			array( __( 'Check the valuation rules', 'wbw-qq-slug' ), __( 'On the Valuation rules tab: mileage, condition, accidents, your costs and the range. The numbers at the start are only examples.', 'wbw-qq-slug' ) ),
			array( __( 'Add model rules (optional)', 'wbw-qq-slug' ), __( 'Trade-Ins → Model rules: the price when new of the models you see most. Or fill in the CSV template under Import / Export.', 'wbw-qq-slug' ) ),
			array( __( 'Add the form to a page', 'wbw-qq-slug' ), __( 'Add the “WBW Trade-In Valuation” block or the shortcode.', 'wbw-qq-slug' ) ),
			array( __( 'Send your official value', 'wbw-qq-slug' ), __( 'Open the request. Approve the estimate or enter your own value, write an answer, tick “E-mail this answer” and save.', 'wbw-qq-slug' ) ),
		);
	}
}
