<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWCarDepreciation
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwcd_options = get_option( 'wbwcd_settings', array() );
if ( is_array( $wbwcd_options ) && ! empty( $wbwcd_options['delete_data'] ) ) {
	delete_option( 'wbwcd_settings' );
	delete_option( 'wbw_license_wbw-car-depreciation' );
}
