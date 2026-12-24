<?php
/**
 * Products, settings and the key table.
 *
 * @package WBWLicenseManager
 */

defined( 'ABSPATH' ) || exit;

class WBWLM_Store {

	const DB_VERSION = '12';
	const PRODUCTS   = 'wbwlm_products';
	const SETTINGS   = 'wbwlm_settings';

	/* ------------------------------------------------------------ install */

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'wbwlm_keys';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$table   = self::table();
		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				license_key varchar(64) NOT NULL,
				product varchar(100) NOT NULL,
				site varchar(190) NOT NULL,
				site_url varchar(255) NOT NULL DEFAULT '',
				email varchar(190) NOT NULL DEFAULT '',
				status varchar(20) NOT NULL DEFAULT 'active',
				issued_at datetime NOT NULL,
				expires_at datetime NOT NULL,
				source varchar(20) NOT NULL DEFAULT 'issued',
				last_check datetime NULL DEFAULT NULL,
				reminded_for datetime NULL DEFAULT NULL,
				expired_mail_for datetime NULL DEFAULT NULL,
				consent tinyint(1) NOT NULL DEFAULT 1,
				PRIMARY KEY  (id),
				UNIQUE KEY license_key (license_key),
				KEY product_site (product, site),
				KEY expires_at (expires_at)
			) {$charset};"
		);
		update_option( 'wbwlm_db_version', self::DB_VERSION, false );

		$current = get_option( self::PRODUCTS, false );
		if ( false === $current ) {
			add_option( self::PRODUCTS, self::seed_products(), '', false );
		} elseif ( is_array( $current ) ) {
			// Add newly released products without touching ones the owner edited.
			$missing = array_diff_key( self::seed_products(), $current );
			if ( $missing ) {
				update_option( self::PRODUCTS, $current + $missing, false );
			}
		}
		if ( false === get_option( self::SETTINGS, false ) ) {
			add_option( self::SETTINGS, self::default_settings(), '', false );
		}
		WBWLM_Mailer::schedule();
	}

	public static function maybe_upgrade() {
		if ( self::DB_VERSION !== get_option( 'wbwlm_db_version' ) ) {
			self::install();
		}
	}

	/* ------------------------------------------------------------ settings */

	public static function default_settings() {
		return array(
			'duration'      => 30,
			'grace'         => 0,
			'reminder_days' => 5,
			'emails'        => 1,
			'from_name'     => 'WebBuilderWordPress',
			'rate_limit'    => 10,
		);
	}

	public static function settings() {
		$s = get_option( self::SETTINGS, array() );
		return wp_parse_args( is_array( $s ) ? $s : array(), self::default_settings() );
	}

	public static function types() {
		return array(
			'plugin'   => __( 'Plugin', 'wbw-license-manager' ),
			'theme'    => __( 'Theme', 'wbw-license-manager' ),
			'template' => __( 'Template', 'wbw-license-manager' ),
		);
	}

	/** Every product that existed before this plugin, plus the real-estate suite. */
	public static function seed_products() {
		$site = 'https://webbuilderwordpress.com';
		$list = array(
			'wbw-starter'           => array( 'WBW Starter Theme', 'theme', '/wbw-starter-theme/' ),
			'wbw-smart-toc'         => array( 'WBW Smart TOC Plugin', 'plugin', '/wbw-smart-toc-plugin/' ),
			'wbw-smart-cart'        => array( 'WBW Smart Cart Plugin', 'plugin', '/wbw-smart-cart-plugin/' ),
			'wbw-orbit-search'      => array( 'WBW Orbit Search Plugin', 'plugin', '/wbw-orbit-search-plugin/' ),
			'wbw-code-snippet'      => array( 'WBW Code Snippet Plugin', 'plugin', '/wbw-code-snippet-plugin/' ),
			'wbw-footer-builder'    => array( 'WBW Footer Builder Plugin', 'plugin', '/wbw-footer-builder-plugin/' ),
			'wbw-header-builder'    => array( 'WBW Header Builder Plugin', 'plugin', '/wbw-header-builder-plugin/' ),
			'wbw-property-manager'  => array( 'WBW Property Manager Plugin', 'plugin', '/wbw-property-manager-plugin/' ),
			'wbw-property-search'   => array( 'WBW Property Search and Filter Plugin', 'plugin', '/wbw-property-search-plugin/' ),
			'wbw-property-listings' => array( 'WBW Property Listings Plugin', 'plugin', '/wbw-property-listings-plugin/' ),
			'wbw-property-details'  => array( 'WBW Property Details Pro Plugin', 'plugin', '/wbw-property-details-plugin/' ),
			'wbw-property-map'        => array( 'WBW Property Map Plugin', 'plugin', '/wbw-property-map-plugin/' ),
			'wbw-property-favorites'  => array( 'WBW Property Favorites Plugin', 'plugin', '/wbw-property-favorites-plugin/' ),
			'wbw-property-comparison' => array( 'WBW Property Comparison Plugin', 'plugin', '/wbw-property-comparison-plugin/' ),
			'wbw-mortgage-calculator' => array( 'WBW Mortgage and EMI Calculator Plugin', 'plugin', '/wbw-mortgage-calculator-plugin/' ),
			'wbw-agent-manager'       => array( 'WBW Agent and Agency Manager Plugin', 'plugin', '/wbw-agent-manager-plugin/' ),
			'wbw-inquiry-manager'     => array( 'WBW Property Inquiry Manager Plugin', 'plugin', '/wbw-inquiry-manager-plugin/' ),
			'wbw-property-booking'    => array( 'WBW Property Appointment Booking Plugin', 'plugin', '/wbw-property-booking-plugin/' ),
			'wbw-property-submission' => array( 'WBW Property Submission Plugin', 'plugin', '/wbw-property-submission-plugin/' ),
			'wbw-user-accounts'       => array( 'WBW Real Estate User Accounts Plugin', 'plugin', '/wbw-user-accounts-plugin/' ),
			'wbw-messaging'           => array( 'WBW Real Estate Messaging Plugin', 'plugin', '/wbw-messaging-plugin/' ),
			'wbw-contact-buttons'     => array( 'WBW Real Estate Contact Buttons Plugin', 'plugin', '/wbw-contact-buttons-plugin/' ),
			'wbw-property-alerts'     => array( 'WBW Property Alerts Plugin', 'plugin', '/wbw-property-alerts-plugin/' ),
			'wbw-property-gallery'    => array( 'WBW Property Gallery Plugin', 'plugin', '/wbw-property-gallery-plugin/' ),
			'wbw-virtual-tour'        => array( 'WBW Virtual Property Tour Plugin', 'plugin', '/wbw-virtual-tour-plugin/' ),
			'wbw-floor-plans'         => array( 'WBW Property Floor Plans Plugin', 'plugin', '/wbw-floor-plans-plugin/' ),
			'wbw-reviews'             => array( 'WBW Real Estate Reviews Plugin', 'plugin', '/wbw-reviews-plugin/' ),
			'wbw-membership'          => array( 'WBW Real Estate Membership Plugin', 'plugin', '/wbw-membership-plugin/' ),
			'wbw-featured-properties' => array( 'WBW Featured Property Manager Plugin', 'plugin', '/wbw-featured-properties-plugin/' ),
			'wbw-payments'            => array( 'WBW Real Estate Payments Plugin', 'plugin', '/wbw-payments-plugin/' ),
			'wbw-investment-calculator' => array( 'WBW Property Investment Calculator Plugin', 'plugin', '/wbw-investment-calculator-plugin/' ),
			'wbw-auto-loan-calculator'  => array( 'WBW Auto Loan and EMI Calculator Plugin', 'plugin', '/wbw-auto-loan-calculator-plugin/' ),
			'wbw-fuel-cost-calculator'  => array( 'WBW Fuel Cost Calculator Plugin', 'plugin', '/wbw-fuel-cost-calculator-plugin/' ),
			'wbw-ev-charging-calculator' => array( 'WBW EV Charging Cost Calculator Plugin', 'plugin', '/wbw-ev-charging-calculator-plugin/' ),
			'wbw-fuel-vs-ev-savings' => array( 'WBW Fuel vs EV Savings Calculator Plugin', 'plugin', '/wbw-fuel-vs-ev-savings-plugin/' ),
			'wbw-car-depreciation' => array( 'WBW Car Depreciation Calculator Plugin', 'plugin', '/wbw-car-depreciation-plugin/' ),
			'wbw-car-ownership-cost' => array( 'WBW Total Car Ownership Cost Calculator Plugin', 'plugin', '/wbw-car-ownership-cost-plugin/' ),
		);
		$out  = array();
		foreach ( $list as $slug => $p ) {
			$out[ $slug ] = array(
				'name'     => $p[0],
				'type'     => $p[1],
				'duration' => 0, // 0 = use the default.
				'grace'    => -1, // -1 = use the default.
				'tutorial' => $site . $p[2],
				'enabled'  => 1,
			);
		}
		return $out;
	}

	public static function products( $only_enabled = false ) {
		$p = get_option( self::PRODUCTS, array() );
		$p = is_array( $p ) ? $p : array();
		if ( $only_enabled ) {
			$p = array_filter(
				$p,
				static function ( $x ) {
					return ! empty( $x['enabled'] );
				}
			);
		}
		uasort(
			$p,
			static function ( $a, $b ) {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);
		return $p;
	}

	public static function product( $slug ) {
		$p = self::products();
		return isset( $p[ $slug ] ) ? $p[ $slug ] : null;
	}

	/** Days a new or renewed key of this product is valid. */
	public static function duration( $slug ) {
		$p = self::product( $slug );
		$d = $p && (int) $p['duration'] > 0 ? (int) $p['duration'] : (int) self::settings()['duration'];
		return max( 1, $d );
	}

	/** Days a product keeps working after its key expires. */
	public static function grace( $slug ) {
		$p = self::product( $slug );
		$g = $p && (int) $p['grace'] >= 0 ? (int) $p['grace'] : (int) self::settings()['grace'];
		return max( 0, $g );
	}

	/* ------------------------------------------------------------ keys */

	public static function normalize_site( $url ) {
		$url  = trim( strtolower( (string) $url ) );
		$host = wp_parse_url( false === strpos( $url, '://' ) ? 'http://' . $url : $url, PHP_URL_HOST );
		$host = $host ? $host : $url;
		$host = preg_replace( '/^www\./', '', $host );
		$path = (string) wp_parse_url( false === strpos( $url, '://' ) ? 'http://' . $url : $url, PHP_URL_PATH );
		$path = trim( $path, '/' );
		return substr( $host . ( $path ? '/' . $path : '' ), 0, 190 );
	}

	public static function normalize_key( $key ) {
		return strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $key ) );
	}

	public static function generate_key() {
		global $wpdb;
		$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		do {
			$groups = array();
			for ( $g = 0; $g < 5; $g++ ) {
				$part = '';
				for ( $i = 0; $i < 4; $i++ ) {
					$part .= $chars[ random_int( 0, strlen( $chars ) - 1 ) ];
				}
				$groups[] = $part;
			}
			$key = 'WBW-' . implode( '-', $groups );
		} while ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE license_key = %s', $key ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $key;
	}

	public static function get_by_key( $key ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE license_key = %s', self::normalize_key( $key ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function get_by_site( $product, $site ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE product = %s AND site = %s ORDER BY expires_at DESC LIMIT 1', $product, $site ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function insert( $row ) {
		global $wpdb;
		$wpdb->insert( self::table(), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->insert_id;
	}

	public static function update( $id, $row ) {
		global $wpdb;
		return $wpdb->update( self::table(), $row, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	public static function delete( $id ) {
		global $wpdb;
		return $wpdb->delete( self::table(), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	public static function now() {
		return gmdate( 'Y-m-d H:i:s' );
	}

	/**
	 * Issue a new key, or renew the site's existing key for the product's duration.
	 *
	 * @return array|WP_Error Row.
	 */
	public static function issue( $product, $site_url, $email, $consent = 1, $renew_key = '' ) {
		$site  = self::normalize_site( $site_url );
		$email = strtolower( trim( $email ) );
		$days  = self::duration( $product );
		$exp   = gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS );
		$row   = self::get_by_site( $product, $site );

		if ( $row ) {
			$same_owner = '' === $row['email'] || $row['email'] === $email || ( $renew_key && self::normalize_key( $renew_key ) === $row['license_key'] );
			if ( ! $same_owner ) {
				return new WP_Error( 'wbwlm_owner', __( 'This website already has a key for this product, registered to a different email address. Use that email to renew it, or contact us.', 'wbw-license-manager' ) );
			}
			if ( 'revoked' === $row['status'] ) {
				return new WP_Error( 'wbwlm_revoked', __( 'This key was revoked. Please contact us.', 'wbw-license-manager' ) );
			}
			self::update(
				$row['id'],
				array(
					'email'            => $email,
					'site_url'         => esc_url_raw( $site_url ),
					'expires_at'       => $exp,
					'reminded_for'     => null,
					'expired_mail_for' => null,
					'consent'          => $consent ? 1 : 0,
				)
			);
			$row               = self::get_by_key( $row['license_key'] );
			$row['_renewed']   = true;
			return $row;
		}

		$key = self::generate_key();
		self::insert(
			array(
				'license_key' => $key,
				'product'     => $product,
				'site'        => $site,
				'site_url'    => esc_url_raw( $site_url ),
				'email'       => $email,
				'status'      => 'active',
				'issued_at'   => self::now(),
				'expires_at'  => $exp,
				'source'      => 'issued',
				'consent'     => $consent ? 1 : 0,
			)
		);
		$row             = self::get_by_key( $key );
		$row['_renewed'] = false;
		return $row;
	}

	/**
	 * State of a key row: active | expiring | grace | expired | revoked.
	 */
	public static function state( $row ) {
		if ( 'revoked' === $row['status'] ) {
			return 'revoked';
		}
		$left = strtotime( $row['expires_at'] . ' UTC' ) - time();
		if ( $left > 0 ) {
			return $left < (int) self::settings()['reminder_days'] * DAY_IN_SECONDS ? 'expiring' : 'active';
		}
		return -$left < self::grace( $row['product'] ) * DAY_IN_SECONDS ? 'grace' : 'expired';
	}

	public static function renew_url( $product, $key = '' ) {
		$args = array( 'product' => $product );
		if ( $key ) {
			$args['wbw_renew'] = $key;
		}
		return add_query_arg( $args, home_url( '/get-license-key/' ) );
	}
}
