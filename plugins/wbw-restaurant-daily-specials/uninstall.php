<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWDS
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwds_cron' );
delete_option( 'wbwds_rules' );
$wbwds_options = get_option( 'wbwds_options', array() );
if ( ! is_array( $wbwds_options ) || empty( $wbwds_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwds_special' ) as $wbwds_type ) {
	if ( ! post_type_exists( $wbwds_type ) ) {
		register_post_type( $wbwds_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwds_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwds_type ) );
		$wbwds_deleted = 0;
		foreach ( $wbwds_ids as $wbwds_id ) {
			$wbwds_deleted += wp_delete_post( (int) $wbwds_id, true ) ? 1 : 0;
		}
	} while ( $wbwds_deleted );
}
foreach ( array() as $wbwds_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwds_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwds_folder = get_option( 'wbwds_folder' );
if ( is_string( $wbwds_folder ) && preg_match( '/^wbwds-[a-z0-9]{16,}$/iD', $wbwds_folder ) ) {
	$wbwds_up  = wp_upload_dir( null, false );
	$wbwds_dir = trailingslashit( $wbwds_up['basedir'] ) . $wbwds_folder;
	if ( is_dir( $wbwds_dir ) && ! is_link( $wbwds_dir ) ) {
		foreach ( (array) scandir( $wbwds_dir ) as $wbwds_name ) {
			if ( is_file( $wbwds_dir . '/' . $wbwds_name ) ) {
				wp_delete_file( $wbwds_dir . '/' . $wbwds_name );
			}
		}
		@rmdir( $wbwds_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwds_options', 'wbwds_folder', 'wbwds_db', 'wbwds_store', 'wbwds_page', 'wbw_license_wbw-restaurant-daily-specials' ) as $wbwds_name ) {
	delete_option( $wbwds_name );
}
delete_metadata( 'post', 0, '_wbwds_fit', '', true );
delete_metadata( 'post', 0, '_wbwds_told', '', true );
delete_metadata( 'user', 0, 'wbwds_no_mail', '', true );
flush_rewrite_rules();
