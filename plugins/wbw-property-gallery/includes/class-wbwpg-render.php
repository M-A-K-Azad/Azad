<?php
/**
 * Gallery HTML: shortcode, block, the property page (Details Pro or the basic Property Manager page).
 *
 * @package WBWPropertyGallery
 */

defined( 'ABSPATH' ) || exit;

class WBWPG_Render {

	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'wbw_pd_gallery_html', array( __CLASS__, 'details_pro' ), 10, 3 );
		add_filter( 'the_content', array( __CLASS__, 'basic_single' ), 25 );
	}

	public static function register() {
		wp_register_style( 'wbwpg', WBWPG_URL . 'assets/gallery.css', array(), WBWPG_VERSION );
		wp_register_script( 'wbwpg', WBWPG_URL . 'assets/gallery.js', array(), WBWPG_VERSION, true );
		add_shortcode( 'wbw_property_gallery', array( __CLASS__, 'shortcode' ) );
		wp_register_script( 'wbwpg-block', WBWPG_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWPG_VERSION, true );
		register_block_type(
			'wbw/property-gallery',
			array(
				'editor_script'   => 'wbwpg-block',
				'editor_style'    => 'wbwpg',
				'attributes'      => array(
					'layout'   => array( 'type' => 'string', 'default' => '' ),
					'columns'  => array( 'type' => 'number', 'default' => 0 ),
					'ratio'    => array( 'type' => 'string', 'default' => '' ),
					'property' => array( 'type' => 'number', 'default' => 0 ),
					'ids'      => array( 'type' => 'string', 'default' => '' ),
				),
				'render_callback' => static function ( $a ) {
					return self::shortcode(
						array(
							'layout'  => $a['layout'],
							'columns' => $a['columns'] ? $a['columns'] : '',
							'ratio'   => $a['ratio'],
							'id'      => $a['property'] ? $a['property'] : '',
							'ids'     => $a['ids'],
						)
					);
				},
			)
		);
	}

	public static function enqueue() {
		wp_enqueue_style( 'wbwpg' );
		wp_enqueue_script( 'wbwpg' );
		wp_localize_script(
			'wbwpg',
			'WBWPG',
			array(
				'i18n' => array(
					'close'  => __( 'Close', 'wbw-property-gallery' ),
					'prev'   => __( 'Previous', 'wbw-property-gallery' ),
					'next'   => __( 'Next', 'wbw-property-gallery' ),
					'zoom'   => __( 'Zoom', 'wbw-property-gallery' ),
					'full'   => __( 'Fullscreen', 'wbw-property-gallery' ),
					'of'     => __( 'of', 'wbw-property-gallery' ),
					'video'  => __( 'Play video', 'wbw-property-gallery' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------ entry points */

	/**
	 * [wbw_property_gallery] – attributes: id (property, default the current one), ids (attachment IDs instead),
	 * layout, columns, mobile_columns, ratio, limit, captions, lightbox, videos, autoplay (seconds), class.
	 */
	public static function shortcode( $atts ) {
		$o = WBWPG_Core::options();
		$a = shortcode_atts(
			array(
				'id'             => '',
				'ids'            => '',
				'layout'         => '',
				'columns'        => '',
				'mobile_columns' => '',
				'ratio'          => '',
				'limit'          => '',
				'captions'       => '',
				'lightbox'       => '',
				'videos'         => '',
				'autoplay'       => '',
				'class'          => '',
			),
			$atts,
			'wbw_property_gallery'
		);
		$pid = absint( $a['id'] );
		if ( ! $pid && '' === trim( $a['ids'] ) && 'wbw_property' === get_post_type() ) {
			$pid = get_the_ID();
		}
		$ids = '' !== trim( $a['ids'] ) ? array_filter( array_map( 'absint', explode( ',', $a['ids'] ) ) ) : null;
		$args = array();
		foreach ( array( 'layout', 'columns', 'ratio', 'limit', 'captions', 'lightbox', 'videos', 'autoplay' ) as $k ) {
			if ( '' !== $a[ $k ] ) {
				$args[ $k ] = $a[ $k ];
			}
		}
		if ( '' !== $a['mobile_columns'] ) {
			$args['columns_m'] = $a['mobile_columns'];
		}
		if ( $pid && ! isset( $args['layout'] ) ) {
			$own = (string) get_post_meta( $pid, '_wbwpg_layout', true );
			if ( $own ) {
				$args['layout'] = $own;
			}
		}
		$args['class'] = $a['class'];
		return self::gallery( $pid, $ids, $args );
	}

	/** Replaces the photo area of WBW Property Details Pro. */
	public static function details_pro( $html, $d, $layout ) {
		$o = WBWPG_Core::options();
		if ( ! $o['pd_replace'] ) {
			return $html;
		}
		$own  = (string) get_post_meta( $d['id'], '_wbwpg_layout', true );
		$args = array( 'layout' => $own ? $own : $o['pd_layout'], 'context' => 'property' );
		$out  = self::gallery( $d['id'], null, $args );
		if ( $o['pd_pairs'] && 'beforeafter' !== $args['layout'] ) {
			$out .= self::gallery( $d['id'], null, array( 'layout' => 'beforeafter', 'only_pairs' => true ) );
		}
		return '' !== $out ? $out : $html;
	}

	/** The basic property page of Property Manager (no Details Pro): swap its small thumbnails for the gallery. */
	public static function basic_single( $content ) {
		if ( defined( 'WBWPD_VERSION' ) || ! is_singular( 'wbw_property' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$o = WBWPG_Core::options();
		if ( ! $o['pd_replace'] ) {
			return $content;
		}
		$g = self::gallery( get_the_ID(), null, array( 'layout' => $o['pd_layout'], 'context' => 'property' ) );
		if ( '' === $g ) {
			return $content;
		}
		$content = preg_replace( '~<div class="wbwpm-gal">.*?</div>~s', '', $content, 1 );
		return $g . $content;
	}

	/* ------------------------------------------------------------ html */

	private static function img( $aid, $size, $eager, $class = '' ) {
		$src = wp_get_attachment_image_src( $aid, $size );
		$ar  = ( $src && $src[1] && $src[2] ) ? '--ar:' . (int) $src[1] . '/' . (int) $src[2] : '';
		return wp_get_attachment_image(
			$aid,
			$size,
			false,
			array(
				'loading'  => $eager ? 'eager' : 'lazy',
				'decoding' => 'async',
				'class'    => trim( 'wbwpg-img ' . $class ),
				'style'    => $ar,
			)
		);
	}

	private static function icon( $n ) {
		$p = array(
			'play'  => '<path d="M8 5v14l11-7z" fill="currentColor" stroke="none"/>',
			'left'  => '<path d="M15 18l-6-6 6-6"/>',
			'right' => '<path d="M9 18l6-6-6-6"/>',
			'grid'  => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
			'swap'  => '<path d="M8 7l-4 5 4 5M16 7l4 5-4 5"/>',
		);
		return '<svg class="wbwpg-ic" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p[ $n ] . '</svg>';
	}

	/** A photo or video tile that opens the lightbox. */
	private static function tile( $it, $i, $size, $eager, $captions, $extra = '' ) {
		$label = 'v' === $it['t'] ? __( 'Play video', 'wbw-property-gallery' ) : ( $it['alt'] ? $it['alt'] : __( 'Open photo', 'wbw-property-gallery' ) );
		$h     = '<a class="wbwpg-tile' . ( 'v' === $it['t'] ? ' is-video' : '' ) . '" href="' . esc_url( 'v' === $it['t'] ? $it['url'] : $it['src'] ) . '" data-i="' . (int) $i . '" aria-label="' . esc_attr( $label ) . '">';
		if ( 'v' === $it['t'] ) {
			$h .= $it['thumb'] ? '<img class="wbwpg-img" src="' . esc_url( $it['thumb'] ) . '" alt="" loading="lazy" decoding="async">' : '<span class="wbwpg-img wbwpg-vbg"></span>';
			$h .= '<span class="wbwpg-play">' . self::icon( 'play' ) . '</span>';
		} else {
			$h .= self::img( $it['id'], $size, $eager );
		}
		if ( $captions && '' !== $it['cap'] ) {
			$h .= '<span class="wbwpg-cap">' . esc_html( $it['cap'] ) . '</span>';
		}
		return $h . $extra . '</a>';
	}

	/**
	 * Builds one gallery.
	 *
	 * @param int        $pid  Property ID or 0.
	 * @param int[]|null $ids  Chosen attachment IDs.
	 * @param array      $args Overrides of the settings.
	 */
	public static function gallery( $pid, $ids = null, $args = array() ) {
		$o      = WBWPG_Core::options();
		$layout = isset( $args['layout'] ) && isset( WBWPG_Core::layouts()[ $args['layout'] ] ) ? $args['layout'] : $o['layout'];
		$cols   = min( 8, max( 1, (int) ( $args['columns'] ?? $o['columns'] ) ) );
		$cols_m = min( 4, max( 1, (int) ( $args['columns_m'] ?? $o['columns_m'] ) ) );
		$ratio  = isset( $args['ratio'] ) && isset( WBWPG_Core::ratios()[ str_replace( ':', '/', $args['ratio'] ) ] ) ? str_replace( ':', '/', $args['ratio'] ) : $o['ratio'];
		$limit  = max( 0, (int) ( $args['limit'] ?? $o['limit'] ) );
		$caps   = (bool) (int) ( $args['captions'] ?? $o['captions'] );
		$lb     = (bool) (int) ( $args['lightbox'] ?? $o['lightbox'] );
		$vids   = (bool) (int) ( $args['videos'] ?? $o['videos'] );
		$auto   = max( 0, (int) ( $args['autoplay'] ?? $o['autoplay'] ) );

		if ( 'beforeafter' === $layout ) {
			return self::before_after( $pid, $o, $args );
		}
		$items = WBWPG_Core::items( $pid, $ids, $vids );
		if ( ! $items ) {
			return '';
		}
		self::enqueue();
		++self::$count;
		$n     = count( $items );
		$has_v = (bool) array_filter( $items, static function ( $it ) { return 'v' === $it['t']; } );
		$style = sprintf(
			'--wbwpg-c:%d;--wbwpg-cm:%d;--wbwpg-gap:%dpx;--wbwpg-r:%dpx;--wbwpg-ratio:%s;--wbwpg-accent:%s',
			$cols,
			$cols_m,
			(int) $o['gap'],
			(int) $o['radius'],
			'original' === $ratio ? 'auto' : $ratio,
			sanitize_hex_color( $o['accent'] ) ? $o['accent'] : '#0e7c66'
		);
		$data  = array_map(
			static function ( $it ) {
				return 'v' === $it['t']
					? array( 't' => 'v', 'embed' => $it['embed'], 'file' => $it['file'], 'cap' => $it['cap'], 'thumb' => $it['thumb'] )
					: array( 't' => 'i', 'src' => $it['src'], 'w' => $it['w'], 'h' => $it['h'], 'cap' => $it['cap'], 'alt' => $it['alt'] );
			},
			$items
		);
		$cfg   = array( 'lb' => $lb ? 1 : 0, 'zoom' => $o['zoom'] ? 1 : 0, 'auto' => $auto );
		$cls   = 'wbwpg wbwpg-' . $layout . ( 'original' === $ratio ? ' is-natural' : '' ) . ( 'property' === ( $args['context'] ?? '' ) ? ' is-property' : '' ) . ( ! empty( $args['class'] ) ? ' ' . implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $args['class'] ) ) ) : '' );
		$h     = '<div class="' . esc_attr( $cls ) . '" style="' . esc_attr( $style ) . '" data-wbwpg="' . esc_attr( wp_json_encode( $cfg ) ) . '" id="wbwpg-' . (int) self::$count . '">';
		$h    .= '<script type="application/json" class="wbwpg-data">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';

		switch ( $layout ) {
			case 'thumbs':
				$h .= '<div class="wbwpg-stage">';
				foreach ( $items as $i => $it ) {
					$h .= '<div class="wbwpg-frame' . ( $i ? '' : ' is-active' ) . '"' . ( $i ? ' hidden' : '' ) . '>' . self::tile( $it, $i, 'large', 0 === $i, $caps ) . '</div>';
				}
				if ( $n > 1 ) {
					$h .= self::arrows() . '<span class="wbwpg-count"><b>1</b> / ' . (int) $n . '</span>';
				}
				$h .= '</div>';
				if ( $n > 1 ) {
					$h .= '<div class="wbwpg-strip" role="tablist">';
					foreach ( $items as $i => $it ) {
						$thumb = 'v' === $it['t'] ? ( $it['thumb'] ? '<img src="' . esc_url( $it['thumb'] ) . '" alt="" loading="lazy">' : '' ) . '<span class="wbwpg-play is-small">' . self::icon( 'play' ) . '</span>' : self::img( $it['id'], 'thumbnail', false );
						$h    .= '<button type="button" class="wbwpg-th' . ( $i ? '' : ' is-active' ) . '" data-go="' . (int) $i . '" aria-label="' . esc_attr( sprintf( /* translators: %d: number */ __( 'Show item %d', 'wbw-property-gallery' ), $i + 1 ) ) . '">' . $thumb . '</button>';
					}
					$h .= '</div>';
				}
				break;

			case 'fullwidth':
			case 'carousel':
				$h .= '<div class="wbwpg-viewport"><div class="wbwpg-track" tabindex="0">';
				foreach ( $items as $i => $it ) {
					$h .= '<div class="wbwpg-slide">' . self::tile( $it, $i, 'fullwidth' === $layout ? 'full' : 'medium_large', 0 === $i || ( 'carousel' === $layout && $i < $cols ), $caps ) . '</div>';
				}
				$h .= '</div>' . ( $n > 1 ? self::arrows() : '' );
				if ( 'fullwidth' === $layout && $n > 1 ) {
					$h .= '<span class="wbwpg-count"><b>1</b> / ' . (int) $n . '</span>';
				}
				$h .= '</div>';
				if ( 'fullwidth' === $layout && $n > 1 && $n <= 20 ) {
					$h .= '<div class="wbwpg-dots">';
					for ( $i = 0; $i < $n; $i++ ) {
						$h .= '<button type="button" data-go="' . (int) $i . '"' . ( $i ? '' : ' class="is-active"' ) . ' aria-label="' . esc_attr( sprintf( /* translators: %d: number */ __( 'Show item %d', 'wbw-property-gallery' ), $i + 1 ) ) . '"></button>';
					}
					$h .= '</div>';
				}
				break;

			default: // grid and masonry.
				$show = $limit ? min( $limit, $n ) : $n;
				$h   .= '<div class="wbwpg-tiles">';
				for ( $i = 0; $i < $show; $i++ ) {
					$more = ( $i === $show - 1 && $n > $show ) ? '<span class="wbwpg-more">+' . (int) ( $n - $show ) . '</span>' : '';
					$h   .= self::tile( $items[ $i ], $i, 'medium_large', $i < $cols, $caps && ! $more, $more );
				}
				$h .= '</div>';
				if ( $n > 1 && $lb ) {
					/* translators: %d: number of photos and videos */
					$h .= '<button type="button" class="wbwpg-all" data-go="0">' . self::icon( 'grid' ) . esc_html( sprintf( $has_v ? _n( 'View %d item', 'View all %d photos and videos', $n, 'wbw-property-gallery' ) : _n( 'View %d photo', 'View all %d photos', $n, 'wbw-property-gallery' ), $n ) ) . '</button>';
				}
		}
		return $h . '</div>';
	}

	private static function arrows() {
		return '<button type="button" class="wbwpg-nav is-prev" aria-label="' . esc_attr__( 'Previous', 'wbw-property-gallery' ) . '">' . self::icon( 'left' ) . '</button><button type="button" class="wbwpg-nav is-next" aria-label="' . esc_attr__( 'Next', 'wbw-property-gallery' ) . '">' . self::icon( 'right' ) . '</button>';
	}

	/** Before-and-after sliders: drag the handle to compare two photos of the same room. */
	private static function before_after( $pid, $o, $args ) {
		$pairs = $pid ? WBWPG_Core::property_pairs( $pid ) : array();
		if ( ! $pairs ) {
			if ( ! empty( $args['only_pairs'] ) ) {
				return '';
			}
			$args['layout'] = 'grid';
			return self::gallery( $pid, null, $args );
		}
		self::enqueue();
		$h = '<div class="wbwpg wbwpg-beforeafter" style="--wbwpg-r:' . (int) $o['radius'] . 'px;--wbwpg-accent:' . esc_attr( $o['accent'] ) . '">';
		if ( ! empty( $args['only_pairs'] ) ) {
			$h .= '<h3 class="wbwpg-ba-title">' . esc_html__( 'Before and after', 'wbw-property-gallery' ) . '</h3>';
		}
		$h .= '<div class="wbwpg-ba-list">';
		foreach ( $pairs as $p ) {
			$h .= '<figure class="wbwpg-ba" style="--pos:50%"><div class="wbwpg-ba-box">';
			$h .= self::img( $p['after'], 'large', false, 'is-after' );
			$h .= '<div class="wbwpg-ba-before">' . self::img( $p['before'], 'large', false, 'is-before' ) . '</div>';
			$h .= '<span class="wbwpg-ba-tag is-b">' . esc_html__( 'Before', 'wbw-property-gallery' ) . '</span><span class="wbwpg-ba-tag is-a">' . esc_html__( 'After', 'wbw-property-gallery' ) . '</span>';
			$h .= '<span class="wbwpg-ba-handle" aria-hidden="true">' . self::icon( 'swap' ) . '</span>';
			$h .= '<input type="range" min="0" max="100" value="50" class="wbwpg-ba-range" aria-label="' . esc_attr__( 'Drag to compare before and after', 'wbw-property-gallery' ) . '">';
			$h .= '</div>' . ( '' !== $p['label'] ? '<figcaption>' . esc_html( $p['label'] ) . '</figcaption>' : '' ) . '</figure>';
		}
		return $h . '</div></div>';
	}
}
