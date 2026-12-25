<?php
/**
 * Plugin Name:       Borno Store Design
 * Description:       Store and blog design for bornostationery.store. The homepage, header, footer and blog intro are Elementor layouts you can edit. Restore the old design at any time under Appearance > Borno Design. Install only on bornostationery.store.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  elementor, woocommerce
 * Author:            Borno Stationery
 * License:           GPLv2 or later
 *
 * @package Borno_Store_Design
 */

defined( 'ABSPATH' ) || exit;

define( 'BSD_VERSION', '1.0.0' );
define( 'BSD_FILE', __FILE__ );
define( 'BSD_DIR', plugin_dir_path( __FILE__ ) );
define( 'BSD_URL', plugin_dir_url( __FILE__ ) );

/** Set to true in the release that goes live: the design is then published once, on update. */
define( 'BSD_PUBLISH_ON_UPDATE', false );

require_once BSD_DIR . 'includes/helpers.php';
require_once BSD_DIR . 'includes/class-bsd-switch.php';
require_once BSD_DIR . 'includes/class-bsd-layouts.php';
require_once BSD_DIR . 'includes/class-bsd-front.php';
require_once BSD_DIR . 'includes/class-bsd-text.php';
require_once BSD_DIR . 'includes/class-bsd-admin.php';

add_action(
	'plugins_loaded',
	static function () {
		if ( ! did_action( 'elementor/loaded' ) || ! class_exists( 'WooCommerce' ) ) {
			return; // Without them the site keeps its old design.
		}
		BSD_Switch::init();
		BSD_Front::init();
		BSD_Text::init();
		BSD_Admin::init();
		add_action(
			'elementor/widgets/register',
			static function ( $manager ) {
				require_once BSD_DIR . 'includes/widgets.php';
				foreach ( array( 'Search', 'Tools', 'Menu', 'Products', 'Categories', 'Posts', 'Topics', 'Newsletter' ) as $name ) {
					$class = 'BSD_Widget_' . $name;
					$manager->register( new $class() );
				}
			}
		);
		add_action(
			'elementor/elements/categories_registered',
			static function ( $manager ) {
				$manager->add_category( 'borno', array( 'title' => 'Borno Store' ) );
			}
		);
	},
	20
);

register_deactivation_hook( __FILE__, array( 'BSD_Switch', 'on_deactivate' ) );
