<?php
/**
 * Puts the badges on the pictures: product lists, product pages, blocks, WBW Quick View and the shortcode.
 *
 * @package WBWProductBadges
 */

defined( 'ABSPATH' ) || exit;

class WBWPB_Show {

	/** Product number => true when the badges of this card are already printed by a block. */
	private static $done = array();

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'files' ), 15 );
		add_shortcode( 'wbw_product_badges', array( __CLASS__, 'shortcode' ) );
		if ( ! WBWPB_Options::get( 'enabled' ) ) {
			return;
		}
		add_filter( 'body_class', array( __CLASS__, 'body' ) );
		add_action( 'woocommerce_before_shop_loop_item', array( __CLASS__, 'loop' ), 3 );
		add_filter( 'render_block_woocommerce/product-image', array( __CLASS__, 'loop_block' ), 11, 3 );
		add_filter( 'woocommerce_blocks_product_grid_item_html', array( __CLASS__, 'grid_block' ), 11, 3 );
		if ( WBWPB_Options::get( 'on_single' ) ) {
			add_action( 'woocommerce_product_thumbnails', array( __CLASS__, 'single' ), 40 );
			add_filter( 'render_block_woocommerce/product-gallery', array( __CLASS__, 'single_block' ), 11, 3 );
		}
		if ( WBWPB_Options::get( 'on_quick' ) ) {
			add_action( 'wbwqv_enqueue', array( __CLASS__, 'enqueue' ) );
			add_filter( 'wbwqv_content', array( __CLASS__, 'quick' ), 10, 2 );
		}
	}

	/** Are badges wanted in the lists of this kind of page? */
	private static function here() {
		if ( is_product() ) {
			$key = 'on_product';
		} elseif ( is_search() ) {
			$key = 'on_search';
		} elseif ( is_shop() ) {
			$key = 'on_shop';
		} elseif ( is_product_taxonomy() ) {
			$key = 'on_cats';
		} else {
			$key = 'on_other';
		}
		return (bool) WBWPB_Options::get( $key );
	}

	/** Classes that hide the theme's own badges where ours are shown. */
	public static function body( $classes ) {
		$lists = self::here();
		if ( WBWPB_Options::get( 'no_sale' ) ) {
			$classes[] = $lists ? 'wbwpb-nl' : '';
			$classes[] = WBWPB_Options::get( 'on_single' ) ? 'wbwpb-ns' : '';
		}
		$classes[] = $lists && WBWPB_Options::get( 'no_sold' ) ? 'wbwpb-no' : '';
		return array_filter( $classes );
	}

	/* ------------------------------------------------------------ markup */

	/** @param string $class wbwpb-over (laid over the picture) or wbwpb-inline. */
	public static function html( $product, $zone, $class ) {
		$groups = array();
		foreach ( WBWPB_Rules::of( $product, $zone ) as $item ) {
			list( $b, $text ) = $item;
			$attr = '';
			if ( '' !== $b['till'] ) {
				$end   = date_create_immutable_from_format( '!Y-m-d\TH:i', $b['till'], wp_timezone() );
				$attr .= $end ? ' data-end="' . $end->getTimestamp() . '"' : ''; // A cached page takes it away in time.
			}
			if ( 'single' === $zone && $product->is_type( 'variable' ) && ( 'sale' === $b['when'] || preg_match( '/\{(percent|amount)\}/', $b['text'] ) ) ) {
				// The badge follows the chosen variation; the other words keep their values.
				$fixed = WBWPB_Rules::text( array( 'text' => strtr( '' !== $b['text'] ? $b['text'] : WBWPB_Badges::hints()['sale'], array( '{percent}' => '[[p]]', '{amount}' => '[[a]]', '{upto}' => '' ) ) ) + $b, $product );
				$attr .= ' data-t="' . esc_attr( trim( (string) $fixed ) ) . '"';
			}
			$place              = 'ribbon' === $b['shape'] && in_array( $b['place'], array( 'tc', 'cc', 'bc' ), true ) ? 'tl' : $b['place'];
			$groups[ $place ][] = WBWPB_Badges::html( $b, $text, $attr );
		}
		if ( ! $groups ) {
			return '';
		}
		self::enqueue();
		$html = '';
		foreach ( $groups as $place => $list ) {
			$html .= 'wbwpb-inline' === $class ? implode( '', $list ) : '<span class="wbwpb-at wbwpb-' . $place . '">' . implode( '', $list ) . '</span>';
		}
		return '<div class="wbwpb ' . esc_attr( $class ) . '">' . $html . '</div>';
	}

	private static function loop_html( $product ) {
		return $product instanceof WC_Product && self::here() ? self::html( $product, 'lists', 'wbwpb-over' ) : '';
	}

	public static function loop() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		if ( isset( self::$done[ $product->get_id() ] ) ) {
			unset( self::$done[ $product->get_id() ] );
			return;
		}
		echo self::loop_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWPB_Badges::html().
	}

	/** Puts $add before the last closing div, so it stays inside the block. */
	private static function inside( $html, $add ) {
		$at = strrpos( $html, '</div>' );
		return ! $add || false === $at ? $html : substr_replace( $html, $add, $at, 0 );
	}

	public static function loop_block( $html, $block, $instance ) {
		$id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;
		$p  = $id && '' !== trim( $html ) ? wc_get_product( $id ) : null;
		if ( ! $p || ( is_product() && get_queried_object_id() === $p->get_id() ) ) {
			return $html;
		}
		$add = self::loop_html( $p );
		if ( ! $add ) {
			return $html;
		}
		self::$done[ $id ] = true;
		return '<div class="wbwpb-pic">' . $html . $add . '</div>';
	}

	/** The older product blocks: best sellers, on sale, by category and so on. */
	public static function grid_block( $html, $data, $product ) {
		$at = strrpos( $html, '</li>' );
		return false === $at ? $html : substr_replace( $html, self::loop_html( $product ), $at, 0 );
	}

	/** Inside the gallery template, so it also works where a builder prints only the gallery. The script moves it out of the slides. */
	public static function single() {
		global $product;
		if ( $product instanceof WC_Product ) {
			echo self::html( $product, 'single', 'wbwpb-over wbwpb-main' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWPB_Badges::html().
		}
	}

	public static function single_block( $html, $block, $instance ) {
		$p = wc_get_product( isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : get_the_ID() );
		return $p ? self::inside( $html, self::html( $p, 'single', 'wbwpb-over wbwpb-main' ) ) : $html;
	}

	/** The popup of WBW Quick View. */
	public static function quick( $html, $product ) {
		$add = self::html( $product, 'single', 'wbwpb-fill' );
		if ( WBWPB_Options::get( 'no_sale' ) ) {
			$html = preg_replace( '#<div class="wbwqv-sale">.*?</div>#s', '', $html, 1 );
		}
		return $add ? preg_replace_callback(
			'#<div class="wbwqv-stage"><img [^>]*>#',
			static function ( $m ) use ( $add ) {
				return $m[0] . $add;
			},
			$html,
			1
		) : $html;
	}

	/** [wbw_product_badges id="12"], or without id for the product of the card or page. */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'wbw_product_badges' );
		$p    = wc_get_product( absint( $atts['id'] ) ? absint( $atts['id'] ) : get_the_ID() );
		return $p && ( 'publish' === $p->get_status() || current_user_can( 'read_post', $p->get_id() ) ) && ! post_password_required( $p->get_id() ) ? self::html( $p, 'single', 'wbwpb-inline' ) : '';
	}

	/* ------------------------------------------------------------ files */

	public static function files() {
		wp_register_style( 'wbwpb', WBWPB_URL . 'assets/badges.css', array(), WBWPB_VERSION );
		wp_add_inline_style( 'wbwpb', WBWPB_Options::css() );
		wp_register_script( 'wbwpb', WBWPB_URL . 'assets/badges.js', array( 'jquery' ), WBWPB_VERSION, true );
		wp_add_inline_script(
			'wbwpb',
			'window.WBWPB=' . wp_json_encode(
				array(
					'round'  => WBWPB_Options::get( 'round' ),
					'symbol' => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
					'format' => html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ),
					'places' => wc_get_price_decimals(),
					'point'  => wc_get_price_decimal_separator(),
					'comma'  => wc_get_price_thousand_separator(),
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
		if ( WBWPB_Options::get( 'enabled' ) && is_woocommerce() ) {
			self::enqueue(); // In the head, so the badges do not jump.
		}
	}

	public static function enqueue() {
		if ( ! did_action( 'wp_enqueue_scripts' ) || ( doing_action( 'wp_enqueue_scripts' ) && ! wp_script_is( 'wbwpb', 'registered' ) ) ) {
			if ( ! has_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) ) ) {
				add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 ); // Block themes make the page before its head.
			}
			return;
		}
		wp_enqueue_style( 'wbwpb' );
		wp_enqueue_script( 'wbwpb' );
	}
}
