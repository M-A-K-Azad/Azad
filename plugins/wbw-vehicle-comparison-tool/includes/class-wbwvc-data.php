<?php
/**
 * Where the vehicles come from, how they are found, and how they are compared.
 *
 * Two sources: the WBW Vehicle Specification Database when it is active, or the plugin's own list.
 *
 * @package WBWVehicleComparison
 */

defined( 'ABSPATH' ) || exit;

class WBWVC_Data {

	const OPTION = 'wbwvc_settings';
	const TYPE   = 'wbwvc_vehicle';
	const FACETS = 'wbwvc_facets';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'status_changed' ), 10, 3 );
		add_action( 'deleted_post', array( __CLASS__, 'forget' ), 10, 0 );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'source'      => 'auto',
			'title'       => __( 'Compare vehicles', 'wbw-vehicle-comparison-tool' ),
			'max'         => 4,
			'pictures'    => 1,
			'differences' => 0,
			'print'       => 1,
			'share'       => 1,
			'page'        => 0,
			'hidden'      => array(),
			'best'        => self::default_best(),
			'note'        => __( 'Specifications can differ by country and equipment. Check them with the maker or dealer before you buy.', 'wbw-vehicle-comparison-tool' ),
			'accent'      => '#86198f',
			'background'  => '#ffffff',
			'text'        => '#111827',
			'delete_data' => 0,
		);
	}

	/** Which number is worth marking. Length, weight and the like are left to the reader. */
	private static function default_best() {
		return array( 'price' => 'low' ) + array_fill_keys( array( 'power', 'torque', 'city', 'highway', 'combined', 'range', 'cargo', 'cargo_max', 'front_head', 'front_leg', 'front_shoulder', 'rear_head', 'rear_leg', 'rear_shoulder' ), 'high' );
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	/** For the economy rows "high" means: goes further on the same fuel. */
	public static function is_economy( $key ) {
		return in_array( $key, array( 'city', 'highway', 'combined' ), true );
	}

	/* ------------------------------------------------------------ source */

	/** True when the WBW Vehicle Specification Database is active, with a valid key. */
	public static function has_database() {
		return class_exists( 'WBWVS_Data' ) && post_type_exists( WBWVS_Data::TYPE ) && method_exists( 'WBWVS_Data', 'facets' );
	}

	public static function uses_database() {
		return 'own' !== self::options()['source'] && self::has_database();
	}

	private static function type() {
		return self::uses_database() ? WBWVS_Data::TYPE : self::TYPE;
	}

	/** How many published vehicles can be compared. */
	public static function total() {
		return (int) wp_count_posts( self::type() )->publish;
	}

	/* ------------------------------------------------------------ fields */

	public static function groups() {
		return self::uses_database() ? WBWVS_Data::groups() : self::groups_own();
	}

	public static function groups_own() {
		return array(
			'vehicle'  => __( 'Vehicle', 'wbw-vehicle-comparison-tool' ),
			'engine'   => __( 'Engine and performance', 'wbw-vehicle-comparison-tool' ),
			'economy'  => __( 'Fuel and economy', 'wbw-vehicle-comparison-tool' ),
			'exterior' => __( 'Exterior dimensions', 'wbw-vehicle-comparison-tool' ),
			'interior' => __( 'Interior and cargo', 'wbw-vehicle-comparison-tool' ),
			'safety'   => __( 'Safety', 'wbw-vehicle-comparison-tool' ),
			'more'     => __( 'Additional specifications', 'wbw-vehicle-comparison-tool' ),
		);
	}

	/** Fields of the own list: label, group, type (text, lines, pairs) and how to write it. Keys match the database. */
	public static function own_fields() {
		$f = static function ( $label, $group, $example = '', $type = 'text' ) {
			return array( 'label' => $label, 'group' => $group, 'type' => $type, 'example' => $example );
		};
		return array(
			'make'           => $f( __( 'Make', 'wbw-vehicle-comparison-tool' ), 'vehicle' ),
			'model'          => $f( __( 'Model', 'wbw-vehicle-comparison-tool' ), 'vehicle' ),
			'year'           => $f( __( 'Year', 'wbw-vehicle-comparison-tool' ), 'vehicle' ),
			'trim'           => $f( __( 'Trim / variant', 'wbw-vehicle-comparison-tool' ), 'vehicle' ),
			'body'           => $f( __( 'Body style', 'wbw-vehicle-comparison-tool' ), 'vehicle' ),
			'doors'          => $f( __( 'Doors', 'wbw-vehicle-comparison-tool' ), 'vehicle' ),
			'seats'          => $f( __( 'Seats', 'wbw-vehicle-comparison-tool' ), 'vehicle' ),
			'price'          => $f( __( 'Price', 'wbw-vehicle-comparison-tool' ), 'vehicle', '$0,000' ),
			'engine'         => $f( __( 'Engine type', 'wbw-vehicle-comparison-tool' ), 'engine' ),
			'displacement'   => $f( __( 'Displacement', 'wbw-vehicle-comparison-tool' ), 'engine', '0,000 cc' ),
			'cylinders'      => $f( __( 'Cylinders', 'wbw-vehicle-comparison-tool' ), 'engine' ),
			'power'          => $f( __( 'Horsepower', 'wbw-vehicle-comparison-tool' ), 'engine', '000 hp' ),
			'torque'         => $f( __( 'Torque', 'wbw-vehicle-comparison-tool' ), 'engine', '000 Nm' ),
			'transmission'   => $f( __( 'Transmission', 'wbw-vehicle-comparison-tool' ), 'engine' ),
			'drivetrain'     => $f( __( 'Drivetrain', 'wbw-vehicle-comparison-tool' ), 'engine' ),
			'fuel'           => $f( __( 'Fuel type', 'wbw-vehicle-comparison-tool' ), 'economy' ),
			'city'           => $f( __( 'Fuel economy, city', 'wbw-vehicle-comparison-tool' ), 'economy', '0.0 L/100 km' ),
			'highway'        => $f( __( 'Fuel economy, highway', 'wbw-vehicle-comparison-tool' ), 'economy', '0.0 L/100 km' ),
			'combined'       => $f( __( 'Fuel economy, combined', 'wbw-vehicle-comparison-tool' ), 'economy', '0.0 L/100 km' ),
			'tank'           => $f( __( 'Fuel tank', 'wbw-vehicle-comparison-tool' ), 'economy', '00 L' ),
			'battery'        => $f( __( 'Battery capacity', 'wbw-vehicle-comparison-tool' ), 'economy', '00 kWh' ),
			'range'          => $f( __( 'Electric range', 'wbw-vehicle-comparison-tool' ), 'economy', '000 km' ),
			'length'         => $f( __( 'Length', 'wbw-vehicle-comparison-tool' ), 'exterior', '0,000 mm' ),
			'width'          => $f( __( 'Width', 'wbw-vehicle-comparison-tool' ), 'exterior', '0,000 mm' ),
			'height'         => $f( __( 'Height', 'wbw-vehicle-comparison-tool' ), 'exterior', '0,000 mm' ),
			'wheelbase'      => $f( __( 'Wheelbase', 'wbw-vehicle-comparison-tool' ), 'exterior', '0,000 mm' ),
			'clearance'      => $f( __( 'Ground clearance', 'wbw-vehicle-comparison-tool' ), 'exterior', '000 mm' ),
			'weight'         => $f( __( 'Curb weight', 'wbw-vehicle-comparison-tool' ), 'exterior', '0,000 kg' ),
			'front_head'     => $f( __( 'Front headroom', 'wbw-vehicle-comparison-tool' ), 'interior', '0,000 mm' ),
			'front_leg'      => $f( __( 'Front legroom', 'wbw-vehicle-comparison-tool' ), 'interior', '0,000 mm' ),
			'front_shoulder' => $f( __( 'Front shoulder room', 'wbw-vehicle-comparison-tool' ), 'interior', '0,000 mm' ),
			'rear_head'      => $f( __( 'Rear headroom', 'wbw-vehicle-comparison-tool' ), 'interior', '000 mm' ),
			'rear_leg'       => $f( __( 'Rear legroom', 'wbw-vehicle-comparison-tool' ), 'interior', '000 mm' ),
			'rear_shoulder'  => $f( __( 'Rear shoulder room', 'wbw-vehicle-comparison-tool' ), 'interior', '0,000 mm' ),
			'cargo'          => $f( __( 'Cargo capacity', 'wbw-vehicle-comparison-tool' ), 'interior', '000 L' ),
			'cargo_max'      => $f( __( 'Cargo capacity, seats folded', 'wbw-vehicle-comparison-tool' ), 'interior', '0,000 L' ),
			'rating'         => $f( __( 'Safety rating', 'wbw-vehicle-comparison-tool' ), 'safety' ),
			'safety'         => $f( __( 'Safety features', 'wbw-vehicle-comparison-tool' ), 'safety', __( 'One feature per line. Write the same feature in the same words for every vehicle.', 'wbw-vehicle-comparison-tool' ), 'lines' ),
			'extra'          => $f( __( 'Additional specifications', 'wbw-vehicle-comparison-tool' ), 'more', __( 'One per line, with a colon between the name and the value. For example Towing capacity: 1500 kg', 'wbw-vehicle-comparison-tool' ), 'pairs' ),
		);
	}

	/** Rows that can be compared: field => label, group, type. The name of the vehicle is above the table already. */
	public static function rows() {
		$fields = self::uses_database() ? WBWVS_Data::fields() : self::own_fields();
		return array_diff_key( $fields, array_flip( array( 'make', 'model', 'year', 'trim', 'source' ) ) );
	}

	/* ------------------------------------------------------------ own list */

	public static function register() {
		load_plugin_textdomain( 'wbw-vehicle-comparison-tool', false, dirname( plugin_basename( WBWVC_FILE ) ) . '/languages' );
		self::register_type();
	}

	public static function register_type() {
		register_post_type(
			self::TYPE,
			array(
				'labels'        => array(
					'name'                  => __( 'Vehicles to compare', 'wbw-vehicle-comparison-tool' ),
					'singular_name'         => __( 'Vehicle', 'wbw-vehicle-comparison-tool' ),
					'menu_name'             => __( 'Vehicle Compare', 'wbw-vehicle-comparison-tool' ),
					'all_items'             => __( 'My vehicles', 'wbw-vehicle-comparison-tool' ),
					'add_new'               => __( 'Add vehicle', 'wbw-vehicle-comparison-tool' ),
					'add_new_item'          => __( 'Add vehicle', 'wbw-vehicle-comparison-tool' ),
					'new_item'              => __( 'New vehicle', 'wbw-vehicle-comparison-tool' ),
					'edit_item'             => __( 'Edit vehicle', 'wbw-vehicle-comparison-tool' ),
					'search_items'          => __( 'Search vehicles', 'wbw-vehicle-comparison-tool' ),
					'not_found'             => __( 'No vehicles yet.', 'wbw-vehicle-comparison-tool' ),
					'not_found_in_trash'    => __( 'No vehicles in the Trash.', 'wbw-vehicle-comparison-tool' ),
					'featured_image'        => __( 'Picture', 'wbw-vehicle-comparison-tool' ),
					'set_featured_image'    => __( 'Choose picture', 'wbw-vehicle-comparison-tool' ),
					'remove_featured_image' => __( 'Remove picture', 'wbw-vehicle-comparison-tool' ),
					'use_featured_image'    => __( 'Use as picture', 'wbw-vehicle-comparison-tool' ),
				),
				'public'        => false,
				'show_ui'       => true,
				'menu_icon'     => 'dashicons-columns',
				'menu_position' => 26,
				'supports'      => array( 'thumbnail' ),
				'rewrite'       => false,
				'map_meta_cap'  => true,
				'show_in_rest'  => false,
			)
		);
	}

	public static function value( $id, $key ) {
		return (string) get_post_meta( $id, '_wbwvc_' . $key, true );
	}

	/** Checks one typed value of the own list. Returns '' for empty, null when it cannot be used. */
	public static function clean( $key, $raw ) {
		$raw = is_scalar( $raw ) ? wp_check_invalid_utf8( (string) $raw ) : '';
		if ( 'link' === $key ) {
			return esc_url_raw( trim( $raw ), array( 'http', 'https' ) );
		}
		if ( 'text' !== self::own_fields()[ $key ]['type'] ) {
			return trim( str_replace( "\r", '', sanitize_textarea_field( $raw ) ) );
		}
		$raw = trim( sanitize_text_field( $raw ) );
		if ( 'year' === $key && '' !== $raw ) {
			return preg_match( '/^\d{4}$/D', $raw ) && $raw >= 1886 && $raw <= (int) gmdate( 'Y' ) + 2 ? $raw : null;
		}
		return function_exists( 'mb_substr' ) ? mb_substr( $raw, 0, 200 ) : substr( $raw, 0, 200 );
	}

	/** The texts that the search uses. */
	public static function index( $id ) {
		$v = array();
		foreach ( array( 'year', 'make', 'model', 'trim', 'body', 'engine', 'transmission', 'drivetrain', 'fuel' ) as $key ) {
			$v[ $key ] = self::value( $id, $key );
		}
		update_post_meta( $id, '_wbwvc_search', wp_slash( self::lower( remove_accents( implode( ' ', $v ) ) ) ) );
		update_post_meta( $id, '_wbwvc_name', wp_slash( self::lower( remove_accents( $v['make'] . ' ' . $v['model'] . ' ' . $v['trim'] ) ) ) );
		self::forget();
	}

	public static function status_changed( $new, $old, $post ) {
		if ( self::TYPE === $post->post_type ) {
			self::forget();
		}
	}

	public static function forget() {
		delete_transient( self::FACETS );
	}

	public static function lower( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	}

	/* ------------------------------------------------------------ searching */

	/** Published combinations: list of [make ID, make, model, year]. */
	public static function facets() {
		return self::uses_database() ? WBWVS_Data::facets() : self::own_facets();
	}

	public static function own_facets() {
		$rows = get_transient( self::FACETS );
		if ( is_array( $rows ) ) {
			return $rows;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- cached in a transient until a vehicle changes.
		$found = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT a.meta_value AS make, m.meta_value AS model, y.meta_value AS year
				FROM {$wpdb->posts} p
				JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = '_wbwvc_make'
				JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_wbwvc_model'
				JOIN {$wpdb->postmeta} y ON y.post_id = p.ID AND y.meta_key = '_wbwvc_year'
				WHERE p.post_type = %s AND p.post_status = 'publish' AND p.post_password = ''",
				self::TYPE
			)
		);
		$rows = array();
		foreach ( (array) $found as $r ) {
			$rows[] = array( sanitize_title( $r->make ), $r->make, $r->model, (int) $r->year );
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

	/** Published vehicles for s, make (ID), model, year, page, per_page. */
	public static function query( $q ) {
		if ( self::uses_database() ) {
			return WBWVS_Data::query( $q + array( 'sort' => 'name' ) );
		}
		$meta = array(
			'name' => array( 'key' => '_wbwvc_name', 'compare' => 'EXISTS' ),
			'year' => array( 'key' => '_wbwvc_year', 'type' => 'NUMERIC', 'compare' => 'EXISTS' ),
		);
		if ( ! empty( $q['year'] ) ) {
			$meta['year'] = array( 'key' => '_wbwvc_year', 'type' => 'NUMERIC', 'value' => (int) $q['year'] );
		}
		if ( ! empty( $q['model'] ) ) {
			$meta[] = array( 'key' => '_wbwvc_model', 'value' => $q['model'] );
		}
		if ( ! empty( $q['make'] ) ) {
			$names = array();
			foreach ( self::facets() as $r ) {
				if ( $r[0] === $q['make'] ) {
					$names[] = $r[1];
				}
			}
			$meta[] = array( 'key' => '_wbwvc_make', 'value' => $names ? array_values( array_unique( $names ) ) : array( '' ), 'compare' => 'IN' );
		}
		foreach ( array_slice( (array) preg_split( '/\s+/u', self::lower( remove_accents( $q['s'] ) ), -1, PREG_SPLIT_NO_EMPTY ), 0, 8 ) as $word ) {
			$meta[] = array( 'key' => '_wbwvc_search', 'value' => $word, 'compare' => 'LIKE' );
		}
		return new WP_Query(
			array(
				'post_type'           => self::TYPE,
				'post_status'         => 'publish',
				'has_password'        => false,
				'ignore_sticky_posts' => true,
				'posts_per_page'      => $q['per_page'],
				'paged'               => max( 1, (int) $q['page'] ),
				'meta_query'          => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'             => array( 'name' => 'ASC', 'year' => 'DESC', 'ID' => 'DESC' ),
			)
		);
	}

	/* ------------------------------------------------------------ one vehicle */

	public static function title( $id ) {
		return html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	}

	public static function available( $id ) {
		return $id && self::type() === get_post_type( $id ) && 'publish' === get_post_status( $id ) && '' === (string) get_post( $id )->post_password;
	}

	public static function image( $id ) {
		if ( self::uses_database() ) {
			$images = WBWVS_Data::images( $id );
			return $images ? (int) $images[0] : 0;
		}
		$image = (int) get_post_thumbnail_id( $id );
		return $image && wp_attachment_is_image( $image ) ? $image : 0;
	}

	/** The page about a vehicle, or ''. */
	public static function link( $id ) {
		return self::uses_database() ? (string) get_permalink( $id ) : self::value( $id, 'link' );
	}

	/** The short name for the narrow columns: model and trim. */
	public static function short( $id ) {
		$v = static function ( $key ) use ( $id ) {
			return self::uses_database() ? WBWVS_Data::value( $id, $key ) : self::value( $id, $key );
		};
		return trim( $v( 'model' ) . ' ' . $v( 'trim' ) );
	}

	/**
	 * One field of a vehicle: text for visitors, and the number and unit behind it when it is one.
	 *
	 * @return array{0:string|array,1:float|null,2:string}
	 */
	private static function cell( $id, $key, $f ) {
		if ( ! self::uses_database() ) {
			$v = self::value( $id, $key );
			if ( 'text' !== $f['type'] ) {
				return array( self::split( $v, 'pairs' === $f['type'] ), null, '' );
			}
			$n = self::number( $v, $key );
			return array( $v, $n[0], $n[1] );
		}
		$text = WBWVS_Data::display( $id, $key );
		if ( is_array( $text ) ) {
			return array( array_values( $text ), null, '' );
		}
		if ( 'number' === $f['type'] ) {
			$v = WBWVS_Data::value( $id, $key );
			// Stored in one base unit. For fuel economy that is km/L, so higher is always better.
			return array( $text, '' === $v ? null : (float) $v, $f['kind'] );
		}
		$n = self::number( $text, $key );
		return array( (string) $text, $n[0], $n[1] );
	}

	private static function split( $text, $pairs ) {
		$out = array();
		foreach ( array_filter( array_map( 'trim', explode( "\n", $text ) ), 'strlen' ) as $line ) {
			$p     = array_map( 'trim', explode( ':', $line, 2 ) );
			$out[] = ! $pairs ? $line : ( isset( $p[1] ) && '' !== $p[0] ? $p : array( '', $line ) );
		}
		return $out;
	}

	/**
	 * "$25,900" → 25900 and "$"; "7.1 L/100 km" → km/L. A text with more numbers, such as a range, has no number.
	 *
	 * @return array{0:float|null,1:string}
	 */
	public static function number( $text, $key = '' ) {
		$none = array( null, '' );
		$text = trim( preg_replace( '/[\s\x{00A0}\x{202F}]+/u', ' ', (string) $text ) );
		if ( ! preg_match( '/^([^\d]*?)(\d+(?:[.,\x{2019}\' ]\d+)*)([^\d].*)?$/uD', $text, $m ) ) {
			return $none;
		}
		$unit = str_replace( ' ', '', self::lower( trim( isset( $m[3] ) ? $m[3] : '' ) ) );
		$fuel = 'l/100km' === $unit;
		if ( ! $fuel && preg_match( '/\d/', $unit ) ) {
			return $none;
		}
		$n = $m[2];
		if ( preg_match( '/[ \x{2019}\']/u', $n ) ) {
			// Spaces and apostrophes only separate thousands.
			if ( ! preg_match( '/^\d{1,3}(?:[ \x{2019}\']\d{3})+(?:[.,]\d+)?$/uD', $n ) ) {
				return $none;
			}
			$n = str_replace( ',', '.', preg_replace( '/[ \x{2019}\']/u', '', $n ) );
		} elseif ( false !== strpos( $n, ',' ) && false !== strpos( $n, '.' ) ) {
			$last = strrpos( $n, ',' ) > strrpos( $n, '.' ) ? ',' : '.';
			if ( substr_count( $n, $last ) > 1 ) {
				return $none;
			}
			$n = str_replace( $last, '.', str_replace( ',' === $last ? '.' : ',', '', $n ) );
		} elseif ( preg_match( '/^(\d+)([.,])(\d+)$/D', $n, $p ) ) {
			$thousands = 3 === strlen( $p[3] ) && strlen( $p[1] ) < 4 && '0' !== $p[1][0] && ( ',' === $p[2] || 'price' === $key );
			$n         = $p[1] . ( $thousands ? '' : '.' ) . $p[3];
		} elseif ( preg_match( '/[.,]/', $n ) ) {
			$n = str_replace( array( ',', '.' ), '', $n );
		}
		$n = (float) $n;
		if ( $fuel ) {
			return $n > 0 ? array( 100 / $n, 'l/100km' ) : $none;
		}
		return array( $n, self::lower( str_replace( ' ', '', $m[1] ) ) . '|' . $unit );
	}

	/* ------------------------------------------------------------ comparing */

	/**
	 * The comparison of two to four vehicles.
	 *
	 * @return array Group => rows of label, cells (text, or true for a feature that is listed), diff, best (cell => true), mark.
	 */
	public static function compare( $ids ) {
		$o   = self::options();
		$out = array();
		foreach ( self::rows() as $key => $f ) {
			if ( in_array( $key, $o['hidden'], true ) ) {
				continue;
			}
			$cells = array();
			foreach ( $ids as $id ) {
				$cells[] = self::cell( $id, $key, $f );
			}
			$rows = in_array( $f['type'], array( 'lines', 'pairs' ), true ) ? self::list_rows( $cells ) : array( array( 'label' => $f['label'], 'cells' => array_column( $cells, 0 ) ) );
			foreach ( $rows as $row ) {
				if ( ! array_filter( $row['cells'], array( __CLASS__, 'filled' ) ) ) {
					continue;
				}
				$same         = array_map(
					static function ( $c ) {
						return true === $c ? '1' : self::lower( preg_replace( '/\s+/u', ' ', trim( $c ) ) );
					},
					$row['cells']
				);
				$row['diff']  = count( array_unique( $same ) ) > 1;
				$want         = isset( $o['best'][ $key ] ) ? $o['best'][ $key ] : '';
				$row['best']  = $row['diff'] && $want && ! is_array( $cells[0][0] ) ? self::best( $cells, $want ) : array();
				$row['mark']  = self::is_economy( $key ) ? __( 'Most economical', 'wbw-vehicle-comparison-tool' ) : ( 'low' === $want ? __( 'Lowest', 'wbw-vehicle-comparison-tool' ) : __( 'Highest', 'wbw-vehicle-comparison-tool' ) );
				$out[ $f['group'] ][] = $row;
			}
		}
		// In the order of the groups; a field with an unknown group comes last.
		return array_intersect_key( array_replace( array_fill_keys( array_keys( self::groups() ), array() ), $out ), $out );
	}

	public static function filled( $c ) {
		return '' !== $c && null !== $c;
	}

	/** Safety features and additional specifications: one row for everything that at least one vehicle has. */
	private static function list_rows( $cells ) {
		$rows = array();
		foreach ( $cells as $i => $cell ) {
			foreach ( $cell[0] as $item ) {
				$name  = is_array( $item ) ? ( '' === $item[0] ? $item[1] : $item[0] ) : $item;
				$value = is_array( $item ) && '' !== $item[0] ? $item[1] : true;
				$id    = self::lower( preg_replace( '/\s+/u', ' ', $name ) );
				if ( ! isset( $rows[ $id ] ) ) {
					$rows[ $id ] = array( 'label' => $name, 'cells' => array_fill( 0, count( $cells ), '' ) );
				}
				if ( '' === $rows[ $id ]['cells'][ $i ] ) {
					$rows[ $id ]['cells'][ $i ] = $value;
				}
			}
		}
		return array_values( $rows );
	}

	/** The cells with the highest or lowest number. Nothing when units differ, or when all are equal. */
	private static function best( $cells, $want ) {
		$n    = array();
		$unit = null;
		foreach ( $cells as $i => $c ) {
			if ( '' === $c[0] ) {
				continue;
			}
			if ( null === $c[1] || ( null !== $unit && $unit !== $c[2] ) ) {
				return array();
			}
			$unit    = $c[2];
			$n[ $i ] = $c[1];
		}
		if ( count( $n ) < 2 ) {
			return array();
		}
		$top  = 'low' === $want ? min( $n ) : max( $n );
		$text = $cells[ array_search( $top, $n, true ) ][0];
		$best = array();
		foreach ( $n as $i => $value ) {
			// Values that read the same are equal, also when they were rounded.
			if ( $value === $top || $cells[ $i ][0] === $text ) {
				$best[ $i ] = true;
			}
		}
		return count( $best ) < count( $n ) ? $best : array();
	}
}
