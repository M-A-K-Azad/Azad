<?php
/**
 * The list of widgets and the settings.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

class WBWEW_Options {

	const KEY = 'wbwew_options';

	/** Key => class file, name, what it does. The order is the order in the dashboard. */
	public static function widgets() {
		return array(
			'lists'  => array(
				'title' => __( 'Lists of products', 'wbw-woocommerce-widgets' ),
				'items' => array(
					'grid'     => array( __( 'Products Grid', 'wbw-woocommerce-widgets' ), __( 'Any products side by side, with pages, sorting and filters.', 'wbw-woocommerce-widgets' ), 'eicon-products' ),
					'list'     => array( __( 'Products List', 'wbw-woocommerce-widgets' ), __( 'One product per row, picture beside the text.', 'wbw-woocommerce-widgets' ), 'eicon-post-list' ),
					'carousel' => array( __( 'Product Carousel', 'wbw-woocommerce-widgets' ), __( 'Several products to swipe, in one or more rows.', 'wbw-woocommerce-widgets' ), 'eicon-slider-push' ),
					'slider'   => array( __( 'Product Slider', 'wbw-woocommerce-widgets' ), __( 'One large product at a time.', 'wbw-woocommerce-widgets' ), 'eicon-slides' ),
					'masonry'  => array( __( 'Product Masonry Grid', 'wbw-woocommerce-widgets' ), __( 'Pictures in their own height, without gaps.', 'wbw-woocommerce-widgets' ), 'eicon-posts-masonry' ),
					'featured' => array( __( 'Featured Products', 'wbw-woocommerce-widgets' ), __( 'Products marked with a star in WooCommerce.', 'wbw-woocommerce-widgets' ), 'eicon-star' ),
					'recent'   => array( __( 'Recent Products', 'wbw-woocommerce-widgets' ), __( 'The newest products first.', 'wbw-woocommerce-widgets' ), 'eicon-clock-o' ),
					'best'     => array( __( 'Best-Selling Products', 'wbw-woocommerce-widgets' ), __( 'Most sold products first.', 'wbw-woocommerce-widgets' ), 'eicon-counter-circle' ),
					'sale'     => array( __( 'On-Sale Products', 'wbw-woocommerce-widgets' ), __( 'Products with a sale price.', 'wbw-woocommerce-widgets' ), 'eicon-price-list' ),
					'related'  => array( __( 'Related Products', 'wbw-woocommerce-widgets' ), __( 'Products with the same categories or tags.', 'wbw-woocommerce-widgets' ), 'eicon-product-related' ),
					'upsell'   => array( __( 'Upsell Products', 'wbw-woocommerce-widgets' ), __( 'The upsells you chose in the product.', 'wbw-woocommerce-widgets' ), 'eicon-product-upsell' ),
					'cross'    => array( __( 'Cross-Sell Products', 'wbw-woocommerce-widgets' ), __( 'The cross-sells of the product or of the cart.', 'wbw-woocommerce-widgets' ), 'eicon-cart-medium' ),
				),
			),
			'shop'   => array(
				'title' => __( 'For the shop', 'wbw-woocommerce-widgets' ),
				'items' => array(
					'filter' => array( __( 'Product Filter', 'wbw-woocommerce-widgets' ), __( 'Categories, attributes, price, rating and more. Changes the lists of the page without reloading it.', 'wbw-woocommerce-widgets' ), 'eicon-filter' ),
					'search' => array( __( 'Product Search', 'wbw-woocommerce-widgets' ), __( 'Search with pictures and prices while typing.', 'wbw-woocommerce-widgets' ), 'eicon-search' ),
					'cats'   => array( __( 'Product Category Grid', 'wbw-woocommerce-widgets' ), __( 'Categories with picture and number of products.', 'wbw-woocommerce-widgets' ), 'eicon-product-categories' ),
					'catcar' => array( __( 'Category Carousel', 'wbw-woocommerce-widgets' ), __( 'Categories to swipe.', 'wbw-woocommerce-widgets' ), 'eicon-media-carousel' ),
				),
			),
			'single' => array(
				'title' => __( 'Parts of one product', 'wbw-woocommerce-widgets' ),
				'items' => array(
					'image'     => array( __( 'Product Image', 'wbw-woocommerce-widgets' ), __( 'The main picture.', 'wbw-woocommerce-widgets' ), 'eicon-image' ),
					'gallery'   => array( __( 'Product Image Gallery', 'wbw-woocommerce-widgets' ), __( 'All pictures with small pictures, zoom and large view.', 'wbw-woocommerce-widgets' ), 'eicon-product-images' ),
					'title'     => array( __( 'Product Title', 'wbw-woocommerce-widgets' ), __( 'The name, with or without link.', 'wbw-woocommerce-widgets' ), 'eicon-product-title' ),
					'price'     => array( __( 'Product Price', 'wbw-woocommerce-widgets' ), __( 'Price, old price and what is saved.', 'wbw-woocommerce-widgets' ), 'eicon-product-price' ),
					'rating'    => array( __( 'Product Rating', 'wbw-woocommerce-widgets' ), __( 'Stars and number of reviews.', 'wbw-woocommerce-widgets' ), 'eicon-product-rating' ),
					'desc'      => array( __( 'Product Description', 'wbw-woocommerce-widgets' ), __( 'The short or the long description.', 'wbw-woocommerce-widgets' ), 'eicon-product-description' ),
					'info'      => array( __( 'Product SKU and Categories', 'wbw-woocommerce-widgets' ), __( 'SKU, categories, tags, brand, weight and size.', 'wbw-woocommerce-widgets' ), 'eicon-product-meta' ),
					'stock'     => array( __( 'Product Stock Status', 'wbw-woocommerce-widgets' ), __( 'In stock or not, with a bar for the pieces left.', 'wbw-woocommerce-widgets' ), 'eicon-product-stock' ),
					'badge'     => array( __( 'Product Badge', 'wbw-woocommerce-widgets' ), __( 'Sale, new, sold out, almost gone, featured or your own text.', 'wbw-woocommerce-widgets' ), 'eicon-flash' ),
					'countdown' => array( __( 'Product Countdown', 'wbw-woocommerce-widgets' ), __( 'Time until the sale of the product ends.', 'wbw-woocommerce-widgets' ), 'eicon-countdown' ),
					'cart'      => array( __( 'Product Add to Cart', 'wbw-woocommerce-widgets' ), __( 'The add to cart form of the product.', 'wbw-woocommerce-widgets' ), 'eicon-product-add-to-cart' ),
					'cartplus'  => array( __( 'Advanced Add to Cart', 'wbw-woocommerce-widgets' ), __( 'Without reloading, with plus and minus, Buy now and a bar while scrolling.', 'wbw-woocommerce-widgets' ), 'eicon-cart-solid' ),
					'tabs'      => array( __( 'Product Tabs', 'wbw-woocommerce-widgets' ), __( 'Description, details, reviews and your own texts as tabs, accordion or open.', 'wbw-woocommerce-widgets' ), 'eicon-product-tabs' ),
					'fbt'       => array( __( 'Frequently Bought Together', 'wbw-woocommerce-widgets' ), __( 'Several products with one button. From your orders, or chosen by you.', 'wbw-woocommerce-widgets' ), 'eicon-cart-light' ),
					'swatches'  => array( __( 'Product Variation Swatches', 'wbw-woocommerce-widgets' ), __( 'Colours and sizes to click. Needs the free plugin WBW Variation Swatches.', 'wbw-woocommerce-widgets' ), 'eicon-paint-brush' ),
					'quick'     => array( __( 'Product Quick View', 'wbw-woocommerce-widgets' ), __( 'Opens the product in a window. Needs the free plugin WBW Quick View.', 'wbw-woocommerce-widgets' ), 'eicon-preview-medium' ),
					'wish'      => array( __( 'Product Wishlist Button', 'wbw-woocommerce-widgets' ), __( 'Needs the free plugin WBW Wishlist.', 'wbw-woocommerce-widgets' ), 'eicon-heart-o' ),
					'compare'   => array( __( 'Product Compare Button', 'wbw-woocommerce-widgets' ), __( 'Needs the free plugin WBW Product Compare.', 'wbw-woocommerce-widgets' ), 'eicon-exchange' ),
				),
			),
		);
	}

	/** One entry of the list above: name, text, icon. */
	public static function widget( $key ) {
		foreach ( self::widgets() as $group ) {
			if ( isset( $group['items'][ $key ] ) ) {
				return $group['items'][ $key ];
			}
		}
		return array( $key, '', 'eicon-products' );
	}

	public static function keys() {
		$out = array();
		foreach ( self::widgets() as $group ) {
			$out = array_merge( $out, array_keys( $group['items'] ) );
		}
		return $out;
	}

	public static function defaults() {
		return array( 'off' => array(), 'main' => '#0f766e', 'pages' => array(), 'delete_data' => 0 );
	}

	public static function get( $key = '' ) {
		$o = get_option( self::KEY, array() );
		$o = ( is_array( $o ) ? $o : array() ) + self::defaults();
		return '' === $key ? $o : $o[ $key ];
	}

	public static function save( $new ) {
		update_option( self::KEY, self::clean( $new + self::get() ) );
	}

	public static function clean( $raw ) {
		$c       = self::defaults();
		$strings = static function ( $v ) {
			return array_filter( is_array( $v ) ? $v : array(), 'is_scalar' );
		};
		$c['off']  = array_values( array_intersect( self::keys(), $strings( $raw['off'] ?? array() ) ) );
		$main     = is_string( $raw['main'] ?? null ) ? sanitize_hex_color( $raw['main'] ) : '';
		$c['main'] = $main ? $main : $c['main'];
		$c['delete_data'] = empty( $raw['delete_data'] ) ? 0 : 1;
		foreach ( is_array( $raw['pages'] ?? null ) ? $raw['pages'] : array() as $row ) {
			$tpl = is_array( $row ) && is_scalar( $row['tpl'] ?? null ) ? absint( $row['tpl'] ) : 0;
			if ( $tpl && 'elementor_library' === get_post_type( $tpl ) ) {
				$c['pages'][] = array( 'tpl' => $tpl, 'cats' => array_values( array_filter( array_map( 'absint', $strings( $row['cats'] ?? array() ) ) ) ) );
			}
		}
		return $c;
	}
}
