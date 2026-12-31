<?php
/**
 * Payment methods. Each one starts a payment and confirms it only from the
 * provider itself (signed webhook or a server-to-server lookup), never from
 * what the visitor's browser says.
 *
 * @package WBWPayments
 */

defined( 'ABSPATH' ) || exit;

class WBWPAY_Gateways {

	private static $all = null;

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'admin_post_wbwpay_return', array( __CLASS__, 'return_handler' ) );
		add_action( 'admin_post_nopriv_wbwpay_return', array( __CLASS__, 'return_handler' ) );
		foreach ( self::all() as $g ) {
			$g->hooks();
		}
	}

	/** @return WBWPAY_Gateway[] */
	public static function all() {
		if ( null === self::$all ) {
			$list = array(
				'manual'      => new WBWPAY_Gateway_Manual(),
				'stripe'      => new WBWPAY_Gateway_Stripe(),
				'paypal'      => new WBWPAY_Gateway_PayPal(),
				'sslcommerz'  => new WBWPAY_Gateway_SSLCommerz(),
				'woocommerce' => new WBWPAY_Gateway_WooCommerce(),
			);
			/**
			 * Add your own payment method: an object extending WBWPAY_Gateway.
			 *
			 * @param WBWPAY_Gateway[] $list Gateways by id.
			 */
			self::$all = (array) apply_filters( 'wbwpay_gateways', $list );
		}
		return self::$all;
	}

	public static function get( $id ) {
		$all = self::all();
		return $all[ $id ] ?? null;
	}

	/** Gateways switched on, set up and able to take the site currency. */
	public static function available() {
		return array_filter(
			self::all(),
			static function ( $g ) {
				return $g->ready() && $g->supports( WBWPAY_Core::currency() );
			}
		);
	}

	public static function routes() {
		register_rest_route(
			'wbwpay/v1',
			'/webhook/(?P<gw>[a-z0-9_-]+)',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true', // Each gateway verifies the signature or asks the provider.
				'callback'            => static function ( WP_REST_Request $r ) {
					$g = self::get( $r['gw'] );
					if ( ! $g || ! $g->ready() ) {
						return new WP_REST_Response( array( 'ok' => false ), 404 );
					}
					return $g->webhook( $r );
				},
			)
		);
	}

	public static function webhook_url( $id ) {
		return rest_url( 'wbwpay/v1/webhook/' . $id );
	}

	/** The visitor comes back from the provider: verify with the provider, then show the result. */
	public static function return_handler() {
		$uuid = isset( $_REQUEST['pay'] ) ? sanitize_key( wp_unslash( $_REQUEST['pay'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$gw   = isset( $_REQUEST['gw'] ) ? sanitize_key( wp_unslash( $_REQUEST['gw'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$res  = isset( $_REQUEST['res'] ) ? sanitize_key( wp_unslash( $_REQUEST['res'] ) ) : 'ok'; // phpcs:ignore WordPress.Security.NonceVerification
		$txn  = $uuid ? WBWPAY_Store::get( $uuid ) : null;
		$g    = self::get( $gw );
		if ( ! $txn || ! $g ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		if ( 'paid' !== $txn['status'] ) {
			if ( 'ok' === $res ) {
				$g->verify_return( $txn, wp_unslash( $_REQUEST ) ); // phpcs:ignore WordPress.Security.NonceVerification
			} else {
				WBWPAY_Store::log( 'info', 'Visitor came back without paying (' . $res . ').', $txn['id'], $gw );
			}
		}
		wp_safe_redirect( WBWPAY_Core::checkout_url( $txn, array( 'back' => $res ) ) );
		exit;
	}

	public static function return_url( $txn, $gw, $res = 'ok', $extra = '' ) {
		return add_query_arg(
			array(
				'action' => 'wbwpay_return',
				'gw'     => $gw,
				'pay'    => $txn['uuid'],
				'res'    => $res,
			),
			admin_url( 'admin-post.php' )
		) . $extra;
	}
}

/**
 * Base class for a payment method.
 */
abstract class WBWPAY_Gateway {

	public $id = '';

	abstract public function title();

	/** Short text for the dashboard. */
	public function about() {
		return '';
	}

	/** Setting fields: key => array( label, type, help ). Keys starting with test_/live_ follow the mode. */
	public function fields() {
		return array();
	}

	public function hooks() {}

	public function opt( $key, $def = '' ) {
		$g = WBWPAY_Core::options()['gateways'][ $this->id ] ?? array();
		return isset( $g[ $key ] ) && '' !== $g[ $key ] ? $g[ $key ] : $def;
	}

	/** A test_ or live_ setting, depending on the mode. */
	public function key( $name ) {
		return trim( (string) $this->opt( ( WBWPAY_Core::test_mode() ? 'test_' : 'live_' ) . $name ) );
	}

	public function enabled() {
		return (bool) $this->opt( 'enabled', 0 );
	}

	/** Switched on and has what it needs. */
	public function ready() {
		return $this->enabled() && $this->configured();
	}

	public function configured() {
		return true;
	}

	public function label() {
		return (string) $this->opt( 'label', $this->title() );
	}

	public function supports( $currency ) {
		return true;
	}

	/**
	 * Start paying. Return an URL to send the visitor to, or a WP_Error.
	 *
	 * @param array $txn Transaction.
	 * @return string|WP_Error
	 */
	abstract public function start( $txn );

	/** The visitor is back: ask the provider whether it was paid. */
	public function verify_return( $txn, $req ) {}

	public function webhook( WP_REST_Request $r ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	/** Return true when the provider refunded it, null when it cannot (record only), or a WP_Error. */
	public function refund( $txn ) {
		return null;
	}

	protected function log( $level, $msg, $txn = 0 ) {
		WBWPAY_Store::log( $level, $msg, is_array( $txn ) ? $txn['id'] : (int) $txn, $this->id );
	}

	/** wp_remote_request wrapper that returns decoded JSON or a WP_Error. */
	protected function http( $method, $url, $args = array() ) {
		$args = wp_parse_args( $args, array( 'timeout' => 30 ) );
		$args['method'] = $method;
		$res  = wp_remote_request( $url, $args );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code >= 400 ) {
			$msg = is_array( $body ) ? ( $body['error']['message'] ?? $body['message'] ?? $body['error_description'] ?? ( $body['details'][0]['description'] ?? '' ) ) : '';
			return new WP_Error( 'wbwpay_http', trim( 'HTTP ' . $code . ' ' . $msg ), array( 'code' => $code, 'body' => $body ) );
		}
		return is_array( $body ) ? $body : array();
	}
}

/* ====================================================================== */

/**
 * Manual payments: bank transfer, bKash, Nagad, Rocket, cash. The customer
 * sends the money and types the reference; an admin approves it.
 */
class WBWPAY_Gateway_Manual extends WBWPAY_Gateway {

	public $id = 'manual';

	public function title() {
		return __( 'Bank transfer / bKash / Nagad (manual)', 'wbw-payments' );
	}

	public function about() {
		return __( 'The customer pays you directly and types the transaction ID. You check your account and click Approve. Nothing to set up with a provider.', 'wbw-payments' );
	}

	public function fields() {
		return array(
			'label'        => array( __( 'Name at checkout', 'wbw-payments' ), 'text', __( 'For example "bKash or bank transfer".', 'wbw-payments' ) ),
			'instructions' => array( __( 'How to pay', 'wbw-payments' ), 'textarea', __( 'Your bKash / Nagad merchant number, bank account name, number, bank and branch. Shown at checkout with the amount.', 'wbw-payments' ) ),
			'ask_ref'      => array( __( 'Ask for the transaction ID', 'wbw-payments' ), 'checkbox', __( 'The customer types the bKash TrxID or bank reference, so you can match the payment.', 'wbw-payments' ) ),
		);
	}

	public function label() {
		return (string) $this->opt( 'label', __( 'bKash, Nagad or bank transfer', 'wbw-payments' ) );
	}

	public function configured() {
		return '' !== trim( (string) $this->opt( 'instructions' ) );
	}

	public function start( $txn ) {
		WBWPAY_Store::update( $txn['id'], array( 'gateway' => $this->id ) );
		return WBWPAY_Core::checkout_url( $txn, array( 'manual' => 1 ) );
	}
}

/* ====================================================================== */

/**
 * Stripe Checkout (cards, Apple Pay, Google Pay). Paid only after a signed
 * checkout.session.completed webhook or a server lookup of the session.
 */
class WBWPAY_Gateway_Stripe extends WBWPAY_Gateway {

	public $id = 'stripe';

	const API = 'https://api.stripe.com/v1/';

	public function title() {
		return __( 'Stripe (cards, Apple Pay, Google Pay)', 'wbw-payments' );
	}

	public function about() {
		return __( 'Hosted Stripe Checkout page. Use the secret keys from Stripe → Developers → API keys, and add the webhook URL below for the event checkout.session.completed (and charge.refunded).', 'wbw-payments' );
	}

	public function fields() {
		return array(
			'label'        => array( __( 'Name at checkout', 'wbw-payments' ), 'text', '' ),
			'test_secret'  => array( __( 'Test secret key', 'wbw-payments' ), 'password', 'sk_test_…' ),
			'test_whsec'   => array( __( 'Test webhook signing secret', 'wbw-payments' ), 'password', 'whsec_…' ),
			'live_secret'  => array( __( 'Live secret key', 'wbw-payments' ), 'password', 'sk_live_…' ),
			'live_whsec'   => array( __( 'Live webhook signing secret', 'wbw-payments' ), 'password', 'whsec_…' ),
		);
	}

	public function label() {
		return (string) $this->opt( 'label', __( 'Card (Visa, Mastercard, Amex)', 'wbw-payments' ) );
	}

	public function configured() {
		return '' !== $this->key( 'secret' );
	}

	public static function zero_decimal( $c ) {
		return in_array( strtolower( $c ), array( 'bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga', 'pyg', 'rwf', 'ugx', 'vnd', 'vuv', 'xaf', 'xof', 'xpf' ), true );
	}

	public static function minor( $amount, $c ) {
		return (int) round( (float) $amount * ( self::zero_decimal( $c ) ? 1 : 100 ) );
	}

	private function auth() {
		return array( 'Authorization' => 'Bearer ' . $this->key( 'secret' ) );
	}

	public function start( $txn ) {
		$cur  = strtolower( $txn['currency'] );
		$body = array(
			'mode'                                         => 'payment',
			'success_url'                                  => WBWPAY_Gateways::return_url( $txn, $this->id ) . '&session_id={CHECKOUT_SESSION_ID}',
			'cancel_url'                                   => WBWPAY_Gateways::return_url( $txn, $this->id, 'cancel' ),
			'client_reference_id'                          => $txn['uuid'],
			'metadata[wbwpay]'                             => $txn['uuid'],
			'payment_intent_data[metadata][wbwpay]'        => $txn['uuid'],
			'line_items[0][quantity]'                      => 1,
			'line_items[0][price_data][currency]'          => $cur,
			'line_items[0][price_data][unit_amount]'       => self::minor( $txn['total'], $cur ),
			'line_items[0][price_data][product_data][name]' => $txn['description'] ? $txn['description'] : get_bloginfo( 'name' ),
		);
		if ( is_email( $txn['email'] ) ) {
			$body['customer_email'] = $txn['email'];
		}
		$r = $this->http(
			'POST',
			self::API . 'checkout/sessions',
			array(
				'headers' => array_merge( $this->auth(), array( 'Idempotency-Key' => 'wbwpay-' . $txn['uuid'] . '-' . wp_generate_password( 6, false ) ) ),
				'body'    => $body,
			)
		);
		if ( is_wp_error( $r ) ) {
			$this->log( 'error', 'Could not start Stripe Checkout: ' . $r->get_error_message(), $txn );
			return $r;
		}
		WBWPAY_Store::update( $txn['id'], array( 'gateway' => $this->id, 'meta' => array( 'stripe_session' => $r['id'] ?? '' ) ) );
		$this->log( 'info', 'Stripe Checkout started, session ' . ( $r['id'] ?? '' ), $txn );
		return (string) ( $r['url'] ?? '' );
	}

	/** Look the session up at Stripe; the browser's word is not enough. */
	public function verify_return( $txn, $req ) {
		$sid = (string) ( $txn['meta']['stripe_session'] ?? '' );
		if ( '' === $sid ) {
			return;
		}
		$s = $this->http( 'GET', self::API . 'checkout/sessions/' . rawurlencode( $sid ), array( 'headers' => $this->auth() ) );
		if ( is_wp_error( $s ) ) {
			$this->log( 'warning', 'Session lookup failed, waiting for the webhook: ' . $s->get_error_message(), $txn );
			return;
		}
		$this->apply_session( $s, 'return' );
	}

	private function apply_session( $s, $source ) {
		$txn = WBWPAY_Store::get( (string) ( $s['client_reference_id'] ?? '' ) );
		if ( ! $txn || ( $txn['meta']['stripe_session'] ?? '' ) !== ( $s['id'] ?? '' ) ) {
			$this->log( 'warning', 'Stripe session does not belong to a payment here – ignored.' );
			return;
		}
		if ( 'paid' !== ( $s['payment_status'] ?? '' ) ) {
			return;
		}
		$amount = (int) ( $s['amount_total'] ?? 0 ) / ( self::zero_decimal( $s['currency'] ?? '' ) ? 1 : 100 );
		WBWPAY_Core::complete( $txn['id'], $this->id, (string) ( $s['payment_intent'] ?? $s['id'] ), $amount, (string) ( $s['currency'] ?? '' ), $source );
	}

	/** Stripe-Signature: t=…,v1=… is an HMAC-SHA256 of "t.payload" with the signing secret. */
	public function webhook( WP_REST_Request $r ) {
		$secret  = $this->key( 'whsec' );
		$payload = $r->get_body();
		$header  = (string) $r->get_header( 'stripe_signature' );
		if ( '' === $secret || ! self::valid_signature( $payload, $header, $secret ) ) {
			$this->log( 'warning', 'Webhook with a missing or wrong signature – rejected.' );
			return new WP_REST_Response( array( 'ok' => false ), 400 );
		}
		$e   = json_decode( $payload, true );
		$obj = $e['data']['object'] ?? array();
		switch ( $e['type'] ?? '' ) {
			case 'checkout.session.completed':
			case 'checkout.session.async_payment_succeeded':
				$this->apply_session( $obj, 'webhook' );
				break;
			case 'checkout.session.async_payment_failed':
				$txn = WBWPAY_Store::get( (string) ( $obj['client_reference_id'] ?? '' ) );
				if ( $txn ) {
					WBWPAY_Core::fail( $txn['id'], 'Stripe: payment failed', $this->id );
				}
				break;
			case 'charge.refunded':
				$txn = WBWPAY_Store::by_ref( $this->id, (string) ( $obj['payment_intent'] ?? '' ) );
				if ( $txn && ! empty( $obj['refunded'] ) ) {
					WBWPAY_Core::mark_refunded( $txn['id'], 'Refunded in Stripe', 'gateway' );
				}
				break;
		}
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	public static function valid_signature( $payload, $header, $secret, $tolerance = 300 ) {
		$t   = 0;
		$sig = array();
		foreach ( explode( ',', $header ) as $part ) {
			$kv = explode( '=', trim( $part ), 2 );
			if ( 2 !== count( $kv ) ) {
				continue;
			}
			if ( 't' === $kv[0] ) {
				$t = (int) $kv[1];
			} elseif ( 'v1' === $kv[0] ) {
				$sig[] = $kv[1];
			}
		}
		if ( ! $t || ! $sig || abs( time() - $t ) > $tolerance ) {
			return false;
		}
		$expected = hash_hmac( 'sha256', $t . '.' . $payload, $secret );
		foreach ( $sig as $s ) {
			if ( hash_equals( $expected, $s ) ) {
				return true;
			}
		}
		return false;
	}

	public function refund( $txn ) {
		if ( 0 !== strpos( (string) $txn['gateway_ref'], 'pi_' ) ) {
			return new WP_Error( 'wbwpay_refund', __( 'No Stripe payment id saved for this payment.', 'wbw-payments' ) );
		}
		$r = $this->http( 'POST', self::API . 'refunds', array( 'headers' => $this->auth(), 'body' => array( 'payment_intent' => $txn['gateway_ref'] ) ) );
		return is_wp_error( $r ) ? $r : true;
	}
}

/* ====================================================================== */

/**
 * PayPal Checkout (Orders v2). The order is captured by the server and the
 * captured amount is checked before the payment counts as paid.
 */
class WBWPAY_Gateway_PayPal extends WBWPAY_Gateway {

	public $id = 'paypal';

	public function title() {
		return __( 'PayPal', 'wbw-payments' );
	}

	public function about() {
		return __( 'Create an app in the PayPal Developer Dashboard (Sandbox for test, Live for real money) and paste its Client ID and Secret. Optional: add the webhook URL below and paste the Webhook ID.', 'wbw-payments' );
	}

	public function fields() {
		return array(
			'label'         => array( __( 'Name at checkout', 'wbw-payments' ), 'text', '' ),
			'test_client'   => array( __( 'Sandbox Client ID', 'wbw-payments' ), 'text', '' ),
			'test_secret'   => array( __( 'Sandbox Secret', 'wbw-payments' ), 'password', '' ),
			'test_webhook'  => array( __( 'Sandbox Webhook ID (optional)', 'wbw-payments' ), 'text', '' ),
			'live_client'   => array( __( 'Live Client ID', 'wbw-payments' ), 'text', '' ),
			'live_secret'   => array( __( 'Live Secret', 'wbw-payments' ), 'password', '' ),
			'live_webhook'  => array( __( 'Live Webhook ID (optional)', 'wbw-payments' ), 'text', '' ),
		);
	}

	public function label() {
		return (string) $this->opt( 'label', __( 'PayPal', 'wbw-payments' ) );
	}

	public function configured() {
		return '' !== $this->key( 'client' ) && '' !== $this->key( 'secret' );
	}

	public function supports( $c ) {
		return in_array( strtoupper( $c ), array( 'AUD', 'BRL', 'CAD', 'CNY', 'CZK', 'DKK', 'EUR', 'HKD', 'HUF', 'ILS', 'JPY', 'MYR', 'MXN', 'TWD', 'NZD', 'NOK', 'PHP', 'PLN', 'GBP', 'SGD', 'SEK', 'CHF', 'THB', 'USD' ), true );
	}

	private function base() {
		return WBWPAY_Core::test_mode() ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
	}

	private static function value( $amount, $c ) {
		return number_format( (float) $amount, in_array( strtoupper( $c ), array( 'HUF', 'JPY', 'TWD' ), true ) ? 0 : 2, '.', '' );
	}

	private function token() {
		$cache = 'wbwpay_pp_' . md5( $this->base() . $this->key( 'client' ) );
		$t     = get_transient( $cache );
		if ( $t ) {
			return $t;
		}
		$r = $this->http(
			'POST',
			$this->base() . '/v1/oauth2/token',
			array(
				'headers' => array( 'Authorization' => 'Basic ' . base64_encode( $this->key( 'client' ) . ':' . $this->key( 'secret' ) ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
				'body'    => array( 'grant_type' => 'client_credentials' ),
			)
		);
		if ( is_wp_error( $r ) || empty( $r['access_token'] ) ) {
			return is_wp_error( $r ) ? $r : new WP_Error( 'wbwpay_pp', 'No PayPal token' );
		}
		set_transient( $cache, $r['access_token'], max( 60, (int) ( $r['expires_in'] ?? 600 ) - 120 ) );
		return $r['access_token'];
	}

	private function api( $method, $path, $body = null ) {
		$t = $this->token();
		if ( is_wp_error( $t ) ) {
			return $t;
		}
		$args = array( 'headers' => array( 'Authorization' => 'Bearer ' . $t, 'Content-Type' => 'application/json' ) );
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}
		return $this->http( $method, $this->base() . $path, $args );
	}

	public function start( $txn ) {
		$r = $this->api(
			'POST',
			'/v2/checkout/orders',
			array(
				'intent'              => 'CAPTURE',
				'purchase_units'      => array(
					array(
						'custom_id'   => $txn['uuid'],
						'description' => mb_substr( $txn['description'], 0, 120 ),
						'amount'      => array( 'currency_code' => $txn['currency'], 'value' => self::value( $txn['total'], $txn['currency'] ) ),
					),
				),
				'application_context' => array(
					'brand_name'          => mb_substr( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), 0, 120 ),
					'user_action'         => 'PAY_NOW',
					'shipping_preference' => 'NO_SHIPPING',
					'return_url'          => WBWPAY_Gateways::return_url( $txn, $this->id ),
					'cancel_url'          => WBWPAY_Gateways::return_url( $txn, $this->id, 'cancel' ),
				),
			)
		);
		if ( is_wp_error( $r ) ) {
			$this->log( 'error', 'Could not create the PayPal order: ' . $r->get_error_message(), $txn );
			return $r;
		}
		$url = '';
		foreach ( (array) ( $r['links'] ?? array() ) as $l ) {
			if ( in_array( $l['rel'] ?? '', array( 'approve', 'payer-action' ), true ) ) {
				$url = $l['href'];
			}
		}
		WBWPAY_Store::update( $txn['id'], array( 'gateway' => $this->id, 'meta' => array( 'paypal_order' => $r['id'] ?? '' ) ) );
		$this->log( 'info', 'PayPal order ' . ( $r['id'] ?? '' ) . ' created', $txn );
		return $url ? $url : new WP_Error( 'wbwpay_pp', __( 'PayPal did not return a payment link.', 'wbw-payments' ) );
	}

	/** Capture on our server and check what PayPal captured. */
	public function verify_return( $txn, $req ) {
		$order = (string) ( $txn['meta']['paypal_order'] ?? '' );
		if ( '' === $order || ( isset( $req['token'] ) && $req['token'] !== $order ) ) {
			$this->log( 'warning', 'Return with an unknown PayPal order – ignored.', $txn );
			return;
		}
		$r = $this->api( 'POST', '/v2/checkout/orders/' . rawurlencode( $order ) . '/capture', new stdClass() );
		if ( is_wp_error( $r ) ) {
			$data = $r->get_error_data();
			if ( 422 === (int) ( $data['code'] ?? 0 ) ) {
				$r = $this->api( 'GET', '/v2/checkout/orders/' . rawurlencode( $order ) ); // Already captured: read it.
			}
			if ( is_wp_error( $r ) ) {
				$this->log( 'error', 'PayPal capture failed: ' . $r->get_error_message(), $txn );
				return;
			}
		}
		$this->apply_capture( $r['purchase_units'][0]['payments']['captures'][0] ?? array(), $r['purchase_units'][0]['custom_id'] ?? $txn['uuid'], 'return' );
	}

	private function apply_capture( $cap, $uuid, $source ) {
		$txn = WBWPAY_Store::get( (string) ( $cap['custom_id'] ?? $uuid ) );
		if ( ! $txn || 'COMPLETED' !== ( $cap['status'] ?? '' ) ) {
			if ( $txn && 'PENDING' === ( $cap['status'] ?? '' ) ) {
				$this->log( 'info', 'PayPal capture is pending (e.g. eCheck) – waiting for the webhook.', $txn );
			}
			return;
		}
		WBWPAY_Core::complete( $txn['id'], $this->id, (string) $cap['id'], (float) ( $cap['amount']['value'] ?? -1 ), (string) ( $cap['amount']['currency_code'] ?? '' ), $source );
	}

	/** Webhooks are only used when a Webhook ID is set; PayPal checks the signature for us. */
	public function webhook( WP_REST_Request $r ) {
		$id = $this->key( 'webhook' );
		if ( '' === $id ) {
			return new WP_REST_Response( array( 'ok' => false ), 400 );
		}
		$event = json_decode( $r->get_body(), true );
		$check = $this->api(
			'POST',
			'/v1/notifications/verify-webhook-signature',
			array(
				'auth_algo'         => $r->get_header( 'paypal_auth_algo' ),
				'cert_url'          => $r->get_header( 'paypal_cert_url' ),
				'transmission_id'   => $r->get_header( 'paypal_transmission_id' ),
				'transmission_sig'  => $r->get_header( 'paypal_transmission_sig' ),
				'transmission_time' => $r->get_header( 'paypal_transmission_time' ),
				'webhook_id'        => $id,
				'webhook_event'     => $event,
			)
		);
		if ( is_wp_error( $check ) || 'SUCCESS' !== ( $check['verification_status'] ?? '' ) ) {
			$this->log( 'warning', 'PayPal webhook could not be verified – rejected.' );
			return new WP_REST_Response( array( 'ok' => false ), 400 );
		}
		$res = $event['resource'] ?? array();
		switch ( $event['event_type'] ?? '' ) {
			case 'PAYMENT.CAPTURE.COMPLETED':
				$this->apply_capture( $res, (string) ( $res['custom_id'] ?? '' ), 'webhook' );
				break;
			case 'PAYMENT.CAPTURE.DENIED':
				$txn = WBWPAY_Store::get( (string) ( $res['custom_id'] ?? '' ) );
				if ( $txn ) {
					WBWPAY_Core::fail( $txn['id'], 'PayPal: payment denied', $this->id );
				}
				break;
			case 'PAYMENT.CAPTURE.REFUNDED':
				$txn = WBWPAY_Store::by_ref( $this->id, (string) ( $res['id'] ?? '' ) );
				if ( $txn ) {
					WBWPAY_Core::mark_refunded( $txn['id'], 'Refunded in PayPal', 'gateway' );
				}
				break;
		}
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	public function refund( $txn ) {
		if ( '' === (string) $txn['gateway_ref'] ) {
			return new WP_Error( 'wbwpay_refund', __( 'No PayPal capture id saved for this payment.', 'wbw-payments' ) );
		}
		$r = $this->api( 'POST', '/v2/payments/captures/' . rawurlencode( $txn['gateway_ref'] ) . '/refund', new stdClass() );
		return is_wp_error( $r ) ? $r : true;
	}
}

/* ====================================================================== */

/**
 * SSLCommerz (Bangladesh: bKash, Nagad, Rocket, cards, internet banking).
 * Every success or IPN is checked with the SSLCommerz validation API.
 */
class WBWPAY_Gateway_SSLCommerz extends WBWPAY_Gateway {

	public $id = 'sslcommerz';

	public function title() {
		return __( 'SSLCommerz (bKash, Nagad, cards in Bangladesh)', 'wbw-payments' );
	}

	public function about() {
		return __( 'Get a free sandbox store at developer.sslcommerz.com for testing, and your live Store ID and password from SSLCommerz after approval. The IPN URL below is sent automatically with each payment.', 'wbw-payments' );
	}

	public function fields() {
		return array(
			'label'      => array( __( 'Name at checkout', 'wbw-payments' ), 'text', '' ),
			'test_store' => array( __( 'Sandbox Store ID', 'wbw-payments' ), 'text', '' ),
			'test_pass'  => array( __( 'Sandbox Store password', 'wbw-payments' ), 'password', '' ),
			'live_store' => array( __( 'Live Store ID', 'wbw-payments' ), 'text', '' ),
			'live_pass'  => array( __( 'Live Store password', 'wbw-payments' ), 'password', '' ),
		);
	}

	public function label() {
		return (string) $this->opt( 'label', __( 'bKash, Nagad, Rocket, cards or internet banking', 'wbw-payments' ) );
	}

	public function configured() {
		return '' !== $this->key( 'store' ) && '' !== $this->key( 'pass' );
	}

	public function supports( $c ) {
		return in_array( strtoupper( $c ), array( 'BDT', 'USD', 'EUR', 'GBP', 'AUD', 'CAD', 'SGD', 'INR', 'MYR', 'SAR', 'AED' ), true );
	}

	private function base() {
		return WBWPAY_Core::test_mode() ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';
	}

	public function start( $txn ) {
		$res = wp_remote_post(
			$this->base() . '/gwprocess/v4/api.php',
			array(
				'timeout' => 30,
				'body'    => array(
					'store_id'         => $this->key( 'store' ),
					'store_passwd'     => $this->key( 'pass' ),
					'total_amount'     => number_format( (float) $txn['total'], 2, '.', '' ),
					'currency'         => $txn['currency'],
					'tran_id'          => $txn['uuid'],
					'success_url'      => WBWPAY_Gateways::return_url( $txn, $this->id ),
					'fail_url'         => WBWPAY_Gateways::return_url( $txn, $this->id, 'fail' ),
					'cancel_url'       => WBWPAY_Gateways::return_url( $txn, $this->id, 'cancel' ),
					'ipn_url'          => WBWPAY_Gateways::webhook_url( $this->id ),
					'cus_name'         => $txn['name'] ? $txn['name'] : 'Customer',
					'cus_email'        => is_email( $txn['email'] ) ? $txn['email'] : get_option( 'admin_email' ),
					'cus_phone'        => (string) ( $txn['meta']['phone'] ?? '01700000000' ),
					'cus_add1'         => 'N/A',
					'cus_city'         => 'N/A',
					'cus_country'      => 'Bangladesh',
					'shipping_method'  => 'NO',
					'num_of_item'      => 1,
					'product_name'     => mb_substr( $txn['description'] ? $txn['description'] : 'Real estate service', 0, 250 ),
					'product_category' => 'Real estate',
					'product_profile'  => 'non-physical-goods',
					'value_a'          => (string) $txn['id'],
				),
			)
		);
		$body = is_wp_error( $res ) ? array() : json_decode( wp_remote_retrieve_body( $res ), true );
		if ( empty( $body['GatewayPageURL'] ) || 'SUCCESS' !== ( $body['status'] ?? '' ) ) {
			$msg = is_wp_error( $res ) ? $res->get_error_message() : (string) ( $body['failedreason'] ?? 'no payment page' );
			$this->log( 'error', 'Could not start SSLCommerz: ' . $msg, $txn );
			return new WP_Error( 'wbwpay_ssl', __( 'The payment page could not be opened. Please try another payment method.', 'wbw-payments' ) );
		}
		WBWPAY_Store::update( $txn['id'], array( 'gateway' => $this->id, 'meta' => array( 'ssl_session' => (string) ( $body['sessionkey'] ?? '' ) ) ) );
		$this->log( 'info', 'SSLCommerz session started', $txn );
		return (string) $body['GatewayPageURL'];
	}

	/** Ask SSLCommerz whether val_id is a valid, complete payment for this transaction. */
	private function validate( $val_id, $source ) {
		$r = $this->http(
			'GET',
			add_query_arg(
				array(
					'val_id'       => rawurlencode( $val_id ),
					'store_id'     => rawurlencode( $this->key( 'store' ) ),
					'store_passwd' => rawurlencode( $this->key( 'pass' ) ),
					'format'       => 'json',
				),
				$this->base() . '/validator/api/validationserverAPI.php'
			)
		);
		if ( is_wp_error( $r ) ) {
			$this->log( 'error', 'SSLCommerz validation failed: ' . $r->get_error_message() );
			return;
		}
		$txn = WBWPAY_Store::get( sanitize_key( (string) ( $r['tran_id'] ?? '' ) ) );
		if ( ! $txn ) {
			$this->log( 'warning', 'SSLCommerz validation for an unknown transaction – ignored.' );
			return;
		}
		if ( ! in_array( $r['status'] ?? '', array( 'VALID', 'VALIDATED' ), true ) ) {
			$this->log( 'warning', 'SSLCommerz says the payment is ' . ( $r['status'] ?? 'not valid' ), $txn );
			return;
		}
		if ( (int) ( $r['risk_level'] ?? 0 ) > 0 ) {
			WBWPAY_Store::update( $txn['id'], array( 'meta' => array( 'risk' => (string) ( $r['risk_title'] ?? 'risky' ) ) ) );
			$this->log( 'warning', 'SSLCommerz marked this payment as risky – please check it in the SSLCommerz panel before approving.', $txn );
			return;
		}
		WBWPAY_Core::complete( $txn['id'], $this->id, (string) ( $r['bank_tran_id'] ?? $val_id ), (float) ( $r['currency_amount'] ?? -1 ), (string) ( $r['currency_type'] ?? '' ), $source );
	}

	public function verify_return( $txn, $req ) {
		if ( ! empty( $req['val_id'] ) ) {
			$this->validate( sanitize_text_field( (string) $req['val_id'] ), 'return' );
		}
	}

	/** IPN: SSLCommerz posts val_id; we validate it with their API. */
	public function webhook( WP_REST_Request $r ) {
		$val = sanitize_text_field( (string) $r->get_param( 'val_id' ) );
		if ( '' !== $val ) {
			$this->validate( $val, 'webhook' );
		} elseif ( in_array( $r->get_param( 'status' ), array( 'FAILED', 'CANCELLED' ), true ) ) {
			$txn = WBWPAY_Store::get( sanitize_key( (string) $r->get_param( 'tran_id' ) ) );
			if ( $txn ) {
				WBWPAY_Core::fail( $txn['id'], 'SSLCommerz: ' . sanitize_text_field( (string) $r->get_param( 'status' ) ), $this->id );
			}
		}
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}
}

/* ====================================================================== */

/**
 * WooCommerce: use any payment method installed in WooCommerce. A WooCommerce
 * order is made for the payment; it counts as paid when WooCommerce says so.
 */
class WBWPAY_Gateway_WooCommerce extends WBWPAY_Gateway {

	public $id = 'woocommerce';

	public function title() {
		return __( 'WooCommerce payment methods', 'wbw-payments' );
	}

	public function about() {
		return class_exists( 'WooCommerce' )
			? __( 'Uses the payment methods you set up in WooCommerce → Settings → Payments. Each payment becomes a WooCommerce order.', 'wbw-payments' )
			: __( 'Install and activate WooCommerce to use its payment methods here.', 'wbw-payments' );
	}

	public function fields() {
		return array( 'label' => array( __( 'Name at checkout', 'wbw-payments' ), 'text', '' ) );
	}

	public function label() {
		return (string) $this->opt( 'label', __( 'Other payment methods', 'wbw-payments' ) );
	}

	public function configured() {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_create_order' );
	}

	public function supports( $c ) {
		return function_exists( 'get_woocommerce_currency' ) && strtoupper( get_woocommerce_currency() ) === strtoupper( $c );
	}

	public function hooks() {
		add_action( 'woocommerce_payment_complete', array( $this, 'wc_paid' ) );
		add_action( 'woocommerce_order_status_processing', array( $this, 'wc_paid' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'wc_paid' ) );
		add_action( 'woocommerce_order_status_refunded', array( $this, 'wc_refunded' ) );
		add_action( 'woocommerce_order_status_failed', array( $this, 'wc_failed' ) );
		add_filter( 'woocommerce_get_return_url', array( $this, 'wc_return' ), 10, 2 );
	}

	public function start( $txn ) {
		try {
			$order = wc_create_order( array( 'customer_id' => (int) $txn['user_id'] ) );
			$fee   = new WC_Order_Item_Fee();
			$fee->set_name( $txn['description'] ? $txn['description'] : __( 'Payment', 'wbw-payments' ) );
			$fee->set_amount( $txn['total'] );
			$fee->set_total( $txn['total'] );
			$fee->set_tax_status( 'none' );
			$order->add_item( $fee );
			if ( is_email( $txn['email'] ) ) {
				$order->set_billing_email( $txn['email'] );
			}
			$order->set_billing_first_name( $txn['name'] );
			$order->update_meta_data( '_wbwpay_uuid', $txn['uuid'] );
			$order->calculate_totals( false );
			$order->save();
		} catch ( Exception $e ) {
			$this->log( 'error', 'Could not create the WooCommerce order: ' . $e->getMessage(), $txn );
			return new WP_Error( 'wbwpay_wc', __( 'The order could not be created.', 'wbw-payments' ) );
		}
		WBWPAY_Store::update( $txn['id'], array( 'gateway' => $this->id, 'gateway_ref' => (string) $order->get_id() ) );
		$this->log( 'info', 'WooCommerce order #' . $order->get_id() . ' created', $txn );
		return $order->get_checkout_payment_url();
	}

	private function txn_for( $order_id ) {
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
		$uuid  = $order ? (string) $order->get_meta( '_wbwpay_uuid' ) : '';
		return $uuid ? array( $order, WBWPAY_Store::get( $uuid ) ) : array( null, null );
	}

	public function wc_paid( $order_id ) {
		list( $order, $txn ) = $this->txn_for( $order_id );
		if ( $txn && $order->is_paid() ) {
			WBWPAY_Core::complete( $txn['id'], $this->id, (string) $order_id, (float) $order->get_total(), $order->get_currency(), 'woocommerce' );
		}
	}

	public function wc_refunded( $order_id ) {
		list( , $txn ) = $this->txn_for( $order_id );
		if ( $txn ) {
			WBWPAY_Core::mark_refunded( $txn['id'], 'Refunded in WooCommerce', 'gateway' );
		}
	}

	public function wc_failed( $order_id ) {
		list( , $txn ) = $this->txn_for( $order_id );
		if ( $txn ) {
			WBWPAY_Core::fail( $txn['id'], 'WooCommerce order failed', $this->id );
		}
	}

	public function wc_return( $url, $order ) {
		$uuid = $order ? (string) $order->get_meta( '_wbwpay_uuid' ) : '';
		$txn  = $uuid ? WBWPAY_Store::get( $uuid ) : null;
		return $txn ? WBWPAY_Core::checkout_url( $txn, array( 'back' => 'ok' ) ) : $url;
	}

	public function refund( $txn ) {
		if ( ! function_exists( 'wc_create_refund' ) ) {
			return null;
		}
		$r = wc_create_refund(
			array(
				'order_id'       => (int) $txn['gateway_ref'],
				'amount'         => $txn['total'],
				'reason'         => __( 'Refund from WBW Real Estate Payments', 'wbw-payments' ),
				'refund_payment' => true,
			)
		);
		return is_wp_error( $r ) ? $r : true;
	}
}
