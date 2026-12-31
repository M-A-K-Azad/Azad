<?php
/**
 * The list of sections and fields: WooCommerce's own ones with the owner's changes, and the owner's fields.
 *
 * @package WBWCheckoutFieldEditor
 */

defined( 'ABSPATH' ) || exit;

class WBWCF_Fields {

	const OPTION = 'wbwcf_fields';

	const CORE = array( 'billing', 'shipping', 'order' );

	private static $cache = null;

	/** type => label, group. */
	public static function types() {
		return array(
			'text'     => array( __( 'Text', 'wbw-checkout-field-editor' ), 'text' ),
			'textarea' => array( __( 'Long text', 'wbw-checkout-field-editor' ), 'text' ),
			'number'   => array( __( 'Number', 'wbw-checkout-field-editor' ), 'text' ),
			'email'    => array( __( 'Email', 'wbw-checkout-field-editor' ), 'text' ),
			'tel'      => array( __( 'Phone', 'wbw-checkout-field-editor' ), 'text' ),
			'url'      => array( __( 'Web address', 'wbw-checkout-field-editor' ), 'text' ),
			'select'   => array( __( 'Drop-down', 'wbw-checkout-field-editor' ), 'choice' ),
			'radio'    => array( __( 'One of several', 'wbw-checkout-field-editor' ), 'choice' ),
			'checks'   => array( __( 'Several of several', 'wbw-checkout-field-editor' ), 'choice' ),
			'checkbox' => array( __( 'Tick box', 'wbw-checkout-field-editor' ), 'choice' ),
			'date'     => array( __( 'Date', 'wbw-checkout-field-editor' ), 'more' ),
			'time'     => array( __( 'Time', 'wbw-checkout-field-editor' ), 'more' ),
			'color'    => array( __( 'Colour', 'wbw-checkout-field-editor' ), 'more' ),
			'file'     => array( __( 'File upload', 'wbw-checkout-field-editor' ), 'more' ),
			'hidden'   => array( __( 'Hidden value', 'wbw-checkout-field-editor' ), 'more' ),
			'heading'  => array( __( 'Heading', 'wbw-checkout-field-editor' ), 'show' ),
			'note'     => array( __( 'Text to read', 'wbw-checkout-field-editor' ), 'show' ),
		);
	}

	/** Types that only show something and have no answer. */
	public static function is_show( $type ) {
		return in_array( $type, array( 'heading', 'note' ), true );
	}

	/** Hooks of the checkout where an own section can stand. */
	public static function places() {
		return array(
			'top'      => array( 'woocommerce_checkout_before_customer_details', __( 'At the top, before the address', 'wbw-checkout-field-editor' ) ),
			'billing0' => array( 'woocommerce_before_checkout_billing_form', __( 'Before the billing fields', 'wbw-checkout-field-editor' ) ),
			'billing1' => array( 'woocommerce_after_checkout_billing_form', __( 'After the billing fields', 'wbw-checkout-field-editor' ) ),
			'notes0'   => array( 'woocommerce_before_order_notes', __( 'Before the order notes', 'wbw-checkout-field-editor' ) ),
			'notes1'   => array( 'woocommerce_after_order_notes', __( 'After the order notes', 'wbw-checkout-field-editor' ) ),
			'after'    => array( 'woocommerce_checkout_after_customer_details', __( 'Own row below the address (themes with two columns move “Your order” below it)', 'wbw-checkout-field-editor' ) ),
			'payment'  => array( 'woocommerce_review_order_before_payment', __( 'After “Your order”, before the payment', 'wbw-checkout-field-editor' ) ),
		);
	}

	/** WooCommerce's fields of one section, before any change of ours. Fields that WooCommerce's settings turn off are listed as well. */
	public static function core( $section ) {
		static $done = array();
		if ( isset( $done[ $section ] ) ) {
			return $done[ $section ];
		}
		if ( 'order' === $section ) {
			$list = array(
				'order_comments' => array( 'type' => 'textarea', 'label' => __( 'Order notes', 'woocommerce' ), 'placeholder' => __( 'Notes about your order, e.g. special notes for delivery.', 'woocommerce' ), 'class' => array( 'notes' ), 'priority' => 10 ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- WooCommerce's own texts.
			);
			if ( ! apply_filters( 'woocommerce_enable_order_notes_field', 'yes' === get_option( 'woocommerce_enable_order_comments', 'yes' ) ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				$list['order_comments']['off'] = 1;
			}
		} else {
			// The list of countries asks for these fields as well (WBWCF_Block::locale), so read it without our changes and let WooCommerce build it anew.
			WBWCF_Block::$raw         = true;
			WC()->countries->locale = array();
			$list                     = WC()->countries->get_address_fields( WC()->countries->get_base_country(), $section . '_' );
			WC()->countries->locale = array();
			WBWCF_Block::$raw         = false;
			$more = array(
				'company'   => array( 'label' => __( 'Company name', 'woocommerce' ), 'class' => array( 'form-row-wide' ), 'autocomplete' => 'organization', 'priority' => 30 ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'address_2' => array( 'label' => __( 'Apartment, suite, unit, etc.', 'woocommerce' ), 'class' => array( 'form-row-wide', 'address-field' ), 'autocomplete' => 'address-line2', 'priority' => 60 ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'phone'     => array( 'label' => __( 'Phone', 'woocommerce' ), 'type' => 'tel', 'validate' => array( 'phone' ), 'class' => array( 'form-row-wide' ), 'autocomplete' => 'tel', 'priority' => 100 ), // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
			);
			foreach ( $more as $key => $f ) {
				if ( ! isset( $list[ $section . '_' . $key ] ) ) {
					$list[ $section . '_' . $key ] = $f + array( 'off' => 1 );
				}
			}
			uasort( $list, 'wc_checkout_fields_uasort_comparison' );
		}
		$done[ $section ] = $list;
		return $list;
	}

	/** Every setting of a field with its empty value. */
	public static function blank() {
		return array(
			'id'    => '',
			'core'  => 0,
			'type'  => 'text',
			'on'    => 1,
			'label' => '',
			'ph'    => '',
			'help'  => '',
			'def'   => '',
			'width' => 'full',
			'req'   => '0',
			'cls'   => '',
			'view'  => 'list',
			'opts'  => array(),
			'price' => array( 't' => 'none', 'a' => '', 'tax' => 0, 'name' => '' ),
			'val'   => array( 'rule' => 'none', 're' => '', 'msg' => '', 'min' => '', 'max' => '' ),
			'date'  => array( 'from' => '', 'to' => '', 'cut' => '', 'days' => array(), 'off' => '' ),
			'file'  => array( 'ext' => 'jpg, jpeg, png, webp, pdf', 'mb' => 5, 'max' => 1 ),
			'cond'  => self::no_cond(),
			'show'  => array( 'email' => 1, 'order' => 1, 'list' => 0 ),
			'keep'  => 0,
		);
	}

	public static function no_cond() {
		return array( 'act' => 'show', 'join' => 'all', 'rules' => array() );
	}

	private static function core_field( $id, $f, $section ) {
		$cls   = isset( $f['class'] ) ? (array) $f['class'] : array();
		$blank = self::blank();
		return array(
			'id'    => $id,
			'core'  => 1,
			'type'  => isset( $f['type'] ) ? $f['type'] : 'text',
			'on'    => empty( $f['off'] ) ? 1 : 0,
			'width' => in_array( 'form-row-first', $cls, true ) ? 'first' : ( in_array( 'form-row-last', $cls, true ) ? 'last' : 'full' ),
			'req'   => 'auto',
		) + $blank;
	}

	/** All sections with their fields, in the owner's order. Fields of WooCommerce are always there, even when an update adds one. */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$out   = array();
		foreach ( self::CORE as $id ) {
			$s    = array( 'id' => $id, 'core' => 1, 'title' => '', 'text' => '', 'place' => '', 'cond' => self::no_cond(), 'fields' => array() );
			$had  = array();
			foreach ( $saved as $one ) {
				if ( $one['id'] === $id ) {
					$s['title'] = $one['title'];
					foreach ( $one['fields'] as $f ) {
						if ( empty( $f['core'] ) || isset( self::core( $id )[ $f['id'] ] ) ) {
							if ( ! empty( $f['core'] ) ) {
								$f['type'] = self::core_field( $f['id'], self::core( $id )[ $f['id'] ], $id )['type'];
							}
							$s['fields'][]     = $f + self::blank();
							$had[ $f['id'] ] = 1;
						}
					}
				}
			}
			$prev = -1;
			foreach ( self::core( $id ) as $key => $f ) {
				if ( isset( $had[ $key ] ) ) {
					$prev = array_search( $key, array_column( $s['fields'], 'id' ), true );
				} else {
					array_splice( $s['fields'], ++$prev, 0, array( self::core_field( $key, $f, $id ) ) );
				}
			}
			$out[] = $s;
		}
		foreach ( $saved as $one ) {
			if ( empty( $one['core'] ) ) {
				foreach ( $one['fields'] as $k => $f ) {
					$one['fields'][ $k ] = $f + self::blank();
				}
				$out[] = $one;
			}
		}
		self::$cache = $out;
		return $out;
	}

	/** id => field, with 'sec' as the id of its section. */
	public static function flat() {
		$out = array();
		foreach ( self::all() as $s ) {
			foreach ( $s['fields'] as $f ) {
				$out[ $f['id'] ] = $f + array( 'sec' => $s['id'] );
			}
		}
		return $out;
	}

	/** Did the owner change the order of WooCommerce's own fields here? If not, countries keep their own order. */
	public static function reordered( $s ) {
		$now = array();
		foreach ( $s['fields'] as $f ) {
			if ( $f['core'] ) {
				$now[] = $f['id'];
			}
		}
		return array_keys( self::core( $s['id'] ) ) !== $now;
	}

	/** The standard label of WooCommerce, or the owner's. */
	public static function label( $f ) {
		if ( '' !== $f['label'] || ! $f['core'] ) {
			return $f['label'];
		}
		foreach ( self::CORE as $s ) {
			$core = self::core( $s );
			if ( isset( $core[ $f['id'] ] ) ) {
				return isset( $core[ $f['id'] ]['label'] ) ? $core[ $f['id'] ]['label'] : $f['id'];
			}
		}
		return $f['id'];
	}

	public static function flush() {
		self::$cache = null;
	}

	/* ------------------------------------------------------------ checks */

	private static function str( $a, $key, $max = 300 ) {
		return isset( $a[ $key ] ) && is_scalar( $a[ $key ] ) ? mb_substr( sanitize_text_field( (string) $a[ $key ] ), 0, $max ) : '';
	}

	/** Labels may have links and bold text, for example to the terms. */
	private static function html( $a, $key ) {
		return isset( $a[ $key ] ) && is_scalar( $a[ $key ] ) ? mb_substr( trim( wp_kses( (string) $a[ $key ], array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ), 'b' => array(), 'strong' => array(), 'i' => array(), 'em' => array(), 'br' => array() ) ) ), 0, 3000 ) : '';
	}

	private static function pick( $a, $key, $choices, $else ) {
		return isset( $a[ $key ] ) && is_scalar( $a[ $key ] ) && in_array( (string) $a[ $key ], $choices, true ) ? (string) $a[ $key ] : $else;
	}

	private static function num( $a, $key ) {
		$v = str_replace( ',', '.', self::str( $a, $key, 20 ) );
		return is_numeric( $v ) ? (string) ( 0 + $v ) : '';
	}

	/** An amount, "-5" for a discount, or "10%" where a percentage is possible. */
	public static function amount( $v, $percent = false ) {
		$v = str_replace( array( ' ', ',' ), array( '', '.' ), is_scalar( $v ) ? (string) $v : '' );
		if ( $percent && preg_match( '/^([+-]?\d*\.?\d+)%$/', $v, $m ) ) {
			return ( 0 + $m[1] ) . '%';
		}
		return is_numeric( $v ) ? (string) ( 0 + $v ) : '';
	}

	public static function sources() {
		return array( 'total', 'qty', 'product', 'category', 'shipping', 'payment', 'country', 'role', 'coupon' );
	}

	private static function cond( $in ) {
		$out = self::no_cond();
		if ( ! is_array( $in ) ) {
			return $out;
		}
		$out['act']  = self::pick( $in, 'act', array( 'show', 'hide' ), 'show' );
		$out['join'] = self::pick( $in, 'join', array( 'all', 'any' ), 'all' );
		foreach ( isset( $in['rules'] ) && is_array( $in['rules'] ) ? array_slice( $in['rules'], 0, 20 ) : array() as $r ) {
			$s = self::str( (array) $r, 's', 80 );
			if ( in_array( $s, self::sources(), true ) || preg_match( '/^f:[a-z0-9_]+$/', $s ) ) {
				$out['rules'][] = array( 's' => $s, 'o' => self::pick( (array) $r, 'o', array( 'is', 'not', 'has', 'ge', 'le', 'empty', 'filled' ), 'is' ), 'v' => self::str( (array) $r, 'v', 1000 ) );
			}
		}
		return $out;
	}

	private static function one( $in, $section, &$used ) {
		$b    = self::blank();
		$f    = $b;
		$core = in_array( $section, self::CORE, true ) ? self::core( $section ) : array();
		$id   = isset( $in['id'] ) && is_string( $in['id'] ) ? preg_replace( '/[^a-z0-9_]/', '', strtolower( $in['id'] ) ) : '';

		$f['core'] = ! empty( $in['core'] ) ? 1 : 0;
		if ( $f['core'] ) {
			if ( ! isset( $core[ $id ] ) || isset( $used[ $id ] ) ) {
				return null;
			}
			$f['type'] = isset( $core[ $id ]['type'] ) ? $core[ $id ]['type'] : 'text';
			$f['req']  = self::pick( $in, 'req', array( 'auto', '0', '1' ), 'auto' );
		} else {
			$type = isset( $in['type'] ) && is_string( $in['type'] ) ? $in['type'] : '';
			if ( ! isset( self::types()[ $type ] ) ) {
				return null;
			}
			$f['type'] = $type;
			$f['req']  = self::pick( $in, 'req', array( '0', '1' ), '0' );
			$id        = substr( $id, 0, 40 );
			if ( '' === $id || preg_match( '/^(billing|shipping|account|order)_/', $id ) ) {
				$id = trim( substr( preg_replace( '/[^a-z0-9]+/', '_', strtolower( remove_accents( wp_strip_all_tags( self::str( $in, 'label' ) ) ) ) ), 0, 40 ), '_' );
				$id = '' === $id || preg_match( '/^(billing|shipping|account|order)_/', $id ) ? 'field_' . ( $id ? $id : '1' ) : $id;
			}
			for ( $base = $id, $i = 2; isset( $used[ $id ] ); $i++ ) {
				$id = $base . '_' . $i;
			}
		}
		$used[ $id ] = 1;
		$f['id']     = $id;
		$f['on']     = empty( $in['on'] ) ? 0 : 1;
		$f['label']  = self::html( $in, 'label' );
		$f['ph']     = self::str( $in, 'ph' );
		$f['help']   = 'note' === $f['type'] && isset( $in['help'] ) && is_scalar( $in['help'] ) ? wp_kses_post( mb_substr( (string) $in['help'], 0, 5000 ) ) : self::html( $in, 'help' );
		$f['def']    = 'textarea' === $f['type'] && isset( $in['def'] ) && is_scalar( $in['def'] ) ? sanitize_textarea_field( (string) $in['def'] ) : self::str( $in, 'def', 1000 );
		$f['width']  = self::pick( $in, 'width', array( 'full', 'first', 'last' ), 'full' );
		$f['cls']    = implode( ' ', array_filter( array_map( 'sanitize_html_class', explode( ' ', self::str( $in, 'cls', 200 ) ) ) ) );
		$f['view']   = self::pick( $in, 'view', array( 'list', 'pills' ), 'list' );
		$f['keep']   = empty( $in['keep'] ) ? 0 : 1;
		$f['cond']   = self::cond( isset( $in['cond'] ) ? $in['cond'] : null );

		$seen = array();
		foreach ( isset( $in['opts'] ) && is_array( $in['opts'] ) ? array_slice( $in['opts'], 0, 300 ) : array() as $o ) {
			$o = (array) $o;
			$l = self::str( $o, 'l', 200 );
			// The value stays when the text is changed later, so conditions keep working. Lists of values are separated by commas.
			$v = self::str( $o, 'v', 100 );
			$v = trim( mb_substr( trim( preg_replace( '/[\s,]+/u', ' ', '' === $v ? $l : $v ) ), 0, 100 ) );
			if ( '' === $l ) {
				continue;
			}
			for ( $base = $v, $i = 2; isset( $seen[ $v ] ); $i++ ) {
				$v = $base . ' ' . $i;
			}
			$seen[ $v ]  = 1;
			$f['opts'][] = array( 'v' => $v, 'l' => $l, 'p' => self::amount( isset( $o['p'] ) ? $o['p'] : '', true ) );
		}

		$p          = isset( $in['price'] ) ? (array) $in['price'] : array();
		$f['price'] = array(
			't'    => $f['core'] ? 'none' : self::pick( $p, 't', array( 'none', 'fixed', 'percent', 'each' ), 'none' ),
			'a'    => self::amount( isset( $p['a'] ) ? $p['a'] : '' ),
			'tax'  => empty( $p['tax'] ) ? 0 : 1,
			'name' => self::str( $p, 'name', 100 ),
		);
		$v          = isset( $in['val'] ) ? (array) $in['val'] : array();
		$re         = isset( $v['re'] ) && is_string( $v['re'] ) ? mb_substr( trim( wp_check_invalid_utf8( $v['re'] ) ), 0, 300 ) : '';
		$time       = 'time' === $f['type'];
		$f['val']   = array(
			'rule' => self::pick( $v, 'rule', array( 'none', 'letters', 'digits', 'alnum', 'email', 'phone', 'url', 'postcode', 'regex' ), 'none' ),
			're'   => '' !== $re && WBWCF_Rules::regex_ok( $re ) ? $re : '',
			'msg'  => self::str( $v, 'msg' ),
			'min'  => $time ? self::clock( $v, 'min' ) : self::num( $v, 'min' ),
			'max'  => $time ? self::clock( $v, 'max' ) : self::num( $v, 'max' ),
		);
		$d          = isset( $in['date'] ) ? (array) $in['date'] : array();
		$f['date']  = array(
			'from' => self::num( $d, 'from' ),
			'to'   => self::num( $d, 'to' ),
			'cut'  => self::clock( $d, 'cut' ),
			'days' => array_values( array_unique( array_filter( array_map( 'intval', isset( $d['days'] ) ? (array) $d['days'] : array() ), static function ( $n ) {
				return $n >= 0 && $n < 7;
			} ) ) ),
			'off'  => implode( ', ', array_slice( preg_match_all( '/\b(?:\d{4}-)?\d{2}-\d{2}\b/', self::str( $d, 'off', 3000 ), $m ) ? $m[0] : array(), 0, 200 ) ),
		);
		$x          = isset( $in['file'] ) ? (array) $in['file'] : array();
		$ext        = isset( $x['ext'] ) && is_string( $x['ext'] ) ? array_intersect( array_filter( preg_split( '/[^a-z0-9]+/', strtolower( $x['ext'] ) ) ), WBWCF_Files::allowed() ) : array();
		$f['file']  = array(
			'ext' => $ext ? implode( ', ', array_unique( $ext ) ) : $b['file']['ext'],
			'mb'  => max( 1, min( 500, isset( $x['mb'] ) ? (int) $x['mb'] : 5 ) ),
			'max' => max( 1, min( 20, isset( $x['max'] ) ? (int) $x['max'] : 1 ) ),
		);
		$s          = isset( $in['show'] ) ? (array) $in['show'] : $b['show'];
		$f['show']  = array( 'email' => empty( $s['email'] ) ? 0 : 1, 'order' => empty( $s['order'] ) ? 0 : 1, 'list' => empty( $s['list'] ) ? 0 : 1 );
		return $f;
	}

	private static function clock( $a, $key ) {
		$v = self::str( $a, $key, 5 );
		return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $v ) ? $v : '';
	}

	/** Takes the list as an array or, from the editor, as JSON. */
	public static function sanitize( $in ) {
		if ( is_string( $in ) ) {
			$in = json_decode( $in, true );
			if ( ! is_array( $in ) ) { // A broken or cut off request must not empty the checkout.
				return get_option( self::OPTION, array() );
			}
		}
		$out  = array();
		$used = array();
		$ids  = array();
		foreach ( array_slice( is_array( $in ) ? array_values( $in ) : array(), 0, 40 ) as $n => $s ) {
			if ( ! is_array( $s ) ) {
				continue;
			}
			$id   = isset( $s['id'] ) && is_string( $s['id'] ) ? preg_replace( '/[^a-z0-9_]/', '', strtolower( $s['id'] ) ) : '';
			$core = in_array( $id, self::CORE, true );
			if ( ! $core ) {
				$id = preg_match( '/^s_[a-z0-9]{1,20}$/', $id ) ? $id : 's_' . ( $n + 1 );
			}
			while ( isset( $ids[ $id ] ) ) {
				if ( $core ) {
					continue 2;
				}
				$id = 's_' . strtolower( wp_generate_password( 6, false ) );
			}
			$ids[ $id ] = 1;
			$one        = array(
				'id'     => $id,
				'core'   => $core ? 1 : 0,
				'title'  => self::str( $s, 'title' ),
				'text'   => $core ? '' : self::html( $s, 'text' ),
				'place'  => $core ? '' : self::pick( $s, 'place', array_keys( self::places() ), 'notes1' ),
				'cond'   => $core ? self::no_cond() : self::cond( isset( $s['cond'] ) ? $s['cond'] : null ),
				'fields' => array(),
			);
			foreach ( isset( $s['fields'] ) && is_array( $s['fields'] ) ? array_slice( $s['fields'], 0, 200 ) : array() as $f ) {
				$f = is_array( $f ) ? self::one( $f, $id, $used ) : null;
				if ( $f ) {
					$one['fields'][] = $f;
				}
			}
			$out[] = $one;
		}
		self::flush();
		return $out;
	}
}
