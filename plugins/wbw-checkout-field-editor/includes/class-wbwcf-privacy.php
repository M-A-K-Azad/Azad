<?php
/**
 * WordPress' own tools for personal data: export, erase, and a text for the privacy policy.
 *
 * @package WBWCheckoutFieldEditor
 */

defined( 'ABSPATH' ) || exit;

class WBWCF_Privacy {

	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
		add_action( 'woocommerce_privacy_remove_order_personal_data', array( __CLASS__, 'clear' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy' ) );
	}

	public static function exporter( $all ) {
		$all['wbw-checkout-field-editor'] = array( 'exporter_friendly_name' => __( 'Checkout answers', 'wbw-checkout-field-editor' ), 'callback' => array( __CLASS__, 'export' ) );
		return $all;
	}

	public static function eraser( $all ) {
		$all['wbw-checkout-field-editor'] = array( 'eraser_friendly_name' => __( 'Checkout answers', 'wbw-checkout-field-editor' ), 'callback' => array( __CLASS__, 'erase' ) );
		return $all;
	}

	private static function orders( $email, $page ) {
		return wc_get_orders( array( 'billing_email' => $email, 'limit' => 20, 'page' => max( 1, (int) $page ), 'orderby' => 'ID', 'order' => 'ASC' ) );
	}

	public static function export( $email, $page = 1 ) {
		$orders = self::orders( $email, $page );
		$data   = array();
		foreach ( $orders as $order ) {
			$rows = array();
			foreach ( WBWCF_Order::items( $order ) as $i ) {
				$rows[] = array( 'name' => $i['label'], 'value' => empty( $i['files'] ) ? $i['value'] : implode( ', ', array_map( static function ( $x ) use ( $order ) {
					return $x['name'] . ' ' . WBWCF_Files::url( $order, $x['token'] );
				}, $i['files'] ) ) );
			}
			if ( $rows ) {
				$data[] = array( 'group_id' => 'wbwcf', 'group_label' => __( 'Checkout answers', 'wbw-checkout-field-editor' ), 'item_id' => 'wbwcf-' . $order->get_id(), 'data' => array_merge( array( array( 'name' => __( 'Order', 'wbw-checkout-field-editor' ), 'value' => $order->get_order_number() ) ), $rows ) );
			}
		}
		$user = 1 === (int) $page ? get_user_by( 'email', $email ) : null;
		$kept = $user ? get_user_meta( $user->ID, WBWCF_Rules::SESSION, true ) : null;
		if ( is_array( $kept ) && $kept ) {
			$rows = array();
			foreach ( $kept as $id => $v ) {
				$rows[] = array( 'name' => $id, 'value' => implode( ', ', (array) $v ) );
			}
			$data[] = array( 'group_id' => 'wbwcf', 'group_label' => __( 'Checkout answers', 'wbw-checkout-field-editor' ), 'item_id' => 'wbwcf-kept', 'data' => $rows );
		}
		return array( 'data' => $data, 'done' => count( $orders ) < 20 );
	}

	/** Follows WooCommerce's own choice about orders: they are only cleaned when the store allows it. */
	public static function erase( $email, $page = 1 ) {
		$user   = 1 === (int) $page ? get_user_by( 'email', $email ) : null;
		$gone   = $user ? delete_user_meta( $user->ID, WBWCF_Rules::SESSION ) : false;
		$orders = self::orders( $email, $page );
		$left   = false;
		$ok     = 'yes' === get_option( 'woocommerce_erasure_request_removes_order_data', 'no' );
		foreach ( $orders as $order ) {
			if ( WBWCF_Order::items( $order ) ) {
				if ( $ok ) {
					self::clear( $order );
					$gone = true;
				} else {
					$left = true;
				}
			}
		}
		return array( 'items_removed' => $gone, 'items_retained' => $left, 'messages' => $left ? array( __( 'Checkout answers stay in the orders, as set under WooCommerce → Settings → Accounts & Privacy.', 'wbw-checkout-field-editor' ) ) : array(), 'done' => count( $orders ) < 20 );
	}

	/** Also runs when WooCommerce makes an order anonymous. */
	public static function clear( $order ) {
		foreach ( WBWCF_Order::items( $order ) as $i ) {
			foreach ( isset( $i['files'] ) ? $i['files'] : array() as $x ) {
				WBWCF_Files::drop( $x['token'] );
			}
			$order->delete_meta_data( '_wbwcf_' . $i['id'] );
		}
		$order->delete_meta_data( WBWCF_Order::META );
		$order->save();
	}

	public static function policy() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( 'WBW Checkout Field Editor', '<p>' . esc_html__( 'We keep the answers you give in the additional fields of our checkout, and the files you upload there, together with your order. Files of orders that you do not finish are deleted after about a day. If you have an account, some answers can be filled in for you the next time.', 'wbw-checkout-field-editor' ) . '</p>' );
		}
	}
}
