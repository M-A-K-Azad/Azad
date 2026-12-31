<?php
/**
 * Core: options, account types (roles), login / register / password links, email
 * verification, profile photos, keeping visitors out of wp-admin and the Users list.
 *
 * @package WBWUserAccounts
 */

defined( 'ABSPATH' ) || exit;

class WBWUA_Core {

	const OPTION = 'wbwua_settings';
	const VERIFY = 'wbwua_verify';     // User meta: hashed token while the email is not verified.
	const PHOTO  = 'wbwua_photo';      // User meta: attachment ID of the profile photo.
	const PHONE  = 'wbwua_phone';
	const VIEWED = 'wbwua_viewed';     // User meta: recently viewed property IDs.

	public static function init() {
		add_filter( 'login_url', array( __CLASS__, 'login_url' ), 20, 3 );
		add_filter( 'register_url', array( __CLASS__, 'register_url' ), 20 );
		add_filter( 'lostpassword_url', array( __CLASS__, 'lostpassword_url' ), 20, 2 );
		add_filter( 'logout_redirect', array( __CLASS__, 'logout_redirect' ), 20, 3 );
		add_filter( 'retrieve_password_message', array( __CLASS__, 'reset_message' ), 20, 4 );
		add_filter( 'authenticate', array( __CLASS__, 'block_unverified' ), 40 );
		add_filter( 'show_admin_bar', array( __CLASS__, 'admin_bar' ) );
		add_filter( 'pre_get_avatar_data', array( __CLASS__, 'avatar' ), 10, 2 );
		add_filter( 'wp_nav_menu_items', array( __CLASS__, 'menu_item' ), 20, 2 );
		add_action( 'admin_init', array( __CLASS__, 'keep_out_of_admin' ), 1 );
		add_action( 'login_init', array( __CLASS__, 'login_page_redirect' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'verify_link' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'remember_view' ), 20 );
		add_action( 'admin_post_wbwua_user', array( __CLASS__, 'user_action' ) );
		add_filter( 'manage_users_columns', array( __CLASS__, 'users_column' ) );
		add_filter( 'manage_users_custom_column', array( __CLASS__, 'users_column_value' ), 10, 3 );
		add_filter( 'user_row_actions', array( __CLASS__, 'user_row_actions' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'users_notice' ) );
		add_action( 'init', array( __CLASS__, 'maybe_add_roles' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'account_page'   => 0,
			'types'          => array( 'buyer', 'tenant', 'owner', 'agent' ),
			'default_type'   => 'buyer',
			'verify'         => 1,
			'phone'          => 'optional', // optional | required | hidden.
			'consent'        => '',
			'agent_review'   => 1,
			'agent_profile'  => 1,
			'take_over'      => 1,
			'wp_login'       => 0,
			'hide_bar'       => 1,
			'block_admin'    => 1,
			'allow_delete'   => 1,
			'menu_location'  => '',
			'notify_admin'   => 1,
			'welcome'        => 1,
			'accent'         => '#0e7c66',
			'title_login'    => __( 'Welcome back', 'wbw-user-accounts' ),
			'title_register' => __( 'Create your free account', 'wbw-user-accounts' ),
			'intro'          => __( 'Save homes you like, follow your enquiries and viewings, list your property and get alerts – all in one place.', 'wbw-user-accounts' ),
		);
	}

	public static function options() {
		$o          = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		$o['types'] = array_values( array_intersect( (array) $o['types'], array_keys( self::types() ) ) );
		if ( ! $o['types'] ) {
			$o['types'] = array( 'buyer' );
		}
		if ( ! in_array( $o['default_type'], $o['types'], true ) ) {
			$o['default_type'] = $o['types'][0];
		}
		return $o;
	}

	/* ------------------------------------------------------------ account types */

	/** Account type => [role, label, short description]. */
	public static function types() {
		return array(
			'buyer'  => array( 'wbw_buyer', __( 'Buyer', 'wbw-user-accounts' ), __( 'I want to buy a property', 'wbw-user-accounts' ) ),
			'tenant' => array( 'wbw_tenant', __( 'Tenant', 'wbw-user-accounts' ), __( 'I want to rent a home', 'wbw-user-accounts' ) ),
			'owner'  => array( 'wbw_owner', __( 'Owner / Seller', 'wbw-user-accounts' ), __( 'I want to sell or let my property', 'wbw-user-accounts' ) ),
			'agent'  => array( 'wbw_agent', __( 'Agent', 'wbw-user-accounts' ), __( 'I am a real estate agent', 'wbw-user-accounts' ) ),
		);
	}

	public static function add_roles() {
		foreach ( self::types() as $t ) {
			if ( ! get_role( $t[0] ) ) {
				add_role( $t[0], $t[1], array( 'read' => true ) );
			}
		}
		update_option( 'wbwua_roles', WBWUA_VERSION, false );
	}

	public static function maybe_add_roles() {
		if ( WBWUA_VERSION !== get_option( 'wbwua_roles' ) ) {
			self::add_roles();
		}
	}

	/** The account type of a user ('' for administrators, editors and other roles). */
	public static function type_of( $user ) {
		$user = $user instanceof WP_User ? $user : get_userdata( (int) $user );
		if ( ! $user ) {
			return '';
		}
		foreach ( self::types() as $k => $t ) {
			if ( in_array( $t[0], (array) $user->roles, true ) ) {
				return $k;
			}
		}
		return '';
	}

	public static function type_label( $user ) {
		$t = self::type_of( $user );
		if ( $t ) {
			return self::types()[ $t ][1];
		}
		$user = $user instanceof WP_User ? $user : get_userdata( (int) $user );
		if ( $user && $user->roles ) {
			$names = wp_roles()->get_names();
			return isset( $names[ $user->roles[0] ] ) ? translate_user_role( $names[ $user->roles[0] ] ) : '';
		}
		return '';
	}

	/** A front-end only user: no access to editing in wp-admin. */
	public static function is_member( $user_id = 0 ) {
		$user_id = $user_id ? $user_id : get_current_user_id();
		return $user_id && ! user_can( $user_id, 'edit_posts' ) && ! user_can( $user_id, 'manage_options' );
	}

	/* ------------------------------------------------------------ links */

	/** The My Account page, or '' when it is not set up. */
	public static function page_url( $view = '', $args = array() ) {
		$id = (int) self::options()['account_page'];
		if ( ! $id || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		$url = get_permalink( $id );
		if ( $view ) {
			$args = array_merge( array( 'wbwua' => $view ), $args );
		}
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	private static function taking_over() {
		return self::options()['take_over'] && '' !== self::page_url();
	}

	public static function login_url( $url, $redirect = '', $force = false ) {
		// wp-admin asks with $force (auth_redirect), so admins always get the normal WordPress screen.
		if ( ! self::taking_over() || $force || ( $redirect && 0 === strpos( $redirect, admin_url() ) ) ) {
			return $url;
		}
		return self::page_url( 'login', $redirect ? array( 'redirect_to' => rawurlencode( $redirect ) ) : array() );
	}

	public static function register_url( $url ) {
		return self::taking_over() && get_option( 'users_can_register' ) ? self::page_url( 'register' ) : $url;
	}

	public static function lostpassword_url( $url, $redirect = '' ) {
		return self::taking_over() ? self::page_url( 'lost' ) : $url;
	}

	public static function logout_redirect( $to, $requested, $user ) {
		if ( $user instanceof WP_User && self::is_member( $user->ID ) && ( ! $requested || false !== strpos( $requested, 'wp-login.php' ) ) ) {
			return home_url( '/' );
		}
		return $to;
	}

	/** The reset email points to the My Account page instead of wp-login.php. */
	public static function reset_message( $message, $key, $login, $user ) {
		if ( ! self::taking_over() || ! $user instanceof WP_User || ! self::is_member( $user->ID ) ) {
			return $message;
		}
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$url  = self::page_url( 'reset', array( 'key' => $key, 'login' => rawurlencode( $login ) ) );
		/* translators: 1: name 2: site */
		$m  = sprintf( __( 'Hello %1$s,', 'wbw-user-accounts' ), $user->display_name ) . "\r\n\r\n";
		/* translators: %s: site name */
		$m .= sprintf( __( 'Someone asked to reset the password of your account on %s.', 'wbw-user-accounts' ), $site ) . "\r\n\r\n";
		$m .= __( 'To choose a new password, open this link:', 'wbw-user-accounts' ) . "\r\n" . $url . "\r\n\r\n";
		$m .= __( 'If you did not ask for this, ignore this email and your password stays the same.', 'wbw-user-accounts' ) . "\r\n";
		return $m;
	}

	/** Visitors who open wp-login.php are sent to the front-end page (optional). */
	public static function login_page_redirect() {
		$o = self::options();
		if ( ! $o['wp_login'] || ! self::taking_over() || 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) || isset( $_GET['interim-login'] ) || isset( $_GET['wbwua_wp'] ) ) { // phpcs:ignore WordPress.Security
			return;
		}
		$action = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : 'login'; // phpcs:ignore WordPress.Security.NonceVerification
		$map    = array( 'login' => 'login', 'register' => 'register', 'lostpassword' => 'lost', 'retrievepassword' => 'lost' );
		if ( ! isset( $map[ $action ] ) ) {
			return;
		}
		$args = array();
		if ( ! empty( $_GET['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$to = esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
			// Logging in to wp-admin keeps using the normal WordPress screen.
			if ( 0 === strpos( $to, admin_url() ) ) {
				return;
			}
			$args['redirect_to'] = rawurlencode( $to );
		}
		wp_safe_redirect( self::page_url( $map[ $action ], $args ) );
		exit;
	}

	/* ------------------------------------------------------------ wp-admin */

	public static function admin_bar( $show ) {
		return self::options()['hide_bar'] && self::is_member() ? false : $show;
	}

	public static function keep_out_of_admin() {
		if ( ! self::options()['block_admin'] || ! self::is_member() || wp_doing_ajax() || wp_doing_cron() || '' === self::page_url() ) {
			return;
		}
		$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) : '';
		if ( in_array( $script, array( 'admin-post.php', 'admin-ajax.php', 'async-upload.php' ), true ) ) {
			return;
		}
		wp_safe_redirect( self::page_url() );
		exit;
	}

	public static function menu_item( $items, $args ) {
		$loc = self::options()['menu_location'];
		if ( ! $loc || empty( $args->theme_location ) || $args->theme_location !== $loc || '' === self::page_url() ) {
			return $items;
		}
		if ( is_user_logged_in() ) {
			return $items . '<li class="menu-item wbwua-menu-item"><a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'My account', 'wbw-user-accounts' ) . '</a></li>';
		}
		return $items . '<li class="menu-item wbwua-menu-item"><a href="' . esc_url( self::page_url( 'login' ) ) . '">' . esc_html__( 'Log in', 'wbw-user-accounts' ) . '</a></li>';
	}

	/* ------------------------------------------------------------ verification */

	/** Starts email verification for a user and sends the link. */
	public static function start_verify( $user_id ) {
		$token = wp_generate_password( 32, false, false );
		update_user_meta( $user_id, self::VERIFY, wp_hash_password( $token ) );
		update_user_meta( $user_id, self::VERIFY . '_sent', time() );
		$user = get_userdata( $user_id );
		$url  = add_query_arg( array( 'wbwua_verify' => $token, 'u' => $user_id ), self::page_url() ? self::page_url() : home_url( '/' ) );
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: %s: site name */
		$subject = sprintf( __( 'Please confirm your email for %s', 'wbw-user-accounts' ), $site );
		/* translators: %s: name */
		$body  = sprintf( __( 'Hello %s,', 'wbw-user-accounts' ), $user->display_name ) . "\n\n";
		$body .= __( 'Thank you for creating an account. Please confirm your email address with this link:', 'wbw-user-accounts' ) . "\n" . $url . "\n\n";
		$body .= __( 'The link works for 7 days. If you did not create this account, you can ignore this email.', 'wbw-user-accounts' ) . "\n\n" . $site . "\n" . home_url( '/' );
		return wp_mail( $user->user_email, $subject, $body );
	}

	public static function is_verified( $user_id ) {
		return '' === (string) get_user_meta( $user_id, self::VERIFY, true );
	}

	public static function mark_verified( $user_id ) {
		delete_user_meta( $user_id, self::VERIFY );
		delete_user_meta( $user_id, self::VERIFY . '_sent' );
		do_action( 'wbwua_verified', $user_id );
	}

	/** Accounts that still need to confirm their email cannot log in yet. */
	public static function block_unverified( $user ) {
		if ( $user instanceof WP_User && ! self::is_verified( $user->ID ) && self::options()['verify'] ) {
			$resend = self::page_url( 'login', array( 'resend' => $user->ID ) );
			return new WP_Error(
				'wbwua_unverified',
				__( 'Please confirm your email address first: open the link in the email we sent you.', 'wbw-user-accounts' ) . ( $resend ? ' <a href="' . esc_url( wp_nonce_url( $resend, 'wbwua_resend_' . $user->ID ) ) . '">' . esc_html__( 'Send the link again', 'wbw-user-accounts' ) . '</a>' : '' )
			);
		}
		return $user;
	}

	/** Opens the link from the verification email. */
	public static function verify_link() {
		if ( empty( $_GET['wbwua_verify'] ) || empty( $_GET['u'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$user_id = absint( $_GET['u'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$token   = sanitize_text_field( wp_unslash( $_GET['wbwua_verify'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$hash    = (string) get_user_meta( $user_id, self::VERIFY, true );
		$sent    = (int) get_user_meta( $user_id, self::VERIFY . '_sent', true );
		$base    = self::page_url() ? self::page_url() : home_url( '/' );
		if ( '' === $hash ) {
			wp_safe_redirect( add_query_arg( array( 'wbwua' => 'login', 'wbwua_msg' => 'verified' ), $base ) );
			exit;
		}
		if ( ! wp_check_password( $token, $hash ) || ( $sent && time() - $sent > 7 * DAY_IN_SECONDS ) ) {
			wp_safe_redirect( add_query_arg( array( 'wbwua' => 'login', 'wbwua_msg' => 'badlink' ), $base ) );
			exit;
		}
		self::mark_verified( $user_id );
		self::after_verified( $user_id );
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );
		wp_safe_redirect( add_query_arg( 'wbwua_msg', 'welcome', $base ) );
		exit;
	}

	/** Welcome email, admin notice and the agent profile, once the email is confirmed. */
	public static function after_verified( $user_id ) {
		$o    = self::options();
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return;
		}
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		if ( $o['welcome'] ) {
			/* translators: %s: site name */
			$subject = sprintf( __( 'Welcome to %s', 'wbw-user-accounts' ), $site );
			/* translators: %s: name */
			$body  = sprintf( __( 'Hello %s,', 'wbw-user-accounts' ), $user->display_name ) . "\n\n";
			$body .= __( 'Your account is ready. In My Account you can see your saved properties, enquiries and viewings, and update your profile.', 'wbw-user-accounts' ) . "\n\n";
			$body .= ( self::page_url() ? self::page_url() : home_url( '/' ) ) . "\n\n" . $site;
			wp_mail( $user->user_email, $subject, $body );
		}
		$type = self::type_of( $user );
		if ( $o['notify_admin'] ) {
			/* translators: 1: site 2: account type */
			$subject = sprintf( __( '[%1$s] New %2$s account', 'wbw-user-accounts' ), $site, self::type_label( $user ) );
			$body    = $user->display_name . "\n" . $user->user_email . "\n" . get_user_meta( $user_id, self::PHONE, true ) . "\n\n" . admin_url( 'user-edit.php?user_id=' . $user_id );
			if ( 'agent' === $type && $o['agent_review'] ) {
				$body .= "\n\n" . __( 'This is an agent account. Check it and click "Approve agent" in Users.', 'wbw-user-accounts' );
			}
			wp_mail( get_option( 'admin_email' ), $subject, $body );
		}
		if ( 'agent' === $type && ! $o['agent_review'] ) {
			self::approve_agent( $user_id );
		}
	}

	/* ------------------------------------------------------------ agents */

	public static function agent_approved( $user_id ) {
		return (bool) get_user_meta( $user_id, 'wbwua_agent_ok', true );
	}

	/** Marks an agent account as checked and, with WBW Agent and Agency Manager, adds a draft profile. */
	public static function approve_agent( $user_id ) {
		update_user_meta( $user_id, 'wbwua_agent_ok', time() );
		$user = get_userdata( $user_id );
		if ( ! $user || ! self::options()['agent_profile'] || ! post_type_exists( 'wbw_agent' ) ) {
			return 0;
		}
		if ( class_exists( 'WBWAG_Core' ) && WBWAG_Core::agent_for_user( $user_id ) ) {
			return 0;
		}
		$existing = get_posts( array( 'post_type' => 'wbw_agent', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_wbwag_user', 'meta_value' => $user_id ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $existing ) {
			return (int) $existing[0];
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'wbw_agent',
				'post_status'  => 'pending',
				'post_title'   => $user->display_name,
				'post_excerpt' => (string) get_user_meta( $user_id, 'description', true ),
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_wbwag_user', $user_id );
			update_post_meta( $id, '_wbwag_email', $user->user_email );
			$phone = (string) get_user_meta( $user_id, self::PHONE, true );
			if ( $phone ) {
				update_post_meta( $id, '_wbwag_phone', $phone );
				update_post_meta( $id, '_wbwag_whatsapp', $phone );
			}
			$photo = (int) get_user_meta( $user_id, self::PHOTO, true );
			if ( $photo ) {
				set_post_thumbnail( $id, $photo );
			}
		}
		return (int) $id;
	}

	/* ------------------------------------------------------------ photo */

	public static function avatar( $args, $id_or_email ) {
		$user_id = 0;
		if ( is_numeric( $id_or_email ) ) {
			$user_id = (int) $id_or_email;
		} elseif ( $id_or_email instanceof WP_User ) {
			$user_id = $id_or_email->ID;
		} elseif ( $id_or_email instanceof WP_Post ) {
			$user_id = (int) $id_or_email->post_author;
		} elseif ( $id_or_email instanceof WP_Comment ) {
			$user_id = (int) $id_or_email->user_id;
		} elseif ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
			$u       = get_user_by( 'email', $id_or_email );
			$user_id = $u ? $u->ID : 0;
		}
		$photo = $user_id ? (int) get_user_meta( $user_id, self::PHOTO, true ) : 0;
		if ( $photo ) {
			$src = wp_get_attachment_image_src( $photo, array( (int) $args['size'] * 2, (int) $args['size'] * 2 ) );
			if ( $src ) {
				$args['url']          = $src[0];
				$args['found_avatar'] = true;
			}
		}
		return $args;
	}

	/* ------------------------------------------------------------ recently viewed */

	public static function remember_view() {
		if ( ! is_user_logged_in() || ! is_singular( 'wbw_property' ) ) {
			return;
		}
		$id   = get_queried_object_id();
		$list = array_values( array_diff( array_map( 'absint', (array) get_user_meta( get_current_user_id(), self::VIEWED, true ) ), array( $id ) ) );
		array_unshift( $list, $id );
		update_user_meta( get_current_user_id(), self::VIEWED, array_slice( $list, 0, 12 ) );
	}

	/** The member's photo, else the WordPress avatar, else their first letter. Works with "Show avatars" off. */
	public static function avatar_html( $user_id, $size = 48 ) {
		$photo = (int) get_user_meta( $user_id, self::PHOTO, true );
		if ( $photo && wp_attachment_is_image( $photo ) ) {
			return wp_get_attachment_image( $photo, array( $size * 2, $size * 2 ), false, array( 'class' => 'wbwua-av', 'width' => $size, 'height' => $size, 'style' => 'width:' . (int) $size . 'px;height:' . (int) $size . 'px', 'alt' => '' ) );
		}
		if ( get_option( 'show_avatars' ) ) {
			$img = get_avatar( $user_id, $size, '', '', array( 'class' => 'wbwua-av' ) );
			if ( $img ) {
				return $img;
			}
		}
		$u    = get_userdata( $user_id );
		$name = $u ? ( $u->display_name ? $u->display_name : $u->user_login ) : '?';
		return '<span class="wbwua-av is-letter" style="width:' . (int) $size . 'px;height:' . (int) $size . 'px;font-size:' . round( $size * 0.42 ) . 'px" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $name, 0, 1 ) ) ) . '</span>';
	}

	public static function viewed( $user_id ) {
		$ids = array_filter( array_map( 'absint', (array) get_user_meta( $user_id, self::VIEWED, true ) ) );
		return array_values(
			array_filter(
				$ids,
				static function ( $id ) {
					return 'publish' === get_post_status( $id ) && 'wbw_property' === get_post_type( $id );
				}
			)
		);
	}

	/* ------------------------------------------------------------ Users list */

	public static function users_column( $cols ) {
		$cols['wbwua'] = __( 'Account', 'wbw-user-accounts' );
		return $cols;
	}

	public static function users_column_value( $out, $col, $user_id ) {
		if ( 'wbwua' !== $col ) {
			return $out;
		}
		$type = self::type_of( $user_id );
		$h    = $type ? '<strong>' . esc_html( self::types()[ $type ][1] ) . '</strong>' : '—';
		if ( ! self::is_verified( $user_id ) ) {
			$h .= '<br><span style="color:#b45309">' . esc_html__( 'Email not confirmed', 'wbw-user-accounts' ) . '</span>';
		}
		if ( 'agent' === $type ) {
			$h .= '<br>' . ( self::agent_approved( $user_id ) ? '<span style="color:#047857">' . esc_html__( 'Agent approved', 'wbw-user-accounts' ) . '</span>' : '<span style="color:#b45309">' . esc_html__( 'Agent waiting for approval', 'wbw-user-accounts' ) . '</span>' );
		}
		$phone = (string) get_user_meta( $user_id, self::PHONE, true );
		return $h . ( $phone ? '<br>' . esc_html( $phone ) : '' );
	}

	public static function user_row_actions( $actions, $user ) {
		if ( ! current_user_can( 'edit_users' ) ) {
			return $actions;
		}
		$link = static function ( $do, $label ) use ( $user ) {
			return '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwua_user&do=' . $do . '&user=' . $user->ID ), 'wbwua_user_' . $user->ID ) ) . '">' . esc_html( $label ) . '</a>';
		};
		if ( ! self::is_verified( $user->ID ) ) {
			$actions['wbwua_verify'] = $link( 'verify', __( 'Mark email as confirmed', 'wbw-user-accounts' ) );
			$actions['wbwua_resend'] = $link( 'resend', __( 'Resend confirmation', 'wbw-user-accounts' ) );
		}
		if ( 'agent' === self::type_of( $user ) && ! self::agent_approved( $user->ID ) ) {
			$actions['wbwua_agent'] = $link( 'agent', __( 'Approve agent', 'wbw-user-accounts' ) );
		}
		return $actions;
	}

	public static function user_action() {
		$user_id = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0;
		$do      = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		if ( ! $user_id || ! current_user_can( 'edit_user', $user_id ) || ! check_admin_referer( 'wbwua_user_' . $user_id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-user-accounts' ) );
		}
		$msg = '';
		if ( 'verify' === $do ) {
			self::mark_verified( $user_id );
			self::after_verified( $user_id );
			$msg = 'verified';
		} elseif ( 'resend' === $do ) {
			self::start_verify( $user_id );
			$msg = 'resent';
		} elseif ( 'agent' === $do ) {
			$profile = self::approve_agent( $user_id );
			$msg     = $profile ? 'agent_profile' : 'agent';
			if ( $profile ) {
				wp_safe_redirect( admin_url( 'post.php?post=' . $profile . '&action=edit&wbwua_msg=agent_profile' ) );
				exit;
			}
		}
		wp_safe_redirect( add_query_arg( 'wbwua_msg', $msg, admin_url( 'users.php' ) ) );
		exit;
	}

	public static function users_notice() {
		if ( empty( $_GET['wbwua_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$m    = sanitize_key( $_GET['wbwua_msg'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$text = array(
			'verified'      => __( 'The email address is now confirmed and the user can log in.', 'wbw-user-accounts' ),
			'resent'        => __( 'The confirmation email was sent again.', 'wbw-user-accounts' ),
			'agent'         => __( 'The agent is approved.', 'wbw-user-accounts' ),
			'agent_profile' => __( 'The agent is approved. We made this draft agent profile from their account: check it and click Publish.', 'wbw-user-accounts' ),
		);
		if ( isset( $text[ $m ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $text[ $m ] ) . '</p></div>';
		}
	}
}
