<?php
/**
 * Elementor widget: the quick view button. Loaded only by Elementor.
 *
 * @package WBWQuickView
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

class WBWQV_Elementor_Button extends \Elementor\Widget_Base {

	public function get_name() {
		return 'wbw_quick_view';
	}

	public function get_title() {
		return __( 'WBW Quick View', 'wbw-quick-view' );
	}

	public function get_icon() {
		return 'eicon-preview-medium';
	}

	public function get_categories() {
		return array( 'woocommerce-elements', 'general' );
	}

	public function get_keywords() {
		return array( 'wbw', 'quick view', 'popup', 'product', 'woocommerce' );
	}

	public function get_style_depends() {
		return array( 'wbwqv' );
	}

	public function get_script_depends() {
		return array( 'wbwqv' );
	}

	protected function register_controls() {
		$same = array( '' => __( 'As in the settings', 'wbw-quick-view' ) );
		$this->start_controls_section( 'content', array( 'label' => __( 'Button', 'wbw-quick-view' ) ) );
		$this->add_control( 'product', array( 'label' => __( 'Product ID', 'wbw-quick-view' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'description' => __( 'Empty: the product of the page or card.', 'wbw-quick-view' ) ) );
		$this->add_control( 'show', array( 'label' => __( 'Show', 'wbw-quick-view' ), 'type' => Controls_Manager::SELECT, 'default' => 'both', 'options' => array( 'icon' => __( 'Icon only', 'wbw-quick-view' ), 'both' => __( 'Icon and text', 'wbw-quick-view' ), 'text' => __( 'Text only', 'wbw-quick-view' ) ) ) );
		$this->add_control( 'text', array( 'label' => __( 'Text', 'wbw-quick-view' ), 'type' => Controls_Manager::TEXT, 'placeholder' => WBWQV_Options::text( 't_button' ) ) );
		$this->add_control( 'wbwqv_icon', array( 'label' => __( 'Icon', 'wbw-quick-view' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => $same + WBWQV_Options::schema()['icon'][4]['choices'] ) );
		$this->add_responsive_control( 'align', array( 'label' => __( 'Position', 'wbw-quick-view' ), 'type' => Controls_Manager::CHOOSE, 'options' => array( 'flex-start' => array( 'title' => __( 'Start', 'wbw-quick-view' ), 'icon' => 'eicon-text-align-left' ), 'center' => array( 'title' => __( 'Centre', 'wbw-quick-view' ), 'icon' => 'eicon-text-align-center' ), 'flex-end' => array( 'title' => __( 'End', 'wbw-quick-view' ), 'icon' => 'eicon-text-align-right' ) ), 'selectors' => array( '{{WRAPPER}} .wbwqv' => 'justify-content: {{VALUE}};' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style', array( 'label' => __( 'Style', 'wbw-quick-view' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'type', 'selector' => '{{WRAPPER}} .wbwqv a.wbwqv-btn.wbwqv-btn' ) );
		foreach ( array(
			'size'     => array( __( 'Icon size (px)', 'wbw-quick-view' ), '--wbwqv-i', true ),
			'radius'   => array( __( 'Corners (px)', 'wbw-quick-view' ), '--wbwqv-r', true ),
			'c_text'   => array( __( 'Icon and text', 'wbw-quick-view' ), '--wbwqv-ct', false ),
			'c_bg'     => array( __( 'Background', 'wbw-quick-view' ), '--wbwqv-cb', false ),
			'c_border' => array( __( 'Border', 'wbw-quick-view' ), '--wbwqv-cl', false ),
			'c_text_h' => array( __( 'Icon and text on hover', 'wbw-quick-view' ), '--wbwqv-ht', false ),
			'c_bg_h'   => array( __( 'Background on hover', 'wbw-quick-view' ), '--wbwqv-hb', false ),
		) as $name => $c ) {
			$this->add_control(
				$name,
				$c[2]
					? array( 'label' => $c[0], 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 100, 'selectors' => array( '{{WRAPPER}}' => $c[1] . ': {{VALUE}}px;' ) )
					: array( 'label' => $c[0], 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}}' => $c[1] . ': {{VALUE}};' ) )
			);
		}
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$text = isset( $s['text'] ) ? sanitize_text_field( $s['text'] ) : '';
		$html = WBWQV_Buttons::shortcode( array( 'id' => absint( $s['product'] ), 'style' => $s['show'], 'icon' => $s['wbwqv_icon'], 'text' => $text ) );
		if ( ! $html && ( \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) ) {
			$html = WBWQV_Buttons::button( null, $s['show'], 'wbwqv-inline', $s['wbwqv_icon'], $text ); // No product in the editor: an example.
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
	}
}
