<?php
/**
 * Plugin Name:       WBW Product Size Chart for WooCommerce
 * Plugin URI:        https://webbuilderwordpress.com/wbw-size-chart-plugin/
 * Description:       Size guides for your products: a table editor with live preview, ready-made charts for clothing and shoes, cm and inches, country size systems, measuring drawings, popup, side panel or product tab, rules for categories and an Elementor widget. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-size-chart
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 *
 * @package WBWSizeChart
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWSZ_VERSION', '1.0.0' );
define( 'WBWSZ_SLUG', 'wbw-size-chart' );
define( 'WBWSZ_FILE', __FILE__ );
define( 'WBWSZ_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWSZ_URL', plugin_dir_url( __FILE__ ) );

require_once WBWSZ_DIR . 'inc/class-wbw-license-client.php';
require_once WBWSZ_DIR . 'includes/class-wbwsz-options.php';
require_once WBWSZ_DIR . 'includes/class-wbwsz-figures.php';
require_once WBWSZ_DIR . 'includes/class-wbwsz-charts.php';
require_once WBWSZ_DIR . 'includes/class-wbwsz-view.php';
require_once WBWSZ_DIR . 'includes/class-wbwsz-front.php';

WBW_License_Client::register(
	array(
		'slug' => WBWSZ_SLUG,
		'name' => 'WBW Size Chart',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it no size chart is shown. */
function wbwsz_licensed() {
	return WBW_License_Client::is_active( WBWSZ_SLUG );
}

// Orders and the cart are never touched.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WBWSZ_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WBWSZ_FILE, true );
		}
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		WBWSZ_Charts::register();
		if ( ! wbwsz_licensed() ) {
			WBW_License_Client::lock_down( WBWSZ_SLUG, array( 'shortcodes' => array( 'wbw_size_chart' ) ) );
			return;
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_shortcode( 'wbw_size_chart', '__return_empty_string' );
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Size Chart needs WooCommerce. Install and activate WooCommerce to use it.', 'wbw-size-chart' ) . '</p></div>';
					}
				}
			);
			return;
		}
		WBWSZ_Front::init();
		if ( is_admin() ) {
			require_once WBWSZ_DIR . 'includes/class-wbwsz-templates.php';
			require_once WBWSZ_DIR . 'includes/class-wbwsz-product.php';
			require_once WBWSZ_DIR . 'includes/class-wbwsz-settings.php';
			WBWSZ_Product::init();
			WBWSZ_Settings::init();
		}
		add_action(
			'elementor/widgets/register',
			static function ( $manager ) {
				require_once WBWSZ_DIR . 'includes/class-wbwsz-elementor.php';
				$manager->register( new WBWSZ_Elementor() );
			}
		);
	},
	1
);
