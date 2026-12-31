<?php
/**
 * A calculator on the page. The sums are done in the browser: nothing that visitors type is sent or stored.
 *
 * @package WBWBY
 */

defined( 'ABSPATH' ) || exit;

class WBWBY_Calc {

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
		return WBWBY_Kit::currency_fields() + array(
			'pick_currency' => array(
				'type'    => 'check',
				'label'   => __( 'Currency list', 'wbw-car-affordability-calculator' ),
				'text'    => __( 'Visitors can choose another currency sign', 'wbw-car-affordability-calculator' ),
				'default' => 1,
				'help'    => __( 'Only the sign changes. Amounts are not converted.', 'wbw-car-affordability-calculator' ),
			),
		);
	}

	/** The starting values as shortcode options. */
	public static function atts( $fields ) {
		$out = array( 'title' => array( __( 'Title', 'wbw-car-affordability-calculator' ), __( 'Type none to hide it.', 'wbw-car-affordability-calculator' ) ) );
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
			$out[ $key ] = WBWBY_Kit::opt( 'v_' . $key );
			if ( isset( $atts[ $key ] ) && '' !== trim( (string) $atts[ $key ] ) ) {
				$v = WBWBY_Kit::clean( $f, (string) $atts[ $key ] );
				if ( ! is_wp_error( $v ) ) {
					$out[ $key ] = $v;
				}
			}
		}
		return $out;
	}

	private static function currencies() {
		$list = array(
			'$'   => __( 'US dollar', 'wbw-car-affordability-calculator' ),
			'€'   => __( 'Euro', 'wbw-car-affordability-calculator' ),
			'£'   => __( 'Pound sterling', 'wbw-car-affordability-calculator' ),
			'C$'  => __( 'Canadian dollar', 'wbw-car-affordability-calculator' ),
			'A$'  => __( 'Australian dollar', 'wbw-car-affordability-calculator' ),
			'৳'   => __( 'Bangladeshi taka', 'wbw-car-affordability-calculator' ),
			'₹'   => __( 'Indian rupee', 'wbw-car-affordability-calculator' ),
			'Rs'  => __( 'Pakistani rupee', 'wbw-car-affordability-calculator' ),
			'AED' => __( 'UAE dirham', 'wbw-car-affordability-calculator' ),
			'SAR' => __( 'Saudi riyal', 'wbw-car-affordability-calculator' ),
			'RM'  => __( 'Malaysian ringgit', 'wbw-car-affordability-calculator' ),
			'S$'  => __( 'Singapore dollar', 'wbw-car-affordability-calculator' ),
			'₱'   => __( 'Philippine peso', 'wbw-car-affordability-calculator' ),
			'¥'   => __( 'Yen / yuan', 'wbw-car-affordability-calculator' ),
			'R$'  => __( 'Brazilian real', 'wbw-car-affordability-calculator' ),
			'R'   => __( 'South African rand', 'wbw-car-affordability-calculator' ),
			'₦'   => __( 'Nigerian naira', 'wbw-car-affordability-calculator' ),
			'₺'   => __( 'Turkish lira', 'wbw-car-affordability-calculator' ),
			'zł'  => __( 'Polish złoty', 'wbw-car-affordability-calculator' ),
			'CHF' => __( 'Swiss franc', 'wbw-car-affordability-calculator' ),
			'kr'  => __( 'Krone / krona', 'wbw-car-affordability-calculator' ),
		);
		$own  = (string) WBWBY_Kit::opt( 'currency' );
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
				$html                = WBWBY_Kit::field( $key, array( 'auto' => 'off' ) + $f, isset( $values[ $key ] ) ? $values[ $key ] : '', 'wbwby-c' );
				$sets[ $f['set'] ] = ( isset( $sets[ $f['set'] ] ) ? $sets[ $f['set'] ] : '' ) . $html;
				continue;
			}
			$i            = empty( $f['more'] ) ? 0 : 1;
			$parts[ $i ] .= isset( $f['heading'] ) ? '<h3 class="wbwby-wide wbwby-part">' . esc_html( $f['heading'] ) . '</h3>' : '';
			$f['auto']    = 'off';
			$parts[ $i ] .= WBWBY_Kit::field( $key, $f, isset( $values[ $key ] ) ? $values[ $key ] : '', 'wbwby-c' );
		}
		$groups = '';
		foreach ( $sets as $n => $html ) {
			$groups .= '<fieldset class="wbwby-set" data-set="' . esc_attr( $n ) . '"' . ( in_array( $n, $args['shown'], true ) ? '' : ' hidden' ) . '><legend>' . esc_html( $args['sets'][ $n ] ) . '</legend><div class="wbwby-grid">' . $html . '</div></fieldset>';
		}
		if ( $groups && isset( $args['fold'] ) ) {
			$groups = '<details class="wbwby-extra-part"><summary>' . esc_html( $args['fold'] ) . '</summary>' . $groups . '</details>';
		}
		$data = array(
			'fields' => $spec,
			'text'   => array(
				'number' => __( 'Enter a number.', 'wbw-car-affordability-calculator' ),
				/* translators: 1: lowest number, 2: highest number */
				'range'  => __( 'Enter a number from %1$s to %2$s.', 'wbw-car-affordability-calculator' ),
				'need'   => __( 'Please fill this in.', 'wbw-car-affordability-calculator' ),
				'fix'    => __( 'Correct the marked fields to see the result.', 'wbw-car-affordability-calculator' ),
			),
		) + ( isset( $args['data'] ) ? $args['data'] : array() );
		$out  = WBWBY_Kit::open( 'wbwby-calc ' . ( isset( $args['class'] ) ? $args['class'] : '' ), array( 'calc' => $data ) );
		$out .= '<div class="wbwby-top">' . $title;
		if ( WBWBY_Kit::opt( 'pick_currency' ) ) {
			$id   = wp_unique_id( 'wbwby-cur-' );
			$out .= '<p class="wbwby-pick wbwby-noprint"><label for="' . $id . '">' . esc_html__( 'Currency', 'wbw-car-affordability-calculator' ) . '</label> <select id="' . $id . '" data-currency autocomplete="off">';
			foreach ( self::currencies() as $sign => $label ) {
				$out .= '<option value="' . esc_attr( $sign ) . '"' . selected( $sign, WBWBY_Kit::opt( 'currency' ), false ) . '>' . esc_html( $sign === $label ? $label : $sign . ' – ' . $label ) . '</option>';
			}
			$out .= '</select></p>';
		}
		$out .= '</div><noscript><p class="wbwby-say is-bad">' . esc_html__( 'This calculator needs JavaScript. Please switch it on in your browser.', 'wbw-car-affordability-calculator' ) . '</p></noscript>';
		$out .= '<div class="wbwby-cols"><form class="wbwby-inputs" autocomplete="off" novalidate>' . ( isset( $args['before'] ) ? $args['before'] : '' ) . ( $parts[0] ? '<div class="wbwby-grid">' . $parts[0] . '</div>' : '' ) . $groups;
		if ( $parts[1] ) {
			$out .= '<details class="wbwby-extra-part" open><summary>' . esc_html( isset( $args['more'] ) ? $args['more'] : __( 'More details', 'wbw-car-affordability-calculator' ) ) . '</summary><div class="wbwby-grid">' . $parts[1] . '</div></details>';
		}
		$out .= '<div class="wbwby-acts"><button type="reset" class="wbwby-btn is-quiet">' . esc_html__( 'Reset', 'wbw-car-affordability-calculator' ) . '</button>' . WBWBY_Kit::print_button() . '</div></form>';
		$out .= '<div class="wbwby-result"><div data-out></div><p class="wbwby-sr" role="status"></p></div></div>';
		return $out . ( ! empty( $args['note'] ) ? '<p class="wbwby-note">' . esc_html( $args['note'] ) . '</p>' : '' ) . WBWBY_Kit::close();
	}
}
