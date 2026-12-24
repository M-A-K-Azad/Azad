<?php
/**
 * Plan limits: listings, photos, listing duration, instant publishing,
 * verified badge and agents per agency – applied through WBW Property
 * Submission, WBW Property Manager and WBW Agent and Agency Manager.
 *
 * @package WBWMembership
 */

defined( 'ABSPATH' ) || exit;

class WBWMEM_Limits {

	const CPT = 'wbw_property';

	public static function init() {
		add_filter( 'wbwsub_submit_check', array( __CLASS__, 'submit_check' ), 10, 3 );
		add_filter( 'wbwsub_options', array( __CLASS__, 'submission_options' ), 10, 2 );
		add_action( 'wbwsub_submitted', array( __CLASS__, 'submitted' ), 10, 3 );
		add_action( 'added_post_meta', array( __CLASS__, 'agent_linked' ), 10, 4 );
		add_action( 'updated_post_meta', array( __CLASS__, 'agent_linked' ), 10, 4 );
		add_action( 'admin_notices', array( __CLASS__, 'agent_notice' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'post_state' ), 10, 2 );
	}

	/** Admins and editors are never limited. */
	public static function exempt( $user_id ) {
		return ! $user_id || user_can( $user_id, 'edit_others_posts' );
	}

	/** Listings that count against the plan: live, waiting for review or scheduled. */
	public static function live_ids( $user_id ) {
		return get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => array( 'publish', 'pending', 'future' ),
				'author'         => (int) $user_id,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
	}

	public static function paused_ids( $user_id ) {
		return get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'draft',
				'author'         => (int) $user_id,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_key'       => '_wbwmem_paused', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}

	/** Usage for the member dashboard. */
	public static function usage( $user_id ) {
		$p = WBWMEM_Subs::plan_of( $user_id );
		return array(
			'listings'      => count( self::live_ids( $user_id ) ),
			'listings_max'  => $p ? (int) $p['listings'] : 0,
			'paused'        => count( self::paused_ids( $user_id ) ),
			'featured_left' => WBWMEM_Subs::featured_left( $user_id ),
			'featured_max'  => $p ? (int) $p['featured'] : 0,
			'agents'        => self::agent_count( $user_id ),
			'agents_max'    => $p ? (int) $p['agents'] : 0,
		);
	}

	/* ------------------------------------------------------------ submission */

	public static function submit_check( $stop, $user, $edit ) {
		if ( '' !== $stop || $edit || self::exempt( $user ) ) {
			return $stop;
		}
		$p = WBWMEM_Subs::plan_of( $user );
		if ( ! $p ) {
			return __( 'Please choose a membership plan before adding a property.', 'wbw-membership' );
		}
		$max = (int) $p['listings'];
		if ( $max && count( self::live_ids( $user ) ) >= $max ) {
			/* translators: 1: plan, 2: number */
			return sprintf( _n( 'Your %1$s plan allows %2$d property listing. Upgrade your plan to add more:', 'Your %1$s plan allows %2$d property listings. Upgrade your plan to add more:', $max, 'wbw-membership' ), $p['name'], $max ) . ' ' . WBWMEM_Plans::page_url();
		}
		return $stop;
	}

	public static function submission_options( $o, $user ) {
		// Never change what the Submission settings screen shows and saves.
		if ( self::exempt( $user ) || ( is_admin() && ! wp_doing_ajax() && ! ( isset( $_POST['action'] ) && 0 === strpos( sanitize_key( $_POST['action'] ), 'wbwsub' ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return $o;
		}
		$p = WBWMEM_Subs::plan_of( $user );
		if ( ! $p ) {
			return $o;
		}
		if ( (int) $p['photos'] > 0 ) {
			$o['max_photos'] = min( 40, (int) $p['photos'] );
		}
		if ( $p['instant'] ) {
			$o['moderation'] = 0;
		}
		return $o;
	}

	public static function submitted( $id, $edit, $status ) {
		$user = (int) get_post_field( 'post_author', $id );
		if ( $edit || self::exempt( $user ) ) {
			return;
		}
		$p = WBWMEM_Subs::plan_of( $user );
		if ( ! $p ) {
			return;
		}
		self::apply_duration( $id, (int) $p['duration'] );
		self::apply_verified( $id, (bool) $p['verified'] );
	}

	private static function apply_duration( $id, $days ) {
		if ( $days > 0 ) {
			update_post_meta( $id, '_wbw_expires', gmdate( 'Y-m-d', time() + $days * DAY_IN_SECONDS ) );
		} else {
			delete_post_meta( $id, '_wbw_expires' );
		}
		update_post_meta( $id, '_wbw_expiry_set', 1 );
	}

	private static function apply_verified( $id, $on ) {
		if ( $on ) {
			if ( '1' !== (string) get_post_meta( $id, '_wbw_verified', true ) ) {
				update_post_meta( $id, '_wbw_verified', '1' );
				update_post_meta( $id, '_wbwmem_verified', '1' );
			}
		} elseif ( get_post_meta( $id, '_wbwmem_verified', true ) ) {
			// Only remove a badge this plugin gave – never one the site owner set by hand.
			delete_post_meta( $id, '_wbw_verified' );
			delete_post_meta( $id, '_wbwmem_verified' );
		}
	}

	/**
	 * Make the member's listings match the plan they are on now: pause the
	 * newest listings above the limit, bring paused ones back when there is
	 * room again, and give or take the verified badge.
	 */
	public static function enforce( $user_id ) {
		if ( self::exempt( $user_id ) ) {
			return;
		}
		$p = WBWMEM_Subs::plan_of( $user_id );
		if ( ! $p ) {
			return;
		}
		$max  = (int) $p['listings'];
		$live = self::live_ids( $user_id );
		if ( WBWMEM_Plans::settings()['pause_extra'] ) {
			if ( $max && count( $live ) > $max ) {
				// Keep the oldest $max live, pause the rest.
				foreach ( array_slice( $live, 0, count( $live ) - $max ) as $id ) {
					update_post_meta( $id, '_wbwmem_paused', '1' );
					update_post_meta( $id, '_wbwmem_paused_from', get_post_status( $id ) );
					wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
				}
				$live = array_slice( $live, count( $live ) - $max );
			} else {
				$room = $max ? $max - count( $live ) : PHP_INT_MAX;
				foreach ( self::paused_ids( $user_id ) as $id ) {
					if ( $room < 1 ) {
						break;
					}
					$to = get_post_meta( $id, '_wbwmem_paused_from', true );
					delete_post_meta( $id, '_wbwmem_paused' );
					delete_post_meta( $id, '_wbwmem_paused_from' );
					$exp = (string) get_post_meta( $id, '_wbw_expires', true );
					if ( $exp && $exp < current_time( 'Y-m-d' ) ) {
						self::apply_duration( $id, (int) $p['duration'] );
					}
					wp_update_post( array( 'ID' => $id, 'post_status' => in_array( $to, array( 'publish', 'pending' ), true ) ? $to : 'pending' ) );
					$live[] = $id;
					--$room;
				}
			}
		}
		foreach ( $live as $id ) {
			self::apply_verified( $id, (bool) $p['verified'] );
		}
	}

	public static function post_state( $states, $post ) {
		if ( self::CPT === $post->post_type && 'draft' === $post->post_status && get_post_meta( $post->ID, '_wbwmem_paused', true ) ) {
			$states['wbwmem'] = __( 'Paused – over plan limit', 'wbw-membership' );
		}
		return $states;
	}

	/* ------------------------------------------------------------ agents */

	/** The agencies a user owns (agency posts they wrote). */
	public static function agencies_of( $user_id ) {
		if ( ! post_type_exists( 'wbw_agency' ) ) {
			return array();
		}
		return get_posts(
			array(
				'post_type'      => 'wbw_agency',
				'post_status'    => array( 'publish', 'pending', 'draft' ),
				'author'         => (int) $user_id,
				'posts_per_page' => 20,
				'fields'         => 'ids',
			)
		);
	}

	public static function agent_count( $user_id ) {
		$n = 0;
		foreach ( self::agencies_of( $user_id ) as $a ) {
			$n += class_exists( 'WBWAG_Core' ) ? count( WBWAG_Core::agency_agents( $a ) ) : 0;
		}
		return $n;
	}

	/** An agent was linked to an agency: check the agency owner's plan. */
	public static function agent_linked( $meta_id, $post_id, $key, $value ) {
		static $busy = false;
		if ( '_wbwag_agency' !== $key || $busy || ! (int) $value || current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		$owner = (int) get_post_field( 'post_author', (int) $value );
		if ( self::exempt( $owner ) ) {
			return;
		}
		$p   = WBWMEM_Subs::plan_of( $owner );
		$max = $p ? (int) $p['agents'] : 0;
		if ( $p && $max && self::agent_count( $owner ) > $max ) {
			$busy = true;
			delete_post_meta( $post_id, '_wbwag_agency' );
			$busy = false;
			set_transient( 'wbwmem_agent_full_' . get_current_user_id(), $max, 120 );
		}
	}

	public static function agent_notice() {
		$max = get_transient( 'wbwmem_agent_full_' . get_current_user_id() );
		if ( false === $max ) {
			return;
		}
		delete_transient( 'wbwmem_agent_full_' . get_current_user_id() );
		/* translators: %d: number */
		echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( __( 'The agent was not added to the agency: its membership plan allows %d agents. Upgrade the plan to add more.', 'wbw-membership' ), (int) $max ) ) . ' <a href="' . esc_url( WBWMEM_Plans::page_url() ) . '">' . esc_html__( 'See plans', 'wbw-membership' ) . '</a></p></div>';
	}
}
