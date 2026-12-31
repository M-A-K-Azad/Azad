<?php
/**
 * Settings, money, the payment life cycle (create → paid / failed / refunded) and the emails.
 *
 * @package WBWPayments
 */

defined( 'ABSPATH' ) || exit;

class WBWPAY_Core {

	const OPTION = 'wbwpay_settings';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_pages' ), 20 );
		add_action( 'wbwpay_payment_completed', array( __CLASS__, 'mail_paid' ), 50 );
		add_action( 'wbwpay_cleanup', array( __CLASS__, 'cleanup' ) );
		if ( ! wp_next_scheduled( 'wbwpay_cleanup' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'wbwpay_cleanup' );
		}
	}

	/* ------------------------------------------------------------ settings */

	public static function defaults() {
		return array(
			'mode'          => 'test',
			'currency'      => 'BDT',
			'symbol'        => '',
			'cur_pos'       => '',
			'decimals'      => 0,
			'tax_rate'      => 0,
			'tax_label'     => __( 'VAT', 'wbw-payments' ),
			'tax_inclusive' => 0,
			'checkout_page' => 0,
			'history_page'  => 0,
			'business'      => '',
			'address'       => '',
			'tax_id'        => '',
			'inv_prefix'    => 'INV-',
			'inv_note'      => __( 'Thank you for your business.', 'wbw-payments' ),
			'accent'        => '#0e7c66',
			'mail_customer' => 1,
			'mail_admin'    => 1,
			'admin_email'   => '',
			'expire_hours'  => 48,
			'gateways'      => array(),
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		$o['gateways'] = is_array( $o['gateways'] ) ? $o['gateways'] : array();
		return $o;
	}

	public static function test_mode() {
		return 'live' !== self::options()['mode'];
	}

	public static function currency() {
		return strtoupper( (string) self::options()['currency'] );
	}

	/** Symbols for common currency codes. */
	public static function symbols() {
		return array( 'BDT' => '৳', 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'INR' => '₹', 'PKR' => '₨', 'AED' => 'AED', 'SAR' => 'SAR', 'CAD' => 'C$', 'AUD' => 'A$', 'MYR' => 'RM', 'SGD' => 'S$', 'JPY' => '¥', 'NPR' => 'Rs', 'LKR' => 'Rs' );
	}

	public static function money( $amount, $currency = '' ) {
		$o   = self::options();
		$c   = $currency ? strtoupper( $currency ) : self::currency();
		$pm  = function_exists( 'wbw_pm_options' ) ? wbw_pm_options() : array();
		$sym = '' !== $o['symbol'] && $c === self::currency() ? $o['symbol'] : ( self::symbols()[ $c ] ?? $c );
		$pos = '' !== $o['cur_pos'] ? $o['cur_pos'] : ( $pm['currency_pos'] ?? 'before' );
		$dec = (int) $o['decimals'];
		$num = number_format_i18n( (float) $amount, $dec );
		if ( 'BDT' === $c || 'INR' === $c ) {
			$num = self::lakh( (float) $amount, $dec );
		}
		return 'after' === $pos ? $num . ' ' . $sym : $sym . ' ' . $num;
	}

	/** 1,00,000 style for Taka and Rupee. */
	private static function lakh( $n, $dec ) {
		$neg  = $n < 0;
		$s    = number_format( abs( $n ), $dec, '.', '' );
		$part = explode( '.', $s );
		$int  = $part[0];
		if ( strlen( $int ) > 3 ) {
			$last = substr( $int, -3 );
			$rest = substr( $int, 0, -3 );
			$int  = preg_replace( '/\B(?=(\d{2})+(?!\d))/', ',', $rest ) . ',' . $last;
		}
		return ( $neg ? '-' : '' ) . $int . ( isset( $part[1] ) ? '.' . $part[1] : '' );
	}

	public static function statuses() {
		return array(
			'pending'   => __( 'Waiting for payment', 'wbw-payments' ),
			'paid'      => __( 'Paid', 'wbw-payments' ),
			'failed'    => __( 'Failed', 'wbw-payments' ),
			'refunded'  => __( 'Refunded', 'wbw-payments' ),
			'cancelled' => __( 'Cancelled', 'wbw-payments' ),
		);
	}

	public static function item_types() {
		return (array) apply_filters(
			'wbwpay_item_types',
			array(
				'membership' => __( 'Membership plan', 'wbw-payments' ),
				'featured'   => __( 'Featured listing', 'wbw-payments' ),
				'listing'    => __( 'Listing fee', 'wbw-payments' ),
				'test'       => __( 'Test payment', 'wbw-payments' ),
			)
		);
	}

	/* ------------------------------------------------------------ pages */

	/** Make the checkout and payment history pages once, the first time the plugin runs. */
	public static function maybe_pages() {
		if ( get_option( 'wbwpay_pages_made' ) || ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		update_option( 'wbwpay_pages_made', 1, false );
		$o = self::options();
		foreach ( array( 'checkout_page' => array( __( 'Checkout', 'wbw-payments' ), '[wbw_checkout]' ), 'history_page' => array( __( 'My Payments', 'wbw-payments' ), '[wbw_payment_history]' ) ) as $k => $p ) {
			if ( $o[ $k ] && get_post( $o[ $k ] ) ) {
				continue;
			}
			$o[ $k ] = self::make_page( $p[0], $p[1] );
		}
		update_option( self::OPTION, $o );
	}

	public static function make_page( $title, $shortcode ) {
		return (int) wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_content' => '<!-- wp:shortcode -->' . $shortcode . '<!-- /wp:shortcode -->',
			)
		);
	}

	public static function checkout_url( $txn, $args = array() ) {
		$o    = self::options();
		$base = $o['checkout_page'] && 'publish' === get_post_status( $o['checkout_page'] ) ? get_permalink( $o['checkout_page'] ) : home_url( '/' );
		return add_query_arg( array_merge( array( 'pay' => $txn['uuid'] ), $args ), $base );
	}

	/** A link anyone holding it can open: the invoice or receipt of one payment. */
	public static function invoice_url( $txn ) {
		return add_query_arg(
			array(
				'action' => 'wbwpay_invoice',
				'pay'    => $txn['uuid'],
				'k'      => self::invoice_key( $txn ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	public static function invoice_key( $txn ) {
		return substr( hash_hmac( 'sha256', 'inv|' . $txn['uuid'], wp_salt( 'auth' ) ), 0, 20 );
	}

	/* ------------------------------------------------------------ life cycle */

	/**
	 * @param array $args See wbw_payments_create().
	 * @return array|WP_Error
	 */
	public static function create( $args ) {
		$o    = self::options();
		$args = wp_parse_args(
			$args,
			array(
				'user_id'     => get_current_user_id(),
				'item_type'   => 'test',
				'item_id'     => 0,
				'property_id' => 0,
				'description' => '',
				'amount'      => 0,
				'meta'        => array(),
				'return_url'  => '',
				'name'        => '',
				'email'       => '',
			)
		);
		$amount = round( (float) $args['amount'], 2 );
		if ( $amount <= 0 ) {
			return new WP_Error( 'wbwpay_amount', __( 'The amount must be more than zero.', 'wbw-payments' ) );
		}
		$user = $args['user_id'] ? get_userdata( (int) $args['user_id'] ) : null;
		$rate = max( 0, (float) $o['tax_rate'] ) / 100;
		if ( $rate > 0 && $o['tax_inclusive'] ) {
			$total = $amount;
			$tax   = round( $total - $total / ( 1 + $rate ), 2 );
			$net   = round( $total - $tax, 2 );
		} else {
			$net   = $amount;
			$tax   = round( $amount * $rate, 2 );
			$total = round( $net + $tax, 2 );
		}
		$meta               = (array) $args['meta'];
		$meta['return_url'] = esc_url_raw( (string) $args['return_url'] );
		$data               = array(
			'uuid'        => bin2hex( random_bytes( 16 ) ),
			'user_id'     => (int) $args['user_id'],
			'item_type'   => sanitize_key( $args['item_type'] ),
			'item_id'     => absint( $args['item_id'] ),
			'property_id' => absint( $args['property_id'] ),
			'description' => mb_substr( sanitize_text_field( $args['description'] ), 0, 250 ),
			'amount'      => $net,
			'tax'         => $tax,
			'total'       => $total,
			'currency'    => self::currency(),
			'status'      => 'pending',
			'mode'        => self::test_mode() ? 'test' : 'live',
			'name'        => sanitize_text_field( $args['name'] ? $args['name'] : ( $user ? $user->display_name : '' ) ),
			'email'       => sanitize_email( $args['email'] ? $args['email'] : ( $user ? $user->user_email : '' ) ),
			'meta'        => $meta,
		);
		$id = WBWPAY_Store::insert( $data );
		if ( ! $id ) {
			return new WP_Error( 'wbwpay_db', __( 'The payment could not be saved. Please try again.', 'wbw-payments' ) );
		}
		WBWPAY_Store::log( 'info', sprintf( 'Created: %s, %s', $data['description'], self::money( $total ) ), $id );
		$txn                 = WBWPAY_Store::get( $id );
		$txn['checkout_url'] = self::checkout_url( $txn );
		do_action( 'wbwpay_payment_created', $txn );
		return $txn;
	}

	/**
	 * Mark a payment as paid after the payment provider confirmed it server-side
	 * (verified webhook, API lookup or an admin's approval). Safe to call twice:
	 * only the first call changes anything and fires wbwpay_payment_completed.
	 *
	 * @param int        $id       Transaction id.
	 * @param string     $gateway  Gateway id.
	 * @param string     $ref      The provider's payment id.
	 * @param float|null $amount   Amount the provider confirmed (checked against the total).
	 * @param string     $currency Currency the provider confirmed.
	 * @param string     $source   webhook | return | admin | woocommerce.
	 * @return bool True when this call marked it paid.
	 */
	public static function complete( $id, $gateway, $ref, $amount = null, $currency = '', $source = 'webhook' ) {
		$txn = WBWPAY_Store::get( $id );
		if ( ! $txn ) {
			return false;
		}
		if ( 'paid' === $txn['status'] ) {
			WBWPAY_Store::log( 'info', 'Already paid – duplicate confirmation ignored (' . $source . ').', $id, $gateway );
			return false;
		}
		if ( null !== $amount && abs( (float) $amount - (float) $txn['total'] ) > 0.01 ) {
			WBWPAY_Store::log( 'error', sprintf( 'Amount does not match: expected %s, provider says %s. Not marked paid.', $txn['total'], $amount ), $id, $gateway );
			return false;
		}
		if ( '' !== $currency && strtoupper( $currency ) !== strtoupper( $txn['currency'] ) ) {
			WBWPAY_Store::log( 'error', sprintf( 'Currency does not match: expected %s, provider says %s. Not marked paid.', $txn['currency'], $currency ), $id, $gateway );
			return false;
		}
		$ok = WBWPAY_Store::transition(
			$id,
			array( 'pending', 'failed', 'cancelled' ),
			'paid',
			array(
				'gateway'     => $gateway,
				'gateway_ref' => mb_substr( (string) $ref, 0, 190 ),
				'paid'        => current_time( 'mysql', true ),
				'invoice_no'  => self::invoice_no( $id ),
			)
		);
		if ( ! $ok ) {
			WBWPAY_Store::log( 'info', 'Status changed meanwhile – nothing done (' . $source . ').', $id, $gateway );
			return false;
		}
		WBWPAY_Store::log( 'info', 'Paid (' . $source . '), reference ' . $ref, $id, $gateway );
		$txn = WBWPAY_Store::get( $id );
		/**
		 * A payment was confirmed. Membership and Featured Property Manager listen here.
		 *
		 * @param array $txn The transaction.
		 */
		do_action( 'wbwpay_payment_completed', $txn );
		do_action( 'wbwpay_payment_completed_' . $txn['item_type'], $txn );
		return true;
	}

	public static function invoice_no( $id ) {
		return self::options()['inv_prefix'] . gmdate( 'Y' ) . '-' . str_pad( (string) (int) $id, 5, '0', STR_PAD_LEFT );
	}

	public static function fail( $id, $reason, $gateway = '' ) {
		if ( WBWPAY_Store::transition( $id, array( 'pending' ), 'failed' ) ) {
			WBWPAY_Store::update( $id, array( 'meta' => array( 'fail_reason' => sanitize_text_field( $reason ) ) ) );
			WBWPAY_Store::log( 'warning', 'Failed: ' . $reason, $id, $gateway );
			do_action( 'wbwpay_payment_failed', WBWPAY_Store::get( $id ) );
			return true;
		}
		return false;
	}

	public static function cancel( $id, $reason = '' ) {
		if ( WBWPAY_Store::transition( $id, array( 'pending', 'failed' ), 'cancelled' ) ) {
			WBWPAY_Store::update( $id, array( 'meta' => array( 'cancel_reason' => sanitize_text_field( $reason ) ) ) );
			WBWPAY_Store::log( 'info', 'Cancelled' . ( $reason ? ': ' . $reason : '' ), $id );
			do_action( 'wbwpay_payment_cancelled', WBWPAY_Store::get( $id ) );
			return true;
		}
		return false;
	}

	/**
	 * Refund a paid payment. With $at_gateway, the money is sent back through the
	 * provider first (Stripe, PayPal, WooCommerce); otherwise it is only recorded.
	 *
	 * @return true|WP_Error
	 */
	public static function refund( $id, $note = '', $at_gateway = true ) {
		$txn = WBWPAY_Store::get( $id );
		if ( ! $txn || 'paid' !== $txn['status'] ) {
			return new WP_Error( 'wbwpay_refund', __( 'Only paid payments can be refunded.', 'wbw-payments' ) );
		}
		$via = 'recorded';
		if ( $at_gateway ) {
			$gw = WBWPAY_Gateways::get( $txn['gateway'] );
			$r  = $gw ? $gw->refund( $txn ) : null;
			if ( is_wp_error( $r ) ) {
				WBWPAY_Store::log( 'error', 'Refund failed: ' . $r->get_error_message(), $id, $txn['gateway'] );
				return $r;
			}
			$via = true === $r ? 'gateway' : 'recorded';
		}
		if ( self::mark_refunded( $id, $note, $via ) ) {
			return true;
		}
		$now = WBWPAY_Store::get( $id ); // The provider may already have reported the refund (WooCommerce does at once).
		return $now && 'refunded' === $now['status'] ? true : new WP_Error( 'wbwpay_refund', __( 'The payment changed meanwhile.', 'wbw-payments' ) );
	}

	/** Record a refund (also used when the provider reports one by webhook). */
	public static function mark_refunded( $id, $note = '', $via = 'recorded' ) {
		if ( ! WBWPAY_Store::transition( $id, array( 'paid' ), 'refunded' ) ) {
			return false;
		}
		WBWPAY_Store::update( $id, array( 'meta' => array( 'refund_note' => sanitize_text_field( $note ), 'refund_via' => $via, 'refunded_at' => time() ) ) );
		WBWPAY_Store::log( 'info', 'Refunded (' . $via . ')' . ( $note ? ': ' . $note : '' ), $id );
		$txn = WBWPAY_Store::get( $id );
		do_action( 'wbwpay_payment_refunded', $txn );
		do_action( 'wbwpay_payment_refunded_' . $txn['item_type'], $txn );
		return true;
	}

	/** Old unpaid payments are cancelled so they do not pile up. */
	public static function cleanup() {
		global $wpdb;
		$t     = WBWPAY_Store::table();
		$hours = max( 1, (int) self::options()['expire_hours'] );
		$old   = gmdate( 'Y-m-d H:i:s', time() - $hours * HOUR_IN_SECONDS );
		$ids   = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t} WHERE status = 'pending' AND created < %s AND meta NOT LIKE %s LIMIT 200", $old, '%"reference"%' ) ); // phpcs:ignore
		foreach ( $ids as $id ) {
			self::cancel( (int) $id, 'Not paid in time' );
		}
	}

	/* ------------------------------------------------------------ emails */

	private static function admin_email() {
		$e = self::options()['admin_email'];
		return is_email( $e ) ? $e : get_option( 'admin_email' );
	}

	public static function mail_paid( $txn ) {
		$o = self::options();
		/* translators: 1: site name, 2: invoice number */
		$subject = sprintf( __( '[%1$s] Payment received – %2$s', 'wbw-payments' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $txn['invoice_no'] );
		$body    = sprintf(
			/* translators: 1: name, 2: what, 3: amount, 4: invoice link */
			__( "Hello %1\$s,\n\nThank you! We received your payment for: %2\$s\nAmount: %3\$s\n\nYour receipt and invoice: %4\$s\n", 'wbw-payments' ),
			$txn['name'] ? $txn['name'] : __( 'there', 'wbw-payments' ),
			$txn['description'],
			self::money( $txn['total'], $txn['currency'] ),
			self::invoice_url( $txn )
		);
		if ( $o['mail_customer'] && is_email( $txn['email'] ) ) {
			wp_mail( $txn['email'], $subject, $body );
		}
		if ( $o['mail_admin'] ) {
			/* translators: 1: amount, 2: what, 3: who */
			wp_mail( self::admin_email(), $subject, sprintf( __( "New payment: %1\$s\nFor: %2\$s\nFrom: %3\$s\n\n%4\$s", 'wbw-payments' ), self::money( $txn['total'], $txn['currency'] ), $txn['description'], $txn['name'] . ' <' . $txn['email'] . '>', WBWPAY_Admin::url( array( 'view' => $txn['id'] ) ) ) );
		}
	}

	public static function mail_manual( $txn ) {
		if ( ! self::options()['mail_admin'] ) {
			return;
		}
		/* translators: %s: site name */
		$subject = sprintf( __( '[%s] Please check a manual payment', 'wbw-payments' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		/* translators: 1: who, 2: amount, 3: what, 4: reference, 5: link */
		wp_mail( self::admin_email(), $subject, sprintf( __( "%1\$s says they paid %2\$s for: %3\$s\nTheir reference: %4\$s\n\nCheck your account, then approve it here: %5\$s", 'wbw-payments' ), $txn['name'] . ' <' . $txn['email'] . '>', self::money( $txn['total'], $txn['currency'] ), $txn['description'], $txn['meta']['reference'] ?? '', WBWPAY_Admin::url( array( 'view' => $txn['id'] ) ) ) );
	}
}
