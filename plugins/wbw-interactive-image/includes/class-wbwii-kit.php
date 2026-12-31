<?php
/**
 * Building blocks of the ready-made designs. They become normal Elementor templates that can be changed.
 *
 * @package WBWInteractiveImage
 */

defined( 'ABSPATH' ) || exit;

abstract class WBWII_Kit {

	protected static function id() {
		return substr( md5( wp_generate_uuid4() ), 0, 7 );
	}

	protected static function w( $key, $set = array() ) {
		return array( 'id' => self::id(), 'elType' => 'widget', 'widgetType' => 0 === strpos( $key, '-' ) ? substr( $key, 1 ) : 'wbwii_' . $key, 'settings' => $set, 'elements' => array() );
	}

	protected static function gap( $n ) {
		return array( 'unit' => 'px', 'size' => $n, 'column' => (string) $n, 'row' => (string) $n, 'isLinked' => true );
	}

	protected static function pad( $t, $r = null, $b = null, $l = null ) {
		return array( 'unit' => 'px', 'top' => (string) $t, 'right' => (string) ( $r ?? $t ), 'bottom' => (string) ( $b ?? $t ), 'left' => (string) ( $l ?? $r ?? $t ), 'isLinked' => false );
	}

	protected static function pc( $n ) {
		return array( 'unit' => '%', 'size' => $n );
	}

	/** A container. $inner: it is inside another one. */
	protected static function c( $set, $in, $inner = true ) {
		return array( 'id' => self::id(), 'elType' => 'container', 'isInner' => $inner, 'settings' => $set + ( $inner ? array( 'content_width' => 'full', 'padding' => self::pad( 0 ) ) : array() ), 'elements' => $in );
	}

	protected static function row( $cols, $gap = 40, $inner = false, $extra = array() ) {
		return self::c( $extra + array( 'flex_direction' => 'row', 'flex_direction_mobile' => 'column', 'flex_gap' => self::gap( $gap ), 'flex_align_items' => 'flex-start' ), $cols, $inner );
	}

	protected static function col( $width, $in, $extra = array() ) {
		return self::c( $extra + array( 'width' => self::pc( $width ), 'width_mobile' => self::pc( 100 ), 'flex_gap' => self::gap( 16 ) ), $in );
	}

	protected static function heading( $text, $tag = 'h2' ) {
		return self::w( '-heading', array( 'title' => $text, 'header_size' => $tag ) );
	}

	/** Makes a template, or a page as a draft. Returns its number or 0. */
	public static function create( $key ) {
		$all = static::all();
		if ( ! isset( $all[ $key ] ) ) {
			return 0;
		}
		list( $kind, $name ) = $all[ $key ];
		$docs = \Elementor\Plugin::$instance->documents;
		if ( 'page' === $kind ) {
			$doc = $docs->create( 'wp-page', array( 'post_title' => $name, 'post_status' => 'draft', 'post_type' => 'page' ) );
		} else {
			$type = 'page' !== $kind && $docs->get_document_type( 'container', false ) ? 'container' : 'page';
			$doc  = $docs->create( $type, array( 'post_title' => $name, 'post_status' => 'publish' ) );
		}
		if ( is_wp_error( $doc ) || ! $doc ) {
			return 0;
		}
		$id = $doc->get_main_id();
		update_post_meta( $id, '_elementor_edit_mode', 'builder' );
		$doc->save( array( 'elements' => static::elements( $key ), 'settings' => 'page' === $kind ? array( 'template' => 'elementor_header_footer' ) : array( 'post_status' => 'publish' ) ) );
		if ( 'page' === $kind ) {
			update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
		}
		return $id;
	}
}
