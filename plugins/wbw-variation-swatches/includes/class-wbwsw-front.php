<?php
/**
 * Swatches on the product page, and everything that both places share.
 *
 * @package WBWVariationSwatches
 */

defined( 'ABSPATH' ) || exit;

class WBWSW_Front {

	public static function init() {
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( __CLASS__, 'dropdown' ), 100, 2 );
		add_filter( 'woocommerce_ajax_variation_threshold', array( __CLASS__, 'threshold' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_head', array( __CLASS__, 'early' ), 1 );
	}

	public static function threshold() {
		return (int) WBWSW_Options::get( 'threshold' );
	}

	public static function body_class( $classes ) {
		$classes[] = 'wbwsw-l-' . WBWSW_Options::get( 'label' );
		return $classes;
	}

	private static function store_page() {
		return function_exists( 'is_woocommerce' ) && is_woocommerce();
	}

	public static function assets() {
		wp_register_style( 'wbwsw', WBWSW_URL . 'assets/swatches.css', array(), WBWSW_VERSION );
		wp_add_inline_style( 'wbwsw', WBWSW_Options::css() );
		wp_register_script( 'wbwsw', WBWSW_URL . 'assets/swatches.js', array( 'jquery' ), WBWSW_VERSION, true );
		$data = array(
			'ajax'     => 'yes' === get_option( 'woocommerce_enable_ajax_add_to_cart' ) ? WC_AJAX::get_endpoint( 'wbwsw_add' ) : '',
			'cartUrl'  => wc_get_cart_url(),
			'redirect' => 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ? wc_get_cart_url() : '',
			'chosen'   => (int) WBWSW_Options::get( 'chosen' ),
			'clear'    => (int) WBWSW_Options::get( 'clear' ),
			'oosClick' => (int) WBWSW_Options::get( 'oos_click' ),
			'tip'      => (int) WBWSW_Options::get( 'tip' ),
			'tipPos'   => WBWSW_Options::get( 'tip_pos' ),
			'cart'     => (int) WBWSW_Options::get( 'loop_cart' ),
			'text'     => array(
				'add'    => __( 'Add to cart', 'woocommerce' ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- the same words as the store's own button.
				'oos'    => __( 'out of stock', 'wbw-variation-swatches' ),
				'none'   => __( 'not available with your other choices', 'wbw-variation-swatches' ),
				'added'  => __( 'Added to your cart.', 'wbw-variation-swatches' ),
				'view'   => __( 'View cart', 'woocommerce' ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- as above.
				'failed' => __( 'The product could not be added. Please open its page and try again.', 'wbw-variation-swatches' ),
			),
		);
		// Not wp_localize_script(): that turns 0 into the text "0", which JavaScript takes for true.
		wp_add_inline_script( 'wbwsw', 'var WBWSW=' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
		if ( self::store_page() ) {
			self::enqueue();
		}
	}

	/** Also called when swatches are printed, so other pages load the files only when they need them. */
	public static function enqueue() {
		wp_enqueue_style( 'wbwsw' );
		wp_enqueue_script( 'wbwsw' );
	}

	/** Without JavaScript the normal dropdown stays. With it, the dropdown is hidden before it is painted. */
	public static function early() {
		if ( self::store_page() ) {
			wp_print_inline_script_tag( "document.documentElement.classList.add('wbwsw-js');" );
		}
	}

	public static function dropdown( $html, $args ) {
		$product = isset( $args['product'] ) ? $args['product'] : null;
		if ( ! $product instanceof WC_Product || empty( $args['attribute'] ) || false !== strpos( $html, 'wbwsw' ) || ( is_admin() && ! wp_doing_ajax() ) ) {
			return $html;
		}
		$options = isset( $args['options'] ) ? (array) $args['options'] : array();
		if ( ! $options ) {
			$all     = $product->get_variation_attributes();
			$options = isset( $all[ $args['attribute'] ] ) ? $all[ $args['attribute'] ] : array();
		}
		$set = WBWSW_Data::attribute( $product, $args['attribute'], $options );
		if ( ! $set || ! $set['items'] ) {
			return $html;
		}
		self::enqueue();
		$selected = isset( $args['selected'] ) && is_scalar( $args['selected'] ) ? (string) $args['selected'] : '';
		return '<div class="wbwsw ' . esc_attr( WBWSW_Options::classes() ) . '">' . $html . self::group( $set, $selected, (int) WBWSW_Options::get( 'limit' ) ) . '</div>';
	}

	/**
	 * One attribute as a group of radio buttons.
	 *
	 * @param array    $set      From WBWSW_Data::attribute().
	 * @param string   $selected Chosen value.
	 * @param int      $limit    Swatches before "+ more".
	 * @param callable $link     Gives the address of a value; the swatches are links then.
	 * @param string   $more     Address of the "+ more" link.
	 */
	public static function group( $set, $selected = '', $limit = 0, $link = null, $more = '' ) {
		$count = count( $set['items'] );
		// One hidden swatch would take the same space as the "+ more" button.
		$limit = $limit && $count > $limit + 1 ? $limit : 0;
		$html  = '<div class="wbwsw-list" role="' . ( $link ? 'group' : 'radiogroup' ) . '" aria-label="' . esc_attr( $set['label'] ) . '">';
		$focus = in_array( $selected, array_column( $set['items'], 'value' ), true ) ? $selected : $set['items'][0]['value'];
		foreach ( $set['items'] as $i => $item ) {
			$on    = '' !== $selected && $selected === $item['value'];
			$class = 'wbwsw-i wbwsw-t-' . $item['kind'] . ( $on ? ' is-on' : '' ) . ( $limit && $i >= $limit && ! $on ? ' is-extra' : '' );
			$tip   = 'both' === WBWSW_Options::get( 'tip_text' ) ? $set['label'] . ': ' . $item['name'] : $item['name'];
			$attr  = ' class="' . esc_attr( $class ) . '" data-value="' . esc_attr( $item['value'] ) . '" data-name="' . esc_attr( $item['name'] ) . '" data-tip="' . esc_attr( $tip ) . '" aria-label="' . esc_attr( $item['name'] ) . '"';
			if ( WBWSW_Options::get( 'tip' ) && WBWSW_Options::get( 'tip_image' ) && $item['tip'] ) {
				$attr .= ' data-img="' . esc_url( (string) wp_get_attachment_image_url( $item['tip'], 'woocommerce_thumbnail' ) ) . '"';
			}
			$html .= $link ? '<a href="' . esc_url( $link( $item['value'] ) ) . '"' . $attr . '>' : '<span role="radio" tabindex="' . ( $focus === $item['value'] ? '0' : '-1' ) . '" aria-checked="' . ( $on ? 'true' : 'false' ) . '"' . $attr . '>';
			$html .= '<span class="wbwsw-b"' . self::fill( $item ) . '>';
			if ( 'image' === $item['kind'] ) {
				$html .= wp_get_attachment_image( $item['image'], 'woocommerce_gallery_thumbnail', false, array( 'alt' => '', 'class' => 'wbwsw-img', 'loading' => 'lazy' ) );
			} elseif ( 'color' !== $item['kind'] ) {
				$html .= '<span class="wbwsw-tx">' . esc_html( $item['name'] ) . '</span>';
			}
			$html .= '</span>';
			if ( in_array( $item['kind'], array( 'color', 'image' ), true ) ) {
				$html .= '<span class="wbwsw-nm" aria-hidden="true">' . esc_html( $item['name'] ) . '</span>';
			}
			$html .= $link ? '</a>' : '</span>';
		}
		if ( $limit ) {
			$rest = $count - $limit;
			/* translators: %d: number of further options */
			$text  = sprintf( _n( '%d more option', '%d more options', $rest, 'wbw-variation-swatches' ), $rest );
			$html .= $more ? '<a class="wbwsw-more" href="' . esc_url( $more ) . '" aria-label="' . esc_attr( $text ) . '">+' . (int) $rest . '</a>' : '<button type="button" class="wbwsw-more" aria-label="' . esc_attr( $text ) . '">+' . (int) $rest . '</button>';
		}
		return $html . '</div>';
	}

	/** Background of a colour swatch, in one or two colours, and a check mark that can be seen on it. */
	private static function fill( $item ) {
		if ( 'color' !== $item['kind'] ) {
			return '';
		}
		$a = sanitize_hex_color( $item['color'] );
		$b = sanitize_hex_color( $item['color2'] );
		if ( ! $a ) {
			return '';
		}
		return ' style="' . esc_attr( ( $b ? 'background:linear-gradient(135deg,' . $a . ' 50%,' . $b . ' 50%)' : 'background:' . $a ) . ';--wbwsw-k:' . ( wc_hex_is_light( $a ) ? '#111827' : '#ffffff' ) ) . '"';
	}
}
