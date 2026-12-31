<?php
/**
 * Property Map: interactive map with price markers, map + list view, "search this area",
 * "near me" discovery and a nearby-properties map on the property page.
 *
 * @package WBWPropertyMap
 */

defined( 'ABSPATH' ) || exit;

class WBWMAP_Core {

	const OPTION = 'wbwmap_settings';

	/** Search filters the map understands (same names as WBW Property Search links). */
	const FILTERS = array( 'keyword', 'purpose', 'type', 'status', 'location', 'amenities', 'min_price', 'max_price', 'beds', 'baths', 'min_size', 'max_size', 'furnishing', 'parking', 'featured', 'verified' );

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_filter( 'wbw_pd_html', array( __CLASS__, 'details_map' ), 12, 2 );
		add_filter( 'the_content', array( __CLASS__, 'basic_single' ), 32 );
	}

	/* ------------------------------------------------------------ settings */

	public static function defaults() {
		return array(
			'tiles'          => 'osm',
			'mapbox_token'   => '',
			'mapbox_style'   => 'mapbox/streets-v12',
			'lat'            => '23.7808',
			'lng'            => '90.4152',
			'zoom'           => 12,
			'height'         => 560,
			'layout'         => 'split',
			'marker'         => 'price',
			'cluster'        => 1,
			'max'            => 300,
			'search_area'    => 1,
			'near_me'        => 1,
			'radius'         => 5,
			'scroll_zoom'    => 0,
			'on_details'     => 1,
			'nearby_radius'  => 3,
			'nearby_count'   => 12,
			'accent'         => '',
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	public static function accent() {
		$o = self::options();
		if ( $o['accent'] ) {
			return $o['accent'];
		}
		return function_exists( 'wbw_pm_options' ) ? (string) wbw_pm_options()['accent'] : '#0e7c66';
	}

	/** Tile layer URL, attribution and max zoom for the chosen map style. */
	public static function tiles() {
		$o   = self::options();
		$osm = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
		switch ( $o['tiles'] ) {
			case 'mapbox':
				if ( $o['mapbox_token'] ) {
					return array(
						'url'  => 'https://api.mapbox.com/styles/v1/' . rawurlencode( $o['mapbox_style'] ) . '/tiles/256/{z}/{x}/{y}@2x?access_token=' . rawurlencode( $o['mapbox_token'] ),
						'attr' => '&copy; <a href="https://www.mapbox.com/about/maps/">Mapbox</a> ' . $osm,
						'max'  => 20,
					);
				}
				// No token: fall through to OpenStreetMap.
			case 'osm':
				return array(
					'url'  => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
					'attr' => $osm,
					'max'  => 19,
				);
			case 'light':
				return array(
					'url'  => 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png',
					'attr' => $osm . ' &copy; <a href="https://carto.com/attributions">CARTO</a>',
					'max'  => 20,
				);
			default:
				return array(
					'url'  => 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
					'attr' => $osm . ' &copy; <a href="https://carto.com/attributions">CARTO</a>',
					'max'  => 20,
				);
		}
	}

	/* ------------------------------------------------------------ assets */

	public static function register_assets() {
		wp_register_style( 'wbwmap-leaflet', WBWMAP_URL . 'vendor/leaflet/leaflet.css', array(), '1.9.4' );
		wp_register_style( 'wbwmap-cluster', WBWMAP_URL . 'vendor/markercluster/MarkerCluster.css', array( 'wbwmap-leaflet' ), '1.5.3' );
		wp_register_style( 'wbwmap', WBWMAP_URL . 'assets/map.css', array( 'wbwmap-leaflet', 'wbwmap-cluster' ), WBWMAP_VERSION );
		wp_add_inline_style( 'wbwmap', ':root{--wbwmap-accent:' . esc_attr( self::accent() ) . '}' );
		wp_register_script( 'wbwmap-leaflet', WBWMAP_URL . 'vendor/leaflet/leaflet.js', array(), '1.9.4', true );
		wp_register_script( 'wbwmap-cluster', WBWMAP_URL . 'vendor/markercluster/leaflet.markercluster.js', array( 'wbwmap-leaflet' ), '1.5.3', true );
		wp_register_script( 'wbwmap', WBWMAP_URL . 'assets/map.js', array( 'wbwmap-leaflet', 'wbwmap-cluster' ), WBWMAP_VERSION, true );
		$t = self::tiles();
		wp_localize_script(
			'wbwmap',
			'WBWMAP',
			array(
				'rest'  => esc_url_raw( rest_url( 'wbw-map/v1/points' ) ),
				'tiles' => $t,
				'img'   => WBWMAP_URL . 'vendor/leaflet/images/',
				'i18n'  => array(
					'area'     => __( 'Search this area', 'wbw-property-map' ),
					'near'     => __( 'Near me', 'wbw-property-map' ),
					'locating' => __( 'Finding you…', 'wbw-property-map' ),
					'noGeo'    => __( 'Your location is not available. Please allow location access and try again.', 'wbw-property-map' ),
					'loading'  => __( 'Loading properties…', 'wbw-property-map' ),
					'none'     => __( 'No properties with a map location here. Try zooming out or clearing filters.', 'wbw-property-map' ),
					/* translators: %s: number */
					'count'    => __( '%s properties', 'wbw-property-map' ),
					'one'      => __( '1 property', 'wbw-property-map' ),
					/* translators: %s: number */
					'capped'   => __( 'Showing the first %s – zoom in to see more.', 'wbw-property-map' ),
					'map'      => __( 'Map', 'wbw-property-map' ),
					'list'     => __( 'List', 'wbw-property-map' ),
					'view'     => __( 'View details', 'wbw-property-map' ),
					'here'     => __( 'This property', 'wbw-property-map' ),
					'you'      => __( 'You are here', 'wbw-property-map' ),
					'km'       => __( 'km', 'wbw-property-map' ),
					'away'     => __( 'away', 'wbw-property-map' ),
					'within'   => __( 'Within', 'wbw-property-map' ),
					'beds'     => __( 'Beds', 'wbw-property-map' ),
					'baths'    => __( 'Baths', 'wbw-property-map' ),
					'error'    => __( 'The map could not load properties. Please reload the page.', 'wbw-property-map' ),
				),
			)
		);
	}

	public static function enqueue() {
		if ( ! wp_script_is( 'wbwmap', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_style( 'wbwmap' );
		wp_enqueue_script( 'wbwmap' );
	}

	/* ------------------------------------------------------------ shortcode */

	public static function register() {
		add_shortcode( 'wbw_property_map', array( __CLASS__, 'shortcode' ) );
		wp_register_script( 'wbwmap-block', WBWMAP_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWMAP_VERSION, true );
		$terms = array();
		foreach ( array( 'purpose', 'type', 'location' ) as $short ) {
			$list = taxonomy_exists( 'wbw_property_' . $short ) ? get_terms( array( 'taxonomy' => 'wbw_property_' . $short, 'hide_empty' => false ) ) : array();
			$terms[ $short ] = is_wp_error( $list ) ? array() : array_map( static function ( $t ) { return array( 'value' => $t->slug, 'label' => $t->name ); }, $list );
		}
		wp_localize_script( 'wbwmap-block', 'WBWMAP_BLOCK', array( 'terms' => $terms ) );
		register_block_type(
			'wbw/property-map',
			array(
				'api_version'     => 2,
				'editor_script'   => 'wbwmap-block',
				'render_callback' => static function ( $a ) {
					$a['featured'] = ! empty( $a['featured'] ) ? 'yes' : '';
					return self::shortcode( $a );
				},
				'attributes'      => array(
					'layout'   => array( 'type' => 'string', 'default' => '' ),
					'height'   => array( 'type' => 'number', 'default' => 0 ),
					'purpose'  => array( 'type' => 'string', 'default' => '' ),
					'type'     => array( 'type' => 'string', 'default' => '' ),
					'location' => array( 'type' => 'string', 'default' => '' ),
					'featured' => array( 'type' => 'boolean', 'default' => false ),
				),
			)
		);
	}

	/**
	 * [wbw_property_map layout="split|map" height="560" purpose="" type="" location="" featured=""
	 *   near="property ID" radius="3" zoom="" lat="" lng="" filters="url|none" near_me="yes" search_area="yes"]
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array(
				'layout'      => '',
				'height'      => 0,
				'purpose'     => '',
				'type'        => '',
				'status'      => '',
				'location'    => '',
				'featured'    => '',
				'verified'    => '',
				'ids'         => '',
				'near'        => 0,
				'radius'      => 0,
				'zoom'        => 0,
				'lat'         => '',
				'lng'         => '',
				'filters'     => 'url',
				'near_me'     => '',
				'search_area' => '',
				'title'       => '',
			),
			is_array( $atts ) ? $atts : array(),
			'wbw_property_map'
		);
		if ( ! function_exists( 'wbw_pm_build_query' ) ) {
			return '';
		}
		self::enqueue();
		$layout = in_array( $a['layout'], array( 'split', 'map' ), true ) ? $a['layout'] : $o['layout'];
		$height = (int) $a['height'] > 0 ? (int) $a['height'] : (int) $o['height'];
		$f      = array();
		foreach ( array( 'purpose', 'type', 'status', 'location', 'ids' ) as $k ) {
			if ( '' !== (string) $a[ $k ] ) {
				$f[ $k ] = sanitize_text_field( $a[ $k ] );
			}
		}
		foreach ( array( 'featured', 'verified' ) as $k ) {
			if ( in_array( (string) $a[ $k ], array( '1', 'yes', 'true' ), true ) ) {
				$f[ $k ] = 1;
			}
		}
		$cfg = array(
			'filters'    => (object) $f,
			'fromUrl'    => 'none' !== $a['filters'],
			'urlKeys'    => self::FILTERS,
			'layout'     => $layout,
			'marker'     => $o['marker'],
			'cluster'    => (bool) $o['cluster'],
			'searchArea' => '' !== $a['search_area'] ? 'yes' === $a['search_area'] : (bool) $o['search_area'],
			'nearMe'     => '' !== $a['near_me'] ? 'yes' === $a['near_me'] : (bool) $o['near_me'],
			'radius'     => (float) ( $a['radius'] ? $a['radius'] : $o['radius'] ),
			'scroll'     => (bool) $o['scroll_zoom'],
			'lat'        => (float) ( '' !== $a['lat'] ? $a['lat'] : $o['lat'] ),
			'lng'        => (float) ( '' !== $a['lng'] ? $a['lng'] : $o['lng'] ),
			'zoom'       => (int) ( $a['zoom'] ? $a['zoom'] : $o['zoom'] ),
		);
		$near = absint( $a['near'] );
		if ( $near ) {
			$lat = (float) get_post_meta( $near, '_wbw_lat', true );
			$lng = (float) get_post_meta( $near, '_wbw_lng', true );
			if ( ! $lat || ! $lng ) {
				return '';
			}
			$cfg['center']   = array( 'id' => $near, 'lat' => $lat, 'lng' => $lng, 't' => html_entity_decode( get_the_title( $near ), ENT_QUOTES, 'UTF-8' ) );
			$cfg['radius']   = (float) ( $a['radius'] ? $a['radius'] : $o['nearby_radius'] );
			$cfg['limit']    = max( 1, min( 50, (int) $o['nearby_count'] ) );
			$cfg['fromUrl']  = false;
			$cfg['nearMe']   = false;
			$cfg['filters']  = (object) array();
		}
		$h  = '<div class="wbwmap wbwmap-' . esc_attr( $layout ) . ( $near ? '' : ' alignwide' ) . '" data-wbwmap="' . esc_attr( wp_json_encode( $cfg ) ) . '" style="--wbwmap-h:' . (int) $height . 'px">';
		$h .= $a['title'] ? '<h2 class="wbwmap-title">' . esc_html( $a['title'] ) . '</h2>' : '';
		$h .= '<div class="wbwmap-bar"><span class="wbwmap-count" aria-live="polite"></span><span class="wbwmap-bar-r">';
		if ( $cfg['nearMe'] ) {
			$h .= '<label class="wbwmap-radius"><span class="screen-reader-text">' . esc_html__( 'Distance', 'wbw-property-map' ) . '</span><select data-wbwmap-radius>';
			foreach ( array( 1, 2, 3, 5, 10, 25, 50 ) as $km ) {
				$h .= '<option value="' . (int) $km . '" ' . selected( (float) $cfg['radius'], (float) $km, false ) . '>' . esc_html( sprintf( /* translators: %d: km */ __( 'Within %d km', 'wbw-property-map' ), $km ) ) . '</option>';
			}
			$h .= '</select></label><button type="button" class="wbwmap-btn" data-wbwmap-near><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="7"/></svg>' . esc_html__( 'Near me', 'wbw-property-map' ) . '</button>';
		}
		if ( 'split' === $layout ) {
			$h .= '<span class="wbwmap-toggle" role="tablist"><button type="button" role="tab" aria-selected="true" data-wbwmap-show="map">' . esc_html__( 'Map', 'wbw-property-map' ) . '</button><button type="button" role="tab" aria-selected="false" data-wbwmap-show="list">' . esc_html__( 'List', 'wbw-property-map' ) . '</button></span>';
		}
		$h .= '</span></div><div class="wbwmap-body">';
		if ( 'split' === $layout ) {
			$h .= '<div class="wbwmap-list" data-wbwmap-list tabindex="-1"></div>';
		}
		$h .= '<div class="wbwmap-canvas"><div class="wbwmap-map" role="region" aria-label="' . esc_attr__( 'Property map', 'wbw-property-map' ) . '"><noscript>' . esc_html__( 'Please turn on JavaScript to see the map.', 'wbw-property-map' ) . '</noscript><span class="wbwmap-ph">' . esc_html__( 'The interactive map loads here on your live page.', 'wbw-property-map' ) . '</span></div>';
		if ( $cfg['searchArea'] ) {
			$h .= '<button type="button" class="wbwmap-area" data-wbwmap-area hidden>' . esc_html__( 'Search this area', 'wbw-property-map' ) . '</button>';
		}
		$h .= '</div></div></div>';
		return $h;
	}

	/* ------------------------------------------------------------ property pages */

	/** Replace the small Details Pro location map with the interactive nearby map. */
	public static function details_map( $html, $id ) {
		if ( ! self::options()['on_details'] || false === strpos( $html, 'class="wbw-pd-map"' ) ) {
			return $html;
		}
		$map = self::shortcode( array( 'near' => $id, 'layout' => 'map', 'height' => 380 ) );
		if ( ! $map ) {
			return $html;
		}
		$new = '<div class="wbwmap-in-details">' . $map . '<p class="wbwmap-legend">' . esc_html__( 'Nearby properties are shown around this one.', 'wbw-property-map' ) . '</p></div>';
		return preg_replace_callback(
			'#<div class="wbw-pd-map">.*?</iframe></div>#s',
			static function () use ( $new ) {
				return $new;
			},
			$html,
			1
		);
	}

	/** Without Details Pro: a nearby map under the property description. */
	public static function basic_single( $content ) {
		if ( defined( 'WBWPD_VERSION' ) || ! self::options()['on_details'] || ! is_singular( 'wbw_property' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$map = self::shortcode( array( 'near' => get_the_ID(), 'layout' => 'map', 'height' => 380 ) );
		return $map ? $content . '<h3 class="wbwmap-heading">' . esc_html__( 'Location & nearby properties', 'wbw-property-map' ) . '</h3>' . $map : $content;
	}

	/* ------------------------------------------------------------ REST */

	public static function rest() {
		register_rest_route(
			'wbw-map/v1',
			'/points',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_points' ),
			)
		);
	}

	/** Short price for the marker: 1.2 Cr, 45 L, 25K, 1.5M. */
	public static function short_price( $id ) {
		$label = (string) get_post_meta( $id, '_wbw_price_label', true );
		$price = (float) get_post_meta( $id, '_wbw_price', true );
		if ( '' !== $label || $price <= 0 ) {
			return '';
		}
		$o      = function_exists( 'wbw_pm_options' ) ? wbw_pm_options() : array( 'currency' => '', 'currency_pos' => 'before' );
		$cur    = (string) $o['currency'];
		$indian = in_array( $cur, array( '৳', '₹', 'Tk', 'BDT', 'Rs', 'INR', '₨' ), true );
		$fmt    = static function ( $n ) {
			$dec = $n < 10 ? 2 : ( $n < 100 ? 1 : 0 );
			return false !== strpos( $s = number_format( $n, $dec, '.', '' ), '.' ) ? rtrim( rtrim( $s, '0' ), '.' ) : $s;
		};
		if ( $indian && $price >= 10000000 ) {
			$s = $fmt( $price / 10000000 ) . ' Cr';
		} elseif ( $indian && $price >= 100000 ) {
			$s = $fmt( $price / 100000 ) . ' L';
		} elseif ( $price >= 1000000000 ) {
			$s = $fmt( $price / 1000000000 ) . 'B';
		} elseif ( $price >= 1000000 ) {
			$s = $fmt( $price / 1000000 ) . 'M';
		} elseif ( $price >= 1000 ) {
			$s = $fmt( $price / 1000 ) . 'K';
		} else {
			$s = $fmt( $price );
		}
		$s = 'after' === $o['currency_pos'] ? $s . ' ' . $cur : $cur . $s;
		return apply_filters( 'wbw_map_short_price', $s, $id, $price );
	}

	private static function distance( $lat1, $lng1, $lat2, $lng2 ) {
		$r  = 6371;
		$dl = deg2rad( $lat2 - $lat1 );
		$dn = deg2rad( $lng2 - $lng1 );
		$x  = sin( $dl / 2 ) ** 2 + cos( deg2rad( $lat1 ) ) * cos( deg2rad( $lat2 ) ) * sin( $dn / 2 ) ** 2;
		return $r * 2 * atan2( sqrt( $x ), sqrt( 1 - $x ) );
	}

	public static function rest_points( WP_REST_Request $r ) {
		if ( ! function_exists( 'wbw_pm_build_query' ) ) {
			return new WP_Error( 'wbwmap_no_manager', 'WBW Property Manager is not active.', array( 'status' => 503 ) );
		}
		$o = self::options();
		$f = array();
		foreach ( self::FILTERS as $k ) {
			$v = $r->get_param( $k );
			if ( null !== $v && '' !== $v ) {
				$f[ $k ] = is_array( $v ) ? array_map( 'sanitize_title', $v ) : sanitize_text_field( (string) $v );
			}
		}
		foreach ( array( 'ids', 'exclude' ) as $k ) {
			if ( $r->get_param( $k ) ) {
				$f[ $k ] = implode( ',', array_map( 'absint', explode( ',', (string) $r->get_param( $k ) ) ) );
			}
		}
		$near   = array_map( 'floatval', explode( ',', (string) $r->get_param( 'near' ) ) );
		$radius = max( 0.2, min( 200, (float) $r->get_param( 'radius' ) ) );
		$has_near = 2 === count( $near ) && $near[0] && $near[1];
		if ( $has_near ) {
			$dlat        = $radius / 111.0;
			$dlng        = $radius / max( 1, 111.0 * cos( deg2rad( $near[0] ) ) );
			$f['bounds'] = implode( ',', array( $near[0] - $dlat, $near[1] - $dlng, $near[0] + $dlat, $near[1] + $dlng ) );
		} elseif ( $r->get_param( 'bounds' ) ) {
			$b = array_map( 'floatval', explode( ',', (string) $r->get_param( 'bounds' ) ) );
			if ( 4 === count( $b ) ) {
				$f['bounds'] = implode( ',', $b );
			}
		}
		$f['orderby'] = 'featured';
		$args         = wbw_pm_build_query( $f );
		$max          = max( 10, min( 1000, (int) $o['max'] ) );
		$limit        = (int) $r->get_param( 'limit' );
		$args['posts_per_page'] = $max + 1;
		$args['paged']          = 1;
		$args['fields']         = 'ids';
		$args['no_found_rows']  = true;
		$args['meta_query']     = isset( $args['meta_query'] ) ? $args['meta_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
		$args['meta_query'][]   = array( 'key' => '_wbw_lat', 'value' => '', 'compare' => '!=' );
		$args['meta_query'][]   = array( 'key' => '_wbw_lng', 'value' => '', 'compare' => '!=' );
		$q      = new WP_Query( $args );
		$ids    = $q->posts;
		$capped = count( $ids ) > $max;
		$ids    = array_slice( $ids, 0, $max );
		$points = array();
		foreach ( $ids as $id ) {
			$lat = (float) get_post_meta( $id, '_wbw_lat', true );
			$lng = (float) get_post_meta( $id, '_wbw_lng', true );
			if ( ! $lat || ! $lng || abs( $lat ) > 90 || abs( $lng ) > 180 ) {
				continue;
			}
			$d = wbw_pm_get_property( $id );
			if ( ! $d ) {
				continue;
			}
			$p = array(
				'id'    => (int) $id,
				'lat'   => $lat,
				'lng'   => $lng,
				'p'     => self::short_price( $id ),
				'price' => (string) $d['price_html'],
				't'     => html_entity_decode( $d['title'], ENT_QUOTES, 'UTF-8' ),
				'u'     => $d['url'],
				'img'   => $d['image_id'] ? (string) wp_get_attachment_image_url( $d['image_id'], 'medium' ) : '',
				'loc'   => (string) $d['location'],
				'beds'  => (string) $d['bedrooms'],
				'baths' => (string) $d['bathrooms'],
				'size'  => '' !== (string) $d['size'] ? wbw_pm_number( $d['size'] ) . ' ' . $d['size_unit'] : '',
				'tag'   => (string) $d['purpose'],
				'feat'  => (bool) $d['featured'],
			);
			if ( $has_near ) {
				$p['km'] = round( self::distance( $near[0], $near[1], $lat, $lng ), 2 );
				if ( $p['km'] > $radius ) {
					continue;
				}
			}
			$points[] = apply_filters( 'wbw_map_point', $p, $id, $d );
		}
		if ( $has_near ) {
			usort( $points, static function ( $a, $b ) { return $a['km'] <=> $b['km']; } );
		}
		if ( $limit > 0 ) {
			$points = array_slice( $points, 0, $limit );
		}
		return array(
			'points' => $points,
			'capped' => $capped ? $max : 0,
		);
	}
}
