<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWAutoUnits
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwuc_options = get_option( 'wbwuc_settings', array() );
if ( is_array( $wbwuc_options ) && ! empty( $wbwuc_options['delete_data'] ) ) {
	delete_option( 'wbwuc_settings' );
	delete_option( 'wbw_license_wbw-auto-unit-converter' );
}
