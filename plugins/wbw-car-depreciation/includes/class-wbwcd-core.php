<?php
/**
 * Car depreciation calculator: options, methods, currencies, shortcode and block.
 *
 * @package WBWCarDepreciation
 */

defined( 'ABSPATH' ) || exit;

class WBWCD_Core {

	const OPTION    = 'wbwcd_settings';
	const SHORTCODE = 'wbw_car_depreciation';

	/** Longest forecast, in years. */
	const MAX_YEARS = 30;

	/** Highest car age, in years. */
	const MAX_AGE = 60;

	/** Rates in the year-by-year schedule; the last one is used for every later year. */
	const RATES = 6;

	/** @var int Calculators printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'         => __( 'Car Depreciation Calculator', 'wbw-car-depreciation' ),
			// Example numbers. The owner sets typical local values.
			'price'         => 25000,
			'age'           => 3,
			'years'         => 5,
			'method'        => 'declining',
			'rate_mode'     => 'same',
			'rate'          => 15,
			'rate_1'        => 20,
			'rate_2'        => 15,
			'rate_3'        => 15,
			'rate_4'        => 12,
			'rate_5'        => 12,
			'rate_6'        => 10,
			// 0: the mileage field starts empty.
			'distance'      => 15000,
			'distance_unit' => 'km',
			'currency'      => 'USD',
			'switcher'      => 1,
			'currencies'    => array( 'USD', 'EUR', 'GBP', 'BDT', 'INR', 'AED' ),
			'chart'         => 1,
			'table'         => 1,
			'print'         => 1,
			'disclaimer'    => __( 'This is an estimate from the rates entered above, not a market valuation. The real price of a car depends on its make, condition, mileage, service history and local demand.', 'wbw-car-depreciation' ),
			'accent'        => '#c2410c',
			'background'    => '#ffffff',
			'text'          => '#111827',
			'delete_data'   => 0,
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		$o = wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
		if ( ! isset( self::currencies()[ $o['currency'] ] ) ) {
			$o['currency'] = 'USD';
		}
		return $o;
	}

	/* ------------------------------------------------------------ choices */

	public static function distance_units() {
		return array(
			'km' => 'km',
			'mi' => __( 'miles', 'wbw-car-depreciation' ),
		);
	}

	public static function methods() {
		return array(
			'declining' => __( 'Declining (more at first)', 'wbw-car-depreciation' ),
			'straight'  => __( 'Straight line (same yearly)', 'wbw-car-depreciation' ),
		);
	}

	public static function rate_modes() {
		return array(
			'same'     => __( 'One rate for every year', 'wbw-car-depreciation' ),
			'schedule' => __( 'A different rate for each year', 'wbw-car-depreciation' ),
		);
	}

	/**
	 * Currencies: code => [ name, symbol, position, digit grouping, decimals ].
	 * Amounts are only formatted, never converted.
	 */
	public static function currencies() {
		static $list = null;
		if ( null === $list ) {
			$list = array(
				'USD' => array( __( 'US Dollar', 'wbw-car-depreciation' ), '$', 'before', 'western', 2 ),
				'EUR' => array( __( 'Euro', 'wbw-car-depreciation' ), '€', 'before', 'western', 2 ),
				'GBP' => array( __( 'British Pound', 'wbw-car-depreciation' ), '£', 'before', 'western', 2 ),
				'BDT' => array( __( 'Bangladeshi Taka', 'wbw-car-depreciation' ), '৳', 'before', 'indian', 0 ),
				'INR' => array( __( 'Indian Rupee', 'wbw-car-depreciation' ), '₹', 'before', 'indian', 0 ),
				'PKR' => array( __( 'Pakistani Rupee', 'wbw-car-depreciation' ), 'Rs ', 'before', 'indian', 0 ),
				'NPR' => array( __( 'Nepalese Rupee', 'wbw-car-depreciation' ), 'Rs ', 'before', 'indian', 0 ),
				'LKR' => array( __( 'Sri Lankan Rupee', 'wbw-car-depreciation' ), 'Rs ', 'before', 'western', 0 ),
				'AED' => array( __( 'UAE Dirham', 'wbw-car-depreciation' ), 'AED ', 'before', 'western', 2 ),
				'SAR' => array( __( 'Saudi Riyal', 'wbw-car-depreciation' ), 'SAR ', 'before', 'western', 2 ),
				'QAR' => array( __( 'Qatari Riyal', 'wbw-car-depreciation' ), 'QAR ', 'before', 'western', 2 ),
				'KWD' => array( __( 'Kuwaiti Dinar', 'wbw-car-depreciation' ), 'KWD ', 'before', 'western', 3 ),
				'OMR' => array( __( 'Omani Rial', 'wbw-car-depreciation' ), 'OMR ', 'before', 'western', 3 ),
				'CAD' => array( __( 'Canadian Dollar', 'wbw-car-depreciation' ), 'C$', 'before', 'western', 2 ),
				'AUD' => array( __( 'Australian Dollar', 'wbw-car-depreciation' ), 'A$', 'before', 'western', 2 ),
				'NZD' => array( __( 'New Zealand Dollar', 'wbw-car-depreciation' ), 'NZ$', 'before', 'western', 2 ),
				'SGD' => array( __( 'Singapore Dollar', 'wbw-car-depreciation' ), 'S$', 'before', 'western', 2 ),
				'MYR' => array( __( 'Malaysian Ringgit', 'wbw-car-depreciation' ), 'RM ', 'before', 'western', 2 ),
				'IDR' => array( __( 'Indonesian Rupiah', 'wbw-car-depreciation' ), 'Rp ', 'before', 'western', 0 ),
				'PHP' => array( __( 'Philippine Peso', 'wbw-car-depreciation' ), '₱', 'before', 'western', 2 ),
				'THB' => array( __( 'Thai Baht', 'wbw-car-depreciation' ), '฿', 'before', 'western', 2 ),
				'JPY' => array( __( 'Japanese Yen', 'wbw-car-depreciation' ), '¥', 'before', 'western', 0 ),
				'CNY' => array( __( 'Chinese Yuan', 'wbw-car-depreciation' ), 'CN¥', 'before', 'western', 2 ),
				'KRW' => array( __( 'South Korean Won', 'wbw-car-depreciation' ), '₩', 'before', 'western', 0 ),
				'CHF' => array( __( 'Swiss Franc', 'wbw-car-depreciation' ), 'CHF ', 'before', 'western', 2 ),
				'SEK' => array( __( 'Swedish Krona', 'wbw-car-depreciation' ), ' kr', 'after', 'western', 2 ),
				'TRY' => array( __( 'Turkish Lira', 'wbw-car-depreciation' ), '₺', 'before', 'western', 2 ),
				'ZAR' => array( __( 'South African Rand', 'wbw-car-depreciation' ), 'R ', 'before', 'western', 2 ),
				'NGN' => array( __( 'Nigerian Naira', 'wbw-car-depreciation' ), '₦', 'before', 'western', 2 ),
				'BRL' => array( __( 'Brazilian Real', 'wbw-car-depreciation' ), 'R$ ', 'before', 'western', 2 ),
			);
		}
		return $list;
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
		load_plugin_textdomain( 'wbw-car-depreciation', false, dirname( plugin_basename( WBWCD_FILE ) ) . '/languages' );

		wp_register_style( 'wbwcd', WBWCD_URL . 'assets/calculator.css', array(), WBWCD_VERSION );
		wp_register_script( 'wbwcd', WBWCD_URL . 'assets/calculator.js', array(), WBWCD_VERSION, true );
		wp_localize_script(
			'wbwcd',
			'WBWCD_I18N',
			array(
				'price'      => __( 'Enter a price above zero.', 'wbw-car-depreciation' ),
				'age'        => __( 'Enter an age from 0 to 60 years.', 'wbw-car-depreciation' ),
				'value'      => __( 'Enter a value above zero, or leave it empty.', 'wbw-car-depreciation' ),
				'years'      => __( 'Enter whole years, from 1 to 30.', 'wbw-car-depreciation' ),
				'distance'   => __( 'Enter a distance above zero, or leave it empty.', 'wbw-car-depreciation' ),
				'percent'    => __( 'Enter a rate from 0 to 100.', 'wbw-car-depreciation' ),
				'fix'        => __( 'Check the highlighted fields to see your result.', 'wbw-car-depreciation' ),
				/* translators: %1$s: time, for example 5 years */
				'headline'   => __( 'Estimated value in %1$s', 'wbw-car-depreciation' ),
				/* translators: %1$s: amount, %2$s: time, for example 5 years */
				'loses'      => __( 'The car loses about %1$s in the next %2$s.', 'wbw-car-depreciation' ),
				/* translators: %1$s: number of years */
				'zero'       => __( 'With this rate, the value reaches zero when the car is about %1$s years old.', 'wbw-car-depreciation' ),
				/* translators: %1$s: percentage */
				'implied'    => __( 'The current value you entered means a loss of about %1$s a year so far.', 'wbw-car-depreciation' ),
				'nowGiven'   => __( 'Value now (entered)', 'wbw-car-depreciation' ),
				'nowGuess'   => __( 'Estimated value now', 'wbw-car-depreciation' ),
				'lostSoFar'  => __( 'Value lost so far', 'wbw-car-depreciation' ),
				'wonSoFar'   => __( 'Value gained so far', 'wbw-car-depreciation' ),
				'lostTotal'  => __( 'Total value lost since new', 'wbw-car-depreciation' ),
				'wonTotal'   => __( 'Total value gained since new', 'wbw-car-depreciation' ),
				'perKm'      => __( 'Value lost per km', 'wbw-car-depreciation' ),
				'perMile'    => __( 'Value lost per mile', 'wbw-car-depreciation' ),
				/* translators: %1$s: number */
				'year1'      => __( '%1$s year', 'wbw-car-depreciation' ),
				/* translators: %1$s: number */
				'yearN'      => __( '%1$s years', 'wbw-car-depreciation' ),
				'new'        => __( 'New', 'wbw-car-depreciation' ),
				'today'      => __( 'Today', 'wbw-car-depreciation' ),
				/* translators: %1$s: age in years */
				'ageNo'      => __( 'Age %1$s', 'wbw-car-depreciation' ),
				/* translators: %1$s: year number */
				'yearNo'     => __( 'Year %1$s', 'wbw-car-depreciation' ),
				'worth'      => __( 'Value', 'wbw-car-depreciation' ),
				'lost'       => __( 'Lost since new', 'wbw-car-depreciation' ),
				'axis'       => __( 'Age of the car in years', 'wbw-car-depreciation' ),
				'ofPrice'    => __( 'The rate is a % of the purchase price.', 'wbw-car-depreciation' ),
				'ofValue'    => __( 'The rate is a % of the car’s value at the start of each year.', 'wbw-car-depreciation' ),
				'inputs'     => __( 'Your numbers', 'wbw-car-depreciation' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwcd-block', WBWCD_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWCD_VERSION, true );
		wp_set_script_translations( 'wbwcd-block', 'wbw-car-depreciation' );
		$text = array(
			'type'    => 'string',
			'default' => '',
		);
		register_block_type(
			'wbw/car-depreciation',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Car Depreciation Calculator', 'wbw-car-depreciation' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwcd-block',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'title'         => $text,
					'price'         => $text,
					'age'           => $text,
					'current_value' => $text,
					'rate'          => $text,
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
			)
		);
	}

	public static function render_block( $attributes ) {
		return '<div ' . get_block_wrapper_attributes() . '>' . self::shortcode( array_intersect_key( (array) $attributes, array_flip( array( 'title', 'price', 'age', 'current_value', 'rate' ) ) ) ) . '</div>';
	}

	/** Shortcode number: the given value when it is inside the limits, else the fallback. */
	private static function number( $value, $min, $max, $fallback ) {
		return is_numeric( $value ) && $value >= $min && $value <= $max ? (float) $value : $fallback;
	}

	private static function flag( $value, $fallback ) {
		if ( '' === $value ) {
			return (bool) $fallback;
		}
		return in_array( strtolower( (string) $value ), array( 'yes', '1', 'true', 'on' ), true );
	}

	private static function choice( $value, $allowed, $fallback ) {
		return array_key_exists( (string) $value, $allowed ) ? (string) $value : $fallback;
	}

	/**
	 * [wbw_car_depreciation price="25000" age="3" current_value="" years="5" method="declining|straight" rate="15"
	 *  rates="20,15,15,12,12,10" distance="15000" distance_unit="km|mi" currency="USD" title="none"
	 *  switcher="yes|no" chart="yes|no" table="yes|no" print="yes|no"]
	 *
	 * rate sets one rate for every year, rates a schedule: year 1, year 2 … and the last one for all later years.
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array_fill_keys( array( 'title', 'price', 'age', 'current_value', 'years', 'method', 'rate', 'rates', 'distance', 'distance_unit', 'currency', 'switcher', 'chart', 'table', 'print' ), '' ),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		wp_enqueue_style( 'wbwcd' );
		wp_enqueue_script( 'wbwcd' );

		$all      = self::currencies();
		$currency = self::choice( strtoupper( (string) $a['currency'] ), $all, $o['currency'] );
		$codes    = self::flag( $a['switcher'], $o['switcher'] ) ? array_unique( array_merge( array( $currency ), (array) $o['currencies'] ) ) : array( $currency );
		$offered  = array_intersect_key( $all, array_flip( $codes ) );
		$title    = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title    = 'none' === $title ? '' : $title;

		$mode  = $o['rate_mode'];
		$rates = array();
		for ( $i = 1; $i <= self::RATES; $i++ ) {
			$rates[] = (float) $o[ 'rate_' . $i ];
		}
		$given = array_map( 'trim', explode( ',', (string) $a['rates'] ) );
		$valid = array_filter(
			$given,
			static function ( $r ) {
				return null !== self::number( $r, 0, 100, null );
			}
		);
		$rate  = self::number( $a['rate'], 0, 100, null );
		if ( count( $valid ) === count( $given ) ) {
			$mode  = 'schedule';
			$rates = array_slice( array_pad( array_map( 'floatval', $given ), self::RATES, (float) end( $given ) ), 0, self::RATES );
		} elseif ( null !== $rate ) {
			$mode = 'same';
		}

		// Distance: value, the unit it is in, the unit to show. The value from the settings keeps its meaning in another unit.
		$unit   = self::choice( $a['distance_unit'], self::distance_units(), $o['distance_unit'] );
		$own    = self::number( $a['distance'], 0, 1e7, null );
		$config = array(
			'currencies' => array_map(
				static function ( $c ) {
					return array_slice( $c, 1 );
				},
				$offered
			),
			'distance'   => null === $own ? array( (float) $o['distance'], $o['distance_unit'], $unit ) : array( $own, $unit, $unit ),
			'numbers'    => array(
				'price' => self::number( $a['price'], 0.01, 1e12, (float) $o['price'] ),
				'age'   => self::number( $a['age'], 0, self::MAX_AGE, (float) $o['age'] ),
				'value' => self::number( $a['current_value'], 0.01, 1e12, null ),
				'years' => (int) self::number( $a['years'], 1, self::MAX_YEARS, $o['years'] ),
				'rate'  => null === $rate ? (float) $o['rate'] : $rate,
			),
			'rates'      => $rates,
			'choices'    => array(
				'currency' => $currency,
				'method'   => self::choice( strtolower( (string) $a['method'] ), self::methods(), $o['method'] ),
				'mode'     => $mode,
			),
		);

		++self::$count;
		$id    = 'wbwcd-' . self::$count;
		$style = sprintf( '--wbwcd-a:%1$s;--wbwcd-ai:%2$s;--wbwcd-bg:%3$s;--wbwcd-t:%4$s', $o['accent'], self::ink( $o['accent'] ), $o['background'], $o['text'] );
		$names = array();
		foreach ( $offered as $code => $c ) {
			$names[ $code ] = $code . ' – ' . $c[0];
		}

		ob_start();
		?>
		<div class="wbwcd" data-wbwcd="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwcd-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Car depreciation calculator', 'wbw-car-depreciation' ) ); ?>">
				<?php if ( $title || count( $offered ) > 1 ) : ?>
				<header class="wbwcd-head">
					<?php if ( $title ) : ?><h3 class="wbwcd-title"><?php echo esc_html( $title ); ?></h3><?php endif; ?>
					<?php if ( count( $offered ) > 1 ) : ?>
					<div class="wbwcd-currency">
						<label for="<?php echo esc_attr( $id ); ?>-cur"><?php esc_html_e( 'Currency', 'wbw-car-depreciation' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-cur" data-k="currency" title="<?php esc_attr_e( 'Changes the currency symbol only. Amounts are not converted.', 'wbw-car-depreciation' ); ?>"><?php self::choices( $names, $currency ); ?></select>
					</div>
					<?php endif; ?>
				</header>
				<?php endif; ?>
				<?php if ( count( $offered ) < 2 ) : ?><input type="hidden" data-k="currency" value="<?php echo esc_attr( $currency ); ?>"><?php endif; ?>

				<noscript><p class="wbwcd-warn"><?php esc_html_e( 'Please turn on JavaScript to use this calculator.', 'wbw-car-depreciation' ); ?></p></noscript>

				<div class="wbwcd-grid">
					<form class="wbwcd-form" novalidate>
						<?php self::field( $id, 'price', __( 'Purchase price when new', 'wbw-car-depreciation' ), '', array(), true ); ?>
						<div class="wbwcd-two">
							<?php
							self::field( $id, 'age', __( 'Age of the car', 'wbw-car-depreciation' ), __( 'years', 'wbw-car-depreciation' ) );
							self::field( $id, 'years', __( 'Years you will keep it', 'wbw-car-depreciation' ), __( 'years', 'wbw-car-depreciation' ) );
							?>
						</div>
						<?php
						self::field( $id, 'value', __( 'Current value, if you know it (optional)', 'wbw-car-depreciation' ), '', array(), true );
						self::field( $id, 'distance', __( 'Distance per year (optional)', 'wbw-car-depreciation' ), '', self::distance_units() );
						?>
						<fieldset>
							<legend><?php esc_html_e( 'How it loses value', 'wbw-car-depreciation' ); ?></legend>
							<?php
							self::pick( $id, 'method', __( 'Method', 'wbw-car-depreciation' ), self::methods() );
							self::pick( $id, 'mode', __( 'Depreciation rate', 'wbw-car-depreciation' ), self::rate_modes() );
							?>
							<div data-o="same"><?php self::field( $id, 'rate', __( 'Loss per year', 'wbw-car-depreciation' ), '%' ); ?></div>
							<div class="wbwcd-rates" data-o="schedule" hidden>
								<?php
								for ( $i = 1; $i <= self::RATES; $i++ ) {
									/* translators: %d: year number */
									$label = $i < self::RATES ? sprintf( __( 'Year %d', 'wbw-car-depreciation' ), $i ) : __( 'Later years', 'wbw-car-depreciation' );
									self::field( $id, 'r' . $i, $label, '%' );
								}
								?>
							</div>
							<p class="wbwcd-sub" data-o="basis"></p>
						</fieldset>
						<div class="wbwcd-actions">
							<button type="submit" class="wbwcd-btn"><?php esc_html_e( 'Calculate', 'wbw-car-depreciation' ); ?></button>
							<button type="button" class="wbwcd-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-car-depreciation' ); ?></button>
						</div>
					</form>

					<div class="wbwcd-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Your result', 'wbw-car-depreciation' ); ?>">
						<div class="wbwcd-main-cost">
							<span data-o="label"></span>
							<strong data-o="total">—</strong>
						</div>
						<p class="wbwcd-warn" data-o="note" hidden></p>
						<p class="wbwcd-session" data-o="verdict" hidden></p>
						<div class="wbwcd-table">
							<table data-o="summary">
								<tbody>
									<?php
									$rows = array(
										'now'     => __( 'Estimated value now', 'wbw-car-depreciation' ),
										'lostNow' => __( 'Value lost so far', 'wbw-car-depreciation' ),
										'yearly'  => __( 'Average loss per year', 'wbw-car-depreciation' ),
										'monthly' => __( 'Average loss per month', 'wbw-car-depreciation' ),
										'each'    => __( 'Value lost per km', 'wbw-car-depreciation' ),
										'total'   => __( 'Total value lost since new', 'wbw-car-depreciation' ),
										'percent' => __( 'Total depreciation', 'wbw-car-depreciation' ),
									);
									foreach ( $rows as $key => $label ) :
										?>
									<tr data-row="<?php echo esc_attr( $key ); ?>"><th scope="row"><?php echo esc_html( $label ); ?></th><td>—</td></tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
						<p class="wbwcd-sub" data-o="average"><?php esc_html_e( 'Averages are for the years you will keep the car.', 'wbw-car-depreciation' ); ?></p>
						<p class="wbwcd-sr" role="status" data-o="live"></p>
					</div>
				</div>

				<?php if ( self::flag( $a['chart'], $o['chart'] ) ) : ?>
				<div class="wbwcd-more">
					<div class="wbwcd-more-head">
						<h4><?php esc_html_e( 'Value over time', 'wbw-car-depreciation' ); ?></h4>
						<p class="wbwcd-legend"><span><i class="wbwcd-key is-past"></i><?php esc_html_e( 'Until today', 'wbw-car-depreciation' ); ?></span><span><i class="wbwcd-key"></i><?php esc_html_e( 'Forecast', 'wbw-car-depreciation' ); ?></span></p>
					</div>
					<div class="wbwcd-plot" data-o="plot" tabindex="0" role="img"></div>
				</div>
				<?php endif; ?>
				<?php if ( self::flag( $a['table'], $o['table'] ) ) : ?>
				<div class="wbwcd-more">
					<h4><?php esc_html_e( 'Value year by year', 'wbw-car-depreciation' ); ?></h4>
					<div class="wbwcd-table">
						<table data-o="years">
							<thead><tr><th scope="col"><?php esc_html_e( 'From today', 'wbw-car-depreciation' ); ?></th><th scope="col"><?php esc_html_e( 'Value', 'wbw-car-depreciation' ); ?></th><th scope="col"><?php esc_html_e( 'Lost that year', 'wbw-car-depreciation' ); ?></th><th scope="col"><?php esc_html_e( 'Total lost', 'wbw-car-depreciation' ); ?></th></tr></thead>
							<tbody></tbody>
						</table>
					</div>
				</div>
				<?php endif; ?>

				<?php if ( self::flag( $a['print'], $o['print'] ) ) : ?>
				<div class="wbwcd-tools"><button type="button" class="wbwcd-btn is-quiet" data-act="print"><?php esc_html_e( 'Print results', 'wbw-car-depreciation' ); ?></button></div>
				<?php endif; ?>
				<?php if ( $o['disclaimer'] ) : ?><p class="wbwcd-note" data-o="disclaimer"><?php echo esc_html( $o['disclaimer'] ); ?></p><?php endif; ?>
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

	/** One labelled number field, with a fixed unit or a unit drop-down. calculator.js fills in the starting value. */
	private static function field( $id, $key, $label, $unit, $units = array(), $money = false ) {
		$fid = $id . '-' . $key;
		?>
		<div class="wbwcd-field">
			<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wbwcd-input">
				<?php if ( $money ) : ?><span class="wbwcd-unit" data-symbol aria-hidden="true"></span><?php endif; ?>
				<input id="<?php echo esc_attr( $fid ); ?>" type="text" inputmode="decimal" autocomplete="off" data-k="<?php echo esc_attr( $key ); ?>" aria-describedby="<?php echo esc_attr( $fid ); ?>-e">
				<?php if ( $unit ) : ?><span class="wbwcd-unit"><?php echo esc_html( $unit ); ?></span><?php endif; ?>
				<?php if ( $units ) : ?><select data-k="<?php echo esc_attr( $key ); ?>Unit" aria-label="<?php /* translators: %s: field name */ echo esc_attr( sprintf( __( 'Unit: %s', 'wbw-car-depreciation' ), $label ) ); ?>"><?php self::choices( $units, '' ); ?></select><?php endif; ?>
			</div>
			<p class="wbwcd-err" id="<?php echo esc_attr( $fid ); ?>-e" data-e="<?php echo esc_attr( $key ); ?>" hidden></p>
		</div>
		<?php
	}

	/** One labelled drop-down. */
	private static function pick( $id, $key, $label, $options ) {
		?>
		<div class="wbwcd-field">
			<label for="<?php echo esc_attr( $id . '-' . $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wbwcd-input is-pick"><select id="<?php echo esc_attr( $id . '-' . $key ); ?>" data-k="<?php echo esc_attr( $key ); ?>"><?php self::choices( $options, '' ); ?></select></div>
		</div>
		<?php
	}
}
