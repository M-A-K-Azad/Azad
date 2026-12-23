<?php
// Runs when the plugin is deleted from the Plugins screen: removes conversations, files, settings and the license.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wbwmsg_messages" ); // phpcs:ignore WordPress.DB
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wbwmsg_threads" ); // phpcs:ignore WordPress.DB
delete_option( 'wbwmsg_settings' );
delete_option( 'wbwmsg_db_version' );
delete_option( 'wbw_license_wbw-messaging' );
$wbwmsg_up  = wp_upload_dir( null, false );
$wbwmsg_dir = trailingslashit( $wbwmsg_up['basedir'] ) . 'wbw-messages';
if ( is_dir( $wbwmsg_dir ) ) {
	$wbwmsg_it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $wbwmsg_dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
	foreach ( $wbwmsg_it as $wbwmsg_f ) {
		$wbwmsg_f->isDir() ? rmdir( $wbwmsg_f->getPathname() ) : unlink( $wbwmsg_f->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	rmdir( $wbwmsg_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}
