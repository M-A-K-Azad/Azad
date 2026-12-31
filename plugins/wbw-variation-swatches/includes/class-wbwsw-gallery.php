<?php
/**
 * More than one picture for each variation.
 * WooCommerce 11.1 and newer have their own field and gallery for this. There, pictures that were added here
 * earlier are handed to WooCommerce, and its own field is used for new ones.
 *
 * @package WBWVariationSwatches
 */

defined( 'ABSPATH' ) || exit;

class WBWSW_Gallery {

	const META = '_wbwsw_gallery';

	public static function init() {
		if ( ! WBWSW_Options::get( 'gallery' ) ) {
			return;
		}
		add_filter( 'woocommerce_available_variation', array( __CLASS__, 'variation' ), 20, 3 );
		add_action( 'woocommerce_product_after_variable_attributes', array( __CLASS__, 'field' ), 10, 3 );
		add_action( 'woocommerce_save_product_variation', array( __CLASS__, 'save' ), 10, 2 );
	}

	private static function native() {
		$native = function_exists( 'wc_get_product_gallery_html' ) && version_compare( WC_VERSION, '11.1', '>=' );
		return (bool) apply_filters( 'wbwsw_native_gallery', $native );
	}

	public static function ids( $variation_id ) {
		$ids = array_map( 'absint', explode( ',', (string) get_post_meta( $variation_id, self::META, true ) ) );
		return array_values( array_filter( array_unique( $ids ), 'wp_attachment_is_image' ) );
	}

	/** Gives the product page the pictures that belong to a variation. */
	public static function variation( $data, $product, $variation ) {
		$ids = is_array( $data ) ? self::ids( $variation->get_id() ) : array();
		if ( ! $ids || ! function_exists( 'wc_get_gallery_image_html' ) ) {
			return $data;
		}
		$ids = array_values( array_unique( array_filter( array_merge( array( (int) $variation->get_image_id() ), $ids ) ) ) );
		if ( self::native() ) {
			if ( empty( $data['gallery_images_html'] ) ) {
				$data['gallery_images_html'] = wc_get_product_gallery_html( $product, $ids );
			}
			return $data;
		}
		$html = '';
		foreach ( $ids as $i => $id ) {
			$html .= wc_get_gallery_image_html( $id, 0 === $i );
		}
		$data['wbwsw_gallery'] = $html;
		return $data;
	}

	public static function field( $loop, $data, $post ) {
		$ids = self::ids( $post->ID );
		if ( ! $ids && self::native() ) {
			return;
		}
		echo '<div class="form-row form-row-full wbwsw-gal"><strong>' . esc_html__( 'More pictures of this variation', 'wbw-variation-swatches' ) . '</strong>';
		echo '<input type="hidden" name="wbwsw_gallery[' . (int) $loop . ']" value="' . esc_attr( implode( ',', $ids ) ) . '"><ul>';
		foreach ( $ids as $id ) {
			echo '<li data-id="' . (int) $id . '">' . wp_get_attachment_image( $id, array( 60, 60 ), false, array( 'alt' => '' ) ) . '<button type="button" class="wbwsw-gal-x" aria-label="' . esc_attr__( 'Remove this picture', 'wbw-variation-swatches' ) . '">×</button></li>';
		}
		echo '</ul><button type="button" class="button wbwsw-gal-add">' . esc_html__( 'Add pictures', 'wbw-variation-swatches' ) . '</button></div>';
	}

	/** WooCommerce has checked the nonce and the right to edit before this runs. */
	public static function save( $id, $i ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! isset( $_POST['wbwsw_gallery'][ $i ] ) || ! is_string( $_POST['wbwsw_gallery'][ $i ] ) || ! current_user_can( 'edit_products' ) ) {
			return;
		}
		$ids = array_filter( array_map( 'absint', explode( ',', wp_unslash( $_POST['wbwsw_gallery'][ $i ] ) ) ), 'wp_attachment_is_image' ); // phpcs:ignore
		if ( $ids ) {
			update_post_meta( $id, self::META, implode( ',', array_unique( $ids ) ) );
		} else {
			delete_post_meta( $id, self::META );
		}
	}
}
