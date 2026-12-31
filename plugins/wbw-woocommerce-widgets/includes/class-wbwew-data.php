<?php
/**
 * Which product is meant, which products are listed, and what the filters of the address say.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

class WBWEW_Data {

	/** The product of the card that is printed right now. */
	private static $now = null;

	/* ------------------------------------------------------------ one product */

	public static function editing() {
		$e = \Elementor\Plugin::$instance;
		return $e->editor->is_edit_mode() || $e->preview->is_preview_mode();
	}

	/** May this visitor see the product here? */
	public static function visible( $p ) {
		return $p instanceof WC_Product && ( 'publish' === $p->get_status() || current_user_can( 'read_post', $p->get_id() ) ) && ! post_password_required( $p->get_id() );
	}

	/** The chosen product, else the one of the card, else the one of the page, else an example for the person who designs. */
	public static function product( $id = 0, $example_too = true ) {
		$id = is_array( $id ) ? reset( $id ) : $id;
		if ( absint( $id ) ) {
			$p = wc_get_product( absint( $id ) );
			return self::visible( $p ) ? $p : null;
		}
		if ( self::$now ) {
			return self::$now;
		}
		$p = 'product' === get_post_type() ? wc_get_product( get_the_ID() ) : ( is_product() ? wc_get_product( get_queried_object_id() ) : null );
		if ( $p ) {
			return self::visible( $p ) ? $p : null;
		}
		if ( ! $example_too ) {
			return null;
		}
		$doc = \Elementor\Plugin::$instance->documents->get_current();
		if ( self::editing() || ( is_singular( 'elementor_library' ) && $doc && current_user_can( 'edit_post', $doc->get_main_id() ) ) ) {
			static $example = false;
			if ( false === $example ) {
				$l       = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'visibility' => 'catalog', 'orderby' => 'date', 'order' => 'DESC' ) );
				$example = $l ? $l[0] : null;
			}
			return $example;
		}
		return null;
	}

	/** Runs a function with the global product and post that WooCommerce's own templates expect. */
	public static function with( $p, $do ) {
		global $product, $post;
		$old_product = $product;
		$old_post    = $post;
		$old_now     = self::$now;
		$product     = $p;
		self::$now   = $p;
		$post        = get_post( $p->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back below.
		setup_postdata( $post );
		try {
			$out = $do( $p );
		} finally {
			self::$now = $old_now;
			$product   = $old_product;
			$post      = $old_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			if ( $post ) {
				setup_postdata( $post );
			}
		}
		return $out;
	}

	/** When the running sale of a product ends, as a time stamp, or 0. */
	public static function sale_end( $p ) {
		if ( ! $p->is_on_sale() ) {
			return 0;
		}
		$ends = array();
		$now  = time();
		foreach ( $p->is_type( 'variable' ) ? $p->get_children() : array( $p->get_id() ) as $id ) {
			$to   = (int) get_post_meta( $id, '_sale_price_dates_to', true );
			$from = (int) get_post_meta( $id, '_sale_price_dates_from', true );
			if ( $to > $now && $from <= $now ) {
				$ends[] = $to;
			}
		}
		return $ends ? min( $ends ) : 0;
	}

	/** How much is saved: percent and amount, for variable products the best one. */
	public static function saving( $p ) {
		$best = array( 0, 0 );
		if ( ! $p->is_on_sale() ) {
			return $best;
		}
		$pairs = array();
		if ( $p->is_type( 'variable' ) ) {
			$v = $p->get_variation_prices( true );
			foreach ( $v['regular_price'] as $id => $r ) {
				$pairs[] = array( (float) $r, (float) $v['price'][ $id ] );
			}
		} elseif ( '' !== $p->get_regular_price() && '' !== $p->get_price() ) {
			$pairs[] = array( (float) wc_get_price_to_display( $p, array( 'price' => $p->get_regular_price() ) ), (float) wc_get_price_to_display( $p ) );
		}
		foreach ( $pairs as $x ) {
			if ( $x[0] > 0 && $x[1] < $x[0] ) {
				$pc   = (int) round( ( $x[0] - $x[1] ) / $x[0] * 100 );
				$best = $pc > $best[0] ? array( $pc, $x[0] - $x[1] ) : $best;
			}
		}
		return $best;
	}

	/** Products that were bought in the same orders, most often first. Kept for 12 hours. */
	public static function bought( $id, $limit = 20 ) {
		$key  = 'wbwew_bought_' . $id;
		$list = get_transient( $key );
		if ( ! is_array( $list ) ) {
			global $wpdb;
			$l = $wpdb->prefix . 'wc_order_product_lookup';
			$s = $wpdb->prefix . 'wc_order_stats';
			// phpcs:ignore WordPress.DB -- table names of WooCommerce; the result is kept in a transient.
			$list = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT b.product_id FROM {$l} a INNER JOIN {$l} b ON b.order_id = a.order_id AND b.product_id <> a.product_id INNER JOIN {$s} s ON s.order_id = a.order_id AND s.status IN ('wc-completed','wc-processing','wc-on-hold') WHERE a.product_id = %d GROUP BY b.product_id ORDER BY COUNT(DISTINCT a.order_id) DESC, b.product_id DESC LIMIT 20", $id ) ) );
			set_transient( $key, $list, 12 * HOUR_IN_SECONDS );
		}
		return array_slice( $list, 0, $limit );
	}

	/* ------------------------------------------------------------ the address */

	/** Terms, numbers and words of the filters, cleaned. Keys: cat, tag, brand, a_{attribute}, min, max, rate, stock, sale, q, order. */
	public static function request() {
		static $out = null;
		if ( null !== $out ) {
			return $out;
		}
		$out = array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filters of a public list.
		foreach ( $_GET as $k => $v ) {
			if ( ! is_string( $k ) || 0 !== strpos( $k, 'ww_' ) ) {
				continue;
			}
			$k = substr( $k, 3 );
			$v = wp_unslash( $v );
			if ( in_array( $k, array( 'cat', 'tag', 'brand' ), true ) || ( 0 === strpos( $k, 'a_' ) && taxonomy_exists( 'pa_' . substr( $k, 2 ) ) ) ) {
				$v = is_array( $v ) ? array_filter( $v, 'is_string' ) : explode( ',', (string) $v );
				$v = array_slice( array_values( array_unique( array_filter( array_map( 'sanitize_title', $v ), 'strlen' ) ) ), 0, 50 );
				if ( $v ) {
					$out[ $k ] = $v;
				}
			} elseif ( is_string( $v ) && '' !== trim( $v ) ) {
				if ( in_array( $k, array( 'min', 'max', 'rate' ), true ) && is_numeric( $v ) ) {
					$out[ $k ] = max( 0, (float) $v );
				} elseif ( in_array( $k, array( 'stock', 'sale' ), true ) ) {
					$out[ $k ] = 1;
				} elseif ( 'q' === $k ) {
					$out[ $k ] = mb_substr( sanitize_text_field( $v ), 0, 100 );
				} elseif ( 'order' === $k && isset( self::orders()[ $v ] ) ) {
					$out[ $k ] = $v;
				}
			}
		}
		// phpcs:enable
		return $out;
	}

	public static function orders() {
		return array(
			'menu'       => __( 'Order of the store', 'wbw-woocommerce-widgets' ),
			'date'       => __( 'Newest first', 'wbw-woocommerce-widgets' ),
			'popularity' => __( 'Most sold', 'wbw-woocommerce-widgets' ),
			'rating'     => __( 'Best rated', 'wbw-woocommerce-widgets' ),
			'price'      => __( 'Price: low to high', 'wbw-woocommerce-widgets' ),
			'price-desc' => __( 'Price: high to low', 'wbw-woocommerce-widgets' ),
			'title'      => __( 'Name: A to Z', 'wbw-woocommerce-widgets' ),
		);
	}

	public static function taxonomy( $key ) {
		$map = array( 'cat' => 'product_cat', 'tag' => 'product_tag', 'brand' => 'product_brand' );
		return isset( $map[ $key ] ) ? $map[ $key ] : ( 0 === strpos( $key, 'a_' ) ? 'pa_' . substr( $key, 2 ) : '' );
	}

	/** The page number of one list. */
	public static function page( $widget ) {
		$k = 'ww_p_' . $widget;
		return isset( $_GET[ $k ] ) && is_numeric( $_GET[ $k ] ) ? min( 9999, max( 1, (int) $_GET[ $k ] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/* ------------------------------------------------------------ a list */

	/**
	 * WP_Query arguments from the settings of a list and from the filters.
	 *
	 * @param array $s   Settings of the widget.
	 * @param array $req Filters, see request().
	 */
	public static function args( $s, $req = array() ) {
		$g   = static function ( $k, $d = '' ) use ( $s ) {
			return isset( $s[ $k ] ) && '' !== $s[ $k ] && array() !== $s[ $k ] ? $s[ $k ] : $d;
		};
		$ids = static function ( $v ) {
			return array_values( array_filter( array_map( 'absint', (array) $v ) ) );
		};
		$vis = wc_get_product_visibility_term_ids();
		$tax = array();
		$no  = array( $vis['exclude-from-catalog'] );
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$no[] = $vis['outofstock'];
		}
		$source = $g( 'source', 'all' );
		$hand   = 'hand' === $source;
		if ( ! $hand ) {
			$tax[] = array( 'taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => $no, 'operator' => 'NOT IN' );
		}
		$x     = array( 'min' => $g( 'pmin' ), 'max' => $g( 'pmax' ), 'rate' => $g( 'prate' ), 'stock' => 'yes' === $g( 'only_stock' ), 'sale' => 'sale' === $source || 'yes' === $g( 'only_sale' ), 'also' => array() );
		$order = $g( 'orderby' );
		$args  = array( 'post_type' => 'product', 'post_status' => 'publish', 'has_password' => false, 'ignore_sticky_posts' => true, 'posts_per_page' => min( 200, max( 1, (int) $g( 'count', 8 ) ) ), 'suppress_filters' => false );
		$in    = null;
		$self  = self::product( 0, false );

		if ( 'featured' === $source || 'yes' === $g( 'only_featured' ) ) {
			$tax[] = array( 'taxonomy' => 'product_visibility', 'field' => 'term_taxonomy_id', 'terms' => array( $vis['featured'] ) );
		}
		if ( 'current' === $source && is_product_taxonomy() ) {
			$tax[] = array( 'taxonomy' => get_queried_object()->taxonomy, 'field' => 'term_id', 'terms' => array( get_queried_object_id() ) );
		}
		if ( $hand ) {
			$in    = $ids( $g( 'pick', array() ) );
			$order = $order ? $order : 'picked';
		} elseif ( in_array( $source, array( 'related', 'upsell', 'cross', 'bought' ), true ) ) {
			$in    = array();
			$other = $self ? $self : ( WC()->cart && ! WC()->cart->is_empty() ? null : self::product() ); // An example while designing.
			if ( 'cross' === $source && ( is_cart() || ! $other ) && WC()->cart ) {
				$in = $ids( WC()->cart->get_cross_sells() );
			} elseif ( $other && 'related' === $source ) {
				$in = wc_get_related_products( $other->get_id(), $args['posts_per_page'] * 2, $other->get_upsell_ids() );
			} elseif ( $other ) {
				$in = 'upsell' === $source ? $other->get_upsell_ids() : ( 'cross' === $source ? $other->get_cross_sell_ids() : self::bought( $other->get_id() ) );
			}
			$order = $order ? $order : 'picked';
		}
		foreach ( array( 'cats' => 'product_cat', 'tags' => 'product_tag', 'brands' => 'product_brand' ) as $k => $t ) {
			if ( $ids( $g( $k, array() ) ) && taxonomy_exists( $t ) && ! $hand ) {
				$tax[] = array( 'taxonomy' => $t, 'field' => 'term_id', 'terms' => $ids( $s[ $k ] ), 'operator' => 'cats' === $k && 'all' === $g( 'cats_how' ) ? 'AND' : 'IN' );
			}
		}
		if ( $ids( $g( 'terms', array() ) ) && ! $hand ) { // Values of attributes: one of the same attribute is enough.
			$by = array();
			foreach ( $ids( $s['terms'] ) as $id ) {
				$term = get_term( $id );
				if ( $term instanceof WP_Term && 0 === strpos( $term->taxonomy, 'pa_' ) ) {
					$by[ $term->taxonomy ][] = $id;
				}
			}
			foreach ( $by as $t => $l ) {
				$tax[] = array( 'taxonomy' => $t, 'field' => 'term_id', 'terms' => $l );
			}
		}
		if ( $ids( $g( 'not_cats', array() ) ) && ! $hand ) {
			$tax[] = array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $ids( $s['not_cats'] ), 'operator' => 'NOT IN' );
		}
		$out = $ids( $g( 'not', array() ) );
		if ( $self && 'yes' === $g( 'not_self', 'yes' ) && ! $hand ) {
			$out[] = $self->get_id();
		}
		if ( (int) $g( 'days' ) > 0 ) {
			$args['date_query'] = array( array( 'after' => (int) $s['days'] . ' days ago' ) );
		}

		foreach ( $req as $k => $v ) {
			$t = self::taxonomy( $k );
			if ( $t && taxonomy_exists( $t ) ) {
				$tax[] = array( 'taxonomy' => $t, 'field' => 'slug', 'terms' => $v );
			}
		}
		if ( ! empty( $req['stock'] ) ) {
			$x['stock'] = true;
		}
		if ( ! empty( $req['sale'] ) ) {
			$x['sale'] = true;
		}
		if ( array_intersect_key( $req, array( 'min' => 1, 'max' => 1, 'rate' => 1 ) ) ) {
			$x['also'] = array_intersect_key( $req, array( 'min' => 1, 'max' => 1, 'rate' => 1 ) );
		}
		if ( isset( $req['q'] ) ) {
			$args['s'] = $req['q'];
		}
		if ( isset( $req['order'] ) ) {
			$order = $req['order'];
		}
		if ( ! $order ) {
			$first = array( 'recent' => 'date', 'best' => 'popularity', 'top' => 'rating' );
			$order = isset( $first[ $source ] ) ? $first[ $source ] : 'menu';
		}
		$x['order'] = $order;
		if ( null !== $in ) { // In WordPress, post__in wins over post__not_in.
			$args['post__in'] = array_values( array_diff( $in, $out ) );
			$args['post__in'] = $args['post__in'] ? $args['post__in'] : array( 0 );
		} elseif ( $out ) {
			$args['post__not_in'] = $out;
		}
		$orders = array( 'menu' => array( 'menu_order' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC' ), 'date' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'title' => array( 'title' => 'ASC', 'ID' => 'ASC' ), 'modified' => array( 'modified' => 'DESC', 'ID' => 'DESC' ), 'picked' => 'post__in', 'random' => 'rand' );
		$args['orderby']   = isset( $orders[ $order ] ) ? $orders[ $order ] : array( 'date' => 'DESC', 'ID' => 'DESC' );
		$args['tax_query'] = array_merge( array( 'relation' => 'AND' ), $tax ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		$args['wbwew']     = $x;
		return apply_filters( 'wbwew_query_args', $args, $s, $req );
	}

	/** Price, rating, stock, sale and order come from WooCommerce's lookup table, so no product has to be loaded for them. */
	public static function clauses( $c, $q ) {
		$x = $q->get( 'wbwew' );
		if ( ! is_array( $x ) ) {
			return $c;
		}
		global $wpdb;
		$c['join'] .= " LEFT JOIN {$wpdb->wc_product_meta_lookup} wbwew ON wbwew.product_id = {$wpdb->posts}.ID ";
		foreach ( array( $x, $x['also'] ) as $r ) {
			if ( isset( $r['min'] ) && '' !== $r['min'] ) {
				$c['where'] .= $wpdb->prepare( ' AND wbwew.max_price >= %f ', (float) $r['min'] );
			}
			if ( isset( $r['max'] ) && '' !== $r['max'] ) {
				$c['where'] .= $wpdb->prepare( ' AND wbwew.min_price <= %f ', (float) $r['max'] );
			}
			if ( ! empty( $r['rate'] ) ) {
				$c['where'] .= $wpdb->prepare( ' AND wbwew.average_rating >= %f ', (float) $r['rate'] );
			}
		}
		if ( $x['stock'] ) {
			$c['where'] .= " AND wbwew.stock_status <> 'outofstock' ";
		}
		if ( $x['sale'] ) {
			$c['where'] .= ' AND wbwew.onsale = 1 ';
		}
		$by = array( 'price' => 'wbwew.min_price ASC', 'price-desc' => 'wbwew.max_price DESC', 'popularity' => 'wbwew.total_sales DESC', 'rating' => 'wbwew.average_rating DESC, wbwew.rating_count DESC' );
		if ( isset( $by[ $x['order'] ] ) && $c['orderby'] ) {
			$c['orderby'] = $by[ $x['order'] ] . ", {$wpdb->posts}.ID DESC";
		}
		return $c;
	}

	/** The words are also looked for in the SKU. */
	public static function search( $sql, $q ) {
		if ( ! is_array( $q->get( 'wbwew' ) ) || '' === trim( $sql ) ) {
			return $sql;
		}
		global $wpdb;
		return preg_replace( '/^\s*AND\s*/', $wpdb->prepare( ' AND ( wbwew.sku LIKE %s OR ', '%' . $wpdb->esc_like( $q->get( 's' ) ) . '%' ), $sql, 1 ) . ' ) ';
	}

	/** Runs one query with the two filters above. */
	public static function query( $args ) {
		add_filter( 'posts_clauses', array( __CLASS__, 'clauses' ), 10, 2 );
		add_filter( 'posts_search', array( __CLASS__, 'search' ), 10, 2 );
		$q = new WP_Query( $args );
		remove_filter( 'posts_clauses', array( __CLASS__, 'clauses' ), 10 );
		remove_filter( 'posts_search', array( __CLASS__, 'search' ), 10 );
		return $q;
	}

	/** The products of a list: array of products, number of all products, number of pages. */
	public static function products( $s, $widget, $pages, $listen ) {
		$args  = self::args( $s, $listen ? self::request() : array() );
		$n     = $args['posts_per_page'];
		$skip  = isset( $s['offset'] ) ? max( 0, (int) $s['offset'] ) : 0;
		$page  = $pages ? self::page( $widget ) : 1;
		$limit = isset( $s['limit'] ) ? max( 0, (int) $s['limit'] ) : 0; // At most this many products on all pages together.
		$args['no_found_rows'] = ! $pages && ! $listen;
		if ( $skip || $page > 1 ) {
			$args['offset'] = $skip + ( $page - 1 ) * $n;
		}
		if ( $limit ) {
			$args['posts_per_page'] = max( 0, min( $n, $limit - ( $page - 1 ) * $n ) );
			if ( ! $args['posts_per_page'] ) {
				return array( array(), $limit, (int) ceil( $limit / $n ), $page );
			}
		}
		$q = self::query( $args );
		update_post_thumbnail_cache( $q );
		$list = array();
		foreach ( $q->posts as $post ) {
			$p = wc_get_product( $post );
			if ( $p ) {
				$list[] = $p;
			}
		}
		$found = $args['no_found_rows'] ? count( $list ) : max( 0, $q->found_posts - $skip );
		$found = $limit ? min( $limit, $found ) : $found;
		return array( $list, $found, $pages ? (int) ceil( $found / $n ) : 1, $page );
	}

	/* ------------------------------------------------------------ numbers for the filters */

	/** The SQL of a query without running it. */
	private static function sql( $args ) {
		$stop = static function () {
			return array();
		};
		add_filter( 'posts_pre_query', $stop, 999 );
		$q = self::query( array( 'fields' => 'ids', 'nopaging' => true, 'no_found_rows' => true, 'orderby' => 'none', 'cache_results' => false ) + $args );
		remove_filter( 'posts_pre_query', $stop, 999 );
		return trim( preg_replace( '/^\s*SELECT\s+SQL_CALC_FOUND_ROWS/i', 'SELECT', $q->request ) );
	}

	/** Term id => number of products, counted by the database. */
	public static function counts( $args, $taxonomy ) {
		global $wpdb;
		$sql = self::sql( $args );
		// phpcs:ignore WordPress.DB -- $sql was made by WP_Query.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT tt.term_id, tt.parent, COUNT(DISTINCT tr.object_id) AS n FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy = %s AND tr.object_id IN (", $taxonomy ) . $sql . ') GROUP BY tt.term_id' );
		$out  = array();
		foreach ( $rows as $r ) {
			$out[ (int) $r->term_id ] = (int) $r->n;
		}
		if ( $out && is_taxonomy_hierarchical( $taxonomy ) ) { // A parent also counts the products of its children.
			foreach ( get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'fields' => 'id=>parent' ) ) as $id => $parent ) {
				$kids = $parent ? array() : get_term_children( $id, $taxonomy );
				if ( $kids && array_intersect_key( $out, array_flip( $kids ) ) ) {
					self::roll( $id, $taxonomy, $sql, $out );
				}
			}
		}
		return $out;
	}

	private static function roll( $id, $taxonomy, $sql, &$out ) {
		global $wpdb;
		foreach ( array_merge( array( $id ), get_term_children( $id, $taxonomy ) ) as $one ) {
			$kids = get_term_children( $one, $taxonomy );
			if ( ! $kids ) {
				continue;
			}
			$in = implode( ',', array_map( 'intval', array_merge( array( $one ), $kids ) ) );
			// phpcs:ignore WordPress.DB -- numbers only, and $sql was made by WP_Query.
			$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT tr.object_id) FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy = %s AND tt.term_id IN ({$in}) AND tr.object_id IN (", $taxonomy ) . $sql . ')' );
			if ( $n ) {
				$out[ $one ] = $n;
			}
		}
	}

	/** Lowest and highest price, and the number of products, products on sale, in stock and per rating. */
	public static function facts( $args ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB -- the inner query was made by WP_Query.
		$r = $wpdb->get_row( "SELECT MIN(min_price) lo, MAX(max_price) hi, COUNT(*) n, SUM(onsale = 1) sale, SUM(stock_status <> 'outofstock') stock, SUM(average_rating >= 4) r4, SUM(average_rating >= 3) r3, SUM(average_rating >= 2) r2, SUM(average_rating >= 1) r1 FROM {$wpdb->wc_product_meta_lookup} WHERE product_id IN (" . self::sql( $args ) . ')', ARRAY_A );
		return array_map( 'floatval', $r ? $r : array_fill_keys( array( 'lo', 'hi', 'n', 'sale', 'stock', 'r4', 'r3', 'r2', 'r1' ), 0 ) );
	}
}
