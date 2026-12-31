<?php
/**
 * Plugin Name:       WBW Real Estate Membership – Plans for Agents and Owners
 * Plugin URI:        https://webbuilderwordpress.com/wbw-membership-plugin/
 * Description:       Membership plans for real estate sites: Free, Basic, Professional, Premium and Custom plans with listing limits, featured listings, listing duration, photo limits, agents per agency, verified badge and instant publishing. Subscriptions with renewal, upgrade, downgrade, expiry, 5-day reminders, history and a member dashboard. Paid with WBW Real Estate Payments. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-membership
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWMembership
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWMEM_VERSION', '1.0.0' );
define( 'WBWMEM_SLUG', 'wbw-membership' );
define( 'WBWMEM_FILE', __FILE__ );
define( 'WBWMEM_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWMEM_URL', plugin_dir_url( __FILE__ ) );

require_once WBWMEM_DIR . 'inc/class-wbw-license-client.php';
require_once WBWMEM_DIR . 'includes/class-wbwmem-plans.php';
require_once WBWMEM_DIR . 'includes/class-wbwmem-subs.php';
require_once WBWMEM_DIR . 'includes/class-wbwmem-limits.php';
require_once WBWMEM_DIR . 'includes/class-wbwmem-front.php';
require_once WBWMEM_DIR . 'includes/class-wbwmem-admin.php';

WBW_License_Client::register(
	array(
		'slug' => WBWMEM_SLUG,
		'name' => 'WBW Real Estate Membership',
		'type' => 'plugin',
	)
);

/**
 * True while this plugin's WBW license key is valid AND WBW Property Manager
 * (which it needs) is licensed too.
 */
function wbwmem_licensed() {
	return WBW_License_Client::is_active( WBWMEM_SLUG ) && WBW_License_Client::is_active( 'wbw-property-manager' );
}

/** The plan a user is on now (the free plan when they have no paid plan). */
function wbw_membership_plan( $user_id = 0 ) {
	return class_exists( 'WBWMEM_Subs' ) && wbwmem_licensed() ? WBWMEM_Subs::plan_of( $user_id ? $user_id : get_current_user_id() ) : null;
}

/** One limit of the user's plan: listings, featured, duration, photos, agents (0 = no limit). */
function wbw_membership_limit( $user_id, $key ) {
	$p = wbw_membership_plan( $user_id );
	return $p ? (int) ( $p[ $key ] ?? 0 ) : 0;
}

register_activation_hook( WBWMEM_FILE, array( 'WBWMEM_Subs', 'install' ) );
register_deactivation_hook( WBWMEM_FILE, array( 'WBWMEM_Subs', 'unschedule' ) );

if ( wbwmem_licensed() ) {
	WBWMEM_Subs::init();
	WBWMEM_Limits::init();
	WBWMEM_Front::init();
	WBWMEM_Admin::init();
} else {
	WBWMEM_Subs::unschedule();
	WBW_License_Client::lock_down(
		WBWMEM_SLUG,
		array(
			'shortcodes' => array( 'wbw_membership', 'wbw_membership_plans' ),
			'reason'     => WBW_License_Client::is_active( WBWMEM_SLUG ) ? 'WBW Real Estate Membership is disabled because WBW Property Manager does not have a valid license key.' : '',
		)
	);
}

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain( 'wbw-membership', false, dirname( plugin_basename( WBWMEM_FILE ) ) . '/languages' );
	}
);

add_action(
	'admin_notices',
	static function () {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		if ( ! defined( 'WBWPM_VERSION' ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'WBW Real Estate Membership needs WBW Property Manager. Please install and activate it.', 'wbw-membership' ) . '</p></div>';
		} elseif ( ! defined( 'WBWPAY_VERSION' ) && isset( $_GET['page'] ) && 'wbwmem' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-info"><p>' . esc_html__( 'To sell paid plans, install the free WBW Real Estate Payments plugin. Without it you can still give members plans by hand.', 'wbw-membership' ) . '</p></div>';
		}
	}
);
