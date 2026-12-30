<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWEC
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwec_cron' );
delete_option( 'wbwec_rules' );
$wbwec_options = get_option( 'wbwec_options', array() );
if ( ! is_array( $wbwec_options ) || empty( $wbwec_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array() as $wbwec_type ) {
	if ( ! post_type_exists( $wbwec_type ) ) {
		register_post_type( $wbwec_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwec_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwec_type ) );
		$wbwec_deleted = 0;
		foreach ( $wbwec_ids as $wbwec_id ) {
			$wbwec_deleted += wp_delete_post( (int) $wbwec_id, true ) ? 1 : 0;
		}
	} while ( $wbwec_deleted );
}
foreach ( array() as $wbwec_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwec_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwec_folder = get_option( 'wbwec_folder' );
if ( is_string( $wbwec_folder ) && preg_match( '/^wbwec-[a-z0-9]{16,}$/iD', $wbwec_folder ) ) {
	$wbwec_up  = wp_upload_dir( null, false );
	$wbwec_dir = trailingslashit( $wbwec_up['basedir'] ) . $wbwec_folder;
	if ( is_dir( $wbwec_dir ) && ! is_link( $wbwec_dir ) ) {
		foreach ( (array) scandir( $wbwec_dir ) as $wbwec_name ) {
			if ( is_file( $wbwec_dir . '/' . $wbwec_name ) ) {
				wp_delete_file( $wbwec_dir . '/' . $wbwec_name );
			}
		}
		@rmdir( $wbwec_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwec_options', 'wbwec_folder', 'wbwec_db', 'wbwec_store', 'wbw_license_wbw-fuel-economy-comparison' ) as $wbwec_name ) {
	delete_option( $wbwec_name );
}
delete_metadata( 'post', 0, '_wbwec_fit', '', true );
flush_rewrite_rules();
