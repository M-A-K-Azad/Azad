<?php
/**
 * Fuel economy converter: units, options, shortcode and block.
 *
 * @package WBWFuelEconomy
 */

defined( 'ABSPATH' ) || exit;

class WBWMPG_Core {

	const OPTION    = 'wbwmpg_settings';
	const SHORTCODE = 'wbw_fuel_economy_converter';

	/** Accepted fuel economy in km/L: 10,000 to 0.1 liters per 100 km. */
	const MIN = 0.01;
	const MAX = 1000;

	/** Exact by definition: kilometers in a mile, liters in a US and in a UK (imperial) gallon. */
	const MILE   = 1.609344;
	const US_GAL = 3.785411784;
	const UK_GAL = 4.54609;

	/** What the block can override. */
	const BLOCK = array( 'title', 'value', 'from', 'to', 'table', 'gallons' );

	/** @var int Converters printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ units */

	/**
	 * Units: symbol, name, factor, fuel per distance?
	 * km/L = value × factor or, for a unit of fuel per distance, factor ÷ value.
	 */
	public static function units() {
		return array(
			'kml'    => array( __( 'km/L', 'wbw-fuel-economy-converter' ), __( 'Kilometers per liter', 'wbw-fuel-economy-converter' ), 1, false ),
			'l100km' => array( __( 'L/100 km', 'wbw-fuel-economy-converter' ), __( 'Liters per 100 kilometers', 'wbw-fuel-economy-converter' ), 100, true ),
			'usmpg'  => array( __( 'US MPG', 'wbw-fuel-economy-converter' ), __( 'Miles per US gallon', 'wbw-fuel-economy-converter' ), self::MILE / self::US_GAL, false ),
			'ukmpg'  => array( __( 'UK MPG', 'wbw-fuel-economy-converter' ), __( 'Miles per UK (imperial) gallon', 'wbw-fuel-economy-converter' ), self::MILE / self::UK_GAL, false ),
		);
	}

	/** Unit => "km/L – Kilometers per liter". */
	public static function unit_names() {
		$out = array();
		foreach ( self::units() as $id => $u ) {
			$out[ $id ] = $u[0] . ' – ' . $u[1];
		}
		return $out;
	}

	/** Converts a value above 0, by way of km/L. */
	public static function convert( $value, $from, $to ) {
		$units = self::units();
		$kml   = $units[ $from ][3] ? $units[ $from ][2] / $value : $value * $units[ $from ][2];
		return $units[ $to ][3] ? $units[ $to ][2] / $kml : $kml / $units[ $to ][2];
	}

	/** "1,609.5" or "1609,5" as a number, else null. Keep in step with parse() in converter.js. */
	public static function number( $value ) {
		$t = is_scalar( $value ) ? (string) preg_replace( '/[\s\x{00A0}\x{202F}]+/u', '', (string) $value ) : '';
		$t = preg_match( '/^[1-9]\d{0,2}(,\d{3})+(\.\d+)?$/D', $t ) ? str_replace( ',', '', $t ) : str_replace( ',', '.', $t );
		return preg_match( '/^(\d+\.?\d*|\.\d+)$/D', $t ) ? (float) $t : null;
	}

	/** A usable number in this unit, else null. */
	public static function size( $value, $unit ) {
		$n = self::number( $value );
		if ( null === $n || $n <= 0 ) {
			return null;
		}
		$kml = self::convert( $n, $unit, 'kml' );
		return $kml < self::MIN * ( 1 - 1e-12 ) || $kml > self::MAX * ( 1 + 1e-12 ) ? null : $n;
	}

	/** "L/100 km", "us-mpg" or "kml" → unit, else ''. */
	public static function unit( $text ) {
		$id = is_scalar( $text ) ? preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $text ) ) : '';
		return isset( self::units()[ $id ] ) ? $id : '';
	}

	/** Example values out of "5, 7.5 10": usable in this unit, sorted, 30 at most. */
	public static function examples( $list, $unit ) {
		$out = array();
		foreach ( preg_split( '/[\s,;]+/', (string) $list ) as $part ) {
			$n = self::size( $part, $unit );
			if ( null !== $n && round( $n, 2 ) > 0 ) {
				$out[ (string) round( $n, 2 ) ] = round( $n, 2 );
			}
		}
		sort( $out );
		return array_slice( $out, 0, 30 );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'         => __( 'Fuel Economy Converter', 'wbw-fuel-economy-converter' ),
			'value'         => 30,
			'from'          => 'usmpg',
			'to'            => 'l100km',
			'table'         => 1,
			'examples'      => '4, 5, 6, 7, 8, 10, 12, 15',
			'examples_unit' => 'l100km',
			'gallons'       => 1,
			'note'          => __( 'Real fuel economy depends on speed, traffic, load and weather, and can differ from the figure of the vehicle’s maker.', 'wbw-fuel-economy-converter' ),
			'accent'        => '#1e3a8a',
			'background'    => '#ffffff',
			'text'          => '#111827',
			'delete_data'   => 0,
		);
	}

	public static function options() {
		$d = self::defaults();
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), $d );

		foreach ( array( 'from', 'to', 'examples_unit' ) as $key ) {
			$o[ $key ] = self::unit( $o[ $key ] ) ? self::unit( $o[ $key ] ) : $d[ $key ];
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
		load_plugin_textdomain( 'wbw-fuel-economy-converter', false, dirname( plugin_basename( WBWMPG_FILE ) ) . '/languages' );

		wp_register_style( 'wbwmpg', WBWMPG_URL . 'assets/converter.css', array(), WBWMPG_VERSION );
		wp_register_script( 'wbwmpg', WBWMPG_URL . 'assets/converter.js', array(), WBWMPG_VERSION, true );
		wp_localize_script(
			'wbwmpg',
			'WBWMPG_DATA',
			array(
				'units' => self::units(),
				'min'   => self::MIN,
				'max'   => self::MAX,
			)
		);
		wp_localize_script(
			'wbwmpg',
			'WBWMPG_I18N',
			array(
				/* translators: 1: lowest number, 2: highest number */
				'range'       => __( 'Enter a number from %1$s to %2$s.', 'wbw-fuel-economy-converter' ),
				'empty'       => __( 'Enter a fuel economy to convert it.', 'wbw-fuel-economy-converter' ),
				'calculation' => __( 'Calculation', 'wbw-fuel-economy-converter' ),
				'direction'   => __( 'With L/100 km, a lower number means less fuel. With km/L and MPG, a higher number means less fuel.', 'wbw-fuel-economy-converter' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwmpg-block', WBWMPG_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWMPG_VERSION, true );
		$show = array(
			'yes' => __( 'Show', 'wbw-fuel-economy-converter' ),
			'no'  => __( 'Hide', 'wbw-fuel-economy-converter' ),
		);
		wp_localize_script(
			'wbwmpg-block',
			'WBWMPG_BLOCK',
			array(
				'from'    => self::unit_names(),
				'to'      => self::unit_names(),
				'table'   => $show,
				'gallons' => $show,
			)
		);
		register_block_type(
			'wbw/fuel-economy-converter',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Fuel Economy Converter', 'wbw-fuel-economy-converter' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwmpg-block',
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

	/** yes or no in a shortcode; anything else keeps the setting. */
	private static function flag( $value, $fallback ) {
		$value = strtolower( trim( (string) $value ) );
		if ( in_array( $value, array( 'yes', '1', 'true', 'on' ), true ) ) {
			return true;
		}
		return in_array( $value, array( 'no', '0', 'false', 'off' ), true ) ? false : (bool) $fallback;
	}

	/** The two units of a converter. They always differ: a unit named on the page wins over the settings. */
	private static function pair( $from, $to, $o ) {
		$a = self::unit( $from );
		$b = self::unit( $to );
		$x = $a ? $a : $o['from'];
		$y = $b ? $b : $o['to'];
		if ( $x === $y ) {
			if ( $a || ! $b ) {
				$y = $o['from'] !== $x ? $o['from'] : $o['to'];
			} else {
				$x = $o['to'] !== $y ? $o['to'] : $o['from'];
			}
		}
		return array( $x, $y );
	}

	/**
	 * [wbw_fuel_economy_converter value="30" from="usmpg" to="l100km" table="yes|no" examples="5, 7, 10"
	 *  examples_unit="l100km" gallons="yes|no" title="none"]. Units: kml, l100km, usmpg, ukmpg.
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts( array_fill_keys( array_merge( self::BLOCK, array( 'examples', 'examples_unit' ) ), '' ), is_array( $atts ) ? $atts : array(), self::SHORTCODE );
		wp_enqueue_style( 'wbwmpg' );
		wp_enqueue_script( 'wbwmpg' );

		list( $from, $to ) = self::pair( $a['from'], $a['to'], $o );

		$value = self::size( $a['value'], $from );
		if ( null === $value ) {
			$value = $from === $o['from'] ? $o['value'] : round( self::convert( $o['value'], $o['from'], $from ), 2 );
		}
		$title = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title = 'none' === $title ? '' : $title;

		$ex_unit = self::unit( $a['examples_unit'] ) ? self::unit( $a['examples_unit'] ) : $o['examples_unit'];
		$list    = self::examples( $a['examples'], $ex_unit );
		if ( ! $list ) {
			// The list of the settings belongs to the unit of the settings.
			$ex_unit = $o['examples_unit'];
			$list    = self::examples( $o['examples'], $ex_unit );
		}
		$units  = self::units();
		$config = array(
			'value' => $value,
			'from'  => $from,
			'to'    => $to,
		);

		++self::$count;
		$id    = 'wbwmpg-' . self::$count;
		$style = sprintf( '--wbwmpg-a:%1$s;--wbwmpg-ai:%2$s;--wbwmpg-bg:%3$s;--wbwmpg-t:%4$s', $o['accent'], self::ink( $o['accent'] ), $o['background'], $o['text'] );

		ob_start();
		?>
		<div class="wbwmpg" data-wbwmpg="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwmpg-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Fuel economy converter', 'wbw-fuel-economy-converter' ) ); ?>">
				<?php if ( $title ) : ?><header class="wbwmpg-head"><h3 class="wbwmpg-title"><?php echo esc_html( $title ); ?></h3></header><?php endif; ?>
				<noscript><p class="wbwmpg-warn"><?php esc_html_e( 'Please turn on JavaScript to use the converter.', 'wbw-fuel-economy-converter' ); ?></p></noscript>

				<form class="wbwmpg-form" novalidate>
					<div class="wbwmpg-field is-value">
						<label for="<?php echo esc_attr( $id ); ?>-value"><?php esc_html_e( 'Fuel economy', 'wbw-fuel-economy-converter' ); ?></label>
						<div class="wbwmpg-input">
							<input id="<?php echo esc_attr( $id ); ?>-value" type="text" inputmode="decimal" autocomplete="off" data-k="value" aria-describedby="<?php echo esc_attr( $id ); ?>-e">
							<span class="wbwmpg-unit" data-o="unit"></span>
						</div>
						<p class="wbwmpg-err" id="<?php echo esc_attr( $id ); ?>-e" data-o="error" hidden></p>
					</div>
					<?php self::choose( $id, 'from', __( 'From', 'wbw-fuel-economy-converter' ), $from ); ?>
					<button type="button" class="wbwmpg-btn is-quiet wbwmpg-swap" data-act="swap" aria-label="<?php esc_attr_e( 'Swap units', 'wbw-fuel-economy-converter' ); ?>" title="<?php esc_attr_e( 'Swap units', 'wbw-fuel-economy-converter' ); ?>"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path d="M4 8h15l-4-4M20 16H5l4 4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
					<?php self::choose( $id, 'to', __( 'To', 'wbw-fuel-economy-converter' ), $to ); ?>
				</form>

				<div class="wbwmpg-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Result', 'wbw-fuel-economy-converter' ); ?>"></div>
				<div class="wbwmpg-tools"><button type="button" class="wbwmpg-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-fuel-economy-converter' ); ?></button></div>
				<p class="wbwmpg-sr" role="status" data-o="live"></p>

				<?php if ( self::flag( $a['table'], $o['table'] ) && $list ) : ?>
				<table class="wbwmpg-table">
					<caption><?php esc_html_e( 'Conversion examples', 'wbw-fuel-economy-converter' ); ?><small><?php esc_html_e( 'Each row is the same fuel economy in all four units, rounded to 1 decimal.', 'wbw-fuel-economy-converter' ); ?></small></caption>
					<?php $order = array( $ex_unit => $units[ $ex_unit ] ) + $units; ?>
					<thead><tr>
						<?php foreach ( $order as $u ) : ?>
						<th scope="col"><?php echo esc_html( $u[0] ); ?></th>
						<?php endforeach; ?>
					</tr></thead>
					<tbody>
						<?php foreach ( $list as $n ) : ?>
						<tr>
							<?php foreach ( $order as $key => $u ) : ?>
								<?php if ( $key === $ex_unit ) : ?>
							<th scope="row"><?php echo esc_html( rtrim( rtrim( number_format( $n, 2 ), '0' ), '.' ) ); ?></th>
								<?php else : ?>
							<td><?php echo esc_html( number_format( self::convert( $n, $ex_unit, $key ), 1 ) ); ?></td>
								<?php endif; ?>
							<?php endforeach; ?>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<?php endif; ?>

				<?php if ( self::flag( $a['gallons'], $o['gallons'] ) ) : ?>
				<div class="wbwmpg-gallons">
					<h4><?php esc_html_e( 'US and UK gallons are not the same', 'wbw-fuel-economy-converter' ); ?></h4>
					<span class="wbwmpg-bar" style="width:<?php echo esc_attr( round( self::US_GAL / self::UK_GAL * 100, 1 ) ); ?>%"><?php esc_html_e( 'US gallon: 3.785 liters', 'wbw-fuel-economy-converter' ); ?></span>
					<span class="wbwmpg-bar"><?php esc_html_e( 'UK gallon: 4.546 liters', 'wbw-fuel-economy-converter' ); ?></span>
					<p><?php esc_html_e( 'A UK (imperial) gallon is about 20% larger than a US gallon, so the same car drives further on it. Its UK MPG is always the higher number: 30 US MPG is 36.03 UK MPG. When a website only says MPG, check which gallon it means.', 'wbw-fuel-economy-converter' ); ?></p>
				</div>
				<?php endif; ?>
				<?php if ( $o['note'] ) : ?><p class="wbwmpg-note"><?php echo esc_html( $o['note'] ); ?></p><?php endif; ?>
			</section>
		</div>
		<?php
		// One line: wpautop must not add <p> or <br> inside the converter.
		return trim( preg_replace( '/>\s+</', '><', ob_get_clean() ) );
	}

	private static function choose( $id, $key, $label, $now ) {
		?>
		<div class="wbwmpg-field">
			<label for="<?php echo esc_attr( "$id-$key" ); ?>"><?php echo esc_html( $label ); ?></label>
			<select class="wbwmpg-select" id="<?php echo esc_attr( "$id-$key" ); ?>" data-k="<?php echo esc_attr( $key ); ?>">
				<?php foreach ( self::units() as $u => $unit ) : ?>
				<option value="<?php echo esc_attr( $u ); ?>" title="<?php echo esc_attr( $unit[1] ); ?>" <?php selected( $now, $u ); ?>><?php echo esc_html( $unit[0] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}
}
