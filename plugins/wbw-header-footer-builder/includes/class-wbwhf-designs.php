<?php
/**
 * Ready-made designs: normal Elementor elements that the owner changes in Elementor.
 * They use the logo, menu and name of the website and load nothing from other servers.
 *
 * @package WBWHeaderFooterBuilder
 */

defined( 'ABSPATH' ) || exit;

class WBWHF_Designs {

	const INK  = '#111827';
	const MAIN = '#0f766e';

	/** Key => type, name, settings of the template. */
	public static function all() {
		$sticky = array( 'sticky' => 'always', 'sbg' => '#ffffff' );
		return array(
			'h-classic'  => array( 'header', __( 'Logo, menu and button', 'wbw-header-footer-builder' ), $sticky + array( 'spad' => 8 ) ),
			'h-shop'     => array( 'header', __( 'Store: search, account and cart', 'wbw-header-footer-builder' ), $sticky ),
			'h-center'   => array( 'header', __( 'Logo in the centre', 'wbw-header-footer-builder' ), array() ),
			'h-two'      => array( 'header', __( 'Two rows with contact details', 'wbw-header-footer-builder' ), array() ),
			'h-over'     => array( 'header', __( 'Transparent over a picture', 'wbw-header-footer-builder' ), array( 'over' => 1, 'sticky' => 'always', 'sbg' => '#111827', 'spad' => 8 ) ),
			'h-mini'     => array( 'header', __( 'Logo and menu button', 'wbw-header-footer-builder' ), array( 'sticky' => 'up', 'sbg' => '#ffffff' ) ),
			'a-news'     => array( 'above', __( 'Announcement', 'wbw-header-footer-builder' ), array() ),
			'a-contact'  => array( 'above', __( 'Contact details and social icons', 'wbw-header-footer-builder' ), array() ),
			'f-columns'  => array( 'footer', __( 'Four columns', 'wbw-header-footer-builder' ), array() ),
			'f-light'    => array( 'footer', __( 'Light, three columns', 'wbw-header-footer-builder' ), array() ),
			'f-center'   => array( 'footer', __( 'In the centre', 'wbw-header-footer-builder' ), array() ),
			'f-mini'     => array( 'footer', __( 'One line', 'wbw-header-footer-builder' ), array() ),
			'b-call'     => array( 'before', __( 'Call to action', 'wbw-header-footer-builder' ), array() ),
			'b-reasons'  => array( 'before', __( 'Three good reasons', 'wbw-header-footer-builder' ), array() ),
			'x-mega'     => array( 'block', __( 'Mega menu with three columns', 'wbw-header-footer-builder' ), array() ),
			'x-contact'  => array( 'block', __( 'Contact details for the phone menu', 'wbw-header-footer-builder' ), array() ),
		);
	}

	/* ------------------------------------------------------------ helpers */

	private static function px( $n ) {
		return array( 'unit' => 'px', 'size' => $n, 'sizes' => array() );
	}

	private static function pad( $y, $x = 20 ) {
		return array( 'unit' => 'px', 'top' => (string) $y, 'right' => (string) $x, 'bottom' => (string) $y, 'left' => (string) $x, 'isLinked' => false );
	}

	private static function gap( $n ) {
		return array( 'unit' => 'px', 'size' => $n, 'column' => (string) $n, 'row' => (string) $n, 'isLinked' => true );
	}

	/** A container. */
	private static function box( $settings, $children, $inner = false ) {
		return array( 'id' => '', 'elType' => 'container', 'isInner' => $inner, 'settings' => $settings, 'elements' => $children );
	}

	/** A row over the whole width with its content in the middle. */
	private static function row( $bg, $y, $children, $more = array() ) {
		return self::box(
			$more + array( 'content_width' => 'boxed', 'boxed_width' => self::px( 1200 ), 'flex_direction' => 'row', 'flex_justify_content' => 'space-between', 'flex_align_items' => 'center', 'flex_gap' => self::gap( 20 ), 'padding' => self::pad( $y ) ) + ( $bg ? array( 'background_background' => 'classic', 'background_color' => $bg ) : array() ),
			$children
		);
	}

	private static function col( $width, $children, $more = array() ) {
		return self::box( $more + array( 'content_width' => 'full', 'width' => array( 'unit' => '%', 'size' => $width, 'sizes' => array() ), 'width_mobile' => array( 'unit' => '%', 'size' => 100, 'sizes' => array() ), 'flex_direction' => 'column', 'flex_gap' => self::gap( 14 ), 'padding' => self::pad( 0, 0 ) ), $children, true );
	}

	/** A small group of widgets next to each other. */
	private static function group( $children, $gap = 16, $more = array() ) {
		return self::box( $more + array( 'content_width' => 'full', 'width' => array( 'unit' => 'custom', 'size' => 'auto', 'sizes' => array() ), 'width_mobile' => array( 'unit' => 'custom', 'size' => 'auto', 'sizes' => array() ), 'flex_direction' => 'row', 'flex_direction_mobile' => 'row', 'flex_wrap' => 'nowrap', 'flex_wrap_mobile' => 'nowrap', 'flex_align_items' => 'center', 'flex_gap' => self::gap( $gap ), 'padding' => self::pad( 0, 0 ) ), $children, true );
	}

	private static function w( $type, $settings = array() ) {
		return array( 'id' => '', 'elType' => 'widget', 'widgetType' => $type, 'settings' => $settings, 'elements' => array() );
	}

	private static function letters( $prefix, $size, $weight = '' ) {
		return array( $prefix . '_typography' => 'custom', $prefix . '_font_size' => self::px( $size ) ) + ( $weight ? array( $prefix . '_font_weight' => (string) $weight ) : array() );
	}

	private static function logo( $color = self::INK, $more = array() ) {
		return self::w( 'wbwhf_logo', $more + array( 'c1' => $color, 'w' => self::px( 150 ), 'w_mobile' => self::px( 120 ) ) );
	}

	private static function menu( $color, $hover, $more = array() ) {
		return self::w( 'wbwhf_menu', $more + array( 'c' => $color, 'ch' => $hover, 'ca' => $hover, 'cm' => $hover, 'bc' => $color, 'pa' => self::MAIN ) + self::letters( 't1', 16, 500 ) );
	}

	/** A menu for a footer: below each other and never a button. */
	private static function links( $color, $hover ) {
		return self::menu( $color, $hover, self::foot() + array( 'layout' => 'v', 'mark' => 'none', 'px' => self::px( 0 ), 'py' => self::px( 5 ) ) );
	}

	/** The footer menu, if the website has one. */
	private static function foot() {
		$menu = WBWHF_Menu::guess( true );
		return array( 'menu' => $menu ? $menu->slug : '', 'label' => __( 'Footer menu', 'wbw-header-footer-builder' ), 'bp' => 'never', 'depth' => '1' );
	}

	private static function button( $text, $bg = self::MAIN, $ink = '#ffffff', $more = array() ) {
		return self::w( 'button', $more + array( 'text' => $text, 'link' => array( 'url' => home_url( '/contact/' ), 'is_external' => '', 'nofollow' => '' ), 'size' => 'sm', 'background_background' => 'classic', 'background_color' => $bg, 'button_text_color' => $ink, 'border_radius' => array( 'unit' => 'px', 'top' => '8', 'right' => '8', 'bottom' => '8', 'left' => '8', 'isLinked' => true ) ) + self::letters( 'typography', 15, 600 ) );
	}

	private static function head( $text, $color, $size = 17, $tag = 'h3', $more = array() ) {
		return self::w( 'heading', $more + array( 'title' => $text, 'header_size' => $tag, 'title_color' => $color ) + self::letters( 'typography', $size, 700 ) );
	}

	private static function text( $text, $color, $size = 15, $more = array() ) {
		return self::w( 'text-editor', $more + array( 'editor' => '<p style="margin:0">' . $text . '</p>', 'text_color' => $color ) + self::letters( 'typography', $size ) );
	}

	private static function details( $color, $icon, $inline = false, $more = array() ) {
		$items = array(
			array( 'fas fa-phone-alt', '+1 555 010 0100', 'tel:+15550100100' ),
			array( 'fas fa-envelope', 'hello@example.com', 'mailto:hello@example.com' ),
		);
		if ( ! $inline ) {
			$items[] = array( 'fas fa-map-marker-alt', __( '12 Example Street, Your City', 'wbw-header-footer-builder' ), '' );
		}
		$list = array();
		foreach ( $items as $n => $i ) {
			$list[] = array( '_id' => 'i' . $n . substr( md5( $i[0] ), 0, 5 ), 'text' => $i[1], 'selected_icon' => array( 'value' => $i[0], 'library' => 'fa-solid' ), 'link' => array( 'url' => $i[2], 'is_external' => '', 'nofollow' => '' ) );
		}
		return self::w( 'icon-list', $more + array( 'view' => $inline ? 'inline' : 'traditional', 'icon_list' => $list, 'icon_color' => $icon, 'text_color' => $color, 'space_between' => self::px( $inline ? 22 : 10 ), 'icon_size' => self::px( 14 ) ) + self::letters( 'icon_typography', $inline ? 14 : 15 ) );
	}

	private static function social( $color, $more = array() ) {
		$list = array();
		foreach ( array( 'facebook-f' => 'facebook.com', 'instagram' => 'instagram.com', 'youtube' => 'youtube.com' ) as $icon => $site ) {
			$list[] = array( '_id' => substr( md5( $icon ), 0, 7 ), 'social_icon' => array( 'value' => 'fab fa-' . $icon, 'library' => 'fa-brands' ), 'link' => array( 'url' => 'https://www.' . $site . '/', 'is_external' => 'true', 'nofollow' => '' ) );
		}
		return self::w( 'social-icons', $more + array( 'social_icon_list' => $list, 'shape' => 'circle', 'icon_color' => 'custom', 'icon_primary_color' => 'rgba(0,0,0,0)', 'icon_secondary_color' => $color, 'icon_size' => self::px( 16 ), 'icon_padding' => array( 'unit' => 'em', 'size' => 0.4, 'sizes' => array() ), 'align' => 'left' ) );
	}

	private static function copyright( $color, $more = array() ) {
		return self::w( 'wbwhf_copyright', $more + array( 'c' => $color ) + self::letters( 't', 14 ) );
	}

	/* ------------------------------------------------------------ designs */

	public static function elements( $key ) {
		$ink   = self::INK;
		$main  = self::MAIN;
		$soft  = '#d1d5db';
		$woo   = class_exists( 'WooCommerce' );
		$about = __( 'Write in one or two sentences what you do and for whom.', 'wbw-header-footer-builder' );
		$quote = __( 'Get a quote', 'wbw-header-footer-builder' );
		$hide  = array( 'hide_mobile' => 'hidden-mobile' );
		$line  = array( 'border_border' => 'solid', 'border_width' => array( 'unit' => 'px', 'top' => '1', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => false ), 'border_color' => 'rgba(148,163,184,0.35)' );
		$under = array( 'border_border' => 'solid', 'border_width' => array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '1', 'left' => '0', 'isLinked' => false ), 'border_color' => '#e5e7eb' );
		$keep  = array( 'flex_direction_mobile' => 'row', 'flex_wrap_mobile' => 'nowrap' );
		switch ( $key ) {
			case 'h-classic':
				return array( self::row( '#ffffff', 16, array( self::logo(), self::group( array( self::menu( $ink, $main ), self::button( $quote, $main, '#ffffff', $hide ) ), 24 ) ), $keep + $under ) );
			case 'h-shop':
				$icons = array( self::w( 'wbwhf_account', array( 'c' => $ink, 'ch' => $main ) ) );
				if ( $woo ) {
					$icons[] = self::w( 'wbwhf_cart', array( 'c' => $ink, 'ch' => $main ) );
				}
				return array(
					self::row( '#ffffff', 14, array( self::logo(), self::w( 'wbwhf_search', array( 'what' => $woo ? 'product' : '', 'w' => self::px( 460 ) ) + $hide ), self::group( array_merge( array( self::w( 'wbwhf_search', array( 'look' => 'over', 'what' => $woo ? 'product' : '', 'c' => $ink, 'hide_desktop' => 'hidden-desktop', 'hide_tablet' => 'hidden-tablet' ) ) ), $icons, array( self::menu( $ink, $main, array( 'bp' => 'always', 'hide_desktop' => 'hidden-desktop' ) ) ) ), 14 ) ), $keep ),
					self::row( '#f8fafc', 2, array( self::menu( $ink, $main, array( 'bp' => 'never' ) ) ), array( 'flex_justify_content' => 'center', 'hide_tablet' => 'hidden-tablet', 'hide_mobile' => 'hidden-mobile' ) + $under ),
				);
			case 'h-center':
				return array( self::row( '#ffffff', 20, array( self::logo( $ink, array( 'side' => 'center', 'w' => self::px( 180 ) ) ), self::menu( $ink, $main, array( 'side' => 'center' ) ) ), array( 'flex_direction' => 'column', 'flex_justify_content' => 'center', 'flex_gap' => self::gap( 12 ), 'flex_direction_mobile' => 'row', 'flex_justify_content_mobile' => 'space-between' ) + $under ) );
			case 'h-two':
				return array(
					self::row( '#ffffff', 18, array( self::logo(), self::group( array( self::details( '#374151', $main, true ), self::button( $quote, $main ) ), 26, $hide ), self::menu( $ink, $main, array( 'bp' => 'always', 'hide_desktop' => 'hidden-desktop', 'hide_tablet' => 'hidden-tablet' ) ) ), $keep ),
					self::row( $ink, 4, array( self::menu( '#ffffff', '#5eead4', array( 'bp' => 'never' ) ), self::social( '#ffffff' ) ), $hide ),
				);
			case 'h-over':
				return array( self::row( '', 22, array( self::logo( '#ffffff' ), self::group( array( self::menu( '#ffffff', '#ffffff' ), self::button( $quote, '#ffffff', $ink, $hide ) ), 24 ) ), $keep ) );
			case 'h-mini':
				return array( self::row( '#ffffff', 14, array( self::logo(), self::menu( $ink, $main, array( 'bp' => 'always', 'panel' => 'full', 'btext' => __( 'Menu', 'wbw-header-footer-builder' ) ) ) ), $keep + $under ) );
			case 'a-news':
				return array( self::row( $main, 9, array( self::text( __( 'Free shipping on all orders this week.', 'wbw-header-footer-builder' ) . ' <a href="' . esc_url( home_url( '/' ) ) . '" style="color:#fff;text-decoration:underline">' . __( 'Shop now', 'wbw-header-footer-builder' ) . '</a>', '#ffffff', 15, array( 'align' => 'center' ) ) ), array( 'flex_justify_content' => 'center' ) ) );
			case 'a-contact':
				return array( self::row( $ink, 6, array( self::details( '#ffffff', '#5eead4', true ), self::social( '#ffffff', $hide ) ), array( 'flex_justify_content_mobile' => 'center' ) ) );
			case 'f-columns':
				return array(
					self::row(
						$ink,
						56,
						array(
							self::col( 32, array( self::logo( '#ffffff' ), self::text( $about, $soft ), self::social( '#ffffff' ) ) ),
							self::col( 18, array( self::head( __( 'Pages', 'wbw-header-footer-builder' ), '#ffffff' ), self::links( $soft, '#ffffff' ) ) ),
							self::col( 22, array( self::head( __( 'Opening hours', 'wbw-header-footer-builder' ), '#ffffff' ), self::text( __( 'Monday to Friday: 9:00 to 18:00', 'wbw-header-footer-builder' ) . '<br>' . __( 'Saturday: 10:00 to 14:00', 'wbw-header-footer-builder' ), $soft ) ) ),
							self::col( 22, array( self::head( __( 'Contact', 'wbw-header-footer-builder' ), '#ffffff' ), self::details( $soft, '#5eead4' ) ) ),
						),
						array( 'flex_align_items' => 'flex-start', 'flex_wrap_mobile' => 'wrap', 'flex_gap' => self::gap( 28 ) )
					),
					self::row( $ink, 16, array( self::copyright( $soft ) ), array( 'flex_justify_content' => 'center' ) + $line ),
				);
			case 'f-light':
				return array(
					self::row( '#f1f5f9', 48, array( self::col( 40, array( self::logo(), self::text( $about, '#374151' ) ) ), self::col( 24, array( self::head( __( 'Pages', 'wbw-header-footer-builder' ), $ink ), self::links( '#374151', $main ) ) ), self::col( 28, array( self::head( __( 'Contact', 'wbw-header-footer-builder' ), $ink ), self::details( '#374151', $main ) ) ) ), array( 'flex_align_items' => 'flex-start', 'flex_wrap_mobile' => 'wrap', 'flex_gap' => self::gap( 28 ) ) ),
					self::row( '#f1f5f9', 14, array( self::copyright( '#374151' ), self::social( $main ) ), $line ),
				);
			case 'f-center':
				return array( self::row( $ink, 48, array( self::logo( '#ffffff', array( 'side' => 'center' ) ), self::menu( $soft, '#ffffff', array( 'side' => 'center' ) + self::foot() ), self::social( '#ffffff', array( 'align' => 'center' ) ), self::copyright( $soft, array( 'align' => 'center' ) ) ), array( 'flex_direction' => 'column', 'flex_justify_content' => 'center', 'flex_gap' => self::gap( 22 ) ) ) );
			case 'f-mini':
				return array( self::row( '#ffffff', 18, array( self::copyright( '#374151' ), self::menu( '#374151', $main, array( 'mark' => 'none', 'py' => self::px( 4 ) ) + self::foot() ) ), array( 'flex_wrap' => 'wrap' ) + $line ) );
			case 'b-call':
				return array( self::row( $main, 44, array( self::col( 66, array( self::head( __( 'Do you have a question?', 'wbw-header-footer-builder' ), '#ffffff', 30, 'h2' ), self::text( __( 'Write to us. We answer within one working day.', 'wbw-header-footer-builder' ), '#ffffff', 17 ) ) ), self::button( __( 'Contact us', 'wbw-header-footer-builder' ), '#ffffff', $ink, array( 'size' => 'md' ) ) ) ) );
			case 'b-reasons':
				$cols = array();
				foreach ( array( array( 'fas fa-truck', __( 'Fast delivery', 'wbw-header-footer-builder' ), __( 'At your door in 2 to 3 days', 'wbw-header-footer-builder' ) ), array( 'fas fa-undo-alt', __( '30 days to return', 'wbw-header-footer-builder' ), __( 'Not right? Send it back', 'wbw-header-footer-builder' ) ), array( 'fas fa-lock', __( 'Safe payment', 'wbw-header-footer-builder' ), __( 'Card, bank transfer or on delivery', 'wbw-header-footer-builder' ) ) ) as $r ) {
					$cols[] = self::col( 31, array( self::w( 'icon-box', array( 'selected_icon' => array( 'value' => $r[0], 'library' => 'fa-solid' ), 'title_text' => $r[1], 'description_text' => $r[2], 'position' => 'left', 'position_mobile' => 'left', 'title_size' => 'h3', 'primary_color' => $main, 'title_color' => $ink, 'description_color' => '#374151', 'icon_size' => self::px( 28 ), 'text_align' => 'left' ) + self::letters( 'title_typography', 17, 700 ) + self::letters( 'description_typography', 15 ) ) ) );
				}
				return array( self::row( '#f1f5f9', 30, $cols, array( 'flex_wrap_mobile' => 'wrap' ) ) );
			case 'x-mega':
				$one = static function ( $title, $items ) use ( $ink, $main ) {
					$list = array();
					foreach ( $items as $n => $t ) {
						$list[] = array( '_id' => 'm' . $n . substr( md5( $title ), 0, 5 ), 'text' => $t, 'selected_icon' => array( 'value' => '', 'library' => '' ), 'link' => array( 'url' => home_url( '/' ), 'is_external' => '', 'nofollow' => '' ) );
					}
					return array( self::head( $title, $ink, 16 ), self::w( 'icon-list', array( 'icon_list' => $list, 'text_color' => '#374151', 'text_color_hover' => $main, 'space_between' => self::px( 10 ) ) + self::letters( 'icon_typography', 15 ) ) );
				};
				$l   = __( 'Link', 'wbw-header-footer-builder' );
				return array( self::row( '#ffffff', 28, array( self::col( 30, $one( __( 'First column', 'wbw-header-footer-builder' ), array( $l . ' 1', $l . ' 2', $l . ' 3' ) ) ), self::col( 30, $one( __( 'Second column', 'wbw-header-footer-builder' ), array( $l . ' 4', $l . ' 5', $l . ' 6' ) ) ), self::col( 34, array( self::head( __( 'Our offer', 'wbw-header-footer-builder' ), $ink, 18 ), self::text( __( 'Say in one sentence why people should look here.', 'wbw-header-footer-builder' ), '#374151' ), self::button( __( 'Show more', 'wbw-header-footer-builder' ) ) ), array( 'background_background' => 'classic', 'background_color' => '#f1f5f9', 'padding' => self::pad( 20 ), 'border_radius' => array( 'unit' => 'px', 'top' => '10', 'right' => '10', 'bottom' => '10', 'left' => '10', 'isLinked' => true ) ) ) ), array( 'flex_align_items' => 'flex-start', 'flex_wrap_mobile' => 'wrap' ) ) );
			case 'x-contact':
				return array( self::row( '', 10, array( self::details( $ink, $main ), self::social( $main ) ), array( 'flex_direction' => 'column', 'flex_align_items' => 'flex-start', 'flex_gap' => self::gap( 14 ), 'padding' => self::pad( 10, 10 ) ) ) );
		}
		return array();
	}
}
