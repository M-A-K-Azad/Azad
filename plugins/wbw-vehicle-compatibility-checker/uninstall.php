<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWCK
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwck_cron' );
delete_option( 'wbwck_rules' );
$wbwck_options = get_option( 'wbwck_options', array() );
if ( ! is_array( $wbwck_options ) || empty( $wbwck_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwck_part', 'wbwck_fit', 'wbwck_vehicle' ) as $wbwck_type ) {
	if ( ! post_type_exists( $wbwck_type ) ) {
		register_post_type( $wbwck_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwck_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwck_type ) );
		$wbwck_deleted = 0;
		foreach ( $wbwck_ids as $wbwck_id ) {
			$wbwck_deleted += wp_delete_post( (int) $wbwck_id, true ) ? 1 : 0;
		}
	} while ( $wbwck_deleted );
}
foreach ( array() as $wbwck_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwck_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwck_folder = get_option( 'wbwck_folder' );
if ( is_string( $wbwck_folder ) && preg_match( '/^wbwck-[a-z0-9]{16,}$/iD', $wbwck_folder ) ) {
	$wbwck_up  = wp_upload_dir( null, false );
	$wbwck_dir = trailingslashit( $wbwck_up['basedir'] ) . $wbwck_folder;
	if ( is_dir( $wbwck_dir ) && ! is_link( $wbwck_dir ) ) {
		foreach ( (array) scandir( $wbwck_dir ) as $wbwck_name ) {
			if ( is_file( $wbwck_dir . '/' . $wbwck_name ) ) {
				wp_delete_file( $wbwck_dir . '/' . $wbwck_name );
			}
		}
		@rmdir( $wbwck_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwck_options', 'wbwck_folder', 'wbwck_db', 'wbwck_store', 'wbw_license_wbw-vehicle-compatibility-checker' ) as $wbwck_name ) {
	delete_option( $wbwck_name );
}
delete_metadata( 'post', 0, '_wbwck_fit', '', true );
flush_rewrite_rules();
