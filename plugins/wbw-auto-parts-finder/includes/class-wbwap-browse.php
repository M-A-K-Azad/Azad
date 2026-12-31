<?php
/**
 * A searchable list of public entries: words, filters, ranges, order, pages, grid and list view. Works without JavaScript.
 *
 * WBWAP_Plugin::browse() returns: type, choices (field keys), ranges (field keys), sorts (key => label),
 * noun (callable: number => text), card (callable: id, heading level => HTML), search (placeholder), fixed (field keys for shortcode options).
 * Optional: where (meta query), only (ids), exact (callable: words => ids that match exactly), form (more HTML in the search form), keep (more parts of the address).
 *
 * @package WBWAP
 */

defined( 'ABSPATH' ) || exit;

class WBWAP_Browse {

	private static $live  = 0;
	private static $count = 0;

	/** Filled values of a field: value => label. */
	public static function values( $type, $key ) {
		$f    = WBWAP_Records::type( $type )['fields'][ $key ];
		$used = WBWAP_Records::used( $type, $key );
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
			$out[ $v ] = WBWAP_Kit::show( $f, $v );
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
			$meta[] = array( 'key' => '_wbwap_' . $key, 'value' => $v );
		}
		foreach ( $q['range'] as $key => $r ) {
			foreach ( array( '>=', '<=' ) as $i => $op ) {
				if ( null !== $r[ $i ] ) {
					$meta[] = array( 'key' => '_wbwap_' . $key, 'value' => $r[ $i ], 'type' => 'DECIMAL(20,4)', 'compare' => $op );
				}
			}
		}
		$args = array(
			'post_type'        => $b['type'],
			'post_status'      => 'publish',
			'posts_per_page'   => $q['per_page'],
			'paged'            => $q['page'],
			's'                => $q['s'],
			'wbwap_deep'       => 1,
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
			$meta[] = array( 'relation' => 'OR', 'wbwap_star' => array( 'key' => '_wbwap_featured', 'type' => 'NUMERIC', 'compare' => 'EXISTS' ), array( 'key' => '_wbwap_featured', 'compare' => 'NOT EXISTS' ) );
			$order  = array( 'wbwap_star' => 'DESC' ) + $order;
		} elseif ( count( $parts ) > 1 && in_array( end( $parts ), array( 'asc', 'desc' ), true ) ) {
			$key    = substr( $q['sort'], 0, strrpos( $q['sort'], '_' ) );
			$meta[] = array( 'relation' => 'OR', 'wbwap_by' => array( 'key' => '_wbwap_' . $key, 'type' => 'DECIMAL(20,4)', 'compare' => 'EXISTS' ), array( 'key' => '_wbwap_' . $key, 'compare' => 'NOT EXISTS' ) );
			$order  = array( 'wbwap_by' => $down ? 'DESC' : 'ASC' ) + $order;
		}
		$args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery
		$args['orderby']    = $order;
		$filter             = static function ( $sql, $query ) use ( $q ) {
			return $query->get( 'wbwap_deep' ) && '' !== $q['s'] ? WBWAP_Records::search_sql( $q['s'] ) : $sql;
		};
		add_filter( 'posts_search', $filter, 20, 2 );
		$found = new WP_Query( $args );
		remove_filter( 'posts_search', $filter, 20 );
		return $found;
	}

	public static function render( $a, $title ) {
		$b    = WBWAP_Plugin::browse();
		$t    = WBWAP_Records::type( $b['type'] );
		$form = WBWAP_Kit::yes( isset( $a['search'] ) ? $a['search'] : '', WBWAP_Kit::opt( 'search' ) );
		$live = $form && ! self::$live++;
		$n    = ++self::$count;
		$num  = static function ( $key, $max, $usual ) use ( $a ) {
			return isset( $a[ $key ] ) && ctype_digit( (string) $a[ $key ] ) && $a[ $key ] > 0 ? min( $max, (int) $a[ $key ] ) : max( 1, (int) $usual );
		};
		$cols  = $num( 'columns', 4, WBWAP_Kit::opt( 'columns' ) );
		$usual = isset( $a['sort'], $b['sorts'][ $a['sort'] ] ) ? $a['sort'] : WBWAP_Kit::opt( 'sort' );
		$usual = isset( $b['sorts'][ $usual ] ) ? $usual : key( $b['sorts'] );
		$q     = array( 'is' => array(), 'range' => array(), 's' => '', 'sort' => $usual, 'page' => 1, 'per_page' => $num( 'per_page', 100, WBWAP_Kit::opt( 'per_page' ) ) );
		$fixed = array();
		foreach ( $b['fixed'] as $key ) {
			$v = isset( $a[ $key ] ) ? trim( (string) $a[ $key ] ) : '';
			if ( '' !== $v ) {
				$f = $t['fields'][ $key ];
				$v = 'check' === $f['type'] ? ( WBWAP_Kit::yes( $v ) ? '1' : '' ) : WBWAP_Kit::clean( $f, $v );
				if ( ! is_wp_error( $v ) && '' !== $v ) {
					$fixed[ $key ] = $v;
				}
			}
		}
		$q['is'] = $fixed;
		$used    = false;
		$keep    = array();
		if ( $live ) {
			$q['s'] = mb_substr( WBWAP_Kit::get( 'wbwap_s' ), 0, 100 );
			$keep   = '' === $q['s'] ? array() : array( 'wbwap_s' => $q['s'] );
			foreach ( $b['choices'] as $key ) {
				$v = WBWAP_Kit::get( 'wbwap_' . $key );
				if ( '' !== $v && ! isset( $fixed[ $key ] ) ) {
					$q['is'][ $key ]         = $v;
					$keep[ 'wbwap_' . $key ] = $v;
				}
			}
			foreach ( $b['ranges'] as $key ) {
				$r = array( WBWAP_Kit::number( WBWAP_Kit::get( 'wbwap_' . $key . '_from' ) ), WBWAP_Kit::number( WBWAP_Kit::get( 'wbwap_' . $key . '_to' ) ) );
				if ( null !== $r[0] && null !== $r[1] && $r[0] > $r[1] ) {
					$r = array( $r[1], $r[0] );
				}
				foreach ( array( '_from', '_to' ) as $i => $end ) {
					if ( null !== $r[ $i ] ) {
						$keep[ 'wbwap_' . $key . $end ] = $r[ $i ];
					}
				}
				$q['range'][ $key ] = $r;
			}
			$keep += isset( $b['keep'] ) ? $b['keep'] : array();
			$used  = (bool) $keep;
			$sort = WBWAP_Kit::get( 'wbwap_sort' );
			if ( isset( $b['sorts'][ $sort ] ) && $sort !== $usual ) {
				$q['sort']          = $sort;
				$keep['wbwap_sort'] = $sort;
			}
			$q['page'] = max( 1, min( 100000, (int) WBWAP_Kit::get( 'wbwap_page' ) ) );
		}
		$view = WBWAP_Kit::get( 'wbwap_view' );
		$view = $live && in_array( $view, array( 'grid', 'list' ), true ) ? $view : ( isset( $a['view'] ) && in_array( $a['view'], array( 'grid', 'list' ), true ) ? $a['view'] : WBWAP_Kit::opt( 'view' ) );
		$found = self::query( $b, $q );
		if ( ! $found->posts && $q['page'] > 1 ) {
			$q['page'] = 1;
			$found     = self::query( $b, $q );
		}
		$total = (int) $found->found_posts;
		$base  = WBWAP_Kit::address();
		$out   = WBWAP_Kit::open( 'wbwap-browse' ) . $title;
		if ( $form ) {
			$out .= self::form( $n, $b, $t, $q, $fixed, $usual, $base, $view );
			$url  = add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $keep ) ), $base );
			$out .= '<div class="wbwap-bar" id="wbwap-list-' . $n . '"><p class="wbwap-count" role="status">' . esc_html( call_user_func( $b['noun'], $total ) ) . ( $used ? ' <a href="' . esc_url( $base ) . '#wbwap-list-' . $n . '">' . esc_html__( 'Clear search', 'wbw-auto-parts-finder' ) . '</a>' : '' ) . '</p>';
			if ( $live ) {
				$out .= '<p class="wbwap-views" role="group" aria-label="' . esc_attr__( 'View', 'wbw-auto-parts-finder' ) . '">';
				foreach ( array( 'grid' => __( 'Grid', 'wbw-auto-parts-finder' ), 'list' => __( 'List', 'wbw-auto-parts-finder' ) ) as $v => $label ) {
					$out .= '<a href="' . esc_url( add_query_arg( 'wbwap_view', $v, $url ) ) . '#wbwap-list-' . $n . '"' . ( $view === $v ? ' aria-current="true"' : '' ) . '>' . esc_html( $label ) . '</a>';
				}
				$out .= '</p>';
			}
			$out .= '</div>';
		}
		if ( ! $total ) {
			return $out . '<p class="wbwap-none">' . esc_html( $used ? __( 'Nothing matches your search. Try fewer words or remove a filter.', 'wbw-auto-parts-finder' ) : __( 'Nothing has been added yet.', 'wbw-auto-parts-finder' ) ) . '</p>' . WBWAP_Kit::close();
		}
		update_post_thumbnail_cache( $found );
		$out .= '<ul class="wbwap-cards wbwap-c' . (int) $cols . ( 'list' === $view ? ' is-list' : '' ) . '" role="list">';
		foreach ( $found->posts as $p ) {
			$out .= '<li class="wbwap-card">' . call_user_func( $b['card'], $p->ID, $title ? 3 : 2 ) . '</li>';
		}
		$out .= '</ul>';
		if ( $live && $found->max_num_pages > 1 ) {
			if ( WBWAP_Kit::opt( 'view' ) !== $view ) {
				$url = add_query_arg( 'wbwap_view', $view, $url );
			}
			$links = paginate_links( array( 'base' => str_replace( '%', '%%', $url ) . ( strpos( $url, '?' ) ? '&' : '?' ) . 'wbwap_page=%#%', 'format' => '', 'add_args' => false, 'add_fragment' => '#wbwap-list-' . $n, 'current' => $q['page'], 'total' => $found->max_num_pages, 'prev_text' => __( 'Previous', 'wbw-auto-parts-finder' ), 'next_text' => __( 'Next', 'wbw-auto-parts-finder' ) ) );
			$out  .= '<nav class="wbwap-pages" aria-label="' . esc_attr__( 'Pages', 'wbw-auto-parts-finder' ) . '">' . str_replace( '%%', '%', (string) $links ) . '</nav>';
		}
		return $out . WBWAP_Kit::close();
	}

	private static function form( $n, $b, $t, $q, $fixed, $usual, $base, $view ) {
		$id  = 'wbwap-b' . $n . '-';
		$box = static function ( $key, $label, $control, $class = '' ) use ( $id ) {
			return '<div class="wbwap-f ' . $class . '"><label for="' . esc_attr( $id . $key ) . '">' . esc_html( $label ) . '</label>' . $control . '</div>';
		};
		$opt = static function ( $list, $now, $first = null ) {
			$out = null === $first ? '' : '<option value="">' . esc_html( $first ) . '</option>';
			foreach ( $list as $v => $label ) {
				$out .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $now, (string) $v, false ) . '>' . esc_html( $label ) . '</option>';
			}
			return $out;
		};
		$out  = '<form class="wbwap-search" method="get" role="search" action="' . esc_url( $base ) . '#wbwap-list-' . $n . '" data-wbwap-search>' . WBWAP_Kit::query_fields( $base );
		if ( WBWAP_Kit::get( 'wbwap_view' ) ) {
			$out .= '<input type="hidden" name="wbwap_view" value="' . esc_attr( $view ) . '">';
		}
		$out .= $box( 's', __( 'Search', 'wbw-auto-parts-finder' ), '<input type="search" id="' . esc_attr( $id . 's' ) . '" name="wbwap_s" value="' . esc_attr( $q['s'] ) . '" maxlength="100" placeholder="' . esc_attr( $b['search'] ) . '">', 'wbwap-wide' );
		$out .= isset( $b['form'] ) ? $b['form'] : '';
		$open = false;
		$more = '';
		$i    = 0;
		$show = WBWAP_Kit::opt( 'filters' );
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
			$html  = $box( $key, $label, '<select id="' . esc_attr( $id . $key ) . '" name="wbwap_' . esc_attr( $key ) . '">' . $opt( $list, $now, __( 'All', 'wbw-auto-parts-finder' ) ) . '</select>' );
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
			$unit  = 'money' === $f['type'] ? WBWAP_Kit::opt( 'currency' ) : ( empty( $f['unit'] ) ? '' : $f['unit'] );
			$label = $f['label'] . ( $unit ? ' (' . $unit . ')' : '' );
			$more .= '<fieldset class="wbwap-f wbwap-range"><legend>' . esc_html( $label ) . '</legend><div>';
			foreach ( array( 'from' => __( 'From', 'wbw-auto-parts-finder' ), 'to' => __( 'To', 'wbw-auto-parts-finder' ) ) as $end => $word ) {
				$v     = isset( $q['range'][ $key ] ) ? $q['range'][ $key ][ 'from' === $end ? 0 : 1 ] : null;
				$open  = $open || null !== $v;
				$more .= '<input type="text" inputmode="numeric" name="wbwap_' . esc_attr( $key . '_' . $end ) . '" aria-label="' . esc_attr( $f['label'] . ': ' . $word ) . '" placeholder="' . esc_attr( $word ) . '" value="' . esc_attr( null === $v ? '' : $v ) . '" maxlength="12">';
			}
			$more .= '</div></fieldset>';
		}
		$out .= $box( 'sort', __( 'Sort by', 'wbw-auto-parts-finder' ), '<select id="' . esc_attr( $id . 'sort' ) . '" name="wbwap_sort" data-usual="' . esc_attr( $usual ) . '">' . $opt( $b['sorts'], $q['sort'] ) . '</select>' );
		if ( $more ) {
			$out .= '<details class="wbwap-wide"' . ( $open ? ' open' : '' ) . '><summary>' . esc_html__( 'More filters', 'wbw-auto-parts-finder' ) . '</summary><div class="wbwap-more">' . $more . '</div></details>';
		}
		return $out . '<div class="wbwap-f wbwap-wide wbwap-go"><button type="submit" class="wbwap-btn">' . esc_html__( 'Search', 'wbw-auto-parts-finder' ) . '</button></div></form>';
	}

	/** Settings that every list needs. */
	public static function setting_fields( $filters, $sorts, $title ) {
		return array(
			'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-auto-parts-finder' ), 'default' => $title, 'help' => __( 'Leave empty to hide it.', 'wbw-auto-parts-finder' ) ),
			'search'   => array( 'type' => 'check', 'label' => __( 'Search', 'wbw-auto-parts-finder' ), 'text' => __( 'Show the search box and the filters', 'wbw-auto-parts-finder' ), 'default' => 1 ),
			'filters'  => array( 'type' => 'checks', 'label' => __( 'Filters', 'wbw-auto-parts-finder' ), 'options' => $filters, 'default' => array_keys( $filters ), 'help' => __( 'A filter appears when there is more than one choice.', 'wbw-auto-parts-finder' ) ),
			'sort'     => array( 'type' => 'choice', 'label' => __( 'Order', 'wbw-auto-parts-finder' ), 'options' => $sorts, 'default' => key( $sorts ) ),
			'view'     => array( 'type' => 'choice', 'label' => __( 'View', 'wbw-auto-parts-finder' ), 'options' => array( 'grid' => __( 'Grid', 'wbw-auto-parts-finder' ), 'list' => __( 'List', 'wbw-auto-parts-finder' ) ), 'default' => 'grid' ),
			'per_page' => array( 'type' => 'whole', 'label' => __( 'Entries per page', 'wbw-auto-parts-finder' ), 'default' => 12, 'min' => 1, 'max' => 100 ),
			'columns'  => array( 'type' => 'choice', 'label' => __( 'Columns on a wide screen', 'wbw-auto-parts-finder' ), 'options' => array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' ), 'default' => '3' ),
		);
	}
}
