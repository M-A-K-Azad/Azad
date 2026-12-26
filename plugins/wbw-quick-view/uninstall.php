<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWQuickView
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwqv_options = get_option( 'wbwqv_options', array() );
if ( is_array( $wbwqv_options ) && ! empty( $wbwqv_options['delete_data'] ) ) {
	delete_metadata( 'term', 0, 'wbwqv_show', '', true );
	delete_post_meta_by_key( '_wbwqv_show' );
	delete_option( 'wbwqv_options' );
	delete_option( 'wbw_license_wbw-quick-view' );
}
