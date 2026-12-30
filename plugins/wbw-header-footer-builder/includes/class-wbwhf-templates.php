<?php
/**
 * The templates: private posts that are designed with Elementor, with their rules and behaviour.
 *
 * @package WBWHeaderFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWHF_Templates {

	const TYPE  = 'wbwhf_tpl';
	const META  = '_wbwhf';
	const INDEX = 'wbwhf_index';

	public static function register( $ready ) {
		$cap = 'edit_theme_options'; // A header is on every page, so authors and editors cannot change it.
		register_post_type(
			self::TYPE,
			array(
				'labels'              => array( 'name' => __( 'WBW Templates', 'wbw-header-footer-builder' ), 'singular_name' => __( 'WBW Template', 'wbw-header-footer-builder' ), 'edit_item' => __( 'Edit template', 'wbw-header-footer-builder' ) ),
				'public'              => false,
				'publicly_queryable'  => $ready, // Elementor designs on the page of the template. Visitors are sent away, see front().
				'exclude_from_search' => true,
				'show_ui'             => $ready,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'rewrite'             => false,
				'query_var'           => true,
				'can_export'          => true,
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'elementor' ),
				'capabilities'        => array_fill_keys( array( 'edit_posts', 'edit_others_posts', 'edit_published_posts', 'edit_private_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_published_posts', 'delete_private_posts', 'create_posts' ), $cap ),
			)
		);
		foreach ( array( 'save_post_' . self::TYPE, 'deleted_post', 'trashed_post', 'untrashed_post' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'flush' ) );
		}
		add_action( 'template_redirect', array( __CLASS__, 'guard' ) );
	}

	/** The page of a template is only for people who design it. */
	public static function guard() {
		if ( is_singular( self::TYPE ) && ! current_user_can( 'edit_post', get_queried_object_id() ) ) {
			wp_safe_redirect( home_url( '/' ), 302 );
			exit;
		}
	}

	public static function types() {
		return array(
			'header' => __( 'Header', 'wbw-header-footer-builder' ),
			'above'  => __( 'Bar above the header', 'wbw-header-footer-builder' ),
			'footer' => __( 'Footer', 'wbw-header-footer-builder' ),
			'before' => __( 'Section above the footer', 'wbw-header-footer-builder' ),
			'block'  => __( 'Block (mega menu, shortcode)', 'wbw-header-footer-builder' ),
		);
	}

	public static function devices() {
		return array(
			'd' => __( 'Computers', 'wbw-header-footer-builder' ),
			't' => __( 'Tablets', 'wbw-header-footer-builder' ),
			'p' => __( 'Phones', 'wbw-header-footer-builder' ),
		);
	}

	public static function defaults() {
		return array(
			'type'   => 'header',
			'on'     => 0,
			'in'     => array(),
			'out'    => array(),
			'who'    => array(),
			'dev'    => array( 'd', 't', 'p' ),
			'from'   => '',
			'to'     => '',
			'over'   => 0,
			'sticky' => '',
			'sdev'   => array( 'd', 't', 'p' ),
			'sbg'    => '',
			'stext'  => '',
			'spad'   => '',
			'slogo'  => '',
			'shadow' => 1,
			'z'      => 1000,
		);
	}

	/** Clean settings from a form or a file. */
	public static function clean( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$c   = self::defaults();
		if ( isset( $raw['type'] ) && is_string( $raw['type'] ) && isset( self::types()[ $raw['type'] ] ) ) {
			$c['type'] = $raw['type'];
		}
		foreach ( array( 'on', 'over', 'shadow' ) as $k ) {
			$c[ $k ] = empty( $raw[ $k ] ) ? 0 : 1;
		}
		foreach ( array( 'in', 'out' ) as $k ) {
			$c[ $k ] = array_values( array_unique( array_filter( array_map( array( 'WBWHF_Rules', 'clean' ), isset( $raw[ $k ] ) ? (array) $raw[ $k ] : array() ) ) ) );
		}
		$c['who'] = array_values( array_filter( array_map( 'sanitize_key', isset( $raw['who'] ) ? (array) $raw['who'] : array() ) ) );
		foreach ( array( 'dev', 'sdev' ) as $k ) {
			$c[ $k ] = array_values( array_intersect( array( 'd', 't', 'p' ), array_filter( isset( $raw[ $k ] ) ? (array) $raw[ $k ] : array(), 'is_string' ) ) );
		}
		if ( ! $c['dev'] ) {
			$c['dev'] = array( 'd', 't', 'p' );
		}
		foreach ( array( 'from', 'to' ) as $k ) {
			$v       = isset( $raw[ $k ] ) && is_string( $raw[ $k ] ) ? $raw[ $k ] : '';
			$c[ $k ] = preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d$/', $v ) && strtotime( $v ) ? $v : '';
		}
		$c['sticky'] = isset( $raw['sticky'] ) && in_array( $raw['sticky'], array( 'always', 'up' ), true ) ? $raw['sticky'] : '';
		foreach ( array( 'sbg', 'stext' ) as $k ) {
			$v       = isset( $raw[ $k ] ) && is_string( $raw[ $k ] ) ? trim( $raw[ $k ] ) : '';
			$c[ $k ] = preg_match( '/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $v ) ? strtolower( $v ) : '';
		}
		foreach ( array( 'spad' => 80, 'slogo' => 600 ) as $k => $max ) {
			$c[ $k ] = isset( $raw[ $k ] ) && is_numeric( $raw[ $k ] ) ? min( $max, max( 0, (int) $raw[ $k ] ) ) : '';
		}
		$c['z'] = isset( $raw['z'] ) && is_numeric( $raw['z'] ) ? min( 99990, max( 1, (int) $raw['z'] ) ) : 1000;
		return $c;
	}

	/** Settings of one template, or null when it is not one. */
	public static function get( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::TYPE !== $post->post_type || 'trash' === $post->post_status ) {
			return null;
		}
		$meta = get_post_meta( $post->ID, self::META, true );
		return array( 'id' => $post->ID, 'title' => '' === $post->post_title ? '#' . $post->ID : $post->post_title ) + ( is_array( $meta ) ? $meta : array() ) + self::defaults();
	}

	/** All templates in the order of the list. */
	public static function all( $type = '' ) {
		$out = array();
		foreach ( get_posts( array( 'post_type' => self::TYPE, 'post_status' => array( 'publish', 'draft', 'private', 'pending' ), 'numberposts' => 500, 'orderby' => array( 'menu_order' => 'ASC', 'ID' => 'DESC' ), 'suppress_filters' => true ) ) as $p ) {
			$t = self::get( $p->ID );
			if ( ! $type || $type === $t['type'] ) {
				$out[ $p->ID ] = $t;
			}
		}
		return $out;
	}

	/** The templates that are on. Kept in one option, so a page needs no extra query. */
	public static function index() {
		$list = get_option( self::INDEX );
		if ( ! is_array( $list ) ) {
			$list = array_values(
				array_filter(
					self::all(),
					static function ( $t ) {
						return $t['on'] && 'block' !== $t['type'];
					}
				)
			);
			update_option( self::INDEX, $list, true );
		}
		return $list;
	}

	public static function flush() {
		delete_option( self::INDEX );
	}

	public static function save( $id, $settings ) {
		update_post_meta( $id, self::META, self::clean( $settings ) );
		self::flush();
	}

	/**
	 * A new template with a design.
	 *
	 * @param string $title    Name in the list.
	 * @param array  $settings Rules and behaviour.
	 * @param array  $elements Elementor elements.
	 * @return int Post ID, 0 when it failed.
	 */
	public static function create( $title, $settings, $elements = array() ) {
		$last = get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'any', 'numberposts' => 1, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
		$id   = wp_insert_post( array( 'post_type' => self::TYPE, 'post_status' => 'publish', 'post_title' => wp_slash( $title ), 'menu_order' => $last ? $last[0]->menu_order - 1 : 0 ), true );
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $id, '_wp_page_template', 'elementor_canvas' );
		self::save( $id, $settings );
		if ( $elements ) {
			$doc = \Elementor\Plugin::$instance->documents->get( $id, false );
			if ( $doc ) {
				$doc->save( array( 'elements' => self::fresh( $elements ) ) ); // Elementor cleans the elements.
			}
			update_post_meta( $id, '_wp_page_template', 'elementor_canvas' );
		}
		return $id;
	}

	/** New ids, so that two copies never share their styles. */
	private static function fresh( $elements ) {
		$elements = array_values( array_filter( $elements, 'is_array' ) );
		foreach ( $elements as &$e ) {
			$e['id']       = substr( md5( wp_generate_uuid4() ), 0, 7 );
			$e['elements'] = empty( $e['elements'] ) || ! is_array( $e['elements'] ) ? array() : self::fresh( $e['elements'] );
		}
		return $elements;
	}

	public static function elements( $id ) {
		$doc  = \Elementor\Plugin::$instance->documents->get( $id, false );
		$data = $doc ? $doc->get_elements_data() : array();
		return is_array( $data ) ? $data : array();
	}
}
