<?php
/**
 * Restaurant menu: dishes, sections, the menu on the page and the dish pages.
 *
 * @package WBWRM
 */

defined( 'ABSPATH' ) || exit;

class WBWRM_Plugin {

	const DISH    = 'wbwrm_dish';
	const SECTION = 'wbwrm_section';

	private static $count = 0;

	public static function menu() {
		return __( 'Restaurant Menu', 'wbw-restaurant-menu' );
	}

	public static function icon() {
		return 'dashicons-food';
	}

	public static function about() {
		return __( 'Your menus, sections and dishes, with allergens, dietary labels and filters.', 'wbw-restaurant-menu' );
	}

	/** Main colour and the name of its preset. */
	public static function colours() {
		return array( '#9f1239', __( 'Red Wine', 'wbw-restaurant-menu' ) );
	}

	public static function presets() {
		return array(
			__( 'Olive', 'wbw-restaurant-menu' )       => array( '#4d5d1e', '#fffdf5', '#1f2410' ),
			__( 'Espresso', 'wbw-restaurant-menu' )    => array( '#7c4a1e', '#fdf8f3', '#2b1a10' ),
			__( 'Ocean', 'wbw-restaurant-menu' )       => array( '#0e7490', '#ffffff', '#10202a' ),
			__( 'Candlelight', 'wbw-restaurant-menu' ) => array( '#f5b942', '#1c1917', '#f5f0e8' ),
		);
	}

	/** A plate with fork and knife, for a dish without a picture. */
	public static function drawing() {
		return '<svg class="wbwrm-car" viewBox="0 0 120 60" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><circle cx="60" cy="30" r="22"/><circle cx="60" cy="30" r="13"/><path d="M22 8v12a6 6 0 0 0 12 0V8M28 8v44M94 52V8c-6 3-8 10-8 20h8"/></g></svg>';
	}

	/* ------------------------------------------------------------ entries */

	public static function allergens() {
		return array(
			'gluten'    => __( 'Gluten', 'wbw-restaurant-menu' ),
			'crustacea' => __( 'Crustaceans', 'wbw-restaurant-menu' ),
			'egg'       => __( 'Eggs', 'wbw-restaurant-menu' ),
			'fish'      => __( 'Fish', 'wbw-restaurant-menu' ),
			'peanut'    => __( 'Peanuts', 'wbw-restaurant-menu' ),
			'soy'       => __( 'Soy', 'wbw-restaurant-menu' ),
			'milk'      => __( 'Milk', 'wbw-restaurant-menu' ),
			'nuts'      => __( 'Tree nuts', 'wbw-restaurant-menu' ),
			'celery'    => __( 'Celery', 'wbw-restaurant-menu' ),
			'mustard'   => __( 'Mustard', 'wbw-restaurant-menu' ),
			'sesame'    => __( 'Sesame', 'wbw-restaurant-menu' ),
			'sulphites' => __( 'Sulphites', 'wbw-restaurant-menu' ),
			'lupin'     => __( 'Lupin', 'wbw-restaurant-menu' ),
			'molluscs'  => __( 'Molluscs', 'wbw-restaurant-menu' ),
		);
	}

	public static function diets() {
		return array(
			'vegetarian' => __( 'Vegetarian', 'wbw-restaurant-menu' ),
			'vegan'      => __( 'Vegan', 'wbw-restaurant-menu' ),
			'halal'      => __( 'Halal', 'wbw-restaurant-menu' ),
			'kosher'     => __( 'Kosher', 'wbw-restaurant-menu' ),
			'nogluten'   => __( 'Gluten-free', 'wbw-restaurant-menu' ),
			'nomilk'     => __( 'Dairy-free', 'wbw-restaurant-menu' ),
			'nonuts'     => __( 'Nut-free', 'wbw-restaurant-menu' ),
			'lowcal'     => __( 'Low calorie', 'wbw-restaurant-menu' ),
		);
	}

	private static function labels() {
		return array(
			'new'     => __( 'New', 'wbw-restaurant-menu' ),
			'popular' => __( 'Popular', 'wbw-restaurant-menu' ),
			'chef'    => __( 'Chef’s choice', 'wbw-restaurant-menu' ),
		);
	}

	private static function days() {
		return array(
			'1' => __( 'Monday', 'wbw-restaurant-menu' ),
			'2' => __( 'Tuesday', 'wbw-restaurant-menu' ),
			'3' => __( 'Wednesday', 'wbw-restaurant-menu' ),
			'4' => __( 'Thursday', 'wbw-restaurant-menu' ),
			'5' => __( 'Friday', 'wbw-restaurant-menu' ),
			'6' => __( 'Saturday', 'wbw-restaurant-menu' ),
			'7' => __( 'Sunday', 'wbw-restaurant-menu' ),
		);
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$order = array( 'type' => 'whole', 'label' => __( 'Place in the order', 'wbw-restaurant-menu' ), 'max' => 9999, 'column' => true, 'help' => __( '1 comes first. Empty comes last, by name.', 'wbw-restaurant-menu' ) );
		$types = array(
			self::DISH    => array(
				'one'     => __( 'Dish', 'wbw-restaurant-menu' ),
				'many'    => __( 'Dishes', 'wbw-restaurant-menu' ),
				'public'  => true,
				'base'    => 'base',
				'title'   => array( 'name' ),
				'picture' => true,
				'csv'     => 'both',
				'intro'   => __( 'A name and a section are needed. Empty fields are not shown to visitors.', 'wbw-restaurant-menu' ),
				'groups'  => array(
					'dish'  => __( 'Dish or drink', 'wbw-restaurant-menu' ),
					'price' => __( 'Price', 'wbw-restaurant-menu' ),
					'food'  => __( 'What is in it', 'wbw-restaurant-menu' ),
				),
				'fields'  => array(
					'name'        => array( 'group' => 'dish', 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-menu' ), 'required' => true, 'max' => 120 ),
					'section'     => array( 'group' => 'dish', 'type' => 'post', 'post_type' => self::SECTION, 'label' => __( 'Section', 'wbw-restaurant-menu' ), 'required' => true, 'column' => true, 'filter' => true, 'help' => __( 'Make sections under Restaurant Menu → Sections.', 'wbw-restaurant-menu' ) ),
					'status'      => array( 'group' => 'dish', 'type' => 'choice', 'label' => __( 'Availability', 'wbw-restaurant-menu' ), 'empty' => false, 'default' => 'available', 'column' => true, 'filter' => true, 'options' => array( 'available' => __( 'Available', 'wbw-restaurant-menu' ), 'sold' => __( 'Sold out', 'wbw-restaurant-menu' ), 'hidden' => __( 'Not on the menu now', 'wbw-restaurant-menu' ) ) ),
					'label'       => array( 'group' => 'dish', 'type' => 'choice', 'label' => __( 'Label', 'wbw-restaurant-menu' ), 'empty' => __( 'None', 'wbw-restaurant-menu' ), 'filter' => true, 'options' => self::labels() ),
					'position'    => array( 'group' => 'dish' ) + $order,
					'about'       => array( 'group' => 'dish', 'type' => 'area', 'label' => __( 'Description', 'wbw-restaurant-menu' ), 'max' => 600, 'rows' => 3 ),
					'price'       => array( 'group' => 'price', 'type' => 'money', 'label' => __( 'Price', 'wbw-restaurant-menu' ), 'column' => true ),
					'old_price'   => array( 'group' => 'price', 'type' => 'money', 'label' => __( 'Earlier price', 'wbw-restaurant-menu' ), 'help' => __( 'Shown crossed out when it is higher than the price.', 'wbw-restaurant-menu' ) ),
					'price_text'  => array( 'group' => 'price', 'type' => 'text', 'label' => __( 'Text instead of a price', 'wbw-restaurant-menu' ), 'max' => 40, 'help' => __( 'For example: Market price.', 'wbw-restaurant-menu' ) ),
					'sizes'       => array( 'group' => 'price', 'type' => 'lines', 'label' => __( 'Sizes with their own prices', 'wbw-restaurant-menu' ), 'max' => 1000, 'rows' => 3, 'help' => __( 'One on each line, with the price after a colon. For example: Small: 8.50. Sizes replace the price above.', 'wbw-restaurant-menu' ) ),
					'diet'        => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Suitable for', 'wbw-restaurant-menu' ), 'options' => self::diets() ),
					'allergens'   => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Contains', 'wbw-restaurant-menu' ), 'options' => self::allergens() ),
					'spice'       => array( 'group' => 'food', 'type' => 'choice', 'label' => __( 'Spice', 'wbw-restaurant-menu' ), 'empty' => __( 'Not spicy', 'wbw-restaurant-menu' ), 'options' => array( '1' => __( 'Mild', 'wbw-restaurant-menu' ), '2' => __( 'Medium', 'wbw-restaurant-menu' ), '3' => __( 'Hot', 'wbw-restaurant-menu' ) ) ),
					'calories'    => array( 'group' => 'food', 'type' => 'whole', 'label' => __( 'Calories', 'wbw-restaurant-menu' ), 'unit' => 'kcal', 'max' => 99999 ),
					'ingredients' => array( 'group' => 'food', 'type' => 'area', 'label' => __( 'Ingredients', 'wbw-restaurant-menu' ), 'max' => 1500, 'rows' => 3, 'help' => __( 'Shown on the page of the dish.', 'wbw-restaurant-menu' ) ),
				),
			),
			self::SECTION => array(
				'one'    => __( 'Section', 'wbw-restaurant-menu' ),
				'many'   => __( 'Sections', 'wbw-restaurant-menu' ),
				'title'  => array( 'name', 'menu' ),
				'glue'   => ' – ',
				'csv'    => 'both',
				'intro'  => __( 'A section is a part of a menu, for example Starters. Type a menu name when you have more than one menu, for example Lunch and Dinner.', 'wbw-restaurant-menu' ),
				'fields' => array(
					'name'     => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-menu' ), 'required' => true, 'max' => 80 ),
					'menu'     => array( 'type' => 'text', 'label' => __( 'Menu', 'wbw-restaurant-menu' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true ),
					'position' => $order,
					'about'    => array( 'type' => 'area', 'label' => __( 'Text under the name', 'wbw-restaurant-menu' ), 'max' => 400, 'rows' => 2 ),
					'days'     => array( 'type' => 'checks', 'label' => __( 'Served on', 'wbw-restaurant-menu' ), 'options' => self::days() ),
					'from'     => array( 'type' => 'time', 'label' => __( 'Served from', 'wbw-restaurant-menu' ) ),
					'to'       => array( 'type' => 'time', 'label' => __( 'Served until', 'wbw-restaurant-menu' ) ),
				),
			),
		);
		return $types;
	}

	/** Tells which size lines have no price. */
	public static function saved( $id, $type, $values, $old ) {
		if ( self::DISH !== $type ) {
			return '';
		}
		$bad = array();
		foreach ( self::sizes( $values['sizes'] ) as $s ) {
			if ( null === $s[1] ) {
				$bad[] = $s[0];
			}
		}
		/* translators: %s: names of sizes */
		return $bad ? sprintf( __( 'These sizes have no price and are shown without one: %s. Write them like this: Small: 8.50', 'wbw-restaurant-menu' ), implode( ', ', $bad ) ) : '';
	}

	/* ------------------------------------------------------------ settings */

	private static function designs() {
		return array(
			'list'   => __( 'Classic list', 'wbw-restaurant-menu' ),
			'photos' => __( 'List with small photos', 'wbw-restaurant-menu' ),
			'cards'  => __( 'Photo cards', 'wbw-restaurant-menu' ),
		);
	}

	public static function settings() {
		$columns = array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' );
		return array(
			'design' => array(
				'label'  => __( 'Menu', 'wbw-restaurant-menu' ),
				'fields' => array(
					'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-restaurant-menu' ), 'default' => __( 'Our menu', 'wbw-restaurant-menu' ), 'help' => __( 'Leave empty to hide it.', 'wbw-restaurant-menu' ) ),
					'design'  => array( 'type' => 'choice', 'label' => __( 'Design', 'wbw-restaurant-menu' ), 'options' => self::designs(), 'default' => 'photos' ),
					'columns' => array( 'type' => 'choice', 'label' => __( 'Columns on a wide screen', 'wbw-restaurant-menu' ), 'options' => $columns, 'default' => '2' ),
					'filters' => array( 'type' => 'check', 'label' => __( 'Filters', 'wbw-restaurant-menu' ), 'text' => __( 'Visitors can search and tick what they eat', 'wbw-restaurant-menu' ), 'default' => 1 ),
					'sold'    => array( 'type' => 'check', 'label' => __( 'Sold out dishes', 'wbw-restaurant-menu' ), 'text' => __( 'Keep them on the menu, with a “Sold out” label', 'wbw-restaurant-menu' ), 'default' => 1 ),
					'contain' => array( 'type' => 'check', 'label' => __( 'Allergens', 'wbw-restaurant-menu' ), 'text' => __( 'Show the allergens under each dish', 'wbw-restaurant-menu' ), 'default' => 1 ),
					'print'   => array( 'type' => 'check', 'label' => __( 'Print', 'wbw-restaurant-menu' ), 'text' => __( 'Show a button that prints the menu', 'wbw-restaurant-menu' ), 'default' => 1 ),
					'note'    => array( 'type' => 'area', 'label' => __( 'Note under the menu', 'wbw-restaurant-menu' ), 'default' => __( 'Do you have an allergy? Please tell us before you order. Our kitchen handles many ingredients, so small traces are possible.', 'wbw-restaurant-menu' ), 'help' => __( 'Leave empty to hide it.', 'wbw-restaurant-menu' ) ),
				),
			),
			'prices' => array(
				'label'  => __( 'Prices', 'wbw-restaurant-menu' ),
				'fields' => WBWRM_Kit::currency_fields( '2' ) + array(
					'code' => array( 'type' => 'text', 'label' => __( 'Currency code', 'wbw-restaurant-menu' ), 'default' => 'USD', 'class' => 'small-text', 'upper' => true, 'max' => 3, 'pattern' => '/^[A-Z]{3}$/D', 'wrong' => __( 'Enter three letters, for example USD, EUR or BDT.', 'wbw-restaurant-menu' ), 'help' => __( 'Three letters for search engines, for example USD, EUR or BDT.', 'wbw-restaurant-menu' ) ),
				),
			),
			'pages'  => array(
				'label'  => __( 'Dish pages', 'wbw-restaurant-menu' ),
				'fields' => array(
					'links'  => array( 'type' => 'check', 'label' => __( 'Links', 'wbw-restaurant-menu' ), 'text' => __( 'Dish names on the menu open the page of the dish', 'wbw-restaurant-menu' ), 'default' => 1 ),
					'page'   => array( 'type' => 'page', 'label' => __( 'Page with your menu', 'wbw-restaurant-menu' ), 'help' => __( 'Each dish page then gets a link back to the menu.', 'wbw-restaurant-menu' ) ),
					'base'   => array( 'type' => 'text', 'label' => __( 'Address of dish pages', 'wbw-restaurant-menu' ), 'default' => 'dish', 'max' => 60, 'help' => __( 'The word before the name of the dish in the address. Change it before you share links: old addresses stop working.', 'wbw-restaurant-menu' ) ),
					'schema' => array( 'type' => 'check', 'label' => __( 'Search engines', 'wbw-restaurant-menu' ), 'text' => __( 'Add menu data (schema.org) to the page with the menu', 'wbw-restaurant-menu' ), 'default' => 1 ),
				),
			),
		);
	}

	public static function check_settings( $out, $now ) {
		$base        = sanitize_title( $out['base'] );
		$out['base'] = $base ? $base : $now['base'];
		return $out;
	}

	public static function js_text() {
		return array(
			/* translators: %s: number of dishes */
			'one'  => __( '%s dish', 'wbw-restaurant-menu' ),
			/* translators: %s: number of dishes */
			'many' => __( '%s dishes', 'wbw-restaurant-menu' ),
		);
	}

	/* ------------------------------------------------------------ reading */

	/** Lines such as "Small: 8.50" as pairs of name and price; the price is null when it cannot be read. */
	public static function sizes( $text ) {
		$out = array();
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $text ) ), 'strlen' ) as $line ) {
			$at    = strrpos( $line, ':' );
			$n     = false === $at ? null : WBWRM_Kit::number( substr( $line, $at + 1 ) );
			$n     = null !== $n && $n >= 0 ? $n : null;
			$name  = null === $n ? $line : trim( substr( $line, 0, $at ) );
			$out[] = array( rtrim( $name, ': ' ), $n );
		}
		return $out;
	}

	/** Entries in the order that the owner chose. */
	private static function in_order( $type ) {
		$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => 1000, 'orderby' => 'title', 'order' => 'ASC' ) );
		$place = array();
		foreach ( $posts as $p ) {
			$n               = WBWRM_Records::get( $p->ID, 'position' );
			$place[ $p->ID ] = '' === $n ? PHP_INT_MAX : (int) $n;
		}
		asort( $place ); // Stable since PHP 8; before that the names decide below.
		$ids  = array_keys( $place );
		$rank = array_flip( wp_list_pluck( $posts, 'ID' ) );
		usort(
			$ids,
			static function ( $a, $b ) use ( $place, $rank ) {
				return $place[ $a ] === $place[ $b ] ? $rank[ $a ] - $rank[ $b ] : ( $place[ $a ] < $place[ $b ] ? -1 : 1 );
			}
		);
		return $ids;
	}

	private static function same( $a, $b ) {
		return mb_strtolower( trim( $a ) ) === mb_strtolower( trim( $b ) );
	}

	/** Menu name => section id => ids of dishes. */
	private static function tree( $a ) {
		$dishes = array();
		foreach ( self::in_order( self::DISH ) as $id ) {
			$status = WBWRM_Records::get( $id, 'status' );
			if ( 'hidden' === $status || ( 'sold' === $status && ! WBWRM_Kit::opt( 'sold' ) ) || ( '' !== $a['label'] && WBWRM_Records::get( $id, 'label' ) !== $a['label'] ) ) {
				continue;
			}
			$dishes[ (int) WBWRM_Records::get( $id, 'section' ) ][] = $id;
		}
		$out = array();
		foreach ( self::in_order( self::SECTION ) as $s ) {
			$menu = (string) WBWRM_Records::get( $s, 'menu' );
			if ( empty( $dishes[ $s ] ) || ( '' !== $a['menu'] && ! self::same( $menu, $a['menu'] ) ) || ( '' !== $a['section'] && ! self::same( (string) WBWRM_Records::get( $s, 'name' ), $a['section'] ) ) ) {
				continue;
			}
			$out[ $menu ][ $s ] = $dishes[ $s ];
		}
		return $out;
	}

	/** Mon–Fri, 11:30–14:30 */
	private static function served( $s ) {
		$days = array_map( 'intval', (array) WBWRM_Records::get( $s, 'days' ) );
		$days = array_values( array_filter( $days ) );
		$name = self::days();
		$out  = array();
		if ( $days && count( $days ) < 7 ) {
			$run = array();
			foreach ( $days as $i => $d ) {
				if ( $i && $days[ $i - 1 ] === $d - 1 ) {
					$run[ count( $run ) - 1 ][1] = $d;
				} else {
					$run[] = array( $d, $d );
				}
			}
			$text = array();
			foreach ( $run as $r ) {
				$text[] = $name[ $r[0] ] . ( $r[1] > $r[0] ? ( $r[1] === $r[0] + 1 ? ', ' : '–' ) . $name[ $r[1] ] : '' );
			}
			$out[] = implode( ', ', $text );
		}
		$from = (string) WBWRM_Records::get( $s, 'from' );
		$to   = (string) WBWRM_Records::get( $s, 'to' );
		if ( $from && $to ) {
			$out[] = WBWRM_Kit::hour( $from ) . '–' . WBWRM_Kit::hour( $to );
		} elseif ( $from ) {
			/* translators: %s: time */
			$out[] = sprintf( __( 'from %s', 'wbw-restaurant-menu' ), WBWRM_Kit::hour( $from ) );
		} elseif ( $to ) {
			/* translators: %s: time */
			$out[] = sprintf( __( 'until %s', 'wbw-restaurant-menu' ), WBWRM_Kit::hour( $to ) );
		}
		return implode( ', ', $out );
	}

	/* ------------------------------------------------------------ the menu */

	public static function shortcodes() {
		$show = array( 'yes' => __( 'Yes', 'wbw-restaurant-menu' ), 'no' => __( 'No', 'wbw-restaurant-menu' ) );
		return array(
			'wbw_restaurant_menu' => array(
				'title'    => __( 'WBW Restaurant Menu', 'wbw-restaurant-menu' ),
				'about'    => __( 'Your food and drink menu with sections, prices, allergens and filters.', 'wbw-restaurant-menu' ),
				'icon'     => 'food',
				'words'    => array( 'food', 'restaurant', 'dish' ),
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_restaurant_menu menu="Lunch" design="photos" columns="2"]', '[wbw_restaurant_menu label="chef" design="cards" filters="no" title="Our favourites"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-restaurant-menu' ), __( 'Type none to hide it.', 'wbw-restaurant-menu' ) ),
					'menu'    => array( __( 'Only this menu', 'wbw-restaurant-menu' ), __( 'For example: Lunch', 'wbw-restaurant-menu' ) ),
					'section' => array( __( 'Only this section', 'wbw-restaurant-menu' ), __( 'For example: Starters', 'wbw-restaurant-menu' ) ),
					'label'   => array( __( 'Only dishes with this label', 'wbw-restaurant-menu' ), '', self::labels() ),
					'design'  => array( __( 'Design', 'wbw-restaurant-menu' ), '', self::designs() ),
					'columns' => array( __( 'Columns', 'wbw-restaurant-menu' ), '', array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' ) ),
					'filters' => array( __( 'Search and filters', 'wbw-restaurant-menu' ), '', $show ),
					'prices'  => array( __( 'Prices', 'wbw-restaurant-menu' ), '', $show ),
				),
			),
		);
	}

	public static function show( $atts ) {
		$atts   = array_map( 'strval', array_filter( (array) $atts, 'is_scalar' ) );
		$a      = array_map( 'trim', $atts ) + array_fill_keys( array( 'title', 'menu', 'section', 'label', 'design', 'columns', 'filters', 'prices' ), '' );
		$design = isset( self::designs()[ $a['design'] ] ) ? $a['design'] : WBWRM_Kit::opt( 'design' );
		$cols   = in_array( $a['columns'], array( '1', '2', '3', '4' ), true ) ? $a['columns'] : WBWRM_Kit::opt( 'columns' );
		$prices = WBWRM_Kit::yes( $a['prices'], true );
		$form   = WBWRM_Kit::yes( $a['filters'], WBWRM_Kit::opt( 'filters' ) );
		$tree   = self::tree( $a );
		$n      = ++self::$count;
		$title  = WBWRM_Kit::title( $a['title'], WBWRM_Kit::opt( 'title' ) );
		$out    = WBWRM_Kit::open( 'wbwrm-menu' ) . ( $title ? $title : '' );
		if ( ! $tree ) {
			return $out . '<p class="wbwrm-none">' . esc_html__( 'There is nothing on this menu yet.', 'wbw-restaurant-menu' ) . '</p>' . WBWRM_Kit::hint( __( 'Add a section and a dish under Restaurant Menu, or check the menu and section names of this block.', 'wbw-restaurant-menu' ) ) . WBWRM_Kit::close();
		}
		$level = $title ? 3 : 2;
		$ids   = array();
		foreach ( $tree as $sections ) {
			foreach ( $sections as $list ) {
				$ids = array_merge( $ids, $list );
			}
		}
		update_meta_cache( 'post', array_filter( array_map( 'get_post_thumbnail_id', $ids ) ) );
		$want = $form ? self::wanted( 1 === $n ) : array( 's' => '', 'diet' => array(), 'no' => array() );
		$hit  = array_filter(
			$ids,
			static function ( $id ) use ( $want ) {
				return self::fits( $id, $want );
			}
		);
		$many = count( $tree ) > 1;
		if ( $form ) {
			$out .= self::form( $n, $ids, $want, count( $hit ) );
		}
		if ( $many || count( reset( $tree ) ) > 1 ) {
			$out .= self::nav( $n, $tree, $many );
		}
		$out .= '<p class="wbwrm-none" data-none' . ( $hit ? ' hidden' : '' ) . '>' . esc_html__( 'No dish matches. Untick something or try another word.', 'wbw-restaurant-menu' ) . '</p>';
		$m    = 0;
		foreach ( $tree as $menu => $sections ) {
			$seen = array_intersect( array_merge( ...array_values( $sections ) ), $hit );
			$out .= '<div class="wbwrm-part-menu" id="wbwrm-m' . $n . '-' . ( ++$m ) . '" data-menu' . ( $seen ? '' : ' hidden' ) . '>';
			if ( $many ) {
				$out .= '<h' . $level . ' class="wbwrm-menu-name">' . esc_html( '' === (string) $menu ? __( 'Menu', 'wbw-restaurant-menu' ) : $menu ) . '</h' . $level . '>';
			}
			foreach ( $sections as $s => $list ) {
				$out .= self::section( $n, $s, $list, $hit, $design, $cols, $prices, $level + ( $many ? 1 : 0 ) );
			}
			$out .= '</div>';
		}
		$note = WBWRM_Kit::opt( 'note' );
		$out .= '' !== $note ? '<p class="wbwrm-note">' . nl2br( esc_html( $note ) ) . '</p>' : '';
		$out .= WBWRM_Kit::opt( 'print' ) ? '<p class="wbwrm-acts">' . WBWRM_Kit::print_button( __( 'Print the menu', 'wbw-restaurant-menu' ) ) . '</p>' : '';
		return $out . WBWRM_Kit::close() . ( 1 === $n && WBWRM_Kit::opt( 'schema' ) && ! is_admin() ? self::schema( $tree ) : '' );
	}

	/** What the visitor asked for in the address. Used without JavaScript. */
	private static function wanted( $live ) {
		$out = array( 's' => $live ? mb_substr( WBWRM_Kit::get( 'wbwrm_s' ), 0, 100 ) : '', 'diet' => array(), 'no' => array() );
		foreach ( $live ? array( 'diet' => self::diets(), 'no' => self::allergens() ) : array() as $what => $list ) {
			foreach ( array_keys( $list ) as $key ) {
				if ( '' !== WBWRM_Kit::get( 'wbwrm_' . $what . '_' . $key ) ) {
					$out[ $what ][] = $key;
				}
			}
		}
		return $out;
	}

	private static function words( $id ) {
		$text = array( WBWRM_Records::get( $id, 'name' ), WBWRM_Records::get( $id, 'about' ), WBWRM_Records::get( $id, 'ingredients' ), WBWRM_Records::show( $id, 'label' ) );
		return mb_strtolower( preg_replace( '/\s+/u', ' ', implode( ' ', $text ) ) );
	}

	private static function fits( $id, $want ) {
		$have = self::words( $id );
		foreach ( preg_split( '/\s+/u', mb_strtolower( $want['s'] ), -1, PREG_SPLIT_NO_EMPTY ) as $w ) {
			if ( false === mb_strpos( $have, $w ) ) {
				return false;
			}
		}
		return ! array_diff( $want['diet'], (array) WBWRM_Records::get( $id, 'diet' ) ) && ! array_intersect( $want['no'], (array) WBWRM_Records::get( $id, 'allergens' ) );
	}

	private static function form( $n, $ids, $want, $count ) {
		$used = array( 'diet' => array(), 'allergens' => array() );
		foreach ( $ids as $id ) {
			foreach ( $used as $key => $list ) {
				$used[ $key ] = array_merge( $list, array_diff( array_filter( (array) WBWRM_Records::get( $id, $key ) ), $list ) );
			}
		}
		$base  = WBWRM_Kit::address();
		$ticks = static function ( $what, $list, $legend, $class ) use ( $want ) {
			$out = '';
			foreach ( $list as $key => $label ) {
				$out .= '<label class="wbwrm-chip"><input type="checkbox" name="wbwrm_' . $what . '_' . esc_attr( $key ) . '" value="1" data-' . $what . '="' . esc_attr( $key ) . '"' . checked( in_array( $key, $want[ $what ], true ), true, false ) . '> <span>' . esc_html( $label ) . '</span></label>';
			}
			return $out ? '<fieldset class="wbwrm-chips ' . $class . '"><legend>' . esc_html( $legend ) . '</legend><div>' . $out . '</div></fieldset>' : '';
		};
		$dom = 'wbwrm-q' . $n;
		$out = '<form class="wbwrm-find" method="get" role="search" action="' . esc_url( $base ) . '" data-find>' . WBWRM_Kit::query_fields( $base );
		$out .= '<div class="wbwrm-f"><label for="' . $dom . '">' . esc_html__( 'Search the menu', 'wbw-restaurant-menu' ) . '</label><input type="search" id="' . $dom . '" name="wbwrm_s" maxlength="100" value="' . esc_attr( $want['s'] ) . '" placeholder="' . esc_attr__( 'Dish or ingredient', 'wbw-restaurant-menu' ) . '"></div>';
		$out .= $ticks( 'diet', array_intersect_key( self::diets(), array_flip( $used['diet'] ) ), __( 'I eat', 'wbw-restaurant-menu' ), 'is-diet' );
		$no   = $ticks( 'no', array_intersect_key( self::allergens(), array_flip( $used['allergens'] ) ), __( 'Leave out dishes that contain', 'wbw-restaurant-menu' ), 'is-no' );
		if ( $no ) {
			$out .= '<details' . ( $want['no'] ? ' open' : '' ) . '><summary>' . esc_html__( 'Allergens', 'wbw-restaurant-menu' ) . '</summary>' . $no . '</details>';
		}
		$text = self::js_text();
		$busy = '' !== $want['s'] || $want['diet'] || $want['no'];
		return $out . '<p class="wbwrm-found"><span role="status" data-count>' . esc_html( sprintf( 1 === $count ? $text['one'] : $text['many'], number_format_i18n( $count ) ) ) . '</span> <button type="submit" class="wbwrm-btn is-small" data-go>' . esc_html__( 'Search', 'wbw-restaurant-menu' ) . '</button> <a href="' . esc_url( $base ) . '" data-clear' . ( $busy ? '' : ' hidden' ) . '>' . esc_html__( 'Show everything', 'wbw-restaurant-menu' ) . '</a></p></form>';
	}

	private static function nav( $n, $tree, $many ) {
		$out = '';
		$m   = 0;
		if ( $many ) {
			$out .= '<nav class="wbwrm-nav is-menus wbwrm-noprint" aria-label="' . esc_attr__( 'Menus', 'wbw-restaurant-menu' ) . '" data-menus><ul role="list">';
			foreach ( array_keys( $tree ) as $menu ) {
				$out .= '<li><a href="#wbwrm-m' . $n . '-' . ( ++$m ) . '">' . esc_html( '' === (string) $menu ? __( 'Menu', 'wbw-restaurant-menu' ) : $menu ) . '</a></li>';
			}
			return $out . '</ul></nav>';
		}
		$out .= '<nav class="wbwrm-nav wbwrm-noprint" aria-label="' . esc_attr__( 'Sections', 'wbw-restaurant-menu' ) . '"><ul role="list">';
		foreach ( array_keys( reset( $tree ) ) as $s ) {
			$out .= '<li><a href="#wbwrm-s' . $n . '-' . $s . '">' . esc_html( WBWRM_Records::get( $s, 'name' ) ) . '</a></li>';
		}
		return $out . '</ul></nav>';
	}

	private static function section( $n, $s, $list, $hit, $design, $cols, $prices, $level ) {
		$level  = min( 5, $level );
		$about  = (string) WBWRM_Records::get( $s, 'about' );
		$served = self::served( $s );
		$out    = '<section class="wbwrm-section" id="wbwrm-s' . $n . '-' . $s . '" data-section' . ( array_intersect( $list, $hit ) ? '' : ' hidden' ) . '><h' . $level . '>' . esc_html( WBWRM_Records::get( $s, 'name' ) ) . '</h' . $level . '>';
		$out   .= $served ? '<p class="wbwrm-served">' . esc_html( $served ) . '</p>' : '';
		$out   .= '' !== $about ? '<p>' . nl2br( esc_html( $about ) ) . '</p>' : '';
		$out   .= '<ul class="wbwrm-dishes is-' . esc_attr( $design ) . ' wbwrm-c' . (int) $cols . '" role="list">';
		foreach ( $list as $id ) {
			$out .= self::dish( $id, $design, $prices, $level + 1, in_array( $id, $hit, true ) );
		}
		return $out . '</ul></section>';
	}

	private static function price( $id ) {
		$text  = (string) WBWRM_Records::get( $id, 'price_text' );
		$price = WBWRM_Records::get( $id, 'price' );
		$old   = WBWRM_Records::get( $id, 'old_price' );
		$sizes = self::sizes( WBWRM_Records::get( $id, 'sizes' ) );
		if ( $sizes ) {
			$out = '';
			foreach ( $sizes as $s ) {
				$out .= '<span class="wbwrm-size">' . esc_html( $s[0] ) . ( null === $s[1] ? '' : ' <b>' . esc_html( WBWRM_Kit::money( $s[1] ) ) . '</b>' ) . '</span> ';
			}
			return '<p class="wbwrm-cost is-sizes">' . trim( $out ) . '</p>';
		}
		if ( '' !== $text ) {
			return '<p class="wbwrm-cost">' . esc_html( $text ) . '</p>';
		}
		if ( '' === $price ) {
			return '';
		}
		return '<p class="wbwrm-cost">' . ( '' !== $old && (float) $old > (float) $price ? '<s><span class="wbwrm-sr">' . esc_html__( 'Earlier price:', 'wbw-restaurant-menu' ) . ' </span>' . esc_html( WBWRM_Kit::money( $old ) ) . '</s> ' : '' ) . '<b>' . esc_html( WBWRM_Kit::money( $price ) ) . '</b></p>';
	}

	private static function badges( $id ) {
		$label = WBWRM_Records::show( $id, 'label' );
		return ( 'sold' === WBWRM_Records::get( $id, 'status' ) ? WBWRM_Kit::badge( __( 'Sold out', 'wbw-restaurant-menu' ), 'plain' ) : '' ) . ( '' !== $label ? WBWRM_Kit::badge( $label ) : '' );
	}

	/** Dietary labels, spice, calories and allergens in one small area. */
	private static function marks( $id ) {
		$out = '';
		foreach ( array_intersect_key( self::diets(), array_flip( array_filter( (array) WBWRM_Records::get( $id, 'diet' ) ) ) ) as $label ) {
			$out .= '<li>' . esc_html( $label ) . '</li>';
		}
		$spice = (int) WBWRM_Records::get( $id, 'spice' );
		if ( $spice ) {
			/* translators: %s: mild, medium or hot */
			$out .= '<li class="is-hot">' . esc_html( sprintf( __( 'Spice: %s', 'wbw-restaurant-menu' ), WBWRM_Records::show( $id, 'spice' ) ) ) . '</li>';
		}
		$kcal = WBWRM_Records::show( $id, 'calories' );
		$out .= '' !== $kcal ? '<li>' . esc_html( $kcal ) . '</li>' : '';
		return $out ? '<ul class="wbwrm-marks" role="list">' . $out . '</ul>' : '';
	}

	private static function contains( $id ) {
		$text = WBWRM_Kit::opt( 'contain' ) && WBWRM_Records::get( $id, 'allergens' ) ? WBWRM_Records::show( $id, 'allergens' ) : '';
		/* translators: %s: list of allergens */
		return '' !== $text ? '<p class="wbwrm-contains">' . esc_html( sprintf( __( 'Contains: %s', 'wbw-restaurant-menu' ), $text ) ) . '</p>' : '';
	}

	private static function dish( $id, $design, $prices, $level, $on ) {
		$level = min( 6, $level );
		$name  = esc_html( WBWRM_Records::get( $id, 'name' ) );
		$about = (string) WBWRM_Records::get( $id, 'about' );
		$pic   = '';
		$thumb = (int) get_post_thumbnail_id( $id );
		if ( 'cards' === $design ) {
			$pic = '<div class="wbwrm-pic">' . ( $thumb ? wp_get_attachment_image( $thumb, 'medium_large', false, array( 'alt' => '', 'sizes' => '(max-width: 600px) 100vw, 400px' ) ) : self::drawing() ) . '</div>';
		} elseif ( 'photos' === $design && $thumb ) {
			$pic = '<div class="wbwrm-pic">' . wp_get_attachment_image( $thumb, 'medium', false, array( 'alt' => '', 'sizes' => '110px' ) ) . '</div>';
		}
		if ( WBWRM_Kit::opt( 'links' ) ) {
			$name = '<a href="' . esc_url( get_permalink( $id ) ) . '">' . $name . '</a>';
		}
		$badge = self::badges( $id );
		$out   = '<li class="wbwrm-dish' . ( 'sold' === WBWRM_Records::get( $id, 'status' ) ? ' is-sold' : '' ) . '" data-dish data-words="' . esc_attr( self::words( $id ) ) . '" data-diet="' . esc_attr( implode( ' ', array_filter( (array) WBWRM_Records::get( $id, 'diet' ) ) ) ) . '" data-has="' . esc_attr( implode( ' ', array_filter( (array) WBWRM_Records::get( $id, 'allergens' ) ) ) ) . '"' . ( $on ? '' : ' hidden' ) . '>' . $pic . '<div class="wbwrm-what">';
		$out  .= '<div class="wbwrm-line"><h' . $level . '>' . $name . '</h' . $level . '>' . ( $prices ? '<i aria-hidden="true"></i>' . self::price( $id ) : '' ) . '</div>';
		$out  .= $badge ? '<p class="wbwrm-badges">' . $badge . '</p>' : '';
		$out  .= '' !== $about ? '<p class="wbwrm-about">' . nl2br( esc_html( $about ) ) . '</p>' : '';
		return $out . self::marks( $id ) . self::contains( $id ) . '</div></li>';
	}

	/* ------------------------------------------------------------ one dish */

	public static function single( $id, $content ) {
		$name  = WBWRM_Kit::name( $id );
		$about = (string) WBWRM_Records::get( $id, 'about' );
		$s     = (int) WBWRM_Records::get( $id, 'section' );
		$badge = self::badges( $id );
		$thumb = (int) get_post_thumbnail_id( $id );
		$out   = WBWRM_Kit::open( 'wbwrm-one' ) . WBWRM_Single::back_link( (int) WBWRM_Kit::opt( 'page' ), __( 'Back to the menu', 'wbw-restaurant-menu' ) );
		if ( 'hidden' === WBWRM_Records::get( $id, 'status' ) ) {
			$out .= '<p class="wbwrm-say">' . esc_html__( 'This dish is not on the menu at the moment.', 'wbw-restaurant-menu' ) . '</p>';
		}
		$out .= '<div class="' . ( $thumb ? 'wbwrm-cols' : '' ) . '">' . ( $thumb ? '<div class="wbwrm-main">' . wp_get_attachment_image( $thumb, 'large', false, array( 'alt' => trim( (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) ) ? trim( (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) ) : $name, 'loading' => 'eager' ) ) . '</div>' : '' ) . '<div>';
		$out .= $s && 'publish' === get_post_status( $s ) ? '<p class="wbwrm-served">' . esc_html( WBWRM_Kit::name( $s ) ) . '</p>' : '';
		$out .= self::price( $id ) . ( $badge ? '<p class="wbwrm-badges">' . $badge . '</p>' : '' );
		$out .= '' !== $about ? '<p class="wbwrm-about">' . nl2br( esc_html( $about ) ) . '</p>' : '';
		$out .= self::marks( $id ) . '</div></div>';
		$out .= WBWRM_Single::specs( WBWRM_Records::rows( $id, array( 'ingredients', 'allergens' ) ), __( 'What is in it', 'wbw-restaurant-menu' ) );
		$note = WBWRM_Kit::opt( 'note' );
		return $out . ( '' !== $note ? '<p class="wbwrm-note">' . nl2br( esc_html( $note ) ) . '</p>' : '' ) . WBWRM_Kit::close() . ( '' !== trim( $content ) ? $content : '' );
	}

	/* ------------------------------------------------------------ search engines */

	private static function schema( $tree ) {
		$diet  = array( 'vegetarian' => 'VegetarianDiet', 'vegan' => 'VeganDiet', 'halal' => 'HalalDiet', 'kosher' => 'KosherDiet', 'nogluten' => 'GlutenFreeDiet', 'nomilk' => 'LowLactoseDiet', 'lowcal' => 'LowCalorieDiet' );
		$menus = array();
		$offer = static function ( $price, $name = '' ) {
			return array_filter( array( '@type' => 'Offer', 'name' => $name, 'price' => number_format( (float) $price, 2, '.', '' ), 'priceCurrency' => WBWRM_Kit::opt( 'code' ) ) );
		};
		foreach ( $tree as $menu => $sections ) {
			$parts = array();
			foreach ( $sections as $s => $list ) {
				$items = array();
				foreach ( $list as $id ) {
					$price  = WBWRM_Records::get( $id, 'price' );
					$offers = array();
					foreach ( self::sizes( WBWRM_Records::get( $id, 'sizes' ) ) as $size ) {
						if ( null !== $size[1] ) {
							$offers[] = $offer( $size[1], $size[0] );
						}
					}
					if ( ! $offers && '' !== $price && '' === (string) WBWRM_Records::get( $id, 'price_text' ) ) {
						$offers = $offer( $price );
					}
					$suits = array();
					foreach ( array_intersect_key( $diet, array_flip( array_filter( (array) WBWRM_Records::get( $id, 'diet' ) ) ) ) as $d ) {
						$suits[] = 'https://schema.org/' . $d;
					}
					$kcal    = WBWRM_Records::get( $id, 'calories' );
					$items[] = array_filter(
						array(
							'@type'           => 'MenuItem',
							'name'            => WBWRM_Records::get( $id, 'name' ),
							'description'     => WBWRM_Records::get( $id, 'about' ),
							'image'           => (string) get_the_post_thumbnail_url( $id, 'large' ),
							'offers'          => $offers,
							'suitableForDiet' => $suits,
							'nutrition'       => '' === $kcal ? '' : array( '@type' => 'NutritionInformation', 'calories' => $kcal . ' calories' ),
						)
					);
				}
				$parts[] = array_filter( array( '@type' => 'MenuSection', 'name' => WBWRM_Records::get( $s, 'name' ), 'description' => WBWRM_Records::get( $s, 'about' ), 'hasMenuItem' => $items ) );
			}
			$menus[] = array( '@type' => 'Menu', 'name' => '' === (string) $menu ? __( 'Menu', 'wbw-restaurant-menu' ) : (string) $menu, 'hasMenuSection' => $parts );
		}
		return '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $menus ), JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::show( array( 'columns' => '1' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set your currency', 'wbw-restaurant-menu' ), __( 'On the Prices tab, choose your currency sign and its place.', 'wbw-restaurant-menu' ) ),
			array( __( 'Add sections', 'wbw-restaurant-menu' ), __( 'Restaurant Menu → Sections → Add: Section. For example Starters, Main courses and Desserts. Type a menu name if you have several menus.', 'wbw-restaurant-menu' ) ),
			array( __( 'Add dishes', 'wbw-restaurant-menu' ), __( 'Restaurant Menu → Add: Dish. Choose the section, type the price and tick what is in it. Choose the photo on the right. Or fill in the CSV template under Import / Export.', 'wbw-restaurant-menu' ) ),
			array( __( 'Show the menu', 'wbw-restaurant-menu' ), __( 'Add the “WBW Restaurant Menu” block or the shortcode to a page.', 'wbw-restaurant-menu' ) ),
			array( __( 'Choose that page', 'wbw-restaurant-menu' ), __( 'On the Dish pages tab, choose the page with your menu. Dish pages then link back to it.', 'wbw-restaurant-menu' ) ),
			array( __( 'Sold out today?', 'wbw-restaurant-menu' ), __( 'Change Availability of the dish to Sold out. It stays on the menu with a label, or leaves it if you like.', 'wbw-restaurant-menu' ) ),
		);
	}
}
