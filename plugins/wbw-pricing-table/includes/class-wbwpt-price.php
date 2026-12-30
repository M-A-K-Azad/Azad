<?php
/**
 * Prices: reading what somebody typed, calculating, and writing them the way of the country.
 *
 * @package WBWPricingTable
 */

defined( 'ABSPATH' ) || exit;

class WBWPT_Price {

	/** Code => sign. */
	public static function currencies() {
		return array( 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'JPY' => '¥', 'CNY' => '¥', 'INR' => '₹', 'BDT' => '৳', 'PKR' => '₨', 'LKR' => 'Rs', 'NPR' => 'रू', 'AUD' => 'A$', 'CAD' => 'C$', 'NZD' => 'NZ$', 'SGD' => 'S$', 'HKD' => 'HK$', 'CHF' => 'CHF', 'SEK' => 'kr', 'NOK' => 'kr', 'DKK' => 'kr', 'PLN' => 'zł', 'CZK' => 'Kč', 'HUF' => 'Ft', 'RON' => 'lei', 'BGN' => 'лв', 'UAH' => '₴', 'TRY' => '₺', 'ILS' => '₪', 'AED' => 'AED', 'SAR' => 'SAR', 'QAR' => 'QAR', 'EGP' => 'E£', 'MAD' => 'MAD', 'ZAR' => 'R', 'NGN' => '₦', 'KES' => 'KSh', 'GHS' => '₵', 'BRL' => 'R$', 'MXN' => 'MX$', 'ARS' => 'AR$', 'CLP' => 'CLP$', 'COP' => 'COL$', 'PEN' => 'S/', 'KRW' => '₩', 'THB' => '฿', 'VND' => '₫', 'IDR' => 'Rp', 'MYR' => 'RM', 'PHP' => '₱' );
	}

	/** Where the sign stands. */
	public static function places() {
		return array( 'b' => '$29', 'bs' => '$ 29', 'a' => '29$', 'as' => '29 $' );
	}

	/** Key => example. */
	public static function formats() {
		return array( 'en' => '1,234.56', 'de' => '1.234,56', 'fr' => '1 234,56', 'ch' => '1’234.56', 'plain' => '1234.56' );
	}

	/** Number in a text such as 29, 29.90, 1,299 or 1.299,00. Null: it is a word such as Free. */
	public static function parse( $v ) {
		$v = preg_replace( '/[\s\x{00A0}\x{202F}\'’]/u', '', is_scalar( $v ) ? (string) $v : '' );
		if ( null === $v || ! preg_match( '/^-?\d[\d.,]*$/', $v ) ) {
			return null;
		}
		$dot   = strrpos( $v, '.' );
		$comma = strrpos( $v, ',' );
		if ( false !== $dot && false !== $comma ) { // The last sign separates the decimals.
			$v = $dot > $comma ? str_replace( ',', '', $v ) : str_replace( ',', '.', str_replace( '.', '', $v ) );
		} elseif ( false !== $dot || false !== $comma ) {
			$sign = false !== $dot ? '.' : ',';
			if ( substr_count( $v, $sign ) > 1 || preg_match( '/^-?[1-9]\d{0,2}[.,]\d{3}$/', $v ) ) { // 1.299 is one thousand.
				$v = str_replace( $sign, '', $v );
			} else {
				$v = str_replace( $sign, '.', $v );
			}
		}
		return is_numeric( $v ) ? (float) $v : null;
	}

	/** Sign, place, format, decimals of a widget. */
	public static function money( $s ) {
		$o   = WBWPT_Options::get();
		$cur = (string) ( $s['cur'] ?? '' );
		$cur = '' === $cur ? $o['cur'] : $cur;
		$all = self::currencies();
		if ( 'own' === $cur ) {
			$sym = (string) ( $s['sym'] ?? '' );
		} elseif ( 'woo' === $cur ) {
			$sym = self::woo() ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '';
		} else {
			$sym = $all[ $cur ] ?? '$';
		}
		$pos = $s['pos'] ?? '';
		$fmt = $s['fmt'] ?? '';
		return array(
			'sym'   => $sym,
			'pos'   => isset( self::places()[ $pos ] ) ? $pos : $o['pos'],
			'fmt'   => isset( self::formats()[ $fmt ] ) ? $fmt : $o['fmt'],
			'dec'   => in_array( $s['dec'] ?? '', array( 'yes', 'no' ), true ) ? $s['dec'] : 'auto',
			'small' => 'yes' === ( $s['small'] ?? '' ),
		);
	}

	/** Whole part and decimals of a number. */
	private static function split( $n, $m ) {
		$n    = 'no' === $m['dec'] ? round( $n ) : round( $n, 2 );
		$d    = 'no' === $m['dec'] || ( 'auto' === $m['dec'] && abs( $n - round( $n ) ) < 0.005 ) ? 0 : 2;
		$sign = array( 'en' => array( '.', ',' ), 'de' => array( ',', '.' ), 'fr' => array( ',', "\u{202F}" ), 'ch' => array( '.', '’' ), 'plain' => array( '.', '' ) )[ $m['fmt'] ];
		$p    = explode( '.', number_format( abs( $n ), $d, '.', '' ) );
		return array( ( $n < 0 ? '−' : '' ) . number_format( (float) $p[0], 0, '', $sign[1] ), isset( $p[1] ) ? $sign[0] . $p[1] : '' );
	}

	/** As plain text. */
	public static function text( $n, $m ) {
		$gap = 2 === strlen( $m['pos'] ) ? "\u{00A0}" : '';
		$v   = implode( '', self::split( $n, $m ) );
		return 'b' === $m['pos'][0] ? $m['sym'] . $gap . $v : $v . $gap . $m['sym'];
	}

	/** As HTML, for a price that is a number or a word. */
	public static function html( $v, $m ) {
		$n = is_float( $v ) || is_int( $v ) ? (float) $v : self::parse( $v );
		if ( null === $n ) {
			return '' === trim( (string) $v ) ? '' : '<span class="wbwpt-num is-text">' . WBWPT_Base::inline( $v ) . '</span>';
		}
		list( $whole, $dec ) = self::split( $n, $m );
		$cur = '' === $m['sym'] ? '' : '<span class="wbwpt-cur' . ( mb_strlen( $m['sym'] ) > 2 ? ' is-long' : '' ) . '">' . esc_html( $m['sym'] ) . '</span>';
		$num = '<span class="wbwpt-num">' . esc_html( $whole ) . ( $dec ? ( $m['small'] ? '<span class="wbwpt-dec">' . esc_html( $dec ) . '</span>' : esc_html( $dec ) ) : '' ) . '</span>';
		$gap = 2 === strlen( $m['pos'] ) ? "\u{00A0}" : '';
		return 'b' === $m['pos'][0] ? $cur . $gap . $num : $num . $gap . $cur;
	}

	/* ------------------------------------------------------------ WooCommerce */

	public static function woo() {
		return function_exists( 'wc_get_product' );
	}

	/** Price, old price, link and "from" of a product. Null: not there or not public. */
	public static function product( $id ) {
		$p = $id && self::woo() ? wc_get_product( absint( $id ) ) : null;
		if ( ! $p || 'publish' !== get_post_status( $p->get_id() ) || post_password_required( $p->get_id() ) ) {
			return null;
		}
		$many  = $p->is_type( array( 'variable', 'grouped' ) );
		$price = $p->is_type( 'variable' ) ? $p->get_variation_price( 'min', true ) : ( '' === $p->get_price() ? '' : wc_get_price_to_display( $p ) );
		$old   = ! $many && $p->is_on_sale() && '' !== $p->get_regular_price() ? wc_get_price_to_display( $p, array( 'price' => $p->get_regular_price() ) ) : '';
		$buy   = $p->is_type( 'simple' ) && $p->is_purchasable() && $p->is_in_stock();
		return array(
			'price' => '' === $price ? '' : (float) $price,
			'old'   => '' === $old ? '' : (float) $old,
			'from'  => $p->is_type( 'variable' ) && (float) $price !== (float) $p->get_variation_price( 'max', true ),
			'url'   => $p->is_type( 'external' ) || ! $buy ? $p->get_permalink() : add_query_arg( 'add-to-cart', $p->get_id(), wc_get_cart_url() ),
			'gone'  => $p->is_type( 'simple' ) && ! $p->is_in_stock(),
		);
	}

	/* ------------------------------------------------------------ billing periods */

	/** The periods of a widget: number => name and unit. */
	public static function periods( $s ) {
		$out = array();
		$n   = max( 1, min( 3, (int) ( $s['per'] ?? 1 ) ) );
		for ( $i = 1; $i <= $n; $i++ ) {
			$out[ $i ] = array( 'name' => (string) ( $s[ 'p' . $i ] ?? '' ), 'unit' => (string) ( $s[ 'u' . $i ] ?? '' ) );
		}
		return $out;
	}

	public static function start( $s ) {
		return max( 1, min( (int) ( $s['per'] ?? 1 ), (int) ( $s['start'] ?? 1 ) ) );
	}

	/** Everything a plan shows in each period. $m can change to the currency of the shop. */
	public static function plan( $p, $s, &$m ) {
		$out    = array();
		$shop   = 'product' === ( $p['src'] ?? '' );
		$months = max( 1, (int) ( $s['calc_months'] ?? 12 ) );
		$total  = 'total' === ( $s['calc_show'] ?? 'month' );
		foreach ( self::periods( $s ) as $i => $per ) {
			$one = array( 'v' => $p[ 'price' . $i ] ?? '', 'old' => $p[ 'old' . $i ] ?? '', 'from' => $p['from'] ?? '', 'unit' => '' !== trim( (string) ( $p[ 'unit' . $i ] ?? '' ) ) ? $p[ 'unit' . $i ] : $per['unit'], 'note' => $p[ 'note' . $i ] ?? '', 'link' => 1 === $i || empty( $p[ 'link' . $i ]['url'] ) ? ( $p['link'] ?? array() ) : $p[ 'link' . $i ], 'gone' => false, 'calc' => false );
			if ( $shop ) {
				$product = self::product( ! empty( $p[ 'prod' . $i ] ) ? $p[ 'prod' . $i ] : ( $p['prod1'] ?? 0 ) );
				if ( $product ) {
					$one['v']    = $product['price'];
					$one['old']  = $product['old'];
					$one['from'] = $product['from'] ? __( 'from', 'wbw-pricing-table' ) : '';
					$one['gone'] = $product['gone'];
					if ( empty( $one['link']['url'] ) ) {
						$one['link'] = array( 'url' => $product['url'] );
					}
					$m['sym'] = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
				}
			}
			if ( $i > 1 && '' === trim( (string) $one['v'] ) ) { // Not filled in: calculated, or as in the first period.
				$first = $out[1]['n'];
				if ( 2 === $i && null !== $first && 'yes' === ( $s['calc'] ?? '' ) ) {
					$year        = $first * $months * ( 1 - max( 0, min( 100, (float) ( $s['calc_off'] ?? 0 ) ) ) / 100 );
					$one['v']    = round( $total ? $year : $year / $months, 2 );
					$one['calc'] = true;
					if ( 'yes' === ( $s['calc_old'] ?? '' ) && '' === trim( (string) $one['old'] ) && $year < $first * $months ) {
						$one['old'] = $total ? $first * $months : $first;
					}
				} else {
					$one['v']   = $out[1]['v'];
					$one['old'] = $out[1]['old'];
				}
			}
			$one['n'] = is_float( $one['v'] ) || is_int( $one['v'] ) ? (float) $one['v'] : self::parse( $one['v'] );
			$out[ $i ] = $one;
		}
		foreach ( $out as $i => $one ) { // {total} and {month} in the small text.
			$note = '' !== trim( (string) $one['note'] ) ? $one['note'] : ( 2 === $i && $one['n'] ? (string) ( $s['calc_note'] ?? '' ) : '' );
			if ( null !== $one['n'] ) {
				$year = $total ? $one['n'] : $one['n'] * $months;
				$note = strtr( $note, array( '{total}' => self::text( $year, $m ), '{month}' => self::text( $year / $months, $m ) ) );
			}
			$out[ $i ]['note'] = $note;
		}
		return $out;
	}

	/** Largest saving of the second period in percent, over all plans. */
	public static function saving( $plans, $s ) {
		$best   = 0;
		$months = max( 1, (int) ( $s['calc_months'] ?? 12 ) );
		foreach ( $plans as $p ) {
			if ( isset( $p[2] ) && $p[1]['n'] > 0 && null !== $p[2]['n'] ) {
				$year = 'total' === ( $s['calc_show'] ?? 'month' ) ? $p[2]['n'] : $p[2]['n'] * $months;
				$best = max( $best, ( 1 - $year / ( $p[1]['n'] * $months ) ) * 100 );
			}
		}
		return (int) floor( $best + 0.05 );
	}
}
