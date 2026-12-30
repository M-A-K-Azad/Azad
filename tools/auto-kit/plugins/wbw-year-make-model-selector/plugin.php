<?php
/**
 * The vehicle selector and the products for the chosen vehicle.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	public static function menu() {
		return __( 'Year Make Model', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-filter';
	}

	public static function about() {
		return __( 'Vehicle drop-downs that show the products you listed for that vehicle.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#7c2d12', __( 'Rust', 'wbw-qq-slug' ) );
	}

	public static function init() {
		add_action( 'woocommerce_product_query', array( __CLASS__, 'shop_query' ) );
		add_action( 'woocommerce_before_shop_loop', array( __CLASS__, 'shop_bar' ), 5 );
		add_action( 'woocommerce_no_products_found', array( __CLASS__, 'shop_bar' ), 5 );
	}

	/** Records belong to entries of the kind chosen in the settings. */
	public static function fitment() {
		return array( 'items' => array( self::kind() ) );
	}

	private static function kind() {
		$kind = WBWQQ_Kit::raw( 'kind', '' );
		return $kind ? $kind : ( class_exists( 'WooCommerce' ) ? 'product' : 'post' );
	}

	private static function kinds() {
		$out = array( '' => __( 'WooCommerce products, or posts without WooCommerce', 'wbw-qq-slug' ) );
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $t ) {
			if ( 'attachment' !== $t->name ) {
				$out[ $t->name ] = $t->labels->name;
			}
		}
		$now = WBWQQ_Kit::raw( 'kind', '' );
		return $out + ( $now ? array( $now => $now ) : array() );
	}

	public static function types() {
		static $types = null;
		if ( null === $types ) {
			$types = WBWQQ_Fitment::types();
		}
		return $types;
	}

	public static function saved( $id, $type, $v ) {
		return '' !== $v['year_to'] && (int) $v['year_to'] < (int) $v['year_from'] ? __( '“Year to” is before “Year from”, so both years were swapped for customers.', 'wbw-qq-slug' ) : '';
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'General', 'wbw-qq-slug' ),
				'fields' => array(
					'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Find parts for your vehicle', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'button'   => array( 'type' => 'text', 'label' => __( 'Button', 'wbw-qq-slug' ), 'default' => __( 'Show parts', 'wbw-qq-slug' ), 'max' => 40 ),
					'kind'     => array( 'type' => 'choice', 'label' => __( 'Your products are', 'wbw-qq-slug' ), 'options' => self::kinds(), 'default' => '', 'empty' => false, 'help' => __( 'Compatibility records belong to these entries.', 'wbw-qq-slug' ) ),
					'where'    => array( 'type' => 'choice', 'label' => __( 'Show the products', 'wbw-qq-slug' ), 'options' => array( 'here' => __( 'Under the drop-downs', 'wbw-qq-slug' ), 'shop' => __( 'On the WooCommerce shop page', 'wbw-qq-slug' ) ), 'default' => 'here' ),
					'per_page' => array( 'type' => 'whole', 'label' => __( 'Products per page', 'wbw-qq-slug' ), 'default' => 12, 'min' => 1, 'max' => 100 ),
					'unsure'   => array( 'type' => 'check', 'label' => __( 'Unverified products', 'wbw-qq-slug' ), 'text' => __( 'Also show products with an unverified record, with a label', 'wbw-qq-slug' ), 'default' => 1 ),
				) + WBWQQ_Fitment::setting_fields(),
			),
		);
	}

	public static function shortcodes() {
		return array(
			'wbw_ymm_selector' => array(
				'title'    => __( 'WBW Year Make Model Selector', 'wbw-qq-slug' ),
				'about'    => __( 'Vehicle drop-downs and the matching products.', 'wbw-qq-slug' ),
				'icon'     => 'filter',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_ymm_selector title="none" results="shop"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'results' => array( __( 'Show the products', 'wbw-qq-slug' ), '', array( 'here' => __( 'Under the drop-downs', 'wbw-qq-slug' ), 'shop' => __( 'On the WooCommerce shop page', 'wbw-qq-slug' ) ) ),
				),
			),
		);
	}

	/** Parts for a vehicle, with or without the unverified ones. */
	private static function found( $v ) {
		$all = WBWQQ_Fitment::matching( $v );
		return WBWQQ_Kit::opt( 'unsure' ) ? $all : array_diff( $all, array( 'unverified' ) );
	}

	public static function show( $atts ) {
		$atts  = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'results' => '' );
		$where = in_array( $atts['results'], array( 'here', 'shop' ), true ) ? $atts['results'] : WBWQQ_Kit::opt( 'where' );
		$shop  = 'shop' === $where && 'product' === self::kind() && function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
		if ( ! WBWQQ_Fitment::lists( array_fill_keys( WBWQQ_Fitment::PARTS, '' ) )['lists']['year'] ) {
			return WBWQQ_Kit::hint( __( 'The vehicle selector appears here when you have added compatibility records or vehicles under Year Make Model.', 'wbw-qq-slug' ) );
		}
		$v    = WBWQQ_Fitment::chosen();
		$args = array( 'button' => (string) WBWQQ_Kit::opt( 'button' ) );
		if ( $shop ) {
			$args['action'] = $shop;
		}
		$out = WBWQQ_Kit::open( 'wbwqq-sel' ) . WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::opt( 'title' ) ) . WBWQQ_Fitment::form( $args );
		if ( ! $shop && WBWQQ_Fitment::complete( $v ) ) {
			$out .= self::results( $v );
		}
		return $out . WBWQQ_Kit::close();
	}

	private static function results( $v ) {
		$all   = self::found( $v );
		$n     = count( $all );
		$per   = max( 1, (int) WBWQQ_Kit::opt( 'per_page' ) );
		$pages = (int) ceil( $n / $per );
		$page  = max( 1, min( max( 1, $pages ), (int) WBWQQ_Kit::get( 'wbwqq_page' ) ) );
		/* translators: 1: number of products, 2: vehicle */
		$out = '<h3 class="wbwqq-results-title" id="wbwqq-results">' . esc_html( sprintf( _n( '%1$s product for the %2$s', '%1$s products for the %2$s', $n, 'wbw-qq-slug' ), number_format_i18n( $n ), WBWQQ_Fitment::label( $v ) ) ) . '</h3>';
		if ( ! $n ) {
			return $out . '<p class="wbwqq-none">' . esc_html__( 'We have no record of a matching product yet. Please ask us.', 'wbw-qq-slug' ) . '</p>';
		}
		$out .= '<ul class="wbwqq-cards wbwqq-c3" role="list">';
		foreach ( array_slice( $all, ( $page - 1 ) * $per, $per, true ) as $id => $state ) {
			$out .= '<li class="wbwqq-card">' . WBWQQ_Fitment::item_card( $id, 4, WBWQQ_Fitment::badge( $state ) ) . '</li>';
		}
		$out .= '</ul>';
		if ( $pages > 1 ) {
			$url  = add_query_arg( array_map( 'rawurlencode', WBWQQ_Fitment::keep( $v ) ), WBWQQ_Kit::address() );
			$out .= '<nav class="wbwqq-pages" aria-label="' . esc_attr__( 'Pages', 'wbw-qq-slug' ) . '">' . str_replace( '%%', '%', (string) paginate_links( array( 'base' => str_replace( '%', '%%', $url ) . '&wbwqq_page=%#%', 'format' => '', 'add_args' => false, 'add_fragment' => '#wbwqq-results', 'current' => $page, 'total' => $pages, 'prev_text' => __( 'Previous', 'wbw-qq-slug' ), 'next_text' => __( 'Next', 'wbw-qq-slug' ) ) ) ) . '</nav>';
		}
		$note = (string) WBWQQ_Kit::opt( 'fit_note' );
		return $out . ( '' !== $note ? '<p class="wbwqq-note">' . esc_html( $note ) . '</p>' : '' );
	}

	/* ------------------------------------------------------------ the WooCommerce shop page */

	private static function on_shop() {
		return 'product' === self::kind() && WBWQQ_Fitment::complete( WBWQQ_Fitment::chosen() );
	}

	public static function shop_query( $q ) {
		if ( self::on_shop() ) {
			$ids = array_keys( self::found( WBWQQ_Fitment::chosen() ) );
			$had = array_filter( array_map( 'intval', (array) $q->get( 'post__in' ) ) );
			$ids = $had ? array_values( array_intersect( $had, $ids ) ) : $ids;
			$q->set( 'post__in', $ids ? $ids : array( 0 ) );
		}
	}

	/** Which vehicle the shop page shows, with a link that shows everything again. */
	public static function shop_bar() {
		static $done = false;
		if ( $done || ! self::on_shop() ) {
			return;
		}
		$done = true;
		$keys = array( 'wbwqq_page' );
		foreach ( WBWQQ_Fitment::PARTS as $part ) {
			$keys[] = 'wbwqq_' . $part;
		}
		$note = (string) WBWQQ_Kit::opt( 'fit_note' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here.
		echo WBWQQ_Kit::open( 'wbwqq-shop' ) . '<p>' . esc_html__( 'Products listed for your vehicle:', 'wbw-qq-slug' ) . ' <strong>' . esc_html( WBWQQ_Fitment::label( WBWQQ_Fitment::chosen() ) ) . '</strong> – <a href="' . esc_url( remove_query_arg( $keys ) ) . '">' . esc_html__( 'Show all products', 'wbw-qq-slug' ) . '</a></p>' . ( '' !== $note ? '<p class="wbwqq-help">' . esc_html( $note ) . '</p>' : '' ) . WBWQQ_Kit::close();
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		$out = self::show( array( 'results' => 'here' ) );
		return $out ? $out : WBWQQ_Kit::hint( __( 'Add a compatibility record first.', 'wbw-qq-slug' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Choose what your products are', 'wbw-qq-slug' ), __( 'On the General tab. With WooCommerce, its products are used automatically.', 'wbw-qq-slug' ) ),
			array( __( 'Add compatibility records', 'wbw-qq-slug' ), __( 'Open a product and add vehicles in the “Vehicle compatibility” box, one on each line. Or import a CSV file under Import / Export; the column “item” takes the name, SKU or number of the product.', 'wbw-qq-slug' ) ),
			array( __( 'Add other vehicles', 'wbw-qq-slug' ), __( 'Under Vehicles you can add vehicles without products, so that customers can choose them too.', 'wbw-qq-slug' ) ),
			array( __( 'Show the selector', 'wbw-qq-slug' ), __( 'Add the “WBW Year Make Model Selector” block or the shortcode to a page.', 'wbw-qq-slug' ) ),
			array( __( 'Check a product page', 'wbw-qq-slug' ), __( 'Products with records show “Does it fit my vehicle?”. The chosen vehicle is remembered in the browser of the customer.', 'wbw-qq-slug' ) ),
		);
	}
}
