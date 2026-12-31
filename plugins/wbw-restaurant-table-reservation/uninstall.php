<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWTA
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwta_cron' );
delete_option( 'wbwta_rules' );
$wbwta_options = get_option( 'wbwta_options', array() );
if ( ! is_array( $wbwta_options ) || empty( $wbwta_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwta_booking', 'wbwta_table' ) as $wbwta_type ) {
	if ( ! post_type_exists( $wbwta_type ) ) {
		register_post_type( $wbwta_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwta_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwta_type ) );
		$wbwta_deleted = 0;
		foreach ( $wbwta_ids as $wbwta_id ) {
			$wbwta_deleted += wp_delete_post( (int) $wbwta_id, true ) ? 1 : 0;
		}
	} while ( $wbwta_deleted );
}
foreach ( array() as $wbwta_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwta_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwta_folder = get_option( 'wbwta_folder' );
if ( is_string( $wbwta_folder ) && preg_match( '/^wbwta-[a-z0-9]{16,}$/iD', $wbwta_folder ) ) {
	$wbwta_up  = wp_upload_dir( null, false );
	$wbwta_dir = trailingslashit( $wbwta_up['basedir'] ) . $wbwta_folder;
	if ( is_dir( $wbwta_dir ) && ! is_link( $wbwta_dir ) ) {
		foreach ( (array) scandir( $wbwta_dir ) as $wbwta_name ) {
			if ( is_file( $wbwta_dir . '/' . $wbwta_name ) ) {
				wp_delete_file( $wbwta_dir . '/' . $wbwta_name );
			}
		}
		@rmdir( $wbwta_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwta_options', 'wbwta_folder', 'wbwta_db', 'wbwta_store', 'wbwta_page', 'wbw_license_wbw-restaurant-table-reservation' ) as $wbwta_name ) {
	delete_option( $wbwta_name );
}
delete_metadata( 'post', 0, '_wbwta_fit', '', true );
delete_metadata( 'post', 0, '_wbwta_told', '', true );
delete_metadata( 'user', 0, 'wbwta_no_mail', '', true );
flush_rewrite_rules();
