<?php
/**
 * Which design visitors see: the old one, the new one, or a private preview of the new one.
 *
 * The old design is never overwritten. The new header, footer and styles replace it only while the page is
 * being built, and the new homepage is a page of its own, so restoring means switching back.
 *
 * @package Borno_Store_Design
 */

defined( 'ABSPATH' ) || exit;

class BSD_Switch {

	const LIVE     = 'bsd_live';
	const OLD_HOME = 'bsd_old_home';
	const PREVIEW  = 'bsd_preview_key';

	private static $on = null;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_install' ), 99 );
		add_filter( 'option_page_on_front', array( __CLASS__, 'preview_home' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	public static function is_live() {
		return '1' === get_option( self::LIVE );
	}

	/** True when this request shows the new design. */
	public static function is_on() {
		if ( null === self::$on ) {
			self::$on = self::is_live() || self::is_preview() || self::is_editing();
		}
		return self::$on;
	}

	/** Elementor's editor shows our layouts in the new design even while visitors see the old one. */
	private static function is_editing() {
		$id = isset( $_GET['elementor-preview'] ) ? absint( $_GET['elementor-preview'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		return $id && in_array( $id, array_map( 'intval', (array) get_option( 'bsd_layouts', array() ) ), true ) && current_user_can( 'edit_pages' );
	}

	private static function is_preview() {
		$key = (string) get_option( self::PREVIEW );
		if ( '' === $key ) {
			return false;
		}
		// phpcs:disable WordPress.Security.NonceVerification
		$given = isset( $_GET['bsd_preview'] ) ? sanitize_key( wp_unslash( $_GET['bsd_preview'] ) ) : ( isset( $_COOKIE['bsd_preview'] ) ? sanitize_key( wp_unslash( $_COOKIE['bsd_preview'] ) ) : '' );
		if ( ! hash_equals( $key, $given ) ) {
			return false;
		}
		if ( isset( $_GET['bsd_preview'] ) && ! headers_sent() ) {
			setcookie( 'bsd_preview', $key, 0, '/', '', is_ssl(), true );
		}
		// phpcs:enable
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		return true;
	}

	public static function preview_home( $id ) {
		if ( is_admin() || self::is_live() || ! self::is_on() ) {
			return $id;
		}
		$new = BSD_Layouts::id( 'home' );
		return $new ? $new : $id;
	}

	/** The new homepage must not be indexed as a second page before it is the homepage. */
	public static function robots( $robots ) {
		if ( ! self::is_live() && is_page( BSD_Layouts::id( 'home' ) ) && BSD_Layouts::id( 'home' ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	/** Runs once per version. */
	public static function maybe_install() {
		if ( BSD_VERSION === get_option( 'bsd_version' ) || wp_doing_ajax() || ! add_option( 'bsd_lock', time(), '', false ) ) {
			if ( (int) get_option( 'bsd_lock' ) && (int) get_option( 'bsd_lock' ) < time() - 120 ) {
				delete_option( 'bsd_lock' ); // A run that died; the next request tries again.
			}
			return;
		}
		if ( ! get_option( self::PREVIEW ) ) {
			// A build made for checking the live site can bring its own key; it is not kept in the repository.
			$own = BSD_DIR . 'preview-key.php';
			update_option( self::PREVIEW, is_file( $own ) ? sanitize_key( include $own ) : strtolower( wp_generate_password( 20, false ) ), false );
		}
		$ready = BSD_Layouts::install();
		if ( $ready && ( BSD_PUBLISH_ON_UPDATE || get_option( 'bsd_was_live' ) ) && ! self::is_live() ) {
			self::publish();
		}
		if ( $ready ) {
			update_option( 'bsd_version', BSD_VERSION );
		}
		delete_option( 'bsd_lock' );
	}

	/** Makes the new design public. Returns false when a layout is missing. */
	public static function publish() {
		$home = BSD_Layouts::id( 'home' );
		foreach ( BSD_Layouts::KEYS as $key ) {
			if ( ! BSD_Layouts::id( $key ) ) {
				return false;
			}
		}
		$old = (int) get_option( 'page_on_front' );
		if ( $old && $old !== $home ) {
			update_option( self::OLD_HOME, $old, false );
			foreach ( array( 'advanced_seo_description', 'jetpack_seo_html_title', '_jetpack_seo_schema_type' ) as $key ) {
				if ( metadata_exists( 'post', $old, $key ) && ! metadata_exists( 'post', $home, $key ) ) {
					update_post_meta( $home, $key, wp_slash( get_post_meta( $old, $key, true ) ) );
				}
			}
			wp_update_post( array( 'ID' => $old, 'post_name' => 'home-old-design', 'post_status' => 'draft' ) );
		}
		wp_update_post( array( 'ID' => $home, 'post_name' => 'home' ) );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home );
		update_option( self::LIVE, '1' );
		delete_option( 'bsd_was_live' );
		self::clear_caches();
		return true;
	}

	/** Brings the old design back, homepage included. */
	public static function restore() {
		if ( ! self::is_live() ) {
			return;
		}
		$old = (int) get_option( self::OLD_HOME );
		if ( $old && get_post( $old ) ) {
			wp_update_post( array( 'ID' => BSD_Layouts::id( 'home' ), 'post_name' => 'home-new-design' ) );
			wp_update_post( array( 'ID' => $old, 'post_name' => 'home', 'post_status' => 'publish' ) );
			update_option( 'page_on_front', $old );
		}
		update_option( self::LIVE, '0' );
		self::clear_caches();
	}

	public static function on_deactivate() {
		if ( self::is_live() ) {
			self::restore();
			update_option( 'bsd_was_live', '1', false );
		}
		delete_option( 'bsd_version' ); // Activating again puts the design back as it was.
	}

	private static function clear_caches() {
		self::$on = null;
		if ( class_exists( '\Elementor\Plugin' ) && ! empty( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
		do_action( 'litespeed_purge_all' );
	}
}
