<?php
/**
 * QR codes, made on your own website: byte mode, versions 1 to 10.
 *
 * Nothing is sent anywhere. The code is drawn as SVG.
 *
 * @package wbw-restaurant-qr-code-menu
 */

defined( 'ABSPATH' ) || exit;

/**
 * QR code encoder.
 */
class WBWQM_QR {

	/** Error correction: L, M, Q, H. Data codewords per block and error codewords per block, versions 1 to 10. */
	const BLOCKS = array(
		'L' => array( 1 => array( 7, array( 19 ) ), array( 10, array( 34 ) ), array( 15, array( 55 ) ), array( 20, array( 80 ) ), array( 26, array( 108 ) ), array( 18, array( 68, 68 ) ), array( 20, array( 78, 78 ) ), array( 24, array( 97, 97 ) ), array( 30, array( 116, 116 ) ), array( 18, array( 68, 68, 69, 69 ) ) ),
		'M' => array( 1 => array( 10, array( 16 ) ), array( 16, array( 28 ) ), array( 26, array( 44 ) ), array( 18, array( 32, 32 ) ), array( 24, array( 43, 43 ) ), array( 16, array( 27, 27, 27, 27 ) ), array( 18, array( 31, 31, 31, 31 ) ), array( 22, array( 38, 38, 39, 39 ) ), array( 22, array( 36, 36, 36, 37, 37 ) ), array( 26, array( 43, 43, 43, 43, 44 ) ) ),
		'Q' => array( 1 => array( 13, array( 13 ) ), array( 22, array( 22 ) ), array( 18, array( 17, 17 ) ), array( 26, array( 24, 24 ) ), array( 18, array( 15, 15, 16, 16 ) ), array( 24, array( 19, 19, 19, 19 ) ), array( 18, array( 14, 14, 15, 15, 15, 15 ) ), array( 22, array( 18, 18, 18, 18, 19, 19 ) ), array( 20, array( 16, 16, 16, 16, 17, 17, 17, 17 ) ), array( 24, array( 19, 19, 19, 19, 19, 19, 20, 20 ) ) ),
	);

	/** Format bits of each level. */
	const LEVEL_BITS = array(
		'L' => 1,
		'M' => 0,
		'Q' => 3,
	);

	/** Alignment pattern centres, versions 2 to 10. */
	const ALIGN = array( 2 => array( 6, 18 ), array( 6, 22 ), array( 6, 26 ), array( 6, 30 ), array( 6, 34 ), array( 6, 22, 38 ), array( 6, 24, 42 ), array( 6, 26, 46 ), array( 6, 28, 50 ) );

	/** Modules: true is dark. @var array */
	private $m = array();

	/** Function modules that data may not use. @var array */
	private $f = array();

	/** Size in modules. @var int */
	private $n = 0;

	/**
	 * Matrix for a text, or null when the text is too long.
	 *
	 * @param string $text  Text, sent as UTF-8 bytes.
	 * @param string $level L, M or Q.
	 * @return array|null Rows of booleans.
	 */
	public static function matrix( $text, $level = 'M' ) {
		$level = isset( self::BLOCKS[ $level ] ) ? $level : 'M';
		$bytes = array_values( unpack( 'C*', (string) $text ) ? unpack( 'C*', (string) $text ) : array() );
		foreach ( self::BLOCKS[ $level ] as $v => $b ) {
			$cap = (int) floor( ( array_sum( $b[1] ) * 8 - 4 - ( $v < 10 ? 8 : 16 ) ) / 8 );
			if ( count( $bytes ) <= $cap ) {
				$q = new self();
				return $q->make( $bytes, $v, $level );
			}
		}
		return null;
	}

	/**
	 * Longest text in bytes.
	 *
	 * @param string $level L, M or Q.
	 * @return int
	 */
	public static function most( $level = 'M' ) {
		$b = self::BLOCKS[ isset( self::BLOCKS[ $level ] ) ? $level : 'M' ][10];
		return (int) floor( ( array_sum( $b[1] ) * 8 - 4 - 16 ) / 8 );
	}

	/**
	 * SVG of a text.
	 *
	 * @param string $text  Text.
	 * @param array  $args  dark, light, size (px, 0 = fluid), level, label (accessible name).
	 * @return string SVG or ''.
	 */
	public static function svg( $text, $args = array() ) {
		$a = wp_parse_args(
			$args,
			array(
				'dark'  => '#000000',
				'light' => '#ffffff',
				'size'  => 0,
				'level' => 'M',
				'label' => '',
			)
		);
		$mx = self::matrix( $text, $a['level'] );
		if ( ! $mx ) {
			return '';
		}
		$n    = count( $mx );
		$w    = $n + 8;
		$path = '';
		foreach ( $mx as $y => $row ) {
			for ( $x = 0; $x < $n; $x++ ) {
				if ( ! $row[ $x ] ) {
					continue;
				}
				$run = 1;
				while ( $x + $run < $n && $row[ $x + $run ] ) {
					++$run;
				}
				$path .= 'M' . ( $x + 4 ) . ' ' . ( $y + 4 ) . 'h' . $run . 'v1h-' . $run . 'z';
				$x    += $run - 1;
			}
		}
		$size = (int) $a['size'] ? ' width="' . (int) $a['size'] . '" height="' . (int) $a['size'] . '"' : '';
		$lab  = '' !== $a['label'] ? ' role="img" aria-label="' . esc_attr( $a['label'] ) . '"' : ' aria-hidden="true"';
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $w . ' ' . $w . '"' . $size . $lab . ' shape-rendering="crispEdges">'
			. '<rect width="' . $w . '" height="' . $w . '" fill="' . esc_attr( $a['light'] ) . '"/>'
			. '<path d="' . $path . '" fill="' . esc_attr( $a['dark'] ) . '"/></svg>';
	}

	/**
	 * Build the symbol.
	 *
	 * @param int[]  $bytes Data.
	 * @param int    $v     Version.
	 * @param string $level Level.
	 * @return array
	 */
	private function make( $bytes, $v, $level ) {
		$this->n = 17 + 4 * $v;
		$this->m = array_fill( 0, $this->n, array_fill( 0, $this->n, false ) );
		$this->f = $this->m;
		$this->functions( $v, $level );
		$this->codewords( $this->interleave( $this->data( $bytes, $v, $level ), $v, $level ) );
		$best = null;
		$keep = null;
		for ( $mask = 0; $mask < 8; $mask++ ) {
			$this->mask( $mask );
			$this->format( $level, $mask );
			$p = $this->penalty();
			if ( null === $best || $p < $best ) {
				$best = $p;
				$keep = $mask;
			}
			$this->mask( $mask );
		}
		$this->mask( $keep );
		$this->format( $level, $keep );
		return $this->m;
	}

	/**
	 * Set a function module.
	 *
	 * @param int  $x    Column.
	 * @param int  $y    Row.
	 * @param bool $dark Dark.
	 */
	private function put( $x, $y, $dark ) {
		$this->m[ $y ][ $x ] = (bool) $dark;
		$this->f[ $y ][ $x ] = true;
	}

	/**
	 * Finder, timing and alignment patterns, and version bits.
	 *
	 * @param int    $v     Version.
	 * @param string $level Level.
	 */
	private function functions( $v, $level ) {
		$n = $this->n;
		for ( $i = 0; $i < $n; $i++ ) {
			$this->put( 6, $i, 0 === $i % 2 );
			$this->put( $i, 6, 0 === $i % 2 );
		}
		foreach ( array( array( 3, 3 ), array( $n - 4, 3 ), array( 3, $n - 4 ) ) as $c ) {
			for ( $dy = -4; $dy <= 4; $dy++ ) {
				for ( $dx = -4; $dx <= 4; $dx++ ) {
					$x = $c[0] + $dx;
					$y = $c[1] + $dy;
					if ( $x >= 0 && $x < $n && $y >= 0 && $y < $n ) {
						$d = max( abs( $dx ), abs( $dy ) );
						$this->put( $x, $y, 2 !== $d && 4 !== $d );
					}
				}
			}
		}
		if ( $v >= 2 ) {
			$pos  = self::ALIGN[ $v ];
			$last = count( $pos ) - 1;
			foreach ( $pos as $i => $px ) {
				foreach ( $pos as $j => $py ) {
					if ( ( 0 === $i && 0 === $j ) || ( 0 === $i && $last === $j ) || ( $last === $i && 0 === $j ) ) {
						continue;
					}
					for ( $dy = -2; $dy <= 2; $dy++ ) {
						for ( $dx = -2; $dx <= 2; $dx++ ) {
							$this->put( $px + $dx, $py + $dy, 1 !== max( abs( $dx ), abs( $dy ) ) );
						}
					}
				}
			}
		}
		$this->format( $level, 0 );
		if ( $v >= 7 ) {
			$r = $v;
			for ( $i = 0; $i < 12; $i++ ) {
				$r = ( $r << 1 ) ^ ( ( $r >> 11 ) * 0x1F25 );
			}
			$bits = ( $v << 12 ) | $r;
			for ( $i = 0; $i < 18; $i++ ) {
				$dark = ( $bits >> $i ) & 1;
				$a    = $n - 11 + $i % 3;
				$b    = intdiv( $i, 3 );
				$this->put( $a, $b, $dark );
				$this->put( $b, $a, $dark );
			}
		}
	}

	/**
	 * Format bits.
	 *
	 * @param string $level Level.
	 * @param int    $mask  Mask.
	 */
	private function format( $level, $mask ) {
		$n    = $this->n;
		$data = ( self::LEVEL_BITS[ $level ] << 3 ) | $mask;
		$r    = $data;
		for ( $i = 0; $i < 10; $i++ ) {
			$r = ( $r << 1 ) ^ ( ( $r >> 9 ) * 0x537 );
		}
		$bits = ( ( $data << 10 ) | ( $r & 0x3FF ) ) ^ 0x5412;
		$b    = static function ( $i ) use ( $bits ) {
			return ( $bits >> $i ) & 1;
		};
		for ( $i = 0; $i <= 5; $i++ ) {
			$this->put( 8, $i, $b( $i ) );
		}
		$this->put( 8, 7, $b( 6 ) );
		$this->put( 8, 8, $b( 7 ) );
		$this->put( 7, 8, $b( 8 ) );
		for ( $i = 9; $i < 15; $i++ ) {
			$this->put( 14 - $i, 8, $b( $i ) );
		}
		for ( $i = 0; $i < 8; $i++ ) {
			$this->put( $n - 1 - $i, 8, $b( $i ) );
		}
		for ( $i = 8; $i < 15; $i++ ) {
			$this->put( 8, $n - 15 + $i, $b( $i ) );
		}
		$this->put( 8, $n - 8, true );
	}

	/**
	 * Data codewords with mode, length, terminator and padding.
	 *
	 * @param int[]  $bytes Data.
	 * @param int    $v     Version.
	 * @param string $level Level.
	 * @return int[]
	 */
	private function data( $bytes, $v, $level ) {
		$cap  = array_sum( self::BLOCKS[ $level ][ $v ][1] ) * 8;
		$bits = '0100' . str_pad( decbin( count( $bytes ) ), $v < 10 ? 8 : 16, '0', STR_PAD_LEFT );
		foreach ( $bytes as $c ) {
			$bits .= str_pad( decbin( $c ), 8, '0', STR_PAD_LEFT );
		}
		$bits .= str_repeat( '0', min( 4, $cap - strlen( $bits ) ) );
		$bits .= str_repeat( '0', ( 8 - strlen( $bits ) % 8 ) % 8 );
		$out   = array_map( 'bindec', str_split( $bits, 8 ) );
		for ( $p = 0xEC; count( $out ) < $cap / 8; $p ^= 0xEC ^ 0x11 ) {
			$out[] = $p;
		}
		return $out;
	}

	/**
	 * Multiply in GF(256).
	 *
	 * @param int $x A.
	 * @param int $y B.
	 * @return int
	 */
	private static function mul( $x, $y ) {
		$z = 0;
		for ( $i = 7; $i >= 0; $i-- ) {
			$z  = ( $z << 1 ) ^ ( ( $z >> 7 ) * 0x11D );
			$z ^= ( ( $y >> $i ) & 1 ) * $x;
		}
		return $z;
	}

	/**
	 * Error correction codewords.
	 *
	 * @param int[] $data Block.
	 * @param int   $deg  Number of codewords.
	 * @return int[]
	 */
	private static function ecc( $data, $deg ) {
		$div       = array_fill( 0, $deg, 0 );
		$div[ $deg - 1 ] = 1;
		$root      = 1;
		for ( $i = 0; $i < $deg; $i++ ) {
			for ( $j = 0; $j < $deg; $j++ ) {
				$div[ $j ] = self::mul( $div[ $j ], $root );
				if ( $j + 1 < $deg ) {
					$div[ $j ] ^= $div[ $j + 1 ];
				}
			}
			$root = self::mul( $root, 2 );
		}
		$res = array_fill( 0, $deg, 0 );
		foreach ( $data as $b ) {
			$factor = $b ^ array_shift( $res );
			$res[]  = 0;
			for ( $i = 0; $i < $deg; $i++ ) {
				$res[ $i ] ^= self::mul( $div[ $i ], $factor );
			}
		}
		return $res;
	}

	/**
	 * Split into blocks, add error correction and interleave.
	 *
	 * @param int[]  $data  Codewords.
	 * @param int    $v     Version.
	 * @param string $level Level.
	 * @return int[]
	 */
	private function interleave( $data, $v, $level ) {
		list( $deg, $lens ) = self::BLOCKS[ $level ][ $v ];
		$blocks = array();
		$eccs   = array();
		$k      = 0;
		foreach ( $lens as $len ) {
			$b        = array_slice( $data, $k, $len );
			$k       += $len;
			$blocks[] = $b;
			$eccs[]   = self::ecc( $b, $deg );
		}
		$out = array();
		for ( $i = 0; $i < max( $lens ); $i++ ) {
			foreach ( $blocks as $b ) {
				if ( $i < count( $b ) ) {
					$out[] = $b[ $i ];
				}
			}
		}
		for ( $i = 0; $i < $deg; $i++ ) {
			foreach ( $eccs as $e ) {
				$out[] = $e[ $i ];
			}
		}
		return $out;
	}

	/**
	 * Place codewords in the zigzag order.
	 *
	 * @param int[] $words Codewords.
	 */
	private function codewords( $words ) {
		$n     = $this->n;
		$total = count( $words ) * 8;
		$i     = 0;
		for ( $right = $n - 1; $right >= 1; $right -= 2 ) {
			if ( 6 === $right ) {
				$right = 5;
			}
			for ( $vert = 0; $vert < $n; $vert++ ) {
				for ( $j = 0; $j < 2; $j++ ) {
					$x  = $right - $j;
					$up = 0 === ( ( $right + 1 ) & 2 );
					$y  = $up ? $n - 1 - $vert : $vert;
					if ( ! $this->f[ $y ][ $x ] && $i < $total ) {
						$this->m[ $y ][ $x ] = (bool) ( ( $words[ $i >> 3 ] >> ( 7 - ( $i & 7 ) ) ) & 1 );
						++$i;
					}
				}
			}
		}
	}

	/**
	 * Flip data modules by a mask (calling it twice undoes it).
	 *
	 * @param int $mask 0 to 7.
	 */
	private function mask( $mask ) {
		for ( $y = 0; $y < $this->n; $y++ ) {
			for ( $x = 0; $x < $this->n; $x++ ) {
				if ( $this->f[ $y ][ $x ] ) {
					continue;
				}
				switch ( $mask ) {
					case 0:
						$flip = 0 === ( $x + $y ) % 2;
						break;
					case 1:
						$flip = 0 === $y % 2;
						break;
					case 2:
						$flip = 0 === $x % 3;
						break;
					case 3:
						$flip = 0 === ( $x + $y ) % 3;
						break;
					case 4:
						$flip = 0 === ( intdiv( $x, 3 ) + intdiv( $y, 2 ) ) % 2;
						break;
					case 5:
						$flip = 0 === $x * $y % 2 + $x * $y % 3;
						break;
					case 6:
						$flip = 0 === ( $x * $y % 2 + $x * $y % 3 ) % 2;
						break;
					default:
						$flip = 0 === ( ( $x + $y ) % 2 + $x * $y % 3 ) % 2;
				}
				if ( $flip ) {
					$this->m[ $y ][ $x ] = ! $this->m[ $y ][ $x ];
				}
			}
		}
	}

	/**
	 * Penalty score of the symbol: runs, blocks, finder-like patterns, balance.
	 *
	 * @return int
	 */
	private function penalty() {
		$n     = $this->n;
		$score = 0;
		$lines = array();
		for ( $i = 0; $i < $n; $i++ ) {
			$row = '';
			$col = '';
			for ( $j = 0; $j < $n; $j++ ) {
				$row .= $this->m[ $i ][ $j ] ? '1' : '0';
				$col .= $this->m[ $j ][ $i ] ? '1' : '0';
			}
			$lines[] = $row;
			$lines[] = $col;
		}
		$dark = 0;
		foreach ( $lines as $k => $l ) {
			if ( preg_match_all( '/0{5,}|1{5,}/', $l, $runs ) ) {
				foreach ( $runs[0] as $r ) {
					$score += strlen( $r ) - 2;
				}
			}
			$pad    = '0000' . $l . '0000';
			$score += 40 * ( substr_count( $pad, '10111010000' ) + substr_count( $pad, '00001011101' ) );
			if ( 0 === $k % 2 ) {
				$dark += substr_count( $l, '1' );
			}
		}
		for ( $y = 0; $y < $n - 1; $y++ ) {
			for ( $x = 0; $x < $n - 1; $x++ ) {
				$c = $this->m[ $y ][ $x ];
				if ( $c === $this->m[ $y ][ $x + 1 ] && $c === $this->m[ $y + 1 ][ $x ] && $c === $this->m[ $y + 1 ][ $x + 1 ] ) {
					$score += 3;
				}
			}
		}
		$score += 10 * intdiv( abs( $dark * 20 - $n * $n * 10 ), $n * $n );
		return $score;
	}
}
