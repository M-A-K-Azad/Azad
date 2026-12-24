<?php
// Runs when the plugin is deleted from the Plugins screen. Accounts, roles, profile photos and the
// My Account page are kept (members keep their logins). Settings and the license are removed.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwua_settings' );
delete_option( 'wbwua_roles' );
delete_option( 'wbw_license_wbw-user-accounts' );
