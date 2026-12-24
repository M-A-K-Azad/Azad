<?php
/**
 * Plugin Name:       WBW Real Estate Reviews
 * Plugin URI:        https://webbuilderwordpress.com/wbw-reviews-plugin/
 * Description:       Star ratings and written reviews for real estate agents and agencies: verified clients, review forms, admin approval, edit and delete, reporting, agent replies, averages, sorting, carousels and testimonials. Works with WBW Agent and Agency Manager. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-reviews
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWReviews
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWRV_VERSION', '1.0.0' );
define( 'WBWRV_SLUG', 'wbw-reviews' );
define( 'WBWRV_FILE', __FILE__ );
define( 'WBWRV_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWRV_URL', plugin_dir_url( __FILE__ ) );

require_once WBWRV_DIR . 'inc/class-wbw-license-client.php';
require_once WBWRV_DIR . 'includes/class-wbwrv-db.php';
require_once WBWRV_DIR . 'includes/class-wbwrv-front.php';
require_once WBWRV_DIR . 'includes/class-wbwrv-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWRV_SLUG,
		'name' => 'WBW Real Estate Reviews',
		'type' => 'plugin',
	)
);

register_activation_hook( __FILE__, array( 'WBWRV_DB', 'install' ) );

/** True while this plugin's WBW license key is valid. */
function wbwrv_licensed() {
	return WBW_License_Client::is_active( WBWRV_SLUG );
}

add_action( 'plugins_loaded', array( 'WBWRV_DB', 'maybe_upgrade' ) );

if ( wbwrv_licensed() ) {
	WBWRV_Front::init();
	WBWRV_Admin::init();
} else {
	WBW_License_Client::lock_down( WBWRV_SLUG, array( 'shortcodes' => array( 'wbw_agent_reviews', 'wbw_agency_reviews', 'wbw_review_form', 'wbw_testimonials' ) ) );
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-reviews', false, dirname( plugin_basename( WBWRV_FILE ) ) . '/languages' );
	}
);
