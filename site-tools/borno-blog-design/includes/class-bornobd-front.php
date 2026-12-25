<?php
/**
 * Styles, posts per page, reading time and table of contents.
 *
 * @package Borno_Blog_Design
 */

defined( 'ABSPATH' ) || exit;

class BornoBD_Front {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'full_rows' ) );
		// After do_blocks (9), before wpautop and before other plugins add their own headings to the post.
		add_filter( 'the_content', array( __CLASS__, 'content' ), 9 );
	}

	/** The blog page and the post archives, not WooCommerce archives. */
	private static function is_list( $q = null ) {
		$q = $q ? $q : $GLOBALS['wp_query'];
		return $q->is_home() || $q->is_category() || $q->is_tag() || $q->is_author() || $q->is_date();
	}

	public static function assets() {
		if ( ! self::is_list() && ! is_singular( 'post' ) ) {
			return;
		}
		wp_enqueue_style( 'bornobd', BORNOBD_URL . 'assets/blog.css', array(), BORNOBD_VERSION );
		if ( is_singular( 'post' ) ) {
			wp_enqueue_script( 'bornobd', BORNOBD_URL . 'assets/top.js', array(), BORNOBD_VERSION, true );
		}
	}

	/** 12 posts per page fills whole rows with 4, 3 and 2 columns. */
	public static function full_rows( $q ) {
		if ( ! is_admin() && $q->is_main_query() && ! $q->is_feed() && self::is_list( $q ) ) {
			$q->set( 'posts_per_page', 12 );
		}
	}

	public static function digits( $n ) {
		return strtr( (string) $n, array_combine( range( 0, 9 ), array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' ) ) );
	}

	public static function content( $html ) {
		if ( is_admin() || is_feed() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ) {
			return $html;
		}
		$words = preg_match_all( '/[\p{L}\p{M}\p{N}]+/u', wp_strip_all_tags( $html ) );
		$badge = '<div class="bornobd-rt">⏱ ' . self::digits( max( 1, (int) ceil( $words / 200 ) ) ) . ' মিনিটে পড়ুন</div>';

		$items = array();
		$out   = preg_replace_callback(
			'/<h([23])([^>]*)>(.*?)<\/h\1>/isu',
			static function ( $m ) use ( &$items ) {
				$text = trim( wp_strip_all_tags( $m[3] ) );
				if ( '' === $text ) {
					return $m[0];
				}
				$attr = $m[2];
				if ( preg_match( '/\sid=["\']([^"\']+)["\']/i', $attr, $found ) ) {
					$id = $found[1];
				} else {
					$id    = 'section-' . ( count( $items ) + 1 );
					$attr .= ' id="' . $id . '"';
				}
				$items[] = '<li class="bornobd-l' . $m[1] . '"><a href="#' . esc_attr( $id ) . '">' . esc_html( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ) . '</a></li>';
				return '<h' . $m[1] . $attr . '>' . $m[3] . '</h' . $m[1] . '>';
			},
			$html
		);
		if ( null === $out || count( $items ) < 3 ) {
			return $badge . ( null === $out ? $html : $out );
		}
		$toc = '<nav class="bornobd-toc" aria-label="সূচিপত্র"><details open><summary>সূচিপত্র</summary><ul>' . implode( '', $items ) . '</ul></details></nav>';
		$pos = preg_match( '/<h[23][\s>]/i', $out, $m, PREG_OFFSET_CAPTURE ) ? $m[0][1] : 0;
		return $badge . substr( $out, 0, $pos ) . $toc . substr( $out, $pos );
	}
}
