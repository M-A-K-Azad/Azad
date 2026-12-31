<?php
/**
 * The classic checkout form: which fields it has, how they look, and what happens with the answers.
 *
 * @package WBWCheckoutFieldEditor
 */

defined( 'ABSPATH' ) || exit;

class WBWCF_Form {

	public static function init() {
		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'fields' ), 1000 );
		add_filter( 'woocommerce_form_field_wbwcf', array( __CLASS__, 'draw' ), 10, 4 );
		add_filter( 'woocommerce_checkout_get_value', array( __CLASS__, 'value' ), 10, 2 );
		add_filter( 'woocommerce_checkout_posted_data', array( __CLASS__, 'posted' ), 5 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate' ), 5, 2 );
		add_action( 'woocommerce_checkout_update_order_review', array( __CLASS__, 'remember' ) );
		add_action( 'woocommerce_cart_emptied', array( __CLASS__, 'forget' ) );
		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'fees' ) );
		add_filter( 'woocommerce_update_order_review_fragments', array( __CLASS__, 'fragment' ) );
		add_action( 'woocommerce_checkout_after_order_review', array( __CLASS__, 'facts' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_filter( 'pre_render_block', array( __CLASS__, 'swap' ), 10, 2 );
		add_filter( 'gettext_woocommerce', array( __CLASS__, 'titles' ), 10, 2 );
		add_action(
			'wp',
			static function () { // Only where the form is; the emails and other pages need none of this.
				foreach ( WBWCF_Fields::all() as $s ) {
					if ( ! $s['core'] ) {
						add_action(
							WBWCF_Fields::places()[ $s['place'] ][0],
							static function () use ( $s ) {
								WBWCF_Form::section( $s );
							},
							'1' === substr( $s['place'], -1 ) ? 20 : 5
						);
					}
				}
			}
		);
	}

	/** The checkout itself, not the page for paying an existing order and not "thank you". */
	public static function here() {
		return function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url( 'order-pay' ) && ! is_wc_endpoint_url( 'order-received' );
	}

	/** The classic form in place of the block. The page is not changed, so without the plugin the block is back. */
	public static function swap( $html, $block ) {
		if ( null === $html && isset( $block['blockName'] ) && 'woocommerce/checkout' === $block['blockName'] && WBWCF_Options::get( 'full' ) && ! is_admin() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return '<div class="alignwide wbwcf-classic">' . do_shortcode( '[woocommerce_checkout]' ) . '</div>';
		}
		return $html;
	}

	/** The owner's headings in place of "Billing details" and "Additional information". */
	public static function titles( $text, $source ) {
		static $busy = false;
		if ( $busy || ! in_array( $source, array( 'Billing details', 'Billing &amp; Shipping', 'Additional information', 'Ship to a different address?' ), true ) || is_admin() || ! did_action( 'wp' ) || ! self::here() ) {
			return $text;
		}
		$busy = true;
		$want = 'Additional information' === $source ? 'order' : ( 'Ship to a different address?' === $source ? 'shipping' : 'billing' );
		foreach ( WBWCF_Fields::all() as $s ) {
			if ( $s['id'] === $want && '' !== $s['title'] ) {
				$text = $s['title'];
			}
		}
		$busy = false;
		return $text;
	}

	/* ------------------------------------------------------------ the fields */

	/** Changes WooCommerce's fields and adds the owner's to their sections. */
	public static function fields( $all ) {
		if ( ! is_array( $all ) || ( is_admin() && ! wp_doing_ajax() ) ) {
			return $all;
		}
		$placing = WBWCF_Rules::placing();
		$state   = $placing ? WBWCF_Rules::state( WBWCF_Rules::post() ) : null;
		foreach ( WBWCF_Fields::all() as $s ) {
			if ( ! $s['core'] || ( ! isset( $all[ $s['id'] ] ) && 'order' !== $s['id'] ) ) {
				continue;
			}
			$list = isset( $all[ $s['id'] ] ) ? $all[ $s['id'] ] : array();
			$std  = WBWCF_Fields::core( $s['id'] );
			$own  = WBWCF_Fields::reordered( $s );
			$prev = 0;
			foreach ( $s['fields'] as $n => $f ) {
				$id = $f['id'];
				if ( ! $f['core'] ) {
					if ( $f['on'] ) {
						$prev                       = $own ? 10 * ( $n + 1 ) : ( 9 === $prev % 10 ? $prev : $prev + 1 );
						$list[ 'wbwcf_' . $id ] = array( 'type' => 'wbwcf', 'label' => wp_strip_all_tags( $f['label'] ), 'required' => false, 'priority' => $prev, 'wbwcf' => $f );
					}
					continue;
				}
				if ( ! $f['on'] ) {
					if ( substr( $id, -8 ) === '_country' ) { // Taxes and shipping need a country, so it is set without asking.
						$list[ $id ] = array( 'type' => 'hidden', 'label' => '', 'required' => false, 'default' => WC()->countries->get_base_country(), 'input_class' => array( 'country_to_state' ), 'class' => array( 'wbwcf-off' ), 'priority' => 1 );
					} else {
						unset( $list[ $id ] );
					}
					continue;
				}
				$x = isset( $list[ $id ] ) ? $list[ $id ] : array_diff_key( $std[ $id ], array( 'off' => 1 ) );
				foreach ( array( 'label' => 'label', 'ph' => 'placeholder', 'help' => 'description', 'def' => 'default' ) as $from => $to ) {
					if ( '' !== $f[ $from ] ) {
						$x[ $to ] = $f[ $from ];
					}
				}
				if ( '' !== $f['label'] && ! empty( $x['label_class'] ) ) {
					$x['label_class'] = array_diff( (array) $x['label_class'], array( 'screen-reader-text' ) );
				}
				if ( 'auto' !== $f['req'] ) {
					$x['required'] = '1' === $f['req'];
				}
				$x['class'] = array_diff( isset( $x['class'] ) ? (array) $x['class'] : array(), array( 'form-row-first', 'form-row-last', 'form-row-wide' ) );
				$x['class'] = array_merge( array( self::width( $f ) ), $x['class'], $f['cls'] ? explode( ' ', $f['cls'] ) : array() );
				if ( $own ) {
					$x['priority'] = 10 * ( $n + 1 );
				}
				$prev = isset( $x['priority'] ) ? (int) $x['priority'] : $prev;
				if ( '' !== $f['val']['max'] && in_array( $f['type'], array( 'text', 'textarea', 'tel', 'email' ), true ) ) {
					$x['maxlength'] = (int) $f['val']['max'];
				}
				if ( $placing && ( empty( $state['vis'][ $id ] ) || ! empty( $x['hidden'] ) || self::no_states( $id ) ) ) {
					$x['required'] = false;
					if ( 'shipping' !== $s['id'] && empty( $state['vis'][ $id ] ) ) {
						$x['validate'] = array();
					}
				}
				$list[ $id ] = $x;
			}
			uasort( $list, 'wc_checkout_fields_uasort_comparison' );
			$all[ $s['id'] ] = $list;
		}
		return $all;
	}

	/** Countries without states: WooCommerce hides the field, so nobody could fill it in. */
	private static function no_states( $id ) {
		if ( '_state' !== substr( $id, -6 ) ) {
			return false;
		}
		$post = WBWCF_Rules::post();
		$key  = substr( $id, 0, -6 ) . '_country';
		$c    = isset( $post[ $key ] ) && is_string( $post[ $key ] ) ? $post[ $key ] : WC()->countries->get_base_country();
		return array() === WC()->countries->get_states( $c );
	}

	private static function width( $f ) {
		return array( 'full' => 'form-row-wide', 'first' => 'form-row-first', 'last' => 'form-row-last' )[ $f['width'] ];
	}

	/** The value to begin with: from this visit, from the last order, or the standard one. */
	public static function value( $value, $key ) {
		if ( '_country' === substr( $key, -8 ) ) {
			$f = WBWCF_Fields::flat();
			return isset( $f[ $key ] ) && ! $f[ $key ]['on'] ? WC()->countries->get_base_country() : $value;
		}
		return $value;
	}

	private static function start( $f ) {
		$post = WBWCF_Rules::post();
		if ( $post ) {
			return WBWCF_Rules::clean( $f, isset( $post[ 'wbwcf_' . $f['id'] ] ) ? $post[ 'wbwcf_' . $f['id'] ] : '' );
		}
		$old = WC()->session ? WC()->session->get( WBWCF_Rules::SESSION ) : null;
		if ( is_array( $old ) && isset( $old[ $f['id'] ] ) ) {
			return WBWCF_Rules::clean( $f, $old[ $f['id'] ] );
		}
		if ( $f['keep'] && is_user_logged_in() && 'file' !== $f['type'] ) {
			$old = get_user_meta( get_current_user_id(), WBWCF_Rules::SESSION, true );
			if ( is_array( $old ) && isset( $old[ $f['id'] ] ) ) {
				return WBWCF_Rules::clean( $f, $old[ $f['id'] ] );
			}
		}
		$def = $f['def'];
		if ( in_array( $f['type'], array( 'select', 'radio', 'checks' ), true ) ) { // The owner writes the texts of the choices.
			$have = array();
			foreach ( '' !== $def ? $f['opts'] : array() as $o ) {
				if ( in_array( $def, array( $o['l'], $o['v'] ), true ) || ( 'checks' === $f['type'] && preg_match( '/(^|,)\s*' . preg_quote( $o['l'], '/' ) . '\s*(,|$)/u', $def ) ) ) {
					$have[] = $o['v'];
				}
			}
			$def = 'checks' === $f['type'] ? $have : (string) reset( $have );
		} elseif ( 'date' === $f['type'] && preg_match( '/^\+?\d+$/', $def ) ) { // "+2" is the day after tomorrow.
			$def = current_datetime()->modify( '+' . (int) $def . ' days' )->format( 'Y-m-d' );
		}
		return 'file' === $f['type'] ? array() : WBWCF_Rules::clean( $f, $def );
	}

	/** Called by woocommerce_form_field() for our type. */
	public static function draw( $html, $key, $args, $value ) {
		return isset( $args['wbwcf'] ) ? self::html( $args['wbwcf'], isset( $args['priority'] ) ? $args['priority'] : '' ) : $html;
	}

	/** One field of the owner. */
	public static function html( $f, $priority = '' ) {
		$name = 'wbwcf_' . $f['id'];
		$type = $f['type'];
		$row  = 'form-row ' . self::width( $f ) . ' wbwcf-row wbwcf-t-' . $type . ( $f['cls'] ? ' ' . $f['cls'] : '' );
		$row  = '<div class="' . esc_attr( $row ) . ( '1' === $f['req'] && in_array( $type, array( 'text', 'textarea', 'number', 'email', 'tel', 'url', 'select', 'date', 'time' ), true ) ? ' validate-required' : '' ) . '" id="' . esc_attr( $name ) . '_field" data-priority="' . esc_attr( $priority ) . '">';
		if ( 'heading' === $type ) {
			return $row . '<h4 class="wbwcf-heading">' . wp_kses_post( $f['label'] ) . '</h4>' . ( '' !== $f['help'] ? '<p class="wbwcf-help">' . wp_kses_post( $f['help'] ) . '</p>' : '' ) . '</div>';
		}
		if ( 'note' === $type ) {
			return $row . '<div class="wbwcf-note">' . wp_kses_post( wpautop( $f['help'] ) ) . '</div></div>';
		}
		$v = self::start( $f );
		if ( 'hidden' === $type ) {
			return str_replace( 'class="', 'class="wbwcf-off ', $row ) . '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $f['def'] ) . '"></div>';
		}
		$group = in_array( $type, array( 'radio', 'checks' ), true );
		$price = in_array( $f['price']['t'], array( 'fixed', 'percent', 'each' ), true ) && '' !== $f['price']['a'] ? WBWCF_Rules::price_text( $f['price']['a'] . ( 'percent' === $f['price']['t'] ? '%' : '' ), 'each' === $f['price']['t'] ) : '';
		$mark  = ( $price ? ' <span class="wbwcf-price">' . esc_html( $price ) . '</span>' : '' ) . ( '1' === $f['req'] ? '&nbsp;<abbr class="required" title="' . esc_attr__( 'required', 'wbw-checkout-field-editor' ) . '">*</abbr>' : '&nbsp;<span class="optional">(' . esc_html__( 'optional', 'wbw-checkout-field-editor' ) . ')</span>' );
		$help  = '' !== $f['help'] ? '<span class="wbwcf-help" id="' . esc_attr( $name ) . '-help">' . wp_kses_post( $f['help'] ) . '</span>' : '';
		$attr  = ' name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '"' . ( '1' === $f['req'] ? ' aria-required="true"' : '' ) . ( $help ? ' aria-describedby="' . esc_attr( $name ) . '-help"' : '' );
		$ph    = '' !== $f['ph'] ? ' placeholder="' . esc_attr( $f['ph'] ) . '"' : '';
		$label = wp_kses_post( $f['label'] );
		$in    = '';
		$lim   = '';
		foreach ( array( 'min', 'max' ) as $k ) {
			if ( '' !== $f['val'][ $k ] ) {
				$lim .= ' ' . ( in_array( $type, array( 'number', 'time' ), true ) ? $k : $k . 'length' ) . '="' . esc_attr( $f['val'][ $k ] ) . '"';
			}
		}
		switch ( $type ) {
			case 'textarea':
				$in = '<textarea class="input-text" rows="4"' . $attr . $ph . $lim . '>' . esc_textarea( $v ) . '</textarea>';
				break;
			case 'select':
				$in = '<select class="select wbwcf-select"' . $attr . '><option value="">' . esc_html( '' !== $f['ph'] ? $f['ph'] : __( 'Choose an option', 'wbw-checkout-field-editor' ) ) . '</option>';
				foreach ( $f['opts'] as $o ) {
					$in .= '<option value="' . esc_attr( $o['v'] ) . '"' . selected( $v, $o['v'], false ) . '>' . esc_html( trim( $o['l'] . ' ' . WBWCF_Rules::price_text( $o['p'] ) ) ) . '</option>';
				}
				$in .= '</select>';
				break;
			case 'radio':
			case 'checks':
				$in = '<span class="wbwcf-opts is-' . esc_attr( $f['view'] ) . '">';
				foreach ( $f['opts'] as $n => $o ) {
					$pt  = WBWCF_Rules::price_text( $o['p'] );
					$in .= '<label class="wbwcf-opt"><input type="' . ( 'radio' === $type ? 'radio' : 'checkbox' ) . '" name="' . esc_attr( $name . ( 'radio' === $type ? '' : '[]' ) ) . '" value="' . esc_attr( $o['v'] ) . '"' . ( in_array( $o['v'], (array) $v, true ) ? ' checked' : '' ) . '> <span>' . esc_html( $o['l'] ) . ( $pt ? ' <span class="wbwcf-price">' . esc_html( $pt ) . '</span>' : '' ) . '</span></label>';
				}
				$in .= '</span>';
				break;
			case 'checkbox':
				return $row . '<label class="wbwcf-opt checkbox"><input type="checkbox" value="1"' . $attr . checked( $v, '1', false ) . '> <span>' . $label . $mark . '</span></label>' . $help . '</div>';
			case 'file':
				$types = array_map( 'trim', explode( ',', $f['file']['ext'] ) );
				$in    = '<span class="wbwcf-files" data-max="' . (int) $f['file']['max'] . '"><input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( implode( ',', $v ) ) . '"><span class="wbwcf-drop"><input type="file" id="' . esc_attr( $name ) . '"' . ( $f['file']['max'] > 1 ? ' multiple' : '' ) . ' accept=".' . esc_attr( implode( ',.', $types ) ) . '" aria-describedby="' . esc_attr( $name ) . '-info' . ( $help ? ' ' . esc_attr( $name ) . '-help' : '' ) . '"><span class="wbwcf-drop-t">' . esc_html( '' !== $f['ph'] ? $f['ph'] : _n( 'Choose a file or drop it here', 'Choose files or drop them here', $f['file']['max'], 'wbw-checkout-field-editor' ) ) . '</span><small id="' . esc_attr( $name ) . '-info">'
					/* translators: 1: list of file types, 2: size */
					. esc_html( sprintf( __( '%1$s, up to %2$s MB', 'wbw-checkout-field-editor' ), strtoupper( implode( ', ', $types ) ), WBWCF_Files::mb( $f ) ) ) . '</small></span><span class="wbwcf-list" aria-live="polite">';
				foreach ( $v as $token ) {
					$in .= '<span class="wbwcf-file" data-token="' . esc_attr( $token ) . '"><span>' . esc_html( WBWCF_Files::name( $token ) ) . '</span></span>';
				}
				$in .= '</span></span>';
				break;
			case 'date':
				$days = WBWCF_Rules::days( $f );
				$in   = '<input type="date" class="input-text"' . $attr . ' value="' . esc_attr( $v ) . '"' . ( $days[0] ? ' min="' . esc_attr( $days[0] ) . '"' : '' ) . ( $days[1] ? ' max="' . esc_attr( $days[1] ) . '"' : '' ) . '>';
				break;
			case 'color':
				// A colour input always has a value, so it gets its name when the customer picks one.
				$in = '<input type="color"' . ( $v ? $attr : str_replace( ' name=', ' data-name=', $attr ) ) . ' value="' . esc_attr( $v ? $v : '#000000' ) . '">';
				break;
			default:
				$in = '<input type="' . esc_attr( $type ) . '" class="input-text"' . $attr . $ph . $lim . ( 'number' === $type ? ' step="any" inputmode="decimal"' : '' ) . ' value="' . esc_attr( $v ) . '">';
		}
		$wrap = '<span class="woocommerce-input-wrapper">' . $in . '</span>' . $help;
		if ( $group ) {
			return $row . '<div role="' . ( 'radio' === $type ? 'radiogroup' : 'group' ) . '" aria-labelledby="' . esc_attr( $name ) . '-label"' . ( $help ? ' aria-describedby="' . esc_attr( $name ) . '-help"' : '' ) . '><label id="' . esc_attr( $name ) . '-label" class="wbwcf-legend">' . $label . $mark . '</label>' . $wrap . '</div></div>';
		}
		return $row . '<label for="' . esc_attr( $name ) . '">' . $label . $mark . '</label>' . $wrap . '</div>';
	}

	/** An own section at its place. */
	public static function section( $s ) {
		if ( ! self::here() || ! array_filter( array_column( $s['fields'], 'on' ) ) ) {
			return;
		}
		echo '<div class="wbwcf-section" id="wbwcf_' . esc_attr( $s['id'] ) . '">';
		if ( '' !== $s['title'] ) {
			echo '<h3>' . esc_html( $s['title'] ) . '</h3>';
		}
		if ( '' !== $s['text'] ) {
			echo '<p class="wbwcf-help">' . wp_kses_post( $s['text'] ) . '</p>';
		}
		echo '<div class="wbwcf-fields">';
		foreach ( $s['fields'] as $f ) {
			if ( $f['on'] ) {
				echo self::html( $f ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in html().
			}
		}
		echo '</div></div>';
	}

	/* ------------------------------------------------------------ scripts */

	/** Cart facts for the conditions. Renewed with the order table. */
	private static function facts_html() {
		$post = WBWCF_Rules::post();
		$ctx  = array_intersect_key( WBWCF_Rules::ctx( $post ), array_flip( array( 'total', 'qty', 'product', 'category', 'coupon', 'role', 'ship' ) ) );
		return '<div id="wbwcf-facts" hidden data-facts="' . esc_attr( wp_json_encode( $ctx ) ) . '"></div>';
	}

	public static function facts() {
		echo self::facts_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	public static function fragment( $list ) {
		$list['#wbwcf-facts'] = self::facts_html();
		return $list;
	}

	public static function assets() {
		if ( ! self::here() ) {
			return;
		}
		wp_enqueue_style( 'wbwcf', WBWCF_URL . 'assets/checkout.css', array(), WBWCF_VERSION );
		wp_add_inline_style( 'wbwcf', WBWCF_Options::css() );
		wp_enqueue_script( 'wbwcf', WBWCF_URL . 'assets/checkout.js', array( 'jquery', 'wc-checkout', 'wc-address-i18n' ), WBWCF_VERSION, true );
		$fields = array();
		$secs   = array();
		foreach ( WBWCF_Fields::all() as $s ) {
			$secs[ $s['id'] ] = $s['cond'];
			$own              = $s['core'] && WBWCF_Fields::reordered( $s );
			foreach ( $s['fields'] as $n => $f ) {
				if ( ! $f['on'] ) {
					continue;
				}
				$one = array( 'id' => $f['id'], 'core' => $f['core'], 'sec' => $s['id'], 'type' => $f['type'], 'req' => $f['req'], 'cond' => $f['cond'], 'val' => array( 're' => WBWCF_Rules::pattern( $f ) ) + $f['val'], 'label' => html_entity_decode( wp_strip_all_tags( WBWCF_Fields::label( $f ) ), ENT_QUOTES, 'UTF-8' ) );
				if ( $f['core'] ) { // WooCommerce's script puts its own texts back when the country changes.
					$one['set'] = array_filter( array( 'label' => $f['label'], 'ph' => $f['ph'], 'pr' => $own ? 10 * ( $n + 1 ) : 0, 'width' => self::width( $f ) ) );
				} else {
					$one['price'] = WBWCF_Rules::has_price( $f ) ? 1 : 0;
				}
				if ( 'date' === $f['type'] ) {
					$days        = WBWCF_Rules::days( $f );
					$one['date'] = array( 'from' => $days[0], 'to' => $days[1], 'fromT' => $days[0] ? WBWCF_Rules::date( $days[0] ) : '', 'toT' => $days[1] ? WBWCF_Rules::date( $days[1] ) : '', 'days' => $f['date']['days'], 'off' => $f['date']['off'] );
				}
				if ( 'file' === $f['type'] ) {
					$one['file'] = array( 'mb' => WBWCF_Files::mb( $f ), 'ext' => $f['file']['ext'], 'max' => $f['file']['max'] );
				}
				$fields[] = $one;
			}
		}
		wp_localize_script(
			'wbwcf',
			'WBWCF',
			array(
				'fields' => $fields,
				'secs'   => $secs,
				'live'   => (int) WBWCF_Options::get( 'live' ),
				'url'    => WC_AJAX::get_endpoint( 'wbwcf_upload' ),
				'nonce'  => wp_create_nonce( 'wbwcf_upload' ),
				't'      => array(
					/* translators: %s: field name */
					'req'    => __( '%s is a required field.', 'wbw-checkout-field-editor' ),
					/* translators: %s: field name */
					'bad'    => __( '%s is not valid.', 'wbw-checkout-field-editor' ),
					/* translators: %n: number */
					'min'    => __( 'At least %n characters, please.', 'wbw-checkout-field-editor' ),
					/* translators: %n: number */
					'max'    => __( 'At most %n characters, please.', 'wbw-checkout-field-editor' ),
					/* translators: %n: number */
					'ge'     => __( 'Please enter %n or more.', 'wbw-checkout-field-editor' ),
					/* translators: %n: number */
					'le'     => __( 'Please enter %n or less.', 'wbw-checkout-field-editor' ),
					/* translators: %n: number */
					'cmin'   => __( 'Please choose at least %n.', 'wbw-checkout-field-editor' ),
					/* translators: %n: number */
					'cmax'   => __( 'Please choose at most %n.', 'wbw-checkout-field-editor' ),
					/* translators: %n: date */
					'from'   => __( 'The earliest day is %n.', 'wbw-checkout-field-editor' ),
					/* translators: %n: date */
					'to'     => __( 'The latest day is %n.', 'wbw-checkout-field-editor' ),
					'day'    => __( 'This day is not possible. Please choose another one.', 'wbw-checkout-field-editor' ),
					'remove' => __( 'Remove', 'wbw-checkout-field-editor' ),
					'big'    => __( 'This file is too large.', 'wbw-checkout-field-editor' ),
					'kind'   => __( 'This type of file is not allowed.', 'wbw-checkout-field-editor' ),
					/* translators: %n: number */
					'many'   => __( 'At most %n files, please.', 'wbw-checkout-field-editor' ),
					'fail'   => __( 'The upload did not work. Please try again.', 'wbw-checkout-field-editor' ),
					'wait'   => __( 'Please wait until your file is uploaded.', 'wbw-checkout-field-editor' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------ the answers */

	/** WooCommerce's own values: nothing from hidden fields, and the country when it is not asked. */
	public static function posted( $data ) {
		if ( ! WBWCF_Rules::placing() ) {
			return $data;
		}
		$state = WBWCF_Rules::state( WBWCF_Rules::post() );
		foreach ( WBWCF_Fields::flat() as $id => $f ) {
			if ( ! $f['core'] ) {
				continue;
			}
			if ( ! $f['on'] ) {
				if ( '_country' === substr( $id, -8 ) ) {
					$data[ $id ] = WC()->countries->get_base_country();
				}
			} elseif ( empty( $state['vis'][ $id ] ) && 'shipping' !== $f['sec'] && isset( $data[ $id ] ) ) {
				$data[ $id ] = '';
			} elseif ( ! empty( $state['ctx']['elsewhere'] ) && 'shipping' === $f['sec'] && empty( $state['vis'][ $id ] ) && isset( $data[ $id ] ) ) {
				$data[ $id ] = '';
			}
		}
		return $data;
	}

	public static function validate( $data, $errors ) {
		self::remember();
		$state = WBWCF_Rules::state( WBWCF_Rules::post() );
		foreach ( WBWCF_Fields::flat() as $id => $f ) {
			if ( empty( $state['vis'][ $id ] ) ) {
				continue;
			}
			$c   = 'shipping' === $f['sec'] ? 'shipping_country' : 'billing_country';
			$bad = WBWCF_Rules::check( $f, $state['val'][ $id ], isset( $data[ $c ] ) ? $data[ $c ] : '' );
			$key = $f['core'] ? $id : 'wbwcf_' . $id;
			if ( $bad && ! $errors->get_error_message( $key . '_validation' ) ) {
				$errors->add( $key . '_validation', $bad, array( 'id' => $key ) );
			}
		}
	}

	/** Keeps the answers for this visit, so a reload or a look at the cart does not lose them. */
	public static function remember() {
		$post = WBWCF_Rules::post();
		if ( ! $post || ! WC()->session ) {
			return;
		}
		$keep = array();
		foreach ( WBWCF_Fields::flat() as $id => $f ) {
			if ( ! $f['core'] && $f['on'] && ! WBWCF_Fields::is_show( $f['type'] ) && 'hidden' !== $f['type'] ) {
				$keep[ $id ] = WBWCF_Rules::clean( $f, isset( $post[ 'wbwcf_' . $id ] ) ? $post[ 'wbwcf_' . $id ] : '' );
			}
		}
		if ( $keep ) {
			WC()->session->set( WBWCF_Rules::SESSION, $keep );
		}
	}

	/** The order is placed. The next one starts with empty fields. */
	public static function forget() {
		if ( WC()->session ) {
			WC()->session->set( WBWCF_Rules::SESSION, null );
		}
	}

	/** Extra prices, on the checkout only: before it, nobody has answered anything. */
	public static function fees( $cart ) {
		if ( ( is_admin() && ! wp_doing_ajax() ) || ! array_filter( WBWCF_Fields::flat(), array( 'WBWCF_Rules', 'has_price' ) ) ) {
			return;
		}
		$post = WBWCF_Rules::post();
		if ( null === $post ) {
			$old = WC()->session && is_checkout() ? WC()->session->get( WBWCF_Rules::SESSION ) : null;
			if ( ! is_array( $old ) ) {
				return;
			}
			$c    = WC()->customer;
			$post = array( 'billing_country' => $c ? $c->get_billing_country() : '', 'payment_method' => (string) WC()->session->get( 'chosen_payment_method' ), 'shipping_method' => (array) WC()->session->get( 'chosen_shipping_methods' ) );
			foreach ( $old as $id => $v ) {
				$post[ 'wbwcf_' . $id ] = $v;
			}
		}
		$state         = WBWCF_Rules::state( $post );
		$state['cart'] = $cart->get_cart_contents_total();
		foreach ( WBWCF_Rules::prices( $state ) as $p ) {
			$cart->fees_api()->add_fee( array( 'id' => 'wbwcf_' . $p['id'], 'name' => $p['name'], 'amount' => $p['amount'], 'taxable' => $p['tax'], 'tax_class' => '' ) );
		}
	}
}
