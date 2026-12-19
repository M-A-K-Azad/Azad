<?php
/**
 * Plugin Name:       WBW Code Snippet – Syntax Highlighter with Copy Button
 * Plugin URI:        https://webbuilderwordpress.com/wbw-code-snippet-plugin/
 * Description:       Beautiful syntax-highlighted code for WordPress. Gutenberg block, Elementor widget and shortcode with 9 themes, 25 languages, line numbers, line highlighting, window style and a one-click copy button. Free – needs a free monthly key from webbuilderwordpress.com.
 * Version:           1.0.0
 * Author:            WebBuilderWordPress
 * Author URI:        https://webbuilderwordpress.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wbw-code-snippet
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package WBWCodeSnippet
 */

defined( 'ABSPATH' ) || exit;

define( 'WBWCS_VERSION', '1.0.0' );
define( 'WBWCS_SLUG', 'wbw-code-snippet' );
define( 'WBWCS_FILE', __FILE__ );
define( 'WBWCS_DIR', plugin_dir_path( __FILE__ ) );
define( 'WBWCS_URL', plugin_dir_url( __FILE__ ) );

/** The plugin this one replaces. */
define( 'WBWCS_OLD_PLUGIN', 'premium-code-snippet/premium-code-snippet.php' );

require_once WBWCS_DIR . 'inc/class-wbw-license-client.php';
require_once WBWCS_DIR . 'includes/class-wbwcs-renderer.php';
require_once WBWCS_DIR . 'includes/class-wbwcs-block.php';
require_once WBWCS_DIR . 'includes/class-wbwcs-settings.php';
require_once WBWCS_DIR . 'includes/class-wbwcs-elementor.php';

WBW_License_Client::register(
	array(
		'slug' => WBWCS_SLUG,
		'name' => 'WBW Code Snippet',
		'type' => 'plugin',
	)
);

/**
 * True while the free WBW key is active (or inside its grace period).
 * Without it, snippets still show on the site as plain, readable code;
 * the themes, highlighting, line numbers and copy button pause.
 */
function wbwcs_licensed() {
	return WBW_License_Client::is_active( WBWCS_SLUG );
}

/**
 * Register the shared front-end assets once. Every output path
 * (block, Elementor, shortcode, settings preview) enqueues these handles when needed.
 */
function wbwcs_register_assets() {
	wp_register_style( 'wbwcs-frontend', WBWCS_URL . 'assets/css/wbwcs-frontend.css', array(), WBWCS_VERSION );
	wp_register_script( 'wbwcs-prism', WBWCS_URL . 'assets/js/wbwcs-prism.js', array(), WBWCS_VERSION, true );
	wp_register_script( 'wbwcs-frontend', WBWCS_URL . 'assets/js/wbwcs-frontend.js', array( 'wbwcs-prism' ), WBWCS_VERSION, true );
}
add_action( 'init', 'wbwcs_register_assets', 5 );

/**
 * First run: take over the settings of "Premium Code Snippet", if any.
 */
function wbwcs_maybe_import() {
	if ( false !== get_option( 'wbwcs_settings', false ) ) {
		return;
	}
	$old = get_option( 'pcs_settings', array() );
	if ( is_array( $old ) && $old ) {
		update_option( 'wbwcs_settings', $old );
	}
}
add_action( 'plugins_loaded', 'wbwcs_maybe_import' );

/**
 * Retire the older "Premium Code Snippet" plugin so two copies never load.
 * Its blocks and Elementor widgets keep working: this plugin renders them.
 */
function wbwcs_retire_old_plugin() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	if ( is_plugin_active( WBWCS_OLD_PLUGIN ) ) {
		deactivate_plugins( WBWCS_OLD_PLUGIN, true );
		set_transient( 'wbwcs_retired_old', 1, MINUTE_IN_SECONDS );
	}
}
add_action( 'admin_init', 'wbwcs_retire_old_plugin' );

function wbwcs_retired_notice() {
	if ( get_transient( 'wbwcs_retired_old' ) ) {
		delete_transient( 'wbwcs_retired_old' );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'WBW Code Snippet replaced Premium Code Snippet. Your existing code blocks and Elementor widgets keep working – you can delete the old plugin.', 'wbw-code-snippet' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'wbwcs_retired_notice' );

/**
 * True when the old plugin is still loaded in this request (before it is retired).
 */
function wbwcs_old_plugin_loaded() {
	return class_exists( 'PCS_Renderer' );
}

/**
 * Shortcode for the classic editor, widgets and page builders:
 * [wbw_code lang="php" title="functions.php" theme="dark" lines="2,4-6"] ... [/wbw_code]
 */
function wbwcs_shortcode( $atts, $content = '' ) {
	$atts = shortcode_atts(
		array(
			'lang'         => 'plain',
			'language'     => '',
			'title'        => '',
			'theme'        => 'default',
			'lines'        => '',
			'line_numbers' => 'yes',
			'copy'         => 'yes',
			'badge'        => 'yes',
			'dots'         => 'no',
			'wrap'         => 'no',
			'max_height'   => 0,
			'font_size'    => 0,
		),
		$atts,
		'wbw_code'
	);

	// The classic editor stores code with HTML entities and <br>/<p> tags: undo that.
	$code = (string) $content;
	$code = preg_replace( '#<br\s*/?>\n?#i', "\n", $code );
	$code = preg_replace( '#</?p>#i', '', $code );
	$code = html_entity_decode( $code, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	$yes = static function ( $v ) {
		return in_array( strtolower( (string) $v ), array( 'yes', '1', 'true', 'on' ), true );
	};

	return WBWCS_Renderer::render(
		array(
			'code'            => $code,
			'language'        => $atts['language'] ? $atts['language'] : $atts['lang'],
			'theme'           => sanitize_key( $atts['theme'] ),
			'title'           => $atts['title'],
			'highlightLines'  => $atts['lines'],
			'showLineNumbers' => $yes( $atts['line_numbers'] ),
			'showCopy'        => $yes( $atts['copy'] ),
			'showLanguage'    => $yes( $atts['badge'] ),
			'windowDots'      => $yes( $atts['dots'] ),
			'wrapLines'       => $yes( $atts['wrap'] ),
			'maxHeight'       => absint( $atts['max_height'] ),
			'fontSize'        => absint( $atts['font_size'] ),
		)
	);
}
add_shortcode( 'wbw_code', 'wbwcs_shortcode' );

/** Keep [wbw_code] content away from wptexturize (smart quotes would break code). */
add_filter(
	'no_texturize_shortcodes',
	static function ( $list ) {
		$list[] = 'wbw_code';
		return $list;
	}
);

WBWCS_Block::init();
WBWCS_Settings::init();
WBWCS_Elementor::init();
