<?php
/**
 * Vehicle inventory: the vehicles, the list on the page, the vehicle pages and the inquiries.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const VEHICLE = 'wbwqq_vehicle';
	const INQUIRY = 'wbwqq_inquiry';

	public static function menu() {
		return __( 'Vehicle Inventory', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-car';
	}

	public static function about() {
		return __( 'The vehicles you sell, a list that visitors can search, and their inquiries.', 'wbw-qq-slug' );
	}

	/** Main colour and the name of its preset. */
	public static function colours() {
		return array( '#9a3412', __( 'Copper', 'wbw-qq-slug' ) );
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$fuel  = array(
			'petrol'   => __( 'Petrol', 'wbw-qq-slug' ),
			'diesel'   => __( 'Diesel', 'wbw-qq-slug' ),
			'hybrid'   => __( 'Hybrid', 'wbw-qq-slug' ),
			'plugin'   => __( 'Plug-in hybrid', 'wbw-qq-slug' ),
			'electric' => __( 'Electric', 'wbw-qq-slug' ),
			'gas'      => __( 'CNG / LPG', 'wbw-qq-slug' ),
			'other'    => __( 'Other', 'wbw-qq-slug' ),
		);
		$types = array(
			self::VEHICLE => array(
				'one'     => __( 'Vehicle', 'wbw-qq-slug' ),
				'many'    => __( 'Vehicles', 'wbw-qq-slug' ),
				'public'  => true,
				'base'    => 'base',
				'title'   => array( 'year', 'make', 'model', 'trim' ),
				'editor'  => true,
				'picture' => true,
				'gallery' => true,
				'csv'     => 'both',
				'intro'   => __( 'Make, model and year are needed. Empty fields are not shown to visitors.', 'wbw-qq-slug' ),
				'groups'  => array(
					'offer'   => __( 'Offer', 'wbw-qq-slug' ),
					'vehicle' => __( 'Vehicle', 'wbw-qq-slug' ),
					'more'    => __( 'Equipment', 'wbw-qq-slug' ),
				),
				'fields'  => array(
					'make'         => array( 'group' => 'vehicle', 'type' => 'text', 'label' => __( 'Make', 'wbw-qq-slug' ), 'required' => true, 'max' => 60, 'suggest' => true, 'filter' => true ),
					'model'        => array( 'group' => 'vehicle', 'type' => 'text', 'label' => __( 'Model', 'wbw-qq-slug' ), 'required' => true, 'max' => 60, 'suggest' => true ),
					'year'         => array( 'group' => 'vehicle', 'type' => 'year', 'label' => __( 'Year', 'wbw-qq-slug' ), 'required' => true ),
					'trim'         => array( 'group' => 'vehicle', 'type' => 'text', 'label' => __( 'Trim', 'wbw-qq-slug' ), 'max' => 60 ),
					'price'        => array( 'group' => 'offer', 'type' => 'money', 'label' => __( 'Price', 'wbw-qq-slug' ), 'column' => true, 'help' => __( 'Empty shows “Price on request”.', 'wbw-qq-slug' ) ),
					'old_price'    => array( 'group' => 'offer', 'type' => 'money', 'label' => __( 'Earlier price', 'wbw-qq-slug' ), 'help' => __( 'Shown crossed out when it is higher than the price.', 'wbw-qq-slug' ) ),
					'status'       => array( 'group' => 'offer', 'type' => 'choice', 'label' => __( 'Availability', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'available', 'column' => true, 'filter' => true, 'options' => array( 'available' => __( 'Available', 'wbw-qq-slug' ), 'reserved' => __( 'Reserved', 'wbw-qq-slug' ), 'order' => __( 'On order', 'wbw-qq-slug' ), 'sold' => __( 'Sold', 'wbw-qq-slug' ) ) ),
					'featured'     => array( 'group' => 'offer', 'type' => 'check', 'label' => __( 'Featured', 'wbw-qq-slug' ), 'text' => __( 'Show as featured', 'wbw-qq-slug' ), 'column' => true ),
					'stock'        => array( 'group' => 'offer', 'type' => 'text', 'label' => __( 'Stock number', 'wbw-qq-slug' ), 'max' => 40, 'column' => true ),
					'location'     => array( 'group' => 'offer', 'type' => 'text', 'label' => __( 'Location', 'wbw-qq-slug' ), 'max' => 80, 'suggest' => true ),
					'condition'    => array( 'group' => 'vehicle', 'type' => 'choice', 'label' => __( 'Condition', 'wbw-qq-slug' ), 'options' => array( 'new' => __( 'New', 'wbw-qq-slug' ), 'used' => __( 'Used', 'wbw-qq-slug' ), 'certified' => __( 'Certified used', 'wbw-qq-slug' ), 'demo' => __( 'Demonstration', 'wbw-qq-slug' ) ) ),
					'mileage'      => array( 'group' => 'vehicle', 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-qq-slug' ), 'unit' => WBWQQ_Kit::opt( 'distance' ), 'max' => 9999999, 'column' => true ),
					'body'         => array( 'group' => 'vehicle', 'type' => 'text', 'label' => __( 'Body style', 'wbw-qq-slug' ), 'max' => 40, 'suggest' => array( 'Sedan', 'SUV', 'Hatchback', 'Coupe', 'Estate', 'Convertible', 'Pickup', 'Van' ) ),
					'fuel'         => array( 'group' => 'vehicle', 'type' => 'choice', 'label' => __( 'Fuel type', 'wbw-qq-slug' ), 'options' => $fuel ),
					'transmission' => array( 'group' => 'vehicle', 'type' => 'choice', 'label' => __( 'Transmission', 'wbw-qq-slug' ), 'options' => array( 'automatic' => __( 'Automatic', 'wbw-qq-slug' ), 'manual' => __( 'Manual', 'wbw-qq-slug' ), 'cvt' => __( 'CVT', 'wbw-qq-slug' ), 'single' => __( 'Single speed', 'wbw-qq-slug' ) ) ),
					'drivetrain'   => array( 'group' => 'vehicle', 'type' => 'choice', 'label' => __( 'Drivetrain', 'wbw-qq-slug' ), 'options' => array( 'fwd' => __( 'Front-wheel drive', 'wbw-qq-slug' ), 'rwd' => __( 'Rear-wheel drive', 'wbw-qq-slug' ), 'awd' => __( 'All-wheel drive', 'wbw-qq-slug' ), '4wd' => __( 'Four-wheel drive', 'wbw-qq-slug' ) ) ),
					'engine'       => array( 'group' => 'vehicle', 'type' => 'text', 'label' => __( 'Engine', 'wbw-qq-slug' ), 'max' => 80 ),
					'colour'       => array( 'group' => 'vehicle', 'type' => 'text', 'label' => __( 'Colour', 'wbw-qq-slug' ), 'max' => 40, 'suggest' => true ),
					'doors'        => array( 'group' => 'vehicle', 'type' => 'whole', 'label' => __( 'Doors', 'wbw-qq-slug' ), 'max' => 9 ),
					'seats'        => array( 'group' => 'vehicle', 'type' => 'whole', 'label' => __( 'Seats', 'wbw-qq-slug' ), 'max' => 99 ),
					'features'     => array( 'group' => 'more', 'type' => 'lines', 'label' => __( 'Equipment and features', 'wbw-qq-slug' ), 'rows' => 6, 'help' => __( 'One on each line.', 'wbw-qq-slug' ) ),
				),
			),
			self::INQUIRY => array(
				'one'    => __( 'Inquiry', 'wbw-qq-slug' ),
				'many'   => __( 'Inquiries', 'wbw-qq-slug' ),
				'title'  => array( 'name', 'vehicle' ),
				'glue'   => ' – ',
				'add'    => false,
				'csv'    => 'export',
				'fields' => array(
					'status'  => array( 'type' => 'choice', 'label' => __( 'Status', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'options' => array( 'new' => __( 'New', 'wbw-qq-slug' ), 'answered' => __( 'Answered', 'wbw-qq-slug' ), 'done' => __( 'Done', 'wbw-qq-slug' ) ) ),
					'vehicle' => array( 'type' => 'post', 'post_type' => self::VEHICLE, 'label' => __( 'Vehicle', 'wbw-qq-slug' ), 'filter' => true ),
					'name'    => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true ),
					'email'   => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ), 'column' => true ),
					'phone'   => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'column' => true ),
					'message' => array( 'type' => 'area', 'label' => __( 'Message', 'wbw-qq-slug' ) ),
					'note'    => array( 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-qq-slug' ), 'help' => __( 'The customer does not see them.', 'wbw-qq-slug' ) ),
				),
			),
		);
		return $types;
	}

	/* ------------------------------------------------------------ settings */

	private static function filters() {
		return array(
			'make'         => __( 'Make', 'wbw-qq-slug' ),
			'model'        => __( 'Model', 'wbw-qq-slug' ),
			'condition'    => __( 'Condition', 'wbw-qq-slug' ),
			'body'         => __( 'Body style', 'wbw-qq-slug' ),
			'fuel'         => __( 'Fuel type', 'wbw-qq-slug' ),
			'transmission' => __( 'Transmission', 'wbw-qq-slug' ),
			'drivetrain'   => __( 'Drivetrain', 'wbw-qq-slug' ),
			'price'        => __( 'Price', 'wbw-qq-slug' ),
			'year'         => __( 'Year', 'wbw-qq-slug' ),
			'mileage'      => __( 'Mileage', 'wbw-qq-slug' ),
		);
	}

	private static function sorts() {
		return array(
			'featured'    => __( 'Featured first', 'wbw-qq-slug' ),
			'newest'      => __( 'Newest first', 'wbw-qq-slug' ),
			'price_asc'   => __( 'Price: low to high', 'wbw-qq-slug' ),
			'price_desc'  => __( 'Price: high to low', 'wbw-qq-slug' ),
			'mileage_asc' => __( 'Mileage: low to high', 'wbw-qq-slug' ),
			'year_desc'   => __( 'Year: newest first', 'wbw-qq-slug' ),
			'name'        => __( 'Name', 'wbw-qq-slug' ),
		);
	}

	public static function settings() {
		return array(
			'list'    => array(
				'label'  => __( 'List', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Browse::setting_fields( self::filters(), self::sorts(), __( 'Our vehicles', 'wbw-qq-slug' ) ) + array(
					'sold' => array( 'type' => 'check', 'label' => __( 'Sold vehicles', 'wbw-qq-slug' ), 'text' => __( 'Keep them in the list, with a “Sold” label', 'wbw-qq-slug' ), 'default' => 0 ),
				),
			),
			'vehicle' => array(
				'label'  => __( 'Vehicles', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::currency_fields() + array(
					'distance' => WBWQQ_Kit::distance_field(),
					'base'     => array( 'type' => 'text', 'label' => __( 'Address of vehicle pages', 'wbw-qq-slug' ), 'default' => 'inventory', 'max' => 60, 'help' => __( 'The word before the name of the vehicle in the address. Change it before you share links: old addresses stop working.', 'wbw-qq-slug' ) ),
					'page'     => array( 'type' => 'page', 'label' => __( 'Page with your list', 'wbw-qq-slug' ), 'help' => __( 'Each vehicle page then gets a link back to all vehicles.', 'wbw-qq-slug' ) ),
					'note'     => array( 'type' => 'area', 'label' => __( 'Note on vehicle pages', 'wbw-qq-slug' ), 'default' => __( 'Details can change. Please check price and equipment with us before you buy.', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
				),
			),
			'inquiry' => array(
				'label'  => __( 'Inquiry form', 'wbw-qq-slug' ),
				'fields' => array(
					'form' => array( 'type' => 'check', 'label' => __( 'Form', 'wbw-qq-slug' ), 'text' => __( 'Show an inquiry form on every vehicle page', 'wbw-qq-slug' ), 'default' => 1 ),
				) + WBWQQ_Kit::mail_fields( __( 'Thank you. We received your question and will answer soon.', 'wbw-qq-slug' ) ),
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
		$show = array( 'yes' => __( 'Yes', 'wbw-qq-slug' ), 'no' => __( 'No', 'wbw-qq-slug' ) );
		return array(
			'wbw_vehicle_inventory' => array(
				'title'    => __( 'WBW Vehicle Inventory', 'wbw-qq-slug' ),
				'about'    => __( 'Your vehicles with search, filters and sorting.', 'wbw-qq-slug' ),
				'call'     => array( __CLASS__, 'inventory' ),
				'examples' => array( '[wbw_vehicle_inventory featured="yes" search="no" per_page="4" columns="4"]', '[wbw_vehicle_inventory condition="used" sort="price_asc"]' ),
				'atts'     => array(
					'title'     => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'make'      => array( __( 'Only this make', 'wbw-qq-slug' ), '' ),
					'model'     => array( __( 'Only this model', 'wbw-qq-slug' ), '' ),
					'body'      => array( __( 'Only this body style', 'wbw-qq-slug' ), '' ),
					'condition' => array( __( 'Only this condition', 'wbw-qq-slug' ), '', self::types()[ self::VEHICLE ]['fields']['condition']['options'] ),
					'featured'  => array( __( 'Only featured vehicles', 'wbw-qq-slug' ), '', $show ),
					'search'    => array( __( 'Search and filters', 'wbw-qq-slug' ), '', $show ),
					'sort'      => array( __( 'Order', 'wbw-qq-slug' ), '', self::sorts() ),
					'view'      => array( __( 'View', 'wbw-qq-slug' ), '', array( 'grid' => __( 'Grid', 'wbw-qq-slug' ), 'list' => __( 'List', 'wbw-qq-slug' ) ) ),
					'per_page'  => array( __( 'Vehicles per page', 'wbw-qq-slug' ), __( '1 to 100', 'wbw-qq-slug' ) ),
					'columns'   => array( __( 'Columns', 'wbw-qq-slug' ), '', array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' ) ),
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
			'search'  => __( 'Make, model, colour, feature or stock number', 'wbw-qq-slug' ),
			'where'   => WBWQQ_Kit::opt( 'sold' ) ? array() : array( array( 'relation' => 'OR', array( 'key' => '_wbwqq_status', 'value' => 'sold', 'compare' => '!=' ), array( 'key' => '_wbwqq_status', 'compare' => 'NOT EXISTS' ) ) ),
			'noun'    => static function ( $n ) {
				/* translators: %s: number of vehicles */
				return sprintf( _n( '%s vehicle', '%s vehicles', $n, 'wbw-qq-slug' ), number_format_i18n( $n ) );
			},
			'card'    => array( __CLASS__, 'card' ),
		);
	}

	public static function inventory( $atts ) {
		$atts = array_map( 'strval', (array) $atts );
		return WBWQQ_Browse::render( $atts, WBWQQ_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWQQ_Kit::opt( 'title' ) ) );
	}

	private static function badge( $id ) {
		$status = WBWQQ_Records::get( $id, 'status' );
		if ( 'sold' === $status ) {
			return WBWQQ_Kit::badge( WBWQQ_Records::show( $id, 'status' ), 'bad' );
		}
		$out = WBWQQ_Records::get( $id, 'featured' ) ? WBWQQ_Kit::badge( __( 'Featured', 'wbw-qq-slug' ) ) : '';
		return $out . ( in_array( $status, array( 'reserved', 'order' ), true ) ? WBWQQ_Kit::badge( WBWQQ_Records::show( $id, 'status' ), 'warn' ) : '' );
	}

	private static function price( $id ) {
		$p   = WBWQQ_Records::get( $id, 'price' );
		$old = WBWQQ_Records::get( $id, 'old_price' );
		if ( '' === $p ) {
			return '<p class="wbwqq-price">' . esc_html__( 'Price on request', 'wbw-qq-slug' ) . '</p>';
		}
		return '<p class="wbwqq-price">' . esc_html( WBWQQ_Kit::money( $p ) ) . ( '' !== $old && (float) $old > (float) $p ? ' <s><span class="wbwqq-sr">' . esc_html__( 'Earlier price:', 'wbw-qq-slug' ) . '</span> ' . esc_html( WBWQQ_Kit::money( $old ) ) . '</s>' : '' ) . '</p>';
	}

	public static function card( $id, $level ) {
		return WBWQQ_Single::card_picture( $id, self::badge( $id ) ) . '<div class="wbwqq-text"><h' . $level . '><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( WBWQQ_Kit::name( $id ) ) . '</a></h' . $level . '>' . self::price( $id ) . WBWQQ_Kit::facts( WBWQQ_Records::rows( $id, array( 'mileage', 'fuel', 'transmission', 'condition' ) ) ) . '</div>';
	}

	/* ------------------------------------------------------------ one vehicle */

	public static function single( $id, $content ) {
		$sold  = 'sold' === WBWQQ_Records::get( $id, 'status' );
		$badge = self::badge( $id );
		$out   = WBWQQ_Kit::open( 'wbwqq-one' ) . WBWQQ_Single::back_link( (int) WBWQQ_Kit::opt( 'page' ), __( 'All vehicles', 'wbw-qq-slug' ) );
		$out  .= WBWQQ_Single::gallery( $id ) . '<div class="wbwqq-head">' . self::price( $id ) . ( $badge ? '<p>' . $badge . '</p>' : '' ) . '</div>';
		$out  .= WBWQQ_Kit::facts( WBWQQ_Records::rows( $id, array( 'year', 'mileage', 'condition', 'fuel', 'transmission', 'drivetrain', 'body', 'colour' ) ), 'is-box' );
		$out  .= WBWQQ_Kit::close() . ( '' !== trim( $content ) ? $content : '' ) . WBWQQ_Kit::open( 'wbwqq-one' );
		$out  .= WBWQQ_Single::specs( WBWQQ_Records::rows( $id, array( 'make', 'model', 'trim', 'year', 'engine', 'doors', 'seats', 'stock', 'location' ) ), __( 'Details', 'wbw-qq-slug' ) );
		$list  = array_filter( explode( "\n", (string) WBWQQ_Records::get( $id, 'features' ) ) );
		if ( $list ) {
			$out .= '<section class="wbwqq-specs"><h2>' . esc_html__( 'Equipment and features', 'wbw-qq-slug' ) . '</h2><ul class="wbwqq-have"><li>' . implode( '</li><li>', array_map( 'esc_html', $list ) ) . '</li></ul></section>';
		}
		if ( $sold ) {
			$out .= '<p class="wbwqq-say">' . esc_html__( 'This vehicle is sold.', 'wbw-qq-slug' ) . '</p>';
		} elseif ( WBWQQ_Kit::opt( 'form' ) ) {
			/* translators: %s: vehicle */
			$ask  = sprintf( __( 'Hello, I am interested in the %s.', 'wbw-qq-slug' ), WBWQQ_Kit::name( $id ) );
			$out .= '<section class="wbwqq-panel" id="wbwqq-ask"><h2>' . esc_html__( 'Ask about this vehicle', 'wbw-qq-slug' ) . '</h2>' . WBWQQ_Forms::render( 'inquiry', array( 'message' => $ask ), array( 'vehicle' => $id ), array( 'more' => WBWQQ_Kit::whatsapp( $ask . ' ' . get_permalink( $id ) ) ) ) . '</section>';
		}
		$note = WBWQQ_Kit::opt( 'note' );
		return $out . ( '' !== $note ? '<p class="wbwqq-note">' . esc_html( $note ) . '</p>' : '' ) . WBWQQ_Kit::close();
	}

	/* ------------------------------------------------------------ inquiries */

	public static function forms() {
		return array(
			'inquiry' => array(
				'button' => __( 'Send question', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Forms::person() + array(
					'message' => array( 'type' => 'area', 'label' => __( 'Your question', 'wbw-qq-slug' ), 'required' => true, 'max' => 3000 ),
				),
				'call'   => array( __CLASS__, 'inquire' ),
			),
		);
	}

	public static function inquire( $v, $raw ) {
		$id = isset( $raw['vehicle'] ) ? absint( $raw['vehicle'] ) : 0;
		if ( self::VEHICLE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || 'sold' === WBWQQ_Records::get( $id, 'status' ) || ! WBWQQ_Kit::opt( 'form' ) ) {
			return new WP_Error( 'wbwqq', __( 'This vehicle is not available any more.', 'wbw-qq-slug' ) );
		}
		$entry = WBWQQ_Records::add( self::INQUIRY, array( 'status' => 'new', 'vehicle' => (string) $id ) + $v );
		if ( is_wp_error( $entry ) ) {
			return new WP_Error( 'wbwqq', __( 'Your question could not be saved. Please call us.', 'wbw-qq-slug' ) );
		}
		$name = WBWQQ_Kit::name( $id );
		WBWQQ_Forms::announce(
			$entry,
			/* translators: %s: vehicle */
			sprintf( __( 'Question about %s', 'wbw-qq-slug' ), $name ),
			WBWQQ_Records::rows( $entry, array(), array( 'status', 'note' ) ),
			$v['email'],
			/* translators: %s: vehicle */
			sprintf( __( 'Your question about %s', 'wbw-qq-slug' ), $name ),
			WBWQQ_Kit::opt( 'thanks' )
		);
		return array( 'message' => WBWQQ_Kit::opt( 'thanks' ) );
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::inventory( array( 'per_page' => '2', 'columns' => '2' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set currency and distance', 'wbw-qq-slug' ), __( 'On the Vehicles tab, choose your currency sign and kilometres or miles.', 'wbw-qq-slug' ) ),
			array( __( 'Add vehicles', 'wbw-qq-slug' ), __( 'Vehicle Inventory → Add: Vehicle. Choose the main picture on the right and add more below. Or fill in the CSV template under Import / Export.', 'wbw-qq-slug' ) ),
			array( __( 'Show the list', 'wbw-qq-slug' ), __( 'Add the “WBW Vehicle Inventory” block or the shortcode to a page.', 'wbw-qq-slug' ) ),
			array( __( 'Choose that page', 'wbw-qq-slug' ), __( 'On the Vehicles tab, choose the page with your list. Vehicle pages then link back to it.', 'wbw-qq-slug' ) ),
			array( __( 'Answer inquiries', 'wbw-qq-slug' ), __( 'Questions arrive by e-mail and under Vehicle Inventory → Inquiries, where you can set a status and write notes.', 'wbw-qq-slug' ) ),
			array( __( 'Mark sold vehicles', 'wbw-qq-slug' ), __( 'Change Availability to Sold. The vehicle leaves the list, or stays with a label if you like.', 'wbw-qq-slug' ) ),
		);
	}
}
