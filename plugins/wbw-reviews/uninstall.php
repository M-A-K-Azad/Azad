<?php
// Runs when the plugin is deleted from the Plugins screen: removes the reviews table, settings, invitations, the license and the saved averages.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wbwrv_reviews" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
foreach ( array( 'wbwrv_settings', 'wbwrv_db_version', 'wbwrv_invites', 'wbw_license_wbw-reviews', 'wbwrv_site_avg', 'wbwrv_site_count' ) as $o ) {
	delete_option( $o );
}
delete_post_meta_by_key( '_wbwrv_avg' );
delete_post_meta_by_key( '_wbwrv_count' );
