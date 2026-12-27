<?php
/**
 * Elementor widget: the badges of a product in a row. Loaded only by Elementor.
 *
 * @package WBWProductBadges
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

class WBWPB_Elementor extends \Elementor\Widget_Base {

	public function get_name() {
		return 'wbw_product_badges';
	}

	public function get_title() {
		return __( 'WBW Product Badges', 'wbw-product-badges' );
	}

	public function get_icon() {
		return 'eicon-tags';
	}

	public function get_categories() {
		return array( 'woocommerce-elements', 'general' );
	}

	public function get_keywords() {
		return array( 'wbw', 'badge', 'label', 'sale', 'new', 'product', 'woocommerce' );
	}

	public function get_style_depends() {
		return array( 'wbwpb' );
	}

	public function get_script_depends() {
		return array( 'wbwpb' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Badges', 'wbw-product-badges' ) ) );
		$this->add_control( 'product', array( 'label' => __( 'Product ID', 'wbw-product-badges' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'description' => __( 'Empty: the product of the page or card. The look is set under WooCommerce → Product Badges.', 'wbw-product-badges' ) ) );
		$this->add_responsive_control( 'align', array( 'label' => __( 'Position', 'wbw-product-badges' ), 'type' => Controls_Manager::CHOOSE, 'options' => array( 'flex-start' => array( 'title' => __( 'Start', 'wbw-product-badges' ), 'icon' => 'eicon-text-align-left' ), 'center' => array( 'title' => __( 'Centre', 'wbw-product-badges' ), 'icon' => 'eicon-text-align-center' ), 'flex-end' => array( 'title' => __( 'End', 'wbw-product-badges' ), 'icon' => 'eicon-text-align-right' ) ), 'selectors' => array( '{{WRAPPER}} .wbwpb-inline' => 'justify-content: {{VALUE}};' ) ) );
		$this->add_control( 'gap', array( 'label' => __( 'Space between (px)', 'wbw-product-badges' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 60, 'selectors' => array( '{{WRAPPER}} .wbwpb-inline' => 'gap: {{VALUE}}px;' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = WBWPB_Show::shortcode( array( 'id' => absint( $s['product'] ) ) );
		if ( ! $html && ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) ) {
			$b    = WBWPB_Badges::defaults(); // No product in the editor: an example.
			$html = '<div class="wbwpb wbwpb-inline">' . WBWPB_Badges::html( $b, WBWPB_Badges::hints()['sale'] ) . '</div>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
	}
}
