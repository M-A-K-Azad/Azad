<?php
/**
 * A searchable list of public entries: words, filters, ranges, order, pages, grid and list view. Works without JavaScript.
 *
 * WBWRB_Plugin::browse() returns: type, choices (field keys), ranges (field keys), sorts (key => label),
 * noun (callable: number => text), card (callable: id, heading level => HTML), search (placeholder), fixed (field keys for shortcode options).
 * Optional: where (meta query), only (ids), exact (callable: words => ids that match exactly), form (more HTML in the search form), keep (more parts of the address).
 *
 * @package WBWRB
 */

defined( 'ABSPATH' ) || exit;

class WBWRB_Browse {

	private static $live  = 0;
	private static $count = 0;

	/** Filled values of a field: value => label. */
	public static function values( $type, $key ) {
		$f    = WBWRB_Records::type( $type )['fields'][ $key ];
		$used = WBWRB_Records::used( $type, $key );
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
			$out[ $v ] = WBWRB_Kit::show( $f, $v );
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
			$meta[] = array( 'key' => '_wbwrb_' . $key, 'value' => $v );
		}
		foreach ( $q['range'] as $key => $r ) {
			foreach ( array( '>=', '<=' ) as $i => $op ) {
				if ( null !== $r[ $i ] ) {
					$meta[] = array( 'key' => '_wbwrb_' . $key, 'value' => $r[ $i ], 'type' => 'DECIMAL(20,4)', 'compare' => $op );
				}
			}
		}
		$args = array(
			'post_type'        => $b['type'],
			'post_status'      => 'publish',
			'posts_per_page'   => $q['per_page'],
			'paged'            => $q['page'],
			's'                => $q['s'],
			'wbwrb_deep'       => 1,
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
			$meta[] = array( 'relation' => 'OR', 'wbwrb_star' => array( 'key' => '_wbwrb_featured', 'type' => 'NUMERIC', 'compare' => 'EXISTS' ), array( 'key' => '_wbwrb_featured', 'compare' => 'NOT EXISTS' ) );
			$order  = array( 'wbwrb_star' => 'DESC' ) + $order;
		} elseif ( count( $parts ) > 1 && in_array( end( $parts ), array( 'asc', 'desc' ), true ) ) {
			$key    = substr( $q['sort'], 0, strrpos( $q['sort'], '_' ) );
			$meta[] = array( 'relation' => 'OR', 'wbwrb_by' => array( 'key' => '_wbwrb_' . $key, 'type' => 'DECIMAL(20,4)', 'compare' => 'EXISTS' ), array( 'key' => '_wbwrb_' . $key, 'compare' => 'NOT EXISTS' ) );
			$order  = array( 'wbwrb_by' => $down ? 'DESC' : 'ASC' ) + $order;
		}
		$args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery
		$args['orderby']    = $order;
		$filter             = static function ( $sql, $query ) use ( $q ) {
			return $query->get( 'wbwrb_deep' ) && '' !== $q['s'] ? WBWRB_Records::search_sql( $q['s'] ) : $sql;
		};
		add_filter( 'posts_search', $filter, 20, 2 );
		$found = new WP_Query( $args );
		remove_filter( 'posts_search', $filter, 20 );
		return $found;
	}

	public static function render( $a, $title ) {
		$b    = WBWRB_Plugin::browse();
		$t    = WBWRB_Records::type( $b['type'] );
		$form = WBWRB_Kit::yes( isset( $a['search'] ) ? $a['search'] : '', WBWRB_Kit::opt( 'search' ) );
		$live = $form && ! self::$live++;
		$n    = ++self::$count;
		$num  = static function ( $key, $max, $usual ) use ( $a ) {
			return isset( $a[ $key ] ) && ctype_digit( (string) $a[ $key ] ) && $a[ $key ] > 0 ? min( $max, (int) $a[ $key ] ) : max( 1, (int) $usual );
		};
		$cols  = $num( 'columns', 4, WBWRB_Kit::opt( 'columns' ) );
		$usual = isset( $a['sort'], $b['sorts'][ $a['sort'] ] ) ? $a['sort'] : WBWRB_Kit::opt( 'sort' );
		$usual = isset( $b['sorts'][ $usual ] ) ? $usual : key( $b['sorts'] );
		$q     = array( 'is' => array(), 'range' => array(), 's' => '', 'sort' => $usual, 'page' => 1, 'per_page' => $num( 'per_page', 100, WBWRB_Kit::opt( 'per_page' ) ) );
		$fixed = array();
		foreach ( $b['fixed'] as $key ) {
			$v = isset( $a[ $key ] ) ? trim( (string) $a[ $key ] ) : '';
			if ( '' !== $v ) {
				$f = $t['fields'][ $key ];
				$v = 'check' === $f['type'] ? ( WBWRB_Kit::yes( $v ) ? '1' : '' ) : WBWRB_Kit::clean( $f, $v );
				if ( ! is_wp_error( $v ) && '' !== $v ) {
					$fixed[ $key ] = $v;
				}
			}
		}
		$q['is'] = $fixed;
		$used    = false;
		$keep    = array();
		if ( $live ) {
			$q['s'] = mb_substr( WBWRB_Kit::get( 'wbwrb_s' ), 0, 100 );
			$keep   = '' === $q['s'] ? array() : array( 'wbwrb_s' => $q['s'] );
			foreach ( $b['choices'] as $key ) {
				$v = WBWRB_Kit::get( 'wbwrb_' . $key );
				if ( '' !== $v && ! isset( $fixed[ $key ] ) ) {
					$q['is'][ $key ]         = $v;
					$keep[ 'wbwrb_' . $key ] = $v;
				}
			}
			foreach ( $b['ranges'] as $key ) {
				$r = array( WBWRB_Kit::number( WBWRB_Kit::get( 'wbwrb_' . $key . '_from' ) ), WBWRB_Kit::number( WBWRB_Kit::get( 'wbwrb_' . $key . '_to' ) ) );
				if ( null !== $r[0] && null !== $r[1] && $r[0] > $r[1] ) {
					$r = array( $r[1], $r[0] );
				}
				foreach ( array( '_from', '_to' ) as $i => $end ) {
					if ( null !== $r[ $i ] ) {
						$keep[ 'wbwrb_' . $key . $end ] = $r[ $i ];
					}
				}
				$q['range'][ $key ] = $r;
			}
			$keep += isset( $b['keep'] ) ? $b['keep'] : array();
			$used  = (bool) $keep;
			$sort = WBWRB_Kit::get( 'wbwrb_sort' );
			if ( isset( $b['sorts'][ $sort ] ) && $sort !== $usual ) {
				$q['sort']          = $sort;
				$keep['wbwrb_sort'] = $sort;
			}
			$q['page'] = max( 1, min( 100000, (int) WBWRB_Kit::get( 'wbwrb_page' ) ) );
		}
		$view = WBWRB_Kit::get( 'wbwrb_view' );
		$view = $live && in_array( $view, array( 'grid', 'list' ), true ) ? $view : ( isset( $a['view'] ) && in_array( $a['view'], array( 'grid', 'list' ), true ) ? $a['view'] : WBWRB_Kit::opt( 'view' ) );
		$found = self::query( $b, $q );
		if ( ! $found->posts && $q['page'] > 1 ) {
			$q['page'] = 1;
			$found     = self::query( $b, $q );
		}
		$total = (int) $found->found_posts;
		$base  = WBWRB_Kit::address();
		$out   = WBWRB_Kit::open( 'wbwrb-browse' ) . $title;
		if ( $form ) {
			$out .= self::form( $n, $b, $t, $q, $fixed, $usual, $base, $view );
			$url  = add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $keep ) ), $base );
			$out .= '<div class="wbwrb-bar" id="wbwrb-list-' . $n . '"><p class="wbwrb-count" role="status">' . esc_html( call_user_func( $b['noun'], $total ) ) . ( $used ? ' <a href="' . esc_url( $base ) . '#wbwrb-list-' . $n . '">' . esc_html__( 'Clear search', 'wbw-vehicle-rental-booking' ) . '</a>' : '' ) . '</p>';
			if ( $live ) {
				$out .= '<p class="wbwrb-views" role="group" aria-label="' . esc_attr__( 'View', 'wbw-vehicle-rental-booking' ) . '">';
				foreach ( array( 'grid' => __( 'Grid', 'wbw-vehicle-rental-booking' ), 'list' => __( 'List', 'wbw-vehicle-rental-booking' ) ) as $v => $label ) {
					$out .= '<a href="' . esc_url( add_query_arg( 'wbwrb_view', $v, $url ) ) . '#wbwrb-list-' . $n . '"' . ( $view === $v ? ' aria-current="true"' : '' ) . '>' . esc_html( $label ) . '</a>';
				}
				$out .= '</p>';
			}
			$out .= '</div>';
		}
		if ( ! $total ) {
			return $out . '<p class="wbwrb-none">' . esc_html( $used ? __( 'Nothing matches your search. Try fewer words or remove a filter.', 'wbw-vehicle-rental-booking' ) : __( 'Nothing has been added yet.', 'wbw-vehicle-rental-booking' ) ) . '</p>' . WBWRB_Kit::close();
		}
		update_post_thumbnail_cache( $found );
		$out .= '<ul class="wbwrb-cards wbwrb-c' . (int) $cols . ( 'list' === $view ? ' is-list' : '' ) . '" role="list">';
		foreach ( $found->posts as $p ) {
			$out .= '<li class="wbwrb-card">' . call_user_func( $b['card'], $p->ID, $title ? 3 : 2 ) . '</li>';
		}
		$out .= '</ul>';
		if ( $live && $found->max_num_pages > 1 ) {
			if ( WBWRB_Kit::opt( 'view' ) !== $view ) {
				$url = add_query_arg( 'wbwrb_view', $view, $url );
			}
			$links = paginate_links( array( 'base' => str_replace( '%', '%%', $url ) . ( strpos( $url, '?' ) ? '&' : '?' ) . 'wbwrb_page=%#%', 'format' => '', 'add_args' => false, 'add_fragment' => '#wbwrb-list-' . $n, 'current' => $q['page'], 'total' => $found->max_num_pages, 'prev_text' => __( 'Previous', 'wbw-vehicle-rental-booking' ), 'next_text' => __( 'Next', 'wbw-vehicle-rental-booking' ) ) );
			$out  .= '<nav class="wbwrb-pages" aria-label="' . esc_attr__( 'Pages', 'wbw-vehicle-rental-booking' ) . '">' . str_replace( '%%', '%', (string) $links ) . '</nav>';
		}
		return $out . WBWRB_Kit::close();
	}

	private static function form( $n, $b, $t, $q, $fixed, $usual, $base, $view ) {
		$id  = 'wbwrb-b' . $n . '-';
		$box = static function ( $key, $label, $control, $class = '' ) use ( $id ) {
			return '<div class="wbwrb-f ' . $class . '"><label for="' . esc_attr( $id . $key ) . '">' . esc_html( $label ) . '</label>' . $control . '</div>';
		};
		$opt = static function ( $list, $now, $first = null ) {
			$out = null === $first ? '' : '<option value="">' . esc_html( $first ) . '</option>';
			foreach ( $list as $v => $label ) {
				$out .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $now, (string) $v, false ) . '>' . esc_html( $label ) . '</option>';
			}
			return $out;
		};
		$out  = '<form class="wbwrb-search" method="get" role="search" action="' . esc_url( $base ) . '#wbwrb-list-' . $n . '" data-wbwrb-search>' . WBWRB_Kit::query_fields( $base );
		if ( WBWRB_Kit::get( 'wbwrb_view' ) ) {
			$out .= '<input type="hidden" name="wbwrb_view" value="' . esc_attr( $view ) . '">';
		}
		$out .= $box( 's', __( 'Search', 'wbw-vehicle-rental-booking' ), '<input type="search" id="' . esc_attr( $id . 's' ) . '" name="wbwrb_s" value="' . esc_attr( $q['s'] ) . '" maxlength="100" placeholder="' . esc_attr( $b['search'] ) . '">', 'wbwrb-wide' );
		$out .= isset( $b['form'] ) ? $b['form'] : '';
		$open = false;
		$more = '';
		$i    = 0;
		$show = WBWRB_Kit::opt( 'filters' );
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
			$html  = $box( $key, $label, '<select id="' . esc_attr( $id . $key ) . '" name="wbwrb_' . esc_attr( $key ) . '">' . $opt( $list, $now, __( 'All', 'wbw-vehicle-rental-booking' ) ) . '</select>' );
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
			$unit  = 'money' === $f['type'] ? WBWRB_Kit::opt( 'currency' ) : ( empty( $f['unit'] ) ? '' : $f['unit'] );
			$label = $f['label'] . ( $unit ? ' (' . $unit . ')' : '' );
			$more .= '<fieldset class="wbwrb-f wbwrb-range"><legend>' . esc_html( $label ) . '</legend><div>';
			foreach ( array( 'from' => __( 'From', 'wbw-vehicle-rental-booking' ), 'to' => __( 'To', 'wbw-vehicle-rental-booking' ) ) as $end => $word ) {
				$v     = isset( $q['range'][ $key ] ) ? $q['range'][ $key ][ 'from' === $end ? 0 : 1 ] : null;
				$open  = $open || null !== $v;
				$more .= '<input type="text" inputmode="numeric" name="wbwrb_' . esc_attr( $key . '_' . $end ) . '" aria-label="' . esc_attr( $f['label'] . ': ' . $word ) . '" placeholder="' . esc_attr( $word ) . '" value="' . esc_attr( null === $v ? '' : $v ) . '" maxlength="12">';
			}
			$more .= '</div></fieldset>';
		}
		$out .= $box( 'sort', __( 'Sort by', 'wbw-vehicle-rental-booking' ), '<select id="' . esc_attr( $id . 'sort' ) . '" name="wbwrb_sort" data-usual="' . esc_attr( $usual ) . '">' . $opt( $b['sorts'], $q['sort'] ) . '</select>' );
		if ( $more ) {
			$out .= '<details class="wbwrb-wide"' . ( $open ? ' open' : '' ) . '><summary>' . esc_html__( 'More filters', 'wbw-vehicle-rental-booking' ) . '</summary><div class="wbwrb-more">' . $more . '</div></details>';
		}
		return $out . '<div class="wbwrb-f wbwrb-wide wbwrb-go"><button type="submit" class="wbwrb-btn">' . esc_html__( 'Search', 'wbw-vehicle-rental-booking' ) . '</button></div></form>';
	}

	/** Settings that every list needs. */
	public static function setting_fields( $filters, $sorts, $title ) {
		return array(
			'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-vehicle-rental-booking' ), 'default' => $title, 'help' => __( 'Leave empty to hide it.', 'wbw-vehicle-rental-booking' ) ),
			'search'   => array( 'type' => 'check', 'label' => __( 'Search', 'wbw-vehicle-rental-booking' ), 'text' => __( 'Show the search box and the filters', 'wbw-vehicle-rental-booking' ), 'default' => 1 ),
			'filters'  => array( 'type' => 'checks', 'label' => __( 'Filters', 'wbw-vehicle-rental-booking' ), 'options' => $filters, 'default' => array_keys( $filters ), 'help' => __( 'A filter appears when there is more than one choice.', 'wbw-vehicle-rental-booking' ) ),
			'sort'     => array( 'type' => 'choice', 'label' => __( 'Order', 'wbw-vehicle-rental-booking' ), 'options' => $sorts, 'default' => key( $sorts ) ),
			'view'     => array( 'type' => 'choice', 'label' => __( 'View', 'wbw-vehicle-rental-booking' ), 'options' => array( 'grid' => __( 'Grid', 'wbw-vehicle-rental-booking' ), 'list' => __( 'List', 'wbw-vehicle-rental-booking' ) ), 'default' => 'grid' ),
			'per_page' => array( 'type' => 'whole', 'label' => __( 'Entries per page', 'wbw-vehicle-rental-booking' ), 'default' => 12, 'min' => 1, 'max' => 100 ),
			'columns'  => array( 'type' => 'choice', 'label' => __( 'Columns on a wide screen', 'wbw-vehicle-rental-booking' ), 'options' => array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' ), 'default' => '3' ),
		);
	}
}
