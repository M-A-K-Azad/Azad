<?php
/**
 * The transactions table and the payment log.
 *
 * @package WBWPayments
 */

defined( 'ABSPATH' ) || exit;

class WBWPAY_Store {

	const DB_VERSION = '1';
	const LOG        = 'wbwpay_log';

	public static function init() {
		if ( get_option( 'wbwpay_db' ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wbwpay_transactions';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::table();
		dbDelta(
			"CREATE TABLE {$t} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			uuid char(32) NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			item_type varchar(30) NOT NULL DEFAULT '',
			item_id bigint(20) unsigned NOT NULL DEFAULT 0,
			property_id bigint(20) unsigned NOT NULL DEFAULT 0,
			description varchar(255) NOT NULL DEFAULT '',
			amount decimal(14,2) NOT NULL DEFAULT 0,
			tax decimal(14,2) NOT NULL DEFAULT 0,
			total decimal(14,2) NOT NULL DEFAULT 0,
			currency char(3) NOT NULL DEFAULT '',
			gateway varchar(30) NOT NULL DEFAULT '',
			gateway_ref varchar(191) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'pending',
			mode varchar(4) NOT NULL DEFAULT 'live',
			invoice_no varchar(40) NOT NULL DEFAULT '',
			name varchar(191) NOT NULL DEFAULT '',
			email varchar(191) NOT NULL DEFAULT '',
			meta longtext NULL,
			created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			paid datetime NULL DEFAULT NULL,
			updated datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			UNIQUE KEY uuid (uuid),
			KEY user_id (user_id),
			KEY status (status),
			KEY item (item_type,item_id),
			KEY gateway_ref (gateway_ref)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'wbwpay_db', self::DB_VERSION, false );
	}

	private static function row( $r ) {
		if ( ! $r ) {
			return null;
		}
		$r = (array) $r;
		foreach ( array( 'id', 'user_id', 'item_id', 'property_id' ) as $k ) {
			$r[ $k ] = (int) $r[ $k ];
		}
		foreach ( array( 'amount', 'tax', 'total' ) as $k ) {
			$r[ $k ] = (float) $r[ $k ];
		}
		$m         = json_decode( (string) $r['meta'], true );
		$r['meta'] = is_array( $m ) ? $m : array();
		return $r;
	}

	public static function insert( $data ) {
		global $wpdb;
		$now                 = current_time( 'mysql', true );
		$data['meta']        = wp_json_encode( $data['meta'] ?? array() );
		$data['created']     = $now;
		$data['updated']     = $now;
		$wpdb->insert( self::table(), $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	public static function get( $id ) {
		global $wpdb;
		$t = self::table();
		if ( is_string( $id ) && ! ctype_digit( $id ) ) {
			return self::row( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE uuid = %s", $id ) ) ); // phpcs:ignore
		}
		return self::row( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ) ) ); // phpcs:ignore
	}

	public static function by_ref( $gateway, $ref ) {
		global $wpdb;
		$t = self::table();
		return self::row( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE gateway = %s AND gateway_ref = %s ORDER BY id DESC LIMIT 1", $gateway, $ref ) ) ); // phpcs:ignore
	}

	/** Update fields; meta is merged into the saved meta. */
	public static function update( $id, $data ) {
		global $wpdb;
		if ( isset( $data['meta'] ) ) {
			$old          = self::get( $id );
			$data['meta'] = wp_json_encode( array_merge( $old ? $old['meta'] : array(), (array) $data['meta'] ) );
		}
		$data['updated'] = current_time( 'mysql', true );
		return false !== $wpdb->update( self::table(), $data, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Change the status only if it is still one of $from. Returns true for the
	 * one request that made the change, so a payment is never processed twice.
	 */
	public static function transition( $id, $from, $to, $extra = array() ) {
		global $wpdb;
		$t    = self::table();
		$from = array_map( 'sanitize_key', (array) $from );
		$set  = array_merge( $extra, array( 'status' => $to, 'updated' => current_time( 'mysql', true ) ) );
		$cols = array();
		$vals = array();
		foreach ( $set as $k => $v ) {
			$cols[] = '`' . preg_replace( '/[^a-z_]/', '', $k ) . '` = %s';
			$vals[] = $v;
		}
		$in    = implode( ',', array_fill( 0, count( $from ), '%s' ) );
		$vals  = array_merge( $vals, array( (int) $id ), $from );
		$sql   = "UPDATE {$t} SET " . implode( ', ', $cols ) . " WHERE id = %d AND status IN ({$in})";
		$count = $wpdb->query( $wpdb->prepare( $sql, $vals ) ); // phpcs:ignore
		return 1 === (int) $count;
	}

	/**
	 * @param array $a status, gateway, item_type, user_id, s, mode, paged, per_page.
	 * @return array rows, total, pages.
	 */
	public static function query( $a ) {
		global $wpdb;
		$t     = self::table();
		$where = array( '1=1' );
		$vals  = array();
		foreach ( array( 'status', 'gateway', 'item_type', 'mode' ) as $k ) {
			if ( ! empty( $a[ $k ] ) ) {
				$where[] = "{$k} = %s";
				$vals[]  = $a[ $k ];
			}
		}
		if ( ! empty( $a['user_id'] ) ) {
			$where[] = 'user_id = %d';
			$vals[]  = (int) $a['user_id'];
		}
		if ( ! empty( $a['item_id'] ) ) {
			$where[] = 'item_id = %d';
			$vals[]  = (int) $a['item_id'];
		}
		if ( ! empty( $a['s'] ) ) {
			$like    = '%' . $wpdb->esc_like( $a['s'] ) . '%';
			$where[] = '(email LIKE %s OR name LIKE %s OR description LIKE %s OR invoice_no LIKE %s OR gateway_ref LIKE %s OR uuid LIKE %s)';
			$vals    = array_merge( $vals, array( $like, $like, $like, $like, $like, $like ) );
		}
		$per   = max( 1, (int) ( $a['per_page'] ?? 20 ) );
		$page  = max( 1, (int) ( $a['paged'] ?? 1 ) );
		$w     = implode( ' AND ', $where );
		$total = (int) $wpdb->get_var( $vals ? $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$w}", $vals ) : "SELECT COUNT(*) FROM {$t} WHERE {$w}" ); // phpcs:ignore
		$sql   = "SELECT * FROM {$t} WHERE {$w} ORDER BY id DESC LIMIT %d OFFSET %d";
		$rows  = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $vals, array( $per, ( $page - 1 ) * $per ) ) ) ); // phpcs:ignore
		return array( array_map( array( __CLASS__, 'row' ), (array) $rows ), $total, (int) ceil( $total / $per ) );
	}

	/** Totals for the dashboard (current mode): counts per status and money taken since a date (UTC). */
	public static function stats( $since ) {
		global $wpdb;
		$t   = self::table();
		$mode = WBWPAY_Core::test_mode() ? 'test' : 'live';
		$out  = array( 'paid' => 0, 'pending' => 0, 'failed' => 0, 'refunded' => 0, 'cancelled' => 0, 'revenue' => 0.0, 'refunds' => 0.0 );
		$cnt = $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) n FROM {$t} WHERE created >= %s AND mode = %s GROUP BY status", $since, $mode ) ); // phpcs:ignore
		foreach ( (array) $cnt as $r ) {
			$out[ $r->status ] = (int) $r->n;
		}
		$out['revenue'] = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(total) FROM {$t} WHERE status = 'paid' AND mode = %s AND paid >= %s", $mode, $since ) ); // phpcs:ignore
		$out['refunds'] = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(total) FROM {$t} WHERE status = 'refunded' AND mode = %s AND updated >= %s", $mode, $since ) ); // phpcs:ignore
		$out['waiting'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE status = 'pending' AND gateway = 'manual' AND meta LIKE '%\"reference\"%'" ); // phpcs:ignore
		return $out;
	}

	/** Money taken per day for the last $days days (in the current mode). */
	public static function daily( $days ) {
		global $wpdb;
		$t    = self::table();
		$from = gmdate( 'Y-m-d 00:00:00', time() - ( $days - 1 ) * DAY_IN_SECONDS );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT DATE(paid) d, SUM(total) s FROM {$t} WHERE status = 'paid' AND mode = %s AND paid >= %s GROUP BY DATE(paid)", WBWPAY_Core::test_mode() ? 'test' : 'live', $from ) ); // phpcs:ignore
		$map  = array();
		foreach ( (array) $rows as $r ) {
			$map[ $r->d ] = (float) $r->s;
		}
		$out = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$d         = gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
			$out[ $d ] = $map[ $d ] ?? 0.0;
		}
		return $out;
	}

	/* ------------------------------------------------------------ log */

	/**
	 * Keep the last 300 events. Never pass keys or card data here.
	 *
	 * @param string $level   info | warning | error.
	 * @param string $message What happened.
	 * @param int    $txn     Transaction id.
	 * @param string $gateway Gateway id.
	 */
	public static function log( $level, $message, $txn = 0, $gateway = '' ) {
		$log   = get_option( self::LOG, array() );
		$log   = is_array( $log ) ? $log : array();
		$log[] = array( time(), $level, (int) $txn, $gateway, wp_strip_all_tags( (string) $message ) );
		update_option( self::LOG, array_slice( $log, -300 ), false );
	}

	public static function logs( $txn = 0 ) {
		$log = array_reverse( (array) get_option( self::LOG, array() ) );
		if ( $txn ) {
			$log = array_values(
				array_filter(
					$log,
					static function ( $l ) use ( $txn ) {
						return (int) $l[2] === (int) $txn;
					}
				)
			);
		}
		return $log;
	}
}
