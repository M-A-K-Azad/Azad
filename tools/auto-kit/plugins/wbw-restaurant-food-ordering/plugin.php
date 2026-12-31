<?php
/**
 * Pickup and delivery orders: dishes, the order form with a live total, order times, delivery zones and the kitchen view.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const ITEM = 'wbwqq_item';

	/** Dishes of the WBW Restaurant Menu plugin, when it is used. */
	const MENU_DISH    = 'wbwrm_dish';
	const MENU_SECTION = 'wbwrm_section';

	/** The most of one dish in one order. */
	const MOST = 50;

	private static $hook   = '';
	private static $dishes = null;

	public static function init() {
		add_filter( 'gettext_wbw-qq-slug', array( __CLASS__, 'words' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'kitchen_menu' ), 22 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'kitchen_assets' ) );
		add_action( 'admin_post_wbwqq_paid', array( __CLASS__, 'set_paid' ) );
	}

	public static function menu() {
		return __( 'Food Orders', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-carrot';
	}

	public static function about() {
		return __( 'Pickup and delivery orders, delivery zones, order times and a kitchen view.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#c2410c', __( 'Paprika', 'wbw-qq-slug' ) );
	}

	public static function presets() {
		return array(
			__( 'Basil', 'wbw-qq-slug' )       => array( '#15803d', '#ffffff', '#14231a' ),
			__( 'Red Wine', 'wbw-qq-slug' )    => array( '#9f1239', '#fffbfb', '#1f2937' ),
			__( 'Espresso', 'wbw-qq-slug' )    => array( '#7c4a1e', '#fdf8f3', '#2b1a10' ),
			__( 'Night Owl', 'wbw-qq-slug' )   => array( '#fb923c', '#18181b', '#fafafa' ),
		);
	}

	/** The hours in the settings are the first and the last order time. */
	public static function arrivals() {
		return true;
	}

	/**
	 * The bookings module speaks of bookings. Here they are orders.
	 *
	 * @param string $out  The translated text.
	 * @param string $text The text in the code.
	 */
	public static function words( $out, $text ) {
		static $map = null;
		if ( null === $map ) {
			$map = array(
				'A booking for you'                    => 'A new order',
				'A reminder of your booking'           => 'A reminder of your order',
				'About your booking'                   => 'About your order',
				'Add booking'                          => 'Add order',
				'Bookings are open for the next'       => 'Orders are possible for the next',
				'Cancel booking'                       => 'Cancel order',
				'Cancel this booking?'                 => 'Cancel this order?',
				'Confirm new bookings automatically'   => 'Confirm new orders automatically',
				'Customers can cancel their booking'   => 'Customers can cancel their order',
				'E-mail customers when their booking is confirmed, rejected, moved or cancelled' => 'E-mail customers when their order is confirmed, rejected or cancelled',
				'For confirmed bookings. 0 sends none.' => 'For confirmed orders. 0 sends none.',
				'Goes into the next e-mail about this booking, for example why it was rejected or moved.' => 'Goes into the next e-mail about this order, for example why it was rejected or when it is ready.',
				'Make a new booking'                   => 'Place a new order',
				'Many people are booking right now. Please send it again.' => 'Many people are ordering right now. Please send it again.',
				'New booking'                          => 'New order',
				'Open your booking page'               => 'Open your order page',
				'Print booking'                        => 'Print order',
				'See, change or print your booking:'   => 'See, cancel or print your order:',
				'Thank you for your booking. It is not confirmed yet. We will check it and send you an e-mail.' => 'Thank you for your order. It is not confirmed yet. We will check it and send you an e-mail.',
				'The booking is saved as a draft and takes no place. Choose another time and publish it.' => 'The order is saved as a draft. Choose another time and publish it.',
				'This booking cannot be changed here any more. Please contact us.' => 'This order cannot be changed here any more. Please call us.',
				'This booking does not exist any more.' => 'This order does not exist any more.',
				'This is a reminder of your booking.'  => 'This is a reminder of your order.',
				'To change this booking, please contact us.' => 'To change this order, please call us.',
				'We are sorry, we cannot accept your booking. Please choose another time or contact us.' => 'We are sorry, we cannot accept your order. Please choose another time or call us.',
				'We received your booking'             => 'We received your order',
				'Your booking could not be saved. Please call us.' => 'Your order could not be saved. Please call us.',
				'Your booking is cancelled'            => 'Your order is cancelled',
				'Your booking is cancelled.'           => 'Your order is cancelled.',
				'Your booking is confirmed'            => 'Your order is confirmed',
				'Your booking is confirmed. We look forward to seeing you.' => 'Your order is confirmed. The kitchen will have it ready on time.',
				'Your booking'                         => 'Your order',
				'keep this address to see, change or print your booking.' => 'keep this address to see, cancel or print your order.',
				'Waiting for approval'                 => 'Waiting for confirmation',
				'Done'                                 => 'Handed over',
				'Calendar'                             => 'Order calendar',
				'Free times on {day}'                  => 'Times on {day}',
				'Looking for free times…'              => 'Looking for times…',
				'There are no free times on this day. Please choose another day.' => 'No more orders are possible on this day. Please choose another day.',
				'This time is not free. Free times on this day: %s.' => 'This time is full. Times that are still possible on this day: %s.',
			);
		}
		return isset( $map[ $text ] ) && $out === $text ? $map[ $text ] : $out;
	}

	/* ------------------------------------------------------------ entries */

	private static function ways() {
		return array(
			'pickup'   => __( 'Pickup', 'wbw-qq-slug' ),
			'delivery' => __( 'Delivery', 'wbw-qq-slug' ),
		);
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$money = array( 'group' => 'order', 'type' => 'money' );
		$types = array(
			WBWQQ_Slots::TYPE => array(
				'one'    => __( 'Order', 'wbw-qq-slug' ),
				'many'   => __( 'Orders', 'wbw-qq-slug' ),
				'title'  => array( 'name' ),
				'csv'    => 'export',
				'intro'  => __( 'Orders come from the form. You can also add one yourself, for example after a phone call.', 'wbw-qq-slug' ),
				'groups' => array(
					'work'   => __( 'Your work', 'wbw-qq-slug' ),
					'order'  => __( 'Order', 'wbw-qq-slug' ),
					'when'   => __( 'Time', 'wbw-qq-slug' ),
					'person' => __( 'Customer', 'wbw-qq-slug' ),
				),
				'fields' => WBWQQ_Slots::work_fields() + array(
					'paid'     => array( 'group' => 'work', 'type' => 'check', 'label' => __( 'Payment', 'wbw-qq-slug' ), 'text' => __( 'Paid', 'wbw-qq-slug' ), 'column' => true ),
					'how'      => array( 'group' => 'order', 'type' => 'choice', 'label' => __( 'Pickup or delivery', 'wbw-qq-slug' ), 'options' => self::ways(), 'empty' => false, 'default' => 'pickup', 'column' => true, 'filter' => true ),
					'items'    => array( 'group' => 'order', 'type' => 'lines', 'label' => __( 'Dishes', 'wbw-qq-slug' ), 'rows' => 6, 'max' => 6000, 'required' => true, 'help' => __( 'One on each line, for example: 2 × Margherita (Large) · 17.00', 'wbw-qq-slug' ) ),
					'subtotal' => array( 'label' => __( 'Dishes together', 'wbw-qq-slug' ) ) + $money,
					'fee'      => array( 'label' => __( 'Delivery fee', 'wbw-qq-slug' ) ) + $money,
					'total'    => array( 'label' => __( 'Total', 'wbw-qq-slug' ), 'column' => true ) + $money,
					'pay'      => array( 'group' => 'order', 'type' => 'text', 'label' => __( 'Pays with', 'wbw-qq-slug' ), 'max' => 60, 'column' => true, 'filter' => true ),
					'date'     => array( 'group' => 'when', 'type' => 'date', 'label' => __( 'Date', 'wbw-qq-slug' ), 'required' => true, 'column' => true ),
					'time'     => array( 'group' => 'when', 'type' => 'time', 'label' => __( 'Ready at', 'wbw-qq-slug' ), 'required' => true, 'column' => true ),
					'minutes'  => array( 'group' => 'when', 'type' => 'whole', 'label' => __( 'Time slot', 'wbw-qq-slug' ), 'unit' => __( 'minutes', 'wbw-qq-slug' ), 'min' => 5, 'max' => 240, 'help' => __( 'Empty: the time between two order times in the settings.', 'wbw-qq-slug' ) ),
					'zone'     => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Delivery zone', 'wbw-qq-slug' ), 'max' => 80, 'filter' => true ),
					'address'  => array( 'group' => 'person', 'type' => 'area', 'label' => __( 'Delivery address', 'wbw-qq-slug' ), 'rows' => 3, 'max' => 400 ),
				) + WBWQQ_Slots::person_fields(),
			),
			self::ITEM        => array(
				'one'     => __( 'Dish', 'wbw-qq-slug' ),
				'many'    => __( 'Dishes', 'wbw-qq-slug' ),
				'title'   => array( 'name' ),
				'picture' => true,
				'csv'     => 'both',
				'intro'   => __( 'Only needed when you do not use WBW Restaurant Menu. A name and a price or sizes are needed.', 'wbw-qq-slug' ),
				'fields'  => array(
					'name'     => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 120 ),
					'section'  => array( 'type' => 'text', 'label' => __( 'Section', 'wbw-qq-slug' ), 'max' => 60, 'suggest' => true, 'column' => true, 'filter' => true, 'help' => __( 'For example Starters, Pizza or Drinks.', 'wbw-qq-slug' ) ),
					'status'   => array( 'type' => 'choice', 'label' => __( 'Availability', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'available', 'column' => true, 'filter' => true, 'options' => array( 'available' => __( 'Available', 'wbw-qq-slug' ), 'sold' => __( 'Sold out', 'wbw-qq-slug' ), 'hidden' => __( 'Not on the menu now', 'wbw-qq-slug' ) ) ),
					'position' => array( 'type' => 'whole', 'label' => __( 'Place in the order', 'wbw-qq-slug' ), 'max' => 9999, 'column' => true, 'help' => __( '1 comes first. Empty comes last, by name.', 'wbw-qq-slug' ) ),
					'price'    => array( 'type' => 'money', 'label' => __( 'Price', 'wbw-qq-slug' ), 'column' => true ),
					'sizes'    => array( 'type' => 'lines', 'label' => __( 'Sizes with their own prices', 'wbw-qq-slug' ), 'max' => 1000, 'rows' => 3, 'help' => __( 'One on each line, with the price after a colon. For example: Small: 8.50. Sizes replace the price above.', 'wbw-qq-slug' ) ),
					'about'    => array( 'type' => 'area', 'label' => __( 'Description', 'wbw-qq-slug' ), 'max' => 400, 'rows' => 2 ),
				),
			),
		);
		return $types;
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		$hours = WBWQQ_Slots::hour_fields( '11:30-14:00, 17:30-21:30' );
		foreach ( array( 6, 7 ) as $n ) {
			$hours[ 'day_' . $n ]['default'] = '12:00-21:30';
		}
		$hours['day_1']['help']  = __( 'The first and the last time a customer can choose, for example 11:30-14:00, 17:30-21:30 for lunch and dinner. Empty: no orders on this day.', 'wbw-qq-slug' );
		$hours['step']['default'] = '15';
		$hours['ahead']['default'] = 7;
		unset( $hours['notice'], $hours['step']['options']['180'], $hours['step']['options']['240'] );
		$rules                      = WBWQQ_Slots::rule_fields( false );
		$rules['auto']['default']   = 1;
		$rules['auto']['help']      = __( 'Off: you confirm each order, and the customer gets an e-mail when you do.', 'wbw-qq-slug' );
		$rules['until_hours']['default'] = 1;
		$rules['remind']['default'] = 0;
		$minutes                    = array( 'type' => 'whole', 'unit' => __( 'minutes', 'wbw-qq-slug' ), 'min' => 0, 'max' => 1440 );
		return array(
			'general' => array(
				'label'  => __( 'Ordering', 'wbw-qq-slug' ),
				'fields' => array(
					'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Order online', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'intro'    => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-qq-slug' ), 'default' => __( 'Choose your dishes, then pickup or delivery and a time. You pay when you get your food.', 'wbw-qq-slug' ) ),
					'pickup'   => array( 'type' => 'check', 'label' => __( 'Pickup', 'wbw-qq-slug' ), 'text' => __( 'Customers can pick up their order', 'wbw-qq-slug' ), 'default' => 1 ),
					'delivery' => array( 'type' => 'check', 'label' => __( 'Delivery', 'wbw-qq-slug' ), 'text' => __( 'You deliver orders', 'wbw-qq-slug' ), 'default' => 1 ),
					'pay'      => array( 'type' => 'lines', 'label' => __( 'Ways to pay on the spot', 'wbw-qq-slug' ), 'rows' => 3, 'max' => 500, 'default' => __( "Cash\nCard", 'wbw-qq-slug' ), 'help' => __( 'One on each line. The customer chooses one. Leave empty to leave out the question.', 'wbw-qq-slug' ) ),
					'source'   => array( 'type' => 'choice', 'label' => __( 'Dishes from', 'wbw-qq-slug' ), 'default' => 'auto', 'options' => array( 'auto' => __( 'Restaurant Menu if it has dishes, else my list', 'wbw-qq-slug' ), 'menu' => __( 'WBW Restaurant Menu', 'wbw-qq-slug' ), 'own' => __( 'My own list under Food Orders → Dishes', 'wbw-qq-slug' ) ) ),
					'photos'   => array( 'type' => 'check', 'label' => __( 'Photos', 'wbw-qq-slug' ), 'text' => __( 'Show a small photo of each dish', 'wbw-qq-slug' ), 'default' => 1 ),
					'sold'     => array( 'type' => 'check', 'label' => __( 'Sold out dishes', 'wbw-qq-slug' ), 'text' => __( 'Show them with a “Sold out” label', 'wbw-qq-slug' ), 'default' => 1 ),
					'call'     => array( 'type' => 'tel', 'label' => __( 'Phone number', 'wbw-qq-slug' ), 'default' => '', 'help' => __( 'Shown under the form for questions and changes. Leave empty to show nothing.', 'wbw-qq-slug' ) ),
				),
			),
			'hours'    => array(
				'label'  => __( 'Order times', 'wbw-qq-slug' ),
				'intro'  => __( 'Times are in the time zone of your website (Settings → General).', 'wbw-qq-slug' ),
				'fields' => $hours,
			),
			'kitchen'  => array(
				'label'  => __( 'Kitchen', 'wbw-qq-slug' ),
				'fields' => array(
					'prep'     => array( 'label' => __( 'Earliest pickup', 'wbw-qq-slug' ), 'default' => 20, 'help' => __( 'Minutes from the moment of ordering.', 'wbw-qq-slug' ) ) + $minutes,
					'drive'    => array( 'label' => __( 'Earliest delivery', 'wbw-qq-slug' ), 'default' => 45, 'help' => __( 'Minutes from the moment of ordering, with the time on the road.', 'wbw-qq-slug' ) ) + $minutes,
					'per_slot' => array( 'type' => 'whole', 'label' => __( 'Orders for the same time', 'wbw-qq-slug' ), 'default' => 4, 'min' => 0, 'max' => 500, 'help' => __( 'When this many orders have a time, customers get the next one. 0: no limit.', 'wbw-qq-slug' ) ),
					'most_qty' => array( 'type' => 'whole', 'label' => __( 'Dishes in one order', 'wbw-qq-slug' ), 'default' => 30, 'min' => 1, 'max' => 500, 'help' => __( 'Larger orders are asked to call you.', 'wbw-qq-slug' ) ),
				),
			),
			'delivery' => array(
				'label'  => __( 'Delivery and minimum', 'wbw-qq-slug' ),
				'fields' => array(
					'fee'        => array( 'type' => 'money', 'label' => __( 'Delivery fee', 'wbw-qq-slug' ), 'default' => '3' ),
					'min_order'  => array( 'type' => 'money', 'label' => __( 'Smallest order for delivery', 'wbw-qq-slug' ), 'default' => '15', 'help' => __( 'The dishes together, without the fee. 0: none.', 'wbw-qq-slug' ) ),
					'free_from'  => array( 'type' => 'money', 'label' => __( 'Free delivery from', 'wbw-qq-slug' ), 'default' => '0', 'help' => __( 'The dishes together. 0: never free.', 'wbw-qq-slug' ) ),
					'zones'      => array( 'type' => 'lines', 'label' => __( 'Delivery zones', 'wbw-qq-slug' ), 'rows' => 5, 'max' => 3000, 'default' => '', 'help' => __( 'One on each line: name | fee | smallest order. For example: City centre | 2.50 | 15. With zones the customer chooses one, and its fee and smallest order replace the ones above. Leave empty to deliver everywhere with the fee above.', 'wbw-qq-slug' ) ),
					'min_pickup' => array( 'type' => 'money', 'label' => __( 'Smallest order for pickup', 'wbw-qq-slug' ), 'default' => '0', 'help' => __( '0: none.', 'wbw-qq-slug' ) ),
				),
			),
			'prices'   => array(
				'label'  => __( 'Prices', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::currency_fields( '2' ),
			),
			'rules'    => array(
				'label'  => __( 'Confirmation and changes', 'wbw-qq-slug' ),
				'fields' => $rules,
			),
			'inquiry'  => array(
				'label'  => __( 'E-mail and privacy', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::mail_fields( __( 'Thank you for your order. We sent the details to your e-mail address.', 'wbw-qq-slug' ) ),
			),
		);
	}

	public static function check_settings( $out ) {
		$out = WBWQQ_Slots::check_settings( $out );
		if ( ! function_exists( 'add_settings_error' ) ) {
			return $out;
		}
		if ( empty( $out['pickup'] ) && empty( $out['delivery'] ) ) {
			add_settings_error( WBWQQ_Kit::OPTION, 'wbwqq_ways', __( 'Pickup and delivery are both switched off, so the form takes no orders.', 'wbw-qq-slug' ), 'warning' );
		}
		$bad = array();
		foreach ( array_filter( explode( "\n", isset( $out['zones'] ) ? (string) $out['zones'] : '' ) ) as $line ) {
			if ( ! self::zone_line( $line ) ) {
				$bad[] = $line;
			}
		}
		if ( $bad ) {
			/* translators: %s: lines of text */
			add_settings_error( WBWQQ_Kit::OPTION, 'wbwqq_zones', sprintf( __( 'These delivery zones cannot be read and are not used: %s. Write them like this: City centre | 2.50 | 15', 'wbw-qq-slug' ), implode( '; ', $bad ) ), 'warning' );
		}
		return $out;
	}

	/** Lines of a setting as options: text => text. */
	private static function lines( $key ) {
		$list = array_filter( array_map( 'trim', explode( "\n", (string) WBWQQ_Kit::opt( $key ) ) ), 'strlen' );
		return $list ? array_combine( $list, $list ) : array();
	}

	/* ------------------------------------------------------------ delivery zones and money */

	/** "City centre | 2.50 | 15" as array( name, fee, smallest ), or null. */
	private static function zone_line( $line ) {
		$p = array_map( 'trim', explode( '|', $line ) );
		if ( '' === $p[0] || count( $p ) > 3 ) {
			return null;
		}
		$fee = isset( $p[1] ) && '' !== $p[1] ? WBWQQ_Kit::number( $p[1] ) : (float) WBWQQ_Kit::opt( 'fee' );
		$min = isset( $p[2] ) && '' !== $p[2] ? WBWQQ_Kit::number( $p[2] ) : (float) WBWQQ_Kit::opt( 'min_order' );
		return null === $fee || null === $min || $fee < 0 || $min < 0 ? null : array( mb_substr( $p[0], 0, 80 ), (float) $fee, (float) $min );
	}

	/** Delivery zones: name => array( fee, smallest ). */
	private static function zones() {
		$out = array();
		foreach ( array_filter( explode( "\n", (string) WBWQQ_Kit::opt( 'zones' ) ) ) as $line ) {
			$z = self::zone_line( $line );
			if ( $z ) {
				$out[ $z[0] ] = array( $z[1], $z[2] );
			}
		}
		return $out;
	}

	/** The fee and the smallest order of a way and a zone: array( fee, smallest ). */
	private static function terms( $how, $zone, $subtotal ) {
		if ( 'delivery' !== $how ) {
			return array( 0.0, (float) WBWQQ_Kit::opt( 'min_pickup' ) );
		}
		$zones = self::zones();
		list( $fee, $min ) = isset( $zones[ $zone ] ) ? $zones[ $zone ] : array( (float) WBWQQ_Kit::opt( 'fee' ), (float) WBWQQ_Kit::opt( 'min_order' ) );
		$free = (float) WBWQQ_Kit::opt( 'free_from' );
		return array( $free > 0 && $subtotal >= $free ? 0.0 : $fee, $min );
	}

	private static function plain( $n ) {
		return number_format( round( (float) $n, 2 ), 2, '.', '' );
	}

	/* ------------------------------------------------------------ dishes */

	/** Where the dishes come from: menu or own. */
	private static function source() {
		$s = (string) WBWQQ_Kit::opt( 'source' );
		if ( 'auto' === $s || '' === $s ) {
			$has = post_type_exists( self::MENU_DISH ) && get_posts( array( 'post_type' => self::MENU_DISH, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );
			return $has ? 'menu' : 'own';
		}
		return 'menu' === $s && post_type_exists( self::MENU_DISH ) ? 'menu' : 'own';
	}

	/** Lines such as "Small: 8.50" as list of array( name, price ); lines without a price are left out. */
	private static function sizes( $text ) {
		$out = array();
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $text ) ), 'strlen' ) as $line ) {
			$at = strrpos( $line, ':' );
			$n  = false === $at ? null : WBWQQ_Kit::number( substr( $line, $at + 1 ) );
			if ( null !== $n && $n >= 0 && '' !== trim( substr( $line, 0, $at ) ) ) {
				$out[] = array( trim( substr( $line, 0, $at ) ), (float) $n );
			}
		}
		return $out;
	}

	/**
	 * Every dish that can be ordered, in sections: section => list of dishes.
	 * A dish: id, name, about, picture, sold, options (list of array( size or '', price )).
	 */
	public static function dishes() {
		if ( null !== self::$dishes ) {
			return self::$dishes;
		}
		$menu  = 'menu' === self::source();
		$type  = $menu ? self::MENU_DISH : self::ITEM;
		$key   = $menu ? '_wbwrm_' : '_wbwqq_';
		$rows  = array();
		$ranks = array();
		foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$m      = static function ( $k ) use ( $p, $key ) {
				return (string) get_post_meta( $p->ID, $key . $k, true );
			};
			$status = $m( 'status' );
			if ( 'hidden' === $status || ( 'sold' === $status && ! WBWQQ_Kit::opt( 'sold' ) ) ) {
				continue;
			}
			$options = self::sizes( $m( 'sizes' ) );
			if ( ! $options && '' !== $m( 'price' ) && null !== WBWQQ_Kit::number( $m( 'price' ) ) ) {
				$options = array( array( '', (float) WBWQQ_Kit::number( $m( 'price' ) ) ) );
			}
			if ( ! $options ) {
				// A dish with a text such as "Market price" cannot be ordered online.
				continue;
			}
			if ( $menu ) {
				$sid     = (int) $m( 'section' );
				$section = $sid && self::MENU_SECTION === get_post_type( $sid ) && 'publish' === get_post_status( $sid ) ? WBWQQ_Kit::name( $sid ) : '';
				if ( $sid && '' === $section ) {
					continue;
				}
				$rank = $sid ? (int) get_post_meta( $sid, '_wbwrm_position', true ) : 0;
			} else {
				$section = $m( 'section' );
				$rank    = 0;
			}
			$section = '' === $section ? __( 'Dishes', 'wbw-qq-slug' ) : $section;
			if ( ! isset( $ranks[ $section ] ) ) {
				$ranks[ $section ] = $rank > 0 ? $rank : 99999;
			}
			$pos               = (int) $m( 'position' );
			$rows[ $section ][] = array(
				'id'      => $p->ID,
				'name'    => WBWQQ_Kit::name( $p->ID ),
				'about'   => $m( 'about' ),
				'picture' => (int) get_post_thumbnail_id( $p->ID ),
				'sold'    => 'sold' === $status,
				'options' => $options,
				'rank'    => $pos > 0 ? $pos : 99999,
			);
		}
		uksort(
			$rows,
			static function ( $a, $b ) use ( $ranks ) {
				return $ranks[ $a ] === $ranks[ $b ] ? strnatcasecmp( $a, $b ) : $ranks[ $a ] - $ranks[ $b ];
			}
		);
		foreach ( $rows as &$list ) {
			usort(
				$list,
				static function ( $a, $b ) {
					return $a['rank'] === $b['rank'] ? strnatcasecmp( $a['name'], $b['name'] ) : $a['rank'] - $b['rank'];
				}
			);
		}
		unset( $list );
		self::$dishes = $rows;
		return $rows;
	}

	/** Dish and size by the key of a quantity: id_n. */
	private static function find( $key ) {
		if ( ! preg_match( '/^(\d+)_(\d+)$/D', (string) $key, $k ) ) {
			return null;
		}
		foreach ( self::dishes() as $list ) {
			foreach ( $list as $d ) {
				if ( (int) $k[1] === $d['id'] && isset( $d['options'][ (int) $k[2] ] ) ) {
					return array( $d, $d['options'][ (int) $k[2] ] );
				}
			}
		}
		return null;
	}

	/** The chosen dishes: array( lines, subtotal, count ), or a WP_Error. Prices always come from the dishes, never from the page. */
	public static function basket( $raw ) {
		$q     = isset( $raw['q'] ) && is_array( $raw['q'] ) ? $raw['q'] : array();
		$lines = array();
		$sum   = 0.0;
		$count = 0;
		foreach ( $q as $key => $n ) {
			$n = is_scalar( $n ) && ctype_digit( trim( (string) $n ) ) ? (int) $n : 0;
			if ( $n < 1 ) {
				continue;
			}
			$hit = self::find( $key );
			if ( ! $hit ) {
				return new WP_Error( 'wbwqq', __( 'A dish is not on the menu any more. Please reload the page.', 'wbw-qq-slug' ) );
			}
			list( $d, $o ) = $hit;
			if ( $d['sold'] ) {
				/* translators: %s: name of a dish */
				return new WP_Error( 'wbwqq', sprintf( __( '%s is sold out. Please take it out of your order.', 'wbw-qq-slug' ), $d['name'] ) );
			}
			if ( $n > self::MOST ) {
				return new WP_Error( 'wbwqq', self::too_many() );
			}
			$sum    += $n * $o[1];
			$count  += $n;
			$lines[] = $n . ' × ' . $d['name'] . ( '' === $o[0] ? '' : ' (' . $o[0] . ')' ) . ' · ' . WBWQQ_Kit::money( $n * $o[1] );
		}
		if ( ! $lines ) {
			return new WP_Error( 'wbwqq', __( 'Choose at least one dish.', 'wbw-qq-slug' ) );
		}
		if ( $count > max( 1, (int) WBWQQ_Kit::opt( 'most_qty' ) ) ) {
			return new WP_Error( 'wbwqq', self::too_many() );
		}
		return array( implode( "\n", $lines ), round( $sum, 2 ), $count );
	}

	private static function too_many() {
		$tel = (string) WBWQQ_Kit::opt( 'call' );
		/* translators: %s: phone number */
		return __( 'This order is larger than we take online.', 'wbw-qq-slug' ) . ( '' === $tel ? '' : ' ' . sprintf( __( 'Please call us: %s', 'wbw-qq-slug' ), $tel ) );
	}

	/* ------------------------------------------------------------ order times */

	public static function place_keys() {
		return array( 'date', 'time', 'minutes', 'how' );
	}

	private static function open_ways() {
		return array_filter(
			self::ways(),
			static function ( $k ) {
				return (bool) WBWQQ_Kit::opt( $k );
			},
			ARRAY_FILTER_USE_KEY
		);
	}

	/** Pickup or delivery. */
	public static function what( $raw ) {
		$how  = isset( $raw['how'] ) && is_scalar( $raw['how'] ) ? (string) $raw['how'] : '';
		$ways = self::open_ways();
		if ( ! isset( $ways[ $how ] ) ) {
			return new WP_Error( 'wbwqq', $ways ? __( 'Choose pickup or delivery.', 'wbw-qq-slug' ) : __( 'We take no orders online at the moment.', 'wbw-qq-slug' ) );
		}
		return array( 'how' => $how );
	}

	public static function what_of( $v ) {
		return array( 'how' => 'delivery' === $v['how'] ? 'delivery' : 'pickup', 'minutes' => (int) $v['minutes'] );
	}

	public static function length( $what ) {
		return ! empty( $what['minutes'] ) ? (int) $what['minutes'] : max( 5, (int) WBWQQ_Kit::opt( 'step' ) );
	}

	/** A time is possible when the kitchen can make it in time and not too many orders have it. */
	public static function fits( $what, $date, $from, $to, $busy ) {
		$lead = (int) WBWQQ_Kit::opt( 'delivery' === $what['how'] ? 'drive' : 'prep' );
		$at   = new DateTimeImmutable( $date . ' ' . WBWQQ_Slots::clock( $from ), wp_timezone() );
		if ( $at->getTimestamp() < time() + MINUTE_IN_SECONDS * $lead ) {
			return false;
		}
		$most = (int) WBWQQ_Kit::opt( 'per_slot' );
		return $most && count( WBWQQ_Slots::meet( $busy, $date, $from, $to ) ) >= $most ? false : array();
	}

	/** The restaurant may take any order at any time. */
	public static function clash( $id, $v ) {
		return '';
	}

	/* ------------------------------------------------------------ texts about an order */

	/** What customers and the e-mails say about an order. */
	public static function facts_of( $id ) {
		$v    = WBWQQ_Records::all( $id );
		$out  = array(
			__( 'Order', 'wbw-qq-slug' )  => '#' . $id . ' · ' . ( isset( self::ways()[ $v['how'] ] ) ? self::ways()[ $v['how'] ] : '' ),
			__( 'Date', 'wbw-qq-slug' )   => WBWQQ_Kit::day( $v['date'], 'l, ' . get_option( 'date_format' ) ),
			( 'delivery' === $v['how'] ? __( 'Delivery at about', 'wbw-qq-slug' ) : __( 'Ready for pickup at', 'wbw-qq-slug' ) ) => WBWQQ_Kit::hour( $v['time'] ),
			__( 'Dishes', 'wbw-qq-slug' ) => $v['items'],
		);
		if ( 'delivery' === $v['how'] ) {
			$out[ __( 'Dishes together', 'wbw-qq-slug' ) ] = '' === $v['subtotal'] ? '' : WBWQQ_Kit::money( $v['subtotal'] );
			$out[ __( 'Delivery fee', 'wbw-qq-slug' ) ]    = '' === $v['fee'] ? '' : ( (float) $v['fee'] > 0 ? WBWQQ_Kit::money( $v['fee'] ) : __( 'Free', 'wbw-qq-slug' ) );
		}
		$out[ __( 'Total', 'wbw-qq-slug' ) ] = '' === $v['total'] ? '' : WBWQQ_Kit::money( $v['total'] );
		/* translators: %s: a way to pay, for example Cash */
		$out[ __( 'Payment', 'wbw-qq-slug' ) ] = $v['paid'] ? __( 'Paid', 'wbw-qq-slug' ) : ( '' === $v['pay'] ? __( 'On the spot', 'wbw-qq-slug' ) : sprintf( __( '%s, on the spot', 'wbw-qq-slug' ), $v['pay'] ) );
		return array_filter( $out, 'strlen' ) + WBWQQ_Records::rows( $id, array( 'zone', 'address', 'name', 'email', 'phone', 'message' ) );
	}

	/** One line in the calendar of the dashboard. */
	public static function short( $v ) {
		return WBWQQ_Kit::hour( $v['time'] ) . ' ' . ( 'delivery' === $v['how'] ? '🛵' : '🛍' ) . ' ' . $v['name'] . ( '' === $v['total'] ? '' : ' · ' . WBWQQ_Kit::money( $v['total'] ) );
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_food_ordering' => array(
				'title'    => __( 'WBW Food Ordering', 'wbw-qq-slug' ),
				'about'    => __( 'Customers order dishes for pickup or delivery and pay on the spot.', 'wbw-qq-slug' ),
				'icon'     => 'carrot',
				'words'    => array( 'restaurant', 'order', 'delivery' ),
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_food_ordering how="delivery"]', '[wbw_food_ordering section="Pizza" title="Order a pizza"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'how'     => array( __( 'Chosen at first', 'wbw-qq-slug' ), __( 'pickup or delivery', 'wbw-qq-slug' ) ),
					'section' => array( __( 'Only this section', 'wbw-qq-slug' ), __( 'The name of a section, or several with commas between them.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	public static function forms() {
		$person                    = WBWQQ_Forms::person( true );
		$person['name']['heading'] = __( 'Your details', 'wbw-qq-slug' );
		$more                      = array();
		$zones                     = self::zones();
		if ( $zones ) {
			$list = array();
			foreach ( $zones as $name => $z ) {
				$list[ $name ] = $name;
			}
			$more['zone'] = array( 'type' => 'choice', 'label' => __( 'Delivery zone', 'wbw-qq-slug' ), 'options' => $list, 'empty' => __( 'Choose…', 'wbw-qq-slug' ), 'data' => 'zone' );
		}
		$more['address'] = array( 'type' => 'area', 'label' => __( 'Delivery address', 'wbw-qq-slug' ), 'rows' => 3, 'max' => 400, 'auto' => 'street-address' );
		$pay             = self::lines( 'pay' );
		if ( $pay ) {
			$more['pay'] = array( 'type' => 'choice', 'label' => __( 'I will pay with', 'wbw-qq-slug' ), 'options' => $pay, 'empty' => false );
		}
		return array(
			'order' => array(
				'button' => __( 'Place order', 'wbw-qq-slug' ),
				'fields' => $person + $more + array(
					'message' => array( 'type' => 'area', 'label' => __( 'Notes for the kitchen', 'wbw-qq-slug' ), 'max' => 1000, 'rows' => 2, 'help' => __( 'For example an allergy, or where to ring.', 'wbw-qq-slug' ) ),
				),
				'check'  => array( __CLASS__, 'check' ),
				'call'   => array( __CLASS__, 'order' ),
			),
		) + WBWQQ_Slots::own_forms( false );
	}

	/** Everything that is checked before an order is saved: the dishes, the way, the zone, the address and the smallest order. */
	private static function review( $v, $raw ) {
		$wrong = array();
		$what  = self::what( $raw );
		$bag   = self::basket( $raw );
		if ( is_wp_error( $what ) ) {
			$wrong['how'] = $what->get_error_message();
		}
		if ( is_wp_error( $bag ) ) {
			$wrong['dishes'] = $bag->get_error_message();
		}
		$how  = is_wp_error( $what ) ? '' : $what['how'];
		$zone = isset( $v['zone'] ) ? (string) $v['zone'] : '';
		if ( 'delivery' === $how ) {
			if ( self::zones() && '' === $zone ) {
				$wrong['zone'] = __( 'Choose your delivery zone.', 'wbw-qq-slug' );
			}
			if ( '' === trim( isset( $v['address'] ) ? (string) $v['address'] : '' ) ) {
				$wrong['address'] = __( 'Please enter the address for the delivery.', 'wbw-qq-slug' );
			}
		}
		$fee = 0.0;
		if ( ! is_wp_error( $bag ) && '' !== $how ) {
			list( $fee, $min ) = self::terms( $how, $zone, $bag[1] );
			if ( $min > 0 && $bag[1] < $min && ! isset( $wrong['zone'] ) ) {
				/* translators: 1: an amount of money, 2: pickup or delivery */
				$wrong['dishes'] = sprintf( __( 'The smallest order for %2$s is %1$s.', 'wbw-qq-slug' ), WBWQQ_Kit::money( $min ), mb_strtolower( self::ways()[ $how ] ) );
			}
		}
		list( $date, $time ) = WBWQQ_Slots::chosen( $raw );
		if ( ! $date || ! $time ) {
			$wrong['when'] = __( 'Choose a day and a time.', 'wbw-qq-slug' );
		}
		return array( $wrong, $how, $bag, $fee, $date, $time );
	}

	public static function check( $v, $raw ) {
		$r = self::review( $v, $raw );
		return $r[0];
	}

	public static function order( $v, $raw ) {
		list( $wrong, $how, $bag, $fee, $date, $time ) = self::review( $v, $raw );
		if ( $wrong ) {
			return new WP_Error( 'wbwqq', __( 'Some details need your attention.', 'wbw-qq-slug' ), $wrong );
		}
		if ( 'delivery' !== $how ) {
			$v['zone']    = '';
			$v['address'] = '';
		}
		$what = array( 'how' => $how );
		$id   = WBWQQ_Slots::book(
			$v + array(
				'how'      => $how,
				'items'    => $bag[0],
				'subtotal' => self::plain( $bag[1] ),
				'fee'      => self::plain( $fee ),
				'total'    => self::plain( $bag[1] + $fee ),
				'paid'     => 0,
			),
			static function () use ( $what, $date, $time ) {
				return WBWQQ_Slots::take( $what, $date, $time );
			}
		);
		return is_wp_error( $id ) ? $id : WBWQQ_Slots::thanks( $id );
	}

	public static function js_text() {
		return array(
			/* translators: %s: number of dishes */
			'count'  => __( '%s dishes', 'wbw-qq-slug' ),
			'one'    => __( '1 dish', 'wbw-qq-slug' ),
			'empty'  => __( 'Nothing chosen yet', 'wbw-qq-slug' ),
			/* translators: %s: an amount of money */
			'min'    => __( 'Add %s more to reach the smallest order.', 'wbw-qq-slug' ),
			'free'   => __( 'Free', 'wbw-qq-slug' ),
			'zone'   => __( 'Choose your zone', 'wbw-qq-slug' ),
		);
	}

	/** The dishes with their quantities. */
	private static function menu_html( $only, $had, $wrong ) {
		$q     = isset( $had['q'] ) && is_array( $had['q'] ) ? $had['q'] : array();
		$photo = (bool) WBWQQ_Kit::opt( 'photos' );
		$out   = '';
		$jump  = '';
		$n     = 0;
		foreach ( self::dishes() as $section => $list ) {
			if ( $only && ! in_array( mb_strtolower( $section ), $only, true ) ) {
				continue;
			}
			$sid   = 'wbwqq-s-' . ( ++$n ) . '-' . wp_unique_id();
			$jump .= '<a href="#' . esc_attr( $sid ) . '">' . esc_html( $section ) . '</a>';
			$out  .= '<section class="wbwqq-sec" id="' . esc_attr( $sid ) . '"><h4>' . esc_html( $section ) . '</h4><ul class="wbwqq-dishes">';
			foreach ( $list as $d ) {
				$pic  = $photo && $d['picture'] ? wp_get_attachment_image( $d['picture'], array( 120, 120 ), false, array( 'alt' => '', 'loading' => 'lazy', 'class' => 'wbwqq-pic' ) ) : '';
				$out .= '<li class="wbwqq-dish' . ( $d['sold'] ? ' is-sold' : '' ) . ( $pic ? ' has-pic' : '' ) . '">' . $pic . '<div class="wbwqq-dish-in"><p class="wbwqq-dname">' . esc_html( $d['name'] ) . ( $d['sold'] ? ' <span class="wbwqq-sold">' . esc_html__( 'Sold out', 'wbw-qq-slug' ) . '</span>' : '' ) . '</p>' . ( '' === $d['about'] ? '' : '<p class="wbwqq-dabout">' . esc_html( $d['about'] ) . '</p>' );
				foreach ( $d['options'] as $i => $o ) {
					$key   = $d['id'] . '_' . $i;
					$dom   = 'wbwqq-q-' . $key . '-' . wp_unique_id();
					$label = $d['name'] . ( '' === $o[0] ? '' : ', ' . $o[0] );
					$val   = isset( $q[ $key ] ) && is_scalar( $q[ $key ] ) ? min( self::MOST, absint( $q[ $key ] ) ) : 0;
					$out  .= '<div class="wbwqq-opt"><label for="' . esc_attr( $dom ) . '"><span class="wbwqq-size">' . esc_html( '' === $o[0] ? __( 'Quantity', 'wbw-qq-slug' ) : $o[0] ) . '</span> <span class="wbwqq-price">' . esc_html( WBWQQ_Kit::money( $o[1] ) ) . '</span><span class="screen-reader-text">, ' . esc_html( $label ) . '</span></label>'
						. ( $d['sold'] ? '' : '<span class="wbwqq-qty"><button type="button" class="wbwqq-step" data-d="-1" aria-label="' . esc_attr( sprintf( /* translators: %s: name of a dish */ __( 'One less: %s', 'wbw-qq-slug' ), $label ) ) . '" hidden>−</button><input type="number" id="' . esc_attr( $dom ) . '" name="wbwqq[q][' . esc_attr( $key ) . ']" value="' . (int) $val . '" min="0" max="' . (int) self::MOST . '" step="1" inputmode="numeric" data-price="' . esc_attr( self::plain( $o[1] ) ) . '" data-name="' . esc_attr( $label ) . '"><button type="button" class="wbwqq-step" data-d="1" aria-label="' . esc_attr( sprintf( /* translators: %s: name of a dish */ __( 'One more: %s', 'wbw-qq-slug' ), $label ) ) . '" hidden>+</button></span>' )
						. '</div>';
				}
				$out .= '</div></li>';
			}
			$out .= '</ul></section>';
		}
		if ( '' === $out ) {
			return '';
		}
		$err = isset( $wrong['dishes'] ) ? $wrong['dishes'] : '';
		return '<div class="wbwqq-menu" data-field="dishes">' . ( $n > 1 ? '<nav class="wbwqq-jump" aria-label="' . esc_attr__( 'Sections', 'wbw-qq-slug' ) . '">' . $jump . '</nav>' : '' ) . $out . '<p class="wbwqq-err" role="alert"' . ( $err ? '' : ' hidden' ) . '>' . esc_html( $err ) . '</p></div>';
	}

	/** Pickup or delivery, as two big buttons. */
	private static function ways_html( $ways, $first, $wrong ) {
		$out = '<fieldset class="wbwqq-ways" data-field="how"><legend>' . esc_html__( 'How would you like your food?', 'wbw-qq-slug' ) . '</legend><div class="wbwqq-way-list">';
		foreach ( $ways as $k => $label ) {
			$hint = 'delivery' === $k ? self::delivery_hint() : self::pickup_hint();
			$out .= '<label class="wbwqq-way"><input type="radio" name="wbwqq[how]" value="' . esc_attr( $k ) . '" data-k="how"' . checked( $first, $k, false ) . '> <span><strong>' . esc_html( $label ) . '</strong>' . ( '' === $hint ? '' : '<small>' . esc_html( $hint ) . '</small>' ) . '</span></label>';
		}
		return $out . '</div><p class="wbwqq-err"' . ( isset( $wrong['how'] ) ? '' : ' hidden' ) . '>' . esc_html( isset( $wrong['how'] ) ? $wrong['how'] : '' ) . '</p></fieldset>';
	}

	private static function pickup_hint() {
		$m = (int) WBWQQ_Kit::opt( 'prep' );
		/* translators: %s: a duration, for example 20 min */
		return $m ? sprintf( __( 'Ready in %s at the earliest', 'wbw-qq-slug' ), WBWQQ_Slots::span( $m ) ) : '';
	}

	private static function delivery_hint() {
		if ( self::zones() ) {
			return __( 'Fee by zone', 'wbw-qq-slug' );
		}
		$fee = (float) WBWQQ_Kit::opt( 'fee' );
		/* translators: %s: an amount of money */
		return $fee > 0 ? sprintf( __( 'Fee %s', 'wbw-qq-slug' ), WBWQQ_Kit::money( $fee ) ) : __( 'Free delivery', 'wbw-qq-slug' );
	}

	/** The total, kept up to date by the script. */
	private static function summary_html() {
		$zones = array();
		foreach ( self::zones() as $name => $z ) {
			$zones[ $name ] = array( $z[0], $z[1] );
		}
		$data = array(
			'fee'   => (float) WBWQQ_Kit::opt( 'fee' ),
			'min'   => (float) WBWQQ_Kit::opt( 'min_order' ),
			'free'  => (float) WBWQQ_Kit::opt( 'free_from' ),
			'pmin'  => (float) WBWQQ_Kit::opt( 'min_pickup' ),
			'zones' => (object) $zones,
		);
		return '<aside class="wbwqq-sum" data-terms="' . esc_attr( wp_json_encode( $data ) ) . '" aria-label="' . esc_attr__( 'Your order', 'wbw-qq-slug' ) . '" hidden><h4>' . esc_html__( 'Your order', 'wbw-qq-slug' ) . '</h4><ul class="wbwqq-sum-list"></ul>'
			. '<dl><div><dt>' . esc_html__( 'Dishes together', 'wbw-qq-slug' ) . '</dt><dd data-s="sub">–</dd></div><div data-s="feeline"><dt>' . esc_html__( 'Delivery fee', 'wbw-qq-slug' ) . '</dt><dd data-s="fee">–</dd></div><div class="is-total"><dt>' . esc_html__( 'Total', 'wbw-qq-slug' ) . '</dt><dd data-s="total">–</dd></div></dl>'
			. '<p class="wbwqq-sum-note" data-s="note" aria-live="polite"></p><p class="wbwqq-sum-pay">' . esc_html__( 'You pay on the spot.', 'wbw-qq-slug' ) . '</p></aside>';
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'how' => '', 'section' => '' );
		$own  = is_admin() ? '' : WBWQQ_Slots::own_page();
		if ( $own ) {
			return WBWQQ_Kit::open() . $own . WBWQQ_Kit::close();
		}
		$ways = self::open_ways();
		if ( ! $ways ) {
			return WBWQQ_Kit::hint( __( 'Switch on pickup or delivery under Food Orders → Settings.', 'wbw-qq-slug' ) );
		}
		$only  = array_filter( array_map( 'trim', explode( ',', mb_strtolower( $atts['section'] ) ) ), 'strlen' );
		$back  = WBWQQ_Forms::back( 'order' );
		$had   = $back ? $back['values'] : array();
		$wrong = $back ? $back['wrong'] : array();
		$menu  = self::menu_html( $only, $had, $wrong );
		if ( '' === $menu ) {
			return WBWQQ_Kit::hint( 'menu' === self::source() ? __( 'There are no dishes with a price to order yet. Add prices to your dishes under Restaurant Menu → Dishes.', 'wbw-qq-slug' ) : __( 'There are no dishes to order yet. Add them under Food Orders → Dishes.', 'wbw-qq-slug' ) );
		}
		$first = isset( $had['how'] ) ? (string) $had['how'] : strtolower( trim( $atts['how'] ) );
		$first = isset( $ways[ $first ] ) ? $first : (string) key( $ways );
		$tel   = (string) WBWQQ_Kit::opt( 'call' );
		$intro = (string) WBWQQ_Kit::opt( 'intro' );
		$before = '<h3 class="wbwqq-part"><span class="wbwqq-num">1</span> ' . esc_html__( 'Choose your dishes', 'wbw-qq-slug' ) . '</h3><div class="wbwqq-shop">' . $menu . self::summary_html() . '</div>'
			. '<h3 class="wbwqq-part"><span class="wbwqq-num">2</span> ' . esc_html__( 'Pickup or delivery', 'wbw-qq-slug' ) . '</h3>' . self::ways_html( $ways, $first, $wrong )
			. '<h3 class="wbwqq-part"><span class="wbwqq-num">3</span> ' . esc_html__( 'Day and time', 'wbw-qq-slug' ) . '</h3>' . WBWQQ_Slots::picker( $had, isset( $wrong['when'] ) ? $wrong['when'] : '' );
		$after = '' === $tel ? '' : '<p class="wbwqq-larger">' . esc_html__( 'Questions or a large order? Please call us:', 'wbw-qq-slug' ) . ' <a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $tel ) ) . '">' . esc_html( $tel ) . '</a></p>';
		return WBWQQ_Kit::open( 'wbwqq-food' ) . WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::opt( 'title' ) ) . ( '' === $intro ? '' : '<p class="wbwqq-intro">' . nl2br( esc_html( $intro ) ) . '</p>' )
			. WBWQQ_Forms::render( 'order', array(), array(), array( 'before' => $before, 'after' => $after, 'class' => 'wbwqq-order', 'more' => WBWQQ_Kit::whatsapp( __( 'Hello, I would like to order food.', 'wbw-qq-slug' ) ) ) ) . WBWQQ_Kit::close();
	}

	/* ------------------------------------------------------------ dashboard */

	public static function saved( $id, $type, $v, $old ) {
		if ( self::ITEM === $type ) {
			return '' === $v['price'] && ! self::sizes( $v['sizes'] ) ? __( 'This dish has no price yet, so customers cannot order it.', 'wbw-qq-slug' ) : '';
		}
		if ( '' === $v['minutes'] ) {
			WBWQQ_Records::set( $id, 'minutes', (string) self::length( array() ) );
		}
		return WBWQQ_Slots::saved( $id, $v, $old );
	}

	public static function row_actions( $actions, $post ) {
		$actions = WBWQQ_Slots::row_actions( $actions, $post );
		if ( WBWQQ_Slots::TYPE === $post->post_type && 'publish' === $post->post_status && current_user_can( 'edit_post', $post->ID ) ) {
			$paid                  = (bool) WBWQQ_Records::get( $post->ID, 'paid' );
			$actions['wbwqq_paid'] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwqq_paid&id=' . $post->ID ), 'wbwqq_paid_' . $post->ID ) ) . '">' . esc_html( $paid ? __( 'Not paid', 'wbw-qq-slug' ) : __( 'Mark as paid', 'wbw-qq-slug' ) ) . '</a>';
		}
		return $actions;
	}

	/** Paid or not, with one click. */
	public static function set_paid() {
		$id = absint( WBWQQ_Kit::get( 'id' ) );
		if ( ! $id || WBWQQ_Slots::TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( sanitize_key( WBWQQ_Kit::get( '_wpnonce' ) ), 'wbwqq_paid_' . $id ) ) {
			wp_die( esc_html__( 'This link is too old. Go back and try again.', 'wbw-qq-slug' ), '', array( 'response' => 403, 'back_link' => true ) );
		}
		WBWQQ_Records::set( $id, 'paid', WBWQQ_Records::get( $id, 'paid' ) ? 0 : 1 );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=' . WBWQQ_Slots::TYPE ) );
		exit;
	}

	public static function kitchen_menu() {
		self::$hook = add_submenu_page( 'edit.php?post_type=' . WBWQQ_Slots::TYPE, __( 'Kitchen', 'wbw-qq-slug' ), __( 'Kitchen', 'wbw-qq-slug' ), 'edit_others_posts', 'wbwqq-kitchen', array( __CLASS__, 'kitchen' ), 1 );
	}

	public static function kitchen_assets( $hook ) {
		if ( $hook === self::$hook ) {
			wp_enqueue_style( 'wbwqq-slots' );
			wp_enqueue_style( 'wbwqq-app' );
		}
	}

	/** All orders of one day in time order, to cook, pack and hand over. */
	public static function kitchen() {
		$date = WBWQQ_Kit::date( WBWQQ_Kit::get( 'day' ) );
		$date = $date ? $date : WBWQQ_Kit::today();
		$url  = admin_url( 'edit.php?post_type=' . WBWQQ_Slots::TYPE . '&page=wbwqq-kitchen' );
		$list = WBWQQ_Slots::busy( $date, $date, 0, array( 'pending', 'approved', 'done' ) );
		usort(
			$list,
			static function ( $a, $b ) {
				return strcmp( $a['time'] . $a['id'], $b['time'] . $b['id'] );
			}
		);
		$go   = static function ( $n ) use ( $date, $url ) {
			return add_query_arg( 'day', gmdate( 'Y-m-d', strtotime( $date . ' 12:00:00 UTC' ) + $n * DAY_IN_SECONDS ), $url );
		};
		$open = wp_list_filter( $list, array( 'status' => 'done' ), 'NOT' );
		$sum  = array_sum( array_map( 'floatval', wp_list_pluck( $list, 'total' ) ) );
		echo '<div class="wrap wbwqq-plan"><h1 class="wp-heading-inline">' . esc_html__( 'Kitchen', 'wbw-qq-slug' ) . '</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . WBWQQ_Slots::TYPE ) ) . '">' . esc_html__( 'Add order', 'wbw-qq-slug' ) . '</a><hr class="wp-header-end">';
		echo '<div class="wbwqq-daybar"><a class="button" href="' . esc_url( $go( -1 ) ) . '">← ' . esc_html__( 'Day before', 'wbw-qq-slug' ) . '</a><h2>' . esc_html( WBWQQ_Kit::day( $date, 'l, ' . get_option( 'date_format' ) ) ) . '</h2><a class="button" href="' . esc_url( $go( 1 ) ) . '">' . esc_html__( 'Next day', 'wbw-qq-slug' ) . ' →</a>';
		echo '<form method="get" action="' . esc_url( admin_url( 'edit.php' ) ) . '"><input type="hidden" name="post_type" value="' . esc_attr( WBWQQ_Slots::TYPE ) . '"><input type="hidden" name="page" value="wbwqq-kitchen"><label class="screen-reader-text" for="wbwqq-day">' . esc_html__( 'Day', 'wbw-qq-slug' ) . '</label><input type="date" id="wbwqq-day" name="day" value="' . esc_attr( $date ) . '"> <button class="button">' . esc_html__( 'Show', 'wbw-qq-slug' ) . '</button></form><button type="button" class="button" onclick="window.print()">' . esc_html__( 'Print', 'wbw-qq-slug' ) . '</button></div>';
		echo '<ul class="wbwqq-tiles"><li><strong>' . esc_html( number_format_i18n( count( $open ) ) ) . '</strong> ' . esc_html__( 'to prepare', 'wbw-qq-slug' ) . '</li><li><strong>' . esc_html( number_format_i18n( count( wp_list_filter( $list, array( 'how' => 'delivery' ) ) ) ) ) . '</strong> ' . esc_html__( 'deliveries', 'wbw-qq-slug' ) . '</li><li><strong>' . esc_html( number_format_i18n( count( wp_list_filter( $list, array( 'status' => 'pending' ) ) ) ) ) . '</strong> ' . esc_html__( 'waiting for confirmation', 'wbw-qq-slug' ) . '</li><li><strong>' . esc_html( WBWQQ_Kit::money( $sum ) ) . '</strong> ' . esc_html__( 'in orders', 'wbw-qq-slug' ) . '</li></ul>';
		if ( ! $list ) {
			echo '<p>' . esc_html__( 'No orders on this day.', 'wbw-qq-slug' ) . '</p></div>';
			return;
		}
		echo '<table class="widefat striped wbwqq-service"><thead><tr>';
		foreach ( array( __( 'Time', 'wbw-qq-slug' ), __( 'Order', 'wbw-qq-slug' ), __( 'Dishes', 'wbw-qq-slug' ), __( 'Customer', 'wbw-qq-slug' ), __( 'Total', 'wbw-qq-slug' ), __( 'Status', 'wbw-qq-slug' ) ) as $h ) {
			echo '<th scope="col">' . esc_html( $h ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $list as $b ) {
			$does = self::row_actions( array(), get_post( $b['id'] ) );
			unset( $does['wbwqq_page'] );
			$who  = array_filter( array( $b['phone'], 'delivery' === $b['how'] ? trim( $b['zone'] . "\n" . $b['address'] ) : '', $b['message'] ), 'strlen' );
			$way  = isset( self::ways()[ $b['how'] ] ) ? self::ways()[ $b['how'] ] : '';
			echo '<tr><td><strong>' . esc_html( WBWQQ_Kit::hour( $b['time'] ) ) . '</strong></td><td><a href="' . esc_url( admin_url( 'post.php?action=edit&post=' . $b['id'] ) ) . '">#' . (int) $b['id'] . '</a><br><span class="wbwqq-way-tag is-' . esc_attr( $b['how'] ) . '">' . esc_html( $way ) . '</span></td><td class="wbwqq-cook">' . nl2br( esc_html( $b['items'] ) ) . '</td><td><strong>' . esc_html( $b['name'] ) . '</strong>' . ( $who ? '<br>' . nl2br( esc_html( implode( "\n", $who ) ) ) : '' ) . '</td><td>' . esc_html( '' === $b['total'] ? '–' : WBWQQ_Kit::money( $b['total'] ) ) . '<br><small>' . esc_html( $b['paid'] ? __( 'Paid', 'wbw-qq-slug' ) : ( '' === $b['pay'] ? __( 'Not paid yet', 'wbw-qq-slug' ) : $b['pay'] ) ) . '</small></td><td><span class="wbwqq-item is-' . esc_attr( $b['status'] ) . '">' . esc_html( WBWQQ_Slots::states()[ $b['status'] ] ) . '</span><span class="wbwqq-does">' . implode( ' | ', $does ) . '</span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped.
		}
		echo '</tbody></table></div>';
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose where the dishes come from', 'wbw-qq-slug' ), __( 'With WBW Restaurant Menu, its dishes with a price or sizes can be ordered at once. Without it, add dishes under Food Orders → Dishes, or import them as CSV.', 'wbw-qq-slug' ) ),
			array( __( 'Set your order times', 'wbw-qq-slug' ), __( 'On the Order times tab: the first and the last time for each weekday, a time every 15 minutes, and closed dates.', 'wbw-qq-slug' ) ),
			array( __( 'Tell the kitchen’s pace', 'wbw-qq-slug' ), __( 'On the Kitchen tab: the earliest pickup and delivery after ordering, and how many orders can have the same time.', 'wbw-qq-slug' ) ),
			array( __( 'Set delivery', 'wbw-qq-slug' ), __( 'A fee, the smallest order and free delivery from an amount, or delivery zones with their own fee: City centre | 2.50 | 15.', 'wbw-qq-slug' ) ),
			array( __( 'Add the form to a page', 'wbw-qq-slug' ), __( 'Add the “WBW Food Ordering” block or the shortcode [wbw_food_ordering].', 'wbw-qq-slug' ) ),
			array( __( 'Cook and hand over', 'wbw-qq-slug' ), __( 'Food Orders → Kitchen lists the orders of the day in time order. Confirm, mark as handed over and tick Paid when the customer pays.', 'wbw-qq-slug' ) ),
		);
	}
}
