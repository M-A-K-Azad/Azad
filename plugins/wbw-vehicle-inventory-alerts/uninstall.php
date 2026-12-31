<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWIA
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwia_cron' );
delete_option( 'wbwia_rules' );
$wbwia_options = get_option( 'wbwia_options', array() );
if ( ! is_array( $wbwia_options ) || empty( $wbwia_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwia_vehicle', 'wbwia_alert' ) as $wbwia_type ) {
	if ( ! post_type_exists( $wbwia_type ) ) {
		register_post_type( $wbwia_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwia_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwia_type ) );
		$wbwia_deleted = 0;
		foreach ( $wbwia_ids as $wbwia_id ) {
			$wbwia_deleted += wp_delete_post( (int) $wbwia_id, true ) ? 1 : 0;
		}
	} while ( $wbwia_deleted );
}
foreach ( array() as $wbwia_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwia_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwia_folder = get_option( 'wbwia_folder' );
if ( is_string( $wbwia_folder ) && preg_match( '/^wbwia-[a-z0-9]{16,}$/iD', $wbwia_folder ) ) {
	$wbwia_up  = wp_upload_dir( null, false );
	$wbwia_dir = trailingslashit( $wbwia_up['basedir'] ) . $wbwia_folder;
	if ( is_dir( $wbwia_dir ) && ! is_link( $wbwia_dir ) ) {
		foreach ( (array) scandir( $wbwia_dir ) as $wbwia_name ) {
			if ( is_file( $wbwia_dir . '/' . $wbwia_name ) ) {
				wp_delete_file( $wbwia_dir . '/' . $wbwia_name );
			}
		}
		@rmdir( $wbwia_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwia_options', 'wbwia_folder', 'wbwia_db', 'wbwia_store', 'wbwia_page', 'wbw_license_wbw-vehicle-inventory-alerts' ) as $wbwia_name ) {
	delete_option( $wbwia_name );
}
delete_metadata( 'post', 0, '_wbwia_fit', '', true );
delete_metadata( 'post', 0, '_wbwia_told', '', true );
delete_metadata( 'user', 0, 'wbwia_no_mail', '', true );
flush_rewrite_rules();
