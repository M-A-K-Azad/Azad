<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWCarOwnershipCost
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwoc_options = get_option( 'wbwoc_settings', array() );
if ( is_array( $wbwoc_options ) && ! empty( $wbwoc_options['delete_data'] ) ) {
	delete_option( 'wbwoc_settings' );
	delete_option( 'wbw_license_wbw-car-ownership-cost' );
}
