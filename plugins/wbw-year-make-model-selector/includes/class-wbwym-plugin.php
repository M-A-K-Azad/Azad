<?php
/**
 * The vehicle selector and the products for the chosen vehicle.
 *
 * @package WBWYM
 */

defined( 'ABSPATH' ) || exit;

class WBWYM_Plugin {

	public static function menu() {
		return __( 'Year Make Model', 'wbw-year-make-model-selector' );
	}

	public static function icon() {
		return 'dashicons-filter';
	}

	public static function about() {
		return __( 'Vehicle drop-downs that show the products you listed for that vehicle.', 'wbw-year-make-model-selector' );
	}

	public static function colours() {
		return array( '#7c2d12', __( 'Rust', 'wbw-year-make-model-selector' ) );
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
		$kind = WBWYM_Kit::raw( 'kind', '' );
		return $kind ? $kind : ( class_exists( 'WooCommerce' ) ? 'product' : 'post' );
	}

	private static function kinds() {
		$out = array( '' => __( 'WooCommerce products, or posts without WooCommerce', 'wbw-year-make-model-selector' ) );
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $t ) {
			if ( 'attachment' !== $t->name ) {
				$out[ $t->name ] = $t->labels->name;
			}
		}
		$now = WBWYM_Kit::raw( 'kind', '' );
		return $out + ( $now ? array( $now => $now ) : array() );
	}

	public static function types() {
		static $types = null;
		if ( null === $types ) {
			$types = WBWYM_Fitment::types();
		}
		return $types;
	}

	public static function saved( $id, $type, $v ) {
		return '' !== $v['year_to'] && (int) $v['year_to'] < (int) $v['year_from'] ? __( '“Year to” is before “Year from”, so both years were swapped for customers.', 'wbw-year-make-model-selector' ) : '';
	}

	public static function settings() {
		return array(
			'general' => array(
				'label'  => __( 'General', 'wbw-year-make-model-selector' ),
				'fields' => array(
					'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-year-make-model-selector' ), 'default' => __( 'Find parts for your vehicle', 'wbw-year-make-model-selector' ), 'help' => __( 'Leave empty to hide it.', 'wbw-year-make-model-selector' ) ),
					'button'   => array( 'type' => 'text', 'label' => __( 'Button', 'wbw-year-make-model-selector' ), 'default' => __( 'Show parts', 'wbw-year-make-model-selector' ), 'max' => 40 ),
					'kind'     => array( 'type' => 'choice', 'label' => __( 'Your products are', 'wbw-year-make-model-selector' ), 'options' => self::kinds(), 'default' => '', 'empty' => false, 'help' => __( 'Compatibility records belong to these entries.', 'wbw-year-make-model-selector' ) ),
					'where'    => array( 'type' => 'choice', 'label' => __( 'Show the products', 'wbw-year-make-model-selector' ), 'options' => array( 'here' => __( 'Under the drop-downs', 'wbw-year-make-model-selector' ), 'shop' => __( 'On the WooCommerce shop page', 'wbw-year-make-model-selector' ) ), 'default' => 'here' ),
					'per_page' => array( 'type' => 'whole', 'label' => __( 'Products per page', 'wbw-year-make-model-selector' ), 'default' => 12, 'min' => 1, 'max' => 100 ),
					'unsure'   => array( 'type' => 'check', 'label' => __( 'Unverified products', 'wbw-year-make-model-selector' ), 'text' => __( 'Also show products with an unverified record, with a label', 'wbw-year-make-model-selector' ), 'default' => 1 ),
				) + WBWYM_Fitment::setting_fields(),
			),
		);
	}

	public static function shortcodes() {
		return array(
			'wbw_ymm_selector' => array(
				'title'    => __( 'WBW Year Make Model Selector', 'wbw-year-make-model-selector' ),
				'about'    => __( 'Vehicle drop-downs and the matching products.', 'wbw-year-make-model-selector' ),
				'icon'     => 'filter',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_ymm_selector title="none" results="shop"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-year-make-model-selector' ), __( 'Type none to hide it.', 'wbw-year-make-model-selector' ) ),
					'results' => array( __( 'Show the products', 'wbw-year-make-model-selector' ), '', array( 'here' => __( 'Under the drop-downs', 'wbw-year-make-model-selector' ), 'shop' => __( 'On the WooCommerce shop page', 'wbw-year-make-model-selector' ) ) ),
				),
			),
		);
	}

	/** Parts for a vehicle, with or without the unverified ones. */
	private static function found( $v ) {
		$all = WBWYM_Fitment::matching( $v );
		return WBWYM_Kit::opt( 'unsure' ) ? $all : array_diff( $all, array( 'unverified' ) );
	}

	public static function show( $atts ) {
		$atts  = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'results' => '' );
		$where = in_array( $atts['results'], array( 'here', 'shop' ), true ) ? $atts['results'] : WBWYM_Kit::opt( 'where' );
		$shop  = 'shop' === $where && 'product' === self::kind() && function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
		if ( ! WBWYM_Fitment::lists( array_fill_keys( WBWYM_Fitment::PARTS, '' ) )['lists']['year'] ) {
			return WBWYM_Kit::hint( __( 'The vehicle selector appears here when you have added compatibility records or vehicles under Year Make Model.', 'wbw-year-make-model-selector' ) );
		}
		$v    = WBWYM_Fitment::chosen();
		$args = array( 'button' => (string) WBWYM_Kit::opt( 'button' ) );
		if ( $shop ) {
			$args['action'] = $shop;
		}
		$out = WBWYM_Kit::open( 'wbwym-sel' ) . WBWYM_Kit::title( $atts['title'], WBWYM_Kit::opt( 'title' ) ) . WBWYM_Fitment::form( $args );
		if ( ! $shop && WBWYM_Fitment::complete( $v ) ) {
			$out .= self::results( $v );
		}
		return $out . WBWYM_Kit::close();
	}

	private static function results( $v ) {
		$all   = self::found( $v );
		$n     = count( $all );
		$per   = max( 1, (int) WBWYM_Kit::opt( 'per_page' ) );
		$pages = (int) ceil( $n / $per );
		$page  = max( 1, min( max( 1, $pages ), (int) WBWYM_Kit::get( 'wbwym_page' ) ) );
		/* translators: 1: number of products, 2: vehicle */
		$out = '<h3 class="wbwym-results-title" id="wbwym-results">' . esc_html( sprintf( _n( '%1$s product for the %2$s', '%1$s products for the %2$s', $n, 'wbw-year-make-model-selector' ), number_format_i18n( $n ), WBWYM_Fitment::label( $v ) ) ) . '</h3>';
		if ( ! $n ) {
			return $out . '<p class="wbwym-none">' . esc_html__( 'We have no record of a matching product yet. Please ask us.', 'wbw-year-make-model-selector' ) . '</p>';
		}
		$out .= '<ul class="wbwym-cards wbwym-c3" role="list">';
		foreach ( array_slice( $all, ( $page - 1 ) * $per, $per, true ) as $id => $state ) {
			$out .= '<li class="wbwym-card">' . WBWYM_Fitment::item_card( $id, 4, WBWYM_Fitment::badge( $state ) ) . '</li>';
		}
		$out .= '</ul>';
		if ( $pages > 1 ) {
			$url  = add_query_arg( array_map( 'rawurlencode', WBWYM_Fitment::keep( $v ) ), WBWYM_Kit::address() );
			$out .= '<nav class="wbwym-pages" aria-label="' . esc_attr__( 'Pages', 'wbw-year-make-model-selector' ) . '">' . str_replace( '%%', '%', (string) paginate_links( array( 'base' => str_replace( '%', '%%', $url ) . '&wbwym_page=%#%', 'format' => '', 'add_args' => false, 'add_fragment' => '#wbwym-results', 'current' => $page, 'total' => $pages, 'prev_text' => __( 'Previous', 'wbw-year-make-model-selector' ), 'next_text' => __( 'Next', 'wbw-year-make-model-selector' ) ) ) ) . '</nav>';
		}
		$note = (string) WBWYM_Kit::opt( 'fit_note' );
		return $out . ( '' !== $note ? '<p class="wbwym-note">' . esc_html( $note ) . '</p>' : '' );
	}

	/* ------------------------------------------------------------ the WooCommerce shop page */

	private static function on_shop() {
		return 'product' === self::kind() && WBWYM_Fitment::complete( WBWYM_Fitment::chosen() );
	}

	public static function shop_query( $q ) {
		if ( self::on_shop() ) {
			$ids = array_keys( self::found( WBWYM_Fitment::chosen() ) );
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
		$keys = array( 'wbwym_page' );
		foreach ( WBWYM_Fitment::PARTS as $part ) {
			$keys[] = 'wbwym_' . $part;
		}
		$note = (string) WBWYM_Kit::opt( 'fit_note' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here.
		echo WBWYM_Kit::open( 'wbwym-shop' ) . '<p>' . esc_html__( 'Products listed for your vehicle:', 'wbw-year-make-model-selector' ) . ' <strong>' . esc_html( WBWYM_Fitment::label( WBWYM_Fitment::chosen() ) ) . '</strong> – <a href="' . esc_url( remove_query_arg( $keys ) ) . '">' . esc_html__( 'Show all products', 'wbw-year-make-model-selector' ) . '</a></p>' . ( '' !== $note ? '<p class="wbwym-help">' . esc_html( $note ) . '</p>' : '' ) . WBWYM_Kit::close();
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		$out = self::show( array( 'results' => 'here' ) );
		return $out ? $out : WBWYM_Kit::hint( __( 'Add a compatibility record first.', 'wbw-year-make-model-selector' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Choose what your products are', 'wbw-year-make-model-selector' ), __( 'On the General tab. With WooCommerce, its products are used automatically.', 'wbw-year-make-model-selector' ) ),
			array( __( 'Add compatibility records', 'wbw-year-make-model-selector' ), __( 'Open a product and add vehicles in the “Vehicle compatibility” box, one on each line. Or import a CSV file under Import / Export; the column “item” takes the name, SKU or number of the product.', 'wbw-year-make-model-selector' ) ),
			array( __( 'Add other vehicles', 'wbw-year-make-model-selector' ), __( 'Under Vehicles you can add vehicles without products, so that customers can choose them too.', 'wbw-year-make-model-selector' ) ),
			array( __( 'Show the selector', 'wbw-year-make-model-selector' ), __( 'Add the “WBW Year Make Model Selector” block or the shortcode to a page.', 'wbw-year-make-model-selector' ) ),
			array( __( 'Check a product page', 'wbw-year-make-model-selector' ), __( 'Products with records show “Does it fit my vehicle?”. The chosen vehicle is remembered in the browser of the customer.', 'wbw-year-make-model-selector' ) ),
		);
	}
}
