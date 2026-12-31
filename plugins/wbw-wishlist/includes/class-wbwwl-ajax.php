<?php
/**
 * One address for every action of the script: /?wc-ajax=wbwwl with "do".
 *
 * @package WBWWishlist
 */

defined( 'ABSPATH' ) || exit;

class WBWWL_Ajax {

	public static function init() {
		add_action( 'wc_ajax_wbwwl', array( __CLASS__, 'handle' ) );
	}

	/** Plain text of a posted field; the callers check what it means. */
	private static function post( $key ) {
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in handle().
	}

	private static function fail( $message = '', $more = array() ) {
		wp_send_json( array( 'ok' => false, 'msg' => $message ? $message : __( 'That did not work. Please try again.', 'wbw-wishlist' ) ) + $more );
	}

	private static function state() {
		$lists = array();
		foreach ( WBWWL_Store::lists() as $l ) {
			$lists[] = array( 'id' => $l->id, 'name' => $l->name, 'n' => $l->n );
		}
		return array(
			'nonce' => wp_create_nonce( 'wbwwl' ),
			'user'  => is_user_logged_in(),
			'lists' => $lists,
			'items' => (object) WBWWL_Store::state(),
		);
	}

	/** @param string $message Shown to the shopper. */
	private static function done( $message = '', $more = array() ) {
		$out = array( 'ok' => true, 'msg' => $message, 'state' => self::state() ) + $more;
		if ( self::post( 'page' ) ) {
			$shared = self::post( 'key' ) ? WBWWL_Store::shared( self::post( 'key' ) ) : null;
			if ( $shared ) {
				$out['html'] = WBWWL_Page::shared( $shared );
			} elseif ( ! self::post( 'key' ) ) {
				$out['html'] = WBWWL_Page::own( isset( $more['open'] ) ? $more['open'] : absint( self::post( 'open' ) ) );
			}
		}
		wp_send_json( $out );
	}

	/** Own wishlist by its number, or an error for the shopper. */
	private static function mine( $id ) {
		$list = WBWWL_Store::owned( absint( $id ) );
		if ( ! $list ) {
			self::fail( __( 'This wishlist is not there any more.', 'wbw-wishlist' ) );
		}
		return $list;
	}

	private static function my_item() {
		$item = WBWWL_Store::item( absint( self::post( 'item' ) ) );
		if ( ! $item || ! WBWWL_Store::owned( $item->list_id ) ) {
			self::fail( __( 'This product is not in your wishlist any more.', 'wbw-wishlist' ) );
		}
		return $item;
	}

	private static function several() {
		if ( ! is_user_logged_in() || ! WBWWL_Options::get( 'multi' ) ) {
			self::fail();
		}
	}

	public static function handle() {
		nocache_headers();
		$do = self::post( 'do' );
		if ( 'state' === $do ) {
			self::done();
		}
		if ( ! wp_verify_nonce( self::post( 'nonce' ), 'wbwwl' ) ) {
			// The page came from a cache, or the shopper logged in or out: the script tries again with the new one.
			self::fail( '', array( 'retry' => true, 'state' => self::state() ) );
		}
		if ( ! WBWWL_Store::allowed() && ! in_array( $do, array( 'cart', 'cart_all' ), true ) ) {
			self::fail( __( 'Please log in to use the wishlist.', 'wbw-wishlist' ), array( 'login' => wc_get_page_permalink( 'myaccount' ) ) );
		}
		switch ( $do ) {
			case 'open':
				self::done();
				break;
			case 'add':
				self::add();
				break;
			case 'remove':
				WBWWL_Store::remove( self::my_item() );
				self::done( __( 'Removed from your wishlist.', 'wbw-wishlist' ) );
				break;
			case 'qty':
				$item = self::my_item();
				WBWWL_Store::qty( $item, self::post( 'value' ) );
				self::done();
				break;
			case 'move':
				self::several();
				$item = self::my_item();
				$list = self::mine( self::post( 'value' ) );
				if ( $list->id !== $item->list_id ) {
					WBWWL_Store::move( $item, $list );
				}
				/* translators: %s: name of a wishlist */
				self::done( sprintf( __( 'Moved to %s.', 'wbw-wishlist' ), $list->name ) );
				break;
			case 'new':
			case 'rename':
				self::several();
				$name = WBWWL_Store::clean_name( self::post( 'value' ) );
				if ( '' === $name ) {
					self::fail( __( 'Please enter a name.', 'wbw-wishlist' ) );
				}
				if ( 'rename' === $do ) {
					WBWWL_Store::rename( self::mine( self::post( 'list' ) ), $name );
					self::done( __( 'Saved.', 'wbw-wishlist' ) );
				}
				if ( ! WBWWL_Store::lists() ) {
					WBWWL_Store::first( true );
				}
				$id = WBWWL_Store::create( $name );
				if ( is_wp_error( $id ) ) {
					self::fail( $id->get_error_message() );
				}
				self::done( __( 'Your new wishlist is ready.', 'wbw-wishlist' ), array( 'open' => $id ) );
				break;
			case 'delete':
				self::several();
				$list = self::mine( self::post( 'list' ) );
				if ( count( WBWWL_Store::lists() ) < 2 ) {
					self::fail();
				}
				WBWWL_Store::delete( $list );
				self::done( __( 'The wishlist was deleted.', 'wbw-wishlist' ) );
				break;
			case 'privacy':
				$to = self::post( 'value' );
				if ( 'private' !== $to && ( ! WBWWL_Options::get( 'share' ) || ! in_array( $to, WBWWL_Options::get( 'public' ) ? array( 'shared', 'public' ) : array( 'shared' ), true ) ) ) {
					self::fail();
				}
				WBWWL_Store::privacy( self::mine( self::post( 'list' ) ), $to );
				self::done( 'private' === $to ? __( 'Only you can see this wishlist now. The old link no longer works.', 'wbw-wishlist' ) : __( 'Anyone with the link can see this wishlist now.', 'wbw-wishlist' ) );
				break;
			case 'alert':
				if ( ! is_user_logged_in() || ! isset( WBWWL_Mail::offered()[ self::post( 'value' ) ] ) ) {
					self::fail();
				}
				WBWWL_Mail::set( get_current_user_id(), self::post( 'value' ), (bool) self::post( 'on' ) );
				self::done( self::post( 'on' ) ? __( 'We will email you.', 'wbw-wishlist' ) : __( 'We will not email you about this any more.', 'wbw-wishlist' ) );
				break;
			case 'cart':
			case 'cart_all':
				self::cart( $do );
				break;
		}
		self::fail();
	}

	private static function add() {
		$list = self::post( 'list' ) ? self::mine( self::post( 'list' ) ) : WBWWL_Store::first( true );
		// phpcs:ignore WordPress.Security -- nonce checked in handle(); each value must be one that the product offers, see WBWWL_Store::attributes().
		$attributes = isset( $_POST['attributes'] ) && is_array( $_POST['attributes'] ) ? array_filter( wp_unslash( $_POST['attributes'] ), 'is_string' ) : array();
		$id         = $list ? WBWWL_Store::add( $list, absint( self::post( 'product' ) ), absint( self::post( 'variation' ) ), $attributes, self::post( 'qty' ) ) : new WP_Error( 'x', '' );
		if ( is_wp_error( $id ) ) {
			self::fail( $id->get_error_message() );
		}
		/* translators: %s: name of a wishlist */
		self::done( count( WBWWL_Store::lists() ) > 1 ? sprintf( __( 'Saved to %s.', 'wbw-wishlist' ), $list->name ) : __( 'Saved to your wishlist.', 'wbw-wishlist' ) );
	}

	/** Puts products of an own or shared wishlist into the visitor's cart, with WooCommerce's own checks. */
	private static function cart( $do ) {
		if ( ! WBWWL_Options::get( 'cart' ) ) {
			self::fail();
		}
		$shared = self::post( 'key' ) ? WBWWL_Store::shared( self::post( 'key' ) ) : null;
		if ( 'cart' === $do ) {
			$item    = WBWWL_Store::item( absint( self::post( 'item' ) ) );
			$list_id = $item ? $item->list_id : 0;
			$items   = array( $item );
		} else {
			$list_id = absint( self::post( 'list' ) );
			$items   = array();
		}
		$own = $list_id && WBWWL_Store::owned( $list_id );
		if ( ! $list_id || ( ! $own && ( ! $shared || $shared->id !== $list_id ) ) ) {
			self::fail( __( 'This wishlist is not there any more.', 'wbw-wishlist' ) );
		}
		if ( 'cart_all' === $do ) {
			$items = WBWWL_Store::items( $list_id );
		}
		$added = 0;
		$left  = 0;
		$why   = '';
		foreach ( $items as $item ) {
			$p = WBWWL_Store::product( $item );
			if ( ! $p || ! WBWWL_Page::addable( $p, $item ) ) {
				++$left;
				continue;
			}
			$qty = $p->is_sold_individually() || ! WBWWL_Options::get( 'qty' ) ? 1 : $item->qty;
			if ( ! apply_filters( 'woocommerce_add_to_cart_validation', true, $item->product_id, $qty, $item->variation_id, $item->attributes ) || false === WC()->cart->add_to_cart( $item->product_id, $qty, $item->variation_id, $item->attributes ) ) {
				$notes = wc_get_notices( 'error' );
				$why   = $notes ? trim( html_entity_decode( wp_strip_all_tags( preg_replace( '#<a\b.*?</a>#s', '', $notes[0]['notice'] ) ), ENT_QUOTES, 'UTF-8' ) ) : '';
				wc_clear_notices();
				++$left;
				continue;
			}
			++$added;
			do_action( 'woocommerce_ajax_added_to_cart', $item->product_id );
			WBWWL_Store::count( 'cart', $item->product_id );
			if ( $own && WBWWL_Options::get( 'cart_remove' ) ) {
				WBWWL_Store::remove( $item, false );
			}
		}
		if ( ! $added ) {
			self::fail( $why );
		}
		/* translators: %d: number of products */
		$text = 'cart' === $do ? __( 'Added to your cart.', 'wbw-wishlist' ) : sprintf( _n( '%d product added to your cart.', '%d products added to your cart.', $added, 'wbw-wishlist' ), $added );
		if ( $left ) {
			/* translators: %d: number of products */
			$text .= ' ' . sprintf( _n( '%d could not be added.', '%d could not be added.', $left, 'wbw-wishlist' ), $left );
		}
		ob_start();
		woocommerce_mini_cart();
		$mini = ob_get_clean();
		self::done(
			$text,
			array(
				'cart'      => true,
				'fragments' => apply_filters( 'woocommerce_add_to_cart_fragments', array( 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>' ) ),
				'cart_hash' => WC()->cart->get_cart_hash(),
			)
		);
	}
}
