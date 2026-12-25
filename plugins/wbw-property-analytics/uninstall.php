<?php
/**
 * Remove WBW Property Analytics data.
 *
 * @package WBWAnalytics
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'wbwan_events' ); // phpcs:ignore WordPress.DB
foreach ( array( 'wbwan_settings', 'wbwan_db', 'wbwan_salt', 'wbwan_salt_base', 'wbw_license_wbw-property-analytics' ) as $o ) {
	delete_option( $o );
}
wp_clear_scheduled_hook( 'wbwan_daily' );
