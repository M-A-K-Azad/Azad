<?php
/**
 * Conversations and messages, kept in two small tables.
 *
 * A conversation is about one property (or none) and has two people: the "buyer"
 * (who started it) and the "owner" (the agent or owner who answers).
 *
 * @package WBWMessaging
 */

defined( 'ABSPATH' ) || exit;

class WBWMSG_Store {

	const DB_VERSION = '1';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_upgrade' ) );
		add_action( 'delete_user', array( __CLASS__, 'forget_user' ) );
		add_action( 'wbwua_delete_account', array( __CLASS__, 'forget_user' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
	}

	public static function threads_table() {
		global $wpdb;
		return $wpdb->prefix . 'wbwmsg_threads';
	}

	public static function messages_table() {
		global $wpdb;
		return $wpdb->prefix . 'wbwmsg_messages';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		$t = self::threads_table();
		$m = self::messages_table();
		dbDelta(
			"CREATE TABLE $t (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			property_id bigint(20) unsigned NOT NULL DEFAULT 0,
			agent_id bigint(20) unsigned NOT NULL DEFAULT 0,
			buyer_id bigint(20) unsigned NOT NULL DEFAULT 0,
			owner_id bigint(20) unsigned NOT NULL DEFAULT 0,
			subject varchar(200) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'open',
			created datetime NOT NULL,
			updated datetime NOT NULL,
			last_text varchar(255) NOT NULL DEFAULT '',
			last_sender bigint(20) unsigned NOT NULL DEFAULT 0,
			buyer_unread int(10) unsigned NOT NULL DEFAULT 0,
			owner_unread int(10) unsigned NOT NULL DEFAULT 0,
			buyer_hidden tinyint(1) NOT NULL DEFAULT 0,
			owner_hidden tinyint(1) NOT NULL DEFAULT 0,
			buyer_emailed int(10) unsigned NOT NULL DEFAULT 0,
			owner_emailed int(10) unsigned NOT NULL DEFAULT 0,
			reported tinyint(1) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY buyer (buyer_id,updated),
			KEY owner (owner_id,updated),
			KEY property (property_id)
			) $c;
			CREATE TABLE $m (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			thread_id bigint(20) unsigned NOT NULL,
			sender_id bigint(20) unsigned NOT NULL DEFAULT 0,
			body text NOT NULL,
			file_name varchar(190) NOT NULL DEFAULT '',
			file_path varchar(255) NOT NULL DEFAULT '',
			file_type varchar(60) NOT NULL DEFAULT '',
			file_size int(10) unsigned NOT NULL DEFAULT 0,
			created datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY thread (thread_id,id)
			) $c;"
		);
		update_option( 'wbwmsg_db_version', self::DB_VERSION );
		self::protect_folder();
	}

	public static function maybe_upgrade() {
		if ( self::DB_VERSION !== get_option( 'wbwmsg_db_version' ) ) {
			self::install();
		}
	}

	/* ------------------------------------------------------------ files */

	/** Attachments live in uploads/wbw-messages/, closed to direct visits. */
	public static function folder() {
		$up = wp_upload_dir( null, false );
		return trailingslashit( $up['basedir'] ) . 'wbw-messages';
	}

	public static function protect_folder() {
		$dir = self::folder();
		if ( ! wp_mkdir_p( $dir ) ) {
			return;
		}
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
	}

	/* ------------------------------------------------------------ threads */

	public static function now() {
		return current_time( 'mysql', true );
	}

	public static function thread( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::threads_table() . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $row ? $row : null;
	}

	/** The open conversation between two people about one property, if there is one. */
	public static function find( $property_id, $buyer_id, $owner_id ) {
		global $wpdb;
		$id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::threads_table() . ' WHERE property_id = %d AND buyer_id = %d AND owner_id = %d ORDER BY id DESC LIMIT 1', $property_id, $buyer_id, $owner_id ) ); // phpcs:ignore WordPress.DB
		return $id ? (int) $id : 0;
	}

	public static function create_thread( $d ) {
		global $wpdb;
		$now = self::now();
		$wpdb->insert( // phpcs:ignore WordPress.DB
			self::threads_table(),
			array(
				'property_id' => (int) $d['property_id'],
				'agent_id'    => (int) $d['agent_id'],
				'buyer_id'    => (int) $d['buyer_id'],
				'owner_id'    => (int) $d['owner_id'],
				'subject'     => mb_substr( (string) $d['subject'], 0, 200 ),
				'status'      => 'open',
				'created'     => $now,
				'updated'     => $now,
			)
		);
		return (int) $wpdb->insert_id;
	}

	public static function update_thread( $id, $data ) {
		global $wpdb;
		return $wpdb->update( self::threads_table(), $data, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB
	}

	public static function delete_thread( $id ) {
		global $wpdb;
		foreach ( self::messages( $id, 0, 100000 ) as $m ) {
			self::delete_file( $m );
		}
		$wpdb->delete( self::messages_table(), array( 'thread_id' => (int) $id ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( self::threads_table(), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB
	}

	/** Conversations of one person, newest first. */
	public static function user_threads( $user_id, $limit = 100 ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::threads_table() . ' WHERE (buyer_id = %d AND buyer_hidden = 0) OR (owner_id = %d AND owner_hidden = 0) ORDER BY updated DESC LIMIT %d', $user_id, $user_id, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	public static function unread( $user_id ) {
		global $wpdb;
		if ( ! $user_id ) {
			return 0;
		}
		$t = self::threads_table();
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(CASE WHEN buyer_id = %d THEN buyer_unread ELSE 0 END),0) + COALESCE(SUM(CASE WHEN owner_id = %d THEN owner_unread ELSE 0 END),0) FROM $t WHERE (buyer_id = %d AND buyer_hidden = 0) OR (owner_id = %d AND owner_hidden = 0)", $user_id, $user_id, $user_id, $user_id ) ); // phpcs:ignore WordPress.DB
	}

	/** For the admin list. */
	public static function all_threads( $args = array() ) {
		global $wpdb;
		$args  = wp_parse_args( $args, array( 'status' => '', 'search' => '', 'per_page' => 20, 'page' => 1 ) );
		$where = array( '1=1' );
		$vals  = array();
		if ( 'reported' === $args['status'] ) {
			$where[] = 'reported = 1';
		} elseif ( $args['status'] ) {
			$where[] = 'status = %s';
			$vals[]  = $args['status'];
		}
		if ( $args['search'] ) {
			$where[] = '(subject LIKE %s OR last_text LIKE %s)';
			$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$vals[]  = $like;
			$vals[]  = $like;
		}
		$t     = self::threads_table();
		$w     = implode( ' AND ', $where );
		$count = (int) $wpdb->get_var( $vals ? $wpdb->prepare( "SELECT COUNT(*) FROM $t WHERE $w", $vals ) : "SELECT COUNT(*) FROM $t WHERE $w" ); // phpcs:ignore WordPress.DB
		$vals[] = (int) $args['per_page'];
		$vals[] = ( max( 1, (int) $args['page'] ) - 1 ) * (int) $args['per_page'];
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE $w ORDER BY updated DESC LIMIT %d OFFSET %d", $vals ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array( $rows, $count );
	}

	public static function counts() {
		global $wpdb;
		$t = self::threads_table();
		return array(
			'all'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t" ), // phpcs:ignore WordPress.DB
			'open'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status = 'open'" ), // phpcs:ignore WordPress.DB
			'closed'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE status = 'closed'" ), // phpcs:ignore WordPress.DB
			'reported' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $t WHERE reported = 1" ), // phpcs:ignore WordPress.DB
			'messages' => (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::messages_table() ), // phpcs:ignore WordPress.DB
		);
	}

	/* ------------------------------------------------------------ messages */

	public static function add_message( $thread_id, $sender_id, $body, $file = array() ) {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB
			self::messages_table(),
			array(
				'thread_id' => (int) $thread_id,
				'sender_id' => (int) $sender_id,
				'body'      => (string) $body,
				'file_name' => (string) ( $file['name'] ?? '' ),
				'file_path' => (string) ( $file['path'] ?? '' ),
				'file_type' => (string) ( $file['type'] ?? '' ),
				'file_size' => (int) ( $file['size'] ?? 0 ),
				'created'   => self::now(),
			)
		);
		return (int) $wpdb->insert_id;
	}

	public static function message( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::messages_table() . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return $row ? $row : null;
	}

	/** Messages of a conversation, oldest first; $after = only newer than this message ID. */
	public static function messages( $thread_id, $after = 0, $limit = 300 ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::messages_table() . ' WHERE thread_id = %d AND id > %d ORDER BY id DESC LIMIT %d', $thread_id, $after, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array_reverse( (array) $rows );
	}

	public static function message_count( $thread_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::messages_table() . ' WHERE thread_id = %d', $thread_id ) ); // phpcs:ignore WordPress.DB
	}

	/** How many messages a person sent since a time (for the flood limit). */
	public static function sent_since( $user_id, $mysql_time ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::messages_table() . ' WHERE sender_id = %d AND created > %s', $user_id, $mysql_time ) ); // phpcs:ignore WordPress.DB
	}

	public static function threads_started_since( $user_id, $mysql_time ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::threads_table() . ' WHERE buyer_id = %d AND created > %s', $user_id, $mysql_time ) ); // phpcs:ignore WordPress.DB
	}

	public static function delete_file( $m ) {
		if ( ! empty( $m['file_path'] ) ) {
			$path = self::folder() . '/' . basename( dirname( $m['file_path'] ) ) . '/' . basename( $m['file_path'] );
			if ( file_exists( $path ) ) {
				wp_delete_file( $path );
				@rmdir( dirname( $path ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors,WordPress.WP.AlternativeFunctions
			}
		}
	}

	/* ------------------------------------------------------------ privacy */

	/** A deleted account takes its conversations with it. */
	public static function forget_user( $user_id ) {
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . self::threads_table() . ' WHERE buyer_id = %d OR owner_id = %d', $user_id, $user_id ) ); // phpcs:ignore WordPress.DB
		foreach ( $ids as $id ) {
			self::delete_thread( (int) $id );
		}
	}

	public static function register_eraser( $list ) {
		$list['wbw-messaging'] = array(
			'eraser_friendly_name' => __( 'Property messages', 'wbw-messaging' ),
			'callback'             => static function ( $email ) {
				$u = get_user_by( 'email', $email );
				if ( $u ) {
					self::forget_user( $u->ID );
				}
				return array( 'items_removed' => (bool) $u, 'items_retained' => false, 'messages' => array(), 'done' => true );
			},
		);
		return $list;
	}

	public static function register_exporter( $list ) {
		$list['wbw-messaging'] = array(
			'exporter_friendly_name' => __( 'Property messages', 'wbw-messaging' ),
			'callback'               => static function ( $email ) {
				$u    = get_user_by( 'email', $email );
				$data = array();
				if ( $u ) {
					foreach ( self::user_threads( $u->ID, 500 ) as $t ) {
						foreach ( self::messages( $t['id'] ) as $m ) {
							if ( (int) $m['sender_id'] !== $u->ID ) {
								continue;
							}
							$data[] = array(
								'group_id'    => 'wbw-messages',
								'group_label' => __( 'Property messages', 'wbw-messaging' ),
								'item_id'     => 'wbw-message-' . $m['id'],
								'data'        => array(
									array( 'name' => __( 'Conversation', 'wbw-messaging' ), 'value' => $t['subject'] ),
									array( 'name' => __( 'Sent', 'wbw-messaging' ), 'value' => $m['created'] ),
									array( 'name' => __( 'Message', 'wbw-messaging' ), 'value' => $m['body'] ),
								),
							);
						}
					}
				}
				return array( 'data' => $data, 'done' => true );
			},
		);
		return $list;
	}
}
