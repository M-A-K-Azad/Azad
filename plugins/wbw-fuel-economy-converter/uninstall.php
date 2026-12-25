<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWFuelEconomy
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwmpg_options = get_option( 'wbwmpg_settings', array() );
if ( is_array( $wbwmpg_options ) && ! empty( $wbwmpg_options['delete_data'] ) ) {
	delete_option( 'wbwmpg_settings' );
	delete_option( 'wbw_license_wbw-fuel-economy-converter' );
}
