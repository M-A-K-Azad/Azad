<?php
/**
 * Vehicles: post type, fields, units, options, saving and searching.
 *
 * Measurements are stored in one base unit (hp, Nm, mm, liters, kg, km/L, km),
 * so the owner can change the units of the website at any time.
 *
 * @package WBWVehicleSpecs
 */

defined( 'ABSPATH' ) || exit;

class WBWVS_Data {

	const OPTION = 'wbwvs_settings';
	const TYPE   = 'wbwvs_vehicle';
	const MAKE   = 'wbwvs_make';
	const FACETS = 'wbwvs_facets';

	/** True while this class saves a vehicle itself. */
	private static $busy = false;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'status_changed' ), 10, 3 );
		add_action( 'deleted_post', array( __CLASS__, 'forget' ), 10, 0 );
		add_action( 'edited_' . self::MAKE, array( __CLASS__, 'make_renamed' ) );
		add_action( 'delete_' . self::MAKE, array( __CLASS__, 'make_deleted' ), 10, 4 );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'units'       => 'metric',
			'power'       => 'hp',
			'economy'     => 'auto',
			'both'        => 0,
			'title'       => __( 'Vehicle Specifications', 'wbw-vehicle-specification-database' ),
			'search'      => 1,
			'filters'     => array( 'make', 'model', 'year' ),
			'sort'        => 'featured',
			'per_page'    => 12,
			'columns'     => 3,
			'base'        => 'vehicles',
			'page'        => 0,
			'facts'       => 1,
			'source'      => 1,
			'note'        => __( 'Specifications can differ by country and equipment. Check them with the maker or dealer before you buy.', 'wbw-vehicle-specification-database' ),
			'accent'      => '#0f766e',
			'background'  => '#ffffff',
			'text'        => '#111827',
			'delete_data' => 0,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	public static function sorts() {
		return array(
			'featured' => __( 'Featured first', 'wbw-vehicle-specification-database' ),
			'newest'   => __( 'Newest year first', 'wbw-vehicle-specification-database' ),
			'oldest'   => __( 'Oldest year first', 'wbw-vehicle-specification-database' ),
			'name'     => __( 'Make and model A–Z', 'wbw-vehicle-specification-database' ),
		);
	}

	/* ------------------------------------------------------------ units */

	/** Unit => symbol, size in the base unit of its kind, decimals, fuel per distance? */
	public static function units() {
		return array(
			'power'    => array(
				'hp' => array( __( 'hp', 'wbw-vehicle-specification-database' ), 1, 1 ),
				'ps' => array( __( 'PS', 'wbw-vehicle-specification-database' ), 0.73549875 / 0.745699871582270, 1 ),
				'kw' => array( __( 'kW', 'wbw-vehicle-specification-database' ), 1 / 0.745699871582270, 1 ),
			),
			'torque'   => array(
				'nm'   => array( __( 'Nm', 'wbw-vehicle-specification-database' ), 1, 1 ),
				'lbft' => array( __( 'lb-ft', 'wbw-vehicle-specification-database' ), 1.3558179483314, 1 ),
			),
			'length'   => array(
				'mm' => array( __( 'mm', 'wbw-vehicle-specification-database' ), 1, 0 ),
				'in' => array( __( 'in', 'wbw-vehicle-specification-database' ), 25.4, 1 ),
			),
			'volume'   => array(
				'l'    => array( __( 'L', 'wbw-vehicle-specification-database' ), 1, 0 ),
				'cuft' => array( __( 'cu ft', 'wbw-vehicle-specification-database' ), 28.316846592, 1 ),
			),
			'tank'     => array(
				'l'     => array( __( 'L', 'wbw-vehicle-specification-database' ), 1, 1 ),
				'usgal' => array( __( 'US gal', 'wbw-vehicle-specification-database' ), 3.785411784, 1 ),
				'ukgal' => array( __( 'UK gal', 'wbw-vehicle-specification-database' ), 4.54609, 1 ),
			),
			'weight'   => array(
				'kg' => array( __( 'kg', 'wbw-vehicle-specification-database' ), 1, 0 ),
				'lb' => array( __( 'lb', 'wbw-vehicle-specification-database' ), 0.45359237, 0 ),
			),
			'economy'  => array(
				'kml'    => array( __( 'km/L', 'wbw-vehicle-specification-database' ), 1, 1 ),
				'l100km' => array( __( 'L/100 km', 'wbw-vehicle-specification-database' ), 100, 1, true ),
				'usmpg'  => array( __( 'US MPG', 'wbw-vehicle-specification-database' ), 1.609344 / 3.785411784, 1 ),
				'ukmpg'  => array( __( 'UK MPG', 'wbw-vehicle-specification-database' ), 1.609344 / 4.54609, 1 ),
			),
			'distance' => array(
				'km' => array( __( 'km', 'wbw-vehicle-specification-database' ), 1, 0 ),
				'mi' => array( __( 'mi', 'wbw-vehicle-specification-database' ), 1.609344, 0 ),
			),
			'engine'   => array( 'cc' => array( __( 'cc', 'wbw-vehicle-specification-database' ), 1, 0 ) ),
			'energy'   => array( 'kwh' => array( __( 'kWh', 'wbw-vehicle-specification-database' ), 1, 1 ) ),
		);
	}

	/** The unit of this website for a kind of measurement. */
	public static function unit( $kind ) {
		$o = self::options();
		if ( 'power' === $kind ) {
			return $o['power'];
		}
		if ( 'economy' === $kind && 'auto' !== $o['economy'] ) {
			return $o['economy'];
		}
		$sets = array(
			'metric' => array( 'torque' => 'nm', 'length' => 'mm', 'volume' => 'l', 'tank' => 'l', 'weight' => 'kg', 'economy' => 'l100km', 'distance' => 'km' ),
			'us'     => array( 'torque' => 'lbft', 'length' => 'in', 'volume' => 'cuft', 'tank' => 'usgal', 'weight' => 'lb', 'economy' => 'usmpg', 'distance' => 'mi' ),
			'uk'     => array( 'torque' => 'lbft', 'length' => 'mm', 'volume' => 'l', 'tank' => 'l', 'weight' => 'kg', 'economy' => 'ukmpg', 'distance' => 'mi' ),
		);
		return isset( $sets[ $o['units'] ][ $kind ] ) ? $sets[ $o['units'] ][ $kind ] : key( self::units()[ $kind ] );
	}

	public static function to_base( $n, $kind, $unit ) {
		$u = self::units()[ $kind ][ $unit ];
		return empty( $u[3] ) ? $n * $u[1] : $u[1] / $n;
	}

	public static function from_base( $n, $kind, $unit ) {
		$u = self::units()[ $kind ][ $unit ];
		return empty( $u[3] ) ? $n / $u[1] : $u[1] / $n;
	}

	/** "1,998", "7,8" or "7.8" → number, else null. A comma before exactly three digits separates thousands. */
	public static function number( $text ) {
		$t = is_scalar( $text ) ? preg_replace( '/\s+/u', '', (string) $text ) : '';
		$t = preg_match( '/^[1-9]\d{0,2}(,\d{3})+(\.\d+)?$/D', (string) $t ) ? str_replace( ',', '', $t ) : preg_replace( '/,/', '.', (string) $t, 1 );
		return preg_match( '/^(\d+\.?\d*|\.\d+)$/D', $t ) && strlen( $t ) < 16 ? (float) $t : null;
	}

	/** 4620.5 → "4,620.5": rounded, without zeros at the end. */
	public static function format( $n, $decimals, $comma = ',' ) {
		$t = number_format( $n * ( 1 + 1e-12 ), $decimals, '.', $comma );
		return $decimals ? rtrim( rtrim( $t, '0' ), '.' ) : $t;
	}

	/** A stored measurement with its unit: "4,620 mm", or "4,620 mm (181.9 in)" when both are shown. */
	public static function measure( $n, $kind ) {
		$units = self::units()[ $kind ];
		$unit  = self::unit( $kind );
		$show  = static function ( $id ) use ( $n, $kind, $units ) {
			$v = self::from_base( $n, $kind, $id );
			return self::format( $v, $v < 1 ? 2 : $units[ $id ][2] ) . ' ' . $units[ $id ][0];
		};
		if ( 'engine' === $kind ) {
			/* translators: 1: engine size in cc, 2: engine size in liters */
			return sprintf( __( '%1$s (%2$s L)', 'wbw-vehicle-specification-database' ), $show( 'cc' ), number_format( $n / 1000 * ( 1 + 1e-12 ), 1 ) );
		}
		$pairs = array( 'hp' => 'kw', 'ps' => 'kw', 'kw' => 'hp', 'nm' => 'lbft', 'lbft' => 'nm', 'mm' => 'in', 'in' => 'mm', 'usgal' => 'l', 'cuft' => 'l', 'kg' => 'lb', 'lb' => 'kg', 'km' => 'mi', 'mi' => 'km', 'l100km' => 'usmpg', 'kml' => 'l100km', 'usmpg' => 'l100km', 'ukmpg' => 'l100km' );
		$pairs['l'] = 'tank' === $kind ? 'usgal' : 'cuft';
		return $show( $unit ) . ( self::options()['both'] && isset( $pairs[ $unit ] ) ? ' (' . $show( $pairs[ $unit ] ) . ')' : '' );
	}

	/* ------------------------------------------------------------ fields */

	public static function groups() {
		return array(
			'vehicle'  => __( 'Vehicle', 'wbw-vehicle-specification-database' ),
			'engine'   => __( 'Engine and performance', 'wbw-vehicle-specification-database' ),
			'economy'  => __( 'Fuel and economy', 'wbw-vehicle-specification-database' ),
			'exterior' => __( 'Exterior dimensions', 'wbw-vehicle-specification-database' ),
			'interior' => __( 'Interior and cargo', 'wbw-vehicle-specification-database' ),
			'safety'   => __( 'Safety', 'wbw-vehicle-specification-database' ),
			'more'     => __( 'Additional specifications', 'wbw-vehicle-specification-database' ),
		);
	}

	/**
	 * Field => label, group, type, and for a measurement its kind, highest value in the base unit.
	 * Types: text, number (measurement), whole, choice, lines, pairs. Other plugins can add fields with the filter.
	 */
	public static function fields() {
		static $fields = null;
		if ( null !== $fields ) {
			return $fields;
		}
		$n      = static function ( $label, $group, $kind, $max ) {
			return array( 'label' => $label, 'group' => $group, 'type' => 'number', 'kind' => $kind, 'max' => $max );
		};
		$t      = static function ( $label, $group, $type = 'text', $more = array() ) {
			return array( 'label' => $label, 'group' => $group, 'type' => $type ) + $more;
		};
		$fields = array(
			'make'          => $t( __( 'Make', 'wbw-vehicle-specification-database' ), 'vehicle', 'text', array( 'required' => true ) ),
			'model'         => $t( __( 'Model', 'wbw-vehicle-specification-database' ), 'vehicle', 'text', array( 'required' => true ) ),
			'year'          => $t( __( 'Year', 'wbw-vehicle-specification-database' ), 'vehicle', 'whole', array( 'required' => true, 'min' => 1886, 'max' => (int) gmdate( 'Y' ) + 2 ) ),
			'trim'          => $t( __( 'Trim / variant', 'wbw-vehicle-specification-database' ), 'vehicle' ),
			'body'          => $t( __( 'Body style', 'wbw-vehicle-specification-database' ), 'vehicle', 'text', array( 'suggest' => true ) ),
			'doors'         => $t( __( 'Doors', 'wbw-vehicle-specification-database' ), 'vehicle', 'whole', array( 'min' => 1, 'max' => 20 ) ),
			'seats'         => $t( __( 'Seats', 'wbw-vehicle-specification-database' ), 'vehicle', 'whole', array( 'min' => 1, 'max' => 100 ) ),
			'price'         => $t( __( 'Price', 'wbw-vehicle-specification-database' ), 'vehicle', 'text', array( 'help' => __( 'With the currency, for example the maker’s list price.', 'wbw-vehicle-specification-database' ) ) ),
			'engine'        => $t( __( 'Engine type', 'wbw-vehicle-specification-database' ), 'engine', 'text', array( 'help' => __( 'For example inline-4 turbo.', 'wbw-vehicle-specification-database' ) ) ),
			'displacement'  => $n( __( 'Displacement', 'wbw-vehicle-specification-database' ), 'engine', 'engine', 100000 ),
			'cylinders'     => $t( __( 'Cylinders', 'wbw-vehicle-specification-database' ), 'engine', 'whole', array( 'min' => 1, 'max' => 32 ) ),
			'power'         => $n( __( 'Horsepower', 'wbw-vehicle-specification-database' ), 'engine', 'power', 10000 ),
			'torque'        => $n( __( 'Torque', 'wbw-vehicle-specification-database' ), 'engine', 'torque', 50000 ),
			'transmission'  => $t( __( 'Transmission', 'wbw-vehicle-specification-database' ), 'engine', 'text', array( 'suggest' => true ) ),
			'drivetrain'    => $t(
				__( 'Drivetrain', 'wbw-vehicle-specification-database' ),
				'engine',
				'choice',
				array(
					'options' => array(
						'fwd' => array( __( 'Front-wheel drive (FWD)', 'wbw-vehicle-specification-database' ), 'front front_wheel_drive' ),
						'rwd' => array( __( 'Rear-wheel drive (RWD)', 'wbw-vehicle-specification-database' ), 'rear rear_wheel_drive' ),
						'awd' => array( __( 'All-wheel drive (AWD)', 'wbw-vehicle-specification-database' ), 'all all_wheel_drive' ),
						'4wd' => array( __( 'Four-wheel drive (4WD)', 'wbw-vehicle-specification-database' ), '4x4 four_wheel_drive' ),
					),
				)
			),
			'fuel'          => $t(
				__( 'Fuel type', 'wbw-vehicle-specification-database' ),
				'economy',
				'choice',
				array(
					'options' => array(
						'petrol'   => array( __( 'Petrol / gasoline', 'wbw-vehicle-specification-database' ), 'gasoline gas petrol_gasoline' ),
						'diesel'   => array( __( 'Diesel', 'wbw-vehicle-specification-database' ), '' ),
						'hybrid'   => array( __( 'Hybrid', 'wbw-vehicle-specification-database' ), 'hev full_hybrid' ),
						'phev'     => array( __( 'Plug-in hybrid', 'wbw-vehicle-specification-database' ), 'plug_in_hybrid plugin_hybrid' ),
						'electric' => array( __( 'Electric', 'wbw-vehicle-specification-database' ), 'ev bev' ),
						'flex'     => array( __( 'Flex fuel', 'wbw-vehicle-specification-database' ), 'e85 flex_fuel' ),
						'lpg'      => array( __( 'LPG', 'wbw-vehicle-specification-database' ), 'autogas' ),
						'cng'      => array( __( 'CNG', 'wbw-vehicle-specification-database' ), '' ),
						'hydrogen' => array( __( 'Hydrogen', 'wbw-vehicle-specification-database' ), 'fuel_cell fcev' ),
					),
				)
			),
			'city'          => $n( __( 'Fuel economy, city', 'wbw-vehicle-specification-database' ), 'economy', 'economy', 1000 ),
			'highway'       => $n( __( 'Fuel economy, highway', 'wbw-vehicle-specification-database' ), 'economy', 'economy', 1000 ),
			'combined'      => $n( __( 'Fuel economy, combined', 'wbw-vehicle-specification-database' ), 'economy', 'economy', 1000 ),
			'tank'          => $n( __( 'Fuel tank', 'wbw-vehicle-specification-database' ), 'economy', 'tank', 5000 ),
			'battery'       => $n( __( 'Battery capacity', 'wbw-vehicle-specification-database' ), 'economy', 'energy', 5000 ),
			'range'         => $n( __( 'Electric range', 'wbw-vehicle-specification-database' ), 'economy', 'distance', 5000 ),
			'length'        => $n( __( 'Length', 'wbw-vehicle-specification-database' ), 'exterior', 'length', 50000 ),
			'width'         => $n( __( 'Width', 'wbw-vehicle-specification-database' ), 'exterior', 'length', 10000 ),
			'height'        => $n( __( 'Height', 'wbw-vehicle-specification-database' ), 'exterior', 'length', 10000 ),
			'wheelbase'     => $n( __( 'Wheelbase', 'wbw-vehicle-specification-database' ), 'exterior', 'length', 30000 ),
			'clearance'     => $n( __( 'Ground clearance', 'wbw-vehicle-specification-database' ), 'exterior', 'length', 5000 ),
			'weight'        => $n( __( 'Curb weight', 'wbw-vehicle-specification-database' ), 'exterior', 'weight', 100000 ),
			'front_head'    => $n( __( 'Front headroom', 'wbw-vehicle-specification-database' ), 'interior', 'length', 5000 ),
			'front_leg'     => $n( __( 'Front legroom', 'wbw-vehicle-specification-database' ), 'interior', 'length', 5000 ),
			'front_shoulder' => $n( __( 'Front shoulder room', 'wbw-vehicle-specification-database' ), 'interior', 'length', 5000 ),
			'rear_head'     => $n( __( 'Rear headroom', 'wbw-vehicle-specification-database' ), 'interior', 'length', 5000 ),
			'rear_leg'      => $n( __( 'Rear legroom', 'wbw-vehicle-specification-database' ), 'interior', 'length', 5000 ),
			'rear_shoulder' => $n( __( 'Rear shoulder room', 'wbw-vehicle-specification-database' ), 'interior', 'length', 5000 ),
			'cargo'         => $n( __( 'Cargo capacity', 'wbw-vehicle-specification-database' ), 'interior', 'volume', 100000 ),
			'cargo_max'     => $n( __( 'Cargo capacity, seats folded', 'wbw-vehicle-specification-database' ), 'interior', 'volume', 100000 ),
			'rating'        => $t( __( 'Safety rating', 'wbw-vehicle-specification-database' ), 'safety', 'text', array( 'help' => __( 'Name the organization and the year of the test.', 'wbw-vehicle-specification-database' ) ) ),
			'safety'        => $t( __( 'Safety features', 'wbw-vehicle-specification-database' ), 'safety', 'lines', array( 'help' => __( 'One feature per line.', 'wbw-vehicle-specification-database' ) ) ),
			'extra'         => $t( __( 'Additional specifications', 'wbw-vehicle-specification-database' ), 'more', 'pairs', array( 'help' => __( 'One per line, with a colon between the name and the value. For example Towing capacity: 1500 kg', 'wbw-vehicle-specification-database' ) ) ),
			'source'        => $t( __( 'Source of the data', 'wbw-vehicle-specification-database' ), 'more', 'text', array( 'help' => __( 'For example the maker’s brochure. It helps you check the numbers later.', 'wbw-vehicle-specification-database' ) ) ),
		);
		$fields = (array) apply_filters( 'wbwvs_fields', $fields );
		return $fields;
	}

	/* ------------------------------------------------------------ post type */

	public static function register() {
		load_plugin_textdomain( 'wbw-vehicle-specification-database', false, dirname( plugin_basename( WBWVS_FILE ) ) . '/languages' );
		self::register_types();
		$base = self::base();
		if ( get_option( 'wbwvs_rules' ) !== $base ) {
			update_option( 'wbwvs_rules', $base );
			add_action( 'wp_loaded', 'flush_rewrite_rules' );
		}
	}

	private static function base() {
		$base = sanitize_title( self::options()['base'] );
		return $base ? $base : 'vehicles';
	}

	public static function register_types() {
		register_taxonomy(
			self::MAKE,
			self::TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Makes', 'wbw-vehicle-specification-database' ),
					'singular_name' => __( 'Make', 'wbw-vehicle-specification-database' ),
					'add_new_item'  => __( 'Add make', 'wbw-vehicle-specification-database' ),
					'edit_item'     => __( 'Edit make', 'wbw-vehicle-specification-database' ),
					'update_item'   => __( 'Update make', 'wbw-vehicle-specification-database' ),
					'search_items'  => __( 'Search makes', 'wbw-vehicle-specification-database' ),
					'not_found'     => __( 'No makes yet. They are added when you add a vehicle.', 'wbw-vehicle-specification-database' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => false,
				'show_tagcloud'     => false,
				'show_admin_column' => false,
				'meta_box_cb'       => false,
				'show_in_quick_edit' => false,
				'rewrite'           => false,
			)
		);
		register_post_type(
			self::TYPE,
			array(
				'labels'       => array(
					'name'                  => __( 'Vehicles', 'wbw-vehicle-specification-database' ),
					'singular_name'         => __( 'Vehicle', 'wbw-vehicle-specification-database' ),
					'menu_name'             => __( 'Vehicle Specs', 'wbw-vehicle-specification-database' ),
					'all_items'             => __( 'All vehicles', 'wbw-vehicle-specification-database' ),
					'add_new'               => __( 'Add vehicle', 'wbw-vehicle-specification-database' ),
					'add_new_item'          => __( 'Add vehicle', 'wbw-vehicle-specification-database' ),
					'new_item'              => __( 'New vehicle', 'wbw-vehicle-specification-database' ),
					'edit_item'             => __( 'Edit vehicle', 'wbw-vehicle-specification-database' ),
					'view_item'             => __( 'View vehicle', 'wbw-vehicle-specification-database' ),
					'search_items'          => __( 'Search vehicles', 'wbw-vehicle-specification-database' ),
					'not_found'             => __( 'No vehicles yet.', 'wbw-vehicle-specification-database' ),
					'not_found_in_trash'    => __( 'No vehicles in the Trash.', 'wbw-vehicle-specification-database' ),
					'featured_image'        => __( 'Main picture', 'wbw-vehicle-specification-database' ),
					'set_featured_image'    => __( 'Choose main picture', 'wbw-vehicle-specification-database' ),
					'remove_featured_image' => __( 'Remove main picture', 'wbw-vehicle-specification-database' ),
					'use_featured_image'    => __( 'Use as main picture', 'wbw-vehicle-specification-database' ),
				),
				'public'       => true,
				'has_archive'  => false,
				'menu_icon'    => 'dashicons-car',
				'menu_position' => 26,
				'supports'     => array( 'editor', 'thumbnail' ),
				'taxonomies'   => array( self::MAKE ),
				'rewrite'      => array(
					'slug'       => self::base(),
					'with_front' => false,
				),
				'map_meta_cap' => true,
				'show_in_rest' => false,
			)
		);
	}

	/* ------------------------------------------------------------ reading */

	/** One stored value: a number in the base unit, or text. '' when there is none. */
	public static function value( $id, $key ) {
		if ( 'make' === $key ) {
			$terms = get_the_terms( $id, self::MAKE );
			return is_array( $terms ) && $terms ? html_entity_decode( $terms[0]->name, ENT_QUOTES, 'UTF-8' ) : '';
		}
		return (string) get_post_meta( $id, '_wbwvs_' . $key, true );
	}

	/** One value as visitors read it. Lines and pairs give an array. */
	public static function display( $id, $key ) {
		$f = self::fields()[ $key ];
		$v = self::value( $id, $key );
		if ( '' === $v ) {
			return in_array( $f['type'], array( 'lines', 'pairs' ), true ) ? array() : '';
		}
		switch ( $f['type'] ) {
			case 'number':
				return self::measure( (float) $v, $f['kind'] );
			case 'choice':
				return isset( $f['options'][ $v ] ) ? $f['options'][ $v ][0] : '';
			case 'lines':
				return array_filter( array_map( 'trim', explode( "\n", $v ) ), 'strlen' );
			case 'pairs':
				$out = array();
				foreach ( array_filter( array_map( 'trim', explode( "\n", $v ) ), 'strlen' ) as $line ) {
					$p     = array_map( 'trim', explode( ':', $line, 2 ) );
					$out[] = isset( $p[1] ) && '' !== $p[0] ? $p : array( '', $line );
				}
				return $out;
		}
		return $v;
	}

	/** The unit in which the owner types a field: symbol and ID, or null. */
	public static function field_unit( $f ) {
		if ( 'number' !== $f['type'] ) {
			return null;
		}
		$unit = self::unit( $f['kind'] );
		return array( $unit, self::units()[ $f['kind'] ][ $unit ][0] );
	}

	/** A stored value as the owner types it, in the unit of this website. */
	public static function editable( $id, $key ) {
		$f = self::fields()[ $key ];
		$v = self::value( $id, $key );
		if ( '' === $v || 'number' !== $f['type'] ) {
			return $v;
		}
		return self::format( self::from_base( (float) $v, $f['kind'], self::unit( $f['kind'] ) ), 4, '' );
	}

	/** Pictures: the main picture first, then the gallery. */
	public static function images( $id ) {
		$ids = wp_parse_id_list( get_post_meta( $id, '_wbwvs_gallery', true ) );
		array_unshift( $ids, (int) get_post_thumbnail_id( $id ) );
		return array_values( array_filter( array_unique( $ids ), 'wp_attachment_is_image' ) );
	}

	/* ------------------------------------------------------------ saving */

	/** "Plug-in Hybrid" → "plug_in_hybrid". */
	public static function plain( $text ) {
		return trim( preg_replace( '/[^a-z0-9]+/', '_', strtolower( remove_accents( (string) $text ) ) ), '_' );
	}

	/**
	 * Checks one typed value. Returns the value to store, '' for empty, or null when it cannot be used.
	 *
	 * @param string $unit Unit of a measurement; '' is the unit of this website.
	 */
	public static function clean( $key, $raw, $unit = '' ) {
		$f   = self::fields()[ $key ];
		$raw = is_scalar( $raw ) ? wp_check_invalid_utf8( (string) $raw ) : '';
		if ( in_array( $f['type'], array( 'lines', 'pairs' ), true ) ) {
			return trim( str_replace( "\r", '', sanitize_textarea_field( $raw ) ) );
		}
		$raw = trim( sanitize_text_field( $raw ) );
		if ( '' === $raw ) {
			return '';
		}
		switch ( $f['type'] ) {
			case 'whole':
				$n = self::number( 'year' === $key ? $raw : str_replace( ',', '', $raw ) );
				return null !== $n && floor( $n ) === $n && $n >= $f['min'] && $n <= $f['max'] ? (string) (int) $n : null;
			case 'number':
				$n = self::number( $raw );
				if ( ! $n ) {
					return null;
				}
				$n = self::to_base( $n, $f['kind'], $unit ? $unit : self::unit( $f['kind'] ) );
				return $n > 0 && $n <= $f['max'] ? rtrim( rtrim( number_format( $n, 8, '.', '' ), '0' ), '.' ) : null;
			case 'choice':
				$plain = self::plain( $raw );
				foreach ( $f['options'] as $id => $o ) {
					if ( $plain === $id || self::plain( $o[0] ) === $plain || in_array( $plain, explode( ' ', $o[1] ), true ) ) {
						return (string) $id;
					}
				}
				return null;
		}
		return function_exists( 'mb_substr' ) ? mb_substr( $raw, 0, 200 ) : substr( $raw, 0, 200 );
	}

	/**
	 * Stores typed values. Fields that are not in $values stay as they are.
	 *
	 * @param array $values Field => typed text (not slashed).
	 * @param array $units  Field => unit, for a measurement typed in another unit.
	 * @return string[] Labels of the values that could not be used. They keep their earlier value.
	 */
	public static function store( $id, $values, $units = array() ) {
		$bad = array();
		foreach ( self::fields() as $key => $f ) {
			if ( ! array_key_exists( $key, $values ) ) {
				continue;
			}
			$unit = isset( $units[ $key ] ) ? $units[ $key ] : '';
			// Unchanged on the screen: keep the exact stored number.
			if ( 'number' === $f['type'] && ! $unit && is_scalar( $values[ $key ] ) && trim( (string) $values[ $key ] ) === self::editable( $id, $key ) ) {
				continue;
			}
			$v = self::clean( $key, $values[ $key ], $unit );
			if ( null === $v || ( '' === $v && ! empty( $f['required'] ) ) ) {
				$bad[] = $f['label'];
			} elseif ( 'make' === $key ) {
				wp_set_object_terms( $id, array( self::make_id( $v ) ), self::MAKE );
			} elseif ( '' === $v ) {
				delete_post_meta( $id, '_wbwvs_' . $key );
			} else {
				update_post_meta( $id, '_wbwvs_' . $key, wp_slash( $v ) );
			}
		}
		self::index( $id );
		return $bad;
	}

	/** The term of a make; "TOYOTA" finds "Toyota". */
	private static function make_id( $name ) {
		$term = get_term_by( 'name', $name, self::MAKE );
		if ( ! $term ) {
			foreach ( self::makes() as $id => $known ) {
				if ( self::plain( $known ) === self::plain( $name ) && '' !== self::plain( $name ) ) {
					return $id;
				}
			}
			$new = wp_insert_term( wp_slash( $name ), self::MAKE );
			return is_wp_error( $new ) ? (int) $new->get_error_data( 'term_exists' ) : (int) $new['term_id'];
		}
		return (int) $term->term_id;
	}

	/** Every make, also of drafts: term ID => name. */
	public static function makes() {
		$terms = get_terms(
			array(
				'taxonomy'   => self::MAKE,
				'hide_empty' => false,
			)
		);
		$out   = array();
		foreach ( is_array( $terms ) ? $terms : array() as $t ) {
			$out[ $t->term_id ] = html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' );
		}
		return $out;
	}

	public static function complete( $id ) {
		return '' !== self::value( $id, 'make' ) && '' !== self::value( $id, 'model' ) && '' !== self::value( $id, 'year' );
	}

	/** Title, web address and the text that the search looks through. */
	public static function index( $id ) {
		$part = array();
		foreach ( array( 'year', 'make', 'model', 'trim' ) as $key ) {
			$part[ $key ] = self::value( $id, $key );
		}
		$title  = trim( preg_replace( '/\s+/', ' ', implode( ' ', $part ) ) );
		$post   = get_post( $id );
		$change = array();
		if ( $title !== html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' ) ) {
			$change['post_title'] = $title;
		}
		// WordPress uses the number of the post as address while there is no title.
		if ( ( '' === $post->post_name || (string) $id === $post->post_name ) && $title && ! in_array( $post->post_status, array( 'auto-draft', 'draft', 'pending' ), true ) ) {
			$change['post_name'] = sanitize_title( $title );
		}
		if ( $change ) {
			self::$busy = true;
			wp_update_post( wp_slash( array( 'ID' => $id ) + $change ) );
			self::$busy = false;
		}
		$words = array( $title );
		foreach ( array( 'body', 'engine', 'transmission', 'drivetrain', 'fuel' ) as $key ) {
			$words[] = self::display( $id, $key );
		}
		update_post_meta( $id, '_wbwvs_search', wp_slash( self::lower( implode( ' ', $words ) ) ) );
		update_post_meta( $id, '_wbwvs_name', wp_slash( self::lower( trim( $part['make'] . ' ' . $part['model'] . ' ' . $part['trim'] ) ) ) );
		update_post_meta( $id, '_wbwvs_featured', get_post_meta( $id, '_wbwvs_featured', true ) ? '1' : '0' );
		self::forget();
	}

	public static function busy() {
		return self::$busy;
	}

	private static function lower( $text ) {
		$text = remove_accents( $text );
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	public static function set_featured( $id, $on ) {
		update_post_meta( $id, '_wbwvs_featured', $on ? '1' : '0' );
	}

	public static function status_changed( $new, $old, $post ) {
		if ( self::TYPE === $post->post_type ) {
			self::forget();
		}
	}

	public static function forget() {
		delete_transient( self::FACETS );
	}

	public static function make_renamed( $term_id ) {
		$ids = get_objects_in_term( $term_id, self::MAKE );
		foreach ( is_array( $ids ) ? $ids : array() as $id ) {
			clean_object_term_cache( (int) $id, self::TYPE );
			self::index( (int) $id );
		}
	}

	/** Vehicles without a make go back to draft: the directory cannot list them. */
	public static function make_deleted( $term_id, $tt_id, $term, $ids ) {
		foreach ( (array) $ids as $id ) {
			if ( self::TYPE === get_post_type( $id ) ) {
				self::index( (int) $id );
				if ( 'publish' === get_post_status( $id ) ) {
					self::set_status( (int) $id, 'draft' );
				}
			}
		}
	}

	public static function set_status( $id, $status ) {
		self::$busy = true;
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => $status,
			)
		);
		self::$busy = false;
	}

	/* ------------------------------------------------------------ searching */

	/** Published combinations: list of [make slug, make, model, year]. */
	public static function facets() {
		$rows = get_transient( self::FACETS );
		if ( is_array( $rows ) ) {
			return $rows;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- cached in a transient until a vehicle changes.
		$found = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT t.slug, t.name, m.meta_value AS model, y.meta_value AS year
				FROM {$wpdb->posts} p
				JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_wbwvs_model'
				JOIN {$wpdb->postmeta} y ON y.post_id = p.ID AND y.meta_key = '_wbwvs_year'
				JOIN {$wpdb->term_relationships} r ON r.object_id = p.ID
				JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id = r.term_taxonomy_id AND x.taxonomy = %s
				JOIN {$wpdb->terms} t ON t.term_id = x.term_id
				WHERE p.post_type = %s AND p.post_status = 'publish' AND p.post_password = ''",
				self::MAKE,
				self::TYPE
			)
		);
		$rows = array();
		foreach ( (array) $found as $r ) {
			$rows[] = array( $r->slug, html_entity_decode( $r->name, ENT_QUOTES, 'UTF-8' ), $r->model, (int) $r->year );
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				return strnatcasecmp( $a[1], $b[1] ) ? strnatcasecmp( $a[1], $b[1] ) : ( strnatcasecmp( $a[2], $b[2] ) ? strnatcasecmp( $a[2], $b[2] ) : $b[3] - $a[3] );
			}
		);
		set_transient( self::FACETS, $rows, DAY_IN_SECONDS );
		return $rows;
	}

	/** Published vehicles for a set of filters: s, make (slug), model, year, featured, sort, page, per_page. */
	public static function query( $q ) {
		$meta = array(
			'year'     => array( 'key' => '_wbwvs_year', 'type' => 'NUMERIC', 'compare' => 'EXISTS' ),
			'featured' => array( 'key' => '_wbwvs_featured', 'type' => 'NUMERIC', 'compare' => 'EXISTS' ),
			'name'     => array( 'key' => '_wbwvs_name', 'compare' => 'EXISTS' ),
		);
		if ( ! empty( $q['year'] ) ) {
			$meta['year'] = array( 'key' => '_wbwvs_year', 'type' => 'NUMERIC', 'value' => (int) $q['year'] );
		}
		if ( ! empty( $q['featured'] ) ) {
			$meta['featured'] = array( 'key' => '_wbwvs_featured', 'type' => 'NUMERIC', 'value' => 1 );
		}
		if ( ! empty( $q['model'] ) ) {
			$meta['model'] = array( 'key' => '_wbwvs_model', 'value' => $q['model'] );
		}
		$words = isset( $q['s'] ) ? preg_split( '/\s+/u', self::lower( $q['s'] ), -1, PREG_SPLIT_NO_EMPTY ) : array();
		foreach ( array_slice( (array) $words, 0, 8 ) as $word ) {
			$meta[] = array( 'key' => '_wbwvs_search', 'value' => $word, 'compare' => 'LIKE' );
		}
		$orders = array(
			'featured' => array( 'featured' => 'DESC', 'year' => 'DESC', 'name' => 'ASC' ),
			'newest'   => array( 'year' => 'DESC', 'name' => 'ASC' ),
			'oldest'   => array( 'year' => 'ASC', 'name' => 'ASC' ),
			'name'     => array( 'name' => 'ASC', 'year' => 'DESC' ),
		);
		$args   = array(
			'post_type'           => self::TYPE,
			'post_status'         => 'publish',
			'has_password'        => false,
			'ignore_sticky_posts' => true,
			'posts_per_page'      => $q['per_page'],
			'paged'               => max( 1, (int) $q['page'] ),
			'meta_query'          => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'             => ( isset( $orders[ $q['sort'] ] ) ? $orders[ $q['sort'] ] : $orders['featured'] ) + array( 'ID' => 'DESC' ),
		);
		if ( ! empty( $q['make'] ) ) {
			$args['tax_query'] = array( array( 'taxonomy' => self::MAKE, 'field' => 'slug', 'terms' => $q['make'] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		return new WP_Query( $args );
	}

	/** Vehicles with the same year, make, model and trim, in any status except the Trash. */
	public static function find( $year, $make, $model, $trim ) {
		$ids = get_posts(
			array(
				'post_type'   => self::TYPE,
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts' => 1,
				'fields'      => 'ids',
				'orderby'     => 'ID',
				'order'       => 'ASC',
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => '_wbwvs_name', 'value' => self::lower( trim( $make . ' ' . $model . ' ' . $trim ) ) ),
					array( 'key' => '_wbwvs_year', 'value' => (string) $year ),
				),
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}
}
