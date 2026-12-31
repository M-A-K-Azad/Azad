<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWPI
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwpi_cron' );
delete_option( 'wbwpi_rules' );
$wbwpi_options = get_option( 'wbwpi_options', array() );
if ( ! is_array( $wbwpi_options ) || empty( $wbwpi_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwpi_inquiry' ) as $wbwpi_type ) {
	if ( ! post_type_exists( $wbwpi_type ) ) {
		register_post_type( $wbwpi_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwpi_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwpi_type ) );
		$wbwpi_deleted = 0;
		foreach ( $wbwpi_ids as $wbwpi_id ) {
			$wbwpi_deleted += wp_delete_post( (int) $wbwpi_id, true ) ? 1 : 0;
		}
	} while ( $wbwpi_deleted );
}
foreach ( array() as $wbwpi_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwpi_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwpi_folder = get_option( 'wbwpi_folder' );
if ( is_string( $wbwpi_folder ) && preg_match( '/^wbwpi-[a-z0-9]{16,}$/iD', $wbwpi_folder ) ) {
	$wbwpi_up  = wp_upload_dir( null, false );
	$wbwpi_dir = trailingslashit( $wbwpi_up['basedir'] ) . $wbwpi_folder;
	if ( is_dir( $wbwpi_dir ) && ! is_link( $wbwpi_dir ) ) {
		foreach ( (array) scandir( $wbwpi_dir ) as $wbwpi_name ) {
			if ( is_file( $wbwpi_dir . '/' . $wbwpi_name ) ) {
				wp_delete_file( $wbwpi_dir . '/' . $wbwpi_name );
			}
		}
		@rmdir( $wbwpi_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwpi_options', 'wbwpi_folder', 'wbwpi_db', 'wbwpi_store', 'wbw_license_wbw-auto-parts-inquiry' ) as $wbwpi_name ) {
	delete_option( $wbwpi_name );
}
delete_metadata( 'post', 0, '_wbwpi_fit', '', true );
flush_rewrite_rules();
