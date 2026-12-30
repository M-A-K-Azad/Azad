<?php
/**
 * A choice of products or terms in the Elementor editor that is searched while typing, so that a large store is never loaded as one list.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

class WBWEW_Control extends \Elementor\Control_Select2 {

	public function get_type() {
		return 'wbwew_find';
	}

	protected function get_default_settings() {
		return array( 'kind' => 'product' ) + parent::get_default_settings();
	}
}
