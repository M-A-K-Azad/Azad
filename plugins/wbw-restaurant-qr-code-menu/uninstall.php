<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWQM
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwqm_cron' );
delete_option( 'wbwqm_rules' );
$wbwqm_options = get_option( 'wbwqm_options', array() );
if ( ! is_array( $wbwqm_options ) || empty( $wbwqm_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwqm_code' ) as $wbwqm_type ) {
	if ( ! post_type_exists( $wbwqm_type ) ) {
		register_post_type( $wbwqm_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwqm_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwqm_type ) );
		$wbwqm_deleted = 0;
		foreach ( $wbwqm_ids as $wbwqm_id ) {
			$wbwqm_deleted += wp_delete_post( (int) $wbwqm_id, true ) ? 1 : 0;
		}
	} while ( $wbwqm_deleted );
}
foreach ( array() as $wbwqm_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwqm_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwqm_folder = get_option( 'wbwqm_folder' );
if ( is_string( $wbwqm_folder ) && preg_match( '/^wbwqm-[a-z0-9]{16,}$/iD', $wbwqm_folder ) ) {
	$wbwqm_up  = wp_upload_dir( null, false );
	$wbwqm_dir = trailingslashit( $wbwqm_up['basedir'] ) . $wbwqm_folder;
	if ( is_dir( $wbwqm_dir ) && ! is_link( $wbwqm_dir ) ) {
		foreach ( (array) scandir( $wbwqm_dir ) as $wbwqm_name ) {
			if ( is_file( $wbwqm_dir . '/' . $wbwqm_name ) ) {
				wp_delete_file( $wbwqm_dir . '/' . $wbwqm_name );
			}
		}
		@rmdir( $wbwqm_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwqm_options', 'wbwqm_folder', 'wbwqm_db', 'wbwqm_store', 'wbwqm_page', 'wbw_license_wbw-restaurant-qr-code-menu' ) as $wbwqm_name ) {
	delete_option( $wbwqm_name );
}
delete_metadata( 'post', 0, '_wbwqm_fit', '', true );
delete_metadata( 'post', 0, '_wbwqm_told', '', true );
delete_metadata( 'user', 0, 'wbwqm_no_mail', '', true );
flush_rewrite_rules();
