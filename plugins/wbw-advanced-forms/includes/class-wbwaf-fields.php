<?php
/**
 * The fields of a form: what they accept, when they are shown, and what may be sent.
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

class WBWAF_Fields {

	/** Types of files that can be allowed, by the name in the settings. Nothing that a browser or a server could run. */
	const FILES = array(
		'images'    => array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'avif' ),
		'documents' => array( 'pdf', 'doc', 'docx', 'odt', 'rtf', 'txt' ),
		'sheets'    => array( 'xls', 'xlsx', 'ods', 'csv' ),
		'slides'    => array( 'ppt', 'pptx', 'odp' ),
		'audio'     => array( 'mp3', 'm4a', 'wav', 'ogg' ),
		'video'     => array( 'mp4', 'mov', 'webm' ),
		'archives'  => array( 'zip' ),
	);

	public static function types() {
		return array(
			'text'     => __( 'Text', 'wbw-advanced-forms' ),
			'email'    => __( 'E-mail', 'wbw-advanced-forms' ),
			'tel'      => __( 'Phone', 'wbw-advanced-forms' ),
			'textarea' => __( 'Long text', 'wbw-advanced-forms' ),
			'number'   => __( 'Number', 'wbw-advanced-forms' ),
			'range'    => __( 'Slider', 'wbw-advanced-forms' ),
			'url'      => __( 'Web address', 'wbw-advanced-forms' ),
			'select'   => __( 'Drop-down', 'wbw-advanced-forms' ),
			'radio'    => __( 'One of several', 'wbw-advanced-forms' ),
			'checks'   => __( 'Several checkboxes', 'wbw-advanced-forms' ),
			'accept'   => __( 'Consent checkbox', 'wbw-advanced-forms' ),
			'rating'   => __( 'Star rating', 'wbw-advanced-forms' ),
			'date'     => __( 'Date', 'wbw-advanced-forms' ),
			'time'     => __( 'Time', 'wbw-advanced-forms' ),
			'file'     => __( 'File upload', 'wbw-advanced-forms' ),
			'hidden'   => __( 'Hidden field', 'wbw-advanced-forms' ),
			'info'     => __( 'Text between the fields', 'wbw-advanced-forms' ),
			'step'     => __( 'New step', 'wbw-advanced-forms' ),
		);
	}

	/** Messages for the browser and the server. */
	public static function texts() {
		return array(
			'need'    => __( 'Please fill in this field.', 'wbw-advanced-forms' ),
			'accept'  => __( 'Please tick this box to go on.', 'wbw-advanced-forms' ),
			'choose'  => __( 'Please choose an answer.', 'wbw-advanced-forms' ),
			'email'   => __( 'Please enter a complete e-mail address, such as name@example.com.', 'wbw-advanced-forms' ),
			'url'     => __( 'Please enter a complete web address, such as https://example.com.', 'wbw-advanced-forms' ),
			'tel'     => __( 'Please enter a phone number with digits only. Spaces, +, - and brackets are fine.', 'wbw-advanced-forms' ),
			'number'  => __( 'Please enter a number.', 'wbw-advanced-forms' ),
			/* translators: %s: smallest value */
			'min'     => __( 'The smallest value is %s.', 'wbw-advanced-forms' ),
			/* translators: %s: largest value */
			'max'     => __( 'The largest value is %s.', 'wbw-advanced-forms' ),
			/* translators: %s: date or time */
			'from'    => __( 'Please choose %s or later.', 'wbw-advanced-forms' ),
			/* translators: %s: date or time */
			'till'    => __( 'Please choose %s or earlier.', 'wbw-advanced-forms' ),
			/* translators: %s: number of characters */
			'short'   => __( 'Please write at least %s characters.', 'wbw-advanced-forms' ),
			/* translators: %s: number of characters */
			'long'    => __( 'Please write no more than %s characters.', 'wbw-advanced-forms' ),
			'pattern' => __( 'This does not have the right form.', 'wbw-advanced-forms' ),
			'date'    => __( 'Please choose a date.', 'wbw-advanced-forms' ),
			'day'     => __( 'This day of the week is not possible. Please choose another date.', 'wbw-advanced-forms' ),
			'time'    => __( 'Please choose a time.', 'wbw-advanced-forms' ),
			/* translators: %s: number of answers */
			'few'     => __( 'Please choose at least %s.', 'wbw-advanced-forms' ),
			/* translators: %s: number of answers */
			'many'    => __( 'Please choose no more than %s.', 'wbw-advanced-forms' ),
			'file'    => __( 'This type of file is not accepted.', 'wbw-advanced-forms' ),
			/* translators: %s: size in MB */
			'big'     => __( 'The file is too large. The limit is %s MB.', 'wbw-advanced-forms' ),
			/* translators: %s: number of files */
			'files'   => __( 'Please choose no more than %s files.', 'wbw-advanced-forms' ),
			'upload'  => __( 'The file could not be uploaded. Please try again.', 'wbw-advanced-forms' ),
			'check'   => __( 'Please check the marked fields.', 'wbw-advanced-forms' ),
			'failed'  => __( 'Your message could not be sent. Please check your connection and try again.', 'wbw-advanced-forms' ),
			'human'   => __( 'Please confirm that you are a person.', 'wbw-advanced-forms' ),
			'answer'  => __( 'The answer is not right. Please try again.', 'wbw-advanced-forms' ),
			/* translators: 1: number of this step, 2: number of all steps */
			'step'    => __( 'Step %1$s of %2$s', 'wbw-advanced-forms' ),
			'close'   => __( 'Close', 'wbw-advanced-forms' ),
		);
	}

	/** A name that is safe in HTML, e-mails and CSV. */
	public static function key( $f ) {
		$k = is_scalar( $f['key'] ?? null ) ? preg_replace( '/[^a-z0-9_]/', '', strtolower( str_replace( array( ' ', '-' ), '_', $f['key'] ) ) ) : '';
		return '' !== $k ? $k : 'f_' . preg_replace( '/\W/', '', (string) ( $f['_id'] ?? '' ) );
	}

	/** The fields of a widget. Every one has a key of its own, also when the owner used a name twice. */
	public static function all( $s ) {
		$out  = array();
		$seen = array();
		foreach ( is_array( $s['fields'] ?? null ) ? $s['fields'] : array() as $f ) {
			$f['type'] = isset( self::types()[ $f['type'] ?? '' ] ) ? $f['type'] : 'text';
			$k         = self::key( $f );
			$n         = 1;
			while ( isset( $seen[ $k ] ) ) {
				$k = self::key( $f ) . '_' . ( ++$n );
			}
			$seen[ $k ] = 1;
			$f['key']   = $k;
			$out[]      = $f;
		}
		return $out;
	}

	public static function label( $f ) {
		$l = trim( wp_strip_all_tags( (string) ( $f['label'] ?? '' ) ) );
		return '' !== $l ? $l : trim( wp_strip_all_tags( (string) ( $f['hint'] ?? '' ) ) );
	}

	/** Lines of a list: "Text" or "value | Text". */
	public static function options( $f ) {
		$out = array();
		foreach ( preg_split( '/\R/', (string) ( $f['options'] ?? '' ) ) as $l ) {
			if ( '' === trim( $l ) ) {
				continue;
			}
			$p                 = explode( '|', $l, 2 );
			$out[ trim( $p[0] ) ] = trim( $p[1] ?? $p[0] );
		}
		return $out;
	}

	/** Fields with an answer. */
	public static function has_value( $f ) {
		return ! in_array( $f['type'] ?? '', array( 'info', 'step' ), true );
	}

	/** Endings of files that a field accepts. */
	public static function endings( $f ) {
		$out = array();
		foreach ( is_array( $f['files'] ?? null ) && $f['files'] ? $f['files'] : array( 'images', 'documents' ) as $g ) {
			$out = array_merge( $out, self::FILES[ $g ] ?? array() );
		}
		return array_values( array_unique( $out ) );
	}

	/** Largest file of a field in MB. The server has a limit too. */
	public static function mb( $f ) {
		return max( 0.1, min( (float) ( $f['mb'] ?? 0 ) ? (float) $f['mb'] : 5, floor( wp_max_upload_size() / 104857.6 ) / 10 ) );
	}

	/** Date in the settings: a day, "today" or "+14". */
	public static function day( $v ) {
		$v = strtolower( trim( (string) $v ) );
		if ( '' === $v ) {
			return '';
		}
		$now = new DateTimeImmutable( 'now', wp_timezone() );
		if ( 'today' === $v ) {
			return $now->format( 'Y-m-d' );
		}
		if ( preg_match( '/^([+-])\s*(\d{1,4})$/', $v, $m ) ) {
			return $now->modify( $m[1] . $m[2] . ' days' )->format( 'Y-m-d' );
		}
		return preg_match( '/^\d{4}-\d\d-\d\d$/', $v ) ? $v : '';
	}

	/** Conditions of a field, ready for the browser and for shown(). */
	public static function rules( $f ) {
		if ( 'yes' !== ( $f['cond'] ?? '' ) ) {
			return null;
		}
		$r = array();
		foreach ( array( 1, 2, 3 ) as $n ) {
			$k = self::key( array( 'key' => $f[ 'if' . $n ] ?? '' ) );
			if ( 'f_' !== $k ) {
				$r[] = array( $k, (string) ( $f[ 'op' . $n ] ?? 'is' ), trim( (string) ( $f[ 'val' . $n ] ?? '' ) ) );
			}
		}
		return $r ? array( 'show' => 'hide' === ( $f['cond_do'] ?? '' ) ? 0 : 1, 'any' => 'any' === ( $f['cond_all'] ?? '' ) ? 1 : 0, 'r' => $r ) : null;
	}

	private static function test( $rule, $values ) {
		list( , $op, $want ) = $rule;
		$have = $values[ $rule[0] ] ?? '';
		$list = array_map( 'strtolower', array_map( 'strval', is_array( $have ) ? $have : array( $have ) ) );
		$list = array_values( array_filter( $list, 'strlen' ) );
		$want = strtolower( $want );
		switch ( $op ) {
			case 'not':
				return ! in_array( $want, $list, true );
			case 'has':
				return '' !== $want && false !== strpos( implode( "\n", $list ), $want );
			case 'filled':
				return (bool) $list;
			case 'empty':
				return ! $list;
			case 'more':
				return $list && (float) $list[0] > (float) $want;
			case 'less':
				return $list && (float) $list[0] < (float) $want;
		}
		return in_array( $want, $list, true );
	}

	/**
	 * Keys of the fields that are shown with these answers. A field whose condition looks at a hidden field sees it as empty.
	 * A step that is hidden hides the fields in it.
	 */
	public static function shown( $fields, $values ) {
		$on = array();
		for ( $round = 0; $round < 6; $round++ ) {
			$now  = array();
			$step = true;
			$see  = array_filter( $values, static function ( $k ) use ( $on, $round ) {
				return ! $round || isset( $on[ $k ] );
			}, ARRAY_FILTER_USE_KEY );
			foreach ( $fields as $f ) {
				$r  = self::rules( $f );
				$ok = true;
				if ( $r ) {
					$hits = count( array_filter( $r['r'], static function ( $x ) use ( $see ) {
						return self::test( $x, $see );
					} ) );
					$ok   = ( $r['any'] ? $hits > 0 : count( $r['r'] ) === $hits ) === (bool) $r['show'];
				}
				if ( 'step' === $f['type'] ) {
					$step = $ok;
				}
				if ( $ok && $step ) {
					$now[ self::key( $f ) ] = 1;
				}
			}
			if ( $now === $on ) {
				break;
			}
			$on = $now;
		}
		return $on;
	}

	/** What the visitor sent, as clean text or a list of texts. Files are handled apart. */
	public static function read( $f, $raw ) {
		$type = $f['type'];
		if ( 'checks' === $type || ( 'select' === $type && 'yes' === ( $f['multi'] ?? '' ) ) ) {
			$have = array_map( 'strval', array_filter( is_array( $raw ) ? $raw : array( $raw ), 'is_scalar' ) );
			return array_values( array_intersect( array_map( 'strval', array_keys( self::options( $f ) ) ), array_map( 'trim', $have ) ) );
		}
		$v = is_scalar( $raw ) ? wp_check_invalid_utf8( (string) $raw ) : '';
		$v = 'textarea' === $type ? sanitize_textarea_field( $v ) : trim( sanitize_text_field( $v ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, 20000 ) : substr( $v, 0, 20000 );
	}

	/** An error text, or ''. */
	public static function check( $f, $v ) {
		$t    = self::texts();
		$type = $f['type'];
		$need = 'yes' === ( $f['need'] ?? '' );
		$own  = trim( (string) ( $f['error'] ?? '' ) );
		$say  = static function ( $m, $n = '' ) use ( $own ) {
			return '' !== $own ? $own : sprintf( $m, $n );
		};
		if ( is_array( $v ) ) {
			$n = count( $v );
			if ( ! $n ) {
				return $need ? $say( $t['choose'] ) : '';
			}
			if ( (int) ( $f['min'] ?? 0 ) && $n < (int) $f['min'] ) {
				return $say( $t['few'], (int) $f['min'] );
			}
			return (int) ( $f['max'] ?? 0 ) && $n > (int) $f['max'] ? $say( $t['many'], (int) $f['max'] ) : '';
		}
		if ( '' === $v ) {
			return $need ? $say( 'accept' === $type ? $t['accept'] : ( in_array( $type, array( 'select', 'radio', 'rating' ), true ) ? $t['choose'] : $t['need'] ) ) : '';
		}
		$min = $f['min'] ?? '';
		$max = $f['max'] ?? '';
		$len = function_exists( 'mb_strlen' ) ? mb_strlen( $v ) : strlen( $v );
		switch ( $type ) {
			case 'email':
				return is_email( $v ) ? '' : $say( $t['email'] );
			case 'url':
				return preg_match( '~^https?://[^\s.]+\.\S+$~i', $v ) ? '' : $say( $t['url'] );
			case 'tel':
				if ( ! preg_match( '~^[\d\s+()./-]{5,30}$~', $v ) ) {
					return $say( $t['tel'] );
				}
				break;
			case 'number':
			case 'range':
				if ( ! is_numeric( $v ) ) {
					return $say( $t['number'] );
				}
				if ( is_numeric( $min ) && $v < $min ) {
					return $say( $t['min'], $min );
				}
				return is_numeric( $max ) && $v > $max ? $say( $t['max'], $max ) : '';
			case 'rating':
				return ctype_digit( $v ) && $v >= 1 && $v <= self::stars( $f ) ? '' : $say( $t['choose'] );
			case 'select':
			case 'radio':
				return isset( self::options( $f )[ $v ] ) ? '' : $say( $t['choose'] );
			case 'accept':
				return '1' === $v ? '' : $say( $t['accept'] );
			case 'date':
				$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $v );
				if ( ! $d || $d->format( 'Y-m-d' ) !== $v ) {
					return $say( $t['date'] );
				}
				$from = self::day( $f['day_from'] ?? '' );
				$to   = self::day( $f['day_to'] ?? '' );
				if ( $from && $v < $from ) {
					return $say( $t['from'], date_i18n( get_option( 'date_format' ), strtotime( $from ) ) );
				}
				if ( $to && $v > $to ) {
					return $say( $t['till'], date_i18n( get_option( 'date_format' ), strtotime( $to ) ) );
				}
				return in_array( $d->format( 'w' ), (array) ( $f['days_off'] ?? array() ), true ) ? $say( $t['day'] ) : '';
			case 'time':
				if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $v ) ) {
					return $say( $t['time'] );
				}
				if ( self::clock( $f['time_from'] ?? '' ) && $v < self::clock( $f['time_from'] ) ) {
					return $say( $t['from'], self::clock( $f['time_from'] ) );
				}
				return self::clock( $f['time_to'] ?? '' ) && $v > self::clock( $f['time_to'] ) ? $say( $t['till'], self::clock( $f['time_to'] ) ) : '';
		}
		if ( in_array( $type, array( 'text', 'textarea', 'tel' ), true ) ) {
			if ( (int) $min && $len < (int) $min ) {
				return $say( $t['short'], (int) $min );
			}
			if ( (int) $max && $len > (int) $max ) {
				return $say( $t['long'], (int) $max );
			}
			$p = trim( (string) ( $f['pattern'] ?? '' ) );
			if ( '' !== $p && 'textarea' !== $type && 0 === @preg_match( '~^(?:' . str_replace( '~', '\~', $p ) . ')$~u', $v ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors -- a wrong pattern of the owner must not stop the form.
				return $say( $t['pattern'] );
			}
		}
		return '';
	}

	public static function clock( $v ) {
		return preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', trim( (string) $v ) ) ? str_pad( trim( $v ), 5, '0', STR_PAD_LEFT ) : '';
	}

	public static function stars( $f ) {
		$n = (int) ( $f['max'] ?? 0 );
		return $n >= 2 && $n <= 10 ? $n : 5;
	}

	/** An answer as people read it. */
	public static function show( $f, $v ) {
		if ( 'file' === $f['type'] ) {
			return implode( ', ', array_column( is_array( $v ) ? $v : array(), 'name' ) );
		}
		if ( 'accept' === $f['type'] ) {
			return '1' === $v ? __( 'Yes', 'wbw-advanced-forms' ) : __( 'No', 'wbw-advanced-forms' );
		}
		if ( in_array( $f['type'], array( 'select', 'radio', 'checks' ), true ) ) {
			$o = self::options( $f );
			return implode( ', ', array_map( static function ( $x ) use ( $o ) {
				return $o[ $x ] ?? $x;
			}, (array) $v ) );
		}
		if ( 'date' === $f['type'] && $v ) {
			return date_i18n( get_option( 'date_format' ), strtotime( $v ) );
		}
		if ( 'rating' === $f['type'] && '' !== $v ) {
			return $v . ' / ' . self::stars( $f );
		}
		return is_array( $v ) ? implode( ', ', $v ) : (string) $v;
	}

	/** Value at the beginning: fixed text, the page, the visitor or the address of the page. */
	public static function start( $f ) {
		$own = (string) ( $f['std'] ?? '' );
		$u   = wp_get_current_user();
		switch ( $f['fill'] ?? '' ) {
			case 'url':
				$k = sanitize_key( (string) ( $f['param'] ?? '' ) );
				$k = '' !== $k ? $k : self::key( $f );
				return isset( $_GET[ $k ] ) && is_scalar( $_GET[ $k ] ) ? sanitize_text_field( wp_unslash( $_GET[ $k ] ) ) : $own; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only a starting value in a field.
			case 'title':
				return wp_strip_all_tags( get_queried_object_id() ? get_the_title( get_queried_object_id() ) : get_bloginfo( 'name' ) );
			case 'page':
				return get_queried_object_id() ? (string) get_permalink( get_queried_object_id() ) : home_url( '/' );
			case 'name':
				return $u->exists() ? $u->display_name : $own;
			case 'mail':
				return $u->exists() ? $u->user_email : $own;
			case 'today':
				return self::day( 'today' );
		}
		return $own;
	}
}
