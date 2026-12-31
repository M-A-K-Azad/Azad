<?php
/**
 * Which badges a product gets, and the real numbers in their texts.
 * Prices and stock are only read, never changed.
 *
 * @package WBWProductBadges
 */

defined( 'ABSPATH' ) || exit;

class WBWPB_Rules {

	private static $off  = array();
	private static $sold = array();

	/** Regular and current price pairs, with the taxes the shop displays. */
	private static function prices( $p ) {
		$pairs = array();
		if ( $p->is_type( 'variable' ) ) {
			$all = $p->get_variation_prices( true );
			foreach ( $all['regular_price'] as $id => $regular ) {
				$pairs[] = array( (float) $regular, (float) $all['price'][ $id ] );
			}
		} elseif ( $p->is_type( 'grouped' ) ) {
			foreach ( array_filter( array_map( 'wc_get_product', $p->get_children() ) ) as $child ) {
				if ( 'publish' === $child->get_status() && ! $child->is_type( 'grouped' ) ) {
					$pairs = array_merge( $pairs, self::prices( $child ) );
				}
			}
		} elseif ( is_numeric( $p->get_regular_price() ) && is_numeric( $p->get_price() ) ) {
			$pairs[] = array( (float) wc_get_price_to_display( $p, array( 'price' => $p->get_regular_price() ) ), (float) wc_get_price_to_display( $p ) );
		}
		return $pairs;
	}

	/** @return array{percent:int,amount:float,exact:float,many:bool} From the prices WooCommerce charges now. */
	public static function discount( $p ) {
		$id = $p->get_id();
		if ( ! isset( self::$off[ $id ] ) ) {
			$found = array();
			$full  = 0;
			foreach ( self::prices( $p ) as $pair ) {
				if ( $pair[0] > 0 && $pair[1] < $pair[0] ) {
					$found[] = array( ( $pair[0] - $pair[1] ) / $pair[0] * 100, $pair[0] - $pair[1] );
				} else {
					$full++;
				}
			}
			$out = array( 'percent' => 0, 'amount' => 0.0, 'exact' => 0.0, 'many' => false );
			if ( $found ) {
				$pick   = 'min' === WBWPB_Options::get( 'vary' ) ? 'min' : 'max';
				$exact  = $pick( array_column( $found, 0 ) );
				$amount = $pick( array_column( $found, 1 ) );
				$whole  = 'floor' === WBWPB_Options::get( 'round' ) ? (int) floor( $exact + 0.0001 ) : (int) round( $exact );
				$out    = array(
					'percent' => $exact < 100 ? min( 99, $whole ) : 100,
					'amount'  => $amount,
					'exact'   => $exact,
					'many'    => $full > 0 || max( array_column( $found, 1 ) ) - min( array_column( $found, 1 ) ) > 0.004 || max( array_column( $found, 0 ) ) - min( array_column( $found, 0 ) ) > 0.5,
				);
			}
			self::$off[ $id ] = $out;
		}
		return self::$off[ $id ];
	}

	/** The number in stock, or null when the shop does not count it. */
	public static function stock( $p ) {
		if ( $p->managing_stock() ) {
			return (int) $p->get_stock_quantity();
		}
		if ( ! $p->is_type( 'variable' ) ) {
			return null;
		}
		$sum = 0;
		foreach ( $p->get_visible_children() as $id ) {
			$v = wc_get_product( $id );
			if ( $v && $v->is_in_stock() ) {
				if ( ! $v->managing_stock() ) {
					return null;
				}
				$sum += max( 0, (int) $v->get_stock_quantity() );
			}
		}
		return $sum;
	}

	/** Pieces sold in paid orders, from the tables behind WooCommerce → Analytics. */
	public static function sold( $p, $days ) {
		if ( ! $days ) {
			return (int) $p->get_total_sales();
		}
		if ( ! isset( self::$sold[ $days ] ) ) {
			$list = get_transient( 'wbwpb_sold_' . $days );
			if ( ! is_array( $list ) ) {
				global $wpdb;
				$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- cached for an hour below.
					$wpdb->prepare(
						"SELECT l.product_id AS id, SUM(l.product_qty) AS n FROM {$wpdb->prefix}wc_order_product_lookup l INNER JOIN {$wpdb->prefix}wc_order_stats s ON s.order_id = l.order_id WHERE s.status IN ('wc-completed','wc-processing') AND s.date_created >= %s GROUP BY l.product_id ORDER BY n DESC LIMIT 2000",
						current_datetime()->modify( '-' . (int) $days . ' days' )->format( 'Y-m-d H:i:s' )
					)
				);
				$list = array_map( 'intval', wp_list_pluck( is_array( $rows ) ? $rows : array(), 'n', 'id' ) );
				set_transient( 'wbwpb_sold_' . $days, $list, HOUR_IN_SECONDS );
			}
			self::$sold[ $days ] = $list;
		}
		$ids = $p->is_type( 'grouped' ) ? $p->get_children() : array( $p->get_id() );
		return array_sum( array_intersect_key( self::$sold[ $days ], array_flip( $ids ) ) );
	}

	/** Is the product in one of these categories or below one of them? */
	private static function in_terms( $p, $ids, $tax ) {
		foreach ( wc_get_product_term_ids( $p->get_id(), $tax ) as $id ) {
			if ( in_array( $id, $ids, true ) || ( 'product_cat' === $tax && array_intersect( $ids, get_ancestors( $id, $tax, 'taxonomy' ) ) ) ) {
				return true;
			}
		}
		return false;
	}

	public static function in_time( $b ) {
		$now = current_datetime()->format( 'Y-m-d\TH:i' );
		return ( '' === $b['from'] || $now >= $b['from'] ) && ( '' === $b['till'] || $now < $b['till'] );
	}

	private static function occasion( $b, $p ) {
		switch ( $b['when'] ) {
			case 'sale':
				return $p->is_on_sale() && self::discount( $p )['amount'] > 0;
			case 'new':
				$made = $p->get_date_created();
				return $made && $made->getTimestamp() > time() - $b['new_days'] * DAY_IN_SECONDS;
			case 'featured':
				return $p->is_featured();
			case 'soldout':
				return ! $p->is_in_stock();
			case 'low':
				$n = self::stock( $p );
				return null !== $n && $n > 0 && $p->is_in_stock() && $n <= ( $b['low_at'] ? $b['low_at'] : (int) wc_get_low_stock_amount( $p ) );
			case 'popular':
				return self::sold( $p, $b['pop_days'] ) >= $b['pop_min'];
		}
		return true;
	}

	/** @param string $zone lists or single. */
	public static function fits( $b, $p, $zone ) {
		$id = $p->get_id();
		if ( ! $b['on'] || ( 'all' !== $b['where'] && $zone !== $b['where'] ) || ! self::in_time( $b )
			|| ( 'in' === $b['who'] && ! is_user_logged_in() ) || ( 'out' === $b['who'] && is_user_logged_in() )
			|| ( $b['ids'] && ! in_array( $id, $b['ids'], true ) ) || in_array( $id, $b['ids_not'], true )
			|| ( $b['sold_no'] && ! $p->is_in_stock() ) ) {
			return false;
		}
		if ( ( $b['cats'] && ! self::in_terms( $p, $b['cats'], 'product_cat' ) ) || ( $b['cats_not'] && self::in_terms( $p, $b['cats_not'], 'product_cat' ) ) || ( $b['tags'] && ! self::in_terms( $p, $b['tags'], 'product_tag' ) ) ) {
			return false;
		}
		if ( '' !== $b['price_min'] || '' !== $b['price_max'] ) {
			$price = $p->get_price();
			if ( ! is_numeric( $price ) || ( '' !== $b['price_min'] && $price < $b['price_min'] ) || ( '' !== $b['price_max'] && $price > $b['price_max'] ) ) {
				return false;
			}
		}
		if ( $b['off_min'] && self::discount( $p )['exact'] < $b['off_min'] ) {
			return false;
		}
		if ( '' !== $b['stock_min'] || '' !== $b['stock_max'] ) {
			$n = self::stock( $p );
			if ( null === $n || ( '' !== $b['stock_min'] && $n < $b['stock_min'] ) || ( '' !== $b['stock_max'] && $n > $b['stock_max'] ) ) {
				return false;
			}
		}
		return self::occasion( $b, $p );
	}

	public static function money( $n ) {
		$whole = abs( $n - round( $n ) ) < 0.005;
		return trim( html_entity_decode( wp_strip_all_tags( wc_price( $n, $whole ? array( 'decimals' => 0 ) : array() ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	/** The text with its numbers, or null when a number it needs is not known. */
	public static function text( $b, $p ) {
		$text = '' !== $b['text'] ? $b['text'] : WBWPB_Badges::hints()[ $b['when'] ];
		if ( false === strpos( $text, '{' ) ) {
			return $text;
		}
		$off  = self::discount( $p );
		$has  = static function ( $word ) use ( $text ) {
			return false !== strpos( $text, $word );
		};
		$swap = array( '{upto}' => $off['many'] ? __( 'Up to', 'wbw-product-badges' ) : '' );
		if ( $has( '{percent}' ) ) {
			if ( $off['percent'] < 1 ) {
				return null;
			}
			$swap['{percent}'] = $off['percent'];
		}
		if ( $has( '{amount}' ) ) {
			if ( $off['amount'] <= 0 ) {
				return null;
			}
			$swap['{amount}'] = self::money( $off['amount'] );
		}
		if ( $has( '{stock}' ) ) {
			$n = self::stock( $p );
			if ( null === $n ) {
				return null;
			}
			$swap['{stock}'] = number_format_i18n( max( 0, $n ) );
		}
		if ( $has( '{sold}' ) ) {
			$swap['{sold}'] = number_format_i18n( self::sold( $p, 'popular' === $b['when'] ? $b['pop_days'] : 0 ) );
		}
		if ( $has( '{price}' ) ) {
			if ( ! is_numeric( $p->get_price() ) ) {
				return null;
			}
			$swap['{price}'] = self::money( (float) wc_get_price_to_display( $p ) );
		}
		return trim( strtr( $text, $swap ) );
	}

	/** The product's own choices. */
	public static function own( $id ) {
		$own = get_post_meta( $id, '_wbwpb', true );
		return ( is_array( $own ) ? $own : array() ) + array( 'mode' => '', 'text' => '', 'like' => '', 'bg' => '', 'color' => '', 'place' => '', 'from' => '', 'till' => '' );
	}

	/** @return array List of array( badge, text ), at most the number in the settings. */
	public static function of( $p, $zone ) {
		$own = self::own( $p->get_id() );
		if ( 'none' === $own['mode'] ) {
			return array();
		}
		$list = 'only' === $own['mode'] ? array() : WBWPB_Badges::all();
		if ( '' !== $own['text'] ) {
			$like = wp_list_filter( WBWPB_Badges::all(), array( 'id' => $own['like'] ) );
			$like = $like ? reset( $like ) : WBWPB_Badges::defaults();
			$free = array_diff_key( WBWPB_Badges::defaults(), array_flip( array( 'shape', 'bg', 'bg2', 'color', 'line', 'line_c', 'radius', 'shadow', 'opacity', 'size', 'weight', 'font', 'upper', 'italic', 'spacing', 'place', 'x', 'y', 'pad_x', 'pad_y', 'dia', 'turn', 'm_hide', 'anim', 'anim_on', 'anim_s' ) ) );
			$mine = array( 'id' => 'own', 'text' => $own['text'], 'from' => $own['from'], 'till' => $own['till'] ) + $free + $like;
			if ( '' !== $own['bg'] ) {
				$mine['bg']  = $own['bg'];
				$mine['bg2'] = '';
			}
			foreach ( array( 'color', 'place' ) as $key ) {
				$mine[ $key ] = '' !== $own[ $key ] ? $own[ $key ] : $mine[ $key ];
			}
			array_unshift( $list, $mine ); // What was written for this very product goes first.
		}
		$out = array();
		foreach ( $list as $b ) {
			if ( ! apply_filters( 'wbwpb_show_badge', self::fits( $b, $p, $zone ), $b, $p, $zone ) ) {
				continue;
			}
			$text = self::text( $b, $p );
			if ( null === $text || ( '' === $text && 'image' !== $b['look'] ) ) {
				continue;
			}
			if ( $b['alone'] ) {
				return array( array( $b, $text ) );
			}
			$out[] = array( $b, $text );
		}
		return array_slice( $out, 0, WBWPB_Options::get( 'most' ) );
	}
}
