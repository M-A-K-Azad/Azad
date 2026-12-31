<?php
/**
 * Plugin Name:       WBW Engine Displacement Converter – cc, Liters and Cubic Inches
 * Plugin URI:        https://webbuilderwordpress.com/wbw-engine-displacement-converter-plugin/
 * Description:       Convert engine displacement between cc, liters and cubic inches, or calculate it from bore, stroke and cylinders. With a table of common engine capacities. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-engine-displacement-converter
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWEngineDisplacement
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWED_VERSION', '1.0.0' );
define( 'WBWED_SLUG', 'wbw-engine-displacement-converter' );
define( 'WBWED_FILE', __FILE__ );
define( 'WBWED_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWED_URL', plugin_dir_url( __FILE__ ) );

require_once WBWED_DIR . 'inc/class-wbw-license-client.php';
require_once WBWED_DIR . 'includes/class-wbwed-core.php';
require_once WBWED_DIR . 'includes/class-wbwed-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWED_SLUG,
		'name' => 'WBW Engine Displacement Converter',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwed_licensed() {
	return WBW_License_Client::is_active( WBWED_SLUG );
}

if ( wbwed_licensed() ) {
	WBWED_Core::init();
	WBWED_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWED_SLUG, array( 'shortcodes' => array( WBWED_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWED_Core::SHORTCODE, '__return_empty_string' );
}
