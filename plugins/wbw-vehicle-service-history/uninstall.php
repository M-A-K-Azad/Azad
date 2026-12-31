<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWSH
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwsh_cron' );
delete_option( 'wbwsh_rules' );
$wbwsh_options = get_option( 'wbwsh_options', array() );
if ( ! is_array( $wbwsh_options ) || empty( $wbwsh_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwsh_record', 'wbwsh_vehicle' ) as $wbwsh_type ) {
	if ( ! post_type_exists( $wbwsh_type ) ) {
		register_post_type( $wbwsh_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwsh_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwsh_type ) );
		$wbwsh_deleted = 0;
		foreach ( $wbwsh_ids as $wbwsh_id ) {
			$wbwsh_deleted += wp_delete_post( (int) $wbwsh_id, true ) ? 1 : 0;
		}
	} while ( $wbwsh_deleted );
}
foreach ( array() as $wbwsh_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwsh_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwsh_folder = get_option( 'wbwsh_folder' );
if ( is_string( $wbwsh_folder ) && preg_match( '/^wbwsh-[a-z0-9]{16,}$/iD', $wbwsh_folder ) ) {
	$wbwsh_up  = wp_upload_dir( null, false );
	$wbwsh_dir = trailingslashit( $wbwsh_up['basedir'] ) . $wbwsh_folder;
	if ( is_dir( $wbwsh_dir ) && ! is_link( $wbwsh_dir ) ) {
		foreach ( (array) scandir( $wbwsh_dir ) as $wbwsh_name ) {
			if ( is_file( $wbwsh_dir . '/' . $wbwsh_name ) ) {
				wp_delete_file( $wbwsh_dir . '/' . $wbwsh_name );
			}
		}
		@rmdir( $wbwsh_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwsh_options', 'wbwsh_folder', 'wbwsh_db', 'wbwsh_store', 'wbwsh_page', 'wbw_license_wbw-vehicle-service-history' ) as $wbwsh_name ) {
	delete_option( $wbwsh_name );
}
delete_metadata( 'post', 0, '_wbwsh_fit', '', true );
delete_metadata( 'user', 0, 'wbwsh_no_mail', '', true );
flush_rewrite_rules();
