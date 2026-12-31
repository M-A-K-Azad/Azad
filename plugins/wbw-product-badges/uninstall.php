<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Badges, settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWProductBadges
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwpb_options = get_option( 'wbwpb_options', array() );
if ( is_array( $wbwpb_options ) && ! empty( $wbwpb_options['delete_data'] ) ) {
	delete_post_meta_by_key( '_wbwpb' );
	delete_option( 'wbwpb_options' );
	delete_option( 'wbwpb_badges' );
	delete_option( 'wbw_license_wbw-product-badges' );
}
