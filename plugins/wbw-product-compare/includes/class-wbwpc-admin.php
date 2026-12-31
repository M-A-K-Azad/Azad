<?php
/**
 * The Compare tab of a product, and the choices of a product category.
 *
 * @package WBWProductCompare
 */

defined( 'ABSPATH' ) || exit;

class WBWPC_Admin {

	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'product_save' ) );
		add_action( 'product_cat_add_form_fields', array( __CLASS__, 'cat_add' ) );
		add_action( 'product_cat_edit_form_fields', array( __CLASS__, 'cat_edit' ) );
		add_action( 'created_product_cat', array( __CLASS__, 'cat_save' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'cat_save' ) );
	}

	private static function choices() {
		return array(
			''    => __( 'As in the general settings', 'wbw-product-compare' ),
			'yes' => __( 'Show', 'wbw-product-compare' ),
			'no'  => __( 'Hide', 'wbw-product-compare' ),
		);
	}

	/* ------------------------------------------------------------ products */

	public static function tab( $tabs ) {
		$tabs['wbwpc'] = array( 'label' => __( 'Compare', 'wbw-product-compare' ), 'target' => 'wbwpc_product_data', 'class' => array(), 'priority' => 75 );
		return $tabs;
	}

	public static function panel() {
		global $post;
		echo '<div id="wbwpc_product_data" class="panel woocommerce_options_panel hidden"><div class="options_group">';
		woocommerce_wp_select( array( 'id' => 'wbwpc_show', 'label' => __( 'Compare button', 'wbw-product-compare' ), 'options' => array( '' => __( 'As in its categories', 'wbw-product-compare' ) ) + self::choices(), 'value' => (string) get_post_meta( $post->ID, '_wbwpc_show', true ) ) );
		echo '</div><div class="options_group">';
		$own = WBWPC_Fields::own();
		foreach ( $own as $id => $f ) {
			$key = substr( $id, 4 );
			woocommerce_wp_text_input( array( 'id' => 'wbwpc_own_' . $key, 'name' => 'wbwpc_own[' . $key . ']', 'label' => esc_html( $f['label'] ), 'value' => (string) get_post_meta( $post->ID, '_wbwpc_' . $key, true ) ) );
		}
		echo '<p>' . esc_html( $own ? __( 'These rows are only in the comparison. Write “yes” or “no” to get a sign.', 'wbw-product-compare' ) : __( 'You can add your own rows to the comparison, such as “Warranty”, and fill them in here.', 'wbw-product-compare' ) ) . ' <a href="' . esc_url( WBWPC_Settings::url() ) . '#fields">' . esc_html__( 'Edit the rows', 'wbw-product-compare' ) . '</a></p></div></div>';
	}

	public static function product_save( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checked it before this action.
		if ( isset( $_POST['wbwpc_show'] ) ) {
			$v = sanitize_key( wp_unslash( $_POST['wbwpc_show'] ) );
			if ( 'yes' === $v || 'no' === $v ) {
				$product->update_meta_data( '_wbwpc_show', $v );
			} else {
				$product->delete_meta_data( '_wbwpc_show' );
			}
		}
		$in = isset( $_POST['wbwpc_own'] ) && is_array( $_POST['wbwpc_own'] ) ? wp_unslash( $_POST['wbwpc_own'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- below.
		// phpcs:enable
		foreach ( WBWPC_Fields::own() as $id => $f ) {
			$key = substr( $id, 4 );
			if ( isset( $in[ $key ] ) && is_string( $in[ $key ] ) ) {
				$v = trim( wp_kses_post( $in[ $key ] ) );
				if ( '' !== $v ) {
					$product->update_meta_data( '_wbwpc_' . $key, $v );
				} else {
					$product->delete_meta_data( '_wbwpc_' . $key );
				}
			}
		}
	}

	/* ------------------------------------------------------------ categories */

	private static function cat_select( $now ) {
		$html = wp_nonce_field( 'wbwpc_cat', 'wbwpc_cat_nonce', false, false ) . '<select name="wbwpc_show" id="wbwpc_show">';
		foreach ( self::choices() as $v => $label ) {
			$html .= '<option value="' . $v . '"' . selected( $now, $v, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $html . '</select><p class="description">' . esc_html__( 'For the products of this category and its subcategories.', 'wbw-product-compare' ) . '</p>';
	}

	private static function cat_attributes( $now ) {
		$html = '';
		foreach ( wc_get_attribute_taxonomies() as $a ) {
			$name  = wc_attribute_taxonomy_name( $a->attribute_name );
			$html .= '<label style="display:inline-block;margin:0 14px 6px 0"><input type="checkbox" name="wbwpc_attrs[]" value="' . esc_attr( $name ) . '"' . checked( in_array( $name, $now, true ), true, false ) . '> ' . esc_html( $a->attribute_label ? $a->attribute_label : $a->attribute_name ) . '</label>';
		}
		return ( $html ? $html : esc_html__( 'This store has no global attributes yet.', 'wbw-product-compare' ) ) . '<p class="description">' . esc_html__( 'When only products with such a choice are compared, the table shows only these attributes. Tick nothing to show all.', 'wbw-product-compare' ) . '</p>';
	}

	public static function cat_add() {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the two functions.
		echo '<div class="form-field"><label for="wbwpc_show">' . esc_html__( 'Compare button', 'wbw-product-compare' ) . '</label>' . self::cat_select( '' ) . '</div><div class="form-field"><strong>' . esc_html__( 'Attributes to compare', 'wbw-product-compare' ) . '</strong><br>' . self::cat_attributes( array() ) . '</div>';
	}

	public static function cat_edit( $term ) {
		$now = get_term_meta( $term->term_id, 'wbwpc_attrs', true );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the two functions.
		echo '<tr class="form-field"><th scope="row"><label for="wbwpc_show">' . esc_html__( 'Compare button', 'wbw-product-compare' ) . '</label></th><td>' . self::cat_select( (string) get_term_meta( $term->term_id, 'wbwpc_show', true ) ) . '</td></tr><tr class="form-field"><th scope="row">' . esc_html__( 'Attributes to compare', 'wbw-product-compare' ) . '</th><td>' . self::cat_attributes( is_array( $now ) ? $now : array() ) . '</td></tr>';
	}

	public static function cat_save( $term_id ) {
		if ( ! isset( $_POST['wbwpc_show'], $_POST['wbwpc_cat_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwpc_cat_nonce'] ), 'wbwpc_cat' ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		$v = sanitize_key( wp_unslash( $_POST['wbwpc_show'] ) );
		if ( 'yes' === $v || 'no' === $v ) {
			update_term_meta( $term_id, 'wbwpc_show', $v );
		} else {
			delete_term_meta( $term_id, 'wbwpc_show' );
		}
		$in    = isset( $_POST['wbwpc_attrs'] ) && is_array( $_POST['wbwpc_attrs'] ) ? array_filter( wp_unslash( $_POST['wbwpc_attrs'] ), 'is_string' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only names of existing attributes are kept.
		$attrs = array_values( array_intersect( wc_get_attribute_taxonomy_names(), $in ) );
		if ( $attrs ) {
			update_term_meta( $term_id, 'wbwpc_attrs', $attrs );
		} else {
			delete_term_meta( $term_id, 'wbwpc_attrs' );
		}
	}
}
