<?php
/**
 * A calculator on the page. The sums are done in the browser: nothing that visitors type is sent or stored.
 *
 * @package WBWLB
 */

defined( 'ABSPATH' ) || exit;

class WBWLB_Calc {

	/** The starting values as settings. The key gets "v_" in front. */
	public static function setting_fields( $fields ) {
		$out = array();
		foreach ( $fields as $key => $f ) {
			unset( $f['required'] );
			$f['blank']          = true;
			$out[ 'v_' . $key ] = $f;
		}
		return $out;
	}

	/** Currency settings, with a list that visitors can choose from. */
	public static function currency_fields() {
		return WBWLB_Kit::currency_fields() + array(
			'pick_currency' => array(
				'type'    => 'check',
				'label'   => __( 'Currency list', 'wbw-lease-vs-buy-calculator' ),
				'text'    => __( 'Visitors can choose another currency sign', 'wbw-lease-vs-buy-calculator' ),
				'default' => 1,
				'help'    => __( 'Only the sign changes. Amounts are not converted.', 'wbw-lease-vs-buy-calculator' ),
			),
		);
	}

	/** The starting values as shortcode options. */
	public static function atts( $fields ) {
		$out = array( 'title' => array( __( 'Title', 'wbw-lease-vs-buy-calculator' ), __( 'Type none to hide it.', 'wbw-lease-vs-buy-calculator' ) ) );
		foreach ( $fields as $key => $f ) {
			$out[ $key ] = array( $f['label'], '' );
			if ( isset( $f['options'] ) ) {
				$out[ $key ][] = $f['options'];
			}
		}
		return $out;
	}

	/** Settings, changed by the options of the shortcode. */
	public static function values( $fields, $atts ) {
		$out = array();
		foreach ( $fields as $key => $f ) {
			$out[ $key ] = WBWLB_Kit::opt( 'v_' . $key );
			if ( isset( $atts[ $key ] ) && '' !== trim( (string) $atts[ $key ] ) ) {
				$v = WBWLB_Kit::clean( $f, (string) $atts[ $key ] );
				if ( ! is_wp_error( $v ) ) {
					$out[ $key ] = $v;
				}
			}
		}
		return $out;
	}

	private static function currencies() {
		$list = array(
			'$'   => __( 'US dollar', 'wbw-lease-vs-buy-calculator' ),
			'€'   => __( 'Euro', 'wbw-lease-vs-buy-calculator' ),
			'£'   => __( 'Pound sterling', 'wbw-lease-vs-buy-calculator' ),
			'C$'  => __( 'Canadian dollar', 'wbw-lease-vs-buy-calculator' ),
			'A$'  => __( 'Australian dollar', 'wbw-lease-vs-buy-calculator' ),
			'৳'   => __( 'Bangladeshi taka', 'wbw-lease-vs-buy-calculator' ),
			'₹'   => __( 'Indian rupee', 'wbw-lease-vs-buy-calculator' ),
			'Rs'  => __( 'Pakistani rupee', 'wbw-lease-vs-buy-calculator' ),
			'AED' => __( 'UAE dirham', 'wbw-lease-vs-buy-calculator' ),
			'SAR' => __( 'Saudi riyal', 'wbw-lease-vs-buy-calculator' ),
			'RM'  => __( 'Malaysian ringgit', 'wbw-lease-vs-buy-calculator' ),
			'S$'  => __( 'Singapore dollar', 'wbw-lease-vs-buy-calculator' ),
			'₱'   => __( 'Philippine peso', 'wbw-lease-vs-buy-calculator' ),
			'¥'   => __( 'Yen / yuan', 'wbw-lease-vs-buy-calculator' ),
			'R$'  => __( 'Brazilian real', 'wbw-lease-vs-buy-calculator' ),
			'R'   => __( 'South African rand', 'wbw-lease-vs-buy-calculator' ),
			'₦'   => __( 'Nigerian naira', 'wbw-lease-vs-buy-calculator' ),
			'₺'   => __( 'Turkish lira', 'wbw-lease-vs-buy-calculator' ),
			'zł'  => __( 'Polish złoty', 'wbw-lease-vs-buy-calculator' ),
			'CHF' => __( 'Swiss franc', 'wbw-lease-vs-buy-calculator' ),
			'kr'  => __( 'Krone / krona', 'wbw-lease-vs-buy-calculator' ),
		);
		$own  = (string) WBWLB_Kit::opt( 'currency' );
		return isset( $list[ $own ] ) || '' === $own ? $list : array( $own => $own ) + $list;
	}

	/**
	 * The calculator.
	 *
	 * @param string $title  HTML of the title.
	 * @param array  $fields Fields. "more" puts a field into the part that opens, "heading" starts a part.
	 * @param array  $values Starting values.
	 * @param array  $args   more (label of the part that opens), note, data, before (HTML), class,
	 *                       sets (number => name) and shown (numbers) for fields with a "set",
	 *                       fold (label: the sets are in a part that opens).
	 */
	public static function render( $title, $fields, $values, $args = array() ) {
		$spec  = array();
		$parts = array( '', '' );
		$sets  = array();
		foreach ( $fields as $key => $f ) {
			$spec[ $key ] = array(
				'type' => $f['type'],
				'min'  => isset( $f['min'] ) ? $f['min'] : 0,
				'max'  => isset( $f['max'] ) ? $f['max'] : 999999999,
				'need' => ! empty( $f['required'] ),
			);
			if ( isset( $f['set'] ) ) {
				$html                = WBWLB_Kit::field( $key, array( 'auto' => 'off' ) + $f, isset( $values[ $key ] ) ? $values[ $key ] : '', 'wbwlb-c' );
				$sets[ $f['set'] ] = ( isset( $sets[ $f['set'] ] ) ? $sets[ $f['set'] ] : '' ) . $html;
				continue;
			}
			$i            = empty( $f['more'] ) ? 0 : 1;
			$parts[ $i ] .= isset( $f['heading'] ) ? '<h3 class="wbwlb-wide wbwlb-part">' . esc_html( $f['heading'] ) . '</h3>' : '';
			$f['auto']    = 'off';
			$parts[ $i ] .= WBWLB_Kit::field( $key, $f, isset( $values[ $key ] ) ? $values[ $key ] : '', 'wbwlb-c' );
		}
		$groups = '';
		foreach ( $sets as $n => $html ) {
			$groups .= '<fieldset class="wbwlb-set" data-set="' . esc_attr( $n ) . '"' . ( in_array( $n, $args['shown'], true ) ? '' : ' hidden' ) . '><legend>' . esc_html( $args['sets'][ $n ] ) . '</legend><div class="wbwlb-grid">' . $html . '</div></fieldset>';
		}
		if ( $groups && isset( $args['fold'] ) ) {
			$groups = '<details class="wbwlb-extra-part"><summary>' . esc_html( $args['fold'] ) . '</summary>' . $groups . '</details>';
		}
		$data = array(
			'fields' => $spec,
			'text'   => array(
				'number' => __( 'Enter a number.', 'wbw-lease-vs-buy-calculator' ),
				/* translators: 1: lowest number, 2: highest number */
				'range'  => __( 'Enter a number from %1$s to %2$s.', 'wbw-lease-vs-buy-calculator' ),
				'need'   => __( 'Please fill this in.', 'wbw-lease-vs-buy-calculator' ),
				'fix'    => __( 'Correct the marked fields to see the result.', 'wbw-lease-vs-buy-calculator' ),
			),
		) + ( isset( $args['data'] ) ? $args['data'] : array() );
		$out  = WBWLB_Kit::open( 'wbwlb-calc ' . ( isset( $args['class'] ) ? $args['class'] : '' ), array( 'calc' => $data ) );
		$out .= '<div class="wbwlb-top">' . $title;
		if ( WBWLB_Kit::opt( 'pick_currency' ) ) {
			$id   = wp_unique_id( 'wbwlb-cur-' );
			$out .= '<p class="wbwlb-pick wbwlb-noprint"><label for="' . $id . '">' . esc_html__( 'Currency', 'wbw-lease-vs-buy-calculator' ) . '</label> <select id="' . $id . '" data-currency autocomplete="off">';
			foreach ( self::currencies() as $sign => $label ) {
				$out .= '<option value="' . esc_attr( $sign ) . '"' . selected( $sign, WBWLB_Kit::opt( 'currency' ), false ) . '>' . esc_html( $sign === $label ? $label : $sign . ' – ' . $label ) . '</option>';
			}
			$out .= '</select></p>';
		}
		$out .= '</div><noscript><p class="wbwlb-say is-bad">' . esc_html__( 'This calculator needs JavaScript. Please switch it on in your browser.', 'wbw-lease-vs-buy-calculator' ) . '</p></noscript>';
		$out .= '<div class="wbwlb-cols"><form class="wbwlb-inputs" autocomplete="off" novalidate>' . ( isset( $args['before'] ) ? $args['before'] : '' ) . ( $parts[0] ? '<div class="wbwlb-grid">' . $parts[0] . '</div>' : '' ) . $groups;
		if ( $parts[1] ) {
			$out .= '<details class="wbwlb-extra-part" open><summary>' . esc_html( isset( $args['more'] ) ? $args['more'] : __( 'More details', 'wbw-lease-vs-buy-calculator' ) ) . '</summary><div class="wbwlb-grid">' . $parts[1] . '</div></details>';
		}
		$out .= '<div class="wbwlb-acts"><button type="reset" class="wbwlb-btn is-quiet">' . esc_html__( 'Reset', 'wbw-lease-vs-buy-calculator' ) . '</button>' . WBWLB_Kit::print_button() . '</div></form>';
		$out .= '<div class="wbwlb-result"><div data-out></div><p class="wbwlb-sr" role="status"></p></div></div>';
		return $out . ( ! empty( $args['note'] ) ? '<p class="wbwlb-note">' . esc_html( $args['note'] ) . '</p>' : '' ) . WBWLB_Kit::close();
	}
}
