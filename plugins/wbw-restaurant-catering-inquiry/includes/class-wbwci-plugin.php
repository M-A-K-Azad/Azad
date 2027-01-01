<?php
/**
 * Catering inquiries: event, date, guests, service, budget and menu wishes, packages with an estimate, quotes and an event overview.
 *
 * @package WBWCI
 */

defined( 'ABSPATH' ) || exit;

class WBWCI_Plugin {

	const ASK  = 'wbwci_inquiry';
	const PACK = 'wbwci_package';

	private static $hook  = '';
	private static $packs = null;

	public static function init() {
		add_action( 'wbwci_cron', array( __CLASS__, 'remind' ) );
		if ( is_admin() ) {
			add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ), 22 );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		}
		add_action( 'save_post_' . self::PACK, array( __CLASS__, 'forget' ) );
	}

	public static function forget() {
		self::$packs = null;
	}

	public static function menu() {
		return __( 'Catering', 'wbw-restaurant-catering-inquiry' );
	}

	public static function icon() {
		return 'dashicons-carrot';
	}

	public static function about() {
		return __( 'Catering requests with packages, an estimate, quotes, deposits and an overview of your events.', 'wbw-restaurant-catering-inquiry' );
	}

	public static function colours() {
		return array( '#9d174d', __( 'Celebration Berry', 'wbw-restaurant-catering-inquiry' ) );
	}

	public static function presets() {
		return array(
			__( 'Sage', 'wbw-restaurant-catering-inquiry' )      => array( '#3f6212', '#fbfdf7', '#1a2410' ),
			__( 'Terracotta', 'wbw-restaurant-catering-inquiry' ) => array( '#c2410c', '#fffaf5', '#2b1608' ),
			__( 'Champagne', 'wbw-restaurant-catering-inquiry' )  => array( '#a16207', '#fffdf5', '#292108' ),
			__( 'Midnight', 'wbw-restaurant-catering-inquiry' )   => array( '#f9a8d4', '#1e1b2e', '#f8f7fb' ),
		);
	}

	/** Covered serving dishes, for a package without a picture. */
	public static function drawing() {
		return '<svg class="wbwci-car" viewBox="0 0 120 60" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M14 46h92M22 46a38 30 0 0 1 76 0M60 16v-4M55 12h10M34 34c4-6 10-10 17-11"/></g></svg>';
	}

	/* ------------------------------------------------------------ words */

	public static function services() {
		return array(
			'delivery' => __( 'Delivery', 'wbw-restaurant-catering-inquiry' ),
			'staffed'  => __( 'Delivery with serving staff', 'wbw-restaurant-catering-inquiry' ),
			'pickup'   => __( 'Pick-up at the restaurant', 'wbw-restaurant-catering-inquiry' ),
			'venue'    => __( 'At our restaurant', 'wbw-restaurant-catering-inquiry' ),
		);
	}

	/** The services the owner offers. */
	private static function offered() {
		$on  = (array) WBWCI_Kit::opt( 'services' );
		$all = array_intersect_key( self::services(), array_flip( $on ) );
		return $all ? $all : self::services();
	}

	/** Services that take the food to the guest, so an address is needed. */
	private static function away( $service ) {
		return in_array( $service, array( 'delivery', 'staffed' ), true );
	}

	private static function statuses() {
		return array(
			'new'      => __( 'New', 'wbw-restaurant-catering-inquiry' ),
			'answered' => __( 'Contacted', 'wbw-restaurant-catering-inquiry' ),
			'quote'    => __( 'Quote sent', 'wbw-restaurant-catering-inquiry' ),
			'booked'   => __( 'Booked', 'wbw-restaurant-catering-inquiry' ),
			'done'     => __( 'Catered', 'wbw-restaurant-catering-inquiry' ),
			'lost'     => __( 'Not booked', 'wbw-restaurant-catering-inquiry' ),
		);
	}

	private static function diets() {
		return array(
			'vegetarian' => __( 'Vegetarian choice', 'wbw-restaurant-catering-inquiry' ),
			'vegan'      => __( 'Vegan choice', 'wbw-restaurant-catering-inquiry' ),
			'gluten'     => __( 'Gluten-free choice', 'wbw-restaurant-catering-inquiry' ),
			'halal'      => __( 'Halal', 'wbw-restaurant-catering-inquiry' ),
			'kosher'     => __( 'Kosher', 'wbw-restaurant-catering-inquiry' ),
			'nuts'       => __( 'Without nuts', 'wbw-restaurant-catering-inquiry' ),
		);
	}

	private static function weekdays() {
		return array(
			'1' => __( 'Monday', 'wbw-restaurant-catering-inquiry' ),
			'2' => __( 'Tuesday', 'wbw-restaurant-catering-inquiry' ),
			'3' => __( 'Wednesday', 'wbw-restaurant-catering-inquiry' ),
			'4' => __( 'Thursday', 'wbw-restaurant-catering-inquiry' ),
			'5' => __( 'Friday', 'wbw-restaurant-catering-inquiry' ),
			'6' => __( 'Saturday', 'wbw-restaurant-catering-inquiry' ),
			'7' => __( 'Sunday', 'wbw-restaurant-catering-inquiry' ),
		);
	}

	/** Lines of a setting as options: text => text. */
	private static function lines( $key ) {
		$list = array_filter( array_map( 'trim', explode( "\n", (string) WBWCI_Kit::opt( $key ) ) ), 'strlen' );
		return $list ? array_combine( $list, $list ) : array();
	}

	/* ------------------------------------------------------------ entries */

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$types = array(
			self::ASK  => array(
				'one'     => __( 'Inquiry', 'wbw-restaurant-catering-inquiry' ),
				'many'    => __( 'Inquiries', 'wbw-restaurant-catering-inquiry' ),
				'title'   => array( 'name', 'kind' ),
				'glue'    => ' – ',
				'add'     => true,
				'csv'     => 'export',
				'intro'   => __( 'Inquiries come from the form. You can also add one yourself, for example after a call.', 'wbw-restaurant-catering-inquiry' ),
				'groups'  => array(
					'work'   => __( 'Your work', 'wbw-restaurant-catering-inquiry' ),
					'event'  => __( 'Event', 'wbw-restaurant-catering-inquiry' ),
					'food'   => __( 'Food', 'wbw-restaurant-catering-inquiry' ),
					'person' => __( 'Guest', 'wbw-restaurant-catering-inquiry' ),
					'answer' => __( 'Answer', 'wbw-restaurant-catering-inquiry' ),
				),
				'columns' => array(
					'when'  => __( 'Event date', 'wbw-restaurant-catering-inquiry' ),
					'value' => __( 'Price', 'wbw-restaurant-catering-inquiry' ),
				),
				'fields'  => array(
					'status'   => array( 'group' => 'work', 'type' => 'choice', 'label' => __( 'Status', 'wbw-restaurant-catering-inquiry' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'options' => self::statuses() ),
					'staff'    => array( 'group' => 'work', 'type' => 'user', 'label' => __( 'Looked after by', 'wbw-restaurant-catering-inquiry' ), 'empty' => __( 'Nobody yet', 'wbw-restaurant-catering-inquiry' ), 'column' => true, 'filter' => true, 'help' => __( 'Editors and administrators of this website.', 'wbw-restaurant-catering-inquiry' ) ),
					'follow'   => array( 'group' => 'work', 'type' => 'date', 'label' => __( 'Follow up on', 'wbw-restaurant-catering-inquiry' ) ),
					'quote'    => array( 'group' => 'work', 'type' => 'money', 'label' => __( 'Quoted price', 'wbw-restaurant-catering-inquiry' ), 'help' => __( 'The total you offer. It is in the answer to the guest.', 'wbw-restaurant-catering-inquiry' ) ),
					'deposit'  => array( 'group' => 'work', 'type' => 'money', 'label' => __( 'Deposit', 'wbw-restaurant-catering-inquiry' ) ),
					'paid'     => array( 'group' => 'work', 'type' => 'check', 'label' => __( 'Deposit paid', 'wbw-restaurant-catering-inquiry' ), 'text' => __( 'The deposit is paid', 'wbw-restaurant-catering-inquiry' ) ),
					'note'     => array( 'group' => 'work', 'type' => 'area', 'label' => __( 'Internal notes', 'wbw-restaurant-catering-inquiry' ), 'help' => __( 'The guest does not see them.', 'wbw-restaurant-catering-inquiry' ) ),
					'kind'     => array( 'group' => 'event', 'type' => 'text', 'label' => __( 'Event', 'wbw-restaurant-catering-inquiry' ), 'max' => 100, 'suggest' => true, 'filter' => true ),
					'date'     => array( 'group' => 'event', 'type' => 'date', 'label' => __( 'Date', 'wbw-restaurant-catering-inquiry' ), 'required' => true ),
					'time'     => array( 'group' => 'event', 'type' => 'time', 'label' => __( 'Starts at', 'wbw-restaurant-catering-inquiry' ) ),
					'until'    => array( 'group' => 'event', 'type' => 'time', 'label' => __( 'Ends at', 'wbw-restaurant-catering-inquiry' ) ),
					'guests'   => array( 'group' => 'event', 'type' => 'whole', 'label' => __( 'Guests', 'wbw-restaurant-catering-inquiry' ), 'required' => true, 'min' => 1, 'max' => 100000, 'column' => true ),
					'service'  => array( 'group' => 'event', 'type' => 'choice', 'label' => __( 'Service', 'wbw-restaurant-catering-inquiry' ), 'options' => self::services(), 'column' => true, 'filter' => true ),
					'address'  => array( 'group' => 'event', 'type' => 'area', 'label' => __( 'Address of the event', 'wbw-restaurant-catering-inquiry' ), 'max' => 500, 'rows' => 2 ),
					'package'  => array( 'group' => 'food', 'type' => 'post', 'post_type' => self::PACK, 'label' => __( 'Package', 'wbw-restaurant-catering-inquiry' ), 'empty' => __( 'None', 'wbw-restaurant-catering-inquiry' ), 'filter' => true ),
					'diets'    => array( 'group' => 'food', 'type' => 'text', 'label' => __( 'Dietary needs', 'wbw-restaurant-catering-inquiry' ), 'max' => 500 ),
					'menu'     => array( 'group' => 'food', 'type' => 'area', 'label' => __( 'Menu wishes', 'wbw-restaurant-catering-inquiry' ), 'max' => 3000 ),
					'budget'   => array( 'group' => 'food', 'type' => 'money', 'label' => __( 'Budget of the guest', 'wbw-restaurant-catering-inquiry' ) ),
					'estimate' => array( 'group' => 'food', 'type' => 'money', 'label' => __( 'Estimate shown to the guest', 'wbw-restaurant-catering-inquiry' ) ),
					'page'     => array( 'group' => 'food', 'type' => 'url', 'label' => __( 'Sent from this page', 'wbw-restaurant-catering-inquiry' ) ),
					'name'     => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Name', 'wbw-restaurant-catering-inquiry' ), 'required' => true ),
					'company'  => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Company or organisation', 'wbw-restaurant-catering-inquiry' ), 'max' => 120 ),
					'email'    => array( 'group' => 'person', 'type' => 'email', 'label' => __( 'E-mail', 'wbw-restaurant-catering-inquiry' ) ),
					'phone'    => array( 'group' => 'person', 'type' => 'tel', 'label' => __( 'Phone', 'wbw-restaurant-catering-inquiry' ), 'column' => true ),
				) + WBWCI_Forms::answer_fields(),
			),
			self::PACK => array(
				'one'     => __( 'Package', 'wbw-restaurant-catering-inquiry' ),
				'many'    => __( 'Packages', 'wbw-restaurant-catering-inquiry' ),
				'picture' => true,
				'csv'     => 'both',
				'intro'   => __( 'Guests can choose a package in the form and see an estimate: the price per person times the guests, with the fees from the settings.', 'wbw-restaurant-catering-inquiry' ),
				'fields'  => array(
					'price'    => array( 'type' => 'money', 'label' => __( 'Price per person', 'wbw-restaurant-catering-inquiry' ), 'required' => true, 'column' => true ),
					'min'      => array( 'type' => 'whole', 'label' => __( 'For at least', 'wbw-restaurant-catering-inquiry' ), 'unit' => __( 'guests', 'wbw-restaurant-catering-inquiry' ), 'min' => 1, 'max' => 100000, 'column' => __( 'At least', 'wbw-restaurant-catering-inquiry' ) ),
					'max'      => array( 'type' => 'whole', 'label' => __( 'For at most', 'wbw-restaurant-catering-inquiry' ), 'unit' => __( 'guests', 'wbw-restaurant-catering-inquiry' ), 'min' => 1, 'max' => 100000, 'column' => __( 'At most', 'wbw-restaurant-catering-inquiry' ), 'help' => __( 'Empty: no limit.', 'wbw-restaurant-catering-inquiry' ) ),
					'about'    => array( 'type' => 'area', 'label' => __( 'Short description', 'wbw-restaurant-catering-inquiry' ), 'max' => 600, 'rows' => 3 ),
					'includes' => array( 'type' => 'lines', 'label' => __( 'What is included', 'wbw-restaurant-catering-inquiry' ), 'rows' => 6, 'max' => 3000, 'help' => __( 'One on each line, for example “Three warm dishes” or “Plates and cutlery”.', 'wbw-restaurant-catering-inquiry' ) ),
					'diet'     => array( 'type' => 'checks', 'label' => __( 'Good to know', 'wbw-restaurant-catering-inquiry' ), 'options' => self::diets() ),
					'for'      => array( 'type' => 'checks', 'label' => __( 'Only with', 'wbw-restaurant-catering-inquiry' ), 'options' => self::services(), 'help' => __( 'Nothing ticked: with every service.', 'wbw-restaurant-catering-inquiry' ) ),
					'position' => array( 'type' => 'whole', 'label' => __( 'Position', 'wbw-restaurant-catering-inquiry' ), 'min' => 0, 'max' => 999, 'column' => true, 'help' => __( 'Lower numbers come first.', 'wbw-restaurant-catering-inquiry' ) ),
					'hide'     => array( 'type' => 'check', 'label' => __( 'Hide', 'wbw-restaurant-catering-inquiry' ), 'text' => __( 'Do not offer this package for now', 'wbw-restaurant-catering-inquiry' ) ),
				),
			),
		);
		return $types;
	}

	/** The event date in the list, and how far away it is. */
	public static function column( $key, $id ) {
		$v = WBWCI_Records::all( $id );
		if ( 'value' === $key ) {
			if ( '' !== (string) $v['quote'] ) {
				$out = esc_html( WBWCI_Kit::money( $v['quote'] ) );
				if ( '' !== (string) $v['deposit'] ) {
					/* translators: %s: amount */
					$out .= '<br><small>' . esc_html( sprintf( $v['paid'] ? __( 'Deposit %s paid', 'wbw-restaurant-catering-inquiry' ) : __( 'Deposit %s open', 'wbw-restaurant-catering-inquiry' ), WBWCI_Kit::money( $v['deposit'] ) ) ) . '</small>';
				}
				return $out;
			}
			/* translators: %s: amount */
			return '' !== (string) $v['estimate'] ? '<small>' . esc_html( sprintf( __( 'Estimate %s', 'wbw-restaurant-catering-inquiry' ), WBWCI_Kit::money( $v['estimate'] ) ) ) . '</small>' : '—';
		}
		if ( 'when' !== $key || '' === $v['date'] ) {
			return '—';
		}
		$out  = esc_html( WBWCI_Kit::day( $v['date'] ) ) . ( '' !== $v['time'] ? ' · ' . esc_html( WBWCI_Kit::hour( $v['time'] ) ) : '' );
		$days = WBWCI_Kit::days_to( $v['date'] );
		if ( in_array( $v['status'], array( 'done', 'lost' ), true ) ) {
			return $out;
		}
		if ( $days < 0 ) {
			return $out . '<br><small>' . esc_html__( 'In the past', 'wbw-restaurant-catering-inquiry' ) . '</small>';
		}
		/* translators: %s: number of days */
		$left = 0 === $days ? __( 'Today', 'wbw-restaurant-catering-inquiry' ) : sprintf( _n( 'In %s day', 'In %s days', $days, 'wbw-restaurant-catering-inquiry' ), number_format_i18n( $days ) );
		return $out . '<br>' . ( $days <= 7 ? '<strong style="color:#b32d2e">' . esc_html( $left ) . '</strong>' : '<small>' . esc_html( $left ) . '</small>' );
	}

	/* ------------------------------------------------------------ packages */

	/**
	 * Packages that guests can choose, in their order.
	 *
	 * @return array id => array( id, name, price, min, max, about, includes, diet, for, picture ).
	 */
	public static function packages() {
		if ( null !== self::$packs ) {
			return self::$packs;
		}
		$ids  = get_posts(
			array(
				'post_type'   => self::PACK,
				'post_status' => 'publish',
				'numberposts' => 200,
				'fields'      => 'ids',
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
		$list = array();
		foreach ( $ids as $id ) {
			$v = WBWCI_Records::all( $id );
			if ( $v['hide'] || '' === (string) $v['price'] ) {
				continue;
			}
			$list[ $id ] = array(
				'id'       => $id,
				'name'     => WBWCI_Kit::name( $id ),
				'price'    => (float) $v['price'],
				'min'      => (int) $v['min'],
				'max'      => (int) $v['max'],
				'about'    => (string) $v['about'],
				'includes' => array_filter( array_map( 'trim', explode( "\n", (string) $v['includes'] ) ), 'strlen' ),
				'diet'     => array_values( array_intersect_key( self::diets(), array_flip( (array) $v['diet'] ) ) ),
				'for'      => array_values( array_intersect( (array) $v['for'], array_keys( self::services() ) ) ),
				'picture'  => (int) get_post_thumbnail_id( $id ),
				'position' => '' === (string) $v['position'] ? 999 : (int) $v['position'],
			);
		}
		uasort(
			$list,
			static function ( $a, $b ) {
				return $a['position'] === $b['position'] ? strcasecmp( $a['name'], $b['name'] ) : $a['position'] - $b['position'];
			}
		);
		self::$packs = $list;
		return $list;
	}

	/** "For 20 to 150 guests", or nothing. */
	private static function guest_range( $p ) {
		if ( $p['min'] > 1 && $p['max'] ) {
			/* translators: 1: lowest number of guests, 2: highest number */
			return sprintf( __( 'For %1$s to %2$s guests', 'wbw-restaurant-catering-inquiry' ), number_format_i18n( $p['min'] ), number_format_i18n( $p['max'] ) );
		}
		if ( $p['min'] > 1 ) {
			/* translators: %s: number of guests */
			return sprintf( __( 'From %s guests', 'wbw-restaurant-catering-inquiry' ), number_format_i18n( $p['min'] ) );
		}
		/* translators: %s: number of guests */
		return $p['max'] ? sprintf( __( 'Up to %s guests', 'wbw-restaurant-catering-inquiry' ), number_format_i18n( $p['max'] ) ) : '';
	}

	/**
	 * What a package costs for an event.
	 *
	 * @return array|null total, and lines that explain it; null without a package.
	 */
	public static function estimate( $pack, $guests, $service ) {
		$all = self::packages();
		if ( ! isset( $all[ (int) $pack ] ) || (int) $guests < 1 ) {
			return null;
		}
		$p     = $all[ (int) $pack ];
		$food  = round( $p['price'] * (int) $guests, 2 );
		$lines = array(
			/* translators: 1: number of guests, 2: price per person, 3: package */
			sprintf( __( '%1$s guests × %2$s (%3$s)', 'wbw-restaurant-catering-inquiry' ), number_format_i18n( (int) $guests ), WBWCI_Kit::money( $p['price'] ), $p['name'] ) => $food,
		);
		$fees = array(
			'delivery_fee' => array( self::away( $service ), __( 'Delivery', 'wbw-restaurant-catering-inquiry' ) ),
			'staff_fee'    => array( 'staffed' === $service, __( 'Serving staff', 'wbw-restaurant-catering-inquiry' ) ),
		);
		foreach ( $fees as $key => $fee ) {
			$n = (float) WBWCI_Kit::opt( $key );
			if ( $fee[0] && $n > 0 ) {
				$lines[ $fee[1] ] = $n;
			}
		}
		$total = array_sum( $lines );
		$least = (float) WBWCI_Kit::opt( 'min_total' );
		if ( $least > $total ) {
			$lines[ __( 'Up to the smallest order', 'wbw-restaurant-catering-inquiry' ) ] = $least - $total;
			$total = $least;
		}
		return array(
			'total' => round( $total, 2 ),
			'lines' => $lines,
		);
	}

	/* ------------------------------------------------------------ dates */

	/** Fully booked days from the settings: one date, or "2027-05-01 to 2027-05-03", on each line. */
	private static function closed_on( $date ) {
		foreach ( preg_split( '/\R/', (string) WBWCI_Kit::opt( 'full' ) ) as $line ) {
			if ( preg_match( '/^\s*(\d{4}-\d{2}-\d{2})(?:\s*(?:to|-|–|bis|à)\s*(\d{4}-\d{2}-\d{2}))?\s*$/u', $line, $m ) ) {
				$to = empty( $m[2] ) ? $m[1] : $m[2];
				if ( $date >= $m[1] && $date <= $to ) {
					return true;
				}
			}
		}
		return false;
	}

	/** Booked events on one day. */
	private static function booked_on( $date, $skip = 0 ) {
		return get_posts(
			array(
				'post_type'    => self::ASK,
				'post_status'  => 'publish',
				'numberposts'  => 100,
				'fields'       => 'ids',
				'post__not_in' => $skip ? array( (int) $skip ) : array(),
				'meta_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => '_wbwci_date', 'value' => $date ),
					array( 'key' => '_wbwci_status', 'value' => 'booked' ),
				),
			)
		);
	}

	/** Why an event cannot be on a day, or ''. */
	public static function date_problem( $date ) {
		$days   = WBWCI_Kit::days_to( $date );
		$notice = (int) WBWCI_Kit::opt( 'notice' );
		$ahead  = (int) WBWCI_Kit::opt( 'ahead' );
		if ( $days < 0 ) {
			return __( 'This date is in the past.', 'wbw-restaurant-catering-inquiry' );
		}
		if ( $days < $notice ) {
			/* translators: %s: number of days */
			return sprintf( _n( 'Please ask at least %s day before the event. For a sooner date, please call us.', 'Please ask at least %s days before the event. For a sooner date, please call us.', $notice, 'wbw-restaurant-catering-inquiry' ), number_format_i18n( $notice ) );
		}
		if ( $ahead > 0 && $days > $ahead ) {
			/* translators: %s: number of days */
			return sprintf( __( 'We take inquiries for the next %s days.', 'wbw-restaurant-catering-inquiry' ), number_format_i18n( $ahead ) );
		}
		$day = (string) gmdate( 'N', strtotime( $date . ' 12:00:00 UTC' ) );
		if ( in_array( $day, array_map( 'strval', (array) WBWCI_Kit::opt( 'closed_days' ) ), true ) ) {
			/* translators: %s: name of a weekday */
			return sprintf( __( 'We do not cater on %s. Please choose another day.', 'wbw-restaurant-catering-inquiry' ), self::weekdays()[ $day ] );
		}
		$most = (int) WBWCI_Kit::opt( 'per_day' );
		if ( self::closed_on( $date ) || ( $most > 0 && count( self::booked_on( $date ) ) >= $most ) ) {
			return __( 'We are fully booked on this day. Please choose another date.', 'wbw-restaurant-catering-inquiry' );
		}
		return '';
	}

	private static function first_day() {
		return gmdate( 'Y-m-d', strtotime( WBWCI_Kit::today() . ' 12:00:00 UTC' ) + (int) WBWCI_Kit::opt( 'notice' ) * DAY_IN_SECONDS );
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		return array(
			'form'   => array(
				'label'  => __( 'Form', 'wbw-restaurant-catering-inquiry' ),
				'fields' => array(
					'title'       => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-restaurant-catering-inquiry' ), 'default' => __( 'Ask for catering', 'wbw-restaurant-catering-inquiry' ), 'help' => __( 'Leave empty to hide it.', 'wbw-restaurant-catering-inquiry' ) ),
					'intro'       => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-restaurant-catering-inquiry' ), 'default' => __( 'Tell us about your event. We answer within one working day with a quote.', 'wbw-restaurant-catering-inquiry' ) ),
					'kinds'       => array( 'type' => 'lines', 'label' => __( 'Kinds of event', 'wbw-restaurant-catering-inquiry' ), 'rows' => 6, 'max' => 1500, 'default' => __( "Wedding\nBirthday\nCompany event\nFamily celebration\nMeeting or conference\nOther", 'wbw-restaurant-catering-inquiry' ), 'help' => __( 'One on each line. Leave empty to leave out the question.', 'wbw-restaurant-catering-inquiry' ) ),
					'services'    => array( 'type' => 'checks', 'label' => __( 'Services you offer', 'wbw-restaurant-catering-inquiry' ), 'options' => self::services(), 'default' => array_keys( self::services() ) ),
					'diet_lines'  => array( 'type' => 'lines', 'label' => __( 'Dietary needs to tick', 'wbw-restaurant-catering-inquiry' ), 'rows' => 6, 'max' => 1500, 'default' => __( "Vegetarian\nVegan\nGluten-free\nHalal\nNut allergy\nLactose-free", 'wbw-restaurant-catering-inquiry' ), 'help' => __( 'One on each line. Leave empty to leave out the question.', 'wbw-restaurant-catering-inquiry' ) ),
					'min_guests'  => array( 'type' => 'whole', 'label' => __( 'Smallest event', 'wbw-restaurant-catering-inquiry' ), 'unit' => __( 'guests', 'wbw-restaurant-catering-inquiry' ), 'default' => 10, 'min' => 1, 'max' => 10000 ),
					'max_guests'  => array( 'type' => 'whole', 'label' => __( 'Largest event', 'wbw-restaurant-catering-inquiry' ), 'unit' => __( 'guests', 'wbw-restaurant-catering-inquiry' ), 'default' => 500, 'min' => 1, 'max' => 100000 ),
					'ask_budget'  => array( 'type' => 'check', 'label' => __( 'Budget', 'wbw-restaurant-catering-inquiry' ), 'text' => __( 'Ask for the budget', 'wbw-restaurant-catering-inquiry' ), 'default' => 1 ),
					'ask_company' => array( 'type' => 'check', 'label' => __( 'Company', 'wbw-restaurant-catering-inquiry' ), 'text' => __( 'Ask for a company or organisation', 'wbw-restaurant-catering-inquiry' ), 'default' => 1 ),
					'phone'       => array( 'type' => 'check', 'label' => __( 'Phone', 'wbw-restaurant-catering-inquiry' ), 'text' => __( 'Guests must enter a phone number', 'wbw-restaurant-catering-inquiry' ), 'default' => 1 ),
				),
			),
			'dates'  => array(
				'label'  => __( 'Dates', 'wbw-restaurant-catering-inquiry' ),
				'intro'  => __( 'Dates are in the time zone of your website (Settings → General).', 'wbw-restaurant-catering-inquiry' ),
				'fields' => array(
					'notice'      => array( 'type' => 'whole', 'label' => __( 'Ask at least', 'wbw-restaurant-catering-inquiry' ), 'unit' => __( 'days before the event', 'wbw-restaurant-catering-inquiry' ), 'default' => 7, 'min' => 0, 'max' => 365 ),
					'ahead'       => array( 'type' => 'whole', 'label' => __( 'Inquiries for the next', 'wbw-restaurant-catering-inquiry' ), 'unit' => __( 'days', 'wbw-restaurant-catering-inquiry' ), 'default' => 365, 'min' => 0, 'max' => 1500, 'help' => __( '0: no limit.', 'wbw-restaurant-catering-inquiry' ) ),
					'per_day'     => array( 'type' => 'whole', 'label' => __( 'Events you can cater on one day', 'wbw-restaurant-catering-inquiry' ), 'default' => 2, 'min' => 0, 'max' => 100, 'help' => __( 'When this many events are booked on a day, the form says that the day is fully booked. 0: no limit.', 'wbw-restaurant-catering-inquiry' ) ),
					'closed_days' => array( 'type' => 'checks', 'label' => __( 'We do not cater on', 'wbw-restaurant-catering-inquiry' ), 'options' => self::weekdays(), 'default' => array() ),
					'full'        => array( 'type' => 'lines', 'label' => __( 'Fully booked or closed', 'wbw-restaurant-catering-inquiry' ), 'rows' => 5, 'max' => 3000, 'default' => '', 'help' => __( 'One on each line: 2027-05-01, or 2027-07-10 to 2027-07-24.', 'wbw-restaurant-catering-inquiry' ) ),
				),
			),
			'prices' => array(
				'label'  => __( 'Prices', 'wbw-restaurant-catering-inquiry' ),
				'fields' => WBWCI_Kit::currency_fields( '2' ) + array(
					'show_estimate' => array( 'type' => 'check', 'label' => __( 'Estimate', 'wbw-restaurant-catering-inquiry' ), 'text' => __( 'Show guests an estimate when they choose a package', 'wbw-restaurant-catering-inquiry' ), 'default' => 1 ),
					'delivery_fee'  => array( 'type' => 'money', 'label' => __( 'Delivery fee', 'wbw-restaurant-catering-inquiry' ), 'default' => '0', 'help' => __( 'For delivery, with or without staff. 0: none.', 'wbw-restaurant-catering-inquiry' ) ),
					'staff_fee'     => array( 'type' => 'money', 'label' => __( 'Serving staff', 'wbw-restaurant-catering-inquiry' ), 'default' => '0', 'help' => __( 'For each event with serving staff. 0: none.', 'wbw-restaurant-catering-inquiry' ) ),
					'min_total'     => array( 'type' => 'money', 'label' => __( 'Smallest order', 'wbw-restaurant-catering-inquiry' ), 'default' => '0', 'help' => __( 'An estimate below this is raised to it. 0: none.', 'wbw-restaurant-catering-inquiry' ) ),
					'est_note'      => array( 'type' => 'text', 'label' => __( 'Text under the estimate', 'wbw-restaurant-catering-inquiry' ), 'class' => 'large-text', 'default' => __( 'This is an estimate. We send you an exact quote.', 'wbw-restaurant-catering-inquiry' ) ),
					'form_page'     => array( 'type' => 'url', 'label' => __( 'Page with the form', 'wbw-restaurant-catering-inquiry' ), 'class' => 'regular-text', 'default' => '', 'help' => __( 'The button “Ask for this package” goes there. Empty: the form on the same page.', 'wbw-restaurant-catering-inquiry' ) ),
				),
			),
			'team'   => array(
				'label'  => __( 'Team', 'wbw-restaurant-catering-inquiry' ),
				'fields' => array(
					'tell_staff' => array( 'type' => 'check', 'label' => __( 'Looked after by', 'wbw-restaurant-catering-inquiry' ), 'text' => __( 'Send an e-mail when an inquiry is given to somebody', 'wbw-restaurant-catering-inquiry' ), 'default' => 1 ),
					'remind'     => array( 'type' => 'check', 'label' => __( 'Follow-up date', 'wbw-restaurant-catering-inquiry' ), 'text' => __( 'Send an e-mail on that day', 'wbw-restaurant-catering-inquiry' ), 'default' => 1, 'help' => __( 'To the person who looks after it, or else to the addresses for new messages.', 'wbw-restaurant-catering-inquiry' ) ),
					'soon'       => array( 'type' => 'whole', 'label' => __( 'Remind the team of a booked event', 'wbw-restaurant-catering-inquiry' ), 'unit' => __( 'days before', 'wbw-restaurant-catering-inquiry' ), 'default' => 2, 'min' => 0, 'max' => 60, 'help' => __( 'With the guests, the address, the menu and the dietary needs. 0: no reminder.', 'wbw-restaurant-catering-inquiry' ) ),
				),
			),
			'mail'   => array(
				'label'  => __( 'E-mail and privacy', 'wbw-restaurant-catering-inquiry' ),
				'fields' => WBWCI_Kit::mail_fields( __( 'Thank you. We received your catering inquiry and will send you a quote soon.', 'wbw-restaurant-catering-inquiry' ) ) + array(
					'privacy' => array( 'type' => 'area', 'label' => __( 'Privacy notice under the form', 'wbw-restaurant-catering-inquiry' ), 'default' => __( 'We use your details only to answer this inquiry. We do not send advertising.', 'wbw-restaurant-catering-inquiry' ) ),
				),
			),
		);
	}

	public static function check_settings( $out ) {
		if ( isset( $out['min_guests'], $out['max_guests'] ) && (int) $out['max_guests'] < (int) $out['min_guests'] ) {
			$out['max_guests'] = $out['min_guests'];
		}
		return $out;
	}

	/* ------------------------------------------------------------ the form */

	public static function shortcodes() {
		return array(
			'wbw_catering_inquiry'  => array(
				'title'    => __( 'WBW Catering Inquiry', 'wbw-restaurant-catering-inquiry' ),
				'about'    => __( 'A catering request form with packages and an estimate.', 'wbw-restaurant-catering-inquiry' ),
				'icon'     => 'carrot',
				'words'    => array( 'restaurant', 'catering', 'event' ),
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_catering_inquiry]', '[wbw_catering_inquiry kind="Wedding" title="Wedding catering"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-restaurant-catering-inquiry' ), __( 'Type none to hide it.', 'wbw-restaurant-catering-inquiry' ) ),
					'kind'    => array( __( 'Kind of event chosen at first', 'wbw-restaurant-catering-inquiry' ), __( 'As in the settings, for example Wedding.', 'wbw-restaurant-catering-inquiry' ) ),
					'package' => array( __( 'Package chosen at first', 'wbw-restaurant-catering-inquiry' ), __( 'The name of the package.', 'wbw-restaurant-catering-inquiry' ) ),
				),
			),
			'wbw_catering_packages' => array(
				'title'    => __( 'WBW Catering Packages', 'wbw-restaurant-catering-inquiry' ),
				'about'    => __( 'Your catering packages as cards, with prices and a button to ask for one.', 'wbw-restaurant-catering-inquiry' ),
				'icon'     => 'carrot',
				'words'    => array( 'restaurant', 'catering', 'menu' ),
				'call'     => array( __CLASS__, 'show_packages' ),
				'examples' => array( '[wbw_catering_packages]', '[wbw_catering_packages columns="2" title="none"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-restaurant-catering-inquiry' ), __( 'Type none to hide it.', 'wbw-restaurant-catering-inquiry' ) ),
					'columns' => array( __( 'Columns on large screens', 'wbw-restaurant-catering-inquiry' ), '', array( '' => '3', '2' => '2', '4' => '4' ) ),
					'form'    => array( __( 'Page with the form', 'wbw-restaurant-catering-inquiry' ), __( 'Empty: as in the settings.', 'wbw-restaurant-catering-inquiry' ) ),
				),
			),
		);
	}

	/** Packages for the form: id => "Name – 24.50 per person". */
	private static function pack_options() {
		$out = array();
		foreach ( self::packages() as $id => $p ) {
			/* translators: 1: package, 2: price per person */
			$out[ (string) $id ] = sprintf( __( '%1$s – %2$s per person', 'wbw-restaurant-catering-inquiry' ), $p['name'], WBWCI_Kit::money( $p['price'] ) );
		}
		return $out;
	}

	public static function forms() {
		$min    = max( 1, (int) WBWCI_Kit::opt( 'min_guests' ) );
		$max    = max( $min, (int) WBWCI_Kit::opt( 'max_guests' ) );
		$ahead  = (int) WBWCI_Kit::opt( 'ahead' );
		$fields = array();
		$kinds  = self::lines( 'kinds' );
		if ( $kinds ) {
			$fields['kind'] = array( 'type' => 'choice', 'label' => __( 'Kind of event', 'wbw-restaurant-catering-inquiry' ), 'options' => $kinds, 'heading' => __( 'Your event', 'wbw-restaurant-catering-inquiry' ) );
		}
		$fields['date']   = array( 'type' => 'date', 'label' => __( 'Date', 'wbw-restaurant-catering-inquiry' ), 'required' => true, 'min' => self::first_day(), 'max' => $ahead > 0 ? gmdate( 'Y-m-d', strtotime( WBWCI_Kit::today() . ' 12:00:00 UTC' ) + $ahead * DAY_IN_SECONDS ) : '' ) + ( $kinds ? array() : array( 'heading' => __( 'Your event', 'wbw-restaurant-catering-inquiry' ) ) );
		$fields['time']   = array( 'type' => 'time', 'label' => __( 'Starts at', 'wbw-restaurant-catering-inquiry' ) );
		$fields['until']  = array( 'type' => 'time', 'label' => __( 'Ends at', 'wbw-restaurant-catering-inquiry' ) );
		$fields['guests'] = array( 'type' => 'whole', 'label' => __( 'Number of guests', 'wbw-restaurant-catering-inquiry' ), 'required' => true, 'min' => $min, 'max' => $max, 'data' => 'guests' );
		$services         = self::offered();
		$fields['service'] = array( 'type' => 'choice', 'label' => __( 'Service', 'wbw-restaurant-catering-inquiry' ), 'options' => $services, 'empty' => false, 'required' => true, 'data' => 'service' );
		$fields['address'] = array( 'type' => 'area', 'label' => __( 'Address of the event', 'wbw-restaurant-catering-inquiry' ), 'max' => 500, 'rows' => 2, 'help' => __( 'Where we bring the food.', 'wbw-restaurant-catering-inquiry' ) );
		$packs             = self::pack_options();
		if ( $packs ) {
			$fields['package'] = array( 'type' => 'choice', 'label' => __( 'Package', 'wbw-restaurant-catering-inquiry' ), 'options' => $packs, 'empty' => __( 'No package: I describe my wishes', 'wbw-restaurant-catering-inquiry' ), 'data' => 'package', 'wide' => true, 'heading' => __( 'Food', 'wbw-restaurant-catering-inquiry' ) );
		}
		$diets = self::lines( 'diet_lines' );
		if ( $diets ) {
			$fields['diets'] = array( 'type' => 'checks', 'label' => __( 'Dietary needs of some guests', 'wbw-restaurant-catering-inquiry' ), 'options' => $diets ) + ( $packs ? array() : array( 'heading' => __( 'Food', 'wbw-restaurant-catering-inquiry' ) ) );
		}
		$fields['menu'] = array( 'type' => 'area', 'label' => __( 'Menu wishes', 'wbw-restaurant-catering-inquiry' ), 'max' => 3000, 'rows' => 4, 'help' => __( 'Dishes you would like, drinks, allergies, or anything else we should know.', 'wbw-restaurant-catering-inquiry' ) ) + ( $packs || $diets ? array() : array( 'heading' => __( 'Food', 'wbw-restaurant-catering-inquiry' ) ) );
		if ( WBWCI_Kit::opt( 'ask_budget' ) ) {
			$fields['budget'] = array( 'type' => 'money', 'label' => __( 'Your budget in total', 'wbw-restaurant-catering-inquiry' ), 'help' => __( 'Optional. It helps us to suggest the right menu.', 'wbw-restaurant-catering-inquiry' ) );
		}
		$person                    = WBWCI_Forms::person( (bool) WBWCI_Kit::opt( 'phone' ) );
		$person['name']['heading'] = __( 'Your details', 'wbw-restaurant-catering-inquiry' );
		if ( WBWCI_Kit::opt( 'ask_company' ) ) {
			$person = array_slice( $person, 0, 1, true ) + array( 'company' => array( 'type' => 'text', 'label' => __( 'Company or organisation', 'wbw-restaurant-catering-inquiry' ), 'max' => 120, 'help' => __( 'Optional.', 'wbw-restaurant-catering-inquiry' ) ) ) + array_slice( $person, 1, null, true );
		}
		return array(
			'inquiry' => array(
				'button' => __( 'Send inquiry', 'wbw-restaurant-catering-inquiry' ),
				'fields' => $fields + $person,
				'check'  => array( __CLASS__, 'check' ),
				'call'   => array( __CLASS__, 'inquire' ),
			),
		);
	}

	public static function check( $v ) {
		$wrong = array();
		if ( '' !== $v['date'] ) {
			$why = self::date_problem( $v['date'] );
			if ( $why ) {
				$wrong['date'] = $why;
			}
		}
		if ( '' !== $v['time'] && '' !== $v['until'] && $v['until'] <= $v['time'] ) {
			$wrong['until'] = __( 'The end must be after the start.', 'wbw-restaurant-catering-inquiry' );
		}
		if ( self::away( $v['service'] ) && '' === trim( $v['address'] ) ) {
			$wrong['address'] = __( 'Please tell us where we bring the food.', 'wbw-restaurant-catering-inquiry' );
		}
		$all = self::packages();
		if ( ! empty( $v['package'] ) && isset( $all[ (int) $v['package'] ] ) ) {
			$p = $all[ (int) $v['package'] ];
			$n = (int) $v['guests'];
			if ( $p['min'] && $n && $n < $p['min'] ) {
				/* translators: 1: package, 2: number of guests */
				$wrong['package'] = sprintf( __( '%1$s is for at least %2$s guests.', 'wbw-restaurant-catering-inquiry' ), $p['name'], number_format_i18n( $p['min'] ) );
			} elseif ( $p['max'] && $n > $p['max'] ) {
				/* translators: 1: package, 2: number of guests */
				$wrong['package'] = sprintf( __( '%1$s is for at most %2$s guests.', 'wbw-restaurant-catering-inquiry' ), $p['name'], number_format_i18n( $p['max'] ) );
			} elseif ( $p['for'] && ! in_array( $v['service'], $p['for'], true ) ) {
				/* translators: 1: package, 2: list of services */
				$wrong['package'] = sprintf( __( '%1$s is only for: %2$s.', 'wbw-restaurant-catering-inquiry' ), $p['name'], implode( ', ', array_intersect_key( self::services(), array_flip( $p['for'] ) ) ) );
			}
		}
		return $wrong;
	}

	/** Attributes of the form: what the script needs for the estimate. */
	private static function data() {
		$packs = array();
		foreach ( self::packages() as $id => $p ) {
			$packs[ $id ] = array( $p['price'], $p['name'], $p['min'], $p['max'], $p['for'] );
		}
		return array(
			'packs' => (object) $packs,
			'fees'  => array( (float) WBWCI_Kit::opt( 'delivery_fee' ), (float) WBWCI_Kit::opt( 'staff_fee' ), (float) WBWCI_Kit::opt( 'min_total' ) ),
			'est'   => WBWCI_Kit::opt( 'show_estimate' ) ? 1 : 0,
		);
	}

	public static function js_text() {
		return array(
			/* translators: 1: number of guests, 2: price per person, 3: package */
			'each'     => __( '%1$s guests × %2$s (%3$s)', 'wbw-restaurant-catering-inquiry' ),
			'delivery' => __( 'Delivery', 'wbw-restaurant-catering-inquiry' ),
			'staff'    => __( 'Serving staff', 'wbw-restaurant-catering-inquiry' ),
			'least'    => __( 'Up to the smallest order', 'wbw-restaurant-catering-inquiry' ),
			'total'    => __( 'Estimate', 'wbw-restaurant-catering-inquiry' ),
			/* translators: 1: package, 2: number of guests */
			'min'      => __( '%1$s is for at least %2$s guests.', 'wbw-restaurant-catering-inquiry' ),
			/* translators: 1: package, 2: number of guests */
			'max'      => __( '%1$s is for at most %2$s guests.', 'wbw-restaurant-catering-inquiry' ),
		);
	}

	public static function show( $atts ) {
		$atts   = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'kind' => '', 'package' => '' );
		$start  = array();
		$kinds  = self::lines( 'kinds' );
		foreach ( $kinds as $k ) {
			if ( 0 === strcasecmp( $k, trim( $atts['kind'] ) ) ) {
				$start['kind'] = $k;
			}
		}
		$wish = WBWCI_Kit::get( 'wbwci_package' );
		foreach ( self::packages() as $id => $p ) {
			if ( (string) $id === $wish || ( '' === $wish && '' !== $atts['package'] && 0 === strcasecmp( $p['name'], trim( $atts['package'] ) ) ) ) {
				$start['package'] = (string) $id;
				if ( $p['min'] ) {
					$start['guests'] = (string) max( $p['min'], (int) WBWCI_Kit::opt( 'min_guests' ) );
				}
			}
		}
		$intro   = (string) WBWCI_Kit::opt( 'intro' );
		$privacy = (string) WBWCI_Kit::opt( 'privacy' );
		$box     = WBWCI_Kit::opt( 'show_estimate' ) && self::packages() ? '<div class="wbwci-estimate" data-estimate aria-live="polite" hidden><p class="wbwci-est-head"></p><ul class="wbwci-est-lines" role="list"></ul><p class="wbwci-note">' . esc_html( WBWCI_Kit::opt( 'est_note' ) ) . '</p></div>' : '';
		return WBWCI_Kit::open( 'wbwci-ask', self::data() ) . '<span id="wbwci-ask" class="wbwci-anchor"></span>' . WBWCI_Kit::title( $atts['title'], WBWCI_Kit::opt( 'title' ) ) . ( '' === $intro ? '' : '<p class="wbwci-intro">' . nl2br( esc_html( $intro ) ) . '</p>' )
			. WBWCI_Forms::render(
				'inquiry',
				$start,
				array(),
				array(
					'more'  => WBWCI_Kit::whatsapp( __( 'Hello, I would like to ask about catering for an event.', 'wbw-restaurant-catering-inquiry' ) ),
					'after' => $box . ( '' !== $privacy ? '<p class="wbwci-note">' . esc_html( $privacy ) . '</p>' : '' ),
				)
			)
			. WBWCI_Kit::close();
	}

	public static function inquire( $v, $raw ) {
		if ( isset( $v['diets'] ) ) {
			$v['diets'] = implode( ', ', (array) $v['diets'] );
		}
		if ( ! self::away( $v['service'] ) ) {
			$v['address'] = '';
		}
		$est = self::estimate( isset( $v['package'] ) ? $v['package'] : 0, $v['guests'], $v['service'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked before this is called.
		$page = isset( $_POST['wbwci_page'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['wbwci_page'] ) ), '' ) : '';
		$lock = WBWCI_Kit::lock( 'catering' );
		$why  = self::date_problem( $v['date'] );
		if ( $why ) {
			WBWCI_Kit::unlock( $lock );
			return new WP_Error( 'wbwci', $why, array( 'date' => $why ) );
		}
		$id = WBWCI_Records::add(
			self::ASK,
			array(
				'status'   => 'new',
				'page'     => $page,
				'estimate' => $est && WBWCI_Kit::opt( 'show_estimate' ) ? (string) $est['total'] : '',
			) + $v
		);
		WBWCI_Kit::unlock( $lock );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwci', __( 'Your inquiry could not be saved. Please call us.', 'wbw-restaurant-catering-inquiry' ) );
		}
		$rows = WBWCI_Records::rows( $id, array( 'kind', 'date', 'time', 'until', 'guests', 'service', 'address', 'package', 'estimate', 'diets', 'menu', 'budget', 'name', 'company', 'email', 'phone' ) );
		$day  = WBWCI_Kit::day( $v['date'] );
		/* translators: 1: number of guests, 2: date */
		$what = sprintf( __( 'Catering for %1$s guests on %2$s', 'wbw-restaurant-catering-inquiry' ), number_format_i18n( (int) $v['guests'] ), $day );
		$say  = (string) WBWCI_Kit::opt( 'thanks' );
		if ( $est && WBWCI_Kit::opt( 'show_estimate' ) ) {
			/* translators: %s: amount */
			$say .= "\n\n" . sprintf( __( 'Your estimate: %s', 'wbw-restaurant-catering-inquiry' ), WBWCI_Kit::money( $est['total'] ) ) . "\n" . WBWCI_Kit::opt( 'est_note' );
		}
		/* translators: %s: date */
		WBWCI_Forms::announce( $id, $what, $rows, $v['email'], sprintf( __( 'Your catering inquiry for %s', 'wbw-restaurant-catering-inquiry' ), $day ), $say );
		unset( $raw );
		return array( 'message' => $say );
	}

	/* ------------------------------------------------------------ packages on the page */

	public static function show_packages( $atts ) {
		$atts  = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'columns' => '', 'form' => '' );
		$packs = self::packages();
		if ( ! $packs ) {
			return WBWCI_Kit::hint( __( 'There is no package yet. Add one under Catering → Packages.', 'wbw-restaurant-catering-inquiry' ) );
		}
		$form = '' !== trim( $atts['form'] ) ? esc_url_raw( trim( $atts['form'] ) ) : (string) WBWCI_Kit::opt( 'form_page' );
		$form = '' !== $form ? $form : WBWCI_Kit::address();
		$cols = in_array( $atts['columns'], array( '2', '4' ), true ) ? $atts['columns'] : '3';
		$out  = '';
		foreach ( $packs as $id => $p ) {
			$pic   = '<div class="wbwci-pic">' . ( $p['picture'] ? wp_get_attachment_image( $p['picture'], 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : WBWCI_Kit::car() ) . '</div>';
			$text  = '<h3>' . esc_html( $p['name'] ) . '</h3>';
			/* translators: %s: price */
			$text .= '<p class="wbwci-price">' . esc_html( WBWCI_Kit::money( $p['price'] ) ) . ' <span class="wbwci-per">' . esc_html__( 'per person', 'wbw-restaurant-catering-inquiry' ) . '</span></p>';
			$range = self::guest_range( $p );
			$text .= '' !== $range ? '<p class="wbwci-range-text">' . esc_html( $range ) . '</p>' : '';
			$text .= '' !== $p['about'] ? '<p>' . nl2br( esc_html( $p['about'] ) ) . '</p>' : '';
			$text .= $p['includes'] ? '<ul class="wbwci-incl">' . implode( '', array_map( static function ( $i ) { return '<li>' . esc_html( $i ) . '</li>'; }, $p['includes'] ) ) . '</ul>' : ''; // phpcs:ignore
			$text .= $p['diet'] ? '<p class="wbwci-diets">' . implode( ' ', array_map( static function ( $d ) { return WBWCI_Kit::badge( $d, 'plain' ); }, $p['diet'] ) ) . '</p>' : ''; // phpcs:ignore
			/* translators: %s: package */
			$text .= '<p class="wbwci-pick-it"><a class="wbwci-btn" href="' . esc_url( add_query_arg( 'wbwci_package', $id, remove_query_arg( 'wbwci_package', $form ) ) . '#wbwci-ask' ) . '" aria-label="' . esc_attr( sprintf( __( 'Ask for %s', 'wbw-restaurant-catering-inquiry' ), $p['name'] ) ) . '">' . esc_html__( 'Ask for this package', 'wbw-restaurant-catering-inquiry' ) . '</a></p>';
			$out  .= '<li class="wbwci-card wbwci-pack">' . $pic . '<div class="wbwci-text">' . $text . '</div></li>';
		}
		return WBWCI_Kit::open( 'wbwci-packs' ) . WBWCI_Kit::title( $atts['title'], __( 'Catering packages', 'wbw-restaurant-catering-inquiry' ) ) . '<ul class="wbwci-cards wbwci-c' . esc_attr( $cols ) . '" role="list">' . $out . '</ul>' . WBWCI_Kit::close();
	}

	/* ------------------------------------------------------------ dashboard */

	/** After saving: tell a new person, warn about a full day, and send the answer when asked to. */
	public static function saved( $id, $type, $v, $old ) {
		if ( self::ASK !== $type ) {
			self::$packs = null;
			return '' !== (string) $v['max'] && (int) $v['max'] < (int) $v['min'] ? __( 'The largest number of guests is smaller than the smallest, so nobody can choose this package.', 'wbw-restaurant-catering-inquiry' ) : '';
		}
		$say = array();
		if ( '' !== (string) $v['staff'] && (string) $v['staff'] !== (string) $old['staff'] && (int) $v['staff'] !== get_current_user_id() && WBWCI_Kit::opt( 'tell_staff' ) ) {
			$user = get_userdata( (int) $v['staff'] );
			if ( $user ) {
				self::tell( $user->user_email, __( 'A catering inquiry for you: {name}', 'wbw-restaurant-catering-inquiry' ), $id );
			}
		}
		if ( $v['follow'] !== $old['follow'] ) {
			delete_post_meta( $id, '_wbwci_told' );
		}
		if ( $v['date'] !== $old['date'] ) {
			delete_post_meta( $id, '_wbwci_soon' );
		}
		$most = (int) WBWCI_Kit::opt( 'per_day' );
		if ( 'booked' === $v['status'] && '' !== $v['date'] && $most > 0 ) {
			$n = count( self::booked_on( $v['date'], $id ) ) + 1;
			if ( $n > $most ) {
				/* translators: 1: number of events, 2: date, 3: number in the settings */
				$say[] = sprintf( __( 'There are now %1$s booked events on %2$s, more than the %3$s in the settings.', 'wbw-restaurant-catering-inquiry' ), number_format_i18n( $n ), WBWCI_Kit::day( $v['date'] ), number_format_i18n( $most ) );
			}
		}
		$rows  = WBWCI_Records::rows( $id, array( 'kind', 'date', 'time', 'until', 'guests', 'service', 'address', 'package', 'quote', 'deposit' ) );
		$say[] = WBWCI_Forms::answer( $id, $v, '' !== $v['date'] ? sprintf( /* translators: %s: date */ __( 'Your catering inquiry for %s', 'wbw-restaurant-catering-inquiry' ), WBWCI_Kit::day( $v['date'] ) ) : __( 'Your catering inquiry', 'wbw-restaurant-catering-inquiry' ), $rows );
		return implode( ' ', array_filter( $say ) );
	}

	private static function tell( $to, $subject, $id ) {
		$rows = WBWCI_Records::rows( $id, array( 'status', 'follow', 'kind', 'date', 'time', 'until', 'guests', 'service', 'address', 'package', 'diets', 'menu', 'quote', 'deposit', 'name', 'company', 'phone', 'email', 'note' ) );
		WBWCI_Kit::mail( $to, $subject, WBWCI_Kit::lines( $rows ) . "\n" . __( 'Open it:', 'wbw-restaurant-catering-inquiry' ) . ' ' . admin_url( 'post.php?action=edit&post=' . $id ) . "\n\n{site}\n", array( 'name' => WBWCI_Kit::name( $id ) ) );
	}

	/** One e-mail on the follow-up day, and one some days before a booked event. */
	public static function remind() {
		$find = static function ( $meta ) {
			return get_posts(
				array(
					'post_type'   => self::ASK,
					'post_status' => 'publish',
					'numberposts' => 100,
					'fields'      => 'ids',
					'meta_query'  => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
		};
		if ( WBWCI_Kit::opt( 'remind' ) ) {
			$ids = $find(
				array(
					array( 'key' => '_wbwci_follow', 'value' => WBWCI_Kit::today(), 'compare' => '<=', 'type' => 'CHAR' ),
					array( 'key' => '_wbwci_follow', 'value' => '', 'compare' => '!=' ),
					array( 'key' => '_wbwci_told', 'compare' => 'NOT EXISTS' ),
				)
			);
			foreach ( $ids as $id ) {
				update_post_meta( $id, '_wbwci_told', WBWCI_Kit::today() );
				if ( in_array( WBWCI_Records::get( $id, 'status' ), array( 'done', 'lost' ), true ) ) {
					continue;
				}
				$user = get_userdata( (int) WBWCI_Records::get( $id, 'staff' ) );
				self::tell( $user ? $user->user_email : WBWCI_Kit::team(), __( 'Follow up today: {name}', 'wbw-restaurant-catering-inquiry' ), $id );
			}
		}
		$soon = (int) WBWCI_Kit::opt( 'soon' );
		if ( $soon > 0 ) {
			$last = gmdate( 'Y-m-d', strtotime( WBWCI_Kit::today() . ' 12:00:00 UTC' ) + $soon * DAY_IN_SECONDS );
			$ids  = $find(
				array(
					array( 'key' => '_wbwci_status', 'value' => 'booked' ),
					array( 'key' => '_wbwci_date', 'value' => array( WBWCI_Kit::today(), $last ), 'compare' => 'BETWEEN', 'type' => 'CHAR' ),
					array( 'key' => '_wbwci_soon', 'compare' => 'NOT EXISTS' ),
				)
			);
			foreach ( $ids as $id ) {
				update_post_meta( $id, '_wbwci_soon', WBWCI_Kit::today() );
				$user = get_userdata( (int) WBWCI_Records::get( $id, 'staff' ) );
				/* translators: %s: date */
				self::tell( $user ? array_unique( array_merge( array( $user->user_email ), WBWCI_Kit::team() ) ) : WBWCI_Kit::team(), sprintf( __( 'Catering on %s: {name}', 'wbw-restaurant-catering-inquiry' ), WBWCI_Kit::day( WBWCI_Records::get( $id, 'date' ) ) ), $id );
			}
		}
	}

	public static function admin_menu() {
		self::$hook = add_submenu_page( 'edit.php?post_type=' . self::ASK, __( 'Event overview', 'wbw-restaurant-catering-inquiry' ), __( 'Event overview', 'wbw-restaurant-catering-inquiry' ), 'edit_others_posts', 'wbwci-overview', array( __CLASS__, 'overview' ), 1 );
	}

	public static function admin_assets( $hook ) {
		if ( $hook === self::$hook ) {
			wp_enqueue_style( 'wbwci-app' );
		}
	}

	private static function inquiries( $meta, $order = 'date' ) {
		$ids  = get_posts(
			array(
				'post_type'   => self::ASK,
				'post_status' => 'publish',
				'numberposts' => 300,
				'fields'      => 'ids',
				'meta_query'  => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$list = array();
		foreach ( $ids as $id ) {
			$list[ $id ] = WBWCI_Records::all( $id ) + array( 'id' => $id );
		}
		uasort(
			$list,
			static function ( $a, $b ) use ( $order ) {
				return 'date' === $order ? strcmp( $a['date'] . $a['time'], $b['date'] . $b['time'] ) : $b['id'] - $a['id'];
			}
		);
		return $list;
	}

	/** What needs an answer, and the events that are coming. */
	public static function overview() {
		$today  = WBWCI_Kit::today();
		$ahead  = gmdate( 'Y-m-d', strtotime( $today . ' 12:00:00 UTC' ) + 90 * DAY_IN_SECONDS );
		$coming = self::inquiries(
			array(
				array( 'key' => '_wbwci_status', 'value' => array( 'quote', 'booked' ), 'compare' => 'IN' ),
				array( 'key' => '_wbwci_date', 'value' => array( $today, $ahead ), 'compare' => 'BETWEEN', 'type' => 'CHAR' ),
			)
		);
		$open   = self::inquiries( array( array( 'key' => '_wbwci_status', 'value' => 'new' ) ), 'new' );
		$booked = wp_list_filter( $coming, array( 'status' => 'booked' ) );
		$worth  = 0;
		foreach ( $booked as $e ) {
			$worth += (float) ( '' !== (string) $e['quote'] ? $e['quote'] : $e['estimate'] );
		}
		$late = 0;
		foreach ( $open as $e ) {
			$late += ( time() - (int) get_post_time( 'U', true, $e['id'] ) ) > 2 * DAY_IN_SECONDS ? 1 : 0;
		}
		$edit = static function ( $e, $text ) {
			return array( 'html' => '<a href="' . esc_url( admin_url( 'post.php?action=edit&post=' . $e['id'] ) ) . '"><strong>' . esc_html( $text ) . '</strong></a>' );
		};
		echo '<div class="wrap wbwci-overview"><h1 class="wp-heading-inline">' . esc_html__( 'Event overview', 'wbw-restaurant-catering-inquiry' ) . '</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::ASK ) ) . '">' . esc_html__( 'Add inquiry', 'wbw-restaurant-catering-inquiry' ) . '</a> <button type="button" class="page-title-action" onclick="window.print()">' . esc_html__( 'Print', 'wbw-restaurant-catering-inquiry' ) . '</button><hr class="wp-header-end">';
		$tiles = array(
			array( count( $open ), __( 'New inquiries', 'wbw-restaurant-catering-inquiry' ), $late ? sprintf( /* translators: %s: number */ _n( '%s waits longer than 2 days', '%s wait longer than 2 days', $late, 'wbw-restaurant-catering-inquiry' ), number_format_i18n( $late ) ) : __( 'None waits long', 'wbw-restaurant-catering-inquiry' ), $late ? 'is-bad' : '' ),
			array( count( wp_list_filter( $coming, array( 'status' => 'quote' ) ) ), __( 'Quotes without an answer', 'wbw-restaurant-catering-inquiry' ), __( 'Events in the next 90 days', 'wbw-restaurant-catering-inquiry' ), '' ),
			array( count( $booked ), __( 'Booked events', 'wbw-restaurant-catering-inquiry' ), __( 'In the next 90 days', 'wbw-restaurant-catering-inquiry' ), '' ),
			array( WBWCI_Kit::money( $worth ), __( 'Value of booked events', 'wbw-restaurant-catering-inquiry' ), __( 'Quotes, or else estimates', 'wbw-restaurant-catering-inquiry' ), 'is-good' ),
		);
		echo '<ul class="wbwci-tiles" role="list">';
		foreach ( $tiles as $t ) {
			echo '<li class="' . esc_attr( $t[3] ) . '"><strong>' . esc_html( is_int( $t[0] ) ? number_format_i18n( $t[0] ) : $t[0] ) . '</strong><span>' . esc_html( $t[1] ) . '</span><small>' . esc_html( $t[2] ) . '</small></li>';
		}
		echo '</ul>';
		echo '<h2>' . esc_html__( 'Coming events', 'wbw-restaurant-catering-inquiry' ) . '</h2>';
		if ( ! $coming ) {
			echo '<p>' . esc_html__( 'No booked event and no open quote in the next 90 days.', 'wbw-restaurant-catering-inquiry' ) . '</p>';
		} else {
			$per  = array_count_values( wp_list_pluck( $booked, 'date' ) );
			$most = (int) WBWCI_Kit::opt( 'per_day' );
			$rows = array();
			foreach ( $coming as $e ) {
				$days   = WBWCI_Kit::days_to( $e['date'] );
				$when   = esc_html( WBWCI_Kit::day( $e['date'], 'D, ' . get_option( 'date_format' ) ) ) . ( '' !== $e['time'] ? '<br><small>' . esc_html( WBWCI_Kit::hour( $e['time'] ) . ( '' !== $e['until'] ? ' – ' . WBWCI_Kit::hour( $e['until'] ) : '' ) ) . '</small>' : '' );
				/* translators: %s: number of days */
				$when  .= '<br><small>' . esc_html( 0 === $days ? __( 'Today', 'wbw-restaurant-catering-inquiry' ) : sprintf( _n( 'In %s day', 'In %s days', $days, 'wbw-restaurant-catering-inquiry' ), number_format_i18n( $days ) ) ) . '</small>';
				$when  .= $most > 0 && isset( $per[ $e['date'] ] ) && $per[ $e['date'] ] > $most ? '<br><span class="wbwci-state is-off">' . esc_html__( 'More events than you can cater', 'wbw-restaurant-catering-inquiry' ) . '</span>' : '';
				$food   = '' !== (string) $e['package'] ? WBWCI_Kit::name( (int) $e['package'] ) : __( 'Own menu', 'wbw-restaurant-catering-inquiry' );
				$food  .= '' !== $e['diets'] ? "\n" . $e['diets'] : '';
				$price  = '' !== (string) $e['quote'] ? WBWCI_Kit::money( $e['quote'] ) : ( '' !== (string) $e['estimate'] ? sprintf( /* translators: %s: amount */ __( 'Estimate %s', 'wbw-restaurant-catering-inquiry' ), WBWCI_Kit::money( $e['estimate'] ) ) : '—' );
				$price .= '' !== (string) $e['deposit'] ? "\n" . sprintf( /* translators: %s: amount */ $e['paid'] ? __( 'Deposit %s paid', 'wbw-restaurant-catering-inquiry' ) : __( 'Deposit %s open', 'wbw-restaurant-catering-inquiry' ), WBWCI_Kit::money( $e['deposit'] ) ) : '';
				$rows[] = array(
					array( 'html' => $when ),
					$edit( $e, $e['name'] . ( '' !== $e['kind'] ? ' – ' . $e['kind'] : '' ) ),
					number_format_i18n( (int) $e['guests'] ),
					array( 'html' => esc_html( isset( self::services()[ $e['service'] ] ) ? self::services()[ $e['service'] ] : '' ) . ( '' !== $e['address'] ? '<br><small>' . nl2br( esc_html( $e['address'] ) ) . '</small>' : '' ) ),
					array( 'html' => nl2br( esc_html( $food ) ) ),
					array( 'html' => nl2br( esc_html( $price ) ) ),
					array( 'html' => '<span class="wbwci-state is-' . esc_attr( $e['status'] ) . '">' . esc_html( self::statuses()[ $e['status'] ] ) . '</span>' ),
				);
			}
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWCI_Kit::table().
			echo WBWCI_Kit::table( array( __( 'Date', 'wbw-restaurant-catering-inquiry' ), __( 'Guest and event', 'wbw-restaurant-catering-inquiry' ), __( 'Guests', 'wbw-restaurant-catering-inquiry' ), __( 'Service', 'wbw-restaurant-catering-inquiry' ), __( 'Food', 'wbw-restaurant-catering-inquiry' ), __( 'Price', 'wbw-restaurant-catering-inquiry' ), __( 'Status', 'wbw-restaurant-catering-inquiry' ) ), $rows );
		}
		echo '<h2>' . esc_html__( 'New inquiries', 'wbw-restaurant-catering-inquiry' ) . '</h2>';
		if ( ! $open ) {
			echo '<p>' . esc_html__( 'Every inquiry has an answer.', 'wbw-restaurant-catering-inquiry' ) . '</p>';
		} else {
			$rows = array();
			foreach ( $open as $e ) {
				$rows[] = array(
					/* translators: %s: time, for example 3 hours */
					sprintf( __( '%s ago', 'wbw-restaurant-catering-inquiry' ), human_time_diff( (int) get_post_time( 'U', true, $e['id'] ) ) ),
					$edit( $e, $e['name'] ),
					'' !== $e['date'] ? WBWCI_Kit::day( $e['date'] ) : '—',
					number_format_i18n( (int) $e['guests'] ),
					'' !== (string) $e['package'] ? WBWCI_Kit::name( (int) $e['package'] ) : __( 'Own menu', 'wbw-restaurant-catering-inquiry' ),
					'' !== (string) $e['budget'] ? WBWCI_Kit::money( $e['budget'] ) : '—',
				);
			}
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWCI_Kit::table().
			echo WBWCI_Kit::table( array( __( 'Sent', 'wbw-restaurant-catering-inquiry' ), __( 'Guest', 'wbw-restaurant-catering-inquiry' ), __( 'Event date', 'wbw-restaurant-catering-inquiry' ), __( 'Guests', 'wbw-restaurant-catering-inquiry' ), __( 'Package', 'wbw-restaurant-catering-inquiry' ), __( 'Budget', 'wbw-restaurant-catering-inquiry' ) ), $rows );
		}
		echo '</div>';
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose who gets the inquiries', 'wbw-restaurant-catering-inquiry' ), __( 'On the E-mail and privacy tab, enter one or more e-mail addresses and read the texts.', 'wbw-restaurant-catering-inquiry' ) ),
			array( __( 'Set your rules', 'wbw-restaurant-catering-inquiry' ), __( 'On the Form and Dates tabs: kinds of event, services, the smallest and largest event, the days of notice and the fully booked dates.', 'wbw-restaurant-catering-inquiry' ) ),
			array( __( 'Add packages', 'wbw-restaurant-catering-inquiry' ), __( 'Catering → Packages → Add: a name, a price per person, the number of guests, what is included and a picture. Guests see an estimate when they choose one.', 'wbw-restaurant-catering-inquiry' ) ),
			array( __( 'Add the form and the packages to a page', 'wbw-restaurant-catering-inquiry' ), __( 'Add the blocks or [wbw_catering_inquiry] and [wbw_catering_packages]. The button of a package chooses it in the form.', 'wbw-restaurant-catering-inquiry' ) ),
			array( __( 'Send a quote', 'wbw-restaurant-catering-inquiry' ), __( 'Open an inquiry, enter the quoted price and the deposit, write your answer, tick “E-mail this answer” and save. Set the status to Booked when the guest agrees.', 'wbw-restaurant-catering-inquiry' ) ),
			array( __( 'Keep track', 'wbw-restaurant-catering-inquiry' ), __( 'Catering → Event overview shows new inquiries and the coming events. The team gets an e-mail some days before each booked event.', 'wbw-restaurant-catering-inquiry' ) ),
		);
	}
}
