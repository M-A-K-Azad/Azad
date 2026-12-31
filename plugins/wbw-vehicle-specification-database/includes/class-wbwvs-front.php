<?php
/**
 * What visitors see: the directory, the specification tables, the vehicle pages and the two blocks.
 *
 * @package WBWVehicleSpecs
 */

defined( 'ABSPATH' ) || exit;

class WBWVS_Front {

	/** The first searchable directory on a page answers to the web address. */
	private static $searchable = 0;
	private static $count      = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 11 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
		add_shortcode( 'wbw_vehicle_database', array( __CLASS__, 'directory' ) );
		add_shortcode( 'wbw_vehicle_specs', array( __CLASS__, 'specs' ) );
		add_filter( 'the_content', array( __CLASS__, 'single' ), 20 );
		add_filter( 'post_thumbnail_html', array( __CLASS__, 'theme_picture' ), 10, 2 );
		add_filter( 'single_template_hierarchy', array( __CLASS__, 'template' ) );
	}

	public static function register() {
		wp_register_style( 'wbwvs', WBWVS_URL . 'assets/vehicles.css', array(), WBWVS_VERSION );
		wp_register_script( 'wbwvs', WBWVS_URL . 'assets/vehicles.js', array(), WBWVS_VERSION, true );
		wp_register_script( 'wbwvs-block', WBWVS_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWVS_VERSION, true );
		$text   = array( 'type' => 'string', 'default' => '' );
		$blocks = array(
			'vehicle-database' => array( __( 'WBW Vehicle Directory', 'wbw-vehicle-specification-database' ), 'directory', array( 'title', 'make', 'model', 'year', 'featured', 'search', 'sort', 'per_page', 'columns' ) ),
			'vehicle-specs'    => array( __( 'WBW Vehicle Specifications', 'wbw-vehicle-specification-database' ), 'specs', array( 'id', 'title', 'images' ) ),
		);
		foreach ( $blocks as $name => $b ) {
			register_block_type(
				'wbw/' . $name,
				array(
					'api_version'     => 3,
					'title'           => $b[0],
					'category'        => 'widgets',
					'editor_script'   => 'wbwvs-block',
					'attributes'      => array_fill_keys( $b[2], $text ),
					'supports'        => array(
						'html'  => false,
						'align' => array( 'wide', 'full' ),
					),
					'render_callback' => static function ( $atts ) use ( $b ) {
						return '<div ' . get_block_wrapper_attributes() . '>' . self::{$b[1]}( array_intersect_key( (array) $atts, array_flip( $b[2] ) ) ) . '</div>';
					},
				)
			);
		}
	}

	/** Names for the drop-downs of the blocks. */
	public static function editor_data() {
		$vehicles = array();
		foreach ( get_posts( array( 'post_type' => WBWVS_Data::TYPE, 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$vehicles[] = array( 'value' => (string) $p->ID, 'label' => html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) );
		}
		$makes = array();
		foreach ( WBWVS_Data::facets() as $f ) {
			$makes[ $f[0] ] = $f[1];
		}
		wp_localize_script( 'wbwvs-block', 'WBWVS_BLOCK', array( 'vehicles' => $vehicles, 'makes' => (object) $makes, 'sorts' => WBWVS_Data::sorts() ) );
	}

	/* ------------------------------------------------------------ helpers */

	/** Opens the plugin's own area, with the chosen colours. */
	private static function open( $class ) {
		wp_enqueue_style( 'wbwvs' );
		wp_enqueue_script( 'wbwvs' );
		$o     = WBWVS_Data::options();
		$light = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
			$hex    = 4 === strlen( $o['accent'] ) ? '#' . preg_replace( '/([0-9a-f])/i', '$1$1', substr( $o['accent'], 1 ) ) : $o['accent'];
			$c      = hexdec( substr( $hex, 1 + $i * 2, 2 ) ) / 255;
			$light += $w * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
		}
		$style = sprintf( '--wbwvs-a:%s;--wbwvs-ai:%s;--wbwvs-bg:%s;--wbwvs-t:%s', $o['accent'], $light > 0.179 ? '#000000' : '#ffffff', $o['background'], $o['text'] );
		return '<div class="wbwvs ' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '"><div class="wbwvs-in">';
	}

	/** A message that only people who can edit see. */
	private static function hint( $text ) {
		return current_user_can( 'edit_posts' ) ? '<p class="wbwvs-hint">' . esc_html( $text ) . ' <small>' . esc_html__( '(Visitors do not see this message.)', 'wbw-vehicle-specification-database' ) . '</small></p>' : '';
	}

	private static function yes( $value, $default ) {
		$value = strtolower( trim( (string) $value ) );
		if ( in_array( $value, array( 'yes', '1', 'true', 'on' ), true ) ) {
			return true;
		}
		return in_array( $value, array( 'no', '0', 'false', 'off' ), true ) ? false : (bool) $default;
	}

	private static function get( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a public search changes nothing.
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) ) : '';
	}

	/** The facts on a card and at the top of a vehicle page. */
	private static function facts( $id, $keys ) {
		$fields = WBWVS_Data::fields();
		$out    = '';
		foreach ( $keys as $key ) {
			$v = isset( $fields[ $key ] ) ? WBWVS_Data::display( $id, $key ) : '';
			if ( is_string( $v ) && '' !== $v ) {
				$out .= '<div><dt>' . esc_html( $fields[ $key ]['label'] ) . '</dt><dd>' . esc_html( $v ) . '</dd></div>';
			}
		}
		return $out ? '<dl class="wbwvs-facts">' . $out . '</dl>' : '';
	}

	/* ------------------------------------------------------------ directory */

	/** [wbw_vehicle_database] */
	public static function directory( $atts ) {
		$o = WBWVS_Data::options();
		$a = shortcode_atts(
			array(
				'title'    => '',
				'make'     => '',
				'model'    => '',
				'year'     => '',
				'featured' => '',
				'search'   => '',
				'sort'     => '',
				'per_page' => '',
				'columns'  => '',
			),
			(array) $atts,
			'wbw_vehicle_database'
		);
		$a        = array_map( 'trim', array_map( 'strval', $a ) );
		$rows     = WBWVS_Data::facets();
		$featured = self::yes( $a['featured'], false );
		$form     = self::yes( $a['search'], ! $featured && ( $o['search'] || $o['filters'] ) );
		$per_page = ctype_digit( $a['per_page'] ) && $a['per_page'] > 0 ? min( 100, (int) $a['per_page'] ) : $o['per_page'];
		$columns  = ctype_digit( $a['columns'] ) && $a['columns'] > 0 ? min( 4, (int) $a['columns'] ) : $o['columns'];
		$sort     = isset( WBWVS_Data::sorts()[ $a['sort'] ] ) ? $a['sort'] : $o['sort'];
		$live     = $form && ! self::$searchable++;
		$title    = 'none' === strtolower( $a['title'] ) ? '' : ( '' !== $a['title'] ? $a['title'] : ( $featured ? '' : $o['title'] ) );
		$n        = ++self::$count;

		// What the page itself is limited to.
		$fixed = array( 'make' => '', 'model' => $a['model'], 'year' => preg_match( '/^\d{4}$/D', $a['year'] ) ? $a['year'] : '' );
		if ( '' !== $a['make'] ) {
			$fixed['make'] = sanitize_title( $a['make'] );
			foreach ( $rows as $r ) {
				if ( WBWVS_Data::plain( $r[1] ) === WBWVS_Data::plain( $a['make'] ) ) {
					$fixed['make'] = $r[0];
				}
			}
		}
		$rows = array_values(
			array_filter(
				$rows,
				static function ( $r ) use ( $fixed ) {
					return ( '' === $fixed['make'] || $r[0] === $fixed['make'] ) && ( '' === $fixed['model'] || 0 === strcasecmp( $r[2], $fixed['model'] ) ) && ( '' === $fixed['year'] || (int) $fixed['year'] === $r[3] );
				}
			)
		);
		$q = $fixed;
		if ( $live ) {
			foreach ( $fixed as $key => $value ) {
				$q[ $key ] = '' === $value && in_array( $key, $o['filters'], true ) ? self::get( 'vs_' . $key ) : $value;
			}
			$q['year'] = preg_match( '/^\d{4}$/D', $q['year'] ) ? $q['year'] : '';
			$q['make'] = sanitize_title( $q['make'] );
		}
		$q['s'] = $live && $o['search'] ? self::get( 'vs_s' ) : '';
		$chosen = $live ? self::get( 'vs_sort' ) : '';
		$used   = '' !== $q['s'];
		foreach ( $fixed as $key => $value ) {
			$used = $used || $q[ $key ] !== $value;
		}
		$q['sort']     = isset( WBWVS_Data::sorts()[ $chosen ] ) ? $chosen : $sort;
		$q['per_page'] = $per_page;
		$q['page']     = $live ? max( 1, min( 100000, (int) self::get( 'vs_page' ) ) ) : 1;
		$q['featured'] = $featured;
		$found         = WBWVS_Data::query( $q );
		$total         = (int) $found->found_posts;
		if ( ! $found->posts && $q['page'] > 1 ) {
			// An old address of a page that is gone: show the last page.
			$q['page'] = 1;
			$found     = WBWVS_Data::query( $q );
			$total     = (int) $found->found_posts;
		}
		if ( ! $total && $featured && ! $live ) {
			return self::hint( __( 'No featured vehicles yet. Click the star of a vehicle under Vehicle Specs.', 'wbw-vehicle-specification-database' ) );
		}

		$out = self::open( 'wbwvs-dir' );
		if ( '' !== $title ) {
			$out .= '<h2 class="wbwvs-title">' . esc_html( $title ) . '</h2>';
		}
		if ( $form ) {
			$out .= self::form( $n, $rows, $fixed, $q, $sort );
		}
		if ( $form ) {
			/* translators: %s: number of vehicles */
			$count = sprintf( _n( '%s vehicle', '%s vehicles', $total, 'wbw-vehicle-specification-database' ), number_format_i18n( $total ) );
			$out  .= '<p class="wbwvs-count" id="wbwvs-results-' . $n . '" role="status">' . esc_html( $count ) . ( $used ? ' <a href="' . esc_url( self::address() ) . '#wbwvs-results-' . $n . '">' . esc_html__( 'Clear search', 'wbw-vehicle-specification-database' ) . '</a>' : '' ) . '</p>';
		}
		if ( ! $total ) {
			$out .= '<p class="wbwvs-none">' . esc_html( $used ? __( 'No vehicle matches your search. Try fewer words or another year.', 'wbw-vehicle-specification-database' ) : __( 'No vehicles have been added yet.', 'wbw-vehicle-specification-database' ) ) . '</p>';
		} else {
			update_post_thumbnail_cache( $found );
			$out .= '<ul class="wbwvs-cards wbwvs-c' . (int) $columns . '" role="list">';
			foreach ( $found->posts as $p ) {
				$out .= self::card( $p->ID, '' !== $title ? 3 : 2 );
			}
			$out .= '</ul>';
			if ( $live && $found->max_num_pages > 1 ) {
				$out .= self::pages( $n, $q, $sort, $fixed, (int) $found->max_num_pages );
			}
		}
		return $out . '</div></div>';
	}

	/** The address of this page without a search. */
	private static function address() {
		$id = get_queried_object_id();
		if ( is_singular() && $id ) {
			return get_permalink( $id );
		}
		return remove_query_arg( array( 'vs_s', 'vs_make', 'vs_model', 'vs_year', 'vs_sort', 'vs_page' ) );
	}

	private static function form( $n, $rows, $fixed, $q, $sort ) {
		$o      = WBWVS_Data::options();
		$action = self::address();
		$id     = 'wbwvs-' . $n . '-';
		$field  = static function ( $key, $label, $control, $class = '' ) use ( $id ) {
			return '<div class="wbwvs-field ' . $class . '"><label for="' . esc_attr( $id . $key ) . '">' . esc_html( $label ) . '</label>' . $control . '</div>';
		};
		$select = static function ( $key, $first, $options ) use ( $id ) {
			return '<select id="' . esc_attr( $id . $key ) . '" name="vs_' . esc_attr( $key ) . '">' . ( null === $first ? '' : '<option value="">' . esc_html( $first ) . '</option>' ) . $options . '</select>';
		};
		$option = static function ( $value, $label, $now ) {
			return '<option value="' . esc_attr( $value ) . '"' . selected( (string) $value, (string) $now, false ) . '>' . esc_html( $label ) . '</option>';
		};
		$json   = array_map(
			static function ( $r ) {
				return array( $r[0], $r[2], $r[3] );
			},
			$rows
		);
		$out    = '<form class="wbwvs-form" method="get" role="search" action="' . esc_url( $action ) . '#wbwvs-results-' . $n . '" aria-label="' . esc_attr__( 'Search vehicles', 'wbw-vehicle-specification-database' ) . '" data-rows="' . esc_attr( wp_json_encode( $json ) ) . '">';
		// Addresses such as ?page_id=12: a GET form drops the query of its action.
		$query = array();
		wp_parse_str( (string) wp_parse_url( $action, PHP_URL_QUERY ), $query );
		foreach ( $query as $key => $value ) {
			if ( is_scalar( $value ) ) {
				$out .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
			}
		}
		if ( $o['search'] ) {
			$out .= $field( 's', __( 'Search', 'wbw-vehicle-specification-database' ), '<input type="search" id="' . esc_attr( $id . 's' ) . '" name="vs_s" value="' . esc_attr( $q['s'] ) . '" maxlength="100" placeholder="' . esc_attr__( 'Make, model, engine or body style', 'wbw-vehicle-specification-database' ) . '">', 'wbwvs-wide' );
		}
		$makes  = array();
		$models = array();
		$years  = array();
		foreach ( $rows as $r ) {
			$makes[ $r[0] ]                                = $r[1];
			$models[ $r[1] ][ $r[2] ]                      = $r[2];
			$years[ $r[3] ]                                = $r[3];
		}
		krsort( $years );
		if ( in_array( 'make', $o['filters'], true ) && '' === $fixed['make'] ) {
			$list = '';
			foreach ( $makes as $slug => $name ) {
				$list .= $option( $slug, $name, $q['make'] );
			}
			$out .= $field( 'make', __( 'Make', 'wbw-vehicle-specification-database' ), $select( 'make', __( 'All makes', 'wbw-vehicle-specification-database' ), $list ) );
		}
		if ( in_array( 'model', $o['filters'], true ) && '' === $fixed['model'] ) {
			$list = '';
			$done = false;
			$slug = array_flip( array_map( 'strval', $makes ) );
			foreach ( $models as $make => $names ) {
				$list .= '<optgroup label="' . esc_attr( $make ) . '">';
				foreach ( $names as $name ) {
					$on    = ! $done && 0 === strcasecmp( (string) $name, $q['model'] ) && ( '' === $q['make'] || ( isset( $slug[ $make ] ) && (string) $slug[ $make ] === $q['make'] ) );
					$done  = $done || $on;
					$list .= '<option value="' . esc_attr( $name ) . '"' . ( $on ? ' selected' : '' ) . '>' . esc_html( $name ) . '</option>';
				}
				$list .= '</optgroup>';
			}
			$out .= $field( 'model', __( 'Model', 'wbw-vehicle-specification-database' ), $select( 'model', __( 'All models', 'wbw-vehicle-specification-database' ), $list ) );
		}
		if ( in_array( 'year', $o['filters'], true ) && '' === $fixed['year'] ) {
			$list = '';
			foreach ( $years as $year ) {
				$list .= $option( $year, $year, $q['year'] );
			}
			$out .= $field( 'year', __( 'Year', 'wbw-vehicle-specification-database' ), $select( 'year', __( 'All years', 'wbw-vehicle-specification-database' ), $list ) );
		}
		$list = '';
		foreach ( WBWVS_Data::sorts() as $key => $label ) {
			$list .= $option( $key, $label, $q['sort'] );
		}
		$out .= $field( 'sort', __( 'Sort by', 'wbw-vehicle-specification-database' ), str_replace( '<select ', '<select data-default="' . esc_attr( $sort ) . '" ', $select( 'sort', null, $list ) ) );
		return $out . '<div class="wbwvs-field wbwvs-go"><button type="submit">' . esc_html__( 'Search', 'wbw-vehicle-specification-database' ) . '</button></div></form>';
	}

	private static function pages( $n, $q, $sort, $fixed, $max ) {
		$args = array();
		foreach ( array( 's', 'make', 'model', 'year' ) as $key ) {
			if ( '' !== $q[ $key ] && ( 's' === $key || $q[ $key ] !== $fixed[ $key ] ) ) {
				$args[ 'vs_' . $key ] = rawurlencode( $q[ $key ] );
			}
		}
		if ( $q['sort'] !== $sort ) {
			$args['vs_sort'] = $q['sort'];
		}
		$base  = add_query_arg( $args, self::address() );
		$links = paginate_links(
			array(
				'base'         => str_replace( '%', '%%', $base ) . ( strpos( $base, '?' ) ? '&' : '?' ) . 'vs_page=%#%',
				'format'       => '',
				'add_args'     => false,
				'add_fragment' => '#wbwvs-results-' . $n,
				'current'      => $q['page'],
				'total'        => $max,
				'prev_text'    => __( 'Previous', 'wbw-vehicle-specification-database' ),
				'next_text'    => __( 'Next', 'wbw-vehicle-specification-database' ),
			)
		);
		return '<nav class="wbwvs-pages" aria-label="' . esc_attr__( 'Pages of vehicles', 'wbw-vehicle-specification-database' ) . '">' . str_replace( '%%', '%', (string) $links ) . '</nav>';
	}

	private static function card( $id, $level ) {
		$images = WBWVS_Data::images( $id );
		$title  = get_the_title( $id );
		$out    = '<li class="wbwvs-card">';
		$out   .= '<div class="wbwvs-pic">' . ( $images ? wp_get_attachment_image( $images[0], 'medium_large', false, array( 'alt' => '', 'sizes' => '(max-width: 600px) 100vw, 400px' ) ) : self::car() );
		if ( get_post_meta( $id, '_wbwvs_featured', true ) ) {
			$out .= '<span class="wbwvs-badge">' . esc_html__( 'Featured', 'wbw-vehicle-specification-database' ) . '</span>';
		}
		$out .= '</div><div class="wbwvs-text"><h' . $level . '><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ) . '</a></h' . $level . '>';
		return $out . self::facts( $id, (array) apply_filters( 'wbwvs_card_facts', array( 'power', 'fuel', 'transmission', 'combined' ) ) ) . '</div></li>';
	}

	/** A plain drawing for a vehicle without a picture. */
	private static function car() {
		return '<svg class="wbwvs-car" viewBox="0 0 120 60" aria-hidden="true" focusable="false"><path d="M10 40v-9c0-3 2-5 5-6l15-3 12-10c2-2 4-3 7-3h22c4 0 6 1 9 4l9 9 14 3c5 1 7 4 7 8v7" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><path d="M10 40h11m18 0h42m18 0h11M36 22h50M61 10v12" fill="none" stroke="currentColor" stroke-width="3"/><circle cx="30" cy="41" r="8" fill="none" stroke="currentColor" stroke-width="3"/><circle cx="90" cy="41" r="8" fill="none" stroke="currentColor" stroke-width="3"/></svg>';
	}

	/* ------------------------------------------------------------ one vehicle */

	/** [wbw_vehicle_specs id="123"] */
	public static function specs( $atts ) {
		$a  = shortcode_atts( array( 'id' => '', 'title' => '', 'images' => '' ), (array) $atts, 'wbw_vehicle_specs' );
		$id = absint( $a['id'] );
		if ( ! $id && WBWVS_Data::TYPE === get_post_type() ) {
			$id = get_the_ID();
		}
		if ( ! $id || WBWVS_Data::TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || post_password_required( $id ) ) {
			return self::hint( $id ? __( 'This vehicle does not exist, or it is not published.', 'wbw-vehicle-specification-database' ) : __( 'Choose a vehicle: its number is in the Shortcode column under Vehicle Specs.', 'wbw-vehicle-specification-database' ) );
		}
		$out   = self::open( 'wbwvs-one' );
		$title = trim( (string) $a['title'] );
		if ( 'none' !== strtolower( $title ) ) {
			$name = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
			$out .= '<h2 class="wbwvs-title"><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( '' !== $title ? $title : $name ) . '</a></h2>';
		}
		return $out . ( self::yes( $a['images'], true ) ? self::gallery( $id ) : '' ) . self::tables( $id, 3 ) . '</div></div>';
	}

	private static function is_page( $id ) {
		return is_singular( WBWVS_Data::TYPE ) && (int) get_queried_object_id() === (int) $id;
	}

	/** The page of a vehicle: pictures, key facts, the description, then every specification. */
	public static function single( $content ) {
		$id = get_the_ID();
		if ( ! self::is_page( $id ) || ! is_main_query() || post_password_required( $id ) || doing_filter( 'get_the_excerpt' ) ) {
			return $content;
		}
		$o    = WBWVS_Data::options();
		$out  = self::open( 'wbwvs-one' );
		$back = $o['page'] && 'publish' === get_post_status( $o['page'] ) ? get_permalink( $o['page'] ) : '';
		if ( $back ) {
			$out .= '<p class="wbwvs-back"><a href="' . esc_url( $back ) . '"><span aria-hidden="true">← </span>' . esc_html__( 'All vehicles', 'wbw-vehicle-specification-database' ) . '</a></p>';
		}
		$out .= self::gallery( $id );
		if ( $o['facts'] ) {
			$out .= self::facts( $id, (array) apply_filters( 'wbwvs_page_facts', array( 'price', 'power', 'torque', 'fuel', 'combined', 'transmission', 'drivetrain', 'seats' ) ) );
		}
		$out .= '</div></div>';
		if ( '' !== trim( $content ) ) {
			$out .= $content;
		}
		return $out . self::open( 'wbwvs-one' ) . self::tables( $id, 2 ) . '</div></div>';
	}

	/** The pictures are in the content, so the theme does not repeat the main one above it. */
	public static function theme_picture( $html, $id ) {
		return self::is_page( $id ) ? '' : $html;
	}

	/** Vehicles look like pages, not like blog posts with a date and an author. */
	public static function template( $templates ) {
		if ( is_singular( WBWVS_Data::TYPE ) ) {
			$at = array_search( 'single.php', $templates, true );
			array_splice( $templates, false === $at ? count( $templates ) : $at, 0, 'page.php' );
		}
		return $templates;
	}

	private static function gallery( $id ) {
		$images = WBWVS_Data::images( $id );
		if ( ! $images ) {
			return '';
		}
		$name = html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
		$alt  = static function ( $image ) use ( $name ) {
			$text = trim( (string) get_post_meta( $image, '_wp_attachment_image_alt', true ) );
			return '' !== $text ? $text : $name;
		};
		$out  = '<div class="wbwvs-gallery"><div class="wbwvs-main">' . wp_get_attachment_image( $images[0], 'large', false, array( 'alt' => $alt( $images[0] ), 'loading' => 'eager' ) ) . '</div>';
		if ( count( $images ) > 1 ) {
			$out .= '<ul class="wbwvs-thumbs" role="list">';
			foreach ( $images as $i => $image ) {
				/* translators: 1: number of the picture, 2: number of pictures */
				$label = sprintf( __( 'Show picture %1$d of %2$d', 'wbw-vehicle-specification-database' ), $i + 1, count( $images ) );
				$large = wp_get_attachment_image_src( $image, 'large' );
				$out  .= '<li><a href="' . esc_url( $large ? $large[0] : wp_get_attachment_url( $image ) ) . '" aria-label="' . esc_attr( $label ) . '" data-alt="' . esc_attr( $alt( $image ) ) . '"' . ( $i ? '' : ' aria-current="true"' ) . '>' . wp_get_attachment_image( $image, 'thumbnail', false, array( 'alt' => '' ) ) . '</a></li>';
			}
			$out .= '</ul>';
		}
		return $out . '</div>';
	}

	/** One table for each group that has values. Empty values are left out. */
	private static function tables( $id, $level ) {
		$o   = WBWVS_Data::options();
		$out = '';
		foreach ( WBWVS_Data::groups() as $group => $label ) {
			$rows = '';
			foreach ( WBWVS_Data::fields() as $key => $f ) {
				if ( $group !== $f['group'] || 'source' === $key ) {
					continue;
				}
				$v = WBWVS_Data::display( $id, $key );
				if ( ! $v && '0' !== $v ) {
					continue;
				}
				if ( 'pairs' === $f['type'] ) {
					foreach ( $v as $pair ) {
						$rows .= '' === $pair[0] ? '<tr><td colspan="2">' . esc_html( $pair[1] ) . '</td></tr>' : '<tr><th scope="row">' . esc_html( $pair[0] ) . '</th><td>' . esc_html( $pair[1] ) . '</td></tr>';
					}
					continue;
				}
				$rows .= '<tr><th scope="row">' . esc_html( $f['label'] ) . '</th><td>' . ( is_array( $v ) ? '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $v ) ) . '</li></ul>' : esc_html( $v ) ) . '</td></tr>';
			}
			if ( $rows ) {
				$out .= '<section class="wbwvs-group"><h' . $level . ' id="wbwvs-' . (int) $id . '-' . esc_attr( $group ) . '">' . esc_html( $label ) . '</h' . $level . '><table aria-labelledby="wbwvs-' . (int) $id . '-' . esc_attr( $group ) . '"><tbody>' . $rows . '</tbody></table></section>';
			}
		}
		$out    = '<div class="wbwvs-groups">' . $out . '</div>';
		$source = $o['source'] ? WBWVS_Data::display( $id, 'source' ) : '';
		if ( '' !== $source ) {
			/* translators: %s: where the numbers come from */
			$out .= '<p class="wbwvs-note">' . esc_html( sprintf( __( 'Source: %s', 'wbw-vehicle-specification-database' ), $source ) ) . '</p>';
		}
		return $out . ( '' !== $o['note'] ? '<p class="wbwvs-note">' . esc_html( $o['note'] ) . '</p>' : '' );
	}
}
