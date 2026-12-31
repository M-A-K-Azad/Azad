<?php
/**
 * WordPress' own tools for personal data: export, erase, and a text for the privacy policy.
 *
 * @package WBWProductCompare
 */

defined( 'ABSPATH' ) || exit;

class WBWPC_Privacy {

	const KEYS = array( 'wbwpc_list', 'wbwpc_saved', 'wbwpc_history' );

	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy' ) );
	}

	public static function exporter( $all ) {
		$all['wbw-product-compare'] = array( 'exporter_friendly_name' => __( 'Product comparisons', 'wbw-product-compare' ), 'callback' => array( __CLASS__, 'export' ) );
		return $all;
	}

	public static function eraser( $all ) {
		$all['wbw-product-compare'] = array( 'eraser_friendly_name' => __( 'Product comparisons', 'wbw-product-compare' ), 'callback' => array( __CLASS__, 'erase' ) );
		return $all;
	}

	public static function export( $email ) {
		$user = get_user_by( 'email', $email );
		$data = array();
		$list = array();
		if ( $user ) {
			$now = get_user_meta( $user->ID, 'wbwpc_list', true );
			if ( is_array( $now ) && ! empty( $now[1] ) ) {
				$list[] = array( __( 'Current comparison', 'wbw-product-compare' ), $now[1], $now[0] );
			}
			foreach ( array( 'wbwpc_saved', 'wbwpc_history' ) as $key ) {
				foreach ( array_filter( (array) get_user_meta( $user->ID, $key, true ), 'is_array' ) as $s ) {
					$list[] = array( isset( $s['name'] ) ? $s['name'] : __( 'Earlier comparison', 'wbw-product-compare' ), $s['ids'], $s['t'] );
				}
			}
		}
		foreach ( $list as $n => $l ) {
			$names = array();
			foreach ( explode( '_', $l[1] ) as $key ) {
				$ids     = explode( '-', $key );
				$names[] = get_the_title( (int) end( $ids ) );
			}
			$data[] = array(
				'group_id'    => 'wbw-product-compare',
				'group_label' => __( 'Product comparisons', 'wbw-product-compare' ),
				'item_id'     => 'wbwpc-' . $n,
				'data'        => array(
					array( 'name' => __( 'Name', 'wbw-product-compare' ), 'value' => $l[0] ),
					array( 'name' => __( 'Products', 'wbw-product-compare' ), 'value' => implode( ', ', array_filter( $names ) ) ),
					array( 'name' => __( 'Date', 'wbw-product-compare' ), 'value' => gmdate( 'Y-m-d H:i', (int) $l[2] ) . ' UTC' ),
				),
			);
		}
		return array( 'data' => $data, 'done' => true );
	}

	public static function erase( $email ) {
		$user = get_user_by( 'email', $email );
		$gone = false;
		foreach ( $user ? self::KEYS : array() as $key ) {
			$gone = delete_user_meta( $user->ID, $key ) || $gone;
		}
		return array( 'items_removed' => $gone, 'items_retained' => false, 'messages' => array(), 'done' => true );
	}

	public static function policy() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( 'WBW Product Compare', '<p>' . esc_html__( 'When you compare products, a cookie (wbwpc) keeps the numbers of these products in your browser. It holds nothing about you. If you are logged in, your account also keeps your current comparison, the comparisons you save and your ten latest ones, so you find them again on your other devices. You can delete them on the comparison page.', 'wbw-product-compare' ) . '</p>' );
		}
	}
}
