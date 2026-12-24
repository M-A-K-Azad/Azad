<?php
/**
 * Plugin Name:       WBW Header Builder – Top Bar, Main Header & Below Header for Any Theme
 * Plugin URI:        https://webbuilderwordpress.com/wbw-header-builder-plugin/
 * Description:       Build a complete header for any theme: a top bar (social icons, phone, email, scrolling announcement, account, wishlist, cart), a main header (logo, menu, search, account, wishlist, cart, Get a Quote) and a below-header row (search bar, categories). Switch every item on or off, drag to rearrange, use your brand colours. Replaces the theme's header. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.2.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-header-builder
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWHeaderBuilder
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWHB_VERSION', '1.2.0' );
define( 'WBWHB_SLUG', 'wbw-header-builder' );
define( 'WBWHB_FILE', __FILE__ );
define( 'WBWHB_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWHB_URL', plugin_dir_url( __FILE__ ) );

require_once WBWHB_DIR . 'inc/class-wbw-license-client.php';
require_once WBWHB_DIR . 'includes/class-wbwhb-icons.php';
require_once WBWHB_DIR . 'includes/class-wbwhb-settings.php';
require_once WBWHB_DIR . 'includes/class-wbwhb-render.php';
require_once WBWHB_DIR . 'includes/class-wbwhb-takeover.php';
require_once WBWHB_DIR . 'includes/class-wbwhb-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWHB_SLUG,
		'name' => 'WBW Header Builder',
		'type' => 'plugin',
	)
);

/**
 * True while the WBW license key is valid. When it is not, WBW Header Builder is
 * disabled: it outputs nothing and your theme's own header comes back until a
 * new key is added. Your settings are kept.
 */
function wbwhb_licensed() {
	return (bool) apply_filters( 'wbwhb_licensed', WBW_License_Client::is_active( WBWHB_SLUG ) );
}

/** Menu locations, so Appearance → Menus also appears in block themes. */
function wbwhb_menus() {
	register_nav_menus(
		array(
			'wbwhb-primary' => __( 'WBW Header – main menu', 'wbw-header-builder' ),
			'wbwhb-top'     => __( 'WBW Header – top bar menu', 'wbw-header-builder' ),
			'wbwhb-bottom'  => __( 'WBW Header – below header menu', 'wbw-header-builder' ),
		)
	);
}
add_action( 'after_setup_theme', 'wbwhb_menus', 20 );

/** After activation: open the builder once, where the on/off switch explains the takeover. */
function wbwhb_activate() {
	set_transient( 'wbwhb_welcome', 1, 5 * MINUTE_IN_SECONDS );
}
register_activation_hook( __FILE__, 'wbwhb_activate' );

function wbwhb_welcome_redirect() {
	if ( ! get_transient( 'wbwhb_welcome' ) || wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	delete_transient( 'wbwhb_welcome' );
	if ( current_user_can( 'manage_options' ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . WBWHB_Admin::PAGE . '&welcome=1' ) );
		exit;
	}
}
add_action( 'admin_init', 'wbwhb_welcome_redirect' );

function wbwhb_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . WBWHB_Admin::PAGE ) ) . '">' . esc_html__( 'Build header', 'wbw-header-builder' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'wbwhb_action_links' );

if ( wbwhb_licensed() ) {
	WBWHB_Render::init();
	WBWHB_Takeover::init();
}
WBWHB_Admin::init();
