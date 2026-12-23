<?php
/**
 * Settings, saving a search, the hourly check that sends the emails, and
 * the price-drop and "sold / rented" watchers for saved properties.
 *
 * @package WBWPropertyAlerts
 */

defined( 'ABSPATH' ) || exit;

class WBWAL_Core {

	const OPTION = 'wbwal_settings';
	const QUEUE  = 'wbwal_queue';
	const HOOK   = 'wbwal_tick';
	const KEYS   = array( 'keyword', 'purpose', 'type', 'location', 'status', 'min_price', 'max_price', 'beds', 'baths', 'min_size', 'max_size', 'furnishing', 'amenities', 'parking', 'verified' );

	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'tick' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'status_change' ), 10, 3 );
		add_filter( 'update_post_metadata', array( __CLASS__, 'watch_price' ), 10, 4 );
		add_action( 'set_object_terms', array( __CLASS__, 'watch_terms' ), 10, 6 );
		add_action( 'wp_ajax_wbwal_save', array( __CLASS__, 'ajax_save' ) );
		add_action( 'wp_ajax_nopriv_wbwal_save', array( __CLASS__, 'ajax_save' ) );
		add_action( 'template_redirect', array( __CLASS__, 'link_actions' ) );
		add_action( 'admin_post_wbwal_manage', array( __CLASS__, 'manage' ) );
		add_action( 'admin_post_nopriv_wbwal_manage', array( __CLASS__, 'manage' ) );
		add_filter( 'wbwua_tabs', array( __CLASS__, 'ua_tab' ), 10, 2 );
	}

	/* ------------------------------------------------------------ settings */

	public static function defaults() {
		return array(
			'manage_page'   => 0,
			'button'        => __( 'Save this search', 'wbw-property-alerts' ),
			'auto_button'   => 1,
			'frequencies'   => array( 'instant', 'daily', 'weekly' ),
			'default_freq'  => 'daily',
			'send_hour'     => 8,
			'weekly_day'    => 1,
			'guests'        => 1,
			'max_per_user'  => 10,
			'max_cards'     => 8,
			'fav_alerts'    => 1,
			'drop_min'      => 1,
			'closed_alerts' => 1,
			'subject'       => __( '{count} new homes for "{search}"', 'wbw-property-alerts' ),
			'intro'         => __( 'Good news! These homes match your saved search:', 'wbw-property-alerts' ),
			'accent'        => '#0e7c66',
			'from_name'     => '',
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $o ) ? $o : array() );
	}

	public static function frequencies() {
		return array(
			'instant' => __( 'Right away', 'wbw-property-alerts' ),
			'daily'   => __( 'Once a day', 'wbw-property-alerts' ),
			'weekly'  => __( 'Once a week', 'wbw-property-alerts' ),
		);
	}

	public static function allowed_freqs() {
		$f = array_values( array_intersect( array_keys( self::frequencies() ), (array) self::options()['frequencies'] ) );
		return $f ? $f : array( 'daily' );
	}

	/* ------------------------------------------------------------ filters */

	/** Clean search filters from a query string or array. */
	public static function clean_filters( $src ) {
		if ( is_string( $src ) ) {
			$arr = array();
			wp_parse_str( ltrim( $src, '?' ), $arr );
			$src = $arr;
		}
		$src = array_intersect_key( (array) $src, array_flip( self::KEYS ) );
		if ( class_exists( 'WBWPS_Search' ) ) {
			$f = WBWPS_Search::filters( $src );
		} else {
			$f = array();
			foreach ( $src as $k => $v ) {
				if ( 'amenities' === $k ) {
					$v = array_filter( array_map( 'sanitize_title', is_array( $v ) ? $v : explode( ',', (string) $v ) ) );
				} elseif ( in_array( $k, array( 'min_price', 'max_price', 'beds', 'baths', 'min_size', 'max_size' ), true ) ) {
					$v = is_numeric( $v ) ? 0 + $v : '';
				} elseif ( 'keyword' === $k ) {
					$v = sanitize_text_field( wp_unslash( (string) $v ) );
				} else {
					$v = sanitize_title( wp_unslash( (string) $v ) );
				}
				if ( '' !== $v && array() !== $v ) {
					$f[ $k ] = $v;
				}
			}
		}
		unset( $f['pg'], $f['sort'] );
		ksort( $f );
		return $f;
	}

	/** "Apartment · Gulshan · 3+ beds · Up to ৳ 2Cr" */
	public static function describe( $f ) {
		$parts = array();
		$cur   = function_exists( 'wbw_pm_options' ) ? wbw_pm_options()['currency'] : '';
		$num   = static function ( $n ) {
			return class_exists( 'WBWPS_Search' ) ? WBWPS_Search::short_number( $n ) : number_format_i18n( $n );
		};
		foreach ( array( 'purpose', 'type', 'location', 'status' ) as $tax ) {
			if ( ! empty( $f[ $tax ] ) ) {
				$t       = get_term_by( 'slug', $f[ $tax ], 'wbw_property_' . $tax );
				$parts[] = $t ? $t->name : $f[ $tax ];
			}
		}
		if ( ! empty( $f['keyword'] ) ) {
			$parts[] = '“' . $f['keyword'] . '”';
		}
		if ( ! empty( $f['beds'] ) ) {
			/* translators: %d: bedrooms */
			$parts[] = sprintf( __( '%d+ beds', 'wbw-property-alerts' ), $f['beds'] );
		}
		if ( ! empty( $f['baths'] ) ) {
			/* translators: %d: bathrooms */
			$parts[] = sprintf( __( '%d+ baths', 'wbw-property-alerts' ), $f['baths'] );
		}
		if ( ! empty( $f['min_price'] ) && ! empty( $f['max_price'] ) ) {
			$parts[] = trim( $cur . ' ' . $num( $f['min_price'] ) . '–' . $num( $f['max_price'] ) );
		} elseif ( ! empty( $f['min_price'] ) ) {
			/* translators: %s: price */
			$parts[] = sprintf( __( 'From %s', 'wbw-property-alerts' ), trim( $cur . ' ' . $num( $f['min_price'] ) ) );
		} elseif ( ! empty( $f['max_price'] ) ) {
			/* translators: %s: price */
			$parts[] = sprintf( __( 'Up to %s', 'wbw-property-alerts' ), trim( $cur . ' ' . $num( $f['max_price'] ) ) );
		}
		if ( ! empty( $f['min_size'] ) ) {
			/* translators: %s: size */
			$parts[] = sprintf( __( 'Min %s', 'wbw-property-alerts' ), number_format_i18n( $f['min_size'] ) );
		}
		if ( ! empty( $f['max_size'] ) ) {
			/* translators: %s: size */
			$parts[] = sprintf( __( 'Max %s', 'wbw-property-alerts' ), number_format_i18n( $f['max_size'] ) );
		}
		if ( ! empty( $f['furnishing'] ) && class_exists( 'WBWPM_Data' ) ) {
			$parts[] = WBWPM_Data::furnishing()[ $f['furnishing'] ] ?? $f['furnishing'];
		}
		foreach ( (array) ( $f['amenities'] ?? array() ) as $slug ) {
			$t       = get_term_by( 'slug', $slug, 'wbw_property_amenity' );
			$parts[] = $t ? $t->name : $slug;
		}
		if ( ! empty( $f['parking'] ) ) {
			$parts[] = __( 'Parking', 'wbw-property-alerts' );
		}
		if ( ! empty( $f['verified'] ) ) {
			$parts[] = __( 'Verified', 'wbw-property-alerts' );
		}
		return $parts ? implode( ' · ', $parts ) : __( 'All new properties', 'wbw-property-alerts' );
	}

	/** Link to the search results for a saved search. */
	public static function search_url( $s ) {
		$base = $s['page_url'] ? $s['page_url'] : '';
		if ( ! $base && class_exists( 'WBWPS_Search' ) && (int) WBWPS_Search::options()['results_page'] ) {
			$base = get_permalink( (int) WBWPS_Search::options()['results_page'] );
		}
		if ( ! $base ) {
			$base = get_post_type_archive_link( 'wbw_property' );
		}
		$q = array();
		foreach ( $s['filters'] as $k => $v ) {
			$q[ $k ] = is_array( $v ) ? implode( ',', $v ) : $v;
		}
		return add_query_arg( array_map( 'rawurlencode', $q ), $base ? $base : home_url( '/' ) );
	}

	/** New published properties matching a search since a time (GMT). */
	public static function matches( $filters, $since_gmt, $limit = 50 ) {
		if ( ! function_exists( 'wbw_pm_build_query' ) ) {
			return array( array(), 0 );
		}
		$args                  = wbw_pm_build_query( array_merge( $filters, array( 'per_page' => $limit, 'orderby' => 'newest' ) ) );
		$args['fields']        = 'ids';
		$args['no_found_rows'] = false;
		$args['date_query']    = array(
			array(
				'column'    => 'post_date_gmt',
				'after'     => $since_gmt,
				'inclusive' => false,
			),
		);
		$q = new WP_Query( $args );
		return array( array_map( 'intval', $q->posts ), (int) $q->found_posts );
	}

	/* ------------------------------------------------------------ schedule */

	public static function schedule() {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + 300, 'hourly', self::HOOK );
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/** Run soon (a new home was published, or a price changed). */
	public static function soon() {
		if ( ! wp_next_scheduled( self::HOOK, array( 'soon' ) ) ) {
			wp_schedule_single_event( time() + 120, self::HOOK, array( 'soon' ) );
		}
	}

	/** Every hour: instant alerts, then daily and weekly ones at the chosen hour, then saved-property changes. */
	public static function tick() {
		$o = self::options();
		self::run( 'instant' );
		$hour  = (int) wp_date( 'G' );
		$today = wp_date( 'Y-m-d' );
		if ( $hour >= (int) $o['send_hour'] && get_option( 'wbwal_last_daily' ) !== $today ) {
			update_option( 'wbwal_last_daily', $today, false );
			self::run( 'daily' );
		}
		$week = wp_date( 'o-W' );
		if ( (int) wp_date( 'w' ) === (int) $o['weekly_day'] && $hour >= (int) $o['send_hour'] && get_option( 'wbwal_last_weekly' ) !== $week ) {
			update_option( 'wbwal_last_weekly', $week, false );
			self::run( 'weekly' );
		}
		self::send_changes();
		WBWAL_Store::prune();
	}

	/** Check every alert of one frequency and email the new matches. Returns emails sent. */
	public static function run( $frequency ) {
		$sent = 0;
		foreach ( WBWAL_Store::due( $frequency ) as $s ) {
			$sent += self::run_one( $s ) ? 1 : 0;
		}
		return $sent;
	}

	public static function run_one( $s ) {
		$now            = current_time( 'mysql', true );
		list( $ids, $n ) = self::matches( $s['filters'], $s['checked'], max( 1, (int) self::options()['max_cards'] ) );
		$data           = array( 'checked' => $now );
		$ok             = false;
		if ( $ids ) {
			$ok = WBWAL_Mail::matches( $s, $ids, $n );
			if ( $ok ) {
				$data['last_sent']  = $now;
				$data['sent_total'] = $s['sent_total'] + 1;
				update_option( 'wbwal_sent', (int) get_option( 'wbwal_sent', 0 ) + 1, false );
			}
		}
		WBWAL_Store::update( $s['id'], $data );
		return $ok;
	}

	/* ------------------------------------------------------------ saved-property watchers */

	private static function queue( $id, $kind, $old = 0, $new = 0 ) {
		$q = get_option( self::QUEUE, array() );
		$q = is_array( $q ) ? $q : array();
		if ( isset( $q[ $id ] ) && 'drop' === $kind && 'drop' === $q[ $id ]['kind'] ) {
			$old = $q[ $id ]['old']; // Keep the first old price when it drops twice before we send.
		}
		$q[ $id ] = array( 'kind' => $kind, 'old' => $old, 'new' => $new );
		update_option( self::QUEUE, $q, false );
		self::soon();
	}

	public static function watch_price( $check, $id, $key, $value ) {
		if ( '_wbw_price' !== $key || 'wbw_property' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return $check;
		}
		$o   = self::options();
		$old = (float) get_post_meta( $id, '_wbw_price', true );
		$new = (float) $value;
		if ( $o['fav_alerts'] && $old > 0 && $new > 0 && $new <= $old * ( 1 - max( 0, (float) $o['drop_min'] ) / 100 ) && $new < $old ) {
			self::queue( $id, 'drop', $old, $new );
		}
		return $check;
	}

	public static function watch_terms( $id, $terms, $tt_ids, $tax, $append, $old_tt_ids ) {
		if ( 'wbw_property_status' !== $tax || ! self::options()['closed_alerts'] || 'publish' !== get_post_status( $id ) ) {
			return;
		}
		$closed = static function ( $tt ) {
			foreach ( (array) $tt as $t ) {
				$term = get_term_by( 'term_taxonomy_id', (int) $t, 'wbw_property_status' );
				if ( $term && in_array( $term->slug, array( 'sold', 'rented' ), true ) ) {
					return $term->slug;
				}
			}
			return '';
		};
		$now = $closed( $tt_ids );
		if ( $now && ! $closed( $old_tt_ids ) ) {
			self::queue( $id, $now );
		}
	}

	public static function status_change( $new, $old, $post ) {
		if ( 'wbw_property' !== $post->post_type || $new === $old ) {
			return;
		}
		if ( 'publish' === $new ) {
			self::soon(); // "Right away" alerts go out within a few minutes.
		} elseif ( 'publish' === $old && self::options()['closed_alerts'] ) {
			self::queue( $post->ID, 'gone' );
		}
	}

	/** Users who saved a property (WBW Property Favorites) and want alerts. */
	public static function savers( $id ) {
		if ( ! class_exists( 'WBWFAV_Core' ) ) {
			return array();
		}
		$out = array();
		foreach ( get_users( array( 'meta_key' => WBWFAV_Core::USER_META, 'fields' => 'ID', 'number' => 5000 ) ) as $uid ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( ! get_user_meta( $uid, 'wbwal_fav_off', true ) && in_array( (int) $id, WBWFAV_Core::user_ids( $uid ), true ) ) {
				$out[] = (int) $uid;
			}
		}
		return $out;
	}

	public static function send_changes() {
		$q = get_option( self::QUEUE, array() );
		if ( ! $q || ! is_array( $q ) ) {
			return 0;
		}
		delete_option( self::QUEUE );
		if ( ! self::options()['fav_alerts'] ) {
			return 0;
		}
		$by_user = array();
		foreach ( $q as $id => $c ) {
			foreach ( self::savers( $id ) as $uid ) {
				$by_user[ $uid ][ $id ] = $c;
			}
		}
		$n = 0;
		foreach ( $by_user as $uid => $items ) {
			$n += WBWAL_Mail::changes( get_userdata( $uid ), $items ) ? 1 : 0;
		}
		if ( $n ) {
			update_option( 'wbwal_sent', (int) get_option( 'wbwal_sent', 0 ) + $n, false );
		}
		return $n;
	}

	/* ------------------------------------------------------------ saving */

	private static function ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}

	public static function ajax_save() {
		check_ajax_referer( 'wbwal', 'nonce' );
		$o    = self::options();
		$user = wp_get_current_user();
		$p    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! empty( $p['website'] ) ) {
			wp_send_json_success( array( 'message' => __( 'Saved.', 'wbw-property-alerts' ) ) ); // Robots get a polite nothing.
		}
		$filters = self::clean_filters( (string) ( $p['q'] ?? '' ) );
		$freq    = in_array( $p['frequency'] ?? '', self::allowed_freqs(), true ) ? $p['frequency'] : self::allowed_freqs()[0];
		$name    = sanitize_text_field( (string) ( $p['name'] ?? '' ) );
		$name    = $name ? mb_substr( $name, 0, 120 ) : self::describe( $filters );
		$page    = esc_url_raw( (string) ( $p['page'] ?? '' ) );
		$page    = $page && wp_validate_redirect( $page, '' ) ? remove_query_arg( array_merge( self::KEYS, array( 'pg', 'sort' ) ), $page ) : '';
		if ( $user->ID ) {
			$email = $user->user_email;
		} else {
			if ( ! $o['guests'] ) {
				wp_send_json_error( array( 'message' => __( 'Please log in to save searches.', 'wbw-property-alerts' ) ) );
			}
			$email = sanitize_email( (string) ( $p['email'] ?? '' ) );
			if ( ! is_email( $email ) ) {
				wp_send_json_error( array( 'message' => __( 'Please type a valid email address.', 'wbw-property-alerts' ) ) );
			}
			if ( empty( $p['consent'] ) ) {
				wp_send_json_error( array( 'message' => __( 'Please tick the box to agree to receive these emails.', 'wbw-property-alerts' ) ) );
			}
			$key  = 'wbwal_rate_' . md5( self::ip() );
			$hits = (int) get_transient( $key );
			if ( $hits >= 5 ) {
				wp_send_json_error( array( 'message' => __( 'Too many alerts saved from here. Please try again in an hour.', 'wbw-property-alerts' ) ) );
			}
			set_transient( $key, $hits + 1, HOUR_IN_SECONDS );
		}
		// Same search again: just update how often.
		foreach ( WBWAL_Store::mine( $user->ID, $email ) as $s ) {
			if ( $s['filters'] == $filters ) { // phpcs:ignore Universal.Operators.StrictComparisons -- same keys and values.
				WBWAL_Store::update( $s['id'], array( 'frequency' => $freq, 'active' => 1 ) );
				wp_send_json_success( array( 'message' => __( 'You already saved this search. We updated how often you hear from us.', 'wbw-property-alerts' ), 'manage' => WBWAL_Front::manage_url( $s ) ) );
			}
		}
		if ( WBWAL_Store::count_for( $user->ID, $email ) >= max( 1, (int) $o['max_per_user'] ) ) {
			/* translators: %d: number */
			wp_send_json_error( array( 'message' => sprintf( __( 'You can save up to %d searches. Delete one you no longer need first.', 'wbw-property-alerts' ), (int) $o['max_per_user'] ) ) );
		}
		$id = WBWAL_Store::create(
			array(
				'user_id'   => $user->ID,
				'email'     => $email,
				'name'      => $name,
				'filters'   => $filters,
				'frequency' => $freq,
				'confirmed' => $user->ID ? 1 : 0,
				'page_url'  => $page,
			)
		);
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, the search could not be saved. Please try again.', 'wbw-property-alerts' ) ) );
		}
		$s = WBWAL_Store::get( $id );
		if ( ! $user->ID ) {
			WBWAL_Mail::confirm( $s );
			wp_send_json_success( array( 'message' => __( 'Almost done! We sent you an email. Click the link in it to start your alert.', 'wbw-property-alerts' ), 'pending' => 1 ) );
		}
		wp_send_json_success(
			array(
				/* translators: %s: how often, e.g. Once a day */
				'message' => sprintf( __( 'Saved! We will email you new matching homes (%s).', 'wbw-property-alerts' ), mb_strtolower( self::frequencies()[ $freq ] ) ),
				'manage'  => WBWAL_Front::manage_url( $s ),
			)
		);
	}

	/** Links in emails: confirm, stop, stop all. */
	public static function link_actions() {
		if ( empty( $_GET['wbwal'] ) || empty( $_GET['t'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$do = sanitize_key( $_GET['wbwal'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$s  = WBWAL_Store::by_token( sanitize_text_field( wp_unslash( $_GET['t'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $s ) {
			wp_safe_redirect( WBWAL_Front::manage_url( null, 'gone' ) );
			exit;
		}
		$msg = '';
		if ( 'confirm' === $do ) {
			WBWAL_Store::update( $s['id'], array( 'confirmed' => 1, 'checked' => current_time( 'mysql', true ) ) );
			$msg = 'confirmed';
		} elseif ( 'stop' === $do ) {
			// POST from mail apps ("List-Unsubscribe-Post") and GET from the link both stop it at once.
			WBWAL_Store::delete( $s['id'] );
			$msg = 'stopped';
		} elseif ( 'stopall' === $do ) {
			foreach ( WBWAL_Store::mine( 0, $s['email'] ) as $r ) {
				WBWAL_Store::delete( $r['id'] );
			}
			$u = get_user_by( 'email', $s['email'] );
			if ( $u ) {
				update_user_meta( $u->ID, 'wbwal_fav_off', 1 );
			}
			$msg = 'stoppedall';
		} elseif ( 'favoff' === $do ) {
			$u = get_user_by( 'email', $s['email'] );
			if ( $u ) {
				update_user_meta( $u->ID, 'wbwal_fav_off', 1 );
			}
			$msg = 'favoff';
		}
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			status_header( 200 );
			exit;
		}
		wp_safe_redirect( WBWAL_Front::manage_url( 'stop' === $do || 'stopall' === $do ? null : $s, $msg, 'stop' === $do ? $s['email'] : '' ) );
		exit;
	}

	/** Who may change an alert: its signed-in owner, or the holder of a token for the same email. */
	public static function can_edit( $s, $token = '' ) {
		if ( ! $s ) {
			return false;
		}
		$u = wp_get_current_user();
		if ( $u->ID && ( (int) $s['user_id'] === $u->ID || ( ! $s['user_id'] && $s['email'] === $u->user_email ) ) ) {
			return true;
		}
		$t = $token ? WBWAL_Store::by_token( $token ) : null;
		return $t && $t['email'] === $s['email'];
	}

	/** Buttons on the "My alerts" page. */
	public static function manage() {
		check_admin_referer( 'wbwal_manage' );
		$p     = wp_unslash( $_POST );
		$token = sanitize_text_field( (string) ( $p['t'] ?? '' ) );
		$do    = sanitize_key( $p['do'] ?? '' );
		$back  = wp_validate_redirect( esc_url_raw( (string) ( $p['back'] ?? '' ) ), home_url( '/' ) );
		$msg   = 'saved';
		if ( 'fav' === $do && is_user_logged_in() ) {
			if ( empty( $p['on'] ) ) {
				update_user_meta( get_current_user_id(), 'wbwal_fav_off', 1 );
			} else {
				delete_user_meta( get_current_user_id(), 'wbwal_fav_off' );
			}
		} else {
			$s = WBWAL_Store::get( absint( $p['id'] ?? 0 ) );
			if ( ! self::can_edit( $s, $token ) ) {
				wp_die( esc_html__( 'This link has expired. Please open the newest email from us.', 'wbw-property-alerts' ) );
			}
			if ( 'delete' === $do ) {
				WBWAL_Store::delete( $s['id'] );
				$msg = 'deleted';
			} elseif ( 'pause' === $do || 'resume' === $do ) {
				WBWAL_Store::update( $s['id'], array( 'active' => 'resume' === $do ? 1 : 0, 'checked' => current_time( 'mysql', true ) ) );
			} elseif ( 'freq' === $do && in_array( $p['frequency'] ?? '', self::allowed_freqs(), true ) ) {
				WBWAL_Store::update( $s['id'], array( 'frequency' => $p['frequency'] ) );
			} elseif ( 'rename' === $do ) {
				$n = sanitize_text_field( (string) ( $p['name'] ?? '' ) );
				if ( $n ) {
					WBWAL_Store::update( $s['id'], array( 'name' => mb_substr( $n, 0, 120 ) ) );
				}
			}
		}
		wp_safe_redirect( add_query_arg( 'wbwal_msg', $msg, $back ) . '#wbwal' );
		exit;
	}

	/* ------------------------------------------------------------ User Accounts */

	public static function ua_tab( $tabs, $user ) {
		$n             = count( WBWAL_Front::visible( WBWAL_Store::mine( $user->ID, $user->user_email ) ) );
		$tabs['alerts'] = array( __( 'Alerts', 'wbw-property-alerts' ), 'bell', array( 'WBWAL_Front', 'manage_view' ), $n ? $n : null );
		return $tabs;
	}
}
