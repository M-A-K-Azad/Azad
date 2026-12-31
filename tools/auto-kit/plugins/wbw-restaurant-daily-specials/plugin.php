<?php
/**
 * Daily specials: dish of the day, soup, lunch and offers on chosen dates or weekdays, the weekly lunch plan and a bar for every page.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const SPECIAL = 'wbwqq_special';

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
			add_action( 'admin_post_wbwqq_copy', array( __CLASS__, 'copy' ) );
			add_action( 'admin_post_wbwqq_sold', array( __CLASS__, 'sold' ) );
		}
	}

	public static function menu() {
		return __( 'Daily Specials', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-food';
	}

	public static function about() {
		return __( 'Your dish of the day, soup, lunch plan and offers, on chosen dates or on the same weekdays every week.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#b45309', __( 'Saffron', 'wbw-qq-slug' ) );
	}

	public static function presets() {
		return array(
			__( 'Red Wine', 'wbw-qq-slug' ) => array( '#9f1239', '#ffffff', '#111827' ),
			__( 'Olive', 'wbw-qq-slug' )    => array( '#4d5d1e', '#fffdf5', '#1f2410' ),
			__( 'Ocean', 'wbw-qq-slug' )    => array( '#0e7490', '#ffffff', '#10202a' ),
			__( 'Night', 'wbw-qq-slug' )    => array( '#fbbf24', '#1c1917', '#f5f0e8' ),
		);
	}

	/** A bowl with steam, for a special without a picture. */
	public static function drawing() {
		return '<svg class="wbwqq-car" viewBox="0 0 120 60" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M24 30h72a36 22 0 0 1-72 0zM50 52h20M48 8c-4 5 4 9 0 14M60 6c-4 5 4 9 0 14M72 8c-4 5 4 9 0 14"/></g></svg>';
	}

	/* ------------------------------------------------------------ lists */

	public static function kinds() {
		return array(
			'day'     => __( 'Dish of the day', 'wbw-qq-slug' ),
			'lunch'   => __( 'Lunch', 'wbw-qq-slug' ),
			'soup'    => __( 'Soup of the day', 'wbw-qq-slug' ),
			'chef'    => __( 'Chef’s special', 'wbw-qq-slug' ),
			'dessert' => __( 'Dessert', 'wbw-qq-slug' ),
			'drink'   => __( 'Drink', 'wbw-qq-slug' ),
			'deal'    => __( 'Offer', 'wbw-qq-slug' ),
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
			'vegetarian' => __( 'Vegetarian', 'wbw-qq-slug' ),
			'vegan'      => __( 'Vegan', 'wbw-qq-slug' ),
			'halal'      => __( 'Halal', 'wbw-qq-slug' ),
			'kosher'     => __( 'Kosher', 'wbw-qq-slug' ),
			'nogluten'   => __( 'Gluten-free', 'wbw-qq-slug' ),
			'nolactose'  => __( 'Lactose-free', 'wbw-qq-slug' ),
		);
	}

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

	/* ------------------------------------------------------------ entries */

	/** A date asked for in the address of a new special, from the planner. */
	private static function asked_date() {
		global $pagenow;
		$d = WBWQQ_Kit::date( WBWQQ_Kit::get( 'wbwqq_date' ) );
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
				'one'     => __( 'Special', 'wbw-qq-slug' ),
				'many'    => __( 'Specials', 'wbw-qq-slug' ),
				'title'   => array( 'name' ),
				'picture' => true,
				'csv'     => 'both',
				'intro'   => __( 'A name and the days are needed. Choose a dish from your menu to use its picture, description, price and allergens when you leave them empty here.', 'wbw-qq-slug' ),
				'columns' => array(
					'when'  => __( 'Served', 'wbw-qq-slug' ),
					'today' => __( 'Today', 'wbw-qq-slug' ),
				),
				'groups'  => array(
					'dish'  => __( 'Special', 'wbw-qq-slug' ),
					'when'  => __( 'When', 'wbw-qq-slug' ),
					'price' => __( 'Price', 'wbw-qq-slug' ),
					'food'  => __( 'What is in it', 'wbw-qq-slug' ),
				),
				'fields'  => array(
					'name'       => array( 'group' => 'dish', 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 120, 'help' => __( 'For example: Lamb tagine with couscous.', 'wbw-qq-slug' ) ),
					'kind'       => array( 'group' => 'dish', 'type' => 'choice', 'label' => __( 'Kind', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'day', 'column' => true, 'filter' => true, 'options' => self::kinds() ),
					'dish'       => array( 'group' => 'dish', 'type' => 'post', 'post_type' => self::DISH, 'label' => __( 'Dish from your menu', 'wbw-qq-slug' ), 'help' => __( 'Optional. Needs WBW Restaurant Menu. The name of the special then links to the page of the dish.', 'wbw-qq-slug' ) ),
					'about'      => array( 'group' => 'dish', 'type' => 'area', 'label' => __( 'Description', 'wbw-qq-slug' ), 'max' => 400, 'rows' => 2 ),
					'repeat'     => array( 'group' => 'when', 'type' => 'choice', 'label' => __( 'Served', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'dates', 'options' => array( 'dates' => __( 'On a date, or every day from the date to the last day', 'wbw-qq-slug' ), 'weekly' => __( 'Every week on the days ticked below', 'wbw-qq-slug' ) ) ),
					'date'       => array( 'group' => 'when', 'type' => 'date', 'label' => __( 'Date', 'wbw-qq-slug' ), 'default' => $asked ? $asked : WBWQQ_Kit::today(), 'help' => __( 'Every week: the first week. Leave empty to start now.', 'wbw-qq-slug' ) ),
					'until'      => array( 'group' => 'when', 'type' => 'date', 'label' => __( 'Last day', 'wbw-qq-slug' ), 'help' => __( 'Optional. Leave empty for one day, or, every week, for no end.', 'wbw-qq-slug' ) ),
					'days'       => array( 'group' => 'when', 'type' => 'checks', 'label' => __( 'Every week on', 'wbw-qq-slug' ), 'options' => self::weekdays() ),
					'from'       => array( 'group' => 'when', 'type' => 'time', 'label' => __( 'Served from', 'wbw-qq-slug' ), 'help' => __( 'Optional, for example 11:30.', 'wbw-qq-slug' ) ),
					'to'         => array( 'group' => 'when', 'type' => 'time', 'label' => __( 'Served until', 'wbw-qq-slug' ), 'help' => __( 'After this time the special shows “Over for today”.', 'wbw-qq-slug' ) ),
					'order'      => array( 'group' => 'when', 'type' => 'whole', 'label' => __( 'Place in the order', 'wbw-qq-slug' ), 'max' => 999, 'help' => __( '1 comes first on the day. Empty comes after, by time.', 'wbw-qq-slug' ) ),
					'price'      => array( 'group' => 'price', 'type' => 'money', 'label' => __( 'Price', 'wbw-qq-slug' ), 'column' => true, 'help' => __( 'Empty: the price of the dish from your menu, if you chose one.', 'wbw-qq-slug' ) ),
					'old_price'  => array( 'group' => 'price', 'type' => 'money', 'label' => __( 'Usual price', 'wbw-qq-slug' ), 'help' => __( 'Shown crossed out when it is higher. Empty: the menu price of the dish, when it is higher.', 'wbw-qq-slug' ) ),
					'price_text' => array( 'group' => 'price', 'type' => 'text', 'label' => __( 'Text next to the price', 'wbw-qq-slug' ), 'max' => 60, 'help' => __( 'For example: with a drink, or: 2 courses.', 'wbw-qq-slug' ) ),
					'diet'       => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Suitable for', 'wbw-qq-slug' ), 'options' => self::diets() ),
					'allergens'  => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Contains', 'wbw-qq-slug' ), 'options' => self::allergens() ),
				),
			),
		);
		return $types;
	}

	/** Warnings after saving. */
	public static function saved( $id, $type, $values, $old ) {
		$say = array();
		if ( 'weekly' === $values['repeat'] && ! array_filter( (array) $values['days'] ) ) {
			$say[] = __( 'Tick the weekdays on which this special is served. Until then it is not shown.', 'wbw-qq-slug' );
		}
		if ( 'dates' === $values['repeat'] && '' === (string) $values['date'] ) {
			$say[] = __( 'Choose the date. Until then this special is not shown.', 'wbw-qq-slug' );
		}
		if ( $values['until'] && $values['date'] && $values['until'] < $values['date'] ) {
			$say[] = __( 'The last day is before the date, so it is shown only on the date.', 'wbw-qq-slug' );
		}
		if ( $values['from'] && $values['to'] && $values['to'] <= $values['from'] ) {
			$say[] = __( '“Served until” is before “Served from”, so no time is shown.', 'wbw-qq-slug' );
		}
		$last = 'weekly' === $values['repeat'] ? (string) $values['until'] : max( (string) $values['date'], (string) $values['until'] );
		if ( ! $say && '' !== $last && $last < WBWQQ_Kit::today() ) {
			$say[] = __( 'All its days have passed, so visitors do not see it.', 'wbw-qq-slug' );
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
				'label'  => __( 'Specials', 'wbw-qq-slug' ),
				'fields' => array(
					'title'     => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Today’s specials', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'design'    => array( 'type' => 'choice', 'label' => __( 'Design', 'wbw-qq-slug' ), 'default' => 'cards', 'options' => array( 'cards' => __( 'Cards with pictures', 'wbw-qq-slug' ), 'list' => __( 'List like a menu', 'wbw-qq-slug' ) ) ),
					'next'      => array( 'type' => 'check', 'label' => __( 'No specials today', 'wbw-qq-slug' ), 'text' => __( 'Show the next day with specials instead', 'wbw-qq-slug' ), 'default' => 1 ),
					'none'      => array( 'type' => 'text', 'label' => __( 'Text when there are none', 'wbw-qq-slug' ), 'default' => __( 'No specials today. Have a look at our menu!', 'wbw-qq-slug' ), 'max' => 160 ),
					'menu_page' => array( 'type' => 'page', 'label' => __( 'Page with your menu', 'wbw-qq-slug' ), 'help' => __( 'Shows a link “See the whole menu”. Leave empty for none.', 'wbw-qq-slug' ) ),
					'times'     => array( 'type' => 'check', 'label' => __( 'Times', 'wbw-qq-slug' ), 'text' => __( 'Show when a special is served, and “Over for today” after that', 'wbw-qq-slug' ), 'default' => 1 ),
					'contain'   => array( 'type' => 'check', 'label' => __( 'Allergens', 'wbw-qq-slug' ), 'text' => __( 'Show the allergens under each special', 'wbw-qq-slug' ), 'default' => 1 ),
				),
			),
			'week' => array(
				'label'  => __( 'Lunch plan', 'wbw-qq-slug' ),
				'intro'  => __( 'The lunch plan shows a week of specials, for example to print and hang at the door.', 'wbw-qq-slug' ),
				'fields' => array(
					'week_title' => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Lunch this week', 'wbw-qq-slug' ) ),
					'plan_days'  => array( 'type' => 'checks', 'label' => __( 'Days in the plan', 'wbw-qq-slug' ), 'options' => self::weekdays(), 'default' => $work ),
					'plan_kinds' => array( 'type' => 'checks', 'label' => __( 'Kinds in the plan', 'wbw-qq-slug' ), 'options' => self::kinds(), 'help' => __( 'Tick none for all kinds.', 'wbw-qq-slug' ) ),
					'deal'       => array( 'type' => 'text', 'label' => __( 'Lunch offer', 'wbw-qq-slug' ), 'max' => 160, 'help' => __( 'Shown above the plan, for example: Soup and main course 12.50, Monday to Friday 11:30–14:30.', 'wbw-qq-slug' ) ),
					'week_note'  => array( 'type' => 'area', 'label' => __( 'Note under the plan', 'wbw-qq-slug' ), 'default' => __( 'Do you have an allergy? Please tell us before you order.', 'wbw-qq-slug' ) ),
					'closed'     => array( 'type' => 'text', 'label' => __( 'Day without specials', 'wbw-qq-slug' ), 'default' => __( 'Ask us about today’s dishes', 'wbw-qq-slug' ), 'max' => 80 ),
				),
			),
			'bar'  => array(
				'label'  => __( 'Bar on every page', 'wbw-qq-slug' ),
				'fields' => array(
					'bar'      => array( 'type' => 'check', 'label' => __( 'Bar', 'wbw-qq-slug' ), 'text' => __( 'Show today’s first special in a thin bar at the top of every page', 'wbw-qq-slug' ), 'default' => 0, 'help' => __( 'Only on days with a special. Needs a theme that supports wp_body_open, as almost all do.', 'wbw-qq-slug' ) ),
					'bar_page' => array( 'type' => 'page', 'label' => __( 'The bar opens', 'wbw-qq-slug' ), 'help' => __( 'For example the page with your specials. Leave empty for no link.', 'wbw-qq-slug' ) ),
					'bar_text' => array( 'type' => 'text', 'label' => __( 'Word before the special', 'wbw-qq-slug' ), 'default' => __( 'Today:', 'wbw-qq-slug' ), 'max' => 40 ),
				),
			),
			'money' => array(
				'label'  => __( 'Currency', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::currency_fields( '2' ),
			),
		);
	}

	public static function js_text() {
		return array( 'over' => __( 'Over for today', 'wbw-qq-slug' ) );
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
				self::$list[ $p->ID ] = WBWQQ_Records::all( $p->ID );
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
		return get_post_meta( $id, '_wbwqq_sold', true ) === $date;
	}

	/* ------------------------------------------------------------ what is shown */

	/**
	 * A special as it is shown, with what is missing taken from the dish of the menu.
	 *
	 * @return array name, link, about, price, old, text, diet, allergens, picture (attachment id), from, to, kind.
	 */
	public static function info( $id ) {
		$v    = WBWQQ_Records::all( $id );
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
			return WBWQQ_Kit::hour( $s['from'] ) . '–' . WBWQQ_Kit::hour( $s['to'] );
		}
		/* translators: %s: time */
		return $s['from'] ? sprintf( __( 'from %s', 'wbw-qq-slug' ), WBWQQ_Kit::hour( $s['from'] ) ) : ( $s['to'] ? sprintf( __( 'until %s', 'wbw-qq-slug' ), WBWQQ_Kit::hour( $s['to'] ) ) : '' );
	}

	private static function price_html( $s ) {
		$out = '' !== $s['price'] ? '<b>' . esc_html( WBWQQ_Kit::money( $s['price'] ) ) . '</b>' : '';
		$out = $s['old'] ? '<s>' . esc_html( WBWQQ_Kit::money( $s['old'] ) ) . '</s> ' . $out : $out;
		$out .= '' !== $s['text'] ? ' <small>' . esc_html( $s['text'] ) . '</small>' : '';
		return $out ? '<p class="wbwqq-cost">' . $out . '</p>' : '';
	}

	/** The moment a special ends on a date, for "Over for today", or 0. */
	private static function ends( $s, $date ) {
		if ( ! $s['to'] || ! WBWQQ_Kit::opt( 'times' ) ) {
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
		$end   = WBWQQ_Kit::today() === $date ? self::ends( $s, $date ) : 0;
		$over  = $end && $end <= time();
		$name  = $s['link'] ? '<a href="' . esc_url( $s['link'] ) . '">' . esc_html( $s['name'] ) . '</a>' : esc_html( $s['name'] );
		$tags  = '<span class="wbwqq-kind">' . esc_html( isset( $kinds[ $s['kind'] ] ) ? $kinds[ $s['kind'] ] : '' ) . '</span>';
		$tags .= $sold ? ' ' . WBWQQ_Kit::badge( __( 'Sold out', 'wbw-qq-slug' ), 'off' ) : '';
		$tags .= ! $sold && $end ? ' <span class="wbwqq-badge is-off" data-over' . ( $over ? '' : ' hidden' ) . '>' . esc_html__( 'Over for today', 'wbw-qq-slug' ) . '</span>' : '';
		$time  = WBWQQ_Kit::opt( 'times' ) ? self::served( $s ) : '';
		$text  = '<p class="wbwqq-tags">' . $tags . ( $time ? ' <span class="wbwqq-time">' . esc_html( $time ) . '</span>' : '' ) . '</p>';
		$text .= '<h' . $level . ' class="wbwqq-name">' . $name . '</h' . $level . '>';
		$text .= '' !== $s['about'] && 'plan' !== $how ? '<p class="wbwqq-about">' . esc_html( $s['about'] ) . '</p>' : '';
		$text .= self::price_html( $s );
		if ( $s['diet'] ) {
			$text .= '<ul class="wbwqq-marks" role="list"><li>' . implode( '</li><li>', array_map( 'esc_html', $s['diet'] ) ) . '</li></ul>';
		}
		if ( $s['allergens'] && WBWQQ_Kit::opt( 'contain' ) ) {
			/* translators: %s: list of allergens */
			$text .= '<p class="wbwqq-contains">' . esc_html( sprintf( __( 'Contains: %s', 'wbw-qq-slug' ), implode( ', ', $s['allergens'] ) ) ) . '</p>';
		}
		$pic = '';
		if ( 'cards' === $how ) {
			$pic = '<div class="wbwqq-pic">' . ( $s['picture'] ? wp_get_attachment_image( $s['picture'], 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : WBWQQ_Kit::car() ) . '</div>';
		}
		$class = 'wbwqq-special' . ( $sold ? ' is-sold' : '' ) . ( $over ? ' is-over' : '' );
		return '<li class="' . $class . '"' . ( $end ? ' data-end="' . esc_attr( $end ) . '"' : '' ) . '>' . $pic . '<div class="wbwqq-what">' . $text . '</div></li>';
	}

	/* ------------------------------------------------------------ on the page */

	public static function shortcodes() {
		$words = array( 'specials', 'lunch', 'restaurant', 'menu' );
		$kinds = array( '' => __( 'All', 'wbw-qq-slug' ) ) + self::kinds();
		$yes   = array( 'yes' => __( 'Yes', 'wbw-qq-slug' ), 'no' => __( 'No', 'wbw-qq-slug' ) );
		return array(
			'wbw_daily_specials' => array(
				'title'    => __( 'WBW Daily Specials', 'wbw-qq-slug' ),
				'about'    => __( 'Today’s specials, with pictures, prices and allergens.', 'wbw-qq-slug' ),
				'icon'     => 'food',
				'words'    => $words,
				'call'     => array( __CLASS__, 'today_list' ),
				'examples' => array( '[wbw_daily_specials kind="soup" design="list"]', '[wbw_daily_specials day="tomorrow" title="Tomorrow"]' ),
				'atts'     => array(
					'title'  => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'day'    => array( __( 'Day', 'wbw-qq-slug' ), __( 'today, tomorrow or a date like 2027-01-15.', 'wbw-qq-slug' ) ),
					'kind'   => array( __( 'Kind', 'wbw-qq-slug' ), __( 'One kind, or several with commas.', 'wbw-qq-slug' ), $kinds ),
					'design' => array( __( 'Design', 'wbw-qq-slug' ), '', array( '' => __( 'As in the settings', 'wbw-qq-slug' ), 'cards' => __( 'Cards with pictures', 'wbw-qq-slug' ), 'list' => __( 'List like a menu', 'wbw-qq-slug' ) ) ),
					'next'   => array( __( 'Next day when there are none', 'wbw-qq-slug' ), '', $yes ),
				),
			),
			'wbw_lunch_plan'     => array(
				'title'    => __( 'WBW Lunch Plan', 'wbw-qq-slug' ),
				'about'    => __( 'The specials of a whole week, day by day, ready to print.', 'wbw-qq-slug' ),
				'icon'     => 'calendar-alt',
				'words'    => $words,
				'call'     => array( __CLASS__, 'plan' ),
				'examples' => array( '[wbw_lunch_plan week="next"]', '[wbw_lunch_plan kind="lunch,soup" switch="no"]' ),
				'atts'     => array(
					'title'  => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'week'   => array( __( 'Week', 'wbw-qq-slug' ), '', array( 'this' => __( 'This week', 'wbw-qq-slug' ), 'next' => __( 'Next week', 'wbw-qq-slug' ) ) ),
					'kind'   => array( __( 'Kind', 'wbw-qq-slug' ), __( 'One kind, or several with commas. Empty: as in the settings.', 'wbw-qq-slug' ), $kinds ),
					'switch' => array( __( 'Buttons for this week and next week', 'wbw-qq-slug' ), '', $yes ),
				),
			),
			'wbw_todays_special' => array(
				'title' => __( 'WBW Today’s Special', 'wbw-qq-slug' ),
				'about' => __( 'One line with today’s first special, for a header, a sidebar or a footer.', 'wbw-qq-slug' ),
				'icon'  => 'food',
				'words' => $words,
				'call'  => array( __CLASS__, 'line' ),
				'atts'  => array(
					'kind' => array( __( 'Kind', 'wbw-qq-slug' ), '', $kinds ),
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
			return self::plus( WBWQQ_Kit::today(), 1 );
		}
		$d = WBWQQ_Kit::date( $text );
		return $d ? $d : WBWQQ_Kit::today();
	}

	/** "Today", "Tomorrow" or "Monday, 5 January". */
	private static function day_name( $date ) {
		$today = WBWQQ_Kit::today();
		if ( $date === $today ) {
			return __( 'Today', 'wbw-qq-slug' );
		}
		if ( self::plus( $today, 1 ) === $date ) {
			return __( 'Tomorrow', 'wbw-qq-slug' );
		}
		return WBWQQ_Kit::day( $date, 'l, ' . self::short_date() );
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
		return '<ul class="wbwqq-specials is-' . esc_attr( $how ) . '" role="list">' . $out . '</ul>';
	}

	private static function menu_link() {
		$page = (int) WBWQQ_Kit::opt( 'menu_page' );
		return $page && 'publish' === get_post_status( $page ) ? '<p class="wbwqq-more-link"><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html__( 'See the whole menu', 'wbw-qq-slug' ) . ' →</a></p>' : '';
	}

	public static function today_list( $atts = array() ) {
		$a     = self::atts( $atts, array( 'title', 'day', 'kind', 'design', 'next' ) );
		$date  = self::day_of( $a['day'] );
		$kinds = self::kinds_of( $a['kind'] );
		$how   = in_array( $a['design'], array( 'cards', 'list' ), true ) ? $a['design'] : ( 'list' === WBWQQ_Kit::opt( 'design' ) ? 'list' : 'cards' );
		$title = WBWQQ_Kit::title( $a['title'], WBWQQ_Kit::opt( 'title' ) );
		$level = $title ? 3 : 2;
		$ids   = self::on( $date, $kinds );
		$out   = WBWQQ_Kit::open( 'wbwqq-daily' ) . $title;
		if ( $ids ) {
			$out .= WBWQQ_Kit::today() !== $date && '' === trim( $a['title'] ) ? '<p class="wbwqq-for">' . esc_html( self::day_name( $date ) ) . '</p>' : '';
			$out .= self::list_html( $ids, $date, $how, $level );
		} else {
			$next = WBWQQ_Kit::yes( $a['next'], WBWQQ_Kit::opt( 'next' ) ) ? self::next_day( $date, $kinds ) : '';
			$none = (string) WBWQQ_Kit::opt( 'none' );
			$out .= '' !== $none && ( ! $next || WBWQQ_Kit::today() === $date ) ? '<p class="wbwqq-say">' . esc_html( $none ) . '</p>' : '';
			if ( $next ) {
				/* translators: %s: day, for example Tomorrow or Monday, 5 January */
				$out .= '<p class="wbwqq-for">' . esc_html( sprintf( __( 'Next specials: %s', 'wbw-qq-slug' ), self::day_name( $next ) ) ) . '</p>';
				$out .= self::list_html( self::on( $next, $kinds ), $next, $how, $level );
			} elseif ( ! self::specials() ) {
				$out .= WBWQQ_Kit::hint( __( 'Add your first special under Daily Specials → Add Special.', 'wbw-qq-slug' ) );
			}
		}
		return $out . self::menu_link() . WBWQQ_Kit::close();
	}

	/** The week of the plan: 0 is this week, 1 next week. */
	private static function week_asked( $usual ) {
		$asked = WBWQQ_Kit::get( 'wbwqq_week' );
		if ( in_array( $asked, array( '0', '1' ), true ) ) {
			return (int) $asked;
		}
		return 'next' === strtolower( trim( (string) $usual ) ) ? 1 : 0;
	}

	public static function plan( $atts = array() ) {
		$a     = self::atts( $atts, array( 'title', 'week', 'kind', 'switch' ) );
		$week  = self::week_asked( $a['week'] );
		$today = WBWQQ_Kit::today();
		$start = self::plus( self::week_start( $today ), 7 * $week );
		$kinds = '' !== $a['kind'] ? self::kinds_of( $a['kind'] ) : array_values( array_filter( (array) WBWQQ_Kit::opt( 'plan_kinds' ) ) );
		$days  = array_map( 'intval', array_filter( (array) WBWQQ_Kit::opt( 'plan_days' ) ) );
		$days  = $days ? $days : range( 1, 7 );
		$own   = trim( $a['title'] );
		$title = WBWQQ_Kit::title( $own, $week && '' === $own ? __( 'Lunch next week', 'wbw-qq-slug' ) : WBWQQ_Kit::opt( 'week_title' ) );
		$end   = self::plus( $start, 6 );
		$out   = WBWQQ_Kit::open( 'wbwqq-plan' ) . $title;
		/* translators: 1: first day, 2: last day */
		$out  .= '<p class="wbwqq-range-text">' . esc_html( sprintf( __( '%1$s to %2$s', 'wbw-qq-slug' ), WBWQQ_Kit::day( $start, self::short_date() ), WBWQQ_Kit::day( $end, self::short_date() ) ) ) . '</p>';
		if ( WBWQQ_Kit::yes( $a['switch'], true ) ) {
			$out .= '<nav class="wbwqq-weeks" aria-label="' . esc_attr__( 'Week', 'wbw-qq-slug' ) . '"><a href="' . esc_url( add_query_arg( 'wbwqq_week', '0' ) ) . '"' . ( $week ? '' : ' aria-current="page"' ) . '>' . esc_html__( 'This week', 'wbw-qq-slug' ) . '</a><a href="' . esc_url( add_query_arg( 'wbwqq_week', '1' ) ) . '"' . ( $week ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Next week', 'wbw-qq-slug' ) . '</a></nav>';
		}
		$deal = (string) WBWQQ_Kit::opt( 'deal' );
		$out .= '' !== $deal ? '<p class="wbwqq-deal">' . esc_html( $deal ) . '</p>' : '';
		$out .= '<ol class="wbwqq-week-plan" role="list">';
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
			$out .= '<li class="wbwqq-plan-day' . ( $date === $today ? ' is-today' : '' ) . ( $past ? ' is-past' : '' ) . '"><h' . $level . ' class="wbwqq-plan-head"><span>' . esc_html( $names[ $n ] ) . '</span> <small>' . esc_html( WBWQQ_Kit::day( $date, self::short_date() ) ) . '</small>' . ( $date === $today ? ' ' . WBWQQ_Kit::badge( __( 'Today', 'wbw-qq-slug' ) ) : '' ) . '</h' . $level . '>';
			if ( $ids ) {
				$out .= self::list_html( $ids, $date, 'plan', $level + 1 );
			} else {
				$out .= '<p class="wbwqq-plan-none">' . esc_html( (string) WBWQQ_Kit::opt( 'closed' ) ) . '</p>';
			}
			$out .= '</li>';
		}
		$out .= '</ol>';
		$out .= ! $any && ! self::specials() ? WBWQQ_Kit::hint( __( 'Add your specials under Daily Specials → Add Special, or plan the week under Daily Specials → Week planner.', 'wbw-qq-slug' ) ) : '';
		$note = (string) WBWQQ_Kit::opt( 'week_note' );
		$out .= '' !== $note ? '<p class="wbwqq-note">' . nl2br( esc_html( $note ) ) . '</p>' : '';
		$out .= '<p class="wbwqq-plan-acts">' . WBWQQ_Kit::print_button( __( 'Print the plan', 'wbw-qq-slug' ) ) . '</p>';
		return $out . WBWQQ_Kit::close();
	}

	/** Today's first special in one line, or ''. */
	private static function first_line( $kinds, $link = '' ) {
		$today = WBWQQ_Kit::today();
		foreach ( self::on( $today, $kinds ) as $id ) {
			if ( self::is_sold( $id, $today ) ) {
				continue;
			}
			$s    = self::info( $id );
			$end  = self::ends( $s, $today );
			if ( $end && $end <= time() ) {
				continue;
			}
			$text = '<strong>' . esc_html( $s['name'] ) . '</strong>' . ( '' !== $s['price'] ? ' <span class="wbwqq-line-price">' . esc_html( WBWQQ_Kit::money( $s['price'] ) ) . '</span>' : '' );
			$text = $link ? '<a href="' . esc_url( $link ) . '">' . $text . '</a>' : ( $s['link'] ? '<a href="' . esc_url( $s['link'] ) . '">' . $text . '</a>' : $text );
			return array( $text, $end );
		}
		return array( '', 0 );
	}

	public static function line( $atts = array() ) {
		$a    = self::atts( $atts, array( 'kind' ) );
		$line = self::first_line( self::kinds_of( $a['kind'] ) );
		if ( '' === $line[0] ) {
			return WBWQQ_Kit::hint( __( 'Today has no special that is still served, so this line is hidden.', 'wbw-qq-slug' ) );
		}
		return WBWQQ_Kit::open( 'wbwqq-today' ) . '<p class="wbwqq-one-line"' . ( $line[1] ? ' data-end="' . esc_attr( $line[1] ) . '" data-hide' : '' ) . '><span class="wbwqq-kind">' . esc_html( (string) WBWQQ_Kit::opt( 'bar_text' ) ) . '</span> ' . $line[0] . '</p>' . WBWQQ_Kit::close();
	}

	/** The bar at the top of every page. */
	public static function bar() {
		if ( ! WBWQQ_Kit::opt( 'bar' ) || is_admin() || is_feed() ) {
			return;
		}
		$page = (int) WBWQQ_Kit::opt( 'bar_page' );
		$link = $page && 'publish' === get_post_status( $page ) ? (string) get_permalink( $page ) : '';
		$line = self::first_line( array(), $link );
		if ( '' === $line[0] ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made with escaped parts.
		echo WBWQQ_Kit::open( 'wbwqq-bar-top' ) . '<p class="wbwqq-one-line"' . ( $line[1] ? ' data-end="' . esc_attr( $line[1] ) . '" data-hide' : '' ) . '><span class="wbwqq-kind">' . esc_html( (string) WBWQQ_Kit::opt( 'bar_text' ) ) . '</span> ' . $line[0] . '</p>' . WBWQQ_Kit::close();
	}

	/* ------------------------------------------------------------ dashboard */

	public static function admin_menu() {
		$base                 = 'edit.php?post_type=' . self::SPECIAL;
		self::$hooks['week'] = add_submenu_page( $base, __( 'Week planner', 'wbw-qq-slug' ), __( 'Week planner', 'wbw-qq-slug' ), 'edit_others_posts', 'wbwqq-week', array( __CLASS__, 'planner' ), 1 );
	}

	public static function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( in_array( $hook, self::$hooks, true ) || ( $screen && self::SPECIAL === $screen->post_type ) ) {
			wp_enqueue_style( 'wbwqq-app' );
			wp_enqueue_script( 'wbwqq-app' );
		}
	}

	public static function column( $key, $id ) {
		$v = WBWQQ_Records::all( $id );
		if ( 'when' === $key ) {
			return esc_html( self::schedule( $v ) );
		}
		if ( 'today' === $key ) {
			$today = WBWQQ_Kit::today();
			if ( ! self::serves( $v, $today ) ) {
				return '—';
			}
			return self::is_sold( $id, $today ) ? '<span class="wbwqq-state is-off">' . esc_html__( 'Sold out', 'wbw-qq-slug' ) . '</span>' : '<span class="wbwqq-state is-on">' . esc_html__( 'Served', 'wbw-qq-slug' ) . '</span>';
		}
		return '';
	}

	/** When a special is served, in words. */
	public static function schedule( $v ) {
		$time = self::served( array( 'from' => $v['from'] && $v['to'] && $v['to'] <= $v['from'] ? '' : $v['from'], 'to' => $v['from'] && $v['to'] && $v['to'] <= $v['from'] ? '' : $v['to'] ) );
		if ( 'weekly' === $v['repeat'] ) {
			$days = array_intersect_key( self::weekdays( true ), array_flip( array_map( 'intval', array_filter( (array) $v['days'] ) ) ) );
			if ( ! $days ) {
				return __( 'No weekday ticked', 'wbw-qq-slug' );
			}
			/* translators: %s: weekdays */
			$text = 7 === count( $days ) ? __( 'Every day', 'wbw-qq-slug' ) : sprintf( __( 'Every %s', 'wbw-qq-slug' ), implode( ', ', $days ) );
			/* translators: %s: date */
			$text .= $v['date'] && $v['date'] > WBWQQ_Kit::today() ? ', ' . sprintf( __( 'from %s', 'wbw-qq-slug' ), WBWQQ_Kit::day( $v['date'] ) ) : '';
			/* translators: %s: date */
			$text .= $v['until'] ? ', ' . sprintf( __( 'until %s', 'wbw-qq-slug' ), WBWQQ_Kit::day( $v['until'] ) ) : '';
		} else {
			if ( ! $v['date'] ) {
				return __( 'No date', 'wbw-qq-slug' );
			}
			$text = WBWQQ_Kit::day( $v['date'] ) . ( $v['until'] && $v['until'] > $v['date'] ? ' – ' . WBWQQ_Kit::day( $v['until'] ) : '' );
		}
		return $text . ( $time ? ', ' . $time : '' );
	}

	public static function row_actions( $actions, $post ) {
		if ( self::SPECIAL === $post->post_type && 'publish' === $post->post_status && self::serves( WBWQQ_Records::all( $post->ID ), WBWQQ_Kit::today() ) ) {
			$sold                  = self::is_sold( $post->ID, WBWQQ_Kit::today() );
			$actions['wbwqq_sold'] = '<a href="' . esc_url( self::sold_url( $post->ID ) ) . '">' . esc_html( $sold ? __( 'Available again', 'wbw-qq-slug' ) : __( 'Sold out today', 'wbw-qq-slug' ) ) . '</a>';
		}
		return $actions;
	}

	private static function sold_url( $id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wbwqq_sold&id=' . $id ), 'wbwqq_sold_' . $id );
	}

	private static function back( $args ) {
		$to = wp_get_referer();
		$to = $to ? $to : admin_url( 'edit.php?post_type=' . self::SPECIAL . '&page=wbwqq-week' );
		wp_safe_redirect( add_query_arg( $args, remove_query_arg( array( 'wbwqq_done', 'wbwqq_copied' ), $to ) ) );
		exit;
	}

	/** Sold out today, or available again. */
	public static function sold() {
		$id = absint( WBWQQ_Kit::get( 'id' ) );
		if ( ! $id || self::SPECIAL !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( sanitize_key( WBWQQ_Kit::get( '_wpnonce' ) ), 'wbwqq_sold_' . $id ) ) {
			wp_die( esc_html__( 'This link is too old. Go back and try again.', 'wbw-qq-slug' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		$today = WBWQQ_Kit::today();
		if ( self::is_sold( $id, $today ) ) {
			delete_post_meta( $id, '_wbwqq_sold' );
			$done = 'on';
		} else {
			update_post_meta( $id, '_wbwqq_sold', $today );
			$done = 'off';
		}
		self::back( array( 'wbwqq_done' => $done ) );
	}

	/** Copies the one-day specials of a week to the week after it. */
	public static function copy() {
		if ( ! current_user_can( 'edit_others_posts' ) || ! isset( $_POST['wbwqq_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwqq_nonce'] ) ), 'wbwqq_copy' ) ) {
			wp_die( esc_html__( 'This link is too old. Go back and try again.', 'wbw-qq-slug' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		$start = isset( $_POST['start'] ) ? WBWQQ_Kit::date( sanitize_text_field( wp_unslash( $_POST['start'] ) ) ) : '';
		$start = $start ? self::week_start( $start ) : self::week_start( WBWQQ_Kit::today() );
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
			$copy           = WBWQQ_Records::add( self::SPECIAL, $values );
			if ( ! is_wp_error( $copy ) ) {
				$pic = (int) get_post_thumbnail_id( $id );
				if ( $pic ) {
					set_post_thumbnail( $copy, $pic );
				}
				++$made;
			}
		}
		self::back( array( 'wbwqq_copied' => $made ) );
	}

	public static function planner() {
		$today = WBWQQ_Kit::today();
		$week  = 'next' === WBWQQ_Kit::get( 'show' ) ? 1 : 0;
		$start = self::plus( self::week_start( $today ), 7 * $week );
		$names = self::weekdays();
		$kinds = self::kinds();
		$base  = admin_url( 'edit.php?post_type=' . self::SPECIAL . '&page=wbwqq-week' );
		echo '<div class="wrap wbwqq-planner"><h1 class="wp-heading-inline">' . esc_html__( 'Week planner', 'wbw-qq-slug' ) . '</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::SPECIAL ) ) . '">' . esc_html__( 'Add Special', 'wbw-qq-slug' ) . '</a><hr class="wp-header-end">';
		$copied = WBWQQ_Kit::get( 'wbwqq_copied' );
		if ( '' !== $copied ) {
			/* translators: %s: number of specials */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( '0' === $copied ? __( 'Nothing was copied: next week already has these specials, or this week has no one-day specials.', 'wbw-qq-slug' ) : sprintf( _n( '%s special was copied to next week.', '%s specials were copied to next week.', (int) $copied, 'wbw-qq-slug' ), number_format_i18n( (int) $copied ) ) ) . '</p></div>';
		}
		$done = WBWQQ_Kit::get( 'wbwqq_done' );
		if ( '' !== $done ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( 'off' === $done ? __( 'Marked as sold out for today. Tomorrow it is served again.', 'wbw-qq-slug' ) : __( 'Available again today.', 'wbw-qq-slug' ) ) . '</p></div>';
		}
		echo '<p>' . esc_html__( 'All specials of a week, day by day. Click + to add a special on that day, or a special to change it. Specials served every week are shown on each of their days.', 'wbw-qq-slug' ) . '</p>';
		echo '<p class="wbwqq-tabs"><a class="button' . ( $week ? '' : ' button-primary' ) . '" href="' . esc_url( $base ) . '">' . esc_html__( 'This week', 'wbw-qq-slug' ) . '</a> <a class="button' . ( $week ? ' button-primary' : '' ) . '" href="' . esc_url( add_query_arg( 'show', 'next', $base ) ) . '">' . esc_html__( 'Next week', 'wbw-qq-slug' ) . '</a></p>';
		echo '<div class="wbwqq-grid-week">';
		for ( $i = 0; $i < 7; $i++ ) {
			$date = self::plus( $start, $i );
			$n    = self::weekday( $date );
			echo '<section class="wbwqq-pday' . ( $date === $today ? ' is-today' : '' ) . ( $date < $today ? ' is-past' : '' ) . '"><h2>' . esc_html( $names[ $n ] ) . ' <small>' . esc_html( WBWQQ_Kit::day( $date, self::short_date() ) ) . '</small></h2><ul>';
			foreach ( self::on( $date ) as $id ) {
				$s    = self::info( $id );
				$sold = self::is_sold( $id, $date );
				$rep  = 'weekly' === WBWQQ_Records::get( $id, 'repeat' );
				echo '<li class="' . ( $sold ? 'is-sold' : '' ) . '"><a href="' . esc_url( get_edit_post_link( $id ) ) . '"><strong>' . esc_html( $s['name'] ) . '</strong></a><span>' . esc_html( ( isset( $kinds[ $s['kind'] ] ) ? $kinds[ $s['kind'] ] : '' ) . ( '' !== $s['price'] ? ' · ' . WBWQQ_Kit::money( $s['price'] ) : '' ) . ( $rep ? ' · ' . __( 'every week', 'wbw-qq-slug' ) : '' ) ) . '</span>';
				if ( $date === $today ) {
					echo ' <a class="wbwqq-sold-link" href="' . esc_url( self::sold_url( $id ) ) . '">' . esc_html( $sold ? __( 'Available again', 'wbw-qq-slug' ) : __( 'Sold out today', 'wbw-qq-slug' ) ) . '</a>';
				}
				echo '</li>';
			}
			echo '</ul>';
			if ( $date >= $today ) {
				/* translators: %s: day */
				echo '<a class="wbwqq-add" href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::SPECIAL . '&wbwqq_date=' . $date ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Add a special on %s', 'wbw-qq-slug' ), WBWQQ_Kit::day( $date ) ) ) . '">+ ' . esc_html__( 'Add', 'wbw-qq-slug' ) . '</a>';
			}
			echo '</section>';
		}
		echo '</div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbwqq-copy-week"><input type="hidden" name="action" value="wbwqq_copy"><input type="hidden" name="start" value="' . esc_attr( $start ) . '">';
		wp_nonce_field( 'wbwqq_copy', 'wbwqq_nonce' );
		/* translators: 1: first day, 2: last day */
		echo '<h2>' . esc_html__( 'Plan the next week in one click', 'wbw-qq-slug' ) . '</h2><p>' . esc_html( sprintf( __( 'Copy every one-day special of %1$s to %2$s to the same weekday one week later. Change the copies afterwards. Specials that are already there are not copied again.', 'wbw-qq-slug' ), WBWQQ_Kit::day( $start, self::short_date() ), WBWQQ_Kit::day( self::plus( $start, 6 ), self::short_date() ) ) ) . '</p>';
		submit_button( __( 'Copy this week to the next week', 'wbw-qq-slug' ), 'secondary', 'submit', false );
		echo '</form></div>';
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::today_list( array( 'next' => 'yes' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Add a special', 'wbw-qq-slug' ), __( 'Daily Specials → Add Special. Type the name, choose the kind and the date, and add a picture and a price.', 'wbw-qq-slug' ) ),
			array( __( 'Repeat it every week', 'wbw-qq-slug' ), __( 'For a soup on Mondays or fish on Fridays, choose “Every week” and tick the days. It then comes back by itself.', 'wbw-qq-slug' ) ),
			array( __( 'Use your menu', 'wbw-qq-slug' ), __( 'With WBW Restaurant Menu, choose a dish: its picture, description, price and allergens are used when you leave them empty.', 'wbw-qq-slug' ) ),
			array( __( 'Show today’s specials', 'wbw-qq-slug' ), __( 'Add the “WBW Daily Specials” block or [wbw_daily_specials] to your home page.', 'wbw-qq-slug' ) ),
			array( __( 'Print the lunch plan', 'wbw-qq-slug' ), __( 'Add the “WBW Lunch Plan” block or [wbw_lunch_plan] to a page, open it and click Print the plan.', 'wbw-qq-slug' ) ),
			array( __( 'Plan the week', 'wbw-qq-slug' ), __( 'Daily Specials → Week planner shows all days. Copy a week to the next one, and mark a dish as sold out for today.', 'wbw-qq-slug' ) ),
		);
	}
}
