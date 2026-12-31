<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWMG
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwmg_cron' );
delete_option( 'wbwmg_rules' );
$wbwmg_options = get_option( 'wbwmg_options', array() );
if ( ! is_array( $wbwmg_options ) || empty( $wbwmg_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwmg_vehicle', 'wbwmg_service', 'wbwmg_reminder' ) as $wbwmg_type ) {
	if ( ! post_type_exists( $wbwmg_type ) ) {
		register_post_type( $wbwmg_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwmg_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwmg_type ) );
		$wbwmg_deleted = 0;
		foreach ( $wbwmg_ids as $wbwmg_id ) {
			$wbwmg_deleted += wp_delete_post( (int) $wbwmg_id, true ) ? 1 : 0;
		}
	} while ( $wbwmg_deleted );
}
foreach ( array() as $wbwmg_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwmg_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwmg_folder = get_option( 'wbwmg_folder' );
if ( is_string( $wbwmg_folder ) && preg_match( '/^wbwmg-[a-z0-9]{16,}$/iD', $wbwmg_folder ) ) {
	$wbwmg_up  = wp_upload_dir( null, false );
	$wbwmg_dir = trailingslashit( $wbwmg_up['basedir'] ) . $wbwmg_folder;
	if ( is_dir( $wbwmg_dir ) && ! is_link( $wbwmg_dir ) ) {
		foreach ( (array) scandir( $wbwmg_dir ) as $wbwmg_name ) {
			if ( is_file( $wbwmg_dir . '/' . $wbwmg_name ) ) {
				wp_delete_file( $wbwmg_dir . '/' . $wbwmg_name );
			}
		}
		@rmdir( $wbwmg_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwmg_options', 'wbwmg_folder', 'wbwmg_db', 'wbwmg_store', 'wbwmg_page', 'wbw_license_wbw-my-garage' ) as $wbwmg_name ) {
	delete_option( $wbwmg_name );
}
delete_metadata( 'post', 0, '_wbwmg_fit', '', true );
delete_metadata( 'user', 0, 'wbwmg_no_mail', '', true );
flush_rewrite_rules();
