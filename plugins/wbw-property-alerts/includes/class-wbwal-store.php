<?php
/**
 * Saved searches: one table, one row per alert.
 *
 * @package WBWPropertyAlerts
 */

defined( 'ABSPATH' ) || exit;

class WBWAL_Store {

	const DB_VERSION = '1';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade' ) );
		add_action( 'delete_user', array( __CLASS__, 'forget_user' ) );
		add_action( 'wbwua_delete_account', array( __CLASS__, 'forget_user' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'eraser' ) );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wbwal_searches';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::table();
		dbDelta(
			"CREATE TABLE $t (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			email varchar(190) NOT NULL DEFAULT '',
			name varchar(190) NOT NULL DEFAULT '',
			filters text NOT NULL,
			frequency varchar(10) NOT NULL DEFAULT 'daily',
			token char(32) NOT NULL DEFAULT '',
			confirmed tinyint(1) NOT NULL DEFAULT 0,
			active tinyint(1) NOT NULL DEFAULT 1,
			page_url varchar(255) NOT NULL DEFAULT '',
			created datetime NOT NULL,
			checked datetime NOT NULL,
			last_sent datetime NULL DEFAULT NULL,
			sent_total int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY email (email),
			KEY user (user_id),
			KEY token (token),
			KEY due (active,confirmed,frequency)
			) {$wpdb->get_charset_collate()};"
		);
		update_option( 'wbwal_db_version', self::DB_VERSION, false );
		WBWAL_Core::schedule();
		WBWAL_Front::make_page(); // The "My Property Alerts" page, so links in emails work from day one.
	}

	public static function maybe_upgrade() {
		if ( get_option( 'wbwal_db_version' ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	private static function row( $r ) {
		if ( ! $r ) {
			return null;
		}
		$r            = (array) $r;
		$r['filters'] = json_decode( (string) $r['filters'], true );
		$r['filters'] = is_array( $r['filters'] ) ? $r['filters'] : array();
		foreach ( array( 'id', 'user_id', 'confirmed', 'active', 'sent_total' ) as $k ) {
			$r[ $k ] = (int) $r[ $k ];
		}
		return $r;
	}

	public static function create( $d ) {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$ok  = $wpdb->insert( // phpcs:ignore WordPress.DB
			self::table(),
			array(
				'user_id'   => (int) ( $d['user_id'] ?? 0 ),
				'email'     => (string) $d['email'],
				'name'      => mb_substr( (string) ( $d['name'] ?? '' ), 0, 190 ),
				'filters'   => wp_json_encode( (array) ( $d['filters'] ?? array() ) ),
				'frequency' => (string) ( $d['frequency'] ?? 'daily' ),
				'token'     => wp_generate_password( 32, false ),
				'confirmed' => empty( $d['confirmed'] ) ? 0 : 1,
				'active'    => 1,
				'page_url'  => mb_substr( (string) ( $d['page_url'] ?? '' ), 0, 255 ),
				'created'   => $now,
				'checked'   => $now,
			)
		);
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	public static function get( $id ) {
		global $wpdb;
		return self::row( $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) ) ); // phpcs:ignore WordPress.DB
	}

	public static function by_token( $token ) {
		global $wpdb;
		$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $token );
		if ( 32 !== strlen( $token ) ) {
			return null;
		}
		return self::row( $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE token = %s', $token ) ) ); // phpcs:ignore WordPress.DB
	}

	/** Alerts of a signed-in user, or of an email address. */
	public static function mine( $user_id, $email = '' ) {
		global $wpdb;
		if ( $user_id ) {
			$sql = $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE user_id = %d OR (user_id = 0 AND email = %s) ORDER BY id DESC', $user_id, $email ); // phpcs:ignore WordPress.DB
		} else {
			$sql = $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE email = %s ORDER BY id DESC', $email ); // phpcs:ignore WordPress.DB
		}
		return array_map( array( __CLASS__, 'row' ), (array) $wpdb->get_results( $sql ) ); // phpcs:ignore WordPress.DB
	}

	public static function count_for( $user_id, $email ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE frequency <> \'off\' AND ' . ( $user_id ? 'user_id = %d' : 'email = %s' ), $user_id ? $user_id : $email ) ); // phpcs:ignore WordPress.DB
	}

	public static function update( $id, $data ) {
		global $wpdb;
		if ( isset( $data['filters'] ) ) {
			$data['filters'] = wp_json_encode( (array) $data['filters'] );
		}
		return false !== $wpdb->update( self::table(), $data, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB
	}

	public static function delete( $id ) {
		global $wpdb;
		return (bool) $wpdb->delete( self::table(), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB
	}

	/** Confirmed, active alerts of one frequency. */
	public static function due( $frequency ) {
		global $wpdb;
		return array_map( array( __CLASS__, 'row' ), (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE active = 1 AND confirmed = 1 AND frequency = %s ORDER BY id LIMIT 2000', $frequency ) ) ); // phpcs:ignore WordPress.DB
	}

	/** Admin list. */
	public static function query( $args ) {
		global $wpdb;
		$where = array( "frequency <> 'off'" ); // 'off' rows only hold the links for saved-home emails.
		$vals  = array();
		if ( ! empty( $args['s'] ) ) {
			$where[] = '(email LIKE %s OR name LIKE %s)';
			$like    = '%' . $wpdb->esc_like( $args['s'] ) . '%';
			$vals[]  = $like;
			$vals[]  = $like;
		}
		if ( ! empty( $args['frequency'] ) ) {
			$where[] = 'frequency = %s';
			$vals[]  = $args['frequency'];
		}
		if ( isset( $args['state'] ) && '' !== $args['state'] ) {
			$where[] = 'pending' === $args['state'] ? 'confirmed = 0' : ( 'paused' === $args['state'] ? 'confirmed = 1 AND active = 0' : 'confirmed = 1 AND active = 1' );
		}
		$w     = implode( ' AND ', $where );
		$per   = 20;
		$page  = max( 1, (int) ( $args['paged'] ?? 1 ) );
		$total = (int) $wpdb->get_var( $vals ? $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . " WHERE $w", $vals ) : 'SELECT COUNT(*) FROM ' . self::table() . " WHERE $w" ); // phpcs:ignore WordPress.DB
		$sql   = 'SELECT * FROM ' . self::table() . " WHERE $w ORDER BY id DESC LIMIT " . $per . ' OFFSET ' . ( ( $page - 1 ) * $per );
		$rows  = $wpdb->get_results( $vals ? $wpdb->prepare( $sql, $vals ) : $sql ); // phpcs:ignore WordPress.DB
		return array( array_map( array( __CLASS__, 'row' ), (array) $rows ), $total, (int) ceil( $total / $per ) );
	}

	public static function counts() {
		global $wpdb;
		$r = $wpdb->get_row( 'SELECT COUNT(*) total, SUM(confirmed=1 AND active=1) live, SUM(confirmed=0) pending, COUNT(DISTINCT email) people, SUM(sent_total) sent FROM ' . self::table() . " WHERE frequency <> 'off'", ARRAY_A ); // phpcs:ignore WordPress.DB
		return array_map( 'intval', (array) $r );
	}

	/** Unconfirmed guest alerts older than 7 days are removed. */
	public static function prune() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table() . ' WHERE confirmed = 0 AND created < %s', gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB
	}

	public static function forget_user( $user_id ) {
		global $wpdb;
		$u = get_userdata( $user_id );
		$wpdb->delete( self::table(), array( 'user_id' => (int) $user_id ) ); // phpcs:ignore WordPress.DB
		if ( $u ) {
			$wpdb->delete( self::table(), array( 'email' => $u->user_email ) ); // phpcs:ignore WordPress.DB
		}
	}

	public static function exporter( $ex ) {
		$ex['wbw-property-alerts'] = array(
			'exporter_friendly_name' => __( 'Property alerts', 'wbw-property-alerts' ),
			'callback'               => static function ( $email ) {
				$items = array();
				foreach ( self::mine( 0, $email ) as $r ) {
					$items[] = array(
						'group_id'    => 'wbw-property-alerts',
						'group_label' => __( 'Property alerts', 'wbw-property-alerts' ),
						'item_id'     => 'wbwal-' . $r['id'],
						'data'        => array(
							array( 'name' => __( 'Alert', 'wbw-property-alerts' ), 'value' => $r['name'] ),
							array( 'name' => __( 'How often', 'wbw-property-alerts' ), 'value' => $r['frequency'] ),
							array( 'name' => __( 'Created', 'wbw-property-alerts' ), 'value' => $r['created'] ),
						),
					);
				}
				return array( 'data' => $items, 'done' => true );
			},
		);
		return $ex;
	}

	public static function eraser( $er ) {
		$er['wbw-property-alerts'] = array(
			'eraser_friendly_name' => __( 'Property alerts', 'wbw-property-alerts' ),
			'callback'             => static function ( $email ) {
				global $wpdb;
				$n = (int) $wpdb->delete( self::table(), array( 'email' => $email ) ); // phpcs:ignore WordPress.DB
				return array( 'items_removed' => $n > 0, 'items_retained' => false, 'messages' => array(), 'done' => true );
			},
		);
		return $er;
	}
}
