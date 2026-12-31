<?php
/**
 * Property URL structure and sitemaps.
 *
 * Structures: base   → /property/flat-in-gulshan/
 *             location → /property/dhaka/gulshan/flat-in-gulshan/
 *             purpose  → /property/for-sale/flat-in-gulshan/
 *             type     → /property/apartment/flat-in-gulshan/
 * Old addresses keep working: they are sent to the new one with a permanent redirect.
 *
 * @package WBWSEO
 */

defined( 'ABSPATH' ) || exit;

class WBWSEO_Urls {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'rules' ), 20 );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 99 );
		add_filter( 'post_type_link', array( __CLASS__, 'link' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'redirect' ), 1 );
		add_action( 'update_option_' . WBWSEO_Core::OPTION, array( __CLASS__, 'schedule_flush' ) );
		add_action( 'update_option_wbwpm_settings', array( __CLASS__, 'schedule_flush' ) );

		// WordPress sitemaps (used when no other SEO plugin is active).
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'core_posts_args' ), 10, 2 );
		add_filter( 'wp_sitemaps_taxonomies', array( __CLASS__, 'core_taxonomies' ) );
		add_filter( 'wp_sitemaps_taxonomies_query_args', array( __CLASS__, 'core_terms_args' ), 10, 2 );
		// Other SEO plugins' sitemaps.
		add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', array( __CLASS__, 'merge_ids' ) );
		add_filter( 'rank_math/sitemap/exclude_posts', array( __CLASS__, 'rank_math_ids' ) );
		add_filter( 'aioseo_sitemap_exclude_posts', array( __CLASS__, 'aioseo_ids' ), 10, 2 );
		add_filter( 'seopress_sitemaps_single_query', array( __CLASS__, 'seopress_args' ), 10, 2 );
	}

	public static function structure() {
		$s = WBWSEO_Core::opt( 'url_structure' );
		return in_array( $s, array( 'base', 'location', 'purpose', 'type' ), true ) ? $s : 'base';
	}

	private static function base() {
		$slug = function_exists( 'wbw_pm_options' ) ? ( wbw_pm_options()['slug'] ?? 'property' ) : 'property';
		return sanitize_title( $slug ? $slug : 'property' );
	}

	public static function rules() {
		if ( 'base' === self::structure() ) {
			return;
		}
		$b = preg_quote( self::base(), '#' );
		// Any number of term folders, then the property slug.
		add_rewrite_rule( '^' . $b . '/(.+)/(?!(?:feed|rdf|rss|rss2|atom|embed|trackback|amp|page|comment-page-\\d+)/?$)([^/]+)/?$', 'index.php?post_type=wbw_property&name=$matches[2]&wbw_property=$matches[2]', 'top' );
	}

	public static function schedule_flush() {
		update_option( 'wbwseo_flush', 1, false );
	}

	public static function maybe_flush() {
		if ( get_option( 'wbwseo_flush' ) ) {
			delete_option( 'wbwseo_flush' );
			flush_rewrite_rules( false );
		}
	}

	/** Folder part for a property ("dhaka/gulshan", "for-sale", "apartment") or ''. */
	public static function folder( $post ) {
		$s = self::structure();
		if ( 'base' === $s ) {
			return '';
		}
		$tax   = 'wbw_property_' . $s;
		$terms = get_the_terms( $post, $tax );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		if ( 'location' === $s ) {
			usort(
				$terms,
				static function ( $a, $b ) {
					return count( get_ancestors( $b->term_id, 'wbw_property_location' ) ) - count( get_ancestors( $a->term_id, 'wbw_property_location' ) );
				}
			);
			$parts = array();
			foreach ( array_reverse( get_ancestors( $terms[0]->term_id, 'wbw_property_location' ) ) as $anc ) {
				$t = get_term( $anc );
				if ( $t && ! is_wp_error( $t ) ) {
					$parts[] = $t->slug;
				}
			}
			$parts[] = $terms[0]->slug;
			return implode( '/', $parts );
		}
		return $terms[0]->slug;
	}

	public static function link( $url, $post ) {
		if ( 'wbw_property' !== $post->post_type || 'base' === self::structure() || ! get_option( 'permalink_structure' ) || in_array( $post->post_status, array( 'draft', 'pending', 'auto-draft', 'future' ), true ) ) {
			return $url;
		}
		$folder = self::folder( $post );
		if ( '' === $folder ) {
			return $url;
		}
		return user_trailingslashit( home_url( self::base() . '/' . $folder . '/' . $post->post_name ) );
	}

	/** Send old or wrong addresses to the current one. */
	public static function redirect() {
		if ( ! is_singular( 'wbw_property' ) || is_preview() || 'base' === self::structure() || ! get_option( 'permalink_structure' ) ) {
			return;
		}
		$want = wp_parse_url( get_permalink( get_queried_object_id() ), PHP_URL_PATH );
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		if ( $want && $uri && untrailingslashit( rawurldecode( $uri ) ) !== untrailingslashit( rawurldecode( $want ) ) ) {
			$q = isset( $_SERVER['QUERY_STRING'] ) && '' !== $_SERVER['QUERY_STRING'] ? '?' . sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) ) : '';
			wp_safe_redirect( get_permalink( get_queried_object_id() ) . $q, 301, 'WBW Real Estate SEO' );
			exit;
		}
	}

	/* ------------------------------------------------------------ sitemaps */

	public static function core_posts_args( $args, $post_type ) {
		if ( 'wbw_property' === $post_type ) {
			$ids = WBWSEO_Core::noindex_ids();
			if ( $ids ) {
				$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), $ids );
			}
		}
		if ( in_array( $post_type, array( 'wbw_property', 'wbw_agent', 'wbw_agency' ), true ) ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'OR',
				array( 'key' => WBWSEO_Core::META, 'compare' => 'NOT EXISTS' ),
				array( 'key' => WBWSEO_Core::META, 'value' => '"noindex";i:1', 'compare' => 'NOT LIKE' ),
			);
		}
		return $args;
	}

	public static function core_taxonomies( $taxes ) {
		// Status and amenity pages are thin; keep them out.
		unset( $taxes['wbw_property_status'], $taxes['wbw_property_amenity'] );
		return $taxes;
	}

	public static function core_terms_args( $args, $tax ) {
		if ( 0 === strpos( $tax, 'wbw_property_' ) ) {
			$args['hide_empty'] = true;
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'OR',
				array( 'key' => WBWSEO_Core::META, 'compare' => 'NOT EXISTS' ),
				array( 'key' => WBWSEO_Core::META, 'value' => '"noindex";i:1', 'compare' => 'NOT LIKE' ),
			);
		}
		return $args;
	}

	private static function all_noindex() {
		global $wpdb;
		$extra = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s", WBWSEO_Core::META, '%"noindex";i:1%' ) ); // phpcs:ignore WordPress.DB
		return array_values( array_unique( array_merge( WBWSEO_Core::noindex_ids(), array_map( 'intval', (array) $extra ) ) ) );
	}

	public static function merge_ids( $ids ) {
		return array_values( array_unique( array_merge( array_map( 'intval', (array) $ids ), self::all_noindex() ) ) );
	}

	public static function rank_math_ids( $ids ) {
		return self::merge_ids( $ids );
	}

	public static function aioseo_ids( $ids, $type = 'posts' ) {
		return 'posts' === $type ? self::merge_ids( $ids ) : $ids;
	}

	public static function seopress_args( $args, $cpt = '' ) {
		if ( in_array( $cpt, array( 'wbw_property', 'wbw_agent', 'wbw_agency' ), true ) ) {
			$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), self::all_noindex() );
		}
		return $args;
	}
}
