<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings, colours, pictures and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWVariationSwatches
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwsw_options = get_option( 'wbwsw_options', array() );
if ( is_array( $wbwsw_options ) && ! empty( $wbwsw_options['delete_data'] ) ) {
	foreach ( array( 'wbwsw_color', 'wbwsw_color2', 'wbwsw_image', 'wbwsw_show' ) as $wbwsw_key ) {
		delete_metadata( 'term', 0, $wbwsw_key, '', true );
	}
	delete_post_meta_by_key( '_wbwsw' );
	delete_post_meta_by_key( '_wbwsw_gallery' );
	delete_option( 'wbwsw_options' );
	delete_option( 'wbwsw_types' );
	delete_option( 'wbw_license_wbw-variation-swatches' );
}
