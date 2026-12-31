<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWVR
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwvr_cron' );
delete_option( 'wbwvr_rules' );
$wbwvr_options = get_option( 'wbwvr_options', array() );
if ( ! is_array( $wbwvr_options ) || empty( $wbwvr_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwvr_reminder', 'wbwvr_vehicle' ) as $wbwvr_type ) {
	if ( ! post_type_exists( $wbwvr_type ) ) {
		register_post_type( $wbwvr_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwvr_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwvr_type ) );
		$wbwvr_deleted = 0;
		foreach ( $wbwvr_ids as $wbwvr_id ) {
			$wbwvr_deleted += wp_delete_post( (int) $wbwvr_id, true ) ? 1 : 0;
		}
	} while ( $wbwvr_deleted );
}
foreach ( array() as $wbwvr_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwvr_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwvr_folder = get_option( 'wbwvr_folder' );
if ( is_string( $wbwvr_folder ) && preg_match( '/^wbwvr-[a-z0-9]{16,}$/iD', $wbwvr_folder ) ) {
	$wbwvr_up  = wp_upload_dir( null, false );
	$wbwvr_dir = trailingslashit( $wbwvr_up['basedir'] ) . $wbwvr_folder;
	if ( is_dir( $wbwvr_dir ) && ! is_link( $wbwvr_dir ) ) {
		foreach ( (array) scandir( $wbwvr_dir ) as $wbwvr_name ) {
			if ( is_file( $wbwvr_dir . '/' . $wbwvr_name ) ) {
				wp_delete_file( $wbwvr_dir . '/' . $wbwvr_name );
			}
		}
		@rmdir( $wbwvr_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwvr_options', 'wbwvr_folder', 'wbwvr_db', 'wbwvr_store', 'wbwvr_page', 'wbw_license_wbw-vehicle-maintenance-reminder' ) as $wbwvr_name ) {
	delete_option( $wbwvr_name );
}
delete_metadata( 'post', 0, '_wbwvr_fit', '', true );
delete_metadata( 'user', 0, 'wbwvr_no_mail', '', true );
flush_rewrite_rules();
