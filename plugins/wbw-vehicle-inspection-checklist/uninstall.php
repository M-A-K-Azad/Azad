<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWIP
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwip_cron' );
delete_option( 'wbwip_rules' );
$wbwip_options = get_option( 'wbwip_options', array() );
if ( ! is_array( $wbwip_options ) || empty( $wbwip_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwip_report' ) as $wbwip_type ) {
	if ( ! post_type_exists( $wbwip_type ) ) {
		register_post_type( $wbwip_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwip_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwip_type ) );
		$wbwip_deleted = 0;
		foreach ( $wbwip_ids as $wbwip_id ) {
			$wbwip_deleted += wp_delete_post( (int) $wbwip_id, true ) ? 1 : 0;
		}
	} while ( $wbwip_deleted );
}
foreach ( array() as $wbwip_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwip_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwip_folder = get_option( 'wbwip_folder' );
if ( is_string( $wbwip_folder ) && preg_match( '/^wbwip-[a-z0-9]{16,}$/iD', $wbwip_folder ) ) {
	$wbwip_up  = wp_upload_dir( null, false );
	$wbwip_dir = trailingslashit( $wbwip_up['basedir'] ) . $wbwip_folder;
	if ( is_dir( $wbwip_dir ) && ! is_link( $wbwip_dir ) ) {
		foreach ( (array) scandir( $wbwip_dir ) as $wbwip_name ) {
			if ( is_file( $wbwip_dir . '/' . $wbwip_name ) ) {
				wp_delete_file( $wbwip_dir . '/' . $wbwip_name );
			}
		}
		@rmdir( $wbwip_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwip_options', 'wbwip_folder', 'wbwip_db', 'wbwip_store', 'wbw_license_wbw-vehicle-inspection-checklist' ) as $wbwip_name ) {
	delete_option( $wbwip_name );
}
delete_metadata( 'post', 0, '_wbwip_fit', '', true );
flush_rewrite_rules();
