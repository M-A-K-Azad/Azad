<?php
/**
 * The rows of the comparison: which ones, in which order, and what a product says in each.
 *
 * Row numbers: "price" and so on, "attr:pa_color" for an attribute, "own:warranty" for a field of the owner.
 *
 * @package WBWProductCompare
 */

defined( 'ABSPATH' ) || exit;

class WBWPC_Fields {

	const OPTION = 'wbwpc_fields';

	private static $cache = null;

	/** id => array( label, shown from the beginning ). */
	public static function built_in() {
		return array(
			'cart'        => array( __( 'Add to cart', 'wbw-product-compare' ), 1 ),
			'price'       => array( __( 'Price', 'wbw-product-compare' ), 1 ),
			'rating'      => array( __( 'Rating', 'wbw-product-compare' ), 1 ),
			'stock'       => array( __( 'Stock', 'wbw-product-compare' ), 1 ),
			'excerpt'     => array( __( 'Short description', 'wbw-product-compare' ), 1 ),
			'description' => array( __( 'Description', 'wbw-product-compare' ), 0 ),
			'attributes'  => array( __( 'All other attributes', 'wbw-product-compare' ), 1 ),
			'weight'      => array( __( 'Weight', 'wbw-product-compare' ), 1 ),
			'size'        => array( __( 'Dimensions', 'wbw-product-compare' ), 1 ),
			'sku'         => array( __( 'SKU', 'wbw-product-compare' ), 1 ),
			'brand'       => array( __( 'Brand', 'wbw-product-compare' ), 0 ),
			'cats'        => array( __( 'Categories', 'wbw-product-compare' ), 0 ),
			'tags'        => array( __( 'Tags', 'wbw-product-compare' ), 0 ),
		);
	}

	/** Rows that say something else for every product: they are never tinted as a difference. */
	const TEXTS = array( 'cart', 'excerpt', 'description', 'sku' );

	/** Every row in the owner's order. New attributes and new built-in rows come at the end. */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$known = array();
		foreach ( self::built_in() as $id => $f ) {
			$known[ $id ] = array( 'id' => $id, 'on' => $f[1], 'label' => '', 'name' => $f[0], 'key' => '' );
		}
		foreach ( wc_get_attribute_taxonomies() as $a ) {
			$id           = 'attr:' . wc_attribute_taxonomy_name( $a->attribute_name );
			$known[ $id ] = array( 'id' => $id, 'on' => 1, 'label' => '', 'name' => $a->attribute_label ? $a->attribute_label : $a->attribute_name, 'key' => '' );
		}
		$out   = array();
		$saved = get_option( self::OPTION, array() );
		foreach ( is_array( $saved ) ? $saved : array() as $f ) {
			if ( ! is_array( $f ) || ! isset( $f['id'], $f['on'], $f['label'], $f['key'] ) ) {
				continue;
			}
			if ( isset( $known[ $f['id'] ] ) ) {
				$out[ $f['id'] ] = array( 'on' => (int) $f['on'], 'label' => $f['label'] ) + $known[ $f['id'] ];
			} elseif ( 0 === strpos( $f['id'], 'own:' ) ) {
				$out[ $f['id'] ] = $f + array( 'name' => $f['label'] );
			}
		}
		self::$cache = $out + $known;
		return self::$cache;
	}

	/** The owner's fields that are filled in on each product. */
	public static function own() {
		return array_filter(
			self::all(),
			static function ( $f ) {
				return 0 === strpos( $f['id'], 'own:' ) && '' === $f['key'];
			}
		);
	}

	public static function flush() {
		self::$cache = null;
	}

	/** Checks the rows of the form or of an import. Their order is the order of the table. */
	public static function sanitize( $in ) {
		if ( is_string( $in ) ) {
			$in = json_decode( $in, true ); // From the form: one field, so a server's limit on the number of fields does not cut the list.
		}
		if ( ! is_array( $in ) ) {
			return get_option( self::OPTION, array() );
		}
		$out  = array();
		$used = array();
		$kept = array_column( array_filter( $in, 'is_array' ), 'id' ); // A row that was deleted and made again finds its values again.
		foreach ( $in as $f ) {
			if ( ! is_array( $f ) || count( $out ) >= 500 ) {
				continue;
			}
			$get   = static function ( $k ) use ( $f ) {
				return isset( $f[ $k ] ) && is_scalar( $f[ $k ] ) ? trim( sanitize_text_field( (string) $f[ $k ] ) ) : '';
			};
			$id    = $get( 'id' );
			$label = mb_substr( $get( 'label' ), 0, 80 );
			$key   = '';
			if ( isset( self::built_in()[ $id ] ) || preg_match( '/^attr:pa_[^\s:]{1,60}$/u', $id ) ) {
				$key = '';
			} elseif ( 'own' === $id || preg_match( '/^own:[a-z0-9_-]{1,40}$/', $id ) ) {
				if ( '' === $label ) {
					continue; // A field without a name is a field that was not wanted.
				}
				if ( 'own' === $id ) {
					$base = trim( substr( preg_replace( '/[^a-z0-9]+/', '_', strtolower( remove_accents( $label ) ) ), 0, 30 ), '_' );
					$id   = 'own:' . ( '' !== $base ? $base : 'field' );
					for ( $i = 2, $first = $id; isset( $used[ $id ] ) || in_array( $id, $kept, true ); $i++ ) {
						$id = $first . '_' . $i;
					}
				}
				$key = mb_substr( $get( 'key' ), 0, 200 );
			} else {
				continue;
			}
			if ( ! isset( $used[ $id ] ) ) {
				$used[ $id ] = true;
				$out[]       = array( 'id' => $id, 'on' => $get( 'on' ) ? 1 : 0, 'label' => $label, 'key' => $key );
			}
		}
		self::flush();
		return $out;
	}

	/* ------------------------------------------------------------ rows */

	/** Global attributes that a category wants compared, from the nearest category upwards. Empty: all. */
	private static function category_attributes( $product_id ) {
		$out = array();
		foreach ( wc_get_product_term_ids( $product_id, 'product_cat' ) as $id ) {
			for ( $i = 0; $id && $i < 20; $i++ ) {
				$a = get_term_meta( $id, 'wbwpc_attrs', true );
				if ( is_array( $a ) && $a ) {
					$out = array_merge( $out, $a );
					break;
				}
				$term = get_term( $id, 'product_cat' );
				$id   = $term && ! is_wp_error( $term ) ? $term->parent : 0;
			}
		}
		return $out;
	}

	/**
	 * Rows for these products, without those that no product fills.
	 *
	 * @param array $products Lists of array( product or variation, parent product ).
	 * @return array[] id, label, cells (array of html), same, tint.
	 */
	public static function rows( $products ) {
		$wanted = array();
		$limit  = true;
		$attrs  = array();
		$labels = array();
		foreach ( $products as $n => $pair ) {
			$rule   = self::category_attributes( $pair[1]->get_id() );
			$limit  = $limit && $rule;
			$wanted = array_merge( $wanted, $rule );
			foreach ( self::attributes( $pair[0], $pair[1] ) as $id => $a ) {
				$labels[ $id ]      = isset( $labels[ $id ] ) ? $labels[ $id ] : $a[0];
				$attrs[ $id ][ $n ] = $a[1];
			}
		}
		$fields = self::all();
		$out    = array();
		foreach ( $fields as $id => $f ) {
			if ( ! $f['on'] ) {
				continue;
			}
			if ( 'attributes' === $id ) {
				foreach ( $labels as $a => $label ) {
					if ( ! isset( $fields[ $a ] ) ) {
						$out[ $a ] = array( $label, $attrs[ $a ] );
					}
				}
			} elseif ( 0 === strpos( $id, 'attr:' ) ) {
				if ( isset( $attrs[ $id ] ) && ( ! $limit || in_array( substr( $id, 5 ), $wanted, true ) ) ) {
					$out[ $id ] = array( '' !== $f['label'] ? $f['label'] : $labels[ $id ], $attrs[ $id ] );
				}
			} else {
				$cells = array();
				foreach ( $products as $n => $pair ) {
					$cells[ $n ] = self::value( $f, $pair[0], $pair[1] );
				}
				$out[ $id ] = array( '' !== $f['label'] ? $f['label'] : $f['name'], $cells );
			}
		}
		$rows = array();
		foreach ( apply_filters( 'wbwpc_rows', $out, $products ) as $id => $r ) {
			$cells = array();
			$plain = array();
			foreach ( array_keys( $products ) as $n ) {
				$cells[ $n ] = isset( $r[1][ $n ] ) ? $r[1][ $n ] : '';
				$text        = html_entity_decode( wp_strip_all_tags( is_array( $cells[ $n ] ) ? $cells[ $n ][1] : $cells[ $n ] ), ENT_QUOTES, 'UTF-8' );
				$plain[ $n ] = mb_strtolower( trim( preg_replace( '/\s+/u', ' ', $text ) ) );
				$cells[ $n ] = is_array( $cells[ $n ] ) ? $cells[ $n ][0] : $cells[ $n ];
			}
			if ( '' === implode( '', $plain ) ) {
				continue;
			}
			$same   = count( $products ) > 1 && 1 === count( array_unique( $plain ) ) && 'cart' !== $id;
			$rows[] = array( 'id' => (string) $id, 'label' => $r[0], 'cells' => $cells, 'same' => $same, 'tint' => ! $same && count( $products ) > 1 && ! in_array( $id, self::TEXTS, true ) );
		}
		return $rows;
	}

	/** @return array id => array( label, html ) of the attributes that the product shows in its store page. */
	private static function attributes( $p, $parent ) {
		$chosen = $p->is_type( 'variation' ) ? $p->get_attributes() : array();
		$out    = array();
		foreach ( $parent->get_attributes() as $key => $a ) {
			if ( ! $a instanceof WC_Product_Attribute || ( ! $a->get_visible() && empty( $chosen[ $key ] ) ) ) {
				continue;
			}
			if ( $a->is_taxonomy() ) {
				$values = array();
				foreach ( (array) $a->get_terms() as $t ) {
					if ( empty( $chosen[ $key ] ) || $chosen[ $key ] === $t->slug ) {
						$values[] = $t->name;
					}
				}
			} else {
				$values = empty( $chosen[ $key ] ) ? $a->get_options() : array( $chosen[ $key ] );
			}
			$id         = $a->is_taxonomy() ? 'attr:' . $a->get_name() : 'text:' . sanitize_title( $a->get_name() );
			$out[ $id ] = array( wc_attribute_label( $a->get_name(), $parent ), self::nice( implode( ', ', array_map( 'strval', $values ) ) ) );
		}
		return $out;
	}

	/** A single yes or no becomes a sign with a hidden word. */
	private static function nice( $text ) {
		$low = mb_strtolower( trim( $text ) );
		if ( in_array( $low, array( 'yes', 'no', mb_strtolower( __( 'Yes', 'wbw-product-compare' ) ), mb_strtolower( __( 'No', 'wbw-product-compare' ) ) ), true ) ) {
			$yes = in_array( $low, array( 'yes', mb_strtolower( __( 'Yes', 'wbw-product-compare' ) ) ), true );
			return '<span class="wbwpc-' . ( $yes ? 'yes' : 'no' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . ( $yes ? 'M5 12.5 10 17.5 19 7' : 'M7 7l10 10M17 7 7 17' ) . '"/></svg><span class="screen-reader-text">' . esc_html( $yes ? __( 'Yes', 'wbw-product-compare' ) : __( 'No', 'wbw-product-compare' ) ) . '</span></span>';
		}
		return esc_html( $text );
	}

	private static function shorten( $html ) {
		$n    = WBWPC_Options::get( 'words' );
		$html = strip_shortcodes( (string) $html );
		return $n ? esc_html( wp_trim_words( $html, $n ) ) : wp_kses_post( wpautop( $html ) );
	}

	/** @return string|array Html, or array( html, text to compare ). */
	private static function value( $f, $p, $parent ) {
		$id = $parent->get_id();
		switch ( $f['id'] ) {
			case 'cart':
				return WBWPC_Table::cart( $p );
			case 'price':
				$html = $p->get_price_html();
				return array( $html, '' === $html ? '' : wc_get_price_to_display( $p ) . '|' . wp_strip_all_tags( $html ) );
			case 'rating':
				$n = $parent->get_review_count();
				if ( ! wc_review_ratings_enabled() ) {
					return '';
				}
				if ( ! $n ) {
					return array( '<span class="wbwpc-none">' . esc_html__( 'No reviews yet', 'wbw-product-compare' ) . '</span>', '' );
				}
				$avg = (float) $parent->get_average_rating();
				/* translators: 1: rating, 2: number of reviews */
				$text = sprintf( _n( '%1$s of 5, %2$d review', '%1$s of 5, %2$d reviews', $n, 'wbw-product-compare' ), number_format_i18n( $avg, 1 ), $n );
				return array( '<span class="wbwpc-stars" aria-hidden="true"><span style="width:' . round( $avg * 20, 1 ) . '%"></span></span><span class="wbwpc-rate">' . esc_html( $text ) . '</span>', number_format( $avg, 1 ) );
			case 'stock':
				$text = wp_strip_all_tags( $p->get_availability()['availability'] );
				$text = $text ? $text : ( $p->is_in_stock() ? __( 'In stock', 'wbw-product-compare' ) : __( 'Out of stock', 'wbw-product-compare' ) );
				return '<span class="wbwpc-' . ( $p->is_in_stock() ? 'in' : 'out' ) . '">' . esc_html( $text ) . '</span>';
			case 'excerpt':
				return self::shorten( $p->is_type( 'variation' ) && $p->get_description() ? $p->get_description() : $parent->get_short_description() );
			case 'description':
				return self::shorten( $parent->get_description() );
			case 'weight':
				return $p->has_weight() ? esc_html( wc_format_weight( $p->get_weight() ) ) : '';
			case 'size':
				return $p->has_dimensions() ? wp_kses_post( wc_format_dimensions( $p->get_dimensions( false ) ) ) : '';
			case 'sku':
				return wc_product_sku_enabled() ? esc_html( $p->get_sku() ) : '';
			case 'brand':
			case 'cats':
			case 'tags':
				$tax  = array( 'brand' => 'product_brand', 'cats' => 'product_cat', 'tags' => 'product_tag' )[ $f['id'] ];
				$list = taxonomy_exists( $tax ) ? get_the_term_list( $id, $tax, '', ', ' ) : '';
				return is_string( $list ) ? wp_kses_post( $list ) : '';
		}
		// The owner's own field: from this plugin's tab on the product, or from a field that is there already.
		$key = '' !== $f['key'] ? $f['key'] : '_wbwpc_' . substr( $f['id'], 4 );
		$v   = $p->is_type( 'variation' ) ? get_post_meta( $p->get_id(), $key, true ) : '';
		$v   = '' === $v || array() === $v ? get_post_meta( $id, $key, true ) : $v;
		if ( is_array( $v ) ) {
			$v = implode( ', ', array_filter( $v, 'is_scalar' ) );
		}
		$v = is_scalar( $v ) ? trim( (string) $v ) : '';
		return $v !== wp_strip_all_tags( $v ) ? wp_kses_post( $v ) : self::nice( $v );
	}
}
