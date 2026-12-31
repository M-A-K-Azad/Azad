<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them. Templates made in Elementor belong to Elementor and always stay.
 *
 * @package WBWAdvancedForms
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wbwaf_state' );

$wbwaf_options = get_option( 'wbwaf_options', array() );
if ( is_array( $wbwaf_options ) && ! empty( $wbwaf_options['delete_data'] ) ) {
	delete_option( 'wbwaf_options' );
	global $wpdb;
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wbwaf_entries, {$wpdb->prefix}wbwaf_stats" ); // phpcs:ignore WordPress.DB
	$wbwaf_dir = get_option( 'wbwaf_dir' );
	$wbwaf_up  = wp_upload_dir( null, false );
	if ( is_string( $wbwaf_dir ) && preg_match( '/^wbwaf-[a-f0-9]{24}$/', $wbwaf_dir ) && is_dir( $wbwaf_up['basedir'] . '/' . $wbwaf_dir ) ) {
		foreach ( (array) glob( $wbwaf_up['basedir'] . '/' . $wbwaf_dir . '/{,.}*', GLOB_BRACE ) as $wbwaf_f ) {
			if ( is_file( $wbwaf_f ) ) {
				wp_delete_file( $wbwaf_f );
			}
		}
		rmdir( $wbwaf_up['basedir'] . '/' . $wbwaf_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	delete_option( 'wbwaf_dir' );
	delete_option( 'wbwaf_db' );
	wp_clear_scheduled_hook( 'wbwaf_daily' );
	delete_option( 'wbw_license_wbw-advanced-forms' );
}
