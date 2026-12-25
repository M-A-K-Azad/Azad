<?php
/**
 * Engine displacement converter: units, options, shortcode and block.
 *
 * @package WBWEngineDisplacement
 */

defined( 'ABSPATH' ) || exit;

class WBWED_Core {

	const OPTION    = 'wbwed_settings';
	const SHORTCODE = 'wbw_engine_displacement_converter';

	/** Highest accepted values in the base unit: 1,000 liters (in cc), and 1 m bore or stroke (in mm). */
	const MAX = array(
		'volume' => 1000000,
		'length' => 1000,
	);

	const MAX_CYLINDERS = 32;

	/** What the block can override. */
	const BLOCK = array( 'title', 'value', 'unit', 'start', 'bore', 'stroke', 'size_unit', 'cylinders', 'calculator', 'table' );

	/** @var int Converters printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ units */

	/** Units: name, symbol, factor to the base unit (cc or mm), decimals shown. An inch is exactly 25.4 mm. */
	public static function units() {
		return array(
			'volume' => array(
				'cc'   => array( __( 'Cubic centimeters', 'wbw-engine-displacement-converter' ), 'cc', 1, 1 ),
				'l'    => array( __( 'Liters', 'wbw-engine-displacement-converter' ), 'L', 1000, 3 ),
				'cuin' => array( __( 'Cubic inches', 'wbw-engine-displacement-converter' ), 'cu in', 16.387064, 2 ),
			),
			'length' => array(
				'mm' => array( __( 'Millimeters', 'wbw-engine-displacement-converter' ), 'mm', 1, 2 ),
				'in' => array( __( 'Inches', 'wbw-engine-displacement-converter' ), 'in', 25.4, 3 ),
			),
		);
	}

	/** Unit => "Liters (L)". */
	public static function unit_names( $kind ) {
		$out = array();
		foreach ( self::units()[ $kind ] as $id => $u ) {
			$out[ $id ] = $u[0] . ' (' . $u[1] . ')';
		}
		return $out;
	}

	/** "1,609.5" or "1609,5" as a number, else null. Keep in step with parse() in converter.js. */
	public static function number( $value ) {
		$t = is_scalar( $value ) ? (string) preg_replace( '/[\s\x{00A0}\x{202F}]+/u', '', (string) $value ) : '';
		$t = preg_match( '/^[1-9]\d{0,2}(,\d{3})+(\.\d+)?$/D', $t ) ? str_replace( ',', '', $t ) : str_replace( ',', '.', $t );
		return preg_match( '/^(\d+\.?\d*|\.\d+)$/D', $t ) ? (float) $t : null;
	}

	/** A usable number in this unit: above 0 and not over the limit. Else null. */
	public static function size( $value, $kind, $unit ) {
		$n = self::number( $value );
		return null === $n || $n <= 0 || $n * self::units()[ $kind ][ $unit ][2] > self::MAX[ $kind ] ? null : $n;
	}

	/** A whole number of cylinders, else null. */
	public static function cylinders( $value ) {
		$n = self::number( $value );
		return null === $n || $n < 1 || $n > self::MAX_CYLINDERS || floor( $n ) !== $n ? null : (int) $n;
	}

	/** Capacities for the table out of "1.0, 1.6 2.0": one decimal, 0.1 to 20 liters, sorted, 40 at most. */
	public static function capacities( $list ) {
		$out = array();
		foreach ( preg_split( '/[\s,;]+/', (string) $list ) as $part ) {
			$n = self::number( $part );
			$n = null === $n ? 0 : round( $n, 1 );
			if ( $n >= 0.1 && $n <= 20 ) {
				$out[ number_format( $n, 1, '.', '' ) ] = $n;
			}
		}
		asort( $out );
		return array_slice( array_keys( $out ), 0, 40 );
	}

	private static function pick( $value, $allowed, $fallback ) {
		$value = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/** The bore and stroke calculator: next to the converter, not offered, or alone. */
	public static function calculator_modes() {
		return array(
			'yes'  => __( 'Converter and bore and stroke calculator', 'wbw-engine-displacement-converter' ),
			'no'   => __( 'Only the converter', 'wbw-engine-displacement-converter' ),
			'only' => __( 'Only the bore and stroke calculator', 'wbw-engine-displacement-converter' ),
		);
	}

	public static function start_modes() {
		return array(
			'convert' => __( 'Convert', 'wbw-engine-displacement-converter' ),
			'bore'    => __( 'Bore and stroke', 'wbw-engine-displacement-converter' ),
		);
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'       => __( 'Engine Displacement Converter', 'wbw-engine-displacement-converter' ),
			'value'       => 1998,
			'unit'        => 'cc',
			'bore'        => 86,
			'stroke'      => 86,
			'size_unit'   => 'mm',
			'cylinders'   => 4,
			'calculator'  => 'yes',
			'start'       => 'convert',
			'table'       => 1,
			'capacities'  => '1.0, 1.2, 1.3, 1.4, 1.5, 1.6, 1.8, 2.0, 2.2, 2.4, 2.5, 2.7, 3.0, 3.5, 4.0, 5.0, 5.7, 6.2',
			'note'        => __( 'For registration, tax, insurance or ordering parts, use the displacement stated in the vehicle’s documents or by its maker.', 'wbw-engine-displacement-converter' ),
			'accent'      => '#7c2d12',
			'background'  => '#ffffff',
			'text'        => '#111827',
			'delete_data' => 0,
		);
	}

	public static function options() {
		$d = self::defaults();
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), $d );

		$o['unit']       = self::pick( $o['unit'], array_keys( self::units()['volume'] ), $d['unit'] );
		$o['size_unit']  = self::pick( $o['size_unit'], array_keys( self::units()['length'] ), $d['size_unit'] );
		$o['calculator'] = self::pick( $o['calculator'], array_keys( self::calculator_modes() ), $d['calculator'] );
		$o['start']      = self::pick( $o['start'], array_keys( self::start_modes() ), $d['start'] );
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
		load_plugin_textdomain( 'wbw-engine-displacement-converter', false, dirname( plugin_basename( WBWED_FILE ) ) . '/languages' );

		wp_register_style( 'wbwed', WBWED_URL . 'assets/converter.css', array(), WBWED_VERSION );
		wp_register_script( 'wbwed', WBWED_URL . 'assets/converter.js', array(), WBWED_VERSION, true );
		wp_localize_script(
			'wbwed',
			'WBWED_DATA',
			array(
				'units'     => self::units(),
				'max'       => self::MAX,
				'cylinders' => self::MAX_CYLINDERS,
			)
		);
		wp_localize_script(
			'wbwed',
			'WBWED_I18N',
			array(
				/* translators: 1: highest number, 2: unit */
				'range'         => __( 'Enter a number above 0, up to %1$s %2$s.', 'wbw-engine-displacement-converter' ),
				/* translators: 1: highest number */
				'whole'         => __( 'Enter a whole number from 1 to %1$s.', 'wbw-engine-displacement-converter' ),
				'converted'     => __( 'Converted displacement', 'wbw-engine-displacement-converter' ),
				'calculated'    => __( 'Calculated displacement', 'wbw-engine-displacement-converter' ),
				'aboutConvert'  => __( 'Converted from the number you entered. The rounded capacity is the short name used for an engine, not its exact size.', 'wbw-engine-displacement-converter' ),
				'aboutBore'     => __( 'Calculated from the dimensions you entered. This is not the maker’s rated figure: that one can differ slightly, because bore and stroke are often published as rounded numbers.', 'wbw-engine-displacement-converter' ),
				'empty'         => __( 'Enter a displacement to convert it.', 'wbw-engine-displacement-converter' ),
				'emptyBore'     => __( 'Enter the bore, the stroke and the number of cylinders.', 'wbw-engine-displacement-converter' ),
				'rounded'       => __( 'Rounded engine capacity', 'wbw-engine-displacement-converter' ),
				'small'         => __( 'Engines under 1 liter are usually named in cc.', 'wbw-engine-displacement-converter' ),
				'perCylinder'   => __( 'One cylinder', 'wbw-engine-displacement-converter' ),
				'ratio'         => __( 'Bore ÷ stroke', 'wbw-engine-displacement-converter' ),
				'oversquare'    => __( 'oversquare: the bore is larger than the stroke', 'wbw-engine-displacement-converter' ),
				'square'        => __( 'square: bore and stroke are equal', 'wbw-engine-displacement-converter' ),
				'undersquare'   => __( 'undersquare: the stroke is larger than the bore', 'wbw-engine-displacement-converter' ),
				'formula'       => __( 'Calculation', 'wbw-engine-displacement-converter' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwed-block', WBWED_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWED_VERSION, true );
		wp_localize_script(
			'wbwed-block',
			'WBWED_BLOCK',
			array(
				'unit'       => self::unit_names( 'volume' ),
				'size_unit'  => self::unit_names( 'length' ),
				'calculator' => self::calculator_modes(),
				'start'      => self::start_modes(),
				'table'      => array(
					'yes' => __( 'Show', 'wbw-engine-displacement-converter' ),
					'no'  => __( 'Hide', 'wbw-engine-displacement-converter' ),
				),
			)
		);
		register_block_type(
			'wbw/engine-displacement-converter',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Engine Displacement Converter', 'wbw-engine-displacement-converter' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwed-block',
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

	/** The number in the shortcode or, when it cannot be used, the one in the settings with its own unit. */
	private static function start_value( $raw, $kind, $unit, $fallback, $fallback_unit ) {
		$n = self::size( $raw, $kind, $unit );
		if ( null !== $n ) {
			return $n;
		}
		$units = self::units()[ $kind ];
		return $unit === $fallback_unit ? $fallback : round( $fallback * $units[ $fallback_unit ][2] / $units[ $unit ][2], $units[ $unit ][3] );
	}

	/**
	 * [wbw_engine_displacement_converter value="350" unit="cc|l|cuin" start="convert|bore"
	 *  bore="86" stroke="86" size_unit="mm|in" cylinders="4" calculator="yes|no|only" table="yes|no" capacities="1.6, 2.0" title="none"]
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts( array_fill_keys( array_merge( self::BLOCK, array( 'capacities' ) ), '' ), is_array( $atts ) ? $atts : array(), self::SHORTCODE );
		wp_enqueue_style( 'wbwed' );
		wp_enqueue_script( 'wbwed' );

		$unit  = self::pick( $a['unit'], array_keys( self::units()['volume'] ), $o['unit'] );
		$sizes = self::pick( $a['size_unit'], array_keys( self::units()['length'] ), $o['size_unit'] );
		$calc  = self::pick( $a['calculator'], array_keys( self::calculator_modes() ), $o['calculator'] );
		$cyl   = self::cylinders( $a['cylinders'] );
		// A bore or stroke without a displacement: that is what this page is about.
		$first = '' === $a['value'] && ( '' !== $a['bore'] || '' !== $a['stroke'] ) ? 'bore' : $o['start'];
		$first = self::pick( $a['start'], array_keys( self::start_modes() ), $first );
		$mode  = 'yes' === $calc ? $first : ( 'only' === $calc ? 'bore' : 'convert' );

		$title  = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title  = 'none' === $title ? '' : $title;
		$list   = self::capacities( $a['capacities'] );
		$list   = $list ? $list : self::capacities( $o['capacities'] );
		$config = array(
			'mode'      => $mode,
			'value'     => self::start_value( $a['value'], 'volume', $unit, $o['value'], $o['unit'] ),
			'unit'      => $unit,
			'bore'      => self::start_value( $a['bore'], 'length', $sizes, $o['bore'], $o['size_unit'] ),
			'stroke'    => self::start_value( $a['stroke'], 'length', $sizes, $o['stroke'], $o['size_unit'] ),
			'sizes'     => $sizes,
			'cylinders' => null === $cyl ? $o['cylinders'] : $cyl,
		);

		++self::$count;
		$id    = 'wbwed-' . self::$count;
		$style = sprintf( '--wbwed-a:%1$s;--wbwed-ai:%2$s;--wbwed-bg:%3$s;--wbwed-t:%4$s', $o['accent'], self::ink( $o['accent'] ), $o['background'], $o['text'] );

		ob_start();
		?>
		<div class="wbwed" data-wbwed="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwed-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Engine displacement converter', 'wbw-engine-displacement-converter' ) ); ?>">
				<?php if ( $title ) : ?><header class="wbwed-head"><h3 class="wbwed-title"><?php echo esc_html( $title ); ?></h3></header><?php endif; ?>
				<noscript><p class="wbwed-warn"><?php esc_html_e( 'Please turn on JavaScript to use the converter.', 'wbw-engine-displacement-converter' ); ?></p></noscript>

				<form novalidate>
					<?php if ( 'yes' === $calc ) : ?>
					<fieldset class="wbwed-modes">
						<legend class="wbwed-sr"><?php esc_html_e( 'What do you know?', 'wbw-engine-displacement-converter' ); ?></legend>
						<?php foreach ( self::start_modes() as $key => $label ) : ?>
						<label><input type="radio" name="<?php echo esc_attr( $id ); ?>-mode" value="<?php echo esc_attr( $key ); ?>" data-mode <?php checked( $mode, $key ); ?>><span><?php echo esc_html( $label ); ?></span></label>
						<?php endforeach; ?>
					</fieldset>
					<?php endif; ?>

					<?php if ( 'only' !== $calc ) : ?>
					<div class="wbwed-fields is-two" data-p="convert"<?php echo 'convert' === $mode ? '' : ' hidden'; ?>>
						<?php
						self::field( $id, 'value', __( 'Engine displacement', 'wbw-engine-displacement-converter' ) );
						self::choose( $id, 'unit', __( 'Unit', 'wbw-engine-displacement-converter' ), 'volume', $unit );
						?>
					</div>
					<?php endif; ?>
					<?php if ( 'no' !== $calc ) : ?>
					<div class="wbwed-fields is-four" data-p="bore"<?php echo 'bore' === $mode ? '' : ' hidden'; ?>>
						<?php
						self::choose( $id, 'sizes', __( 'Sizes in', 'wbw-engine-displacement-converter' ), 'length', $sizes );
						self::field( $id, 'bore', __( 'Bore', 'wbw-engine-displacement-converter' ) );
						self::field( $id, 'stroke', __( 'Stroke', 'wbw-engine-displacement-converter' ) );
						self::field( $id, 'cylinders', __( 'Cylinders', 'wbw-engine-displacement-converter' ) );
						?>
					</div>
					<?php endif; ?>
				</form>

				<div class="wbwed-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Result', 'wbw-engine-displacement-converter' ); ?>"></div>
				<div class="wbwed-tools"><button type="button" class="wbwed-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-engine-displacement-converter' ); ?></button></div>
				<p class="wbwed-sr" role="status" data-o="live"></p>

				<?php if ( self::flag( $a['table'], $o['table'] ) && $list ) : ?>
				<table class="wbwed-table">
					<caption><?php esc_html_e( 'Common engine capacities', 'wbw-engine-displacement-converter' ); ?><small><?php esc_html_e( 'The last column shows which exact sizes are rounded to each capacity.', 'wbw-engine-displacement-converter' ); ?></small></caption>
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'Liters', 'wbw-engine-displacement-converter' ); ?></th>
						<th scope="col"><?php esc_html_e( 'cc', 'wbw-engine-displacement-converter' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Cubic inches', 'wbw-engine-displacement-converter' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Exact cc', 'wbw-engine-displacement-converter' ); ?></th>
					</tr></thead>
					<tbody>
						<?php foreach ( $list as $l ) : ?>
						<tr data-l="<?php echo esc_attr( $l ); ?>">
							<th scope="row"><?php echo esc_html( $l . ' L' ); ?></th>
							<td><?php echo esc_html( number_format( $l * 1000 ) ); ?></td>
							<td><?php echo esc_html( number_format( $l * 1000 / 16.387064, 1 ) ); ?></td>
							<td><?php echo esc_html( number_format( $l * 1000 - 50 ) . '–' . number_format( $l * 1000 + 49 ) ); ?></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<?php endif; ?>
				<?php if ( $o['note'] ) : ?><p class="wbwed-note"><?php echo esc_html( $o['note'] ); ?></p><?php endif; ?>
			</section>
		</div>
		<?php
		// One line: wpautop must not add <p> or <br> inside the converter.
		return trim( preg_replace( '/>\s+</', '><', ob_get_clean() ) );
	}

	private static function field( $id, $key, $label ) {
		?>
		<div class="wbwed-field">
			<label for="<?php echo esc_attr( "$id-$key" ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wbwed-input">
				<input id="<?php echo esc_attr( "$id-$key" ); ?>" type="text" inputmode="<?php echo 'cylinders' === $key ? 'numeric' : 'decimal'; ?>" autocomplete="off" data-k="<?php echo esc_attr( $key ); ?>" aria-describedby="<?php echo esc_attr( "$id-$key-e" ); ?>">
				<span class="wbwed-unit"></span>
			</div>
			<p class="wbwed-err" id="<?php echo esc_attr( "$id-$key-e" ); ?>" hidden></p>
		</div>
		<?php
	}

	private static function choose( $id, $key, $label, $kind, $now ) {
		?>
		<div class="wbwed-field">
			<label for="<?php echo esc_attr( "$id-$key" ); ?>"><?php echo esc_html( $label ); ?></label>
			<select class="wbwed-select" id="<?php echo esc_attr( "$id-$key" ); ?>" data-k="<?php echo esc_attr( $key ); ?>">
				<?php foreach ( self::units()[ $kind ] as $u => $unit ) : ?>
				<option value="<?php echo esc_attr( $u ); ?>" <?php selected( $now, $u ); ?>><?php echo esc_html( $unit[0] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}
}
