<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWAutoLoan
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-wbwln-core.php';

// Settings of version 1.0.0 that were never moved. The option can also belong to WBW Property Alerts.
$wbwln_old     = WBWLN_Core::old_settings();
$wbwln_options = get_option( WBWLN_Core::OPTION, null === $wbwln_old ? array() : $wbwln_old );
if ( is_array( $wbwln_options ) && ! empty( $wbwln_options['delete_data'] ) ) {
	delete_option( WBWLN_Core::OPTION );
	delete_option( 'wbw_license_wbw-auto-loan-calculator' );
	if ( null !== $wbwln_old ) {
		delete_option( WBWLN_Core::OLD_OPTION );
	}
}
