<?php
/**
 * Settings, who receives a message, sending, attachments, email alerts and AJAX.
 *
 * @package WBWMessaging
 */

defined( 'ABSPATH' ) || exit;

class WBWMSG_Core {

	const OPTION = 'wbwmsg_settings';

	public static function init() {
		add_action( 'wp_ajax_wbwmsg_send', array( __CLASS__, 'ajax_send' ) );
		add_action( 'wp_ajax_wbwmsg_poll', array( __CLASS__, 'ajax_poll' ) );
		add_action( 'wp_ajax_wbwmsg_file', array( __CLASS__, 'serve_file' ) );
		add_action( 'admin_post_wbwmsg_send', array( __CLASS__, 'post_send' ) );
		add_action( 'admin_post_wbwmsg_thread', array( __CLASS__, 'post_thread_action' ) );
		add_action( 'admin_post_nopriv_wbwmsg_send', array( __CLASS__, 'post_send' ) );
		add_filter( 'wbwua_link_badge', array( __CLASS__, 'badge' ), 10, 2 );
		add_filter( 'wbwua_tabs', array( __CLASS__, 'ua_tab' ), 10, 2 );
	}

	public static function defaults() {
		return array(
			'inbox_page'   => 0,
			'button'       => __( 'Message the agent', 'wbw-messaging' ),
			'prefill'      => __( 'Hello, I am interested in {title} ({code}). Is it still available?', 'wbw-messaging' ),
			'on_property'  => 1,
			'to'           => 'agent', // agent → owner (author) → admin.
			'files'        => 1,
			'max_mb'       => 5,
			'email'        => 1,
			'email_gap'    => 15, // Minutes between emails about one conversation.
			'lead'         => 1,
			'poll'         => 20,
			'per_10min'    => 30,
			'new_per_day'  => 20,
			'hide_contact' => 0,
			'accent'       => '#0e7c66',
		);
	}

	public static function options() {
		return wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
	}

	/* ------------------------------------------------------------ people */

	public static function name( $user_id ) {
		$u = get_userdata( $user_id );
		if ( ! $u ) {
			return __( 'Deleted account', 'wbw-messaging' );
		}
		return $u->display_name ? $u->display_name : $u->user_login;
	}

	public static function avatar( $user_id, $size = 40 ) {
		if ( class_exists( 'WBWUA_Core' ) && method_exists( 'WBWUA_Core', 'avatar_html' ) ) {
			return str_replace( 'wbwua-av', 'wbwmsg-av', WBWUA_Core::avatar_html( $user_id, $size ) );
		}
		if ( get_option( 'show_avatars' ) ) {
			$img = get_avatar( $user_id, $size, '', '', array( 'class' => 'wbwmsg-av' ) );
			if ( $img ) {
				return $img;
			}
		}
		return '<span class="wbwmsg-av is-letter" style="width:' . (int) $size . 'px;height:' . (int) $size . 'px" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( self::name( $user_id ), 0, 1 ) ) ) . '</span>';
	}

	/**
	 * Who answers questions about a property: [user ID, agent post ID].
	 * The agent's own account (WBW Agent and Agency Manager), else the person who
	 * listed the property, else the first administrator.
	 */
	public static function recipient( $property_id ) {
		$agent = 0;
		$user  = 0;
		if ( $property_id && class_exists( 'WBWAG_Core' ) ) {
			$agent = WBWAG_Core::property_agent( $property_id );
			if ( $agent && 'publish' === get_post_status( $agent ) ) {
				$user = absint( get_post_meta( $agent, '_wbwag_user', true ) );
			} else {
				$agent = 0;
			}
		}
		if ( ! $user && $property_id ) {
			$author = (int) get_post_field( 'post_author', $property_id );
			if ( $author && get_userdata( $author ) ) {
				$user = $author;
			}
		}
		if ( ! $user || 'admin' === self::options()['to'] ) {
			$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID', 'orderby' => 'ID' ) );
			$user   = $admins ? (int) $admins[0] : 0;
		}
		return (array) apply_filters( 'wbwmsg_recipient', array( $user, $agent ), $property_id );
	}

	public static function can_see( $thread, $user_id = 0 ) {
		$user_id = $user_id ? $user_id : get_current_user_id();
		return $thread && $user_id && ( (int) $thread['buyer_id'] === $user_id || (int) $thread['owner_id'] === $user_id || user_can( $user_id, 'manage_options' ) );
	}

	/** "buyer" or "owner" side of a conversation for a person ('' = only an admin looking). */
	public static function side( $thread, $user_id ) {
		if ( (int) $thread['buyer_id'] === (int) $user_id ) {
			return 'buyer';
		}
		return (int) $thread['owner_id'] === (int) $user_id ? 'owner' : '';
	}

	public static function other( $thread, $user_id ) {
		return 'buyer' === self::side( $thread, $user_id ) ? (int) $thread['owner_id'] : (int) $thread['buyer_id'];
	}

	/* ------------------------------------------------------------ urls */

	public static function inbox_url( $args = array() ) {
		if ( class_exists( 'WBWUA_Core' ) && function_exists( 'wbwua_licensed' ) && wbwua_licensed() && WBWUA_Core::page_url() ) {
			return WBWUA_Core::page_url( 'messages', $args );
		}
		$page = (int) self::options()['inbox_page'];
		$url  = $page && 'publish' === get_post_status( $page ) ? get_permalink( $page ) : '';
		return $url ? add_query_arg( $args, $url ) : '';
	}

	public static function thread_url( $id ) {
		$url = self::inbox_url( array( 'thread' => (int) $id ) );
		return $url ? $url . '#wbwmsg' : WBWMSG_Admin::url( WBWMSG_Admin::PAGE, array( 'thread' => (int) $id ) );
	}

	public static function file_url( $message_id ) {
		return add_query_arg( array( 'action' => 'wbwmsg_file', 'm' => (int) $message_id, '_wpnonce' => wp_create_nonce( 'wbwmsg_file_' . (int) $message_id ) ), admin_url( 'admin-ajax.php' ) );
	}

	/* ------------------------------------------------------------ sending */

	/**
	 * Sends a message. $d: thread (ID) or property (ID) for a new conversation, text, file (a $_FILES entry).
	 * Returns [thread ID, message ID] or WP_Error.
	 */
	public static function send( $user_id, $d ) {
		$o    = self::options();
		$text = trim( sanitize_textarea_field( (string) ( $d['text'] ?? '' ) ) );
		$text = mb_substr( $text, 0, 3000 );
		$file = ! empty( $d['file']['name'] ) ? $d['file'] : null;
		if ( ! $user_id ) {
			return new WP_Error( 'login', __( 'Please log in to send messages.', 'wbw-messaging' ) );
		}
		if ( '' === $text && ! $file ) {
			return new WP_Error( 'empty', __( 'Please write a message.', 'wbw-messaging' ) );
		}
		if ( ! user_can( $user_id, 'manage_options' ) && WBWMSG_Store::sent_since( $user_id, gmdate( 'Y-m-d H:i:s', time() - 600 ) ) >= (int) $o['per_10min'] ) {
			return new WP_Error( 'flood', __( 'You are sending messages very fast. Please wait a few minutes.', 'wbw-messaging' ) );
		}
		if ( $o['hide_contact'] && ! user_can( $user_id, 'edit_posts' ) ) {
			$text = self::hide_contact( $text );
		}
		$tid = absint( $d['thread'] ?? 0 );
		$new = false;
		if ( $tid ) {
			$thread = WBWMSG_Store::thread( $tid );
			if ( ! $thread || ! self::side( $thread, $user_id ) ) {
				return new WP_Error( 'denied', __( 'This conversation was not found.', 'wbw-messaging' ) );
			}
			if ( 'open' !== $thread['status'] ) {
				return new WP_Error( 'closed', __( 'This conversation is closed.', 'wbw-messaging' ) );
			}
		} else {
			$pid = absint( $d['property'] ?? 0 );
			if ( $pid && ( 'wbw_property' !== get_post_type( $pid ) || 'publish' !== get_post_status( $pid ) ) ) {
				return new WP_Error( 'property', __( 'This property is not available.', 'wbw-messaging' ) );
			}
			list( $owner, $agent ) = self::recipient( $pid );
			if ( ! $owner ) {
				return new WP_Error( 'nobody', __( 'There is nobody to send this message to.', 'wbw-messaging' ) );
			}
			if ( (int) $owner === (int) $user_id ) {
				return new WP_Error( 'self', __( 'This is your own property.', 'wbw-messaging' ) );
			}
			$tid = WBWMSG_Store::find( $pid, $user_id, $owner );
			$thread = $tid ? WBWMSG_Store::thread( $tid ) : null;
			if ( $thread && 'open' !== $thread['status'] ) {
				$tid    = 0;
				$thread = null;
			}
			if ( ! $tid ) {
				if ( ! user_can( $user_id, 'manage_options' ) && WBWMSG_Store::threads_started_since( $user_id, gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) >= (int) $o['new_per_day'] ) {
					return new WP_Error( 'flood', __( 'You started many conversations today. Please try again tomorrow.', 'wbw-messaging' ) );
				}
				$subject = $pid ? get_the_title( $pid ) : __( 'General question', 'wbw-messaging' );
				$tid     = WBWMSG_Store::create_thread( array( 'property_id' => $pid, 'agent_id' => $agent, 'buyer_id' => $user_id, 'owner_id' => $owner, 'subject' => $subject ) );
				$thread  = WBWMSG_Store::thread( $tid );
				$new     = true;
			} else {
				// Asking again from the property page re-opens a conversation the person hid.
				WBWMSG_Store::update_thread( $tid, array( 'buyer_hidden' => 0 ) );
			}
		}
		$stored = array();
		if ( $file ) {
			$stored = self::store_file( $file );
			if ( is_wp_error( $stored ) ) {
				if ( $new ) {
					WBWMSG_Store::delete_thread( $tid );
				}
				return $stored;
			}
		}
		$mid  = WBWMSG_Store::add_message( $tid, $user_id, $text, $stored );
		$side = self::side( $thread, $user_id );
		$to   = 'buyer' === $side ? 'owner' : 'buyer';
		global $wpdb;
		$t = WBWMSG_Store::threads_table();
		$wpdb->query( $wpdb->prepare( "UPDATE $t SET updated = %s, last_text = %s, last_sender = %d, {$to}_unread = {$to}_unread + 1, {$to}_hidden = 0, {$side}_unread = 0 WHERE id = %d", WBWMSG_Store::now(), mb_substr( '' !== $text ? $text : '📎 ' . $stored['name'], 0, 250 ), $user_id, $tid ) ); // phpcs:ignore WordPress.DB
		$thread = WBWMSG_Store::thread( $tid );
		self::notify( $thread, $to, $user_id, '' !== $text ? $text : '📎 ' . $stored['name'] );
		if ( $new ) {
			self::make_lead( $thread, $user_id, $text );
		}
		do_action( 'wbwmsg_sent', $mid, $thread, $user_id, $new );
		return array( $tid, $mid );
	}

	/** Optional: phone numbers and emails in messages from members become "[hidden]". */
	public static function hide_contact( $text ) {
		$text = preg_replace( '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[' . __( 'email hidden', 'wbw-messaging' ) . ']', $text );
		return preg_replace( '/(?<!\d)(\+?\d[\d\s\-().]{7,}\d)(?!\d)/', '[' . __( 'number hidden', 'wbw-messaging' ) . ']', $text );
	}

	private static function store_file( $file ) {
		$o = self::options();
		if ( ! $o['files'] ) {
			return new WP_Error( 'files', __( 'Files cannot be sent here.', 'wbw-messaging' ) );
		}
		if ( ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'upload', __( 'The file could not be uploaded. Please try again.', 'wbw-messaging' ) );
		}
		if ( (int) $file['size'] > (int) $o['max_mb'] * MB_IN_BYTES ) {
			/* translators: %d: megabytes */
			return new WP_Error( 'size', sprintf( __( 'Files can be up to %d MB.', 'wbw-messaging' ), (int) $o['max_mb'] ) );
		}
		$allowed = array(
			'jpg|jpeg' => 'image/jpeg',
			'png'      => 'image/png',
			'webp'     => 'image/webp',
			'pdf'      => 'application/pdf',
		);
		$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $allowed );
		if ( empty( $check['type'] ) || ! in_array( $check['type'], $allowed, true ) ) {
			return new WP_Error( 'type', __( 'You can send photos (JPG, PNG, WebP) and PDF files.', 'wbw-messaging' ) );
		}
		WBWMSG_Store::protect_folder();
		$sub  = wp_generate_password( 20, false, false );
		$dir  = WBWMSG_Store::folder() . '/' . $sub;
		$name = sanitize_file_name( $file['name'] );
		$name = $name ? $name : 'file.' . $check['ext'];
		if ( ! wp_mkdir_p( $dir ) || ! move_uploaded_file( $file['tmp_name'], $dir . '/' . $name ) ) {
			return new WP_Error( 'upload', __( 'The file could not be saved.', 'wbw-messaging' ) );
		}
		return array( 'name' => mb_substr( $name, 0, 190 ), 'path' => $sub . '/' . $name, 'type' => $check['type'], 'size' => (int) $file['size'] );
	}

	/** Attachments are only sent to the two people in the conversation (and admins). */
	public static function serve_file() {
		$mid = isset( $_GET['m'] ) ? absint( $_GET['m'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $mid || ! check_ajax_referer( 'wbwmsg_file_' . $mid, '_wpnonce', false ) ) {
			wp_die( esc_html__( 'This link has expired. Open the conversation again.', 'wbw-messaging' ), '', array( 'response' => 403 ) );
		}
		$m = WBWMSG_Store::message( $mid );
		$t = $m ? WBWMSG_Store::thread( $m['thread_id'] ) : null;
		if ( ! $m || ! self::can_see( $t ) || '' === $m['file_path'] ) {
			wp_die( esc_html__( 'File not found.', 'wbw-messaging' ), '', array( 'response' => 404 ) );
		}
		$path = WBWMSG_Store::folder() . '/' . basename( dirname( $m['file_path'] ) ) . '/' . basename( $m['file_path'] );
		if ( ! is_readable( $path ) ) {
			wp_die( esc_html__( 'File not found.', 'wbw-messaging' ), '', array( 'response' => 404 ) );
		}
		$inline = in_array( $m['file_type'], array( 'image/jpeg', 'image/png', 'image/webp', 'application/pdf' ), true );
		nocache_headers();
		header( 'Content-Type: ' . $m['file_type'] );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) . '; filename="' . rawurlencode( $m['file_name'] ) . '"' );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/* ------------------------------------------------------------ emails and leads */

	private static function notify( $thread, $to_side, $from, $text ) {
		$o = self::options();
		if ( ! $o['email'] ) {
			return;
		}
		$to   = (int) $thread[ $to_side . '_id' ];
		$user = get_userdata( $to );
		if ( ! $user || ! $user->user_email ) {
			return;
		}
		// One email per conversation within the gap, so a quick chat does not fill the inbox.
		if ( time() - (int) $thread[ $to_side . '_emailed' ] < (int) $o['email_gap'] * MINUTE_IN_SECONDS ) {
			return;
		}
		WBWMSG_Store::update_thread( $thread['id'], array( $to_side . '_emailed' => time() ) );
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: 1: sender name, 2: site name */
		$subject = sprintf( __( 'New message from %1$s on %2$s', 'wbw-messaging' ), self::name( $from ), $site );
		$url     = self::thread_url( $thread['id'] );
		$body    = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;color:#0f172a">';
		/* translators: %s: first name */
		$body .= '<p style="font-size:16px">' . esc_html( sprintf( __( 'Hello %s,', 'wbw-messaging' ), $user->first_name ? $user->first_name : $user->display_name ) ) . '</p>';
		/* translators: 1: sender, 2: subject */
		$body .= '<p style="font-size:16px">' . esc_html( sprintf( __( '%1$s sent you a message about "%2$s":', 'wbw-messaging' ), self::name( $from ), $thread['subject'] ) ) . '</p>';
		$body .= '<blockquote style="margin:16px 0;padding:14px 16px;border-left:4px solid ' . esc_attr( $o['accent'] ) . ';background:#f8fafc;font-size:15px;white-space:pre-line">' . esc_html( wp_trim_words( $text, 60 ) ) . '</blockquote>';
		$body .= '<p><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:12px 22px;border-radius:10px;background:' . esc_attr( $o['accent'] ) . ';color:#fff;text-decoration:none;font-weight:bold">' . esc_html__( 'Read and reply', 'wbw-messaging' ) . '</a></p>';
		$body .= '<p style="color:#64748b;font-size:13px">' . esc_html__( 'Please reply on the website, not to this email. For your safety, never send money before you have seen the property.', 'wbw-messaging' ) . '</p></div>';
		wp_mail( $user->user_email, $subject, $body, array( 'Content-Type: text/html; charset=UTF-8' ) );
	}

	private static function make_lead( $thread, $user_id, $text ) {
		if ( ! self::options()['lead'] || ! class_exists( 'WBWIQ_Core' ) ) {
			return;
		}
		$u = get_userdata( $user_id );
		if ( ! $u ) {
			return;
		}
		WBWIQ_Core::create(
			array(
				'name'        => self::name( $user_id ),
				'email'       => $u->user_email,
				'phone'       => (string) get_user_meta( $user_id, 'wbwua_phone', true ),
				'message'     => $text,
				'type'        => 'buy',
				'property_id' => (int) $thread['property_id'],
				'agent_id'    => (int) $thread['agent_id'],
				'source'      => 'other',
				'extra'       => __( 'Started a conversation with WBW Real Estate Messaging.', 'wbw-messaging' ),
			),
			false,
			false
		);
	}

	/* ------------------------------------------------------------ ajax and forms */

	/** Marks a conversation as read for one person. */
	public static function mark_read( $thread, $user_id ) {
		$side = self::side( $thread, $user_id );
		if ( $side && (int) $thread[ $side . '_unread' ] > 0 ) {
			WBWMSG_Store::update_thread( $thread['id'], array( $side . '_unread' => 0 ) );
		}
	}

	public static function message_json( $m, $user_id ) {
		return array(
			'id'   => (int) $m['id'],
			'mine' => (int) $m['sender_id'] === (int) $user_id,
			'html' => WBWMSG_Front::bubble( $m, $user_id ),
		);
	}

	public static function ajax_send() {
		check_ajax_referer( 'wbwmsg', 'nonce' );
		$r = self::send(
			get_current_user_id(),
			array(
				'thread'   => isset( $_POST['thread'] ) ? absint( $_POST['thread'] ) : 0,
				'property' => isset( $_POST['property'] ) ? absint( $_POST['property'] ) : 0,
				'text'     => isset( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized in send().
				'file'     => isset( $_FILES['file'] ) ? $_FILES['file'] : null, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			)
		);
		if ( is_wp_error( $r ) ) {
			wp_send_json_error( array( 'message' => $r->get_error_message() ) );
		}
		$m = WBWMSG_Store::message( $r[1] );
		wp_send_json_success(
			array(
				'thread'  => $r[0],
				'url'     => self::thread_url( $r[0] ),
				'message' => self::message_json( $m, get_current_user_id() ),
			)
		);
	}

	public static function ajax_poll() {
		check_ajax_referer( 'wbwmsg', 'nonce' );
		$uid    = get_current_user_id();
		$tid    = isset( $_POST['thread'] ) ? absint( $_POST['thread'] ) : 0;
		$after  = isset( $_POST['after'] ) ? absint( $_POST['after'] ) : 0;
		$out    = array( 'messages' => array(), 'unread' => WBWMSG_Store::unread( $uid ) );
		$thread = $tid ? WBWMSG_Store::thread( $tid ) : null;
		if ( $thread && self::can_see( $thread ) ) {
			foreach ( WBWMSG_Store::messages( $tid, $after, 50 ) as $m ) {
				$out['messages'][] = self::message_json( $m, $uid );
			}
			if ( $out['messages'] ) {
				self::mark_read( $thread, $uid );
				$out['unread'] = WBWMSG_Store::unread( $uid );
			}
			$out['status'] = $thread['status'];
		}
		wp_send_json_success( $out );
	}

	/** The same as ajax_send for browsers without JavaScript. */
	public static function post_send() {
		check_admin_referer( 'wbwmsg', 'nonce' );
		$pid = isset( $_POST['property'] ) ? absint( $_POST['property'] ) : 0;
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( $pid ? get_permalink( $pid ) : home_url( '/' ) ) );
			exit;
		}
		$r = self::send(
			get_current_user_id(),
			array(
				'thread'   => isset( $_POST['thread'] ) ? absint( $_POST['thread'] ) : 0,
				'property' => $pid,
				'text'     => isset( $_POST['text'] ) ? wp_unslash( $_POST['text'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				'file'     => isset( $_FILES['file'] ) ? $_FILES['file'] : null, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			)
		);
		$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
		if ( is_wp_error( $r ) ) {
			wp_safe_redirect( add_query_arg( 'wbwmsg_err', rawurlencode( $r->get_error_message() ), $back ) );
			exit;
		}
		wp_safe_redirect( self::thread_url( $r[0] ) );
		exit;
	}

	/** Hide (archive), report, close or re-open a conversation. */
	public static function post_thread_action() {
		$tid = isset( $_GET['thread'] ) ? absint( $_GET['thread'] ) : 0;
		$do  = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		check_admin_referer( 'wbwmsg_thread_' . $tid );
		$t   = WBWMSG_Store::thread( $tid );
		$uid = get_current_user_id();
		if ( ! $t || ! self::can_see( $t ) ) {
			wp_die( esc_html__( 'This conversation was not found.', 'wbw-messaging' ) );
		}
		$side = self::side( $t, $uid );
		switch ( $do ) {
			case 'hide':
				if ( $side ) {
					WBWMSG_Store::update_thread( $tid, array( $side . '_hidden' => 1, $side . '_unread' => 0 ) );
				}
				wp_safe_redirect( self::inbox_url( array( 'wbwmsg_msg' => 'hidden' ) ) );
				exit;
			case 'report':
				WBWMSG_Store::update_thread( $tid, array( 'reported' => 1 ) );
				$admin = get_option( 'admin_email' );
				/* translators: %s: conversation subject */
				wp_mail( $admin, sprintf( __( 'A conversation was reported: %s', 'wbw-messaging' ), $t['subject'] ), sprintf( /* translators: 1: name, 2: link */ __( "%1\$s reported a conversation. Please have a look:\n%2\$s", 'wbw-messaging' ), self::name( $uid ), admin_url( 'edit.php?post_type=wbw_property&page=wbwmsg&thread=' . $tid ) ) );
				wp_safe_redirect( self::thread_url( $tid ) . '&wbwmsg_msg=reported' );
				exit;
			case 'close':
			case 'open':
				if ( 'owner' === $side || current_user_can( 'manage_options' ) ) {
					WBWMSG_Store::update_thread( $tid, array( 'status' => 'close' === $do ? 'closed' : 'open' ) );
				}
				break;
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : self::thread_url( $tid ) );
		exit;
	}

	public static function action_url( $tid, $do ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wbwmsg_thread&do=' . $do . '&thread=' . (int) $tid ), 'wbwmsg_thread_' . (int) $tid );
	}

	/* ------------------------------------------------------------ user accounts */

	public static function badge( $count, $user_id ) {
		return (int) $count + WBWMSG_Store::unread( $user_id );
	}

	public static function ua_tab( $tabs, $user ) {
		// The open conversation is read now, so the count in the menu is right straight away.
		$tid = isset( $_GET['thread'] ) ? absint( $_GET['thread'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $tid && isset( $_GET['wbwua'] ) && 'messages' === $_GET['wbwua'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			$t = WBWMSG_Store::thread( $tid );
			if ( $t && self::can_see( $t, $user->ID ) ) {
				self::mark_read( $t, $user->ID );
			}
		}
		$tabs['messages'] = array( __( 'Messages', 'wbw-messaging' ), 'chat', array( 'WBWMSG_Front', 'inbox' ), WBWMSG_Store::unread( $user->ID ) );
		return $tabs;
	}
}
