<?php
/**
 * The products a shopper has chosen.
 *
 * They are product numbers in a cookie, "time.12_18-34": product 12, and variation 34 of product 18.
 * Nothing about the shopper is in it, and pages from a cache stay right because the script marks the buttons.
 * Customers with an account have the same in their account, so it is there on their other devices too.
 *
 * @package WBWProductCompare
 */

defined( 'ABSPATH' ) || exit;

class WBWPC_List {

	const COOKIE = 'wbwpc';
	const SAVED  = 20;

	private static $products = array();

	public static function init() {
		add_action( 'init', array( 'WBWPC_Options', 'make_page' ), 20 );
		add_action( 'wp_login', array( __CLASS__, 'login' ), 10, 2 );
		add_action( 'wp_logout', array( __CLASS__, 'logout' ) );
		add_action( 'template_redirect', array( __CLASS__, 'sync' ), 1 );
		add_action( 'wc_ajax_wbwpc', array( __CLASS__, 'ajax' ) );
	}

	/* ------------------------------------------------------------ products */

	/** "12", "12-34" => array( product or variation, parent product ), or null when a visitor may not see it. */
	public static function product( $key ) {
		if ( ! array_key_exists( $key, self::$products ) ) {
			$ids    = array_map( 'absint', explode( '-', $key ) );
			$parent = wc_get_product( $ids[0] );
			$p      = isset( $ids[1] ) ? wc_get_product( $ids[1] ) : $parent;
			$ok     = $parent && ! $parent->is_type( 'variation' ) && 'publish' === $parent->get_status() && ! post_password_required( $ids[0] )
				&& $p && 'publish' === $p->get_status() && ( ! isset( $ids[1] ) || ( $p->is_type( 'variation' ) && $p->get_parent_id() === $ids[0] ) );

			self::$products[ $key ] = $ok ? array( $p, $parent ) : null;
		}
		return self::$products[ $key ];
	}

	/** @return string[] Keys of products that can be seen, each once. */
	public static function parse( $text, $max = 0 ) {
		$out = array();
		$max = $max ? $max : WBWPC_Options::max();
		foreach ( array_slice( preg_split( '/[^0-9-]+/', is_string( $text ) ? $text : '', -1, PREG_SPLIT_NO_EMPTY ), 0, 60 ) as $key ) {
			if ( count( $out ) < $max && preg_match( '/^[1-9][0-9]{0,18}(-[1-9][0-9]{0,18})?$/', $key ) && ! in_array( $key, $out, true ) && self::product( $key ) ) {
				$out[] = $key;
			}
		}
		return $out;
	}

	/** @return array time, text. */
	private static function cookie() {
		$c = isset( $_COOKIE[ self::COOKIE ] ) && is_string( $_COOKIE[ self::COOKIE ] ) ? $_COOKIE[ self::COOKIE ] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- checked in the next line.
		return preg_match( '/^([0-9]{1,12})\.([0-9_-]{0,1500})$/', $c, $m ) ? array( min( time(), (int) $m[1] ), $m[2] ) : array( 0, '' );
	}

	/** The visitor's own comparison. */
	public static function mine() {
		return self::parse( self::cookie()[1] );
	}

	/* ------------------------------------------------------------ account */

	private static function send( $time, $text ) {
		if ( headers_sent() ) {
			return;
		}
		$old = array( self::COOKIE => $time . '.' . $text );
		setcookie(
			self::COOKIE,
			$time . '.' . $text,
			array(
				'expires'  => $time ? time() + WBWPC_Options::get( 'days' ) * DAY_IN_SECONDS : time() - YEAR_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => (string) COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => false, // The script marks the buttons with it.
				'samesite' => 'Lax',
			)
		);
		$_COOKIE = $old + $_COOKIE;
	}

	private static function stored( $user_id ) {
		$s = get_user_meta( $user_id, 'wbwpc_list', true );
		return is_array( $s ) && isset( $s[0], $s[1] ) ? array( (int) $s[0], (string) $s[1] ) : array( 0, '' );
	}

	/** Browser and account: the newer one goes to the other. */
	public static function sync() {
		if ( ! is_user_logged_in() ) {
			return;
		}
		$c = self::cookie();
		$s = self::stored( get_current_user_id() );
		if ( $c[1] === $s[1] ) {
			return;
		}
		if ( $c[0] >= $s[0] ) {
			update_user_meta( get_current_user_id(), 'wbwpc_list', $c );
		} else {
			self::send( $s[0], $s[1] );
		}
	}

	/** What was chosen before logging in joins what is in the account; the new ones go first when there is not room for all. */
	public static function login( $name, $user ) {
		$c = self::cookie();
		$s = self::stored( $user->ID );
		if ( $c[1] && $s[1] !== $c[1] ) {
			$all = implode( '_', self::parse( $c[1] . '_' . $s[1] ) );
			update_user_meta( $user->ID, 'wbwpc_list', array( time(), $all ) );
			self::send( time(), $all );
		} elseif ( $s[1] ) {
			self::send( $s[0], $s[1] );
		}
	}

	/** The next person at this computer starts with an empty comparison; the account keeps it. */
	public static function logout() {
		self::send( 0, '' );
	}

	private static function lists( $key ) {
		$l = get_user_meta( get_current_user_id(), $key, true );
		return is_array( $l ) ? array_values( array_filter( $l, 'is_array' ) ) : array();
	}

	/** Saved comparisons: id, name, ids, time. */
	public static function saved() {
		return is_user_logged_in() && WBWPC_Options::get( 'save' ) ? self::lists( 'wbwpc_saved' ) : array();
	}

	/** Latest comparisons: ids, time. */
	public static function history() {
		return is_user_logged_in() && WBWPC_Options::get( 'history' ) ? self::lists( 'wbwpc_history' ) : array();
	}

	/** Called when a customer looks at their own comparison. Every step of building one is kept as one entry. */
	public static function remember( $keys ) {
		if ( count( $keys ) < 2 || ! is_user_logged_in() || ! WBWPC_Options::get( 'history' ) ) {
			return;
		}
		$ids  = implode( '_', $keys );
		$list = self::history();
		if ( $list && $list[0]['ids'] === $ids ) {
			return;
		}
		$list = array_filter(
			$list,
			static function ( $h ) use ( $keys, $ids ) {
				$old = explode( '_', $h['ids'] );
				return $h['ids'] !== $ids && ( time() - $h['t'] > HOUR_IN_SECONDS || array_diff( $old, $keys ) );
			}
		);
		array_unshift( $list, array( 'ids' => $ids, 't' => time() ) );
		update_user_meta( get_current_user_id(), 'wbwpc_history', array_slice( $list, 0, 10 ) );
	}

	/* ------------------------------------------------------------ rules */

	/** Main categories of a product. */
	private static function families( $product_id ) {
		$out = array();
		foreach ( wc_get_product_term_ids( $product_id, 'product_cat' ) as $id ) {
			$up    = get_ancestors( $id, 'product_cat', 'taxonomy' );
			$out[] = $up ? end( $up ) : $id;
		}
		return $out;
	}

	/** @return true|WP_Error */
	private static function fits( $keys, $parent ) {
		if ( WBWPC_Options::get( 'same' ) && $keys ) {
			$first = self::product( $keys[0] );
			if ( ! array_intersect( self::families( $first[1]->get_id() ), self::families( $parent->get_id() ) ) ) {
				$terms = get_the_terms( $first[1]->get_id(), 'product_cat' );
				$terms = is_array( $terms ) && $terms ? get_term( self::families( $first[1]->get_id() )[0], 'product_cat' )->name : $first[1]->get_name();
				/* translators: %s: category */
				return new WP_Error( 'other', sprintf( __( 'You are comparing products from “%s”. Start a new comparison for this one?', 'wbw-product-compare' ), wp_strip_all_tags( $terms ) ) );
			}
		}
		if ( count( $keys ) >= WBWPC_Options::max() && 'swap' !== WBWPC_Options::get( 'full' ) ) {
			/* translators: %d: number of products */
			return new WP_Error( 'full', sprintf( __( 'You can compare %d products. Remove one first.', 'wbw-product-compare' ), WBWPC_Options::max() ) );
		}
		return true;
	}

	/* ------------------------------------------------------------ script */

	private static function post( $key ) {
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the comparison itself is in the browser; what is kept in an account needs a nonce, see ajax().
	}

	public static function name( $key ) {
		$pair = self::product( $key );
		return $pair ? html_entity_decode( wp_strip_all_tags( $pair[0]->get_name() ), ENT_QUOTES, 'UTF-8' ) : '';
	}

	/** For the bar: key, name, picture, address. */
	private static function items( $keys ) {
		$out = array();
		foreach ( $keys as $key ) {
			$pair  = self::product( $key );
			$img   = $pair[0]->get_image_id() ? wp_get_attachment_image_url( $pair[0]->get_image_id(), 'thumbnail' ) : '';
			$out[] = array( 'k' => $key, 'n' => self::name( $key ), 'i' => $img ? $img : wc_placeholder_img_src( 'thumbnail' ), 'u' => $pair[0]->get_permalink() );
		}
		return $out;
	}

	/** /?wc-ajax=wbwpc: add checks a new product, table gives the comparison, save and forget change the account. */
	public static function ajax() {
		nocache_headers();
		$do   = self::post( 'do' );
		$keys = self::parse( self::post( 'ids' ) );
		$out  = array( 'ok' => true, 'msg' => '' );
		$mine = is_user_logged_in() && wp_verify_nonce( self::post( 'nonce' ), 'wbwpc' );
		if ( ! WBWPC_Options::get( 'enabled' ) ) {
			wp_send_json( array( 'ok' => false, 'msg' => __( 'That did not work. Please try again.', 'wbw-product-compare' ) ) );
		}
		if ( 'add' === $do ) {
			$new  = self::parse( self::post( 'item' ), 1 );
			$pair = $new ? self::product( $new[0] ) : null;
			if ( ! $pair || ! WBWPC_Buttons::shown( $pair[1] ) ) {
				$out = array( 'ok' => false, 'msg' => __( 'This product cannot be compared.', 'wbw-product-compare' ) );
			} elseif ( ! in_array( $new[0], $keys, true ) ) {
				if ( self::post( 'fresh' ) ) {
					$keys = array();
				}
				$fits = self::fits( $keys, $pair[1] );
				if ( is_wp_error( $fits ) ) {
					$out = array( 'ok' => false, 'msg' => $fits->get_error_message(), 'why' => $fits->get_error_code() );
				} else {
					$keys   = array_slice( $keys, max( 0, count( $keys ) + 1 - WBWPC_Options::max() ) );
					$keys[] = $new[0];
					/* translators: %s: product */
					$out['msg'] = sprintf( __( '%s was added to your comparison.', 'wbw-product-compare' ), self::name( $new[0] ) );
					do_action( 'wbwpc_added', $pair[1]->get_id(), $keys );
				}
			}
		} elseif ( in_array( $do, array( 'save', 'forget' ), true ) ) {
			if ( ! $mine || ! WBWPC_Options::get( 'save' ) ) {
				wp_send_json( array( 'ok' => false, 'msg' => __( 'Please reload the page and try again.', 'wbw-product-compare' ) ) );
			}
			$out['msg'] = 'save' === $do ? self::save( $keys, self::post( 'name' ) ) : self::forget( self::post( 'id' ) );
			if ( is_wp_error( $out['msg'] ) ) {
				$out = array( 'ok' => false, 'msg' => $out['msg']->get_error_message() );
			}
			$out['mine'] = WBWPC_Page::saved();
		}
		if ( self::post( 'table' ) ) {
			if ( $mine ) {
				self::remember( $keys );
			}
			$out['html'] = WBWPC_Page::inside( $keys, 'own', self::post( 'layout' ) );
			if ( self::post( 'page' ) ) {
				$out['mine'] = WBWPC_Page::saved();
			}
		}
		wp_send_json( $out + array( 'ids' => implode( '_', $keys ), 'items' => self::items( $keys ) ) );
	}

	/** @return string|WP_Error */
	private static function save( $keys, $name ) {
		$name = trim( mb_substr( $name, 0, 80 ) );
		$list = self::saved();
		if ( ! $keys || '' === $name ) {
			return new WP_Error( 'name', __( 'Please enter a name.', 'wbw-product-compare' ) );
		}
		$list = array_values(
			array_filter(
				$list,
				static function ( $s ) use ( $name ) {
					return $s['name'] !== $name; // The same name: the new one takes its place.
				}
			)
		);
		if ( count( $list ) >= self::SAVED ) {
			return new WP_Error( 'many', __( 'You have the largest number of saved comparisons. Delete one first.', 'wbw-product-compare' ) );
		}
		array_unshift( $list, array( 'id' => strtolower( wp_generate_password( 10, false ) ), 'name' => $name, 'ids' => implode( '_', $keys ), 't' => time() ) );
		update_user_meta( get_current_user_id(), 'wbwpc_saved', wp_slash( $list ) );
		return __( 'Your comparison is saved.', 'wbw-product-compare' );
	}

	private static function forget( $id ) {
		if ( 'history' === $id ) {
			delete_user_meta( get_current_user_id(), 'wbwpc_history' );
			return __( 'Your latest comparisons were cleared.', 'wbw-product-compare' );
		}
		$list = array_values( array_filter( self::saved(), static function ( $s ) use ( $id ) {
			return $s['id'] !== $id;
		} ) );
		update_user_meta( get_current_user_id(), 'wbwpc_saved', wp_slash( $list ) );
		return __( 'The saved comparison was deleted.', 'wbw-product-compare' );
	}
}
