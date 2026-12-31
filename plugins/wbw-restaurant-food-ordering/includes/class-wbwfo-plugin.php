<?php
/**
 * Food ordering: dishes with sizes and extras, opening times, delivery areas, prices, orders, the order board and tickets.
 *
 * @package WBWFO
 */

defined( 'ABSPATH' ) || exit;

class WBWFO_Plugin {

	const ORDER   = 'wbwfo_order';
	const DISH    = 'wbwfo_dish';
	const SECTION = 'wbwfo_section';
	const AREA    = 'wbwfo_area';

	/** Lines in one order, and the largest number of one dish. */
	const MAX_LINES = 60;
	const MAX_QTY   = 50;

	private static $count = 0;
	private static $hook  = '';

	public static function init() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . 'wbwfo_times', array( __CLASS__, 'ajax_times' ) );
			add_action( $hook . 'wbwfo_look', array( __CLASS__, 'ajax_look' ) );
		}
		add_action( 'wp_ajax_wbwfo_board', array( __CLASS__, 'ajax_board' ) );
		add_action( 'admin_menu', array( __CLASS__, 'board_menu' ), 21 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'board_assets' ) );
		foreach ( array( 'state', 'pause', 'ticket', 'sold', 'copy' ) as $what ) {
			add_action( 'admin_post_wbwfo_' . $what, array( __CLASS__, 'do_' . $what ) );
		}
		add_action( 'manage_posts_extra_tablenav', array( __CLASS__, 'copy_button' ), 20 );
		add_action( 'current_screen', array( __CLASS__, 'new_day' ) );
		add_action( 'template_redirect', array( __CLASS__, 'private_page' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	public static function menu() {
		return __( 'Food Orders', 'wbw-restaurant-food-ordering' );
	}

	public static function icon() {
		return 'dashicons-cart';
	}

	public static function about() {
		return __( 'Orders for pickup and delivery, with sizes, extras, delivery areas, an order board and kitchen tickets.', 'wbw-restaurant-food-ordering' );
	}

	public static function colours() {
		return array( '#b91c1c', __( 'Tomato', 'wbw-restaurant-food-ordering' ) );
	}

	public static function presets() {
		return array(
			__( 'Basil', 'wbw-restaurant-food-ordering' )      => array( '#166534', '#ffffff', '#14231a' ),
			__( 'Curry', 'wbw-restaurant-food-ordering' )      => array( '#b45309', '#fffbf2', '#2a1a08' ),
			__( 'Blueberry', 'wbw-restaurant-food-ordering' )  => array( '#3730a3', '#ffffff', '#17163a' ),
			__( 'Late Night', 'wbw-restaurant-food-ordering' ) => array( '#fbbf24', '#18181b', '#fafafa' ),
		);
	}

	/** A plate with fork and knife, for a dish without a picture. */
	public static function drawing() {
		return '<svg class="wbwfo-car" viewBox="0 0 120 60" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><circle cx="60" cy="30" r="22"/><circle cx="60" cy="30" r="13"/><path d="M22 8v12a6 6 0 0 0 12 0V8M28 8v44M94 52V8c-6 3-8 10-8 20h8"/></g></svg>';
	}

	/* ------------------------------------------------------------ entries */

	public static function states() {
		return array(
			'new'       => __( 'New', 'wbw-restaurant-food-ordering' ),
			'accepted'  => __( 'In the kitchen', 'wbw-restaurant-food-ordering' ),
			'ready'     => __( 'Ready or on the way', 'wbw-restaurant-food-ordering' ),
			'done'      => __( 'Done', 'wbw-restaurant-food-ordering' ),
			'rejected'  => __( 'Rejected', 'wbw-restaurant-food-ordering' ),
			'cancelled' => __( 'Cancelled', 'wbw-restaurant-food-ordering' ),
		);
	}

	private static function kinds() {
		return array(
			'pickup'   => __( 'Pickup', 'wbw-restaurant-food-ordering' ),
			'delivery' => __( 'Delivery', 'wbw-restaurant-food-ordering' ),
		);
	}

	private static function diets() {
		return array(
			'vegetarian' => __( 'Vegetarian', 'wbw-restaurant-food-ordering' ),
			'vegan'      => __( 'Vegan', 'wbw-restaurant-food-ordering' ),
			'halal'      => __( 'Halal', 'wbw-restaurant-food-ordering' ),
			'kosher'     => __( 'Kosher', 'wbw-restaurant-food-ordering' ),
			'nogluten'   => __( 'Gluten-free', 'wbw-restaurant-food-ordering' ),
			'nomilk'     => __( 'Dairy-free', 'wbw-restaurant-food-ordering' ),
			'nonuts'     => __( 'Nut-free', 'wbw-restaurant-food-ordering' ),
			'spicy'      => __( 'Spicy', 'wbw-restaurant-food-ordering' ),
		);
	}

	private static function allergens() {
		return array(
			'gluten'    => __( 'Gluten', 'wbw-restaurant-food-ordering' ),
			'crustacea' => __( 'Crustaceans', 'wbw-restaurant-food-ordering' ),
			'egg'       => __( 'Eggs', 'wbw-restaurant-food-ordering' ),
			'fish'      => __( 'Fish', 'wbw-restaurant-food-ordering' ),
			'peanut'    => __( 'Peanuts', 'wbw-restaurant-food-ordering' ),
			'soy'       => __( 'Soy', 'wbw-restaurant-food-ordering' ),
			'milk'      => __( 'Milk', 'wbw-restaurant-food-ordering' ),
			'nuts'      => __( 'Tree nuts', 'wbw-restaurant-food-ordering' ),
			'celery'    => __( 'Celery', 'wbw-restaurant-food-ordering' ),
			'mustard'   => __( 'Mustard', 'wbw-restaurant-food-ordering' ),
			'sesame'    => __( 'Sesame', 'wbw-restaurant-food-ordering' ),
			'sulphites' => __( 'Sulphites', 'wbw-restaurant-food-ordering' ),
			'lupin'     => __( 'Lupin', 'wbw-restaurant-food-ordering' ),
			'molluscs'  => __( 'Molluscs', 'wbw-restaurant-food-ordering' ),
		);
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$place = array( 'type' => 'whole', 'label' => __( 'Place in the order', 'wbw-restaurant-food-ordering' ), 'max' => 9999, 'column' => true, 'help' => __( '1 comes first. Empty comes last, by name.', 'wbw-restaurant-food-ordering' ) );
		$types = array(
			self::ORDER   => array(
				'one'    => __( 'Order', 'wbw-restaurant-food-ordering' ),
				'many'   => __( 'All orders', 'wbw-restaurant-food-ordering' ),
				'title'  => array( 'number', 'name' ),
				'glue'   => ' – ',
				'csv'    => 'export',
				'intro'  => __( 'Orders from your website come in by themselves. You can also type an order from the phone. When you change the status and save, the guest gets an e-mail.', 'wbw-restaurant-food-ordering' ),
				'groups' => array(
					'work'   => __( 'Status', 'wbw-restaurant-food-ordering' ),
					'food'   => __( 'Order', 'wbw-restaurant-food-ordering' ),
					'person' => __( 'Guest', 'wbw-restaurant-food-ordering' ),
				),
				'fields' => array(
					'number'   => array( 'group' => 'work', 'type' => 'text', 'label' => __( 'Number', 'wbw-restaurant-food-ordering' ), 'max' => 20, 'help' => __( 'Filled in by itself.', 'wbw-restaurant-food-ordering' ) ),
					'status'   => array( 'group' => 'work', 'type' => 'choice', 'label' => __( 'Status', 'wbw-restaurant-food-ordering' ), 'empty' => false, 'default' => 'accepted', 'column' => true, 'filter' => true, 'options' => self::states() ),
					'kind'     => array( 'group' => 'work', 'type' => 'choice', 'label' => __( 'Pickup or delivery', 'wbw-restaurant-food-ordering' ), 'empty' => false, 'default' => 'pickup', 'column' => true, 'filter' => true, 'options' => self::kinds() ),
					'date'     => array( 'group' => 'work', 'type' => 'date', 'label' => __( 'For the day', 'wbw-restaurant-food-ordering' ), 'required' => true, 'default' => WBWFO_Kit::today(), 'column' => true ),
					'time'     => array( 'group' => 'work', 'type' => 'time', 'label' => __( 'Time', 'wbw-restaurant-food-ordering' ), 'required' => true, 'column' => true ),
					'asap'     => array( 'group' => 'work', 'type' => 'check', 'label' => __( 'As soon as possible', 'wbw-restaurant-food-ordering' ), 'text' => __( 'As soon as possible', 'wbw-restaurant-food-ordering' ) ),
					'extra'    => array( 'group' => 'work', 'type' => 'area', 'label' => __( 'Message to the guest', 'wbw-restaurant-food-ordering' ), 'rows' => 2, 'max' => 1000, 'help' => __( 'Shown on the page of the order and in the next e-mail, for example why it was rejected.', 'wbw-restaurant-food-ordering' ) ),
					'items'    => array( 'group' => 'food', 'type' => 'area', 'label' => __( 'Dishes', 'wbw-restaurant-food-ordering' ), 'rows' => 6, 'max' => 30000, 'required' => true ),
					'message'  => array( 'group' => 'food', 'type' => 'area', 'label' => __( 'Wishes of the guest', 'wbw-restaurant-food-ordering' ), 'rows' => 2, 'max' => 1000 ),
					'subtotal' => array( 'group' => 'food', 'type' => 'money', 'label' => __( 'Dishes together', 'wbw-restaurant-food-ordering' ) ),
					'discount' => array( 'group' => 'food', 'type' => 'money', 'label' => __( 'Discount', 'wbw-restaurant-food-ordering' ) ),
					'fee'      => array( 'group' => 'food', 'type' => 'money', 'label' => __( 'Delivery fee', 'wbw-restaurant-food-ordering' ) ),
					'total'    => array( 'group' => 'food', 'type' => 'money', 'label' => __( 'Total', 'wbw-restaurant-food-ordering' ), 'column' => true ),
					'pay'      => array( 'group' => 'food', 'type' => 'text', 'label' => __( 'Way to pay', 'wbw-restaurant-food-ordering' ), 'max' => 80 ),
					'name'     => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-food-ordering' ), 'required' => true, 'max' => 100 ),
					'phone'    => array( 'group' => 'person', 'type' => 'tel', 'label' => __( 'Phone', 'wbw-restaurant-food-ordering' ), 'column' => true ),
					'email'    => array( 'group' => 'person', 'type' => 'email', 'label' => __( 'E-mail', 'wbw-restaurant-food-ordering' ), 'help' => __( 'Without it the guest gets no e-mails.', 'wbw-restaurant-food-ordering' ) ),
					'address'  => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Street and house number', 'wbw-restaurant-food-ordering' ), 'max' => 200 ),
					'postcode' => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Postcode', 'wbw-restaurant-food-ordering' ), 'max' => 20 ),
					'city'     => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Town', 'wbw-restaurant-food-ordering' ), 'max' => 100 ),
					'area'     => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Delivery area', 'wbw-restaurant-food-ordering' ), 'max' => 120, 'filter' => true ),
					'note'     => array( 'group' => 'person', 'type' => 'area', 'label' => __( 'Your own notes', 'wbw-restaurant-food-ordering' ), 'rows' => 2, 'help' => __( 'The guest does not see them.', 'wbw-restaurant-food-ordering' ) ),
				),
			),
			self::DISH    => array(
				'one'     => __( 'Dish', 'wbw-restaurant-food-ordering' ),
				'many'    => __( 'Dishes', 'wbw-restaurant-food-ordering' ),
				'title'   => array( 'name' ),
				'picture' => true,
				'csv'     => 'both',
				'intro'   => __( 'A name, a section and a price are needed. Choose the photo on the right.', 'wbw-restaurant-food-ordering' ),
				'groups'  => array(
					'dish'  => __( 'Dish or drink', 'wbw-restaurant-food-ordering' ),
					'price' => __( 'Price and choices', 'wbw-restaurant-food-ordering' ),
					'food'  => __( 'What is in it', 'wbw-restaurant-food-ordering' ),
				),
				'fields'  => array(
					'name'      => array( 'group' => 'dish', 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-food-ordering' ), 'required' => true, 'max' => 120 ),
					'section'   => array( 'group' => 'dish', 'type' => 'post', 'post_type' => self::SECTION, 'label' => __( 'Section', 'wbw-restaurant-food-ordering' ), 'required' => true, 'column' => true, 'filter' => true, 'help' => __( 'Make sections under Food Orders → Sections.', 'wbw-restaurant-food-ordering' ) ),
					'status'    => array( 'group' => 'dish', 'type' => 'choice', 'label' => __( 'Availability', 'wbw-restaurant-food-ordering' ), 'empty' => false, 'default' => 'available', 'column' => true, 'filter' => true, 'options' => array( 'available' => __( 'Available', 'wbw-restaurant-food-ordering' ), 'today' => __( 'Sold out today', 'wbw-restaurant-food-ordering' ), 'sold' => __( 'Sold out', 'wbw-restaurant-food-ordering' ), 'hidden' => __( 'Not on the menu now', 'wbw-restaurant-food-ordering' ) ), 'help' => __( '“Sold out today” ends by itself at midnight.', 'wbw-restaurant-food-ordering' ) ),
					'position'  => array( 'group' => 'dish' ) + $place,
					'about'     => array( 'group' => 'dish', 'type' => 'area', 'label' => __( 'Description', 'wbw-restaurant-food-ordering' ), 'max' => 600, 'rows' => 3 ),
					'price'     => array( 'group' => 'price', 'type' => 'money', 'label' => __( 'Price', 'wbw-restaurant-food-ordering' ), 'column' => true, 'help' => __( 'Leave it empty when you type sizes.', 'wbw-restaurant-food-ordering' ) ),
					'sizes'     => array( 'group' => 'price', 'type' => 'lines', 'label' => __( 'Sizes with their own prices', 'wbw-restaurant-food-ordering' ), 'max' => 1000, 'rows' => 3, 'help' => __( 'One on each line, with the price after a colon. For example: Small: 8.50', 'wbw-restaurant-food-ordering' ) ),
					'groups'    => array( 'group' => 'price', 'type' => 'lines', 'label' => __( 'Choices: the guest takes one of each line', 'wbw-restaurant-food-ordering' ), 'max' => 3000, 'rows' => 3, 'help' => __( 'For example: Side: Fries / Rice / Salad +1.50', 'wbw-restaurant-food-ordering' ) ),
					'extras'    => array( 'group' => 'price', 'type' => 'lines', 'label' => __( 'Extras: the guest can tick any', 'wbw-restaurant-food-ordering' ), 'max' => 3000, 'rows' => 3, 'help' => __( 'One on each line, for example: Extra cheese: 1.20. Without a price it is free, for example: No onions', 'wbw-restaurant-food-ordering' ) ),
					'diet'      => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Labels', 'wbw-restaurant-food-ordering' ), 'options' => self::diets() ),
					'allergens' => array( 'group' => 'food', 'type' => 'checks', 'label' => __( 'Contains', 'wbw-restaurant-food-ordering' ), 'options' => self::allergens() ),
				),
			),
			self::SECTION => array(
				'one'    => __( 'Section', 'wbw-restaurant-food-ordering' ),
				'many'   => __( 'Sections', 'wbw-restaurant-food-ordering' ),
				'title'  => array( 'name' ),
				'csv'    => 'both',
				'intro'  => __( 'A section is a part of the menu, for example Starters.', 'wbw-restaurant-food-ordering' ),
				'fields' => array(
					'name'     => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-food-ordering' ), 'required' => true, 'max' => 80 ),
					'position' => $place,
					'about'    => array( 'type' => 'area', 'label' => __( 'Text under the name', 'wbw-restaurant-food-ordering' ), 'max' => 400, 'rows' => 2 ),
				),
			),
			self::AREA    => array(
				'one'    => __( 'Delivery area', 'wbw-restaurant-food-ordering' ),
				'many'   => __( 'Delivery areas', 'wbw-restaurant-food-ordering' ),
				'title'  => array( 'name' ),
				'csv'    => 'both',
				'intro'  => __( 'With areas, you deliver only there, and each area has its own fee and smallest order. Without any area, the fee and the smallest order of the settings count everywhere.', 'wbw-restaurant-food-ordering' ),
				'fields' => array(
					'name'    => array( 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-food-ordering' ), 'required' => true, 'max' => 80 ),
					'codes'   => array( 'type' => 'area', 'label' => __( 'Postcodes', 'wbw-restaurant-food-ordering' ), 'max' => 5000, 'rows' => 3, 'column' => true, 'help' => __( 'With commas between them. 1011* means every postcode that starts with 1011, and 10115-10119 all between. Not needed when guests choose the area from a list.', 'wbw-restaurant-food-ordering' ) ),
					'fee'     => array( 'type' => 'money', 'label' => __( 'Delivery fee', 'wbw-restaurant-food-ordering' ), 'default' => '0', 'column' => true ),
					'min'     => array( 'type' => 'money', 'label' => __( 'Smallest order', 'wbw-restaurant-food-ordering' ), 'column' => true ),
					'free'    => array( 'type' => 'money', 'label' => __( 'No fee from', 'wbw-restaurant-food-ordering' ), 'help' => __( 'Orders of this amount and more are delivered without a fee. Empty: never.', 'wbw-restaurant-food-ordering' ) ),
					'minutes' => array( 'type' => 'whole', 'label' => __( 'Extra time', 'wbw-restaurant-food-ordering' ), 'unit' => __( 'minutes', 'wbw-restaurant-food-ordering' ), 'max' => 600, 'help' => __( 'For areas that are far away.', 'wbw-restaurant-food-ordering' ) ),
				),
			),
		);
		return $types;
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		$days  = array( 1 => __( 'Monday', 'wbw-restaurant-food-ordering' ), 2 => __( 'Tuesday', 'wbw-restaurant-food-ordering' ), 3 => __( 'Wednesday', 'wbw-restaurant-food-ordering' ), 4 => __( 'Thursday', 'wbw-restaurant-food-ordering' ), 5 => __( 'Friday', 'wbw-restaurant-food-ordering' ), 6 => __( 'Saturday', 'wbw-restaurant-food-ordering' ), 7 => __( 'Sunday', 'wbw-restaurant-food-ordering' ) );
		$hours = array();
		foreach ( $days as $n => $day ) {
			$hours[ 'day_' . $n ] = array( 'type' => 'text', 'label' => $day, 'default' => '11:30-14:30, 17:00-22:00', 'max' => 100, 'resolve' => array( __CLASS__, 'clean_hours' ) );
		}
		$hours['day_1']['help'] = __( 'The first and the last time for food to be ready, for example 17:00-22:00, or 11:30-14:30, 17:00-22:00 with a break, or 18:00-02:00 past midnight. Empty: no orders on this day.', 'wbw-restaurant-food-ordering' );
		$minutes = __( 'minutes', 'wbw-restaurant-food-ordering' );
		$mail    = WBWFO_Kit::mail_fields( __( 'Thank you for your order! This page shows how far it is.', 'wbw-restaurant-food-ordering' ) );
		$mail['keep_months']['label'] = __( 'Delete orders after (months)', 'wbw-restaurant-food-ordering' );
		$mail['hourly']['label']      = __( 'Orders per visitor per hour', 'wbw-restaurant-food-ordering' );
		$mail['consent']['default']   = __( 'I agree that this website stores my details for my order.', 'wbw-restaurant-food-ordering' );
		$mail['notify']['label']      = __( 'Send new orders to', 'wbw-restaurant-food-ordering' );
		$mail['send_copy']['text']    = __( 'E-mail the guest when the order has arrived', 'wbw-restaurant-food-ordering' );
		$mail['whatsapp']['help']     = __( 'With country code, for example +1 555 0100. Shows a WhatsApp link by the order. Leave empty for none.', 'wbw-restaurant-food-ordering' );
		return array(
			'orders' => array(
				'label'  => __( 'Orders', 'wbw-restaurant-food-ordering' ),
				'fields' => array(
					'title'        => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-restaurant-food-ordering' ), 'default' => __( 'Order food', 'wbw-restaurant-food-ordering' ), 'help' => __( 'Leave empty to hide it.', 'wbw-restaurant-food-ordering' ) ),
					'kinds'        => array( 'type' => 'checks', 'label' => __( 'Guests can choose', 'wbw-restaurant-food-ordering' ), 'default' => array( 'pickup', 'delivery' ), 'options' => self::kinds() ),
					'auto'         => array( 'type' => 'check', 'label' => __( 'Accept', 'wbw-restaurant-food-ordering' ), 'text' => __( 'Accept new orders automatically', 'wbw-restaurant-food-ordering' ), 'default' => 0 ),
					'pay_pickup'   => array( 'type' => 'lines', 'label' => __( 'Ways to pay at pickup', 'wbw-restaurant-food-ordering' ), 'default' => __( 'Cash', 'wbw-restaurant-food-ordering' ) . "\n" . __( 'Card', 'wbw-restaurant-food-ordering' ), 'max' => 500, 'help' => __( 'One on each line.', 'wbw-restaurant-food-ordering' ) ),
					'pay_delivery' => array( 'type' => 'lines', 'label' => __( 'Ways to pay at the door', 'wbw-restaurant-food-ordering' ), 'default' => __( 'Cash', 'wbw-restaurant-food-ordering' ) . "\n" . __( 'Card', 'wbw-restaurant-food-ordering' ), 'max' => 500, 'help' => __( 'One on each line.', 'wbw-restaurant-food-ordering' ) ),
					'pickup_off'   => array( 'type' => 'number', 'label' => __( 'Discount for pickup', 'wbw-restaurant-food-ordering' ), 'unit' => '%', 'default' => '0', 'max' => 90 ),
					'pickup_min'   => array( 'type' => 'money', 'label' => __( 'Smallest order for pickup', 'wbw-restaurant-food-ordering' ), 'default' => '0' ),
					'pickup_place' => array( 'type' => 'area', 'label' => __( 'Where guests pick up', 'wbw-restaurant-food-ordering' ), 'default' => '', 'max' => 300, 'help' => __( 'Your address, shown on the page of the order.', 'wbw-restaurant-food-ordering' ) ),
					'call'         => array( 'type' => 'tel', 'label' => __( 'Your phone number', 'wbw-restaurant-food-ordering' ), 'default' => '', 'class' => 'regular-text', 'help' => __( 'For questions about an order.', 'wbw-restaurant-food-ordering' ) ),
					'need_email'   => array( 'type' => 'check', 'label' => __( 'E-mail address', 'wbw-restaurant-food-ordering' ), 'text' => __( 'Guests must type their e-mail address', 'wbw-restaurant-food-ordering' ), 'default' => 0 ),
					'self'         => array( 'type' => 'check', 'label' => __( 'Cancel', 'wbw-restaurant-food-ordering' ), 'text' => __( 'Guests can cancel an order until you accept it', 'wbw-restaurant-food-ordering' ), 'default' => 1 ),
					'button'       => array( 'type' => 'text', 'label' => __( 'Text of the order button', 'wbw-restaurant-food-ordering' ), 'default' => __( 'Place order', 'wbw-restaurant-food-ordering' ), 'max' => 60, 'blank' => true ),
					'note'         => array( 'type' => 'area', 'label' => __( 'Note under the menu', 'wbw-restaurant-food-ordering' ), 'default' => __( 'Do you have an allergy? Please call us before you order. Small traces are possible.', 'wbw-restaurant-food-ordering' ), 'help' => __( 'For example about allergies or tax. Leave empty to hide it.', 'wbw-restaurant-food-ordering' ) ),
				),
			),
			'hours'  => array(
				'label'  => __( 'Times', 'wbw-restaurant-food-ordering' ),
				'fields' => $hours + array(
					'closed'  => array( 'type' => 'lines', 'label' => __( 'Holidays and closed dates', 'wbw-restaurant-food-ordering' ), 'default' => '', 'rows' => 4, 'max' => 10000, 'help' => __( 'One on each line: 2027-05-01, or 2027-07-10 to 2027-07-24, or 12-25 for every year.', 'wbw-restaurant-food-ordering' ) ),
					'prep'    => array( 'type' => 'whole', 'label' => __( 'Ready for pickup after', 'wbw-restaurant-food-ordering' ), 'unit' => $minutes, 'default' => 20, 'max' => 2880 ),
					'bring'   => array( 'type' => 'whole', 'label' => __( 'Delivered after', 'wbw-restaurant-food-ordering' ), 'unit' => $minutes, 'default' => 45, 'max' => 2880 ),
					'asap'    => array( 'type' => 'check', 'label' => __( 'As soon as possible', 'wbw-restaurant-food-ordering' ), 'text' => __( 'Guests can order “as soon as possible” while you are open', 'wbw-restaurant-food-ordering' ), 'default' => 1 ),
					'ahead'   => array( 'type' => 'whole', 'label' => __( 'Orders for later', 'wbw-restaurant-food-ordering' ), 'unit' => __( 'days ahead', 'wbw-restaurant-food-ordering' ), 'default' => 3, 'max' => 60, 'help' => __( '0: only for today.', 'wbw-restaurant-food-ordering' ) ),
					'step'    => array( 'type' => 'choice', 'label' => __( 'A time every', 'wbw-restaurant-food-ordering' ), 'default' => '15', 'options' => array( '10' => '10 min', '15' => '15 min', '20' => '20 min', '30' => '30 min', '60' => '60 min' ) ),
					'most'    => array( 'type' => 'whole', 'label' => __( 'Most orders for one time', 'wbw-restaurant-food-ordering' ), 'default' => 0, 'max' => 1000, 'help' => __( 'Keeps the kitchen from getting too many orders at once. 0: no limit.', 'wbw-restaurant-food-ordering' ) ),
				),
			),
			'bring'  => array(
				'label'  => __( 'Delivery', 'wbw-restaurant-food-ordering' ),
				'intro'  => __( 'Add your areas under Food Orders → Delivery areas. The fee and the amounts below count only while you have no areas.', 'wbw-restaurant-food-ordering' ),
				'fields' => array(
					'find'      => array( 'type' => 'choice', 'label' => __( 'Guests find their area with', 'wbw-restaurant-food-ordering' ), 'default' => 'code', 'options' => array( 'code' => __( 'Their postcode', 'wbw-restaurant-food-ordering' ), 'list' => __( 'A list of your areas', 'wbw-restaurant-food-ordering' ) ) ),
					'city_ask'  => array( 'type' => 'check', 'label' => __( 'Town', 'wbw-restaurant-food-ordering' ), 'text' => __( 'Ask for the town', 'wbw-restaurant-food-ordering' ), 'default' => 1 ),
					'fee'       => array( 'type' => 'money', 'label' => __( 'Delivery fee', 'wbw-restaurant-food-ordering' ), 'default' => '0' ),
					'min'       => array( 'type' => 'money', 'label' => __( 'Smallest order', 'wbw-restaurant-food-ordering' ), 'default' => '0' ),
					'free'      => array( 'type' => 'money', 'label' => __( 'No fee from', 'wbw-restaurant-food-ordering' ), 'default' => '', 'help' => __( 'Empty: never.', 'wbw-restaurant-food-ordering' ) ),
				),
			),
			'look'   => array(
				'label'  => __( 'Menu', 'wbw-restaurant-food-ordering' ),
				'fields' => array(
					'columns' => array( 'type' => 'choice', 'label' => __( 'Dishes next to each other', 'wbw-restaurant-food-ordering' ), 'default' => '1', 'options' => array( '1' => '1', '2' => '2' ) ),
					'photos'  => array( 'type' => 'check', 'label' => __( 'Photos', 'wbw-restaurant-food-ordering' ), 'text' => __( 'Show the photos of the dishes', 'wbw-restaurant-food-ordering' ), 'default' => 1 ),
					'contain' => array( 'type' => 'check', 'label' => __( 'Allergens', 'wbw-restaurant-food-ordering' ), 'text' => __( 'Show the allergens under each dish', 'wbw-restaurant-food-ordering' ), 'default' => 1 ),
				) + WBWFO_Kit::currency_fields( '2' ),
			),
			'mail'   => array(
				'label'  => __( 'E-mail and privacy', 'wbw-restaurant-food-ordering' ),
				'fields' => array_slice( $mail, 0, 2, true ) + array(
					'tell' => array( 'type' => 'check', 'label' => __( 'News for guests', 'wbw-restaurant-food-ordering' ), 'text' => __( 'E-mail guests when their order is accepted, ready, rejected or cancelled', 'wbw-restaurant-food-ordering' ), 'default' => 1 ),
				) + $mail,
			),
		);
	}

	public static function check_settings( $out, $now ) {
		if ( empty( $out['kinds'] ) ) {
			$out['kinds'] = $now['kinds'] ? $now['kinds'] : array( 'pickup' );
		}
		if ( '' === $out['button'] ) {
			$out['button'] = __( 'Place order', 'wbw-restaurant-food-ordering' );
		}
		$bad = array();
		foreach ( array_filter( explode( "\n", (string) $out['closed'] ) ) as $line ) {
			if ( null === self::period( $line ) ) {
				$bad[] = $line;
			}
		}
		if ( $bad && function_exists( 'add_settings_error' ) ) {
			/* translators: %s: lines of text */
			add_settings_error( WBWFO_Kit::OPTION, 'wbwfo_closed', sprintf( __( 'These closed dates cannot be read and are not used: %s', 'wbw-restaurant-food-ordering' ), implode( '; ', array_slice( $bad, 0, 5 ) ) ) );
		}
		return $out;
	}

	public static function js_text() {
		return array(
			'add'      => __( 'Add', 'wbw-restaurant-food-ordering' ),
			/* translators: {price} is replaced by an amount */
			'addfor'   => __( 'Add for {price}', 'wbw-restaurant-food-ordering' ),
			/* translators: {name} is replaced by the name of a dish */
			'added'    => __( '{name} is in your basket.', 'wbw-restaurant-food-ordering' ),
			'removed'  => __( '{name} was taken out.', 'wbw-restaurant-food-ordering' ),
			'gone'     => __( 'Some dishes in your basket have changed or are sold out, so they were taken out: {name}', 'wbw-restaurant-food-ordering' ),
			'choose'   => __( 'Please choose: {name}', 'wbw-restaurant-food-ordering' ),
			'less'     => __( 'One less: {name}', 'wbw-restaurant-food-ordering' ),
			'more'     => __( 'One more: {name}', 'wbw-restaurant-food-ordering' ),
			'empty'    => __( 'Your basket is empty. Add a dish from the menu.', 'wbw-restaurant-food-ordering' ),
			'dishes'   => __( 'Dishes', 'wbw-restaurant-food-ordering' ),
			'discount' => __( 'Pickup discount', 'wbw-restaurant-food-ordering' ),
			'fee'      => __( 'Delivery', 'wbw-restaurant-food-ordering' ),
			'nofee'    => __( 'free', 'wbw-restaurant-food-ordering' ),
			'total'    => __( 'Total', 'wbw-restaurant-food-ordering' ),
			'one'      => __( '1 dish', 'wbw-restaurant-food-ordering' ),
			'many'     => __( '{n} dishes', 'wbw-restaurant-food-ordering' ),
			'min'      => __( 'The smallest order is {price}. {more} are missing.', 'wbw-restaurant-food-ordering' ),
			'nofree'   => __( 'Order for {more} more and delivery is free.', 'wbw-restaurant-food-ordering' ),
			'noarea'   => __( 'We do not deliver to this postcode.', 'wbw-restaurant-food-ordering' ),
			'where'    => __( 'The delivery fee depends on your address.', 'wbw-restaurant-food-ordering' ),
			'asap'     => __( 'As soon as possible', 'wbw-restaurant-food-ordering' ),
			'about'    => __( 'about {time}', 'wbw-restaurant-food-ordering' ),
			'none'     => __( 'No times are free', 'wbw-restaurant-food-ordering' ),
			'day'      => __( 'Day', 'wbw-restaurant-food-ordering' ),
		);
	}

	/* ------------------------------------------------------------ dishes */

	/** Lines such as "Small: 8.50" as pairs of name and price; the price is null when there is none. */
	public static function priced( $text ) {
		$out = array();
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $text ) ), 'strlen' ) as $line ) {
			$at    = strrpos( $line, ':' );
			$n     = false === $at ? null : WBWFO_Kit::number( ltrim( trim( substr( $line, $at + 1 ) ), '+' ) );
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
				$n    = preg_match( '/^(.*\S)\s*\+\s*([^+]+)$/uD', trim( $part ), $m ) ? WBWFO_Kit::number( $m[2] ) : null;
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
		$s = WBWFO_Records::get( $id, 'status' );
		return 'sold' === $s || ( 'today' === $s && WBWFO_Kit::today() === get_post_meta( $id, '_wbwfo_sold_on', true ) );
	}

	/** The dashboard shows a dish as available again after the day on which it was sold out. */
	public static function new_day( $screen ) {
		if ( self::DISH !== $screen->post_type ) {
			return;
		}
		foreach ( get_posts( array( 'post_type' => self::DISH, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_wbwfo_status', 'meta_value' => 'today' ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( ! self::sold( $id ) ) {
				WBWFO_Records::set( $id, 'status', 'available' );
			}
		}
	}

	/** Everything that can be ordered about a dish, or null. */
	public static function dish( $id ) {
		if ( self::DISH !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || 'hidden' === WBWFO_Records::get( $id, 'status' ) ) {
			return null;
		}
		$sizes  = array_values(
			array_filter(
				self::priced( WBWFO_Records::get( $id, 'sizes' ) ),
				static function ( $s ) {
					return null !== $s[1];
				}
			)
		);
		$price  = WBWFO_Records::get( $id, 'price' );
		$extras = array();
		foreach ( self::priced( WBWFO_Records::get( $id, 'extras' ) ) as $e ) {
			$extras[] = array( $e[0], (float) $e[1] );
		}
		if ( ! $sizes && '' === $price ) {
			return null;
		}
		return array(
			'id'     => (int) $id,
			'name'   => (string) WBWFO_Records::get( $id, 'name' ),
			'price'  => $sizes ? 0 : (float) $price,
			'sizes'  => $sizes,
			'groups' => self::groups( WBWFO_Records::get( $id, 'groups' ) ),
			'extras' => $extras,
			'sold'   => self::sold( $id ),
		);
	}

	/** Entries in the order that the owner chose. */
	private static function in_order( $type ) {
		$posts = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => 1000, 'orderby' => 'title', 'order' => 'ASC' ) );
		$place = array();
		foreach ( $posts as $i => $p ) {
			$n               = WBWFO_Records::get( $p->ID, 'position' );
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
				$by[ (int) WBWFO_Records::get( $id, 'section' ) ][] = $d;
			}
		}
		$only = array_filter( array_map( 'mb_strtolower', array_map( 'trim', $only ) ), 'strlen' );
		$out  = array();
		foreach ( self::in_order( self::SECTION ) as $s ) {
			if ( ! empty( $by[ $s ] ) && ( ! $only || in_array( mb_strtolower( (string) WBWFO_Records::get( $s, 'name' ) ), $only, true ) ) ) {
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
			return new WP_Error( 'wbwfo', $text, array( 'basket' => $text ) );
		};
		if ( ! $basket ) {
			return $fail( __( 'Your basket is empty. Choose a dish first.', 'wbw-restaurant-food-ordering' ) );
		}
		if ( count( $basket ) > self::MAX_LINES ) {
			return $fail( __( 'This order is very long. Please call us.', 'wbw-restaurant-food-ordering' ) );
		}
		$lines = array();
		$sum   = 0;
		foreach ( $basket as $l ) {
			$d = self::dish( $l['id'] );
			if ( ! $d ) {
				return $fail( __( 'A dish in your basket is not on the menu any more. Reload the page.', 'wbw-restaurant-food-ordering' ) );
			}
			if ( $d['sold'] ) {
				/* translators: %s: name of a dish */
				return $fail( sprintf( __( '%s is sold out. Please take it out of your basket.', 'wbw-restaurant-food-ordering' ), $d['name'] ) );
			}
			if ( $l['qty'] < 1 || $l['qty'] > self::MAX_QTY ) {
				/* translators: 1: name of a dish, 2: a number */
				return $fail( sprintf( __( '%1$s: choose a number from 1 to %2$s.', 'wbw-restaurant-food-ordering' ), $d['name'], self::MAX_QTY ) );
			}
			$unit = $d['price'];
			$with = array();
			if ( $d['sizes'] ) {
				$s = self::pick( $d['sizes'], $l['size'] );
				if ( ! $s ) {
					/* translators: %s: name of a dish */
					return $fail( sprintf( __( '%s: please choose a size.', 'wbw-restaurant-food-ordering' ), $d['name'] ) );
				}
				$unit   = $s[1];
				$with[] = $s[0];
			}
			foreach ( $d['groups'] as $i => $g ) {
				$o = self::pick( $g[1], isset( $l['groups'][ $i ] ) ? $l['groups'][ $i ] : null );
				if ( ! $o ) {
					/* translators: 1: name of a dish, 2: name of a choice */
					return $fail( sprintf( __( '%1$s: please choose %2$s.', 'wbw-restaurant-food-ordering' ), $d['name'], $g[0] ) );
				}
				$unit  += $o[1];
				$with[] = $g[0] . ': ' . $o[0];
			}
			foreach ( $l['extras'] as $name ) {
				$e = self::pick( $d['extras'], $name );
				if ( ! $e ) {
					/* translators: 1: name of a dish, 2: name of an extra */
					return $fail( sprintf( __( '%1$s: “%2$s” is not available any more. Reload the page.', 'wbw-restaurant-food-ordering' ), $d['name'], $name ) );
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
		return round( $n, (int) WBWFO_Kit::opt( 'decimals' ) );
	}

	/** Lines as text, for e-mails, the dashboard and the ticket. */
	private static function text( $lines ) {
		$out = '';
		foreach ( $lines as $l ) {
			$out .= $l['qty'] . ' × ' . $l['name'] . ( $l['with'] ? ' (' . implode( ', ', $l['with'] ) . ')' : '' ) . ' – ' . WBWFO_Kit::money( $l['sum'] ) . "\n" . ( '' !== $l['note'] ? '   “' . $l['note'] . "”\n" : '' );
		}
		return rtrim( $out );
	}

	/** Discount, fee and total. $area: from area(), for delivery. */
	private static function totals( $kind, $sum, $area = null ) {
		$off = 'pickup' === $kind ? self::round( $sum * (float) WBWFO_Kit::opt( 'pickup_off' ) / 100 ) : 0;
		$fee = 0;
		$min = (float) WBWFO_Kit::opt( 'pickup_min' );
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
			$v     = WBWFO_Records::all( $p->ID );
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
		return 'list' === WBWFO_Kit::opt( 'find' ) && self::areas();
	}

	/** The area of a postcode or a name; null when it is not delivered there. */
	public static function area( $code, $name = '' ) {
		$areas = self::areas();
		if ( ! $areas ) {
			return array( 'name' => '', 'fee' => (float) WBWFO_Kit::opt( 'fee' ), 'min' => (float) WBWFO_Kit::opt( 'min' ), 'free' => (float) WBWFO_Kit::opt( 'free' ), 'minutes' => 0 );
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
				return new WP_Error( 'wbwfo', __( 'Write hours like 17:00-22:00.', 'wbw-restaurant-food-ordering' ) );
			}
			$a    = (int) $m[1] * 60 + (int) $m[2];
			$b    = (int) $m[3] * 60 + ( isset( $m[4] ) ? (int) $m[4] : 0 );
			$over = $b <= $a && count( $parts ) - 1 === $i;
			if ( $a > 1439 || $b > 1440 || $a < $last || ( $b <= $a && ! $over ) || (int) $m[2] > 59 || ( isset( $m[4] ) && (int) $m[4] > 59 ) || ( $over && $i && $b > self::minutes( $out[0] ) ) ) {
				return new WP_Error( 'wbwfo', __( 'The hours must follow each other, like 11:30-14:30, 17:00-22:00.', 'wbw-restaurant-food-ordering' ) );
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
		return WBWFO_Kit::date( $m[1] ) && WBWFO_Kit::date( $to ) && $to >= $m[1] ? array( $m[1], $to ) : null;
	}

	private static function closed( $date ) {
		foreach ( array_filter( explode( "\n", (string) WBWFO_Kit::opt( 'closed' ) ) ) as $line ) {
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
			foreach ( array_filter( explode( ', ', (string) WBWFO_Kit::opt( 'day_' . gmdate( 'N', strtotime( $day . ' 12:00:00 UTC' ) ) ) ) ) as $part ) {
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
		$all = get_option( 'wbwfo_store' );
		$all = is_array( $all ) ? $all : array();
		if ( null !== $value ) {
			$all[ $key ] = $value;
			update_option( 'wbwfo_store', $all, false );
		}
		return isset( $all[ $key ] ) ? $all[ $key ] : 0;
	}

	private static function paused() {
		return (int) self::board( 'pause' ) > time();
	}

	/** Minutes that the owner added for a busy evening. They end with the day. */
	private static function longer() {
		$x = self::board( 'longer' );
		return is_array( $x ) && WBWFO_Kit::today() === $x[1] ? (int) $x[0] : 0;
	}

	/** Orders for each time: "date bucket" => number. */
	private static function load( $from, $to, $skip = 0 ) {
		$out  = array();
		$step = (int) WBWFO_Kit::opt( 'step' );
		foreach ( get_posts( array( 'post_type' => self::ORDER, 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_wbwfo_date', 'value' => array( $from, $to ), 'compare' => 'BETWEEN' ) ) ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( $id !== $skip && in_array( WBWFO_Records::get( $id, 'status' ), array( 'new', 'accepted', 'ready', 'done' ), true ) ) {
				$key         = WBWFO_Records::get( $id, 'date' ) . ' ' . intdiv( self::minutes( (string) WBWFO_Records::get( $id, 'time' ) ), $step );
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
		$step  = max( 5, (int) WBWFO_Kit::opt( 'step' ) );
		$lead  = MINUTE_IN_SECONDS * ( (int) WBWFO_Kit::opt( 'delivery' === $kind ? 'bring' : 'prep' ) + $more + self::longer() );
		$pause = max( $now, (int) self::board( 'pause' ) );
		$first = $pause + $lead;
		$today = wp_date( 'Y-m-d', $now );
		$last  = self::shift( $today, (int) WBWFO_Kit::opt( 'ahead' ) );
		$most  = (int) WBWFO_Kit::opt( 'most' );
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
		if ( $out['open'] && WBWFO_Kit::opt( 'asap' ) ) {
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
		$n = WBWFO_Kit::days_to( $date );
		return 0 === $n ? __( 'Today', 'wbw-restaurant-food-ordering' ) : ( 1 === $n ? __( 'Tomorrow', 'wbw-restaurant-food-ordering' ) : WBWFO_Kit::day( $date, 'l, ' . get_option( 'date_format' ) ) );
	}

	/** "Today, 18:30" */
	private static function when( $date, $time ) {
		return $date && $time ? self::day_name( $date ) . ', ' . WBWFO_Kit::hour( $time ) : '';
	}

	/** Times for the page. Shows nothing about other orders. */
	public static function ajax_times() {
		nocache_headers();
		$kind = 'delivery' === WBWFO_Kit::get( 'kind' ) ? 'delivery' : 'pickup';
		$area = 'delivery' === $kind ? self::area( WBWFO_Kit::get( 'postcode' ), WBWFO_Kit::get( 'area' ) ) : null;
		$t    = self::times( $kind, $area ? $area['minutes'] : 0 );
		$days = array();
		foreach ( $t['days'] as $date => $list ) {
			$times = array();
			foreach ( $list as $time ) {
				$times[] = array( $date . ' ' . $time, WBWFO_Kit::hour( $time ) );
			}
			$days[] = array( self::day_name( $date ), $times );
		}
		$sold = array();
		foreach ( self::in_order( self::DISH ) as $id ) {
			if ( self::sold( $id ) ) {
				$sold[] = $id;
			}
		}
		wp_send_json( array( 'ok' => true, 'asap' => $t['asap'] ? WBWFO_Kit::hour( $t['asap'][1] ) : '', 'days' => $days, 'now' => self::now_text(), 'tone' => $t['open'] ? 'good' : 'plain', 'sold' => $sold ) );
	}

	/** One line about the kitchen: open, paused or closed. */
	private static function now_text() {
		$kinds = self::offered();
		$t     = self::times( $kinds[0] );
		if ( self::paused() ) {
			return __( 'We take no orders for now, because the kitchen is very busy.', 'wbw-restaurant-food-ordering' ) . ( $t['days'] ? ' ' . __( 'You can order for later.', 'wbw-restaurant-food-ordering' ) : '' );
		}
		if ( $t['open'] ) {
			$say = array();
			foreach ( $kinds as $kind ) {
				/* translators: 1: Pickup or Delivery, 2: number of minutes */
				$say[] = sprintf( __( '%1$s in about %2$s min', 'wbw-restaurant-food-ordering' ), self::kinds()[ $kind ], number_format_i18n( (int) WBWFO_Kit::opt( 'delivery' === $kind ? 'bring' : 'prep' ) + self::longer() ) );
			}
			return __( 'Open now.', 'wbw-restaurant-food-ordering' ) . ' ' . implode( ' · ', $say );
		}
		if ( ! $t['days'] ) {
			return __( 'We are closed and take no orders at the moment.', 'wbw-restaurant-food-ordering' );
		}
		$date = key( $t['days'] );
		/* translators: %s: day and time */
		return sprintf( __( 'Closed now. You can order for later, from %s.', 'wbw-restaurant-food-ordering' ), self::when( $date, $t['days'][ $date ][0] ) );
	}

	/* ------------------------------------------------------------ the page */

	public static function shortcodes() {
		return array(
			'wbw_food_ordering' => array(
				'title'    => __( 'WBW Food Ordering', 'wbw-restaurant-food-ordering' ),
				'about'    => __( 'Your menu with a basket and the order form.', 'wbw-restaurant-food-ordering' ),
				'icon'     => 'cart',
				'words'    => array( 'food', 'restaurant', 'order', 'delivery', 'pickup' ),
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_food_ordering kind="pickup" title="Order and collect"]', '[wbw_food_ordering section="Pizza, Drinks" columns="2"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-restaurant-food-ordering' ), __( 'Type none to hide it.', 'wbw-restaurant-food-ordering' ) ),
					'kind'    => array( __( 'Only pickup or only delivery', 'wbw-restaurant-food-ordering' ), '', self::kinds() ),
					'section' => array( __( 'Only these sections', 'wbw-restaurant-food-ordering' ), __( 'For example: Pizza, Drinks', 'wbw-restaurant-food-ordering' ) ),
					'columns' => array( __( 'Dishes next to each other', 'wbw-restaurant-food-ordering' ), '', array( '1' => '1', '2' => '2' ) ),
				),
			),
		);
	}

	/** Pickup, delivery or both, as the owner chose. */
	private static function offered( $only = '' ) {
		$all  = array_values( array_intersect( array_keys( self::kinds() ), (array) WBWFO_Kit::opt( 'kinds' ) ) );
		$all  = $all ? $all : array( 'pickup' );
		return in_array( $only, $all, true ) ? array( $only ) : $all;
	}

	private static function ways( $kind ) {
		$list = array_values( array_filter( array_map( 'trim', explode( "\n", (string) WBWFO_Kit::opt( 'pay_' . $kind ) ) ), 'strlen' ) );
		return $list ? $list : array( __( 'Cash', 'wbw-restaurant-food-ordering' ) );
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
		$title = WBWFO_Kit::title( $a['title'], WBWFO_Kit::opt( 'title' ) );
		$kinds = self::offered( $a['kind'] );
		$cols  = in_array( $a['columns'], array( '1', '2' ), true ) ? $a['columns'] : WBWFO_Kit::opt( 'columns' );
		$dec   = (int) WBWFO_Kit::opt( 'decimals' );
		$areas = self::areas();
		$data  = array(
			'dec'    => $dec,
			'off'    => (float) WBWFO_Kit::opt( 'pickup_off' ),
			'min'    => (float) WBWFO_Kit::opt( 'pickup_min' ),
			'areas'  => $areas,
			'list'   => (bool) self::by_list(),
			'usual'  => $areas ? null : self::area( '' ),
			'ways'   => array( 'pickup' => self::ways( 'pickup' ), 'delivery' => self::ways( 'delivery' ) ),
			'max'    => self::MAX_QTY,
			'store'  => 'wbwfo:' . get_current_blog_id(),
		);
		$out   = WBWFO_Kit::open( 'wbwfo-order', $tree ? array( 'order' => $data ) : array() ) . $title;
		if ( ! $tree ) {
			return $out . '<p class="wbwfo-none">' . esc_html__( 'There is nothing to order yet.', 'wbw-restaurant-food-ordering' ) . '</p>' . WBWFO_Kit::hint( __( 'Add a section and a dish with a price under Food Orders, or check the section names of this block.', 'wbw-restaurant-food-ordering' ) ) . WBWFO_Kit::close();
		}
		$ids = array();
		foreach ( $tree as $list ) {
			$ids = array_merge( $ids, wp_list_pluck( $list, 'id' ) );
		}
		update_meta_cache( 'post', array_filter( array_map( 'get_post_thumbnail_id', $ids ) ) );

		$back  = WBWFO_Forms::back( 'order' );
		$typed = $back ? $back['values'] : array();
		$wrong = $back ? $back['wrong'] : array();
		$level = $title ? 3 : 2;
		$t     = self::times( $kinds[0] );
		$out  .= '<p class="wbwfo-now' . ( $t['open'] ? ' is-open' : '' ) . '" data-now>' . esc_html( self::now_text() ) . '</p>';

		$before  = '<div class="wbwfo-shop"><div class="wbwfo-food">' . self::nav( $n, $tree );
		foreach ( $tree as $s => $list ) {
			$before .= self::section( $n, $s, $list, $level, $cols, $typed );
		}
		$note    = WBWFO_Kit::opt( 'note' );
		$before .= ( '' !== $note ? '<p class="wbwfo-note">' . nl2br( esc_html( $note ) ) . '</p>' : '' ) . '</div>';
		$before .= '<aside class="wbwfo-basket" id="wbwfo-b' . $n . '" data-field="basket" aria-label="' . esc_attr__( 'Your basket', 'wbw-restaurant-food-ordering' ) . '" tabindex="-1"><h' . $level . '>' . esc_html__( 'Your basket', 'wbw-restaurant-food-ordering' ) . '</h' . $level . '><div data-basket><p>' . esc_html__( 'Type how many you want next to each dish. Then fill in the form below. You see the total before the order is sent.', 'wbw-restaurant-food-ordering' ) . '</p></div><p class="wbwfo-err"' . ( isset( $wrong['basket'] ) ? '' : ' hidden' ) . '>' . esc_html( isset( $wrong['basket'] ) ? $wrong['basket'] : '' ) . '</p><a class="wbwfo-btn" data-go hidden href="#wbwfo-c' . $n . '">' . esc_html__( 'Go to checkout', 'wbw-restaurant-food-ordering' ) . '</a></aside>';
		$before .= '<p class="wbwfo-float" data-float hidden><a class="wbwfo-btn" href="#wbwfo-b' . $n . '"><span data-count></span><span>' . esc_html__( 'View basket', 'wbw-restaurant-food-ordering' ) . '</span><span data-sum></span></a></p></div>';
		$before .= '<h' . $level . ' class="wbwfo-check" id="wbwfo-c' . $n . '" tabindex="-1">' . esc_html__( 'Checkout', 'wbw-restaurant-food-ordering' ) . '</h' . $level . '>';
		$before .= self::kind_choice( $kinds, isset( $typed['kind'] ) ? $typed['kind'] : $kinds[0], isset( $wrong['kind'] ) ? $wrong['kind'] : '' );
		$before .= self::when_choice( $t, isset( $typed['when'] ) ? $typed['when'] : '', isset( $wrong['when'] ) ? $wrong['when'] : '' );

		// Without JavaScript the total is shown first and the order is sent with the second click.
		$seen = '';
		if ( $back && ! $back['ok'] ) {
			$sum  = self::bill( $typed );
			$seen = is_wp_error( $sum ) ? '' : (string) $sum['total'];
		}
		$out .= WBWFO_Forms::render(
			'order',
			array(),
			array( 'basket' => '', 'seen' => $seen ),
			array(
				'before' => $before,
				'after'  => '<div class="wbwfo-last" data-last></div>',
				'more'   => WBWFO_Kit::whatsapp( __( 'Hello, I have a question about my order.', 'wbw-restaurant-food-ordering' ) ),
			)
		);
		return $out . WBWFO_Kit::close();
	}

	private static function nav( $n, $tree ) {
		if ( count( $tree ) < 2 ) {
			return '';
		}
		$out = '<nav class="wbwfo-nav" aria-label="' . esc_attr__( 'Sections', 'wbw-restaurant-food-ordering' ) . '"><ul role="list">';
		foreach ( array_keys( $tree ) as $s ) {
			$out .= '<li><a href="#wbwfo-s' . $n . '-' . $s . '">' . esc_html( WBWFO_Records::get( $s, 'name' ) ) . '</a></li>';
		}
		return $out . '</ul></nav>';
	}

	private static function section( $n, $s, $list, $level, $cols, $typed ) {
		$about = (string) WBWFO_Records::get( $s, 'about' );
		$out   = '<section class="wbwfo-section" id="wbwfo-s' . $n . '-' . $s . '"><h' . $level . '>' . esc_html( WBWFO_Records::get( $s, 'name' ) ) . '</h' . $level . '>' . ( '' !== $about ? '<p>' . nl2br( esc_html( $about ) ) . '</p>' : '' ) . '<ul class="wbwfo-dishes is-' . (int) $cols . '" role="list">';
		foreach ( $list as $d ) {
			$out .= self::card( $n, $d, $level + 1, isset( $typed['d'][ $d['id'] ] ) && is_array( $typed['d'][ $d['id'] ] ) ? $typed['d'][ $d['id'] ] : array() );
		}
		return $out . '</ul></section>';
	}

	private static function plus( $price ) {
		return $price > 0 ? ' <b>+' . esc_html( WBWFO_Kit::money( $price ) ) . '</b>' : '';
	}

	/** One dish with its choices. The same fields work without JavaScript. */
	private static function card( $n, $d, $level, $typed ) {
		$id    = $d['id'];
		$about = (string) WBWFO_Records::get( $id, 'about' );
		$thumb = WBWFO_Kit::opt( 'photos' ) ? (int) get_post_thumbnail_id( $id ) : 0;
		$name  = 'wbwfo[d][' . $id . ']';
		$dom   = 'wbwfo-d' . $n . '-' . $id;
		$marks = '';
		foreach ( array_intersect_key( self::diets(), array_flip( array_filter( (array) WBWFO_Records::get( $id, 'diet' ) ) ) ) as $label ) {
			$marks .= '<li>' . esc_html( $label ) . '</li>';
		}
		$has   = WBWFO_Kit::opt( 'contain' ) && WBWFO_Records::get( $id, 'allergens' ) ? WBWFO_Records::show( $id, 'allergens' ) : '';
		$from  = $d['sizes'] ? min( wp_list_pluck( $d['sizes'], 1 ) ) : $d['price'];
		/* translators: %s: lowest price */
		$cost  = $d['sizes'] && count( $d['sizes'] ) > 1 ? sprintf( __( 'from %s', 'wbw-restaurant-food-ordering' ), WBWFO_Kit::money( $from ) ) : WBWFO_Kit::money( $from );
		$out   = '<li class="wbwfo-dish' . ( $d['sold'] ? ' is-sold' : '' ) . '" data-dish="' . esc_attr( wp_json_encode( $d ) ) . '">';
		$out  .= '<div class="wbwfo-top-d">' . ( $thumb ? '<div class="wbwfo-pic">' . wp_get_attachment_image( $thumb, 'medium', false, array( 'alt' => '', 'sizes' => '110px' ) ) . '</div>' : '' ) . '<div class="wbwfo-what"><h' . $level . '>' . esc_html( $d['name'] ) . '</h' . $level . '>';
		$out  .= '' !== $about ? '<p class="wbwfo-about">' . nl2br( esc_html( $about ) ) . '</p>' : '';
		$out  .= $marks ? '<ul class="wbwfo-marks" role="list">' . $marks . '</ul>' : '';
		/* translators: %s: list of allergens */
		$out  .= '' !== $has ? '<p class="wbwfo-contains">' . esc_html( sprintf( __( 'Contains: %s', 'wbw-restaurant-food-ordering' ), $has ) ) . '</p>' : '';
		$out  .= '<p class="wbwfo-cost"><b>' . esc_html( $cost ) . '</b> <span data-sold' . ( $d['sold'] ? '' : ' hidden' ) . '>' . WBWFO_Kit::badge( __( 'Sold out', 'wbw-restaurant-food-ordering' ), 'plain' ) . '</span></p></div></div>';
		if ( $d['sold'] ) {
			return $out . '</li>';
		}
		$qty = '<span class="wbwfo-qty"><label for="' . $dom . '-q">' . esc_html__( 'Number', 'wbw-restaurant-food-ordering' ) . '<span class="wbwfo-sr"> – ' . esc_html( $d['name'] ) . '</span></label><input type="text" inputmode="numeric" id="' . $dom . '-q" name="' . $name . '[qty]" value="' . esc_attr( isset( $typed['qty'] ) && is_scalar( $typed['qty'] ) ? $typed['qty'] : '' ) . '" maxlength="2" autocomplete="off" data-qty></span><button type="button" class="wbwfo-btn" data-add hidden></button>';
		if ( ! $d['sizes'] && ! $d['groups'] && ! $d['extras'] ) {
			return $out . '<div class="wbwfo-buy">' . $qty . '</div></li>';
		}
		$radio = static function ( $legend, $list, $field, $now, $size, $attr ) use ( $name ) {
			$out = '<fieldset><legend>' . esc_html( $legend ) . '</legend><div class="wbwfo-chips">';
			foreach ( $list as $i => $o ) {
				$out .= '<label class="wbwfo-chip"><input type="radio" name="' . esc_attr( $name . $field ) . '" value="' . esc_attr( $o[0] ) . '" ' . $attr . checked( '' !== $now ? $now === $o[0] : 0 === $i, true, false ) . '> <span>' . esc_html( $o[0] ) . ( $size ? ' <b>' . esc_html( WBWFO_Kit::money( $o[1] ) ) . '</b>' : self::plus( $o[1] ) ) . '</span></label>';
			}
			return $out . '</div></fieldset>';
		};
		$in    = $d['sizes'] ? $radio( __( 'Size', 'wbw-restaurant-food-ordering' ), $d['sizes'], '[size]', isset( $typed['size'] ) ? (string) $typed['size'] : '', true, 'data-size' ) : '';
		foreach ( $d['groups'] as $i => $g ) {
			$in .= $radio( $g[0], $g[1], '[groups][' . $i . ']', isset( $typed['groups'][ $i ] ) ? (string) $typed['groups'][ $i ] : '', false, 'data-group="' . $i . '"' );
		}
		if ( $d['extras'] ) {
			$in .= '<fieldset><legend>' . esc_html__( 'Extras', 'wbw-restaurant-food-ordering' ) . '</legend><div class="wbwfo-chips">';
			foreach ( $d['extras'] as $e ) {
				$in .= '<label class="wbwfo-chip"><input type="checkbox" name="' . esc_attr( $name ) . '[extras][]" value="' . esc_attr( $e[0] ) . '" data-extra' . checked( isset( $typed['extras'] ) && in_array( $e[0], (array) $typed['extras'], true ), true, false ) . '> <span>' . esc_html( $e[0] ) . self::plus( $e[1] ) . '</span></label>';
			}
			$in .= '</div></fieldset>';
		}
		$in .= '<p class="wbwfo-wish"><label for="' . $dom . '-n">' . esc_html__( 'Wish for this dish (optional)', 'wbw-restaurant-food-ordering' ) . '</label><input type="text" id="' . $dom . '-n" name="' . $name . '[note]" maxlength="120" autocomplete="off" value="' . esc_attr( isset( $typed['note'] ) && is_scalar( $typed['note'] ) ? $typed['note'] : '' ) . '" data-note></p>';
		return $out . '<details class="wbwfo-buy"' . ( empty( $typed['qty'] ) ? '' : ' open' ) . '><summary>' . esc_html__( 'Choose', 'wbw-restaurant-food-ordering' ) . '<span class="wbwfo-sr"> – ' . esc_html( $d['name'] ) . '</span></summary><div class="wbwfo-pick-d">' . $in . '<div class="wbwfo-buy">' . $qty . '</div></div></details></li>';
	}

	private static function kind_choice( $kinds, $now, $wrong ) {
		if ( 1 === count( $kinds ) ) {
			return '<input type="hidden" name="wbwfo[kind]" value="' . esc_attr( $kinds[0] ) . '" data-kind>';
		}
		$off  = (float) WBWFO_Kit::opt( 'pickup_off' );
		$out  = '<div class="wbwfo-f" data-field="kind"><fieldset><legend>' . esc_html__( 'How do you want it?', 'wbw-restaurant-food-ordering' ) . '</legend><div class="wbwfo-chips is-big">';
		foreach ( $kinds as $k ) {
			$out .= '<label class="wbwfo-chip"><input type="radio" name="wbwfo[kind]" value="' . esc_attr( $k ) . '" data-kind' . checked( $now, $k, false ) . '> <span>' . esc_html( self::kinds()[ $k ] ) . ( 'pickup' === $k && $off > 0 ? ' <b>−' . esc_html( WBWFO_Kit::show( array( 'type' => 'number' ), WBWFO_Kit::opt( 'pickup_off' ) ) ) . ' %</b>' : '' ) . '</span></label>';
		}
		return $out . '</div></fieldset><p class="wbwfo-err"' . ( $wrong ? '' : ' hidden' ) . '>' . esc_html( $wrong ) . '</p></div>';
	}

	private static function when_choice( $t, $now, $wrong ) {
		$id  = 'wbwfo-w' . self::$count;
		$out = '<div class="wbwfo-f wbwfo-when" data-field="when"><label for="' . $id . '">' . esc_html__( 'When?', 'wbw-restaurant-food-ordering' ) . '</label><div class="wbwfo-two-s" data-when><select id="' . $id . '" name="wbwfo[when]">';
		if ( $t['asap'] ) {
			/* translators: %s: time */
			$out .= '<option value="asap">' . esc_html( __( 'As soon as possible', 'wbw-restaurant-food-ordering' ) . ' (' . sprintf( __( 'about %s', 'wbw-restaurant-food-ordering' ), WBWFO_Kit::hour( $t['asap'][1] ) ) . ')' ) . '</option>';
		}
		foreach ( $t['days'] as $date => $list ) {
			$out .= '<optgroup label="' . esc_attr( self::day_name( $date ) ) . '">';
			foreach ( $list as $time ) {
				$out .= '<option value="' . esc_attr( $date . ' ' . $time ) . '"' . selected( $now, $date . ' ' . $time, false ) . '>' . esc_html( self::when( $date, $time ) ) . '</option>';
			}
			$out .= '</optgroup>';
		}
		if ( ! $t['asap'] && ! $t['days'] ) {
			$out .= '<option value="">' . esc_html__( 'No times are free', 'wbw-restaurant-food-ordering' ) . '</option>';
		}
		return $out . '</select></div><p class="wbwfo-err"' . ( $wrong ? '' : ' hidden' ) . '>' . esc_html( $wrong ) . '</p></div>';
	}

	/* ------------------------------------------------------------ sending an order */

	public static function forms() {
		$codes = array();
		foreach ( self::by_list() ? self::areas() : array() as $a ) {
			$codes[ $a['name'] ] = $a['name'];
		}
		$both   = count( self::offered() ) > 1 ? __( 'Only for delivery.', 'wbw-restaurant-food-ordering' ) : '';
		$fields = array(
			'name'     => array( 'type' => 'text', 'label' => __( 'Your name', 'wbw-restaurant-food-ordering' ), 'required' => true, 'max' => 100, 'auto' => 'name' ),
			'phone'    => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-restaurant-food-ordering' ), 'required' => true ),
			'email'    => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-restaurant-food-ordering' ), 'required' => (bool) WBWFO_Kit::opt( 'need_email' ), 'help' => WBWFO_Kit::opt( 'need_email' ) ? '' : __( 'Optional. For news about your order.', 'wbw-restaurant-food-ordering' ) ),
			'address'  => array( 'type' => 'text', 'label' => __( 'Street and house number', 'wbw-restaurant-food-ordering' ), 'max' => 200, 'auto' => 'street-address', 'help' => $both ),
			'postcode' => array( 'type' => 'text', 'label' => __( 'Postcode', 'wbw-restaurant-food-ordering' ), 'max' => 20, 'auto' => 'postal-code', 'help' => $both ),
			'area'     => array( 'type' => 'choice', 'label' => __( 'Area', 'wbw-restaurant-food-ordering' ), 'options' => $codes, 'help' => $both ),
			'city'     => array( 'type' => 'text', 'label' => __( 'Town', 'wbw-restaurant-food-ordering' ), 'max' => 100, 'auto' => 'address-level2', 'help' => $both ),
			'pay'      => array( 'type' => 'choice', 'label' => __( 'You pay on the spot with', 'wbw-restaurant-food-ordering' ), 'required' => true, 'empty' => false, 'options' => array() ),
			'message'  => array( 'type' => 'area', 'label' => __( 'Anything else? (optional)', 'wbw-restaurant-food-ordering' ), 'rows' => 2, 'max' => 500, 'help' => __( 'For example the floor or the name on the bell.', 'wbw-restaurant-food-ordering' ) ),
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
		if ( ! WBWFO_Kit::opt( 'city_ask' ) ) {
			unset( $fields['city'] );
		}
		if ( ! in_array( 'delivery', self::offered(), true ) ) {
			unset( $fields['address'], $fields['postcode'], $fields['area'], $fields['city'] );
			$fields['message']['help'] = '';
		}
		return array(
			'order'  => array( 'button' => WBWFO_Kit::opt( 'button' ), 'fields' => $fields, 'prepare' => array( __CLASS__, 'prepare' ), 'check' => array( __CLASS__, 'check' ), 'call' => array( __CLASS__, 'order' ) ),
			'cancel' => array( 'button' => __( 'Cancel order', 'wbw-restaurant-food-ordering' ), 'fields' => array(), 'consent' => false, 'call' => array( __CLASS__, 'cancel' ) ),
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
			$text = __( 'Choose pickup or delivery.', 'wbw-restaurant-food-ordering' );
			return new WP_Error( 'wbwfo', $text, array( 'kind' => $text ) );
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
				$text = __( 'We do not deliver to this address. You can call us or choose pickup.', 'wbw-restaurant-food-ordering' );
				return new WP_Error( 'wbwfo', $text, array( self::by_list() ? 'area' : 'postcode' => $text ) );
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
			return array( 'basket' => sprintf( __( 'The smallest order is %s. Please add something.', 'wbw-restaurant-food-ordering' ), WBWFO_Kit::money( $bill['min'] ) ) );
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
			$text = __( 'We take no orders at the moment. Please call us.', 'wbw-restaurant-food-ordering' );
		} else {
			$date = key( $t['days'] );
			/* translators: %s: day and time */
			$text = sprintf( __( 'This time is not possible any more. The next one is %s. Please choose again.', 'wbw-restaurant-food-ordering' ), self::when( $date, $t['days'][ $date ][0] ) );
		}
		return new WP_Error( 'wbwfo', $text, array( 'when' => $text ) );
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
			$text = null === $seen ? __( 'Please check your order. Nothing has been sent yet.', 'wbw-restaurant-food-ordering' ) : __( 'The prices have changed since you opened this page. Please check your order.', 'wbw-restaurant-food-ordering' );
			/* translators: %s: text of the button */
			return new WP_Error( 'wbwfo', $text . "\n\n" . self::text( $bill['lines'] ) . "\n" . rtrim( WBWFO_Kit::lines( self::amounts( $bill ) ) ) . "\n\n" . ( null === $seen ? sprintf( __( 'If everything is right, press “%s” again at the end of the form.', 'wbw-restaurant-food-ordering' ), WBWFO_Kit::opt( 'button' ) ) : __( 'Reload the page to see the new prices.', 'wbw-restaurant-food-ordering' ) ) );
		}
		$lock = WBWFO_Kit::lock( 'order' );
		if ( ! $lock ) {
			return new WP_Error( 'wbwfo', __( 'Many people are ordering right now. Please send it again.', 'wbw-restaurant-food-ordering' ) );
		}
		$time = self::take( $bill['kind'], $bill['area'] ? $bill['area']['minutes'] : 0, $when );
		if ( is_wp_error( $time ) ) {
			WBWFO_Kit::unlock( $lock );
			return $time;
		}
		$money = static function ( $n ) {
			return $n > 0 ? (string) $n : '';
		};
		$id = WBWFO_Records::add(
			self::ORDER,
			array(
				'number'   => self::next_number(),
				'status'   => WBWFO_Kit::opt( 'auto' ) ? 'accepted' : 'new',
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
		WBWFO_Kit::unlock( $lock );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwfo', __( 'Your order could not be saved. Please call us.', 'wbw-restaurant-food-ordering' ) );
		}
		update_post_meta( $id, '_wbwfo_basket', wp_slash( wp_json_encode( self::basket( $raw ) ) ) );
		$page = isset( $_POST['wbwfo_page'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['wbwfo_page'] ) ), '' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WBWFO_Forms checked the nonce.
		if ( $page ) {
			update_post_meta( $id, '_wbwfo_home', remove_query_arg( array( 'wbwfo_back', 'wbwfo_order' ), $page ) );
		}
		WBWFO_Kit::mail( WBWFO_Kit::team(), __( 'New order', 'wbw-restaurant-food-ordering' ) . ' ' . WBWFO_Kit::name( $id ) . ' – {site}', self::mail_text( $id ) . "\n" . __( 'Order board:', 'wbw-restaurant-food-ordering' ) . ' ' . self::board_url() . "\n", array(), (string) WBWFO_Records::get( $id, 'email' ) );
		if ( WBWFO_Kit::opt( 'send_copy' ) ) {
			self::tell( $id, WBWFO_Records::get( $id, 'status' ), true );
		}
		return array( 'message' => WBWFO_Kit::opt( 'thanks' ), 'url' => add_query_arg( 'wbwfo_sent', 1, self::link( $id ) ) );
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
			return array( __( 'Total', 'wbw-restaurant-food-ordering' ) => WBWFO_Kit::money( (float) $v['total'] ) );
		}
		$out = array( __( 'Dishes', 'wbw-restaurant-food-ordering' ) => WBWFO_Kit::money( (float) $v['subtotal'] ) );
		if ( (float) $v['discount'] > 0 ) {
			$out[ __( 'Discount', 'wbw-restaurant-food-ordering' ) ] = WBWFO_Kit::money( -1 * (float) $v['discount'] );
		}
		if ( 'delivery' === $v['kind'] ) {
			$out[ __( 'Delivery', 'wbw-restaurant-food-ordering' ) ] = (float) $v['fee'] > 0 ? WBWFO_Kit::money( (float) $v['fee'] ) : __( 'free', 'wbw-restaurant-food-ordering' );
		}
		$out[ __( 'Total', 'wbw-restaurant-food-ordering' ) ] = WBWFO_Kit::money( (float) $v['total'] );
		return $out;
	}

	private static function address( $v ) {
		return implode( ', ', array_filter( array( $v['address'], trim( $v['postcode'] . ' ' . $v['city'] ) ), 'strlen' ) );
	}

	private static function mail_text( $id ) {
		$v     = WBWFO_Records::all( $id );
		$kinds = self::kinds();
		return WBWFO_Kit::lines(
			array(
				__( 'Order', 'wbw-restaurant-food-ordering' ) => $v['number'],
				$kinds[ $v['kind'] ]         => ( $v['asap'] ? __( 'as soon as possible, about', 'wbw-restaurant-food-ordering' ) . ' ' : '' ) . WBWFO_Kit::day( $v['date'] ) . ', ' . WBWFO_Kit::hour( $v['time'] ),
			)
		) . "\n" . $v['items'] . "\n\n" . WBWFO_Kit::lines(
			( '' === $v['total'] ? array() : self::amounts( $v ) ) + array(
				__( 'You pay on the spot with', 'wbw-restaurant-food-ordering' ) => $v['pay'],
			)
		) . "\n" . WBWFO_Kit::lines(
			array(
				__( 'Name', 'wbw-restaurant-food-ordering' )          => $v['name'],
				__( 'Phone', 'wbw-restaurant-food-ordering' )         => $v['phone'],
				__( 'Address', 'wbw-restaurant-food-ordering' )       => 'delivery' === $v['kind'] ? self::address( $v ) : '',
				__( 'Delivery area', 'wbw-restaurant-food-ordering' ) => 'delivery' === $v['kind'] ? $v['area'] : '',
				__( 'Message', 'wbw-restaurant-food-ordering' )       => $v['message'],
			)
		);
	}

	/** Tells the guest. Returns what the dashboard says about it. */
	public static function tell( $id, $what, $always = false ) {
		$v    = WBWFO_Records::all( $id );
		$home = 'delivery' === $v['kind'];
		$text = array(
			'new'       => array( __( 'We received your order', 'wbw-restaurant-food-ordering' ), __( 'Thank you for your order. We will look at it in a moment. The page of your order shows when we accept it.', 'wbw-restaurant-food-ordering' ) ),
			'accepted'  => array( __( 'We are making your order', 'wbw-restaurant-food-ordering' ), __( 'We accepted your order and are making it for you.', 'wbw-restaurant-food-ordering' ) ),
			'ready'     => $home ? array( __( 'Your order is on the way', 'wbw-restaurant-food-ordering' ), __( 'Your order is on the way to you.', 'wbw-restaurant-food-ordering' ) ) : array( __( 'Your order is ready', 'wbw-restaurant-food-ordering' ), __( 'Your order is ready. You can pick it up now.', 'wbw-restaurant-food-ordering' ) ),
			'rejected'  => array( __( 'About your order', 'wbw-restaurant-food-ordering' ), __( 'We are sorry, we cannot make your order.', 'wbw-restaurant-food-ordering' ) ),
			'cancelled' => array( __( 'Your order is cancelled', 'wbw-restaurant-food-ordering' ), __( 'Your order is cancelled.', 'wbw-restaurant-food-ordering' ) ),
		);
		if ( ! isset( $text[ $what ] ) || ! $v['email'] || ( ! $always && ! WBWFO_Kit::opt( 'tell' ) ) ) {
			return '';
		}
		/* translators: %s: name of the guest */
		$body  = sprintf( __( 'Hello %s,', 'wbw-restaurant-food-ordering' ), $v['name'] ) . "\n\n" . $text[ $what ][1] . "\n\n" . ( '' !== $v['extra'] ? $v['extra'] . "\n\n" : '' ) . self::mail_text( $id );
		$place = trim( (string) WBWFO_Kit::opt( 'pickup_place' ) );
		$body .= WBWFO_Kit::lines( array( __( 'Pick it up here', 'wbw-restaurant-food-ordering' ) => $home ? '' : $place, __( 'Questions? Call us', 'wbw-restaurant-food-ordering' ) => WBWFO_Kit::opt( 'call' ) ) );
		$body .= "\n" . __( 'The page of your order:', 'wbw-restaurant-food-ordering' ) . "\n" . self::link( $id ) . "\n\n{site}\n{url}\n";
		if ( ! WBWFO_Kit::mail( $v['email'], $text[ $what ][0] . ' (' . $v['number'] . ') – {site}', $body, array(), WBWFO_Kit::team()[0] ) ) {
			return __( 'Saved, but this website could not send the e-mail to the guest.', 'wbw-restaurant-food-ordering' );
		}
		/* translators: %s: e-mail address */
		return sprintf( __( 'The guest was told by e-mail: %s', 'wbw-restaurant-food-ordering' ), $v['email'] );
	}

	/* ------------------------------------------------------------ the guest's own page */

	private static function secret( $id ) {
		$key = (string) get_post_meta( $id, '_wbwfo_secret', true );
		if ( '' === $key ) {
			$key = wp_generate_password( 32, false );
			update_post_meta( $id, '_wbwfo_secret', $key );
		}
		return $key;
	}

	/** The address where a guest sees the order. Nobody can guess it. */
	public static function link( $id ) {
		$home = (string) get_post_meta( $id, '_wbwfo_home', true );
		if ( '' === $home ) {
			$page = (int) self::board( 'page' );
			$home = $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : home_url( '/' );
		}
		return add_query_arg( 'wbwfo_order', self::secret( $id ), $home );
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
		$ids = get_posts( array( 'post_type' => self::ORDER, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wbwfo_secret', 'meta_value' => $key ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return $ids && hash_equals( (string) get_post_meta( $ids[0], '_wbwfo_secret', true ), $key ) ? $ids[0] : 0;
	}

	public static function private_page() {
		if ( '' !== WBWFO_Kit::get( 'wbwfo_order' ) ) {
			nocache_headers();
			header( 'Referrer-Policy: no-referrer' );
		}
	}

	/** One order is private, so search engines leave out that address. The page itself is not affected. */
	public static function robots( $robots ) {
		if ( '' !== WBWFO_Kit::get( 'wbwfo_order' ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	private static function own_page() {
		$key = WBWFO_Kit::get( 'wbwfo_order' );
		if ( '' === $key ) {
			return '';
		}
		$id   = self::by_key( $key );
		$home = WBWFO_Kit::address();
		if ( ! $id ) {
			return WBWFO_Kit::open() . '<p class="wbwfo-say is-bad">' . esc_html__( 'This order does not exist any more.', 'wbw-restaurant-food-ordering' ) . '</p><p><a href="' . esc_url( $home ) . '">' . esc_html__( 'Make a new order', 'wbw-restaurant-food-ordering' ) . '</a></p>' . WBWFO_Kit::close();
		}
		$out  = WBWFO_Kit::open( 'wbwfo-own', array( 'own' => $key, 'store' => 'wbwfo:' . get_current_blog_id(), 'sent' => '' !== WBWFO_Kit::get( 'wbwfo_sent' ) ? 1 : 0, 'home' => $home ) );
		$out .= '<h2 class="wbwfo-title">' . esc_html__( 'Your order', 'wbw-restaurant-food-ordering' ) . ' ' . esc_html( WBWFO_Records::get( $id, 'number' ) ) . '</h2>';
		if ( '' !== WBWFO_Kit::get( 'wbwfo_sent' ) && '' !== (string) WBWFO_Kit::opt( 'thanks' ) ) {
			$out .= '<p class="wbwfo-say is-good wbwfo-noprint">' . nl2br( esc_html( WBWFO_Kit::opt( 'thanks' ) ) ) . '</p>';
		}
		$again = (string) get_post_meta( $id, '_wbwfo_basket', true );
		$out  .= '<div data-look="' . esc_attr( self::mark( $id ) ) . '" aria-live="polite">' . self::sheet( $id ) . '</div>';
		$out  .= '<p class="wbwfo-acts">' . WBWFO_Kit::print_button( __( 'Print order', 'wbw-restaurant-food-ordering' ) ) . ( $again ? '<button type="button" class="wbwfo-btn is-quiet" data-again="' . esc_attr( $again ) . '" hidden>' . esc_html__( 'Order this again', 'wbw-restaurant-food-ordering' ) . '</button>' : '' ) . WBWFO_Kit::whatsapp( __( 'Hello, I have a question about my order', 'wbw-restaurant-food-ordering' ) . ' ' . WBWFO_Records::get( $id, 'number' ) ) . '<a href="' . esc_url( $home ) . '">' . esc_html__( 'Back to the menu', 'wbw-restaurant-food-ordering' ) . '</a></p>';
		return $out . WBWFO_Kit::close();
	}

	/** Changes whenever the guest must see something new. */
	private static function mark( $id ) {
		return md5( wp_json_encode( array_intersect_key( WBWFO_Records::all( $id ), array_flip( array( 'status', 'date', 'time', 'extra', 'items', 'total' ) ) ) ) );
	}

	private static function may_cancel( $id ) {
		return WBWFO_Kit::opt( 'self' ) && 'new' === WBWFO_Records::get( $id, 'status' );
	}

	/** The state, the time and the bill. */
	private static function sheet( $id ) {
		$v    = WBWFO_Records::all( $id );
		$home = 'delivery' === $v['kind'];
		$s    = $v['status'];
		$out  = '<div class="wbwfo-sheet">';
		if ( in_array( $s, array( 'rejected', 'cancelled' ), true ) ) {
			$out .= '<p class="wbwfo-say is-bad"><strong>' . esc_html( 'rejected' === $s ? __( 'We are sorry, we cannot make this order.', 'wbw-restaurant-food-ordering' ) : __( 'This order is cancelled.', 'wbw-restaurant-food-ordering' ) ) . '</strong></p>';
		} else {
			$steps = array(
				'new'      => array( __( 'Sent', 'wbw-restaurant-food-ordering' ), __( 'We will look at your order in a moment.', 'wbw-restaurant-food-ordering' ) ),
				'accepted' => array( __( 'In the kitchen', 'wbw-restaurant-food-ordering' ), __( 'We accepted your order.', 'wbw-restaurant-food-ordering' ) ),
				'ready'    => $home ? array( __( 'On the way', 'wbw-restaurant-food-ordering' ), __( 'Your order is on the way to you.', 'wbw-restaurant-food-ordering' ) ) : array( __( 'Ready', 'wbw-restaurant-food-ordering' ), __( 'You can pick up your order now.', 'wbw-restaurant-food-ordering' ) ),
				'done'     => array( $home ? __( 'Delivered', 'wbw-restaurant-food-ordering' ) : __( 'Picked up', 'wbw-restaurant-food-ordering' ), __( 'Enjoy your meal!', 'wbw-restaurant-food-ordering' ) ),
			);
			$out  .= '<ol class="wbwfo-steps">';
			$past  = true;
			foreach ( $steps as $key => $step ) {
				$out .= '<li class="' . ( $key === $s ? 'is-now' : ( $past ? 'is-past' : '' ) ) . '"' . ( $key === $s ? ' aria-current="step"' : '' ) . '><span>' . esc_html( $step[0] ) . '</span></li>';
				$past = $key === $s ? false : $past;
			}
			$out .= '</ol><p class="wbwfo-big-s"><strong>' . esc_html( $steps[ $s ][1] ) . '</strong>';
			if ( 'done' !== $s ) {
				/* translators: %s: time */
				$out .= ' <span>' . esc_html( $home ? __( 'Delivery:', 'wbw-restaurant-food-ordering' ) : __( 'Pickup:', 'wbw-restaurant-food-ordering' ) ) . ' <b>' . esc_html( ( $v['asap'] ? sprintf( __( 'about %s', 'wbw-restaurant-food-ordering' ), WBWFO_Kit::hour( $v['time'] ) ) : self::when( $v['date'], $v['time'] ) ) ) . '</b></span>';
			}
			$out .= '</p>';
		}
		$out .= '' !== $v['extra'] ? '<p class="wbwfo-say">' . nl2br( esc_html( $v['extra'] ) ) . '</p>' : '';
		$out .= '<div class="wbwfo-bill"><p>' . nl2br( esc_html( $v['items'] ) ) . '</p>' . ( '' === $v['total'] ? '' : '<ul class="wbwfo-lines">' );
		foreach ( '' === $v['total'] ? array() : self::amounts( $v ) as $label => $text ) {
			$out .= '<li' . ( __( 'Total', 'wbw-restaurant-food-ordering' ) === $label ? ' class="is-sum"' : '' ) . '><span>' . esc_html( $label ) . '</span><span>' . esc_html( $text ) . '</span></li>';
		}
		$out .= ( '' === $v['total'] ? '' : '</ul>' ) . '</div>';
		$out .= WBWFO_Kit::facts(
			array(
				__( 'You pay on the spot with', 'wbw-restaurant-food-ordering' )       => $v['pay'],
				__( 'Name', 'wbw-restaurant-food-ordering' )                           => $v['name'],
				__( 'Delivery to', 'wbw-restaurant-food-ordering' )                    => $home ? self::address( $v ) : '',
				__( 'Pick it up here', 'wbw-restaurant-food-ordering' )                => $home ? '' : WBWFO_Kit::opt( 'pickup_place' ),
				__( 'Message', 'wbw-restaurant-food-ordering' )                        => $v['message'],
			),
			'is-box'
		);
		$call = (string) WBWFO_Kit::opt( 'call' );
		$out .= $call ? '<p>' . esc_html__( 'Questions? Call us', 'wbw-restaurant-food-ordering' ) . ': <a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $call ) ) . '">' . esc_html( $call ) . '</a></p>' : '';
		if ( self::may_cancel( $id ) ) {
			$out .= '<div class="wbwfo-noprint">' . WBWFO_Forms::render( 'cancel', array(), array( 'key' => self::secret( $id ) ), array( 'sure' => __( 'Cancel this order?', 'wbw-restaurant-food-ordering' ), 'quiet' => true ) ) . '</div>';
		}
		return $out . '</div>';
	}

	/** The guest's page asks here whether something changed. */
	public static function ajax_look() {
		nocache_headers();
		$id = self::by_key( WBWFO_Kit::get( 'key' ) );
		if ( ! $id ) {
			wp_send_json( array( 'ok' => false ) );
		}
		$mark = self::mark( $id );
		$end  = in_array( WBWFO_Records::get( $id, 'status' ), array( 'done', 'rejected', 'cancelled' ), true );
		wp_send_json( array( 'ok' => true, 'mark' => $mark, 'end' => $end, 'html' => WBWFO_Kit::get( 'mark' ) === $mark ? '' : self::sheet( $id ) ) );
	}

	public static function cancel( $v, $raw ) {
		$id = self::by_key( isset( $raw['key'] ) ? $raw['key'] : '' );
		if ( ! $id || ! self::may_cancel( $id ) ) {
			return new WP_Error( 'wbwfo', __( 'This order cannot be cancelled here any more. Please call us.', 'wbw-restaurant-food-ordering' ) );
		}
		WBWFO_Records::set( $id, 'status', 'cancelled' );
		WBWFO_Kit::mail( WBWFO_Kit::team(), __( 'Cancelled by the guest', 'wbw-restaurant-food-ordering' ) . ': ' . WBWFO_Kit::name( $id ) . ' – {site}', self::mail_text( $id ) );
		self::tell( $id, 'cancelled' );
		return array( 'message' => __( 'Your order is cancelled.', 'wbw-restaurant-food-ordering' ), 'url' => self::link( $id ) );
	}

	/* ------------------------------------------------------------ dashboard: saving and lists */

	public static function saved( $id, $type, $v, $old ) {
		if ( self::DISH === $type ) {
			if ( 'today' === $v['status'] && 'today' !== $old['status'] ) {
				update_post_meta( $id, '_wbwfo_sold_on', WBWFO_Kit::today() );
			}
			$bad = array();
			foreach ( self::priced( $v['sizes'] ) as $s ) {
				if ( null === $s[1] ) {
					$bad[] = $s[0];
				}
			}
			if ( $bad ) {
				/* translators: %s: names of sizes */
				return sprintf( __( 'These sizes have no price, so guests do not see them: %s. Write them like this: Small: 8.50', 'wbw-restaurant-food-ordering' ), implode( ', ', $bad ) );
			}
			if ( '' === $v['price'] && '' === $v['sizes'] ) {
				return __( 'This dish has no price yet, so guests cannot order it.', 'wbw-restaurant-food-ordering' );
			}
			if ( count( self::groups( $v['groups'] ) ) < count( array_filter( explode( "\n", $v['groups'] ) ) ) ) {
				return __( 'A line with choices cannot be read. Write it like this: Side: Fries / Rice / Salad +1.50', 'wbw-restaurant-food-ordering' );
			}
			return '';
		}
		if ( self::ORDER !== $type || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		$new = '' === (string) $old['date'];
		if ( '' === $v['number'] ) {
			$lock = WBWFO_Kit::lock( 'order' );
			WBWFO_Records::change( $id, array( 'number' => self::next_number() ) );
			WBWFO_Kit::unlock( $lock );
		}
		return $new || $v['status'] !== $old['status'] ? self::tell( $id, $v['status'] ) : '';
	}

	public static function row_actions( $actions, $post ) {
		$go = static function ( $what, $args, $label ) use ( $post ) {
			return '<a href="' . esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'wbwfo_' . $what, 'id' => $post->ID ) + $args, admin_url( 'admin-post.php' ) ), 'wbwfo_' . $what ) ) . '"' . ( 'ticket' === $what ? ' target="_blank" rel="noopener"' : '' ) . '>' . esc_html( $label ) . '</a>';
		};
		if ( 'publish' === $post->post_status && self::DISH === $post->post_type ) {
			if ( self::sold( $post->ID ) ) {
				$actions['wbwfo_sold'] = $go( 'sold', array( 'to' => 'available' ), __( 'Available again', 'wbw-restaurant-food-ordering' ) );
			} else {
				$actions['wbwfo_sold'] = $go( 'sold', array( 'to' => 'today' ), __( 'Sold out today', 'wbw-restaurant-food-ordering' ) );
			}
		}
		if ( 'publish' === $post->post_status && self::ORDER === $post->post_type ) {
			$actions['wbwfo_ticket'] = $go( 'ticket', array(), __( 'Kitchen ticket', 'wbw-restaurant-food-ordering' ) );
			$actions['wbwfo_page']   = '<a target="_blank" rel="noopener" href="' . esc_url( self::link( $post->ID ) ) . '">' . esc_html__( 'Page of the guest', 'wbw-restaurant-food-ordering' ) . '</a>';
		}
		return $actions;
	}

	private static function may( $what ) {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-restaurant-food-ordering' ), 403 );
		}
		check_admin_referer( 'wbwfo_' . $what );
	}

	private static function back_with( $text, $url = '' ) {
		if ( $text ) {
			set_transient( 'wbwfo_notes_' . get_current_user_id(), array( 'more' => $text ), 5 * MINUTE_IN_SECONDS );
		}
		wp_safe_redirect( $url ? $url : ( wp_get_referer() ? wp_get_referer() : self::board_url() ) );
		exit;
	}

	public static function do_sold() {
		self::may( 'sold' );
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in may().
		$to = 'available' === WBWFO_Kit::get( 'to' ) ? 'available' : 'today';
		if ( self::DISH !== get_post_type( $id ) ) {
			self::back_with( '' );
		}
		WBWFO_Records::set( $id, 'status', $to );
		update_post_meta( $id, '_wbwfo_sold_on', WBWFO_Kit::today() );
		self::back_with( WBWFO_Kit::name( $id ) . ': ' . WBWFO_Records::show( $id, 'status' ), admin_url( 'edit.php?post_type=' . self::DISH ) );
	}

	/* ------------------------------------------------------------ dishes of WBW Restaurant Menu */

	/** Dishes of the other plugin that are not here yet. It does not have to be active. */
	private static function others() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the type may not be registered.
		$ids  = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'wbwrm_dish' AND post_status = 'publish' ORDER BY ID LIMIT 1000" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$have = $ids ? $wpdb->get_col( $wpdb->prepare( "SELECT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = '_wbwfo_from' AND p.post_type = %s", self::DISH ) ) : array();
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
			echo '<div class="alignleft actions"><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwfo_copy' ), 'wbwfo_copy' ) ) . '">' . esc_html( sprintf( _n( 'Copy %s dish from WBW Restaurant Menu', 'Copy %s dishes from WBW Restaurant Menu', $n, 'wbw-restaurant-food-ordering' ), number_format_i18n( $n ) ) ) . '</a></div>';
		}
	}

	public static function do_copy() {
		self::may( 'copy' );
		$mine = array();
		foreach ( WBWFO_Kit::posts( self::SECTION ) as $id => $name ) {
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
			$name = '' === $name ? __( 'Dishes', 'wbw-restaurant-food-ordering' ) : $name;
			$key  = mb_strtolower( $name );
			if ( ! isset( $mine[ $key ] ) ) {
				$made = WBWFO_Records::add( self::SECTION, array( 'name' => $name, 'position' => $s ? $get( 'position', $s ) : '', 'about' => $s ? $get( 'about', $s ) : '' ) );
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
			$id                  = WBWFO_Records::add( self::DISH, $values );
			if ( is_wp_error( $id ) ) {
				continue;
			}
			update_post_meta( $id, '_wbwfo_from', $from );
			$thumb = (int) get_post_meta( $from, '_thumbnail_id', true );
			if ( $thumb ) {
				set_post_thumbnail( $id, $thumb );
			}
			++$n;
			$bare += self::dish( $id ) || 'hidden' === $values['status'] ? 0 : 1;
		}
		/* translators: %s: number of dishes */
		$text = sprintf( _n( '%s dish was copied.', '%s dishes were copied.', $n, 'wbw-restaurant-food-ordering' ), number_format_i18n( $n ) );
		if ( $bare ) {
			/* translators: %s: number of dishes */
			$text .= ' ' . sprintf( _n( '%s of them has no price yet, so guests cannot order it.', '%s of them have no price yet, so guests cannot order them.', $bare, 'wbw-restaurant-food-ordering' ), number_format_i18n( $bare ) );
		}
		self::back_with( $text, admin_url( 'edit.php?post_type=' . self::DISH ) );
	}

	/* ------------------------------------------------------------ the order board */

	private static function board_url() {
		return admin_url( 'edit.php?post_type=' . self::ORDER . '&page=wbwfo-board' );
	}

	public static function board_menu() {
		self::$hook = add_submenu_page( 'edit.php?post_type=' . self::ORDER, __( 'Order board', 'wbw-restaurant-food-ordering' ), __( 'Order board', 'wbw-restaurant-food-ordering' ), 'edit_others_posts', 'wbwfo-board', array( __CLASS__, 'board_page' ), 0 );
	}

	public static function board_assets( $hook ) {
		if ( $hook === self::$hook ) {
			wp_enqueue_style( 'wbwfo-admin', WBWFO_URL . 'assets/admin.css', array(), WBWFO_VERSION );
			wp_enqueue_style( 'wbwfo-app' );
			wp_enqueue_script( 'wbwfo-app' );
		}
	}

	/** Orders with some states, the earliest first. $day: only this day. */
	private static function orders( $states, $day = '' ) {
		$meta = array( array( 'key' => '_wbwfo_status', 'value' => $states, 'compare' => 'IN' ) );
		if ( $day ) {
			$meta[] = array( 'key' => '_wbwfo_date', 'value' => $day );
		}
		$out = array();
		foreach ( get_posts( array( 'post_type' => self::ORDER, 'post_status' => 'publish', 'numberposts' => 300, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'DESC', 'meta_query' => $meta ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			$out[] = array( 'id' => $id ) + WBWFO_Records::all( $id );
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
		$note = get_transient( 'wbwfo_notes_' . get_current_user_id() );
		echo '<div class="wrap wbwfo-boardpage"><h1 class="wp-heading-inline">' . esc_html__( 'Order board', 'wbw-restaurant-food-ordering' ) . '</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::ORDER ) ) . '">' . esc_html__( 'Type an order', 'wbw-restaurant-food-ordering' ) . '</a><hr class="wp-header-end">';
		if ( is_array( $note ) && ! empty( $note['more'] ) ) {
			delete_transient( 'wbwfo_notes_' . get_current_user_id() );
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $note['more'] ) . '</p></div>';
		}
		echo '<div data-board="' . esc_url( wp_nonce_url( admin_url( 'admin-ajax.php?action=wbwfo_board' ), 'wbwfo_board' ) ) . '"><p class="wbwfo-boardbar"><button type="button" class="button" data-sound aria-pressed="false">' . esc_html__( 'Sound for new orders', 'wbw-restaurant-food-ordering' ) . '</button> <span role="status" data-live data-lost="' . esc_attr__( 'No connection. New orders are not shown. Check your internet.', 'wbw-restaurant-food-ordering' ) . '" data-new="' . esc_attr__( 'New order!', 'wbw-restaurant-food-ordering' ) . '"></span></p><div data-boardhtml>';
		echo self::board_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
		echo '</div></div></div>';
	}

	public static function ajax_board() {
		if ( ! current_user_can( 'edit_others_posts' ) || ! check_ajax_referer( 'wbwfo_board', false, false ) ) {
			wp_send_json( array( 'ok' => false ), 403 );
		}
		nocache_headers();
		wp_send_json( array( 'ok' => true, 'html' => self::board_html() ) );
	}

	private static function board_html() {
		$today = WBWFO_Kit::today();
		$done  = self::orders( array( 'done' ), $today );
		$open  = self::orders( array( 'new', 'accepted', 'ready' ) );
		$sum   = array_sum( array_map( 'floatval', wp_list_pluck( $done, 'total' ) ) );
		$here  = wp_list_filter( $open, array( 'date' => $today ) );
		$out   = '<ul class="wbwfo-tiles"><li><strong>' . esc_html( number_format_i18n( count( $here ) + count( $done ) ) ) . '</strong> ' . esc_html__( 'orders for today', 'wbw-restaurant-food-ordering' ) . '</li><li><strong>' . esc_html( WBWFO_Kit::money( $sum + array_sum( array_map( 'floatval', wp_list_pluck( $here, 'total' ) ) ) ) ) . '</strong> ' . esc_html__( 'sales today', 'wbw-restaurant-food-ordering' ) . '</li><li class="wbwfo-kitchen' . ( self::paused() ? ' is-off' : '' ) . '">' . self::kitchen() . '</li></ul>';
		$out  .= '<div class="wbwfo-columns">';
		foreach ( array( 'new', 'accepted', 'ready' ) as $s ) {
			$list = wp_list_filter( $open, array( 'status' => $s ) );
			$out .= '<section class="is-' . $s . '"><h2>' . esc_html( self::states()[ $s ] ) . ' <span>' . esc_html( number_format_i18n( count( $list ) ) ) . '</span></h2>';
			foreach ( $list as $o ) {
				$out .= self::ticket_card( $o );
			}
			$out .= ( $list ? '' : '<p class="wbwfo-nothing">' . esc_html__( 'Nothing here.', 'wbw-restaurant-food-ordering' ) . '</p>' ) . '</section>';
		}
		$out .= '</div>';
		$end  = array_merge( $done, self::orders( array( 'rejected', 'cancelled' ), $today ) );
		if ( $end ) {
			$out .= '<details class="wbwfo-ended"><summary>' . esc_html__( 'Finished today', 'wbw-restaurant-food-ordering' ) . ' (' . esc_html( number_format_i18n( count( $end ) ) ) . ')</summary><ul>';
			foreach ( $end as $o ) {
				$out .= '<li><a href="' . esc_url( admin_url( 'post.php?action=edit&post=' . $o['id'] ) ) . '">' . esc_html( $o['number'] . ' – ' . $o['name'] ) . '</a> <span class="wbwfo-state is-' . esc_attr( $o['status'] ) . '">' . esc_html( self::states()[ $o['status'] ] ) . '</span> ' . esc_html( WBWFO_Kit::hour( $o['time'] ) . ( '' === $o['total'] ? '' : ' · ' . WBWFO_Kit::money( $o['total'] ) ) ) . '</li>';
			}
			$out .= '</ul></details>';
		}
		return $out;
	}

	private static function form_start( $what, $class = '' ) {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $class ) . '"><input type="hidden" name="action" value="wbwfo_' . esc_attr( $what ) . '">' . wp_nonce_field( 'wbwfo_' . $what, '_wpnonce', false, false );
	}

	/** Pause and longer times. */
	private static function kitchen() {
		$out = '<strong>' . esc_html( self::paused() ? __( 'Paused', 'wbw-restaurant-food-ordering' ) : __( 'Taking orders', 'wbw-restaurant-food-ordering' ) ) . '</strong> ';
		if ( self::paused() ) {
			/* translators: %s: time */
			return $out . '<span>' . esc_html( sprintf( __( 'until %s', 'wbw-restaurant-food-ordering' ), wp_date( get_option( 'time_format' ), (int) self::board( 'pause' ) ) ) ) . '</span>' . self::form_start( 'pause' ) . '<button class="button button-primary" name="pause" value="0">' . esc_html__( 'Take orders again', 'wbw-restaurant-food-ordering' ) . '</button></form>';
		}
		$out .= self::form_start( 'pause' ) . '<label>' . esc_html__( 'Pause', 'wbw-restaurant-food-ordering' ) . ' <select name="pause">';
		foreach ( array( '30' => '30 min', '60' => '1 h', '120' => '2 h', 'day' => __( 'until midnight', 'wbw-restaurant-food-ordering' ) ) as $k => $label ) {
			$out .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $label ) . '</option>';
		}
		$out .= '</select></label> <button class="button">' . esc_html__( 'Pause', 'wbw-restaurant-food-ordering' ) . '</button></form>' . self::form_start( 'pause' ) . '<label>' . esc_html__( 'Busy: add', 'wbw-restaurant-food-ordering' ) . ' <select name="longer">';
		foreach ( array( 0, 10, 15, 20, 30, 45, 60, 90 ) as $m ) {
			$out .= '<option value="' . $m . '"' . selected( self::longer(), $m, false ) . '>' . $m . ' min</option>';
		}
		return $out . '</select></label> <button class="button">' . esc_html__( 'Set', 'wbw-restaurant-food-ordering' ) . '</button></form>';
	}

	private static function ticket_card( $o ) {
		$home = 'delivery' === $o['kind'];
		$late = 'ready' !== $o['status'] && self::stamp( $o['date'], self::minutes( $o['time'] ) ) < time();
		$day  = WBWFO_Kit::today() === $o['date'] ? '' : WBWFO_Kit::day( $o['date'], 'D, j M' ) . ' ';
		$out  = '<article class="wbwfo-o" data-o="' . (int) $o['id'] . '" data-s="' . esc_attr( $o['status'] ) . '"><header><strong>' . esc_html( $o['number'] ) . '</strong> <span class="wbwfo-kind is-' . esc_attr( $o['kind'] ) . '">' . esc_html( self::kinds()[ $o['kind'] ] ) . '</span><time class="' . ( $late ? 'is-late' : '' ) . '">' . esc_html( $day . WBWFO_Kit::hour( $o['time'] ) ) . ( $o['asap'] ? '<small>' . esc_html__( 'as soon as possible', 'wbw-restaurant-food-ordering' ) . '</small>' : '' ) . '</time></header>';
		$out .= '<p class="wbwfo-items">' . nl2br( esc_html( $o['items'] ) ) . '</p>';
		$out .= '' !== $o['message'] ? '<p class="wbwfo-wishes">' . nl2br( esc_html( $o['message'] ) ) . '</p>' : '';
		$out .= '<p class="wbwfo-who"><b>' . esc_html( $o['name'] ) . '</b>' . ( $o['phone'] ? ' · <a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $o['phone'] ) ) . '">' . esc_html( $o['phone'] ) . '</a>' : '' ) . ( $home ? '<br>' . esc_html( self::address( $o ) . ( '' !== $o['area'] ? ' (' . $o['area'] . ')' : '' ) ) : '' ) . '</p>';
		$out .= '<p class="wbwfo-sum"><b>' . esc_html( '' === $o['total'] ? '' : WBWFO_Kit::money( $o['total'] ) ) . '</b> ' . esc_html( $o['pay'] ) . '</p><div class="wbwfo-do">';
		$form = self::form_start( 'state' ) . '<input type="hidden" name="id" value="' . (int) $o['id'] . '">';
		if ( 'new' === $o['status'] ) {
			$out .= $form . '<select name="in" aria-label="' . esc_attr__( 'Ready in', 'wbw-restaurant-food-ordering' ) . '"><option value="">' . esc_html( WBWFO_Kit::hour( $o['time'] ) ) . '</option>';
			foreach ( array( 10, 15, 20, 25, 30, 40, 50, 60, 75, 90, 120 ) as $m ) {
				/* translators: %s: number of minutes */
				$out .= '<option value="' . $m . '">' . esc_html( sprintf( __( 'in %s min', 'wbw-restaurant-food-ordering' ), $m ) ) . '</option>';
			}
			$out .= '</select> <button class="button button-primary" name="to" value="accepted">' . esc_html__( 'Accept', 'wbw-restaurant-food-ordering' ) . '</button></form>';
			$out .= '<details><summary>' . esc_html__( 'Reject', 'wbw-restaurant-food-ordering' ) . '</summary>' . $form . '<label>' . esc_html__( 'Reason for the guest (optional)', 'wbw-restaurant-food-ordering' ) . '<textarea name="extra" rows="2" maxlength="1000"></textarea></label><button class="button" name="to" value="rejected">' . esc_html__( 'Reject order', 'wbw-restaurant-food-ordering' ) . '</button></form></details>';
		} elseif ( 'accepted' === $o['status'] ) {
			$out .= $form . '<button class="button button-primary" name="to" value="ready">' . esc_html( $home ? __( 'On the way', 'wbw-restaurant-food-ordering' ) : __( 'Ready', 'wbw-restaurant-food-ordering' ) ) . '</button></form>';
		} else {
			$out .= $form . '<button class="button button-primary" name="to" value="done">' . esc_html( $home ? __( 'Delivered', 'wbw-restaurant-food-ordering' ) : __( 'Picked up', 'wbw-restaurant-food-ordering' ) ) . '</button></form>';
		}
		$out .= '<a class="button" target="_blank" rel="noopener" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwfo_ticket&id=' . $o['id'] ), 'wbwfo_ticket' ) ) . '">' . esc_html__( 'Ticket', 'wbw-restaurant-food-ordering' ) . '</a> <a class="wbwfo-open" href="' . esc_url( admin_url( 'post.php?action=edit&post=' . $o['id'] ) ) . '">' . esc_html__( 'Open', 'wbw-restaurant-food-ordering' ) . '<span class="screen-reader-text"> ' . esc_html( $o['number'] ) . '</span></a>';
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
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-restaurant-food-ordering' ), 403 );
		}
		if ( ! in_array( WBWFO_Records::get( $id, 'status' ), $steps[ $to ], true ) ) {
			/* translators: 1: order, 2: status */
			self::back_with( sprintf( __( '%1$s was changed by someone else: %2$s.', 'wbw-restaurant-food-ordering' ), WBWFO_Kit::name( $id ), WBWFO_Records::show( $id, 'status' ) ), self::board_url() );
		}
		if ( 'accepted' === $to && $in ) {
			$at = (int) ceil( ( time() + $in * MINUTE_IN_SECONDS ) / 60 ) * 60;
			WBWFO_Records::set( $id, 'date', wp_date( 'Y-m-d', $at ) );
			WBWFO_Records::set( $id, 'time', wp_date( 'H:i', $at ) );
		}
		if ( '' !== $x ) {
			WBWFO_Records::set( $id, 'extra', $x );
		}
		WBWFO_Records::set( $id, 'status', $to );
		self::back_with( WBWFO_Kit::name( $id ) . ': ' . self::states()[ $to ] . '. ' . self::tell( $id, $to ), self::board_url() );
	}

	public static function do_pause() {
		self::may( 'pause' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in may().
		if ( isset( $_POST['longer'] ) ) {
			self::board( 'longer', array( min( 600, absint( $_POST['longer'] ) ), WBWFO_Kit::today() ) );
		} elseif ( isset( $_POST['pause'] ) ) {
			$p = sanitize_key( $_POST['pause'] );
			self::board( 'pause', 'day' === $p ? self::stamp( self::shift( WBWFO_Kit::today(), 1 ), 0 ) : ( absint( $p ) ? time() + MINUTE_IN_SECONDS * min( 1440, absint( $p ) ) : 0 ) );
		}
		// phpcs:enable
		self::back_with( '', self::board_url() );
	}

	/** A narrow page for a receipt printer or any other printer. */
	public static function do_ticket() {
		self::may( 'ticket' );
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in may().
		if ( self::ORDER !== get_post_type( $id ) ) {
			wp_die( esc_html__( 'This order does not exist any more.', 'wbw-restaurant-food-ordering' ), 404 );
		}
		$v = WBWFO_Records::all( $id );
		nocache_headers();
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo '<!DOCTYPE html><html ' . get_language_attributes() . '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . esc_html( WBWFO_Kit::name( $id ) ) . '</title><style>@page{margin:4mm}body{box-sizing:border-box;width:72mm;max-width:100%;margin:0 auto;padding:2mm;color:#000;background:#fff;font:13px/1.4 system-ui,sans-serif;overflow-wrap:anywhere}h1{margin:0;font-size:26px}h2{margin:2px 0 0;font-size:18px}p{margin:8px 0;padding:8px 0 0;border-top:1px dashed #000}.i{font-size:16px;font-weight:600}.w{font-size:15px;font-weight:700}table{width:100%;border-top:1px dashed #000}td:last-child{text-align:right}tr:last-child td{font-size:17px;font-weight:700}@media print{button{display:none}}</style></head><body>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<h1>' . esc_html( $v['number'] ) . '</h1><h2>' . esc_html( self::kinds()[ $v['kind'] ] . ' ' . WBWFO_Kit::hour( $v['time'] ) ) . '</h2><div>' . esc_html( WBWFO_Kit::day( $v['date'] ) . ( $v['asap'] ? ' · ' . __( 'as soon as possible', 'wbw-restaurant-food-ordering' ) : '' ) ) . '</div>';
		echo '<p class="i">' . nl2br( esc_html( $v['items'] ) ) . '</p>' . ( '' !== $v['message'] ? '<p class="w">' . nl2br( esc_html( $v['message'] ) ) . '</p>' : '' );
		if ( '' !== $v['total'] ) {
			echo '<table>';
			foreach ( self::amounts( $v ) as $label => $text ) {
				echo '<tr><td>' . esc_html( $label ) . '</td><td>' . esc_html( $text ) . '</td></tr>';
			}
			echo '</table>';
		}
		echo '<p><b>' . esc_html( $v['pay'] ) . '</b></p><p>' . esc_html( $v['name'] ) . '<br>' . esc_html( $v['phone'] ) . ( 'delivery' === $v['kind'] ? '<br><b>' . esc_html( self::address( $v ) ) . '</b><br>' . esc_html( $v['area'] ) : '' ) . '</p>';
		echo '<button type="button" onclick="window.print()">' . esc_html__( 'Print', 'wbw-restaurant-food-ordering' ) . '</button><script>window.addEventListener("load",function(){window.print()})</script></body></html>';
		exit;
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::show( array( 'columns' => '1' ) );
	}

	public static function steps() {
		return array(
			array( __( 'Set your currency and times', 'wbw-restaurant-food-ordering' ), __( 'Choose the currency on the Menu tab, and type your hours on the Times tab.', 'wbw-restaurant-food-ordering' ) ),
			array( __( 'Add your dishes', 'wbw-restaurant-food-ordering' ), __( 'Add sections first, then dishes with price, sizes, choices and extras. If you use WBW Restaurant Menu, copy its dishes with one click on the Dishes screen.', 'wbw-restaurant-food-ordering' ) ),
			array( __( 'Add delivery areas', 'wbw-restaurant-food-ordering' ), __( 'Food Orders → Delivery areas: postcodes, fee and smallest order. Only pickup? Untick Delivery on the Orders tab.', 'wbw-restaurant-food-ordering' ) ),
			array( __( 'Show the menu', 'wbw-restaurant-food-ordering' ), __( 'Add the “WBW Food Ordering” block or the shortcode to a page. Send yourself a test order.', 'wbw-restaurant-food-ordering' ) ),
			array( __( 'Keep the order board open', 'wbw-restaurant-food-ordering' ), __( 'Food Orders → Order board shows new orders by itself. Switch on the sound. Accept an order, mark it as ready and print its ticket there.', 'wbw-restaurant-food-ordering' ) ),
			array( __( 'Too busy?', 'wbw-restaurant-food-ordering' ), __( 'Pause the orders or add minutes on the order board. Mark a dish as sold out today on the Dishes screen.', 'wbw-restaurant-food-ordering' ) ),
		);
	}
}
