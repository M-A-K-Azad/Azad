<?php
/**
 * Remove WBW Real Estate SEO data.
 *
 * @package WBWSEO
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
foreach ( array( 'wbwseo_settings', 'wbwseo_flush', 'wbw_license_wbw-real-estate-seo' ) as $o ) {
	delete_option( $o );
}
delete_transient( 'wbwseo_noindex_ids' );
$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_wbwseo' ) ); // phpcs:ignore WordPress.DB
$wpdb->delete( $wpdb->termmeta, array( 'meta_key' => '_wbwseo' ) ); // phpcs:ignore WordPress.DB
flush_rewrite_rules( false );
