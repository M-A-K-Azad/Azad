<?php
/**
 * Removes the plugin's table, settings, key and counters.
 *
 * @package WBWAIAssistant
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'wbwai_chats' );
foreach ( array( 'wbwai_settings', 'wbwai_api_key', 'wbwai_db', 'wbwai_usage', 'wbwai_salt', 'wbwai_salt_base', 'wbwai_last_error' ) as $o ) {
	delete_option( $o );
}
delete_transient( 'wbwai_facts' );
wp_clear_scheduled_hook( 'wbwai_daily' );
