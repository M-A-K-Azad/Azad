<?php
// Runs when the plugin is deleted from the Plugins screen. Properties, photos, accounts and the
// two pages are kept. Settings and the license are removed.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwsub_settings' );
delete_option( 'wbw_license_wbw-property-submission' );
