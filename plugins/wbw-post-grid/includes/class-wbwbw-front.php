<?php
/**
 * Files, widgets, dynamic tags, and what the editor asks for.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

class WBWBW_Front {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/preview/enqueue_scripts', array( __CLASS__, 'files' ), 5 );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
		add_action( 'elementor/controls/register', array( __CLASS__, 'control' ) );
		add_action( 'elementor/dynamic_tags/register', array( __CLASS__, 'tags' ) );
		add_action( 'elementor/editor/after_enqueue_scripts', array( __CLASS__, 'editor' ) );
		add_action( 'wp_ajax_wbwbw_find', array( __CLASS__, 'find' ) );
	}

	/** Registered here, loaded only with a widget. */
	public static function files() {
		if ( wp_style_is( 'wbwbw', 'registered' ) ) {
			return;
		}
		wp_register_style( 'wbwbw', WBWBW_URL . 'assets/front.css', array(), WBWBW_VERSION );
		wp_add_inline_style( 'wbwbw', ':root{--wbwbw-main:' . WBWBW_Options::get( 'main' ) . '}' );
		wp_register_script( 'wbwbw', WBWBW_URL . 'assets/front.js', array( 'jquery' ), WBWBW_VERSION, true );
		wp_localize_script(
			'wbwbw',
			'wbwbwData',
			array(
				/* translators: %d: number of a slide */
				'slide' => __( 'Go to part %d', 'wbw-post-grid' ),
				'pause' => __( 'Stop moving', 'wbw-post-grid' ),
				'play'  => __( 'Start moving', 'wbw-post-grid' ),
				'list'  => __( 'The list was changed.', 'wbw-post-grid' ),
			)
		);
	}

	public static function category( $manager ) {
		$manager->add_category( 'wbwbw', array( 'title' => __( 'WBW Blog', 'wbw-post-grid' ), 'icon' => 'eicon-posts-grid' ) );
	}

	public static function control( $manager ) {
		require_once WBWBW_DIR . 'includes/class-wbwbw-control.php';
		$manager->register( new WBWBW_Control() );
	}

	public static function widgets( $manager ) {
		foreach ( array( 'widget', 'lists', 'filters', 'single' ) as $f ) {
			require_once WBWBW_DIR . 'includes/class-wbwbw-' . $f . '.php';
		}
		$off = WBWBW_Options::get( 'off' );
		foreach ( WBWBW_Options::keys() as $key ) {
			$class = 'WBWBW_W_' . $key;
			if ( ! in_array( $key, $off, true ) && class_exists( $class ) ) {
				$manager->register( new $class() );
			}
		}
	}

	/** Dynamic content for the normal widgets of Elementor: the title of the post in a heading and so on. */
	public static function tags( $manager ) {
		require_once WBWBW_DIR . 'includes/class-wbwbw-tags.php';
		$manager->register_group( 'wbwbw', array( 'title' => __( 'WBW Post', 'wbw-post-grid' ) ) );
		foreach ( array( 'Title', 'Excerpt', 'Date', 'Author', 'Terms', 'Field', 'Link', 'Image' ) as $t ) {
			$class = 'WBWBW_Tag_' . $t;
			$manager->register( new $class() );
		}
	}

	/* ------------------------------------------------------------ editor */

	public static function editor() {
		wp_enqueue_script( 'wbwbw-editor', WBWBW_URL . 'assets/editor.js', array( 'elementor-editor' ), WBWBW_VERSION, true );
		wp_localize_script( 'wbwbw-editor', 'wbwbwEditor', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'wbwbw_find' ), 'hint' => __( 'Type a name', 'wbw-post-grid' ) ) );
	}

	/** Posts, terms and authors for the choices in the editor: by name, or the names of numbers. */
	public static function find() {
		check_ajax_referer( 'wbwbw_find' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( null, 403 );
		}
		$kind = isset( $_POST['kind'] ) && is_string( $_POST['kind'] ) ? sanitize_key( $_POST['kind'] ) : '';
		$q    = isset( $_POST['q'] ) && is_string( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
		$ids  = isset( $_POST['ids'] ) ? array_slice( array_filter( array_map( 'absint', (array) $_POST['ids'] ) ), 0, 200 ) : array();
		$out  = array();
		if ( 'post' === $kind ) {
			$types = WBWBW_Data::types();
			$args  = array( 'post_type' => array_keys( $types ), 'post_status' => 'publish', 'posts_per_page' => 20, 'no_found_rows' => true, 'ignore_sticky_posts' => true );
			if ( $ids ) {
				$args = array( 'post__in' => $ids, 'posts_per_page' => 200 ) + $args;
			} elseif ( '' !== $q ) {
				$args += array( 's' => $q, 'search_columns' => array( 'post_title' ) );
			}
			foreach ( ( new WP_Query( $args ) )->posts as $p ) {
				$out[] = array( 'id' => $p->ID, 'text' => html_entity_decode( WBWBW_Parts::name( $p ), ENT_QUOTES, 'UTF-8' ) . ( 'post' === $p->post_type ? '' : ' (' . $types[ $p->post_type ] . ')' ) );
			}
		} elseif ( 'author' === $kind ) {
			$args = array( 'fields' => array( 'ID', 'display_name' ), 'number' => 20, 'orderby' => 'display_name', 'has_published_posts' => array_keys( WBWBW_Data::types() ) );
			$args = $ids ? array( 'include' => $ids, 'number' => 200 ) + $args : ( '' !== $q ? array( 'search' => '*' . $q . '*', 'search_columns' => array( 'display_name' ) ) + $args : $args );
			foreach ( get_users( $args ) as $u ) {
				$out[] = array( 'id' => (int) $u->ID, 'text' => $u->display_name );
			}
		} else {
			$all = WBWBW_Data::taxonomies();
			$tax = 'term' === $kind ? array_keys( $all ) : array_filter( array( WBWBW_Data::taxonomy( $kind ) ) );
			$l   = $tax ? get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) + ( $ids ? array( 'include' => $ids ) : array( 'number' => 30, 'search' => $q ) ) ) : array();
			foreach ( is_array( $l ) ? $l : array() as $t ) {
				$up    = $t->parent ? get_term( $t->parent ) : null;
				$out[] = array( 'id' => $t->term_id, 'text' => html_entity_decode( ( 'term' === $kind ? $all[ $t->taxonomy ] . ': ' : '' ) . ( $up instanceof WP_Term ? $up->name . ' › ' : '' ) . $t->name, ENT_QUOTES, 'UTF-8' ) );
			}
		}
		wp_send_json_success( $out );
	}
}
