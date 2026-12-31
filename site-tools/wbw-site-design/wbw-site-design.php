<?php
/**
 * Plugin Name:       WBW Site Design
 * Description:       Landing-page design for webbuilderwordpress.com: branded featured images for every post (automatic, also for new posts), 4-column desktop / 2-column mobile grids for the blog, product cards, plugin categories with a plugin finder, and the results of the site search. Install only on webbuilderwordpress.com.
 * Version:           1.1.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            WebBuilderWordPress
 * Plugin URI:        https://webbuilderwordpress.com/
 * License:           GPLv2 or later
 * Text Domain:       wbw-site-design
 *
 * @package WBW_Site_Design
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWSD_VERSION', '1.1.0' );
define( 'WBWSD_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWSD_URL', plugin_dir_url( __FILE__ ) );

require_once WBWSD_DIR . 'includes/class-wbwsd-thumbs.php';
require_once WBWSD_DIR . 'includes/class-wbwsd-catalog.php';
require_once WBWSD_DIR . 'includes/class-wbwsd-grid.php';
require_once WBWSD_DIR . 'includes/class-wbwsd-search.php';
require_once WBWSD_DIR . 'includes/class-wbwsd-admin.php';

WBWSD_Thumbs::init();
WBWSD_Catalog::init();
WBWSD_Grid::init();
WBWSD_Search::init();
WBWSD_Admin::init();

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( WBWSD_Thumbs::CRON );
	}
);
