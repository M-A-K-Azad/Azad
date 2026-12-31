<?php
/**
 * Branded thumbnails: makes a 1200×630 image (title on the site's gradient) for any post
 * that has no featured image, and for product pages that the product grid shows.
 *
 * @package WBW_Site_Design
 */

defined( 'ABSPATH' ) || exit;

class WBWSD_Thumbs {

	const CRON     = 'wbwsd_backfill';
	const BATCH    = 6;
	const META_ATT = '_wbwsd_generated'; // On an attachment: 1 = made by this plugin.
	const META_TTL = '_wbwsd_title';     // On an attachment: the text drawn on it.
	const META_CARD = '_wbwsd_card';     // On a page: card image used by the product grid.
	const META_FAIL = '_wbwsd_failed';   // On a post: generation failed, do not retry automatically.

	/** Accent colour pairs, chosen per category so the grid is not one flat colour. */
	const ACCENTS = array(
		array( 0x25, 0x63, 0xeb, 0x38, 0xbd, 0xf8 ), // Blue → sky.
		array( 0x7c, 0x3a, 0xed, 0xa7, 0x8b, 0xfa ), // Violet.
		array( 0x05, 0x96, 0x69, 0x34, 0xd3, 0x99 ), // Emerald.
		array( 0xdb, 0x27, 0x77, 0xf4, 0x72, 0xb6 ), // Pink.
		array( 0xea, 0x58, 0x0c, 0xfb, 0xbf, 0x24 ), // Orange → amber.
		array( 0x08, 0x91, 0xb2, 0x67, 0xe8, 0xf9 ), // Cyan.
	);

	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) );
		add_action( self::CRON, array( __CLASS__, 'backfill' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'wp_after_insert_post', array( __CLASS__, 'on_save' ), 20, 2 );
	}

	public static function supported() {
		return function_exists( 'imagecreatetruecolor' ) && function_exists( 'imagettftext' ) && function_exists( 'imagejpeg' );
	}

	public static function auto_enabled() {
		return '0' !== (string) get_option( 'wbwsd_auto', '1' );
	}

	public static function schedules( $s ) {
		$s['wbwsd_5min'] = array(
			'interval' => 300,
			'display'  => 'Every 5 minutes (WBW thumbnails)',
		);
		return $s;
	}

	public static function schedule() {
		$want = self::supported() && self::auto_enabled() && self::missing_count() > 0;
		$next = wp_next_scheduled( self::CRON );
		if ( $want && ! $next ) {
			wp_schedule_event( time() + 60, 'wbwsd_5min', self::CRON );
		} elseif ( ! $want && $next ) {
			wp_clear_scheduled_hook( self::CRON );
		}
	}

	/** Published posts with no featured image that have not failed before. */
	public static function missing_ids( $limit = self::BATCH ) {
		return get_posts(
			array(
				'post_type'        => 'post',
				'post_status'      => 'publish',
				'fields'           => 'ids',
				'numberposts'      => $limit,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'suppress_filters' => true,
				'no_found_rows'    => true,
				'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'relation' => 'AND',
					array(
						'key'     => '_thumbnail_id',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => self::META_FAIL,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
	}

	public static function missing_count() {
		$cached = get_transient( 'wbwsd_missing' );
		if ( false !== $cached ) {
			return (int) $cached;
		}
		$n = count( self::missing_ids( 500 ) );
		set_transient( 'wbwsd_missing', $n, 10 * MINUTE_IN_SECONDS );
		return $n;
	}

	/** Cron: gives a few posts a featured image each run. */
	public static function backfill( $limit = self::BATCH ) {
		if ( ! self::supported() ) {
			return 0;
		}
		$done = 0;
		foreach ( self::missing_ids( $limit ) as $id ) {
			if ( self::for_post( $id ) ) {
				++$done;
			}
		}
		delete_transient( 'wbwsd_missing' );
		return $done;
	}

	/** New and edited posts: add an image, or redraw ours when the title changed. */
	public static function on_save( $post_id, $post ) {
		if ( ! self::supported() || ! self::auto_enabled() || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
			return;
		}
		$thumb = (int) get_post_thumbnail_id( $post_id );
		if ( ! $thumb ) {
			delete_post_meta( $post_id, self::META_FAIL );
			self::for_post( $post_id );
			return;
		}
		if ( get_post_meta( $thumb, self::META_ATT, true ) && get_post_meta( $thumb, self::META_TTL, true ) !== self::title( $post_id ) ) {
			$new = self::for_post( $post_id );
			if ( $new && $new !== $thumb ) {
				wp_delete_attachment( $thumb, true );
			}
		}
	}

	/** Makes and sets the featured image of a post. Returns the attachment ID or 0. */
	public static function for_post( $post_id ) {
		$label = '';
		$cats  = get_the_category( $post_id );
		if ( $cats ) {
			$label = html_entity_decode( $cats[0]->name, ENT_QUOTES, 'UTF-8' );
		}
		$att = self::make( $post_id, self::title( $post_id ), $label ? $label : 'WordPress Guide', $cats ? $cats[0]->slug : '' );
		if ( ! $att ) {
			update_post_meta( $post_id, self::META_FAIL, 1 );
			return 0;
		}
		set_post_thumbnail( $post_id, $att );
		return $att;
	}

	/**
	 * Card image of a page (product tutorial). Uses its featured image when it has one,
	 * otherwise draws one once and remembers it, without changing the page itself.
	 */
	public static function card_for_page( $page_id, $title, $label, $seed = '' ) {
		$thumb = (int) get_post_thumbnail_id( $page_id );
		if ( $thumb ) {
			return $thumb;
		}
		$card = (int) get_post_meta( $page_id, self::META_CARD, true );
		if ( $card && get_post( $card ) && get_post_meta( $card, self::META_TTL, true ) === $title ) {
			return $card;
		}
		if ( ! self::supported() ) {
			return 0;
		}
		$att = self::make( $page_id, $title, $label, $seed ? $seed : sanitize_title( $label ) );
		if ( $att ) {
			if ( $card && get_post_meta( $card, self::META_ATT, true ) ) {
				wp_delete_attachment( $card, true );
			}
			update_post_meta( $page_id, self::META_CARD, $att );
		}
		return $att;
	}

	public static function title( $post_id ) {
		return trim( html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	/** Draws the image, stores it in the media library and returns the attachment ID. */
	public static function make( $parent_id, $title, $label, $seed = '' ) {
		$jpg = self::render( $title, $label, $seed );
		if ( ! $jpg ) {
			return 0;
		}
		$name = sanitize_title( $title );
		$name = 'wbw-' . ( $name ? substr( $name, 0, 60 ) : 'thumb-' . $parent_id ) . '.jpg';
		$up   = wp_upload_bits( $name, null, $jpg );
		if ( ! empty( $up['error'] ) ) {
			return 0;
		}
		$att = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/jpeg',
				'post_title'     => $title,
				'post_status'    => 'inherit',
			),
			$up['file'],
			$parent_id,
			true
		);
		if ( is_wp_error( $att ) || ! $att ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $up['file'] ) );
		update_post_meta( $att, '_wp_attachment_image_alt', $title );
		update_post_meta( $att, self::META_ATT, 1 );
		update_post_meta( $att, self::META_TTL, $title );
		return (int) $att;
	}

	/** Returns JPEG bytes, or '' when GD cannot draw text. */
	public static function render( $title, $label, $seed = '' ) {
		if ( ! self::supported() ) {
			return '';
		}
		$bold = WBWSD_DIR . 'fonts/Inter-Bold.otf';
		$semi = WBWSD_DIR . 'fonts/Inter-SemiBold.otf';
		$w    = 1200;
		$h    = 630;
		$im   = imagecreatetruecolor( $w, $h );
		imagealphablending( $im, true );
		imageantialias( $im, true );

		$acc = self::ACCENTS[ $seed ? ( abs( crc32( $seed ) ) % count( self::ACCENTS ) ) : 0 ];

		// Diagonal gradient #0f172a → #1e3a8a, drawn as thin diagonal bands.
		$from = array( 0x0f, 0x17, 0x2a );
		$to   = array( 0x1e, 0x3a, 0x8a );
		$span = $w + $h;
		for ( $i = 0; $i < $span; $i += 2 ) {
			$t = $i / $span;
			$c = imagecolorallocate(
				$im,
				(int) round( $from[0] + ( $to[0] - $from[0] ) * $t ),
				(int) round( $from[1] + ( $to[1] - $from[1] ) * $t ),
				(int) round( $from[2] + ( $to[2] - $from[2] ) * $t )
			);
			imagesetthickness( $im, 3 );
			imageline( $im, $i, 0, $i - $h, $h, $c );
		}
		imagesetthickness( $im, 1 );

		// Soft accent shapes on the right.
		$glow = imagecolorallocatealpha( $im, $acc[3], $acc[4], $acc[5], 112 );
		imagefilledellipse( $im, 1080, 90, 520, 520, $glow );
		$glow2 = imagecolorallocatealpha( $im, $acc[0], $acc[1], $acc[2], 100 );
		imagefilledellipse( $im, 1150, 600, 420, 420, $glow2 );
		$ring = imagecolorallocatealpha( $im, 255, 255, 255, 110 );
		imagesetthickness( $im, 2 );
		imageellipse( $im, 980, 470, 260, 260, $ring );
		imagesetthickness( $im, 1 );

		// Dot grid, top right.
		$dot = imagecolorallocatealpha( $im, 255, 255, 255, 100 );
		for ( $x = 0; $x < 6; $x++ ) {
			for ( $y = 0; $y < 4; $y++ ) {
				imagefilledellipse( $im, 900 + $x * 24, 60 + $y * 24, 5, 5, $dot );
			}
		}

		$white = imagecolorallocate( $im, 255, 255, 255 );
		$muted = imagecolorallocate( $im, 0xcb, 0xd5, 0xe1 );
		$pad   = 72;

		// Label pill.
		$label = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $label ) : strtoupper( $label );
		$label = self::fit_line( $label, $semi, 19, 560 );
		$box   = imagettfbbox( 19, 0, $semi, $label );
		$lw    = abs( $box[2] - $box[0] );
		$pill  = imagecolorallocate( $im, $acc[0], $acc[1], $acc[2] );
		self::rounded( $im, $pad, 64, $pad + $lw + 40, 110, 23, $pill );
		imagettftext( $im, 19, 0, $pad + 20, 95, $white, $semi, $label );

		// Title, as large as fits in four lines.
		$max_w = 960;
		$size  = 66;
		$lines = self::wrap( $title, $bold, $size, $max_w );
		while ( count( $lines ) > 4 && $size > 38 ) {
			$size -= 4;
			$lines = self::wrap( $title, $bold, $size, $max_w );
		}
		if ( count( $lines ) > 4 ) {
			$lines    = array_slice( $lines, 0, 4 );
			$lines[3] = self::fit_line( $lines[3] . '…', $bold, $size, $max_w );
		}
		$lh    = (int) round( $size * 1.2 );
		$block = $lh * count( $lines );
		$top   = 140 + (int) max( 0, ( 360 - $block ) / 2 ) + $size;
		foreach ( $lines as $n => $line ) {
			imagettftext( $im, $size, 0, $pad, $top + $n * $lh, $white, $bold, $line );
		}

		// Footer: accent bar, brand and address.
		$bar_a = imagecolorallocate( $im, $acc[0], $acc[1], $acc[2] );
		$bar_b = imagecolorallocate( $im, $acc[3], $acc[4], $acc[5] );
		imagefilledrectangle( $im, 0, $h - 8, (int) ( $w / 2 ), $h, $bar_a );
		imagefilledrectangle( $im, (int) ( $w / 2 ), $h - 8, $w, $h, $bar_b );
		imagefilledrectangle( $im, $pad, 548, $pad + 5, 588, $bar_b );
		imagettftext( $im, 24, 0, $pad + 22, 566, $white, $bold, 'Web Builder WordPress' );
		imagettftext( $im, 18, 0, $pad + 22, 592, $muted, $semi, 'webbuilderwordpress.com' );

		ob_start();
		imagejpeg( $im, null, 86 );
		$out = (string) ob_get_clean();
		imagedestroy( $im );
		return $out;
	}

	private static function wrap( $text, $font, $size, $max ) {
		$words = preg_split( '/\s+/u', trim( $text ) );
		$lines = array();
		$cur   = '';
		foreach ( $words as $word ) {
			$try = '' === $cur ? $word : $cur . ' ' . $word;
			$box = imagettfbbox( $size, 0, $font, $try );
			if ( abs( $box[2] - $box[0] ) <= $max || '' === $cur ) {
				$cur = $try;
			} else {
				$lines[] = $cur;
				$cur     = $word;
			}
		}
		if ( '' !== $cur ) {
			$lines[] = $cur;
		}
		return $lines;
	}

	private static function fit_line( $text, $font, $size, $max ) {
		$box = imagettfbbox( $size, 0, $font, $text );
		while ( abs( $box[2] - $box[0] ) > $max && mb_strlen( $text ) > 4 ) {
			$text = rtrim( mb_substr( $text, 0, -2 ) ) . '…';
			$box  = imagettfbbox( $size, 0, $font, $text );
		}
		return $text;
	}

	private static function rounded( $im, $x1, $y1, $x2, $y2, $r, $col ) {
		imagefilledrectangle( $im, $x1 + $r, $y1, $x2 - $r, $y2, $col );
		imagefilledrectangle( $im, $x1, $y1 + $r, $x2, $y2 - $r, $col );
		imagefilledellipse( $im, $x1 + $r, $y1 + $r, $r * 2, $r * 2, $col );
		imagefilledellipse( $im, $x2 - $r, $y1 + $r, $r * 2, $r * 2, $col );
		imagefilledellipse( $im, $x1 + $r, $y2 - $r, $r * 2, $r * 2, $col );
		imagefilledellipse( $im, $x2 - $r, $y2 - $r, $r * 2, $r * 2, $col );
	}
}
