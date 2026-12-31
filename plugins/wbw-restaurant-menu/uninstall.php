<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWRM
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwrm_cron' );
delete_option( 'wbwrm_rules' );
$wbwrm_options = get_option( 'wbwrm_options', array() );
if ( ! is_array( $wbwrm_options ) || empty( $wbwrm_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwrm_dish', 'wbwrm_section' ) as $wbwrm_type ) {
	if ( ! post_type_exists( $wbwrm_type ) ) {
		register_post_type( $wbwrm_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwrm_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwrm_type ) );
		$wbwrm_deleted = 0;
		foreach ( $wbwrm_ids as $wbwrm_id ) {
			$wbwrm_deleted += wp_delete_post( (int) $wbwrm_id, true ) ? 1 : 0;
		}
	} while ( $wbwrm_deleted );
}
foreach ( array() as $wbwrm_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwrm_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwrm_folder = get_option( 'wbwrm_folder' );
if ( is_string( $wbwrm_folder ) && preg_match( '/^wbwrm-[a-z0-9]{16,}$/iD', $wbwrm_folder ) ) {
	$wbwrm_up  = wp_upload_dir( null, false );
	$wbwrm_dir = trailingslashit( $wbwrm_up['basedir'] ) . $wbwrm_folder;
	if ( is_dir( $wbwrm_dir ) && ! is_link( $wbwrm_dir ) ) {
		foreach ( (array) scandir( $wbwrm_dir ) as $wbwrm_name ) {
			if ( is_file( $wbwrm_dir . '/' . $wbwrm_name ) ) {
				wp_delete_file( $wbwrm_dir . '/' . $wbwrm_name );
			}
		}
		@rmdir( $wbwrm_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwrm_options', 'wbwrm_folder', 'wbwrm_db', 'wbwrm_store', 'wbwrm_page', 'wbw_license_wbw-restaurant-menu' ) as $wbwrm_name ) {
	delete_option( $wbwrm_name );
}
delete_metadata( 'post', 0, '_wbwrm_fit', '', true );
delete_metadata( 'post', 0, '_wbwrm_told', '', true );
delete_metadata( 'user', 0, 'wbwrm_no_mail', '', true );
flush_rewrite_rules();
