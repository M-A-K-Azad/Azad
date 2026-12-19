<?php
/**
 * Gutenberg block: "WBW Code Snippet".
 * Dynamic block - HTML is produced by WBWCS_Renderer on the server,
 * so you can improve the design later and every old post updates automatically.
 *
 * @package WBWCodeSnippet
 */

defined( 'ABSPATH' ) || exit;

class WBWCS_Block {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		wp_register_script(
			'wbwcs-block-editor',
			WBWCS_URL . 'blocks/code-snippet/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wbwcs-prism' ),
			WBWCS_VERSION,
			true
		);

		$opts = WBWCS_Renderer::options();
		wp_localize_script(
			'wbwcs-block-editor',
			'WBWCS_DATA',
			array(
				'languages'    => WBWCS_Renderer::languages(),
				'themes'       => WBWCS_Renderer::themes(),
				'defaultTheme' => $opts['theme'],
				'copyLabel'    => $opts['copy_label'],
				'licensed'     => wbwcs_licensed(),
				'licenseUrl'   => WBW_License_Client::renew_url( WBWCS_SLUG ),
				'settingsUrl'  => admin_url( 'options-general.php?page=wbw-licenses' ),
				'legacyBlock'  => ! wbwcs_old_plugin_loaded(),
			)
		);

		wp_register_style(
			'wbwcs-editor',
			WBWCS_URL . 'blocks/code-snippet/editor.css',
			array( 'wbwcs-frontend' ),
			WBWCS_VERSION
		);

		$type = register_block_type(
			WBWCS_DIR . 'blocks/code-snippet',
			array( 'render_callback' => array( __CLASS__, 'render' ) )
		);

		// Keep blocks made with "Premium Code Snippet" rendering after that plugin is removed.
		if ( $type && ! wbwcs_old_plugin_loaded() && ! WP_Block_Type_Registry::get_instance()->is_registered( 'pcs/code-snippet' ) ) {
			register_block_type(
				'pcs/code-snippet',
				array(
					'api_version'     => 3,
					'title'           => 'WBW Code Snippet (legacy)',
					'category'        => 'text',
					'attributes'      => $type->attributes,
					'supports'        => array( 'html' => false, 'anchor' => true, 'align' => array( 'wide', 'full' ), 'inserter' => false ),
					'editor_script_handles' => array( 'wbwcs-block-editor' ),
					'editor_style_handles'  => array( 'wbwcs-editor' ),
					'render_callback' => array( __CLASS__, 'render' ),
				)
			);
		}
	}

	public static function render( $attributes ) {
		return WBWCS_Renderer::render( $attributes );
	}
}
