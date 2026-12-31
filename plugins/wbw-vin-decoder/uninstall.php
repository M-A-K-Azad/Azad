<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWVN
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwvn_cron' );
delete_option( 'wbwvn_rules' );
$wbwvn_options = get_option( 'wbwvn_options', array() );
if ( ! is_array( $wbwvn_options ) || empty( $wbwvn_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array() as $wbwvn_type ) {
	if ( ! post_type_exists( $wbwvn_type ) ) {
		register_post_type( $wbwvn_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwvn_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwvn_type ) );
		$wbwvn_deleted = 0;
		foreach ( $wbwvn_ids as $wbwvn_id ) {
			$wbwvn_deleted += wp_delete_post( (int) $wbwvn_id, true ) ? 1 : 0;
		}
	} while ( $wbwvn_deleted );
}
foreach ( array() as $wbwvn_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwvn_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwvn_folder = get_option( 'wbwvn_folder' );
if ( is_string( $wbwvn_folder ) && preg_match( '/^wbwvn-[a-z0-9]{16,}$/iD', $wbwvn_folder ) ) {
	$wbwvn_up  = wp_upload_dir( null, false );
	$wbwvn_dir = trailingslashit( $wbwvn_up['basedir'] ) . $wbwvn_folder;
	if ( is_dir( $wbwvn_dir ) && ! is_link( $wbwvn_dir ) ) {
		foreach ( (array) scandir( $wbwvn_dir ) as $wbwvn_name ) {
			if ( is_file( $wbwvn_dir . '/' . $wbwvn_name ) ) {
				wp_delete_file( $wbwvn_dir . '/' . $wbwvn_name );
			}
		}
		@rmdir( $wbwvn_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwvn_options', 'wbwvn_folder', 'wbwvn_db', 'wbwvn_store', 'wbwvn_page', 'wbw_license_wbw-vin-decoder' ) as $wbwvn_name ) {
	delete_option( $wbwvn_name );
}
delete_metadata( 'post', 0, '_wbwvn_fit', '', true );
delete_metadata( 'post', 0, '_wbwvn_told', '', true );
delete_metadata( 'user', 0, 'wbwvn_no_mail', '', true );
flush_rewrite_rules();
