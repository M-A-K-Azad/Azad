<?php
/**
 * Subscriptions: buy, renew, upgrade, downgrade, expire, remind – and the history.
 *
 * @package WBWMembership
 */

defined( 'ABSPATH' ) || exit;

class WBWMEM_Subs {

	const DB   = '1';
	const CRON = 'wbwmem_hourly';

	public static function init() {
		if ( get_option( 'wbwmem_db' ) !== self::DB ) {
			self::install();
		}
		add_action( self::CRON, array( __CLASS__, 'tick' ) );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + 120, 'hourly', self::CRON );
		}
		add_action( 'wbwpay_payment_completed_membership', array( __CLASS__, 'paid' ) );
		add_action( 'wbwpay_payment_refunded_membership', array( __CLASS__, 'refunded' ) );
		add_action( 'wbwpay_payment_cancelled', array( __CLASS__, 'payment_dropped' ) );
		add_filter( 'wbwpay_item_types', array( __CLASS__, 'item_type' ) );
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON );
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wbwmem_subs';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::table();
		dbDelta(
			"CREATE TABLE {$t} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			plan varchar(40) NOT NULL DEFAULT '',
			plan_name varchar(120) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'pending',
			starts datetime NULL DEFAULT NULL,
			expires datetime NULL DEFAULT NULL,
			price decimal(14,2) NOT NULL DEFAULT 0,
			txn_id bigint(20) unsigned NOT NULL DEFAULT 0,
			kind varchar(20) NOT NULL DEFAULT 'new',
			note varchar(255) NOT NULL DEFAULT '',
			featured_used int(11) NOT NULL DEFAULT 0,
			reminded tinyint(1) NOT NULL DEFAULT 0,
			created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY user_status (user_id,status),
			KEY status (status)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'wbwmem_db', self::DB, false );
	}

	public static function item_type( $types ) {
		$types['membership'] = __( 'Membership plan', 'wbw-membership' );
		return $types;
	}

	public static function statuses() {
		return array(
			'active'    => __( 'Active', 'wbw-membership' ),
			'pending'   => __( 'Waiting for payment', 'wbw-membership' ),
			'scheduled' => __( 'Starts later', 'wbw-membership' ),
			'expired'   => __( 'Ended', 'wbw-membership' ),
			'replaced'  => __( 'Changed to another plan', 'wbw-membership' ),
			'cancelled' => __( 'Cancelled', 'wbw-membership' ),
		);
	}

	private static function now() {
		return current_time( 'mysql', true );
	}

	private static function row( $r ) {
		if ( ! $r ) {
			return null;
		}
		$r = (array) $r;
		foreach ( array( 'id', 'user_id', 'txn_id', 'featured_used', 'reminded' ) as $k ) {
			$r[ $k ] = (int) $r[ $k ];
		}
		$r['price'] = (float) $r['price'];
		return $r;
	}

	public static function get( $id ) {
		global $wpdb;
		$t = self::table();
		return self::row( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ) ) ); // phpcs:ignore
	}

	public static function insert( $d ) {
		global $wpdb;
		$d['created'] = self::now();
		$wpdb->insert( self::table(), $d ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	public static function update( $id, $d ) {
		global $wpdb;
		return false !== $wpdb->update( self::table(), $d, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/** Change status only if it still is $from – so a payment activates a plan once. */
	private static function move( $id, $from, $to, $extra = array() ) {
		global $wpdb;
		$t    = self::table();
		$set  = array_merge( $extra, array( 'status' => $to ) );
		$cols = array();
		$vals = array();
		foreach ( $set as $k => $v ) {
			$cols[] = '`' . preg_replace( '/[^a-z_]/', '', $k ) . '` = ' . ( null === $v ? 'NULL' : '%s' );
			if ( null !== $v ) {
				$vals[] = $v;
			}
		}
		$vals[] = (int) $id;
		$vals[] = $from;
		return 1 === (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET " . implode( ', ', $cols ) . ' WHERE id = %d AND status = %s', $vals ) ); // phpcs:ignore
	}

	/** The user's running paid (or hand-given) subscription, or null. */
	public static function current( $user_id ) {
		global $wpdb;
		if ( ! $user_id ) {
			return null;
		}
		$t = self::table();
		return self::row( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE user_id = %d AND status = 'active' AND ( expires IS NULL OR expires > %s ) ORDER BY id DESC LIMIT 1", $user_id, self::now() ) ) ); // phpcs:ignore
	}

	public static function of_user( $user_id, $statuses = array() ) {
		global $wpdb;
		$t = self::table();
		if ( $statuses ) {
			$in = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
			return array_map( array( __CLASS__, 'row' ), (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE user_id = %d AND status IN ({$in}) ORDER BY id DESC", array_merge( array( $user_id ), $statuses ) ) ) ); // phpcs:ignore
		}
		return array_map( array( __CLASS__, 'row' ), (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE user_id = %d ORDER BY id DESC LIMIT 50", $user_id ) ) ); // phpcs:ignore
	}

	/**
	 * The plan a user is on: their active subscription's plan, else the base
	 * (free) plan. Admins and editors count as unlimited.
	 */
	public static function plan_of( $user_id ) {
		$sub  = self::current( $user_id );
		$plan = $sub ? WBWMEM_Plans::get( $sub['plan'] ) : null;
		if ( ! $plan ) {
			$plan = WBWMEM_Plans::base();
		}
		if ( $plan ) {
			$plan['sub'] = $sub;
		}
		return apply_filters( 'wbwmem_user_plan', $plan, $user_id );
	}

	/* ------------------------------------------------------------ buying */

	/**
	 * Start buying a plan: a pending subscription and a payment.
	 *
	 * @return string|WP_Error Checkout URL.
	 */
	public static function buy( $user_id, $plan_id ) {
		$p = WBWMEM_Plans::get( $plan_id );
		if ( ! $p || ! $p['active'] || ! WBWMEM_Plans::is_paid( $p ) ) {
			return new WP_Error( 'wbwmem_plan', __( 'This plan cannot be bought online.', 'wbw-membership' ) );
		}
		if ( ! function_exists( 'wbw_payments_ready' ) || ! wbw_payments_ready() ) {
			return new WP_Error( 'wbwmem_pay', __( 'Online payment is not set up yet. Please contact us to get this plan.', 'wbw-membership' ) );
		}
		$cur  = self::current( $user_id );
		$kind = ! $cur ? 'new' : ( $cur['plan'] === $plan_id ? 'renewal' : ( (float) $p['price'] >= (float) $cur['price'] ? 'upgrade' : 'downgrade' ) );
		$sid  = self::insert(
			array(
				'user_id'   => $user_id,
				'plan'      => $plan_id,
				'plan_name' => $p['name'],
				'status'    => 'pending',
				'price'     => (float) $p['price'],
				'kind'      => $kind,
			)
		);
		/* translators: 1: plan, 2: period */
		$desc = sprintf( __( '%1$s membership %2$s', 'wbw-membership' ), $p['name'], WBWMEM_Plans::period_label( $p ) );
		$txn  = wbw_payments_create(
			array(
				'user_id'     => $user_id,
				'item_type'   => 'membership',
				'item_id'     => $sid,
				'description' => trim( str_replace( '/ ', '– 1 ', $desc ) ),
				'amount'      => (float) $p['price'],
				'meta'        => array( 'plan' => $plan_id, 'kind' => $kind ),
				'return_url'  => WBWMEM_Plans::page_url( array( 'wbwmem_msg' => 'thanks' ) ),
			)
		);
		if ( is_wp_error( $txn ) ) {
			self::update( $sid, array( 'status' => 'cancelled', 'note' => $txn->get_error_message() ) );
			return $txn;
		}
		self::update( $sid, array( 'txn_id' => (int) $txn['id'] ) );
		return $txn['checkout_url'];
	}

	/** WBW Real Estate Payments confirmed the payment: switch the plan on. */
	public static function paid( $txn ) {
		$sub = self::get( (int) $txn['item_id'] );
		if ( ! $sub || 'pending' !== $sub['status'] || (int) $sub['user_id'] !== (int) $txn['user_id'] ) {
			return;
		}
		self::activate( $sub['id'], (int) $txn['id'] );
	}

	/**
	 * Switch a pending (or hand-given) subscription on, taking the user's
	 * running plan into account: renew from its end, upgrade now with the
	 * unused days as credit, or downgrade when it ends.
	 */
	public static function activate( $sid, $txn_id = 0, $days = 0 ) {
		$sub  = self::get( $sid );
		$plan = $sub ? WBWMEM_Plans::get( $sub['plan'] ) : null;
		if ( ! $sub || ! $plan ) {
			return false;
		}
		$cur   = self::current( $sub['user_id'] );
		$len   = $days ? $days * DAY_IN_SECONDS : WBWMEM_Plans::seconds( $plan );
		$now   = time();
		$start = $now;
		$state = 'active';
		$note  = '';
		if ( $cur && (int) $cur['id'] !== (int) $sid ) {
			$cur_end = $cur['expires'] ? strtotime( $cur['expires'] . ' UTC' ) : 0;
			if ( $cur['plan'] === $sub['plan'] && $cur_end ) {
				$start = max( $now, $cur_end ); // Renewal: add the time on top.
				$state = 'renewal';
			} elseif ( $cur_end && (float) $sub['price'] < (float) $cur['price'] && 'admin' !== $sub['kind'] ) {
				$start = $cur_end; // Downgrade: the smaller plan starts when the current one ends.
				$state = 'scheduled';
			} elseif ( $cur_end && $len && WBWMEM_Plans::settings()['credit'] && (float) $sub['price'] > 0 ) {
				// Upgrade: unused value of the old plan becomes extra days on the new one.
				$old_plan = WBWMEM_Plans::get( $cur['plan'] );
				$old_len  = $old_plan ? WBWMEM_Plans::seconds( $old_plan ) : 0;
				if ( $old_len && (float) $cur['price'] > 0 ) {
					$left_value = max( 0, $cur_end - $now ) / $old_len * (float) $cur['price'];
					$extra      = (int) round( $left_value / (float) $sub['price'] * $len );
					$len       += $extra;
					/* translators: %d: days */
					$note = sprintf( __( '%d days added for the unused time of the old plan', 'wbw-membership' ), (int) round( $extra / DAY_IN_SECONDS ) );
				}
			}
		}
		$fields = array(
			'starts'  => gmdate( 'Y-m-d H:i:s', $start ),
			'expires' => $len ? gmdate( 'Y-m-d H:i:s', $start + $len ) : null,
			'txn_id'  => $txn_id ? $txn_id : $sub['txn_id'],
			'note'    => $note,
		);
		if ( 'renewal' === $state ) {
			if ( ! self::move( $sid, $sub['status'], 'active', array_merge( $fields, array( 'starts' => gmdate( 'Y-m-d H:i:s', $now ), 'featured_used' => 0 ) ) ) ) {
				return false;
			}
			self::update( $cur['id'], array( 'status' => 'replaced', 'expires' => gmdate( 'Y-m-d H:i:s', $now ) ) );
			// Featured allowance used in the old period is not carried over; the end date continues.
		} elseif ( 'scheduled' === $state ) {
			if ( ! self::move( $sid, $sub['status'], 'scheduled', $fields ) ) {
				return false;
			}
		} else {
			if ( ! self::move( $sid, $sub['status'], 'active', $fields ) ) {
				return false;
			}
			if ( $cur && (int) $cur['id'] !== (int) $sid ) {
				self::update( $cur['id'], array( 'status' => 'replaced', 'expires' => gmdate( 'Y-m-d H:i:s', $now ) ) );
			}
		}
		$sub = self::get( $sid );
		do_action( 'wbwmem_subscription_changed', $sub, $state );
		if ( 'scheduled' !== $state ) {
			WBWMEM_Limits::enforce( $sub['user_id'] );
		}
		self::mail( $sub, 'scheduled' === $state ? 'scheduled' : 'active' );
		return true;
	}

	/** Give a plan by hand (admin), optionally for a number of days. */
	public static function assign( $user_id, $plan_id, $days = 0, $note = '' ) {
		$p = WBWMEM_Plans::get( $plan_id );
		if ( ! $p || ! get_userdata( $user_id ) ) {
			return false;
		}
		$sid = self::insert(
			array(
				'user_id'   => $user_id,
				'plan'      => $plan_id,
				'plan_name' => $p['name'],
				'status'    => 'pending',
				'price'     => max( 0, (float) $p['price'] ),
				'kind'      => 'admin',
				'note'      => sanitize_text_field( $note ),
			)
		);
		return self::activate( $sid, 0, (int) $days );
	}

	public static function cancel( $sid, $note = '' ) {
		$sub = self::get( $sid );
		if ( ! $sub || ! in_array( $sub['status'], array( 'active', 'scheduled', 'pending' ), true ) ) {
			return false;
		}
		self::update( $sid, array( 'status' => 'cancelled', 'expires' => self::now(), 'note' => sanitize_text_field( $note ) ) );
		do_action( 'wbwmem_subscription_changed', self::get( $sid ), 'cancelled' );
		WBWMEM_Limits::enforce( $sub['user_id'] );
		return true;
	}

	public static function extend( $sid, $days ) {
		$sub = self::get( $sid );
		if ( ! $sub || 'active' !== $sub['status'] || ! $sub['expires'] ) {
			return false;
		}
		$end = max( time(), strtotime( $sub['expires'] . ' UTC' ) ) + (int) $days * DAY_IN_SECONDS;
		return self::update( $sid, array( 'expires' => gmdate( 'Y-m-d H:i:s', $end ), 'reminded' => 0 ) );
	}

	public static function refunded( $txn ) {
		$sub = self::get( (int) $txn['item_id'] );
		if ( $sub ) {
			self::cancel( $sub['id'], __( 'Payment refunded', 'wbw-membership' ) );
		}
	}

	public static function payment_dropped( $txn ) {
		if ( 'membership' !== $txn['item_type'] ) {
			return;
		}
		$sub = self::get( (int) $txn['item_id'] );
		if ( $sub && 'pending' === $sub['status'] ) {
			self::update( $sub['id'], array( 'status' => 'cancelled', 'note' => __( 'Not paid', 'wbw-membership' ) ) );
		}
	}

	/** Featured listings the user may still add in this period (null = no plan limit applies). */
	public static function featured_left( $user_id ) {
		$p = self::plan_of( $user_id );
		if ( ! $p ) {
			return null;
		}
		$used = $p['sub'] ? (int) $p['sub']['featured_used'] : (int) get_user_meta( $user_id, '_wbwmem_free_featured_' . gmdate( 'Ym' ), true );
		return max( 0, (int) $p['featured'] - $used );
	}

	/** Use one featured listing from the plan. */
	public static function use_featured( $user_id ) {
		if ( (int) self::featured_left( $user_id ) < 1 ) {
			return false;
		}
		$p = self::plan_of( $user_id );
		if ( $p['sub'] ) {
			global $wpdb;
			$t = self::table();
			return 1 === (int) $wpdb->query( $wpdb->prepare( "UPDATE {$t} SET featured_used = featured_used + 1 WHERE id = %d AND featured_used < %d", $p['sub']['id'], (int) $p['featured'] ) ); // phpcs:ignore
		}
		$k = '_wbwmem_free_featured_' . gmdate( 'Ym' );
		update_user_meta( $user_id, $k, (int) get_user_meta( $user_id, $k, true ) + 1 );
		return true;
	}

	/* ------------------------------------------------------------ cron */

	public static function tick() {
		global $wpdb;
		$t   = self::table();
		$now = self::now();
		// 1. Ended plans.
		$ended = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE status = 'active' AND expires IS NOT NULL AND expires <= %s LIMIT 200", $now ) ); // phpcs:ignore
		foreach ( (array) $ended as $r ) {
			$r = self::row( $r );
			if ( self::move( $r['id'], 'active', 'expired' ) ) {
				do_action( 'wbwmem_subscription_changed', $r, 'expired' );
				$next = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE user_id = %d AND status = 'scheduled' ORDER BY starts ASC LIMIT 1", $r['user_id'] ) ); // phpcs:ignore
				if ( ! $next ) {
					self::mail( $r, 'expired' );
				}
			}
		}
		// 2. Plans that start now (downgrades).
		$due = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE status = 'scheduled' AND starts <= %s LIMIT 200", $now ) ); // phpcs:ignore
		foreach ( (array) $due as $r ) {
			$r = self::row( $r );
			self::move( $r['id'], 'scheduled', 'active' );
			do_action( 'wbwmem_subscription_changed', self::get( $r['id'] ), 'started' );
		}
		// 3. Members whose plan changed: apply the limits of the plan they are on now.
		foreach ( array_unique( array_merge( wp_list_pluck( (array) $ended, 'user_id' ), wp_list_pluck( (array) $due, 'user_id' ) ) ) as $uid ) {
			WBWMEM_Limits::enforce( (int) $uid );
		}
		// 4. Reminders before the end.
		$days = max( 1, (int) WBWMEM_Plans::settings()['reminder_days'] );
		$soon = gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS );
		$rem  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE status = 'active' AND reminded = 0 AND expires IS NOT NULL AND expires <= %s AND expires > %s AND price > 0 LIMIT 200", $soon, $now ) ); // phpcs:ignore
		foreach ( (array) $rem as $r ) {
			$r     = self::row( $r );
			$later = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE user_id = %d AND status IN ('scheduled','active') AND id > %d", $r['user_id'], $r['id'] ) ); // phpcs:ignore
			self::update( $r['id'], array( 'reminded' => 1 ) );
			if ( ! $later ) {
				self::mail( $r, 'reminder' );
			}
		}
		// 5. Pending purchases nobody paid.
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = 'cancelled', note = 'Not paid' WHERE status = 'pending' AND created < %s", gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ) ) ); // phpcs:ignore
	}

	/* ------------------------------------------------------------ emails */

	public static function mail( $sub, $kind ) {
		if ( ! WBWMEM_Plans::settings()['mail'] ) {
			return;
		}
		$u = get_userdata( $sub['user_id'] );
		if ( ! $u || ! is_email( $u->user_email ) ) {
			return;
		}
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$end  = $sub['expires'] ? wp_date( get_option( 'date_format' ), strtotime( $sub['expires'] . ' UTC' ) ) : __( 'never', 'wbw-membership' );
		$url  = WBWMEM_Plans::page_url();
		$name = $u->first_name ? $u->first_name : $u->display_name;
		switch ( $kind ) {
			case 'active':
				/* translators: 1: site, 2: plan */
				$subject = sprintf( __( '[%1$s] Your %2$s plan is active', 'wbw-membership' ), $site, $sub['plan_name'] );
				/* translators: 1: name, 2: plan, 3: date, 4: link */
				$body = sprintf( __( "Hello %1\$s,\n\nYour %2\$s plan is now active. It runs until %3\$s.\n\nSee your limits and listings: %4\$s\n", 'wbw-membership' ), $name, $sub['plan_name'], $end, $url );
				break;
			case 'scheduled':
				/* translators: 1: site, 2: plan */
				$subject = sprintf( __( '[%1$s] Your %2$s plan starts soon', 'wbw-membership' ), $site, $sub['plan_name'] );
				/* translators: 1: name, 2: plan, 3: date, 4: link */
				$body = sprintf( __( "Hello %1\$s,\n\nThanks! Your %2\$s plan starts on %3\$s, when your current plan ends.\n\n%4\$s\n", 'wbw-membership' ), $name, $sub['plan_name'], wp_date( get_option( 'date_format' ), strtotime( $sub['starts'] . ' UTC' ) ), $url );
				break;
			case 'reminder':
				$left = max( 1, (int) ceil( ( strtotime( $sub['expires'] . ' UTC' ) - time() ) / DAY_IN_SECONDS ) );
				/* translators: 1: site, 2: plan, 3: days */
				$subject = sprintf( _n( '[%1$s] Your %2$s plan ends in %3$d day', '[%1$s] Your %2$s plan ends in %3$d days', $left, 'wbw-membership' ), $site, $sub['plan_name'], $left );
				/* translators: 1: name, 2: plan, 3: date, 4: link */
				$body = sprintf( __( "Hello %1\$s,\n\nYour %2\$s plan ends on %3\$s. Renew now to keep your listings and limits:\n%4\$s\n\nIf you do not renew, you move to the free plan and listings above its limit are paused.\n", 'wbw-membership' ), $name, $sub['plan_name'], $end, $url );
				break;
			default:
				/* translators: 1: site, 2: plan */
				$subject = sprintf( __( '[%1$s] Your %2$s plan has ended', 'wbw-membership' ), $site, $sub['plan_name'] );
				/* translators: 1: name, 2: plan, 3: link */
				$body = sprintf( __( "Hello %1\$s,\n\nYour %2\$s plan has ended. Listings above the limit of your new plan were paused – they come back as soon as you renew:\n%3\$s\n", 'wbw-membership' ), $name, $sub['plan_name'], $url );
		}
		wp_mail( $u->user_email, $subject, $body );
	}
}
