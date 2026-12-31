<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWTV
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwtv_cron' );
delete_option( 'wbwtv_rules' );
$wbwtv_options = get_option( 'wbwtv_options', array() );
if ( ! is_array( $wbwtv_options ) || empty( $wbwtv_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwtv_request', 'wbwtv_category', 'wbwtv_model' ) as $wbwtv_type ) {
	if ( ! post_type_exists( $wbwtv_type ) ) {
		register_post_type( $wbwtv_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwtv_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwtv_type ) );
		$wbwtv_deleted = 0;
		foreach ( $wbwtv_ids as $wbwtv_id ) {
			$wbwtv_deleted += wp_delete_post( (int) $wbwtv_id, true ) ? 1 : 0;
		}
	} while ( $wbwtv_deleted );
}
foreach ( array() as $wbwtv_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwtv_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwtv_folder = get_option( 'wbwtv_folder' );
if ( is_string( $wbwtv_folder ) && preg_match( '/^wbwtv-[a-z0-9]{16,}$/iD', $wbwtv_folder ) ) {
	$wbwtv_up  = wp_upload_dir( null, false );
	$wbwtv_dir = trailingslashit( $wbwtv_up['basedir'] ) . $wbwtv_folder;
	if ( is_dir( $wbwtv_dir ) && ! is_link( $wbwtv_dir ) ) {
		foreach ( (array) scandir( $wbwtv_dir ) as $wbwtv_name ) {
			if ( is_file( $wbwtv_dir . '/' . $wbwtv_name ) ) {
				wp_delete_file( $wbwtv_dir . '/' . $wbwtv_name );
			}
		}
		@rmdir( $wbwtv_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwtv_options', 'wbwtv_folder', 'wbwtv_db', 'wbwtv_store', 'wbw_license_wbw-trade-in-valuation-estimator' ) as $wbwtv_name ) {
	delete_option( $wbwtv_name );
}
delete_metadata( 'post', 0, '_wbwtv_fit', '', true );
flush_rewrite_rules();
