<?php
/**
 * Applications, decisions, verified flags, expiry and emails.
 *
 * An application is a private post (wbw_verification). Its author is the applicant.
 * Meta: _wbwpv_type, _wbwpv_subject, _wbwpv_status, _wbwpv_fields, _wbwpv_docs,
 *       _wbwpv_checks, _wbwpv_expires, _wbwpv_decided, _wbwpv_message, _wbwpv_history.
 *
 * @package WBWVerification
 */

defined( 'ABSPATH' ) || exit;

class WBWPV_Core {

	const CPT    = 'wbw_verification';
	const OPTION = 'wbwpv_settings';
	const CRON   = 'wbwpv_daily';
	const CAP    = 'wbwpv_review';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( self::CRON, array( __CLASS__, 'daily' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'on_delete' ) );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	public static function activate() {
		$role = get_role( 'administrator' );
		if ( $role ) {
			$role->add_cap( self::CAP );
		}
		WBWPV_Files::protect();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON );
	}

	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'label'           => __( 'Verifications', 'wbw-property-verification' ),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'supports'        => array( 'title', 'author' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);
		// Keep reviewer roles in step with the settings.
		foreach ( wp_roles()->role_objects as $key => $role ) {
			$want = 'administrator' === $key || in_array( $key, (array) self::options()['roles'], true );
			if ( $want && ! $role->has_cap( self::CAP ) ) {
				$role->add_cap( self::CAP );
			} elseif ( ! $want && $role->has_cap( self::CAP ) ) {
				$role->remove_cap( self::CAP );
			}
		}
	}

	/* ------------------------------------------------------------ settings */

	public static function defaults() {
		return array(
			'types'      => array( 'owner', 'agent', 'agency', 'documents', 'listing' ),
			'checks'     => array(
				'owner'     => "Identity document (national ID or passport)\nPhone number\nEmail address\nSelfie matches the identity document",
				'agent'     => "Identity document (national ID or passport)\nPhone number\nAgent licence or registration number\nEmployment with the agency",
				'agency'    => "Trade licence or company registration\nOffice address\nOffice phone number\nAuthorised person's identity",
				'documents' => "Ownership documents reviewed by our team\nApplicant's name matches the documents\nUtility bill or tax receipt for the address\nPower of attorney or owner's permission (if not the owner)",
				'listing'   => "Address and location checked\nPhotos match the property\nSize and rooms checked\nSite visit by our team\nPrice confirmed with the owner",
			),
			'months'     => 12,
			'remind'     => 30,
			'max_mb'     => 5,
			'max_files'  => 6,
			'purge_days' => 30,
			'roles'      => array(),
			'show_box'   => 1,
			'disclaimer' => __( 'Verification means our team reviewed the items listed above on the date shown. It is not a guarantee of legal ownership or title. Always check ownership documents with a lawyer or the land registry before you pay any money.', 'wbw-property-verification' ),
			'notify'     => '',
			'form_page'  => 0,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		$o['checks'] = wp_parse_args( is_array( $o['checks'] ) ? $o['checks'] : array(), self::defaults()['checks'] );
		return $o;
	}

	/** Verification types with labels and what they are about. */
	public static function types() {
		return array(
			'owner'     => array( __( 'Owner identity', 'wbw-property-verification' ), __( 'Confirm who you are as a property owner or landlord.', 'wbw-property-verification' ), 'user' ),
			'agent'     => array( __( 'Agent', 'wbw-property-verification' ), __( 'Confirm your identity and licence as a real estate agent.', 'wbw-property-verification' ), 'agent' ),
			'agency'    => array( __( 'Agency', 'wbw-property-verification' ), __( 'Confirm your company registration and office.', 'wbw-property-verification' ), 'agency' ),
			'documents' => array( __( 'Property documents', 'wbw-property-verification' ), __( 'Send ownership or permission documents for one of your properties.', 'wbw-property-verification' ), 'property' ),
			'listing'   => array( __( 'Listing details', 'wbw-property-verification' ), __( 'Ask us to check the address, photos and details of a listing.', 'wbw-property-verification' ), 'property' ),
		);
	}

	public static function enabled_types() {
		return array_intersect_key( self::types(), array_flip( (array) self::options()['types'] ) );
	}

	/** Checks a reviewer can tick for a type. */
	public static function checks( $type ) {
		$raw = (string) ( self::options()['checks'][ $type ] ?? '' );
		return array_values( array_filter( array_map( 'trim', explode( "\n", $raw ) ) ) );
	}

	public static function statuses() {
		return array(
			'pending'   => __( 'Waiting for review', 'wbw-property-verification' ),
			'more'      => __( 'More documents needed', 'wbw-property-verification' ),
			'approved'  => __( 'Approved', 'wbw-property-verification' ),
			'rejected'  => __( 'Not approved', 'wbw-property-verification' ),
			'expired'   => __( 'Expired', 'wbw-property-verification' ),
			'revoked'   => __( 'Withdrawn by our team', 'wbw-property-verification' ),
			'withdrawn' => __( 'Cancelled by you', 'wbw-property-verification' ),
		);
	}

	/* ------------------------------------------------------------ reading */

	public static function get( $id ) {
		$p = get_post( $id );
		if ( ! $p || self::CPT !== $p->post_type ) {
			return null;
		}
		$m = static function ( $k, $d = '' ) use ( $id ) {
			$v = get_post_meta( $id, '_wbwpv_' . $k, true );
			return '' === $v || null === $v ? $d : $v;
		};
		return array(
			'id'      => (int) $id,
			'user'    => (int) $p->post_author,
			'created' => strtotime( $p->post_date_gmt . ' UTC' ),
			'type'    => (string) $m( 'type' ),
			'subject' => (int) $m( 'subject', 0 ),
			'status'  => (string) $m( 'status', 'pending' ),
			'fields'  => (array) $m( 'fields', array() ),
			'docs'    => (array) $m( 'docs', array() ),
			'checks'  => (array) $m( 'checks', array() ),
			'expires' => (int) $m( 'expires', 0 ),
			'decided' => (int) $m( 'decided', 0 ),
			'message' => (string) $m( 'message' ),
			'history' => (array) $m( 'history', array() ),
		);
	}

	/** Name of what an application is about. */
	public static function subject_name( $a ) {
		$kind = self::types()[ $a['type'] ][2] ?? 'user';
		if ( 'user' === $kind ) {
			$u = get_userdata( $a['subject'] ? $a['subject'] : $a['user'] );
			return $u ? $u->display_name : '#' . $a['user'];
		}
		return $a['subject'] ? get_the_title( $a['subject'] ) : '—';
	}

	public static function subject_link( $a ) {
		$kind = self::types()[ $a['type'] ][2] ?? 'user';
		if ( 'user' === $kind ) {
			return get_edit_user_link( $a['subject'] ? $a['subject'] : $a['user'] );
		}
		return $a['subject'] ? get_edit_post_link( $a['subject'] ) : '';
	}

	/**
	 * Applications matching filters.
	 *
	 * @param array $f status, type, user, subject, number.
	 */
	public static function query( $f = array() ) {
		$mq = array();
		foreach ( array( 'status', 'type', 'subject' ) as $k ) {
			if ( isset( $f[ $k ] ) && '' !== $f[ $k ] && null !== $f[ $k ] ) {
				$mq[] = array( 'key' => '_wbwpv_' . $k, 'value' => $f[ $k ], 'compare' => is_array( $f[ $k ] ) ? 'IN' : '=' );
			}
		}
		$args = array(
			'post_type'      => self::CPT,
			'post_status'    => 'private',
			'posts_per_page' => isset( $f['number'] ) ? (int) $f['number'] : 100,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		);
		if ( $mq ) {
			$args['meta_query'] = $mq; // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		if ( ! empty( $f['user'] ) ) {
			$args['author'] = (int) $f['user'];
		}
		return get_posts( $args );
	}

	public static function count( $status ) {
		return count( self::query( array( 'status' => $status, 'number' => 999 ) ) );
	}

	/** The open application (pending or more) for the same type and subject, if any. */
	public static function open_for( $type, $subject, $user ) {
		$ids = self::query( array( 'type' => $type, 'subject' => $subject, 'user' => $user, 'status' => array( 'pending', 'more' ), 'number' => 1 ) );
		return $ids ? (int) $ids[0] : 0;
	}

	/* ------------------------------------------------------------ writing */

	public static function log( $id, $action, $note = '', $by = null ) {
		$h   = (array) get_post_meta( $id, '_wbwpv_history', true );
		$h[] = array(
			't'    => time(),
			'by'   => null === $by ? get_current_user_id() : (int) $by,
			'what' => $action,
			'note' => (string) $note,
		);
		update_post_meta( $id, '_wbwpv_history', $h );
	}

	/**
	 * Create an application.
	 *
	 * @return int|WP_Error
	 */
	public static function create( $user, $type, $subject, $fields ) {
		$types = self::types();
		$title = sprintf( '%s – %s', $types[ $type ][0], 'user' === $types[ $type ][2] ? ( get_userdata( $user ) ? get_userdata( $user )->display_name : '' ) : get_the_title( $subject ) );
		$id    = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'private',
				'post_author' => (int) $user,
				'post_title'  => wp_strip_all_tags( $title ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, '_wbwpv_type', $type );
		update_post_meta( $id, '_wbwpv_subject', (int) $subject );
		update_post_meta( $id, '_wbwpv_status', 'pending' );
		update_post_meta( $id, '_wbwpv_fields', $fields );
		update_post_meta( $id, '_wbwpv_docs', array() );
		self::log( $id, 'submitted', '', $user );
		do_action( 'wbwpv_submitted', $id );
		return $id;
	}

	public static function set_status( $id, $status ) {
		update_post_meta( $id, '_wbwpv_status', $status );
	}

	/**
	 * Reviewer decision.
	 *
	 * @param int    $id      Application.
	 * @param string $action  approve|reject|more|revoke.
	 * @param string $message Message to the applicant.
	 * @param array  $checks  Checks done (approve).
	 * @param int    $expires Expiry timestamp (approve, 0 = never).
	 */
	public static function decide( $id, $action, $message = '', $checks = array(), $expires = 0 ) {
		$a = self::get( $id );
		if ( ! $a ) {
			return false;
		}
		$map = array( 'approve' => 'approved', 'reject' => 'rejected', 'more' => 'more', 'revoke' => 'revoked' );
		if ( ! isset( $map[ $action ] ) ) {
			return false;
		}
		self::set_status( $id, $map[ $action ] );
		update_post_meta( $id, '_wbwpv_message', $message );
		if ( 'approve' === $action ) {
			$valid = array_values( array_intersect( (array) $checks, self::checks( $a['type'] ) ) );
			update_post_meta( $id, '_wbwpv_checks', $valid );
			update_post_meta( $id, '_wbwpv_expires', (int) $expires );
			update_post_meta( $id, '_wbwpv_decided', time() );
			// An approval replaces older approvals for the same subject.
			foreach ( self::query( array( 'type' => $a['type'], 'subject' => $a['subject'], 'status' => 'approved', 'number' => 50 ) ) as $old ) {
				if ( (int) $old !== (int) $id ) {
					self::set_status( $old, 'expired' );
					self::log( $old, 'replaced', '#' . $id );
				}
			}
			self::apply( self::get( $id ), true );
			self::log( $id, 'approved', implode( '; ', $valid ) . ( $message ? ' — ' . $message : '' ) );
		} else {
			if ( in_array( $action, array( 'reject', 'revoke' ), true ) ) {
				update_post_meta( $id, '_wbwpv_decided', time() );
			}
			if ( 'revoke' === $action ) {
				self::apply( $a, false );
			}
			self::log( $id, $map[ $action ], $message );
		}
		self::mail_applicant( $id, $map[ $action ] );
		do_action( 'wbwpv_decided', $id, $map[ $action ] );
		return true;
	}

	/** Who or what an application verifies: [kind, id]. */
	public static function target( $a ) {
		$kind = self::types()[ $a['type'] ][2] ?? 'user';
		return array( $kind, 'user' === $kind ? ( $a['subject'] ? $a['subject'] : $a['user'] ) : $a['subject'] );
	}

	/** Set or clear the verified flags that Property Manager and Agent Manager show as badges. */
	public static function apply( $a, $on ) {
		list( $kind, $tid ) = self::target( $a );
		if ( ! $tid ) {
			return;
		}
		$info = $on ? array( 'app' => $a['id'], 'type' => $a['type'], 'checks' => $a['checks'], 'date' => $a['decided'] ? $a['decided'] : time(), 'expires' => $a['expires'] ) : null;
		if ( 'user' === $kind ) {
			$all = (array) get_user_meta( $tid, '_wbwpv_verified', true );
			if ( $on ) {
				$all[ $a['type'] ] = $info;
			} else {
				unset( $all[ $a['type'] ] );
			}
			$all = array_filter( $all );
			if ( $all ) {
				update_user_meta( $tid, '_wbwpv_verified', $all );
			} else {
				delete_user_meta( $tid, '_wbwpv_verified' );
			}
			return;
		}
		$all = (array) get_post_meta( $tid, '_wbwpv_verified', true );
		if ( $on ) {
			$all[ $a['type'] ] = $info;
		} else {
			unset( $all[ $a['type'] ] );
		}
		$all = array_filter( $all );
		if ( $all ) {
			update_post_meta( $tid, '_wbwpv_verified', $all );
		} else {
			delete_post_meta( $tid, '_wbwpv_verified' );
		}
		if ( 'property' === $kind ) {
			update_post_meta( $tid, '_wbw_verified', $all ? 1 : '' );
		} else {
			update_post_meta( $tid, '_wbwag_verified', $all ? 1 : '' );
		}
	}

	/**
	 * What was verified for something.
	 *
	 * @param string $kind property|agent|agency|user.
	 * @param int    $id   ID.
	 * @return array|null { items: [ type => info ], checks: [], date, expires }
	 */
	public static function verified( $kind, $id ) {
		$all = 'user' === $kind ? get_user_meta( $id, '_wbwpv_verified', true ) : get_post_meta( $id, '_wbwpv_verified', true );
		if ( ! is_array( $all ) || ! $all ) {
			return null;
		}
		$checks  = array();
		$date    = 0;
		$expires = 0;
		foreach ( $all as $info ) {
			$checks  = array_merge( $checks, (array) $info['checks'] );
			$date    = max( $date, (int) $info['date'] );
			$expires = $info['expires'] ? ( $expires ? min( $expires, (int) $info['expires'] ) : (int) $info['expires'] ) : $expires;
		}
		return array(
			'items'   => $all,
			'checks'  => array_values( array_unique( $checks ) ),
			'date'    => $date,
			'expires' => $expires,
		);
	}

	/* ------------------------------------------------------------ daily */

	public static function daily() {
		$o   = self::options();
		$now = time();
		foreach ( self::query( array( 'status' => 'approved', 'number' => 500 ) ) as $id ) {
			$a = self::get( $id );
			if ( ! $a['expires'] ) {
				continue;
			}
			if ( $a['expires'] <= $now ) {
				self::set_status( $id, 'expired' );
				self::apply( $a, false );
				self::log( $id, 'expired', '', 0 );
				self::mail_applicant( $id, 'expired' );
			} elseif ( $o['remind'] > 0 && $a['expires'] - $now <= DAY_IN_SECONDS * (int) $o['remind'] && ! get_post_meta( $id, '_wbwpv_reminded', true ) ) {
				update_post_meta( $id, '_wbwpv_reminded', 1 );
				self::mail_applicant( $id, 'reminder' );
			}
		}
		// Remove documents some time after a final decision.
		$days = (int) $o['purge_days'];
		if ( $days > 0 ) {
			foreach ( self::query( array( 'status' => array( 'approved', 'rejected', 'expired', 'revoked', 'withdrawn' ), 'number' => 500 ) ) as $id ) {
				$a = self::get( $id );
				if ( $a['docs'] && $a['decided'] && $a['decided'] < $now - $days * DAY_IN_SECONDS ) {
					WBWPV_Files::delete_all( $id );
					self::log( $id, 'files_deleted', __( 'Documents deleted automatically after the decision.', 'wbw-property-verification' ), 0 );
				}
			}
		}
	}

	public static function on_delete( $post_id ) {
		if ( self::CPT !== get_post_type( $post_id ) ) {
			return;
		}
		$a = self::get( $post_id );
		if ( $a && 'approved' === $a['status'] ) {
			self::apply( $a, false );
		}
		WBWPV_Files::delete_all( $post_id );
	}

	/* ------------------------------------------------------------ email */

	public static function form_url() {
		$page = (int) self::options()['form_page'];
		if ( $page && 'publish' === get_post_status( $page ) ) {
			return get_permalink( $page );
		}
		return home_url( '/' );
	}

	public static function mail_applicant( $id, $what ) {
		$a = self::get( $id );
		$u = $a ? get_userdata( $a['user'] ) : null;
		if ( ! $u || ! $u->user_email ) {
			return;
		}
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$type  = self::types()[ $a['type'] ][0] ?? '';
		$what_ = self::subject_name( $a );
		$subj  = array(
			/* translators: 1: site, 2: type */
			'approved' => sprintf( __( '[%1$s] Your %2$s verification is approved', 'wbw-property-verification' ), $site, mb_strtolower( $type ) ),
			/* translators: 1: site, 2: type */
			'rejected' => sprintf( __( '[%1$s] Your %2$s verification was not approved', 'wbw-property-verification' ), $site, mb_strtolower( $type ) ),
			/* translators: 1: site, 2: type */
			'more'     => sprintf( __( '[%1$s] We need more documents for your %2$s verification', 'wbw-property-verification' ), $site, mb_strtolower( $type ) ),
			/* translators: 1: site, 2: type */
			'revoked'  => sprintf( __( '[%1$s] Your %2$s verification was withdrawn', 'wbw-property-verification' ), $site, mb_strtolower( $type ) ),
			/* translators: 1: site, 2: type */
			'expired'  => sprintf( __( '[%1$s] Your %2$s verification has expired', 'wbw-property-verification' ), $site, mb_strtolower( $type ) ),
			/* translators: 1: site, 2: type */
			'reminder' => sprintf( __( '[%1$s] Your %2$s verification ends soon', 'wbw-property-verification' ), $site, mb_strtolower( $type ) ),
		);
		if ( ! isset( $subj[ $what ] ) ) {
			return;
		}
		/* translators: %s: name */
		$body = sprintf( __( 'Hello %s,', 'wbw-property-verification' ), $u->display_name ) . "\n\n";
		/* translators: 1: type, 2: subject */
		$body .= sprintf( __( 'Verification: %1$s – %2$s', 'wbw-property-verification' ), $type, $what_ ) . "\n";
		/* translators: %s: status */
		$body .= sprintf( __( 'Status: %s', 'wbw-property-verification' ), self::statuses()[ 'reminder' === $what ? 'approved' : $what ] ?? $what ) . "\n";
		if ( 'approved' === $what ) {
			$body .= "\n" . __( 'What our team checked:', 'wbw-property-verification' ) . "\n- " . implode( "\n- ", $a['checks'] ) . "\n";
		}
		if ( $a['expires'] && in_array( $what, array( 'approved', 'reminder' ), true ) ) {
			/* translators: %s: date */
			$body .= sprintf( __( 'Valid until: %s', 'wbw-property-verification' ), date_i18n( get_option( 'date_format' ), $a['expires'] ) ) . "\n";
		}
		if ( $a['message'] && in_array( $what, array( 'approved', 'rejected', 'more', 'revoked' ), true ) ) {
			$body .= "\n" . __( 'Message from our team:', 'wbw-property-verification' ) . "\n" . $a['message'] . "\n";
		}
		if ( in_array( $what, array( 'more', 'expired', 'reminder', 'rejected' ), true ) ) {
			$body .= "\n" . __( 'You can send documents or apply again here:', 'wbw-property-verification' ) . "\n" . self::form_url() . "\n";
		}
		wp_mail( $u->user_email, $subj[ $what ], $body );
	}

	public static function mail_team( $id, $what ) {
		$a  = self::get( $id );
		$to = self::options()['notify'] ? self::options()['notify'] : get_option( 'admin_email' );
		if ( ! $a || ! is_email( $to ) ) {
			return;
		}
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$type = self::types()[ $a['type'] ][0] ?? '';
		/* translators: 1: site, 2: type, 3: subject */
		$subj = 'docs' === $what ? sprintf( __( '[%1$s] New documents for %2$s verification: %3$s', 'wbw-property-verification' ), $site, $type, self::subject_name( $a ) ) : sprintf( __( '[%1$s] New %2$s verification request: %3$s', 'wbw-property-verification' ), $site, $type, self::subject_name( $a ) );
		/* translators: %s: link */
		$body = sprintf( __( 'Review it here: %s', 'wbw-property-verification' ), WBWPV_Admin::review_url( $id ) ) . "\n\n" . __( 'Documents are not attached to this email for privacy. Open them in your dashboard.', 'wbw-property-verification' );
		wp_mail( $to, $subj, $body );
	}
}
