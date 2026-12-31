<?php
/**
 * Wishlists and their products: three small tables, the owner of a wishlist, and every change to it.
 *
 * A guest is known by a random cookie. Only its hash is stored, so the table alone opens no wishlist.
 *
 * @package WBWWishlist
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- own tables; the table names come from table().

class WBWWL_Store {

	const DB     = '1';
	const COOKIE = 'wbwwl_guest';
	const STATE  = 'wbwwl_v'; // "count-version", read by the script: it asks the server only when the version is new.
	const LISTS  = 20;

	private static $lists = null;
	private static $token = null;

	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'wbwwl_' . $name;
	}

	public static function installed() {
		return (bool) get_option( 'wbwwl_db' );
	}

	public static function init() {
		add_action( 'set_current_user', array( __CLASS__, 'forget_lists' ) );
		if ( self::DB !== get_option( 'wbwwl_db' ) ) {
			self::install();
		}
		add_action( 'wp_loaded', array( __CLASS__, 'visitor' ) );
		add_action( 'wp_logout', array( __CLASS__, 'forget_state' ) );
		add_action( 'deleted_user', array( __CLASS__, 'delete_user' ) );
		add_action( 'deleted_post', array( __CLASS__, 'delete_product' ) );
	}

	public static function install() {
		global $wpdb;
		$c = $wpdb->get_charset_collate();
		$l = self::table( 'lists' );
		$i = self::table( 'items' );
		$s = self::table( 'stats' );
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			"CREATE TABLE $l (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			guest char(64) NOT NULL DEFAULT '',
			name varchar(100) NOT NULL DEFAULT '',
			privacy varchar(10) NOT NULL DEFAULT 'private',
			share_key char(20) NOT NULL DEFAULT '',
			updated datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY guest (guest),
			KEY share_key (share_key)
			) $c;
			CREATE TABLE $i (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			list_id bigint(20) unsigned NOT NULL,
			product_id bigint(20) unsigned NOT NULL,
			variation_id bigint(20) unsigned NOT NULL DEFAULT 0,
			hash char(32) NOT NULL DEFAULT '',
			attributes text NOT NULL,
			qty int(10) unsigned NOT NULL DEFAULT 1,
			price decimal(26,8) NOT NULL DEFAULT 0,
			ref decimal(26,8) NOT NULL DEFAULT 0,
			stock tinyint(1) NOT NULL DEFAULT 1,
			added datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY item (list_id,product_id,variation_id,hash),
			KEY product_id (product_id)
			) $c;
			CREATE TABLE $s (
			day date NOT NULL,
			product_id bigint(20) unsigned NOT NULL DEFAULT 0,
			event varchar(10) NOT NULL,
			n int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (day,product_id,event)
			) $c;"
		);
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $i ) ) ) !== $i ) {
			return; // Try again at the next visit.
		}
		update_option( 'wbwwl_db', self::DB );
		if ( ! get_option( WBWWL_Options::PAGE ) ) {
			$id = wp_insert_post(
				array(
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'post_title'     => __( 'Wishlist', 'wbw-wishlist' ),
					'post_content'   => "<!-- wp:shortcode -->\n[wbw_wishlist]\n<!-- /wp:shortcode -->",
					'comment_status' => 'closed',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				update_option( WBWWL_Options::PAGE, $id );
			}
		}
	}

	/* ------------------------------------------------------------ owner */

	private static function cookie( $name, $value, $days, $script = false ) {
		if ( headers_sent() ) {
			return;
		}
		setcookie(
			$name,
			$value,
			array(
				'expires'  => $days ? time() + $days * DAY_IN_SECONDS : time() - YEAR_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => (string) COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => ! $script,
				'samesite' => 'Lax',
			)
		);
		if ( $days ) {
			$_COOKIE[ $name ] = $value;
		} else {
			unset( $_COOKIE[ $name ] );
		}
	}

	private static function token() {
		if ( null === self::$token ) {
			$t           = isset( $_COOKIE[ self::COOKIE ] ) && is_string( $_COOKIE[ self::COOKIE ] ) ? $_COOKIE[ self::COOKIE ] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- checked in the next line.
			self::$token = preg_match( '/^[a-f0-9]{32}$/', $t ) ? $t : '';
		}
		return self::$token;
	}

	public static function allowed() {
		return is_user_logged_in() || WBWWL_Options::get( 'guest' );
	}

	/** SQL condition for the visitor's own wishlists, or '' when there can be none. */
	private static function mine() {
		global $wpdb;
		if ( is_user_logged_in() ) {
			return $wpdb->prepare( 'user_id = %d', get_current_user_id() );
		}
		return self::token() && WBWWL_Options::get( 'guest' ) ? $wpdb->prepare( 'user_id = 0 AND guest = %s', hash( 'sha256', self::token() ) ) : '';
	}

	/** Once per page: moves a guest wishlist into the account, and gives the script the newest version. */
	public static function visitor() {
		if ( ! is_user_logged_in() || wp_doing_cron() ) {
			return;
		}
		if ( self::token() && WBWWL_Options::get( 'guest_merge' ) ) {
			self::merge();
		}
		$state = (string) get_user_meta( get_current_user_id(), 'wbwwl_state', true );
		$now   = isset( $_COOKIE[ self::STATE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::STATE ] ) ) : '';
		if ( $state !== $now && ! is_admin() ) {
			self::cookie( self::STATE, $state, $state ? 30 : 0, true );
		}
	}

	private static function merge() {
		global $wpdb;
		$guest = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'lists' ) . ' WHERE user_id = 0 AND guest = %s', hash( 'sha256', self::token() ) ) );
		self::cookie( self::COOKIE, '', 0 );
		self::$token = '';
		if ( ! $guest ) {
			return;
		}
		$to = self::first( true );
		foreach ( $guest as $list ) {
			// Products that the account already has stay behind and are deleted with the guest wishlist.
			$wpdb->query( $wpdb->prepare( 'UPDATE IGNORE ' . self::table( 'items' ) . ' SET list_id = %d WHERE list_id = %d', $to->id, $list->id ) );
			$wpdb->delete( self::table( 'items' ), array( 'list_id' => $list->id ) );
			$wpdb->delete( self::table( 'lists' ), array( 'id' => $list->id ) );
		}
		self::changed( $to->id );
	}

	public static function forget_state() {
		self::cookie( self::STATE, '', 0, true );
	}

	/** After every change: new version for the script, new end date for guests. */
	private static function changed( $list_id = 0 ) {
		global $wpdb;
		if ( $list_id ) {
			$wpdb->update( self::table( 'lists' ), array( 'updated' => current_time( 'mysql', true ) ), array( 'id' => $list_id ) );
		}
		self::$lists = null;
		$state       = array_sum( wp_list_pluck( self::lists(), 'n' ) ) . '-' . wp_generate_password( 8, false );
		$days        = is_user_logged_in() ? 30 : WBWWL_Options::get( 'guest_days' );
		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), 'wbwwl_state', $state );
		} elseif ( self::token() ) {
			self::cookie( self::COOKIE, self::token(), $days );
		}
		self::cookie( self::STATE, $state, $days, true );
	}

	/* ------------------------------------------------------------ lists */

	/** Another user in the same request has other wishlists. */
	public static function forget_lists() {
		self::$lists = null;
	}

	/** The visitor's own wishlists, the first one first. n = number of products. */
	public static function lists() {
		global $wpdb;
		if ( null === self::$lists ) {
			$mine        = self::mine();
			self::$lists = array();
			foreach ( $mine ? $wpdb->get_results( 'SELECT l.*, (SELECT COUNT(*) FROM ' . self::table( 'items' ) . ' i WHERE i.list_id = l.id) n FROM ' . self::table( 'lists' ) . " l WHERE $mine ORDER BY id" ) : array() as $l ) {
				$l->id                 = (int) $l->id;
				$l->n                  = (int) $l->n;
				$l->name               = '' === $l->name ? __( 'My wishlist', 'wbw-wishlist' ) : $l->name;
				self::$lists[ $l->id ] = $l;
			}
		}
		return self::$lists;
	}

	public static function first( $create = false ) {
		$lists = self::lists();
		if ( ! $lists && $create ) {
			self::create( '' );
			$lists = self::lists();
		}
		return $lists ? reset( $lists ) : null;
	}

	public static function owned( $id ) {
		$lists = self::lists();
		return isset( $lists[ $id ] ) ? $lists[ $id ] : null;
	}

	/** A wishlist that its owner shares. */
	public static function shared( $key ) {
		global $wpdb;
		if ( ! WBWWL_Options::get( 'share' ) || ! is_string( $key ) || ! preg_match( '/^[A-Za-z0-9]{20}$/', $key ) ) {
			return null;
		}
		$l = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'lists' ) . " WHERE share_key = %s AND privacy <> 'private'", $key ) );
		if ( ! $l || ! hash_equals( $l->share_key, $key ) ) {
			return null;
		}
		$l->id   = (int) $l->id;
		$l->name = '' === $l->name ? __( 'Wishlist', 'wbw-wishlist' ) : $l->name;
		return $l;
	}

	public static function clean_name( $name ) {
		return is_string( $name ) ? trim( mb_substr( sanitize_text_field( $name ), 0, 80 ) ) : '';
	}

	/** @return int|WP_Error */
	public static function create( $name ) {
		global $wpdb;
		if ( ! self::allowed() ) {
			return new WP_Error( 'login', __( 'Please log in to use the wishlist.', 'wbw-wishlist' ) );
		}
		if ( count( self::lists() ) >= self::LISTS ) {
			return new WP_Error( 'many', __( 'You have the largest number of wishlists. Delete one first.', 'wbw-wishlist' ) );
		}
		if ( ! is_user_logged_in() && ! self::token() ) {
			self::$token = bin2hex( random_bytes( 16 ) );
		}
		$wpdb->insert(
			self::table( 'lists' ),
			array(
				'user_id' => get_current_user_id(),
				'guest'   => is_user_logged_in() ? '' : hash( 'sha256', self::token() ),
				'name'    => self::clean_name( $name ),
				'updated' => current_time( 'mysql', true ),
			)
		);
		$id = (int) $wpdb->insert_id;
		self::changed();
		return $id;
	}

	public static function rename( $list, $name ) {
		global $wpdb;
		$wpdb->update( self::table( 'lists' ), array( 'name' => self::clean_name( $name ) ), array( 'id' => $list->id ) );
		self::changed( $list->id );
	}

	public static function privacy( $list, $privacy ) {
		global $wpdb;
		$new = array( 'privacy' => $privacy );
		if ( 'private' === $privacy ) {
			$new['share_key'] = '';
		} elseif ( '' === $list->share_key ) {
			$new['share_key'] = wp_generate_password( 20, false );
		}
		$wpdb->update( self::table( 'lists' ), $new, array( 'id' => $list->id ) );
		self::changed( $list->id );
	}

	public static function delete( $list ) {
		global $wpdb;
		$wpdb->delete( self::table( 'items' ), array( 'list_id' => $list->id ) );
		$wpdb->delete( self::table( 'lists' ), array( 'id' => $list->id ) );
		self::changed();
	}

	/* ------------------------------------------------------------ products */

	/** Products of a wishlist, newest first. */
	public static function items( $list_id ) {
		global $wpdb;
		return array_map( array( __CLASS__, 'item_row' ), $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'items' ) . ' WHERE list_id = %d ORDER BY id DESC', $list_id ) ) );
	}

	public static function item( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'items' ) . ' WHERE id = %d', $id ) );
		return $row ? self::item_row( $row ) : null;
	}

	public static function item_row( $row ) {
		foreach ( array( 'id', 'list_id', 'product_id', 'variation_id', 'qty', 'stock' ) as $k ) {
			$row->$k = (int) $row->$k;
		}
		$row->price      = (float) $row->price;
		$row->ref        = (float) $row->ref;
		$a               = json_decode( $row->attributes, true );
		$row->attributes = is_array( $a ) ? $a : array();
		return $row;
	}

	/** The product or variation of a row, or null when it can no longer be seen in the store. */
	public static function product( $item ) {
		$p = wc_get_product( $item->variation_id ? $item->variation_id : $item->product_id );
		return $p && 'publish' === $p->get_status() && 'publish' === get_post_status( $item->product_id ) ? $p : null;
	}

	/** Everything the script needs to mark the buttons: product => list of [ row, list, variation ]. */
	public static function state() {
		global $wpdb;
		$lists = self::lists();
		$out   = array();
		if ( $lists ) {
			foreach ( $wpdb->get_results( 'SELECT id, list_id, product_id, variation_id FROM ' . self::table( 'items' ) . ' WHERE list_id IN (' . implode( ',', array_keys( $lists ) ) . ')' ) as $r ) {
				$out[ $r->product_id ][] = array( (int) $r->id, (int) $r->list_id, (int) $r->variation_id );
			}
		}
		return $out;
	}

	/**
	 * Keeps only the attributes that this product offers.
	 *
	 * @param array $posted attribute_x => value.
	 */
	private static function attributes( $parent, $variation, $posted ) {
		$out     = array();
		$offered = $parent->get_variation_attributes();
		foreach ( $variation->get_variation_attributes() as $name => $value ) {
			if ( '' === $value && isset( $posted[ $name ] ) && is_string( $posted[ $name ] ) ) {
				foreach ( $offered as $attribute => $options ) {
					if ( 'attribute_' . sanitize_title( $attribute ) === $name && in_array( $posted[ $name ], array_map( 'strval', (array) $options ), true ) ) {
						$value = $posted[ $name ];
					}
				}
			}
			$out[ $name ] = (string) $value;
		}
		return $out;
	}

	/** @return int|WP_Error Number of the row, also when the product was there already. */
	public static function add( $list, $product_id, $variation_id = 0, $posted = array(), $qty = 1 ) {
		global $wpdb;
		$p = wc_get_product( $product_id );
		if ( $p && $p->is_type( 'variation' ) ) {
			$variation_id = $p->get_id();
			$p            = wc_get_product( $p->get_parent_id() );
		}
		if ( ! $p || 'publish' !== $p->get_status() || ! WBWWL_Buttons::shown( $p ) ) {
			return new WP_Error( 'product', __( 'This product cannot be saved.', 'wbw-wishlist' ) );
		}
		$v = $variation_id ? wc_get_product( $variation_id ) : null;
		if ( $variation_id && ( ! $v || ! $v->is_type( 'variation' ) || $v->get_parent_id() !== $p->get_id() || 'publish' !== $v->get_status() ) ) {
			return new WP_Error( 'product', __( 'This product cannot be saved.', 'wbw-wishlist' ) );
		}
		$attributes = $v ? self::attributes( $p, $v, $posted ) : array();
		$hash       = $attributes ? md5( wp_json_encode( $attributes ) ) : '';
		$there      = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table( 'items' ) . ' WHERE list_id = %d AND product_id = %d AND variation_id = %d AND hash = %s', $list->id, $p->get_id(), $variation_id, $hash ) );
		if ( $there ) {
			return (int) $there;
		}
		if ( $list->n >= WBWWL_Options::get( 'max' ) ) {
			return new WP_Error( 'full', __( 'This wishlist is full.', 'wbw-wishlist' ) );
		}
		$thing = $v ? $v : $p;
		$price = (float) $thing->get_price();
		$wpdb->query(
			$wpdb->prepare(
				'INSERT IGNORE INTO ' . self::table( 'items' ) . ' (list_id, product_id, variation_id, hash, attributes, qty, price, ref, stock, added) VALUES (%d, %d, %d, %s, %s, %d, %f, %f, %d, %s)',
				$list->id,
				$p->get_id(),
				$variation_id,
				$hash,
				$attributes ? wp_json_encode( $attributes ) : '',
				self::clean_qty( $qty ),
				$price,
				$price,
				$thing->is_in_stock() ? 1 : 0,
				current_time( 'mysql', true )
			)
		);
		$id = (int) $wpdb->insert_id;
		if ( $id ) {
			self::count( 'add', $p->get_id() );
			do_action( 'wbwwl_added', $p->get_id(), $variation_id, $list->id );
		}
		self::changed( $list->id );
		return $id;
	}

	public static function clean_qty( $qty ) {
		return min( 9999, max( 1, absint( is_scalar( $qty ) ? $qty : 1 ) ) );
	}

	public static function remove( $item, $log = true ) {
		global $wpdb;
		$wpdb->delete( self::table( 'items' ), array( 'id' => $item->id ) );
		if ( $log ) {
			self::count( 'remove', $item->product_id );
			do_action( 'wbwwl_removed', $item->product_id, $item->variation_id, $item->list_id );
		}
		self::changed( $item->list_id );
	}

	public static function qty( $item, $qty ) {
		global $wpdb;
		$wpdb->update( self::table( 'items' ), array( 'qty' => self::clean_qty( $qty ) ), array( 'id' => $item->id ) );
		self::changed( $item->list_id );
	}

	public static function move( $item, $list ) {
		global $wpdb;
		// The same product may be there already; then only the old row goes.
		$wpdb->query( $wpdb->prepare( 'UPDATE IGNORE ' . self::table( 'items' ) . ' SET list_id = %d WHERE id = %d', $list->id, $item->id ) );
		$wpdb->delete( self::table( 'items' ), array( 'id' => $item->id, 'list_id' => $item->list_id ) );
		self::changed( $list->id );
	}

	/* ------------------------------------------------------------ statistics and cleaning */

	/** Adds one to today's total. Events: add, remove, cart, view (of a shared wishlist, product 0). */
	public static function count( $event, $product_id = 0 ) {
		global $wpdb;
		if ( WBWWL_Options::get( 'stats' ) ) {
			$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . self::table( 'stats' ) . ' (day, product_id, event, n) VALUES (%s, %d, %s, 1) ON DUPLICATE KEY UPDATE n = n + 1', current_time( 'Y-m-d' ), $product_id, $event ) );
		}
	}

	public static function delete_user( $user_id ) {
		self::delete_where( $GLOBALS['wpdb']->prepare( 'user_id = %d AND user_id > 0', $user_id ) );
	}

	private static function delete_where( $where ) {
		global $wpdb;
		$wpdb->query( 'DELETE i FROM ' . self::table( 'items' ) . ' i JOIN ' . self::table( 'lists' ) . " l ON l.id = i.list_id WHERE $where" );
		$wpdb->query( 'DELETE FROM ' . self::table( 'lists' ) . " WHERE $where" );
	}

	public static function delete_product( $post_id ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table( 'items' ) . ' WHERE product_id = %d OR variation_id = %d', $post_id, $post_id ) );
	}

	/** Guest wishlists that nobody changed for the time that the owner of the store set. */
	public static function clean_guests() {
		self::delete_where( $GLOBALS['wpdb']->prepare( 'user_id = 0 AND updated < %s', gmdate( 'Y-m-d H:i:s', time() - WBWWL_Options::get( 'guest_days' ) * DAY_IN_SECONDS ) ) );
	}
}
