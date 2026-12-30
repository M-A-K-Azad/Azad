<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWYM
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwym_cron' );
delete_option( 'wbwym_rules' );
$wbwym_options = get_option( 'wbwym_options', array() );
if ( ! is_array( $wbwym_options ) || empty( $wbwym_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwym_fit', 'wbwym_vehicle' ) as $wbwym_type ) {
	if ( ! post_type_exists( $wbwym_type ) ) {
		register_post_type( $wbwym_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwym_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwym_type ) );
		$wbwym_deleted = 0;
		foreach ( $wbwym_ids as $wbwym_id ) {
			$wbwym_deleted += wp_delete_post( (int) $wbwym_id, true ) ? 1 : 0;
		}
	} while ( $wbwym_deleted );
}
foreach ( array() as $wbwym_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwym_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwym_folder = get_option( 'wbwym_folder' );
if ( is_string( $wbwym_folder ) && preg_match( '/^wbwym-[a-z0-9]{16,}$/iD', $wbwym_folder ) ) {
	$wbwym_up  = wp_upload_dir( null, false );
	$wbwym_dir = trailingslashit( $wbwym_up['basedir'] ) . $wbwym_folder;
	if ( is_dir( $wbwym_dir ) && ! is_link( $wbwym_dir ) ) {
		foreach ( (array) scandir( $wbwym_dir ) as $wbwym_name ) {
			if ( is_file( $wbwym_dir . '/' . $wbwym_name ) ) {
				wp_delete_file( $wbwym_dir . '/' . $wbwym_name );
			}
		}
		@rmdir( $wbwym_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwym_options', 'wbwym_folder', 'wbwym_db', 'wbwym_store', 'wbw_license_wbw-year-make-model-selector' ) as $wbwym_name ) {
	delete_option( $wbwym_name );
}
delete_metadata( 'post', 0, '_wbwym_fit', '', true );
flush_rewrite_rules();
