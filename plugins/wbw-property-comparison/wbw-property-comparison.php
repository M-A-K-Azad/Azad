<?php
/**
 * Plugin Name:       WBW Property Comparison – Compare Properties
 * Plugin URI:        https://webbuilderwordpress.com/wbw-property-comparison-plugin/
 * Description:       Compare 2 to 4 properties side by side: price, price per unit, size, bedrooms, bathrooms, amenities and more, with best-value highlights, "show only differences", a floating compare bar and a mobile-friendly table. Needs WBW Property Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-property-comparison
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWPropertyComparison
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWCMP_VERSION', '1.0.0' );
define( 'WBWCMP_SLUG', 'wbw-property-comparison' );
define( 'WBWCMP_FILE', __FILE__ );
define( 'WBWCMP_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWCMP_URL', plugin_dir_url( __FILE__ ) );

require_once WBWCMP_DIR . 'inc/class-wbw-license-client.php';
require_once WBWCMP_DIR . 'includes/class-wbwcmp-core.php';
require_once WBWCMP_DIR . 'includes/class-wbwcmp-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWCMP_SLUG,
		'name' => 'WBW Property Comparison',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too. Otherwise the plugin is disabled.
 */
function wbwcmp_licensed() {
	return WBW_License_Client::is_active( WBWCMP_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

if ( wbwcmp_licensed() ) {
	WBWCMP_Core::init();
	WBWCMP_Settings::init();
} else {
	WBW_License_Client::lock_down(
		WBWCMP_SLUG,
		array(
			'shortcodes' => array( 'wbw_property_compare', 'wbw_compare_button' ),
			'reason'     => WBW_License_Client::is_active( WBWCMP_SLUG ) ? 'WBW Property Comparison is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-property-comparison', false, dirname( plugin_basename( WBWCMP_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( defined( 'WBWPM_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Property Comparison needs the free WBW Property Manager plugin – visitors compare the properties you add there.', 'wbw-property-comparison' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-comparison' ) . '</a></p></div>';
	}
);
