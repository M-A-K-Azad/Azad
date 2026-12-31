<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWFuelVsEV
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwfe_options = get_option( 'wbwfe_settings', array() );
if ( is_array( $wbwfe_options ) && ! empty( $wbwfe_options['delete_data'] ) ) {
	delete_option( 'wbwfe_settings' );
	delete_option( 'wbw_license_wbw-fuel-vs-ev-savings' );
}
