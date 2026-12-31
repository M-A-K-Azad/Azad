<?php
/**
 * What all widgets share: short forms of controls, the post, notes for the person who designs.
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

abstract class WBWAC_Widget extends \Elementor\Widget_Base {

	/** Key in WBWAC_Options::widgets(). */
	const KEY = '';

	public function get_name() {
		return 'wbwac_' . static::KEY;
	}

	public function get_title() {
		return 'WBW ' . WBWAC_Options::widget( static::KEY )[0];
	}

	public function get_icon() {
		return WBWAC_Options::widget( static::KEY )[2];
	}

	public function get_keywords() {
		return array( 'wbw', 'content', 'accordion', 'tabs', 'box', 'counter' );
	}

	public function get_categories() {
		return array( 'wbwac' );
	}

	public function get_style_depends() {
		return array( 'wbwac' );
	}

	public function get_script_depends() {
		return array( 'wbwac' );
	}

	public function get_custom_help_url() {
		return 'https://webbuilderwordpress.com/wbw-advanced-content-plugin/';
	}

	/** Posts and the current post change, so Elementor must not keep the HTML. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	/* Short forms of controls. Section ids have a prefix, because Elementor keeps sections and controls in one list. */

	protected function open( $id, $label, $style = false, $if = array() ) {
		$this->start_controls_section( 'sec_' . $id, array_filter( array( 'label' => $label, 'tab' => $style ? C::TAB_STYLE : C::TAB_CONTENT, 'condition' => $if ) ) );
	}

	protected function pick( $id, $label, $options, $default = '', $if = array(), $help = '' ) {
		$this->add_control( $id, array_filter( array( 'label' => $label, 'type' => C::SELECT, 'options' => $options, 'condition' => $if, 'description' => $help ) ) + array( 'default' => $default ) );
	}

	protected function many( $id, $label, $options, $default = array(), $if = array(), $help = '' ) {
		$this->add_control( $id, array_filter( array( 'label' => $label, 'type' => C::SELECT2, 'multiple' => true, 'label_block' => true, 'options' => $options, 'condition' => $if, 'description' => $help ) ) + array( 'default' => $default ) );
	}

	protected function yes( $id, $label, $default = 'yes', $if = array(), $help = '' ) {
		$this->add_control( $id, array_filter( array( 'label' => $label, 'type' => C::SWITCHER, 'condition' => $if, 'description' => $help ) ) + array( 'default' => $default ) );
	}

	protected function text( $id, $label, $default = '', $if = array(), $help = '' ) {
		$this->add_control( $id, array_filter( array( 'label' => $label, 'type' => C::TEXT, 'label_block' => true, 'condition' => $if, 'description' => $help, 'dynamic' => array( 'active' => true ) ) ) + array( 'default' => $default ) );
	}

	protected function num( $id, $label, $default = '', $min = 0, $max = 9999, $if = array(), $help = '' ) {
		$this->add_control( $id, array_filter( array( 'label' => $label, 'type' => C::NUMBER, 'max' => $max, 'condition' => $if, 'description' => $help ) ) + array( 'min' => $min, 'default' => $default ) );
	}

	protected function color( $id, $label, $selector, $rule = 'color', $if = array() ) {
		$this->add_control( $id, array_filter( array( 'label' => $label, 'type' => C::COLOR, 'global' => array( 'active' => true ), 'selectors' => self::sel( $selector, $rule . ': {{VALUE}};' ), 'condition' => $if ) ) );
	}

	protected function size( $id, $label, $selector, $rule, $max = 100, $if = array(), $units = array( 'px' ) ) {
		$this->add_responsive_control( $id, array_filter( array( 'label' => $label, 'type' => C::SLIDER, 'size_units' => $units, 'range' => array( 'px' => array( 'min' => 0, 'max' => $max ) ), 'selectors' => self::sel( $selector, $rule . ': {{SIZE}}{{UNIT}};' ), 'condition' => $if ) ) );
	}

	protected function box( $id, $label, $selector, $rule = 'padding', $if = array() ) {
		$this->add_responsive_control( $id, array_filter( array( 'label' => $label, 'type' => C::DIMENSIONS, 'size_units' => array( 'px', '%', 'em' ), 'selectors' => self::sel( $selector, $rule . ': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ), 'condition' => $if ) ) );
	}

	protected function typo( $id, $selector, $if = array(), $label = '' ) {
		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array_filter( array( 'name' => $id, 'label' => $label, 'selector' => self::one( $selector ), 'condition' => $if ) ) );
	}

	protected function border( $id, $selector, $if = array() ) {
		$this->add_group_control( \Elementor\Group_Control_Border::get_type(), array_filter( array( 'name' => $id, 'selector' => self::one( $selector ), 'condition' => $if ) ) );
	}

	protected function shadow( $id, $selector, $label = '', $if = array() ) {
		$this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), array_filter( array( 'name' => $id, 'label' => $label, 'selector' => self::one( $selector ), 'condition' => $if ) ) );
	}

	protected function back( $id, $selector, $if = array() ) {
		$this->add_group_control( \Elementor\Group_Control_Background::get_type(), array_filter( array( 'name' => $id, 'types' => array( 'classic', 'gradient' ), 'selector' => self::one( $selector ), 'condition' => $if ) ) );
	}

	protected function side( $id = 'side', $selector = '', $rule = '--wbwac-side', $if = array() ) {
		$this->add_responsive_control(
			$id,
			array_filter(
				array(
					'label'                => __( 'Alignment', 'wbw-advanced-content' ),
					'type'                 => C::CHOOSE,
					'options'              => array( 'start' => array( 'title' => __( 'Start', 'wbw-advanced-content' ), 'icon' => 'eicon-text-align-left' ), 'center' => array( 'title' => __( 'Centre', 'wbw-advanced-content' ), 'icon' => 'eicon-text-align-center' ), 'end' => array( 'title' => __( 'End', 'wbw-advanced-content' ), 'icon' => 'eicon-text-align-right' ) ),
					'selectors'            => self::sel( $selector, $rule . ': {{VALUE}}; text-align: {{VALUE}};' ),
					'condition'            => $if,
				)
			)
		);
	}

	/** Selector of a group of controls: “a|b” means both. */
	private static function one( $selector ) {
		return '{{WRAPPER}} ' . str_replace( '|', ', {{WRAPPER}} ', $selector );
	}

	private static function sel( $selector, $rule ) {
		$out = array();
		foreach ( explode( '|', $selector ) as $s ) {
			$out[ trim( '{{WRAPPER}} ' . $s ) ] = $rule;
		}
		return $out;
	}

	/** Typography and colour of one text, as a section of its own. */
	protected function text_style( $id, $label, $selector, $if = array() ) {
		$this->open( 's_' . $id, $label, true, $if );
		$this->color( $id . '_c', __( 'Colour', 'wbw-advanced-content' ), $selector );
		$this->typo( $id . '_t', explode( '|', $selector )[0] );
		$this->end_controls_section();
	}

	/** Colours, borders and sizes of buttons, also under the mouse. */
	protected function button_style( $id, $label, $sel, $if = array() ) {
		$hover = implode( '|', array_map( static function ( $s ) {
			return $s . ':hover|' . $s . ':focus-visible';
		}, explode( '|', $sel ) ) );
		$this->open( 's_' . $id, $label, true, $if );
		$this->typo( $id . '_t', $sel );
		$this->start_controls_tabs( $id . '_tabs' );
		$this->start_controls_tab( $id . '_n', array( 'label' => __( 'Normal', 'wbw-advanced-content' ) ) );
		$this->color( $id . '_c', __( 'Text', 'wbw-advanced-content' ), $sel );
		$this->color( $id . '_b', __( 'Background', 'wbw-advanced-content' ), $sel, 'background' );
		$this->end_controls_tab();
		$this->start_controls_tab( $id . '_h', array( 'label' => __( 'Under the mouse', 'wbw-advanced-content' ) ) );
		$this->color( $id . '_hc', __( 'Text', 'wbw-advanced-content' ), $hover );
		$this->color( $id . '_hb', __( 'Background', 'wbw-advanced-content' ), $hover, 'background' );
		$this->color( $id . '_ho', __( 'Border', 'wbw-advanced-content' ), $hover, 'border-color' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->border( $id . '_o', $sel );
		$this->size( $id . '_r', __( 'Round corners', 'wbw-advanced-content' ), $sel, 'border-radius', 60 );
		$this->box( $id . '_p', __( 'Space inside', 'wbw-advanced-content' ), $sel );
		$this->end_controls_section();
	}

	protected static function tags() {
		return array_combine( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' ), array( 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'p', 'div' ) );
	}

	/** Saved templates of Elementor. */
	protected static function templates() {
		static $out = null;
		if ( null === $out ) {
			$out = array( '' => __( 'Choose…', 'wbw-advanced-content' ) );
			foreach ( get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
				$out[ $p->ID ] = $p->post_title . ' (#' . $p->ID . ')';
			}
		}
		return $out;
	}

	/** A note that only the person who designs sees. */
	protected static function note( $text, $url = '', $link = '' ) {
		if ( self::editing() ) {
			echo '<p class="wbwac-note">' . esc_html( $text ) . ( $url ? ' <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $link ) . '</a>' : '' ) . '</p>';
		}
	}

	public static function editing() {
		return \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
	}
}
