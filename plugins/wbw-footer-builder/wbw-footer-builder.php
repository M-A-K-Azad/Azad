<?php
/**
 * Plugin Name:       WBW Footer Builder – Above Footer, Primary Footer & Below Footer for Any Theme
 * Plugin URI:        https://webbuilderwordpress.com/wbw-footer-builder-plugin/
 * Description:       Build a complete footer for any theme: an above-footer row (brand introduction, social icons, highlights, newsletter, promotion), a primary footer (main navigation, services, resources, contact information, useful links) and a below-footer row (copyright, legal links, payment methods, social media). Switch every item on or off, drag to rearrange, use your brand colours. Replaces the theme's footer. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-footer-builder
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWFB_VERSION', '1.0.0' );
define( 'WBWFB_SLUG', 'wbw-footer-builder' );
define( 'WBWFB_FILE', __FILE__ );
define( 'WBWFB_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWFB_URL', plugin_dir_url( __FILE__ ) );

require_once WBWFB_DIR . 'inc/class-wbw-license-client.php';
require_once WBWFB_DIR . 'includes/class-wbwfb-icons.php';
require_once WBWFB_DIR . 'includes/class-wbwfb-settings.php';
require_once WBWFB_DIR . 'includes/class-wbwfb-render.php';
require_once WBWFB_DIR . 'includes/class-wbwfb-takeover.php';
require_once WBWFB_DIR . 'includes/class-wbwfb-newsletter.php';
require_once WBWFB_DIR . 'includes/class-wbwfb-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWFB_SLUG,
		'name' => 'WBW Footer Builder',
		'type' => 'plugin',
	)
);

/**
 * True while the free WBW key is active (or inside its grace period).
 * Without it the primary footer and the below-footer row keep working, so the
 * site never loses its links and copyright; the above-footer row pauses until renewal.
 */
function wbwfb_licensed() {
	return (bool) apply_filters( 'wbwfb_licensed', WBW_License_Client::is_active( WBWFB_SLUG ) );
}

/** Menu locations, so Appearance → Menus also appears in block themes. */
function wbwfb_menus() {
	register_nav_menus(
		array(
			'wbwfb-main'  => __( 'WBW Footer – main navigation', 'wbw-footer-builder' ),
			'wbwfb-legal' => __( 'WBW Footer – legal links', 'wbw-footer-builder' ),
		)
	);
}
add_action( 'after_setup_theme', 'wbwfb_menus', 20 );

/** After activation: open the builder once, where the on/off switch explains the takeover. */
function wbwfb_activate() {
	set_transient( 'wbwfb_welcome', 1, 5 * MINUTE_IN_SECONDS );
}
register_activation_hook( __FILE__, 'wbwfb_activate' );

function wbwfb_welcome_redirect() {
	if ( ! get_transient( 'wbwfb_welcome' ) || wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	delete_transient( 'wbwfb_welcome' );
	if ( current_user_can( 'manage_options' ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . WBWFB_Admin::PAGE . '&welcome=1' ) );
		exit;
	}
}
add_action( 'admin_init', 'wbwfb_welcome_redirect' );

function wbwfb_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . WBWFB_Admin::PAGE ) ) . '">' . esc_html__( 'Build footer', 'wbw-footer-builder' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'wbwfb_action_links' );

WBWFB_Render::init();
WBWFB_Takeover::init();
WBWFB_Newsletter::init();
WBWFB_Admin::init();
