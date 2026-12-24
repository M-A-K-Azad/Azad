<?php
// Runs when the plugin is deleted from the Plugins screen. Membership history is kept for your records.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwmem_settings' );
delete_option( 'wbw_license_wbw-membership' );
wp_clear_scheduled_hook( 'wbwmem_hourly' );
