<?php
/**
 * Catering inquiries: event, date, guests, service, budget and menu wishes, packages with an estimate, quotes and an event overview.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	const ASK  = 'wbwqq_inquiry';
	const PACK = 'wbwqq_package';

	private static $hook  = '';
	private static $packs = null;

	public static function init() {
		add_action( 'wbwqq_cron', array( __CLASS__, 'remind' ) );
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
		return __( 'Catering', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-carrot';
	}

	public static function about() {
		return __( 'Catering requests with packages, an estimate, quotes, deposits and an overview of your events.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#9d174d', __( 'Celebration Berry', 'wbw-qq-slug' ) );
	}

	public static function presets() {
		return array(
			__( 'Sage', 'wbw-qq-slug' )      => array( '#3f6212', '#fbfdf7', '#1a2410' ),
			__( 'Terracotta', 'wbw-qq-slug' ) => array( '#c2410c', '#fffaf5', '#2b1608' ),
			__( 'Champagne', 'wbw-qq-slug' )  => array( '#a16207', '#fffdf5', '#292108' ),
			__( 'Midnight', 'wbw-qq-slug' )   => array( '#f9a8d4', '#1e1b2e', '#f8f7fb' ),
		);
	}

	/** Covered serving dishes, for a package without a picture. */
	public static function drawing() {
		return '<svg class="wbwqq-car" viewBox="0 0 120 60" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M14 46h92M22 46a38 30 0 0 1 76 0M60 16v-4M55 12h10M34 34c4-6 10-10 17-11"/></g></svg>';
	}

	/* ------------------------------------------------------------ words */

	public static function services() {
		return array(
			'delivery' => __( 'Delivery', 'wbw-qq-slug' ),
			'staffed'  => __( 'Delivery with serving staff', 'wbw-qq-slug' ),
			'pickup'   => __( 'Pick-up at the restaurant', 'wbw-qq-slug' ),
			'venue'    => __( 'At our restaurant', 'wbw-qq-slug' ),
		);
	}

	/** The services the owner offers. */
	private static function offered() {
		$on  = (array) WBWQQ_Kit::opt( 'services' );
		$all = array_intersect_key( self::services(), array_flip( $on ) );
		return $all ? $all : self::services();
	}

	/** Services that take the food to the guest, so an address is needed. */
	private static function away( $service ) {
		return in_array( $service, array( 'delivery', 'staffed' ), true );
	}

	private static function statuses() {
		return array(
			'new'      => __( 'New', 'wbw-qq-slug' ),
			'answered' => __( 'Contacted', 'wbw-qq-slug' ),
			'quote'    => __( 'Quote sent', 'wbw-qq-slug' ),
			'booked'   => __( 'Booked', 'wbw-qq-slug' ),
			'done'     => __( 'Catered', 'wbw-qq-slug' ),
			'lost'     => __( 'Not booked', 'wbw-qq-slug' ),
		);
	}

	private static function diets() {
		return array(
			'vegetarian' => __( 'Vegetarian choice', 'wbw-qq-slug' ),
			'vegan'      => __( 'Vegan choice', 'wbw-qq-slug' ),
			'gluten'     => __( 'Gluten-free choice', 'wbw-qq-slug' ),
			'halal'      => __( 'Halal', 'wbw-qq-slug' ),
			'kosher'     => __( 'Kosher', 'wbw-qq-slug' ),
			'nuts'       => __( 'Without nuts', 'wbw-qq-slug' ),
		);
	}

	private static function weekdays() {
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

	/** Lines of a setting as options: text => text. */
	private static function lines( $key ) {
		$list = array_filter( array_map( 'trim', explode( "\n", (string) WBWQQ_Kit::opt( $key ) ) ), 'strlen' );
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
				'one'     => __( 'Inquiry', 'wbw-qq-slug' ),
				'many'    => __( 'Inquiries', 'wbw-qq-slug' ),
				'title'   => array( 'name', 'kind' ),
				'glue'    => ' – ',
				'add'     => true,
				'csv'     => 'export',
				'intro'   => __( 'Inquiries come from the form. You can also add one yourself, for example after a call.', 'wbw-qq-slug' ),
				'groups'  => array(
					'work'   => __( 'Your work', 'wbw-qq-slug' ),
					'event'  => __( 'Event', 'wbw-qq-slug' ),
					'food'   => __( 'Food', 'wbw-qq-slug' ),
					'person' => __( 'Guest', 'wbw-qq-slug' ),
					'answer' => __( 'Answer', 'wbw-qq-slug' ),
				),
				'columns' => array(
					'when'  => __( 'Event date', 'wbw-qq-slug' ),
					'value' => __( 'Price', 'wbw-qq-slug' ),
				),
				'fields'  => array(
					'status'   => array( 'group' => 'work', 'type' => 'choice', 'label' => __( 'Status', 'wbw-qq-slug' ), 'empty' => false, 'default' => 'new', 'column' => true, 'filter' => true, 'options' => self::statuses() ),
					'staff'    => array( 'group' => 'work', 'type' => 'user', 'label' => __( 'Looked after by', 'wbw-qq-slug' ), 'empty' => __( 'Nobody yet', 'wbw-qq-slug' ), 'column' => true, 'filter' => true, 'help' => __( 'Editors and administrators of this website.', 'wbw-qq-slug' ) ),
					'follow'   => array( 'group' => 'work', 'type' => 'date', 'label' => __( 'Follow up on', 'wbw-qq-slug' ) ),
					'quote'    => array( 'group' => 'work', 'type' => 'money', 'label' => __( 'Quoted price', 'wbw-qq-slug' ), 'help' => __( 'The total you offer. It is in the answer to the guest.', 'wbw-qq-slug' ) ),
					'deposit'  => array( 'group' => 'work', 'type' => 'money', 'label' => __( 'Deposit', 'wbw-qq-slug' ) ),
					'paid'     => array( 'group' => 'work', 'type' => 'check', 'label' => __( 'Deposit paid', 'wbw-qq-slug' ), 'text' => __( 'The deposit is paid', 'wbw-qq-slug' ) ),
					'note'     => array( 'group' => 'work', 'type' => 'area', 'label' => __( 'Internal notes', 'wbw-qq-slug' ), 'help' => __( 'The guest does not see them.', 'wbw-qq-slug' ) ),
					'kind'     => array( 'group' => 'event', 'type' => 'text', 'label' => __( 'Event', 'wbw-qq-slug' ), 'max' => 100, 'suggest' => true, 'filter' => true ),
					'date'     => array( 'group' => 'event', 'type' => 'date', 'label' => __( 'Date', 'wbw-qq-slug' ), 'required' => true ),
					'time'     => array( 'group' => 'event', 'type' => 'time', 'label' => __( 'Starts at', 'wbw-qq-slug' ) ),
					'until'    => array( 'group' => 'event', 'type' => 'time', 'label' => __( 'Ends at', 'wbw-qq-slug' ) ),
					'guests'   => array( 'group' => 'event', 'type' => 'whole', 'label' => __( 'Guests', 'wbw-qq-slug' ), 'required' => true, 'min' => 1, 'max' => 100000, 'column' => true ),
					'service'  => array( 'group' => 'event', 'type' => 'choice', 'label' => __( 'Service', 'wbw-qq-slug' ), 'options' => self::services(), 'column' => true, 'filter' => true ),
					'address'  => array( 'group' => 'event', 'type' => 'area', 'label' => __( 'Address of the event', 'wbw-qq-slug' ), 'max' => 500, 'rows' => 2 ),
					'package'  => array( 'group' => 'food', 'type' => 'post', 'post_type' => self::PACK, 'label' => __( 'Package', 'wbw-qq-slug' ), 'empty' => __( 'None', 'wbw-qq-slug' ), 'filter' => true ),
					'diets'    => array( 'group' => 'food', 'type' => 'text', 'label' => __( 'Dietary needs', 'wbw-qq-slug' ), 'max' => 500 ),
					'menu'     => array( 'group' => 'food', 'type' => 'area', 'label' => __( 'Menu wishes', 'wbw-qq-slug' ), 'max' => 3000 ),
					'budget'   => array( 'group' => 'food', 'type' => 'money', 'label' => __( 'Budget of the guest', 'wbw-qq-slug' ) ),
					'estimate' => array( 'group' => 'food', 'type' => 'money', 'label' => __( 'Estimate shown to the guest', 'wbw-qq-slug' ) ),
					'page'     => array( 'group' => 'food', 'type' => 'url', 'label' => __( 'Sent from this page', 'wbw-qq-slug' ) ),
					'name'     => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Name', 'wbw-qq-slug' ), 'required' => true ),
					'company'  => array( 'group' => 'person', 'type' => 'text', 'label' => __( 'Company or organisation', 'wbw-qq-slug' ), 'max' => 120 ),
					'email'    => array( 'group' => 'person', 'type' => 'email', 'label' => __( 'E-mail', 'wbw-qq-slug' ) ),
					'phone'    => array( 'group' => 'person', 'type' => 'tel', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'column' => true ),
				) + WBWQQ_Forms::answer_fields(),
			),
			self::PACK => array(
				'one'     => __( 'Package', 'wbw-qq-slug' ),
				'many'    => __( 'Packages', 'wbw-qq-slug' ),
				'picture' => true,
				'csv'     => 'both',
				'intro'   => __( 'Guests can choose a package in the form and see an estimate: the price per person times the guests, with the fees from the settings.', 'wbw-qq-slug' ),
				'fields'  => array(
					'price'    => array( 'type' => 'money', 'label' => __( 'Price per person', 'wbw-qq-slug' ), 'required' => true, 'column' => true ),
					'min'      => array( 'type' => 'whole', 'label' => __( 'For at least', 'wbw-qq-slug' ), 'unit' => __( 'guests', 'wbw-qq-slug' ), 'min' => 1, 'max' => 100000, 'column' => __( 'At least', 'wbw-qq-slug' ) ),
					'max'      => array( 'type' => 'whole', 'label' => __( 'For at most', 'wbw-qq-slug' ), 'unit' => __( 'guests', 'wbw-qq-slug' ), 'min' => 1, 'max' => 100000, 'column' => __( 'At most', 'wbw-qq-slug' ), 'help' => __( 'Empty: no limit.', 'wbw-qq-slug' ) ),
					'about'    => array( 'type' => 'area', 'label' => __( 'Short description', 'wbw-qq-slug' ), 'max' => 600, 'rows' => 3 ),
					'includes' => array( 'type' => 'lines', 'label' => __( 'What is included', 'wbw-qq-slug' ), 'rows' => 6, 'max' => 3000, 'help' => __( 'One on each line, for example “Three warm dishes” or “Plates and cutlery”.', 'wbw-qq-slug' ) ),
					'diet'     => array( 'type' => 'checks', 'label' => __( 'Good to know', 'wbw-qq-slug' ), 'options' => self::diets() ),
					'for'      => array( 'type' => 'checks', 'label' => __( 'Only with', 'wbw-qq-slug' ), 'options' => self::services(), 'help' => __( 'Nothing ticked: with every service.', 'wbw-qq-slug' ) ),
					'position' => array( 'type' => 'whole', 'label' => __( 'Position', 'wbw-qq-slug' ), 'min' => 0, 'max' => 999, 'column' => true, 'help' => __( 'Lower numbers come first.', 'wbw-qq-slug' ) ),
					'hide'     => array( 'type' => 'check', 'label' => __( 'Hide', 'wbw-qq-slug' ), 'text' => __( 'Do not offer this package for now', 'wbw-qq-slug' ) ),
				),
			),
		);
		return $types;
	}

	/** The event date in the list, and how far away it is. */
	public static function column( $key, $id ) {
		$v = WBWQQ_Records::all( $id );
		if ( 'value' === $key ) {
			if ( '' !== (string) $v['quote'] ) {
				$out = esc_html( WBWQQ_Kit::money( $v['quote'] ) );
				if ( '' !== (string) $v['deposit'] ) {
					/* translators: %s: amount */
					$out .= '<br><small>' . esc_html( sprintf( $v['paid'] ? __( 'Deposit %s paid', 'wbw-qq-slug' ) : __( 'Deposit %s open', 'wbw-qq-slug' ), WBWQQ_Kit::money( $v['deposit'] ) ) ) . '</small>';
				}
				return $out;
			}
			/* translators: %s: amount */
			return '' !== (string) $v['estimate'] ? '<small>' . esc_html( sprintf( __( 'Estimate %s', 'wbw-qq-slug' ), WBWQQ_Kit::money( $v['estimate'] ) ) ) . '</small>' : '—';
		}
		if ( 'when' !== $key || '' === $v['date'] ) {
			return '—';
		}
		$out  = esc_html( WBWQQ_Kit::day( $v['date'] ) ) . ( '' !== $v['time'] ? ' · ' . esc_html( WBWQQ_Kit::hour( $v['time'] ) ) : '' );
		$days = WBWQQ_Kit::days_to( $v['date'] );
		if ( in_array( $v['status'], array( 'done', 'lost' ), true ) ) {
			return $out;
		}
		if ( $days < 0 ) {
			return $out . '<br><small>' . esc_html__( 'In the past', 'wbw-qq-slug' ) . '</small>';
		}
		/* translators: %s: number of days */
		$left = 0 === $days ? __( 'Today', 'wbw-qq-slug' ) : sprintf( _n( 'In %s day', 'In %s days', $days, 'wbw-qq-slug' ), number_format_i18n( $days ) );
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
			$v = WBWQQ_Records::all( $id );
			if ( $v['hide'] || '' === (string) $v['price'] ) {
				continue;
			}
			$list[ $id ] = array(
				'id'       => $id,
				'name'     => WBWQQ_Kit::name( $id ),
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
			return sprintf( __( 'For %1$s to %2$s guests', 'wbw-qq-slug' ), number_format_i18n( $p['min'] ), number_format_i18n( $p['max'] ) );
		}
		if ( $p['min'] > 1 ) {
			/* translators: %s: number of guests */
			return sprintf( __( 'From %s guests', 'wbw-qq-slug' ), number_format_i18n( $p['min'] ) );
		}
		/* translators: %s: number of guests */
		return $p['max'] ? sprintf( __( 'Up to %s guests', 'wbw-qq-slug' ), number_format_i18n( $p['max'] ) ) : '';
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
			sprintf( __( '%1$s guests × %2$s (%3$s)', 'wbw-qq-slug' ), number_format_i18n( (int) $guests ), WBWQQ_Kit::money( $p['price'] ), $p['name'] ) => $food,
		);
		$fees = array(
			'delivery_fee' => array( self::away( $service ), __( 'Delivery', 'wbw-qq-slug' ) ),
			'staff_fee'    => array( 'staffed' === $service, __( 'Serving staff', 'wbw-qq-slug' ) ),
		);
		foreach ( $fees as $key => $fee ) {
			$n = (float) WBWQQ_Kit::opt( $key );
			if ( $fee[0] && $n > 0 ) {
				$lines[ $fee[1] ] = $n;
			}
		}
		$total = array_sum( $lines );
		$least = (float) WBWQQ_Kit::opt( 'min_total' );
		if ( $least > $total ) {
			$lines[ __( 'Up to the smallest order', 'wbw-qq-slug' ) ] = $least - $total;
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
		foreach ( preg_split( '/\R/', (string) WBWQQ_Kit::opt( 'full' ) ) as $line ) {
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
					array( 'key' => '_wbwqq_date', 'value' => $date ),
					array( 'key' => '_wbwqq_status', 'value' => 'booked' ),
				),
			)
		);
	}

	/** Why an event cannot be on a day, or ''. */
	public static function date_problem( $date ) {
		$days   = WBWQQ_Kit::days_to( $date );
		$notice = (int) WBWQQ_Kit::opt( 'notice' );
		$ahead  = (int) WBWQQ_Kit::opt( 'ahead' );
		if ( $days < 0 ) {
			return __( 'This date is in the past.', 'wbw-qq-slug' );
		}
		if ( $days < $notice ) {
			/* translators: %s: number of days */
			return sprintf( _n( 'Please ask at least %s day before the event. For a sooner date, please call us.', 'Please ask at least %s days before the event. For a sooner date, please call us.', $notice, 'wbw-qq-slug' ), number_format_i18n( $notice ) );
		}
		if ( $ahead > 0 && $days > $ahead ) {
			/* translators: %s: number of days */
			return sprintf( __( 'We take inquiries for the next %s days.', 'wbw-qq-slug' ), number_format_i18n( $ahead ) );
		}
		$day = (string) gmdate( 'N', strtotime( $date . ' 12:00:00 UTC' ) );
		if ( in_array( $day, array_map( 'strval', (array) WBWQQ_Kit::opt( 'closed_days' ) ), true ) ) {
			/* translators: %s: name of a weekday */
			return sprintf( __( 'We do not cater on %s. Please choose another day.', 'wbw-qq-slug' ), self::weekdays()[ $day ] );
		}
		$most = (int) WBWQQ_Kit::opt( 'per_day' );
		if ( self::closed_on( $date ) || ( $most > 0 && count( self::booked_on( $date ) ) >= $most ) ) {
			return __( 'We are fully booked on this day. Please choose another date.', 'wbw-qq-slug' );
		}
		return '';
	}

	private static function first_day() {
		return gmdate( 'Y-m-d', strtotime( WBWQQ_Kit::today() . ' 12:00:00 UTC' ) + (int) WBWQQ_Kit::opt( 'notice' ) * DAY_IN_SECONDS );
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		return array(
			'form'   => array(
				'label'  => __( 'Form', 'wbw-qq-slug' ),
				'fields' => array(
					'title'       => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Ask for catering', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'intro'       => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-qq-slug' ), 'default' => __( 'Tell us about your event. We answer within one working day with a quote.', 'wbw-qq-slug' ) ),
					'kinds'       => array( 'type' => 'lines', 'label' => __( 'Kinds of event', 'wbw-qq-slug' ), 'rows' => 6, 'max' => 1500, 'default' => __( "Wedding\nBirthday\nCompany event\nFamily celebration\nMeeting or conference\nOther", 'wbw-qq-slug' ), 'help' => __( 'One on each line. Leave empty to leave out the question.', 'wbw-qq-slug' ) ),
					'services'    => array( 'type' => 'checks', 'label' => __( 'Services you offer', 'wbw-qq-slug' ), 'options' => self::services(), 'default' => array_keys( self::services() ) ),
					'diet_lines'  => array( 'type' => 'lines', 'label' => __( 'Dietary needs to tick', 'wbw-qq-slug' ), 'rows' => 6, 'max' => 1500, 'default' => __( "Vegetarian\nVegan\nGluten-free\nHalal\nNut allergy\nLactose-free", 'wbw-qq-slug' ), 'help' => __( 'One on each line. Leave empty to leave out the question.', 'wbw-qq-slug' ) ),
					'min_guests'  => array( 'type' => 'whole', 'label' => __( 'Smallest event', 'wbw-qq-slug' ), 'unit' => __( 'guests', 'wbw-qq-slug' ), 'default' => 10, 'min' => 1, 'max' => 10000 ),
					'max_guests'  => array( 'type' => 'whole', 'label' => __( 'Largest event', 'wbw-qq-slug' ), 'unit' => __( 'guests', 'wbw-qq-slug' ), 'default' => 500, 'min' => 1, 'max' => 100000 ),
					'ask_budget'  => array( 'type' => 'check', 'label' => __( 'Budget', 'wbw-qq-slug' ), 'text' => __( 'Ask for the budget', 'wbw-qq-slug' ), 'default' => 1 ),
					'ask_company' => array( 'type' => 'check', 'label' => __( 'Company', 'wbw-qq-slug' ), 'text' => __( 'Ask for a company or organisation', 'wbw-qq-slug' ), 'default' => 1 ),
					'phone'       => array( 'type' => 'check', 'label' => __( 'Phone', 'wbw-qq-slug' ), 'text' => __( 'Guests must enter a phone number', 'wbw-qq-slug' ), 'default' => 1 ),
				),
			),
			'dates'  => array(
				'label'  => __( 'Dates', 'wbw-qq-slug' ),
				'intro'  => __( 'Dates are in the time zone of your website (Settings → General).', 'wbw-qq-slug' ),
				'fields' => array(
					'notice'      => array( 'type' => 'whole', 'label' => __( 'Ask at least', 'wbw-qq-slug' ), 'unit' => __( 'days before the event', 'wbw-qq-slug' ), 'default' => 7, 'min' => 0, 'max' => 365 ),
					'ahead'       => array( 'type' => 'whole', 'label' => __( 'Inquiries for the next', 'wbw-qq-slug' ), 'unit' => __( 'days', 'wbw-qq-slug' ), 'default' => 365, 'min' => 0, 'max' => 1500, 'help' => __( '0: no limit.', 'wbw-qq-slug' ) ),
					'per_day'     => array( 'type' => 'whole', 'label' => __( 'Events you can cater on one day', 'wbw-qq-slug' ), 'default' => 2, 'min' => 0, 'max' => 100, 'help' => __( 'When this many events are booked on a day, the form says that the day is fully booked. 0: no limit.', 'wbw-qq-slug' ) ),
					'closed_days' => array( 'type' => 'checks', 'label' => __( 'We do not cater on', 'wbw-qq-slug' ), 'options' => self::weekdays(), 'default' => array() ),
					'full'        => array( 'type' => 'lines', 'label' => __( 'Fully booked or closed', 'wbw-qq-slug' ), 'rows' => 5, 'max' => 3000, 'default' => '', 'help' => __( 'One on each line: 2027-05-01, or 2027-07-10 to 2027-07-24.', 'wbw-qq-slug' ) ),
				),
			),
			'prices' => array(
				'label'  => __( 'Prices', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::currency_fields( '2' ) + array(
					'show_estimate' => array( 'type' => 'check', 'label' => __( 'Estimate', 'wbw-qq-slug' ), 'text' => __( 'Show guests an estimate when they choose a package', 'wbw-qq-slug' ), 'default' => 1 ),
					'delivery_fee'  => array( 'type' => 'money', 'label' => __( 'Delivery fee', 'wbw-qq-slug' ), 'default' => '0', 'help' => __( 'For delivery, with or without staff. 0: none.', 'wbw-qq-slug' ) ),
					'staff_fee'     => array( 'type' => 'money', 'label' => __( 'Serving staff', 'wbw-qq-slug' ), 'default' => '0', 'help' => __( 'For each event with serving staff. 0: none.', 'wbw-qq-slug' ) ),
					'min_total'     => array( 'type' => 'money', 'label' => __( 'Smallest order', 'wbw-qq-slug' ), 'default' => '0', 'help' => __( 'An estimate below this is raised to it. 0: none.', 'wbw-qq-slug' ) ),
					'est_note'      => array( 'type' => 'text', 'label' => __( 'Text under the estimate', 'wbw-qq-slug' ), 'class' => 'large-text', 'default' => __( 'This is an estimate. We send you an exact quote.', 'wbw-qq-slug' ) ),
					'form_page'     => array( 'type' => 'url', 'label' => __( 'Page with the form', 'wbw-qq-slug' ), 'class' => 'regular-text', 'default' => '', 'help' => __( 'The button “Ask for this package” goes there. Empty: the form on the same page.', 'wbw-qq-slug' ) ),
				),
			),
			'team'   => array(
				'label'  => __( 'Team', 'wbw-qq-slug' ),
				'fields' => array(
					'tell_staff' => array( 'type' => 'check', 'label' => __( 'Looked after by', 'wbw-qq-slug' ), 'text' => __( 'Send an e-mail when an inquiry is given to somebody', 'wbw-qq-slug' ), 'default' => 1 ),
					'remind'     => array( 'type' => 'check', 'label' => __( 'Follow-up date', 'wbw-qq-slug' ), 'text' => __( 'Send an e-mail on that day', 'wbw-qq-slug' ), 'default' => 1, 'help' => __( 'To the person who looks after it, or else to the addresses for new messages.', 'wbw-qq-slug' ) ),
					'soon'       => array( 'type' => 'whole', 'label' => __( 'Remind the team of a booked event', 'wbw-qq-slug' ), 'unit' => __( 'days before', 'wbw-qq-slug' ), 'default' => 2, 'min' => 0, 'max' => 60, 'help' => __( 'With the guests, the address, the menu and the dietary needs. 0: no reminder.', 'wbw-qq-slug' ) ),
				),
			),
			'mail'   => array(
				'label'  => __( 'E-mail and privacy', 'wbw-qq-slug' ),
				'fields' => WBWQQ_Kit::mail_fields( __( 'Thank you. We received your catering inquiry and will send you a quote soon.', 'wbw-qq-slug' ) ) + array(
					'privacy' => array( 'type' => 'area', 'label' => __( 'Privacy notice under the form', 'wbw-qq-slug' ), 'default' => __( 'We use your details only to answer this inquiry. We do not send advertising.', 'wbw-qq-slug' ) ),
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
				'title'    => __( 'WBW Catering Inquiry', 'wbw-qq-slug' ),
				'about'    => __( 'A catering request form with packages and an estimate.', 'wbw-qq-slug' ),
				'icon'     => 'carrot',
				'words'    => array( 'restaurant', 'catering', 'event' ),
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_catering_inquiry]', '[wbw_catering_inquiry kind="Wedding" title="Wedding catering"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'kind'    => array( __( 'Kind of event chosen at first', 'wbw-qq-slug' ), __( 'As in the settings, for example Wedding.', 'wbw-qq-slug' ) ),
					'package' => array( __( 'Package chosen at first', 'wbw-qq-slug' ), __( 'The name of the package.', 'wbw-qq-slug' ) ),
				),
			),
			'wbw_catering_packages' => array(
				'title'    => __( 'WBW Catering Packages', 'wbw-qq-slug' ),
				'about'    => __( 'Your catering packages as cards, with prices and a button to ask for one.', 'wbw-qq-slug' ),
				'icon'     => 'carrot',
				'words'    => array( 'restaurant', 'catering', 'menu' ),
				'call'     => array( __CLASS__, 'show_packages' ),
				'examples' => array( '[wbw_catering_packages]', '[wbw_catering_packages columns="2" title="none"]' ),
				'atts'     => array(
					'title'   => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
					'columns' => array( __( 'Columns on large screens', 'wbw-qq-slug' ), '', array( '' => '3', '2' => '2', '4' => '4' ) ),
					'form'    => array( __( 'Page with the form', 'wbw-qq-slug' ), __( 'Empty: as in the settings.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	/** Packages for the form: id => "Name – 24.50 per person". */
	private static function pack_options() {
		$out = array();
		foreach ( self::packages() as $id => $p ) {
			/* translators: 1: package, 2: price per person */
			$out[ (string) $id ] = sprintf( __( '%1$s – %2$s per person', 'wbw-qq-slug' ), $p['name'], WBWQQ_Kit::money( $p['price'] ) );
		}
		return $out;
	}

	public static function forms() {
		$min    = max( 1, (int) WBWQQ_Kit::opt( 'min_guests' ) );
		$max    = max( $min, (int) WBWQQ_Kit::opt( 'max_guests' ) );
		$ahead  = (int) WBWQQ_Kit::opt( 'ahead' );
		$fields = array();
		$kinds  = self::lines( 'kinds' );
		if ( $kinds ) {
			$fields['kind'] = array( 'type' => 'choice', 'label' => __( 'Kind of event', 'wbw-qq-slug' ), 'options' => $kinds, 'heading' => __( 'Your event', 'wbw-qq-slug' ) );
		}
		$fields['date']   = array( 'type' => 'date', 'label' => __( 'Date', 'wbw-qq-slug' ), 'required' => true, 'min' => self::first_day(), 'max' => $ahead > 0 ? gmdate( 'Y-m-d', strtotime( WBWQQ_Kit::today() . ' 12:00:00 UTC' ) + $ahead * DAY_IN_SECONDS ) : '' ) + ( $kinds ? array() : array( 'heading' => __( 'Your event', 'wbw-qq-slug' ) ) );
		$fields['time']   = array( 'type' => 'time', 'label' => __( 'Starts at', 'wbw-qq-slug' ) );
		$fields['until']  = array( 'type' => 'time', 'label' => __( 'Ends at', 'wbw-qq-slug' ) );
		$fields['guests'] = array( 'type' => 'whole', 'label' => __( 'Number of guests', 'wbw-qq-slug' ), 'required' => true, 'min' => $min, 'max' => $max, 'data' => 'guests' );
		$services         = self::offered();
		$fields['service'] = array( 'type' => 'choice', 'label' => __( 'Service', 'wbw-qq-slug' ), 'options' => $services, 'empty' => false, 'required' => true, 'data' => 'service' );
		$fields['address'] = array( 'type' => 'area', 'label' => __( 'Address of the event', 'wbw-qq-slug' ), 'max' => 500, 'rows' => 2, 'help' => __( 'Where we bring the food.', 'wbw-qq-slug' ) );
		$packs             = self::pack_options();
		if ( $packs ) {
			$fields['package'] = array( 'type' => 'choice', 'label' => __( 'Package', 'wbw-qq-slug' ), 'options' => $packs, 'empty' => __( 'No package: I describe my wishes', 'wbw-qq-slug' ), 'data' => 'package', 'wide' => true, 'heading' => __( 'Food', 'wbw-qq-slug' ) );
		}
		$diets = self::lines( 'diet_lines' );
		if ( $diets ) {
			$fields['diets'] = array( 'type' => 'checks', 'label' => __( 'Dietary needs of some guests', 'wbw-qq-slug' ), 'options' => $diets ) + ( $packs ? array() : array( 'heading' => __( 'Food', 'wbw-qq-slug' ) ) );
		}
		$fields['menu'] = array( 'type' => 'area', 'label' => __( 'Menu wishes', 'wbw-qq-slug' ), 'max' => 3000, 'rows' => 4, 'help' => __( 'Dishes you would like, drinks, allergies, or anything else we should know.', 'wbw-qq-slug' ) ) + ( $packs || $diets ? array() : array( 'heading' => __( 'Food', 'wbw-qq-slug' ) ) );
		if ( WBWQQ_Kit::opt( 'ask_budget' ) ) {
			$fields['budget'] = array( 'type' => 'money', 'label' => __( 'Your budget in total', 'wbw-qq-slug' ), 'help' => __( 'Optional. It helps us to suggest the right menu.', 'wbw-qq-slug' ) );
		}
		$person                    = WBWQQ_Forms::person( (bool) WBWQQ_Kit::opt( 'phone' ) );
		$person['name']['heading'] = __( 'Your details', 'wbw-qq-slug' );
		if ( WBWQQ_Kit::opt( 'ask_company' ) ) {
			$person = array_slice( $person, 0, 1, true ) + array( 'company' => array( 'type' => 'text', 'label' => __( 'Company or organisation', 'wbw-qq-slug' ), 'max' => 120, 'help' => __( 'Optional.', 'wbw-qq-slug' ) ) ) + array_slice( $person, 1, null, true );
		}
		return array(
			'inquiry' => array(
				'button' => __( 'Send inquiry', 'wbw-qq-slug' ),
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
			$wrong['until'] = __( 'The end must be after the start.', 'wbw-qq-slug' );
		}
		if ( self::away( $v['service'] ) && '' === trim( $v['address'] ) ) {
			$wrong['address'] = __( 'Please tell us where we bring the food.', 'wbw-qq-slug' );
		}
		$all = self::packages();
		if ( ! empty( $v['package'] ) && isset( $all[ (int) $v['package'] ] ) ) {
			$p = $all[ (int) $v['package'] ];
			$n = (int) $v['guests'];
			if ( $p['min'] && $n && $n < $p['min'] ) {
				/* translators: 1: package, 2: number of guests */
				$wrong['package'] = sprintf( __( '%1$s is for at least %2$s guests.', 'wbw-qq-slug' ), $p['name'], number_format_i18n( $p['min'] ) );
			} elseif ( $p['max'] && $n > $p['max'] ) {
				/* translators: 1: package, 2: number of guests */
				$wrong['package'] = sprintf( __( '%1$s is for at most %2$s guests.', 'wbw-qq-slug' ), $p['name'], number_format_i18n( $p['max'] ) );
			} elseif ( $p['for'] && ! in_array( $v['service'], $p['for'], true ) ) {
				/* translators: 1: package, 2: list of services */
				$wrong['package'] = sprintf( __( '%1$s is only for: %2$s.', 'wbw-qq-slug' ), $p['name'], implode( ', ', array_intersect_key( self::services(), array_flip( $p['for'] ) ) ) );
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
			'fees'  => array( (float) WBWQQ_Kit::opt( 'delivery_fee' ), (float) WBWQQ_Kit::opt( 'staff_fee' ), (float) WBWQQ_Kit::opt( 'min_total' ) ),
			'est'   => WBWQQ_Kit::opt( 'show_estimate' ) ? 1 : 0,
		);
	}

	public static function js_text() {
		return array(
			/* translators: 1: number of guests, 2: price per person, 3: package */
			'each'     => __( '%1$s guests × %2$s (%3$s)', 'wbw-qq-slug' ),
			'delivery' => __( 'Delivery', 'wbw-qq-slug' ),
			'staff'    => __( 'Serving staff', 'wbw-qq-slug' ),
			'least'    => __( 'Up to the smallest order', 'wbw-qq-slug' ),
			'total'    => __( 'Estimate', 'wbw-qq-slug' ),
			/* translators: 1: package, 2: number of guests */
			'min'      => __( '%1$s is for at least %2$s guests.', 'wbw-qq-slug' ),
			/* translators: 1: package, 2: number of guests */
			'max'      => __( '%1$s is for at most %2$s guests.', 'wbw-qq-slug' ),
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
		$wish = WBWQQ_Kit::get( 'wbwqq_package' );
		foreach ( self::packages() as $id => $p ) {
			if ( (string) $id === $wish || ( '' === $wish && '' !== $atts['package'] && 0 === strcasecmp( $p['name'], trim( $atts['package'] ) ) ) ) {
				$start['package'] = (string) $id;
				if ( $p['min'] ) {
					$start['guests'] = (string) max( $p['min'], (int) WBWQQ_Kit::opt( 'min_guests' ) );
				}
			}
		}
		$intro   = (string) WBWQQ_Kit::opt( 'intro' );
		$privacy = (string) WBWQQ_Kit::opt( 'privacy' );
		$box     = WBWQQ_Kit::opt( 'show_estimate' ) && self::packages() ? '<div class="wbwqq-estimate" data-estimate aria-live="polite" hidden><p class="wbwqq-est-head"></p><ul class="wbwqq-est-lines" role="list"></ul><p class="wbwqq-note">' . esc_html( WBWQQ_Kit::opt( 'est_note' ) ) . '</p></div>' : '';
		return WBWQQ_Kit::open( 'wbwqq-ask', self::data() ) . '<span id="wbwqq-ask" class="wbwqq-anchor"></span>' . WBWQQ_Kit::title( $atts['title'], WBWQQ_Kit::opt( 'title' ) ) . ( '' === $intro ? '' : '<p class="wbwqq-intro">' . nl2br( esc_html( $intro ) ) . '</p>' )
			. WBWQQ_Forms::render(
				'inquiry',
				$start,
				array(),
				array(
					'more'  => WBWQQ_Kit::whatsapp( __( 'Hello, I would like to ask about catering for an event.', 'wbw-qq-slug' ) ),
					'after' => $box . ( '' !== $privacy ? '<p class="wbwqq-note">' . esc_html( $privacy ) . '</p>' : '' ),
				)
			)
			. WBWQQ_Kit::close();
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
		$page = isset( $_POST['wbwqq_page'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['wbwqq_page'] ) ), '' ) : '';
		$lock = WBWQQ_Kit::lock( 'catering' );
		$why  = self::date_problem( $v['date'] );
		if ( $why ) {
			WBWQQ_Kit::unlock( $lock );
			return new WP_Error( 'wbwqq', $why, array( 'date' => $why ) );
		}
		$id = WBWQQ_Records::add(
			self::ASK,
			array(
				'status'   => 'new',
				'page'     => $page,
				'estimate' => $est && WBWQQ_Kit::opt( 'show_estimate' ) ? (string) $est['total'] : '',
			) + $v
		);
		WBWQQ_Kit::unlock( $lock );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'wbwqq', __( 'Your inquiry could not be saved. Please call us.', 'wbw-qq-slug' ) );
		}
		$rows = WBWQQ_Records::rows( $id, array( 'kind', 'date', 'time', 'until', 'guests', 'service', 'address', 'package', 'estimate', 'diets', 'menu', 'budget', 'name', 'company', 'email', 'phone' ) );
		$day  = WBWQQ_Kit::day( $v['date'] );
		/* translators: 1: number of guests, 2: date */
		$what = sprintf( __( 'Catering for %1$s guests on %2$s', 'wbw-qq-slug' ), number_format_i18n( (int) $v['guests'] ), $day );
		$say  = (string) WBWQQ_Kit::opt( 'thanks' );
		if ( $est && WBWQQ_Kit::opt( 'show_estimate' ) ) {
			/* translators: %s: amount */
			$say .= "\n\n" . sprintf( __( 'Your estimate: %s', 'wbw-qq-slug' ), WBWQQ_Kit::money( $est['total'] ) ) . "\n" . WBWQQ_Kit::opt( 'est_note' );
		}
		/* translators: %s: date */
		WBWQQ_Forms::announce( $id, $what, $rows, $v['email'], sprintf( __( 'Your catering inquiry for %s', 'wbw-qq-slug' ), $day ), $say );
		unset( $raw );
		return array( 'message' => $say );
	}

	/* ------------------------------------------------------------ packages on the page */

	public static function show_packages( $atts ) {
		$atts  = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'columns' => '', 'form' => '' );
		$packs = self::packages();
		if ( ! $packs ) {
			return WBWQQ_Kit::hint( __( 'There is no package yet. Add one under Catering → Packages.', 'wbw-qq-slug' ) );
		}
		$form = '' !== trim( $atts['form'] ) ? esc_url_raw( trim( $atts['form'] ) ) : (string) WBWQQ_Kit::opt( 'form_page' );
		$form = '' !== $form ? $form : WBWQQ_Kit::address();
		$cols = in_array( $atts['columns'], array( '2', '4' ), true ) ? $atts['columns'] : '3';
		$out  = '';
		foreach ( $packs as $id => $p ) {
			$pic   = '<div class="wbwqq-pic">' . ( $p['picture'] ? wp_get_attachment_image( $p['picture'], 'medium_large', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : WBWQQ_Kit::car() ) . '</div>';
			$text  = '<h3>' . esc_html( $p['name'] ) . '</h3>';
			/* translators: %s: price */
			$text .= '<p class="wbwqq-price">' . esc_html( WBWQQ_Kit::money( $p['price'] ) ) . ' <span class="wbwqq-per">' . esc_html__( 'per person', 'wbw-qq-slug' ) . '</span></p>';
			$range = self::guest_range( $p );
			$text .= '' !== $range ? '<p class="wbwqq-range-text">' . esc_html( $range ) . '</p>' : '';
			$text .= '' !== $p['about'] ? '<p>' . nl2br( esc_html( $p['about'] ) ) . '</p>' : '';
			$text .= $p['includes'] ? '<ul class="wbwqq-incl">' . implode( '', array_map( static function ( $i ) { return '<li>' . esc_html( $i ) . '</li>'; }, $p['includes'] ) ) . '</ul>' : ''; // phpcs:ignore
			$text .= $p['diet'] ? '<p class="wbwqq-diets">' . implode( ' ', array_map( static function ( $d ) { return WBWQQ_Kit::badge( $d, 'plain' ); }, $p['diet'] ) ) . '</p>' : ''; // phpcs:ignore
			/* translators: %s: package */
			$text .= '<p class="wbwqq-pick-it"><a class="wbwqq-btn" href="' . esc_url( add_query_arg( 'wbwqq_package', $id, remove_query_arg( 'wbwqq_package', $form ) ) . '#wbwqq-ask' ) . '" aria-label="' . esc_attr( sprintf( __( 'Ask for %s', 'wbw-qq-slug' ), $p['name'] ) ) . '">' . esc_html__( 'Ask for this package', 'wbw-qq-slug' ) . '</a></p>';
			$out  .= '<li class="wbwqq-card wbwqq-pack">' . $pic . '<div class="wbwqq-text">' . $text . '</div></li>';
		}
		return WBWQQ_Kit::open( 'wbwqq-packs' ) . WBWQQ_Kit::title( $atts['title'], __( 'Catering packages', 'wbw-qq-slug' ) ) . '<ul class="wbwqq-cards wbwqq-c' . esc_attr( $cols ) . '" role="list">' . $out . '</ul>' . WBWQQ_Kit::close();
	}

	/* ------------------------------------------------------------ dashboard */

	/** After saving: tell a new person, warn about a full day, and send the answer when asked to. */
	public static function saved( $id, $type, $v, $old ) {
		if ( self::ASK !== $type ) {
			self::$packs = null;
			return '' !== (string) $v['max'] && (int) $v['max'] < (int) $v['min'] ? __( 'The largest number of guests is smaller than the smallest, so nobody can choose this package.', 'wbw-qq-slug' ) : '';
		}
		$say = array();
		if ( '' !== (string) $v['staff'] && (string) $v['staff'] !== (string) $old['staff'] && (int) $v['staff'] !== get_current_user_id() && WBWQQ_Kit::opt( 'tell_staff' ) ) {
			$user = get_userdata( (int) $v['staff'] );
			if ( $user ) {
				self::tell( $user->user_email, __( 'A catering inquiry for you: {name}', 'wbw-qq-slug' ), $id );
			}
		}
		if ( $v['follow'] !== $old['follow'] ) {
			delete_post_meta( $id, '_wbwqq_told' );
		}
		if ( $v['date'] !== $old['date'] ) {
			delete_post_meta( $id, '_wbwqq_soon' );
		}
		$most = (int) WBWQQ_Kit::opt( 'per_day' );
		if ( 'booked' === $v['status'] && '' !== $v['date'] && $most > 0 ) {
			$n = count( self::booked_on( $v['date'], $id ) ) + 1;
			if ( $n > $most ) {
				/* translators: 1: number of events, 2: date, 3: number in the settings */
				$say[] = sprintf( __( 'There are now %1$s booked events on %2$s, more than the %3$s in the settings.', 'wbw-qq-slug' ), number_format_i18n( $n ), WBWQQ_Kit::day( $v['date'] ), number_format_i18n( $most ) );
			}
		}
		$rows  = WBWQQ_Records::rows( $id, array( 'kind', 'date', 'time', 'until', 'guests', 'service', 'address', 'package', 'quote', 'deposit' ) );
		$say[] = WBWQQ_Forms::answer( $id, $v, '' !== $v['date'] ? sprintf( /* translators: %s: date */ __( 'Your catering inquiry for %s', 'wbw-qq-slug' ), WBWQQ_Kit::day( $v['date'] ) ) : __( 'Your catering inquiry', 'wbw-qq-slug' ), $rows );
		return implode( ' ', array_filter( $say ) );
	}

	private static function tell( $to, $subject, $id ) {
		$rows = WBWQQ_Records::rows( $id, array( 'status', 'follow', 'kind', 'date', 'time', 'until', 'guests', 'service', 'address', 'package', 'diets', 'menu', 'quote', 'deposit', 'name', 'company', 'phone', 'email', 'note' ) );
		WBWQQ_Kit::mail( $to, $subject, WBWQQ_Kit::lines( $rows ) . "\n" . __( 'Open it:', 'wbw-qq-slug' ) . ' ' . admin_url( 'post.php?action=edit&post=' . $id ) . "\n\n{site}\n", array( 'name' => WBWQQ_Kit::name( $id ) ) );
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
		if ( WBWQQ_Kit::opt( 'remind' ) ) {
			$ids = $find(
				array(
					array( 'key' => '_wbwqq_follow', 'value' => WBWQQ_Kit::today(), 'compare' => '<=', 'type' => 'CHAR' ),
					array( 'key' => '_wbwqq_follow', 'value' => '', 'compare' => '!=' ),
					array( 'key' => '_wbwqq_told', 'compare' => 'NOT EXISTS' ),
				)
			);
			foreach ( $ids as $id ) {
				update_post_meta( $id, '_wbwqq_told', WBWQQ_Kit::today() );
				if ( in_array( WBWQQ_Records::get( $id, 'status' ), array( 'done', 'lost' ), true ) ) {
					continue;
				}
				$user = get_userdata( (int) WBWQQ_Records::get( $id, 'staff' ) );
				self::tell( $user ? $user->user_email : WBWQQ_Kit::team(), __( 'Follow up today: {name}', 'wbw-qq-slug' ), $id );
			}
		}
		$soon = (int) WBWQQ_Kit::opt( 'soon' );
		if ( $soon > 0 ) {
			$last = gmdate( 'Y-m-d', strtotime( WBWQQ_Kit::today() . ' 12:00:00 UTC' ) + $soon * DAY_IN_SECONDS );
			$ids  = $find(
				array(
					array( 'key' => '_wbwqq_status', 'value' => 'booked' ),
					array( 'key' => '_wbwqq_date', 'value' => array( WBWQQ_Kit::today(), $last ), 'compare' => 'BETWEEN', 'type' => 'CHAR' ),
					array( 'key' => '_wbwqq_soon', 'compare' => 'NOT EXISTS' ),
				)
			);
			foreach ( $ids as $id ) {
				update_post_meta( $id, '_wbwqq_soon', WBWQQ_Kit::today() );
				$user = get_userdata( (int) WBWQQ_Records::get( $id, 'staff' ) );
				/* translators: %s: date */
				self::tell( $user ? array_unique( array_merge( array( $user->user_email ), WBWQQ_Kit::team() ) ) : WBWQQ_Kit::team(), sprintf( __( 'Catering on %s: {name}', 'wbw-qq-slug' ), WBWQQ_Kit::day( WBWQQ_Records::get( $id, 'date' ) ) ), $id );
			}
		}
	}

	public static function admin_menu() {
		self::$hook = add_submenu_page( 'edit.php?post_type=' . self::ASK, __( 'Event overview', 'wbw-qq-slug' ), __( 'Event overview', 'wbw-qq-slug' ), 'edit_others_posts', 'wbwqq-overview', array( __CLASS__, 'overview' ), 1 );
	}

	public static function admin_assets( $hook ) {
		if ( $hook === self::$hook ) {
			wp_enqueue_style( 'wbwqq-app' );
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
			$list[ $id ] = WBWQQ_Records::all( $id ) + array( 'id' => $id );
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
		$today  = WBWQQ_Kit::today();
		$ahead  = gmdate( 'Y-m-d', strtotime( $today . ' 12:00:00 UTC' ) + 90 * DAY_IN_SECONDS );
		$coming = self::inquiries(
			array(
				array( 'key' => '_wbwqq_status', 'value' => array( 'quote', 'booked' ), 'compare' => 'IN' ),
				array( 'key' => '_wbwqq_date', 'value' => array( $today, $ahead ), 'compare' => 'BETWEEN', 'type' => 'CHAR' ),
			)
		);
		$open   = self::inquiries( array( array( 'key' => '_wbwqq_status', 'value' => 'new' ) ), 'new' );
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
		echo '<div class="wrap wbwqq-overview"><h1 class="wp-heading-inline">' . esc_html__( 'Event overview', 'wbw-qq-slug' ) . '</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'post-new.php?post_type=' . self::ASK ) ) . '">' . esc_html__( 'Add inquiry', 'wbw-qq-slug' ) . '</a> <button type="button" class="page-title-action" onclick="window.print()">' . esc_html__( 'Print', 'wbw-qq-slug' ) . '</button><hr class="wp-header-end">';
		$tiles = array(
			array( count( $open ), __( 'New inquiries', 'wbw-qq-slug' ), $late ? sprintf( /* translators: %s: number */ _n( '%s waits longer than 2 days', '%s wait longer than 2 days', $late, 'wbw-qq-slug' ), number_format_i18n( $late ) ) : __( 'None waits long', 'wbw-qq-slug' ), $late ? 'is-bad' : '' ),
			array( count( wp_list_filter( $coming, array( 'status' => 'quote' ) ) ), __( 'Quotes without an answer', 'wbw-qq-slug' ), __( 'Events in the next 90 days', 'wbw-qq-slug' ), '' ),
			array( count( $booked ), __( 'Booked events', 'wbw-qq-slug' ), __( 'In the next 90 days', 'wbw-qq-slug' ), '' ),
			array( WBWQQ_Kit::money( $worth ), __( 'Value of booked events', 'wbw-qq-slug' ), __( 'Quotes, or else estimates', 'wbw-qq-slug' ), 'is-good' ),
		);
		echo '<ul class="wbwqq-tiles" role="list">';
		foreach ( $tiles as $t ) {
			echo '<li class="' . esc_attr( $t[3] ) . '"><strong>' . esc_html( is_int( $t[0] ) ? number_format_i18n( $t[0] ) : $t[0] ) . '</strong><span>' . esc_html( $t[1] ) . '</span><small>' . esc_html( $t[2] ) . '</small></li>';
		}
		echo '</ul>';
		echo '<h2>' . esc_html__( 'Coming events', 'wbw-qq-slug' ) . '</h2>';
		if ( ! $coming ) {
			echo '<p>' . esc_html__( 'No booked event and no open quote in the next 90 days.', 'wbw-qq-slug' ) . '</p>';
		} else {
			$per  = array_count_values( wp_list_pluck( $booked, 'date' ) );
			$most = (int) WBWQQ_Kit::opt( 'per_day' );
			$rows = array();
			foreach ( $coming as $e ) {
				$days   = WBWQQ_Kit::days_to( $e['date'] );
				$when   = esc_html( WBWQQ_Kit::day( $e['date'], 'D, ' . get_option( 'date_format' ) ) ) . ( '' !== $e['time'] ? '<br><small>' . esc_html( WBWQQ_Kit::hour( $e['time'] ) . ( '' !== $e['until'] ? ' – ' . WBWQQ_Kit::hour( $e['until'] ) : '' ) ) . '</small>' : '' );
				/* translators: %s: number of days */
				$when  .= '<br><small>' . esc_html( 0 === $days ? __( 'Today', 'wbw-qq-slug' ) : sprintf( _n( 'In %s day', 'In %s days', $days, 'wbw-qq-slug' ), number_format_i18n( $days ) ) ) . '</small>';
				$when  .= $most > 0 && isset( $per[ $e['date'] ] ) && $per[ $e['date'] ] > $most ? '<br><span class="wbwqq-state is-off">' . esc_html__( 'More events than you can cater', 'wbw-qq-slug' ) . '</span>' : '';
				$food   = '' !== (string) $e['package'] ? WBWQQ_Kit::name( (int) $e['package'] ) : __( 'Own menu', 'wbw-qq-slug' );
				$food  .= '' !== $e['diets'] ? "\n" . $e['diets'] : '';
				$price  = '' !== (string) $e['quote'] ? WBWQQ_Kit::money( $e['quote'] ) : ( '' !== (string) $e['estimate'] ? sprintf( /* translators: %s: amount */ __( 'Estimate %s', 'wbw-qq-slug' ), WBWQQ_Kit::money( $e['estimate'] ) ) : '—' );
				$price .= '' !== (string) $e['deposit'] ? "\n" . sprintf( /* translators: %s: amount */ $e['paid'] ? __( 'Deposit %s paid', 'wbw-qq-slug' ) : __( 'Deposit %s open', 'wbw-qq-slug' ), WBWQQ_Kit::money( $e['deposit'] ) ) : '';
				$rows[] = array(
					array( 'html' => $when ),
					$edit( $e, $e['name'] . ( '' !== $e['kind'] ? ' – ' . $e['kind'] : '' ) ),
					number_format_i18n( (int) $e['guests'] ),
					array( 'html' => esc_html( isset( self::services()[ $e['service'] ] ) ? self::services()[ $e['service'] ] : '' ) . ( '' !== $e['address'] ? '<br><small>' . nl2br( esc_html( $e['address'] ) ) . '</small>' : '' ) ),
					array( 'html' => nl2br( esc_html( $food ) ) ),
					array( 'html' => nl2br( esc_html( $price ) ) ),
					array( 'html' => '<span class="wbwqq-state is-' . esc_attr( $e['status'] ) . '">' . esc_html( self::statuses()[ $e['status'] ] ) . '</span>' ),
				);
			}
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWQQ_Kit::table().
			echo WBWQQ_Kit::table( array( __( 'Date', 'wbw-qq-slug' ), __( 'Guest and event', 'wbw-qq-slug' ), __( 'Guests', 'wbw-qq-slug' ), __( 'Service', 'wbw-qq-slug' ), __( 'Food', 'wbw-qq-slug' ), __( 'Price', 'wbw-qq-slug' ), __( 'Status', 'wbw-qq-slug' ) ), $rows );
		}
		echo '<h2>' . esc_html__( 'New inquiries', 'wbw-qq-slug' ) . '</h2>';
		if ( ! $open ) {
			echo '<p>' . esc_html__( 'Every inquiry has an answer.', 'wbw-qq-slug' ) . '</p>';
		} else {
			$rows = array();
			foreach ( $open as $e ) {
				$rows[] = array(
					/* translators: %s: time, for example 3 hours */
					sprintf( __( '%s ago', 'wbw-qq-slug' ), human_time_diff( (int) get_post_time( 'U', true, $e['id'] ) ) ),
					$edit( $e, $e['name'] ),
					'' !== $e['date'] ? WBWQQ_Kit::day( $e['date'] ) : '—',
					number_format_i18n( (int) $e['guests'] ),
					'' !== (string) $e['package'] ? WBWQQ_Kit::name( (int) $e['package'] ) : __( 'Own menu', 'wbw-qq-slug' ),
					'' !== (string) $e['budget'] ? WBWQQ_Kit::money( $e['budget'] ) : '—',
				);
			}
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWQQ_Kit::table().
			echo WBWQQ_Kit::table( array( __( 'Sent', 'wbw-qq-slug' ), __( 'Guest', 'wbw-qq-slug' ), __( 'Event date', 'wbw-qq-slug' ), __( 'Guests', 'wbw-qq-slug' ), __( 'Package', 'wbw-qq-slug' ), __( 'Budget', 'wbw-qq-slug' ) ), $rows );
		}
		echo '</div>';
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose who gets the inquiries', 'wbw-qq-slug' ), __( 'On the E-mail and privacy tab, enter one or more e-mail addresses and read the texts.', 'wbw-qq-slug' ) ),
			array( __( 'Set your rules', 'wbw-qq-slug' ), __( 'On the Form and Dates tabs: kinds of event, services, the smallest and largest event, the days of notice and the fully booked dates.', 'wbw-qq-slug' ) ),
			array( __( 'Add packages', 'wbw-qq-slug' ), __( 'Catering → Packages → Add: a name, a price per person, the number of guests, what is included and a picture. Guests see an estimate when they choose one.', 'wbw-qq-slug' ) ),
			array( __( 'Add the form and the packages to a page', 'wbw-qq-slug' ), __( 'Add the blocks or [wbw_catering_inquiry] and [wbw_catering_packages]. The button of a package chooses it in the form.', 'wbw-qq-slug' ) ),
			array( __( 'Send a quote', 'wbw-qq-slug' ), __( 'Open an inquiry, enter the quoted price and the deposit, write your answer, tick “E-mail this answer” and save. Set the status to Booked when the guest agrees.', 'wbw-qq-slug' ) ),
			array( __( 'Keep track', 'wbw-qq-slug' ), __( 'Catering → Event overview shows new inquiries and the coming events. The team gets an e-mail some days before each booked event.', 'wbw-qq-slug' ) ),
		);
	}
}
