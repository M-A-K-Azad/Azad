<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWLB
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwlb_cron' );
delete_option( 'wbwlb_rules' );
$wbwlb_options = get_option( 'wbwlb_options', array() );
if ( ! is_array( $wbwlb_options ) || empty( $wbwlb_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array() as $wbwlb_type ) {
	if ( ! post_type_exists( $wbwlb_type ) ) {
		register_post_type( $wbwlb_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwlb_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwlb_type ) );
		$wbwlb_deleted = 0;
		foreach ( $wbwlb_ids as $wbwlb_id ) {
			$wbwlb_deleted += wp_delete_post( (int) $wbwlb_id, true ) ? 1 : 0;
		}
	} while ( $wbwlb_deleted );
}
foreach ( array() as $wbwlb_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwlb_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwlb_folder = get_option( 'wbwlb_folder' );
if ( is_string( $wbwlb_folder ) && preg_match( '/^wbwlb-[a-z0-9]{16,}$/iD', $wbwlb_folder ) ) {
	$wbwlb_up  = wp_upload_dir( null, false );
	$wbwlb_dir = trailingslashit( $wbwlb_up['basedir'] ) . $wbwlb_folder;
	if ( is_dir( $wbwlb_dir ) && ! is_link( $wbwlb_dir ) ) {
		foreach ( (array) scandir( $wbwlb_dir ) as $wbwlb_name ) {
			if ( is_file( $wbwlb_dir . '/' . $wbwlb_name ) ) {
				wp_delete_file( $wbwlb_dir . '/' . $wbwlb_name );
			}
		}
		@rmdir( $wbwlb_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwlb_options', 'wbwlb_folder', 'wbwlb_db', 'wbwlb_store', 'wbw_license_wbw-lease-vs-buy-calculator' ) as $wbwlb_name ) {
	delete_option( $wbwlb_name );
}
delete_metadata( 'post', 0, '_wbwlb_fit', '', true );
flush_rewrite_rules();
