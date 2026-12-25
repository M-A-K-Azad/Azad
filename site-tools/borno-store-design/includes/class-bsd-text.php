<?php
/** Bangla shop wording and price format, while the new design is on. @package Borno_Store_Design */

defined( 'ABSPATH' ) || exit;

class BSD_Text {

	const WORDS = array(
		'Sale!'                       => 'ছাড়',
		'Sale'                        => 'ছাড়',
		'Add to cart'                 => 'কার্টে যোগ করুন',
		'Read more'                   => 'বিস্তারিত দেখুন',
		'Home'                        => 'হোম',
		'Shop'                        => 'সব পণ্য',
		'Related products'            => 'একই ধরনের পণ্য',
		'Default sorting'             => 'সাধারণ ক্রম',
		'Sort by popularity'          => 'জনপ্রিয় আগে',
		'Sort by average rating'      => 'রেটিং অনুযায়ী',
		'Sort by latest'              => 'নতুন আগে',
		'Sort by price: low to high'  => 'কম দাম আগে',
		'Sort by price: high to low'  => 'বেশি দাম আগে',
		'Showing the single result'   => '১টি পণ্য',
		'Description'                 => 'বিবরণ',
		'Reviews'                     => 'রিভিউ',
		'Reviews (%d)'                => 'রিভিউ (%d)',
		'Additional information'      => 'অতিরিক্ত তথ্য',
		'There are no reviews yet.'   => 'এখনো কোনো রিভিউ নেই।',
		'Your rating'                 => 'আপনার রেটিং',
		'Your review'                 => 'আপনার রিভিউ',
		'Submit'                      => 'জমা দিন',
		'Product'                     => 'পণ্য',
		'Price'                       => 'দাম',
		'Quantity'                    => 'পরিমাণ',
		'Subtotal'                    => 'উপমোট',
		'Total'                       => 'মোট',
		'Shipment'                    => 'ডেলিভারি',
		'Shipping'                    => 'ডেলিভারি',
		'Cart totals'                 => 'কার্টের হিসাব',
		'Update cart'                 => 'কার্ট আপডেট করুন',
		'Apply coupon'                => 'কুপন ব্যবহার করুন',
		'Coupon code'                 => 'কুপন কোড',
		'Proceed to checkout'         => 'চেকআউটে যান',
		'Return to shop'              => 'পণ্য দেখুন',
		'Your cart is currently empty.' => 'আপনার কার্ট এখন খালি।',
		'View cart'                   => 'কার্ট দেখুন',
		'Billing details'             => 'আপনার তথ্য',
		'Your order'                  => 'আপনার অর্ডার',
		'Place order'                 => 'অর্ডার করুন',
		'Your cart'                   => 'আপনার কার্ট',
		'(items: %d)'                 => '(%dটি পণ্য)',
		'Your cart is empty'          => 'আপনার কার্ট খালি',
		'Start shopping'              => 'কেনাকাটা শুরু করুন',
		'Cart'                        => 'কার্ট',
		'Checkout'                    => 'চেকআউট',
		'View my cart'                => 'কার্ট দেখুন',
		'Go to checkout'              => 'চেকআউটে যান',
		'Shipping calculated at checkout.' => 'ডেলিভারি খরচ চেকআউটে দেখা যাবে।',
		'Shipping and discounts calculated at checkout.' => 'ডেলিভারি খরচ ও ছাড় চেকআউটে দেখা যাবে।',
		'Search results for &ldquo;%s&rdquo;' => '“%s” খোঁজার ফলাফল',
		'Relevance'                   => 'মিল অনুযায়ী',
		'Login'                       => 'লগ ইন',
		'Log in'                      => 'লগ ইন করুন',
		'Register'                    => 'নিবন্ধন করুন',
		'Username or email address'   => 'ইউজারনেম বা ইমেইল',
		'Password'                    => 'পাসওয়ার্ড',
		'Remember me'                 => 'মনে রাখুন',
		'Lost your password?'         => 'পাসওয়ার্ড ভুলে গেছেন?',
		'First name'                  => 'নামের প্রথম অংশ',
		'Last name'                   => 'নামের শেষ অংশ',
		'Country / Region'            => 'দেশ',
		'Street address'              => 'ঠিকানা',
		'House number and street name' => 'বাসা নম্বর ও রাস্তা',
		'Town / City'                 => 'শহর বা এলাকা',
		'District'                    => 'জেলা',
		'Postcode / ZIP'              => 'পোস্টকোড',
		'Phone'                       => 'মোবাইল নম্বর',
		'Email address'               => 'ইমেইল',
		'(optional)'                  => '(ঐচ্ছিক)',
		'optional'                    => 'ঐচ্ছিক',
		'Notes about your order, e.g. special notes for delivery.' => 'যেমন, ডেলিভারির সময় কোনো নির্দেশনা',
		'Apartment, suite, unit, etc. (optional)' => 'ফ্ল্যাট বা তলা (ঐচ্ছিক)',
		'Have a coupon?'              => 'কুপন আছে?',
		'Click here to enter your code' => 'কোড লিখতে এখানে চাপুন',
		'Order notes'                 => 'অর্ডার নিয়ে কিছু বলার থাকলে',
	);

	public static function init() {
		add_filter( 'gettext_woocommerce', array( __CLASS__, 'word' ), 20, 2 );
		add_filter( 'gettext_with_context_woocommerce', array( __CLASS__, 'word' ), 20, 2 );
		add_filter( 'ngettext_woocommerce', array( __CLASS__, 'counts' ), 20, 4 );
		add_filter( 'ngettext_with_context_woocommerce', array( __CLASS__, 'counts' ), 20, 4 );
		add_filter( 'gettext_default', array( __CLASS__, 'pages' ), 20, 2 );
		add_filter( 'woocommerce_get_breadcrumb', array( __CLASS__, 'crumbs' ) );
		add_filter( 'render_block_core/post-terms', array( __CLASS__, 'prefix' ) );
		add_filter( 'the_title', array( __CLASS__, 'title' ), 20, 2 );
		add_filter( 'get_the_archive_title', array( __CLASS__, 'shop_title' ), 20 );
		add_filter( 'woocommerce_price_trim_zeros', array( __CLASS__, 'trim' ) );
		add_filter( 'option_woocommerce_currency_pos', array( __CLASS__, 'currency_first' ) );
	}

	private static function front() {
		return ! is_admin() || wp_doing_ajax() ? BSD_Switch::is_on() : false;
	}

	public static function word( $translated, $text ) {
		return isset( self::WORDS[ $text ] ) && self::front() ? self::WORDS[ $text ] : $translated;
	}

	public static function prefix( $html ) {
		return self::front() ? str_replace( array( 'Category: ', 'Tags: ' ), array( 'ক্যাটাগরি: ', 'ট্যাগ: ' ), $html ) : $html;
	}

	public static function pages( $translated, $text ) {
		$words = array(
			'Search results for: &#8220;%s&#8221;' => '“%s” খোঁজার ফলাফল',
			'Next Page'     => 'পরের পাতা',
			'Previous Page' => 'আগের পাতা',
		);
		return isset( $words[ $text ] ) && self::front() ? $words[ $text ] : $translated;
	}

	public static function crumbs( $crumbs ) {
		foreach ( $crumbs as $i => $crumb ) {
			if ( self::front() && 'Shop' === $crumb[0] ) {
				$crumbs[ $i ][0] = 'সব পণ্য';
			}
		}
		return $crumbs;
	}

	public static function counts( $translated, $single, $plural, $number ) {
		if ( false !== strpos( $single, 'Showing' ) && self::front() ) {
			// These texts keep their placeholders, because WooCommerce fills them in afterwards.
			if ( false !== strpos( $plural, '%3$d' ) ) {
				return '%3$dটি পণ্যের মধ্যে %1$d–%2$d';
			}
			if ( false !== strpos( $plural, '%1$d' ) ) {
				return 'মোট %1$dটি পণ্য';
			}
		}
		return $translated;
	}

	public static function title( $title, $id = 0 ) {
		if ( ! $id || is_admin() || ! BSD_Switch::is_on() ) {
			return $title;
		}
		$names = array(
			'cart'      => 'কার্ট',
			'checkout'  => 'চেকআউট',
			'myaccount' => 'আমার অ্যাকাউন্ট',
		);
		foreach ( $names as $page => $name ) {
			if ( (int) $id === (int) wc_get_page_id( $page ) && ! is_wc_endpoint_url() ) {
				return $name;
			}
		}
		return $title;
	}

	public static function shop_title( $title ) {
		return self::front() && is_shop() && ! is_search() ? 'সব পণ্য' : $title;
	}

	public static function trim( $trim ) {
		return self::front() ? true : $trim;
	}

	public static function currency_first( $pos ) {
		return self::front() ? 'left' : $pos;
	}
}
