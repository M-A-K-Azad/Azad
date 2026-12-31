<?php
/**
 * What all widgets share: short forms of controls, the product, notes for the person who designs.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

abstract class WBWEW_Widget extends \Elementor\Widget_Base {

	/** Key in WBWEW_Options::widgets(). */
	const KEY = '';

	public function get_name() {
		return 'wbwew_' . static::KEY;
	}

	public function get_title() {
		return 'WBW ' . WBWEW_Options::widget( static::KEY )[0];
	}

	public function get_icon() {
		return WBWEW_Options::widget( static::KEY )[2];
	}

	public function get_keywords() {
		return array( 'wbw', 'woocommerce', 'product', 'shop', 'store' );
	}

	public function get_categories() {
		return array( 'wbwew' );
	}

	public function get_style_depends() {
		return array( 'wbwew' );
	}

	public function get_script_depends() {
		return array( 'wbwew' );
	}

	public function get_custom_help_url() {
		return 'https://webbuilderwordpress.com/wbw-woocommerce-widgets-plugin/';
	}

	/** Prices, stock and the current product change, so Elementor must not keep the HTML. */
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

	/** Products or terms, searched while typing. */
	protected function find( $id, $label, $kind, $if = array(), $multiple = true, $help = '' ) {
		$this->add_control( $id, array_filter( array( 'label' => $label, 'type' => 'wbwew_find', 'kind' => $kind, 'multiple' => $multiple, 'label_block' => true, 'condition' => $if, 'description' => $help ) ) + array( 'default' => $multiple ? array() : '' ) );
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
		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array_filter( array( 'name' => $id, 'label' => $label, 'selector' => '{{WRAPPER}} ' . $selector, 'condition' => $if ) ) );
	}

	protected function border( $id, $selector, $if = array() ) {
		$this->add_group_control( \Elementor\Group_Control_Border::get_type(), array_filter( array( 'name' => $id, 'selector' => '{{WRAPPER}} ' . $selector, 'condition' => $if ) ) );
	}

	protected function shadow( $id, $selector, $label = '', $if = array() ) {
		$this->add_group_control( \Elementor\Group_Control_Box_Shadow::get_type(), array_filter( array( 'name' => $id, 'label' => $label, 'selector' => '{{WRAPPER}} ' . $selector, 'condition' => $if ) ) );
	}

	protected function back( $id, $selector, $if = array() ) {
		$this->add_group_control( \Elementor\Group_Control_Background::get_type(), array_filter( array( 'name' => $id, 'types' => array( 'classic', 'gradient' ), 'selector' => '{{WRAPPER}} ' . $selector, 'condition' => $if ) ) );
	}

	protected function side( $id = 'side', $selector = '', $rule = '--wbwew-side', $if = array() ) {
		$this->add_responsive_control(
			$id,
			array_filter(
				array(
					'label'                => __( 'Alignment', 'wbw-woocommerce-widgets' ),
					'type'                 => C::CHOOSE,
					'options'              => array( 'start' => array( 'title' => __( 'Start', 'wbw-woocommerce-widgets' ), 'icon' => 'eicon-text-align-left' ), 'center' => array( 'title' => __( 'Centre', 'wbw-woocommerce-widgets' ), 'icon' => 'eicon-text-align-center' ), 'end' => array( 'title' => __( 'End', 'wbw-woocommerce-widgets' ), 'icon' => 'eicon-text-align-right' ) ),
					'selectors'            => self::sel( $selector, $rule . ': {{VALUE}}; text-align: {{VALUE}};' ),
					'condition'            => $if,
				)
			)
		);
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
		$this->color( $id . '_c', __( 'Colour', 'wbw-woocommerce-widgets' ), $selector );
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
		$this->start_controls_tab( $id . '_n', array( 'label' => __( 'Normal', 'wbw-woocommerce-widgets' ) ) );
		$this->color( $id . '_c', __( 'Text', 'wbw-woocommerce-widgets' ), $sel );
		$this->color( $id . '_b', __( 'Background', 'wbw-woocommerce-widgets' ), $sel, 'background' );
		$this->end_controls_tab();
		$this->start_controls_tab( $id . '_h', array( 'label' => __( 'Under the mouse', 'wbw-woocommerce-widgets' ) ) );
		$this->color( $id . '_hc', __( 'Text', 'wbw-woocommerce-widgets' ), $hover );
		$this->color( $id . '_hb', __( 'Background', 'wbw-woocommerce-widgets' ), $hover, 'background' );
		$this->color( $id . '_ho', __( 'Border', 'wbw-woocommerce-widgets' ), $hover, 'border-color' );
		$this->end_controls_tab();
		$this->end_controls_tabs();
		$this->border( $id . '_o', $sel );
		$this->size( $id . '_r', __( 'Round corners', 'wbw-woocommerce-widgets' ), $sel, 'border-radius', 60 );
		$this->box( $id . '_p', __( 'Space inside', 'wbw-woocommerce-widgets' ), $sel );
		$this->end_controls_section();
	}

	/** The control for the product of a single widget. */
	protected function product_control() {
		$this->find( 'product', __( 'Product', 'wbw-woocommerce-widgets' ), 'product', array(), false, __( 'Empty: the product of the page or of the card.', 'wbw-woocommerce-widgets' ) );
	}

	protected static function tags() {
		return array_combine( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div' ), array( 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'p', 'div' ) );
	}

	/** Saved templates of Elementor. */
	protected static function templates() {
		static $out = null;
		if ( null === $out ) {
			$out = array( '' => __( 'Choose…', 'wbw-woocommerce-widgets' ) );
			foreach ( get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
				$out[ $p->ID ] = $p->post_title . ' (#' . $p->ID . ')';
			}
		}
		return $out;
	}

	protected static function badge_types() {
		return array( 'sale' => __( 'Sale', 'wbw-woocommerce-widgets' ), 'new' => __( 'New', 'wbw-woocommerce-widgets' ), 'out' => __( 'Sold out', 'wbw-woocommerce-widgets' ), 'few' => __( 'Almost gone', 'wbw-woocommerce-widgets' ), 'featured' => __( 'Our tip (featured)', 'wbw-woocommerce-widgets' ), 'own' => __( 'Your own text', 'wbw-woocommerce-widgets' ), 'plugin' => __( 'From WBW Product Badges', 'wbw-woocommerce-widgets' ) );
	}

	/** Controls of the badges, for lists and for the badge widget. */
	protected function badge_controls( $id, $default, $if = array() ) {
		$this->many( $id, __( 'Badges', 'wbw-woocommerce-widgets' ), self::badge_types(), $default, $if );
		$on = array( $id . '!' => array() ) + $if;
		$this->pick( 'badge_sale', __( 'Sale badge shows', 'wbw-woocommerce-widgets' ), array( 'percent' => __( 'Percent, such as -20%', 'wbw-woocommerce-widgets' ), 'amount' => __( 'Amount that is saved', 'wbw-woocommerce-widgets' ), 'text' => __( 'The word “Sale”', 'wbw-woocommerce-widgets' ) ), 'percent', $on );
		$this->num( 'badge_days', __( '“New” for how many days', 'wbw-woocommerce-widgets' ), 30, 1, 999, $on );
		$this->num( 'badge_few', __( '“Almost gone” from how many pieces', 'wbw-woocommerce-widgets' ), 5, 1, 999, $on );
		$this->text( 'badge_own', __( 'Your own text', 'wbw-woocommerce-widgets' ), '', $on );
		$this->pick( 'badge_shape', __( 'Shape', 'wbw-woocommerce-widgets' ), array( 'pill' => __( 'Round ends', 'wbw-woocommerce-widgets' ), 'box' => __( 'Rectangle', 'wbw-woocommerce-widgets' ), 'dot' => __( 'Circle', 'wbw-woocommerce-widgets' ), 'flag' => __( 'Flag', 'wbw-woocommerce-widgets' ) ), 'pill', $on );
	}

	protected function badge_style( $if = array() ) {
		$this->open( 's_badge', __( 'Badges', 'wbw-woocommerce-widgets' ), true, $if );
		$this->typo( 'badge_t', '.wbwew-badge' );
		$this->color( 'badge_c', __( 'Text', 'wbw-woocommerce-widgets' ), '.wbwew-badge' );
		foreach ( array_diff_key( self::badge_types(), array( 'plugin' => 1 ) ) as $k => $l ) {
			$this->color( 'badge_' . $k . '_b', $l, '.b-' . $k, 'background' );
		}
		$this->end_controls_section();
	}

	/** A note that only the person who designs sees. */
	protected static function note( $text, $url = '', $link = '' ) {
		if ( WBWEW_Data::editing() ) {
			echo '<p class="wbwew-note">' . esc_html( $text ) . ( $url ? ' <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $link ) . '</a>' : '' ) . '</p>';
		}
	}

	/** The product of a single widget, with a note when there is none. */
	protected function the_product( $s ) {
		$p = WBWEW_Data::product( $s['product'] ?? 0 );
		if ( ! $p ) {
			self::note( __( 'No product here. Choose one in the settings of this widget.', 'wbw-woocommerce-widgets' ) );
		}
		return $p;
	}
}
