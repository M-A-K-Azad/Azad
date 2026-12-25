<?php
/**
 * Property data: post type, taxonomies, fields and the shared API used by every
 * WBW Real Estate plugin (Search and Filter, Listings, Details Pro, ...).
 *
 * @package WBWPropertyManager
 */

defined( 'ABSPATH' ) || exit;

class WBWPM_Data {

	const POST_TYPE = 'wbw_property';
	const OPTION    = 'wbwpm_settings';
	const CRON      = 'wbwpm_daily';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'assign_code' ), 20, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'count_view' ) );
		add_action( self::CRON, array( __CLASS__, 'expire_listings' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_filter( 'posts_clauses', array( __CLASS__, 'featured_first_clauses' ), 10, 2 );
	}

	/**
	 * "Featured first" ordering for queries with the wbw_feat_first query var.
	 * A sub-select is used because an EXISTS / NOT EXISTS meta query does not
	 * sort reliably (non-featured rows join any meta value).
	 */
	public static function featured_first_clauses( $clauses, $q ) {
		if ( ! $q->get( 'wbw_feat_first' ) ) {
			return $clauses;
		}
		global $wpdb;
		$first              = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} wbwff WHERE wbwff.post_id = {$wpdb->posts}.ID AND wbwff.meta_key = '_wbw_featured' AND wbwff.meta_value NOT IN ('', '0')) DESC";
		$clauses['orderby'] = $first . ( $clauses['orderby'] ? ', ' . $clauses['orderby'] : '' );
		return $clauses;
	}

	/* ------------------------------------------------------------ settings */

	public static function defaults() {
		return array(
			'currency'        => '৳',
			'currency_pos'    => 'before',
			'decimals'        => 0,
			'thousand_sep'    => ',',
			'area_unit'       => 'sq ft',
			'land_unit'       => 'katha',
			'code_prefix'     => 'WBW-',
			'code_next'       => 1001,
			'slug'            => 'property',
			'archive_slug'    => 'properties',
			'expire_days'     => 0,
			'accent'          => '#0e7c66',
			'per_page'        => 9,
			'columns'         => 3,
			'single_details'  => 1,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	public static function opt( $key ) {
		$o = self::options();
		return isset( $o[ $key ] ) ? $o[ $key ] : null;
	}

	/* ------------------------------------------------------------ register */

	public static function taxonomies() {
		return array(
			'wbw_property_type'     => array( __( 'Property Types', 'wbw-property-manager' ), __( 'Property Type', 'wbw-property-manager' ), 'property-type' ),
			'wbw_property_purpose'  => array( __( 'Listing Purposes', 'wbw-property-manager' ), __( 'Listing Purpose', 'wbw-property-manager' ), 'property-purpose' ),
			'wbw_property_status'   => array( __( 'Property Statuses', 'wbw-property-manager' ), __( 'Property Status', 'wbw-property-manager' ), 'property-status' ),
			'wbw_property_location' => array( __( 'Locations', 'wbw-property-manager' ), __( 'Location', 'wbw-property-manager' ), 'property-location' ),
			'wbw_property_amenity'  => array( __( 'Amenities', 'wbw-property-manager' ), __( 'Amenity', 'wbw-property-manager' ), 'property-amenity' ),
		);
	}

	public static function default_terms() {
		return array(
			'wbw_property_type'    => array( 'Apartment', 'House', 'Villa', 'Duplex', 'Land', 'Office', 'Shop', 'Warehouse', 'Commercial Property' ),
			'wbw_property_purpose' => array( 'For Sale', 'For Rent', 'For Lease' ),
			'wbw_property_status'  => array( 'Available', 'Sold', 'Rented', 'Pending', 'Under Construction' ),
			'wbw_property_amenity' => array( 'Parking', 'Swimming Pool', 'Garden', 'Balcony', 'Elevator', 'Security', 'Air Conditioning', 'Gym', 'Generator', 'Gas Connection', 'Internet', 'Pet Friendly', 'Waterfront', 'CCTV', 'Rooftop' ),
		);
	}

	public static function register() {
		$o = self::options();
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'        => array(
					'name'               => __( 'Properties', 'wbw-property-manager' ),
					'singular_name'      => __( 'Property', 'wbw-property-manager' ),
					'add_new'            => __( 'Add Property', 'wbw-property-manager' ),
					'add_new_item'       => __( 'Add New Property', 'wbw-property-manager' ),
					'edit_item'          => __( 'Edit Property', 'wbw-property-manager' ),
					'new_item'           => __( 'New Property', 'wbw-property-manager' ),
					'view_item'          => __( 'View Property', 'wbw-property-manager' ),
					'search_items'       => __( 'Search Properties', 'wbw-property-manager' ),
					'not_found'          => __( 'No properties found', 'wbw-property-manager' ),
					'not_found_in_trash' => __( 'No properties found in Trash', 'wbw-property-manager' ),
					'all_items'          => __( 'All Properties', 'wbw-property-manager' ),
					'menu_name'          => __( 'Properties', 'wbw-property-manager' ),
				),
				'public'        => true,
				'has_archive'   => sanitize_title( $o['archive_slug'] ? $o['archive_slug'] : 'properties' ),
				'rewrite'       => array(
					'slug'       => sanitize_title( $o['slug'] ? $o['slug'] : 'property' ),
					'with_front' => false,
				),
				'menu_icon'     => 'dashicons-admin-home',
				'menu_position' => 21,
				'show_in_rest'  => true,
				'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions' ),
			)
		);

		foreach ( self::taxonomies() as $tax => $l ) {
			register_taxonomy(
				$tax,
				self::POST_TYPE,
				array(
					'labels'            => array(
						'name'          => $l[0],
						'singular_name' => $l[1],
						'menu_name'     => $l[0],
						'add_new_item'  => sprintf( /* translators: %s: taxonomy singular name */ __( 'Add New %s', 'wbw-property-manager' ), $l[1] ),
						'edit_item'     => sprintf( /* translators: %s: taxonomy singular name */ __( 'Edit %s', 'wbw-property-manager' ), $l[1] ),
						'search_items'  => sprintf( /* translators: %s: taxonomy plural name */ __( 'Search %s', 'wbw-property-manager' ), $l[0] ),
						'parent_item'   => sprintf( /* translators: %s: taxonomy singular name */ __( 'Parent %s', 'wbw-property-manager' ), $l[1] ),
					),
					'hierarchical'      => true, // Checkbox UI in the editor; locations nest Division → District → Area.
					'show_admin_column' => in_array( $tax, array( 'wbw_property_type', 'wbw_property_purpose', 'wbw_property_location' ), true ),
					'show_in_rest'      => true,
					'rewrite'           => array( 'slug' => $l[2] ),
				)
			);
		}

		foreach ( self::fields() as $key => $f ) {
			register_post_meta(
				self::POST_TYPE,
				'_wbw_' . $key,
				array(
					'type'          => 'number' === $f['type'] ? 'number' : 'string',
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => static function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	}

	/** Seed default terms once (activation). */
	public static function seed_terms() {
		foreach ( self::default_terms() as $tax => $terms ) {
			foreach ( $terms as $name ) {
				if ( ! term_exists( $name, $tax ) ) {
					wp_insert_term( $name, $tax );
				}
			}
		}
	}

	/* ------------------------------------------------------------ fields */

	/**
	 * Every property field. group = metabox tab. type = text|number|select|textarea|url|email|date|bool|ids|media.
	 */
	public static function fields() {
		$fields = array(
			'code'          => array( 'label' => __( 'Property ID', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'details', 'help' => __( 'Leave empty to create one automatically.', 'wbw-property-manager' ) ),
			'price'         => array( 'label' => __( 'Price', 'wbw-property-manager' ), 'type' => 'number', 'group' => 'details' ),
			'price_suffix'  => array( 'label' => __( 'Price suffix', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'details', 'help' => __( 'For example /month or negotiable.', 'wbw-property-manager' ) ),
			'price_label'   => array( 'label' => __( 'Price text', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'details', 'help' => __( 'Shown instead of the price, for example "Call for price".', 'wbw-property-manager' ) ),
			'bedrooms'      => array( 'label' => __( 'Bedrooms', 'wbw-property-manager' ), 'type' => 'number', 'group' => 'details' ),
			'bathrooms'     => array( 'label' => __( 'Bathrooms', 'wbw-property-manager' ), 'type' => 'number', 'group' => 'details' ),
			'size'          => array( 'label' => __( 'Property size', 'wbw-property-manager' ), 'type' => 'number', 'group' => 'details' ),
			'size_unit'     => array( 'label' => __( 'Size unit', 'wbw-property-manager' ), 'type' => 'select', 'group' => 'details', 'options' => self::area_units() ),
			'land_size'     => array( 'label' => __( 'Land size', 'wbw-property-manager' ), 'type' => 'number', 'group' => 'details' ),
			'land_unit'     => array( 'label' => __( 'Land unit', 'wbw-property-manager' ), 'type' => 'select', 'group' => 'details', 'options' => self::area_units() ),
			'floors'        => array( 'label' => __( 'Total floors', 'wbw-property-manager' ), 'type' => 'number', 'group' => 'details' ),
			'floor_no'      => array( 'label' => __( 'Floor number', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'details' ),
			'year_built'    => array( 'label' => __( 'Year built', 'wbw-property-manager' ), 'type' => 'number', 'group' => 'details' ),
			'parking'       => array( 'label' => __( 'Parking spaces', 'wbw-property-manager' ), 'type' => 'number', 'group' => 'details' ),
			'furnishing'    => array( 'label' => __( 'Furnishing', 'wbw-property-manager' ), 'type' => 'select', 'group' => 'details', 'options' => self::furnishing() ),
			'facing'        => array( 'label' => __( 'Facing', 'wbw-property-manager' ), 'type' => 'select', 'group' => 'details', 'options' => array( '' => '—', 'north' => __( 'North', 'wbw-property-manager' ), 'south' => __( 'South', 'wbw-property-manager' ), 'east' => __( 'East', 'wbw-property-manager' ), 'west' => __( 'West', 'wbw-property-manager' ), 'north-east' => __( 'North-East', 'wbw-property-manager' ), 'north-west' => __( 'North-West', 'wbw-property-manager' ), 'south-east' => __( 'South-East', 'wbw-property-manager' ), 'south-west' => __( 'South-West', 'wbw-property-manager' ) ) ),
			'ownership'     => array( 'label' => __( 'Ownership', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'details', 'help' => __( 'For example Freehold, Leasehold or Registered.', 'wbw-property-manager' ) ),
			'address'       => array( 'label' => __( 'Street address', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'location' ),
			'zip'           => array( 'label' => __( 'ZIP / Postal code', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'location' ),
			'lat'           => array( 'label' => __( 'Latitude', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'location', 'help' => __( 'For example 23.7808', 'wbw-property-manager' ) ),
			'lng'           => array( 'label' => __( 'Longitude', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'location', 'help' => __( 'For example 90.4152', 'wbw-property-manager' ) ),
			'nearby'        => array( 'label' => __( 'Nearby places', 'wbw-property-manager' ), 'type' => 'textarea', 'group' => 'location', 'help' => __( 'One per line: School | 0.5 km', 'wbw-property-manager' ) ),
			'gallery'       => array( 'label' => __( 'Gallery images', 'wbw-property-manager' ), 'type' => 'ids', 'group' => 'media' ),
			'floor_plans'   => array( 'label' => __( 'Floor plans', 'wbw-property-manager' ), 'type' => 'ids', 'group' => 'media' ),
			'video_url'     => array( 'label' => __( 'Video URL', 'wbw-property-manager' ), 'type' => 'url', 'group' => 'media', 'help' => __( 'YouTube or Vimeo link.', 'wbw-property-manager' ) ),
			'tour_url'      => array( 'label' => __( 'Virtual tour URL', 'wbw-property-manager' ), 'type' => 'url', 'group' => 'media', 'help' => __( 'A 360° tour link that can be embedded (Matterport, Kuula, ...).', 'wbw-property-manager' ) ),
			'brochure'      => array( 'label' => __( 'Brochure (PDF)', 'wbw-property-manager' ), 'type' => 'media', 'group' => 'media' ),
			'agent_name'    => array( 'label' => __( 'Agent / owner name', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'contact' ),
			'agent_title'   => array( 'label' => __( 'Designation', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'contact', 'help' => __( 'For example Senior Property Consultant.', 'wbw-property-manager' ) ),
			'agent_photo'   => array( 'label' => __( 'Photo', 'wbw-property-manager' ), 'type' => 'media', 'group' => 'contact' ),
			'agent_phone'   => array( 'label' => __( 'Phone', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'contact' ),
			'agent_whatsapp' => array( 'label' => __( 'WhatsApp number', 'wbw-property-manager' ), 'type' => 'text', 'group' => 'contact', 'help' => __( 'With country code, for example 8801712345678.', 'wbw-property-manager' ) ),
			'agent_email'   => array( 'label' => __( 'Email', 'wbw-property-manager' ), 'type' => 'email', 'group' => 'contact' ),
			'featured'      => array( 'label' => __( 'Featured property', 'wbw-property-manager' ), 'type' => 'bool', 'group' => 'listing' ),
			'verified'      => array( 'label' => __( 'Verified property', 'wbw-property-manager' ), 'type' => 'bool', 'group' => 'listing', 'help' => __( 'Only tick this after you have checked the listing yourself.', 'wbw-property-manager' ) ),
			'expires'       => array( 'label' => __( 'Listing expires on', 'wbw-property-manager' ), 'type' => 'date', 'group' => 'listing', 'help' => __( 'The listing becomes a draft after this date. Leave empty for no expiry.', 'wbw-property-manager' ) ),
			'views'         => array( 'label' => __( 'Views', 'wbw-property-manager' ), 'type' => 'number', 'group' => 'hidden' ),
		);
		return apply_filters( 'wbw_pm_fields', $fields );
	}

	public static function area_units() {
		return apply_filters(
			'wbw_pm_area_units',
			array(
				'sq ft'   => __( 'sq ft', 'wbw-property-manager' ),
				'sq m'    => __( 'sq m', 'wbw-property-manager' ),
				'sq yd'   => __( 'sq yd', 'wbw-property-manager' ),
				'katha'   => __( 'katha', 'wbw-property-manager' ),
				'decimal' => __( 'decimal', 'wbw-property-manager' ),
				'bigha'   => __( 'bigha', 'wbw-property-manager' ),
				'acre'    => __( 'acre', 'wbw-property-manager' ),
				'hectare' => __( 'hectare', 'wbw-property-manager' ),
			)
		);
	}

	public static function furnishing() {
		return array(
			''            => '—',
			'furnished'   => __( 'Furnished', 'wbw-property-manager' ),
			'semi'        => __( 'Semi-furnished', 'wbw-property-manager' ),
			'unfurnished' => __( 'Unfurnished', 'wbw-property-manager' ),
		);
	}

	/* ------------------------------------------------------------ API */

	public static function meta( $id, $key ) {
		return get_post_meta( $id, '_wbw_' . $key, true );
	}

	public static function ids( $value ) {
		return array_values( array_filter( array_map( 'absint', explode( ',', (string) $value ) ) ) );
	}

	public static function format_number( $n, $decimals = null ) {
		$o        = self::options();
		$decimals = null === $decimals ? (int) $o['decimals'] : (int) $decimals;
		return number_format( (float) $n, $decimals, '.' === $o['thousand_sep'] ? ',' : '.', $o['thousand_sep'] );
	}

	public static function format_price( $id ) {
		$label = self::meta( $id, 'price_label' );
		if ( '' !== (string) $label ) {
			return $label;
		}
		$price = self::meta( $id, 'price' );
		if ( '' === (string) $price ) {
			return '';
		}
		$o      = self::options();
		$amount = self::format_number( $price );
		$out    = 'after' === $o['currency_pos'] ? $amount . ' ' . $o['currency'] : $o['currency'] . ' ' . $amount;
		$suffix = self::meta( $id, 'price_suffix' );
		if ( $suffix ) {
			$out .= ' ' . $suffix;
		}
		return apply_filters( 'wbw_pm_price_html', $out, $id );
	}

	private static function terms( $id, $tax ) {
		$terms = get_the_terms( $id, $tax );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return array();
		}
		return $terms;
	}

	/** Most specific location first: "Gulshan, Dhaka". */
	public static function location_text( $id ) {
		$terms = self::terms( $id, 'wbw_property_location' );
		if ( ! $terms ) {
			return (string) self::meta( $id, 'address' );
		}
		usort(
			$terms,
			static function ( $a, $b ) {
				return count( get_ancestors( $b->term_id, 'wbw_property_location' ) ) - count( get_ancestors( $a->term_id, 'wbw_property_location' ) );
			}
		);
		$names = array( $terms[0]->name );
		foreach ( get_ancestors( $terms[0]->term_id, 'wbw_property_location' ) as $anc ) {
			$t = get_term( $anc, 'wbw_property_location' );
			if ( $t && ! is_wp_error( $t ) ) {
				$names[] = $t->name;
			}
		}
		return implode( ', ', array_slice( $names, 0, 2 ) );
	}

	/**
	 * Everything about one property, in one array. Used by every WBW Real Estate plugin.
	 */
	public static function get( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}
		$id   = $post->ID;
		$data = array(
			'id'        => $id,
			'title'     => get_the_title( $post ),
			'url'       => get_permalink( $post ),
			'excerpt'   => has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 24 ),
			'image_id'  => (int) get_post_thumbnail_id( $post ),
			'price_html' => self::format_price( $id ),
			'location'  => self::location_text( $id ),
			'date'      => get_post_time( 'U', true, $post ),
			'author'    => (int) $post->post_author,
		);
		foreach ( self::fields() as $key => $f ) {
			$v = self::meta( $id, $key );
			if ( 'ids' === $f['type'] ) {
				$v = self::ids( $v );
			} elseif ( 'bool' === $f['type'] ) {
				$v = (bool) $v;
			}
			$data[ $key ] = $v;
		}
		if ( ! $data['size_unit'] ) {
			$data['size_unit'] = self::opt( 'area_unit' );
		}
		if ( ! $data['land_unit'] ) {
			$data['land_unit'] = self::opt( 'land_unit' );
		}
		foreach ( array( 'type', 'purpose', 'status', 'location', 'amenity' ) as $short ) {
			$terms                    = self::terms( $id, 'wbw_property_' . $short );
			$data[ $short . '_terms' ] = $terms;
			$data[ $short ]           = $terms ? $terms[0]->name : '';
			$data[ $short . '_slug' ] = $terms ? $terms[0]->slug : '';
		}
		$data['gallery_all'] = array_values( array_unique( array_filter( array_merge( array( $data['image_id'] ), $data['gallery'] ) ) ) );
		$data['is_new']      = ( time() - (int) $data['date'] ) < 14 * DAY_IN_SECONDS;
		$data['is_closed']   = in_array( $data['status_slug'], array( 'sold', 'rented' ), true );
		$data['furnishing_label'] = isset( self::furnishing()[ $data['furnishing'] ] ) && $data['furnishing'] ? self::furnishing()[ $data['furnishing'] ] : '';
		return apply_filters( 'wbw_pm_property_data', $data, $id );
	}

	/**
	 * Build WP_Query args from simple filters. Shared by Search and Filter and Listings,
	 * so every plugin searches properties the same way.
	 *
	 * Filters: keyword, type, purpose, status, location, amenities (array of slugs),
	 * min_price, max_price, beds (minimum), baths (minimum), min_size, max_size,
	 * furnishing, parking (1 = has parking), featured (1), verified (1), ids, exclude,
	 * orderby (newest|oldest|price_asc|price_desc|size|popular|featured|title|rand),
	 * per_page, page, bounds (south,west,north,east).
	 */
	public static function build_query( $f ) {
		$f    = is_array( $f ) ? $f : array();
		$args = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => isset( $f['per_page'] ) ? max( 1, min( 100, (int) $f['per_page'] ) ) : (int) self::opt( 'per_page' ),
			'paged'          => isset( $f['page'] ) ? max( 1, (int) $f['page'] ) : 1,
			'tax_query'      => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_query'     => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		if ( ! empty( $f['keyword'] ) ) {
			$kw = sanitize_text_field( $f['keyword'] );
			// Exact Property ID match wins.
			$by_code = get_posts(
				array(
					'post_type'   => self::POST_TYPE,
					'post_status' => 'publish',
					'fields'      => 'ids',
					'numberposts' => 1,
					'meta_key'    => '_wbw_code', // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value'  => $kw, // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			if ( $by_code ) {
				$args['post__in'] = $by_code;
			} else {
				$args['s'] = $kw;
			}
		}
		foreach ( array( 'type', 'purpose', 'status', 'location' ) as $short ) {
			if ( ! empty( $f[ $short ] ) ) {
				$slugs = array_filter( array_map( 'sanitize_title', (array) ( is_string( $f[ $short ] ) ? explode( ',', $f[ $short ] ) : $f[ $short ] ) ) );
				if ( $slugs ) {
					$args['tax_query'][] = array(
						'taxonomy'         => 'wbw_property_' . $short,
						'field'            => 'slug',
						'terms'            => $slugs,
						'include_children' => true,
					);
				}
			}
		}
		if ( ! empty( $f['amenities'] ) ) {
			foreach ( array_filter( array_map( 'sanitize_title', (array) ( is_string( $f['amenities'] ) ? explode( ',', $f['amenities'] ) : $f['amenities'] ) ) ) as $slug ) {
				$args['tax_query'][] = array(
					'taxonomy' => 'wbw_property_amenity',
					'field'    => 'slug',
					'terms'    => $slug,
				);
			}
		}
		$ranges = array(
			'min_price' => array( 'price', '>=' ),
			'max_price' => array( 'price', '<=' ),
			'beds'      => array( 'bedrooms', '>=' ),
			'baths'     => array( 'bathrooms', '>=' ),
			'min_size'  => array( 'size', '>=' ),
			'max_size'  => array( 'size', '<=' ),
		);
		foreach ( $ranges as $param => $r ) {
			if ( isset( $f[ $param ] ) && '' !== (string) $f[ $param ] && is_numeric( $f[ $param ] ) && (float) $f[ $param ] > 0 ) {
				$args['meta_query'][] = array(
					'key'     => '_wbw_' . $r[0],
					'value'   => (float) $f[ $param ],
					'compare' => $r[1],
					'type'    => 'DECIMAL(16,2)',
				);
			}
		}
		if ( ! empty( $f['furnishing'] ) ) {
			$args['meta_query'][] = array(
				'key'   => '_wbw_furnishing',
				'value' => sanitize_key( $f['furnishing'] ),
			);
		}
		if ( ! empty( $f['parking'] ) ) {
			$args['meta_query'][] = array(
				'key'     => '_wbw_parking',
				'value'   => 0,
				'compare' => '>',
				'type'    => 'NUMERIC',
			);
		}
		foreach ( array( 'featured', 'verified' ) as $flag ) {
			if ( ! empty( $f[ $flag ] ) && in_array( (string) $f[ $flag ], array( '1', 'yes', 'true' ), true ) ) {
				$args['meta_query'][] = array(
					'key'   => '_wbw_' . $flag,
					'value' => '1',
				);
			}
		}
		if ( ! empty( $f['bounds'] ) ) {
			$b = array_map( 'floatval', explode( ',', (string) $f['bounds'] ) );
			if ( 4 === count( $b ) ) {
				$args['meta_query'][] = array( 'key' => '_wbw_lat', 'value' => array( $b[0], $b[2] ), 'compare' => 'BETWEEN', 'type' => 'DECIMAL(10,6)' );
				$args['meta_query'][] = array( 'key' => '_wbw_lng', 'value' => array( $b[1], $b[3] ), 'compare' => 'BETWEEN', 'type' => 'DECIMAL(10,6)' );
			}
		}
		if ( ! empty( $f['ids'] ) ) {
			$ids              = self::ids( is_array( $f['ids'] ) ? implode( ',', $f['ids'] ) : $f['ids'] );
			$args['post__in'] = isset( $args['post__in'] ) ? array_intersect( $args['post__in'], $ids ) : $ids;
			if ( ! $args['post__in'] ) {
				$args['post__in'] = array( 0 );
			}
		}
		if ( ! empty( $f['exclude'] ) ) {
			$args['post__not_in'] = self::ids( is_array( $f['exclude'] ) ? implode( ',', $f['exclude'] ) : $f['exclude'] );
		}

		$orderby = isset( $f['orderby'] ) ? sanitize_key( $f['orderby'] ) : 'newest';
		switch ( $orderby ) {
			case 'oldest':
				$args['orderby'] = 'date';
				$args['order']   = 'ASC';
				break;
			case 'price_asc':
			case 'price_desc':
				$args['meta_query']['wbw_price'] = array( 'key' => '_wbw_price', 'type' => 'DECIMAL(16,2)' );
				$args['orderby']                 = array( 'wbw_price' => 'price_asc' === $orderby ? 'ASC' : 'DESC' );
				break;
			case 'size':
				$args['meta_query']['wbw_size'] = array( 'key' => '_wbw_size', 'type' => 'DECIMAL(16,2)' );
				$args['orderby']                = array( 'wbw_size' => 'DESC' );
				break;
			case 'popular':
				$args['meta_query']['wbw_views'] = array(
					'relation' => 'OR',
					array( 'key' => '_wbw_views', 'compare' => 'EXISTS', 'type' => 'NUMERIC' ),
					array( 'key' => '_wbw_views', 'compare' => 'NOT EXISTS' ),
				);
				$args['orderby'] = array( 'meta_value_num' => 'DESC', 'date' => 'DESC' );
				$args['meta_key'] = '_wbw_views'; // phpcs:ignore WordPress.DB.SlowDBQuery
				unset( $args['meta_query']['wbw_views'] );
				break;
			case 'featured':
				$args['wbw_feat_first'] = 1;
				$args['orderby']        = 'date';
				$args['order']          = 'DESC';
				break;
			case 'title':
				$args['orderby'] = 'title';
				$args['order']   = 'ASC';
				break;
			case 'rand':
				$args['orderby'] = 'rand';
				break;
			default:
				$args['orderby'] = 'date';
				$args['order']   = 'DESC';
		}
		if ( count( $args['tax_query'] ) > 1 ) {
			$args['tax_query']['relation'] = 'AND';
		}
		if ( ! $args['tax_query'] ) {
			unset( $args['tax_query'] );
		}
		if ( ! $args['meta_query'] ) {
			unset( $args['meta_query'] );
		}
		return apply_filters( 'wbw_pm_query_args', $args, $f );
	}

	/* ------------------------------------------------------------ automation */

	/** Give every property a readable ID like WBW-1001. */
	public static function assign_code( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || 'auto-draft' === $post->post_status ) {
			return;
		}
		if ( '' !== (string) get_post_meta( $post_id, '_wbw_code', true ) ) {
			return;
		}
		$o    = self::options();
		$next = max( 1, (int) $o['code_next'] );
		update_post_meta( $post_id, '_wbw_code', sanitize_text_field( $o['code_prefix'] ) . $next );
		$o['code_next'] = $next + 1;
		update_option( self::OPTION, $o );
	}

	/** Count single-property views (not for logged-in editors or bots). */
	public static function count_view() {
		if ( ! is_singular( self::POST_TYPE ) || current_user_can( 'edit_posts' ) || is_preview() ) {
			return;
		}
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( preg_match( '/bot|crawl|spider|slurp|preview/i', $ua ) ) {
			return;
		}
		$id = get_queried_object_id();
		update_post_meta( $id, '_wbw_views', (int) get_post_meta( $id, '_wbw_views', true ) + 1 );
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + 600, 'daily', self::CRON );
		}
	}

	/** Expired listings go back to draft (Pro feature: needs the free key). */
	public static function expire_listings() {
		if ( ! wbwpm_licensed() ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				'fields'      => 'ids',
				'numberposts' => 200,
				'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => '_wbw_expires', 'value' => current_time( 'Y-m-d' ), 'compare' => '<', 'type' => 'DATE' ),
					array( 'key' => '_wbw_expires', 'value' => '', 'compare' => '!=' ),
				),
			)
		);
		foreach ( $ids as $id ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
			update_post_meta( $id, '_wbw_expired', 1 );
			do_action( 'wbw_pm_listing_expired', $id );
		}
	}
}

/* -------------------------------------------------------------------------
 * Public functions for themes and other WBW plugins.
 * ---------------------------------------------------------------------- */

/** Full property data array, or null. */
function wbw_pm_get_property( $id ) {
	return WBWPM_Data::get( $id );
}

/** Formatted price, e.g. "৳ 1,20,00,000" style or "Call for price". */
function wbw_pm_format_price( $id ) {
	return WBWPM_Data::format_price( $id );
}

/** WP_Query args from simple search filters (see WBWPM_Data::build_query). */
function wbw_pm_build_query( $filters ) {
	return WBWPM_Data::build_query( $filters );
}

/** A single field value. */
function wbw_pm_meta( $id, $key ) {
	return WBWPM_Data::meta( $id, $key );
}

/** Manager settings (currency, units, ...). */
function wbw_pm_options() {
	return WBWPM_Data::options();
}

/** Formatted number using the site's thousand separator. */
function wbw_pm_number( $n, $decimals = null ) {
	return WBWPM_Data::format_number( $n, $decimals );
}

/** Which WBW Real Estate plugins are active (for "works better together" hints). */
function wbw_re_suite() {
	return array(
		'WBW Property Manager'          => defined( 'WBWPM_VERSION' ),
		'WBW Property Search and Filter' => defined( 'WBWPS_VERSION' ),
		'WBW Property Listings'         => defined( 'WBWPL_VERSION' ),
		'WBW Property Details Pro'      => defined( 'WBWPD_VERSION' ),
		'WBW Property Map'              => defined( 'WBWMAP_VERSION' ),
		'WBW Property Favorites'        => defined( 'WBWFAV_VERSION' ),
		'WBW Property Comparison'       => defined( 'WBWCMP_VERSION' ),
		'WBW Mortgage Calculator'       => defined( 'WBWMC_VERSION' ),
		'WBW Agent and Agency Manager'  => defined( 'WBWAG_VERSION' ),
		'WBW Property Inquiry Manager'  => defined( 'WBWIQ_VERSION' ),
		'WBW Property Appointment Booking' => defined( 'WBWBK_VERSION' ),
		'WBW Property Submission'       => defined( 'WBWSUB_VERSION' ),
		'WBW User Accounts'             => defined( 'WBWUA_VERSION' ),
		'WBW Real Estate Messaging'     => defined( 'WBWMSG_VERSION' ),
		'WBW Contact Buttons'           => defined( 'WBWCB_VERSION' ),
		'WBW Property Alerts'           => defined( 'WBWAL_VERSION' ),
		'WBW Property Gallery'          => defined( 'WBWPG_VERSION' ),
		'WBW Virtual Property Tour'     => defined( 'WBWVT_VERSION' ),
		'WBW Property Floor Plans'      => defined( 'WBWFP_VERSION' ),
		'WBW Real Estate Reviews'       => defined( 'WBWRV_VERSION' ),
		'WBW Real Estate Membership'    => defined( 'WBWMEM_VERSION' ),
		'WBW Featured Property Manager' => defined( 'WBWFT_VERSION' ),
		'WBW Real Estate Payments'      => defined( 'WBWPAY_VERSION' ),
		'WBW Investment Calculator'     => defined( 'WBWIC_VERSION' ),
		'WBW AI Property Assistant'     => defined( 'WBWAI_VERSION' ),
		'WBW Property Analytics'        => defined( 'WBWAN_VERSION' ),
		'WBW Real Estate SEO'           => defined( 'WBWSEO_VERSION' ),
		'WBW Property Verification'     => defined( 'WBWPV_VERSION' ),
		'WBW Property Locations'        => defined( 'WBWLOC_VERSION' ),
		'WBW Real Estate Core'          => defined( 'WBWCORE_VERSION' ),
	);
}
