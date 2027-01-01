<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWAT
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwat_cron' );
delete_option( 'wbwat_rules' );
$wbwat_options = get_option( 'wbwat_options', array() );
if ( ! is_array( $wbwat_options ) || empty( $wbwat_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwat_dish' ) as $wbwat_type ) {
	if ( ! post_type_exists( $wbwat_type ) ) {
		register_post_type( $wbwat_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwat_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwat_type ) );
		$wbwat_deleted = 0;
		foreach ( $wbwat_ids as $wbwat_id ) {
			$wbwat_deleted += wp_delete_post( (int) $wbwat_id, true ) ? 1 : 0;
		}
	} while ( $wbwat_deleted );
}
foreach ( array() as $wbwat_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwat_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwat_folder = get_option( 'wbwat_folder' );
if ( is_string( $wbwat_folder ) && preg_match( '/^wbwat-[a-z0-9]{16,}$/iD', $wbwat_folder ) ) {
	$wbwat_up  = wp_upload_dir( null, false );
	$wbwat_dir = trailingslashit( $wbwat_up['basedir'] ) . $wbwat_folder;
	if ( is_dir( $wbwat_dir ) && ! is_link( $wbwat_dir ) ) {
		foreach ( (array) scandir( $wbwat_dir ) as $wbwat_name ) {
			if ( is_file( $wbwat_dir . '/' . $wbwat_name ) ) {
				wp_delete_file( $wbwat_dir . '/' . $wbwat_name );
			}
		}
		@rmdir( $wbwat_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwat_options', 'wbwat_folder', 'wbwat_db', 'wbwat_store', 'wbwat_page', 'wbw_license_wbw-restaurant-allergen-table' ) as $wbwat_name ) {
	delete_option( $wbwat_name );
}
delete_metadata( 'post', 0, '_wbwat_fit', '', true );
delete_metadata( 'post', 0, '_wbwat_told', '', true );
delete_metadata( 'user', 0, 'wbwat_no_mail', '', true );
flush_rewrite_rules();
