<?php
/**
 * Ready-made cards and pages. They become normal Elementor templates that can be changed.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

class WBWEW_Designs {

	/** Key => kind (card, single, page), name. */
	public static function all() {
		return array(
			'card-classic'   => array( 'card', __( 'Classic card', 'wbw-woocommerce-widgets' ) ),
			'card-stock'     => array( 'card', __( 'Card with stock and countdown', 'wbw-woocommerce-widgets' ) ),
			'card-side'      => array( 'card', __( 'Picture beside the text', 'wbw-woocommerce-widgets' ) ),
			'single-classic' => array( 'single', __( 'Gallery and details', 'wbw-woocommerce-widgets' ) ),
			'single-grid'    => array( 'single', __( 'Large pictures', 'wbw-woocommerce-widgets' ) ),
			'shop-side'      => array( 'page', __( 'Store with filter at the side', 'wbw-woocommerce-widgets' ) ),
			'shop-top'       => array( 'page', __( 'Store with filter above', 'wbw-woocommerce-widgets' ) ),
			'home'           => array( 'page', __( 'Home page of a store', 'wbw-woocommerce-widgets' ) ),
		);
	}

	private static function id() {
		return substr( md5( wp_generate_uuid4() ), 0, 7 );
	}

	private static function w( $key, $set = array() ) {
		return array( 'id' => self::id(), 'elType' => 'widget', 'widgetType' => 0 === strpos( $key, '-' ) ? substr( $key, 1 ) : 'wbwew_' . $key, 'settings' => $set, 'elements' => array() );
	}

	private static function gap( $n ) {
		return array( 'unit' => 'px', 'size' => $n, 'column' => (string) $n, 'row' => (string) $n, 'isLinked' => true );
	}

	private static function pad( $t, $r = null, $b = null, $l = null ) {
		return array( 'unit' => 'px', 'top' => (string) $t, 'right' => (string) ( $r ?? $t ), 'bottom' => (string) ( $b ?? $t ), 'left' => (string) ( $l ?? $r ?? $t ), 'isLinked' => false );
	}

	private static function pc( $n ) {
		return array( 'unit' => '%', 'size' => $n );
	}

	/** A container. $inner: it is inside another one. */
	private static function c( $set, $in, $inner = true ) {
		return array( 'id' => self::id(), 'elType' => 'container', 'isInner' => $inner, 'settings' => $set + ( $inner ? array( 'content_width' => 'full', 'padding' => self::pad( 0 ) ) : array() ), 'elements' => $in );
	}

	private static function row( $cols, $gap = 40, $inner = false, $extra = array() ) {
		return self::c( $extra + array( 'flex_direction' => 'row', 'flex_direction_mobile' => 'column', 'flex_gap' => self::gap( $gap ), 'flex_align_items' => 'flex-start' ), $cols, $inner );
	}

	private static function col( $width, $in, $extra = array() ) {
		return self::c( $extra + array( 'width' => self::pc( $width ), 'width_mobile' => self::pc( 100 ), 'flex_gap' => self::gap( 16 ) ), $in );
	}

	private static function heading( $text, $tag = 'h2' ) {
		return self::w( '-heading', array( 'title' => $text, 'header_size' => $tag ) );
	}

	private static function link( $text, $url ) {
		return self::w( '-button', array( 'text' => $text, 'link' => array( 'url' => $url ), 'background_color' => WBWEW_Options::get( 'main' ) ) );
	}

	/** Elements of a design. */
	public static function elements( $key ) {
		$card  = array( 'content_width' => 'full', 'flex_direction' => 'column', 'flex_gap' => self::gap( 10 ), 'border_border' => 'solid', 'border_width' => self::pad( 1 ), 'border_color' => '#dfe3e8', 'border_radius' => self::pad( 14 ), 'background_background' => 'classic', 'background_color' => '#ffffff', 'overflow' => 'hidden', 'min_height' => self::pc( 100 ) );
		$head  = array( 'tag' => 'h3', 'link' => 'yes', 't_typography' => 'custom', 't_font_size' => array( 'unit' => 'px', 'size' => 18 ), 't_font_weight' => '600', 't_line_height' => array( 'unit' => 'em', 'size' => 1.35 ) );
		$price = array( 't_typography' => 'custom', 't_font_size' => array( 'unit' => 'px', 'size' => 19 ) );
		$image = array( 'file' => 'woocommerce_thumbnail', 'link' => 'yes', 'hover' => 'second', 'ratio' => '1/1' );
		$full  = array( 'form' => 'button', 'full' => 'yes' );
		$page  = array( 'content_width' => 'boxed', 'padding' => self::pad( 40, 16, 40 ) );
		switch ( $key ) {
			case 'card-classic':
				return array( self::c( array( 'padding' => self::pad( 0 ) ) + $card, array( self::w( 'image', $image + array( 'badges' => array( 'sale', 'out' ) ) ), self::c( array( 'padding' => self::pad( 4, 16, 16 ), 'flex_gap' => self::gap( 8 ), 'flex_grow' => 1 ), array( self::w( 'title', $head ), self::w( 'rating', array( 'link' => '' ) ), self::w( 'price', $price ), self::w( 'cart', $full ) ) ) ), false ) );
			case 'card-stock':
				return array( self::c( array( 'padding' => self::pad( 14 ) ) + $card, array( self::w( 'image', array( 'r' => array( 'unit' => 'px', 'size' => 10 ), 'badges' => array( 'sale', 'new', 'out' ), 'badge_sale' => 'amount' ) + $image ), self::w( 'title', $head ), self::w( 'price', array( 'save' => 'percent' ) + $price ), self::w( 'countdown', array( 'label' => '', 'look' => 'line' ) ), self::w( 'stock' ), self::w( 'cart', $full ) ), false ) );
			case 'card-side':
				return array( self::c( array( 'flex_direction' => 'row', 'flex_direction_mobile' => 'row', 'flex_wrap' => 'nowrap', 'flex_align_items' => 'center', 'padding' => self::pad( 12 ), 'flex_gap' => self::gap( 14 ) ) + $card, array( self::c( array( 'width' => self::pc( 36 ), 'width_mobile' => self::pc( 36 ) ), array( self::w( 'image', array( 'r' => array( 'unit' => 'px', 'size' => 10 ) ) + $image ) ) ), self::c( array( 'width' => self::pc( 64 ), 'width_mobile' => self::pc( 64 ), 'flex_gap' => self::gap( 7 ) ), array( self::w( 'title', $head ), self::w( 'price', $price ), self::w( 'cart', array( 'form' => 'button' ) ) ) ) ), false ) );
			case 'single-classic':
				$buy = array( self::w( 'title' ), self::w( 'rating' ), self::w( 'price' ), self::w( 'desc' ), self::w( 'countdown' ), self::w( 'stock' ), self::w( 'cartplus', array( 'stock' => '' ) ), self::w( 'info' ) );
				return array( self::row( array( self::col( 50, array( self::w( 'gallery' ) ) ), self::col( 50, $buy ) ), 44, false, $page ), self::c( array( 'flex_gap' => self::gap( 36 ), 'padding' => self::pad( 0, 16, 40 ) ), array( self::w( 'fbt' ), self::w( 'tabs' ) ), false ), self::c( array( 'flex_gap' => self::gap( 40 ), 'padding' => self::pad( 0, 16, 60 ) ), array( self::w( 'upsell', array( 'cols' => 4, 'head' => __( 'You may also like', 'wbw-woocommerce-widgets' ) ) ), self::w( 'related', array( 'layout' => 'carousel', 'count' => 8, 'head' => __( 'Similar products', 'wbw-woocommerce-widgets' ) ) ) ), false ) );
			case 'single-grid':
				$buy = array( self::w( 'badge' ), self::w( 'title' ), self::w( 'price', array( 'save' => 'amount' ) ), self::w( 'desc' ), self::w( 'cartplus', array( 'look' => 'wide', 'stock' => '' ) ), self::w( 'stock' ), self::w( 'tabs', array( 'look' => 'acc' ) ), self::w( 'info' ) );
				return array( self::row( array( self::col( 58, array( self::w( 'gallery', array( 'look' => 'grid', 'ratio' => '4/5', 'badges' => array() ) ) ) ), self::col( 42, $buy ) ), 44, false, $page ), self::c( array( 'flex_gap' => self::gap( 40 ), 'padding' => self::pad( 0, 16, 60 ) ), array( self::w( 'fbt' ), self::w( 'related', array( 'head' => __( 'You may also like', 'wbw-woocommerce-widgets' ) ) ) ), false ) );
			case 'shop-side':
				return array( self::row( array( self::col( 25, array( self::w( 'filter' ) ) ), self::col( 75, array( self::w( 'grid', array( 'cols' => 3, 'cols_tablet' => 2, 'total' => 'yes', 'sort' => 'yes', 'design' => 'line', 'eager' => 'yes' ) ) ) ) ), 36, false, $page ) );
			case 'shop-top':
				return array( self::c( array( 'flex_gap' => self::gap( 24 ) ) + $page, array( self::w( 'filter', array( 'look' => 'h', 'groups' => array( array( '_id' => self::id(), 'k' => 'cat', 'look' => 'select', 'max' => 8 ), array( '_id' => self::id(), 'k' => 'price' ), array( '_id' => self::id(), 'k' => 'state' ) ) ) ), self::w( 'grid', array( 'cols' => 4, 'total' => 'yes', 'sort' => 'yes', 'pager' => 'more', 'eager' => 'yes' ) ) ), false ) );
			case 'home':
				$shop = get_permalink( wc_get_page_id( 'shop' ) );
				return array(
					self::c( array( 'flex_gap' => self::gap( 28 ), 'padding' => self::pad( 32, 16, 20 ) ), array( self::w( 'search', array( 'cats' => 'yes' ) ), self::w( 'slider', array( 'source' => 'recent', 'count' => 3 ) ) ), false ),
					self::c( array( 'flex_gap' => self::gap( 20 ), 'padding' => self::pad( 30, 16 ) ), array( self::heading( __( 'Shop by category', 'wbw-woocommerce-widgets' ) ), self::w( 'catcar' ) ), false ),
					self::c( array( 'flex_gap' => self::gap( 20 ), 'padding' => self::pad( 30, 16 ) ), array( self::heading( __( 'On sale now', 'wbw-woocommerce-widgets' ) ), self::w( 'sale', array( 'layout' => 'carousel', 'design' => 'line' ) ) ), false ),
					self::c( array( 'flex_gap' => self::gap( 20 ), 'padding' => self::pad( 30, 16, 60 ) ), array( self::heading( __( 'Most loved', 'wbw-woocommerce-widgets' ) ), self::w( 'best', array( 'design' => 'line', 'count' => 4 ) ), self::link( __( 'See all products', 'wbw-woocommerce-widgets' ), $shop ? $shop : home_url( '/' ) ) ), false ),
				);
		}
		return array();
	}

	/** Makes a template, or a page as a draft. Returns its number or 0. */
	public static function create( $key ) {
		$all = self::all();
		if ( ! isset( $all[ $key ] ) ) {
			return 0;
		}
		list( $kind, $name ) = $all[ $key ];
		$docs = \Elementor\Plugin::$instance->documents;
		if ( 'page' === $kind ) {
			$doc = $docs->create( 'wp-page', array( 'post_title' => $name, 'post_status' => 'draft', 'post_type' => 'page' ) );
		} else {
			$type = 'card' === $kind && $docs->get_document_type( 'container', false ) ? 'container' : 'page';
			$doc  = $docs->create( $type, array( 'post_title' => $name, 'post_status' => 'publish' ) );
		}
		if ( is_wp_error( $doc ) || ! $doc ) {
			return 0;
		}
		$id = $doc->get_main_id();
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		$doc->save( array( 'elements' => self::elements( $key ), 'settings' => 'page' === $kind ? array( 'template' => 'elementor_header_footer' ) : array( 'post_status' => 'publish' ) ) );
		if ( 'page' === $kind ) {
			update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
		}
		return $id;
	}
}
