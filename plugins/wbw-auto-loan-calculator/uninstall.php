<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWAutoLoan
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwal_options = get_option( 'wbwal_settings', array() );
if ( is_array( $wbwal_options ) && ! empty( $wbwal_options['delete_data'] ) ) {
	delete_option( 'wbwal_settings' );
	delete_option( 'wbw_license_wbw-auto-loan-calculator' );
}
