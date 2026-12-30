<?php
/**
 * Icons, drawn as lines. Paths from Lucide (https://lucide.dev), ISC License, Copyright (c) Lucide Contributors; parts from Feather (MIT License), Copyright (c) Cole Bemis.
 *
 * @package WBWPricingTable
 */

defined( 'ABSPATH' ) || exit;

class WBWPT_Icons {

	public static function all() {
		return array(
			'check' => '<path d="M20 6 9 17l-5-5"/>',
			'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
			'minus' => '<path d="M5 12h14"/>',
			'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
			'circle-check' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
			'star' => '<path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/>',
			'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
			'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
			'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
			'zap' => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
		);
	}

	public static function svg( $name ) {
		$all = self::all();
		return is_string( $name ) && isset( $all[ $name ] ) ? '<svg class="wbwpt-i" viewBox="0 0 24 24" aria-hidden="true">' . $all[ $name ] . '</svg>' : '';
	}
}
