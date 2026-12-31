<?php
/**
 * Elementor widgets: logo, menu, search, cart, account, copyright and template. Loaded only by Elementor.
 *
 * @package WBWHeaderFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;
use Elementor\Group_Control_Typography as Typo;

abstract class WBWHF_Widget extends \Elementor\Widget_Base {

	public static function all() {
		$list = array( 'WBWHF_Logo', 'WBWHF_Nav', 'WBWHF_Search', 'WBWHF_Account', 'WBWHF_Copyright', 'WBWHF_Block' );
		if ( class_exists( 'WooCommerce' ) ) {
			$list[] = 'WBWHF_Cart';
		}
		return $list;
	}

	public function get_categories() {
		return array( 'wbwhf' );
	}

	public function get_style_depends() {
		return array( 'wbwhf' );
	}

	public function get_script_depends() {
		return array( 'wbwhf' );
	}

	public function get_custom_help_url() {
		return 'https://webbuilderwordpress.com/wbw-header-footer-builder-plugin/';
	}

	/* Short forms of the controls that several widgets use. */

	protected function open( $id, $label, $style = false, $if = array() ) {
		$this->start_controls_section( 'sec_' . $id, array_filter( array( 'label' => $label, 'tab' => $style ? C::TAB_STYLE : C::TAB_CONTENT, 'condition' => $if ) ) );
	}

	protected function color( $id, $label, $var, $if = array() ) {
		$this->add_control( $id, array_filter( array( 'label' => $label, 'type' => C::COLOR, 'global' => array( 'active' => true ), 'selectors' => array( '{{WRAPPER}}' => '--wbwhf-' . $var . ': {{VALUE}};' ), 'condition' => $if ) ) );
	}

	protected function size( $id, $label, $var, $max, $if = array(), $units = array( 'px' ) ) {
		$range = array( 'px' => array( 'min' => 0, 'max' => $max ) );
		$this->add_responsive_control( $id, array_filter( array( 'label' => $label, 'type' => C::SLIDER, 'size_units' => $units, 'range' => $range, 'selectors' => array( '{{WRAPPER}}' => '--wbwhf-' . $var . ': {{SIZE}}{{UNIT}};' ), 'condition' => $if ) ) );
	}

	protected function side( $if = array() ) {
		$this->add_responsive_control(
			'side',
			array_filter(
				array(
					'label'     => __( 'Position', 'wbw-header-footer-builder' ),
					'type'      => C::CHOOSE,
					'options'   => array( 'flex-start' => array( 'title' => __( 'Start', 'wbw-header-footer-builder' ), 'icon' => 'eicon-h-align-left' ), 'center' => array( 'title' => __( 'Centre', 'wbw-header-footer-builder' ), 'icon' => 'eicon-h-align-center' ), 'flex-end' => array( 'title' => __( 'End', 'wbw-header-footer-builder' ), 'icon' => 'eicon-h-align-right' ) ),
					'selectors' => array( '{{WRAPPER}}' => '--wbwhf-side: {{VALUE}};' ),
					'condition' => $if,
				)
			)
		);
	}

	protected function pick( $id, $label, $options, $default, $if = array(), $more = array() ) {
		$this->add_control( $id, array_filter( array( 'label' => $label, 'type' => C::SELECT, 'options' => $options, 'condition' => $if ) + $more ) + array( 'default' => $default ) );
	}

	protected function yes( $id, $label, $default = 'yes', $if = array(), $help = '' ) {
		$this->add_control( $id, array_filter( array( 'label' => $label, 'type' => C::SWITCHER, 'condition' => $if, 'description' => $help ) ) + array( 'default' => $default ) );
	}

	protected function text( $id, $label, $default = '', $if = array(), $help = '', $hint = '' ) {
		$this->add_control( $id, array_filter( array( 'label' => $label, 'type' => C::TEXT, 'label_block' => true, 'condition' => $if, 'description' => $help, 'placeholder' => $hint, 'dynamic' => array( 'active' => true ) ) ) + array( 'default' => $default ) );
	}

	protected function typo( $name, $selector, $label = '', $if = array() ) {
		$this->add_group_control( Typo::get_type(), array_filter( array( 'name' => $name, 'label' => $label, 'selector' => '{{WRAPPER}} ' . $selector, 'condition' => $if ) ) );
	}

	protected static function editing() {
		return \Elementor\Plugin::$instance->editor->is_edit_mode() || \Elementor\Plugin::$instance->preview->is_preview_mode();
	}

	/** A note that only the person who designs sees. */
	protected static function note( $text, $url = '' ) {
		if ( self::editing() ) {
			echo '<p class="wbwhf-note">' . esc_html( $text ) . ( $url ? ' <a href="' . esc_url( $url ) . '" target="_blank">' . esc_html__( 'Open', 'wbw-header-footer-builder' ) . '</a>' : '' ) . '</p>';
		}
	}

	protected static function icon( $name ) {
		$p = array(
			'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21"/>',
			'cart'   => '<path d="M2.5 3.5h2.7l2.3 11.2h10.7l2.2-8H6"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/>',
			'bag'    => '<path d="M5 8h14l1 12.5H4z"/><path d="M8.5 10.5V7a3.5 3.5 0 0 1 7 0v3.5"/>',
			'basket' => '<path d="M3 9.5h18L19 20H5z"/><path d="M7.5 9.5L11 3.5M16.5 9.5L13 3.5"/>',
			'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c.6-4 3.5-6 7.5-6s6.9 2 7.5 6"/>',
			'burger' => '<path d="M3.5 6.5h17M3.5 12h17M3.5 17.5h17"/>',
			'dots'   => '<circle cx="5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="19" cy="12" r="1.2"/>',
			'close'  => '<path d="M5.5 5.5l13 13M18.5 5.5l-13 13"/>',
		);
		return '<svg class="wbwhf-i" viewBox="0 0 24 24" aria-hidden="true">' . $p[ $name ] . '</svg>';
	}

	protected function uid() {
		return 'wbwhf-' . $this->get_id() . '-' . wp_unique_id();
	}

	protected static function blocks() {
		$out = array( '' => __( 'None', 'wbw-header-footer-builder' ) );
		foreach ( WBWHF_Templates::all( 'block' ) as $t ) {
			$out[ $t['id'] ] = $t['title'];
		}
		return $out;
	}
}

class WBWHF_Logo extends WBWHF_Widget {

	public function get_name() {
		return 'wbwhf_logo';
	}

	public function get_title() {
		return __( 'WBW Logo', 'wbw-header-footer-builder' );
	}

	public function get_icon() {
		return 'eicon-site-logo';
	}

	public function get_keywords() {
		return array( 'wbw', 'logo', 'site title', 'header' );
	}

	protected function register_controls() {
		$own = array( 'source' => 'own' );
		$pic = array( 'source!' => 'title' );
		$this->open( 'c', __( 'Logo', 'wbw-header-footer-builder' ) );
		$this->pick( 'source', __( 'Show', 'wbw-header-footer-builder' ), array( 'site' => __( 'Logo of the website', 'wbw-header-footer-builder' ), 'own' => __( 'Another picture', 'wbw-header-footer-builder' ), 'title' => __( 'Name of the website', 'wbw-header-footer-builder' ) ), 'site', array(), array( 'description' => __( 'The logo of the website is set under Appearance. Without a logo the name of the website is shown.', 'wbw-header-footer-builder' ) ) );
		$this->add_control( 'image', array( 'label' => __( 'Picture', 'wbw-header-footer-builder' ), 'type' => C::MEDIA, 'condition' => $own ) );
		$this->add_control( 'image2', array( 'label' => __( 'Picture while the header is sticky', 'wbw-header-footer-builder' ), 'type' => C::MEDIA, 'description' => __( 'For example a dark logo for a transparent header with a light logo.', 'wbw-header-footer-builder' ), 'condition' => $pic ) );
		$this->yes( 'tagline', __( 'Tagline', 'wbw-header-footer-builder' ), '' );
		$this->pick( 'to', __( 'Link', 'wbw-header-footer-builder' ), array( 'home' => __( 'Home page', 'wbw-header-footer-builder' ), 'own' => __( 'Another address', 'wbw-header-footer-builder' ), 'none' => __( 'None', 'wbw-header-footer-builder' ) ), 'home' );
		$this->add_control( 'link', array( 'label' => __( 'Address', 'wbw-header-footer-builder' ), 'type' => C::URL, 'dynamic' => array( 'active' => true ), 'condition' => array( 'to' => 'own' ) ) );
		$this->side();
		$this->end_controls_section();
		$this->open( 's', __( 'Logo', 'wbw-header-footer-builder' ), true );
		$this->size( 'w', __( 'Width', 'wbw-header-footer-builder' ), 'logo', 600, $pic, array( 'px', '%', 'vw' ) );
		$this->color( 'c1', __( 'Name', 'wbw-header-footer-builder' ), 'c' );
		$this->typo( 't1', '.wbwhf-name', __( 'Name', 'wbw-header-footer-builder' ) );
		$this->color( 'c2', __( 'Tagline', 'wbw-header-footer-builder' ), 'c2', array( 'tagline' => 'yes' ) );
		$this->typo( 't2', '.wbwhf-tag', __( 'Tagline', 'wbw-header-footer-builder' ), array( 'tagline' => 'yes' ) );
		$this->end_controls_section();
	}

	private static function img( $id, $url, $class, $alt ) {
		$atts = array( 'class' => $class, 'alt' => $alt, 'loading' => 'eager', 'decoding' => 'async' );
		$html = $id ? wp_get_attachment_image( $id, 'full', false, $atts ) : '';
		return $html || ! $url ? $html : '<img src="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '" alt="' . esc_attr( $alt ) . '">';
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$name = get_bloginfo( 'name', 'display' );
		$html = '';
		if ( 'site' === $s['source'] ) {
			$html = self::img( (int) get_theme_mod( 'custom_logo' ), '', 'is-a', $name );
			if ( ! $html && (int) get_option( 'site_logo' ) ) {
				$html = self::img( (int) get_option( 'site_logo' ), '', 'is-a', $name );
			}
		} elseif ( 'own' === $s['source'] && ! empty( $s['image']['url'] ) ) {
			$html = self::img( (int) $s['image']['id'], $s['image']['url'], 'is-a', $name );
		}
		$two = '';
		if ( $html && ! empty( $s['image2']['url'] ) ) {
			$two = self::img( (int) $s['image2']['id'], $s['image2']['url'], 'is-b', $name );
		}
		$html = $html ? '<span class="wbwhf-pic' . ( $two ? ' has-two' : '' ) . '">' . $html . $two . '</span>' : '<span class="wbwhf-name">' . esc_html( $name ) . '</span>';
		if ( 'yes' === $s['tagline'] && '' !== get_bloginfo( 'description' ) ) {
			$html .= '<span class="wbwhf-tag">' . esc_html( get_bloginfo( 'description', 'display' ) ) . '</span>';
		}
		$tag = 'span';
		$this->add_render_attribute( 'a', 'class', 'wbwhf-logo' );
		if ( 'home' === $s['to'] ) {
			$tag = 'a';
			$this->add_render_attribute( 'a', array( 'href' => esc_url( home_url( '/' ) ), 'rel' => 'home' ) );
		} elseif ( 'own' === $s['to'] && ! empty( $s['link']['url'] ) ) {
			$tag = 'a';
			$this->add_link_attributes( 'a', $s['link'] );
		}
		echo '<div class="wbwhf-w"><' . $tag . ' ' . $this->get_render_attribute_string( 'a' ) . '>' . $html . '</' . $tag . '></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}
}

class WBWHF_Nav extends WBWHF_Widget {

	public function get_name() {
		return 'wbwhf_menu';
	}

	public function get_title() {
		return __( 'WBW Menu', 'wbw-header-footer-builder' );
	}

	public function get_icon() {
		return 'eicon-nav-menu';
	}

	public function get_keywords() {
		return array( 'wbw', 'menu', 'navigation', 'mega menu', 'mobile menu', 'header' );
	}

	protected function register_controls() {
		$menus = array( '' => __( 'Main menu of the website', 'wbw-header-footer-builder' ) );
		foreach ( wp_get_nav_menus() as $m ) {
			$menus[ $m->slug ] = $m->name;
		}
		$h     = array( 'layout' => 'h' );
		$panel = array( 'bp!' => 'never' );
		$this->open( 'c', __( 'Menu', 'wbw-header-footer-builder' ) );
		/* translators: %s: link */
		$this->pick( 'menu', __( 'Menu', 'wbw-header-footer-builder' ), $menus, '', array(), array( 'description' => sprintf( __( 'Make and change menus, badges and mega menus under %s.', 'wbw-header-footer-builder' ), '<a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '" target="_blank">' . __( 'Appearance > Menus', 'wbw-header-footer-builder' ) . '</a>' ) ) );
		$this->text( 'label', __( 'Name for screen readers', 'wbw-header-footer-builder' ), '', array(), '', __( 'Main menu', 'wbw-header-footer-builder' ) );
		$this->pick( 'layout', __( 'Direction', 'wbw-header-footer-builder' ), array( 'h' => __( 'In a row', 'wbw-header-footer-builder' ), 'v' => __( 'Below each other', 'wbw-header-footer-builder' ) ), 'h' );
		$this->pick( 'depth', __( 'Levels', 'wbw-header-footer-builder' ), array( '0' => __( 'All', 'wbw-header-footer-builder' ), '1' => '1', '2' => '2', '3' => '3' ), '0' );
		$this->pick( 'mark', __( 'Mark of the current page and on hover', 'wbw-header-footer-builder' ), array( 'none' => __( 'Colour only', 'wbw-header-footer-builder' ), 'under' => __( 'Line below', 'wbw-header-footer-builder' ), 'over' => __( 'Line above', 'wbw-header-footer-builder' ), 'fill' => __( 'Background', 'wbw-header-footer-builder' ) ), 'under' );
		$this->yes( 'arrow', __( 'Arrow at items with a submenu', 'wbw-header-footer-builder' ), 'yes' );
		$this->side();
		$this->end_controls_section();

		$this->open( 'm', __( 'On phones', 'wbw-header-footer-builder' ) );
		$this->pick( 'bp', __( 'Menu button instead of the menu', 'wbw-header-footer-builder' ), array( 'phone' => __( 'On phones', 'wbw-header-footer-builder' ), 'tablet' => __( 'On phones and tablets', 'wbw-header-footer-builder' ), 'own' => __( 'Below a width of my choice', 'wbw-header-footer-builder' ), 'always' => __( 'Always', 'wbw-header-footer-builder' ), 'never' => __( 'Never', 'wbw-header-footer-builder' ) ), 'tablet' );
		$this->add_control( 'bpx', array( 'label' => __( 'Width (px)', 'wbw-header-footer-builder' ), 'type' => C::NUMBER, 'default' => 900, 'min' => 200, 'max' => 4000, 'condition' => array( 'bp' => 'own' ) ) );
		$this->pick( 'panel', __( 'The button opens', 'wbw-header-footer-builder' ), array( 'end' => __( 'A panel from the right', 'wbw-header-footer-builder' ), 'start' => __( 'A panel from the left', 'wbw-header-footer-builder' ), 'full' => __( 'The whole screen', 'wbw-header-footer-builder' ), 'drop' => __( 'A list below the header', 'wbw-header-footer-builder' ) ), 'end', $panel );
		$this->pick( 'burger', __( 'Icon', 'wbw-header-footer-builder' ), array( 'burger' => __( 'Three lines', 'wbw-header-footer-builder' ), 'dots' => __( 'Three dots', 'wbw-header-footer-builder' ), 'none' => __( 'Only text', 'wbw-header-footer-builder' ) ), 'burger', $panel );
		$this->text( 'btext', __( 'Text of the button', 'wbw-header-footer-builder' ), '', $panel );
		$this->text( 'ptitle', __( 'Title of the panel', 'wbw-header-footer-builder' ), '', array( 'bp!' => 'never', 'panel!' => 'drop' ), '', __( 'Menu', 'wbw-header-footer-builder' ) );
		$this->pick( 'extra', __( 'Block below the menu in the panel', 'wbw-header-footer-builder' ), self::blocks(), '', $panel, array( 'description' => __( 'For example a phone number and social icons. Add a template of the type “Block” first.', 'wbw-header-footer-builder' ) ) );
		$this->end_controls_section();

		$this->open( 's1', __( 'Menu', 'wbw-header-footer-builder' ), true );
		$this->typo( 't1', '.wbwhf-menu > li > a' );
		$this->color( 'c', __( 'Text', 'wbw-header-footer-builder' ), 'c' );
		$this->color( 'ch', __( 'Text on hover', 'wbw-header-footer-builder' ), 'ch' );
		$this->color( 'ca', __( 'Text of the current page', 'wbw-header-footer-builder' ), 'ca' );
		$this->color( 'cm', __( 'Line or background of the mark', 'wbw-header-footer-builder' ), 'm', array( 'mark!' => 'none' ) );
		$this->size( 'gap', __( 'Space between items', 'wbw-header-footer-builder' ), 'gap', 80 );
		$this->size( 'px', __( 'Space left and right in items', 'wbw-header-footer-builder' ), 'px', 60 );
		$this->size( 'py', __( 'Space above and below in items', 'wbw-header-footer-builder' ), 'py', 60 );
		$this->size( 'r', __( 'Round corners', 'wbw-header-footer-builder' ), 'r', 40, array( 'mark' => 'fill' ) );
		$this->end_controls_section();

		$this->open( 's2', __( 'Submenus', 'wbw-header-footer-builder' ), true );
		$this->typo( 't2', '.wbwhf-sub a' );
		$this->color( 'sb', __( 'Background', 'wbw-header-footer-builder' ), 'sb' );
		$this->color( 'sc', __( 'Text', 'wbw-header-footer-builder' ), 'sc' );
		$this->color( 'shb', __( 'Background on hover', 'wbw-header-footer-builder' ), 'shb' );
		$this->color( 'sch', __( 'Text on hover', 'wbw-header-footer-builder' ), 'sch' );
		$this->size( 'sw', __( 'Width', 'wbw-header-footer-builder' ), 'sw', 500 );
		$this->size( 'sr', __( 'Round corners', 'wbw-header-footer-builder' ), 'sr', 40 );
		$this->size( 'st', __( 'Distance from the menu', 'wbw-header-footer-builder' ), 'st', 60, $h );
		$this->end_controls_section();

		$this->open( 's3', __( 'Menu button', 'wbw-header-footer-builder' ), true, $panel );
		$this->color( 'bc', __( 'Icon and text', 'wbw-header-footer-builder' ), 'bc' );
		$this->color( 'bb', __( 'Background', 'wbw-header-footer-builder' ), 'bb' );
		$this->size( 'bs', __( 'Size of the icon', 'wbw-header-footer-builder' ), 'bs', 60 );
		$this->size( 'bp2', __( 'Space inside', 'wbw-header-footer-builder' ), 'bp', 40 );
		$this->size( 'br', __( 'Round corners', 'wbw-header-footer-builder' ), 'br', 60 );
		$this->end_controls_section();

		$this->open( 's4', __( 'Panel on phones', 'wbw-header-footer-builder' ), true, $panel );
		$this->typo( 't4', '.wbwhf-nav.is-panel .wbwhf-menu > li > a' );
		$this->color( 'pb', __( 'Background', 'wbw-header-footer-builder' ), 'pb' );
		$this->color( 'pc', __( 'Text', 'wbw-header-footer-builder' ), 'pc' );
		$this->color( 'pa', __( 'Text of the current page', 'wbw-header-footer-builder' ), 'pa' );
		$this->color( 'pl', __( 'Lines between items', 'wbw-header-footer-builder' ), 'pl' );
		$this->size( 'pw', __( 'Width', 'wbw-header-footer-builder' ), 'pw', 700, array( 'panel' => array( 'start', 'end' ) ), array( 'px', 'vw' ) );
		$this->end_controls_section();
	}

	/** Width up to which the button is shown: 0 is never. */
	private static function limit( $s ) {
		$bp = \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints();
		switch ( $s['bp'] ) {
			case 'never':
				return 0;
			case 'always':
				return 99999;
			case 'own':
				return max( 200, min( 4000, (int) $s['bpx'] ) );
			case 'phone':
				return isset( $bp['mobile'] ) ? (int) $bp['mobile']->get_value() : 767;
		}
		return isset( $bp['tablet'] ) ? (int) $bp['tablet']->get_value() : 1024;
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$list = WBWHF_Menu::html( $s['menu'], $s['depth'] );
		if ( '' === $list ) {
			self::note( __( 'WBW Menu: this website has no menu with items yet.', 'wbw-header-footer-builder' ), admin_url( 'nav-menus.php' ) );
			return;
		}
		$id    = $this->uid();
		$limit = self::limit( $s );
		$name  = '' !== trim( (string) $s['label'] ) ? $s['label'] : __( 'Main menu', 'wbw-header-footer-builder' );
		$title = '' !== trim( (string) $s['ptitle'] ) ? $s['ptitle'] : __( 'Menu', 'wbw-header-footer-builder' );
		$class = 'wbwhf-nav is-' . ( 'v' === $s['layout'] ? 'v' : 'h' ) . ' m-' . sanitize_key( $s['mark'] ) . ' p-' . sanitize_key( $s['panel'] ) . ( 'yes' === $s['arrow'] ? '' : ' no-arrow' );
		if ( $limit ) {
			// Before the script runs, so that the menu does not jump.
			echo '<style>@media(max-width:' . (int) $limit . 'px){#' . esc_attr( $id ) . '>.wbwhf-tog{display:inline-flex}#' . esc_attr( $id ) . ':not(.is-panel)>.wbwhf-box{display:none}}</style>';
		}
		echo '<nav id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . '" data-wbwhf-nav="' . (int) $limit . '" aria-label="' . esc_attr( $name ) . '">';
		if ( $limit ) {
			$text = trim( (string) $s['btext'] );
			if ( '' === $text && 'none' === $s['burger'] ) {
				$text = __( 'Menu', 'wbw-header-footer-builder' );
			}
			echo '<button type="button" class="wbwhf-tog" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '-b"' . ( '' === $text ? ' aria-label="' . esc_attr__( 'Menu', 'wbw-header-footer-builder' ) . '"' : '' ) . '>' . ( 'none' === $s['burger'] ? '' : self::icon( 'dots' === $s['burger'] ? 'dots' : 'burger' ) ) . ( '' === $text ? '' : '<span>' . esc_html( $text ) . '</span>' ) . '</button><div class="wbwhf-shade" data-wbwhf-close></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() returns fixed svg.
		}
		echo '<div class="wbwhf-box" id="' . esc_attr( $id ) . '-b">';
		if ( $limit ) {
			echo '<div class="wbwhf-ph"><span>' . esc_html( $title ) . '</span><button type="button" class="wbwhf-x" data-wbwhf-close aria-label="' . esc_attr__( 'Close menu', 'wbw-header-footer-builder' ) . '">' . self::icon( 'close' ) . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- as above.
		}
		echo $list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by wp_nav_menu().
		if ( $limit && $s['extra'] ) {
			echo '<div class="wbwhf-extra">' . WBWHF_Front::block( (int) $s['extra'] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by Elementor.
		}
		echo '</div></nav>';
	}
}

class WBWHF_Search extends WBWHF_Widget {

	public function get_name() {
		return 'wbwhf_search';
	}

	public function get_title() {
		return __( 'WBW Search', 'wbw-header-footer-builder' );
	}

	public function get_icon() {
		return 'eicon-search';
	}

	public function get_keywords() {
		return array( 'wbw', 'search', 'live search', 'products', 'header' );
	}

	protected function register_controls() {
		$what = array( '' => __( 'Everything', 'wbw-header-footer-builder' ) );
		foreach ( WBWHF_Rules::post_types() as $name => $pt ) {
			$what[ $name ] = $pt->labels->name;
		}
		$this->open( 'c', __( 'Search', 'wbw-header-footer-builder' ) );
		$this->pick( 'look', __( 'Show as', 'wbw-header-footer-builder' ), array( 'field' => __( 'Search field', 'wbw-header-footer-builder' ), 'over' => __( 'Icon that opens a large field', 'wbw-header-footer-builder' ) ), 'field' );
		$this->pick( 'what', __( 'Search in', 'wbw-header-footer-builder' ), $what, '' );
		$this->yes( 'live', __( 'Suggestions while typing', 'wbw-header-footer-builder' ), 'yes' );
		$this->add_control( 'count', array( 'label' => __( 'Number of suggestions', 'wbw-header-footer-builder' ), 'type' => C::NUMBER, 'default' => 6, 'min' => 1, 'max' => 20, 'condition' => array( 'live' => 'yes' ) ) );
		$this->text( 'hint', __( 'Text in the field', 'wbw-header-footer-builder' ), '', array(), '', __( 'Search…', 'wbw-header-footer-builder' ) );
		$this->pick( 'btn', __( 'Button', 'wbw-header-footer-builder' ), array( 'icon' => __( 'Icon', 'wbw-header-footer-builder' ), 'text' => __( 'Text', 'wbw-header-footer-builder' ), 'none' => __( 'None', 'wbw-header-footer-builder' ) ), 'icon' );
		$this->side( array( 'look' => 'over' ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Search', 'wbw-header-footer-builder' ), true );
		$this->size( 'w', __( 'Width of the field', 'wbw-header-footer-builder' ), 'fw', 1200, array( 'look' => 'field' ), array( 'px', '%' ) );
		$this->size( 'h', __( 'Height of the field', 'wbw-header-footer-builder' ), 'fh', 90 );
		$this->size( 'r', __( 'Round corners', 'wbw-header-footer-builder' ), 'fr', 60 );
		$this->color( 'fb', __( 'Field', 'wbw-header-footer-builder' ), 'fb' );
		$this->color( 'fc', __( 'Text in the field', 'wbw-header-footer-builder' ), 'fc' );
		$this->color( 'fl', __( 'Border', 'wbw-header-footer-builder' ), 'fl' );
		$this->color( 'gb', __( 'Button', 'wbw-header-footer-builder' ), 'gb' );
		$this->color( 'gc', __( 'Icon or text of the button', 'wbw-header-footer-builder' ), 'gc' );
		$this->color( 'c', __( 'Icon that opens the field', 'wbw-header-footer-builder' ), 'c', array( 'look' => 'over' ) );
		$this->size( 'is', __( 'Size of this icon', 'wbw-header-footer-builder' ), 'is', 60, array( 'look' => 'over' ) );
		$this->typo( 't', '.wbwhf-form input' );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$id   = $this->uid();
		$hint = '' !== trim( (string) $s['hint'] ) ? $s['hint'] : __( 'Search…', 'wbw-header-footer-builder' );
		$type = $s['what'] && post_type_exists( $s['what'] ) ? $s['what'] : '';
		$go   = __( 'Search', 'wbw-header-footer-builder' );
		$form = '<form role="search" class="wbwhf-form" action="' . esc_url( home_url( '/' ) ) . '" method="get"' . ( 'yes' === $s['live'] ? ' data-wbwhf-live="' . min( 20, max( 1, (int) $s['count'] ) ) . '" data-type="' . esc_attr( $type ) . '"' : '' ) . '>'
			. '<div class="wbwhf-f"><input type="search" name="s" value="' . esc_attr( get_search_query( false ) ) . '" placeholder="' . esc_attr( $hint ) . '" aria-label="' . esc_attr( $go ) . '" autocomplete="off" required>'
			. ( $type ? '<input type="hidden" name="post_type" value="' . esc_attr( $type ) . '">' : '' )
			. ( 'none' === $s['btn'] ? '' : '<button type="submit"' . ( 'text' === $s['btn'] ? '>' . esc_html( $go ) : ' aria-label="' . esc_attr( $go ) . '">' . self::icon( 'search' ) ) . '</button>' )
			. '</div><div class="wbwhf-res" hidden></div><span class="wbwhf-sr" aria-live="polite"></span></form>';
		if ( 'over' === $s['look'] ) {
			$form = '<button type="button" class="wbwhf-ib" data-wbwhf-dialog="' . esc_attr( $id ) . '" aria-haspopup="dialog" aria-label="' . esc_attr( $go ) . '">' . self::icon( 'search' ) . '</button><dialog class="wbwhf-dlg" id="' . esc_attr( $id ) . '" aria-label="' . esc_attr( $go ) . '"><button type="button" class="wbwhf-x" data-wbwhf-shut aria-label="' . esc_attr__( 'Close search', 'wbw-header-footer-builder' ) . '">' . self::icon( 'close' ) . '</button>' . $form . '</dialog>';
		}
		echo '<div class="wbwhf-w wbwhf-search">' . $form . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}
}

class WBWHF_Cart extends WBWHF_Widget {

	public function get_name() {
		return 'wbwhf_cart';
	}

	public function get_title() {
		return __( 'WBW Cart', 'wbw-header-footer-builder' );
	}

	public function get_icon() {
		return 'eicon-cart';
	}

	public function get_keywords() {
		return array( 'wbw', 'cart', 'basket', 'woocommerce', 'header' );
	}

	protected function register_controls() {
		$this->open( 'c', __( 'Cart', 'wbw-header-footer-builder' ) );
		$this->pick( 'icon', __( 'Icon', 'wbw-header-footer-builder' ), array( 'cart' => __( 'Cart', 'wbw-header-footer-builder' ), 'bag' => __( 'Bag', 'wbw-header-footer-builder' ), 'basket' => __( 'Basket', 'wbw-header-footer-builder' ) ), 'cart' );
		$this->text( 'label', __( 'Text', 'wbw-header-footer-builder' ), '' );
		$this->yes( 'count', __( 'Number of products', 'wbw-header-footer-builder' ), 'yes' );
		$this->yes( 'zero', __( 'Also show 0', 'wbw-header-footer-builder' ), '', array( 'count' => 'yes' ) );
		$this->yes( 'total', __( 'Amount', 'wbw-header-footer-builder' ), '' );
		$this->yes( 'drawer', __( 'Open WBW Side Cart instead of the cart page', 'wbw-header-footer-builder' ), 'yes', array(), __( 'Works when our free plugin WBW Side Cart is active.', 'wbw-header-footer-builder' ) );
		$this->side();
		$this->end_controls_section();
		$this->open( 's', __( 'Cart', 'wbw-header-footer-builder' ), true );
		$this->color( 'c', __( 'Icon and text', 'wbw-header-footer-builder' ), 'c' );
		$this->color( 'ch', __( 'On hover', 'wbw-header-footer-builder' ), 'ch' );
		$this->color( 'nb', __( 'Number: background', 'wbw-header-footer-builder' ), 'nb' );
		$this->color( 'nc', __( 'Number: text', 'wbw-header-footer-builder' ), 'nc' );
		$this->size( 'is', __( 'Size of the icon', 'wbw-header-footer-builder' ), 'is', 60 );
		$this->typo( 't', '.wbwhf-ib' );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$cart = function_exists( 'WC' ) && WC()->cart ? WC()->cart : null;
		$n    = $cart ? $cart->get_cart_contents_count() : 0;
		$url  = function_exists( 'wbwflc_licensed' ) && wbwflc_licensed() && 'yes' === $s['drawer'] && ! ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) ? '#wbw-side-cart' : wc_get_cart_url();
		echo '<div class="wbwhf-w"><a class="wbwhf-ib wbwhf-cart" href="' . esc_url( $url ) . '" data-wbwhf-cart aria-label="' . esc_attr__( 'Cart', 'wbw-header-footer-builder' ) . '"><span class="wbwhf-ic">' . self::icon( $s['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon() returns fixed svg.
		if ( 'yes' === $s['count'] ) {
			echo '<span class="wbwhf-n' . ( 'yes' === $s['zero'] ? ' has-zero' : '' ) . '" data-n="' . (int) $n . '">' . (int) $n . '</span>';
		}
		echo '</span>' . ( '' === trim( (string) $s['label'] ) ? '' : '<span>' . esc_html( $s['label'] ) . '</span>' );
		if ( 'yes' === $s['total'] ) {
			echo '<span class="wbwhf-sum">' . wp_kses_post( $cart ? wp_strip_all_tags( $cart->get_cart_subtotal() ) : wp_strip_all_tags( wc_price( 0 ) ) ) . '</span>';
		}
		echo '</a></div>';
	}
}

class WBWHF_Account extends WBWHF_Widget {

	public function get_name() {
		return 'wbwhf_account';
	}

	public function get_title() {
		return __( 'WBW Account', 'wbw-header-footer-builder' );
	}

	public function get_icon() {
		return 'eicon-user-circle-o';
	}

	public function get_keywords() {
		return array( 'wbw', 'account', 'login', 'logout', 'user', 'header' );
	}

	protected function register_controls() {
		$this->open( 'c', __( 'Account', 'wbw-header-footer-builder' ) );
		$this->yes( 'icon', __( 'Icon', 'wbw-header-footer-builder' ), 'yes' );
		$this->text( 'out', __( 'Text for visitors', 'wbw-header-footer-builder' ), '', array(), '', __( 'Log in', 'wbw-header-footer-builder' ) );
		$this->text( 'in', __( 'Text for people who are logged in', 'wbw-header-footer-builder' ), '', array(), __( 'Write {name} for the name of the person. Empty: only the icon.', 'wbw-header-footer-builder' ) );
		$this->yes( 'drop', __( 'Menu with the pages of the account', 'wbw-header-footer-builder' ), 'yes' );
		$this->text( 'link', __( 'Another address for visitors', 'wbw-header-footer-builder' ), '', array(), __( 'Empty: My account of WooCommerce or the login page of WordPress.', 'wbw-header-footer-builder' ) );
		$this->side();
		$this->end_controls_section();
		$this->open( 's', __( 'Account', 'wbw-header-footer-builder' ), true );
		$this->color( 'c', __( 'Icon and text', 'wbw-header-footer-builder' ), 'c' );
		$this->color( 'ch', __( 'On hover', 'wbw-header-footer-builder' ), 'ch' );
		$this->size( 'is', __( 'Size of the icon', 'wbw-header-footer-builder' ), 'is', 60 );
		$this->typo( 't', '.wbwhf-ib' );
		$this->color( 'sb', __( 'Menu: background', 'wbw-header-footer-builder' ), 'sb' );
		$this->color( 'sc', __( 'Menu: text', 'wbw-header-footer-builder' ), 'sc' );
		$this->color( 'shb', __( 'Menu: background on hover', 'wbw-header-footer-builder' ), 'shb' );
		$this->end_controls_section();
	}

	private static function links() {
		$out = array();
		if ( function_exists( 'wc_get_account_menu_items' ) ) {
			foreach ( wc_get_account_menu_items() as $key => $label ) {
				$out[] = array( wc_get_account_endpoint_url( $key ), $label );
			}
			return $out;
		}
		if ( current_user_can( 'edit_posts' ) ) {
			$out[] = array( admin_url(), __( 'Dashboard', 'wbw-header-footer-builder' ) );
		}
		$out[] = array( get_edit_profile_url(), __( 'Profile', 'wbw-header-footer-builder' ) );
		$out[] = array( wp_logout_url( home_url( '/' ) ), __( 'Log out', 'wbw-header-footer-builder' ) );
		return $out;
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$in   = is_user_logged_in();
		$page = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : '';
		$icon = 'yes' === $s['icon'] ? '<span class="wbwhf-ic">' . self::icon( 'user' ) . '</span>' : '';
		$text = $in ? str_replace( '{name}', wp_get_current_user()->display_name, (string) $s['in'] ) : (string) $s['out'];
		if ( '' === trim( $text ) && ! $icon ) {
			$text = $in ? __( 'My account', 'wbw-header-footer-builder' ) : __( 'Log in', 'wbw-header-footer-builder' );
		}
		$aria = $in ? __( 'My account', 'wbw-header-footer-builder' ) : __( 'Log in', 'wbw-header-footer-builder' );
		$body = $icon . ( '' === trim( $text ) ? '' : '<span>' . esc_html( $text ) . '</span>' );
		$aria = '' === trim( $text ) ? ' aria-label="' . esc_attr( $aria ) . '"' : '';
		echo '<div class="wbwhf-w">';
		if ( $in && 'yes' === $s['drop'] ) {
			$id = $this->uid();
			echo '<div class="wbwhf-acc" data-wbwhf-drop><button type="button" class="wbwhf-ib" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '"' . $aria . '>' . $body . '</button><ul class="wbwhf-sub" id="' . esc_attr( $id ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			foreach ( self::links() as $l ) {
				echo '<li><a href="' . esc_url( $l[0] ) . '">' . esc_html( $l[1] ) . '</a></li>';
			}
			echo '</ul></div>';
		} else {
			$url = $in ? ( $page ? $page : get_edit_profile_url() ) : ( '' !== trim( (string) $s['link'] ) ? $s['link'] : ( $page ? $page : wp_login_url( home_url( '/' ) ) ) );
			echo '<a class="wbwhf-ib" href="' . esc_url( $url ) . '"' . $aria . '>' . $body . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
		echo '</div>';
	}
}

class WBWHF_Copyright extends WBWHF_Widget {

	public function get_name() {
		return 'wbwhf_copyright';
	}

	public function get_title() {
		return __( 'WBW Copyright', 'wbw-header-footer-builder' );
	}

	public function get_icon() {
		return 'eicon-footer';
	}

	public function get_keywords() {
		return array( 'wbw', 'copyright', 'year', 'footer' );
	}

	protected function register_controls() {
		$this->open( 'c', __( 'Copyright', 'wbw-header-footer-builder' ) );
		$this->add_control( 'text', array( 'label' => __( 'Text', 'wbw-header-footer-builder' ), 'type' => C::TEXTAREA, 'default' => __( '© {year} {site}. All rights reserved.', 'wbw-header-footer-builder' ), 'description' => __( '{year} is always the current year, {site} the name of the website. Links and bold text are allowed.', 'wbw-header-footer-builder' ) ) );
		$this->add_control( 'since', array( 'label' => __( 'First year', 'wbw-header-footer-builder' ), 'type' => C::NUMBER, 'min' => 1900, 'max' => 2100, 'description' => __( 'With 2019, {year} becomes 2019–2026.', 'wbw-header-footer-builder' ) ) );
		$this->add_responsive_control( 'align', array( 'label' => __( 'Alignment', 'wbw-header-footer-builder' ), 'type' => C::CHOOSE, 'options' => array( 'start' => array( 'title' => __( 'Start', 'wbw-header-footer-builder' ), 'icon' => 'eicon-text-align-left' ), 'center' => array( 'title' => __( 'Centre', 'wbw-header-footer-builder' ), 'icon' => 'eicon-text-align-center' ), 'end' => array( 'title' => __( 'End', 'wbw-header-footer-builder' ), 'icon' => 'eicon-text-align-right' ) ), 'selectors' => array( '{{WRAPPER}}' => 'text-align: {{VALUE}};' ) ) );
		$this->end_controls_section();
		$this->open( 's', __( 'Copyright', 'wbw-header-footer-builder' ), true );
		$this->color( 'c', __( 'Text', 'wbw-header-footer-builder' ), 'c' );
		$this->color( 'cl', __( 'Links', 'wbw-header-footer-builder' ), 'cl' );
		$this->typo( 't', '.wbwhf-copy' );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$year  = (int) wp_date( 'Y' );
		$since = (int) $s['since'];
		$text  = strtr( (string) $s['text'], array( '{year}' => $since && $since < $year ? $since . '–' . $year : $year, '{site}' => esc_html( get_bloginfo( 'name' ) ) ) );
		echo '<div class="wbwhf-copy">' . nl2br( wp_kses( $text, array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ), 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'br' => array(), 'span' => array() ) ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses().
	}
}

class WBWHF_Block extends WBWHF_Widget {

	public function get_name() {
		return 'wbwhf_template';
	}

	public function get_title() {
		return __( 'WBW Template', 'wbw-header-footer-builder' );
	}

	public function get_icon() {
		return 'eicon-document-file';
	}

	public function get_keywords() {
		return array( 'wbw', 'template', 'block', 'reusable' );
	}

	protected function register_controls() {
		$this->open( 'c', __( 'Template', 'wbw-header-footer-builder' ) );
		$this->pick( 'id', __( 'Block', 'wbw-header-footer-builder' ), self::blocks(), '', array(), array( 'description' => __( 'Blocks are templates of the type “Block” under Header & Footer. A change is shown everywhere at once.', 'wbw-header-footer-builder' ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$html = WBWHF_Front::block( (int) $this->get_settings_for_display( 'id' ) );
		if ( '' === $html ) {
			self::note( __( 'WBW Template: choose a block.', 'wbw-header-footer-builder' ) );
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by Elementor.
	}
}
