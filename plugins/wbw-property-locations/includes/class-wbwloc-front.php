<?php
/**
 * Front end: location cards, directory, popular locations, location search,
 * property lists by location and a landing page for every location.
 *
 * @package WBWLocations
 */

defined( 'ABSPATH' ) || exit;

class WBWLOC_Front {

	public static function init() {
		add_shortcode( 'wbw_property_locations', array( __CLASS__, 'sc_directory' ) );
		add_shortcode( 'wbw_location_properties', array( __CLASS__, 'sc_properties' ) );
		add_shortcode( 'wbw_popular_locations', array( __CLASS__, 'sc_popular' ) );
		add_shortcode( 'wbw_location_search', array( __CLASS__, 'sc_search' ) );
		add_shortcode( 'wbw_location_page', array( __CLASS__, 'sc_page' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register' ) );
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_filter( 'document_title_parts', array( __CLASS__, 'title' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'head' ), 3 );
	}

	public static function register() {
		wp_register_style( 'wbwloc', WBWLOC_URL . 'assets/front.css', array(), WBWLOC_VERSION );
		wp_add_inline_style( 'wbwloc', '.wbwloc{--wbwloc-accent:' . esc_attr( sanitize_hex_color( WBWLOC_Core::opt( 'accent' ) ) ?: '#0e7c66' ) . '}' );
		wp_register_script( 'wbwloc', WBWLOC_URL . 'assets/front.js', array(), WBWLOC_VERSION, true );
		wp_localize_script(
			'wbwloc',
			'wbwloc',
			array(
				'rest'    => esc_url_raw( rest_url( 'wbwloc/v1/search' ) ),
				'none'    => __( 'No location found', 'wbw-property-locations' ),
				/* translators: %s: number of properties */
				'props'   => __( '%s properties', 'wbw-property-locations' ),
				'prop1'   => __( '1 property', 'wbw-property-locations' ),
			)
		);
	}

	private static function assets( $js = false ) {
		if ( ! wp_style_is( 'wbwloc', 'registered' ) ) {
			self::register();
		}
		wp_enqueue_style( 'wbwloc' );
		if ( $js ) {
			wp_enqueue_script( 'wbwloc' );
		}
	}

	private static function yes( $v ) {
		return in_array( strtolower( (string) $v ), array( '1', 'yes', 'true', 'on' ), true );
	}

	/* ------------------------------------------------------------ pieces */

	/** "12 properties". */
	public static function count_text( $n ) {
		/* translators: %s: number of properties */
		return sprintf( _n( '%s property', '%s properties', (int) $n, 'wbw-property-locations' ), number_format_i18n( (int) $n ) );
	}

	public static function card( $d, $style = '', $show_count = true ) {
		$style = $style ? $style : WBWLOC_Core::opt( 'card' );
		$img   = $d['image_url'];
		$sub   = $d['parent_name'] ? $d['parent_name'] : $d['level_label'];
		$html  = '<a class="wbwloc-card wbwloc-card-' . esc_attr( $style ) . ( $img ? '' : ' no-img' ) . '" href="' . esc_url( $d['url'] ) . '" data-name="' . esc_attr( strtolower( $d['name'] . ' ' . $d['parent_name'] ) ) . '">';
		if ( 'minimal' !== $style ) {
			$html .= '<span class="wbwloc-card-img">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="" loading="lazy" decoding="async">' : '<span class="wbwloc-initial" aria-hidden="true">' . esc_html( mb_substr( $d['name'], 0, 1 ) ) . '</span>' ) . '</span>';
		} else {
			$html .= '<span class="wbwloc-pin" aria-hidden="true">' . self::icon( 'pin' ) . '</span>';
		}
		$html .= '<span class="wbwloc-card-body"><span class="wbwloc-card-sub">' . esc_html( $sub ) . '</span><strong class="wbwloc-card-name">' . esc_html( $d['name'] ) . '</strong>';
		if ( $show_count ) {
			$html .= '<span class="wbwloc-card-count">' . esc_html( self::count_text( $d['count'] ) ) . '</span>';
		}
		$html .= '</span></a>';
		return $html;
	}

	public static function grid( $items, $columns, $style = '', $show_count = true ) {
		$html = '<div class="wbwloc-grid wbwloc-grid-' . esc_attr( $style ? $style : WBWLOC_Core::opt( 'card' ) ) . '" style="--wbwloc-cols:' . (int) max( 1, min( 6, $columns ) ) . '">';
		foreach ( $items as $d ) {
			$html .= self::card( $d, $style, $show_count );
		}
		return $html . '</div>';
	}

	public static function search_box( $placeholder = '', $filter = false ) {
		self::assets( true );
		$placeholder = $placeholder ? $placeholder : __( 'Search a city, area or neighbourhood…', 'wbw-property-locations' );
		$id          = 'wbwloc-s-' . wp_unique_id();
		return '<div class="wbwloc-search" role="search"' . ( $filter ? ' data-filter="1"' : '' ) . '><label for="' . esc_attr( $id ) . '" class="screen-reader-text">' . esc_html__( 'Search locations', 'wbw-property-locations' ) . '</label>' . self::icon( 'search' ) . '<input id="' . esc_attr( $id ) . '" type="search" autocomplete="off" placeholder="' . esc_attr( $placeholder ) . '" aria-autocomplete="list" aria-controls="' . esc_attr( $id ) . '-l"><ul id="' . esc_attr( $id ) . '-l" class="wbwloc-suggest" role="listbox" hidden></ul></div>';
	}

	private static function tree( $parent, $depth, $show_count ) {
		$items = WBWLOC_Core::query( array( 'parent' => $parent, 'hide_empty' => (bool) WBWLOC_Core::opt( 'hide_empty' ) ) );
		if ( ! $items || $depth > 6 ) {
			return '';
		}
		$html = '<ul class="wbwloc-tree-l">';
		foreach ( $items as $d ) {
			$html .= '<li data-name="' . esc_attr( strtolower( $d['name'] ) ) . '"><a href="' . esc_url( $d['url'] ) . '">' . esc_html( $d['name'] ) . '</a>' . ( $show_count ? ' <span>' . (int) $d['count'] . '</span>' : '' ) . self::tree( $d['id'], $depth + 1, $show_count ) . '</li>';
		}
		return $html . '</ul>';
	}

	public static function icon( $n ) {
		$p = array(
			'pin'    => '<path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
			'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
			'home'   => '<path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/>',
			'tag'    => '<path d="M3 12V3h9l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
			'key'    => '<circle cx="7" cy="15" r="4"/><path d="m10 12 9-9M16 6l3 3"/>',
			'layers' => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
		);
		return '<svg class="wbwloc-i" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $p[ $n ] ?? '' ) . '</svg>';
	}

	/* ------------------------------------------------------------ shortcodes */

	/**
	 * [wbw_property_locations parent="" level="" columns="4" style="image|overlay|minimal|tree" show_count="yes"
	 *   hide_empty="no" search="yes" limit="0" orderby="order|name|count" title=""]
	 */
	public static function sc_directory( $atts ) {
		$o = WBWLOC_Core::options();
		$a = shortcode_atts(
			array(
				'parent'     => '',
				'level'      => '',
				'columns'    => $o['columns'],
				'style'      => $o['card'],
				'show_count' => $o['show_count'] ? 'yes' : 'no',
				'hide_empty' => $o['hide_empty'] ? 'yes' : 'no',
				'search'     => 'yes',
				'limit'      => 0,
				'orderby'    => 'order',
				'title'      => '',
			),
			$atts,
			'wbw_property_locations'
		);
		self::assets( self::yes( $a['search'] ) );
		$count = self::yes( $a['show_count'] );
		$html  = '<div class="wbwloc wbwloc-directory">';
		if ( $a['title'] ) {
			$html .= '<h2 class="wbwloc-h">' . esc_html( $a['title'] ) . '</h2>';
		}
		if ( self::yes( $a['search'] ) ) {
			$html .= self::search_box( '', true );
		}
		if ( 'tree' === $a['style'] ) {
			$html .= '<div class="wbwloc-tree">' . self::tree( '' === $a['parent'] ? 0 : $a['parent'], 0, $count ) . '</div>';
		} else {
			$items = WBWLOC_Core::query(
				array(
					'parent'     => '' === $a['parent'] && '' === $a['level'] ? 0 : $a['parent'],
					'level'      => $a['level'],
					'hide_empty' => self::yes( $a['hide_empty'] ),
					'orderby'    => sanitize_key( $a['orderby'] ),
					'limit'      => (int) $a['limit'],
				)
			);
			if ( ! $items ) {
				return current_user_can( 'manage_categories' ) ? '<p class="wbwloc-empty">' . esc_html__( 'No locations yet. Add them under Properties → Locations, or with Properties → Location Pages → Add many.', 'wbw-property-locations' ) . '</p>' : '';
			}
			$html .= self::grid( $items, (int) $a['columns'], sanitize_key( $a['style'] ), $count );
		}
		$html .= '<p class="wbwloc-nomatch" hidden>' . esc_html__( 'No location matches your search.', 'wbw-property-locations' ) . '</p>';
		return $html . '</div>';
	}

	/** [wbw_popular_locations limit="8" columns="4" by="count|popular" level="" style="overlay" title=""] */
	public static function sc_popular( $atts ) {
		$o = WBWLOC_Core::options();
		$a = shortcode_atts( array( 'limit' => 8, 'columns' => $o['columns'], 'by' => 'count', 'level' => '', 'style' => 'overlay', 'title' => '', 'show_count' => 'yes' ), $atts, 'wbw_popular_locations' );
		self::assets();
		$items = array();
		if ( 'count' !== $a['by'] ) {
			$items = WBWLOC_Core::query( array( 'popular' => true, 'level' => $a['level'], 'orderby' => 'order', 'limit' => (int) $a['limit'] ) );
		}
		if ( ! $items ) {
			$items = WBWLOC_Core::query( array( 'level' => $a['level'], 'hide_empty' => true, 'orderby' => 'count' ) );
			if ( '' === $a['level'] ) {
				// Prefer areas over the big cities that contain them, unless only cities have properties.
				$deep = array_values( array_filter( $items, static function ( $d ) { return $d['parent']; } ) );
				$items = count( $deep ) >= min( 4, (int) $a['limit'] ) ? $deep : $items;
			}
			$items = array_slice( $items, 0, (int) $a['limit'] );
		}
		if ( ! $items ) {
			return '';
		}
		$html = '<div class="wbwloc wbwloc-popular">' . ( $a['title'] ? '<h2 class="wbwloc-h">' . esc_html( $a['title'] ) . '</h2>' : '' );
		return $html . self::grid( $items, (int) $a['columns'], sanitize_key( $a['style'] ), self::yes( $a['show_count'] ) ) . '</div>';
	}

	/** [wbw_location_search placeholder=""] */
	public static function sc_search( $atts ) {
		$a = shortcode_atts( array( 'placeholder' => '' ), $atts, 'wbw_location_search' );
		self::assets( true );
		return '<div class="wbwloc wbwloc-searchonly">' . self::search_box( sanitize_text_field( $a['placeholder'] ) ) . '</div>';
	}

	/**
	 * [wbw_location_properties location="slug" per_page="12" columns="3" purpose="" type="" layout="" title=""]
	 * On a location page, location defaults to that location.
	 */
	public static function sc_properties( $atts ) {
		$a = shortcode_atts( array( 'location' => '', 'per_page' => WBWLOC_Core::opt( 'per_page' ), 'columns' => 3, 'purpose' => '', 'type' => '', 'layout' => '', 'title' => '', 'orderby' => '' ), $atts, 'wbw_location_properties' );
		$slug = sanitize_title( $a['location'] );
		if ( ! $slug && is_tax( WBWLOC_Core::TAX ) ) {
			$slug = get_queried_object()->slug;
		}
		if ( ! $slug ) {
			return current_user_can( 'edit_posts' ) ? '<p class="wbwloc-empty">' . esc_html__( 'Add location="slug" to [wbw_location_properties].', 'wbw-property-locations' ) . '</p>' : '';
		}
		self::assets();
		if ( shortcode_exists( 'wbw_property_list' ) ) {
			$sc = '[wbw_property_list location="' . esc_attr( $slug ) . '" per_page="' . (int) $a['per_page'] . '" columns="' . (int) $a['columns'] . '"';
			foreach ( array( 'purpose', 'type', 'layout', 'title', 'orderby' ) as $k ) {
				if ( '' !== $a[ $k ] ) {
					$sc .= ' ' . $k . '="' . esc_attr( sanitize_text_field( $a[ $k ] ) ) . '"';
				}
			}
			return '<div class="wbwloc wbwloc-props">' . do_shortcode( $sc . ']' ) . '</div>';
		}
		return '<div class="wbwloc wbwloc-props">' . ( $a['title'] ? '<h2 class="wbwloc-h">' . esc_html( $a['title'] ) . '</h2>' : '' ) . self::simple_list( $slug, $a ) . '</div>';
	}

	/** Our own property cards, when WBW Property Listings is not active. */
	private static function simple_list( $slug, $a ) {
		if ( ! function_exists( 'wbw_pm_build_query' ) ) {
			return '';
		}
		$page = max( 1, (int) ( $_GET['wbwloc_pg'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$args = wbw_pm_build_query(
			array(
				'location' => $slug,
				'purpose'  => $a['purpose'],
				'type'     => $a['type'],
				'per_page' => max( 1, min( 48, (int) $a['per_page'] ) ),
				'page'     => $page,
			)
		);
		$q = new WP_Query( $args );
		if ( ! $q->have_posts() ) {
			return '<p class="wbwloc-empty">' . esc_html__( 'No properties here yet.', 'wbw-property-locations' ) . '</p>';
		}
		$html = '<div class="wbwloc-pgrid" style="--wbwloc-cols:' . (int) max( 1, min( 4, $a['columns'] ) ) . '">';
		foreach ( $q->posts as $p ) {
			$d    = function_exists( 'wbw_pm_get_property' ) ? wbw_pm_get_property( $p->ID ) : null;
			if ( ! $d ) {
				continue;
			}
			$img  = $d['image_id'] ? wp_get_attachment_image( $d['image_id'], 'medium_large', false, array( 'loading' => 'lazy' ) ) : '<span class="wbwloc-noimg"></span>';
			$fact = array();
			if ( ! empty( $d['bedrooms'] ) ) {
				/* translators: %s: bedrooms */
				$fact[] = sprintf( __( '%s beds', 'wbw-property-locations' ), $d['bedrooms'] );
			}
			if ( ! empty( $d['bathrooms'] ) ) {
				/* translators: %s: bathrooms */
				$fact[] = sprintf( __( '%s baths', 'wbw-property-locations' ), $d['bathrooms'] );
			}
			if ( ! empty( $d['size'] ) ) {
				$fact[] = number_format_i18n( (float) $d['size'] ) . ' ' . ( $d['size_unit'] ?? '' );
			}
			$html .= '<a class="wbwloc-prop" href="' . esc_url( $d['url'] ) . '"><span class="wbwloc-prop-img">' . $img . '</span><span class="wbwloc-prop-b"><strong class="wbwloc-price">' . wp_kses_post( $d['price_html'] ) . '</strong><span class="wbwloc-prop-t">' . esc_html( $d['title'] ) . '</span><span class="wbwloc-prop-l">' . self::icon( 'pin' ) . esc_html( $d['location'] ) . '</span>' . ( $fact ? '<span class="wbwloc-prop-f">' . esc_html( implode( ' · ', $fact ) ) . '</span>' : '' ) . '</span></a>';
		}
		$html .= '</div>';
		if ( $q->max_num_pages > 1 ) {
			$html .= '<nav class="wbwloc-pages">' . paginate_links(
				array(
					'base'    => esc_url_raw( add_query_arg( 'wbwloc_pg', '%#%' ) ),
					'format'  => '',
					'current' => $page,
					'total'   => (int) $q->max_num_pages,
				)
			) . '</nav>';
		}
		return $html;
	}

	/** [wbw_location_page location="slug"] – the full landing page anywhere. */
	public static function sc_page( $atts ) {
		$a    = shortcode_atts( array( 'location' => '' ), $atts, 'wbw_location_page' );
		$term = $a['location'] ? get_term_by( 'slug', sanitize_title( $a['location'] ), WBWLOC_Core::TAX ) : ( is_tax( WBWLOC_Core::TAX ) ? get_queried_object() : null );
		return $term ? self::landing( $term ) : '';
	}

	/* ------------------------------------------------------------ landing page */

	/** Search results URL of WBW Property Search and Filter, or the location page itself. */
	public static function search_url( $slug, $purpose = '' ) {
		$o    = get_option( 'wbwps_settings', array() );
		$page = is_array( $o ) && ! empty( $o['results_page'] ) ? get_permalink( (int) $o['results_page'] ) : '';
		if ( $page ) {
			return add_query_arg( array_filter( array( 'location' => $slug, 'purpose' => $purpose ) ), $page );
		}
		$link = get_term_link( $slug, WBWLOC_Core::TAX );
		if ( is_wp_error( $link ) ) {
			return '';
		}
		return $purpose ? add_query_arg( 'wbwloc_purpose', $purpose, $link ) : $link;
	}

	private static function purpose_slug( $kind ) {
		foreach ( (array) get_terms( array( 'taxonomy' => 'wbw_property_purpose', 'hide_empty' => false ) ) as $t ) {
			if ( is_object( $t ) && preg_match( 'rent' === $kind ? '/rent/' : '/sale|sell|buy/', $t->slug ) ) {
				return $t->slug;
			}
		}
		return '';
	}

	public static function landing( $term ) {
		$d = WBWLOC_Core::get( $term );
		if ( ! $d ) {
			return '';
		}
		self::assets( true );
		$o        = WBWLOC_Core::options();
		$sections = (array) $o['sections'];
		$st       = WBWLOC_Core::stats( $d['id'] );
		$purpose  = isset( $_GET['wbwloc_purpose'] ) ? sanitize_title( wp_unslash( $_GET['wbwloc_purpose'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		ob_start();
		?>
		<div class="wbwloc wbwloc-landing">
			<header class="wbwloc-hero<?php echo $d['image_url'] ? ' has-img' : ''; ?>"<?php echo $d['image_url'] ? ' style="--wbwloc-bg:url(' . esc_url( $d['image_url'] ) . ')"' : ''; ?>>
				<div class="wbwloc-hero-in">
					<nav class="wbwloc-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'wbw-property-locations' ); ?>">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'wbw-property-locations' ); ?></a>
						<?php foreach ( $d['path'] as $p ) : ?><span aria-hidden="true">›</span><a href="<?php echo esc_url( is_wp_error( $p['url'] ) ? '' : $p['url'] ); ?>"><?php echo esc_html( $p['name'] ); ?></a><?php endforeach; ?>
						<span aria-hidden="true">›</span><span aria-current="page"><?php echo esc_html( $d['name'] ); ?></span>
					</nav>
					<span class="wbwloc-level"><?php echo self::icon( 'pin' ) . esc_html( $d['level_label'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<h1 class="wbwloc-title"><?php echo esc_html( $d['name'] ); ?></h1>
					<?php if ( $d['tagline'] ) : ?><p class="wbwloc-tagline"><?php echo esc_html( $d['tagline'] ); ?></p><?php endif; ?>
					<div class="wbwloc-actions">
						<?php
						$sale = self::purpose_slug( 'sale' );
						$rent = self::purpose_slug( 'rent' );
						if ( $st['sale'] && $sale ) {
							/* translators: %s: number */
							echo '<a class="wbwloc-btn" href="' . esc_url( self::search_url( $d['slug'], $sale ) ) . '">' . esc_html( sprintf( __( 'For sale (%s)', 'wbw-property-locations' ), number_format_i18n( $st['sale'] ) ) ) . '</a>';
						}
						if ( $st['rent'] && $rent ) {
							/* translators: %s: number */
							echo '<a class="wbwloc-btn" href="' . esc_url( self::search_url( $d['slug'], $rent ) ) . '">' . esc_html( sprintf( __( 'For rent (%s)', 'wbw-property-locations' ), number_format_i18n( $st['rent'] ) ) ) . '</a>';
						}
						?>
					</div>
				</div>
			</header>

			<?php if ( in_array( 'stats', $sections, true ) ) : ?>
			<div class="wbwloc-stats">
				<div><?php echo self::icon( 'home' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><strong><?php echo esc_html( number_format_i18n( $st['total'] ) ); ?></strong><span><?php esc_html_e( 'Properties', 'wbw-property-locations' ); ?></span></div>
				<div><?php echo self::icon( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><strong><?php echo esc_html( number_format_i18n( $st['sale'] ) ); ?></strong><span><?php esc_html_e( 'For sale', 'wbw-property-locations' ); ?></span></div>
				<div><?php echo self::icon( 'key' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><strong><?php echo esc_html( number_format_i18n( $st['rent'] ) ); ?></strong><span><?php esc_html_e( 'For rent', 'wbw-property-locations' ); ?></span></div>
				<?php if ( $st['from'] ) : ?><div><?php echo self::icon( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><strong><?php echo esc_html( $st['from'] ); ?></strong><span><?php esc_html_e( 'Homes for sale from', 'wbw-property-locations' ); ?></span></div><?php endif; ?>
				<?php if ( $st['children'] ) : ?><div><?php echo self::icon( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><strong><?php echo (int) $st['children']; ?></strong><span><?php echo esc_html( WBWLOC_Core::level_label( min( 4, $d['level'] + 1 ) ) ); ?></span></div><?php endif; ?>
			</div>
			<?php endif; ?>

			<?php if ( trim( $d['description'] ) ) : ?>
			<section class="wbwloc-about"><h2 class="wbwloc-h"><?php /* translators: %s: location */ echo esc_html( sprintf( __( 'About %s', 'wbw-property-locations' ), $d['name'] ) ); ?></h2><?php echo wp_kses_post( wpautop( $d['description'] ) ); ?></section>
			<?php endif; ?>

			<?php
			if ( in_array( 'children', $sections, true ) ) {
				$kids = WBWLOC_Core::query( array( 'parent' => $d['id'], 'hide_empty' => (bool) $o['hide_empty'] ) );
				if ( $kids ) {
					/* translators: 1: level name, 2: location */
					echo '<section class="wbwloc-children"><h2 class="wbwloc-h">' . esc_html( sprintf( __( '%1$s in %2$s', 'wbw-property-locations' ), WBWLOC_Core::level_label( min( 4, $d['level'] + 1 ) ), $d['name'] ) ) . '</h2>' . self::grid( $kids, (int) $o['columns'], '', (bool) $o['show_count'] ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
			}
			if ( in_array( 'properties', $sections, true ) ) {
				/* translators: %s: location */
				echo '<section class="wbwloc-section"><h2 class="wbwloc-h">' . esc_html( sprintf( __( 'Properties in %s', 'wbw-property-locations' ), $d['name'] ) ) . '</h2>' . self::sc_properties( array( 'location' => $d['slug'], 'purpose' => $purpose ) ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			if ( in_array( 'map', $sections, true ) ) {
				$map = '';
				if ( shortcode_exists( 'wbw_property_map' ) && $st['total'] ) {
					$map = do_shortcode( '[wbw_property_map location="' . esc_attr( $d['slug'] ) . '" height="440"' . ( $d['lat'] ? ' lat="' . esc_attr( $d['lat'] ) . '" lng="' . esc_attr( $d['lng'] ) . '"' : '' ) . ( $d['zoom'] ? ' zoom="' . (int) $d['zoom'] . '"' : '' ) . ']' );
				} elseif ( null !== $d['lat'] && null !== $d['lng'] ) {
					$z    = $d['zoom'] ? $d['zoom'] : 14;
					$dd   = 0.6 / pow( 2, $z - 10 );
					$bbox = ( $d['lng'] - $dd * 1.6 ) . ',' . ( $d['lat'] - $dd ) . ',' . ( $d['lng'] + $dd * 1.6 ) . ',' . ( $d['lat'] + $dd );
					/* translators: %s: location */
					$map = '<iframe class="wbwloc-osm" title="' . esc_attr( sprintf( __( 'Map of %s', 'wbw-property-locations' ), $d['name'] ) ) . '" loading="lazy" src="' . esc_url( 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode( $bbox ) . '&layer=mapnik&marker=' . rawurlencode( $d['lat'] . ',' . $d['lng'] ) ) . '"></iframe>';
				}
				if ( $map ) {
					/* translators: %s: location */
					echo '<section class="wbwloc-section wbwloc-mapwrap"><h2 class="wbwloc-h">' . esc_html( sprintf( __( '%s on the map', 'wbw-property-locations' ), $d['name'] ) ) . '</h2>' . $map . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
			}
			if ( in_array( 'nearby', $sections, true ) && $d['parent'] ) {
				$near = array_values( array_filter( WBWLOC_Core::query( array( 'parent' => $d['parent'], 'hide_empty' => (bool) $o['hide_empty'], 'orderby' => 'count', 'limit' => 13 ) ), static function ( $x ) use ( $d ) { return $x['id'] !== $d['id']; } ) );
				if ( $near ) {
					echo '<section class="wbwloc-section"><h2 class="wbwloc-h">' . esc_html__( 'Nearby locations', 'wbw-property-locations' ) . '</h2><div class="wbwloc-chips">';
					foreach ( array_slice( $near, 0, 12 ) as $n ) {
						echo '<a href="' . esc_url( $n['url'] ) . '">' . esc_html( $n['name'] ) . ( $o['show_count'] ? ' <span>' . (int) $n['count'] . '</span>' : '' ) . '</a>';
					}
					echo '</div></section>';
				}
			}
			do_action( 'wbwloc_after_landing', $d );
			?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/** Our location page instead of the theme's archive, when chosen in the settings. */
	public static function template( $template ) {
		if ( is_tax( WBWLOC_Core::TAX ) && 'plugin' === WBWLOC_Core::opt( 'landing' ) && ! is_feed() ) {
			$own = locate_template( array( 'wbw/location.php' ) );
			return $own ? $own : WBWLOC_DIR . 'templates/location.php';
		}
		return $template;
	}

	/* ------------------------------------------------------------ SEO (only when WBW Real Estate SEO is not active) */

	private static function seo_on() {
		return is_tax( WBWLOC_Core::TAX ) && WBWLOC_Core::opt( 'seo' ) && ! defined( 'WBWSEO_VERSION' ) && ! defined( 'WPSEO_VERSION' ) && ! defined( 'RANK_MATH_VERSION' );
	}

	public static function title( $parts ) {
		if ( ! self::seo_on() ) {
			return $parts;
		}
		$t   = get_queried_object();
		$own = (string) get_term_meta( $t->term_id, 'wbwloc_seo_title', true );
		/* translators: %s: location, for example "Gulshan, Dhaka" */
		$parts['title'] = $own ? $own : sprintf( __( 'Properties in %s', 'wbw-property-locations' ), WBWLOC_Core::full_name( $t->term_id ) );
		return $parts;
	}

	public static function head() {
		if ( ! self::seo_on() ) {
			return;
		}
		$t    = get_queried_object();
		$desc = (string) get_term_meta( $t->term_id, 'wbwloc_seo_desc', true );
		if ( ! $desc ) {
			$n    = WBWLOC_Core::count( $t->term_id );
			$desc = $t->description ? wp_trim_words( wp_strip_all_tags( $t->description ), 28, '…' ) : sprintf(
				/* translators: 1: number, 2: location */
				__( 'Browse %1$s for sale and rent in %2$s: prices, photos, areas and a map.', 'wbw-property-locations' ),
				self::count_text( $n ),
				WBWLOC_Core::full_name( $t->term_id )
			);
		}
		$img = WBWLOC_Core::image_url( $t->term_id, 'large' );
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		echo '<meta property="og:type" content="website"><meta property="og:title" content="' . esc_attr( wp_get_document_title() ) . '"><meta property="og:description" content="' . esc_attr( $desc ) . '"><meta property="og:url" content="' . esc_url( get_term_link( $t ) ) . '">' . "\n";
		if ( $img ) {
			echo '<meta property="og:image" content="' . esc_url( $img ) . '"><meta name="twitter:card" content="summary_large_image">' . "\n";
		}
	}
}
