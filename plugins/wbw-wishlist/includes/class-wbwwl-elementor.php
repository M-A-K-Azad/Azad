<?php
/**
 * Elementor widgets: the wishlist, the button and the counter. Loaded only by Elementor.
 *
 * @package WBWWishlist
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;

abstract class WBWWL_Elementor_Base extends \Elementor\Widget_Base {

	public function get_categories() {
		return array( 'woocommerce-elements', 'general' );
	}

	public function get_keywords() {
		return array( 'wbw', 'wishlist', 'favourites', 'heart', 'woocommerce' );
	}

	public function get_style_depends() {
		return array( 'wbwwl' );
	}

	public function get_script_depends() {
		return array( 'wbwwl' );
	}

	/** A colour or size that sets one of the plugin's CSS variables for this widget only. */
	protected function variable( $name, $label, $var, $size = false ) {
		$this->add_control(
			$name,
			$size
				? array( 'label' => $label, 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 100, 'selectors' => array( '{{WRAPPER}}' => $var . ': {{VALUE}}px;' ) )
				: array( 'label' => $label, 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}}' => $var . ': {{VALUE}};' ) )
		);
	}

	protected function icon_control() {
		$this->add_control( 'wbwwl_icon', array( 'label' => __( 'Icon', 'wbw-wishlist' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => __( 'As in the settings', 'wbw-wishlist' ), 'heart' => __( 'Heart', 'wbw-wishlist' ), 'star' => __( 'Star', 'wbw-wishlist' ), 'bookmark' => __( 'Bookmark', 'wbw-wishlist' ) ) ) );
	}

	protected function editing() {
		return \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
	}
}

class WBWWL_Elementor_List extends WBWWL_Elementor_Base {

	public function get_name() {
		return 'wbw_wishlist';
	}

	public function get_title() {
		return __( 'WBW Wishlist', 'wbw-wishlist' );
	}

	public function get_icon() {
		return 'eicon-heart-o';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Wishlist', 'wbw-wishlist' ) ) );
		$this->add_control( 'layout', array( 'label' => __( 'Layout', 'wbw-wishlist' ), 'type' => Controls_Manager::SELECT, 'default' => '', 'options' => array( '' => __( 'As in the settings', 'wbw-wishlist' ) ) + WBWWL_Options::layouts() ) );
		$this->add_responsive_control( 'columns', array( 'label' => __( 'Grid columns', 'wbw-wishlist' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 6, 'selectors' => array( '{{WRAPPER}}' => '--wbwwl-n: {{VALUE}};' ) ) );
		$this->end_controls_section();
		$this->start_controls_section( 'style', array( 'label' => __( 'Style', 'wbw-wishlist' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->add_group_control( Group_Control_Typography::get_type(), array( 'name' => 'name_type', 'label' => __( 'Product name', 'wbw-wishlist' ), 'selector' => '{{WRAPPER}} .wbwwl-page .wbwwl-items a.wbwwl-name' ) );
		$this->add_control( 'name_color', array( 'label' => __( 'Product name', 'wbw-wishlist' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .wbwwl-page .wbwwl-items a.wbwwl-name' => 'color: {{VALUE}};' ) ) );
		$this->add_control( 'button_bg', array( 'label' => __( 'Button background', 'wbw-wishlist' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .button.wbwwl-b.wbwwl-b:not(.wbwwl-b2)' => 'background-color: {{VALUE}}; border-color: {{VALUE}};' ) ) );
		$this->add_control( 'button_color', array( 'label' => __( 'Button text', 'wbw-wishlist' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .button.wbwwl-b.wbwwl-b:not(.wbwwl-b2)' => 'color: {{VALUE}};' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		echo WBWWL_Page::shortcode( array( 'layout' => $this->get_settings_for_display( 'layout' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
	}
}

class WBWWL_Elementor_Button extends WBWWL_Elementor_Base {

	public function get_name() {
		return 'wbw_wishlist_button';
	}

	public function get_title() {
		return __( 'WBW Wishlist Button', 'wbw-wishlist' );
	}

	public function get_icon() {
		return 'eicon-heart';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Button', 'wbw-wishlist' ) ) );
		$this->add_control( 'product', array( 'label' => __( 'Product ID', 'wbw-wishlist' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'description' => __( 'Empty: the product of the page or card.', 'wbw-wishlist' ) ) );
		$this->add_control( 'show', array( 'label' => __( 'Show', 'wbw-wishlist' ), 'type' => Controls_Manager::SELECT, 'default' => 'both', 'options' => array( 'icon' => __( 'Icon only', 'wbw-wishlist' ), 'both' => __( 'Icon and text', 'wbw-wishlist' ), 'text' => __( 'Text only', 'wbw-wishlist' ) ) ) );
		$this->icon_control();
		$this->add_responsive_control( 'align', array( 'label' => __( 'Position', 'wbw-wishlist' ), 'type' => Controls_Manager::CHOOSE, 'options' => array( 'flex-start' => array( 'title' => __( 'Start', 'wbw-wishlist' ), 'icon' => 'eicon-text-align-left' ), 'center' => array( 'title' => __( 'Centre', 'wbw-wishlist' ), 'icon' => 'eicon-text-align-center' ), 'flex-end' => array( 'title' => __( 'End', 'wbw-wishlist' ), 'icon' => 'eicon-text-align-right' ) ), 'selectors' => array( '{{WRAPPER}} .wbwwl' => 'justify-content: {{VALUE}};' ) ) );
		$this->end_controls_section();
		$this->start_controls_section( 'style', array( 'label' => __( 'Style', 'wbw-wishlist' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->variable( 'size', __( 'Icon size (px)', 'wbw-wishlist' ), '--wbwwl-i', true );
		$this->variable( 'font', __( 'Text size (px)', 'wbw-wishlist' ), '--wbwwl-f', true );
		$this->variable( 'radius', __( 'Corners (px)', 'wbw-wishlist' ), '--wbwwl-r', true );
		$this->variable( 'c_icon', __( 'Icon', 'wbw-wishlist' ), '--wbwwl-ci' );
		$this->variable( 'c_added', __( 'Icon when saved', 'wbw-wishlist' ), '--wbwwl-ca' );
		$this->variable( 'c_text', __( 'Text colour', 'wbw-wishlist' ), '--wbwwl-ct' );
		$this->variable( 'c_bg', __( 'Background', 'wbw-wishlist' ), '--wbwwl-cb' );
		$this->variable( 'c_border', __( 'Border colour', 'wbw-wishlist' ), '--wbwwl-cl' );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = WBWWL_Buttons::shortcode( array( 'id' => absint( $s['product'] ), 'style' => $s['show'], 'icon' => $s['wbwwl_icon'] ) );
		if ( ! $html && $this->editing() ) {
			$html = WBWWL_Buttons::button( 0, $s['show'], '', $s['wbwwl_icon'] ); // No product in the editor: an example.
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
	}
}

class WBWWL_Elementor_Count extends WBWWL_Elementor_Base {

	public function get_name() {
		return 'wbw_wishlist_count';
	}

	public function get_title() {
		return __( 'WBW Wishlist Counter', 'wbw-wishlist' );
	}

	public function get_icon() {
		return 'eicon-counter';
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Counter', 'wbw-wishlist' ) ) );
		$this->add_control( 'text', array( 'label' => __( 'Text', 'wbw-wishlist' ), 'type' => Controls_Manager::TEXT, 'default' => '' ) );
		$this->icon_control();
		$this->end_controls_section();
		$this->start_controls_section( 'style', array( 'label' => __( 'Style', 'wbw-wishlist' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$this->variable( 'size', __( 'Icon size (px)', 'wbw-wishlist' ), '--wbwwl-i', true );
		$this->add_control( 'color', array( 'label' => __( 'Icon and text', 'wbw-wishlist' ), 'type' => Controls_Manager::COLOR, 'selectors' => array( '{{WRAPPER}} .wbwwl-count' => 'color: {{VALUE}};' ) ) );
		$this->variable( 'badge', __( 'Number background', 'wbw-wishlist' ), '--wbwwl-ca' );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo WBWWL_Buttons::count( array( 'text' => $s['text'], 'icon' => $s['wbwwl_icon'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
	}
}
