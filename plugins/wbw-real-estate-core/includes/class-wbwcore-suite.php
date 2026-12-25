<?php
/**
 * The 30 plugins of the WBW Real Estate suite: what they do, whether they are installed,
 * active, up to date, licensed, and whether a copy is installed twice.
 *
 * @package WBWCore
 */

defined( 'ABSPATH' ) || exit;

class WBWCORE_Suite {

	const SITE = 'https://webbuilderwordpress.com/';

	/**
	 * Catalogue: slug => [ name, version constant, group, one line, tutorial page slug ].
	 *
	 * @return array[]
	 */
	public static function catalogue() {
		$c = array(
			'wbw-property-manager'      => array( 'WBW Property Manager', 'WBWPM_VERSION', 'foundation', __( 'Properties, types, locations, prices and every property field. Needed by the others.', 'wbw-real-estate-core' ) ),
			'wbw-real-estate-core'      => array( 'WBW Real Estate Core and Integrations', 'WBWCORE_VERSION', 'foundation', __( 'This dashboard, shared integrations, notifications and the developer API.', 'wbw-real-estate-core' ) ),
			'wbw-property-locations'    => array( 'WBW Property Locations', 'WBWLOC_VERSION', 'foundation', __( 'Location pages, directories and area guides.', 'wbw-real-estate-core' ) ),
			'wbw-property-search'       => array( 'WBW Property Search and Filter', 'WBWPS_VERSION', 'find', __( 'Search forms with filters and a results page.', 'wbw-real-estate-core' ) ),
			'wbw-property-listings'     => array( 'WBW Property Listings', 'WBWPL_VERSION', 'find', __( 'Property grids, lists and carousels.', 'wbw-real-estate-core' ) ),
			'wbw-property-details'      => array( 'WBW Property Details Pro', 'WBWPD_VERSION', 'find', __( 'A complete single property page.', 'wbw-real-estate-core' ) ),
			'wbw-property-map'          => array( 'WBW Property Map', 'WBWMAP_VERSION', 'find', __( 'Properties on an interactive map.', 'wbw-real-estate-core' ) ),
			'wbw-property-favorites'    => array( 'WBW Property Favorites', 'WBWFAV_VERSION', 'find', __( 'Saved properties for visitors.', 'wbw-real-estate-core' ) ),
			'wbw-property-comparison'   => array( 'WBW Property Comparison', 'WBWCMP_VERSION', 'find', __( 'Compare properties side by side.', 'wbw-real-estate-core' ) ),
			'wbw-property-gallery'      => array( 'WBW Property Gallery', 'WBWPG_VERSION', 'media', __( 'Photo galleries with a lightbox.', 'wbw-real-estate-core' ) ),
			'wbw-virtual-tour'          => array( 'WBW Virtual Property Tour', 'WBWVT_VERSION', 'media', __( '360° tours and videos.', 'wbw-real-estate-core' ) ),
			'wbw-floor-plans'           => array( 'WBW Property Floor Plans', 'WBWFP_VERSION', 'media', __( 'Floor plans with rooms and sizes.', 'wbw-real-estate-core' ) ),
			'wbw-agent-manager'         => array( 'WBW Agent and Agency Manager', 'WBWAG_VERSION', 'people', __( 'Agent and agency profiles.', 'wbw-real-estate-core' ) ),
			'wbw-user-accounts'         => array( 'WBW User Accounts', 'WBWUA_VERSION', 'people', __( 'Sign up, log in and a user dashboard.', 'wbw-real-estate-core' ) ),
			'wbw-property-verification' => array( 'WBW Property Verification', 'WBWPV_VERSION', 'people', __( 'Verified owners, agents and listings.', 'wbw-real-estate-core' ) ),
			'wbw-reviews'               => array( 'WBW Real Estate Reviews', 'WBWRV_VERSION', 'people', __( 'Reviews of properties, agents and agencies.', 'wbw-real-estate-core' ) ),
			'wbw-inquiry-manager'       => array( 'WBW Property Inquiry Manager', 'WBWIQ_VERSION', 'leads', __( 'Inquiry forms and a lead inbox.', 'wbw-real-estate-core' ) ),
			'wbw-property-booking'      => array( 'WBW Property Appointment Booking', 'WBWBK_VERSION', 'leads', __( 'Viewing appointments.', 'wbw-real-estate-core' ) ),
			'wbw-messaging'             => array( 'WBW Real Estate Messaging', 'WBWMSG_VERSION', 'leads', __( 'Private messages between users and agents.', 'wbw-real-estate-core' ) ),
			'wbw-contact-buttons'       => array( 'WBW Contact Buttons', 'WBWCB_VERSION', 'leads', __( 'Call, WhatsApp and call-back buttons.', 'wbw-real-estate-core' ) ),
			'wbw-property-alerts'       => array( 'WBW Property Alerts', 'WBWAL_VERSION', 'leads', __( 'Email alerts for new matching properties.', 'wbw-real-estate-core' ) ),
			'wbw-property-submission'   => array( 'WBW Property Submission', 'WBWSUB_VERSION', 'business', __( 'Owners and agents add properties from the front end.', 'wbw-real-estate-core' ) ),
			'wbw-membership'            => array( 'WBW Real Estate Membership', 'WBWMEM_VERSION', 'business', __( 'Membership packages and listing limits.', 'wbw-real-estate-core' ) ),
			'wbw-featured-properties'   => array( 'WBW Featured Property Manager', 'WBWFT_VERSION', 'business', __( 'Featured and promoted listings.', 'wbw-real-estate-core' ) ),
			'wbw-payments'              => array( 'WBW Real Estate Payments', 'WBWPAY_VERSION', 'business', __( 'Payments for packages and promotions.', 'wbw-real-estate-core' ) ),
			'wbw-mortgage-calculator'   => array( 'WBW Mortgage Calculator', 'WBWMC_VERSION', 'tools', __( 'Monthly payment calculator.', 'wbw-real-estate-core' ) ),
			'wbw-investment-calculator' => array( 'WBW Investment Calculator', 'WBWIC_VERSION', 'tools', __( 'Rental yield and return calculator.', 'wbw-real-estate-core' ) ),
			'wbw-ai-assistant'          => array( 'WBW AI Property Assistant', 'WBWAI_VERSION', 'tools', __( 'AI chat that finds properties and writes descriptions.', 'wbw-real-estate-core' ) ),
			'wbw-property-analytics'    => array( 'WBW Property Analytics', 'WBWAN_VERSION', 'tools', __( 'Views, leads and listing performance.', 'wbw-real-estate-core' ) ),
			'wbw-real-estate-seo'       => array( 'WBW Real Estate SEO', 'WBWSEO_VERSION', 'tools', __( 'SEO titles, schema and sitemaps for properties.', 'wbw-real-estate-core' ) ),
		);
		$tutorial = array( 'wbw-ai-assistant' => 'wbw-ai-property-assistant-plugin' );
		$out      = array();
		foreach ( $c as $slug => $v ) {
			$out[ $slug ] = array(
				'slug'     => $slug,
				'name'     => $v[0],
				'constant' => $v[1],
				'group'    => $v[2],
				'what'     => $v[3],
				'tutorial' => self::SITE . ( $tutorial[ $slug ] ?? $slug . '-plugin' ) . '/',
				'download' => self::SITE . 'get-license-key/?product=' . $slug,
			);
		}
		/**
		 * Add-ons can add themselves to the suite dashboard.
		 *
		 * @param array[] $out slug => [ slug, name, constant, group, what, tutorial, download ].
		 */
		return apply_filters( 'wbw_re_suite_catalogue', $out );
	}

	public static function groups() {
		return array(
			'foundation' => __( 'Foundation', 'wbw-real-estate-core' ),
			'find'       => __( 'Finding properties', 'wbw-real-estate-core' ),
			'media'      => __( 'Photos, tours and plans', 'wbw-real-estate-core' ),
			'people'     => __( 'Agents, users and trust', 'wbw-real-estate-core' ),
			'leads'      => __( 'Leads and contact', 'wbw-real-estate-core' ),
			'business'   => __( 'Listings business', 'wbw-real-estate-core' ),
			'tools'      => __( 'Tools, AI and growth', 'wbw-real-estate-core' ),
		);
	}

	/**
	 * Installed copies of each suite plugin, by the plugin folder name and by the plugin name.
	 *
	 * @return array slug => list of [ file, version, active ]
	 */
	public static function installed() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$cat    = self::catalogue();
		$names  = array();
		foreach ( $cat as $slug => $p ) {
			$names[ strtolower( $p['name'] ) ] = $slug;
		}
		$found = array();
		foreach ( get_plugins() as $file => $data ) {
			$dir  = dirname( $file );
			$slug = isset( $cat[ $dir ] ) ? $dir : '';
			if ( ! $slug ) {
				// A renamed folder, e.g. "wbw-property-map-2" or "wbw-property-map-1.0.1".
				$base = preg_replace( '/[-_](\d+(\.\d+)*|copy|old|new|backup)$/i', '', $dir );
				$slug = isset( $cat[ $base ] ) ? $base : '';
			}
			if ( ! $slug ) {
				$name = strtolower( trim( preg_replace( '/\s+[–-].*$/u', '', $data['Name'] ) ) );
				$slug = $names[ $name ] ?? '';
			}
			if ( $slug ) {
				$found[ $slug ][] = array(
					'file'    => $file,
					'version' => $data['Version'],
					'active'  => is_plugin_active( $file ),
				);
			}
		}
		return $found;
	}

	/**
	 * One row per suite plugin.
	 *
	 * @return array[] slug => catalogue + installed, active, version, copies, licensed, expires, days_left
	 */
	public static function status() {
		$inst = self::installed();
		$rows = array();
		foreach ( self::catalogue() as $slug => $p ) {
			$copies  = $inst[ $slug ] ?? array();
			$active  = array_values( array_filter( $copies, static function ( $c ) { return $c['active']; } ) );
			$version = defined( $p['constant'] ) ? constant( $p['constant'] ) : ( $active ? $active[0]['version'] : ( $copies ? $copies[0]['version'] : '' ) );
			$lic     = get_option( 'wbw_license_' . $slug, array() );
			$lic     = is_array( $lic ) ? $lic : array();
			$exp     = ! empty( $lic['expires_at'] ) ? strtotime( $lic['expires_at'] ) : 0;
			$rows[ $slug ] = $p + array(
				'installed' => (bool) $copies,
				'active'    => (bool) $active || defined( $p['constant'] ),
				'version'   => $version,
				'copies'    => $copies,
				'has_key'   => ! empty( $lic['key'] ),
				'licensed'  => class_exists( 'WBW_License_Client' ) && WBW_License_Client::is_active( $slug ),
				'expires'   => $exp,
				'days_left' => $exp ? (int) floor( ( $exp - time() ) / DAY_IN_SECONDS ) : null,
			);
		}
		return $rows;
	}

	/**
	 * Problems worth fixing, most important first.
	 *
	 * @return array[] [ level => error|warning|info, text, link ]
	 */
	public static function problems( $rows = null ) {
		$rows = $rows ? $rows : self::status();
		$out  = array();
		$active_count = count( array_filter( wp_list_pluck( $rows, 'active' ) ) );
		if ( ! $rows['wbw-property-manager']['active'] && $active_count > 1 ) {
			$out[] = array( 'error', __( 'WBW Property Manager is not active. The other real estate plugins need it for properties.', 'wbw-real-estate-core' ), $rows['wbw-property-manager']['download'] );
		}
		foreach ( $rows as $r ) {
			if ( count( $r['copies'] ) > 1 ) {
				/* translators: 1: plugin, 2: number */
				$out[] = array( count( wp_list_filter( $r['copies'], array( 'active' => true ) ) ) > 1 ? 'error' : 'warning', sprintf( __( '%1$s is installed %2$d times. Keep the newest copy and delete the others under Plugins.', 'wbw-real-estate-core' ), $r['name'], count( $r['copies'] ) ), admin_url( 'plugins.php' ) );
			}
			if ( $r['active'] && ! $r['licensed'] ) {
				/* translators: %s: plugin */
				$out[] = array( 'warning', sprintf( __( '%s has no valid key, so it is switched off. Get a free key and add it under Settings → WBW Licenses.', 'wbw-real-estate-core' ), $r['name'] ), admin_url( 'options-general.php?page=wbw-licenses' ) );
			} elseif ( $r['active'] && null !== $r['days_left'] && $r['days_left'] <= 5 ) {
				/* translators: 1: plugin, 2: days */
				$out[] = array( 'warning', sprintf( _n( 'The key of %1$s ends in %2$d day. Renew it with a new free key.', 'The key of %1$s ends in %2$d days. Renew it with a new free key.', max( 1, $r['days_left'] ), 'wbw-real-estate-core' ), $r['name'], max( 0, $r['days_left'] ) ), WBW_License_Client::renew_url( $r['slug'] ) );
			}
		}
		foreach ( self::compat() as $c ) {
			if ( ! $c['ok'] ) {
				$out[] = array( 'error', $c['label'] . ': ' . $c['need'], '' );
			}
		}
		return apply_filters( 'wbw_re_problems', $out, $rows );
	}

	/** Versions this suite needs. */
	public static function compat() {
		global $wp_version;
		$pm = defined( 'WBWPM_VERSION' ) ? WBWPM_VERSION : '';
		return array(
			array( 'label' => 'PHP', 'have' => PHP_VERSION, 'need' => __( '7.4 or newer', 'wbw-real-estate-core' ), 'ok' => version_compare( PHP_VERSION, '7.4', '>=' ) ),
			array( 'label' => 'WordPress', 'have' => $wp_version, 'need' => __( '6.0 or newer', 'wbw-real-estate-core' ), 'ok' => version_compare( $wp_version, '6.0', '>=' ) ),
			array( 'label' => 'WBW Property Manager', 'have' => $pm ? $pm : __( 'not active', 'wbw-real-estate-core' ), 'need' => __( '1.1 or newer for every plugin to work', 'wbw-real-estate-core' ), 'ok' => ! $pm || version_compare( $pm, '1.1', '>=' ) ),
		);
	}
}
