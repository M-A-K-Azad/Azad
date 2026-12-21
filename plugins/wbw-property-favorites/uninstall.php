<?php
// Runs when the plugin is deleted from the Plugins screen.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwfav_settings' );
delete_option( 'wbw_license_wbw-property-favorites' );
delete_metadata( 'user', 0, 'wbw_favorites', '', true );
delete_metadata( 'post', 0, '_wbw_fav_count', '', true );
