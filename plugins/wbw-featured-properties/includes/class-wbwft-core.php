<?php
/**
 * Featured periods: start, extend, schedule, waiting line, end – history,
 * statistics and "featured first" sorting.
 *
 * @package WBWFeatured
 */

defined( 'ABSPATH' ) || exit;

class WBWFT_Core {

	const CPT    = 'wbw_property';
	const OPTION = 'wbwft_settings';
	const CRON   = 'wbwft_hourly';
	const DB     = '1';
	const META   = '_wbw_featured';

	/** True while this plugin changes the featured flag itself. */
	private static $internal = false;

	public static function init() {
		if ( get_option( 'wbwft_db' ) !== self::DB ) {
			self::install();
		}
		add_action( self::CRON, array( __CLASS__, 'tick' ) );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + 60, 'hourly', self::CRON );
		}
		add_action( 'added_post_meta', array( __CLASS__, 'meta_added' ), 10, 4 );
		add_action( 'updated_post_meta', array( __CLASS__, 'meta_added' ), 10, 4 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'meta_deleted' ), 10, 4 );
		add_filter( 'wbw_pm_query_args', array( __CLASS__, 'sort_first' ), 20, 2 );
		// WBW Property Manager before 1.1.5 does not order "featured first" itself.
		add_filter( 'posts_clauses', array( __CLASS__, 'first_clauses' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'count_view' ), 20 );
		add_action( 'wbwpay_payment_completed_featured', array( __CLASS__, 'paid' ) );
		add_action( 'wbwpay_payment_refunded_featured', array( __CLASS__, 'refunded' ) );
		add_filter( 'wbwpay_item_types', array( __CLASS__, 'item_type' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'deleted_post' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'unpublished' ), 10, 3 );
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wbwft_log';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::table();
		dbDelta(
			"CREATE TABLE {$t} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			property_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			source varchar(20) NOT NULL DEFAULT 'admin',
			status varchar(20) NOT NULL DEFAULT 'live',
			starts datetime NULL DEFAULT NULL,
			ends datetime NULL DEFAULT NULL,
			days int(11) NOT NULL DEFAULT 0,
			price decimal(14,2) NOT NULL DEFAULT 0,
			txn_id bigint(20) unsigned NOT NULL DEFAULT 0,
			views int(11) NOT NULL DEFAULT 0,
			impressions int(11) NOT NULL DEFAULT 0,
			note varchar(190) NOT NULL DEFAULT '',
			reminded tinyint(1) NOT NULL DEFAULT 0,
			created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY property_status (property_id,status),
			KEY status_starts (status,starts)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'wbwft_db', self::DB, false );
		self::adopt();
	}

	/** Properties already featured before this plugin get a history entry with no end. */
	public static function adopt() {
		global $wpdb;
		$t   = self::table();
		$ids = get_posts( array( 'post_type' => self::CPT, 'post_status' => 'any', 'posts_per_page' => 500, 'fields' => 'ids', 'meta_key' => self::META, 'meta_value' => '1' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( $ids as $id ) {
			if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE property_id = %d AND status = 'live'", $id ) ) ) { // phpcs:ignore
				self::insert( array( 'property_id' => $id, 'user_id' => (int) get_post_field( 'post_author', $id ), 'source' => 'admin', 'status' => 'live', 'starts' => self::now(), 'ends' => null, 'note' => __( 'Featured before this plugin was installed', 'wbw-featured-properties' ) ) );
			}
		}
	}

	/* ------------------------------------------------------------ settings */

	public static function defaults() {
		return array(
			'max'        => 0,
			'days'       => 30,
			'sort_first' => 1,
			'rotate'     => 1,
			'highlight'  => 1,
			'color'      => '#f59e0b',
			'paid'       => 1,
			'packages'   => "7|499\n15|899\n30|1499",
			'plan'       => 1,
			'plan_days'  => 30,
			'page'       => 0,
			'mail'       => 1,
			'remind'     => 2,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	/** @return array days => price */
	public static function packages() {
		$out = array();
		foreach ( explode( "\n", (string) self::options()['packages'] ) as $line ) {
			$p = array_map( 'trim', explode( '|', $line ) );
			if ( count( $p ) >= 2 && (int) $p[0] > 0 && (float) $p[1] > 0 ) {
				$out[ (int) $p[0] ] = (float) $p[1];
			}
		}
		ksort( $out );
		return $out;
	}

	public static function item_type( $types ) {
		$types['featured'] = __( 'Featured listing', 'wbw-featured-properties' );
		return $types;
	}

	public static function sources() {
		return array(
			'admin' => __( 'Added by you', 'wbw-featured-properties' ),
			'paid'  => __( 'Paid', 'wbw-featured-properties' ),
			'plan'  => __( 'Membership plan', 'wbw-featured-properties' ),
		);
	}

	public static function statuses() {
		return array(
			'live'      => __( 'Featured now', 'wbw-featured-properties' ),
			'scheduled' => __( 'Waiting to start', 'wbw-featured-properties' ),
			'ended'     => __( 'Ended', 'wbw-featured-properties' ),
			'cancelled' => __( 'Removed', 'wbw-featured-properties' ),
		);
	}

	private static function now() {
		return current_time( 'mysql', true );
	}

	/* ------------------------------------------------------------ rows */

	private static function row( $r ) {
		if ( ! $r ) {
			return null;
		}
		$r = (array) $r;
		foreach ( array( 'id', 'property_id', 'user_id', 'days', 'txn_id', 'views', 'impressions', 'reminded' ) as $k ) {
			$r[ $k ] = (int) $r[ $k ];
		}
		return $r;
	}

	public static function get( $id ) {
		global $wpdb;
		$t = self::table();
		return self::row( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ) ) ); // phpcs:ignore
	}

	/** The live entry of a property (or null). */
	public static function live( $property_id ) {
		global $wpdb;
		$t = self::table();
		return self::row( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE property_id = %d AND status = 'live' ORDER BY id DESC LIMIT 1", $property_id ) ) ); // phpcs:ignore
	}

	public static function scheduled( $property_id ) {
		global $wpdb;
		$t = self::table();
		return self::row( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE property_id = %d AND status = 'scheduled' ORDER BY starts ASC LIMIT 1", $property_id ) ) ); // phpcs:ignore
	}

	public static function rows( $status, $limit = 200, $offset = 0 ) {
		global $wpdb;
		$t     = self::table();
		$order = 'scheduled' === $status ? 'starts ASC' : ( 'live' === $status ? 'ISNULL(ends), ends ASC' : 'id DESC' );
		if ( 'history' === $status ) {
			return array_map( array( __CLASS__, 'row' ), (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE status IN ('ended','cancelled') ORDER BY id DESC LIMIT %d OFFSET %d", $limit, $offset ) ) ); // phpcs:ignore
		}
		return array_map( array( __CLASS__, 'row' ), (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE status = %s ORDER BY {$order} LIMIT %d OFFSET %d", $status, $limit, $offset ) ) ); // phpcs:ignore
	}

	public static function of_user( $user_id ) {
		global $wpdb;
		$t = self::table();
		return array_map( array( __CLASS__, 'row' ), (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE user_id = %d ORDER BY id DESC LIMIT 50", $user_id ) ) ); // phpcs:ignore
	}

	private static function insert( $d ) {
		global $wpdb;
		$d['created'] = self::now();
		$wpdb->insert( self::table(), $d ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	private static function update( $id, $d ) {
		global $wpdb;
		return false !== $wpdb->update( self::table(), $d, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/** Featured, published properties right now (IDs). */
	public static function live_ids() {
		return get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'fields'         => 'ids',
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
				'no_found_rows'  => true,
			)
		);
	}

	public static function count_live() {
		return count( self::live_ids() );
	}

	/** When the next featured spot frees up (UTC timestamp), or now if one is free. */
	public static function next_free() {
		$max = (int) self::options()['max'];
		if ( ! $max || self::count_live() < $max ) {
			return time();
		}
		global $wpdb;
		$t = self::table();
		// Ends of live spots plus queued periods, walked in order.
		$ends   = array_map( 'strtotime', (array) $wpdb->get_col( "SELECT CONCAT(ends,' UTC') FROM {$t} WHERE status = 'live' AND ends IS NOT NULL ORDER BY ends ASC" ) ); // phpcs:ignore
		$queued = (array) $wpdb->get_results( "SELECT starts, ends FROM {$t} WHERE status = 'scheduled' AND source <> 'admin' ORDER BY starts ASC", ARRAY_A ); // phpcs:ignore
		$slots  = $ends;
		foreach ( $queued as $q ) {
			sort( $slots );
			array_shift( $slots );
			$slots[] = $q['ends'] ? strtotime( $q['ends'] . ' UTC' ) : PHP_INT_MAX;
		}
		sort( $slots );
		return $slots ? max( time(), (int) $slots[0] ) : 0;
	}

	/* ------------------------------------------------------------ actions */

	private static function flag( $id, $on ) {
		self::$internal = true;
		if ( $on ) {
			update_post_meta( $id, self::META, '1' );
		} else {
			delete_post_meta( $id, self::META );
		}
		self::$internal = false;
		clean_post_cache( $id );
	}

	/**
	 * Feature a property for $days (0 = no end). A property already featured
	 * gets the days added to its end date. With a full set of spots, paid
	 * and plan features wait for the next free spot.
	 *
	 * @return int|false Entry ID.
	 */
	public static function start( $property_id, $days, $source = 'admin', $user_id = 0, $args = array() ) {
		$p = get_post( $property_id );
		if ( ! $p || self::CPT !== $p->post_type ) {
			return false;
		}
		$days  = max( 0, (int) $days );
		$user  = $user_id ? (int) $user_id : (int) $p->post_author;
		$extra = array(
			'price'  => (float) ( $args['price'] ?? 0 ),
			'txn_id' => (int) ( $args['txn_id'] ?? 0 ),
			'note'   => sanitize_text_field( (string) ( $args['note'] ?? '' ) ),
		);
		// "from" is a date in the site's time zone (Y-m-d or Y-m-d H:i).
		$from = ! empty( $args['from'] ) ? strtotime( get_gmt_from_date( strlen( $args['from'] ) <= 10 ? $args['from'] . ' 00:00:00' : $args['from'] ) . ' UTC' ) : time();
		$live = self::live( $property_id );
		if ( $live && $from <= time() + 60 ) {
			if ( ! $live['ends'] ) {
				// Already featured without an end: record the purchase, nothing to extend.
				return self::insert( array_merge( $extra, array( 'property_id' => $property_id, 'user_id' => $user, 'source' => $source, 'status' => 'ended', 'starts' => self::now(), 'ends' => self::now(), 'days' => $days, 'note' => __( 'Already featured with no end date', 'wbw-featured-properties' ) ) ) );
			}
			$end = $days ? gmdate( 'Y-m-d H:i:s', max( time(), strtotime( $live['ends'] . ' UTC' ) ) + $days * DAY_IN_SECONDS ) : null;
			self::update( $live['id'], array( 'ends' => $end, 'days' => $live['days'] + $days, 'reminded' => 0, 'price' => (float) self::get( $live['id'] )['price'] + $extra['price'], 'note' => $extra['note'] ? $extra['note'] : $live['note'] ) );
			do_action( 'wbwft_changed', $property_id, 'extended' );
			return $live['id'];
		}
		if ( 'admin' !== $source ) {
			$from = max( $from, self::next_free() );
		}
		$from   = $from ? $from : time();
		$future = $from > time() + 60;
		$id     = self::insert(
			array_merge(
				$extra,
				array(
					'property_id' => $property_id,
					'user_id'     => $user,
					'source'      => $source,
					'status'      => $future ? 'scheduled' : 'live',
					'starts'      => gmdate( 'Y-m-d H:i:s', $from ),
					'ends'        => $days ? gmdate( 'Y-m-d H:i:s', $from + $days * DAY_IN_SECONDS ) : null,
					'days'        => $days,
				)
			)
		);
		if ( ! $future ) {
			self::flag( $property_id, true );
			self::mail( self::get( $id ), 'started' );
		}
		do_action( 'wbwft_changed', $property_id, $future ? 'scheduled' : 'started' );
		return $id;
	}

	/** Stop featuring (live entry and anything waiting). */
	public static function stop( $property_id, $status = 'cancelled', $note = '' ) {
		global $wpdb;
		$t = self::table();
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = %s, ends = %s, note = IF(%s = '', note, %s) WHERE property_id = %d AND status IN ('live','scheduled')", $status, self::now(), $note, $note, $property_id ) ); // phpcs:ignore
		self::flag( $property_id, false );
		do_action( 'wbwft_changed', $property_id, 'stopped' );
	}

	public static function cancel_entry( $entry_id ) {
		$e = self::get( $entry_id );
		if ( ! $e || ! in_array( $e['status'], array( 'live', 'scheduled' ), true ) ) {
			return false;
		}
		if ( 'live' === $e['status'] ) {
			self::stop( $e['property_id'] );
		} else {
			self::update( $entry_id, array( 'status' => 'cancelled' ) );
		}
		return true;
	}

	/** WBW Property Manager's star, bulk action or checkbox changed the flag. */
	public static function meta_added( $mid, $post_id, $key, $value ) {
		if ( self::META !== $key || self::$internal ) {
			return;
		}
		if ( ! $value || '0' === (string) $value ) {
			// Set to "not featured" (WBW Property Manager stores 0).
			self::meta_deleted( array(), $post_id, $key, $value );
			return;
		}
		if ( self::live( $post_id ) ) {
			return;
		}
		$days = (int) self::options()['days'];
		self::insert(
			array(
				'property_id' => $post_id,
				'user_id'     => (int) get_post_field( 'post_author', $post_id ),
				'source'      => 'admin',
				'status'      => 'live',
				'starts'      => self::now(),
				'ends'        => $days ? gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS ) : null,
				'days'        => $days,
			)
		);
	}

	public static function meta_deleted( $mids, $post_id, $key, $value ) {
		if ( self::META !== $key || self::$internal ) {
			return;
		}
		global $wpdb;
		$t = self::table();
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = 'cancelled', ends = %s WHERE property_id = %d AND status = 'live'", self::now(), $post_id ) ); // phpcs:ignore
	}

	public static function deleted_post( $post_id ) {
		if ( self::CPT === get_post_type( $post_id ) ) {
			self::stop( $post_id, 'cancelled', __( 'Property deleted', 'wbw-featured-properties' ) );
		}
	}

	/** A property going offline frees its spot; the days keep counting. */
	public static function unpublished( $new, $old, $post ) {
		if ( self::CPT === $post->post_type && 'publish' === $old && 'publish' !== $new && self::live( $post->ID ) ) {
			do_action( 'wbwft_changed', $post->ID, 'offline' );
		}
	}

	/* ------------------------------------------------------------ cron */

	public static function tick() {
		global $wpdb;
		$t   = self::table();
		$now = self::now();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE status = 'live' AND ends IS NOT NULL AND ends <= %s LIMIT 300", $now ) ) as $r ) { // phpcs:ignore
			$r = self::row( $r );
			self::update( $r['id'], array( 'status' => 'ended' ) );
			$next = self::scheduled( $r['property_id'] );
			if ( ! $next || strtotime( $next['starts'] . ' UTC' ) > time() ) {
				self::flag( $r['property_id'], false );
				self::mail( $r, 'ended' );
			}
			do_action( 'wbwft_changed', $r['property_id'], 'ended' );
		}
		$max = (int) self::options()['max'];
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE status = 'scheduled' AND starts <= %s ORDER BY starts ASC LIMIT 300", $now ) ) as $r ) { // phpcs:ignore
			$r = self::row( $r );
			if ( $max && 'admin' !== $r['source'] && self::count_live() >= $max && ! self::live( $r['property_id'] ) ) {
				continue; // Still full: waits for the next free spot.
			}
			$len = $r['ends'] ? strtotime( $r['ends'] . ' UTC' ) - strtotime( $r['starts'] . ' UTC' ) : 0;
			self::update( $r['id'], array( 'status' => 'live', 'starts' => $now, 'ends' => $len ? gmdate( 'Y-m-d H:i:s', time() + $len ) : null ) );
			self::flag( $r['property_id'], true );
			self::mail( self::get( $r['id'] ), 'started' );
			do_action( 'wbwft_changed', $r['property_id'], 'started' );
		}
		$days = max( 0, (int) self::options()['remind'] );
		if ( $days ) {
			$soon = gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS );
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE status = 'live' AND reminded = 0 AND source <> 'admin' AND ends IS NOT NULL AND ends <= %s LIMIT 300", $soon ) ) as $r ) { // phpcs:ignore
				$r = self::row( $r );
				self::update( $r['id'], array( 'reminded' => 1 ) );
				if ( ! self::scheduled( $r['property_id'] ) ) {
					self::mail( $r, 'reminder' );
				}
			}
		}
	}

	/* ------------------------------------------------------------ payments */

	/**
	 * Buy featured days for a property.
	 *
	 * @return string|WP_Error Checkout URL.
	 */
	public static function buy( $user_id, $property_id, $days ) {
		$o    = self::options();
		$pkgs = self::packages();
		if ( ! $o['paid'] || ! isset( $pkgs[ $days ] ) ) {
			return new WP_Error( 'wbwft_pkg', __( 'This option is not available.', 'wbw-featured-properties' ) );
		}
		if ( ! function_exists( 'wbw_payments_ready' ) || ! wbw_payments_ready() ) {
			return new WP_Error( 'wbwft_pay', __( 'Online payment is not set up yet. Please contact us to feature your property.', 'wbw-featured-properties' ) );
		}
		/* translators: 1: property, 2: days */
		$desc = sprintf( _n( 'Featured listing: %1$s – %2$d day', 'Featured listing: %1$s – %2$d days', $days, 'wbw-featured-properties' ), get_the_title( $property_id ), $days );
		$txn  = wbw_payments_create(
			array(
				'user_id'     => $user_id,
				'item_type'   => 'featured',
				'item_id'     => $property_id,
				'property_id' => $property_id,
				'description' => $desc,
				'amount'      => $pkgs[ $days ],
				'meta'        => array( 'days' => (int) $days ),
				'return_url'  => WBWFT_Front::page_url( array( 'wbwft_msg' => 'thanks' ) ),
			)
		);
		return is_wp_error( $txn ) ? $txn : $txn['checkout_url'];
	}

	public static function paid( $txn ) {
		$days = (int) ( $txn['meta']['days'] ?? 0 );
		if ( $days < 1 || ! get_post( (int) $txn['item_id'] ) ) {
			return;
		}
		self::start( (int) $txn['item_id'], $days, 'paid', (int) $txn['user_id'], array( 'price' => (float) $txn['total'], 'txn_id' => (int) $txn['id'] ) );
	}

	public static function refunded( $txn ) {
		global $wpdb;
		$t = self::table();
		$e = self::row( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE txn_id = %d ORDER BY id DESC LIMIT 1", $txn['id'] ) ) ); // phpcs:ignore
		if ( $e && 'live' === $e['status'] ) {
			self::stop( $e['property_id'], 'cancelled', __( 'Payment refunded', 'wbw-featured-properties' ) );
		} elseif ( $e && 'scheduled' === $e['status'] ) {
			self::update( $e['id'], array( 'status' => 'cancelled', 'note' => __( 'Payment refunded', 'wbw-featured-properties' ) ) );
		}
	}

	/** Use one featured listing of the owner's membership plan. */
	public static function use_plan( $user_id, $property_id ) {
		$o = self::options();
		if ( ! $o['plan'] || ! class_exists( 'WBWMEM_Subs' ) || ! function_exists( 'wbwmem_licensed' ) || ! wbwmem_licensed() ) {
			return new WP_Error( 'wbwft_plan', __( 'Membership plans are not in use.', 'wbw-featured-properties' ) );
		}
		if ( ! WBWMEM_Subs::use_featured( $user_id ) ) {
			return new WP_Error( 'wbwft_plan', __( 'Your plan has no featured listings left this period. Upgrade your plan or buy featured days.', 'wbw-featured-properties' ) );
		}
		return self::start( $property_id, (int) $o['plan_days'], 'plan', $user_id );
	}

	/* ------------------------------------------------------------ sorting and stats */

	/** Put featured properties first in every property list sorted by "newest". */
	public static function sort_first( $args, $f ) {
		if ( ! self::options()['sort_first'] || ! empty( $f['featured'] ) ) {
			return $args;
		}
		$ob = isset( $f['orderby'] ) ? (string) $f['orderby'] : '';
		if ( ! in_array( $ob, array( '', 'newest', 'date' ), true ) ) {
			return $args;
		}
		$args['wbw_feat_first'] = 1;
		return $args;
	}

	public static function first_clauses( $clauses, $q ) {
		if ( ! $q->get( 'wbw_feat_first' ) || method_exists( 'WBWPM_Data', 'featured_first_clauses' ) ) {
			return $clauses;
		}
		global $wpdb;
		$clauses['orderby'] = "EXISTS (SELECT 1 FROM {$wpdb->postmeta} wbwff WHERE wbwff.post_id = {$wpdb->posts}.ID AND wbwff.meta_key = '_wbw_featured' AND wbwff.meta_value NOT IN ('', '0')) DESC" . ( $clauses['orderby'] ? ', ' . $clauses['orderby'] : '' );
		return $clauses;
	}

	public static function count_view() {
		if ( ! is_singular( self::CPT ) || is_preview() || current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		$id = get_queried_object_id();
		if ( ! get_post_meta( $id, self::META, true ) ) {
			return;
		}
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( preg_match( '/bot|crawl|spider|slurp|preview/i', $ua ) ) {
			return;
		}
		global $wpdb;
		$t = self::table();
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET views = views + 1 WHERE property_id = %d AND status = 'live'", $id ) ); // phpcs:ignore
	}

	/** Count that featured cards were shown (once per page view). */
	public static function impressions( $ids ) {
		$ids = array_filter( array_map( 'intval', (array) $ids ) );
		if ( ! $ids || is_admin() || ( isset( $_SERVER['HTTP_USER_AGENT'] ) && preg_match( '/bot|crawl|spider|slurp/i', sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) ) ) {
			return;
		}
		global $wpdb;
		$t = self::table();
		$wpdb->query( "UPDATE {$t} SET impressions = impressions + 1 WHERE status = 'live' AND property_id IN (" . implode( ',', $ids ) . ')' ); // phpcs:ignore
	}

	/* ------------------------------------------------------------ emails */

	public static function mail( $e, $kind ) {
		if ( ! $e || ! self::options()['mail'] || 'admin' === $e['source'] ) {
			return;
		}
		$u = get_userdata( $e['user_id'] );
		if ( ! $u || ! is_email( $u->user_email ) ) {
			return;
		}
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$title = get_the_title( $e['property_id'] );
		$end   = $e['ends'] ? wp_date( get_option( 'date_format' ), strtotime( $e['ends'] . ' UTC' ) ) : '';
		$url   = WBWFT_Front::page_url();
		if ( 'started' === $kind ) {
			/* translators: 1: site, 2: property */
			$subject = sprintf( __( '[%1$s] "%2$s" is now featured', 'wbw-featured-properties' ), $site, $title );
			/* translators: 1: property, 2: date, 3: link */
			$body = sprintf( __( "Your property \"%1\$s\" is now featured at the top of our listings until %2\$s.\n\nSee how many people saw it: %3\$s\n", 'wbw-featured-properties' ), $title, $end, $url );
		} elseif ( 'reminder' === $kind ) {
			/* translators: 1: site, 2: property */
			$subject = sprintf( __( '[%1$s] Featured spot for "%2$s" ends soon', 'wbw-featured-properties' ), $site, $title );
			/* translators: 1: property, 2: date, 3: views, 4: link */
			$body = sprintf( __( "The featured spot for \"%1\$s\" ends on %2\$s. So far %3\$d people opened it while it was featured.\n\nKeep it on top: %4\$s\n", 'wbw-featured-properties' ), $title, $end, $e['views'], $url );
		} else {
			/* translators: 1: site, 2: property */
			$subject = sprintf( __( '[%1$s] Featured spot for "%2$s" has ended', 'wbw-featured-properties' ), $site, $title );
			/* translators: 1: property, 2: impressions, 3: views, 4: link */
			$body = sprintf( __( "The featured spot for \"%1\$s\" has ended. It was shown %2\$d times and opened %3\$d times.\n\nFeature it again: %4\$s\n", 'wbw-featured-properties' ), $title, $e['impressions'], $e['views'], $url );
		}
		wp_mail( $u->user_email, $subject, $body );
	}
}
