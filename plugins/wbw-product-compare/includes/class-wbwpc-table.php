<?php
/**
 * The comparison table in its three layouts.
 *
 * @package WBWProductCompare
 */

defined( 'ABSPATH' ) || exit;

class WBWPC_Table {

	/** The cart button of a product: at once where that is possible, otherwise the way to its page. */
	public static function cart( $p ) {
		$direct = $p->is_purchasable() && $p->is_in_stock() && ( $p->is_type( 'simple' ) || ( $p->is_type( 'variation' ) && ! in_array( '', $p->get_variation_attributes(), true ) ) );
		$parent = $p->is_type( 'variation' ) ? wc_get_product( $p->get_parent_id() ) : $p;
		if ( $p->is_type( 'external' ) ) {
			$url  = $p->add_to_cart_url();
			$text = $p->add_to_cart_text();
		} elseif ( $direct ) {
			$url  = $p->is_type( 'variation' ) ? $p->get_permalink() : $p->add_to_cart_url();
			$text = $p->is_type( 'variation' ) ? __( 'Add to cart', 'wbw-product-compare' ) : $p->add_to_cart_text();
		} else {
			$url  = $p->get_permalink();
			$text = $p->is_type( 'variation' ) || $p->is_type( 'simple' ) ? __( 'View product', 'wbw-product-compare' ) : $parent->add_to_cart_text();
		}
		$ajax = $direct && $p->supports( 'ajax_add_to_cart' ) || $direct && $p->is_type( 'variation' );
		$html = '<a href="' . esc_url( $url ) . '" data-quantity="1" data-product_id="' . (int) $p->get_id() . '" data-product_sku="' . esc_attr( $p->get_sku() ) . '" class="button wbwpc-b' . ( $ajax ? ' add_to_cart_button ajax_add_to_cart' : '' ) . '" aria-label="' . esc_attr( $text . ': ' . wp_strip_all_tags( $p->get_name() ) ) . '" rel="nofollow">' . esc_html( $text ) . '</a>';
		return apply_filters( 'wbwpc_cart_button', $html, $p );
	}

	/** The number to compare. A grouped product counts with its cheapest part. */
	private static function number( $p ) {
		if ( $p->is_type( 'grouped' ) ) {
			$all = array();
			foreach ( array_filter( array_map( 'wc_get_product', $p->get_children() ) ) as $c ) {
				if ( '' !== $c->get_price() ) {
					$all[] = (float) wc_get_price_to_display( $c );
				}
			}
			return $all ? min( $all ) : null;
		}
		return '' === $p->get_price() ? null : (float) wc_get_price_to_display( $p );
	}

	private static function image( $id, $name ) {
		return $id ? wp_get_attachment_image( $id, 'woocommerce_thumbnail', false, array( 'class' => 'wbwpc-img', 'alt' => $name ) ) : wc_placeholder_img( 'woocommerce_thumbnail', array( 'class' => 'wbwpc-img', 'alt' => '' ) );
	}

	/** @param string[] $keys Keys from WBWPC_List::parse(). */
	public static function html( $keys, $view = 'own', $layout = '' ) {
		$products = array_values( array_filter( array_map( array( 'WBWPC_List', 'product' ), $keys ) ) );
		if ( ! $products ) {
			return '';
		}
		$heads = array();
		foreach ( $products as $n => $pair ) {
			$name = wp_strip_all_tags( $pair[0]->get_name() );
			$main = (int) $pair[0]->get_image_id();
			$more = array();
			if ( WBWPC_Options::get( 'gallery' ) ) {
				foreach ( array_slice( array_unique( array_filter( array_merge( array( $main ), $pair[1]->get_gallery_image_ids() ) ) ), 0, 5 ) as $id ) {
					$big = wp_get_attachment_image_url( $id, 'woocommerce_thumbnail' );
					if ( $big ) {
						$more[] = array( wp_get_attachment_image_url( $id, 'thumbnail' ), $big );
					}
				}
			}
			$heads[] = array( 'k' => $keys[ $n ], 'name' => $name, 'url' => $pair[0]->get_permalink(), 'img' => self::image( $main, $name ), 'more' => count( $more ) > 1 ? $more : array() );
		}
		$rows = WBWPC_Fields::rows( $products );
		$mark = WBWPC_Options::get( 'prices' );
		$nums = array_map(
			static function ( $pair ) {
				return self::number( $pair[0] );
			},
			$products
		);
		$real = array_filter( $nums, 'is_float' );
		foreach ( $rows as $i => $r ) {
			if ( 'price' === $r['id'] && 'none' !== $mark && count( $real ) > 1 && min( $real ) < max( $real ) ) {
				foreach ( $real as $n => $v ) {
					if ( $v === min( $real ) ) {
						$rows[ $i ]['cells'][ $n ] .= '<span class="wbwpc-low">' . esc_html__( 'Lowest price', 'wbw-product-compare' ) . '</span>';
					} elseif ( 'both' === $mark && $v === max( $real ) ) {
						$rows[ $i ]['cells'][ $n ] .= '<span class="wbwpc-high">' . esc_html__( 'Highest price', 'wbw-product-compare' ) . '</span>';
					}
				}
			}
			if ( 'cart' === $r['id'] && WBWPC_Options::get( 'cart_end' ) ) {
				$last = $r;
			}
		}
		if ( isset( $last ) ) {
			$rows[] = $last;
		}
		return self::render( $heads, $rows, $view, $layout );
	}

	/** The table from its parts. Also used for the example in the settings. */
	public static function render( $heads, $rows, $view, $layout = '' ) {
		$o      = WBWPC_Options::all();
		$layout = isset( WBWPC_Options::layouts()[ $layout ] ) ? $layout : $o['layout'];
		$many   = count( $heads ) > 1;
		$pics   = array();
		$names  = array();
		foreach ( $heads as $h ) {
			$pic = '';
			if ( 'own' === $view ) {
				/* translators: %s: product */
				$pic .= '<button type="button" class="wbwpc-x" data-rm="' . esc_attr( $h['k'] ) . '" aria-label="' . esc_attr( sprintf( __( 'Remove %s', 'wbw-product-compare' ), $h['name'] ) ) . '">×</button>';
			}
			if ( $o['image'] ) {
				$pic .= '<a class="wbwpc-pic" href="' . esc_url( $h['url'] ) . '" tabindex="-1" aria-hidden="true">' . $h['img'] . '</a>';
				if ( $h['more'] ) {
					$pic .= '<div class="wbwpc-more">';
					foreach ( $h['more'] as $i => $m ) {
						/* translators: 1: number of the picture, 2: product */
						$pic .= '<button type="button" data-src="' . esc_url( $m[1] ) . '" aria-label="' . esc_attr( sprintf( __( 'Picture %1$d of %2$s', 'wbw-product-compare' ), $i + 1, $h['name'] ) ) . '" aria-pressed="' . ( $i ? 'false' : 'true' ) . '"><img src="' . esc_url( $m[0] ) . '" alt="" loading="lazy"></button>';
					}
					$pic .= '</div>';
				}
			}
			$pics[]  = $pic;
			$names[] = '<a class="wbwpc-name" href="' . esc_url( $h['url'] ) . '">' . esc_html( $h['name'] ) . '</a>';
		}
		$cell = static function ( $r, $n ) {
			return '' === trim( $r['cells'][ $n ] ) ? '<span class="wbwpc-none" aria-hidden="true">–</span>' : $r['cells'][ $n ];
		};
		$kind = static function ( $r ) {
			return 'wbwpc-f wbwpc-f-' . sanitize_html_class( str_replace( ':', '-', $r['id'] ) ) . ( $r['same'] ? ' is-same' : '' ) . ( $r['tint'] ? ' is-diff' : '' );
		};

		$html = '<div class="wbwpc-wrap wbwpc-l-' . $layout . ' wbwpc-k-' . $o['look'] . ' wbwpc-m-' . $o['m_layout'] . ( $o['sticky'] ? ' is-sticky' : '' ) . ( $many && $o['marked'] ? ' is-marked' : '' ) . ( $many && $o['only'] ? ' is-only' : '' ) . '" style="--n:' . count( $heads ) . '" tabindex="0" role="region" aria-label="' . esc_attr__( 'Product comparison', 'wbw-product-compare' ) . '">';
		if ( 'cards' === $layout ) {
			$html .= '<div class="wbwpc-cards">';
			foreach ( $heads as $n => $h ) {
				$html .= '<section class="wbwpc-card"><div class="wbwpc-top">' . $pics[ $n ] . '</div><h3>' . $names[ $n ] . '</h3><dl>';
				foreach ( $rows as $r ) {
					$html .= '<div class="' . $kind( $r ) . '"><dt>' . esc_html( $r['label'] ) . '</dt><dd>' . $cell( $r, $n ) . '</dd></div>';
				}
				$html .= '</dl></section>';
			}
			$html .= '</div>';
		} elseif ( 'rows' === $layout ) {
			$html .= '<table class="wbwpc-t"><thead><tr><th scope="col">' . esc_html__( 'Product', 'wbw-product-compare' ) . '</th>';
			foreach ( $rows as $r ) {
				$html .= '<th scope="col" class="' . $kind( $r ) . '">' . esc_html( $r['label'] ) . '</th>';
			}
			$html .= '</tr></thead><tbody>';
			foreach ( $heads as $n => $h ) {
				$html .= '<tr><th scope="row"><div class="wbwpc-top">' . $pics[ $n ] . '</div>' . $names[ $n ] . '</th>';
				foreach ( $rows as $r ) {
					$html .= '<td class="' . $kind( $r ) . '" data-l="' . esc_attr( $r['label'] ) . '">' . $cell( $r, $n ) . '</td>';
				}
				$html .= '</tr>';
			}
			$html .= '</tbody></table>';
		} else {
			$html .= '<table class="wbwpc-t"><thead>';
			if ( implode( '', $pics ) ) {
				$html .= '<tr class="wbwpc-pics"><td class="wbwpc-corner"></td>';
				foreach ( $pics as $pic ) {
					$html .= '<td><div class="wbwpc-top">' . $pic . '</div></td>';
				}
				$html .= '</tr>';
			}
			$html .= '<tr class="wbwpc-names"><td class="wbwpc-corner"></td><th scope="col">' . implode( '</th><th scope="col">', $names ) . '</th></tr></thead><tbody>';
			foreach ( $rows as $r ) {
				$html .= '<tr class="' . $kind( $r ) . '"><th scope="row"><span>' . esc_html( $r['label'] ) . '</span></th>';
				foreach ( $heads as $n => $h ) {
					$html .= '<td>' . $cell( $r, $n ) . '</td>';
				}
				$html .= '</tr>';
			}
			$html .= '</tbody></table>';
		}
		return $html . '</div>';
	}
}
