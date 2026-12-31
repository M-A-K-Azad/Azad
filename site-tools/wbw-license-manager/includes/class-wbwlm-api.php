<?php
/**
 * /wp-json/wbw/v1/check – the endpoint every WBW product calls.
 *
 * Keys issued here are answered from this plugin's table. A key that is not
 * here yet is passed to the old WBW License Server (while it is active); if
 * the old server knows it, the key is copied here and answered with the
 * owner's current grace period. So existing customers keep working and
 * every key moves over the first time its website checks in.
 *
 * @package WBWLicenseManager
 */

defined( 'ABSPATH' ) || exit;

class WBWLM_API {

	const ROUTE = '/check';
	const NS    = 'wbw/v1';

	/** @var callable|null The old server's handler. */
	private static $legacy = null;

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ), 100 );
	}

	public static function routes() {
		$server = rest_get_server();
		$routes = $server->get_routes( self::NS );
		$path   = '/' . self::NS . self::ROUTE;
		if ( isset( $routes[ $path ] ) ) {
			foreach ( $routes[ $path ] as $handler ) {
				if ( ! empty( $handler['callback'] ) && ! ( is_array( $handler['callback'] ) && __CLASS__ === $handler['callback'][0] ) ) {
					self::$legacy = $handler['callback'];
					break;
				}
			}
		}
		register_rest_route(
			self::NS,
			self::ROUTE,
			array(
				'methods'             => array( 'GET', 'POST' ),
				'callback'            => array( __CLASS__, 'check' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'license_key' => array(
						'type'     => 'string',
						'required' => true,
					),
					'product'     => array(
						'type'     => 'string',
						'required' => true,
					),
					'site_url'    => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			),
			true
		);
	}

	public static function has_legacy() {
		return null !== self::$legacy;
	}

	public static function check( WP_REST_Request $req ) {
		$key     = WBWLM_Store::normalize_key( $req->get_param( 'license_key' ) );
		$product = sanitize_key( (string) $req->get_param( 'product' ) );
		$site    = WBWLM_Store::normalize_site( (string) $req->get_param( 'site_url' ) );

		if ( ! WBWLM_Store::product( $product ) ) {
			return self::reply( 'invalid', $product, '', __( 'Unknown product.', 'wbw-license-manager' ) );
		}

		$row = $key ? WBWLM_Store::get_by_key( $key ) : null;
		if ( ! $row && $key ) {
			$row = self::migrate( $req, $key, $product, $site );
			if ( is_array( $row ) && isset( $row['_legacy_reply'] ) ) {
				return $row['_legacy_reply'];
			}
		}
		if ( ! $row ) {
			return self::reply( 'invalid', $product, '', __( 'License key not recognised. Get a key on webbuilderwordpress.com.', 'wbw-license-manager' ) );
		}
		if ( $row['product'] !== $product ) {
			return self::reply( 'invalid', $product, $key, __( 'This key belongs to a different product.', 'wbw-license-manager' ) );
		}
		if ( $row['site'] !== $site && ! self::same_site( $row['site'], $site ) ) {
			return self::reply( 'site_mismatch', $product, $key, __( 'This key is registered to a different website. Get a key for this website on webbuilderwordpress.com.', 'wbw-license-manager' ) );
		}

		WBWLM_Store::update( $row['id'], array( 'last_check' => WBWLM_Store::now() ) );
		$state = WBWLM_Store::state( $row );
		$msg   = array(
			'active'   => __( 'License key is active.', 'wbw-license-manager' ),
			'expiring' => __( 'License key expires soon. Get a new key to keep the product working.', 'wbw-license-manager' ),
			'grace'    => __( 'License key expired. Get a new key now – the product will be disabled soon.', 'wbw-license-manager' ),
			'expired'  => __( 'License key expired. The product is disabled until you get a new key.', 'wbw-license-manager' ),
			'revoked'  => __( 'This license key was revoked.', 'wbw-license-manager' ),
		);
		return self::reply( $state, $product, $key, $msg[ $state ], $row['expires_at'] );
	}

	/** example.com and example.com/ subfolder installs, http/https and www are treated alike. */
	private static function same_site( $a, $b ) {
		return strtok( $a, '/' ) === strtok( $b, '/' ) && ( false === strpos( $a, '/' ) || $a === $b );
	}

	/**
	 * Ask the old server about a key it issued, and copy it here if valid.
	 *
	 * @return array|null Row, or array with _legacy_reply for a rejection.
	 */
	private static function migrate( WP_REST_Request $req, $key, $product, $site ) {
		if ( ! self::$legacy || ! is_callable( self::$legacy ) ) {
			return null;
		}
		try {
			$res = call_user_func( self::$legacy, $req );
		} catch ( Throwable $e ) {
			return null;
		}
		$data = $res instanceof WP_REST_Response ? $res->get_data() : ( is_array( $res ) ? $res : null );
		if ( ! is_array( $data ) || empty( $data['expires_at'] ) || in_array( isset( $data['status'] ) ? $data['status'] : '', array( 'invalid', 'site_mismatch', 'revoked', 'missing' ), true ) ) {
			if ( is_array( $data ) ) {
				$data['grace_days'] = WBWLM_Store::grace( $product );
				return array( '_legacy_reply' => rest_ensure_response( $data ) );
			}
			return null;
		}
		$exp = strtotime( (string) $data['expires_at'] );
		if ( ! $exp ) {
			return null;
		}
		WBWLM_Store::insert(
			array(
				'license_key' => $key,
				'product'     => $product,
				'site'        => $site,
				'site_url'    => esc_url_raw( (string) $req->get_param( 'site_url' ) ),
				'email'       => '',
				'status'      => 'active',
				'issued_at'   => gmdate( 'Y-m-d H:i:s', $exp - 30 * DAY_IN_SECONDS ),
				'expires_at'  => gmdate( 'Y-m-d H:i:s', $exp ),
				'source'      => 'migrated',
			)
		);
		return WBWLM_Store::get_by_key( $key );
	}

	private static function reply( $state, $product, $key, $message, $expires = '' ) {
		$p     = WBWLM_Store::product( $product );
		$ts    = $expires ? strtotime( $expires . ' UTC' ) : 0;
		$valid = in_array( $state, array( 'active', 'expiring', 'grace' ), true );
		return rest_ensure_response(
			array(
				'valid'      => $valid,
				'status'     => $state,
				'expires_at' => $ts ? gmdate( 'c', $ts ) : null,
				'days_left'  => $ts ? (int) floor( ( $ts - time() ) / DAY_IN_SECONDS ) : 0,
				'grace_days' => WBWLM_Store::grace( $product ),
				'renew_url'  => WBWLM_Store::renew_url( $product, $key ),
				'tutorial'   => $p ? $p['tutorial'] : home_url( '/' ),
				'message'    => $message,
			)
		);
	}
}
