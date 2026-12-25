<?php
/**
 * Titles, descriptions, canonical URLs, robots and social tags – on their own, or handed to another SEO plugin.
 *
 * @package WBWSEO
 */

defined( 'ABSPATH' ) || exit;

class WBWSEO_Core {

	const OPTION = 'wbwseo_settings';
	const META   = '_wbwseo';

	/** @var array|null|false Cached context of the current request. */
	private static $ctx = false;

	public static function init() {
		add_action( 'wp', array( __CLASS__, 'setup' ) );
		add_shortcode( 'wbw_breadcrumbs', array( 'WBWSEO_Schema', 'breadcrumbs_shortcode' ) );
		add_action( 'save_post_wbw_property', array( __CLASS__, 'clear_cache' ) );
		add_action( 'set_object_terms', array( __CLASS__, 'clear_cache' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'sep'            => '–',
			't_property'     => '%title%[ in %location%][ – %price%] %sep% %site%',
			'd_property'     => '[%type% ][for %purpose% ][in %location%][ – %price%][, %beds%][, %baths%][, %size%]. %excerpt%',
			't_location'     => 'Properties in %term%[, %parent%] %sep% %site%',
			'd_location'     => 'Browse %count% properties for sale and rent in %term%[, %parent%]. %term_desc%',
			't_term'         => '%term% %sep% %site%',
			'd_term'         => 'Browse %count% %term% listings on %site%. %term_desc%',
			't_agent'        => '%title%[, %agent_title%][ – %agency%] %sep% %site%',
			'd_agent'        => '%title%[, %agent_title%][ at %agency%]. [%count% properties. ]%excerpt%',
			't_archive'      => 'Properties for Sale and Rent %sep% %site%',
			'd_archive'      => 'Find apartments, houses, land and commercial properties for sale and rent on %site%.',
			'noindex_status' => array( 'sold', 'rented' ),
			'noindex_empty'  => 1,
			'noindex_filter' => 1,
			'og'             => 1,
			'twitter'        => 'summary_large_image',
			'twitter_site'   => '',
			'default_image'  => 0,
			'schema_listing' => 1,
			'schema_agent'   => 1,
			'schema_org'     => 1,
			'schema_crumbs'  => 1,
			'org_type'       => 'RealEstateAgent',
			'org_name'       => '',
			'org_logo'       => 0,
			'org_phone'      => '',
			'org_email'      => '',
			'org_address'    => '',
			'org_city'       => '',
			'org_country'    => '',
			'org_social'     => '',
			'currency_code'  => '',
			'crumbs_auto'    => 1,
			'crumbs_home'    => 'Home',
			'crumbs_sep'     => '›',
			'url_structure'  => 'base',
			'integrate'      => 'custom',
		);
	}

	public static function options() {
		static $o = null;
		if ( null === $o || did_action( 'update_option_' . self::OPTION ) ) {
			$saved = get_option( self::OPTION, array() );
			$o     = wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
		}
		return $o;
	}

	public static function opt( $k ) {
		$o = self::options();
		return $o[ $k ] ?? null;
	}

	/** Per-item SEO fields (property, agent, agency). */
	public static function item( $id ) {
		$m = get_post_meta( $id, self::META, true );
		return wp_parse_args(
			is_array( $m ) ? $m : array(),
			array(
				'title'     => '',
				'desc'      => '',
				'canonical' => '',
				'image'     => 0,
				'noindex'   => 0,
				'nosnippet' => 0,
			)
		);
	}

	/** Per-term SEO fields (locations, types, purposes). */
	public static function term( $id ) {
		$m = get_term_meta( $id, self::META, true );
		return wp_parse_args(
			is_array( $m ) ? $m : array(),
			array(
				'title'   => '',
				'desc'    => '',
				'image'   => 0,
				'noindex' => 0,
				'intro'   => '',
			)
		);
	}

	/* ------------------------------------------------------------ other SEO plugins */

	/** The active general SEO plugin, or ''. */
	public static function other_plugin() {
		if ( defined( 'WPSEO_VERSION' ) ) {
			return 'Yoast SEO';
		}
		if ( defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' ) ) {
			return 'Rank Math';
		}
		if ( defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' ) ) {
			return 'All in One SEO';
		}
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			return 'SEOPress';
		}
		if ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			return 'The SEO Framework';
		}
		if ( defined( 'SLIM_SEO_VER' ) ) {
			return 'Slim SEO';
		}
		return (string) apply_filters( 'wbwseo_other_plugin', '' );
	}

	/* ------------------------------------------------------------ context */

	/**
	 * What is being shown: property, agent, agency, location, term (type/purpose/status), archive – or null.
	 *
	 * @return array|null
	 */
	public static function context() {
		if ( false !== self::$ctx ) {
			return self::$ctx;
		}
		$c = null;
		if ( is_singular( 'wbw_property' ) ) {
			$c = array( 'type' => 'property', 'id' => (int) get_queried_object_id() );
		} elseif ( is_singular( 'wbw_agent' ) ) {
			$c = array( 'type' => 'agent', 'id' => (int) get_queried_object_id() );
		} elseif ( is_singular( 'wbw_agency' ) ) {
			$c = array( 'type' => 'agency', 'id' => (int) get_queried_object_id() );
		} elseif ( is_tax( 'wbw_property_location' ) ) {
			$c = array( 'type' => 'location', 'id' => (int) get_queried_object_id() );
		} elseif ( is_tax( array( 'wbw_property_type', 'wbw_property_purpose', 'wbw_property_status', 'wbw_property_amenity' ) ) ) {
			$c = array( 'type' => 'term', 'id' => (int) get_queried_object_id() );
		} elseif ( is_post_type_archive( 'wbw_property' ) ) {
			$c = array( 'type' => 'archive', 'id' => 0 );
		}
		self::$ctx = apply_filters( 'wbwseo_context', $c );
		return self::$ctx;
	}

	/* ------------------------------------------------------------ templates */

	/** Values of every %variable% for a context. */
	public static function vars( $c ) {
		$v = array(
			'site'    => get_bloginfo( 'name' ),
			'tagline' => get_bloginfo( 'description' ),
			'sep'     => self::opt( 'sep' ),
		);
		if ( 'property' === $c['type'] && function_exists( 'wbw_pm_get_property' ) ) {
			$d = wbw_pm_get_property( $c['id'] );
			if ( $d ) {
				$unit          = $d['size_unit'] ?? '';
				$v['title']    = $d['title'];
				$v['price']    = wp_strip_all_tags( html_entity_decode( (string) $d['price_html'], ENT_QUOTES ) );
				$v['location'] = $d['location'];
				$v['city']     = self::nearest_location( $c['id'] );
				$v['type']     = $d['type'];
				$v['purpose']  = $d['purpose'];
				$v['status']   = $d['status'];
				/* translators: %s: number of bedrooms */
				$v['beds']    = $d['bedrooms'] ? sprintf( _n( '%s bedroom', '%s bedrooms', (int) $d['bedrooms'], 'wbw-real-estate-seo' ), $d['bedrooms'] ) : '';
				/* translators: %s: number of bathrooms */
				$v['baths']   = $d['bathrooms'] ? sprintf( _n( '%s bathroom', '%s bathrooms', (int) $d['bathrooms'], 'wbw-real-estate-seo' ), $d['bathrooms'] ) : '';
				$v['size']    = $d['size'] ? trim( number_format_i18n( (float) $d['size'] ) . ' ' . $unit ) : '';
				$v['code']    = $d['code'] ?? '';
				$v['excerpt'] = wp_strip_all_tags( (string) $d['excerpt'] );
			}
		} elseif ( in_array( $c['type'], array( 'agent', 'agency' ), true ) ) {
			$p              = get_post( $c['id'] );
			$v['title']     = get_the_title( $p );
			$v['excerpt']   = $p ? wp_strip_all_tags( $p->post_excerpt ? $p->post_excerpt : wp_trim_words( strip_shortcodes( $p->post_content ), 30 ) ) : '';
			$v['agent_title'] = 'agent' === $c['type'] ? (string) get_post_meta( $c['id'], '_wbwag_title', true ) : '';
			$agency         = 'agent' === $c['type'] ? (int) get_post_meta( $c['id'], '_wbwag_agency', true ) : 0;
			$v['agency']    = $agency && 'publish' === get_post_status( $agency ) ? get_the_title( $agency ) : '';
			$v['count']     = 'agent' === $c['type'] && class_exists( 'WBWAG_Core' ) ? (string) WBWAG_Core::property_count( $c['id'] ) : '';
			if ( '0' === $v['count'] ) {
				$v['count'] = '';
			}
		} elseif ( in_array( $c['type'], array( 'location', 'term' ), true ) ) {
			$t = get_term( $c['id'] );
			if ( $t && ! is_wp_error( $t ) ) {
				$v['term']      = $t->name;
				$v['count']     = (string) $t->count;
				$v['term_desc'] = wp_strip_all_tags( term_description( $t ) );
				$parent         = $t->parent ? get_term( $t->parent ) : null;
				$v['parent']    = $parent && ! is_wp_error( $parent ) ? $parent->name : '';
			}
		}
		return apply_filters( 'wbwseo_vars', $v, $c );
	}

	/** Most specific location term name of a property. */
	public static function nearest_location( $id ) {
		$terms = get_the_terms( $id, 'wbw_property_location' );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return '';
		}
		usort(
			$terms,
			static function ( $a, $b ) {
				return count( get_ancestors( $b->term_id, 'wbw_property_location' ) ) - count( get_ancestors( $a->term_id, 'wbw_property_location' ) );
			}
		);
		return $terms[0]->name;
	}

	/**
	 * Fill a template. [optional parts] are kept only when every variable in them has a value.
	 *
	 * @param string $tpl  Template.
	 * @param array  $vars Values.
	 */
	public static function render( $tpl, $vars ) {
		$fill = static function ( $s ) use ( $vars ) {
			return preg_replace_callback(
				'/%([a-z_]+)%/',
				static function ( $m ) use ( $vars ) {
					return isset( $vars[ $m[1] ] ) ? (string) $vars[ $m[1] ] : '';
				},
				$s
			);
		};
		$out = preg_replace_callback(
			'/\[([^\[\]]*)\]/',
			static function ( $m ) use ( $vars, $fill, $tpl ) {
				if ( preg_match_all( '/%([a-z_]+)%/', $m[1], $names ) ) {
					foreach ( $names[1] as $n ) {
						if ( ! isset( $vars[ $n ] ) || '' === trim( (string) $vars[ $n ] ) ) {
							return '';
						}
						// "in %location%" adds nothing when the title already names the area.
						if ( in_array( $n, array( 'location', 'city' ), true ) && false === strpos( $m[1], '%title%' ) && false !== strpos( (string) $tpl, '%title%' ) && ! empty( $vars['title'] ) && false !== mb_stripos( (string) $vars['title'], (string) $vars[ $n ] ) ) {
							return '';
						}
					}
				}
				return $fill( $m[1] );
			},
			(string) $tpl
		);
		$out = $fill( $out );
		$sep = preg_quote( (string) ( $vars['sep'] ?? '' ), '/' );
		$out = preg_replace( '/\s+/u', ' ', $out );
		$out = preg_replace( '/\bfor\s+for\b/iu', 'for', $out ); // "Apartment for For Sale".
		$out = preg_replace( '/\s+([.,;:!?])/u', '$1', $out );
		$out = preg_replace( '/([.,;:])(?:\s*[.,;:])+/u', '$1', $out );
		if ( $sep ) {
			$out = preg_replace( '/^\s*' . $sep . '\s*|\s*' . $sep . '\s*$/u', '', $out );
		}
		$dot = (bool) preg_match( '/\.\s*$/u', $out );
		$out = rtrim( ltrim( $out, " \t\n.,;:–-" ), " \t\n.,;:" );
		return $out . ( $dot && '' !== $out ? '.' : '' );
	}

	/** Shorten a description to about 158 characters at a word boundary. */
	public static function trim_desc( $s, $max = 158 ) {
		$s = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $s ) ) );
		if ( mb_strlen( $s ) <= $max ) {
			return $s;
		}
		$cut = mb_substr( $s, 0, $max );
		$sp  = mb_strrpos( $cut, ' ' );
		return rtrim( $sp > 80 ? mb_substr( $cut, 0, $sp ) : $cut, ' ,.;:–-' ) . '…';
	}

	/* ------------------------------------------------------------ values */

	/**
	 * SEO title for a context.
	 *
	 * @param array $c           Context.
	 * @param bool  $custom_only Only a value typed for this item (no template).
	 */
	public static function title( $c, $custom_only = false ) {
		$custom = self::custom( $c, 'title' );
		if ( '' !== $custom ) {
			return self::render( $custom, self::vars( $c ) );
		}
		if ( $custom_only ) {
			return '';
		}
		$map = array( 'property' => 't_property', 'agent' => 't_agent', 'agency' => 't_agent', 'location' => 't_location', 'term' => 't_term', 'archive' => 't_archive' );
		return self::render( self::opt( $map[ $c['type'] ] ?? 't_archive' ), self::vars( $c ) );
	}

	public static function description( $c, $custom_only = false ) {
		$custom = self::custom( $c, 'desc' );
		if ( '' !== $custom ) {
			return self::trim_desc( self::render( $custom, self::vars( $c ) ) );
		}
		if ( $custom_only ) {
			return '';
		}
		$map = array( 'property' => 'd_property', 'agent' => 'd_agent', 'agency' => 'd_agent', 'location' => 'd_location', 'term' => 'd_term', 'archive' => 'd_archive' );
		return self::trim_desc( self::render( self::opt( $map[ $c['type'] ] ?? 'd_archive' ), self::vars( $c ) ) );
	}

	private static function custom( $c, $key ) {
		if ( in_array( $c['type'], array( 'property', 'agent', 'agency' ), true ) ) {
			return trim( (string) self::item( $c['id'] )[ $key ] );
		}
		if ( in_array( $c['type'], array( 'location', 'term' ), true ) ) {
			return trim( (string) self::term( $c['id'] )[ $key ] );
		}
		return '';
	}

	public static function canonical( $c ) {
		if ( in_array( $c['type'], array( 'property', 'agent', 'agency' ), true ) ) {
			$custom = self::item( $c['id'] )['canonical'];
			return $custom ? $custom : get_permalink( $c['id'] );
		}
		if ( in_array( $c['type'], array( 'location', 'term' ), true ) ) {
			$link = get_term_link( (int) $c['id'] );
			$page = (int) get_query_var( 'paged' );
			return is_wp_error( $link ) ? '' : ( $page > 1 ? trailingslashit( $link ) . 'page/' . $page . '/' : $link );
		}
		if ( 'archive' === $c['type'] ) {
			$link = get_post_type_archive_link( 'wbw_property' );
			$page = (int) get_query_var( 'paged' );
			return $page > 1 ? trailingslashit( $link ) . 'page/' . $page . '/' : $link;
		}
		return '';
	}

	/** Share image URL and size. */
	public static function image( $c ) {
		$id = 0;
		if ( in_array( $c['type'], array( 'property', 'agent', 'agency' ), true ) ) {
			$id = (int) self::item( $c['id'] )['image'];
			if ( ! $id ) {
				$id = (int) get_post_thumbnail_id( $c['id'] );
			}
		} elseif ( in_array( $c['type'], array( 'location', 'term' ), true ) ) {
			$id = (int) self::term( $c['id'] )['image'];
			if ( ! $id ) {
				$id = (int) get_term_meta( $c['id'], 'wbwloc_image', true );
			}
		}
		if ( ! $id ) {
			$id = (int) self::opt( 'default_image' );
		}
		if ( ! $id ) {
			return null;
		}
		$src = wp_get_attachment_image_src( $id, 'large' );
		if ( ! $src ) {
			return null;
		}
		return array(
			'url' => $src[0],
			'w'   => (int) $src[1],
			'h'   => (int) $src[2],
			'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		);
	}

	/**
	 * Should the context be kept out of search results? Returns the reason or ''.
	 *
	 * @param array $c Context.
	 */
	public static function noindex_reason( $c ) {
		if ( in_array( $c['type'], array( 'property', 'agent', 'agency' ), true ) ) {
			if ( self::item( $c['id'] )['noindex'] ) {
				return __( 'set on this item', 'wbw-real-estate-seo' );
			}
			if ( 'property' === $c['type'] ) {
				$st = wp_get_post_terms( $c['id'], 'wbw_property_status', array( 'fields' => 'slugs' ) );
				if ( ! is_wp_error( $st ) && array_intersect( $st, (array) self::opt( 'noindex_status' ) ) ) {
					return __( 'listing status', 'wbw-real-estate-seo' );
				}
			}
		} elseif ( in_array( $c['type'], array( 'location', 'term' ), true ) ) {
			if ( self::term( $c['id'] )['noindex'] ) {
				return __( 'set on this term', 'wbw-real-estate-seo' );
			}
			$t = get_term( $c['id'] );
			if ( self::opt( 'noindex_empty' ) && $t && ! is_wp_error( $t ) && 0 === (int) $t->count ) {
				return __( 'no properties', 'wbw-real-estate-seo' );
			}
		}
		if ( self::opt( 'noindex_filter' ) && in_array( $c['type'], array( 'archive', 'location', 'term' ), true ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			foreach ( array_keys( $_GET ) as $k ) {
				if ( ! in_array( $k, array( 'paged', 'page', 'utm_source', 'utm_medium', 'utm_campaign', 'fbclid', 'gclid' ), true ) ) {
					return __( 'filtered results', 'wbw-real-estate-seo' );
				}
			}
		}
		return '';
	}

	/** IDs of properties that are kept out of search results (for sitemaps). */
	public static function noindex_ids() {
		$ids = get_transient( 'wbwseo_noindex_ids' );
		if ( is_array( $ids ) ) {
			return $ids;
		}
		global $wpdb;
		$ids  = array();
		$rows = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s", self::META, '%"noindex";i:1%' ) ); // phpcs:ignore WordPress.DB
		$ids  = array_map( 'intval', (array) $rows );
		$st   = array_filter( (array) self::opt( 'noindex_status' ) );
		if ( $st && taxonomy_exists( 'wbw_property_status' ) ) {
			$ids = array_merge(
				$ids,
				get_posts(
					array(
						'post_type'      => 'wbw_property',
						'post_status'    => 'publish',
						'posts_per_page' => 5000,
						'fields'         => 'ids',
						'no_found_rows'  => true,
						'tax_query'      => array( array( 'taxonomy' => 'wbw_property_status', 'field' => 'slug', 'terms' => $st ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
					)
				)
			);
		}
		$ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
		set_transient( 'wbwseo_noindex_ids', $ids, DAY_IN_SECONDS );
		return $ids;
	}

	public static function clear_cache() {
		delete_transient( 'wbwseo_noindex_ids' );
	}

	/* ------------------------------------------------------------ output */

	public static function setup() {
		$c = self::context();
		if ( ! $c || is_feed() ) {
			return;
		}
		$other = self::other_plugin();
		if ( '' === $other ) {
			add_filter( 'pre_get_document_title', array( __CLASS__, 'doc_title' ), 20 );
			add_filter( 'wp_robots', array( __CLASS__, 'robots' ), 20 );
			remove_action( 'wp_head', 'rel_canonical' );
			add_action( 'wp_head', array( __CLASS__, 'head' ), 1 );
			return;
		}
		// Another SEO plugin prints the tags: hand it our values instead of printing twice.
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ), 99 );
		$mode = self::opt( 'integrate' );
		if ( 'off' === $mode ) {
			return;
		}
		$only = 'custom' === $mode;
		$t    = self::title( $c, $only );
		$d    = self::description( $c, $only );
		$can  = in_array( $c['type'], array( 'property', 'agent', 'agency' ), true ) ? self::item( $c['id'] )['canonical'] : '';
		$img  = in_array( $c['type'], array( 'property', 'agent', 'agency' ), true ) && self::item( $c['id'] )['image'] ? self::image( $c ) : null;
		$set  = static function ( $hook, $value, $args = 1 ) {
			if ( '' !== $value && null !== $value ) {
				add_filter(
					$hook,
					static function () use ( $value ) {
						return $value;
					},
					50,
					$args
				);
			}
		};
		foreach ( array( 'wpseo_title', 'wpseo_opengraph_title', 'wpseo_twitter_title', 'rank_math/frontend/title', 'aioseo_title', 'seopress_titles_title', 'the_seo_framework_title_from_generation', 'slim_seo_meta_title' ) as $h ) {
			$set( $h, $t );
		}
		foreach ( array( 'wpseo_metadesc', 'wpseo_opengraph_desc', 'wpseo_twitter_description', 'rank_math/frontend/description', 'aioseo_description', 'seopress_titles_desc', 'the_seo_framework_generated_description', 'slim_seo_meta_description' ) as $h ) {
			$set( $h, $d );
		}
		foreach ( array( 'wpseo_canonical', 'rank_math/frontend/canonical', 'aioseo_canonical_url', 'seopress_titles_canonical' ) as $h ) {
			$set( $h, $can );
		}
		if ( $img ) {
			foreach ( array( 'wpseo_opengraph_image', 'wpseo_twitter_image', 'rank_math/opengraph/facebook/image', 'rank_math/opengraph/twitter/image' ) as $h ) {
				$set( $h, $img['url'] );
			}
		}
		// Robots for plugins that ignore wp_robots.
		if ( self::noindex_reason( $c ) ) {
			add_filter(
				'wpseo_robots_array',
				static function ( $r ) {
					$r['index'] = 'noindex';
					return $r;
				},
				50
			);
			add_filter(
				'rank_math/frontend/robots',
				static function ( $r ) {
					$r['index'] = 'noindex';
					return $r;
				},
				50
			);
			add_filter(
				'aioseo_robots_meta',
				static function ( $r ) {
					$r['noindex'] = 'noindex';
					unset( $r['index'] );
					return $r;
				},
				50
			);
		}
	}

	public static function doc_title( $title ) {
		$c = self::context();
		if ( ! $c ) {
			return $title;
		}
		$t = self::title( $c );
		return '' !== $t ? $t : $title;
	}

	public static function robots( $r ) {
		$c = self::context();
		if ( ! $c ) {
			return $r;
		}
		if ( self::noindex_reason( $c ) ) {
			unset( $r['index'], $r['max-image-preview'] );
			$r['noindex'] = true;
			$r['follow']  = true;
		} elseif ( in_array( $c['type'], array( 'property', 'agent', 'agency' ), true ) && self::item( $c['id'] )['nosnippet'] ) {
			$r['nosnippet'] = true;
		} elseif ( empty( $r['noindex'] ) ) {
			$r['max-image-preview'] = 'large';
		}
		return $r;
	}

	public static function head() {
		$c = self::context();
		if ( ! $c ) {
			return;
		}
		$title = self::title( $c );
		$desc  = self::description( $c );
		$can   = self::canonical( $c );
		echo "\n<!-- WBW Real Estate SEO -->\n";
		if ( $desc ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		}
		if ( $can && ! self::noindex_reason( $c ) ) {
			echo '<link rel="canonical" href="' . esc_url( $can ) . '">' . "\n";
		}
		if ( self::opt( 'og' ) ) {
			$img  = self::image( $c );
			$type = 'property' === $c['type'] ? 'product' : ( in_array( $c['type'], array( 'agent', 'agency' ), true ) ? 'profile' : 'website' );
			$tags = array(
				'og:locale'      => get_locale(),
				'og:type'        => 'product' === $type ? 'website' : $type,
				'og:title'       => $title,
				'og:description' => $desc,
				'og:url'         => $can,
				'og:site_name'   => get_bloginfo( 'name' ),
			);
			if ( $img ) {
				$tags['og:image']        = $img['url'];
				$tags['og:image:width']  = $img['w'];
				$tags['og:image:height'] = $img['h'];
				if ( $img['alt'] ) {
					$tags['og:image:alt'] = $img['alt'];
				}
			}
			if ( 'property' === $c['type'] ) {
				$price = (float) get_post_meta( $c['id'], '_wbw_price', true );
				if ( $price > 0 ) {
					$tags['product:price:amount']   = $price;
					$tags['product:price:currency'] = WBWSEO_Schema::currency();
				}
			}
			foreach ( $tags as $p => $v ) {
				if ( '' !== (string) $v ) {
					echo '<meta property="' . esc_attr( $p ) . '" content="' . esc_attr( $v ) . '">' . "\n";
				}
			}
			$tw = self::opt( 'twitter' );
			if ( $tw ) {
				echo '<meta name="twitter:card" content="' . esc_attr( $img ? $tw : 'summary' ) . '">' . "\n";
				if ( self::opt( 'twitter_site' ) ) {
					echo '<meta name="twitter:site" content="' . esc_attr( '@' . ltrim( self::opt( 'twitter_site' ), '@' ) ) . '">' . "\n";
				}
			}
		}
		echo "<!-- / WBW Real Estate SEO -->\n";
	}
}
