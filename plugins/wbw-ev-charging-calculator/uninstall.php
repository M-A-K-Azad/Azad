<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWEVCharging
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwev_options = get_option( 'wbwev_settings', array() );
if ( is_array( $wbwev_options ) && ! empty( $wbwev_options['delete_data'] ) ) {
	delete_option( 'wbwev_settings' );
	delete_option( 'wbw_license_wbw-ev-charging-calculator' );
}
