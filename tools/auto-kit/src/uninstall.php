<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWQQ
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwqq_cron' );
delete_option( 'wbwqq_rules' );
$wbwqq_options = get_option( 'wbwqq_options', array() );
if ( ! is_array( $wbwqq_options ) || empty( $wbwqq_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( QQ_TYPES ) as $wbwqq_type ) {
	if ( ! post_type_exists( $wbwqq_type ) ) {
		register_post_type( $wbwqq_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwqq_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwqq_type ) );
		$wbwqq_deleted = 0;
		foreach ( $wbwqq_ids as $wbwqq_id ) {
			$wbwqq_deleted += wp_delete_post( (int) $wbwqq_id, true ) ? 1 : 0;
		}
	} while ( $wbwqq_deleted );
}
foreach ( array( QQ_TABLES ) as $wbwqq_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwqq_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwqq_folder = get_option( 'wbwqq_folder' );
if ( is_string( $wbwqq_folder ) && preg_match( '/^wbwqq-[a-z0-9]{16,}$/iD', $wbwqq_folder ) ) {
	$wbwqq_up  = wp_upload_dir( null, false );
	$wbwqq_dir = trailingslashit( $wbwqq_up['basedir'] ) . $wbwqq_folder;
	if ( is_dir( $wbwqq_dir ) && ! is_link( $wbwqq_dir ) ) {
		foreach ( (array) scandir( $wbwqq_dir ) as $wbwqq_name ) {
			if ( is_file( $wbwqq_dir . '/' . $wbwqq_name ) ) {
				wp_delete_file( $wbwqq_dir . '/' . $wbwqq_name );
			}
		}
		@rmdir( $wbwqq_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwqq_options', 'wbwqq_folder', 'wbwqq_db', 'wbwqq_store', 'wbwqq_page', 'wbw_license_wbw-qq-slug' ) as $wbwqq_name ) {
	delete_option( $wbwqq_name );
}
delete_metadata( 'post', 0, '_wbwqq_fit', '', true );
delete_metadata( 'post', 0, '_wbwqq_told', '', true );
delete_metadata( 'user', 0, 'wbwqq_no_mail', '', true );
flush_rewrite_rules();
