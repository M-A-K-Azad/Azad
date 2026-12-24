<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWFuelCost
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwfc_options = get_option( 'wbwfc_settings', array() );
if ( is_array( $wbwfc_options ) && ! empty( $wbwfc_options['delete_data'] ) ) {
	delete_option( 'wbwfc_settings' );
	delete_option( 'wbw_license_wbw-fuel-cost-calculator' );
}
