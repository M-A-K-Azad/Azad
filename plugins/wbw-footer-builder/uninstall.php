<?php
// Runs when the plugin is deleted from the Plugins screen.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwfb_settings' );
delete_option( 'wbwfb_subscribers' );
delete_option( 'wbw_license_wbw-footer-builder' );
