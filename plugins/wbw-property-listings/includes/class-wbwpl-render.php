<?php
/**
 * Property cards and listing layouts. Other WBW plugins (Search and Filter,
 * Details Pro "similar properties") use wbw_pl_render_card() for the same look.
 *
 * @package WBWPropertyListings
 */

defined( 'ABSPATH' ) || exit;

class WBWPL_Render {

	const OPTION = 'wbwpl_settings';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
	}

	/* ------------------------------------------------------------ options */

	public static function elements() {
		return array(
			'image'     => __( 'Image', 'wbw-property-listings' ),
			'badges'    => __( 'Featured / Verified / New badges', 'wbw-property-listings' ),
			'purpose'   => __( 'Sale / Rent label', 'wbw-property-listings' ),
			'photos'    => __( 'Photo count', 'wbw-property-listings' ),
			'price'     => __( 'Price', 'wbw-property-listings' ),
			'title'     => __( 'Title', 'wbw-property-listings' ),
			'location'  => __( 'Location', 'wbw-property-listings' ),
			'facts'     => __( 'Beds, baths and area', 'wbw-property-listings' ),
			'type'      => __( 'Property type', 'wbw-property-listings' ),
			'code'      => __( 'Property ID', 'wbw-property-listings' ),
			'excerpt'   => __( 'Short description (list layout)', 'wbw-property-listings' ),
			'agent'     => __( 'Agent name and photo', 'wbw-property-listings' ),
			'whatsapp'  => __( 'WhatsApp button', 'wbw-property-listings' ),
			'call'      => __( 'Call button', 'wbw-property-listings' ),
			'share'     => __( 'Share button', 'wbw-property-listings' ),
			'quickview' => __( 'Quick view button', 'wbw-property-listings' ),
			'details'   => __( 'View Details button', 'wbw-property-listings' ),
		);
	}

	public static function layouts() {
		return array(
			'grid'     => __( 'Grid', 'wbw-property-listings' ),
			'list'     => __( 'List', 'wbw-property-listings' ),
			'masonry'  => __( 'Masonry', 'wbw-property-listings' ),
			'carousel' => __( 'Carousel', 'wbw-property-listings' ),
			'featured' => __( 'Featured (one big + grid)', 'wbw-property-listings' ),
			'compact'  => __( 'Compact', 'wbw-property-listings' ),
		);
	}

	public static function defaults() {
		return array(
			'layout'      => 'grid',
			'columns'     => 3,
			'per_page'    => 9,
			'pagination'  => 'numbers',
			'sorting'     => 1,
			'featured_first' => 1,
			'empty'       => __( 'No properties match your search. Try removing a filter.', 'wbw-property-listings' ),
			'details_text' => __( 'View Details', 'wbw-property-listings' ),
			'elements'    => array( 'image', 'badges', 'purpose', 'photos', 'price', 'title', 'location', 'facts', 'type', 'code', 'excerpt', 'agent', 'whatsapp', 'call', 'share', 'quickview', 'details' ),
			'accent'      => '',
			'price_color' => '',
			'card_bg'     => '#ffffff',
			'text_color'  => '#1f2933',
			'btn_bg'      => '',
			'btn_text'    => '#ffffff',
			'badge_bg'    => '#f0b429',
			'radius'      => 14,
			'ratio'       => '4/3',
			'hover'       => 'lift',
			'shadow'      => 'soft',
			'gap'         => 24,
			'title_size'  => 17,
			'new_days'    => 14,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		if ( ! is_array( $o['elements'] ) ) {
			$o['elements'] = self::defaults()['elements'];
		}
		return $o;
	}

	public static function accent() {
		$o = self::options();
		if ( $o['accent'] ) {
			return $o['accent'];
		}
		return function_exists( 'wbw_pm_options' ) ? wbw_pm_options()['accent'] : '#0e7c66';
	}

	public static function css_vars() {
		$o      = self::options();
		$accent = self::accent();
		$shadow = array(
			'none'   => 'none',
			'soft'   => '0 10px 30px -18px rgba(15,42,61,.35)',
			'strong' => '0 18px 40px -16px rgba(15,42,61,.45)',
		);
		return sprintf(
			'--wbw-pl-accent:%1$s;--wbw-pl-price:%2$s;--wbw-pl-card:%3$s;--wbw-pl-text:%4$s;--wbw-pl-btn:%5$s;--wbw-pl-btn-text:%6$s;--wbw-pl-badge:%7$s;--wbw-pl-radius:%8$dpx;--wbw-pl-ratio:%9$s;--wbw-pl-shadow:%10$s;--wbw-pl-gap:%11$dpx;--wbw-pl-title:%12$dpx',
			esc_attr( $accent ),
			esc_attr( $o['price_color'] ? $o['price_color'] : $accent ),
			esc_attr( $o['card_bg'] ),
			esc_attr( $o['text_color'] ),
			esc_attr( $o['btn_bg'] ? $o['btn_bg'] : $accent ),
			esc_attr( $o['btn_text'] ),
			esc_attr( $o['badge_bg'] ),
			(int) $o['radius'],
			esc_attr( $o['ratio'] ),
			esc_attr( $shadow[ $o['shadow'] ] ?? $shadow['soft'] ),
			(int) $o['gap'],
			(int) $o['title_size']
		);
	}

	/* ------------------------------------------------------------ assets */

	public static function register_assets() {
		wp_register_style( 'wbwpl', WBWPL_URL . 'assets/listings.css', array(), WBWPL_VERSION );
		wp_add_inline_style( 'wbwpl', '.wbw-pl{' . self::css_vars() . '}' );
		wp_register_script( 'wbwpl', WBWPL_URL . 'assets/listings.js', array(), WBWPL_VERSION, true );
		wp_localize_script(
			'wbwpl',
			'WBWPL',
			array(
				'rest'     => esc_url_raw( rest_url( 'wbw-pl/v1/' ) ),
				'licensed' => wbwpl_licensed(),
				'i18n'     => array(
					'copied'  => __( 'Link copied!', 'wbw-property-listings' ),
					'loading' => __( 'Loading…', 'wbw-property-listings' ),
					'close'   => __( 'Close', 'wbw-property-listings' ),
					'error'   => __( 'Could not load. Please try again.', 'wbw-property-listings' ),
				),
			)
		);
	}

	public static function enqueue() {
		if ( ! wp_style_is( 'wbwpl', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_style( 'wbwpl' );
		wp_enqueue_script( 'wbwpl' );
	}

	/* ------------------------------------------------------------ register */

	public static function register() {
		// Replace the basic Manager shortcode with the full Listings version.
		remove_shortcode( 'wbw_property_list' );
		add_shortcode( 'wbw_property_list', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'wbw_property_listings', array( __CLASS__, 'shortcode' ) );
	}

	public static function rest() {
		register_rest_route(
			'wbw-pl/v1',
			'/list',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_list' ),
				'args'                => array(
					'atts' => array( 'type' => 'string', 'required' => true ),
					'page' => array( 'type' => 'integer', 'default' => 1 ),
					'orderby' => array( 'type' => 'string', 'default' => '' ),
				),
			)
		);
		register_rest_route(
			'wbw-pl/v1',
			'/quick/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_quick' ),
			)
		);
	}

	/* ------------------------------------------------------------ shortcode */

	public static function shortcode_defaults() {
		$o = self::options();
		return array(
			'layout'     => $o['layout'],
			'columns'    => $o['columns'],
			'per_page'   => $o['per_page'],
			'pagination' => $o['pagination'],
			'sorting'    => $o['sorting'] ? 'yes' : 'no',
			'type'       => '',
			'purpose'    => '',
			'status'     => '',
			'location'   => '',
			'amenities'  => '',
			'featured'   => '',
			'verified'   => '',
			'orderby'    => $o['featured_first'] ? 'featured' : 'newest',
			'ids'        => '',
			'exclude'    => '',
			'title'      => '',
		);
	}

	/** Clean the shortcode attributes; without the key only the grid layout is used. */
	public static function clean_atts( $atts ) {
		$a = shortcode_atts( self::shortcode_defaults(), $atts, 'wbw_property_list' );
		$a['layout']     = isset( self::layouts()[ $a['layout'] ] ) ? $a['layout'] : 'grid';
		$a['columns']    = max( 1, min( 4, (int) $a['columns'] ) );
		$a['per_page']   = max( 1, min( 48, (int) $a['per_page'] ) );
		$a['pagination'] = in_array( $a['pagination'], array( 'numbers', 'loadmore', 'none' ), true ) ? $a['pagination'] : 'numbers';
		foreach ( array( 'type', 'purpose', 'status', 'location', 'amenities', 'orderby' ) as $k ) {
			$a[ $k ] = sanitize_text_field( (string) $a[ $k ] );
		}
		$a['ids']     = sanitize_text_field( (string) $a['ids'] );
		$a['exclude'] = sanitize_text_field( (string) $a['exclude'] );
		$a['title']   = sanitize_text_field( (string) $a['title'] );
		if ( ! wbwpl_licensed() ) {
			$a['layout'] = 'grid';
			if ( 'loadmore' === $a['pagination'] ) {
				$a['pagination'] = 'numbers';
			}
		}
		if ( 'carousel' === $a['layout'] ) {
			$a['pagination'] = 'none';
			$a['sorting']    = 'no';
		}
		return $a;
	}

	public static function shortcode( $atts ) {
		if ( ! function_exists( 'wbw_pm_build_query' ) ) {
			return current_user_can( 'activate_plugins' ) ? '<p class="wbw-pl-notice">' . esc_html__( 'WBW Property Listings needs the free WBW Property Manager plugin.', 'wbw-property-listings' ) . '</p>' : '';
		}
		self::enqueue();
		$a       = self::clean_atts( is_array( $atts ) ? $atts : array() );
		$uid     = 'wbw-pl-' . wp_unique_id();
		$page    = max( 1, (int) ( $_GET[ 'wbw_pl_page' ] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$orderby = isset( $_GET['wbw_sort'] ) ? sanitize_key( wp_unslash( $_GET['wbw_sort'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$res     = self::results( $a, $page, $orderby );
		$json    = wp_json_encode( $a );
		ob_start();
		?>
		<div id="<?php echo esc_attr( $uid ); ?>" class="wbw-pl wbw-pl-layout-<?php echo esc_attr( $a['layout'] ); ?> wbw-pl-hover-<?php echo esc_attr( self::options()['hover'] ); ?>" data-atts="<?php echo esc_attr( $json ); ?>" data-page="<?php echo (int) $page; ?>" data-pages="<?php echo (int) $res['pages']; ?>" style="--wbw-pl-cols:<?php echo (int) $a['columns']; ?>">
			<?php if ( $a['title'] ) : ?><h2 class="wbw-pl-heading"><?php echo esc_html( $a['title'] ); ?></h2><?php endif; ?>
			<?php if ( 'yes' === $a['sorting'] && $res['found'] ) : ?>
				<?php echo self::sort_bar( $res, $a, $page, $orderby ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php endif; ?>
			<?php if ( 'carousel' === $a['layout'] ) : ?>
				<div class="wbw-pl-carousel">
					<button type="button" class="wbw-pl-nav wbw-pl-prev" aria-label="<?php esc_attr_e( 'Previous', 'wbw-property-listings' ); ?>">‹</button>
					<div class="wbw-pl-items" tabindex="0"><?php echo $res['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<button type="button" class="wbw-pl-nav wbw-pl-next" aria-label="<?php esc_attr_e( 'Next', 'wbw-property-listings' ); ?>">›</button>
				</div>
			<?php else : ?>
				<div class="wbw-pl-items" aria-live="polite"><?php echo $res['html']; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
			<?php endif; ?>
			<?php echo self::pager( $a, $page, $res['pages'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function sort_options() {
		return array(
			'featured'   => __( 'Featured first', 'wbw-property-listings' ),
			'newest'     => __( 'Newest', 'wbw-property-listings' ),
			'oldest'     => __( 'Oldest', 'wbw-property-listings' ),
			'price_asc'  => __( 'Price: low to high', 'wbw-property-listings' ),
			'price_desc' => __( 'Price: high to low', 'wbw-property-listings' ),
			'size'       => __( 'Largest area', 'wbw-property-listings' ),
			'popular'    => __( 'Most popular', 'wbw-property-listings' ),
		);
	}

	private static function sort_bar( $res, $a, $page, $orderby ) {
		$current = $orderby ? $orderby : $a['orderby'];
		$from    = ( $page - 1 ) * $a['per_page'] + 1;
		$to      = min( $res['found'], $from + $res['count'] - 1 );
		$html    = '<div class="wbw-pl-bar"><span class="wbw-pl-count">' . esc_html( sprintf( /* translators: 1: first, 2: last, 3: total */ __( 'Showing %1$d–%2$d of %3$d properties', 'wbw-property-listings' ), $from, $to, $res['found'] ) ) . '</span>';
		$html   .= '<form class="wbw-pl-sort" method="get"><label><span>' . esc_html__( 'Sort by', 'wbw-property-listings' ) . '</span> <select name="wbw_sort">';
		foreach ( self::sort_options() as $k => $l ) {
			$html .= '<option value="' . esc_attr( $k ) . '" ' . selected( $current, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		$html .= '</select></label>';
		foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification -- keeps other query args on reload.
			if ( is_string( $v ) && ! in_array( $k, array( 'wbw_sort', 'wbw_pl_page' ), true ) ) {
				$html .= '<input type="hidden" name="' . esc_attr( sanitize_key( $k ) ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $v ) ) ) . '">';
			}
		}
		$html .= '<noscript><button type="submit">' . esc_html__( 'Sort', 'wbw-property-listings' ) . '</button></noscript></form></div>';
		return $html;
	}

	private static function pager( $a, $page, $pages ) {
		if ( 'none' === $a['pagination'] || $pages < 2 ) {
			return '';
		}
		if ( 'loadmore' === $a['pagination'] ) {
			return '<div class="wbw-pl-more-wrap"' . ( $page >= $pages ? ' hidden' : '' ) . '><button type="button" class="wbw-pl-more">' . esc_html__( 'Load more properties', 'wbw-property-listings' ) . '</button></div>';
		}
		$links = paginate_links(
			array(
				'base'      => esc_url_raw( add_query_arg( 'wbw_pl_page', '%#%' ) ),
				'format'    => '',
				'current'   => $page,
				'total'     => $pages,
				'type'      => 'array',
				'prev_text' => '‹',
				'next_text' => '›',
			)
		);
		return $links ? '<nav class="wbw-pl-pages" aria-label="' . esc_attr__( 'Property pages', 'wbw-property-listings' ) . '">' . implode( '', $links ) . '</nav>' : '';
	}

	/**
	 * Run the query and render the cards.
	 *
	 * @return array html, found, pages, count
	 */
	public static function results( $a, $page = 1, $orderby = '', $extra = array() ) {
		$filters = array_merge(
			$a,
			array(
				'page'    => $page,
				'orderby' => $orderby && isset( self::sort_options()[ $orderby ] ) ? $orderby : $a['orderby'],
			),
			$extra
		);
		$q    = new WP_Query( wbw_pm_build_query( $filters ) );
		$html = '';
		foreach ( $q->posts as $i => $p ) {
			$html .= self::card( $p->ID, array( 'layout' => $a['layout'], 'index' => $i + ( $page - 1 ) * (int) $a['per_page'] ) );
		}
		if ( ! $q->posts ) {
			$html = '<div class="wbw-pl-empty"><span aria-hidden="true">🏠</span><p>' . esc_html( self::options()['empty'] ) . '</p></div>';
		}
		return array(
			'html'  => $html,
			'found' => (int) $q->found_posts,
			'pages' => (int) $q->max_num_pages,
			'count' => count( $q->posts ),
		);
	}

	public static function rest_list( WP_REST_Request $r ) {
		if ( ! function_exists( 'wbw_pm_build_query' ) ) {
			return new WP_Error( 'wbw_pl_missing', 'WBW Property Manager is not active', array( 'status' => 503 ) );
		}
		$atts = json_decode( (string) $r['atts'], true );
		$a    = self::clean_atts( is_array( $atts ) ? $atts : array() );
		$res  = self::results( $a, max( 1, (int) $r['page'] ), sanitize_key( (string) $r['orderby'] ) );
		return rest_ensure_response( $res );
	}

	/* ------------------------------------------------------------ icons */

	public static function icon( $name ) {
		$p = array(
			'pin'   => '<path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.6"/>',
			'bed'   => '<path d="M3 18V7M21 18v-5a3 3 0 0 0-3-3H10v8M3 14h18M6.5 11.5a1.5 1.5 0 1 0 0-.01"/>',
			'bath'  => '<path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4v-3zM6 12V6a2 2 0 0 1 4 0M7 19l-1 2M17 19l1 2"/>',
			'area'  => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
			'phone' => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
			'wa'    => '<path d="M3.5 20.5l1.3-4.6A8.5 8.5 0 1 1 8 19.3l-4.5 1.2z"/><path d="M9 8.6c.3 2.6 3 5.3 5.6 5.6l1-1.3-1.8-1-.8.8c-.9-.4-1.9-1.4-2.3-2.3l.8-.8-1-1.8-1.5.8z"/>',
			'share' => '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.4M8.2 13.2l7.6 4.4"/>',
			'eye'   => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
			'cam'   => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
			'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
			'star'  => '<path d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8-5.2-2.8-5.2 2.8 1-5.8L3.5 9.7l5.9-.8z"/>',
			'car'   => '<path d="M5 16V11l2-5h10l2 5v5M3 16h18v3H3zM7 11h10"/>',
		);
		return '<svg class="wbw-pl-i" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $p[ $name ] ?? '' ) . '</svg>';
	}

	/* ------------------------------------------------------------ card */

	/** Settings preview shows every element so the owner can switch them live. */
	public static $force_all = false;

	public static function has( $el ) {
		if ( self::$force_all ) {
			return true;
		}
		$o = self::options();
		if ( 'quickview' === $el && ! wbwpl_licensed() ) {
			return false;
		}
		return in_array( $el, (array) $o['elements'], true );
	}

	public static function wa_link( $number, $text ) {
		$n = preg_replace( '/\D/', '', (string) $number );
		return $n ? 'https://wa.me/' . $n . '?text=' . rawurlencode( $text ) : '';
	}

	/** One property card. $args: layout. */
	public static function card( $id, $args = array() ) {
		if ( ! function_exists( 'wbw_pm_get_property' ) ) {
			return '';
		}
		$d = wbw_pm_get_property( $id );
		if ( ! $d ) {
			return '';
		}
		$o      = self::options();
		$layout = $args['layout'] ?? 'grid';
		$is_new = ( time() - (int) $d['date'] ) < (int) $o['new_days'] * DAY_IN_SECONDS;
		$cls    = array( 'wbw-pl-card' );
		if ( $d['featured'] ) {
			$cls[] = 'is-featured';
		}
		if ( $d['is_closed'] ) {
			$cls[] = 'is-closed';
		}
		$size  = 'featured' === $layout && 0 === (int) ( $args['index'] ?? 1 ) ? 'large' : ( 'compact' === $layout ? 'thumbnail' : 'medium_large' );
		$facts = array();
		if ( '' !== (string) $d['bedrooms'] ) {
			$facts[] = array( 'bed', $d['bedrooms'], _n( 'Bed', 'Beds', (int) $d['bedrooms'], 'wbw-property-listings' ) );
		}
		if ( '' !== (string) $d['bathrooms'] ) {
			$facts[] = array( 'bath', $d['bathrooms'], _n( 'Bath', 'Baths', (int) $d['bathrooms'], 'wbw-property-listings' ) );
		}
		if ( '' !== (string) $d['size'] ) {
			$facts[] = array( 'area', wbw_pm_number( $d['size'] ), $d['size_unit'] );
		} elseif ( '' !== (string) $d['land_size'] ) {
			$facts[] = array( 'area', wbw_pm_number( $d['land_size'], 2 ), $d['land_unit'] );
		}
		$wa_text = sprintf( /* translators: 1: property title, 2: ID, 3: url */ __( 'Hi, I am interested in "%1$s" (%2$s): %3$s', 'wbw-property-listings' ), $d['title'], $d['code'], $d['url'] );
		ob_start();
		?>
		<article class="<?php echo esc_attr( implode( ' ', $cls ) ); ?>" data-id="<?php echo (int) $id; ?>">
			<?php if ( self::has( 'image' ) ) : ?>
			<div class="wbw-pl-media">
				<a href="<?php echo esc_url( $d['url'] ); ?>" class="wbw-pl-img" tabindex="-1" aria-hidden="true">
					<?php echo $d['image_id'] ? wp_get_attachment_image( $d['image_id'], $size, false, array( 'loading' => 'lazy', 'alt' => esc_attr( $d['title'] ) ) ) : '<span class="wbw-pl-ph">' . self::icon( 'cam' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</a>
				<?php if ( self::has( 'badges' ) ) : ?>
					<div class="wbw-pl-badges">
						<?php if ( $d['featured'] ) : ?><span class="wbw-pl-b wbw-pl-b-feat"><?php echo self::icon( 'star' ); esc_html_e( 'Featured', 'wbw-property-listings' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
						<?php if ( $d['verified'] ) : ?><span class="wbw-pl-b wbw-pl-b-ver"><?php echo self::icon( 'check' ); esc_html_e( 'Verified', 'wbw-property-listings' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
						<?php if ( $is_new && ! $d['is_closed'] ) : ?><span class="wbw-pl-b wbw-pl-b-new"><?php esc_html_e( 'New', 'wbw-property-listings' ); ?></span><?php endif; ?>
					</div>
				<?php endif; ?>
				<?php if ( self::has( 'purpose' ) && $d['purpose'] ) : ?><span class="wbw-pl-purpose"><?php echo esc_html( $d['purpose'] ); ?></span><?php endif; ?>
				<?php if ( $d['is_closed'] ) : ?><span class="wbw-pl-closed"><?php echo esc_html( $d['status'] ); ?></span><?php endif; ?>
				<?php if ( self::has( 'photos' ) && count( $d['gallery_all'] ) > 1 ) : ?><span class="wbw-pl-photos"><?php echo self::icon( 'cam' ) . (int) count( $d['gallery_all'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
				<?php if ( self::has( 'quickview' ) ) : ?><button type="button" class="wbw-pl-qv" data-id="<?php echo (int) $id; ?>"><?php echo self::icon( 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'Quick view', 'wbw-property-listings' ); ?></span></button><?php endif; ?>
			</div>
			<?php endif; ?>
			<div class="wbw-pl-body">
				<?php if ( self::has( 'price' ) && $d['price_html'] ) : ?><div class="wbw-pl-price"><?php echo esc_html( $d['price_html'] ); ?></div><?php endif; ?>
				<?php if ( self::has( 'title' ) ) : ?><h3 class="wbw-pl-title"><a href="<?php echo esc_url( $d['url'] ); ?>"><?php echo esc_html( $d['title'] ); ?></a></h3><?php endif; ?>
				<?php if ( self::has( 'location' ) && $d['location'] ) : ?><p class="wbw-pl-loc"><?php echo self::icon( 'pin' ) . esc_html( $d['location'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
				<?php if ( self::has( 'excerpt' ) && in_array( $layout, array( 'list', 'featured' ), true ) && $d['excerpt'] && ( 'list' === $layout || 0 === (int) ( $args['index'] ?? 1 ) ) ) : ?><p class="wbw-pl-excerpt"><?php echo esc_html( wp_trim_words( $d['excerpt'], 26 ) ); ?></p><?php endif; ?>
				<?php if ( self::has( 'facts' ) && $facts ) : ?>
					<ul class="wbw-pl-facts">
						<?php foreach ( $facts as $f ) : ?><li><?php echo self::icon( $f[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><strong><?php echo esc_html( $f[1] ); ?></strong> <span><?php echo esc_html( $f[2] ); ?></span></li><?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ( ( self::has( 'type' ) && $d['type'] ) || ( self::has( 'code' ) && $d['code'] ) ) : ?>
					<p class="wbw-pl-meta"><?php echo esc_html( implode( ' · ', array_filter( array( self::has( 'type' ) ? $d['type'] : '', self::has( 'code' ) && $d['code'] ? sprintf( /* translators: %s: property ID */ __( 'ID %s', 'wbw-property-listings' ), $d['code'] ) : '' ) ) ) ); ?></p>
				<?php endif; ?>
				<?php do_action( 'wbw_pl_card_after_body', $id, $d ); ?>
				<div class="wbw-pl-foot">
					<?php if ( self::has( 'agent' ) && $d['agent_name'] ) : ?>
						<span class="wbw-pl-agent"><?php echo $d['agent_photo'] ? wp_get_attachment_image( (int) $d['agent_photo'], array( 32, 32 ), false, array( 'loading' => 'lazy' ) ) : '<span class="wbw-pl-av">' . esc_html( mb_substr( $d['agent_name'], 0, 1 ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $d['agent_name'] ); ?></span></span>
					<?php endif; ?>
					<span class="wbw-pl-acts">
						<?php do_action( 'wbw_pl_card_actions', $id, $d ); ?>
						<?php if ( self::has( 'whatsapp' ) && $d['agent_whatsapp'] ) : ?><a class="wbw-pl-ic wbw-pl-wa" href="<?php echo esc_url( self::wa_link( $d['agent_whatsapp'], $wa_text ) ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'WhatsApp', 'wbw-property-listings' ); ?>" data-wbw-track="whatsapp"><?php echo self::icon( 'wa' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a><?php endif; ?>
						<?php if ( self::has( 'call' ) && $d['agent_phone'] ) : ?><a class="wbw-pl-ic" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $d['agent_phone'] ) ); ?>" aria-label="<?php esc_attr_e( 'Call', 'wbw-property-listings' ); ?>" data-wbw-track="call"><?php echo self::icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a><?php endif; ?>
						<?php if ( self::has( 'share' ) ) : ?><button type="button" class="wbw-pl-ic wbw-pl-share" data-url="<?php echo esc_url( $d['url'] ); ?>" data-title="<?php echo esc_attr( $d['title'] ); ?>" aria-label="<?php esc_attr_e( 'Share', 'wbw-property-listings' ); ?>"><?php echo self::icon( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button><?php endif; ?>
						<?php if ( self::has( 'details' ) ) : ?><a class="wbw-pl-btn" href="<?php echo esc_url( $d['url'] ); ?>"><?php echo esc_html( $o['details_text'] ); ?></a><?php endif; ?>
					</span>
				</div>
			</div>
		</article>
		<?php
		return apply_filters( 'wbw_pl_card_html', ob_get_clean(), $id, $d, $args );
	}

	/* ------------------------------------------------------------ quick view */

	public static function rest_quick( WP_REST_Request $r ) {
		if ( ! wbwpl_licensed() || ! function_exists( 'wbw_pm_get_property' ) ) {
			return new WP_Error( 'wbw_pl_locked', 'Quick view is not available', array( 'status' => 403 ) );
		}
		$id = (int) $r['id'];
		if ( 'publish' !== get_post_status( $id ) ) {
			return new WP_Error( 'wbw_pl_nf', 'Not found', array( 'status' => 404 ) );
		}
		$d = wbw_pm_get_property( $id );
		if ( ! $d ) {
			return new WP_Error( 'wbw_pl_nf', 'Not found', array( 'status' => 404 ) );
		}
		$specs = array_filter(
			array(
				__( 'Type', 'wbw-property-listings' )       => $d['type'],
				__( 'Purpose', 'wbw-property-listings' )    => $d['purpose'],
				__( 'Status', 'wbw-property-listings' )     => $d['status'],
				__( 'Bedrooms', 'wbw-property-listings' )   => $d['bedrooms'],
				__( 'Bathrooms', 'wbw-property-listings' )  => $d['bathrooms'],
				__( 'Size', 'wbw-property-listings' )       => '' !== (string) $d['size'] ? wbw_pm_number( $d['size'] ) . ' ' . $d['size_unit'] : '',
				__( 'Land', 'wbw-property-listings' )       => '' !== (string) $d['land_size'] ? wbw_pm_number( $d['land_size'], 2 ) . ' ' . $d['land_unit'] : '',
				__( 'Parking', 'wbw-property-listings' )    => $d['parking'],
				__( 'Furnishing', 'wbw-property-listings' ) => $d['furnishing_label'],
				__( 'Property ID', 'wbw-property-listings' ) => $d['code'],
			),
			static function ( $v ) {
				return '' !== (string) $v;
			}
		);
		ob_start();
		?>
		<div class="wbw-pl-qv-in">
			<div class="wbw-pl-qv-gal">
				<?php foreach ( array_slice( $d['gallery_all'], 0, 8 ) as $i => $aid ) : ?>
					<figure class="<?php echo 0 === $i ? 'is-on' : ''; ?>"><?php echo wp_get_attachment_image( $aid, 'large' ); ?></figure>
				<?php endforeach; ?>
				<?php if ( count( $d['gallery_all'] ) > 1 ) : ?>
					<button type="button" class="wbw-pl-qv-prev" aria-label="<?php esc_attr_e( 'Previous image', 'wbw-property-listings' ); ?>">‹</button>
					<button type="button" class="wbw-pl-qv-next" aria-label="<?php esc_attr_e( 'Next image', 'wbw-property-listings' ); ?>">›</button>
				<?php endif; ?>
			</div>
			<div class="wbw-pl-qv-info">
				<?php if ( $d['purpose'] ) : ?><span class="wbw-pl-qv-purpose"><?php echo esc_html( $d['purpose'] ); ?></span><?php endif; ?>
				<h2><?php echo esc_html( $d['title'] ); ?></h2>
				<?php if ( $d['location'] ) : ?><p class="wbw-pl-loc"><?php echo self::icon( 'pin' ) . esc_html( $d['location'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><?php endif; ?>
				<div class="wbw-pl-price"><?php echo esc_html( $d['price_html'] ); ?></div>
				<?php if ( $d['excerpt'] ) : ?><p><?php echo esc_html( wp_trim_words( $d['excerpt'], 40 ) ); ?></p><?php endif; ?>
				<dl class="wbw-pl-qv-specs"><?php foreach ( $specs as $k => $v ) : ?><div><dt><?php echo esc_html( $k ); ?></dt><dd><?php echo esc_html( $v ); ?></dd></div><?php endforeach; ?></dl>
				<div class="wbw-pl-qv-acts">
					<a class="wbw-pl-btn" href="<?php echo esc_url( $d['url'] ); ?>"><?php echo esc_html( self::options()['details_text'] ); ?></a>
					<?php if ( $d['agent_whatsapp'] ) : ?><a class="wbw-pl-btn wbw-pl-btn-wa" target="_blank" rel="noopener" href="<?php echo esc_url( self::wa_link( $d['agent_whatsapp'], sprintf( /* translators: 1: title, 2: url */ __( 'Hi, I am interested in "%1$s": %2$s', 'wbw-property-listings' ), $d['title'], $d['url'] ) ) ); ?>"><?php echo self::icon( 'wa' ); esc_html_e( 'WhatsApp', 'wbw-property-listings' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a><?php endif; ?>
					<?php if ( $d['agent_phone'] ) : ?><a class="wbw-pl-btn wbw-pl-btn-line" href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $d['agent_phone'] ) ); ?>"><?php echo self::icon( 'phone' ) . esc_html( $d['agent_phone'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a><?php endif; ?>
				</div>
			</div>
		</div>
		<?php
		return rest_ensure_response( array( 'html' => ob_get_clean() ) );
	}
}

/** Render one WBW property card (used by other WBW plugins and themes). */
function wbw_pl_render_card( $id, $args = array() ) {
	return WBWPL_Render::card( $id, $args );
}
