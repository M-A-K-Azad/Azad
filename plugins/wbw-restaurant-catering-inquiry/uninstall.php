<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Entries, settings and the license key are kept unless the owner chose to delete them.
 * Pictures in the Media Library always stay.
 *
 * @package WBWCI
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

wp_clear_scheduled_hook( 'wbwci_cron' );
delete_option( 'wbwci_rules' );
$wbwci_options = get_option( 'wbwci_options', array() );
if ( ! is_array( $wbwci_options ) || empty( $wbwci_options['delete_data'] ) ) {
	return;
}

global $wpdb;
foreach ( array( 'wbwci_inquiry', 'wbwci_package' ) as $wbwci_type ) {
	if ( ! post_type_exists( $wbwci_type ) ) {
		register_post_type( $wbwci_type );
	}
	do {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- every status, in small groups.
		$wbwci_ids     = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s LIMIT 100", $wbwci_type ) );
		$wbwci_deleted = 0;
		foreach ( $wbwci_ids as $wbwci_id ) {
			$wbwci_deleted += wp_delete_post( (int) $wbwci_id, true ) ? 1 : 0;
		}
	} while ( $wbwci_deleted );
}
foreach ( array() as $wbwci_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . $wbwci_table ) . '`' ); // phpcs:ignore WordPress.DB
}

// Files that customers sent.
$wbwci_folder = get_option( 'wbwci_folder' );
if ( is_string( $wbwci_folder ) && preg_match( '/^wbwci-[a-z0-9]{16,}$/iD', $wbwci_folder ) ) {
	$wbwci_up  = wp_upload_dir( null, false );
	$wbwci_dir = trailingslashit( $wbwci_up['basedir'] ) . $wbwci_folder;
	if ( is_dir( $wbwci_dir ) && ! is_link( $wbwci_dir ) ) {
		foreach ( (array) scandir( $wbwci_dir ) as $wbwci_name ) {
			if ( is_file( $wbwci_dir . '/' . $wbwci_name ) ) {
				wp_delete_file( $wbwci_dir . '/' . $wbwci_name );
			}
		}
		@rmdir( $wbwci_dir ); // phpcs:ignore
	}
}
foreach ( array( 'wbwci_options', 'wbwci_folder', 'wbwci_db', 'wbwci_store', 'wbwci_page', 'wbw_license_wbw-restaurant-catering-inquiry' ) as $wbwci_name ) {
	delete_option( $wbwci_name );
}
delete_metadata( 'post', 0, '_wbwci_fit', '', true );
delete_metadata( 'post', 0, '_wbwci_told', '', true );
delete_metadata( 'user', 0, 'wbwci_no_mail', '', true );
flush_rewrite_rules();
