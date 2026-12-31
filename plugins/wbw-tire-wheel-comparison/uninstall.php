<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWTireComparison
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwtc_options = get_option( 'wbwtc_settings', array() );
if ( is_array( $wbwtc_options ) && ! empty( $wbwtc_options['delete_data'] ) ) {
	delete_option( 'wbwtc_settings' );
	delete_option( 'wbw_license_wbw-tire-wheel-comparison' );
}
