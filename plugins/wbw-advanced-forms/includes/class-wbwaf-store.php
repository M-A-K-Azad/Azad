<?php
/**
 * Submissions, files and numbers: where they are kept, who may see them and when they are deleted.
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

class WBWAF_Store {

	const DB = '1';

	public static function init() {
		if ( self::DB !== get_option( 'wbwaf_db' ) ) {
			self::tables();
		}
		add_action( 'wbwaf_daily', array( __CLASS__, 'daily' ) );
		if ( ! wp_next_scheduled( 'wbwaf_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'wbwaf_daily' );
		}
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'erasers' ) );
		add_action( 'admin_init', array( __CLASS__, 'policy' ) );
		add_action( 'admin_post_wbwaf_file', array( __CLASS__, 'download' ) );
	}

	public static function table( $t = 'entries' ) {
		global $wpdb;
		return $wpdb->prefix . 'wbwaf_' . $t;
	}

	private static function tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		dbDelta( 'CREATE TABLE ' . self::table() . " (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
form varchar(40) NOT NULL DEFAULT '',
name varchar(190) NOT NULL DEFAULT '',
state varchar(10) NOT NULL DEFAULT 'new',
made datetime NOT NULL DEFAULT '2000-01-01 00:00:00',
email varchar(190) NOT NULL DEFAULT '',
data longtext NOT NULL,
info longtext NOT NULL,
PRIMARY KEY  (id),
KEY form (form),
KEY made (made),
KEY email (email)
) $c;" );
		dbDelta( 'CREATE TABLE ' . self::table( 'stats' ) . " (
form varchar(40) NOT NULL,
day date NOT NULL,
what varchar(60) NOT NULL,
n int(10) unsigned NOT NULL DEFAULT 0,
PRIMARY KEY  (form,day,what)
) $c;" );
		update_option( 'wbwaf_db', self::DB );
	}

	/* ------------------------------------------------------------ submissions */

	/** $data: list of array( key, label, type, value, text ). Files: value is a list of array( name, file, size ). */
	public static function add( $form, $name, $email, $data, $info, $state = 'new' ) {
		global $wpdb;
		$ok = $wpdb->insert( self::table(), array( 'form' => $form, 'name' => mb_substr( $name, 0, 190 ), 'state' => $state, 'made' => gmdate( 'Y-m-d H:i:s' ), 'email' => mb_substr( $email, 0, 190 ), 'data' => wp_json_encode( $data ), 'info' => wp_json_encode( $info ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	public static function get( $id ) {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		return $r ? self::open( $r ) : null;
	}

	private static function open( $r ) {
		$r->data = json_decode( $r->data, true );
		$r->info = json_decode( $r->info, true );
		$r->data = is_array( $r->data ) ? $r->data : array();
		$r->info = is_array( $r->info ) ? $r->info : array();
		return $r;
	}

	public static function note( $id, $lines ) {
		global $wpdb;
		$r = $id ? self::get( $id ) : null;
		if ( $r && $lines ) {
			$r->info['log'] = array_slice( array_merge( $r->info['log'] ?? array(), $lines ), -40 );
			$wpdb->update( self::table(), array( 'info' => wp_json_encode( $r->info ) ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	private static function where( $q ) {
		global $wpdb;
		$w = array( '1=1' );
		if ( ! empty( $q['form'] ) ) {
			$w[] = $wpdb->prepare( 'form = %s', $q['form'] );
		}
		if ( ! empty( $q['state'] ) ) {
			$w[] = $wpdb->prepare( 'state = %s', $q['state'] );
		} else {
			$w[] = "state <> 'spam'";
		}
		if ( ! empty( $q['s'] ) ) {
			$like = '%' . $wpdb->esc_like( $q['s'] ) . '%';
			$json = '%' . $wpdb->esc_like( trim( wp_json_encode( $q['s'] ), '"' ) ) . '%';
			$w[]  = $wpdb->prepare( '(data LIKE %s OR data LIKE %s OR email LIKE %s)', $like, $json, $like );
		}
		foreach ( array( 'from' => '>=', 'to' => '<' ) as $k => $op ) {
			if ( ! empty( $q[ $k ] ) && preg_match( '/^\d{4}-\d\d-\d\d$/', $q[ $k ] ) ) {
				$d   = new DateTime( $q[ $k ] . ' 00:00:00', wp_timezone() );
				$d   = 'to' === $k ? $d->modify( '+1 day' ) : $d;
				$w[] = $wpdb->prepare( "made $op %s", gmdate( 'Y-m-d H:i:s', $d->getTimestamp() ) ); // phpcs:ignore WordPress.DB.PreparedSQL
			}
		}
		return implode( ' AND ', $w );
	}

	public static function find( $q, $limit = 20, $offset = 0 ) {
		global $wpdb;
		return array_map( array( __CLASS__, 'open' ), $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' WHERE ' . self::where( $q ) . $wpdb->prepare( ' ORDER BY id DESC LIMIT %d OFFSET %d', $limit, $offset ) ) ); // phpcs:ignore WordPress.DB
	}

	public static function count( $q = array() ) {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE ' . self::where( $q ) ); // phpcs:ignore WordPress.DB
	}

	/** Names of all forms that have submissions. */
	public static function names() {
		global $wpdb;
		$out = array();
		foreach ( $wpdb->get_results( 'SELECT form, MAX(id) m FROM ' . self::table() . ' GROUP BY form ORDER BY m DESC' ) as $r ) { // phpcs:ignore WordPress.DB
			$out[ $r->form ] = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT name FROM ' . self::table() . ' WHERE id = %d', $r->m ) ); // phpcs:ignore WordPress.DB
		}
		return $out;
	}

	public static function mark( $ids, $state ) {
		global $wpdb;
		foreach ( $ids as $id ) {
			$wpdb->update( self::table(), array( 'state' => $state ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}

	public static function delete( $ids ) {
		global $wpdb;
		foreach ( $ids as $id ) {
			$r = self::get( $id );
			if ( $r ) {
				foreach ( $r->data as $d ) {
					if ( 'file' === $d['type'] ) {
						self::drop_files( $d['value'] );
					}
				}
				$wpdb->delete( self::table(), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
	}

	/** Deletes what is older than the owner wants to keep. */
	public static function daily() {
		global $wpdb;
		$days = (int) WBWAF_Options::get( 'keep' );
		$old  = static function ( $n ) {
			return gmdate( 'Y-m-d H:i:s', time() - $n * DAY_IN_SECONDS );
		};
		if ( $days ) {
			self::delete( $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE made < %s LIMIT 2000', $old( $days ) ) ) ); // phpcs:ignore WordPress.DB
		}
		self::delete( $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . self::table() . " WHERE state = 'spam' AND made < %s LIMIT 2000", $old( 30 ) ) ) ); // phpcs:ignore WordPress.DB
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table( 'stats' ) . ' WHERE day < %s', substr( $old( 400 ), 0, 10 ) ) ); // phpcs:ignore WordPress.DB
	}

	/* ------------------------------------------------------------ files */

	/** A folder with a name that nobody can guess, closed for web servers that read .htaccess. */
	public static function dir() {
		$up   = wp_upload_dir( null, false );
		$name = get_option( 'wbwaf_dir' );
		if ( ! is_string( $name ) || ! preg_match( '/^wbwaf-[a-f0-9]{24}$/', $name ) ) {
			$name = 'wbwaf-' . bin2hex( random_bytes( 12 ) );
			update_option( 'wbwaf_dir', $name, false );
		}
		$dir = $up['basedir'] . '/' . $name;
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		return $dir;
	}

	/** Checks the files of a field. Returns an error text or a list of files that may be kept. */
	public static function look( $f, $files ) {
		$t    = WBWAF_Fields::texts();
		$list = array();
		foreach ( is_array( $files['name'] ?? null ) ? $files['name'] : array() as $i => $name ) {
			$err = $files['error'][ $i ] ?? UPLOAD_ERR_NO_FILE;
			if ( ! is_int( $err ) || ! is_string( $name ) || UPLOAD_ERR_NO_FILE === $err ) {
				continue;
			}
			if ( UPLOAD_ERR_INI_SIZE === $err || UPLOAD_ERR_FORM_SIZE === $err ) {
				return sprintf( $t['big'], WBWAF_Fields::mb( $f ) );
			}
			if ( UPLOAD_ERR_OK !== $err || ! is_uploaded_file( $files['tmp_name'][ $i ] ) ) {
				return $t['upload'];
			}
			$list[] = array( 'name' => sanitize_file_name( $name ), 'tmp' => $files['tmp_name'][ $i ], 'size' => (int) filesize( $files['tmp_name'][ $i ] ) );
		}
		if ( ! $list ) {
			return 'yes' === ( $f['need'] ?? '' ) ? ( trim( (string) ( $f['error'] ?? '' ) ) ? $f['error'] : $t['need'] ) : array();
		}
		$max = max( 1, (int) ( $f['max'] ?? 1 ) );
		if ( count( $list ) > $max ) {
			return sprintf( $t['files'], $max );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$mimes = array();
		foreach ( wp_get_mime_types() as $ext => $mime ) {
			if ( array_intersect( explode( '|', $ext ), WBWAF_Fields::endings( $f ) ) ) {
				$mimes[ $ext ] = $mime;
			}
		}
		foreach ( $list as $k => $x ) {
			if ( $x['size'] > WBWAF_Fields::mb( $f ) * MB_IN_BYTES ) {
				return sprintf( $t['big'], WBWAF_Fields::mb( $f ) );
			}
			$is = wp_check_filetype_and_ext( $x['tmp'], $x['name'], $mimes );
			if ( ! $is['ext'] || ! $is['type'] || ! in_array( strtolower( $is['ext'] ), WBWAF_Fields::endings( $f ), true ) ) {
				return $t['file'];
			}
			$list[ $k ]['mime'] = $is['type'];
			$list[ $k ]['name'] = $is['proper_filename'] ? $is['proper_filename'] : $x['name'];
		}
		return $list;
	}

	/** Moves checked files. They get a name without an ending, so no server runs or shows them. */
	public static function keep( $list ) {
		$out = array();
		foreach ( $list as $x ) {
			$file = bin2hex( random_bytes( 16 ) ) . '.bin';
			if ( move_uploaded_file( $x['tmp'], self::dir() . '/' . $file ) ) { // phpcs:ignore Generic.PHP.ForbiddenFunctions
				$out[] = array( 'name' => $x['name'], 'file' => $file, 'size' => $x['size'], 'mime' => $x['mime'] );
			}
		}
		return $out;
	}

	public static function path( $file ) {
		return is_string( $file ) && preg_match( '/^[a-f0-9]{32}\.bin$/', $file ) ? self::dir() . '/' . $file : '';
	}

	public static function drop_files( $files ) {
		foreach ( is_array( $files ) ? $files : array() as $x ) {
			$p = self::path( $x['file'] ?? '' );
			if ( $p && is_file( $p ) ) {
				wp_delete_file( $p );
			}
		}
	}

	public static function link( $entry, $file ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wbwaf_file&entry=' . (int) $entry . '&file=' . rawurlencode( $file ) ), 'wbwaf_file_' . $file );
	}

	/** Only administrators get a file, always as a download. */
	public static function download() {
		$file = isset( $_GET['file'] ) && is_string( $_GET['file'] ) ? sanitize_text_field( wp_unslash( $_GET['file'] ) ) : '';
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-advanced-forms' ), 403 );
		}
		check_admin_referer( 'wbwaf_file_' . $file );
		$r = self::get( absint( $_GET['entry'] ?? 0 ) );
		$p = self::path( $file );
		foreach ( $r ? $r->data : array() as $d ) {
			foreach ( 'file' === $d['type'] && is_array( $d['value'] ) ? $d['value'] : array() as $x ) {
				if ( $x['file'] === $file && $p && is_file( $p ) ) {
					nocache_headers();
					header( 'Content-Type: application/octet-stream' );
					header( 'X-Content-Type-Options: nosniff' );
					header( 'Content-Disposition: attachment; filename="' . str_replace( array( '"', "\r", "\n" ), '', $x['name'] ) . '"' );
					header( 'Content-Length: ' . filesize( $p ) );
					readfile( $p ); // phpcs:ignore WordPress.WP.AlternativeFunctions
					exit;
				}
			}
		}
		wp_die( esc_html__( 'This file no longer exists.', 'wbw-advanced-forms' ), 404 );
	}

	/* ------------------------------------------------------------ numbers without personal data */

	public static function bump( $form, $what ) {
		global $wpdb;
		if ( WBWAF_Options::get( 'stats' ) ) {
			$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . self::table( 'stats' ) . ' (form,day,what,n) VALUES (%s,%s,%s,1) ON DUPLICATE KEY UPDATE n = n + 1', $form, wp_date( 'Y-m-d' ), $what ) ); // phpcs:ignore WordPress.DB
		}
	}

	/** form => what => number, for the last days. */
	public static function stats( $days ) {
		global $wpdb;
		$out = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( 'SELECT form, what, SUM(n) n FROM ' . self::table( 'stats' ) . ' WHERE day > %s GROUP BY form, what', wp_date( 'Y-m-d', time() - $days * DAY_IN_SECONDS ) ) ) as $r ) { // phpcs:ignore WordPress.DB
			$out[ $r->form ][ $r->what ] = (int) $r->n;
		}
		return $out;
	}

	/* ------------------------------------------------------------ CSV */

	/** A cell that a spreadsheet does not run as a formula. */
	public static function cell( $v ) {
		$v = (string) $v;
		return '' !== $v && preg_match( '/^\s*[=+\-@\t\r]/', $v ) && ! is_numeric( $v ) ? "'" . $v : $v;
	}

	public static function csv( $q, $sep = ',' ) {
		$cols = array();
		$n    = self::count( $q );
		for ( $o = 0; $o < $n; $o += 500 ) {
			foreach ( self::find( $q, 500, $o ) as $r ) {
				foreach ( $r->data as $d ) {
					$cols[ $d['key'] ] = $cols[ $d['key'] ] ?? $d['label'];
				}
			}
		}
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$put = static function ( $row ) use ( $out, $sep ) {
			fputcsv( $out, array_map( array( __CLASS__, 'cell' ), $row ), $sep, '"', '' );
		};
		$put( array_merge( array( __( 'Number', 'wbw-advanced-forms' ), __( 'Date', 'wbw-advanced-forms' ), __( 'Form', 'wbw-advanced-forms' ), __( 'Status', 'wbw-advanced-forms' ) ), array_values( $cols ), array( __( 'Page', 'wbw-advanced-forms' ) ) ) );
		for ( $o = 0; $o < $n; $o += 500 ) {
			foreach ( self::find( $q, 500, $o ) as $r ) {
				$by = array_column( $r->data, 'text', 'key' );
				$put( array_merge( array( $r->id, get_date_from_gmt( $r->made ), $r->name, self::states()[ $r->state ] ?? $r->state ), array_map( static function ( $k ) use ( $by ) {
					return $by[ $k ] ?? '';
				}, array_keys( $cols ) ), array( $r->info['url'] ?? '' ) ) );
			}
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	public static function states() {
		return array( 'new' => __( 'New', 'wbw-advanced-forms' ), 'read' => __( 'Read', 'wbw-advanced-forms' ), 'spam' => __( 'Spam', 'wbw-advanced-forms' ) );
	}

	/* ------------------------------------------------------------ privacy tools of WordPress */

	public static function exporters( $e ) {
		$e['wbw-advanced-forms'] = array( 'exporter_friendly_name' => 'WBW Advanced Forms', 'callback' => array( __CLASS__, 'export' ) );
		return $e;
	}

	public static function erasers( $e ) {
		$e['wbw-advanced-forms'] = array( 'eraser_friendly_name' => 'WBW Advanced Forms', 'callback' => array( __CLASS__, 'erase' ) );
		return $e;
	}

	private static function of( $email, $offset = 0 ) {
		global $wpdb;
		return $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE email = %s ORDER BY id LIMIT 100 OFFSET %d', $email, $offset ) ); // phpcs:ignore WordPress.DB
	}

	public static function export( $email, $page = 1 ) {
		$ids = self::of( $email, 100 * ( max( 1, (int) $page ) - 1 ) );
		$out = array();
		foreach ( $ids as $id ) {
			$r    = self::get( $id );
			$rows = array( array( 'name' => __( 'Date', 'wbw-advanced-forms' ), 'value' => get_date_from_gmt( $r->made ) ) );
			foreach ( $r->data as $d ) {
				$rows[] = array( 'name' => $d['label'], 'value' => nl2br( esc_html( $d['text'] ) ) );
			}
			$out[] = array( 'group_id' => 'wbwaf', 'group_label' => __( 'Form submissions', 'wbw-advanced-forms' ), 'item_id' => 'wbwaf-' . $id, 'data' => $rows );
		}
		return array( 'data' => $out, 'done' => count( $ids ) < 100 );
	}

	public static function erase( $email ) {
		$ids = self::of( $email );
		self::delete( $ids );
		return array( 'items_removed' => (bool) $ids, 'items_retained' => false, 'messages' => array(), 'done' => count( $ids ) < 100 );
	}

	public static function policy() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( 'WBW Advanced Forms', '<p>' . esc_html__( 'When you send a form on this website, we keep what you typed, the time and the page, so that we can answer you. If you add files, we keep them too.', 'wbw-advanced-forms' ) . '</p>' );
		}
	}
}
