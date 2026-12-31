<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWSB
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwsb_cron' );
delete_option( 'wbwsb_rules' );
$wbwsb_options = get_option( 'wbwsb_options', array() );
if ( ! is_array( $wbwsb_options ) || empty( $wbwsb_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwsb_service', 'wbwsb_booking', 'wbwsb_mechanic', 'wbwsb_bay' ) as $wbwsb_type ) {
	if ( ! post_type_exists( $wbwsb_type ) ) {
		register_post_type( $wbwsb_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwsb_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwsb_type ) );
		$wbwsb_deleted = 0;
		foreach ( $wbwsb_ids as $wbwsb_id ) {
			$wbwsb_deleted += wp_delete_post( (int) $wbwsb_id, true ) ? 1 : 0;
		}
	} while ( $wbwsb_deleted );
}
foreach ( array() as $wbwsb_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwsb_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwsb_folder = get_option( 'wbwsb_folder' );
if ( is_string( $wbwsb_folder ) && preg_match( '/^wbwsb-[a-z0-9]{16,}$/iD', $wbwsb_folder ) ) {
	$wbwsb_up  = wp_upload_dir( null, false );
	$wbwsb_dir = trailingslashit( $wbwsb_up['basedir'] ) . $wbwsb_folder;
	if ( is_dir( $wbwsb_dir ) && ! is_link( $wbwsb_dir ) ) {
		foreach ( (array) scandir( $wbwsb_dir ) as $wbwsb_name ) {
			if ( is_file( $wbwsb_dir . '/' . $wbwsb_name ) ) {
				wp_delete_file( $wbwsb_dir . '/' . $wbwsb_name );
			}
		}
		@rmdir( $wbwsb_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwsb_options', 'wbwsb_folder', 'wbwsb_db', 'wbwsb_store', 'wbw_license_wbw-car-service-booking' ) as $wbwsb_name ) {
	delete_option( $wbwsb_name );
}
delete_metadata( 'post', 0, '_wbwsb_fit', '', true );
flush_rewrite_rules();
