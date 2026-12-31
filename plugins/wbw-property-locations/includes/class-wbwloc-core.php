<?php
/**
 * Location data: levels, term fields, counts, statistics, search, import.
 *
 * Locations are the "Locations" (wbw_property_location) taxonomy of WBW Property Manager,
 * so every existing location and every property's location keeps working.
 *
 * @package WBWLocations
 */

defined( 'ABSPATH' ) || exit;

class WBWLOC_Core {

	const TAX    = 'wbw_property_location';
	const OPTION = 'wbwloc_settings';
	const CACHE  = 'wbwloc_cache_ver';

	/** @var array|null */
	private static $counts = null;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_meta' ), 20 );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		foreach ( array( 'save_post_wbw_property', 'deleted_post', 'trashed_post', 'untrashed_post' ) as $h ) {
			add_action( $h, array( __CLASS__, 'flush' ) );
		}
		add_action( 'set_object_terms', array( __CLASS__, 'on_terms' ), 10, 4 );
		foreach ( array( 'created_', 'edited_', 'delete_' ) as $h ) {
			add_action( $h . self::TAX, array( __CLASS__, 'flush' ) );
		}
	}

	public static function activate() {
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, self::defaults() );
		}
		self::flush();
	}

	public static function deactivate() {
		self::flush();
	}

	/* ------------------------------------------------------------ settings */

	public static function defaults() {
		return array(
			'preset'     => 'bd',
			'labels'     => self::presets()['bd']['labels'],
			'start'      => 2,
			'landing'    => 'plugin',
			'sections'   => array( 'stats', 'children', 'properties', 'map', 'nearby' ),
			'per_page'   => 12,
			'columns'    => 4,
			'card'       => 'image',
			'show_count' => 1,
			'hide_empty' => 0,
			'fallback'   => 1,
			'seo'        => 1,
			'accent'     => '#0e7c66',
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		$o['labels'] = array_values( array_pad( array_slice( (array) $o['labels'], 0, 5 ), 5, '' ) );
		return $o;
	}

	public static function opt( $k ) {
		$o = self::options();
		return $o[ $k ] ?? null;
	}

	/** Words for the five levels in common countries. */
	public static function presets() {
		return array(
			'bd'      => array( 'name' => __( 'Bangladesh', 'wbw-property-locations' ), 'labels' => array( __( 'Country', 'wbw-property-locations' ), __( 'Division', 'wbw-property-locations' ), __( 'District / City', 'wbw-property-locations' ), __( 'Upazila / Area', 'wbw-property-locations' ), __( 'Neighbourhood / Block', 'wbw-property-locations' ) ) ),
			'in'      => array( 'name' => __( 'India', 'wbw-property-locations' ), 'labels' => array( __( 'Country', 'wbw-property-locations' ), __( 'State', 'wbw-property-locations' ), __( 'City / District', 'wbw-property-locations' ), __( 'Locality', 'wbw-property-locations' ), __( 'Sector / Neighbourhood', 'wbw-property-locations' ) ) ),
			'pk'      => array( 'name' => __( 'Pakistan', 'wbw-property-locations' ), 'labels' => array( __( 'Country', 'wbw-property-locations' ), __( 'Province', 'wbw-property-locations' ), __( 'City', 'wbw-property-locations' ), __( 'Area / Society', 'wbw-property-locations' ), __( 'Phase / Block', 'wbw-property-locations' ) ) ),
			'ae'      => array( 'name' => __( 'United Arab Emirates', 'wbw-property-locations' ), 'labels' => array( __( 'Country', 'wbw-property-locations' ), __( 'Emirate', 'wbw-property-locations' ), __( 'City', 'wbw-property-locations' ), __( 'Community', 'wbw-property-locations' ), __( 'Sub-community', 'wbw-property-locations' ) ) ),
			'us'      => array( 'name' => __( 'United States', 'wbw-property-locations' ), 'labels' => array( __( 'Country', 'wbw-property-locations' ), __( 'State', 'wbw-property-locations' ), __( 'City / County', 'wbw-property-locations' ), __( 'Neighborhood', 'wbw-property-locations' ), __( 'Subdivision', 'wbw-property-locations' ) ) ),
			'uk'      => array( 'name' => __( 'United Kingdom', 'wbw-property-locations' ), 'labels' => array( __( 'Country', 'wbw-property-locations' ), __( 'Region / County', 'wbw-property-locations' ), __( 'Town / City', 'wbw-property-locations' ), __( 'Area / District', 'wbw-property-locations' ), __( 'Neighbourhood', 'wbw-property-locations' ) ) ),
			'generic' => array( 'name' => __( 'Other / general', 'wbw-property-locations' ), 'labels' => array( __( 'Country', 'wbw-property-locations' ), __( 'State / Region', 'wbw-property-locations' ), __( 'City', 'wbw-property-locations' ), __( 'Area', 'wbw-property-locations' ), __( 'Neighbourhood', 'wbw-property-locations' ) ) ),
		);
	}

	public static function level_keys() {
		return array( 'country', 'state', 'city', 'area', 'neighbourhood' );
	}

	public static function level_label( $n ) {
		$labels = self::opt( 'labels' );
		$n      = max( 0, min( 4, (int) $n ) );
		return $labels[ $n ] ? $labels[ $n ] : self::presets()['generic']['labels'][ $n ];
	}

	/** Level 0–4 of a location: its own choice, or the top level plus its depth. */
	public static function level( $term ) {
		$term = get_term( $term, self::TAX );
		if ( ! $term || is_wp_error( $term ) ) {
			return 0;
		}
		$own = get_term_meta( $term->term_id, 'wbwloc_level', true );
		if ( '' !== $own && null !== $own && in_array( (string) $own, array( '0', '1', '2', '3', '4' ), true ) ) {
			return (int) $own;
		}
		return min( 4, (int) self::opt( 'start' ) + count( get_ancestors( $term->term_id, self::TAX, 'taxonomy' ) ) );
	}

	/* ------------------------------------------------------------ term fields */

	public static function meta_keys() {
		return array(
			'wbwloc_image'     => 'integer',
			'wbwloc_level'     => 'string',
			'wbwloc_lat'       => 'string',
			'wbwloc_lng'       => 'string',
			'wbwloc_zoom'      => 'integer',
			'wbwloc_popular'   => 'boolean',
			'wbwloc_order'     => 'integer',
			'wbwloc_tagline'   => 'string',
			'wbwloc_seo_title' => 'string',
			'wbwloc_seo_desc'  => 'string',
		);
	}

	public static function register_meta() {
		if ( ! taxonomy_exists( self::TAX ) ) {
			return;
		}
		foreach ( self::meta_keys() as $k => $type ) {
			register_term_meta(
				self::TAX,
				$k,
				array(
					'type'          => $type,
					'single'        => true,
					'show_in_rest'  => ! in_array( $k, array( 'wbwloc_seo_title', 'wbwloc_seo_desc' ), true ),
					'auth_callback' => static function () {
						return current_user_can( 'manage_categories' );
					},
				)
			);
		}
	}

	/** Everything about one location. */
	public static function get( $term ) {
		if ( is_string( $term ) && ! is_numeric( $term ) ) {
			$term = get_term_by( 'slug', $term, self::TAX );
		} else {
			$term = get_term( $term, self::TAX );
		}
		if ( ! $term || is_wp_error( $term ) ) {
			return null;
		}
		$id    = (int) $term->term_id;
		$level = self::level( $term );
		$path  = array();
		foreach ( array_reverse( get_ancestors( $id, self::TAX, 'taxonomy' ) ) as $a ) {
			$t = get_term( $a, self::TAX );
			if ( $t && ! is_wp_error( $t ) ) {
				$path[] = array( 'id' => (int) $t->term_id, 'name' => $t->name, 'url' => get_term_link( $t ) );
			}
		}
		$img = (int) get_term_meta( $id, 'wbwloc_image', true );
		$lat = (string) get_term_meta( $id, 'wbwloc_lat', true );
		$lng = (string) get_term_meta( $id, 'wbwloc_lng', true );
		$url = get_term_link( $term );
		return apply_filters(
			'wbwloc_location',
			array(
				'id'          => $id,
				'name'        => $term->name,
				'slug'        => $term->slug,
				'url'         => is_wp_error( $url ) ? '' : $url,
				'level'       => $level,
				'level_key'   => self::level_keys()[ $level ],
				'level_label' => self::level_label( $level ),
				'parent'      => (int) $term->parent,
				'parent_name' => $path ? end( $path )['name'] : '',
				'path'        => $path,
				'description' => $term->description,
				'tagline'     => (string) get_term_meta( $id, 'wbwloc_tagline', true ),
				'image'       => $img,
				'image_url'   => self::image_url( $id ),
				'lat'         => is_numeric( $lat ) ? (float) $lat : null,
				'lng'         => is_numeric( $lng ) ? (float) $lng : null,
				'zoom'        => (int) get_term_meta( $id, 'wbwloc_zoom', true ),
				'count'       => self::count( $id ),
				'popular'     => (bool) get_term_meta( $id, 'wbwloc_popular', true ),
				'order'       => (int) get_term_meta( $id, 'wbwloc_order', true ),
			),
			$term
		);
	}

	/** "Gulshan, Dhaka". */
	public static function full_name( $term_id ) {
		$t = get_term( $term_id, self::TAX );
		if ( ! $t || is_wp_error( $t ) ) {
			return '';
		}
		$names = array( $t->name );
		if ( $t->parent ) {
			$p = get_term( $t->parent, self::TAX );
			if ( $p && ! is_wp_error( $p ) ) {
				$names[] = $p->name;
			}
		}
		return implode( ', ', $names );
	}

	/** The location's own photo, or a photo of one of its properties. */
	public static function image_url( $term_id, $size = 'large' ) {
		$img = (int) get_term_meta( $term_id, 'wbwloc_image', true );
		if ( $img ) {
			$u = wp_get_attachment_image_url( $img, $size );
			if ( $u ) {
				return $u;
			}
		}
		if ( ! self::opt( 'fallback' ) ) {
			return '';
		}
		$map = self::cache_get( 'fallback' );
		if ( ! is_array( $map ) ) {
			$map = array();
		}
		if ( ! array_key_exists( $term_id, $map ) ) {
			$ids             = get_posts(
				array(
					'post_type'      => 'wbw_property',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery
					'tax_query'      => array( array( 'taxonomy' => self::TAX, 'field' => 'term_id', 'terms' => (int) $term_id, 'include_children' => true ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			$map[ $term_id ] = $ids ? (int) get_post_thumbnail_id( $ids[0] ) : 0;
			self::cache_set( 'fallback', $map );
		}
		return $map[ $term_id ] ? (string) wp_get_attachment_image_url( $map[ $term_id ], $size ) : '';
	}

	/* ------------------------------------------------------------ counts and cache */

	private static function key( $name ) {
		return 'wbwloc_' . $name . '_' . (int) get_option( self::CACHE, 1 );
	}

	public static function cache_get( $name ) {
		return get_transient( self::key( $name ) );
	}

	public static function cache_set( $name, $value ) {
		set_transient( self::key( $name ), $value, DAY_IN_SECONDS );
	}

	/** Forget every cached count, photo and statistic. */
	public static function flush() {
		update_option( self::CACHE, (int) get_option( self::CACHE, 1 ) + 1, false );
		self::$counts = null;
	}

	public static function on_terms( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( self::TAX === $taxonomy ) {
			self::flush();
		}
	}

	/**
	 * Published properties per location, counting sub-areas; a property is counted once
	 * even when it is in a location and one of its sub-areas.
	 *
	 * @return int[] term_id => count
	 */
	public static function counts() {
		if ( null !== self::$counts ) {
			return self::$counts;
		}
		$c = self::cache_get( 'counts' );
		if ( is_array( $c ) ) {
			self::$counts = $c;
			return $c;
		}
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT tr.object_id, tt.term_id FROM {$wpdb->term_relationships} tr
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
				WHERE tt.taxonomy = %s AND p.post_type = 'wbw_property' AND p.post_status = 'publish'",
				self::TAX
			)
		);
		$parents = array();
		foreach ( (array) get_terms( array( 'taxonomy' => self::TAX, 'hide_empty' => false, 'fields' => 'id=>parent' ) ) as $id => $parent ) {
			$parents[ (int) $id ] = (int) $parent;
		}
		$by_post = array();
		foreach ( (array) $rows as $r ) {
			$t = (int) $r->term_id;
			for ( $guard = 0; $t && $guard < 12; $guard++ ) {
				$by_post[ (int) $r->object_id ][ $t ] = true;
				$t = $parents[ $t ] ?? 0;
			}
		}
		$c = array_fill_keys( array_keys( $parents ), 0 );
		foreach ( $by_post as $terms ) {
			foreach ( array_keys( $terms ) as $t ) {
				$c[ $t ] = ( $c[ $t ] ?? 0 ) + 1;
			}
		}
		self::cache_set( 'counts', $c );
		self::$counts = $c;
		return $c;
	}

	public static function count( $term_id ) {
		return (int) ( self::counts()[ (int) $term_id ] ?? 0 );
	}

	/**
	 * Numbers for a location page: for sale, for rent, lowest price, sub-areas.
	 *
	 * @return array{ total:int, sale:int, rent:int, from:string, children:int }
	 */
	public static function stats( $term_id ) {
		$all = self::cache_get( 'stats' );
		$all = is_array( $all ) ? $all : array();
		if ( isset( $all[ $term_id ] ) ) {
			return $all[ $term_id ];
		}
		$ids  = get_posts(
			array(
				'post_type'      => 'wbw_property',
				'post_status'    => 'publish',
				'posts_per_page' => 2000,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array( array( 'taxonomy' => self::TAX, 'field' => 'term_id', 'terms' => (int) $term_id, 'include_children' => true ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$sale = 0;
		$rent = 0;
		$min  = null;
		$min_id = 0;
		foreach ( $ids as $pid ) {
			$slugs = wp_get_post_terms( $pid, 'wbw_property_purpose', array( 'fields' => 'slugs' ) );
			$slugs = is_wp_error( $slugs ) ? array() : $slugs;
			$is_rent = (bool) preg_grep( '/rent|lease/', $slugs );
			$is_sale = (bool) preg_grep( '/sale|sell|buy/', $slugs );
			$sale   += $is_sale ? 1 : 0;
			$rent   += $is_rent ? 1 : 0;
			$p       = (float) get_post_meta( $pid, '_wbw_price', true );
			if ( $is_sale && $p > 0 && ( null === $min || $p < $min ) ) {
				$min    = $p;
				$min_id = $pid;
			}
		}
		$from = '';
		if ( $min_id && class_exists( 'WBWPM_Data' ) && method_exists( 'WBWPM_Data', 'format_price' ) ) {
			$from = wp_strip_all_tags( html_entity_decode( (string) WBWPM_Data::format_price( $min_id ), ENT_QUOTES ) );
		} elseif ( null !== $min ) {
			$from = number_format_i18n( $min );
		}
		$kids             = get_terms( array( 'taxonomy' => self::TAX, 'parent' => (int) $term_id, 'hide_empty' => false, 'fields' => 'ids' ) );
		$all[ $term_id ]  = array(
			'total'    => count( $ids ),
			'sale'     => $sale,
			'rent'     => $rent,
			'from'     => $from,
			'children' => is_wp_error( $kids ) ? 0 : count( $kids ),
		);
		self::cache_set( 'stats', $all );
		return $all[ $term_id ];
	}

	/* ------------------------------------------------------------ queries */

	/**
	 * Locations as arrays.
	 *
	 * @param array $a parent (id|slug|''), level (0–4|key|''), hide_empty, orderby (name|count|order), limit, popular, include.
	 * @return array[]
	 */
	public static function query( $a ) {
		$a    = wp_parse_args( $a, array( 'parent' => '', 'level' => '', 'hide_empty' => false, 'orderby' => 'order', 'limit' => 0, 'popular' => false, 'include' => array() ) );
		$args = array( 'taxonomy' => self::TAX, 'hide_empty' => false );
		if ( '' !== $a['parent'] && null !== $a['parent'] && '' === $a['level'] ) {
			$pid = is_numeric( $a['parent'] ) ? (int) $a['parent'] : 0;
			if ( ! $pid && $a['parent'] ) {
				$pt  = get_term_by( 'slug', sanitize_title( $a['parent'] ), self::TAX );
				$pid = $pt ? (int) $pt->term_id : -1;
			}
			$args['parent'] = max( 0, $pid );
			if ( $pid < 0 ) {
				return array();
			}
		}
		if ( $a['include'] ) {
			$args['include'] = array_map( 'intval', (array) $a['include'] );
		}
		$terms = get_terms( $args );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$level = $a['level'];
		if ( '' !== $level && ! is_numeric( $level ) ) {
			$level = array_search( sanitize_key( $level ), self::level_keys(), true );
		}
		$out = array();
		foreach ( $terms as $t ) {
			if ( '' !== $level && false !== $level && self::level( $t ) !== (int) $level ) {
				continue;
			}
			if ( $a['popular'] && ! get_term_meta( $t->term_id, 'wbwloc_popular', true ) ) {
				continue;
			}
			if ( $a['hide_empty'] && ! self::count( $t->term_id ) ) {
				continue;
			}
			$out[] = self::get( $t );
		}
		usort(
			$out,
			static function ( $x, $y ) use ( $a ) {
				if ( 'count' === $a['orderby'] ) {
					return $y['count'] <=> $x['count'] ?: strcasecmp( $x['name'], $y['name'] );
				}
				if ( 'order' === $a['orderby'] && $x['order'] !== $y['order'] ) {
					return ( $x['order'] ?: PHP_INT_MAX ) <=> ( $y['order'] ?: PHP_INT_MAX );
				}
				return strcasecmp( $x['name'], $y['name'] );
			}
		);
		return $a['limit'] ? array_slice( $out, 0, (int) $a['limit'] ) : $out;
	}

	/** Search by name; matches at the start of a word first. */
	public static function search( $q, $limit = 10 ) {
		$q = trim( (string) $q );
		if ( mb_strlen( $q ) < 1 ) {
			return array();
		}
		$terms = get_terms( array( 'taxonomy' => self::TAX, 'hide_empty' => false, 'search' => $q, 'number' => 60 ) );
		if ( is_wp_error( $terms ) ) {
			return array();
		}
		$out = array();
		foreach ( $terms as $t ) {
			$d          = self::get( $t );
			$d['score'] = ( 0 === mb_stripos( $t->name, $q ) ? 0 : 1 ) * 1000 - $d['count'];
			$out[]      = $d;
		}
		usort(
			$out,
			static function ( $x, $y ) {
				return $x['score'] <=> $y['score'];
			}
		);
		return array_slice( $out, 0, max( 1, min( 30, (int) $limit ) ) );
	}

	public static function rest() {
		register_rest_route(
			'wbwloc/v1',
			'/search',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array( 'q' => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ) ),
				'callback'            => static function ( $req ) {
					$out = array();
					foreach ( self::search( $req['q'], 8 ) as $d ) {
						$out[] = array(
							'id'    => $d['id'],
							'name'  => $d['name'],
							'path'  => implode( ', ', array_reverse( wp_list_pluck( $d['path'], 'name' ) ) ),
							'level' => $d['level_label'],
							'count' => $d['count'],
							'url'   => $d['url'],
						);
					}
					return rest_ensure_response( $out );
				},
			)
		);
	}

	/* ------------------------------------------------------------ import */

	/** Ready-made lists for the "Add many" tab. */
	public static function import_presets() {
		$bd = array(
			'Dhaka'      => 'Dhaka, Faridpur, Gazipur, Gopalganj, Kishoreganj, Madaripur, Manikganj, Munshiganj, Narayanganj, Narsingdi, Rajbari, Shariatpur, Tangail',
			'Chattogram' => "Bandarban, Brahmanbaria, Chandpur, Chattogram, Cox's Bazar, Cumilla, Feni, Khagrachhari, Lakshmipur, Noakhali, Rangamati",
			'Rajshahi'   => 'Bogura, Chapainawabganj, Joypurhat, Naogaon, Natore, Pabna, Rajshahi, Sirajganj',
			'Khulna'     => 'Bagerhat, Chuadanga, Jashore, Jhenaidah, Khulna, Kushtia, Magura, Meherpur, Narail, Satkhira',
			'Barishal'   => 'Barguna, Barishal, Bhola, Jhalokati, Patuakhali, Pirojpur',
			'Sylhet'     => 'Habiganj, Moulvibazar, Sunamganj, Sylhet',
			'Rangpur'    => 'Dinajpur, Gaibandha, Kurigram, Lalmonirhat, Nilphamari, Panchagarh, Rangpur, Thakurgaon',
			'Mymensingh' => 'Jamalpur, Mymensingh, Netrokona, Sherpur',
		);
		$lines = array( 'Bangladesh' );
		foreach ( $bd as $div => $districts ) {
			$lines[] = 'Bangladesh > ' . $div . ' Division';
			foreach ( array_map( 'trim', explode( ',', $districts ) ) as $d ) {
				$lines[] = 'Bangladesh > ' . $div . ' Division > ' . $d;
			}
		}
		$dhaka = array( 'Gulshan' => '23.7925, 90.4078', 'Banani' => '23.7937, 90.4066', 'Baridhara' => '23.8007, 90.4205', 'Bashundhara R/A' => '23.8193, 90.4526', 'Dhanmondi' => '23.7461, 90.3742', 'Lalmatia' => '23.7559, 90.3687', 'Mohammadpur' => '23.7662, 90.3589', 'Mirpur' => '23.8223, 90.3654', 'Uttara' => '23.8759, 90.3795', 'Mohakhali' => '23.7778, 90.4057', 'Tejgaon' => '23.7639, 90.3927', 'Badda' => '23.7806, 90.4265', 'Rampura' => '23.7612, 90.4205', 'Khilgaon' => '23.7516, 90.4255', 'Malibagh' => '23.7487, 90.4123', 'Motijheel' => '23.7330, 90.4172', 'Old Dhaka' => '23.7104, 90.4074', 'Wari' => '23.7183, 90.4189', 'Purbachal' => '23.8483, 90.5160', 'Aftabnagar' => '23.7672, 90.4467' );
		$dl    = array( 'Dhaka | 23.8103, 90.4125' );
		foreach ( $dhaka as $n => $ll ) {
			$dl[] = 'Dhaka > ' . $n . ' | ' . $ll;
		}
		return array(
			'bd'    => array( 'name' => __( 'Bangladesh: 8 divisions and 64 districts', 'wbw-property-locations' ), 'text' => implode( "\n", $lines ) ),
			'dhaka' => array( 'name' => __( 'Dhaka city: 20 popular areas with map positions', 'wbw-property-locations' ), 'text' => implode( "\n", $dl ) ),
		);
	}

	/**
	 * Create locations from lines like "Dhaka > Gulshan > Gulshan 1 | 23.79, 90.41".
	 * Existing locations (same name under the same parent) are reused, never duplicated.
	 *
	 * @return array{ created:string[], existing:int, errors:string[] }
	 */
	public static function import( $text ) {
		$report = array( 'created' => array(), 'existing' => 0, 'errors' => array() );
		$lines  = preg_split( '/\r\n|\r|\n/', (string) $text );
		foreach ( array_slice( $lines, 0, 2000 ) as $line ) {
			$line = trim( $line );
			if ( '' === $line || 0 === strpos( $line, '#' ) ) {
				continue;
			}
			$coords = '';
			if ( false !== strpos( $line, '|' ) ) {
				list( $line, $coords ) = array_map( 'trim', explode( '|', $line, 2 ) );
			}
			$parts  = array_filter( array_map( 'trim', preg_split( '/\s*(?:>|›|→|\/\/)\s*/u', $line ) ), 'strlen' );
			$parent = 0;
			$last   = 0;
			foreach ( $parts as $i => $name ) {
				$name  = sanitize_text_field( $name );
				$found = self::find_child( $name, $parent );
				if ( $found ) {
					$last = $found;
					if ( count( $parts ) - 1 === $i ) {
						++$report['existing'];
					}
				} else {
					$r = wp_insert_term( $name, self::TAX, array( 'parent' => $parent, 'slug' => self::unique_slug( $name, $parent ) ) );
					if ( is_wp_error( $r ) ) {
						$report['errors'][] = $name . ': ' . $r->get_error_message();
						continue 2;
					}
					$last                = (int) $r['term_id'];
					$report['created'][] = implode( ' › ', array_slice( $parts, 0, $i + 1 ) );
				}
				$parent = $last;
			}
			if ( $last && $coords && preg_match( '/^(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)$/', $coords, $m ) ) {
				if ( '' === (string) get_term_meta( $last, 'wbwloc_lat', true ) ) {
					update_term_meta( $last, 'wbwloc_lat', $m[1] );
					update_term_meta( $last, 'wbwloc_lng', $m[2] );
				}
			}
		}
		self::flush();
		return $report;
	}

	private static function find_child( $name, $parent ) {
		$kids = get_terms( array( 'taxonomy' => self::TAX, 'parent' => (int) $parent, 'hide_empty' => false ) );
		if ( is_wp_error( $kids ) ) {
			return 0;
		}
		foreach ( $kids as $k ) {
			if ( 0 === strcasecmp( html_entity_decode( $k->name, ENT_QUOTES ), $name ) ) {
				return (int) $k->term_id;
			}
		}
		return 0;
	}

	/** "dhaka", or "dhaka-bangladesh" when "dhaka" is taken by another place. */
	private static function unique_slug( $name, $parent ) {
		$slug = sanitize_title( $name );
		if ( ! get_term_by( 'slug', $slug, self::TAX ) ) {
			return $slug;
		}
		$p = $parent ? get_term( $parent, self::TAX ) : null;
		if ( $p && ! is_wp_error( $p ) ) {
			$try = sanitize_title( $name . '-' . preg_replace( '/\s+division$/i', '', $p->name ) );
			if ( ! get_term_by( 'slug', $try, self::TAX ) ) {
				return $try;
			}
		}
		return $slug . '-' . wp_rand( 2, 999 );
	}
}
