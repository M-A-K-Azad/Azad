<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWFO
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwfo_cron' );
delete_option( 'wbwfo_rules' );
$wbwfo_options = get_option( 'wbwfo_options', array() );
if ( ! is_array( $wbwfo_options ) || empty( $wbwfo_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwfo_order', 'wbwfo_dish', 'wbwfo_section', 'wbwfo_area' ) as $wbwfo_type ) {
	if ( ! post_type_exists( $wbwfo_type ) ) {
		register_post_type( $wbwfo_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwfo_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwfo_type ) );
		$wbwfo_deleted = 0;
		foreach ( $wbwfo_ids as $wbwfo_id ) {
			$wbwfo_deleted += wp_delete_post( (int) $wbwfo_id, true ) ? 1 : 0;
		}
	} while ( $wbwfo_deleted );
}
foreach ( array() as $wbwfo_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwfo_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwfo_folder = get_option( 'wbwfo_folder' );
if ( is_string( $wbwfo_folder ) && preg_match( '/^wbwfo-[a-z0-9]{16,}$/iD', $wbwfo_folder ) ) {
	$wbwfo_up  = wp_upload_dir( null, false );
	$wbwfo_dir = trailingslashit( $wbwfo_up['basedir'] ) . $wbwfo_folder;
	if ( is_dir( $wbwfo_dir ) && ! is_link( $wbwfo_dir ) ) {
		foreach ( (array) scandir( $wbwfo_dir ) as $wbwfo_name ) {
			if ( is_file( $wbwfo_dir . '/' . $wbwfo_name ) ) {
				wp_delete_file( $wbwfo_dir . '/' . $wbwfo_name );
			}
		}
		@rmdir( $wbwfo_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwfo_options', 'wbwfo_folder', 'wbwfo_db', 'wbwfo_store', 'wbwfo_page', 'wbw_license_wbw-restaurant-food-ordering' ) as $wbwfo_name ) {
	delete_option( $wbwfo_name );
}
delete_metadata( 'post', 0, '_wbwfo_fit', '', true );
delete_metadata( 'post', 0, '_wbwfo_told', '', true );
delete_metadata( 'user', 0, 'wbwfo_no_mail', '', true );
flush_rewrite_rules();
