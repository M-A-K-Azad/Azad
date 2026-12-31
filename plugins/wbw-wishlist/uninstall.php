<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Wishlists, statistics, settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWWishlist
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwwl_options = get_option( 'wbwwl_options', array() );
if ( is_array( $wbwwl_options ) && ! empty( $wbwwl_options['delete_data'] ) ) {
	global $wpdb;
	foreach ( array( 'lists', 'items', 'stats' ) as $wbwwl_key ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wbwwl_$wbwwl_key" ); // phpcs:ignore WordPress.DB
	}
	foreach ( array( 'wbwwl_alerts', 'wbwwl_mailed', 'wbwwl_state' ) as $wbwwl_key ) {
		delete_metadata( 'user', 0, $wbwwl_key, '', true );
	}
	delete_metadata( 'term', 0, 'wbwwl_show', '', true );
	delete_post_meta_by_key( '_wbwwl_show' );
	// The page itself stays: it may hold the owner's own text.
	foreach ( array( 'wbwwl_options', 'wbwwl_page', 'wbwwl_db', 'wbwwl_cursor', 'wbwwl_queue', 'wbw_license_wbw-wishlist' ) as $wbwwl_key ) {
		delete_option( $wbwwl_key );
	}
}
