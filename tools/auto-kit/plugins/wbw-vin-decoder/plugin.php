<?php
/**
 * The VIN decoder: the form, the checks, the request to the chosen service and the result.
 *
 * @package WBWQQ
 */

defined( 'ABSPATH' ) || exit;

class WBWQQ_Plugin {

	public static function menu() {
		return __( 'VIN Decoder', 'wbw-qq-slug' );
	}

	public static function icon() {
		return 'dashicons-editor-ol';
	}

	public static function about() {
		return __( 'Visitors enter a VIN and see what the decoding service knows about the vehicle.', 'wbw-qq-slug' );
	}

	public static function colours() {
		return array( '#6d28d9', __( 'Diagnostic Violet', 'wbw-qq-slug' ) );
	}

	public static function types() {
		return array();
	}

	/* ------------------------------------------------------------ settings */

	public static function settings() {
		return array(
			'form'    => array(
				'label'  => __( 'Form', 'wbw-qq-slug' ),
				'fields' => array(
					'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'wbw-qq-slug' ), 'default' => __( 'Decode a VIN', 'wbw-qq-slug' ), 'help' => __( 'Leave empty to hide it.', 'wbw-qq-slug' ) ),
					'intro'   => array( 'type' => 'area', 'label' => __( 'Text above the form', 'wbw-qq-slug' ), 'default' => __( 'You find the VIN on the dashboard by the windscreen, on the driver’s door frame or in the vehicle documents.', 'wbw-qq-slug' ) ),
					'privacy' => array( 'type' => 'area', 'label' => __( 'Privacy notice', 'wbw-qq-slug' ), 'default' => __( 'When you press the button, this website sends the VIN to {service} to decode it. We do not save the VIN.', 'wbw-qq-slug' ), 'help' => __( '{service} becomes the name of the service. When this is empty, a short standard notice is shown, because visitors should know that the VIN is sent.', 'wbw-qq-slug' ) ),
					'note'    => array( 'type' => 'area', 'label' => __( 'Note under the result', 'wbw-qq-slug' ), 'default' => __( 'This information comes from the decoding service and can be incomplete. Compare it with the vehicle and its documents.', 'wbw-qq-slug' ) ),
					'missing' => array( 'type' => 'check', 'label' => __( 'Missing details', 'wbw-qq-slug' ), 'text' => __( 'List the details that the service did not have', 'wbw-qq-slug' ), 'default' => 1 ),
				),
			),
			'service' => array(
				'label'  => __( 'Decoding service', 'wbw-qq-slug' ),
				'fields' => array(
					'provider' => array( 'type' => 'choice', 'label' => __( 'Service', 'wbw-qq-slug' ), 'options' => array( 'nhtsa' => __( 'NHTSA vPIC (USA, free, no API key)', 'wbw-qq-slug' ), 'custom' => __( 'Another service, set up below', 'wbw-qq-slug' ), 'off' => __( 'None: only check the format of the VIN', 'wbw-qq-slug' ) ), 'default' => 'nhtsa', 'empty' => false, 'help' => __( 'NHTSA mainly knows vehicles made for the USA.', 'wbw-qq-slug' ) ),
					'service'  => array( 'type' => 'text', 'label' => __( 'Name of the other service', 'wbw-qq-slug' ), 'max' => 80, 'help' => __( 'Visitors see it in the privacy notice and in the result.', 'wbw-qq-slug' ) ),
					'url'      => array( 'type' => 'text', 'label' => __( 'Address of the other service', 'wbw-qq-slug' ), 'max' => 400, 'class' => 'large-text', 'pattern' => '~^https://[^\s/?#@]+/\S*\{vin\}\S*$~iD', 'wrong' => __( 'Enter an address that starts with https:// and contains {vin}.', 'wbw-qq-slug' ), 'help' => __( 'It must answer with JSON. {vin} is replaced by the VIN and {key} by the API key, for example https://api.example.com/decode/{vin}', 'wbw-qq-slug' ) ),
					'header'   => array( 'type' => 'text', 'label' => __( 'Header for the API key', 'wbw-qq-slug' ), 'max' => 60, 'pattern' => '/^[A-Za-z0-9-]+$/D', 'help' => __( 'For example X-Api-Key or Authorization. Leave empty when the key stands in the address or no key is needed.', 'wbw-qq-slug' ) ),
					'key'      => array( 'type' => 'text', 'label' => __( 'API key', 'wbw-qq-slug' ), 'max' => 400, 'secret' => true, 'help' => __( 'Used only by your website, never shown to visitors. With Authorization, write the word before the key too, for example Bearer abc.', 'wbw-qq-slug' ) ),
					'map'      => array( 'type' => 'lines', 'label' => __( 'Details of the other service', 'wbw-qq-slug' ), 'rows' => 10, 'default' => "make = make\nmodel = model\nyear = year\nmanufacturer = manufacturer", 'help' => __( 'One on each line: name = path in the answer. Dots go deeper, for example make = data.0.vehicle.make. The names make, model, year and manufacturer are used for the heading; any other name is shown as you write it.', 'wbw-qq-slug' ) ),
				),
			),
			'limits'  => array(
				'label'  => __( 'Limits and cache', 'wbw-qq-slug' ),
				'fields' => array(
					'timeout' => array( 'type' => 'whole', 'label' => __( 'Wait for the service (seconds)', 'wbw-qq-slug' ), 'default' => 10, 'min' => 2, 'max' => 30 ),
					'cache'   => array( 'type' => 'whole', 'label' => __( 'Keep answers (days)', 'wbw-qq-slug' ), 'default' => 30, 'min' => 0, 'max' => 365, 'help' => __( 'The same VIN is then not asked again. 0 switches this off.', 'wbw-qq-slug' ) ),
					'hourly'  => array( 'type' => 'whole', 'label' => __( 'VINs per visitor per hour', 'wbw-qq-slug' ), 'default' => 20, 'min' => 1, 'max' => 500 ),
					'cap'     => array( 'type' => 'whole', 'label' => __( 'Requests to the service per hour', 'wbw-qq-slug' ), 'default' => 200, 'min' => 1, 'max' => 100000, 'help' => __( 'For all visitors together. Protects you from costs and from being blocked by the service.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	public static function check_settings( $out, $now ) {
		if ( 'custom' === $out['provider'] && ( '' === $out['url'] || ! self::map( $out['map'] ) ) ) {
			add_settings_error( WBWQQ_Kit::OPTION, 'wbwqq_url', __( 'The other service needs an address and at least one detail. The earlier service was kept.', 'wbw-qq-slug' ) );
			$out['provider'] = 'custom' === $now['provider'] ? 'off' : $now['provider'];
		}
		return $out;
	}

	/** Lines "name = path" as name => path. */
	private static function map( $lines ) {
		$out = array();
		foreach ( explode( "\n", (string) $lines ) as $line ) {
			$p = array_map( 'trim', explode( '=', $line, 2 ) );
			if ( 2 === count( $p ) && '' !== $p[0] && '' !== $p[1] ) {
				$out[ $p[0] ] = $p[1];
			}
		}
		return $out;
	}

	private static function names() {
		return array(
			'make'         => __( 'Make', 'wbw-qq-slug' ),
			'model'        => __( 'Model', 'wbw-qq-slug' ),
			'year'         => __( 'Model year', 'wbw-qq-slug' ),
			'manufacturer' => __( 'Manufacturer', 'wbw-qq-slug' ),
		);
	}

	/** Address, headers and label => path of the chosen service. */
	private static function service() {
		if ( 'custom' === WBWQQ_Kit::opt( 'provider' ) ) {
			$name    = (string) WBWQQ_Kit::opt( 'service' );
			$url     = (string) WBWQQ_Kit::opt( 'url' );
			$key     = (string) WBWQQ_Kit::opt( 'key' );
			$header  = (string) WBWQQ_Kit::opt( 'header' );
			$headers = '' !== $header && '' !== $key ? array( $header => $key ) : array();
			return array( 'name' => '' !== $name ? $name : (string) wp_parse_url( $url, PHP_URL_HOST ), 'url' => str_replace( '{key}', rawurlencode( $key ), $url ), 'headers' => $headers, 'map' => self::map( WBWQQ_Kit::opt( 'map' ) ), 'error' => '' );
		}
		$map = self::names();
		return array(
			'name'    => 'NHTSA vPIC',
			'url'     => 'https://vpic.nhtsa.dot.gov/api/vehicles/DecodeVinValues/{vin}?format=json',
			'headers' => array(),
			'error'   => 'Results.0.ErrorText',
			'code'    => 'Results.0.ErrorCode',
			'round'   => 'Results.0.DisplacementL',
			'map'     => array(
				'make'                                    => 'Results.0.Make',
				'model'                                   => 'Results.0.Model',
				'year'                                    => 'Results.0.ModelYear',
				'manufacturer'                            => 'Results.0.Manufacturer',
				__( 'Trim', 'wbw-qq-slug' )               => 'Results.0.Trim',
				__( 'Series', 'wbw-qq-slug' )             => 'Results.0.Series',
				__( 'Vehicle type', 'wbw-qq-slug' )       => 'Results.0.VehicleType',
				__( 'Body', 'wbw-qq-slug' )               => 'Results.0.BodyClass',
				__( 'Doors', 'wbw-qq-slug' )              => 'Results.0.Doors',
				__( 'Engine model', 'wbw-qq-slug' )       => 'Results.0.EngineModel',
				__( 'Cylinders', 'wbw-qq-slug' )          => 'Results.0.EngineCylinders',
				__( 'Displacement (litres)', 'wbw-qq-slug' ) => 'Results.0.DisplacementL',
				__( 'Engine power (hp)', 'wbw-qq-slug' )  => 'Results.0.EngineHP',
				__( 'Fuel', 'wbw-qq-slug' )               => 'Results.0.FuelTypePrimary',
				__( 'Transmission', 'wbw-qq-slug' )       => 'Results.0.TransmissionStyle',
				__( 'Drive', 'wbw-qq-slug' )              => 'Results.0.DriveType',
				__( 'Weight class', 'wbw-qq-slug' )       => 'Results.0.GVWR',
				__( 'Plant city', 'wbw-qq-slug' )         => 'Results.0.PlantCity',
				__( 'Plant country', 'wbw-qq-slug' )      => 'Results.0.PlantCountry',
			),
		);
	}

	/* ------------------------------------------------------------ the VIN itself */

	/** Does the ninth character match the other sixteen? */
	public static function check_digit( $vin ) {
		$values  = array_combine( str_split( 'ABCDEFGHJKLMNPRSTUVWXYZ' ), array( 1, 2, 3, 4, 5, 6, 7, 8, 1, 2, 3, 4, 5, 7, 9, 2, 3, 4, 5, 6, 7, 8, 9 ) );
		$weights = array( 8, 7, 6, 5, 4, 3, 2, 10, 0, 9, 8, 7, 6, 5, 4, 3, 2 );
		$sum     = 0;
		foreach ( str_split( $vin ) as $i => $c ) {
			$sum += $weights[ $i ] * ( ctype_digit( $c ) ? (int) $c : $values[ $c ] );
		}
		return ( 10 === $sum % 11 ? 'X' : (string) ( $sum % 11 ) ) === $vin[8];
	}

	/** What is wrong with the format, or ''. */
	public static function wrong( $vin ) {
		if ( preg_match( '/[^A-Z0-9]/', $vin ) ) {
			return __( 'A VIN has only letters and digits.', 'wbw-qq-slug' );
		}
		if ( 17 !== strlen( $vin ) ) {
			/* translators: %s: number of characters */
			return sprintf( __( 'A VIN has 17 characters. This one has %s.', 'wbw-qq-slug' ), number_format_i18n( strlen( $vin ) ) );
		}
		return preg_match( '/[IOQ]/', $vin ) ? __( 'A VIN never contains the letters I, O and Q. They are often mistaken for 1 and 0.', 'wbw-qq-slug' ) : '';
	}

	public static function tidy( $vin ) {
		$vin = strtoupper( preg_replace( '/[\s.\-]+/', '', $vin ) );
		$bad = self::wrong( $vin );
		return $bad ? new WP_Error( 'wbwqq', $bad ) : $vin;
	}

	/* ------------------------------------------------------------ the form */

	public static function shortcodes() {
		return array(
			'wbw_vin_decoder' => array(
				'title'    => __( 'WBW VIN Decoder', 'wbw-qq-slug' ),
				'about'    => __( 'Visitors decode a VIN.', 'wbw-qq-slug' ),
				'icon'     => 'editor-ol',
				'call'     => array( __CLASS__, 'show' ),
				'examples' => array( '[wbw_vin_decoder title="none"]' ),
				'atts'     => array(
					'title' => array( __( 'Title', 'wbw-qq-slug' ), __( 'Type none to hide it.', 'wbw-qq-slug' ) ),
				),
			),
		);
	}

	public static function forms() {
		$on = 'off' !== WBWQQ_Kit::opt( 'provider' );
		return array(
			'decode' => array(
				'button' => $on ? __( 'Decode VIN', 'wbw-qq-slug' ) : __( 'Check VIN', 'wbw-qq-slug' ),
				'fields' => array(
					'vin' => array( 'type' => 'text', 'label' => __( 'VIN', 'wbw-qq-slug' ), 'required' => true, 'wide' => true, 'max' => 40, 'resolve' => array( __CLASS__, 'tidy' ), 'help' => __( '17 letters and digits, without I, O and Q.', 'wbw-qq-slug' ) ),
				),
				'call'   => array( __CLASS__, 'decode' ),
			),
		);
	}

	public static function show( $atts ) {
		$atts   = (array) $atts;
		$intro  = (string) WBWQQ_Kit::opt( 'intro' );
		$notice = '';
		if ( 'off' !== WBWQQ_Kit::opt( 'provider' ) ) {
			$notice = (string) WBWQQ_Kit::opt( 'privacy' );
			$notice = '' !== $notice ? $notice : __( 'The VIN is sent to {service} to decode it.', 'wbw-qq-slug' );
			$notice = '<p class="wbwqq-note">' . esc_html( str_replace( '{service}', self::service()['name'], $notice ) ) . '</p>';
		}
		return WBWQQ_Kit::open( 'wbwqq-vin' ) . WBWQQ_Kit::title( isset( $atts['title'] ) ? (string) $atts['title'] : '', WBWQQ_Kit::opt( 'title' ) )
			. ( '' !== $intro ? '<p>' . esc_html( $intro ) . '</p>' : '' )
			. WBWQQ_Forms::render( 'decode', array(), array(), array( 'after' => $notice, 'stay' => true ) )
			. WBWQQ_Kit::close();
	}

	public static function decode( $v ) {
		$vin  = $v['vin'];
		$fits = self::check_digit( $vin );
		$warn = '';
		if ( ! $fits ) {
			$warn = preg_match( '/^[1-5]/', $vin ) ? __( 'The check digit does not match. VINs from North America always have a matching one, so please look for a typing mistake.', 'wbw-qq-slug' ) : __( 'The check digit does not match. That is normal for many vehicles made outside North America, but it can also be a typing mistake.', 'wbw-qq-slug' );
		}
		$warn = $warn ? '<p class="wbwqq-say is-warn">' . esc_html( $warn ) . '</p>' : '';
		if ( 'off' === WBWQQ_Kit::opt( 'provider' ) ) {
			return array( 'stay' => 1, 'message' => $fits ? __( 'The format is right and the check digit matches. This does not prove that the VIN exists.', 'wbw-qq-slug' ) : __( 'The format is right: 17 allowed characters.', 'wbw-qq-slug' ), 'html' => $warn );
		}
		$r = self::ask( $vin );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		return array( 'stay' => 1, 'message' => __( 'The service answered.', 'wbw-qq-slug' ), 'html' => $warn . self::result( $r, $vin ) );
	}

	/* ------------------------------------------------------------ the service */

	/**
	 * Asks the service, or the cache.
	 *
	 * @return array|WP_Error have (label => text), none (labels) and says (message of the service).
	 */
	private static function ask( $vin ) {
		$s    = self::service();
		$key  = 'wbwqq_vin_' . substr( wp_hash( WBWQQ_VERSION . '|' . $vin . '|' . $s['url'] . '|' . wp_json_encode( $s['map'] ) ), 0, 32 );
		$days = (int) WBWQQ_Kit::opt( 'cache' );
		$old  = $days ? get_transient( $key ) : false;
		if ( is_array( $old ) ) {
			return $old;
		}
		$count = 'wbwqq_asked_' . gmdate( 'YmdH' );
		$n     = (int) get_transient( $count );
		if ( $n >= (int) WBWQQ_Kit::opt( 'cap' ) ) {
			return new WP_Error( 'wbwqq', __( 'Many VINs were decoded in this hour. Please try again later.', 'wbw-qq-slug' ) );
		}
		set_transient( $count, $n + 1, 2 * HOUR_IN_SECONDS );
		$r = wp_safe_remote_get(
			str_replace( '{vin}', rawurlencode( $vin ), $s['url'] ),
			array(
				'timeout'             => (int) WBWQQ_Kit::opt( 'timeout' ),
				'redirection'         => $s['headers'] ? 0 : 2,
				'limit_response_size' => MB_IN_BYTES,
				'user-agent'          => 'WordPress VIN decoder',
				'headers'             => array( 'Accept' => 'application/json' ) + $s['headers'],
			)
		);
		if ( is_wp_error( $r ) ) {
			return new WP_Error( 'wbwqq', __( 'The decoding service did not answer in time. Please try again later.', 'wbw-qq-slug' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $r );
		if ( 200 !== $code ) {
			$admin = current_user_can( 'manage_options' );
			/* translators: %s: number of the answer, such as 401 */
			return new WP_Error( 'wbwqq', 404 === $code ? __( 'The decoding service does not know this VIN.', 'wbw-qq-slug' ) : __( 'The decoding service cannot answer at the moment. Please try again later.', 'wbw-qq-slug' ) . ( $admin ? ' ' . sprintf( __( '(For administrators: the service answered with code %s. Check the address and the API key.)', 'wbw-qq-slug' ), $code ) : '' ) );
		}
		$data = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'wbwqq', __( 'The decoding service sent an answer that cannot be read. Please try again later.', 'wbw-qq-slug' ) );
		}
		$out   = array( 'have' => array(), 'none' => array(), 'says' => '' );
		$names = self::names();
		foreach ( $s['map'] as $name => $path ) {
			$text  = self::value( $data, $path );
			// The service works out litres from cubic inches, such as 2.998832712.
			if ( isset( $s['round'] ) && $path === $s['round'] && is_numeric( $text ) ) {
				$text = number_format_i18n( (float) $text, 1 );
			}
			$label = isset( $names[ $name ] ) ? $names[ $name ] : $name;
			if ( '' === $text ) {
				$out['none'][] = $label;
			} else {
				$out['have'][ $label ] = $text;
			}
		}
		if ( $s['error'] && ! preg_match( '/^0(\D|$)/', self::value( $data, $s['code'] ) ) ) {
			// Messages look like "1 - Text; 8 - Text". Number 1 is the check digit: decode() already explains that.
			$says = preg_split( '/;\s*(?=\d+ - )/', self::value( $data, $s['error'], 600 ) );
			$says = preg_grep( '/^[01] - /', $says, PREG_GREP_INVERT );
			$out['says'] = implode( ' ', array_map( array( __CLASS__, 'sentence' ), $says ) );
		}
		if ( ! $out['have'] ) {
			return new WP_Error( 'wbwqq', __( 'The decoding service has no information about this VIN.', 'wbw-qq-slug' ) . ( '' !== $out['says'] ? ' ' . $out['says'] : '' ) );
		}
		if ( $days ) {
			set_transient( $key, $out, $days * DAY_IN_SECONDS );
		}
		return $out;
	}

	/** "8 - No data" as "No data." */
	private static function sentence( $text ) {
		return rtrim( preg_replace( '/^\d+ - /', '', $text ), ' .;' ) . '.';
	}

	/** The text at a path such as data.0.make, or '' when the service has nothing there. */
	public static function value( $data, $path, $max = 200 ) {
		foreach ( explode( '.', $path ) as $step ) {
			if ( ! is_array( $data ) || ! array_key_exists( $step, $data ) ) {
				return '';
			}
			$data = $data[ $step ];
		}
		if ( is_array( $data ) ) {
			$data = $data && count( $data ) === count( array_filter( $data, 'is_scalar' ) ) ? implode( ', ', $data ) : '';
		}
		if ( is_bool( $data ) ) {
			return $data ? __( 'Yes', 'wbw-qq-slug' ) : __( 'No', 'wbw-qq-slug' );
		}
		$text = mb_substr( trim( sanitize_text_field( wp_check_invalid_utf8( (string) $data ) ) ), 0, $max );
		return in_array( strtolower( $text ), array( 'not applicable', 'n/a', 'null', 'none', 'unknown', '-' ), true ) ? '' : $text;
	}

	/** The result, with what the service did not have kept apart. */
	private static function result( $r, $vin ) {
		$name = array();
		foreach ( array( 'year', 'make', 'model' ) as $k ) {
			$label  = self::names()[ $k ];
			$name[] = isset( $r['have'][ $label ] ) ? $r['have'][ $label ] : '';
		}
		$name = trim( implode( ' ', array_filter( $name, 'strlen' ) ) );
		$rows = '';
		foreach ( array( 'VIN' => $vin ) + $r['have'] as $label => $text ) {
			$rows .= '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( $text ) . '</td></tr>';
		}
		$note = (string) WBWQQ_Kit::opt( 'note' );
		/* translators: %s: name of the decoding service */
		$from = sprintf( __( 'Source: %s', 'wbw-qq-slug' ), self::service()['name'] );
		return '<section class="wbwqq-specs wbwqq-decoded"><h3>' . esc_html( '' !== $name ? $name : __( 'Decoded details', 'wbw-qq-slug' ) ) . '</h3>'
			. ( '' !== $r['says'] ? '<p class="wbwqq-say is-warn"><strong>' . esc_html__( 'The service says:', 'wbw-qq-slug' ) . '</strong> ' . esc_html( $r['says'] ) . '</p>' : '' )
			. '<table><tbody>' . $rows . '</tbody></table>'
			. ( $r['none'] && WBWQQ_Kit::opt( 'missing' ) ? '<div class="wbwqq-gaps"><h4>' . esc_html__( 'Not available from the service', 'wbw-qq-slug' ) . '</h4><p>' . esc_html( implode( ', ', $r['none'] ) ) . '</p></div>' : '' )
			. '<p class="wbwqq-help">' . esc_html( $from . ( '' !== $note ? '. ' . $note : '' ) ) . '</p>'
			. '<p class="wbwqq-acts">' . WBWQQ_Kit::print_button() . '</p></section>';
	}

	/* ------------------------------------------------------------ help */

	public static function preview() {
		return self::show( array() );
	}

	public static function steps() {
		return array(
			array( __( 'Choose the service', 'wbw-qq-slug' ), __( 'On the Decoding service tab. NHTSA vPIC works without a key and mainly knows vehicles made for the USA.', 'wbw-qq-slug' ) ),
			array( __( 'Or set up another one', 'wbw-qq-slug' ), __( 'Enter its address with {vin}, its API key, and which details stand where in its answer.', 'wbw-qq-slug' ) ),
			array( __( 'Read the privacy notice', 'wbw-qq-slug' ), __( 'On the Form tab. Name the service in your privacy policy too.', 'wbw-qq-slug' ) ),
			array( __( 'Add the decoder', 'wbw-qq-slug' ), __( 'Add the “WBW VIN Decoder” block or the shortcode to a page and try the VIN of your own vehicle.', 'wbw-qq-slug' ) ),
			array( __( 'Check the limits', 'wbw-qq-slug' ), __( 'If the service costs money, set the number of requests per hour on the Limits and cache tab.', 'wbw-qq-slug' ) ),
		);
	}
}
