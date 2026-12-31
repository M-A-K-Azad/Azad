<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them. Templates made in Elementor belong to Elementor and always stay.
 *
 * @package WBWAdvancedContent
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wbwac_state' );

$wbwac_options = get_option( 'wbwac_options', array() );
if ( is_array( $wbwac_options ) && ! empty( $wbwac_options['delete_data'] ) ) {
	delete_option( 'wbwac_options' );
	delete_option( 'wbw_license_wbw-advanced-content' );
}
