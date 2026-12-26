<?php
/**
 * Choices on products and categories, the statistics, offers to customers, and files for the store owner.
 *
 * @package WBWWishlist
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- own tables.

class WBWWL_Admin {

	public static function init() {
		add_action( 'woocommerce_product_options_advanced', array( __CLASS__, 'product_field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'product_save' ) );
		add_action( 'product_cat_add_form_fields', array( __CLASS__, 'cat_add' ) );
		add_action( 'product_cat_edit_form_fields', array( __CLASS__, 'cat_edit' ) );
		add_action( 'created_product_cat', array( __CLASS__, 'cat_save' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'cat_save' ) );
		add_action( 'admin_post_wbwwl_csv', array( __CLASS__, 'csv' ) );
		add_action( 'admin_post_wbwwl_offer', array( __CLASS__, 'offer' ) );
	}

	private static function choices() {
		return array(
			''    => __( 'As in the general settings', 'wbw-wishlist' ),
			'yes' => __( 'Show', 'wbw-wishlist' ),
			'no'  => __( 'Hide', 'wbw-wishlist' ),
		);
	}

	/* ------------------------------------------------------------ products and categories */

	public static function product_field() {
		global $post;
		echo '<div class="options_group">';
		woocommerce_wp_select( array( 'id' => 'wbwwl_show', 'label' => __( 'Wishlist button', 'wbw-wishlist' ), 'options' => array( '' => __( 'As in its categories', 'wbw-wishlist' ) ) + self::choices(), 'value' => (string) get_post_meta( $post->ID, '_wbwwl_show', true ) ) );
		echo '</div>';
	}

	public static function product_save( $product ) {
		if ( isset( $_POST['wbwwl_show'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checked it before this action.
			$v = sanitize_key( wp_unslash( $_POST['wbwwl_show'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( 'yes' === $v || 'no' === $v ) {
				$product->update_meta_data( '_wbwwl_show', $v );
			} else {
				$product->delete_meta_data( '_wbwwl_show' );
			}
		}
	}

	private static function cat_select( $now ) {
		$html = wp_nonce_field( 'wbwwl_cat', 'wbwwl_cat_nonce', false, false ) . '<select name="wbwwl_show" id="wbwwl_show">';
		foreach ( self::choices() as $v => $label ) {
			$html .= '<option value="' . $v . '"' . selected( $now, $v, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $html . '</select><p class="description">' . esc_html__( 'For the products of this category and its subcategories.', 'wbw-wishlist' ) . '</p>';
	}

	public static function cat_add() {
		echo '<div class="form-field"><label for="wbwwl_show">' . esc_html__( 'Wishlist button', 'wbw-wishlist' ) . '</label>' . self::cat_select( '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function cat_edit( $term ) {
		echo '<tr class="form-field"><th scope="row"><label for="wbwwl_show">' . esc_html__( 'Wishlist button', 'wbw-wishlist' ) . '</label></th><td>' . self::cat_select( (string) get_term_meta( $term->term_id, 'wbwwl_show', true ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function cat_save( $term_id ) {
		if ( ! isset( $_POST['wbwwl_show'], $_POST['wbwwl_cat_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwwl_cat_nonce'] ), 'wbwwl_cat' ) || ! current_user_can( 'edit_term', $term_id ) ) {
			return;
		}
		$v = sanitize_key( wp_unslash( $_POST['wbwwl_show'] ) );
		if ( 'yes' === $v || 'no' === $v ) {
			update_term_meta( $term_id, 'wbwwl_show', $v );
		} else {
			delete_term_meta( $term_id, 'wbwwl_show' );
		}
	}

	/* ------------------------------------------------------------ statistics */

	private static function days() {
		$d = isset( $_GET['days'] ) ? absint( $_GET['days'] ) : 30; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return in_array( $d, array( 7, 30, 90, 365 ), true ) ? $d : 30;
	}

	/** Products by the number of wishlists they are on now, with the totals of the last days. */
	private static function top( $days, $limit ) {
		global $wpdb;
		$i = WBWWL_Store::table( 'items' );
		$s = WBWWL_Store::table( 'stats' );
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID id, p.post_title title, COALESCE(a.saved,0) saved, COALESCE(b.adds,0) adds, COALESCE(b.removes,0) removes, COALESCE(b.carts,0) carts
				FROM $wpdb->posts p
				LEFT JOIN (SELECT product_id, COUNT(DISTINCT list_id) saved FROM $i GROUP BY product_id) a ON a.product_id = p.ID
				LEFT JOIN (SELECT product_id, SUM(IF(event='add',n,0)) adds, SUM(IF(event='remove',n,0)) removes, SUM(IF(event='cart',n,0)) carts FROM $s WHERE day > %s AND product_id > 0 GROUP BY product_id) b ON b.product_id = p.ID
				WHERE p.post_type = 'product' AND (a.saved IS NOT NULL OR b.product_id IS NOT NULL)
				ORDER BY saved DESC, adds DESC, p.ID DESC LIMIT %d",
				wp_date( 'Y-m-d', time() - $days * DAY_IN_SECONDS ),
				$limit
			)
		);
	}

	public static function analytics() {
		global $wpdb;
		$days   = self::days();
		$l      = WBWWL_Store::table( 'lists' );
		$i      = WBWWL_Store::table( 'items' );
		$totals = $wpdb->get_results( $wpdb->prepare( 'SELECT event, SUM(n) n FROM ' . WBWWL_Store::table( 'stats' ) . ' WHERE day > %s GROUP BY event', wp_date( 'Y-m-d', time() - $days * DAY_IN_SECONDS ) ), OBJECT_K );
		$n      = static function ( $event ) use ( $totals ) {
			return isset( $totals[ $event ] ) ? (int) $totals[ $event ]->n : 0;
		};
		$now    = $wpdb->get_row( "SELECT COUNT(DISTINCT l.id) lists, COUNT(DISTINCT NULLIF(l.user_id,0)) customers, COUNT(DISTINCT IF(l.user_id=0,l.id,NULL)) guests, COUNT(i.id) items FROM $l l JOIN $i i ON i.list_id = l.id" );
		echo '<p class="wbwwl-days">';
		foreach ( array( 7, 30, 90, 365 ) as $d ) {
			/* translators: %d: number of days */
			echo '<a class="button' . ( $d === $days ? ' button-primary' : '' ) . '" href="' . esc_url( WBWWL_Settings::url( array( 'days' => $d ) ) . '#analytics' ) . '">' . esc_html( sprintf( __( '%d days', 'wbw-wishlist' ), $d ) ) . '</a> ';
		}
		echo '</p><div class="wbwwl-tiles">';
		foreach ( array(
			array( $n( 'add' ), __( 'Saved', 'wbw-wishlist' ) ),
			array( $n( 'cart' ), __( 'Put in the cart', 'wbw-wishlist' ) ),
			array( $n( 'remove' ), __( 'Removed', 'wbw-wishlist' ) ),
			array( $n( 'view' ), __( 'Views of shared wishlists', 'wbw-wishlist' ) ),
			array( (int) $now->customers, __( 'Customers with a wishlist now', 'wbw-wishlist' ) ),
			array( (int) $now->guests, __( 'Guests with a wishlist now', 'wbw-wishlist' ) ),
		) as $t ) {
			echo '<div><strong>' . esc_html( number_format_i18n( $t[0] ) ) . '</strong><span>' . esc_html( $t[1] ) . '</span></div>';
		}
		echo '</div><h2>' . esc_html__( 'Most wanted products', 'wbw-wishlist' ) . '</h2>';
		$top = self::top( $days, 25 );
		if ( ! $top ) {
			echo '<p>' . esc_html__( 'Nothing saved yet.', 'wbw-wishlist' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped wbwwl-top"><thead><tr><th>' . esc_html__( 'Product', 'wbw-wishlist' ) . '</th><th>' . esc_html__( 'On wishlists now', 'wbw-wishlist' ) . '</th><th>' . esc_html__( 'Saved', 'wbw-wishlist' ) . '</th><th>' . esc_html__( 'Removed', 'wbw-wishlist' ) . '</th><th>' . esc_html__( 'Put in the cart', 'wbw-wishlist' ) . '</th></tr></thead><tbody>';
		foreach ( $top as $r ) {
			echo '<tr><td><a href="' . esc_url( (string) get_edit_post_link( $r->id ) ) . '">' . esc_html( $r->title ) . '</a></td><td>' . (int) $r->saved . '</td><td>' . (int) $r->adds . '</td><td>' . (int) $r->removes . '</td><td>' . (int) $r->carts . '</td></tr>';
		}
		echo '</tbody></table><p>' . self::csv_link( 'products', __( 'Download as CSV', 'wbw-wishlist' ), $days ) . ' ' . self::csv_link( 'lists', __( 'All customer wishlists as CSV', 'wbw-wishlist' ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in csv_link().
	}

	private static function csv_link( $what, $label, $days = 30 ) {
		return '<a class="button" href="' . esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'wbwwl_csv', 'what' => $what, 'days' => $days ), admin_url( 'admin-post.php' ) ), 'wbwwl_csv' ) ) . '">' . esc_html( $label ) . '</a>';
	}

	public static function csv() {
		global $wpdb;
		WBWWL_Settings::check( 'wbwwl_csv' );
		$what = isset( $_GET['what'] ) ? sanitize_key( $_GET['what'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked above.
		if ( 'products' === $what ) {
			$rows = array( array( 'ID', __( 'Product', 'wbw-wishlist' ), __( 'On wishlists now', 'wbw-wishlist' ), __( 'Saved', 'wbw-wishlist' ), __( 'Removed', 'wbw-wishlist' ), __( 'Put in the cart', 'wbw-wishlist' ) ) );
			foreach ( self::top( self::days(), 100000 ) as $r ) {
				$rows[] = array( $r->id, $r->title, $r->saved, $r->adds, $r->removes, $r->carts );
			}
			WBWWL_Page::send_csv( 'wishlist-products', $rows );
		}
		if ( 'contacts' === $what ) {
			$rows = array( array( __( 'Email', 'wbw-wishlist' ), __( 'First name', 'wbw-wishlist' ), __( 'Last name', 'wbw-wishlist' ), __( 'Agreed on (UTC)', 'wbw-wishlist' ), __( 'Saved products', 'wbw-wishlist' ) ) );
			foreach ( $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE meta_key = %s", WBWWL_Mail::META ) ) as $id ) {
				$c = WBWWL_Mail::consent( $id );
				$u = get_userdata( $id );
				if ( $u && isset( $c['promo'] ) ) {
					$names  = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT p.post_title FROM ' . WBWWL_Store::table( 'items' ) . ' i JOIN ' . WBWWL_Store::table( 'lists' ) . " l ON l.id = i.list_id JOIN $wpdb->posts p ON p.ID = i.product_id WHERE l.user_id = %d", $id ) );
					$rows[] = array( $u->user_email, $u->first_name, $u->last_name, gmdate( 'Y-m-d H:i', $c['promo'] ), implode( '; ', $names ) );
				}
			}
			WBWWL_Page::send_csv( 'wishlist-contacts', $rows );
		}
		$rows = array( array( __( 'Customer', 'wbw-wishlist' ), __( 'Email', 'wbw-wishlist' ), __( 'Wishlist', 'wbw-wishlist' ), __( 'Product', 'wbw-wishlist' ), __( 'Quantity', 'wbw-wishlist' ), __( 'Added', 'wbw-wishlist' ) ) );
		foreach ( $wpdb->get_results( 'SELECT u.display_name, u.user_email, l.name, p.post_title, i.qty, i.added FROM ' . WBWWL_Store::table( 'items' ) . ' i JOIN ' . WBWWL_Store::table( 'lists' ) . " l ON l.id = i.list_id JOIN $wpdb->users u ON u.ID = l.user_id JOIN $wpdb->posts p ON p.ID = i.product_id ORDER BY u.ID, l.id, i.id", ARRAY_N ) as $r ) {
			$r[2]   = '' === $r[2] ? __( 'My wishlist', 'wbw-wishlist' ) : $r[2];
			$rows[] = $r;
		}
		WBWWL_Page::send_csv( 'wishlists', $rows );
	}

	/* ------------------------------------------------------------ offers */

	/** Two steps: write the offer, then see how many customers get it and send. */
	public static function offers() {
		$draft = get_transient( 'wbwwl_offer_' . get_current_user_id() );
		echo '<h2>' . esc_html__( 'Send an offer', 'wbw-wishlist' ) . '</h2>';
		if ( ! WBWWL_Options::get( 'm_promo' ) ) {
			echo '<p>' . esc_html__( 'Switch on “Offer emails with offers for saved products” above to use this.', 'wbw-wishlist' ) . '</p>';
			return;
		}
		$post = esc_url( admin_url( 'admin-post.php' ) );
		if ( is_array( $draft ) ) {
			$product = wc_get_product( $draft['product'] );
			$count   = count( WBWWL_Mail::audience( $draft['product'] ) );
			echo '<div class="wbwwl-draft"><p><strong>' . esc_html( $draft['subject'] ) . '</strong></p>' . ( $product ? wp_kses_post( WBWWL_Mail::offer_html( $draft, wp_get_current_user(), $product ) ) : '' ) . '</div><form method="post" action="' . $post . '"><input type="hidden" name="action" value="wbwwl_offer">' . wp_nonce_field( 'wbwwl_offer', '_wpnonce', true, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			/* translators: %d: number of customers */
			echo $count ? '<button class="button button-primary" name="step" value="send">' . esc_html( sprintf( _n( 'Send to %d customer', 'Send to %d customers', $count, 'wbw-wishlist' ), $count ) ) . '</button> ' : '<p>' . esc_html__( 'No customer who saved this product has agreed to offers yet.', 'wbw-wishlist' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<button class="button" name="step" value="discard">' . esc_html__( 'Discard', 'wbw-wishlist' ) . '</button></form>';
			return;
		}
		echo '<p>' . esc_html__( 'Goes to customers who saved the product and agreed to offers. {name} and {product} are filled in.', 'wbw-wishlist' ) . '</p><form method="post" class="wbwwl-offer" action="' . $post . '"><input type="hidden" name="action" value="wbwwl_offer">' . wp_nonce_field( 'wbwwl_offer', '_wpnonce', true, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><label for="wbwwl_o_p">' . esc_html__( 'Product', 'wbw-wishlist' ) . '</label><select id="wbwwl_o_p" name="product" class="wc-product-search" data-action="woocommerce_json_search_products" data-placeholder="' . esc_attr__( 'Search for a product…', 'wbw-wishlist' ) . '" required></select></p>';
		echo '<p><label for="wbwwl_o_s">' . esc_html__( 'Subject', 'wbw-wishlist' ) . '</label><input id="wbwwl_o_s" class="regular-text" name="subject" required value="' . esc_attr__( 'An offer for {product}', 'wbw-wishlist' ) . '"></p>';
		echo '<p><label for="wbwwl_o_m">' . esc_html__( 'Message', 'wbw-wishlist' ) . '</label><textarea id="wbwwl_o_m" class="large-text" rows="5" name="message" required>' . esc_textarea( __( "Hello {name},\n\nyou saved {product}. Here is an offer for you.", 'wbw-wishlist' ) ) . '</textarea></p>';
		echo '<p><label for="wbwwl_o_c">' . esc_html__( 'Coupon code (optional; create it under Marketing → Coupons)', 'wbw-wishlist' ) . '</label><input id="wbwwl_o_c" class="regular-text" name="coupon"></p>';
		echo '<button class="button button-primary" name="step" value="check">' . esc_html__( 'Check before sending', 'wbw-wishlist' ) . '</button></form>';
		echo '<h2>' . esc_html__( 'Use your own mailing service', 'wbw-wishlist' ) . '</h2><p>' . esc_html__( 'Customers who agreed to offers, with the products they saved. Developers: the action wbwwl_consent runs whenever a customer changes this.', 'wbw-wishlist' ) . '</p><p>' . self::csv_link( 'contacts', __( 'Contacts as CSV', 'wbw-wishlist' ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function offer() {
		WBWWL_Settings::check( 'wbwwl_offer' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked above.
		$key  = 'wbwwl_offer_' . get_current_user_id();
		$step = isset( $_POST['step'] ) ? sanitize_key( $_POST['step'] ) : '';
		if ( 'send' === $step ) {
			$draft = get_transient( $key );
			delete_transient( $key );
			$n = is_array( $draft ) && WBWWL_Options::get( 'm_promo' ) ? WBWWL_Mail::queue( $draft ) : 0;
			WBWWL_Settings::back( $n ? 'sent' : 'nobody', 'notify' );
		}
		if ( 'discard' === $step ) {
			delete_transient( $key );
			WBWWL_Settings::back( 'discarded', 'notify' );
		}
		$draft = array(
			'product' => isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0,
			'subject' => isset( $_POST['subject'] ) && is_string( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '',
			'message' => isset( $_POST['message'] ) && is_string( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '',
			'coupon'  => isset( $_POST['coupon'] ) && is_string( $_POST['coupon'] ) ? wc_format_coupon_code( sanitize_text_field( wp_unslash( $_POST['coupon'] ) ) ) : '',
		);
		// phpcs:enable
		if ( 'product' !== get_post_type( $draft['product'] ) || '' === $draft['subject'] || '' === $draft['message'] ) {
			WBWWL_Settings::back( 'incomplete', 'notify' );
		}
		if ( '' !== $draft['coupon'] && ! wc_get_coupon_id_by_code( $draft['coupon'] ) ) {
			WBWWL_Settings::back( 'coupon', 'notify' );
		}
		set_transient( $key, $draft, DAY_IN_SECONDS );
		WBWWL_Settings::back( 'draft', 'notify' );
	}
}
