<?php
/**
 * The wishlist page: the visitor's own wishlists, a shared one, and the list of public ones.
 *
 * @package WBWWishlist
 */

defined( 'ABSPATH' ) || exit;

class WBWWL_Page {

	public static function init() {
		add_shortcode( 'wbw_wishlist', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'wbw_wishlist_directory', array( __CLASS__, 'directory' ) );
		add_action( 'template_redirect', array( __CLASS__, 'headers' ) );
		add_action( 'template_redirect', array( __CLASS__, 'csv' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	private static function key() {
		return isset( $_GET['wishlist'] ) && is_string( $_GET['wishlist'] ) ? sanitize_text_field( wp_unslash( $_GET['wishlist'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	private static function here() {
		$post = is_singular() ? get_queried_object() : null;
		return $post instanceof WP_Post && ( WBWWL_Options::page_id() === $post->ID || has_shortcode( $post->post_content, 'wbw_wishlist' ) );
	}

	/** A wishlist is personal: no cache may keep it. */
	public static function headers() {
		if ( self::here() || self::key() ) {
			defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
			nocache_headers();
		}
	}

	/** Search engines see only public wishlists. */
	public static function robots( $robots ) {
		if ( self::key() || self::here() ) {
			$list = WBWWL_Store::shared( self::key() );
			if ( ! $list || 'public' !== $list->privacy || ! WBWWL_Options::get( 'public' ) ) {
				unset( $robots['index'], $robots['max-image-preview'] );
				$robots['noindex'] = true;
			}
		}
		return $robots;
	}

	public static function share_url( $list ) {
		return add_query_arg( 'wishlist', $list->share_key, WBWWL_Options::page_url() );
	}

	/** [wbw_wishlist layout="grid"] */
	public static function shortcode( $atts ) {
		$atts   = shortcode_atts( array( 'layout' => '' ), $atts, 'wbw_wishlist' );
		$layout = isset( WBWWL_Options::layouts()[ $atts['layout'] ] ) ? $atts['layout'] : WBWWL_Options::get( 'layout' );
		WBWWL_Buttons::enqueue();
		$key = self::key();
		if ( $key ) {
			$list = WBWWL_Store::shared( $key );
			if ( $list && ! WBWWL_Store::owned( $list->id ) && ! wp_doing_ajax() ) {
				WBWWL_Store::count( 'view' );
			}
			$html = $list ? self::shared( $list ) : '<p class="wbwwl-empty">' . esc_html__( 'This wishlist is not shared any more.', 'wbw-wishlist' ) . '</p>';
		} else {
			$html = self::own( isset( $_GET['list'] ) ? absint( $_GET['list'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		return '<div class="wbwwl-page' . ( wp_is_block_theme() ? ' alignwide' : '' ) . ' wbwwl-l-' . esc_attr( $layout ) . '" data-key="' . esc_attr( $key ) . '"' . ( WBWWL_Options::get( 'switch' ) ? ' data-switch' : '' ) . '><div class="wbwwl-in">' . $html . '</div></div>';
	}

	/* ------------------------------------------------------------ own wishlists */

	public static function own( $list_id = 0 ) {
		if ( ! WBWWL_Store::allowed() ) {
			return '<p class="wbwwl-empty">' . esc_html__( 'Please log in to see your wishlist.', 'wbw-wishlist' ) . '</p><p class="wbwwl-center"><a class="button wbwwl-b" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'Log in', 'wbw-wishlist' ) . '</a></p>';
		}
		$lists = WBWWL_Store::lists();
		$list  = isset( $lists[ $list_id ] ) ? $lists[ $list_id ] : WBWWL_Store::first();
		$multi = is_user_logged_in() && WBWWL_Options::get( 'multi' );
		$html  = '';
		if ( $multi && $list ) {
			$html .= '<nav class="wbwwl-tabs" aria-label="' . esc_attr__( 'Your wishlists', 'wbw-wishlist' ) . '">';
			foreach ( $lists as $l ) {
				$html .= '<a href="' . esc_url( add_query_arg( 'list', $l->id, WBWWL_Options::page_url() ) ) . '" data-do="open" data-id="' . $l->id . '"' . ( $l->id === $list->id ? ' aria-current="page"' : '' ) . '>' . esc_html( $l->name ) . ' <span>' . (int) $l->n . '</span></a>';
			}
			$html .= '<button type="button" class="wbwwl-link" data-do="new">+ ' . esc_html__( 'New wishlist', 'wbw-wishlist' ) . '</button></nav>';
		}
		if ( $list ) {
			$html .= self::head( $list, $multi, count( $lists ) );
		}
		$items = $list ? WBWWL_Store::items( $list->id ) : array();
		$html .= $items ? self::items( $items, $list, true ) : self::blank();
		if ( ! is_user_logged_in() && $items && WBWWL_Options::get( 'guest_note' ) ) {
			/* translators: %d: number of days */
			$html .= '<p class="wbwwl-note">' . esc_html( sprintf( _n( 'This wishlist is kept in this browser for %d day.', 'This wishlist is kept in this browser for %d days.', WBWWL_Options::get( 'guest_days' ), 'wbw-wishlist' ), WBWWL_Options::get( 'guest_days' ) ) ) . ' <a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'Log in or create an account to keep it.', 'wbw-wishlist' ) . '</a></p>';
		}
		return $html . ( $list ? self::alerts() : '' );
	}

	private static function blank() {
		return '<div class="wbwwl-empty">' . WBWWL_Buttons::icon() . '<p>' . esc_html( WBWWL_Options::text( 't_empty' ) ) . '</p><a class="button wbwwl-b" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Go to the shop', 'wbw-wishlist' ) . '</a></div>';
	}

	private static function head( $list, $multi, $count ) {
		$html = '<div class="wbwwl-head" data-list="' . $list->id . '"><h2>' . esc_html( $list->name ) . '</h2>';
		if ( $multi ) {
			$html .= '<button type="button" class="wbwwl-link" data-do="rename" data-name="' . esc_attr( $list->name ) . '">' . esc_html__( 'Rename', 'wbw-wishlist' ) . '</button>';
			if ( $count > 1 ) {
				$html .= '<button type="button" class="wbwwl-link" data-do="delete">' . esc_html__( 'Delete', 'wbw-wishlist' ) . '</button>';
			}
		}
		if ( $list->n && WBWWL_Options::get( 'csv' ) ) {
			$html .= '<a class="wbwwl-link" rel="nofollow" href="' . esc_url( wp_nonce_url( add_query_arg( 'wbwwl_csv', $list->id, WBWWL_Options::page_url() ), 'wbwwl_csv' ) ) . '">' . esc_html__( 'Download (CSV)', 'wbw-wishlist' ) . '</a>';
		}
		if ( WBWWL_Options::get( 'share' ) ) {
			$choices = array(
				'private' => __( 'Private: only you', 'wbw-wishlist' ),
				'shared'  => __( 'Shared: anyone with the link', 'wbw-wishlist' ),
			);
			if ( WBWWL_Options::get( 'public' ) ) {
				$choices['public'] = __( 'Public: listed for everybody', 'wbw-wishlist' );
			}
			$now   = isset( $choices[ $list->privacy ] ) ? $list->privacy : 'shared';
			$html .= '<label class="wbwwl-priv"><span class="screen-reader-text">' . esc_html__( 'Who can see this wishlist', 'wbw-wishlist' ) . '</span><select data-do="privacy">';
			foreach ( $choices as $v => $label ) {
				$html .= '<option value="' . $v . '"' . selected( $now, $v, false ) . '>' . esc_html( $label ) . '</option>';
			}
			$html .= '</select></label>';
			if ( 'private' !== $list->privacy ) {
				$html .= self::share( $list );
			}
		}
		return $html . '</div>';
	}

	private static function share( $list ) {
		$url   = self::share_url( $list );
		$u     = rawurlencode( $url );
		$t     = rawurlencode( $list->name . ' – ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		$links = array(
			'facebook'  => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $u ),
			'x'         => array( 'X', 'https://x.com/intent/tweet?url=' . $u . '&text=' . $t ),
			'whatsapp'  => array( 'WhatsApp', 'https://wa.me/?text=' . $t . '%20' . $u ),
			'telegram'  => array( 'Telegram', 'https://t.me/share/url?url=' . $u . '&text=' . $t ),
			'pinterest' => array( 'Pinterest', 'https://www.pinterest.com/pin/create/button/?url=' . $u . '&description=' . $t ),
			'email'     => array( __( 'Email', 'wbw-wishlist' ), 'mailto:?subject=' . $t . '&body=' . $u ),
		);
		$html  = '<div class="wbwwl-share"><input type="text" readonly value="' . esc_url( $url ) . '" aria-label="' . esc_attr__( 'Link to this wishlist', 'wbw-wishlist' ) . '"><button type="button" class="button wbwwl-b" data-do="copy">' . esc_html__( 'Copy link', 'wbw-wishlist' ) . '</button><span class="wbwwl-nets">';
		foreach ( $links as $key => $l ) {
			if ( WBWWL_Options::get( 'n_' . $key ) ) {
				$html .= '<a href="' . esc_url( $l[1], array( 'https', 'mailto' ) ) . '"' . ( 'email' === $key ? '' : ' target="_blank" rel="noopener nofollow"' ) . '>' . esc_html( $l[0] ) . '</a>';
			}
		}
		return $html . '</span></div>';
	}

	/** Consent for emails. Nothing is ticked before the customer does it. */
	private static function alerts() {
		$kinds = WBWWL_Mail::offered();
		if ( ! $kinds || ! is_user_logged_in() ) {
			return '';
		}
		$now  = WBWWL_Mail::consent( get_current_user_id() );
		$html = '<fieldset class="wbwwl-alerts"><legend>' . esc_html__( 'Email me about my wishlist', 'wbw-wishlist' ) . '</legend>';
		foreach ( $kinds as $k => $label ) {
			$html .= '<label><input type="checkbox" data-do="alert" value="' . esc_attr( $k ) . '"' . checked( isset( $now[ $k ] ), true, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		/* translators: %s: email address */
		return $html . '<p>' . esc_html( sprintf( __( 'Sent to %s. You can stop this here or with the link in each email.', 'wbw-wishlist' ), wp_get_current_user()->user_email ) ) . '</p></fieldset>';
	}

	/* ------------------------------------------------------------ shared wishlists */

	public static function shared( $list ) {
		$items = array_filter( WBWWL_Store::items( $list->id ), array( 'WBWWL_Store', 'product' ) );
		return '<div class="wbwwl-head"><h2>' . esc_html( $list->name ) . '</h2></div>' . ( $items ? self::items( $items, $list, false ) : '<p class="wbwwl-empty">' . esc_html__( 'There is nothing in this wishlist at the moment.', 'wbw-wishlist' ) . '</p>' );
	}

	/** [wbw_wishlist_directory]: public wishlists, with a search by name. */
	public static function directory() {
		global $wpdb;
		if ( ! WBWWL_Options::get( 'share' ) || ! WBWWL_Options::get( 'public' ) ) {
			return '';
		}
		WBWWL_Buttons::enqueue();
		$find = isset( $_GET['find_wishlist'] ) && is_string( $_GET['find_wishlist'] ) ? WBWWL_Store::clean_name( wp_unslash( $_GET['find_wishlist'] ) ) : ''; // phpcs:ignore WordPress.Security
		// phpcs:ignore WordPress.DB, PluginCheck.Security.DirectDB -- own tables.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT l.name, l.share_key, COUNT(i.id) n FROM ' . WBWWL_Store::table( 'lists' ) . ' l JOIN ' . WBWWL_Store::table( 'items' ) . " i ON i.list_id = l.id WHERE l.privacy = 'public' AND l.name LIKE %s GROUP BY l.id ORDER BY l.updated DESC LIMIT 60", '%' . $wpdb->esc_like( $find ) . '%' ) );
		$html = '<div class="wbwwl-dir"><form method="get" action="' . esc_url( get_permalink() ) . '" role="search">' . ( get_option( 'permalink_structure' ) ? '' : '<input type="hidden" name="page_id" value="' . (int) get_the_ID() . '">' ) . '<input type="search" name="find_wishlist" value="' . esc_attr( $find ) . '" aria-label="' . esc_attr__( 'Name of the wishlist', 'wbw-wishlist' ) . '" placeholder="' . esc_attr__( 'Name of the wishlist', 'wbw-wishlist' ) . '"><button class="button wbwwl-b">' . esc_html__( 'Search', 'wbw-wishlist' ) . '</button></form>';
		if ( ! $rows ) {
			return $html . '<p class="wbwwl-empty">' . esc_html__( 'No public wishlist found.', 'wbw-wishlist' ) . '</p></div>';
		}
		$html .= '<ul>';
		foreach ( $rows as $r ) {
			/* translators: %d: number of products */
			$html .= '<li><a href="' . esc_url( self::share_url( $r ) ) . '">' . esc_html( '' === $r->name ? __( 'Wishlist', 'wbw-wishlist' ) : $r->name ) . '</a> <span>' . esc_html( sprintf( _n( '%d product', '%d products', $r->n, 'wbw-wishlist' ), $r->n ) ) . '</span></li>';
		}
		return $html . '</ul></div>';
	}

	/* ------------------------------------------------------------ products */

	/** "Colour: Navy, Size: M" for a saved variation. */
	public static function details( $item ) {
		$out    = array();
		$parent = $item->attributes ? wc_get_product( $item->product_id ) : null;
		foreach ( $item->attributes as $name => $value ) {
			$tax = str_replace( 'attribute_', '', $name );
			if ( '' === $value ) {
				continue;
			}
			$term  = taxonomy_exists( $tax ) ? get_term_by( 'slug', $value, $tax ) : null;
			$out[] = wc_attribute_label( $tax, $parent ) . ': ' . ( $term ? $term->name : $value );
		}
		return implode( ', ', $out );
	}

	/** Can it go straight to the cart? Otherwise shoppers open the product page. */
	public static function addable( $product, $item ) {
		if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return false;
		}
		return $product->is_type( 'variation' ) ? ! in_array( '', $item->attributes, true ) : $product->is_type( 'simple' ) || $product->supports( 'ajax_add_to_cart' );
	}

	private static function items( $items, $list, $own ) {
		$o      = WBWWL_Options::all();
		$others = array();
		if ( $own && is_user_logged_in() && $o['multi'] ) {
			$others = WBWWL_Store::lists();
			unset( $others[ $list->id ] );
		}
		$html = '';
		if ( $o['switch'] ) {
			$html .= '<div class="wbwwl-views" role="group" aria-label="' . esc_attr__( 'Layout', 'wbw-wishlist' ) . '">';
			foreach ( WBWWL_Options::layouts() as $k => $label ) {
				$html .= '<button type="button" class="wbwwl-link" data-do="layout" data-id="' . $k . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
			}
			$html .= '</div>';
		}
		$html .= '<ul class="wbwwl-items">';
		$can   = 0;
		foreach ( $items as $item ) {
			$p = WBWWL_Store::product( $item );
			if ( ! $p ) {
				$html .= '<li class="wbwwl-item is-gone" data-item="' . $item->id . '"><span class="wbwwl-img"></span><div class="wbwwl-info">' . esc_html__( 'This product is no longer available.', 'wbw-wishlist' ) . '</div>' . self::x( '' ) . '</li>';
				continue;
			}
			$url     = $p->get_permalink( array( 'variation' => $item->attributes ) );
			$name    = get_the_title( $item->product_id );
			$details = self::details( $item );
			$add     = self::addable( $p, $item );
			$can    += $add ? 1 : 0;
			$html   .= '<li class="wbwwl-item" data-item="' . $item->id . '"><a class="wbwwl-img" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $p->get_image( 'woocommerce_thumbnail' ) . '</a><div class="wbwwl-info"><a class="wbwwl-name" href="' . esc_url( $url ) . '">' . wp_kses_post( $name ) . '</a>';
			$html   .= $details ? '<span class="wbwwl-attr">' . esc_html( $details ) . '</span>' : '';
			/* translators: %s: date */
			$html .= $o['date'] ? '<span class="wbwwl-attr">' . esc_html( sprintf( __( 'Added on %s', 'wbw-wishlist' ), wp_date( get_option( 'date_format' ), strtotime( $item->added . ' UTC' ) ) ) ) . '</span>' : '';
			$html .= '</div>';
			if ( $o['price'] ) {
				$now   = (float) $p->get_price();
				$html .= '<div class="wbwwl-price">' . $p->get_price_html();
				if ( $o['drop'] && $own && $item->price > 0 && $now > 0 && $item->price - $now >= 0.01 ) {
					/* translators: %s: amount */
					$html .= '<span class="wbwwl-drop">' . sprintf( esc_html__( '%s less than when you added it', 'wbw-wishlist' ), wc_price( wc_get_price_to_display( $p, array( 'price' => $item->price ) ) - wc_get_price_to_display( $p ) ) ) . '</span>';
				}
				$html .= '</div>';
			}
			if ( $o['stock'] ) {
				$text  = $p->get_availability()['availability'];
				$html .= '<div class="wbwwl-stock ' . ( $p->is_in_stock() ? 'is-in' : 'is-out' ) . '">' . esc_html( wp_strip_all_tags( $text ? $text : ( $p->is_in_stock() ? __( 'In stock', 'wbw-wishlist' ) : __( 'Out of stock', 'wbw-wishlist' ) ) ) ) . '</div>';
			}
			if ( $o['qty'] && ! $p->is_sold_individually() ) {
				/* translators: %s: product */
				$html .= '<div class="wbwwl-qty">' . ( $own ? '<input type="number" min="1" max="9999" step="1" inputmode="numeric" value="' . $item->qty . '" data-do="qty" aria-label="' . esc_attr( sprintf( __( 'Quantity of %s', 'wbw-wishlist' ), wp_strip_all_tags( $name ) ) ) . '">' : '× ' . $item->qty ) . '</div>';
			} elseif ( $o['qty'] ) {
				$html .= '<div class="wbwwl-qty"></div>';
			}
			$html .= '<div class="wbwwl-acts">';
			if ( $o['cart'] ) {
				$html .= $add
					? '<button type="button" class="button wbwwl-b" data-do="cart">' . esc_html__( 'Add to cart', 'wbw-wishlist' ) . '</button>'
					: '<a class="button wbwwl-b wbwwl-b2" href="' . esc_url( $url ) . '">' . esc_html( $p->is_in_stock() && $p->is_type( 'variable' ) || in_array( '', $item->attributes, true ) ? __( 'Choose options', 'wbw-wishlist' ) : __( 'View product', 'wbw-wishlist' ) ) . '</a>';
			}
			if ( $others ) {
				/* translators: %s: product */
				$html .= '<select data-do="move" aria-label="' . esc_attr( sprintf( __( 'Move %s to another wishlist', 'wbw-wishlist' ), wp_strip_all_tags( $name ) ) ) . '"><option value="">' . esc_html__( 'Move to…', 'wbw-wishlist' ) . '</option>';
				foreach ( $others as $l ) {
					$html .= '<option value="' . $l->id . '">' . esc_html( $l->name ) . '</option>';
				}
				$html .= '</select>';
			}
			if ( ! $own && WBWWL_Buttons::shown( $p ) ) {
				$html .= WBWWL_Buttons::button( $item->product_id, 'icon' );
			}
			$html .= '</div>' . ( $own ? self::x( $name ) : '' ) . '</li>';
		}
		$html .= '</ul>';
		if ( $o['cart'] && $o['cart_all'] && $can > 1 ) {
			$html .= '<p class="wbwwl-all"><button type="button" class="button wbwwl-b" data-do="cart_all" data-id="' . $list->id . '">' . esc_html__( 'Add all to cart', 'wbw-wishlist' ) . '</button></p>';
		}
		return $html;
	}

	private static function x( $name ) {
		/* translators: %s: product */
		return '<button type="button" class="wbwwl-x" data-do="remove" aria-label="' . esc_attr( $name ? sprintf( __( 'Remove %s', 'wbw-wishlist' ), wp_strip_all_tags( $name ) ) : __( 'Remove', 'wbw-wishlist' ) ) . '">×</button>';
	}

	/* ------------------------------------------------------------ CSV */

	/** Spreadsheets run cells that start with these signs as formulas. */
	public static function cell( $v ) {
		$v = html_entity_decode( wp_strip_all_tags( (string) $v ), ENT_QUOTES, 'UTF-8' );
		return preg_match( '/^[=+\-@\t\r]/', $v ) && ! is_numeric( $v ) ? "'" . $v : $v;
	}

	public static function send_csv( $file, $rows ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $file . '-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- lets Excel read accents.
		foreach ( $rows as $r ) {
			fputcsv( $out, array_map( array( __CLASS__, 'cell' ), $r ), ',', '"', '\\' );
		}
		exit;
	}

	/** The visitor's own wishlist as a file. */
	public static function csv() {
		if ( ! isset( $_GET['wbwwl_csv'] ) || ! WBWWL_Options::get( 'csv' ) ) {
			return;
		}
		$list = WBWWL_Store::owned( absint( $_GET['wbwwl_csv'] ) );
		if ( ! $list || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'wbwwl_csv' ) ) {
			wp_safe_redirect( WBWWL_Options::page_url() );
			exit;
		}
		$rows = array( array( __( 'Product', 'wbw-wishlist' ), __( 'Options', 'wbw-wishlist' ), __( 'Quantity', 'wbw-wishlist' ), __( 'Price', 'wbw-wishlist' ), __( 'Added', 'wbw-wishlist' ), __( 'Link', 'wbw-wishlist' ) ) );
		foreach ( WBWWL_Store::items( $list->id ) as $item ) {
			$p = WBWWL_Store::product( $item );
			if ( $p ) {
				$rows[] = array( get_the_title( $item->product_id ), self::details( $item ), $item->qty, wc_format_decimal( wc_get_price_to_display( $p ), wc_get_price_decimals() ), substr( $item->added, 0, 10 ), $p->get_permalink( array( 'variation' => $item->attributes ) ) );
			}
		}
		self::send_csv( 'wishlist', $rows );
	}
}
