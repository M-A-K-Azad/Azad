<?php
/**
 * Elementor widget: a cart button that opens the side cart. Loaded only by Elementor.
 *
 * @package WBWSideCart
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

class WBWFLC_Elementor_Button extends \Elementor\Widget_Base {

	public function get_name() {
		return 'wbw_side_cart_button';
	}

	public function get_title() {
		return __( 'WBW Side Cart', 'wbw-side-cart' );
	}

	public function get_icon() {
		return 'eicon-cart-medium';
	}

	public function get_categories() {
		return array( 'woocommerce-elements', 'general' );
	}

	public function get_keywords() {
		return array( 'wbw', 'cart', 'side cart', 'mini cart', 'woocommerce' );
	}

	public function get_style_depends() {
		return array( 'wbwflc' );
	}

	public function get_script_depends() {
		return array( 'wbwflc' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Cart button', 'wbw-side-cart' ) ) );
		$this->add_control( 'wbwflc_icon', array( 'label' => __( 'Icon', 'wbw-side-cart' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => __( 'As in the settings', 'wbw-side-cart' ) ) + WBWFLC_Options::schema()['icon'][4]['choices'] + array( 'none' => __( 'None', 'wbw-side-cart' ) ) ) );
		$this->add_control( 'text', array( 'label' => __( 'Text', 'wbw-side-cart' ), 'type' => Controls_Manager::TEXT ) );
		$this->add_control( 'count', array( 'label' => __( 'Number of products', 'wbw-side-cart' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'sum', array( 'label' => __( 'Subtotal', 'wbw-side-cart' ), 'type' => Controls_Manager::SWITCHER, 'default' => '' ) );
		$this->add_responsive_control( 'align', array( 'label' => __( 'Position', 'wbw-side-cart' ), 'type' => Controls_Manager::CHOOSE, 'options' => array( 'flex-start' => array( 'title' => __( 'Start', 'wbw-side-cart' ), 'icon' => 'eicon-text-align-left' ), 'center' => array( 'title' => __( 'Centre', 'wbw-side-cart' ), 'icon' => 'eicon-text-align-center' ), 'flex-end' => array( 'title' => __( 'End', 'wbw-side-cart' ), 'icon' => 'eicon-text-align-right' ) ), 'selectors' => array( '{{WRAPPER}} .wbwflc-hold' => 'display: flex; justify-content: {{VALUE}};' ) ) );
		$this->end_controls_section();

		$link = '{{WRAPPER}} a.wbwflc-link.wbwflc-link';
		$this->start_controls_section( 'style', array( 'label' => __( 'Style', 'wbw-side-cart' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'type', 'selector' => $link ) );
		$this->add_control( 'size', array( 'label' => __( 'Icon size (px)', 'wbw-side-cart' ), 'type' => Controls_Manager::NUMBER, 'min' => 8, 'max' => 150, 'selectors' => array( '{{WRAPPER}}' => '--wbwflc-li: {{VALUE}}px;' ) ) );
		$this->add_control( 'c_text', array( 'label' => __( 'Icon and text', 'wbw-side-cart' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $link => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'c_text_h', array( 'label' => __( 'Icon and text on hover', 'wbw-side-cart' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $link . ':hover' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'c_back', array( 'label' => __( 'Background', 'wbw-side-cart' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( $link => 'background: {{VALUE}};' ) ) );
		$this->add_control( 'c_badge', array( 'label' => __( 'Background of the number', 'wbw-side-cart' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}}' => '--wbwflc-nb: {{VALUE}};' ) ) );
		$this->add_control( 'c_badge_t', array( 'label' => __( 'Number', 'wbw-side-cart' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}}' => '--wbwflc-nt: {{VALUE}};' ) ) );
		$this->add_responsive_control( 'space', array( 'label' => __( 'Inner space', 'wbw-side-cart' ), 'type' => Controls_Manager::DIMENSIONS, 'size_units' => array( 'px', 'em' ), 'selectors' => array( $link => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ) ) );
		$this->add_control( 'round', array( 'label' => __( 'Corners (px)', 'wbw-side-cart' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 100, 'selectors' => array( $link => 'border-radius: {{VALUE}}px;' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$edit = \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
		$a    = array( 'icon' => (string) $s['wbwflc_icon'], 'text' => sanitize_text_field( (string) $s['text'] ), 'count' => 'yes' === $s['count'], 'sum' => 'yes' === $s['sum'] );
		if ( $edit ) { // An example with two products.
			$html = str_replace( array( ' hidden>0<', 'data-wbwflc-sum></span>' ), array( '>2<', '>' . wc_price( 48 ) . '</span>' ), WBWFLC_Front::button( $a, 'wbwflc-link' ) );
		} else {
			$html = WBWFLC_Front::shortcode( array( 'count' => $a['count'] ? 'yes' : 'no', 'sum' => $a['sum'] ? 'yes' : 'no' ) + $a );
		}
		echo '<div class="wbwflc-hold">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
	}
}
