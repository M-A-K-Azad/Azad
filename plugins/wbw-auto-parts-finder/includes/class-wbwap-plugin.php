<?php
/**
 * The parts catalogue: parts, search by number or vehicle, part pages and inquiries.
 *
 * @package WBWAP
 */

defined( 'ABSPATH' ) || exit;

class WBWAP_Plugin {

	const PART    = 'wbwap_part';
	const INQUIRY = 'wbwap_inquiry';

	/** Parts for the chosen vehicle, while the list is made. */
	private static $only = null;

	public static function menu() {
		return __( 'Parts Finder', 'wbw-auto-parts-finder' );
	}

	public static function icon() {
		return 'dashicons-search';
	}

	public static function about() {
		return __( 'Your parts, a catalogue that customers can search, and their inquiries.', 'wbw-auto-parts-finder' );
	}

	public static function colours() {
		return array( '#4d7c0f', __( 'Parts Green', 'wbw-auto-parts-finder' ) );
	}

	public static function init() {
		if ( WBWAP_Kit::opt( 'fit_box' ) ) {
			add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'product_box' ), 26 );
		}
	}

	public static function fitment() {
		return array( 'items' => array( self::PART ), 'numbers' => array( 'oem', 'number' ) );
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$types = array(
			self::PART => array(
				'one'     => __( 'Part', 'wbw-auto-parts-finder' ),
				'many'    => __( 'Parts', 'wbw-auto-parts-finder' ),
				'title'   => array( 'name' ),
				'public'  => true,
				'base'    => WBWAP_Kit::raw( 'base', 'parts' ),
				'editor'  => true,
				'picture' => true,
				'gallery' => true,
				'csv'     => 'both',
				'fields'  => array(
					'name'         => array( 'type' => 'text', 'label' => __( 'Part name', 'wbw-auto-parts-finder' ), 'required' => true, 'max' => 150 ),
					'category'     => array( 'type' => 'text', 'label' => __( 'Category', 'wbw-auto-parts-finder' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true, 'help' => __( 'For example: Brakes.', 'wbw-auto-parts-finder' ) ),
					'brand'        => array( 'type' => 'text', 'label' => __( 'Brand', 'wbw-auto-parts-finder' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true ),
					'manufacturer' => array( 'type' => 'text', 'label' => __( 'Manufacturer', 'wbw-auto-parts-finder' ), 'max' => 100, 'suggest' => true ),
					'oem'          => array( 'type' => 'text', 'label' => __( 'OEM part number', 'wbw-auto-parts-finder' ), 'max' => 60, 'column' => true, 'help' => __( 'The number of the vehicle maker.', 'wbw-auto-parts-finder' ) ),
					'number'       => array( 'type' => 'text', 'label' => __( 'Aftermarket part number', 'wbw-auto-parts-finder' ), 'max' => 60, 'column' => true, 'help' => __( 'The number of the brand.', 'wbw-auto-parts-finder' ) ),
					'price'        => array( 'type' => 'money', 'label' => __( 'Price', 'wbw-auto-parts-finder' ), 'column' => true, 'help' => __( 'Empty: “Price on request”.', 'wbw-auto-parts-finder' ) ),
					'stock'        => array( 'type' => 'choice', 'label' => __( 'Availability', 'wbw-auto-parts-finder' ), 'filter' => true, 'options' => array( 'yes' => __( 'In stock', 'wbw-auto-parts-finder' ), 'order' => __( 'On order', 'wbw-auto-parts-finder' ), 'no' => __( 'Out of stock', 'wbw-auto-parts-finder' ) ) ),
					'product'      => array( 'type' => 'text', 'label' => __( 'WooCommerce product', 'wbw-auto-parts-finder' ), 'wide' => true, 'resolve' => array( __CLASS__, 'find_product' ), 'say' => array( __CLASS__, 'product_name' ), 'help' => __( 'Optional: its SKU, name or number (#). Customers can then buy the part, and the price of the product is shown.', 'wbw-auto-parts-finder' ) ),
				),
			),
		) + WBWAP_Fitment::types() + array(
			self::INQUIRY => array(
				'one'    => __( 'Inquiry', 'wbw-auto-parts-finder' ),
				'many'   => __( 'Inquiries', 'wbw-auto-parts-finder' ),
				'title'  => array( 'name', 'part' ),
				'glue'   => ' – ',
				'add'    => false,
				'csv'    => 'export',
				'fields' => array(
					'status'   => array( 'type' => 'choice', 'label' => __( 'Status', 'wbw-auto-parts-finder' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'options' => array( 'new' => __( 'New', 'wbw-auto-parts-finder' ), 'answered' => __( 'Answered', 'wbw-auto-parts-finder' ), 'done' => __( 'Done', 'wbw-auto-parts-finder' ) ) ),
					'part'     => array( 'type' => 'post', 'post_type' => self::PART, 'label' => __( 'Part', 'wbw-auto-parts-finder' ), 'filter' => true ),
					'quantity' => array( 'type' => 'whole', 'label' => __( 'Quantity', 'wbw-auto-parts-finder' ), 'column' => true ),
					'car'      => array( 'type' => 'text', 'label' => __( 'Vehicle', 'wbw-auto-parts-finder' ), 'column' => true ),
					'name'     => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-auto-parts-finder' ), 'required' => true ),
					'email'    => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-auto-parts-finder' ), 'column' => true ),
					'phone'    => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-auto-parts-finder' ), 'column' => true ),
					'message'  => array( 'type' => 'area', 'label' => __( 'Message', 'wbw-auto-parts-finder' ) ),
					'note'     => array( 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-auto-parts-finder' ), 'help' => __( 'The customer does not see them.', 'wbw-auto-parts-finder' ) ),
				),
			),
		);
		return $types;
	}

	public static function saved( $id, $type, $v ) {
		return isset( $v['year_to'] ) && '' !== $v['year_to'] && (int) $v['year_to'] < (int) $v['year_from'] ? __( '“Year to” is before “Year from”, so both years were swapped for customers.', 'wbw-auto-parts-finder' ) : '';
	}

	/* ------------------------------------------------------------ WooCommerce */

	public static function find_product( $v ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return new WP_Error( 'wbwap', __( 'WooCommerce is not active on this website.', 'wbw-auto-parts-finder' ) );
		}
		if ( preg_match( '/#(\d+)\)?$/D', $v, $m ) && 'product' === get_post_type( (int) $m[1] ) ) {
			return $m[1];
		}
		$id = (int) wc_get_product_id_by_sku( $v );
		if ( 'product' === get_post_type( $id ) ) {
			return (string) $id;
		}
		$ids = get_posts( array( 'post_type' => 'product', 'post_status' => array( 'publish', 'draft', 'private' ), 'title' => $v, 'numberposts' => 2, 'fields' => 'ids' ) );
		if ( 1 === count( $ids ) ) {
			return (string) $ids[0];
		}
		/* translators: %s: what was typed */
		return new WP_Error( 'wbwap', sprintf( $ids ? __( 'More than one product is called “%s”. Use its SKU.', 'wbw-auto-parts-finder' ) : __( 'No product matches “%s”.', 'wbw-auto-parts-finder' ), $v ) );
	}

	public static function product_name( $id ) {
		return ctype_digit( (string) $id ) ? ( 'product' === get_post_type( (int) $id ) ? WBWAP_Kit::name( (int) $id ) . ' (#' . (int) $id . ')' : '' ) : (string) $id;
	}

	/** The published product of a part, or null. */
	private static function product( $id ) {
		$p = (int) WBWAP_Records::get( $id, 'product' );
		$p = $p && function_exists( 'wc_get_product' ) && 'publish' === get_post_status( $p ) ? wc_get_product( $p ) : null;
		return $p && $p->is_visible() ? $p : null;
	}

	/** On the product page: the vehicle question of its part. */
	public static function product_box() {
		$parts = get_posts( array( 'post_type' => self::PART, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wbwap_product', 'meta_value' => (string) get_the_ID() ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $parts && WBWAP_Fitment::has_records( $parts[0] ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
			echo WBWAP_Kit::open( 'wbwap-fitbox' ) . WBWAP_Fitment::item_box( $parts[0] ) . WBWAP_Kit::close();
		}
	}

	/* ------------------------------------------------------------ settings */

	private static function filters() {
		return array(
			'category' => __( 'Category', 'wbw-auto-parts-finder' ),
			'brand'    => __( 'Brand', 'wbw-auto-parts-finder' ),
			'stock'    => __( 'Availability', 'wbw-auto-parts-finder' ),
			'price'    => __( 'Price', 'wbw-auto-parts-finder' ),
		);
	}

	private static function sorts() {
		return array(
			'name'       => __( 'Name', 'wbw-auto-parts-finder' ),
			'newest'     => __( 'Newest first', 'wbw-auto-parts-finder' ),
			'price_asc'  => __( 'Price: low to high', 'wbw-auto-parts-finder' ),
			'price_desc' => __( 'Price: high to low', 'wbw-auto-parts-finder' ),
		);
	}

	public static function settings() {
		return array(
			'list'    => array(
				'label'  => __( 'Catalogue', 'wbw-auto-parts-finder' ),
				'fields' => WBWAP_Browse::setting_fields( self::filters(), self::sorts(), __( 'Find a part', 'wbw-auto-parts-finder' ) ) + array(
					'vehicle' => array( 'type' => 'check', 'label' => __( 'Vehicle', 'wbw-auto-parts-finder' ), 'text' => __( 'Let customers search by vehicle', 'wbw-auto-parts-finder' ), 'default' => 1 ),
				),
			),
			'part'    => array(
				'label'  => __( 'Parts', 'wbw-auto-parts-finder' ),
				'fields' => WBWAP_Kit::currency_fields( '2' ) + array(
					'base'  => array( 'type' => 'text', 'label' => __( 'Address of part pages', 'wbw-auto-parts-finder' ), 'default' => 'parts', 'max' => 60, 'help' => __( 'The word before the name of the part in the address. Change it before you share links: old addresses stop working.', 'wbw-auto-parts-finder' ) ),
					'page'  => array( 'type' => 'page', 'label' => __( 'Page with your catalogue', 'wbw-auto-parts-finder' ), 'help' => __( 'Each part page then gets a link back to all parts.', 'wbw-auto-parts-finder' ) ),
					'table' => array( 'type' => 'check', 'label' => __( 'Vehicle table', 'wbw-auto-parts-finder' ), 'text' => __( 'List the vehicles of the records on every part page', 'wbw-auto-parts-finder' ), 'default' => 1 ),
				) + WBWAP_Fitment::setting_fields(),
			),
			'inquiry' => array(
				'label'  => __( 'Inquiry form', 'wbw-auto-parts-finder' ),
				'fields' => array(
					'form' => array( 'type' => 'check', 'label' => __( 'Form', 'wbw-auto-parts-finder' ), 'text' => __( 'Show an inquiry form on every part page', 'wbw-auto-parts-finder' ), 'default' => 1 ),
				) + WBWAP_Kit::mail_fields( __( 'Thank you. We received your question and will answer soon.', 'wbw-auto-parts-finder' ) ),
			),
		);
	}

	public static function check_settings( $out, $now ) {
		$base        = sanitize_title( $out['base'] );
		$out['base'] = $base ? $base : $now['base'];
		return $out;
	}

	/* ------------------------------------------------------------ the catalogue */

	public static function shortcodes() {
		$show = array( 'yes' => __( 'Yes', 'wbw-auto-parts-finder' ), 'no' => __( 'No', 'wbw-auto-parts-finder' ) );
		return array(
			'wbw_auto_parts_finder' => array(
				'title'    => __( 'WBW Auto Parts Finder', 'wbw-auto-parts-finder' ),
				'about'    => __( 'Your parts with search by number, vehicle, brand and category.', 'wbw-auto-parts-finder' ),
				'icon'     => 'search',
				'call'     => array( __CLASS__, 'finder' ),
				'examples' => array( '[wbw_auto_parts_finder category="Brakes"]', '[wbw_auto_parts_finder search="no" per_page="4" columns="4"]' ),
				'atts'     => array(
					'title'    => array( __( 'Title', 'wbw-auto-parts-finder' ), __( 'Type none to hide it.', 'wbw-auto-parts-finder' ) ),
					'category' => array( __( 'Only this category', 'wbw-auto-parts-finder' ), '' ),
					'brand'    => array( __( 'Only this brand', 'wbw-auto-parts-finder' ), '' ),
					'search'   => array( __( 'Search and filters', 'wbw-auto-parts-finder' ), '', $show ),
					'sort'     => array( __( 'Order', 'wbw-auto-parts-finder' ), '', self::sorts() ),
					'view'     => array( __( 'View', 'wbw-auto-parts-finder' ), '', array( 'grid' => __( 'Grid', 'wbw-auto-parts-finder' ), 'list' => __( 'List', 'wbw-auto-parts-finder' ) ) ),
					'per_page' => array( __( 'Parts per page', 'wbw-auto-parts-finder' ), __( '1 to 100', 'wbw-auto-parts-finder' ) ),
					'columns'  => array( __( 'Columns', 'wbw-auto-parts-finder' ), '', array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' ) ),
				),
			),
		);
	}

	/** The chosen vehicle when customers may search by vehicle, or null. */
	private static function car() {
		$v = WBWAP_Kit::opt( 'vehicle' ) ? WBWAP_Fitment::chosen() : array( 'model' => '' );
		return WBWAP_Fitment::complete( $v ) ? $v : null;
	}

	/** The part's price: of its product when it has one. */
	private static function price( $id ) {
		$w = self::product( $id );
		if ( $w && $w->get_price_html() ) {
			return '<p class="wbwap-price">' . wp_kses_post( $w->get_price_html() ) . '</p>';
		}
		$p = WBWAP_Records::get( $id, 'price' );
		return '<p class="wbwap-price">' . esc_html( '' === $p ? __( 'Price on request', 'wbw-auto-parts-finder' ) : WBWAP_Kit::money( $p ) ) . '</p>';
	}

	public static function browse() {
		$b   = array(
			'type'    => self::PART,
			'choices' => array( 'category', 'brand', 'stock' ),
			'ranges'  => array( 'price' ),
			'fixed'   => array( 'category', 'brand' ),
			'sorts'   => self::sorts(),
			'search'  => __( 'Part name, OEM number or part number', 'wbw-auto-parts-finder' ),
			'exact'   => static function ( $s ) {
				return WBWAP_Fitment::by_number( $s, array( 'publish' ) );
			},
			'noun'    => static function ( $n ) {
				/* translators: %s: number of parts */
				return sprintf( _n( '%s part', '%s parts', $n, 'wbw-auto-parts-finder' ), number_format_i18n( $n ) );
			},
			'card'    => array( __CLASS__, 'card' ),
		);
		if ( null !== self::$only ) {
			$b['only'] = self::$only;
		}
		$all = array_fill_keys( WBWAP_Fitment::PARTS, '' );
		if ( WBWAP_Kit::opt( 'vehicle' ) && WBWAP_Fitment::lists( $all )['lists']['year'] ) {
			$now       = WBWAP_Fitment::chosen();
			$b['form'] = '<fieldset class="wbwap-wide wbwap-by"><legend>' . esc_html__( 'Your vehicle', 'wbw-auto-parts-finder' ) . '</legend>' . WBWAP_Fitment::selects( $now ) . '</fieldset>';
			if ( WBWAP_Fitment::complete( $now ) ) {
				$b['keep'] = WBWAP_Fitment::keep( $now );
			} elseif ( '' !== $now['year'] ) {
				$b['form'] .= '<p class="wbwap-wide wbwap-say">' . esc_html__( 'Choose make and model too, then search again. Until then, all vehicles are shown.', 'wbw-auto-parts-finder' ) . '</p>';
			}
		}
		return $b;
	}

	public static function finder( $atts ) {
		$atts  = array_map( 'strval', (array) $atts );
		$title = WBWAP_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWAP_Kit::opt( 'title' ) );
		$car   = self::car();
		$show  = WBWAP_Kit::yes( isset( $atts['search'] ) ? $atts['search'] : '', WBWAP_Kit::opt( 'search' ) );
		if ( ! $car || ! $show ) {
			return WBWAP_Browse::render( $atts, $title );
		}
		self::$only = array_keys( WBWAP_Fitment::matching( $car ) );
		$out        = WBWAP_Browse::render( $atts, $title );
		self::$only = null;
		return $out;
	}

	public static function card( $id, $level ) {
		$car   = null === self::$only ? null : self::car();
		$badge = 'no' === WBWAP_Records::get( $id, 'stock' ) ? WBWAP_Kit::badge( WBWAP_Records::show( $id, 'stock' ), 'bad' ) : '';
		return WBWAP_Single::card_picture( $id, $badge ) . '<div class="wbwap-text"><h' . $level . '><a href="' . esc_url( self::link( $id ) ) . '">' . esc_html( WBWAP_Kit::name( $id ) ) . '</a></h' . $level . '>' . ( $car ? '<p>' . WBWAP_Fitment::badge( WBWAP_Fitment::check( $id, $car )['state'] ) . '</p>' : '' ) . self::price( $id ) . WBWAP_Kit::facts( WBWAP_Records::rows( $id, array( 'brand', 'oem', 'number' ) ) ) . '</div>';
	}

	/** The part page keeps the chosen vehicle. */
	private static function link( $id ) {
		$car = null === self::$only ? null : self::car();
		return $car ? add_query_arg( array_map( 'rawurlencode', WBWAP_Fitment::keep( $car ) ), get_permalink( $id ) ) : get_permalink( $id );
	}

	/* ------------------------------------------------------------ one part */

	public static function single( $id, $content ) {
		$w    = self::product( $id );
		$rec  = WBWAP_Fitment::has_records( $id );
		$tone = array( 'yes' => 'good', 'order' => 'warn', 'no' => 'bad' );
		$now  = WBWAP_Records::get( $id, 'stock' );
		$out  = WBWAP_Kit::open( 'wbwap-one' ) . WBWAP_Single::back_link( (int) WBWAP_Kit::opt( 'page' ), __( 'All parts', 'wbw-auto-parts-finder' ) );
		$out .= WBWAP_Single::gallery( $id ) . '<div class="wbwap-head">' . self::price( $id ) . ( $now ? '<p>' . WBWAP_Kit::badge( WBWAP_Records::show( $id, 'stock' ), $tone[ $now ] ) . '</p>' : '' ) . ( $w ? '<p><a class="wbwap-btn" href="' . esc_url( $w->get_permalink() ) . '">' . esc_html__( 'Buy in the shop', 'wbw-auto-parts-finder' ) . '</a></p>' : '' ) . '</div>';
		$out .= WBWAP_Kit::close() . ( '' !== trim( $content ) ? $content : '' ) . WBWAP_Kit::open( 'wbwap-one' );
		$out .= WBWAP_Single::specs( WBWAP_Records::rows( $id, array( 'oem', 'number', 'brand', 'manufacturer', 'category' ) ), __( 'Details', 'wbw-auto-parts-finder' ) );
		if ( $rec ) {
			$out .= WBWAP_Fitment::item_box( $id ) . ( WBWAP_Kit::opt( 'table' ) ? WBWAP_Fitment::item_table( $id ) : '' );
		} else {
			$out .= '<p class="wbwap-say is-warn">' . esc_html__( 'There are no compatibility records for this part yet. Please ask us whether it fits your vehicle.', 'wbw-auto-parts-finder' ) . '</p>';
		}
		if ( WBWAP_Kit::opt( 'form' ) ) {
			$car  = WBWAP_Fitment::chosen();
			$out .= '<section class="wbwap-panel" id="wbwap-ask"><h2>' . esc_html__( 'Ask about this part', 'wbw-auto-parts-finder' ) . '</h2>' . WBWAP_Forms::render( 'inquiry', WBWAP_Fitment::complete( $car ) ? array( 'car' => WBWAP_Fitment::label( $car ) ) : array(), array( 'part' => $id ), array( 'more' => WBWAP_Kit::whatsapp( WBWAP_Kit::name( $id ) . ' ' . get_permalink( $id ) ) ) ) . '</section>';
		}
		return $out . WBWAP_Kit::close();
	}

	/* ------------------------------------------------------------ inquiries */

	public static function forms() {
		return array(
			'inquiry' => array(
				'button' => __( 'Send question', 'wbw-auto-parts-finder' ),
				'fields' => WBWAP_Forms::person() + array(
					'quantity' => array( 'type' => 'whole', 'label' => __( 'Quantity', 'wbw-auto-parts-finder' ), 'min' => 1, 'max' => 10000, 'default' => 1 ),
					'car'      => array( 'type' => 'text', 'label' => __( 'Your vehicle', 'wbw-auto-parts-finder' ), 'max' => 200, 'wide' => true, 'help' => __( 'Year, make, model and engine.', 'wbw-auto-parts-finder' ) ),
					'message'  => array( 'type' => 'area', 'label' => __( 'Your question', 'wbw-auto-parts-finder' ), 'required' => true, 'max' => 3000 ),
				),
				'call'   => array( __CLASS__, 'inquire' ),
			),
		);
	}

	public static function inquire( $v, $raw ) {
		$id = isset( $raw['part'] ) && is_scalar( $raw['part'] ) ? absint( $raw['part'] ) : 0;
		if ( self::PART !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || ! WBWAP_Kit::opt( 'form' ) ) {
			return new WP_Error( 'wbwap', __( 'This part is not available any more.', 'wbw-auto-parts-finder' ) );
		}
		$entry = WBWAP_Records::add( self::INQUIRY, array( 'status' => 'new', 'part' => (string) $id ) + $v );
		if ( is_wp_error( $entry ) ) {
			return new WP_Error( 'wbwap', __( 'Your question could not be saved. Please call us.', 'wbw-auto-parts-finder' ) );
		}
		$rows = WBWAP_Records::rows( $id, array( 'oem', 'number' ) ) + WBWAP_Records::rows( $entry, array(), array( 'status', 'note' ) );
		$name = WBWAP_Kit::name( $id );
		/* translators: %s: name of the part */
		WBWAP_Forms::announce( $entry, sprintf( __( 'Question about %s', 'wbw-auto-parts-finder' ), $name ), $rows, $v['email'], sprintf( __( 'Your question about %s', 'wbw-auto-parts-finder' ), $name ), WBWAP_Kit::opt( 'thanks' ) );
		return array( 'message' => WBWAP_Kit::opt( 'thanks' ) );
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::finder( array( 'per_page' => '2', 'columns' => '2' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set your currency', 'wbw-auto-parts-finder' ), __( 'On the Parts tab.', 'wbw-auto-parts-finder' ) ),
			array( __( 'Add parts', 'wbw-auto-parts-finder' ), __( 'Parts Finder → Add: Part, with a picture, brand and part numbers. Or fill in the CSV template under Import / Export.', 'wbw-auto-parts-finder' ) ),
			array( __( 'Add compatible vehicles', 'wbw-auto-parts-finder' ), __( 'Open a part and add vehicles in the “Vehicle compatibility” box, one on each line. Or import them as CSV; the column “item” takes the name or number of the part.', 'wbw-auto-parts-finder' ) ),
			array( __( 'Show the catalogue', 'wbw-auto-parts-finder' ), __( 'Add the “WBW Auto Parts Finder” block or the shortcode to a page, then choose that page on the Parts tab.', 'wbw-auto-parts-finder' ) ),
			array( __( 'Sell with WooCommerce', 'wbw-auto-parts-finder' ), __( 'Optional: enter the SKU of a product in the part. The part page then shows its price and a link to buy it.', 'wbw-auto-parts-finder' ) ),
			array( __( 'Answer inquiries', 'wbw-auto-parts-finder' ), __( 'Questions arrive by e-mail and under Parts Finder → Inquiries.', 'wbw-auto-parts-finder' ) ),
		);
	}
}
