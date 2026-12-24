<?php
// Runs when the plugin is deleted from the Plugins screen. Featured history is kept; properties stay featured or not as they are.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwft_settings' );
delete_option( 'wbw_license_wbw-featured-properties' );
wp_clear_scheduled_hook( 'wbwft_hourly' );
