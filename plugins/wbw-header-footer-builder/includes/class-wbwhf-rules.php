<?php
/**
 * Rules: on which pages, for whom, on which devices and when a template is shown.
 * The most exact rule wins. Between equally exact rules the order of the list decides.
 *
 * @package WBWHeaderFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWHF_Rules {

	/** @var array|null What the current page is. */
	private static $page = null;

	/** Rules without a search, in groups for the select box. */
	public static function choices() {
		$out = array(
			__( 'General', 'wbw-header-footer-builder' ) => array(
				'all'    => __( 'The whole website', 'wbw-header-footer-builder' ),
				'front'  => __( 'Home page', 'wbw-header-footer-builder' ),
				'blog'   => __( 'Page with all posts', 'wbw-header-footer-builder' ),
				'single' => __( 'All single pages, posts and products', 'wbw-header-footer-builder' ),
				'arch'   => __( 'All archives', 'wbw-header-footer-builder' ),
				'search' => __( 'Search results', 'wbw-header-footer-builder' ),
				'404'    => __( 'Page not found (404)', 'wbw-header-footer-builder' ),
				'author' => __( 'Author archives', 'wbw-header-footer-builder' ),
				'date'   => __( 'Date archives', 'wbw-header-footer-builder' ),
			),
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$out['WooCommerce'] = array(
				'woo'      => __( 'All pages of the store', 'wbw-header-footer-builder' ),
				'shop'     => __( 'Shop', 'wbw-header-footer-builder' ),
				'cart'     => __( 'Cart', 'wbw-header-footer-builder' ),
				'checkout' => __( 'Checkout', 'wbw-header-footer-builder' ),
				'account'  => __( 'My account', 'wbw-header-footer-builder' ),
			);
		}
		$one = __( 'All of one kind', 'wbw-header-footer-builder' );
		foreach ( self::post_types() as $name => $pt ) {
			/* translators: %s: name of a post type, such as Posts */
			$out[ $one ][ 'type:' . $name ] = sprintf( __( 'Single: %s', 'wbw-header-footer-builder' ), $pt->labels->name );
			if ( $pt->has_archive && 'product' !== $name ) {
				/* translators: %s: name of a post type, such as Events */
				$out[ $one ][ 'typearch:' . $name ] = sprintf( __( 'Archive: %s', 'wbw-header-footer-builder' ), $pt->labels->name );
			}
		}
		foreach ( self::taxonomies() as $name => $tax ) {
			/* translators: %s: name of a taxonomy, such as Categories */
			$out[ $one ][ 'tax:' . $name ] = sprintf( __( 'Archive: %s', 'wbw-header-footer-builder' ), $tax->labels->name );
		}
		return $out;
	}

	/** Rules where the owner looks for something. */
	public static function finders() {
		return array(
			'post'  => __( 'One page, post or product…', 'wbw-header-footer-builder' ),
			'child' => __( 'All pages below a page…', 'wbw-header-footer-builder' ),
			'term'  => __( 'The archive of one category or tag…', 'wbw-header-footer-builder' ),
			'in'    => __( 'All posts or products in a category or tag…', 'wbw-header-footer-builder' ),
		);
	}

	public static function post_types() {
		$all = get_post_types( array( 'public' => true ), 'objects' );
		unset( $all['attachment'], $all['elementor_library'], $all['e-landing-page'], $all['e-floating-buttons'], $all[ WBWHF_Templates::TYPE ] );
		return $all;
	}

	public static function taxonomies() {
		$all = get_taxonomies( array( 'public' => true ), 'objects' );
		unset( $all['post_format'], $all['product_shipping_class'], $all['elementor_library_type'], $all['elementor_library_category'] );
		return $all;
	}

	public static function clean( $rule ) {
		$rule = is_string( $rule ) ? trim( $rule ) : '';
		if ( preg_match( '/^(all|front|blog|single|arch|search|404|author|date|woo|shop|cart|checkout|account)$/', $rule ) || preg_match( '/^(type|typearch|tax):[a-z0-9_-]{1,40}$/', $rule ) || preg_match( '/^(post|child|term|in):[1-9]\d*$/', $rule ) ) {
			return $rule;
		}
		return '';
	}

	/** A rule in words. */
	public static function label( $rule ) {
		foreach ( self::choices() as $group ) {
			if ( isset( $group[ $rule ] ) ) {
				return $group[ $rule ];
			}
		}
		$p    = explode( ':', $rule, 2 );
		$gone = __( 'deleted', 'wbw-header-footer-builder' );
		if ( count( $p ) < 2 ) {
			return $rule;
		}
		if ( in_array( $p[0], array( 'post', 'child' ), true ) ) {
			$name = get_post( (int) $p[1] ) ? wp_strip_all_tags( get_the_title( (int) $p[1] ) ) : $gone;
			/* translators: %s: title of a page */
			return 'post' === $p[0] ? $name : sprintf( __( 'Pages below: %s', 'wbw-header-footer-builder' ), $name );
		}
		if ( in_array( $p[0], array( 'term', 'in' ), true ) ) {
			$term = get_term( (int) $p[1] );
			$name = $term && ! is_wp_error( $term ) ? $term->name : $gone;
			/* translators: %s: name of a category or tag */
			return 'in' === $p[0] ? sprintf( __( 'Everything in: %s', 'wbw-header-footer-builder' ), $name ) : sprintf( __( 'Archive of: %s', 'wbw-header-footer-builder' ), $name );
		}
		return $rule;
	}

	/** Reads the current page once. */
	private static function page() {
		if ( null !== self::$page ) {
			return self::$page;
		}
		$woo = class_exists( 'WooCommerce' );
		$p   = array( 'id' => 0, 'type' => '', 'term' => 0, 'tax' => '', 'flags' => array() );
		$f   = array(
			'front'    => is_front_page(),
			'blog'     => is_home(),
			'single'   => is_singular(),
			'arch'     => is_archive() || is_home(),
			'search'   => is_search(),
			'404'      => is_404(),
			'author'   => is_author(),
			'date'     => is_date(),
			'woo'      => $woo && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ),
			'shop'     => $woo && is_shop() && ! is_search(),
			'cart'     => $woo && is_cart(),
			'checkout' => $woo && is_checkout(),
			'account'  => $woo && is_account_page(),
		);
		$p['flags'] = array_filter( $f );
		if ( is_singular() ) {
			$p['id']   = get_queried_object_id();
			$p['type'] = get_post_type( $p['id'] );
		} elseif ( $f['shop'] ) {
			$p['id'] = (int) wc_get_page_id( 'shop' );
		} elseif ( is_home() && ! is_front_page() ) {
			$p['id'] = (int) get_option( 'page_for_posts' );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				$p['term'] = $term->term_id;
				$p['tax']  = $term->taxonomy;
			}
		}
		self::$page = $p;
		return $p;
	}

	/** How exactly a rule describes the current page: 0 is not at all. */
	public static function score( $rule ) {
		$p = self::page();
		if ( 'all' === $rule ) {
			return 10;
		}
		$k = explode( ':', $rule, 2 );
		if ( ! isset( $k[1] ) ) {
			return empty( $p['flags'][ $rule ] ) ? 0 : ( in_array( $rule, array( 'single', 'arch' ), true ) ? 20 : ( 'woo' === $rule ? 25 : 40 ) );
		}
		$n = (int) $k[1];
		switch ( $k[0] ) {
			case 'type':
				return $p['type'] === $k[1] ? 30 : 0;
			case 'typearch':
				return is_post_type_archive( $k[1] ) ? 30 : 0;
			case 'tax':
				return $p['tax'] === $k[1] ? 30 : 0;
			case 'post':
				return $p['id'] === $n ? 70 : 0;
			case 'child':
				return $p['id'] && 'page' === $p['type'] && in_array( $n, array_map( 'intval', get_post_ancestors( $p['id'] ) ), true ) ? 60 : 0;
			case 'term':
				return $p['term'] === $n ? 60 : 0;
			case 'in':
				$term = get_term( $n );
				if ( ! $p['type'] || ! $term || is_wp_error( $term ) ) {
					return 0;
				}
				$ids = is_taxonomy_hierarchical( $term->taxonomy ) ? array_merge( array( $n ), array_map( 'intval', (array) get_term_children( $n, $term->taxonomy ) ) ) : array( $n );
				return has_term( $ids, $term->taxonomy, $p['id'] ) ? 50 : 0;
		}
		return 0;
	}

	private static function for_visitor( $who ) {
		if ( ! $who ) {
			return true;
		}
		$user = wp_get_current_user();
		if ( in_array( $user->exists() ? 'in' : 'out', $who, true ) ) {
			return true;
		}
		foreach ( (array) $user->roles as $role ) {
			if ( in_array( 'role-' . sanitize_key( $role ), $who, true ) ) {
				return true;
			}
		}
		return false;
	}

	private static function now( $t ) {
		$now = current_datetime()->format( 'Y-m-d\TH:i' );
		return ( '' === $t['from'] || $now >= $t['from'] ) && ( '' === $t['to'] || $now < $t['to'] );
	}

	/** Score of a template on the current page, 0 when it is not shown. */
	public static function template( $t ) {
		$best = 0;
		foreach ( $t['in'] as $rule ) {
			$best = max( $best, self::score( $rule ) );
		}
		if ( ! $best || ! self::for_visitor( $t['who'] ) || ! self::now( $t ) ) {
			return 0;
		}
		foreach ( $t['out'] as $rule ) {
			if ( self::score( $rule ) ) {
				return 0;
			}
		}
		// Between equal pages, a template for some visitors, days or devices wins over one for all.
		return $best + ( $t['who'] ? 1 : 0 ) + ( $t['from'] || $t['to'] ? 1 : 0 ) + ( count( $t['dev'] ) < 3 ? 1 : 0 );
	}

	/**
	 * The template of each device for one place.
	 *
	 * @return array id => list of devices.
	 */
	public static function find( $type ) {
		$list = array();
		foreach ( WBWHF_Templates::index() as $t ) {
			if ( $type === $t['type'] ) {
				$score = self::template( $t );
				if ( $score ) {
					$list[] = array( $score, $t );
				}
			}
		}
		$out = array();
		foreach ( array( 'd', 't', 'p' ) as $dev ) {
			$best = null;
			foreach ( $list as $one ) {
				if ( in_array( $dev, $one[1]['dev'], true ) && ( ! $best || $one[0] > $best[0] ) ) {
					$best = $one;
				}
			}
			if ( $best ) {
				$out[ $best[1]['id'] ][] = $dev;
			}
		}
		return $out;
	}
}
