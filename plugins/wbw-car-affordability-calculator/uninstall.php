<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWAF
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwaf_cron' );
delete_option( 'wbwaf_rules' );
$wbwaf_options = get_option( 'wbwaf_options', array() );
if ( ! is_array( $wbwaf_options ) || empty( $wbwaf_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array() as $wbwaf_type ) {
	if ( ! post_type_exists( $wbwaf_type ) ) {
		register_post_type( $wbwaf_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwaf_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwaf_type ) );
		$wbwaf_deleted = 0;
		foreach ( $wbwaf_ids as $wbwaf_id ) {
			$wbwaf_deleted += wp_delete_post( (int) $wbwaf_id, true ) ? 1 : 0;
		}
	} while ( $wbwaf_deleted );
}
foreach ( array() as $wbwaf_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwaf_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwaf_folder = get_option( 'wbwaf_folder' );
if ( is_string( $wbwaf_folder ) && preg_match( '/^wbwaf-[a-z0-9]{16,}$/iD', $wbwaf_folder ) ) {
	$wbwaf_up  = wp_upload_dir( null, false );
	$wbwaf_dir = trailingslashit( $wbwaf_up['basedir'] ) . $wbwaf_folder;
	if ( is_dir( $wbwaf_dir ) && ! is_link( $wbwaf_dir ) ) {
		foreach ( (array) scandir( $wbwaf_dir ) as $wbwaf_name ) {
			if ( is_file( $wbwaf_dir . '/' . $wbwaf_name ) ) {
				wp_delete_file( $wbwaf_dir . '/' . $wbwaf_name );
			}
		}
		@rmdir( $wbwaf_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwaf_options', 'wbwaf_folder', 'wbwaf_db', 'wbwaf_store', 'wbw_license_wbw-car-affordability-calculator' ) as $wbwaf_name ) {
	delete_option( $wbwaf_name );
}
delete_metadata( 'post', 0, '_wbwaf_fit', '', true );
flush_rewrite_rules();
