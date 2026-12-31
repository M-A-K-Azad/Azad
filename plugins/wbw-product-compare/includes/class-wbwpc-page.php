<?php
/**
 * The comparison page: the visitor's own comparison, a shared one, saved and latest ones, and fixed tables.
 *
 * @package WBWProductCompare
 */

defined( 'ABSPATH' ) || exit;

class WBWPC_Page {

	const ARG = 'compare';

	public static function init() {
		add_shortcode( 'wbw_product_compare', array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'headers' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		if ( WBWPC_Options::get( 'enabled' ) && WBWPC_Options::get( 'similar' ) ) {
			add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'similar' ), 12 );
		}
	}

	/** Products of a shared link. */
	private static function shared() {
		return isset( $_GET[ self::ARG ] ) && is_string( $_GET[ self::ARG ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::ARG ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	/** Is this the page of a visitor's own comparison? Tables with products chosen by the owner are normal content. */
	private static function here() {
		$post = is_singular() ? get_queried_object() : null;
		return $post instanceof WP_Post && ( WBWPC_Options::page_id() === $post->ID || preg_match( '/\[wbw_product_compare(?![\w-])(?![^\]]*\bids=)/', $post->post_content ) );
	}

	/** A comparison is personal: no cache may keep it. */
	public static function headers() {
		if ( self::here() ) {
			defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
			nocache_headers();
		}
	}

	public static function robots( $robots ) {
		if ( self::here() ) {
			unset( $robots['index'], $robots['max-image-preview'] );
			$robots['noindex'] = true;
		}
		return $robots;
	}

	/** [wbw_product_compare layout="cards"], or a fixed table with ids="12,15,18". */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'layout' => '', 'ids' => '' ), $atts, 'wbw_product_compare' );
		if ( ! WBWPC_Options::get( 'enabled' ) ) {
			return '';
		}
		WBWPC_Buttons::enqueue();
		$layout = sanitize_key( $atts['layout'] );
		if ( '' !== trim( $atts['ids'] ) ) {
			return self::fixed( WBWPC_List::parse( $atts['ids'], 40 ), $layout );
		}
		if ( self::shared() && WBWPC_Options::get( 'share' ) ) {
			$keys = WBWPC_List::parse( self::shared() );
			return self::box( 'shared', $keys, self::inside( $keys, 'shared', $layout ), $layout );
		}
		$keys = WBWPC_List::mine();
		WBWPC_List::remember( $keys );
		return self::box( 'own', $keys, self::inside( $keys, 'own', $layout ), $layout ) . '<div class="wbwpc-mine">' . self::saved() . '</div>';
	}

	private static function box( $view, $keys, $html, $layout ) {
		return '<div class="wbwpc-page' . ( wp_is_block_theme() ? ' alignwide' : '' ) . '" data-view="' . $view . '" data-ids="' . esc_attr( implode( '_', $keys ) ) . '" data-layout="' . esc_attr( $layout ) . '">' . $html . '</div>';
	}

	public static function fixed( $keys, $layout = '' ) {
		return $keys ? self::box( 'fixed', $keys, self::switches( count( $keys ) ) . WBWPC_Table::html( $keys, 'fixed', $layout ), $layout ) : '';
	}

	private static function switches( $n ) {
		if ( $n < 2 || ! WBWPC_Options::get( 'switches' ) ) {
			return '';
		}
		return '<div class="wbwpc-switches"><label><input type="checkbox" data-sw="marked"' . checked( WBWPC_Options::get( 'marked' ), 1, false ) . '> ' . esc_html__( 'Highlight differences', 'wbw-product-compare' ) . '</label>'
			. '<label><input type="checkbox" data-sw="only"' . checked( WBWPC_Options::get( 'only' ), 1, false ) . '> ' . esc_html__( 'Only show differences', 'wbw-product-compare' ) . '</label></div>';
	}

	private static function share( $keys ) {
		$url  = add_query_arg( self::ARG, implode( '_', $keys ), WBWPC_Options::page_url() );
		$text = __( 'Compare products', 'wbw-product-compare' ) . ': ' . implode( ', ', array_map( array( 'WBWPC_List', 'name' ), $keys ) );
		$u    = rawurlencode( $url );
		$t    = rawurlencode( $text );
		$html = '<div class="wbwpc-share" hidden><label>' . esc_html__( 'Link to this comparison', 'wbw-product-compare' ) . ' <input type="text" readonly value="' . esc_url( $url ) . '"></label> <button type="button" class="button wbwpc-b wbwpc-b2" data-do="copy">' . esc_html__( 'Copy', 'wbw-product-compare' ) . '</button><span class="wbwpc-nets">';
		foreach ( array(
			'Facebook'                            => 'https://www.facebook.com/sharer/sharer.php?u=' . $u,
			'X'                                   => 'https://twitter.com/intent/tweet?url=' . $u . '&text=' . $t,
			'WhatsApp'                            => 'https://wa.me/?text=' . $t . '%20' . $u,
			'Telegram'                            => 'https://t.me/share/url?url=' . $u . '&text=' . $t,
			__( 'Email', 'wbw-product-compare' ) => 'mailto:?subject=' . $t . '&body=' . $u,
		) as $name => $href ) {
			$html .= '<a href="' . esc_url( $href ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $name ) . '</a>';
		}
		return $html . '</span></div>';
	}

	/** Tools and table, or the text for an empty comparison. */
	public static function inside( $keys, $view, $layout = '' ) {
		if ( ! $keys ) {
			return '<div class="wbwpc-empty">' . WBWPC_Buttons::icon() . '<p>' . esc_html( 'shared' === $view ? __( 'The products of this comparison are not available any more.', 'wbw-product-compare' ) : __( 'There is nothing to compare yet. Choose “Compare” on two or more products.', 'wbw-product-compare' ) ) . '</p><p><a class="button wbwpc-b" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Go to the shop', 'wbw-product-compare' ) . '</a></p></div>';
		}
		$n    = count( $keys );
		$save = 'own' === $view && is_user_logged_in() && WBWPC_Options::get( 'save' );
		$html = '<div class="wbwpc-tools">' . self::switches( $n ) . '<div class="wbwpc-acts">';
		if ( 'shared' === $view ) {
			$html .= '<button type="button" class="button wbwpc-b" data-do="take">' . esc_html__( 'Continue with these products', 'wbw-product-compare' ) . '</button>';
		}
		$share = WBWPC_Options::get( 'share' ) && WBWPC_Options::page_url();
		if ( $share ) {
			$html .= '<button type="button" class="wbwpc-link" data-do="share" aria-expanded="false">' . esc_html__( 'Share', 'wbw-product-compare' ) . '</button>';
		}
		if ( $save ) {
			$html .= '<button type="button" class="wbwpc-link" data-do="save" aria-expanded="false">' . esc_html__( 'Save', 'wbw-product-compare' ) . '</button>';
		}
		if ( WBWPC_Options::get( 'print' ) ) {
			$html .= '<button type="button" class="wbwpc-link" data-do="print">' . esc_html__( 'Print', 'wbw-product-compare' ) . '</button>';
		}
		if ( 'own' === $view ) {
			$html .= '<button type="button" class="wbwpc-link" data-do="clear">' . esc_html__( 'Clear all', 'wbw-product-compare' ) . '</button>';
		}
		$html .= '</div>' . ( $share ? self::share( $keys ) : '' );
		if ( $save ) {
			$html .= '<form class="wbwpc-saving" hidden><label>' . esc_html__( 'Name', 'wbw-product-compare' ) . ' <input type="text" name="name" maxlength="80" required></label> <button class="button wbwpc-b">' . esc_html__( 'Save comparison', 'wbw-product-compare' ) . '</button></form>';
		}
		$html .= '</div>';
		if ( 1 === $n ) {
			$html .= '<p class="wbwpc-hint">' . esc_html__( 'Add another product to see the differences.', 'wbw-product-compare' ) . '</p>';
		}
		return $html . '<p class="wbwpc-allsame" hidden>' . esc_html__( 'These products do not differ in any of the rows.', 'wbw-product-compare' ) . '</p>' . WBWPC_Table::html( $keys, $view, $layout );
	}

	/** The customer's saved and latest comparisons. */
	public static function saved() {
		$html  = '';
		$lists = array(
			array( __( 'Saved comparisons', 'wbw-product-compare' ), WBWPC_List::saved(), '' ),
			array( __( 'Your latest comparisons', 'wbw-product-compare' ), WBWPC_List::history(), '<button type="button" class="wbwpc-link" data-del="history">' . esc_html__( 'Clear', 'wbw-product-compare' ) . '</button>' ),
		);
		foreach ( $lists as $l ) {
			$items = '';
			foreach ( $l[1] as $s ) {
				$keys = WBWPC_List::parse( $s['ids'] );
				if ( ! $keys && ! isset( $s['name'] ) ) {
					continue;
				}
				$names  = implode( ', ', array_map( array( 'WBWPC_List', 'name' ), $keys ) );
				$names  = $names ? $names : __( 'These products are not available any more.', 'wbw-product-compare' );
				$title  = isset( $s['name'] ) ? $s['name'] : $names;
				$items .= '<li><div>' . ( $keys ? '<button type="button" class="wbwpc-link" data-open="' . esc_attr( implode( '_', $keys ) ) . '">' . esc_html( $title ) . '</button>' : '<strong>' . esc_html( $title ) . '</strong>' )
					. '<small>' . ( isset( $s['name'] ) ? esc_html( $names ) . ' · ' : '' ) . esc_html( wp_date( get_option( 'date_format' ), (int) $s['t'] ) ) . '</small></div>'
					/* translators: %s: name of a saved comparison */
					. ( isset( $s['id'] ) ? '<button type="button" class="wbwpc-x" data-del="' . esc_attr( $s['id'] ) . '" aria-label="' . esc_attr( sprintf( __( 'Delete %s', 'wbw-product-compare' ), $title ) ) . '">×</button>' : '' ) . '</li>';
			}
			if ( $items ) {
				$html .= '<section><h2>' . esc_html( $l[0] ) . '</h2>' . $l[2] . '<ul>' . $items . '</ul></section>';
			}
		}
		return $html;
	}

	/** Below a product: the same table with its related products. */
	public static function similar() {
		global $product;
		if ( ! $product instanceof WC_Product || ! WBWPC_Buttons::shown( $product ) ) {
			return;
		}
		$ids  = wc_get_related_products( $product->get_id(), WBWPC_Options::get( 'similar' ) );
		$keys = WBWPC_List::parse( implode( '_', array_merge( array( $product->get_id() ), $ids ) ), 7 );
		if ( count( $keys ) > 1 ) {
			echo '<section class="wbwpc-similar' . ( wp_is_block_theme() ? ' alignwide' : '' ) . '"><h2>' . esc_html__( 'Compare with similar products', 'wbw-product-compare' ) . '</h2>' . self::fixed( $keys ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in WBWPC_Table.
			WBWPC_Buttons::enqueue();
		}
	}
}
