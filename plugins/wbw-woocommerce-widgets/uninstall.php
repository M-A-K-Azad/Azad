<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them. Templates made in Elementor belong to Elementor and always stay.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wbwew_state' );

$wbwew_options = get_option( 'wbwew_options', array() );
if ( is_array( $wbwew_options ) && ! empty( $wbwew_options['delete_data'] ) ) {
	delete_option( 'wbwew_options' );
	delete_option( 'wbw_license_wbw-woocommerce-widgets' );
}
