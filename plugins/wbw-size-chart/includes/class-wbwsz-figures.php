<?php
/**
 * Icons and measuring drawings, all made for this plugin. The letters in a drawing belong to the steps of the chart.
 *
 * @package WBWSizeChart
 */

defined( 'ABSPATH' ) || exit;

class WBWSZ_Figures {

	public static function icon( $name ) {
		$icons = array(
			'ruler' => '<path d="M2 16.5 16.5 2 22 7.5 7.5 22z"/><path d="m6 12.5 2 2M9 9.5l3 3M12 6.5l2 2M15 3.5l3 3"/>',
			'tape'  => '<circle cx="9" cy="10" r="6.5"/><circle cx="9" cy="10" r="2"/><path d="M9 16.5h13v4H12M15 16.5v2M18.5 16.5v2"/>',
			'shirt' => '<path d="M8 3 2 6.5 4.5 11 7 10v11h10V10l2.5 1L22 6.5 16 3a4 4 0 0 1-8 0z"/>',
			'table' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9.5h18M3 14.700h18M9 4v16"/>',
		);
		return isset( $icons[ $name ] ) ? '<svg class="wbwsz-ic" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>' : '';
	}

	/**
	 * Name, shape, and for each letter: line, place of the letter, and the usual step.
	 * A line is array( kind, numbers ): l = straight with ends, e = around the body.
	 */
	public static function all() {
		return array(
			'body'     => array(
				__( 'Body', 'wbw-size-chart' ),
				'<circle cx="100" cy="28" r="17"/><path d="M93 45v8q-3 6-18 9-13 3-15 17l-9 62q-1 8 5 8 5 0 6-7l10-46q3 22-2 40-6 20-4 44l6 92q1 8 9 8 7 0 8-8l9-84h4l9 84q1 8 8 8 8 0 9-8l6-92q2-24-4-44-5-18-2-40l10 46q1 7 6 7 6 0 5-8l-9-62q-2-14-15-17-15-3-18-9v-8"/>',
				array(
					array( 'e', '100,88,30,6', '146,82', __( 'Chest', 'wbw-size-chart' ), __( 'Around the fullest part of the chest. Keep the tape level.', 'wbw-size-chart' ) ),
					array( 'e', '100,122,27,5', '146,116', __( 'Waist', 'wbw-size-chart' ), __( 'Around the narrowest part, without pulling the tape tight.', 'wbw-size-chart' ) ),
					array( 'e', '100,160,34,6', '152,172', __( 'Hips', 'wbw-size-chart' ), __( 'Around the fullest part of the hips, feet together.', 'wbw-size-chart' ) ),
					array( 'l', '100,186,100,264', '100,284', __( 'Inside leg', 'wbw-size-chart' ), __( 'From the crotch down to the ankle.', 'wbw-size-chart' ) ),
				),
			),
			'top'      => array(
				__( 'T-shirt', 'wbw-size-chart' ),
				'<path d="M72 40 28 62 8 122l30 12 14-32v138h96V102l14 32 30-12-20-60-44-22q-28 24-56 0z"/><path d="M72 40q28 34 56 0"/>',
				array(
					array( 'l', '54,118,146,118', '100,118', __( 'Width', 'wbw-size-chart' ), __( 'Lay the garment flat and measure from armpit to armpit.', 'wbw-size-chart' ) ),
					array( 'l', '76,46,76,238', '76,196', __( 'Length', 'wbw-size-chart' ), __( 'From the highest point of the shoulder down to the hem.', 'wbw-size-chart' ) ),
					array( 'l', '172,62,192,120', '182,91', __( 'Sleeve', 'wbw-size-chart' ), __( 'From the shoulder seam to the end of the sleeve.', 'wbw-size-chart' ) ),
				),
			),
			'trousers' => array(
				__( 'Trousers', 'wbw-size-chart' ),
				'<path d="M56 24h88l16 250h-42L100 104 82 274H40z"/><path d="M55 40h90M100 24v80"/>',
				array(
					array( 'l', '56,32,144,32', '100,32', __( 'Waist', 'wbw-size-chart' ), __( 'Close the button and measure straight across the waistband. Double it for the whole waist.', 'wbw-size-chart' ) ),
					array( 'l', '51,90,149,90', '76,90', __( 'Hips', 'wbw-size-chart' ), __( 'Straight across the widest part, just above the crotch.', 'wbw-size-chart' ) ),
					array( 'l', '104,112,120,270', '112,190', __( 'Inside leg', 'wbw-size-chart' ), __( 'Along the inner seam, from the crotch to the hem.', 'wbw-size-chart' ) ),
				),
			),
			'dress'    => array(
				__( 'Dress', 'wbw-size-chart' ),
				'<path d="M76 24 62 36q6 34-2 56l12 40L34 274h132L128 132l12-40q-8-22-2-56l-14-12q-4 34-24 34T76 24z"/><path d="M72 132h56"/>',
				array(
					array( 'l', '61,90,139,90', '100,90', __( 'Chest', 'wbw-size-chart' ), __( 'Around the fullest part of the chest. Keep the tape level.', 'wbw-size-chart' ) ),
					array( 'l', '72,132,128,132', '100,132', __( 'Waist', 'wbw-size-chart' ), __( 'Around the narrowest part, without pulling the tape tight.', 'wbw-size-chart' ) ),
					array( 'l', '56,190,144,190', '100,190', __( 'Hips', 'wbw-size-chart' ), __( 'Around the fullest part of the hips, feet together.', 'wbw-size-chart' ) ),
					array( 'l', '178,26,178,274', '178,150', __( 'Length', 'wbw-size-chart' ), __( 'From the highest point of the shoulder down to the hem.', 'wbw-size-chart' ) ),
				),
			),
			'foot'     => array(
				__( 'Foot', 'wbw-size-chart' ),
				'<path d="M78 270q-24-8-22-48 2-26-4-52-8-38 4-68 4-12 16-18 30-10 50 12 18 22 16 58-2 24-8 42-6 20-4 42 0 32-24 34-14 2-24-2z"/><ellipse cx="70" cy="62" rx="13" ry="17"/><ellipse cx="95" cy="62" rx="8" ry="11"/><ellipse cx="112" cy="70" rx="7" ry="10"/><ellipse cx="126" cy="81" rx="6.5" ry="9"/><ellipse cx="137" cy="95" rx="6" ry="8"/>',
				array(
					array( 'l', '172,45,172,273', '172,160', __( 'Length', 'wbw-size-chart' ), __( 'Stand on a sheet of paper, heel at a wall. Mark the longest toe and measure from the wall to the mark. Measure both feet and use the longer one.', 'wbw-size-chart' ) ),
					array( 'l', '49,130,138,130', '94,130', __( 'Width', 'wbw-size-chart' ), __( 'Straight across the widest part of the foot.', 'wbw-size-chart' ) ),
				),
			),
			'hand'     => array(
				__( 'Hand', 'wbw-size-chart' ),
				'<path d="M70 272v-46q-14-14-22-42l-24-48q-5-12 4-16 8-4 15 7l22 33-7-96q0-12 9-12t11 12l9 66 2-84q1-12 11-12t10 12l3 84 11-74q3-11 12-10t8 13l-7 82 14-46q4-10 12-7t5 14l-20 78q-6 34-20 48v44z"/>',
				array(
					array( 'l', '52,186,150,186', '104,186', __( 'Around the hand', 'wbw-size-chart' ), __( 'Around the widest part of the palm, without the thumb.', 'wbw-size-chart' ) ),
					array( 'l', '182,36,182,236', '182,136', __( 'Length', 'wbw-size-chart' ), __( 'From the wrist to the tip of the middle finger.', 'wbw-size-chart' ) ),
				),
			),
			'head'     => array(
				__( 'Head', 'wbw-size-chart' ),
				'<path d="M62 252v-46q-26-26-26-76 0-78 66-78 62 0 64 72l14 38q2 7-6 8h-9q2 40-12 48-10 5-27 2v32"/><path d="M96 134q-13-3-13 11t13 15"/>',
				array(
					array( 'e', '101,96,65,11', '101,107', __( 'Around the head', 'wbw-size-chart' ), __( 'Above the ears and eyebrows, where the hat will sit.', 'wbw-size-chart' ) ),
				),
			),
		);
	}

	/** @param int $steps How many letters are explained; further ones are left out. */
	public static function svg( $name, $steps ) {
		$all = self::all();
		if ( ! isset( $all[ $name ] ) ) {
			return '';
		}
		$html = '<svg class="wbwsz-fig" viewBox="0 0 200 300" role="img" aria-label="' . esc_attr( $all[ $name ][0] ) . '"><g class="wbwsz-shape">' . $all[ $name ][1] . '</g>';
		foreach ( array_slice( $all[ $name ][2], 0, $steps ) as $i => $m ) {
			$n     = explode( ',', $m[1] );
			$at    = explode( ',', $m[2] );
			$html .= 'e' === $m[0]
				? '<ellipse class="wbwsz-line" cx="' . $n[0] . '" cy="' . $n[1] . '" rx="' . $n[2] . '" ry="' . $n[3] . '"/>'
				: '<path class="wbwsz-line" d="M' . $n[0] . ' ' . $n[1] . 'L' . $n[2] . ' ' . $n[3] . '"/><circle class="wbwsz-end" cx="' . $n[0] . '" cy="' . $n[1] . '" r="3"/><circle class="wbwsz-end" cx="' . $n[2] . '" cy="' . $n[3] . '" r="3"/>';
			$html .= '<circle class="wbwsz-dot" cx="' . $at[0] . '" cy="' . $at[1] . '" r="11"/><text x="' . $at[0] . '" y="' . ( $at[1] + 4.5 ) . '">' . chr( 65 + $i ) . '</text>';
		}
		return $html . '</svg>';
	}
}
