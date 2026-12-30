<?php
/**
 * Files of customers. They are kept under random names without their ending in a closed folder, and only this plugin hands them out.
 *
 * @package WBWCheckoutFieldEditor
 */

defined( 'ABSPATH' ) || exit;

class WBWCF_Files {

	public static function init() {
		add_action( 'wc_ajax_wbwcf_upload', array( __CLASS__, 'upload' ) );
		add_action( 'init', array( __CLASS__, 'download' ), 20 );
		add_action( 'wbwcf_clean', array( __CLASS__, 'clean' ) );
		add_action( 'woocommerce_before_delete_order', array( __CLASS__, 'order_gone' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'order_gone' ) );
	}

	/** Types that no browser and no server runs. */
	public static function allowed() {
		return (array) apply_filters( 'wbwcf_file_types', array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'heic', 'tif', 'tiff', 'psd', 'ai', 'eps', 'pdf', 'doc', 'docx', 'odt', 'rtf', 'txt', 'csv', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp', 'zip', 'mp3', 'wav', 'm4a', 'ogg', 'mp4', 'mov', 'webm' ) );
	}

	/** The limit of a field, no higher than that of the store and of the server. */
	public static function mb( $f ) {
		return max( 1, (int) floor( min( $f['file']['mb'], WBWCF_Options::get( 'mb' ), wp_max_upload_size() / MB_IN_BYTES ) ) );
	}

	private static function dir( $make = false ) {
		$up   = wp_upload_dir( null, false );
		$name = (string) get_option( 'wbwcf_dir', '' );
		if ( ! $name && $make ) {
			$name = 'wbwcf-' . strtolower( wp_generate_password( 20, false ) );
			add_option( 'wbwcf_dir', $name, '', false );
		}
		$dir = $name ? trailingslashit( $up['basedir'] ) . $name . '/' : '';
		if ( $make && $dir && ! file_exists( $dir . '.htaccess' ) ) {
			wp_mkdir_p( $dir );
			file_put_contents( $dir . '.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			file_put_contents( $dir . 'index.html', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		return $dir;
	}

	private static function token( $t ) {
		return is_string( $t ) && preg_match( '/^[a-z0-9]{32}$/', $t ) ? $t : '';
	}

	public static function path( $token ) {
		$dir = self::dir();
		return $dir && self::token( $token ) && is_file( $dir . $token . '.dat' ) ? $dir . $token . '.dat' : '';
	}

	/** Who uploads: the customer's WooCommerce session. */
	private static function who() {
		return WC()->session ? (string) WC()->session->get_customer_id() : '';
	}

	private static function note( $token ) {
		$n = self::token( $token ) ? get_transient( 'wbwcf_f_' . $token ) : false;
		return is_array( $n ) ? $n : null;
	}

	/** The tokens that this customer really uploaded for this field. */
	public static function known( $tokens, $field ) {
		$out = array();
		foreach ( $tokens as $t ) {
			$n = is_scalar( $t ) ? self::note( (string) $t ) : null;
			if ( $n && $n['field'] === $field && self::path( $t ) && in_array( $n['who'], self::ids(), true ) ) {
				$out[] = (string) $t;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/** Logging in at the checkout gives the session another id; the old one is kept in the session itself. */
	private static function ids() {
		$list   = WC()->session ? (array) WC()->session->get( 'wbwcf_ids', array() ) : array();
		$list[] = self::who();
		return array_filter( $list );
	}

	public static function name( $token ) {
		$n = self::note( $token );
		return $n ? $n['name'] : '';
	}

	/** Name, size and type for the order. */
	public static function info( $token ) {
		$n = self::note( $token );
		return $n ? array( 'token' => $token, 'name' => $n['name'], 'size' => $n['size'], 'mime' => $n['mime'] ) : null;
	}

	public static function upload() {
		$fail = static function ( $text ) {
			wp_send_json_error( array( 'text' => $text ) );
		};
		$wrong = __( 'The upload did not work. Please reload the page and try again.', 'wbw-checkout-field-editor' );
		if ( ! wbwcf_licensed() || ! check_ajax_referer( 'wbwcf_upload', 'nonce', false ) || ! WC()->session ) {
			$fail( $wrong );
		}
		if ( ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		$id  = isset( $_POST['field'] ) && is_string( $_POST['field'] ) ? sanitize_key( $_POST['field'] ) : '';
		$all = WBWCF_Fields::flat();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- every part is checked below.
		$up = isset( $_FILES['file'] ) && is_string( $_FILES['file']['tmp_name'] ) ? $_FILES['file'] : null;
		if ( ! isset( $all[ $id ] ) || 'file' !== $all[ $id ]['type'] || ! $all[ $id ]['on'] || ! $up ) {
			$fail( $wrong );
		}
		$f = $all[ $id ];
		if ( in_array( (int) $up['error'], array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) || $up['size'] > self::mb( $f ) * MB_IN_BYTES ) {
			$fail( __( 'This file is too large.', 'wbw-checkout-field-editor' ) );
		}
		if ( UPLOAD_ERR_OK !== (int) $up['error'] || ! is_uploaded_file( $up['tmp_name'] ) || ! $up['size'] ) {
			$fail( $wrong );
		}
		// Nobody can fill the disk: at most 40 files per customer and hour, counted by the address as well.
		$ip = 'wbwcf_n_' . md5( WC_Geolocation::get_ip_address() . wp_salt() );
		$n  = (int) get_transient( $ip );
		if ( $n >= 40 ) {
			$fail( __( 'Too many files. Please try again in an hour.', 'wbw-checkout-field-editor' ) );
		}
		set_transient( $ip, $n + 1, HOUR_IN_SECONDS );

		$name = sanitize_file_name( wp_unslash( $up['name'] ) );
		$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		$want = array_intersect( array_map( 'trim', explode( ',', $f['file']['ext'] ) ), self::allowed() );
		if ( ! in_array( $ext, $want, true ) || ! self::real( $up['tmp_name'], $name, $ext ) ) {
			$fail( __( 'This type of file is not allowed.', 'wbw-checkout-field-editor' ) );
		}
		$dir   = self::dir( true );
		$token = strtolower( wp_generate_password( 32, false ) );
		if ( ! move_uploaded_file( $up['tmp_name'], $dir . $token . '.dat' ) ) { // phpcs:ignore Generic.PHP.ForbiddenFunctions
			$fail( $wrong );
		}
		chmod( $dir . $token . '.dat', 0640 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$ids   = self::ids();
		WC()->session->set( 'wbwcf_ids', array_slice( array_values( array_unique( $ids ) ), -5 ) );
		$types = wp_get_mime_types();
		$mime  = 'application/octet-stream';
		foreach ( $types as $k => $m ) {
			if ( in_array( $ext, explode( '|', $k ), true ) ) {
				$mime = $m;
			}
		}
		set_transient( 'wbwcf_f_' . $token, array( 'field' => $id, 'who' => self::who(), 'name' => mb_substr( $name, 0, 150 ), 'size' => (int) $up['size'], 'mime' => $mime ), DAY_IN_SECONDS );
		if ( ! wp_next_scheduled( 'wbwcf_clean' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'wbwcf_clean' );
		}
		wp_send_json_success( array( 'token' => $token, 'name' => $name ) );
	}

	/** Is the content what the ending says? */
	private static function real( $path, $name, $ext ) {
		if ( in_array( $ext, array( 'jpg', 'jpeg', 'png', 'gif', 'webp' ), true ) ) {
			$size = @getimagesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a broken file is an answer, not an error.
			$is   = array( 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp' );
			return $size && $size['mime'] === $is[ $ext ];
		}
		$head = (string) file_get_contents( $path, false, null, 0, 1024 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( preg_match( '/<\?php|<\?=|<script|<html|^#!|^MZ|^\x7fELF/i', $head ) ) {
			return false;
		}
		if ( 'pdf' === $ext ) {
			return false !== strpos( $head, '%PDF-' );
		}
		if ( in_array( $ext, array( 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'odp', 'zip' ), true ) ) {
			return 0 === strpos( $head, 'PK' );
		}
		return true;
	}

	/* ------------------------------------------------------------ handing out */

	/** The order's own secret key is part of the address, as in WooCommerce's payment links. */
	public static function url( $order, $token ) {
		return add_query_arg( array( 'wbwcf_file' => $token, 'order' => $order->get_id(), 'key' => $order->get_order_key() ), home_url( '/' ) );
	}

	public static function download() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- a link in an email; the order key is the proof.
		if ( empty( $_GET['wbwcf_file'] ) ) {
			return;
		}
		$token = is_string( $_GET['wbwcf_file'] ) ? self::token( sanitize_key( $_GET['wbwcf_file'] ) ) : '';
		$order = isset( $_GET['order'] ) && is_scalar( $_GET['order'] ) ? wc_get_order( absint( $_GET['order'] ) ) : null;
		$key   = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		// phpcs:enable
		$file = null;
		if ( $token && $order instanceof WC_Order && ( hash_equals( $order->get_order_key(), $key ) || current_user_can( 'edit_shop_orders' ) ) ) {
			foreach ( WBWCF_Order::items( $order ) as $i ) {
				foreach ( isset( $i['files'] ) ? $i['files'] : array() as $x ) {
					if ( $x['token'] === $token ) {
						$file = $x;
					}
				}
			}
		}
		$path = $file ? self::path( $token ) : '';
		if ( ! $path ) {
			wp_die( esc_html__( 'This file is not here any more, or the link is not complete.', 'wbw-checkout-field-editor' ), '', array( 'response' => 404 ) );
		}
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'Content-Disposition: attachment; filename="' . str_replace( array( '"', '\\' ), '', remove_accents( $file['name'] ) ) . '"; filename*=UTF-8\'\'' . rawurlencode( $file['name'] ) );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/* ------------------------------------------------------------ cleaning up */

	public static function delete( $token ) {
		$path = self::path( $token );
		if ( $path ) {
			wp_delete_file( $path );
		}
		delete_transient( 'wbwcf_f_' . $token );
	}

	/** A file of an order gets its order in a small file next to it, so the daily cleaning keeps it. */
	public static function claim( $token, $order_id ) {
		$path = self::path( $token );
		if ( $path ) {
			file_put_contents( substr( $path, 0, -4 ) . '.own', (string) (int) $order_id ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}

	public static function clean() {
		$dir  = self::dir();
		$days = (int) WBWCF_Options::get( 'files_days' );
		foreach ( $dir ? (array) glob( $dir . '*.dat' ) : array() as $path ) {
			$own = substr( $path, 0, -4 ) . '.own';
			$age = time() - (int) filemtime( file_exists( $own ) ? $own : $path );
			if ( file_exists( $own ) ? $days && $age > $days * DAY_IN_SECONDS : $age > DAY_IN_SECONDS ) {
				wp_delete_file( $path );
				if ( file_exists( $own ) ) {
					wp_delete_file( $own );
				}
			}
		}
	}

	public static function drop( $token ) {
		$dir = self::dir();
		self::delete( $token );
		if ( $dir && self::token( $token ) && file_exists( $dir . $token . '.own' ) ) {
			wp_delete_file( $dir . $token . '.own' );
		}
	}

	/** An order that is deleted for good takes its files with it. */
	public static function order_gone( $id ) {
		$order = 'before_delete_post' === current_action() && ! in_array( get_post_type( $id ), array( 'shop_order', 'shop_order_placehold' ), true ) ? null : wc_get_order( $id );
		if ( $order instanceof WC_Order ) {
			foreach ( WBWCF_Order::items( $order ) as $i ) {
				foreach ( isset( $i['files'] ) ? $i['files'] : array() as $x ) {
					self::drop( $x['token'] );
				}
			}
		}
	}
}
