<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWRB
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwrb_cron' );
delete_option( 'wbwrb_rules' );
$wbwrb_options = get_option( 'wbwrb_options', array() );
if ( ! is_array( $wbwrb_options ) || empty( $wbwrb_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwrb_vehicle', 'wbwrb_booking', 'wbwrb_location' ) as $wbwrb_type ) {
	if ( ! post_type_exists( $wbwrb_type ) ) {
		register_post_type( $wbwrb_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwrb_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwrb_type ) );
		$wbwrb_deleted = 0;
		foreach ( $wbwrb_ids as $wbwrb_id ) {
			$wbwrb_deleted += wp_delete_post( (int) $wbwrb_id, true ) ? 1 : 0;
		}
	} while ( $wbwrb_deleted );
}
foreach ( array() as $wbwrb_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwrb_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwrb_folder = get_option( 'wbwrb_folder' );
if ( is_string( $wbwrb_folder ) && preg_match( '/^wbwrb-[a-z0-9]{16,}$/iD', $wbwrb_folder ) ) {
	$wbwrb_up  = wp_upload_dir( null, false );
	$wbwrb_dir = trailingslashit( $wbwrb_up['basedir'] ) . $wbwrb_folder;
	if ( is_dir( $wbwrb_dir ) && ! is_link( $wbwrb_dir ) ) {
		foreach ( (array) scandir( $wbwrb_dir ) as $wbwrb_name ) {
			if ( is_file( $wbwrb_dir . '/' . $wbwrb_name ) ) {
				wp_delete_file( $wbwrb_dir . '/' . $wbwrb_name );
			}
		}
		@rmdir( $wbwrb_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwrb_options', 'wbwrb_folder', 'wbwrb_db', 'wbwrb_store', 'wbw_license_wbw-vehicle-rental-booking' ) as $wbwrb_name ) {
	delete_option( $wbwrb_name );
}
delete_metadata( 'post', 0, '_wbwrb_fit', '', true );
flush_rewrite_rules();
