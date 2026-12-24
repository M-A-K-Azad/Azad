<?php
/**
 * Plugin Name:       WBW License Manager
 * Plugin URI:        https://webbuilderwordpress.com/get-license-key/
 * Description:       Issues and checks the license keys of every WebBuilderWordPress theme, template and plugin. You choose how long a key is valid (per product), the grace period and the reminder emails. Adds a searchable product picker to the key form. Takes over the /wp-json/wbw/v1/check API from the old WBW License Server and moves its keys over automatically. Install ONLY on webbuilderwordpress.com.
 * Version:           1.0.13
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Text Domain:       wbw-license-manager
 *
 * @package WBWLicenseManager
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWLM_VERSION', '1.0.13' );
define( 'WBWLM_FILE', __FILE__ );
define( 'WBWLM_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWLM_URL', plugin_dir_url( __FILE__ ) );

require_once WBWLM_DIR . 'includes/class-wbwlm-store.php';
require_once WBWLM_DIR . 'includes/class-wbwlm-api.php';
require_once WBWLM_DIR . 'includes/class-wbwlm-form.php';
require_once WBWLM_DIR . 'includes/class-wbwlm-mailer.php';
require_once WBWLM_DIR . 'includes/class-wbwlm-admin.php';

register_activation_hook( __FILE__, array( 'WBWLM_Store', 'install' ) );
register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( WBWLM_Mailer::CRON );
	}
);

add_action( 'plugins_loaded', array( 'WBWLM_Store', 'maybe_upgrade' ) );
WBWLM_API::init();
WBWLM_Form::init();
WBWLM_Mailer::init();
WBWLM_Admin::init();
