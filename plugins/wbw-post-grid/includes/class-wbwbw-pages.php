<?php
/**
 * Post pages that are designed in Elementor's free version.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

class WBWBW_Pages {

	public static $tpl = 0;

	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'choose' ), 99 );
	}

	/** The template for a post: the first rule for one of its categories, else the first rule for all posts of its type. A rule with categories also fits posts in their subcategories. */
	public static function find( $p ) {
		$cats = null;
		$rest = 0;
		foreach ( WBWBW_Options::get( 'pages' ) as $r ) {
			if ( $r['type'] !== $p->post_type || 'publish' !== get_post_status( $r['tpl'] ) || 'elementor_library' !== get_post_type( $r['tpl'] ) ) {
				continue;
			}
			if ( ! $r['cats'] ) {
				$rest = $rest ? $rest : $r['tpl'];
				continue;
			}
			if ( null === $cats ) {
				$cats = wp_get_post_categories( $p->ID );
				foreach ( $cats as $c ) {
					$cats = array_merge( $cats, get_ancestors( $c, 'category', 'taxonomy' ) );
				}
			}
			if ( array_intersect( $cats, $r['cats'] ) ) {
				return $r['tpl'];
			}
		}
		return $rest;
	}

	public static function choose( $file ) {
		if ( ! is_singular( array_keys( WBWBW_Data::page_types() ) ) || is_embed() || \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			return $file;
		}
		self::$tpl = (int) apply_filters( 'wbwbw_post_template', self::find( get_queried_object() ), get_queried_object_id() );
		if ( ! self::$tpl ) {
			return $file;
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'styles' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body' ) );
		return WBWBW_DIR . 'templates/post.php';
	}

	public static function styles() {
		\Elementor\Plugin::$instance->frontend->enqueue_styles();
		$css = \Elementor\Core\Files\CSS\Post::create( self::$tpl );
		$css->enqueue();
	}

	public static function body( $c ) {
		return array_merge( $c, array( 'wbwbw-post-page', 'elementor-page', 'elementor-page-' . self::$tpl ) );
	}

	/** The content between header and footer. */
	public static function html() {
		$html = '';
		while ( have_posts() ) {
			the_post();
			$in    = post_password_required() ? '<div class="wbwbw-locked">' . get_the_password_form() . '</div>' : WBWBW_Card::template( self::$tpl, false );
			$html .= '<article id="post-' . (int) get_the_ID() . '" class="' . esc_attr( implode( ' ', get_post_class( 'wbwbw-page' ) ) ) . '">' . $in . '</article>';
		}
		return $html;
	}
}
