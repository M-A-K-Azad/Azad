<?php
/**
 * The contents of the side cart and everything a shopper changes in it.
 * All changes go through WooCommerce's cart, with the checks of its cart page.
 *
 * @package WBWSideCart
 */

defined( 'ABSPATH' ) || exit;

class WBWFLC_Cart {

	private static $added = array();
	private static $quiet = false;

	public static function init() {
		add_action( 'wc_ajax_wbwflc', array( __CLASS__, 'answer' ) );
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'note_added' ), 10, 4 );
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'fragment' ), 99 );
	}

	public static function note_added( $key ) {
		self::$added[] = $key;
	}

	public static function added() {
		return self::$added;
	}

	/** Shop, category and other buttons already ask WooCommerce for an answer: the side cart travels with it, which saves a request. */
	public static function fragment( $all ) {
		if ( ! self::$quiet && is_array( $all ) && self::$added && wp_doing_ajax() ) {
			$all['wbwflc-state'] = wp_json_encode( self::state() );
		}
		return $all;
	}

	/* ------------------------------------------------------------ contents */

	private static function clean( $html ) {
		return trim( html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' ) );
	}

	/** Number on the button. */
	public static function count() {
		$n = 'products' === WBWFLC_Options::get( 'counts' ) ? count( WC()->cart->get_cart() ) : WC()->cart->get_cart_contents_count();
		return (float) apply_filters( 'wbwflc_count', $n );
	}

	private static function saving( $product, $qty ) {
		$old = (float) $product->get_regular_price();
		$now = (float) $product->get_price();
		if ( $old <= $now || $now < 0 ) {
			return 0;
		}
		$show = WC()->cart->display_prices_including_tax() ? 'wc_get_price_including_tax' : 'wc_get_price_excluding_tax';
		return max( 0, (float) $show( $product, array( 'price' => $old, 'qty' => $qty ) ) - (float) $show( $product, array( 'price' => $now, 'qty' => $qty ) ) );
	}

	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the filters of WooCommerce's cart page, so other plugins can change the rows as they do there.
	private static function row( $key, $item ) {
		$cart    = WC()->cart;
		$product = apply_filters( 'woocommerce_cart_item_product', $item['data'], $item, $key );
		if ( ! $product || ! $product->exists() || $item['quantity'] <= 0 || ! apply_filters( 'woocommerce_cart_item_visible', true, $item, $key ) ) {
			return null;
		}
		$qty  = $item['quantity'];
		$url  = WBWFLC_Options::get( 's_link' ) ? apply_filters( 'woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink( $item ) : '', $item, $key ) : '';
		$args = apply_filters(
			'woocommerce_quantity_input_args',
			array(
				'input_name'  => "cart[{$key}][qty]",
				'input_value' => $qty,
				'min_value'   => max( 0, (float) $product->get_min_purchase_quantity() ),
				'max_value'   => $product->is_sold_individually() ? 1 : $product->get_max_purchase_quantity(),
				'step'        => apply_filters( 'woocommerce_quantity_input_step', 1, $product ),
			),
			$product
		);
		// Bundles and gifts replace WooCommerce's field: then the quantity is only shown.
		$probe  = '<input class="qty" value="' . esc_attr( $qty ) . '">';
		$filter = (string) apply_filters( 'woocommerce_cart_item_quantity', $probe, $key, $item );
		$max    = isset( $args['max_value'] ) && '' !== $args['max_value'] && $args['max_value'] > 0 ? (float) $args['max_value'] : 0;
		$left   = $product->managing_stock() && ! $product->backorders_allowed() ? (float) $product->get_stock_quantity() : null;
		$cut    = self::saving( $product, $qty );
		$short  = $product->managing_stock() && ! $product->backorders_allowed() && $qty > $left && ! WC()->session->get( 'order_awaiting_payment' );
		return array(
			'key'    => $key,
			'class'  => apply_filters( 'woocommerce_cart_item_class', 'cart_item', $item, $key ),
			'name'   => apply_filters( 'woocommerce_cart_item_name', $url ? sprintf( '<a href="%s">%s</a>', esc_url( $url ), esc_html( $product->get_name() ) ) : esc_html( $product->get_name() ), $item, $key ),
			'plain'  => self::clean( $product->get_name() ),
			'url'    => $url,
			'img'    => WBWFLC_Options::get( 's_pic' ) ? apply_filters( 'woocommerce_cart_item_thumbnail', $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ), $item, $key ) : '',
			'meta'   => WBWFLC_Options::get( 's_meta' ) ? wc_get_formatted_cart_item_data( $item ) : '',
			'price'  => apply_filters( 'woocommerce_cart_item_price', $cart->get_product_price( $product ), $item, $key ),
			'total'  => apply_filters( 'woocommerce_cart_item_subtotal', $cart->get_product_subtotal( $product, $qty ), $item, $key ),
			'save'   => $cut > 0 ? wc_price( $cut ) : '',
			'cut'    => $cut,
			'low'    => $short ? '' : ( null !== $left && 'no_amount' !== get_option( 'woocommerce_stock_format' ) && $left <= wc_get_low_stock_amount( $product ) && $left > 0 ? wc_format_stock_quantity_for_display( $left, $product ) : '' ),
			'bad'    => ! $product->is_in_stock() || ( $short && $left <= 0 )
				? __( 'Sold out. Please remove it.', 'wbw-side-cart' )
				/* translators: %s: number of pieces. */
				: ( $short ? sprintf( __( 'Only %s left. Please choose fewer.', 'wbw-side-cart' ), wc_format_stock_quantity_for_display( $left, $product ) ) : '' ),
			'qty'    => $qty,
			'fixed'  => $product->is_sold_individually() || false === strpos( $filter, '<input' ),
			'shown'  => false === strpos( $filter, '<input' ) ? self::clean( $filter ) : wc_stock_amount( $qty ),
			'min'    => max( 1, (float) $args['min_value'] ),
			'max'    => $max,
			'step'   => isset( $args['step'] ) && is_numeric( $args['step'] ) && $args['step'] > 0 ? (float) $args['step'] : 1,
			'remove' => '' !== (string) apply_filters( 'woocommerce_cart_item_remove_link', '<a class="remove"></a>', $key ),
		);
	}
	// phpcs:enable

	private static function sums( $rows ) {
		$cart = WC()->cart;
		$full = 'full' === WBWFLC_Options::get( 'sums' );
		$out  = array( array( 'label' => __( 'Subtotal', 'wbw-side-cart' ), 'value' => $cart->get_cart_subtotal(), 'class' => $full || $cart->get_applied_coupons() ? '' : 'is-main' ) );
		foreach ( $cart->get_coupons() as $code => $coupon ) {
			$amount = $cart->get_coupon_discount_amount( $code, ! $cart->display_prices_including_tax() );
			$out[]  = array(
				'label'  => self::clean( wc_cart_totals_coupon_label( $coupon, false ) ),
				'value'  => $amount > 0 || ! $coupon->get_free_shipping() ? '−' . wc_price( $amount ) : esc_html__( 'Free shipping', 'wbw-side-cart' ),
				'class'  => 'is-cut',
				'coupon' => (string) $code,
			);
		}
		if ( $full ) {
			if ( $cart->needs_shipping() ) {
				$rates = false;
				if ( $cart->show_shipping() ) {
					foreach ( WC()->shipping()->get_packages() as $package ) {
						$rates = $rates || ! empty( $package['rates'] );
					}
				}
				$out[] = array( 'label' => __( 'Shipping', 'wbw-side-cart' ), 'value' => $rates ? $cart->get_cart_shipping_total() : esc_html__( 'Calculated at checkout', 'wbw-side-cart' ), 'class' => '' );
			}
			foreach ( $cart->get_fees() as $fee ) {
				$out[] = array( 'label' => $fee->name, 'value' => wc_price( $cart->display_prices_including_tax() ? $fee->total + $fee->tax : $fee->total ), 'class' => '' );
			}
			if ( wc_tax_enabled() && ! $cart->display_prices_including_tax() ) {
				foreach ( $cart->get_tax_totals() as $tax ) {
					$out[] = array( 'label' => $tax->label, 'value' => $tax->formatted_amount, 'class' => '' );
				}
			}
			$out[] = array( 'label' => __( 'Total', 'wbw-side-cart' ), 'value' => $cart->get_total(), 'class' => 'is-main' );
		} elseif ( $cart->get_applied_coupons() ) {
			$tax   = $cart->display_prices_including_tax();
			$left  = (float) $cart->get_displayed_subtotal() - (float) $cart->get_discount_total() - ( $tax ? (float) $cart->get_discount_tax() : 0 );
			$out[] = array( 'label' => __( 'After discounts', 'wbw-side-cart' ), 'value' => wc_price( max( 0, $left ) ), 'class' => 'is-main' );
		}
		$saved = array_sum( wp_list_pluck( $rows, 'cut' ) );
		if ( $saved > 0 && WBWFLC_Options::get( 's_save' ) ) {
			$out[] = array( 'label' => __( 'You save on sale prices', 'wbw-side-cart' ), 'value' => wc_price( $saved ), 'class' => 'is-save' );
		}
		return apply_filters( 'wbwflc_amounts', $out );
	}

	/** Everything the template shows. */
	public static function data() {
		$cart = WC()->cart;
		$rows = array();
		foreach ( $cart->get_cart() as $key => $item ) {
			$row = self::row( $key, $item );
			if ( $row ) {
				$rows[] = $row;
			}
		}
		$goal = WBWFLC_Offers::goal();
		return array(
			'items'   => $rows,
			'empty'   => $cart->is_empty(),
			'sums'    => $cart->is_empty() ? array() : self::sums( $rows ),
			'goal'    => $goal ? array( 'done' => $goal['done'], 'percent' => $goal['percent'], 'left' => wc_price( $goal['left'] ) ) : null,
			'recs'    => WBWFLC_Offers::products(),
			'coupon'  => WBWFLC_Options::get( 'coupon' ) && wc_coupons_enabled(),
			'offers'  => WBWFLC_Offers::coupons(),
			'note'    => WBWFLC_Note::get(),
			'bad'     => (bool) array_filter( wp_list_pluck( $rows, 'bad' ) ),
		);
	}

	/** The template. A theme can bring its own as wbw-side-cart/wbw-side-cart-content.php. */
	public static function html( $data ) {
		$data['o'] = WBWFLC_Options::all();
		return trim( wc_get_template_html( 'wbw-side-cart-content.php', array( 'cart' => $data ), 'wbw-side-cart/', WBWFLC_DIR . 'templates/' ) );
	}

	/** What the script needs after every change. */
	public static function state() {
		$cart = WC()->cart;
		$cart->calculate_totals();
		$data  = self::data();
		$items = array();
		foreach ( $data['items'] as $row ) {
			$items[ $row['key'] ] = array( (float) $row['qty'], $row['plain'] );
		}
		return array(
			'html'  => self::html( $data ),
			'count' => self::count(),
			'sum'   => $cart->get_cart_subtotal(),
			'value' => (float) $cart->get_displayed_subtotal(),
			'items' => (object) $items,
			'hash'  => $cart->get_cart_hash(),
		);
	}

	/* ------------------------------------------------------------ changes */

	private static function post( $key ) {
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security -- each use cleans it; answer() has checked the request.
	}

	/** WooCommerce's messages of this request as plain text. */
	private static function errors() {
		$text = array();
		foreach ( wc_get_notices( 'error' ) as $note ) {
			$text[] = self::clean( preg_replace( '#<a\b[^>]*class="[^"]*\bbutton\b.*?</a>#s', '', is_array( $note ) ? $note['notice'] : $note ) );
		}
		return implode( ' ', array_unique( array_filter( $text ) ) );
	}

	/** Address: ?wc-ajax=wbwflc. */
	public static function answer() {
		// Pages can come from a cache, so a nonce in them could be out of date. A header of our own proves the same:
		// a browser only sends it for scripts of this website.
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( $_SERVER['REQUEST_METHOD'] ) : '';
		if ( 'post' !== $method || empty( $_SERVER['HTTP_X_WBWFLC'] ) || ! WC()->cart ) {
			wp_send_json( array( 'ok' => false ), 400 );
		}
		nocache_headers();
		$cart  = WC()->cart;
		$do    = sanitize_key( self::post( 'do' ) );
		$key   = sanitize_text_field( self::post( 'key' ) );
		$old   = wc_get_notices(); // Notices of an earlier page are none of our business.
		$ok    = true;
		$msg   = '';
		$undo  = array();
		$moved = 'get' !== $do && 'note' !== $do;
		wc_clear_notices();
		$item  = $key ? $cart->get_cart_item( $key ) : array();
		$name  = $item ? self::clean( $item['data']->get_name() ) : '';

		switch ( $do ) {
			case 'qty':
				$ok = $item && self::quantity( $key, $item, self::post( 'qty' ) );
				break;
			case 'remove':
				$ok = $item && $cart->remove_cart_item( $key );
				if ( $ok ) {
					/* translators: %s: product name. */
					$msg  = sprintf( __( '%s was removed.', 'wbw-side-cart' ), $name );
					$undo = array( $key );
				}
				break;
			case 'clear':
				foreach ( array_keys( $cart->get_cart() ) as $k ) {
					if ( $cart->remove_cart_item( $k ) ) {
						$undo[] = $k;
					}
				}
				$msg = __( 'Your cart was emptied.', 'wbw-side-cart' );
				break;
			case 'undo':
				foreach ( array_slice( array_filter( explode( ',', $key ) ), 0, 100 ) as $k ) {
					$ok = $cart->restore_cart_item( $k ) && $ok;
				}
				break;
			case 'coupon':
				$code = wc_format_coupon_code( self::post( 'code' ) );
				if ( '' === $code ) {
					$ok  = false;
					$msg = __( 'Please enter a coupon code.', 'wbw-side-cart' );
				} else {
					$ok  = wc_coupons_enabled() && $cart->apply_coupon( $code );
					$msg = $ok ? __( 'The coupon was added.', 'wbw-side-cart' ) : '';
				}
				break;
			case 'uncoupon':
				$ok  = $cart->remove_coupon( wc_format_coupon_code( self::post( 'code' ) ) );
				$msg = $ok ? __( 'The coupon was removed.', 'wbw-side-cart' ) : '';
				break;
			case 'note':
				WBWFLC_Note::set( self::post( 'note' ) );
				$msg = __( 'Your note was saved.', 'wbw-side-cart' );
				break;
			case 'add':
				$ok = self::add( absint( self::post( 'id' ) ) );
				break;
			case 'form':
				$ok = self::form( absint( self::post( 'wbwflc_add' ) ) );
				break;
		}
		$errors = self::errors();
		if ( $errors ) {
			$msg = trim( $errors );
		} elseif ( ! $ok && ! $msg ) {
			$msg = __( 'This was not possible. Your cart is shown as it is now.', 'wbw-side-cart' );
		}
		$back = array(
			'ok'    => (bool) $ok,
			'msg'   => $msg,
			'undo'  => WBWFLC_Options::get( 's_undo' ) ? implode( ',', $undo ) : '',
			'state' => self::state(),
		);
		if ( $moved ) {
			self::$quiet = true;
			ob_start();
			woocommerce_mini_cart();
			$mini = ob_get_clean();
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's filter.
			$back['fragments'] = (object) apply_filters( 'woocommerce_add_to_cart_fragments', array( 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>' ) );
			self::cookies();
		}
		wc_set_notices( $old );
		wp_send_json( $back );
	}

	/** WooCommerce sets these at the end of a request, when an answer like this one has already been sent. */
	private static function cookies() {
		if ( headers_sent() ) {
			return;
		}
		if ( WC()->cart->is_empty() ) {
			wc_setcookie( 'woocommerce_items_in_cart', 0, time() - HOUR_IN_SECONDS );
			wc_setcookie( 'woocommerce_cart_hash', '', time() - HOUR_IN_SECONDS );
		} else {
			wc_setcookie( 'woocommerce_items_in_cart', 1 );
			wc_setcookie( 'woocommerce_cart_hash', WC()->cart->get_cart_hash() );
		}
	}

	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the checks of WooCommerce's cart page.
	private static function quantity( $key, $item, $qty ) {
		$qty = apply_filters( 'woocommerce_stock_amount_cart_item', wc_stock_amount( preg_replace( '/[^0-9\.]/', '', $qty ) ), $key );
		if ( '' === $qty || ! is_numeric( $qty ) ) {
			return false;
		}
		if ( (float) $qty === (float) $item['quantity'] ) {
			return true;
		}
		$product = $item['data'];
		if ( $product->is_sold_individually() && $qty > 1 ) {
			/* translators: %s: product name. */
			wc_add_notice( sprintf( __( 'You can only have 1 %s in your cart.', 'wbw-side-cart' ), $product->get_name() ), 'error' );
			return false;
		}
		$max = (float) $product->get_max_purchase_quantity();
		if ( $max > 0 && $qty > $max ) {
			/* translators: 1: number, 2: product name. */
			wc_add_notice( sprintf( __( 'You can buy at most %1$s of %2$s.', 'wbw-side-cart' ), wc_format_stock_quantity_for_display( $max, $product ), $product->get_name() ), 'error' );
			$qty = $max;
		}
		if ( ! apply_filters( 'woocommerce_update_cart_validation', true, $key, $item, $qty ) ) {
			return false;
		}
		return WC()->cart->set_quantity( $key, $qty );
	}

	private static function add( $id ) {
		$product = $id ? wc_get_product( $id ) : null;
		if ( ! $product || 'publish' !== $product->get_status() || ! $product->supports( 'ajax_add_to_cart' ) ) {
			return false;
		}
		$ok = apply_filters( 'woocommerce_add_to_cart_validation', true, $id, 1 ) && false !== WC()->cart->add_to_cart( $id );
		if ( $ok ) {
			do_action( 'woocommerce_ajax_added_to_cart', $id );
		}
		return $ok;
	}

	/** The cart form of a product page. The script sends the number as wbwflc_add: with the usual name WooCommerce would add it before this runs, and so twice. */
	private static function form( $id ) {
		if ( ! $id ) {
			return false;
		}
		$_REQUEST['add-to-cart'] = $id;
		$_POST['add-to-cart']    = $id;
		// No redirect: the shopper stays on the page.
		add_filter( 'woocommerce_add_to_cart_redirect', '__return_false', 9999 );
		$no = static function () {
			return 'no';
		};
		add_filter( 'pre_option_woocommerce_cart_redirect_after_add', $no, 9999 );
		WC_Form_Handler::add_to_cart_action();
		remove_filter( 'pre_option_woocommerce_cart_redirect_after_add', $no, 9999 );
		if ( self::$added ) {
			do_action( 'woocommerce_ajax_added_to_cart', $id );
		}
		return (bool) self::$added;
	}
	// phpcs:enable
}
