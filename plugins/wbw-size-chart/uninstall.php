<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Charts, settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWSizeChart
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwsz_options = get_option( 'wbwsz_options', array() );
if ( is_array( $wbwsz_options ) && ! empty( $wbwsz_options['delete_data'] ) ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the post type is not registered here.
	foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'wbwsz_chart'" ) as $wbwsz_id ) {
		wp_delete_post( (int) $wbwsz_id, true );
	}
	delete_post_meta_by_key( '_wbwsz_own' );
	delete_option( 'wbwsz_options' );
	delete_option( 'wbw_license_wbw-size-chart' );
}
