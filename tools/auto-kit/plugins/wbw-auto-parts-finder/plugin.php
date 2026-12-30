<?php
/**
 * The parts catalogue: parts, search by number or vehicle, part pages and inquiries.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const PART    = 'wbwqq_part';
	const INQUIRY = 'wbwqq_inquiry';

	/** Parts for the chosen vehicle, while the list is made. */
	private static $only = null;

	public static function menu() {
		return __( 'Parts Finder', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-search';
	}

	public static function about() {
		return __( 'Your parts, a catalogue that customers can search, and their inquiries.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#4d7c0f', __( 'Parts Green', 'wbw-qq-slug' ) );
	}

	public static function init() {
		if ( WBWQQ_Kit::opt( 'fit_box' ) ) {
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
				'one'     => __( 'Part', 'wbw-qq-slug' ),
				'many'    => __( 'Parts', 'wbw-qq-slug' ),
				'title'   => array( 'name' ),
				'public'  => true,
				'base'    => WBWQQ_Kit::raw( 'base', 'parts' ),
				'editor'  => true,
				'picture' => true,
				'gallery' => true,
				'csv'     => 'both',
				'fields'  => array(
					'name'         => array( 'type' => 'text', 'label' => __( 'Part name', 'wbw-qq-slug' ), 'required' => true, 'max' => 150 ),
					'category'     => array( 'type' => 'text', 'label' => __( 'Category', 'wbw-qq-slug' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true, 'help' => __( 'For example: Brakes.', 'wbw-qq-slug' ) ),
					'brand'        => array( 'type' => 'text', 'label' => __( 'Brand', 'wbw-qq-slug' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true ),
					'manufacturer' => array( 'type' => 'text', 'label' => __( 'Manufacturer', 'wbw-qq-slug' ), 'max' => 100, 'suggest' => true ),
					'oem'          => array( 'type' => 'text', 'label' => __( 'OEM part number', 'wbw-qq-slug' ), 'max' => 60, 'column' => true, 'help' => __( 'The number of the vehicle maker.', 'wbw-qq-slug' ) ),
					'number'       => array( 'type' => 'text', 'label' => __( 'Aftermarket part number', 'wbw-qq-slug' ), 'max' => 60, 'column' => true, 'help' => __( 'The number of the brand.', 'wbw-qq-slug' ) ),
					'price'        => array( 'type' => 'money', 'label' => __( 'Price', 'wbw-qq-slug' ), 'column' => true, 'help' => __( 'Empty: “Price on request”.', 'wbw-qq-slug' ) ),
					'stock'        => array( 'type' => 'choice', 'label' => __( 'Availability', 'wbw-qq-slug' ), 'filter' => true, 'options' => array( 'yes' => __( 'In stock', 'wbw-qq-slug' ), 'order' => __( 'On order', 'wbw-qq-slug' ), 'no' => __( 'Out of stock', 'wbw-qq-slug' ) ) ),
					'product'      => array( 'type' => 'text', 'label' => __( 'WooCommerce product', 'wbw-qq-slug' ), 'wide' => true, 'resolve' => array( __CLASS__, 'find_product' ), 'say' => array( __CLASS__, 'product_name' ), 'help' => __( 'Optional: its SKU, name or number (#). Customers can then buy the part, and the price of the product is shown.', 'wbw-qq-slug' ) ),
				),
			),
		) + WBWQQ_Fitment::types() + array(
			self::INQUIRY => array(
				'one'    => __( 'Inquiry', 'wbw-qq-slug' ),
				'many'   => __( 'Inquiries', 'wbw-qq-slug' ),
				'title'  => array( 'name', 'part' ),
				'glue'   => ' – ',
				'add'    => false,
				'csv'    => 'export',
				'fields' => array(
					'status'   => array( 'type' => 'choice', 'label' => __( 'Status', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'options' => array( 'new' => __( 'New', 'wbw-qq-slug' ), 'answered' => __( 'Answered', 'wbw-qq-slug' ), 'done' => __( 'Done', 'wbw-qq-slug' ) ) ),
					'part'     => array( 'type' => 'post', 'post_type' => self::PART, 'label' => __( 'Part', 'wbw-qq-slug' ), 'filter' => true ),
					'quantity' => array( 'type' => 'whole', 'label' => __( 'Quantity', 'wbw-qq-slug' ), 'column' => true ),
					'car'      => array( 'type' => 'text', 'label' => __( 'Vehicle', 'wbw-qq-slug' ), 'column' => true ),
					'name'     => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true ),
					'email'    => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ), 'column' => true ),
					'phone'    => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'column' => true ),
					'message'  => array( 'type' => 'area', 'label' => __( 'Message', 'wbw-qq-slug' ) ),
					'note'     => array( 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-qq-slug' ), 'help' => __( 'The customer does not see them.', 'wbw-qq-slug' ) ),
				),
			),
		);
		return $types;
	}

	public static function saved( $id, $type, $v ) {
		return isset( $v['year_to'] ) && '' !== $v['year_to'] && (int) $v['year_to'] < (int) $v['year_from'] ? __( '“Year to” is before “Year from”, so both years were swapped for customers.', 'wbw-qq-slug' ) : '';
	}

	/* ------------------------------------------------------------ WooCommerce */

	public static function find_product( $v ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return new WP_Error( 'wbwqq', __( 'WooCommerce is not active on this website.', 'wbw-qq-slug' ) );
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
		return new WP_Error( 'wbwqq', sprintf( $ids ? __( 'More than one product is called “%s”. Use its SKU.', 'wbw-qq-slug' ) : __( 'No product matches “%s”.', 'wbw-qq-slug' ), $v ) );
	}

	public static function product_name( $id ) {
		return ctype_digit( (string) $id ) ? ( 'product' === get_post_type( (int) $id ) ? WBWQQ_Kit::name( (int) $id ) . ' (#' . (int) $id . ')' : '' ) : (string) $id;
	}

	/** The published product of a part, or null. */
	private static function product( $id ) {
		$p = (int) WBWQQ_Records::get( $id, 'product' );
		$p = $p && function_exists( 'wc_get_product' ) && 'publish' === get_post_status( $p ) ? wc_get_product( $p ) : null;
		return $p && $p->is_visible() ? $p : null;
	}

	/** On the product page: the vehicle question of its part. */
	public static function product_box() {
		$parts = get_posts( array( 'post_type' => self::PART, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wbwqq_product', 'meta_value' => (string) get_the_ID() ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $parts && WBWQQ_Fitment::has_records( $parts[0] ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
			echo WBWQQ_Kit::open( 'wbwqq-fitbox' ) . WBWQQ_Fitment::item_box( $parts[0] ) . WBWQQ_Kit::close();
		}
	}

	/* ------------------------------------------------------------ settings */

	private static function filters() {
		return array(
			'category' => __( 'Category', 'wbw-qq-slug' ),
			'brand'    => __( 'Brand', 'wbw-qq-slug' ),
			'stock'    => __( 'Availability', 'wbw-qq-slug' ),
			'price'    => __( 'Price', 'wbw-qq-slug' ),
		);
	}

	private static function sorts() {
		return array(
			'name'       => __( 'Name', 'wbw-qq-slug' ),
			'newest'     => __( 'Newest first', 'wbw-qq-slug' ),
			'price_asc'  => __( 'Price: low to high', 'wbw-qq-slug' ),
			'price_desc' => __( 'Price: high to low', 'wbw-qq-slug' ),
		);
	}

	public static function settings() {
		return array(
			'list'    => array(
				'label'  => __( 'Catalogue', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Browse::setting_fields( self::filters(), self::sorts(), __( 'Find a part', 'wbw-qq-slug' ) ) + array(
					'vehicle' => array( 'type' => 'check', 'label' => __( 'Vehicle', 'wbw-qq-slug' ), 'text' => __( 'Let customers search by vehicle', 'wbw-qq-slug' ), 'default' => 1 ),
				),
			),
			'part'    => array(
				'label'  => __( 'Parts', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::currency_fields( '2' ) + array(
					'base'  => array( 'type' => 'text', 'label' => __( 'Address of part pages', 'wbw-qq-slug' ), 'default' => 'parts', 'max' => 60, 'help' => __( 'The word before the name of the part in the address. Change it before you share links: old addresses stop working.', 'wbw-qq-slug' ) ),
					'page'  => array( 'type' => 'page', 'label' => __( 'Page with your catalogue', 'wbw-qq-slug' ), 'help' => __( 'Each part page then gets a link back to all parts.', 'wbw-qq-slug' ) ),
					'table' => array( 'type' => 'check', 'label' => __( 'Vehicle table', 'wbw-qq-slug' ), 'text' => __( 'List the vehicles of the records on every part page', 'wbw-qq-slug' ), 'default' => 1 ),
				) + WBWQQ_Fitment::setting_fields(),
			),
			'inquiry' => array(
				'label'  => __( 'Inquiry form', 'wbw-qq-slug' ),
				'fields' => array(
					'form' => array( 'type' => 'check', 'label' => __( 'Form', 'wbw-qq-slug' ), 'text' => __( 'Show an inquiry form on every part page', 'wbw-qq-slug' ), 'default' => 1 ),
				) + WBWQQ_Kit::mail_fields( __( 'Thank you. We received your question and will answer soon.', 'wbw-qq-slug' ) ),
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
		$show = array( 'yes' => __( 'Yes', 'wbw-qq-slug' ), 'no' => __( 'No', 'wbw-qq-slug' ) );
		return array(
			'wbw_auto_parts_finder' => array(
				'title'    => __( 'WBW Auto Parts Finder', 'wbw-qq-slug' ),
				'about'    => __( 'Your parts with search by number, vehicle, brand and category.', 'wbw-qq-slug' ),
				'icon'     => 'search',
				'call'     => array( __CLASS__, 'finder' ),
				'examples' => array( '[wbw_auto_parts_finder category="Brakes"]', '[wbw_auto_parts_finder search="no" per_page="4" columns="4"]' ),
				'atts'     => array(
					'title'    => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'category' => array( __( 'Only this category', 'wbw-qq-slug' ), '' ),
					'brand'    => array( __( 'Only this brand', 'wbw-qq-slug' ), '' ),
					'search'   => array( __( 'Search and filters', 'wbw-qq-slug' ), '', $show ),
					'sort'     => array( __( 'Order', 'wbw-qq-slug' ), '', self::sorts() ),
					'view'     => array( __( 'View', 'wbw-qq-slug' ), '', array( 'grid' => __( 'Grid', 'wbw-qq-slug' ), 'list' => __( 'List', 'wbw-qq-slug' ) ) ),
					'per_page' => array( __( 'Parts per page', 'wbw-qq-slug' ), __( '1 to 100', 'wbw-qq-slug' ) ),
					'columns'  => array( __( 'Columns', 'wbw-qq-slug' ), '', array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' ) ),
				),
			),
		);
	}

	/** The chosen vehicle when customers may search by vehicle, or null. */
	private static function car() {
		$v = WBWQQ_Kit::opt( 'vehicle' ) ? WBWQQ_Fitment::chosen() : array( 'model' => '' );
		return WBWQQ_Fitment::complete( $v ) ? $v : null;
	}

	/** The part's price: of its product when it has one. */
	private static function price( $id ) {
		$w = self::product( $id );
		if ( $w && $w->get_price_html() ) {
			return '<p class="wbwqq-price">' . wp_kses_post( $w->get_price_html() ) . '</p>';
		}
		$p = WBWQQ_Records::get( $id, 'price' );
		return '<p class="wbwqq-price">' . esc_html( '' === $p ? __( 'Price on request', 'wbw-qq-slug' ) : WBWQQ_Kit::money( $p ) ) . '</p>';
	}

	public static function browse() {
		$b   = array(
			'type'    => self::PART,
			'choices' => array( 'category', 'brand', 'stock' ),
			'ranges'  => array( 'price' ),
			'fixed'   => array( 'category', 'brand' ),
			'sorts'   => self::sorts(),
			'search'  => __( 'Part name, OEM number or part number', 'wbw-qq-slug' ),
			'exact'   => static function ( $s ) {
				return WBWQQ_Fitment::by_number( $s, array( 'publish' ) );
			},
			'noun'    => static function ( $n ) {
				/* translators: %s: number of parts */
				return sprintf( _n( '%s part', '%s parts', $n, 'wbw-qq-slug' ), number_format_i18n( $n ) );
			},
			'card'    => array( __CLASS__, 'card' ),
		);
		if ( null !== self::$only ) {
			$b['only'] = self::$only;
		}
		$all = array_fill_keys( WBWQQ_Fitment::PARTS, '' );
		if ( WBWQQ_Kit::opt( 'vehicle' ) && WBWQQ_Fitment::lists( $all )['lists']['year'] ) {
			$now       = WBWQQ_Fitment::chosen();
			$b['form'] = '<fieldset class="wbwqq-wide wbwqq-by"><legend>' . esc_html__( 'Your vehicle', 'wbw-qq-slug' ) . '</legend>' . WBWQQ_Fitment::selects( $now ) . '</fieldset>';
			if ( WBWQQ_Fitment::complete( $now ) ) {
				$b['keep'] = WBWQQ_Fitment::keep( $now );
			} elseif ( '' !== $now['year'] ) {
				$b['form'] .= '<p class="wbwqq-wide wbwqq-say">' . esc_html__( 'Choose make and model too, then search again. Until then, all vehicles are shown.', 'wbw-qq-slug' ) . '</p>';
			}
		}
		return $b;
	}

	public static function finder( $atts ) {
		$atts  = array_map( 'strval', (array) $atts );
		$title = WBWQQ_Kit::title( isset( $atts['title'] ) ? $atts['title'] : '', WBWQQ_Kit::opt( 'title' ) );
		$car   = self::car();
		$show  = WBWQQ_Kit::yes( isset( $atts['search'] ) ? $atts['search'] : '', WBWQQ_Kit::opt( 'search' ) );
		if ( ! $car || ! $show ) {
			return WBWQQ_Browse::render( $atts, $title );
		}
		self::$only = array_keys( WBWQQ_Fitment::matching( $car ) );
		$out        = WBWQQ_Browse::render( $atts, $title );
		self::$only = null;
		return $out;
	}

	public static function card( $id, $level ) {
		$car   = null === self::$only ? null : self::car();
		$badge = 'no' === WBWQQ_Records::get( $id, 'stock' ) ? WBWQQ_Kit::badge( WBWQQ_Records::show( $id, 'stock' ), 'bad' ) : '';
		return WBWQQ_Single::card_picture( $id, $badge ) . '<div class="wbwqq-text"><h' . $level . '><a href="' . esc_url( self::link( $id ) ) . '">' . esc_html( WBWQQ_Kit::name( $id ) ) . '</a></h' . $level . '>' . ( $car ? '<p>' . WBWQQ_Fitment::badge( WBWQQ_Fitment::check( $id, $car )['state'] ) . '</p>' : '' ) . self::price( $id ) . WBWQQ_Kit::facts( WBWQQ_Records::rows( $id, array( 'brand', 'oem', 'number' ) ) ) . '</div>';
	}

	/** The part page keeps the chosen vehicle. */
	private static function link( $id ) {
		$car = null === self::$only ? null : self::car();
		return $car ? add_query_arg( array_map( 'rawurlencode', WBWQQ_Fitment::keep( $car ) ), get_permalink( $id ) ) : get_permalink( $id );
	}

	/* ------------------------------------------------------------ one part */

	public static function single( $id, $content ) {
		$w    = self::product( $id );
		$rec  = WBWQQ_Fitment::has_records( $id );
		$tone = array( 'yes' => 'good', 'order' => 'warn', 'no' => 'bad' );
		$now  = WBWQQ_Records::get( $id, 'stock' );
		$out  = WBWQQ_Kit::open( 'wbwqq-one' ) . WBWQQ_Single::back_link( (int) WBWQQ_Kit::opt( 'page' ), __( 'All parts', 'wbw-qq-slug' ) );
		$out .= WBWQQ_Single::gallery( $id ) . '<div class="wbwqq-head">' . self::price( $id ) . ( $now ? '<p>' . WBWQQ_Kit::badge( WBWQQ_Records::show( $id, 'stock' ), $tone[ $now ] ) . '</p>' : '' ) . ( $w ? '<p><a class="wbwqq-btn" href="' . esc_url( $w->get_permalink() ) . '">' . esc_html__( 'Buy in the shop', 'wbw-qq-slug' ) . '</a></p>' : '' ) . '</div>';
		$out .= WBWQQ_Kit::close() . ( '' !== trim( $content ) ? $content : '' ) . WBWQQ_Kit::open( 'wbwqq-one' );
		$out .= WBWQQ_Single::specs( WBWQQ_Records::rows( $id, array( 'oem', 'number', 'brand', 'manufacturer', 'category' ) ), __( 'Details', 'wbw-qq-slug' ) );
		if ( $rec ) {
			$out .= WBWQQ_Fitment::item_box( $id ) . ( WBWQQ_Kit::opt( 'table' ) ? WBWQQ_Fitment::item_table( $id ) : '' );
		} else {
			$out .= '<p class="wbwqq-say is-warn">' . esc_html__( 'There are no compatibility records for this part yet. Please ask us whether it fits your vehicle.', 'wbw-qq-slug' ) . '</p>';
		}
		if ( WBWQQ_Kit::opt( 'form' ) ) {
			$car  = WBWQQ_Fitment::chosen();
			$out .= '<section class="wbwqq-panel" id="wbwqq-ask"><h2>' . esc_html__( 'Ask about this part', 'wbw-qq-slug' ) . '</h2>' . WBWQQ_Forms::render( 'inquiry', WBWQQ_Fitment::complete( $car ) ? array( 'car' => WBWQQ_Fitment::label( $car ) ) : array(), array( 'part' => $id ), array( 'more' => WBWQQ_Kit::whatsapp( WBWQQ_Kit::name( $id ) . ' ' . get_permalink( $id ) ) ) ) . '</section>';
		}
		return $out . WBWQQ_Kit::close();
	}

	/* ------------------------------------------------------------ inquiries */

	public static function forms() {
		return array(
			'inquiry' => array(
				'button' => __( 'Send question', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Forms::person() + array(
					'quantity' => array( 'type' => 'whole', 'label' => __( 'Quantity', 'wbw-qq-slug' ), 'min' => 1, 'max' => 10000, 'default' => 1 ),
					'car'      => array( 'type' => 'text', 'label' => __( 'Your vehicle', 'wbw-qq-slug' ), 'max' => 200, 'wide' => true, 'help' => __( 'Year, make, model and engine.', 'wbw-qq-slug' ) ),
					'message'  => array( 'type' => 'area', 'label' => __( 'Your question', 'wbw-qq-slug' ), 'required' => true, 'max' => 3000 ),
				),
				'call'   => array( __CLASS__, 'inquire' ),
			),
		);
	}

	public static function inquire( $v, $raw ) {
		$id = isset( $raw['part'] ) && is_scalar( $raw['part'] ) ? absint( $raw['part'] ) : 0;
		if ( self::PART !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || ! WBWQQ_Kit::opt( 'form' ) ) {
			return new WP_Error( 'wbwqq', __( 'This part is not available any more.', 'wbw-qq-slug' ) );
		}
		$entry = WBWQQ_Records::add( self::INQUIRY, array( 'status' => 'new', 'part' => (string) $id ) + $v );
		if ( is_wp_error( $entry ) ) {
			return new WP_Error( 'wbwqq', __( 'Your question could not be saved. Please call us.', 'wbw-qq-slug' ) );
		}
		$rows = WBWQQ_Records::rows( $id, array( 'oem', 'number' ) ) + WBWQQ_Records::rows( $entry, array(), array( 'status', 'note' ) );
		$name = WBWQQ_Kit::name( $id );
		/* translators: %s: name of the part */
		WBWQQ_Forms::announce( $entry, sprintf( __( 'Question about %s', 'wbw-qq-slug' ), $name ), $rows, $v['email'], sprintf( __( 'Your question about %s', 'wbw-qq-slug' ), $name ), WBWQQ_Kit::opt( 'thanks' ) );
		return array( 'message' => WBWQQ_Kit::opt( 'thanks' ) );
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::finder( array( 'per_page' => '2', 'columns' => '2' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set your currency', 'wbw-qq-slug' ), __( 'On the Parts tab.', 'wbw-qq-slug' ) ),
			array( __( 'Add parts', 'wbw-qq-slug' ), __( 'Parts Finder → Add: Part, with a picture, brand and part numbers. Or fill in the CSV template under Import / Export.', 'wbw-qq-slug' ) ),
			array( __( 'Add compatible vehicles', 'wbw-qq-slug' ), __( 'Open a part and add vehicles in the “Vehicle compatibility” box, one on each line. Or import them as CSV; the column “item” takes the name or number of the part.', 'wbw-qq-slug' ) ),
			array( __( 'Show the catalogue', 'wbw-qq-slug' ), __( 'Add the “WBW Auto Parts Finder” block or the shortcode to a page, then choose that page on the Parts tab.', 'wbw-qq-slug' ) ),
			array( __( 'Sell with WooCommerce', 'wbw-qq-slug' ), __( 'Optional: enter the SKU of a product in the part. The part page then shows its price and a link to buy it.', 'wbw-qq-slug' ) ),
			array( __( 'Answer inquiries', 'wbw-qq-slug' ), __( 'Questions arrive by e-mail and under Parts Finder → Inquiries.', 'wbw-qq-slug' ) ),
		);
	}
}
