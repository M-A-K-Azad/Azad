<?php
/**
 * A calculator on the page. The sums are done in the browser: nothing that visitors type is sent or stored.
 *
 * @package WBWMS
 */

defined( 'ABSPATH' ) || exit;

class WBWMS_Calc {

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
		return WBWMS_Kit::currency_fields() + array(
			'pick_currency' => array(
				'type'    => 'check',
				'label'   => __( 'Currency list', 'wbw-vehicle-maintenance-schedule' ),
				'text'    => __( 'Visitors can choose another currency sign', 'wbw-vehicle-maintenance-schedule' ),
				'default' => 1,
				'help'    => __( 'Only the sign changes. Amounts are not converted.', 'wbw-vehicle-maintenance-schedule' ),
			),
		);
	}

	/** The starting values as shortcode options. */
	public static function atts( $fields ) {
		$out = array( 'title' => array( __( 'Title', 'wbw-vehicle-maintenance-schedule' ), __( 'Type none to hide it.', 'wbw-vehicle-maintenance-schedule' ) ) );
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
			$out[ $key ] = WBWMS_Kit::opt( 'v_' . $key );
			if ( isset( $atts[ $key ] ) && '' !== trim( (string) $atts[ $key ] ) ) {
				$v = WBWMS_Kit::clean( $f, (string) $atts[ $key ] );
				if ( ! is_wp_error( $v ) ) {
					$out[ $key ] = $v;
				}
			}
		}
		return $out;
	}

	private static function currencies() {
		$list = array(
			'$'   => __( 'US dollar', 'wbw-vehicle-maintenance-schedule' ),
			'€'   => __( 'Euro', 'wbw-vehicle-maintenance-schedule' ),
			'£'   => __( 'Pound sterling', 'wbw-vehicle-maintenance-schedule' ),
			'C$'  => __( 'Canadian dollar', 'wbw-vehicle-maintenance-schedule' ),
			'A$'  => __( 'Australian dollar', 'wbw-vehicle-maintenance-schedule' ),
			'৳'   => __( 'Bangladeshi taka', 'wbw-vehicle-maintenance-schedule' ),
			'₹'   => __( 'Indian rupee', 'wbw-vehicle-maintenance-schedule' ),
			'Rs'  => __( 'Pakistani rupee', 'wbw-vehicle-maintenance-schedule' ),
			'AED' => __( 'UAE dirham', 'wbw-vehicle-maintenance-schedule' ),
			'SAR' => __( 'Saudi riyal', 'wbw-vehicle-maintenance-schedule' ),
			'RM'  => __( 'Malaysian ringgit', 'wbw-vehicle-maintenance-schedule' ),
			'S$'  => __( 'Singapore dollar', 'wbw-vehicle-maintenance-schedule' ),
			'₱'   => __( 'Philippine peso', 'wbw-vehicle-maintenance-schedule' ),
			'¥'   => __( 'Yen / yuan', 'wbw-vehicle-maintenance-schedule' ),
			'R$'  => __( 'Brazilian real', 'wbw-vehicle-maintenance-schedule' ),
			'R'   => __( 'South African rand', 'wbw-vehicle-maintenance-schedule' ),
			'₦'   => __( 'Nigerian naira', 'wbw-vehicle-maintenance-schedule' ),
			'₺'   => __( 'Turkish lira', 'wbw-vehicle-maintenance-schedule' ),
			'zł'  => __( 'Polish złoty', 'wbw-vehicle-maintenance-schedule' ),
			'CHF' => __( 'Swiss franc', 'wbw-vehicle-maintenance-schedule' ),
			'kr'  => __( 'Krone / krona', 'wbw-vehicle-maintenance-schedule' ),
		);
		$own  = (string) WBWMS_Kit::opt( 'currency' );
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
				$html                = WBWMS_Kit::field( $key, array( 'auto' => 'off' ) + $f, isset( $values[ $key ] ) ? $values[ $key ] : '', 'wbwms-c' );
				$sets[ $f['set'] ] = ( isset( $sets[ $f['set'] ] ) ? $sets[ $f['set'] ] : '' ) . $html;
				continue;
			}
			$i            = empty( $f['more'] ) ? 0 : 1;
			$parts[ $i ] .= isset( $f['heading'] ) ? '<h3 class="wbwms-wide wbwms-part">' . esc_html( $f['heading'] ) . '</h3>' : '';
			$f['auto']    = 'off';
			$parts[ $i ] .= WBWMS_Kit::field( $key, $f, isset( $values[ $key ] ) ? $values[ $key ] : '', 'wbwms-c' );
		}
		$groups = '';
		foreach ( $sets as $n => $html ) {
			$groups .= '<fieldset class="wbwms-set" data-set="' . esc_attr( $n ) . '"' . ( in_array( $n, $args['shown'], true ) ? '' : ' hidden' ) . '><legend>' . esc_html( $args['sets'][ $n ] ) . '</legend><div class="wbwms-grid">' . $html . '</div></fieldset>';
		}
		if ( $groups && isset( $args['fold'] ) ) {
			$groups = '<details class="wbwms-extra-part"><summary>' . esc_html( $args['fold'] ) . '</summary>' . $groups . '</details>';
		}
		$data = array(
			'fields' => $spec,
			'text'   => array(
				'number' => __( 'Enter a number.', 'wbw-vehicle-maintenance-schedule' ),
				/* translators: 1: lowest number, 2: highest number */
				'range'  => __( 'Enter a number from %1$s to %2$s.', 'wbw-vehicle-maintenance-schedule' ),
				'need'   => __( 'Please fill this in.', 'wbw-vehicle-maintenance-schedule' ),
				'fix'    => __( 'Correct the marked fields to see the result.', 'wbw-vehicle-maintenance-schedule' ),
			),
		) + ( isset( $args['data'] ) ? $args['data'] : array() );
		$out  = WBWMS_Kit::open( 'wbwms-calc ' . ( isset( $args['class'] ) ? $args['class'] : '' ), array( 'calc' => $data ) );
		$out .= '<div class="wbwms-top">' . $title;
		if ( WBWMS_Kit::opt( 'pick_currency' ) ) {
			$id   = wp_unique_id( 'wbwms-cur-' );
			$out .= '<p class="wbwms-pick wbwms-noprint"><label for="' . $id . '">' . esc_html__( 'Currency', 'wbw-vehicle-maintenance-schedule' ) . '</label> <select id="' . $id . '" data-currency autocomplete="off">';
			foreach ( self::currencies() as $sign => $label ) {
				$out .= '<option value="' . esc_attr( $sign ) . '"' . selected( $sign, WBWMS_Kit::opt( 'currency' ), false ) . '>' . esc_html( $sign === $label ? $label : $sign . ' – ' . $label ) . '</option>';
			}
			$out .= '</select></p>';
		}
		$out .= '</div><noscript><p class="wbwms-say is-bad">' . esc_html__( 'This calculator needs JavaScript. Please switch it on in your browser.', 'wbw-vehicle-maintenance-schedule' ) . '</p></noscript>';
		$out .= '<div class="wbwms-cols"><form class="wbwms-inputs" autocomplete="off" novalidate>' . ( isset( $args['before'] ) ? $args['before'] : '' ) . ( $parts[0] ? '<div class="wbwms-grid">' . $parts[0] . '</div>' : '' ) . $groups;
		if ( $parts[1] ) {
			$out .= '<details class="wbwms-extra-part" open><summary>' . esc_html( isset( $args['more'] ) ? $args['more'] : __( 'More details', 'wbw-vehicle-maintenance-schedule' ) ) . '</summary><div class="wbwms-grid">' . $parts[1] . '</div></details>';
		}
		$out .= '<div class="wbwms-acts"><button type="reset" class="wbwms-btn is-quiet">' . esc_html__( 'Reset', 'wbw-vehicle-maintenance-schedule' ) . '</button>' . WBWMS_Kit::print_button() . '</div></form>';
		$out .= '<div class="wbwms-result"><div data-out></div><p class="wbwms-sr" role="status"></p></div></div>';
		return $out . ( ! empty( $args['note'] ) ? '<p class="wbwms-note">' . esc_html( $args['note'] ) . '</p>' : '' ) . WBWMS_Kit::close();
	}
}
