<?php
/**
 * Shared helpers of this plugin: settings, fields, money, dates, e-mail and the coloured area on the page.
 *
 * @package WBWTA
 */

defined( 'ABSPATH' ) || exit;

class WBWTA_Kit {

	const OPTION = 'wbwta_options';

	private static $options = null;
	private static $ids     = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 11 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor' ) );
		foreach ( array( 'add', 'update', 'delete' ) as $what ) {
			add_action( $what . '_option_' . self::OPTION, array( __CLASS__, 'forget' ) );
		}
		foreach ( WBWTA_Plugin::shortcodes() as $tag => $s ) {
			add_shortcode( $tag, $s['call'] );
		}
	}

	public static function forget() {
		self::$options = null;
	}

	/* ------------------------------------------------------------ settings */

	/** Every setting with its field: key => field. */
	public static function setting_fields() {
		$out = array();
		foreach ( WBWTA_Plugin::settings() as $tab ) {
			$out += $tab['fields'];
		}
		return $out;
	}

	public static function defaults() {
		$c   = WBWTA_Plugin::colours();
		$out = array(
			'accent'      => $c[0],
			'background'  => '#ffffff',
			'text'        => '#111827',
			'delete_data' => 0,
		);
		foreach ( self::setting_fields() as $key => $f ) {
			$out[ $key ] = isset( $f['default'] ) ? $f['default'] : ( 'checks' === $f['type'] ? array() : '' );
		}
		return $out;
	}

	public static function options() {
		if ( null === self::$options ) {
			$d             = self::defaults();
			$saved         = get_option( self::OPTION, array() );
			$saved         = is_array( $saved ) ? array_intersect_key( $saved, $d ) : array();
			self::$options = array_merge( $d, $saved );
		}
		return self::$options;
	}

	/** A saved setting, for the places that build the list of settings itself. */
	public static function raw( $key, $usual ) {
		$o = get_option( self::OPTION );
		return is_array( $o ) && ! empty( $o[ $key ] ) && is_string( $o[ $key ] ) ? $o[ $key ] : $usual;
	}

	public static function opt( $key ) {
		$o = self::options();
		return isset( $o[ $key ] ) ? $o[ $key ] : '';
	}

	/* ------------------------------------------------------------ settings that several plugins share */

	public static function currency_fields( $decimals = '0' ) {
		return array(
			'currency'     => array(
				'type'    => 'text',
				'label'   => __( 'Currency sign', 'wbw-restaurant-table-reservation' ),
				'default' => '$',
				'max'     => 8,
				'class'   => 'small-text',
				'help'    => __( 'For example $, €, £, ৳ or AED.', 'wbw-restaurant-table-reservation' ),
			),
			'currency_pos' => array(
				'type'    => 'choice',
				'label'   => __( 'Place of the sign', 'wbw-restaurant-table-reservation' ),
				'default' => 'before',
				'options' => array(
					'before'       => __( 'Before: $100', 'wbw-restaurant-table-reservation' ),
					'before_space' => __( 'Before, with a space: $ 100', 'wbw-restaurant-table-reservation' ),
					'after'        => __( 'After: 100$', 'wbw-restaurant-table-reservation' ),
					'after_space'  => __( 'After, with a space: 100 $', 'wbw-restaurant-table-reservation' ),
				),
			),
			'decimals'     => array(
				'type'    => 'choice',
				'label'   => __( 'Decimals in prices', 'wbw-restaurant-table-reservation' ),
				'default' => $decimals,
				'options' => array(
					'0' => '0',
					'2' => '2',
				),
			),
		);
	}

	public static function distance_field() {
		return array(
			'type'    => 'choice',
			'label'   => __( 'Distance in', 'wbw-restaurant-table-reservation' ),
			'default' => 'km',
			'options' => array(
				'km' => __( 'Kilometres (km)', 'wbw-restaurant-table-reservation' ),
				'mi' => __( 'Miles (mi)', 'wbw-restaurant-table-reservation' ),
			),
		);
	}

	/** E-mail and privacy settings of the plugins with a form. */
	public static function mail_fields( $thanks ) {
		return array(
			'notify'      => array(
				'type'    => 'text',
				'label'   => __( 'Send new messages to', 'wbw-restaurant-table-reservation' ),
				'default' => '',
				'class'   => 'regular-text',
				'help'    => __( 'One or more e-mail addresses with commas between them. Empty: the e-mail address of this website.', 'wbw-restaurant-table-reservation' ),
				'emails'  => true,
			),
			'send_copy'   => array(
				'type'    => 'check',
				'label'   => __( 'Customer e-mail', 'wbw-restaurant-table-reservation' ),
				'text'    => __( 'Send the customer a confirmation by e-mail', 'wbw-restaurant-table-reservation' ),
				'default' => 1,
			),
			'thanks'      => array(
				'type'    => 'area',
				'label'   => __( 'Message after sending', 'wbw-restaurant-table-reservation' ),
				'default' => $thanks,
			),
			'consent'     => array(
				'type'    => 'area',
				'label'   => __( 'Consent text', 'wbw-restaurant-table-reservation' ),
				'default' => __( 'I agree that this website stores my details to answer my request.', 'wbw-restaurant-table-reservation' ),
				'help'    => __( 'Customers must tick this. Leave empty to leave it out.', 'wbw-restaurant-table-reservation' ),
			),
			'whatsapp'    => array(
				'type'  => 'text',
				'label' => __( 'WhatsApp number', 'wbw-restaurant-table-reservation' ),
				'class' => 'regular-text',
				'help'  => __( 'With country code, for example +1 555 0100. Shows a WhatsApp link by the form. Leave empty for none.', 'wbw-restaurant-table-reservation' ),
			),
			'hourly'      => array(
				'type'    => 'whole',
				'label'   => __( 'Messages per visitor per hour', 'wbw-restaurant-table-reservation' ),
				'default' => 10,
				'min'     => 1,
				'max'     => 500,
				'help'    => __( 'Stops one computer from sending very many. A hidden field also catches robots.', 'wbw-restaurant-table-reservation' ),
			),
			'keep_months' => array(
				'type'    => 'whole',
				'label'   => __( 'Delete messages after (months)', 'wbw-restaurant-table-reservation' ),
				'default' => 0,
				'min'     => 0,
				'max'     => 120,
				'help'    => __( '0 keeps them until you delete them.', 'wbw-restaurant-table-reservation' ),
			),
		);
	}

	/* ------------------------------------------------------------ values */

	/** A number from "$24,900" or "1 500,5 km", or null. */
	public static function number( $v ) {
		if ( is_int( $v ) || is_float( $v ) ) {
			return is_finite( (float) $v ) ? (float) $v : null;
		}
		if ( ! is_string( $v ) ) {
			return null;
		}
		$v = trim( preg_replace( '/[\s\x{00a0}\x{202f}\']/u', '', $v ) );
		if ( ! preg_match( '/^[^\d\-.,]{0,8}(-?[\d.,]*\d)[^\d]{0,12}$/uD', $v, $m ) ) {
			return null;
		}
		$n = $m[1];
		if ( preg_match( '/^-?\d{1,3}(,\d{3})+(\.\d+)?$/D', $n ) ) {
			$n = str_replace( ',', '', $n );
		} elseif ( preg_match( '/^-?\d{1,3}(\.\d{3}){2,}$/D', $n ) || preg_match( '/^-?\d{1,3}(\.\d{3})+,\d+$/D', $n ) ) {
			$n = str_replace( array( '.', ',' ), array( '', '.' ), $n );
		} elseif ( preg_match( '/^-?\d+,\d+$/D', $n ) ) {
			$n = str_replace( ',', '.', $n );
		}
		return is_numeric( $n ) && abs( (float) $n ) < 1e12 ? (float) $n : null;
	}

	private static function plain( $n, $places = 4 ) {
		$s = number_format( (float) $n, $places, '.', '' );
		return false === strpos( $s, '.' ) ? $s : rtrim( rtrim( $s, '0' ), '.' );
	}

	public static function date( $v ) {
		$v = is_string( $v ) ? trim( $v ) : '';
		return preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $v, $m ) && (int) $m[1] >= 1900 && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $v : '';
	}

	/**
	 * Checks one value for a field.
	 *
	 * @return string|int|array|WP_Error The clean value ('' when empty), or what is wrong.
	 */
	public static function clean( $f, $v ) {
		$type = $f['type'];
		if ( 'checks' === $type ) {
			return array_values( array_intersect( array_map( 'strval', array_keys( $f['options'] ) ), is_array( $v ) ? array_map( 'strval', array_filter( $v, 'is_scalar' ) ) : array() ) );
		}
		if ( 'check' === $type ) {
			return empty( $v ) || 'no' === $v ? 0 : 1;
		}
		if ( ! is_scalar( $v ) ) {
			$v = '';
		}
		$v = wp_check_invalid_utf8( (string) $v );
		if ( in_array( $type, array( 'area', 'lines' ), true ) ) {
			$v = sanitize_textarea_field( $v );
			if ( 'lines' === $type ) {
				$v = implode( "\n", array_filter( array_map( 'trim', preg_split( '/\R/', $v ) ), 'strlen' ) );
			}
			return mb_substr( trim( $v ), 0, isset( $f['max'] ) ? $f['max'] : 5000 );
		}
		$v   = trim( sanitize_text_field( $v ) );
		$bad = static function ( $text ) {
			return new WP_Error( 'wbwta', $text );
		};
		if ( '' === $v ) {
			return '';
		}
		switch ( $type ) {
			case 'number':
			case 'whole':
			case 'money':
				$n = self::number( $v );
				if ( null === $n ) {
					return $bad( __( 'Enter a number.', 'wbw-restaurant-table-reservation' ) );
				}
				$min = isset( $f['min'] ) ? $f['min'] : 0;
				$max = isset( $f['max'] ) ? $f['max'] : 999999999;
				if ( $n < $min || $n > $max ) {
					/* translators: 1: lowest number, 2: highest number */
					return $bad( sprintf( __( 'Enter a number from %1$s to %2$s.', 'wbw-restaurant-table-reservation' ), number_format_i18n( $min ), number_format_i18n( $max ) ) );
				}
				if ( 'whole' === $type ) {
					return (string) (int) round( $n );
				}
				return self::plain( $n, 'money' === $type ? 2 : 4 );
			case 'year':
				return ctype_digit( $v ) && $v >= 1900 && $v <= (int) gmdate( 'Y' ) + 2 ? $v : $bad( __( 'Enter a year with four digits.', 'wbw-restaurant-table-reservation' ) );
			case 'choice':
				return isset( $f['options'][ $v ] ) ? $v : self::option_by_label( $f['options'], $v, $bad( __( 'Choose one of the options.', 'wbw-restaurant-table-reservation' ) ) );
			case 'date':
				$d = self::date( $v );
				return $d ? $d : $bad( __( 'Enter a date.', 'wbw-restaurant-table-reservation' ) );
			case 'time':
				return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/D', $v ) ? $v : $bad( __( 'Enter a time, for example 09:30.', 'wbw-restaurant-table-reservation' ) );
			case 'email':
				return is_email( $v ) && strlen( $v ) < 200 ? sanitize_email( $v ) : $bad( __( 'Enter a complete e-mail address.', 'wbw-restaurant-table-reservation' ) );
			case 'tel':
				return preg_match( '/^[+\d][\d\s().\/-]{4,28}$/D', $v ) && preg_match_all( '/\d/', $v ) >= 5 ? $v : $bad( __( 'Enter a phone number with digits, for example +1 555 0100.', 'wbw-restaurant-table-reservation' ) );
			case 'url':
				$u = esc_url_raw( $v, array( 'http', 'https' ) );
				return $u && wp_parse_url( $u, PHP_URL_HOST ) ? $u : $bad( __( 'Enter a web address that starts with https://', 'wbw-restaurant-table-reservation' ) );
			case 'post':
				return ctype_digit( $v ) && get_post_type( (int) $v ) === $f['post_type'] ? $v : $bad( __( 'Choose one from the list.', 'wbw-restaurant-table-reservation' ) );
			case 'user':
				return ctype_digit( $v ) && get_userdata( (int) $v ) ? $v : $bad( __( 'Choose one from the list.', 'wbw-restaurant-table-reservation' ) );
			case 'color':
				$c = sanitize_hex_color( $v );
				return $c ? $c : $bad( __( 'Choose a colour.', 'wbw-restaurant-table-reservation' ) );
		}
		if ( isset( $f['resolve'] ) ) {
			return call_user_func( $f['resolve'], $v );
		}
		if ( ! empty( $f['upper'] ) ) {
			$v = strtoupper( $v );
		}
		if ( ! empty( $f['pattern'] ) && ! preg_match( $f['pattern'], $v ) ) {
			return $bad( isset( $f['wrong'] ) ? $f['wrong'] : __( 'This does not look right.', 'wbw-restaurant-table-reservation' ) );
		}
		return mb_substr( $v, 0, isset( $f['max'] ) ? $f['max'] : 200 );
	}

	private static function option_by_label( $options, $v, $else ) {
		foreach ( $options as $key => $label ) {
			if ( 0 === strcasecmp( (string) $label, $v ) || 0 === strcasecmp( (string) $key, $v ) ) {
				return (string) $key;
			}
		}
		return $else;
	}

	/** A value as people read it. Not escaped. */
	public static function show( $f, $v ) {
		if ( is_array( $v ) ) {
			return implode( ', ', array_map( 'strval', array_intersect_key( $f['options'], array_flip( $v ) ) ) );
		}
		if ( 'check' === $f['type'] ) {
			return $v ? __( 'Yes', 'wbw-restaurant-table-reservation' ) : __( 'No', 'wbw-restaurant-table-reservation' );
		}
		if ( '' === (string) $v ) {
			return '';
		}
		if ( isset( $f['say'] ) ) {
			return (string) call_user_func( $f['say'], $v );
		}
		switch ( $f['type'] ) {
			case 'money':
				return self::money( $v );
			case 'number':
			case 'whole':
				$places = false === strpos( (string) $v, '.' ) ? 0 : strlen( substr( strrchr( (string) $v, '.' ), 1 ) );
				return number_format_i18n( (float) $v, $places ) . ( empty( $f['unit'] ) ? '' : ' ' . $f['unit'] );
			case 'choice':
				return isset( $f['options'][ $v ] ) ? (string) $f['options'][ $v ] : (string) $v;
			case 'date':
				return self::day( $v );
			case 'time':
				return self::hour( $v );
			case 'post':
				return get_post( (int) $v ) ? self::name( (int) $v ) : __( '(deleted)', 'wbw-restaurant-table-reservation' );
			case 'user':
				$u = get_userdata( (int) $v );
				return $u ? $u->display_name : __( '(deleted)', 'wbw-restaurant-table-reservation' );
		}
		return (string) $v;
	}

	/** The title of a post as plain text. */
	public static function name( $id ) {
		return html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' );
	}

	public static function money( $n ) {
		$s   = number_format_i18n( abs( (float) $n ), (int) self::opt( 'decimals' ) );
		$c   = (string) self::opt( 'currency' );
		$out = array(
			'before'       => $c . $s,
			'before_space' => $c . "\xc2\xa0" . $s,
			'after'        => $s . $c,
			'after_space'  => $s . "\xc2\xa0" . $c,
		);
		$p   = self::opt( 'currency_pos' );
		return ( (float) $n < 0 ? '−' : '' ) . ( isset( $out[ $p ] ) ? $out[ $p ] : $out['before'] );
	}

	/** 2026-05-04 in the date format of the website. */
	public static function day( $date, $format = '' ) {
		$t = self::date( $date ) ? strtotime( $date . ' 12:00:00 UTC' ) : false;
		return $t ? wp_date( $format ? $format : get_option( 'date_format' ), $t, new DateTimeZone( 'UTC' ) ) : (string) $date;
	}

	public static function hour( $time ) {
		$t = strtotime( '2000-01-01 ' . $time . ' UTC' );
		return $t ? wp_date( get_option( 'time_format' ), $t, new DateTimeZone( 'UTC' ) ) : (string) $time;
	}

	public static function today() {
		return wp_date( 'Y-m-d' );
	}

	/** Days from today to a date; negative when it has passed. */
	public static function days_to( $date ) {
		return (int) round( ( strtotime( $date . ' 00:00:00 UTC' ) - strtotime( self::today() . ' 00:00:00 UTC' ) ) / DAY_IN_SECONDS );
	}

	/** The same day some months later; 31 January + 1 month is the last day of February. */
	public static function add_months( $date, $months ) {
		$d    = new DateTime( $date . ' 00:00:00', new DateTimeZone( 'UTC' ) );
		$day  = (int) $d->format( 'j' );
		$d->modify( 'first day of this month' )->modify( ( $months >= 0 ? '+' : '' ) . (int) $months . ' months' );
		$last = (int) $d->format( 't' );
		return $d->format( 'Y-m-' ) . sprintf( '%02d', min( $day, $last ) );
	}

	/* ------------------------------------------------------------ fields */

	/** Label, control, help and room for a message. Used in the dashboard and on the page. */
	public static function field( $key, $f, $value = '', $group = 'wbwta', $wrong = '' ) {
		$value = isset( $f['say'] ) && '' !== $value ? self::show( $f, $value ) : $value;
		$dom   = $group . '-' . $key . '-' . ( ++self::$ids );
		$name = $group . '[' . $key . ']';
		$need = ! empty( $f['required'] );
		$by   = array();
		if ( ! empty( $f['help'] ) ) {
			$by[] = $dom . '-h';
		}
		$by[]  = $dom . '-e';
		$attr  = ' id="' . esc_attr( $dom ) . '" aria-describedby="' . esc_attr( implode( ' ', $by ) ) . '"' . ( $need ? ' required aria-required="true"' : '' ) . ( $wrong ? ' aria-invalid="true"' : '' );
		$attr .= empty( $f['data'] ) ? '' : ' data-k="' . esc_attr( $f['data'] ) . '"';
		$n     = ' name="' . esc_attr( $name ) . '"';
		$wide  = in_array( $f['type'], array( 'area', 'lines', 'checks', 'file' ), true ) || ! empty( $f['wide'] );
		$note  = $need ? ' <span class="wbwta-need">' . esc_html__( 'required', 'wbw-restaurant-table-reservation' ) . '</span>' : '';
		$unit  = 'money' === $f['type'] ? self::opt( 'currency' ) : ( empty( $f['unit'] ) ? '' : $f['unit'] );
		$out   = '<div class="wbwta-f' . ( $wide ? ' wbwta-wide' : '' ) . ' wbwta-is-' . esc_attr( $f['type'] ) . '" data-field="' . esc_attr( $key ) . '">';
		$label = '<label for="' . esc_attr( $dom ) . '">' . esc_html( $f['label'] ) . ( '' !== (string) $unit ? ' <span class="wbwta-unit">(' . ( 'money' === $f['type'] ? '<span class="wbwta-cur">' . esc_html( $unit ) . '</span>' . ( empty( $f['per'] ) ? '' : ' ' . esc_html( $f['per'] ) ) : esc_html( $unit ) ) . ')</span>' : '' ) . $note . '</label>';
		switch ( $f['type'] ) {
			case 'check':
				$label = '';
				$out  .= '<label class="wbwta-tick"><input type="checkbox"' . $attr . $n . ' value="1"' . checked( ! empty( $value ), true, false ) . '> <span>' . esc_html( isset( $f['text'] ) ? $f['text'] : $f['label'] ) . $note . '</span></label>';
				break;
			case 'checks':
				$label = '';
				$out  .= '<fieldset><legend>' . esc_html( $f['label'] ) . '</legend><div class="wbwta-ticks">';
				foreach ( $f['options'] as $v => $text ) {
					$out .= '<label class="wbwta-tick"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $v ) . '"' . checked( in_array( (string) $v, array_map( 'strval', (array) $value ), true ), true, false ) . '> <span>' . esc_html( $text ) . '</span></label>';
				}
				$out .= '</div></fieldset>';
				break;
			case 'area':
			case 'lines':
				$control = '<textarea' . $attr . $n . ' rows="' . (int) ( isset( $f['rows'] ) ? $f['rows'] : 4 ) . '" maxlength="' . (int) ( isset( $f['max'] ) ? $f['max'] : 5000 ) . '">' . esc_textarea( $value ) . '</textarea>';
				break;
			case 'choice':
			case 'post':
			case 'user':
				$list    = 'choice' === $f['type'] ? $f['options'] : ( 'post' === $f['type'] ? self::posts( $f['post_type'], isset( $f['author'] ) ? $f['author'] : 0 ) : self::staff() );
				$control = '<select' . $attr . $n . '>';
				if ( ! isset( $f['empty'] ) || false !== $f['empty'] ) {
					$control .= '<option value="">' . esc_html( isset( $f['empty'] ) ? $f['empty'] : __( 'Choose…', 'wbw-restaurant-table-reservation' ) ) . '</option>';
				}
				if ( '' !== (string) $value && ! isset( $list[ $value ] ) && 'choice' !== $f['type'] ) {
					$list = array( $value => self::show( $f, $value ) ) + $list;
				}
				foreach ( $list as $v => $text ) {
					$control .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $value, (string) $v, false ) . '>' . esc_html( $text ) . '</option>';
				}
				$control .= '</select>';
				break;
			case 'file':
				$control = '<input type="file"' . $attr . ' name="' . esc_attr( $group . '_' . $key ) . '[]"' . ( ! empty( $f['many'] ) ? ' multiple' : '' ) . ' accept="' . esc_attr( implode( ',', array_map( static function ( $e ) { return '.' . $e; }, self::file_types( $f ) ) ) ) . '">'; // phpcs:ignore
				break;
			default:
				$types   = array( 'date' => 'date', 'time' => 'time', 'email' => 'email', 'tel' => 'tel', 'url' => 'url' );
				$auto    = array( 'email' => 'email', 'tel' => 'tel' );
				$control = '<input type="' . ( isset( $types[ $f['type'] ] ) ? $types[ $f['type'] ] : ( empty( $f['secret'] ) ? 'text' : 'password' ) ) . '"' . $attr . $n . ' value="' . esc_attr( $value ) . '"';
				if ( in_array( $f['type'], array( 'number', 'money' ), true ) ) {
					$control .= ' inputmode="decimal"';
				} elseif ( in_array( $f['type'], array( 'whole', 'year' ), true ) ) {
					$control .= ' inputmode="numeric"';
				} elseif ( 'text' === $f['type'] ) {
					$control .= ' maxlength="' . (int) ( isset( $f['max'] ) ? $f['max'] : 200 ) . '"';
				}
				foreach ( array( 'min', 'max' ) as $edge ) {
					if ( 'date' === $f['type'] && ! empty( $f[ $edge ] ) ) {
						$control .= ' ' . $edge . '="' . esc_attr( $f[ $edge ] ) . '"';
					}
				}
				$control .= ' autocomplete="' . esc_attr( isset( $f['auto'] ) ? $f['auto'] : ( isset( $auto[ $f['type'] ] ) && ! is_admin() ? $auto[ $f['type'] ] : ( empty( $f['secret'] ) ? 'off' : 'new-password' ) ) ) . '"';
				if ( ! empty( $f['suggest'] ) ) {
					$control .= ' list="' . esc_attr( $dom ) . '-l"';
				}
				$control .= '>';
				if ( ! empty( $f['suggest'] ) ) {
					$control .= '<datalist id="' . esc_attr( $dom ) . '-l">';
					foreach ( $f['suggest'] as $v ) {
						$control .= '<option value="' . esc_attr( $v ) . '"></option>';
					}
					$control .= '</datalist>';
				}
		}
		$out .= $label . ( isset( $control ) ? $control : '' );
		if ( ! empty( $f['help'] ) ) {
			$out .= '<p class="wbwta-help" id="' . esc_attr( $dom ) . '-h">' . esc_html( $f['help'] ) . '</p>';
		}
		return $out . '<p class="wbwta-err" id="' . esc_attr( $dom ) . '-e"' . ( $wrong ? '' : ' hidden' ) . '>' . esc_html( $wrong ) . '</p></div>';
	}

	public static function file_types( $f ) {
		return isset( $f['types'] ) ? $f['types'] : array( 'jpg', 'jpeg', 'png', 'webp', 'pdf' );
	}

	/** Published entries for a drop-down: id => name. */
	public static function posts( $type, $author = 0 ) {
		$out = array();
		foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => 1000, 'orderby' => 'title', 'order' => 'ASC', 'author' => $author ? $author : '' ) ) as $p ) {
			$out[ $p->ID ] = html_entity_decode( wp_strip_all_tags( $p->post_title ), ENT_QUOTES, 'UTF-8' );
		}
		return $out;
	}

	/** People who can work with entries: id => name. */
	public static function staff() {
		$out = array();
		foreach ( get_users( array( 'capability' => array( 'edit_others_posts' ), 'number' => 200, 'orderby' => 'display_name', 'fields' => array( 'ID', 'display_name' ) ) ) as $u ) {
			$out[ $u->ID ] = $u->display_name;
		}
		return $out;
	}

	/* ------------------------------------------------------------ on the page */

	public static function register() {
		wp_register_style( 'wbwta', WBWTA_URL . 'assets/front.css', array(), WBWTA_VERSION );
		wp_register_script( 'wbwta', WBWTA_URL . 'assets/front.js', array(), WBWTA_VERSION, true );
		if ( file_exists( WBWTA_DIR . 'assets/calc.js' ) ) {
			wp_register_script( 'wbwta-calc', WBWTA_URL . 'assets/calc.js', array( 'wbwta' ), WBWTA_VERSION, true );
		}
		if ( file_exists( WBWTA_DIR . 'assets/app.css' ) ) {
			wp_register_style( 'wbwta-app', WBWTA_URL . 'assets/app.css', array( 'wbwta' ), WBWTA_VERSION );
		}
		if ( file_exists( WBWTA_DIR . 'assets/app.js' ) ) {
			wp_register_script( 'wbwta-app', WBWTA_URL . 'assets/app.js', file_exists( WBWTA_DIR . 'assets/calc.js' ) ? array( 'wbwta-calc' ) : array( 'wbwta' ), WBWTA_VERSION, true );
		}
		wp_register_script( 'wbwta-block', WBWTA_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor' ), WBWTA_VERSION, true );
		foreach ( WBWTA_Plugin::shortcodes() as $tag => $s ) {
			register_block_type(
				self::block_name( $tag ),
				array(
					'api_version'     => 3,
					'title'           => $s['title'],
					'category'        => 'widgets',
					'editor_script'   => 'wbwta-block',
					'attributes'      => array_fill_keys( array_keys( $s['atts'] ), array( 'type' => 'string', 'default' => '' ) ),
					'supports'        => array(
						'html'  => false,
						'align' => array( 'wide', 'full' ),
					),
					'render_callback' => static function ( $atts ) use ( $s ) {
						$atts = array_filter( array_intersect_key( (array) $atts, $s['atts'] ), 'strlen' );
						return '<div ' . get_block_wrapper_attributes() . '>' . call_user_func( $s['call'], $atts ) . '</div>';
					},
				)
			);
		}
	}

	public static function block_name( $tag ) {
		return 'wbw/' . str_replace( '_', '-', preg_replace( '/^wbw_/', '', $tag ) );
	}

	public static function editor() {
		$out = array();
		foreach ( WBWTA_Plugin::shortcodes() as $tag => $s ) {
			$atts = array();
			foreach ( $s['atts'] as $key => $a ) {
				$options = array();
				foreach ( isset( $a[2] ) ? $a[2] : array() as $v => $label ) {
					$options[] = array( 'value' => (string) $v, 'label' => (string) $label );
				}
				$atts[] = array( 'key' => $key, 'label' => $a[0], 'help' => $a[1], 'options' => $options );
			}
			$out[] = array( 'name' => self::block_name( $tag ), 'title' => $s['title'], 'about' => $s['about'], 'icon' => isset( $s['icon'] ) ? $s['icon'] : 'car', 'words' => isset( $s['words'] ) ? $s['words'] : array( 'car', 'vehicle' ), 'atts' => $atts );
		}
		wp_localize_script(
			'wbwta-block',
			'WBWTA_BLOCK',
			array(
				'blocks' => $out,
				'panel'  => __( 'Options', 'wbw-restaurant-table-reservation' ),
				'usual'  => __( 'Use your settings', 'wbw-restaurant-table-reservation' ),
				'note'   => __( 'It appears here on the page. Change it in the block sidebar and in the plugin settings.', 'wbw-restaurant-table-reservation' ),
			)
		);
	}

	public static function light( $hex ) {
		$hex   = 4 === strlen( $hex ) ? '#' . preg_replace( '/([0-9a-f])/i', '$1$1', substr( $hex, 1 ) ) : $hex;
		$light = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
			$c      = hexdec( substr( $hex, 1 + $i * 2, 2 ) ) / 255;
			$light += $w * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
		}
		return $light;
	}

	/** Opens the plugin's own area, with the chosen colours. */
	public static function open( $class = '', $data = array() ) {
		wp_enqueue_style( 'wbwta' );
		wp_enqueue_script( 'wbwta' );
		foreach ( array( 'style', 'script' ) as $kind ) {
			if ( call_user_func( 'wp_' . $kind . '_is', 'wbwta-app', 'registered' ) ) {
				call_user_func( 'wp_enqueue_' . $kind, 'wbwta-app' );
			}
		}
		if ( ! wp_scripts()->get_data( 'wbwta', 'data' ) ) {
			wp_localize_script(
				'wbwta',
				'WBWTA',
				array(
					'ajax'     => admin_url( 'admin-ajax.php' ),
					'failed'   => __( 'This could not be sent. Check your connection and try again.', 'wbw-restaurant-table-reservation' ),
					'sending'  => __( 'Sending…', 'wbw-restaurant-table-reservation' ),
					'needed'   => __( 'Please fill this in.', 'wbw-restaurant-table-reservation' ),
					'tick'     => __( 'Please tick this.', 'wbw-restaurant-table-reservation' ),
					'delete'   => __( 'Delete this for good?', 'wbw-restaurant-table-reservation' ),
					'currency' => (string) self::opt( 'currency' ),
					'place'    => (string) self::opt( 'currency_pos' ),
					'decimals' => (int) self::opt( 'decimals' ),
					'locale'   => str_replace( '_', '-', get_locale() ),
					'text'     => method_exists( 'WBWTA_Plugin', 'js_text' ) ? WBWTA_Plugin::js_text() : new stdClass(),
				)
			);
		}
		$o     = self::options();
		$style = sprintf( '--wbwta-a:%s;--wbwta-ai:%s;--wbwta-bg:%s;--wbwta-t:%s', $o['accent'], self::light( $o['accent'] ) > 0.179 ? '#000000' : '#ffffff', $o['background'], $o['text'] ) . ( self::light( $o['background'] ) < 0.18 ? ';--wbwta-bad:#ff9d94;--wbwta-good:#86efac' : '' );
		$more  = '';
		foreach ( $data as $key => $v ) {
			$more .= ' data-' . $key . '="' . esc_attr( is_scalar( $v ) ? $v : wp_json_encode( $v ) ) . '"';
		}
		return '<div class="wbwta ' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '"' . $more . '><div class="wbwta-in">';
	}

	public static function close() {
		return '</div></div>';
	}

	/** The title of a shortcode: its own, the one in the settings, or none. */
	public static function title( $own, $usual ) {
		$own = trim( (string) $own );
		$t   = 'none' === strtolower( $own ) ? '' : ( '' !== $own ? $own : (string) $usual );
		return '' === $t ? '' : '<h2 class="wbwta-title">' . esc_html( $t ) . '</h2>';
	}

	/** A message that only people who can edit see. */
	public static function hint( $text ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}
		wp_enqueue_style( 'wbwta' );
		return '<p class="wbwta-hint">' . esc_html( $text ) . ' <small>' . esc_html__( '(Visitors do not see this message.)', 'wbw-restaurant-table-reservation' ) . '</small></p>';
	}

	public static function yes( $value, $default = false ) {
		$value = strtolower( trim( (string) $value ) );
		if ( in_array( $value, array( 'yes', '1', 'true', 'on' ), true ) ) {
			return true;
		}
		return in_array( $value, array( 'no', '0', 'false', 'off' ), true ) ? false : (bool) $default;
	}

	public static function get( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading only: what to show.
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) ) : '';
	}

	/** The address of the page that is being shown, without this plugin's own parts. */
	public static function address() {
		$id = get_queried_object_id();
		if ( is_singular() && $id ) {
			return get_permalink( $id );
		}
		$keys = array();
		foreach ( array_keys( $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 0 === strpos( (string) $key, 'wbwta' ) ) {
				$keys[] = $key;
			}
		}
		return esc_url_raw( remove_query_arg( $keys ) );
	}

	/** The hidden fields that a GET form needs on addresses such as ?page_id=12. */
	public static function query_fields( $address ) {
		$query = array();
		wp_parse_str( (string) wp_parse_url( $address, PHP_URL_QUERY ), $query );
		$out = '';
		foreach ( $query as $key => $value ) {
			if ( is_scalar( $value ) ) {
				$out .= '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
			}
		}
		return $out;
	}

	/** Name and value pairs. $rows: label => text (not escaped). */
	public static function facts( $rows, $class = '' ) {
		$out = '';
		foreach ( $rows as $label => $text ) {
			if ( '' !== (string) $text ) {
				$out .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . nl2br( esc_html( $text ) ) . '</dd></div>';
			}
		}
		return $out ? '<dl class="wbwta-facts ' . esc_attr( $class ) . '">' . $out . '</dl>' : '';
	}

	/** A table. $rows: lists of cells; a cell is text, or array( 'html' => … ) that is already escaped. */
	public static function table( $heads, $rows, $caption = '', $foot = array() ) {
		$cell = static function ( $c, $tag, $head = '' ) {
			$html = is_array( $c ) ? $c['html'] : esc_html( $c );
			return '<' . $tag . ( $head ? ' data-label="' . esc_attr( $head ) . '"' : '' ) . '>' . $html . '</' . strtok( $tag, ' ' ) . '>';
		};
		$out  = '<div class="wbwta-scroll"><table>' . ( $caption ? '<caption>' . esc_html( $caption ) . '</caption>' : '' ) . '<thead><tr>';
		foreach ( $heads as $h ) {
			$out .= '<th scope="col">' . esc_html( $h ) . '</th>';
		}
		$out .= '</tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$out .= '<tr>';
			foreach ( array_values( $row ) as $i => $c ) {
				$out .= $cell( $c, 'td', isset( $heads[ $i ] ) ? $heads[ $i ] : '' );
			}
			$out .= '</tr>';
		}
		$out .= '</tbody>';
		if ( $foot ) {
			$out .= '<tfoot><tr>';
			foreach ( $foot as $c ) {
				$out .= $cell( $c, 'td' );
			}
			$out .= '</tr></tfoot>';
		}
		return $out . '</table></div>';
	}

	public static function badge( $text, $tone = '' ) {
		return '<span class="wbwta-badge' . ( $tone ? ' is-' . esc_attr( $tone ) : '' ) . '">' . esc_html( $text ) . '</span>';
	}

	public static function print_button( $label = '' ) {
		return '<button type="button" class="wbwta-btn is-quiet" data-wbwta-print>' . esc_html( $label ? $label : __( 'Print', 'wbw-restaurant-table-reservation' ) ) . '</button>';
	}

	/** A plain drawing for an entry without a picture: the plugin's own, or a car. */
	public static function car() {
		if ( method_exists( 'WBWTA_Plugin', 'drawing' ) ) {
			return WBWTA_Plugin::drawing();
		}
		return '<svg class="wbwta-car" viewBox="0 0 120 60" aria-hidden="true" focusable="false"><path d="M10 40v-9c0-3 2-5 5-6l15-3 12-10c2-2 4-3 7-3h22c4 0 6 1 9 4l9 9 14 3c5 1 7 4 7 8v7" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/><path d="M10 40h11m18 0h42m18 0h11M36 22h50M61 10v12" fill="none" stroke="currentColor" stroke-width="3"/><circle cx="30" cy="41" r="8" fill="none" stroke="currentColor" stroke-width="3"/><circle cx="90" cy="41" r="8" fill="none" stroke="currentColor" stroke-width="3"/></svg>';
	}

	public static function whatsapp( $text ) {
		$n = preg_replace( '/\D/', '', (string) self::opt( 'whatsapp' ) );
		return $n ? '<a class="wbwta-btn is-quiet" target="_blank" rel="noopener nofollow" href="' . esc_url( 'https://wa.me/' . $n . '?text=' . rawurlencode( $text ) ) . '">' . esc_html__( 'Ask on WhatsApp', 'wbw-restaurant-table-reservation' ) . '</a>' : '';
	}

	/* ------------------------------------------------------------ e-mail */

	/** The people who get new messages. */
	public static function team() {
		$list = array_filter( array_map( 'trim', explode( ',', (string) self::opt( 'notify' ) ) ), 'is_email' );
		return $list ? array_values( $list ) : array( get_option( 'admin_email' ) );
	}

	/** A plain-text e-mail. {words} in the subject and the text are replaced. */
	public static function mail( $to, $subject, $body, $words = array(), $reply = '' ) {
		$words += array(
			'site' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
			'url'  => home_url( '/' ),
		);
		$from   = array();
		foreach ( array_keys( $words ) as $w ) {
			$from[] = '{' . $w . '}';
		}
		$to      = array_filter( (array) $to, 'is_email' );
		$subject = trim( preg_replace( '/[\r\n]+/', ' ', str_replace( $from, array_values( $words ), $subject ) ) );
		$body    = str_replace( $from, array_values( $words ), $body );
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		if ( $reply && is_email( $reply ) ) {
			$headers[] = 'Reply-To: ' . $reply;
		}
		return $to ? wp_mail( $to, $subject, $body, $headers ) : false;
	}

	/** Label: value lines for an e-mail. */
	public static function lines( $rows ) {
		$out = '';
		foreach ( $rows as $label => $text ) {
			$out .= '' === (string) $text ? '' : $label . ': ' . $text . "\n";
		}
		return $out;
	}

	/* ------------------------------------------------------------ one at a time */

	/** Takes a lock so that two people cannot take the same place at the same moment. */
	public static function lock( $name ) {
		global $wpdb;
		$key = 'wbwta_lock_' . md5( $name );
		for ( $i = 0; $i < 40; $i++ ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery -- option_name is unique, so only one INSERT succeeds.
			$old = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key ) );
			if ( $old && $old < time() - 20 ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $key, (string) $old ) );
				$old = 0;
			}
			if ( ! $old ) {
				$quiet = $wpdb->suppress_errors( true );
				$done  = $wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $key, (string) time() ) );
				$wpdb->suppress_errors( $quiet );
				if ( $done ) {
					return $key;
				}
			}
			// phpcs:enable
			usleep( 100000 );
		}
		return '';
	}

	public static function unlock( $key ) {
		global $wpdb;
		if ( $key ) {
			$wpdb->delete( $wpdb->options, array( 'option_name' => $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}
}
