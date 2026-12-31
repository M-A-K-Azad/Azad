<?php
/**
 * Ready-made cards and pages. They become normal Elementor templates that can be changed.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

class WBWBW_Designs {

	/** Key => kind (card, single, page), name. */
	public static function all() {
		return array(
			'card-classic' => array( 'card', __( 'Classic card', 'wbw-post-grid' ) ),
			'card-photo'   => array( 'card', __( 'Text on the picture', 'wbw-post-grid' ) ),
			'card-side'    => array( 'card', __( 'Picture beside the text', 'wbw-post-grid' ) ),
			'post-classic' => array( 'single', __( 'Article with picture on top', 'wbw-post-grid' ) ),
			'post-side'    => array( 'single', __( 'Article with side column', 'wbw-post-grid' ) ),
			'blog-bar'     => array( 'page', __( 'Blog with category buttons', 'wbw-post-grid' ) ),
			'blog-side'    => array( 'page', __( 'Blog with filter at the side', 'wbw-post-grid' ) ),
			'magazine'     => array( 'page', __( 'Home page of a magazine', 'wbw-post-grid' ) ),
		);
	}

	private static function id() {
		return substr( md5( wp_generate_uuid4() ), 0, 7 );
	}

	private static function w( $key, $set = array() ) {
		return array( 'id' => self::id(), 'elType' => 'widget', 'widgetType' => 0 === strpos( $key, '-' ) ? substr( $key, 1 ) : 'wbwbw_' . $key, 'settings' => $set, 'elements' => array() );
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

	/** Elements of a design. */
	public static function elements( $key ) {
		$px    = static function ( $n ) {
			return array( 'unit' => 'px', 'size' => $n );
		};
		$card  = array( 'content_width' => 'full', 'flex_direction' => 'column', 'flex_gap' => self::gap( 10 ), 'border_border' => 'solid', 'border_width' => self::pad( 1 ), 'border_color' => '#dfe3e8', 'border_radius' => self::pad( 14 ), 'background_background' => 'classic', 'background_color' => '#ffffff', 'overflow' => 'hidden', 'min_height' => self::pc( 100 ) );
		$head  = array( 'tag' => 'h3', 'link' => 'yes', 't_typography' => 'custom', 't_font_size' => $px( 21 ), 't_font_weight' => '700', 't_line_height' => array( 'unit' => 'em', 'size' => 1.3 ) );
		$image = array( 'file' => 'medium_large', 'link' => 'yes', 'hover' => 'zoom', 'ratio' => '3/2', 'none' => 'first' );
		$page  = array( 'content_width' => 'boxed', 'padding' => self::pad( 40, 16, 40 ) );
		$slim  = array( 'content_width' => 'boxed', 'boxed_width' => $px( 760 ), 'flex_gap' => self::gap( 22 ) );
		$wide  = static function ( $in, $top = 30, $bottom = 30 ) {
			return self::c( array( 'flex_gap' => self::gap( 22 ), 'padding' => self::pad( $top, 16, $bottom ) ), $in, false );
		};
		switch ( $key ) {
			case 'card-classic':
				return array( self::c( array( 'padding' => self::pad( 0 ) ) + $card, array( self::w( 'image', array( 'cat' => 'yes' ) + $image ), self::c( array( 'padding' => self::pad( 6, 20, 20 ), 'flex_gap' => self::gap( 10 ), 'flex_grow' => 1 ), array( self::w( 'title', $head ), self::w( 'excerpt', array( 'words' => 18 ) ), self::w( 'meta', array( 'which' => array( 'date', 'time' ) ) ), self::w( 'more', array( 'look' => 'link' ) ) ) ) ), false ) );
			case 'card-photo':
				// The text overlaps the lower part of the picture.
				return array( self::c( array( 'padding' => self::pad( 0 ), 'flex_gap' => self::gap( 0 ), 'border_border' => 'none', 'background_color' => '#1b1f27' ) + $card, array( self::w( 'image', array( 'ratio' => '4/3' ) + $image ), self::c( array( 'padding' => self::pad( 18, 22, 24 ), 'flex_gap' => self::gap( 10 ), 'margin' => self::pad( -64, 0, 0 ), 'z_index' => 2, 'background_background' => 'gradient', 'background_color' => 'rgba(27,31,39,0)', 'background_color_b' => '#1b1f27', 'background_color_stop' => self::pc( 0 ), 'background_color_b_stop' => $px( 70 ) ), array( self::w( 'cats', array( 'max' => 1 ) ), self::w( 'title', array( 'c' => '#ffffff' ) + $head ), self::w( 'meta', array( 'which' => array( 'date', 'author' ), 'icons' => '', 'c' => '#d5d9e0', 'cl' => '#ffffff' ) ) ) ) ), false ) );
			case 'card-side':
				return array( self::c( array( 'flex_direction' => 'row', 'flex_direction_mobile' => 'row', 'flex_wrap' => 'nowrap', 'flex_align_items' => 'center', 'padding' => self::pad( 12 ), 'flex_gap' => self::gap( 16 ) ) + $card, array( self::c( array( 'width' => self::pc( 38 ), 'width_mobile' => self::pc( 38 ) ), array( self::w( 'image', array( 'ratio' => '1/1', 'r' => $px( 10 ) ) + $image ) ) ), self::c( array( 'width' => self::pc( 62 ), 'width_mobile' => self::pc( 62 ), 'flex_gap' => self::gap( 7 ) ), array( self::w( 'cats', array( 'look' => 'plain', 'max' => 1 ) ), self::w( 'title', array( 't_font_size' => $px( 18 ) ) + $head ), self::w( 'date' ) ) ) ), false ) );
			case 'post-classic':
				return array(
					self::c( array( 'padding' => self::pad( 48, 16, 24 ), 'flex_align_items' => 'center' ) + $slim, array( self::w( 'cats', array( 'align' => 'center' ) ), self::w( 'title', array( 'align' => 'center' ) ), self::w( 'meta', array( 'align' => 'center' ) ) ), false ),
					self::c( array( 'content_width' => 'boxed', 'padding' => self::pad( 0, 16 ) ), array( self::w( 'image', array( 'ratio' => '16/9', 'r' => $px( 16 ), 'eager' => 'yes', 'caption' => 'yes', 'file' => 'full' ) ) ), false ),
					self::c( array( 'padding' => self::pad( 30, 16, 30 ) ) + $slim, array( self::w( 'content' ), self::w( 'cats', array( 'tax' => 'post_tag', 'before' => __( 'Tags:', 'wbw-post-grid' ) ) ), self::w( 'authorbox' ), self::w( 'nav' ) ), false ),
					$wide( array( self::w( 'related' ) ), 10, 30 ),
					self::c( array( 'padding' => self::pad( 10, 16, 60 ) ) + $slim, array( self::w( 'comments' ) ), false ),
				);
			case 'post-side':
				$text = array( self::w( 'cats' ), self::w( 'title' ), self::w( 'meta' ), self::w( 'image', array( 'ratio' => '3/2', 'r' => $px( 12 ), 'eager' => 'yes' ) ), self::w( 'content' ), self::w( 'authorbox' ), self::w( 'nav' ), self::w( 'comments' ) );
				$side = array( 'layout' => 'list', 'cols' => 1, 'pager' => '', 'listen' => '', 'gap' => $px( 16 ), 'pic_w' => $px( 92 ), 'ratio' => '1/1', 'pic_size' => 'thumbnail', 'title_tag' => 'h4', 'name_t_typography' => 'custom', 'name_t_font_size' => $px( 16 ), 'headline_t_typography' => 'custom', 'headline_t_font_size' => $px( 20 ), 'parts' => array( array( '_id' => self::id(), 'p' => 'title' ), array( '_id' => self::id(), 'p' => 'meta', 'meta' => array( 'date' ) ) ) );
				return array( self::row( array( self::col( 68, $text, array( 'flex_gap' => self::gap( 22 ) ) ), self::col( 32, array( self::w( 'list', array( 'head' => __( 'New', 'wbw-post-grid' ), 'count' => 4 ) + $side ), self::w( 'list', array( 'head' => __( 'Most discussed', 'wbw-post-grid' ), 'source' => 'popular', 'count' => 4, 'unique' => 'yes' ) + $side ) ), array( 'flex_gap' => self::gap( 40 ) ) ) ), 48, false, $page ) );
			case 'blog-bar':
				return array( self::c( array( 'flex_gap' => self::gap( 26 ) ) + $page, array( self::heading( __( 'Blog', 'wbw-post-grid' ), 'h1' ), self::w( 'fcat' ), self::w( 'cards', array( 'eager' => 'yes' ) ) ), false ) );
			case 'blog-side':
				return array( self::row( array( self::col( 27, array( self::w( 'filter' ) ) ), self::col( 73, array( self::w( 'grid', array( 'cols' => 2, 'count' => 8, 'design' => 'line', 'total' => 'yes', 'sort' => 'yes', 'eager' => 'yes' ) ) ) ) ), 40, false, $page ) );
			case 'magazine':
				return array(
					$wide( array( self::w( 'magazine', array( 'mag' => 'tiles', 'count' => 5, 'listen' => '', 'sticky' => 'first', 'eager' => 'yes' ) ) ), 32, 20 ),
					$wide( array( self::w( 'magazine', array( 'head' => __( 'New', 'wbw-post-grid' ), 'mag' => 'side', 'count' => 5, 'listen' => '', 'unique' => 'yes' ) ) ) ),
					$wide( array( self::w( 'carousel', array( 'head' => __( 'Most discussed', 'wbw-post-grid' ), 'source' => 'popular', 'arrows_at' => 'top' ) ) ) ),
					$wide( array( self::w( 'grid', array( 'head' => __( 'More posts', 'wbw-post-grid' ), 'design' => 'news', 'listen' => '', 'pager' => 'more', 'unique' => 'yes', 'count' => 6 ) ) ), 30, 60 ),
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
