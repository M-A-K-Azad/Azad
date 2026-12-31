<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings, answers in orders and uploaded files are kept unless the owner chose to delete them.
 *
 * @package WBWCheckoutFieldEditor
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wbwcf_options = get_option( 'wbwcf_options', array() );
if ( is_array( $wbwcf_options ) && ! empty( $wbwcf_options['delete_data'] ) ) {
	global $wpdb;
	$wbwcf_like = $wpdb->esc_like( '_wbwcf' ) . '%';
	$wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->postmeta WHERE meta_key LIKE %s", $wbwcf_like ) ); // phpcs:ignore WordPress.DB
	$wbwcf_table = $wpdb->prefix . 'wc_orders_meta';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wbwcf_table ) ) ) ) { // phpcs:ignore WordPress.DB
		$wpdb->query( $wpdb->prepare( "DELETE FROM $wbwcf_table WHERE meta_key LIKE %s", $wbwcf_like ) ); // phpcs:ignore WordPress.DB
	}
	delete_metadata( 'user', 0, 'wbwcf_answers', '', true );

	// Only the plugin's own folder, whose name was made at random when the first file came in.
	$wbwcf_dir = (string) get_option( 'wbwcf_dir', '' );
	if ( preg_match( '/^wbwcf-[a-z0-9]{20}$/', $wbwcf_dir ) ) {
		$wbwcf_up   = wp_upload_dir( null, false );
		$wbwcf_path = trailingslashit( $wbwcf_up['basedir'] ) . $wbwcf_dir;
		foreach ( array_merge( (array) glob( $wbwcf_path . '/*' ), array( $wbwcf_path . '/.htaccess' ) ) as $wbwcf_one ) {
			if ( is_file( $wbwcf_one ) ) {
				wp_delete_file( $wbwcf_one );
			}
		}
		if ( is_dir( $wbwcf_path ) ) {
			rmdir( $wbwcf_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}
	foreach ( array( 'wbwcf_options', 'wbwcf_fields', 'wbwcf_dir', 'wbw_license_wbw-checkout-field-editor' ) as $wbwcf_key ) {
		delete_option( $wbwcf_key );
	}
	$wpdb->query( $wpdb->prepare( "DELETE FROM $wpdb->options WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_wbwcf_' ) . '%', $wpdb->esc_like( '_transient_timeout_wbwcf_' ) . '%' ) ); // phpcs:ignore WordPress.DB
	wp_clear_scheduled_hook( 'wbwcf_clean' );
	wp_cache_flush();
}
