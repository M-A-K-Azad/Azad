<?php
/**
 * Core: options, saving a submitted property (new or edited), photo uploads,
 * the owner's view of a listing's status, approve / reject and the emails.
 *
 * @package WBWPropertySubmission
 */

defined( 'ABSPATH' ) || exit;

class WBWSUB_Core {

	const OPTION = 'wbwsub_settings';
	const P      = '_wbwsub_';
	const CPT    = 'wbw_property';

	public static function init() {
		add_action( 'wp_ajax_wbwsub_submit', array( __CLASS__, 'handle' ) );
		add_action( 'wp_ajax_nopriv_wbwsub_submit', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_wbwsub_submit', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_nopriv_wbwsub_submit', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_wbwsub_owner', array( __CLASS__, 'owner_action' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'transition' ), 10, 3 );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'who'            => 'anyone',  // anyone | users
			'create_account' => 1,
			'moderation'     => 1,
			'reapprove'      => 1,
			'max_per_user'   => 0,
			'max_photos'     => 10,
			'min_photos'     => 1,
			'max_mb'         => 5,
			'hide'           => array(),
			'consent'        => __( 'I confirm that I am allowed to list this property and that the details are correct.', 'wbw-property-submission' ),
			'form_title'     => __( 'List your property', 'wbw-property-submission' ),
			'button'         => __( 'Submit property', 'wbw-property-submission' ),
			'accent'         => '#0e7c66',
			'notify_admin'   => 1,
			'admin_emails'   => '',
			'notify_owner'   => 1,
			'submit_page'    => 0,
			'dash_page'      => 0,
		);
	}

	public static function options() {
		$o = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		$o['hide'] = array_values( array_intersect( (array) $o['hide'], array_keys( self::optional() ) ) );
		/**
		 * Per-visitor limits, e.g. from WBW Real Estate Membership: max_photos, moderation, max_per_user.
		 *
		 * @param array $o       Options.
		 * @param int   $user_id Current user (0 for guests).
		 */
		return (array) apply_filters( 'wbwsub_options', $o, get_current_user_id() );
	}

	/** Fields the site owner can hide from the form. */
	public static function optional() {
		return array(
			'price_suffix'   => __( 'Price suffix (/month, negotiable)', 'wbw-property-submission' ),
			'bedrooms'       => __( 'Bedrooms', 'wbw-property-submission' ),
			'bathrooms'      => __( 'Bathrooms', 'wbw-property-submission' ),
			'size'           => __( 'Size and unit', 'wbw-property-submission' ),
			'parking'        => __( 'Parking spaces', 'wbw-property-submission' ),
			'year_built'     => __( 'Year built', 'wbw-property-submission' ),
			'furnishing'     => __( 'Furnishing', 'wbw-property-submission' ),
			'floor_no'       => __( 'Floor number', 'wbw-property-submission' ),
			'amenities'      => __( 'Amenities', 'wbw-property-submission' ),
			'zip'            => __( 'ZIP / Postal code', 'wbw-property-submission' ),
			'video_url'      => __( 'Video link', 'wbw-property-submission' ),
			'agent_whatsapp' => __( 'WhatsApp number', 'wbw-property-submission' ),
		);
	}

	public static function shows( $key ) {
		return ! in_array( $key, self::options()['hide'], true );
	}

	/* ------------------------------------------------------------ pages */

	public static function page_url( $which, $args = array() ) {
		$id  = (int) self::options()[ $which . '_page' ];
		$url = $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : home_url( '/' );
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	/* ------------------------------------------------------------ owner side */

	public static function is_owner( $id, $user_id = 0 ) {
		$user_id = $user_id ? $user_id : get_current_user_id();
		$p       = get_post( $id );
		return $user_id && $p && self::CPT === $p->post_type && (int) $p->post_author === (int) $user_id;
	}

	public static function user_count( $user_id ) {
		return count(
			get_posts(
				array(
					'post_type'   => self::CPT,
					'post_status' => array( 'publish', 'pending', 'draft', 'future', 'private' ),
					'author'      => $user_id,
					'numberposts' => -1,
					'fields'      => 'ids',
				)
			)
		);
	}

	/** What the owner sees: [key, label, extra text]. */
	public static function owner_status( $id ) {
		$st = get_post_status( $id );
		if ( 'publish' === $st ) {
			return array( 'live', __( 'Live', 'wbw-property-submission' ), '' );
		}
		if ( 'pending' === $st ) {
			return array( 'pending', __( 'Waiting for review', 'wbw-property-submission' ), '' );
		}
		$reason = (string) get_post_meta( $id, self::P . 'rejected', true );
		if ( '' !== $reason ) {
			return array( 'rejected', __( 'Needs changes', 'wbw-property-submission' ), $reason );
		}
		if ( get_post_meta( $id, '_wbw_expired', true ) ) {
			return array( 'expired', __( 'Expired', 'wbw-property-submission' ), '' );
		}
		return array( 'draft', __( 'Draft', 'wbw-property-submission' ), '' );
	}

	/** Mark as sold / rented / available again from the dashboard. */
	public static function owner_action() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$do = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		if ( ! $id || ! check_admin_referer( 'wbwsub_owner_' . $id ) || ! self::is_owner( $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-submission' ) );
		}
		$msg = '';
		if ( 'delete' === $do ) {
			wp_trash_post( $id );
			$msg = 'deleted';
		} elseif ( in_array( $do, array( 'sold', 'rented', 'available' ), true ) ) {
			$term = get_term_by( 'slug', $do, 'wbw_property_status' );
			if ( $term ) {
				wp_set_object_terms( $id, (int) $term->term_id, 'wbw_property_status' );
				$msg = 'marked';
			}
		}
		wp_safe_redirect( self::page_url( 'dash', array( 'wbwsub_msg' => $msg ) ) );
		exit;
	}

	/* ------------------------------------------------------------ saving */

	private static function fail( $msg, $field = '' ) {
		if ( wp_doing_ajax() ) {
			wp_send_json_error( array( 'message' => $msg, 'field' => $field ), 400 );
		}
		wp_die( esc_html( $msg ), esc_html__( 'Please check the form', 'wbw-property-submission' ), array( 'back_link' => true ) );
	}

	/** Receives the form (by fetch, or as a normal post without JavaScript). */
	public static function handle() {
		$o = self::options();
		if ( ! isset( $_POST['wbwsub_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwsub_nonce'] ) ), 'wbwsub_submit' ) ) {
			self::fail( __( 'The form has expired. Please reload the page and try again.', 'wbw-property-submission' ) );
		}
		$in = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below.
		if ( ! empty( $in['website'] ) || ( ! empty( $in['t'] ) && time() - absint( $in['t'] ) < 5 ) ) {
			self::fail( __( 'Please try again in a moment.', 'wbw-property-submission' ) );
		}
		$user  = get_current_user_id();
		$edit  = absint( $in['edit'] ?? 0 );
		if ( $edit && ! self::is_owner( $edit ) ) {
			self::fail( __( 'You can only edit your own properties.', 'wbw-property-submission' ) );
		}
		if ( ! $user && 'users' === $o['who'] ) {
			self::fail( __( 'Please log in to list a property.', 'wbw-property-submission' ) );
		}
		if ( ! $user ) {
			$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
			$key = 'wbwsub_rl_' . md5( $ip );
			if ( (int) get_transient( $key ) >= 3 ) {
				self::fail( __( 'Too many submissions. Please wait an hour or log in.', 'wbw-property-submission' ) );
			}
			set_transient( $key, (int) get_transient( $key ) + 1, HOUR_IN_SECONDS );
		}
		if ( ! $edit && $user && $o['max_per_user'] && self::user_count( $user ) >= $o['max_per_user'] && ! current_user_can( 'edit_others_posts' ) ) {
			/* translators: %d: number */
			self::fail( sprintf( __( 'You can list up to %d properties. Delete one in My Properties to add another.', 'wbw-property-submission' ), $o['max_per_user'] ) );
		}

		/**
		 * Last word on whether this person may submit: return a message to stop the submission.
		 *
		 * @param string $message Empty to allow.
		 * @param int    $user    Current user (0 for guests).
		 * @param int    $edit    Property being edited (0 for a new one).
		 */
		$stop = (string) apply_filters( 'wbwsub_submit_check', '', $user, $edit );
		if ( '' !== $stop ) {
			self::fail( $stop );
		}

		// Required fields.
		$title = sanitize_text_field( $in['title'] ?? '' );
		$desc  = sanitize_textarea_field( $in['description'] ?? '' );
		$name  = sanitize_text_field( $in['agent_name'] ?? '' );
		$phone = sanitize_text_field( $in['agent_phone'] ?? '' );
		$email = sanitize_email( $in['agent_email'] ?? '' );
		$checks = array(
			'title'       => array( mb_strlen( $title ) >= 5 && mb_strlen( $title ) <= 120, __( 'Please give the property a title (5–120 characters).', 'wbw-property-submission' ) ),
			'purpose'     => array( self::term_ok( $in['purpose'] ?? 0, 'wbw_property_purpose' ), __( 'Please choose sale or rent.', 'wbw-property-submission' ) ),
			'type'        => array( self::term_ok( $in['type'] ?? 0, 'wbw_property_type' ), __( 'Please choose the property type.', 'wbw-property-submission' ) ),
			'description' => array( mb_strlen( $desc ) >= 30, __( 'Please describe the property (at least 30 characters).', 'wbw-property-submission' ) ),
			'location'    => array( self::term_ok( $in['location'] ?? 0, 'wbw_property_location' ) || ! self::has_terms( 'wbw_property_location' ), __( 'Please choose the area.', 'wbw-property-submission' ) ),
			'address'     => array( '' !== trim( (string) ( $in['address'] ?? '' ) ), __( 'Please enter the address.', 'wbw-property-submission' ) ),
			'agent_name'  => array( '' !== $name, __( 'Please enter your name.', 'wbw-property-submission' ) ),
			'agent_phone' => array( '' !== $phone, __( 'Please enter a phone number buyers can call.', 'wbw-property-submission' ) ),
			'agent_email' => array( is_email( $email ) || ( $user && '' === $email ), __( 'Please enter a valid email address.', 'wbw-property-submission' ) ),
			'consent'     => array( '' === $o['consent'] || ! empty( $in['consent'] ), __( 'Please tick the box to confirm.', 'wbw-property-submission' ) ),
		);
		foreach ( $checks as $field => $c ) {
			if ( ! $c[0] ) {
				self::fail( $c[1], $field );
			}
		}

		// Photos: the ones kept (when editing) plus new uploads.
		$keep  = array();
		if ( $edit ) {
			$old  = self::photos( $edit );
			$keep = array_values( array_intersect( array_map( 'absint', (array) ( $in['keep'] ?? array() ) ), $old ) );
		}
		$files = self::files();
		if ( is_string( $files ) ) {
			self::fail( $files, 'photos' );
		}
		$total = count( $keep ) + count( $files );
		if ( $total < $o['min_photos'] ) {
			/* translators: %d: number */
			self::fail( sprintf( _n( 'Please add at least %d photo.', 'Please add at least %d photos.', $o['min_photos'], 'wbw-property-submission' ), $o['min_photos'] ), 'photos' );
		}
		if ( $total > $o['max_photos'] ) {
			/* translators: %d: number */
			self::fail( sprintf( __( 'Please add no more than %d photos.', 'wbw-property-submission' ), $o['max_photos'] ), 'photos' );
		}

		// Guests get an account so they can manage the listing later.
		$new_account = false;
		if ( ! $user && $o['create_account'] ) {
			if ( email_exists( $email ) ) {
				self::fail( __( 'This email already has an account. Please log in first, then submit the property.', 'wbw-property-submission' ), 'agent_email' );
			}
			$login = sanitize_user( strtolower( strtok( $email, '@' ) ), true );
			$login = $login ? $login : 'owner';
			$base  = $login;
			for ( $i = 2; username_exists( $login ); $i++ ) {
				$login = $base . $i;
			}
			$user = wp_insert_user(
				array(
					'user_login'   => $login,
					'user_email'   => $email,
					'user_pass'    => wp_generate_password( 20 ),
					'display_name' => $name,
					'first_name'   => $name,
					'role'         => get_option( 'default_role', 'subscriber' ),
				)
			);
			if ( is_wp_error( $user ) ) {
				self::fail( $user->get_error_message(), 'agent_email' );
			}
			$new_account = true;
			wp_new_user_notification( $user, null, 'user' );
			wp_set_current_user( $user );
			wp_set_auth_cookie( $user, true );
		}
		if ( ! $email && $user ) {
			$email = wp_get_current_user()->user_email;
		}

		$was_live = $edit && 'publish' === get_post_status( $edit );
		$auto     = ! $o['moderation'] || current_user_can( 'publish_posts' );
		if ( $edit ) {
			$status = $was_live && ( ! $o['reapprove'] || $auto ) ? 'publish' : ( $auto ? 'publish' : 'pending' );
		} else {
			$status = $auto ? 'publish' : 'pending';
		}

		$postarr = array(
			'post_type'    => self::CPT,
			'post_title'   => $title,
			'post_content' => self::to_blocks( $desc ),
			'post_status'  => $status,
		);
		if ( $edit ) {
			$postarr['ID'] = $edit;
			$id            = wp_update_post( wp_slash( $postarr ), true );
		} else {
			$postarr['post_author'] = (int) $user;
			$id                     = wp_insert_post( wp_slash( $postarr ), true );
		}
		if ( is_wp_error( $id ) || ! $id ) {
			self::fail( __( 'Sorry, the property could not be saved. Please try again.', 'wbw-property-submission' ) );
		}

		// Taxonomies.
		wp_set_object_terms( $id, absint( $in['purpose'] ), 'wbw_property_purpose' );
		wp_set_object_terms( $id, absint( $in['type'] ), 'wbw_property_type' );
		if ( ! empty( $in['location'] ) ) {
			wp_set_object_terms( $id, absint( $in['location'] ), 'wbw_property_location' );
		}
		if ( self::shows( 'amenities' ) ) {
			$am = array_filter( array_map( 'absint', (array) ( $in['amenities'] ?? array() ) ), static function ( $t ) {
				return self::term_ok( $t, 'wbw_property_amenity' );
			} );
			wp_set_object_terms( $id, array_values( $am ), 'wbw_property_amenity' );
		}
		if ( ! $edit ) {
			$avail = get_term_by( 'slug', 'available', 'wbw_property_status' );
			if ( $avail ) {
				wp_set_object_terms( $id, (int) $avail->term_id, 'wbw_property_status' );
			}
		}

		// Manager fields, sanitized the Manager's way.
		$fields = WBWPM_Data::fields();
		$keys   = array( 'price', 'price_suffix', 'bedrooms', 'bathrooms', 'size', 'size_unit', 'parking', 'year_built', 'furnishing', 'floor_no', 'address', 'zip', 'video_url', 'agent_name', 'agent_phone', 'agent_whatsapp', 'agent_email' );
		$in['agent_email'] = $email;
		foreach ( $keys as $k ) {
			$gate = 'size_unit' === $k ? 'size' : $k;
			if ( ! isset( $fields[ $k ] ) || ( isset( self::optional()[ $gate ] ) && ! self::shows( $gate ) ) ) {
				continue;
			}
			$val = WBWPM_Admin::sanitize( $in[ $k ] ?? '', $fields[ $k ] );
			if ( '' === $val ) {
				delete_post_meta( $id, '_wbw_' . $k );
			} else {
				update_post_meta( $id, '_wbw_' . $k, $val );
			}
		}
		$days = (int) WBWPM_Data::opt( 'expire_days' );
		if ( ! $edit && $days > 0 ) {
			update_post_meta( $id, '_wbw_expires', gmdate( 'Y-m-d', time() + $days * DAY_IN_SECONDS ) );
			update_post_meta( $id, '_wbw_expiry_set', 1 );
		}
		// WBW Agent and Agency Manager: link the listing to the agent profile of this user.
		if ( ! $edit && $user && class_exists( 'WBWAG_Core' ) && method_exists( 'WBWAG_Core', 'agent_for_user' ) ) {
			$agent = (int) WBWAG_Core::agent_for_user( $user );
			if ( $agent ) {
				update_post_meta( $id, '_wbw_agent_id', $agent );
			}
		}

		// Photos.
		$new_ids = self::upload( $files, $id );
		if ( $edit ) {
			foreach ( array_diff( self::photos( $edit ), $keep ) as $gone ) {
				if ( (int) get_post_field( 'post_parent', $gone ) === (int) $id ) {
					wp_delete_attachment( $gone, true );
				}
			}
		}
		$all = array_values( array_merge( $keep, $new_ids ) );
		if ( $all ) {
			set_post_thumbnail( $id, $all[0] );
			update_post_meta( $id, '_wbw_gallery', implode( ',', array_slice( $all, 1 ) ) );
		}

		// Submission bookkeeping.
		update_post_meta( $id, self::P . 'submitted', $edit ? get_post_meta( $id, self::P . 'submitted', true ) : time() );
		update_post_meta( $id, self::P . 'email', $email );
		delete_post_meta( $id, self::P . 'rejected' );
		if ( 'publish' === $status ) {
			update_post_meta( $id, self::P . 'live_mailed', 1 );
		}
		if ( ! $edit || 'pending' === $status ) {
			self::mail_admin( $id, $edit ? 'updated' : 'new' );
		}
		if ( ! $edit ) {
			self::mail_owner( $id, 'publish' === $status ? 'live' : 'received' );
		}
		do_action( 'wbwsub_submitted', $id, (bool) $edit, $status );

		$msg = 'publish' === $status
			? __( 'Your property is live! You can change it any time in My Properties.', 'wbw-property-submission' )
			: __( 'Thank you! Your property has been sent for review. We will email you as soon as it is live.', 'wbw-property-submission' );
		if ( $new_account ) {
			$msg .= ' ' . __( 'We have also created an account for you: check your email to set your password.', 'wbw-property-submission' );
		}
		$dash = self::page_url( 'dash' );
		if ( wp_doing_ajax() ) {
			wp_send_json_success(
				array(
					'message' => $msg,
					'status'  => $status,
					'view'    => 'publish' === $status ? get_permalink( $id ) : '',
					'dash'    => $dash,
				)
			);
		}
		wp_safe_redirect( add_query_arg( 'wbwsub_msg', 'publish' === $status ? 'live' : 'pending', $dash ) );
		exit;
	}

	private static function has_terms( $tax ) {
		return (bool) get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'number' => 1, 'fields' => 'ids' ) );
	}

	private static function term_ok( $id, $tax ) {
		$id = absint( $id );
		return $id && term_exists( $id, $tax );
	}

	/** Plain text paragraphs → paragraph blocks. */
	public static function to_blocks( $text ) {
		$out = '';
		foreach ( preg_split( '/\n\s*\n/', trim( $text ) ) as $para ) {
			$para = trim( $para );
			if ( '' !== $para ) {
				$out .= "<!-- wp:paragraph -->\n<p>" . nl2br( esc_html( $para ), false ) . "</p>\n<!-- /wp:paragraph -->\n\n";
			}
		}
		return trim( $out );
	}

	/** Paragraph blocks → plain text for the edit form. */
	public static function to_text( $content ) {
		$content = preg_replace( '/<!--.*?-->/s', '', (string) $content );
		$content = preg_replace( '#<br\s*/?>#i', "\n", $content );
		$content = preg_replace( '#</p>\s*#i', "\n\n", $content );
		return trim( html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES ) );
	}

	/** The listing's photos in order: featured image first. */
	public static function photos( $id ) {
		$ids = array_merge( array( (int) get_post_thumbnail_id( $id ) ), WBWPM_Data::ids( get_post_meta( $id, '_wbw_gallery', true ) ) );
		return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	}

	/**
	 * Checks the uploaded photos. Returns a list of single-file arrays, or an error message.
	 */
	private static function files() {
		if ( empty( $_FILES['photos'] ) || ! is_array( $_FILES['photos']['name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- checked in handle().
			return array();
		}
		$o     = self::options();
		$f     = $_FILES['photos']; // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- checked below.
		$out   = array();
		$types = array( 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' );
		foreach ( $f['name'] as $i => $name ) {
			if ( UPLOAD_ERR_NO_FILE === (int) $f['error'][ $i ] ) {
				continue;
			}
			if ( UPLOAD_ERR_OK !== (int) $f['error'][ $i ] ) {
				/* translators: %s: file name */
				return sprintf( __( '%s could not be uploaded. Please try a smaller photo.', 'wbw-property-submission' ), sanitize_file_name( $name ) );
			}
			if ( (int) $f['size'][ $i ] > $o['max_mb'] * MB_IN_BYTES ) {
				/* translators: 1: file name 2: size in MB */
				return sprintf( __( '%1$s is too big. Photos can be up to %2$d MB.', 'wbw-property-submission' ), sanitize_file_name( $name ), $o['max_mb'] );
			}
			$check = wp_check_filetype_and_ext( $f['tmp_name'][ $i ], $name, $types );
			if ( empty( $check['ext'] ) || ! @getimagesize( $f['tmp_name'][ $i ] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				/* translators: %s: file name */
				return sprintf( __( '%s is not a JPG, PNG or WebP photo.', 'wbw-property-submission' ), sanitize_file_name( $name ) );
			}
			$out[] = array(
				'name'     => sanitize_file_name( $name ),
				'type'     => $check['type'],
				'tmp_name' => $f['tmp_name'][ $i ],
				'error'    => 0,
				'size'     => (int) $f['size'][ $i ],
			);
		}
		return $out;
	}

	private static function upload( $files, $post_id ) {
		if ( ! $files ) {
			return array();
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$ids   = array();
		$title = get_the_title( $post_id );
		foreach ( $files as $n => $file ) {
			$_FILES['wbwsub_one'] = $file;
			$aid                  = media_handle_upload( 'wbwsub_one', $post_id, array( 'post_title' => $title . ' ' . ( $n + 1 ) ), array( 'test_form' => false ) );
			if ( ! is_wp_error( $aid ) ) {
				update_post_meta( $aid, '_wp_attachment_image_alt', $title );
				$ids[] = (int) $aid;
			}
		}
		unset( $_FILES['wbwsub_one'] );
		return $ids;
	}

	/* ------------------------------------------------------------ approve / reject */

	public static function is_submitted( $id ) {
		return (bool) get_post_meta( $id, self::P . 'submitted', true );
	}

	public static function approve( $id ) {
		delete_post_meta( $id, self::P . 'rejected' );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
	}

	public static function reject( $id, $reason ) {
		$reason = sanitize_textarea_field( $reason );
		update_post_meta( $id, self::P . 'rejected', '' !== $reason ? $reason : __( 'Please check the details and photos.', 'wbw-property-submission' ) );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
		self::mail_owner( $id, 'rejected' );
	}

	/** Email the owner once when a submitted property first goes live. */
	public static function transition( $new, $old, $post ) {
		if ( self::CPT !== $post->post_type || 'publish' !== $new || 'publish' === $old || ! self::is_submitted( $post->ID ) ) {
			return;
		}
		delete_post_meta( $post->ID, self::P . 'rejected' );
		if ( ! get_post_meta( $post->ID, self::P . 'live_mailed', true ) ) {
			update_post_meta( $post->ID, self::P . 'live_mailed', 1 );
			self::mail_owner( $post->ID, 'live' );
		}
	}

	/* ------------------------------------------------------------ emails */

	private static function owner_email( $id ) {
		$e = (string) get_post_meta( $id, self::P . 'email', true );
		if ( ! is_email( $e ) ) {
			$u = get_userdata( (int) get_post_field( 'post_author', $id ) );
			$e = $u ? $u->user_email : '';
		}
		return $e;
	}

	public static function mail_owner( $id, $kind ) {
		$o  = self::options();
		$to = self::owner_email( $id );
		if ( ! $o['notify_owner'] || ! is_email( $to ) ) {
			return false;
		}
		$name  = (string) get_post_meta( $id, '_wbw_agent_name', true );
		$title = get_the_title( $id );
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$dash  = self::page_url( 'dash' );
		/* translators: %s: name */
		$hi = sprintf( __( 'Hi %s,', 'wbw-property-submission' ), $name ? $name : __( 'there', 'wbw-property-submission' ) ) . "\n\n";
		switch ( $kind ) {
			case 'received':
				/* translators: %s: property title */
				$subject = sprintf( __( 'We have received your property: %s', 'wbw-property-submission' ), $title );
				$body    = $hi . __( 'Thank you for listing your property with us. We will check it and email you as soon as it is live.', 'wbw-property-submission' ) . "\n\n" . $title . "\n\n" . __( 'See or change your listings:', 'wbw-property-submission' ) . "\n" . $dash;
				break;
			case 'live':
				/* translators: %s: property title */
				$subject = sprintf( __( 'Your property is live: %s', 'wbw-property-submission' ), $title );
				$body    = $hi . __( 'Good news! Your property is now live on our website:', 'wbw-property-submission' ) . "\n" . get_permalink( $id ) . "\n\n" . __( 'Share the link with friends and family. You can change it or mark it as sold in My Properties:', 'wbw-property-submission' ) . "\n" . $dash;
				break;
			case 'rejected':
				/* translators: %s: property title */
				$subject = sprintf( __( 'Your property needs a few changes: %s', 'wbw-property-submission' ), $title );
				$body    = $hi . __( 'Thank you for your listing. Before it can go live, please make these changes:', 'wbw-property-submission' ) . "\n\n" . get_post_meta( $id, self::P . 'rejected', true ) . "\n\n" . __( 'Edit the listing here and send it again:', 'wbw-property-submission' ) . "\n" . self::page_url( 'submit', array( 'edit' => $id ) );
				break;
			default:
				return false;
		}
		return wp_mail( $to, $subject, $body . "\n\n" . $site );
	}

	public static function mail_admin( $id, $kind ) {
		$o = self::options();
		if ( ! $o['notify_admin'] ) {
			return false;
		}
		$to = array_filter( array_map( 'trim', explode( ',', $o['admin_emails'] ) ), 'is_email' );
		$to = $to ? $to : array( get_option( 'admin_email' ) );
		$st = get_post_status( $id );
		/* translators: %s: property title */
		$subject = 'updated' === $kind ? sprintf( __( 'Property changed, please review: %s', 'wbw-property-submission' ), get_the_title( $id ) ) : ( 'publish' === $st ? sprintf( __( 'New property listed: %s', 'wbw-property-submission' ), get_the_title( $id ) ) : sprintf( __( 'New property to review: %s', 'wbw-property-submission' ), get_the_title( $id ) ) ); // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
		$body    = get_the_title( $id ) . "\n"
			. WBWPM_Data::format_price( $id ) . "\n"
			. get_post_meta( $id, '_wbw_address', true ) . "\n\n"
			/* translators: 1: name 2: phone 3: email */
			. sprintf( __( 'From: %1$s · %2$s · %3$s', 'wbw-property-submission' ), get_post_meta( $id, '_wbw_agent_name', true ), get_post_meta( $id, '_wbw_agent_phone', true ), self::owner_email( $id ) ) . "\n\n"
			. ( 'publish' === $st ? get_permalink( $id ) : __( 'Approve or reject it here:', 'wbw-property-submission' ) . "\n" . admin_url( 'edit.php?post_status=pending&post_type=' . self::CPT ) );
		return wp_mail( $to, $subject, $body );
	}
}
