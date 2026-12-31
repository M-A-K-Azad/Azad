<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWTD
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwtd_cron' );
delete_option( 'wbwtd_rules' );
$wbwtd_options = get_option( 'wbwtd_options', array() );
if ( ! is_array( $wbwtd_options ) || empty( $wbwtd_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwtd_vehicle', 'wbwtd_booking', 'wbwtd_location', 'wbwtd_staff' ) as $wbwtd_type ) {
	if ( ! post_type_exists( $wbwtd_type ) ) {
		register_post_type( $wbwtd_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwtd_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwtd_type ) );
		$wbwtd_deleted = 0;
		foreach ( $wbwtd_ids as $wbwtd_id ) {
			$wbwtd_deleted += wp_delete_post( (int) $wbwtd_id, true ) ? 1 : 0;
		}
	} while ( $wbwtd_deleted );
}
foreach ( array() as $wbwtd_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwtd_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwtd_folder = get_option( 'wbwtd_folder' );
if ( is_string( $wbwtd_folder ) && preg_match( '/^wbwtd-[a-z0-9]{16,}$/iD', $wbwtd_folder ) ) {
	$wbwtd_up  = wp_upload_dir( null, false );
	$wbwtd_dir = trailingslashit( $wbwtd_up['basedir'] ) . $wbwtd_folder;
	if ( is_dir( $wbwtd_dir ) && ! is_link( $wbwtd_dir ) ) {
		foreach ( (array) scandir( $wbwtd_dir ) as $wbwtd_name ) {
			if ( is_file( $wbwtd_dir . '/' . $wbwtd_name ) ) {
				wp_delete_file( $wbwtd_dir . '/' . $wbwtd_name );
			}
		}
		@rmdir( $wbwtd_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwtd_options', 'wbwtd_folder', 'wbwtd_db', 'wbwtd_store', 'wbw_license_wbw-test-drive-booking' ) as $wbwtd_name ) {
	delete_option( $wbwtd_name );
}
delete_metadata( 'post', 0, '_wbwtd_fit', '', true );
flush_rewrite_rules();
