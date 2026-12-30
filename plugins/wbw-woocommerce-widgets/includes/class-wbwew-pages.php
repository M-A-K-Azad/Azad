<?php
/**
 * Product pages that are designed in Elementor's free version.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

class WBWEW_Pages {

	public static $tpl = 0;

	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'choose' ), 99 );
	}

	/** The template for a product: the first rule for one of its categories, else the first rule for all products. A rule with categories also fits products in their subcategories. */
	public static function find( $id ) {
		$cats = null;
		$rest = 0;
		foreach ( WBWEW_Options::get( 'pages' ) as $r ) {
			if ( 'publish' !== get_post_status( $r['tpl'] ) || 'elementor_library' !== get_post_type( $r['tpl'] ) ) {
				continue;
			}
			if ( ! $r['cats'] ) {
				$rest = $rest ? $rest : $r['tpl'];
				continue;
			}
			if ( null === $cats ) {
				$cats = wc_get_product_term_ids( $id, 'product_cat' );
				foreach ( $cats as $c ) {
					$cats = array_merge( $cats, get_ancestors( $c, 'product_cat', 'taxonomy' ) );
				}
			}
			if ( array_intersect( $cats, $r['cats'] ) ) {
				return $r['tpl'];
			}
		}
		return $rest;
	}

	public static function choose( $file ) {
		if ( ! is_singular( 'product' ) || is_embed() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			return $file;
		}
		self::$tpl = (int) apply_filters( 'wbwew_product_template', self::find( get_queried_object_id() ), get_queried_object_id() );
		if ( ! self::$tpl ) {
			return $file;
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'styles' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body' ) );
		return WBWEW_DIR . 'templates/product.php';
	}

	public static function styles() {
		\Elementor\Plugin::$instance->frontend->enqueue_styles();
		$css = \Elementor\Core\Files\CSS\Post::create( self::$tpl );
		$css->enqueue();
	}

	public static function body( $c ) {
		return array_merge( $c, array( 'wbwew-product-page', 'elementor-page', 'elementor-page-' . self::$tpl ) );
	}

	/** The content between header and footer. */
	public static function html() {
		$html = '';
		while ( have_posts() ) {
			the_post();
			global $product;
			$product = wc_get_product( get_the_ID() );
			ob_start();
			do_action( 'woocommerce_before_single_product' ); // Notices, and what other plugins add.
			if ( post_password_required() ) {
				echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				echo '<div id="product-' . (int) get_the_ID() . '" class="' . esc_attr( implode( ' ', wc_get_product_class( 'wbwew-page', $product ) ) ) . '">' . WBWEW_Card::template( self::$tpl, false ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by Elementor.
				if ( WC()->structured_data ) {
					WC()->structured_data->generate_product_data( $product );
				}
			}
			do_action( 'woocommerce_after_single_product' );
			$html .= ob_get_clean();
		}
		return $html;
	}
}
