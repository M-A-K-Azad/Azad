<?php
// Runs when the plugin is deleted from the Plugins screen: removes saved searches, settings and the license.
// The "My Property Alerts" page is kept (you can delete it like any page).
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wbwal_searches" ); // phpcs:ignore WordPress.DB
foreach ( array( 'wbwal_settings', 'wbwal_queue', 'wbwal_db_version', 'wbwal_last_daily', 'wbwal_last_weekly', 'wbwal_sent', 'wbw_license_wbw-property-alerts' ) as $o ) {
	delete_option( $o );
}
delete_metadata( 'user', 0, 'wbwal_fav_off', '', true );
wp_clear_scheduled_hook( 'wbwal_tick' );
wp_clear_scheduled_hook( 'wbwal_tick', array( 'soon' ) );
