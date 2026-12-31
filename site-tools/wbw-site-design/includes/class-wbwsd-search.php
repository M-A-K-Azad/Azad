<?php
/**
 * Site search: results for the WBW Orbit Search bar and the search results page.
 *
 * The bar itself is the public WBW Orbit Search plugin. This class gives it better results (plugins and
 * categories first, then tutorials and pages), its first settings, and this website's own key.
 *
 * @package WBW_Site_Design
 */

defined( 'ABSPATH' ) || exit;

class WBWSD_Search {

	/** WBW plugins that this website uses itself. It keeps their keys valid. */
	const OWN = array( 'wbw-orbit-search', 'wbw-smart-toc' );

	/** Products found for the search results page of this request. */
	private static $found = null;

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'route' ) );
		add_filter( 'wbwos_script_data', array( __CLASS__, 'connect' ) );
		add_action( 'init', array( __CLASS__, 'prepare_bar' ), 5 );
		add_action( 'init', array( __CLASS__, 'own_keys' ), 5 );
		add_action( 'pre_get_posts', array( __CLASS__, 'main_query' ) );
		add_filter( 'render_block_core/query', array( __CLASS__, 'results_page' ), 10, 2 );
		add_filter( 'render_block_core/query-no-results', array( __CLASS__, 'no_results' ) );
	}

	/* ------------------------------------------------------------ the bar */

	public static function connect( $data ) {
		$data['api']  = esc_url_raw( rest_url( 'wbwsd/v1/search' ) );
		$data['mode'] = 'posts';
		return $data;
	}

	/** First settings of the bar. */
	public static function prepare_bar() {
		if ( defined( 'WBWOS_OPT' ) && false === get_option( WBWOS_OPT ) ) {
			add_option( WBWOS_OPT, self::bar_settings() );
		}
	}

	/** This website's own keys, kept valid by the key manager on the same website. */
	public static function own_keys() {
		if ( ! class_exists( 'WBWLM_Store' ) ) {
			return;
		}
		foreach ( self::OWN as $product ) {
			if ( in_array( $product . '/' . $product . '.php', (array) get_option( 'active_plugins', array() ), true ) ) {
				self::own_key( $product );
			}
		}
	}

	private static function own_key( $product ) {
		$d    = get_option( 'wbw_license_' . $product, array() );
		$left = ! empty( $d['key'] ) && ! empty( $d['expires_at'] ) ? strtotime( $d['expires_at'] ) - time() : 0;
		if ( $left > 6 * DAY_IN_SECONDS || get_transient( 'wbwsd_own_key_' . $product ) ) {
			return;
		}
		set_transient( 'wbwsd_own_key_' . $product, 1, HOUR_IN_SECONDS ); // At most one try an hour.
		$row = WBWLM_Store::get_by_site( $product, WBWLM_Store::normalize_site( home_url() ) );
		if ( $row && 'revoked' === $row['status'] ) {
			return; // Revoked in WBW Keys on purpose.
		}
		if ( $row ) {
			$exp = gmdate( 'Y-m-d H:i:s', time() + WBWLM_Store::duration( $product ) * DAY_IN_SECONDS );
			WBWLM_Store::update(
				$row['id'],
				array(
					'expires_at'       => $exp,
					'reminded_for'     => null,
					'expired_mail_for' => null,
				)
			);
			$row['expires_at'] = $exp;
		} else {
			$row = WBWLM_Store::issue( $product, home_url(), '', 0 );
		}
		if ( ! is_array( $row ) || empty( $row['license_key'] ) ) {
			return;
		}
		$expires = strtotime( $row['expires_at'] . ' UTC' );
		update_option(
			'wbw_license_' . $product,
			array(
				'key'        => $row['license_key'],
				'status'     => 'active',
				'expires_at' => gmdate( 'c', $expires ),
				'days_left'  => (int) floor( ( $expires - time() ) / DAY_IN_SECONDS ),
				'grace_days' => WBWLM_Store::grace( $product ),
				'renew_url'  => '',
				'tutorial'   => '',
				'message'    => '',
				'checked_at' => time(),
			),
			false
		);
	}

	/** Change these later in Settings → WBW Orbit Search. */
	private static function bar_settings() {
		$icons = array();
		foreach ( array( 'home', 'car', 'cart', 'laptop', 'bulb', 'book', 'star', 'phone' ) as $id ) {
			$icons[] = array(
				'type'  => 'builtin',
				'value' => $id,
			);
		}
		return array(
			'enabled'   => 'yes',
			'placement' => 'auto',
			'orbit'     => 'yes',
			'icons'     => $icons,
			'icon_size' => 26,
			'speed'     => 30,
			'hints'     => "Search plugins and tutorials…\nTry “car loan”…\nTry “property map”…\nTry “WooCommerce”…",
			'button'    => 'Search',
			'popular_t' => 'Popular searches',
			'popular'   => "Real estate\nAutomotive\nWooCommerce\nCalculator\nHeader builder",
			'all_t'     => 'See all results',
			'none_t'    => 'Nothing found for “%s”. Try another word.',
			'error_t'   => 'Suggestions are not loading right now. Press the search button.',
			'per_page'  => 7,
			'max_width' => 680,
			'c_btn1'    => '#2563eb',
			'c_btn2'    => '#1d4ed8',
			'c_ring'    => '#38bdf8,#2563eb,#7c3aed,#f59e0b,#10b981',
			'c_bg'      => '#ffffff',
			'c_text'    => '#0f172a',
			'font'      => 'inherit',
		);
	}

	/* ------------------------------------------------------------ suggestions */

	public static function route() {
		register_rest_route(
			'wbwsd/v1',
			'/search',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'suggest' ),
				'args'                => array(
					'search'   => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'per_page' => array(
						'type'    => 'integer',
						'default' => 7,
						'minimum' => 1,
						'maximum' => 12,
					),
				),
			)
		);
	}

	public static function suggest( $request ) {
		$q   = trim( substr( $request['search'], 0, 100 ) );
		$max = (int) $request['per_page'];
		$out = array();
		if ( '' === $q ) {
			return $out;
		}
		$cats  = WBWSD_Catalog::categories();
		$items = WBWSD_Catalog::find( $q );
		foreach ( WBWSD_Catalog::find_categories( $q ) as $c ) {
			$out[] = array(
				'title' => $c['title'],
				'url'   => $c['url'],
				'label' => sprintf( 'Category · %d plugins', $c['count'] ),
				'image' => self::thumb( $c['page'] ),
			);
		}
		// Leave room for up to two tutorials or pages.
		$posts = get_posts(
			array(
				's'                   => $q,
				'post_type'           => array( 'post', 'page' ),
				'post_status'         => 'publish',
				'has_password'        => false,
				'posts_per_page'      => $max,
				'ignore_sticky_posts' => true,
				'orderby'             => 'relevance',
				'post__not_in'        => self::pages_of( WBWSD_Catalog::all(), $cats ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
			)
		);
		$room  = max( 1, $max - count( $out ) - min( 2, count( $posts ) ) );
		foreach ( array_slice( $items, 0, $room ) as $p ) {
			$out[] = array(
				'title' => $p['name'],
				'url'   => $p['url'],
				'label' => isset( $cats[ $p['category'] ] ) ? $cats[ $p['category'] ]['name'] . ' plugin' : 'Free ' . $p['type'],
				'image' => $p['image'] ? $p['image'] : self::thumb( $p['page'] ),
			);
		}
		foreach ( array_slice( $posts, 0, max( 0, $max - count( $out ) ) ) as $post ) {
			$out[] = array(
				'title' => WBWSD_Thumbs::title( $post->ID ),
				'url'   => get_permalink( $post ),
				'label' => 'post' === $post->post_type ? 'Tutorial' : 'Page',
				'image' => self::thumb( $post->ID ),
			);
		}
		return array_slice( $out, 0, $max );
	}

	private static function thumb( $post_id ) {
		$url = $post_id ? get_the_post_thumbnail_url( $post_id, 'medium' ) : '';
		return $url ? $url : '';
	}

	private static function pages_of( $products, $categories = array() ) {
		return array_values( array_filter( array_merge( wp_list_pluck( $products, 'page' ), wp_list_pluck( $categories, 'page' ) ) ) );
	}

	/* ------------------------------------------------------------ results page */

	/** Matching products get their own cards above the results, so they are left out of the list below. */
	public static function main_query( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() || $query->is_feed() ) {
			return;
		}
		self::$found = WBWSD_Catalog::find( (string) $query->get( 's' ) );
		$pages       = self::pages_of( self::$found );
		if ( $pages ) {
			$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $pages ) );
		}
	}

	public static function results_page( $html, $block ) {
		if ( ! self::$found || ! is_search() || empty( $block['attrs']['query']['inherit'] ) ) {
			return $html;
		}
		$found       = self::$found;
		self::$found = array(); // Only above the first list.
		global $wp_query;
		if ( is_paged() ) {
			return $html;
		}
		$top = '<h2 class="alignwide wbwsd-results__title">Free downloads (' . count( $found ) . ')</h2>' . '<div class="alignwide">' . WBWSD_Grid::cards( $found, true ) . '</div>';
		return $top . ( $wp_query->found_posts ? '<h2 class="alignwide wbwsd-results__title">Tutorials and pages</h2>' . $html : '' );
	}

	/** "Nothing matched" would be wrong below matching products. */
	public static function no_results( $html ) {
		return is_search() && self::$found ? '' : $html;
	}
}
