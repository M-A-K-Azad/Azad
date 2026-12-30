<?php
/**
 * The compatibility checker: a vehicle, a part number and an answer from the records.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const PART = 'wbwqq_part';
	const MOST = 30;

	public static function menu() {
		return __( 'Compatibility', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-yes';
	}

	public static function about() {
		return __( 'Customers check whether you listed a part as compatible with their vehicle.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#0e7490', __( 'Workshop Cyan', 'wbw-qq-slug' ) );
	}

	public static function fitment() {
		return array( 'items' => array( self::PART, class_exists( 'WooCommerce' ) ? 'product' : '' ), 'numbers' => array( 'number', 'other' ) );
	}

	public static function types() {
		static $types = null;
		if ( null === $types ) {
			$fit   = WBWQQ_Fitment::types();
			$types = array(
				self::PART => array(
					'one'     => __( 'Part', 'wbw-qq-slug' ),
					'many'    => __( 'Parts', 'wbw-qq-slug' ),
					'title'   => array( 'name' ),
					'picture' => true,
					'csv'     => 'both',
					'intro'   => __( 'Parts that are not WooCommerce products. With WooCommerce, your products can be checked too; they do not have to be entered here.', 'wbw-qq-slug' ),
					'fields'  => array(
						'name'   => array( 'type' => 'text', 'label' => __( 'Part name', 'wbw-qq-slug' ), 'required' => true, 'max' => 150 ),
						'number' => array( 'type' => 'text', 'label' => __( 'Part number', 'wbw-qq-slug' ), 'required' => true, 'max' => 60, 'column' => true ),
						'other'  => array( 'type' => 'text', 'label' => __( 'Other number', 'wbw-qq-slug' ), 'max' => 60, 'column' => true, 'help' => __( 'For example the OEM number.', 'wbw-qq-slug' ) ),
						'brand'  => array( 'type' => 'text', 'label' => __( 'Brand', 'wbw-qq-slug' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true ),
						'link'   => array( 'type' => 'url', 'label' => __( 'Link to the part', 'wbw-qq-slug' ), 'help' => __( 'The page where customers can buy it or ask for it.', 'wbw-qq-slug' ) ),
					),
				),
			) + $fit;
		}
		return $types;
	}

	public static function saved( $id, $type, $v ) {
		return isset( $v['year_to'] ) && '' !== $v['year_to'] && (int) $v['year_to'] < (int) $v['year_from'] ? __( '“Year to” is before “Year from”, so both years were swapped for customers.', 'wbw-qq-slug' ) : '';
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'General', 'wbw-qq-slug' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Does this part fit my vehicle?', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'list'  => array( 'type' => 'check', 'label' => __( 'Without a part number', 'wbw-qq-slug' ), 'text' => __( 'Show all parts with a record for the chosen vehicle', 'wbw-qq-slug' ), 'default' => 1 ),
				) + WBWQQ_Fitment::setting_fields(),
			),
		);
	}

	public static function shortcodes() {
		return array(
			'wbw_vehicle_compatibility_checker' => array(
				'title'    => __( 'WBW Vehicle Compatibility Checker', 'wbw-qq-slug' ),
				'about'    => __( 'Customers check a part against their vehicle.', 'wbw-qq-slug' ),
				'icon'     => 'yes',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_compatibility_checker title="Check a part"]', '[wbw_vehicle_compatibility_checker part="BP-1010"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'part'  => array( __( 'Only this part', 'wbw-qq-slug' ), __( 'Its number, SKU or name. Customers then only choose their vehicle.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	/** Parts for what was typed: exact numbers first, then names. */
	private static function search( $s ) {
		$ids = WBWQQ_Fitment::by_number( $s, array( 'publish' ) );
		return $ids ? $ids : get_posts( array( 'post_type' => array_filter( self::fitment()['items'] ), 'post_status' => 'publish', 's' => $s, 'search_columns' => array( 'post_title' ), 'numberposts' => self::MOST, 'fields' => 'ids', 'orderby' => 'title', 'order' => 'ASC' ) );
	}

	private static function number( $id ) {
		if ( self::PART === get_post_type( $id ) ) {
			return implode( ' / ', array_filter( array( WBWQQ_Records::get( $id, 'number' ), WBWQQ_Records::get( $id, 'other' ) ), 'strlen' ) );
		}
		return (string) get_post_meta( $id, '_sku', true );
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'part' => '' );
		$head = WBWQQ_Kit::open( 'wbwqq-check' ) . WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::opt( 'title' ) );
		if ( ! WBWQQ_Fitment::lists( array_fill_keys( WBWQQ_Fitment::PARTS, '' ) )['lists']['year'] ) {
			return WBWQQ_Kit::hint( __( 'The checker appears here when you have added compatibility records under Compatibility.', 'wbw-qq-slug' ) );
		}
		if ( '' !== trim( $atts['part'] ) ) {
			$id = WBWQQ_Fitment::find_item( $atts['part'] );
			if ( is_wp_error( $id ) || 'publish' !== get_post_status( (int) $id ) ) {
				return WBWQQ_Kit::hint( is_wp_error( $id ) ? $id->get_error_message() : __( 'This part is not published.', 'wbw-qq-slug' ) );
			}
			return $head . WBWQQ_Kit::facts( array( __( 'Part', 'wbw-qq-slug' ) => WBWQQ_Kit::name( (int) $id ), __( 'Part number', 'wbw-qq-slug' ) => self::number( (int) $id ) ), 'is-box' ) . WBWQQ_Fitment::form( array( 'item' => (int) $id ) ) . WBWQQ_Kit::close();
		}
		$s   = mb_substr( WBWQQ_Kit::get( 'wbwqq_q' ), 0, 100 );
		$v   = WBWQQ_Fitment::chosen();
		$dom = wp_unique_id( 'wbwqq-q-' );
		$out = $head . WBWQQ_Fitment::form(
			array(
				'before' => '<div class="wbwqq-f wbwqq-number"><label for="' . $dom . '">' . esc_html__( 'Part number or name', 'wbw-qq-slug' ) . '</label><input type="search" id="' . $dom . '" name="wbwqq_q" value="' . esc_attr( $s ) . '" maxlength="100"></div>',
				'button' => __( 'Check compatibility', 'wbw-qq-slug' ),
			)
		);
		if ( '' !== $s ) {
			$out .= self::found( self::search( $s ), $v, $s );
		} elseif ( WBWQQ_Fitment::complete( $v ) ) {
			$out .= WBWQQ_Kit::opt( 'list' ) ? self::found( array_keys( WBWQQ_Fitment::matching( $v ) ), $v, '' ) : '<p class="wbwqq-say">' . esc_html__( 'Now enter the part number.', 'wbw-qq-slug' ) . '</p>';
		}
		return $out . WBWQQ_Kit::close();
	}

	private static function found( $ids, $v, $s ) {
		$car = WBWQQ_Fitment::complete( $v );
		$n   = count( $ids );
		if ( ! $n ) {
			/* translators: 1: what was typed, 2: vehicle */
			return '<p class="wbwqq-say is-warn">' . esc_html( '' !== $s ? sprintf( __( 'We have no part “%s” in our records. Check the number, or ask us.', 'wbw-qq-slug' ), $s ) : sprintf( __( 'There is no record of a part for the %s yet. That does not say that nothing fits. Please ask us.', 'wbw-qq-slug' ), WBWQQ_Fitment::label( $v ) ) ) . '</p>';
		}
		/* translators: 1: number of parts, 2: vehicle */
		$title = '' !== $s ? sprintf( _n( '%s part found', '%s parts found', $n, 'wbw-qq-slug' ), number_format_i18n( $n ) ) : sprintf( _n( '%1$s part with a record for the %2$s', '%1$s parts with a record for the %2$s', $n, 'wbw-qq-slug' ), number_format_i18n( $n ), WBWQQ_Fitment::label( $v ) );
		$out   = '<h3 class="wbwqq-results-title">' . esc_html( $title ) . '</h3>' . ( $car ? '' : '<p class="wbwqq-say">' . esc_html__( 'Choose your vehicle above to see whether it is listed.', 'wbw-qq-slug' ) . '</p>' );
		foreach ( array_slice( $ids, 0, self::MOST ) as $id ) {
			$link = is_post_type_viewable( get_post_type( $id ) ) ? get_permalink( $id ) : (string) WBWQQ_Records::get( $id, 'link' );
			$out .= '<div class="wbwqq-found">' . get_the_post_thumbnail( $id, 'thumbnail', array( 'alt' => '' ) ) . '<div><h4>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( WBWQQ_Kit::name( $id ) ) . '</a>' : esc_html( WBWQQ_Kit::name( $id ) ) ) . '</h4>' . ( self::number( $id ) ? '<p>' . esc_html__( 'Part number:', 'wbw-qq-slug' ) . ' ' . esc_html( self::number( $id ) ) . '</p>' : '' ) . ( $car ? WBWQQ_Fitment::answer( $id, $v ) : '' ) . '</div></div>';
		}
		/* translators: %s: number of parts */
		return $out . ( $n > self::MOST ? '<p>' . esc_html( sprintf( __( 'Only the first %s are shown. Enter the part number to find one.', 'wbw-qq-slug' ), number_format_i18n( self::MOST ) ) ) . '</p>' : '' ) . self::legend();
	}

	/** What the three answers mean. */
	private static function legend() {
		return '<details class="wbwqq-legend"><summary>' . esc_html__( 'What do the answers mean?', 'wbw-qq-slug' ) . '</summary><ul><li>' . WBWQQ_Fitment::badge( 'compatible' ) . ' ' . esc_html__( 'We have a record that says the part fits this vehicle.', 'wbw-qq-slug' ) . '</li><li>' . WBWQQ_Fitment::badge( 'incompatible' ) . ' ' . esc_html__( 'We have a record that says it does not fit.', 'wbw-qq-slug' ) . '</li><li>' . WBWQQ_Fitment::badge( 'unverified' ) . ' ' . esc_html__( 'We have no record, or nobody has verified it. The part may fit or not.', 'wbw-qq-slug' ) . '</li></ul></details>';
	}

	public static function preview() {
		$out = self::show( array() );
		return $out ? $out : WBWQQ_Kit::hint( __( 'Add a compatibility record first.', 'wbw-qq-slug' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Add your parts', 'wbw-qq-slug' ), __( 'Compatibility → Add: Part, or import a CSV file. WooCommerce products are found by their SKU and name without entering them again.', 'wbw-qq-slug' ) ),
			array( __( 'Add compatibility records', 'wbw-qq-slug' ), __( 'Open a part or product and add vehicles in the “Vehicle compatibility” box, one on each line, with yes, no or ?. Or import them as CSV.', 'wbw-qq-slug' ) ),
			array( __( 'Add the checker', 'wbw-qq-slug' ), __( 'Add the “WBW Vehicle Compatibility Checker” block or the shortcode to a page.', 'wbw-qq-slug' ) ),
			array( __( 'Verify open records', 'wbw-qq-slug' ), __( 'Filter the list of records by Unverified, check them with the manufacturer and change the status.', 'wbw-qq-slug' ) ),
		);
	}
}
