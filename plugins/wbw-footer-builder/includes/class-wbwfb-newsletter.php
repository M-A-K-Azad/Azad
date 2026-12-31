<?php
/**
 * Newsletter sign-ups saved on the site, with CSV export.
 *
 * Subscribers are kept in one non-autoloaded option (email + date), so no
 * extra table is needed and nothing loads on normal page views.
 *
 * @package WBWFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWFB_Newsletter {

	const OPT = 'wbwfb_subscribers';
	const MAX = 50000;

	public static function init() {
		add_action( 'admin_post_wbwfb_subscribe', array( __CLASS__, 'subscribe' ) );
		add_action( 'admin_post_nopriv_wbwfb_subscribe', array( __CLASS__, 'subscribe' ) );
		add_action( 'admin_post_wbwfb_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_wbwfb_clear', array( __CLASS__, 'clear' ) );
	}

	public static function all() {
		$list = get_option( self::OPT, array() );
		return is_array( $list ) ? $list : array();
	}

	public static function count() {
		return count( self::all() );
	}

	private static function done( $ok, $msg ) {
		$ajax = isset( $_SERVER['HTTP_X_REQUESTED_WITH'] ) && 'fetch' === $_SERVER['HTTP_X_REQUESTED_WITH'];
		if ( $ajax ) {
			wp_send_json( array( 'ok' => $ok, 'msg' => $msg ), $ok ? 200 : 400 );
		}
		$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
		wp_safe_redirect( add_query_arg( 'wbwfb_nl', $ok ? 'ok' : 'error', $back ) . '#wbwfb' );
		exit;
	}

	/** Public sign-up. A hidden honeypot field and a per-visitor limit keep bots out (no nonce, so cached pages keep working). */
	public static function subscribe() {
		$s     = WBWFB_Settings::get();
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! empty( $_POST['website'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			self::done( true, $s['content']['nl_success'] ); // Bot: pretend it worked.
		}
		if ( ! is_email( $email ) ) {
			self::done( false, __( 'Please enter a valid email address.', 'wbw-footer-builder' ) );
		}
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'wbwfb_rl_' . md5( $ip . wp_salt( 'nonce' ) );
		$tries = (int) get_transient( $key );
		if ( $tries >= 8 ) {
			self::done( false, __( 'Too many sign-ups from your connection. Please try again later.', 'wbw-footer-builder' ) );
		}
		set_transient( $key, $tries + 1, HOUR_IN_SECONDS );

		$list  = self::all();
		$email = strtolower( $email );
		if ( ! isset( $list[ $email ] ) && count( $list ) < self::MAX ) {
			$list[ $email ] = time();
			update_option( self::OPT, $list, false );
			if ( $s['content']['nl_notify'] ) {
				/* translators: %s: email address */
				wp_mail( get_option( 'admin_email' ), __( 'New newsletter subscriber', 'wbw-footer-builder' ), sprintf( __( '%s joined your newsletter from the website footer.', 'wbw-footer-builder' ), $email ) );
			}
			do_action( 'wbwfb_subscribed', $email );
		}
		self::done( true, $s['content']['nl_success'] );
	}

	public static function export() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwfb_export' ) ) {
			wp_die( esc_html__( 'Not allowed', 'wbw-footer-builder' ) );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=newsletter-subscribers-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fputcsv( $out, array( 'email', 'subscribed' ) );
		foreach ( self::all() as $email => $time ) {
			fputcsv( $out, array( $email, wp_date( 'Y-m-d H:i', (int) $time ) ) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	public static function clear() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwfb_clear' ) ) {
			wp_die( esc_html__( 'Not allowed', 'wbw-footer-builder' ) );
		}
		delete_option( self::OPT );
		wp_safe_redirect( admin_url( 'admin.php?page=' . WBWFB_Admin::PAGE . '#content' ) );
		exit;
	}
}
