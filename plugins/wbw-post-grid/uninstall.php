<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them. Templates made in Elementor belong to Elementor and always stay.
 *
 * @package WBWPostGrid
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wbwbw_state' );

$wbwbw_options = get_option( 'wbwbw_options', array() );
if ( is_array( $wbwbw_options ) && ! empty( $wbwbw_options['delete_data'] ) ) {
	delete_option( 'wbwbw_options' );
	delete_option( 'wbw_license_wbw-post-grid' );
}
