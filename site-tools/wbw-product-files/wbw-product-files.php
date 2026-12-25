<?php
/**
 * Plugin Name: WBW Product Files
 * Description: Serves the download ZIPs of every WebBuilderWordPress theme and plugin at /downloads/{name}.zip and counts downloads. Replaces the separate file plugins. Install only on webbuilderwordpress.com.
 * Version: 1.0.25
 * Author: WebBuilderWordPress
 * Plugin URI: https://webbuilderwordpress.com/free-plugins/
 * Requires PHP: 7.4
 * License: GPLv2 or later
 */

defined( 'ABSPATH' ) || exit;

// Run as early as possible so older download plugins cannot serve stale copies first.
add_action( 'plugins_loaded', 'wbw_pf_serve', PHP_INT_MIN );

/**
 * Streams /downloads/{name}.zip from this plugin's files folder, if the file exists here.
 * Unknown names fall through to any other downloads plugin.
 */
function wbw_pf_serve() {
	if ( empty( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( $home && '/' !== $home && 0 === strpos( $path, rtrim( $home, '/' ) ) ) {
		$path = substr( $path, strlen( rtrim( $home, '/' ) ) );
	}
	if ( ! preg_match( '#^/downloads/(wbw-[a-z0-9-]+)\.zip$#', $path, $m ) ) {
		return;
	}
	$file = __DIR__ . '/files/' . $m[1] . '.zip';
	if ( ! is_readable( $file ) ) {
		return;
	}
	$counts          = get_option( 'wbw_pf_downloads', array() );
	$counts          = is_array( $counts ) ? $counts : array();
	$counts[ $m[1] ] = ( isset( $counts[ $m[1] ] ) ? (int) $counts[ $m[1] ] : 0 ) + 1;
	update_option( 'wbw_pf_downloads', $counts, false );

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
