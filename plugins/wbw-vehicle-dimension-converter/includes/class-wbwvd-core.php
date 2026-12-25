<?php
/**
 * Vehicle dimension converter: measurements, units, options, shortcode and block.
 *
 * @package WBWVehicleDimensions
 */

defined( 'ABSPATH' ) || exit;

class WBWVD_Core {

	const OPTION    = 'wbwvd_settings';
	const SHORTCODE = 'wbw_vehicle_dimension_converter';

	/** Highest accepted size in the base unit: 100 m, and 1,000,000 liters. */
	const MAX = array(
		'length' => 100000,
		'volume' => 1000000,
	);

	/** What the block can override. */
	const BLOCK = array( 'title', 'name', 'length', 'width', 'height', 'wheelbase', 'clearance', 'cargo', 'unit', 'volume', 'compare' );

	/** @var int Converters printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ measurements and units */

	/** Measurement => its name and kind of unit. */
	public static function fields() {
		return array(
			'length'    => array( __( 'Length', 'wbw-vehicle-dimension-converter' ), 'length' ),
			'width'     => array( __( 'Width', 'wbw-vehicle-dimension-converter' ), 'length' ),
			'height'    => array( __( 'Height', 'wbw-vehicle-dimension-converter' ), 'length' ),
			'wheelbase' => array( __( 'Wheelbase', 'wbw-vehicle-dimension-converter' ), 'length' ),
			'clearance' => array( __( 'Ground clearance', 'wbw-vehicle-dimension-converter' ), 'length' ),
			'cargo'     => array( __( 'Cargo volume', 'wbw-vehicle-dimension-converter' ), 'volume' ),
		);
	}

	/** Units: name, symbol, factor to the base unit (mm or liters), decimals shown. An inch is exactly 25.4 mm. */
	public static function units() {
		return array(
			'length' => array(
				'mm' => array( __( 'Millimeters', 'wbw-vehicle-dimension-converter' ), 'mm', 1, 1 ),
				'cm' => array( __( 'Centimeters', 'wbw-vehicle-dimension-converter' ), 'cm', 10, 2 ),
				'm'  => array( __( 'Meters', 'wbw-vehicle-dimension-converter' ), 'm', 1000, 3 ),
				'in' => array( __( 'Inches', 'wbw-vehicle-dimension-converter' ), 'in', 25.4, 2 ),
				'ft' => array( __( 'Feet', 'wbw-vehicle-dimension-converter' ), 'ft', 304.8, 2 ),
			),
			'volume' => array(
				'l'   => array( __( 'Liters', 'wbw-vehicle-dimension-converter' ), 'L', 1, 1 ),
				'ft3' => array( __( 'Cubic feet', 'wbw-vehicle-dimension-converter' ), 'cu ft', 28.316846592, 2 ),
			),
		);
	}

	/** Unit => "Millimeters (mm)". */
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

	/** A usable size in this unit: above 0 and not over the limit. Else null. */
	public static function size( $value, $kind, $unit ) {
		$n = self::number( $value );
		return null === $n || $n <= 0 || $n * self::units()[ $kind ][ $unit ][2] > self::MAX[ $kind ] ? null : $n;
	}

	/** The same size in another unit, rounded to the decimals of that unit. Tiny sizes keep two digits. */
	public static function convert( $n, $kind, $from, $to ) {
		$units = self::units()[ $kind ];
		if ( $from === $to ) {
			return $n;
		}
		$n     = $n * $units[ $from ][2] / $units[ $to ][2];
		$round = round( $n, $units[ $to ][3] );
		return $round > 0 ? $round : (float) sprintf( '%.1e', $n );
	}

	private static function pick( $value, $allowed, $fallback ) {
		$value = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';
		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/** Known measurements out of a list, in our order. */
	public static function only( $list ) {
		$list = is_array( $list ) ? $list : preg_split( '/[\s,]+/', strtolower( (string) $list ) );
		return array_values( array_intersect( array_keys( self::fields() ), $list ) );
	}

	/** Comparison with a second vehicle: open at the start, closed at the start, or not offered. */
	public static function compare_modes() {
		return array(
			'no'    => __( 'Visitors can open it', 'wbw-vehicle-dimension-converter' ),
			'yes'   => __( 'Open from the start', 'wbw-vehicle-dimension-converter' ),
			'never' => __( 'Not offered', 'wbw-vehicle-dimension-converter' ),
		);
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		$keys = array_keys( self::fields() );
		return array(
			'title'       => __( 'Vehicle Dimension Converter', 'wbw-vehicle-dimension-converter' ),
			'unit'        => 'mm',
			'volume'      => 'l',
			'name_a'      => __( 'Vehicle A', 'wbw-vehicle-dimension-converter' ),
			'name_b'      => __( 'Vehicle B', 'wbw-vehicle-dimension-converter' ),
			'a'           => array_combine( $keys, array( 4500, 1800, 1500, 2700, 150, 450 ) ),
			'b'           => array_combine( $keys, array( 4700, 1850, 1650, 2750, 200, 550 ) ),
			'fields'      => $keys,
			'compare'     => 'no',
			'guide'       => 1,
			'note'        => __( 'The sizes shown first are examples. Take real sizes from the vehicle’s manual. Check whether the width includes the mirrors, and compare cargo volumes only when both were measured the same way.', 'wbw-vehicle-dimension-converter' ),
			'accent'      => '#4d7c0f',
			'background'  => '#ffffff',
			'text'        => '#111827',
			'delete_data' => 0,
		);
	}

	public static function options() {
		$d = self::defaults();
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), $d );

		$o['unit']    = self::pick( $o['unit'], array_keys( self::units()['length'] ), $d['unit'] );
		$o['volume']  = self::pick( $o['volume'], array_keys( self::units()['volume'] ), $d['volume'] );
		$o['compare'] = self::pick( $o['compare'], array_keys( self::compare_modes() ), $d['compare'] );
		$o['fields']  = self::only( $o['fields'] );
		$o['fields']  = $o['fields'] ? $o['fields'] : $d['fields'];
		foreach ( array( 'a', 'b' ) as $v ) {
			$o[ $v ] = array_intersect_key( (array) $o[ $v ], $d[ $v ] ) + array_fill_keys( array_keys( $d[ $v ] ), '' );
		}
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
		load_plugin_textdomain( 'wbw-vehicle-dimension-converter', false, dirname( plugin_basename( WBWVD_FILE ) ) . '/languages' );

		wp_register_style( 'wbwvd', WBWVD_URL . 'assets/converter.css', array(), WBWVD_VERSION );
		wp_register_script( 'wbwvd', WBWVD_URL . 'assets/converter.js', array(), WBWVD_VERSION, true );
		wp_localize_script(
			'wbwvd',
			'WBWVD_DATA',
			array(
				'units'  => self::units(),
				'max'    => self::MAX,
				'fields' => self::fields(),
			)
		);
		wp_localize_script(
			'wbwvd',
			'WBWVD_I18N',
			array(
				/* translators: 1: highest number, 2: unit */
				'range'       => __( 'Enter a number above 0, up to %1$s %2$s.', 'wbw-vehicle-dimension-converter' ),
				/* translators: 1: vehicle name */
				'sizes'       => __( '%1$s: sizes', 'wbw-vehicle-dimension-converter' ),
				/* translators: 1: vehicle name */
				'cargo'       => __( '%1$s: cargo volume', 'wbw-vehicle-dimension-converter' ),
				/* translators: 1: first vehicle, 2: second vehicle */
				'versus'      => __( '%2$s compared with %1$s', 'wbw-vehicle-dimension-converter' ),
				'measurement' => __( 'Measurement', 'wbw-vehicle-dimension-converter' ),
				'difference'  => __( 'Difference', 'wbw-vehicle-dimension-converter' ),
				'same'        => __( 'Same', 'wbw-vehicle-dimension-converter' ),
				'empty'       => __( 'Enter a size to see it in every unit.', 'wbw-vehicle-dimension-converter' ),
				'emptyBoth'   => __( 'Enter the same measurement for both vehicles to compare them.', 'wbw-vehicle-dimension-converter' ),
				/* translators: 1: vehicle name */
				'wheelbase'   => __( '%1$s: the wheelbase is not shorter than the vehicle. Please check both numbers.', 'wbw-vehicle-dimension-converter' ),
				/* translators: 1: vehicle name */
				'clearance'   => __( '%1$s: the ground clearance is not smaller than the height. Please check both numbers.', 'wbw-vehicle-dimension-converter' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwvd-block', WBWVD_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWVD_VERSION, true );
		wp_localize_script(
			'wbwvd-block',
			'WBWVD_BLOCK',
			array(
				'fields'  => wp_list_pluck( self::fields(), 0 ),
				'unit'    => self::unit_names( 'length' ),
				'volume'  => self::unit_names( 'volume' ),
				'compare' => self::compare_modes(),
			)
		);
		register_block_type(
			'wbw/vehicle-dimension-converter',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Vehicle Dimension Converter', 'wbw-vehicle-dimension-converter' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwvd-block',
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

	/**
	 * [wbw_vehicle_dimension_converter name="My van" length="5000" width="1900" unit="mm" cargo="6000" volume="l"
	 *  name2="Other van" length2="5300" compare="yes|no|never" fields="length,width" guide="yes|no" title="none"]
	 * As soon as one size is given, no example sizes are filled in.
	 */
	public static function shortcode( $atts ) {
		$o     = self::options();
		$all   = self::fields();
		$names = array_merge( self::BLOCK, array( 'name2', 'fields', 'guide' ) );
		foreach ( $all as $key => $field ) {
			$names[] = $key . '2';
		}
		$a = shortcode_atts( array_fill_keys( $names, '' ), is_array( $atts ) ? $atts : array(), self::SHORTCODE );
		wp_enqueue_style( 'wbwvd' );
		wp_enqueue_script( 'wbwvd' );

		$unit = array(
			'length' => self::pick( $a['unit'], array_keys( self::units()['length'] ), $o['unit'] ),
			'volume' => self::pick( $a['volume'], array_keys( self::units()['volume'] ), $o['volume'] ),
		);
		$own  = false;
		foreach ( $all as $key => $field ) {
			$own = $own || '' !== $a[ $key ] || '' !== $a[ $key . '2' ];
		}
		$shown = self::only( $a['fields'] );
		$shown = $shown ? $shown : $o['fields'];
		$start = array();
		foreach ( array( 'a' => '', 'b' => '2' ) as $v => $suffix ) {
			$start[ $v ] = array( 'name' => '' !== $a[ 'name' . $suffix ] ? $a[ 'name' . $suffix ] : $o[ 'name_' . $v ] );
			foreach ( $shown as $key ) {
				$kind = $all[ $key ][1];
				$n    = self::size( $own ? $a[ $key . $suffix ] : $o[ $v ][ $key ], $kind, $own ? $unit[ $kind ] : $o[ 'length' === $kind ? 'unit' : 'volume' ] );
				if ( null !== $n && ! $own ) {
					$n = self::convert( $n, $kind, $o[ 'length' === $kind ? 'unit' : 'volume' ], $unit[ $kind ] );
				}
				$start[ $v ][ $key ] = null === $n ? '' : $n;
			}
		}
		$compare = self::pick( $a['compare'], array_keys( self::compare_modes() ), $o['compare'] );
		$title   = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title   = 'none' === $title ? '' : $title;
		$config  = array(
			'start'   => $start,
			'unit'    => $unit,
			'compare' => 'yes' === $compare,
		);
		$lengths = array_diff( $shown, array( 'cargo' ) );

		++self::$count;
		$id    = 'wbwvd-' . self::$count;
		$style = sprintf( '--wbwvd-a:%1$s;--wbwvd-ai:%2$s;--wbwvd-bg:%3$s;--wbwvd-t:%4$s', $o['accent'], self::ink( $o['accent'] ), $o['background'], $o['text'] );

		ob_start();
		?>
		<div class="wbwvd" data-wbwvd="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwvd-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Vehicle dimension converter', 'wbw-vehicle-dimension-converter' ) ); ?>">
				<?php if ( $title ) : ?><header class="wbwvd-head"><h3 class="wbwvd-title"><?php echo esc_html( $title ); ?></h3></header><?php endif; ?>
				<noscript><p class="wbwvd-warn"><?php esc_html_e( 'Please turn on JavaScript to use the converter.', 'wbw-vehicle-dimension-converter' ); ?></p></noscript>

				<form novalidate>
					<div class="wbwvd-vehicles">
						<?php foreach ( 'never' === $compare ? array( 'a' ) : array( 'a', 'b' ) as $v ) : ?>
						<fieldset class="wbwvd-vehicle" data-v="<?php echo esc_attr( $v ); ?>"<?php echo 'b' === $v && 'yes' !== $compare ? ' hidden' : ''; ?>>
							<legend class="wbwvd-sr"><?php echo esc_html( 'a' === $v ? __( 'First vehicle', 'wbw-vehicle-dimension-converter' ) : __( 'Second vehicle', 'wbw-vehicle-dimension-converter' ) ); ?></legend>
							<div class="wbwvd-sizes">
							<div class="wbwvd-field is-wide">
								<label for="<?php echo esc_attr( "$id-$v-name" ); ?>"><?php esc_html_e( 'Vehicle name', 'wbw-vehicle-dimension-converter' ); ?></label>
								<div class="wbwvd-input"><input id="<?php echo esc_attr( "$id-$v-name" ); ?>" type="text" maxlength="40" autocomplete="off" data-k="name"></div>
							</div>
							<?php
							foreach ( array( 'length' => __( 'Sizes in', 'wbw-vehicle-dimension-converter' ), 'volume' => __( 'Cargo volume in', 'wbw-vehicle-dimension-converter' ) ) as $kind => $label ) :
								if ( 'length' === $kind ? ! $lengths : ! in_array( 'cargo', $shown, true ) ) {
									continue;
								}
								?>
							<div class="wbwvd-field">
								<label for="<?php echo esc_attr( "$id-$v-u$kind" ); ?>"><?php echo esc_html( $label ); ?></label>
								<select class="wbwvd-select" id="<?php echo esc_attr( "$id-$v-u$kind" ); ?>" data-u="<?php echo esc_attr( $kind ); ?>">
									<?php foreach ( self::unit_names( $kind ) as $u => $text ) : ?>
									<option value="<?php echo esc_attr( $u ); ?>" <?php selected( $unit[ $kind ], $u ); ?>><?php echo esc_html( $text ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<?php endforeach; ?>
							</div>
							<div class="wbwvd-sizes">
								<?php foreach ( $shown as $key ) : ?>
								<div class="wbwvd-field">
									<label for="<?php echo esc_attr( "$id-$v-$key" ); ?>"><?php echo esc_html( $all[ $key ][0] ); ?></label>
									<div class="wbwvd-input">
										<input id="<?php echo esc_attr( "$id-$v-$key" ); ?>" type="text" inputmode="decimal" autocomplete="off" data-k="<?php echo esc_attr( $key ); ?>" aria-describedby="<?php echo esc_attr( "$id-$v-$key-e" ); ?>">
										<span class="wbwvd-unit"></span>
									</div>
									<p class="wbwvd-err" id="<?php echo esc_attr( "$id-$v-$key-e" ); ?>" hidden></p>
								</div>
								<?php endforeach; ?>
							</div>
						</fieldset>
						<?php endforeach; ?>
					</div>
					<div class="wbwvd-tools">
						<?php if ( 'never' !== $compare ) : ?>
						<label class="wbwvd-check"><input type="checkbox" data-act="compare" <?php checked( 'yes', $compare ); ?>><span><?php esc_html_e( 'Compare with a second vehicle', 'wbw-vehicle-dimension-converter' ); ?></span></label>
						<?php endif; ?>
						<button type="button" class="wbwvd-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-vehicle-dimension-converter' ); ?></button>
					</div>
				</form>

				<div class="wbwvd-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Converted measurements', 'wbw-vehicle-dimension-converter' ); ?>">
					<div data-o="warn"></div>
					<div data-o="versus"></div>
					<div data-o="a"></div>
					<div data-o="b"></div>
				</div>
				<p class="wbwvd-sr" role="status" data-o="live"></p>

				<?php
				if ( self::flag( $a['guide'], $o['guide'] ) ) {
					self::guide( $shown );
				}
				?>
				<?php if ( $o['note'] ) : ?><p class="wbwvd-note"><?php echo esc_html( $o['note'] ); ?></p><?php endif; ?>
			</section>
		</div>
		<?php
		// One line: wpautop must not add <p> or <br> inside the converter.
		return trim( preg_replace( '/>\s+</', '><', ob_get_clean() ) );
	}

	/** Drawing with numbers, and what each number means. */
	private static function guide( $shown ) {
		$help = array(
			'length'    => __( 'from the front bumper to the rear bumper', 'wbw-vehicle-dimension-converter' ),
			'width'     => __( 'across the body; some makers include the mirrors', 'wbw-vehicle-dimension-converter' ),
			'height'    => __( 'from the ground to the highest point of the roof', 'wbw-vehicle-dimension-converter' ),
			'wheelbase' => __( 'from the center of the front wheel to the center of the rear wheel', 'wbw-vehicle-dimension-converter' ),
			'clearance' => __( 'from the ground to the lowest point under the vehicle', 'wbw-vehicle-dimension-converter' ),
			'cargo'     => __( 'the space for luggage or goods', 'wbw-vehicle-dimension-converter' ),
		);
		// Dimension lines and the place of the number.
		$marks = array(
			'length'    => array( 'M50 222H410M50 214v16M410 214v16', 230, 222 ),
			'width'     => array( 'M480 222H620M480 214v16M620 214v16', 550, 222 ),
			'height'    => array( 'M22 50V170M14 50h16M14 170h16', 22, 110 ),
			'wheelbase' => array( 'M125 194H335M125 186v16M335 186v16', 230, 194 ),
			'clearance' => array( 'M528 146V170M519 146h18', 556, 158 ),
			'cargo'     => array( '', 374, 112 ),
		);
		$n     = 0;
		$svg   = '';
		$list  = '';
		foreach ( self::fields() as $key => $field ) {
			if ( ! in_array( $key, $shown, true ) ) {
				continue;
			}
			++$n;
			$m     = $marks[ $key ];
			$svg  .= sprintf( '<g class="wbwvd-mark"><path d="%1$s"/><circle cx="%2$d" cy="%3$d" r="12"/><text x="%2$d" y="%4$d">%5$d</text></g>', esc_attr( $m[0] ), $m[1], $m[2], $m[2] + 5, $n );
			$list .= '<li><b>' . esc_html( $field[0] ) . '</b>: ' . esc_html( $help[ $key ] ) . '</li>';
		}
		?>
		<div class="wbwvd-guide">
			<h4><?php esc_html_e( 'What is measured', 'wbw-vehicle-dimension-converter' ); ?></h4>
			<div class="wbwvd-guide-in">
				<svg viewBox="0 0 640 240" aria-hidden="true" focusable="false">
					<path class="wbwvd-ground" d="M40 170H420M470 170H630"/>
					<path class="wbwvd-bodywork" d="M50 146V122Q52 108 72 104L142 94L182 56Q188 50 198 50H318Q330 50 340 58L384 94Q410 96 410 112V146Z"/>
					<path class="wbwvd-glass" d="M160 94L192 62H246V94ZM256 62H312L340 94H256Z"/>
					<circle class="wbwvd-wheel" cx="125" cy="146" r="24"/><circle class="wbwvd-hub" cx="125" cy="146" r="10"/>
					<circle class="wbwvd-wheel" cx="335" cy="146" r="24"/><circle class="wbwvd-hub" cx="335" cy="146" r="10"/>
					<path class="wbwvd-wheel" d="M486 130h24v40h-24zM590 130h24v40h-24z"/>
					<path class="wbwvd-bodywork" d="M480 146V108Q480 98 492 94L506 58Q509 50 518 50H582Q591 50 594 58L608 94Q620 98 620 108V146Z"/>
					<path class="wbwvd-glass" d="M506 92L518 60H582L594 92Z"/>
					<?php echo $svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
				</svg>
				<ol><?php echo $list; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></ol>
			</div>
		</div>
		<?php
	}
}
