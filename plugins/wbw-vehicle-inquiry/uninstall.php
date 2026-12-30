<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWLD
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwld_cron' );
delete_option( 'wbwld_rules' );
$wbwld_options = get_option( 'wbwld_options', array() );
if ( ! is_array( $wbwld_options ) || empty( $wbwld_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwld_lead' ) as $wbwld_type ) {
	if ( ! post_type_exists( $wbwld_type ) ) {
		register_post_type( $wbwld_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwld_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwld_type ) );
		$wbwld_deleted = 0;
		foreach ( $wbwld_ids as $wbwld_id ) {
			$wbwld_deleted += wp_delete_post( (int) $wbwld_id, true ) ? 1 : 0;
		}
	} while ( $wbwld_deleted );
}
foreach ( array() as $wbwld_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwld_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwld_folder = get_option( 'wbwld_folder' );
if ( is_string( $wbwld_folder ) && preg_match( '/^wbwld-[a-z0-9]{16,}$/iD', $wbwld_folder ) ) {
	$wbwld_up  = wp_upload_dir( null, false );
	$wbwld_dir = trailingslashit( $wbwld_up['basedir'] ) . $wbwld_folder;
	if ( is_dir( $wbwld_dir ) && ! is_link( $wbwld_dir ) ) {
		foreach ( (array) scandir( $wbwld_dir ) as $wbwld_name ) {
			if ( is_file( $wbwld_dir . '/' . $wbwld_name ) ) {
				wp_delete_file( $wbwld_dir . '/' . $wbwld_name );
			}
		}
		@rmdir( $wbwld_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwld_options', 'wbwld_folder', 'wbwld_db', 'wbwld_store', 'wbw_license_wbw-vehicle-inquiry' ) as $wbwld_name ) {
	delete_option( $wbwld_name );
}
delete_metadata( 'post', 0, '_wbwld_fit', '', true );
flush_rewrite_rules();
