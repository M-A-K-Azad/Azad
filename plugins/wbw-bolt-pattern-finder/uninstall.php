<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWBoltPattern
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwbp_options = get_option( 'wbwbp_settings', array() );
if ( is_array( $wbwbp_options ) && ! empty( $wbwbp_options['delete_data'] ) ) {
	delete_option( 'wbwbp_settings' );
	delete_option( 'wbwbp_patterns' );
	delete_option( 'wbw_license_wbw-bolt-pattern-finder' );
}
