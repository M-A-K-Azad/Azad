<?php
/**
 * Style presets: colours and shapes that all pictures of the website can share.
 *
 * @package WBWInteractiveImage
 */

defined( 'ABSPATH' ) || exit;

class WBWII_Styles {

	const MAX = 30;

	/** Key => name, point, window, text, small text, button, corners. */
	public static function own_and_ready() {
		$out = array(
			'rose' => array( __( 'Rose', 'wbw-interactive-image' ), '#be185d', '#ffffff', '#2d1020', '#6a4c5b', '#be185d', 14 ),
			'ocean' => array( __( 'Ocean', 'wbw-interactive-image' ), '#0369a1', '#ffffff', '#0f1f2e', '#4a5b6b', '#0369a1', 10 ),
			'leaf' => array( __( 'Leaf', 'wbw-interactive-image' ), '#15803d', '#ffffff', '#14231a', '#4b5d52', '#15803d', 14 ),
			'fire' => array( __( 'Fire', 'wbw-interactive-image' ), '#c2410c', '#fffaf5', '#2b1509', '#6b5145', '#9a3412', 6 ),
			'grape' => array( __( 'Grape', 'wbw-interactive-image' ), '#7c3aed', '#ffffff', '#1e1533', '#5b5270', '#5b21b6', 20 ),
			'snow' => array( __( 'Snow', 'wbw-interactive-image' ), '#ffffff', '#ffffff', '#111827', '#4b5563', '#111827', 12 ),
			'night' => array( __( 'Night', 'wbw-interactive-image' ), '#facc15', '#161b26', '#f4f6fa', '#aeb7c6', '#facc15', 14 ),
			'ink' => array( __( 'Ink', 'wbw-interactive-image' ), '#111827', '#111827', '#ffffff', '#d1d5db', '#ffffff', 2 ),
		);
		foreach ( WBWII_Options::get( 'styles' ) as $k => $v ) {
			$out[ $k ] = $v;
		}
		return $out;
	}

	public static function names() {
		$out = array( '' => __( 'Colour of the website (Settings)', 'wbw-interactive-image' ) );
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
			$one  = array( '' === $name ? __( 'My style', 'wbw-interactive-image' ) : $name );
			foreach ( array( '#be185d', '#ffffff', '#111827', '#4b5563', '#be185d' ) as $i => $d ) {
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
		return '--ii-acc:' . $v[1] . ';--ii-on:' . self::on( $v[1] ) . ';--ii-bg:' . $v[2] . ';--ii-ink:' . $v[3] . ';--ii-soft:' . $v[4] . ';--ii-btn:' . $v[5] . ';--ii-btnon:' . self::on( $v[5] ) . ';--ii-r:' . (int) $v[6] . 'px';
	}

	/** CSS of all presets, for the page. */
	public static function css() {
		$main = WBWII_Options::get( 'main' );
		$css  = ':root{--wbwii-site:' . $main . ';--wbwii-on:' . self::on( $main ) . '}';
		foreach ( self::own_and_ready() as $k => $v ) {
			$css .= '.wbwii.is-' . $k . '{' . self::vars( $v ) . '}';
		}
		return $css;
	}
}
