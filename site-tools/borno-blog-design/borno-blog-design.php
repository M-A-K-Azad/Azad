<?php
/**
 * Plugin Name:       Borno Blog Design
 * Description:       Blog design for bornostationery.store: card grid (4 columns on desktop, 3 on tablets, 2 on phones), header band, table of contents, reading time and a cover image for every post. Install only on bornostationery.store.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Borno Stationery
 * License:           GPLv2 or later
 *
 * @package Borno_Blog_Design
 */

defined( 'ABSPATH' ) || exit;

define( 'BORNOBD_VERSION', '1.0.0' );
define( 'BORNOBD_DIR', plugin_dir_path( __FILE__ ) );
define( 'BORNOBD_URL', plugin_dir_url( __FILE__ ) );

require_once BORNOBD_DIR . 'includes/class-bornobd-front.php';
require_once BORNOBD_DIR . 'includes/class-bornobd-covers.php';

BornoBD_Front::init();
BornoBD_Covers::init();

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( BornoBD_Covers::CRON );
	}
);
