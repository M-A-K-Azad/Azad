<?php
/**
 * Removes everything WBW Real Estate Core stored: settings, keys of integrations, the log and the role.
 *
 * @package WBWCore
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'wbwcore_settings', 'wbwcore_secrets', 'wbwcore_log' ) as $wbwcore_o ) {
	delete_option( $wbwcore_o );
}
delete_transient( 'wbwcore_dedupe' );
remove_role( 'wbw_re_manager' );
$wbwcore_admin = get_role( 'administrator' );
if ( $wbwcore_admin ) {
	$wbwcore_admin->remove_cap( 'manage_wbw_real_estate' );
}
