<?php
/**
 * Choices on products and categories.
 *
 * @package WBWQuickView
 */

defined( 'ABSPATH' ) || exit;

class WBWQV_Admin {

	public static function init() {
		add_action( 'woocommerce_product_options_advanced', array( __CLASS__, 'product_field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'product_save' ) );
		add_action( 'product_cat_add_form_fields', array( __CLASS__, 'cat_add' ) );
		add_action( 'product_cat_edit_form_fields', array( __CLASS__, 'cat_edit' ) );
		add_action( 'created_product_cat', array( __CLASS__, 'cat_save' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'cat_save' ) );
	}

	private static function choices() {
		return array(
			''    => __( 'As in the general settings', 'wbw-quick-view' ),
			'yes' => __( 'Show', 'wbw-quick-view' ),
			'no'  => __( 'Hide', 'wbw-quick-view' ),
		);
	}

	/* ------------------------------------------------------------ products and categories */

	public static function product_field() {
		global $post;
		echo '<div class="options_group">';
		woocommerce_wp_select( array( 'id' => 'wbwqv_show', 'label' => __( 'Quick view button', 'wbw-quick-view' ), 'options' => array( '' => __( 'As in its categories', 'wbw-quick-view' ) ) + self::choices(), 'value' => (string) get_post_meta( $post->ID, '_wbwqv_show', true ) ) );
		echo '</div>';
	}

	public static function product_save( $product ) {
		if ( isset( $_POST['wbwqv_show'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked it before this action.
			$v = sanitize_key( wp_unslash( $_POST['wbwqv_show'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( 'yes' === $v || 'no' === $v ) {
				$product->update_meta_data( '_wbwqv_show', $v );
			} else {
				$product->delete_meta_data( '_wbwqv_show' );
			}
		}
	}

	private static function cat_select( $now ) {
		$html = wp_nonce_field( 'wbwqv_cat', 'wbwqv_cat_nonce', false, false ) . '<select name="wbwqv_show" id="wbwqv_show">';
		foreach ( self::choices() as $v => $label ) {
			$html .= '<option value="' . $v . '"' . selected( $now, $v, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $html . '</select><p class="description">' . esc_html__( 'For the products of this category and its subcategories.', 'wbw-quick-view' ) . '</p>';
	}

	public static function cat_add() {
		echo '<div class="form-field"><label for="wbwqv_show">' . esc_html__( 'Quick view button', 'wbw-quick-view' ) . '</label>' . self::cat_select( '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function cat_edit( $term ) {
		echo '<tr class="form-field"><th scope="row"><label for="wbwqv_show">' . esc_html__( 'Quick view button', 'wbw-quick-view' ) . '</label></th><td>' . self::cat_select( (string) get_term_meta( $term->term_id, 'wbwqv_show', true ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function cat_save( $term_id ) {
		if ( ! isset( $_POST['wbwqv_show'], $_POST['wbwqv_cat_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwqv_cat_nonce'] ), 'wbwqv_cat' ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		$v = sanitize_key( wp_unslash( $_POST['wbwqv_show'] ) );
		if ( 'yes' === $v || 'no' === $v ) {
			update_term_meta( $term_id, 'wbwqv_show', $v );
		} else {
			delete_term_meta( $term_id, 'wbwqv_show' );
		}
	}
}
