<?php
/**
 * One post card: from the parts chosen in the widget, or from a template designed in Elementor.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

class WBWBW_Card {

	/** Templates that are being printed, so that one can never contain itself. */
	private static $open = array();

	public static function parts() {
		return array(
			'title'  => __( 'Title', 'wbw-post-grid' ),
			'text'   => __( 'Excerpt', 'wbw-post-grid' ),
			'meta'   => __( 'Meta line (date, author …)', 'wbw-post-grid' ),
			'terms'  => __( 'Categories, tags or other group', 'wbw-post-grid' ),
			'author' => __( 'Author with picture', 'wbw-post-grid' ),
			'more'   => __( 'Read more', 'wbw-post-grid' ),
			'field'  => __( 'Custom field', 'wbw-post-grid' ),
			'line'   => __( 'Line', 'wbw-post-grid' ),
		);
	}

	/** Content of a saved Elementor template for the current post. */
	public static function template( $id, $css = true ) {
		$id = absint( $id );
		if ( ! $id || isset( self::$open[ $id ] ) || 'elementor_library' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		self::$open[ $id ] = 1;
		$html = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $id, $css );
		unset( self::$open[ $id ] );
		return $html;
	}

	/** Is this the large card of a magazine? */
	private static function big( $s, $place ) {
		return 'magazine' === $s['layout'] && 'zig' !== $s['mag'] && 0 === $place;
	}

	/**
	 * @param WP_Post $p
	 * @param array   $s     Settings of the list.
	 * @param int     $place Number in the list, from 0.
	 */
	public static function html( $p, $s, $place = 0 ) {
		return WBWBW_Data::with(
			$p,
			static function ( $p ) use ( $s, $place ) {
				$big   = self::big( $s, $place );
				$class = 'wbwbw-card' . ( $big ? ' is-big' : '' );
				if ( 'template' === $s['card'] ) {
					return '<li class="' . $class . ' is-tpl" data-post="' . (int) $p->ID . '">' . self::template( $big && ! empty( $s['tpl_big'] ) ? $s['tpl_big'] : $s['tpl'], $big || ( $place < 2 ) ) . '</li>';
				}
				$design = $s['design'];
				if ( 'magazine' === $s['layout'] && ( 'tiles' === $s['mag'] || ( 'hero' === $s['mag'] && $big ) ) ) {
					$design = 'over';
				}
				$body  = '';
				$large = $big || 'zig' === $s['mag']; // There all posts have the same size.
				foreach ( is_array( $s['parts'] ) ? $s['parts'] : array() as $row ) {
					$only = $row['only'] ?? '';
					if ( 'magazine' === $s['layout'] && ( ( 'big' === $only && ! $large ) || ( 'small' === $only && $large ) ) ) {
						continue;
					}
					$body .= self::part( $p, $row, $s );
				}
				$link = 'yes' === $s['links'];
				$top  = 'yes' === $s['pic'] ? WBWBW_Parts::image( $p, array( 'size' => $big && ! empty( $s['pic_big'] ) ? $s['pic_big'] : $s['pic_size'], 'link' => $link, 'eager' => 'yes' === $s['eager'] && $place < 2, 'blank' => 'yes' === $s['blank'], 'none' => $s['pic_none'] ) ) : '';
				if ( $top ) {
					$cat  = 'yes' === $s['pic_cat'] ? WBWBW_Parts::terms( $p, '', $link, '', 1 ) : '';
					$top .= ( $cat ? '<div class="wbwbw-flag">' . $cat . '</div>' : '' ) . ( 'yes' === $s['pic_date'] ? WBWBW_Parts::tile( $p ) : '' );
					$top  = '<div class="wbwbw-top">' . $top . '</div>';
				} else {
					$class .= ' no-pic';
				}
				return '<li class="' . $class . ' d-' . esc_attr( $design ) . ( $link && 'yes' === $s['whole'] ? ' is-whole' : '' ) . '" data-post="' . (int) $p->ID . '">' . $top . ( $body ? '<div class="wbwbw-body">' . $body . '</div>' : '' ) . '</li>';
			}
		);
	}

	private static function part( $p, $row, $s ) {
		$link  = 'yes' === $s['links'];
		$blank = 'yes' === $s['blank'];
		switch ( $row['p'] ) {
			case 'title':
				return WBWBW_Parts::title( $p, $s['title_tag'], $link, (int) $s['title_max'], $blank );
			case 'text':
				return WBWBW_Parts::excerpt( $p, ! empty( $row['words'] ) ? (int) $row['words'] : 20 );
			case 'meta':
				return WBWBW_Parts::meta( $p, array( 'which' => $row['meta'] ?? array( 'date' ), 'icons' => 'yes' === ( $row['icons'] ?? '' ), 'links' => $link, 'date_as' => $s['date_as'], 'date_own' => $s['date_own'] ) );
			case 'terms':
				$t = WBWBW_Parts::terms( $p, $row['tax'] ?? '', $link, 'chips' === ( $row['look'] ?? '' ) ? ' ' : ', ' );
				return $t ? '<div class="wbwbw-terms is-' . sanitize_html_class( ! empty( $row['look'] ) ? $row['look'] : 'plain' ) . '">' . $t . '</div>' : '';
			case 'author':
				$a = WBWBW_Parts::author( $p, $link, 36 );
				return $a ? '<div class="wbwbw-by">' . $a . ( 'yes' === ( $row['by_date'] ?? 'yes' ) ? WBWBW_Parts::date( $p, $s['date_as'], $s['date_own'] ) : '' ) . '</div>' : '';
			case 'more':
				return $link ? WBWBW_Parts::more( $p, $row['label'] ?? '', ! empty( $row['btn'] ) ? $row['btn'] : 'link', true, $blank ) : '';
			case 'field':
				return WBWBW_Parts::field( $p, $row['key'] ?? '', $row['label'] ?? '', $row['as'] ?? 'text' );
			case 'line':
				return '<hr class="wbwbw-line">';
		}
		return '';
	}
}
