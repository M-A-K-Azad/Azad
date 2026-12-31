<?php
/**
 * Plugin Name:       WBW Header Footer Builder for Elementor
 * Plugin URI:        https://webbuilderwordpress.com/wbw-header-footer-builder-plugin/
 * Description:       Design headers, footers and announcement bars with Elementor: as many templates as you want, rules for pages, visitors, devices and dates, sticky and transparent headers, a menu for phones, mega menus and seven widgets. Works with Elementor's free version. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.1
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-header-footer-builder
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  elementor
 *
 * @package WBWHeaderFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWHF_VERSION', '1.0.1' );
define( 'WBWHF_SLUG', 'wbw-header-footer-builder' );
define( 'WBWHF_FILE', __FILE__ );
define( 'WBWHF_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWHF_URL', plugin_dir_url( __FILE__ ) );

require_once WBWHF_DIR . 'inc/class-wbw-license-client.php';
require_once WBWHF_DIR . 'includes/class-wbwhf-templates.php';
require_once WBWHF_DIR . 'includes/class-wbwhf-rules.php';
require_once WBWHF_DIR . 'includes/class-wbwhf-menu.php';
require_once WBWHF_DIR . 'includes/class-wbwhf-front.php';

WBW_License_Client::register(
	array(
		'slug' => WBWHF_SLUG,
		'name' => 'WBW Header Footer Builder',
		'type' => 'plugin',
	)
);

/** True while this plugin's WBW license key is valid. Without it the header and footer of the theme are shown. */
function wbwhf_licensed() {
	return WBW_License_Client::is_active( WBWHF_SLUG );
}

// The orders and the cart of WooCommerce are never touched.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WBWHF_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WBWHF_FILE, true );
		}
	}
);

// Opens Appearance > Menus in block themes too. The menu widget works with these menus.
add_action(
	'after_setup_theme',
	static function () {
		if ( wbwhf_licensed() ) {
			register_nav_menus( array( 'wbwhf' => 'WBW Header Footer Builder' ) );
		}
	},
	20
);

/**
 * Elementor keeps finished pages for a day. When widgets come or go (key, new version), these copies must be made again.
 *
 * @param string $state What can be shown now.
 */
function wbwhf_refresh( $state ) {
	if ( get_option( 'wbwhf_state' ) === $state ) {
		return;
	}
	update_option( 'wbwhf_state', $state );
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
		delete_option( 'wbwhf_state' );
	}
);

// On init, because the texts of the settings can be translated from then on.
add_action(
	'init',
	static function () {
		$ready = wbwhf_licensed() && did_action( 'elementor/loaded' );
		WBWHF_Templates::register( $ready );
		if ( ! wbwhf_licensed() ) {
			WBW_License_Client::lock_down( WBWHF_SLUG, array( 'shortcodes' => array( 'wbw_template' ) ) );
			wbwhf_refresh( 'locked' );
			return;
		}
		if ( ! $ready ) {
			add_shortcode( 'wbw_template', '__return_empty_string' );
			add_action(
				'admin_notices',
				static function () {
					if ( current_user_can( 'activate_plugins' ) ) {
						echo '<div class="notice notice-error"><p>' . esc_html__( 'WBW Header Footer Builder needs Elementor (the free version is enough). Install and activate Elementor to use it. Until then your theme shows its own header and footer.', 'wbw-header-footer-builder' ) . '</p></div>';
					}
				}
			);
			return;
		}
		WBWHF_Menu::init();
		WBWHF_Front::init();
		wbwhf_refresh( WBWHF_VERSION );
		if ( is_admin() ) {
			require_once WBWHF_DIR . 'includes/class-wbwhf-designs.php';
			require_once WBWHF_DIR . 'includes/class-wbwhf-admin.php';
			WBWHF_Admin::init();
		}
		add_action(
			'elementor/elements/categories_registered',
			static function ( $manager ) {
				$manager->add_category( 'wbwhf', array( 'title' => __( 'WBW Header & Footer', 'wbw-header-footer-builder' ), 'icon' => 'eicon-header' ) );
			}
		);
		add_action(
			'elementor/widgets/register',
			static function ( $manager ) {
				require_once WBWHF_DIR . 'includes/class-wbwhf-widgets.php';
				foreach ( WBWHF_Widget::all() as $class ) {
					$manager->register( new $class() );
				}
			}
		);
	},
	1
);
