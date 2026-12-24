<?php
/**
 * Plugin Name: WBW Real Estate Files
 * Description: Serves the download ZIPs of the WBW Real Estate plugins (Property Manager, Search and Filter, Listings, Details Pro) at /downloads/{name}.zip. Install only on webbuilderwordpress.com.
 * Version: 1.0.0
 * Author: WebBuilderWordPress
 * Plugin URI: https://webbuilderwordpress.com/free-plugins/
 * Requires PHP: 7.4
 * License: GPLv2 or later
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'wbw_ref_serve', 0 );

/**
 * Streams /downloads/wbw-property-*.zip from this plugin's files folder.
 */
function wbw_ref_serve() {
	if ( empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( $home && 0 === strpos( $path, rtrim( $home, '/' ) ) ) {
		$path = substr( $path, strlen( rtrim( $home, '/' ) ) );
	}
	if ( ! preg_match( '#^/downloads/(wbw-property-(?:manager|search|listings|details))\.zip$#', $path, $m ) ) {
		return;
	}
	$file = __DIR__ . '/files/' . $m[1] . '.zip';
	if ( ! is_readable( $file ) ) {
		return;
	}
	$counts          = get_option( 'wbw_ref_downloads', array() );
	$counts          = is_array( $counts ) ? $counts : array();
	$counts[ $m[1] ] = ( isset( $counts[ $m[1] ] ) ? (int) $counts[ $m[1] ] : 0 ) + 1;
	update_option( 'wbw_ref_downloads', $counts, false );

	nocache_headers();
	header( 'Content-Type: application/zip' );
	header( 'Content-Disposition: attachment; filename="' . $m[1] . '.zip"' );
	header( 'Content-Length: ' . filesize( $file ) );
	header( 'X-Content-Type-Options: nosniff' );
	while ( ob_get_level() ) {
		ob_end_clean();
	}
	readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}
