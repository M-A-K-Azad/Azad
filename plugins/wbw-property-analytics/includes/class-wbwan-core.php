<?php
/**
 * Event storage, the tracking endpoint, server-side events, retention and the owner statistics shortcode.
 *
 * Privacy: no cookies are set. A visitor is an anonymous code made from the IP address, browser and a secret
 * that changes every day, so the same person cannot be followed from one day to the next. IP addresses are
 * never stored.
 *
 * @package WBWAnalytics
 */

defined( 'ABSPATH' ) || exit;

class WBWAN_Core {

	const OPTION     = 'wbwan_settings';
	const DB_VERSION = '1';
	const CRON       = 'wbwan_daily';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'front_assets' ) );
		add_action( self::CRON, array( __CLASS__, 'prune' ) );
		add_action( 'wbwiq_created', array( __CLASS__, 'on_inquiry' ), 10, 2 );
		add_action( 'wbwbk_booked', array( __CLASS__, 'on_booking' ), 10, 2 );
		add_action( 'admin_init', array( __CLASS__, 'privacy_text' ) );
		add_shortcode( 'wbw_property_stats', array( __CLASS__, 'shortcode' ) );
		add_filter( 'wbwua_tabs', array( __CLASS__, 'ua_tab' ), 40, 2 );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	/* ------------------------------------------------------------ setup */

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wbwan_events';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::table();
		dbDelta(
			"CREATE TABLE {$t} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				day date NOT NULL,
				created datetime NOT NULL,
				event varchar(20) NOT NULL,
				property_id bigint(20) unsigned NOT NULL DEFAULT 0,
				agent_id bigint(20) unsigned NOT NULL DEFAULT 0,
				visitor char(16) NOT NULL DEFAULT '',
				source varchar(20) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY day_event (day,event),
				KEY property_day (property_id,day),
				KEY agent_day (agent_id,day),
				KEY dedupe (visitor,event,property_id)
			) " . $wpdb->get_charset_collate() . ';'
		);
		update_option( 'wbwan_db', self::DB_VERSION, false );
		if ( ! get_option( 'wbwan_salt_base' ) ) {
			update_option( 'wbwan_salt_base', wp_generate_password( 32, true, true ), false );
		}
	}

	public static function maybe_upgrade() {
		if ( self::DB_VERSION !== get_option( 'wbwan_db' ) ) {
			self::install();
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON );
	}

	public static function defaults() {
		return array(
			'enabled'   => 1,
			'events'    => array_keys( self::events() ),
			'consent'   => 'none',
			'cookie'    => '',
			'cookie_v'  => '',
			'dnt'       => 1,
			'skip_roles' => array( 'administrator', 'editor' ),
			'dedupe'    => 30,
			'retention' => 395,
			'owner_tab' => 1,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		$o['events']     = array_values( array_intersect( (array) $o['events'], array_keys( self::events() ) ) );
		$o['skip_roles'] = (array) $o['skip_roles'];
		return $o;
	}

	/** Every event, with its label. */
	public static function events() {
		return array(
			'view'        => __( 'Property views', 'wbw-property-analytics' ),
			'impression'  => __( 'Listing impressions', 'wbw-property-analytics' ),
			'favorite'    => __( 'Favourite clicks', 'wbw-property-analytics' ),
			'compare'     => __( 'Compare clicks', 'wbw-property-analytics' ),
			'phone'       => __( 'Phone clicks', 'wbw-property-analytics' ),
			'whatsapp'    => __( 'WhatsApp clicks', 'wbw-property-analytics' ),
			'email'       => __( 'Email clicks', 'wbw-property-analytics' ),
			'inquiry'     => __( 'Inquiries', 'wbw-property-analytics' ),
			'appointment' => __( 'Viewing requests', 'wbw-property-analytics' ),
		);
	}

	/** Events counted at most once per visitor and property within the "same visit" window. */
	private static function deduped() {
		return array( 'view', 'impression', 'favorite', 'compare', 'phone', 'whatsapp', 'email' );
	}

	/* ------------------------------------------------------------ visitor */

	/** Today's secret: changes daily, so codes from different days cannot be joined. */
	private static function salt() {
		$day  = gmdate( 'Y-m-d' );
		$salt = get_option( 'wbwan_salt' );
		if ( ! is_array( $salt ) || ( $salt['day'] ?? '' ) !== $day ) {
			$salt = array(
				'day'  => $day,
				'salt' => wp_generate_password( 32, true, true ),
			);
			update_option( 'wbwan_salt', $salt, false );
		}
		return $salt['salt'];
	}

	public static function visitor() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return substr( hash_hmac( 'sha256', $ip . '|' . $ua, self::salt() . get_option( 'wbwan_salt_base', '' ) ), 0, 16 );
	}

	public static function is_bot() {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';
		if ( '' === $ua ) {
			return true;
		}
		return (bool) preg_match( '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp\/|headless|lighthouse|pingdom|monitor|curl|wget|python|java\//', $ua );
	}

	/** Should this request be counted at all? */
	public static function counting() {
		$o = self::options();
		if ( ! $o['enabled'] || self::is_bot() ) {
			return false;
		}
		if ( $o['dnt'] && ( ( isset( $_SERVER['HTTP_DNT'] ) && '1' === $_SERVER['HTTP_DNT'] ) || ( isset( $_SERVER['HTTP_SEC_GPC'] ) && '1' === $_SERVER['HTTP_SEC_GPC'] ) ) ) {
			return false;
		}
		if ( is_user_logged_in() && $o['skip_roles'] ) {
			$user = wp_get_current_user();
			if ( array_intersect( (array) $user->roles, $o['skip_roles'] ) ) {
				return false;
			}
		}
		if ( 'cookie' === $o['consent'] && $o['cookie'] ) {
			$c = isset( $_COOKIE[ $o['cookie'] ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ $o['cookie'] ] ) ) : '';
			if ( '' === $c || ( '' !== $o['cookie_v'] && false === stripos( $c, $o['cookie_v'] ) ) ) {
				return false;
			}
		}
		return true;
	}

	/* ------------------------------------------------------------ storing */

	/**
	 * Store one event. Returns true when it was counted.
	 *
	 * @param string $event       Event key.
	 * @param int    $property_id Property ID.
	 * @param string $source      Optional detail (e.g. contact-buttons).
	 * @param bool   $check       Apply the counting rules (false for server-side leads).
	 */
	public static function record( $event, $property_id = 0, $source = '', $check = true ) {
		global $wpdb;
		$o = self::options();
		if ( ! isset( self::events()[ $event ] ) || ! in_array( $event, $o['events'], true ) ) {
			return false;
		}
		if ( $check && ! self::counting() ) {
			return false;
		}
		$pid = absint( $property_id );
		if ( $pid && 'wbw_property' !== get_post_type( $pid ) ) {
			return false;
		}
		$visitor = self::visitor();
		$now     = current_time( 'mysql' );
		if ( in_array( $event, self::deduped(), true ) && $o['dedupe'] > 0 ) {
			$since = gmdate( 'Y-m-d H:i:s', strtotime( $now ) - 60 * (int) $o['dedupe'] );
			$dupe  = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE visitor = %s AND event = %s AND property_id = %d AND created >= %s LIMIT 1', $visitor, $event, $pid, $since ) ); // phpcs:ignore WordPress.DB
			if ( $dupe ) {
				return false;
			}
		}
		$agent = $pid ? absint( get_post_meta( $pid, '_wbw_agent_id', true ) ) : 0;
		$ok    = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::table(),
			array(
				'day'         => substr( $now, 0, 10 ),
				'created'     => $now,
				'event'       => $event,
				'property_id' => $pid,
				'agent_id'    => $agent,
				'visitor'     => $visitor,
				'source'      => substr( sanitize_key( $source ), 0, 20 ),
			),
			array( '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);
		if ( $ok ) {
			do_action( 'wbwan_recorded', $event, $pid );
		}
		return (bool) $ok;
	}

	/* ------------------------------------------------------------ endpoint */

	public static function routes() {
		register_rest_route(
			'wbwan/v1',
			'/hit',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'hit' ),
			)
		);
	}

	public static function hit( WP_REST_Request $req ) {
		$body = $req->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = json_decode( (string) $req->get_body(), true );
		}
		$list = isset( $body['e'] ) && is_array( $body['e'] ) ? array_slice( $body['e'], 0, 40 ) : array();
		if ( ! $list || ! self::counting() ) {
			return new WP_REST_Response( array( 'ok' => 0 ), 200 );
		}
		// Simple flood guard: at most 400 events per visitor code per hour.
		$key  = 'wbwan_rl_' . self::visitor();
		$seen = (int) get_transient( $key );
		if ( $seen > 400 ) {
			return new WP_REST_Response( array( 'ok' => 0 ), 429 );
		}
		set_transient( $key, $seen + count( $list ), HOUR_IN_SECONDS );
		$n      = 0;
		$client = array( 'view', 'impression', 'favorite', 'compare', 'phone', 'whatsapp', 'email' );
		foreach ( $list as $ev ) {
			$t = isset( $ev['t'] ) ? sanitize_key( $ev['t'] ) : '';
			if ( ! in_array( $t, $client, true ) ) {
				continue;
			}
			$n += self::record( $t, isset( $ev['p'] ) ? absint( $ev['p'] ) : 0, isset( $ev['s'] ) ? (string) $ev['s'] : '', false ) ? 1 : 0;
		}
		return new WP_REST_Response( array( 'ok' => $n ), 200 );
	}

	public static function front_assets() {
		$o = self::options();
		if ( ! $o['enabled'] || is_admin() ) {
			return;
		}
		// REST calls from a beacon carry no nonce, so logged-in roles are filtered here, on the page itself.
		if ( is_user_logged_in() && $o['skip_roles'] && array_intersect( (array) wp_get_current_user()->roles, $o['skip_roles'] ) ) {
			return;
		}
		wp_enqueue_script( 'wbwan', WBWAN_URL . 'assets/track.js', array(), WBWAN_VERSION, true );
		wp_localize_script(
			'wbwan',
			'wbwanCfg',
			array(
				'url'     => esc_url_raw( rest_url( 'wbwan/v1/hit' ) ),
				'pid'     => is_singular( 'wbw_property' ) ? (int) get_queried_object_id() : 0,
				'events'  => $o['events'],
				'consent' => $o['consent'],
				'cookie'  => $o['cookie'],
				'cookieV' => $o['cookie_v'],
				'dnt'     => (int) $o['dnt'],
			)
		);
	}

	/* ------------------------------------------------------------ server events */

	public static function on_inquiry( $id, $inq = array() ) {
		$pid = is_array( $inq ) && isset( $inq['property_id'] ) ? (int) $inq['property_id'] : (int) get_post_meta( $id, '_wbwiq_property_id', true );
		$src = is_array( $inq ) && isset( $inq['source'] ) ? (string) $inq['source'] : '';
		if ( 'booking' === $src ) {
			return; // Counted as a viewing request.
		}
		self::record( 'inquiry', $pid, $src, false );
	}

	public static function on_booking( $id, $b = array() ) {
		$pid = is_array( $b ) && isset( $b['property_id'] ) ? (int) $b['property_id'] : (int) get_post_meta( $id, '_wbwbk_property_id', true );
		self::record( 'appointment', $pid, 'booking', false );
	}

	/* ------------------------------------------------------------ retention */

	public static function prune() {
		global $wpdb;
		$days = (int) self::options()['retention'];
		if ( $days < 30 ) {
			return;
		}
		$before = gmdate( 'Y-m-d', strtotime( current_time( 'mysql' ) ) - $days * DAY_IN_SECONDS );
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table() . ' WHERE day < %s LIMIT 50000', $before ) ); // phpcs:ignore WordPress.DB
	}

	public static function privacy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			'WBW Property Analytics',
			wp_kses_post( wpautop( __( 'We count how often our property pages are viewed and how often visitors use buttons such as call, WhatsApp, favourite and compare. No cookies are used for this. Each visitor is given an anonymous code made from the IP address and browser together with a secret that changes every day; the IP address itself is not stored, and the code cannot be used to recognise you on another day. The counts are kept for a limited time and then deleted.', 'wbw-property-analytics' ) ) )
		);
	}

	/* ------------------------------------------------------------ owners */

	/** Property IDs a user may see statistics for (their own listings, or their agent profile's). */
	public static function owned( $user_id ) {
		$ids = get_posts(
			array(
				'post_type'      => 'wbw_property',
				'post_status'    => array( 'publish', 'pending', 'draft', 'private' ),
				'author'         => (int) $user_id,
				'posts_per_page' => 300,
				'fields'         => 'ids',
			)
		);
		if ( class_exists( 'WBWAG_Core' ) && method_exists( 'WBWAG_Core', 'agent_for_user' ) ) {
			$agent = (int) WBWAG_Core::agent_for_user( $user_id );
			if ( $agent ) {
				$ids = array_merge(
					$ids,
					get_posts(
						array(
							'post_type'      => 'wbw_property',
							'post_status'    => 'publish',
							'posts_per_page' => 300,
							'fields'         => 'ids',
							'meta_key'       => '_wbw_agent_id', // phpcs:ignore WordPress.DB.SlowDBQuery
							'meta_value'     => $agent, // phpcs:ignore WordPress.DB.SlowDBQuery
						)
					)
				);
			}
		}
		return array_values( array_unique( array_map( 'intval', $ids ) ) );
	}

	public static function shortcode( $atts = array() ) {
		$atts = shortcode_atts( array( 'days' => 30 ), $atts, 'wbw_property_stats' );
		if ( ! is_user_logged_in() ) {
			return '<p class="wbwan-note">' . esc_html__( 'Please log in to see the statistics of your properties.', 'wbw-property-analytics' ) . '</p>';
		}
		$ids = self::owned( get_current_user_id() );
		wp_enqueue_style( 'wbwan-front', WBWAN_URL . 'assets/front.css', array(), WBWAN_VERSION );
		if ( ! $ids ) {
			return '<div class="wbwan-own"><p>' . esc_html__( 'You have no properties yet. Their views and leads will show here.', 'wbw-property-analytics' ) . '</p></div>';
		}
		$days = max( 7, min( 365, (int) $atts['days'] ) );
		$to   = current_time( 'Y-m-d' );
		$from = gmdate( 'Y-m-d', strtotime( $to ) - ( $days - 1 ) * DAY_IN_SECONDS );
		$tot  = WBWAN_Report::totals( $from, $to, array( 'ids' => $ids ) );
		$rows = WBWAN_Report::top( $from, $to, array( 'ids' => $ids ), 50 );
		/* translators: %d: number of days */
		$h  = '<div class="wbwan-own"><h3>' . esc_html( sprintf( __( 'Your properties – last %d days', 'wbw-property-analytics' ), $days ) ) . '</h3><div class="wbwan-tiles">';
		$tl = array(
			'view'     => __( 'Views', 'wbw-property-analytics' ),
			'visitors' => __( 'Visitors', 'wbw-property-analytics' ),
			'contacts' => __( 'Calls and WhatsApp', 'wbw-property-analytics' ),
			'inquiry'  => __( 'Inquiries', 'wbw-property-analytics' ),
			'favorite' => __( 'Saved', 'wbw-property-analytics' ),
		);
		foreach ( $tl as $k => $label ) {
			$h .= '<div><strong>' . esc_html( number_format_i18n( (int) ( $tot[ $k ] ?? 0 ) ) ) . '</strong><span>' . esc_html( $label ) . '</span></div>';
		}
		$h .= '</div><div class="wbwan-scroll"><table class="wbwan-t"><thead><tr><th>' . esc_html__( 'Property', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Views', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Visitors', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Calls / WhatsApp', 'wbw-property-analytics' ) . '</th><th>' . esc_html__( 'Inquiries', 'wbw-property-analytics' ) . '</th></tr></thead><tbody>';
		$shown = 0;
		foreach ( $rows as $r ) {
			$h .= '<tr><td><a href="' . esc_url( get_permalink( $r['property_id'] ) ) . '">' . esc_html( get_the_title( $r['property_id'] ) ) . '</a></td><td>' . (int) $r['view'] . '</td><td>' . (int) $r['visitors'] . '</td><td>' . (int) ( $r['phone'] + $r['whatsapp'] ) . '</td><td>' . (int) $r['inquiry'] . '</td></tr>';
			++$shown;
		}
		if ( ! $shown ) {
			$h .= '<tr><td colspan="5">' . esc_html__( 'No visits yet in this period.', 'wbw-property-analytics' ) . '</td></tr>';
		}
		return $h . '</tbody></table></div></div>';
	}

	public static function ua_tab( $tabs, $user = null ) {
		if ( ! self::options()['owner_tab'] || ! $user || ! self::owned( $user->ID ) ) {
			return $tabs;
		}
		$tabs['stats'] = array(
			__( 'Statistics', 'wbw-property-analytics' ),
			'building',
			static function () {
				return self::shortcode( array() );
			},
			null,
		);
		return $tabs;
	}
}
