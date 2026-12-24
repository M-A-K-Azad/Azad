<?php
// Runs when the plugin is deleted from the Plugins screen.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'wbwic_settings' );
delete_option( 'wbw_license_wbw-investment-calculator' );
delete_post_meta_by_key( '_wbwic_rent' );
delete_post_meta_by_key( '_wbwic_opex' );
