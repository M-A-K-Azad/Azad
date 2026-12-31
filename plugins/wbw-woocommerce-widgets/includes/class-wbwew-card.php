<?php
/**
 * One product card: from the parts chosen in the widget, or from a template designed in Elementor.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

class WBWEW_Card {

	/** Templates that are being printed, so that one can never contain itself. */
	private static $open = array();

	public static function parts() {
		return array(
			'title'     => __( 'Name', 'wbw-woocommerce-widgets' ),
			'price'     => __( 'Price', 'wbw-woocommerce-widgets' ),
			'rating'    => __( 'Rating', 'wbw-woocommerce-widgets' ),
			'button'    => __( 'Add to cart button', 'wbw-woocommerce-widgets' ),
			'text'      => __( 'Short description', 'wbw-woocommerce-widgets' ),
			'cat'       => __( 'Category', 'wbw-woocommerce-widgets' ),
			'brand'     => __( 'Brand', 'wbw-woocommerce-widgets' ),
			'stock'     => __( 'Stock', 'wbw-woocommerce-widgets' ),
			'sku'       => __( 'SKU', 'wbw-woocommerce-widgets' ),
			'countdown' => __( 'Countdown of the sale', 'wbw-woocommerce-widgets' ),
			'badges'    => __( 'Badges', 'wbw-woocommerce-widgets' ),
			'swatches'  => __( 'Variation swatches', 'wbw-woocommerce-widgets' ),
			'actions'   => __( 'Quick view, wishlist, compare', 'wbw-woocommerce-widgets' ),
			'field'     => __( 'Custom field', 'wbw-woocommerce-widgets' ),
			'line'      => __( 'Line', 'wbw-woocommerce-widgets' ),
		);
	}

	/** Content of a saved Elementor template for the current product. */
	public static function template( $id, $css = true ) {
		$id = absint( $id );
		if ( ! $id || isset( self::$open[ $id ] ) || 'elementor_library' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		self::$open[ $id ] = 1;
		$html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, $css );
		unset( self::$open[ $id ] );
		return $html;
	}

	private static function actions( $p, $which, $style ) {
		$html = '';
		foreach ( (array) $which as $w ) {
			$html .= in_array( $w, array( 'quick', 'wish', 'compare' ), true ) ? self::action( $w, $p, $style ) : '';
		}
		return $html;
	}

	private static function action( $w, $p, $style ) {
		return WBWEW_Parts::from_sister( $w, $p, $style );
	}

	/**
	 * @param WC_Product $p
	 * @param array      $s     Settings of the list.
	 * @param int        $place Number in the list, from 0.
	 */
	public static function html( $p, $s, $place = 0 ) {
		return WBWEW_Data::with(
			$p,
			static function ( $p ) use ( $s, $place ) {
				$class = 'wbwew-card' . ( $p->is_in_stock() ? '' : ' is-out' );
				if ( 'template' === $s['card'] ) {
					return '<li class="' . $class . ' is-tpl" data-product="' . (int) $p->get_id() . '">' . self::template( $s['tpl'], 0 === $place ) . '</li>';
				}
				$badge = array( 'which' => $s['badges'], 'sale' => $s['badge_sale'], 'days' => $s['badge_days'], 'few' => $s['badge_few'], 'own' => $s['badge_own'], 'shape' => $s['badge_shape'] );
				$body  = '';
				$inner = false;
				foreach ( is_array( $s['parts'] ) ? $s['parts'] : array() as $row ) {
					$inner = $inner || 'badges' === $row['p'];
					$body .= self::part( $p, $row, $s, $badge );
				}
				$top  = 'yes' === $s['pic'] ? WBWEW_Parts::image( $p, self::size( $s ), 'second' === $s['hover'], true, $place < 2 && ! empty( $s['eager'] ) ) : '';
				$over = '';
				if ( $top ) {
					$over  = $inner ? '' : WBWEW_Parts::badges( $p, $badge, 'is-over' );
					$acts  = self::actions( $p, $s['over'], 'icon' );
					$over .= $acts ? '<div class="wbwew-acts is-over">' . $acts . '</div>' : '';
					$top   = '<div class="wbwew-top">' . $top . $over . '</div>';
				}
				return '<li class="' . $class . '" data-product="' . (int) $p->get_id() . '">' . $top . '<div class="wbwew-body">' . $body . '</div></li>';
			}
		);
	}

	private static function size( $s ) {
		if ( 'custom' === ( $s['pic_size'] ?? '' ) ) {
			return 'woocommerce_thumbnail';
		}
		return ! empty( $s['pic_size'] ) ? $s['pic_size'] : 'woocommerce_thumbnail';
	}

	private static function part( $p, $row, $s, $badge ) {
		switch ( $row['p'] ) {
			case 'title':
				return WBWEW_Parts::title( $p, $s['title_tag'] );
			case 'price':
				return WBWEW_Parts::price( $p, $row['save'] ?? '' );
			case 'rating':
				return WBWEW_Parts::rating( $p, 'yes' === ( $row['num'] ?? '' ) );
			case 'button':
				return WBWEW_Parts::button();
			case 'text':
				return WBWEW_Parts::excerpt( $p, ! empty( $row['words'] ) ? $row['words'] : 18 );
			case 'cat':
				return WBWEW_Parts::terms( $p, 'product_cat' );
			case 'brand':
				return WBWEW_Parts::terms( $p, 'product_brand' );
			case 'stock':
				return WBWEW_Parts::stock( $p, 'yes' === ( $row['bar'] ?? '' ) );
			case 'sku':
				return WBWEW_Parts::info( $p, array( 'sku' ) );
			case 'countdown':
				$end = WBWEW_Data::sale_end( $p );
				return $end ? WBWEW_Parts::countdown( $end, $row['label'] ?? '' ) : '';
			case 'badges':
				return WBWEW_Parts::badges( $p, $badge );
			case 'swatches':
				return WBWEW_Parts::from_sister( 'swatches', $p );
			case 'actions':
				$a = self::actions( $p, ! empty( $s['over'] ) ? $s['over'] : array( 'quick', 'wish', 'compare' ), 'both' );
				return $a ? '<div class="wbwew-acts">' . $a . '</div>' : '';
			case 'field':
				return WBWEW_Parts::field( $p, $row['key'] ?? '', $row['label'] ?? '' );
			case 'line':
				return '<hr class="wbwew-line">';
		}
		return '';
	}
}
