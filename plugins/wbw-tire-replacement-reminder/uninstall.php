<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWTR
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwtr_cron' );
delete_option( 'wbwtr_rules' );
$wbwtr_options = get_option( 'wbwtr_options', array() );
if ( ! is_array( $wbwtr_options ) || empty( $wbwtr_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwtr_tire', 'wbwtr_event', 'wbwtr_vehicle' ) as $wbwtr_type ) {
	if ( ! post_type_exists( $wbwtr_type ) ) {
		register_post_type( $wbwtr_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwtr_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwtr_type ) );
		$wbwtr_deleted = 0;
		foreach ( $wbwtr_ids as $wbwtr_id ) {
			$wbwtr_deleted += wp_delete_post( (int) $wbwtr_id, true ) ? 1 : 0;
		}
	} while ( $wbwtr_deleted );
}
foreach ( array() as $wbwtr_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwtr_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwtr_folder = get_option( 'wbwtr_folder' );
if ( is_string( $wbwtr_folder ) && preg_match( '/^wbwtr-[a-z0-9]{16,}$/iD', $wbwtr_folder ) ) {
	$wbwtr_up  = wp_upload_dir( null, false );
	$wbwtr_dir = trailingslashit( $wbwtr_up['basedir'] ) . $wbwtr_folder;
	if ( is_dir( $wbwtr_dir ) && ! is_link( $wbwtr_dir ) ) {
		foreach ( (array) scandir( $wbwtr_dir ) as $wbwtr_name ) {
			if ( is_file( $wbwtr_dir . '/' . $wbwtr_name ) ) {
				wp_delete_file( $wbwtr_dir . '/' . $wbwtr_name );
			}
		}
		@rmdir( $wbwtr_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwtr_options', 'wbwtr_folder', 'wbwtr_db', 'wbwtr_store', 'wbwtr_page', 'wbw_license_wbw-tire-replacement-reminder' ) as $wbwtr_name ) {
	delete_option( $wbwtr_name );
}
delete_metadata( 'post', 0, '_wbwtr_fit', '', true );
delete_metadata( 'user', 0, 'wbwtr_no_mail', '', true );
flush_rewrite_rules();
