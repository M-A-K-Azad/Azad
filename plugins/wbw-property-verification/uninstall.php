<?php
/**
 * Remove WBW Property Verification data, including all private documents.
 *
 * @package WBWVerification
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$name = get_option( 'wbwpv_dir' );
if ( $name && 0 === strpos( $name, 'wbwpv-private-' ) ) {
	$up  = wp_upload_dir( null, false );
	$dir = trailingslashit( $up['basedir'] ) . $name;
	if ( is_dir( $dir ) ) {
		foreach ( (array) glob( $dir . '/*.dat' ) as $f ) {
			$size = (int) filesize( $f );
			$fh   = fopen( $f, 'r+b' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( $fh ) {
				for ( $left = $size; $left > 0; $left -= 65536 ) {
					fwrite( $fh, random_bytes( min( 65536, $left ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
				}
				fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
			wp_delete_file( $f );
		}
		foreach ( array( '.htaccess', 'web.config', 'index.php' ) as $f ) {
			wp_delete_file( $dir . '/' . $f );
		}
		@rmdir( $dir ); // phpcs:ignore
	}
}
$ids = get_posts( array( 'post_type' => 'wbw_verification', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) );
foreach ( $ids as $id ) {
	wp_delete_post( $id, true );
}
// Verified flags set by this plugin stay on properties and agents (they were decisions of your team); only its own records go.
$wpdb->delete( $wpdb->postmeta, array( 'meta_key' => '_wbwpv_verified' ) ); // phpcs:ignore WordPress.DB
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => '_wbwpv_verified' ) ); // phpcs:ignore WordPress.DB
foreach ( array( 'wbwpv_settings', 'wbwpv_dir', 'wbw_license_wbw-property-verification' ) as $o ) {
	delete_option( $o );
}
foreach ( wp_roles()->role_objects as $role ) {
	$role->remove_cap( 'wbwpv_review' );
}
wp_clear_scheduled_hook( 'wbwpv_daily' );
