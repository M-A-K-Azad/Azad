<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them. Templates made in Elementor belong to Elementor and always stay.
 *
 * @package WBWPricingTable
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wbwpt_state' );

$wbwpt_options = get_option( 'wbwpt_options', array() );
if ( is_array( $wbwpt_options ) && ! empty( $wbwpt_options['delete_data'] ) ) {
	delete_option( 'wbwpt_options' );
	delete_option( 'wbw_license_wbw-pricing-table' );
}
