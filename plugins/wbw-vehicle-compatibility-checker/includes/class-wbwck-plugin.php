<?php
/**
 * The compatibility checker: a vehicle, a part number and an answer from the records.
 *
 * @package WBWCK
 */

defined( 'ABSPATH' ) || exit;

class WBWCK_Plugin {

	const PART = 'wbwck_part';
	const MOST = 30;

	public static function menu() {
		return __( 'Compatibility', 'wbw-vehicle-compatibility-checker' );
	}

	public static function icon() {
		return 'dashicons-yes';
	}

	public static function about() {
		return __( 'Customers check whether you listed a part as compatible with their vehicle.', 'wbw-vehicle-compatibility-checker' );
	}

	public static function colours() {
		return array( '#0e7490', __( 'Workshop Cyan', 'wbw-vehicle-compatibility-checker' ) );
	}

	public static function fitment() {
		return array( 'items' => array( self::PART, class_exists( 'WooCommerce' ) ? 'product' : '' ), 'numbers' => array( 'number', 'other' ) );
	}

	public static function types() {
		static $types = null;
		if ( null === $types ) {
			$fit   = WBWCK_Fitment::types();
			$types = array(
				self::PART => array(
					'one'     => __( 'Part', 'wbw-vehicle-compatibility-checker' ),
					'many'    => __( 'Parts', 'wbw-vehicle-compatibility-checker' ),
					'title'   => array( 'name' ),
					'picture' => true,
					'csv'     => 'both',
					'intro'   => __( 'Parts that are not WooCommerce products. With WooCommerce, your products can be checked too; they do not have to be entered here.', 'wbw-vehicle-compatibility-checker' ),
					'fields'  => array(
						'name'   => array( 'type' => 'text', 'label' => __( 'Part name', 'wbw-vehicle-compatibility-checker' ), 'required' => true, 'max' => 150 ),
						'number' => array( 'type' => 'text', 'label' => __( 'Part number', 'wbw-vehicle-compatibility-checker' ), 'required' => true, 'max' => 60, 'column' => true ),
						'other'  => array( 'type' => 'text', 'label' => __( 'Other number', 'wbw-vehicle-compatibility-checker' ), 'max' => 60, 'column' => true, 'help' => __( 'For example the OEM number.', 'wbw-vehicle-compatibility-checker' ) ),
						'brand'  => array( 'type' => 'text', 'label' => __( 'Brand', 'wbw-vehicle-compatibility-checker' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true ),
						'link'   => array( 'type' => 'url', 'label' => __( 'Link to the part', 'wbw-vehicle-compatibility-checker' ), 'help' => __( 'The page where customers can buy it or ask for it.', 'wbw-vehicle-compatibility-checker' ) ),
					),
				),
			) + $fit;
		}
		return $types;
	}

	public static function saved( $id, $type, $v ) {
		return isset( $v['year_to'] ) && '' !== $v['year_to'] && (int) $v['year_to'] < (int) $v['year_from'] ? __( '“Year to” is before “Year from”, so both years were swapped for customers.', 'wbw-vehicle-compatibility-checker' ) : '';
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'General', 'wbw-vehicle-compatibility-checker' ),
				'fields' => array(
					'title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-vehicle-compatibility-checker' ), 'default' => __( 'Does this part fit my vehicle?', 'wbw-vehicle-compatibility-checker' ), 'help' => __( 'Leave empty to hide it.', 'wbw-vehicle-compatibility-checker' ) ),
					'list'  => array( 'type' => 'check', 'label' => __( 'Without a part number', 'wbw-vehicle-compatibility-checker' ), 'text' => __( 'Show all parts with a record for the chosen vehicle', 'wbw-vehicle-compatibility-checker' ), 'default' => 1 ),
				) + WBWCK_Fitment::setting_fields(),
			),
		);
	}

	public static function shortcodes() {
		return array(
			'wbw_vehicle_compatibility_checker' => array(
				'title'    => __( 'WBW Vehicle Compatibility Checker', 'wbw-vehicle-compatibility-checker' ),
				'about'    => __( 'Customers check a part against their vehicle.', 'wbw-vehicle-compatibility-checker' ),
				'icon'     => 'yes',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_compatibility_checker title="Check a part"]', '[wbw_vehicle_compatibility_checker part="BP-1010"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-vehicle-compatibility-checker' ), __( 'Type none to hide it.', 'wbw-vehicle-compatibility-checker' ) ),
					'part'  => array( __( 'Only this part', 'wbw-vehicle-compatibility-checker' ), __( 'Its number, SKU or name. Customers then only choose their vehicle.', 'wbw-vehicle-compatibility-checker' ) ),
				),
			),
		);
	}

	/** Parts for what was typed: exact numbers first, then names. */
	private static function search( $s ) {
		$ids = WBWCK_Fitment::by_number( $s, array( 'publish' ) );
		return $ids ? $ids : get_posts( array( 'post_type' => array_filter( self::fitment()['items'] ), 'post_status' => 'publish', 's' => $s, 'search_columns' => array( 'post_title' ), 'numberposts' => self::MOST, 'fields' => 'ids', 'orderby' => 'title', 'order' => 'ASC' ) );
	}

	private static function number( $id ) {
		if ( self::PART === get_post_type( $id ) ) {
			return implode( ' / ', array_filter( array( WBWCK_Records::get( $id, 'number' ), WBWCK_Records::get( $id, 'other' ) ), 'strlen' ) );
		}
		return (string) get_post_meta( $id, '_sku', true );
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'part' => '' );
		$head = WBWCK_Kit::open( 'wbwck-check' ) . WBWCK_Kit::title( $atts['title'], WBWCK_Kit::opt( 'title' ) );
		if ( ! WBWCK_Fitment::lists( array_fill_keys( WBWCK_Fitment::PARTS, '' ) )['lists']['year'] ) {
			return WBWCK_Kit::hint( __( 'The checker appears here when you have added compatibility records under Compatibility.', 'wbw-vehicle-compatibility-checker' ) );
		}
		if ( '' !== trim( $atts['part'] ) ) {
			$id = WBWCK_Fitment::find_item( $atts['part'] );
			if ( is_wp_error( $id ) || 'publish' !== get_post_status( (int) $id ) ) {
				return WBWCK_Kit::hint( is_wp_error( $id ) ? $id->get_error_message() : __( 'This part is not published.', 'wbw-vehicle-compatibility-checker' ) );
			}
			return $head . WBWCK_Kit::facts( array( __( 'Part', 'wbw-vehicle-compatibility-checker' ) => WBWCK_Kit::name( (int) $id ), __( 'Part number', 'wbw-vehicle-compatibility-checker' ) => self::number( (int) $id ) ), 'is-box' ) . WBWCK_Fitment::form( array( 'item' => (int) $id ) ) . WBWCK_Kit::close();
		}
		$s   = mb_substr( WBWCK_Kit::get( 'wbwck_q' ), 0, 100 );
		$v   = WBWCK_Fitment::chosen();
		$dom = wp_unique_id( 'wbwck-q-' );
		$out = $head . WBWCK_Fitment::form(
			array(
				'before' => '<div class="wbwck-f wbwck-number"><label for="' . $dom . '">' . esc_html__( 'Part number or name', 'wbw-vehicle-compatibility-checker' ) . '</label><input type="search" id="' . $dom . '" name="wbwck_q" value="' . esc_attr( $s ) . '" maxlength="100"></div>',
				'button' => __( 'Check compatibility', 'wbw-vehicle-compatibility-checker' ),
			)
		);
		if ( '' !== $s ) {
			$out .= self::found( self::search( $s ), $v, $s );
		} elseif ( WBWCK_Fitment::complete( $v ) ) {
			$out .= WBWCK_Kit::opt( 'list' ) ? self::found( array_keys( WBWCK_Fitment::matching( $v ) ), $v, '' ) : '<p class="wbwck-say">' . esc_html__( 'Now enter the part number.', 'wbw-vehicle-compatibility-checker' ) . '</p>';
		}
		return $out . WBWCK_Kit::close();
	}

	private static function found( $ids, $v, $s ) {
		$car = WBWCK_Fitment::complete( $v );
		$n   = count( $ids );
		if ( ! $n ) {
			/* translators: 1: what was typed, 2: vehicle */
			return '<p class="wbwck-say is-warn">' . esc_html( '' !== $s ? sprintf( __( 'We have no part “%s” in our records. Check the number, or ask us.', 'wbw-vehicle-compatibility-checker' ), $s ) : sprintf( __( 'There is no record of a part for the %s yet. That does not say that nothing fits. Please ask us.', 'wbw-vehicle-compatibility-checker' ), WBWCK_Fitment::label( $v ) ) ) . '</p>';
		}
		/* translators: 1: number of parts, 2: vehicle */
		$title = '' !== $s ? sprintf( _n( '%s part found', '%s parts found', $n, 'wbw-vehicle-compatibility-checker' ), number_format_i18n( $n ) ) : sprintf( _n( '%1$s part with a record for the %2$s', '%1$s parts with a record for the %2$s', $n, 'wbw-vehicle-compatibility-checker' ), number_format_i18n( $n ), WBWCK_Fitment::label( $v ) );
		$out   = '<h3 class="wbwck-results-title">' . esc_html( $title ) . '</h3>' . ( $car ? '' : '<p class="wbwck-say">' . esc_html__( 'Choose your vehicle above to see whether it is listed.', 'wbw-vehicle-compatibility-checker' ) . '</p>' );
		foreach ( array_slice( $ids, 0, self::MOST ) as $id ) {
			$link = is_post_type_viewable( get_post_type( $id ) ) ? get_permalink( $id ) : (string) WBWCK_Records::get( $id, 'link' );
			$out .= '<div class="wbwck-found">' . get_the_post_thumbnail( $id, 'thumbnail', array( 'alt' => '' ) ) . '<div><h4>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( WBWCK_Kit::name( $id ) ) . '</a>' : esc_html( WBWCK_Kit::name( $id ) ) ) . '</h4>' . ( self::number( $id ) ? '<p>' . esc_html__( 'Part number:', 'wbw-vehicle-compatibility-checker' ) . ' ' . esc_html( self::number( $id ) ) . '</p>' : '' ) . ( $car ? WBWCK_Fitment::answer( $id, $v ) : '' ) . '</div></div>';
		}
		/* translators: %s: number of parts */
		return $out . ( $n > self::MOST ? '<p>' . esc_html( sprintf( __( 'Only the first %s are shown. Enter the part number to find one.', 'wbw-vehicle-compatibility-checker' ), number_format_i18n( self::MOST ) ) ) . '</p>' : '' ) . self::legend();
	}

	/** What the three answers mean. */
	private static function legend() {
		return '<details class="wbwck-legend"><summary>' . esc_html__( 'What do the answers mean?', 'wbw-vehicle-compatibility-checker' ) . '</summary><ul><li>' . WBWCK_Fitment::badge( 'compatible' ) . ' ' . esc_html__( 'We have a record that says the part fits this vehicle.', 'wbw-vehicle-compatibility-checker' ) . '</li><li>' . WBWCK_Fitment::badge( 'incompatible' ) . ' ' . esc_html__( 'We have a record that says it does not fit.', 'wbw-vehicle-compatibility-checker' ) . '</li><li>' . WBWCK_Fitment::badge( 'unverified' ) . ' ' . esc_html__( 'We have no record, or nobody has verified it. The part may fit or not.', 'wbw-vehicle-compatibility-checker' ) . '</li></ul></details>';
	}

	public static function preview() {
		$out = self::show( array() );
		return $out ? $out : WBWCK_Kit::hint( __( 'Add a compatibility record first.', 'wbw-vehicle-compatibility-checker' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Add your parts', 'wbw-vehicle-compatibility-checker' ), __( 'Compatibility → Add: Part, or import a CSV file. WooCommerce products are found by their SKU and name without entering them again.', 'wbw-vehicle-compatibility-checker' ) ),
			array( __( 'Add compatibility records', 'wbw-vehicle-compatibility-checker' ), __( 'Open a part or product and add vehicles in the “Vehicle compatibility” box, one on each line, with yes, no or ?. Or import them as CSV.', 'wbw-vehicle-compatibility-checker' ) ),
			array( __( 'Add the checker', 'wbw-vehicle-compatibility-checker' ), __( 'Add the “WBW Vehicle Compatibility Checker” block or the shortcode to a page.', 'wbw-vehicle-compatibility-checker' ) ),
			array( __( 'Verify open records', 'wbw-vehicle-compatibility-checker' ), __( 'Filter the list of records by Unverified, check them with the manufacturer and change the status.', 'wbw-vehicle-compatibility-checker' ) ),
		);
	}
}
