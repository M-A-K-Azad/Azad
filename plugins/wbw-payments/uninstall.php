<?php
// Runs when the plugin is deleted from the Plugins screen. Payment records are kept for your accounts; settings and saved keys are removed.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwpay_log' );
delete_option( 'wbwpay_settings' ); // Includes the saved payment keys.
delete_option( 'wbwpay_pages_made' );
delete_option( 'wbw_license_wbw-payments' );
wp_clear_scheduled_hook( 'wbwpay_cleanup' );
