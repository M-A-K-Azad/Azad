<?php
/**
 * Forms on the page: checks, protection against robots, files that customers send, and e-mails.
 *
 * WBWTV_Plugin::forms() lists them: name => array( fields, call, button, login, consent => false for forms without personal details ).
 * "call" gets the clean values and returns array( 'message' => …, 'url' => …, 'html' => … ) or a WP_Error.
 *
 * @package WBWTV
 */

defined( 'ABSPATH' ) || exit;

class WBWTV_Forms {

	const MAX_FILES = 8;

	/** What the visitor typed and what was wrong, when the page is shown again without JavaScript. */
	private static $back = null;

	public static function init() {
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . 'wbwtv_form', array( __CLASS__, 'ajax' ) );
			add_action( $hook . 'wbwtv_token', array( __CLASS__, 'token' ) );
		}
		add_action( 'admin_post_wbwtv_form', array( __CLASS__, 'plain' ) );
		add_action( 'admin_post_nopriv_wbwtv_form', array( __CLASS__, 'plain' ) );
		add_action( 'admin_post_wbwtv_file', array( __CLASS__, 'send_file' ) );
		add_action( 'admin_post_nopriv_wbwtv_file', array( __CLASS__, 'send_file' ) );
		add_action( 'wbwtv_cron', array( __CLASS__, 'clean_up' ) );
		add_action( 'wp_loaded', array( __CLASS__, 'schedule' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( 'wbwtv_cron' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'wbwtv_cron' );
		}
	}

	private static function form( $name ) {
		$all = WBWTV_Plugin::forms();
		return isset( $all[ $name ] ) ? $all[ $name ] : null;
	}

	/* ------------------------------------------------------------ the form */

	private static function stamp( $time ) {
		return $time . '.' . substr( wp_hash( 'wbwtv|' . $time, 'nonce' ), 0, 20 );
	}

	/**
	 * A form.
	 *
	 * @param string $name   From WBWTV_Plugin::forms().
	 * @param array  $values Values to start with.
	 * @param array  $hidden Extra hidden values: name => value.
	 * @param array  $args   button, class, quiet, sure (a question before sending), before (HTML inside the form, above the fields), after, skip (field keys).
	 */
	public static function render( $name, $values = array(), $hidden = array(), $args = array() ) {
		$form = self::form( $name );
		$dom  = wp_unique_id( 'wbwtv-form-' );
		$back = self::back( $name );
		$out  = '';
		if ( $back && ! empty( $back['message'] ) ) {
			$out .= '<div class="wbwtv-say is-' . ( $back['ok'] ? 'good' : 'bad' ) . '" role="status" id="wbwtv-say" tabindex="-1">' . nl2br( esc_html( $back['message'] ) ) . '</div>' . ( empty( $back['result'] ) ? '' : '<div class="wbwtv-html">' . $back['result'] . '</div>' );
			if ( $back['ok'] && empty( $args['stay'] ) ) {
				return $out;
			}
			$values = array_merge( $values, $back['values'] );
		}
		$wrong = $back ? $back['wrong'] : array();
		$file  = in_array( 'file', wp_list_pluck( $form['fields'], 'type' ), true );
		$out  .= '<form class="wbwtv-form ' . esc_attr( isset( $args['class'] ) ? $args['class'] : '' ) . '" id="' . esc_attr( $dom ) . '" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( $file ? ' enctype="multipart/form-data"' : '' ) . ' data-wbwtv-form>';
		$out  .= '<input type="hidden" name="action" value="wbwtv_form"><input type="hidden" name="wbwtv_form" value="' . esc_attr( $name ) . '"><input type="hidden" name="wbwtv_nonce" value="' . esc_attr( wp_create_nonce( 'wbwtv_form' ) ) . '"><input type="hidden" name="wbwtv_time" value="' . esc_attr( self::stamp( time() ) ) . '"><input type="hidden" name="wbwtv_page" value="' . esc_url( self::page() ) . '">';
		foreach ( $hidden as $key => $v ) {
			$out .= '<input type="hidden" name="wbwtv[' . esc_attr( $key ) . ']" value="' . esc_attr( $v ) . '">';
		}
		$out .= '<p class="wbwtv-extra" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'wbw-trade-in-valuation-estimator' ) . '<input type="text" name="wbwtv_website" value="" tabindex="-1" autocomplete="off"></label></p>';
		$out .= isset( $args['before'] ) ? $args['before'] : '';
		$out .= '<div class="wbwtv-grid">';
		foreach ( $form['fields'] as $key => $f ) {
			if ( isset( $args['skip'] ) && in_array( $key, $args['skip'], true ) ) {
				continue;
			}
			if ( isset( $f['heading'] ) ) {
				$out .= '<h3 class="wbwtv-wide wbwtv-part">' . esc_html( $f['heading'] ) . '</h3>';
			}
			$v    = isset( $values[ $key ] ) ? $values[ $key ] : ( isset( $f['default'] ) ? $f['default'] : '' );
			$out .= WBWTV_Kit::field( $key, $f, $v, 'wbwtv', isset( $wrong[ $key ] ) ? $wrong[ $key ] : '' );
		}
		if ( empty( $form['login'] ) && ! isset( $form['consent'] ) && '' !== (string) WBWTV_Kit::opt( 'consent' ) ) {
			$out .= WBWTV_Kit::field( 'consent', self::consent_field(), '', 'wbwtv', isset( $wrong['consent'] ) ? $wrong['consent'] : '' );
		}
		$out .= '</div>' . ( isset( $args['after'] ) ? $args['after'] : '' );
		$out .= '<div class="wbwtv-acts"><button type="submit" class="wbwtv-btn' . ( empty( $args['quiet'] ) ? '' : ' is-quiet' ) . '"' . ( empty( $args['sure'] ) ? '' : ' data-sure="' . esc_attr( $args['sure'] ) . '"' ) . '>' . esc_html( isset( $args['button'] ) ? $args['button'] : $form['button'] ) . '</button>' . ( isset( $args['more'] ) ? $args['more'] : '' ) . '</div>';
		return $out . '<div class="wbwtv-say" role="status" tabindex="-1" hidden></div></form>';
	}

	/** The page of the form. A form that comes with the answer to another form belongs to the same page. */
	private static function page() {
		$sent = wp_doing_ajax() || doing_action( 'admin_post_wbwtv_form' ) || doing_action( 'admin_post_nopriv_wbwtv_form' );
		return $sent && isset( $_POST['wbwtv_page'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['wbwtv_page'] ) ), home_url( '/' ) ) : WBWTV_Kit::address(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	private static function consent_field() {
		return array( 'type' => 'check', 'label' => __( 'Consent', 'wbw-trade-in-valuation-estimator' ), 'text' => WBWTV_Kit::opt( 'consent' ), 'required' => true, 'wide' => true );
	}

	/** The usual fields for the person who asks. */
	public static function person( $phone_needed = false ) {
		return array(
			'name'  => array( 'type' => 'text', 'label' => __( 'Your name', 'wbw-trade-in-valuation-estimator' ), 'required' => true, 'max' => 100, 'auto' => 'name' ),
			'email' => array( 'type' => 'email', 'label' => __( 'E-mail', 'wbw-trade-in-valuation-estimator' ), 'required' => true ),
			'phone' => array( 'type' => 'tel', 'label' => __( 'Phone', 'wbw-trade-in-valuation-estimator' ), 'required' => $phone_needed ),
		);
	}

	/* ------------------------------------------------------------ sending */

	/** A fresh nonce, so that forms also work on pages that a cache stored. */
	public static function token() {
		nocache_headers();
		wp_send_json( array( 'nonce' => wp_create_nonce( 'wbwtv_form' ), 'time' => self::stamp( time() - 3 ) ) );
	}

	public static function ajax() {
		nocache_headers();
		$r = self::handle();
		if ( is_wp_error( $r ) ) {
			$data = $r->get_error_data();
			wp_send_json( array( 'ok' => false, 'message' => $r->get_error_message(), 'wrong' => is_array( $data ) ? $data : array() ) );
		}
		wp_send_json( array( 'ok' => true ) + $r );
	}

	/** Without JavaScript: back to the page, with the message above the form. */
	public static function plain() {
		$r    = self::handle();
		$page = isset( $_POST['wbwtv_page'] ) ? esc_url_raw( wp_unslash( $_POST['wbwtv_page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- wp_safe_redirect() checks the address.
		$page = wp_validate_redirect( $page, home_url( '/' ) );
		$name = isset( $_POST['wbwtv_form'] ) ? sanitize_key( $_POST['wbwtv_form'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$ok   = ! is_wp_error( $r );
		if ( $ok && ! empty( $r['url'] ) ) {
			wp_safe_redirect( $r['url'] );
			exit;
		}
		$in   = isset( $_POST['wbwtv'] ) && is_array( $_POST['wbwtv'] ) ? map_deep( wp_unslash( $_POST['wbwtv'] ), 'sanitize_textarea_field' ) : array(); // phpcs:ignore
		$key  = wp_generate_password( 20, false );
		$data = $ok ? array() : $r->get_error_data();
		set_transient(
			'wbwtv_back_' . $key,
			array(
				'form'    => $name,
				'ok'      => $ok,
				'message' => $ok ? $r['message'] : $r->get_error_message(),
				'wrong'   => is_array( $data ) ? $data : array(),
				'values'  => $ok ? array() : $in,
				'result'  => $ok && isset( $r['html'] ) ? $r['html'] : '',
			),
			10 * MINUTE_IN_SECONDS
		);
		wp_safe_redirect( add_query_arg( 'wbwtv_back', $key, $page ) . '#wbwtv-say' );
		exit;
	}

	public static function back( $name ) {
		if ( null === self::$back ) {
			$key        = WBWTV_Kit::get( 'wbwtv_back' );
			$saved      = preg_match( '/^[A-Za-z0-9]{20}$/D', $key ) ? get_transient( 'wbwtv_back_' . $key ) : false;
			self::$back = is_array( $saved ) ? $saved : array( 'form' => '' );
		}
		return self::$back['form'] === $name && '' !== $name ? self::$back : null;
	}

	/** Checks everything and calls the plugin. */
	private static function handle() {
		$fail = static function ( $text ) {
			return new WP_Error( 'wbwtv', $text );
		};
		$name = isset( $_POST['wbwtv_form'] ) ? sanitize_key( $_POST['wbwtv_form'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is checked below.
		$form = self::form( $name );
		if ( ! $form ) {
			return $fail( empty( $_POST ) ? __( 'The files are too large for this website.', 'wbw-trade-in-valuation-estimator' ) : __( 'This form does not exist any more. Reload the page.', 'wbw-trade-in-valuation-estimator' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		if ( ! isset( $_POST['wbwtv_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwtv_nonce'] ) ), 'wbwtv_form' ) ) {
			return $fail( __( 'This page was open for a long time. Reload it and send the form again.', 'wbw-trade-in-valuation-estimator' ) );
		}
		$user = get_current_user_id();
		if ( ! empty( $form['login'] ) && ! $user ) {
			return $fail( __( 'Log in first.', 'wbw-trade-in-valuation-estimator' ) );
		}
		$time = isset( $_POST['wbwtv_time'] ) ? sanitize_text_field( wp_unslash( $_POST['wbwtv_time'] ) ) : '';
		$at   = (int) strtok( $time, '.' );
		if ( ! empty( $_POST['wbwtv_website'] ) || ! hash_equals( self::stamp( $at ), $time ) || time() - $at < 2 ) {
			return $fail( __( 'This was sent too fast. Wait a moment and send it again.', 'wbw-trade-in-valuation-estimator' ) );
		}
		$raw    = isset( $_POST['wbwtv'] ) && is_array( $_POST['wbwtv'] ) ? wp_unslash( $_POST['wbwtv'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WBWTV_Kit::clean() checks every field.
		$fields = isset( $form['prepare'] ) ? call_user_func( $form['prepare'], $form['fields'], $raw ) : $form['fields'];
		if ( is_wp_error( $fields ) ) {
			return $fields;
		}
		$check = $fields;
		if ( empty( $form['login'] ) && ! isset( $form['consent'] ) && '' !== (string) WBWTV_Kit::opt( 'consent' ) ) {
			$check['consent'] = self::consent_field();
		}
		$values = array();
		$wrong  = array();
		foreach ( $check as $key => $f ) {
			if ( 'file' === $f['type'] ) {
				$files = self::incoming( $key, $f );
				if ( is_wp_error( $files ) ) {
					$wrong[ $key ] = $files->get_error_message();
				} elseif ( ! $files && ! empty( $f['required'] ) ) {
					$wrong[ $key ] = __( 'Please add a file.', 'wbw-trade-in-valuation-estimator' );
				}
				continue;
			}
			$v = WBWTV_Kit::clean( $f, isset( $raw[ $key ] ) ? $raw[ $key ] : '' );
			if ( is_wp_error( $v ) ) {
				$wrong[ $key ] = $v->get_error_message();
			} elseif ( ! empty( $f['required'] ) && ( '' === $v || array() === $v || ( 'check' === $f['type'] && ! $v ) ) ) {
				$wrong[ $key ] = 'check' === $f['type'] ? __( 'Please tick this.', 'wbw-trade-in-valuation-estimator' ) : __( 'Please fill this in.', 'wbw-trade-in-valuation-estimator' );
			}
			$values[ $key ] = is_wp_error( $v ) ? '' : $v;
		}
		if ( ! $wrong && isset( $form['check'] ) ) {
			$wrong = (array) call_user_func( $form['check'], $values, $raw );
		}
		if ( $wrong ) {
			return new WP_Error( 'wbwtv', __( 'Some details need your attention.', 'wbw-trade-in-valuation-estimator' ), array_map( 'strval', $wrong ) );
		}
		if ( ! self::allowed( empty( $form['login'] ) ? '' : 'u' . $user ) ) {
			return $fail( __( 'Many messages came from this connection. Please try again in an hour.', 'wbw-trade-in-valuation-estimator' ) );
		}
		unset( $values['consent'] );
		$stored = array();
		foreach ( $fields as $key => $f ) {
			if ( 'file' === $f['type'] ) {
				$list = self::store_files( self::incoming( $key, $f ) );
				if ( is_wp_error( $list ) ) {
					foreach ( $stored as $s ) {
						self::remove_files( $s );
					}
					return $list;
				}
				$stored[ $key ] = $list;
				$values[ $key ] = $list;
			}
		}
		$r = call_user_func( $form['call'], $values, $raw );
		if ( is_wp_error( $r ) ) {
			foreach ( $stored as $s ) {
				self::remove_files( $s );
			}
		}
		return $r;
	}

	/** Not too many from one connection. Only a scrambled form of the address is kept, for one hour. */
	private static function allowed( $who ) {
		$max = $who ? 300 : max( 1, (int) ( WBWTV_Kit::opt( 'hourly' ) ? WBWTV_Kit::opt( 'hourly' ) : 10 ) );
		$ip  = $who ? $who : ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		$key = 'wbwtv_n_' . substr( wp_hash( $ip . gmdate( 'YmdH' ) ), 0, 24 );
		$n   = (int) get_transient( $key );
		if ( $n >= $max ) {
			return false;
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		return true;
	}

	/* ------------------------------------------------------------ files */

	/** The files of one field, checked: list of array( tmp, name, ext, type ). */
	private static function incoming( $key, $f ) {
		$box = 'wbwtv_' . $key;
		if ( empty( $_FILES[ $box ]['name'] ) || ! is_array( $_FILES[ $box ]['name'] ) ) { // phpcs:ignore
			return array();
		}
		$all  = $_FILES[ $box ]; // phpcs:ignore -- every part is checked below.
		$mb   = isset( $f['mb'] ) ? $f['mb'] : 5;
		$many = ! empty( $f['many'] ) ? ( is_int( $f['many'] ) ? $f['many'] : self::MAX_FILES ) : 1;
		$ok   = array_intersect_key( array( 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf' ), array_flip( WBWTV_Kit::file_types( $f ) ) );
		$out  = array();
		foreach ( $all['name'] as $i => $name ) {
			if ( UPLOAD_ERR_NO_FILE === (int) $all['error'][ $i ] ) {
				continue;
			}
			$name = sanitize_file_name( (string) $name );
			if ( in_array( (int) $all['error'][ $i ], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) || (int) $all['size'][ $i ] > $mb * MB_IN_BYTES ) {
				/* translators: 1: name of a file, 2: number of megabytes */
				return new WP_Error( 'wbwtv', sprintf( __( '%1$s is larger than %2$s MB.', 'wbw-trade-in-valuation-estimator' ), $name, $mb ) );
			}
			if ( UPLOAD_ERR_OK !== (int) $all['error'][ $i ] || ! is_uploaded_file( $all['tmp_name'][ $i ] ) ) {
				return new WP_Error( 'wbwtv', __( 'A file did not arrive. Try again.', 'wbw-trade-in-valuation-estimator' ) );
			}
			$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
			$real = function_exists( 'mime_content_type' ) ? mime_content_type( $all['tmp_name'][ $i ] ) : '';
			$head = (string) file_get_contents( $all['tmp_name'][ $i ], false, null, 0, 5 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$fits = isset( $ok[ $ext ] ) && ( 'pdf' === $ext ? '%PDF-' === $head : (bool) @getimagesize( $all['tmp_name'][ $i ] ) ) && ( ! $real || $real === $ok[ $ext ] ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( ! $fits ) {
				/* translators: 1: name of a file, 2: kinds of files */
				return new WP_Error( 'wbwtv', sprintf( __( '%1$s cannot be used. Allowed: %2$s.', 'wbw-trade-in-valuation-estimator' ), $name, strtoupper( implode( ', ', array_diff( array_keys( $ok ), array( 'jpeg' ) ) ) ) ) );
			}
			$out[] = array( 'tmp' => $all['tmp_name'][ $i ], 'name' => mb_substr( $name, -80 ), 'ext' => $ext, 'type' => $ok[ $ext ] );
		}
		if ( count( $out ) > $many ) {
			/* translators: %s: number of files */
			return new WP_Error( 'wbwtv', sprintf( _n( 'Add only %s file.', 'Add up to %s files.', $many, 'wbw-trade-in-valuation-estimator' ), number_format_i18n( $many ) ) );
		}
		return $out;
	}

	/** A folder with a name nobody can guess, closed to the web where the server allows it. */
	private static function folder() {
		$name = get_option( 'wbwtv_folder' );
		if ( ! is_string( $name ) || ! preg_match( '/^wbwtv-[a-zA-Z0-9]{24}$/D', $name ) ) {
			$name = 'wbwtv-' . wp_generate_password( 24, false );
			update_option( 'wbwtv_folder', $name, false );
		}
		$up  = wp_upload_dir( null, false );
		$dir = trailingslashit( $up['basedir'] ) . $name;
		if ( ! is_dir( $dir ) && wp_mkdir_p( $dir ) ) {
			file_put_contents( $dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			file_put_contents( $dir . '/index.php', "<?php // Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		return $dir;
	}

	private static function store_files( $files ) {
		$out = array();
		foreach ( (array) $files as $f ) {
			$as = wp_generate_password( 32, false ) . '.' . $f['ext'];
			if ( ! move_uploaded_file( $f['tmp'], self::folder() . '/' . $as ) ) { // phpcs:ignore Generic.PHP.ForbiddenFunctions
				self::remove_files( $out );
				return new WP_Error( 'wbwtv', __( 'A file could not be saved. Try again without it.', 'wbw-trade-in-valuation-estimator' ) );
			}
			$out[] = array( 'file' => $as, 'name' => $f['name'], 'type' => $f['type'] );
		}
		return $out;
	}

	private static function path( $file ) {
		return preg_match( '/^[A-Za-z0-9]{32}\.(jpe?g|png|webp|pdf)$/D', (string) $file ) ? self::folder() . '/' . $file : '';
	}

	public static function remove_files( $list ) {
		foreach ( is_array( $list ) ? $list : array() as $f ) {
			$path = isset( $f['file'] ) ? self::path( $f['file'] ) : '';
			if ( $path && is_file( $path ) ) {
				wp_delete_file( $path );
			}
		}
	}

	/**
	 * Links to the files of an entry. Only the owner of the entry and editors can open them.
	 * With $secret, the secret address of a report opens them too; the plugin checks it in the filter wbwtv_file_ok.
	 */
	public static function file_links( $id, $key, $secret = '' ) {
		$list = WBWTV_Records::get( $id, $key );
		$out  = '';
		foreach ( is_array( $list ) ? $list : array() as $i => $f ) {
			$url  = admin_url( 'admin-post.php?action=wbwtv_file&id=' . $id . '&field=' . $key . '&n=' . $i );
			$url  = $secret ? add_query_arg( 'k', $secret, $url ) : wp_nonce_url( $url, 'wbwtv_file' );
			$pic  = 0 === strpos( $f['type'], 'image/' ) ? '<img src="' . esc_url( $url ) . '" alt="" loading="lazy">' : '<span class="wbwtv-doc" aria-hidden="true">PDF</span>';
			$out .= '<li><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . $pic . '<span>' . esc_html( $f['name'] ) . '</span></a></li>';
		}
		return $out ? '<ul class="wbwtv-files">' . $out . '</ul>' : '';
	}

	public static function send_file() {
		$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked below.
		$free = (bool) apply_filters( 'wbwtv_file_ok', false, $id );
		if ( ! $free ) {
			if ( ! is_user_logged_in() ) {
				auth_redirect();
			}
			check_admin_referer( 'wbwtv_file' );
		}
		$key  = isset( $_GET['field'] ) ? sanitize_key( $_GET['field'] ) : '';
		$n    = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0;
		$post = get_post( $id );
		$t    = $post ? WBWTV_Records::type( $post->post_type ) : null;
		$list = $t && isset( $t['fields'][ $key ] ) && 'file' === $t['fields'][ $key ]['type'] ? WBWTV_Records::get( $id, $key ) : array();
		$own  = $t && ! empty( $t['owned'] ) && (int) $post->post_author === get_current_user_id();
		$path = isset( $list[ $n ] ) ? self::path( $list[ $n ]['file'] ) : '';
		if ( ( ! $free && ! $own && ! current_user_can( 'edit_others_posts' ) ) || ! $path || ! is_file( $path ) ) {
			wp_die( esc_html__( 'This file is not available.', 'wbw-trade-in-valuation-estimator' ), 404 );
		}
		nocache_headers();
		header( 'Content-Type: ' . $list[ $n ]['type'] );
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox" );
		header( 'Content-Disposition: ' . ( 'application/pdf' === $list[ $n ]['type'] ? 'attachment' : 'inline' ) . '; filename="' . str_replace( '"', '', sanitize_file_name( $list[ $n ]['name'] ) ) . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/* ------------------------------------------------------------ e-mail and privacy */

	/** Tells the team, and the customer when that is switched on. */
	public static function announce( $id, $what, $rows, $email = '', $copy_subject = '', $copy_text = '' ) {
		$edit = admin_url( 'post.php?action=edit&post=' . $id );
		WBWTV_Kit::mail(
			WBWTV_Kit::team(),
			/* translators: {site} is replaced by the name of the website */
			$what . ' – {site}',
			WBWTV_Kit::lines( $rows ) . "\n" . __( 'Open it:', 'wbw-trade-in-valuation-estimator' ) . ' ' . $edit . "\n",
			array(),
			$email
		);
		if ( $email && WBWTV_Kit::opt( 'send_copy' ) && $copy_subject ) {
			WBWTV_Kit::mail( $email, $copy_subject, $copy_text . "\n\n" . WBWTV_Kit::lines( $rows ) . "\n{site}\n{url}\n" );
		}
	}

	/** Fields for an answer that is written in the dashboard. saved() of the plugin calls answer(). */
	public static function answer_fields() {
		return array(
			'reply'      => array( 'type' => 'area', 'label' => __( 'Answer to the customer', 'wbw-trade-in-valuation-estimator' ), 'group' => 'answer' ),
			'send_reply' => array( 'type' => 'check', 'label' => __( 'Send', 'wbw-trade-in-valuation-estimator' ), 'text' => __( 'E-mail this answer to the customer when I save', 'wbw-trade-in-valuation-estimator' ), 'group' => 'answer' ),
			'replied'    => array( 'type' => 'date', 'label' => __( 'Answered on', 'wbw-trade-in-valuation-estimator' ), 'group' => 'answer', 'help' => __( 'Filled in when the answer is sent.', 'wbw-trade-in-valuation-estimator' ) ),
		);
	}

	/** Sends the answer once, when the box is ticked. Returns what the dashboard says about it. */
	public static function answer( $id, $v, $subject, $rows = array() ) {
		if ( empty( $v['send_reply'] ) ) {
			return '';
		}
		WBWTV_Records::set( $id, 'send_reply', 0 );
		if ( empty( $v['reply'] ) || empty( $v['email'] ) ) {
			return __( 'Nothing was sent: write an answer and check the e-mail address first.', 'wbw-trade-in-valuation-estimator' );
		}
		$team = WBWTV_Kit::team();
		/* translators: %s: name of the customer */
		$text = sprintf( __( 'Hello %s,', 'wbw-trade-in-valuation-estimator' ), $v['name'] ) . "\n\n" . $v['reply'] . "\n\n" . WBWTV_Kit::lines( $rows ) . "\n" . get_bloginfo( 'name' ) . "\n" . home_url( '/' ) . "\n";
		if ( ! WBWTV_Kit::mail( $v['email'], $subject, $text, array(), $team[0] ) ) {
			return __( 'The answer is saved, but this website could not send the e-mail.', 'wbw-trade-in-valuation-estimator' );
		}
		WBWTV_Records::set( $id, 'replied', WBWTV_Kit::today() );
		$fields = WBWTV_Records::type( get_post_type( $id ) )['fields'];
		if ( isset( $v['status'], $fields['status']['options']['answered'] ) && 'new' === $v['status'] ) {
			WBWTV_Records::set( $id, 'status', 'answered' );
		}
		/* translators: %s: e-mail address */
		return sprintf( __( 'Your answer was sent to %s.', 'wbw-trade-in-valuation-estimator' ), $v['email'] );
	}

	private static function private_types() {
		return array_filter(
			WBWTV_Plugin::types(),
			static function ( $t ) {
				return empty( $t['public'] ) && isset( $t['fields']['email'] );
			}
		);
	}

	/** Deletes old messages when the owner chose a number of months. */
	public static function clean_up() {
		$months = (int) WBWTV_Kit::opt( 'keep_months' );
		if ( $months < 1 || ! self::private_types() ) {
			return;
		}
		$ids = get_posts( array( 'post_type' => array_keys( self::private_types() ), 'post_status' => array( 'publish', 'draft', 'trash' ), 'numberposts' => 200, 'fields' => 'ids', 'date_query' => array( array( 'before' => $months . ' months ago' ) ) ) );
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
	}

	private static function by_email( $email ) {
		return self::private_types() ? get_posts( array( 'post_type' => array_keys( self::private_types() ), 'post_status' => 'any', 'numberposts' => 500, 'fields' => 'ids', 'meta_key' => '_wbwtv_email', 'meta_value' => $email ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	public static function exporters( $list ) {
		$list['wbw-trade-in-valuation-estimator'] = array(
			'exporter_friendly_name' => 'WBW Trade-In Valuation Estimator',
			'callback'               => static function ( $email ) {
				$out = array();
				foreach ( self::by_email( $email ) as $id ) {
					$data = array();
					foreach ( WBWTV_Records::rows( $id ) as $label => $text ) {
						$data[] = array( 'name' => $label, 'value' => $text );
					}
					$out[] = array( 'group_id' => 'wbwtv', 'group_label' => 'WBW Trade-In Valuation Estimator', 'item_id' => 'wbwtv-' . $id, 'data' => $data );
				}
				return array( 'data' => $out, 'done' => true );
			},
		);
		return $list;
	}

	public static function erasers( $list ) {
		$list['wbw-trade-in-valuation-estimator'] = array(
			'eraser_friendly_name' => 'WBW Trade-In Valuation Estimator',
			'callback'             => static function ( $email ) {
				$n = 0;
				foreach ( self::by_email( $email ) as $id ) {
					$n += wp_delete_post( $id, true ) ? 1 : 0;
				}
				return array( 'items_removed' => $n, 'items_retained' => false, 'messages' => array(), 'done' => true );
			},
		);
		return $list;
	}
}
