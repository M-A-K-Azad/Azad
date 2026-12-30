<?php
/**
 * What a mega menu can hold: templates, products and categories.
 *
 * @package WBWMegaMenu
 */

defined( 'ABSPATH' ) || exit;

class WBWMM_Blocks {

	/** Templates that are being printed, so that one can never contain itself. */
	private static $open = array();

	/** Content of a mega menu that is made from the settings of its menu item. */
	public static function mega( $m ) {
		switch ( $m['type'] ) {
			case 'tpl':
				return self::template( $m['tpl'] );
			case 'products':
				$h = self::products( array( 'src' => $m['src'], 'cat' => $m['cat'], 'n' => $m['n'], 'cols' => min( $m['cols'], $m['n'] ), 'cart' => false ) );
				return $h ? '<div class="wbwmm-pad">' . $h . '</div>' : '';
			case 'cats':
				$h = self::cats( array( 'tax' => taxonomy_exists( 'product_cat' ) ? 'product_cat' : 'category', 'parent' => $m['cat'], 'n' => $m['n'], 'cols' => $m['cols'], 'look' => 'cards' ) );
				return $h ? '<div class="wbwmm-pad">' . $h . '</div>' : '';
		}
		return '';
	}

	public static function template( $id ) {
		$id = absint( $id );
		if ( ! $id || isset( self::$open[ $id ] ) || 'elementor_library' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		self::$open[ $id ] = 1;
		$html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, true );
		unset( self::$open[ $id ] );
		return $html;
	}

	/** Products as small cards. */
	public static function products( $a ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}
		$a   += array( 'src' => 'new', 'cat' => 0, 'n' => 4, 'cols' => 4, 'cart' => false, 'look' => 'cards', 'ids' => array() );
		$hide = array( 'exclude-from-catalog' );
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$hide[] = 'outofstock';
		}
		$q = array( 'post_type' => 'product', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => min( 12, max( 1, (int) $a['n'] ) ), 'no_found_rows' => true, 'ignore_sticky_posts' => true, 'orderby' => array( 'date' => 'DESC', 'ID' => 'DESC' ), 'tax_query' => array( array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => $hide, 'operator' => 'NOT IN' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		if ( 'featured' === $a['src'] ) {
			$q['tax_query'][] = array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => 'featured' );
		} elseif ( 'sale' === $a['src'] ) {
			$q['post__in'] = array_merge( array( 0 ), wc_get_product_ids_on_sale() );
		} elseif ( 'best' === $a['src'] ) {
			$q['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$q['orderby']  = array( 'meta_value_num' => 'DESC', 'ID' => 'DESC' );
		} elseif ( 'ids' === $a['src'] ) {
			$q['post__in'] = array_merge( array( 0 ), array_map( 'absint', $a['ids'] ) );
			$q['orderby']  = 'post__in';
		}
		if ( $a['cat'] ) {
			$q['tax_query'][] = array( 'taxonomy' => 'product_cat', 'terms' => array_map( 'absint', (array) $a['cat'] ) );
		}
		$out = '';
		foreach ( ( new WP_Query( $q ) )->posts as $post ) {
			$p = wc_get_product( $post );
			if ( ! $p ) {
				continue;
			}
			$url  = get_permalink( $post );
			$cart = '';
			if ( $a['cart'] ) {
				$ajax = $p->supports( 'ajax_add_to_cart' ) && $p->is_purchasable() && $p->is_in_stock();
				$cart = '<a href="' . esc_url( $p->add_to_cart_url() ) . '" data-quantity="1" data-product_id="' . (int) $p->get_id() . '" class="wbwmm-btn' . ( $ajax ? ' add_to_cart_button ajax_add_to_cart' : '' ) . '" rel="nofollow" aria-label="' . esc_attr( wp_strip_all_tags( $p->add_to_cart_description() ) ) . '">' . esc_html( $p->add_to_cart_text() ) . '</a>';
			}
			$out .= '<li><a class="wbwmm-card" href="' . esc_url( $url ) . '"><span class="wbwmm-im">' . $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) . ( $p->is_on_sale() ? '<span class="wbwmm-sale">' . esc_html__( 'Sale', 'wbw-mega-menu' ) . '</span>' : '' ) . '</span><span class="wbwmm-nm">' . esc_html( $p->get_name() ) . '</span></a><span class="wbwmm-pr">' . wp_kses_post( $p->get_price_html() ) . '</span>' . $cart . '</li>';
		}
		return $out ? '<ul class="wbwmm-grid is-' . ( 'rows' === $a['look'] ? 'rows' : 'cards' ) . '" style="--n:' . (int) $a['cols'] . '">' . $out . '</ul>' : '';
	}

	/** Terms with a picture, or as columns with their children. */
	public static function cats( $a ) {
		$a += array( 'tax' => 'category', 'parent' => 0, 'only' => array(), 'n' => 8, 'cols' => 4, 'look' => 'cards', 'count' => false, 'kids' => 6, 'empty' => false );
		$t  = get_taxonomy( $a['tax'] );
		if ( ! $t || ! is_taxonomy_viewable( $t ) ) {
			return '';
		}
		$get   = array( 'taxonomy' => $a['tax'], 'hide_empty' => ! $a['empty'], 'number' => min( 60, max( 1, (int) $a['n'] ) ) );
		$get  += $a['only'] ? array( 'include' => array_map( 'absint', $a['only'] ), 'orderby' => 'include' ) : ( $t->hierarchical ? array( 'parent' => (int) $a['parent'] ) : array() );
		$skip  = 'product_cat' === $a['tax'] ? (int) get_option( 'default_product_cat' ) : 0;
		$terms = get_terms( $get + ( $skip && ! $a['only'] ? array( 'exclude' => array( $skip ) ) : array() ) );
		if ( ! is_array( $terms ) || ! $terms ) {
			return '';
		}
		$out = '';
		foreach ( $terms as $term ) {
			$num = $a['count'] ? ' <span class="wbwmm-num">' . (int) $term->count . '</span>' : '';
			$url = get_term_link( $term );
			if ( is_wp_error( $url ) ) {
				continue;
			}
			if ( 'tree' === $a['look'] ) {
				$sub  = '';
				$kids = $a['kids'] ? get_terms( array( 'taxonomy' => $a['tax'], 'parent' => $term->term_id, 'number' => (int) $a['kids'], 'hide_empty' => ! $a['empty'] ) ) : array();
				foreach ( is_array( $kids ) ? $kids : array() as $k ) {
					$sub .= '<li><a href="' . esc_url( get_term_link( $k ) ) . '">' . esc_html( $k->name ) . ( $a['count'] ? ' <span class="wbwmm-num">' . (int) $k->count . '</span>' : '' ) . '</a></li>';
				}
				$out .= '<li><a class="wbwmm-hd" href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . $num . '</a>' . ( $sub ? '<ul>' . $sub . '</ul>' : '' ) . '</li>';
				continue;
			}
			$pic  = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			$pic  = $pic ? wp_get_attachment_image( $pic, 'medium', false, array( 'alt' => '' ) ) : '';
			$out .= '<li><a class="wbwmm-card" href="' . esc_url( $url ) . '"><span class="wbwmm-im">' . ( $pic ? $pic : WBWMM_Icons::svg( 'layout-grid' ) ) . '</span><span class="wbwmm-nm">' . esc_html( $term->name ) . $num . '</span></a></li>';
		}
		return '<ul class="wbwmm-grid is-' . ( in_array( $a['look'], array( 'cards', 'rows', 'tree' ), true ) ? $a['look'] : 'cards' ) . ' is-terms" style="--n:' . (int) $a['cols'] . '">' . $out . '</ul>';
	}
}
