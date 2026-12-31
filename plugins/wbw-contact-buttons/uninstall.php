<?php
// Runs when the plugin is deleted from the Plugins screen: removes settings, call-back requests, click counts and the license.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wbwcb_clicks" ); // phpcs:ignore WordPress.DB
delete_option( 'wbwcb_settings' );
delete_option( 'wbwcb_callbacks' );
delete_option( 'wbwcb_db_version' );
delete_option( 'wbw_license_wbw-contact-buttons' );
delete_post_meta_by_key( '_wbwcb_clicks' );
