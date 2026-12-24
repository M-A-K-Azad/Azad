<?php
/**
 * Settings, the list of photos and videos of a gallery, and WebP / AVIF image support.
 *
 * @package WBWPropertyGallery
 */

defined( 'ABSPATH' ) || exit;

class WBWPG_Core {

	const OPTION = 'wbwpg_settings';

	public static function init() {
		add_filter( 'upload_mimes', array( __CLASS__, 'mimes' ) );
		add_filter( 'image_editor_output_format', array( __CLASS__, 'output_format' ) );
	}

	/* ------------------------------------------------------------ settings */

	public static function layouts() {
		return array(
			'grid'       => __( 'Grid', 'wbw-property-gallery' ),
			'masonry'    => __( 'Masonry (photos keep their shape)', 'wbw-property-gallery' ),
			'thumbs'     => __( 'Big photo with thumbnails', 'wbw-property-gallery' ),
			'fullwidth'  => __( 'Full-width slider', 'wbw-property-gallery' ),
			'carousel'   => __( 'Carousel', 'wbw-property-gallery' ),
			'beforeafter' => __( 'Before and after', 'wbw-property-gallery' ),
		);
	}

	public static function ratios() {
		return array(
			'original' => __( 'Keep each photo\'s shape', 'wbw-property-gallery' ),
			'1/1'      => __( 'Square (1:1)', 'wbw-property-gallery' ),
			'4/3'      => '4:3',
			'3/2'      => '3:2',
			'16/9'     => __( 'Wide (16:9)', 'wbw-property-gallery' ),
		);
	}

	public static function defaults() {
		return array(
			'layout'       => 'grid',
			'columns'      => 3,
			'columns_m'    => 2,
			'ratio'        => '4/3',
			'gap'          => 10,
			'radius'       => 12,
			'limit'        => 9,
			'captions'     => 1,
			'lightbox'     => 1,
			'zoom'         => 1,
			'autoplay'     => 0,
			'videos'       => 1,
			'accent'       => '#0e7c66',
			'pd_replace'   => 1,
			'pd_layout'    => 'thumbs',
			'pd_pairs'     => 1,
			'webp'         => 0,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	/* ------------------------------------------------------------ image formats */

	/** AVIF and WebP uploads, also on WordPress versions that do not allow them yet. */
	public static function mimes( $m ) {
		$m['webp'] = 'image/webp';
		$m['avif'] = 'image/avif';
		return $m;
	}

	public static function webp_supported() {
		return wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
	}

	public static function avif_supported() {
		return wp_image_editor_supports( array( 'mime_type' => 'image/avif' ) );
	}

	/** When switched on, the smaller sizes WordPress makes of new JPEG and PNG uploads are saved as WebP (about 30 % lighter). */
	public static function output_format( $formats ) {
		if ( self::options()['webp'] && self::webp_supported() ) {
			$formats['image/jpeg'] = 'image/webp';
			$formats['image/png']  = 'image/webp';
		}
		return $formats;
	}

	/* ------------------------------------------------------------ videos */

	/** Turns a YouTube, Vimeo or video-file link into what the lightbox needs. */
	public static function video( $url, $title = '' ) {
		$url = esc_url_raw( trim( (string) $url ) );
		if ( ! $url ) {
			return null;
		}
		$v = array( 't' => 'v', 'url' => $url, 'cap' => $title, 'thumb' => '', 'embed' => '', 'file' => '' );
		if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
			$v['embed'] = 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0&playsinline=1';
			$v['thumb'] = 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg';
		} elseif ( preg_match( '~vimeo\.com/(?:video/)?(\d+)~', $url, $m ) ) {
			$v['embed'] = 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1';
		} elseif ( preg_match( '~\.(mp4|webm|ogv|mov)(\?.*)?$~i', $url ) ) {
			$v['file'] = $url;
		} else {
			return null;
		}
		return $v;
	}

	/* ------------------------------------------------------------ items */

	public static function image_item( $aid ) {
		$aid = absint( $aid );
		if ( ! $aid || ! wp_attachment_is_image( $aid ) ) {
			return null;
		}
		$full = wp_get_attachment_image_src( $aid, 'full' );
		if ( ! $full ) {
			return null;
		}
		$cap = wp_get_attachment_caption( $aid );
		$alt = (string) get_post_meta( $aid, '_wp_attachment_image_alt', true );
		return array(
			't'   => 'i',
			'id'  => $aid,
			'src' => $full[0],
			'w'   => (int) $full[1],
			'h'   => (int) $full[2],
			'cap' => (string) $cap,
			'alt' => '' !== $alt ? $alt : (string) $cap,
		);
	}

	/** Extra videos saved on a property (one list of { url, title }). */
	public static function property_videos( $pid ) {
		$v = get_post_meta( $pid, '_wbwpg_videos', true );
		return is_array( $v ) ? $v : array();
	}

	/** Before-and-after pairs saved on a property (list of { before, after, label }). */
	public static function property_pairs( $pid ) {
		$p   = get_post_meta( $pid, '_wbwpg_pairs', true );
		$out = array();
		foreach ( is_array( $p ) ? $p : array() as $pair ) {
			$b = absint( $pair['before'] ?? 0 );
			$a = absint( $pair['after'] ?? 0 );
			if ( $b && $a && wp_attachment_is_image( $b ) && wp_attachment_is_image( $a ) ) {
				$out[] = array( 'before' => $b, 'after' => $a, 'label' => (string) ( $pair['label'] ?? '' ) );
			}
		}
		return $out;
	}

	/**
	 * Every photo and video of a gallery.
	 *
	 * @param int        $pid    Property ID (0 = none).
	 * @param int[]|null $ids    Chosen attachment IDs instead of a property's photos.
	 * @param bool       $videos Add the property's videos.
	 */
	public static function items( $pid, $ids = null, $videos = true ) {
		$items = array();
		if ( null === $ids && $pid && function_exists( 'wbw_pm_get_property' ) ) {
			$d   = wbw_pm_get_property( $pid );
			$ids = $d ? $d['gallery_all'] : array();
		}
		foreach ( (array) $ids as $aid ) {
			$it = self::image_item( $aid );
			if ( $it ) {
				$items[] = $it;
			}
		}
		if ( $videos && $pid ) {
			$list = self::property_videos( $pid );
			$main = function_exists( 'wbw_pm_meta' ) ? (string) wbw_pm_meta( $pid, 'video_url' ) : '';
			if ( $main ) {
				array_unshift( $list, array( 'url' => $main, 'title' => __( 'Video tour', 'wbw-property-gallery' ) ) );
			}
			$seen = array();
			foreach ( $list as $row ) {
				$v = self::video( $row['url'] ?? '', $row['title'] ?? '' );
				if ( $v && ! isset( $seen[ $v['url'] ] ) ) {
					$seen[ $v['url'] ] = 1;
					if ( ! $v['thumb'] && $items ) {
						$v['thumb'] = wp_get_attachment_image_url( $items[0]['id'], 'medium_large' );
					}
					$items[] = $v;
				}
			}
		}
		return apply_filters( 'wbwpg_items', $items, $pid );
	}
}
