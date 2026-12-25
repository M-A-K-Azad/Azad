<?php
/**
 * Removes the settings and the extra location fields of WBW Property Locations.
 * The locations themselves belong to WBW Property Manager and are kept.
 *
 * @package WBWLocations
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
delete_option( 'wbwloc_settings' );
delete_option( 'wbwloc_cache_ver' );
// phpcs:disable WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DELETE FROM {$wpdb->termmeta} WHERE meta_key IN ('wbwloc_level','wbwloc_lat','wbwloc_lng','wbwloc_zoom','wbwloc_popular','wbwloc_order','wbwloc_tagline','wbwloc_seo_title','wbwloc_seo_desc')" );
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_wbwloc\\_%' OR option_name LIKE '\\_transient\\_timeout\\_wbwloc\\_%'" );
// The location photo (wbwloc_image) is kept: WBW Real Estate SEO also uses it.
