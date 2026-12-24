<?php
/**
 * Tour output: shortcode, block, WBW Property Details Pro section and the basic Property Manager page.
 *
 * @package WBWVirtualTour
 */

defined( 'ABSPATH' ) || exit;

class WBWVT_Render {

	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'wbw_pd_section_html', array( __CLASS__, 'details_pro' ), 10, 3 );
		add_filter( 'the_content', array( __CLASS__, 'basic_single' ), 26 );
	}

	public static function register() {
		wp_register_style( 'pannellum', WBWVT_URL . 'assets/vendor/pannellum/pannellum.css', array(), '2.5.6' );
		wp_register_script( 'pannellum', WBWVT_URL . 'assets/vendor/pannellum/pannellum.js', array(), '2.5.6', true );
		wp_register_style( 'wbwvt', WBWVT_URL . 'assets/tour.css', array(), WBWVT_VERSION );
		wp_register_script( 'wbwvt', WBWVT_URL . 'assets/tour.js', array(), WBWVT_VERSION, true );
		add_shortcode( 'wbw_virtual_tour', array( __CLASS__, 'shortcode' ) );
		wp_register_script( 'wbwvt-block', WBWVT_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWVT_VERSION, true );
		register_block_type(
			'wbw/virtual-tour',
			array(
				'editor_script'   => 'wbwvt-block',
				'editor_style'    => 'wbwvt',
				'attributes'      => array(
					'property' => array( 'type' => 'number', 'default' => 0 ),
					'height'   => array( 'type' => 'number', 'default' => 0 ),
					'scene'    => array( 'type' => 'string', 'default' => '' ),
				),
				'render_callback' => static function ( $a ) {
					return self::shortcode(
						array(
							'id'     => $a['property'] ? $a['property'] : '',
							'height' => $a['height'] ? $a['height'] : '',
							'scene'  => $a['scene'],
						)
					);
				},
			)
		);
	}

	private static function enqueue( $pano ) {
		wp_enqueue_style( 'wbwvt' );
		if ( $pano ) {
			wp_enqueue_style( 'pannellum' );
			wp_enqueue_script( 'pannellum' );
		}
		wp_enqueue_script( 'wbwvt' );
		wp_localize_script(
			'wbwvt',
			'WBWVT',
			array(
				'i18n' => array(
					'loading' => __( 'Loading the tour…', 'wbw-virtual-tour' ),
					'error'   => __( 'This 360° photo could not be shown on this device.', 'wbw-virtual-tour' ),
					'go'      => __( 'Go to', 'wbw-virtual-tour' ),
					'rooms'   => __( 'Rooms', 'wbw-virtual-tour' ),
					'full'    => __( 'Fullscreen', 'wbw-virtual-tour' ),
					'motion'  => __( 'Move your phone to look around', 'wbw-virtual-tour' ),
					'rotate'  => __( 'Auto-rotate', 'wbw-virtual-tour' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------ entry points */

	/**
	 * [wbw_virtual_tour] – id (property, default the current one), scene (first room), height (px),
	 * autoload (1 = start at once), autorotate (degrees per second, 0 = off), menu (0 hides the room list), title.
	 */
	public static function shortcode( $atts ) {
		$a   = shortcode_atts(
			array(
				'id'         => '',
				'scene'      => '',
				'height'     => '',
				'autoload'   => '',
				'autorotate' => '',
				'menu'       => '',
				'title'      => '',
			),
			$atts,
			'wbw_virtual_tour'
		);
		$pid = absint( $a['id'] );
		if ( ! $pid && 'wbw_property' === get_post_type() ) {
			$pid = get_the_ID();
		}
		if ( ! $pid ) {
			return current_user_can( 'edit_posts' ) ? '<p class="wbwvt-note">' . esc_html__( 'WBW Virtual Tour: add id="…" with the ID of a property.', 'wbw-virtual-tour' ) . '</p>' : '';
		}
		$args = array();
		foreach ( array( 'scene', 'height', 'autoload', 'autorotate', 'menu' ) as $k ) {
			if ( '' !== $a[ $k ] ) {
				$args[ $k ] = $a[ $k ];
			}
		}
		$out = self::tour( $pid, $args );
		if ( '' !== $out && '' !== $a['title'] ) {
			$out = '<h3 class="wbwvt-title">' . esc_html( $a['title'] ) . '</h3>' . $out;
		}
		return $out;
	}

	/** Replaces the "Virtual tour" section of WBW Property Details Pro. */
	public static function details_pro( $html, $section, $d ) {
		if ( 'tour' !== $section ) {
			return $html;
		}
		$o = WBWVT_Core::options();
		if ( ! $o['pd_replace'] ) {
			return $html;
		}
		$t = self::tour( $d['id'] );
		if ( '' === $t ) {
			return $html;
		}
		$title = '' !== $o['title'] ? $o['title'] : __( 'Virtual tour', 'wbw-virtual-tour' );
		return '<section class="wbw-pd-box wbw-pd-s-tour" id="wbw-pd-tour"><h3 class="wbw-pd-h">' . esc_html( $title ) . '</h3>' . $t . '</section>';
	}

	/** Adds the tour to the basic Property Manager page when WBW Property Details Pro is not active. */
	public static function basic_single( $content ) {
		if ( defined( 'WBWPD_VERSION' ) || ! is_singular( 'wbw_property' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$o = WBWVT_Core::options();
		if ( ! $o['basic_page'] || has_shortcode( (string) get_post_field( 'post_content', get_the_ID() ), 'wbw_virtual_tour' ) ) {
			return $content;
		}
		$t = self::tour( get_the_ID() );
		if ( '' === $t ) {
			return $content;
		}
		$title = '' !== $o['title'] ? $o['title'] : __( 'Virtual tour', 'wbw-virtual-tour' );
		return $content . '<section class="wbwvt-section"><h2>' . esc_html( $title ) . '</h2>' . $t . '</section>';
	}

	/* ------------------------------------------------------------ html */

	private static function icon( $n ) {
		$p = array(
			'play' => '<path d="M8 5v14l11-7z" fill="currentColor" stroke="none"/>',
			'ext'  => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
		);
		return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p[ $n ] . '</svg>';
	}

	/** The tour of one property, or '' when it has none. */
	public static function tour( $pid, $args = array() ) {
		$t = WBWVT_Core::tour( $pid );
		if ( ! WBWVT_Core::has( $t ) ) {
			return '';
		}
		$o = WBWVT_Core::options();
		++self::$count;
		$h     = isset( $args['height'] ) ? min( 1200, max( 200, (int) $args['height'] ) ) : (int) $o['height'];
		$hm    = isset( $args['height'] ) ? min( $h, max( 200, (int) $o['height_m'] ) ) : (int) $o['height_m'];
		$color = sanitize_hex_color( $o['accent'] ) ? $o['accent'] : '#0e7c66';
		$style = '--wbwvt-h:' . $h . 'px;--wbwvt-hm:' . $hm . 'px;--wbwvt-accent:' . $color;
		$id    = 'wbwvt-' . (int) self::$count;
		$auto  = (int) ( $args['autoload'] ?? $o['autoload'] );

		if ( 'embed' === $t['mode'] || 'video' === $t['mode'] ) {
			self::enqueue( false );
			if ( 'embed' === $t['mode'] ) {
				$src   = WBWVT_Core::embed_url( $t['embed'] );
				$frame = '<iframe src="' . esc_url( $src ) . '" title="' . esc_attr__( 'Virtual tour', 'wbw-virtual-tour' ) . '" allow="fullscreen; xr-spatial-tracking; gyroscope; accelerometer; vr" allowfullscreen loading="lazy"></iframe>';
				$open  = $t['embed'];
			} else {
				$v     = WBWVT_Core::video( $t['video'] );
				$frame = ! empty( $v['embed'] )
					? '<iframe src="' . esc_url( $v['embed'] . ( $auto ? '' : '&autoplay=1' ) ) . '" title="' . esc_attr__( '360° video tour', 'wbw-virtual-tour' ) . '" allow="autoplay; fullscreen; gyroscope; accelerometer; picture-in-picture" allowfullscreen loading="lazy"></iframe>'
					: '<video src="' . esc_url( $v['file'] ) . '" controls playsinline preload="metadata"' . ( $auto ? '' : ' autoplay' ) . '></video>';
				$open  = $t['video'];
			}
			$poster = has_post_thumbnail( $pid ) ? get_the_post_thumbnail_url( $pid, 'large' ) : '';
			$out    = '<div class="wbwvt wbwvt-' . esc_attr( $t['mode'] ) . '" id="' . esc_attr( $id ) . '" style="' . esc_attr( $style ) . '"><div class="wbwvt-stage">';
			if ( $auto ) {
				$out .= $frame;
			} else {
				// The tour loads only when the visitor asks for it: the page stays fast and nothing is sent to the tour site before.
				$out .= '<template class="wbwvt-frame">' . $frame . '</template><button type="button" class="wbwvt-cover"' . ( $poster ? ' style="background-image:url(' . esc_url( $poster ) . ')"' : '' ) . '><span class="wbwvt-start">' . ( 'embed' === $t['mode'] ? '<i class="wbwvt-360" aria-hidden="true">360°</i>' : self::icon( 'play' ) ) . '<b>' . esc_html( 'embed' === $t['mode'] ? __( 'Start the virtual tour', 'wbw-virtual-tour' ) : __( 'Play the 360° video', 'wbw-virtual-tour' ) ) . '</b></span></button>';
			}
			$out .= '</div><p class="wbwvt-open"><a href="' . esc_url( $open ) . '" target="_blank" rel="noopener">' . self::icon( 'ext' ) . esc_html__( 'Open the tour in a new tab', 'wbw-virtual-tour' ) . '</a></p></div>';
			return $out;
		}

		$cfg = WBWVT_Core::viewer_config( $t, $o, $args );
		if ( ! $cfg['scenes'] ) {
			return '';
		}
		self::enqueue( true );
		$first = $cfg['scenes'][0];
		foreach ( $cfg['scenes'] as $s ) {
			if ( $s['id'] === $cfg['first'] ) {
				$first = $s;
			}
		}
		$out  = '<div class="wbwvt wbwvt-panorama" id="' . esc_attr( $id ) . '" style="' . esc_attr( $style ) . '" data-wbwvt="' . esc_attr( wp_json_encode( $cfg ) ) . '">';
		$out .= '<div class="wbwvt-stage"><div class="wbwvt-view" id="' . esc_attr( $id ) . '-view"></div>';
		if ( ! $cfg['autoload'] ) {
			$out .= '<button type="button" class="wbwvt-cover is-pano" style="background-image:url(' . esc_url( $first['prev'] ) . ')"><span class="wbwvt-start"><i class="wbwvt-360" aria-hidden="true">360°</i><b>' . esc_html__( 'Start the 360° tour', 'wbw-virtual-tour' ) . '</b><small>' . esc_html( sprintf( /* translators: %d: number of rooms */ _n( '%d room', '%d rooms', count( $cfg['scenes'] ), 'wbw-virtual-tour' ), count( $cfg['scenes'] ) ) ) . '</small></span></button>';
		}
		$out .= '<span class="wbwvt-room" aria-live="polite">' . esc_html( $first['title'] ) . '</span></div>';
		if ( $cfg['menu'] && count( $cfg['scenes'] ) > 1 ) {
			$out .= '<div class="wbwvt-menu" role="toolbar" aria-label="' . esc_attr__( 'Rooms', 'wbw-virtual-tour' ) . '">';
			foreach ( $cfg['scenes'] as $s ) {
				$out .= '<button type="button" data-scene="' . esc_attr( $s['id'] ) . '"' . ( $s['id'] === $first['id'] ? ' class="is-active" aria-pressed="true"' : ' aria-pressed="false"' ) . '><span class="wbwvt-th"><img src="' . esc_url( $s['thumb'] ) . '" alt="" loading="lazy"></span><span>' . esc_html( $s['title'] ) . '</span></button>';
			}
			$out .= '</div>';
		}
		return $out . '</div>';
	}
}
