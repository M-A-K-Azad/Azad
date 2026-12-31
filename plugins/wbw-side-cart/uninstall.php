<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Settings and the license key are kept unless the owner chose to delete them.
 *
 * @package WBWSideCart
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
// Remembered "bought together" lists are only a cache.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_wbwflc\_%' OR option_name LIKE '\_transient\_timeout\_wbwflc\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

$wbwflc_options = get_option( 'wbwflc_options', array() );
if ( is_array( $wbwflc_options ) && ! empty( $wbwflc_options['delete_data'] ) ) {
	delete_option( 'wbwflc_options' );
	delete_option( 'wbw_license_wbw-side-cart' );
}
