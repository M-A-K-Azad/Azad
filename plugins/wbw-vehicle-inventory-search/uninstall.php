<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWVI
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwvi_cron' );
delete_option( 'wbwvi_rules' );
$wbwvi_options = get_option( 'wbwvi_options', array() );
if ( ! is_array( $wbwvi_options ) || empty( $wbwvi_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwvi_vehicle', 'wbwvi_inquiry' ) as $wbwvi_type ) {
	if ( ! post_type_exists( $wbwvi_type ) ) {
		register_post_type( $wbwvi_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwvi_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwvi_type ) );
		$wbwvi_deleted = 0;
		foreach ( $wbwvi_ids as $wbwvi_id ) {
			$wbwvi_deleted += wp_delete_post( (int) $wbwvi_id, true ) ? 1 : 0;
		}
	} while ( $wbwvi_deleted );
}
foreach ( array() as $wbwvi_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwvi_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwvi_folder = get_option( 'wbwvi_folder' );
if ( is_string( $wbwvi_folder ) && preg_match( '/^wbwvi-[a-z0-9]{16,}$/iD', $wbwvi_folder ) ) {
	$wbwvi_up  = wp_upload_dir( null, false );
	$wbwvi_dir = trailingslashit( $wbwvi_up['basedir'] ) . $wbwvi_folder;
	if ( is_dir( $wbwvi_dir ) && ! is_link( $wbwvi_dir ) ) {
		foreach ( (array) scandir( $wbwvi_dir ) as $wbwvi_name ) {
			if ( is_file( $wbwvi_dir . '/' . $wbwvi_name ) ) {
				wp_delete_file( $wbwvi_dir . '/' . $wbwvi_name );
			}
		}
		@rmdir( $wbwvi_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwvi_options', 'wbwvi_folder', 'wbwvi_db', 'wbwvi_store', 'wbw_license_wbw-vehicle-inventory-search' ) as $wbwvi_name ) {
	delete_option( $wbwvi_name );
}
delete_metadata( 'post', 0, '_wbwvi_fit', '', true );
flush_rewrite_rules();
