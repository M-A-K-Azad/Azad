<?php
/**
 * Finds out for a product whether swatches are shown, of which type, and with which colour or picture.
 *
 * @package WBWVariationSwatches
 */

defined( 'ABSPATH' ) || exit;

class WBWSW_Data {

	const META = '_wbwsw';          // Product: own choices.
	const CAT  = 'wbwsw_show';      // Product category: yes, no or empty.

	private static $images = array();

	/** Colours that are filled in by name. */
	private static function known() {
		return array(
			'black' => '#000000', 'white' => '#ffffff', 'red' => '#d62828', 'green' => '#2e8b3d', 'blue' => '#1d5fd1', 'yellow' => '#f7d038', 'orange' => '#f3802b', 'purple' => '#7b3fb5', 'violet' => '#8b5cf6',
			'pink' => '#f39ab9', 'brown' => '#7a4a2b', 'gray' => '#8a8d91', 'grey' => '#8a8d91', 'silver' => '#c0c4c8', 'gold' => '#d4a937', 'beige' => '#e8dcc3', 'cream' => '#fbf3dc', 'ivory' => '#fffff0',
			'navy' => '#14274e', 'navy-blue' => '#14274e', 'royal-blue' => '#2b50c8', 'sky-blue' => '#7cc4ee', 'light-blue' => '#a7d3f0', 'dark-blue' => '#122a63', 'teal' => '#128080', 'turquoise' => '#3dcfc2', 'cyan' => '#22c1dc', 'aqua' => '#5fdbe0',
			'olive' => '#76792e', 'khaki' => '#b7a878', 'lime' => '#a5d62a', 'mint' => '#a9e5c8', 'dark-green' => '#17512b', 'light-green' => '#a4dd9b', 'emerald' => '#159a68', 'maroon' => '#701c28', 'burgundy' => '#731a33', 'wine' => '#6b1c34',
			'coral' => '#fb7d62', 'salmon' => '#f79583', 'peach' => '#fccaa3', 'magenta' => '#cf2590', 'fuchsia' => '#dd2ba4', 'lavender' => '#c6b6ea', 'lilac' => '#c5a5d6', 'indigo' => '#40369e', 'charcoal' => '#363b42', 'tan' => '#cfae83', 'camel' => '#bd8d55',
			'light-gray' => '#d5d7da', 'light-grey' => '#d5d7da', 'dark-gray' => '#4c5056', 'dark-grey' => '#4c5056', 'rose-gold' => '#d9a295', 'mustard' => '#d9a521', 'rust' => '#ad4a22', 'chocolate' => '#54301c', 'taupe' => '#8c7f72', 'sand' => '#dcc9a3',
		);
	}

	public static function guess( $name ) {
		$known = self::known();
		$key   = sanitize_title( $name );
		return isset( $known[ $key ] ) ? $known[ $key ] : '';
	}

	/** True for the visual attributes of WooCommerce 10.9 and newer, which keep a colour or picture of their own. */
	private static function is_native( $taxonomy ) {
		foreach ( wc_get_attribute_taxonomies() as $a ) {
			if ( 'pa_' . $a->attribute_name === $taxonomy ) {
				return 'wc-visual' === $a->attribute_type;
			}
		}
		return false;
	}

	private static function term_value( $id, $key, $native ) {
		$mine = get_term_meta( $id, 'wbwsw_' . $key, true );
		return ! $mine && $native ? get_term_meta( $id, $key, true ) : $mine;
	}

	/** The choices made in the product itself. */
	public static function product_meta( $product_id ) {
		$m = get_post_meta( $product_id, self::META, true );
		return ( is_array( $m ) ? $m : array() ) + array( 'show' => '', 'attrs' => array() );
	}

	/** Product first, then its categories, then the general setting. */
	public static function shown( $product ) {
		$own = self::product_meta( $product->get_id() )['show'];
		if ( 'yes' === $own || 'no' === $own ) {
			$show = 'yes' === $own;
		} else {
			$show = (bool) WBWSW_Options::get( 'enabled' );
			$rule = array();
			foreach ( $product->get_category_ids() as $cat ) {
				$rule[] = get_term_meta( $cat, self::CAT, true );
			}
			if ( in_array( 'no', $rule, true ) ) {
				$show = false;
			} elseif ( in_array( 'yes', $rule, true ) ) {
				$show = true;
			}
		}
		return (bool) apply_filters( 'wbwsw_show_swatches', $show, $product );
	}

	/** Picture number for each value of an attribute, taken from the variations. */
	private static function variation_images( $product, $attribute ) {
		$id = $product->get_id();
		if ( ! isset( self::$images[ $id ] ) ) {
			self::$images[ $id ] = array();
			foreach ( $product->get_children() as $child ) {
				$v     = wc_get_product( $child );
				$image = $v ? (int) $v->get_image_id( 'edit' ) : 0;
				if ( ! $image || 'publish' !== $v->get_status() ) {
					continue;
				}
				foreach ( $v->get_variation_attributes( false ) as $name => $value ) {
					if ( '' !== $value && ! isset( self::$images[ $id ][ $name ][ $value ] ) ) {
						self::$images[ $id ][ $name ][ $value ] = $image;
					}
				}
			}
		}
		$key = sanitize_title( $attribute );
		return isset( self::$images[ $id ][ $key ] ) ? self::$images[ $id ][ $key ] : array();
	}

	/**
	 * Swatches of one attribute.
	 *
	 * @param WC_Product $product   Variable product.
	 * @param string     $attribute pa_color, or the name of the product's own attribute.
	 * @param array      $options   Values that are for sale.
	 * @return array|null type, label and items; null for a normal dropdown.
	 */
	public static function attribute( $product, $attribute, $options ) {
		if ( ! $options || ! self::shown( $product ) ) {
			return null;
		}
		$key    = sanitize_title( $attribute );
		$is_tax = taxonomy_exists( $attribute );
		$attrs  = self::product_meta( $product->get_id() )['attrs'];
		$own    = isset( $attrs[ $key ] ) && is_array( $attrs[ $key ] ) ? $attrs[ $key ] : array();
		$type   = isset( $own['type'] ) ? WBWSW_Options::clean_type( $own['type'] ) : '';
		if ( ! $type && $is_tax ) {
			$type = WBWSW_Options::attribute_type( preg_replace( '/^pa_/', '', $attribute ) );
		}
		if ( 'select' === $type || ( ! $type && ! WBWSW_Options::get( 'auto' ) ) ) {
			return null;
		}
		$label = wc_attribute_label( $attribute, $product );

		$items = array();
		if ( $is_tax ) {
			$native = self::is_native( $attribute );
			foreach ( wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) ) as $term ) {
				if ( in_array( $term->slug, $options, true ) ) {
					$items[] = array(
						'value'  => $term->slug,
						'name'   => apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute, $product ),
						'color'  => (string) self::term_value( $term->term_id, 'color', $native ),
						'color2' => (string) get_term_meta( $term->term_id, 'wbwsw_color2', true ),
						'image'  => (int) self::term_value( $term->term_id, 'image', $native ),
						'raw'    => $term->name,
					);
				}
			}
		} else {
			foreach ( $options as $option ) {
				$items[] = array(
					'value'  => (string) $option,
					'name'   => apply_filters( 'woocommerce_variation_option_name', $option, null, $attribute, $product ),
					'color'  => '',
					'color2' => '',
					'image'  => 0,
					'raw'    => (string) $option,
				);
			}
		}
		foreach ( $items as &$item ) {
			if ( isset( $own['options'][ $item['value'] ] ) ) {
				$mine = $own['options'][ $item['value'] ];
				if ( ! empty( $mine['color'] ) ) {
					$item['color']  = $mine['color'];
					$item['color2'] = isset( $mine['color2'] ) ? $mine['color2'] : '';
				}
				if ( ! empty( $mine['image'] ) ) {
					$item['image'] = (int) $mine['image'];
				}
			}
		}
		unset( $item );

		if ( ! $type ) {
			$named = (bool) preg_match( '/colou?r|farbe|couleur|colore|kleur|রং/iu', $attribute . ' ' . $label );
			if ( array_filter( array_column( $items, 'color' ) ) || ( $named && WBWSW_Options::get( 'guess' ) && array_filter( array_map( array( __CLASS__, 'guess' ), array_column( $items, 'raw' ) ) ) ) ) {
				$type = 'color';
			} else {
				$type = array_filter( array_column( $items, 'image' ) ) ? 'image' : 'label';
			}
		}

		$need     = ( 'image' === $type && WBWSW_Options::get( 'variation_images' ) ) || ( WBWSW_Options::get( 'tip' ) && WBWSW_Options::get( 'tip_image' ) );
		$pictures = $need ? self::variation_images( $product, $attribute ) : array();
		foreach ( $items as &$item ) {
			$item['tip'] = $item['image'] ? $item['image'] : ( isset( $pictures[ $item['value'] ] ) ? $pictures[ $item['value'] ] : 0 );
			if ( 'color' === $type && ! $item['color'] && WBWSW_Options::get( 'guess' ) ) {
				$item['color'] = self::guess( $item['raw'] );
			}
			if ( 'image' === $type && ! $item['image'] && WBWSW_Options::get( 'variation_images' ) ) {
				$item['image'] = $item['tip'];
			}
			// An option without its colour or picture is still shown, as text.
			$item['kind'] = ( 'color' === $type && $item['color'] ) || ( 'image' === $type && $item['image'] ) ? $type : ( 'button' === $type ? 'button' : 'label' );
		}
		unset( $item );

		return apply_filters( 'wbwsw_attribute', array( 'type' => $type, 'label' => $label, 'items' => $items ), $product, $attribute );
	}
}
