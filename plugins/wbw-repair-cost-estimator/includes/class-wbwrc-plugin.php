<?php
/**
 * Repairs with price ranges, the estimator on the page and requests for a quotation.
 *
 * @package WBWRC
 */

defined( 'ABSPATH' ) || exit;

class WBWRC_Plugin {

	const SERVICE = 'wbwrc_service';
	const INQUIRY = 'wbwrc_inquiry';

	public static function menu() {
		return __( 'Repair Estimator', 'wbw-repair-cost-estimator' );
	}

	public static function icon() {
		return 'dashicons-admin-tools';
	}

	public static function about() {
		return __( 'Your repairs with price ranges, and customers who ask for a quotation.', 'wbw-repair-cost-estimator' );
	}

	public static function colours() {
		return array( '#c2410c', __( 'Garage Orange', 'wbw-repair-cost-estimator' ) );
	}

	/** The vehicle types from the settings: key => name, percent. */
	private static function vehicles() {
		static $out = null;
		if ( null === $out ) {
			$out = array();
			foreach ( explode( "\n", WBWRC_Kit::raw( 'vehicles', self::usual_vehicles() ) ) as $line ) {
				$part = array_map( 'trim', explode( '|', $line ) );
				$key  = sanitize_title( $part[0] );
				if ( '' !== $key && ! isset( $out[ $key ] ) ) {
					$n           = isset( $part[1] ) ? WBWRC_Kit::number( $part[1] ) : null;
					$out[ $key ] = array( $part[0], null === $n || $n <= 0 || $n > 1000 ? 100.0 : $n );
				}
			}
		}
		return $out;
	}

	private static function usual_vehicles() {
		return implode( "\n", array( __( 'Small car', 'wbw-repair-cost-estimator' ) . ' | 100', __( 'Medium or large car', 'wbw-repair-cost-estimator' ) . ' | 100', __( 'SUV or van', 'wbw-repair-cost-estimator' ) . ' | 100', __( 'Pickup or light truck', 'wbw-repair-cost-estimator' ) . ' | 100', __( 'Electric car', 'wbw-repair-cost-estimator' ) . ' | 100' ) );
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
				'one'    => __( 'Repair service', 'wbw-repair-cost-estimator' ),
				'many'   => __( 'Repair services', 'wbw-repair-cost-estimator' ),
				'title'  => array( 'service' ),
				'csv'    => 'both',
				'intro'  => __( 'Enter usual prices of your garage. Customers see a range from labour with the lowest parts price to labour with the highest.', 'wbw-repair-cost-estimator' ),
				'fields' => array(
					'service'   => array( 'type' => 'text', 'label' => __( 'Service name', 'wbw-repair-cost-estimator' ), 'required' => true, 'max' => 120 ),
					'category'  => array( 'type' => 'text', 'label' => __( 'Category', 'wbw-repair-cost-estimator' ), 'required' => true, 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true, 'help' => __( 'For example Brakes, Engine or Tires.', 'wbw-repair-cost-estimator' ) ),
					'labour'    => array( 'type' => 'money', 'label' => __( 'Labour cost', 'wbw-repair-cost-estimator' ), 'required' => true, 'column' => true ),
					'parts_min' => array( 'type' => 'money', 'label' => __( 'Parts from', 'wbw-repair-cost-estimator' ), 'column' => true ),
					'parts_max' => array( 'type' => 'money', 'label' => __( 'Parts to', 'wbw-repair-cost-estimator' ), 'column' => true ),
					'hours'     => array( 'type' => 'number', 'label' => __( 'Working time', 'wbw-repair-cost-estimator' ), 'unit' => __( 'hours', 'wbw-repair-cost-estimator' ), 'max' => 1000, 'column' => __( 'Hours', 'wbw-repair-cost-estimator' ) ),
					'about'     => array( 'type' => 'area', 'label' => __( 'Description', 'wbw-repair-cost-estimator' ), 'rows' => 3, 'max' => 600 ),
					'only'      => array( 'type' => 'checks', 'label' => __( 'Only for these vehicles', 'wbw-repair-cost-estimator' ), 'options' => $vehicles, 'help' => __( 'None ticked: for all vehicles.', 'wbw-repair-cost-estimator' ) ),
				),
			),
			self::INQUIRY => array(
				'one'    => __( 'Quotation request', 'wbw-repair-cost-estimator' ),
				'many'   => __( 'Quotation requests', 'wbw-repair-cost-estimator' ),
				'title'  => array( 'name', 'car' ),
				'glue'   => ' – ',
				'add'    => false,
				'csv'    => 'export',
				'groups' => array(
					'answer' => __( 'Your quotation', 'wbw-repair-cost-estimator' ),
					'asked'  => __( 'Request', 'wbw-repair-cost-estimator' ),
					'person' => __( 'Customer', 'wbw-repair-cost-estimator' ),
				),
				'fields' => array(
					'status' => array( 'group' => 'answer', 'type' => 'choice', 'label' => __( 'Status', 'wbw-repair-cost-estimator' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'options' => array( 'new' => __( 'New', 'wbw-repair-cost-estimator' ), 'working' => __( 'Being checked', 'wbw-repair-cost-estimator' ), 'answered' => __( 'Quotation sent', 'wbw-repair-cost-estimator' ), 'won' => __( 'Accepted', 'wbw-repair-cost-estimator' ), 'lost' => __( 'Closed', 'wbw-repair-cost-estimator' ) ) ),
					'price'  => array( 'group' => 'answer', 'type' => 'money', 'label' => __( 'Your quoted price', 'wbw-repair-cost-estimator' ), 'column' => __( 'Quoted', 'wbw-repair-cost-estimator' ) ),
					'valid'  => array( 'group' => 'answer', 'type' => 'date', 'label' => __( 'Quotation valid until', 'wbw-repair-cost-estimator' ) ),
				) + WBWRC_Forms::answer_fields() + array(
					'note'     => array( 'group' => 'answer', 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-repair-cost-estimator' ), 'help' => __( 'The customer does not see them.', 'wbw-repair-cost-estimator' ) ),
					'vehicle'  => array( 'group' => 'asked', 'type' => 'text', 'label' => __( 'Vehicle type', 'wbw-repair-cost-estimator' ) ),
					'car'      => array( 'group' => 'asked', 'type' => 'text', 'label' => __( 'Make, model and year', 'wbw-repair-cost-estimator' ), 'max' => 120 ),
					'low'      => array( 'group' => 'asked', 'type' => 'money', 'label' => __( 'Estimate from', 'wbw-repair-cost-estimator' ) ),
					'high'     => array( 'group' => 'asked', 'type' => 'money', 'label' => __( 'Estimate to', 'wbw-repair-cost-estimator' ), 'column' => __( 'Estimate to', 'wbw-repair-cost-estimator' ) ),
					'services' => array( 'group' => 'asked', 'type' => 'area', 'label' => __( 'Services', 'wbw-repair-cost-estimator' ), 'max' => 20000, 'rows' => 6 ),
					'message'  => array( 'group' => 'asked', 'type' => 'area', 'label' => __( 'More information', 'wbw-repair-cost-estimator' ) ),
					'name'     => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Name', 'wbw-repair-cost-estimator' ), 'required' => true ),
					'email'    => array( 'group' => 'person', 'type' => 'email', 'label' => __( 'E-mail', 'wbw-repair-cost-estimator' ), 'required' => true ),
					'phone'    => array( 'group' => 'person', 'type' => 'tel', 'label' => __( 'Phone', 'wbw-repair-cost-estimator' ), 'column' => true ),
				),
			),
		);
		return $types;
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'Estimator', 'wbw-repair-cost-estimator' ),
				'fields' => array(
					'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-repair-cost-estimator' ), 'default' => __( 'What will my repair cost?', 'wbw-repair-cost-estimator' ), 'help' => __( 'Leave empty to hide it.', 'wbw-repair-cost-estimator' ) ),
					'note'     => array( 'type' => 'area', 'label' => __( 'Your own note', 'wbw-repair-cost-estimator' ), 'default' => '', 'help' => __( 'The line that this is a preliminary estimate and not a quotation is always shown.', 'wbw-repair-cost-estimator' ) ),
					'vehicles' => array( 'type' => 'lines', 'label' => __( 'Vehicle types', 'wbw-repair-cost-estimator' ), 'rows' => 6, 'default' => self::usual_vehicles(), 'help' => __( 'One on each line, with a percentage of your usual prices: SUV or van | 120 makes prices 20% higher. 100 changes nothing.', 'wbw-repair-cost-estimator' ) ),
				) + WBWRC_Kit::currency_fields() + array(
					'adjust'   => array( 'type' => 'number', 'label' => __( 'Change all prices by', 'wbw-repair-cost-estimator' ), 'unit' => '%', 'min' => -90, 'max' => 500, 'default' => '0', 'help' => __( 'For example 5 when your prices went up by 5%. Your services keep their own numbers.', 'wbw-repair-cost-estimator' ) ),
					'tax'      => array( 'type' => 'number', 'label' => __( 'Tax added', 'wbw-repair-cost-estimator' ), 'unit' => '%', 'min' => 0, 'max' => 100, 'default' => '0', 'help' => __( '0 when your prices include tax.', 'wbw-repair-cost-estimator' ) ),
				),
			),
			'inquiry' => array(
				'label'  => __( 'Quotation requests', 'wbw-repair-cost-estimator' ),
				'fields' => array(
					'form' => array( 'type' => 'check', 'label' => __( 'Form', 'wbw-repair-cost-estimator' ), 'text' => __( 'Customers can ask for an official quotation', 'wbw-repair-cost-estimator' ), 'default' => 1 ),
				) + WBWRC_Kit::mail_fields( __( 'Thank you. We will check your request and send you an official quotation.', 'wbw-repair-cost-estimator' ) ),
			),
		);
	}

	/* ------------------------------------------------------------ the sums */

	/** All services: id => values with the price change applied. */
	private static function services( $category = '' ) {
		$k   = 1 + (float) WBWRC_Kit::opt( 'adjust' ) / 100;
		$out = array();
		foreach ( get_posts( array( 'post_type' => self::SERVICE, 'post_status' => 'publish', 'numberposts' => 1000, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$v = WBWRC_Records::all( $p->ID );
			if ( '' !== $category && 0 !== strcasecmp( $category, $v['category'] ) ) {
				continue;
			}
			$low            = (float) $v['parts_min'];
			$high           = '' === $v['parts_max'] ? $low : max( $low, (float) $v['parts_max'] );
			$out[ $p->ID ] = array(
				'name'     => WBWRC_Kit::name( $p->ID ),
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
		$tax         = 1 + (float) WBWRC_Kit::opt( 'tax' ) / 100;
		$out['tax']  = array( $out['low'] * ( $tax - 1 ), $out['high'] * ( $tax - 1 ) );
		$out['low'] *= $tax;
		$out['high'] *= $tax;
		return $out;
	}

	private static function span( $low, $high ) {
		$a = WBWRC_Kit::money( $low );
		$b = WBWRC_Kit::money( $high );
		return $a === $b ? $a : $a . ' – ' . $b;
	}

	private static function warning() {
		return __( 'This is a preliminary estimate, not a confirmed quotation. The price can change after we have seen the vehicle.', 'wbw-repair-cost-estimator' );
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_repair_cost_estimator' => array(
				'title'    => __( 'WBW Repair Cost Estimator', 'wbw-repair-cost-estimator' ),
				'about'    => __( 'Customers choose repairs and see a price range.', 'wbw-repair-cost-estimator' ),
				'icon'     => 'admin-tools',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_repair_cost_estimator category="Brakes" form="no"]' ),
				'atts'     => array(
					'title'    => array( __( 'Title', 'wbw-repair-cost-estimator' ), __( 'Type none to hide it.', 'wbw-repair-cost-estimator' ) ),
					'category' => array( __( 'Only this category', 'wbw-repair-cost-estimator' ), '' ),
					'form'     => array( __( 'Ask for a quotation', 'wbw-repair-cost-estimator' ), '', array( 'yes' => __( 'Yes', 'wbw-repair-cost-estimator' ), 'no' => __( 'No', 'wbw-repair-cost-estimator' ) ) ),
				),
			),
		);
	}

	public static function forms() {
		return array(
			'quote' => array(
				'button' => __( 'Ask for an official quotation', 'wbw-repair-cost-estimator' ),
				'fields' => array(
					'car'     => array( 'type' => 'text', 'label' => __( 'Make, model and year', 'wbw-repair-cost-estimator' ), 'required' => true, 'max' => 120, 'wide' => true, 'heading' => __( 'Get an official quotation', 'wbw-repair-cost-estimator' ) ),
					'message' => array( 'type' => 'area', 'label' => __( 'More information', 'wbw-repair-cost-estimator' ), 'max' => 3000, 'help' => __( 'For example noises, warning lights or when it started.', 'wbw-repair-cost-estimator' ) ),
				) + WBWRC_Forms::person(),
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
		return self::estimate( $vehicle, $ids )['rows'] ? array() : array( 'services' => __( 'Choose at least one service.', 'wbw-repair-cost-estimator' ) );
	}

	/** Vehicle type, category and services. */
	private static function picker( $services, $one, $wrong, $vehicle, $ids ) {
		$out  = '<div class="wbwrc-cols"><div class="wbwrc-choose"><div class="wbwrc-grid">';
		$list = array();
		foreach ( self::vehicles() as $key => $v ) {
			$list[ $key ] = $v[0];
		}
		$out .= WBWRC_Kit::field( 'vehicle', array( 'type' => 'choice', 'label' => __( 'Vehicle type', 'wbw-repair-cost-estimator' ), 'options' => $list, 'empty' => false ), $vehicle );
		$cats = array();
		foreach ( $services as $id => $s ) {
			$cats[ $s['category'] ][ $id ] = $s;
		}
		uksort( $cats, 'strnatcasecmp' );
		if ( count( $cats ) > 1 && ! $one ) {
			$id   = wp_unique_id( 'wbwrc-cat-' );
			$out .= '<div class="wbwrc-f"><label for="' . $id . '">' . esc_html__( 'Repair category', 'wbw-repair-cost-estimator' ) . '</label><select id="' . $id . '" data-cat autocomplete="off"><option value="">' . esc_html__( 'All categories', 'wbw-repair-cost-estimator' ) . '</option>';
			foreach ( array_keys( $cats ) as $c ) {
				$out .= '<option value="' . esc_attr( $c ) . '">' . esc_html( $c ) . '</option>';
			}
			$out .= '</select></div>';
		}
		$out .= '</div><div data-field="services" class="wbwrc-services">';
		foreach ( $cats as $c => $group ) {
			$out .= '<fieldset class="wbwrc-set" data-in="' . esc_attr( $c ) . '"><legend>' . esc_html( $c ) . '</legend>';
			foreach ( $group as $id => $s ) {
				$out .= '<div class="wbwrc-service" data-only="' . esc_attr( implode( ' ', $s['only'] ) ) . '"><label class="wbwrc-tick"><input type="checkbox" name="wbwrc[s][]" value="' . (int) $id . '"' . checked( in_array( $id, $ids, true ), true, false ) . '> <span><strong>' . esc_html( $s['name'] ) . '</strong>' . ( '' !== $s['about'] ? '<br><small>' . nl2br( esc_html( $s['about'] ) ) . '</small>' : '' ) . '</span></label></div>';
			}
			$out .= '</fieldset>';
		}
		$out .= '<p class="wbwrc-err"' . ( $wrong ? '' : ' hidden' ) . '>' . esc_html( $wrong ) . '</p></div></div>';
		return $out . '<div class="wbwrc-result"><div data-out><p class="wbwrc-say">' . esc_html__( 'Choose your repairs. The estimate is shown here, or after you send the form.', 'wbw-repair-cost-estimator' ) . '</p></div><p class="wbwrc-sr" role="status"></p><p class="wbwrc-say is-warn"><strong>' . esc_html__( 'Preliminary estimate', 'wbw-repair-cost-estimator' ) . '</strong><br>' . esc_html( self::warning() ) . '</p><p class="wbwrc-noprint">' . WBWRC_Kit::print_button( __( 'Print estimate', 'wbw-repair-cost-estimator' ) ) . '</p></div></div>';
	}

	public static function show( $atts ) {
		$atts     = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'category' => '', 'form' => '' );
		$services = self::services( trim( $atts['category'] ) );
		if ( ! $services ) {
			return WBWRC_Kit::hint( __( 'The repair cost estimator appears here when you have added repair services under Repair Estimator.', 'wbw-repair-cost-estimator' ) );
		}
		$data = array();
		foreach ( $services as $id => $s ) {
			$data[ $id ] = array( 'n' => $s['name'], 'l' => round( $s['labour'], 4 ), 'a' => round( $s['low'], 4 ), 'b' => round( $s['high'], 4 ), 'h' => $s['hours'] );
		}
		$k = array();
		foreach ( self::vehicles() as $key => $v ) {
			$k[ $key ] = $v[1] / 100;
		}
		$back                  = WBWRC_Forms::back( 'quote' );
		list( $vehicle, $ids ) = self::chosen( $back ? $back['values'] : array() );
		$picker                = self::picker( $services, '' !== trim( $atts['category'] ), $back && isset( $back['wrong']['services'] ) ? $back['wrong']['services'] : '', $vehicle, $ids );
		$out                   = WBWRC_Kit::open( 'wbwrc-est', array( 'est' => array( 's' => $data, 'k' => $k, 'tax' => (float) WBWRC_Kit::opt( 'tax' ) ) ) ) . WBWRC_Kit::title( $atts['title'], WBWRC_Kit::opt( 'title' ) );
		$form                  = WBWRC_Kit::yes( $atts['form'], (bool) WBWRC_Kit::opt( 'form' ) ) && WBWRC_Kit::opt( 'form' );
		$out                  .= $form ? WBWRC_Forms::render( 'quote', array(), array(), array( 'before' => $picker, 'more' => WBWRC_Kit::whatsapp( __( 'Hello, I would like a quotation for a repair.', 'wbw-repair-cost-estimator' ) ) ) ) : $picker;
		$note                  = (string) WBWRC_Kit::opt( 'note' );
		return $out . ( '' !== $note ? '<p class="wbwrc-note">' . esc_html( $note ) . '</p>' : '' ) . WBWRC_Kit::close();
	}

	public static function inquire( $v, $raw ) {
		if ( ! WBWRC_Kit::opt( 'form' ) ) {
			return new WP_Error( 'wbwrc', __( 'Please call us for a quotation.', 'wbw-repair-cost-estimator' ) );
		}
		list( $vehicle, $ids ) = self::chosen( $raw );
		$e                     = self::estimate( $vehicle, $ids );
		$lines                 = array();
		$rows                  = array();
		foreach ( $e['rows'] as $r ) {
			$lines[] = $r['name'] . ': ' . self::span( $r['labour'] + $r['low'], $r['labour'] + $r['high'] );
			$rows[]  = array( $r['name'], WBWRC_Kit::money( $r['labour'] ), self::span( $r['low'], $r['high'] ), self::span( $r['labour'] + $r['low'], $r['labour'] + $r['high'] ) );
		}
		$id = WBWRC_Records::add( self::INQUIRY, array( 'status' => 'new', 'vehicle' => self::vehicles()[ $vehicle ][0], 'services' => implode( "\n", $lines ), 'low' => (string) round( $e['low'], 2 ), 'high' => (string) round( $e['high'], 2 ) ) + $v );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwrc', __( 'Your request could not be saved. Please call us.', 'wbw-repair-cost-estimator' ) );
		}
		$total = self::span( $e['low'], $e['high'] );
		$info  = WBWRC_Records::rows( $id, array( 'car', 'vehicle' ) ) + array( __( 'Services', 'wbw-repair-cost-estimator' ) => "\n" . implode( "\n", $lines ), __( 'Preliminary estimate', 'wbw-repair-cost-estimator' ) => $total ) + WBWRC_Records::rows( $id, array( 'message', 'name', 'email', 'phone' ) );
		/* translators: %s: vehicle */
		WBWRC_Forms::announce( $id, sprintf( __( 'Quotation request: %s', 'wbw-repair-cost-estimator' ), $v['car'] ), $info, $v['email'], __( 'Your repair request', 'wbw-repair-cost-estimator' ), WBWRC_Kit::opt( 'thanks' ) . "\n\n" . self::warning() );
		$tax = (float) WBWRC_Kit::opt( 'tax' );
		if ( $tax > 0 ) {
			$rows[] = array( __( 'Tax', 'wbw-repair-cost-estimator' ), '', '', self::span( $e['tax'][0], $e['tax'][1] ) );
		}
		$table = WBWRC_Kit::table( array( __( 'Service', 'wbw-repair-cost-estimator' ), __( 'Labour', 'wbw-repair-cost-estimator' ), __( 'Parts', 'wbw-repair-cost-estimator' ), __( 'Together', 'wbw-repair-cost-estimator' ) ), $rows, __( 'Preliminary estimate', 'wbw-repair-cost-estimator' ), array( __( 'Total', 'wbw-repair-cost-estimator' ), '', '', $total ) );
		return array( 'message' => WBWRC_Kit::opt( 'thanks' ), 'html' => $table . '<p class="wbwrc-note">' . esc_html( self::warning() ) . '</p>' );
	}

	/** Sends the quotation when the box is ticked. */
	public static function saved( $id, $type, $v ) {
		if ( self::INQUIRY === $type ) {
			/* translators: %s: vehicle */
			return WBWRC_Forms::answer( $id, $v, sprintf( __( 'Your quotation: %s', 'wbw-repair-cost-estimator' ), $v['car'] ), WBWRC_Records::rows( $id, array( 'car', 'services', 'price', 'valid' ) ) );
		}
		if ( '' !== $v['parts_max'] && (float) $v['parts_max'] < (float) $v['parts_min'] ) {
			return __( '“Parts to” is lower than “Parts from”, so the lower number is used for both.', 'wbw-repair-cost-estimator' );
		}
		return '';
	}

	public static function js_text() {
		return array(
			'choose'  => __( 'Choose at least one service to see the estimate.', 'wbw-repair-cost-estimator' ),
			'total'   => __( 'Estimated cost', 'wbw-repair-cost-estimator' ),
			'service' => __( 'Service', 'wbw-repair-cost-estimator' ),
			'labour'  => __( 'Labour', 'wbw-repair-cost-estimator' ),
			'parts'   => __( 'Parts', 'wbw-repair-cost-estimator' ),
			'both'    => __( 'Together', 'wbw-repair-cost-estimator' ),
			'tax'     => __( 'Tax', 'wbw-repair-cost-estimator' ),
			/* translators: {hours} is replaced by a number */
			'hours'   => __( 'Working time about {hours} hours', 'wbw-repair-cost-estimator' ),
		);
	}

	public static function preview() {
		$out = self::show( array() );
		return $out ? $out : WBWRC_Kit::hint( __( 'Add a repair service first.', 'wbw-repair-cost-estimator' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set currency and vehicle types', 'wbw-repair-cost-estimator' ), __( 'On the Estimator tab. A percentage for each vehicle type makes prices higher or lower.', 'wbw-repair-cost-estimator' ) ),
			array( __( 'Add your services', 'wbw-repair-cost-estimator' ), __( 'Repair Estimator → Add: Repair service. Or fill in the CSV template under Import / Export.', 'wbw-repair-cost-estimator' ) ),
			array( __( 'Add the estimator', 'wbw-repair-cost-estimator' ), __( 'Add the “WBW Repair Cost Estimator” block or the shortcode to a page.', 'wbw-repair-cost-estimator' ) ),
			array( __( 'Send an official quotation', 'wbw-repair-cost-estimator' ), __( 'Open the request, enter your price and your answer, tick “E-mail this answer” and save.', 'wbw-repair-cost-estimator' ) ),
			array( __( 'Update prices', 'wbw-repair-cost-estimator' ), __( 'Change one service, or all prices at once with “Change all prices by”.', 'wbw-repair-cost-estimator' ) ),
		);
	}
}
