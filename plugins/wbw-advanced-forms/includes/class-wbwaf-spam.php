<?php
/**
 * Protection against spam: a hidden trap, the time, words, links, a limit per visitor, a question, a CAPTCHA and Akismet.
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

class WBWAF_Spam {

	/** A mark that only this website can make. */
	public static function sign( $text ) {
		return substr( hash_hmac( 'sha256', 'wbwaf|' . $text, wp_salt( 'nonce' ) ), 0, 32 );
	}

	/** Hidden fields of a form: when it was made, the trap and the question. */
	public static function fields( $form, $s ) {
		$now = time();
		$h   = '<input type="hidden" name="t" value="' . $now . '"><input type="hidden" name="ts" value="' . self::sign( $form . '|' . $now ) . '">';
		if ( 'no' !== ( $s['trap'] ?? 'yes' ) ) {
			$h .= '<div class="wbwaf-trap" aria-hidden="true"><label>' . esc_html__( 'Leave this field empty', 'wbw-advanced-forms' ) . '<input type="text" name="company_website" value="" tabindex="-1" autocomplete="off"></label></div>';
		}
		return $h;
	}

	/** The question of a form: text and, for a sum, the hidden numbers. */
	public static function question( $form, $s ) {
		$own = trim( (string) ( $s['ask_q'] ?? '' ) );
		if ( '' !== $own && '' !== trim( (string) ( $s['ask_a'] ?? '' ) ) ) {
			return array( $own, '' );
		}
		$a = wp_rand( 2, 9 );
		$b = wp_rand( 1, 9 );
		/* translators: 1 and 2: small numbers */
		return array( sprintf( __( 'What is %1$d plus %2$d?', 'wbw-advanced-forms' ), $a, $b ), '<input type="hidden" name="qa" value="' . $a . '"><input type="hidden" name="qb" value="' . $b . '"><input type="hidden" name="qs" value="' . self::sign( "$form|$a|$b" ) . '">' );
	}

	/** CAPTCHA services: name, script, name of the answer, address of the check. */
	public static function services() {
		return array(
			'turnstile' => array( 'Cloudflare Turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', 'cf-turnstile-response', 'https://challenges.cloudflare.com/turnstile/v0/siteverify' ),
			'hcaptcha'  => array( 'hCaptcha', 'https://js.hcaptcha.com/1/api.js?render=explicit', 'h-captcha-response', 'https://api.hcaptcha.com/siteverify' ),
			'recaptcha' => array( 'Google reCAPTCHA v2', 'https://www.google.com/recaptcha/api.js?render=explicit', 'g-recaptcha-response', 'https://www.google.com/recaptcha/api/siteverify' ),
		);
	}

	public static function script() {
		$o = WBWAF_Options::get();
		return $o['cap'] && $o['cap_site'] && $o['cap_secret'] ? array( 'kind' => $o['cap'], 'site' => $o['cap_site'], 'src' => self::services()[ $o['cap'] ][1] ) : null;
	}

	private static function ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return (string) apply_filters( 'wbwaf_ip', rest_is_ip_address( $ip ) ? $ip : '' );
	}

	/** The address of the visitor as the owner wants to keep it: not, without its last part, or whole. */
	public static function ip_to_keep() {
		$how = WBWAF_Options::get( 'ip' );
		return 'full' === $how ? self::ip() : ( 'part' === $how ? wp_privacy_anonymize_ip( self::ip() ) : '' );
	}

	/** Problems that the visitor can solve. Returns array( key of the field, text ) or null. */
	public static function stop( $form, $s, $p ) {
		$t   = WBWAF_Fields::texts();
		$get = static function ( $k ) use ( $p ) {
			return is_scalar( $p[ $k ] ?? null ) ? trim( (string) $p[ $k ] ) : '';
		};
		if ( 'yes' === ( $s['ask'] ?? '' ) ) {
			$own = trim( (string) ( $s['ask_a'] ?? '' ) );
			if ( '' !== $own && '' !== trim( (string) ( $s['ask_q'] ?? '' ) ) ) {
				$ok = in_array( strtolower( $get( 'q' ) ), array_map( 'trim', explode( ',', strtolower( $own ) ) ), true );
			} else {
				$ok = hash_equals( self::sign( $form . '|' . $get( 'qa' ) . '|' . $get( 'qb' ) ), $get( 'qs' ) ) && is_numeric( $get( 'q' ) ) && (int) $get( 'q' ) === (int) $get( 'qa' ) + (int) $get( 'qb' );
			}
			if ( ! $ok ) {
				return array( '_q', $t['answer'] );
			}
		}
		$max = (int) WBWAF_Options::get( 'limit' );
		if ( $max && self::ip() ) {
			$k = 'wbwaf_l_' . substr( self::sign( 'ip|' . $form . '|' . self::ip() ), 0, 20 );
			$n = (int) get_transient( $k );
			if ( $n >= $max ) {
				return array( '', __( 'You have sent this form several times. Please wait ten minutes and try again.', 'wbw-advanced-forms' ) );
			}
			set_transient( $k, $n + 1, 10 * MINUTE_IN_SECONDS );
		}
		$cap = 'yes' === ( $s['captcha'] ?? '' ) ? self::script() : null;
		if ( $cap ) {
			$v = self::services()[ $cap['kind'] ];
			$r = '' === $get( $v[2] ) ? null : wp_remote_post( $v[3], array( 'timeout' => 8, 'body' => array( 'secret' => WBWAF_Options::get( 'cap_secret' ), 'response' => $get( $v[2] ) ) ) );
			$j = $r && ! is_wp_error( $r ) ? json_decode( wp_remote_retrieve_body( $r ), true ) : null;
			if ( empty( $j['success'] ) ) {
				return array( '_cap', $t['human'] );
			}
		}
		return null;
	}

	/** A reason why this is spam, or ''. It is sorted out without a word to the sender. */
	public static function smells( $form, $s, $p, $data, $email ) {
		if ( 'no' !== ( $s['trap'] ?? 'yes' ) && ! empty( $p['company_website'] ) ) {
			return __( 'The hidden field was filled in', 'wbw-advanced-forms' );
		}
		$t = is_scalar( $p['t'] ?? null ) ? (string) $p['t'] : '';
		if ( ! is_string( $p['ts'] ?? null ) || ! hash_equals( self::sign( $form . '|' . $t ), $p['ts'] ) ) {
			return __( 'Not sent from your form', 'wbw-advanced-forms' );
		}
		if ( 'no' !== ( $s['speed'] ?? 'yes' ) && time() - (int) $t < 2 ) {
			return __( 'Filled in faster than a person can', 'wbw-advanced-forms' );
		}
		$text = implode( "\n", array_column( $data, 'text' ) );
		foreach ( preg_split( '/[\r\n,]+/', (string) WBWAF_Options::get( 'words' ) ) as $w ) {
			if ( '' !== trim( $w ) && false !== stripos( $text, trim( $w ) ) ) {
				/* translators: %s: word */
				return sprintf( __( 'Contains “%s”', 'wbw-advanced-forms' ), trim( $w ) );
			}
		}
		$links = 0;
		foreach ( $data as $d ) {
			$links += in_array( $d['type'], array( 'text', 'textarea' ), true ) ? preg_match_all( '~https?://|www\.|\[url~i', $d['text'] ) : 0;
		}
		if ( $links > (int) WBWAF_Options::get( 'links' ) ) {
			return __( 'Too many links', 'wbw-advanced-forms' );
		}
		return WBWAF_Options::get( 'akismet' ) && self::akismet( $text, $email ) ? 'Akismet' : '';
	}

	public static function has_akismet() {
		return is_callable( array( 'Akismet', 'http_post' ) ) && is_callable( array( 'Akismet', 'get_api_key' ) ) && Akismet::get_api_key();
	}

	private static function akismet( $text, $email ) {
		if ( ! self::has_akismet() ) {
			return false;
		}
		$q = array(
			'blog'                 => home_url(),
			'user_ip'              => self::ip(),
			'user_agent'           => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
			'comment_type'         => 'contact-form',
			'comment_author_email' => $email,
			'comment_content'      => $text,
		);
		$r = Akismet::http_post( http_build_query( $q ), 'comment-check' );
		return is_array( $r ) && isset( $r[1] ) && 'true' === trim( $r[1] );
	}
}
