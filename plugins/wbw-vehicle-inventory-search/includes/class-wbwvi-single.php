<?php
/**
 * The page of one public entry: pictures, details and what the plugin adds.
 *
 * @package WBWVI
 */

defined( 'ABSPATH' ) || exit;

class WBWVI_Single {

	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'content' ), 20 );
		add_filter( 'post_thumbnail_html', array( __CLASS__, 'theme_picture' ), 10, 2 );
		add_filter( 'single_template_hierarchy', array( __CLASS__, 'template' ) );
	}

	private static function types() {
		return array_keys(
			array_filter(
				WBWVI_Plugin::types(),
				static function ( $t ) {
					return ! empty( $t['public'] );
				}
			)
		);
	}

	private static function is_page( $id ) {
		return is_singular( self::types() ) && (int) get_queried_object_id() === (int) $id;
	}

	public static function content( $content ) {
		$id = get_the_ID();
		if ( ! self::is_page( $id ) || ! is_main_query() || post_password_required( $id ) || doing_filter( 'get_the_excerpt' ) ) {
			return $content;
		}
		return WBWVI_Plugin::single( $id, $content );
	}

	/** The pictures are in the content, so the theme does not repeat the main one above it. */
	public static function theme_picture( $html, $id ) {
		return self::is_page( $id ) ? '' : $html;
	}

	/** Entries look like pages, not like blog posts with a date and an author. */
	public static function template( $templates ) {
		if ( is_singular( self::types() ) ) {
			$at = array_search( 'single.php', $templates, true );
			array_splice( $templates, false === $at ? count( $templates ) : $at, 0, 'page.php' );
		}
		return $templates;
	}

	public static function back_link( $page, $label ) {
		return $page && 'publish' === get_post_status( $page ) ? '<p class="wbwvi-back"><a href="' . esc_url( get_permalink( $page ) ) . '"><span aria-hidden="true">← </span>' . esc_html( $label ) . '</a></p>' : '';
	}

	public static function gallery( $id ) {
		$images = WBWVI_Records::pictures( $id );
		if ( ! $images ) {
			return '';
		}
		$name = WBWVI_Kit::name( $id );
		$alt  = static function ( $image ) use ( $name ) {
			$text = trim( (string) get_post_meta( $image, '_wp_attachment_image_alt', true ) );
			return '' !== $text ? $text : $name;
		};
		$out  = '<div class="wbwvi-gallery"><div class="wbwvi-main">' . wp_get_attachment_image( $images[0], 'large', false, array( 'alt' => $alt( $images[0] ), 'loading' => 'eager' ) ) . '</div>';
		if ( count( $images ) > 1 ) {
			$out .= '<ul class="wbwvi-thumbs" role="list">';
			foreach ( $images as $i => $image ) {
				/* translators: 1: number of the picture, 2: number of pictures */
				$label = sprintf( __( 'Show picture %1$d of %2$d', 'wbw-vehicle-inventory-search' ), $i + 1, count( $images ) );
				$large = wp_get_attachment_image_src( $image, 'large' );
				$out  .= '<li><a href="' . esc_url( $large ? $large[0] : wp_get_attachment_url( $image ) ) . '" aria-label="' . esc_attr( $label ) . '" data-alt="' . esc_attr( $alt( $image ) ) . '"' . ( $i ? '' : ' aria-current="true"' ) . '>' . wp_get_attachment_image( $image, 'thumbnail', false, array( 'alt' => '' ) ) . '</a></li>';
			}
			$out .= '</ul>';
		}
		return $out . '</div>';
	}

	/** One table: label => text. */
	public static function specs( $rows, $title, $level = 2 ) {
		$out = '';
		foreach ( $rows as $label => $text ) {
			$out .= '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . nl2br( esc_html( $text ) ) . '</td></tr>';
		}
		$dom = wp_unique_id( 'wbwvi-t' );
		return $out ? '<section class="wbwvi-specs"><h' . (int) $level . ' id="' . $dom . '">' . esc_html( $title ) . '</h' . (int) $level . '><table aria-labelledby="' . $dom . '"><tbody>' . $out . '</tbody></table></section>' : '';
	}

	/** The picture part of a card. */
	public static function card_picture( $id, $badge = '' ) {
		$p = WBWVI_Records::pictures( $id );
		return '<div class="wbwvi-pic">' . ( $p ? wp_get_attachment_image( $p[0], 'medium_large', false, array( 'alt' => '', 'sizes' => '(max-width: 600px) 100vw, 400px' ) ) : WBWVI_Kit::car() ) . $badge . '</div>';
	}
}
