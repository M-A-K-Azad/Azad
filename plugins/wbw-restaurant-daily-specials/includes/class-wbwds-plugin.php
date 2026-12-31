<?php
/**
 * Daily specials: dish of the day, soup, lunch and offers on chosen dates or weekdays, the weekly lunch plan and a bar for every page.
 *
 * @package WBWDS
 */

defined( 'ABSPATH' ) || exit;

class WBWDS_Plugin {

	const SPECIAL = 'wbwds_special';

	/** Dishes of WBW Restaurant Menu, when it is installed. */
	const DISH = 'wbwrm_dish';

	/** Days the planner and "next specials" look ahead. */
	const AHEAD = 21;

	private static $hooks = array();
	private static $list  = null;

	public static function init() {
		add_action( 'wp_body_open', array( __CLASS__, 'bar' ) );
		if ( is_admin() ) {
			add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ), 20 );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
			add_action( 'admin_post_wbwds_copy', array( __CLASS__, 'copy' ) );
			add_action( 'admin_post_wbwds_sold', array( __CLASS__, 'sold' ) );
		}
	}

	public static function menu() {
		return __( 'Daily Specials', 'wbw-restaurant-daily-specials' );
	}

	public static function icon() {
		return 'dashicons-food';
	}

	public static function about() {
		return __( 'Your dish of the day, soup, lunch plan and offers, on chosen dates or on the same weekdays every week.', 'wbw-restaurant-daily-specials' );
	}

	public static function colours() {
		return array( '#b45309', __( 'Saffron', 'wbw-restaurant-daily-specials' ) );
	}

	public static function presets() {
		return array(
			__( 'Red Wine', 'wbw-restaurant-daily-specials' ) => array( '#9f1239', '#ffffff', '#111827' ),
			__( 'Olive', 'wbw-restaurant-daily-specials' )    => array( '#4d5d1e', '#fffdf5', '#1f2410' ),
			__( 'Ocean', 'wbw-restaurant-daily-specials' )    => array( '#0e7490', '#ffffff', '#10202a' ),
			__( 'Night', 'wbw-restaurant-daily-specials' )    => array( '#fbbf24', '#1c1917', '#f5f0e8' ),
		);
	}

	/** A bowl with steam, for a special without a picture. */
	public static function drawing() {
		return '<svg class="wbwds-car" viewBox="0 0 120 60" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M24 30h72a36 22 0 0 1-72 0zM50 52h20M48 8c-4 5 4 9 0 14M60 6c-4 5 4 9 0 14M72 8c-4 5 4 9 0 14"/></g></svg>';
	}

	/* ------------------------------------------------------------ lists */

	public static function kinds() {
		return array(
			'day'     => __( 'Dish of the day', 'wbw-restaurant-daily-specials' ),
			'lunch'   => __( 'Lunch', 'wbw-restaurant-daily-specials' ),
			'soup'    => __( 'Soup of the day', 'wbw-restaurant-daily-specials' ),
			'chef'    => __( 'Chef’s special', 'wbw-restaurant-daily-specials' ),
			'dessert' => __( 'Dessert', 'wbw-restaurant-daily-specials' ),
			'drink'   => __( 'Drink', 'wbw-restaurant-daily-specials' ),
			'deal'    => __( 'Offer', 'wbw-restaurant-daily-specials' ),
		);
	}

	/** Weekday names, 1 is Monday and 7 is Sunday, in the order of the week in WordPress. */
	public static function weekdays( $short = false ) {
		global $wp_locale;
		$first = (int) get_option( 'start_of_week', 1 );
		$out   = array();
		for ( $i = 0; $i < 7; $i++ ) {
			$d                  = ( $first + $i ) % 7;
			$name               = $wp_locale->get_weekday( $d );
			$out[ $d ? $d : 7 ] = $short ? $wp_locale->get_weekday_abbrev( $name ) : $name;
		}
		return $out;
	}

	/** The same keys as in WBW Restaurant Menu, so values of a dish fit. */
	public static function diets() {
		return array(
			'vegetarian' => __( 'Vegetarian', 'wbw-restaurant-daily-specials' ),
			'vegan'      => __( 'Vegan', 'wbw-restaurant-daily-specials' ),
			'halal'      => __( 'Halal', 'wbw-restaurant-daily-specials' ),
			'kosher'     => __( 'Kosher', 'wbw-restaurant-daily-specials' ),
			'nogluten'   => __( 'Gluten-free', 'wbw-restaurant-daily-specials' ),
			'nolactose'  => __( 'Lactose-free', 'wbw-restaurant-daily-specials' ),
		);
	}

	public static function allergens() {
		return array(
			'gluten'    => __( 'Gluten', 'wbw-restaurant-daily-specials' ),
			'crustacea' => __( 'Crustaceans', 'wbw-restaurant-daily-specials' ),
			'egg'       => __( 'Eggs', 'wbw-restaurant-daily-specials' ),
			'fish'      => __( 'Fish', 'wbw-restaurant-daily-specials' ),
			'peanut'    => __( 'Peanuts', 'wbw-restaurant-daily-specials' ),
			'soy'       => __( 'Soy', 'wbw-restaurant-daily-specials' ),
			'milk'      => __( 'Milk', 'wbw-restaurant-daily-specials' ),
			'nuts'      => __( 'Tree nuts', 'wbw-restaurant-daily-specials' ),
			'celery'    => __( 'Celery', 'wbw-restaurant-daily-specials' ),
			'mustard'   => __( 'Mustard', 'wbw-restaurant-daily-specials' ),
			'sesame'    => __( 'Sesame', 'wbw-restaurant-daily-specials' ),
			'sulphites' => __( 'Sulphites', 'wbw-restaurant-daily-specials' ),
			'lupin'     => __( 'Lupin', 'wbw-restaurant-daily-specials' ),
			'molluscs'  => __( 'Molluscs', 'wbw-restaurant-daily-specials' ),
		);
	}

	/* ------------------------------------------------------------ entries */

	/** A date asked for in the address of a new special, from the planner. */
	private static function asked_date() {
		global $pagenow;
		$d = WBWDS_Kit::date( WBWDS_Kit::get( 'wbwds_date' ) );
		return is_admin() && 'post-new.php' === $pagenow && $d ? $d : '';
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$asked = self::asked_date();
		$types = array(
			self::SPECIAL => array(
				'one'     => __( 'Special', 'wbw-restaurant-daily-specials' ),
				'many'    => __( 'Specials', 'wbw-restaurant-daily-specials' ),
				'title'   => array( 'name' ),
				'picture' => true,
				'csv'     => 'both',
				'intro'   => __( 'A name and the days are needed. Choose a dish from your menu to use its picture, description, price and allergens when you leave them empty here.', 'wbw-restaurant-daily-specials' ),
				'columns' => array(
					'when'  => __( 'Served', 'wbw-restaurant-daily-specials' ),
					'today' => __( 'Today', 'wbw-restaurant-daily-specials' ),
				),
				'groups'  => array(
					'dish'  => __( 'Special', 'wbw-restaurant-daily-specials' ),
					'when'  => __( 'When', 'wbw-restaurant-daily-specials' ),
					'price' => __( 'Price', 'wbw-restaurant-daily-specials' ),
					'food'  => __( 'What is in it', 'wbw-restaurant-daily-specials' ),
				),
				'fields'  => array(
					'name'       => array( 'group' => 'dish', 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-daily-specials' ), 'required' => true, 'max' => 120, 'help' => __( 'For example: Lamb tagine with couscous.', 'wbw-restaurant-daily-specials' ) ),
					'kind'       => array( 'group' => 'dish', 'type' => 'choice', 'label' => __( 'Kind', 'wbw-restaurant-daily-specials' ), 'empty' => false, 'default' => 'day', 'column' => true, 'filter' => true, 'options' => self::kinds() ),
					'dish'       => array( 'group' => 'dish', 'type' => 'post', 'post_type' => self::DISH, 'label' => __( 'Dish from your menu', 'wbw-restaurant-daily-specials' ), 'help' => __( 'Optional. Needs WBW Restaurant Menu. The name of the special then links to the page of the dish.', 'wbw-restaurant-daily-specials' ) ),
					'about'      => array( 'group' => 'dish', 'type' => 'area', 'label' => __( 'Description', 'wbw-restaurant-daily-specials' ), 'max' => 400, 'rows' => 2 ),
					'repeat'     => array( 'group' => 'when', 'type' => 'choice', 'label' => __( 'Served', 'wbw-restaurant-daily-specials' ), 'empty' => false, 'default' => 'dates', 'options' => array( 'dates' => __( 'On a date, or every day from the date to the last day', 'wbw-restaurant-daily-specials' ), 'weekly' => __( 'Every week on the days ticked below', 'wbw-restaurant-daily-specials' ) ) ),
					'date'       => array( 'group' => 'when', 'type' => 'date', 'label' => __( 'Date', 'wbw-restaurant-daily-specials' ), 'default' => $asked ? $asked : WBWDS_Kit::today(), 'help' => __( 'Every week: the first week. Leave empty to start now.', 'wbw-restaurant-daily-specials' ) ),
					'until'      => array( 'group' => 'when', 'type' => 'date', 'label' => __( 'Last day', 'wbw-restaurant-daily-specials' ), 'help' => __( 'Optional. Leave empty for one day, or, every week, for no end.', 'wbw-restaurant-daily-specials' ) ),
					'days'       => array( 'group' => 'when', 'type' => 'checks', 'label' => __( 'Every week on', 'wbw-restaurant-daily-specials' ), 'options' => self::weekdays() ),
					'from'       => array( 'group' => 'when', 'type' => 'time', 'label' => __( 'Served from', 'wbw-restaurant-daily-specials' ), 'help' => __( 'Optional, for example 11:30.', 'wbw-restaurant-daily-specials' ) ),
					'to'         => array( 'group' => 'when', 'type' => 'time', 'label' => __( 'Served until', 'wbw-restaurant-daily-specials' ), 'help' => __( 'After this time the special shows “Over for today”.', 'wbw-restaurant-daily-specials' ) ),
					'order'      => array( 'group' => 'when', 'type' => 'whole', 'label' => __( 'Place in the order', 'wbw-restaurant-daily-specials' ), 'max' => 999, 'help' => __( '1 comes first on the day. Empty comes after, by time.', 'wbw-restaurant-daily-specials' ) ),
					'price'      => array( 'group' => 'price', 'type' => 'money', 'label' => __( 'Price', 'wbw-restaurant-daily-specials' ), 'column' => true, 'help' => __( 'Empty: the price of the dish from your menu, if you chose one.', 'wbw-restaurant-daily-specials' ) ),
					'old_price'  => array( 'group' => 'price', 'type' => 'money', 'label' => __( 'Usual price', 'wbw-restaurant-daily-specials' ), 'help' => __( 'Shown crossed out when it is higher. Empty: the menu price of the dish, when it is higher.', 'wbw-restaurant-daily-specials' ) ),
					'price_text' => array( 'group' => 'price', 'type' => 'text', 'label' => __( 'Text next to the price', 'wbw-restaurant-daily-specials' ), 'max' => 60, 'help' => __( 'For example: with a drink, or: 2 courses.', 'wbw-restaurant-daily-specials' ) ),
					'diet'       => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Suitable for', 'wbw-restaurant-daily-specials' ), 'options' => self::diets() ),
					'allergens'  => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Contains', 'wbw-restaurant-daily-specials' ), 'options' => self::allergens() ),
				),
			),
		);
		return $types;
	}

	/** Warnings after saving. */
	public static function saved( $id, $type, $values, $old ) {
		$say = array();
		if ( 'weekly' === $values['repeat'] && ! array_filter( (array) $values['days'] ) ) {
			$say[] = __( 'Tick the weekdays on which this special is served. Until then it is not shown.', 'wbw-restaurant-daily-specials' );
		}
		if ( 'dates' === $values['repeat'] && '' === (string) $values['date'] ) {
			$say[] = __( 'Choose the date. Until then this special is not shown.', 'wbw-restaurant-daily-specials' );
		}
		if ( $values['until'] && $values['date'] && $values['until'] < $values['date'] ) {
			$say[] = __( 'The last day is before the date, so it is shown only on the date.', 'wbw-restaurant-daily-specials' );
		}
		if ( $values['from'] && $values['to'] && $values['to'] <= $values['from'] ) {
			$say[] = __( '“Served until” is before “Served from”, so no time is shown.', 'wbw-restaurant-daily-specials' );
		}
		$last = 'weekly' === $values['repeat'] ? (string) $values['until'] : max( (string) $values['date'], (string) $values['until'] );
		if ( ! $say && '' !== $last && $last < WBWDS_Kit::today() ) {
			$say[] = __( 'All its days have passed, so visitors do not see it.', 'wbw-restaurant-daily-specials' );
		}
		return implode( ' ', $say );
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		$work = array();
		foreach ( range( 1, 5 ) as $d ) {
			$work[] = (string) $d;
		}
		return array(
			'show' => array(
				'label'  => __( 'Specials', 'wbw-restaurant-daily-specials' ),
				'fields' => array(
					'title'     => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-restaurant-daily-specials' ), 'default' => __( 'Today’s specials', 'wbw-restaurant-daily-specials' ), 'help' => __( 'Leave empty to hide it.', 'wbw-restaurant-daily-specials' ) ),
					'design'    => array( 'type' => 'choice', 'label' => __( 'Design', 'wbw-restaurant-daily-specials' ), 'default' => 'cards', 'options' => array( 'cards' => __( 'Cards with pictures', 'wbw-restaurant-daily-specials' ), 'list' => __( 'List like a menu', 'wbw-restaurant-daily-specials' ) ) ),
					'next'      => array( 'type' => 'check', 'label' => __( 'No specials today', 'wbw-restaurant-daily-specials' ), 'text' => __( 'Show the next day with specials instead', 'wbw-restaurant-daily-specials' ), 'default' => 1 ),
					'none'      => array( 'type' => 'text', 'label' => __( 'Text when there are none', 'wbw-restaurant-daily-specials' ), 'default' => __( 'No specials today. Have a look at our menu!', 'wbw-restaurant-daily-specials' ), 'max' => 160 ),
					'menu_page' => array( 'type' => 'page', 'label' => __( 'Page with your menu', 'wbw-restaurant-daily-specials' ), 'help' => __( 'Shows a link “See the whole menu”. Leave empty for none.', 'wbw-restaurant-daily-specials' ) ),
					'times'     => array( 'type' => 'check', 'label' => __( 'Times', 'wbw-restaurant-daily-specials' ), 'text' => __( 'Show when a special is served, and “Over for today” after that', 'wbw-restaurant-daily-specials' ), 'default' => 1 ),
					'contain'   => array( 'type' => 'check', 'label' => __( 'Allergens', 'wbw-restaurant-daily-specials' ), 'text' => __( 'Show the allergens under each special', 'wbw-restaurant-daily-specials' ), 'default' => 1 ),
				),
			),
			'week' => array(
				'label'  => __( 'Lunch plan', 'wbw-restaurant-daily-specials' ),
				'intro'  => __( 'The lunch plan shows a week of specials, for example to print and hang at the door.', 'wbw-restaurant-daily-specials' ),
				'fields' => array(
					'week_title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-restaurant-daily-specials' ), 'default' => __( 'Lunch this week', 'wbw-restaurant-daily-specials' ) ),
					'plan_days'  => array( 'type' => 'checks', 'label' => __( 'Days in the plan', 'wbw-restaurant-daily-specials' ), 'options' => self::weekdays(), 'default' => $work ),
					'plan_kinds' => array( 'type' => 'checks', 'label' => __( 'Kinds in the plan', 'wbw-restaurant-daily-specials' ), 'options' => self::kinds(), 'help' => __( 'Tick none for all kinds.', 'wbw-restaurant-daily-specials' ) ),
					'deal'       => array( 'type' => 'text', 'label' => __( 'Lunch offer', 'wbw-restaurant-daily-specials' ), 'max' => 160, 'help' => __( 'Shown above the plan, for example: Soup and main course 12.50, Monday to Friday 11:30–14:30.', 'wbw-restaurant-daily-specials' ) ),
					'week_note'  => array( 'type' => 'area', 'label' => __( 'Note under the plan', 'wbw-restaurant-daily-specials' ), 'default' => __( 'Do you have an allergy? Please tell us before you order.', 'wbw-restaurant-daily-specials' ) ),
					'closed'     => array( 'type' => 'text', 'label' => __( 'Day without specials', 'wbw-restaurant-daily-specials' ), 'default' => __( 'Ask us about today’s dishes', 'wbw-restaurant-daily-specials' ), 'max' => 80 ),
				),
			),
			'bar'  => array(
				'label'  => __( 'Bar on every page', 'wbw-restaurant-daily-specials' ),
				'fields' => array(
					'bar'      => array( 'type' => 'check', 'label' => __( 'Bar', 'wbw-restaurant-daily-specials' ), 'text' => __( 'Show today’s first special in a thin bar at the top of every page', 'wbw-restaurant-daily-specials' ), 'default' => 0, 'help' => __( 'Only on days with a special. Needs a theme that supports wp_body_open, as almost all do.', 'wbw-restaurant-daily-specials' ) ),
					'bar_page' => array( 'type' => 'page', 'label' => __( 'The bar opens', 'wbw-restaurant-daily-specials' ), 'help' => __( 'For example the page with your specials. Leave empty for no link.', 'wbw-restaurant-daily-specials' ) ),
					'bar_text' => array( 'type' => 'text', 'label' => __( 'Word before the special', 'wbw-restaurant-daily-specials' ), 'default' => __( 'Today:', 'wbw-restaurant-daily-specials' ), 'max' => 40 ),
				),
			),
			'money' => array(
				'label'  => __( 'Currency', 'wbw-restaurant-daily-specials' ),
				'fields' => WBWDS_Kit::currency_fields( '2' ),
			),
		);
	}

	public static function js_text() {
		return array( 'over' => __( 'Over for today', 'wbw-restaurant-daily-specials' ) );
	}

	/* ------------------------------------------------------------ days */

	/** Weekday of a date, 1 is Monday. */
	private static function weekday( $date ) {
		return (int) gmdate( 'N', strtotime( $date . ' 12:00:00 UTC' ) );
	}

	private static function plus( $date, $days ) {
		return gmdate( 'Y-m-d', strtotime( $date . ' 12:00:00 UTC' ) + $days * DAY_IN_SECONDS );
	}

	/** The first day of the week that holds a date. */
	private static function week_start( $date ) {
		$first = (int) get_option( 'start_of_week', 1 );
		$w     = (int) gmdate( 'w', strtotime( $date . ' 12:00:00 UTC' ) );
		return self::plus( $date, - ( ( $w - $first + 7 ) % 7 ) );
	}

	/** Published specials: id => values. */
	private static function specials() {
		if ( null === self::$list ) {
			self::$list = array();
			foreach ( get_posts( array( 'post_type' => self::SPECIAL, 'post_status' => 'publish', 'numberposts' => 2000, 'orderby' => 'ID', 'order' => 'ASC', 'no_found_rows' => true ) ) as $p ) {
				self::$list[ $p->ID ] = WBWDS_Records::all( $p->ID );
			}
		}
		return self::$list;
	}

	/** Is a special served on a date? */
	public static function serves( $v, $date ) {
		$start = (string) $v['date'];
		if ( 'weekly' === $v['repeat'] ) {
			$days = array_map( 'intval', array_filter( (array) $v['days'] ) );
			return $days && in_array( self::weekday( $date ), $days, true ) && ( '' === $start || $date >= $start ) && ( '' === (string) $v['until'] || $date <= $v['until'] );
		}
		if ( '' === $start ) {
			return false;
		}
		$last = $v['until'] && $v['until'] >= $start ? $v['until'] : $start;
		return $date >= $start && $date <= $last;
	}

	/**
	 * Specials of a date, in their order.
	 *
	 * @param string $date  Y-m-d.
	 * @param array  $kinds Only these kinds; empty for all.
	 * @return int[]
	 */
	public static function on( $date, $kinds = array() ) {
		$out = array();
		foreach ( self::specials() as $id => $v ) {
			if ( self::serves( $v, $date ) && ( ! $kinds || in_array( (string) $v['kind'], $kinds, true ) ) ) {
				$out[] = $id;
			}
		}
		$list = self::specials();
		usort(
			$out,
			static function ( $a, $b ) use ( $list ) {
				$x = $list[ $a ];
				$y = $list[ $b ];
				$o = array( '' === (string) $x['order'] ? 1000 : (int) $x['order'], '' === (string) $y['order'] ? 1000 : (int) $y['order'] );
				if ( $o[0] !== $o[1] ) {
					return $o[0] - $o[1];
				}
				$t = strcmp( (string) $x['from'], (string) $y['from'] );
				return $t ? $t : strcasecmp( (string) $x['name'], (string) $y['name'] );
			}
		);
		return $out;
	}

	/** The next date after a date with specials, within three weeks, or ''. */
	private static function next_day( $date, $kinds = array() ) {
		for ( $i = 1; $i <= self::AHEAD; $i++ ) {
			$d = self::plus( $date, $i );
			if ( self::on( $d, $kinds ) ) {
				return $d;
			}
		}
		return '';
	}

	/** Sold out on a date: set from the list of specials or the planner. */
	private static function is_sold( $id, $date ) {
		return get_post_meta( $id, '_wbwds_sold', true ) === $date;
	}

	/* ------------------------------------------------------------ what is shown */

	/**
	 * A special as it is shown, with what is missing taken from the dish of the menu.
	 *
	 * @return array name, link, about, price, old, text, diet, allergens, picture (attachment id), from, to, kind.
	 */
	public static function info( $id ) {
		$v    = WBWDS_Records::all( $id );
		$dish = (int) $v['dish'];
		$dish = $dish && 'publish' === get_post_status( $dish ) && self::DISH === get_post_type( $dish ) ? $dish : 0;
		$from = static function ( $key ) use ( $dish ) {
			return $dish ? get_post_meta( $dish, '_wbwrm_' . $key, true ) : '';
		};
		$price = '' !== (string) $v['price'] ? (string) $v['price'] : (string) $from( 'price' );
		$old   = (string) $v['old_price'];
		if ( '' === $old && $dish && '' !== (string) $v['price'] && (float) $from( 'price' ) > (float) $v['price'] ) {
			$old = (string) $from( 'price' );
		}
		$about = '' !== (string) $v['about'] ? (string) $v['about'] : (string) $from( 'about' );
		$diet  = array_filter( (array) $v['diet'] ) ? (array) $v['diet'] : array_filter( (array) $from( 'diet' ) );
		$cont  = array_filter( (array) $v['allergens'] ) ? (array) $v['allergens'] : array_filter( (array) $from( 'allergens' ) );
		$pic   = (int) get_post_thumbnail_id( $id );
		$pic   = $pic ? $pic : ( $dish ? (int) get_post_thumbnail_id( $dish ) : 0 );
		$link  = $dish && is_post_type_viewable( self::DISH ) ? (string) get_permalink( $dish ) : '';
		$times = $v['from'] && $v['to'] && $v['to'] <= $v['from'];
		return array(
			'name'      => (string) $v['name'],
			'link'      => $link,
			'about'     => $about,
			'price'     => $price,
			'old'       => '' !== $price && (float) $old > (float) $price ? $old : '',
			'text'      => (string) $v['price_text'],
			'diet'      => array_values( array_intersect_key( self::diets(), array_flip( $diet ) ) ),
			'allergens' => array_values( array_intersect_key( self::allergens(), array_flip( $cont ) ) ),
			'picture'   => $pic,
			'from'      => $times ? '' : (string) $v['from'],
			'to'        => $times ? '' : (string) $v['to'],
			'kind'      => (string) $v['kind'],
		);
	}

	/** "11:30–14:30", "from 18:00", "until 14:30" or ''. */
	private static function served( $s ) {
		if ( $s['from'] && $s['to'] ) {
			return WBWDS_Kit::hour( $s['from'] ) . '–' . WBWDS_Kit::hour( $s['to'] );
		}
		/* translators: %s: time */
		return $s['from'] ? sprintf( __( 'from %s', 'wbw-restaurant-daily-specials' ), WBWDS_Kit::hour( $s['from'] ) ) : ( $s['to'] ? sprintf( __( 'until %s', 'wbw-restaurant-daily-specials' ), WBWDS_Kit::hour( $s['to'] ) ) : '' );
	}

	private static function price_html( $s ) {
		$out = '' !== $s['price'] ? '<b>' . esc_html( WBWDS_Kit::money( $s['price'] ) ) . '</b>' : '';
		$out = $s['old'] ? '<s>' . esc_html( WBWDS_Kit::money( $s['old'] ) ) . '</s> ' . $out : $out;
		$out .= '' !== $s['text'] ? ' <small>' . esc_html( $s['text'] ) . '</small>' : '';
		return $out ? '<p class="wbwds-cost">' . $out . '</p>' : '';
	}

	/** The moment a special ends on a date, for "Over for today", or 0. */
	private static function ends( $s, $date ) {
		if ( ! $s['to'] || ! WBWDS_Kit::opt( 'times' ) ) {
			return 0;
		}
		return ( new DateTimeImmutable( $date . ' ' . $s['to'] . ':00', wp_timezone() ) )->getTimestamp();
	}

	/**
	 * One special.
	 *
	 * @param int    $id    Special.
	 * @param string $date  The day it is shown for.
	 * @param string $how   cards, list or plan.
	 * @param int    $level Heading level.
	 */
	private static function item( $id, $date, $how, $level = 3 ) {
		$s     = self::info( $id );
		$kinds = self::kinds();
		$sold  = self::is_sold( $id, $date );
		$end   = WBWDS_Kit::today() === $date ? self::ends( $s, $date ) : 0;
		$over  = $end && $end <= time();
		$name  = $s['link'] ? '<a href="' . esc_url( $s['link'] ) . '">' . esc_html( $s['name'] ) . '</a>' : esc_html( $s['name'] );
		$tags  = '<span class="wbwds-kind">' . esc_html( isset( $kinds[ $s['kind'] ] ) ? $kinds[ $s['kind'] ] : '' ) . '</span>';
		$tags .= $sold ? ' ' . WBWDS_Kit::badge( __( 'Sold out', 'wbw-restaurant-daily-specials' ), 'off' ) : '';
		$tags .= ! $sold && $end ? ' <span class="wbwds-badge is-off" data-over' . ( $over ? '' : ' hidden' ) . '>' . esc_html__( 'Over for today', 'wbw-restaurant-daily-specials' ) . '</span>' : '';
		$time  = WBWDS_Kit::opt( 'times' ) ? self::served( $s ) : '';
		$text  = '<p class="wbwds-tags">' . $tags . ( $time ? ' <span class="wbwds-time">' . esc_html( $time ) . '</span>' : '' ) . '</p>';
		$text .= '<h' . $level . ' class="wbwds-name">' . $name . '</h' . $level . '>';
		$text .= '' !== $s['about'] && 'plan' !== $how ? '<p class="wbwds-about">' . esc_html( $s['about'] ) . '</p>' : '';
		$text .= self::price_html( $s );
		if ( $s['diet'] ) {
			$text .= '<ul class="wbwds-marks" role="list"><li>' . implode( '</li><li>', array_map( 'esc_html', $s['diet'] ) ) . '</li></ul>';
		}
		if ( $s['allergens'] && WBWDS_Kit::opt( 'contain' ) ) {
			/* translators: %s: list of allergens */
			$text .= '<p class="wbwds-contains">' . esc_html( sprintf( __( 'Contains: %s', 'wbw-restaurant-daily-specials' ), implode( ', ', $s['allergens'] ) ) ) . '</p>';
		}
		$pic = '';
		if ( 'cards' === $how ) {
			$pic = '<div class="wbwds-pic">' . ( $s['picture'] ? wp_get_attachment_image( $s['picture'], 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : WBWDS_Kit::car() ) . '</div>';
		}
		$class = 'wbwds-special' . ( $sold ? ' is-sold' : '' ) . ( $over ? ' is-over' : '' );
		return '<li class="' . $class . '"' . ( $end ? ' data-end="' . esc_attr( $end ) . '"' : '' ) . '>' . $pic . '<div class="wbwds-what">' . $text . '</div></li>';
	}

	/* ------------------------------------------------------------ on the page */

	public static function shortcodes() {
		$words = array( 'specials', 'lunch', 'restaurant', 'menu' );
		$kinds = array( '' => __( 'All', 'wbw-restaurant-daily-specials' ) ) + self::kinds();
		$yes   = array( 'yes' => __( 'Yes', 'wbw-restaurant-daily-specials' ), 'no' => __( 'No', 'wbw-restaurant-daily-specials' ) );
		return array(
			'wbw_daily_specials' => array(
				'title'    => __( 'WBW Daily Specials', 'wbw-restaurant-daily-specials' ),
				'about'    => __( 'Today’s specials, with pictures, prices and allergens.', 'wbw-restaurant-daily-specials' ),
				'icon'     => 'food',
				'words'    => $words,
				'call'     => array( __CLASS__, 'today_list' ),
				'examples' => array( '[wbw_daily_specials kind="soup" design="list"]', '[wbw_daily_specials day="tomorrow" title="Tomorrow"]' ),
				'atts'     => array(
					'title'  => array( __( 'Title', 'wbw-restaurant-daily-specials' ), __( 'Type none to hide it.', 'wbw-restaurant-daily-specials' ) ),
					'day'    => array( __( 'Day', 'wbw-restaurant-daily-specials' ), __( 'today, tomorrow or a date like 2027-01-15.', 'wbw-restaurant-daily-specials' ) ),
					'kind'   => array( __( 'Kind', 'wbw-restaurant-daily-specials' ), __( 'One kind, or several with commas.', 'wbw-restaurant-daily-specials' ), $kinds ),
					'design' => array( __( 'Design', 'wbw-restaurant-daily-specials' ), '', array( '' => __( 'As in the settings', 'wbw-restaurant-daily-specials' ), 'cards' => __( 'Cards with pictures', 'wbw-restaurant-daily-specials' ), 'list' => __( 'List like a menu', 'wbw-restaurant-daily-specials' ) ) ),
					'next'   => array( __( 'Next day when there are none', 'wbw-restaurant-daily-specials' ), '', $yes ),
				),
			),
			'wbw_lunch_plan'     => array(
				'title'    => __( 'WBW Lunch Plan', 'wbw-restaurant-daily-specials' ),
				'about'    => __( 'The specials of a whole week, day by day, ready to print.', 'wbw-restaurant-daily-specials' ),
				'icon'     => 'calendar-alt',
				'words'    => $words,
				'call'     => array( __CLASS__, 'plan' ),
				'examples' => array( '[wbw_lunch_plan week="next"]', '[wbw_lunch_plan kind="lunch,soup" switch="no"]' ),
				'atts'     => array(
					'title'  => array( __( 'Title', 'wbw-restaurant-daily-specials' ), __( 'Type none to hide it.', 'wbw-restaurant-daily-specials' ) ),
					'week'   => array( __( 'Week', 'wbw-restaurant-daily-specials' ), '', array( 'this' => __( 'This week', 'wbw-restaurant-daily-specials' ), 'next' => __( 'Next week', 'wbw-restaurant-daily-specials' ) ) ),
					'kind'   => array( __( 'Kind', 'wbw-restaurant-daily-specials' ), __( 'One kind, or several with commas. Empty: as in the settings.', 'wbw-restaurant-daily-specials' ), $kinds ),
					'switch' => array( __( 'Buttons for this week and next week', 'wbw-restaurant-daily-specials' ), '', $yes ),
				),
			),
			'wbw_todays_special' => array(
				'title' => __( 'WBW Today’s Special', 'wbw-restaurant-daily-specials' ),
				'about' => __( 'One line with today’s first special, for a header, a sidebar or a footer.', 'wbw-restaurant-daily-specials' ),
				'icon'  => 'food',
				'words' => $words,
				'call'  => array( __CLASS__, 'line' ),
				'atts'  => array(
					'kind' => array( __( 'Kind', 'wbw-restaurant-daily-specials' ), '', $kinds ),
				),
			),
		);
	}

	/** Kinds from a shortcode: "lunch, soup" as a list of keys. */
	private static function kinds_of( $text ) {
		return array_values( array_intersect( array_map( 'trim', explode( ',', strtolower( (string) $text ) ) ), array_keys( self::kinds() ) ) );
	}

	private static function atts( $atts, $keys ) {
		return array_map( 'strval', array_filter( (array) $atts, 'is_scalar' ) ) + array_fill_keys( $keys, '' );
	}

	/** The date a shortcode asks for. */
	private static function day_of( $text ) {
		$text = strtolower( trim( (string) $text ) );
		if ( 'tomorrow' === $text ) {
			return self::plus( WBWDS_Kit::today(), 1 );
		}
		$d = WBWDS_Kit::date( $text );
		return $d ? $d : WBWDS_Kit::today();
	}

	/** "Today", "Tomorrow" or "Monday, 5 January". */
	private static function day_name( $date ) {
		$today = WBWDS_Kit::today();
		if ( $date === $today ) {
			return __( 'Today', 'wbw-restaurant-daily-specials' );
		}
		if ( self::plus( $today, 1 ) === $date ) {
			return __( 'Tomorrow', 'wbw-restaurant-daily-specials' );
		}
		return WBWDS_Kit::day( $date, 'l, ' . self::short_date() );
	}

	/** The date format of the website without the year, when it has one. */
	private static function short_date() {
		$f = trim( preg_replace( '/[,\s\/.-]*[yYo][,\s\/.-]*/', ' ', (string) get_option( 'date_format' ) ) );
		return '' !== $f && preg_match( '/[dj]/', $f ) && preg_match( '/[FMmn]/', $f ) ? $f : 'j F';
	}

	private static function list_html( $ids, $date, $how, $level ) {
		$out = '';
		foreach ( $ids as $id ) {
			$out .= self::item( $id, $date, $how, $level );
		}
		return '<ul class="wbwds-specials is-' . esc_attr( $how ) . '" role="list">' . $out . '</ul>';
	}

	private static function menu_link() {
		$page = (int) WBWDS_Kit::opt( 'menu_page' );
		return $page && 'publish' === get_post_status( $page ) ? '<p class="wbwds-more-link"><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html__( 'See the whole menu', 'wbw-restaurant-daily-specials' ) . ' →</a></p>' : '';
	}

	public static function today_list( $atts = array() ) {
		$a     = self::atts( $atts, array( 'title', 'day', 'kind', 'design', 'next' ) );
		$date  = self::day_of( $a['day'] );
		$kinds = self::kinds_of( $a['kind'] );
		$how   = in_array( $a['design'], array( 'cards', 'list' ), true ) ? $a['design'] : ( 'list' === WBWDS_Kit::opt( 'design' ) ? 'list' : 'cards' );
		$title = WBWDS_Kit::title( $a['title'], WBWDS_Kit::opt( 'title' ) );
		$level = $title ? 3 : 2;
		$ids   = self::on( $date, $kinds );
		$out   = WBWDS_Kit::open( 'wbwds-daily' ) . $title;
		if ( $ids ) {
			$out .= WBWDS_Kit::today() !== $date && '' === trim( $a['title'] ) ? '<p class="wbwds-for">' . esc_html( self::day_name( $date ) ) . '</p>' : '';
			$out .= self::list_html( $ids, $date, $how, $level );
		} else {
			$next = WBWDS_Kit::yes( $a['next'], WBWDS_Kit::opt( 'next' ) ) ? self::next_day( $date, $kinds ) : '';
			$none = (string) WBWDS_Kit::opt( 'none' );
			$out .= '' !== $none && ( ! $next || WBWDS_Kit::today() === $date ) ? '<p class="wbwds-say">' . esc_html( $none ) . '</p>' : '';
			if ( $next ) {
				/* translators: %s: day, for example Tomorrow or Monday, 5 January */
				$out .= '<p class="wbwds-for">' . esc_html( sprintf( __( 'Next specials: %s', 'wbw-restaurant-daily-specials' ), self::day_name( $next ) ) ) . '</p>';
				$out .= self::list_html( self::on( $next, $kinds ), $next, $how, $level );
			} elseif ( ! self::specials() ) {
				$out .= WBWDS_Kit::hint( __( 'Add your first special under Daily Specials → Add Special.', 'wbw-restaurant-daily-specials' ) );
			}
		}
		return $out . self::menu_link() . WBWDS_Kit::close();
	}

	/** The week of the plan: 0 is this week, 1 next week. */
	private static function week_asked( $usual ) {
		$asked = WBWDS_Kit::get( 'wbwds_week' );
		if ( in_array( $asked, array( '0', '1' ), true ) ) {
			return (int) $asked;
		}
		return 'next' === strtolower( trim( (string) $usual ) ) ? 1 : 0;
	}

	public static function plan( $atts = array() ) {
		$a     = self::atts( $atts, array( 'title', 'week', 'kind', 'switch' ) );
		$week  = self::week_asked( $a['week'] );
		$today = WBWDS_Kit::today();
		$start = self::plus( self::week_start( $today ), 7 * $week );
		$kinds = '' !== $a['kind'] ? self::kinds_of( $a['kind'] ) : array_values( array_filter( (array) WBWDS_Kit::opt( 'plan_kinds' ) ) );
		$days  = array_map( 'intval', array_filter( (array) WBWDS_Kit::opt( 'plan_days' ) ) );
		$days  = $days ? $days : range( 1, 7 );
		$own   = trim( $a['title'] );
		$title = WBWDS_Kit::title( $own, $week && '' === $own ? __( 'Lunch next week', 'wbw-restaurant-daily-specials' ) : WBWDS_Kit::opt( 'week_title' ) );
		$end   = self::plus( $start, 6 );
		$out   = WBWDS_Kit::open( 'wbwds-plan' ) . $title;
		/* translators: 1: first day, 2: last day */
		$out  .= '<p class="wbwds-range-text">' . esc_html( sprintf( __( '%1$s to %2$s', 'wbw-restaurant-daily-specials' ), WBWDS_Kit::day( $start, self::short_date() ), WBWDS_Kit::day( $end, self::short_date() ) ) ) . '</p>';
		if ( WBWDS_Kit::yes( $a['switch'], true ) ) {
			$out .= '<nav class="wbwds-weeks" aria-label="' . esc_attr__( 'Week', 'wbw-restaurant-daily-specials' ) . '"><a href="' . esc_url( add_query_arg( 'wbwds_week', '0' ) ) . '"' . ( $week ? '' : ' aria-current="page"' ) . '>' . esc_html__( 'This week', 'wbw-restaurant-daily-specials' ) . '</a><a href="' . esc_url( add_query_arg( 'wbwds_week', '1' ) ) . '"' . ( $week ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Next week', 'wbw-restaurant-daily-specials' ) . '</a></nav>';
		}
		$deal = (string) WBWDS_Kit::opt( 'deal' );
		$out .= '' !== $deal ? '<p class="wbwds-deal">' . esc_html( $deal ) . '</p>' : '';
		$out .= '<ol class="wbwds-week-plan" role="list">';
		$names = self::weekdays();
		$level = $title ? 3 : 2;
		$any   = false;
		for ( $i = 0; $i < 7; $i++ ) {
			$date = self::plus( $start, $i );
			$n    = self::weekday( $date );
			if ( ! in_array( $n, $days, true ) ) {
				continue;
			}
			$ids  = self::on( $date, $kinds );
			$any  = $any || $ids;
			$past = $date < $today;
			$out .= '<li class="wbwds-plan-day' . ( $date === $today ? ' is-today' : '' ) . ( $past ? ' is-past' : '' ) . '"><h' . $level . ' class="wbwds-plan-head"><span>' . esc_html( $names[ $n ] ) . '</span> <small>' . esc_html( WBWDS_Kit::day( $date, self::short_date() ) ) . '</small>' . ( $date === $today ? ' ' . WBWDS_Kit::badge( __( 'Today', 'wbw-restaurant-daily-specials' ) ) : '' ) . '</h' . $level . '>';
			if ( $ids ) {
				$out .= self::list_html( $ids, $date, 'plan', $level + 1 );
			} else {
				$out .= '<p class="wbwds-plan-none">' . esc_html( (string) WBWDS_Kit::opt( 'closed' ) ) . '</p>';
			}
			$out .= '</li>';
		}
		$out .= '</ol>';
		$out .= ! $any && ! self::specials() ? WBWDS_Kit::hint( __( 'Add your specials under Daily Specials → Add Special, or plan the week under Daily Specials → Week planner.', 'wbw-restaurant-daily-specials' ) ) : '';
		$note = (string) WBWDS_Kit::opt( 'week_note' );
		$out .= '' !== $note ? '<p class="wbwds-note">' . nl2br( esc_html( $note ) ) . '</p>' : '';
		$out .= '<p class="wbwds-plan-acts">' . WBWDS_Kit::print_button( __( 'Print the plan', 'wbw-restaurant-daily-specials' ) ) . '</p>';
		return $out . WBWDS_Kit::close();
	}

	/** Today's first special in one line, or ''. */
	private static function first_line( $kinds, $link = '' ) {
		$today = WBWDS_Kit::today();
		foreach ( self::on( $today, $kinds ) as $id ) {
			if ( self::is_sold( $id, $today ) ) {
				continue;
			}
			$s    = self::info( $id );
			$end  = self::ends( $s, $today );
			if ( $end && $end <= time() ) {
				continue;
			}
			$text = '<strong>' . esc_html( $s['name'] ) . '</strong>' . ( '' !== $s['price'] ? ' <span class="wbwds-line-price">' . esc_html( WBWDS_Kit::money( $s['price'] ) ) . '</span>' : '' );
			$text = $link ? '<a href="' . esc_url( $link ) . '">' . $text . '</a>' : ( $s['link'] ? '<a href="' . esc_url( $s['link'] ) . '">' . $text . '</a>' : $text );
			return array( $text, $end );
		}
		return array( '', 0 );
	}

	public static function line( $atts = array() ) {
		$a    = self::atts( $atts, array( 'kind' ) );
		$line = self::first_line( self::kinds_of( $a['kind'] ) );
		if ( '' === $line[0] ) {
			return WBWDS_Kit::hint( __( 'Today has no special that is still served, so this line is hidden.', 'wbw-restaurant-daily-specials' ) );
		}
		return WBWDS_Kit::open( 'wbwds-today' ) . '<p class="wbwds-one-line"' . ( $line[1] ? ' data-end="' . esc_attr( $line[1] ) . '" data-hide' : '' ) . '><span class="wbwds-kind">' . esc_html( (string) WBWDS_Kit::opt( 'bar_text' ) ) . '</span> ' . $line[0] . '</p>' . WBWDS_Kit::close();
	}

	/** The bar at the top of every page. */
	public static function bar() {
		if ( ! WBWDS_Kit::opt( 'bar' ) || is_admin() || is_feed() ) {
			return;
		}
		$page = (int) WBWDS_Kit::opt( 'bar_page' );
		$link = $page && 'publish' === get_post_status( $page ) ? (string) get_permalink( $page ) : '';
		$line = self::first_line( array(), $link );
		if ( '' === $line[0] ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made with escaped parts.
		echo WBWDS_Kit::open( 'wbwds-bar-top' ) . '<p class="wbwds-one-line"' . ( $line[1] ? ' data-end="' . esc_attr( $line[1] ) . '" data-hide' : '' ) . '><span class="wbwds-kind">' . esc_html( (string) WBWDS_Kit::opt( 'bar_text' ) ) . '</span> ' . $line[0] . '</p>' . WBWDS_Kit::close();
	}

	/* ------------------------------------------------------------ dashboard */

	public static function admin_menu() {
		$base                 = 'edit.php?post_type=' . self::SPECIAL;
		self::$hooks['week'] = add_submenu_page( $base, __( 'Week planner', 'wbw-restaurant-daily-specials' ), __( 'Week planner', 'wbw-restaurant-daily-specials' ), 'edit_others_posts', 'wbwds-week', array( __CLASS__, 'planner' ), 1 );
	}

	public static function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( in_array( $hook, self::$hooks, true ) || ( $screen && self::SPECIAL === $screen->post_type ) ) {
			wp_enqueue_style( 'wbwds-app' );
			wp_enqueue_script( 'wbwds-app' );
		}
	}

	public static function column( $key, $id ) {
		$v = WBWDS_Records::all( $id );
		if ( 'when' === $key ) {
			return esc_html( self::schedule( $v ) );
		}
		if ( 'today' === $key ) {
			$today = WBWDS_Kit::today();
			if ( ! self::serves( $v, $today ) ) {
				return '—';
			}
			return self::is_sold( $id, $today ) ? '<span class="wbwds-state is-off">' . esc_html__( 'Sold out', 'wbw-restaurant-daily-specials' ) . '</span>' : '<span class="wbwds-state is-on">' . esc_html__( 'Served', 'wbw-restaurant-daily-specials' ) . '</span>';
		}
		return '';
	}

	/** When a special is served, in words. */
	public static function schedule( $v ) {
		$time = self::served( array( 'from' => $v['from'] && $v['to'] && $v['to'] <= $v['from'] ? '' : $v['from'], 'to' => $v['from'] && $v['to'] && $v['to'] <= $v['from'] ? '' : $v['to'] ) );
		if ( 'weekly' === $v['repeat'] ) {
			$days = array_intersect_key( self::weekdays( true ), array_flip( array_map( 'intval', array_filter( (array) $v['days'] ) ) ) );
			if ( ! $days ) {
				return __( 'No weekday ticked', 'wbw-restaurant-daily-specials' );
			}
			/* translators: %s: weekdays */
			$text = 7 === count( $days ) ? __( 'Every day', 'wbw-restaurant-daily-specials' ) : sprintf( __( 'Every %s', 'wbw-restaurant-daily-specials' ), implode( ', ', $days ) );
			/* translators: %s: date */
			$text .= $v['date'] && $v['date'] > WBWDS_Kit::today() ? ', ' . sprintf( __( 'from %s', 'wbw-restaurant-daily-specials' ), WBWDS_Kit::day( $v['date'] ) ) : '';
			/* translators: %s: date */
			$text .= $v['until'] ? ', ' . sprintf( __( 'until %s', 'wbw-restaurant-daily-specials' ), WBWDS_Kit::day( $v['until'] ) ) : '';
		} else {
			if ( ! $v['date'] ) {
				return __( 'No date', 'wbw-restaurant-daily-specials' );
			}
			$text = WBWDS_Kit::day( $v['date'] ) . ( $v['until'] && $v['until'] > $v['date'] ? ' – ' . WBWDS_Kit::day( $v['until'] ) : '' );
		}
		return $text . ( $time ? ', ' . $time : '' );
	}

	public static function row_actions( $actions, $post ) {
		if ( self::SPECIAL === $post->post_type && 'publish' === $post->post_status && self::serves( WBWDS_Records::all( $post->ID ), WBWDS_Kit::today() ) ) {
			$sold                  = self::is_sold( $post->ID, WBWDS_Kit::today() );
			$actions['wbwds_sold'] = '<a href="' . esc_url( self::sold_url( $post->ID ) ) . '">' . esc_html( $sold ? __( 'Available again', 'wbw-restaurant-daily-specials' ) : __( 'Sold out today', 'wbw-restaurant-daily-specials' ) ) . '</a>';
		}
		return $actions;
	}

	private static function sold_url( $id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wbwds_sold&id=' . $id ), 'wbwds_sold_' . $id );
	}

	private static function back( $args ) {
		$to = wp_get_referer();
		$to = $to ? $to : admin_url( 'edit.php?post_type=' . self::SPECIAL . '&page=wbwds-week' );
		wp_safe_redirect( add_query_arg( $args, remove_query_arg( array( 'wbwds_done', 'wbwds_copied' ), $to ) ) );
		exit;
	}

	/** Sold out today, or available again. */
	public static function sold() {
		$id = absint( WBWDS_Kit::get( 'id' ) );
		if ( ! $id || self::SPECIAL !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( sanitize_key( WBWDS_Kit::get( '_wpnonce' ) ), 'wbwds_sold_' . $id ) ) {
			wp_die( esc_html__( 'This link is too old. Go back and try again.', 'wbw-restaurant-daily-specials' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		$today = WBWDS_Kit::today();
		if ( self::is_sold( $id, $today ) ) {
			delete_post_meta( $id, '_wbwds_sold' );
			$done = 'on';
		} else {
			update_post_meta( $id, '_wbwds_sold', $today );
			$done = 'off';
		}
		self::back( array( 'wbwds_done' => $done ) );
	}

	/** Copies the one-day specials of a week to the week after it. */
	public static function copy() {
		if ( ! current_user_can( 'edit_others_posts' ) || ! isset( $_POST['wbwds_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwds_nonce'] ) ), 'wbwds_copy' ) ) {
			wp_die( esc_html__( 'This link is too old. Go back and try again.', 'wbw-restaurant-daily-specials' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		$start = isset( $_POST['start'] ) ? WBWDS_Kit::date( sanitize_text_field( wp_unslash( $_POST['start'] ) ) ) : '';
		$start = $start ? self::week_start( $start ) : self::week_start( WBWDS_Kit::today() );
		$end   = self::plus( $start, 6 );
		$made  = 0;
		$have  = array();
		foreach ( self::specials() as $v ) {
			if ( 'dates' === $v['repeat'] ) {
				$have[ $v['date'] . '|' . mb_strtolower( (string) $v['name'] ) ] = true;
			}
		}
		foreach ( self::specials() as $id => $v ) {
			if ( 'dates' !== $v['repeat'] || $v['date'] < $start || $v['date'] > $end || ( $v['until'] && $v['until'] > $v['date'] ) ) {
				continue;
			}
			$new = self::plus( $v['date'], 7 );
			if ( isset( $have[ $new . '|' . mb_strtolower( (string) $v['name'] ) ] ) ) {
				continue;
			}
			$values         = $v;
			$values['date'] = $new;
			$values['until'] = '';
			$copy           = WBWDS_Records::add( self::SPECIAL, $values );
			if ( ! is_wp_error( $copy ) ) {
				$pic = (int) get_post_thumbnail_id( $id );
				if ( $pic ) {
					set_post_thumbnail( $copy, $pic );
				}
				++$made;
			}
		}
		self::back( array( 'wbwds_copied' => $made ) );
	}

	public static function planner() {
		$today = WBWDS_Kit::today();
		$week  = 'next' === WBWDS_Kit::get( 'show' ) ? 1 : 0;
		$start = self::plus( self::week_start( $today ), 7 * $week );
		$names = self::weekdays();
		$kinds = self::kinds();
		$base  = admin_url( 'edit.php?post_type=' . self::SPECIAL . '&page=wbwds-week' );
		echo '<div class="wrap wbwds-planner"><h1 class="wp-heading-inline">' . esc_html__( 'Week planner', 'wbw-restaurant-daily-specials' ) . '</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::SPECIAL ) ) . '">' . esc_html__( 'Add Special', 'wbw-restaurant-daily-specials' ) . '</a><hr class="wp-header-end">';
		$copied = WBWDS_Kit::get( 'wbwds_copied' );
		if ( '' !== $copied ) {
			/* translators: %s: number of specials */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( '0' === $copied ? __( 'Nothing was copied: next week already has these specials, or this week has no one-day specials.', 'wbw-restaurant-daily-specials' ) : sprintf( _n( '%s special was copied to next week.', '%s specials were copied to next week.', (int) $copied, 'wbw-restaurant-daily-specials' ), number_format_i18n( (int) $copied ) ) ) . '</p></div>';
		}
		$done = WBWDS_Kit::get( 'wbwds_done' );
		if ( '' !== $done ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( 'off' === $done ? __( 'Marked as sold out for today. Tomorrow it is served again.', 'wbw-restaurant-daily-specials' ) : __( 'Available again today.', 'wbw-restaurant-daily-specials' ) ) . '</p></div>';
		}
		echo '<p>' . esc_html__( 'All specials of a week, day by day. Click + to add a special on that day, or a special to change it. Specials served every week are shown on each of their days.', 'wbw-restaurant-daily-specials' ) . '</p>';
		echo '<p class="wbwds-tabs"><a class="button' . ( $week ? '' : ' button-primary' ) . '" href="' . esc_url( $base ) . '">' . esc_html__( 'This week', 'wbw-restaurant-daily-specials' ) . '</a> <a class="button' . ( $week ? ' button-primary' : '' ) . '" href="' . esc_url( add_query_arg( 'show', 'next', $base ) ) . '">' . esc_html__( 'Next week', 'wbw-restaurant-daily-specials' ) . '</a></p>';
		echo '<div class="wbwds-grid-week">';
		for ( $i = 0; $i < 7; $i++ ) {
			$date = self::plus( $start, $i );
			$n    = self::weekday( $date );
			echo '<section class="wbwds-pday' . ( $date === $today ? ' is-today' : '' ) . ( $date < $today ? ' is-past' : '' ) . '"><h2>' . esc_html( $names[ $n ] ) . ' <small>' . esc_html( WBWDS_Kit::day( $date, self::short_date() ) ) . '</small></h2><ul>';
			foreach ( self::on( $date ) as $id ) {
				$s    = self::info( $id );
				$sold = self::is_sold( $id, $date );
				$rep  = 'weekly' === WBWDS_Records::get( $id, 'repeat' );
				echo '<li class="' . ( $sold ? 'is-sold' : '' ) . '"><a href="' . esc_url( get_edit_post_link( $id ) ) . '"><strong>' . esc_html( $s['name'] ) . '</strong></a><span>' . esc_html( ( isset( $kinds[ $s['kind'] ] ) ? $kinds[ $s['kind'] ] : '' ) . ( '' !== $s['price'] ? ' · ' . WBWDS_Kit::money( $s['price'] ) : '' ) . ( $rep ? ' · ' . __( 'every week', 'wbw-restaurant-daily-specials' ) : '' ) ) . '</span>';
				if ( $date === $today ) {
					echo ' <a class="wbwds-sold-link" href="' . esc_url( self::sold_url( $id ) ) . '">' . esc_html( $sold ? __( 'Available again', 'wbw-restaurant-daily-specials' ) : __( 'Sold out today', 'wbw-restaurant-daily-specials' ) ) . '</a>';
				}
				echo '</li>';
			}
			echo '</ul>';
			if ( $date >= $today ) {
				/* translators: %s: day */
				echo '<a class="wbwds-add" href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::SPECIAL . '&wbwds_date=' . $date ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Add a special on %s', 'wbw-restaurant-daily-specials' ), WBWDS_Kit::day( $date ) ) ) . '">+ ' . esc_html__( 'Add', 'wbw-restaurant-daily-specials' ) . '</a>';
			}
			echo '</section>';
		}
		echo '</div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbwds-copy-week"><input type="hidden" name="action" value="wbwds_copy"><input type="hidden" name="start" value="' . esc_attr( $start ) . '">';
		wp_nonce_field( 'wbwds_copy', 'wbwds_nonce' );
		/* translators: 1: first day, 2: last day */
		echo '<h2>' . esc_html__( 'Plan the next week in one click', 'wbw-restaurant-daily-specials' ) . '</h2><p>' . esc_html( sprintf( __( 'Copy every one-day special of %1$s to %2$s to the same weekday one week later. Change the copies afterwards. Specials that are already there are not copied again.', 'wbw-restaurant-daily-specials' ), WBWDS_Kit::day( $start, self::short_date() ), WBWDS_Kit::day( self::plus( $start, 6 ), self::short_date() ) ) ) . '</p>';
		submit_button( __( 'Copy this week to the next week', 'wbw-restaurant-daily-specials' ), 'secondary', 'submit', false );
		echo '</form></div>';
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::today_list( array( 'next' => 'yes' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Add a special', 'wbw-restaurant-daily-specials' ), __( 'Daily Specials → Add Special. Type the name, choose the kind and the date, and add a picture and a price.', 'wbw-restaurant-daily-specials' ) ),
			array( __( 'Repeat it every week', 'wbw-restaurant-daily-specials' ), __( 'For a soup on Mondays or fish on Fridays, choose “Every week” and tick the days. It then comes back by itself.', 'wbw-restaurant-daily-specials' ) ),
			array( __( 'Use your menu', 'wbw-restaurant-daily-specials' ), __( 'With WBW Restaurant Menu, choose a dish: its picture, description, price and allergens are used when you leave them empty.', 'wbw-restaurant-daily-specials' ) ),
			array( __( 'Show today’s specials', 'wbw-restaurant-daily-specials' ), __( 'Add the “WBW Daily Specials” block or [wbw_daily_specials] to your home page.', 'wbw-restaurant-daily-specials' ) ),
			array( __( 'Print the lunch plan', 'wbw-restaurant-daily-specials' ), __( 'Add the “WBW Lunch Plan” block or [wbw_lunch_plan] to a page, open it and click Print the plan.', 'wbw-restaurant-daily-specials' ) ),
			array( __( 'Plan the week', 'wbw-restaurant-daily-specials' ), __( 'Daily Specials → Week planner shows all days. Copy a week to the next one, and mark a dish as sold out for today.', 'wbw-restaurant-daily-specials' ) ),
		);
	}
}
