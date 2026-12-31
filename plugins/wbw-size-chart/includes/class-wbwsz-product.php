<?php
/**
 * Product data → Size chart: the choice of a single product.
 *
 * @package WBWSizeChart
 */

defined( 'ABSPATH' ) || exit;

class WBWSZ_Product {

	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
	}

	public static function tab( $tabs ) {
		$tabs['wbwsz'] = array(
			'label'    => __( 'Size chart', 'wbw-size-chart' ),
			'target'   => 'wbwsz_panel',
			'class'    => array(),
			'priority' => 76,
		);
		return $tabs;
	}

	public static function panel() {
		global $post;
		$own = WBWSZ_Charts::own( $post->ID );
		$fit = array();
		foreach ( WBWSZ_Charts::all() as $c ) {
			if ( $c['on'] && WBWSZ_Charts::fits( $c, $post->ID ) ) {
				$fit[] = $c['title'];
			}
		}
		echo '<div id="wbwsz_panel" class="panel woocommerce_options_panel hidden"><div class="options_group">';
		wp_nonce_field( 'wbwsz_product', 'wbwsz_nonce', false );
		woocommerce_wp_select( array( 'id' => 'wbwsz_mode', 'label' => __( 'Size chart', 'wbw-size-chart' ), 'value' => $own['mode'], 'options' => array( '' => __( 'By the rules of my charts', 'wbw-size-chart' ), 'pick' => __( 'The charts chosen below', 'wbw-size-chart' ), 'none' => __( 'None', 'wbw-size-chart' ) ) ) );
		echo '<p class="form-field"><label for="wbwsz_ids">' . esc_html__( 'Charts', 'wbw-size-chart' ) . '</label><select multiple id="wbwsz_ids" name="wbwsz_ids[]" class="wc-enhanced-select" style="width:50%" data-placeholder="' . esc_attr__( 'Choose charts…', 'wbw-size-chart' ) . '">';
		foreach ( WBWSZ_Charts::all() as $c ) {
			echo '<option value="' . (int) $c['id'] . '"' . selected( in_array( $c['id'], $own['ids'], true ), true, false ) . '>' . esc_html( $c['title'] . ( $c['on'] ? '' : ' (' . __( 'off', 'wbw-size-chart' ) . ')' ) ) . '</option>';
		}
		echo '</select></p><p class="form-field"><span class="description" style="margin-inline-start:0">';
		/* translators: %s: names of size charts */
		echo esc_html( $fit ? sprintf( __( 'By the rules this product has: %s', 'wbw-size-chart' ), implode( ', ', $fit ) ) : __( 'By the rules this product has no chart now.', 'wbw-size-chart' ) );
		echo ' <a href="' . esc_url( WBWSZ_Settings::url() ) . '">' . esc_html__( 'Edit size charts', 'wbw-size-chart' ) . '</a></span></p></div></div>';
	}

	public static function save( $product ) {
		if ( ! isset( $_POST['wbwsz_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwsz_nonce'] ), 'wbwsz_product' ) ) {
			return;
		}
		$mode = isset( $_POST['wbwsz_mode'] ) && is_string( $_POST['wbwsz_mode'] ) ? sanitize_key( $_POST['wbwsz_mode'] ) : '';
		$ids  = isset( $_POST['wbwsz_ids'] ) && is_array( $_POST['wbwsz_ids'] ) ? array_values( array_filter( array_map( 'absint', $_POST['wbwsz_ids'] ) ) ) : array();
		if ( in_array( $mode, array( 'pick', 'none' ), true ) || $ids ) {
			$product->update_meta_data( WBWSZ_Charts::OWN, array( 'mode' => in_array( $mode, array( 'pick', 'none' ), true ) ? $mode : '', 'ids' => $ids ) );
		} else {
			$product->delete_meta_data( WBWSZ_Charts::OWN );
		}
	}
}
