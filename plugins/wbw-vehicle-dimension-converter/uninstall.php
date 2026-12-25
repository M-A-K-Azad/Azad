<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWVehicleDimensions
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwvd_options = get_option( 'wbwvd_settings', array() );
if ( is_array( $wbwvd_options ) && ! empty( $wbwvd_options['delete_data'] ) ) {
	delete_option( 'wbwvd_settings' );
	delete_option( 'wbw_license_wbw-vehicle-dimension-converter' );
}
