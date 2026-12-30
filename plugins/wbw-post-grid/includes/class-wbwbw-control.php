<?php
/**
 * A choice of posts, terms or authors in the Elementor editor that is searched while typing, so that a large website is never loaded as one list.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

class WBWBW_Control extends \Elementor\Control_Select2 {

	public function get_type() {
		return 'wbwbw_find';
	}

	protected function get_default_settings() {
		return array( 'kind' => 'post' ) + parent::get_default_settings();
	}
}
