<?php
/**
 * The size charts: how they are stored and checked, and which ones belong to a product.
 *
 * @package WBWSizeChart
 */

defined( 'ABSPATH' ) || exit;

class WBWSZ_Charts {

	const TYPE = 'wbwsz_chart';
	const META = '_wbwsz';
	const OWN  = '_wbwsz_own';

	private static $all = null;

	/** Each chart is a private post, so there is no limit to their number and WordPress backups include them. */
	public static function register() {
		register_post_type(
			self::TYPE,
			array(
				'label'        => __( 'Size charts', 'wbw-size-chart' ),
				'public'       => false,
				'show_ui'      => false,
				'show_in_rest' => false,
				'rewrite'      => false,
				'query_var'    => false,
				'can_export'   => true,
				'supports'     => array( 'title' ),
			)
		);
	}

	/** Units: name, group (metric or imperial), partner, factor to the partner. */
	public static function units() {
		return array(
			'cm' => array( 'cm', 'met', 'in', 1 / 2.54 ),
			'mm' => array( 'mm', 'met', 'in', 1 / 25.4 ),
			'in' => array( __( 'in', 'wbw-size-chart' ), 'imp', 'cm', 2.54 ),
			'kg' => array( 'kg', 'met', 'lb', 2.20462262 ),
			'lb' => array( __( 'lb', 'wbw-size-chart' ), 'imp', 'kg', 0.45359237 ),
		);
	}

	public static function defaults() {
		return array(
			'intro'     => '',
			'image'     => 0,
			'image_pos' => 'top',
			'tables'    => array(),
			'figure'    => '',
			'fig_image' => 0,
			'steps'     => array(),
			'who'       => 'rules',
			'cats'      => array(),
			'tags'      => array(),
			'brands'    => array(),
			'ids'       => array(),
			'cats_not'  => array(),
			'ids_not'   => array(),
			'button'    => '',
			'place'     => '',
			'layout'    => '',
		);
	}

	private static function line( $v, $max = 200 ) {
		return is_scalar( $v ) ? mb_substr( sanitize_text_field( (string) $v ), 0, $max ) : '';
	}

	private static function rich( $v ) {
		return is_scalar( $v ) ? trim( wp_kses_post( mb_substr( (string) $v, 0, 5000 ) ) ) : '';
	}

	private static function numbers( $v ) {
		return array_values( array_unique( array_filter( array_map( 'absint', array_filter( (array) $v, 'is_scalar' ) ) ) ) );
	}

	/** Checks a chart, whatever sent it: the editor, an import or a template. Every row gets the same number of cells. */
	public static function clean( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$out = self::defaults();
		foreach ( array( 'cats', 'tags', 'brands', 'ids', 'cats_not', 'ids_not' ) as $key ) {
			$out[ $key ] = isset( $in[ $key ] ) ? self::numbers( $in[ $key ] ) : array();
		}
		foreach ( array(
			'image_pos' => array( 'top', 'bottom' ),
			'figure'    => array_merge( array( '', 'own' ), array_keys( WBWSZ_Figures::all() ) ),
			'who'       => array( 'rules', 'all', 'manual' ),
			'place'     => array_merge( array( '' ), array_keys( WBWSZ_Options::places() ) ),
			'layout'    => array_merge( array( '' ), array_keys( WBWSZ_Options::layouts() ) ),
		) as $key => $may ) {
			$out[ $key ] = isset( $in[ $key ] ) && in_array( $in[ $key ], $may, true ) ? $in[ $key ] : $out[ $key ];
		}
		$out['image']     = isset( $in['image'] ) && is_scalar( $in['image'] ) ? absint( $in['image'] ) : 0;
		$out['fig_image'] = isset( $in['fig_image'] ) && is_scalar( $in['fig_image'] ) ? absint( $in['fig_image'] ) : 0;
		$out['intro']     = self::rich( isset( $in['intro'] ) ? $in['intro'] : '' );
		$out['button']    = self::line( isset( $in['button'] ) ? $in['button'] : '' );
		foreach ( array_slice( isset( $in['steps'] ) && is_array( $in['steps'] ) ? $in['steps'] : array(), 0, 12 ) as $s ) {
			$step = array( 't' => self::line( isset( $s['t'] ) ? $s['t'] : '' ), 'x' => is_array( $s ) && isset( $s['x'] ) && is_scalar( $s['x'] ) ? mb_substr( sanitize_textarea_field( (string) $s['x'] ), 0, 1000 ) : '' );
			if ( '' !== $step['t'] . $step['x'] ) {
				$out['steps'][] = $step;
			}
		}
		$known = WC()->countries ? WC()->countries->get_countries() : array();
		foreach ( array_slice( isset( $in['tables'] ) && is_array( $in['tables'] ) ? $in['tables'] : array(), 0, 20 ) as $t ) {
			if ( ! is_array( $t ) ) {
				continue;
			}
			$cols = array();
			foreach ( array_slice( isset( $t['cols'] ) && is_array( $t['cols'] ) ? $t['cols'] : array(), 0, 40 ) as $c ) {
				$cols[] = array( 'h' => self::line( isset( $c['h'] ) ? $c['h'] : '' ), 'u' => isset( $c['u'] ) && is_string( $c['u'] ) && isset( self::units()[ $c['u'] ] ) ? $c['u'] : '' );
			}
			if ( ! $cols ) {
				continue;
			}
			$rows = array();
			foreach ( array_slice( isset( $t['rows'] ) && is_array( $t['rows'] ) ? $t['rows'] : array(), 0, 300 ) as $r ) {
				$r      = is_array( $r ) ? array_values( $r ) : array();
				$cells  = array();
				foreach ( array_keys( $cols ) as $i ) {
					$cells[] = self::line( isset( $r[ $i ] ) ? $r[ $i ] : '' );
				}
				$rows[] = $cells;
			}
			$lands           = array_filter( isset( $t['countries'] ) ? (array) $t['countries'] : array(), 'is_string' );
			$out['tables'][] = array(
				'name'      => self::line( isset( $t['name'] ) ? $t['name'] : '' ),
				'countries' => array_values( array_unique( $known ? array_intersect( $lands, array_keys( $known ) ) : preg_grep( '/^[A-Z]{2}$/', $lands ) ) ),
				'cols'      => $cols,
				'rows'      => $rows,
				'note'      => self::rich( isset( $t['note'] ) ? $t['note'] : '' ),
			);
		}
		return $out;
	}

	private static function make( $post ) {
		$data = get_post_meta( $post->ID, self::META, true );
		return array( 'id' => $post->ID, 'title' => $post->post_title, 'on' => 'publish' === $post->post_status ? 1 : 0, 'order' => $post->menu_order ) + ( is_array( $data ) ? $data : array() ) + self::defaults();
	}

	/** Every chart in the order of the list. */
	public static function all() {
		if ( null === self::$all ) {
			self::$all = array();
			foreach ( get_posts( array( 'post_type' => self::TYPE, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ), 'suppress_filters' => false ) ) as $post ) {
				self::$all[ $post->ID ] = self::make( $post );
			}
		}
		return self::$all;
	}

	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/** @return int The number of the chart, 0 when it could not be stored. */
	public static function save( $id, $title, $on, $data, $order = null ) {
		$title = self::line( $title );
		$post  = array( 'post_type' => self::TYPE, 'post_title' => wp_slash( '' !== $title ? $title : __( 'Size chart', 'wbw-size-chart' ) ), 'post_status' => $on ? 'publish' : 'draft' );
		if ( $id ) {
			$post['ID'] = $id;
		}
		if ( null !== $order || ! $id ) {
			$orders             = wp_list_pluck( self::all(), 'order' );
			$post['menu_order'] = null !== $order ? (int) $order : ( $orders ? max( $orders ) + 1 : 1 );
		}
		$id = $id ? wp_update_post( $post ) : wp_insert_post( $post );
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, self::META, wp_slash( self::clean( $data ) ) );
		self::$all = null;
		return $id;
	}

	public static function delete( $id ) {
		if ( self::get( $id ) ) {
			wp_delete_post( $id, true );
			self::$all = null;
		}
	}

	/* ------------------------------------------------------------ products */

	/** The product's own choice: mode is empty (by the rules), pick or none. */
	public static function own( $product_id ) {
		$own = get_post_meta( $product_id, self::OWN, true );
		return ( is_array( $own ) ? $own : array() ) + array( 'mode' => '', 'ids' => array() );
	}

	/** Is the product in one of these terms, or below one of them? */
	private static function in_terms( $id, $terms, $tax ) {
		if ( ! $terms || ! taxonomy_exists( $tax ) ) {
			return false;
		}
		foreach ( wc_get_product_term_ids( $id, $tax ) as $term ) {
			if ( in_array( $term, $terms, true ) || ( is_taxonomy_hierarchical( $tax ) && array_intersect( $terms, get_ancestors( $term, $tax, 'taxonomy' ) ) ) ) {
				return true;
			}
		}
		return false;
	}

	/** One matching category, tag, brand or product is enough. Exceptions always win. */
	public static function fits( $c, $id ) {
		if ( 'manual' === $c['who'] || in_array( $id, $c['ids_not'], true ) || self::in_terms( $id, $c['cats_not'], 'product_cat' ) ) {
			return false;
		}
		return 'all' === $c['who'] || in_array( $id, $c['ids'], true ) || self::in_terms( $id, $c['cats'], 'product_cat' ) || self::in_terms( $id, $c['tags'], 'product_tag' ) || self::in_terms( $id, $c['brands'], 'product_brand' );
	}

	/** Has the chart anything to show? */
	public static function filled( $c ) {
		return $c['tables'] || '' !== $c['intro'] || $c['image'] || $c['steps'] || $c['figure'];
	}

	/** The charts of a product that are on, in the order of the list. */
	public static function of( $product ) {
		$id  = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$own = self::own( $id );
		$out = array();
		if ( 'none' !== $own['mode'] ) {
			foreach ( self::all() as $c ) {
				if ( $c['on'] && self::filled( $c ) && ( 'pick' === $own['mode'] ? in_array( $c['id'], $own['ids'], true ) : self::fits( $c, $id ) ) ) {
					$out[] = $c;
				}
			}
			if ( 'first' === WBWSZ_Options::get( 'many' ) ) {
				$out = array_slice( $out, 0, 1 );
			}
		}
		return apply_filters( 'wbwsz_product_charts', $out, $product );
	}
}
