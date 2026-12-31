<?php
/**
 * Product data → Badges: the choices of a single product.
 *
 * @package WBWProductBadges
 */

defined( 'ABSPATH' ) || exit;

class WBWPB_Admin {

	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
	}

	public static function tab( $tabs ) {
		$tabs['wbwpb'] = array(
			'label'    => __( 'Badges', 'wbw-product-badges' ),
			'target'   => 'wbwpb_panel',
			'class'    => array(),
			'priority' => 75,
		);
		return $tabs;
	}

	public static function panel() {
		global $post;
		$own  = WBWPB_Rules::own( $post->ID );
		$same = array( '' => __( 'As in the design', 'wbw-product-badges' ) );
		$like = array( '' => __( 'Standard', 'wbw-product-badges' ) );
		foreach ( WBWPB_Badges::all() as $b ) {
			$like[ $b['id'] ] = '' !== $b['name'] ? $b['name'] : ( '' !== $b['text'] ? $b['text'] : WBWPB_Badges::hints()[ $b['when'] ] );
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".wbwpb_color").wpColorPicker();});' );
		echo '<div id="wbwpb_panel" class="panel woocommerce_options_panel hidden"><div class="options_group">';
		wp_nonce_field( 'wbwpb_product', 'wbwpb_nonce', false );
		woocommerce_wp_select( array( 'id' => 'wbwpb_mode', 'label' => __( 'Badges on this product', 'wbw-product-badges' ), 'value' => $own['mode'], 'options' => array( '' => __( 'All that fit it', 'wbw-product-badges' ), 'only' => __( 'Only the badge written below', 'wbw-product-badges' ), 'none' => __( 'None', 'wbw-product-badges' ) ) ) );
		echo '</div><div class="options_group">';
		woocommerce_wp_text_input( array( 'id' => 'wbwpb_text', 'label' => __( 'A badge for this product', 'wbw-product-badges' ), 'value' => $own['text'], 'custom_attributes' => array( 'maxlength' => 120 ), 'description' => __( 'For example: Signed by the author. Can hold {percent}, {amount}, {stock}, {sold} and {price}. Empty: no badge of its own.', 'wbw-product-badges' ), 'desc_tip' => true ) );
		woocommerce_wp_select( array( 'id' => 'wbwpb_like', 'label' => __( 'Design', 'wbw-product-badges' ), 'value' => $own['like'], 'options' => $like, 'description' => __( 'Looks like this badge of your list.', 'wbw-product-badges' ), 'desc_tip' => true ) );
		woocommerce_wp_text_input( array( 'id' => 'wbwpb_bg', 'label' => __( 'Background', 'wbw-product-badges' ), 'value' => $own['bg'], 'class' => 'wbwpb_color' ) );
		woocommerce_wp_text_input( array( 'id' => 'wbwpb_color', 'label' => __( 'Text colour', 'wbw-product-badges' ), 'value' => $own['color'], 'class' => 'wbwpb_color' ) );
		woocommerce_wp_select( array( 'id' => 'wbwpb_place', 'label' => __( 'Place on the picture', 'wbw-product-badges' ), 'value' => $own['place'], 'options' => $same + WBWPB_Badges::places() ) );
		woocommerce_wp_text_input( array( 'id' => 'wbwpb_from', 'label' => __( 'Show it from', 'wbw-product-badges' ), 'value' => $own['from'], 'type' => 'datetime-local' ) );
		woocommerce_wp_text_input( array( 'id' => 'wbwpb_till', 'label' => __( 'Show it until', 'wbw-product-badges' ), 'value' => $own['till'], 'type' => 'datetime-local' ) );
		echo '</div></div>';
	}

	public static function save( $product ) {
		if ( ! isset( $_POST['wbwpb_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwpb_nonce'] ), 'wbwpb_product' ) ) {
			return;
		}
		$in = array();
		foreach ( array( 'mode', 'text', 'like', 'bg', 'color', 'place', 'from', 'till' ) as $key ) {
			$in[ $key ] = isset( $_POST[ 'wbwpb_' . $key ] ) && is_string( $_POST[ 'wbwpb_' . $key ] ) ? trim( wp_unslash( $_POST[ 'wbwpb_' . $key ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is checked below.
		}
		$own = array_filter(
			array(
				'mode'  => in_array( $in['mode'], array( 'only', 'none' ), true ) ? $in['mode'] : '',
				'text'  => WBWPB_Badges::clean( array( 'text' => $in['text'] ) )['text'],
				'like'  => sanitize_key( $in['like'] ),
				'bg'    => (string) sanitize_hex_color( $in['bg'] ),
				'color' => (string) sanitize_hex_color( $in['color'] ),
				'place' => isset( WBWPB_Badges::places()[ $in['place'] ] ) ? $in['place'] : '',
				'from'  => WBWPB_Badges::date( $in['from'] ),
				'till'  => WBWPB_Badges::date( $in['till'] ),
			),
			'strlen'
		);
		if ( $own ) {
			$product->update_meta_data( '_wbwpb', $own );
		} else {
			$product->delete_meta_data( '_wbwpb' );
		}
	}
}
