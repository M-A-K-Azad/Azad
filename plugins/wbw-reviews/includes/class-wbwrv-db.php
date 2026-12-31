<?php
/**
 * Reviews table, settings, averages, verification and invitations.
 *
 * A review belongs to a target: an agent (wbw_agent post), an agency (wbw_agency post)
 * or the whole business ("site", target ID 0).
 *
 * @package WBWReviews
 */

defined( 'ABSPATH' ) || exit;

class WBWRV_DB {

	const DB_VERSION = '1';
	const OPTION     = 'wbwrv_settings';
	const INVITES    = 'wbwrv_invites';

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wbwrv_reviews';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::table();
		dbDelta(
			"CREATE TABLE {$t} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				target_type varchar(10) NOT NULL DEFAULT 'agent',
				target_id bigint(20) unsigned NOT NULL DEFAULT 0,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				name varchar(100) NOT NULL DEFAULT '',
				email varchar(190) NOT NULL DEFAULT '',
				rating tinyint(1) unsigned NOT NULL DEFAULT 5,
				title varchar(190) NOT NULL DEFAULT '',
				body text NOT NULL,
				status varchar(10) NOT NULL DEFAULT 'pending',
				verified tinyint(1) unsigned NOT NULL DEFAULT 0,
				verified_by varchar(20) NOT NULL DEFAULT '',
				reply text NULL,
				reply_by bigint(20) unsigned NOT NULL DEFAULT 0,
				reply_at datetime NULL DEFAULT NULL,
				reports smallint(5) unsigned NOT NULL DEFAULT 0,
				reporters text NULL,
				ip_hash varchar(64) NOT NULL DEFAULT '',
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY target (target_type, target_id, status),
				KEY email (email),
				KEY user_id (user_id)
			) {$wpdb->get_charset_collate()};"
		);
		update_option( 'wbwrv_db_version', self::DB_VERSION, false );
	}

	public static function maybe_upgrade() {
		if ( self::DB_VERSION !== get_option( 'wbwrv_db_version' ) ) {
			self::install();
		}
	}

	/* ------------------------------------------------------------ settings */

	public static function defaults() {
		return array(
			'who'          => 'anyone',
			'moderation'   => 'all',
			'min_length'   => 20,
			'title'        => 1,
			'per_page'     => 5,
			'sort'         => 'newest',
			'report_hide'  => 3,
			'edit'         => 1,
			'replies'      => 1,
			'profiles'     => 1,
			'cards'        => 1,
			'schema'       => 1,
			'site'         => 1,
			'short_name'   => 1,
			'notify_admin' => 1,
			'notify_agent' => 1,
			'accent'       => '#f59e0b',
			'privacy'      => '',
			'site_page'    => 0,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $o ) ? $o : array() );
	}

	public static function statuses() {
		return array(
			'pending'  => __( 'Waiting for approval', 'wbw-reviews' ),
			'approved' => __( 'Approved', 'wbw-reviews' ),
			'hidden'   => __( 'Hidden (reported)', 'wbw-reviews' ),
			'spam'     => __( 'Spam', 'wbw-reviews' ),
		);
	}

	public static function types() {
		return array(
			'agent'  => __( 'Agent', 'wbw-reviews' ),
			'agency' => __( 'Agency', 'wbw-reviews' ),
			'site'   => __( 'Our company', 'wbw-reviews' ),
		);
	}

	/* ------------------------------------------------------------ targets */

	/** True when the target exists and can be reviewed. */
	public static function valid_target( $type, $id ) {
		if ( 'site' === $type ) {
			return (bool) self::options()['site'];
		}
		$pt = 'agent' === $type ? 'wbw_agent' : ( 'agency' === $type ? 'wbw_agency' : '' );
		return $pt && $id && get_post_type( $id ) === $pt && 'publish' === get_post_status( $id );
	}

	public static function target_name( $type, $id ) {
		return 'site' === $type ? get_bloginfo( 'name' ) : get_the_title( $id );
	}

	public static function target_url( $type, $id ) {
		if ( 'site' === $type ) {
			$page = (int) self::options()['site_page'];
			return $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : home_url( '/' );
		}
		return get_permalink( $id );
	}

	/** E-mail of the agent (or agency) to tell about a new review. */
	public static function target_email( $type, $id ) {
		if ( 'site' === $type ) {
			return '';
		}
		$e = (string) get_post_meta( $id, '_wbwag_email', true );
		return is_email( $e ) ? $e : '';
	}

	/** Agent IDs a target covers: the agent itself, or every agent of an agency. */
	public static function agent_ids( $type, $id ) {
		if ( 'agent' === $type ) {
			return array( (int) $id );
		}
		if ( 'agency' === $type && class_exists( 'WBWAG_Core' ) ) {
			return array_map( 'intval', (array) WBWAG_Core::agency_agents( $id ) );
		}
		return array();
	}

	/* ------------------------------------------------------------ reviews */

	public static function get( $id ) {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
		return $r ? $r : null;
	}

	public static function insert( $r ) {
		global $wpdb;
		$now = current_time( 'mysql', true );
		$wpdb->insert( self::table(), array_merge( array( 'created_at' => $now, 'updated_at' => $now, 'reporters' => '', 'reply' => '' ), $r ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$id = (int) $wpdb->insert_id;
		self::recount( $r['target_type'], $r['target_id'] );
		return $id;
	}

	public static function update( $id, $data ) {
		global $wpdb;
		$old = self::get( $id );
		if ( ! $old ) {
			return false;
		}
		$data['updated_at'] = current_time( 'mysql', true );
		$wpdb->update( self::table(), $data, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::recount( $old['target_type'], $old['target_id'] );
		if ( isset( $data['status'] ) && 'approved' === $data['status'] && 'approved' !== $old['status'] ) {
			do_action( 'wbwrv_review_approved', self::get( $id ) );
		}
		return true;
	}

	public static function delete( $id ) {
		global $wpdb;
		$old = self::get( $id );
		if ( ! $old ) {
			return false;
		}
		$wpdb->delete( self::table(), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		self::recount( $old['target_type'], $old['target_id'] );
		return true;
	}

	/**
	 * Approved reviews of a target.
	 *
	 * @param array $q type, id, sort (newest|oldest|highest|lowest|helpful), page, per_page, min (stars), verified.
	 * @return array [ 'items' => rows, 'total' => n ]
	 */
	public static function query( $q ) {
		global $wpdb;
		$where = array( "status = 'approved'" );
		$args  = array();
		if ( ! empty( $q['type'] ) ) {
			$where[] = 'target_type = %s';
			$args[]  = $q['type'];
			if ( 'site' !== $q['type'] && isset( $q['id'] ) && $q['id'] ) {
				$where[] = 'target_id = %d';
				$args[]  = (int) $q['id'];
			}
		}
		if ( ! empty( $q['min'] ) ) {
			$where[] = 'rating >= %d';
			$args[]  = (int) $q['min'];
		}
		if ( ! empty( $q['verified'] ) ) {
			$where[] = 'verified = 1';
		}
		$orders = array(
			'newest'  => 'created_at DESC, id DESC',
			'oldest'  => 'created_at ASC, id ASC',
			'highest' => 'rating DESC, created_at DESC',
			'lowest'  => 'rating ASC, created_at DESC',
		);
		$order = $orders[ $q['sort'] ?? 'newest' ] ?? $orders['newest'];
		$per   = max( 1, min( 50, (int) ( $q['per_page'] ?? 5 ) ) );
		$page  = max( 1, (int) ( $q['page'] ?? 1 ) );
		$w     = implode( ' AND ', $where );
		$t     = self::table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL,WordPress.DB.PreparedSQLPlaceholders
		$total = (int) $wpdb->get_var( $args ? $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$w}", $args ) : "SELECT COUNT(*) FROM {$t} WHERE {$w}" );
		$items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE {$w} ORDER BY {$order} LIMIT %d OFFSET %d", array_merge( $args, array( $per, ( $page - 1 ) * $per ) ) ), ARRAY_A );
		// phpcs:enable
		return array( 'items' => $items ? $items : array(), 'total' => $total );
	}

	/** Average, count and the number of reviews for each star (5 → 1). */
	public static function stats( $type, $id ) {
		global $wpdb;
		$t    = self::table();
		$rows = 'site' === $type
			? $wpdb->get_results( "SELECT rating, COUNT(*) n FROM {$t} WHERE status = 'approved' AND target_type = 'site' GROUP BY rating", ARRAY_A ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
			: $wpdb->get_results( $wpdb->prepare( "SELECT rating, COUNT(*) n FROM {$t} WHERE status = 'approved' AND target_type = %s AND target_id = %d GROUP BY rating", $type, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
		$bars = array( 5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0 );
		$sum  = 0;
		$n    = 0;
		foreach ( (array) $rows as $r ) {
			$k = max( 1, min( 5, (int) $r['rating'] ) );
			$bars[ $k ] += (int) $r['n'];
			$sum        += $k * (int) $r['n'];
			$n          += (int) $r['n'];
		}
		return array(
			'avg'   => $n ? round( $sum / $n, 1 ) : 0,
			'count' => $n,
			'bars'  => $bars,
		);
	}

	/** Saves the average on the agent or agency (post meta _wbwrv_avg and _wbwrv_count) so lists can sort by rating. */
	public static function recount( $type, $id ) {
		$s = self::stats( $type, $id );
		if ( 'site' === $type ) {
			update_option( 'wbwrv_site_avg', $s['avg'], false );
			update_option( 'wbwrv_site_count', $s['count'], false );
			return;
		}
		if ( $id ) {
			update_post_meta( $id, '_wbwrv_avg', $s['avg'] );
			update_post_meta( $id, '_wbwrv_count', $s['count'] );
		}
	}

	public static function by_email( $type, $id, $email ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE target_type = %s AND target_id = %d AND email = %s AND status <> 'spam' LIMIT 1", $type, $id, $email ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
	}

	public static function counts() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT status, COUNT(*) n FROM ' . self::table() . ' GROUP BY status', ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
		$out  = array_fill_keys( array_keys( self::statuses() ), 0 );
		foreach ( (array) $rows as $r ) {
			$out[ $r['status'] ] = (int) $r['n'];
		}
		return $out;
	}

	/* ------------------------------------------------------------ verification */

	/**
	 * Is this e-mail a real client of the target? True when WBW Property Inquiry Manager or
	 * WBW Property Appointment Booking holds an inquiry or viewing with this e-mail for the agent
	 * (or for an agent of the agency). For "site" any inquiry or viewing counts.
	 */
	public static function is_client( $type, $id, $email ) {
		global $wpdb;
		if ( ! is_email( $email ) ) {
			return '';
		}
		$checks = array(
			'inquiry' => array( 'wbw_inquiry', '_wbwiq_email', '_wbwiq_agent_id' ),
			'viewing' => array( 'wbw_booking', '_wbwbk_email', '_wbwbk_agent_id' ),
		);
		$agents = 'site' === $type ? array() : self::agent_ids( $type, $id );
		if ( 'site' !== $type && ! $agents ) {
			return '';
		}
		foreach ( $checks as $kind => $c ) {
			if ( ! post_type_exists( $c[0] ) ) {
				continue;
			}
			$sql  = "SELECT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} e ON e.post_id = p.ID AND e.meta_key = %s AND e.meta_value = %s";
			$args = array( $c[1], $email );
			if ( $agents ) {
				$sql   .= " INNER JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = %s AND a.meta_value IN (" . implode( ',', array_fill( 0, count( $agents ), '%d' ) ) . ')';
				$args[] = $c[2];
				$args   = array_merge( $args, $agents );
			}
			$sql   .= " WHERE p.post_type = %s AND p.post_status NOT IN ('trash','auto-draft') LIMIT 1";
			$args[] = $c[0];
			if ( $wpdb->get_var( $wpdb->prepare( $sql, $args ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
				return $kind;
			}
		}
		return '';
	}

	/* ------------------------------------------------------------ invitations */

	/** Creates a one-use link that lets a client leave a verified review. */
	public static function invite( $type, $id, $email, $name ) {
		$all   = self::invites();
		$token = wp_generate_password( 24, false, false );
		$all[ $token ] = array(
			'type'    => $type,
			'id'      => (int) $id,
			'email'   => $email,
			'name'    => $name,
			'expires' => time() + 30 * DAY_IN_SECONDS,
		);
		update_option( self::INVITES, $all, false );
		return $token;
	}

	public static function invites() {
		$all = get_option( self::INVITES, array() );
		$all = is_array( $all ) ? $all : array();
		$now = time();
		return array_filter(
			$all,
			static function ( $i ) use ( $now ) {
				return ( $i['expires'] ?? 0 ) > $now;
			}
		);
	}

	public static function invite_get( $token ) {
		$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $token );
		$all   = self::invites();
		return ( '' !== $token && isset( $all[ $token ] ) ) ? $all[ $token ] : null;
	}

	public static function invite_use( $token ) {
		$all = self::invites();
		unset( $all[ $token ] );
		update_option( self::INVITES, $all, false );
	}
}
