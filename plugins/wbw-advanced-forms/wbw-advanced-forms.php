<?php
/**
 * Plugin Name:       WBW Advanced Forms for Elementor
 * Plugin URI:        https://webbuilderwordpress.com/wbw-advanced-forms-plugin/
 * Description:       Forms for Elementor's free version: steps, conditions, file uploads, dates, e-mails, saved submissions, CSV export, webhooks, Google Sheets, HubSpot, Mailchimp and Brevo. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.1
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-advanced-forms
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWAF_VERSION', '1.0.1' );
define( 'WBWAF_SLUG', 'wbw-advanced-forms' );
define( 'WBWAF_FILE', __FILE__ );
define( 'WBWAF_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWAF_URL', plugin_dir_url( __FILE__ ) );

require_once WBWAF_DIR . 'inc/class-wbw-license-client.php';

WBW_License_Client::register(
	array(
		'slug' => WBWAF_SLUG,
		'name' => 'WBW Advanced Forms',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the widgets show nothing. */
function wbwaf_licensed() {
	return WBW_License_Client::is_active( WBWAF_SLUG );
}

/**
 * Elementor keeps finished pages for a day. When widgets come or go (key, switches, new version), these copies must be made again.
 *
 * @param string $state What can be shown now.
 */
function wbwaf_refresh( $state ) {
	if ( get_option( 'wbwaf_state' ) === $state ) {
		return;
	}
	update_option( 'wbwaf_state', $state );
	add_action(
		'wp_loaded',
		static function () {
			if ( class_exists( '\\Elementor\\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
				\Elementor\Plugin::$instance->files_manager->clear_cache();
			}
		}
	);
}

register_deactivation_hook(
	__FILE__,
	static function () {
		delete_option( 'wbwaf_state' );
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		if ( ! wbwaf_licensed() ) {
			WBW_License_Client::lock_down( WBWAF_SLUG, array() );
			wbwaf_refresh( 'locked' );
			return;
		}
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Advanced Forms needs Elementor (the free version is enough). Install and activate it to use the widgets.', 'wbw-advanced-forms' ) . '</p></div>';
					}
				}
			);
			return;
		}
		foreach ( array( 'options', 'fields', 'store', 'spam', 'mail', 'connect', 'send', 'front' ) as $f ) {
			require_once WBWAF_DIR . 'includes/class-wbwaf-' . $f . '.php';
		}
		WBWAF_Front::init();
		wbwaf_refresh( WBWAF_VERSION . implode( ',', WBWAF_Options::get( 'off' ) ) );
		WBWAF_Store::init();
		WBWAF_Send::init();
		if ( is_admin() ) {
			require_once WBWAF_DIR . 'includes/class-wbwaf-kit.php';
			require_once WBWAF_DIR . 'includes/class-wbwaf-designs.php';
			require_once WBWAF_DIR . 'includes/class-wbwaf-screens.php';
			require_once WBWAF_DIR . 'includes/class-wbwaf-admin.php';
			WBWAF_Admin::init();
		}
	},
	1
);
