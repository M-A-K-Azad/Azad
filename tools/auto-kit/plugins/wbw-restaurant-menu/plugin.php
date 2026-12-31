<?php
/**
 * Restaurant menu: dishes, sections, the menu on the page and the dish pages.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const DISH    = 'wbwqq_dish';
	const SECTION = 'wbwqq_section';

	private static $count = 0;

	public static function menu() {
		return __( 'Restaurant Menu', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-food';
	}

	public static function about() {
		return __( 'Your menus, sections and dishes, with allergens, dietary labels and filters.', 'wbw-qq-slug' );
	}

	/** Main colour and the name of its preset. */
	public static function colours() {
		return array( '#9f1239', __( 'Red Wine', 'wbw-qq-slug' ) );
	}

	public static function presets() {
		return array(
			__( 'Olive', 'wbw-qq-slug' )       => array( '#4d5d1e', '#fffdf5', '#1f2410' ),
			__( 'Espresso', 'wbw-qq-slug' )    => array( '#7c4a1e', '#fdf8f3', '#2b1a10' ),
			__( 'Ocean', 'wbw-qq-slug' )       => array( '#0e7490', '#ffffff', '#10202a' ),
			__( 'Candlelight', 'wbw-qq-slug' ) => array( '#f5b942', '#1c1917', '#f5f0e8' ),
		);
	}

	/** A plate with fork and knife, for a dish without a picture. */
	public static function drawing() {
		return '<svg class="wbwqq-car" viewBox="0 0 120 60" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><circle cx="60" cy="30" r="22"/><circle cx="60" cy="30" r="13"/><path d="M22 8v12a6 6 0 0 0 12 0V8M28 8v44M94 52V8c-6 3-8 10-8 20h8"/></g></svg>';
	}

	/* ------------------------------------------------------------ entries */

	public static function allergens() {
		return array(
			'gluten'    => __( 'Gluten', 'wbw-qq-slug' ),
			'crustacea' => __( 'Crustaceans', 'wbw-qq-slug' ),
			'egg'       => __( 'Eggs', 'wbw-qq-slug' ),
			'fish'      => __( 'Fish', 'wbw-qq-slug' ),
			'peanut'    => __( 'Peanuts', 'wbw-qq-slug' ),
			'soy'       => __( 'Soy', 'wbw-qq-slug' ),
			'milk'      => __( 'Milk', 'wbw-qq-slug' ),
			'nuts'      => __( 'Tree nuts', 'wbw-qq-slug' ),
			'celery'    => __( 'Celery', 'wbw-qq-slug' ),
			'mustard'   => __( 'Mustard', 'wbw-qq-slug' ),
			'sesame'    => __( 'Sesame', 'wbw-qq-slug' ),
			'sulphites' => __( 'Sulphites', 'wbw-qq-slug' ),
			'lupin'     => __( 'Lupin', 'wbw-qq-slug' ),
			'molluscs'  => __( 'Molluscs', 'wbw-qq-slug' ),
		);
	}

	public static function diets() {
		return array(
			'vegetarian' => __( 'Vegetarian', 'wbw-qq-slug' ),
			'vegan'      => __( 'Vegan', 'wbw-qq-slug' ),
			'halal'      => __( 'Halal', 'wbw-qq-slug' ),
			'kosher'     => __( 'Kosher', 'wbw-qq-slug' ),
			'nogluten'   => __( 'Gluten-free', 'wbw-qq-slug' ),
			'nomilk'     => __( 'Dairy-free', 'wbw-qq-slug' ),
			'nonuts'     => __( 'Nut-free', 'wbw-qq-slug' ),
			'lowcal'     => __( 'Low calorie', 'wbw-qq-slug' ),
		);
	}

	private static function labels() {
		return array(
			'new'     => __( 'New', 'wbw-qq-slug' ),
			'popular' => __( 'Popular', 'wbw-qq-slug' ),
			'chef'    => __( 'Chef’s choice', 'wbw-qq-slug' ),
		);
	}

	private static function days() {
		return array(
			'1' => __( 'Monday', 'wbw-qq-slug' ),
			'2' => __( 'Tuesday', 'wbw-qq-slug' ),
			'3' => __( 'Wednesday', 'wbw-qq-slug' ),
			'4' => __( 'Thursday', 'wbw-qq-slug' ),
			'5' => __( 'Friday', 'wbw-qq-slug' ),
			'6' => __( 'Saturday', 'wbw-qq-slug' ),
			'7' => __( 'Sunday', 'wbw-qq-slug' ),
		);
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$order = array( 'type' => 'whole', 'label' => __( 'Place in the order', 'wbw-qq-slug' ), 'max' => 9999, 'column' => true, 'help' => __( '1 comes first. Empty comes last, by name.', 'wbw-qq-slug' ) );
		$types = array(
			self::DISH    => array(
				'one'     => __( 'Dish', 'wbw-qq-slug' ),
				'many'    => __( 'Dishes', 'wbw-qq-slug' ),
				'public'  => true,
				'base'    => 'base',
				'title'   => array( 'name' ),
				'picture' => true,
				'csv'     => 'both',
				'intro'   => __( 'A name and a section are needed. Empty fields are not shown to visitors.', 'wbw-qq-slug' ),
				'groups'  => array(
					'dish'  => __( 'Dish or drink', 'wbw-qq-slug' ),
					'price' => __( 'Price', 'wbw-qq-slug' ),
					'food'  => __( 'What is in it', 'wbw-qq-slug' ),
				),
				'fields'  => array(
					'name'        => array( 'group' => 'dish', 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 120 ),
					'section'     => array( 'group' => 'dish', 'type' => 'post', 'post_type' => self::SECTION, 'label' => __( 'Section', 'wbw-qq-slug' ), 'required' => true, 'column' => true, 'filter' => true, 'help' => __( 'Make sections under Restaurant Menu → Sections.', 'wbw-qq-slug' ) ),
					'status'      => array( 'group' => 'dish', 'type' => 'choice', 'label' => __( 'Availability', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'available', 'column' => true, 'filter' => true, 'options' => array( 'available' => __( 'Available', 'wbw-qq-slug' ), 'sold' => __( 'Sold out', 'wbw-qq-slug' ), 'hidden' => __( 'Not on the menu now', 'wbw-qq-slug' ) ) ),
					'label'       => array( 'group' => 'dish', 'type' => 'choice', 'label' => __( 'Label', 'wbw-qq-slug' ), 'empty' => __( 'None', 'wbw-qq-slug' ), 'filter' => true, 'options' => self::labels() ),
					'position'    => array( 'group' => 'dish' ) + $order,
					'about'       => array( 'group' => 'dish', 'type' => 'area', 'label' => __( 'Description', 'wbw-qq-slug' ), 'max' => 600, 'rows' => 3 ),
					'price'       => array( 'group' => 'price', 'type' => 'money', 'label' => __( 'Price', 'wbw-qq-slug' ), 'column' => true ),
					'old_price'   => array( 'group' => 'price', 'type' => 'money', 'label' => __( 'Earlier price', 'wbw-qq-slug' ), 'help' => __( 'Shown crossed out when it is higher than the price.', 'wbw-qq-slug' ) ),
					'price_text'  => array( 'group' => 'price', 'type' => 'text', 'label' => __( 'Text instead of a price', 'wbw-qq-slug' ), 'max' => 40, 'help' => __( 'For example: Market price.', 'wbw-qq-slug' ) ),
					'sizes'       => array( 'group' => 'price', 'type' => 'lines', 'label' => __( 'Sizes with their own prices', 'wbw-qq-slug' ), 'max' => 1000, 'rows' => 3, 'help' => __( 'One on each line, with the price after a colon. For example: Small: 8.50. Sizes replace the price above.', 'wbw-qq-slug' ) ),
					'diet'        => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Suitable for', 'wbw-qq-slug' ), 'options' => self::diets() ),
					'allergens'   => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Contains', 'wbw-qq-slug' ), 'options' => self::allergens() ),
					'spice'       => array( 'group' => 'food', 'type' => 'choice', 'label' => __( 'Spice', 'wbw-qq-slug' ), 'empty' => __( 'Not spicy', 'wbw-qq-slug' ), 'options' => array( '1' => __( 'Mild', 'wbw-qq-slug' ), '2' => __( 'Medium', 'wbw-qq-slug' ), '3' => __( 'Hot', 'wbw-qq-slug' ) ) ),
					'calories'    => array( 'group' => 'food', 'type' => 'whole', 'label' => __( 'Calories', 'wbw-qq-slug' ), 'unit' => 'kcal', 'max' => 99999 ),
					'ingredients' => array( 'group' => 'food', 'type' => 'area', 'label' => __( 'Ingredients', 'wbw-qq-slug' ), 'max' => 1500, 'rows' => 3, 'help' => __( 'Shown on the page of the dish.', 'wbw-qq-slug' ) ),
				),
			),
			self::SECTION => array(
				'one'    => __( 'Section', 'wbw-qq-slug' ),
				'many'   => __( 'Sections', 'wbw-qq-slug' ),
				'title'  => array( 'name', 'menu' ),
				'glue'   => ' – ',
				'csv'    => 'both',
				'intro'  => __( 'A section is a part of a menu, for example Starters. Type a menu name when you have more than one menu, for example Lunch and Dinner.', 'wbw-qq-slug' ),
				'fields' => array(
					'name'     => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 80 ),
					'menu'     => array( 'type' => 'text', 'label' => __( 'Menu', 'wbw-qq-slug' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true ),
					'position' => $order,
					'about'    => array( 'type' => 'area', 'label' => __( 'Text under the name', 'wbw-qq-slug' ), 'max' => 400, 'rows' => 2 ),
					'days'     => array( 'type' => 'checks', 'label' => __( 'Served on', 'wbw-qq-slug' ), 'options' => self::days() ),
					'from'     => array( 'type' => 'time', 'label' => __( 'Served from', 'wbw-qq-slug' ) ),
					'to'       => array( 'type' => 'time', 'label' => __( 'Served until', 'wbw-qq-slug' ) ),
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
		return $bad ? sprintf( __( 'These sizes have no price and are shown without one: %s. Write them like this: Small: 8.50', 'wbw-qq-slug' ), implode( ', ', $bad ) ) : '';
	}

	/* ------------------------------------------------------------ settings */

	private static function designs() {
		return array(
			'list'   => __( 'Classic list', 'wbw-qq-slug' ),
			'photos' => __( 'List with small photos', 'wbw-qq-slug' ),
			'cards'  => __( 'Photo cards', 'wbw-qq-slug' ),
		);
	}

	public static function settings() {
		$columns = array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' );
		return array(
			'design' => array(
				'label'  => __( 'Menu', 'wbw-qq-slug' ),
				'fields' => array(
					'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Our menu', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'design'  => array( 'type' => 'choice', 'label' => __( 'Design', 'wbw-qq-slug' ), 'options' => self::designs(), 'default' => 'photos' ),
					'columns' => array( 'type' => 'choice', 'label' => __( 'Columns on a wide screen', 'wbw-qq-slug' ), 'options' => $columns, 'default' => '2' ),
					'filters' => array( 'type' => 'check', 'label' => __( 'Filters', 'wbw-qq-slug' ), 'text' => __( 'Visitors can search and tick what they eat', 'wbw-qq-slug' ), 'default' => 1 ),
					'sold'    => array( 'type' => 'check', 'label' => __( 'Sold out dishes', 'wbw-qq-slug' ), 'text' => __( 'Keep them on the menu, with a “Sold out” label', 'wbw-qq-slug' ), 'default' => 1 ),
					'contain' => array( 'type' => 'check', 'label' => __( 'Allergens', 'wbw-qq-slug' ), 'text' => __( 'Show the allergens under each dish', 'wbw-qq-slug' ), 'default' => 1 ),
					'print'   => array( 'type' => 'check', 'label' => __( 'Print', 'wbw-qq-slug' ), 'text' => __( 'Show a button that prints the menu', 'wbw-qq-slug' ), 'default' => 1 ),
					'note'    => array( 'type' => 'area', 'label' => __( 'Note under the menu', 'wbw-qq-slug' ), 'default' => __( 'Do you have an allergy? Please tell us before you order. Our kitchen handles many ingredients, so small traces are possible.', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
				),
			),
			'prices' => array(
				'label'  => __( 'Prices', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::currency_fields( '2' ) + array(
					'code' => array( 'type' => 'text', 'label' => __( 'Currency code', 'wbw-qq-slug' ), 'default' => 'USD', 'class' => 'small-text', 'upper' => true, 'max' => 3, 'pattern' => '/^[A-Z]{3}$/D', 'wrong' => __( 'Enter three letters, for example USD, EUR or BDT.', 'wbw-qq-slug' ), 'help' => __( 'Three letters for search engines, for example USD, EUR or BDT.', 'wbw-qq-slug' ) ),
				),
			),
			'pages'  => array(
				'label'  => __( 'Dish pages', 'wbw-qq-slug' ),
				'fields' => array(
					'links'  => array( 'type' => 'check', 'label' => __( 'Links', 'wbw-qq-slug' ), 'text' => __( 'Dish names on the menu open the page of the dish', 'wbw-qq-slug' ), 'default' => 1 ),
					'page'   => array( 'type' => 'page', 'label' => __( 'Page with your menu', 'wbw-qq-slug' ), 'help' => __( 'Each dish page then gets a link back to the menu.', 'wbw-qq-slug' ) ),
					'base'   => array( 'type' => 'text', 'label' => __( 'Address of dish pages', 'wbw-qq-slug' ), 'default' => 'dish', 'max' => 60, 'help' => __( 'The word before the name of the dish in the address. Change it before you share links: old addresses stop working.', 'wbw-qq-slug' ) ),
					'schema' => array( 'type' => 'check', 'label' => __( 'Search engines', 'wbw-qq-slug' ), 'text' => __( 'Add menu data (schema.org) to the page with the menu', 'wbw-qq-slug' ), 'default' => 1 ),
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
			'one'  => __( '%s dish', 'wbw-qq-slug' ),
			/* translators: %s: number of dishes */
			'many' => __( '%s dishes', 'wbw-qq-slug' ),
		);
	}

	/* ------------------------------------------------------------ reading */

	/** Lines such as "Small: 8.50" as pairs of name and price; the price is null when it cannot be read. */
	public static function sizes( $text ) {
		$out = array();
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $text ) ), 'strlen' ) as $line ) {
			$at    = strrpos( $line, ':' );
			$n     = false === $at ? null : WBWQQ_Kit::number( substr( $line, $at + 1 ) );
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
			$n               = WBWQQ_Records::get( $p->ID, 'position' );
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
			$status = WBWQQ_Records::get( $id, 'status' );
			if ( 'hidden' === $status || ( 'sold' === $status && ! WBWQQ_Kit::opt( 'sold' ) ) || ( '' !== $a['label'] && WBWQQ_Records::get( $id, 'label' ) !== $a['label'] ) ) {
				continue;
			}
			$dishes[ (int) WBWQQ_Records::get( $id, 'section' ) ][] = $id;
		}
		$out = array();
		foreach ( self::in_order( self::SECTION ) as $s ) {
			$menu = (string) WBWQQ_Records::get( $s, 'menu' );
			if ( empty( $dishes[ $s ] ) || ( '' !== $a['menu'] && ! self::same( $menu, $a['menu'] ) ) || ( '' !== $a['section'] && ! self::same( (string) WBWQQ_Records::get( $s, 'name' ), $a['section'] ) ) ) {
				continue;
			}
			$out[ $menu ][ $s ] = $dishes[ $s ];
		}
		return $out;
	}

	/** Mon–Fri, 11:30–14:30 */
	private static function served( $s ) {
		$days = array_map( 'intval', (array) WBWQQ_Records::get( $s, 'days' ) );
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
		$from = (string) WBWQQ_Records::get( $s, 'from' );
		$to   = (string) WBWQQ_Records::get( $s, 'to' );
		if ( $from && $to ) {
			$out[] = WBWQQ_Kit::hour( $from ) . '–' . WBWQQ_Kit::hour( $to );
		} elseif ( $from ) {
			/* translators: %s: time */
			$out[] = sprintf( __( 'from %s', 'wbw-qq-slug' ), WBWQQ_Kit::hour( $from ) );
		} elseif ( $to ) {
			/* translators: %s: time */
			$out[] = sprintf( __( 'until %s', 'wbw-qq-slug' ), WBWQQ_Kit::hour( $to ) );
		}
		return implode( ', ', $out );
	}

	/* ------------------------------------------------------------ the menu */

	public static function shortcodes() {
		$show = array( 'yes' => __( 'Yes', 'wbw-qq-slug' ), 'no' => __( 'No', 'wbw-qq-slug' ) );
		return array(
			'wbw_restaurant_menu' => array(
				'title'    => __( 'WBW Restaurant Menu', 'wbw-qq-slug' ),
				'about'    => __( 'Your food and drink menu with sections, prices, allergens and filters.', 'wbw-qq-slug' ),
				'icon'     => 'food',
				'words'    => array( 'food', 'restaurant', 'dish' ),
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_restaurant_menu menu="Lunch" design="photos" columns="2"]', '[wbw_restaurant_menu label="chef" design="cards" filters="no" title="Our favourites"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'menu'    => array( __( 'Only this menu', 'wbw-qq-slug' ), __( 'For example: Lunch', 'wbw-qq-slug' ) ),
					'section' => array( __( 'Only this section', 'wbw-qq-slug' ), __( 'For example: Starters', 'wbw-qq-slug' ) ),
					'label'   => array( __( 'Only dishes with this label', 'wbw-qq-slug' ), '', self::labels() ),
					'design'  => array( __( 'Design', 'wbw-qq-slug' ), '', self::designs() ),
					'columns' => array( __( 'Columns', 'wbw-qq-slug' ), '', array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' ) ),
					'filters' => array( __( 'Search and filters', 'wbw-qq-slug' ), '', $show ),
					'prices'  => array( __( 'Prices', 'wbw-qq-slug' ), '', $show ),
				),
			),
		);
	}

	public static function show( $atts ) {
		$atts   = array_map( 'strval', array_filter( (array) $atts, 'is_scalar' ) );
		$a      = array_map( 'trim', $atts ) + array_fill_keys( array( 'title', 'menu', 'section', 'label', 'design', 'columns', 'filters', 'prices' ), '' );
		$design = isset( self::designs()[ $a['design'] ] ) ? $a['design'] : WBWQQ_Kit::opt( 'design' );
		$cols   = in_array( $a['columns'], array( '1', '2', '3', '4' ), true ) ? $a['columns'] : WBWQQ_Kit::opt( 'columns' );
		$prices = WBWQQ_Kit::yes( $a['prices'], true );
		$form   = WBWQQ_Kit::yes( $a['filters'], WBWQQ_Kit::opt( 'filters' ) );
		$tree   = self::tree( $a );
		$n      = ++self::$count;
		$title  = WBWQQ_Kit::title( $a['title'], WBWQQ_Kit::opt( 'title' ) );
		$out    = WBWQQ_Kit::open( 'wbwqq-menu' ) . ( $title ? $title : '' );
		if ( ! $tree ) {
			return $out . '<p class="wbwqq-none">' . esc_html__( 'There is nothing on this menu yet.', 'wbw-qq-slug' ) . '</p>' . WBWQQ_Kit::hint( __( 'Add a section and a dish under Restaurant Menu, or check the menu and section names of this block.', 'wbw-qq-slug' ) ) . WBWQQ_Kit::close();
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
		$out .= '<p class="wbwqq-none" data-none' . ( $hit ? ' hidden' : '' ) . '>' . esc_html__( 'No dish matches. Untick something or try another word.', 'wbw-qq-slug' ) . '</p>';
		$m    = 0;
		foreach ( $tree as $menu => $sections ) {
			$seen = array_intersect( array_merge( ...array_values( $sections ) ), $hit );
			$out .= '<div class="wbwqq-part-menu" id="wbwqq-m' . $n . '-' . ( ++$m ) . '" data-menu' . ( $seen ? '' : ' hidden' ) . '>';
			if ( $many ) {
				$out .= '<h' . $level . ' class="wbwqq-menu-name">' . esc_html( '' === (string) $menu ? __( 'Menu', 'wbw-qq-slug' ) : $menu ) . '</h' . $level . '>';
			}
			foreach ( $sections as $s => $list ) {
				$out .= self::section( $n, $s, $list, $hit, $design, $cols, $prices, $level + ( $many ? 1 : 0 ) );
			}
			$out .= '</div>';
		}
		$note = WBWQQ_Kit::opt( 'note' );
		$out .= '' !== $note ? '<p class="wbwqq-note">' . nl2br( esc_html( $note ) ) . '</p>' : '';
		$out .= WBWQQ_Kit::opt( 'print' ) ? '<p class="wbwqq-acts">' . WBWQQ_Kit::print_button( __( 'Print the menu', 'wbw-qq-slug' ) ) . '</p>' : '';
		return $out . WBWQQ_Kit::close() . ( 1 === $n && WBWQQ_Kit::opt( 'schema' ) && ! is_admin() ? self::schema( $tree ) : '' );
	}

	/** What the visitor asked for in the address. Used without JavaScript. */
	private static function wanted( $live ) {
		$out = array( 's' => $live ? mb_substr( WBWQQ_Kit::get( 'wbwqq_s' ), 0, 100 ) : '', 'diet' => array(), 'no' => array() );
		foreach ( $live ? array( 'diet' => self::diets(), 'no' => self::allergens() ) : array() as $what => $list ) {
			foreach ( array_keys( $list ) as $key ) {
				if ( '' !== WBWQQ_Kit::get( 'wbwqq_' . $what . '_' . $key ) ) {
					$out[ $what ][] = $key;
				}
			}
		}
		return $out;
	}

	private static function words( $id ) {
		$text = array( WBWQQ_Records::get( $id, 'name' ), WBWQQ_Records::get( $id, 'about' ), WBWQQ_Records::get( $id, 'ingredients' ), WBWQQ_Records::show( $id, 'label' ) );
		return mb_strtolower( preg_replace( '/\s+/u', ' ', implode( ' ', $text ) ) );
	}

	private static function fits( $id, $want ) {
		$have = self::words( $id );
		foreach ( preg_split( '/\s+/u', mb_strtolower( $want['s'] ), -1, PREG_SPLIT_NO_EMPTY ) as $w ) {
			if ( false === mb_strpos( $have, $w ) ) {
				return false;
			}
		}
		return ! array_diff( $want['diet'], (array) WBWQQ_Records::get( $id, 'diet' ) ) && ! array_intersect( $want['no'], (array) WBWQQ_Records::get( $id, 'allergens' ) );
	}

	private static function form( $n, $ids, $want, $count ) {
		$used = array( 'diet' => array(), 'allergens' => array() );
		foreach ( $ids as $id ) {
			foreach ( $used as $key => $list ) {
				$used[ $key ] = array_merge( $list, array_diff( array_filter( (array) WBWQQ_Records::get( $id, $key ) ), $list ) );
			}
		}
		$base  = WBWQQ_Kit::address();
		$ticks = static function ( $what, $list, $legend, $class ) use ( $want ) {
			$out = '';
			foreach ( $list as $key => $label ) {
				$out .= '<label class="wbwqq-chip"><input type="checkbox" name="wbwqq_' . $what . '_' . esc_attr( $key ) . '" value="1" data-' . $what . '="' . esc_attr( $key ) . '"' . checked( in_array( $key, $want[ $what ], true ), true, false ) . '> <span>' . esc_html( $label ) . '</span></label>';
			}
			return $out ? '<fieldset class="wbwqq-chips ' . $class . '"><legend>' . esc_html( $legend ) . '</legend><div>' . $out . '</div></fieldset>' : '';
		};
		$dom = 'wbwqq-q' . $n;
		$out = '<form class="wbwqq-find" method="get" role="search" action="' . esc_url( $base ) . '" data-find>' . WBWQQ_Kit::query_fields( $base );
		$out .= '<div class="wbwqq-f"><label for="' . $dom . '">' . esc_html__( 'Search the menu', 'wbw-qq-slug' ) . '</label><input type="search" id="' . $dom . '" name="wbwqq_s" maxlength="100" value="' . esc_attr( $want['s'] ) . '" placeholder="' . esc_attr__( 'Dish or ingredient', 'wbw-qq-slug' ) . '"></div>';
		$out .= $ticks( 'diet', array_intersect_key( self::diets(), array_flip( $used['diet'] ) ), __( 'I eat', 'wbw-qq-slug' ), 'is-diet' );
		$no   = $ticks( 'no', array_intersect_key( self::allergens(), array_flip( $used['allergens'] ) ), __( 'Leave out dishes that contain', 'wbw-qq-slug' ), 'is-no' );
		if ( $no ) {
			$out .= '<details' . ( $want['no'] ? ' open' : '' ) . '><summary>' . esc_html__( 'Allergens', 'wbw-qq-slug' ) . '</summary>' . $no . '</details>';
		}
		$text = self::js_text();
		$busy = '' !== $want['s'] || $want['diet'] || $want['no'];
		return $out . '<p class="wbwqq-found"><span role="status" data-count>' . esc_html( sprintf( 1 === $count ? $text['one'] : $text['many'], number_format_i18n( $count ) ) ) . '</span> <button type="submit" class="wbwqq-btn is-small" data-go>' . esc_html__( 'Search', 'wbw-qq-slug' ) . '</button> <a href="' . esc_url( $base ) . '" data-clear' . ( $busy ? '' : ' hidden' ) . '>' . esc_html__( 'Show everything', 'wbw-qq-slug' ) . '</a></p></form>';
	}

	private static function nav( $n, $tree, $many ) {
		$out = '';
		$m   = 0;
		if ( $many ) {
			$out .= '<nav class="wbwqq-nav is-menus wbwqq-noprint" aria-label="' . esc_attr__( 'Menus', 'wbw-qq-slug' ) . '" data-menus><ul role="list">';
			foreach ( array_keys( $tree ) as $menu ) {
				$out .= '<li><a href="#wbwqq-m' . $n . '-' . ( ++$m ) . '">' . esc_html( '' === (string) $menu ? __( 'Menu', 'wbw-qq-slug' ) : $menu ) . '</a></li>';
			}
			return $out . '</ul></nav>';
		}
		$out .= '<nav class="wbwqq-nav wbwqq-noprint" aria-label="' . esc_attr__( 'Sections', 'wbw-qq-slug' ) . '"><ul role="list">';
		foreach ( array_keys( reset( $tree ) ) as $s ) {
			$out .= '<li><a href="#wbwqq-s' . $n . '-' . $s . '">' . esc_html( WBWQQ_Records::get( $s, 'name' ) ) . '</a></li>';
		}
		return $out . '</ul></nav>';
	}

	private static function section( $n, $s, $list, $hit, $design, $cols, $prices, $level ) {
		$level  = min( 5, $level );
		$about  = (string) WBWQQ_Records::get( $s, 'about' );
		$served = self::served( $s );
		$out    = '<section class="wbwqq-section" id="wbwqq-s' . $n . '-' . $s . '" data-section' . ( array_intersect( $list, $hit ) ? '' : ' hidden' ) . '><h' . $level . '>' . esc_html( WBWQQ_Records::get( $s, 'name' ) ) . '</h' . $level . '>';
		$out   .= $served ? '<p class="wbwqq-served">' . esc_html( $served ) . '</p>' : '';
		$out   .= '' !== $about ? '<p>' . nl2br( esc_html( $about ) ) . '</p>' : '';
		$out   .= '<ul class="wbwqq-dishes is-' . esc_attr( $design ) . ' wbwqq-c' . (int) $cols . '" role="list">';
		foreach ( $list as $id ) {
			$out .= self::dish( $id, $design, $prices, $level + 1, in_array( $id, $hit, true ) );
		}
		return $out . '</ul></section>';
	}

	private static function price( $id ) {
		$text  = (string) WBWQQ_Records::get( $id, 'price_text' );
		$price = WBWQQ_Records::get( $id, 'price' );
		$old   = WBWQQ_Records::get( $id, 'old_price' );
		$sizes = self::sizes( WBWQQ_Records::get( $id, 'sizes' ) );
		if ( $sizes ) {
			$out = '';
			foreach ( $sizes as $s ) {
				$out .= '<span class="wbwqq-size">' . esc_html( $s[0] ) . ( null === $s[1] ? '' : ' <b>' . esc_html( WBWQQ_Kit::money( $s[1] ) ) . '</b>' ) . '</span> ';
			}
			return '<p class="wbwqq-cost is-sizes">' . trim( $out ) . '</p>';
		}
		if ( '' !== $text ) {
			return '<p class="wbwqq-cost">' . esc_html( $text ) . '</p>';
		}
		if ( '' === $price ) {
			return '';
		}
		return '<p class="wbwqq-cost">' . ( '' !== $old && (float) $old > (float) $price ? '<s><span class="wbwqq-sr">' . esc_html__( 'Earlier price:', 'wbw-qq-slug' ) . ' </span>' . esc_html( WBWQQ_Kit::money( $old ) ) . '</s> ' : '' ) . '<b>' . esc_html( WBWQQ_Kit::money( $price ) ) . '</b></p>';
	}

	private static function badges( $id ) {
		$label = WBWQQ_Records::show( $id, 'label' );
		return ( 'sold' === WBWQQ_Records::get( $id, 'status' ) ? WBWQQ_Kit::badge( __( 'Sold out', 'wbw-qq-slug' ), 'plain' ) : '' ) . ( '' !== $label ? WBWQQ_Kit::badge( $label ) : '' );
	}

	/** Dietary labels, spice, calories and allergens in one small area. */
	private static function marks( $id ) {
		$out = '';
		foreach ( array_intersect_key( self::diets(), array_flip( array_filter( (array) WBWQQ_Records::get( $id, 'diet' ) ) ) ) as $label ) {
			$out .= '<li>' . esc_html( $label ) . '</li>';
		}
		$spice = (int) WBWQQ_Records::get( $id, 'spice' );
		if ( $spice ) {
			/* translators: %s: mild, medium or hot */
			$out .= '<li class="is-hot">' . esc_html( sprintf( __( 'Spice: %s', 'wbw-qq-slug' ), WBWQQ_Records::show( $id, 'spice' ) ) ) . '</li>';
		}
		$kcal = WBWQQ_Records::show( $id, 'calories' );
		$out .= '' !== $kcal ? '<li>' . esc_html( $kcal ) . '</li>' : '';
		return $out ? '<ul class="wbwqq-marks" role="list">' . $out . '</ul>' : '';
	}

	private static function contains( $id ) {
		$text = WBWQQ_Kit::opt( 'contain' ) && WBWQQ_Records::get( $id, 'allergens' ) ? WBWQQ_Records::show( $id, 'allergens' ) : '';
		/* translators: %s: list of allergens */
		return '' !== $text ? '<p class="wbwqq-contains">' . esc_html( sprintf( __( 'Contains: %s', 'wbw-qq-slug' ), $text ) ) . '</p>' : '';
	}

	private static function dish( $id, $design, $prices, $level, $on ) {
		$level = min( 6, $level );
		$name  = esc_html( WBWQQ_Records::get( $id, 'name' ) );
		$about = (string) WBWQQ_Records::get( $id, 'about' );
		$pic   = '';
		$thumb = (int) get_post_thumbnail_id( $id );
		if ( 'cards' === $design ) {
			$pic = '<div class="wbwqq-pic">' . ( $thumb ? wp_get_attachment_image( $thumb, 'medium_large', false, array( 'alt' => '', 'sizes' => '(max-width: 600px) 100vw, 400px' ) ) : self::drawing() ) . '</div>';
		} elseif ( 'photos' === $design && $thumb ) {
			$pic = '<div class="wbwqq-pic">' . wp_get_attachment_image( $thumb, 'medium', false, array( 'alt' => '', 'sizes' => '110px' ) ) . '</div>';
		}
		if ( WBWQQ_Kit::opt( 'links' ) ) {
			$name = '<a href="' . esc_url( get_permalink( $id ) ) . '">' . $name . '</a>';
		}
		$badge = self::badges( $id );
		$out   = '<li class="wbwqq-dish' . ( 'sold' === WBWQQ_Records::get( $id, 'status' ) ? ' is-sold' : '' ) . '" data-dish data-words="' . esc_attr( self::words( $id ) ) . '" data-diet="' . esc_attr( implode( ' ', array_filter( (array) WBWQQ_Records::get( $id, 'diet' ) ) ) ) . '" data-has="' . esc_attr( implode( ' ', array_filter( (array) WBWQQ_Records::get( $id, 'allergens' ) ) ) ) . '"' . ( $on ? '' : ' hidden' ) . '>' . $pic . '<div class="wbwqq-what">';
		$out  .= '<div class="wbwqq-line"><h' . $level . '>' . $name . '</h' . $level . '>' . ( $prices ? '<i aria-hidden="true"></i>' . self::price( $id ) : '' ) . '</div>';
		$out  .= $badge ? '<p class="wbwqq-badges">' . $badge . '</p>' : '';
		$out  .= '' !== $about ? '<p class="wbwqq-about">' . nl2br( esc_html( $about ) ) . '</p>' : '';
		return $out . self::marks( $id ) . self::contains( $id ) . '</div></li>';
	}

	/* ------------------------------------------------------------ one dish */

	public static function single( $id, $content ) {
		$name  = WBWQQ_Kit::name( $id );
		$about = (string) WBWQQ_Records::get( $id, 'about' );
		$s     = (int) WBWQQ_Records::get( $id, 'section' );
		$badge = self::badges( $id );
		$thumb = (int) get_post_thumbnail_id( $id );
		$out   = WBWQQ_Kit::open( 'wbwqq-one' ) . WBWQQ_Single::back_link( (int) WBWQQ_Kit::opt( 'page' ), __( 'Back to the menu', 'wbw-qq-slug' ) );
		if ( 'hidden' === WBWQQ_Records::get( $id, 'status' ) ) {
			$out .= '<p class="wbwqq-say">' . esc_html__( 'This dish is not on the menu at the moment.', 'wbw-qq-slug' ) . '</p>';
		}
		$out .= '<div class="' . ( $thumb ? 'wbwqq-cols' : '' ) . '">' . ( $thumb ? '<div class="wbwqq-main">' . wp_get_attachment_image( $thumb, 'large', false, array( 'alt' => trim( (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) ) ? trim( (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) ) : $name, 'loading' => 'eager' ) ) . '</div>' : '' ) . '<div>';
		$out .= $s && 'publish' === get_post_status( $s ) ? '<p class="wbwqq-served">' . esc_html( WBWQQ_Kit::name( $s ) ) . '</p>' : '';
		$out .= self::price( $id ) . ( $badge ? '<p class="wbwqq-badges">' . $badge . '</p>' : '' );
		$out .= '' !== $about ? '<p class="wbwqq-about">' . nl2br( esc_html( $about ) ) . '</p>' : '';
		$out .= self::marks( $id ) . '</div></div>';
		$out .= WBWQQ_Single::specs( WBWQQ_Records::rows( $id, array( 'ingredients', 'allergens' ) ), __( 'What is in it', 'wbw-qq-slug' ) );
		$note = WBWQQ_Kit::opt( 'note' );
		return $out . ( '' !== $note ? '<p class="wbwqq-note">' . nl2br( esc_html( $note ) ) . '</p>' : '' ) . WBWQQ_Kit::close() . ( '' !== trim( $content ) ? $content : '' );
	}

	/* ------------------------------------------------------------ search engines */

	private static function schema( $tree ) {
		$diet  = array( 'vegetarian' => 'VegetarianDiet', 'vegan' => 'VeganDiet', 'halal' => 'HalalDiet', 'kosher' => 'KosherDiet', 'nogluten' => 'GlutenFreeDiet', 'nomilk' => 'LowLactoseDiet', 'lowcal' => 'LowCalorieDiet' );
		$menus = array();
		$offer = static function ( $price, $name = '' ) {
			return array_filter( array( '@type' => 'Offer', 'name' => $name, 'price' => number_format( (float) $price, 2, '.', '' ), 'priceCurrency' => WBWQQ_Kit::opt( 'code' ) ) );
		};
		foreach ( $tree as $menu => $sections ) {
			$parts = array();
			foreach ( $sections as $s => $list ) {
				$items = array();
				foreach ( $list as $id ) {
					$price  = WBWQQ_Records::get( $id, 'price' );
					$offers = array();
					foreach ( self::sizes( WBWQQ_Records::get( $id, 'sizes' ) ) as $size ) {
						if ( null !== $size[1] ) {
							$offers[] = $offer( $size[1], $size[0] );
						}
					}
					if ( ! $offers && '' !== $price && '' === (string) WBWQQ_Records::get( $id, 'price_text' ) ) {
						$offers = $offer( $price );
					}
					$suits = array();
					foreach ( array_intersect_key( $diet, array_flip( array_filter( (array) WBWQQ_Records::get( $id, 'diet' ) ) ) ) as $d ) {
						$suits[] = 'https://schema.org/' . $d;
					}
					$kcal    = WBWQQ_Records::get( $id, 'calories' );
					$items[] = array_filter(
						array(
							'@type'           => 'MenuItem',
							'name'            => WBWQQ_Records::get( $id, 'name' ),
							'description'     => WBWQQ_Records::get( $id, 'about' ),
							'image'           => (string) get_the_post_thumbnail_url( $id, 'large' ),
							'offers'          => $offers,
							'suitableForDiet' => $suits,
							'nutrition'       => '' === $kcal ? '' : array( '@type' => 'NutritionInformation', 'calories' => $kcal . ' calories' ),
						)
					);
				}
				$parts[] = array_filter( array( '@type' => 'MenuSection', 'name' => WBWQQ_Records::get( $s, 'name' ), 'description' => WBWQQ_Records::get( $s, 'about' ), 'hasMenuItem' => $items ) );
			}
			$menus[] = array( '@type' => 'Menu', 'name' => '' === (string) $menu ? __( 'Menu', 'wbw-qq-slug' ) : (string) $menu, 'hasMenuSection' => $parts );
		}
		return '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $menus ), JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::show( array( 'columns' => '1' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set your currency', 'wbw-qq-slug' ), __( 'On the Prices tab, choose your currency sign and its place.', 'wbw-qq-slug' ) ),
			array( __( 'Add sections', 'wbw-qq-slug' ), __( 'Restaurant Menu → Sections → Add: Section. For example Starters, Main courses and Desserts. Type a menu name if you have several menus.', 'wbw-qq-slug' ) ),
			array( __( 'Add dishes', 'wbw-qq-slug' ), __( 'Restaurant Menu → Add: Dish. Choose the section, type the price and tick what is in it. Choose the photo on the right. Or fill in the CSV template under Import / Export.', 'wbw-qq-slug' ) ),
			array( __( 'Show the menu', 'wbw-qq-slug' ), __( 'Add the “WBW Restaurant Menu” block or the shortcode to a page.', 'wbw-qq-slug' ) ),
			array( __( 'Choose that page', 'wbw-qq-slug' ), __( 'On the Dish pages tab, choose the page with your menu. Dish pages then link back to it.', 'wbw-qq-slug' ) ),
			array( __( 'Sold out today?', 'wbw-qq-slug' ), __( 'Change Availability of the dish to Sold out. It stays on the menu with a label, or leaves it if you like.', 'wbw-qq-slug' ) ),
		);
	}
}
