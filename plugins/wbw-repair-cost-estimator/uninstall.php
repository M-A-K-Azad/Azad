<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWRC
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwrc_cron' );
delete_option( 'wbwrc_rules' );
$wbwrc_options = get_option( 'wbwrc_options', array() );
if ( ! is_array( $wbwrc_options ) || empty( $wbwrc_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwrc_service', 'wbwrc_inquiry' ) as $wbwrc_type ) {
	if ( ! post_type_exists( $wbwrc_type ) ) {
		register_post_type( $wbwrc_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwrc_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwrc_type ) );
		$wbwrc_deleted = 0;
		foreach ( $wbwrc_ids as $wbwrc_id ) {
			$wbwrc_deleted += wp_delete_post( (int) $wbwrc_id, true ) ? 1 : 0;
		}
	} while ( $wbwrc_deleted );
}
foreach ( array() as $wbwrc_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwrc_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwrc_folder = get_option( 'wbwrc_folder' );
if ( is_string( $wbwrc_folder ) && preg_match( '/^wbwrc-[a-z0-9]{16,}$/iD', $wbwrc_folder ) ) {
	$wbwrc_up  = wp_upload_dir( null, false );
	$wbwrc_dir = trailingslashit( $wbwrc_up['basedir'] ) . $wbwrc_folder;
	if ( is_dir( $wbwrc_dir ) && ! is_link( $wbwrc_dir ) ) {
		foreach ( (array) scandir( $wbwrc_dir ) as $wbwrc_name ) {
			if ( is_file( $wbwrc_dir . '/' . $wbwrc_name ) ) {
				wp_delete_file( $wbwrc_dir . '/' . $wbwrc_name );
			}
		}
		@rmdir( $wbwrc_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwrc_options', 'wbwrc_folder', 'wbwrc_db', 'wbwrc_store', 'wbw_license_wbw-repair-cost-estimator' ) as $wbwrc_name ) {
	delete_option( $wbwrc_name );
}
delete_metadata( 'post', 0, '_wbwrc_fit', '', true );
flush_rewrite_rules();
