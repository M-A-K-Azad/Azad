<?php
// Runs when the plugin is deleted from the Plugins screen: removes its settings, the license and the tours saved on properties.
// Your panorama photos stay in the media library.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwvt_settings' );
delete_option( 'wbw_license_wbw-virtual-tour' );
delete_post_meta_by_key( '_wbwvt_tour' );
