<?php
/**
 * Inquiries: storage (a private post type with its own statuses), assignment,
 * notes, email notifications and the hooks other WBW plugins use.
 *
 * @package WBWInquiryManager
 */

defined( 'ABSPATH' ) || exit;

class WBWIQ_Core {

	const CPT    = 'wbw_inquiry';
	const OPTION = 'wbwiq_settings';
	const P      = '_wbwiq_';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wbw_pd_enquiry', array( __CLASS__, 'from_details' ), 10, 2 );
		/**
		 * Other plugins (WBW Property Appointment Booking, your own forms) can log a lead:
		 * do_action( 'wbw_inquiry_create', array( 'name' => '', 'phone' => '', 'email' => '', 'message' => '', 'property_id' => 0, 'type' => 'viewing', 'source' => 'booking' ) );
		 */
		add_action( 'wbw_inquiry_create', array( __CLASS__, 'from_action' ), 10, 1 );
	}

	public static function defaults() {
		return array(
			'notify_admin'   => 1,
			'admin_emails'   => '',
			'notify_agent'   => 1,
			'notify_details' => 0,
			'autoreply'      => 1,
			'ar_subject'     => __( 'Thanks for your enquiry, {name}', 'wbw-inquiry-manager' ),
			'ar_body'        => __( "Hi {name},\n\nThank you for contacting {site}. We have received your enquiry{property_line} and one of our agents will get back to you shortly.\n\nIf it is urgent, simply reply to this email.\n\nBest regards,\n{site}", 'wbw-inquiry-manager' ),
			'form_title'     => __( 'How can we help you?', 'wbw-inquiry-manager' ),
			'form_types'     => array( 'buy', 'rent', 'sell', 'other' ),
			'show_budget'    => 1,
			'show_location'  => 1,
			'consent'        => '',
			'button'         => __( 'Send enquiry', 'wbw-inquiry-manager' ),
			'success'        => __( 'Thank you! We have received your enquiry and will contact you shortly.', 'wbw-inquiry-manager' ),
			'accent'         => '#0e7c66',
			'property_form'  => 1,
			'contact_page'   => 0,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		$o['form_types'] = array_values( array_intersect( (array) $o['form_types'], array_keys( self::form_types() ) ) );
		if ( ! $o['form_types'] ) {
			$o['form_types'] = array( 'buy', 'rent', 'sell', 'other' );
		}
		return $o;
	}

	/** Statuses, in pipeline order. Stored as post statuses so the list gets its own tabs. */
	public static function statuses() {
		return array(
			'wbwiq_new'         => __( 'New', 'wbw-inquiry-manager' ),
			'wbwiq_contacted'   => __( 'Contacted', 'wbw-inquiry-manager' ),
			'wbwiq_viewing'     => __( 'Viewing', 'wbw-inquiry-manager' ),
			'wbwiq_negotiating' => __( 'Negotiating', 'wbw-inquiry-manager' ),
			'wbwiq_won'         => __( 'Won', 'wbw-inquiry-manager' ),
			'wbwiq_lost'        => __( 'Lost', 'wbw-inquiry-manager' ),
		);
	}

	/** Every kind of inquiry the plugin stores. */
	public static function types() {
		return array(
			'buy'      => __( 'Buy', 'wbw-inquiry-manager' ),
			'rent'     => __( 'Rent', 'wbw-inquiry-manager' ),
			'sell'     => __( 'Sell / let my property', 'wbw-inquiry-manager' ),
			'other'    => __( 'Other question', 'wbw-inquiry-manager' ),
			'property' => __( 'Property enquiry', 'wbw-inquiry-manager' ),
			'viewing'  => __( 'Viewing request', 'wbw-inquiry-manager' ),
		);
	}

	/** The choices visitors can pick in the inquiry form. */
	public static function form_types() {
		return array(
			'buy'   => __( 'Buy', 'wbw-inquiry-manager' ),
			'rent'  => __( 'Rent', 'wbw-inquiry-manager' ),
			'sell'  => __( 'Sell / let', 'wbw-inquiry-manager' ),
			'other' => __( 'Other', 'wbw-inquiry-manager' ),
		);
	}

	public static function sources() {
		return array(
			'form'    => __( 'Inquiry form', 'wbw-inquiry-manager' ),
			'details' => __( 'Property page form', 'wbw-inquiry-manager' ),
			'booking' => __( 'Viewing booking', 'wbw-inquiry-manager' ),
			'manual'  => __( 'Added by hand', 'wbw-inquiry-manager' ),
			'other'   => __( 'Other', 'wbw-inquiry-manager' ),
		);
	}

	public static function register() {
		$parent = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property' : true;
		register_post_type(
			self::CPT,
			array(
				'labels'              => array(
					'name'               => __( 'Inquiries', 'wbw-inquiry-manager' ),
					'singular_name'      => __( 'Inquiry', 'wbw-inquiry-manager' ),
					'menu_name'          => __( 'Inquiries', 'wbw-inquiry-manager' ),
					'all_items'          => __( 'Inquiries', 'wbw-inquiry-manager' ),
					'add_new'            => __( 'Add Inquiry', 'wbw-inquiry-manager' ),
					'add_new_item'       => __( 'Add Inquiry', 'wbw-inquiry-manager' ),
					'edit_item'          => __( 'Inquiry', 'wbw-inquiry-manager' ),
					'search_items'       => __( 'Search inquiries', 'wbw-inquiry-manager' ),
					'not_found'          => __( 'No inquiries yet. They appear here as soon as a visitor sends one.', 'wbw-inquiry-manager' ),
					'not_found_in_trash' => __( 'No inquiries in the trash.', 'wbw-inquiry-manager' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => $parent,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'menu_icon'           => 'dashicons-email-alt',
				'supports'            => array( 'title' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'rewrite'             => false,
				'query_var'           => false,
			)
		);
		foreach ( self::statuses() as $key => $label ) {
			register_post_status(
				$key,
				array(
					'label'                     => $label,
					'public'                    => false,
					'internal'                  => false,
					'protected'                 => true,
					'exclude_from_search'       => true,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					'label_count'               => array(
						'singular' => $label . ' <span class="count">(%s)</span>',
						'plural'   => $label . ' <span class="count">(%s)</span>',
						'context'  => null,
						'domain'   => null,
					),
				)
			);
		}
	}

	public static function meta( $id, $key ) {
		return get_post_meta( $id, self::P . $key, true );
	}

	/** Everything about one inquiry, as an array. */
	public static function get( $id ) {
		$post = get_post( $id );
		if ( ! $post || self::CPT !== $post->post_type ) {
			return null;
		}
		$pid  = absint( self::meta( $id, 'property_id' ) );
		$data = array(
			'id'          => (int) $post->ID,
			'name'        => $post->post_title,
			'message'     => $post->post_content,
			'status'      => isset( self::statuses()[ $post->post_status ] ) ? $post->post_status : 'wbwiq_new',
			'date'        => $post->post_date,
			'user_id'     => (int) $post->post_author,
			'phone'       => (string) self::meta( $id, 'phone' ),
			'email'       => (string) self::meta( $id, 'email' ),
			'type'        => (string) self::meta( $id, 'type' ),
			'budget'      => (string) self::meta( $id, 'budget' ),
			'location'    => (string) self::meta( $id, 'location' ),
			'source'      => (string) self::meta( $id, 'source' ),
			'property_id' => $pid,
			'agent_id'    => absint( self::meta( $id, 'agent_id' ) ),
			'extra'       => (string) self::meta( $id, 'extra' ),
		);
		$data['property_title'] = $pid ? get_the_title( $pid ) : '';
		$data['property_code']  = $pid ? (string) get_post_meta( $pid, '_wbw_code', true ) : '';
		$data['property_url']   = $pid ? get_permalink( $pid ) : '';
		$data['agent_name']     = $data['agent_id'] ? get_the_title( $data['agent_id'] ) : '';
		return $data;
	}

	/** The WBW agent (Agent and Agency Manager) for a property, if any. */
	public static function property_agent( $property_id ) {
		$a = absint( get_post_meta( $property_id, '_wbw_agent_id', true ) );
		return ( $a && 'wbw_agent' === get_post_type( $a ) ) ? $a : 0;
	}

	/** The WordPress user linked to a WBW agent, if any. */
	public static function agent_user( $agent_id ) {
		$u = $agent_id ? absint( get_post_meta( $agent_id, '_wbwag_user', true ) ) : 0;
		return ( $u && get_userdata( $u ) ) ? $u : 0;
	}

	/** Who gets the "you have a new lead" email for this inquiry. */
	public static function agent_email( $inq ) {
		if ( $inq['agent_id'] ) {
			$e = (string) get_post_meta( $inq['agent_id'], '_wbwag_email', true );
			if ( is_email( $e ) ) {
				return $e;
			}
		}
		if ( $inq['user_id'] && user_can( $inq['user_id'], 'edit_posts' ) && ! user_can( $inq['user_id'], 'manage_options' ) ) {
			$u = get_userdata( $inq['user_id'] );
			if ( $u && is_email( $u->user_email ) ) {
				return $u->user_email;
			}
		}
		if ( $inq['property_id'] ) {
			$e = (string) get_post_meta( $inq['property_id'], '_wbw_agent_email', true );
			if ( is_email( $e ) ) {
				return $e;
			}
		}
		return '';
	}

	/**
	 * Store a new inquiry. Returns the inquiry ID or 0.
	 *
	 * @param array $d name, phone, email, message, type, budget, location, property_id, source, extra.
	 * @param bool  $notify Send the admin / agent emails.
	 * @param bool  $reply  Send the auto-reply to the visitor.
	 */
	public static function create( $d, $notify = true, $reply = true ) {
		$d = wp_parse_args(
			(array) $d,
			array(
				'name'        => '',
				'phone'       => '',
				'email'       => '',
				'message'     => '',
				'type'        => 'other',
				'budget'      => '',
				'location'    => '',
				'property_id' => 0,
				'source'      => 'other',
				'extra'       => '',
				'agent_id'    => 0,
			)
		);
		$name = sanitize_text_field( $d['name'] );
		if ( '' === $name ) {
			return 0;
		}
		$pid = absint( $d['property_id'] );
		if ( $pid && 'wbw_property' !== get_post_type( $pid ) ) {
			$pid = 0;
		}
		$type     = isset( self::types()[ $d['type'] ] ) ? $d['type'] : 'other';
		$source   = isset( self::sources()[ $d['source'] ] ) ? $d['source'] : 'other';
		$agent_id = absint( $d['agent_id'] );
		if ( ! $agent_id || 'wbw_agent' !== get_post_type( $agent_id ) ) {
			$agent_id = $pid ? self::property_agent( $pid ) : 0;
		}
		$user_id = self::agent_user( $agent_id );

		$id = wp_insert_post(
			array(
				'post_type'    => self::CPT,
				'post_status'  => 'wbwiq_new',
				'post_title'   => $name,
				'post_content' => sanitize_textarea_field( $d['message'] ),
				'post_author'  => $user_id,
			),
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}
		$meta = array(
			'phone'       => sanitize_text_field( $d['phone'] ),
			'email'       => sanitize_email( $d['email'] ),
			'type'        => $type,
			'budget'      => sanitize_text_field( $d['budget'] ),
			'location'    => sanitize_text_field( $d['location'] ),
			'source'      => $source,
			'property_id' => $pid,
			'agent_id'    => $agent_id,
			'extra'       => sanitize_textarea_field( $d['extra'] ),
		);
		foreach ( $meta as $k => $v ) {
			if ( '' !== $v && 0 !== $v ) {
				update_post_meta( $id, self::P . $k, $v );
			}
		}
		self::add_note( $id, sprintf( /* translators: %s: where the inquiry came from */ __( 'Received from: %s', 'wbw-inquiry-manager' ), self::sources()[ $source ] ), 0 );

		$inq = self::get( $id );
		if ( $notify ) {
			self::notify_new( $inq );
		}
		if ( $reply ) {
			self::autoreply( $inq );
		}
		/** Fires after a lead is stored. */
		do_action( 'wbwiq_created', $id, $inq );
		return (int) $id;
	}

	/** WBW Property Details Pro has already emailed the agent; we only store the lead. */
	public static function from_details( $lead, $sent ) {
		$o = self::options();
		self::create(
			array(
				'name'        => $lead['name'] ?? '',
				'phone'       => $lead['phone'] ?? '',
				'email'       => $lead['email'] ?? '',
				'message'     => $lead['message'] ?? '',
				'property_id' => $lead['id'] ?? 0,
				'type'        => 'property',
				'source'      => 'details',
			),
			! empty( $o['notify_details'] ) || ! $sent,
			true
		);
	}

	public static function from_action( $d ) {
		$d = (array) $d;
		return self::create( $d, ! isset( $d['notify'] ) || $d['notify'], ! isset( $d['reply'] ) || $d['reply'] );
	}

	/** A dated line in the inquiry's history. */
	public static function add_note( $id, $text, $user_id = null ) {
		$notes   = self::notes( $id );
		$notes[] = array(
			't'    => time(),
			'u'    => null === $user_id ? get_current_user_id() : (int) $user_id,
			'text' => sanitize_textarea_field( $text ),
		);
		update_post_meta( $id, self::P . 'notes', $notes );
	}

	public static function notes( $id ) {
		$n = get_post_meta( $id, self::P . 'notes', true );
		return is_array( $n ) ? $n : array();
	}

	public static function set_status( $id, $status ) {
		$labels = self::statuses();
		if ( ! isset( $labels[ $status ] ) || get_post_status( $id ) === $status ) {
			return false;
		}
		wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
		/* translators: %s: status name */
		self::add_note( $id, sprintf( __( 'Status changed to %s', 'wbw-inquiry-manager' ), $labels[ $status ] ) );
		do_action( 'wbwiq_status_changed', $id, $status );
		return true;
	}

	/* ------------------------------------------------------------ email */

	private static function admin_recipients() {
		$o    = self::options();
		$list = array_filter( array_map( 'trim', explode( ',', (string) $o['admin_emails'] ) ), 'is_email' );
		return $list ? $list : array( get_option( 'admin_email' ) );
	}

	public static function summary( $inq ) {
		$types = self::types();
		$lines = array(
			__( 'Name:', 'wbw-inquiry-manager' ) . ' ' . $inq['name'],
			__( 'Phone:', 'wbw-inquiry-manager' ) . ' ' . ( $inq['phone'] ? $inq['phone'] : '—' ),
			__( 'Email:', 'wbw-inquiry-manager' ) . ' ' . ( $inq['email'] ? $inq['email'] : '—' ),
			__( 'Looking to:', 'wbw-inquiry-manager' ) . ' ' . ( $types[ $inq['type'] ] ?? $inq['type'] ),
		);
		if ( $inq['property_id'] ) {
			$lines[] = __( 'Property:', 'wbw-inquiry-manager' ) . ' ' . $inq['property_title'] . ( $inq['property_code'] ? ' (' . $inq['property_code'] . ')' : '' ) . ' ' . $inq['property_url'];
		}
		if ( $inq['location'] ) {
			$lines[] = __( 'Area:', 'wbw-inquiry-manager' ) . ' ' . $inq['location'];
		}
		if ( $inq['budget'] ) {
			$lines[] = __( 'Budget:', 'wbw-inquiry-manager' ) . ' ' . $inq['budget'];
		}
		if ( $inq['extra'] ) {
			$lines[] = $inq['extra'];
		}
		if ( $inq['message'] ) {
			$lines[] = '';
			$lines[] = $inq['message'];
		}
		return implode( "\n", $lines );
	}

	private static function reply_to( $inq ) {
		return is_email( $inq['email'] ) ? array( 'Reply-To: ' . str_replace( array( "\r", "\n", '<', '>' ), '', $inq['name'] ) . ' <' . $inq['email'] . '>' ) : array();
	}

	public static function notify_new( $inq ) {
		$o    = self::options();
		$to   = $o['notify_admin'] ? self::admin_recipients() : array();
		$mail = $o['notify_agent'] ? self::agent_email( $inq ) : '';
		if ( $mail && ! in_array( $mail, $to, true ) ) {
			$to[] = $mail;
		}
		if ( ! $to ) {
			return false;
		}
		$types = self::types();
		/* translators: 1: inquiry type 2: visitor name */
		$subject = sprintf( __( 'New inquiry (%1$s) from %2$s', 'wbw-inquiry-manager' ), $types[ $inq['type'] ] ?? '', $inq['name'] );
		$body    = self::summary( $inq ) . "\n\n" . __( 'Open it:', 'wbw-inquiry-manager' ) . ' ' . admin_url( 'post.php?post=' . $inq['id'] . '&action=edit' ) . "\n\n— " . __( 'WBW Property Inquiry Manager', 'wbw-inquiry-manager' );
		return wp_mail( $to, $subject, $body, self::reply_to( $inq ) );
	}

	/** Tells an agent that a lead was handed to them. */
	public static function notify_assigned( $inq ) {
		$to = self::agent_email( $inq );
		if ( ! $to ) {
			return false;
		}
		/* translators: %s: visitor name */
		$subject = sprintf( __( 'Inquiry assigned to you: %s', 'wbw-inquiry-manager' ), $inq['name'] );
		$body    = self::summary( $inq ) . "\n\n" . __( 'Open it:', 'wbw-inquiry-manager' ) . ' ' . admin_url( 'post.php?post=' . $inq['id'] . '&action=edit' );
		return wp_mail( $to, $subject, $body, self::reply_to( $inq ) );
	}

	public static function autoreply( $inq ) {
		$o = self::options();
		if ( empty( $o['autoreply'] ) || ! is_email( $inq['email'] ) ) {
			return false;
		}
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$map  = array(
			'{name}'          => $inq['name'],
			'{site}'          => $site,
			'{property}'      => $inq['property_title'],
			'{property_url}'  => $inq['property_url'],
			'{property_line}' => $inq['property_title'] ? ' ' . sprintf( /* translators: %s: property title */ __( 'about "%s"', 'wbw-inquiry-manager' ), $inq['property_title'] ) : '',
			'{phone}'         => $inq['phone'],
		);
		$subject = strtr( (string) $o['ar_subject'], $map );
		$body    = strtr( (string) $o['ar_body'], $map );
		$agent   = self::agent_email( $inq );
		$headers = $agent ? array( 'Reply-To: ' . $agent ) : array();
		return wp_mail( $inq['email'], $subject, $body, $headers );
	}

	/** Number of inquiries per status (for the menu bubble and dashboard). */
	public static function counts() {
		$c   = wp_count_posts( self::CPT );
		$out = array();
		foreach ( array_keys( self::statuses() ) as $s ) {
			$out[ $s ] = isset( $c->$s ) ? (int) $c->$s : 0;
		}
		return $out;
	}
}
