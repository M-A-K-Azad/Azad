<?php
/**
 * Bolt pattern finder: options, reference list, shortcode and block.
 *
 * @package WBWBoltPattern
 */

defined( 'ABSPATH' ) || exit;

class WBWBP_Core {

	const OPTION    = 'wbwbp_settings';
	const PATTERNS  = 'wbwbp_patterns';
	const SHORTCODE = 'wbw_bolt_pattern_finder';

	/** Bolt counts, and the most entries the reference list can hold. */
	const LUGS     = array( 3, 4, 5, 6, 8 );
	const MAX_ROWS = 1000;

	/** What the block can override. */
	const BLOCK = array( 'title', 'pattern', 'unit' );

	/** @var int Finders printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'       => __( 'Bolt Pattern Finder', 'wbw-bolt-pattern-finder' ),
			'pattern'     => '5x114.3',
			'unit'        => 'mm',
			'drawing'     => 1,
			'guide'       => 1,
			'reference'   => 1,
			'print'       => 1,
			'disclaimer'  => __( 'A matching bolt pattern alone does not mean that a wheel fits. Hub bore, offset, width, load rating, bolt or nut type and brake clearance matter too. Check the vehicle maker’s data or ask a wheel specialist.', 'wbw-bolt-pattern-finder' ),
			'accent'      => '#6d28d9',
			'background'  => '#ffffff',
			'text'        => '#111827',
			'delete_data' => 0,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		$o['pattern'] = self::parse( $o['pattern'] ) ? $o['pattern'] : '5x114.3';
		$o['unit']    = isset( self::units()[ $o['unit'] ] ) ? $o['unit'] : 'mm';
		return $o;
	}

	public static function units() {
		return array(
			'mm' => __( 'Millimeters', 'wbw-bolt-pattern-finder' ),
			'in' => __( 'Inches', 'wbw-bolt-pattern-finder' ),
		);
	}

	/**
	 * "5x114.3", "5 × 114,3 mm" or "5x4.5" as array( 5, 114.3 ), else null. Up to 20 without a unit is inches.
	 * Keep in step with parse() in finder.js.
	 */
	public static function parse( $value ) {
		$value = str_replace( ',', '.', is_scalar( $value ) ? (string) $value : '' );
		if ( ! preg_match( '~^\s*([34568])\s*[x×*]\s*(\d{1,3}(?:\.\d+)?)\s*(mm|in|")?\s*$~iuD', $value, $m ) ) {
			return null;
		}
		$n    = (float) $m[2];
		$unit = isset( $m[3] ) ? strtolower( $m[3] ) : '';
		if ( $unit ? 'mm' !== $unit : $n <= 20 ) {
			$n *= 25.4;
		}
		$n = floor( $n * 100 + 0.5 + 1e-6 ) / 100;
		return $n >= 50 && $n <= 400 ? array( (int) $m[1], $n ) : null;
	}

	/** 114.30 as "114.3", also where the server writes numbers with a comma. */
	public static function short( $n, $decimals = 2 ) {
		return rtrim( rtrim( number_format( (float) $n, $decimals, '.', '' ), '0' ), '.' );
	}

	/* ------------------------------------------------------------ reference list */

	/**
	 * Bolt pattern sizes in common use. They name no vehicles: the site owner adds those.
	 * Each entry: pattern, vehicle or use, hub bore in mm, thread, note.
	 */
	public static function common() {
		$sizes = array(
			3 => array( 112, 160 ),
			4 => array( 95.25, 98, 100, 101.6, 108, 110, 114.3, 130 ),
			5 => array( 98, 100, 105, 108, 110, 112, 114.3, 115, 118, 120, 120.65, 127, 130, 135, 139.7, 150, 160, 165.1, 205 ),
			6 => array( 114.3, 115, 120, 127, 130, 132, 135, 139.7, 180, 205 ),
			8 => array( 165.1, 170, 180, 200, 210 ),
		);
		$out   = array();
		foreach ( $sizes as $lugs => $list ) {
			foreach ( $list as $size ) {
				$out[] = array( $lugs . 'x' . self::short( $size ), '', '', '', '' );
			}
		}
		return $out;
	}

	/** The reference list as the owner saved it, or the common sizes when nothing was saved yet. */
	public static function patterns() {
		$rows = get_option( self::PATTERNS, null );
		return is_array( $rows ) ? $rows : self::common();
	}

	/** One entry with clean values, or null when the pattern or the hub bore cannot be used. */
	public static function entry( $cells ) {
		$cells = array_pad( array_values( (array) $cells ), 5, '' );
		$p     = self::parse( $cells[0] );
		$bore  = trim( str_ireplace( array( ',', 'mm' ), array( '.', '' ), (string) $cells[2] ) );
		if ( ! $p || ( '' !== $bore && ( ! preg_match( '~^\d{1,3}(\.\d+)?$~D', $bore ) || $bore < 10 || $bore > 300 ) ) ) {
			return null;
		}
		$text = static function ( $value, $length ) {
			return mb_substr( sanitize_text_field( (string) $value ), 0, $length );
		};
		return array( $p[0] . 'x' . self::short( $p[1] ), $text( $cells[1], 120 ), '' === $bore ? '' : self::short( $bore ), $text( $cells[3], 30 ), $text( $cells[4], 200 ) );
	}

	/** Entries sorted by bolt count, size and name, each one once. */
	public static function tidy( $rows ) {
		$out = array();
		foreach ( $rows as $row ) {
			$out[ implode( "\n", $row ) ] = $row;
		}
		usort(
			$out,
			static function ( $a, $b ) {
				$x = self::parse( $a[0] );
				$y = self::parse( $b[0] );
				return $x === $y ? strnatcasecmp( $a[1], $b[1] ) : ( $x < $y ? -1 : 1 );
			}
		);
		return array_slice( $out, 0, self::MAX_ROWS );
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
		load_plugin_textdomain( 'wbw-bolt-pattern-finder', false, dirname( plugin_basename( WBWBP_FILE ) ) . '/languages' );

		wp_register_style( 'wbwbp', WBWBP_URL . 'assets/finder.css', array(), WBWBP_VERSION );
		wp_register_script( 'wbwbp', WBWBP_URL . 'assets/finder.js', array(), WBWBP_VERSION, true );
		wp_localize_script(
			'wbwbp',
			'WBWBP_I18N',
			array(
				/* translators: 1: lowest value, 2: highest value, 3: unit */
				'value'    => __( 'Enter a number from %1$s to %2$s %3$s.', 'wbw-bolt-pattern-finder' ),
				'headline' => __( 'Bolt pattern', 'wbw-bolt-pattern-finder' ),
				/* translators: %1$s: bolt pattern, for example 5x4.5 */
				'imperial' => __( 'In inches: %1$s', 'wbw-bolt-pattern-finder' ),
				/* translators: %1$s: bolt pattern, for example 5x114.3 */
				'metric'   => __( 'In millimeters: %1$s', 'wbw-bolt-pattern-finder' ),
				'opposite' => __( 'Bolts opposite each other', 'wbw-bolt-pattern-finder' ),
				'furthest' => __( 'Bolts furthest apart', 'wbw-bolt-pattern-finder' ),
				/* translators: %1$s: list of bolt patterns */
				'similar'  => __( 'Easy to mix up with %1$s. These are different patterns, so check the exact size.', 'wbw-bolt-pattern-finder' ),
				/* translators: %1$s: list of bolt patterns */
				'nearest'  => __( 'Nearest sizes in the list: %1$s. Measure again, or look for the size marked on the wheel.', 'wbw-bolt-pattern-finder' ),
				/* translators: 1: entries shown, 2: entries found */
				'found'    => __( 'Showing %1$s of %2$s', 'wbw-bolt-pattern-finder' ),
				'none'     => __( 'Nothing found. Try only the bolt count and size, for example 5x112.', 'wbw-bolt-pattern-finder' ),
				'in'       => __( 'in', 'wbw-bolt-pattern-finder' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwbp-block', WBWBP_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWBP_VERSION, true );
		wp_set_script_translations( 'wbwbp-block', 'wbw-bolt-pattern-finder' );
		$text = array(
			'type'    => 'string',
			'default' => '',
		);
		register_block_type(
			'wbw/bolt-pattern-finder',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Bolt Pattern Finder', 'wbw-bolt-pattern-finder' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwbp-block',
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

	/** Headings of the reference list, in the order of an entry. */
	public static function columns() {
		return array(
			__( 'Pattern', 'wbw-bolt-pattern-finder' ),
			__( 'Vehicle or use', 'wbw-bolt-pattern-finder' ),
			__( 'Hub bore (mm)', 'wbw-bolt-pattern-finder' ),
			__( 'Thread', 'wbw-bolt-pattern-finder' ),
			__( 'Note', 'wbw-bolt-pattern-finder' ),
		);
	}

	/** [wbw_bolt_pattern_finder pattern="5x114.3" unit="mm|in" title="none" drawing="yes|no" guide="yes|no" reference="yes|no" print="yes|no"] */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array_fill_keys( array_merge( self::BLOCK, array( 'drawing', 'guide', 'reference', 'print' ) ), '' ),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		wp_enqueue_style( 'wbwbp' );
		wp_enqueue_script( 'wbwbp' );

		$unit  = isset( self::units()[ $a['unit'] ] ) ? $a['unit'] : $o['unit'];
		$title = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title = 'none' === $title ? '' : $title;
		$start = self::parse( $a['pattern'] );
		$start = $start ? $start : self::parse( $o['pattern'] );
		$rows  = self::patterns();
		$sizes = array();
		foreach ( $rows as $row ) {
			$p = self::parse( $row[0] );
			$sizes[ $p[0] ][ (string) $p[1] ] = $p[1];
		}
		$config = array(
			'start' => array(
				'lugs' => $start[0],
				'bcd'  => $start[1],
				'unit' => $unit,
			),
			'sizes' => (object) array_map( 'array_values', $sizes ),
		);

		++self::$count;
		$id    = 'wbwbp-' . self::$count;
		$style = sprintf( '--wbwbp-a:%1$s;--wbwbp-ai:%2$s;--wbwbp-bg:%3$s;--wbwbp-t:%4$s', $o['accent'], self::ink( $o['accent'] ), $o['background'], $o['text'] );

		ob_start();
		?>
		<div class="wbwbp" data-wbwbp="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwbp-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Bolt pattern finder', 'wbw-bolt-pattern-finder' ) ); ?>">
				<header class="wbwbp-head">
					<?php if ( $title ) : ?><h3 class="wbwbp-title"><?php echo esc_html( $title ); ?></h3><?php endif; ?>
					<div class="wbwbp-units">
						<label for="<?php echo esc_attr( $id ); ?>-unit"><?php esc_html_e( 'Unit', 'wbw-bolt-pattern-finder' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-unit" data-k="unit"><?php self::choices( self::units(), $unit ); ?></select>
					</div>
				</header>

				<noscript><p class="wbwbp-warn"><?php esc_html_e( 'Please turn on JavaScript to use the finder. The reference list works without it.', 'wbw-bolt-pattern-finder' ); ?></p></noscript>

				<div class="wbwbp-grid">
					<form class="wbwbp-form" novalidate>
						<fieldset class="wbwbp-lugs">
							<legend><?php esc_html_e( 'Number of bolts (lugs)', 'wbw-bolt-pattern-finder' ); ?></legend>
							<div>
								<?php foreach ( self::LUGS as $n ) : ?>
								<label><input type="radio" name="<?php echo esc_attr( $id ); ?>-lugs" value="<?php echo esc_attr( $n ); ?>" <?php checked( $start[0], $n ); ?>><span><?php echo esc_html( $n ); ?></span></label>
								<?php endforeach; ?>
							</div>
						</fieldset>
						<?php if ( $rows ) : ?>
						<div class="wbwbp-field">
							<label for="<?php echo esc_attr( $id ); ?>-common"><?php esc_html_e( 'Choose a size', 'wbw-bolt-pattern-finder' ); ?></label>
							<select class="wbwbp-select" id="<?php echo esc_attr( $id ); ?>-common" data-k="common"><option value=""><?php esc_html_e( 'Another size', 'wbw-bolt-pattern-finder' ); ?></option></select>
						</div>
						<?php endif; ?>
						<div class="wbwbp-field">
							<label for="<?php echo esc_attr( $id ); ?>-mode"><?php echo esc_html( $rows ? __( 'Or enter what you measured', 'wbw-bolt-pattern-finder' ) : __( 'What did you measure?', 'wbw-bolt-pattern-finder' ) ); ?></label>
							<select class="wbwbp-select" id="<?php echo esc_attr( $id ); ?>-mode" data-k="mode">
								<option value="bcd"><?php esc_html_e( 'Bolt circle diameter', 'wbw-bolt-pattern-finder' ); ?></option>
								<option value="next"><?php esc_html_e( 'Between two bolts next to each other', 'wbw-bolt-pattern-finder' ); ?></option>
							</select>
						</div>
						<div class="wbwbp-field">
							<label for="<?php echo esc_attr( $id ); ?>-size"><?php esc_html_e( 'Measurement, centre to centre', 'wbw-bolt-pattern-finder' ); ?></label>
							<div class="wbwbp-input">
								<input id="<?php echo esc_attr( $id ); ?>-size" type="text" inputmode="decimal" autocomplete="off" data-k="size" aria-describedby="<?php echo esc_attr( $id ); ?>-size-e">
								<span class="wbwbp-unit" data-o="unit"></span>
							</div>
							<p class="wbwbp-err" id="<?php echo esc_attr( $id ); ?>-size-e" data-o="sizeError" hidden></p>
						</div>
						<div class="wbwbp-actions">
							<button type="submit" class="wbwbp-btn"><?php esc_html_e( 'Show pattern', 'wbw-bolt-pattern-finder' ); ?></button>
							<button type="button" class="wbwbp-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-bolt-pattern-finder' ); ?></button>
						</div>
					</form>

					<div class="wbwbp-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Your result', 'wbw-bolt-pattern-finder' ); ?>">
						<div class="wbwbp-top">
							<span><?php esc_html_e( 'Bolt pattern', 'wbw-bolt-pattern-finder' ); ?></span>
							<strong data-o="pattern">—</strong>
							<span data-o="other"></span>
						</div>
						<p class="wbwbp-warn" data-o="note" hidden></p>
						<?php if ( self::flag( $a['drawing'], $o['drawing'] ) ) : ?>
						<figure class="wbwbp-drawing">
							<div data-o="drawing" role="img" aria-label="<?php esc_attr_e( 'The bolt holes of the wheel seen from the front, spread evenly on the bolt circle.', 'wbw-bolt-pattern-finder' ); ?>"></div>
							<figcaption>
								<span><i class="is-bcd"></i><?php esc_html_e( 'Bolt circle diameter', 'wbw-bolt-pattern-finder' ); ?> <b data-o="drawBcd"></b></span>
								<span><i class="is-next"></i><?php esc_html_e( 'Between two bolts', 'wbw-bolt-pattern-finder' ); ?> <b data-o="drawNext"></b></span>
								<span class="is-wide"><?php esc_html_e( 'Illustration. The centre hole and the size of the bolt holes are examples.', 'wbw-bolt-pattern-finder' ); ?></span>
							</figcaption>
						</figure>
						<?php endif; ?>
						<dl class="wbwbp-tiles">
							<div class="is-wide"><dt><?php esc_html_e( 'Bolt circle diameter', 'wbw-bolt-pattern-finder' ); ?></dt><dd><b data-o="bcd">—</b><small data-o="bcdOther"></small></dd></div>
							<div><dt><?php esc_html_e( 'Bolts next to each other', 'wbw-bolt-pattern-finder' ); ?></dt><dd><b data-o="next">—</b><small data-o="nextOther"></small></dd></div>
							<div><dt data-o="farLabel"><?php esc_html_e( 'Bolts opposite each other', 'wbw-bolt-pattern-finder' ); ?></dt><dd><b data-o="far">—</b><small data-o="farOther"></small></dd></div>
						</dl>
						<p class="wbwbp-sr" role="status" data-o="live"></p>
					</div>

					<?php if ( self::flag( $a['guide'], $o['guide'] ) ) : ?>
					<div class="wbwbp-guide">
						<h4><?php esc_html_e( 'How to read and measure a bolt pattern', 'wbw-bolt-pattern-finder' ); ?></h4>
						<ul>
							<li><?php esc_html_e( '5x114.3 means 5 bolts on a circle of 114.3 mm. This bolt circle runs through the centre of every bolt.', 'wbw-bolt-pattern-finder' ); ?></li>
							<li><?php esc_html_e( 'The same pattern in inches is 5x4.5.', 'wbw-bolt-pattern-finder' ); ?></li>
							<li><?php esc_html_e( '4, 6 or 8 bolts: measure from the centre of one bolt to the centre of the bolt opposite. That is the bolt circle diameter.', 'wbw-bolt-pattern-finder' ); ?></li>
							<li><?php esc_html_e( '3 or 5 bolts: no bolt has another one opposite. Measure between the centres of two bolts next to each other and choose that measurement above.', 'wbw-bolt-pattern-finder' ); ?></li>
							<li><?php esc_html_e( 'Tip: from the left edge of one hole to the left edge of the other is the same distance as centre to centre.', 'wbw-bolt-pattern-finder' ); ?></li>
						</ul>
					</div>
					<?php endif; ?>
				</div>

				<?php if ( self::flag( $a['print'], $o['print'] ) ) : ?>
				<div class="wbwbp-tools"><button type="button" class="wbwbp-btn is-quiet" data-act="print"><?php esc_html_e( 'Print results', 'wbw-bolt-pattern-finder' ); ?></button></div>
				<?php endif; ?>

				<?php
				if ( $rows && self::flag( $a['reference'], $o['reference'] ) ) {
					self::reference( $id, $rows );
				}
				?>
				<?php if ( $o['disclaimer'] ) : ?><p class="wbwbp-note" data-o="disclaimer"><?php echo esc_html( $o['disclaimer'] ); ?></p><?php endif; ?>
			</section>
		</div>
		<?php
		// One line: wpautop must not add <p> or <br> inside the finder.
		return trim( preg_replace( '/>\s+</', '><', ob_get_clean() ) );
	}

	/** The searchable list. Columns that no entry uses are left out. */
	private static function reference( $id, $rows ) {
		$used = array();
		foreach ( self::columns() as $i => $label ) {
			if ( $i && array_filter( array_column( $rows, $i ), 'strlen' ) ) {
				$used[ $i ] = $label;
			}
		}
		?>
		<div class="wbwbp-reference">
			<h4><?php esc_html_e( 'Bolt pattern reference', 'wbw-bolt-pattern-finder' ); ?></h4>
			<div class="wbwbp-search">
				<label for="<?php echo esc_attr( $id ); ?>-search"><?php esc_html_e( 'Search the list', 'wbw-bolt-pattern-finder' ); ?></label>
				<input type="search" id="<?php echo esc_attr( $id ); ?>-search" data-k="search" autocomplete="off" placeholder="5x114.3">
			</div>
			<p class="wbwbp-found" role="status" data-o="found"></p>
			<table class="wbwbp-table<?php echo $used ? ' is-full' : ''; ?>">
				<caption class="wbwbp-sr"><?php esc_html_e( 'Bolt pattern reference', 'wbw-bolt-pattern-finder' ); ?></caption>
				<thead><tr><th scope="col"><?php esc_html_e( 'Pattern', 'wbw-bolt-pattern-finder' ); ?></th><th scope="col"><?php esc_html_e( 'In inches', 'wbw-bolt-pattern-finder' ); ?></th>
				<?php foreach ( $used as $label ) : ?>
				<th scope="col"><?php echo esc_html( $label ); ?></th>
				<?php endforeach; ?>
				</tr></thead>
				<tbody>
					<?php
					foreach ( $rows as $row ) :
						$p = self::parse( $row[0] );
						/* translators: %s: bolt pattern, for example 5x114.3 */
						$show = sprintf( __( 'Show %s', 'wbw-bolt-pattern-finder' ), $row[0] );
						?>
					<tr data-p="<?php echo esc_attr( $row[0] ); ?>"><th scope="row"><button type="button" title="<?php echo esc_attr( $show ); ?>"><?php echo esc_html( $row[0] ); ?></button></th><td data-l="<?php esc_attr_e( 'In inches', 'wbw-bolt-pattern-finder' ); ?>"><?php echo esc_html( $p[0] . 'x' . self::short( $p[1] / 25.4 ) ); ?></td>
						<?php foreach ( $used as $i => $label ) : ?>
						<td<?php echo 1 === $i || 4 === $i ? ' class="is-text"' : ''; ?> data-l="<?php echo esc_attr( $label ); ?>"><?php echo esc_html( $row[ $i ] ); ?></td>
						<?php endforeach; ?>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<button type="button" class="wbwbp-btn is-quiet" data-act="more" hidden><?php esc_html_e( 'Show more', 'wbw-bolt-pattern-finder' ); ?></button>
		</div>
		<?php
	}

	private static function choices( $options, $value ) {
		foreach ( $options as $v => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $v ), selected( (string) $v, (string) $value, false ), esc_html( $text ) );
		}
	}
}
