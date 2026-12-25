<?php
/**
 * Automotive unit converter: units, options, shortcode and block.
 *
 * @package WBWAutoUnits
 */

defined( 'ABSPATH' ) || exit;

class WBWUC_Core {

	const OPTION    = 'wbwuc_settings';
	const SHORTCODE = 'wbw_auto_unit_converter';

	/** Highest number visitors can enter, and the most decimals. */
	const MAX          = 1000000000;
	const MAX_DECIMALS = 6;

	/** What the block can override. */
	const BLOCK = array( 'title', 'value', 'from', 'to', 'decimals' );

	/** @var int Converters printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ units */

	/**
	 * Every category with its units: name, symbol, factor to the base unit, common values.
	 * Base value = value × factor + shift (the shift is only for temperature).
	 * Definitions: inch 25.4 mm, mile 1609.344 m, pound 0.45359237 kg, US gallon 231 cubic inches, UK gallon 4.54609 l,
	 * mechanical horsepower 550 ft·lbf/s, metric horsepower 75 kgf·m/s, standard gravity 9.80665 m/s².
	 */
	public static function categories() {
		$lbf = 0.45359237 * 9.80665; // Newton.
		return array(
			'length'      => array(
				'label' => __( 'Length', 'wbw-auto-unit-converter' ),
				'units' => array(
					'mm' => array( __( 'Millimeters', 'wbw-auto-unit-converter' ), 'mm', 1, array( 1, 5, 10, 20, 50, 100, 250, 500 ) ),
					'in' => array( __( 'Inches', 'wbw-auto-unit-converter' ), 'in', 25.4, array( 1, 2, 5, 10, 15, 17, 19, 20 ) ),
				),
			),
			'distance'    => array(
				'label' => __( 'Distance', 'wbw-auto-unit-converter' ),
				'units' => array(
					'km' => array( __( 'Kilometers', 'wbw-auto-unit-converter' ), 'km', 1, array( 1, 5, 10, 50, 80, 100, 120, 500 ) ),
					'mi' => array( __( 'Miles', 'wbw-auto-unit-converter' ), 'mi', 1.609344, array( 1, 5, 10, 30, 50, 60, 70, 100 ) ),
				),
			),
			'weight'      => array(
				'label' => __( 'Weight', 'wbw-auto-unit-converter' ),
				'units' => array(
					'kg' => array( __( 'Kilograms', 'wbw-auto-unit-converter' ), 'kg', 1, array( 1, 10, 50, 100, 500, 1000, 1500, 2000 ) ),
					'lb' => array( __( 'Pounds', 'wbw-auto-unit-converter' ), 'lb', 0.45359237, array( 1, 10, 50, 100, 500, 1000, 3000, 5000 ) ),
				),
			),
			'volume'      => array(
				'label' => __( 'Volume', 'wbw-auto-unit-converter' ),
				'units' => array(
					'l'      => array( __( 'Liters', 'wbw-auto-unit-converter' ), 'L', 1, array( 1, 5, 10, 20, 40, 50, 60, 80 ) ),
					'gal'    => array( __( 'US gallons', 'wbw-auto-unit-converter' ), 'US gal', 3.785411784, array( 1, 2, 5, 10, 12, 15, 20, 25 ) ),
					'gal-uk' => array( __( 'UK gallons', 'wbw-auto-unit-converter' ), 'UK gal', 4.54609, array( 1, 2, 5, 8, 10, 12, 15, 20 ) ),
				),
			),
			'torque'      => array(
				'label' => __( 'Torque', 'wbw-auto-unit-converter' ),
				'units' => array(
					'nm'    => array( __( 'Newton meters', 'wbw-auto-unit-converter' ), 'Nm', 1, array( 10, 25, 50, 80, 100, 120, 200, 400 ) ),
					'lb-ft' => array( __( 'Pound-feet', 'wbw-auto-unit-converter' ), 'lb-ft', $lbf * 0.3048, array( 10, 20, 50, 75, 80, 100, 150, 300 ) ),
				),
			),
			'power'       => array(
				'label' => __( 'Power', 'wbw-auto-unit-converter' ),
				'units' => array(
					'hp' => array( __( 'Horsepower', 'wbw-auto-unit-converter' ), 'hp', $lbf * 0.3048 * 0.55, array( 50, 100, 150, 200, 250, 300, 400, 500 ) ),
					'kw' => array( __( 'Kilowatts', 'wbw-auto-unit-converter' ), 'kW', 1, array( 50, 75, 100, 125, 150, 200, 250, 300 ) ),
					'ps' => array( __( 'Metric horsepower', 'wbw-auto-unit-converter' ), 'PS', 0.73549875, array( 50, 100, 150, 200, 250, 300, 400, 500 ) ),
				),
			),
			'pressure'    => array(
				'label' => __( 'Pressure', 'wbw-auto-unit-converter' ),
				'units' => array(
					'psi' => array( __( 'PSI', 'wbw-auto-unit-converter' ), 'PSI', $lbf / 0.0254 / 0.0254 / 1000, array( 20, 26, 28, 30, 32, 35, 40, 45 ) ),
					'bar' => array( __( 'Bar', 'wbw-auto-unit-converter' ), 'bar', 100, array( 1, 1.5, 1.8, 2, 2.2, 2.5, 3, 3.5 ) ),
					'kpa' => array( __( 'Kilopascals', 'wbw-auto-unit-converter' ), 'kPa', 1, array( 100, 150, 180, 200, 220, 240, 250, 300 ) ),
				),
			),
			'temperature' => array(
				'label' => __( 'Temperature', 'wbw-auto-unit-converter' ),
				'units' => array(
					'c' => array( __( 'Celsius', 'wbw-auto-unit-converter' ), '°C', 1, array( -20, -10, 0, 10, 20, 30, 90, 100 ) ),
					'f' => array( __( 'Fahrenheit', 'wbw-auto-unit-converter' ), '°F', 5 / 9, array( 0, 32, 50, 68, 86, 100, 195, 212 ), -160 / 9 ),
				),
			),
		);
	}

	/** Unit => category. */
	private static function index() {
		$out = array();
		foreach ( self::categories() as $id => $c ) {
			$out += array_fill_keys( array_map( 'strval', array_keys( $c['units'] ) ), $id );
		}
		return $out;
	}

	/** Every possible conversion: category name => array( "km>mi" => "Kilometers → Miles" ). */
	public static function pairs() {
		$out = array();
		foreach ( self::categories() as $c ) {
			foreach ( $c['units'] as $a => $from ) {
				foreach ( $c['units'] as $b => $to ) {
					if ( $a !== $b ) {
						$out[ $c['label'] ][ $a . '>' . $b ] = $from[0] . ' → ' . $to[0];
					}
				}
			}
		}
		return $out;
	}

	/** Two units of the same category as array( category, from, to ). A second unit that does not match is replaced. Null when the first is unknown. */
	public static function pair( $from, $to ) {
		$index = self::index();
		$from  = is_scalar( $from ) ? strtolower( trim( (string) $from ) ) : '';
		$to    = is_scalar( $to ) ? strtolower( trim( (string) $to ) ) : '';
		if ( ! isset( $index[ $from ] ) ) {
			return null;
		}
		if ( $to === $from || ! isset( $index[ $to ] ) || $index[ $to ] !== $index[ $from ] ) {
			$others = array_diff( array_keys( $index, $index[ $from ], true ), array( $from ) );
			$to     = (string) reset( $others );
		}
		return array( $index[ $from ], $from, $to );
	}

	/** "1,609.34", "1609,34" or "−5" as a number, else null. Keep in step with parse() in converter.js. */
	public static function number( $value ) {
		$t = is_scalar( $value ) ? preg_replace( '/[\s\x{00A0}\x{202F}]+/u', '', (string) $value ) : '';
		$t = str_replace( '−', '-', (string) $t );
		$t = preg_match( '/^-?[1-9]\d{0,2}(,\d{3})+(\.\d+)?$/D', $t ) ? str_replace( ',', '', $t ) : str_replace( ',', '.', $t );
		return preg_match( '/^-?(\d+\.?\d*|\.\d+)$/D', $t ) ? (float) $t : null;
	}

	/** Lowest value of a unit: 0, or absolute zero. */
	public static function lowest( $unit ) {
		return 'c' === $unit ? -273.15 : ( 'f' === $unit ? -459.67 : 0 );
	}

	/** A start value that fits the unit, else null. */
	public static function value( $value, $unit ) {
		$n = self::number( $value );
		return null === $n || $n > self::MAX || $n < self::lowest( $unit ) ? null : $n;
	}

	/** Known categories out of a list, in our order. */
	public static function only( $list ) {
		$list = is_array( $list ) ? $list : preg_split( '/[\s,]+/', strtolower( (string) $list ) );
		return array_values( array_intersect( array_keys( self::categories() ), $list ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'       => __( 'Automotive Unit Converter', 'wbw-auto-unit-converter' ),
			'value'       => 100,
			'pair'        => 'km>mi',
			'decimals'    => 2,
			'categories'  => array_keys( self::categories() ),
			'precision'   => 1,
			'table'       => 1,
			'note'        => __( 'Results are rounded. For tightening torques, tire pressures and fluid amounts, use the values in the vehicle’s manual.', 'wbw-auto-unit-converter' ),
			'accent'      => '#b45309',
			'background'  => '#ffffff',
			'text'        => '#111827',
			'delete_data' => 0,
		);
	}

	public static function options() {
		$d = self::defaults();
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), $d );

		$pair            = self::pair( ...array_pad( explode( '>', (string) $o['pair'], 2 ), 2, '' ) );
		$o['pair']       = $pair ? $pair[1] . '>' . $pair[2] : $d['pair'];
		$o['categories'] = self::only( $o['categories'] );
		$o['categories'] = $o['categories'] ? $o['categories'] : $d['categories'];
		$o['decimals']   = min( self::MAX_DECIMALS, max( 0, (int) $o['decimals'] ) );
		return $o;
	}

	/** Black or white, whichever is easier to read on the colour. */
	public static function ink( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$l = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
			$c  = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
			$l += $weight * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
		}
		return 1.05 / ( $l + 0.05 ) >= ( $l + 0.05 ) / 0.05 ? '#ffffff' : '#000000';
	}

	/* ------------------------------------------------------------ assets, shortcode, block */

	public static function register() {
		load_plugin_textdomain( 'wbw-auto-unit-converter', false, dirname( plugin_basename( WBWUC_FILE ) ) . '/languages' );

		wp_register_style( 'wbwuc', WBWUC_URL . 'assets/converter.css', array(), WBWUC_VERSION );
		wp_register_script( 'wbwuc', WBWUC_URL . 'assets/converter.js', array(), WBWUC_VERSION, true );
		wp_localize_script( 'wbwuc', 'WBWUC_UNITS', self::categories() );
		wp_localize_script(
			'wbwuc',
			'WBWUC_I18N',
			array(
				/* translators: 1: lowest value, 2: highest value */
				'range' => __( 'Enter a number from %1$s to %2$s.', 'wbw-auto-unit-converter' ),
				'small' => __( 'The result is too small for this precision. Choose more decimals.', 'wbw-auto-unit-converter' ),
				/* translators: 1: unit, 2: unit, for example Kilometers to Miles */
				'table' => __( '%1$s to %2$s: common values', 'wbw-auto-unit-converter' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwuc-block', WBWUC_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWUC_VERSION, true );
		wp_localize_script( 'wbwuc-block', 'WBWUC_PAIRS', array_merge( ...array_values( self::pairs() ) ) );
		register_block_type(
			'wbw/auto-unit-converter',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Automotive Unit Converter', 'wbw-auto-unit-converter' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwuc-block',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array_fill_keys(
					self::BLOCK,
					array(
						'type'    => 'string',
						'default' => '',
					)
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
			)
		);
	}

	public static function render_block( $attributes ) {
		return '<div ' . get_block_wrapper_attributes() . '>' . self::shortcode( array_intersect_key( (array) $attributes, array_flip( self::BLOCK ) ) ) . '</div>';
	}

	private static function flag( $value, $fallback ) {
		if ( '' === $value ) {
			return (bool) $fallback;
		}
		return in_array( strtolower( (string) $value ), array( 'yes', '1', 'true', 'on' ), true );
	}

	/** [wbw_auto_unit_converter from="bar" to="psi" value="2.4" decimals="1" categories="pressure,torque" title="none" precision="yes|no" table="yes|no"] */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array_fill_keys( array_merge( self::BLOCK, array( 'categories', 'precision', 'table' ) ), '' ),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		wp_enqueue_style( 'wbwuc' );
		wp_enqueue_script( 'wbwuc' );

		$all   = self::categories();
		$cats  = self::only( $a['categories'] );
		$cats  = $cats ? $cats : $o['categories'];
		$start = self::pair( $a['from'], $a['to'] );
		if ( $start ) {
			// A page that names its units always gets them.
			$cats = self::only( array_merge( $cats, array( $start[0] ) ) );
		} else {
			$start = self::pair( ...explode( '>', $o['pair'] ) );
			if ( ! in_array( $start[0], $cats, true ) ) {
				$start = self::pair( key( $all[ $cats[0] ]['units'] ), '' );
			}
		}
		$value = self::value( $a['value'], $start[1] );
		$value = null === $value ? self::value( $o['value'], $start[1] ) : $value;
		$dec   = preg_match( '/^[0-6]$/D', trim( (string) $a['decimals'] ) ) ? (int) $a['decimals'] : $o['decimals'];
		$title = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title = 'none' === $title ? '' : $title;

		$config = array(
			'value'    => null === $value ? 1 : $value,
			'category' => $start[0],
			'from'     => $start[1],
			'to'       => $start[2],
			'decimals' => $dec,
		);

		++self::$count;
		$id    = 'wbwuc-' . self::$count;
		$style = sprintf( '--wbwuc-a:%1$s;--wbwuc-ai:%2$s;--wbwuc-bg:%3$s;--wbwuc-t:%4$s', $o['accent'], self::ink( $o['accent'] ), $o['background'], $o['text'] );

		ob_start();
		?>
		<div class="wbwuc" data-wbwuc="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwuc-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Automotive unit converter', 'wbw-auto-unit-converter' ) ); ?>">
				<?php if ( $title ) : ?><header class="wbwuc-head"><h3 class="wbwuc-title"><?php echo esc_html( $title ); ?></h3></header><?php endif; ?>
				<noscript><p class="wbwuc-warn"><?php esc_html_e( 'Please turn on JavaScript to use the converter.', 'wbw-auto-unit-converter' ); ?></p></noscript>

				<form novalidate>
					<fieldset class="wbwuc-cats"<?php echo 1 === count( $cats ) ? ' hidden' : ''; ?>>
						<legend><?php esc_html_e( 'What do you want to convert?', 'wbw-auto-unit-converter' ); ?></legend>
						<div>
							<?php foreach ( $cats as $cat ) : ?>
							<label><input type="radio" name="<?php echo esc_attr( $id ); ?>-cat" value="<?php echo esc_attr( $cat ); ?>" <?php checked( $start[0], $cat ); ?>><span><?php echo esc_html( $all[ $cat ]['label'] ); ?></span></label>
							<?php endforeach; ?>
						</div>
					</fieldset>

					<div class="wbwuc-grid">
						<div class="wbwuc-form">
							<div class="wbwuc-field">
								<label for="<?php echo esc_attr( $id ); ?>-value"><?php esc_html_e( 'Value', 'wbw-auto-unit-converter' ); ?></label>
								<div class="wbwuc-input">
									<input id="<?php echo esc_attr( $id ); ?>-value" type="text" inputmode="decimal" autocomplete="off" data-k="value" aria-describedby="<?php echo esc_attr( $id ); ?>-e">
									<span class="wbwuc-unit" data-o="unit"></span>
								</div>
								<p class="wbwuc-err" id="<?php echo esc_attr( $id ); ?>-e" data-o="error" hidden></p>
							</div>
							<div class="wbwuc-pair">
								<div class="wbwuc-field">
									<label for="<?php echo esc_attr( $id ); ?>-from"><?php esc_html_e( 'From', 'wbw-auto-unit-converter' ); ?></label>
									<select class="wbwuc-select" id="<?php echo esc_attr( $id ); ?>-from" data-k="from"></select>
								</div>
								<button type="button" class="wbwuc-btn is-quiet wbwuc-swap" data-act="swap" aria-label="<?php esc_attr_e( 'Swap units', 'wbw-auto-unit-converter' ); ?>" title="<?php esc_attr_e( 'Swap units', 'wbw-auto-unit-converter' ); ?>"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M4 8h15l-4-4M20 16H5l4 4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
								<div class="wbwuc-field">
									<label for="<?php echo esc_attr( $id ); ?>-to"><?php esc_html_e( 'To', 'wbw-auto-unit-converter' ); ?></label>
									<select class="wbwuc-select" id="<?php echo esc_attr( $id ); ?>-to" data-k="to"></select>
								</div>
							</div>
							<div class="wbwuc-last">
								<?php if ( self::flag( $a['precision'], $o['precision'] ) ) : ?>
								<div class="wbwuc-field">
									<label for="<?php echo esc_attr( $id ); ?>-dec"><?php esc_html_e( 'Decimals', 'wbw-auto-unit-converter' ); ?></label>
									<select class="wbwuc-select" id="<?php echo esc_attr( $id ); ?>-dec" data-k="decimals">
										<?php foreach ( range( 0, self::MAX_DECIMALS ) as $n ) : ?>
										<option value="<?php echo esc_attr( $n ); ?>" <?php selected( $dec, $n ); ?>><?php echo esc_html( $n ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<?php endif; ?>
								<button type="button" class="wbwuc-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-auto-unit-converter' ); ?></button>
							</div>
						</div>

						<div class="wbwuc-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Your result', 'wbw-auto-unit-converter' ); ?>">
							<div class="wbwuc-top">
								<span data-o="input"></span>
								<strong data-o="result">—</strong>
								<span data-o="rate"></span>
							</div>
							<p class="wbwuc-warn" data-o="small" hidden></p>
							<dl class="wbwuc-tiles" data-o="also"></dl>
							<p class="wbwuc-sr" role="status" data-o="live"></p>
						</div>
					</div>
				</form>

				<?php if ( self::flag( $a['table'], $o['table'] ) ) : ?>
				<div class="wbwuc-common" data-o="common">
					<h4 data-o="commonTitle"></h4>
					<ul data-o="commonList"></ul>
				</div>
				<?php endif; ?>
				<?php if ( $o['note'] ) : ?><p class="wbwuc-note"><?php echo esc_html( $o['note'] ); ?></p><?php endif; ?>
			</section>
		</div>
		<?php
		// One line: wpautop must not add <p> or <br> inside the converter.
		return trim( preg_replace( '/>\s+</', '><', ob_get_clean() ) );
	}
}
