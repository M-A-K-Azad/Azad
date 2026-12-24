<?php
// Runs when the plugin is deleted from the Plugins screen. Viewings are kept (delete them in
// Properties → Viewings first if you want them gone). Settings, the license and the reminder
// schedule are removed.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwbk_settings' );
delete_option( 'wbw_license_wbw-property-booking' );
wp_clear_scheduled_hook( 'wbwbk_reminders' );
