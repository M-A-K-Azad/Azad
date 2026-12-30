<?php
/**
 * E-mails: placeholders, the design and sending.
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

class WBWAF_Mail {

	/**
	 * Fills {placeholders}. $how: 'text', 'html' or 'url'.
	 * $c: data (list from WBWAF_Send), title and url of the page, form, id.
	 */
	public static function fill( $text, $c, $how = 'text' ) {
		$map = array(
			'site'   => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'title'  => $c['title'],
			'url'    => $c['url'],
			'form'   => $c['form'],
			'date'   => wp_date( get_option( 'date_format' ) ),
			'time'   => wp_date( get_option( 'time_format' ) ),
			'number' => $c['id'] ? $c['id'] : '',
		);
		foreach ( $c['data'] as $d ) {
			$map[ $d['key'] ] = $d['text'];
		}
		return preg_replace_callback(
			'/\{([a-z0-9_]+)\}/i',
			static function ( $m ) use ( $map, $c, $how ) {
				$k = strtolower( $m[1] );
				if ( 'all' === $k ) {
					return self::all( $c['data'], $how );
				}
				if ( ! array_key_exists( $k, $map ) ) {
					return in_array( $k, $c['keys'], true ) ? '' : $m[0];
				}
				return 'html' === $how ? nl2br( esc_html( $map[ $k ] ) ) : ( 'url' === $how ? rawurlencode( $map[ $k ] ) : $map[ $k ] );
			},
			(string) $text
		);
	}

	/** All answers as a table or as lines. */
	private static function all( $data, $how ) {
		$out = '';
		foreach ( $data as $d ) {
			if ( '' === $d['text'] ) {
				continue;
			}
			$out .= 'html' === $how
				? '<tr><td style="padding:8px 16px 8px 0;border-bottom:1px solid #e5e7eb;vertical-align:top;color:#4b5563;width:34%">' . esc_html( $d['label'] ) . '</td><td style="padding:8px 0;border-bottom:1px solid #e5e7eb;vertical-align:top;color:#111827">' . nl2br( esc_html( $d['text'] ) ) . '</td></tr>'
				: $d['label'] . ': ' . $d['text'] . "\n";
		}
		return 'html' === $how ? '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse">' . $out . '</table>' : $out;
	}

	/** The frame around the text. The owner can write another one in the settings. */
	public static function frame( $content ) {
		$o    = WBWAF_Options::get();
		$name = esc_html( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		$logo = $o['mail_logo'] ? '<img src="' . esc_url( $o['mail_logo'] ) . '" alt="' . $name . '" style="display:block;max-width:180px;max-height:70px;border:0">' : '<strong style="font-size:18px;color:#ffffff">' . $name . '</strong>';
		$foot = nl2br( esc_html( '' !== $o['mail_foot'] ? $o['mail_foot'] : $name ) );
		$html = false !== strpos( $o['mail_html'], '{content}' ) ? $o['mail_html'] : '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head><body style="margin:0;background:#f3f4f6"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6"><tr><td align="center" style="padding:24px 12px"><table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:10px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;color:#111827"><tr><td style="padding:20px 28px;background:{color}">{logo}</td></tr><tr><td style="padding:28px">{content}</td></tr><tr><td style="padding:16px 28px;border-top:1px solid #e5e7eb;color:#6b7280;font-size:13px">{footer}</td></tr></table></td></tr></table></body></html>';
		return strtr( $html, array( '{content}' => $content, '{logo}' => $logo, '{footer}' => $foot, '{color}' => $o['main'], '{site}' => $name ) );
	}

	/** Addresses of a line. A placeholder counts only when it is an e-mail field, so nobody can add receivers in a text field. */
	private static function to( $line, $c ) {
		$line = preg_replace_callback(
			'/\{([a-z0-9_]+)\}/i',
			static function ( $m ) use ( $c ) {
				foreach ( $c['data'] as $d ) {
					if ( strtolower( $m[1] ) === $d['key'] && 'email' === $d['type'] ) {
						return is_email( $d['text'] ) ? $d['text'] : '';
					}
				}
				return '';
			},
			(string) $line
		);
		return array_values( array_filter( array_map( 'trim', preg_split( '/[,;\s]+/', $line ) ), 'is_email' ) );
	}

	private static function line( $v ) {
		return trim( preg_replace( '/[\r\n]+/', ' ', wp_strip_all_tags( $v ) ) );
	}

	/** Sends one e-mail of the list. Returns true, false or null when it is not for this submission. */
	public static function send( $m, $c, $files ) {
		$if = isset( $m['if'] ) ? strtolower( trim( (string) $m['if'] ) ) : '';
		if ( '' !== $if ) {
			$have = '';
			foreach ( $c['data'] as $d ) {
				if ( $d['key'] === $if ) {
					$have = implode( "\n", array_filter( (array) $d['value'], 'is_scalar' ) );
				}
			}
			$want = strtolower( trim( (string) ( $m['is'] ?? '' ) ) );
			if ( '' === $want ? '' === $have : ! in_array( $want, explode( "\n", strtolower( $have ) ), true ) ) {
				return null;
			}
		}
		$to = self::to( '' !== trim( (string) ( $m['to'] ?? '' ) ) ? $m['to'] : get_option( 'admin_email' ), $c );
		if ( ! $to ) {
			return null;
		}
		$subject = self::line( self::fill( ! empty( $m['subject'] ) ? $m['subject'] : __( 'New message from {site}', 'wbw-advanced-forms' ), $c ) );
		$text    = ! empty( $m['text'] ) ? $m['text'] : '{all}';
		$plain   = 'yes' === ( $m['plain'] ?? '' );
		if ( $plain ) {
			$body = wp_strip_all_tags( self::fill( preg_replace( '~<br\s*/?>|</p>~i', "\n", $text ), $c ) );
		} else {
			$body = self::frame( self::fill( wpautop( wp_kses_post( $text ) ), $c, 'html' ) );
		}
		$h    = array( 'Content-Type: ' . ( $plain ? 'text/plain' : 'text/html' ) . '; charset=UTF-8' );
		$from = str_replace( array( '"', '<', '>' ), '', self::line( self::fill( (string) ( $m['from'] ?? '' ), $c ) ) );
		$addr = isset( $m['from_mail'] ) && is_email( trim( (string) $m['from_mail'] ) ) ? trim( $m['from_mail'] ) : '';
		if ( $from || $addr ) {
			$host = preg_replace( '/^www\./', '', (string) wp_parse_url( network_home_url(), PHP_URL_HOST ) );
			$h[]  = 'From: "' . ( $from ? $from : $c['site'] ) . '" <' . ( $addr ? $addr : 'wordpress@' . $host ) . '>';
		}
		$reply = self::to( (string) ( $m['reply'] ?? '' ), $c );
		if ( $reply ) {
			$h[] = 'Reply-To: ' . $reply[0];
		}
		foreach ( array( 'cc' => 'Cc', 'bcc' => 'Bcc' ) as $k => $n ) {
			foreach ( self::to( (string) ( $m[ $k ] ?? '' ), $c ) as $a ) {
				$h[] = $n . ': ' . $a;
			}
		}
		$att = array();
		if ( 'yes' === ( $m['attach'] ?? '' ) ) {
			foreach ( $files as $x ) {
				$name = $x['name'];
				for ( $i = 2; isset( $att[ $name ] ); $i++ ) {
					$name = $i . '-' . $x['name'];
				}
				$att[ $name ] = WBWAF_Store::path( $x['file'] );
			}
		}
		return wp_mail( $to, $subject, $body, $h, $att );
	}
}
