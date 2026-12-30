<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWBY
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwby_cron' );
delete_option( 'wbwby_rules' );
$wbwby_options = get_option( 'wbwby_options', array() );
if ( ! is_array( $wbwby_options ) || empty( $wbwby_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array() as $wbwby_type ) {
	if ( ! post_type_exists( $wbwby_type ) ) {
		register_post_type( $wbwby_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwby_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwby_type ) );
		$wbwby_deleted = 0;
		foreach ( $wbwby_ids as $wbwby_id ) {
			$wbwby_deleted += wp_delete_post( (int) $wbwby_id, true ) ? 1 : 0;
		}
	} while ( $wbwby_deleted );
}
foreach ( array() as $wbwby_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwby_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwby_folder = get_option( 'wbwby_folder' );
if ( is_string( $wbwby_folder ) && preg_match( '/^wbwby-[a-z0-9]{16,}$/iD', $wbwby_folder ) ) {
	$wbwby_up  = wp_upload_dir( null, false );
	$wbwby_dir = trailingslashit( $wbwby_up['basedir'] ) . $wbwby_folder;
	if ( is_dir( $wbwby_dir ) && ! is_link( $wbwby_dir ) ) {
		foreach ( (array) scandir( $wbwby_dir ) as $wbwby_name ) {
			if ( is_file( $wbwby_dir . '/' . $wbwby_name ) ) {
				wp_delete_file( $wbwby_dir . '/' . $wbwby_name );
			}
		}
		@rmdir( $wbwby_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwby_options', 'wbwby_folder', 'wbwby_db', 'wbwby_store', 'wbw_license_wbw-car-affordability-calculator' ) as $wbwby_name ) {
	delete_option( $wbwby_name );
}
delete_metadata( 'post', 0, '_wbwby_fit', '', true );
flush_rewrite_rules();
