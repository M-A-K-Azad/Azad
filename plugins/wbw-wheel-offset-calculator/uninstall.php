<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWWheelOffset
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwwo_options = get_option( 'wbwwo_settings', array() );
if ( is_array( $wbwwo_options ) && ! empty( $wbwwo_options['delete_data'] ) ) {
	delete_option( 'wbwwo_settings' );
	delete_option( 'wbw_license_wbw-wheel-offset-calculator' );
}
