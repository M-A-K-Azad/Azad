<?php
/**
 * A calculator on the page. The sums are done in the browser: nothing that visitors type is sent or stored.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Calc {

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
		return WBWQQ_Kit::currency_fields() + array(
			'pick_currency' => array(
				'type'    => 'check',
				'label'   => __( 'Currency list', 'wbw-qq-slug' ),
				'text'    => __( 'Visitors can choose another currency sign', 'wbw-qq-slug' ),
				'default' => 1,
				'help'    => __( 'Only the sign changes. Amounts are not converted.', 'wbw-qq-slug' ),
			),
		);
	}

	/** The starting values as shortcode options. */
	public static function atts( $fields ) {
		$out = array( 'title' => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ) );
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
			$out[ $key ] = WBWQQ_Kit::opt( 'v_' . $key );
			if ( isset( $atts[ $key ] ) && '' !== trim( (string) $atts[ $key ] ) ) {
				$v = WBWQQ_Kit::clean( $f, (string) $atts[ $key ] );
				if ( ! is_wp_error( $v ) ) {
					$out[ $key ] = $v;
				}
			}
		}
		return $out;
	}

	private static function currencies() {
		$list = array(
			'$'   => __( 'US dollar', 'wbw-qq-slug' ),
			'€'   => __( 'Euro', 'wbw-qq-slug' ),
			'£'   => __( 'Pound sterling', 'wbw-qq-slug' ),
			'C$'  => __( 'Canadian dollar', 'wbw-qq-slug' ),
			'A$'  => __( 'Australian dollar', 'wbw-qq-slug' ),
			'৳'   => __( 'Bangladeshi taka', 'wbw-qq-slug' ),
			'₹'   => __( 'Indian rupee', 'wbw-qq-slug' ),
			'Rs'  => __( 'Pakistani rupee', 'wbw-qq-slug' ),
			'AED' => __( 'UAE dirham', 'wbw-qq-slug' ),
			'SAR' => __( 'Saudi riyal', 'wbw-qq-slug' ),
			'RM'  => __( 'Malaysian ringgit', 'wbw-qq-slug' ),
			'S$'  => __( 'Singapore dollar', 'wbw-qq-slug' ),
			'₱'   => __( 'Philippine peso', 'wbw-qq-slug' ),
			'¥'   => __( 'Yen / yuan', 'wbw-qq-slug' ),
			'R$'  => __( 'Brazilian real', 'wbw-qq-slug' ),
			'R'   => __( 'South African rand', 'wbw-qq-slug' ),
			'₦'   => __( 'Nigerian naira', 'wbw-qq-slug' ),
			'₺'   => __( 'Turkish lira', 'wbw-qq-slug' ),
			'zł'  => __( 'Polish złoty', 'wbw-qq-slug' ),
			'CHF' => __( 'Swiss franc', 'wbw-qq-slug' ),
			'kr'  => __( 'Krone / krona', 'wbw-qq-slug' ),
		);
		$own  = (string) WBWQQ_Kit::opt( 'currency' );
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
				$html                = WBWQQ_Kit::field( $key, array( 'auto' => 'off' ) + $f, isset( $values[ $key ] ) ? $values[ $key ] : '', 'wbwqq-c' );
				$sets[ $f['set'] ] = ( isset( $sets[ $f['set'] ] ) ? $sets[ $f['set'] ] : '' ) . $html;
				continue;
			}
			$i            = empty( $f['more'] ) ? 0 : 1;
			$parts[ $i ] .= isset( $f['heading'] ) ? '<h3 class="wbwqq-wide wbwqq-part">' . esc_html( $f['heading'] ) . '</h3>' : '';
			$f['auto']    = 'off';
			$parts[ $i ] .= WBWQQ_Kit::field( $key, $f, isset( $values[ $key ] ) ? $values[ $key ] : '', 'wbwqq-c' );
		}
		$groups = '';
		foreach ( $sets as $n => $html ) {
			$groups .= '<fieldset class="wbwqq-set" data-set="' . esc_attr( $n ) . '"' . ( in_array( $n, $args['shown'], true ) ? '' : ' hidden' ) . '><legend>' . esc_html( $args['sets'][ $n ] ) . '</legend><div class="wbwqq-grid">' . $html . '</div></fieldset>';
		}
		if ( $groups && isset( $args['fold'] ) ) {
			$groups = '<details class="wbwqq-extra-part"><summary>' . esc_html( $args['fold'] ) . '</summary>' . $groups . '</details>';
		}
		$data = array(
			'fields' => $spec,
			'text'   => array(
				'number' => __( 'Enter a number.', 'wbw-qq-slug' ),
				/* translators: 1: lowest number, 2: highest number */
				'range'  => __( 'Enter a number from %1$s to %2$s.', 'wbw-qq-slug' ),
				'need'   => __( 'Please fill this in.', 'wbw-qq-slug' ),
				'fix'    => __( 'Correct the marked fields to see the result.', 'wbw-qq-slug' ),
			),
		) + ( isset( $args['data'] ) ? $args['data'] : array() );
		$out  = WBWQQ_Kit::open( 'wbwqq-calc ' . ( isset( $args['class'] ) ? $args['class'] : '' ), array( 'calc' => $data ) );
		$out .= '<div class="wbwqq-top">' . $title;
		if ( WBWQQ_Kit::opt( 'pick_currency' ) ) {
			$id   = wp_unique_id( 'wbwqq-cur-' );
			$out .= '<p class="wbwqq-pick wbwqq-noprint"><label for="' . $id . '">' . esc_html__( 'Currency', 'wbw-qq-slug' ) . '</label> <select id="' . $id . '" data-currency autocomplete="off">';
			foreach ( self::currencies() as $sign => $label ) {
				$out .= '<option value="' . esc_attr( $sign ) . '"' . selected( $sign, WBWQQ_Kit::opt( 'currency' ), false ) . '>' . esc_html( $sign === $label ? $label : $sign . ' – ' . $label ) . '</option>';
			}
			$out .= '</select></p>';
		}
		$out .= '</div><noscript><p class="wbwqq-say is-bad">' . esc_html__( 'This calculator needs JavaScript. Please switch it on in your browser.', 'wbw-qq-slug' ) . '</p></noscript>';
		$out .= '<div class="wbwqq-cols"><form class="wbwqq-inputs" autocomplete="off" novalidate>' . ( isset( $args['before'] ) ? $args['before'] : '' ) . ( $parts[0] ? '<div class="wbwqq-grid">' . $parts[0] . '</div>' : '' ) . $groups;
		if ( $parts[1] ) {
			$out .= '<details class="wbwqq-extra-part" open><summary>' . esc_html( isset( $args['more'] ) ? $args['more'] : __( 'More details', 'wbw-qq-slug' ) ) . '</summary><div class="wbwqq-grid">' . $parts[1] . '</div></details>';
		}
		$out .= '<div class="wbwqq-acts"><button type="reset" class="wbwqq-btn is-quiet">' . esc_html__( 'Reset', 'wbw-qq-slug' ) . '</button>' . WBWQQ_Kit::print_button() . '</div></form>';
		$out .= '<div class="wbwqq-result"><div data-out></div><p class="wbwqq-sr" role="status"></p></div></div>';
		return $out . ( ! empty( $args['note'] ) ? '<p class="wbwqq-note">' . esc_html( $args['note'] ) . '</p>' : '' ) . WBWQQ_Kit::close();
	}
}
