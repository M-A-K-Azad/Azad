<?php
// Runs when the plugin is deleted from the Plugins screen. Inquiries are kept (they are your
// customers' messages; delete them in Properties → Inquiries first if you want them gone).
// Settings and the license are removed.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwiq_settings' );
delete_option( 'wbw_license_wbw-inquiry-manager' );
