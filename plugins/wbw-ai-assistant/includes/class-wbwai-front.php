<?php
/**
 * Front end: the chat widget, the [wbw_ai_assistant] shortcode and the REST endpoints it talks to.
 *
 * @package WBWAIAssistant
 */

defined( 'ABSPATH' ) || exit;

class WBWAI_Front {

	const NS = 'wbwai/v1';

	private static $inline = false;

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue' ) );
		add_shortcode( 'wbw_ai_assistant', array( __CLASS__, 'shortcode' ) );
		foreach ( array( 'save_post_wbw_property', 'created_term', 'edited_term', 'delete_term' ) as $h ) {
			add_action( $h, array( 'WBWAI_Tools', 'flush_facts' ) );
		}
		add_action( 'update_option_' . WBWAI_Core::OPTION, array( 'WBWAI_Tools', 'flush_facts' ) );
	}

	/* ------------------------------------------------------------ widget */

	private static function should_show() {
		$o = WBWAI_Core::options();
		if ( ! $o['enabled'] || is_admin() || is_customize_preview() ) {
			return false;
		}
		if ( ! $o['guests'] && ! is_user_logged_in() ) {
			return false;
		}
		$exclude = array_filter( array_map( 'absint', explode( ',', (string) $o['exclude'] ) ) );
		if ( $exclude && is_singular() && in_array( (int) get_queried_object_id(), $exclude, true ) ) {
			return false;
		}
		if ( 'shortcode' === $o['show_on'] ) {
			return false;
		}
		if ( 'properties' === $o['show_on'] ) {
			return is_singular( 'wbw_property' ) || is_post_type_archive( 'wbw_property' ) || is_tax( array( 'wbw_property_type', 'wbw_property_purpose', 'wbw_property_status', 'wbw_property_location', 'wbw_property_amenity' ) );
		}
		return true;
	}

	public static function maybe_enqueue() {
		if ( self::should_show() ) {
			self::enqueue( false );
		}
	}

	public static function enqueue( $inline ) {
		$o = WBWAI_Core::options();
		wp_enqueue_style( 'wbwai-chat', WBWAI_URL . 'assets/chat.css', array(), WBWAI_VERSION );
		if ( wp_script_is( 'wbwai-chat', 'enqueued' ) ) {
			return;
		}
		wp_enqueue_script( 'wbwai-chat', WBWAI_URL . 'assets/chat.js', array(), WBWAI_VERSION, true );
		$user = wp_get_current_user();
		$pid  = is_singular( 'wbw_property' ) ? (int) get_queried_object_id() : 0;
		$sugg = array_values( array_filter( array_map( 'trim', explode( "\n", (string) $o['suggestions'] ) ) ) );
		wp_localize_script(
			'wbwai-chat',
			'wbwaiCfg',
			array(
				'rest'        => esc_url_raw( rest_url( self::NS . '/' ) ),
				'nonce'       => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'name'        => $o['name'],
				'welcome'     => $o['welcome'],
				'suggestions' => array_slice( $sugg, 0, 6 ),
				'disclosure'  => 'none' === WBWAI_Core::active_provider() ? '' : $o['disclosure'],
				'accent'      => sanitize_hex_color( $o['accent'] ) ? sanitize_hex_color( $o['accent'] ) : '#0e7c66',
				'position'    => 'left' === $o['position'] ? 'left' : 'right',
				'askConsent'  => 'consent' === $o['store'],
				'leadForm'    => $o['lead_form'] && class_exists( 'WBWIQ_Core' ),
				'leadConsent' => $o['lead_consent'],
				'maxChars'    => (int) $o['max_chars'],
				'pid'         => $pid,
				'inline'      => (bool) $inline,
				'user'        => $user->ID ? array(
					'name'  => $user->display_name,
					'email' => $user->user_email,
				) : null,
				'privacy'     => get_privacy_policy_url(),
				'i18n'        => array(
					'open'        => __( 'Chat with us', 'wbw-ai-assistant' ),
					'close'       => __( 'Close chat', 'wbw-ai-assistant' ),
					'placeholder' => __( 'Type your question…', 'wbw-ai-assistant' ),
					'send'        => __( 'Send', 'wbw-ai-assistant' ),
					'clear'       => __( 'Start a new chat', 'wbw-ai-assistant' ),
					'typing'      => __( 'Searching our listings…', 'wbw-ai-assistant' ),
					'error'       => __( 'Sorry, something went wrong. Please try again.', 'wbw-ai-assistant' ),
					'retry'       => __( 'Try again', 'wbw-ai-assistant' ),
					'offline'     => __( 'You seem to be offline. Check your connection and try again.', 'wbw-ai-assistant' ),
					'view'        => __( 'View', 'wbw-ai-assistant' ),
					'call'        => __( 'Call', 'wbw-ai-assistant' ),
					'whatsapp'    => __( 'WhatsApp', 'wbw-ai-assistant' ),
					'form'        => __( 'Leave my details', 'wbw-ai-assistant' ),
					'consentQ'    => __( 'May we save this chat so our team can follow up and improve answers? You can say no and keep chatting.', 'wbw-ai-assistant' ),
					'yes'         => __( 'Yes, save it', 'wbw-ai-assistant' ),
					'no'          => __( 'No thanks', 'wbw-ai-assistant' ),
					'privacy'     => __( 'Privacy policy', 'wbw-ai-assistant' ),
					'leadTitle'   => __( 'Send your details to our team', 'wbw-ai-assistant' ),
					'leadName'    => __( 'Your name', 'wbw-ai-assistant' ),
					'leadPhone'   => __( 'Phone', 'wbw-ai-assistant' ),
					'leadEmail'   => __( 'Email', 'wbw-ai-assistant' ),
					'leadMsg'     => __( 'Message', 'wbw-ai-assistant' ),
					'leadSend'    => __( 'Send details', 'wbw-ai-assistant' ),
					'leadNeed'    => __( 'Please add your name and a phone number or email.', 'wbw-ai-assistant' ),
					'leadOk'      => __( 'Thank you! Our team has your details and will contact you soon.', 'wbw-ai-assistant' ),
					'tooLong'     => __( 'Please keep your message shorter.', 'wbw-ai-assistant' ),
					'aboutPage'   => __( 'Ask about this property', 'wbw-ai-assistant' ),
				),
			)
		);
		$accent = sanitize_hex_color( $o['accent'] ) ? sanitize_hex_color( $o['accent'] ) : '#0e7c66';
		wp_add_inline_style( 'wbwai-chat', '.wbwai{--wbwai-accent:' . $accent . '}' );
	}

	public static function shortcode() {
		if ( ! WBWAI_Core::opt( 'enabled' ) ) {
			return '';
		}
		self::enqueue( true );
		if ( self::$inline ) {
			return '';
		}
		self::$inline = true;
		return '<div class="wbwai-inline-host" data-wbwai-inline></div>';
	}

	/* ------------------------------------------------------------ REST */

	public static function routes() {
		register_rest_route(
			self::NS,
			'/chat',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'chat' ),
				'permission_callback' => array( __CLASS__, 'can_chat' ),
			)
		);
		register_rest_route(
			self::NS,
			'/lead',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'lead' ),
				'permission_callback' => array( __CLASS__, 'can_chat' ),
			)
		);
		register_rest_route(
			self::NS,
			'/event',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'event' ),
				'permission_callback' => array( __CLASS__, 'can_chat' ),
			)
		);
	}

	/** Anyone may chat (the endpoint is public by design); limits below stop abuse. */
	public static function can_chat() {
		$o = WBWAI_Core::options();
		return (bool) $o['enabled'] && ( $o['guests'] || is_user_logged_in() );
	}

	/** Short burst limit per visitor, on top of the daily limit. */
	private static function burst( $what, $max, $window ) {
		$k = 'wbwai_' . $what . '_' . WBWAI_Core::visitor();
		$n = (int) get_transient( $k );
		if ( $n >= $max ) {
			return false;
		}
		set_transient( $k, $n + 1, $window );
		return true;
	}

	private static function clean_history( $raw ) {
		$out = array();
		if ( ! is_array( $raw ) ) {
			return $out;
		}
		foreach ( array_slice( $raw, -12 ) as $m ) {
			if ( ! is_array( $m ) ) {
				continue;
			}
			$role = ( $m['role'] ?? '' ) === 'assistant' ? 'assistant' : 'user';
			$text = trim( mb_substr( sanitize_textarea_field( (string) ( $m['text'] ?? '' ) ), 0, 2000 ) );
			if ( '' === $text ) {
				continue;
			}
			// Keep turns alternating: merge two in a row from the same side.
			$last = count( $out ) - 1;
			if ( $last >= 0 && $out[ $last ]['role'] === $role ) {
				$out[ $last ]['text'] .= "\n" . $text;
			} else {
				$out[] = array(
					'role' => $role,
					'text' => $text,
				);
			}
		}
		// The conversation sent to the AI must start with the visitor.
		while ( $out && 'assistant' === $out[0]['role'] ) {
			array_shift( $out );
		}
		return $out;
	}

	private static function token( $t ) {
		return preg_match( '/^[a-zA-Z0-9]{32}$/', (string) $t ) ? (string) $t : wp_generate_password( 32, false, false );
	}

	public static function chat( WP_REST_Request $req ) {
		$o   = WBWAI_Core::options();
		$msg = trim( sanitize_textarea_field( (string) $req->get_param( 'message' ) ) );
		if ( '' === $msg ) {
			return new WP_Error( 'wbwai_empty', __( 'Please type a message.', 'wbw-ai-assistant' ), array( 'status' => 400 ) );
		}
		if ( mb_strlen( $msg ) > max( 50, (int) $o['max_chars'] ) ) {
			return new WP_Error( 'wbwai_long', __( 'Please keep your message shorter.', 'wbw-ai-assistant' ), array( 'status' => 400 ) );
		}
		if ( ! self::burst( 'b', 8, MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'wbwai_slow', __( 'You are sending messages very quickly. Please wait a moment.', 'wbw-ai-assistant' ), array( 'status' => 429 ) );
		}
		$token   = self::token( $req->get_param( 'token' ) );
		$history = self::clean_history( $req->get_param( 'history' ) );
		$turns   = count( wp_list_filter( $history, array( 'role' => 'user' ) ) );
		$limit   = WBWAI_Core::limit_reached( $turns );
		if ( $limit ) {
			$texts = array(
				'chat'  => __( 'This chat has reached its length limit. Start a new chat, or leave your details and our team will help you.', 'wbw-ai-assistant' ),
				'day'   => __( 'You have reached today\'s message limit. Leave your details or contact our team directly – we are happy to help.', 'wbw-ai-assistant' ),
				'month' => __( 'The assistant is resting for now. Please contact our team directly – we are happy to help.', 'wbw-ai-assistant' ),
			);
			return rest_ensure_response(
				array(
					'token'   => $token,
					'text'    => $texts[ $limit ],
					'cards'   => array(),
					'actions' => self::actions_payload( array( 'handoff' ), 0 ),
					'limit'   => $limit,
				)
			);
		}

		$pid = absint( $req->get_param( 'pid' ) );
		if ( $pid && ( 'wbw_property' !== get_post_type( $pid ) || 'publish' !== get_post_status( $pid ) ) ) {
			$pid = 0;
		}
		WBWAI_Tools::reset();
		WBWAI_Tools::$current = $pid;

		$provider = WBWAI_Core::active_provider();
		$in       = 0;
		$out      = 0;
		$text     = '';
		if ( 'none' !== $provider ) {
			$send   = $history;
			$ctx    = $pid ? "\n\n[Context: the visitor is on the page of property #" . $pid . ' "' . wp_strip_all_tags( get_the_title( $pid ) ) . '".]' : '';
			$send[] = array(
				'role' => 'user',
				'text' => $msg . $ctx,
			);
			$r      = WBWAI_Providers::answer( $send, $provider );
			$in     = $r['in'];
			$out    = $r['out'];
			if ( $r['refused'] ) {
				WBWAI_Tools::$actions[] = 'handoff';
				$text                   = __( 'Sorry, I can\'t help with that here. Our team will be happy to help you directly.', 'wbw-ai-assistant' );
			} elseif ( $r['ok'] ) {
				$text = $r['text'];
			} else {
				// The AI is unavailable: log it for the admin and answer with Smart Search instead.
				WBWAI_Core::log_error( $provider, $r['error'] );
				WBWAI_Tools::reset();
				$text     = WBWAI_Tools::smart_answer( $msg );
				$provider = 'none';
			}
		} else {
			$text = WBWAI_Tools::smart_answer( $msg );
		}
		if ( '' === trim( $text ) ) {
			$text = WBWAI_Tools::$cards ? __( 'Here is what I found on our website.', 'wbw-ai-assistant' ) : __( 'Could you tell me a bit more about what you are looking for?', 'wbw-ai-assistant' );
		}
		$text = wp_strip_all_tags( $text );
		WBWAI_Core::count_message( $provider, $in, $out );

		$cards = array();
		foreach ( array_slice( WBWAI_Tools::$cards, 0, 6 ) as $id ) {
			$c = WBWAI_Tools::card( $id );
			if ( $c ) {
				$cards[] = $c;
			}
		}

		if ( WBWAI_Core::may_store( (bool) $req->get_param( 'consent' ) ) ) {
			$row  = WBWAI_Core::get_chat( $token );
			$prev = $row ? json_decode( (string) $row->messages, true ) : null;
			$all  = is_array( $prev ) ? $prev : array_map(
				static function ( $m ) {
					return $m + array( 't' => 0 );
				},
				$history
			);
			$all[] = array(
				'role' => 'user',
				'text' => $msg,
				't'    => time(),
			);
			$all[] = array(
				'role'  => 'assistant',
				'text'  => $text,
				't'     => time(),
				'cards' => wp_list_pluck( $cards, 'id' ),
			);
			WBWAI_Core::save_chat(
				$token,
				array_slice( $all, -200 ),
				array(
					'page'        => esc_url_raw( (string) $req->get_param( 'page' ) ),
					'property_id' => $pid,
					'provider'    => $provider,
					'tokens_in'   => $in,
					'tokens_out'  => $out,
					'handoff'     => in_array( 'handoff', WBWAI_Tools::$actions, true ) ? 1 : 0,
				)
			);
		}

		return rest_ensure_response(
			array(
				'token'   => $token,
				'text'    => $text,
				'cards'   => $cards,
				'actions' => self::actions_payload( WBWAI_Tools::$actions, $pid ),
				'ai'      => 'none' !== $provider,
			)
		);
	}

	/** Turns tool actions into what the widget shows: contact buttons and/or the enquiry form. */
	private static function actions_payload( $actions, $pid ) {
		$out = array();
		$lpid = 0;
		$note = '';
		foreach ( $actions as $a ) {
			if ( 0 === strpos( $a, 'lead_pid:' ) ) {
				$lpid = (int) substr( $a, 9 );
			} elseif ( 0 === strpos( $a, 'lead_note:' ) ) {
				$note = substr( $a, 10 );
			}
		}
		if ( in_array( 'handoff', $actions, true ) ) {
			$out['handoff'] = array(
				'text'     => WBWAI_Core::opt( 'handoff_text' ),
				'contacts' => WBWAI_Tools::contacts( $lpid ? $lpid : $pid ),
			);
		}
		if ( in_array( 'lead', $actions, true ) && WBWAI_Core::opt( 'lead_form' ) && class_exists( 'WBWIQ_Core' ) ) {
			$out['lead'] = array(
				'pid'   => $lpid ? $lpid : $pid,
				'title' => ( $lpid || $pid ) ? html_entity_decode( get_the_title( $lpid ? $lpid : $pid ), ENT_QUOTES ) : '',
				'note'  => $note,
			);
		}
		return (object) $out;
	}

	public static function lead( WP_REST_Request $req ) {
		if ( ! WBWAI_Core::opt( 'lead_form' ) || ! class_exists( 'WBWIQ_Core' ) ) {
			return new WP_Error( 'wbwai_noform', __( 'The enquiry form is not available.', 'wbw-ai-assistant' ), array( 'status' => 400 ) );
		}
		if ( ! self::burst( 'l', 5, HOUR_IN_SECONDS ) ) {
			return new WP_Error( 'wbwai_slow', __( 'Too many enquiries. Please try again later or call us.', 'wbw-ai-assistant' ), array( 'status' => 429 ) );
		}
		// Honeypot: real visitors never fill this hidden field.
		if ( '' !== (string) $req->get_param( 'website' ) ) {
			return rest_ensure_response( array( 'ok' => true ) );
		}
		$name  = sanitize_text_field( (string) $req->get_param( 'name' ) );
		$phone = sanitize_text_field( (string) $req->get_param( 'phone' ) );
		$email = sanitize_email( (string) $req->get_param( 'email' ) );
		if ( '' === $name || ( '' === $phone && ! is_email( $email ) ) ) {
			return new WP_Error( 'wbwai_need', __( 'Please add your name and a phone number or email.', 'wbw-ai-assistant' ), array( 'status' => 400 ) );
		}
		if ( trim( (string) WBWAI_Core::opt( 'lead_consent' ) ) && ! $req->get_param( 'agree' ) ) {
			return new WP_Error( 'wbwai_agree', __( 'Please tick the box to agree to be contacted.', 'wbw-ai-assistant' ), array( 'status' => 400 ) );
		}
		$pid = absint( $req->get_param( 'pid' ) );
		if ( $pid && 'wbw_property' !== get_post_type( $pid ) ) {
			$pid = 0;
		}
		$id = WBWIQ_Core::create(
			array(
				'name'        => $name,
				'phone'       => $phone,
				'email'       => $email,
				'message'     => mb_substr( sanitize_textarea_field( (string) $req->get_param( 'message' ) ), 0, 2000 ),
				'property_id' => $pid,
				'type'        => 'other',
				'source'      => 'other',
				'extra'       => __( 'Sent from the AI Property Assistant chat', 'wbw-ai-assistant' ) . ( $req->get_param( 'page' ) ? "\n" . esc_url_raw( (string) $req->get_param( 'page' ) ) : '' ),
			)
		);
		if ( ! $id ) {
			return new WP_Error( 'wbwai_fail', __( 'Sorry, we could not send your details. Please try again.', 'wbw-ai-assistant' ), array( 'status' => 500 ) );
		}
		WBWAI_Core::count_event( 'leads' );
		$token = (string) $req->get_param( 'token' );
		if ( preg_match( '/^[a-zA-Z0-9]{32}$/', $token ) ) {
			WBWAI_Core::flag_chat( $token, 'lead_id', $id );
		}
		do_action( 'wbwai_lead_created', $id, $pid );
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/** Counts hand-off clicks (call / WhatsApp), so the dashboard can show them. */
	public static function event( WP_REST_Request $req ) {
		$what = sanitize_key( (string) $req->get_param( 'what' ) );
		if ( in_array( $what, array( 'phone', 'whatsapp' ), true ) && self::burst( 'e', 20, HOUR_IN_SECONDS ) ) {
			WBWAI_Core::count_event( 'handoffs' );
			$token = (string) $req->get_param( 'token' );
			if ( preg_match( '/^[a-zA-Z0-9]{32}$/', $token ) ) {
				WBWAI_Core::flag_chat( $token, 'handoff', 1 );
			}
			if ( function_exists( 'wbw_analytics_track' ) && absint( $req->get_param( 'pid' ) ) ) {
				wbw_analytics_track( $what, absint( $req->get_param( 'pid' ) ) );
			}
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}
}
