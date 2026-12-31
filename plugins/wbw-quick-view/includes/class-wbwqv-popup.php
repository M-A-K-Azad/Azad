<?php
/**
 * The popup: its frame, the content of one product, and adding to the cart.
 *
 * @package WBWQuickView
 */

defined( 'ABSPATH' ) || exit;

class WBWQV_Popup {

	/** Products that went into the cart during this request. */
	private static $added = 0;

	public static function init() {
		add_action( 'wc_ajax_wbwqv', array( __CLASS__, 'send' ) );
		add_action( 'wc_ajax_wbwqv_cart', array( __CLASS__, 'cart' ) );
	}

	/** Only what the visitor may see on the product page as well. */
	public static function allowed( $product ) {
		return $product instanceof WC_Product && ! $product->is_type( 'variation' )
			&& ( 'publish' === $product->get_status() || current_user_can( 'read_post', $product->get_id() ) )
			&& ! post_password_required( $product->get_id() );
	}

	/* ------------------------------------------------------------ frame */

	private static function arrow( $d ) {
		return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg>';
	}

	/** The empty popup. The settings page shows it with example content. */
	public static function shell( $content = '' ) {
		$o = WBWQV_Options::all();
		return '<div class="wbwqv-root woocommerce wbwqv-l-' . esc_attr( $o['layout'] ) . ' wbwqv-m-' . esc_attr( $o['m_layout'] ) . ' wbwqv-a-' . esc_attr( $o['anim'] ) . ' wbwqv-th-' . esc_attr( $o['thumbs'] ) . ( $o['s_qty'] ? '' : ' wbwqv-noqty' ) . '" role="dialog" aria-modal="true" aria-label="' . esc_attr( WBWQV_Options::text( 't_button' ) ) . '" tabindex="-1">'
			. '<div class="wbwqv-shade" data-do="close"></div><div class="wbwqv-box">'
			. '<button type="button" class="wbwqv-x" data-do="close" aria-label="' . esc_attr__( 'Close', 'wbw-quick-view' ) . '">' . self::arrow( 'M6 6l12 12M18 6 6 18' ) . '</button>'
			. '<div class="wbwqv-scroll">' . $content . '</div>'
			. '<div class="wbwqv-wait wbwqv-w-' . esc_attr( $o['loader'] ) . '" role="status" hidden><span class="screen-reader-text">' . esc_html__( 'Loading', 'wbw-quick-view' ) . '</span><i></i><b></b><b></b><b></b><b></b></div>'
			. '<div class="wbwqv-msg" role="status" hidden></div><div class="wbwqv-bar" hidden><span></span><button type="button" class="button alt"></button></div></div>'
			. ( $o['nav'] ? '<button type="button" class="wbwqv-nav wbwqv-prev" data-do="prev" aria-label="' . esc_attr__( 'Previous product', 'wbw-quick-view' ) . '" hidden>' . self::arrow( 'M15 5l-7 7 7 7' ) . '</button><button type="button" class="wbwqv-nav wbwqv-next" data-do="next" aria-label="' . esc_attr__( 'Next product', 'wbw-quick-view' ) . '" hidden>' . self::arrow( 'M9 5l7 7-7 7' ) . '</button>' : '' )
			. '</div>';
	}

	/* ------------------------------------------------------------ content */

	public static function send() {
		$id      = isset( $_GET['wbwqv'] ) ? absint( $_GET['wbwqv'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads public data, and works on cached pages.
		$product = $id ? wc_get_product( $id ) : null;
		if ( ! $product || ! self::allowed( $product ) ) {
			wp_send_json( array( 'ok' => false ) );
		}
		wp_send_json(
			array(
				'ok'   => true,
				'id'   => $product->get_id(),
				'name' => html_entity_decode( wp_strip_all_tags( $product->get_name() ), ENT_QUOTES, 'UTF-8' ),
				'url'  => $product->get_permalink(),
				'html' => self::content( $product ),
			)
		);
	}

	private static function capture( $callback, ...$args ) {
		ob_start();
		call_user_func_array( $callback, $args );
		return trim( ob_get_clean() );
	}

	private static function pictures( $product ) {
		$ids = array( (int) $product->get_image_id() );
		if ( WBWQV_Options::get( 's_gallery' ) ) {
			$ids = array_merge( $ids, array_map( 'intval', $product->get_gallery_image_ids() ) );
		}
		$out = array();
		foreach ( array_unique( array_filter( $ids ) ) as $id ) {
			$src = wp_get_attachment_image_src( $id, 'woocommerce_single' );
			if ( $src ) {
				$alt   = trim( wp_strip_all_tags( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) );
				$out[] = array(
					'src'    => $src[0],
					'w'      => (int) $src[1],
					'h'      => (int) $src[2],
					'srcset' => (string) wp_get_attachment_image_srcset( $id, 'woocommerce_single' ),
					'full'   => (string) wp_get_attachment_image_url( $id, 'full' ),
					'thumb'  => (string) wp_get_attachment_image_url( $id, 'woocommerce_gallery_thumbnail' ),
					'alt'    => '' !== $alt ? $alt : wp_strip_all_tags( $product->get_name() ),
				);
			}
		}
		return $out ? $out : array( array( 'src' => wc_placeholder_img_src( 'woocommerce_single' ), 'srcset' => '', 'full' => '', 'thumb' => '', 'alt' => '' ) );
	}

	private static function gallery( $product, $o ) {
		$pics = self::pictures( $product );
		$sale = '';
		if ( $o['s_sale'] && $product->is_on_sale() ) {
			$mark = '<span class="onsale">' . esc_html__( 'Sale!', 'woocommerce' ) . '</span>'; // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- the same word as on the product page.
			$sale = apply_filters( 'woocommerce_sale_flash', $mark, get_post( $product->get_id() ), $product );
			$sale = $sale ? $sale : $mark; // Astra returns nothing outside product pages.
		}
		return '<div class="wbwqv-gal" data-pics="' . esc_attr( wp_json_encode( $pics ) ) . '"><div class="wbwqv-stage"><img class="wbwqv-img" src="' . esc_url( $pics[0]['src'] ) . '"' . ( ! empty( $pics[0]['w'] ) && $pics[0]['h'] ? ' width="' . (int) $pics[0]['w'] . '" height="' . (int) $pics[0]['h'] . '"' : '' ) . ( $pics[0]['srcset'] ? ' srcset="' . esc_attr( $pics[0]['srcset'] ) . '"' : '' ) . ' sizes="(max-width: 767px) 100vw, 640px" alt="' . esc_attr( $pics[0]['alt'] ) . '">' . ( $sale ? '<div class="wbwqv-sale">' . wp_kses_post( $sale ) . '</div>' : '' ) . '</div></div>';
	}

	private static function rating( $product ) {
		if ( ! wc_review_ratings_enabled() || $product->get_rating_count() < 1 ) {
			return '';
		}
		$n = $product->get_review_count();
		/* translators: %s: number of reviews */
		return '<div class="wbwqv-rating">' . wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() ) . '<a href="' . esc_url( $product->get_permalink() . '#reviews' ) . '">' . esc_html( sprintf( _n( '%s review', '%s reviews', $n, 'wbw-quick-view' ), number_format_i18n( $n ) ) ) . '</a></div>';
	}

	/** One line about the stock, unless the cart form already says it. */
	private static function stock( $product, $has_form ) {
		if ( $product->is_type( array( 'external', 'grouped' ) ) || ( $has_form && $product->is_type( 'simple' ) && '' !== wc_get_stock_html( $product ) ) ) {
			return '';
		}
		$a    = $product->get_availability();
		$text = isset( $a['availability'] ) ? (string) $a['availability'] : '';
		if ( '' === $text ) {
			$text = $product->is_in_stock() ? __( 'In stock', 'wbw-quick-view' ) : __( 'Out of stock', 'wbw-quick-view' );
		}
		return '<p class="stock wbwqv-stock ' . ( $product->is_in_stock() ? ( $product->is_on_backorder() ? 'available-on-backorder' : 'in-stock' ) : 'out-of-stock' ) . '">' . esc_html( $text ) . '</p>';
	}

	private static function reviews( $product ) {
		if ( ! $product->get_review_count() ) {
			return '';
		}
		$html = '';
		foreach ( get_comments( array( 'post_id' => $product->get_id(), 'status' => 'approve', 'type' => 'review', 'parent' => 0, 'number' => 5 ) ) as $c ) {
			$html .= '<li><strong>' . esc_html( get_comment_author( $c ) ) . '</strong> <time>' . esc_html( get_comment_date( '', $c ) ) . '</time>' . wc_get_rating_html( (int) get_comment_meta( $c->comment_ID, 'rating', true ) ) . wp_kses_post( wpautop( $c->comment_content ) ) . '</li>';
		}
		return $html ? '<ul class="wbwqv-reviews">' . $html . '</ul><p><a href="' . esc_url( $product->get_permalink() . '#reviews' ) . '">' . esc_html__( 'All reviews', 'wbw-quick-view' ) . '</a></p>' : '';
	}

	/** @return array Key => array( title, html ). */
	private static function tabs( $product, $o ) {
		$tabs = array();
		if ( $o['s_desc'] && '' !== trim( $product->get_description() ) ) {
			$tabs['description'] = array( __( 'Description', 'wbw-quick-view' ), apply_filters( 'the_content', $product->get_description() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
		}
		if ( $o['s_info'] && ( $product->has_attributes() || ( $product->has_weight() || $product->has_dimensions() ) ) ) {
			$info = self::capture( 'wc_display_product_attributes', $product );
			if ( $info ) {
				$tabs['info'] = array( __( 'Additional information', 'wbw-quick-view' ), $info );
			}
		}
		if ( $o['s_reviews'] ) {
			$reviews = self::reviews( $product );
			if ( $reviews ) {
				/* translators: %s: number of reviews */
				$tabs['reviews'] = array( sprintf( __( 'Reviews (%s)', 'wbw-quick-view' ), number_format_i18n( $product->get_review_count() ) ), $reviews );
			}
		}
		$tabs = apply_filters( 'wbwqv_tabs', $tabs, $product );
		return is_array( $tabs ) ? $tabs : array();
	}

	private static function tabs_html( $tabs ) {
		if ( ! $tabs ) {
			return '';
		}
		$list   = '';
		$panels = '';
		$first  = true;
		foreach ( $tabs as $key => $tab ) {
			$key     = sanitize_key( $key );
			$list   .= '<button type="button" role="tab" id="wbwqv-t-' . $key . '" aria-controls="wbwqv-p-' . $key . '" aria-selected="' . ( $first ? 'true' : 'false' ) . '"' . ( $first ? '' : ' tabindex="-1"' ) . '>' . esc_html( $tab[0] ) . '</button>';
			$panels .= '<div role="tabpanel" id="wbwqv-p-' . $key . '" aria-labelledby="wbwqv-t-' . $key . '" tabindex="0"' . ( $first ? '' : ' hidden' ) . '>' . $tab[1] . '</div>';
			$first   = false;
		}
		return '<div class="wbwqv-tabs"><div class="wbwqv-tablist" role="tablist">' . $list . '</div>' . $panels . '</div>';
	}

	private static function more( $product, $o ) {
		if ( 'none' === $o['related'] ) {
			return '';
		}
		$ids  = 'upsells' === $o['related'] ? $product->get_upsell_ids() : wc_get_related_products( $product->get_id(), $o['related_n'], $product->get_upsell_ids() );
		$html = '';
		$n    = 0;
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( ! self::allowed( $p ) || ! $p->is_visible() || $n >= $o['related_n'] ) {
				continue;
			}
			++$n;
			$html .= '<li><a href="' . esc_url( $p->get_permalink() ) . '" data-wbwqv="' . (int) $p->get_id() . '" data-more="1">' . $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) . '<span>' . esc_html( $p->get_name() ) . '</span></a><span class="price">' . wp_kses_post( $p->get_price_html() ) . '</span></li>';
		}
		return $html ? '<div class="wbwqv-more"><h3>' . esc_html__( 'You may also like', 'wbw-quick-view' ) . '</h3><ul>' . $html . '</ul></div>' : '';
	}

	/** Everything about one product, as chosen in the settings. */
	public static function content( $product ) {
		$o = WBWQV_Options::all();
		// Templates and other plugins read these, as on the product page.
		$GLOBALS['post']    = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		setup_postdata( $GLOBALS['post'] );
		$GLOBALS['product'] = $product;

		$form = '';
		if ( $o['s_cart'] ) {
			if ( ! $o['s_stock'] ) {
				add_filter( 'woocommerce_get_stock_html', '__return_empty_string', 99 );
			}
			$form = self::capture( 'woocommerce_template_single_add_to_cart' );
		}
		$url  = $product->get_permalink();
		$html = '<div class="wbwqv-info">' . self::capture( 'do_action', 'wbwqv_before_details', $product );
		if ( $o['s_title'] ) {
			$html .= '<h2 class="wbwqv-title"><a href="' . esc_url( $url ) . '">' . wp_kses_post( $product->get_name() ) . '</a></h2>';
		}
		if ( $o['s_rating'] ) {
			$html .= self::rating( $product );
		}
		if ( $o['s_price'] && '' !== $product->get_price_html() ) {
			$html .= '<p class="price wbwqv-price">' . $product->get_price_html() . '</p>';
		}
		if ( $o['s_stock'] ) {
			$html .= self::stock( $product, (bool) $form );
		}
		if ( $o['s_excerpt'] && '' !== trim( $product->get_short_description() ) ) {
			$text  = apply_filters( 'woocommerce_short_description', $product->get_short_description() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's filter.
			$html .= '<div class="wbwqv-text">' . ( $o['words'] ? '<p>' . esc_html( wp_trim_words( $text, $o['words'] ) ) . '</p>' : $text ) . '</div>';
		}
		if ( $form ) {
			$html .= '<div class="wbwqv-cart" data-type="' . esc_attr( $product->get_type() ) . '">' . $form . '</div>';
		}
		$html .= self::capture( 'do_action', 'wbwqv_after_cart', $product );
		if ( $o['s_wish'] && shortcode_exists( 'wbw_wishlist_button' ) && class_exists( 'WBWWL_Buttons' ) ) {
			$html .= do_shortcode( '[wbw_wishlist_button id="' . (int) $product->get_id() . '"]' );
		}
		if ( $o['s_meta'] ) {
			$html .= self::capture( 'woocommerce_template_single_meta' );
		}
		if ( $o['s_link'] ) {
			$html .= '<p class="wbwqv-link"><a href="' . esc_url( $url ) . '">' . esc_html( WBWQV_Options::text( 't_link' ) ) . '<span aria-hidden="true"> →</span></a></p>';
		}
		$html .= self::capture( 'do_action', 'wbwqv_after_details', $product ) . '</div>';

		$html = '<div class="wbwqv-product ' . esc_attr( implode( ' ', wc_get_product_class( '', $product ) ) ) . ( $o['s_image'] ? '' : ' wbwqv-nopic' ) . '"><div class="wbwqv-g">' . ( $o['s_image'] ? self::gallery( $product, $o ) : '' ) . $html . '</div>'
			. self::tabs_html( self::tabs( $product, $o ) ) . self::more( $product, $o ) . '</div>';
		wp_reset_postdata();
		return apply_filters( 'wbwqv_content', $html, $product );
	}

	/* ------------------------------------------------------------ cart */

	public static function count_added() {
		++self::$added;
	}

	/**
	 * Hands the form to WooCommerce's own handler, so every product type, check and add-on works as on the product page.
	 * The script sends the product number as wbwqv_add: with the usual name WooCommerce would add it before this runs, and so twice.
	 */
	public static function cart() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- like WooCommerce's own cart form: works on cached pages and changes only the visitor's own cart.
		$id      = isset( $_POST['wbwqv_add'] ) ? absint( $_POST['wbwqv_add'] ) : 0;
		$product = $id ? wc_get_product( $id ) : null;
		if ( ! $product || isset( $_REQUEST['add-to-cart'] ) || ! self::allowed( $product ) || ! WC()->cart ) {
			wp_send_json( array( 'ok' => false, 'message' => '' ) );
		}
		// phpcs:enable
		$_POST['add-to-cart']    = (string) $id;
		$_REQUEST['add-to-cart'] = (string) $id;

		$old = wc_get_notices();
		wc_clear_notices();
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'count_added' ) );
		// No redirect: the script decides where to go.
		add_filter( 'woocommerce_add_to_cart_redirect', '__return_false', 9999 );
		add_filter( 'pre_option_woocommerce_cart_redirect_after_add', array( __CLASS__, 'no' ), 9999 );
		WC_Form_Handler::add_to_cart_action();
		remove_filter( 'pre_option_woocommerce_cart_redirect_after_add', array( __CLASS__, 'no' ), 9999 );

		$message = '';
		foreach ( wc_get_notices( 'error' ) as $note ) {
			$text     = is_array( $note ) ? $note['notice'] : $note;
			$message .= ' ' . html_entity_decode( wp_strip_all_tags( preg_replace( '#<a\b[^>]*class="[^"]*\bbutton\b.*?</a>#s', '', $text ) ), ENT_QUOTES, 'UTF-8' );
		}
		wc_set_notices( $old );
		if ( ! self::$added ) {
			wp_send_json( array( 'ok' => false, 'message' => trim( $message ) ) );
		}
		do_action( 'woocommerce_ajax_added_to_cart', $id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's action.
		$mini = self::capture( 'woocommerce_mini_cart' );
		wp_send_json(
			array(
				'ok'        => true,
				'message'   => trim( $message ), // A grouped product can be added in part.
				'fragments' => apply_filters( 'woocommerce_add_to_cart_fragments', array( 'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>' ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's filter.
				'cart_hash' => WC()->cart->get_cart_hash(),
			)
		);
	}

	public static function no() {
		return 'no';
	}
}
