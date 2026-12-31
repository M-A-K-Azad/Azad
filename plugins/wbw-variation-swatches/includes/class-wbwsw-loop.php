<?php
/**
 * Swatches in product lists: picture, price and add to cart without leaving the list.
 *
 * @package WBWVariationSwatches
 */

defined( 'ABSPATH' ) || exit;

class WBWSW_Loop {

	public static function init() {
		add_shortcode( 'wbw_variation_swatches', array( __CLASS__, 'shortcode' ) );
		add_action( 'wc_ajax_wbwsw_add', array( __CLASS__, 'add' ) );
		$hooks = array(
			'top'    => array( 'woocommerce_before_shop_loop_item', 5 ),
			'before' => array( 'woocommerce_after_shop_loop_item', 7 ),
			'after'  => array( 'woocommerce_after_shop_loop_item', 25 ),
		);
		if ( defined( 'ASTRA_THEME_VERSION' ) ) { // Astra prints the whole card in one step, with its own hooks around the button.
			$hooks['before'] = array( 'astra_woo_shop_add_to_cart_before', 10 );
			$hooks['after']  = array( 'astra_woo_shop_add_to_cart_after', 10 );
		}
		$place = WBWSW_Options::get( 'loop_place' );
		if ( WBWSW_Options::get( 'loop' ) && isset( $hooks[ $place ] ) ) {
			add_action( $hooks[ $place ][0], array( __CLASS__, 'show' ), $hooks[ $place ][1] );
			if ( 'top' !== $place ) {
				add_filter( 'render_block_woocommerce/product-button', array( __CLASS__, 'block_button' ), 10, 3 );
			}
		}
	}

	/** Product number => true when the swatches are already next to the button of a block theme. */
	private static $done = array();

	/** Block themes: the button is a block, and most lists have no hooks around it. */
	public static function block_button( $html, $block, $instance ) {
		$id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;
		if ( ! $id || '' === trim( $html ) || ! self::here() || ( is_product() && get_queried_object_id() === $id ) ) {
			return $html;
		}
		$swatches = self::html( wc_get_product( $id ) );
		if ( ! $swatches ) {
			return $html;
		}
		self::$done[ $id ] = true;
		return 'before' === WBWSW_Options::get( 'loop_place' ) ? $swatches . $html : $html . $swatches;
	}

	private static function here() {
		if ( is_product() ) {
			return WBWSW_Options::get( 'loop_related' );
		}
		if ( is_product_taxonomy() ) {
			return WBWSW_Options::get( 'loop_tax' );
		}
		return WBWSW_Options::get( is_shop() || is_search() ? 'loop_shop' : 'loop_other' );
	}

	public static function show() {
		global $product;
		if ( $product instanceof WC_Product && isset( self::$done[ $product->get_id() ] ) ) {
			unset( self::$done[ $product->get_id() ] );
			return;
		}
		if ( self::here() ) {
			echo self::html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in html().
		}
	}

	/** [wbw_variation_swatches id="12"], or without id for the product of the list or page. */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'wbw_variation_swatches' );
		$id   = absint( $atts['id'] );
		$p    = wc_get_product( $id ? $id : get_the_ID() );
		if ( ! $p || ( 'publish' !== $p->get_status() && ! current_user_can( 'edit_post', $p->get_id() ) ) || post_password_required( $p->get_id() ) ) {
			return '';
		}
		return self::html( $p );
	}

	public static function html( $product ) {
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'variable' ) || ! WBWSW_Data::shown( $product ) ) {
			return '';
		}
		$all    = $product->get_variation_attributes();
		$which  = WBWSW_Options::get( 'loop_attrs' );
		$url    = $product->get_permalink();
		$link   = 'link' === WBWSW_Options::get( 'loop_click' ) || count( $product->get_children() ) > WBWSW_Front::threshold();
		$groups = '';
		foreach ( $all as $attribute => $options ) {
			$set = WBWSW_Data::attribute( $product, $attribute, array_values( array_filter( (array) $options, 'strlen' ) ) );
			if ( ! $set || ! $set['items'] || ( 'visual' === $which && ! in_array( $set['type'], array( 'color', 'image' ), true ) ) ) {
				continue;
			}
			$name = 'attribute_' . sanitize_title( $attribute );
			$to   = static function ( $value ) use ( $url, $name ) {
				return add_query_arg( $name, rawurlencode( $value ), $url );
			};

			$groups .= '<div class="wbwsw-g" data-attribute="' . esc_attr( $name ) . '">';
			$groups .= WBWSW_Options::get( 'loop_names' ) ? '<span class="wbwsw-gl">' . esc_html( $set['label'] ) . '</span>' : '';
			$groups .= WBWSW_Front::group( $set, '', (int) WBWSW_Options::get( 'loop_limit' ), $link ? $to : null, $url ) . '</div>';
			if ( 'first' === $which ) {
				break;
			}
		}
		if ( ! $groups ) {
			return '';
		}
		WBWSW_Front::enqueue();
		$data = '';
		if ( ! $link ) {
			$names = array();
			foreach ( array_keys( $all ) as $attribute ) {
				$names[] = 'attribute_' . sanitize_title( $attribute );
			}
			$data = ' data-product="' . (int) $product->get_id() . '" data-url="' . esc_url( $url ) . '" data-attributes="' . esc_attr( wp_json_encode( $names ) ) . '" data-variations="' . esc_attr( wp_json_encode( self::variations( $product ) ) ) . '"';
		}
		return '<div class="wbwsw wbwsw-loop ' . ( 'auto' === WBWSW_Options::get( 'loop_align' ) ? 'wbwsw-auto ' : '' ) . esc_attr( WBWSW_Options::classes() ) . '"' . $data . '>' . $groups . '<p class="wbwsw-msg" role="status"></p></div>';
	}

	/** Only what the list needs; much shorter than the data of the product page. */
	private static function variations( $product ) {
		$out = array();
		foreach ( $product->get_available_variations( 'objects' ) as $v ) {
			$row   = array(
				'id'    => $v->get_id(),
				'a'     => $v->get_variation_attributes(),
				'stock' => $v->is_in_stock(),
				'buy'   => $v->is_purchasable() && $v->is_in_stock() && $v->get_min_purchase_quantity() <= 1,
				'price' => $v->get_price_html(),
			);
			$image = (int) $v->get_image_id( 'edit' );
			$src   = $image ? wp_get_attachment_image_src( $image, 'woocommerce_thumbnail' ) : false;
			if ( $src ) {
				$row['img'] = array( $src[0], (string) wp_get_attachment_image_srcset( $image, 'woocommerce_thumbnail' ) );
			}
			$out[] = $row;
		}
		return $out;
	}

	/** Adds a variation to the visitor's own cart, in the way WooCommerce's own AJAX button does. */
	public static function add() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- like WooCommerce's add_to_cart: works on cached pages and changes only the visitor's own cart.
		$id        = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
		$variation = $id ? wc_get_product( $id ) : null;
		if ( ! $variation || ! $variation->is_type( 'variation' ) || 'publish' !== $variation->get_status() || 'publish' !== get_post_status( $variation->get_parent_id() ) ) {
			wp_send_json( array( 'error' => true ) );
		}
		$parent = $variation->get_parent_id();
		$posted = isset( $_POST['attributes'] ) && is_array( $_POST['attributes'] ) ? wp_unslash( $_POST['attributes'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned below.
		// phpcs:enable
		$attributes = array();
		foreach ( $variation->get_variation_attributes() as $name => $value ) {
			$attributes[ $name ] = '' === $value && isset( $posted[ $name ] ) && is_string( $posted[ $name ] ) ? html_entity_decode( wc_clean( $posted[ $name ] ), ENT_QUOTES, get_bloginfo( 'charset' ) ) : $value;
		}
		$ok = apply_filters( 'woocommerce_add_to_cart_validation', true, $parent, 1, $id, $attributes );
		if ( ! $ok || false === WC()->cart->add_to_cart( $parent, 1, $id, $attributes ) ) {
			$notes = wc_get_notices( 'error' );
			wc_clear_notices();
			wp_send_json(
				array(
					'error'   => true,
					'message' => $notes ? html_entity_decode( wp_strip_all_tags( preg_replace( '#<a\b.*?</a>#s', '', $notes[0]['notice'] ) ), ENT_QUOTES, 'UTF-8' ) : '',
				)
			);
		}
		do_action( 'woocommerce_ajax_added_to_cart', $parent );
		if ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
			wc_add_to_cart_message( array( $parent => 1 ), true );
		}
		WC_AJAX::get_refreshed_fragments();
	}
}
