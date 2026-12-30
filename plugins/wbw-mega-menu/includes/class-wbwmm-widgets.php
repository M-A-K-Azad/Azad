<?php
/**
 * The widgets: menu, off-canvas menu, and what goes into a mega menu.
 *
 * @package WBWMegaMenu
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager as C;

class WBWMM_W_nav extends WBWMM_Widget {

	const KEY  = 'nav';
	const SIDE = false;

	protected function register_controls() {
		$menus = array( '' => __( 'Main menu of the website', 'wbw-mega-menu' ) );
		foreach ( wp_get_nav_menus() as $m ) {
			$menus[ $m->slug ] = $m->name;
		}
		$side  = static::SIDE;
		$h     = array( 'layout' => 'h' );
		$panel = array( 'bp!' => 'never' );
		$this->open( 'menu', __( 'Menu', 'wbw-mega-menu' ) );
		/* translators: %s: link */
		$this->pick( 'menu', __( 'Menu', 'wbw-mega-menu' ), $menus, '', array(), sprintf( __( 'Icons, badges and mega menus are set per item under %s.', 'wbw-mega-menu' ), '<a href="' . esc_url( admin_url( 'themes.php?page=wbwmm' ) ) . '" target="_blank">' . __( 'Appearance > Mega Menu', 'wbw-mega-menu' ) . '</a>' ) );
		$this->text( 'label', __( 'Name for screen readers', 'wbw-mega-menu' ), __( 'Main menu', 'wbw-mega-menu' ) );
		if ( $side ) {
			$this->add_control( 'layout', array( 'type' => C::HIDDEN, 'default' => 'h' ) );
		} else {
			$this->pick( 'layout', __( 'Layout', 'wbw-mega-menu' ), array( 'h' => __( 'In a row', 'wbw-mega-menu' ), 'v' => __( 'Column, submenus at the side', 'wbw-mega-menu' ), 'a' => __( 'Column, submenus below (accordion)', 'wbw-mega-menu' ) ), 'h' );
		}
		$this->pick( 'depth', __( 'Levels', 'wbw-mega-menu' ), array( '0' => __( 'All', 'wbw-mega-menu' ), '1' => '1', '2' => '2', '3' => '3' ), '0' );
		if ( ! $side ) {
			$this->pick( 'spread', __( 'Position of the items', 'wbw-mega-menu' ), array( 'flex-start' => __( 'Start', 'wbw-mega-menu' ), 'center' => __( 'Centre', 'wbw-mega-menu' ), 'flex-end' => __( 'End', 'wbw-mega-menu' ), 'space-between' => __( 'Spread over the whole width', 'wbw-mega-menu' ), 'stretch' => __( 'Equal width', 'wbw-mega-menu' ) ), 'flex-start', $h );
			$this->pick( 'icons', __( 'Icons of the first level', 'wbw-mega-menu' ), array( 'side' => __( 'Beside the text', 'wbw-mega-menu' ), 'top' => __( 'Above the text', 'wbw-mega-menu' ), 'no' => __( 'Hide', 'wbw-mega-menu' ) ), 'side' );
			$this->yes( 'desc', __( 'Descriptions in the first level', 'wbw-mega-menu' ), '' );
		}
		$this->yes( 'arrow', __( 'Arrow at items with a submenu', 'wbw-mega-menu' ) );
		$this->end_controls_section();

		if ( ! $side ) {
			$this->open( 'drop', __( 'Drop-downs', 'wbw-mega-menu' ) );
			$this->pick( 'on', __( 'Open', 'wbw-mega-menu' ), array( 'hover' => __( 'With the mouse', 'wbw-mega-menu' ), 'click' => __( 'With a click', 'wbw-mega-menu' ) ), 'hover', array( 'layout!' => 'a' ) );
			$this->pick( 'anim', __( 'Animation', 'wbw-mega-menu' ), array( 'none' => __( 'None', 'wbw-mega-menu' ), 'fade' => __( 'Fade', 'wbw-mega-menu' ), 'up' => __( 'Fade and rise', 'wbw-mega-menu' ), 'down' => __( 'Fade and drop', 'wbw-mega-menu' ), 'zoom' => __( 'Zoom', 'wbw-mega-menu' ), 'flip' => __( 'Fold open', 'wbw-mega-menu' ), 'roll' => __( 'Unroll', 'wbw-mega-menu' ) ), 'up', array( 'layout!' => 'a' ) );
			$this->num( 'ms', __( 'Duration (milliseconds)', 'wbw-mega-menu' ), 180, 0, 2000, array( 'anim!' => 'none', 'layout!' => 'a' ) );
			$this->yes( 'shade', __( 'Darken the page while a menu is open', 'wbw-mega-menu' ), '', $h );
			$this->end_controls_section();

			$this->open( 'stick', __( 'Sticky menu', 'wbw-mega-menu' ), false, $h );
			$this->pick( 'sticky', __( 'While scrolling', 'wbw-mega-menu' ), array( '' => __( 'Scrolls with the page', 'wbw-mega-menu' ), 'yes' => __( 'Stays at the top', 'wbw-mega-menu' ), 'up' => __( 'Comes back when scrolling up', 'wbw-mega-menu' ) ), '', array(), __( 'The whole row of the page with this menu stays, for example with your logo.', 'wbw-mega-menu' ) );
			$this->pick( 'sticky_on', __( 'On', 'wbw-mega-menu' ), array( '' => __( 'All devices', 'wbw-mega-menu' ), 'big' => __( 'Computers only', 'wbw-mega-menu' ), 'small' => __( 'Phones and tablets only', 'wbw-mega-menu' ) ), '', array( 'sticky!' => '' ) );
			$this->add_control( 'sticky_bg', array( 'label' => __( 'Background while it stays', 'wbw-mega-menu' ), 'type' => C::COLOR, 'condition' => array( 'sticky!' => '' ) ) );
			$this->end_controls_section();
		}

		$this->open( 'phone', $side ? __( 'Button and panel', 'wbw-mega-menu' ) : __( 'On phones', 'wbw-mega-menu' ) );
		if ( $side ) {
			$this->add_control( 'bp', array( 'type' => C::HIDDEN, 'default' => 'always' ) );
		} else {
			$this->pick( 'bp', __( 'Menu button instead of the menu', 'wbw-mega-menu' ), array( 'phone' => __( 'On phones', 'wbw-mega-menu' ), 'tablet' => __( 'On phones and tablets', 'wbw-mega-menu' ), 'own' => __( 'Below a width of my choice', 'wbw-mega-menu' ), 'always' => __( 'Always', 'wbw-mega-menu' ), 'never' => __( 'Never', 'wbw-mega-menu' ) ), 'tablet' );
			$this->num( 'bpx', __( 'Width (px)', 'wbw-mega-menu' ), 900, 200, 4000, array( 'bp' => 'own' ) );
		}
		$this->pick( 'panel', __( 'The button opens', 'wbw-mega-menu' ), array( 'end' => __( 'A panel from the right', 'wbw-mega-menu' ), 'start' => __( 'A panel from the left', 'wbw-mega-menu' ), 'full' => __( 'The whole screen', 'wbw-mega-menu' ), 'drop' => __( 'A list below the button', 'wbw-mega-menu' ) ), 'end', $panel );
		$this->pick( 'burger', __( 'Icon', 'wbw-mega-menu' ), array( 'menu' => __( 'Three lines', 'wbw-mega-menu' ), 'layout-grid' => __( 'Squares', 'wbw-mega-menu' ), 'ellipsis' => __( 'Three dots', 'wbw-mega-menu' ), 'none' => __( 'Only text', 'wbw-mega-menu' ) ), 'menu', $panel );
		$this->text( 'btext', __( 'Text of the button', 'wbw-mega-menu' ), $side ? __( 'Menu', 'wbw-mega-menu' ) : '', $panel );
		$this->text( 'ptitle', __( 'Title of the panel', 'wbw-mega-menu' ), __( 'Menu', 'wbw-mega-menu' ), array( 'bp!' => 'never', 'panel!' => 'drop' ) );
		$this->yes( 'one', __( 'Only one submenu open at a time', 'wbw-mega-menu' ), '', $panel );
		$this->pick( 'above', __( 'Template above the menu', 'wbw-mega-menu' ), self::templates(), '', $panel );
		$this->pick( 'extra', __( 'Template below the menu', 'wbw-mega-menu' ), self::templates(), '', $panel, __( 'Only shown in the panel, for example a phone number and social icons.', 'wbw-mega-menu' ) );
		$this->side( 'bside', '', '--wbwmm-bside', $panel );
		$this->end_controls_section();

		/* ---------------- style */
		if ( ! $side ) {
			$this->open( 's_top', __( 'First level', 'wbw-mega-menu' ), true );
			$this->pick( 'mark', __( 'Effect on hover and for the current page', 'wbw-mega-menu' ), array( 'none' => __( 'Colour only', 'wbw-mega-menu' ), 'under' => __( 'Line below', 'wbw-mega-menu' ), 'over' => __( 'Line above', 'wbw-mega-menu' ), 'both' => __( 'Lines above and below', 'wbw-mega-menu' ), 'fill' => __( 'Background', 'wbw-mega-menu' ), 'rise' => __( 'Background rises', 'wbw-mega-menu' ), 'frame' => __( 'Frame', 'wbw-mega-menu' ), 'lift' => __( 'Text moves up', 'wbw-mega-menu' ) ), 'under' );
			$this->typo( 't1', '.wbwmm-menu > li > a' );
			$this->start_controls_tabs( 'tabs1' );
			foreach ( array( 'n' => array( __( 'Normal', 'wbw-mega-menu' ), '' ), 'h' => array( __( 'Under the mouse', 'wbw-mega-menu' ), 'h' ), 'a' => array( __( 'Current page', 'wbw-mega-menu' ), 'a' ) ) as $k => $t ) {
				$this->start_controls_tab( 'tab1_' . $k, array( 'label' => $t[0] ) );
				$this->color( 'c' . $k, __( 'Text', 'wbw-mega-menu' ), '', '--wbwmm-c' . $t[1] );
				$this->color( 'i' . $k, __( 'Icon', 'wbw-mega-menu' ), '', '--wbwmm-i' . $t[1] );
				$this->color( 'b' . $k, 'n' === $k ? __( 'Background', 'wbw-mega-menu' ) : __( 'Line, frame or background', 'wbw-mega-menu' ), '', '--wbwmm-b' . $t[1] );
				$this->end_controls_tab();
			}
			$this->end_controls_tabs();
			$this->size( 'isz', __( 'Size of the icons', 'wbw-mega-menu' ), '', '--wbwmm-is', 60 );
			$this->size( 'gap', __( 'Space between items', 'wbw-mega-menu' ), '', '--wbwmm-gap', 80 );
			$this->size( 'px', __( 'Space left and right in items', 'wbw-mega-menu' ), '', '--wbwmm-px', 60 );
			$this->size( 'py', __( 'Space above and below in items', 'wbw-mega-menu' ), '', '--wbwmm-py', 60 );
			$this->size( 'r', __( 'Round corners', 'wbw-mega-menu' ), '', '--wbwmm-r', 40 );
			$this->end_controls_section();

			$this->open( 's_sub', __( 'Drop-downs', 'wbw-mega-menu' ), true );
			$this->typo( 't2', '.wbwmm-sub a' );
			$this->color( 'sc', __( 'Text', 'wbw-mega-menu' ), '', '--wbwmm-sc' );
			$this->color( 'sch', __( 'Text under the mouse', 'wbw-mega-menu' ), '', '--wbwmm-sch' );
			$this->color( 'sb', __( 'Background', 'wbw-mega-menu' ), '', '--wbwmm-sb' );
			$this->color( 'shb', __( 'Background under the mouse', 'wbw-mega-menu' ), '', '--wbwmm-shb' );
			$this->color( 'sd', __( 'Descriptions', 'wbw-mega-menu' ), '', '--wbwmm-sd' );
			$this->size( 'sw', __( 'Width of simple drop-downs', 'wbw-mega-menu' ), '', '--wbwmm-sw', 500 );
			$this->size( 'st', __( 'Distance from the menu', 'wbw-mega-menu' ), '', '--wbwmm-st', 60, $h );
			$this->size( 'sr', __( 'Round corners', 'wbw-mega-menu' ), '', '--wbwmm-sr', 40 );
			$this->border( 'so', '.wbwmm-nav:not(.is-panel) :is(.wbwmm-sub,.wbwmm-mega)' );
			$this->shadow( 'ss', '.wbwmm-nav:not(.is-acc) :is(.wbwmm-sub,.wbwmm-mega)' );
			$this->end_controls_section();

			$this->open( 's_col', __( 'Columns in mega menus', 'wbw-mega-menu' ), true );
			$this->typo( 't3', '.wbwmm-tree > li > a' );
			$this->color( 'hc', __( 'Headings', 'wbw-mega-menu' ), '', '--wbwmm-hc' );
			$this->size( 'mp', __( 'Space inside', 'wbw-mega-menu' ), '', '--wbwmm-mp', 80 );
			$this->size( 'mg', __( 'Space between columns', 'wbw-mega-menu' ), '', '--wbwmm-mg', 80 );
			$this->yes( 'ml', __( 'Lines between columns', 'wbw-mega-menu' ), '' );
			$this->end_controls_section();
		}

		$this->open( 's_btn', __( 'Menu button', 'wbw-mega-menu' ), true, $panel );
		$this->typo( 't4', '.wbwmm-tog' );
		$this->color( 'bc', __( 'Icon and text', 'wbw-mega-menu' ), '', '--wbwmm-tc' );
		$this->color( 'bb', __( 'Background', 'wbw-mega-menu' ), '', '--wbwmm-tb' );
		$this->size( 'bs', __( 'Size of the icon', 'wbw-mega-menu' ), '', '--wbwmm-ts', 60 );
		$this->size( 'bp2', __( 'Space inside', 'wbw-mega-menu' ), '', '--wbwmm-tp', 40 );
		$this->size( 'br', __( 'Round corners', 'wbw-mega-menu' ), '', '--wbwmm-tr', 60 );
		$this->end_controls_section();

		$this->open( 's_pan', __( 'Panel', 'wbw-mega-menu' ), true, $panel );
		$this->typo( 't5', '.wbwmm-nav.is-panel .wbwmm-menu > li > a' );
		$this->color( 'pc', __( 'Text', 'wbw-mega-menu' ), '', '--wbwmm-pc' );
		$this->color( 'pa', __( 'Current page', 'wbw-mega-menu' ), '', '--wbwmm-pa' );
		$this->color( 'pb', __( 'Background', 'wbw-mega-menu' ), '', '--wbwmm-pb' );
		$this->color( 'pl', __( 'Lines', 'wbw-mega-menu' ), '', '--wbwmm-pl' );
		$this->size( 'pw', __( 'Width', 'wbw-mega-menu' ), '', '--wbwmm-pw', 900, array( 'panel' => array( 'start', 'end' ) ) );
		$this->end_controls_section();
	}

	protected function limit( $s ) {
		if ( 'always' === $s['bp'] || 'never' === $s['bp'] ) {
			return 'always' === $s['bp'] ? 9999 : 0;
		}
		if ( 'own' === $s['bp'] ) {
			return (int) $s['bpx'];
		}
		$b = \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints( 'phone' === $s['bp'] ? 'mobile' : 'tablet' );
		return $b ? (int) $b->get_value() : ( 'phone' === $s['bp'] ? 767 : 1024 );
	}

	protected function render() {
		$s    = $this->get_settings_for_display() + array( 'spread' => 'flex-start', 'icons' => 'side', 'desc' => '', 'on' => 'click', 'anim' => 'none', 'ms' => 180, 'shade' => '', 'sticky' => '', 'sticky_on' => '', 'sticky_bg' => '', 'mark' => 'none', 'ml' => '', 'arrow' => 'yes' );
		$html = WBWMM_Menu::html( $s['menu'], $s['depth'] );
		if ( '' === $html ) {
			self::note( __( 'This menu has no items yet.', 'wbw-mega-menu' ), admin_url( 'nav-menus.php' ), __( 'Open the menus', 'wbw-mega-menu' ) );
			return;
		}
		$limit = $this->limit( $s );
		$id    = 'wbwmm-' . $this->get_id() . '-' . wp_unique_id();
		$h     = 'h' === $s['layout'];
		$class = array( 'wbwmm-nav', $h ? 'is-h' : 'is-v', 'm-' . $s['mark'], 'p-' . $s['panel'], 'an-' . $s['anim'], 'ic-' . $s['icons'] );
		foreach ( array( 'is-acc' => 'a' === $s['layout'], 'is-side' => $limit > 9000, 'no-arrow' => 'yes' !== $s['arrow'], 'no-desc' => 'yes' !== $s['desc'], 'is-even' => $h && 'stretch' === $s['spread'], 'has-lines' => 'yes' === $s['ml'] ) as $c => $yes ) {
			if ( $yes ) {
				$class[] = $c;
			}
		}
		$data = array( 'limit' => $limit, 'on' => 'click' === $s['on'] ? 'click' : 'hover', 'acc' => 'a' === $s['layout'], 'one' => 'yes' === $s['one'], 'shade' => 'yes' === $s['shade'], 'sticky' => $h ? $s['sticky'] : '', 'son' => $s['sticky_on'], 'sbg' => (string) $s['sticky_bg'] );
		$name = '' !== $s['label'] ? $s['label'] : __( 'Menu', 'wbw-mega-menu' );
		echo '<nav class="' . esc_attr( implode( ' ', $class ) ) . '" aria-label="' . esc_attr( $name ) . '" data-wbwmm="' . esc_attr( wp_json_encode( $data ) ) . '" style="--wbwmm-ms:' . (int) $s['ms'] . 'ms;--wbwmm-side:' . esc_attr( 'stretch' === $s['spread'] ? 'space-between' : $s['spread'] ) . '">';
		if ( $limit ) {
			// Before the script runs, this style decides between button and menu, so nothing jumps.
			echo $limit < 9000 ? '<style>@media(max-width:' . (int) $limit . 'px){#' . esc_attr( $id ) . '-b{display:inline-flex}#' . esc_attr( $id ) . ':not(.is-ok){display:none}}</style>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<button type="button" id="' . esc_attr( $id ) . '-b" class="wbwmm-tog" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '"' . ( '' === $s['btext'] ? ' aria-label="' . esc_attr( $name ) . '"' : '' ) . '>' . WBWMM_Icons::svg( $s['burger'] ) . ( '' !== $s['btext'] ? '<span>' . esc_html( $s['btext'] ) . '</span>' : '' ) . '</button><div class="wbwmm-dim" data-close></div><noscript><style>#' . esc_attr( $id ) . '{display:block!important}</style></noscript>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '<div class="wbwmm-box" id="' . esc_attr( $id ) . '">';
		if ( $limit ) {
			echo '<div class="wbwmm-ph"><span>' . esc_html( $s['ptitle'] ) . '</span><button type="button" class="wbwmm-x" data-close aria-label="' . esc_attr__( 'Close', 'wbw-mega-menu' ) . '">' . WBWMM_Icons::svg( 'x' ) . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$top = WBWMM_Blocks::template( $s['above'] );
			echo $top ? '<div class="wbwmm-extra is-top">' . $top . '</div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by Elementor.
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by WordPress and escaped in the walker.
		if ( $limit ) {
			$end = WBWMM_Blocks::template( $s['extra'] );
			echo $end ? '<div class="wbwmm-extra">' . $end . '</div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- made by Elementor.
		}
		echo '</div></nav>';
	}
}

class WBWMM_W_side extends WBWMM_W_nav {

	const KEY  = 'side';
	const SIDE = true;
}

class WBWMM_W_links extends WBWMM_Widget {

	const KEY = 'links';

	protected function register_controls() {
		$menus = array( '' => __( 'My own list', 'wbw-mega-menu' ) );
		foreach ( wp_get_nav_menus() as $m ) {
			$menus[ $m->slug ] = $m->name;
		}
		$this->open( 'links', __( 'Links', 'wbw-mega-menu' ) );
		$this->text( 'head', __( 'Heading', 'wbw-mega-menu' ), __( 'Heading', 'wbw-mega-menu' ) );
		$this->add_control( 'head_link', array( 'label' => __( 'Link of the heading', 'wbw-mega-menu' ), 'type' => C::URL, 'dynamic' => array( 'active' => true ) ) );
		$this->pick( 'from', __( 'Links from', 'wbw-mega-menu' ), $menus, '' );
		$r = new \Elementor\Repeater();
		$r->add_control( 'text', array( 'label' => __( 'Text', 'wbw-mega-menu' ), 'type' => C::TEXT, 'label_block' => true, 'dynamic' => array( 'active' => true ) ) );
		$r->add_control( 'link', array( 'label' => __( 'Link', 'wbw-mega-menu' ), 'type' => C::URL, 'dynamic' => array( 'active' => true ) ) );
		$r->add_control( 'desc', array( 'label' => __( 'Description', 'wbw-mega-menu' ), 'type' => C::TEXT, 'label_block' => true ) );
		$r->add_control( 'icon', array( 'label' => __( 'Icon', 'wbw-mega-menu' ), 'type' => C::ICONS, 'skin' => 'inline', 'label_block' => false ) );
		$r->add_control( 'badge', array( 'label' => __( 'Badge', 'wbw-mega-menu' ), 'type' => C::TEXT ) );
		$r->add_control( 'color', array( 'label' => __( 'Colour of the badge', 'wbw-mega-menu' ), 'type' => C::COLOR, 'alpha' => false, 'default' => '#dc2626', 'condition' => array( 'badge!' => '' ) ) );
		$this->add_control( 'items', array( 'type' => C::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ text }}}', 'default' => array( array( 'text' => __( 'First link', 'wbw-mega-menu' ) ), array( 'text' => __( 'Second link', 'wbw-mega-menu' ) ), array( 'text' => __( 'Third link', 'wbw-mega-menu' ) ) ), 'condition' => array( 'from' => '' ) ) );
		$this->add_responsive_control( 'cols', array( 'label' => __( 'Columns', 'wbw-mega-menu' ), 'type' => C::NUMBER, 'min' => 1, 'max' => 6, 'selectors' => array( '{{WRAPPER}}' => '--n: {{VALUE}};' ) ) );
		$this->end_controls_section();
		$this->open( 's1', __( 'Heading', 'wbw-mega-menu' ), true );
		$this->color( 'hc', __( 'Colour', 'wbw-mega-menu' ), '.wbwmm-hd' );
		$this->typo( 'ht', '.wbwmm-hd' );
		$this->end_controls_section();
		$this->open( 's2', __( 'Links', 'wbw-mega-menu' ), true );
		$this->typo( 'lt', '.wbwmm-links a, {{WRAPPER}} .wbwmm-links .is-a' );
		$this->color( 'lc', __( 'Text', 'wbw-mega-menu' ), '', '--wbwmm-lc' );
		$this->color( 'lh', __( 'Text under the mouse', 'wbw-mega-menu' ), '', '--wbwmm-lh' );
		$this->color( 'lb', __( 'Background under the mouse', 'wbw-mega-menu' ), '', '--wbwmm-lb' );
		$this->color( 'ld', __( 'Descriptions', 'wbw-mega-menu' ), '', '--wbwmm-sd' );
		$this->color( 'li', __( 'Icon', 'wbw-mega-menu' ), '', '--wbwmm-li' );
		$this->size( 'lis', __( 'Size of the icons', 'wbw-mega-menu' ), '', '--wbwmm-lis', 60 );
		$this->size( 'lg', __( 'Space between links', 'wbw-mega-menu' ), '', '--wbwmm-lg', 40 );
		$this->end_controls_section();
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$html = '';
		if ( '' !== $s['from'] ) {
			$html = WBWMM_Menu::html( $s['from'], 1, 'wbwmm-links', true );
		} else {
			foreach ( is_array( $s['items'] ) ? $s['items'] : array() as $i => $r ) {
				if ( '' === (string) $r['text'] ) {
					continue;
				}
				$tag = 'span';
				$this->add_render_attribute( 'l' . $i, 'class', 'is-a' );
				if ( ! empty( $r['link']['url'] ) ) {
					$tag = 'a';
					$this->add_link_attributes( 'l' . $i, $r['link'] );
				}
				$icon = '';
				if ( ! empty( $r['icon']['value'] ) ) {
					ob_start();
					\Elementor\Icons_Manager::render_icon( $r['icon'], array( 'aria-hidden' => 'true' ) );
					$icon = '<span class="wbwmm-ico">' . ob_get_clean() . '</span>';
				}
				$html .= '<li><' . $tag . ' ' . $this->get_render_attribute_string( 'l' . $i ) . '>' . $icon . '<span class="wbwmm-tx"><span class="wbwmm-t">' . esc_html( $r['text'] ) . '</span>' . WBWMM_Menu::badge( (string) $r['badge'], sanitize_hex_color( (string) $r['color'] ) ? $r['color'] : '#dc2626' ) . ( '' !== (string) $r['desc'] ? '<span class="wbwmm-desc">' . esc_html( $r['desc'] ) . '</span>' : '' ) . '</span></' . $tag . '></li>';
			}
			$html = $html ? '<ul class="wbwmm-links">' . $html . '</ul>' : '';
		}
		if ( '' !== $s['head'] ) {
			$tag = 'p';
			$this->add_render_attribute( 'h', 'class', 'wbwmm-hd' );
			if ( ! empty( $s['head_link']['url'] ) ) {
				$tag = 'a';
				$this->add_link_attributes( 'h', $s['head_link'] );
			}
			echo '<' . $tag . ' ' . $this->get_render_attribute_string( 'h' ) . '>' . esc_html( $s['head'] ) . '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}
}

class WBWMM_W_cats extends WBWMM_Widget {

	const KEY = 'cats';

	protected function register_controls() {
		$tax = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $t ) {
			if ( 'post_format' !== $t->name && 'product_shipping_class' !== $t->name ) {
				$tax[ $t->name ] = $t->labels->name;
			}
		}
		$main = isset( $tax['product_cat'] ) ? 'product_cat' : 'category';
		$this->open( 'cats', __( 'Categories', 'wbw-mega-menu' ) );
		$this->text( 'head', __( 'Heading', 'wbw-mega-menu' ) );
		$this->pick( 'tax', __( 'Group', 'wbw-mega-menu' ), $tax, $main );
		$this->text( 'only', __( 'Only these (names, separated by commas)', 'wbw-mega-menu' ), '', array(), __( 'Empty: all of the first level.', 'wbw-mega-menu' ) );
		$this->text( 'up', __( 'Subcategories of (name)', 'wbw-mega-menu' ), '', array( 'only' => '' ) );
		$this->num( 'n', __( 'How many', 'wbw-mega-menu' ), 8, 1, 60 );
		$this->pick( 'look', __( 'Look', 'wbw-mega-menu' ), array( 'cards' => __( 'Picture above the name', 'wbw-mega-menu' ), 'rows' => __( 'Picture beside the name', 'wbw-mega-menu' ), 'tree' => __( 'Heading with subcategories below', 'wbw-mega-menu' ) ), 'cards' );
		$this->num( 'kids', __( 'Subcategories below each', 'wbw-mega-menu' ), 6, 0, 30, array( 'look' => 'tree' ) );
		$this->cols( 4 );
		$this->yes( 'count', __( 'Number of entries', 'wbw-mega-menu' ), '' );
		$this->yes( 'empty', __( 'Also empty ones', 'wbw-mega-menu' ), '' );
		$this->end_controls_section();
		$this->grid_style();
	}

	/** Columns of a grid; also used by the products. */
	protected function cols( $n ) {
		$this->add_responsive_control( 'cols', array( 'label' => __( 'Columns', 'wbw-mega-menu' ), 'type' => C::NUMBER, 'min' => 1, 'max' => 8, 'default' => $n, 'mobile_default' => 2, 'selectors' => array( '{{WRAPPER}} .wbwmm-grid' => '--n: {{VALUE}} !important;' ) ) );
	}

	protected function grid_style() {
		$this->text_style( 'head', __( 'Heading', 'wbw-mega-menu' ), '.wbwmm-hd' );
		$this->open( 's_grid', __( 'Entries', 'wbw-mega-menu' ), true );
		$this->typo( 'nt', '.wbwmm-nm' );
		$this->color( 'nc', __( 'Name', 'wbw-mega-menu' ), '.wbwmm-nm' );
		$this->color( 'nh', __( 'Name under the mouse', 'wbw-mega-menu' ), '.wbwmm-card:hover .wbwmm-nm' );
		$this->color( 'ib', __( 'Background of the picture', 'wbw-mega-menu' ), '.wbwmm-im', 'background' );
		$this->pick( 'ratio', __( 'Shape of the picture', 'wbw-mega-menu' ), array( '1/1' => __( 'Square', 'wbw-mega-menu' ), '4/3' => '4:3', '3/4' => '3:4', '16/9' => '16:9' ), '1/1' );
		$this->size( 'ir', __( 'Round corners of the picture', 'wbw-mega-menu' ), '', '--wbwmm-ir', 200 );
		$this->size( 'gg', __( 'Space between', 'wbw-mega-menu' ), '', '--wbwmm-gg', 80 );
		$this->end_controls_section();
	}

	private static function find( $names, $tax ) {
		$ids = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', $names ) ) ) as $n ) {
			$t = get_term_by( 'name', $n, $tax );
			$t = $t ? $t : get_term_by( 'slug', sanitize_title( $n ), $tax );
			if ( $t ) {
				$ids[] = $t->term_id;
			}
		}
		return $ids;
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$only = self::find( $s['only'], $s['tax'] );
		$up   = self::find( (string) $s['up'], $s['tax'] );
		$html = WBWMM_Blocks::cats( array( 'tax' => $s['tax'], 'only' => '' === $s['only'] ? array() : ( $only ? $only : array( -1 ) ), 'parent' => $up ? $up[0] : 0, 'n' => (int) $s['n'], 'cols' => 4, 'look' => $s['look'], 'count' => 'yes' === $s['count'], 'kids' => (int) $s['kids'], 'empty' => 'yes' === $s['empty'] ) );
		if ( ! $html ) {
			self::note( __( 'No categories fit these settings.', 'wbw-mega-menu' ) );
			return;
		}
		echo ( '' !== $s['head'] ? '<p class="wbwmm-hd">' . esc_html( $s['head'] ) . '</p>' : '' ) . '<div style="--wbwmm-ra:' . esc_attr( $s['ratio'] ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWMM_Blocks.
	}
}

class WBWMM_W_products extends WBWMM_W_cats {

	const KEY = 'products';

	protected function register_controls() {
		$cats = array();
		if ( taxonomy_exists( 'product_cat' ) ) {
			$list = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 500, 'fields' => 'id=>name' ) );
			$cats = is_array( $list ) ? $list : array();
		}
		$this->open( 'products', __( 'Products', 'wbw-mega-menu' ) );
		$this->text( 'head', __( 'Heading', 'wbw-mega-menu' ) );
		$this->pick( 'src', __( 'Which products', 'wbw-mega-menu' ), array( 'new' => __( 'Newest', 'wbw-mega-menu' ), 'featured' => __( 'Featured', 'wbw-mega-menu' ), 'sale' => __( 'On sale', 'wbw-mega-menu' ), 'best' => __( 'Best-selling', 'wbw-mega-menu' ), 'ids' => __( 'My choice (numbers)', 'wbw-mega-menu' ) ), 'new' );
		$this->text( 'ids', __( 'Numbers of the products, separated by commas', 'wbw-mega-menu' ), '', array( 'src' => 'ids' ) );
		$this->many( 'cat', __( 'Only in these categories', 'wbw-mega-menu' ), $cats, array(), array( 'src!' => 'ids' ) );
		$this->num( 'n', __( 'How many', 'wbw-mega-menu' ), 4, 1, 12 );
		$this->pick( 'look', __( 'Look', 'wbw-mega-menu' ), array( 'cards' => __( 'Picture above the name', 'wbw-mega-menu' ), 'rows' => __( 'Picture beside the name', 'wbw-mega-menu' ) ), 'cards' );
		$this->cols( 4 );
		$this->yes( 'cart', __( 'Cart button', 'wbw-mega-menu' ), '' );
		$this->end_controls_section();
		$this->grid_style();
		$this->text_style( 'price', __( 'Price', 'wbw-mega-menu' ), '.wbwmm-pr' );
		$this->button_style( 'btn', __( 'Cart button', 'wbw-mega-menu' ), '.wbwmm-btn', array( 'cart' => 'yes' ) );
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		if ( ! function_exists( 'wc_get_product' ) ) {
			self::note( __( 'This widget needs WooCommerce.', 'wbw-mega-menu' ) );
			return;
		}
		$html = WBWMM_Blocks::products( array( 'src' => $s['src'], 'ids' => explode( ',', (string) $s['ids'] ), 'cat' => $s['cat'], 'n' => (int) $s['n'], 'look' => $s['look'], 'cart' => 'yes' === $s['cart'] ) );
		if ( ! $html ) {
			self::note( __( 'No products fit these settings.', 'wbw-mega-menu' ) );
			return;
		}
		if ( 'yes' === $s['cart'] ) {
			wp_enqueue_script( 'wc-add-to-cart' );
		}
		echo ( '' !== $s['head'] ? '<p class="wbwmm-hd">' . esc_html( $s['head'] ) . '</p>' : '' ) . '<div style="--wbwmm-ra:' . esc_attr( $s['ratio'] ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWMM_Blocks.
	}
}

class WBWMM_W_banner extends WBWMM_Widget {

	const KEY = 'banner';

	protected function register_controls() {
		$this->open( 'banner', __( 'Banner', 'wbw-mega-menu' ) );
		$this->add_control( 'image', array( 'label' => __( 'Picture', 'wbw-mega-menu' ), 'type' => C::MEDIA, 'dynamic' => array( 'active' => true ) ) );
		$this->text( 'over', __( 'Small text above', 'wbw-mega-menu' ) );
		$this->text( 'title', __( 'Title', 'wbw-mega-menu' ), __( 'New in our shop', 'wbw-mega-menu' ) );
		$this->text( 'text', __( 'Text', 'wbw-mega-menu' ) );
		$this->text( 'btn', __( 'Button', 'wbw-mega-menu' ), __( 'Have a look', 'wbw-mega-menu' ) );
		$this->add_control( 'link', array( 'label' => __( 'Link', 'wbw-mega-menu' ), 'type' => C::URL, 'dynamic' => array( 'active' => true ) ) );
		$this->pick( 'at', __( 'Position of the text', 'wbw-mega-menu' ), array( 'end' => __( 'Bottom', 'wbw-mega-menu' ), 'center' => __( 'Middle', 'wbw-mega-menu' ), 'start' => __( 'Top', 'wbw-mega-menu' ) ), 'end' );
		$this->side( 'align', '.wbwmm-ban', 'align-items' );
		$this->end_controls_section();
		$this->open( 's_ban', __( 'Banner', 'wbw-mega-menu' ), true );
		$this->size( 'h', __( 'Height', 'wbw-mega-menu' ), '.wbwmm-ban', 'min-height', 700 );
		$this->color( 'bg', __( 'Background', 'wbw-mega-menu' ), '.wbwmm-ban', 'background-color' );
		$this->color( 'sh', __( 'Shade over the picture', 'wbw-mega-menu' ), '', '--wbwmm-sh' );
		$this->size( 'r', __( 'Round corners', 'wbw-mega-menu' ), '.wbwmm-ban', 'border-radius', 60 );
		$this->box( 'p', __( 'Space inside', 'wbw-mega-menu' ), '.wbwmm-ban' );
		$this->end_controls_section();
		$this->text_style( 'over', __( 'Small text', 'wbw-mega-menu' ), '.wbwmm-ov' );
		$this->text_style( 'title', __( 'Title', 'wbw-mega-menu' ), '.wbwmm-ti' );
		$this->text_style( 'text', __( 'Text', 'wbw-mega-menu' ), '.wbwmm-te' );
		$this->button_style( 'btn', __( 'Button', 'wbw-mega-menu' ), '.wbwmm-btn' );
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$tag = 'div';
		$this->add_render_attribute( 'b', 'class', array( 'wbwmm-ban', 'at-' . $s['at'] ) );
		if ( ! empty( $s['link']['url'] ) ) {
			$tag = 'a';
			$this->add_link_attributes( 'b', $s['link'] );
		}
		$pic = '';
		if ( ! empty( $s['image']['url'] ) ) {
			$pic = ! empty( $s['image']['id'] ) ? wp_get_attachment_image( (int) $s['image']['id'], 'large', false, array( 'alt' => '' ) ) : '';
			$pic = $pic ? $pic : '<img src="' . esc_url( $s['image']['url'] ) . '" alt="">';
			$this->add_render_attribute( 'b', 'class', 'has-pic' );
		}
		echo '<' . $tag . ' ' . $this->get_render_attribute_string( 'b' ) . '>' . $pic; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		foreach ( array( 'over' => 'wbwmm-ov', 'title' => 'wbwmm-ti', 'text' => 'wbwmm-te', 'btn' => 'wbwmm-btn' ) as $k => $c ) {
			if ( '' !== (string) $s[ $k ] ) {
				echo '<span class="' . esc_attr( $c ) . '">' . esc_html( $s[ $k ] ) . '</span>';
			}
		}
		echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
