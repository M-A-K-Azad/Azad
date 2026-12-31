<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them. Templates made in Elementor belong to Elementor and always stay.
 *
 * @package WBWMegaMenu
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wbwmm_state' );

$wbwmm_options = get_option( 'wbwmm_options', array() );
if ( is_array( $wbwmm_options ) && ! empty( $wbwmm_options['delete_data'] ) ) {
	delete_option( 'wbwmm_options' );
	delete_post_meta_by_key( '_wbwmm_item' );
	delete_option( 'wbw_license_wbw-mega-menu' );
}
