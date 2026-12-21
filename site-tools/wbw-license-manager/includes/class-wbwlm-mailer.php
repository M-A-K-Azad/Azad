<?php
/**
 * Key emails, the reminder before a key expires and the "disabled" notice after.
 *
 * @package WBWLicenseManager
 */

defined( 'ABSPATH' ) || exit;

class WBWLM_Mailer {

	const CRON = 'wbwlm_daily_mail';

	public static function init() {
		add_action( self::CRON, array( __CLASS__, 'run' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + 600, 'hourly', self::CRON );
		}
	}

	private static function send( $to, $subject, $lines ) {
		$s = WBWLM_Store::settings();
		if ( empty( $s['emails'] ) || ! is_email( $to ) ) {
			return false;
		}
		$from_name = $s['from_name'] ? $s['from_name'] : get_bloginfo( 'name' );
		$filter    = static function () use ( $from_name ) {
			return $from_name;
		};
		add_filter( 'wp_mail_from_name', $filter );
		$ok = wp_mail( $to, $subject, implode( "\n\n", array_filter( $lines ) ) . "\n\n— " . $from_name . "\n" . home_url( '/' ) );
		remove_filter( 'wp_mail_from_name', $filter );
		return $ok;
	}

	private static function name( $row ) {
		$p = WBWLM_Store::product( $row['product'] );
		return $p ? $p['name'] : $row['product'];
	}

	private static function date( $row ) {
		return date_i18n( get_option( 'date_format' ), strtotime( $row['expires_at'] . ' UTC' ) );
	}

	public static function send_key( $row ) {
		$name = self::name( $row );
		$p    = WBWLM_Store::product( $row['product'] );
		return self::send(
			$row['email'],
			/* translators: %s: product */
			sprintf( __( 'Your %s license key', 'wbw-license-manager' ), $name ),
			array(
				/* translators: %s: product */
				sprintf( __( 'Here is your license key for %s:', 'wbw-license-manager' ), $name ),
				$row['license_key'],
				/* translators: 1: website, 2: date */
				sprintf( __( 'Website: %1$s · Valid until: %2$s', 'wbw-license-manager' ), $row['site'], self::date( $row ) ),
				__( 'Paste it in your WordPress dashboard under Settings → WBW Licenses and click Save & check.', 'wbw-license-manager' ),
				/* translators: %d: days */
				sprintf( __( 'We will remind you %d days before it expires. If it is not renewed, the product is disabled automatically until you add a new key – your content is never deleted.', 'wbw-license-manager' ), (int) WBWLM_Store::settings()['reminder_days'] ),
				$p && $p['tutorial'] ? __( 'Tutorial: ', 'wbw-license-manager' ) . $p['tutorial'] : '',
			)
		);
	}

	/** Hourly: reminders before expiry and one notice when a product is disabled. */
	public static function run() {
		global $wpdb;
		$table = WBWLM_Store::table();
		$days  = max( 1, (int) WBWLM_Store::settings()['reminder_days'] );
		$now   = WBWLM_Store::now();
		$soon  = gmdate( 'Y-m-d H:i:s', time() + $days * DAY_IN_SECONDS );

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 'active' AND email <> '' AND consent = 1 AND expires_at > %s AND expires_at <= %s AND ( reminded_for IS NULL OR reminded_for <> expires_at ) LIMIT 100", $now, $soon ), ARRAY_A ); // phpcs:ignore
		foreach ( $rows as $row ) {
			$name = self::name( $row );
			self::send(
				$row['email'],
				/* translators: %s: product */
				sprintf( __( 'Your %s key expires soon – renew it now', 'wbw-license-manager' ), $name ),
				array(
					/* translators: 1: product, 2: website, 3: date */
					sprintf( __( 'Your license key for %1$s on %2$s expires on %3$s.', 'wbw-license-manager' ), $name, $row['site'], self::date( $row ) ),
					__( 'Renew it before then to keep it working. If it is not renewed, it will be disabled automatically on your website.', 'wbw-license-manager' ),
					__( 'Renew here (takes 30 seconds): ', 'wbw-license-manager' ) . WBWLM_Store::renew_url( $row['product'], $row['license_key'] ),
				)
			);
			WBWLM_Store::update( $row['id'], array( 'reminded_for' => $row['expires_at'] ) );
		}

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE status = 'active' AND email <> '' AND consent = 1 AND expires_at <= %s AND expires_at > %s AND ( expired_mail_for IS NULL OR expired_mail_for <> expires_at ) LIMIT 100", $now, gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore
		foreach ( $rows as $row ) {
			if ( 'expired' !== WBWLM_Store::state( $row ) ) {
				continue;
			}
			$name = self::name( $row );
			self::send(
				$row['email'],
				/* translators: %s: product */
				sprintf( __( '%s is now disabled – get a new key', 'wbw-license-manager' ), $name ),
				array(
					/* translators: 1: product, 2: website */
					sprintf( __( 'The license key for %1$s on %2$s has expired, so the product is now disabled on your website. Your content is safe.', 'wbw-license-manager' ), $name, $row['site'] ),
					__( 'Get a new key to switch it straight back on: ', 'wbw-license-manager' ) . WBWLM_Store::renew_url( $row['product'], $row['license_key'] ),
				)
			);
			WBWLM_Store::update( $row['id'], array( 'expired_mail_for' => $row['expires_at'] ) );
		}
	}
}
