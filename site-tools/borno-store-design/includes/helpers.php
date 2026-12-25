<?php
/** @package Borno_Store_Design */

defined( 'ABSPATH' ) || exit;

/** Bengali digits. */
function bsd_digits( $n ) {
	return strtr( (string) $n, array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' ) );
}

/** A post's date in Bengali, such as ১৯ ডিসেম্বর ২০২৬. */
function bsd_date( $post = null ) {
	$months = array( 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর' );
	return bsd_digits( get_the_date( 'j', $post ) ) . ' ' . $months[ (int) get_the_date( 'n', $post ) - 1 ] . ' ' . bsd_digits( get_the_date( 'Y', $post ) );
}

/** Line icons drawn on a 24px grid. */
function bsd_icon( $name ) {
	$paths = array(
		'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.6-4.4 3.8-6.5 8-6.5s7.400 2.100 8 6.500"/>',
		'cart'   => '<path d="M3 4h2.500l2 11.500h10.500l2-8.500H6.200"/><circle cx="9" cy="19.500" r="1.300"/><circle cx="17" cy="19.500" r="1.300"/>',
		'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.600-3.600"/>',
	);
	return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}
