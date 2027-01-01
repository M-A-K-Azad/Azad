<?php
/**
 * Allergen table: which dishes contain the 14 main allergens and which may contain traces, a filter for guests and a print version.
 *
 * @package WBWAT
 */

defined( 'ABSPATH' ) || exit;

class WBWAT_Plugin {

	const ITEM = 'wbwat_dish';

	/** Dishes and sections of WBW Restaurant Menu, when it is installed. */
	const DISH    = 'wbwrm_dish';
	const SECTION = 'wbwrm_section';

	private static $hooks = array();
	private static $rows  = null;

	public static function init() {
		if ( is_admin() ) {
			add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ), 20 );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		}
		foreach ( array( 'save_post', 'deleted_post', 'trashed_post', 'untrashed_post' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'forget' ) );
		}
	}

	/** A dish was changed: the rows are made again. */
	public static function forget( $id ) {
		if ( in_array( get_post_type( $id ), array( self::ITEM, self::DISH, self::SECTION ), true ) ) {
			self::$rows = null;
		}
	}

	public static function menu() {
		return __( 'Allergen Table', 'wbw-restaurant-allergen-table' );
	}

	public static function icon() {
		return 'dashicons-warning';
	}

	public static function about() {
		return __( 'Which dishes contain the 14 main allergens and which may contain traces, in one chart for your guests.', 'wbw-restaurant-allergen-table' );
	}

	public static function colours() {
		return array( '#0f766e', __( 'Sage', 'wbw-restaurant-allergen-table' ) );
	}

	public static function presets() {
		return array(
			__( 'Red Wine', 'wbw-restaurant-allergen-table' ) => array( '#9f1239', '#ffffff', '#111827' ),
			__( 'Olive', 'wbw-restaurant-allergen-table' )    => array( '#4d5d1e', '#fffdf5', '#1f2410' ),
			__( 'Saffron', 'wbw-restaurant-allergen-table' )  => array( '#b45309', '#ffffff', '#1c1917' ),
			__( 'Night', 'wbw-restaurant-allergen-table' )    => array( '#5eead4', '#111827', '#f3f4f6' ),
		);
	}

	/** A wheat ear, for the preview. */
	public static function drawing() {
		return '<svg class="wbwat-car" viewBox="0 0 120 60" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M60 56V10M60 20c-8-2-12-8-12-14 8 2 12 8 12 14zM60 20c8-2 12-8 12-14-8 2-12 8-12 14zM60 34c-8-2-12-8-12-14 8 2 12 8 12 14zM60 34c8-2 12-8 12-14-8 2-12 8-12 14zM60 48c-8-2-12-8-12-14 8 2 12 8 12 14zM60 48c8-2 12-8 12-14-8 2-12 8-12 14z"/></g></svg>';
	}

	/* ------------------------------------------------------------ lists */

	/** The 14 allergens of EU rule 1169/2011, with the same keys as in WBW Restaurant Menu. */
	public static function allergens() {
		return array(
			'gluten'    => __( 'Gluten', 'wbw-restaurant-allergen-table' ),
			'crustacea' => __( 'Crustaceans', 'wbw-restaurant-allergen-table' ),
			'egg'       => __( 'Eggs', 'wbw-restaurant-allergen-table' ),
			'fish'      => __( 'Fish', 'wbw-restaurant-allergen-table' ),
			'peanut'    => __( 'Peanuts', 'wbw-restaurant-allergen-table' ),
			'soy'       => __( 'Soy', 'wbw-restaurant-allergen-table' ),
			'milk'      => __( 'Milk', 'wbw-restaurant-allergen-table' ),
			'nuts'      => __( 'Tree nuts', 'wbw-restaurant-allergen-table' ),
			'celery'    => __( 'Celery', 'wbw-restaurant-allergen-table' ),
			'mustard'   => __( 'Mustard', 'wbw-restaurant-allergen-table' ),
			'sesame'    => __( 'Sesame', 'wbw-restaurant-allergen-table' ),
			'sulphites' => __( 'Sulphites', 'wbw-restaurant-allergen-table' ),
			'lupin'     => __( 'Lupin', 'wbw-restaurant-allergen-table' ),
			'molluscs'  => __( 'Molluscs', 'wbw-restaurant-allergen-table' ),
		);
	}

	/** The same keys as in WBW Restaurant Menu. */
	public static function diets() {
		return array(
			'vegetarian' => __( 'Vegetarian', 'wbw-restaurant-allergen-table' ),
			'vegan'      => __( 'Vegan', 'wbw-restaurant-allergen-table' ),
			'halal'      => __( 'Halal', 'wbw-restaurant-allergen-table' ),
			'kosher'     => __( 'Kosher', 'wbw-restaurant-allergen-table' ),
			'nogluten'   => __( 'Gluten-free', 'wbw-restaurant-allergen-table' ),
			'nomilk'     => __( 'Dairy-free', 'wbw-restaurant-allergen-table' ),
			'nonuts'     => __( 'Nut-free', 'wbw-restaurant-allergen-table' ),
		);
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$types = array(
			self::ITEM => array(
				'one'     => __( 'Dish', 'wbw-restaurant-allergen-table' ),
				'many'    => __( 'Dishes', 'wbw-restaurant-allergen-table' ),
				'title'   => array( 'name' ),
				'csv'     => 'both',
				'intro'   => __( 'Tick what the dish contains, and what it may contain as traces, for example because it is fried in the same oil. Tick “Contains none” for a dish without any of the 14 allergens, so guests do not see “Ask us”.', 'wbw-restaurant-allergen-table' ),
				'columns' => array(
					'state' => __( 'Allergens', 'wbw-restaurant-allergen-table' ),
				),
				'groups'  => array(
					'dish'  => __( 'Dish', 'wbw-restaurant-allergen-table' ),
					'food'  => __( 'Allergens', 'wbw-restaurant-allergen-table' ),
					'check' => __( 'Checked', 'wbw-restaurant-allergen-table' ),
				),
				'fields'  => array(
					'name'      => array( 'group' => 'dish', 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-allergen-table' ), 'required' => true, 'max' => 120 ),
					'part'      => array( 'group' => 'dish', 'type' => 'text', 'label' => __( 'Part of the menu', 'wbw-restaurant-allergen-table' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true, 'help' => __( 'For example: Starters. The table shows the dishes by part.', 'wbw-restaurant-allergen-table' ) ),
					'position'  => array( 'group' => 'dish', 'type' => 'whole', 'label' => __( 'Place in the part', 'wbw-restaurant-allergen-table' ), 'max' => 9999, 'help' => __( '1 comes first. Empty comes last, by name.', 'wbw-restaurant-allergen-table' ) ),
					'dish'      => array( 'group' => 'dish', 'type' => 'post', 'post_type' => self::DISH, 'label' => __( 'Dish from your menu', 'wbw-restaurant-allergen-table' ), 'help' => __( 'Optional. Needs WBW Restaurant Menu. This entry then takes the place of that dish in the table, for example to add traces. When you tick nothing under Contains, the allergens of the dish in the menu are used.', 'wbw-restaurant-allergen-table' ) ),
					'allergens' => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Contains', 'wbw-restaurant-allergen-table' ), 'options' => self::allergens() ),
					'traces'    => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'May contain traces of', 'wbw-restaurant-allergen-table' ), 'options' => self::allergens() ),
					'none'      => array( 'group' => 'food', 'type' => 'check', 'label' => __( 'None', 'wbw-restaurant-allergen-table' ), 'text' => __( 'Contains none of the 14 allergens', 'wbw-restaurant-allergen-table' ) ),
					'diet'      => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Suitable for', 'wbw-restaurant-allergen-table' ), 'options' => self::diets() ),
					'note'      => array( 'group' => 'food', 'type' => 'text', 'label' => __( 'Note for guests', 'wbw-restaurant-allergen-table' ), 'max' => 160, 'help' => __( 'For example: Also served without croutons, then without gluten.', 'wbw-restaurant-allergen-table' ) ),
					'checked'   => array( 'group' => 'check', 'type' => 'date', 'label' => __( 'Last checked', 'wbw-restaurant-allergen-table' ), 'column' => true, 'help' => __( 'The day the recipe and the labels of its products were last checked. The overview reminds you when it is long ago.', 'wbw-restaurant-allergen-table' ) ),
					'by'        => array( 'group' => 'check', 'type' => 'text', 'label' => __( 'Checked by', 'wbw-restaurant-allergen-table' ), 'max' => 80, 'help' => __( 'Only in the dashboard.', 'wbw-restaurant-allergen-table' ) ),
				),
			),
		);
		return $types;
	}

	/** Tells what guests will see when something is missing or does not fit. */
	public static function saved( $id, $type, $values, $old ) {
		if ( self::ITEM !== $type ) {
			return '';
		}
		$has  = array_filter( (array) $values['allergens'] );
		$tr   = array_filter( (array) $values['traces'] );
		$say  = array();
		if ( ! $has && ! $tr && ! $values['none'] ) {
			$say[] = __( 'No allergen is ticked, so guests see “Ask us” for this dish. Tick what it contains, or “Contains none of the 14 allergens”.', 'wbw-restaurant-allergen-table' );
		}
		if ( $values['none'] && $has ) {
			$say[] = __( '“Contains none” is ticked together with allergens. The ticked allergens are shown.', 'wbw-restaurant-allergen-table' );
		}
		$both = array_intersect( $has, $tr );
		if ( $both ) {
			/* translators: %s: allergens */
			$say[] = sprintf( __( 'Ticked both as contained and as traces: %s. It is shown as contained.', 'wbw-restaurant-allergen-table' ), implode( ', ', array_intersect_key( self::allergens(), array_flip( $both ) ) ) );
		}
		if ( '' === (string) $values['checked'] ) {
			$say[] = __( 'Fill in “Last checked” when you have checked the recipe, so the overview can remind you to check it again.', 'wbw-restaurant-allergen-table' );
		}
		return implode( ' ', $say );
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		return array(
			'show'  => array(
				'label'  => __( 'Table', 'wbw-restaurant-allergen-table' ),
				'fields' => array(
					'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-restaurant-allergen-table' ), 'default' => __( 'Allergens in our dishes', 'wbw-restaurant-allergen-table' ), 'help' => __( 'Leave empty to hide it.', 'wbw-restaurant-allergen-table' ) ),
					'intro'   => array( 'type' => 'area', 'label' => __( 'Text above the table', 'wbw-restaurant-allergen-table' ), 'default' => __( 'Which of the 14 main allergens each dish contains. Please tell us about your allergy before you order.', 'wbw-restaurant-allergen-table' ) ),
					'columns' => array( 'type' => 'choice', 'label' => __( 'Allergen columns', 'wbw-restaurant-allergen-table' ), 'default' => 'used', 'options' => array( 'used' => __( 'Only allergens that are in a dish', 'wbw-restaurant-allergen-table' ), 'all' => __( 'All 14 allergens', 'wbw-restaurant-allergen-table' ) ) ),
					'marks'   => array( 'type' => 'choice', 'label' => __( 'Marks in the table', 'wbw-restaurant-allergen-table' ), 'default' => 'dots', 'options' => array( 'dots' => __( '● contains, ○ may contain traces', 'wbw-restaurant-allergen-table' ), 'words' => __( 'The words “Yes” and “Traces”', 'wbw-restaurant-allergen-table' ) ) ),
					'traces'  => array( 'type' => 'check', 'label' => __( 'Traces', 'wbw-restaurant-allergen-table' ), 'text' => __( 'Show what a dish may contain as traces', 'wbw-restaurant-allergen-table' ), 'default' => 1 ),
					'diet'    => array( 'type' => 'check', 'label' => __( 'Suitable for', 'wbw-restaurant-allergen-table' ), 'text' => __( 'Show a column with vegetarian, vegan and other labels', 'wbw-restaurant-allergen-table' ), 'default' => 1 ),
					'filter'  => array( 'type' => 'check', 'label' => __( 'Filter', 'wbw-restaurant-allergen-table' ), 'text' => __( 'Guests tick their allergies, and dishes with them are hidden', 'wbw-restaurant-allergen-table' ), 'default' => 1 ),
					'print'   => array( 'type' => 'check', 'label' => __( 'Print', 'wbw-restaurant-allergen-table' ), 'text' => __( 'Show a button to print the table', 'wbw-restaurant-allergen-table' ), 'default' => 1 ),
					'updated' => array( 'type' => 'check', 'label' => __( 'Date', 'wbw-restaurant-allergen-table' ), 'text' => __( 'Show the date of the last change under the table', 'wbw-restaurant-allergen-table' ), 'default' => 1 ),
					'note'    => array( 'type' => 'area', 'label' => __( 'Text under the table', 'wbw-restaurant-allergen-table' ), 'default' => __( 'Our kitchen handles all 14 allergens, so small traces cannot be ruled out. Recipes can change; our staff will gladly help you.', 'wbw-restaurant-allergen-table' ) ),
				),
			),
			'dishes' => array(
				'label'  => __( 'Dishes', 'wbw-restaurant-allergen-table' ),
				'fields' => array(
					'source' => array( 'type' => 'choice', 'label' => __( 'Dishes in the table', 'wbw-restaurant-allergen-table' ), 'default' => 'both', 'options' => array( 'both' => __( 'My dishes here and the dishes of WBW Restaurant Menu', 'wbw-restaurant-allergen-table' ), 'own' => __( 'Only my dishes here', 'wbw-restaurant-allergen-table' ), 'menu' => __( 'Only the dishes of WBW Restaurant Menu', 'wbw-restaurant-allergen-table' ) ), 'help' => __( 'Dishes of the menu appear when WBW Restaurant Menu is active. Dishes marked “Not on the menu now” are left out.', 'wbw-restaurant-allergen-table' ) ),
					'empty'  => array( 'type' => 'choice', 'label' => __( 'Menu dish without allergens', 'wbw-restaurant-allergen-table' ), 'default' => 'ask', 'options' => array( 'ask' => __( 'Show “Ask us”', 'wbw-restaurant-allergen-table' ), 'none' => __( 'Show it as free of the 14 allergens', 'wbw-restaurant-allergen-table' ) ), 'help' => __( 'WBW Restaurant Menu cannot tell an empty list from a dish without allergens. Choose “free” only when you have ticked the allergens of every dish there.', 'wbw-restaurant-allergen-table' ) ),
					'order'  => array( 'type' => 'lines', 'label' => __( 'Order of the parts', 'wbw-restaurant-allergen-table' ), 'help' => __( 'One part on each line, for example Starters, then Main courses. Parts that are not in the list come after them, by name.', 'wbw-restaurant-allergen-table' ) ),
					'ask'    => array( 'type' => 'text', 'label' => __( 'Text for a dish without allergen information', 'wbw-restaurant-allergen-table' ), 'default' => __( 'Ask us', 'wbw-restaurant-allergen-table' ), 'max' => 40 ),
					'months' => array( 'type' => 'whole', 'label' => __( 'Check again after', 'wbw-restaurant-allergen-table' ), 'default' => 6, 'unit' => __( 'months', 'wbw-restaurant-allergen-table' ), 'max' => 60, 'help' => __( 'The overview in the dashboard lists dishes not checked for so long. 0: no reminder.', 'wbw-restaurant-allergen-table' ) ),
				),
			),
		);
	}

	public static function js_text() {
		return array(
			/* translators: 1: dishes shown, 2: all dishes */
			'shown' => __( '%1$s of %2$s dishes are shown.', 'wbw-restaurant-allergen-table' ),
			'all'   => __( 'All dishes are shown.', 'wbw-restaurant-allergen-table' ),
		);
	}

	/* ------------------------------------------------------------ the rows */

	private static function menu_on() {
		return post_type_exists( self::DISH ) && 'own' !== WBWAT_Kit::opt( 'source' );
	}

	private static function list_of( $v ) {
		return array_values( array_intersect( array_keys( self::allergens() ), array_filter( (array) $v ) ) );
	}

	/** Place of a part in the order of the settings, or a big number. */
	private static function part_place( $name ) {
		static $order = null;
		if ( null === $order ) {
			$order = array();
			foreach ( preg_split( '/\R/', (string) WBWAT_Kit::opt( 'order' ) ) as $i => $line ) {
				$line = trim( $line );
				if ( '' !== $line && ! isset( $order[ strtolower( $line ) ] ) ) {
					$order[ strtolower( $line ) ] = $i;
				}
			}
		}
		$key = strtolower( trim( (string) $name ) );
		return isset( $order[ $key ] ) ? $order[ $key ] : 1000;
	}

	/**
	 * Every dish of the table, sorted by part and place.
	 *
	 * @return array of arrays: id, edit, name, part, sort, pos, has, traces, state (known, none, ask), diet, note, checked, changed, from (own or menu).
	 */
	public static function rows() {
		if ( null !== self::$rows ) {
			return self::$rows;
		}
		$rows  = array();
		$taken = array();
		if ( 'menu' !== WBWAT_Kit::opt( 'source' ) ) {
			$ids = get_posts( array( 'post_type' => self::ITEM, 'post_status' => 'publish', 'numberposts' => 1000, 'fields' => 'ids', 'no_found_rows' => true ) );
			foreach ( $ids as $id ) {
				$v    = WBWAT_Records::all( $id );
				$has  = self::list_of( $v['allergens'] );
				$tr   = array_values( array_diff( self::list_of( $v['traces'] ), $has ) );
				$dish = (int) $v['dish'];
				$dish = $dish && self::DISH === get_post_type( $dish ) ? $dish : 0;
				if ( $dish ) {
					$taken[ $dish ] = true;
					// Nothing ticked as contained here: what the menu says the dish contains still counts.
					if ( ! $has && ! $v['none'] ) {
						$has = self::list_of( get_post_meta( $dish, '_wbwrm_allergens', true ) );
						$tr  = array_values( array_diff( $tr, $has ) );
					}
					if ( ! array_filter( (array) $v['diet'] ) ) {
						$v['diet'] = get_post_meta( $dish, '_wbwrm_diet', true );
					}
				}
				$part   = '' !== trim( (string) $v['part'] ) ? trim( (string) $v['part'] ) : ( $dish ? self::section_name( $dish ) : '' );
				$rows[] = array(
					'id'      => $id,
					'name'    => (string) $v['name'],
					'part'    => $part,
					'sort'    => self::part_place( $part ),
					'pos'     => '' === (string) $v['position'] ? 99999 : (int) $v['position'],
					'has'     => $has,
					'traces'  => $tr,
					'state'   => $has || $tr ? 'known' : ( $v['none'] ? 'none' : 'ask' ),
					'diet'    => array_values( array_intersect( array_keys( self::diets() ), array_filter( (array) $v['diet'] ) ) ),
					'note'    => (string) $v['note'],
					'checked' => (string) $v['checked'],
					'changed' => (string) get_post_modified_time( 'Y-m-d', false, $id ),
					'from'    => 'own',
				);
			}
		}
		if ( self::menu_on() ) {
			$ids = get_posts( array( 'post_type' => self::DISH, 'post_status' => 'publish', 'numberposts' => 2000, 'fields' => 'ids', 'no_found_rows' => true ) );
			foreach ( $ids as $id ) {
				if ( isset( $taken[ $id ] ) || 'hidden' === get_post_meta( $id, '_wbwrm_status', true ) ) {
					continue;
				}
				$has     = self::list_of( get_post_meta( $id, '_wbwrm_allergens', true ) );
				$section = (int) get_post_meta( $id, '_wbwrm_section', true );
				$part    = self::section_name( $id );
				$spos    = $section ? get_post_meta( $section, '_wbwrm_position', true ) : '';
				$pos     = get_post_meta( $id, '_wbwrm_position', true );
				$place   = self::part_place( $part );
				$rows[]  = array(
					'id'      => $id,
					'name'    => (string) ( get_post_meta( $id, '_wbwrm_name', true ) ? get_post_meta( $id, '_wbwrm_name', true ) : get_the_title( $id ) ),
					'part'    => $part,
					'sort'    => 1000 === $place && '' !== (string) $spos ? 500 + (int) $spos : $place,
					'pos'     => '' === (string) $pos ? 99999 : (int) $pos,
					'has'     => $has,
					'traces'  => array(),
					'state'   => $has ? 'known' : ( 'none' === WBWAT_Kit::opt( 'empty' ) ? 'none' : 'ask' ),
					'diet'    => array_values( array_intersect( array_keys( self::diets() ), array_filter( (array) get_post_meta( $id, '_wbwrm_diet', true ) ) ) ),
					'note'    => '',
					'checked' => '',
					'changed' => (string) get_post_modified_time( 'Y-m-d', false, $id ),
					'from'    => 'menu',
				);
			}
		}
		// One place for each part, so a part of the menu and the same part here stay together.
		$place = array();
		foreach ( $rows as $r ) {
			$k           = strtolower( $r['part'] );
			$place[ $k ] = isset( $place[ $k ] ) ? min( $place[ $k ], $r['sort'] ) : $r['sort'];
		}
		foreach ( $rows as $i => $r ) {
			$rows[ $i ]['sort'] = $place[ strtolower( $r['part'] ) ];
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				foreach ( array( 'sort', 'part', 'pos', 'name' ) as $k ) {
					$c = is_int( $a[ $k ] ) ? $a[ $k ] - $b[ $k ] : strnatcasecmp( $a[ $k ], $b[ $k ] );
					if ( 0 !== $c ) {
						return $c;
					}
				}
				return $a['id'] - $b['id'];
			}
		);
		self::$rows = $rows;
		return $rows;
	}

	/** The name of the section of a menu dish. */
	private static function section_name( $dish ) {
		$s = (int) get_post_meta( $dish, '_wbwrm_section', true );
		if ( ! $s || 'publish' !== get_post_status( $s ) ) {
			return '';
		}
		$name = get_post_meta( $s, '_wbwrm_name', true );
		return (string) ( $name ? $name : get_the_title( $s ) );
	}

	/** Rows of some parts only: "Starters, Desserts". */
	private static function of_parts( $rows, $parts ) {
		$want = array_filter( array_map( 'strtolower', array_map( 'trim', explode( ',', (string) $parts ) ) ) );
		if ( ! $want ) {
			return $rows;
		}
		return array_values(
			array_filter(
				$rows,
				static function ( $r ) use ( $want ) {
					return in_array( strtolower( $r['part'] ), $want, true );
				}
			)
		);
	}

	/** Allergens for the columns: all, or those in a dish of these rows. */
	private static function columns( $rows, $all ) {
		$list = self::allergens();
		if ( $all ) {
			return $list;
		}
		$used  = array();
		$trace = WBWAT_Kit::opt( 'traces' );
		foreach ( $rows as $r ) {
			$used = array_merge( $used, $r['has'], $trace ? $r['traces'] : array() );
		}
		return array_intersect_key( $list, array_flip( $used ) );
	}

	/* ------------------------------------------------------------ on the page */

	public static function shortcodes() {
		$words = array( 'allergens', 'allergy', 'restaurant', 'menu' );
		$yes   = array( '' => __( 'As in the settings', 'wbw-restaurant-allergen-table' ), 'yes' => __( 'Yes', 'wbw-restaurant-allergen-table' ), 'no' => __( 'No', 'wbw-restaurant-allergen-table' ) );
		return array(
			'wbw_allergen_table' => array(
				'title'    => __( 'WBW Allergen Table', 'wbw-restaurant-allergen-table' ),
				'about'    => __( 'A chart of all dishes and the 14 allergens, with a filter for guests and a print button.', 'wbw-restaurant-allergen-table' ),
				'icon'     => 'editor-table',
				'words'    => $words,
				'call'     => array( __CLASS__, 'table' ),
				'examples' => array( '[wbw_allergen_table part="Starters, Main courses"]', '[wbw_allergen_table columns="all" filter="no"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-restaurant-allergen-table' ), __( 'Type none to hide it.', 'wbw-restaurant-allergen-table' ) ),
					'part'    => array( __( 'Parts of the menu', 'wbw-restaurant-allergen-table' ), __( 'One part, or several with commas. Empty: all.', 'wbw-restaurant-allergen-table' ) ),
					'columns' => array( __( 'Allergen columns', 'wbw-restaurant-allergen-table' ), '', array( '' => __( 'As in the settings', 'wbw-restaurant-allergen-table' ), 'used' => __( 'Only allergens that are in a dish', 'wbw-restaurant-allergen-table' ), 'all' => __( 'All 14 allergens', 'wbw-restaurant-allergen-table' ) ) ),
					'filter'  => array( __( 'Filter', 'wbw-restaurant-allergen-table' ), '', $yes ),
					'print'   => array( __( 'Print button', 'wbw-restaurant-allergen-table' ), '', $yes ),
				),
			),
			'wbw_allergen_list'  => array(
				'title'    => __( 'WBW Allergen List', 'wbw-restaurant-allergen-table' ),
				'about'    => __( 'Each dish with its allergens in words, easy to read on a phone.', 'wbw-restaurant-allergen-table' ),
				'icon'     => 'list-view',
				'words'    => $words,
				'call'     => array( __CLASS__, 'words_list' ),
				'examples' => array( '[wbw_allergen_list part="Desserts"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-restaurant-allergen-table' ), __( 'Type none to hide it.', 'wbw-restaurant-allergen-table' ) ),
					'part'  => array( __( 'Parts of the menu', 'wbw-restaurant-allergen-table' ), __( 'One part, or several with commas. Empty: all.', 'wbw-restaurant-allergen-table' ) ),
				),
			),
		);
	}

	private static function atts( $atts, $keys ) {
		return array_map( 'strval', array_filter( (array) $atts, 'is_scalar' ) ) + array_fill_keys( $keys, '' );
	}

	/** Allergens a guest asked to leave out, from the address (without JavaScript). */
	private static function asked() {
		$out = array();
		$raw = isset( $_GET['wbwat_no'] ) ? wp_unslash( $_GET['wbwat_no'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- a filter, checked against the list.
		foreach ( (array) $raw as $k ) {
			if ( is_string( $k ) && isset( self::allergens()[ $k ] ) ) {
				$out[] = $k;
			}
		}
		return array( $out, '1' === WBWAT_Kit::get( 'wbwat_tr' ) );
	}

	/** Is a row left out by the allergies a guest ticked? */
	private static function left_out( $r, $no, $tr ) {
		if ( ! $no ) {
			return false;
		}
		return 'ask' === $r['state'] || array_intersect( $no, $r['has'] ) || ( $tr && array_intersect( $no, $r['traces'] ) );
	}

	private static function mark( $what, $name ) {
		$words = 'words' === WBWAT_Kit::opt( 'marks' );
		if ( 'has' === $what ) {
			/* translators: %s: allergen */
			return '<span class="wbwat-mark is-has" title="' . esc_attr( sprintf( __( 'Contains %s', 'wbw-restaurant-allergen-table' ), $name ) ) . '">' . ( $words ? esc_html__( 'Yes', 'wbw-restaurant-allergen-table' ) : '<span aria-hidden="true">●</span><span class="screen-reader-text">' . esc_html__( 'Contains', 'wbw-restaurant-allergen-table' ) . '</span>' ) . '</span>';
		}
		/* translators: %s: allergen */
		return '<span class="wbwat-mark is-trace" title="' . esc_attr( sprintf( __( 'May contain traces of %s', 'wbw-restaurant-allergen-table' ), $name ) ) . '">' . ( $words ? esc_html__( 'Traces', 'wbw-restaurant-allergen-table' ) : '<span aria-hidden="true">○</span><span class="screen-reader-text">' . esc_html__( 'Traces', 'wbw-restaurant-allergen-table' ) . '</span>' ) . '</span>';
	}

	/** The date of the newest change of these rows. */
	private static function newest( $rows ) {
		$d = '';
		foreach ( $rows as $r ) {
			$d = max( $d, $r['changed'] );
		}
		return $d;
	}

	private static function legend() {
		$words = 'words' === WBWAT_Kit::opt( 'marks' );
		$out   = '<ul class="wbwat-legend" role="list"><li><span class="wbwat-mark is-has" aria-hidden="true">' . ( $words ? esc_html__( 'Yes', 'wbw-restaurant-allergen-table' ) : '●' ) . '</span> ' . esc_html__( 'contains', 'wbw-restaurant-allergen-table' ) . '</li>';
		if ( WBWAT_Kit::opt( 'traces' ) ) {
			$out .= '<li><span class="wbwat-mark is-trace" aria-hidden="true">' . ( $words ? esc_html__( 'Traces', 'wbw-restaurant-allergen-table' ) : '○' ) . '</span> ' . esc_html__( 'may contain traces', 'wbw-restaurant-allergen-table' ) . '</li>';
		}
		return $out . '</ul>';
	}

	/** The filter form: tick allergies, with a button for pages without JavaScript. */
	private static function filter_form( $cols, $no, $tr ) {
		$out = '<form class="wbwat-filter" method="get" data-filter><fieldset><legend>' . esc_html__( 'Leave out dishes with', 'wbw-restaurant-allergen-table' ) . '</legend><div class="wbwat-ticks">';
		foreach ( $cols as $k => $name ) {
			$out .= '<label><input type="checkbox" name="wbwat_no[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $no, true ), true, false ) . '> ' . esc_html( $name ) . '</label>';
		}
		$out .= '</div>';
		if ( WBWAT_Kit::opt( 'traces' ) ) {
			$out .= '<label class="wbwat-tr"><input type="checkbox" name="wbwat_tr" value="1"' . checked( $tr, true, false ) . '> ' . esc_html__( 'Also leave out dishes that may contain traces', 'wbw-restaurant-allergen-table' ) . '</label>';
		}
		$out .= '</fieldset><p class="wbwat-filter-end"><button type="submit" class="wbwat-btn" data-nojs>' . esc_html__( 'Show', 'wbw-restaurant-allergen-table' ) . '</button> <span class="wbwat-count" role="status" aria-live="polite"></span></p></form>';
		return $out;
	}

	public static function table( $atts = array() ) {
		$a     = self::atts( $atts, array( 'title', 'part', 'columns', 'filter', 'print' ) );
		$rows  = self::of_parts( self::rows(), $a['part'] );
		$all   = in_array( $a['columns'], array( 'all', 'used' ), true ) ? 'all' === $a['columns'] : 'all' === WBWAT_Kit::opt( 'columns' );
		$cols  = self::columns( $rows, $all );
		$trace = WBWAT_Kit::opt( 'traces' );
		$diet  = WBWAT_Kit::opt( 'diet' ) ? self::diets() : array();
		$title = WBWAT_Kit::title( $a['title'], WBWAT_Kit::opt( 'title' ) );
		list( $no, $tr ) = self::asked();
		$out = WBWAT_Kit::open( 'wbwat-allergens' );
		$out .= $title;
		$intro = (string) WBWAT_Kit::opt( 'intro' );
		$out  .= '' !== trim( $intro ) ? '<p class="wbwat-intro">' . nl2br( esc_html( $intro ) ) . '</p>' : '';
		if ( ! $rows ) {
			return $out . '<p class="wbwat-empty">' . esc_html__( 'The allergen table is being prepared. Please ask our staff.', 'wbw-restaurant-allergen-table' ) . '</p>' . WBWAT_Kit::close();
		}
		if ( WBWAT_Kit::yes( $a['filter'], WBWAT_Kit::opt( 'filter' ) ) ) {
			$out .= self::filter_form( $cols ? $cols : self::allergens(), $no, $tr );
		} else {
			$no = array();
		}
		$out  .= self::legend();
		$ask   = (string) WBWAT_Kit::opt( 'ask' );
		$width = count( $cols ) + 1 + ( $diet ? 1 : 0 );
		$out  .= '<div class="wbwat-scroll" tabindex="0" role="region" aria-label="' . esc_attr( $title ? wp_strip_all_tags( $title ) : __( 'Allergens', 'wbw-restaurant-allergen-table' ) ) . '"><table class="wbwat-matrix"><thead><tr><th scope="col" class="wbwat-dish-head">' . esc_html__( 'Dish', 'wbw-restaurant-allergen-table' ) . '</th>';
		foreach ( $cols as $k => $name ) {
			$out .= '<th scope="col" class="wbwat-a-head" data-a="' . esc_attr( $k ) . '"><span>' . esc_html( $name ) . '</span></th>';
		}
		$out .= $diet ? '<th scope="col" class="wbwat-diet-head">' . esc_html__( 'Suitable for', 'wbw-restaurant-allergen-table' ) . '</th>' : '';
		$out .= '</tr></thead><tbody>';
		$groups = array();
		foreach ( $rows as $r ) {
			$k = count( $groups ) - 1;
			if ( $k < 0 || $groups[ $k ]['part'] !== $r['part'] ) {
				$groups[] = array( 'part' => $r['part'], 'rows' => array() );
				$k++;
			}
			$groups[ $k ]['rows'][] = $r;
		}
		foreach ( $groups as $g ) {
			$html  = '';
			$shown = 0;
			foreach ( $g['rows'] as $r ) {
				$hide   = self::left_out( $r, $no, $tr );
				$shown += $hide ? 0 : 1;
				$html  .= self::matrix_row( $r, $cols, $diet, $trace, $ask, $hide );
			}
			$out .= '' !== $g['part'] ? '<tr class="wbwat-part" data-part' . ( $shown ? '' : ' hidden' ) . '><th scope="rowgroup" colspan="' . (int) $width . '">' . esc_html( $g['part'] ) . '</th></tr>' : '';
			$out .= $html;
		}
		$out .= '</tbody></table></div>';
		$out .= '<p class="wbwat-none-left" data-none' . ( $no && ! array_filter( $rows, static function ( $r ) use ( $no, $tr ) { return ! self::left_out( $r, $no, $tr ); } ) ? '' : ' hidden' ) . '>' . esc_html__( 'No dish is without these allergens. Please ask our staff: we may be able to prepare one for you.', 'wbw-restaurant-allergen-table' ) . '</p>'; // phpcs:ignore
		$note = (string) WBWAT_Kit::opt( 'note' );
		$out .= '' !== trim( $note ) ? '<p class="wbwat-foot-note">' . nl2br( esc_html( $note ) ) . '</p>' : '';
		if ( WBWAT_Kit::opt( 'updated' ) ) {
			/* translators: %s: date */
			$out .= '<p class="wbwat-updated">' . esc_html( sprintf( __( 'Last updated: %s', 'wbw-restaurant-allergen-table' ), WBWAT_Kit::day( self::newest( $rows ) ) ) ) . '</p>';
		}
		if ( WBWAT_Kit::yes( $a['print'], WBWAT_Kit::opt( 'print' ) ) ) {
			$out .= '<p class="wbwat-print-line">' . WBWAT_Kit::print_button( __( 'Print the table', 'wbw-restaurant-allergen-table' ) ) . '</p>';
		}
		return $out . WBWAT_Kit::close();
	}

	/** One dish in the chart. */
	private static function matrix_row( $r, $cols, $diet, $trace, $ask, $hide ) {
		$out  = '';
		$out .= '<tr class="wbwat-row is-' . esc_attr( $r['state'] ) . '" data-has="' . esc_attr( implode( ' ', $r['has'] ) ) . '" data-traces="' . esc_attr( $trace ? implode( ' ', $r['traces'] ) : '' ) . '" data-state="' . esc_attr( $r['state'] ) . '"' . ( $hide ? ' hidden' : '' ) . '><th scope="row" class="wbwat-dish">' . esc_html( $r['name'] );
		$out .= 'none' === $r['state'] ? '<small class="wbwat-note">' . esc_html__( 'None of the 14 allergens', 'wbw-restaurant-allergen-table' ) . '</small>' : '';
		$out .= '' !== $r['note'] ? '<small class="wbwat-note">' . esc_html( $r['note'] ) . '</small>' : '';
		$out .= '</th>';
		if ( 'ask' === $r['state'] ) {
			$out .= $cols ? '<td class="wbwat-ask" colspan="' . count( $cols ) . '">' . esc_html( $ask ) . '</td>' : '';
		} else {
			foreach ( $cols as $k => $name ) {
				$cell = in_array( $k, $r['has'], true ) ? self::mark( 'has', $name ) : ( $trace && in_array( $k, $r['traces'], true ) ? self::mark( 'trace', $name ) : '' );
				$out .= '<td data-a="' . esc_attr( $k ) . '">' . $cell . '</td>';
			}
		}
		if ( $diet ) {
			$out .= '<td class="wbwat-diet">' . esc_html( implode( ', ', array_intersect_key( $diet, array_flip( $r['diet'] ) ) ) ) . '</td>';
		}
		$out .= '</tr>';
		return $out;
	}

	/** Each dish with its allergens in words. */
	public static function words_list( $atts = array() ) {
		$a     = self::atts( $atts, array( 'title', 'part' ) );
		$rows  = self::of_parts( self::rows(), $a['part'] );
		$names = self::allergens();
		$title = WBWAT_Kit::title( $a['title'], WBWAT_Kit::opt( 'title' ) );
		$out   = WBWAT_Kit::open( 'wbwat-allergens wbwat-words' );
		$out  .= $title;
		if ( ! $rows ) {
			return $out . '<p class="wbwat-empty">' . esc_html__( 'The allergen list is being prepared. Please ask our staff.', 'wbw-restaurant-allergen-table' ) . '</p>' . WBWAT_Kit::close();
		}
		$part = null;
		$open = false;
		foreach ( $rows as $r ) {
			if ( $part !== $r['part'] ) {
				$out .= $open ? '</ul>' : '';
				$part = $r['part'];
				$out .= '' !== $part ? '<h3 class="wbwat-part-name">' . esc_html( $part ) . '</h3>' : '';
				$out .= '<ul class="wbwat-dishes" role="list">';
				$open = true;
			}
			$out .= '<li class="is-' . esc_attr( $r['state'] ) . '"><strong>' . esc_html( $r['name'] ) . '</strong> ';
			if ( 'ask' === $r['state'] ) {
				$out .= '<span class="wbwat-ask">' . esc_html( (string) WBWAT_Kit::opt( 'ask' ) ) . '</span>';
			} elseif ( 'none' === $r['state'] ) {
				$out .= '<span>' . esc_html__( 'None of the 14 allergens', 'wbw-restaurant-allergen-table' ) . '</span>';
			} else {
				/* translators: %s: allergens */
				$out .= $r['has'] ? '<span>' . esc_html( sprintf( __( 'Contains: %s', 'wbw-restaurant-allergen-table' ), implode( ', ', array_intersect_key( $names, array_flip( $r['has'] ) ) ) ) ) . '</span>' : '';
				/* translators: %s: allergens */
				$out .= $r['traces'] && WBWAT_Kit::opt( 'traces' ) ? ' <span class="wbwat-tr-text">' . esc_html( sprintf( __( 'May contain traces of: %s', 'wbw-restaurant-allergen-table' ), implode( ', ', array_intersect_key( $names, array_flip( $r['traces'] ) ) ) ) ) . '</span>' : '';
			}
			$out .= '' !== $r['note'] ? ' <small class="wbwat-note">' . esc_html( $r['note'] ) . '</small>' : '';
			$out .= '</li>';
		}
		$out .= $open ? '</ul>' : '';
		$note = (string) WBWAT_Kit::opt( 'note' );
		$out .= '' !== trim( $note ) ? '<p class="wbwat-foot-note">' . nl2br( esc_html( $note ) ) . '</p>' : '';
		return $out . WBWAT_Kit::close();
	}

	/* ------------------------------------------------------------ dashboard */

	public static function admin_menu() {
		$base                    = 'edit.php?post_type=' . self::ITEM;
		self::$hooks['overview'] = add_submenu_page( $base, __( 'Overview', 'wbw-restaurant-allergen-table' ), __( 'Overview', 'wbw-restaurant-allergen-table' ), 'edit_others_posts', 'wbwat-overview', array( __CLASS__, 'overview' ), 1 );
	}

	public static function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( in_array( $hook, self::$hooks, true ) || ( $screen && self::ITEM === $screen->post_type ) ) {
			wp_enqueue_style( 'wbwat-app' );
			wp_enqueue_script( 'wbwat-app' );
		}
	}

	/** Is a check long ago? */
	private static function old_check( $date ) {
		$months = (int) WBWAT_Kit::opt( 'months' );
		return $months > 0 && '' !== $date && $date < WBWAT_Kit::add_months( WBWAT_Kit::today(), -$months );
	}

	public static function column( $key, $id ) {
		if ( 'state' !== $key ) {
			return '';
		}
		$v   = WBWAT_Records::all( $id );
		$has = self::list_of( $v['allergens'] );
		$tr  = array_diff( self::list_of( $v['traces'] ), $has );
		if ( ! $has && ! $tr ) {
			return $v['none'] ? '<span class="wbwat-state is-on">' . esc_html__( 'None', 'wbw-restaurant-allergen-table' ) . '</span>' : '<span class="wbwat-state is-off">' . esc_html__( 'Not filled in: guests see “Ask us”', 'wbw-restaurant-allergen-table' ) . '</span>';
		}
		$names = self::allergens();
		$out   = esc_html( implode( ', ', array_intersect_key( $names, array_flip( $has ) ) ) );
		/* translators: %s: allergens */
		$out .= $tr ? '<br><small>' . esc_html( sprintf( __( 'Traces: %s', 'wbw-restaurant-allergen-table' ), implode( ', ', array_intersect_key( $names, array_flip( $tr ) ) ) ) ) . '</small>' : '';
		return $out;
	}

	/** Dishes that need work, then the whole table as guests see it. */
	public static function overview() {
		$rows = self::rows();
		$add  = admin_url( 'post-new.php?post_type=' . self::ITEM );
		echo '<div class="wrap wbwat-overview"><h1 class="wp-heading-inline">' . esc_html__( 'Allergen overview', 'wbw-restaurant-allergen-table' ) . '</h1> <a class="page-title-action" href="' . esc_url( $add ) . '">' . esc_html__( 'Add Dish', 'wbw-restaurant-allergen-table' ) . '</a><hr class="wp-header-end">';
		$ask  = array();
		$old  = array();
		$none = array();
		foreach ( $rows as $r ) {
			if ( 'ask' === $r['state'] ) {
				$ask[] = $r;
			}
			if ( 'own' === $r['from'] && ( '' === $r['checked'] || self::old_check( $r['checked'] ) ) ) {
				$old[] = $r;
			}
			if ( 'none' === $r['state'] ) {
				$none[] = $r;
			}
		}
		$known = count( $rows ) - count( $ask );
		/* translators: 1: dishes with allergens filled in, 2: all dishes */
		echo '<p class="wbwat-summary">' . esc_html( sprintf( __( '%1$s of %2$s dishes have their allergens filled in.', 'wbw-restaurant-allergen-table' ), number_format_i18n( $known ), number_format_i18n( count( $rows ) ) ) ) . '</p>';
		if ( self::menu_on() ) {
			echo '<p>' . esc_html__( 'Dishes of WBW Restaurant Menu are included. To add traces, a note or a check date to one of them, add a dish here and choose it under “Dish from your menu”.', 'wbw-restaurant-allergen-table' ) . '</p>';
		}
		$link = static function ( $r ) {
			$url = get_edit_post_link( $r['id'] );
			return '<a href="' . esc_url( (string) $url ) . '">' . esc_html( $r['name'] ) . '</a>' . ( '' !== $r['part'] ? ' <span class="wbwat-dim">· ' . esc_html( $r['part'] ) . '</span>' : '' ) . ( 'menu' === $r['from'] ? ' <span class="wbwat-dim">· ' . esc_html__( 'menu', 'wbw-restaurant-allergen-table' ) . '</span>' : '' );
		};
		echo '<div class="wbwat-todo">';
		echo '<section class="' . ( $ask ? 'is-bad' : 'is-good' ) . '"><h2>' . esc_html__( 'Guests see “Ask us”', 'wbw-restaurant-allergen-table' ) . ' <span class="count">' . esc_html( number_format_i18n( count( $ask ) ) ) . '</span></h2>';
		echo $ask ? '<ul><li>' . implode( '</li><li>', array_map( $link, $ask ) ) . '</li></ul>' : '<p>' . esc_html__( 'Every dish has its allergens filled in.', 'wbw-restaurant-allergen-table' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $link.
		echo '</section>';
		$months = (int) WBWAT_Kit::opt( 'months' );
		/* translators: %s: number of months */
		echo '<section class="' . ( $old ? 'is-warn' : 'is-good' ) . '"><h2>' . esc_html( $months ? sprintf( _n( 'Not checked for %s month', 'Not checked for %s months', $months, 'wbw-restaurant-allergen-table' ), number_format_i18n( $months ) ) : __( 'Never checked', 'wbw-restaurant-allergen-table' ) ) . ' <span class="count">' . esc_html( number_format_i18n( count( $old ) ) ) . '</span></h2>';
		if ( $old ) {
			echo '<ul>';
			foreach ( $old as $r ) {
				/* translators: %s: date */
				echo '<li>' . $link( $r ) . ' <span class="wbwat-dim">— ' . esc_html( '' === $r['checked'] ? __( 'never checked', 'wbw-restaurant-allergen-table' ) : sprintf( __( 'last checked %s', 'wbw-restaurant-allergen-table' ), WBWAT_Kit::day( $r['checked'] ) ) ) . '</span></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $link.
			}
			echo '</ul>';
		} else {
			echo '<p>' . esc_html__( 'All your dishes were checked recently.', 'wbw-restaurant-allergen-table' ) . '</p>';
		}
		echo '</section>';
		echo '<section class="is-plain"><h2>' . esc_html__( 'Without any of the 14 allergens', 'wbw-restaurant-allergen-table' ) . ' <span class="count">' . esc_html( number_format_i18n( count( $none ) ) ) . '</span></h2>';
		echo $none ? '<ul><li>' . implode( '</li><li>', array_map( $link, $none ) ) . '</li></ul>' : '<p>' . esc_html__( 'None yet.', 'wbw-restaurant-allergen-table' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $link.
		echo '</section></div>';
		echo '<h2>' . esc_html__( 'The table as guests see it', 'wbw-restaurant-allergen-table' ) . '</h2>';
		echo self::table( array( 'filter' => 'no', 'print' => 'no', 'title' => 'none' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
		echo '</div>';
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::table( array( 'filter' => 'no', 'print' => 'no' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Use your menu, or add dishes', 'wbw-restaurant-allergen-table' ), __( 'With WBW Restaurant Menu, its dishes and allergens are in the table at once. Without it, go to Allergen Table → Add Dish.', 'wbw-restaurant-allergen-table' ) ),
			array( __( 'Tick the allergens', 'wbw-restaurant-allergen-table' ), __( 'Tick what a dish contains and what it may contain as traces. For a dish without any, tick “Contains none”, or guests see “Ask us”.', 'wbw-restaurant-allergen-table' ) ),
			array( __( 'Show the table', 'wbw-restaurant-allergen-table' ), __( 'Add the “WBW Allergen Table” block or [wbw_allergen_table] to a page. Guests tick their allergies and see the dishes without them.', 'wbw-restaurant-allergen-table' ) ),
			array( __( 'Print it', 'wbw-restaurant-allergen-table' ), __( 'Open the page and click Print the table, for a folder at the counter or in the kitchen.', 'wbw-restaurant-allergen-table' ) ),
			array( __( 'Check it regularly', 'wbw-restaurant-allergen-table' ), __( 'Fill in “Last checked” on each dish. Allergen Table → Overview lists the dishes to check again and those that show “Ask us”.', 'wbw-restaurant-allergen-table' ) ),
		);
	}
}
