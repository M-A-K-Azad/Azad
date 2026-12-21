<?php
// Runs when the plugin is deleted from the Plugins screen.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwcmp_settings' );
delete_option( 'wbw_license_wbw-property-comparison' );
