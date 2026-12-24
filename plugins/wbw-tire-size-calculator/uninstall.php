<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWTireSize
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwts_options = get_option( 'wbwts_settings', array() );
if ( is_array( $wbwts_options ) && ! empty( $wbwts_options['delete_data'] ) ) {
	delete_option( 'wbwts_settings' );
	delete_option( 'wbw_license_wbw-tire-size-calculator' );
}
