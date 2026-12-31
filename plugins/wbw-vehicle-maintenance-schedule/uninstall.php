<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWMS
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwms_cron' );
delete_option( 'wbwms_rules' );
$wbwms_options = get_option( 'wbwms_options', array() );
if ( ! is_array( $wbwms_options ) || empty( $wbwms_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array() as $wbwms_type ) {
	if ( ! post_type_exists( $wbwms_type ) ) {
		register_post_type( $wbwms_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwms_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwms_type ) );
		$wbwms_deleted = 0;
		foreach ( $wbwms_ids as $wbwms_id ) {
			$wbwms_deleted += wp_delete_post( (int) $wbwms_id, true ) ? 1 : 0;
		}
	} while ( $wbwms_deleted );
}
foreach ( array() as $wbwms_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwms_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwms_folder = get_option( 'wbwms_folder' );
if ( is_string( $wbwms_folder ) && preg_match( '/^wbwms-[a-z0-9]{16,}$/iD', $wbwms_folder ) ) {
	$wbwms_up  = wp_upload_dir( null, false );
	$wbwms_dir = trailingslashit( $wbwms_up['basedir'] ) . $wbwms_folder;
	if ( is_dir( $wbwms_dir ) && ! is_link( $wbwms_dir ) ) {
		foreach ( (array) scandir( $wbwms_dir ) as $wbwms_name ) {
			if ( is_file( $wbwms_dir . '/' . $wbwms_name ) ) {
				wp_delete_file( $wbwms_dir . '/' . $wbwms_name );
			}
		}
		@rmdir( $wbwms_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwms_options', 'wbwms_folder', 'wbwms_db', 'wbwms_store', 'wbw_license_wbw-vehicle-maintenance-schedule' ) as $wbwms_name ) {
	delete_option( $wbwms_name );
}
delete_metadata( 'post', 0, '_wbwms_fit', '', true );
flush_rewrite_rules();
