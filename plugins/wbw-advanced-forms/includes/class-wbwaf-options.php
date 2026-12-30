<?php
/**
 * The list of widgets and the settings.
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

class WBWAF_Options {

	const KEY = 'wbwaf_options';

	/** Key => name, what it does, icon. The order is the order in the dashboard. */
	public static function widgets() {
		return array(
			'form' => array(
				'title' => __( 'Forms', 'wbw-advanced-forms' ),
				'items' => array(
					'form' => array( __( 'Form', 'wbw-advanced-forms' ), __( 'A form with your own fields, steps, conditions, uploads, e-mails and connections.', 'wbw-advanced-forms' ), 'eicon-form-horizontal' ),
					'window' => array( __( 'Form in a Window', 'wbw-advanced-forms' ), __( 'A button that opens a form in a window over the page.', 'wbw-advanced-forms' ), 'eicon-lightbox-expand' ),
					'count' => array( __( 'Submission Counter', 'wbw-advanced-forms' ), __( 'How many people have sent a form, with an optional goal and a bar.', 'wbw-advanced-forms' ), 'eicon-counter' ),
				),
			),
		);
	}

	/** One entry of the list above: name, text, icon. */
	public static function widget( $key ) {
		foreach ( self::widgets() as $group ) {
			if ( isset( $group['items'][ $key ] ) ) {
				return $group['items'][ $key ];
			}
		}
		return array( $key, '', 'eicon-posts-grid' );
	}

	public static function keys() {
		$out = array();
		foreach ( self::widgets() as $group ) {
			$out = array_merge( $out, array_keys( $group['items'] ) );
		}
		return $out;
	}

	public static function defaults() {
		return array( 'off' => array(), 'main' => '#1d4ed8', 'keep' => 0, 'ip' => 'no', 'stats' => 1, 'words' => '', 'links' => 3, 'limit' => 5, 'akismet' => 0, 'cap' => '', 'cap_site' => '', 'cap_secret' => '', 'hubspot' => '', 'mailchimp' => '', 'brevo' => '', 'mail_logo' => '', 'mail_foot' => '', 'mail_html' => '', 'delete_data' => 0 );
	}

	public static function get( $key = '' ) {
		$o = get_option( self::KEY, array() );
		$o = ( is_array( $o ) ? $o : array() ) + self::defaults();
		return '' === $key ? $o : $o[ $key ];
	}

	public static function save( $new ) {
		update_option( self::KEY, self::clean( $new + self::get() ) );
	}

	public static function clean( $raw ) {
		$c       = self::defaults();
		$strings = static function ( $v ) {
			return array_filter( is_array( $v ) ? $v : array(), 'is_scalar' );
		};
		$c['off']  = array_values( array_intersect( self::keys(), $strings( $raw['off'] ?? array() ) ) );
		$main      = is_string( $raw['main'] ?? null ) ? sanitize_hex_color( $raw['main'] ) : '';
		$c['main'] = $main ? $main : $c['main'];
		$c['delete_data'] = empty( $raw['delete_data'] ) ? 0 : 1;
		$str = static function ( $k, $max = 500 ) use ( $raw ) {
			return is_scalar( $raw[ $k ] ?? null ) ? substr( trim( sanitize_text_field( $raw[ $k ] ) ), 0, $max ) : '';
		};
		$c['keep']  = max( 0, min( 3650, (int) $str( 'keep' ) ) );
		$c['ip']    = in_array( $str( 'ip' ), array( 'no', 'part', 'full' ), true ) ? $str( 'ip' ) : 'no';
		$c['stats'] = empty( $raw['stats'] ) ? 0 : 1;
		$c['words'] = is_string( $raw['words'] ?? null ) ? sanitize_textarea_field( $raw['words'] ) : '';
		$c['links'] = max( 0, min( 99, (int) $str( 'links' ) ) );
		$c['limit'] = max( 0, min( 999, (int) $str( 'limit' ) ) );
		$c['akismet'] = empty( $raw['akismet'] ) ? 0 : 1;
		$c['cap']   = in_array( $str( 'cap' ), array( 'turnstile', 'hcaptcha', 'recaptcha' ), true ) ? $str( 'cap' ) : '';
		foreach ( array( 'cap_site', 'cap_secret', 'hubspot', 'mailchimp', 'brevo' ) as $k ) {
			$c[ $k ] = preg_replace( '/[^\w.:\-]/', '', $str( $k ) );
		}
		$c['mail_logo'] = is_string( $raw['mail_logo'] ?? null ) ? esc_url_raw( $raw['mail_logo'], array( 'http', 'https' ) ) : '';
		$c['mail_foot'] = is_string( $raw['mail_foot'] ?? null ) ? sanitize_textarea_field( $raw['mail_foot'] ) : '';
		$c['mail_html'] = is_string( $raw['mail_html'] ?? null ) ? $raw['mail_html'] : '';
		return $c;
	}
}
