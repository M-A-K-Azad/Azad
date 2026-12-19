<?php
/**
 * Keeps Elementor widgets made with "Premium Code Snippet" (pcs_code_snippet) working
 * after that plugin is replaced. Hidden from the panel: new widgets use "WBW Code Snippet".
 *
 * @package WBWCodeSnippet
 */

defined( 'ABSPATH' ) || exit;

class WBWCS_Elementor_Legacy_Widget extends WBWCS_Elementor_Widget {

	public function get_name() {
		return 'pcs_code_snippet';
	}

	public function get_title() {
		return esc_html__( 'WBW Code Snippet (legacy)', 'wbw-code-snippet' );
	}

	public function show_in_panel() {
		return false;
	}
}
