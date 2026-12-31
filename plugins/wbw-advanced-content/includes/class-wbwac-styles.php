<?php
/**
 * Style presets: colours and shapes that all widgets of the website can share.
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

class WBWAC_Styles {

	const MAX = 30;

	/** Key => name, accent, box, text, small text, button, corners. */
	public static function own_and_ready() {
		$out = array(
			'amber' => array( __( 'Amber', 'wbw-advanced-content' ), '#a16207', '#ffffff', '#231a08', '#62563f', '#a16207', 14 ),
			'ocean' => array( __( 'Ocean', 'wbw-advanced-content' ), '#0369a1', '#ffffff', '#0f1f2e', '#4a5b6b', '#0369a1', 10 ),
			'leaf' => array( __( 'Leaf', 'wbw-advanced-content' ), '#15803d', '#ffffff', '#14231a', '#4b5d52', '#15803d', 14 ),
			'rose' => array( __( 'Rose', 'wbw-advanced-content' ), '#be185d', '#ffffff', '#2d1020', '#6a4c5b', '#be185d', 18 ),
			'grape' => array( __( 'Grape', 'wbw-advanced-content' ), '#6d28d9', '#faf8ff', '#1e1533', '#5b5270', '#5b21b6', 20 ),
			'clay' => array( __( 'Clay', 'wbw-advanced-content' ), '#9a3412', '#fbf4ee', '#2b1509', '#6b5145', '#9a3412', 4 ),
			'night' => array( __( 'Night', 'wbw-advanced-content' ), '#facc15', '#161b26', '#f4f6fa', '#aeb7c6', '#facc15', 14 ),
			'ink' => array( __( 'Ink', 'wbw-advanced-content' ), '#111827', '#f3f4f6', '#111827', '#4b5563', '#111827', 0 ),
		);
		foreach ( WBWAC_Options::get( 'styles' ) as $k => $v ) {
			$out[ $k ] = $v;
		}
		return $out;
	}

	public static function names() {
		$out = array( '' => __( 'Colour of the website (Settings)', 'wbw-advanced-content' ) );
		foreach ( self::own_and_ready() as $k => $v ) {
			$out[ $k ] = $v[0];
		}
		return $out;
	}

	/** Own presets as they are saved. Keys begin with "own". */
	public static function clean( $raw ) {
		$out = array();
		foreach ( is_array( $raw ) ? $raw : array() as $k => $v ) {
			if ( ! is_array( $v ) || ! preg_match( '/^own[a-z0-9]{1,12}$/', (string) $k ) || count( $out ) >= self::MAX ) {
				continue;
			}
			$v    = array_values( $v );
			$name = is_scalar( $v[0] ?? null ) ? mb_substr( sanitize_text_field( $v[0] ), 0, 40 ) : '';
			$one  = array( '' === $name ? __( 'My style', 'wbw-advanced-content' ) : $name );
			foreach ( array( '#a16207', '#ffffff', '#111827', '#4b5563', '#a16207' ) as $i => $d ) {
				$c     = is_string( $v[ $i + 1 ] ?? null ) ? sanitize_hex_color( $v[ $i + 1 ] ) : '';
				$one[] = $c ? $c : $d;
			}
			$one[]     = max( 0, min( 60, (int) ( is_scalar( $v[6] ?? null ) ? $v[6] : 14 ) ) );
			$out[ $k ] = $one;
		}
		return $out;
	}

	private static function rgb( $hex ) {
		$hex = ltrim( $hex, '#' );
		$hex = 3 === strlen( $hex ) ? preg_replace( '/(.)/', '$1$1', $hex ) : $hex;
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	/** Contrast of two colours, 1 to 21. */
	public static function contrast( $a, $b ) {
		$l = array();
		foreach ( array( $a, $b ) as $hex ) {
			$n = 0;
			foreach ( self::rgb( $hex ) as $i => $c ) {
				$c /= 255;
				$n += array( 0.2126, 0.7152, 0.0722 )[ $i ] * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
			}
			$l[] = $n + 0.05;
		}
		return max( $l ) / min( $l );
	}

	/** White or nearly black, whichever is easier to read on the colour. */
	public static function on( $hex ) {
		return self::contrast( $hex, '#ffffff' ) >= min( 4.5, self::contrast( $hex, '#0b0f19' ) ) ? '#ffffff' : '#0b0f19';
	}

	public static function vars( $v ) {
		return '--ac-acc:' . $v[1] . ';--ac-on:' . self::on( $v[1] ) . ';--ac-bg:' . $v[2] . ';--ac-ink:' . $v[3] . ';--ac-soft:' . $v[4] . ';--ac-btn:' . $v[5] . ';--ac-btnon:' . self::on( $v[5] ) . ';--ac-r:' . (int) $v[6] . 'px';
	}

	/** CSS of all presets, for the page. */
	public static function css() {
		$main = WBWAC_Options::get( 'main' );
		$css  = ':root{--wbwac-site:' . $main . ';--wbwac-on:' . self::on( $main ) . '}';
		foreach ( self::own_and_ready() as $k => $v ) {
			$css .= '.wbwac.is-' . $k . '{' . self::vars( $v ) . '}';
		}
		return $css;
	}
}
