<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWVG
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwvg_cron' );
delete_option( 'wbwvg_rules' );
$wbwvg_options = get_option( 'wbwvg_options', array() );
if ( ! is_array( $wbwvg_options ) || empty( $wbwvg_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwvg_gallery' ) as $wbwvg_type ) {
	if ( ! post_type_exists( $wbwvg_type ) ) {
		register_post_type( $wbwvg_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwvg_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwvg_type ) );
		$wbwvg_deleted = 0;
		foreach ( $wbwvg_ids as $wbwvg_id ) {
			$wbwvg_deleted += wp_delete_post( (int) $wbwvg_id, true ) ? 1 : 0;
		}
	} while ( $wbwvg_deleted );
}
foreach ( array() as $wbwvg_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwvg_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwvg_folder = get_option( 'wbwvg_folder' );
if ( is_string( $wbwvg_folder ) && preg_match( '/^wbwvg-[a-z0-9]{16,}$/iD', $wbwvg_folder ) ) {
	$wbwvg_up  = wp_upload_dir( null, false );
	$wbwvg_dir = trailingslashit( $wbwvg_up['basedir'] ) . $wbwvg_folder;
	if ( is_dir( $wbwvg_dir ) && ! is_link( $wbwvg_dir ) ) {
		foreach ( (array) scandir( $wbwvg_dir ) as $wbwvg_name ) {
			if ( is_file( $wbwvg_dir . '/' . $wbwvg_name ) ) {
				wp_delete_file( $wbwvg_dir . '/' . $wbwvg_name );
			}
		}
		@rmdir( $wbwvg_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwvg_options', 'wbwvg_folder', 'wbwvg_db', 'wbwvg_store', 'wbwvg_page', 'wbw_license_wbw-vehicle-gallery' ) as $wbwvg_name ) {
	delete_option( $wbwvg_name );
}
delete_metadata( 'post', 0, '_wbwvg_fit', '', true );
delete_metadata( 'post', 0, '_wbwvg_told', '', true );
delete_metadata( 'user', 0, 'wbwvg_no_mail', '', true );
flush_rewrite_rules();
