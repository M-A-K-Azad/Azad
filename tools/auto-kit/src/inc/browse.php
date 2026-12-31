<?php
/**
 * A searchable list of public entries: words, filters, ranges, order, pages, grid and list view. Works without JavaScript.
 *
 * WBWQQ_Plugin::browse() returns: type, choices (field keys), ranges (field keys), sorts (key => label),
 * noun (callable: number => text), card (callable: id, heading level => HTML), search (placeholder), fixed (field keys for shortcode options).
 * Optional: where (meta query), only (ids), exact (callable: words => ids that match exactly), form (more HTML in the search form), keep (more parts of the address).
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Browse {

	private static $live  = 0;
	private static $count = 0;

	/** Filled values of a field: value => label. */
	public static function values( $type, $key ) {
		$f    = WBWQQ_Records::type( $type )['fields'][ $key ];
		$used = WBWQQ_Records::used( $type, $key );
		$out  = array();
		if ( ! empty( $f['options'] ) ) {
			foreach ( $f['options'] as $v => $label ) {
				if ( in_array( (string) $v, $used, true ) ) {
					$out[ $v ] = $label;
				}
			}
			return $out;
		}
		foreach ( $used as $v ) {
			$out[ $v ] = WBWQQ_Kit::show( $f, $v );
		}
		'year' === $f['type'] ? krsort( $out ) : natcasesort( $out );
		return $out;
	}

	public static function query( $b, $q ) {
		if ( isset( $b['exact'] ) && '' !== $q['s'] ) {
			$ids = call_user_func( $b['exact'], $q['s'] );
			if ( $ids ) {
				$b['only'] = isset( $b['only'] ) ? array_values( array_intersect( $b['only'], $ids ) ) : $ids;
				$q['s']    = '';
			}
		}
		$meta = isset( $b['where'] ) ? $b['where'] : array();
		foreach ( $q['is'] as $key => $v ) {
			$meta[] = array( 'key' => '_wbwqq_' . $key, 'value' => $v );
		}
		foreach ( $q['range'] as $key => $r ) {
			foreach ( array( '>=', '<=' ) as $i => $op ) {
				if ( null !== $r[ $i ] ) {
					$meta[] = array( 'key' => '_wbwqq_' . $key, 'value' => $r[ $i ], 'type' => 'DECIMAL(20,4)', 'compare' => $op );
				}
			}
		}
		$args = array(
			'post_type'        => $b['type'],
			'post_status'      => 'publish',
			'posts_per_page'   => $q['per_page'],
			'paged'            => $q['page'],
			's'                => $q['s'],
			'wbwqq_deep'       => 1,
			'suppress_filters' => false,
		);
		if ( isset( $b['only'] ) ) {
			$args['post__in'] = $b['only'] ? $b['only'] : array( 0 );
		}
		$order = array( 'date' => 'DESC', 'ID' => 'DESC' );
		$parts = explode( '_', $q['sort'] );
		$down  = 'desc' === end( $parts );
		if ( 'name' === $q['sort'] ) {
			$order = array( 'title' => 'ASC' );
		} elseif ( 'featured' === $q['sort'] ) {
			$meta[] = array( 'relation' => 'OR', 'wbwqq_star' => array( 'key' => '_wbwqq_featured', 'type' => 'NUMERIC', 'compare' => 'EXISTS' ), array( 'key' => '_wbwqq_featured', 'compare' => 'NOT EXISTS' ) );
			$order  = array( 'wbwqq_star' => 'DESC' ) + $order;
		} elseif ( count( $parts ) > 1 && in_array( end( $parts ), array( 'asc', 'desc' ), true ) ) {
			$key    = substr( $q['sort'], 0, strrpos( $q['sort'], '_' ) );
			$meta[] = array( 'relation' => 'OR', 'wbwqq_by' => array( 'key' => '_wbwqq_' . $key, 'type' => 'DECIMAL(20,4)', 'compare' => 'EXISTS' ), array( 'key' => '_wbwqq_' . $key, 'compare' => 'NOT EXISTS' ) );
			$order  = array( 'wbwqq_by' => $down ? 'DESC' : 'ASC' ) + $order;
		}
		$args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery
		$args['orderby']    = $order;
		$filter             = static function ( $sql, $query ) use ( $q ) {
			return $query->get( 'wbwqq_deep' ) && '' !== $q['s'] ? WBWQQ_Records::search_sql( $q['s'] ) : $sql;
		};
		add_filter( 'posts_search', $filter, 20, 2 );
		$found = new WP_Query( $args );
		remove_filter( 'posts_search', $filter, 20 );
		return $found;
	}

	public static function render( $a, $title ) {
		$b    = WBWQQ_Plugin::browse();
		$t    = WBWQQ_Records::type( $b['type'] );
		$form = WBWQQ_Kit::yes( isset( $a['search'] ) ? $a['search'] : '', WBWQQ_Kit::opt( 'search' ) );
		$live = $form && ! self::$live++;
		$n    = ++self::$count;
		$num  = static function ( $key, $max, $usual ) use ( $a ) {
			return isset( $a[ $key ] ) && ctype_digit( (string) $a[ $key ] ) && $a[ $key ] > 0 ? min( $max, (int) $a[ $key ] ) : max( 1, (int) $usual );
		};
		$cols  = $num( 'columns', 4, WBWQQ_Kit::opt( 'columns' ) );
		$usual = isset( $a['sort'], $b['sorts'][ $a['sort'] ] ) ? $a['sort'] : WBWQQ_Kit::opt( 'sort' );
		$usual = isset( $b['sorts'][ $usual ] ) ? $usual : key( $b['sorts'] );
		$q     = array( 'is' => array(), 'range' => array(), 's' => '', 'sort' => $usual, 'page' => 1, 'per_page' => $num( 'per_page', 100, WBWQQ_Kit::opt( 'per_page' ) ) );
		$fixed = array();
		foreach ( $b['fixed'] as $key ) {
			$v = isset( $a[ $key ] ) ? trim( (string) $a[ $key ] ) : '';
			if ( '' !== $v ) {
				$f = $t['fields'][ $key ];
				$v = 'check' === $f['type'] ? ( WBWQQ_Kit::yes( $v ) ? '1' : '' ) : WBWQQ_Kit::clean( $f, $v );
				if ( ! is_wp_error( $v ) && '' !== $v ) {
					$fixed[ $key ] = $v;
				}
			}
		}
		$q['is'] = $fixed;
		$used    = false;
		$keep    = array();
		if ( $live ) {
			$q['s'] = mb_substr( WBWQQ_Kit::get( 'wbwqq_s' ), 0, 100 );
			$keep   = '' === $q['s'] ? array() : array( 'wbwqq_s' => $q['s'] );
			foreach ( $b['choices'] as $key ) {
				$v = WBWQQ_Kit::get( 'wbwqq_' . $key );
				if ( '' !== $v && ! isset( $fixed[ $key ] ) ) {
					$q['is'][ $key ]         = $v;
					$keep[ 'wbwqq_' . $key ] = $v;
				}
			}
			foreach ( $b['ranges'] as $key ) {
				$r = array( WBWQQ_Kit::number( WBWQQ_Kit::get( 'wbwqq_' . $key . '_from' ) ), WBWQQ_Kit::number( WBWQQ_Kit::get( 'wbwqq_' . $key . '_to' ) ) );
				if ( null !== $r[0] && null !== $r[1] && $r[0] > $r[1] ) {
					$r = array( $r[1], $r[0] );
				}
				foreach ( array( '_from', '_to' ) as $i => $end ) {
					if ( null !== $r[ $i ] ) {
						$keep[ 'wbwqq_' . $key . $end ] = $r[ $i ];
					}
				}
				$q['range'][ $key ] = $r;
			}
			$keep += isset( $b['keep'] ) ? $b['keep'] : array();
			$used  = (bool) $keep;
			$sort = WBWQQ_Kit::get( 'wbwqq_sort' );
			if ( isset( $b['sorts'][ $sort ] ) && $sort !== $usual ) {
				$q['sort']          = $sort;
				$keep['wbwqq_sort'] = $sort;
			}
			$q['page'] = max( 1, min( 100000, (int) WBWQQ_Kit::get( 'wbwqq_page' ) ) );
		}
		$view = WBWQQ_Kit::get( 'wbwqq_view' );
		$view = $live && in_array( $view, array( 'grid', 'list' ), true ) ? $view : ( isset( $a['view'] ) && in_array( $a['view'], array( 'grid', 'list' ), true ) ? $a['view'] : WBWQQ_Kit::opt( 'view' ) );
		$found = self::query( $b, $q );
		if ( ! $found->posts && $q['page'] > 1 ) {
			$q['page'] = 1;
			$found     = self::query( $b, $q );
		}
		$total = (int) $found->found_posts;
		$base  = WBWQQ_Kit::address();
		$out   = WBWQQ_Kit::open( 'wbwqq-browse' ) . $title;
		if ( $form ) {
			$out .= self::form( $n, $b, $t, $q, $fixed, $usual, $base, $view );
			$url  = add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $keep ) ), $base );
			$out .= '<div class="wbwqq-bar" id="wbwqq-list-' . $n . '"><p class="wbwqq-count" role="status">' . esc_html( call_user_func( $b['noun'], $total ) ) . ( $used ? ' <a href="' . esc_url( $base ) . '#wbwqq-list-' . $n . '">' . esc_html__( 'Clear search', 'wbw-qq-slug' ) . '</a>' : '' ) . '</p>';
			if ( $live ) {
				$out .= '<p class="wbwqq-views" role="group" aria-label="' . esc_attr__( 'View', 'wbw-qq-slug' ) . '">';
				foreach ( array( 'grid' => __( 'Grid', 'wbw-qq-slug' ), 'list' => __( 'List', 'wbw-qq-slug' ) ) as $v => $label ) {
					$out .= '<a href="' . esc_url( add_query_arg( 'wbwqq_view', $v, $url ) ) . '#wbwqq-list-' . $n . '"' . ( $view === $v ? ' aria-current="true"' : '' ) . '>' . esc_html( $label ) . '</a>';
				}
				$out .= '</p>';
			}
			$out .= '</div>';
		}
		if ( ! $total ) {
			return $out . '<p class="wbwqq-none">' . esc_html( $used ? __( 'Nothing matches your search. Try fewer words or remove a filter.', 'wbw-qq-slug' ) : __( 'Nothing has been added yet.', 'wbw-qq-slug' ) ) . '</p>' . WBWQQ_Kit::close();
		}
		update_post_thumbnail_cache( $found );
		$out .= '<ul class="wbwqq-cards wbwqq-c' . (int) $cols . ( 'list' === $view ? ' is-list' : '' ) . '" role="list">';
		foreach ( $found->posts as $p ) {
			$out .= '<li class="wbwqq-card">' . call_user_func( $b['card'], $p->ID, $title ? 3 : 2 ) . '</li>';
		}
		$out .= '</ul>';
		if ( $live && $found->max_num_pages > 1 ) {
			if ( WBWQQ_Kit::opt( 'view' ) !== $view ) {
				$url = add_query_arg( 'wbwqq_view', $view, $url );
			}
			$links = paginate_links( array( 'base' => str_replace( '%', '%%', $url ) . ( strpos( $url, '?' ) ? '&' : '?' ) . 'wbwqq_page=%#%', 'format' => '', 'add_args' => false, 'add_fragment' => '#wbwqq-list-' . $n, 'current' => $q['page'], 'total' => $found->max_num_pages, 'prev_text' => __( 'Previous', 'wbw-qq-slug' ), 'next_text' => __( 'Next', 'wbw-qq-slug' ) ) );
			$out  .= '<nav class="wbwqq-pages" aria-label="' . esc_attr__( 'Pages', 'wbw-qq-slug' ) . '">' . str_replace( '%%', '%', (string) $links ) . '</nav>';
		}
		return $out . WBWQQ_Kit::close();
	}

	private static function form( $n, $b, $t, $q, $fixed, $usual, $base, $view ) {
		$id  = 'wbwqq-b' . $n . '-';
		$box = static function ( $key, $label, $control, $class = '' ) use ( $id ) {
			return '<div class="wbwqq-f ' . $class . '"><label for="' . esc_attr( $id . $key ) . '">' . esc_html( $label ) . '</label>' . $control . '</div>';
		};
		$opt = static function ( $list, $now, $first = null ) {
			$out = null === $first ? '' : '<option value="">' . esc_html( $first ) . '</option>';
			foreach ( $list as $v => $label ) {
				$out .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $now, (string) $v, false ) . '>' . esc_html( $label ) . '</option>';
			}
			return $out;
		};
		$out  = '<form class="wbwqq-search" method="get" role="search" action="' . esc_url( $base ) . '#wbwqq-list-' . $n . '" data-wbwqq-search>' . WBWQQ_Kit::query_fields( $base );
		if ( WBWQQ_Kit::get( 'wbwqq_view' ) ) {
			$out .= '<input type="hidden" name="wbwqq_view" value="' . esc_attr( $view ) . '">';
		}
		$out .= $box( 's', __( 'Search', 'wbw-qq-slug' ), '<input type="search" id="' . esc_attr( $id . 's' ) . '" name="wbwqq_s" value="' . esc_attr( $q['s'] ) . '" maxlength="100" placeholder="' . esc_attr( $b['search'] ) . '">', 'wbwqq-wide' );
		$out .= isset( $b['form'] ) ? $b['form'] : '';
		$open = false;
		$more = '';
		$i    = 0;
		$show = WBWQQ_Kit::opt( 'filters' );
		foreach ( $b['choices'] as $key ) {
			if ( isset( $fixed[ $key ] ) || ( is_array( $show ) && ! in_array( $key, $show, true ) ) ) {
				continue;
			}
			$list = self::values( $b['type'], $key );
			$now  = isset( $q['is'][ $key ] ) ? $q['is'][ $key ] : '';
			if ( count( $list ) < 2 && '' === $now ) {
				continue;
			}
			$label = $t['fields'][ $key ]['label'];
			$html  = $box( $key, $label, '<select id="' . esc_attr( $id . $key ) . '" name="wbwqq_' . esc_attr( $key ) . '">' . $opt( $list, $now, __( 'All', 'wbw-qq-slug' ) ) . '</select>' );
			if ( ++$i > 3 ) {
				$more .= $html;
				$open  = $open || '' !== $now;
			} else {
				$out .= $html;
			}
		}
		foreach ( $b['ranges'] as $key ) {
			if ( is_array( $show ) && ! in_array( $key, $show, true ) ) {
				continue;
			}
			$f     = $t['fields'][ $key ];
			$unit  = 'money' === $f['type'] ? WBWQQ_Kit::opt( 'currency' ) : ( empty( $f['unit'] ) ? '' : $f['unit'] );
			$label = $f['label'] . ( $unit ? ' (' . $unit . ')' : '' );
			$more .= '<fieldset class="wbwqq-f wbwqq-range"><legend>' . esc_html( $label ) . '</legend><div>';
			foreach ( array( 'from' => __( 'From', 'wbw-qq-slug' ), 'to' => __( 'To', 'wbw-qq-slug' ) ) as $end => $word ) {
				$v     = isset( $q['range'][ $key ] ) ? $q['range'][ $key ][ 'from' === $end ? 0 : 1 ] : null;
				$open  = $open || null !== $v;
				$more .= '<input type="text" inputmode="numeric" name="wbwqq_' . esc_attr( $key . '_' . $end ) . '" aria-label="' . esc_attr( $f['label'] . ': ' . $word ) . '" placeholder="' . esc_attr( $word ) . '" value="' . esc_attr( null === $v ? '' : $v ) . '" maxlength="12">';
			}
			$more .= '</div></fieldset>';
		}
		$out .= $box( 'sort', __( 'Sort by', 'wbw-qq-slug' ), '<select id="' . esc_attr( $id . 'sort' ) . '" name="wbwqq_sort" data-usual="' . esc_attr( $usual ) . '">' . $opt( $b['sorts'], $q['sort'] ) . '</select>' );
		if ( $more ) {
			$out .= '<details class="wbwqq-wide"' . ( $open ? ' open' : '' ) . '><summary>' . esc_html__( 'More filters', 'wbw-qq-slug' ) . '</summary><div class="wbwqq-more">' . $more . '</div></details>';
		}
		return $out . '<div class="wbwqq-f wbwqq-wide wbwqq-go"><button type="submit" class="wbwqq-btn">' . esc_html__( 'Search', 'wbw-qq-slug' ) . '</button></div></form>';
	}

	/** Settings that every list needs. */
	public static function setting_fields( $filters, $sorts, $title ) {
		return array(
			'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => $title, 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
			'search'   => array( 'type' => 'check', 'label' => __( 'Search', 'wbw-qq-slug' ), 'text' => __( 'Show the search box and the filters', 'wbw-qq-slug' ), 'default' => 1 ),
			'filters'  => array( 'type' => 'checks', 'label' => __( 'Filters', 'wbw-qq-slug' ), 'options' => $filters, 'default' => array_keys( $filters ), 'help' => __( 'A filter appears when there is more than one choice.', 'wbw-qq-slug' ) ),
			'sort'     => array( 'type' => 'choice', 'label' => __( 'Order', 'wbw-qq-slug' ), 'options' => $sorts, 'default' => key( $sorts ) ),
			'view'     => array( 'type' => 'choice', 'label' => __( 'View', 'wbw-qq-slug' ), 'options' => array( 'grid' => __( 'Grid', 'wbw-qq-slug' ), 'list' => __( 'List', 'wbw-qq-slug' ) ), 'default' => 'grid' ),
			'per_page' => array( 'type' => 'whole', 'label' => __( 'Entries per page', 'wbw-qq-slug' ), 'default' => 12, 'min' => 1, 'max' => 100 ),
			'columns'  => array( 'type' => 'choice', 'label' => __( 'Columns on a wide screen', 'wbw-qq-slug' ), 'options' => array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' ), 'default' => '3' ),
		);
	}
}
