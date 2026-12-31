<?php
/**
 * Repairs with price ranges, the estimator on the page and requests for a quotation.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const SERVICE = 'wbwqq_service';
	const INQUIRY = 'wbwqq_inquiry';

	public static function menu() {
		return __( 'Repair Estimator', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-admin-tools';
	}

	public static function about() {
		return __( 'Your repairs with price ranges, and customers who ask for a quotation.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#c2410c', __( 'Garage Orange', 'wbw-qq-slug' ) );
	}

	/** The vehicle types from the settings: key => name, percent. */
	private static function vehicles() {
		static $out = null;
		if ( null === $out ) {
			$out = array();
			foreach ( explode( "\n", WBWQQ_Kit::raw( 'vehicles', self::usual_vehicles() ) ) as $line ) {
				$part = array_map( 'trim', explode( '|', $line ) );
				$key  = sanitize_title( $part[0] );
				if ( '' !== $key && ! isset( $out[ $key ] ) ) {
					$n           = isset( $part[1] ) ? WBWQQ_Kit::number( $part[1] ) : null;
					$out[ $key ] = array( $part[0], null === $n || $n <= 0 || $n > 1000 ? 100.0 : $n );
				}
			}
		}
		return $out;
	}

	private static function usual_vehicles() {
		return implode( "\n", array( __( 'Small car', 'wbw-qq-slug' ) . ' | 100', __( 'Medium or large car', 'wbw-qq-slug' ) . ' | 100', __( 'SUV or van', 'wbw-qq-slug' ) . ' | 100', __( 'Pickup or light truck', 'wbw-qq-slug' ) . ' | 100', __( 'Electric car', 'wbw-qq-slug' ) . ' | 100' ) );
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$vehicles = array();
		foreach ( self::vehicles() as $key => $v ) {
			$vehicles[ $key ] = $v[0];
		}
		$types = array(
			self::SERVICE => array(
				'one'    => __( 'Repair service', 'wbw-qq-slug' ),
				'many'   => __( 'Repair services', 'wbw-qq-slug' ),
				'title'  => array( 'service' ),
				'csv'    => 'both',
				'intro'  => __( 'Enter usual prices of your garage. Customers see a range from labour with the lowest parts price to labour with the highest.', 'wbw-qq-slug' ),
				'fields' => array(
					'service'   => array( 'type' => 'text', 'label' => __( 'Service name', 'wbw-qq-slug' ), 'required' => true, 'max' => 120 ),
					'category'  => array( 'type' => 'text', 'label' => __( 'Category', 'wbw-qq-slug' ), 'required' => true, 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true, 'help' => __( 'For example Brakes, Engine or Tires.', 'wbw-qq-slug' ) ),
					'labour'    => array( 'type' => 'money', 'label' => __( 'Labour cost', 'wbw-qq-slug' ), 'required' => true, 'column' => true ),
					'parts_min' => array( 'type' => 'money', 'label' => __( 'Parts from', 'wbw-qq-slug' ), 'column' => true ),
					'parts_max' => array( 'type' => 'money', 'label' => __( 'Parts to', 'wbw-qq-slug' ), 'column' => true ),
					'hours'     => array( 'type' => 'number', 'label' => __( 'Working time', 'wbw-qq-slug' ), 'unit' => __( 'hours', 'wbw-qq-slug' ), 'max' => 1000, 'column' => __( 'Hours', 'wbw-qq-slug' ) ),
					'about'     => array( 'type' => 'area', 'label' => __( 'Description', 'wbw-qq-slug' ), 'rows' => 3, 'max' => 600 ),
					'only'      => array( 'type' => 'checks', 'label' => __( 'Only for these vehicles', 'wbw-qq-slug' ), 'options' => $vehicles, 'help' => __( 'None ticked: for all vehicles.', 'wbw-qq-slug' ) ),
				),
			),
			self::INQUIRY => array(
				'one'    => __( 'Quotation request', 'wbw-qq-slug' ),
				'many'   => __( 'Quotation requests', 'wbw-qq-slug' ),
				'title'  => array( 'name', 'car' ),
				'glue'   => ' – ',
				'add'    => false,
				'csv'    => 'export',
				'groups' => array(
					'answer' => __( 'Your quotation', 'wbw-qq-slug' ),
					'asked'  => __( 'Request', 'wbw-qq-slug' ),
					'person' => __( 'Customer', 'wbw-qq-slug' ),
				),
				'fields' => array(
					'status' => array( 'group' => 'answer', 'type' => 'choice', 'label' => __( 'Status', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'options' => array( 'new' => __( 'New', 'wbw-qq-slug' ), 'working' => __( 'Being checked', 'wbw-qq-slug' ), 'answered' => __( 'Quotation sent', 'wbw-qq-slug' ), 'won' => __( 'Accepted', 'wbw-qq-slug' ), 'lost' => __( 'Closed', 'wbw-qq-slug' ) ) ),
					'price'  => array( 'group' => 'answer', 'type' => 'money', 'label' => __( 'Your quoted price', 'wbw-qq-slug' ), 'column' => __( 'Quoted', 'wbw-qq-slug' ) ),
					'valid'  => array( 'group' => 'answer', 'type' => 'date', 'label' => __( 'Quotation valid until', 'wbw-qq-slug' ) ),
				) + WBWQQ_Forms::answer_fields() + array(
					'note'     => array( 'group' => 'answer', 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-qq-slug' ), 'help' => __( 'The customer does not see them.', 'wbw-qq-slug' ) ),
					'vehicle'  => array( 'group' => 'asked', 'type' => 'text', 'label' => __( 'Vehicle type', 'wbw-qq-slug' ) ),
					'car'      => array( 'group' => 'asked', 'type' => 'text', 'label' => __( 'Make, model and year', 'wbw-qq-slug' ), 'max' => 120 ),
					'low'      => array( 'group' => 'asked', 'type' => 'money', 'label' => __( 'Estimate from', 'wbw-qq-slug' ) ),
					'high'     => array( 'group' => 'asked', 'type' => 'money', 'label' => __( 'Estimate to', 'wbw-qq-slug' ), 'column' => __( 'Estimate to', 'wbw-qq-slug' ) ),
					'services' => array( 'group' => 'asked', 'type' => 'area', 'label' => __( 'Services', 'wbw-qq-slug' ), 'max' => 20000, 'rows' => 6 ),
					'message'  => array( 'group' => 'asked', 'type' => 'area', 'label' => __( 'More information', 'wbw-qq-slug' ) ),
					'name'     => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true ),
					'email'    => array( 'group' => 'person', 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ), 'required' => true ),
					'phone'    => array( 'group' => 'person', 'type' => 'tel', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'column' => true ),
				),
			),
		);
		return $types;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'Estimator', 'wbw-qq-slug' ),
				'fields' => array(
					'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'What will my repair cost?', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'note'     => array( 'type' => 'area', 'label' => __( 'Your own note', 'wbw-qq-slug' ), 'default' => '', 'help' => __( 'The line that this is a preliminary estimate and not a quotation is always shown.', 'wbw-qq-slug' ) ),
					'vehicles' => array( 'type' => 'lines', 'label' => __( 'Vehicle types', 'wbw-qq-slug' ), 'rows' => 6, 'default' => self::usual_vehicles(), 'help' => __( 'One on each line, with a percentage of your usual prices: SUV or van | 120 makes prices 20% higher. 100 changes nothing.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Kit::currency_fields() + array(
					'adjust'   => array( 'type' => 'number', 'label' => __( 'Change all prices by', 'wbw-qq-slug' ), 'unit' => '%', 'min' => -90, 'max' => 500, 'default' => '0', 'help' => __( 'For example 5 when your prices went up by 5%. Your services keep their own numbers.', 'wbw-qq-slug' ) ),
					'tax'      => array( 'type' => 'number', 'label' => __( 'Tax added', 'wbw-qq-slug' ), 'unit' => '%', 'min' => 0, 'max' => 100, 'default' => '0', 'help' => __( '0 when your prices include tax.', 'wbw-qq-slug' ) ),
				),
			),
			'inquiry' => array(
				'label'  => __( 'Quotation requests', 'wbw-qq-slug' ),
				'fields' => array(
					'form' => array( 'type' => 'check', 'label' => __( 'Form', 'wbw-qq-slug' ), 'text' => __( 'Customers can ask for an official quotation', 'wbw-qq-slug' ), 'default' => 1 ),
				) + WBWQQ_Kit::mail_fields( __( 'Thank you. We will check your request and send you an official quotation.', 'wbw-qq-slug' ) ),
			),
		);
	}

	/* ------------------------------------------------------------ the sums */

	/** All services: id => values with the price change applied. */
	private static function services( $category = '' ) {
		$k   = 1 + (float) WBWQQ_Kit::opt( 'adjust' ) / 100;
		$out = array();
		foreach ( get_posts( array( 'post_type' => self::SERVICE, 'post_status' => 'publish', 'numberposts' => 1000, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$v = WBWQQ_Records::all( $p->ID );
			if ( '' !== $category && 0 !== strcasecmp( $category, $v['category'] ) ) {
				continue;
			}
			$low            = (float) $v['parts_min'];
			$high           = '' === $v['parts_max'] ? $low : max( $low, (float) $v['parts_max'] );
			$out[ $p->ID ] = array(
				'name'     => WBWQQ_Kit::name( $p->ID ),
				'category' => $v['category'],
				'labour'   => (float) $v['labour'] * $k,
				'low'      => $low * $k,
				'high'     => $high * $k,
				'hours'    => (float) $v['hours'],
				'about'    => $v['about'],
				'only'     => array_values( array_intersect( (array) ( $v['only'] ? $v['only'] : array() ), array_map( 'strval', array_keys( self::vehicles() ) ) ) ),
			);
		}
		return $out;
	}

	/** The same sums as in assets/app.js. */
	private static function estimate( $vehicle, $ids ) {
		$k    = self::vehicles()[ $vehicle ][1] / 100;
		$out  = array( 'rows' => array(), 'low' => 0, 'high' => 0, 'hours' => 0 );
		$all  = self::services();
		foreach ( $ids as $id ) {
			if ( ! isset( $all[ $id ] ) || ( $all[ $id ]['only'] && ! in_array( (string) $vehicle, $all[ $id ]['only'], true ) ) ) {
				continue;
			}
			$s              = $all[ $id ];
			$row            = array( 'name' => $s['name'], 'labour' => $s['labour'] * $k, 'low' => $s['low'] * $k, 'high' => $s['high'] * $k, 'hours' => $s['hours'] );
			$out['rows'][]  = $row;
			$out['low']    += $row['labour'] + $row['low'];
			$out['high']   += $row['labour'] + $row['high'];
			$out['hours']  += $row['hours'];
		}
		$tax         = 1 + (float) WBWQQ_Kit::opt( 'tax' ) / 100;
		$out['tax']  = array( $out['low'] * ( $tax - 1 ), $out['high'] * ( $tax - 1 ) );
		$out['low'] *= $tax;
		$out['high'] *= $tax;
		return $out;
	}

	private static function span( $low, $high ) {
		$a = WBWQQ_Kit::money( $low );
		$b = WBWQQ_Kit::money( $high );
		return $a === $b ? $a : $a . ' – ' . $b;
	}

	private static function warning() {
		return __( 'This is a preliminary estimate, not a confirmed quotation. The price can change after we have seen the vehicle.', 'wbw-qq-slug' );
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_repair_cost_estimator' => array(
				'title'    => __( 'WBW Repair Cost Estimator', 'wbw-qq-slug' ),
				'about'    => __( 'Customers choose repairs and see a price range.', 'wbw-qq-slug' ),
				'icon'     => 'admin-tools',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_repair_cost_estimator category="Brakes" form="no"]' ),
				'atts'     => array(
					'title'    => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'category' => array( __( 'Only this category', 'wbw-qq-slug' ), '' ),
					'form'     => array( __( 'Ask for a quotation', 'wbw-qq-slug' ), '', array( 'yes' => __( 'Yes', 'wbw-qq-slug' ), 'no' => __( 'No', 'wbw-qq-slug' ) ) ),
				),
			),
		);
	}

	public static function forms() {
		return array(
			'quote' => array(
				'button' => __( 'Ask for an official quotation', 'wbw-qq-slug' ),
				'fields' => array(
					'car'     => array( 'type' => 'text', 'label' => __( 'Make, model and year', 'wbw-qq-slug' ), 'required' => true, 'max' => 120, 'wide' => true, 'heading' => __( 'Get an official quotation', 'wbw-qq-slug' ) ),
					'message' => array( 'type' => 'area', 'label' => __( 'More information', 'wbw-qq-slug' ), 'max' => 3000, 'help' => __( 'For example noises, warning lights or when it started.', 'wbw-qq-slug' ) ),
				) + WBWQQ_Forms::person(),
				'check'  => array( __CLASS__, 'check' ),
				'call'   => array( __CLASS__, 'inquire' ),
			),
		);
	}

	/** What was chosen: vehicle type and services. */
	private static function chosen( $raw ) {
		$vehicle = isset( $raw['vehicle'] ) && is_string( $raw['vehicle'] ) ? sanitize_title( $raw['vehicle'] ) : '';
		$ids     = isset( $raw['s'] ) && is_array( $raw['s'] ) ? array_slice( array_unique( array_map( 'absint', array_filter( $raw['s'], 'is_scalar' ) ) ), 0, 100 ) : array();
		return array( isset( self::vehicles()[ $vehicle ] ) ? $vehicle : (string) key( self::vehicles() ), $ids );
	}

	public static function check( $v, $raw ) {
		list( $vehicle, $ids ) = self::chosen( $raw );
		return self::estimate( $vehicle, $ids )['rows'] ? array() : array( 'services' => __( 'Choose at least one service.', 'wbw-qq-slug' ) );
	}

	/** Vehicle type, category and services. */
	private static function picker( $services, $one, $wrong, $vehicle, $ids ) {
		$out  = '<div class="wbwqq-cols"><div class="wbwqq-choose"><div class="wbwqq-grid">';
		$list = array();
		foreach ( self::vehicles() as $key => $v ) {
			$list[ $key ] = $v[0];
		}
		$out .= WBWQQ_Kit::field( 'vehicle', array( 'type' => 'choice', 'label' => __( 'Vehicle type', 'wbw-qq-slug' ), 'options' => $list, 'empty' => false ), $vehicle );
		$cats = array();
		foreach ( $services as $id => $s ) {
			$cats[ $s['category'] ][ $id ] = $s;
		}
		uksort( $cats, 'strnatcasecmp' );
		if ( count( $cats ) > 1 && ! $one ) {
			$id   = wp_unique_id( 'wbwqq-cat-' );
			$out .= '<div class="wbwqq-f"><label for="' . $id . '">' . esc_html__( 'Repair category', 'wbw-qq-slug' ) . '</label><select id="' . $id . '" data-cat autocomplete="off"><option value="">' . esc_html__( 'All categories', 'wbw-qq-slug' ) . '</option>';
			foreach ( array_keys( $cats ) as $c ) {
				$out .= '<option value="' . esc_attr( $c ) . '">' . esc_html( $c ) . '</option>';
			}
			$out .= '</select></div>';
		}
		$out .= '</div><div data-field="services" class="wbwqq-services">';
		foreach ( $cats as $c => $group ) {
			$out .= '<fieldset class="wbwqq-set" data-in="' . esc_attr( $c ) . '"><legend>' . esc_html( $c ) . '</legend>';
			foreach ( $group as $id => $s ) {
				$out .= '<div class="wbwqq-service" data-only="' . esc_attr( implode( ' ', $s['only'] ) ) . '"><label class="wbwqq-tick"><input type="checkbox" name="wbwqq[s][]" value="' . (int) $id . '"' . checked( in_array( $id, $ids, true ), true, false ) . '> <span><strong>' . esc_html( $s['name'] ) . '</strong>' . ( '' !== $s['about'] ? '<br><small>' . nl2br( esc_html( $s['about'] ) ) . '</small>' : '' ) . '</span></label></div>';
			}
			$out .= '</fieldset>';
		}
		$out .= '<p class="wbwqq-err"' . ( $wrong ? '' : ' hidden' ) . '>' . esc_html( $wrong ) . '</p></div></div>';
		return $out . '<div class="wbwqq-result"><div data-out><p class="wbwqq-say">' . esc_html__( 'Choose your repairs. The estimate is shown here, or after you send the form.', 'wbw-qq-slug' ) . '</p></div><p class="wbwqq-sr" role="status"></p><p class="wbwqq-say is-warn"><strong>' . esc_html__( 'Preliminary estimate', 'wbw-qq-slug' ) . '</strong><br>' . esc_html( self::warning() ) . '</p><p class="wbwqq-noprint">' . WBWQQ_Kit::print_button( __( 'Print estimate', 'wbw-qq-slug' ) ) . '</p></div></div>';
	}

	public static function show( $atts ) {
		$atts     = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'category' => '', 'form' => '' );
		$services = self::services( trim( $atts['category'] ) );
		if ( ! $services ) {
			return WBWQQ_Kit::hint( __( 'The repair cost estimator appears here when you have added repair services under Repair Estimator.', 'wbw-qq-slug' ) );
		}
		$data = array();
		foreach ( $services as $id => $s ) {
			$data[ $id ] = array( 'n' => $s['name'], 'l' => round( $s['labour'], 4 ), 'a' => round( $s['low'], 4 ), 'b' => round( $s['high'], 4 ), 'h' => $s['hours'] );
		}
		$k = array();
		foreach ( self::vehicles() as $key => $v ) {
			$k[ $key ] = $v[1] / 100;
		}
		$back                  = WBWQQ_Forms::back( 'quote' );
		list( $vehicle, $ids ) = self::chosen( $back ? $back['values'] : array() );
		$picker                = self::picker( $services, '' !== trim( $atts['category'] ), $back && isset( $back['wrong']['services'] ) ? $back['wrong']['services'] : '', $vehicle, $ids );
		$out                   = WBWQQ_Kit::open( 'wbwqq-est', array( 'est' => array( 's' => $data, 'k' => $k, 'tax' => (float) WBWQQ_Kit::opt( 'tax' ) ) ) ) . WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::opt( 'title' ) );
		$form                  = WBWQQ_Kit::yes( $atts['form'], (bool) WBWQQ_Kit::opt( 'form' ) ) && WBWQQ_Kit::opt( 'form' );
		$out                  .= $form ? WBWQQ_Forms::render( 'quote', array(), array(), array( 'before' => $picker, 'more' => WBWQQ_Kit::whatsapp( __( 'Hello, I would like a quotation for a repair.', 'wbw-qq-slug' ) ) ) ) : $picker;
		$note                  = (string) WBWQQ_Kit::opt( 'note' );
		return $out . ( '' !== $note ? '<p class="wbwqq-note">' . esc_html( $note ) . '</p>' : '' ) . WBWQQ_Kit::close();
	}

	public static function inquire( $v, $raw ) {
		if ( ! WBWQQ_Kit::opt( 'form' ) ) {
			return new WP_Error( 'wbwqq', __( 'Please call us for a quotation.', 'wbw-qq-slug' ) );
		}
		list( $vehicle, $ids ) = self::chosen( $raw );
		$e                     = self::estimate( $vehicle, $ids );
		$lines                 = array();
		$rows                  = array();
		foreach ( $e['rows'] as $r ) {
			$lines[] = $r['name'] . ': ' . self::span( $r['labour'] + $r['low'], $r['labour'] + $r['high'] );
			$rows[]  = array( $r['name'], WBWQQ_Kit::money( $r['labour'] ), self::span( $r['low'], $r['high'] ), self::span( $r['labour'] + $r['low'], $r['labour'] + $r['high'] ) );
		}
		$id = WBWQQ_Records::add( self::INQUIRY, array( 'status' => 'new', 'vehicle' => self::vehicles()[ $vehicle ][0], 'services' => implode( "\n", $lines ), 'low' => (string) round( $e['low'], 2 ), 'high' => (string) round( $e['high'], 2 ) ) + $v );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwqq', __( 'Your request could not be saved. Please call us.', 'wbw-qq-slug' ) );
		}
		$total = self::span( $e['low'], $e['high'] );
		$info  = WBWQQ_Records::rows( $id, array( 'car', 'vehicle' ) ) + array( __( 'Services', 'wbw-qq-slug' ) => "\n" . implode( "\n", $lines ), __( 'Preliminary estimate', 'wbw-qq-slug' ) => $total ) + WBWQQ_Records::rows( $id, array( 'message', 'name', 'email', 'phone' ) );
		/* translators: %s: vehicle */
		WBWQQ_Forms::announce( $id, sprintf( __( 'Quotation request: %s', 'wbw-qq-slug' ), $v['car'] ), $info, $v['email'], __( 'Your repair request', 'wbw-qq-slug' ), WBWQQ_Kit::opt( 'thanks' ) . "\n\n" . self::warning() );
		$tax = (float) WBWQQ_Kit::opt( 'tax' );
		if ( $tax > 0 ) {
			$rows[] = array( __( 'Tax', 'wbw-qq-slug' ), '', '', self::span( $e['tax'][0], $e['tax'][1] ) );
		}
		$table = WBWQQ_Kit::table( array( __( 'Service', 'wbw-qq-slug' ), __( 'Labour', 'wbw-qq-slug' ), __( 'Parts', 'wbw-qq-slug' ), __( 'Together', 'wbw-qq-slug' ) ), $rows, __( 'Preliminary estimate', 'wbw-qq-slug' ), array( __( 'Total', 'wbw-qq-slug' ), '', '', $total ) );
		return array( 'message' => WBWQQ_Kit::opt( 'thanks' ), 'html' => $table . '<p class="wbwqq-note">' . esc_html( self::warning() ) . '</p>' );
	}

	/** Sends the quotation when the box is ticked. */
	public static function saved( $id, $type, $v ) {
		if ( self::INQUIRY === $type ) {
			/* translators: %s: vehicle */
			return WBWQQ_Forms::answer( $id, $v, sprintf( __( 'Your quotation: %s', 'wbw-qq-slug' ), $v['car'] ), WBWQQ_Records::rows( $id, array( 'car', 'services', 'price', 'valid' ) ) );
		}
		if ( '' !== $v['parts_max'] && (float) $v['parts_max'] < (float) $v['parts_min'] ) {
			return __( '“Parts to” is lower than “Parts from”, so the lower number is used for both.', 'wbw-qq-slug' );
		}
		return '';
	}

	public static function js_text() {
		return array(
			'choose'  => __( 'Choose at least one service to see the estimate.', 'wbw-qq-slug' ),
			'total'   => __( 'Estimated cost', 'wbw-qq-slug' ),
			'service' => __( 'Service', 'wbw-qq-slug' ),
			'labour'  => __( 'Labour', 'wbw-qq-slug' ),
			'parts'   => __( 'Parts', 'wbw-qq-slug' ),
			'both'    => __( 'Together', 'wbw-qq-slug' ),
			'tax'     => __( 'Tax', 'wbw-qq-slug' ),
			/* translators: {hours} is replaced by a number */
			'hours'   => __( 'Working time about {hours} hours', 'wbw-qq-slug' ),
		);
	}

	public static function preview() {
		$out = self::show( array() );
		return $out ? $out : WBWQQ_Kit::hint( __( 'Add a repair service first.', 'wbw-qq-slug' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set currency and vehicle types', 'wbw-qq-slug' ), __( 'On the Estimator tab. A percentage for each vehicle type makes prices higher or lower.', 'wbw-qq-slug' ) ),
			array( __( 'Add your services', 'wbw-qq-slug' ), __( 'Repair Estimator → Add: Repair service. Or fill in the CSV template under Import / Export.', 'wbw-qq-slug' ) ),
			array( __( 'Add the estimator', 'wbw-qq-slug' ), __( 'Add the “WBW Repair Cost Estimator” block or the shortcode to a page.', 'wbw-qq-slug' ) ),
			array( __( 'Send an official quotation', 'wbw-qq-slug' ), __( 'Open the request, enter your price and your answer, tick “E-mail this answer” and save.', 'wbw-qq-slug' ) ),
			array( __( 'Update prices', 'wbw-qq-slug' ), __( 'Change one service, or all prices at once with “Change all prices by”.', 'wbw-qq-slug' ) ),
		);
	}
}
