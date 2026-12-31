<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWAP
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwap_cron' );
delete_option( 'wbwap_rules' );
$wbwap_options = get_option( 'wbwap_options', array() );
if ( ! is_array( $wbwap_options ) || empty( $wbwap_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwap_part', 'wbwap_fit', 'wbwap_vehicle', 'wbwap_inquiry' ) as $wbwap_type ) {
	if ( ! post_type_exists( $wbwap_type ) ) {
		register_post_type( $wbwap_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwap_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwap_type ) );
		$wbwap_deleted = 0;
		foreach ( $wbwap_ids as $wbwap_id ) {
			$wbwap_deleted += wp_delete_post( (int) $wbwap_id, true ) ? 1 : 0;
		}
	} while ( $wbwap_deleted );
}
foreach ( array() as $wbwap_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwap_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwap_folder = get_option( 'wbwap_folder' );
if ( is_string( $wbwap_folder ) && preg_match( '/^wbwap-[a-z0-9]{16,}$/iD', $wbwap_folder ) ) {
	$wbwap_up  = wp_upload_dir( null, false );
	$wbwap_dir = trailingslashit( $wbwap_up['basedir'] ) . $wbwap_folder;
	if ( is_dir( $wbwap_dir ) && ! is_link( $wbwap_dir ) ) {
		foreach ( (array) scandir( $wbwap_dir ) as $wbwap_name ) {
			if ( is_file( $wbwap_dir . '/' . $wbwap_name ) ) {
				wp_delete_file( $wbwap_dir . '/' . $wbwap_name );
			}
		}
		@rmdir( $wbwap_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwap_options', 'wbwap_folder', 'wbwap_db', 'wbwap_store', 'wbw_license_wbw-auto-parts-finder' ) as $wbwap_name ) {
	delete_option( $wbwap_name );
}
delete_metadata( 'post', 0, '_wbwap_fit', '', true );
flush_rewrite_rules();
