<?php
/**
 * Single property page: layouts, gallery with lightbox, facts, specs, amenities, media,
 * map, nearby, agent card with enquiry form, share / print and similar properties.
 *
 * @package WBWPropertyDetails
 */

defined( 'ABSPATH' ) || exit;

class WBWPD_Render {

	const OPTION = 'wbwpd_settings';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 20 );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_filter( 'the_content', array( __CLASS__, 'single' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function layouts() {
		return array(
			'two-column'    => __( 'Two columns + sticky agent card', 'wbw-property-details' ),
			'gallery-first' => __( 'Big photo slider first', 'wbw-property-details' ),
			'luxury'        => __( 'Luxury (full photo hero, dark)', 'wbw-property-details' ),
			'full'          => __( 'Full width (no sidebar)', 'wbw-property-details' ),
			'minimal'       => __( 'Minimal', 'wbw-property-details' ),
		);
	}

	/** Main column sections. Second value: needs the free key. */
	public static function sections() {
		return array(
			'keyfacts'    => array( __( 'Key facts (beds, baths, area ...)', 'wbw-property-details' ), false ),
			'description' => array( __( 'Description', 'wbw-property-details' ), false ),
			'specs'       => array( __( 'Property details table', 'wbw-property-details' ), false ),
			'amenities'   => array( __( 'Amenities', 'wbw-property-details' ), false ),
			'video'       => array( __( 'Video', 'wbw-property-details' ), true ),
			'tour'        => array( __( 'Virtual tour (360°)', 'wbw-property-details' ), true ),
			'floorplans'  => array( __( 'Floor plans', 'wbw-property-details' ), true ),
			'map'         => array( __( 'Map', 'wbw-property-details' ), false ),
			'nearby'      => array( __( 'Nearby places', 'wbw-property-details' ), true ),
			'similar'     => array( __( 'Similar properties', 'wbw-property-details' ), true ),
		);
	}

	public static function defaults() {
		return array(
			'layout'       => 'two-column',
			'order'        => array_keys( self::sections() ),
			'enabled'      => array_keys( self::sections() ),
			'show_title'   => 0,
			'sticky'       => 1,
			'form'         => 1,
			'form_to'      => 'agent',
			'form_success' => __( 'Thank you! Your message has been sent. We will contact you soon.', 'wbw-property-details' ),
			'share'        => 1,
			'print'        => 1,
			'similar_by'   => 'type',
			'similar_num'  => 3,
			'map_zoom'     => 15,
			'desc_collapse' => 1,
			'accent'       => '',
			'heading_color' => '#102a43',
			'radius'       => 14,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		foreach ( array( 'order', 'enabled' ) as $k ) {
			if ( ! is_array( $o[ $k ] ) ) {
				$o[ $k ] = self::defaults()[ $k ];
			}
		}
		$o['order'] = array_values( array_unique( array_merge( array_intersect( $o['order'], array_keys( self::sections() ) ), array_keys( self::sections() ) ) ) );
		return $o;
	}

	public static function accent() {
		$o = self::options();
		if ( $o['accent'] ) {
			return $o['accent'];
		}
		return function_exists( 'wbw_pm_options' ) ? ( wbw_pm_options()['accent'] ?? '#0e7c66' ) : '#0e7c66';
	}

	public static function layout() {
		$o = self::options();
		return wbwpd_licensed() && isset( self::layouts()[ $o['layout'] ] ) ? $o['layout'] : 'minimal';
	}

	/* ------------------------------------------------------------ register */

	public static function register() {
		wp_register_style( 'wbwpd', WBWPD_URL . 'assets/details.css', array(), WBWPD_VERSION );
		wp_register_script( 'wbwpd', WBWPD_URL . 'assets/details.js', array(), WBWPD_VERSION, true );
		add_shortcode( 'wbw_property_details', array( __CLASS__, 'shortcode' ) );
	}

	public static function rest() {
		register_rest_route(
			'wbw-pd/v1',
			'/contact',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'contact' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function body_class( $classes ) {
		if ( is_singular( 'wbw_property' ) ) {
			$classes[] = 'wbw-pd-page';
			if ( function_exists( 'wbw_pm_get_property' ) && get_post_thumbnail_id( get_queried_object_id() ) ) {
				$classes[] = 'wbw-pd-hide-thumb';
			}
		}
		return $classes;
	}

	public static function single( $content ) {
		if ( ! is_singular( 'wbw_property' ) || ! in_the_loop() || ! is_main_query() || ! function_exists( 'wbw_pm_get_property' ) ) {
			return $content;
		}
		return self::render( get_the_ID(), $content );
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'wbw_property_details' );
		$id   = (int) $atts['id'] ? (int) $atts['id'] : get_the_ID();
		if ( ! function_exists( 'wbw_pm_get_property' ) || 'wbw_property' !== get_post_type( $id ) ) {
			return '';
		}
		$post = get_post( $id );
		if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $id ) ) {
			return '';
		}
		// Avoid running the_content filter on itself.
		remove_filter( 'the_content', array( __CLASS__, 'single' ), 20 );
		$content = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		add_filter( 'the_content', array( __CLASS__, 'single' ), 20 );
		return self::render( $id, $content );
	}

	/* ------------------------------------------------------------ helpers */

	public static function icon( $name ) {
		$p = array(
			'pin'    => '<path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.6"/>',
			'bed'    => '<path d="M3 18V7M21 18v-5a3 3 0 0 0-3-3H10v8M3 14h18M6.5 11.5a1.5 1.5 0 1 0 0-.01"/>',
			'bath'   => '<path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4v-3zM6 12V6a2 2 0 0 1 4 0M7 19l-1 2M17 19l1 2"/>',
			'area'   => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
			'phone'  => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
			'wa'     => '<path d="M3.5 20.5l1.3-4.6A8.5 8.5 0 1 1 8 19.3l-4.5 1.2z"/><path d="M9 8.6c.3 2.6 3 5.3 5.6 5.6l1-1.3-1.8-1-.8.8c-.9-.4-1.9-1.4-2.3-2.3l.8-.8-1-1.8-1.5.8z"/>',
			'share'  => '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.4M8.2 13.2l7.6 4.4"/>',
			'check'  => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
			'car'    => '<path d="M5 16V11l2-5h10l2 5v5M3 16h18v3H3zM7 11h10"/>',
			'cam'    => '<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
			'star'   => '<path d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8-5.2-2.8-5.2 2.8 1-5.8L3.5 9.7l5.9-.8z"/>',
			'eye'    => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		);
		$extra = array(
			'mail'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
			'print'  => '<path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M7 14h10v7H7z"/>',
			'file'   => '<path d="M14 3H6v18h12V7zM14 3v4h4M9 13h6M9 17h6"/>',
			'layers' => '<path d="M12 3l9 5-9 5-9-5zM3 13l9 5 9-5"/>',
			'cal'    => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
			'sofa'   => '<path d="M4 11V8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3M2 12a2 2 0 0 1 4 0v3h12v-3a2 2 0 0 1 4 0v6H2zM5 18v2M19 18v2"/>',
			'compass' => '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
			'tag'    => '<path d="M3 12V3h9l9 9-9 9zM7.5 7.5h.01"/>',
			'play'   => '<circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l6-3.5z"/>',
			'zoom'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4M11 8v6M8 11h6"/>',
			'x'      => '<path d="M6 6l12 12M18 6L6 18"/>',
			'left'   => '<path d="M15 5l-7 7 7 7"/>',
			'right'  => '<path d="M9 5l7 7-7 7"/>',
			'grid'   => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>',
		);
		$p += $extra;
		return '<svg class="wbw-pd-i" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $p[ $name ] ?? '' ) . '</svg>';
	}

	private static function on( $section ) {
		$o   = self::options();
		$all = self::sections();
		return isset( $all[ $section ] ) && in_array( $section, $o['enabled'], true ) && ( ! $all[ $section ][1] || wbwpd_licensed() );
	}

	private static function num( $n, $dec = null ) {
		return function_exists( 'wbw_pm_number' ) ? wbw_pm_number( $n, $dec ) : number_format_i18n( (float) $n );
	}

	private static function phone_link( $n ) {
		return 'tel:' . preg_replace( '/[^0-9+]/', '', (string) $n );
	}

	private static function wa_link( $number, $text ) {
		$n = preg_replace( '/\D/', '', (string) $number );
		return $n ? 'https://wa.me/' . $n . '?text=' . rawurlencode( $text ) : '';
	}

	private static function img_full( $aid ) {
		return (string) wp_get_attachment_image_url( $aid, 'full' );
	}

	/* ------------------------------------------------------------ render */

	public static function render( $id, $content ) {
		$d = wbw_pm_get_property( $id );
		if ( ! $d ) {
			return $content;
		}
		$o      = self::options();
		$layout = self::layout();
		$lic    = wbwpd_licensed();
		wp_enqueue_style( 'wbwpd' );
		if ( class_exists( 'WBWPL_Render' ) && self::on( 'similar' ) ) {
			WBWPL_Render::enqueue();
		} elseif ( wp_style_is( 'wbwpm-front', 'registered' ) ) {
			wp_enqueue_style( 'wbwpm-front' );
		}
		wp_enqueue_script( 'wbwpd' );
		wp_localize_script(
			'wbwpd',
			'WBWPD',
			array(
				'rest'     => esc_url_raw( rest_url( 'wbw-pd/v1/contact' ) ),
				'licensed' => $lic,
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'i18n'     => array(
					'copied'  => __( 'Link copied', 'wbw-property-details' ),
					'sending' => __( 'Sending…', 'wbw-property-details' ),
					'error'   => __( 'Sorry, the message could not be sent. Please call or WhatsApp us instead.', 'wbw-property-details' ),
					'of'      => __( 'of', 'wbw-property-details' ),
					'more'    => __( 'Read more', 'wbw-property-details' ),
					'less'    => __( 'Show less', 'wbw-property-details' ),
				),
			)
		);

		$main = '';
		foreach ( $o['order'] as $s ) {
			if ( self::on( $s ) && 'similar' !== $s ) {
				$method = 'section_' . $s;
				/**
				 * Lets add-ons (Virtual Tour, Floor Plans, ...) replace a section.
				 * Receives the section HTML ('' when the property has nothing for it), the section key and the property data.
				 */
				$main .= (string) apply_filters( 'wbw_pd_section_html', self::$method( $d, $content ), $s, $d );
			}
		}
		$side    = self::agent_card( $d, $o, $lic ) . self::tools( $d, $o );
		$similar = self::on( 'similar' ) ? self::section_similar( $d, $o ) : '';
		$classes = array( 'wbw-pd', 'wbw-pd-' . $layout );
		if ( $o['sticky'] ) {
			$classes[] = 'wbw-pd-sticky';
		}
		$style = '--wbw-pd-accent:' . self::accent() . ';--wbw-pd-head:' . $o['heading_color'] . ';--wbw-pd-radius:' . (int) $o['radius'] . 'px';

		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="<?php echo esc_attr( $style ); ?>" data-lightbox="<?php echo $lic ? '1' : '0'; ?>">
			<?php
			if ( 'luxury' === $layout ) {
				echo self::hero_luxury( $d, $o ); // phpcs:ignore WordPress.Security.EscapeOutput
			} else {
				echo self::header( $d, $o ); // phpcs:ignore WordPress.Security.EscapeOutput
				// Lets WBW Property Gallery replace the photo area.
				echo (string) apply_filters( 'wbw_pd_gallery_html', self::gallery( $d, $layout ), $d, $layout ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
			<?php if ( in_array( $layout, array( 'full', 'minimal' ), true ) ) : ?>
				<div class="wbw-pd-body wbw-pd-one">
					<?php echo $main; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<div class="wbw-pd-bottom"><?php echo $side; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
				</div>
			<?php else : ?>
				<div class="wbw-pd-body">
					<div class="wbw-pd-main"><?php echo $main; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<aside class="wbw-pd-side"><div class="wbw-pd-side-in"><?php echo $side; // phpcs:ignore WordPress.Security.EscapeOutput ?></div></aside>
				</div>
			<?php endif; ?>
			<?php echo $similar; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php echo self::mobile_bar( $d ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>
		<?php
		return apply_filters( 'wbw_pd_html', ob_get_clean(), $id, $d );
	}

	private static function badges( $d ) {
		$b = '';
		if ( $d['purpose'] ) {
			$b .= '<span class="wbw-pd-badge is-purpose">' . esc_html( $d['purpose'] ) . '</span>';
		}
		if ( $d['status'] ) {
			$b .= '<span class="wbw-pd-badge is-status' . ( $d['is_closed'] ? ' is-closed' : '' ) . '">' . esc_html( $d['status'] ) . '</span>';
		}
		if ( $d['featured'] ) {
			$b .= '<span class="wbw-pd-badge is-featured">' . self::icon( 'star' ) . esc_html__( 'Featured', 'wbw-property-details' ) . '</span>';
		}
		if ( $d['verified'] ) {
			$b .= '<span class="wbw-pd-badge is-verified">' . self::icon( 'check' ) . esc_html__( 'Verified', 'wbw-property-details' ) . '</span>';
		}
		return $b ? '<div class="wbw-pd-badges">' . $b . '</div>' : '';
	}

	private static function header( $d, $o ) {
		$h  = '<header class="wbw-pd-head"><div class="wbw-pd-head-l">' . self::badges( $d );
		$h .= $o['show_title'] ? '<h2 class="wbw-pd-title">' . esc_html( $d['title'] ) . '</h2>' : '';
		if ( $d['location'] || $d['address'] ) {
			$loc = $d['location'];
			if ( $d['address'] ) {
				$first = trim( explode( ',', $loc )[0] );
				$loc   = ( $first && false !== stripos( $d['address'], $first ) ) ? $d['address'] : trim( $d['address'] . ( $loc ? ', ' . $loc : '' ) );
			}
			$h .= '<p class="wbw-pd-loc">' . self::icon( 'pin' ) . esc_html( $loc ) . '</p>';
		}
		$h .= '</div><div class="wbw-pd-head-r">';
		if ( $d['price_html'] ) {
			$h .= '<div class="wbw-pd-price">' . esc_html( $d['price_html'] ) . '</div>';
		}
		if ( $d['code'] ) {
			$h .= '<div class="wbw-pd-code">' . esc_html__( 'Property ID:', 'wbw-property-details' ) . ' <strong>' . esc_html( $d['code'] ) . '</strong></div>';
		}
		return $h . '</div></header>';
	}

	private static function hero_luxury( $d, $o ) {
		$img = $d['gallery_all'] ? self::img_full( $d['gallery_all'][0] ) : '';
		$h   = '<section class="wbw-pd-hero"' . ( $img ? ' style="background-image:url(' . esc_url( $img ) . ')"' : '' ) . '><div class="wbw-pd-hero-in">' . self::badges( $d );
		$h  .= '<h2 class="wbw-pd-title">' . esc_html( $d['title'] ) . '</h2>';
		if ( $d['location'] ) {
			$h .= '<p class="wbw-pd-loc">' . self::icon( 'pin' ) . esc_html( $d['location'] ) . '</p>';
		}
		$h .= '<div class="wbw-pd-hero-row">';
		if ( $d['price_html'] ) {
			$h .= '<div class="wbw-pd-price">' . esc_html( $d['price_html'] ) . '</div>';
		}
		if ( count( $d['gallery_all'] ) ) {
			$h .= '<button type="button" class="wbw-pd-allphotos" data-open="0">' . self::icon( 'grid' ) . esc_html( sprintf( /* translators: %d: photo count */ _n( 'View %d photo', 'View all %d photos', count( $d['gallery_all'] ), 'wbw-property-details' ), count( $d['gallery_all'] ) ) ) . '</button>';
		}
		$h .= '</div></div></section>';
		return $h . self::lightbox_links( $d['gallery_all'], 'gallery' );
	}

	/** Hidden links so the lightbox knows every photo. */
	private static function lightbox_links( $ids, $group ) {
		$h = '<div class="wbw-pd-lb-src" hidden>';
		foreach ( $ids as $aid ) {
			$h .= '<a href="' . esc_url( self::img_full( $aid ) ) . '" data-group="' . esc_attr( $group ) . '" data-caption="' . esc_attr( wp_get_attachment_caption( $aid ) ) . '"></a>';
		}
		return $h . '</div>';
	}

	private static function gallery( $d, $layout ) {
		$ids = $d['gallery_all'];
		if ( ! $ids ) {
			return '';
		}
		$n = count( $ids );
		if ( 'minimal' === $layout || 1 === $n ) {
			return '<figure class="wbw-pd-cover"><a href="' . esc_url( self::img_full( $ids[0] ) ) . '" class="wbw-pd-lb" data-group="gallery" data-index="0">' . wp_get_attachment_image( $ids[0], 'large', false, array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ) . '</a></figure>' . ( $n > 1 ? self::lightbox_links( array_slice( $ids, 1 ), 'gallery-rest' ) : '' );
		}
		if ( 'gallery-first' === $layout ) {
			$h = '<div class="wbw-pd-slider" data-count="' . (int) $n . '"><div class="wbw-pd-track">';
			foreach ( $ids as $i => $aid ) {
				$h .= '<a href="' . esc_url( self::img_full( $aid ) ) . '" class="wbw-pd-slide wbw-pd-lb" data-group="gallery" data-index="' . (int) $i . '">' . wp_get_attachment_image( $aid, 'large', false, array( 'loading' => $i ? 'lazy' : 'eager' ) ) . '</a>';
			}
			$h .= '</div><button type="button" class="wbw-pd-nav is-prev" aria-label="' . esc_attr__( 'Previous photo', 'wbw-property-details' ) . '">' . self::icon( 'left' ) . '</button><button type="button" class="wbw-pd-nav is-next" aria-label="' . esc_attr__( 'Next photo', 'wbw-property-details' ) . '">' . self::icon( 'right' ) . '</button><span class="wbw-pd-count"><span class="wbw-pd-cur">1</span> / ' . (int) $n . '</span></div><div class="wbw-pd-thumbs">';
			foreach ( $ids as $i => $aid ) {
				$h .= '<button type="button" data-go="' . (int) $i . '"' . ( $i ? '' : ' class="is-active"' ) . ' aria-label="' . esc_attr( sprintf( /* translators: %d: number */ __( 'Photo %d', 'wbw-property-details' ), $i + 1 ) ) . '">' . wp_get_attachment_image( $aid, 'thumbnail', false, array( 'loading' => 'lazy', 'alt' => '' ) ) . '</button>';
			}
			return $h . '</div>';
		}
		// Mosaic: 1 big + up to 4 small.
		$h = '<div class="wbw-pd-mosaic wbw-pd-m' . min( 5, $n ) . '">';
		foreach ( $ids as $i => $aid ) {
			$hidden = $i > 4;
			$h     .= '<a href="' . esc_url( self::img_full( $aid ) ) . '" class="wbw-pd-lb' . ( $hidden ? ' is-hidden' : '' ) . '" data-group="gallery" data-index="' . (int) $i . '"' . ( $hidden ? ' hidden' : '' ) . '>';
			if ( ! $hidden ) {
				$h .= wp_get_attachment_image( $aid, $i ? 'medium_large' : 'large', false, array( 'loading' => $i ? 'lazy' : 'eager' ) );
				if ( 4 === $i && $n > 5 ) {
					$h .= '<span class="wbw-pd-more">' . esc_html( sprintf( /* translators: %d: number of more photos */ _n( '+%d photo', '+%d photos', $n - 5, 'wbw-property-details' ), $n - 5 ) ) . '</span>';
				}
			}
			$h .= '</a>';
		}
		return $h . '<button type="button" class="wbw-pd-allphotos" data-open="0">' . self::icon( 'grid' ) . esc_html( sprintf( /* translators: %d: photo count */ __( 'All %d photos', 'wbw-property-details' ), $n ) ) . '</button></div>';
	}

	private static function box( $key, $title, $inner ) {
		if ( '' === trim( $inner ) ) {
			return '';
		}
		return '<section class="wbw-pd-box wbw-pd-s-' . esc_attr( $key ) . '" id="wbw-pd-' . esc_attr( $key ) . '"><h3 class="wbw-pd-h">' . esc_html( $title ) . '</h3>' . $inner . '</section>';
	}

	private static function section_keyfacts( $d ) {
		$f = array();
		if ( '' !== (string) $d['bedrooms'] ) {
			$f[] = array( 'bed', $d['bedrooms'], _n( 'Bedroom', 'Bedrooms', (int) $d['bedrooms'], 'wbw-property-details' ) );
		}
		if ( '' !== (string) $d['bathrooms'] ) {
			$f[] = array( 'bath', $d['bathrooms'], _n( 'Bathroom', 'Bathrooms', (int) $d['bathrooms'], 'wbw-property-details' ) );
		}
		if ( '' !== (string) $d['size'] ) {
			$f[] = array( 'area', self::num( $d['size'] ), $d['size_unit'] );
		}
		if ( '' !== (string) $d['land_size'] ) {
			$f[] = array( 'layers', self::num( $d['land_size'], 2 ), $d['land_unit'] . ' ' . __( 'land', 'wbw-property-details' ) );
		}
		if ( '' !== (string) $d['parking'] ) {
			$f[] = array( 'car', $d['parking'], __( 'Parking', 'wbw-property-details' ) );
		}
		if ( $d['type'] ) {
			$f[] = array( 'tag', $d['type'], __( 'Type', 'wbw-property-details' ) );
		}
		if ( $d['year_built'] ) {
			$f[] = array( 'cal', $d['year_built'], __( 'Built', 'wbw-property-details' ) );
		}
		if ( ! $f ) {
			return '';
		}
		$h = '<ul class="wbw-pd-facts">';
		foreach ( $f as $x ) {
			$h .= '<li>' . self::icon( $x[0] ) . '<strong>' . esc_html( $x[1] ) . '</strong><span>' . esc_html( $x[2] ) . '</span></li>';
		}
		return '<section class="wbw-pd-box wbw-pd-s-keyfacts">' . $h . '</ul></section>';
	}

	private static function section_description( $d, $content ) {
		if ( '' === trim( wp_strip_all_tags( $content ) ) ) {
			return '';
		}
		$o = self::options();
		return self::box( 'description', __( 'Description', 'wbw-property-details' ), '<div class="wbw-pd-desc' . ( $o['desc_collapse'] ? ' is-collapsible' : '' ) . '">' . $content . '</div>' );
	}

	private static function section_specs( $d ) {
		$facing = '';
		if ( $d['facing'] && class_exists( 'WBWPM_Data' ) ) {
			$fl     = WBWPM_Data::fields();
			$facing = $fl['facing']['options'][ $d['facing'] ] ?? $d['facing'];
		}
		$rows = array(
			__( 'Property ID', 'wbw-property-details' )  => $d['code'],
			__( 'Price', 'wbw-property-details' )        => $d['price_html'],
			__( 'Type', 'wbw-property-details' )         => $d['type'],
			__( 'Purpose', 'wbw-property-details' )      => $d['purpose'],
			__( 'Status', 'wbw-property-details' )       => $d['status'],
			__( 'Bedrooms', 'wbw-property-details' )     => $d['bedrooms'],
			__( 'Bathrooms', 'wbw-property-details' )    => $d['bathrooms'],
			__( 'Size', 'wbw-property-details' )         => '' !== (string) $d['size'] ? self::num( $d['size'] ) . ' ' . $d['size_unit'] : '',
			__( 'Land size', 'wbw-property-details' )    => '' !== (string) $d['land_size'] ? self::num( $d['land_size'], 2 ) . ' ' . $d['land_unit'] : '',
			__( 'Total floors', 'wbw-property-details' ) => $d['floors'],
			__( 'Floor', 'wbw-property-details' )        => $d['floor_no'],
			__( 'Year built', 'wbw-property-details' )   => $d['year_built'],
			__( 'Parking', 'wbw-property-details' )      => $d['parking'],
			__( 'Furnishing', 'wbw-property-details' )   => $d['furnishing_label'],
			__( 'Facing', 'wbw-property-details' )       => $facing,
			__( 'Ownership', 'wbw-property-details' )    => $d['ownership'],
			__( 'ZIP code', 'wbw-property-details' )     => $d['zip'],
		);
		$rows = apply_filters( 'wbw_pd_spec_rows', $rows, $d );
		$h    = '';
		foreach ( $rows as $label => $val ) {
			if ( '' !== (string) $val ) {
				$h .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $val ) . '</dd></div>';
			}
		}
		return $h ? self::box( 'specs', __( 'Property details', 'wbw-property-details' ), '<dl class="wbw-pd-specs">' . $h . '</dl>' ) : '';
	}

	private static function section_amenities( $d ) {
		if ( ! $d['amenity_terms'] ) {
			return '';
		}
		$h = '<ul class="wbw-pd-amen">';
		foreach ( $d['amenity_terms'] as $t ) {
			$h .= '<li>' . self::icon( 'check' ) . esc_html( $t->name ) . '</li>';
		}
		return self::box( 'amenities', __( 'Amenities', 'wbw-property-details' ), $h . '</ul>' );
	}

	private static function section_video( $d ) {
		if ( ! $d['video_url'] ) {
			return '';
		}
		$embed = wp_oembed_get( $d['video_url'], array( 'width' => 900 ) );
		if ( ! $embed ) {
			$embed = '<a class="wbw-pd-btn" href="' . esc_url( $d['video_url'] ) . '" target="_blank" rel="noopener">' . self::icon( 'play' ) . esc_html__( 'Watch the video', 'wbw-property-details' ) . '</a>';
		}
		return self::box( 'video', __( 'Video', 'wbw-property-details' ), '<div class="wbw-pd-embed">' . $embed . '</div>' );
	}

	private static function section_tour( $d ) {
		if ( ! $d['tour_url'] ) {
			return '';
		}
		$iframe = '<iframe src="' . esc_url( $d['tour_url'] ) . '" title="' . esc_attr__( 'Virtual tour', 'wbw-property-details' ) . '" loading="lazy" allowfullscreen allow="xr-spatial-tracking; gyroscope; accelerometer; fullscreen"></iframe>';
		return self::box( 'tour', __( 'Virtual tour', 'wbw-property-details' ), '<div class="wbw-pd-embed is-tour">' . $iframe . '</div><p class="wbw-pd-small"><a href="' . esc_url( $d['tour_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open the tour full screen →', 'wbw-property-details' ) . '</a></p>' );
	}

	private static function section_floorplans( $d ) {
		if ( ! $d['floor_plans'] ) {
			return '';
		}
		$h = '<div class="wbw-pd-plans">';
		foreach ( $d['floor_plans'] as $i => $aid ) {
			$cap = wp_get_attachment_caption( $aid );
			$cap = $cap ? $cap : get_the_title( $aid );
			$h  .= '<figure><a href="' . esc_url( self::img_full( $aid ) ) . '" class="wbw-pd-lb" data-group="plans" data-index="' . (int) $i . '" data-caption="' . esc_attr( $cap ) . '">' . wp_get_attachment_image( $aid, 'medium_large', false, array( 'loading' => 'lazy' ) ) . '<span class="wbw-pd-zoom">' . self::icon( 'zoom' ) . '</span></a><figcaption>' . esc_html( $cap ) . '</figcaption></figure>';
		}
		return self::box( 'floorplans', __( 'Floor plans', 'wbw-property-details' ), $h . '</div>' );
	}

	private static function section_map( $d ) {
		$lat = (float) $d['lat'];
		$lng = (float) $d['lng'];
		if ( ! $lat || ! $lng ) {
			return '';
		}
		$o    = self::options();
		$span = 0.6 / pow( 2, max( 10, min( 18, (int) $o['map_zoom'] ) ) - 10 );
		$bbox = implode( ',', array( $lng - $span, $lat - $span / 2, $lng + $span, $lat + $span / 2 ) );
		$src  = 'https://www.openstreetmap.org/export/embed.html?bbox=' . rawurlencode( $bbox ) . '&layer=mapnik&marker=' . rawurlencode( $lat . ',' . $lng );
		$h    = '<div class="wbw-pd-map"><iframe src="' . esc_url( $src ) . '" title="' . esc_attr__( 'Map', 'wbw-property-details' ) . '" loading="lazy"></iframe></div>';
		$h   .= '<p class="wbw-pd-small"><a href="' . esc_url( 'https://www.google.com/maps/search/?api=1&query=' . $lat . ',' . $lng ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get directions in Google Maps →', 'wbw-property-details' ) . '</a></p>';
		return self::box( 'map', __( 'Location', 'wbw-property-details' ), $h );
	}

	private static function section_nearby( $d ) {
		$lines = array_filter( array_map( 'trim', preg_split( '/\r?\n/', (string) $d['nearby'] ) ) );
		if ( ! $lines ) {
			return '';
		}
		$h = '<ul class="wbw-pd-near">';
		foreach ( $lines as $l ) {
			$parts = array_map( 'trim', explode( '|', $l, 2 ) );
			$h    .= '<li><span>' . self::icon( 'pin' ) . esc_html( $parts[0] ) . '</span>' . ( isset( $parts[1] ) ? '<b>' . esc_html( $parts[1] ) . '</b>' : '' ) . '</li>';
		}
		return self::box( 'nearby', __( 'Nearby places', 'wbw-property-details' ), $h . '</ul>' );
	}

	private static function section_similar( $d, $o ) {
		$f = array(
			'per_page' => max( 1, min( 8, (int) $o['similar_num'] ) ),
			'exclude'  => array( $d['id'] ),
			'orderby'  => 'featured',
		);
		if ( 'location' === $o['similar_by'] && $d['location_terms'] ) {
			$f['location'] = $d['location_terms'][0]->slug;
		} elseif ( $d['type_slug'] ) {
			$f['type'] = $d['type_slug'];
		}
		if ( $d['purpose_slug'] ) {
			$f['purpose'] = $d['purpose_slug'];
		}
		$q = new WP_Query( wbw_pm_build_query( $f ) );
		if ( ! $q->have_posts() && isset( $f['location'] ) ) {
			unset( $f['location'] );
			$q = new WP_Query( wbw_pm_build_query( $f ) );
		}
		if ( ! $q->have_posts() ) {
			return '';
		}
		$cols  = min( 4, max( 1, count( $q->posts ) ) );
		$cards = '';
		foreach ( $q->posts as $p ) {
			$cards .= function_exists( 'wbw_pl_render_card' ) ? wbw_pl_render_card( $p->ID, array( 'layout' => 'grid' ) ) : WBWPM_Frontend::card( $p->ID );
		}
		wp_reset_postdata();
		$wrap = function_exists( 'wbw_pl_render_card' ) ? '<div class="wbw-pl wbw-pl-layout-grid" style="--wbw-pl-cols:' . (int) $cols . '"><div class="wbw-pl-items">' . $cards . '</div></div>' : '<div class="wbwpm-grid" style="--wbw-cols:' . (int) $cols . '">' . $cards . '</div>';
		return '<section class="wbw-pd-similar"><h3 class="wbw-pd-h">' . esc_html__( 'Similar properties', 'wbw-property-details' ) . '</h3>' . $wrap . '</section>';
	}

	private static function agent_card( $d, $o, $lic ) {
		$h = '<div class="wbw-pd-card wbw-pd-agent">';
		if ( $d['agent_name'] ) {
			$h .= '<div class="wbw-pd-agent-top">';
			$h .= $d['agent_photo'] ? wp_get_attachment_image( (int) $d['agent_photo'], 'thumbnail', false, array( 'class' => 'wbw-pd-avatar', 'loading' => 'lazy' ) ) : '<span class="wbw-pd-avatar is-letter">' . esc_html( mb_substr( $d['agent_name'], 0, 1 ) ) . '</span>';
			$name = esc_html( $d['agent_name'] );
			if ( ! empty( $d['agent_url'] ) ) {
				$name = '<a href="' . esc_url( $d['agent_url'] ) . '">' . $name . '</a>';
			}
			$h .= '<div><strong>' . $name . '</strong>' . ( $d['agent_title'] ? '<span>' . esc_html( $d['agent_title'] ) . '</span>' : '' ) . '</div></div>';
		} else {
			$h .= '<h3 class="wbw-pd-h">' . esc_html__( 'Interested in this property?', 'wbw-property-details' ) . '</h3>';
		}
		$msg  = sprintf( /* translators: 1: title 2: code 3: url */ __( 'Hello, I am interested in "%1$s" (%2$s): %3$s', 'wbw-property-details' ), $d['title'], $d['code'], $d['url'] );
		$btns = '';
		if ( $d['agent_phone'] ) {
			$btns .= '<a class="wbw-pd-btn is-call" href="' . esc_url( self::phone_link( $d['agent_phone'] ) ) . '">' . self::icon( 'phone' ) . esc_html( $d['agent_phone'] ) . '</a>';
		}
		$wa = self::wa_link( $d['agent_whatsapp'] ? $d['agent_whatsapp'] : $d['agent_phone'], $msg );
		if ( $wa && ( $d['agent_whatsapp'] || $d['agent_phone'] ) ) {
			$btns .= '<a class="wbw-pd-btn is-wa" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">' . self::icon( 'wa' ) . esc_html__( 'WhatsApp', 'wbw-property-details' ) . '</a>';
		}
		if ( $d['agent_email'] && ! ( $o['form'] && $lic ) ) {
			$btns .= '<a class="wbw-pd-btn is-mail" href="' . esc_attr( 'mailto:' . antispambot( $d['agent_email'] ) . '?subject=' . rawurlencode( $d['title'] . ' (' . $d['code'] . ')' ) ) . '">' . self::icon( 'mail' ) . esc_html__( 'Email', 'wbw-property-details' ) . '</a>';
		}
		/** Lets other WBW plugins add buttons, e.g. "Book a viewing". */
		$btns = (string) apply_filters( 'wbw_pd_agent_buttons', $btns, $d );
		$h   .= $btns ? '<div class="wbw-pd-btns">' . $btns . '</div>' : '';
		if ( $o['form'] && $lic ) {
			$h .= self::form( $d );
		}
		return $h . '</div>';
	}

	private static function form( $d ) {
		$uid = 'wbw-pd-f' . wp_unique_id();
		$msg = sprintf( /* translators: %s: property ID */ __( 'I am interested in this property (%s). Please contact me.', 'wbw-property-details' ), $d['code'] );
		ob_start();
		?>
		<form class="wbw-pd-form" novalidate data-id="<?php echo (int) $d['id']; ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'wbwpd_contact' ) ); ?>">
			<p class="wbw-pd-form-t"><?php esc_html_e( 'Send a message', 'wbw-property-details' ); ?></p>
			<label for="<?php echo esc_attr( $uid ); ?>n" class="screen-reader-text"><?php esc_html_e( 'Your name', 'wbw-property-details' ); ?></label>
			<input id="<?php echo esc_attr( $uid ); ?>n" name="name" type="text" required autocomplete="name" placeholder="<?php esc_attr_e( 'Your name', 'wbw-property-details' ); ?>">
			<label for="<?php echo esc_attr( $uid ); ?>p" class="screen-reader-text"><?php esc_html_e( 'Phone', 'wbw-property-details' ); ?></label>
			<input id="<?php echo esc_attr( $uid ); ?>p" name="phone" type="tel" required autocomplete="tel" placeholder="<?php esc_attr_e( 'Phone', 'wbw-property-details' ); ?>">
			<label for="<?php echo esc_attr( $uid ); ?>e" class="screen-reader-text"><?php esc_html_e( 'Email (optional)', 'wbw-property-details' ); ?></label>
			<input id="<?php echo esc_attr( $uid ); ?>e" name="email" type="email" autocomplete="email" placeholder="<?php esc_attr_e( 'Email (optional)', 'wbw-property-details' ); ?>">
			<label for="<?php echo esc_attr( $uid ); ?>m" class="screen-reader-text"><?php esc_html_e( 'Message', 'wbw-property-details' ); ?></label>
			<textarea id="<?php echo esc_attr( $uid ); ?>m" name="message" rows="3"><?php echo esc_textarea( $msg ); ?></textarea>
			<div class="wbw-pd-hp" aria-hidden="true"><label><?php esc_html_e( 'Leave this empty', 'wbw-property-details' ); ?> <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
			<button type="submit" class="wbw-pd-btn is-primary"><?php esc_html_e( 'Send message', 'wbw-property-details' ); ?></button>
			<p class="wbw-pd-form-msg" role="status" aria-live="polite"></p>
		</form>
		<?php
		return ob_get_clean();
	}

	private static function tools( $d, $o ) {
		$h = '';
		if ( $o['share'] ) {
			$h .= '<button type="button" class="wbw-pd-tool" data-share="' . esc_url( $d['url'] ) . '" data-title="' . esc_attr( $d['title'] ) . '">' . self::icon( 'share' ) . esc_html__( 'Share', 'wbw-property-details' ) . '</button>';
		}
		if ( $o['print'] ) {
			$h .= '<button type="button" class="wbw-pd-tool" data-print>' . self::icon( 'print' ) . esc_html__( 'Print', 'wbw-property-details' ) . '</button>';
		}
		if ( $d['brochure'] && wp_get_attachment_url( (int) $d['brochure'] ) ) {
			$h .= '<a class="wbw-pd-tool" href="' . esc_url( wp_get_attachment_url( (int) $d['brochure'] ) ) . '" download>' . self::icon( 'file' ) . esc_html__( 'Brochure', 'wbw-property-details' ) . '</a>';
		}
		$views = (int) $d['views'];
		$meta  = '<p class="wbw-pd-meta">' . esc_html( sprintf( /* translators: %s: date */ __( 'Listed %s ago', 'wbw-property-details' ), human_time_diff( (int) $d['date'] ) ) ) . ( $views ? ' · ' . esc_html( sprintf( /* translators: %s: number */ _n( '%s view', '%s views', $views, 'wbw-property-details' ), number_format_i18n( $views ) ) ) : '' ) . '</p>';
		return ( $h ? '<div class="wbw-pd-tools">' . $h . '</div>' : '' ) . $meta;
	}

	private static function mobile_bar( $d ) {
		if ( ! $d['agent_phone'] && ! $d['agent_whatsapp'] ) {
			return '';
		}
		$msg = sprintf( /* translators: 1: title 2: code 3: url */ __( 'Hello, I am interested in "%1$s" (%2$s): %3$s', 'wbw-property-details' ), $d['title'], $d['code'], $d['url'] );
		$h   = '<div class="wbw-pd-mbar"><div class="wbw-pd-mbar-p">' . esc_html( $d['price_html'] ) . '</div>';
		if ( $d['agent_phone'] ) {
			$h .= '<a class="wbw-pd-btn is-call" href="' . esc_url( self::phone_link( $d['agent_phone'] ) ) . '" aria-label="' . esc_attr__( 'Call', 'wbw-property-details' ) . '">' . self::icon( 'phone' ) . '</a>';
		}
		$wa = self::wa_link( $d['agent_whatsapp'] ? $d['agent_whatsapp'] : $d['agent_phone'], $msg );
		if ( $wa ) {
			$h .= '<a class="wbw-pd-btn is-wa" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">' . self::icon( 'wa' ) . esc_html__( 'WhatsApp', 'wbw-property-details' ) . '</a>';
		}
		return $h . '</div>';
	}

	/* ------------------------------------------------------------ enquiry */

	public static function contact( WP_REST_Request $r ) {
		if ( ! wbwpd_licensed() || ! self::options()['form'] ) {
			return new WP_Error( 'wbwpd_off', __( 'The enquiry form is switched off.', 'wbw-property-details' ), array( 'status' => 403 ) );
		}
		if ( ! wp_verify_nonce( (string) $r['nonce'], 'wbwpd_contact' ) ) {
			return new WP_Error( 'wbwpd_nonce', __( 'Please reload the page and try again.', 'wbw-property-details' ), array( 'status' => 403 ) );
		}
		if ( '' !== (string) $r['website'] ) {
			return rest_ensure_response( array( 'ok' => true, 'message' => self::options()['form_success'] ) ); // Honeypot: pretend it worked.
		}
		$id = absint( $r['id'] );
		if ( 'wbw_property' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return new WP_Error( 'wbwpd_id', __( 'Property not found.', 'wbw-property-details' ), array( 'status' => 404 ) );
		}
		$name    = sanitize_text_field( (string) $r['name'] );
		$phone   = sanitize_text_field( (string) $r['phone'] );
		$email   = sanitize_email( (string) $r['email'] );
		$message = sanitize_textarea_field( (string) $r['message'] );
		if ( '' === $name || '' === $phone || strlen( $name ) > 100 || strlen( $phone ) > 40 || strlen( $message ) > 3000 ) {
			return new WP_Error( 'wbwpd_fields', __( 'Please enter your name and phone number.', 'wbw-property-details' ), array( 'status' => 400 ) );
		}
		// Simple flood protection: 5 messages per visitor per 10 minutes.
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'wbwpd_rl_' . md5( $ip );
		$cnt = (int) get_transient( $key );
		if ( $cnt >= 5 ) {
			return new WP_Error( 'wbwpd_rate', __( 'Too many messages. Please wait a few minutes or call us.', 'wbw-property-details' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $cnt + 1, 10 * MINUTE_IN_SECONDS );

		$d  = wbw_pm_get_property( $id );
		$o  = self::options();
		$to = ( 'agent' === $o['form_to'] && is_email( $d['agent_email'] ) ) ? $d['agent_email'] : get_option( 'admin_email' );
		if ( 'both' === $o['form_to'] && is_email( $d['agent_email'] ) ) {
			$to = array( $d['agent_email'], get_option( 'admin_email' ) );
		}
		/* translators: 1: property ID 2: title */
		$subject = sprintf( __( 'New enquiry: %1$s – %2$s', 'wbw-property-details' ), $d['code'], $d['title'] );
		$body    = implode(
			"\n",
			array(
				__( 'Property:', 'wbw-property-details' ) . ' ' . $d['title'] . ' (' . $d['code'] . ')',
				$d['url'],
				'',
				__( 'Name:', 'wbw-property-details' ) . ' ' . $name,
				__( 'Phone:', 'wbw-property-details' ) . ' ' . $phone,
				__( 'Email:', 'wbw-property-details' ) . ' ' . ( $email ? $email : '—' ),
				'',
				$message,
				'',
				'— ' . __( 'Sent by WBW Property Details Pro', 'wbw-property-details' ),
			)
		);
		$headers = $email ? array( 'Reply-To: ' . $name . ' <' . $email . '>' ) : array();
		$sent    = wp_mail( $to, $subject, $body, $headers );
		$lead    = compact( 'id', 'name', 'phone', 'email', 'message' );
		update_post_meta( $id, '_wbw_enquiries', (int) get_post_meta( $id, '_wbw_enquiries', true ) + 1 );
		/** Lets a CRM / leads plugin store the enquiry. */
		do_action( 'wbw_pd_enquiry', $lead, $sent );
		if ( ! $sent && ! has_action( 'wbw_pd_enquiry' ) ) {
			return new WP_Error( 'wbwpd_mail', __( 'Sorry, the message could not be sent. Please call or WhatsApp us instead.', 'wbw-property-details' ), array( 'status' => 500 ) );
		}
		return rest_ensure_response( array( 'ok' => true, 'message' => $o['form_success'] ) );
	}
}
