<?php
// Runs when the plugin is deleted from the Plugins screen: removes its settings, the license and the floor plans saved on properties.
// Your plan images and PDFs stay in the media library.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwfp_settings' );
delete_option( 'wbw_license_wbw-floor-plans' );
delete_post_meta_by_key( '_wbwfp_plans' );
