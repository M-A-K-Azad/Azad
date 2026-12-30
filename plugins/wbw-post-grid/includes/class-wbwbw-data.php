<?php
/**
 * Which post is meant, which posts are listed, and what the filters of the address say.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

class WBWBW_Data {

	/** The post of the card that is printed right now. */
	private static $now = null;

	/** Posts that lists on this page have shown already. */
	private static $seen = array();

	/* ------------------------------------------------------------ what there is */

	public static function editing() {
		$e = \Elementor\Plugin::$instance;
		return $e->editor->is_edit_mode() || $e->preview->is_preview_mode();
	}

	/** Post types that visitors can open: name => label. */
	public static function types() {
		static $out = null;
		if ( null === $out || ! did_action( 'wp_loaded' ) ) {
			$out = array();
			foreach ( get_post_types( array(), 'objects' ) as $t ) {
				if ( is_post_type_viewable( $t ) && 'attachment' !== $t->name && 0 !== strpos( $t->name, 'elementor' ) && 0 !== strpos( $t->name, 'e-' ) && 0 !== strpos( $t->name, 'wbwhf' ) ) {
					$out[ $t->name ] = $t->labels->name;
				}
			}
		}
		return $out;
	}

	/** Post types whose pages can be designed here. */
	public static function page_types() {
		return array_diff_key( self::types(), array( 'page' => 1, 'product' => 1 ) );
	}

	/** Categories, tags and other groups that visitors can open: name => label. */
	public static function taxonomies() {
		static $out = null;
		if ( null === $out || ! did_action( 'wp_loaded' ) ) {
			$out   = array();
			$types = self::types();
			foreach ( get_taxonomies( array(), 'objects' ) as $t ) {
				$for = array_intersect( (array) $t->object_type, array_keys( $types ) );
				if ( $for && 'post_format' !== $t->name && is_taxonomy_viewable( $t ) ) {
					$out[ $t->name ] = in_array( $t->name, array( 'category', 'post_tag' ), true ) ? $t->labels->name : $t->labels->name . ' (' . $types[ reset( $for ) ] . ')';
				}
			}
		}
		return $out;
	}

	/** Key in the address and in the filter settings => taxonomy, or ''. */
	public static function taxonomy( $key ) {
		$tax = array( 'cat' => 'category', 'tag' => 'post_tag' )[ $key ] ?? ( 0 === strpos( $key, 't_' ) ? substr( $key, 2 ) : '' );
		return $tax && isset( self::taxonomies()[ $tax ] ) ? $tax : '';
	}

	public static function tax_key( $tax ) {
		return array( 'category' => 'cat', 'post_tag' => 'tag' )[ $tax ] ?? 't_' . $tax;
	}

	/** The main group of a post type: categories, or the first one like them. */
	public static function main_tax( $type ) {
		$all = array_intersect( get_object_taxonomies( $type ), array_keys( self::taxonomies() ) );
		if ( in_array( 'category', $all, true ) ) {
			return 'category';
		}
		foreach ( $all as $t ) {
			if ( is_taxonomy_hierarchical( $t ) ) {
				return $t;
			}
		}
		return $all ? reset( $all ) : '';
	}

	/** Names of fields that begin with an underscore are private and stay private. */
	public static function open_field( $key ) {
		$key = trim( (string) $key );
		return '' !== $key && '_' !== $key[0] && ! is_protected_meta( $key, 'post' ) ? $key : '';
	}

	/* ------------------------------------------------------------ one post */

	/** May this visitor see the post here? */
	public static function visible( $p ) {
		return $p instanceof WP_Post && isset( self::types()[ $p->post_type ] ) && ( 'publish' === $p->post_status || current_user_can( 'read_post', $p->ID ) ) && ! post_password_required( $p );
	}

	/** The chosen post, else the one of the card, else the one of the page, else an example for the person who designs. */
	public static function post( $id = 0, $example_too = true ) {
		$id = is_array( $id ) ? reset( $id ) : $id;
		if ( absint( $id ) ) {
			$p = get_post( absint( $id ) );
			return self::visible( $p ) ? $p : null;
		}
		if ( self::$now ) {
			return self::$now;
		}
		$p = get_post();
		if ( ! $p || ! isset( self::types()[ $p->post_type ] ) ) {
			$p = is_singular() ? get_queried_object() : null;
		}
		if ( $p instanceof WP_Post && isset( self::types()[ $p->post_type ] ) ) {
			return self::visible( $p ) ? $p : null;
		}
		return $example_too ? self::example() : null;
	}

	/** The newest post, only for the person who designs a template. */
	private static function example() {
		static $example = false;
		$doc = \Elementor\Plugin::$instance->documents->get_current();
		if ( ! self::editing() && ! ( is_singular( 'elementor_library' ) && $doc && current_user_can( 'edit_post', $doc->get_main_id() ) ) ) {
			return null;
		}
		if ( false === $example ) {
			$l       = get_posts( array( 'numberposts' => 1, 'has_password' => false, 'meta_key' => '_thumbnail_id' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$l       = $l ? $l : get_posts( array( 'numberposts' => 1, 'has_password' => false ) );
			$example = $l ? $l[0] : null;
		}
		return $example;
	}

	/** Runs a function with the global post that WordPress' own functions expect. */
	public static function with( $p, $do ) {
		global $post;
		$old       = $post;
		$old_now   = self::$now;
		self::$now = $p;
		$post      = $p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back below.
		setup_postdata( $post );
		try {
			$out = $do( $p );
		} finally {
			self::$now = $old_now;
			$post      = $old; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			if ( $post ) {
				setup_postdata( $post );
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------ the address */

	/** Terms, words and order of the filters, cleaned. Keys: cat, tag, t_{taxonomy}, author, month, q, order. */
	public static function request() {
		static $out = null;
		if ( null !== $out ) {
			return $out;
		}
		$out = array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filters of a public list.
		foreach ( $_GET as $k => $v ) {
			if ( ! is_string( $k ) || 0 !== strpos( $k, 'wbg_' ) ) {
				continue;
			}
			$k = substr( $k, 4 );
			$v = wp_unslash( $v );
			if ( 'author' === $k || self::taxonomy( $k ) ) {
				$v = is_array( $v ) ? array_filter( $v, 'is_string' ) : explode( ',', (string) $v );
				$v = array_slice( array_values( array_unique( array_filter( array_map( 'sanitize_title', $v ), 'strlen' ) ) ), 0, 50 );
				if ( $v ) {
					$out[ $k ] = $v;
				}
			} elseif ( is_string( $v ) && '' !== trim( $v ) ) {
				if ( 'month' === $k && preg_match( '/^(\d{4})-(0[1-9]|1[0-2])$/', $v ) ) {
					$out[ $k ] = $v;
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

	/** Orders that visitors can choose too. */
	public static function orders() {
		return array(
			'date'       => __( 'Newest first', 'wbw-post-grid' ),
			'date-asc'   => __( 'Oldest first', 'wbw-post-grid' ),
			'title'      => __( 'Title: A to Z', 'wbw-post-grid' ),
			'title-desc' => __( 'Title: Z to A', 'wbw-post-grid' ),
			'comments'   => __( 'Most comments', 'wbw-post-grid' ),
		);
	}

	/** The page number of one list. */
	public static function page( $widget ) {
		$k = 'wbg_p_' . $widget;
		return isset( $_GET[ $k ] ) && is_numeric( $_GET[ $k ] ) ? min( 9999, max( 1, (int) $_GET[ $k ] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/* ------------------------------------------------------------ a list */

	/** Terms of the post of the page: tax_query for posts that share one of them. */
	private static function alike( $p, $by ) {
		$tax = array( 'relation' => 'OR' );
		foreach ( array_intersect( get_object_taxonomies( $p->post_type ), array_keys( self::taxonomies() ) ) as $t ) {
			$flat = ! is_taxonomy_hierarchical( $t );
			if ( ( 'cat' === $by && $flat ) || ( 'tag' === $by && ! $flat ) ) {
				continue;
			}
			$terms = get_the_terms( $p->ID, $t );
			if ( is_array( $terms ) && $terms ) {
				$tax[] = array( 'taxonomy' => $t, 'field' => 'term_id', 'terms' => wp_list_pluck( $terms, 'term_id' ) );
			}
		}
		return count( $tax ) > 1 ? $tax : null;
	}

	/** Conditions for custom fields. */
	private static function where( $rows, $how ) {
		$out = array( 'relation' => 'any' === $how ? 'OR' : 'AND' );
		$ops = array( 'is' => '=', 'not' => '!=', 'more' => '>', 'min' => '>=', 'less' => '<', 'max' => '<=', 'has' => 'LIKE', 'hasnot' => 'NOT LIKE', 'set' => 'EXISTS', 'unset' => 'NOT EXISTS' );
		foreach ( is_array( $rows ) ? $rows : array() as $r ) {
			$key = self::open_field( $r['key'] ?? '' );
			$op  = $ops[ $r['op'] ?? '' ] ?? '';
			if ( ! $key || ! $op ) {
				continue;
			}
			$one = array( 'key' => $key, 'compare' => $op );
			if ( ! in_array( $r['op'], array( 'set', 'unset' ), true ) ) {
				$type         = in_array( $r['type'] ?? '', array( 'NUMERIC', 'DATE' ), true ) ? $r['type'] : 'CHAR';
				$v            = trim( (string) ( $r['value'] ?? '' ) );
				$one['value'] = 'DATE' === $type && 'today' === strtolower( $v ) ? wp_date( 'Y-m-d' ) : $v;
				$one['type']  = 'NUMERIC' === $type ? 'DECIMAL(20,4)' : $type;
			}
			$out[] = $one;
		}
		return count( $out ) > 1 ? $out : null;
	}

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
		$all    = array_keys( self::types() );
		$types  = array_values( array_intersect( (array) $g( 'types', array( 'post' ) ), $all ) );
		$types  = $types ? $types : array( 'post' );
		$source = $g( 'source', 'all' );
		$hand   = 'hand' === $source;
		$order  = $g( 'orderby' );
		$sticky = 'sticky' === $source ? 'only' : $g( 'sticky' );
		$self   = self::post( 0, false );
		$tax    = array();
		$meta   = array();
		$date   = array();
		$in     = null;
		$out    = $ids( $g( 'not', array() ) );
		$words  = trim( (string) $g( 'words' ) );
		$args   = array( 'post_status' => 'publish', 'has_password' => false, 'ignore_sticky_posts' => true, 'posts_per_page' => min( 100, max( 1, (int) $g( 'count', 6 ) ) ), 'suppress_filters' => false );

		if ( $hand ) {
			$types = $all;
			$in    = $ids( $g( 'pick', array() ) );
			$order = $order ? $order : 'picked';
		} elseif ( 'current' === $source ) {
			if ( is_category() || is_tag() || is_tax() ) {
				$t     = get_queried_object();
				$tax[] = array( 'taxonomy' => $t->taxonomy, 'field' => 'term_id', 'terms' => array( $t->term_id ) );
				$for   = array_values( array_intersect( (array) get_taxonomy( $t->taxonomy )->object_type, $all ) );
				$types = $for ? $for : $types;
			} elseif ( is_author() ) {
				$args['author'] = get_queried_object_id();
			} elseif ( is_date() ) {
				$date[] = array_filter( array( 'year' => (int) get_query_var( 'year' ), 'month' => (int) get_query_var( 'monthnum' ), 'day' => (int) get_query_var( 'day' ) ) );
			} elseif ( is_search() ) {
				$types = $all;
				$words = trim( $words . ' ' . get_search_query( false ) );
			} elseif ( is_post_type_archive() ) {
				$types = array_values( array_intersect( (array) get_query_var( 'post_type' ), $all ) );
			}
		} elseif ( 'related' === $source ) {
			$other = $self && 'page' !== $self->post_type ? $self : self::post(); // An example while designing.
			$alike = $other ? self::alike( $other, $g( 'alike', 'both' ) ) : null;
			if ( $alike ) {
				$types = array( $other->post_type );
				$tax[] = $alike;
				$out[] = $other->ID;
			} else {
				$in = array();
			}
		} elseif ( 'popular' === $source ) {
			$order = $order ? $order : 'comments';
		}

		if ( ! $hand ) {
			foreach ( array( 'cats' => 'category', 'tags' => 'post_tag' ) as $k => $t ) {
				if ( $ids( $g( $k, array() ) ) ) {
					$l = $ids( $s[ $k ] );
					if ( 'cats' === $k && 'all' === $g( 'cats_how' ) ) { // Each one on its own, so that a post in a subcategory counts for its parent.
						foreach ( $l as $id ) {
							$tax[] = array( 'taxonomy' => $t, 'field' => 'term_id', 'terms' => array( $id ), 'include_children' => 'yes' === $g( 'kids', 'yes' ) );
						}
					} else {
						$tax[] = array( 'taxonomy' => $t, 'field' => 'term_id', 'terms' => $l, 'include_children' => 'yes' === $g( 'kids', 'yes' ) );
					}
				}
			}
			foreach ( array( 'terms' => 'IN', 'not_terms' => 'NOT IN' ) as $k => $op ) { // Of the same group one is enough.
				$by = array();
				foreach ( $ids( $g( $k, array() ) ) as $id ) {
					$term = get_term( $id );
					if ( $term instanceof WP_Term && isset( self::taxonomies()[ $term->taxonomy ] ) ) {
						$by[ $term->taxonomy ][] = $id;
					}
				}
				foreach ( $by as $t => $l ) {
					$tax[] = array( 'taxonomy' => $t, 'field' => 'term_id', 'terms' => $l, 'operator' => $op );
				}
			}
			if ( $ids( $g( 'authors', array() ) ) ) {
				$args['author__in'] = $ids( $s['authors'] );
			}
			if ( $ids( $g( 'not_authors', array() ) ) ) {
				$args['author__not_in'] = $ids( $s['not_authors'] );
			}
			if ( (int) $g( 'days' ) > 0 ) {
				$date[] = array( 'after' => (int) $s['days'] . ' days ago' );
			}
			foreach ( array( 'from' => 'after', 'to' => 'before' ) as $k => $w ) {
				$d = substr( (string) $g( $k ), 0, 10 );
				if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) {
					$date[] = array( $w => $d . ( 'from' === $k ? ' 00:00:00' : ' 23:59:59' ), 'inclusive' => true );
				}
			}
			$where = self::where( $g( 'where', array() ), $g( 'where_how', 'all' ) );
			if ( $where ) {
				$meta[] = $where;
			}
			if ( 'only' === $sticky ) {
				$in = $ids( get_option( 'sticky_posts', array() ) );
			} elseif ( 'not' === $sticky ) {
				$out = array_merge( $out, $ids( get_option( 'sticky_posts', array() ) ) );
			} elseif ( 'first' === $sticky ) {
				$args['wbwbw_first'] = $ids( get_option( 'sticky_posts', array() ) );
			}
			if ( $self && 'yes' === $g( 'not_self', 'yes' ) ) {
				$out[] = $self->ID;
			}
		}
		if ( 'yes' === $g( 'only_pic' ) ) {
			$meta[] = array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' );
		}

		foreach ( $req as $k => $v ) {
			$t = 'author' === $k ? '' : self::taxonomy( $k );
			if ( $t ) {
				$tax[] = array( 'taxonomy' => $t, 'field' => 'slug', 'terms' => $v );
			}
		}
		if ( isset( $req['author'] ) ) {
			$who = get_users( array( 'nicename__in' => $req['author'], 'fields' => 'ID' ) );
			$who = $who ? array_map( 'intval', $who ) : array( 0 );
			// The visitor can only narrow what the settings allow.
			$who                = isset( $args['author__in'] ) ? array_values( array_intersect( $args['author__in'], $who ) ) : $who;
			$args['author__in'] = $who ? $who : array( 0 );
		}
		if ( isset( $req['month'] ) ) {
			$date[] = array( 'year' => (int) substr( $req['month'], 0, 4 ), 'month' => (int) substr( $req['month'], 5 ) );
		}
		if ( isset( $req['q'] ) ) {
			$words = trim( $words . ' ' . $req['q'] );
		}
		if ( isset( $req['order'] ) ) {
			$order = $req['order'];
			unset( $args['wbwbw_first'] );
		}

		$orders = array( 'date' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'date-asc' => array( 'date' => 'ASC', 'ID' => 'ASC' ), 'modified' => array( 'modified' => 'DESC', 'ID' => 'DESC' ), 'title' => array( 'title' => 'ASC', 'ID' => 'ASC' ), 'title-desc' => array( 'title' => 'DESC', 'ID' => 'DESC' ), 'comments' => array( 'comment_count' => 'DESC', 'date' => 'DESC', 'ID' => 'DESC' ), 'menu' => array( 'menu_order' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC' ), 'picked' => 'post__in', 'random' => 'rand' );
		$by     = 'field' === $order ? self::open_field( $g( 'order_key' ) ) : '';
		if ( $by ) {
			$meta['wbwbw_by'] = array( 'key' => $by, 'compare' => 'EXISTS', 'type' => 'yes' === $g( 'order_num' ) ? 'DECIMAL(20,4)' : 'CHAR' );
			$args['orderby']  = array( 'wbwbw_by' => 'asc' === $g( 'order_dir', 'desc' ) ? 'ASC' : 'DESC', 'ID' => 'DESC' );
		} else {
			$args['orderby'] = $orders[ $order ] ?? $orders['date'];
		}
		$args['post_type'] = $types;
		if ( null !== $in ) { // In WordPress, post__in wins over post__not_in.
			$in               = array_values( array_diff( $in, $out ) );
			$args['post__in'] = $in ? $in : array( 0 );
		} elseif ( $out ) {
			$args['post__not_in'] = array_values( array_unique( $out ) );
		}
		if ( '' !== $words ) {
			$args['s'] = $words;
		}
		if ( $date ) {
			$args['date_query'] = array( 'relation' => 'AND' ) + $date;
		}
		if ( $tax ) {
			$args['tax_query'] = array_merge( array( 'relation' => 'AND' ), $tax ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}
		if ( $meta ) {
			$args['meta_query'] = array( 'relation' => 'AND' ) + $meta; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}
		return apply_filters( 'wbwbw_query_args', $args, $s, $req );
	}

	/** Sticky posts before the others, on every page of the list in the right place. */
	public static function first( $orderby, $q ) {
		$ids = array_filter( array_map( 'absint', (array) $q->get( 'wbwbw_first' ) ) );
		global $wpdb;
		return $ids && $orderby ? "({$wpdb->posts}.ID IN (" . implode( ',', $ids ) . ')) DESC, ' . $orderby : $orderby;
	}

	public static function query( $args ) {
		add_filter( 'posts_orderby', array( __CLASS__, 'first' ), 10, 2 );
		$q = new WP_Query( $args );
		remove_filter( 'posts_orderby', array( __CLASS__, 'first' ), 10 );
		return $q;
	}

	/** The posts of a list: array of posts, number of all posts, number of pages, this page. */
	public static function posts( $s, $widget, $pages, $listen ) {
		$args  = self::args( $s, $listen ? self::request() : array() );
		$n     = $args['posts_per_page'];
		$skip  = isset( $s['offset'] ) ? max( 0, (int) $s['offset'] ) : 0;
		$page  = $pages ? self::page( $widget ) : 1;
		$limit = isset( $s['limit'] ) && $pages ? max( 0, (int) $s['limit'] ) : 0; // At most this many posts on all pages together.
		if ( 'yes' === ( $s['unique'] ?? '' ) && self::$seen ) {
			if ( isset( $args['post__in'] ) ) {
				$left             = array_values( array_diff( $args['post__in'], self::$seen ) );
				$args['post__in'] = $left ? $left : array( 0 );
			} else {
				$args['post__not_in'] = array_values( array_unique( array_merge( $args['post__not_in'] ?? array(), self::$seen ) ) );
			}
		}
		$args['no_found_rows'] = ! $pages && ! $listen && 'yes' !== ( $s['total'] ?? '' );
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
		if ( function_exists( 'update_post_author_caches' ) ) {
			update_post_author_caches( $q->posts );
		}
		self::$seen = array_merge( self::$seen, wp_list_pluck( $q->posts, 'ID' ) );
		$found      = $args['no_found_rows'] ? count( $q->posts ) : max( 0, $q->found_posts - $skip );
		$found      = $limit ? min( $limit, $found ) : $found;
		return array( $q->posts, $found, $pages ? (int) ceil( $found / $n ) : 1, $page );
	}

	/* ------------------------------------------------------------ numbers for the filters */

	/** The SQL of a query without running it. */
	private static function sql( $args ) {
		$stop = static function () {
			return array();
		};
		unset( $args['wbwbw_first'] );
		add_filter( 'posts_pre_query', $stop, 999 );
		$q = self::query( array( 'fields' => 'ids', 'nopaging' => true, 'no_found_rows' => true, 'orderby' => 'none', 'cache_results' => false ) + $args );
		remove_filter( 'posts_pre_query', $stop, 999 );
		return trim( preg_replace( '/^\s*SELECT\s+SQL_CALC_FOUND_ROWS/i', 'SELECT', $q->request ) );
	}

	/** Term id => number of posts, counted by the database. */
	public static function counts( $args, $taxonomy ) {
		global $wpdb;
		$sql = self::sql( $args );
		// phpcs:ignore WordPress.DB -- $sql was made by WP_Query.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT tt.term_id, COUNT(DISTINCT tr.object_id) AS n FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy = %s AND tr.object_id IN (", $taxonomy ) . $sql . ') GROUP BY tt.term_id' );
		$out  = array();
		foreach ( $rows as $r ) {
			$out[ (int) $r->term_id ] = (int) $r->n;
		}
		if ( $out && is_taxonomy_hierarchical( $taxonomy ) ) { // A parent also counts the posts of its children.
			foreach ( get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'fields' => 'ids' ) ) as $id ) {
				$kids = get_term_children( $id, $taxonomy );
				if ( ! $kids || ! array_intersect_key( $out, array_flip( $kids ) ) ) {
					continue;
				}
				$in = implode( ',', array_map( 'intval', array_merge( array( $id ), $kids ) ) );
				// phpcs:ignore WordPress.DB -- numbers only, and $sql was made by WP_Query.
				$new[ $id ] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT tr.object_id) FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy = %s AND tt.term_id IN ({$in}) AND tr.object_id IN (", $taxonomy ) . $sql . ')' );
			}
			$out = ( $new ?? array() ) + $out;
		}
		return $out;
	}

	/** Number of posts. */
	public static function total( $args ) {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE ID IN (" . self::sql( $args ) . ')' ); // phpcs:ignore WordPress.DB -- the inner query was made by WP_Query.
	}

	/** Authors of the found posts: list of nicename, name, number. */
	public static function authors( $args ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB -- the inner query was made by WP_Query.
		return $wpdb->get_results( "SELECT u.user_nicename AS slug, u.display_name AS name, COUNT(*) AS n FROM {$wpdb->posts} p INNER JOIN {$wpdb->users} u ON u.ID = p.post_author WHERE p.ID IN (" . self::sql( $args ) . ') GROUP BY u.ID ORDER BY u.display_name LIMIT 100' );
	}

	/** Months of the found posts, newest first: list of slug (2026-12), name, number. */
	public static function months( $args ) {
		global $wpdb, $wp_locale;
		// phpcs:ignore WordPress.DB -- the inner query was made by WP_Query.
		$rows = $wpdb->get_results( "SELECT YEAR(post_date) AS y, MONTH(post_date) AS m, COUNT(*) AS n FROM {$wpdb->posts} WHERE ID IN (" . self::sql( $args ) . ') GROUP BY y, m ORDER BY y DESC, m DESC LIMIT 240' );
		foreach ( $rows as $r ) {
			$r->slug = sprintf( '%04d-%02d', $r->y, $r->m );
			$r->name = $wp_locale->get_month( $r->m ) . ' ' . $r->y;
		}
		return $rows;
	}
}
