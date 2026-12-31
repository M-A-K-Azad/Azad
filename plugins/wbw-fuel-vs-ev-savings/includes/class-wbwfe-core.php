<?php
/**
 * Fuel vs EV savings calculator: options, units, currencies, shortcode and block.
 *
 * @package WBWFuelVsEV
 */

defined( 'ABSPATH' ) || exit;

class WBWFE_Core {

	const OPTION    = 'wbwfe_settings';
	const SHORTCODE = 'wbw_fuel_vs_ev_savings';

	/** Longest comparison, in years. */
	const MAX_YEARS = 30;

	/** @var int Calculators printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'             => __( 'Fuel vs EV Savings Calculator', 'wbw-fuel-vs-ev-savings' ),
			// Example numbers. The owner sets local values.
			'distance'          => 15000,
			'distance_unit'     => 'km',
			'years'             => 8,
			'economy'           => 15,
			'economy_unit'      => 'kml',
			'fuel_price'        => 1.2,
			'price_unit'        => 'l',
			'fuel_maintenance'  => 600,
			'consumption'       => 18,
			'consumption_unit'  => 'kwh100km',
			'electricity_price' => 0.17,
			'ev_maintenance'    => 400,
			// Below zero: the EV costs less to buy.
			'price_difference'  => 5000,
			'currency'          => 'USD',
			'switcher'          => 1,
			'currencies'        => array( 'USD', 'EUR', 'GBP', 'BDT', 'INR', 'AED' ),
			'chart'             => 1,
			'table'             => 1,
			'print'             => 1,
			'disclaimer'        => __( 'This is an estimate from the numbers entered above, not a promise of savings. It leaves out loan interest, insurance, taxes, battery replacement, resale value and price changes.', 'wbw-fuel-vs-ev-savings' ),
			'accent'            => '#6d28d9',
			'fuel'              => '#d97706',
			'background'        => '#ffffff',
			'text'              => '#111827',
			'delete_data'       => 0,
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

	/* ------------------------------------------------------------ units (calculator.js converts them) */

	public static function distance_units() {
		return array(
			'km' => 'km',
			'mi' => __( 'miles', 'wbw-fuel-vs-ev-savings' ),
		);
	}

	public static function economy_units() {
		return array(
			'kml'    => 'km/L',
			'l100'   => 'L/100 km',
			'mpg_us' => __( 'MPG (US)', 'wbw-fuel-vs-ev-savings' ),
			'mpg_uk' => __( 'MPG (UK)', 'wbw-fuel-vs-ev-savings' ),
		);
	}

	public static function price_units() {
		return array(
			'l'      => __( 'per litre', 'wbw-fuel-vs-ev-savings' ),
			'gal_us' => __( 'per gal (US)', 'wbw-fuel-vs-ev-savings' ),
			'gal_uk' => __( 'per gal (UK)', 'wbw-fuel-vs-ev-savings' ),
		);
	}

	public static function consumption_units() {
		return array(
			'kwh100km' => 'kWh/100 km',
			'kmkwh'    => 'km/kWh',
			'kwh100mi' => __( 'kWh/100 miles', 'wbw-fuel-vs-ev-savings' ),
			'mikwh'    => __( 'miles/kWh', 'wbw-fuel-vs-ev-savings' ),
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
				'USD' => array( __( 'US Dollar', 'wbw-fuel-vs-ev-savings' ), '$', 'before', 'western', 2 ),
				'EUR' => array( __( 'Euro', 'wbw-fuel-vs-ev-savings' ), '€', 'before', 'western', 2 ),
				'GBP' => array( __( 'British Pound', 'wbw-fuel-vs-ev-savings' ), '£', 'before', 'western', 2 ),
				'BDT' => array( __( 'Bangladeshi Taka', 'wbw-fuel-vs-ev-savings' ), '৳', 'before', 'indian', 0 ),
				'INR' => array( __( 'Indian Rupee', 'wbw-fuel-vs-ev-savings' ), '₹', 'before', 'indian', 0 ),
				'PKR' => array( __( 'Pakistani Rupee', 'wbw-fuel-vs-ev-savings' ), 'Rs ', 'before', 'indian', 0 ),
				'NPR' => array( __( 'Nepalese Rupee', 'wbw-fuel-vs-ev-savings' ), 'Rs ', 'before', 'indian', 0 ),
				'LKR' => array( __( 'Sri Lankan Rupee', 'wbw-fuel-vs-ev-savings' ), 'Rs ', 'before', 'western', 0 ),
				'AED' => array( __( 'UAE Dirham', 'wbw-fuel-vs-ev-savings' ), 'AED ', 'before', 'western', 2 ),
				'SAR' => array( __( 'Saudi Riyal', 'wbw-fuel-vs-ev-savings' ), 'SAR ', 'before', 'western', 2 ),
				'QAR' => array( __( 'Qatari Riyal', 'wbw-fuel-vs-ev-savings' ), 'QAR ', 'before', 'western', 2 ),
				'KWD' => array( __( 'Kuwaiti Dinar', 'wbw-fuel-vs-ev-savings' ), 'KWD ', 'before', 'western', 3 ),
				'OMR' => array( __( 'Omani Rial', 'wbw-fuel-vs-ev-savings' ), 'OMR ', 'before', 'western', 3 ),
				'CAD' => array( __( 'Canadian Dollar', 'wbw-fuel-vs-ev-savings' ), 'C$', 'before', 'western', 2 ),
				'AUD' => array( __( 'Australian Dollar', 'wbw-fuel-vs-ev-savings' ), 'A$', 'before', 'western', 2 ),
				'NZD' => array( __( 'New Zealand Dollar', 'wbw-fuel-vs-ev-savings' ), 'NZ$', 'before', 'western', 2 ),
				'SGD' => array( __( 'Singapore Dollar', 'wbw-fuel-vs-ev-savings' ), 'S$', 'before', 'western', 2 ),
				'MYR' => array( __( 'Malaysian Ringgit', 'wbw-fuel-vs-ev-savings' ), 'RM ', 'before', 'western', 2 ),
				'IDR' => array( __( 'Indonesian Rupiah', 'wbw-fuel-vs-ev-savings' ), 'Rp ', 'before', 'western', 0 ),
				'PHP' => array( __( 'Philippine Peso', 'wbw-fuel-vs-ev-savings' ), '₱', 'before', 'western', 2 ),
				'THB' => array( __( 'Thai Baht', 'wbw-fuel-vs-ev-savings' ), '฿', 'before', 'western', 2 ),
				'JPY' => array( __( 'Japanese Yen', 'wbw-fuel-vs-ev-savings' ), '¥', 'before', 'western', 0 ),
				'CNY' => array( __( 'Chinese Yuan', 'wbw-fuel-vs-ev-savings' ), 'CN¥', 'before', 'western', 2 ),
				'KRW' => array( __( 'South Korean Won', 'wbw-fuel-vs-ev-savings' ), '₩', 'before', 'western', 0 ),
				'CHF' => array( __( 'Swiss Franc', 'wbw-fuel-vs-ev-savings' ), 'CHF ', 'before', 'western', 2 ),
				'SEK' => array( __( 'Swedish Krona', 'wbw-fuel-vs-ev-savings' ), ' kr', 'after', 'western', 2 ),
				'TRY' => array( __( 'Turkish Lira', 'wbw-fuel-vs-ev-savings' ), '₺', 'before', 'western', 2 ),
				'ZAR' => array( __( 'South African Rand', 'wbw-fuel-vs-ev-savings' ), 'R ', 'before', 'western', 2 ),
				'NGN' => array( __( 'Nigerian Naira', 'wbw-fuel-vs-ev-savings' ), '₦', 'before', 'western', 2 ),
				'BRL' => array( __( 'Brazilian Real', 'wbw-fuel-vs-ev-savings' ), 'R$ ', 'before', 'western', 2 ),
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
		load_plugin_textdomain( 'wbw-fuel-vs-ev-savings', false, dirname( plugin_basename( WBWFE_FILE ) ) . '/languages' );

		wp_register_style( 'wbwfe', WBWFE_URL . 'assets/calculator.css', array(), WBWFE_VERSION );
		wp_register_script( 'wbwfe', WBWFE_URL . 'assets/calculator.js', array(), WBWFE_VERSION, true );
		wp_localize_script(
			'wbwfe',
			'WBWFE_I18N',
			array(
				'distance'    => __( 'Enter a distance above zero.', 'wbw-fuel-vs-ev-savings' ),
				'years'       => __( 'Enter whole years, from 1 to 30.', 'wbw-fuel-vs-ev-savings' ),
				'economy'     => __( 'Enter a fuel economy above zero.', 'wbw-fuel-vs-ev-savings' ),
				'fuelPrice'   => __( 'Enter a price, or 0.', 'wbw-fuel-vs-ev-savings' ),
				'fuelCare'    => __( 'Enter an amount, or 0.', 'wbw-fuel-vs-ev-savings' ),
				'consumption' => __( 'Enter an energy use above zero.', 'wbw-fuel-vs-ev-savings' ),
				'evPrice'     => __( 'Enter a price, or 0 for free charging.', 'wbw-fuel-vs-ev-savings' ),
				'evCare'      => __( 'Enter an amount, or 0.', 'wbw-fuel-vs-ev-savings' ),
				'extra'       => __( 'Enter an amount, or 0.', 'wbw-fuel-vs-ev-savings' ),
				'fix'         => __( 'Check the highlighted fields to see your result.', 'wbw-fuel-vs-ev-savings' ),
				/* translators: %1$s: time, for example 8 years */
				'saving'      => __( 'Estimated saving with the EV over %1$s', 'wbw-fuel-vs-ev-savings' ),
				/* translators: %1$s: time, for example 8 years */
				'extraCost'   => __( 'Estimated extra cost with the EV over %1$s', 'wbw-fuel-vs-ev-savings' ),
				/* translators: %1$s: time, for example 5 years 4 months */
				'pays'        => __( 'The EV pays back its higher price after about %1$s.', 'wbw-fuel-vs-ev-savings' ),
				/* translators: %1$s: time, for example 5 years 4 months */
				'fuelWins'    => __( 'The EV is cheaper to buy, but the fuel car costs less in total after about %1$s.', 'wbw-fuel-vs-ev-savings' ),
				'evAlways'    => __( 'The EV costs less from the start.', 'wbw-fuel-vs-ev-savings' ),
				'fuelAlways'  => __( 'The fuel car costs less from the start.', 'wbw-fuel-vs-ev-savings' ),
				'never'       => __( 'With these numbers, the EV does not pay back its higher price.', 'wbw-fuel-vs-ev-savings' ),
				'same'        => __( 'Both cars cost the same.', 'wbw-fuel-vs-ev-savings' ),
				/* translators: %1$s: number */
				'year1'       => __( '%1$s year', 'wbw-fuel-vs-ev-savings' ),
				/* translators: %1$s: number */
				'yearN'       => __( '%1$s years', 'wbw-fuel-vs-ev-savings' ),
				/* translators: %1$s: number */
				'month1'      => __( '%1$s month', 'wbw-fuel-vs-ev-savings' ),
				/* translators: %1$s: number */
				'monthN'      => __( '%1$s months', 'wbw-fuel-vs-ev-savings' ),
				'long'        => __( 'more than 100 years', 'wbw-fuel-vs-ev-savings' ),
				/* translators: %1$s: time, for example 8 years */
				'running'     => __( 'Running cost, %1$s', 'wbw-fuel-vs-ev-savings' ),
				'fuelCar'     => __( 'Fuel car', 'wbw-fuel-vs-ev-savings' ),
				'ev'          => __( 'EV', 'wbw-fuel-vs-ev-savings' ),
				'start'       => __( 'Start', 'wbw-fuel-vs-ev-savings' ),
				/* translators: %1$s: year number */
				'yearNo'      => __( 'Year %1$s', 'wbw-fuel-vs-ev-savings' ),
				'saved'       => __( 'Saving', 'wbw-fuel-vs-ev-savings' ),
				'breakEven'   => __( 'Break-even', 'wbw-fuel-vs-ev-savings' ),
				'axis'        => __( 'Years', 'wbw-fuel-vs-ev-savings' ),
				'inputs'      => __( 'Your numbers', 'wbw-fuel-vs-ev-savings' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwfe-block', WBWFE_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWFE_VERSION, true );
		wp_set_script_translations( 'wbwfe-block', 'wbw-fuel-vs-ev-savings' );
		$text = array(
			'type'    => 'string',
			'default' => '',
		);
		register_block_type(
			'wbw/fuel-vs-ev-savings',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Fuel vs EV Savings Calculator', 'wbw-fuel-vs-ev-savings' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwfe-block',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'title'            => $text,
					'distance'         => $text,
					'economy'          => $text,
					'consumption'      => $text,
					'price_difference' => $text,
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
			)
		);
	}

	public static function render_block( $attributes ) {
		return '<div ' . get_block_wrapper_attributes() . '>' . self::shortcode( array_intersect_key( (array) $attributes, array_flip( array( 'title', 'distance', 'economy', 'consumption', 'price_difference' ) ) ) ) . '</div>';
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
	 * [wbw_fuel_vs_ev_savings distance="15000" distance_unit="km|mi" years="8" economy="15" economy_unit="kml|l100|mpg_us|mpg_uk"
	 *  fuel_price="1.2" price_unit="l|gal_us|gal_uk" fuel_maintenance="600" consumption="18"
	 *  consumption_unit="kwh100km|kmkwh|kwh100mi|mikwh" electricity_price="0.17" ev_maintenance="400" price_difference="5000"
	 *  currency="USD" title="none" switcher="yes|no" chart="yes|no" table="yes|no" print="yes|no"]
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array_fill_keys( array( 'title', 'distance', 'distance_unit', 'years', 'economy', 'economy_unit', 'fuel_price', 'price_unit', 'fuel_maintenance', 'consumption', 'consumption_unit', 'electricity_price', 'ev_maintenance', 'price_difference', 'currency', 'switcher', 'chart', 'table', 'print' ), '' ),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		wp_enqueue_style( 'wbwfe' );
		wp_enqueue_script( 'wbwfe' );

		$all      = self::currencies();
		$currency = self::choice( strtoupper( (string) $a['currency'] ), $all, $o['currency'] );
		$codes    = self::flag( $a['switcher'], $o['switcher'] ) ? array_unique( array_merge( array( $currency ), (array) $o['currencies'] ) ) : array( $currency );
		$offered  = array_intersect_key( $all, array_flip( $codes ) );
		$title    = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title    = 'none' === $title ? '' : $title;

		// Value, the unit it is in, the unit to show. A value from the settings keeps its meaning when the shortcode picks another unit.
		$measure = static function ( $key, $unit_key, $units, $min ) use ( $a, $o ) {
			$unit = self::choice( $a[ $unit_key ], $units, $o[ $unit_key ] );
			$own  = self::number( $a[ $key ], $min, 1e9, null );
			return null === $own ? array( (float) $o[ $key ], $o[ $unit_key ], $unit ) : array( $own, $unit, $unit );
		};

		$config = array(
			'currencies' => array_map(
				static function ( $c ) {
					return array_slice( $c, 1 );
				},
				$offered
			),
			'currency'   => $currency,
			'units'      => array(
				'distance'    => $measure( 'distance', 'distance_unit', self::distance_units(), 0.0001 ),
				'economy'     => $measure( 'economy', 'economy_unit', self::economy_units(), 0.0001 ),
				'fuelPrice'   => $measure( 'fuel_price', 'price_unit', self::price_units(), 0 ),
				'consumption' => $measure( 'consumption', 'consumption_unit', self::consumption_units(), 0.0001 ),
			),
			'plain'      => array(
				'years'    => (int) self::number( $a['years'], 1, self::MAX_YEARS, $o['years'] ),
				'fuelCare' => self::number( $a['fuel_maintenance'], 0, 1e9, $o['fuel_maintenance'] ),
				'evPrice'  => self::number( $a['electricity_price'], 0, 1e9, $o['electricity_price'] ),
				'evCare'   => self::number( $a['ev_maintenance'], 0, 1e9, $o['ev_maintenance'] ),
				'extra'    => self::number( $a['price_difference'], -1e12, 1e12, $o['price_difference'] ),
			),
		);

		++self::$count;
		$id    = 'wbwfe-' . self::$count;
		$style = sprintf( '--wbwfe-a:%1$s;--wbwfe-ai:%2$s;--wbwfe-f:%3$s;--wbwfe-bg:%4$s;--wbwfe-t:%5$s', $o['accent'], self::ink( $o['accent'] ), $o['fuel'], $o['background'], $o['text'] );
		$names = array();
		foreach ( $offered as $code => $c ) {
			$names[ $code ] = $code . ' – ' . $c[0];
		}

		ob_start();
		?>
		<div class="wbwfe" data-wbwfe="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwfe-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Fuel vs EV savings calculator', 'wbw-fuel-vs-ev-savings' ) ); ?>">
				<?php if ( $title || count( $offered ) > 1 ) : ?>
				<header class="wbwfe-head">
					<?php if ( $title ) : ?><h3 class="wbwfe-title"><?php echo esc_html( $title ); ?></h3><?php endif; ?>
					<?php if ( count( $offered ) > 1 ) : ?>
					<div class="wbwfe-currency">
						<label for="<?php echo esc_attr( $id ); ?>-cur"><?php esc_html_e( 'Currency', 'wbw-fuel-vs-ev-savings' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-cur" data-k="currency" title="<?php esc_attr_e( 'Changes the currency symbol only. Amounts are not converted.', 'wbw-fuel-vs-ev-savings' ); ?>"><?php self::choices( $names, $currency ); ?></select>
					</div>
					<?php endif; ?>
				</header>
				<?php endif; ?>
				<?php if ( count( $offered ) < 2 ) : ?><input type="hidden" data-k="currency" value="<?php echo esc_attr( $currency ); ?>"><?php endif; ?>

				<noscript><p class="wbwfe-warn"><?php esc_html_e( 'Please turn on JavaScript to use this calculator.', 'wbw-fuel-vs-ev-savings' ); ?></p></noscript>

				<div class="wbwfe-grid">
					<form class="wbwfe-form" novalidate>
						<div class="wbwfe-two">
							<?php
							self::field( $id, 'distance', __( 'Distance per year', 'wbw-fuel-vs-ev-savings' ), '', self::distance_units() );
							self::field( $id, 'years', __( 'Compare over', 'wbw-fuel-vs-ev-savings' ), __( 'years', 'wbw-fuel-vs-ev-savings' ) );
							?>
						</div>
						<fieldset class="is-fuel">
							<legend><?php esc_html_e( 'Fuel car (petrol or diesel)', 'wbw-fuel-vs-ev-savings' ); ?></legend>
							<div class="wbwfe-two">
								<?php
								self::field( $id, 'economy', __( 'Fuel economy', 'wbw-fuel-vs-ev-savings' ), '', self::economy_units() );
								self::field( $id, 'fuelPrice', __( 'Fuel price', 'wbw-fuel-vs-ev-savings' ), '', self::price_units(), true );
								?>
							</div>
							<?php self::field( $id, 'fuelCare', __( 'Maintenance per year', 'wbw-fuel-vs-ev-savings' ), '', array(), true ); ?>
						</fieldset>
						<fieldset>
							<legend><?php esc_html_e( 'Electric car (EV)', 'wbw-fuel-vs-ev-savings' ); ?></legend>
							<?php self::field( $id, 'consumption', __( 'Energy use', 'wbw-fuel-vs-ev-savings' ), '', self::consumption_units() ); ?>
							<div class="wbwfe-two">
								<?php
								self::field( $id, 'evPrice', __( 'Electricity price per kWh', 'wbw-fuel-vs-ev-savings' ), '', array(), true );
								self::field( $id, 'evCare', __( 'Maintenance per year', 'wbw-fuel-vs-ev-savings' ), '', array(), true );
								?>
							</div>
						</fieldset>
						<?php
						self::field(
							$id,
							'extra',
							__( 'Difference in purchase price', 'wbw-fuel-vs-ev-savings' ),
							'',
							array(
								'more' => __( 'EV costs more', 'wbw-fuel-vs-ev-savings' ),
								'less' => __( 'EV costs less', 'wbw-fuel-vs-ev-savings' ),
							),
							true
						);
						?>
						<div class="wbwfe-actions">
							<button type="submit" class="wbwfe-btn"><?php esc_html_e( 'Calculate', 'wbw-fuel-vs-ev-savings' ); ?></button>
							<button type="button" class="wbwfe-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-fuel-vs-ev-savings' ); ?></button>
						</div>
					</form>

					<div class="wbwfe-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Your result', 'wbw-fuel-vs-ev-savings' ); ?>">
						<div class="wbwfe-main-cost">
							<span data-o="label"></span>
							<strong data-o="total">—</strong>
						</div>
						<p class="wbwfe-warn" data-o="note" hidden></p>
						<p class="wbwfe-session" data-o="verdict" hidden></p>
						<div class="wbwfe-table">
							<table data-o="yearly">
								<thead><tr><td></td><th scope="col"><i class="wbwfe-key is-fuel"></i><?php esc_html_e( 'Fuel car', 'wbw-fuel-vs-ev-savings' ); ?></th><th scope="col"><i class="wbwfe-key"></i><?php esc_html_e( 'EV', 'wbw-fuel-vs-ev-savings' ); ?></th></tr></thead>
								<tbody>
									<?php
									$rows = array(
										'energy' => __( 'Fuel / electricity per year', 'wbw-fuel-vs-ev-savings' ),
										'care'   => __( 'Maintenance per year', 'wbw-fuel-vs-ev-savings' ),
										'run'    => __( 'Running cost per year', 'wbw-fuel-vs-ev-savings' ),
										'all'    => '',
										'buy'    => __( 'Extra purchase price', 'wbw-fuel-vs-ev-savings' ),
										'sum'    => __( 'Total', 'wbw-fuel-vs-ev-savings' ),
									);
									foreach ( $rows as $key => $label ) :
										?>
									<tr data-row="<?php echo esc_attr( $key ); ?>"><th scope="row"><?php echo esc_html( $label ); ?></th><td>—</td><td>—</td></tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
						<p class="wbwfe-sr" role="status" data-o="live"></p>
					</div>
				</div>

				<?php if ( self::flag( $a['chart'], $o['chart'] ) ) : ?>
				<div class="wbwfe-more">
					<div class="wbwfe-more-head">
						<h4><?php esc_html_e( 'Total cost over time', 'wbw-fuel-vs-ev-savings' ); ?></h4>
						<p class="wbwfe-legend"><span><i class="wbwfe-key is-fuel"></i><?php esc_html_e( 'Fuel car', 'wbw-fuel-vs-ev-savings' ); ?></span><span><i class="wbwfe-key"></i><?php esc_html_e( 'EV', 'wbw-fuel-vs-ev-savings' ); ?></span></p>
					</div>
					<div class="wbwfe-plot" data-o="plot" tabindex="0" role="img"></div>
				</div>
				<?php endif; ?>
				<?php if ( self::flag( $a['table'], $o['table'] ) ) : ?>
				<div class="wbwfe-more">
					<h4><?php esc_html_e( 'Savings year by year', 'wbw-fuel-vs-ev-savings' ); ?></h4>
					<p class="wbwfe-sub"><?php esc_html_e( 'Running costs so far plus the difference in purchase price. A minus means the EV has cost more up to then.', 'wbw-fuel-vs-ev-savings' ); ?></p>
					<div class="wbwfe-table">
						<table data-o="years">
							<thead><tr><th scope="col"><?php esc_html_e( 'After', 'wbw-fuel-vs-ev-savings' ); ?></th><th scope="col"><?php esc_html_e( 'Fuel car', 'wbw-fuel-vs-ev-savings' ); ?></th><th scope="col"><?php esc_html_e( 'EV', 'wbw-fuel-vs-ev-savings' ); ?></th><th scope="col"><?php esc_html_e( 'Saving', 'wbw-fuel-vs-ev-savings' ); ?></th></tr></thead>
							<tbody></tbody>
						</table>
					</div>
				</div>
				<?php endif; ?>

				<?php if ( self::flag( $a['print'], $o['print'] ) ) : ?>
				<div class="wbwfe-tools"><button type="button" class="wbwfe-btn is-quiet" data-act="print"><?php esc_html_e( 'Print results', 'wbw-fuel-vs-ev-savings' ); ?></button></div>
				<?php endif; ?>
				<?php if ( $o['disclaimer'] ) : ?><p class="wbwfe-note" data-o="disclaimer"><?php echo esc_html( $o['disclaimer'] ); ?></p><?php endif; ?>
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
		<div class="wbwfe-field">
			<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wbwfe-input">
				<?php if ( $money ) : ?><span class="wbwfe-unit" data-symbol aria-hidden="true"></span><?php endif; ?>
				<input id="<?php echo esc_attr( $fid ); ?>" type="text" inputmode="decimal" autocomplete="off" data-k="<?php echo esc_attr( $key ); ?>" aria-describedby="<?php echo esc_attr( $fid ); ?>-e">
				<?php if ( $unit ) : ?><span class="wbwfe-unit"><?php echo esc_html( $unit ); ?></span><?php endif; ?>
				<?php if ( $units ) : ?><select data-k="<?php echo esc_attr( $key ); ?>Unit" aria-label="<?php /* translators: %s: field name */ echo esc_attr( sprintf( __( 'Unit: %s', 'wbw-fuel-vs-ev-savings' ), $label ) ); ?>"><?php self::choices( $units, '' ); ?></select><?php endif; ?>
			</div>
			<p class="wbwfe-err" id="<?php echo esc_attr( $fid ); ?>-e" data-e="<?php echo esc_attr( $key ); ?>" hidden></p>
		</div>
		<?php
	}
}
