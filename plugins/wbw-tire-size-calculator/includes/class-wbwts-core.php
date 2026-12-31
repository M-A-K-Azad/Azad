<?php
/**
 * Tire size calculator: options, size notation, shortcode and block.
 *
 * @package WBWTireSize
 */

defined( 'ABSPATH' ) || exit;

class WBWTS_Core {

	const OPTION    = 'wbwts_settings';
	const SHORTCODE = 'wbw_tire_size_calculator';

	/** Accepted values: width in mm, aspect ratio in percent, rim diameter in inches. calculator.js gets the same limits. */
	const LIMITS = array(
		'width' => array( 50, 600 ),
		'ratio' => array( 15, 110 ),
		'rim'   => array( 4, 30 ),
	);

	/** @var int Calculators printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'       => __( 'Tire Size Calculator', 'wbw-tire-size-calculator' ),
			'size'        => '225/45R17',
			'unit'        => 'mm',
			'drawing'     => 1,
			'explain'     => 1,
			'print'       => 1,
			'disclaimer'  => __( 'These values are worked out from the size printed on the tire. Real tires differ slightly by brand, pressure, load and wear. Before you change tire size, check the sizes approved for your vehicle.', 'wbw-tire-size-calculator' ),
			'accent'      => '#a16207',
			'background'  => '#ffffff',
			'text'        => '#111827',
			'delete_data' => 0,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		if ( ! self::parse_size( $o['size'] ) ) {
			$o['size'] = self::defaults()['size'];
		}
		if ( ! isset( self::units()[ $o['unit'] ] ) ) {
			$o['unit'] = 'mm';
		}
		return $o;
	}

	public static function units() {
		return array(
			'mm' => __( 'Millimeters', 'wbw-tire-size-calculator' ),
			'in' => __( 'Inches', 'wbw-tire-size-calculator' ),
		);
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
		load_plugin_textdomain( 'wbw-tire-size-calculator', false, dirname( plugin_basename( WBWTS_FILE ) ) . '/languages' );

		wp_register_style( 'wbwts', WBWTS_URL . 'assets/calculator.css', array(), WBWTS_VERSION );
		wp_register_script( 'wbwts', WBWTS_URL . 'assets/calculator.js', array(), WBWTS_VERSION, true );
		wp_localize_script(
			'wbwts',
			'WBWTS_I18N',
			array(
				'size'     => __( 'Enter a size such as 225/45R17.', 'wbw-tire-size-calculator' ),
				'inchSize' => __( 'This is an inch size. Enter a metric size such as 225/45R17.', 'wbw-tire-size-calculator' ),
				'noRatio'  => __( 'This size has no aspect ratio. Find it in the tire maker’s data and enter the three numbers below.', 'wbw-tire-size-calculator' ),
				/* translators: 1: lowest value, 2: highest value */
				'width'    => __( 'Enter a width from %1$s to %2$s mm.', 'wbw-tire-size-calculator' ),
				/* translators: 1: lowest value, 2: highest value */
				'ratio'    => __( 'Enter a ratio from %1$s to %2$s.', 'wbw-tire-size-calculator' ),
				/* translators: 1: lowest value, 2: highest value */
				'rim'      => __( 'Enter a rim from %1$s to %2$s inches.', 'wbw-tire-size-calculator' ),
				'fix'      => __( 'Check the highlighted fields to see your result.', 'wbw-tire-size-calculator' ),
				'unusual'  => __( 'Tire widths and aspect ratios normally end in 0 or 5. Check the numbers on your tire.', 'wbw-tire-size-calculator' ),
				'diameter' => __( 'Overall diameter', 'wbw-tire-size-calculator' ),
				'printed'  => __( 'Tire size', 'wbw-tire-size-calculator' ),
				'in'       => __( 'in', 'wbw-tire-size-calculator' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwts-block', WBWTS_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWTS_VERSION, true );
		wp_set_script_translations( 'wbwts-block', 'wbw-tire-size-calculator' );
		$text = array(
			'type'    => 'string',
			'default' => '',
		);
		register_block_type(
			'wbw/tire-size-calculator',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Tire Size Calculator', 'wbw-tire-size-calculator' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwts-block',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'title' => $text,
					'size'  => $text,
					'unit'  => $text,
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
			)
		);
	}

	public static function render_block( $attributes ) {
		return '<div ' . get_block_wrapper_attributes() . '>' . self::shortcode( array_intersect_key( (array) $attributes, array_flip( array( 'title', 'size', 'unit' ) ) ) ) . '</div>';
	}

	private static function flag( $value, $fallback ) {
		if ( '' === $value ) {
			return (bool) $fallback;
		}
		return in_array( strtolower( (string) $value ), array( 'yes', '1', 'true', 'on' ), true );
	}

	/** The measurements: key => letter on the drawing, name, explanation. */
	private static function measurements() {
		return array(
			'width'         => array( 'A', __( 'Tire width', 'wbw-tire-size-calculator' ), __( 'The first number: the width of the tire from sidewall to sidewall.', 'wbw-tire-size-calculator' ) ),
			'sidewall'      => array( 'B', __( 'Sidewall height', 'wbw-tire-size-calculator' ), __( 'The part between the rim and the road. The second number is this height as a percentage of the width.', 'wbw-tire-size-calculator' ) ),
			'rim'           => array( 'C', __( 'Rim diameter', 'wbw-tire-size-calculator' ), __( 'The last number, in inches: the wheel size this tire fits.', 'wbw-tire-size-calculator' ) ),
			'diameter'      => array( 'D', __( 'Overall diameter', 'wbw-tire-size-calculator' ), __( 'The height of the whole tire: the rim plus two sidewalls.', 'wbw-tire-size-calculator' ) ),
			'circumference' => array( '', __( 'Circumference', 'wbw-tire-size-calculator' ), __( 'The distance around the tire, and how far it rolls in one turn.', 'wbw-tire-size-calculator' ) ),
			'revs'          => array( '', __( 'Revolutions', 'wbw-tire-size-calculator' ), __( 'How many times the tire turns in 1 km and in 1 mile. A bigger tire turns fewer times. On the road a loaded tire turns slightly more often.', 'wbw-tire-size-calculator' ) ),
		);
	}

	/**
	 * [wbw_tire_size_calculator size="225/45R17" unit="mm|in" title="none" drawing="yes|no" explain="yes|no" print="yes|no"]
	 * width="225" ratio="45" rim="17" can be used in place of size.
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array_fill_keys( array( 'title', 'size', 'width', 'ratio', 'rim', 'unit', 'drawing', 'explain', 'print' ), '' ),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		wp_enqueue_style( 'wbwts' );
		wp_enqueue_script( 'wbwts' );

		$size = self::parse_size( $a['size'] );
		$size = $size ? $size : self::parse_size( $o['size'] );
		$own  = array();
		foreach ( array_keys( self::LIMITS ) as $key ) {
			$own[ $key ] = '' !== $a[ $key ] ? $a[ $key ] : $size[ $key ];
		}
		$own     = self::check( $own['width'], $own['ratio'], $own['rim'] );
		$size    = $own ? $own : $size;
		$unit    = isset( self::units()[ $a['unit'] ] ) ? $a['unit'] : $o['unit'];
		$title   = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title   = 'none' === $title ? '' : $title;
		$drawing = self::flag( $a['drawing'], $o['drawing'] );
		$config  = array(
			'limits' => self::LIMITS,
			'start'  => $size + array( 'unit' => $unit ),
		);

		++self::$count;
		$id    = 'wbwts-' . self::$count;
		$style = sprintf( '--wbwts-a:%1$s;--wbwts-ai:%2$s;--wbwts-bg:%3$s;--wbwts-t:%4$s', $o['accent'], self::ink( $o['accent'] ), $o['background'], $o['text'] );

		ob_start();
		?>
		<div class="wbwts" data-wbwts="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwts-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Tire size calculator', 'wbw-tire-size-calculator' ) ); ?>">
				<header class="wbwts-head">
					<?php if ( $title ) : ?><h3 class="wbwts-title"><?php echo esc_html( $title ); ?></h3><?php endif; ?>
					<div class="wbwts-units">
						<label for="<?php echo esc_attr( $id ); ?>-unit"><?php esc_html_e( 'Show results in', 'wbw-tire-size-calculator' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-unit" data-k="unit"><?php self::choices( self::units(), $unit ); ?></select>
					</div>
				</header>

				<noscript><p class="wbwts-warn"><?php esc_html_e( 'Please turn on JavaScript to use this calculator.', 'wbw-tire-size-calculator' ); ?></p></noscript>

				<div class="wbwts-grid">
					<form class="wbwts-form" novalidate>
						<div class="wbwts-field is-size">
							<label for="<?php echo esc_attr( $id ); ?>-size"><?php esc_html_e( 'Tire size', 'wbw-tire-size-calculator' ); ?></label>
							<div class="wbwts-input"><input id="<?php echo esc_attr( $id ); ?>-size" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="60" data-k="size" aria-describedby="<?php echo esc_attr( $id ); ?>-size-h <?php echo esc_attr( $id ); ?>-size-e"></div>
							<p class="wbwts-err" id="<?php echo esc_attr( $id ); ?>-size-e" data-e="size" hidden></p>
							<p class="wbwts-help" id="<?php echo esc_attr( $id ); ?>-size-h"><?php esc_html_e( 'Type it as printed on the sidewall, for example 225/45R17.', 'wbw-tire-size-calculator' ); ?></p>
						</div>
						<fieldset class="wbwts-three">
							<legend><?php esc_html_e( 'Or enter the three numbers', 'wbw-tire-size-calculator' ); ?></legend>
							<?php
							self::field( $id, 'width', __( 'Tire width', 'wbw-tire-size-calculator' ), 'mm' );
							self::field( $id, 'ratio', __( 'Aspect ratio', 'wbw-tire-size-calculator' ), '%' );
							self::field( $id, 'rim', __( 'Rim diameter', 'wbw-tire-size-calculator' ), __( 'in', 'wbw-tire-size-calculator' ) );
							?>
						</fieldset>
						<div class="wbwts-actions">
							<button type="submit" class="wbwts-btn"><?php esc_html_e( 'Calculate', 'wbw-tire-size-calculator' ); ?></button>
							<button type="button" class="wbwts-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-tire-size-calculator' ); ?></button>
						</div>
					</form>

					<div class="wbwts-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Your result', 'wbw-tire-size-calculator' ); ?>">
						<div class="wbwts-top">
							<span><?php esc_html_e( 'Overall diameter', 'wbw-tire-size-calculator' ); ?></span>
							<strong data-o="diameter">—</strong>
							<span data-o="diameter2"></span>
						</div>
						<p class="wbwts-warn" data-o="note" hidden></p>
						<?php if ( $drawing ) : ?><div class="wbwts-drawing" data-o="drawing" role="img" aria-label="<?php esc_attr_e( 'Side and front view of the tire, drawn to scale. A: tire width. B: sidewall height. C: rim diameter. D: overall diameter.', 'wbw-tire-size-calculator' ); ?>"></div><?php endif; ?>
						<dl class="wbwts-tiles">
							<div><dt><?php esc_html_e( 'Sidewall height', 'wbw-tire-size-calculator' ); ?></dt><dd><b data-o="sidewall">—</b><small data-o="sidewall2"></small></dd></div>
							<div><dt><?php esc_html_e( 'Circumference', 'wbw-tire-size-calculator' ); ?></dt><dd><b data-o="circumference">—</b><small data-o="circumference2"></small></dd></div>
							<div><dt><?php esc_html_e( 'Revolutions per km', 'wbw-tire-size-calculator' ); ?></dt><dd><b data-o="perKm">—</b></dd></div>
							<div><dt><?php esc_html_e( 'Revolutions per mile', 'wbw-tire-size-calculator' ); ?></dt><dd><b data-o="perMile">—</b></dd></div>
						</dl>
						<p class="wbwts-sr" role="status" data-o="live"></p>
					</div>

					<?php if ( self::flag( $a['explain'], $o['explain'] ) ) : ?>
					<div class="wbwts-explain">
						<h4><?php esc_html_e( 'What each measurement means', 'wbw-tire-size-calculator' ); ?></h4>
						<ul>
							<?php foreach ( self::measurements() as $key => $m ) : ?>
							<li>
								<?php if ( $drawing && $m[0] ) : ?><i aria-hidden="true"><?php echo esc_html( $m[0] ); ?></i><?php endif; ?>
								<div><strong><?php echo esc_html( $m[1] ); ?></strong> <span data-x="<?php echo esc_attr( $key ); ?>"></span><p><?php echo esc_html( $m[2] ); ?></p></div>
							</li>
							<?php endforeach; ?>
						</ul>
					</div>
					<?php endif; ?>
				</div>

				<?php if ( self::flag( $a['print'], $o['print'] ) ) : ?>
				<div class="wbwts-tools"><button type="button" class="wbwts-btn is-quiet" data-act="print"><?php esc_html_e( 'Print results', 'wbw-tire-size-calculator' ); ?></button></div>
				<?php endif; ?>
				<?php if ( $o['disclaimer'] ) : ?><p class="wbwts-note" data-o="disclaimer"><?php echo esc_html( $o['disclaimer'] ); ?></p><?php endif; ?>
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
		<div class="wbwts-field">
			<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wbwts-input">
				<input id="<?php echo esc_attr( $fid ); ?>" type="text" inputmode="decimal" autocomplete="off" data-k="<?php echo esc_attr( $key ); ?>" aria-describedby="<?php echo esc_attr( $fid ); ?>-e">
				<span class="wbwts-unit"><?php echo esc_html( $unit ); ?></span>
			</div>
			<p class="wbwts-err" id="<?php echo esc_attr( $fid ); ?>-e" data-e="<?php echo esc_attr( $key ); ?>" hidden></p>
		</div>
		<?php
	}
}
