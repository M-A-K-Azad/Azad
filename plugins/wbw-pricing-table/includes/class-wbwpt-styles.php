<?php
/**
 * Style presets: colours and shapes that all tables of the website can share.
 *
 * @package WBWPricingTable
 */

defined( 'ABSPATH' ) || exit;

class WBWPT_Styles {

	const MAX = 30;

	/** Key => name, accent, card, text, small text, line, marked card, text on it, corners. */
	public static function own_and_ready() {
		$out = array(
			'leaf'  => array( __( 'Leaf', 'wbw-pricing-table' ), '#15803d', '#ffffff', '#14231a', '#4b5d52', '#d5e3d9', '#f0faf3', '#14231a', 14 ),
			'ocean' => array( __( 'Ocean', 'wbw-pricing-table' ), '#0369a1', '#ffffff', '#0f1f2e', '#4a5b6b', '#d3dfe9', '#0c4a6e', '#ffffff', 14 ),
			'grape' => array( __( 'Grape', 'wbw-pricing-table' ), '#7c3aed', '#ffffff', '#1e1533', '#5b5270', '#e0d9f0', '#f5f0ff', '#1e1533', 20 ),
			'fire'  => array( __( 'Fire', 'wbw-pricing-table' ), '#c2410c', '#fffaf5', '#2b1509', '#6b5145', '#f0dccd', '#c2410c', '#ffffff', 8 ),
			'rose'  => array( __( 'Rose', 'wbw-pricing-table' ), '#be185d', '#ffffff', '#2d1020', '#6a4c5b', '#f0d7e2', '#fff1f6', '#2d1020', 24 ),
			'sand'  => array( __( 'Sand', 'wbw-pricing-table' ), '#854d0e', '#fdfaf3', '#2b2213', '#675b45', '#e5dbc5', '#f5ecd8', '#2b2213', 2 ),
			'night' => array( __( 'Night', 'wbw-pricing-table' ), '#facc15', '#161b26', '#f4f6fa', '#aeb7c6', '#333c4d', '#212939', '#ffffff', 14 ),
			'ink'   => array( __( 'Ink', 'wbw-pricing-table' ), '#111827', '#ffffff', '#111827', '#4b5563', '#d1d5db', '#111827', '#ffffff', 0 ),
		);
		foreach ( WBWPT_Options::get( 'styles' ) as $k => $v ) {
			$out[ $k ] = $v;
		}
		return $out;
	}

	public static function names() {
		$out = array( '' => __( 'Colour of the website (Settings)', 'wbw-pricing-table' ) );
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
			$one  = array( '' === $name ? __( 'My style', 'wbw-pricing-table' ) : $name );
			foreach ( array( '#15803d', '#ffffff', '#111827', '#4b5563', '#d1d5db', '#f0faf3', '#111827' ) as $i => $d ) {
				$c     = is_string( $v[ $i + 1 ] ?? null ) ? sanitize_hex_color( $v[ $i + 1 ] ) : '';
				$one[] = $c ? $c : $d;
			}
			$one[]     = max( 0, min( 60, (int) ( is_scalar( $v[8] ?? null ) ? $v[8] : 14 ) ) );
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

	private static function mix( $a, $b, $part ) {
		$x = self::rgb( $a );
		$y = self::rgb( $b );
		return sprintf( '#%02x%02x%02x', round( $x[0] * $part + $y[0] * ( 1 - $part ) ), round( $x[1] * $part + $y[1] * ( 1 - $part ) ), round( $x[2] * $part + $y[2] * ( 1 - $part ) ) );
	}

	public static function vars( $v ) {
		$acc = self::contrast( $v[1], $v[6] ) >= 3 ? $v[1] : $v[7]; // Signs and buttons on the marked card must be visible.
		$on  = $acc === $v[1] ? self::on( $acc ) : ( self::contrast( $acc, $v[6] ) >= 4.5 ? $v[6] : self::on( $acc ) );
		return '--pt-acc:' . $v[1] . ';--pt-on:' . self::on( $v[1] ) . ';--pt-bg:' . $v[2] . ';--pt-ink:' . $v[3] . ';--pt-soft:' . $v[4] . ';--pt-line:' . $v[5] . ';--pt-top:' . $v[6] . ';--pt-topink:' . $v[7] . ';--pt-topsoft:' . self::mix( $v[7], $v[6], 0.82 ) . ';--pt-topacc:' . $acc . ';--pt-topon:' . $on . ';--pt-r:' . (int) $v[8] . 'px';
	}

	/** CSS of all presets, for the page. */
	public static function css() {
		$main = WBWPT_Options::get( 'main' );
		$css  = ':root{--wbwpt-site:' . $main . ';--wbwpt-on:' . self::on( $main ) . '}';
		foreach ( self::own_and_ready() as $k => $v ) {
			$css .= '.wbwpt.is-' . $k . '{' . self::vars( $v ) . '}';
		}
		return $css;
	}
}
