<?php
/**
 * Emails to customers who asked for them: price drops, back in stock, and offers written by the store.
 *
 * Consent is kept per customer and per kind, with the time it was given. Every email can be stopped with one link.
 *
 * @package WBWWishlist
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- own tables.

class WBWWL_Mail {

	const META  = 'wbwwl_alerts'; // Kind => time of consent.
	const LAST  = 'wbwwl_mailed';
	const HOOK  = 'wbwwl_hourly';
	const NEXT  = 'wbwwl_more';
	const QUEUE = 'wbwwl_queue';
	const BATCH = 30;

	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'hourly' ) );
		add_action( self::NEXT, array( __CLASS__, 'more' ) );
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + 300, 'hourly', self::HOOK );
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
		wp_clear_scheduled_hook( self::NEXT );
	}

	/* ------------------------------------------------------------ consent */

	/** Kinds that the store offers. */
	public static function offered() {
		return array_filter(
			array(
				'price' => WBWWL_Options::get( 'm_price' ) ? __( 'When the price of a saved product drops', 'wbw-wishlist' ) : '',
				'stock' => WBWWL_Options::get( 'm_stock' ) ? __( 'When a saved product is back in stock', 'wbw-wishlist' ) : '',
				'promo' => WBWWL_Options::get( 'm_promo' ) ? __( 'Offers for products I saved', 'wbw-wishlist' ) : '',
			)
		);
	}

	public static function consent( $user_id ) {
		$c = get_user_meta( $user_id, self::META, true );
		return is_array( $c ) ? array_intersect_key( $c, array( 'price' => 1, 'stock' => 1, 'promo' => 1 ) ) : array();
	}

	public static function set( $user_id, $kind, $on ) {
		$c = self::consent( $user_id );
		if ( $on === isset( $c[ $kind ] ) ) {
			return;
		}
		if ( $on ) {
			$c[ $kind ] = time();
			self::start( $user_id, $kind );
		} else {
			unset( $c[ $kind ] );
		}
		self::save( $user_id, $c );
	}

	private static function save( $user_id, $c ) {
		if ( $c ) {
			update_user_meta( $user_id, self::META, $c );
		} else {
			delete_user_meta( $user_id, self::META );
		}
		/** For mailing services: runs whenever a customer changes what they want to receive. */
		do_action( 'wbwwl_consent', $user_id, array_keys( $c ) );
	}

	/** Only news from now on: what the customer sees at the moment of consent is not sent. */
	private static function start( $user_id, $kind ) {
		global $wpdb;
		foreach ( self::rows( $user_id ) as $item ) {
			$p = WBWWL_Store::product( $item );
			if ( $p && 'stock' === $kind ) {
				$wpdb->update( WBWWL_Store::table( 'items' ), array( 'stock' => $p->is_in_stock() ? 1 : 0 ), array( 'id' => $item->id ) );
			} elseif ( $p && 'price' === $kind && (float) $p->get_price() > 0 ) {
				$wpdb->update( WBWWL_Store::table( 'items' ), array( 'ref' => min( $item->price > 0 ? $item->price : INF, (float) $p->get_price() ) ), array( 'id' => $item->id ) );
			}
		}
	}

	private static function rows( $user_id ) {
		global $wpdb;
		return array_map( array( 'WBWWL_Store', 'item_row' ), $wpdb->get_results( $wpdb->prepare( 'SELECT i.* FROM ' . WBWWL_Store::table( 'items' ) . ' i JOIN ' . WBWWL_Store::table( 'lists' ) . ' l ON l.id = i.list_id WHERE l.user_id = %d AND l.user_id > 0', $user_id ) ) );
	}

	/* ------------------------------------------------------------ alerts */

	public static function hourly() {
		WBWWL_Store::clean_guests();
		if ( ! get_option( 'wbwwl_cursor' ) ) {
			update_option( 'wbwwl_cursor', 1, false );
		}
		self::more();
	}

	/** One batch of alerts and one of offers; comes back in a minute while something is left. */
	public static function more() {
		$left = self::alerts();
		$left = self::offers() || $left;
		if ( $left && ! wp_next_scheduled( self::NEXT ) ) {
			wp_schedule_single_event( time() + 60, self::NEXT );
		}
	}

	private static function alerts() {
		global $wpdb;
		$cursor = (int) get_option( 'wbwwl_cursor' ); // Last customer that was checked; 0 = this round is over.
		if ( ! $cursor || ! array_intersect_key( self::offered(), array( 'price' => 1, 'stock' => 1 ) ) ) {
			update_option( 'wbwwl_cursor', 0, false );
			return false;
		}
		$users = $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE meta_key = %s AND user_id > %d ORDER BY user_id LIMIT %d", self::META, 1 === $cursor ? 0 : $cursor, self::BATCH ) );
		foreach ( $users as $id ) {
			// Saved first: if one customer causes an error, the next run goes on after them.
			update_option( 'wbwwl_cursor', max( 2, (int) $id ), false );
			self::check( (int) $id );
		}
		$more = count( $users ) === self::BATCH;
		if ( ! $more ) {
			update_option( 'wbwwl_cursor', 0, false );
		}
		return $more;
	}

	/** Compares the saved products of one customer with the store and sends what is new. */
	public static function check( $user_id ) {
		global $wpdb;
		$user  = get_userdata( $user_id );
		$wants = array_intersect_key( self::consent( $user_id ), self::offered() );
		if ( ! $user || ! is_email( $user->user_email ) || ! $wants ) {
			return false;
		}
		$wait  = (int) get_user_meta( $user_id, self::LAST, true ) + WBWWL_Options::get( 'm_hours' ) * HOUR_IN_SECONDS > time();
		$table = WBWWL_Store::table( 'items' );
		$news  = array();
		$then  = array();
		foreach ( self::rows( $user_id ) as $item ) {
			$p = WBWWL_Store::product( $item );
			if ( ! $p ) {
				continue;
			}
			$in  = $p->is_in_stock();
			$now = (float) $p->get_price();
			if ( ! $in && $item->stock ) {
				$wpdb->update( $table, array( 'stock' => 0 ), array( 'id' => $item->id ) );
			}
			if ( $now >= $item->price && $item->ref !== $item->price ) { // The offer is over: the next one is news again.
				$wpdb->update( $table, array( 'ref' => $item->price ), array( 'id' => $item->id ) );
				$item->ref = $item->price;
			}
			$key = $item->product_id . '-' . $item->variation_id . '-' . $item->hash;
			if ( isset( $wants['stock'] ) && $in && ! $item->stock ) {
				$news[ $key ]['stock'] = true;
				$then[]                = array( array( 'stock' => 1 ), $item->id );
			}
			if ( isset( $wants['price'] ) && $in && $now > 0 && $item->ref > 0 && $now <= $item->ref * ( 1 - WBWWL_Options::get( 'm_percent' ) / 100 ) + 0.00001 ) {
				$news[ $key ]['price'] = max( $item->ref, isset( $news[ $key ]['price'] ) ? $news[ $key ]['price'] : 0 );
				$then[]                = array( array( 'ref' => $now ), $item->id );
			}
			if ( isset( $news[ $key ] ) ) {
				$news[ $key ] += array( 'item' => $item, 'product' => $p );
			}
		}
		if ( ! $news || $wait || ! self::send( $user, WBWWL_Options::text( 't_subject' ), self::news( $news ) ) ) {
			return false;
		}
		update_user_meta( $user_id, self::LAST, time() );
		foreach ( $then as $t ) {
			$wpdb->update( $table, $t[0], array( 'id' => $t[1] ) );
		}
		return true;
	}

	private static function news( $news ) {
		$html = '';
		foreach ( $news as $n ) {
			$lines = array();
			if ( isset( $n['price'] ) ) {
				/* translators: 1: old price, 2: new price */
				$lines[] = sprintf( esc_html__( 'Price drop: %1$s, now %2$s', 'wbw-wishlist' ), '<del>' . wc_price( wc_get_price_to_display( $n['product'], array( 'price' => $n['price'] ) ) ) . '</del>', '<strong>' . wc_price( wc_get_price_to_display( $n['product'] ) ) . '</strong>' );
			}
			if ( isset( $n['stock'] ) ) {
				$lines[] = esc_html__( 'Back in stock', 'wbw-wishlist' );
			}
			$html .= self::card( $n['product'], $n['item'], implode( '<br>', $lines ) );
		}
		return $html . '<p style="margin:24px 0"><a href="' . esc_url( WBWWL_Options::page_url() ) . '">' . esc_html__( 'Open my wishlist', 'wbw-wishlist' ) . '</a></p>';
	}

	private static function card( $product, $item, $text ) {
		$url     = $product->get_permalink( $item ? array( 'variation' => $item->attributes ) : null );
		$image   = wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' );
		$details = $item ? WBWWL_Page::details( $item ) : '';
		return '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 16px"><tr>' . ( $image ? '<td style="width:96px;padding:0 16px 0 0;vertical-align:top"><a href="' . esc_url( $url ) . '"><img src="' . esc_url( $image ) . '" width="80" alt="" style="width:80px;height:auto;border-radius:8px"></a></td>' : '' )
			. '<td style="vertical-align:top;padding:0"><a href="' . esc_url( $url ) . '" style="font-weight:bold">' . esc_html( wp_strip_all_tags( $item ? get_the_title( $item->product_id ) : $product->get_name() ) ) . '</a>' . ( $details ? '<br>' . esc_html( $details ) : '' ) . '<br>' . $text . '</td></tr></table>';
	}

	/** Sends with the look of the store's own WooCommerce emails. */
	private static function send( $user, $subject, $html ) {
		$off    = self::off_url( $user );
		$mailer = WC()->mailer();
		$html  .= '<p style="font-size:12px;margin-top:32px">' . esc_html__( 'You get this email because you asked for it on your wishlist page.', 'wbw-wishlist' ) . ' <a href="' . esc_url( $off ) . '">' . esc_html__( 'Stop these emails', 'wbw-wishlist' ) . '</a></p>';
		$email  = new WC_Email();
		$body   = $email->style_inline( $mailer->wrap_message( $subject, $html ) );
		$head   = "Content-Type: text/html\r\nList-Unsubscribe: <" . $off . ">\r\nList-Unsubscribe-Post: List-Unsubscribe=One-Click\r\n";
		return (bool) $mailer->send( $user->user_email, wp_specialchars_decode( $subject, ENT_QUOTES ), $body, $head, '' );
	}

	/* ------------------------------------------------------------ offers written by the store */

	/** Customers who saved this product and agreed to offers. */
	public static function audience( $product_id ) {
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT l.user_id FROM ' . WBWWL_Store::table( 'items' ) . ' i JOIN ' . WBWWL_Store::table( 'lists' ) . " l ON l.id = i.list_id JOIN $wpdb->usermeta m ON m.user_id = l.user_id AND m.meta_key = %s WHERE i.product_id = %d AND l.user_id > 0", self::META, $product_id ) );
		return array_values(
			array_filter(
				array_map( 'intval', $ids ),
				static function ( $id ) {
					return isset( self::consent( $id )['promo'] );
				}
			)
		);
	}

	public static function queue( $offer ) {
		$all          = get_option( self::QUEUE, array() );
		$all          = is_array( $all ) ? $all : array();
		$offer['ids'] = self::audience( $offer['product'] );
		if ( $offer['ids'] ) {
			$all[] = $offer;
			update_option( self::QUEUE, $all, false );
			wp_schedule_single_event( time(), self::NEXT );
		}
		return count( $offer['ids'] );
	}

	private static function offers() {
		$all = get_option( self::QUEUE, array() );
		if ( ! $all || ! is_array( $all ) ) {
			return false;
		}
		$offer = $all[0];
		$ids   = array_splice( $offer['ids'], 0, self::BATCH );
		if ( $offer['ids'] ) {
			$all[0] = $offer;
		} else {
			array_shift( $all );
		}
		update_option( self::QUEUE, $all, false ); // Before sending, so nobody gets the same offer twice.
		$product = wc_get_product( $offer['product'] );
		foreach ( $product && 'publish' === $product->get_status() && WBWWL_Options::get( 'm_promo' ) ? $ids : array() as $id ) {
			$user = get_userdata( $id );
			if ( $user && is_email( $user->user_email ) && isset( self::consent( $id )['promo'] ) ) {
				self::send( $user, self::fill( $offer['subject'], $user, $product ), self::offer_html( $offer, $user, $product ) );
			}
		}
		return (bool) $all;
	}

	private static function fill( $text, $user, $product ) {
		return strtr( $text, array( '{name}' => $user->first_name ? $user->first_name : $user->display_name, '{product}' => wp_strip_all_tags( $product->get_name() ) ) );
	}

	public static function offer_html( $offer, $user, $product ) {
		$html = wpautop( esc_html( self::fill( $offer['message'], $user, $product ) ) );
		if ( '' !== $offer['coupon'] ) {
			/* translators: %s: coupon code */
			$html .= '<p>' . sprintf( esc_html__( 'Your coupon code: %s', 'wbw-wishlist' ), '<strong>' . esc_html( $offer['coupon'] ) . '</strong>' ) . '</p>';
		}
		return $html . self::card( $product, null, $product->get_price_html() );
	}

	/* ------------------------------------------------------------ stop link */

	private static function sign( $user ) {
		return substr( hash_hmac( 'sha256', 'wbwwl-off|' . $user->ID . '|' . $user->user_email, wp_salt( 'auth' ) ), 0, 40 );
	}

	public static function off_url( $user ) {
		return add_query_arg( 'wbwwl_off', $user->ID . '-' . self::sign( $user ), home_url( '/' ) );
	}

	public static function unsubscribe_init() {
		if ( isset( $_GET['wbwwl_off'] ) && is_string( $_GET['wbwwl_off'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the link is signed.
			add_action( 'template_redirect', array( __CLASS__, 'unsubscribe' ), 1 );
		}
	}

	/** Opening the link only asks: mail scanners open links too. The button, or the mail program itself, sends a POST. */
	public static function unsubscribe() {
		$parts = explode( '-', sanitize_text_field( wp_unslash( $_GET['wbwwl_off'] ) ) ); // phpcs:ignore WordPress.Security
		$user  = 2 === count( $parts ) ? get_userdata( absint( $parts[0] ) ) : false;
		$args  = array( 'response' => 200, 'link_url' => home_url( '/' ), 'link_text' => get_bloginfo( 'name' ) );
		nocache_headers();
		if ( ! $user || ! hash_equals( self::sign( $user ), $parts[1] ) ) {
			wp_die( esc_html__( 'This link is not valid any more. You can stop the emails on your wishlist page.', 'wbw-wishlist' ), esc_html__( 'Wishlist emails', 'wbw-wishlist' ), array( 'response' => 400 ) + $args ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			self::save( $user->ID, array() );
			wp_die( esc_html__( 'Done. You will not get any more wishlist emails.', 'wbw-wishlist' ), esc_html__( 'Wishlist emails', 'wbw-wishlist' ), $args ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		wp_die( '<h1>' . esc_html__( 'Stop wishlist emails?', 'wbw-wishlist' ) . '</h1><p>' . esc_html__( 'Your wishlist stays as it is.', 'wbw-wishlist' ) . '</p><form method="post"><button class="button button-large">' . esc_html__( 'Stop all wishlist emails', 'wbw-wishlist' ) . '</button></form>', esc_html__( 'Wishlist emails', 'wbw-wishlist' ), $args ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
