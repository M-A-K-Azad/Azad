<?php
/**
 * Runs when the plugin is deleted. Settings are removed; your properties stay
 * (delete them under Properties first if you want them gone).
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwpm_settings' );
delete_option( 'wbwpm_flush' );
delete_option( 'wbw_license_wbw-property-manager' );
wp_clear_scheduled_hook( 'wbwpm_daily' );
