<?php
/**
 * The parts of a product as HTML. The cards and the single widgets use the same ones.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

class WBWEW_Parts {

	public static function icon( $name ) {
		$p = array(
			'prev'   => '<path d="M15 5l-7 7 7 7"/>',
			'next'   => '<path d="M9 5l7 7-7 7"/>',
			'pause'  => '<path d="M8 5v14M16 5v14"/>',
			'close'  => '<path d="M5.5 5.5l13 13M18.5 5.5l-13 13"/>',
			'filter' => '<path d="M4 7h16M7 12h10M10 17h4"/>',
			'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21"/>',
			'zoom'   => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21M10.5 7.5v6M7.5 10.5h6"/>',
		);
		return '<svg class="wbwew-i" viewBox="0 0 24 24" aria-hidden="true">' . $p[ $name ] . '</svg>';
	}

	/** A sister plugin of the same family, if it is active and has a key. */
	public static function sister( $which ) {
		$list = array(
			'swatches' => array( 'wbwsw_licensed', 'WBW Variation Swatches', '/wbw-variation-swatches-plugin/', '[wbw_variation_swatches id="%d"]' ),
			'quick'    => array( 'wbwqv_licensed', 'WBW Quick View', '/wbw-quick-view-plugin/', '[wbw_quick_view id="%d" style="%s"]' ),
			'wish'     => array( 'wbwwl_licensed', 'WBW Wishlist', '/wbw-wishlist-plugin/', '[wbw_wishlist_button id="%d" style="%s"]' ),
			'compare'  => array( 'wbwpc_licensed', 'WBW Product Compare', '/wbw-product-compare-plugin/', '[wbw_product_compare_button id="%d" style="%s"]' ),
			'badges'   => array( 'wbwpb_licensed', 'WBW Product Badges', '/wbw-product-badges-plugin/', '[wbw_product_badges id="%d"]' ),
		);
		$x    = $list[ $which ];
		return array( 'on' => function_exists( $x[0] ) && call_user_func( $x[0] ), 'name' => $x[1], 'url' => 'https://webbuilderwordpress.com' . $x[2], 'code' => $x[3] );
	}

	public static function from_sister( $which, $p, $style = 'icon' ) {
		$x = self::sister( $which );
		return $x['on'] ? do_shortcode( sprintf( $x['code'], $p->get_id(), sanitize_key( $style ) ) ) : '';
	}

	/** A tag from the list, so that a setting can never bring in another one. */
	public static function tag( $tag, $else = 'h3' ) {
		return in_array( $tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span' ), true ) ? $tag : $else;
	}

	public static function title( $p, $tag = 'h3', $link = true, $class = 'wbwew-title' ) {
		$tag = self::tag( $tag );
		$in  = esc_html( wp_strip_all_tags( $p->get_name() ) );
		return '<' . $tag . ' class="' . $class . '">' . ( $link ? '<a href="' . esc_url( $p->get_permalink() ) . '">' . $in . '</a>' : $in ) . '</' . $tag . '>';
	}

	public static function price( $p, $save = '' ) {
		$html = $p->get_price_html();
		if ( ! $html ) {
			return '';
		}
		$more = '';
		if ( $save ) {
			$s = WBWEW_Data::saving( $p );
			if ( $s[0] > 0 ) {
				/* translators: %s: percent or amount that is saved */
				$more = ' <span class="wbwew-save">' . sprintf( esc_html__( 'Save %s', 'wbw-woocommerce-widgets' ), 'amount' === $save ? wp_kses_post( wc_price( $s[1] ) ) : esc_html( $s[0] . '%' ) ) . '</span>';
			}
		}
		return '<div class="wbwew-price price">' . $html . $more . '</div>';
	}

	public static function rating( $p, $count = true, $link = false, $empty = '' ) {
		$r = (float) $p->get_average_rating();
		$n = (int) $p->get_review_count();
		if ( ! wc_review_ratings_enabled() || ( $r <= 0 && '' === $empty ) ) {
			return '';
		}
		if ( $r <= 0 ) {
			return '<div class="wbwew-rating is-none">' . esc_html( $empty ) . '</div>';
		}
		/* translators: %s: number of stars, such as 4.5 */
		$html = '<span class="wbwew-stars" role="img" aria-label="' . esc_attr( sprintf( __( '%s out of 5 stars', 'wbw-woocommerce-widgets' ), wc_format_localized_decimal( $r ) ) ) . '" style="--r:' . esc_attr( round( $r / 5 * 100, 1 ) ) . '%"></span>';
		if ( $count ) {
			/* translators: %s: number of reviews */
			$text  = esc_html( sprintf( _n( '%s review', '%s reviews', $n, 'wbw-woocommerce-widgets' ), number_format_i18n( $n ) ) );
			$html .= $link ? ' <a class="wbwew-rcount" href="' . esc_url( $p->get_permalink() . '#reviews' ) . '">' . $text . '</a>' : ' <span class="wbwew-rcount">' . $text . '</span>';
		}
		return '<div class="wbwew-rating">' . $html . '</div>';
	}

	public static function terms( $p, $tax, $link = true, $label = '' ) {
		if ( ! taxonomy_exists( $tax ) ) {
			return '';
		}
		$out   = array();
		$terms = get_the_terms( $p->is_type( 'variation' ) ? $p->get_parent_id() : $p->get_id(), $tax );
		foreach ( is_array( $terms ) ? $terms : array() as $t ) {
			$url   = $link ? get_term_link( $t ) : '';
			$out[] = $url && ! is_wp_error( $url ) ? '<a href="' . esc_url( $url ) . '">' . esc_html( $t->name ) . '</a>' : esc_html( $t->name );
		}
		return $out ? '<div class="wbwew-terms">' . ( $label ? '<span class="wbwew-lb">' . esc_html( $label ) . '</span> ' : '' ) . implode( ', ', $out ) . '</div>' : '';
	}

	/** The short description as text, cut after a number of words. */
	public static function excerpt( $p, $words = 18 ) {
		$t = $p->get_short_description();
		$t = trim( wp_strip_all_tags( strip_shortcodes( '' !== trim( $t ) ? $t : $p->get_description() ) ) );
		return '' === $t ? '' : '<div class="wbwew-text"><p>' . esc_html( wp_trim_words( $t, max( 1, (int) $words ) ) ) . '</p></div>';
	}

	/** Stock in words, and if wished a bar with the pieces left. */
	public static function stock( $p, $bar = false, $few = 5 ) {
		$n    = $p->managing_stock() ? (int) $p->get_stock_quantity() : null;
		$in   = $p->is_in_stock();
		$back = $p->is_on_backorder( 1 );
		if ( ! $in ) {
			$t = array( 'out', __( 'Sold out', 'wbw-woocommerce-widgets' ) );
		} elseif ( $back ) {
			$t = array( 'back', __( 'Available on backorder', 'wbw-woocommerce-widgets' ) );
		} elseif ( null !== $n && $n > 0 && $n <= $few ) {
			/* translators: %s: number of pieces */
			$t = array( 'few', sprintf( _n( 'Only %s left', 'Only %s left', $n, 'wbw-woocommerce-widgets' ), number_format_i18n( $n ) ) );
		} else {
			$t = array( 'in', __( 'In stock', 'wbw-woocommerce-widgets' ) );
		}
		$html = '<div class="wbwew-stock is-' . $t[0] . '"><span>' . esc_html( $t[1] ) . '</span>';
		if ( $bar && $in && $n > 0 ) {
			$sold  = max( 0, (int) $p->get_total_sales() );
			$html .= '<span class="wbwew-bar" aria-hidden="true"><i style="width:' . esc_attr( round( $sold / ( $sold + $n ) * 100, 1 ) ) . '%"></i></span><small>'
				/* translators: 1: pieces sold, 2: pieces left */
				. esc_html( sprintf( __( 'Sold: %1$s · Left: %2$s', 'wbw-woocommerce-widgets' ), number_format_i18n( $sold ), number_format_i18n( $n ) ) ) . '</small>';
		}
		return $html . '</div>';
	}

	/**
	 * Badges of a product.
	 *
	 * @param array $o which (list of sale, new, out, few, featured, own), sale (percent, amount, text), days, few, own, shape.
	 */
	public static function badges( $p, $o, $class = '' ) {
		$which = array_values( (array) $o['which'] );
		$list  = array();
		if ( in_array( 'out', $which, true ) && ! $p->is_in_stock() ) {
			$list['out'] = __( 'Sold out', 'wbw-woocommerce-widgets' );
		}
		if ( in_array( 'sale', $which, true ) && $p->is_on_sale() && ! isset( $list['out'] ) ) {
			$s            = WBWEW_Data::saving( $p );
			$list['sale'] = 'text' === $o['sale'] || ! $s[0] ? __( 'Sale', 'wbw-woocommerce-widgets' ) : ( 'amount' === $o['sale'] ? '-' . html_entity_decode( wp_strip_all_tags( wc_price( $s[1] ) ), ENT_QUOTES, 'UTF-8' ) : '-' . $s[0] . '%' );
		}
		$made = $p->get_date_created();
		if ( in_array( 'new', $which, true ) && $made && $made->getTimestamp() > time() - max( 1, (int) $o['days'] ) * DAY_IN_SECONDS ) {
			$list['new'] = __( 'New', 'wbw-woocommerce-widgets' );
		}
		if ( in_array( 'few', $which, true ) && $p->managing_stock() && $p->get_stock_quantity() > 0 && $p->get_stock_quantity() <= (int) $o['few'] ) {
			$list['few'] = __( 'Almost gone', 'wbw-woocommerce-widgets' );
		}
		if ( in_array( 'featured', $which, true ) && $p->is_featured() ) {
			$list['featured'] = __( 'Our tip', 'wbw-woocommerce-widgets' );
		}
		if ( in_array( 'own', $which, true ) && '' !== trim( $o['own'] ) ) {
			$list['own'] = $o['own'];
		}
		$html = '';
		foreach ( $list as $k => $t ) {
			$html .= '<span class="wbwew-badge b-' . $k . '">' . esc_html( $t ) . '</span>';
		}
		$html .= in_array( 'plugin', $which, true ) ? self::from_sister( 'badges', $p ) : '';
		return $html ? '<div class="wbwew-badges s-' . sanitize_html_class( $o['shape'] ) . ' ' . esc_attr( $class ) . '">' . $html . '</div>' : '';
	}

	/** @param int $end Time stamp. */
	public static function countdown( $end, $label = '', $after = '', $style = 'boxes' ) {
		$left = $end - time();
		if ( $left <= 0 ) {
			return '' !== $after ? '<div class="wbwew-count is-over">' . esc_html( $after ) . '</div>' : '';
		}
		$parts = array( 'd' => array( intdiv( $left, DAY_IN_SECONDS ), __( 'days', 'wbw-woocommerce-widgets' ) ), 'h' => array( intdiv( $left % DAY_IN_SECONDS, HOUR_IN_SECONDS ), __( 'hrs', 'wbw-woocommerce-widgets' ) ), 'm' => array( intdiv( $left % HOUR_IN_SECONDS, 60 ), __( 'min', 'wbw-woocommerce-widgets' ) ), 's' => array( $left % 60, __( 'sec', 'wbw-woocommerce-widgets' ) ) );
		$html  = '';
		foreach ( $parts as $k => $v ) {
			$html .= '<span class="wbwew-cd"><b data-u="' . $k . '">' . sprintf( '%02d', $v[0] ) . '</b><small>' . esc_html( $v[1] ) . '</small></span>';
		}
		/* translators: %s: date and time */
		$until = sprintf( __( 'Ends on %s', 'wbw-woocommerce-widgets' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end ) );
		return '<div class="wbwew-count c-' . sanitize_html_class( $style ) . '" data-end="' . (int) $end . '" data-after="' . esc_attr( $after ) . '">' . ( '' !== $label ? '<span class="wbwew-cl">' . esc_html( $label ) . '</span>' : '' ) . '<span class="wbwew-cds" aria-hidden="true">' . $html . '</span><span class="screen-reader-text">' . esc_html( $until ) . '</span></div>';
	}

	/** The button of WooCommerce for lists. Needs the global product, see WBWEW_Data::with(). */
	public static function button() {
		ob_start();
		woocommerce_template_loop_add_to_cart();
		$html = trim( ob_get_clean() );
		return $html ? '<div class="wbwew-buy">' . $html . '</div>' : '';
	}

	public static function image( $p, $size = 'woocommerce_thumbnail', $second = false, $link = true, $eager = false ) {
		$id   = (int) $p->get_image_id();
		$atts = array( 'class' => 'wbwew-img', 'loading' => $eager ? 'eager' : 'lazy', 'alt' => trim( wp_strip_all_tags( get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) );
		if ( '' === $atts['alt'] ) {
			$atts['alt'] = wp_strip_all_tags( $p->get_name() );
		}
		$html  = $id ? wp_get_attachment_image( $id, $size, false, $atts ) : '';
		$html  = $html ? $html : wc_placeholder_img( $size, array( 'class' => 'wbwew-img', 'alt' => $atts['alt'] ) );
		$other = $second ? $p->get_gallery_image_ids() : array();
		if ( $other ) {
			$html .= wp_get_attachment_image( $other[0], $size, false, array( 'class' => 'wbwew-img is-2', 'loading' => 'lazy', 'alt' => '' ) );
		}
		return $link ? '<a class="wbwew-pic' . ( $other ? ' has-2' : '' ) . '" href="' . esc_url( $p->get_permalink() ) . '" tabindex="-1" aria-hidden="true">' . $html . '</a>' : '<span class="wbwew-pic' . ( $other ? ' has-2' : '' ) . '">' . $html . '</span>';
	}

	/** SKU, categories, tags, brand, weight and size. */
	public static function info( $p, $which, $links = true ) {
		$row = static function ( $label, $value, $class = '' ) {
			return '<div class="wbwew-row"><span class="wbwew-lb">' . esc_html( $label ) . '</span> <span class="' . esc_attr( $class ) . '">' . $value . '</span></div>';
		};
		$out = '';
		foreach ( (array) $which as $w ) {
			if ( 'sku' === $w && wc_product_sku_enabled() && '' !== $p->get_sku() ) {
				$out .= '<span class="product_meta">' . $row( __( 'SKU:', 'wbw-woocommerce-widgets' ), esc_html( $p->get_sku() ), 'sku' ) . '</span>';
			} elseif ( 'cat' === $w ) {
				$out .= self::terms( $p, 'product_cat', $links, __( 'Category:', 'wbw-woocommerce-widgets' ) );
			} elseif ( 'tag' === $w ) {
				$out .= self::terms( $p, 'product_tag', $links, __( 'Tags:', 'wbw-woocommerce-widgets' ) );
			} elseif ( 'brand' === $w ) {
				$out .= self::terms( $p, 'product_brand', $links, __( 'Brand:', 'wbw-woocommerce-widgets' ) );
			} elseif ( 'weight' === $w && $p->has_weight() ) {
				$out .= $row( __( 'Weight:', 'wbw-woocommerce-widgets' ), esc_html( wc_format_weight( $p->get_weight() ) ) );
			} elseif ( 'size' === $w && $p->has_dimensions() ) {
				$out .= $row( __( 'Size:', 'wbw-woocommerce-widgets' ), esc_html( html_entity_decode( wc_format_dimensions( $p->get_dimensions( false ) ), ENT_QUOTES, 'UTF-8' ) ) );
			}
		}
		return $out ? '<div class="wbwew-info">' . $out . '</div>' : '';
	}

	/** A field of the product. Names that begin with an underscore are private and stay private. */
	public static function field( $p, $key, $before = '' ) {
		$key = trim( $key );
		$v   = '' === $key || '_' === $key[0] ? '' : $p->get_meta( $key );
		return is_scalar( $v ) && '' !== trim( (string) $v ) ? '<div class="wbwew-field">' . ( '' !== $before ? '<span class="wbwew-lb">' . esc_html( $before ) . '</span> ' : '' ) . wp_kses_post( $v ) . '</div>' : '';
	}
}
