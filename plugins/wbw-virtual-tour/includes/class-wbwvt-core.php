<?php
/**
 * Settings, the tour saved on each property and the viewer configuration.
 *
 * A tour (post meta _wbwvt_tour) is:
 *   mode    'panorama' | 'embed' | 'video'
 *   scenes  [ { id, title, image (attachment ID), yaw, pitch, hfov, spots: [ { kind: door|info, yaw, pitch, text, to } ] } ]
 *   first   scene id
 *   embed   Matterport, Kuula or any https tour link
 *   video   YouTube / Vimeo (360°) or .mp4 link
 *
 * @package WBWVirtualTour
 */

defined( 'ABSPATH' ) || exit;

class WBWVT_Core {

	const OPTION = 'wbwvt_settings';
	const META   = '_wbwvt_tour';

	public static function defaults() {
		return array(
			'height'      => 520,
			'height_m'    => 360,
			'autoload'    => 0,
			'autorotate'  => 2,
			'hfov'        => 100,
			'compass'     => 0,
			'zoom_btns'   => 1,
			'fullscreen'  => 1,
			'motion'      => 1,
			'menu'        => 1,
			'quality'     => 'standard',
			'fade'        => 1,
			'accent'      => '#0e7c66',
			'pd_replace'  => 1,
			'basic_page'  => 1,
			'title'       => '',
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $o ) ? $o : array() );
	}

	public static function modes() {
		return array(
			'panorama' => __( '360° photos (your own panoramas)', 'wbw-virtual-tour' ),
			'embed'    => __( 'Tour link (Matterport, Kuula, …)', 'wbw-virtual-tour' ),
			'video'    => __( '360° video (YouTube, Vimeo or .mp4)', 'wbw-virtual-tour' ),
		);
	}

	/* ------------------------------------------------------------ links */

	/**
	 * Turns a tour link into an embeddable https URL, or '' when it cannot be embedded.
	 * Matterport and Kuula share links are turned into their player links.
	 */
	public static function embed_url( $url ) {
		$url = trim( (string) $url );
		if ( ! preg_match( '~^https://~i', $url ) || ! wp_http_validate_url( $url ) ) {
			return '';
		}
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( preg_match( '~(?:^|\.)matterport\.com$~', $host ) && preg_match( '~[?&]m=([A-Za-z0-9]+)~', $url, $m ) ) {
			return 'https://my.matterport.com/show/?m=' . $m[1] . '&play=1&qs=1';
		}
		if ( preg_match( '~(?:^|\.)kuula\.co$~', $host ) && preg_match( '~/(?:share|post)/(?:collection/)?([A-Za-z0-9]+)~', $url, $m ) ) {
			return false !== strpos( $url, '/collection/' ) ? 'https://kuula.co/share/collection/' . $m[1] . '?fs=1&vr=1&thumbs=1&info=0&logo=0' : 'https://kuula.co/share/' . $m[1] . '?fs=1&vr=1&info=0&logo=0';
		}
		return esc_url_raw( $url );
	}

	/** A YouTube, Vimeo or video-file link as [ 'embed' => iframe URL ] or [ 'file' => URL ]. */
	public static function video( $url ) {
		$url = trim( (string) $url );
		if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m ) ) {
			return array( 'embed' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&playsinline=1' );
		}
		if ( preg_match( '~vimeo\.com/(?:video/)?(\d+)~', $url, $m ) ) {
			return array( 'embed' => 'https://player.vimeo.com/video/' . $m[1] );
		}
		if ( preg_match( '~^https?://\S+\.(?:mp4|webm|mov)(?:\?\S*)?$~i', $url ) ) {
			return array( 'file' => esc_url_raw( $url ) );
		}
		return array();
	}

	/* ------------------------------------------------------------ tour data */

	private static function num( $v, $min, $max, $def = 0 ) {
		return is_numeric( $v ) ? round( max( $min, min( $max, (float) $v ) ), 2 ) : $def;
	}

	/** Cleans a tour posted from the editor (JSON already decoded). Images must be images from the media library. */
	public static function sanitize_tour( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$mode  = isset( $in['mode'] ) && isset( self::modes()[ $in['mode'] ] ) ? $in['mode'] : 'panorama';
		$ids   = array();
		$clean = array();
		foreach ( array_slice( (array) ( $in['scenes'] ?? array() ), 0, 40 ) as $s ) {
			if ( ! is_array( $s ) ) {
				continue;
			}
			$img = absint( $s['image'] ?? 0 );
			$id  = sanitize_key( $s['id'] ?? '' );
			if ( ! $img || ! wp_attachment_is_image( $img ) || ! $id || isset( $ids[ $id ] ) ) {
				continue;
			}
			$ids[ $id ] = true;
			$clean[]    = array(
				'id'    => $id,
				'title' => sanitize_text_field( $s['title'] ?? '' ),
				'image' => $img,
				'yaw'   => self::num( $s['yaw'] ?? 0, -180, 180 ),
				'pitch' => self::num( $s['pitch'] ?? 0, -90, 90 ),
				'hfov'  => self::num( $s['hfov'] ?? 0, 0, 120 ),
				'spots' => (array) ( $s['spots'] ?? array() ),
			);
		}
		foreach ( $clean as &$s ) {
			$spots = array();
			foreach ( array_slice( $s['spots'], 0, 30 ) as $h ) {
				if ( ! is_array( $h ) ) {
					continue;
				}
				$kind = ( $h['kind'] ?? '' ) === 'info' ? 'info' : 'door';
				$to   = sanitize_key( $h['to'] ?? '' );
				if ( 'door' === $kind && ( ! isset( $ids[ $to ] ) || $to === $s['id'] ) ) {
					continue;
				}
				$spots[] = array(
					'kind'  => $kind,
					'yaw'   => self::num( $h['yaw'] ?? 0, -180, 180 ),
					'pitch' => self::num( $h['pitch'] ?? 0, -90, 90 ),
					'text'  => sanitize_text_field( $h['text'] ?? '' ),
					'to'    => 'door' === $kind ? $to : '',
				);
			}
			$s['spots'] = $spots;
		}
		unset( $s );
		$first = sanitize_key( $in['first'] ?? '' );
		return array(
			'mode'   => $mode,
			'scenes' => $clean,
			'first'  => isset( $ids[ $first ] ) ? $first : ( $clean ? $clean[0]['id'] : '' ),
			'embed'  => self::embed_url( $in['embed'] ?? '' ) ? esc_url_raw( trim( (string) $in['embed'] ) ) : '',
			'video'  => self::video( $in['video'] ?? '' ) ? esc_url_raw( trim( (string) $in['video'] ) ) : '',
		);
	}

	/** The tour of a property. Without one, the "Virtual tour URL" of Property Manager becomes an embed tour. */
	public static function tour( $pid ) {
		$t = get_post_meta( $pid, self::META, true );
		if ( is_array( $t ) && ( ! empty( $t['scenes'] ) || ! empty( $t['embed'] ) || ! empty( $t['video'] ) ) ) {
			return array_merge( array( 'mode' => 'panorama', 'scenes' => array(), 'first' => '', 'embed' => '', 'video' => '' ), $t );
		}
		$url = function_exists( 'wbw_pm_meta' ) ? (string) wbw_pm_meta( $pid, 'tour_url' ) : '';
		if ( '' !== $url ) {
			if ( self::video( $url ) ) {
				return array( 'mode' => 'video', 'scenes' => array(), 'first' => '', 'embed' => '', 'video' => $url );
			}
			return array( 'mode' => 'embed', 'scenes' => array(), 'first' => '', 'embed' => $url, 'video' => '' );
		}
		return null;
	}

	/** True when the tour has something to show in its chosen mode. */
	public static function has( $t ) {
		if ( ! $t ) {
			return false;
		}
		if ( 'embed' === $t['mode'] ) {
			return '' !== self::embed_url( $t['embed'] );
		}
		if ( 'video' === $t['mode'] ) {
			return (bool) self::video( $t['video'] );
		}
		return ! empty( $t['scenes'] );
	}

	/** Panorama URLs: the normal one (at most 2560 px wide, works on every phone) and the original upload for "high quality". */
	public static function pano_urls( $aid ) {
		$lo = wp_get_attachment_url( $aid );
		$hi = function_exists( 'wp_get_original_image_url' ) ? wp_get_original_image_url( $aid ) : '';
		$m  = wp_get_attachment_metadata( $aid );
		$ow = 0;
		if ( $hi && ! empty( $m['original_image'] ) && ! empty( $m['file'] ) ) {
			$path = get_attached_file( $aid, true );
			$orig = $path ? path_join( dirname( $path ), $m['original_image'] ) : '';
			$size = $orig && file_exists( $orig ) ? wp_getimagesize( $orig ) : false;
			$ow   = $size ? (int) $size[0] : 0;
		}
		return array(
			'lo'    => $lo,
			'hi'    => ( $hi && $hi !== $lo && $ow && $ow <= 8192 ) ? $hi : '',
			'thumb' => wp_get_attachment_image_url( $aid, 'medium' ),
			'prev'  => wp_get_attachment_image_url( $aid, 'medium_large' ),
		);
	}

	/** The data the viewer script needs for a panorama tour. */
	public static function viewer_config( $t, $o, $args = array() ) {
		$scenes = array();
		foreach ( $t['scenes'] as $s ) {
			$u = self::pano_urls( $s['image'] );
			if ( ! $u['lo'] ) {
				continue;
			}
			$spots = array();
			foreach ( $s['spots'] as $h ) {
				$spots[] = array( 'k' => $h['kind'], 'y' => (float) $h['yaw'], 'p' => (float) $h['pitch'], 't' => $h['text'], 'to' => $h['to'] );
			}
			$scenes[] = array(
				'id'    => $s['id'],
				'title' => '' !== $s['title'] ? $s['title'] : get_the_title( $s['image'] ),
				'lo'    => $u['lo'],
				'hi'    => 'high' === $o['quality'] ? $u['hi'] : '',
				'thumb' => $u['thumb'],
				'prev'  => $u['prev'],
				'yaw'   => (float) $s['yaw'],
				'pitch' => (float) $s['pitch'],
				'hfov'  => (float) ( $s['hfov'] ? $s['hfov'] : $o['hfov'] ),
				'spots' => $spots,
			);
		}
		$first = isset( $args['scene'] ) && '' !== $args['scene'] ? sanitize_key( $args['scene'] ) : $t['first'];
		return array(
			'scenes'   => $scenes,
			'first'    => $first,
			'autoload' => (int) ( $args['autoload'] ?? $o['autoload'] ),
			'rotate'   => (float) ( $args['autorotate'] ?? $o['autorotate'] ),
			'compass'  => (int) $o['compass'],
			'zoom'     => (int) $o['zoom_btns'],
			'full'     => (int) $o['fullscreen'],
			'motion'   => (int) $o['motion'],
			'menu'     => (int) ( $args['menu'] ?? $o['menu'] ),
			'fade'     => (int) $o['fade'],
		);
	}
}
