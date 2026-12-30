<?php
/**
 * Ready-made mega menus and rows with a menu.
 *
 * @package WBWMegaMenu
 */

defined( 'ABSPATH' ) || exit;

class WBWMM_Designs extends WBWMM_Kit {

	/** Key => kind, name. */
	public static function all() {
		$shop = ! taxonomy_exists( 'product_cat' ) ? array() : array(
			'mega-shop' => array( 'mega', __( 'Categories and new products', 'wbw-mega-menu' ) ),
			'mega-cats' => array( 'mega', __( 'Categories with pictures', 'wbw-mega-menu' ) ),
		);
		return array(
			'mega-links'  => array( 'mega', __( 'Three columns and a banner', 'wbw-mega-menu' ) ),
			'mega-icons'  => array( 'mega', __( 'Services with icons and descriptions', 'wbw-mega-menu' ) ),
		) + $shop + array(
			'bar-light'   => array( 'bar', __( 'Logo and menu', 'wbw-mega-menu' ) ),
			'bar-dark'    => array( 'bar', __( 'Dark row, menu in the centre', 'wbw-mega-menu' ) ),
			'bar-only'    => array( 'bar', __( 'Only the menu', 'wbw-mega-menu' ) ),
			'bar-side'    => array( 'bar', __( 'Logo and button with side menu', 'wbw-mega-menu' ) ),
		);
	}

	private static function links( $head, $rows, $more = array() ) {
		$items = array();
		foreach ( $rows as $r ) {
			$items[] = array( '_id' => self::id(), 'text' => $r[0], 'link' => array( 'url' => '#' ), 'desc' => $r[1] ?? '', 'badge' => $r[2] ?? '', 'color' => '#b91c1c' ) + ( empty( $r[3] ) ? array() : array( 'icon' => array( 'value' => 'fas fa-' . $r[3], 'library' => 'fa-solid' ) ) );
		}
		return self::w( 'links', array( 'head' => $head, 'items' => $items ) + $more );
	}

	/** The logo of the website; without one, its name. */
	private static function logo( $color = '' ) {
		$id = (int) get_theme_mod( 'custom_logo' );
		$px = array( 'unit' => 'px', 'size' => 150 );
		if ( $id && wp_get_attachment_image_url( $id, 'full' ) ) {
			return self::w( '-image', array( 'image' => array( 'id' => $id, 'url' => wp_get_attachment_image_url( $id, 'full' ) ), 'image_size' => 'full', 'width' => $px, 'link_to' => 'custom', 'link' => array( 'url' => home_url( '/' ) ), 'align' => 'left' ) );
		}
		return self::w( '-heading', array( 'title' => get_bloginfo( 'name' ), 'header_size' => 'div', 'link' => array( 'url' => home_url( '/' ) ), 'typography_typography' => 'custom', 'typography_font_size' => array( 'unit' => 'px', 'size' => 24 ), 'typography_font_weight' => '700', 'title_color' => $color ? $color : '#0f172a' ) );
	}

	public static function elements( $key ) {
		$pic  = array( 'url' => WBWMM_URL . 'assets/banner.jpg', 'id' => '' );
		$box  = array( 'content_width' => 'full', 'padding' => self::pad( 28 ), 'flex_align_items' => 'stretch' );
		$px   = static function ( $n ) {
			return array( 'unit' => 'px', 'size' => $n );
		};
		$bar  = array( 'content_width' => 'boxed', 'padding' => self::pad( 10, 16 ), 'flex_direction_mobile' => 'row', 'flex_wrap' => 'nowrap', 'flex_wrap_mobile' => 'nowrap', 'flex_align_items' => 'center', 'flex_justify_content' => 'space-between', 'background_background' => 'classic', 'background_color' => '#ffffff', 'border_border' => 'solid', 'border_width' => self::pad( 0, 0, 1, 0 ), 'border_color' => '#e2e8f0' );
		$half = static function ( $n, $in ) {
			return self::c( array( 'width' => self::pc( $n ), 'width_tablet' => self::pc( 50 ), 'width_mobile' => self::pc( 50 ) ), $in );
		};
		$nav  = array( 'spread' => 'flex-end', 't1_typography' => 'custom', 't1_font_size' => $px( 16 ), 't1_font_weight' => '500', 'sticky' => 'yes', 'bside' => 'end' );
		switch ( $key ) {
			case 'mega-links':
				return array(
					self::row(
						array(
							self::col( 21, array( self::links( __( 'Company', 'wbw-mega-menu' ), array( array( __( 'About us', 'wbw-mega-menu' ) ), array( __( 'Our team', 'wbw-mega-menu' ) ), array( __( 'Jobs', 'wbw-mega-menu' ), '', __( 'New', 'wbw-mega-menu' ) ), array( __( 'Contact', 'wbw-mega-menu' ) ) ) ) ) ),
							self::col( 21, array( self::links( __( 'Services', 'wbw-mega-menu' ), array( array( __( 'Advice', 'wbw-mega-menu' ) ), array( __( 'Planning', 'wbw-mega-menu' ) ), array( __( 'Installation', 'wbw-mega-menu' ) ), array( __( 'Repairs', 'wbw-mega-menu' ) ) ) ) ) ),
							self::col( 21, array( self::links( __( 'Help', 'wbw-mega-menu' ), array( array( __( 'Questions and answers', 'wbw-mega-menu' ) ), array( __( 'Delivery', 'wbw-mega-menu' ) ), array( __( 'Returns', 'wbw-mega-menu' ) ), array( __( 'Opening hours', 'wbw-mega-menu' ) ) ) ) ) ),
							self::col( 37, array( self::w( 'banner', array( 'image' => $pic, 'title' => __( 'Visit our showroom', 'wbw-mega-menu' ), 'text' => __( 'Open from Monday to Saturday', 'wbw-mega-menu' ), 'btn' => __( 'Plan your visit', 'wbw-mega-menu' ), 'link' => array( 'url' => '#' ) ) ) ) ),
						),
						28,
						false,
						$box
					),
				);
			case 'mega-icons':
				$l = array( array( __( 'Web design', 'wbw-mega-menu' ), __( 'Websites that fit your company', 'wbw-mega-menu' ), '', 'palette' ), array( __( 'Online shops', 'wbw-mega-menu' ), __( 'Sell your products everywhere', 'wbw-mega-menu' ), __( 'Popular', 'wbw-mega-menu' ), 'shopping-cart' ), array( __( 'Search engines', 'wbw-mega-menu' ), __( 'Be found by more customers', 'wbw-mega-menu' ), '', 'search' ), array( __( 'Security', 'wbw-mega-menu' ), __( 'Updates, backups and protection', 'wbw-mega-menu' ), '', 'lock' ), array( __( 'Photography', 'wbw-mega-menu' ), __( 'Pictures of people and products', 'wbw-mega-menu' ), '', 'camera' ), array( __( 'Support', 'wbw-mega-menu' ), __( 'We answer on the same day', 'wbw-mega-menu' ), '', 'comments' ) );
				return array( self::c( $box, array( self::links( '', $l, array( 'cols' => 3, 'cols_tablet' => 2, 'cols_mobile' => 1, 'lg' => $px( 8 ), 'lis' => $px( 24 ), 'lt_typography' => 'custom', 'lt_font_size' => $px( 16 ), 'lt_font_weight' => '600' ) ) ), false ) );
			case 'mega-shop':
				return array( self::row( array( self::col( 48, array( self::w( 'cats', array( 'look' => 'tree', 'cols' => 2, 'n' => 4, 'cols_mobile' => 2 ) ) ) ), self::col( 52, array( self::w( 'products', array( 'head' => __( 'New in the shop', 'wbw-mega-menu' ), 'n' => 3, 'cols' => 3, 'cols_mobile' => 2 ) ) ) ) ), 36, false, $box ) );
			case 'mega-cats':
				return array( self::c( $box, array( self::w( 'cats', array( 'n' => 6, 'cols' => 6, 'cols_tablet' => 3, 'cols_mobile' => 2 ) ) ), false ) );
			case 'bar-light':
				return array( self::row( array( $half( 22, array( self::logo() ) ), $half( 78, array( self::w( 'nav', $nav ) ) ) ), 20, false, $bar ) );
			case 'bar-dark':
				return array( self::c( array( 'background_color' => '#0f172a', 'border_border' => 'none' ) + $bar, array( self::w( 'nav', array( 'spread' => 'center', 'mark' => 'fill', 'r' => $px( 6 ), 'cn' => '#e2e8f0', 'ch' => '#ffffff', 'bh' => 'rgba(255,255,255,0.14)', 'bside' => 'start' ) + $nav ) ), false ) );
			case 'bar-only':
				return array( self::c( array( 'content_width' => 'full', 'padding' => self::pad( 0 ) ), array( self::w( 'nav', array( 'sticky' => '' ) + $nav ) ), false ) );
			case 'bar-side':
				return array( self::row( array( $half( 50, array( self::logo() ) ), $half( 50, array( self::w( 'side', array( 'bside' => 'end' ) ) ) ) ), 20, false, $bar ) );
		}
		return array();
	}
}
