<?php
/**
 * The product catalogue: every product of WBW Keys with its page, summary and category.
 *
 * @package WBW_Site_Design
 */

defined( 'ABSPATH' ) || exit;

class WBWSD_Catalog {

	const CACHE  = 'wbwsd_catalog';
	/** Plugins without a niche of their own, and niches with only one plugin, are shown here. */
	const COMMON = 'website-tools';
	const PARENT = 'free-plugins';

	public static function init() {
		foreach ( array( 'save_post_page', 'deleted_post', 'add_option_wbwlm_products', 'update_option_wbwlm_products', 'upgrader_process_complete' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'flush' ), 10, 0 );
		}
		foreach ( array( 'added_post_meta', 'updated_post_meta' ) as $hook ) {
			add_action(
				$hook,
				static function ( $id, $post, $key ) {
					if ( '_thumbnail_id' === $key ) {
						WBWSD_Catalog::flush();
					}
				},
				10,
				3
			);
		}
	}

	public static function flush() {
		delete_transient( self::CACHE );
	}

	/** Products that are not in WBW Keys because they need no key. */
	private static function extras() {
		return array(
			'wbw-reading-time' => array(
				'slug'     => 'wbw-reading-time',
				'name'     => 'WBW Reading Time Plugin',
				'type'     => 'plugin',
				'url'      => home_url( '/' . self::PARENT . '/#wbw-reading-time' ),
				'page'     => 0,
				'date'     => 0,
				'summary'  => 'Shows the estimated reading time at the top of your blog posts. No ads, no tracking, and no key needed.',
				'zip'      => content_url( '/uploads/2026/12/wbw-reading-time.zip' ),
				'image'    => WBWSD_URL . 'assets/wbw-reading-time.jpg',
				'key'      => false,
				'category' => self::COMMON,
			),
		);
	}

	/** Every enabled product, newest page first. */
	public static function all() {
		$out = get_transient( self::CACHE );
		if ( is_array( $out ) && isset( $out['v'] ) && WBWSD_VERSION === $out['v'] ) {
			return $out['items'];
		}
		$all   = get_option( 'wbwlm_products', array() );
		$items = array();
		foreach ( is_array( $all ) ? $all : array() as $slug => $p ) {
			if ( empty( $p['enabled'] ) || empty( $p['name'] ) ) {
				continue;
			}
			$url            = ! empty( $p['tutorial'] ) ? $p['tutorial'] : '';
			$page           = $url ? url_to_postid( $url ) : 0;
			$items[ $slug ] = array(
				'slug'     => $slug,
				'name'     => $p['name'],
				'type'     => ! empty( $p['type'] ) ? $p['type'] : 'plugin',
				'url'      => $url,
				'page'     => $page,
				'date'     => $page ? (int) get_post_time( 'U', true, $page ) : 0,
				'summary'  => self::summary( $page ),
				'zip'      => self::download_url( $slug ),
				'image'    => '',
				'key'      => true,
				'category' => ! empty( $p['category'] ) ? $p['category'] : '',
			);
		}
		$items += self::extras();
		$items  = self::settle( $items );
		uasort(
			$items,
			static function ( $a, $b ) {
				return $b['date'] <=> $a['date'];
			}
		);
		set_transient(
			self::CACHE,
			array(
				'v'     => WBWSD_VERSION,
				'items' => $items,
			),
			HOUR_IN_SECONDS
		);
		return $items;
	}

	/** A niche with a single plugin has no page of its own: that plugin moves to the common category. */
	private static function settle( $items ) {
		$known = self::names();
		$count = array();
		foreach ( $items as $p ) {
			if ( 'plugin' === $p['type'] ) {
				$count[ $p['category'] ] = isset( $count[ $p['category'] ] ) ? $count[ $p['category'] ] + 1 : 1;
			}
		}
		foreach ( $items as $slug => $p ) {
			if ( 'plugin' !== $p['type'] ) {
				$items[ $slug ]['category'] = '';
			} elseif ( ! isset( $known[ $p['category'] ] ) || $count[ $p['category'] ] < 2 ) {
				$items[ $slug ]['category'] = self::COMMON;
			}
		}
		return $items;
	}

	private static function names() {
		return class_exists( 'WBWLM_Store' ) && method_exists( 'WBWLM_Store', 'categories' ) ? WBWLM_Store::categories() : array( self::COMMON => 'Website Tools' );
	}

	/** Categories that have plugins: key => name, url, page, summary, count. The common one comes last. */
	public static function categories() {
		$count = array_count_values( array_filter( wp_list_pluck( self::all(), 'category' ) ) );
		$out   = array();
		foreach ( self::names() as $key => $name ) {
			if ( empty( $count[ $key ] ) ) {
				continue;
			}
			$page        = get_page_by_path( self::PARENT . '/' . $key );
			$page        = $page && 'publish' === $page->post_status ? $page : null;
			$out[ $key ] = array(
				'key'     => $key,
				'name'    => $name,
				'title'   => self::COMMON === $key ? $name : $name . ' Plugins',
				'count'   => $count[ $key ],
				'page'    => $page ? $page->ID : 0,
				'url'     => $page ? get_permalink( $page ) : add_query_arg( 'category', $key, home_url( '/' . self::PARENT . '/' ) ),
				'summary' => $page ? self::summary( $page->ID ) : '',
			);
		}
		if ( isset( $out[ self::COMMON ] ) ) {
			$common = $out[ self::COMMON ];
			unset( $out[ self::COMMON ] );
			$out[ self::COMMON ] = $common;
		}
		return $out;
	}

	private static function summary( $page_id ) {
		$post = $page_id ? get_post( $page_id ) : null;
		if ( ! $post ) {
			return '';
		}
		$text = $post->post_excerpt ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
		return wp_trim_words( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ), 26, '…' );
	}

	/** The /downloads/ URL when WBW Product Files holds a ZIP for this product. */
	private static function download_url( $slug ) {
		$file = WP_PLUGIN_DIR . '/wbw-product-files/files/' . $slug . '.zip';
		return file_exists( $file ) ? home_url( '/downloads/' . $slug . '.zip' ) : '';
	}

	/* ------------------------------------------------------------ search */

	/** Lower-case words without filler and plural endings, so "car plugins" finds a car plugin. */
	public static function words( $text ) {
		$text  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		$words = preg_split( '/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		$words = is_array( $words ) ? $words : array();
		$keep  = array_diff( $words, array( 'a', 'an', 'and', 'the', 'for', 'of', 'in', 'to', 'with', 'free', 'plugin', 'plugins', 'wordpress', 'wp', 'wbw', 'website', 'websites' ) );
		$out   = array();
		foreach ( $keep ? $keep : $words as $w ) {
			$out[] = strlen( $w ) > 3 && 's' === substr( $w, -1 ) && 'ss' !== substr( $w, -2 ) ? substr( $w, 0, -1 ) : $w;
		}
		return array_values( array_unique( $out ) );
	}

	/** Other words visitors use for a category. */
	private static function synonyms( $key ) {
		$list = array(
			'real-estate'   => 'property properties home house apartment flat rent listing realtor agent',
			'automotive'    => 'car cars auto vehicle dealer driving',
			'woocommerce'   => 'shop store ecommerce online product cart',
			'elementor'     => 'page builder widget widgets design',
			'restaurant'    => 'food menu dish cafe café coffee bar pub bakery pizza takeaway dining kitchen hours',
			'website-tools' => 'general common essential blog theme utility',
		);
		return isset( $list[ $key ] ) ? $list[ $key ] : '';
	}

	/** How well the words match: 0 when one is missing. Words in the name count most. */
	private static function score( $words, $name, $rest ) {
		$name  = ' ' . implode( ' ', self::words( $name ) );
		$rest  = ' ' . implode( ' ', self::words( $rest ) );
		$total = 0;
		foreach ( $words as $w ) {
			if ( false !== strpos( $name, ' ' . $w ) ) {
				$total += 10;
			} elseif ( false !== strpos( $rest, ' ' . $w ) ) {
				$total += 3;
			} elseif ( strlen( $w ) > 3 && false !== strpos( $name . $rest, $w ) ) {
				$total += 1;
			} else {
				return 0;
			}
		}
		return $total;
	}

	/** Products matching a search, best first. */
	public static function find( $query ) {
		$words = self::words( $query );
		if ( ! $words ) {
			return array();
		}
		$names = self::names();
		$hits  = array();
		$rank  = array();
		foreach ( self::all() as $slug => $p ) {
			$cat   = isset( $names[ $p['category'] ] ) ? $names[ $p['category'] ] . ' ' . self::synonyms( $p['category'] ) : '';
			$score = self::score( $words, $p['name'], $p['summary'] . ' ' . $cat );
			if ( $score ) {
				$hits[ $slug ] = $p;
				$rank[ $slug ] = $score;
			}
		}
		arsort( $rank ); // Stable: equal scores stay newest first.
		return array_values( array_replace( $rank, $hits ) );
	}

	/** Categories matching a search. */
	public static function find_categories( $query ) {
		$words = self::words( $query );
		return $words ? array_values(
			array_filter(
				self::categories(),
				static function ( $c ) use ( $words ) {
					return self::score( $words, $c['name'], self::synonyms( $c['key'] ) ) > 0;
				}
			)
		) : array();
	}
}
