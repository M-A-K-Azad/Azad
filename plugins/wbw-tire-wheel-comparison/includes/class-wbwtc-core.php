<?php
/**
 * Tire and wheel comparison: options, size notation, shortcode and block.
 *
 * @package WBWTireComparison
 */

defined( 'ABSPATH' ) || exit;

class WBWTC_Core {

	const OPTION    = 'wbwtc_settings';
	const SHORTCODE = 'wbw_tire_wheel_comparison';

	/** Accepted values: width in mm, aspect ratio in percent, rim diameter in inches. calculator.js gets the same limits. */
	const LIMITS = array(
		'width' => array( 50, 600 ),
		'ratio' => array( 15, 110 ),
		'rim'   => array( 4, 30 ),
	);

	/** Accepted warning limit in percent, and speed. */
	const LIMIT = array( 0.1, 50 );
	const SPEED = array( 1, 500 );

	/** @var int Calculators printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'       => __( 'Tire and Wheel Comparison', 'wbw-tire-wheel-comparison' ),
			'original'    => '225/45R17',
			'new'         => '235/40R18',
			'unit'        => 'mm',
			'speed'       => 100,
			'speed_unit'  => 'kmh',
			'limit'       => 3,
			'drawing'     => 1,
			'print'       => 1,
			'disclaimer'  => __( 'This compares the sizes printed on the tires. It does not show that a tire or wheel fits, or that the vehicle maker approves it. Real tires differ slightly, and load rating, wheel width, offset and space for brakes, steering and suspension matter too. Check the sizes approved for your vehicle or ask a tire specialist.', 'wbw-tire-wheel-comparison' ),
			'accent'      => '#4338ca',
			'background'  => '#ffffff',
			'text'        => '#111827',
			'delete_data' => 0,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		foreach ( array( 'original', 'new' ) as $key ) {
			if ( ! self::parse_size( $o[ $key ] ) ) {
				$o[ $key ] = self::defaults()[ $key ];
			}
		}
		$o['unit']       = isset( self::units()[ $o['unit'] ] ) ? $o['unit'] : 'mm';
		$o['speed_unit'] = isset( self::speed_units()[ $o['speed_unit'] ] ) ? $o['speed_unit'] : 'kmh';
		$o['speed']      = self::number( $o['speed'], self::SPEED, 100 );
		$o['limit']      = self::number( $o['limit'], self::LIMIT, 3 );
		return $o;
	}

	public static function units() {
		return array(
			'mm' => __( 'Millimeters', 'wbw-tire-wheel-comparison' ),
			'in' => __( 'Inches', 'wbw-tire-wheel-comparison' ),
		);
	}

	public static function speed_units() {
		return array(
			'kmh' => __( 'km/h', 'wbw-tire-wheel-comparison' ),
			'mph' => __( 'mph', 'wbw-tire-wheel-comparison' ),
		);
	}

	/** The value as a number when it is inside the limits, else the fallback. */
	public static function number( $value, $limits, $fallback ) {
		return is_numeric( $value ) && $value >= $limits[0] && $value <= $limits[1] ? (float) $value : $fallback;
	}

	/* ------------------------------------------------------------ tire size */

	/**
	 * "P225/45ZR17 91W" → [ width 225, ratio 45, rim 17 ]. Null when it is not a metric tire size inside the limits.
	 * Keep in step with parseSize() in calculator.js.
	 */
	public static function parse_size( $text ) {
		$text = strtoupper( trim( str_replace( ',', '.', is_scalar( $text ) ? (string) $text : '' ) ) );
		if ( ! preg_match( '~^(?:P|LT|ST|T)?\s*(\d{2,3})\s*[/\-\s]\s*(\d{2,3})\s*(?:[/\-\s]|(?:[ZHVS]?R|D|B)F?)\s*(\d{1,2}(?:\.\d{1,2})?)(?:C|LT)?(?:\s.{0,40})?$~', $text, $m ) ) {
			return null;
		}
		return self::check( $m[1], $m[2], $m[3] );
	}

	/** The three numbers when each one is inside its limits, else null. */
	public static function check( $width, $ratio, $rim ) {
		$out = array(
			'width' => $width,
			'ratio' => $ratio,
			'rim'   => $rim,
		);
		foreach ( self::LIMITS as $key => $limit ) {
			if ( ! is_numeric( $out[ $key ] ) || $out[ $key ] < $limit[0] || $out[ $key ] > $limit[1] ) {
				return null;
			}
			$out[ $key ] = (float) $out[ $key ];
		}
		return $out;
	}

	/** [ width 225, ratio 45, rim 17 ] → "225/45R17" */
	public static function notation( $size ) {
		return $size['width'] . '/' . $size['ratio'] . 'R' . $size['rim'];
	}

	/** Black or white, whichever is easier to read on $hex (WCAG relative luminance). */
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
		load_plugin_textdomain( 'wbw-tire-wheel-comparison', false, dirname( plugin_basename( WBWTC_FILE ) ) . '/languages' );

		wp_register_style( 'wbwtc', WBWTC_URL . 'assets/calculator.css', array(), WBWTC_VERSION );
		wp_register_script( 'wbwtc', WBWTC_URL . 'assets/calculator.js', array(), WBWTC_VERSION, true );
		wp_localize_script(
			'wbwtc',
			'WBWTC_I18N',
			array(
				'size'      => __( 'Enter a size such as 225/45R17.', 'wbw-tire-wheel-comparison' ),
				'inchSize'  => __( 'This is an inch size. Enter a metric size such as 225/45R17.', 'wbw-tire-wheel-comparison' ),
				'noRatio'   => __( 'This size has no aspect ratio. Find it in the tire maker’s data and enter the three numbers.', 'wbw-tire-wheel-comparison' ),
				/* translators: 1: lowest value, 2: highest value */
				'width'     => __( 'Enter a width from %1$s to %2$s mm.', 'wbw-tire-wheel-comparison' ),
				/* translators: 1: lowest value, 2: highest value */
				'ratio'     => __( 'Enter a ratio from %1$s to %2$s.', 'wbw-tire-wheel-comparison' ),
				/* translators: 1: lowest value, 2: highest value */
				'rim'       => __( 'Enter a rim from %1$s to %2$s inches.', 'wbw-tire-wheel-comparison' ),
				/* translators: 1: lowest value, 2: highest value */
				'speed'     => __( 'Enter a speed from %1$s to %2$s.', 'wbw-tire-wheel-comparison' ),
				'fix'       => __( 'Check the highlighted fields to see your result.', 'wbw-tire-wheel-comparison' ),
				'unusual'   => __( 'Tire widths and aspect ratios normally end in 0 or 5. Check the numbers on your tire.', 'wbw-tire-wheel-comparison' ),
				/* translators: %1$s: length, for example 10.9 mm (0.43 in) */
				'taller'    => __( 'The new tire is %1$s taller.', 'wbw-tire-wheel-comparison' ),
				/* translators: %1$s: length, for example 10.9 mm (0.43 in) */
				'shorter'   => __( 'The new tire is %1$s shorter.', 'wbw-tire-wheel-comparison' ),
				'same'      => __( 'Both tires have the same diameter.', 'wbw-tire-wheel-comparison' ),
				/* translators: %1$s: percentage */
				'over'      => __( 'The diameter differs by more than %1$s, the limit set for this calculator. A difference this large can affect the speedometer, ABS, gearing and clearance. Ask a tire specialist before you change.', 'wbw-tire-wheel-comparison' ),
				/* translators: %1$s: percentage */
				'within'    => __( 'The diameter difference is within the %1$s limit set for this calculator. This compares size only and is not an approval for your vehicle.', 'wbw-tire-wheel-comparison' ),
				/* translators: 1: speed on the speedometer, 2: real speed */
				'real'      => __( 'When the speedometer shows %1$s, you drive about %2$s.', 'wbw-tire-wheel-comparison' ),
				/* translators: %1$s: speed */
				'faster'    => __( 'You drive %1$s faster than shown.', 'wbw-tire-wheel-comparison' ),
				/* translators: %1$s: speed */
				'slower'    => __( 'You drive %1$s slower than shown.', 'wbw-tire-wheel-comparison' ),
				'exact'     => __( 'The speedometer reading does not change.', 'wbw-tire-wheel-comparison' ),
				'perKm'     => __( 'Revolutions per km', 'wbw-tire-wheel-comparison' ),
				'perMile'   => __( 'Revolutions per mile', 'wbw-tire-wheel-comparison' ),
				'headline'  => __( 'Diameter difference', 'wbw-tire-wheel-comparison' ),
				'in'        => __( 'in', 'wbw-tire-wheel-comparison' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwtc-block', WBWTC_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWTC_VERSION, true );
		wp_set_script_translations( 'wbwtc-block', 'wbw-tire-wheel-comparison' );
		$text = array(
			'type'    => 'string',
			'default' => '',
		);
		register_block_type(
			'wbw/tire-wheel-comparison',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Tire and Wheel Comparison Calculator', 'wbw-tire-wheel-comparison' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwtc-block',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'title'    => $text,
					'original' => $text,
					'new'      => $text,
					'unit'     => $text,
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
			)
		);
	}

	public static function render_block( $attributes ) {
		return '<div ' . get_block_wrapper_attributes() . '>' . self::shortcode( array_intersect_key( (array) $attributes, array_flip( array( 'title', 'original', 'new', 'unit' ) ) ) ) . '</div>';
	}

	private static function flag( $value, $fallback ) {
		if ( '' === $value ) {
			return (bool) $fallback;
		}
		return in_array( strtolower( (string) $value ), array( 'yes', '1', 'true', 'on' ), true );
	}

	/** The comparison table: key => label. */
	private static function rows() {
		return array(
			'diameter'      => __( 'Overall diameter', 'wbw-tire-wheel-comparison' ),
			'circumference' => __( 'Circumference', 'wbw-tire-wheel-comparison' ),
			'sidewall'      => __( 'Sidewall height', 'wbw-tire-wheel-comparison' ),
			'width'         => __( 'Tire width', 'wbw-tire-wheel-comparison' ),
			'rim'           => __( 'Rim diameter', 'wbw-tire-wheel-comparison' ),
			'revs'          => '',
		);
	}

	/**
	 * [wbw_tire_wheel_comparison original="225/45R17" new="235/40R18" unit="mm|in" speed="100" speed_unit="kmh|mph"
	 *  limit="3" title="none" drawing="yes|no" print="yes|no"]
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array_fill_keys( array( 'title', 'original', 'new', 'unit', 'speed', 'speed_unit', 'limit', 'drawing', 'print' ), '' ),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		wp_enqueue_style( 'wbwtc' );
		wp_enqueue_script( 'wbwtc' );

		$original   = self::parse_size( $a['original'] );
		$new        = self::parse_size( $a['new'] );
		$unit       = isset( self::units()[ $a['unit'] ] ) ? $a['unit'] : $o['unit'];
		$speed_unit = isset( self::speed_units()[ $a['speed_unit'] ] ) ? $a['speed_unit'] : $o['speed_unit'];
		$title      = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title      = 'none' === $title ? '' : $title;
		$config     = array(
			'limits' => self::LIMITS + array( 'speed' => self::SPEED ),
			'limit'  => self::number( $a['limit'], self::LIMIT, $o['limit'] ),
			'start'  => array(
				'a'         => $original ? $original : self::parse_size( $o['original'] ),
				'b'         => $new ? $new : self::parse_size( $o['new'] ),
				'unit'      => $unit,
				'speed'     => self::number( $a['speed'], self::SPEED, $o['speed'] ),
				'speedUnit' => $speed_unit,
			),
		);
		$sets       = array(
			'a' => __( 'Original tire and wheel', 'wbw-tire-wheel-comparison' ),
			'b' => __( 'New tire and wheel', 'wbw-tire-wheel-comparison' ),
		);

		++self::$count;
		$id    = 'wbwtc-' . self::$count;
		$style = sprintf( '--wbwtc-a:%1$s;--wbwtc-ai:%2$s;--wbwtc-bg:%3$s;--wbwtc-t:%4$s', $o['accent'], self::ink( $o['accent'] ), $o['background'], $o['text'] );

		ob_start();
		?>
		<div class="wbwtc" data-wbwtc="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwtc-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Tire and wheel comparison', 'wbw-tire-wheel-comparison' ) ); ?>">
				<header class="wbwtc-head">
					<?php if ( $title ) : ?><h3 class="wbwtc-title"><?php echo esc_html( $title ); ?></h3><?php endif; ?>
					<div class="wbwtc-units">
						<label for="<?php echo esc_attr( $id ); ?>-unit"><?php esc_html_e( 'Show results in', 'wbw-tire-wheel-comparison' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-unit" data-k="unit"><?php self::choices( self::units(), $unit ); ?></select>
					</div>
				</header>

				<noscript><p class="wbwtc-warn"><?php esc_html_e( 'Please turn on JavaScript to use this calculator.', 'wbw-tire-wheel-comparison' ); ?></p></noscript>

				<div class="wbwtc-grid">
					<form class="wbwtc-form" novalidate>
						<?php foreach ( $sets as $set => $label ) : ?>
						<fieldset class="wbwtc-set is-<?php echo esc_attr( $set ); ?>">
							<legend><?php echo esc_html( $label ); ?></legend>
							<div class="wbwtc-field is-size">
								<label for="<?php echo esc_attr( $id . '-' . $set ); ?>size"><?php esc_html_e( 'Tire size', 'wbw-tire-wheel-comparison' ); ?></label>
								<div class="wbwtc-input"><input id="<?php echo esc_attr( $id . '-' . $set ); ?>size" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="60" data-k="<?php echo esc_attr( $set ); ?>size" aria-describedby="<?php echo esc_attr( $id . '-' . $set ); ?>size-e"></div>
								<p class="wbwtc-err" id="<?php echo esc_attr( $id . '-' . $set ); ?>size-e" data-e="<?php echo esc_attr( $set ); ?>size" hidden></p>
							</div>
							<div class="wbwtc-three">
								<?php
								self::field( $id, $set . 'width', __( 'Width', 'wbw-tire-wheel-comparison' ), 'mm' );
								self::field( $id, $set . 'ratio', __( 'Ratio', 'wbw-tire-wheel-comparison' ), '%' );
								self::field( $id, $set . 'rim', __( 'Rim', 'wbw-tire-wheel-comparison' ), __( 'in', 'wbw-tire-wheel-comparison' ) );
								?>
							</div>
						</fieldset>
						<?php endforeach; ?>
						<div class="wbwtc-field">
							<label for="<?php echo esc_attr( $id ); ?>-speed"><?php esc_html_e( 'Speed on the speedometer', 'wbw-tire-wheel-comparison' ); ?></label>
							<div class="wbwtc-input">
								<input id="<?php echo esc_attr( $id ); ?>-speed" type="text" inputmode="decimal" autocomplete="off" data-k="speed" aria-describedby="<?php echo esc_attr( $id ); ?>-speed-e">
								<select data-k="speedUnit" aria-label="<?php esc_attr_e( 'Speed unit', 'wbw-tire-wheel-comparison' ); ?>"><?php self::choices( self::speed_units(), $speed_unit ); ?></select>
							</div>
							<p class="wbwtc-err" id="<?php echo esc_attr( $id ); ?>-speed-e" data-e="speed" hidden></p>
						</div>
						<div class="wbwtc-actions">
							<button type="submit" class="wbwtc-btn"><?php esc_html_e( 'Compare', 'wbw-tire-wheel-comparison' ); ?></button>
							<button type="button" class="wbwtc-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-tire-wheel-comparison' ); ?></button>
						</div>
					</form>

					<div class="wbwtc-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Your result', 'wbw-tire-wheel-comparison' ); ?>">
						<div class="wbwtc-top">
							<span><?php esc_html_e( 'Diameter difference', 'wbw-tire-wheel-comparison' ); ?></span>
							<strong data-o="percent">—</strong>
							<span data-o="summary"></span>
						</div>
						<p class="wbwtc-warn" data-o="note" hidden></p>
						<p class="wbwtc-alert" data-o="verdict" hidden></p>
						<?php if ( self::flag( $a['drawing'], $o['drawing'] ) ) : ?>
						<figure class="wbwtc-drawing">
							<div data-o="drawing" role="img" aria-label="<?php esc_attr_e( 'Both tires from the side and the front, on the same ground and at the same scale. The dashed line is the top of the original tire.', 'wbw-tire-wheel-comparison' ); ?>"></div>
							<figcaption><span><?php esc_html_e( 'Original', 'wbw-tire-wheel-comparison' ); ?> <b data-o="aname"></b></span><span><?php esc_html_e( 'New', 'wbw-tire-wheel-comparison' ); ?> <b data-o="bname"></b></span></figcaption>
						</figure>
						<?php endif; ?>
						<dl class="wbwtc-tiles">
							<div><dt><?php esc_html_e( 'Speedometer', 'wbw-tire-wheel-comparison' ); ?></dt><dd><b data-o="real">—</b><small data-o="realText"></small></dd></div>
							<div><dt><?php esc_html_e( 'Ground clearance', 'wbw-tire-wheel-comparison' ); ?></dt><dd><b data-o="clearance">—</b><small data-o="clearance2"></small></dd></div>
						</dl>
						<p class="wbwtc-sr" role="status" data-o="live"></p>
					</div>
				</div>

				<table class="wbwtc-table">
					<caption><?php esc_html_e( 'All measurements', 'wbw-tire-wheel-comparison' ); ?></caption>
					<thead><tr><th scope="col"><?php esc_html_e( 'Measurement', 'wbw-tire-wheel-comparison' ); ?></th><th scope="col"><?php esc_html_e( 'Original', 'wbw-tire-wheel-comparison' ); ?></th><th scope="col"><?php esc_html_e( 'New', 'wbw-tire-wheel-comparison' ); ?></th><th scope="col"><?php esc_html_e( 'Difference', 'wbw-tire-wheel-comparison' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( self::rows() as $key => $label ) : ?>
						<tr data-row="<?php echo esc_attr( $key ); ?>"><th scope="row"><?php echo esc_html( $label ); ?></th><td></td><td></td><td></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<?php if ( self::flag( $a['print'], $o['print'] ) ) : ?>
				<div class="wbwtc-tools"><button type="button" class="wbwtc-btn is-quiet" data-act="print"><?php esc_html_e( 'Print results', 'wbw-tire-wheel-comparison' ); ?></button></div>
				<?php endif; ?>
				<?php if ( $o['disclaimer'] ) : ?><p class="wbwtc-note" data-o="disclaimer"><?php echo esc_html( $o['disclaimer'] ); ?></p><?php endif; ?>
			</section>
		</div>
		<?php
		// One line: wpautop must not add <p> or <br> inside the calculator.
		return trim( preg_replace( '/>\s+</', '><', ob_get_clean() ) );
	}

	private static function choices( $options, $value ) {
		foreach ( $options as $v => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $v ), selected( (string) $v, (string) $value, false ), esc_html( $text ) );
		}
	}

	/** One labelled number field with its unit. calculator.js fills in the starting value. */
	private static function field( $id, $key, $label, $unit ) {
		$fid = $id . '-' . $key;
		?>
		<div class="wbwtc-field">
			<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wbwtc-input">
				<input id="<?php echo esc_attr( $fid ); ?>" type="text" inputmode="decimal" autocomplete="off" data-k="<?php echo esc_attr( $key ); ?>" aria-describedby="<?php echo esc_attr( $fid ); ?>-e">
				<span class="wbwtc-unit"><?php echo esc_html( $unit ); ?></span>
			</div>
			<p class="wbwtc-err" id="<?php echo esc_attr( $fid ); ?>-e" data-e="<?php echo esc_attr( $key ); ?>" hidden></p>
		</div>
		<?php
	}
}
