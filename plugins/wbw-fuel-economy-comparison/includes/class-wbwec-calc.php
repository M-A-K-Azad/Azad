<?php
/**
 * A calculator on the page. The sums are done in the browser: nothing that visitors type is sent or stored.
 *
 * @package WBWEC
 */

defined( 'ABSPATH' ) || exit;

class WBWEC_Calc {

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
		return WBWEC_Kit::currency_fields() + array(
			'pick_currency' => array(
				'type'    => 'check',
				'label'   => __( 'Currency list', 'wbw-fuel-economy-comparison' ),
				'text'    => __( 'Visitors can choose another currency sign', 'wbw-fuel-economy-comparison' ),
				'default' => 1,
				'help'    => __( 'Only the sign changes. Amounts are not converted.', 'wbw-fuel-economy-comparison' ),
			),
		);
	}

	/** The starting values as shortcode options. */
	public static function atts( $fields ) {
		$out = array( 'title' => array( __( 'Title', 'wbw-fuel-economy-comparison' ), __( 'Type none to hide it.', 'wbw-fuel-economy-comparison' ) ) );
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
			$out[ $key ] = WBWEC_Kit::opt( 'v_' . $key );
			if ( isset( $atts[ $key ] ) && '' !== trim( (string) $atts[ $key ] ) ) {
				$v = WBWEC_Kit::clean( $f, (string) $atts[ $key ] );
				if ( ! is_wp_error( $v ) ) {
					$out[ $key ] = $v;
				}
			}
		}
		return $out;
	}

	private static function currencies() {
		$list = array(
			'$'   => __( 'US dollar', 'wbw-fuel-economy-comparison' ),
			'€'   => __( 'Euro', 'wbw-fuel-economy-comparison' ),
			'£'   => __( 'Pound sterling', 'wbw-fuel-economy-comparison' ),
			'C$'  => __( 'Canadian dollar', 'wbw-fuel-economy-comparison' ),
			'A$'  => __( 'Australian dollar', 'wbw-fuel-economy-comparison' ),
			'৳'   => __( 'Bangladeshi taka', 'wbw-fuel-economy-comparison' ),
			'₹'   => __( 'Indian rupee', 'wbw-fuel-economy-comparison' ),
			'Rs'  => __( 'Pakistani rupee', 'wbw-fuel-economy-comparison' ),
			'AED' => __( 'UAE dirham', 'wbw-fuel-economy-comparison' ),
			'SAR' => __( 'Saudi riyal', 'wbw-fuel-economy-comparison' ),
			'RM'  => __( 'Malaysian ringgit', 'wbw-fuel-economy-comparison' ),
			'S$'  => __( 'Singapore dollar', 'wbw-fuel-economy-comparison' ),
			'₱'   => __( 'Philippine peso', 'wbw-fuel-economy-comparison' ),
			'¥'   => __( 'Yen / yuan', 'wbw-fuel-economy-comparison' ),
			'R$'  => __( 'Brazilian real', 'wbw-fuel-economy-comparison' ),
			'R'   => __( 'South African rand', 'wbw-fuel-economy-comparison' ),
			'₦'   => __( 'Nigerian naira', 'wbw-fuel-economy-comparison' ),
			'₺'   => __( 'Turkish lira', 'wbw-fuel-economy-comparison' ),
			'zł'  => __( 'Polish złoty', 'wbw-fuel-economy-comparison' ),
			'CHF' => __( 'Swiss franc', 'wbw-fuel-economy-comparison' ),
			'kr'  => __( 'Krone / krona', 'wbw-fuel-economy-comparison' ),
		);
		$own  = (string) WBWEC_Kit::opt( 'currency' );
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
				$html                = WBWEC_Kit::field( $key, array( 'auto' => 'off' ) + $f, isset( $values[ $key ] ) ? $values[ $key ] : '', 'wbwec-c' );
				$sets[ $f['set'] ] = ( isset( $sets[ $f['set'] ] ) ? $sets[ $f['set'] ] : '' ) . $html;
				continue;
			}
			$i            = empty( $f['more'] ) ? 0 : 1;
			$parts[ $i ] .= isset( $f['heading'] ) ? '<h3 class="wbwec-wide wbwec-part">' . esc_html( $f['heading'] ) . '</h3>' : '';
			$f['auto']    = 'off';
			$parts[ $i ] .= WBWEC_Kit::field( $key, $f, isset( $values[ $key ] ) ? $values[ $key ] : '', 'wbwec-c' );
		}
		$groups = '';
		foreach ( $sets as $n => $html ) {
			$groups .= '<fieldset class="wbwec-set" data-set="' . esc_attr( $n ) . '"' . ( in_array( $n, $args['shown'], true ) ? '' : ' hidden' ) . '><legend>' . esc_html( $args['sets'][ $n ] ) . '</legend><div class="wbwec-grid">' . $html . '</div></fieldset>';
		}
		if ( $groups && isset( $args['fold'] ) ) {
			$groups = '<details class="wbwec-extra-part"><summary>' . esc_html( $args['fold'] ) . '</summary>' . $groups . '</details>';
		}
		$data = array(
			'fields' => $spec,
			'text'   => array(
				'number' => __( 'Enter a number.', 'wbw-fuel-economy-comparison' ),
				/* translators: 1: lowest number, 2: highest number */
				'range'  => __( 'Enter a number from %1$s to %2$s.', 'wbw-fuel-economy-comparison' ),
				'need'   => __( 'Please fill this in.', 'wbw-fuel-economy-comparison' ),
				'fix'    => __( 'Correct the marked fields to see the result.', 'wbw-fuel-economy-comparison' ),
			),
		) + ( isset( $args['data'] ) ? $args['data'] : array() );
		$out  = WBWEC_Kit::open( 'wbwec-calc ' . ( isset( $args['class'] ) ? $args['class'] : '' ), array( 'calc' => $data ) );
		$out .= '<div class="wbwec-top">' . $title;
		if ( WBWEC_Kit::opt( 'pick_currency' ) ) {
			$id   = wp_unique_id( 'wbwec-cur-' );
			$out .= '<p class="wbwec-pick wbwec-noprint"><label for="' . $id . '">' . esc_html__( 'Currency', 'wbw-fuel-economy-comparison' ) . '</label> <select id="' . $id . '" data-currency autocomplete="off">';
			foreach ( self::currencies() as $sign => $label ) {
				$out .= '<option value="' . esc_attr( $sign ) . '"' . selected( $sign, WBWEC_Kit::opt( 'currency' ), false ) . '>' . esc_html( $sign === $label ? $label : $sign . ' – ' . $label ) . '</option>';
			}
			$out .= '</select></p>';
		}
		$out .= '</div><noscript><p class="wbwec-say is-bad">' . esc_html__( 'This calculator needs JavaScript. Please switch it on in your browser.', 'wbw-fuel-economy-comparison' ) . '</p></noscript>';
		$out .= '<div class="wbwec-cols"><form class="wbwec-inputs" autocomplete="off" novalidate>' . ( isset( $args['before'] ) ? $args['before'] : '' ) . ( $parts[0] ? '<div class="wbwec-grid">' . $parts[0] . '</div>' : '' ) . $groups;
		if ( $parts[1] ) {
			$out .= '<details class="wbwec-extra-part" open><summary>' . esc_html( isset( $args['more'] ) ? $args['more'] : __( 'More details', 'wbw-fuel-economy-comparison' ) ) . '</summary><div class="wbwec-grid">' . $parts[1] . '</div></details>';
		}
		$out .= '<div class="wbwec-acts"><button type="reset" class="wbwec-btn is-quiet">' . esc_html__( 'Reset', 'wbw-fuel-economy-comparison' ) . '</button>' . WBWEC_Kit::print_button() . '</div></form>';
		$out .= '<div class="wbwec-result"><div data-out></div><p class="wbwec-sr" role="status"></p></div></div>';
		return $out . ( ! empty( $args['note'] ) ? '<p class="wbwec-note">' . esc_html( $args['note'] ) . '</p>' : '' ) . WBWEC_Kit::close();
	}
}
