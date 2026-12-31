<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Templates, settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWHeaderFooterBuilder
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wbwhf_state' );

$wbwhf_options = get_option( 'wbwhf_options', array() );
if ( is_array( $wbwhf_options ) && ! empty( $wbwhf_options['delete_data'] ) ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the post type is not registered here.
	foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'wbwhf_tpl'" ) as $wbwhf_id ) {
		wp_delete_post( (int) $wbwhf_id, true );
	}
	delete_post_meta_by_key( '_wbwhf_item' );
	delete_option( 'wbwhf_options' );
	delete_option( 'wbwhf_index' );
	delete_option( 'wbw_license_wbw-header-footer-builder' );
}
