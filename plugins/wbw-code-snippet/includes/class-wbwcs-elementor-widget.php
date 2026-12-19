<?php
/**
 * Elementor widget: "WBW Code Snippet".
 *
 * @package WBWCodeSnippet
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Widget_Base;

class WBWCS_Elementor_Widget extends Widget_Base {

	public function get_name() {
		return 'wbwcs_code_snippet';
	}

	public function get_title() {
		return esc_html__( 'WBW Code Snippet', 'wbw-code-snippet' );
	}

	public function get_icon() {
		return 'eicon-code-highlight';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_keywords() {
		return array( 'code', 'snippet', 'syntax', 'highlight', 'copy', 'html', 'css', 'php' );
	}

	public function get_style_depends() {
		return array( 'wbwcs-frontend' );
	}

	public function get_script_depends() {
		return array( 'wbwcs-frontend' );
	}

	protected function register_controls() {
		/* ---------------- Content ---------------- */
		$this->start_controls_section(
			'section_code',
			array(
				'label' => esc_html__( 'Code', 'wbw-code-snippet' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'code',
			array(
				'label'   => esc_html__( 'Your code', 'wbw-code-snippet' ),
				'type'    => Controls_Manager::CODE,
				'language' => 'html',
				'rows'    => 16,
				'default' => "<h1>Hello world</h1>\n<p>Paste your code here.</p>",
			)
		);

		$this->add_control(
			'language',
			array(
				'label'   => esc_html__( 'Language', 'wbw-code-snippet' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'markup',
				'options' => WBWCS_Renderer::languages(),
			)
		);

		$this->add_control(
			'title',
			array(
				'label'       => esc_html__( 'Title / file name', 'wbw-code-snippet' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => 'functions.php',
			)
		);

		$this->add_control(
			'theme',
			array(
				'label'   => esc_html__( 'Theme', 'wbw-code-snippet' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'default',
				'options' => array_merge(
					array( 'default' => esc_html__( 'Use global default', 'wbw-code-snippet' ) ),
					WBWCS_Renderer::themes()
				),
			)
		);

		$this->add_control( 'line_numbers', $this->switcher( __( 'Line numbers', 'wbw-code-snippet' ), 'yes' ) );
		$this->add_control(
			'highlight_lines',
			array(
				'label'       => esc_html__( 'Highlight lines', 'wbw-code-snippet' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '2,5-7',
			)
		);
		$this->add_control( 'wrap_lines', $this->switcher( __( 'Wrap long lines', 'wbw-code-snippet' ), '' ) );
		$this->add_control( 'show_language', $this->switcher( __( 'Language badge', 'wbw-code-snippet' ), 'yes' ) );
		$this->add_control( 'show_copy', $this->switcher( __( 'Copy button', 'wbw-code-snippet' ), 'yes' ) );
		$this->add_control( 'window_dots', $this->switcher( __( 'Mac-style window dots', 'wbw-code-snippet' ), '' ) );

		$this->end_controls_section();

		/* ---------------- Style ---------------- */
		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Box', 'wbw-code-snippet' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'font_size',
			array(
				'label'      => esc_html__( 'Font size', 'wbw-code-snippet' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 28 ) ),
				'selectors'  => array( '{{WRAPPER}} .wbwcs-wrap' => '--wbwcs-font-size: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_responsive_control(
			'max_height',
			array(
				'label'      => esc_html__( 'Max height (scroll)', 'wbw-code-snippet' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 100, 'max' => 1000 ) ),
				'selectors'  => array( '{{WRAPPER}} .wbwcs-wrap' => '--wbwcs-max-height: {{SIZE}}{{UNIT}};' ),
			)
		);

		$this->add_control(
			'border_radius',
			array(
				'label'      => esc_html__( 'Border radius', 'wbw-code-snippet' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .wbwcs-wrap' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'box_shadow',
				'selector' => '{{WRAPPER}} .wbwcs-wrap',
			)
		);

		$this->end_controls_section();
	}

	/** Small helper to keep the switcher definitions short. */
	private function switcher( $label, $default ) {
		return array(
			'label'        => esc_html( $label ),
			'type'         => Controls_Manager::SWITCHER,
			'label_on'     => esc_html__( 'Yes', 'wbw-code-snippet' ),
			'label_off'    => esc_html__( 'No', 'wbw-code-snippet' ),
			'return_value' => 'yes',
			'default'      => $default,
		);
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		echo WBWCS_Renderer::render( // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside the renderer.
			array(
				'code'            => isset( $s['code'] ) ? $s['code'] : '',
				'language'        => isset( $s['language'] ) ? $s['language'] : 'markup',
				'theme'           => isset( $s['theme'] ) ? $s['theme'] : 'default',
				'title'           => isset( $s['title'] ) ? $s['title'] : '',
				'highlightLines'  => isset( $s['highlight_lines'] ) ? $s['highlight_lines'] : '',
				'showLineNumbers' => 'yes' === ( $s['line_numbers'] ?? '' ),
				'wrapLines'       => 'yes' === ( $s['wrap_lines'] ?? '' ),
				'showLanguage'    => 'yes' === ( $s['show_language'] ?? '' ),
				'showCopy'        => 'yes' === ( $s['show_copy'] ?? '' ),
				'windowDots'      => 'yes' === ( $s['window_dots'] ?? '' ),
				// Font size / max height come from the Style tab selectors, so no inline values here.
				'fontSize'        => 0,
				'maxHeight'       => 0,
			)
		);
	}
}
