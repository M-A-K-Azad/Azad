<?php
/**
 * Plugin Name:       QQ_TITLE
 * Plugin URI:        https://webbuilderwordpress.com/wbw-qq-slug-plugin/
 * Description:       QQ_DESC Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           QQ_VERSION
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-qq-slug
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWQQ_VERSION', 'QQ_VERSION' );
define( 'WBWQQ_SLUG', 'wbw-qq-slug' );
define( 'WBWQQ_FILE', __FILE__ );
define( 'WBWQQ_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWQQ_URL', plugin_dir_url( __FILE__ ) );

require_once WBWQQ_DIR . 'inc/class-wbw-license-client.php';
QQ_REQUIRES

WBW_License_Client::register(
	array(
		'slug' => WBWQQ_SLUG,
		'name' => 'QQ_NAME',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the plugin is switched off; nothing is deleted. */
function wbwqq_licensed() {
	return WBW_License_Client::is_active( WBWQQ_SLUG );
}

if ( wbwqq_licensed() ) {
QQ_INITS
} else {
	if ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
		WBW_License_Client::lock_down( WBWQQ_SLUG, array( 'shortcodes' => array( QQ_TAGS ) ) );
	} else {
		// Another WBW plugin loaded an older license client first: still hide the raw shortcodes.
		foreach ( array( QQ_TAGS ) as $wbwqq_tag ) {
			add_shortcode( $wbwqq_tag, '__return_empty_string' );
		}
	}
	if ( get_option( 'wbwqq_rules' ) ) {
		// The addresses of this plugin's pages come back with a new key.
		delete_option( 'wbwqq_rules' );
		add_action( 'wp_loaded', 'flush_rewrite_rules' );
	}
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwqq_rules' );
		wp_clear_scheduled_hook( 'wbwqq_cron' );
		flush_rewrite_rules();
	}
);
