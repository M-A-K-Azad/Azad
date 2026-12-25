<?php
/**
 * Developer API of the WBW Real Estate suite. Every function is safe to call from any plugin or theme:
 * check function_exists( 'wbw_re_version' ) first, because Core may not be installed.
 *
 * @package WBWCore
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wbw_re_is_active' ) ) {
	/**
	 * Is a suite plugin active (and, with $licensed, does it have a valid key)?
	 *
	 * @param string $slug     e.g. "wbw-property-map".
	 * @param bool   $licensed Also require a valid key.
	 * @return bool
	 */
	function wbw_re_is_active( $slug, $licensed = false ) {
		$cat = WBWCORE_Suite::catalogue();
		if ( ! isset( $cat[ $slug ] ) || ! defined( $cat[ $slug ]['constant'] ) ) {
			return false;
		}
		return $licensed ? WBW_License_Client::is_active( $slug ) : true;
	}
}

if ( ! function_exists( 'wbw_re_version' ) ) {
	/**
	 * Version of an active suite plugin, or '' when it is not active.
	 *
	 * @param string $slug Plugin slug; empty for Core itself.
	 * @return string
	 */
	function wbw_re_version( $slug = '' ) {
		if ( ! $slug ) {
			return WBWCORE_VERSION;
		}
		$cat = WBWCORE_Suite::catalogue();
		return isset( $cat[ $slug ] ) && defined( $cat[ $slug ]['constant'] ) ? (string) constant( $cat[ $slug ]['constant'] ) : '';
	}
}

if ( ! function_exists( 'wbw_re_get_property' ) ) {
	/**
	 * Everything about one property, from WBW Property Manager, with the wbw_re_property_data filter applied.
	 *
	 * @param int $id Property ID.
	 * @return array|null
	 */
	function wbw_re_get_property( $id ) {
		if ( ! function_exists( 'wbw_pm_get_property' ) ) {
			return null;
		}
		$d = wbw_pm_get_property( (int) $id );
		if ( ! $d ) {
			return null;
		}
		if ( function_exists( 'wbw_location' ) ) {
			$terms = get_the_terms( (int) $id, 'wbw_property_location' );
			$d['location_term'] = $terms && ! is_wp_error( $terms ) ? wbw_location( $terms[0] ) : null;
		}
		/**
		 * Change or add property data for every plugin that reads it through Core.
		 *
		 * @param array $d  Property data.
		 * @param int   $id Property ID.
		 */
		return apply_filters( 'wbw_re_property_data', $d, (int) $id );
	}
}

if ( ! function_exists( 'wbw_re_query_properties' ) ) {
	/**
	 * Properties matching filters, as data arrays.
	 *
	 * @param array $filters Same keys as WBW Property Manager's search: keyword, purpose, type, status, location,
	 *                       min_price, max_price, bedrooms, featured, per_page, page, orderby.
	 * @return array{ items: array[], total: int, pages: int }
	 */
	function wbw_re_query_properties( $filters = array() ) {
		if ( ! function_exists( 'wbw_pm_build_query' ) ) {
			return array( 'items' => array(), 'total' => 0, 'pages' => 0 );
		}
		$q     = new WP_Query( wbw_pm_build_query( (array) $filters ) );
		$items = array();
		foreach ( $q->posts as $p ) {
			$d = wbw_re_get_property( $p->ID );
			if ( $d ) {
				$items[] = $d;
			}
		}
		return array( 'items' => $items, 'total' => (int) $q->found_posts, 'pages' => (int) $q->max_num_pages );
	}
}

if ( ! function_exists( 'wbw_re_send_notification' ) ) {
	/**
	 * Email (and SMS / WhatsApp) through Core's settings, logged in WBW Real Estate → Notifications.
	 * Without a valid Core key the email is still sent with wp_mail(), without SMS and log.
	 *
	 * @param array $args to, subject, message, sms (number or "admin"), whatsapp, event, html.
	 * @return array channel => true|WP_Error
	 */
	function wbw_re_send_notification( $args ) {
		if ( ! wbwcore_licensed() ) {
			$a  = wp_parse_args( $args, array( 'to' => get_option( 'admin_email' ), 'subject' => '', 'message' => '' ) );
			$ok = wp_mail( $a['to'], $a['subject'], $a['message'] );
			return array( 'email' => $ok ? true : new WP_Error( 'wbwcore_mail', 'wp_mail failed' ) );
		}
		return WBWCORE_Services::notify( $args );
	}
}

if ( ! function_exists( 'wbw_re_send_sms' ) ) {
	/**
	 * One SMS with the provider chosen in WBW Real Estate → Integrations.
	 *
	 * @return true|WP_Error
	 */
	function wbw_re_send_sms( $to, $message ) {
		if ( ! wbwcore_licensed() ) {
			return new WP_Error( 'wbwcore_unlicensed', __( 'WBW Real Estate Core needs a valid key to send SMS.', 'wbw-real-estate-core' ) );
		}
		$r = WBWCORE_Services::sms( $to, $message );
		WBWCORE_Services::log( 'sms', $to, mb_substr( wp_strip_all_tags( $message ), 0, 60 ), 'sms', true === $r );
		return $r;
	}
}

if ( ! function_exists( 'wbw_re_whatsapp_url' ) ) {
	/** wa.me link to the site's WhatsApp number with a message. */
	function wbw_re_whatsapp_url( $message = '', $number = '' ) {
		return WBWCORE_Services::whatsapp_url( $message, $number );
	}
}

if ( ! function_exists( 'wbw_re_integration' ) ) {
	/**
	 * Settings of one shared integration, keys included (for server-side use only; never print them).
	 *
	 * @param string $name maps | google_maps | mapbox | email | sms | whatsapp | payments | analytics | ai.
	 * @return array Empty when Core has no valid key.
	 */
	function wbw_re_integration( $name ) {
		if ( ! wbwcore_licensed() ) {
			return array();
		}
		$o   = WBWCORE_Settings::all();
		$s   = array( 'WBWCORE_Settings', 'secret' );
		$all = array(
			'maps'        => array( 'provider' => $o['map_provider'], 'lat' => (float) $o['map_lat'], 'lng' => (float) $o['map_lng'], 'zoom' => (int) $o['map_zoom'], 'google_key' => $s( 'google_maps_key' ), 'mapbox_token' => $s( 'mapbox_token' ) ),
			'google_maps' => array( 'key' => $s( 'google_maps_key' ), 'enabled' => '' !== $s( 'google_maps_key' ) ),
			'mapbox'      => array( 'token' => $s( 'mapbox_token' ), 'enabled' => '' !== $s( 'mapbox_token' ) ),
			'email'       => array( 'from_name' => $o['from_name'], 'from_email' => $o['from_email'], 'notify' => $o['notify_email'] ? $o['notify_email'] : get_option( 'admin_email' ), 'smtp' => (bool) $o['smtp_on'] ),
			'sms'         => array( 'provider' => $o['sms_provider'], 'enabled' => 'none' !== $o['sms_provider'], 'country' => $o['sms_country'] ),
			'whatsapp'    => array( 'number' => $o['wa_number'], 'message' => $o['wa_message'], 'url' => WBWCORE_Services::whatsapp_url(), 'cloud' => (bool) $o['wa_cloud'] ),
			'payments'    => array( 'currency' => $o['currency'], 'symbol' => $o['currency_sym'], 'link' => $o['pay_link'], 'note' => $o['pay_note'] ),
			'analytics'   => array( 'ga4' => $o['ga4'], 'pixel' => $o['pixel'], 'track_leads' => (bool) $o['track_leads'] ),
			'ai'          => array( 'provider' => $o['ai_provider'], 'model' => $o['ai_model'], 'key' => $s( 'ai_key' ), 'enabled' => '' !== $s( 'ai_key' ) ),
		);
		/**
		 * Add your own integrations or change these.
		 *
		 * @param array $all name => settings.
		 */
		$all = apply_filters( 'wbw_re_integrations', $all );
		return $all[ $name ] ?? array();
	}
}

if ( ! function_exists( 'wbw_re_setting' ) ) {
	/** One Core setting (not a secret), e.g. wbw_re_setting( 'currency_sym' ). */
	function wbw_re_setting( $key, $fallback = null ) {
		return WBWCORE_Settings::get( $key, $fallback );
	}
}

if ( ! function_exists( 'wbw_re_user_can' ) ) {
	/**
	 * Can the user manage the real estate site (administrators and Real Estate Managers)?
	 *
	 * @param int $user_id 0 for the current user.
	 */
	function wbw_re_user_can( $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		return user_can( $user_id, WBWCORE_Services::CAP ) || user_can( $user_id, 'manage_options' );
	}
}

if ( ! function_exists( 'wbw_re_register_extension' ) ) {
	/**
	 * Show your own add-on on the WBW Real Estate dashboard.
	 *
	 * @param string $slug Unique slug.
	 * @param array  $args name, version, what, url, settings (admin URL).
	 */
	function wbw_re_register_extension( $slug, $args ) {
		$GLOBALS['wbw_re_extensions'][ sanitize_key( $slug ) ] = wp_parse_args( $args, array( 'name' => $slug, 'version' => '', 'what' => '', 'url' => '', 'settings' => '' ) );
	}
}

if ( ! function_exists( 'wbw_re_extensions' ) ) {
	/** Add-ons registered with wbw_re_register_extension() or the wbw_re_extensions filter. */
	function wbw_re_extensions() {
		return apply_filters( 'wbw_re_extensions', isset( $GLOBALS['wbw_re_extensions'] ) ? (array) $GLOBALS['wbw_re_extensions'] : array() );
	}
}
