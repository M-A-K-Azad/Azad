<?php
/**
 * Vehicle inventory: the vehicles, the list on the page, the vehicle pages and the inquiries.
 *
 * @package WBWVI
 */

defined( 'ABSPATH' ) || exit;

class WBWVI_Plugin {

	const VEHICLE = 'wbwvi_vehicle';
	const INQUIRY = 'wbwvi_inquiry';

	public static function menu() {
		return __( 'Vehicle Inventory', 'wbw-vehicle-inventory-search' );
	}

	public static function icon() {
		return 'dashicons-car';
	}

	public static function about() {
		return __( 'The vehicles you sell, a list that visitors can search, and their inquiries.', 'wbw-vehicle-inventory-search' );
	}

	/** Main colour and the name of its preset. */
	public static function colours() {
		return array( '#9a3412', __( 'Copper', 'wbw-vehicle-inventory-search' ) );
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$fuel  = array(
			'petrol'   => __( 'Petrol', 'wbw-vehicle-inventory-search' ),
			'diesel'   => __( 'Diesel', 'wbw-vehicle-inventory-search' ),
			'hybrid'   => __( 'Hybrid', 'wbw-vehicle-inventory-search' ),
			'plugin'   => __( 'Plug-in hybrid', 'wbw-vehicle-inventory-search' ),
			'electric' => __( 'Electric', 'wbw-vehicle-inventory-search' ),
			'gas'      => __( 'CNG / LPG', 'wbw-vehicle-inventory-search' ),
			'other'    => __( 'Other', 'wbw-vehicle-inventory-search' ),
		);
		$types = array(
			self::VEHICLE => array(
				'one'     => __( 'Vehicle', 'wbw-vehicle-inventory-search' ),
				'many'    => __( 'Vehicles', 'wbw-vehicle-inventory-search' ),
				'public'  => true,
				'base'    => 'base',
				'title'   => array( 'year', 'make', 'model', 'trim' ),
				'editor'  => true,
				'picture' => true,
				'gallery' => true,
				'csv'     => 'both',
				'intro'   => __( 'Make, model and year are needed. Empty fields are not shown to visitors.', 'wbw-vehicle-inventory-search' ),
				'groups'  => array(
					'offer'   => __( 'Offer', 'wbw-vehicle-inventory-search' ),
					'vehicle' => __( 'Vehicle', 'wbw-vehicle-inventory-search' ),
					'more'    => __( 'Equipment', 'wbw-vehicle-inventory-search' ),
				),
				'fields'  => array(
					'make'         => array( 'group' => 'vehicle', 'type' => 'text', 'label' => __( 'Make', 'wbw-vehicle-inventory-search' ), 'required' => true, 'max' => 60, 'suggest' => true, 'filter' => true ),
					'model'        => array( 'group' => 'vehicle', 'type' => 'text', 'label' => __( 'Model', 'wbw-vehicle-inventory-search' ), 'required' => true, 'max' => 60, 'suggest' => true ),
					'year'         => array( 'group' => 'vehicle', 'type' => 'year', 'label' => __( 'Year', 'wbw-vehicle-inventory-search' ), 'required' => true ),
					'trim'         => array( 'group' => 'vehicle', 'type' => 'text', 'label' => __( 'Trim', 'wbw-vehicle-inventory-search' ), 'max' => 60 ),
					'price'        => array( 'group' => 'offer', 'type' => 'money', 'label' => __( 'Price', 'wbw-vehicle-inventory-search' ), 'column' => true, 'help' => __( 'Empty shows “Price on request”.', 'wbw-vehicle-inventory-search' ) ),
					'old_price'    => array( 'group' => 'offer', 'type' => 'money', 'label' => __( 'Earlier price', 'wbw-vehicle-inventory-search' ), 'help' => __( 'Shown crossed out when it is higher than the price.', 'wbw-vehicle-inventory-search' ) ),
					'status'       => array( 'group' => 'offer', 'type' => 'choice', 'label' => __( 'Availability', 'wbw-vehicle-inventory-search' ), 'empty' => false, 'default' => 'available', 'column' => true, 'filter' => true, 'options' => array( 'available' => __( 'Available', 'wbw-vehicle-inventory-search' ), 'reserved' => __( 'Reserved', 'wbw-vehicle-inventory-search' ), 'order' => __( 'On order', 'wbw-vehicle-inventory-search' ), 'sold' => __( 'Sold', 'wbw-vehicle-inventory-search' ) ) ),
					'featured'     => array( 'group' => 'offer', 'type' => 'check', 'label' => __( 'Featured', 'wbw-vehicle-inventory-search' ), 'text' => __( 'Show as featured', 'wbw-vehicle-inventory-search' ), 'column' => true ),
					'stock'        => array( 'group' => 'offer', 'type' => 'text', 'label' => __( 'Stock number', 'wbw-vehicle-inventory-search' ), 'max' => 40, 'column' => true ),
					'location'     => array( 'group' => 'offer', 'type' => 'text', 'label' => __( 'Location', 'wbw-vehicle-inventory-search' ), 'max' => 80, 'suggest' => true ),
					'condition'    => array( 'group' => 'vehicle', 'type' => 'choice', 'label' => __( 'Condition', 'wbw-vehicle-inventory-search' ), 'options' => array( 'new' => __( 'New', 'wbw-vehicle-inventory-search' ), 'used' => __( 'Used', 'wbw-vehicle-inventory-search' ), 'certified' => __( 'Certified used', 'wbw-vehicle-inventory-search' ), 'demo' => __( 'Demonstration', 'wbw-vehicle-inventory-search' ) ) ),
					'mileage'      => array( 'group' => 'vehicle', 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-vehicle-inventory-search' ), 'unit' => WBWVI_Kit::opt( 'distance' ), 'max' => 9999999, 'column' => true ),
					'body'         => array( 'group' => 'vehicle', 'type' => 'text', 'label' => __( 'Body style', 'wbw-vehicle-inventory-search' ), 'max' => 40, 'suggest' => array( 'Sedan', 'SUV', 'Hatchback', 'Coupe', 'Estate', 'Convertible', 'Pickup', 'Van' ) ),
					'fuel'         => array( 'group' => 'vehicle', 'type' => 'choice', 'label' => __( 'Fuel type', 'wbw-vehicle-inventory-search' ), 'options' => $fuel ),
					'transmission' => array( 'group' => 'vehicle', 'type' => 'choice', 'label' => __( 'Transmission', 'wbw-vehicle-inventory-search' ), 'options' => array( 'automatic' => __( 'Automatic', 'wbw-vehicle-inventory-search' ), 'manual' => __( 'Manual', 'wbw-vehicle-inventory-search' ), 'cvt' => __( 'CVT', 'wbw-vehicle-inventory-search' ), 'single' => __( 'Single speed', 'wbw-vehicle-inventory-search' ) ) ),
					'drivetrain'   => array( 'group' => 'vehicle', 'type' => 'choice', 'label' => __( 'Drivetrain', 'wbw-vehicle-inventory-search' ), 'options' => array( 'fwd' => __( 'Front-wheel drive', 'wbw-vehicle-inventory-search' ), 'rwd' => __( 'Rear-wheel drive', 'wbw-vehicle-inventory-search' ), 'awd' => __( 'All-wheel drive', 'wbw-vehicle-inventory-search' ), '4wd' => __( 'Four-wheel drive', 'wbw-vehicle-inventory-search' ) ) ),
					'engine'       => array( 'group' => 'vehicle', 'type' => 'text', 'label' => __( 'Engine', 'wbw-vehicle-inventory-search' ), 'max' => 80 ),
					'colour'       => array( 'group' => 'vehicle', 'type' => 'text', 'label' => __( 'Colour', 'wbw-vehicle-inventory-search' ), 'max' => 40, 'suggest' => true ),
					'doors'        => array( 'group' => 'vehicle', 'type' => 'whole', 'label' => __( 'Doors', 'wbw-vehicle-inventory-search' ), 'max' => 9 ),
					'seats'        => array( 'group' => 'vehicle', 'type' => 'whole', 'label' => __( 'Seats', 'wbw-vehicle-inventory-search' ), 'max' => 99 ),
					'features'     => array( 'group' => 'more', 'type' => 'lines', 'label' => __( 'Equipment and features', 'wbw-vehicle-inventory-search' ), 'rows' => 6, 'help' => __( 'One on each line.', 'wbw-vehicle-inventory-search' ) ),
				),
			),
			self::INQUIRY => array(
				'one'    => __( 'Inquiry', 'wbw-vehicle-inventory-search' ),
				'many'   => __( 'Inquiries', 'wbw-vehicle-inventory-search' ),
				'title'  => array( 'name', 'vehicle' ),
				'glue'   => ' – ',
				'add'    => false,
				'csv'    => 'export',
				'fields' => array(
					'status'  => array( 'type' => 'choice', 'label' => __( 'Status', 'wbw-vehicle-inventory-search' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'options' => array( 'new' => __( 'New', 'wbw-vehicle-inventory-search' ), 'answered' => __( 'Answered', 'wbw-vehicle-inventory-search' ), 'done' => __( 'Done', 'wbw-vehicle-inventory-search' ) ) ),
					'vehicle' => array( 'type' => 'post', 'post_type' => self::VEHICLE, 'label' => __( 'Vehicle', 'wbw-vehicle-inventory-search' ), 'filter' => true ),
					'name'    => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-vehicle-inventory-search' ), 'required' => true ),
					'email'   => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-vehicle-inventory-search' ), 'column' => true ),
					'phone'   => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-vehicle-inventory-search' ), 'column' => true ),
					'message' => array( 'type' => 'area', 'label' => __( 'Message', 'wbw-vehicle-inventory-search' ) ),
					'note'    => array( 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-vehicle-inventory-search' ), 'help' => __( 'The customer does not see them.', 'wbw-vehicle-inventory-search' ) ),
				),
			),
		);
		return $types;
	}

	/* ------------------------------------------------------------ settings */

	private static function filters() {
		return array(
			'make'         => __( 'Make', 'wbw-vehicle-inventory-search' ),
			'model'        => __( 'Model', 'wbw-vehicle-inventory-search' ),
			'condition'    => __( 'Condition', 'wbw-vehicle-inventory-search' ),
			'body'         => __( 'Body style', 'wbw-vehicle-inventory-search' ),
			'fuel'         => __( 'Fuel type', 'wbw-vehicle-inventory-search' ),
			'transmission' => __( 'Transmission', 'wbw-vehicle-inventory-search' ),
			'drivetrain'   => __( 'Drivetrain', 'wbw-vehicle-inventory-search' ),
			'price'        => __( 'Price', 'wbw-vehicle-inventory-search' ),
			'year'         => __( 'Year', 'wbw-vehicle-inventory-search' ),
			'mileage'      => __( 'Mileage', 'wbw-vehicle-inventory-search' ),
		);
	}

	private static function sorts() {
		return array(
			'featured'    => __( 'Featured first', 'wbw-vehicle-inventory-search' ),
			'newest'      => __( 'Newest first', 'wbw-vehicle-inventory-search' ),
			'price_asc'   => __( 'Price: low to high', 'wbw-vehicle-inventory-search' ),
			'price_desc'  => __( 'Price: high to low', 'wbw-vehicle-inventory-search' ),
			'mileage_asc' => __( 'Mileage: low to high', 'wbw-vehicle-inventory-search' ),
			'year_desc'   => __( 'Year: newest first', 'wbw-vehicle-inventory-search' ),
			'name'        => __( 'Name', 'wbw-vehicle-inventory-search' ),
		);
	}

	public static function settings() {
		return array(
			'list'    => array(
				'label'  => __( 'List', 'wbw-vehicle-inventory-search' ),
				'fields' => WBWVI_Browse::setting_fields( self::filters(), self::sorts(), __( 'Our vehicles', 'wbw-vehicle-inventory-search' ) ) + array(
					'sold' => array( 'type' => 'check', 'label' => __( 'Sold vehicles', 'wbw-vehicle-inventory-search' ), 'text' => __( 'Keep them in the list, with a “Sold” label', 'wbw-vehicle-inventory-search' ), 'default' => 0 ),
				),
			),
			'vehicle' => array(
				'label'  => __( 'Vehicles', 'wbw-vehicle-inventory-search' ),
				'fields' => WBWVI_Kit::currency_fields() + array(
					'distance' => WBWVI_Kit::distance_field(),
					'base'     => array( 'type' => 'text', 'label' => __( 'Address of vehicle pages', 'wbw-vehicle-inventory-search' ), 'default' => 'inventory', 'max' => 60, 'help' => __( 'The word before the name of the vehicle in the address. Change it before you share links: old addresses stop working.', 'wbw-vehicle-inventory-search' ) ),
					'page'     => array( 'type' => 'page', 'label' => __( 'Page with your list', 'wbw-vehicle-inventory-search' ), 'help' => __( 'Each vehicle page then gets a link back to all vehicles.', 'wbw-vehicle-inventory-search' ) ),
					'note'     => array( 'type' => 'area', 'label' => __( 'Note on vehicle pages', 'wbw-vehicle-inventory-search' ), 'default' => __( 'Details can change. Please check price and equipment with us before you buy.', 'wbw-vehicle-inventory-search' ), 'help' => __( 'Leave empty to hide it.', 'wbw-vehicle-inventory-search' ) ),
				),
			),
			'inquiry' => array(
				'label'  => __( 'Inquiry form', 'wbw-vehicle-inventory-search' ),
				'fields' => array(
					'form' => array( 'type' => 'check', 'label' => __( 'Form', 'wbw-vehicle-inventory-search' ), 'text' => __( 'Show an inquiry form on every vehicle page', 'wbw-vehicle-inventory-search' ), 'default' => 1 ),
				) + WBWVI_Kit::mail_fields( __( 'Thank you. We received your question and will answer soon.', 'wbw-vehicle-inventory-search' ) ),
			),
		);
	}

	public static function check_settings( $out, $now ) {
		$base        = sanitize_title( $out['base'] );
		$out['base'] = $base ? $base : $now['base'];
		return $out;
	}

	/* ------------------------------------------------------------ the list */

	public static function shortcodes() {
		$show = array( 'yes' => __( 'Yes', 'wbw-vehicle-inventory-search' ), 'no' => __( 'No', 'wbw-vehicle-inventory-search' ) );
		return array(
			'wbw_vehicle_inventory' => array(
				'title'    => __( 'WBW Vehicle Inventory', 'wbw-vehicle-inventory-search' ),
				'about'    => __( 'Your vehicles with search, filters and sorting.', 'wbw-vehicle-inventory-search' ),
				'call'     => array( __CLASS__, 'inventory' ),
				'examples' => array( '[wbw_vehicle_inventory featured="yes" search="no" per_page="4" columns="4"]', '[wbw_vehicle_inventory condition="used" sort="price_asc"]' ),
				'atts'     => array(
					'title'     => array( __( 'Title', 'wbw-vehicle-inventory-search' ), __( 'Type none to hide it.', 'wbw-vehicle-inventory-search' ) ),
					'make'      => array( __( 'Only this make', 'wbw-vehicle-inventory-search' ), '' ),
					'model'     => array( __( 'Only this model', 'wbw-vehicle-inventory-search' ), '' ),
					'body'      => array( __( 'Only this body style', 'wbw-vehicle-inventory-search' ), '' ),
					'condition' => array( __( 'Only this condition', 'wbw-vehicle-inventory-search' ), '', self::types()[ self::VEHICLE ]['fields']['condition']['options'] ),
					'featured'  => array( __( 'Only featured vehicles', 'wbw-vehicle-inventory-search' ), '', $show ),
					'search'    => array( __( 'Search and filters', 'wbw-vehicle-inventory-search' ), '', $show ),
					'sort'      => array( __( 'Order', 'wbw-vehicle-inventory-search' ), '', self::sorts() ),
					'view'      => array( __( 'View', 'wbw-vehicle-inventory-search' ), '', array( 'grid' => __( 'Grid', 'wbw-vehicle-inventory-search' ), 'list' => __( 'List', 'wbw-vehicle-inventory-search' ) ) ),
					'per_page'  => array( __( 'Vehicles per page', 'wbw-vehicle-inventory-search' ), __( '1 to 100', 'wbw-vehicle-inventory-search' ) ),
					'columns'   => array( __( 'Columns', 'wbw-vehicle-inventory-search' ), '', array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' ) ),
				),
			),
		);
	}

	public static function browse() {
		return array(
			'type'    => self::VEHICLE,
			'choices' => array( 'make', 'model', 'condition', 'body', 'fuel', 'transmission', 'drivetrain' ),
			'ranges'  => array( 'price', 'year', 'mileage' ),
			'fixed'   => array( 'make', 'model', 'body', 'condition', 'featured' ),
			'sorts'   => self::sorts(),
			'search'  => __( 'Make, model, colour, feature or stock number', 'wbw-vehicle-inventory-search' ),
			'where'   => WBWVI_Kit::opt( 'sold' ) ? array() : array( array( 'relation' => 'OR', array( 'key' => '_wbwvi_status', 'value' => 'sold', 'compare' => '!=' ), array( 'key' => '_wbwvi_status', 'compare' => 'NOT EXISTS' ) ) ),
			'noun'    => static function ( $n ) {
				/* translators: %s: number of vehicles */
				return sprintf( _n( '%s vehicle', '%s vehicles', $n, 'wbw-vehicle-inventory-search' ), number_format_i18n( $n ) );
			},
			'card'    => array( __CLASS__, 'card' ),
		);
	}

	public static function inventory( $atts ) {
		$atts = array_map( 'strval', (array) $atts );
		return WBWVI_Browse::render( $atts, WBWVI_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWVI_Kit::opt( 'title' ) ) );
	}

	private static function badge( $id ) {
		$status = WBWVI_Records::get( $id, 'status' );
		if ( 'sold' === $status ) {
			return WBWVI_Kit::badge( WBWVI_Records::show( $id, 'status' ), 'bad' );
		}
		$out = WBWVI_Records::get( $id, 'featured' ) ? WBWVI_Kit::badge( __( 'Featured', 'wbw-vehicle-inventory-search' ) ) : '';
		return $out . ( in_array( $status, array( 'reserved', 'order' ), true ) ? WBWVI_Kit::badge( WBWVI_Records::show( $id, 'status' ), 'warn' ) : '' );
	}

	private static function price( $id ) {
		$p   = WBWVI_Records::get( $id, 'price' );
		$old = WBWVI_Records::get( $id, 'old_price' );
		if ( '' === $p ) {
			return '<p class="wbwvi-price">' . esc_html__( 'Price on request', 'wbw-vehicle-inventory-search' ) . '</p>';
		}
		return '<p class="wbwvi-price">' . esc_html( WBWVI_Kit::money( $p ) ) . ( '' !== $old && (float) $old > (float) $p ? ' <s><span class="wbwvi-sr">' . esc_html__( 'Earlier price:', 'wbw-vehicle-inventory-search' ) . '</span> ' . esc_html( WBWVI_Kit::money( $old ) ) . '</s>' : '' ) . '</p>';
	}

	public static function card( $id, $level ) {
		return WBWVI_Single::card_picture( $id, self::badge( $id ) ) . '<div class="wbwvi-text"><h' . $level . '><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( WBWVI_Kit::name( $id ) ) . '</a></h' . $level . '>' . self::price( $id ) . WBWVI_Kit::facts( WBWVI_Records::rows( $id, array( 'mileage', 'fuel', 'transmission', 'condition' ) ) ) . '</div>';
	}

	/* ------------------------------------------------------------ one vehicle */

	public static function single( $id, $content ) {
		$sold  = 'sold' === WBWVI_Records::get( $id, 'status' );
		$badge = self::badge( $id );
		$out   = WBWVI_Kit::open( 'wbwvi-one' ) . WBWVI_Single::back_link( (int) WBWVI_Kit::opt( 'page' ), __( 'All vehicles', 'wbw-vehicle-inventory-search' ) );
		$out  .= WBWVI_Single::gallery( $id ) . '<div class="wbwvi-head">' . self::price( $id ) . ( $badge ? '<p>' . $badge . '</p>' : '' ) . '</div>';
		$out  .= WBWVI_Kit::facts( WBWVI_Records::rows( $id, array( 'year', 'mileage', 'condition', 'fuel', 'transmission', 'drivetrain', 'body', 'colour' ) ), 'is-box' );
		$out  .= WBWVI_Kit::close() . ( '' !== trim( $content ) ? $content : '' ) . WBWVI_Kit::open( 'wbwvi-one' );
		$out  .= WBWVI_Single::specs( WBWVI_Records::rows( $id, array( 'make', 'model', 'trim', 'year', 'engine', 'doors', 'seats', 'stock', 'location' ) ), __( 'Details', 'wbw-vehicle-inventory-search' ) );
		$list  = array_filter( explode( "\n", (string) WBWVI_Records::get( $id, 'features' ) ) );
		if ( $list ) {
			$out .= '<section class="wbwvi-specs"><h2>' . esc_html__( 'Equipment and features', 'wbw-vehicle-inventory-search' ) . '</h2><ul class="wbwvi-have"><li>' . implode( '</li><li>', array_map( 'esc_html', $list ) ) . '</li></ul></section>';
		}
		if ( $sold ) {
			$out .= '<p class="wbwvi-say">' . esc_html__( 'This vehicle is sold.', 'wbw-vehicle-inventory-search' ) . '</p>';
		} elseif ( WBWVI_Kit::opt( 'form' ) ) {
			/* translators: %s: vehicle */
			$ask  = sprintf( __( 'Hello, I am interested in the %s.', 'wbw-vehicle-inventory-search' ), WBWVI_Kit::name( $id ) );
			$out .= '<section class="wbwvi-panel" id="wbwvi-ask"><h2>' . esc_html__( 'Ask about this vehicle', 'wbw-vehicle-inventory-search' ) . '</h2>' . WBWVI_Forms::render( 'inquiry', array( 'message' => $ask ), array( 'vehicle' => $id ), array( 'more' => WBWVI_Kit::whatsapp( $ask . ' ' . get_permalink( $id ) ) ) ) . '</section>';
		}
		$note = WBWVI_Kit::opt( 'note' );
		return $out . ( '' !== $note ? '<p class="wbwvi-note">' . esc_html( $note ) . '</p>' : '' ) . WBWVI_Kit::close();
	}

	/* ------------------------------------------------------------ inquiries */

	public static function forms() {
		return array(
			'inquiry' => array(
				'button' => __( 'Send question', 'wbw-vehicle-inventory-search' ),
				'fields' => WBWVI_Forms::person() + array(
					'message' => array( 'type' => 'area', 'label' => __( 'Your question', 'wbw-vehicle-inventory-search' ), 'required' => true, 'max' => 3000 ),
				),
				'call'   => array( __CLASS__, 'inquire' ),
			),
		);
	}

	public static function inquire( $v, $raw ) {
		$id = isset( $raw['vehicle'] ) ? absint( $raw['vehicle'] ) : 0;
		if ( self::VEHICLE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || 'sold' === WBWVI_Records::get( $id, 'status' ) || ! WBWVI_Kit::opt( 'form' ) ) {
			return new WP_Error( 'wbwvi', __( 'This vehicle is not available any more.', 'wbw-vehicle-inventory-search' ) );
		}
		$entry = WBWVI_Records::add( self::INQUIRY, array( 'status' => 'new', 'vehicle' => (string) $id ) + $v );
		if ( is_wp_error( $entry ) ) {
			return new WP_Error( 'wbwvi', __( 'Your question could not be saved. Please call us.', 'wbw-vehicle-inventory-search' ) );
		}
		$name = WBWVI_Kit::name( $id );
		WBWVI_Forms::announce(
			$entry,
			/* translators: %s: vehicle */
			sprintf( __( 'Question about %s', 'wbw-vehicle-inventory-search' ), $name ),
			WBWVI_Records::rows( $entry, array(), array( 'status', 'note' ) ),
			$v['email'],
			/* translators: %s: vehicle */
			sprintf( __( 'Your question about %s', 'wbw-vehicle-inventory-search' ), $name ),
			WBWVI_Kit::opt( 'thanks' )
		);
		return array( 'message' => WBWVI_Kit::opt( 'thanks' ) );
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::inventory( array( 'per_page' => '2', 'columns' => '2' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set currency and distance', 'wbw-vehicle-inventory-search' ), __( 'On the Vehicles tab, choose your currency sign and kilometres or miles.', 'wbw-vehicle-inventory-search' ) ),
			array( __( 'Add vehicles', 'wbw-vehicle-inventory-search' ), __( 'Vehicle Inventory → Add: Vehicle. Choose the main picture on the right and add more below. Or fill in the CSV template under Import / Export.', 'wbw-vehicle-inventory-search' ) ),
			array( __( 'Show the list', 'wbw-vehicle-inventory-search' ), __( 'Add the “WBW Vehicle Inventory” block or the shortcode to a page.', 'wbw-vehicle-inventory-search' ) ),
			array( __( 'Choose that page', 'wbw-vehicle-inventory-search' ), __( 'On the Vehicles tab, choose the page with your list. Vehicle pages then link back to it.', 'wbw-vehicle-inventory-search' ) ),
			array( __( 'Answer inquiries', 'wbw-vehicle-inventory-search' ), __( 'Questions arrive by e-mail and under Vehicle Inventory → Inquiries, where you can set a status and write notes.', 'wbw-vehicle-inventory-search' ) ),
			array( __( 'Mark sold vehicles', 'wbw-vehicle-inventory-search' ), __( 'Change Availability to Sold. The vehicle leaves the list, or stays with a label if you like.', 'wbw-vehicle-inventory-search' ) ),
		);
	}
}
