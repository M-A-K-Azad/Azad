<?php
/**
 * Property search form, filters and results (AJAX with the free key, page reload without).
 *
 * @package WBWPropertySearch
 */

defined( 'ABSPATH' ) || exit;

class WBWPS_Search {

	const OPTION = 'wbwps_settings';

	/** URL parameters the form uses. */
	const PARAMS = array( 'keyword', 'purpose', 'type', 'location', 'min_price', 'max_price', 'beds', 'baths', 'min_size', 'max_size', 'status', 'furnishing', 'amenities', 'parking', 'verified', 'sort', 'pg' );

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function fields() {
		return array(
			'keyword'    => array( __( 'Keyword / Property ID', 'wbw-property-search' ), false ),
			'purpose'    => array( __( 'Buy / Rent / Lease', 'wbw-property-search' ), false ),
			'type'       => array( __( 'Property type', 'wbw-property-search' ), false ),
			'location'   => array( __( 'Location (with sub-areas)', 'wbw-property-search' ), false ),
			'price'      => array( __( 'Min / max price', 'wbw-property-search' ), false ),
			'beds'       => array( __( 'Bedrooms', 'wbw-property-search' ), false ),
			'baths'      => array( __( 'Bathrooms', 'wbw-property-search' ), true ),
			'size'       => array( __( 'Min / max size', 'wbw-property-search' ), true ),
			'status'     => array( __( 'Status (Available, Sold ...)', 'wbw-property-search' ), true ),
			'furnishing' => array( __( 'Furnishing', 'wbw-property-search' ), true ),
			'amenities'  => array( __( 'Amenities', 'wbw-property-search' ), true ),
			'parking'    => array( __( 'Has parking', 'wbw-property-search' ), true ),
			'verified'   => array( __( 'Verified only', 'wbw-property-search' ), true ),
		);
	}

	public static function defaults() {
		return array(
			'layout'       => 'horizontal',
			'order'        => array( 'purpose', 'keyword', 'location', 'type', 'price', 'beds', 'baths', 'size', 'status', 'furnishing', 'amenities', 'parking', 'verified' ),
			'enabled'      => array( 'purpose', 'keyword', 'location', 'type', 'price', 'beds', 'baths', 'size', 'amenities', 'parking' ),
			'purpose_tabs' => 1,
			'instant'      => 1,
			'button'       => __( 'Search', 'wbw-property-search' ),
			'placeholder'  => __( 'Search by area, project or Property ID', 'wbw-property-search' ),
			'prices'       => '500000,1000000,2500000,5000000,10000000,20000000,50000000',
			'rent_prices'  => '10000,20000,30000,50000,80000,120000,200000',
			'results_page' => 0,
			'per_page'     => 9,
			'columns'      => 3,
			'results_layout' => 'grid',
			'accent'       => '',
			'form_bg'      => '#ffffff',
			'radius'       => 14,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		foreach ( array( 'order', 'enabled' ) as $k ) {
			if ( ! is_array( $o[ $k ] ) ) {
				$o[ $k ] = self::defaults()[ $k ];
			}
		}
		// New fields added in later versions go to the end of the order.
		$o['order'] = array_values( array_unique( array_merge( array_intersect( $o['order'], array_keys( self::fields() ) ), array_keys( self::fields() ) ) ) );
		return $o;
	}

	public static function accent() {
		$o = self::options();
		if ( $o['accent'] ) {
			return $o['accent'];
		}
		return function_exists( 'wbw_pm_options' ) ? wbw_pm_options()['accent'] : '#0e7c66';
	}

	/** Fields that show on the form (advanced ones need the free key). */
	public static function active_fields() {
		$o   = self::options();
		$all = self::fields();
		$out = array();
		foreach ( $o['order'] as $f ) {
			if ( in_array( $f, $o['enabled'], true ) && isset( $all[ $f ] ) && ( ! $all[ $f ][1] || wbwps_licensed() ) ) {
				$out[] = $f;
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------ register */

	public static function register() {
		wp_register_style( 'wbwps', WBWPS_URL . 'assets/search.css', array(), WBWPS_VERSION );
		wp_register_script( 'wbwps', WBWPS_URL . 'assets/search.js', array(), WBWPS_VERSION, true );
		add_shortcode( 'wbw_property_search', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'wbw_property_search_results', array( __CLASS__, 'results_shortcode' ) );
		register_block_type(
			'wbw/property-search',
			array(
				'api_version'     => 2,
				'editor_script'   => 'wbwps-block',
				'render_callback' => static function ( $a ) {
					return self::shortcode(
						array(
							'layout'  => $a['layout'] ?? '',
							'results' => ! empty( $a['results'] ) ? 'yes' : 'no',
						)
					);
				},
				'attributes'      => array(
					'layout'  => array( 'type' => 'string', 'default' => 'horizontal' ),
					'results' => array( 'type' => 'boolean', 'default' => true ),
				),
			)
		);
		wp_register_script( 'wbwps-block', WBWPS_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ), WBWPS_VERSION, true );
	}

	public static function rest() {
		register_rest_route(
			'wbw-ps/v1',
			'/search',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_search' ),
			)
		);
	}

	/* ------------------------------------------------------------ input */

	/** Read and clean the search filters from an array (usually $_GET). */
	public static function filters( $src ) {
		$f = array();
		foreach ( self::PARAMS as $p ) {
			if ( ! isset( $src[ $p ] ) || '' === $src[ $p ] ) {
				continue;
			}
			$v = $src[ $p ];
			if ( 'amenities' === $p ) {
				$v = array_filter( array_map( 'sanitize_title', is_array( $v ) ? $v : explode( ',', (string) $v ) ) );
			} elseif ( in_array( $p, array( 'min_price', 'max_price', 'beds', 'baths', 'min_size', 'max_size', 'pg' ), true ) ) {
				$v = is_numeric( $v ) ? 0 + $v : '';
			} elseif ( 'keyword' === $p ) {
				$v = sanitize_text_field( wp_unslash( (string) $v ) );
			} else {
				$v = sanitize_title( wp_unslash( (string) $v ) );
			}
			if ( '' !== $v && array() !== $v ) {
				$f[ $p ] = $v;
			}
		}
		// Advanced filters need the free key, even when typed into the URL.
		if ( ! wbwps_licensed() ) {
			foreach ( array( 'baths', 'min_size', 'max_size', 'status', 'furnishing', 'amenities', 'parking', 'verified' ) as $adv ) {
				unset( $f[ $adv ] );
			}
		}
		return $f;
	}

	/* ------------------------------------------------------------ results */

	public static function results( $filters, $args = array() ) {
		$o    = self::options();
		$page = max( 1, (int) ( $filters['pg'] ?? 1 ) );
		$sort = $filters['sort'] ?? 'featured';
		$q    = array_merge( $filters, array( 'per_page' => (int) ( $args['per_page'] ?? $o['per_page'] ) ) );
		unset( $q['pg'], $q['sort'] );
		if ( class_exists( 'WBWPL_Render' ) ) {
			$a   = WBWPL_Render::clean_atts(
				array(
					'layout'   => $args['layout'] ?? $o['results_layout'],
					'columns'  => $args['columns'] ?? $o['columns'],
					'per_page' => $q['per_page'],
				)
			);
			$res = WBWPL_Render::results( $a, $page, $sort, $q );
			$res['wrap']  = 'wbw-pl wbw-pl-layout-' . $a['layout'] . ' wbw-pl-hover-' . WBWPL_Render::options()['hover'];
			$res['inner'] = 'wbw-pl-items';
			$res['cols'] = $a['columns'];
			return $res;
		}
		$query = new WP_Query( wbw_pm_build_query( array_merge( $q, array( 'page' => $page, 'orderby' => $sort ) ) ) );
		$html  = '';
		foreach ( $query->posts as $p ) {
			$html .= WBWPM_Frontend::card( $p->ID );
		}
		if ( ! $query->posts ) {
			$html = '<div class="wbw-ps-empty">' . esc_html__( 'No properties match your search. Try removing a filter.', 'wbw-property-search' ) . '</div>';
		}
		return array(
			'html'  => $html,
			'found' => (int) $query->found_posts,
			'pages' => (int) $query->max_num_pages,
			'count' => count( $query->posts ),
			'wrap'  => '',
			'inner' => 'wbwpm-grid',
			'cols'  => (int) ( $args['columns'] ?? $o['columns'] ),
		);
	}

	public static function rest_search( WP_REST_Request $r ) {
		if ( ! function_exists( 'wbw_pm_build_query' ) ) {
			return new WP_Error( 'wbw_ps_missing', 'WBW Property Manager is not active', array( 'status' => 503 ) );
		}
		$filters = self::filters( $r->get_query_params() );
		$res     = self::results(
			$filters,
			array(
				'layout'   => sanitize_key( (string) $r['r_layout'] ),
				'columns'  => (int) $r['r_cols'] ? (int) $r['r_cols'] : null,
				'per_page' => (int) $r['r_per'] ? (int) $r['r_per'] : null,
			)
		);
		$res['pager'] = self::pager( $filters, max( 1, (int) ( $filters['pg'] ?? 1 ) ), $res['pages'] );
		$res['label'] = self::count_label( $res['found'] );
		$res['chips'] = self::chips( $filters );
		return rest_ensure_response( $res );
	}

	public static function count_label( $n ) {
		/* translators: %s: number of properties */
		return sprintf( _n( '%s property found', '%s properties found', $n, 'wbw-property-search' ), number_format_i18n( $n ) );
	}

	private static function pager( $filters, $page, $pages ) {
		if ( $pages < 2 ) {
			return '';
		}
		$links = paginate_links(
			array(
				'base'      => esc_url_raw( add_query_arg( array_merge( self::flat( $filters ), array( 'pg' => '%#%' ) ), self::base_url() ) ),
				'format'    => '',
				'current'   => $page,
				'total'     => $pages,
				'type'      => 'array',
				'prev_text' => '‹',
				'next_text' => '›',
			)
		);
		return $links ? implode( '', $links ) : '';
	}

	private static function base_url() {
		$ref = wp_get_referer();
		$url = $ref ? $ref : home_url( add_query_arg( array() ) );
		return remove_query_arg( self::PARAMS, $url );
	}

	private static function flat( $filters ) {
		$out = array();
		foreach ( $filters as $k => $v ) {
			if ( 'pg' !== $k ) {
				$out[ $k ] = is_array( $v ) ? implode( ',', $v ) : $v;
			}
		}
		return $out;
	}

	/** "Active filter" chips shown above the results, each removable. */
	public static function chips( $filters ) {
		$labels = array();
		$o      = function_exists( 'wbw_pm_options' ) ? wbw_pm_options() : array( 'currency' => '' );
		foreach ( $filters as $k => $v ) {
			switch ( $k ) {
				case 'keyword':
					$labels[ $k ] = '“' . $v . '”';
					break;
				case 'purpose':
				case 'type':
				case 'location':
				case 'status':
					$t            = get_term_by( 'slug', $v, 'wbw_property_' . $k );
					$labels[ $k ] = $t ? $t->name : $v;
					break;
				case 'min_price':
					$labels[ $k ] = sprintf( /* translators: %s: price */ __( 'From %s', 'wbw-property-search' ), $o['currency'] . ' ' . self::short_number( $v ) );
					break;
				case 'max_price':
					$labels[ $k ] = sprintf( /* translators: %s: price */ __( 'Up to %s', 'wbw-property-search' ), $o['currency'] . ' ' . self::short_number( $v ) );
					break;
				case 'beds':
					$labels[ $k ] = sprintf( /* translators: %d: number */ __( '%d+ beds', 'wbw-property-search' ), $v );
					break;
				case 'baths':
					$labels[ $k ] = sprintf( /* translators: %d: number */ __( '%d+ baths', 'wbw-property-search' ), $v );
					break;
				case 'min_size':
					$labels[ $k ] = sprintf( /* translators: %s: size */ __( 'Min %s', 'wbw-property-search' ), number_format_i18n( $v ) );
					break;
				case 'max_size':
					$labels[ $k ] = sprintf( /* translators: %s: size */ __( 'Max %s', 'wbw-property-search' ), number_format_i18n( $v ) );
					break;
				case 'furnishing':
					$labels[ $k ] = class_exists( 'WBWPM_Data' ) && isset( WBWPM_Data::furnishing()[ $v ] ) ? WBWPM_Data::furnishing()[ $v ] : $v;
					break;
				case 'parking':
					$labels[ $k ] = __( 'Parking', 'wbw-property-search' );
					break;
				case 'verified':
					$labels[ $k ] = __( 'Verified', 'wbw-property-search' );
					break;
				case 'amenities':
					foreach ( (array) $v as $slug ) {
						$t                              = get_term_by( 'slug', $slug, 'wbw_property_amenity' );
						$labels[ 'amenities:' . $slug ] = $t ? $t->name : $slug;
					}
					break;
			}
		}
		$html = '';
		foreach ( $labels as $k => $l ) {
			$html .= '<button type="button" class="wbw-ps-chip" data-remove="' . esc_attr( $k ) . '">' . esc_html( $l ) . ' <span aria-hidden="true">×</span><span class="screen-reader-text">' . esc_html__( 'Remove filter', 'wbw-property-search' ) . '</span></button>';
		}
		if ( count( $labels ) > 1 ) {
			$html .= '<button type="button" class="wbw-ps-chip wbw-ps-chip-clear" data-remove="*">' . esc_html__( 'Clear all', 'wbw-property-search' ) . '</button>';
		}
		return $html;
	}

	public static function short_number( $n ) {
		$n = (float) $n;
		if ( $n >= 10000000 ) {
			return rtrim( rtrim( number_format( $n / 10000000, 2 ), '0' ), '.' ) . ' ' . __( 'Crore', 'wbw-property-search' );
		}
		if ( $n >= 100000 ) {
			return rtrim( rtrim( number_format( $n / 100000, 2 ), '0' ), '.' ) . ' ' . __( 'Lakh', 'wbw-property-search' );
		}
		if ( $n >= 1000 ) {
			return rtrim( rtrim( number_format( $n / 1000, 1 ), '0' ), '.' ) . 'K';
		}
		return number_format_i18n( $n );
	}

	/* ------------------------------------------------------------ form */

	private static function terms( $tax, $parent = null ) {
		$args = array( 'taxonomy' => $tax, 'hide_empty' => false, 'orderby' => 'wbw_property_purpose' === $tax ? 'term_id' : 'name' );
		if ( null !== $parent ) {
			$args['parent'] = $parent;
		}
		$t = get_terms( $args );
		return is_wp_error( $t ) ? array() : $t;
	}

	private static function select( $name, $label, $options, $current, $any ) {
		$id   = 'wbw-ps-' . $name . '-' . wp_unique_id();
		$html = '<div class="wbw-ps-field wbw-ps-f-' . esc_attr( $name ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">' . esc_html( $any ) . '</option>';
		foreach ( $options as $v => $l ) {
			$html .= '<option value="' . esc_attr( $v ) . '" ' . selected( (string) $current, (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $html . '</select></div>';
	}

	private static function price_options( $list ) {
		$o   = function_exists( 'wbw_pm_options' ) ? wbw_pm_options() : array( 'currency' => '' );
		$out = array();
		foreach ( array_filter( array_map( 'floatval', explode( ',', (string) $list ) ) ) as $p ) {
			$out[ (string) $p ] = $o['currency'] . ' ' . self::short_number( $p );
		}
		return $out;
	}

	/** The location select: top level areas, with children shown as indented options. */
	private static function location_options() {
		$out = array();
		$add = static function ( $parent, $depth ) use ( &$add, &$out ) {
			foreach ( self::terms( 'wbw_property_location', $parent ) as $t ) {
				$out[ $t->slug ] = str_repeat( '— ', $depth ) . $t->name;
				if ( $depth < 3 ) {
					$add( $t->term_id, $depth + 1 );
				}
			}
		};
		$add( 0, 0 );
		return $out;
	}

	public static function form( $atts, $f ) {
		$o      = self::options();
		$fields = self::active_fields();
		$layout = $atts['layout'];
		$html   = '';
		$adv    = '';
		$purposes = self::terms( 'wbw_property_purpose' );
		$main_fields = 'horizontal' === $layout ? array( 'keyword', 'location', 'type', 'price' ) : ( 'compact' === $layout ? array( 'keyword', 'location', 'type' ) : $fields );

		foreach ( $fields as $field ) {
			$out = '';
			switch ( $field ) {
				case 'keyword':
					$id   = 'wbw-ps-kw-' . wp_unique_id();
					$out .= '<div class="wbw-ps-field wbw-ps-f-keyword"><label for="' . esc_attr( $id ) . '">' . esc_html__( 'Keyword', 'wbw-property-search' ) . '</label><input id="' . esc_attr( $id ) . '" type="search" name="keyword" value="' . esc_attr( $f['keyword'] ?? '' ) . '" placeholder="' . esc_attr( $o['placeholder'] ) . '" autocomplete="off"></div>';
					break;
				case 'purpose':
					if ( $o['purpose_tabs'] && 'sidebar' !== $layout ) {
						continue 2; // Shown as tabs above the form.
					}
					$out .= self::select( 'purpose', __( 'Purpose', 'wbw-property-search' ), wp_list_pluck( $purposes, 'name', 'slug' ), $f['purpose'] ?? '', __( 'Buy or rent', 'wbw-property-search' ) );
					break;
				case 'type':
					$out .= self::select( 'type', __( 'Property type', 'wbw-property-search' ), wp_list_pluck( self::terms( 'wbw_property_type' ), 'name', 'slug' ), $f['type'] ?? '', __( 'All types', 'wbw-property-search' ) );
					break;
				case 'location':
					$out .= self::select( 'location', __( 'Location', 'wbw-property-search' ), self::location_options(), $f['location'] ?? '', __( 'All locations', 'wbw-property-search' ) );
					break;
				case 'price':
					$rent = isset( $f['purpose'] ) && false !== strpos( $f['purpose'], 'rent' );
					$list = self::price_options( $rent ? $o['rent_prices'] : $o['prices'] );
					$out .= '<div class="wbw-ps-field wbw-ps-f-price wbw-ps-pair" data-sale="' . esc_attr( wp_json_encode( self::price_options( $o['prices'] ) ) ) . '" data-rent="' . esc_attr( wp_json_encode( self::price_options( $o['rent_prices'] ) ) ) . '"><span class="wbw-ps-label">' . esc_html__( 'Price', 'wbw-property-search' ) . '</span><div>';
					$out .= str_replace( array( '<div class="wbw-ps-field wbw-ps-f-min_price">', '</select></div>' ), array( '', '</select>' ), self::select( 'min_price', __( 'Min price', 'wbw-property-search' ), $list, $f['min_price'] ?? '', __( 'Min', 'wbw-property-search' ) ) );
					$out .= str_replace( array( '<div class="wbw-ps-field wbw-ps-f-max_price">', '</select></div>' ), array( '', '</select>' ), self::select( 'max_price', __( 'Max price', 'wbw-property-search' ), $list, $f['max_price'] ?? '', __( 'Max', 'wbw-property-search' ) ) );
					$out .= '</div></div>';
					break;
				case 'beds':
				case 'baths':
					$cur  = (int) ( $f[ $field ] ?? 0 );
					$out .= '<fieldset class="wbw-ps-field wbw-ps-f-' . $field . ' wbw-ps-pills"><legend>' . esc_html( 'beds' === $field ? __( 'Bedrooms', 'wbw-property-search' ) : __( 'Bathrooms', 'wbw-property-search' ) ) . '</legend><div>';
					foreach ( array( 0, 1, 2, 3, 4, 5 ) as $n ) {
						$out .= '<label><input type="radio" name="' . $field . '" value="' . ( $n ? $n : '' ) . '" ' . checked( $cur, $n, false ) . '><span>' . ( $n ? $n . '+' : esc_html__( 'Any', 'wbw-property-search' ) ) . '</span></label>';
					}
					$out .= '</div></fieldset>';
					break;
				case 'size':
					$unit = function_exists( 'wbw_pm_options' ) ? wbw_pm_options()['area_unit'] : '';
					$out .= '<div class="wbw-ps-field wbw-ps-f-size wbw-ps-pair"><span class="wbw-ps-label">' . esc_html( sprintf( /* translators: %s: unit */ __( 'Size (%s)', 'wbw-property-search' ), $unit ) ) . '</span><div>';
					$out .= '<input type="number" min="0" name="min_size" inputmode="numeric" placeholder="' . esc_attr__( 'Min', 'wbw-property-search' ) . '" aria-label="' . esc_attr__( 'Minimum size', 'wbw-property-search' ) . '" value="' . esc_attr( $f['min_size'] ?? '' ) . '">';
					$out .= '<input type="number" min="0" name="max_size" inputmode="numeric" placeholder="' . esc_attr__( 'Max', 'wbw-property-search' ) . '" aria-label="' . esc_attr__( 'Maximum size', 'wbw-property-search' ) . '" value="' . esc_attr( $f['max_size'] ?? '' ) . '"></div></div>';
					break;
				case 'status':
					$out .= self::select( 'status', __( 'Status', 'wbw-property-search' ), wp_list_pluck( self::terms( 'wbw_property_status' ), 'name', 'slug' ), $f['status'] ?? '', __( 'Any status', 'wbw-property-search' ) );
					break;
				case 'furnishing':
					$opts = class_exists( 'WBWPM_Data' ) ? array_filter( WBWPM_Data::furnishing(), static function ( $k ) { return '' !== $k; }, ARRAY_FILTER_USE_KEY ) : array();
					$out .= self::select( 'furnishing', __( 'Furnishing', 'wbw-property-search' ), $opts, $f['furnishing'] ?? '', __( 'Any', 'wbw-property-search' ) );
					break;
				case 'amenities':
					$sel  = (array) ( $f['amenities'] ?? array() );
					$out .= '<fieldset class="wbw-ps-field wbw-ps-f-amenities"><legend>' . esc_html__( 'Amenities', 'wbw-property-search' ) . '</legend><div class="wbw-ps-checks">';
					foreach ( self::terms( 'wbw_property_amenity' ) as $t ) {
						$out .= '<label><input type="checkbox" name="amenities[]" value="' . esc_attr( $t->slug ) . '" ' . checked( in_array( $t->slug, $sel, true ), true, false ) . '> ' . esc_html( $t->name ) . '</label>';
					}
					$out .= '</div></fieldset>';
					break;
				case 'parking':
				case 'verified':
					$out .= '<label class="wbw-ps-field wbw-ps-toggle"><input type="checkbox" name="' . $field . '" value="1" ' . checked( ! empty( $f[ $field ] ), true, false ) . '> <span>' . esc_html( 'parking' === $field ? __( 'With parking', 'wbw-property-search' ) : __( 'Verified properties only', 'wbw-property-search' ) ) . '</span></label>';
					break;
			}
			if ( in_array( $field, $main_fields, true ) ) {
				$html .= $out;
			} else {
				$adv .= $out;
			}
		}

		$tabs = '';
		if ( in_array( 'purpose', $fields, true ) && $o['purpose_tabs'] && 'sidebar' !== $layout && $purposes ) {
			$cur  = $f['purpose'] ?? '';
			$tabs = '<div class="wbw-ps-tabs" role="radiogroup" aria-label="' . esc_attr__( 'Purpose', 'wbw-property-search' ) . '"><label><input type="radio" name="purpose" value="" ' . checked( $cur, '', false ) . '><span>' . esc_html__( 'All', 'wbw-property-search' ) . '</span></label>';
			foreach ( $purposes as $t ) {
				$tabs .= '<label><input type="radio" name="purpose" value="' . esc_attr( $t->slug ) . '" ' . checked( $cur, $t->slug, false ) . '><span>' . esc_html( $t->name ) . '</span></label>';
			}
			$tabs .= '</div>';
		}

		$action = $atts['action'];
		ob_start();
		?>
		<form class="wbw-ps-form" method="get" action="<?php echo esc_url( $action ); ?>" role="search">
			<?php echo $tabs; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div class="wbw-ps-main">
				<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php if ( 'sidebar' !== $layout ) : ?>
					<div class="wbw-ps-actions">
						<?php if ( $adv ) : ?><button type="button" class="wbw-ps-more-btn" aria-expanded="false"><span class="wbw-ps-ic">⚙</span> <?php esc_html_e( 'More filters', 'wbw-property-search' ); ?></button><?php endif; ?>
						<button type="submit" class="wbw-ps-submit"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg> <?php echo esc_html( $o['button'] ); ?></button>
					</div>
				<?php endif; ?>
			</div>
			<?php if ( $adv && 'sidebar' !== $layout ) : ?><div class="wbw-ps-adv" hidden><?php echo $adv; // phpcs:ignore WordPress.Security.EscapeOutput ?></div><?php endif; ?>
			<?php if ( 'sidebar' === $layout ) : ?>
				<div class="wbw-ps-actions wbw-ps-actions-side">
					<button type="submit" class="wbw-ps-submit"><?php echo esc_html( $o['button'] ); ?></button>
					<button type="reset" class="wbw-ps-reset"><?php esc_html_e( 'Reset', 'wbw-property-search' ); ?></button>
				</div>
			<?php endif; ?>
		</form>
		<?php
		return ob_get_clean();
	}

	/* ------------------------------------------------------------ shortcodes */

	public static function shortcode( $atts ) {
		if ( ! function_exists( 'wbw_pm_build_query' ) ) {
			return current_user_can( 'activate_plugins' ) ? '<p class="wbw-ps-notice">' . esc_html__( 'WBW Property Search and Filter needs the free WBW Property Manager plugin.', 'wbw-property-search' ) . '</p>' : '';
		}
		$o    = self::options();
		$atts = shortcode_atts(
			array(
				'layout'   => $o['layout'],
				'results'  => '',
				'action'   => '',
				'columns'  => $o['columns'],
				'per_page' => $o['per_page'],
				'results_layout' => $o['results_layout'],
				'title'    => '',
			),
			$atts,
			'wbw_property_search'
		);
		$atts['layout'] = in_array( $atts['layout'], array( 'horizontal', 'sidebar', 'compact' ), true ) ? $atts['layout'] : 'horizontal';
		$results_page   = (int) $o['results_page'] ? get_permalink( (int) $o['results_page'] ) : '';
		if ( '' === $atts['results'] ) {
			// Show results here unless a separate results page is set and this is not it.
			$atts['results'] = ( $results_page && (int) $o['results_page'] !== get_queried_object_id() ) ? 'no' : 'yes';
		}
		$show_results   = 'yes' === $atts['results'];
		$atts['action'] = $atts['action'] ? esc_url_raw( $atts['action'] ) : ( $show_results || ! $results_page ? '' : $results_page );
		$f              = self::filters( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification -- public search form.
		self::enqueue();
		$uid = 'wbw-ps-' . wp_unique_id();
		ob_start();
		?>
		<div id="<?php echo esc_attr( $uid ); ?>" class="wbw-ps wbw-ps-<?php echo esc_attr( $atts['layout'] ); ?><?php echo $show_results ? ' has-results' : ''; ?>" data-instant="<?php echo $o['instant'] && wbwps_licensed() ? '1' : '0'; ?>" data-results="<?php echo $show_results ? '1' : '0'; ?>" data-r-layout="<?php echo esc_attr( $atts['results_layout'] ); ?>" data-r-cols="<?php echo (int) $atts['columns']; ?>" data-r-per="<?php echo (int) $atts['per_page']; ?>" style="--wbw-ps-accent:<?php echo esc_attr( self::accent() ); ?>;--wbw-ps-bg:<?php echo esc_attr( $o['form_bg'] ); ?>;--wbw-ps-radius:<?php echo (int) $o['radius']; ?>px">
			<?php if ( $atts['title'] ) : ?><h2 class="wbw-ps-title"><?php echo esc_html( $atts['title'] ); ?></h2><?php endif; ?>
			<?php if ( 'sidebar' === $atts['layout'] ) : ?>
				<button type="button" class="wbw-ps-drawer-btn" aria-expanded="false"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg> <?php esc_html_e( 'Filters', 'wbw-property-search' ); ?> <span class="wbw-ps-badge"<?php echo count( $f ) ? '' : ' hidden'; ?>><?php echo (int) count( array_diff_key( $f, array( 'sort' => 1, 'pg' => 1 ) ) ); ?></span></button>
				<div class="wbw-ps-layout">
					<aside class="wbw-ps-side"><div class="wbw-ps-side-head"><strong><?php esc_html_e( 'Filters', 'wbw-property-search' ); ?></strong><button type="button" class="wbw-ps-drawer-x" aria-label="<?php esc_attr_e( 'Close filters', 'wbw-property-search' ); ?>">×</button></div><?php echo self::form( $atts, $f ); // phpcs:ignore WordPress.Security.EscapeOutput ?></aside>
					<div class="wbw-ps-main-col"><?php echo $show_results ? self::results_html( $f, $atts ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				</div>
			<?php else : ?>
				<?php echo self::form( $atts, $f ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo $show_results ? self::results_html( $f, $atts ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/** Results only, for a separate results page: [wbw_property_search_results]. */
	public static function results_shortcode( $atts ) {
		if ( ! function_exists( 'wbw_pm_build_query' ) ) {
			return '';
		}
		$o    = self::options();
		$atts = shortcode_atts( array( 'columns' => $o['columns'], 'per_page' => $o['per_page'], 'results_layout' => $o['results_layout'] ), $atts, 'wbw_property_search_results' );
		self::enqueue();
		return '<div class="wbw-ps wbw-ps-results-only has-results" data-instant="0" data-results="1" data-r-layout="' . esc_attr( $atts['results_layout'] ) . '" data-r-cols="' . (int) $atts['columns'] . '" data-r-per="' . (int) $atts['per_page'] . '" style="--wbw-ps-accent:' . esc_attr( self::accent() ) . '">' . self::results_html( self::filters( $_GET ), $atts ) . '</div>'; // phpcs:ignore WordPress.Security.NonceVerification
	}

	private static function results_html( $f, $atts ) {
		$res  = self::results( $f, array( 'layout' => $atts['results_layout'], 'columns' => $atts['columns'], 'per_page' => $atts['per_page'] ) );
		$sort = $f['sort'] ?? 'featured';
		$opts = class_exists( 'WBWPL_Render' ) ? WBWPL_Render::sort_options() : array(
			'featured'   => __( 'Featured first', 'wbw-property-search' ),
			'newest'     => __( 'Newest', 'wbw-property-search' ),
			'price_asc'  => __( 'Price: low to high', 'wbw-property-search' ),
			'price_desc' => __( 'Price: high to low', 'wbw-property-search' ),
			'size'       => __( 'Largest area', 'wbw-property-search' ),
			'popular'    => __( 'Most popular', 'wbw-property-search' ),
		);
		$html  = '<div class="wbw-ps-results">';
		$html .= '<div class="wbw-ps-bar"><strong class="wbw-ps-count" aria-live="polite">' . esc_html( self::count_label( $res['found'] ) ) . '</strong><label class="wbw-ps-sort"><span>' . esc_html__( 'Sort by', 'wbw-property-search' ) . '</span> <select name="sort" form="">';
		foreach ( $opts as $k => $l ) {
			$html .= '<option value="' . esc_attr( $k ) . '" ' . selected( $sort, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		$html .= '</select></label></div>';
		$html .= '<div class="wbw-ps-chips">' . self::chips( $f ) . '</div>';
		$html .= '<div class="wbw-ps-items ' . esc_attr( $res['wrap'] ) . '" style="--wbw-pl-cols:' . (int) $res['cols'] . ';--wbw-cols:' . (int) $res['cols'] . '"><div class="' . esc_attr( $res['inner'] ) . '">' . $res['html'] . '</div></div>';
		$html .= '<nav class="wbw-ps-pages wbw-pl-pages" aria-label="' . esc_attr__( 'Result pages', 'wbw-property-search' ) . '">' . self::pager( $f, max( 1, (int) ( $f['pg'] ?? 1 ) ), $res['pages'] ) . '</nav>';
		return $html . '</div>';
	}

	public static function enqueue() {
		wp_enqueue_style( 'wbwps' );
		wp_enqueue_script( 'wbwps' );
		if ( class_exists( 'WBWPL_Render' ) ) {
			WBWPL_Render::enqueue();
		} else {
			wp_enqueue_style( 'wbwpm-front' );
		}
		wp_localize_script(
			'wbwps',
			'WBWPS',
			array(
				'rest'     => esc_url_raw( rest_url( 'wbw-ps/v1/search' ) ),
				'licensed' => wbwps_licensed(),
				'params'   => self::PARAMS,
				'i18n'     => array( 'error' => __( 'Search failed. Please try again.', 'wbw-property-search' ) ),
			)
		);
	}
}
