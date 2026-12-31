<?php
/**
 * What the customer entered, which fields are shown because of it, and whether it is right.
 * checkout.js follows the same rules in the browser; the decisions here are the ones that count.
 *
 * @package WBWCheckoutFieldEditor
 */

defined( 'ABSPATH' ) || exit;

class WBWCF_Rules {

	const SESSION = 'wbwcf_answers';

	/** Is the order being placed in this request? */
	public static function placing() {
		return isset( $_POST['woocommerce-process-checkout-nonce'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks it.
	}

	/** The form as the browser sent it, or null when this request has no form. */
	public static function post() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- WooCommerce checks the nonces; every value goes through clean().
		if ( self::placing() ) {
			return wp_unslash( $_POST );
		}
		if ( isset( $_POST['post_data'] ) && is_string( $_POST['post_data'] ) ) {
			$data = array();
			parse_str( wp_unslash( $_POST['post_data'] ), $data );
			return $data;
		}
		// phpcs:enable
		return null;
	}

	/** One answer in its proper form: a text, or a list for fields with several answers. */
	public static function clean( $f, $raw ) {
		$many = in_array( $f['type'], array( 'checks', 'file' ), true );
		if ( $f['core'] ) {
			return is_scalar( $raw ) ? sanitize_text_field( (string) $raw ) : '';
		}
		if ( 'file' === $f['type'] ) {
			$raw = is_scalar( $raw ) ? explode( ',', (string) $raw ) : (array) $raw;
			return array_slice( WBWCF_Files::known( $raw, $f['id'] ), 0, $f['file']['max'] );
		}
		if ( $many ) {
			$raw = array_map( 'strval', array_filter( (array) $raw, 'is_scalar' ) );
			return array_values( array_intersect( array_column( $f['opts'], 'v' ), $raw ) );
		}
		$raw = is_scalar( $raw ) ? (string) $raw : '';
		switch ( $f['type'] ) {
			case 'textarea':
				return sanitize_textarea_field( $raw );
			case 'checkbox':
				return '' === $raw || '0' === $raw ? '' : '1';
			case 'select':
			case 'radio':
				return in_array( $raw, array_column( $f['opts'], 'v' ), true ) ? $raw : '';
			case 'number':
				return trim( str_replace( ',', '.', sanitize_text_field( $raw ) ) );
			case 'color':
				return (string) sanitize_hex_color( $raw );
			case 'hidden': // Nobody but the store sets this.
				return $f['def'];
			case 'heading':
			case 'note':
				return '';
		}
		return mb_substr( sanitize_text_field( $raw ), 0, 2000 );
	}

	/** Facts about the cart and the customer that conditions can ask for. */
	public static function ctx( $post = null ) {
		$ctx = array( 'total' => 0, 'qty' => 0, 'product' => array(), 'category' => array(), 'coupon' => array(), 'role' => array( 'guest' ), 'shipping' => array(), 'payment' => array(), 'country' => array(), 'ship' => false );
		if ( is_user_logged_in() ) {
			$ctx['role'] = array_values( wp_get_current_user()->roles );
		}
		$cart = function_exists( 'WC' ) ? WC()->cart : null;
		if ( $cart ) {
			$ctx['total'] = round( (float) $cart->get_cart_contents_total() + ( $cart->display_prices_including_tax() ? (float) $cart->get_cart_contents_tax() : 0 ), wc_get_price_decimals() );
			$ctx['ship']  = $cart->needs_shipping_address();
			foreach ( $cart->get_cart() as $item ) {
				$ctx['qty']      += $item['quantity'];
				$ctx['product'][] = (string) $item['product_id'];
				if ( ! empty( $item['variation_id'] ) ) {
					$ctx['product'][] = (string) $item['variation_id'];
				}
				foreach ( wc_get_product_term_ids( $item['product_id'], 'product_cat' ) as $cat ) {
					foreach ( array_merge( array( $cat ), get_ancestors( $cat, 'product_cat', 'taxonomy' ) ) as $c ) {
						$ctx['category'][] = (string) $c;
					}
				}
			}
			$ctx['product']  = array_values( array_unique( $ctx['product'] ) );
			$ctx['category'] = array_values( array_unique( $ctx['category'] ) );
			$ctx['coupon']   = array_map( 'wc_strtolower', array_values( $cart->get_applied_coupons() ) );
		}
		if ( is_array( $post ) ) {
			$else              = ! empty( $post['ship_to_different_address'] ) && $ctx['ship'];
			$country           = isset( $post[ $else ? 'shipping_country' : 'billing_country' ] ) ? $post[ $else ? 'shipping_country' : 'billing_country' ] : '';
			$ctx['country']    = is_string( $country ) && '' !== $country ? array( sanitize_text_field( $country ) ) : array();
			$ctx['payment']    = isset( $post['payment_method'] ) && is_string( $post['payment_method'] ) ? array( sanitize_text_field( $post['payment_method'] ) ) : array();
			$ctx['elsewhere']  = $else;
			foreach ( isset( $post['shipping_method'] ) ? (array) $post['shipping_method'] : array() as $m ) {
				if ( is_string( $m ) && '' !== $m ) { // "flat_rate:3" also answers to "flat_rate".
					$ctx['shipping'][] = sanitize_text_field( $m );
					$ctx['shipping'][] = sanitize_text_field( strtok( $m, ':' ) );
				}
			}
		}
		return $ctx;
	}

	/** Is one condition true? $have is a list of values. */
	public static function test( $have, $op, $want ) {
		$have = array_values( array_filter( array_map( 'strval', (array) $have ), 'strlen' ) );
		if ( 'empty' === $op || 'filled' === $op ) {
			return ( 'empty' === $op ) === ! $have;
		}
		if ( 'ge' === $op || 'le' === $op ) {
			$a = isset( $have[0] ) ? str_replace( ',', '.', $have[0] ) : '';
			$b = str_replace( ',', '.', $want );
			return is_numeric( $a ) && is_numeric( $b ) && ( 'ge' === $op ? (float) $a >= (float) $b : (float) $a <= (float) $b );
		}
		$have = array_map( 'mb_strtolower', $have );
		$list = array_filter( array_map( 'trim', explode( ',', mb_strtolower( $want ) ) ), 'strlen' );
		if ( 'has' === $op ) {
			foreach ( $have as $h ) {
				foreach ( $list as $l ) {
					if ( false !== mb_strpos( $h, $l ) ) {
						return true;
					}
				}
			}
			return false;
		}
		return ( 'is' === $op ) === (bool) array_intersect( $have, $list );
	}

	private static function match( $cond, $ctx, $now ) {
		if ( ! $cond['rules'] ) {
			return true;
		}
		$yes = 0;
		foreach ( $cond['rules'] as $r ) {
			if ( 0 === strpos( $r['s'], 'f:' ) ) {
				$id   = substr( $r['s'], 2 );
				$have = isset( $now[ $id ] ) ? $now[ $id ] : '';
			} else {
				$have = $ctx[ $r['s'] ];
			}
			$yes += self::test( $have, $r['o'], $r['v'] ) ? 1 : 0;
		}
		return ( 'show' === $cond['act'] ) === ( 'any' === $cond['join'] ? $yes > 0 : count( $cond['rules'] ) === $yes );
	}

	/** Every field that is on: is it shown now, and what is its answer? A hidden field has no answer. */
	public static function state( $post ) {
		$ctx  = self::ctx( $post );
		$all  = WBWCF_Fields::flat();
		$secs = array_column( WBWCF_Fields::all(), null, 'id' );
		$val  = array();
		$vis  = array();
		foreach ( $all as $id => $f ) {
			if ( $f['on'] ) {
				$name       = $f['core'] ? $id : 'wbwcf_' . $id;
				$val[ $id ] = self::clean( $f, isset( $post[ $name ] ) ? $post[ $name ] : '' );
				$vis[ $id ] = 'shipping' !== $f['sec'] || ! empty( $ctx['elsewhere'] );
			}
		}
		$base = $vis;
		// A field can depend on a field that depends on another one, so this repeats until nothing changes.
		for ( $i = 0; $i < 12; $i++ ) {
			$now  = array();
			$next = array();
			foreach ( $val as $id => $v ) {
				$now[ $id ] = $vis[ $id ] ? $v : '';
			}
			foreach ( $val as $id => $v ) {
				$next[ $id ] = $base[ $id ] && self::match( $secs[ $all[ $id ]['sec'] ]['cond'], $ctx, $now ) && self::match( $all[ $id ]['cond'], $ctx, $now );
			}
			if ( $next === $vis ) {
				break;
			}
			$vis = $next;
		}
		foreach ( $val as $id => $v ) {
			$val[ $id ] = $vis[ $id ] ? $v : ( is_array( $v ) ? array() : '' );
		}
		return array( 'vis' => $vis, 'val' => $val, 'ctx' => $ctx );
	}

	public static function regex_ok( $re ) {
		return false !== @preg_match( self::regex( $re ), '' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a wrong pattern of the owner is expected here.
	}

	private static function regex( $re ) {
		return '~^(?:' . str_replace( '~', '\~', $re ) . ')$~u';
	}

	/** The days a date field allows, as Y-m-d or ''. The day counts in the time zone of the store. */
	public static function days( $f ) {
		$now  = current_datetime();
		$late = '' !== $f['date']['cut'] && $now->format( 'H:i' ) >= $f['date']['cut'] ? 1 : 0;
		$day  = static function ( $n, $add ) use ( $now ) {
			return '' === $n ? '' : $now->modify( ( (int) $n + $add >= 0 ? '+' : '' ) . ( (int) $n + $add ) . ' days' )->format( 'Y-m-d' );
		};
		return array( $day( $f['date']['from'], $late ), $day( $f['date']['to'], 0 ) );
	}

	/** Pattern of a ready rule, for the server and the browser. */
	public static function pattern( $f ) {
		$list = array(
			'letters' => "[\\p{L}\\p{M}\\s.'\u{2019}\\-]+",
			'digits'  => '[0-9]+',
			'alnum'   => '[\p{L}\p{M}\p{N}]+',
			'regex'   => $f['val']['re'],
		);
		return isset( $list[ $f['val']['rule'] ] ) ? $list[ $f['val']['rule'] ] : '';
	}

	/** '' when the answer is right, otherwise what is wrong, as HTML. */
	public static function check( $f, $v, $country = '' ) {
		$l     = '<strong>' . esc_html( wp_strip_all_tags( WBWCF_Fields::label( $f ) ) ) . '</strong>';
		$count = is_array( $v ) ? count( $v ) : 0;
		if ( WBWCF_Fields::is_show( $f['type'] ) || 'hidden' === $f['type'] ) {
			return '';
		}
		if ( array() === $v || '' === $v ) {
			if ( $f['core'] || '1' !== $f['req'] ) {
				return ''; // WooCommerce itself asks for its own required fields.
			}
			if ( 'checkbox' === $f['type'] ) {
				/* translators: %s: text of a tick box */
				return sprintf( __( 'Please tick %s to continue.', 'wbw-checkout-field-editor' ), $l );
			}
			/* translators: %s: field name */
			return sprintf( __( '%s is a required field.', 'wbw-checkout-field-editor' ), $l );
		}
		$min  = $f['val']['min'];
		$max  = $f['val']['max'];
		$fail = '';
		$type = $f['type'];
		if ( 'checks' === $type ) {
			if ( '' !== $min && $count < $min ) {
				/* translators: 1: field name, 2: number */
				$fail = sprintf( __( '%1$s: please choose at least %2$s.', 'wbw-checkout-field-editor' ), $l, $min );
			} elseif ( '' !== $max && $count > $max ) {
				/* translators: 1: field name, 2: number */
				$fail = sprintf( __( '%1$s: please choose at most %2$s.', 'wbw-checkout-field-editor' ), $l, $max );
			}
		} elseif ( 'number' === $type ) {
			if ( ! is_numeric( $v ) ) {
				/* translators: %s: field name */
				$fail = sprintf( __( '%s must be a number.', 'wbw-checkout-field-editor' ), $l );
			} elseif ( '' !== $min && (float) $v < (float) $min ) {
				/* translators: 1: field name, 2: number */
				$fail = sprintf( __( '%1$s must be %2$s or more.', 'wbw-checkout-field-editor' ), $l, $min );
			} elseif ( '' !== $max && (float) $v > (float) $max ) {
				/* translators: 1: field name, 2: number */
				$fail = sprintf( __( '%1$s must be %2$s or less.', 'wbw-checkout-field-editor' ), $l, $max );
			}
		} elseif ( 'date' === $type ) {
			$d    = DateTimeImmutable::createFromFormat( '!Y-m-d', $v );
			$days = self::days( $f );
			$off  = array_map( 'trim', explode( ',', $f['date']['off'] ) );
			if ( ! $d || $d->format( 'Y-m-d' ) !== $v ) {
				/* translators: %s: field name */
				$fail = sprintf( __( '%s is not a valid date.', 'wbw-checkout-field-editor' ), $l );
			} elseif ( '' !== $days[0] && $v < $days[0] ) {
				/* translators: 1: field name, 2: date */
				$fail = sprintf( __( '%1$s: the earliest day is %2$s.', 'wbw-checkout-field-editor' ), $l, esc_html( self::date( $days[0] ) ) );
			} elseif ( '' !== $days[1] && $v > $days[1] ) {
				/* translators: 1: field name, 2: date */
				$fail = sprintf( __( '%1$s: the latest day is %2$s.', 'wbw-checkout-field-editor' ), $l, esc_html( self::date( $days[1] ) ) );
			} elseif ( in_array( (int) $d->format( 'w' ), $f['date']['days'], true ) || in_array( $v, $off, true ) || in_array( substr( $v, 5 ), $off, true ) ) {
				/* translators: %s: field name */
				$fail = sprintf( __( '%s: this day is not possible. Please choose another one.', 'wbw-checkout-field-editor' ), $l );
			}
		} elseif ( 'time' === $type ) {
			if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $v ) ) {
				/* translators: %s: field name */
				$fail = sprintf( __( '%s is not a valid time.', 'wbw-checkout-field-editor' ), $l );
			} elseif ( ( '' !== $min && $v < $min ) || ( '' !== $max && $v > $max ) ) {
				/* translators: 1: field name, 2: time, 3: time */
				$fail = sprintf( __( '%1$s must be between %2$s and %3$s.', 'wbw-checkout-field-editor' ), $l, '' !== $min ? $min : '00:00', '' !== $max ? $max : '23:59' );
			}
		} elseif ( is_string( $v ) && ! in_array( $type, array( 'select', 'radio', 'checkbox', 'color', 'country', 'state' ), true ) ) {
			$rule = 'none' !== $f['val']['rule'] ? $f['val']['rule'] : ( 'tel' === $type && ! $f['core'] ? 'phone' : $type );
			$len  = mb_strlen( str_replace( "\r\n", "\n", $v ) );
			$re   = self::pattern( $f );
			if ( '' !== $min && $len < $min ) {
				/* translators: 1: field name, 2: number */
				$fail = sprintf( __( '%1$s needs at least %2$s characters.', 'wbw-checkout-field-editor' ), $l, $min );
			} elseif ( '' !== $max && $len > $max ) {
				/* translators: 1: field name, 2: number */
				$fail = sprintf( __( '%1$s can have at most %2$s characters.', 'wbw-checkout-field-editor' ), $l, $max );
			} elseif ( ( 'email' === $rule && ! is_email( $v ) )
				|| ( 'phone' === $rule && ! WC_Validation::is_phone( $v ) )
				|| ( 'url' === $rule && ( ! wp_http_validate_url( $v ) && ! preg_match( '~^https?://[^\s/.]+\.[^\s]+$~i', $v ) ) )
				|| ( 'postcode' === $rule && ! WC_Validation::is_postcode( wc_format_postcode( $v, $country ), $country ) )
				|| ( '' !== $re && ! preg_match( self::regex( $re ), $v ) ) ) {
				/* translators: %s: field name */
				$fail = sprintf( __( '%s is not valid.', 'wbw-checkout-field-editor' ), $l );
			}
		}
		return $fail && '' !== $f['val']['msg'] ? $l . ': ' . esc_html( $f['val']['msg'] ) : $fail;
	}

	public static function date( $ymd ) {
		$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, wp_timezone() );
		return $d ? wp_date( wc_date_format(), $d->getTimestamp() ) : $ymd;
	}

	/** An answer as text, for emails, orders and fees. */
	public static function text( $f, $v ) {
		if ( in_array( $f['type'], array( 'select', 'radio', 'checks' ), true ) ) {
			$labels = array();
			foreach ( $f['opts'] as $o ) {
				if ( in_array( $o['v'], (array) $v, true ) ) {
					$labels[] = $o['l'];
				}
			}
			return implode( ', ', $labels );
		}
		if ( 'checkbox' === $f['type'] ) {
			return '1' === $v ? __( 'Yes', 'wbw-checkout-field-editor' ) : '';
		}
		if ( 'date' === $f['type'] && '' !== $v ) {
			return self::date( $v );
		}
		return is_array( $v ) ? '' : $v;
	}

	/* ------------------------------------------------------------ extra prices */

	/** All extra prices for the present answers: list of id, name, amount, tax. */
	public static function prices( $state ) {
		$out = array();
		$sum = (float) $state['cart'];
		foreach ( WBWCF_Fields::flat() as $id => $f ) {
			if ( $f['core'] || empty( $state['vis'][ $id ] ) ) {
				continue;
			}
			$v = $state['val'][ $id ];
			if ( '' === $v || array() === $v ) {
				continue;
			}
			$amount = 0;
			$a      = (float) $f['price']['a'];
			if ( 'fixed' === $f['price']['t'] ) {
				$amount += $a;
			} elseif ( 'percent' === $f['price']['t'] ) {
				$amount += $sum * $a / 100;
			} elseif ( 'each' === $f['price']['t'] ) {
				$amount += $a * ( 'number' === $f['type'] ? ( '' === self::check( $f, $v ) ? max( 0, (float) $v ) : 0 ) : ( is_array( $v ) ? count( $v ) : 1 ) );
			}
			foreach ( $f['opts'] as $o ) {
				if ( '' !== $o['p'] && in_array( $o['v'], (array) $v, true ) ) {
					$amount += '%' === substr( $o['p'], -1 ) ? $sum * (float) $o['p'] / 100 : (float) $o['p'];
				}
			}
			$amount = round( $amount, wc_get_price_decimals() );
			if ( 0.0 === (float) $amount ) {
				continue;
			}
			$name = '' !== $f['price']['name'] ? $f['price']['name'] : wp_strip_all_tags( $f['label'] );
			if ( '' === $f['price']['name'] && in_array( $f['type'], array( 'select', 'radio', 'checks' ), true ) ) {
				$name .= ': ' . self::text( $f, $v );
			}
			$out[] = array( 'id' => $id, 'name' => mb_strimwidth( $name, 0, 120, '…' ), 'amount' => $amount, 'tax' => (bool) $f['price']['tax'] );
		}
		return $out;
	}

	public static function has_price( $f ) {
		return ! $f['core'] && ( ( 'none' !== $f['price']['t'] && '' !== $f['price']['a'] ) || array_filter( array_column( $f['opts'], 'p' ), 'strlen' ) );
	}

	/** "(+$5.00)" for an amount or "10%". */
	public static function price_text( $p, $each = false ) {
		if ( '' === $p || ! WBWCF_Options::get( 'show_prices' ) || 0.0 === (float) $p ) {
			return '';
		}
		$sign = (float) $p < 0 ? "\u{2212}" : '+';
		$num  = '%' === substr( $p, -1 ) ? abs( (float) $p ) . '%' : html_entity_decode( wp_strip_all_tags( wc_price( abs( (float) $p ) ) ), ENT_QUOTES, 'UTF-8' );
		/* translators: %s: price */
		return '(' . ( $each ? sprintf( __( '%s each', 'wbw-checkout-field-editor' ), $sign . $num ) : $sign . $num ) . ')';
	}
}
