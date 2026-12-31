<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings, saved comparisons and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWProductCompare
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwpc_options = get_option( 'wbwpc_options', array() );
if ( is_array( $wbwpc_options ) && ! empty( $wbwpc_options['delete_data'] ) ) {
	global $wpdb;
	// The button choice and the values of the owner's own fields, also of fields that are not in the list any more.
	$wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->postmeta WHERE meta_key LIKE %s", $wpdb->esc_like( '_wbwpc_' ) . '%' ) ); // phpcs:ignore WordPress.DB
	foreach ( array( 'wbwpc_list', 'wbwpc_saved', 'wbwpc_history' ) as $wbwpc_key ) {
		delete_metadata( 'user', 0, $wbwpc_key, '', true );
	}
	delete_metadata( 'term', 0, 'wbwpc_show', '', true );
	delete_metadata( 'term', 0, 'wbwpc_attrs', '', true );
	// The page itself stays: it may hold the owner's own text.
	foreach ( array( 'wbwpc_options', 'wbwpc_fields', 'wbwpc_page', 'wbw_license_wbw-product-compare' ) as $wbwpc_key ) {
		delete_option( $wbwpc_key );
	}
	wp_cache_flush();
}
