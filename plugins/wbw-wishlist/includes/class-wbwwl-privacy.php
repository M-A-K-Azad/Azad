<?php
/**
 * WordPress' own tools for personal data: export, erase, and a text for the privacy policy.
 *
 * @package WBWWishlist
 */

defined( 'ABSPATH' ) || exit;

class WBWWL_Privacy {

	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy' ) );
	}

	public static function exporter( $all ) {
		$all['wbw-wishlist'] = array( 'exporter_friendly_name' => __( 'Wishlists', 'wbw-wishlist' ), 'callback' => array( __CLASS__, 'export' ) );
		return $all;
	}

	public static function eraser( $all ) {
		$all['wbw-wishlist'] = array( 'eraser_friendly_name' => __( 'Wishlists', 'wbw-wishlist' ), 'callback' => array( __CLASS__, 'erase' ) );
		return $all;
	}

	public static function export( $email ) {
		global $wpdb;
		$user = get_user_by( 'email', $email );
		$data = array();
		if ( $user && WBWWL_Store::installed() ) {
			// phpcs:ignore WordPress.DB -- own tables.
			foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT i.id, l.name, l.privacy, i.product_id, i.qty, i.added FROM ' . WBWWL_Store::table( 'items' ) . ' i JOIN ' . WBWWL_Store::table( 'lists' ) . ' l ON l.id = i.list_id WHERE l.user_id = %d', $user->ID ) ) as $r ) {
				$data[] = array(
					'group_id'    => 'wbw-wishlist',
					'group_label' => __( 'Wishlists', 'wbw-wishlist' ),
					'item_id'     => 'wbwwl-' . $r->id,
					'data'        => array(
						array( 'name' => __( 'Wishlist', 'wbw-wishlist' ), 'value' => $r->name . ' (' . $r->privacy . ')' ),
						array( 'name' => __( 'Product', 'wbw-wishlist' ), 'value' => get_the_title( $r->product_id ) ),
						array( 'name' => __( 'Quantity', 'wbw-wishlist' ), 'value' => $r->qty ),
						array( 'name' => __( 'Added', 'wbw-wishlist' ), 'value' => $r->added . ' UTC' ),
					),
				);
			}
			$consent = array();
			foreach ( WBWWL_Mail::consent( $user->ID ) as $kind => $time ) {
				$consent[] = array( 'name' => $kind, 'value' => gmdate( 'Y-m-d H:i', $time ) . ' UTC' );
			}
			if ( $consent ) {
				$data[] = array( 'group_id' => 'wbw-wishlist-emails', 'group_label' => __( 'Consent to wishlist emails', 'wbw-wishlist' ), 'item_id' => 'wbwwl-consent', 'data' => $consent );
			}
		}
		return array( 'data' => $data, 'done' => true );
	}

	public static function erase( $email ) {
		$user = get_user_by( 'email', $email );
		if ( $user && WBWWL_Store::installed() ) {
			WBWWL_Store::delete_user( $user->ID );
			foreach ( array( WBWWL_Mail::META, WBWWL_Mail::LAST, 'wbwwl_state' ) as $key ) {
				delete_user_meta( $user->ID, $key );
			}
		}
		return array( 'items_removed' => (bool) $user, 'items_retained' => false, 'messages' => array(), 'done' => true );
	}

	public static function policy() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( 'WBW Wishlist', '<p>' . esc_html__( 'When you save a product to a wishlist, we store the product, the quantity, its price and the date. With an account, the wishlist belongs to your account. Without one, a cookie (wbwwl_guest) lets this browser find it again; the wishlist is deleted some time after your last change. A second cookie (wbwwl_v) keeps the number of saved products. We send emails about your wishlist only if you ask for them, and you can stop them at any time.', 'wbw-wishlist' ) . '</p>' );
		}
	}
}
