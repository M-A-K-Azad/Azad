<?php
/**
 * Applicant side: form and status page, User Accounts tab, badges and the "What was verified" box.
 *
 * @package WBWVerification
 */

defined( 'ABSPATH' ) || exit;

class WBWPV_Front {

	public static function init() {
		add_shortcode( 'wbw_verification', array( __CLASS__, 'page' ) );
		add_shortcode( 'wbw_verified_badge', array( __CLASS__, 'badge_shortcode' ) );
		add_shortcode( 'wbw_verification_details', array( __CLASS__, 'details_shortcode' ) );
		add_action( 'admin_post_wbwpv_apply', array( __CLASS__, 'handle_apply' ) );
		add_action( 'admin_post_wbwpv_more', array( __CLASS__, 'handle_more' ) );
		add_action( 'admin_post_wbwpv_withdraw', array( __CLASS__, 'handle_withdraw' ) );
		add_action( 'admin_post_wbwpv_deldoc', array( __CLASS__, 'handle_deldoc' ) );
		add_action( 'admin_post_nopriv_wbwpv_apply', array( __CLASS__, 'need_login' ) );
		add_filter( 'wbwua_tabs', array( __CLASS__, 'ua_tab' ), 45, 2 );
		add_filter( 'the_content', array( __CLASS__, 'auto_box' ), 98 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	public static function register_assets() {
		wp_register_style( 'wbwpv', WBWPV_URL . 'assets/front.css', array(), WBWPV_VERSION );
	}

	/* ------------------------------------------------------------ subjects */

	/** What a user may apply for: type => [ id => name ]. */
	public static function choices( $user_id ) {
		$out   = array();
		$types = WBWPV_Core::enabled_types();
		$agent = class_exists( 'WBWAG_Core' ) && method_exists( 'WBWAG_Core', 'agent_for_user' ) ? (int) WBWAG_Core::agent_for_user( $user_id ) : 0;
		if ( isset( $types['owner'] ) ) {
			$u            = get_userdata( $user_id );
			$out['owner'] = array( $user_id => $u ? $u->display_name : '' );
		}
		if ( isset( $types['agent'] ) && $agent ) {
			$out['agent'] = array( $agent => get_the_title( $agent ) );
		}
		if ( isset( $types['agency'] ) && $agent ) {
			$agency = (int) get_post_meta( $agent, '_wbwag_agency', true );
			if ( $agency && 'wbw_agency' === get_post_type( $agency ) ) {
				$out['agency'] = array( $agency => get_the_title( $agency ) );
			}
		}
		if ( isset( $types['documents'] ) || isset( $types['listing'] ) ) {
			$ids = get_posts(
				array(
					'post_type'      => 'wbw_property',
					'post_status'    => array( 'publish', 'pending', 'draft' ),
					'author'         => $user_id,
					'posts_per_page' => 200,
					'fields'         => 'ids',
				)
			);
			if ( $agent ) {
				$ids = array_merge(
					$ids,
					get_posts(
						array(
							'post_type'      => 'wbw_property',
							'post_status'    => array( 'publish', 'pending' ),
							'posts_per_page' => 200,
							'fields'         => 'ids',
							'meta_key'       => '_wbw_agent_id', // phpcs:ignore WordPress.DB.SlowDBQuery
							'meta_value'     => $agent, // phpcs:ignore WordPress.DB.SlowDBQuery
						)
					)
				);
			}
			$props = array();
			foreach ( array_unique( $ids ) as $id ) {
				$props[ $id ] = get_the_title( $id );
			}
			asort( $props );
			foreach ( array( 'documents', 'listing' ) as $t ) {
				if ( isset( $types[ $t ] ) && $props ) {
					$out[ $t ] = $props;
				}
			}
		}
		return apply_filters( 'wbwpv_choices', $out, $user_id );
	}

	/* ------------------------------------------------------------ page */

	private static function notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['wbwpv'] ) ) {
			return '';
		}
		$k    = sanitize_key( wp_unslash( $_GET['wbwpv'] ) );
		$msgs = array(
			'sent'      => array( 'ok', __( 'Thank you. Your request was sent. We will email you when our team has reviewed it.', 'wbw-property-verification' ) ),
			'more'      => array( 'ok', __( 'Thank you. Your documents were added and the request is back in the review queue.', 'wbw-property-verification' ) ),
			'withdrawn' => array( 'ok', __( 'The request was cancelled and its documents were deleted.', 'wbw-property-verification' ) ),
			'deleted'   => array( 'ok', __( 'The document was deleted.', 'wbw-property-verification' ) ),
			'open'      => array( 'err', __( 'You already have an open request for this. Add documents to it below instead.', 'wbw-property-verification' ) ),
			'nofile'    => array( 'err', __( 'Please add at least one document.', 'wbw-property-verification' ) ),
			'invalid'   => array( 'err', __( 'Please check the form and try again.', 'wbw-property-verification' ) ),
			'limit'     => array( 'err', __( 'You have too many open requests. Please wait for our team to review them.', 'wbw-property-verification' ) ),
		);
		$errs = isset( $_GET['wbwpv_err'] ) ? array_filter( array_map( 'sanitize_text_field', explode( '|', wp_unslash( $_GET['wbwpv_err'] ) ) ) ) : array();
		// phpcs:enable
		if ( ! isset( $msgs[ $k ] ) ) {
			return '';
		}
		$h = '<div class="wbwpv-msg ' . esc_attr( $msgs[ $k ][0] ) . '" role="status"><p>' . esc_html( $msgs[ $k ][1] ) . '</p>';
		if ( $errs ) {
			$h .= '<ul>';
			foreach ( array_slice( $errs, 0, 8 ) as $e ) {
				$h .= '<li>' . esc_html( $e ) . '</li>';
			}
			$h .= '</ul>';
		}
		return $h . '</div>';
	}

	public static function page() {
		wp_enqueue_style( 'wbwpv' );
		if ( ! is_user_logged_in() ) {
			return '<div class="wbwpv"><div class="wbwpv-card"><h3>' . esc_html__( 'Get verified', 'wbw-property-verification' ) . '</h3><p>' . esc_html__( 'Please log in to ask for verification of your profile, agency or property.', 'wbw-property-verification' ) . '</p><p><a class="wbwpv-btn" href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Log in', 'wbw-property-verification' ) . '</a></p></div></div>';
		}
		$uid  = get_current_user_id();
		$apps = WBWPV_Core::query( array( 'user' => $uid, 'number' => 50 ) );
		$h    = '<div class="wbwpv" id="wbwpv">' . self::notice();
		if ( $apps ) {
			$h .= '<h3>' . esc_html__( 'Your verification requests', 'wbw-property-verification' ) . '</h3>';
			foreach ( $apps as $id ) {
				$h .= self::app_card( WBWPV_Core::get( $id ) );
			}
		}
		$h .= self::form( $uid );
		return $h . '</div>';
	}

	private static function status_chip( $s ) {
		$st = WBWPV_Core::statuses();
		return '<span class="wbwpv-chip s-' . esc_attr( $s ) . '">' . esc_html( $st[ $s ] ?? $s ) . '</span>';
	}

	private static function app_card( $a ) {
		$types = WBWPV_Core::types();
		$self  = get_permalink();
		$h     = '<div class="wbwpv-card wbwpv-app"><div class="wbwpv-app-h"><div><strong>' . esc_html( $types[ $a['type'] ][0] ?? $a['type'] ) . '</strong> · ' . esc_html( WBWPV_Core::subject_name( $a ) ) . '<small>' . esc_html( sprintf( /* translators: %s: date */ __( 'Sent %s', 'wbw-property-verification' ), date_i18n( get_option( 'date_format' ), $a['created'] ) ) ) . '</small></div>' . self::status_chip( $a['status'] ) . '</div>';
		if ( $a['message'] && in_array( $a['status'], array( 'more', 'rejected', 'approved', 'revoked' ), true ) ) {
			$h .= '<div class="wbwpv-note"><b>' . esc_html__( 'Message from our team', 'wbw-property-verification' ) . '</b><p>' . nl2br( esc_html( $a['message'] ) ) . '</p></div>';
		}
		if ( 'approved' === $a['status'] ) {
			$h .= '<p><b>' . esc_html__( 'What we checked', 'wbw-property-verification' ) . ':</b></p><ul class="wbwpv-checks">';
			foreach ( $a['checks'] as $c ) {
				$h .= '<li>' . esc_html( $c ) . '</li>';
			}
			$h .= '</ul>';
			if ( $a['expires'] ) {
				/* translators: %s: date */
				$h .= '<p class="wbwpv-muted">' . esc_html( sprintf( __( 'Valid until %s.', 'wbw-property-verification' ), date_i18n( get_option( 'date_format' ), $a['expires'] ) ) ) . '</p>';
			}
		}
		if ( $a['docs'] ) {
			$h .= '<ul class="wbwpv-docs">';
			foreach ( $a['docs'] as $key => $d ) {
				$h .= '<li><a href="' . esc_url( WBWPV_Files::link( $a['id'], $key ) ) . '" target="_blank" rel="noopener">' . esc_html( $d['name'] ) . '</a> <small>' . esc_html( WBWPV_Files::size( $d['size'] ) ) . '</small>';
				if ( in_array( $a['status'], array( 'pending', 'more' ), true ) ) {
					$h .= ' <form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbwpv-inline"><input type="hidden" name="action" value="wbwpv_deldoc"><input type="hidden" name="app" value="' . (int) $a['id'] . '"><input type="hidden" name="doc" value="' . esc_attr( $key ) . '"><input type="hidden" name="back" value="' . esc_url( $self ) . '">' . wp_nonce_field( 'wbwpv_app_' . $a['id'], '_wpnonce', true, false ) . '<button class="wbwpv-link" onclick="return confirm(\'' . esc_js( __( 'Delete this document?', 'wbw-property-verification' ) ) . '\')">' . esc_html__( 'Delete', 'wbw-property-verification' ) . '</button></form>';
				}
				$h .= '</li>';
			}
			$h .= '</ul>';
		} elseif ( in_array( $a['status'], array( 'approved', 'rejected', 'expired', 'revoked' ), true ) ) {
			$h .= '<p class="wbwpv-muted">' . esc_html__( 'Your documents were deleted after the review.', 'wbw-property-verification' ) . '</p>';
		}
		if ( in_array( $a['status'], array( 'pending', 'more' ), true ) ) {
			$o  = WBWPV_Core::options();
			$h .= '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbwpv-more"><input type="hidden" name="action" value="wbwpv_more"><input type="hidden" name="app" value="' . (int) $a['id'] . '"><input type="hidden" name="back" value="' . esc_url( $self ) . '">' . wp_nonce_field( 'wbwpv_app_' . $a['id'], '_wpnonce', true, false );
			$h .= '<label>' . esc_html__( 'Add documents', 'wbw-property-verification' ) . ' <input type="file" name="wbwpv_docs[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"></label>';
			/* translators: 1: number of files, 2: MB */
			$h .= '<small>' . esc_html( sprintf( __( 'Up to %1$d files, %2$d MB each. JPG, PNG, WebP or PDF.', 'wbw-property-verification' ), (int) $o['max_files'], (int) $o['max_mb'] ) ) . '</small>';
			$h .= '<textarea name="note" rows="2" maxlength="1000" placeholder="' . esc_attr__( 'Note for our team (optional)', 'wbw-property-verification' ) . '"></textarea>';
			$h .= '<div class="wbwpv-row"><button class="wbwpv-btn">' . esc_html__( 'Send documents', 'wbw-property-verification' ) . '</button></div></form>';
			$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbwpv-inline"><input type="hidden" name="action" value="wbwpv_withdraw"><input type="hidden" name="app" value="' . (int) $a['id'] . '"><input type="hidden" name="back" value="' . esc_url( $self ) . '">' . wp_nonce_field( 'wbwpv_app_' . $a['id'], '_wpnonce', true, false ) . '<button class="wbwpv-link" onclick="return confirm(\'' . esc_js( __( 'Cancel this request and delete its documents?', 'wbw-property-verification' ) ) . '\')">' . esc_html__( 'Cancel request', 'wbw-property-verification' ) . '</button></form>';
		}
		return $h . '</div>';
	}

	private static function form( $uid ) {
		$choices = self::choices( $uid );
		$types   = WBWPV_Core::enabled_types();
		$o       = WBWPV_Core::options();
		$u       = wp_get_current_user();
		if ( ! $choices ) {
			return '<div class="wbwpv-card"><p>' . esc_html__( 'There is nothing you can ask us to verify yet. Add a property or ask us to link your agent profile first.', 'wbw-property-verification' ) . '</p></div>';
		}
		$h  = '<form class="wbwpv-card wbwpv-form" method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$h .= '<h3>' . esc_html__( 'Ask for verification', 'wbw-property-verification' ) . '</h3>';
		$h .= '<input type="hidden" name="action" value="wbwpv_apply"><input type="hidden" name="back" value="' . esc_url( get_permalink() ) . '">' . wp_nonce_field( 'wbwpv_apply', '_wpnonce', true, false );
		$h .= '<fieldset class="wbwpv-types"><legend>' . esc_html__( 'What should we verify?', 'wbw-property-verification' ) . '</legend>';
		$first = true;
		foreach ( $choices as $t => $list ) {
			$h    .= '<label class="wbwpv-type"><input type="radio" name="type" value="' . esc_attr( $t ) . '" ' . checked( $first, true, false ) . ' required><span><b>' . esc_html( $types[ $t ][0] ) . '</b><small>' . esc_html( $types[ $t ][1] ) . '</small></span></label>';
			$first = false;
		}
		$h .= '</fieldset>';
		foreach ( $choices as $t => $list ) {
			if ( 'owner' === $t ) {
				continue;
			}
			$h .= '<label class="wbwpv-subject" data-for="' . esc_attr( $t ) . '"><span>' . esc_html( 'agent' === $t ? __( 'Agent profile', 'wbw-property-verification' ) : ( 'agency' === $t ? __( 'Agency', 'wbw-property-verification' ) : __( 'Property', 'wbw-property-verification' ) ) ) . '</span><select name="subject_' . esc_attr( $t ) . '">';
			foreach ( $list as $id => $name ) {
				$h .= '<option value="' . (int) $id . '">' . esc_html( $name ) . '</option>';
			}
			$h .= '</select></label>';
		}
		$h .= '<div class="wbwpv-grid"><label><span>' . esc_html__( 'Full name (as on your documents)', 'wbw-property-verification' ) . '</span><input type="text" name="full_name" required maxlength="120" value="' . esc_attr( $u->display_name ) . '"></label>';
		$h .= '<label><span>' . esc_html__( 'Phone', 'wbw-property-verification' ) . '</span><input type="tel" name="phone" required maxlength="40"></label>';
		$h .= '<label><span>' . esc_html__( 'Main document', 'wbw-property-verification' ) . '</span><select name="doc_type">';
		foreach ( self::doc_types() as $k => $l ) {
			$h .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>';
		}
		$h .= '</select></label>';
		$h .= '<label><span>' . esc_html__( 'Last 4 characters of the document number', 'wbw-property-verification' ) . '</span><input type="text" name="doc_ref" maxlength="4" pattern="[A-Za-z0-9]{0,4}" autocomplete="off"></label></div>';
		$h .= '<label><span>' . esc_html__( 'Documents', 'wbw-property-verification' ) . '</span><input type="file" name="wbwpv_docs[]" multiple required accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">';
		/* translators: 1: number of files, 2: MB */
		$h .= '<small>' . esc_html( sprintf( __( 'Up to %1$d files, %2$d MB each. JPG, PNG, WebP or PDF. Hide numbers you do not want to share; we only need what proves the details.', 'wbw-property-verification' ), (int) $o['max_files'], (int) $o['max_mb'] ) ) . '</small></label>';
		$h .= '<label><span>' . esc_html__( 'Note for our team (optional)', 'wbw-property-verification' ) . '</span><textarea name="note" rows="3" maxlength="1000"></textarea></label>';
		$h .= '<label class="wbwpv-consent"><input type="checkbox" name="consent" value="1" required> <span>' . esc_html__( 'These documents are mine or I have permission to share them. I agree that they are used only to check the details above, can be seen only by the site\'s review team, and are deleted after the review.', 'wbw-property-verification' ) . '</span></label>';
		$h .= '<div class="wbwpv-row"><button class="wbwpv-btn">' . esc_html__( 'Send for review', 'wbw-property-verification' ) . '</button></div>';
		$h .= '<p class="wbwpv-muted">' . esc_html( $o['disclaimer'] ) . '</p>';
		$h .= '</form>';
		$h .= '<script>(function(){var f=document.querySelector(".wbwpv-form");if(!f){return;}function u(){var v=(f.querySelector("input[name=type]:checked")||{}).value;f.querySelectorAll("[data-for]").forEach(function(l){var on=l.getAttribute("data-for")===v;l.hidden=!on;l.querySelector("select").disabled=!on;});}f.addEventListener("change",u);u();})();</script>';
		return $h;
	}

	public static function doc_types() {
		return apply_filters(
			'wbwpv_doc_types',
			array(
				'nid'      => __( 'National ID card', 'wbw-property-verification' ),
				'passport' => __( 'Passport', 'wbw-property-verification' ),
				'driving'  => __( 'Driving licence', 'wbw-property-verification' ),
				'licence'  => __( 'Agent licence / registration', 'wbw-property-verification' ),
				'trade'    => __( 'Trade licence / company registration', 'wbw-property-verification' ),
				'deed'     => __( 'Deed, title or ownership record', 'wbw-property-verification' ),
				'tax'      => __( 'Tax receipt or utility bill', 'wbw-property-verification' ),
				'poa'      => __( 'Power of attorney / owner\'s permission', 'wbw-property-verification' ),
				'other'    => __( 'Other', 'wbw-property-verification' ),
			)
		);
	}

	/* ------------------------------------------------------------ handlers */

	private static function back( $args ) {
		$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		wp_safe_redirect( add_query_arg( $args, wp_validate_redirect( $back, home_url( '/' ) ) ) . '#wbwpv' );
		exit;
	}

	public static function need_login() {
		auth_redirect();
	}

	public static function handle_apply() {
		if ( ! is_user_logged_in() || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'wbwpv_apply' ) ) {
			wp_die( esc_html__( 'Please log in and try again.', 'wbw-property-verification' ), 403 );
		}
		$uid     = get_current_user_id();
		$type    = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$choices = self::choices( $uid );
		if ( ! isset( $choices[ $type ] ) || empty( $_POST['consent'] ) ) {
			self::back( array( 'wbwpv' => 'invalid' ) );
		}
		$subject = 'owner' === $type ? $uid : ( isset( $_POST[ 'subject_' . $type ] ) ? absint( $_POST[ 'subject_' . $type ] ) : 0 );
		if ( ! isset( $choices[ $type ][ $subject ] ) ) {
			self::back( array( 'wbwpv' => 'invalid' ) );
		}
		if ( WBWPV_Core::open_for( $type, $subject, $uid ) ) {
			self::back( array( 'wbwpv' => 'open' ) );
		}
		if ( count( WBWPV_Core::query( array( 'user' => $uid, 'status' => array( 'pending', 'more' ), 'number' => 20 ) ) ) >= 10 ) {
			self::back( array( 'wbwpv' => 'limit' ) );
		}
		$has_file = false;
		if ( ! empty( $_FILES['wbwpv_docs']['name'] ) && is_array( $_FILES['wbwpv_docs']['name'] ) ) {
			$has_file = (bool) array_filter( array_map( 'strval', wp_unslash( $_FILES['wbwpv_docs']['name'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
		if ( ! $has_file ) {
			self::back( array( 'wbwpv' => 'nofile' ) );
		}
		$dt     = isset( $_POST['doc_type'] ) ? sanitize_key( wp_unslash( $_POST['doc_type'] ) ) : 'other';
		$fields = array(
			'full_name' => isset( $_POST['full_name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['full_name'] ) ), 0, 120 ) : '',
			'phone'     => isset( $_POST['phone'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['phone'] ) ), 0, 40 ) : '',
			'doc_type'  => isset( self::doc_types()[ $dt ] ) ? $dt : 'other',
			'doc_ref'   => isset( $_POST['doc_ref'] ) ? substr( preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_POST['doc_ref'] ) ) ), -4 ) : '',
			'note'      => isset( $_POST['note'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ) ), 0, 1000 ) : '',
			'consent'   => time(),
		);
		$id = WBWPV_Core::create( $uid, $type, $subject, $fields );
		if ( is_wp_error( $id ) ) {
			self::back( array( 'wbwpv' => 'invalid' ) );
		}
		$r = WBWPV_Files::receive( $id, 'wbwpv_docs' );
		if ( ! $r['ok'] ) {
			wp_delete_post( $id, true );
			self::back( array( 'wbwpv' => 'nofile', 'wbwpv_err' => rawurlencode( implode( '|', $r['errors'] ) ) ) );
		}
		WBWPV_Core::mail_team( $id, 'new' );
		self::back( array( 'wbwpv' => 'sent', 'wbwpv_err' => $r['errors'] ? rawurlencode( implode( '|', $r['errors'] ) ) : false ) );
	}

	private static function own_app() {
		$id = isset( $_POST['app'] ) ? absint( $_POST['app'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! is_user_logged_in() || ! $id || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), 'wbwpv_app_' . $id ) ) {
			wp_die( esc_html__( 'Please log in and try again.', 'wbw-property-verification' ), 403 );
		}
		$a = WBWPV_Core::get( $id );
		if ( ! $a || $a['user'] !== get_current_user_id() ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-verification' ), 403 );
		}
		return $a;
	}

	public static function handle_more() {
		$a = self::own_app();
		if ( ! in_array( $a['status'], array( 'pending', 'more' ), true ) ) {
			self::back( array( 'wbwpv' => 'invalid' ) );
		}
		$r    = WBWPV_Files::receive( $a['id'], 'wbwpv_docs' );
		$note = isset( $_POST['note'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['note'] ) ), 0, 1000 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! $r['ok'] && '' === $note ) {
			self::back( array( 'wbwpv' => 'nofile', 'wbwpv_err' => $r['errors'] ? rawurlencode( implode( '|', $r['errors'] ) ) : false ) );
		}
		if ( $note ) {
			WBWPV_Core::log( $a['id'], 'applicant_note', $note );
		}
		if ( 'more' === $a['status'] ) {
			WBWPV_Core::set_status( $a['id'], 'pending' );
		}
		WBWPV_Core::mail_team( $a['id'], 'docs' );
		self::back( array( 'wbwpv' => 'more', 'wbwpv_err' => $r['errors'] ? rawurlencode( implode( '|', $r['errors'] ) ) : false ) );
	}

	public static function handle_withdraw() {
		$a = self::own_app();
		if ( in_array( $a['status'], array( 'pending', 'more' ), true ) ) {
			WBWPV_Files::delete_all( $a['id'] );
			WBWPV_Core::set_status( $a['id'], 'withdrawn' );
			update_post_meta( $a['id'], '_wbwpv_decided', time() );
			WBWPV_Core::log( $a['id'], 'withdrawn' );
		}
		self::back( array( 'wbwpv' => 'withdrawn' ) );
	}

	public static function handle_deldoc() {
		$a   = self::own_app();
		$key = isset( $_POST['doc'] ) ? sanitize_key( wp_unslash( $_POST['doc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( in_array( $a['status'], array( 'pending', 'more' ), true ) ) {
			WBWPV_Files::delete( $a['id'], $key );
		}
		self::back( array( 'wbwpv' => 'deleted' ) );
	}

	/* ------------------------------------------------------------ User Accounts */

	public static function ua_tab( $tabs, $user = null ) {
		if ( ! WBWPV_Core::enabled_types() ) {
			return $tabs;
		}
		$tabs['verification'] = array(
			__( 'Verification', 'wbw-property-verification' ),
			'star',
			static function () {
				return self::page();
			},
			null,
		);
		return $tabs;
	}

	/* ------------------------------------------------------------ badges */

	/**
	 * A "Verified" pill that opens to show what was checked.
	 *
	 * @param string $kind property|agent|agency|user.
	 * @param int    $id   ID.
	 */
	public static function badge( $kind, $id ) {
		$v = WBWPV_Core::verified( $kind, $id );
		if ( ! $v ) {
			return '';
		}
		wp_enqueue_style( 'wbwpv' );
		$label = array(
			'property' => __( 'Verified listing', 'wbw-property-verification' ),
			'agent'    => __( 'Verified agent', 'wbw-property-verification' ),
			'agency'   => __( 'Verified agency', 'wbw-property-verification' ),
			'user'     => __( 'Verified owner', 'wbw-property-verification' ),
		);
		$h = '<details class="wbwpv-badge"><summary><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="currentColor" d="M12 2l2.4 2.2 3.2-.4.9 3.1 2.9 1.5-1 3.1 1 3.1-2.9 1.5-.9 3.1-3.2-.4L12 22l-2.4-2.2-3.2.4-.9-3.1-2.9-1.5 1-3.1-1-3.1 2.9-1.5.9-3.1 3.2.4z"/><path fill="#fff" d="M10.6 15.6l-3.2-3.2 1.4-1.4 1.8 1.8 4.6-4.6 1.4 1.4z"/></svg>' . esc_html( $label[ $kind ] ?? $label['property'] ) . '</summary><div class="wbwpv-pop">' . self::checks_html( $v ) . '</div></details>';
		return $h;
	}

	private static function checks_html( $v ) {
		$types = WBWPV_Core::types();
		$h     = '';
		foreach ( $v['items'] as $type => $info ) {
			$h .= '<p class="wbwpv-pop-t">' . esc_html( $types[ $type ][0] ?? $type ) . '</p><ul class="wbwpv-checks">';
			foreach ( (array) $info['checks'] as $c ) {
				$h .= '<li>' . esc_html( $c ) . '</li>';
			}
			$h .= '</ul>';
			/* translators: %s: date */
			$h .= '<p class="wbwpv-muted">' . esc_html( sprintf( __( 'Checked on %s', 'wbw-property-verification' ), date_i18n( get_option( 'date_format' ), (int) $info['date'] ) ) );
			if ( ! empty( $info['expires'] ) ) {
				/* translators: %s: date */
				$h .= ' · ' . esc_html( sprintf( __( 'valid until %s', 'wbw-property-verification' ), date_i18n( get_option( 'date_format' ), (int) $info['expires'] ) ) );
			}
			$h .= '</p>';
		}
		return $h . '<p class="wbwpv-disc">' . esc_html( WBWPV_Core::options()['disclaimer'] ) . '</p>';
	}

	public static function badge_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'type' => '', 'id' => 0 ), $atts, 'wbw_verified_badge' );
		list( $kind, $id ) = self::guess( $atts['type'], (int) $atts['id'] );
		return $kind ? self::badge( $kind, $id ) : '';
	}

	private static function guess( $type, $id ) {
		if ( 'user' === $type || 'owner' === $type ) {
			return array( 'user', $id ? $id : (int) get_post_field( 'post_author', get_the_ID() ) );
		}
		$id = $id ? $id : (int) get_the_ID();
		$pt = get_post_type( $id );
		$k  = array( 'wbw_property' => 'property', 'wbw_agent' => 'agent', 'wbw_agency' => 'agency' );
		return isset( $k[ $pt ] ) ? array( $k[ $pt ], $id ) : array( '', 0 );
	}

	/** Full "What was verified" box. */
	public static function details( $kind, $id ) {
		$blocks = array();
		$v      = WBWPV_Core::verified( $kind, $id );
		if ( $v ) {
			$blocks[] = $v;
		}
		if ( 'property' === $kind ) {
			$owner = WBWPV_Core::verified( 'user', (int) get_post_field( 'post_author', $id ) );
			if ( $owner && isset( $owner['items']['owner'] ) ) {
				$blocks[] = array( 'items' => array( 'owner' => $owner['items']['owner'] ) );
			}
			$agent = (int) get_post_meta( $id, '_wbw_agent_id', true );
			$av    = $agent ? WBWPV_Core::verified( 'agent', $agent ) : null;
			if ( $av ) {
				$blocks[] = $av;
			}
		}
		if ( ! $blocks ) {
			return '';
		}
		wp_enqueue_style( 'wbwpv' );
		$types = WBWPV_Core::types();
		$h     = '<section class="wbwpv-box"><h3><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M12 2l8 3v6c0 5-3.4 9.4-8 11-4.6-1.6-8-6-8-11V5z"/><path fill="#fff" d="M10.6 15.6l-3.2-3.2 1.4-1.4 1.8 1.8 4.6-4.6 1.4 1.4z"/></svg>' . esc_html__( 'What was verified', 'wbw-property-verification' ) . '</h3><div class="wbwpv-box-g">';
		foreach ( $blocks as $b ) {
			foreach ( $b['items'] as $type => $info ) {
				$h .= '<div><p class="wbwpv-pop-t">' . esc_html( $types[ $type ][0] ?? $type ) . '</p><ul class="wbwpv-checks">';
				foreach ( (array) $info['checks'] as $c ) {
					$h .= '<li>' . esc_html( $c ) . '</li>';
				}
				/* translators: %s: date */
				$h .= '</ul><p class="wbwpv-muted">' . esc_html( sprintf( __( 'Checked on %s', 'wbw-property-verification' ), date_i18n( get_option( 'date_format' ), (int) $info['date'] ) ) ) . '</p></div>';
			}
		}
		return $h . '</div><p class="wbwpv-disc">' . esc_html( WBWPV_Core::options()['disclaimer'] ) . '</p></section>';
	}

	public static function details_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'type' => '', 'id' => 0 ), $atts, 'wbw_verification_details' );
		list( $kind, $id ) = self::guess( $atts['type'], (int) $atts['id'] );
		return $kind ? self::details( $kind, $id ) : '';
	}

	public static function auto_box( $content ) {
		if ( ! WBWPV_Core::options()['show_box'] || ! in_the_loop() || ! is_main_query() || ! is_singular( array( 'wbw_property', 'wbw_agent', 'wbw_agency' ) ) || has_shortcode( $content, 'wbw_verification_details' ) ) {
			return $content;
		}
		list( $kind, $id ) = self::guess( '', get_the_ID() );
		return $content . self::details( $kind, $id );
	}
}
