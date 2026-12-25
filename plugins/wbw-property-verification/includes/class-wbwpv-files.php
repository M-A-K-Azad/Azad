<?php
/**
 * Private document storage.
 *
 * - Files live in uploads/wbwpv-private-<random>/<random>.dat: no real file name, no extension, so the web
 *   server never runs or shows them by type. The folder has .htaccess (Apache), web.config (IIS) and index.php.
 * - Only reviewers and the applicant can open a file, through a checked download link.
 * - Uploads are checked: size, count, file type by content (JPG, PNG, WebP, PDF only).
 * - Deleting overwrites the file with random bytes before removing it.
 *
 * @package WBWVerification
 */

defined( 'ABSPATH' ) || exit;

class WBWPV_Files {

	public static function init() {
		add_action( 'admin_post_wbwpv_file', array( __CLASS__, 'serve' ) );
	}

	/** Allowed types: extension => mime. */
	public static function allowed() {
		return apply_filters(
			'wbwpv_allowed_types',
			array(
				'jpg|jpeg|jpe' => 'image/jpeg',
				'png'          => 'image/png',
				'webp'         => 'image/webp',
				'pdf'          => 'application/pdf',
			)
		);
	}

	/** Absolute path of the private folder (created and protected on first use). */
	public static function dir() {
		$name = get_option( 'wbwpv_dir' );
		if ( ! $name ) {
			$name = 'wbwpv-private-' . strtolower( wp_generate_password( 20, false ) );
			update_option( 'wbwpv_dir', $name, false );
		}
		$up   = wp_upload_dir( null, false );
		$path = trailingslashit( $up['basedir'] ) . $name;
		if ( ! is_dir( $path ) ) {
			wp_mkdir_p( $path );
			self::protect();
		}
		return $path;
	}

	public static function protect() {
		$name = get_option( 'wbwpv_dir' );
		if ( ! $name ) {
			self::dir();
			return;
		}
		$up   = wp_upload_dir( null, false );
		$path = trailingslashit( $up['basedir'] ) . $name;
		if ( ! is_dir( $path ) ) {
			wp_mkdir_p( $path );
		}
		$files = array(
			'.htaccess'  => "# WBW Property Verification – private documents\nOptions -Indexes\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n",
			'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration><system.webServer><authorization><deny users=\"*\" /></authorization></system.webServer></configuration>\n",
			'index.php'  => "<?php\n// Silence is golden.\n",
		);
		foreach ( $files as $f => $body ) {
			if ( ! file_exists( $path . '/' . $f ) ) {
				file_put_contents( $path . '/' . $f, $body ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			}
		}
	}

	/**
	 * Take files from a multiple file input and store them on an application.
	 *
	 * @param int    $app_id Application.
	 * @param string $field  $_FILES key.
	 * @return array{ok:int, errors:string[]}
	 */
	public static function receive( $app_id, $field ) {
		$out = array(
			'ok'     => 0,
			'errors' => array(),
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked by the caller.
		if ( empty( $_FILES[ $field ] ) || ! is_array( $_FILES[ $field ]['name'] ) ) {
			return $out;
		}
		$o       = WBWPV_Core::options();
		$max     = max( 1, (int) $o['max_mb'] ) * MB_IN_BYTES;
		$docs    = (array) get_post_meta( $app_id, '_wbwpv_docs', true );
		$room    = max( 0, (int) $o['max_files'] * 2 - count( $docs ) );
		$files   = $_FILES[ $field ]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification.Missing
		$labels  = isset( $_POST['wbwpv_doc_label'] ) && is_array( $_POST['wbwpv_doc_label'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['wbwpv_doc_label'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$count   = 0;
		foreach ( $files['name'] as $i => $name ) {
			if ( '' === $name || UPLOAD_ERR_NO_FILE === (int) $files['error'][ $i ] ) {
				continue;
			}
			$name = sanitize_file_name( wp_unslash( $name ) );
			if ( ++$count > (int) $o['max_files'] || $room <= 0 ) {
				/* translators: %s: file */
				$out['errors'][] = sprintf( __( '%s: too many files at once.', 'wbw-property-verification' ), $name );
				continue;
			}
			if ( UPLOAD_ERR_OK !== (int) $files['error'][ $i ] || ! is_uploaded_file( $files['tmp_name'][ $i ] ) ) {
				/* translators: %s: file */
				$out['errors'][] = sprintf( __( '%s could not be uploaded. Please try again.', 'wbw-property-verification' ), $name );
				continue;
			}
			if ( (int) $files['size'][ $i ] > $max ) {
				/* translators: 1: file, 2: MB */
				$out['errors'][] = sprintf( __( '%1$s is larger than %2$d MB.', 'wbw-property-verification' ), $name, (int) $o['max_mb'] );
				continue;
			}
			$tmp   = $files['tmp_name'][ $i ];
			$check = wp_check_filetype_and_ext( $tmp, $name, self::allowed() );
			$mime  = $check['type'];
			if ( ! $mime || ! $check['ext'] || ! in_array( $mime, self::allowed(), true ) || ! self::content_ok( $tmp, $mime ) ) {
				/* translators: %s: file */
				$out['errors'][] = sprintf( __( '%s is not a JPG, PNG, WebP or PDF file.', 'wbw-property-verification' ), $name );
				continue;
			}
			$key  = strtolower( wp_generate_password( 24, false ) );
			$dest = self::dir() . '/' . $key . '.dat';
			if ( ! move_uploaded_file( $tmp, $dest ) ) { // phpcs:ignore Generic.PHP.ForbiddenFunctions
				/* translators: %s: file */
				$out['errors'][] = sprintf( __( '%s could not be saved.', 'wbw-property-verification' ), $name );
				continue;
			}
			chmod( $dest, 0640 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$docs[ $key ] = array(
				'name'  => $name,
				'label' => isset( $labels[ $i ] ) ? mb_substr( $labels[ $i ], 0, 80 ) : '',
				'mime'  => $mime,
				'size'  => (int) filesize( $dest ),
				'time'  => time(),
				'by'    => get_current_user_id(),
				'hash'  => hash_file( 'sha256', $dest ),
			);
			++$out['ok'];
			--$room;
		}
		update_post_meta( $app_id, '_wbwpv_docs', $docs );
		if ( $out['ok'] ) {
			/* translators: %d: count */
			WBWPV_Core::log( $app_id, 'files_added', sprintf( _n( '%d document', '%d documents', $out['ok'], 'wbw-property-verification' ), $out['ok'] ) );
		}
		return $out;
	}

	/** Look inside the file: real image or real PDF. */
	private static function content_ok( $path, $mime ) {
		if ( 'application/pdf' === $mime ) {
			$fh = fopen( $path, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! $fh ) {
				return false;
			}
			$head = fread( $fh, 1024 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			return false !== strpos( (string) $head, '%PDF-' );
		}
		$info = @getimagesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return $info && ! empty( $info['mime'] ) && $info['mime'] === $mime && $info[0] > 0 && $info[1] > 0;
	}

	public static function can_view( $app ) {
		return current_user_can( WBWPV_Core::CAP ) || ( is_user_logged_in() && (int) $app['user'] === get_current_user_id() );
	}

	public static function link( $app_id, $key, $download = false ) {
		return wp_nonce_url( add_query_arg( array( 'action' => 'wbwpv_file', 'app' => (int) $app_id, 'doc' => $key, 'dl' => $download ? 1 : 0 ), admin_url( 'admin-post.php' ) ), 'wbwpv_file_' . $app_id . '_' . $key );
	}

	/** Send a document to an allowed, logged-in user. */
	public static function serve() {
		$app = isset( $_GET['app'] ) ? absint( $_GET['app'] ) : 0;
		$key = isset( $_GET['doc'] ) ? sanitize_key( wp_unslash( $_GET['doc'] ) ) : '';
		if ( ! $app || ! $key || ! check_admin_referer( 'wbwpv_file_' . $app . '_' . $key ) ) {
			wp_die( esc_html__( 'This link is not valid.', 'wbw-property-verification' ), 403 );
		}
		$a = WBWPV_Core::get( $app );
		if ( ! $a || ! self::can_view( $a ) || ! isset( $a['docs'][ $key ] ) ) {
			wp_die( esc_html__( 'You are not allowed to open this document.', 'wbw-property-verification' ), 403 );
		}
		$d    = $a['docs'][ $key ];
		$path = self::dir() . '/' . $key . '.dat';
		if ( ! is_file( $path ) ) {
			wp_die( esc_html__( 'This document was deleted.', 'wbw-property-verification' ), 404 );
		}
		if ( current_user_can( WBWPV_Core::CAP ) && (int) $a['user'] !== get_current_user_id() ) {
			// Record who looked at it.
			$seen = (array) get_post_meta( $app, '_wbwpv_viewed', true );
			$day  = get_current_user_id() . ':' . $key . ':' . gmdate( 'Y-m-d' );
			if ( ! in_array( $day, $seen, true ) ) {
				$seen[] = $day;
				update_post_meta( $app, '_wbwpv_viewed', array_slice( $seen, -200 ) );
				/* translators: %s: file */
				WBWPV_Core::log( $app, 'file_opened', sprintf( __( 'Opened %s', 'wbw-property-verification' ), $d['name'] ) );
			}
		}
		$dl = ! empty( $_GET['dl'] );
		nocache_headers();
		header( 'Content-Type: ' . $d['mime'] );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'Content-Disposition: ' . ( $dl ? 'attachment' : 'inline' ) . '; filename="' . str_replace( array( '"', "\r", "\n" ), '', $d['name'] ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Security-Policy: default-src \'none\'; img-src \'self\'; style-src \'unsafe-inline\'; sandbox' );
		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/** Overwrite a file with random bytes, then remove it. */
	public static function shred( $path ) {
		if ( ! is_file( $path ) ) {
			return;
		}
		$size = (int) filesize( $path );
		$fh   = fopen( $path, 'r+b' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( $fh ) {
			$left = $size;
			while ( $left > 0 ) {
				$n = min( 65536, $left );
				fwrite( $fh, random_bytes( $n ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
				$left -= $n;
			}
			fflush( $fh );
			fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		wp_delete_file( $path );
	}

	public static function delete( $app_id, $key ) {
		$docs = (array) get_post_meta( $app_id, '_wbwpv_docs', true );
		if ( ! isset( $docs[ $key ] ) ) {
			return false;
		}
		self::shred( self::dir() . '/' . sanitize_key( $key ) . '.dat' );
		$name = $docs[ $key ]['name'];
		unset( $docs[ $key ] );
		update_post_meta( $app_id, '_wbwpv_docs', $docs );
		/* translators: %s: file */
		WBWPV_Core::log( $app_id, 'file_deleted', sprintf( __( 'Deleted %s', 'wbw-property-verification' ), $name ) );
		return true;
	}

	public static function delete_all( $app_id ) {
		$docs = (array) get_post_meta( $app_id, '_wbwpv_docs', true );
		foreach ( array_keys( $docs ) as $key ) {
			self::shred( self::dir() . '/' . sanitize_key( $key ) . '.dat' );
		}
		update_post_meta( $app_id, '_wbwpv_docs', array() );
	}

	public static function size( $bytes ) {
		return size_format( (int) $bytes, 1 );
	}
}
