<?php
/**
 * The My Account dashboard: overview, profile, saved homes, listings, enquiries,
 * viewings and account settings. Other WBW plugins add sections with the
 * "wbwua_tabs" filter (Messaging adds Messages, Property Alerts adds Alerts).
 *
 * @package WBWUserAccounts
 */

defined( 'ABSPATH' ) || exit;

class WBWUA_Dashboard {

	public static function init() {
		add_action( 'wbwua_form_profile', array( __CLASS__, 'save_profile' ) );
		add_action( 'wbwua_form_email', array( __CLASS__, 'save_email' ) );
		add_action( 'wbwua_form_password', array( __CLASS__, 'save_password' ) );
		add_action( 'wbwua_form_delete', array( __CLASS__, 'delete_account' ) );
	}

	/* ------------------------------------------------------------ sections */

	/**
	 * Sections of the dashboard: key => [label, icon, callback, count (or null)].
	 */
	public static function tabs( $user ) {
		$type = WBWUA_Core::type_of( $user );
		$tabs = array(
			'overview' => array( __( 'Overview', 'wbw-user-accounts' ), 'home', array( __CLASS__, 'overview' ), null ),
			'profile'  => array( __( 'My profile', 'wbw-user-accounts' ), 'user', array( __CLASS__, 'profile' ), null ),
		);
		if ( shortcode_exists( 'wbw_favorites' ) && class_exists( 'WBWFAV_Core' ) ) {
			$tabs['saved'] = array( __( 'Saved properties', 'wbw-user-accounts' ), 'heart', array( __CLASS__, 'saved' ), count( WBWFAV_Core::user_ids( $user->ID ) ) );
		}
		if ( shortcode_exists( 'wbw_my_properties' ) ) {
			$mine = class_exists( 'WBWSUB_Core' ) ? WBWSUB_Core::user_count( $user->ID ) : 0;
			if ( $mine || in_array( $type, array( 'owner', 'agent', '' ), true ) ) {
				$tabs['listings'] = array( __( 'My properties', 'wbw-user-accounts' ), 'building', array( __CLASS__, 'listings' ), $mine );
			}
		}
		if ( post_type_exists( 'wbw_inquiry' ) ) {
			$tabs['enquiries'] = array( __( 'My enquiries', 'wbw-user-accounts' ), 'mail', array( __CLASS__, 'enquiries' ), count( self::enquiry_ids( $user ) ) );
		}
		if ( post_type_exists( 'wbw_booking' ) ) {
			$tabs['viewings'] = array( __( 'My viewings', 'wbw-user-accounts' ), 'calendar', array( __CLASS__, 'viewings' ), count( self::booking_ids( $user, true ) ) );
		}
		$tabs = (array) apply_filters( 'wbwua_tabs', $tabs, $user );
		$tabs['settings'] = array( __( 'Account settings', 'wbw-user-accounts' ), 'gear', array( __CLASS__, 'settings' ), null );
		return $tabs;
	}

	private static function icon( $name ) {
		$p = array(
			'home'     => '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
			'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
			'heart'    => '<path d="M12 21s-7.5-4.6-9.5-9.2C1 8.3 3.4 5 6.8 5c2 0 3.6 1.1 5.2 3 1.6-1.9 3.2-3 5.2-3C20.6 5 23 8.3 21.5 11.8 19.5 16.4 12 21 12 21z"/>',
			'building' => '<path d="M4 21V5l8-3v19M12 21h8V9l-8-3M8 9h.01M8 13h.01M8 17h.01M16 13h.01M16 17h.01"/>',
			'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
			'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
			'chat'     => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 21l1.9-5.4A8 8 0 1 1 21 12z"/>',
			'bell'     => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 21h4"/>',
			'gear'     => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
			'card'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
			'star'     => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
			'receipt'  => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2zM9 8h6M9 12h6M9 16h4"/>',
			'out'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
		);
		return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $p[ $name ] ?? $p['home'] ) . '</svg>';
	}

	public static function url( $tab = '', $args = array() ) {
		$url = WBWUA_Core::page_url( 'overview' === $tab ? '' : $tab, $args );
		if ( '' === $url ) {
			$url = add_query_arg( array_merge( $tab && 'overview' !== $tab ? array( 'wbwua' => $tab ) : array(), $args ), get_permalink() ? get_permalink() : home_url( '/' ) );
		}
		return $url;
	}

	public static function render( $view ) {
		$user = wp_get_current_user();
		$tabs = self::tabs( $user );
		$view = isset( $tabs[ $view ] ) ? $view : 'overview';
		$nav  = '';
		foreach ( $tabs as $k => $t ) {
			$count = null !== $t[3] && (int) $t[3] > 0 ? '<b>' . (int) $t[3] . '</b>' : '';
			$nav  .= '<a href="' . esc_url( self::url( $k ) ) . '"' . ( $k === $view ? ' class="is-active" aria-current="page"' : '' ) . '>' . self::icon( $t[1] ) . '<span>' . esc_html( $t[0] ) . '</span>' . $count . '</a>';
		}
		$nav .= '<a href="' . esc_url( wp_logout_url( WBWUA_Core::page_url() ? WBWUA_Core::page_url() : home_url( '/' ) ) ) . '" class="is-out">' . self::icon( 'out' ) . '<span>' . esc_html__( 'Log out', 'wbw-user-accounts' ) . '</span></a>';
		$h  = '<div class="wbwua wbwua-dash alignwide" style="' . WBWUA_Forms::style() . '">';
		$h .= '<aside class="wbwua-side"><div class="wbwua-me">' . WBWUA_Core::avatar_html( $user->ID, 56 ) . '<div><strong>' . esc_html( $user->display_name ) . '</strong><span>' . esc_html( WBWUA_Core::type_label( $user ) ) . '</span></div></div><nav class="wbwua-nav" aria-label="' . esc_attr__( 'My account', 'wbw-user-accounts' ) . '">' . $nav . '</nav></aside>';
		$h .= '<main class="wbwua-main"><h2 class="wbwua-h">' . esc_html( $tabs[ $view ][0] ) . '</h2>' . WBWUA_Forms::notice() . call_user_func( $tabs[ $view ][2], $user ) . '</main></div>';
		return $h;
	}

	/* ------------------------------------------------------------ overview */

	public static function overview( $user ) {
		$tabs  = self::tabs( $user );
		$first = $user->first_name ? $user->first_name : $user->display_name;
		/* translators: %s: first name */
		$h  = '<div class="wbwua-hello"><p><strong>' . esc_html( sprintf( __( 'Hello, %s!', 'wbw-user-accounts' ), $first ) ) . '</strong> ' . esc_html__( 'Here is everything in one place.', 'wbw-user-accounts' ) . '</p>';
		if ( 'agent' === WBWUA_Core::type_of( $user ) && ! WBWUA_Core::agent_approved( $user->ID ) ) {
			$h .= '<p class="wbwua-note is-info">' . esc_html__( 'Your agent account is being checked. We will let you know when your agent profile is live.', 'wbw-user-accounts' ) . '</p>';
		}
		$h .= '</div><div class="wbwua-tiles">';
		foreach ( $tabs as $k => $t ) {
			if ( null === $t[3] ) {
				continue;
			}
			$h .= '<a class="wbwua-tile" href="' . esc_url( self::url( $k ) ) . '">' . self::icon( $t[1] ) . '<strong>' . number_format_i18n( (int) $t[3] ) . '</strong><span>' . esc_html( $t[0] ) . '</span></a>';
		}
		$h .= '</div>';
		$acts = '';
		if ( class_exists( 'WBWSUB_Core' ) && in_array( WBWUA_Core::type_of( $user ), array( 'owner', 'agent', '' ), true ) ) {
			$acts .= '<a class="wbwua-btn" href="' . esc_url( WBWSUB_Core::page_url( 'submit' ) ) . '">' . esc_html__( '+ List a property', 'wbw-user-accounts' ) . '</a>';
		}
		$search = get_post_type_archive_link( 'wbw_property' );
		if ( class_exists( 'WBWPS_Search' ) && (int) WBWPS_Search::options()['results_page'] ) {
			$search = get_permalink( (int) WBWPS_Search::options()['results_page'] );
		}
		if ( $search ) {
			$acts .= '<a class="wbwua-btn is-ghost" href="' . esc_url( $search ) . '">' . esc_html__( 'Find properties', 'wbw-user-accounts' ) . '</a>';
		}
		$h .= $acts ? '<div class="wbwua-acts">' . $acts . '</div>' : '';
		$viewed = array_slice( WBWUA_Core::viewed( $user->ID ), 0, 4 );
		if ( $viewed ) {
			$h .= '<h3 class="wbwua-h3">' . esc_html__( 'Recently viewed', 'wbw-user-accounts' ) . '</h3>' . self::cards( $viewed );
		}
		return $h;
	}

	/** Property cards in the same look as the rest of the site. */
	public static function cards( $ids ) {
		if ( class_exists( 'WBWPL_Render' ) ) {
			WBWPL_Render::enqueue();
		} elseif ( wp_style_is( 'wbwpm-front', 'registered' ) ) {
			wp_enqueue_style( 'wbwpm-front' );
		}
		$cards = '';
		foreach ( $ids as $id ) {
			$cards .= function_exists( 'wbw_pl_render_card' ) ? wbw_pl_render_card( $id, array( 'layout' => 'grid' ) ) : ( class_exists( 'WBWPM_Frontend' ) ? WBWPM_Frontend::card( $id ) : '<p><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></p>' );
		}
		$cols = min( 4, max( 1, count( $ids ) ) );
		return function_exists( 'wbw_pl_render_card' ) ? '<div class="wbw-pl wbw-pl-layout-grid wbwua-cards" style="--wbw-pl-cols:' . $cols . '"><div class="wbw-pl-items">' . $cards . '</div></div>' : '<div class="wbwpm-grid wbwua-cards" style="--wbw-cols:' . $cols . '">' . $cards . '</div>';
	}

	/* ------------------------------------------------------------ profile */

	public static function profile( $user ) {
		$photo = (int) get_user_meta( $user->ID, WBWUA_Core::PHOTO, true );
		$h     = '<form class="wbwua-form is-wide" method="post" enctype="multipart/form-data" action="' . esc_url( self::url( 'profile' ) ) . '">';
		$h    .= '<div class="wbwua-photo">' . WBWUA_Core::avatar_html( $user->ID, 96 ) . '<div><label class="wbwua-btn is-ghost is-small"><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" hidden data-preview> ' . esc_html__( 'Change photo', 'wbw-user-accounts' ) . '</label>';
		$h    .= $photo ? ' <label class="wbwua-check"><input type="checkbox" name="remove_photo" value="1"> ' . esc_html__( 'Remove photo', 'wbw-user-accounts' ) . '</label>' : '';
		$h    .= '<small>' . esc_html__( 'JPG, PNG or WebP, up to 3 MB.', 'wbw-user-accounts' ) . '</small></div></div>';
		$h    .= '<div class="wbwua-grid">';
		$h    .= self::input( 'first_name', __( 'First name', 'wbw-user-accounts' ), $user->first_name, 'autocomplete="given-name" required' );
		$h    .= self::input( 'last_name', __( 'Last name', 'wbw-user-accounts' ), $user->last_name, 'autocomplete="family-name"' );
		$h    .= self::input( 'phone', __( 'Phone / WhatsApp', 'wbw-user-accounts' ), (string) get_user_meta( $user->ID, WBWUA_Core::PHONE, true ), 'type="tel" autocomplete="tel"' );
		$h    .= self::input( 'city', __( 'City / area', 'wbw-user-accounts' ), (string) get_user_meta( $user->ID, 'wbwua_city', true ), 'autocomplete="address-level2"' );
		$h    .= '</div>';
		$types = WBWUA_Core::options()['types'];
		$type  = WBWUA_Core::type_of( $user );
		if ( $type && count( $types ) > 1 ) {
			$h .= '<p class="wbwua-f"><label for="wbwua-type">' . esc_html__( 'I am', 'wbw-user-accounts' ) . '</label><select id="wbwua-type" name="type">';
			foreach ( $types as $k ) {
				if ( 'agent' === $k && 'agent' !== $type ) {
					continue; // Becoming an agent needs a check by the site owner.
				}
				$h .= '<option value="' . esc_attr( $k ) . '" ' . selected( $type, $k, false ) . '>' . esc_html( WBWUA_Core::types()[ $k ][1] ) . '</option>';
			}
			$h .= '</select></p>';
		}
		$h .= '<p class="wbwua-f"><label for="wbwua-bio">' . esc_html__( 'About me', 'wbw-user-accounts' ) . '</label><textarea id="wbwua-bio" name="description" rows="4" maxlength="1000">' . esc_textarea( (string) get_user_meta( $user->ID, 'description', true ) ) . '</textarea><small>' . esc_html__( 'Optional. Agents and owners: a few words help buyers trust you.', 'wbw-user-accounts' ) . '</small></p>';
		$h .= '<input type="hidden" name="wbwua_do" value="profile">' . wp_nonce_field( 'wbwua_profile', 'wbwua_nonce', false, false );
		$h .= '<button type="submit" class="wbwua-btn">' . esc_html__( 'Save profile', 'wbw-user-accounts' ) . '</button></form>';
		if ( class_exists( 'WBWAG_Core' ) ) {
			$agent = WBWAG_Core::agent_for_user( $user->ID );
			if ( $agent ) {
				$h .= '<p class="wbwua-note is-info">' . esc_html__( 'Your public agent profile:', 'wbw-user-accounts' ) . ' <a href="' . esc_url( get_permalink( $agent ) ) . '">' . esc_html( get_the_title( $agent ) ) . '</a>. ' . esc_html__( 'Ask the site owner to change its details.', 'wbw-user-accounts' ) . '</p>';
			}
		}
		return $h;
	}

	private static function input( $name, $label, $value, $attrs = '' ) {
		$id = 'wbwua-p-' . $name;
		return '<p class="wbwua-f"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><input id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" ' . ( false === strpos( $attrs, 'type=' ) ? 'type="text" ' : '' ) . $attrs . '></p>';
	}

	public static function save_profile( $in ) {
		$user = wp_get_current_user();
		if ( ! $user->ID ) {
			return;
		}
		$first = sanitize_text_field( $in['first_name'] ?? '' );
		$last  = sanitize_text_field( $in['last_name'] ?? '' );
		if ( '' === $first ) {
			WBWUA_Forms::error( __( 'Please enter your first name.', 'wbw-user-accounts' ) );
			return;
		}
		$args = array(
			'ID'           => $user->ID,
			'first_name'   => $first,
			'last_name'    => $last,
			'display_name' => trim( $first . ' ' . $last ),
			'description'  => sanitize_textarea_field( $in['description'] ?? '' ),
		);
		$type = sanitize_key( $in['type'] ?? '' );
		$cur  = WBWUA_Core::type_of( $user );
		if ( $cur && $type && $type !== $cur && 'agent' !== $type && 'agent' !== $cur && in_array( $type, WBWUA_Core::options()['types'], true ) ) {
			$args['role'] = WBWUA_Core::types()[ $type ][0];
		}
		wp_update_user( $args );
		update_user_meta( $user->ID, WBWUA_Core::PHONE, preg_replace( '/[^0-9+\-\s()]/', '', (string) ( $in['phone'] ?? '' ) ) );
		update_user_meta( $user->ID, 'wbwua_city', sanitize_text_field( $in['city'] ?? '' ) );
		if ( ! empty( $in['remove_photo'] ) ) {
			$old = (int) get_user_meta( $user->ID, WBWUA_Core::PHOTO, true );
			delete_user_meta( $user->ID, WBWUA_Core::PHOTO );
			if ( $old && (int) get_post_field( 'post_author', $old ) === $user->ID ) {
				wp_delete_attachment( $old, true );
			}
		}
		if ( ! empty( $_FILES['photo']['name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- checked in WBWUA_Forms::handle().
			$file = $_FILES['photo']; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
			$type = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
			if ( ! in_array( $type['type'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
				WBWUA_Forms::error( __( 'Please choose a JPG, PNG or WebP photo.', 'wbw-user-accounts' ) );
				return;
			}
			if ( (int) $file['size'] > 3 * MB_IN_BYTES ) {
				WBWUA_Forms::error( __( 'The photo is larger than 3 MB. Please choose a smaller one.', 'wbw-user-accounts' ) );
				return;
			}
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$id = media_handle_upload( 'photo', 0, array( 'post_author' => $user->ID, 'post_title' => $user->display_name ) );
			if ( is_wp_error( $id ) ) {
				WBWUA_Forms::error( $id->get_error_message() );
				return;
			}
			$old = (int) get_user_meta( $user->ID, WBWUA_Core::PHOTO, true );
			update_user_meta( $user->ID, WBWUA_Core::PHOTO, (int) $id );
			if ( $old && (int) get_post_field( 'post_author', $old ) === $user->ID ) {
				wp_delete_attachment( $old, true );
			}
		}
		do_action( 'wbwua_profile_saved', $user->ID, $in );
		wp_safe_redirect( self::url( 'profile', array( 'wbwua_msg' => 'saved' ) ) );
		exit;
	}

	/* ------------------------------------------------------------ other plugins */

	public static function saved() {
		return do_shortcode( '[wbw_favorites title=""]' );
	}

	public static function listings() {
		$h = '';
		if ( class_exists( 'WBWSUB_Core' ) ) {
			$h .= '<div class="wbwua-acts"><a class="wbwua-btn" href="' . esc_url( WBWSUB_Core::page_url( 'submit' ) ) . '">' . esc_html__( '+ List a property', 'wbw-user-accounts' ) . '</a></div>';
		}
		return $h . do_shortcode( '[wbw_my_properties]' );
	}

	public static function enquiry_ids( $user ) {
		if ( ! post_type_exists( 'wbw_inquiry' ) ) {
			return array();
		}
		return get_posts(
			array(
				'post_type'   => 'wbw_inquiry',
				'post_status' => class_exists( 'WBWIQ_Core' ) ? array_keys( WBWIQ_Core::statuses() ) : 'any',
				'numberposts' => 50,
				'fields'      => 'ids',
				'meta_key'    => '_wbwiq_email', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $user->user_email, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}

	public static function enquiries( $user ) {
		$ids = self::enquiry_ids( $user );
		if ( ! $ids ) {
			return '<p class="wbwua-empty">' . esc_html__( 'You have not sent any enquiries yet. Use the form on a property page to ask the agent a question.', 'wbw-user-accounts' ) . '</p>';
		}
		$label = array(
			'wbwiq_new'         => __( 'Sent', 'wbw-user-accounts' ),
			'wbwiq_contacted'   => __( 'Agent in touch', 'wbw-user-accounts' ),
			'wbwiq_viewing'     => __( 'Viewing planned', 'wbw-user-accounts' ),
			'wbwiq_negotiating' => __( 'In talks', 'wbw-user-accounts' ),
			'wbwiq_won'         => __( 'Done', 'wbw-user-accounts' ),
			'wbwiq_lost'        => __( 'Closed', 'wbw-user-accounts' ),
		);
		$h = '<ul class="wbwua-list">';
		foreach ( $ids as $id ) {
			$p   = get_post( $id );
			$pid = absint( get_post_meta( $id, '_wbwiq_property_id', true ) );
			$st  = $label[ $p->post_status ] ?? '';
			$h  .= '<li class="wbwua-item">' . ( $pid && has_post_thumbnail( $pid ) ? get_the_post_thumbnail( $pid, 'thumbnail', array( 'class' => 'wbwua-thumb', 'loading' => 'lazy' ) ) : '<span class="wbwua-thumb is-icon">' . self::icon( 'mail' ) . '</span>' );
			$h  .= '<div class="wbwua-item-b"><strong>' . ( $pid ? '<a href="' . esc_url( get_permalink( $pid ) ) . '">' . esc_html( get_the_title( $pid ) ) . '</a>' : esc_html__( 'General enquiry', 'wbw-user-accounts' ) ) . '</strong>';
			$h  .= '<span>' . esc_html( get_the_date( '', $p ) ) . ' · ' . esc_html( wp_trim_words( $p->post_content, 16 ) ) . '</span></div><em class="wbwua-st is-' . esc_attr( str_replace( 'wbwiq_', '', $p->post_status ) ) . '">' . esc_html( $st ) . '</em></li>';
		}
		return $h . '</ul>';
	}

	public static function booking_ids( $user, $upcoming = false ) {
		if ( ! post_type_exists( 'wbw_booking' ) ) {
			return array();
		}
		$args = array(
			'post_type'   => 'wbw_booking',
			'post_status' => $upcoming ? array( 'wbwbk_pending', 'wbwbk_confirmed' ) : array( 'wbwbk_pending', 'wbwbk_confirmed', 'wbwbk_completed', 'wbwbk_cancelled' ),
			'numberposts' => 50,
			'fields'      => 'ids',
			'meta_query'  => array( array( 'key' => '_wbwbk_email', 'value' => $user->user_email ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'meta_value_num',
			'meta_key'    => '_wbwbk_start', // phpcs:ignore WordPress.DB.SlowDBQuery
			'order'       => 'DESC',
		);
		if ( $upcoming ) {
			$args['meta_query'][] = array( 'key' => '_wbwbk_start', 'value' => time(), 'compare' => '>=', 'type' => 'NUMERIC' );
		}
		return get_posts( $args );
	}

	public static function viewings( $user ) {
		$ids = self::booking_ids( $user );
		if ( ! $ids || ! class_exists( 'WBWBK_Core' ) ) {
			return '<p class="wbwua-empty">' . esc_html__( 'No viewings yet. Click "Book a viewing" on a property page to visit it.', 'wbw-user-accounts' ) . '</p>';
		}
		$labels = WBWBK_Core::statuses();
		$h      = '<ul class="wbwua-list">';
		foreach ( $ids as $id ) {
			$b    = WBWBK_Core::get( $id );
			$past = $b['start'] && $b['start'] < time();
			$h   .= '<li class="wbwua-item' . ( $past ? ' is-past' : '' ) . '">' . ( $b['property_id'] && has_post_thumbnail( $b['property_id'] ) ? get_the_post_thumbnail( $b['property_id'], 'thumbnail', array( 'class' => 'wbwua-thumb', 'loading' => 'lazy' ) ) : '<span class="wbwua-thumb is-icon">' . self::icon( 'calendar' ) . '</span>' );
			$h   .= '<div class="wbwua-item-b"><strong><a href="' . esc_url( $b['property_url'] ) . '">' . esc_html( $b['property_title'] ) . '</a></strong><span>' . esc_html( $b['when'] ) . ( $b['agent_name'] ? ' · ' . esc_html( $b['agent_name'] ) : '' ) . '</span></div>';
			$h   .= '<em class="wbwua-st is-' . esc_attr( str_replace( 'wbwbk_', '', $b['status'] ) ) . '">' . esc_html( $labels[ $b['status'] ] ?? '' ) . '</em>';
			if ( ! $past && in_array( $b['status'], array( 'wbwbk_pending', 'wbwbk_confirmed' ), true ) ) {
				$h .= '<a class="wbwua-btn is-ghost is-small" href="' . esc_url( WBWBK_Core::manage_url( $b ) ) . '">' . esc_html__( 'Change or cancel', 'wbw-user-accounts' ) . '</a>';
			}
			$h .= '</li>';
		}
		return $h . '</ul>';
	}

	/* ------------------------------------------------------------ settings */

	public static function settings( $user ) {
		$h  = '<section class="wbwua-box"><h3 class="wbwua-h3">' . esc_html__( 'Email address', 'wbw-user-accounts' ) . '</h3><form class="wbwua-form is-wide" method="post" action="' . esc_url( self::url( 'settings' ) ) . '"><div class="wbwua-grid">';
		$h .= self::input( 'new_email', __( 'Email', 'wbw-user-accounts' ), $user->user_email, 'type="email" required autocomplete="email"' );
		$h .= '<p class="wbwua-f"><label for="wbwua-cur1">' . esc_html__( 'Current password', 'wbw-user-accounts' ) . '</label><input id="wbwua-cur1" type="password" name="current" required autocomplete="current-password"></p></div>';
		$h .= '<input type="hidden" name="wbwua_do" value="email">' . wp_nonce_field( 'wbwua_email', 'wbwua_nonce', false, false ) . '<button class="wbwua-btn" type="submit">' . esc_html__( 'Change email', 'wbw-user-accounts' ) . '</button></form></section>';

		$h .= '<section class="wbwua-box"><h3 class="wbwua-h3">' . esc_html__( 'Password', 'wbw-user-accounts' ) . '</h3><form class="wbwua-form is-wide" method="post" action="' . esc_url( self::url( 'settings' ) ) . '">';
		$h .= '<input type="text" name="user" value="' . esc_attr( $user->user_login ) . '" autocomplete="username" hidden><div class="wbwua-grid">';
		$h .= '<p class="wbwua-f"><label for="wbwua-cur2">' . esc_html__( 'Current password', 'wbw-user-accounts' ) . '</label><input id="wbwua-cur2" type="password" name="current" required autocomplete="current-password"></p>';
		$h .= '<p class="wbwua-f"><label for="wbwua-new">' . esc_html__( 'New password', 'wbw-user-accounts' ) . '</label><span class="wbwua-pwd"><input id="wbwua-new" type="password" name="pwd" required minlength="8" autocomplete="new-password" data-meter><button type="button" class="wbwua-eye" aria-controls="wbwua-new">' . esc_html__( 'Show', 'wbw-user-accounts' ) . '</button></span></p></div>';
		$h .= '<div class="wbwua-meter" aria-live="polite" hidden><span></span><em></em></div>';
		$h .= '<input type="hidden" name="wbwua_do" value="password">' . wp_nonce_field( 'wbwua_password', 'wbwua_nonce', false, false ) . '<button class="wbwua-btn" type="submit">' . esc_html__( 'Change password', 'wbw-user-accounts' ) . '</button></form></section>';

		$h .= apply_filters( 'wbwua_settings_sections', '', $user );

		if ( WBWUA_Core::options()['allow_delete'] ) {
			$h .= '<section class="wbwua-box is-danger"><h3 class="wbwua-h3">' . esc_html__( 'Delete my account', 'wbw-user-accounts' ) . '</h3>';
			if ( ! WBWUA_Core::is_member( $user->ID ) ) {
				$h .= '<p>' . esc_html__( 'Site staff accounts are deleted by an administrator in Users.', 'wbw-user-accounts' ) . '</p></section>';
			} else {
				$h .= '<p>' . esc_html__( 'This removes your account, profile, saved properties, messages and alerts for good. Properties you listed stay on the website with the site owner.', 'wbw-user-accounts' ) . '</p>';
				$h .= '<form class="wbwua-form is-wide" method="post" action="' . esc_url( self::url( 'settings' ) ) . '"><div class="wbwua-grid">';
				$h .= '<p class="wbwua-f"><label for="wbwua-del">' . esc_html__( 'Type DELETE to confirm', 'wbw-user-accounts' ) . '</label><input id="wbwua-del" name="confirm" required autocomplete="off" pattern="DELETE"></p>';
				$h .= '<p class="wbwua-f"><label for="wbwua-cur3">' . esc_html__( 'Current password', 'wbw-user-accounts' ) . '</label><input id="wbwua-cur3" type="password" name="current" required autocomplete="current-password"></p></div>';
				$h .= '<input type="hidden" name="wbwua_do" value="delete">' . wp_nonce_field( 'wbwua_delete', 'wbwua_nonce', false, false ) . '<button class="wbwua-btn is-danger" type="submit">' . esc_html__( 'Delete my account', 'wbw-user-accounts' ) . '</button></form></section>';
			}
		}
		return $h;
	}

	private static function password_ok( $user, $in ) {
		if ( ! wp_check_password( (string) ( $in['current'] ?? '' ), $user->user_pass, $user->ID ) ) {
			WBWUA_Forms::error( __( 'Your current password is not right.', 'wbw-user-accounts' ) );
			return false;
		}
		return true;
	}

	public static function save_email( $in ) {
		$user  = wp_get_current_user();
		$email = sanitize_email( $in['new_email'] ?? '' );
		if ( ! $user->ID || ! self::password_ok( $user, $in ) ) {
			return;
		}
		if ( ! is_email( $email ) ) {
			WBWUA_Forms::error( __( 'Please enter a valid email address.', 'wbw-user-accounts' ) );
			return;
		}
		$other = email_exists( $email );
		if ( $other && (int) $other !== $user->ID ) {
			WBWUA_Forms::error( __( 'Another account already uses this email.', 'wbw-user-accounts' ) );
			return;
		}
		wp_update_user( array( 'ID' => $user->ID, 'user_email' => $email ) );
		wp_safe_redirect( self::url( 'settings', array( 'wbwua_msg' => 'email' ) ) );
		exit;
	}

	public static function save_password( $in ) {
		$user = wp_get_current_user();
		$pwd  = (string) ( $in['pwd'] ?? '' );
		if ( ! $user->ID || ! self::password_ok( $user, $in ) ) {
			return;
		}
		if ( strlen( $pwd ) < 8 ) {
			WBWUA_Forms::error( __( 'Please choose a password with at least 8 characters.', 'wbw-user-accounts' ) );
			return;
		}
		wp_update_user( array( 'ID' => $user->ID, 'user_pass' => $pwd ) );
		wp_safe_redirect( self::url( 'settings', array( 'wbwua_msg' => 'password' ) ) );
		exit;
	}

	public static function delete_account( $in ) {
		$user = wp_get_current_user();
		if ( ! $user->ID || ! WBWUA_Core::options()['allow_delete'] || ! WBWUA_Core::is_member( $user->ID ) ) {
			return;
		}
		if ( 'DELETE' !== trim( (string) ( $in['confirm'] ?? '' ) ) ) {
			WBWUA_Forms::error( __( 'Please type DELETE in capital letters.', 'wbw-user-accounts' ) );
			return;
		}
		if ( ! self::password_ok( $user, $in ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		$admins   = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID', 'orderby' => 'ID' ) );
		$reassign = $admins ? (int) $admins[0] : null;
		do_action( 'wbwua_delete_account', $user->ID );
		$photo = (int) get_user_meta( $user->ID, WBWUA_Core::PHOTO, true );
		if ( $photo ) {
			wp_delete_attachment( $photo, true );
		}
		$id = $user->ID;
		wp_logout();
		wp_delete_user( $id, $reassign );
		wp_safe_redirect( WBWUA_Core::page_url( 'login', array( 'wbwua_msg' => 'deleted' ) ) ? WBWUA_Core::page_url( 'login', array( 'wbwua_msg' => 'deleted' ) ) : home_url( '/' ) );
		exit;
	}
}
