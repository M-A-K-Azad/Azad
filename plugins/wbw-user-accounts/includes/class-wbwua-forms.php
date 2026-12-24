<?php
/**
 * Front-end forms: log in, register, forgot password, choose a new password, and the
 * [wbw_account] page that shows the right one (or the dashboard when logged in).
 *
 * @package WBWUserAccounts
 */

defined( 'ABSPATH' ) || exit;

class WBWUA_Forms {

	/** Errors and posted values for the form shown on this request. */
	private static $errors = array();
	private static $values = array();

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'handle' ), 5 );
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_shortcode( 'wbw_account', array( __CLASS__, 'account' ) );
		add_shortcode( 'wbw_login', array( __CLASS__, 'sc_login' ) );
		add_shortcode( 'wbw_register', array( __CLASS__, 'sc_register' ) );
		add_shortcode( 'wbw_account_link', array( __CLASS__, 'link' ) );
	}

	public static function register() {
		wp_register_style( 'wbwua', WBWUA_URL . 'assets/account.css', array(), WBWUA_VERSION );
		wp_register_script( 'wbwua', WBWUA_URL . 'assets/account.js', array(), WBWUA_VERSION, true );
		if ( function_exists( 'register_block_type' ) ) {
			wp_register_script( 'wbwua-block', WBWUA_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWUA_VERSION, true );
			register_block_type(
				'wbw/account',
				array(
					'editor_script'   => 'wbwua-block',
					'render_callback' => array( __CLASS__, 'account' ),
					'attributes'      => array( 'view' => array( 'type' => 'string', 'default' => '' ) ),
				)
			);
			register_block_type(
				'wbw/account-link',
				array(
					'editor_script'   => 'wbwua-block',
					'render_callback' => array( __CLASS__, 'link' ),
					'attributes'      => array( 'register' => array( 'type' => 'boolean', 'default' => true ) ),
				)
			);
		}
	}

	public static function enqueue() {
		wp_enqueue_style( 'wbwua' );
		wp_enqueue_script( 'wbwua' );
		wp_localize_script(
			'wbwua',
			'WBWUA',
			array(
				'show'   => __( 'Show', 'wbw-user-accounts' ),
				'hide'   => __( 'Hide', 'wbw-user-accounts' ),
				'levels' => array( __( 'Too short', 'wbw-user-accounts' ), __( 'Weak', 'wbw-user-accounts' ), __( 'OK', 'wbw-user-accounts' ), __( 'Good', 'wbw-user-accounts' ), __( 'Strong', 'wbw-user-accounts' ) ),
			)
		);
	}

	public static function style() {
		return '--wbwua-accent:' . esc_attr( WBWUA_Core::options()['accent'] );
	}

	/* ------------------------------------------------------------ helpers */

	private static function redirect_to( $fallback ) {
		$to = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( rawurldecode( (string) $_REQUEST['redirect_to'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		return $to ? wp_validate_redirect( $to, $fallback ) : $fallback;
	}

	private static function ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}

	private static function account_url( $view = '', $args = array() ) {
		$url = WBWUA_Core::page_url( $view, $args );
		if ( '' === $url ) {
			$url = add_query_arg( array_merge( $view ? array( 'wbwua' => $view ) : array(), $args ), get_permalink() ? get_permalink() : home_url( '/' ) );
		}
		return $url;
	}

	public static function messages() {
		return array(
			'verified'   => array( 'ok', __( 'Your email is confirmed. Please log in.', 'wbw-user-accounts' ) ),
			'badlink'    => array( 'err', __( 'This link is not valid any more. Log in to get a new one.', 'wbw-user-accounts' ) ),
			'welcome'    => array( 'ok', __( 'Welcome! Your email is confirmed and you are logged in.', 'wbw-user-accounts' ) ),
			'check'      => array( 'ok', __( 'Almost done: we have sent you an email. Open the link in it to confirm your address, then log in.', 'wbw-user-accounts' ) ),
			'resent'     => array( 'ok', __( 'We have sent the confirmation link again. Check your inbox and spam folder.', 'wbw-user-accounts' ) ),
			'lost'       => array( 'ok', __( 'If an account exists for that email, you will get a link to choose a new password in a minute. Check your spam folder too.', 'wbw-user-accounts' ) ),
			'reset'      => array( 'ok', __( 'Your new password is saved. Please log in.', 'wbw-user-accounts' ) ),
			'registered' => array( 'ok', __( 'Welcome! Your account is ready.', 'wbw-user-accounts' ) ),
			'saved'      => array( 'ok', __( 'Saved.', 'wbw-user-accounts' ) ),
			'password'   => array( 'ok', __( 'Your password is changed.', 'wbw-user-accounts' ) ),
			'email'      => array( 'ok', __( 'Your email address is changed.', 'wbw-user-accounts' ) ),
			'deleted'    => array( 'ok', __( 'Your account has been deleted. Thank you for using our website.', 'wbw-user-accounts' ) ),
		);
	}

	public static function notice() {
		$h = '';
		if ( ! empty( $_GET['wbwua_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$m = sanitize_key( $_GET['wbwua_msg'] ); // phpcs:ignore WordPress.Security.NonceVerification
			if ( isset( self::messages()[ $m ] ) ) {
				$h .= '<div class="wbwua-note is-' . esc_attr( self::messages()[ $m ][0] ) . '" role="status">' . esc_html( self::messages()[ $m ][1] ) . '</div>';
			}
		}
		foreach ( self::$errors as $e ) {
			$h .= '<div class="wbwua-note is-err" role="alert">' . wp_kses( $e, array( 'a' => array( 'href' => true ), 'strong' => array() ) ) . '</div>';
		}
		return $h;
	}

	/** Adds an error shown above the form on this request. */
	public static function error( $message ) {
		self::$errors[] = $message;
	}

	private static function val( $key ) {
		return isset( self::$values[ $key ] ) ? (string) self::$values[ $key ] : '';
	}

	/* ------------------------------------------------------------ handling */

	public static function handle() {
		// "Send the link again" from the unverified-login message.
		if ( isset( $_GET['resend'] ) && isset( $_GET['_wpnonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$uid = absint( $_GET['resend'] ); // phpcs:ignore WordPress.Security.NonceVerification
			if ( wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'wbwua_resend_' . $uid ) && ! WBWUA_Core::is_verified( $uid ) ) {
				$key = 'wbwua_rs_' . $uid;
				if ( ! get_transient( $key ) ) {
					WBWUA_Core::start_verify( $uid );
					set_transient( $key, 1, 2 * MINUTE_IN_SECONDS );
				}
				wp_safe_redirect( self::account_url( 'login', array( 'wbwua_msg' => 'resent' ) ) );
				exit;
			}
		}
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['wbwua_do'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$do = sanitize_key( $_POST['wbwua_do'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( $_POST['wbwua_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwua_nonce'] ) ), 'wbwua_' . $do ) ) {
			self::$errors[] = __( 'The form has expired. Please try again.', 'wbw-user-accounts' );
			return;
		}
		$in           = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field.
		self::$values = array_map(
			static function ( $v ) {
				return is_string( $v ) ? sanitize_text_field( $v ) : '';
			},
			array_diff_key( $in, array_flip( array( 'pwd', 'pwd2', 'current' ) ) )
		);
		switch ( $do ) {
			case 'login':
				self::do_login( $in );
				break;
			case 'register':
				self::do_register( $in );
				break;
			case 'lost':
				self::do_lost( $in );
				break;
			case 'reset':
				self::do_reset( $in );
				break;
			default:
				do_action( 'wbwua_form_' . $do, $in );
		}
	}

	private static function do_login( $in ) {
		$key  = 'wbwua_fail_' . md5( self::ip() );
		$fail = (int) get_transient( $key );
		if ( $fail >= 8 ) {
			self::$errors[] = __( 'Too many failed attempts. Please wait 15 minutes, or reset your password.', 'wbw-user-accounts' );
			return;
		}
		$user = wp_signon(
			array(
				'user_login'    => sanitize_text_field( $in['log'] ?? '' ),
				'user_password' => (string) ( $in['pwd'] ?? '' ),
				'remember'      => ! empty( $in['rememberme'] ),
			),
			is_ssl()
		);
		if ( is_wp_error( $user ) ) {
			if ( 'wbwua_unverified' !== $user->get_error_code() ) {
				set_transient( $key, $fail + 1, 15 * MINUTE_IN_SECONDS );
			}
			$code           = $user->get_error_code();
			self::$errors[] = in_array( $code, array( 'wbwua_unverified' ), true ) ? $user->get_error_message() : ( in_array( $code, array( 'empty_username', 'empty_password' ), true ) ? __( 'Please enter your email (or username) and password.', 'wbw-user-accounts' ) : __( 'The email or password is not right. Please try again.', 'wbw-user-accounts' ) );
			return;
		}
		delete_transient( $key );
		$fallback = user_can( $user, 'edit_posts' ) ? admin_url() : self::account_url();
		wp_safe_redirect( self::redirect_to( $fallback ) );
		exit;
	}

	private static function do_register( $in ) {
		$o = WBWUA_Core::options();
		if ( ! get_option( 'users_can_register' ) ) {
			self::$errors[] = __( 'Registration is closed on this website.', 'wbw-user-accounts' );
			return;
		}
		if ( ! empty( $in['website'] ) || ( ! empty( $in['t'] ) && time() - absint( $in['t'] ) < 4 ) ) {
			self::$errors[] = __( 'Please try again in a moment.', 'wbw-user-accounts' );
			return;
		}
		$rl = 'wbwua_reg_' . md5( self::ip() );
		if ( (int) get_transient( $rl ) >= 5 ) {
			self::$errors[] = __( 'Too many new accounts from your connection. Please try again later.', 'wbw-user-accounts' );
			return;
		}
		$type  = sanitize_key( $in['type'] ?? '' );
		$type  = in_array( $type, $o['types'], true ) ? $type : $o['default_type'];
		$name  = sanitize_text_field( $in['full_name'] ?? '' );
		$email = sanitize_email( $in['email'] ?? '' );
		$phone = preg_replace( '/[^0-9+\-\s()]/', '', (string) ( $in['phone'] ?? '' ) );
		$pwd   = (string) ( $in['pwd'] ?? '' );
		if ( mb_strlen( $name ) < 2 ) {
			self::$errors[] = __( 'Please enter your name.', 'wbw-user-accounts' );
		}
		if ( ! is_email( $email ) ) {
			self::$errors[] = __( 'Please enter a valid email address.', 'wbw-user-accounts' );
		} elseif ( email_exists( $email ) ) {
			/* translators: %s: link */
			self::$errors[] = sprintf( __( 'This email already has an account. <a href="%s">Forgot your password?</a>', 'wbw-user-accounts' ), esc_url( self::account_url( 'lost' ) ) );
		}
		if ( 'required' === $o['phone'] && strlen( preg_replace( '/\D/', '', $phone ) ) < 6 ) {
			self::$errors[] = __( 'Please enter your phone number.', 'wbw-user-accounts' );
		}
		if ( strlen( $pwd ) < 8 ) {
			self::$errors[] = __( 'Please choose a password with at least 8 characters.', 'wbw-user-accounts' );
		}
		if ( $o['consent'] && empty( $in['consent'] ) ) {
			self::$errors[] = __( 'Please tick the box to agree.', 'wbw-user-accounts' );
		}
		$check = apply_filters( 'wbwua_register_errors', new WP_Error(), $in );
		if ( is_wp_error( $check ) && $check->has_errors() ) {
			self::$errors = array_merge( self::$errors, $check->get_error_messages() );
		}
		if ( self::$errors ) {
			return;
		}
		$login = sanitize_user( strtolower( strtok( $email, '@' ) ), true );
		$login = $login ? $login : 'member';
		$base  = $login;
		for ( $i = 2; username_exists( $login ); $i++ ) {
			$login = $base . $i;
		}
		$parts   = preg_split( '/\s+/', $name, 2 );
		$user_id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => $pwd,
				'display_name' => $name,
				'first_name'   => $parts[0],
				'last_name'    => $parts[1] ?? '',
				'role'         => WBWUA_Core::types()[ $type ][0],
			)
		);
		if ( is_wp_error( $user_id ) ) {
			self::$errors[] = $user_id->get_error_message();
			return;
		}
		set_transient( $rl, (int) get_transient( $rl ) + 1, HOUR_IN_SECONDS );
		if ( $phone ) {
			update_user_meta( $user_id, WBWUA_Core::PHONE, $phone );
		}
		update_user_meta( $user_id, 'wbwua_registered_from', 'front' );
		do_action( 'wbwua_registered', $user_id, $type, $in );
		if ( $o['verify'] ) {
			WBWUA_Core::start_verify( $user_id );
			wp_safe_redirect( self::account_url( 'login', array( 'wbwua_msg' => 'check' ) ) );
			exit;
		}
		WBWUA_Core::after_verified( $user_id );
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );
		wp_safe_redirect( self::redirect_to( self::account_url( '', array( 'wbwua_msg' => 'registered' ) ) ) );
		exit;
	}

	private static function do_lost( $in ) {
		$login = sanitize_text_field( $in['user_login'] ?? '' );
		if ( '' === $login ) {
			self::$errors[] = __( 'Please enter your email address.', 'wbw-user-accounts' );
			return;
		}
		$rl = 'wbwua_lost_' . md5( self::ip() );
		if ( (int) get_transient( $rl ) < 5 ) {
			set_transient( $rl, (int) get_transient( $rl ) + 1, HOUR_IN_SECONDS );
			retrieve_password( $login );
		}
		// Same answer whether or not the account exists.
		wp_safe_redirect( self::account_url( 'login', array( 'wbwua_msg' => 'lost' ) ) );
		exit;
	}

	private static function do_reset( $in ) {
		$user = check_password_reset_key( sanitize_text_field( $in['key'] ?? '' ), sanitize_text_field( $in['login'] ?? '' ) );
		if ( is_wp_error( $user ) ) {
			wp_safe_redirect( self::account_url( 'lost', array( 'wbwua_msg' => 'badlink' ) ) );
			exit;
		}
		$p1 = (string) ( $in['pwd'] ?? '' );
		$p2 = (string) ( $in['pwd2'] ?? '' );
		if ( strlen( $p1 ) < 8 ) {
			self::$errors[] = __( 'Please choose a password with at least 8 characters.', 'wbw-user-accounts' );
		} elseif ( $p1 !== $p2 ) {
			self::$errors[] = __( 'The two passwords are not the same.', 'wbw-user-accounts' );
		}
		if ( self::$errors ) {
			return;
		}
		reset_password( $user, $p1 );
		// Opening the link from the email also proves the address.
		if ( ! WBWUA_Core::is_verified( $user->ID ) ) {
			WBWUA_Core::mark_verified( $user->ID );
			WBWUA_Core::after_verified( $user->ID );
		}
		wp_safe_redirect( self::account_url( 'login', array( 'wbwua_msg' => 'reset' ) ) );
		exit;
	}

	/* ------------------------------------------------------------ output */

	/** [wbw_account]: login / register / password forms, or the dashboard once logged in. */
	public static function account( $atts = array() ) {
		$atts = shortcode_atts( array( 'view' => '' ), $atts, 'wbw_account' );
		self::enqueue();
		$view = isset( $_GET['wbwua'] ) ? sanitize_key( $_GET['wbwua'] ) : sanitize_key( $atts['view'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( is_user_logged_in() ) {
			return WBWUA_Dashboard::render( $view );
		}
		if ( 'register' === $view ) {
			return self::register_form();
		}
		if ( 'lost' === $view ) {
			return self::lost_form();
		}
		if ( 'reset' === $view ) {
			return self::reset_form();
		}
		return self::login_form();
	}

	public static function sc_login() {
		self::enqueue();
		return is_user_logged_in() ? self::logged_in_box() : self::login_form();
	}

	public static function sc_register() {
		self::enqueue();
		return is_user_logged_in() ? self::logged_in_box() : self::register_form();
	}

	private static function logged_in_box() {
		$u = wp_get_current_user();
		/* translators: %s: name */
		return '<div class="wbwua wbwua-card" style="' . self::style() . '"><p>' . esc_html( sprintf( __( 'You are logged in as %s.', 'wbw-user-accounts' ), $u->display_name ) ) . '</p><p><a class="wbwua-btn" href="' . esc_url( self::account_url() ) . '">' . esc_html__( 'My account', 'wbw-user-accounts' ) . '</a></p></div>';
	}

	private static function shell( $inner, $tabs = '' ) {
		$o = WBWUA_Core::options();
		return '<div class="wbwua wbwua-auth" style="' . self::style() . '"><div class="wbwua-auth-side"><div class="wbwua-logo">' . ( has_site_icon() ? '<img src="' . esc_url( get_site_icon_url( 96 ) ) . '" alt="" width="48" height="48">' : '<span>' . esc_html( mb_substr( get_bloginfo( 'name' ), 0, 1 ) ) . '</span>' ) . '</div><p class="wbwua-site">' . esc_html( get_bloginfo( 'name' ) ) . '</p><p class="wbwua-intro">' . esc_html( $o['intro'] ) . '</p><ul class="wbwua-perks">' . self::perks() . '</ul></div><div class="wbwua-auth-main">' . $tabs . self::notice() . $inner . '</div></div>';
	}

	private static function perks() {
		$perks = array( __( 'Save the homes you like', 'wbw-user-accounts' ) );
		if ( defined( 'WBWIQ_VERSION' ) || defined( 'WBWBK_VERSION' ) ) {
			$perks[] = __( 'Follow your enquiries and viewings', 'wbw-user-accounts' );
		}
		if ( defined( 'WBWSUB_VERSION' ) ) {
			$perks[] = __( 'List and manage your property', 'wbw-user-accounts' );
		}
		if ( defined( 'WBWMSG_VERSION' ) ) {
			$perks[] = __( 'Message agents and owners', 'wbw-user-accounts' );
		}
		if ( defined( 'WBWAL_VERSION' ) ) {
			$perks[] = __( 'Get alerts for new properties', 'wbw-user-accounts' );
		}
		$h = '';
		foreach ( apply_filters( 'wbwua_perks', $perks ) as $p ) {
			$h .= '<li>' . esc_html( $p ) . '</li>';
		}
		return $h;
	}

	private static function tabs( $active ) {
		if ( ! get_option( 'users_can_register' ) ) {
			return '';
		}
		$h = '<nav class="wbwua-switch" aria-label="' . esc_attr__( 'Account', 'wbw-user-accounts' ) . '">';
		foreach ( array( 'login' => __( 'Log in', 'wbw-user-accounts' ), 'register' => __( 'Create account', 'wbw-user-accounts' ) ) as $k => $l ) {
			$args = isset( $_GET['redirect_to'] ) ? array( 'redirect_to' => rawurlencode( esc_url_raw( wp_unslash( rawurldecode( (string) $_GET['redirect_to'] ) ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
			$h   .= '<a href="' . esc_url( self::account_url( $k, $args ) ) . '"' . ( $k === $active ? ' class="is-active" aria-current="page"' : '' ) . '>' . esc_html( $l ) . '</a>';
		}
		return $h . '</nav>';
	}

	private static function hidden( $do ) {
		$h = '<input type="hidden" name="wbwua_do" value="' . esc_attr( $do ) . '">' . wp_nonce_field( 'wbwua_' . $do, 'wbwua_nonce', false, false );
		if ( isset( $_GET['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$h .= '<input type="hidden" name="redirect_to" value="' . esc_attr( esc_url_raw( wp_unslash( rawurldecode( (string) $_GET['redirect_to'] ) ) ) ) . '">'; // phpcs:ignore WordPress.Security.NonceVerification
		}
		return $h;
	}

	private static function field( $name, $label, $type = 'text', $attrs = '', $help = '' ) {
		$id = 'wbwua-' . $name . '-' . wp_unique_id();
		$h  = '<p class="wbwua-f"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		if ( 'password' === $type ) {
			$h .= '<span class="wbwua-pwd"><input id="' . esc_attr( $id ) . '" type="password" name="' . esc_attr( $name ) . '" ' . $attrs . '><button type="button" class="wbwua-eye" aria-controls="' . esc_attr( $id ) . '">' . esc_html__( 'Show', 'wbw-user-accounts' ) . '</button></span>';
		} else {
			$h .= '<input id="' . esc_attr( $id ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( self::val( $name ) ) . '" ' . $attrs . '>';
		}
		return $h . ( $help ? '<small>' . esc_html( $help ) . '</small>' : '' ) . '</p>';
	}

	public static function login_form() {
		$o  = WBWUA_Core::options();
		$h  = '<form class="wbwua-form" method="post" action="' . esc_url( self::account_url( 'login' ) ) . '">';
		$h .= '<h2 class="wbwua-h">' . esc_html( $o['title_login'] ) . '</h2>';
		$h .= self::field( 'log', __( 'Email or username', 'wbw-user-accounts' ), 'text', 'required autocomplete="username" autocapitalize="off"' );
		$h .= self::field( 'pwd', __( 'Password', 'wbw-user-accounts' ), 'password', 'required autocomplete="current-password"' );
		$h .= '<div class="wbwua-row"><label class="wbwua-check"><input type="checkbox" name="rememberme" value="1" checked> ' . esc_html__( 'Keep me logged in', 'wbw-user-accounts' ) . '</label><a href="' . esc_url( self::account_url( 'lost' ) ) . '">' . esc_html__( 'Forgot password?', 'wbw-user-accounts' ) . '</a></div>';
		$h .= self::hidden( 'login' ) . '<button type="submit" class="wbwua-btn is-wide">' . esc_html__( 'Log in', 'wbw-user-accounts' ) . '</button>';
		if ( get_option( 'users_can_register' ) ) {
			$h .= '<p class="wbwua-alt">' . esc_html__( 'New here?', 'wbw-user-accounts' ) . ' <a href="' . esc_url( self::account_url( 'register' ) ) . '">' . esc_html__( 'Create a free account', 'wbw-user-accounts' ) . '</a></p>';
		}
		return self::shell( $h . '</form>', self::tabs( 'login' ) );
	}

	public static function register_form() {
		$o = WBWUA_Core::options();
		if ( ! get_option( 'users_can_register' ) ) {
			$msg = current_user_can( 'manage_options' ) ? __( 'Registration is switched off. Tick "Anyone can register" in Settings → General.', 'wbw-user-accounts' ) : __( 'Registration is closed on this website.', 'wbw-user-accounts' );
			return self::shell( '<p class="wbwua-note is-err">' . esc_html( $msg ) . '</p>' );
		}
		$type = self::val( 'type' ) ? self::val( 'type' ) : ( isset( $_GET['type'] ) ? sanitize_key( $_GET['type'] ) : $o['default_type'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$h    = '<form class="wbwua-form" method="post" action="' . esc_url( self::account_url( 'register' ) ) . '" novalidate>';
		$h   .= '<h2 class="wbwua-h">' . esc_html( $o['title_register'] ) . '</h2>';
		if ( count( $o['types'] ) > 1 ) {
			$h .= '<fieldset class="wbwua-types"><legend>' . esc_html__( 'I am', 'wbw-user-accounts' ) . '</legend>';
			foreach ( $o['types'] as $k ) {
				$t  = WBWUA_Core::types()[ $k ];
				$h .= '<label class="wbwua-type"><input type="radio" name="type" value="' . esc_attr( $k ) . '" ' . checked( $type, $k, false ) . '><span><strong>' . esc_html( $t[1] ) . '</strong><small>' . esc_html( $t[2] ) . '</small></span></label>';
			}
			$h .= '</fieldset>';
		} else {
			$h .= '<input type="hidden" name="type" value="' . esc_attr( $o['types'][0] ) . '">';
		}
		$h .= self::field( 'full_name', __( 'Your name', 'wbw-user-accounts' ), 'text', 'required autocomplete="name"' );
		$h .= self::field( 'email', __( 'Email', 'wbw-user-accounts' ), 'email', 'required autocomplete="email"' );
		if ( 'hidden' !== $o['phone'] ) {
			$h .= self::field( 'phone', 'required' === $o['phone'] ? __( 'Phone / WhatsApp', 'wbw-user-accounts' ) : __( 'Phone / WhatsApp (optional)', 'wbw-user-accounts' ), 'tel', ( 'required' === $o['phone'] ? 'required ' : '' ) . 'autocomplete="tel" inputmode="tel"' );
		}
		$h .= self::field( 'pwd', __( 'Password', 'wbw-user-accounts' ), 'password', 'required minlength="8" autocomplete="new-password" data-meter', __( 'At least 8 characters. Longer is safer.', 'wbw-user-accounts' ) );
		$h .= '<div class="wbwua-meter" aria-live="polite" hidden><span></span><em></em></div>';
		if ( $o['consent'] ) {
			$h .= '<label class="wbwua-check wbwua-consent"><input type="checkbox" name="consent" value="1" required> <span>' . wp_kses( $o['consent'], array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) ) ) . '</span></label>';
		}
		$h .= '<p class="wbwua-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p><input type="hidden" name="t" value="' . time() . '">';
		$h .= self::hidden( 'register' ) . '<button type="submit" class="wbwua-btn is-wide">' . esc_html__( 'Create account', 'wbw-user-accounts' ) . '</button>';
		if ( $o['verify'] ) {
			$h .= '<p class="wbwua-small">' . esc_html__( 'We will email you a link to confirm your address.', 'wbw-user-accounts' ) . '</p>';
		}
		$h .= '<p class="wbwua-alt">' . esc_html__( 'Already have an account?', 'wbw-user-accounts' ) . ' <a href="' . esc_url( self::account_url( 'login' ) ) . '">' . esc_html__( 'Log in', 'wbw-user-accounts' ) . '</a></p>';
		return self::shell( $h . '</form>', self::tabs( 'register' ) );
	}

	public static function lost_form() {
		$h  = '<form class="wbwua-form" method="post" action="' . esc_url( self::account_url( 'lost' ) ) . '">';
		$h .= '<h2 class="wbwua-h">' . esc_html__( 'Forgot your password?', 'wbw-user-accounts' ) . '</h2><p class="wbwua-lead">' . esc_html__( 'Enter your email address and we will send you a link to choose a new password.', 'wbw-user-accounts' ) . '</p>';
		$h .= self::field( 'user_login', __( 'Email or username', 'wbw-user-accounts' ), 'text', 'required autocomplete="email" autocapitalize="off"' );
		$h .= self::hidden( 'lost' ) . '<button type="submit" class="wbwua-btn is-wide">' . esc_html__( 'Send me the link', 'wbw-user-accounts' ) . '</button>';
		$h .= '<p class="wbwua-alt"><a href="' . esc_url( self::account_url( 'login' ) ) . '">' . esc_html__( '← Back to log in', 'wbw-user-accounts' ) . '</a></p>';
		return self::shell( $h . '</form>' );
	}

	public static function reset_form() {
		$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$login = isset( $_GET['login'] ) ? sanitize_text_field( rawurldecode( wp_unslash( $_GET['login'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$user  = check_password_reset_key( $key, $login );
		if ( is_wp_error( $user ) ) {
			return self::shell( '<div class="wbwua-form"><h2 class="wbwua-h">' . esc_html__( 'This link has expired', 'wbw-user-accounts' ) . '</h2><p class="wbwua-lead">' . esc_html__( 'Password links work once and for a limited time. Ask for a new one below.', 'wbw-user-accounts' ) . '</p><a class="wbwua-btn" href="' . esc_url( self::account_url( 'lost' ) ) . '">' . esc_html__( 'Get a new link', 'wbw-user-accounts' ) . '</a></div>' );
		}
		$h  = '<form class="wbwua-form" method="post" action="' . esc_url( self::account_url( 'reset', array( 'key' => $key, 'login' => rawurlencode( $login ) ) ) ) . '">';
		$h .= '<h2 class="wbwua-h">' . esc_html__( 'Choose a new password', 'wbw-user-accounts' ) . '</h2>';
		$h .= '<input type="hidden" name="key" value="' . esc_attr( $key ) . '"><input type="hidden" name="login" value="' . esc_attr( $login ) . '">';
		$h .= '<input type="text" name="user" value="' . esc_attr( $login ) . '" autocomplete="username" hidden>';
		$h .= self::field( 'pwd', __( 'New password', 'wbw-user-accounts' ), 'password', 'required minlength="8" autocomplete="new-password" data-meter' );
		$h .= '<div class="wbwua-meter" aria-live="polite" hidden><span></span><em></em></div>';
		$h .= self::field( 'pwd2', __( 'Type it again', 'wbw-user-accounts' ), 'password', 'required minlength="8" autocomplete="new-password"' );
		$h .= self::hidden( 'reset' ) . '<button type="submit" class="wbwua-btn is-wide">' . esc_html__( 'Save new password', 'wbw-user-accounts' ) . '</button>';
		return self::shell( $h . '</form>' );
	}

	/** [wbw_account_link]: "Log in · Register" or the photo and "My account" for the header. */
	public static function link( $atts = array() ) {
		$atts = shortcode_atts( array( 'register' => true ), (array) $atts, 'wbw_account_link' );
		wp_enqueue_style( 'wbwua' );
		$h = '<span class="wbwua-link" style="' . self::style() . '">';
		if ( is_user_logged_in() ) {
			$u     = wp_get_current_user();
			$badge = (int) apply_filters( 'wbwua_link_badge', 0, $u->ID );
			$h    .= '<a class="wbwua-link-me" href="' . esc_url( self::account_url() ) . '">' . WBWUA_Core::avatar_html( $u->ID, 28 ) . '<span>' . esc_html( $u->first_name ? $u->first_name : $u->display_name ) . '</span>' . ( $badge ? '<b class="wbwua-badge" aria-label="' . esc_attr( sprintf( /* translators: %d: number */ _n( '%d unread message', '%d unread messages', $badge, 'wbw-user-accounts' ), $badge ) ) . '">' . (int) $badge . '</b>' : '' ) . '</a>';
		} else {
			$h .= '<a class="wbwua-link-in" href="' . esc_url( wp_login_url( is_singular() ? get_permalink() : '' ) ) . '">' . esc_html__( 'Log in', 'wbw-user-accounts' ) . '</a>';
			if ( $atts['register'] && 'false' !== $atts['register'] && get_option( 'users_can_register' ) ) {
				$h .= '<a class="wbwua-link-reg" href="' . esc_url( wp_registration_url() ) . '">' . esc_html__( 'Register', 'wbw-user-accounts' ) . '</a>';
			}
		}
		return $h . '</span>';
	}
}
