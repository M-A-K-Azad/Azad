<?php
/**
 * The HTML of charts, buttons and popups. The store and the previews in the settings use the same code.
 *
 * @package WBWSizeChart
 */

defined( 'ABSPATH' ) || exit;

class WBWSZ_View {

	private static $n = 0;

	/** A number as text, with the decimal sign the owner typed. */
	private static function number( $v, $step, $comma ) {
		$v = round( $v / $step ) * $step;
		$s = number_format( $v, 2, '.', '' );
		$s = rtrim( rtrim( $s, '0' ), '.' );
		return $comma ? str_replace( '.', ',', $s ) : $s;
	}

	/** Calculates every number of a cell into the partner unit: 86–91, 34 1/2, 34½, 85,5. Words stay as they are. */
	public static function convert( $text, $unit ) {
		$units = WBWSZ_Charts::units();
		$to    = $units[ $unit ][2];
		$times = $units[ $unit ][3];
		$step  = (float) WBWSZ_Options::get( 'met' === $units[ $to ][1] ? 'r_met' : 'r_imp' );
		$parts = array( '¼' => 0.25, '½' => 0.5, '¾' => 0.75, '⅛' => 0.125, '⅜' => 0.375, '⅝' => 0.625, '⅞' => 0.875, '⅓' => 1 / 3, '⅔' => 2 / 3 );
		return preg_replace_callback(
			'~(?:(\d+)\s+)?(\d+)/(\d+)|(\d+)?\s?([¼½¾⅛⅜⅝⅞⅓⅔])|\d+(?:[.,]\d+)?~u',
			static function ( $m ) use ( $times, $step, $parts ) {
				if ( ! empty( $m[5] ) ) {
					$v = (float) $m[4] + $parts[ $m[5] ];
				} elseif ( ! empty( $m[3] ) ) {
					$v = (float) $m[1] + (float) $m[2] / (float) $m[3];
				} else {
					$v = (float) str_replace( ',', '.', $m[0] );
				}
				return self::number( $v * $times, $step, empty( $m[3] ) && false !== strpos( $m[0], ',' ) );
			},
			$text
		);
	}

	/** Both units; CSS shows one of them. */
	private static function two( $met, $imp ) {
		return '<span class="wbwsz-met">' . esc_html( $met ) . '</span><span class="wbwsz-imp">' . esc_html( $imp ) . '</span>';
	}

	private static function pair( $text, $unit ) {
		$other = self::convert( $text, $unit );
		return $other === $text ? esc_html( $text ) : ( 'met' === WBWSZ_Charts::units()[ $unit ][1] ? self::two( $text, $other ) : self::two( $other, $text ) );
	}

	private static function table( $t, $title ) {
		$units  = WBWSZ_Charts::units();
		$switch = WBWSZ_Options::get( 'switch' );
		$cards  = 'cards' === WBWSZ_Options::get( 'm_table' );
		$role   = static function ( $name ) use ( $cards ) { // Cards change how the table is laid out, and with it what screen readers see.
			return $cards ? ' role="' . $name . '"' : '';
		};
		$html   = '<div class="wbwsz-scroll"><table class="wbwsz-table"' . $role( 'table' ) . '><caption class="wbwsz-sr">' . esc_html( '' !== $t['name'] ? $title . ' – ' . $t['name'] : $title ) . '</caption>';
		$names  = array();
		$labels = array();
		$head   = '';
		foreach ( $t['cols'] as $c ) {
			$unit = '';
			if ( $c['u'] ) {
				$own  = $units[ $c['u'] ][0];
				$pair = $units[ $units[ $c['u'] ][2] ][0];
				$unit = ' <span class="wbwsz-unit">(' . ( ! $switch ? esc_html( $own ) : ( 'met' === $units[ $c['u'] ][1] ? self::two( $own, $pair ) : self::two( $pair, $own ) ) ) . ')</span>';
			}
			$names[]  = $c['h'];
			$labels[] = esc_html( $c['h'] ) . $unit;
			$head   .= '<th scope="col"' . $role( 'columnheader' ) . '>' . esc_html( $c['h'] ) . $unit . '</th>';
		}
		if ( '' !== implode( '', $names ) ) {
			$html .= '<thead' . $role( 'rowgroup' ) . '><tr' . $role( 'row' ) . '>' . $head . '</tr></thead>';
		}
		$html .= '<tbody' . $role( 'rowgroup' ) . '>';
		foreach ( $t['rows'] as $r ) {
			$html .= '<tr' . $role( 'row' ) . '>';
			foreach ( $r as $i => $cell ) {
				$u     = $t['cols'][ $i ]['u'];
				$value = $u && $switch ? self::pair( $cell, $u ) : esc_html( $cell );
				$html .= 0 === $i
					? '<th scope="row"' . $role( 'rowheader' ) . ' data-size="' . esc_attr( $cell ) . '">' . $value . '</th>'
					: '<td' . $role( 'cell' ) . '>' . ( $cards ? '<span class="wbwsz-lab" aria-hidden="true">' . $labels[ $i ] . '</span>' : '' ) . '<span>' . ( '' === $cell ? '<span aria-hidden="true">–</span>' : $value ) . '</span></td>';
			}
			$html .= '</tr>';
		}
		return $html . '</tbody></table></div>';
	}

	/** A row of tabs. $items: id of the panel => array( text, extra attributes ). */
	private static function tabs( $items, $class, $label, $now ) {
		$html = '<div class="' . $class . '" role="tablist" aria-label="' . esc_attr( $label ) . '">';
		$i    = 0;
		foreach ( $items as $id => $item ) {
			$html .= '<button type="button" role="tab" id="' . $id . '-t" aria-controls="' . $id . '" aria-selected="' . ( $i === $now ? 'true' : 'false' ) . '"' . ( $i === $now ? '' : ' tabindex="-1"' ) . $item[1] . '>' . esc_html( $item[0] ) . '</button>';
			$i++;
		}
		return $html . '</div>';
	}

	private static function picture( $id, $class, $alt ) {
		$img = $id ? wp_get_attachment_image( $id, 'large', false, array( 'class' => $class, 'loading' => 'lazy', 'sizes' => '(max-width: 767px) 92vw, 700px' ) + ( '' === trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ? array( 'alt' => $alt ) : array() ) ) : '';
		return $img ? '<div class="wbwsz-pic">' . $img . '</div>' : '';
	}

	/** One chart: text, tables, notes, measuring steps. */
	private static function chart( $c, $open = 0 ) {
		$uid   = 'wbwsz' . ( ++self::$n );
		$units = WBWSZ_Charts::units();
		$met   = array();
		$imp   = array();
		$html  = '<div class="wbwsz-main">' . ( '' !== $c['intro'] ? '<div class="wbwsz-text">' . wpautop( wp_kses_post( $c['intro'] ) ) . '</div>' : '' );
		$pic   = self::picture( $c['image'], 'wbwsz-img', $c['title'] );
		$html .= 'top' === $c['image_pos'] ? $pic : '';
		if ( WBWSZ_Options::get( 'switch' ) ) {
			foreach ( $c['tables'] as $t ) {
				foreach ( $t['cols'] as $i => $col ) {
					if ( $col['u'] ) {
						$own          = $units[ $col['u'] ];
						$both         = array( $own[1] => $own[0], $units[ $own[2] ][1] => $units[ $own[2] ][0] );
						$met[ $both['met'] ] = 1;
						$imp[ $both['imp'] ] = 1;
					}
				}
			}
		}
		$tabs = array();
		$open = min( $open, max( 0, count( $c['tables'] ) - 1 ) );
		foreach ( $c['tables'] as $i => $t ) {
			/* translators: %d: number of a table */
			$tabs[ $uid . '-' . $i ] = array( '' !== $t['name'] ? $t['name'] : sprintf( __( 'Table %d', 'wbw-size-chart' ), $i + 1 ), $t['countries'] ? ' data-lands="' . esc_attr( implode( ' ', $t['countries'] ) ) . '"' : '' );
		}
		$many = count( $tabs ) > 1;
		if ( $many || $met ) {
			$html .= '<div class="wbwsz-bar">' . ( $many ? self::tabs( $tabs, 'wbwsz-tabs', __( 'Tables', 'wbw-size-chart' ), $open ) : '<span></span>' );
			if ( $met ) {
				$html .= '<div class="wbwsz-switch" role="group" aria-label="' . esc_attr__( 'Unit', 'wbw-size-chart' ) . '"><button type="button" data-unit="met" aria-pressed="true">' . esc_html( implode( ', ', array_keys( $met ) ) ) . '</button><button type="button" data-unit="imp" aria-pressed="false">' . esc_html( implode( ', ', array_keys( $imp ) ) ) . '</button></div>';
			}
			$html .= '</div>';
		}
		foreach ( $c['tables'] as $i => $t ) {
			$html .= '<div class="wbwsz-panel" id="' . $uid . '-' . $i . '"' . ( $many ? ' role="tabpanel" aria-labelledby="' . $uid . '-' . $i . '-t"' . ( $i === $open ? '' : ' hidden' ) : '' ) . '>' . self::table( $t, $c['title'] ) . ( '' !== $t['note'] ? '<div class="wbwsz-note">' . wpautop( wp_kses_post( $t['note'] ) ) . '</div>' : '' ) . '</div>';
		}
		$html .= ( 'bottom' === $c['image_pos'] ? $pic : '' ) . '</div>';

		$fig = 'own' === $c['figure'] ? self::picture( $c['fig_image'], 'wbwsz-fig', __( 'How to measure', 'wbw-size-chart' ) ) : WBWSZ_Figures::svg( $c['figure'], count( $c['steps'] ) );
		if ( $fig || $c['steps'] ) {
			$html .= '<div class="wbwsz-how"><h3>' . esc_html__( 'How to measure', 'wbw-size-chart' ) . '</h3><div class="wbwsz-how-in' . ( $fig ? '' : ' is-plain' ) . '">' . $fig;
			if ( $c['steps'] ) {
				$html .= '<ol>';
				foreach ( $c['steps'] as $i => $s ) {
					$html .= '<li><span class="wbwsz-letter" aria-hidden="true">' . chr( 65 + $i ) . '</span><div>' . ( '' !== $s['t'] ? '<strong>' . esc_html( $s['t'] ) . '</strong>' : '' ) . ( '' !== $s['x'] ? '<p>' . nl2br( esc_html( $s['x'] ) ) . '</p>' : '' ) . '</div></li>';
				}
				$html .= '</ol>';
			}
			$html .= '</div></div>';
		}
		return '<div class="wbwsz-chart">' . $html . '</div>';
	}

	/** Which unit the page starts with, when it does not depend on the visitor. */
	private static function start( $charts ) {
		$start = WBWSZ_Options::get( 'start' );
		if ( 'met' === $start || 'imp' === $start || ! WBWSZ_Options::get( 'switch' ) ) {
			return 'imp' === $start ? 'imp' : 'met';
		}
		foreach ( $charts as $c ) {
			foreach ( $c['tables'] as $t ) {
				foreach ( $t['cols'] as $col ) {
					if ( $col['u'] ) {
						return WBWSZ_Charts::units()[ $col['u'] ][1];
					}
				}
			}
		}
		return 'met';
	}

	/** The content of a popup or of a place on the page. */
	public static function body( $charts, $open = 0 ) {
		$charts = array_values( $charts );
		$o      = WBWSZ_Options::all();
		$start  = self::start( $charts );
		$html   = '';
		if ( count( $charts ) > 1 ) {
			$items = array();
			$parts = '';
			foreach ( $charts as $i => $c ) {
				$id           = 'wbwsz' . ( ++self::$n );
				$items[ $id ] = array( $c['title'], '' );
				$parts       .= '<div role="tabpanel" id="' . $id . '" aria-labelledby="' . $id . '-t"' . ( $i ? ' hidden' : '' ) . '>' . self::chart( $c ) . '</div>';
			}
			$html = self::tabs( $items, 'wbwsz-charts', __( 'Size charts', 'wbw-size-chart' ), 0 ) . $parts;
		} elseif ( $charts ) {
			$html = self::chart( $charts[0], $open );
		}
		if ( 'imp' === $start ) {
			$html = str_replace( array( 'data-unit="met" aria-pressed="true"', 'data-unit="imp" aria-pressed="false"' ), array( 'data-unit="met" aria-pressed="false"', 'data-unit="imp" aria-pressed="true"' ), $html );
		}
		return '<div class="wbwsz-c is-' . $start . ' wbwsz-tb-' . esc_attr( $o['table'] ) . ' wbwsz-al-' . esc_attr( $o['align'] ) . ' wbwsz-mt-' . esc_attr( $o['m_table'] ) . ( $o['cross'] ? ' wbwsz-cross' : '' ) . '"' . ( $o['mark'] ? ' data-mark' : '' ) . ( $o['country'] ? ' data-country' : '' ) . ( $o['switch'] ? ' data-start="' . esc_attr( 'auto' === $o['start'] ? 'auto' : '' ) . '"' : '' ) . '>' . $html . '</div>';
	}

	public static function title( $charts ) {
		return 1 === count( $charts ) ? reset( $charts )['title'] : WBWSZ_Options::text( 't_button' );
	}

	/** @param string $id The popup it opens. $a: text, style and icon instead of the ones in the settings. */
	public static function button( $id, $text, $a = array() ) {
		$o = array_filter( $a, 'strlen' ) + WBWSZ_Options::all();
		return '<button type="button" class="wbwsz-btn wbwsz-is-' . esc_attr( $o['btn'] ) . '" aria-haspopup="dialog" data-wbwsz="' . esc_attr( $id ) . '">' . WBWSZ_Figures::icon( $o['icon'] ) . '<span>' . esc_html( $text ) . '</span></button>';
	}

	public static function dialog( $id, $charts, $open = 0 ) {
		$o      = WBWSZ_Options::all();
		$charts = array_values( $charts );
		$layout = 1 === count( $charts ) && $charts[0]['layout'] ? $charts[0]['layout'] : $o['layout'];
		return '<dialog class="wbwsz-box wbwsz-l-' . esc_attr( $layout ) . ' wbwsz-m-' . esc_attr( $o['m_layout'] ) . ' wbwsz-at-' . esc_attr( $o['side'] ) . ' wbwsz-a-' . esc_attr( $o['anim'] ) . '" id="' . esc_attr( $id ) . '" aria-labelledby="' . esc_attr( $id ) . '-h"><div class="wbwsz-in" tabindex="-1"><div class="wbwsz-head"><h2 id="' . esc_attr( $id ) . '-h">' . esc_html( self::title( $charts ) ) . '</h2><button type="button" class="wbwsz-close" aria-label="' . esc_attr__( 'Close', 'wbw-size-chart' ) . '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button></div><div class="wbwsz-rest">' . self::body( $charts, $open ) . '</div></div></dialog>';
	}
}
