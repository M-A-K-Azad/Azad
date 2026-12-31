<?php
/**
 * Free shipping bar, product suggestions and suggested coupons.
 *
 * @package WBWSideCart
 */

defined( 'ABSPATH' ) || exit;

class WBWFLC_Offers {

	/* ------------------------------------------------------------ free shipping */

	/** What counts for the bar, with the same rules as WooCommerce's own free shipping method. */
	private static function spent( $before_discounts ) {
		$cart  = WC()->cart;
		$spent = (float) $cart->get_displayed_subtotal();
		if ( ! $before_discounts ) {
			$spent -= (float) $cart->get_discount_total();
			if ( $cart->display_prices_including_tax() ) {
				$spent -= (float) $cart->get_discount_tax();
			}
		}
		return round( $spent, wc_get_price_decimals() );
	}

	private static function has_free_coupon() {
		foreach ( WC()->cart->get_coupons() as $coupon ) {
			if ( $coupon->get_free_shipping() ) {
				return true;
			}
		}
		return false;
	}

	/** Array with done, percent (0-100) and left (an amount), or null when there is nothing to show. */
	public static function goal() {
		$cart = WC()->cart;
		$mode = WBWFLC_Options::get( 'goal' );
		if ( 'none' === $mode || $cart->is_empty() || ! $cart->needs_shipping() ) {
			return null;
		}
		$goal = 0;
		$now  = 0;
		if ( 'own' === $mode ) {
			$goal = (float) apply_filters( 'wbwflc_goal', (float) WBWFLC_Options::get( 'goal_own' ) );
			$now  = self::spent( false );
			$done = $now >= $goal;
		} else {
			$coupon = self::has_free_coupon();
			$done   = false;
			foreach ( $cart->get_shipping_packages() as $package ) {
				$zone = wc_get_shipping_zone( $package );
				foreach ( $zone->get_shipping_methods( true ) as $method ) {
					if ( 'free_shipping' !== $method->id || ! in_array( $method->requires, array( 'min_amount', 'either', 'both' ), true ) ) {
						continue;
					}
					if ( 'both' === $method->requires && ! $coupon ) {
						continue; // The amount alone would not be enough, so the bar would promise too much.
					}
					$min = (float) wc_format_decimal( $method->min_amount );
					if ( $min > 0 && ( ! $goal || $min < $goal ) ) {
						$goal = $min;
						$now  = self::spent( 'yes' === $method->ignore_discounts );
						$done = $now >= $goal || ( 'either' === $method->requires && $coupon );
					}
				}
				break; // The first package is the address of the shopper.
			}
		}
		if ( $goal <= 0 ) {
			return null;
		}
		return array(
			'done'    => $done,
			'percent' => $done ? 100 : max( 2, min( 99, (int) floor( $now / $goal * 100 ) ) ),
			'left'    => max( 0, $goal - $now ),
		);
	}

	/* ------------------------------------------------------------ suggestions */

	/** Products that were bought in the same orders, most often first. At least two orders, so that no single order shows. */
	private static function bought_with( $id ) {
		$ids = get_transient( 'wbwflc_with_' . $id );
		if ( ! is_array( $ids ) ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- WooCommerce's own order tables, remembered for a day.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT b.product_id AS id, COUNT(DISTINCT b.order_id) AS n
					FROM {$wpdb->prefix}wc_order_product_lookup a
					JOIN {$wpdb->prefix}wc_order_product_lookup b ON b.order_id = a.order_id AND b.product_id <> a.product_id
					JOIN {$wpdb->prefix}wc_order_stats s ON s.order_id = a.order_id AND s.status IN ('wc-completed','wc-processing','wc-on-hold')
					WHERE a.product_id = %d AND a.date_created > %s
					GROUP BY b.product_id HAVING n > 1 ORDER BY n DESC, id DESC LIMIT 30",
					$id,
					gmdate( 'Y-m-d H:i:s', time() - YEAR_IN_SECONDS )
				)
			);
			$ids  = array();
			foreach ( (array) $rows as $row ) {
				$ids[ (int) $row->id ] = (int) $row->n;
			}
			set_transient( 'wbwflc_with_' . $id, $ids, DAY_IN_SECONDS );
		}
		return $ids;
	}

	private static function popular() {
		$ids = get_transient( 'wbwflc_popular' );
		if ( ! is_array( $ids ) ) {
			$ids = wc_get_products( array( 'status' => 'publish', 'catalog_visibility' => 'catalog', 'stock_status' => 'instock', 'orderby' => array( 'meta_value_num' => 'DESC', 'ID' => 'DESC' ), 'meta_key' => 'total_sales', 'limit' => 40, 'return' => 'ids' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- remembered for some hours.
			set_transient( 'wbwflc_popular', $ids, 6 * HOUR_IN_SECONDS );
		}
		return $ids;
	}

	/** Products to suggest, ready to show. */
	public static function products() {
		$cart = WC()->cart;
		$from = WBWFLC_Options::get( 'recs' );
		$max  = (int) WBWFLC_Options::get( 'recs_n' );
		$ids  = array();
		$have = array();
		if ( $cart->is_empty() ) {
			if ( ! WBWFLC_Options::get( 'recs_empty' ) ) {
				return array();
			}
			$ids = self::popular();
		} elseif ( 'none' === $from ) {
			return array();
		} else {
			foreach ( $cart->get_cart() as $item ) {
				$have[] = (int) $item['product_id'];
			}
			$have = array_unique( $have );
			if ( 'cross' === $from ) {
				$ids = $cart->get_cross_sells();
			} elseif ( 'upsell' === $from ) {
				foreach ( $have as $id ) {
					$product = wc_get_product( $id );
					$ids     = $product ? array_merge( $ids, $product->get_upsell_ids() ) : $ids;
				}
			} elseif ( 'bought' === $from ) {
				$n = array();
				foreach ( $have as $id ) {
					foreach ( self::bought_with( $id ) as $other => $times ) {
						$n[ $other ] = ( isset( $n[ $other ] ) ? $n[ $other ] : 0 ) + $times;
					}
				}
				arsort( $n );
				$ids = array_keys( $n );
			} elseif ( 'popular' === $from ) {
				$ids = self::popular();
			}
			if ( 'related' === $from || WBWFLC_Options::get( 'recs_fill' ) ) {
				foreach ( array_reverse( $have ) as $id ) {
					if ( count( array_diff( array_unique( $ids ), $have ) ) >= $max ) {
						break;
					}
					$ids = array_merge( $ids, wc_get_related_products( $id, $max, $have ) );
				}
			}
		}
		$ids  = apply_filters( 'wbwflc_suggestions', array_values( array_unique( array_map( 'absint', $ids ) ) ), $have );
		$list = array();
		foreach ( $ids as $id ) {
			if ( count( $list ) >= $max ) {
				break;
			}
			$product = in_array( $id, $have, true ) ? null : wc_get_product( $id );
			if ( ! $product || ! $product->is_visible() || ! $product->is_in_stock() || ! $product->is_purchasable() || post_password_required( $product->get_id() ) ) {
				continue;
			}
			$list[] = array(
				'id'    => $product->get_id(),
				'name'  => $product->get_name(),
				'url'   => $product->get_permalink(),
				'img'   => $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ),
				'price' => $product->get_price_html(),
				'add'   => $product->supports( 'ajax_add_to_cart' ) && ! $product->is_type( 'external' ),
			);
		}
		return $list;
	}

	/* ------------------------------------------------------------ coupons */

	/** Suggested codes that would really work for this cart. */
	public static function coupons() {
		$cart = WC()->cart;
		$out  = array();
		$text = WBWFLC_Options::get( 'offers' );
		if ( '' === $text || $cart->is_empty() || ! WBWFLC_Options::get( 'coupon' ) || ! wc_coupons_enabled() ) {
			return $out;
		}
		foreach ( array_slice( array_unique( array_filter( array_map( 'wc_format_coupon_code', explode( ',', $text ) ) ) ), 0, 10 ) as $code ) {
			if ( $cart->has_discount( $code ) || ! wc_get_coupon_id_by_code( $code ) ) {
				continue;
			}
			$coupon = new WC_Coupon( $code );
			$ok     = new WC_Discounts( $cart );
			if ( true === $ok->is_coupon_valid( $coupon ) ) {
				$out[] = array( 'code' => $code, 'text' => $coupon->get_description() );
			}
		}
		return $out;
	}
}
