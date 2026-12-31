<?php
/**
 * Settings and the floor plans saved on each property.
 *
 * A property's plans (post meta _wbwfp_plans) are a list of floors:
 *   name, level, file (image or PDF attachment), pdf (optional download), size, beds, baths, desc,
 *   rooms [ { name, dims, area, scene } ]  (scene = room ID of WBW Virtual Property Tour)
 *
 * @package WBWFloorPlans
 */

defined( 'ABSPATH' ) || exit;

class WBWFP_Core {

	const OPTION = 'wbwfp_settings';
	const META   = '_wbwfp_plans';

	public static function defaults() {
		return array(
			'layout'     => 'tabs',
			'rooms'      => 1,
			'zoom'       => 1,
			'download'   => 1,
			'facts'      => 1,
			'accent'     => '#0e7c66',
			'pd_replace' => 1,
			'basic_page' => 1,
			'title'      => '',
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $o ) ? $o : array() );
	}

	public static function layouts() {
		return array(
			'tabs'      => __( 'Tabs (one floor at a time)', 'wbw-floor-plans' ),
			'accordion' => __( 'Accordion (open and close floors)', 'wbw-floor-plans' ),
			'thumbs'    => __( 'Thumbnails (pick a floor below the plan)', 'wbw-floor-plans' ),
			'stack'     => __( 'All floors, one under another', 'wbw-floor-plans' ),
		);
	}

	public static function is_pdf( $aid ) {
		return $aid && 'application/pdf' === get_post_mime_type( $aid );
	}

	/** Plan files may be images or PDFs from the media library. */
	public static function valid_file( $aid ) {
		$aid = absint( $aid );
		return $aid && 'attachment' === get_post_type( $aid ) && ( wp_attachment_is_image( $aid ) || self::is_pdf( $aid ) ) ? $aid : 0;
	}

	public static function sanitize_plans( $in ) {
		$out = array();
		foreach ( array_slice( is_array( $in ) ? $in : array(), 0, 20 ) as $f ) {
			if ( ! is_array( $f ) ) {
				continue;
			}
			$file = self::valid_file( $f['file'] ?? 0 );
			$name = sanitize_text_field( $f['name'] ?? '' );
			if ( ! $file && '' === $name ) {
				continue;
			}
			$rooms = array();
			foreach ( array_slice( (array) ( $f['rooms'] ?? array() ), 0, 40 ) as $r ) {
				$rn = sanitize_text_field( $r['name'] ?? '' );
				if ( '' === $rn ) {
					continue;
				}
				$rooms[] = array(
					'name'  => $rn,
					'dims'  => sanitize_text_field( $r['dims'] ?? '' ),
					'area'  => sanitize_text_field( $r['area'] ?? '' ),
					'scene' => sanitize_key( $r['scene'] ?? '' ),
				);
			}
			$out[] = array(
				'name'  => $name,
				'level' => (int) ( $f['level'] ?? 0 ),
				'file'  => $file,
				'pdf'   => self::valid_file( $f['pdf'] ?? 0 ),
				'size'  => sanitize_text_field( $f['size'] ?? '' ),
				'beds'  => sanitize_text_field( $f['beds'] ?? '' ),
				'baths' => sanitize_text_field( $f['baths'] ?? '' ),
				'desc'  => sanitize_textarea_field( $f['desc'] ?? '' ),
				'rooms' => $rooms,
			);
		}
		return $out;
	}

	/** The floors of a property; without saved plans, the "Floor plans" images of Property Manager become simple floors. */
	public static function plans( $pid ) {
		$p = get_post_meta( $pid, self::META, true );
		if ( is_array( $p ) && $p ) {
			return array_values(
				array_filter(
					$p,
					static function ( $f ) {
						return ! empty( $f['file'] ) && get_post( $f['file'] );
					}
				)
			);
		}
		$ids = function_exists( 'wbw_pm_get_property' ) ? (array) ( wbw_pm_get_property( $pid )['floor_plans'] ?? array() ) : array();
		$out = array();
		foreach ( $ids as $i => $aid ) {
			if ( ! self::valid_file( $aid ) ) {
				continue;
			}
			$cap   = wp_get_attachment_caption( $aid );
			$out[] = array(
				'name'  => $cap ? $cap : sprintf( /* translators: %d: floor number */ __( 'Plan %d', 'wbw-floor-plans' ), $i + 1 ),
				'level' => $i,
				'file'  => (int) $aid,
				'pdf'   => 0,
				'size'  => '',
				'beds'  => '',
				'baths' => '',
				'desc'  => '',
				'rooms' => array(),
			);
		}
		return $out;
	}

	/** Room IDs of the property's WBW Virtual Property Tour, for "View in 360°" links. */
	public static function tour_scenes( $pid ) {
		$t   = get_post_meta( $pid, '_wbwvt_tour', true );
		$out = array();
		if ( is_array( $t ) && ! empty( $t['scenes'] ) && ( $t['mode'] ?? 'panorama' ) === 'panorama' ) {
			foreach ( $t['scenes'] as $s ) {
				$out[ $s['id'] ] = '' !== ( $s['title'] ?? '' ) ? $s['title'] : $s['id'];
			}
		}
		return $out;
	}
}
