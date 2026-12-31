<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWOH
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwoh_cron' );
delete_option( 'wbwoh_rules' );
$wbwoh_options = get_option( 'wbwoh_options', array() );
if ( ! is_array( $wbwoh_options ) || empty( $wbwoh_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwoh_day' ) as $wbwoh_type ) {
	if ( ! post_type_exists( $wbwoh_type ) ) {
		register_post_type( $wbwoh_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwoh_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwoh_type ) );
		$wbwoh_deleted = 0;
		foreach ( $wbwoh_ids as $wbwoh_id ) {
			$wbwoh_deleted += wp_delete_post( (int) $wbwoh_id, true ) ? 1 : 0;
		}
	} while ( $wbwoh_deleted );
}
foreach ( array() as $wbwoh_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwoh_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwoh_folder = get_option( 'wbwoh_folder' );
if ( is_string( $wbwoh_folder ) && preg_match( '/^wbwoh-[a-z0-9]{16,}$/iD', $wbwoh_folder ) ) {
	$wbwoh_up  = wp_upload_dir( null, false );
	$wbwoh_dir = trailingslashit( $wbwoh_up['basedir'] ) . $wbwoh_folder;
	if ( is_dir( $wbwoh_dir ) && ! is_link( $wbwoh_dir ) ) {
		foreach ( (array) scandir( $wbwoh_dir ) as $wbwoh_name ) {
			if ( is_file( $wbwoh_dir . '/' . $wbwoh_name ) ) {
				wp_delete_file( $wbwoh_dir . '/' . $wbwoh_name );
			}
		}
		@rmdir( $wbwoh_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwoh_options', 'wbwoh_folder', 'wbwoh_db', 'wbwoh_store', 'wbwoh_page', 'wbw_license_wbw-restaurant-opening-hours' ) as $wbwoh_name ) {
	delete_option( $wbwoh_name );
}
delete_metadata( 'post', 0, '_wbwoh_fit', '', true );
delete_metadata( 'post', 0, '_wbwoh_told', '', true );
delete_metadata( 'user', 0, 'wbwoh_no_mail', '', true );
flush_rewrite_rules();
