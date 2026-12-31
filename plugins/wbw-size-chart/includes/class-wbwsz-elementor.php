<?php
/**
 * Elementor widget: a size chart, as a button with a popup or open on the page. Loaded only by Elementor.
 *
 * @package WBWSizeChart
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

class WBWSZ_Elementor extends \Elementor\Widget_Base {

	public function get_name() {
		return 'wbw_size_chart';
	}

	public function get_title() {
		return __( 'WBW Size Chart', 'wbw-size-chart' );
	}

	public function get_icon() {
		return 'eicon-table';
	}

	public function get_categories() {
		return array( 'woocommerce-elements', 'general' );
	}

	public function get_keywords() {
		return array( 'wbw', 'size', 'size chart', 'size guide', 'measurement', 'woocommerce' );
	}

	public function get_style_depends() {
		return array( 'wbwsz' );
	}

	public function get_script_depends() {
		return array( 'wbwsz' );
	}

	protected function register_controls() {
		$charts = array();
		foreach ( WBWSZ_Charts::all() as $c ) {
			$charts[ $c['id'] ] = $c['title'] . ( $c['on'] ? '' : ' (' . __( 'off', 'wbw-size-chart' ) . ')' );
		}
		$button = array( 'show' => 'button' );
		$this->start_controls_section( 'content', array( 'label' => __( 'Size chart', 'wbw-size-chart' ) ) );
		$this->add_control( 'charts', array( 'label' => __( 'Charts', 'wbw-size-chart' ), 'type' => Controls_Manager::SELECT2, 'multiple' => true, 'label_block' => true, 'options' => $charts, 'description' => __( 'Empty: the charts of the product on this page.', 'wbw-size-chart' ) ) );
		$this->add_control( 'show', array( 'label' => __( 'Show as', 'wbw-size-chart' ), 'type' => Controls_Manager::SELECT, 'default' => 'button', 'options' => array( 'button' => __( 'Button with popup', 'wbw-size-chart' ), 'open' => __( 'Open on the page', 'wbw-size-chart' ) ) ) );
		$this->add_control( 'title', array( 'label' => __( 'Title', 'wbw-size-chart' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes', 'condition' => array( 'show' => 'open' ) ) );
		$this->add_control( 'text', array( 'label' => __( 'Text of the button', 'wbw-size-chart' ), 'type' => Controls_Manager::TEXT, 'condition' => $button ) );
		foreach ( array( 'btn' => __( 'Style', 'wbw-size-chart' ), 'icon' => __( 'Icon', 'wbw-size-chart' ) ) as $key => $label ) {
			$this->add_control( 'wbwsz_' . $key, array( 'label' => $label, 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => __( 'As in the settings', 'wbw-size-chart' ) ) + WBWSZ_Options::schema()[ $key ][4]['choices'], 'condition' => $button ) );
		}
		$this->add_responsive_control( 'align', array( 'label' => __( 'Position', 'wbw-size-chart' ), 'type' => Controls_Manager::CHOOSE, 'options' => array( 'flex-start' => array( 'title' => __( 'Start', 'wbw-size-chart' ), 'icon' => 'eicon-text-align-left' ), 'center' => array( 'title' => __( 'Centre', 'wbw-size-chart' ), 'icon' => 'eicon-text-align-center' ), 'flex-end' => array( 'title' => __( 'End', 'wbw-size-chart' ), 'icon' => 'eicon-text-align-right' ) ), 'selectors' => array( '{{WRAPPER}} .wbwsz-btns' => 'justify-content: {{VALUE}}; margin: 0;' ), 'condition' => $button ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style_b', array( 'label' => __( 'Button', 'wbw-size-chart' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => $button ) );
		$this->add_control( 'c_b', array( 'label' => __( 'Button', 'wbw-size-chart' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}}' => '--wbwsz-b: {{VALUE}};' ) ) );
		$this->add_control( 'c_bt', array( 'label' => __( 'Text of filled buttons', 'wbw-size-chart' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}}' => '--wbwsz-bt: {{VALUE}};' ) ) );
		$this->add_control( 'f_b', array( 'label' => __( 'Letters (px)', 'wbw-size-chart' ), 'type' => Controls_Manager::NUMBER, 'min' => 10, 'max' => 40, 'selectors' => array( '{{WRAPPER}}' => '--wbwsz-bf: {{VALUE}}px;' ) ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style_t', array( 'label' => __( 'Table', 'wbw-size-chart' ), 'tab' => Controls_Manager::TAB_STYLE, 'condition' => array( 'show' => 'open' ) ) );
		foreach ( array( 'bg' => __( 'Background', 'wbw-size-chart' ), 't' => __( 'Text', 'wbw-size-chart' ), 'm' => __( 'Tabs, letters and chosen size', 'wbw-size-chart' ), 'h' => __( 'Heading row', 'wbw-size-chart' ), 'ht' => __( 'Text of the heading row', 'wbw-size-chart' ), 's' => __( 'Stripes and cards', 'wbw-size-chart' ), 'l' => __( 'Lines', 'wbw-size-chart' ) ) as $var => $label ) {
			$this->add_control( 'c_' . $var, array( 'label' => $label, 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}}' => '--wbwsz-' . $var . ': {{VALUE}};' ) ) );
		}
		$this->add_control( 'f_t', array( 'label' => __( 'Letters (px)', 'wbw-size-chart' ), 'type' => Controls_Manager::NUMBER, 'min' => 10, 'max' => 24, 'selectors' => array( '{{WRAPPER}}' => '--wbwsz-f: {{VALUE}}px;' ) ) );
		$this->add_control( 'pad', array( 'label' => __( 'Space in cells (px)', 'wbw-size-chart' ), 'type' => Controls_Manager::NUMBER, 'min' => 3, 'max' => 30, 'selectors' => array( '{{WRAPPER}}' => '--wbwsz-p: {{VALUE}}px;' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$edit = \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
		$html = WBWSZ_Front::shortcode( array( 'id' => implode( ',', array_map( 'absint', (array) $s['charts'] ) ), 'show' => 'open' === $s['show'] ? 'open' : 'button', 'title' => 'yes' === $s['title'] ? 'yes' : 'no', 'text' => (string) $s['text'], 'btn' => (string) $s['wbwsz_btn'], 'icon' => (string) $s['wbwsz_icon'], 'now' => $edit ? '1' : '' ) );
		if ( '' === $html && $edit ) {
			$html = '<p>' . esc_html__( 'Size chart: choose a chart, or use this widget on a product page.', 'wbw-size-chart' ) . '</p>';
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWSZ_View.
	}
}
