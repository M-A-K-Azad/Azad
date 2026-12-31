<?php
/**
 * Plugin Name:       WBW Bolt Pattern Finder – Lug Count, Bolt Circle and PCD Reference
 * Plugin URI:        https://webbuilderwordpress.com/wbw-bolt-pattern-finder-plugin/
 * Description:       Find and explain wheel bolt patterns such as 5x114.3 on automotive websites: lug count, bolt circle diameter in mm and inches, a drawing, a measuring guide and your own searchable reference list. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-bolt-pattern-finder
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWBoltPattern
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWBP_VERSION', '1.0.0' );
define( 'WBWBP_SLUG', 'wbw-bolt-pattern-finder' );
define( 'WBWBP_FILE', __FILE__ );
define( 'WBWBP_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWBP_URL', plugin_dir_url( __FILE__ ) );

require_once WBWBP_DIR . 'inc/class-wbw-license-client.php';
require_once WBWBP_DIR . 'includes/class-wbwbp-core.php';
require_once WBWBP_DIR . 'includes/class-wbwbp-settings.php';

WBW_License_Client::register(
	array(
		'slug' => WBWBP_SLUG,
		'name' => 'WBW Bolt Pattern Finder',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. */
function wbwbp_licensed() {
	return WBW_License_Client::is_active( WBWBP_SLUG );
}

if ( wbwbp_licensed() ) {
	WBWBP_Core::init();
	WBWBP_Settings::init();
} elseif ( method_exists( 'WBW_License_Client', 'lock_down' ) ) {
	WBW_License_Client::lock_down( WBWBP_SLUG, array( 'shortcodes' => array( WBWBP_Core::SHORTCODE ) ) );
} else {
	// Another WBW plugin loaded an older license client first: still hide the raw shortcode.
	add_shortcode( WBWBP_Core::SHORTCODE, '__return_empty_string' );
}
