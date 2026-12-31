<?php
/**
 * Floor plan output: shortcode, block, WBW Property Details Pro section and the basic Property Manager page.
 *
 * @package WBWFloorPlans
 */

defined( 'ABSPATH' ) || exit;

class WBWFP_Render {

	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'wbw_pd_section_html', array( __CLASS__, 'details_pro' ), 10, 3 );
		add_filter( 'the_content', array( __CLASS__, 'basic_single' ), 27 );
	}

	public static function register() {
		wp_register_style( 'wbwfp', WBWFP_URL . 'assets/plans.css', array(), WBWFP_VERSION );
		wp_register_script( 'wbwfp', WBWFP_URL . 'assets/plans.js', array(), WBWFP_VERSION, true );
		add_shortcode( 'wbw_property_floor_plans', array( __CLASS__, 'shortcode' ) );
		wp_register_script( 'wbwfp-block', WBWFP_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWFP_VERSION, true );
		register_block_type(
			'wbw/floor-plans',
			array(
				'editor_script'   => 'wbwfp-block',
				'editor_style'    => 'wbwfp',
				'attributes'      => array(
					'property' => array( 'type' => 'number', 'default' => 0 ),
					'layout'   => array( 'type' => 'string', 'default' => '' ),
				),
				'render_callback' => static function ( $a ) {
					return self::shortcode(
						array(
							'id'     => $a['property'] ? $a['property'] : '',
							'layout' => $a['layout'],
						)
					);
				},
			)
		);
	}

	private static function enqueue() {
		wp_enqueue_style( 'wbwfp' );
		wp_enqueue_script( 'wbwfp' );
		wp_localize_script(
			'wbwfp',
			'WBWFP',
			array(
				'i18n' => array(
					'close'    => __( 'Close', 'wbw-floor-plans' ),
					'zoomIn'   => __( 'Zoom in', 'wbw-floor-plans' ),
					'zoomOut'  => __( 'Zoom out', 'wbw-floor-plans' ),
					'reset'    => __( 'Fit to screen', 'wbw-floor-plans' ),
					'download' => __( 'Download', 'wbw-floor-plans' ),
				),
			)
		);
	}

	/** [wbw_property_floor_plans] – id (default the current property), layout (tabs, accordion, thumbs, stack), floor (number of the floor shown first, from 1), rooms="0", download="0", title. */
	public static function shortcode( $atts ) {
		$a   = shortcode_atts(
			array(
				'id'       => '',
				'layout'   => '',
				'floor'    => '',
				'rooms'    => '',
				'download' => '',
				'title'    => '',
			),
			$atts,
			'wbw_property_floor_plans'
		);
		$pid = absint( $a['id'] );
		if ( ! $pid && 'wbw_property' === get_post_type() ) {
			$pid = get_the_ID();
		}
		if ( ! $pid ) {
			return current_user_can( 'edit_posts' ) ? '<p class="wbwfp-note">' . esc_html__( 'WBW Floor Plans: add id="…" with the ID of a property.', 'wbw-floor-plans' ) . '</p>' : '';
		}
		$args = array();
		foreach ( array( 'layout', 'floor', 'rooms', 'download' ) as $k ) {
			if ( '' !== $a[ $k ] ) {
				$args[ $k ] = $a[ $k ];
			}
		}
		$out = self::plans( $pid, $args );
		return ( '' !== $out && '' !== $a['title'] ) ? '<h3 class="wbwfp-title">' . esc_html( $a['title'] ) . '</h3>' . $out : $out;
	}

	public static function details_pro( $html, $section, $d ) {
		if ( 'floorplans' !== $section ) {
			return $html;
		}
		$o = WBWFP_Core::options();
		if ( ! $o['pd_replace'] ) {
			return $html;
		}
		$p = self::plans( $d['id'] );
		if ( '' === $p ) {
			return $html;
		}
		$title = '' !== $o['title'] ? $o['title'] : __( 'Floor plans', 'wbw-floor-plans' );
		return '<section class="wbw-pd-box wbw-pd-s-floorplans" id="wbw-pd-floorplans"><h3 class="wbw-pd-h">' . esc_html( $title ) . '</h3>' . $p . '</section>';
	}

	public static function basic_single( $content ) {
		if ( defined( 'WBWPD_VERSION' ) || ! is_singular( 'wbw_property' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$o = WBWFP_Core::options();
		if ( ! $o['basic_page'] || has_shortcode( (string) get_post_field( 'post_content', get_the_ID() ), 'wbw_property_floor_plans' ) ) {
			return $content;
		}
		$p = self::plans( get_the_ID() );
		if ( '' === $p ) {
			return $content;
		}
		$title = '' !== $o['title'] ? $o['title'] : __( 'Floor plans', 'wbw-floor-plans' );
		return $content . '<section class="wbwfp-section"><h2>' . esc_html( $title ) . '</h2>' . $p . '</section>';
	}

	/* ------------------------------------------------------------ html */

	private static function icon( $n ) {
		$p = array(
			'zoom' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M11 8v6M8 11h6"/>',
			'down' => '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',
			'pdf'  => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
			'360'  => '<circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/>',
			'area' => '<path d="M4 4h16v16H4z"/><path d="M4 9h5V4M20 15h-5v5"/>',
			'bed'  => '<path d="M3 18v-7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v7M3 14h18M7 9V6h4v3"/>',
			'bath' => '<path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4zM6 12V6a2 2 0 0 1 4 0"/>',
		);
		return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p[ $n ] . '</svg>';
	}

	/** The plan picture: an image that opens the zoom viewer, or the PDF with its preview. */
	private static function figure( $f, $o, $eager ) {
		$aid   = $f['file'];
		$label = '' !== $f['name'] ? $f['name'] : __( 'Floor plan', 'wbw-floor-plans' );
		if ( WBWFP_Core::is_pdf( $aid ) ) {
			$url  = wp_get_attachment_url( $aid );
			$prev = wp_get_attachment_image( $aid, 'large', false, array( 'class' => 'wbwfp-img', 'loading' => $eager ? 'eager' : 'lazy', 'alt' => $label ) );
			return '<figure class="wbwfp-plan is-pdf"><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener" class="wbwfp-pdf">' . ( $prev ? $prev : '<span class="wbwfp-pdf-ph">' . self::icon( 'pdf' ) . '</span>' ) . '<span class="wbwfp-badge">' . self::icon( 'pdf' ) . esc_html__( 'Open the PDF plan', 'wbw-floor-plans' ) . '</span></a></figure>';
		}
		$full = wp_get_attachment_image_url( $aid, 'full' );
		$img  = wp_get_attachment_image( $aid, 'large', false, array( 'class' => 'wbwfp-img', 'loading' => $eager ? 'eager' : 'lazy', 'decoding' => 'async', 'alt' => $label ) );
		if ( ! $o['zoom'] ) {
			return '<figure class="wbwfp-plan">' . $img . '</figure>';
		}
		return '<figure class="wbwfp-plan"><button type="button" class="wbwfp-open" data-full="' . esc_url( $full ) . '" data-title="' . esc_attr( $label ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: floor name */ __( 'Zoom into the plan of %s', 'wbw-floor-plans' ), $label ) ) . '">' . $img . '<span class="wbwfp-badge">' . self::icon( 'zoom' ) . esc_html__( 'Click to zoom', 'wbw-floor-plans' ) . '</span></button></figure>';
	}

	private static function details( $f, $o, $scenes ) {
		$h     = '';
		$facts = array();
		if ( $o['facts'] ) {
			foreach ( array( 'size' => 'area', 'beds' => 'bed', 'baths' => 'bath' ) as $k => $ic ) {
				if ( '' !== $f[ $k ] ) {
					$lab     = 'size' === $k ? $f[ $k ] : ( 'beds' === $k ? sprintf( /* translators: %s: number */ _n( '%s bedroom', '%s bedrooms', max( 1, (int) $f[ $k ] ), 'wbw-floor-plans' ), $f[ $k ] ) : sprintf( /* translators: %s: number */ _n( '%s bathroom', '%s bathrooms', max( 1, (int) $f[ $k ] ), 'wbw-floor-plans' ), $f[ $k ] ) );
					$facts[] = '<li>' . self::icon( $ic ) . esc_html( $lab ) . '</li>';
				}
			}
		}
		if ( $facts ) {
			$h .= '<ul class="wbwfp-facts">' . implode( '', $facts ) . '</ul>';
		}
		if ( '' !== $f['desc'] ) {
			$h .= '<div class="wbwfp-desc">' . wpautop( esc_html( $f['desc'] ) ) . '</div>';
		}
		if ( $o['rooms'] && $f['rooms'] ) {
			$h .= '<table class="wbwfp-rooms"><thead><tr><th scope="col">' . esc_html__( 'Room', 'wbw-floor-plans' ) . '</th><th scope="col">' . esc_html__( 'Size', 'wbw-floor-plans' ) . '</th><th scope="col">' . esc_html__( 'Area', 'wbw-floor-plans' ) . '</th></tr></thead><tbody>';
			foreach ( $f['rooms'] as $r ) {
				$v360 = ( '' !== $r['scene'] && isset( $scenes[ $r['scene'] ] ) ) ? ' <a class="wbwfp-360" href="#tour-' . esc_attr( $r['scene'] ) . '" data-scene="' . esc_attr( $r['scene'] ) . '">' . self::icon( '360' ) . esc_html__( 'View in 360°', 'wbw-floor-plans' ) . '</a>' : '';
				$h   .= '<tr><th scope="row">' . esc_html( $r['name'] ) . $v360 . '</th><td>' . esc_html( $r['dims'] ) . '</td><td>' . esc_html( $r['area'] ) . '</td></tr>';
			}
			$h .= '</tbody></table>';
		}
		if ( $o['download'] ) {
			$file = $f['pdf'] ? $f['pdf'] : $f['file'];
			$url  = wp_get_attachment_url( $file );
			if ( $url ) {
				$h .= '<p class="wbwfp-dl"><a class="wbwfp-btn" href="' . esc_url( $url ) . '" download>' . self::icon( 'down' ) . esc_html( WBWFP_Core::is_pdf( $file ) ? __( 'Download the plan (PDF)', 'wbw-floor-plans' ) : __( 'Download the plan', 'wbw-floor-plans' ) ) . '</a></p>';
			}
		}
		return $h;
	}

	private static function panel( $f, $o, $scenes, $eager ) {
		$side = self::details( $f, $o, $scenes );
		return '<div class="wbwfp-body' . ( '' === $side ? ' is-plain' : '' ) . '">' . self::figure( $f, $o, $eager ) . ( '' !== $side ? '<div class="wbwfp-info">' . $side . '</div>' : '' ) . '</div>';
	}

	/** All floors of one property, or '' when it has none. */
	public static function plans( $pid, $args = array() ) {
		$floors = WBWFP_Core::plans( $pid );
		if ( ! $floors ) {
			return '';
		}
		$o = WBWFP_Core::options();
		foreach ( array( 'rooms', 'download' ) as $k ) {
			if ( isset( $args[ $k ] ) ) {
				$o[ $k ] = (int) $args[ $k ];
			}
		}
		$layout = isset( $args['layout'] ) && isset( WBWFP_Core::layouts()[ $args['layout'] ] ) ? $args['layout'] : $o['layout'];
		$scenes = defined( 'WBWVT_VERSION' ) ? WBWFP_Core::tour_scenes( $pid ) : array();
		$n      = count( $floors );
		$open   = min( $n - 1, max( 0, (int) ( $args['floor'] ?? 1 ) - 1 ) );
		$uid    = 'wbwfp-' . ( ++self::$count );
		$color  = sanitize_hex_color( $o['accent'] ) ? $o['accent'] : '#0e7c66';
		self::enqueue();
		if ( 1 === $n && 'stack' !== $layout ) {
			$layout = 'single';
		}
		$h = '<div class="wbwfp wbwfp-' . esc_attr( $layout ) . '" id="' . esc_attr( $uid ) . '" style="--wbwfp-accent:' . esc_attr( $color ) . '">';
		switch ( $layout ) {
			case 'accordion':
				foreach ( $floors as $i => $f ) {
					$h .= '<details class="wbwfp-acc"' . ( $i === $open ? ' open' : '' ) . '><summary><span>' . esc_html( $f['name'] ) . '</span>' . ( '' !== $f['size'] ? '<small>' . esc_html( $f['size'] ) . '</small>' : '' ) . '</summary>' . self::panel( $f, $o, $scenes, $i === $open ) . '</details>';
				}
				break;
			case 'stack':
				foreach ( $floors as $i => $f ) {
					$h .= '<section class="wbwfp-floor"><h4 class="wbwfp-fname">' . esc_html( $f['name'] ) . '</h4>' . self::panel( $f, $o, $scenes, 0 === $i ) . '</section>';
				}
				break;
			case 'single':
				$h .= self::panel( $floors[0], $o, $scenes, true );
				break;
			default: // tabs and thumbs.
				$nav = '<div class="wbwfp-nav" role="tablist" aria-label="' . esc_attr__( 'Floors', 'wbw-floor-plans' ) . '">';
				foreach ( $floors as $i => $f ) {
					$inner = 'thumbs' === $layout && ! WBWFP_Core::is_pdf( $f['file'] ) ? wp_get_attachment_image( $f['file'], 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ) . '<span>' . esc_html( $f['name'] ) . '</span>' : esc_html( $f['name'] );
					$nav  .= '<button type="button" role="tab" id="' . esc_attr( $uid . '-t' . $i ) . '" aria-controls="' . esc_attr( $uid . '-p' . $i ) . '" aria-selected="' . ( $i === $open ? 'true' : 'false' ) . '" tabindex="' . ( $i === $open ? '0' : '-1' ) . '">' . $inner . '</button>';
				}
				$nav   .= '</div>';
				$panels = '';
				foreach ( $floors as $i => $f ) {
					$panels .= '<div class="wbwfp-panel" role="tabpanel" id="' . esc_attr( $uid . '-p' . $i ) . '" aria-labelledby="' . esc_attr( $uid . '-t' . $i ) . '"' . ( $i === $open ? '' : ' hidden' ) . '>' . self::panel( $f, $o, $scenes, $i === $open ) . '</div>';
				}
				$h .= 'thumbs' === $layout ? $panels . $nav : $nav . $panels;
		}
		return $h . '</div>';
	}
}
