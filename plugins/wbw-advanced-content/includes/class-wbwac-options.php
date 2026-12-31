<?php
/**
 * The list of widgets and the settings.
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

class WBWAC_Options {

	const KEY = 'wbwac_options';

	/** Key => name, what it does, icon. The order is the order in the dashboard. */
	public static function widgets() {
		return array(
			'open' => array(
				'title' => __( 'Open and close', 'wbw-advanced-content' ),
				'items' => array(
					'accordion' => array( __( 'Accordion', 'wbw-advanced-content' ), __( 'Questions and answers, or any content that opens with a click. Entries can be nested and searched.', 'wbw-advanced-content' ), 'eicon-accordion' ),
					'tabs' => array( __( 'Tabs', 'wbw-advanced-content' ), __( 'Content behind tabs, above, below or at the side. Also from posts and categories.', 'wbw-advanced-content' ), 'eicon-tabs' ),
					'switch' => array( __( 'Content Switcher', 'wbw-advanced-content' ), __( 'A switch, buttons or a list to change between contents, such as two kinds of customers.', 'wbw-advanced-content' ), 'eicon-dual-button' ),
					'reveal' => array( __( 'Content Reveal', 'wbw-advanced-content' ), __( 'Shows the beginning of a long text and a button for the rest.', 'wbw-advanced-content' ), 'eicon-text-area' ),
				),
			),
			'box' => array(
				'title' => __( 'Boxes and texts', 'wbw-advanced-content' ),
				'items' => array(
					'icons' => array( __( 'Icon Boxes', 'wbw-advanced-content' ), __( 'Icon, picture or number with a title and a text, alone or in columns.', 'wbw-advanced-content' ), 'eicon-icon-box' ),
					'info' => array( __( 'Info Boxes', 'wbw-advanced-content' ), __( 'Boxes with a picture, a list and a button.', 'wbw-advanced-content' ), 'eicon-info-box' ),
					'flip' => array( __( 'Flip Boxes', 'wbw-advanced-content' ), __( 'Boxes that turn and show their back.', 'wbw-advanced-content' ), 'eicon-flip-box' ),
					'head' => array( __( 'Heading with Icon', 'wbw-advanced-content' ), __( 'A heading with highlighted words, an icon, a line and a text.', 'wbw-advanced-content' ), 'eicon-heading' ),
					'notice' => array( __( 'Notice Box', 'wbw-advanced-content' ), __( 'Information, success, warning or error. Visitors can close it.', 'wbw-advanced-content' ), 'eicon-alert' ),
					'divider' => array( __( 'Divider', 'wbw-advanced-content' ), __( 'Lines, waves and zigzags with a text, an icon or a picture.', 'wbw-advanced-content' ), 'eicon-divider' ),
				),
			),
			'num' => array(
				'title' => __( 'Numbers and time', 'wbw-advanced-content' ),
				'items' => array(
					'bars' => array( __( 'Progress Bars', 'wbw-advanced-content' ), __( 'Lines, stripes or steps that fill when they come into view.', 'wbw-advanced-content' ), 'eicon-skill-bar' ),
					'circles' => array( __( 'Circular Progress', 'wbw-advanced-content' ), __( 'Full circles, half circles or gauges with a number.', 'wbw-advanced-content' ), 'eicon-circle-o' ),
					'counter' => array( __( 'Counter', 'wbw-advanced-content' ), __( 'Numbers that count up, also the number of your posts, products or years.', 'wbw-advanced-content' ), 'eicon-counter' ),
					'countdown' => array( __( 'Countdown', 'wbw-advanced-content' ), __( 'To a date, every day, every week, or for each visitor.', 'wbw-advanced-content' ), 'eicon-countdown' ),
				),
			),
			'people' => array(
				'title' => __( 'Pictures and people', 'wbw-advanced-content' ),
				'items' => array(
					'compare' => array( __( 'Before and After', 'wbw-advanced-content' ), __( 'Two pictures on top of each other with a handle between them.', 'wbw-advanced-content' ), 'eicon-image-before-after' ),
					'timeline' => array( __( 'Timeline', 'wbw-advanced-content' ), __( 'Events or steps along a line, below or next to each other. Also from posts.', 'wbw-advanced-content' ), 'eicon-time-line' ),
					'quotes' => array( __( 'Testimonials', 'wbw-advanced-content' ), __( 'What customers say, with stars, next to each other or as a slider.', 'wbw-advanced-content' ), 'eicon-testimonial-carousel' ),
					'team' => array( __( 'Team Members', 'wbw-advanced-content' ), __( 'People with picture, role and links, next to each other or as a slider.', 'wbw-advanced-content' ), 'eicon-person' ),
				),
			),
		);
	}

	/** One entry of the list above: name, text, icon. */
	public static function widget( $key ) {
		foreach ( self::widgets() as $group ) {
			if ( isset( $group['items'][ $key ] ) ) {
				return $group['items'][ $key ];
			}
		}
		return array( $key, '', 'eicon-posts-grid' );
	}

	public static function keys() {
		$out = array();
		foreach ( self::widgets() as $group ) {
			$out = array_merge( $out, array_keys( $group['items'] ) );
		}
		return $out;
	}

	public static function defaults() {
		return array( 'off' => array(), 'main' => '#a16207', 'styles' => array(), 'delete_data' => 0 );
	}

	public static function get( $key = '' ) {
		$o = get_option( self::KEY, array() );
		$o = ( is_array( $o ) ? $o : array() ) + self::defaults();
		return '' === $key ? $o : $o[ $key ];
	}

	public static function save( $new ) {
		update_option( self::KEY, self::clean( $new + self::get() ) );
	}

	public static function clean( $raw ) {
		$c       = self::defaults();
		$strings = static function ( $v ) {
			return array_filter( is_array( $v ) ? $v : array(), 'is_scalar' );
		};
		$c['off']  = array_values( array_intersect( self::keys(), $strings( $raw['off'] ?? array() ) ) );
		$main      = is_string( $raw['main'] ?? null ) ? sanitize_hex_color( $raw['main'] ) : '';
		$c['main'] = $main ? $main : $c['main'];
		$c['delete_data'] = empty( $raw['delete_data'] ) ? 0 : 1;
		$c['styles'] = WBWAC_Styles::clean( $raw['styles'] ?? array() );
		return $c;
	}
}
