<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWEngineDisplacement
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwed_options = get_option( 'wbwed_settings', array() );
if ( is_array( $wbwed_options ) && ! empty( $wbwed_options['delete_data'] ) ) {
	delete_option( 'wbwed_settings' );
	delete_option( 'wbw_license_wbw-engine-displacement-converter' );
}
