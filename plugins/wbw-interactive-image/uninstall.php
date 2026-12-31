<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them. Templates made in Elementor belong to Elementor and always stay.
 *
 * @package WBWInteractiveImage
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wbwii_state' );

$wbwii_options = get_option( 'wbwii_options', array() );
if ( is_array( $wbwii_options ) && ! empty( $wbwii_options['delete_data'] ) ) {
	delete_option( 'wbwii_options' );
	delete_option( 'wbw_license_wbw-interactive-image' );
}
