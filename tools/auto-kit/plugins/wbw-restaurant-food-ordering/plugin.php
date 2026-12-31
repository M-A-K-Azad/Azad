<?php
/**
 * Food ordering: dishes with sizes and extras, opening times, delivery areas, prices, orders, the order board and tickets.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const ORDER   = 'wbwqq_order';
	const DISH    = 'wbwqq_dish';
	const SECTION = 'wbwqq_section';
	const AREA    = 'wbwqq_area';

	/** Lines in one order, and the largest number of one dish. */
	const MAX_LINES = 60;
	const MAX_QTY   = 50;

	private static $count = 0;
	private static $hook  = '';

	public static function init() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . 'wbwqq_times', array( __CLASS__, 'ajax_times' ) );
			add_action( $hook . 'wbwqq_look', array( __CLASS__, 'ajax_look' ) );
		}
		add_action( 'wp_ajax_wbwqq_board', array( __CLASS__, 'ajax_board' ) );
		add_action( 'admin_menu', array( __CLASS__, 'board_menu' ), 21 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'board_assets' ) );
		foreach ( array( 'state', 'pause', 'ticket', 'sold', 'copy' ) as $what ) {
			add_action( 'admin_post_wbwqq_' . $what, array( __CLASS__, 'do_' . $what ) );
		}
		add_action( 'manage_posts_extra_tablenav', array( __CLASS__, 'copy_button' ), 20 );
		add_action( 'current_screen', array( __CLASS__, 'new_day' ) );
		add_action( 'template_redirect', array( __CLASS__, 'private_page' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	public static function menu() {
		return __( 'Food Orders', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-cart';
	}

	public static function about() {
		return __( 'Orders for pickup and delivery, with sizes, extras, delivery areas, an order board and kitchen tickets.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#b91c1c', __( 'Tomato', 'wbw-qq-slug' ) );
	}

	public static function presets() {
		return array(
			__( 'Basil', 'wbw-qq-slug' )      => array( '#166534', '#ffffff', '#14231a' ),
			__( 'Curry', 'wbw-qq-slug' )      => array( '#b45309', '#fffbf2', '#2a1a08' ),
			__( 'Blueberry', 'wbw-qq-slug' )  => array( '#3730a3', '#ffffff', '#17163a' ),
			__( 'Late Night', 'wbw-qq-slug' ) => array( '#fbbf24', '#18181b', '#fafafa' ),
		);
	}

	/** A plate with fork and knife, for a dish without a picture. */
	public static function drawing() {
		return '<svg class="wbwqq-car" viewBox="0 0 120 60" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><circle cx="60" cy="30" r="22"/><circle cx="60" cy="30" r="13"/><path d="M22 8v12a6 6 0 0 0 12 0V8M28 8v44M94 52V8c-6 3-8 10-8 20h8"/></g></svg>';
	}

	/* ------------------------------------------------------------ entries */

	public static function states() {
		return array(
			'new'       => __( 'New', 'wbw-qq-slug' ),
			'accepted'  => __( 'In the kitchen', 'wbw-qq-slug' ),
			'ready'     => __( 'Ready or on the way', 'wbw-qq-slug' ),
			'done'      => __( 'Done', 'wbw-qq-slug' ),
			'rejected'  => __( 'Rejected', 'wbw-qq-slug' ),
			'cancelled' => __( 'Cancelled', 'wbw-qq-slug' ),
		);
	}

	private static function kinds() {
		return array(
			'pickup'   => __( 'Pickup', 'wbw-qq-slug' ),
			'delivery' => __( 'Delivery', 'wbw-qq-slug' ),
		);
	}

	private static function diets() {
		return array(
			'vegetarian' => __( 'Vegetarian', 'wbw-qq-slug' ),
			'vegan'      => __( 'Vegan', 'wbw-qq-slug' ),
			'halal'      => __( 'Halal', 'wbw-qq-slug' ),
			'kosher'     => __( 'Kosher', 'wbw-qq-slug' ),
			'nogluten'   => __( 'Gluten-free', 'wbw-qq-slug' ),
			'nomilk'     => __( 'Dairy-free', 'wbw-qq-slug' ),
			'nonuts'     => __( 'Nut-free', 'wbw-qq-slug' ),
			'spicy'      => __( 'Spicy', 'wbw-qq-slug' ),
		);
	}

	private static function allergens() {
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

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$place = array( 'type' => 'whole', 'label' => __( 'Place in the order', 'wbw-qq-slug' ), 'max' => 9999, 'column' => true, 'help' => __( '1 comes first. Empty comes last, by name.', 'wbw-qq-slug' ) );
		$types = array(
			self::ORDER   => array(
				'one'    => __( 'Order', 'wbw-qq-slug' ),
				'many'   => __( 'All orders', 'wbw-qq-slug' ),
				'title'  => array( 'number', 'name' ),
				'glue'   => ' – ',
				'csv'    => 'export',
				'intro'  => __( 'Orders from your website come in by themselves. You can also type an order from the phone. When you change the status and save, the guest gets an e-mail.', 'wbw-qq-slug' ),
				'groups' => array(
					'work'   => __( 'Status', 'wbw-qq-slug' ),
					'food'   => __( 'Order', 'wbw-qq-slug' ),
					'person' => __( 'Guest', 'wbw-qq-slug' ),
				),
				'fields' => array(
					'number'   => array( 'group' => 'work', 'type' => 'text', 'label' => __( 'Number', 'wbw-qq-slug' ), 'max' => 20, 'help' => __( 'Filled in by itself.', 'wbw-qq-slug' ) ),
					'status'   => array( 'group' => 'work', 'type' => 'choice', 'label' => __( 'Status', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'accepted', 'column' => true, 'filter' => true, 'options' => self::states() ),
					'kind'     => array( 'group' => 'work', 'type' => 'choice', 'label' => __( 'Pickup or delivery', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'pickup', 'column' => true, 'filter' => true, 'options' => self::kinds() ),
					'date'     => array( 'group' => 'work', 'type' => 'date', 'label' => __( 'For the day', 'wbw-qq-slug' ), 'required' => true, 'default' => WBWQQ_Kit::today(), 'column' => true ),
					'time'     => array( 'group' => 'work', 'type' => 'time', 'label' => __( 'Time', 'wbw-qq-slug' ), 'required' => true, 'column' => true ),
					'asap'     => array( 'group' => 'work', 'type' => 'check', 'label' => __( 'As soon as possible', 'wbw-qq-slug' ), 'text' => __( 'As soon as possible', 'wbw-qq-slug' ) ),
					'extra'    => array( 'group' => 'work', 'type' => 'area', 'label' => __( 'Message to the guest', 'wbw-qq-slug' ), 'rows' => 2, 'max' => 1000, 'help' => __( 'Shown on the page of the order and in the next e-mail, for example why it was rejected.', 'wbw-qq-slug' ) ),
					'items'    => array( 'group' => 'food', 'type' => 'area', 'label' => __( 'Dishes', 'wbw-qq-slug' ), 'rows' => 6, 'max' => 30000, 'required' => true ),
					'message'  => array( 'group' => 'food', 'type' => 'area', 'label' => __( 'Wishes of the guest', 'wbw-qq-slug' ), 'rows' => 2, 'max' => 1000 ),
					'subtotal' => array( 'group' => 'food', 'type' => 'money', 'label' => __( 'Dishes together', 'wbw-qq-slug' ) ),
					'discount' => array( 'group' => 'food', 'type' => 'money', 'label' => __( 'Discount', 'wbw-qq-slug' ) ),
					'fee'      => array( 'group' => 'food', 'type' => 'money', 'label' => __( 'Delivery fee', 'wbw-qq-slug' ) ),
					'total'    => array( 'group' => 'food', 'type' => 'money', 'label' => __( 'Total', 'wbw-qq-slug' ), 'column' => true ),
					'pay'      => array( 'group' => 'food', 'type' => 'text', 'label' => __( 'Way to pay', 'wbw-qq-slug' ), 'max' => 80 ),
					'name'     => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 100 ),
					'phone'    => array( 'group' => 'person', 'type' => 'tel', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'column' => true ),
					'email'    => array( 'group' => 'person', 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ), 'help' => __( 'Without it the guest gets no e-mails.', 'wbw-qq-slug' ) ),
					'address'  => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Street and house number', 'wbw-qq-slug' ), 'max' => 200 ),
					'postcode' => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Postcode', 'wbw-qq-slug' ), 'max' => 20 ),
					'city'     => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Town', 'wbw-qq-slug' ), 'max' => 100 ),
					'area'     => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Delivery area', 'wbw-qq-slug' ), 'max' => 120, 'filter' => true ),
					'note'     => array( 'group' => 'person', 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-qq-slug' ), 'rows' => 2, 'help' => __( 'The guest does not see them.', 'wbw-qq-slug' ) ),
				),
			),
			self::DISH    => array(
				'one'     => __( 'Dish', 'wbw-qq-slug' ),
				'many'    => __( 'Dishes', 'wbw-qq-slug' ),
				'title'   => array( 'name' ),
				'picture' => true,
				'csv'     => 'both',
				'intro'   => __( 'A name, a section and a price are needed. Choose the photo on the right.', 'wbw-qq-slug' ),
				'groups'  => array(
					'dish'  => __( 'Dish or drink', 'wbw-qq-slug' ),
					'price' => __( 'Price and choices', 'wbw-qq-slug' ),
					'food'  => __( 'What is in it', 'wbw-qq-slug' ),
				),
				'fields'  => array(
					'name'      => array( 'group' => 'dish', 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 120 ),
					'section'   => array( 'group' => 'dish', 'type' => 'post', 'post_type' => self::SECTION, 'label' => __( 'Section', 'wbw-qq-slug' ), 'required' => true, 'column' => true, 'filter' => true, 'help' => __( 'Make sections under Food Orders → Sections.', 'wbw-qq-slug' ) ),
					'status'    => array( 'group' => 'dish', 'type' => 'choice', 'label' => __( 'Availability', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'available', 'column' => true, 'filter' => true, 'options' => array( 'available' => __( 'Available', 'wbw-qq-slug' ), 'today' => __( 'Sold out today', 'wbw-qq-slug' ), 'sold' => __( 'Sold out', 'wbw-qq-slug' ), 'hidden' => __( 'Not on the menu now', 'wbw-qq-slug' ) ), 'help' => __( '“Sold out today” ends by itself at midnight.', 'wbw-qq-slug' ) ),
					'position'  => array( 'group' => 'dish' ) + $place,
					'about'     => array( 'group' => 'dish', 'type' => 'area', 'label' => __( 'Description', 'wbw-qq-slug' ), 'max' => 600, 'rows' => 3 ),
					'price'     => array( 'group' => 'price', 'type' => 'money', 'label' => __( 'Price', 'wbw-qq-slug' ), 'column' => true, 'help' => __( 'Leave it empty when you type sizes.', 'wbw-qq-slug' ) ),
					'sizes'     => array( 'group' => 'price', 'type' => 'lines', 'label' => __( 'Sizes with their own prices', 'wbw-qq-slug' ), 'max' => 1000, 'rows' => 3, 'help' => __( 'One on each line, with the price after a colon. For example: Small: 8.50', 'wbw-qq-slug' ) ),
					'groups'    => array( 'group' => 'price', 'type' => 'lines', 'label' => __( 'Choices: the guest takes one of each line', 'wbw-qq-slug' ), 'max' => 3000, 'rows' => 3, 'help' => __( 'For example: Side: Fries / Rice / Salad +1.50', 'wbw-qq-slug' ) ),
					'extras'    => array( 'group' => 'price', 'type' => 'lines', 'label' => __( 'Extras: the guest can tick any', 'wbw-qq-slug' ), 'max' => 3000, 'rows' => 3, 'help' => __( 'One on each line, for example: Extra cheese: 1.20. Without a price it is free, for example: No onions', 'wbw-qq-slug' ) ),
					'diet'      => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Labels', 'wbw-qq-slug' ), 'options' => self::diets() ),
					'allergens' => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Contains', 'wbw-qq-slug' ), 'options' => self::allergens() ),
				),
			),
			self::SECTION => array(
				'one'    => __( 'Section', 'wbw-qq-slug' ),
				'many'   => __( 'Sections', 'wbw-qq-slug' ),
				'title'  => array( 'name' ),
				'csv'    => 'both',
				'intro'  => __( 'A section is a part of the menu, for example Starters.', 'wbw-qq-slug' ),
				'fields' => array(
					'name'     => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 80 ),
					'position' => $place,
					'about'    => array( 'type' => 'area', 'label' => __( 'Text under the name', 'wbw-qq-slug' ), 'max' => 400, 'rows' => 2 ),
				),
			),
			self::AREA    => array(
				'one'    => __( 'Delivery area', 'wbw-qq-slug' ),
				'many'   => __( 'Delivery areas', 'wbw-qq-slug' ),
				'title'  => array( 'name' ),
				'csv'    => 'both',
				'intro'  => __( 'With areas, you deliver only there, and each area has its own fee and smallest order. Without any area, the fee and the smallest order of the settings count everywhere.', 'wbw-qq-slug' ),
				'fields' => array(
					'name'    => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true, 'max' => 80 ),
					'codes'   => array( 'type' => 'area', 'label' => __( 'Postcodes', 'wbw-qq-slug' ), 'max' => 5000, 'rows' => 3, 'column' => true, 'help' => __( 'With commas between them. 1011* means every postcode that starts with 1011, and 10115-10119 all between. Not needed when guests choose the area from a list.', 'wbw-qq-slug' ) ),
					'fee'     => array( 'type' => 'money', 'label' => __( 'Delivery fee', 'wbw-qq-slug' ), 'default' => '0', 'column' => true ),
					'min'     => array( 'type' => 'money', 'label' => __( 'Smallest order', 'wbw-qq-slug' ), 'column' => true ),
					'free'    => array( 'type' => 'money', 'label' => __( 'No fee from', 'wbw-qq-slug' ), 'help' => __( 'Orders of this amount and more are delivered without a fee. Empty: never.', 'wbw-qq-slug' ) ),
					'minutes' => array( 'type' => 'whole', 'label' => __( 'Extra time', 'wbw-qq-slug' ), 'unit' => __( 'minutes', 'wbw-qq-slug' ), 'max' => 600, 'help' => __( 'For areas that are far away.', 'wbw-qq-slug' ) ),
				),
			),
		);
		return $types;
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		$days  = array( 1 => __( 'Monday', 'wbw-qq-slug' ), 2 => __( 'Tuesday', 'wbw-qq-slug' ), 3 => __( 'Wednesday', 'wbw-qq-slug' ), 4 => __( 'Thursday', 'wbw-qq-slug' ), 5 => __( 'Friday', 'wbw-qq-slug' ), 6 => __( 'Saturday', 'wbw-qq-slug' ), 7 => __( 'Sunday', 'wbw-qq-slug' ) );
		$hours = array();
		foreach ( $days as $n => $day ) {
			$hours[ 'day_' . $n ] = array( 'type' => 'text', 'label' => $day, 'default' => '11:30-14:30, 17:00-22:00', 'max' => 100, 'resolve' => array( __CLASS__, 'clean_hours' ) );
		}
		$hours['day_1']['help'] = __( 'The first and the last time for food to be ready, for example 17:00-22:00, or 11:30-14:30, 17:00-22:00 with a break, or 18:00-02:00 past midnight. Empty: no orders on this day.', 'wbw-qq-slug' );
		$minutes = __( 'minutes', 'wbw-qq-slug' );
		$mail    = WBWQQ_Kit::mail_fields( __( 'Thank you for your order! This page shows how far it is.', 'wbw-qq-slug' ) );
		$mail['keep_months']['label'] = __( 'Delete orders after (months)', 'wbw-qq-slug' );
		$mail['hourly']['label']      = __( 'Orders per visitor per hour', 'wbw-qq-slug' );
		$mail['consent']['default']   = __( 'I agree that this website stores my details for my order.', 'wbw-qq-slug' );
		$mail['notify']['label']      = __( 'Send new orders to', 'wbw-qq-slug' );
		$mail['send_copy']['text']    = __( 'E-mail the guest when the order has arrived', 'wbw-qq-slug' );
		$mail['whatsapp']['help']     = __( 'With country code, for example +1 555 0100. Shows a WhatsApp link by the order. Leave empty for none.', 'wbw-qq-slug' );
		return array(
			'orders' => array(
				'label'  => __( 'Orders', 'wbw-qq-slug' ),
				'fields' => array(
					'title'        => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Order food', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'kinds'        => array( 'type' => 'checks', 'label' => __( 'Guests can choose', 'wbw-qq-slug' ), 'default' => array( 'pickup', 'delivery' ), 'options' => self::kinds() ),
					'auto'         => array( 'type' => 'check', 'label' => __( 'Accept', 'wbw-qq-slug' ), 'text' => __( 'Accept new orders automatically', 'wbw-qq-slug' ), 'default' => 0 ),
					'pay_pickup'   => array( 'type' => 'lines', 'label' => __( 'Ways to pay at pickup', 'wbw-qq-slug' ), 'default' => __( 'Cash', 'wbw-qq-slug' ) . "\n" . __( 'Card', 'wbw-qq-slug' ), 'max' => 500, 'help' => __( 'One on each line.', 'wbw-qq-slug' ) ),
					'pay_delivery' => array( 'type' => 'lines', 'label' => __( 'Ways to pay at the door', 'wbw-qq-slug' ), 'default' => __( 'Cash', 'wbw-qq-slug' ) . "\n" . __( 'Card', 'wbw-qq-slug' ), 'max' => 500, 'help' => __( 'One on each line.', 'wbw-qq-slug' ) ),
					'pickup_off'   => array( 'type' => 'number', 'label' => __( 'Discount for pickup', 'wbw-qq-slug' ), 'unit' => '%', 'default' => '0', 'max' => 90 ),
					'pickup_min'   => array( 'type' => 'money', 'label' => __( 'Smallest order for pickup', 'wbw-qq-slug' ), 'default' => '0' ),
					'pickup_place' => array( 'type' => 'area', 'label' => __( 'Where guests pick up', 'wbw-qq-slug' ), 'default' => '', 'max' => 300, 'help' => __( 'Your address, shown on the page of the order.', 'wbw-qq-slug' ) ),
					'call'         => array( 'type' => 'tel', 'label' => __( 'Your phone number', 'wbw-qq-slug' ), 'default' => '', 'class' => 'regular-text', 'help' => __( 'For questions about an order.', 'wbw-qq-slug' ) ),
					'need_email'   => array( 'type' => 'check', 'label' => __( 'E-mail address', 'wbw-qq-slug' ), 'text' => __( 'Guests must type their e-mail address', 'wbw-qq-slug' ), 'default' => 0 ),
					'self'         => array( 'type' => 'check', 'label' => __( 'Cancel', 'wbw-qq-slug' ), 'text' => __( 'Guests can cancel an order until you accept it', 'wbw-qq-slug' ), 'default' => 1 ),
					'button'       => array( 'type' => 'text', 'label' => __( 'Text of the order button', 'wbw-qq-slug' ), 'default' => __( 'Place order', 'wbw-qq-slug' ), 'max' => 60, 'blank' => true ),
					'note'         => array( 'type' => 'area', 'label' => __( 'Note under the menu', 'wbw-qq-slug' ), 'default' => __( 'Do you have an allergy? Please call us before you order. Small traces are possible.', 'wbw-qq-slug' ), 'help' => __( 'For example about allergies or tax. Leave empty to hide it.', 'wbw-qq-slug' ) ),
				),
			),
			'hours'  => array(
				'label'  => __( 'Times', 'wbw-qq-slug' ),
				'fields' => $hours + array(
					'closed'  => array( 'type' => 'lines', 'label' => __( 'Holidays and closed dates', 'wbw-qq-slug' ), 'default' => '', 'rows' => 4, 'max' => 10000, 'help' => __( 'One on each line: 2027-05-01, or 2027-07-10 to 2027-07-24, or 12-25 for every year.', 'wbw-qq-slug' ) ),
					'prep'    => array( 'type' => 'whole', 'label' => __( 'Ready for pickup after', 'wbw-qq-slug' ), 'unit' => $minutes, 'default' => 20, 'max' => 2880 ),
					'bring'   => array( 'type' => 'whole', 'label' => __( 'Delivered after', 'wbw-qq-slug' ), 'unit' => $minutes, 'default' => 45, 'max' => 2880 ),
					'asap'    => array( 'type' => 'check', 'label' => __( 'As soon as possible', 'wbw-qq-slug' ), 'text' => __( 'Guests can order “as soon as possible” while you are open', 'wbw-qq-slug' ), 'default' => 1 ),
					'ahead'   => array( 'type' => 'whole', 'label' => __( 'Orders for later', 'wbw-qq-slug' ), 'unit' => __( 'days ahead', 'wbw-qq-slug' ), 'default' => 3, 'max' => 60, 'help' => __( '0: only for today.', 'wbw-qq-slug' ) ),
					'step'    => array( 'type' => 'choice', 'label' => __( 'A time every', 'wbw-qq-slug' ), 'default' => '15', 'options' => array( '10' => '10 min', '15' => '15 min', '20' => '20 min', '30' => '30 min', '60' => '60 min' ) ),
					'most'    => array( 'type' => 'whole', 'label' => __( 'Most orders for one time', 'wbw-qq-slug' ), 'default' => 0, 'max' => 1000, 'help' => __( 'Keeps the kitchen from getting too many orders at once. 0: no limit.', 'wbw-qq-slug' ) ),
				),
			),
			'bring'  => array(
				'label'  => __( 'Delivery', 'wbw-qq-slug' ),
				'intro'  => __( 'Add your areas under Food Orders → Delivery areas. The fee and the amounts below count only while you have no areas.', 'wbw-qq-slug' ),
				'fields' => array(
					'find'      => array( 'type' => 'choice', 'label' => __( 'Guests find their area with', 'wbw-qq-slug' ), 'default' => 'code', 'options' => array( 'code' => __( 'Their postcode', 'wbw-qq-slug' ), 'list' => __( 'A list of your areas', 'wbw-qq-slug' ) ) ),
					'city_ask'  => array( 'type' => 'check', 'label' => __( 'Town', 'wbw-qq-slug' ), 'text' => __( 'Ask for the town', 'wbw-qq-slug' ), 'default' => 1 ),
					'fee'       => array( 'type' => 'money', 'label' => __( 'Delivery fee', 'wbw-qq-slug' ), 'default' => '0' ),
					'min'       => array( 'type' => 'money', 'label' => __( 'Smallest order', 'wbw-qq-slug' ), 'default' => '0' ),
					'free'      => array( 'type' => 'money', 'label' => __( 'No fee from', 'wbw-qq-slug' ), 'default' => '', 'help' => __( 'Empty: never.', 'wbw-qq-slug' ) ),
				),
			),
			'look'   => array(
				'label'  => __( 'Menu', 'wbw-qq-slug' ),
				'fields' => array(
					'columns' => array( 'type' => 'choice', 'label' => __( 'Dishes next to each other', 'wbw-qq-slug' ), 'default' => '1', 'options' => array( '1' => '1', '2' => '2' ) ),
					'photos'  => array( 'type' => 'check', 'label' => __( 'Photos', 'wbw-qq-slug' ), 'text' => __( 'Show the photos of the dishes', 'wbw-qq-slug' ), 'default' => 1 ),
					'contain' => array( 'type' => 'check', 'label' => __( 'Allergens', 'wbw-qq-slug' ), 'text' => __( 'Show the allergens under each dish', 'wbw-qq-slug' ), 'default' => 1 ),
				) + WBWQQ_Kit::currency_fields( '2' ),
			),
			'mail'   => array(
				'label'  => __( 'E-mail and privacy', 'wbw-qq-slug' ),
				'fields' => array_slice( $mail, 0, 2, true ) + array(
					'tell' => array( 'type' => 'check', 'label' => __( 'News for guests', 'wbw-qq-slug' ), 'text' => __( 'E-mail guests when their order is accepted, ready, rejected or cancelled', 'wbw-qq-slug' ), 'default' => 1 ),
				) + $mail,
			),
		);
	}

	public static function check_settings( $out, $now ) {
		if ( empty( $out['kinds'] ) ) {
			$out['kinds'] = $now['kinds'] ? $now['kinds'] : array( 'pickup' );
		}
		if ( '' === $out['button'] ) {
			$out['button'] = __( 'Place order', 'wbw-qq-slug' );
		}
		$bad = array();
		foreach ( array_filter( explode( "\n", (string) $out['closed'] ) ) as $line ) {
			if ( null === self::period( $line ) ) {
				$bad[] = $line;
			}
		}
		if ( $bad && function_exists( 'add_settings_error' ) ) {
			/* translators: %s: lines of text */
			add_settings_error( WBWQQ_Kit::OPTION, 'wbwqq_closed', sprintf( __( 'These closed dates cannot be read and are not used: %s', 'wbw-qq-slug' ), implode( '; ', array_slice( $bad, 0, 5 ) ) ) );
		}
		return $out;
	}

	public static function js_text() {
		return array(
			'add'      => __( 'Add', 'wbw-qq-slug' ),
			/* translators: {price} is replaced by an amount */
			'addfor'   => __( 'Add for {price}', 'wbw-qq-slug' ),
			/* translators: {name} is replaced by the name of a dish */
			'added'    => __( '{name} is in your basket.', 'wbw-qq-slug' ),
			'removed'  => __( '{name} was taken out.', 'wbw-qq-slug' ),
			'gone'     => __( 'Some dishes in your basket have changed or are sold out, so they were taken out: {name}', 'wbw-qq-slug' ),
			'choose'   => __( 'Please choose: {name}', 'wbw-qq-slug' ),
			'less'     => __( 'One less: {name}', 'wbw-qq-slug' ),
			'more'     => __( 'One more: {name}', 'wbw-qq-slug' ),
			'empty'    => __( 'Your basket is empty. Add a dish from the menu.', 'wbw-qq-slug' ),
			'dishes'   => __( 'Dishes', 'wbw-qq-slug' ),
			'discount' => __( 'Pickup discount', 'wbw-qq-slug' ),
			'fee'      => __( 'Delivery', 'wbw-qq-slug' ),
			'nofee'    => __( 'free', 'wbw-qq-slug' ),
			'total'    => __( 'Total', 'wbw-qq-slug' ),
			'one'      => __( '1 dish', 'wbw-qq-slug' ),
			'many'     => __( '{n} dishes', 'wbw-qq-slug' ),
			'min'      => __( 'The smallest order is {price}. {more} are missing.', 'wbw-qq-slug' ),
			'nofree'   => __( 'Order for {more} more and delivery is free.', 'wbw-qq-slug' ),
			'noarea'   => __( 'We do not deliver to this postcode.', 'wbw-qq-slug' ),
			'where'    => __( 'The delivery fee depends on your address.', 'wbw-qq-slug' ),
			'asap'     => __( 'As soon as possible', 'wbw-qq-slug' ),
			'about'    => __( 'about {time}', 'wbw-qq-slug' ),
			'none'     => __( 'No times are free', 'wbw-qq-slug' ),
			'day'      => __( 'Day', 'wbw-qq-slug' ),
		);
	}

	/* ------------------------------------------------------------ dishes */

	/** Lines such as "Small: 8.50" as pairs of name and price; the price is null when there is none. */
	public static function priced( $text ) {
		$out = array();
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $text ) ), 'strlen' ) as $line ) {
			$at    = strrpos( $line, ':' );
			$n     = false === $at ? null : WBWQQ_Kit::number( ltrim( trim( substr( $line, $at + 1 ) ), '+' ) );
			$n     = null !== $n && $n >= 0 ? round( $n, 2 ) : null;
			$name  = rtrim( null === $n ? $line : substr( $line, 0, $at ), ': ' );
			$out[] = array( '' === $name ? $line : $name, $n );
		}
		return $out;
	}

	/** Lines such as "Side: Fries / Salad +1.50" as name and a list of pairs. */
	public static function groups( $text ) {
		$out = array();
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $text ) ), 'strlen' ) as $line ) {
			$at = strpos( $line, ':' );
			if ( ! $at ) {
				continue;
			}
			$list = array();
			foreach ( preg_split( '~\s*/\s*~u', substr( $line, $at + 1 ), -1, PREG_SPLIT_NO_EMPTY ) as $part ) {
				$n    = preg_match( '/^(.*\S)\s*\+\s*([^+]+)$/uD', trim( $part ), $m ) ? WBWQQ_Kit::number( $m[2] ) : null;
				$name = null === $n ? trim( $part ) : $m[1];
				if ( '' !== $name ) {
					$list[] = array( $name, null === $n ? 0 : round( max( 0, $n ), 2 ) );
				}
			}
			if ( count( $list ) > 1 ) {
				$out[] = array( trim( substr( $line, 0, $at ) ), $list );
			}
		}
		return $out;
	}

	private static function sold( $id ) {
		$s = WBWQQ_Records::get( $id, 'status' );
		return 'sold' === $s || ( 'today' === $s && WBWQQ_Kit::today() === get_post_meta( $id, '_wbwqq_sold_on', true ) );
	}

	/** The dashboard shows a dish as available again after the day on which it was sold out. */
	public static function new_day( $screen ) {
		if ( self::DISH !== $screen->post_type ) {
			return;
		}
		foreach ( get_posts( array( 'post_type' => self::DISH, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_wbwqq_status', 'meta_value' => 'today' ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( ! self::sold( $id ) ) {
				WBWQQ_Records::set( $id, 'status', 'available' );
			}
		}
	}

	/** Everything that can be ordered about a dish, or null. */
	public static function dish( $id ) {
		if ( self::DISH !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || 'hidden' === WBWQQ_Records::get( $id, 'status' ) ) {
			return null;
		}
		$sizes  = array_values(
			array_filter(
				self::priced( WBWQQ_Records::get( $id, 'sizes' ) ),
				static function ( $s ) {
					return null !== $s[1];
				}
			)
		);
		$price  = WBWQQ_Records::get( $id, 'price' );
		$extras = array();
		foreach ( self::priced( WBWQQ_Records::get( $id, 'extras' ) ) as $e ) {
			$extras[] = array( $e[0], (float) $e[1] );
		}
		if ( ! $sizes && '' === $price ) {
			return null;
		}
		return array(
			'id'     => (int) $id,
			'name'   => (string) WBWQQ_Records::get( $id, 'name' ),
			'price'  => $sizes ? 0 : (float) $price,
			'sizes'  => $sizes,
			'groups' => self::groups( WBWQQ_Records::get( $id, 'groups' ) ),
			'extras' => $extras,
			'sold'   => self::sold( $id ),
		);
	}

	/** Entries in the order that the owner chose. */
	private static function in_order( $type ) {
		$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => 1000, 'orderby' => 'title', 'order' => 'ASC' ) );
		$place = array();
		foreach ( $posts as $i => $p ) {
			$n               = WBWQQ_Records::get( $p->ID, 'position' );
			$place[ $p->ID ] = array( '' === $n ? PHP_INT_MAX : (int) $n, $i );
		}
		uasort(
			$place,
			static function ( $a, $b ) {
				return $a[0] === $b[0] ? $a[1] - $b[1] : ( $a[0] < $b[0] ? -1 : 1 );
			}
		);
		return array_keys( $place );
	}

	/** Section id => list of dishes. $only: names of sections, or none for all. */
	private static function tree( $only = array() ) {
		$by = array();
		foreach ( self::in_order( self::DISH ) as $id ) {
			$d = self::dish( $id );
			if ( $d ) {
				$by[ (int) WBWQQ_Records::get( $id, 'section' ) ][] = $d;
			}
		}
		$only = array_filter( array_map( 'mb_strtolower', array_map( 'trim', $only ) ), 'strlen' );
		$out  = array();
		foreach ( self::in_order( self::SECTION ) as $s ) {
			if ( ! empty( $by[ $s ] ) && ( ! $only || in_array( mb_strtolower( (string) WBWQQ_Records::get( $s, 'name' ) ), $only, true ) ) ) {
				$out[ $s ] = $by[ $s ];
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------ prices: always from the website, never from the browser */

	private static function pick( $list, $name ) {
		foreach ( $list as $pair ) {
			if ( is_string( $name ) && $pair[0] === $name ) {
				return $pair;
			}
		}
		return null;
	}

	/** The basket from the form: list of array( id, size, groups, extras, qty, note ). */
	private static function basket( $raw ) {
		$out  = array();
		$list = isset( $raw['basket'] ) && is_string( $raw['basket'] ) && '' !== $raw['basket'] ? json_decode( $raw['basket'], true ) : null;
		if ( ! is_array( $list ) ) {
			// Without JavaScript every dish has its own fields.
			$list = array();
			foreach ( isset( $raw['d'] ) && is_array( $raw['d'] ) ? $raw['d'] : array() as $id => $d ) {
				if ( is_array( $d ) && ! empty( $d['qty'] ) ) {
					$list[] = array( 'id' => $id ) + $d;
				}
			}
		}
		foreach ( array_slice( $list, 0, self::MAX_LINES + 1 ) as $l ) {
			if ( ! is_array( $l ) ) {
				continue;
			}
			$l     = $l + array( 'id' => 0, 'size' => '', 'groups' => array(), 'extras' => array(), 'qty' => 0, 'note' => '' );
			$qty   = is_scalar( $l['qty'] ) ? (int) $l['qty'] : 0;
			$out[] = array(
				'id'     => is_scalar( $l['id'] ) ? (int) $l['id'] : 0,
				'size'   => is_scalar( $l['size'] ) ? (string) $l['size'] : '',
				'groups' => is_array( $l['groups'] ) ? array_map( 'strval', array_filter( $l['groups'], 'is_scalar' ) ) : array(),
				'extras' => is_array( $l['extras'] ) ? array_values( array_unique( array_map( 'strval', array_filter( $l['extras'], 'is_scalar' ) ) ) ) : array(),
				'qty'    => $qty,
				'note'   => is_scalar( $l['note'] ) ? mb_substr( sanitize_text_field( (string) $l['note'] ), 0, 120 ) : '',
			);
		}
		return $out;
	}

	/** Adds the prices. Returns array( lines, subtotal ) or what is wrong. */
	public static function price( $basket ) {
		$fail = static function ( $text ) {
			return new WP_Error( 'wbwqq', $text, array( 'basket' => $text ) );
		};
		if ( ! $basket ) {
			return $fail( __( 'Your basket is empty. Choose a dish first.', 'wbw-qq-slug' ) );
		}
		if ( count( $basket ) > self::MAX_LINES ) {
			return $fail( __( 'This order is very long. Please call us.', 'wbw-qq-slug' ) );
		}
		$lines = array();
		$sum   = 0;
		foreach ( $basket as $l ) {
			$d = self::dish( $l['id'] );
			if ( ! $d ) {
				return $fail( __( 'A dish in your basket is not on the menu any more. Reload the page.', 'wbw-qq-slug' ) );
			}
			if ( $d['sold'] ) {
				/* translators: %s: name of a dish */
				return $fail( sprintf( __( '%s is sold out. Please take it out of your basket.', 'wbw-qq-slug' ), $d['name'] ) );
			}
			if ( $l['qty'] < 1 || $l['qty'] > self::MAX_QTY ) {
				/* translators: 1: name of a dish, 2: a number */
				return $fail( sprintf( __( '%1$s: choose a number from 1 to %2$s.', 'wbw-qq-slug' ), $d['name'], self::MAX_QTY ) );
			}
			$unit = $d['price'];
			$with = array();
			if ( $d['sizes'] ) {
				$s = self::pick( $d['sizes'], $l['size'] );
				if ( ! $s ) {
					/* translators: %s: name of a dish */
					return $fail( sprintf( __( '%s: please choose a size.', 'wbw-qq-slug' ), $d['name'] ) );
				}
				$unit   = $s[1];
				$with[] = $s[0];
			}
			foreach ( $d['groups'] as $i => $g ) {
				$o = self::pick( $g[1], isset( $l['groups'][ $i ] ) ? $l['groups'][ $i ] : null );
				if ( ! $o ) {
					/* translators: 1: name of a dish, 2: name of a choice */
					return $fail( sprintf( __( '%1$s: please choose %2$s.', 'wbw-qq-slug' ), $d['name'], $g[0] ) );
				}
				$unit  += $o[1];
				$with[] = $g[0] . ': ' . $o[0];
			}
			foreach ( $l['extras'] as $name ) {
				$e = self::pick( $d['extras'], $name );
				if ( ! $e ) {
					/* translators: 1: name of a dish, 2: name of an extra */
					return $fail( sprintf( __( '%1$s: “%2$s” is not available any more. Reload the page.', 'wbw-qq-slug' ), $d['name'], $name ) );
				}
				$unit  += $e[1];
				$with[] = '+ ' . $e[0];
			}
			$line    = round( $unit * $l['qty'], 2 );
			$sum    += $line;
			$lines[] = array( 'qty' => $l['qty'], 'name' => $d['name'], 'with' => $with, 'note' => $l['note'], 'sum' => $line );
		}
		return array( $lines, self::round( $sum ) );
	}

	private static function round( $n ) {
		return round( $n, (int) WBWQQ_Kit::opt( 'decimals' ) );
	}

	/** Lines as text, for e-mails, the dashboard and the ticket. */
	private static function text( $lines ) {
		$out = '';
		foreach ( $lines as $l ) {
			$out .= $l['qty'] . ' × ' . $l['name'] . ( $l['with'] ? ' (' . implode( ', ', $l['with'] ) . ')' : '' ) . ' – ' . WBWQQ_Kit::money( $l['sum'] ) . "\n" . ( '' !== $l['note'] ? '   “' . $l['note'] . "”\n" : '' );
		}
		return rtrim( $out );
	}

	/** Discount, fee and total. $area: from area(), for delivery. */
	private static function totals( $kind, $sum, $area = null ) {
		$off = 'pickup' === $kind ? self::round( $sum * (float) WBWQQ_Kit::opt( 'pickup_off' ) / 100 ) : 0;
		$fee = 0;
		$min = (float) WBWQQ_Kit::opt( 'pickup_min' );
		if ( 'delivery' === $kind && $area ) {
			$min = $area['min'];
			$fee = $area['free'] > 0 && $sum >= $area['free'] ? 0 : self::round( $area['fee'] );
		}
		return array( 'discount' => $off, 'fee' => $fee, 'total' => self::round( $sum - $off + $fee ), 'min' => $min );
	}

	/* ------------------------------------------------------------ delivery areas */

	private static function code( $v ) {
		return preg_replace( '/[\s\-.]+/u', '', mb_strtoupper( (string) $v ) );
	}

	/** List of areas for the calculation; empty when there are none. */
	private static function areas() {
		$out = array();
		foreach ( get_posts( array( 'post_type' => self::AREA, 'post_status' => 'publish', 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$v     = WBWQQ_Records::all( $p->ID );
			$codes = array();
			foreach ( preg_split( '/[,;\n]+/', (string) $v['codes'], -1, PREG_SPLIT_NO_EMPTY ) as $c ) {
				$range = array_map( array( __CLASS__, 'code' ), preg_split( '/\s*(?:-|–)\s*/u', trim( $c ) ) );
				if ( 2 === count( $range ) && ctype_digit( $range[0] ) && ctype_digit( $range[1] ) && strlen( $range[0] ) === strlen( $range[1] ) && $range[0] <= $range[1] ) {
					$codes[] = $range;
				} elseif ( '' !== self::code( $c ) && '*' !== self::code( $c ) ) {
					$codes[] = self::code( $c );
				}
			}
			$out[] = array( 'name' => $v['name'], 'codes' => $codes, 'fee' => (float) $v['fee'], 'min' => (float) $v['min'], 'free' => (float) $v['free'], 'minutes' => (int) $v['minutes'] );
		}
		return $out;
	}

	private static function by_list() {
		return 'list' === WBWQQ_Kit::opt( 'find' ) && self::areas();
	}

	/** The area of a postcode or a name; null when it is not delivered there. */
	public static function area( $code, $name = '' ) {
		$areas = self::areas();
		if ( ! $areas ) {
			return array( 'name' => '', 'fee' => (float) WBWQQ_Kit::opt( 'fee' ), 'min' => (float) WBWQQ_Kit::opt( 'min' ), 'free' => (float) WBWQQ_Kit::opt( 'free' ), 'minutes' => 0 );
		}
		$code = self::code( $code );
		foreach ( $areas as $a ) {
			if ( self::by_list() ) {
				if ( $a['name'] === $name ) {
					return $a;
				}
				continue;
			}
			foreach ( $a['codes'] as $c ) {
				if ( '' !== $code && ( is_array( $c ) ? ctype_digit( $code ) && strlen( $code ) === strlen( $c[0] ) && $code >= $c[0] && $code <= $c[1] : ( '*' === substr( $c, -1 ) ? 0 === strpos( $code, substr( $c, 0, -1 ) ) : $code === $c ) ) ) {
					return $a;
				}
			}
		}
		return null;
	}

	/* ------------------------------------------------------------ times */

	/** "11.30-14, 18-2" becomes "11:30-14:00, 18:00-02:00". Only the last part may go past midnight. */
	public static function clean_hours( $v ) {
		$out   = array();
		$last  = -1;
		$parts = explode( ',', $v );
		foreach ( $parts as $i => $part ) {
			if ( ! preg_match( '/^\s*(\d{1,2})(?:[:.](\d{2}))?\s*(?:-|–|—|to)\s*(\d{1,2})(?:[:.](\d{2}))?\s*$/uD', $part, $m ) ) {
				return new WP_Error( 'wbwqq', __( 'Write hours like 17:00-22:00.', 'wbw-qq-slug' ) );
			}
			$a    = (int) $m[1] * 60 + (int) $m[2];
			$b    = (int) $m[3] * 60 + ( isset( $m[4] ) ? (int) $m[4] : 0 );
			$over = $b <= $a && count( $parts ) - 1 === $i;
			if ( $a > 1439 || $b > 1440 || $a < $last || ( $b <= $a && ! $over ) || (int) $m[2] > 59 || ( isset( $m[4] ) && (int) $m[4] > 59 ) || ( $over && $i && $b > self::minutes( $out[0] ) ) ) {
				return new WP_Error( 'wbwqq', __( 'The hours must follow each other, like 11:30-14:30, 17:00-22:00.', 'wbw-qq-slug' ) );
			}
			$last  = $b;
			$out[] = self::clock( $a ) . '-' . self::clock( $b );
		}
		return implode( ', ', $out );
	}

	private static function minutes( $time ) {
		return (int) substr( $time, 0, 2 ) * 60 + (int) substr( $time, 3, 2 );
	}

	private static function clock( $m ) {
		return sprintf( '%02d:%02d', intdiv( $m, 60 ), $m % 60 );
	}

	private static function shift( $date, $days ) {
		return gmdate( 'Y-m-d', strtotime( $date . ' 12:00:00 UTC' ) + $days * DAY_IN_SECONDS );
	}

	private static function stamp( $date, $minutes ) {
		return ( new DateTimeImmutable( $date . ' ' . self::clock( $minutes ), wp_timezone() ) )->getTimestamp();
	}

	/** One line of closed dates as array( from, to ), or null. Yearly dates have no year. */
	private static function period( $line ) {
		$line = trim( strtok( $line, '|' ) );
		if ( preg_match( '/^(\d{2})-(\d{2})$/D', $line, $m ) && checkdate( (int) $m[1], (int) $m[2], 2024 ) ) {
			return array( $line, $line );
		}
		if ( ! preg_match( '/^(\d{4}-\d{2}-\d{2})(?:\s*(?:-|–|—|to|\.\.)\s*(\d{4}-\d{2}-\d{2}))?$/uD', $line, $m ) ) {
			return null;
		}
		$to = isset( $m[2] ) ? $m[2] : $m[1];
		return WBWQQ_Kit::date( $m[1] ) && WBWQQ_Kit::date( $to ) && $to >= $m[1] ? array( $m[1], $to ) : null;
	}

	private static function closed( $date ) {
		foreach ( array_filter( explode( "\n", (string) WBWQQ_Kit::opt( 'closed' ) ) ) as $line ) {
			$p = self::period( $line );
			if ( $p && ( 5 === strlen( $p[0] ) ? substr( $date, 5 ) === $p[0] : ( $date >= $p[0] && $date <= $p[1] ) ) ) {
				return true;
			}
		}
		return false;
	}

	/** Hours of a date in minutes, with the part after midnight that belongs to the evening before. */
	private static function windows( $date ) {
		$out = array();
		foreach ( array( -1, 0 ) as $back ) {
			$day = self::shift( $date, $back );
			if ( self::closed( $day ) ) {
				continue;
			}
			foreach ( array_filter( explode( ', ', (string) WBWQQ_Kit::opt( 'day_' . gmdate( 'N', strtotime( $day . ' 12:00:00 UTC' ) ) ) ) ) as $part ) {
				$a    = self::minutes( $part );
				$b    = self::minutes( substr( $part, 6 ) );
				$over = $b <= $a;
				if ( $back ) {
					if ( $over ) {
						$out[] = array( 0, $b );
					}
				} else {
					$out[] = array( $a, $over ? 1439 : min( 1439, $b ) );
				}
			}
		}
		return $out;
	}

	/** What the owner set on the order board: pause, longer time, last number, page with the form. */
	private static function board( $key = '', $value = null ) {
		$all = get_option( 'wbwqq_store' );
		$all = is_array( $all ) ? $all : array();
		if ( null !== $value ) {
			$all[ $key ] = $value;
			update_option( 'wbwqq_store', $all, false );
		}
		return isset( $all[ $key ] ) ? $all[ $key ] : 0;
	}

	private static function paused() {
		return (int) self::board( 'pause' ) > time();
	}

	/** Minutes that the owner added for a busy evening. They end with the day. */
	private static function longer() {
		$x = self::board( 'longer' );
		return is_array( $x ) && WBWQQ_Kit::today() === $x[1] ? (int) $x[0] : 0;
	}

	/** Orders for each time: "date bucket" => number. */
	private static function load( $from, $to, $skip = 0 ) {
		$out  = array();
		$step = (int) WBWQQ_Kit::opt( 'step' );
		foreach ( get_posts( array( 'post_type' => self::ORDER, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_wbwqq_date', 'value' => array( $from, $to ), 'compare' => 'BETWEEN' ) ) ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( $id !== $skip && in_array( WBWQQ_Records::get( $id, 'status' ), array( 'new', 'accepted', 'ready', 'done' ), true ) ) {
				$key         = WBWQQ_Records::get( $id, 'date' ) . ' ' . intdiv( self::minutes( (string) WBWQQ_Records::get( $id, 'time' ) ), $step );
				$out[ $key ] = isset( $out[ $key ] ) ? $out[ $key ] + 1 : 1;
			}
		}
		return $out;
	}

	/**
	 * Times that can be chosen.
	 *
	 * @return array asap: array( date, time ) or null; days: date => list of times; open: true while orders are taken now.
	 */
	public static function times( $kind, $more = 0, $now = 0 ) {
		$now   = $now ? $now : time();
		$step  = max( 5, (int) WBWQQ_Kit::opt( 'step' ) );
		$lead  = MINUTE_IN_SECONDS * ( (int) WBWQQ_Kit::opt( 'delivery' === $kind ? 'bring' : 'prep' ) + $more + self::longer() );
		$pause = max( $now, (int) self::board( 'pause' ) );
		$first = $pause + $lead;
		$today = wp_date( 'Y-m-d', $now );
		$last  = self::shift( $today, (int) WBWQQ_Kit::opt( 'ahead' ) );
		$most  = (int) WBWQQ_Kit::opt( 'most' );
		$load  = $most ? self::load( $today, self::shift( $last, 1 ) ) : array();
		$room  = static function ( $date, $m ) use ( $load, $most, $step ) {
			$key = $date . ' ' . intdiv( $m, $step );
			return ! $most || ! isset( $load[ $key ] ) || $load[ $key ] < $most;
		};
		$out   = array( 'asap' => null, 'days' => array(), 'open' => false );
		for ( $i = 0, $date = $today; $date <= $last && $i < 90; $i++, $date = self::shift( $today, $i ) ) {
			$list = array();
			foreach ( self::windows( $date ) as $w ) {
				if ( 0 === $i && $now >= self::stamp( $date, $w[0] ) && $now <= self::stamp( $date, $w[1] ) ) {
					$out['open'] = $pause <= $now;
				}
				for ( $t = $w[0]; $t <= $w[1]; $t += $step ) {
					if ( self::stamp( $date, $t ) >= $first && $room( $date, $t ) ) {
						$list[ self::clock( $t ) ] = self::clock( $t );
					}
				}
			}
			if ( $list ) {
				ksort( $list );
				$out['days'][ $date ] = array_values( $list );
			}
		}
		if ( $out['open'] && WBWQQ_Kit::opt( 'asap' ) ) {
			$at = (int) ceil( $first / 300 ) * 300;
			for ( $n = 0; $n < 400; $n++, $at += 300 ) {
				$date = wp_date( 'Y-m-d', $at );
				$m    = self::minutes( wp_date( 'H:i', $at ) );
				if ( $date > self::shift( $today, 1 ) ) {
					break;
				}
				foreach ( self::windows( $date ) as $w ) {
					if ( $m >= $w[0] && $m <= $w[1] && $room( $date, $m ) ) {
						$out['asap'] = array( $date, self::clock( $m ) );
						break 2;
					}
				}
			}
			// "As soon as possible" means now, not after a long break.
			if ( $out['asap'] && self::stamp( $out['asap'][0], self::minutes( $out['asap'][1] ) ) - $first > 2 * HOUR_IN_SECONDS ) {
				$out['asap'] = null;
			}
		}
		return $out;
	}

	private static function day_name( $date ) {
		$n = WBWQQ_Kit::days_to( $date );
		return 0 === $n ? __( 'Today', 'wbw-qq-slug' ) : ( 1 === $n ? __( 'Tomorrow', 'wbw-qq-slug' ) : WBWQQ_Kit::day( $date, 'l, ' . get_option( 'date_format' ) ) );
	}

	/** "Today, 18:30" */
	private static function when( $date, $time ) {
		return $date && $time ? self::day_name( $date ) . ', ' . WBWQQ_Kit::hour( $time ) : '';
	}

	/** Times for the page. Shows nothing about other orders. */
	public static function ajax_times() {
		nocache_headers();
		$kind = 'delivery' === WBWQQ_Kit::get( 'kind' ) ? 'delivery' : 'pickup';
		$area = 'delivery' === $kind ? self::area( WBWQQ_Kit::get( 'postcode' ), WBWQQ_Kit::get( 'area' ) ) : null;
		$t    = self::times( $kind, $area ? $area['minutes'] : 0 );
		$days = array();
		foreach ( $t['days'] as $date => $list ) {
			$times = array();
			foreach ( $list as $time ) {
				$times[] = array( $date . ' ' . $time, WBWQQ_Kit::hour( $time ) );
			}
			$days[] = array( self::day_name( $date ), $times );
		}
		$sold = array();
		foreach ( self::in_order( self::DISH ) as $id ) {
			if ( self::sold( $id ) ) {
				$sold[] = $id;
			}
		}
		wp_send_json( array( 'ok' => true, 'asap' => $t['asap'] ? WBWQQ_Kit::hour( $t['asap'][1] ) : '', 'days' => $days, 'now' => self::now_text(), 'tone' => $t['open'] ? 'good' : 'plain', 'sold' => $sold ) );
	}

	/** One line about the kitchen: open, paused or closed. */
	private static function now_text() {
		$kinds = self::offered();
		$t     = self::times( $kinds[0] );
		if ( self::paused() ) {
			return __( 'We take no orders for now, because the kitchen is very busy.', 'wbw-qq-slug' ) . ( $t['days'] ? ' ' . __( 'You can order for later.', 'wbw-qq-slug' ) : '' );
		}
		if ( $t['open'] ) {
			$say = array();
			foreach ( $kinds as $kind ) {
				/* translators: 1: Pickup or Delivery, 2: number of minutes */
				$say[] = sprintf( __( '%1$s in about %2$s min', 'wbw-qq-slug' ), self::kinds()[ $kind ], number_format_i18n( (int) WBWQQ_Kit::opt( 'delivery' === $kind ? 'bring' : 'prep' ) + self::longer() ) );
			}
			return __( 'Open now.', 'wbw-qq-slug' ) . ' ' . implode( ' · ', $say );
		}
		if ( ! $t['days'] ) {
			return __( 'We are closed and take no orders at the moment.', 'wbw-qq-slug' );
		}
		$date = key( $t['days'] );
		/* translators: %s: day and time */
		return sprintf( __( 'Closed now. You can order for later, from %s.', 'wbw-qq-slug' ), self::when( $date, $t['days'][ $date ][0] ) );
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_food_ordering' => array(
				'title'    => __( 'WBW Food Ordering', 'wbw-qq-slug' ),
				'about'    => __( 'Your menu with a basket and the order form.', 'wbw-qq-slug' ),
				'icon'     => 'cart',
				'words'    => array( 'food', 'restaurant', 'order', 'delivery', 'pickup' ),
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_food_ordering kind="pickup" title="Order and collect"]', '[wbw_food_ordering section="Pizza, Drinks" columns="2"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'kind'    => array( __( 'Only pickup or only delivery', 'wbw-qq-slug' ), '', self::kinds() ),
					'section' => array( __( 'Only these sections', 'wbw-qq-slug' ), __( 'For example: Pizza, Drinks', 'wbw-qq-slug' ) ),
					'columns' => array( __( 'Dishes next to each other', 'wbw-qq-slug' ), '', array( '1' => '1', '2' => '2' ) ),
				),
			),
		);
	}

	/** Pickup, delivery or both, as the owner chose. */
	private static function offered( $only = '' ) {
		$all  = array_values( array_intersect( array_keys( self::kinds() ), (array) WBWQQ_Kit::opt( 'kinds' ) ) );
		$all  = $all ? $all : array( 'pickup' );
		return in_array( $only, $all, true ) ? array( $only ) : $all;
	}

	private static function ways( $kind ) {
		$list = array_values( array_filter( array_map( 'trim', explode( "\n", (string) WBWQQ_Kit::opt( 'pay_' . $kind ) ) ), 'strlen' ) );
		return $list ? $list : array( __( 'Cash', 'wbw-qq-slug' ) );
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', array_filter( (array) $atts, 'is_scalar' ) );
		$a    = array_map( 'trim', $atts ) + array_fill_keys( array( 'title', 'kind', 'section', 'columns' ), '' );
		$n    = ++self::$count;
		if ( 1 === $n && ! is_admin() ) {
			self::remember();
			$own = self::own_page();
			if ( '' !== $own ) {
				return $own;
			}
		}
		$tree  = self::tree( explode( ',', $a['section'] ) );
		$title = WBWQQ_Kit::title( $a['title'], WBWQQ_Kit::opt( 'title' ) );
		$kinds = self::offered( $a['kind'] );
		$cols  = in_array( $a['columns'], array( '1', '2' ), true ) ? $a['columns'] : WBWQQ_Kit::opt( 'columns' );
		$dec   = (int) WBWQQ_Kit::opt( 'decimals' );
		$areas = self::areas();
		$data  = array(
			'dec'    => $dec,
			'off'    => (float) WBWQQ_Kit::opt( 'pickup_off' ),
			'min'    => (float) WBWQQ_Kit::opt( 'pickup_min' ),
			'areas'  => $areas,
			'list'   => (bool) self::by_list(),
			'usual'  => $areas ? null : self::area( '' ),
			'ways'   => array( 'pickup' => self::ways( 'pickup' ), 'delivery' => self::ways( 'delivery' ) ),
			'max'    => self::MAX_QTY,
			'store'  => 'wbwqq:' . get_current_blog_id(),
		);
		$out   = WBWQQ_Kit::open( 'wbwqq-order', $tree ? array( 'order' => $data ) : array() ) . $title;
		if ( ! $tree ) {
			return $out . '<p class="wbwqq-none">' . esc_html__( 'There is nothing to order yet.', 'wbw-qq-slug' ) . '</p>' . WBWQQ_Kit::hint( __( 'Add a section and a dish with a price under Food Orders, or check the section names of this block.', 'wbw-qq-slug' ) ) . WBWQQ_Kit::close();
		}
		$ids = array();
		foreach ( $tree as $list ) {
			$ids = array_merge( $ids, wp_list_pluck( $list, 'id' ) );
		}
		update_meta_cache( 'post', array_filter( array_map( 'get_post_thumbnail_id', $ids ) ) );

		$back  = WBWQQ_Forms::back( 'order' );
		$typed = $back ? $back['values'] : array();
		$wrong = $back ? $back['wrong'] : array();
		$level = $title ? 3 : 2;
		$t     = self::times( $kinds[0] );
		$out  .= '<p class="wbwqq-now' . ( $t['open'] ? ' is-open' : '' ) . '" data-now>' . esc_html( self::now_text() ) . '</p>';

		$before  = '<div class="wbwqq-shop"><div class="wbwqq-food">' . self::nav( $n, $tree );
		foreach ( $tree as $s => $list ) {
			$before .= self::section( $n, $s, $list, $level, $cols, $typed );
		}
		$note    = WBWQQ_Kit::opt( 'note' );
		$before .= ( '' !== $note ? '<p class="wbwqq-note">' . nl2br( esc_html( $note ) ) . '</p>' : '' ) . '</div>';
		$before .= '<aside class="wbwqq-basket" id="wbwqq-b' . $n . '" data-field="basket" aria-label="' . esc_attr__( 'Your basket', 'wbw-qq-slug' ) . '" tabindex="-1"><h' . $level . '>' . esc_html__( 'Your basket', 'wbw-qq-slug' ) . '</h' . $level . '><div data-basket><p>' . esc_html__( 'Type how many you want next to each dish. Then fill in the form below. You see the total before the order is sent.', 'wbw-qq-slug' ) . '</p></div><p class="wbwqq-err"' . ( isset( $wrong['basket'] ) ? '' : ' hidden' ) . '>' . esc_html( isset( $wrong['basket'] ) ? $wrong['basket'] : '' ) . '</p><a class="wbwqq-btn" data-go hidden href="#wbwqq-c' . $n . '">' . esc_html__( 'Go to checkout', 'wbw-qq-slug' ) . '</a></aside>';
		$before .= '<p class="wbwqq-float" data-float hidden><a class="wbwqq-btn" href="#wbwqq-b' . $n . '"><span data-count></span><span>' . esc_html__( 'View basket', 'wbw-qq-slug' ) . '</span><span data-sum></span></a></p></div>';
		$before .= '<h' . $level . ' class="wbwqq-check" id="wbwqq-c' . $n . '" tabindex="-1">' . esc_html__( 'Checkout', 'wbw-qq-slug' ) . '</h' . $level . '>';
		$before .= self::kind_choice( $kinds, isset( $typed['kind'] ) ? $typed['kind'] : $kinds[0], isset( $wrong['kind'] ) ? $wrong['kind'] : '' );
		$before .= self::when_choice( $t, isset( $typed['when'] ) ? $typed['when'] : '', isset( $wrong['when'] ) ? $wrong['when'] : '' );

		// Without JavaScript the total is shown first and the order is sent with the second click.
		$seen = '';
		if ( $back && ! $back['ok'] ) {
			$sum  = self::bill( $typed );
			$seen = is_wp_error( $sum ) ? '' : (string) $sum['total'];
		}
		$out .= WBWQQ_Forms::render(
			'order',
			array(),
			array( 'basket' => '', 'seen' => $seen ),
			array(
				'before' => $before,
				'after'  => '<div class="wbwqq-last" data-last></div>',
				'more'   => WBWQQ_Kit::whatsapp( __( 'Hello, I have a question about my order.', 'wbw-qq-slug' ) ),
			)
		);
		return $out . WBWQQ_Kit::close();
	}

	private static function nav( $n, $tree ) {
		if ( count( $tree ) < 2 ) {
			return '';
		}
		$out = '<nav class="wbwqq-nav" aria-label="' . esc_attr__( 'Sections', 'wbw-qq-slug' ) . '"><ul role="list">';
		foreach ( array_keys( $tree ) as $s ) {
			$out .= '<li><a href="#wbwqq-s' . $n . '-' . $s . '">' . esc_html( WBWQQ_Records::get( $s, 'name' ) ) . '</a></li>';
		}
		return $out . '</ul></nav>';
	}

	private static function section( $n, $s, $list, $level, $cols, $typed ) {
		$about = (string) WBWQQ_Records::get( $s, 'about' );
		$out   = '<section class="wbwqq-section" id="wbwqq-s' . $n . '-' . $s . '"><h' . $level . '>' . esc_html( WBWQQ_Records::get( $s, 'name' ) ) . '</h' . $level . '>' . ( '' !== $about ? '<p>' . nl2br( esc_html( $about ) ) . '</p>' : '' ) . '<ul class="wbwqq-dishes is-' . (int) $cols . '" role="list">';
		foreach ( $list as $d ) {
			$out .= self::card( $n, $d, $level + 1, isset( $typed['d'][ $d['id'] ] ) && is_array( $typed['d'][ $d['id'] ] ) ? $typed['d'][ $d['id'] ] : array() );
		}
		return $out . '</ul></section>';
	}

	private static function plus( $price ) {
		return $price > 0 ? ' <b>+' . esc_html( WBWQQ_Kit::money( $price ) ) . '</b>' : '';
	}

	/** One dish with its choices. The same fields work without JavaScript. */
	private static function card( $n, $d, $level, $typed ) {
		$id    = $d['id'];
		$about = (string) WBWQQ_Records::get( $id, 'about' );
		$thumb = WBWQQ_Kit::opt( 'photos' ) ? (int) get_post_thumbnail_id( $id ) : 0;
		$name  = 'wbwqq[d][' . $id . ']';
		$dom   = 'wbwqq-d' . $n . '-' . $id;
		$marks = '';
		foreach ( array_intersect_key( self::diets(), array_flip( array_filter( (array) WBWQQ_Records::get( $id, 'diet' ) ) ) ) as $label ) {
			$marks .= '<li>' . esc_html( $label ) . '</li>';
		}
		$has   = WBWQQ_Kit::opt( 'contain' ) && WBWQQ_Records::get( $id, 'allergens' ) ? WBWQQ_Records::show( $id, 'allergens' ) : '';
		$from  = $d['sizes'] ? min( wp_list_pluck( $d['sizes'], 1 ) ) : $d['price'];
		/* translators: %s: lowest price */
		$cost  = $d['sizes'] && count( $d['sizes'] ) > 1 ? sprintf( __( 'from %s', 'wbw-qq-slug' ), WBWQQ_Kit::money( $from ) ) : WBWQQ_Kit::money( $from );
		$out   = '<li class="wbwqq-dish' . ( $d['sold'] ? ' is-sold' : '' ) . '" data-dish="' . esc_attr( wp_json_encode( $d ) ) . '">';
		$out  .= '<div class="wbwqq-top-d">' . ( $thumb ? '<div class="wbwqq-pic">' . wp_get_attachment_image( $thumb, 'medium', false, array( 'alt' => '', 'sizes' => '110px' ) ) . '</div>' : '' ) . '<div class="wbwqq-what"><h' . $level . '>' . esc_html( $d['name'] ) . '</h' . $level . '>';
		$out  .= '' !== $about ? '<p class="wbwqq-about">' . nl2br( esc_html( $about ) ) . '</p>' : '';
		$out  .= $marks ? '<ul class="wbwqq-marks" role="list">' . $marks . '</ul>' : '';
		/* translators: %s: list of allergens */
		$out  .= '' !== $has ? '<p class="wbwqq-contains">' . esc_html( sprintf( __( 'Contains: %s', 'wbw-qq-slug' ), $has ) ) . '</p>' : '';
		$out  .= '<p class="wbwqq-cost"><b>' . esc_html( $cost ) . '</b> <span data-sold' . ( $d['sold'] ? '' : ' hidden' ) . '>' . WBWQQ_Kit::badge( __( 'Sold out', 'wbw-qq-slug' ), 'plain' ) . '</span></p></div></div>';
		if ( $d['sold'] ) {
			return $out . '</li>';
		}
		$qty = '<span class="wbwqq-qty"><label for="' . $dom . '-q">' . esc_html__( 'Number', 'wbw-qq-slug' ) . '<span class="wbwqq-sr"> – ' . esc_html( $d['name'] ) . '</span></label><input type="text" inputmode="numeric" id="' . $dom . '-q" name="' . $name . '[qty]" value="' . esc_attr( isset( $typed['qty'] ) && is_scalar( $typed['qty'] ) ? $typed['qty'] : '' ) . '" maxlength="2" autocomplete="off" data-qty></span><button type="button" class="wbwqq-btn" data-add hidden></button>';
		if ( ! $d['sizes'] && ! $d['groups'] && ! $d['extras'] ) {
			return $out . '<div class="wbwqq-buy">' . $qty . '</div></li>';
		}
		$radio = static function ( $legend, $list, $field, $now, $size, $attr ) use ( $name ) {
			$out = '<fieldset><legend>' . esc_html( $legend ) . '</legend><div class="wbwqq-chips">';
			foreach ( $list as $i => $o ) {
				$out .= '<label class="wbwqq-chip"><input type="radio" name="' . esc_attr( $name . $field ) . '" value="' . esc_attr( $o[0] ) . '" ' . $attr . checked( '' !== $now ? $now === $o[0] : 0 === $i, true, false ) . '> <span>' . esc_html( $o[0] ) . ( $size ? ' <b>' . esc_html( WBWQQ_Kit::money( $o[1] ) ) . '</b>' : self::plus( $o[1] ) ) . '</span></label>';
			}
			return $out . '</div></fieldset>';
		};
		$in    = $d['sizes'] ? $radio( __( 'Size', 'wbw-qq-slug' ), $d['sizes'], '[size]', isset( $typed['size'] ) ? (string) $typed['size'] : '', true, 'data-size' ) : '';
		foreach ( $d['groups'] as $i => $g ) {
			$in .= $radio( $g[0], $g[1], '[groups][' . $i . ']', isset( $typed['groups'][ $i ] ) ? (string) $typed['groups'][ $i ] : '', false, 'data-group="' . $i . '"' );
		}
		if ( $d['extras'] ) {
			$in .= '<fieldset><legend>' . esc_html__( 'Extras', 'wbw-qq-slug' ) . '</legend><div class="wbwqq-chips">';
			foreach ( $d['extras'] as $e ) {
				$in .= '<label class="wbwqq-chip"><input type="checkbox" name="' . esc_attr( $name ) . '[extras][]" value="' . esc_attr( $e[0] ) . '" data-extra' . checked( isset( $typed['extras'] ) && in_array( $e[0], (array) $typed['extras'], true ), true, false ) . '> <span>' . esc_html( $e[0] ) . self::plus( $e[1] ) . '</span></label>';
			}
			$in .= '</div></fieldset>';
		}
		$in .= '<p class="wbwqq-wish"><label for="' . $dom . '-n">' . esc_html__( 'Wish for this dish (optional)', 'wbw-qq-slug' ) . '</label><input type="text" id="' . $dom . '-n" name="' . $name . '[note]" maxlength="120" autocomplete="off" value="' . esc_attr( isset( $typed['note'] ) && is_scalar( $typed['note'] ) ? $typed['note'] : '' ) . '" data-note></p>';
		return $out . '<details class="wbwqq-buy"' . ( empty( $typed['qty'] ) ? '' : ' open' ) . '><summary>' . esc_html__( 'Choose', 'wbw-qq-slug' ) . '<span class="wbwqq-sr"> – ' . esc_html( $d['name'] ) . '</span></summary><div class="wbwqq-pick-d">' . $in . '<div class="wbwqq-buy">' . $qty . '</div></div></details></li>';
	}

	private static function kind_choice( $kinds, $now, $wrong ) {
		if ( 1 === count( $kinds ) ) {
			return '<input type="hidden" name="wbwqq[kind]" value="' . esc_attr( $kinds[0] ) . '" data-kind>';
		}
		$off  = (float) WBWQQ_Kit::opt( 'pickup_off' );
		$out  = '<div class="wbwqq-f" data-field="kind"><fieldset><legend>' . esc_html__( 'How do you want it?', 'wbw-qq-slug' ) . '</legend><div class="wbwqq-chips is-big">';
		foreach ( $kinds as $k ) {
			$out .= '<label class="wbwqq-chip"><input type="radio" name="wbwqq[kind]" value="' . esc_attr( $k ) . '" data-kind' . checked( $now, $k, false ) . '> <span>' . esc_html( self::kinds()[ $k ] ) . ( 'pickup' === $k && $off > 0 ? ' <b>−' . esc_html( WBWQQ_Kit::show( array( 'type' => 'number' ), WBWQQ_Kit::opt( 'pickup_off' ) ) ) . ' %</b>' : '' ) . '</span></label>';
		}
		return $out . '</div></fieldset><p class="wbwqq-err"' . ( $wrong ? '' : ' hidden' ) . '>' . esc_html( $wrong ) . '</p></div>';
	}

	private static function when_choice( $t, $now, $wrong ) {
		$id  = 'wbwqq-w' . self::$count;
		$out = '<div class="wbwqq-f wbwqq-when" data-field="when"><label for="' . $id . '">' . esc_html__( 'When?', 'wbw-qq-slug' ) . '</label><div class="wbwqq-two-s" data-when><select id="' . $id . '" name="wbwqq[when]">';
		if ( $t['asap'] ) {
			/* translators: %s: time */
			$out .= '<option value="asap">' . esc_html( __( 'As soon as possible', 'wbw-qq-slug' ) . ' (' . sprintf( __( 'about %s', 'wbw-qq-slug' ), WBWQQ_Kit::hour( $t['asap'][1] ) ) . ')' ) . '</option>';
		}
		foreach ( $t['days'] as $date => $list ) {
			$out .= '<optgroup label="' . esc_attr( self::day_name( $date ) ) . '">';
			foreach ( $list as $time ) {
				$out .= '<option value="' . esc_attr( $date . ' ' . $time ) . '"' . selected( $now, $date . ' ' . $time, false ) . '>' . esc_html( self::when( $date, $time ) ) . '</option>';
			}
			$out .= '</optgroup>';
		}
		if ( ! $t['asap'] && ! $t['days'] ) {
			$out .= '<option value="">' . esc_html__( 'No times are free', 'wbw-qq-slug' ) . '</option>';
		}
		return $out . '</select></div><p class="wbwqq-err"' . ( $wrong ? '' : ' hidden' ) . '>' . esc_html( $wrong ) . '</p></div>';
	}

	/* ------------------------------------------------------------ sending an order */

	public static function forms() {
		$codes = array();
		foreach ( self::by_list() ? self::areas() : array() as $a ) {
			$codes[ $a['name'] ] = $a['name'];
		}
		$both   = count( self::offered() ) > 1 ? __( 'Only for delivery.', 'wbw-qq-slug' ) : '';
		$fields = array(
			'name'     => array( 'type' => 'text', 'label' => __( 'Your name', 'wbw-qq-slug' ), 'required' => true, 'max' => 100, 'auto' => 'name' ),
			'phone'    => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'required' => true ),
			'email'    => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ), 'required' => (bool) WBWQQ_Kit::opt( 'need_email' ), 'help' => WBWQQ_Kit::opt( 'need_email' ) ? '' : __( 'Optional. For news about your order.', 'wbw-qq-slug' ) ),
			'address'  => array( 'type' => 'text', 'label' => __( 'Street and house number', 'wbw-qq-slug' ), 'max' => 200, 'auto' => 'street-address', 'help' => $both ),
			'postcode' => array( 'type' => 'text', 'label' => __( 'Postcode', 'wbw-qq-slug' ), 'max' => 20, 'auto' => 'postal-code', 'help' => $both ),
			'area'     => array( 'type' => 'choice', 'label' => __( 'Area', 'wbw-qq-slug' ), 'options' => $codes, 'help' => $both ),
			'city'     => array( 'type' => 'text', 'label' => __( 'Town', 'wbw-qq-slug' ), 'max' => 100, 'auto' => 'address-level2', 'help' => $both ),
			'pay'      => array( 'type' => 'choice', 'label' => __( 'You pay on the spot with', 'wbw-qq-slug' ), 'required' => true, 'empty' => false, 'options' => array() ),
			'message'  => array( 'type' => 'area', 'label' => __( 'Anything else? (optional)', 'wbw-qq-slug' ), 'rows' => 2, 'max' => 500, 'help' => __( 'For example the floor or the name on the bell.', 'wbw-qq-slug' ) ),
		);
		foreach ( self::offered() as $kind ) {
			foreach ( self::ways( $kind ) as $w ) {
				$fields['pay']['options'][ $w ] = $w;
			}
		}
		if ( $codes ) {
			unset( $fields['postcode'] );
		} else {
			unset( $fields['area'] );
		}
		if ( ! WBWQQ_Kit::opt( 'city_ask' ) ) {
			unset( $fields['city'] );
		}
		if ( ! in_array( 'delivery', self::offered(), true ) ) {
			unset( $fields['address'], $fields['postcode'], $fields['area'], $fields['city'] );
			$fields['message']['help'] = '';
		}
		return array(
			'order'  => array( 'button' => WBWQQ_Kit::opt( 'button' ), 'fields' => $fields, 'prepare' => array( __CLASS__, 'prepare' ), 'check' => array( __CLASS__, 'check' ), 'call' => array( __CLASS__, 'order' ) ),
			'cancel' => array( 'button' => __( 'Cancel order', 'wbw-qq-slug' ), 'fields' => array(), 'consent' => false, 'call' => array( __CLASS__, 'cancel' ) ),
		);
	}

	private static function wanted_kind( $raw ) {
		$k = isset( $raw['kind'] ) && is_string( $raw['kind'] ) ? $raw['kind'] : '';
		return in_array( $k, self::offered(), true ) ? $k : '';
	}

	/** The address is needed only for delivery. */
	public static function prepare( $fields, $raw ) {
		$kind = self::wanted_kind( $raw );
		if ( '' === $kind ) {
			$text = __( 'Choose pickup or delivery.', 'wbw-qq-slug' );
			return new WP_Error( 'wbwqq', $text, array( 'kind' => $text ) );
		}
		foreach ( array( 'address', 'postcode', 'area', 'city' ) as $key ) {
			if ( 'pickup' === $kind ) {
				unset( $fields[ $key ] );
			} elseif ( isset( $fields[ $key ] ) ) {
				$fields[ $key ]['required'] = 'postcode' !== $key || self::areas();
			}
		}
		$fields['pay']['options'] = array_combine( self::ways( $kind ), self::ways( $kind ) );
		return $fields;
	}

	/** Dishes, area and amounts of what was typed, or what is wrong. */
	private static function bill( $raw ) {
		$kind = self::wanted_kind( $raw );
		$bill = self::price( self::basket( $raw ) );
		if ( is_wp_error( $bill ) ) {
			return $bill;
		}
		$area = null;
		if ( 'delivery' === $kind ) {
			$word = static function ( $key ) use ( $raw ) {
				return isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? $raw[ $key ] : '';
			};
			$area = self::area( $word( 'postcode' ), $word( 'area' ) );
			if ( ! $area ) {
				$text = __( 'We do not deliver to this address. You can call us or choose pickup.', 'wbw-qq-slug' );
				return new WP_Error( 'wbwqq', $text, array( self::by_list() ? 'area' : 'postcode' => $text ) );
			}
		}
		return array( 'lines' => $bill[0], 'subtotal' => $bill[1], 'area' => $area, 'kind' => $kind ) + self::totals( $kind, $bill[1], $area );
	}

	public static function check( $v, $raw ) {
		$bill = self::bill( $raw );
		if ( is_wp_error( $bill ) ) {
			return $bill->get_error_data();
		}
		if ( $bill['subtotal'] < $bill['min'] ) {
			/* translators: %s: amount */
			return array( 'basket' => sprintf( __( 'The smallest order is %s. Please add something.', 'wbw-qq-slug' ), WBWQQ_Kit::money( $bill['min'] ) ) );
		}
		return array();
	}

	/** A chosen time that is still free: array( date, time, asap ), or a WP_Error. */
	private static function take( $kind, $more, $when ) {
		$t = self::times( $kind, $more );
		if ( 'asap' === $when && $t['asap'] ) {
			return array( $t['asap'][0], $t['asap'][1], 1 );
		}
		if ( is_string( $when ) && preg_match( '/^(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2})$/D', $when, $m ) && isset( $t['days'][ $m[1] ] ) && in_array( $m[2], $t['days'][ $m[1] ], true ) ) {
			return array( $m[1], $m[2], 0 );
		}
		if ( ! $t['days'] ) {
			$text = __( 'We take no orders at the moment. Please call us.', 'wbw-qq-slug' );
		} else {
			$date = key( $t['days'] );
			/* translators: %s: day and time */
			$text = sprintf( __( 'This time is not possible any more. The next one is %s. Please choose again.', 'wbw-qq-slug' ), self::when( $date, $t['days'][ $date ][0] ) );
		}
		return new WP_Error( 'wbwqq', $text, array( 'when' => $text ) );
	}

	/** Stores a new order. */
	public static function order( $v, $raw ) {
		$bill = self::bill( $raw );
		if ( is_wp_error( $bill ) ) {
			return $bill;
		}
		$seen = isset( $raw['seen'] ) && is_string( $raw['seen'] ) && is_numeric( $raw['seen'] ) ? (float) $raw['seen'] : null;
		$when = isset( $raw['when'] ) ? $raw['when'] : '';
		if ( null === $seen || abs( $seen - $bill['total'] ) > 0.001 ) {
			$time = self::take( $bill['kind'], $bill['area'] ? $bill['area']['minutes'] : 0, $when );
			if ( is_wp_error( $time ) ) {
				return $time;
			}
			$text = null === $seen ? __( 'Please check your order. Nothing has been sent yet.', 'wbw-qq-slug' ) : __( 'The prices have changed since you opened this page. Please check your order.', 'wbw-qq-slug' );
			/* translators: %s: text of the button */
			return new WP_Error( 'wbwqq', $text . "\n\n" . self::text( $bill['lines'] ) . "\n" . rtrim( WBWQQ_Kit::lines( self::amounts( $bill ) ) ) . "\n\n" . ( null === $seen ? sprintf( __( 'If everything is right, press “%s” again at the end of the form.', 'wbw-qq-slug' ), WBWQQ_Kit::opt( 'button' ) ) : __( 'Reload the page to see the new prices.', 'wbw-qq-slug' ) ) );
		}
		$lock = WBWQQ_Kit::lock( 'order' );
		if ( ! $lock ) {
			return new WP_Error( 'wbwqq', __( 'Many people are ordering right now. Please send it again.', 'wbw-qq-slug' ) );
		}
		$time = self::take( $bill['kind'], $bill['area'] ? $bill['area']['minutes'] : 0, $when );
		if ( is_wp_error( $time ) ) {
			WBWQQ_Kit::unlock( $lock );
			return $time;
		}
		$money = static function ( $n ) {
			return $n > 0 ? (string) $n : '';
		};
		$id = WBWQQ_Records::add(
			self::ORDER,
			array(
				'number'   => self::next_number(),
				'status'   => WBWQQ_Kit::opt( 'auto' ) ? 'accepted' : 'new',
				'kind'     => $bill['kind'],
				'date'     => $time[0],
				'time'     => $time[1],
				'asap'     => $time[2],
				'items'    => self::text( $bill['lines'] ),
				'subtotal' => (string) $bill['subtotal'],
				'discount' => $money( $bill['discount'] ),
				'fee'      => $money( $bill['fee'] ),
				'total'    => (string) $bill['total'],
				'area'     => $bill['area'] ? $bill['area']['name'] : '',
			) + $v
		);
		WBWQQ_Kit::unlock( $lock );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwqq', __( 'Your order could not be saved. Please call us.', 'wbw-qq-slug' ) );
		}
		update_post_meta( $id, '_wbwqq_basket', wp_slash( wp_json_encode( self::basket( $raw ) ) ) );
		$page = isset( $_POST['wbwqq_page'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['wbwqq_page'] ) ), '' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WBWQQ_Forms checked the nonce.
		if ( $page ) {
			update_post_meta( $id, '_wbwqq_home', remove_query_arg( array( 'wbwqq_back', 'wbwqq_order' ), $page ) );
		}
		WBWQQ_Kit::mail( WBWQQ_Kit::team(), __( 'New order', 'wbw-qq-slug' ) . ' ' . WBWQQ_Kit::name( $id ) . ' – {site}', self::mail_text( $id ) . "\n" . __( 'Order board:', 'wbw-qq-slug' ) . ' ' . self::board_url() . "\n", array(), (string) WBWQQ_Records::get( $id, 'email' ) );
		if ( WBWQQ_Kit::opt( 'send_copy' ) ) {
			self::tell( $id, WBWQQ_Records::get( $id, 'status' ), true );
		}
		return array( 'message' => WBWQQ_Kit::opt( 'thanks' ), 'url' => add_query_arg( 'wbwqq_sent', 1, self::link( $id ) ) );
	}

	private static function next_number() {
		$n = max( 100, (int) self::board( 'number' ) ) + 1;
		self::board( 'number', $n );
		return '#' . $n;
	}

	/** Label => amount, for the total. */
	private static function amounts( $v ) {
		// An order from the phone can have only a total.
		if ( '' === (string) $v['subtotal'] ) {
			return array( __( 'Total', 'wbw-qq-slug' ) => WBWQQ_Kit::money( (float) $v['total'] ) );
		}
		$out = array( __( 'Dishes', 'wbw-qq-slug' ) => WBWQQ_Kit::money( (float) $v['subtotal'] ) );
		if ( (float) $v['discount'] > 0 ) {
			$out[ __( 'Discount', 'wbw-qq-slug' ) ] = WBWQQ_Kit::money( -1 * (float) $v['discount'] );
		}
		if ( 'delivery' === $v['kind'] ) {
			$out[ __( 'Delivery', 'wbw-qq-slug' ) ] = (float) $v['fee'] > 0 ? WBWQQ_Kit::money( (float) $v['fee'] ) : __( 'free', 'wbw-qq-slug' );
		}
		$out[ __( 'Total', 'wbw-qq-slug' ) ] = WBWQQ_Kit::money( (float) $v['total'] );
		return $out;
	}

	private static function address( $v ) {
		return implode( ', ', array_filter( array( $v['address'], trim( $v['postcode'] . ' ' . $v['city'] ) ), 'strlen' ) );
	}

	private static function mail_text( $id ) {
		$v     = WBWQQ_Records::all( $id );
		$kinds = self::kinds();
		return WBWQQ_Kit::lines(
			array(
				__( 'Order', 'wbw-qq-slug' ) => $v['number'],
				$kinds[ $v['kind'] ]         => ( $v['asap'] ? __( 'as soon as possible, about', 'wbw-qq-slug' ) . ' ' : '' ) . WBWQQ_Kit::day( $v['date'] ) . ', ' . WBWQQ_Kit::hour( $v['time'] ),
			)
		) . "\n" . $v['items'] . "\n\n" . WBWQQ_Kit::lines(
			( '' === $v['total'] ? array() : self::amounts( $v ) ) + array(
				__( 'You pay on the spot with', 'wbw-qq-slug' ) => $v['pay'],
			)
		) . "\n" . WBWQQ_Kit::lines(
			array(
				__( 'Name', 'wbw-qq-slug' )          => $v['name'],
				__( 'Phone', 'wbw-qq-slug' )         => $v['phone'],
				__( 'Address', 'wbw-qq-slug' )       => 'delivery' === $v['kind'] ? self::address( $v ) : '',
				__( 'Delivery area', 'wbw-qq-slug' ) => 'delivery' === $v['kind'] ? $v['area'] : '',
				__( 'Message', 'wbw-qq-slug' )       => $v['message'],
			)
		);
	}

	/** Tells the guest. Returns what the dashboard says about it. */
	public static function tell( $id, $what, $always = false ) {
		$v    = WBWQQ_Records::all( $id );
		$home = 'delivery' === $v['kind'];
		$text = array(
			'new'       => array( __( 'We received your order', 'wbw-qq-slug' ), __( 'Thank you for your order. We will look at it in a moment. The page of your order shows when we accept it.', 'wbw-qq-slug' ) ),
			'accepted'  => array( __( 'We are making your order', 'wbw-qq-slug' ), __( 'We accepted your order and are making it for you.', 'wbw-qq-slug' ) ),
			'ready'     => $home ? array( __( 'Your order is on the way', 'wbw-qq-slug' ), __( 'Your order is on the way to you.', 'wbw-qq-slug' ) ) : array( __( 'Your order is ready', 'wbw-qq-slug' ), __( 'Your order is ready. You can pick it up now.', 'wbw-qq-slug' ) ),
			'rejected'  => array( __( 'About your order', 'wbw-qq-slug' ), __( 'We are sorry, we cannot make your order.', 'wbw-qq-slug' ) ),
			'cancelled' => array( __( 'Your order is cancelled', 'wbw-qq-slug' ), __( 'Your order is cancelled.', 'wbw-qq-slug' ) ),
		);
		if ( ! isset( $text[ $what ] ) || ! $v['email'] || ( ! $always && ! WBWQQ_Kit::opt( 'tell' ) ) ) {
			return '';
		}
		/* translators: %s: name of the guest */
		$body  = sprintf( __( 'Hello %s,', 'wbw-qq-slug' ), $v['name'] ) . "\n\n" . $text[ $what ][1] . "\n\n" . ( '' !== $v['extra'] ? $v['extra'] . "\n\n" : '' ) . self::mail_text( $id );
		$place = trim( (string) WBWQQ_Kit::opt( 'pickup_place' ) );
		$body .= WBWQQ_Kit::lines( array( __( 'Pick it up here', 'wbw-qq-slug' ) => $home ? '' : $place, __( 'Questions? Call us', 'wbw-qq-slug' ) => WBWQQ_Kit::opt( 'call' ) ) );
		$body .= "\n" . __( 'The page of your order:', 'wbw-qq-slug' ) . "\n" . self::link( $id ) . "\n\n{site}\n{url}\n";
		if ( ! WBWQQ_Kit::mail( $v['email'], $text[ $what ][0] . ' (' . $v['number'] . ') – {site}', $body, array(), WBWQQ_Kit::team()[0] ) ) {
			return __( 'Saved, but this website could not send the e-mail to the guest.', 'wbw-qq-slug' );
		}
		/* translators: %s: e-mail address */
		return sprintf( __( 'The guest was told by e-mail: %s', 'wbw-qq-slug' ), $v['email'] );
	}

	/* ------------------------------------------------------------ the guest's own page */

	private static function secret( $id ) {
		$key = (string) get_post_meta( $id, '_wbwqq_secret', true );
		if ( '' === $key ) {
			$key = wp_generate_password( 32, false );
			update_post_meta( $id, '_wbwqq_secret', $key );
		}
		return $key;
	}

	/** The address where a guest sees the order. Nobody can guess it. */
	public static function link( $id ) {
		$home = (string) get_post_meta( $id, '_wbwqq_home', true );
		if ( '' === $home ) {
			$page = (int) self::board( 'page' );
			$home = $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : home_url( '/' );
		}
		return add_query_arg( 'wbwqq_order', self::secret( $id ), $home );
	}

	/** Remembers a page with the form, for orders that are typed in the dashboard. */
	private static function remember() {
		$id = is_singular() ? (int) get_queried_object_id() : 0;
		if ( $id && 'publish' === get_post_status( $id ) && 'publish' !== get_post_status( (int) self::board( 'page' ) ) ) {
			self::board( 'page', $id );
		}
	}

	public static function by_key( $key ) {
		if ( ! is_string( $key ) || ! preg_match( '/^[A-Za-z0-9]{32}$/D', $key ) ) {
			return 0;
		}
		$ids = get_posts( array( 'post_type' => self::ORDER, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wbwqq_secret', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return $ids && hash_equals( (string) get_post_meta( $ids[0], '_wbwqq_secret', true ), $key ) ? $ids[0] : 0;
	}

	public static function private_page() {
		if ( '' !== WBWQQ_Kit::get( 'wbwqq_order' ) ) {
			nocache_headers();
			header( 'Referrer-Policy: no-referrer' );
		}
	}

	/** One order is private, so search engines leave out that address. The page itself is not affected. */
	public static function robots( $robots ) {
		if ( '' !== WBWQQ_Kit::get( 'wbwqq_order' ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	private static function own_page() {
		$key = WBWQQ_Kit::get( 'wbwqq_order' );
		if ( '' === $key ) {
			return '';
		}
		$id   = self::by_key( $key );
		$home = WBWQQ_Kit::address();
		if ( ! $id ) {
			return WBWQQ_Kit::open() . '<p class="wbwqq-say is-bad">' . esc_html__( 'This order does not exist any more.', 'wbw-qq-slug' ) . '</p><p><a href="' . esc_url( $home ) . '">' . esc_html__( 'Make a new order', 'wbw-qq-slug' ) . '</a></p>' . WBWQQ_Kit::close();
		}
		$out  = WBWQQ_Kit::open( 'wbwqq-own', array( 'own' => $key, 'store' => 'wbwqq:' . get_current_blog_id(), 'sent' => '' !== WBWQQ_Kit::get( 'wbwqq_sent' ) ? 1 : 0, 'home' => $home ) );
		$out .= '<h2 class="wbwqq-title">' . esc_html__( 'Your order', 'wbw-qq-slug' ) . ' ' . esc_html( WBWQQ_Records::get( $id, 'number' ) ) . '</h2>';
		if ( '' !== WBWQQ_Kit::get( 'wbwqq_sent' ) && '' !== (string) WBWQQ_Kit::opt( 'thanks' ) ) {
			$out .= '<p class="wbwqq-say is-good wbwqq-noprint">' . nl2br( esc_html( WBWQQ_Kit::opt( 'thanks' ) ) ) . '</p>';
		}
		$again = (string) get_post_meta( $id, '_wbwqq_basket', true );
		$out  .= '<div data-look="' . esc_attr( self::mark( $id ) ) . '" aria-live="polite">' . self::sheet( $id ) . '</div>';
		$out  .= '<p class="wbwqq-acts">' . WBWQQ_Kit::print_button( __( 'Print order', 'wbw-qq-slug' ) ) . ( $again ? '<button type="button" class="wbwqq-btn is-quiet" data-again="' . esc_attr( $again ) . '" hidden>' . esc_html__( 'Order this again', 'wbw-qq-slug' ) . '</button>' : '' ) . WBWQQ_Kit::whatsapp( __( 'Hello, I have a question about my order', 'wbw-qq-slug' ) . ' ' . WBWQQ_Records::get( $id, 'number' ) ) . '<a href="' . esc_url( $home ) . '">' . esc_html__( 'Back to the menu', 'wbw-qq-slug' ) . '</a></p>';
		return $out . WBWQQ_Kit::close();
	}

	/** Changes whenever the guest must see something new. */
	private static function mark( $id ) {
		return md5( wp_json_encode( array_intersect_key( WBWQQ_Records::all( $id ), array_flip( array( 'status', 'date', 'time', 'extra', 'items', 'total' ) ) ) ) );
	}

	private static function may_cancel( $id ) {
		return WBWQQ_Kit::opt( 'self' ) && 'new' === WBWQQ_Records::get( $id, 'status' );
	}

	/** The state, the time and the bill. */
	private static function sheet( $id ) {
		$v    = WBWQQ_Records::all( $id );
		$home = 'delivery' === $v['kind'];
		$s    = $v['status'];
		$out  = '<div class="wbwqq-sheet">';
		if ( in_array( $s, array( 'rejected', 'cancelled' ), true ) ) {
			$out .= '<p class="wbwqq-say is-bad"><strong>' . esc_html( 'rejected' === $s ? __( 'We are sorry, we cannot make this order.', 'wbw-qq-slug' ) : __( 'This order is cancelled.', 'wbw-qq-slug' ) ) . '</strong></p>';
		} else {
			$steps = array(
				'new'      => array( __( 'Sent', 'wbw-qq-slug' ), __( 'We will look at your order in a moment.', 'wbw-qq-slug' ) ),
				'accepted' => array( __( 'In the kitchen', 'wbw-qq-slug' ), __( 'We accepted your order.', 'wbw-qq-slug' ) ),
				'ready'    => $home ? array( __( 'On the way', 'wbw-qq-slug' ), __( 'Your order is on the way to you.', 'wbw-qq-slug' ) ) : array( __( 'Ready', 'wbw-qq-slug' ), __( 'You can pick up your order now.', 'wbw-qq-slug' ) ),
				'done'     => array( $home ? __( 'Delivered', 'wbw-qq-slug' ) : __( 'Picked up', 'wbw-qq-slug' ), __( 'Enjoy your meal!', 'wbw-qq-slug' ) ),
			);
			$out  .= '<ol class="wbwqq-steps">';
			$past  = true;
			foreach ( $steps as $key => $step ) {
				$out .= '<li class="' . ( $key === $s ? 'is-now' : ( $past ? 'is-past' : '' ) ) . '"' . ( $key === $s ? ' aria-current="step"' : '' ) . '><span>' . esc_html( $step[0] ) . '</span></li>';
				$past = $key === $s ? false : $past;
			}
			$out .= '</ol><p class="wbwqq-big-s"><strong>' . esc_html( $steps[ $s ][1] ) . '</strong>';
			if ( 'done' !== $s ) {
				/* translators: %s: time */
				$out .= ' <span>' . esc_html( $home ? __( 'Delivery:', 'wbw-qq-slug' ) : __( 'Pickup:', 'wbw-qq-slug' ) ) . ' <b>' . esc_html( ( $v['asap'] ? sprintf( __( 'about %s', 'wbw-qq-slug' ), WBWQQ_Kit::hour( $v['time'] ) ) : self::when( $v['date'], $v['time'] ) ) ) . '</b></span>';
			}
			$out .= '</p>';
		}
		$out .= '' !== $v['extra'] ? '<p class="wbwqq-say">' . nl2br( esc_html( $v['extra'] ) ) . '</p>' : '';
		$out .= '<div class="wbwqq-bill"><p>' . nl2br( esc_html( $v['items'] ) ) . '</p>' . ( '' === $v['total'] ? '' : '<ul class="wbwqq-lines">' );
		foreach ( '' === $v['total'] ? array() : self::amounts( $v ) as $label => $text ) {
			$out .= '<li' . ( __( 'Total', 'wbw-qq-slug' ) === $label ? ' class="is-sum"' : '' ) . '><span>' . esc_html( $label ) . '</span><span>' . esc_html( $text ) . '</span></li>';
		}
		$out .= ( '' === $v['total'] ? '' : '</ul>' ) . '</div>';
		$out .= WBWQQ_Kit::facts(
			array(
				__( 'You pay on the spot with', 'wbw-qq-slug' )       => $v['pay'],
				__( 'Name', 'wbw-qq-slug' )                           => $v['name'],
				__( 'Delivery to', 'wbw-qq-slug' )                    => $home ? self::address( $v ) : '',
				__( 'Pick it up here', 'wbw-qq-slug' )                => $home ? '' : WBWQQ_Kit::opt( 'pickup_place' ),
				__( 'Message', 'wbw-qq-slug' )                        => $v['message'],
			),
			'is-box'
		);
		$call = (string) WBWQQ_Kit::opt( 'call' );
		$out .= $call ? '<p>' . esc_html__( 'Questions? Call us', 'wbw-qq-slug' ) . ': <a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $call ) ) . '">' . esc_html( $call ) . '</a></p>' : '';
		if ( self::may_cancel( $id ) ) {
			$out .= '<div class="wbwqq-noprint">' . WBWQQ_Forms::render( 'cancel', array(), array( 'key' => self::secret( $id ) ), array( 'sure' => __( 'Cancel this order?', 'wbw-qq-slug' ), 'quiet' => true ) ) . '</div>';
		}
		return $out . '</div>';
	}

	/** The guest's page asks here whether something changed. */
	public static function ajax_look() {
		nocache_headers();
		$id = self::by_key( WBWQQ_Kit::get( 'key' ) );
		if ( ! $id ) {
			wp_send_json( array( 'ok' => false ) );
		}
		$mark = self::mark( $id );
		$end  = in_array( WBWQQ_Records::get( $id, 'status' ), array( 'done', 'rejected', 'cancelled' ), true );
		wp_send_json( array( 'ok' => true, 'mark' => $mark, 'end' => $end, 'html' => WBWQQ_Kit::get( 'mark' ) === $mark ? '' : self::sheet( $id ) ) );
	}

	public static function cancel( $v, $raw ) {
		$id = self::by_key( isset( $raw['key'] ) ? $raw['key'] : '' );
		if ( ! $id || ! self::may_cancel( $id ) ) {
			return new WP_Error( 'wbwqq', __( 'This order cannot be cancelled here any more. Please call us.', 'wbw-qq-slug' ) );
		}
		WBWQQ_Records::set( $id, 'status', 'cancelled' );
		WBWQQ_Kit::mail( WBWQQ_Kit::team(), __( 'Cancelled by the guest', 'wbw-qq-slug' ) . ': ' . WBWQQ_Kit::name( $id ) . ' – {site}', self::mail_text( $id ) );
		self::tell( $id, 'cancelled' );
		return array( 'message' => __( 'Your order is cancelled.', 'wbw-qq-slug' ), 'url' => self::link( $id ) );
	}

	/* ------------------------------------------------------------ dashboard: saving and lists */

	public static function saved( $id, $type, $v, $old ) {
		if ( self::DISH === $type ) {
			if ( 'today' === $v['status'] && 'today' !== $old['status'] ) {
				update_post_meta( $id, '_wbwqq_sold_on', WBWQQ_Kit::today() );
			}
			$bad = array();
			foreach ( self::priced( $v['sizes'] ) as $s ) {
				if ( null === $s[1] ) {
					$bad[] = $s[0];
				}
			}
			if ( $bad ) {
				/* translators: %s: names of sizes */
				return sprintf( __( 'These sizes have no price, so guests do not see them: %s. Write them like this: Small: 8.50', 'wbw-qq-slug' ), implode( ', ', $bad ) );
			}
			if ( '' === $v['price'] && '' === $v['sizes'] ) {
				return __( 'This dish has no price yet, so guests cannot order it.', 'wbw-qq-slug' );
			}
			if ( count( self::groups( $v['groups'] ) ) < count( array_filter( explode( "\n", $v['groups'] ) ) ) ) {
				return __( 'A line with choices cannot be read. Write it like this: Side: Fries / Rice / Salad +1.50', 'wbw-qq-slug' );
			}
			return '';
		}
		if ( self::ORDER !== $type || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		$new = '' === (string) $old['date'];
		if ( '' === $v['number'] ) {
			$lock = WBWQQ_Kit::lock( 'order' );
			WBWQQ_Records::change( $id, array( 'number' => self::next_number() ) );
			WBWQQ_Kit::unlock( $lock );
		}
		return $new || $v['status'] !== $old['status'] ? self::tell( $id, $v['status'] ) : '';
	}

	public static function row_actions( $actions, $post ) {
		$go = static function ( $what, $args, $label ) use ( $post ) {
			return '<a href="' . esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'wbwqq_' . $what, 'id' => $post->ID ) + $args, admin_url( 'admin-post.php' ) ), 'wbwqq_' . $what ) ) . '"' . ( 'ticket' === $what ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $label ) . '</a>';
		};
		if ( 'publish' === $post->post_status && self::DISH === $post->post_type ) {
			if ( self::sold( $post->ID ) ) {
				$actions['wbwqq_sold'] = $go( 'sold', array( 'to' => 'available' ), __( 'Available again', 'wbw-qq-slug' ) );
			} else {
				$actions['wbwqq_sold'] = $go( 'sold', array( 'to' => 'today' ), __( 'Sold out today', 'wbw-qq-slug' ) );
			}
		}
		if ( 'publish' === $post->post_status && self::ORDER === $post->post_type ) {
			$actions['wbwqq_ticket'] = $go( 'ticket', array(), __( 'Kitchen ticket', 'wbw-qq-slug' ) );
			$actions['wbwqq_page']   = '<a target="_blank" rel="noopener" href="' . esc_url( self::link( $post->ID ) ) . '">' . esc_html__( 'Page of the guest', 'wbw-qq-slug' ) . '</a>';
		}
		return $actions;
	}

	private static function may( $what ) {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-qq-slug' ), 403 );
		}
		check_admin_referer( 'wbwqq_' . $what );
	}

	private static function back_with( $text, $url = '' ) {
		if ( $text ) {
			set_transient( 'wbwqq_notes_' . get_current_user_id(), array( 'more' => $text ), 5 * MINUTE_IN_SECONDS );
		}
		wp_safe_redirect( $url ? $url : ( wp_get_referer() ? wp_get_referer() : self::board_url() ) );
		exit;
	}

	public static function do_sold() {
		self::may( 'sold' );
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in may().
		$to = 'available' === WBWQQ_Kit::get( 'to' ) ? 'available' : 'today';
		if ( self::DISH !== get_post_type( $id ) ) {
			self::back_with( '' );
		}
		WBWQQ_Records::set( $id, 'status', $to );
		update_post_meta( $id, '_wbwqq_sold_on', WBWQQ_Kit::today() );
		self::back_with( WBWQQ_Kit::name( $id ) . ': ' . WBWQQ_Records::show( $id, 'status' ), admin_url( 'edit.php?post_type=' . self::DISH ) );
	}

	/* ------------------------------------------------------------ dishes of WBW Restaurant Menu */

	/** Dishes of the other plugin that are not here yet. It does not have to be active. */
	private static function others() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the type may not be registered.
		$ids  = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'wbwrm_dish' AND post_status = 'publish' ORDER BY ID LIMIT 1000" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$have = $ids ? $wpdb->get_col( $wpdb->prepare( "SELECT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_wbwqq_from' AND p.post_type = %s", self::DISH ) ) : array();
		return array_map( 'intval', array_diff( $ids, $have ) );
	}

	public static function copy_button( $where ) {
		$screen = get_current_screen();
		if ( 'top' !== $where || ! $screen || self::DISH !== $screen->post_type || ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		$n = count( self::others() );
		if ( $n ) {
			/* translators: %s: number of dishes */
			echo '<div class="alignleft actions"><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwqq_copy' ), 'wbwqq_copy' ) ) . '">' . esc_html( sprintf( _n( 'Copy %s dish from WBW Restaurant Menu', 'Copy %s dishes from WBW Restaurant Menu', $n, 'wbw-qq-slug' ), number_format_i18n( $n ) ) ) . '</a></div>';
		}
	}

	public static function do_copy() {
		self::may( 'copy' );
		$mine = array();
		foreach ( WBWQQ_Kit::posts( self::SECTION ) as $id => $name ) {
			$mine[ mb_strtolower( $name ) ] = $id;
		}
		$n    = 0;
		$bare = 0;
		foreach ( self::others() as $from ) {
			$get = static function ( $key, $post = 0 ) use ( $from ) {
				return get_post_meta( $post ? $post : $from, '_wbwrm_' . $key, true );
			};
			$s    = (int) $get( 'section' );
			$name = $s ? (string) $get( 'name', $s ) : '';
			$name = '' === $name ? __( 'Dishes', 'wbw-qq-slug' ) : $name;
			$key  = mb_strtolower( $name );
			if ( ! isset( $mine[ $key ] ) ) {
				$made = WBWQQ_Records::add( self::SECTION, array( 'name' => $name, 'position' => $s ? $get( 'position', $s ) : '', 'about' => $s ? $get( 'about', $s ) : '' ) );
				if ( is_wp_error( $made ) ) {
					continue;
				}
				$mine[ $key ] = $made;
			}
			$status = $get( 'status' );
			$values = array( 'section' => (string) $mine[ $key ], 'status' => in_array( $status, array( 'sold', 'hidden' ), true ) ? $status : 'available' );
			foreach ( array( 'name', 'position', 'about', 'price', 'sizes' ) as $k ) {
				$values[ $k ] = (string) $get( $k );
			}
			$values['diet']      = array_values( array_intersect( array_keys( self::diets() ), array_filter( (array) $get( 'diet' ) ) ) );
			$values['allergens'] = array_values( array_intersect( array_keys( self::allergens() ), array_filter( (array) $get( 'allergens' ) ) ) );
			$id                  = WBWQQ_Records::add( self::DISH, $values );
			if ( is_wp_error( $id ) ) {
				continue;
			}
			update_post_meta( $id, '_wbwqq_from', $from );
			$thumb = (int) get_post_meta( $from, '_thumbnail_id', true );
			if ( $thumb ) {
				set_post_thumbnail( $id, $thumb );
			}
			++$n;
			$bare += self::dish( $id ) || 'hidden' === $values['status'] ? 0 : 1;
		}
		/* translators: %s: number of dishes */
		$text = sprintf( _n( '%s dish was copied.', '%s dishes were copied.', $n, 'wbw-qq-slug' ), number_format_i18n( $n ) );
		if ( $bare ) {
			/* translators: %s: number of dishes */
			$text .= ' ' . sprintf( _n( '%s of them has no price yet, so guests cannot order it.', '%s of them have no price yet, so guests cannot order them.', $bare, 'wbw-qq-slug' ), number_format_i18n( $bare ) );
		}
		self::back_with( $text, admin_url( 'edit.php?post_type=' . self::DISH ) );
	}

	/* ------------------------------------------------------------ the order board */

	private static function board_url() {
		return admin_url( 'edit.php?post_type=' . self::ORDER . '&page=wbwqq-board' );
	}

	public static function board_menu() {
		self::$hook = add_submenu_page( 'edit.php?post_type=' . self::ORDER, __( 'Order board', 'wbw-qq-slug' ), __( 'Order board', 'wbw-qq-slug' ), 'edit_others_posts', 'wbwqq-board', array( __CLASS__, 'board_page' ), 0 );
	}

	public static function board_assets( $hook ) {
		if ( $hook === self::$hook ) {
			wp_enqueue_style( 'wbwqq-admin', WBWQQ_URL . 'assets/admin.css', array(), WBWQQ_VERSION );
			wp_enqueue_style( 'wbwqq-app' );
			wp_enqueue_script( 'wbwqq-app' );
		}
	}

	/** Orders with some states, the earliest first. $day: only this day. */
	private static function orders( $states, $day = '' ) {
		$meta = array( array( 'key' => '_wbwqq_status', 'value' => $states, 'compare' => 'IN' ) );
		if ( $day ) {
			$meta[] = array( 'key' => '_wbwqq_date', 'value' => $day );
		}
		$out = array();
		foreach ( get_posts( array( 'post_type' => self::ORDER, 'post_status' => 'publish', 'numberposts' => 300, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'DESC', 'meta_query' => $meta ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			$out[] = array( 'id' => $id ) + WBWQQ_Records::all( $id );
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return strcmp( $a['date'] . $a['time'], $b['date'] . $b['time'] ) ? strcmp( $a['date'] . $a['time'], $b['date'] . $b['time'] ) : $a['id'] - $b['id'];
			}
		);
		return $out;
	}

	public static function board_page() {
		$note = get_transient( 'wbwqq_notes_' . get_current_user_id() );
		echo '<div class="wrap wbwqq-boardpage"><h1 class="wp-heading-inline">' . esc_html__( 'Order board', 'wbw-qq-slug' ) . '</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::ORDER ) ) . '">' . esc_html__( 'Type an order', 'wbw-qq-slug' ) . '</a><hr class="wp-header-end">';
		if ( is_array( $note ) && ! empty( $note['more'] ) ) {
			delete_transient( 'wbwqq_notes_' . get_current_user_id() );
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $note['more'] ) . '</p></div>';
		}
		echo '<div data-board="' . esc_url( wp_nonce_url( admin_url( 'admin-ajax.php?action=wbwqq_board' ), 'wbwqq_board' ) ) . '"><p class="wbwqq-boardbar"><button type="button" class="button" data-sound aria-pressed="false">' . esc_html__( 'Sound for new orders', 'wbw-qq-slug' ) . '</button> <span role="status" data-live data-lost="' . esc_attr__( 'No connection. New orders are not shown. Check your internet.', 'wbw-qq-slug' ) . '" data-new="' . esc_attr__( 'New order!', 'wbw-qq-slug' ) . '"></span></p><div data-boardhtml>';
		echo self::board_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
		echo '</div></div></div>';
	}

	public static function ajax_board() {
		if ( ! current_user_can( 'edit_others_posts' ) || ! check_ajax_referer( 'wbwqq_board', false, false ) ) {
			wp_send_json( array( 'ok' => false ), 403 );
		}
		nocache_headers();
		wp_send_json( array( 'ok' => true, 'html' => self::board_html() ) );
	}

	private static function board_html() {
		$today = WBWQQ_Kit::today();
		$done  = self::orders( array( 'done' ), $today );
		$open  = self::orders( array( 'new', 'accepted', 'ready' ) );
		$sum   = array_sum( array_map( 'floatval', wp_list_pluck( $done, 'total' ) ) );
		$here  = wp_list_filter( $open, array( 'date' => $today ) );
		$out   = '<ul class="wbwqq-tiles"><li><strong>' . esc_html( number_format_i18n( count( $here ) + count( $done ) ) ) . '</strong> ' . esc_html__( 'orders for today', 'wbw-qq-slug' ) . '</li><li><strong>' . esc_html( WBWQQ_Kit::money( $sum + array_sum( array_map( 'floatval', wp_list_pluck( $here, 'total' ) ) ) ) ) . '</strong> ' . esc_html__( 'sales today', 'wbw-qq-slug' ) . '</li><li class="wbwqq-kitchen' . ( self::paused() ? ' is-off' : '' ) . '">' . self::kitchen() . '</li></ul>';
		$out  .= '<div class="wbwqq-columns">';
		foreach ( array( 'new', 'accepted', 'ready' ) as $s ) {
			$list = wp_list_filter( $open, array( 'status' => $s ) );
			$out .= '<section class="is-' . $s . '"><h2>' . esc_html( self::states()[ $s ] ) . ' <span>' . esc_html( number_format_i18n( count( $list ) ) ) . '</span></h2>';
			foreach ( $list as $o ) {
				$out .= self::ticket_card( $o );
			}
			$out .= ( $list ? '' : '<p class="wbwqq-nothing">' . esc_html__( 'Nothing here.', 'wbw-qq-slug' ) . '</p>' ) . '</section>';
		}
		$out .= '</div>';
		$end  = array_merge( $done, self::orders( array( 'rejected', 'cancelled' ), $today ) );
		if ( $end ) {
			$out .= '<details class="wbwqq-ended"><summary>' . esc_html__( 'Finished today', 'wbw-qq-slug' ) . ' (' . esc_html( number_format_i18n( count( $end ) ) ) . ')</summary><ul>';
			foreach ( $end as $o ) {
				$out .= '<li><a href="' . esc_url( admin_url( 'post.php?action=edit&post=' . $o['id'] ) ) . '">' . esc_html( $o['number'] . ' – ' . $o['name'] ) . '</a> <span class="wbwqq-state is-' . esc_attr( $o['status'] ) . '">' . esc_html( self::states()[ $o['status'] ] ) . '</span> ' . esc_html( WBWQQ_Kit::hour( $o['time'] ) . ( '' === $o['total'] ? '' : ' · ' . WBWQQ_Kit::money( $o['total'] ) ) ) . '</li>';
			}
			$out .= '</ul></details>';
		}
		return $out;
	}

	private static function form_start( $what, $class = '' ) {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $class ) . '"><input type="hidden" name="action" value="wbwqq_' . esc_attr( $what ) . '">' . wp_nonce_field( 'wbwqq_' . $what, '_wpnonce', false, false );
	}

	/** Pause and longer times. */
	private static function kitchen() {
		$out = '<strong>' . esc_html( self::paused() ? __( 'Paused', 'wbw-qq-slug' ) : __( 'Taking orders', 'wbw-qq-slug' ) ) . '</strong> ';
		if ( self::paused() ) {
			/* translators: %s: time */
			return $out . '<span>' . esc_html( sprintf( __( 'until %s', 'wbw-qq-slug' ), wp_date( get_option( 'time_format' ), (int) self::board( 'pause' ) ) ) ) . '</span>' . self::form_start( 'pause' ) . '<button class="button button-primary" name="pause" value="0">' . esc_html__( 'Take orders again', 'wbw-qq-slug' ) . '</button></form>';
		}
		$out .= self::form_start( 'pause' ) . '<label>' . esc_html__( 'Pause', 'wbw-qq-slug' ) . ' <select name="pause">';
		foreach ( array( '30' => '30 min', '60' => '1 h', '120' => '2 h', 'day' => __( 'until midnight', 'wbw-qq-slug' ) ) as $k => $label ) {
			$out .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $label ) . '</option>';
		}
		$out .= '</select></label> <button class="button">' . esc_html__( 'Pause', 'wbw-qq-slug' ) . '</button></form>' . self::form_start( 'pause' ) . '<label>' . esc_html__( 'Busy: add', 'wbw-qq-slug' ) . ' <select name="longer">';
		foreach ( array( 0, 10, 15, 20, 30, 45, 60, 90 ) as $m ) {
			$out .= '<option value="' . $m . '"' . selected( self::longer(), $m, false ) . '>' . $m . ' min</option>';
		}
		return $out . '</select></label> <button class="button">' . esc_html__( 'Set', 'wbw-qq-slug' ) . '</button></form>';
	}

	private static function ticket_card( $o ) {
		$home = 'delivery' === $o['kind'];
		$late = 'ready' !== $o['status'] && self::stamp( $o['date'], self::minutes( $o['time'] ) ) < time();
		$day  = WBWQQ_Kit::today() === $o['date'] ? '' : WBWQQ_Kit::day( $o['date'], 'D, j M' ) . ' ';
		$out  = '<article class="wbwqq-o" data-o="' . (int) $o['id'] . '" data-s="' . esc_attr( $o['status'] ) . '"><header><strong>' . esc_html( $o['number'] ) . '</strong> <span class="wbwqq-kind is-' . esc_attr( $o['kind'] ) . '">' . esc_html( self::kinds()[ $o['kind'] ] ) . '</span><time class="' . ( $late ? 'is-late' : '' ) . '">' . esc_html( $day . WBWQQ_Kit::hour( $o['time'] ) ) . ( $o['asap'] ? '<small>' . esc_html__( 'as soon as possible', 'wbw-qq-slug' ) . '</small>' : '' ) . '</time></header>';
		$out .= '<p class="wbwqq-items">' . nl2br( esc_html( $o['items'] ) ) . '</p>';
		$out .= '' !== $o['message'] ? '<p class="wbwqq-wishes">' . nl2br( esc_html( $o['message'] ) ) . '</p>' : '';
		$out .= '<p class="wbwqq-who"><b>' . esc_html( $o['name'] ) . '</b>' . ( $o['phone'] ? ' · <a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $o['phone'] ) ) . '">' . esc_html( $o['phone'] ) . '</a>' : '' ) . ( $home ? '<br>' . esc_html( self::address( $o ) . ( '' !== $o['area'] ? ' (' . $o['area'] . ')' : '' ) ) : '' ) . '</p>';
		$out .= '<p class="wbwqq-sum"><b>' . esc_html( '' === $o['total'] ? '' : WBWQQ_Kit::money( $o['total'] ) ) . '</b> ' . esc_html( $o['pay'] ) . '</p><div class="wbwqq-do">';
		$form = self::form_start( 'state' ) . '<input type="hidden" name="id" value="' . (int) $o['id'] . '">';
		if ( 'new' === $o['status'] ) {
			$out .= $form . '<select name="in" aria-label="' . esc_attr__( 'Ready in', 'wbw-qq-slug' ) . '"><option value="">' . esc_html( WBWQQ_Kit::hour( $o['time'] ) ) . '</option>';
			foreach ( array( 10, 15, 20, 25, 30, 40, 50, 60, 75, 90, 120 ) as $m ) {
				/* translators: %s: number of minutes */
				$out .= '<option value="' . $m . '">' . esc_html( sprintf( __( 'in %s min', 'wbw-qq-slug' ), $m ) ) . '</option>';
			}
			$out .= '</select> <button class="button button-primary" name="to" value="accepted">' . esc_html__( 'Accept', 'wbw-qq-slug' ) . '</button></form>';
			$out .= '<details><summary>' . esc_html__( 'Reject', 'wbw-qq-slug' ) . '</summary>' . $form . '<label>' . esc_html__( 'Reason for the guest (optional)', 'wbw-qq-slug' ) . '<textarea name="extra" rows="2" maxlength="1000"></textarea></label><button class="button" name="to" value="rejected">' . esc_html__( 'Reject order', 'wbw-qq-slug' ) . '</button></form></details>';
		} elseif ( 'accepted' === $o['status'] ) {
			$out .= $form . '<button class="button button-primary" name="to" value="ready">' . esc_html( $home ? __( 'On the way', 'wbw-qq-slug' ) : __( 'Ready', 'wbw-qq-slug' ) ) . '</button></form>';
		} else {
			$out .= $form . '<button class="button button-primary" name="to" value="done">' . esc_html( $home ? __( 'Delivered', 'wbw-qq-slug' ) : __( 'Picked up', 'wbw-qq-slug' ) ) . '</button></form>';
		}
		$out .= '<a class="button" target="_blank" rel="noopener" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwqq_ticket&id=' . $o['id'] ), 'wbwqq_ticket' ) ) . '">' . esc_html__( 'Ticket', 'wbw-qq-slug' ) . '</a> <a class="wbwqq-open" href="' . esc_url( admin_url( 'post.php?action=edit&post=' . $o['id'] ) ) . '">' . esc_html__( 'Open', 'wbw-qq-slug' ) . '<span class="screen-reader-text"> ' . esc_html( $o['number'] ) . '</span></a>';
		return $out . '</div></article>';
	}

	public static function do_state() {
		self::may( 'state' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in may().
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$to = isset( $_POST['to'] ) ? sanitize_key( $_POST['to'] ) : '';
		$in = isset( $_POST['in'] ) ? absint( $_POST['in'] ) : 0;
		$x  = isset( $_POST['extra'] ) && is_string( $_POST['extra'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['extra'] ) ), 0, 1000 ) : '';
		// phpcs:enable
		$steps = array( 'accepted' => array( 'new' ), 'rejected' => array( 'new' ), 'ready' => array( 'accepted' ), 'done' => array( 'ready', 'accepted' ) );
		if ( self::ORDER !== get_post_type( $id ) || ! isset( $steps[ $to ] ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-qq-slug' ), 403 );
		}
		if ( ! in_array( WBWQQ_Records::get( $id, 'status' ), $steps[ $to ], true ) ) {
			/* translators: 1: order, 2: status */
			self::back_with( sprintf( __( '%1$s was changed by someone else: %2$s.', 'wbw-qq-slug' ), WBWQQ_Kit::name( $id ), WBWQQ_Records::show( $id, 'status' ) ), self::board_url() );
		}
		if ( 'accepted' === $to && $in ) {
			$at = (int) ceil( ( time() + $in * MINUTE_IN_SECONDS ) / 60 ) * 60;
			WBWQQ_Records::set( $id, 'date', wp_date( 'Y-m-d', $at ) );
			WBWQQ_Records::set( $id, 'time', wp_date( 'H:i', $at ) );
		}
		if ( '' !== $x ) {
			WBWQQ_Records::set( $id, 'extra', $x );
		}
		WBWQQ_Records::set( $id, 'status', $to );
		self::back_with( WBWQQ_Kit::name( $id ) . ': ' . self::states()[ $to ] . '. ' . self::tell( $id, $to ), self::board_url() );
	}

	public static function do_pause() {
		self::may( 'pause' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in may().
		if ( isset( $_POST['longer'] ) ) {
			self::board( 'longer', array( min( 600, absint( $_POST['longer'] ) ), WBWQQ_Kit::today() ) );
		} elseif ( isset( $_POST['pause'] ) ) {
			$p = sanitize_key( $_POST['pause'] );
			self::board( 'pause', 'day' === $p ? self::stamp( self::shift( WBWQQ_Kit::today(), 1 ), 0 ) : ( absint( $p ) ? time() + MINUTE_IN_SECONDS * min( 1440, absint( $p ) ) : 0 ) );
		}
		// phpcs:enable
		self::back_with( '', self::board_url() );
	}

	/** A narrow page for a receipt printer or any other printer. */
	public static function do_ticket() {
		self::may( 'ticket' );
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in may().
		if ( self::ORDER !== get_post_type( $id ) ) {
			wp_die( esc_html__( 'This order does not exist any more.', 'wbw-qq-slug' ), 404 );
		}
		$v = WBWQQ_Records::all( $id );
		nocache_headers();
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . esc_html( WBWQQ_Kit::name( $id ) ) . '</title><style>@page{margin:4mm}body{box-sizing:border-box;width:72mm;max-width:100%;margin:0 auto;padding:2mm;color:#000;background:#fff;font:13px/1.4 system-ui,sans-serif;overflow-wrap:anywhere}h1{margin:0;font-size:26px}h2{margin:2px 0 0;font-size:18px}p{margin:8px 0;padding:8px 0 0;border-top:1px dashed #000}.i{font-size:16px;font-weight:600}.w{font-size:15px;font-weight:700}table{width:100%;border-top:1px dashed #000}td:last-child{text-align:right}tr:last-child td{font-size:17px;font-weight:700}@media print{button{display:none}}</style></head><body>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<h1>' . esc_html( $v['number'] ) . '</h1><h2>' . esc_html( self::kinds()[ $v['kind'] ] . ' ' . WBWQQ_Kit::hour( $v['time'] ) ) . '</h2><div>' . esc_html( WBWQQ_Kit::day( $v['date'] ) . ( $v['asap'] ? ' · ' . __( 'as soon as possible', 'wbw-qq-slug' ) : '' ) ) . '</div>';
		echo '<p class="i">' . nl2br( esc_html( $v['items'] ) ) . '</p>' . ( '' !== $v['message'] ? '<p class="w">' . nl2br( esc_html( $v['message'] ) ) . '</p>' : '' );
		if ( '' !== $v['total'] ) {
			echo '<table>';
			foreach ( self::amounts( $v ) as $label => $text ) {
				echo '<tr><td>' . esc_html( $label ) . '</td><td>' . esc_html( $text ) . '</td></tr>';
			}
			echo '</table>';
		}
		echo '<p><b>' . esc_html( $v['pay'] ) . '</b></p><p>' . esc_html( $v['name'] ) . '<br>' . esc_html( $v['phone'] ) . ( 'delivery' === $v['kind'] ? '<br><b>' . esc_html( self::address( $v ) ) . '</b><br>' . esc_html( $v['area'] ) : '' ) . '</p>';
		echo '<button type="button" onclick="window.print()">' . esc_html__( 'Print', 'wbw-qq-slug' ) . '</button><script>window.addEventListener("load",function(){window.print()})</script></body></html>';
		exit;
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::show( array( 'columns' => '1' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set your currency and times', 'wbw-qq-slug' ), __( 'Choose the currency on the Menu tab, and type your hours on the Times tab.', 'wbw-qq-slug' ) ),
			array( __( 'Add your dishes', 'wbw-qq-slug' ), __( 'Add sections first, then dishes with price, sizes, choices and extras. If you use WBW Restaurant Menu, copy its dishes with one click on the Dishes screen.', 'wbw-qq-slug' ) ),
			array( __( 'Add delivery areas', 'wbw-qq-slug' ), __( 'Food Orders → Delivery areas: postcodes, fee and smallest order. Only pickup? Untick Delivery on the Orders tab.', 'wbw-qq-slug' ) ),
			array( __( 'Show the menu', 'wbw-qq-slug' ), __( 'Add the “WBW Food Ordering” block or the shortcode to a page. Send yourself a test order.', 'wbw-qq-slug' ) ),
			array( __( 'Keep the order board open', 'wbw-qq-slug' ), __( 'Food Orders → Order board shows new orders by itself. Switch on the sound. Accept an order, mark it as ready and print its ticket there.', 'wbw-qq-slug' ) ),
			array( __( 'Too busy?', 'wbw-qq-slug' ), __( 'Pause the orders or add minutes on the order board. Mark a dish as sold out today on the Dishes screen.', 'wbw-qq-slug' ) ),
		);
	}
}
