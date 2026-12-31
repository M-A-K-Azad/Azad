<?php
/**
 * Settings of the shared integrations. Keys, tokens and passwords are kept apart in an option
 * that is not loaded on every page, and are never printed back into the admin page.
 *
 * @package WBWCore
 */

defined( 'ABSPATH' ) || exit;

class WBWCORE_Settings {

	const OPTION  = 'wbwcore_settings';
	const SECRETS = 'wbwcore_secrets';

	public static function defaults() {
		return array(
			// Maps.
			'map_provider'  => 'osm',
			'map_lat'       => '23.8103',
			'map_lng'       => '90.4125',
			'map_zoom'      => 12,
			// Email.
			'from_name'     => '',
			'from_email'    => '',
			'notify_email'  => '',
			'smtp_on'       => 0,
			'smtp_host'     => '',
			'smtp_port'     => 587,
			'smtp_secure'   => 'tls',
			'smtp_user'     => '',
			// SMS.
			'sms_provider'  => 'none',
			'twilio_sid'    => '',
			'twilio_from'   => '',
			'sms_url'       => '',
			'sms_method'    => 'GET',
			'sms_country'   => '+880',
			// WhatsApp.
			'wa_number'     => '',
			'wa_message'    => __( 'Hello, I found your website and I am interested in a property.', 'wbw-real-estate-core' ),
			'wa_cloud'      => 0,
			'wa_phone_id'   => '',
			// Payments.
			'currency'      => 'BDT',
			'currency_sym'  => '৳',
			'pay_link'      => '',
			'pay_note'      => '',
			// Analytics.
			'ga4'           => '',
			'pixel'         => '',
			'track_leads'   => 1,
			// AI.
			'ai_provider'   => 'anthropic',
			'ai_model'      => '',
			// Design.
			'brand_on'      => 0,
			'brand_color'   => '#0e7c66',
			'brand_radius'  => 14,
			'brand_font'    => '',
			// Notifications.
			'notify_sms_to' => '',
			'sms_events'    => array(),
			'log_on'        => 1,
			// Access and performance.
			'role_on'       => 1,
			'dedupe'        => 1,
		);
	}

	/** Names of the secret fields and what they are for. */
	public static function secret_fields() {
		return array(
			'google_maps_key' => __( 'Google Maps API key', 'wbw-real-estate-core' ),
			'mapbox_token'    => __( 'Mapbox access token', 'wbw-real-estate-core' ),
			'smtp_pass'       => __( 'SMTP password', 'wbw-real-estate-core' ),
			'twilio_token'    => __( 'Twilio auth token', 'wbw-real-estate-core' ),
			'wa_token'        => __( 'WhatsApp Cloud API token', 'wbw-real-estate-core' ),
			'ai_key'          => __( 'AI API key', 'wbw-real-estate-core' ),
		);
	}

	public static function all() {
		$o = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	public static function get( $key, $fallback = null ) {
		$o = self::all();
		return array_key_exists( $key, $o ) ? $o[ $key ] : $fallback;
	}

	public static function secret( $key ) {
		$s = get_option( self::SECRETS, array() );
		return is_array( $s ) && isset( $s[ $key ] ) ? (string) $s[ $key ] : '';
	}

	/** "••••••••3f9a" – enough to recognise a key, never enough to use it. */
	public static function mask( $value ) {
		$value = (string) $value;
		if ( '' === $value ) {
			return '';
		}
		return str_repeat( '•', 8 ) . ( strlen( $value ) > 10 ? substr( $value, -4 ) : '' );
	}

	/**
	 * Saves the posted form. Empty secret fields keep the saved value; "clear" removes it.
	 *
	 * @param array $in      Posted settings.
	 * @param array $secrets Posted secrets.
	 * @param array $clear   Secret names to remove.
	 */
	public static function save( $in, $secrets, $clear ) {
		$d   = self::defaults();
		$old = self::all();
		$out = $old;
		$txt = array( 'map_lat', 'map_lng', 'from_name', 'smtp_host', 'smtp_user', 'twilio_sid', 'twilio_from', 'sms_country', 'wa_phone_id', 'currency', 'currency_sym', 'ga4', 'pixel', 'ai_model', 'brand_font', 'notify_sms_to' );
		foreach ( $txt as $k ) {
			if ( isset( $in[ $k ] ) ) {
				$out[ $k ] = sanitize_text_field( $in[ $k ] );
			}
		}
		foreach ( array( 'from_email', 'notify_email' ) as $k ) {
			if ( isset( $in[ $k ] ) ) {
				$out[ $k ] = sanitize_email( $in[ $k ] );
			}
		}
		if ( isset( $in['pay_link'] ) ) {
			$out['pay_link'] = esc_url_raw( trim( $in['pay_link'] ), array( 'https', 'http' ) );
		}
		if ( isset( $in['sms_url'] ) ) {
			// esc_url_raw() drops braces, so the {to} and {message} placeholders are protected around it.
			$raw            = str_replace( array( '{to}', '{message}' ), array( 'WBWCORETO', 'WBWCOREMSG' ), trim( (string) $in['sms_url'] ) );
			$out['sms_url'] = str_replace( array( 'WBWCORETO', 'WBWCOREMSG' ), array( '{to}', '{message}' ), esc_url_raw( $raw, array( 'https', 'http' ) ) );
		}
		foreach ( array( 'wa_message', 'pay_note' ) as $k ) {
			if ( isset( $in[ $k ] ) ) {
				$out[ $k ] = sanitize_textarea_field( $in[ $k ] );
			}
		}
		if ( isset( $in['wa_number'] ) ) {
			$out['wa_number'] = preg_replace( '/[^0-9+]/', '', (string) $in['wa_number'] );
		}
		$choices = array(
			'map_provider' => array( 'osm', 'google', 'mapbox' ),
			'smtp_secure'  => array( 'none', 'ssl', 'tls' ),
			'sms_provider' => array( 'none', 'twilio', 'http' ),
			'sms_method'   => array( 'GET', 'POST' ),
			'ai_provider'  => array( 'anthropic', 'openai', 'gemini' ),
		);
		foreach ( $choices as $k => $allowed ) {
			if ( isset( $in[ $k ] ) && in_array( $in[ $k ], $allowed, true ) ) {
				$out[ $k ] = $in[ $k ];
			}
		}
		if ( 'notifications' === ( $in['_tab'] ?? '' ) ) {
			$out['sms_events'] = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['sms_events'] ?? array() ) ), array_keys( WBWCORE_Services::sms_events() ) ) );
		}
		if ( isset( $in['map_zoom'] ) ) {
			$out['map_zoom'] = max( 2, min( 19, (int) $in['map_zoom'] ) );
		}
		if ( isset( $in['smtp_port'] ) ) {
			$out['smtp_port'] = max( 1, min( 65535, (int) $in['smtp_port'] ) );
		}
		if ( isset( $in['brand_radius'] ) ) {
			$out['brand_radius'] = max( 0, min( 32, (int) $in['brand_radius'] ) );
		}
		if ( isset( $in['brand_color'] ) ) {
			$out['brand_color'] = sanitize_hex_color( $in['brand_color'] ) ? sanitize_hex_color( $in['brand_color'] ) : $d['brand_color'];
		}
		// Check boxes: only those that belong to the submitted tab.
		$boxes = array(
			'integrations'  => array( 'smtp_on', 'wa_cloud', 'track_leads' ),
			'design'        => array( 'brand_on' ),
			'notifications' => array( 'log_on' ),
			'access'        => array( 'role_on', 'dedupe' ),
		);
		$tab = isset( $in['_tab'] ) ? sanitize_key( $in['_tab'] ) : '';
		foreach ( $boxes[ $tab ] ?? array() as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		update_option( self::OPTION, $out );

		$s = get_option( self::SECRETS, array() );
		$s = is_array( $s ) ? $s : array();
		foreach ( self::secret_fields() as $k => $label ) {
			if ( in_array( $k, (array) $clear, true ) ) {
				unset( $s[ $k ] );
			} elseif ( isset( $secrets[ $k ] ) && '' !== trim( (string) $secrets[ $k ] ) && false === strpos( (string) $secrets[ $k ], '•' ) ) {
				$s[ $k ] = trim( sanitize_text_field( $secrets[ $k ] ) );
			}
		}
		update_option( self::SECRETS, $s, false );

		if ( $old['role_on'] !== $out['role_on'] ) {
			WBWCORE_Services::roles( (bool) $out['role_on'] );
		}
	}
}
