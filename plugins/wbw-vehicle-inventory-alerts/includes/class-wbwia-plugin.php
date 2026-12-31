<?php
/**
 * Saved searches for vehicles, and the e-mails about new ones.
 *
 * New vehicles go into a short list. Once an hour the list is compared with the alerts, so nothing is searched when nothing is new.
 *
 * @package WBWIA
 */

defined( 'ABSPATH' ) || exit;

class WBWIA_Plugin {

	const VEHICLE = 'wbwia_vehicle';
	const ALERT   = 'wbwia_alert';
	/** Vehicles of the plugin WBW Vehicle Inventory Search. */
	const OTHER   = 'wbwvi_vehicle';
	const NEWS    = 'wbwia_store';

	public static function init() {
		add_action( 'transition_post_status', array( __CLASS__, 'published' ), 10, 3 );
		add_action( 'wbwia_cron', array( __CLASS__, 'work' ) );
		add_action( 'template_redirect', array( __CLASS__, 'quiet_page' ) );
		add_action( 'admin_post_wbwia_stop', array( __CLASS__, 'one_click' ) );
		add_action( 'admin_post_nopriv_wbwia_stop', array( __CLASS__, 'one_click' ) );
	}

	public static function menu() {
		return __( 'Inventory Alerts', 'wbw-vehicle-inventory-alerts' );
	}

	public static function icon() {
		return 'dashicons-email-alt';
	}

	public static function about() {
		return __( 'Visitors save a search and get an e-mail about new vehicles.', 'wbw-vehicle-inventory-alerts' );
	}

	public static function colours() {
		return array( '#be185d', __( 'Signal Pink', 'wbw-vehicle-inventory-alerts' ) );
	}

	/* ------------------------------------------------------------ entries */

	private static function fuels() {
		return array(
			'petrol'   => __( 'Petrol', 'wbw-vehicle-inventory-alerts' ),
			'diesel'   => __( 'Diesel', 'wbw-vehicle-inventory-alerts' ),
			'hybrid'   => __( 'Hybrid', 'wbw-vehicle-inventory-alerts' ),
			'plugin'   => __( 'Plug-in hybrid', 'wbw-vehicle-inventory-alerts' ),
			'electric' => __( 'Electric', 'wbw-vehicle-inventory-alerts' ),
			'gas'      => __( 'CNG / LPG', 'wbw-vehicle-inventory-alerts' ),
			'other'    => __( 'Other', 'wbw-vehicle-inventory-alerts' ),
		);
	}

	private static function gears() {
		return array(
			'automatic' => __( 'Automatic', 'wbw-vehicle-inventory-alerts' ),
			'manual'    => __( 'Manual', 'wbw-vehicle-inventory-alerts' ),
			'cvt'       => __( 'CVT', 'wbw-vehicle-inventory-alerts' ),
			'single'    => __( 'Single speed', 'wbw-vehicle-inventory-alerts' ),
		);
	}

	private static function bodies() {
		return array( __( 'Sedan', 'wbw-vehicle-inventory-alerts' ), __( 'SUV', 'wbw-vehicle-inventory-alerts' ), __( 'Hatchback', 'wbw-vehicle-inventory-alerts' ), __( 'Coupe', 'wbw-vehicle-inventory-alerts' ), __( 'Estate', 'wbw-vehicle-inventory-alerts' ), __( 'Convertible', 'wbw-vehicle-inventory-alerts' ), __( 'Pickup', 'wbw-vehicle-inventory-alerts' ), __( 'Van', 'wbw-vehicle-inventory-alerts' ) );
	}

	private static function times() {
		return array(
			'now'  => __( 'As soon as possible', 'wbw-vehicle-inventory-alerts' ),
			'day'  => __( 'Once a day', 'wbw-vehicle-inventory-alerts' ),
			'week' => __( 'Once a week', 'wbw-vehicle-inventory-alerts' ),
		);
	}

	private static function search_fields() {
		return array(
			'make'         => array( 'type' => 'text', 'label' => __( 'Make', 'wbw-vehicle-inventory-alerts' ), 'max' => 60 ),
			'model'        => array( 'type' => 'text', 'label' => __( 'Model', 'wbw-vehicle-inventory-alerts' ), 'max' => 60 ),
			'year_from'    => array( 'type' => 'year', 'label' => __( 'Year from', 'wbw-vehicle-inventory-alerts' ) ),
			'year_to'      => array( 'type' => 'year', 'label' => __( 'Year to', 'wbw-vehicle-inventory-alerts' ) ),
			'price_from'   => array( 'type' => 'money', 'label' => __( 'Price from', 'wbw-vehicle-inventory-alerts' ) ),
			'price_to'     => array( 'type' => 'money', 'label' => __( 'Price to', 'wbw-vehicle-inventory-alerts' ) ),
			'body'         => array( 'type' => 'text', 'label' => __( 'Body type', 'wbw-vehicle-inventory-alerts' ), 'max' => 40 ),
			'fuel'         => array( 'type' => 'choice', 'label' => __( 'Fuel type', 'wbw-vehicle-inventory-alerts' ), 'options' => self::fuels() ),
			'transmission' => array( 'type' => 'choice', 'label' => __( 'Transmission', 'wbw-vehicle-inventory-alerts' ), 'options' => self::gears() ),
		);
	}

	public static function types() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}
		$types = array(
			self::VEHICLE => array(
				'one'     => __( 'Vehicle', 'wbw-vehicle-inventory-alerts' ),
				'many'    => __( 'Vehicles', 'wbw-vehicle-inventory-alerts' ),
				'public'  => true,
				'base'    => 'base',
				'title'   => array( 'year', 'make', 'model' ),
				'editor'  => true,
				'picture' => true,
				'gallery' => true,
				'csv'     => 'both',
				'intro'   => __( 'People with a matching alert get an e-mail once the vehicle is published. If you use WBW Vehicle Inventory Search, add your vehicles there instead.', 'wbw-vehicle-inventory-alerts' ),
				'fields'  => array(
					'make'         => array( 'type' => 'text', 'label' => __( 'Make', 'wbw-vehicle-inventory-alerts' ), 'required' => true, 'max' => 60, 'suggest' => true, 'filter' => true ),
					'model'        => array( 'type' => 'text', 'label' => __( 'Model', 'wbw-vehicle-inventory-alerts' ), 'required' => true, 'max' => 60, 'suggest' => true ),
					'year'         => array( 'type' => 'year', 'label' => __( 'Year', 'wbw-vehicle-inventory-alerts' ), 'required' => true ),
					'price'        => array( 'type' => 'money', 'label' => __( 'Price', 'wbw-vehicle-inventory-alerts' ), 'column' => true, 'help' => __( 'Empty: “Price on request”. Alerts with a price range then do not match.', 'wbw-vehicle-inventory-alerts' ) ),
					'mileage'      => array( 'type' => 'whole', 'label' => __( 'Mileage', 'wbw-vehicle-inventory-alerts' ), 'unit' => WBWIA_Kit::opt( 'distance' ), 'max' => 9999999 ),
					'body'         => array( 'type' => 'text', 'label' => __( 'Body type', 'wbw-vehicle-inventory-alerts' ), 'max' => 40, 'suggest' => self::bodies() ),
					'fuel'         => array( 'type' => 'choice', 'label' => __( 'Fuel type', 'wbw-vehicle-inventory-alerts' ), 'options' => self::fuels() ),
					'transmission' => array( 'type' => 'choice', 'label' => __( 'Transmission', 'wbw-vehicle-inventory-alerts' ), 'options' => self::gears() ),
					'status'       => array( 'type' => 'choice', 'label' => __( 'Availability', 'wbw-vehicle-inventory-alerts' ), 'empty' => false, 'default' => 'available', 'column' => true, 'filter' => true, 'options' => array( 'available' => __( 'Available', 'wbw-vehicle-inventory-alerts' ), 'reserved' => __( 'Reserved', 'wbw-vehicle-inventory-alerts' ), 'sold' => __( 'Sold', 'wbw-vehicle-inventory-alerts' ) ) ),
				),
			),
			self::ALERT   => array(
				'one'     => __( 'Alert', 'wbw-vehicle-inventory-alerts' ),
				'many'    => __( 'Alerts', 'wbw-vehicle-inventory-alerts' ),
				'title'   => array( 'email' ),
				'add'     => false,
				'csv'     => 'export',
				'columns' => array( 'search' => __( 'Search', 'wbw-vehicle-inventory-alerts' ), 'sent' => __( 'Vehicles sent', 'wbw-vehicle-inventory-alerts' ) ),
				'fields'  => array(
					'email'  => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-vehicle-inventory-alerts' ), 'required' => true ),
					'status' => array( 'type' => 'choice', 'label' => __( 'Status', 'wbw-vehicle-inventory-alerts' ), 'empty' => false, 'default' => 'wait', 'column' => true, 'filter' => true, 'options' => array( 'wait' => __( 'Not confirmed', 'wbw-vehicle-inventory-alerts' ), 'on' => __( 'Active', 'wbw-vehicle-inventory-alerts' ), 'pause' => __( 'Paused', 'wbw-vehicle-inventory-alerts' ) ) ),
					'often'  => array( 'type' => 'choice', 'label' => __( 'How often', 'wbw-vehicle-inventory-alerts' ), 'empty' => false, 'default' => 'day', 'column' => true, 'options' => self::times() ),
				) + self::search_fields(),
			),
		);
		return $types;
	}

	public static function column( $key, $id ) {
		return esc_html( 'search' === $key ? self::words( $id ) : number_format_i18n( (int) get_post_meta( $id, '_wbwia_count', true ) ) );
	}

	/** Is another WBW list of vehicles here and in use? */
	private static function kinds() {
		return WBWIA_Kit::opt( 'other' ) && post_type_exists( self::OTHER ) ? array( self::VEHICLE, self::OTHER ) : array( self::VEHICLE );
	}

	/** One value of a vehicle, from this plugin or from the inventory plugin. */
	private static function of( $id, $key ) {
		return (string) get_post_meta( $id, ( self::OTHER === get_post_type( $id ) ? '_wbwvi_' : '_wbwia_' ) . $key, true );
	}

	/** Makes, models or body types that visitors can pick from. */
	private static function known( $key ) {
		global $wpdb;
		$list = wp_cache_get( 'known_' . $key, 'wbwia' );
		if ( ! is_array( $list ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one small query.
			$list = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key IN (%s, %s) AND p.post_type IN (%s, %s) AND p.post_status = 'publish' AND m.meta_value <> '' ORDER BY m.meta_value LIMIT 500", '_wbwia_' . $key, in_array( self::OTHER, self::kinds(), true ) ? '_wbwvi_' . $key : '', self::VEHICLE, self::OTHER ) );
			wp_cache_set( 'known_' . $key, $list, 'wbwia', 300 );
		}
		return $list;
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		$letter = static function ( $label, $text, $words ) {
			return array( 'type' => 'area', 'label' => $label, 'default' => $text, 'rows' => 9, 'help' => __( 'You can use:', 'wbw-vehicle-inventory-alerts' ) . ' ' . $words );
		};
		return array(
			'general' => array(
				'label'  => __( 'Alerts', 'wbw-vehicle-inventory-alerts' ),
				'fields' => array(
					'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-vehicle-inventory-alerts' ), 'default' => __( 'Get an e-mail when your vehicle arrives', 'wbw-vehicle-inventory-alerts' ), 'help' => __( 'Leave empty to hide it.', 'wbw-vehicle-inventory-alerts' ) ),
					'intro'   => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-vehicle-inventory-alerts' ), 'default' => __( 'Tell us what you are looking for. Leave a field empty when it does not matter.', 'wbw-vehicle-inventory-alerts' ) ),
					'page'    => array( 'type' => 'page', 'label' => __( 'Page with the form', 'wbw-vehicle-inventory-alerts' ), 'help' => __( 'The links in the e-mails open it. Not set: the page where the form was opened last.', 'wbw-vehicle-inventory-alerts' ) ),
					'often'   => array( 'type' => 'checks', 'label' => __( 'How often people can get e-mails', 'wbw-vehicle-inventory-alerts' ), 'options' => self::times(), 'default' => array( 'now', 'day', 'week' ), 'help' => __( 'With only one, visitors are not asked. None: once a day.', 'wbw-vehicle-inventory-alerts' ) ),
					'hour'    => array( 'type' => 'whole', 'label' => __( 'Daily and weekly e-mails from (hour)', 'wbw-vehicle-inventory-alerts' ), 'default' => 8, 'min' => 0, 'max' => 23 ),
					'other'   => array( 'type' => 'check', 'label' => __( 'WBW Vehicle Inventory Search', 'wbw-vehicle-inventory-alerts' ), 'text' => __( 'Also send alerts for the vehicles of this plugin, when it is active', 'wbw-vehicle-inventory-alerts' ), 'default' => 1 ),
					'most'    => array( 'type' => 'whole', 'label' => __( 'Alerts for one e-mail address', 'wbw-vehicle-inventory-alerts' ), 'default' => 10, 'min' => 1, 'max' => 100 ),
					'batch'   => array( 'type' => 'whole', 'label' => __( 'Alert e-mails in one hour', 'wbw-vehicle-inventory-alerts' ), 'default' => 100, 'min' => 1, 'max' => 1000, 'help' => __( 'The rest follows in the next hour. Ask your host how many e-mails are allowed.', 'wbw-vehicle-inventory-alerts' ) ),
					'hourly'  => array( 'type' => 'whole', 'label' => __( 'Forms per visitor per hour', 'wbw-vehicle-inventory-alerts' ), 'default' => 10, 'min' => 1, 'max' => 500 ),
					'consent' => array( 'type' => 'area', 'label' => __( 'Consent text', 'wbw-vehicle-inventory-alerts' ), 'default' => __( 'I want to get e-mails about new vehicles for this search. I can stop them at any time.', 'wbw-vehicle-inventory-alerts' ), 'help' => __( 'Visitors must tick this. Leave empty to leave it out.', 'wbw-vehicle-inventory-alerts' ) ),
				),
			),
			'mail'    => array(
				'label'  => __( 'E-mails', 'wbw-vehicle-inventory-alerts' ),
				'intro'  => __( 'If you leave out the link to stop the e-mails, the plugin adds it at the end.', 'wbw-vehicle-inventory-alerts' ),
				'fields' => array(
					'ask_subject'  => array( 'type' => 'text', 'label' => __( 'Confirmation: subject', 'wbw-vehicle-inventory-alerts' ), 'class' => 'regular-text', 'default' => __( 'Please confirm your vehicle alert', 'wbw-vehicle-inventory-alerts' ) ),
					'ask_letter'   => $letter( __( 'Confirmation: text', 'wbw-vehicle-inventory-alerts' ), __( "Hello,\n\nsomebody asked for e-mails about new vehicles at {site} with this address:\n{search}\n\nConfirm it here:\n{link}\n\nIf it was not you, do nothing. The request is deleted after 7 days.", 'wbw-vehicle-inventory-alerts' ), '{search}, {link}, {site}, {url}' ),
					'news_subject' => array( 'type' => 'text', 'label' => __( 'New vehicles: subject', 'wbw-vehicle-inventory-alerts' ), 'class' => 'regular-text', 'default' => __( 'New at {site}: {first}', 'wbw-vehicle-inventory-alerts' ), 'help' => '{first}, {number}, {site}' ),
					'news_letter'  => $letter( __( 'New vehicles: text', 'wbw-vehicle-inventory-alerts' ), __( "Hello,\n\nthese vehicles match your search ({search}):\n\n{list}\n\nChange or stop your alerts:\n{link}\n\n{site}\n{url}", 'wbw-vehicle-inventory-alerts' ), '{search}, {list}, {number}, {link}, {site}, {url}' ),
				),
			),
			'vehicle' => array(
				'label'  => __( 'Vehicles', 'wbw-vehicle-inventory-alerts' ),
				'fields' => WBWIA_Kit::currency_fields() + array(
					'distance' => WBWIA_Kit::distance_field(),
					'base'     => array( 'type' => 'text', 'label' => __( 'Address of vehicle pages', 'wbw-vehicle-inventory-alerts' ), 'default' => 'new-vehicles', 'max' => 60, 'help' => __( 'The word before the name of the vehicle in the address. Change it before you share links: old addresses stop working.', 'wbw-vehicle-inventory-alerts' ) ),
				),
			),
		);
	}

	/** How often people can choose, at least one. */
	private static function rhythm() {
		$list = array_intersect_key( self::times(), array_flip( (array) WBWIA_Kit::opt( 'often' ) ) );
		return $list ? $list : array( 'day' => self::times()['day'] );
	}

	/* ------------------------------------------------------------ the search */

	private static function flat( $text ) {
		return trim( preg_replace( '/[\s\-_.]+/u', ' ', mb_strtolower( remove_accents( (string) $text ) ) ) );
	}

	/** Does a vehicle fit the search? A detail that the vehicle does not have never fits. */
	public static function fits( $s, $car ) {
		foreach ( array( 'make', 'body' ) as $key ) {
			if ( '' !== (string) $s[ $key ] && self::flat( $s[ $key ] ) !== self::flat( self::of( $car, $key ) ) ) {
				return false;
			}
		}
		// "Golf" also finds "Golf Variant", but "3" does not find "323".
		if ( '' !== (string) $s['model'] && 0 !== strpos( self::flat( self::of( $car, 'model' ) ) . ' ', self::flat( $s['model'] ) . ' ' ) ) {
			return false;
		}
		foreach ( array( 'fuel', 'transmission' ) as $key ) {
			if ( '' !== (string) $s[ $key ] && $s[ $key ] !== self::of( $car, $key ) ) {
				return false;
			}
		}
		foreach ( array( 'year', 'price' ) as $key ) {
			$v = self::of( $car, $key );
			if ( ( '' !== (string) $s[ $key . '_from' ] && ( '' === $v || (float) $v < (float) $s[ $key . '_from' ] ) ) || ( '' !== (string) $s[ $key . '_to' ] && ( '' === $v || (float) $v > (float) $s[ $key . '_to' ] ) ) ) {
				return false;
			}
		}
		return true;
	}

	private static function on_sale( $car ) {
		return in_array( get_post_type( $car ), self::kinds(), true ) && 'publish' === get_post_status( $car ) && ! post_password_required( $car ) && 'sold' !== self::of( $car, 'status' );
	}

	/** The search in words. */
	private static function words( $id ) {
		$s    = WBWIA_Records::all( $id );
		$part = array_filter( array( trim( $s['make'] . ' ' . $s['model'] ), $s['body'], WBWIA_Records::show( $id, 'fuel' ), WBWIA_Records::show( $id, 'transmission' ) ), 'strlen' );
		foreach ( array( 'year' => __( 'year', 'wbw-vehicle-inventory-alerts' ), 'price' => __( 'price', 'wbw-vehicle-inventory-alerts' ) ) as $key => $label ) {
			$from = (string) $s[ $key . '_from' ];
			$to   = (string) $s[ $key . '_to' ];
			$show = static function ( $v ) use ( $key ) {
				return 'price' === $key ? WBWIA_Kit::money( $v ) : $v;
			};
			if ( '' !== $from && '' !== $to ) {
				$part[] = $label . ' ' . $show( $from ) . ' – ' . $show( $to );
			} elseif ( '' !== $from ) {
				/* translators: 1: year or price, 2: value */
				$part[] = sprintf( __( '%1$s from %2$s', 'wbw-vehicle-inventory-alerts' ), $label, $show( $from ) );
			} elseif ( '' !== $to ) {
				/* translators: 1: year or price, 2: value */
				$part[] = sprintf( __( '%1$s up to %2$s', 'wbw-vehicle-inventory-alerts' ), $label, $show( $to ) );
			}
		}
		return implode( ', ', $part );
	}

	private static function price( $car ) {
		$p = self::of( $car, 'price' );
		return '' === $p ? __( 'Price on request', 'wbw-vehicle-inventory-alerts' ) : WBWIA_Kit::money( $p );
	}

	/* ------------------------------------------------------------ new vehicles and e-mails */

	/** A vehicle goes on the list of news when it is published for the first time. */
	public static function published( $new, $old, $post ) {
		if ( 'publish' !== $new || 'publish' === $old || ! in_array( $post->post_type, self::kinds(), true ) || get_post_meta( $post->ID, '_wbwia_told', true ) ) {
			return;
		}
		$list   = array_map( 'absint', (array) get_option( self::NEWS, array() ) );
		$list[] = $post->ID;
		update_option( self::NEWS, array_values( array_unique( $list ) ), false );
	}

	/** Runs once an hour. */
	public static function work() {
		$lock = WBWIA_Kit::lock( 'work' );
		if ( ! $lock ) {
			return;
		}
		self::sort_news();
		self::send_news();
		foreach ( get_posts( array( 'post_type' => self::ALERT, 'post_status' => 'any', 'numberposts' => 200, 'fields' => 'ids', 'meta_key' => '_wbwia_status', 'meta_value' => 'wait', 'date_query' => array( array( 'before' => '7 days ago' ) ) ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			wp_delete_post( $id, true );
		}
		WBWIA_Kit::unlock( $lock );
	}

	private static function sort_news() {
		$news = array_slice( array_map( 'absint', (array) get_option( self::NEWS, array() ) ), 0, 200 );
		if ( ! $news ) {
			return;
		}
		$cars = array_filter( $news, array( __CLASS__, 'on_sale_now' ) );
		$last = 0;
		$more = (bool) $cars;
		while ( $more ) {
			$ids  = self::alerts_after( $last );
			$more = 500 === count( $ids );
			update_meta_cache( 'post', $ids );
			foreach ( $ids as $id ) {
				$last = (int) $id;
				$s    = WBWIA_Records::all( $id );
				$hits = array();
				foreach ( $cars as $car ) {
					if ( self::fits( $s, $car ) ) {
						$hits[] = $car;
					}
				}
				if ( $hits ) {
					update_post_meta( $id, '_wbwia_ready', array_values( array_unique( array_merge( array_filter( (array) get_post_meta( $id, '_wbwia_ready', true ) ), $hits ) ) ) );
				}
			}
		}
		foreach ( $cars as $car ) {
			update_post_meta( $car, '_wbwia_told', 1 );
		}
		// Vehicles that came in meanwhile stay on the list.
		update_option( self::NEWS, array_values( array_diff( array_map( 'absint', (array) get_option( self::NEWS, array() ) ), $news ) ), false );
	}

	public static function on_sale_now( $car ) {
		return self::on_sale( $car );
	}

	private static function alerts_after( $last ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- in groups, only when there are new vehicles.
		return $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_wbwia_status' AND m.meta_value = 'on' WHERE p.post_type = %s AND p.post_status = 'publish' AND p.ID > %d ORDER BY p.ID LIMIT 500", self::ALERT, $last ) );
	}

	private static function send_news() {
		$left  = (int) WBWIA_Kit::opt( 'batch' );
		$late  = (int) current_time( 'G' ) >= (int) WBWIA_Kit::opt( 'hour' );
		$start = time();
		// Paused alerts do not wait here: pausing empties their list.
		foreach ( get_posts( array( 'post_type' => self::ALERT, 'post_status' => 'publish', 'numberposts' => 2000, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'meta_query' => array( array( 'key' => '_wbwia_ready', 'compare' => 'EXISTS' ) ) ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			$often = (string) WBWIA_Records::get( $id, 'often' );
			$last  = (string) get_post_meta( $id, '_wbwia_last', true );
			$days  = $last ? - WBWIA_Kit::days_to( $last ) : 999;
			if ( 'on' !== WBWIA_Records::get( $id, 'status' ) || ( 'now' !== $often && ( ! $late || $days < ( 'week' === $often ? 7 : 1 ) ) ) ) {
				continue;
			}
			if ( $left < 1 || time() - $start > 40 ) {
				break;
			}
			$cars = array_values( array_filter( (array) get_post_meta( $id, '_wbwia_ready', true ), array( __CLASS__, 'on_sale_now' ) ) );
			if ( $cars ) {
				--$left;
				if ( ! self::send_cars( $id, $cars ) ) {
					continue; // Tried again in an hour.
				}
				update_post_meta( $id, '_wbwia_last', WBWIA_Kit::today() );
				update_post_meta( $id, '_wbwia_count', (int) get_post_meta( $id, '_wbwia_count', true ) + count( $cars ) );
			}
			delete_post_meta( $id, '_wbwia_ready' );
		}
	}

	private static function send_cars( $id, $cars ) {
		$list = '';
		foreach ( array_slice( $cars, 0, 20 ) as $car ) {
			$list .= WBWIA_Kit::name( $car ) . ', ' . self::price( $car ) . "\n" . get_permalink( $car ) . "\n\n";
		}
		if ( count( $cars ) > 20 ) {
			/* translators: %s: number of vehicles */
			$list .= sprintf( __( 'And %s more on our website.', 'wbw-vehicle-inventory-alerts' ), number_format_i18n( count( $cars ) - 20 ) );
		}
		return self::send( $id, 'news', array( 'list' => trim( $list ), 'number' => number_format_i18n( count( $cars ) ), 'first' => WBWIA_Kit::name( $cars[0] ) ) );
	}

	/** One e-mail to the owner of an alert, always with a way out. */
	private static function send( $id, $kind, $words = array() ) {
		$link = self::link( $id );
		$text = (string) WBWIA_Kit::opt( $kind . '_letter' );
		if ( false === strpos( $text, '{link}' ) ) {
			$text .= "\n\n" . ( 'ask' === $kind ? __( 'Confirm it here:', 'wbw-vehicle-inventory-alerts' ) : __( 'Change or stop your alerts:', 'wbw-vehicle-inventory-alerts' ) ) . "\n{link}";
		}
		$stop = add_query_arg( array( 'action' => 'wbwia_stop', 'alert' => $id, 'key' => self::key( $id ) ), admin_url( 'admin-post.php' ) );
		$head = static function ( $mail ) use ( $stop ) {
			$mail['headers']   = (array) $mail['headers'];
			$mail['headers'][] = 'List-Unsubscribe: <' . $stop . '>';
			$mail['headers'][] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';
			return $mail;
		};
		add_filter( 'wp_mail', $head );
		$sent = WBWIA_Kit::mail( WBWIA_Records::get( $id, 'email' ), WBWIA_Kit::opt( $kind . '_subject' ), $text, $words + array( 'search' => self::words( $id ), 'link' => $link ) );
		remove_filter( 'wp_mail', $head );
		return $sent;
	}

	/* ------------------------------------------------------------ secret links */

	private static function key( $id ) {
		$key = (string) get_post_meta( $id, '_wbwia_key', true );
		if ( '' === $key ) {
			$key = wp_generate_password( 32, false );
			update_post_meta( $id, '_wbwia_key', $key );
		}
		return $key;
	}

	private static function page() {
		foreach ( array( (int) WBWIA_Kit::opt( 'page' ), (int) get_option( 'wbwia_page' ) ) as $id ) {
			if ( $id && 'publish' === get_post_status( $id ) ) {
				return get_permalink( $id );
			}
		}
		return home_url( '/' );
	}

	private static function link( $id, $say = '' ) {
		return add_query_arg( array_filter( array( 'wbwia_alert' => $id, 'wbwia_key' => self::key( $id ), 'wbwia_say' => $say ) ), self::page() );
	}

	/** The alert of a secret link, or 0. */
	private static function opened( $id, $key ) {
		$id   = is_scalar( $id ) ? absint( $id ) : 0;
		$real = $id && self::ALERT === get_post_type( $id ) && 'publish' === get_post_status( $id ) ? (string) get_post_meta( $id, '_wbwia_key', true ) : '';
		return '' !== $real && is_string( $key ) && hash_equals( $real, $key ) ? $id : 0;
	}

	/** Pages with a secret link are not stored, not indexed, and do not pass the link on. */
	public static function quiet_page() {
		if ( '' !== WBWIA_Kit::get( 'wbwia_key' ) ) {
			defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
			nocache_headers();
			header( 'Referrer-Policy: no-referrer' );
			add_filter( 'wp_robots', 'wp_robots_no_robots' );
		}
	}

	/** The unsubscribe button of e-mail programs. A plain visit only leads to the page, because some programs open every link. */
	public static function one_click() {
		// phpcs:disable WordPress.Security.NonceVerification -- the secret key of the e-mail is checked.
		$id = self::opened( isset( $_GET['alert'] ) ? sanitize_text_field( wp_unslash( $_GET['alert'] ) ) : 0, isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '' );
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			if ( $id && isset( $_POST['List-Unsubscribe'] ) ) {
				wp_delete_post( $id, true );
			}
			status_header( 200 );
			exit;
		}
		// phpcs:enable
		wp_safe_redirect( $id ? self::link( $id ) : self::page() );
		exit;
	}

	private static function by_email( $email ) {
		return $email ? get_posts( array( 'post_type' => self::ALERT, 'post_status' => 'publish', 'numberposts' => 200, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'meta_key' => '_wbwia_email', 'meta_value' => $email ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/* ------------------------------------------------------------ forms */

	private static function form_fields() {
		$fields = self::search_fields();
		foreach ( array( 'make', 'model' ) as $key ) {
			$fields[ $key ]['suggest'] = self::known( $key );
		}
		$fields['body']['suggest'] = array_values( array_unique( array_merge( self::known( 'body' ), self::bodies() ) ) );
		if ( count( self::rhythm() ) > 1 ) {
			$fields['often'] = array( 'type' => 'choice', 'label' => __( 'How often', 'wbw-vehicle-inventory-alerts' ), 'options' => self::rhythm(), 'empty' => false, 'default' => isset( self::rhythm()['day'] ) ? 'day' : key( self::rhythm() ) );
		}
		return $fields;
	}

	public static function forms() {
		$mail = array( 'email' => array( 'type' => 'email', 'label' => __( 'Your e-mail address', 'wbw-vehicle-inventory-alerts' ), 'required' => true, 'wide' => true ) );
		return array(
			'alert'  => array( 'button' => __( 'Create alert', 'wbw-vehicle-inventory-alerts' ), 'fields' => self::form_fields() + $mail, 'check' => array( __CLASS__, 'check' ), 'call' => array( __CLASS__, 'create' ) ),
			'change' => array( 'button' => __( 'Save search', 'wbw-vehicle-inventory-alerts' ), 'fields' => self::form_fields(), 'check' => array( __CLASS__, 'check' ), 'call' => array( __CLASS__, 'change' ), 'consent' => false, 'free' => true ),
			'act'    => array( 'button' => __( 'OK', 'wbw-vehicle-inventory-alerts' ), 'fields' => array(), 'call' => array( __CLASS__, 'act' ), 'consent' => false, 'free' => true ),
			'link'   => array( 'button' => __( 'Send me the link', 'wbw-vehicle-inventory-alerts' ), 'fields' => $mail, 'call' => array( __CLASS__, 'send_link' ), 'consent' => false ),
		);
	}

	public static function check( $v ) {
		$bad = array();
		if ( '' === implode( '', array_intersect_key( $v, self::search_fields() ) ) ) {
			$bad['make'] = __( 'Fill in at least one field, for example the make.', 'wbw-vehicle-inventory-alerts' );
		}
		foreach ( array( 'year', 'price' ) as $key ) {
			if ( '' !== (string) $v[ $key . '_from' ] && '' !== (string) $v[ $key . '_to' ] && (float) $v[ $key . '_from' ] > (float) $v[ $key . '_to' ] ) {
				$bad[ $key . '_to' ] = __( 'This must not be lower than “from”.', 'wbw-vehicle-inventory-alerts' );
			}
		}
		return $bad;
	}

	/** At most three e-mails on request in one hour for one address, whoever asks. */
	private static function may_mail( $email ) {
		$key = 'wbwia_m_' . md5( strtolower( $email ) );
		$n   = (int) get_transient( $key );
		if ( $n >= 3 ) {
			return false;
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		return true;
	}

	/** The answer is always the same, so nobody learns which addresses have alerts. */
	public static function create( $v ) {
		$search = array_intersect_key( $v, self::search_fields() );
		$email  = strtolower( $v['email'] );
		$often  = isset( $v['often'] ) && isset( self::rhythm()[ $v['often'] ] ) ? $v['often'] : key( self::rhythm() );
		$answer = array( 'message' => __( 'Almost done: open the e-mail that we sent you and confirm your alert. It can take a few minutes. Look in the spam folder too.', 'wbw-vehicle-inventory-alerts' ) );
		$all    = self::by_email( $email );
		$same   = 0;
		foreach ( $all as $id ) {
			if ( ! array_diff_assoc( array_map( 'strval', $search ), array_map( 'strval', array_intersect_key( WBWIA_Records::all( $id ), $search ) ) ) ) {
				$same = $id;
			}
		}
		if ( ( ! $same && count( $all ) >= (int) WBWIA_Kit::opt( 'most' ) ) || ! self::may_mail( $email ) ) {
			return $answer;
		}
		if ( ! $same ) {
			$same = WBWIA_Records::add( self::ALERT, array( 'email' => $email, 'status' => 'wait', 'often' => $often ) + $search, array( 'post_author' => 0 ) );
			if ( is_wp_error( $same ) ) {
				return $same;
			}
		}
		if ( 'wait' === WBWIA_Records::get( $same, 'status' ) ) {
			return self::send( $same, 'ask' ) ? $answer : new WP_Error( 'wbwia', __( 'We could not send the e-mail. Please try again later.', 'wbw-vehicle-inventory-alerts' ) );
		}
		self::mail_link( $same );
		return $answer;
	}

	private static function mail_link( $id ) {
		/* translators: 1: name of the website, 2: link */
		return WBWIA_Kit::mail( WBWIA_Records::get( $id, 'email' ), __( 'Your vehicle alerts', 'wbw-vehicle-inventory-alerts' ), sprintf( __( "Hello,\n\nsee, change or stop your vehicle alerts at %1\$s here:\n%2\$s\n\nIf you did not ask for this, do nothing.", 'wbw-vehicle-inventory-alerts' ), '{site}', '{link}' ), array( 'link' => self::link( $id ) ) );
	}

	public static function send_link( $v ) {
		$all = self::by_email( strtolower( $v['email'] ) );
		if ( $all && self::may_mail( $v['email'] ) ) {
			self::mail_link( $all[0] );
		}
		return array( 'message' => __( 'If there are alerts for this address, the link is on its way.', 'wbw-vehicle-inventory-alerts' ) );
	}

	/** The secret link in a form, and the alert it is about. Both must have the same address. */
	private static function mine( $raw ) {
		$by = self::opened( isset( $raw['by'] ) ? $raw['by'] : 0, isset( $raw['key'] ) ? $raw['key'] : '' );
		$id = isset( $raw['id'] ) && is_scalar( $raw['id'] ) ? absint( $raw['id'] ) : 0;
		if ( ! $by || self::ALERT !== get_post_type( $id ) || WBWIA_Records::get( $id, 'email' ) !== WBWIA_Records::get( $by, 'email' ) ) {
			return new WP_Error( 'wbwia', __( 'This link does not work any more. Ask for a new one.', 'wbw-vehicle-inventory-alerts' ) );
		}
		return array( $by, $id );
	}

	public static function change( $v, $raw ) {
		$m = self::mine( $raw );
		if ( is_wp_error( $m ) ) {
			return $m;
		}
		if ( isset( $v['often'] ) && ! isset( self::rhythm()[ $v['often'] ] ) ) {
			unset( $v['often'] );
		}
		WBWIA_Records::change( $m[1], $v );
		delete_post_meta( $m[1], '_wbwia_ready' );
		return array( 'message' => __( 'Saved.', 'wbw-vehicle-inventory-alerts' ), 'url' => self::link( $m[0], 'saved' ) );
	}

	public static function act( $v, $raw ) {
		$m = self::mine( $raw );
		if ( is_wp_error( $m ) ) {
			return $m;
		}
		list( $by, $id ) = $m;
		$do              = isset( $raw['do'] ) && is_string( $raw['do'] ) ? $raw['do'] : '';
		if ( 'delete' === $do || 'all' === $do ) {
			$email = WBWIA_Records::get( $by, 'email' );
			foreach ( 'all' === $do ? self::by_email( $email ) : array( $id ) as $one ) {
				wp_delete_post( $one, true );
			}
			$left = $by !== $id && 'all' !== $do ? array( $by ) : self::by_email( $email );
			return array( 'message' => __( 'Deleted. You get no more e-mails for it.', 'wbw-vehicle-inventory-alerts' ), 'url' => $left ? self::link( $left[0], 'deleted' ) : add_query_arg( 'wbwia_say', 'deleted', self::page() ) );
		}
		if ( in_array( $do, array( 'on', 'pause' ), true ) ) {
			$first = 'wait' === WBWIA_Records::get( $id, 'status' );
			WBWIA_Records::change( $id, array( 'status' => $do ) );
			delete_post_meta( $id, '_wbwia_ready' );
			if ( $first && 'week' === WBWIA_Records::get( $id, 'often' ) ) {
				update_post_meta( $id, '_wbwia_last', WBWIA_Kit::today() );
			}
			return array( 'message' => __( 'Saved.', 'wbw-vehicle-inventory-alerts' ), 'url' => self::link( $by, $first ? 'confirmed' : 'saved' ) );
		}
		return new WP_Error( 'wbwia', __( 'This link does not work any more. Ask for a new one.', 'wbw-vehicle-inventory-alerts' ) );
	}

	/* ------------------------------------------------------------ on the page */

	public static function shortcodes() {
		return array(
			'wbw_vehicle_inventory_alerts' => array(
				'title'    => __( 'WBW Vehicle Inventory Alerts', 'wbw-vehicle-inventory-alerts' ),
				'about'    => __( 'The form for a new alert, and the page where people manage their alerts.', 'wbw-vehicle-inventory-alerts' ),
				'icon'     => 'email-alt',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vehicle_inventory_alerts vehicles="6"]', '[wbw_vehicle_inventory_alerts make="Sample" title="New Sample vehicles by e-mail"]' ),
				'atts'     => array(
					'title'    => array( __( 'Title', 'wbw-vehicle-inventory-alerts' ), __( 'Type none to hide it.', 'wbw-vehicle-inventory-alerts' ) ),
					'make'     => array( __( 'Make', 'wbw-vehicle-inventory-alerts' ), __( 'Fills in the make.', 'wbw-vehicle-inventory-alerts' ) ),
					'model'    => array( __( 'Model', 'wbw-vehicle-inventory-alerts' ), __( 'Fills in the model.', 'wbw-vehicle-inventory-alerts' ) ),
					'vehicles' => array( __( 'Newest vehicles', 'wbw-vehicle-inventory-alerts' ), __( 'How many of them are shown below the form. 0 for none.', 'wbw-vehicle-inventory-alerts' ) ),
				),
			),
		);
	}

	private static function button( $by, $id, $do, $text, $sure = '', $quiet = true ) {
		return WBWIA_Forms::render( 'act', array(), array( 'by' => $by, 'key' => self::key( $by ), 'id' => $id, 'do' => $do ), array( 'button' => $text, 'quiet' => $quiet, 'sure' => $sure, 'class' => 'wbwia-inline' ) );
	}

	private static function said() {
		$all = array(
			'confirmed' => __( 'Your alert is active. We write to you when a matching vehicle arrives.', 'wbw-vehicle-inventory-alerts' ),
			'saved'     => __( 'Saved.', 'wbw-vehicle-inventory-alerts' ),
			'deleted'   => __( 'Deleted. You get no more e-mails for it.', 'wbw-vehicle-inventory-alerts' ),
		);
		$say = WBWIA_Kit::get( 'wbwia_say' );
		return isset( $all[ $say ] ) ? '<p class="wbwia-say is-good" role="status">' . esc_html( $all[ $say ] ) . '</p>' : '';
	}

	public static function show( $atts ) {
		$atts = array_map( 'strval', (array) $atts ) + array( 'title' => '', 'make' => '', 'model' => '', 'vehicles' => '0' );
		if ( is_singular() && in_the_loop() && 'publish' === get_post_status() && (int) get_option( 'wbwia_page' ) !== get_queried_object_id() ) {
			update_option( 'wbwia_page', get_queried_object_id(), false );
		}
		$out = WBWIA_Kit::open( 'wbwia-alerts' );
		if ( '' !== WBWIA_Kit::get( 'wbwia_key' ) ) {
			$by = self::opened( WBWIA_Kit::get( 'wbwia_alert' ), WBWIA_Kit::get( 'wbwia_key' ) );
			return $out . ( $by ? self::manage( $by ) : '<p class="wbwia-say is-bad" role="status">' . esc_html__( 'This link does not work any more. Ask for a new one.', 'wbw-vehicle-inventory-alerts' ) . '</p>' . self::ask_link( true ) ) . WBWIA_Kit::close();
		}
		$intro = (string) WBWIA_Kit::opt( 'intro' );
		$start = array();
		foreach ( array( 'make', 'model' ) as $key ) {
			$start[ $key ] = mb_substr( '' !== WBWIA_Kit::get( 'wbwia_' . $key ) ? WBWIA_Kit::get( 'wbwia_' . $key ) : $atts[ $key ], 0, 60 );
		}
		$out .= WBWIA_Kit::title( $atts['title'], WBWIA_Kit::opt( 'title' ) ) . self::said() . ( $intro ? '<p class="wbwia-intro">' . nl2br( esc_html( $intro ) ) . '</p>' : '' );
		return $out . WBWIA_Forms::render( 'alert', $start ) . self::ask_link() . self::cards( self::newest( min( 24, absint( $atts['vehicles'] ) ) ), __( 'New vehicles', 'wbw-vehicle-inventory-alerts' ) ) . WBWIA_Kit::close();
	}

	private static function ask_link( $open = false ) {
		return '<details class="wbwia-mine"' . ( $open || WBWIA_Forms::back( 'link' ) ? ' open' : '' ) . '><summary>' . esc_html__( 'Change or stop my alerts', 'wbw-vehicle-inventory-alerts' ) . '</summary>' . WBWIA_Forms::render( 'link' ) . '</details>';
	}

	private static function newest( $n ) {
		return $n ? get_posts( array( 'post_type' => self::kinds(), 'post_status' => 'publish', 'has_password' => false, 'numberposts' => $n, 'fields' => 'ids', 'meta_query' => array( 'relation' => 'AND', array( 'relation' => 'OR', array( 'key' => '_wbwia_status', 'compare' => 'NOT EXISTS' ), array( 'key' => '_wbwia_status', 'value' => 'sold', 'compare' => '!=' ) ), array( 'relation' => 'OR', array( 'key' => '_wbwvi_status', 'compare' => 'NOT EXISTS' ), array( 'key' => '_wbwvi_status', 'value' => 'sold', 'compare' => '!=' ) ) ) ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	private static function cards( $cars, $title ) {
		$out = '';
		foreach ( $cars as $car ) {
			$pic  = get_the_post_thumbnail( $car, 'medium_large', array( 'alt' => '', 'loading' => 'lazy' ) );
			$text = array_filter( array( self::of( $car, 'body' ), WBWIA_Kit::show( array( 'type' => 'choice', 'options' => self::fuels() ), self::of( $car, 'fuel' ) ), WBWIA_Kit::show( array( 'type' => 'choice', 'options' => self::gears() ), self::of( $car, 'transmission' ) ) ), 'strlen' );
			$out .= '<li class="wbwia-card"><div class="wbwia-pic">' . ( $pic ? $pic : WBWIA_Kit::car() ) . '</div><div class="wbwia-body"><h4><a href="' . esc_url( get_permalink( $car ) ) . '">' . esc_html( WBWIA_Kit::name( $car ) ) . '</a></h4><p><strong>' . esc_html( self::price( $car ) ) . '</strong></p>' . ( $text ? '<p>' . esc_html( implode( ' · ', $text ) ) . '</p>' : '' ) . '</div></li>';
		}
		return $out ? '<section class="wbwia-new"><h3>' . esc_html( $title ) . '</h3><ul class="wbwia-cards c3" role="list">' . $out . '</ul></section>' : '';
	}

	/** All alerts of the address behind a secret link. */
	private static function manage( $by ) {
		$email = (string) WBWIA_Records::get( $by, 'email' );
		$all   = self::by_email( $email );
		$out   = '<h2 class="wbwia-title">' . esc_html__( 'Your vehicle alerts', 'wbw-vehicle-inventory-alerts' ) . '</h2>' . self::said() . '<p>' . esc_html( $email ) . '</p><div class="wbwia-items">';
		foreach ( $all as $id ) {
			$status = (string) WBWIA_Records::get( $id, 'status' );
			$out   .= '<article class="wbwia-item"><h3><span>' . esc_html( self::words( $id ) ) . '</span>' . WBWIA_Kit::badge( WBWIA_Records::show( $id, 'status' ), 'on' === $status ? 'good' : 'warn' ) . '</h3><p>' . esc_html( WBWIA_Records::show( $id, 'often' ) ) . '</p>';
			if ( 'wait' === $status ) {
				$out .= '<p>' . esc_html__( 'Confirm it to get e-mails.', 'wbw-vehicle-inventory-alerts' ) . '</p>';
			}
			$out .= '<div class="wbwia-tools">' . ( 'on' === $status ? self::button( $by, $id, 'pause', __( 'Pause', 'wbw-vehicle-inventory-alerts' ) ) : self::button( $by, $id, 'on', 'wait' === $status ? __( 'Confirm alert', 'wbw-vehicle-inventory-alerts' ) : __( 'Switch on again', 'wbw-vehicle-inventory-alerts' ), '', false ) ) . self::button( $by, $id, 'delete', __( 'Delete', 'wbw-vehicle-inventory-alerts' ), __( 'Delete this alert?', 'wbw-vehicle-inventory-alerts' ) ) . '</div>';
			$out .= '<details><summary>' . esc_html__( 'Change search', 'wbw-vehicle-inventory-alerts' ) . '</summary>' . WBWIA_Forms::render( 'change', WBWIA_Records::all( $id ), array( 'by' => $by, 'key' => self::key( $by ), 'id' => $id ), array( 'stay' => true ) ) . '</details></article>';
		}
		$out .= '</div>' . ( count( $all ) > 1 ? self::button( $by, $by, 'all', __( 'Delete all alerts', 'wbw-vehicle-inventory-alerts' ), __( 'Delete all your alerts?', 'wbw-vehicle-inventory-alerts' ) ) : '' );
		$now  = array();
		$s    = WBWIA_Records::all( $by );
		foreach ( 'on' === $s['status'] ? self::newest( 200 ) : array() as $car ) {
			if ( count( $now ) < 6 && self::fits( $s, $car ) ) {
				$now[] = $car;
			}
		}
		return $out . self::cards( $now, __( 'Already here for your search', 'wbw-vehicle-inventory-alerts' ) );
	}

	/** The page of a vehicle of this plugin. */
	public static function single( $id, $content ) {
		$rows = array( __( 'Price', 'wbw-vehicle-inventory-alerts' ) => self::price( $id ) ) + WBWIA_Records::rows( $id, array(), array( 'price' ) );
		$url  = add_query_arg( array( 'wbwia_make' => rawurlencode( self::of( $id, 'make' ) ), 'wbwia_model' => rawurlencode( self::of( $id, 'model' ) ) ), self::page() );
		return WBWIA_Kit::open( 'wbwia-vehicle' ) . WBWIA_Single::gallery( $id ) . WBWIA_Single::specs( $rows, __( 'Details', 'wbw-vehicle-inventory-alerts' ) ) . '<div class="wbwia-about">' . $content . '</div>' . ( self::page() === home_url( '/' ) ? '' : '<p><a class="wbwia-btn is-quiet" href="' . esc_url( $url ) . '">' . esc_html__( 'E-mail me about similar vehicles', 'wbw-vehicle-inventory-alerts' ) . '</a></p>' ) . WBWIA_Kit::close();
	}

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Add the form to a page', 'wbw-vehicle-inventory-alerts' ), __( 'Add the “WBW Vehicle Inventory Alerts” block or the shortcode. The links in the e-mails open this page.', 'wbw-vehicle-inventory-alerts' ) ),
			array( __( 'Add vehicles', 'wbw-vehicle-inventory-alerts' ), __( 'Inventory Alerts → Add: Vehicle, or import a CSV file. With WBW Vehicle Inventory Search, its vehicles are used by themselves.', 'wbw-vehicle-inventory-alerts' ) ),
			array( __( 'Check the e-mails', 'wbw-vehicle-inventory-alerts' ), __( 'On the E-mails tab. Then create an alert yourself, confirm it, and publish a vehicle that fits.', 'wbw-vehicle-inventory-alerts' ) ),
			array( __( 'Check that e-mails arrive', 'wbw-vehicle-inventory-alerts' ), __( 'If they land in the spam folder, set up an SMTP plugin.', 'wbw-vehicle-inventory-alerts' ) ),
			array( __( 'Look after the alerts', 'wbw-vehicle-inventory-alerts' ), __( 'Inventory Alerts → Alerts shows every search and how many vehicles were sent for it.', 'wbw-vehicle-inventory-alerts' ) ),
		);
	}
}
