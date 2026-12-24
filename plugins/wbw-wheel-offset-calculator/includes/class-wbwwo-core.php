<?php
/**
 * Wheel offset calculator: options, shortcode and block.
 *
 * @package WBWWheelOffset
 */

defined( 'ABSPATH' ) || exit;

class WBWWO_Core {

	const OPTION    = 'wbwwo_settings';
	const SHORTCODE = 'wbw_wheel_offset_calculator';

	/** Accepted values: wheel width in inches, offset (ET) in mm, rim diameter in inches. calculator.js gets the same limits. */
	const LIMITS = array(
		'width'  => array( 3, 20 ),
		'offset' => array( -150, 150 ),
		'rim'    => array( 4, 30 ),
	);

	/** The five numbers: key => which limit it has. */
	const NUMBERS = array(
		'original_width'  => 'width',
		'original_offset' => 'offset',
		'new_width'       => 'width',
		'new_offset'      => 'offset',
		'rim'             => 'rim',
	);

	/** What the block can override. */
	const BLOCK = array( 'title', 'original_width', 'original_offset', 'new_width', 'new_offset', 'rim', 'unit' );

	/** @var int Calculators printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'           => __( 'Wheel Offset Calculator', 'wbw-wheel-offset-calculator' ),
			'original_width'  => 7.5,
			'original_offset' => 45,
			'new_width'       => 8.5,
			'new_offset'      => 35,
			'rim'             => 18,
			'unit'            => 'mm',
			'drawing'         => 1,
			'print'           => 1,
			'disclaimer'      => __( 'This compares nominal wheel sizes only. It does not show that a wheel fits, or that the vehicle maker approves it. Actual clearance depends on the suspension, brakes, body and tire geometry, on steering lock and on the shape of the wheel. Measure on the vehicle or ask a wheel specialist before you buy.', 'wbw-wheel-offset-calculator' ),
			'accent'          => '#0e7490',
			'background'      => '#ffffff',
			'text'            => '#111827',
			'delete_data'     => 0,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		foreach ( self::NUMBERS as $key => $limit ) {
			$o[ $key ] = self::number( $o[ $key ], self::LIMITS[ $limit ], self::defaults()[ $key ] );
		}
		$o['unit'] = isset( self::units()[ $o['unit'] ] ) ? $o['unit'] : 'mm';
		return $o;
	}

	public static function units() {
		return array(
			'mm' => __( 'Millimeters', 'wbw-wheel-offset-calculator' ),
			'in' => __( 'Inches', 'wbw-wheel-offset-calculator' ),
		);
	}

	/**
	 * "8.5", "8,5J", "ET35" or "−12" as a number when it is inside the limits, else the fallback.
	 * Keep in step with parse() in calculator.js.
	 */
	public static function number( $value, $limits, $fallback ) {
		$value = str_replace( array( ',', '−', '–' ), array( '.', '-', '-' ), is_scalar( $value ) ? (string) $value : '' );
		if ( ! preg_match( '~^\s*(?:ET)?\s*([+-]?(?:\d+\.?\d*|\.\d+))\s*(?:JJ?)?\s*$~i', $value, $m ) ) {
			return $fallback;
		}
		$n = (float) $m[1];
		return $n >= $limits[0] && $n <= $limits[1] ? $n : $fallback;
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
		load_plugin_textdomain( 'wbw-wheel-offset-calculator', false, dirname( plugin_basename( WBWWO_FILE ) ) . '/languages' );

		wp_register_style( 'wbwwo', WBWWO_URL . 'assets/calculator.css', array(), WBWWO_VERSION );
		wp_register_script( 'wbwwo', WBWWO_URL . 'assets/calculator.js', array(), WBWWO_VERSION, true );
		wp_localize_script(
			'wbwwo',
			'WBWWO_I18N',
			array(
				/* translators: 1: lowest value, 2: highest value */
				'width'    => __( 'Enter a width from %1$s to %2$s inches.', 'wbw-wheel-offset-calculator' ),
				/* translators: 1: lowest value, 2: highest value */
				'offset'   => __( 'Enter an offset from %1$s to %2$s mm.', 'wbw-wheel-offset-calculator' ),
				/* translators: 1: lowest value, 2: highest value */
				'rim'      => __( 'Enter a rim from %1$s to %2$s inches.', 'wbw-wheel-offset-calculator' ),
				'fix'      => __( 'Check the highlighted fields to see your result.', 'wbw-wheel-offset-calculator' ),
				'unusual'  => __( 'This offset puts the mounting face outside the rim. Check the numbers on your wheel.', 'wbw-wheel-offset-calculator' ),
				'headline' => __( 'Outer edge', 'wbw-wheel-offset-calculator' ),
				/* translators: %1$s: length, for example 22.7 mm (0.89 in) */
				'out'      => __( 'The new wheel sticks out %1$s further.', 'wbw-wheel-offset-calculator' ),
				/* translators: %1$s: length, for example 22.7 mm (0.89 in) */
				'inward'   => __( 'The outer edge of the new wheel sits %1$s further in.', 'wbw-wheel-offset-calculator' ),
				'same'     => __( 'The outer edge stays in the same place.', 'wbw-wheel-offset-calculator' ),
				/* translators: %1$s: length, for example 2.7 mm (0.11 in) */
				'less'     => __( 'The inner edge sits %1$s closer to the suspension and brakes.', 'wbw-wheel-offset-calculator' ),
				/* translators: %1$s: length, for example 2.7 mm (0.11 in) */
				'more'     => __( 'The inner edge sits %1$s further from the suspension and brakes.', 'wbw-wheel-offset-calculator' ),
				'sameIn'   => __( 'The inner edge stays in the same place.', 'wbw-wheel-offset-calculator' ),
				'moveOut'  => __( 'The centre of the wheel moves outward.', 'wbw-wheel-offset-calculator' ),
				'moveIn'   => __( 'The centre of the wheel moves inward.', 'wbw-wheel-offset-calculator' ),
				'moveNot'  => __( 'The centre of the wheel does not move.', 'wbw-wheel-offset-calculator' ),
				'wider'    => __( 'The new wheel is wider.', 'wbw-wheel-offset-calculator' ),
				'narrower' => __( 'The new wheel is narrower.', 'wbw-wheel-offset-calculator' ),
				'equal'    => __( 'Both wheels have the same width.', 'wbw-wheel-offset-calculator' ),
				'in'       => __( 'in', 'wbw-wheel-offset-calculator' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwwo-block', WBWWO_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWWO_VERSION, true );
		wp_set_script_translations( 'wbwwo-block', 'wbw-wheel-offset-calculator' );
		$text = array(
			'type'    => 'string',
			'default' => '',
		);
		register_block_type(
			'wbw/wheel-offset-calculator',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Wheel Offset Calculator', 'wbw-wheel-offset-calculator' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwwo-block',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array_fill_keys( self::BLOCK, $text ),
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

	/** The comparison table: key => label. */
	private static function rows() {
		return array(
			'width'  => __( 'Wheel width', 'wbw-wheel-offset-calculator' ),
			'offset' => __( 'Offset (ET)', 'wbw-wheel-offset-calculator' ),
			'inner'  => __( 'Mounting face to inner edge', 'wbw-wheel-offset-calculator' ),
			'outer'  => __( 'Mounting face to outer edge', 'wbw-wheel-offset-calculator' ),
		);
	}

	/**
	 * [wbw_wheel_offset_calculator original_width="7.5" original_offset="45" new_width="8.5" new_offset="35" rim="18"
	 *  unit="mm|in" title="none" drawing="yes|no" print="yes|no"]
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array_fill_keys( array_merge( self::BLOCK, array( 'drawing', 'print' ) ), '' ),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		wp_enqueue_style( 'wbwwo' );
		wp_enqueue_script( 'wbwwo' );

		$unit  = isset( self::units()[ $a['unit'] ] ) ? $a['unit'] : $o['unit'];
		$title = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title = 'none' === $title ? '' : $title;
		$start = array();
		foreach ( self::NUMBERS as $key => $limit ) {
			$start[ $key ] = self::number( $a[ $key ], self::LIMITS[ $limit ], $o[ $key ] );
		}
		$config = array(
			'limits' => self::LIMITS,
			'start'  => array(
				'awidth'  => $start['original_width'],
				'aoffset' => $start['original_offset'],
				'bwidth'  => $start['new_width'],
				'boffset' => $start['new_offset'],
				'rim'     => $start['rim'],
				'unit'    => $unit,
			),
		);
		$sets   = array(
			'a' => __( 'Original wheel', 'wbw-wheel-offset-calculator' ),
			'b' => __( 'New wheel', 'wbw-wheel-offset-calculator' ),
		);

		++self::$count;
		$id    = 'wbwwo-' . self::$count;
		$style = sprintf( '--wbwwo-a:%1$s;--wbwwo-ai:%2$s;--wbwwo-bg:%3$s;--wbwwo-t:%4$s', $o['accent'], self::ink( $o['accent'] ), $o['background'], $o['text'] );

		ob_start();
		?>
		<div class="wbwwo" data-wbwwo="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwwo-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Wheel offset calculator', 'wbw-wheel-offset-calculator' ) ); ?>">
				<header class="wbwwo-head">
					<?php if ( $title ) : ?><h3 class="wbwwo-title"><?php echo esc_html( $title ); ?></h3><?php endif; ?>
					<div class="wbwwo-units">
						<label for="<?php echo esc_attr( $id ); ?>-unit"><?php esc_html_e( 'Show results in', 'wbw-wheel-offset-calculator' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-unit" data-k="unit"><?php self::choices( self::units(), $unit ); ?></select>
					</div>
				</header>

				<noscript><p class="wbwwo-warn"><?php esc_html_e( 'Please turn on JavaScript to use this calculator.', 'wbw-wheel-offset-calculator' ); ?></p></noscript>

				<div class="wbwwo-grid">
					<form class="wbwwo-form" novalidate>
						<?php foreach ( $sets as $set => $label ) : ?>
						<fieldset class="wbwwo-set is-<?php echo esc_attr( $set ); ?>">
							<legend><?php echo esc_html( $label ); ?></legend>
							<div class="wbwwo-two">
								<?php
								self::field( $id, $set . 'width', __( 'Width', 'wbw-wheel-offset-calculator' ), __( 'in', 'wbw-wheel-offset-calculator' ) );
								self::field( $id, $set . 'offset', __( 'Offset (ET)', 'wbw-wheel-offset-calculator' ), 'mm' );
								?>
							</div>
						</fieldset>
						<?php endforeach; ?>
						<?php self::field( $id, 'rim', __( 'Rim diameter', 'wbw-wheel-offset-calculator' ), __( 'in', 'wbw-wheel-offset-calculator' ) ); ?>
						<p class="wbwwo-help"><?php esc_html_e( 'The rim diameter only changes the drawing. A negative offset starts with a minus, for example -12.', 'wbw-wheel-offset-calculator' ); ?></p>
						<div class="wbwwo-actions">
							<button type="submit" class="wbwwo-btn"><?php esc_html_e( 'Compare', 'wbw-wheel-offset-calculator' ); ?></button>
							<button type="button" class="wbwwo-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-wheel-offset-calculator' ); ?></button>
						</div>
					</form>

					<div class="wbwwo-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Your result', 'wbw-wheel-offset-calculator' ); ?>">
						<div class="wbwwo-top">
							<span><?php esc_html_e( 'Outer edge', 'wbw-wheel-offset-calculator' ); ?></span>
							<strong data-o="outer">—</strong>
							<span data-o="outerText"></span>
						</div>
						<p class="wbwwo-warn" data-o="note" hidden></p>
						<dl class="wbwwo-tiles">
							<div class="is-wide"><dt><?php esc_html_e( 'Inner clearance', 'wbw-wheel-offset-calculator' ); ?></dt><dd><b data-o="inner">—</b><small data-o="innerText"></small></dd></div>
							<div><dt><?php esc_html_e( 'Wheel position', 'wbw-wheel-offset-calculator' ); ?></dt><dd><b data-o="position">—</b><small data-o="positionText"></small></dd></div>
							<div><dt><?php esc_html_e( 'Wheel width', 'wbw-wheel-offset-calculator' ); ?></dt><dd><b data-o="width">—</b><small data-o="widthText"></small></dd></div>
						</dl>
						<?php if ( self::flag( $a['drawing'], $o['drawing'] ) ) : ?>
						<figure class="wbwwo-drawing">
							<div class="wbwwo-sides" aria-hidden="true"><span>← <?php esc_html_e( 'Suspension', 'wbw-wheel-offset-calculator' ); ?></span><span><?php esc_html_e( 'Fender', 'wbw-wheel-offset-calculator' ); ?> →</span></div>
							<div data-o="drawing" role="img" aria-label="<?php esc_attr_e( 'Both wheels cut through the middle, bolted to the same hub and at the same scale. The original wheel is the upper half, the new wheel the lower half.', 'wbw-wheel-offset-calculator' ); ?>"></div>
							<figcaption>
								<span><i class="is-a"></i><?php esc_html_e( 'Top: original', 'wbw-wheel-offset-calculator' ); ?> <b data-o="aname"></b></span>
								<span><i class="is-b"></i><?php esc_html_e( 'Bottom: new', 'wbw-wheel-offset-calculator' ); ?> <b data-o="bname"></b></span>
								<span class="is-wide"><i class="is-move"></i><?php esc_html_e( 'How far each edge moves', 'wbw-wheel-offset-calculator' ); ?></span>
								<span class="is-wide"><i class="is-face"></i><?php esc_html_e( 'Mounting face: where the wheel touches the hub', 'wbw-wheel-offset-calculator' ); ?></span>
							</figcaption>
						</figure>
						<?php endif; ?>
						<p class="wbwwo-sr" role="status" data-o="live"></p>
					</div>

					<table class="wbwwo-table">
						<caption><?php esc_html_e( 'All measurements', 'wbw-wheel-offset-calculator' ); ?></caption>
						<thead><tr><th scope="col"><?php esc_html_e( 'Measurement', 'wbw-wheel-offset-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Original', 'wbw-wheel-offset-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'New', 'wbw-wheel-offset-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Difference', 'wbw-wheel-offset-calculator' ); ?></th></tr></thead>
						<tbody>
							<?php foreach ( self::rows() as $key => $label ) : ?>
							<tr data-row="<?php echo esc_attr( $key ); ?>"><th scope="row"><?php echo esc_html( $label ); ?></th><td></td><td></td><td></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<?php if ( self::flag( $a['print'], $o['print'] ) ) : ?>
				<div class="wbwwo-tools"><button type="button" class="wbwwo-btn is-quiet" data-act="print"><?php esc_html_e( 'Print results', 'wbw-wheel-offset-calculator' ); ?></button></div>
				<?php endif; ?>
				<?php if ( $o['disclaimer'] ) : ?><p class="wbwwo-note" data-o="disclaimer"><?php echo esc_html( $o['disclaimer'] ); ?></p><?php endif; ?>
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
		<div class="wbwwo-field">
			<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wbwwo-input">
				<input id="<?php echo esc_attr( $fid ); ?>" type="text" inputmode="<?php echo 'offset' === substr( $key, -6 ) ? 'text' : 'decimal'; // Phone number keypads often have no minus. ?>" autocomplete="off" data-k="<?php echo esc_attr( $key ); ?>" aria-describedby="<?php echo esc_attr( $fid ); ?>-e">
				<span class="wbwwo-unit"><?php echo esc_html( $unit ); ?></span>
			</div>
			<p class="wbwwo-err" id="<?php echo esc_attr( $fid ); ?>-e" data-e="<?php echo esc_attr( $key ); ?>" hidden></p>
		</div>
		<?php
	}
}
