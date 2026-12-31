<?php
/**
 * WooCommerce products: name, price, picture and the way into the cart.
 *
 * @package WBWInteractiveImage
 */

defined( 'ABSPATH' ) || exit;

class WBWII_Products {

	public static function woo() {
		return function_exists( 'wc_get_product' );
	}

	/** Names of products, for the list in the editor. */
	public static function names() {
		static $out = null;
		if ( null === $out ) {
			$out = array();
			if ( self::woo() ) {
				foreach ( get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
					$out[ $p->ID ] = $p->post_title . ' (#' . $p->ID . ')';
				}
			}
		}
		return $out;
	}

	/** What a point shows of a product. Null: not there, not public, or no WooCommerce. */
	public static function get( $id ) {
		$p = $id && self::woo() ? wc_get_product( absint( $id ) ) : null;
		if ( ! $p || 'publish' !== get_post_status( $p->get_id() ) || post_password_required( $p->get_id() ) ) {
			return null;
		}
		$direct = $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock();
		return array(
			'id'    => $p->get_id(),
			'title' => $p->get_name(),
			'text'  => wp_trim_words( wp_strip_all_tags( strip_shortcodes( $p->get_short_description() ) ), 16 ),
			'price' => $p->get_price_html(),
			'image' => (int) $p->get_image_id(),
			'url'   => $p->get_permalink(),
			'cart'  => $direct ? add_query_arg( 'add-to-cart', $p->get_id(), wc_get_cart_url() ) : '',
			'sum'   => $direct ? (float) wc_get_price_to_display( $p ) : 0,
			'gone'  => ! $p->is_in_stock(),
			'btn'   => $direct ? __( 'Add to cart', 'wbw-interactive-image' ) : ( $p->is_in_stock() && $p->is_type( 'variable' ) ? __( 'Choose options', 'wbw-interactive-image' ) : __( 'View product', 'wbw-interactive-image' ) ),
		);
	}

	public static function money( $n ) {
		return self::woo() ? wc_price( $n ) : '';
	}
}
