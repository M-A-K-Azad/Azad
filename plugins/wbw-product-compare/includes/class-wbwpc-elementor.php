<?php
/**
 * Elementor widgets: comparison table, compare button and counter. Loaded only by Elementor.
 *
 * @package WBWProductCompare
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

abstract class WBWPC_Elementor_Base extends \Elementor\Widget_Base {

	public function get_categories() {
		return array( 'woocommerce-elements', 'general' );
	}

	public function get_keywords() {
		return array( 'wbw', 'compare', 'comparison', 'product', 'woocommerce' );
	}

	public function get_style_depends() {
		return array( 'wbwpc' );
	}

	public function get_script_depends() {
		return array( 'wbwpc' );
	}

	protected static function editing() {
		return \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
	}

	/** Name => array( label, CSS variable, is it a size in px ). */
	protected function variables( $list ) {
		foreach ( $list as $name => $c ) {
			$this->add_control(
				$name,
				$c[2]
					? array( 'label' => $c[0], 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 600, 'selectors' => array( '{{WRAPPER}}' => $c[1] . ': {{VALUE}}px;' ) )
					: array( 'label' => $c[0], 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}}' => $c[1] . ': {{VALUE}};' ) )
			);
		}
	}

	protected function position( $selector ) {
		$this->add_responsive_control( 'align', array( 'label' => __( 'Position', 'wbw-product-compare' ), 'type' => Controls_Manager::CHOOSE, 'options' => array( 'flex-start' => array( 'title' => __( 'Start', 'wbw-product-compare' ), 'icon' => 'eicon-text-align-left' ), 'center' => array( 'title' => __( 'Centre', 'wbw-product-compare' ), 'icon' => 'eicon-text-align-center' ), 'flex-end' => array( 'title' => __( 'End', 'wbw-product-compare' ), 'icon' => 'eicon-text-align-right' ) ), 'selectors' => array( '{{WRAPPER}} ' . $selector => 'display: flex; justify-content: {{VALUE}};' ) ) );
	}

	protected function icon_control() {
		$this->add_control( 'wbwpc_icon', array( 'label' => __( 'Icon', 'wbw-product-compare' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => __( 'As in the settings', 'wbw-product-compare' ) ) + WBWPC_Options::schema()['icon'][4]['choices'] ) );
	}
}

class WBWPC_Elementor_Table extends WBWPC_Elementor_Base {

	public function get_name() {
		return 'wbw_compare_table';
	}

	public function get_title() {
		return __( 'WBW Compare Table', 'wbw-product-compare' );
	}

	public function get_icon() {
		return 'eicon-table';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Comparison', 'wbw-product-compare' ) ) );
		$this->add_control( 'ids', array( 'label' => __( 'Product IDs', 'wbw-product-compare' ), 'type' => Controls_Manager::TEXT, 'placeholder' => '12, 15, 18', 'description' => __( 'Empty: the products that the visitor has chosen.', 'wbw-product-compare' ) ) );
		$this->add_control( 'layout', array( 'label' => __( 'Layout', 'wbw-product-compare' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => __( 'As in the settings', 'wbw-product-compare' ) ) + WBWPC_Options::layouts() ) );
		$this->end_controls_section();

		$this->start_controls_section( 'style', array( 'label' => __( 'Style', 'wbw-product-compare' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'type_name', 'label' => __( 'Product names', 'wbw-product-compare' ), 'selector' => '{{WRAPPER}} .wbwpc-wrap.wbwpc-wrap a.wbwpc-name.wbwpc-name' ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'type_text', 'label' => __( 'Text', 'wbw-product-compare' ), 'selector' => '{{WRAPPER}} .wbwpc-wrap, {{WRAPPER}} .wbwpc-t.wbwpc-t :is(th,td)' ) );
		$this->variables(
			array(
				'col'     => array( __( 'Smallest width of a product (px)', 'wbw-product-compare' ), '--wbwpc-w', true ),
				'pic'     => array( __( 'Largest width of a picture (px)', 'wbw-product-compare' ), '--wbwpc-p', true ),
				'space'   => array( __( 'Space in the cells (px)', 'wbw-product-compare' ), '--wbwpc-pd', true ),
				'round'   => array( __( 'Corners (px)', 'wbw-product-compare' ), '--wbwpc-br', true ),
				'c_body'  => array( __( 'Text', 'wbw-product-compare' ), '--wbwpc-tt', false ),
				'c_back'  => array( __( 'Background', 'wbw-product-compare' ), '--wbwpc-tb', false ),
				'c_label' => array( __( 'Background of the row names', 'wbw-product-compare' ), '--wbwpc-th', false ),
				'c_line'  => array( __( 'Lines', 'wbw-product-compare' ), '--wbwpc-tl', false ),
				'c_diff'  => array( __( 'Background of differences', 'wbw-product-compare' ), '--wbwpc-td', false ),
				'c_btn'   => array( __( 'Buttons', 'wbw-product-compare' ), '--wbwpc-bb', false ),
				'c_btn_t' => array( __( 'Text on buttons', 'wbw-product-compare' ), '--wbwpc-bt', false ),
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = '';
		if ( self::editing() && '' === trim( (string) $s['ids'] ) ) {
			// In the editor: an example with real products, because the shopper's own ones are not known.
			$html = WBWPC_Page::fixed( WBWPC_List::parse( implode( '_', wc_get_products( array( 'limit' => 3, 'status' => 'publish', 'return' => 'ids' ) ) ) ), $s['layout'] );
		}
		echo $html ? $html : WBWPC_Page::shortcode( array( 'ids' => (string) $s['ids'], 'layout' => (string) $s['layout'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
	}
}

class WBWPC_Elementor_Button extends WBWPC_Elementor_Base {

	public function get_name() {
		return 'wbw_compare_product_button';
	}

	public function get_title() {
		return __( 'WBW Compare Button', 'wbw-product-compare' );
	}

	public function get_icon() {
		return 'eicon-button';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Button', 'wbw-product-compare' ) ) );
		$this->add_control( 'product', array( 'label' => __( 'Product ID', 'wbw-product-compare' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'description' => __( 'Empty: the product of the page or card.', 'wbw-product-compare' ) ) );
		$this->add_control( 'show', array( 'label' => __( 'Show', 'wbw-product-compare' ), 'type' => Controls_Manager::SELECT, 'default' => 'both', 'options' => WBWPC_Options::schema()['loop_style'][4]['choices'] ) );
		$this->add_control( 'text', array( 'label' => __( 'Text', 'wbw-product-compare' ), 'type' => Controls_Manager::TEXT, 'placeholder' => WBWPC_Options::text( 't_add' ) ) );
		$this->icon_control();
		$this->position( '.wbwpc' );
		$this->end_controls_section();

		$this->start_controls_section( 'style', array( 'label' => __( 'Style', 'wbw-product-compare' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'type', 'selector' => '{{WRAPPER}} .wbwpc .wbwpc-btn.wbwpc-btn' ) );
		$this->variables(
			array(
				'size'     => array( __( 'Icon size (px)', 'wbw-product-compare' ), '--wbwpc-i', true ),
				'radius'   => array( __( 'Corners (px)', 'wbw-product-compare' ), '--wbwpc-r', true ),
				'c_text'   => array( __( 'Icon and text', 'wbw-product-compare' ), '--wbwpc-ct', false ),
				'c_bg'     => array( __( 'Background', 'wbw-product-compare' ), '--wbwpc-cb', false ),
				'c_border' => array( __( 'Border', 'wbw-product-compare' ), '--wbwpc-cl', false ),
				'c_on'     => array( __( 'Colour after it is added', 'wbw-product-compare' ), '--wbwpc-on', false ),
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$text = isset( $s['text'] ) ? sanitize_text_field( $s['text'] ) : '';
		$html = WBWPC_Buttons::shortcode( array( 'id' => absint( $s['product'] ), 'style' => $s['show'], 'icon' => $s['wbwpc_icon'], 'text' => $text ) );
		if ( ! $html && self::editing() ) {
			$html = WBWPC_Buttons::button( null, $s['show'], 'wbwpc-inline', $s['wbwpc_icon'], $text ); // No product in the editor: an example.
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
	}
}

class WBWPC_Elementor_Count extends WBWPC_Elementor_Base {

	public function get_name() {
		return 'wbw_compare_count';
	}

	public function get_title() {
		return __( 'WBW Compare Counter', 'wbw-product-compare' );
	}

	public function get_icon() {
		return 'eicon-counter';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Counter', 'wbw-product-compare' ) ) );
		$this->add_control( 'text', array( 'label' => __( 'Text', 'wbw-product-compare' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Compare', 'wbw-product-compare' ) ) );
		$this->icon_control();
		$this->position( '.wbwpc-counter' );
		$this->end_controls_section();

		$this->start_controls_section( 'style', array( 'label' => __( 'Style', 'wbw-product-compare' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_control( 'c_text', array( 'label' => __( 'Icon and text', 'wbw-product-compare' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .wbwpc-count' => 'color: {{VALUE}};' ) ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'type', 'selector' => '{{WRAPPER}} .wbwpc-count' ) );
		$this->variables(
			array(
				'size' => array( __( 'Icon size (px)', 'wbw-product-compare' ), '--wbwpc-i', true ),
				'c_on' => array( __( 'Background of the number', 'wbw-product-compare' ), '--wbwpc-on', false ),
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo '<div class="wbwpc-counter">' . WBWPC_Buttons::count( array( 'text' => sanitize_text_field( (string) $s['text'] ), 'icon' => $s['wbwpc_icon'] ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
	}
}
