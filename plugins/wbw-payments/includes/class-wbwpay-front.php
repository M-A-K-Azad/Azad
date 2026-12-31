<?php
/**
 * Checkout page, manual payment reference form, printable invoice / receipt,
 * payment history and the "Payments" tab in WBW User Accounts.
 *
 * @package WBWPayments
 */

defined( 'ABSPATH' ) || exit;

class WBWPAY_Front {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwpay_start', array( __CLASS__, 'start' ) );
		add_action( 'admin_post_nopriv_wbwpay_start', array( __CLASS__, 'start' ) );
		add_action( 'admin_post_wbwpay_manual', array( __CLASS__, 'manual' ) );
		add_action( 'admin_post_nopriv_wbwpay_manual', array( __CLASS__, 'manual' ) );
		add_action( 'admin_post_wbwpay_invoice', array( __CLASS__, 'invoice' ) );
		add_action( 'admin_post_nopriv_wbwpay_invoice', array( __CLASS__, 'invoice' ) );
		add_filter( 'wbwua_tabs', array( __CLASS__, 'ua_tab' ), 30, 2 );
		add_filter( 'the_content', array( __CLASS__, 'home_checkout' ), 1 );
	}

	public static function register() {
		add_shortcode( 'wbw_checkout', array( __CLASS__, 'checkout' ) );
		add_shortcode( 'wbw_payment_history', array( __CLASS__, 'history' ) );
	}

	public static function assets() {
		wp_register_style( 'wbwpay', WBWPAY_URL . 'assets/payments.css', array(), WBWPAY_VERSION );
		wp_add_inline_style( 'wbwpay', '.wbwpay{--a:' . esc_attr( WBWPAY_Core::options()['accent'] ) . '}' );
	}

	private static function css() {
		if ( ! wp_style_is( 'wbwpay', 'registered' ) ) {
			self::assets();
		}
		wp_enqueue_style( 'wbwpay' );
	}

	/** Without a checkout page, ?pay=… on the home page still shows the checkout. */
	public static function home_checkout( $content ) {
		$o = WBWPAY_Core::options();
		if ( isset( $_GET['pay'] ) && ( ! $o['checkout_page'] || 'publish' !== get_post_status( $o['checkout_page'] ) ) && in_the_loop() && is_main_query() && ( is_front_page() || is_home() ) && ! has_shortcode( $content, 'wbw_checkout' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return self::checkout( array() );
		}
		return $content;
	}

	/** May the current visitor see and pay this transaction? */
	public static function can_see( $txn ) {
		if ( ! $txn ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		// Guest payments are reached only through their secret 128-bit id.
		return (int) $txn['user_id'] === get_current_user_id();
	}

	private static function txn_from_request() {
		$uuid = isset( $_REQUEST['pay'] ) ? sanitize_key( wp_unslash( $_REQUEST['pay'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return 32 === strlen( $uuid ) ? WBWPAY_Store::get( $uuid ) : null;
	}

	/* ------------------------------------------------------------ actions */

	public static function start() {
		$txn = self::txn_from_request();
		if ( ! $txn || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'wbwpay_start_' . $txn['uuid'] ) || ! self::can_see( $txn ) ) {
			wp_die( esc_html__( 'This payment link is not valid any more. Please start again.', 'wbw-payments' ), '', array( 'response' => 403 ) );
		}
		$gw  = isset( $_POST['gateway'] ) ? sanitize_key( wp_unslash( $_POST['gateway'] ) ) : '';
		$all = WBWPAY_Gateways::available();
		if ( ! isset( $all[ $gw ] ) ) {
			wp_safe_redirect( WBWPAY_Core::checkout_url( $txn, array( 'err' => 'method' ) ) );
			exit;
		}
		if ( 'failed' === $txn['status'] ) {
			WBWPAY_Store::transition( $txn['id'], array( 'failed' ), 'pending' );
			$txn['status'] = 'pending';
		}
		if ( 'pending' !== $txn['status'] ) {
			wp_safe_redirect( WBWPAY_Core::checkout_url( $txn ) );
			exit;
		}
		$url = $all[ $gw ]->start( $txn );
		if ( is_wp_error( $url ) || ! $url ) {
			wp_safe_redirect( WBWPAY_Core::checkout_url( $txn, array( 'err' => 'start' ) ) );
			exit;
		}
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect -- the payment provider's own page.
		exit;
	}

	public static function manual() {
		$txn = self::txn_from_request();
		if ( ! $txn || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ), 'wbwpay_manual_' . $txn['uuid'] ) || ! self::can_see( $txn ) || 'pending' !== $txn['status'] ) {
			wp_die( esc_html__( 'This payment link is not valid any more. Please start again.', 'wbw-payments' ), '', array( 'response' => 403 ) );
		}
		$gw  = WBWPAY_Gateways::get( 'manual' );
		$ref = isset( $_POST['reference'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['reference'] ) ), 0, 60 ) : '';
		$frm = isset( $_POST['sender'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['sender'] ) ), 0, 60 ) : '';
		if ( $gw->opt( 'ask_ref', 1 ) && '' === $ref ) {
			wp_safe_redirect( WBWPAY_Core::checkout_url( $txn, array( 'manual' => 1, 'err' => 'ref' ) ) );
			exit;
		}
		WBWPAY_Store::update(
			$txn['id'],
			array(
				'gateway' => 'manual',
				'meta'    => array(
					'reference'    => '' !== $ref ? $ref : __( '(customer says it is paid)', 'wbw-payments' ),
					'sender'       => $frm,
					'reference_at' => time(),
				),
			)
		);
		WBWPAY_Store::log( 'info', 'Customer sent a manual payment reference – waiting for approval.', $txn['id'], 'manual' );
		WBWPAY_Core::mail_manual( WBWPAY_Store::get( $txn['id'] ) );
		wp_safe_redirect( WBWPAY_Core::checkout_url( $txn ) );
		exit;
	}

	/* ------------------------------------------------------------ checkout */

	private static function notice( $text, $type = 'info' ) {
		return '<div class="wbwpay-msg is-' . esc_attr( $type ) . '" role="' . ( 'error' === $type ? 'alert' : 'status' ) . '">' . wp_kses_post( $text ) . '</div>';
	}

	private static function summary( $txn ) {
		$o = WBWPAY_Core::options();
		$h = '<dl class="wbwpay-sum"><div><dt>' . esc_html__( 'For', 'wbw-payments' ) . '</dt><dd>' . esc_html( $txn['description'] ) . '</dd></div>';
		if ( $txn['tax'] > 0 ) {
			$h .= '<div><dt>' . esc_html__( 'Price', 'wbw-payments' ) . '</dt><dd>' . esc_html( WBWPAY_Core::money( $txn['amount'], $txn['currency'] ) ) . '</dd></div>';
			/* translators: 1: tax name, 2: rate */
			$h .= '<div><dt>' . esc_html( sprintf( __( '%1$s (%2$s%%)', 'wbw-payments' ), $o['tax_label'], $o['tax_rate'] ) ) . '</dt><dd>' . esc_html( WBWPAY_Core::money( $txn['tax'], $txn['currency'] ) ) . '</dd></div>';
		}
		$h .= '<div class="is-total"><dt>' . esc_html__( 'Total', 'wbw-payments' ) . '</dt><dd>' . esc_html( WBWPAY_Core::money( $txn['total'], $txn['currency'] ) ) . '</dd></div></dl>';
		return $h;
	}

	public static function checkout( $atts ) {
		self::css();
		$txn = self::txn_from_request();
		$out = '<div class="wbwpay wbwpay-checkout">';
		if ( ! $txn || ! self::can_see( $txn ) ) {
			$msg = $txn && ! is_user_logged_in() ? __( 'Please log in to see this payment.', 'wbw-payments' ) . ' <a href="' . esc_url( wp_login_url( WBWPAY_Core::checkout_url( $txn ) ) ) . '">' . esc_html__( 'Log in', 'wbw-payments' ) . '</a>' : __( 'There is nothing to pay here. Choose a plan or a promotion first.', 'wbw-payments' );
			return $out . self::notice( $msg ) . '</div>';
		}
		$back = isset( $_GET['back'] ) ? sanitize_key( $_GET['back'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$err  = isset( $_GET['err'] ) ? sanitize_key( $_GET['err'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$ret  = (string) ( $txn['meta']['return_url'] ?? '' );
		$out .= '<div class="wbwpay-card"><div class="wbwpay-head"><h2>' . esc_html( 'paid' === $txn['status'] ? __( 'Payment received', 'wbw-payments' ) : __( 'Checkout', 'wbw-payments' ) ) . '</h2>';
		$out .= '<span class="wbwpay-st is-' . esc_attr( $txn['status'] ) . '">' . esc_html( WBWPAY_Core::statuses()[ $txn['status'] ] ?? $txn['status'] ) . '</span></div>';
		if ( 'test' === $txn['mode'] ) {
			$out .= self::notice( __( '<strong>Test mode</strong> – no real money is taken. Use the test cards or sandbox accounts of the payment provider.', 'wbw-payments' ), 'warn' );
		}
		$out .= self::summary( $txn );

		switch ( $txn['status'] ) {
			case 'paid':
				$out .= self::notice( sprintf( /* translators: %s: invoice number */ __( 'Thank you! Your payment is confirmed. Invoice %s has been emailed to you.', 'wbw-payments' ), '<strong>' . esc_html( $txn['invoice_no'] ) . '</strong>' ), 'ok' );
				$out .= '<p class="wbwpay-btns"><a class="wbwpay-btn" href="' . esc_url( $ret ? $ret : self::history_url() ) . '">' . esc_html__( 'Continue', 'wbw-payments' ) . '</a> <a class="wbwpay-btn is-ghost" target="_blank" href="' . esc_url( WBWPAY_Core::invoice_url( $txn ) ) . '">' . esc_html__( 'View or print receipt', 'wbw-payments' ) . '</a></p>';
				break;
			case 'refunded':
				$out .= self::notice( __( 'This payment was refunded.', 'wbw-payments' ) );
				break;
			case 'cancelled':
				$out .= self::notice( __( 'This payment was cancelled. Please start again from the plan or promotion you want.', 'wbw-payments' ) );
				break;
			default:
				if ( 'cancel' === $back ) {
					$out .= self::notice( __( 'You cancelled the payment. You can try again or pick another method.', 'wbw-payments' ), 'warn' );
				} elseif ( 'fail' === $back || 'failed' === $txn['status'] ) {
					$out .= self::notice( __( 'The payment did not go through. Nothing was charged. Please try again or pick another method.', 'wbw-payments' ), 'error' );
				} elseif ( 'start' === $err ) {
					$out .= self::notice( __( 'This payment method could not be started just now. Please try again or pick another method.', 'wbw-payments' ), 'error' );
				} elseif ( 'ok' === $back && 'pending' === $txn['status'] && 'manual' !== $txn['gateway'] ) {
					$tries = isset( $_GET['t'] ) ? absint( $_GET['t'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
					$out  .= self::notice( __( 'We are waiting for the payment provider to confirm your payment. This usually takes a few seconds.', 'wbw-payments' ) );
					if ( $tries < 10 ) {
						$out .= '<meta http-equiv="refresh" content="5;url=' . esc_url( WBWPAY_Core::checkout_url( $txn, array( 'back' => 'ok', 't' => $tries + 1 ) ) ) . '">';
					}
				}
				if ( 'manual' === $txn['gateway'] && ! empty( $txn['meta']['reference'] ) ) {
					$out .= self::notice( __( 'Thank you! We received your payment details and will confirm the payment soon. You get an email when it is approved.', 'wbw-payments' ), 'ok' );
					$out .= '<p class="wbwpay-small">' . esc_html__( 'Your reference:', 'wbw-payments' ) . ' <code>' . esc_html( $txn['meta']['reference'] ) . '</code></p>';
				} elseif ( ! empty( $_GET['manual'] ) && WBWPAY_Gateways::get( 'manual' )->ready() ) { // phpcs:ignore WordPress.Security.NonceVerification
					$out .= self::manual_form( $txn, 'ref' === $err );
				} else {
					$out .= self::methods( $txn, 'method' === $err );
				}
		}
		return $out . '</div></div>';
	}

	private static function methods( $txn, $error ) {
		$all = WBWPAY_Gateways::available();
		if ( ! $all ) {
			return self::notice( __( 'Online payment is not set up yet. Please contact us to pay.', 'wbw-payments' ), 'warn' );
		}
		$h  = '<form class="wbwpay-methods" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$h .= '<input type="hidden" name="action" value="wbwpay_start"><input type="hidden" name="pay" value="' . esc_attr( $txn['uuid'] ) . '">' . wp_nonce_field( 'wbwpay_start_' . $txn['uuid'], '_wpnonce', true, false );
		$h .= '<fieldset><legend>' . esc_html__( 'How would you like to pay?', 'wbw-payments' ) . '</legend>';
		if ( $error ) {
			$h .= self::notice( __( 'Please choose a payment method.', 'wbw-payments' ), 'error' );
		}
		$first = true;
		foreach ( $all as $id => $g ) {
			$h    .= '<label class="wbwpay-m"><input type="radio" name="gateway" value="' . esc_attr( $id ) . '"' . ( $first ? ' checked' : '' ) . '><span class="wbwpay-mi wbwpay-i-' . esc_attr( $id ) . '" aria-hidden="true"></span><span>' . esc_html( $g->label() ) . '</span></label>';
			$first = false;
		}
		/* translators: %s: amount */
		$h .= '</fieldset><button type="submit" class="wbwpay-btn wbwpay-pay">' . esc_html( sprintf( __( 'Pay %s', 'wbw-payments' ), WBWPAY_Core::money( $txn['total'], $txn['currency'] ) ) ) . '</button>';
		$h .= '<p class="wbwpay-small wbwpay-lock">' . esc_html__( 'Card and wallet details are entered on the secure page of the payment provider, never on this site.', 'wbw-payments' ) . '</p></form>';
		return $h;
	}

	private static function manual_form( $txn, $error ) {
		$g  = WBWPAY_Gateways::get( 'manual' );
		$h  = '<div class="wbwpay-manual"><h3>' . esc_html( $g->label() ) . '</h3>';
		/* translators: %s: amount */
		$h .= '<p>' . wp_kses_post( sprintf( __( 'Please send exactly <strong>%s</strong> using the details below.', 'wbw-payments' ), esc_html( WBWPAY_Core::money( $txn['total'], $txn['currency'] ) ) ) ) . '</p>';
		$h .= '<div class="wbwpay-instr">' . wpautop( esc_html( (string) $g->opt( 'instructions' ) ) ) . '</div>';
		/* translators: %s: payment code */
		$h .= '<p class="wbwpay-small">' . esc_html( sprintf( __( 'Write this code in the reference / note: %s', 'wbw-payments' ), strtoupper( substr( $txn['uuid'], 0, 8 ) ) ) ) . '</p>';
		$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbwpay_manual"><input type="hidden" name="pay" value="' . esc_attr( $txn['uuid'] ) . '">' . wp_nonce_field( 'wbwpay_manual_' . $txn['uuid'], '_wpnonce', true, false );
		if ( $error ) {
			$h .= self::notice( __( 'Please type the transaction ID so we can find your payment.', 'wbw-payments' ), 'error' );
		}
		if ( $g->opt( 'ask_ref', 1 ) ) {
			$h .= '<p><label for="wbwpay-ref">' . esc_html__( 'Transaction ID (TrxID) or bank reference', 'wbw-payments' ) . '</label><input id="wbwpay-ref" name="reference" type="text" maxlength="60" required autocomplete="off"></p>';
			$h .= '<p><label for="wbwpay-from">' . esc_html__( 'Sent from (number or account name, optional)', 'wbw-payments' ) . '</label><input id="wbwpay-from" name="sender" type="text" maxlength="60" autocomplete="off"></p>';
		}
		$h .= '<p class="wbwpay-btns"><button type="submit" class="wbwpay-btn">' . esc_html__( 'I have paid', 'wbw-payments' ) . '</button> <a class="wbwpay-btn is-ghost" href="' . esc_url( WBWPAY_Core::checkout_url( $txn ) ) . '">' . esc_html__( 'Pay another way', 'wbw-payments' ) . '</a></p></form></div>';
		return $h;
	}

	/* ------------------------------------------------------------ history */

	public static function history_url() {
		$o = WBWPAY_Core::options();
		if ( $o['history_page'] && 'publish' === get_post_status( $o['history_page'] ) ) {
			return get_permalink( $o['history_page'] );
		}
		return class_exists( 'WBWUA_Dashboard' ) ? WBWUA_Dashboard::url( 'payments' ) : home_url( '/' );
	}

	public static function history( $atts = array() ) {
		self::css();
		if ( ! is_user_logged_in() ) {
			return '<div class="wbwpay">' . self::notice( __( 'Please log in to see your payments.', 'wbw-payments' ) . ' <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Log in', 'wbw-payments' ) . '</a>' ) . '</div>';
		}
		list( $rows ) = WBWPAY_Store::query( array( 'user_id' => get_current_user_id(), 'per_page' => 50 ) );
		$rows         = array_filter(
			$rows,
			static function ( $r ) {
				return 'cancelled' !== $r['status'] || ! empty( $r['gateway'] );
			}
		);
		$atts = is_array( $atts ) ? $atts : array();
		$h    = '<div class="wbwpay wbwpay-history">' . ( 'none' === ( $atts['title'] ?? '' ) ? '' : '<h3>' . esc_html__( 'My payments', 'wbw-payments' ) . '</h3>' );
		if ( ! $rows ) {
			return $h . '<p>' . esc_html__( 'No payments yet.', 'wbw-payments' ) . '</p></div>';
		}
		$h .= '<div class="wbwpay-tw"><table class="wbwpay-table"><thead><tr><th>' . esc_html__( 'Date', 'wbw-payments' ) . '</th><th>' . esc_html__( 'For', 'wbw-payments' ) . '</th><th>' . esc_html__( 'Amount', 'wbw-payments' ) . '</th><th>' . esc_html__( 'Status', 'wbw-payments' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$act = 'paid' === $r['status'] || 'refunded' === $r['status'] ? '<a href="' . esc_url( WBWPAY_Core::invoice_url( $r ) ) . '" target="_blank">' . esc_html__( 'Receipt', 'wbw-payments' ) . '</a>' : ( in_array( $r['status'], array( 'pending', 'failed' ), true ) ? '<a href="' . esc_url( WBWPAY_Core::checkout_url( $r ) ) . '">' . esc_html__( 'Pay now', 'wbw-payments' ) . '</a>' : '' );
			$h  .= '<tr><td data-l="' . esc_attr__( 'Date', 'wbw-payments' ) . '">' . esc_html( wp_date( get_option( 'date_format' ), strtotime( $r['created'] . ' UTC' ) ) ) . '</td><td data-l="' . esc_attr__( 'For', 'wbw-payments' ) . '">' . esc_html( $r['description'] ) . ( $r['invoice_no'] ? '<br><small>' . esc_html( $r['invoice_no'] ) . '</small>' : '' ) . '</td><td data-l="' . esc_attr__( 'Amount', 'wbw-payments' ) . '">' . esc_html( WBWPAY_Core::money( $r['total'], $r['currency'] ) ) . '</td><td data-l="' . esc_attr__( 'Status', 'wbw-payments' ) . '"><span class="wbwpay-st is-' . esc_attr( $r['status'] ) . '">' . esc_html( WBWPAY_Core::statuses()[ $r['status'] ] ?? $r['status'] ) . '</span></td><td>' . $act . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		return $h . '</tbody></table></div></div>';
	}

	public static function ua_tab( $tabs, $user ) {
		list( , $n ) = WBWPAY_Store::query( array( 'user_id' => $user->ID, 'status' => 'paid', 'per_page' => 1 ) );
		list( , $all ) = WBWPAY_Store::query( array( 'user_id' => $user->ID, 'per_page' => 1 ) );
		if ( $all ) {
			$tabs['payments'] = array(
				__( 'Payments', 'wbw-payments' ),
				'receipt',
				static function () {
					return WBWPAY_Front::history( array( 'title' => 'none' ) );
				},
				$n ? $n : null,
			);
		}
		return $tabs;
	}

	/* ------------------------------------------------------------ invoice */

	public static function invoice() {
		$txn = self::txn_from_request();
		$k   = isset( $_GET['k'] ) ? sanitize_key( $_GET['k'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $txn || ( ! hash_equals( WBWPAY_Core::invoice_key( $txn ), $k ) && ! self::can_see( $txn ) ) ) {
			wp_die( esc_html__( 'This invoice link is not valid.', 'wbw-payments' ), '', array( 'response' => 403 ) );
		}
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		echo self::invoice_html( $txn ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	public static function invoice_html( $txn ) {
		$o     = WBWPAY_Core::options();
		$paid  = in_array( $txn['status'], array( 'paid', 'refunded' ), true );
		$title = $paid ? __( 'Receipt', 'wbw-payments' ) : __( 'Invoice', 'wbw-payments' );
		$biz   = $o['business'] ? $o['business'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$logo  = get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'medium' ) : get_site_icon_url( 96 );
		$date  = wp_date( get_option( 'date_format' ), strtotime( ( $txn['paid'] ? $txn['paid'] : $txn['created'] ) . ' UTC' ) );
		$gw    = WBWPAY_Gateways::get( $txn['gateway'] );
		$stamp = array(
			'paid'      => __( 'PAID', 'wbw-payments' ),
			'refunded'  => __( 'REFUNDED', 'wbw-payments' ),
			'pending'   => __( 'PAYMENT DUE', 'wbw-payments' ),
			'failed'    => __( 'NOT PAID', 'wbw-payments' ),
			'cancelled' => __( 'CANCELLED', 'wbw-payments' ),
		);
		ob_start();
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?php echo esc_html( $title . ' ' . ( $txn['invoice_no'] ? $txn['invoice_no'] : strtoupper( substr( $txn['uuid'], 0, 8 ) ) ) ); ?></title>
<style>
body{margin:0;background:#f1f5f9;font:15px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,"Noto Sans Bengali",sans-serif;color:#1f2d3d}
.inv{position:relative;max-width:780px;margin:32px auto;padding:44px 48px;background:#fff;border-radius:16px;box-shadow:0 20px 50px -30px rgba(15,42,61,.5);overflow:hidden}
.inv:before{content:"";position:absolute;left:0;right:0;top:0;height:8px;background:<?php echo esc_html( $o['accent'] ); ?>}
.top{display:flex;justify-content:space-between;gap:24px;align-items:flex-start}
.top img{max-height:54px;max-width:180px;display:block;margin-bottom:8px}
h1{margin:0;font-size:30px;letter-spacing:-.5px;color:<?php echo esc_html( $o['accent'] ); ?>}
.muted{color:#667085;font-size:13.5px}
.meta{text-align:right}
.meta b{display:inline-block;min-width:90px;color:#475467;font-weight:600}
.cols{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin:30px 0}
.cols h3{margin:0 0 4px;font-size:12px;letter-spacing:.6px;text-transform:uppercase;color:#98a2b3}
table{width:100%;border-collapse:collapse;margin:8px 0 0}
th,td{padding:12px 10px;border-bottom:1px solid #eef0f4;text-align:left}
th{font-size:12px;letter-spacing:.5px;text-transform:uppercase;color:#667085;background:#f8fafc}
td.r,th.r{text-align:right}
.tot td{border:0;padding:6px 10px}.tot .g td{font-size:18px;font-weight:800;border-top:2px solid #1f2d3d;padding-top:12px}
.stamp{position:absolute;right:40px;top:150px;transform:rotate(-14deg);padding:6px 16px;border:3px solid currentColor;border-radius:8px;font-weight:900;font-size:22px;letter-spacing:2px;opacity:.75;color:<?php echo esc_html( 'paid' === $txn['status'] ? '#12b76a' : ( 'pending' === $txn['status'] ? '#f79009' : '#d92d20' ) ); ?>}
.note{margin-top:34px;padding-top:16px;border-top:1px solid #eef0f4;color:#667085;font-size:13px}
.bar{max-width:780px;margin:20px auto 0;text-align:right}
.bar button{padding:10px 18px;border:0;border-radius:99px;background:<?php echo esc_html( $o['accent'] ); ?>;color:#fff;font:600 14px system-ui,sans-serif;cursor:pointer}
.test{display:inline-block;margin-top:6px;padding:2px 8px;border-radius:6px;background:#fef3c7;color:#92400e;font-size:12px;font-weight:700}
@media(max-width:640px){.inv{margin:0;border-radius:0;padding:28px 20px}.top,.cols{display:block}.meta{text-align:left;margin-top:16px}.stamp{top:auto;bottom:120px;right:16px;font-size:16px}}
@media print{body{background:#fff}.inv{box-shadow:none;margin:0;max-width:none;padding:10px 0}.bar{display:none}*{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style></head><body>
<div class="bar"><button type="button" onclick="window.print()"><?php esc_html_e( 'Print or save as PDF', 'wbw-payments' ); ?></button></div>
<div class="inv">
	<div class="top">
		<div><?php echo $logo ? '<img src="' . esc_url( $logo ) . '" alt="">' : ''; ?><strong style="font-size:17px"><?php echo esc_html( $biz ); ?></strong><div class="muted"><?php echo nl2br( esc_html( $o['address'] ) ); ?><?php echo $o['tax_id'] ? '<br>' . esc_html( $o['tax_label'] . ' / Tax ID: ' . $o['tax_id'] ) : ''; ?></div></div>
		<div class="meta"><h1><?php echo esc_html( $title ); ?></h1>
			<div><b><?php esc_html_e( 'Number', 'wbw-payments' ); ?></b> <?php echo esc_html( $txn['invoice_no'] ? $txn['invoice_no'] : strtoupper( substr( $txn['uuid'], 0, 8 ) ) ); ?></div>
			<div><b><?php esc_html_e( 'Date', 'wbw-payments' ); ?></b> <?php echo esc_html( $date ); ?></div>
			<?php if ( 'test' === $txn['mode'] ) : ?><span class="test"><?php esc_html_e( 'TEST – not a real payment', 'wbw-payments' ); ?></span><?php endif; ?>
		</div>
	</div>
	<span class="stamp"><?php echo esc_html( $stamp[ $txn['status'] ] ?? '' ); ?></span>
	<div class="cols">
		<div><h3><?php esc_html_e( 'Billed to', 'wbw-payments' ); ?></h3><?php echo esc_html( $txn['name'] ); ?><div class="muted"><?php echo esc_html( $txn['email'] ); ?></div></div>
		<div><h3><?php esc_html_e( 'Payment', 'wbw-payments' ); ?></h3><?php echo esc_html( $gw ? $gw->label() : '—' ); ?><?php echo $txn['gateway_ref'] && $paid ? '<div class="muted">' . esc_html__( 'Reference', 'wbw-payments' ) . ': ' . esc_html( $txn['gateway_ref'] ) . '</div>' : ''; ?></div>
	</div>
	<table>
		<thead><tr><th><?php esc_html_e( 'Description', 'wbw-payments' ); ?></th><th class="r"><?php esc_html_e( 'Amount', 'wbw-payments' ); ?></th></tr></thead>
		<tbody><tr><td><?php echo esc_html( $txn['description'] ); ?><?php echo $txn['property_id'] && get_post( $txn['property_id'] ) ? '<div class="muted">' . esc_html( get_the_title( $txn['property_id'] ) ) . '</div>' : ''; ?></td><td class="r"><?php echo esc_html( WBWPAY_Core::money( $txn['amount'], $txn['currency'] ) ); ?></td></tr></tbody>
	</table>
	<table class="tot">
		<?php if ( $txn['tax'] > 0 ) : ?>
		<tr><td class="r"><?php esc_html_e( 'Subtotal', 'wbw-payments' ); ?></td><td class="r" style="width:180px"><?php echo esc_html( WBWPAY_Core::money( $txn['amount'], $txn['currency'] ) ); ?></td></tr>
		<tr><td class="r"><?php echo esc_html( $o['tax_label'] ); ?></td><td class="r"><?php echo esc_html( WBWPAY_Core::money( $txn['tax'], $txn['currency'] ) ); ?></td></tr>
		<?php endif; ?>
		<tr class="g"><td class="r"><?php echo esc_html( $paid ? __( 'Total paid', 'wbw-payments' ) : __( 'Total due', 'wbw-payments' ) ); ?></td><td class="r" style="width:180px"><?php echo esc_html( WBWPAY_Core::money( $txn['total'], $txn['currency'] ) ); ?></td></tr>
	</table>
	<?php if ( $o['inv_note'] ) : ?><div class="note"><?php echo nl2br( esc_html( $o['inv_note'] ) ); ?></div><?php endif; ?>
</div>
</body></html>
		<?php
		return ob_get_clean();
	}
}
