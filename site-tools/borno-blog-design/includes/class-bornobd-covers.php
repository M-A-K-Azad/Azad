<?php
/**
 * Cover images. Bengali letters cannot be drawn correctly by PHP's image library, so the covers
 * are drawn beforehand (tools/make-covers.js) and shipped in covers/. A post that has no cover of
 * its own (a new post, or one whose title changed) gets the cover of its category.
 *
 * @package Borno_Blog_Design
 */

defined( 'ABSPATH' ) || exit;

class BornoBD_Covers {

	const CRON  = 'bornobd_covers';
	const MADE  = '_bornobd_cover'; // On an attachment: the cover's file name in covers/.
	const FAIL  = '_bornobd_failed';
	const BROAD = array( 'education', 'job' );

	public static function init() {
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) );
		add_action( self::CRON, array( __CLASS__, 'backfill' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ) );
		add_action( 'wp_after_insert_post', array( __CLASS__, 'on_save' ), 20, 2 );
	}

	public static function schedules( $s ) {
		$s['bornobd_minute'] = array(
			'interval' => 60,
			'display'  => 'Every minute (Borno blog covers)',
		);
		return $s;
	}

	public static function schedule() {
		$done = get_option( 'bornobd_done' ) === BORNOBD_VERSION;
		$next = wp_next_scheduled( self::CRON );
		if ( ! $done && ! $next ) {
			wp_schedule_event( time(), 'bornobd_minute', self::CRON );
		} elseif ( $done && $next ) {
			wp_clear_scheduled_hook( self::CRON );
		}
	}

	/** Gives published posts without an image their cover, for at most 20 seconds a run. */
	public static function backfill() {
		if ( get_transient( 'bornobd_lock' ) ) {
			return;
		}
		set_transient( 'bornobd_lock', 1, 5 * MINUTE_IN_SECONDS );
		$ids = get_posts(
			array(
				'post_type'        => 'post',
				'post_status'      => 'publish',
				'fields'           => 'ids',
				'numberposts'      => 25,
				'suppress_filters' => true,
				'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'     => '_thumbnail_id',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => self::FAIL,
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
		if ( ! $ids ) {
			update_option( 'bornobd_done', BORNOBD_VERSION );
		}
		$start = microtime( true );
		foreach ( $ids as $id ) {
			self::for_post( $id );
			if ( microtime( true ) - $start > 20 ) {
				break;
			}
		}
		delete_transient( 'bornobd_lock' );
	}

	public static function on_save( $post_id, $post ) {
		if ( 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
			return;
		}
		$thumb = (int) get_post_thumbnail_id( $post_id );
		if ( ! $thumb ) {
			self::for_post( $post_id );
			return;
		}
		// One of our covers, but no longer the right one (the title or category changed). An image chosen by hand is never touched.
		$made = (string) get_post_meta( $thumb, self::MADE, true );
		if ( '' !== $made && self::pick( $post_id ) !== $made ) {
			self::for_post( $post_id );
		}
	}

	private static function title( $post_id ) {
		return trim( html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	/** The cover's name in covers/, without .jpg. */
	private static function pick( $post_id ) {
		static $titles = null;
		if ( null === $titles ) {
			$titles = (array) json_decode( (string) file_get_contents( BORNOBD_DIR . 'covers/manifest.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		$slug = get_post_field( 'post_name', $post_id );
		if ( isset( $titles[ $slug ] ) && self::title( $post_id ) === $titles[ $slug ] && is_file( BORNOBD_DIR . "covers/$slug.jpg" ) ) {
			return $slug;
		}
		$slugs = wp_list_pluck( get_the_category( $post_id ), 'slug' );
		foreach ( array_merge( array_diff( $slugs, self::BROAD ), $slugs ) as $cat ) {
			if ( is_file( BORNOBD_DIR . "covers/_cat-$cat.jpg" ) ) {
				return "_cat-$cat";
			}
		}
		return '_cat-default';
	}

	public static function for_post( $post_id ) {
		$name   = self::pick( $post_id );
		$shared = 0 === strpos( $name, '_cat-' );
		$att    = 0;
		if ( $shared ) { // One media item per category, used by all its posts.
			$have = get_posts(
				array(
					'post_type'   => 'attachment',
					'post_status' => 'inherit',
					'fields'      => 'ids',
					'numberposts' => 1,
					'meta_key'    => self::MADE, // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value'  => $name, // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			$att  = $have ? (int) $have[0] : 0;
		}
		if ( ! $att ) {
			$att = self::import( $name, $shared ? 0 : $post_id, $shared ? 'বর্ণ স্টেশনারি ব্লগ' : self::title( $post_id ) );
		}
		if ( ! $att ) {
			update_post_meta( $post_id, self::FAIL, 1 );
			return 0;
		}
		set_post_thumbnail( $post_id, $att );
		return $att;
	}

	private static function import( $name, $parent, $title ) {
		$bytes = file_get_contents( BORNOBD_DIR . "covers/$name.jpg" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$up    = $bytes ? wp_upload_bits( 'borno-' . ltrim( $name, '_' ) . '.jpg', null, $bytes ) : array( 'error' => 'missing' );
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
			$parent,
			true
		);
		if ( is_wp_error( $att ) || ! $att ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $up['file'] ) );
		update_post_meta( $att, '_wp_attachment_image_alt', $title );
		update_post_meta( $att, self::MADE, $name );
		return (int) $att;
	}
}
