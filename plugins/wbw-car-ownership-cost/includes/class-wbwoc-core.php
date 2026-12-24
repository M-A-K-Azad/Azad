<?php
/**
 * Car ownership cost calculator: options, costs, currencies, shortcode and block.
 *
 * @package WBWCarOwnershipCost
 */

defined( 'ABSPATH' ) || exit;

class WBWOC_Core {

	const OPTION    = 'wbwoc_settings';
	const SHORTCODE = 'wbw_car_ownership_cost';

	/** Longest time to keep the car, and longest loan, in years. */
	const MAX_YEARS = 30;

	/** @var int Calculators printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'            => __( 'Car Ownership Cost Calculator', 'wbw-car-ownership-cost' ),
			// Example numbers. The owner sets typical local values.
			'years'            => 5,
			// 0: the distance field starts empty.
			'distance'         => 15000,
			'distance_unit'    => 'km',
			'buying'           => 1,
			'price'            => 25000,
			'resale'           => 11000,
			'pay'              => 'loan',
			'down'             => 5000,
			'rate'             => 7,
			'term'             => 5,
			'payment'          => 400,
			// Each running cost: amount, month or year, switched on at the start.
			'insurance'        => 1200,
			'insurance_per'    => 'year',
			'insurance_on'     => 1,
			'fuel'             => 120,
			'fuel_per'         => 'month',
			'fuel_on'          => 1,
			'maintenance'      => 500,
			'maintenance_per'  => 'year',
			'maintenance_on'   => 1,
			'repairs'          => 300,
			'repairs_per'      => 'year',
			'repairs_on'       => 1,
			'registration'     => 250,
			'registration_per' => 'year',
			'registration_on'  => 1,
			'parking'          => 30,
			'parking_per'      => 'month',
			'parking_on'       => 1,
			'currency'         => 'USD',
			'switcher'         => 1,
			'currencies'       => array( 'USD', 'EUR', 'GBP', 'BDT', 'INR', 'AED' ),
			'chart'            => 1,
			'table'            => 1,
			'print'            => 1,
			'disclaimer'       => __( 'This is an estimate from the numbers entered above. Real costs change with prices, driving and the condition of the car, and the resale value is not guaranteed.', 'wbw-car-ownership-cost' ),
			'accent'           => '#be185d',
			'background'       => '#ffffff',
			'text'             => '#111827',
			'delete_data'      => 0,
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
			'mi' => __( 'miles', 'wbw-car-ownership-cost' ),
		);
	}

	/** Ways to pay for the car. */
	public static function pay_modes() {
		return array(
			'cash'    => __( 'Cash, without a loan', 'wbw-car-ownership-cost' ),
			'loan'    => __( 'Loan: I know the rate', 'wbw-car-ownership-cost' ),
			'payment' => __( 'Loan: I know the payment', 'wbw-car-ownership-cost' ),
		);
	}

	public static function periods() {
		return array(
			'month' => __( '/ month', 'wbw-car-ownership-cost' ),
			'year'  => __( '/ year', 'wbw-car-ownership-cost' ),
		);
	}

	/** Running costs that visitors can switch on and off. */
	public static function costs() {
		return array(
			'insurance'    => __( 'Insurance', 'wbw-car-ownership-cost' ),
			'fuel'         => __( 'Fuel or electricity', 'wbw-car-ownership-cost' ),
			'maintenance'  => __( 'Maintenance', 'wbw-car-ownership-cost' ),
			'repairs'      => __( 'Repairs', 'wbw-car-ownership-cost' ),
			'registration' => __( 'Registration and tax', 'wbw-car-ownership-cost' ),
			'parking'      => __( 'Parking and tolls', 'wbw-car-ownership-cost' ),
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
				'USD' => array( __( 'US Dollar', 'wbw-car-ownership-cost' ), '$', 'before', 'western', 2 ),
				'EUR' => array( __( 'Euro', 'wbw-car-ownership-cost' ), '€', 'before', 'western', 2 ),
				'GBP' => array( __( 'British Pound', 'wbw-car-ownership-cost' ), '£', 'before', 'western', 2 ),
				'BDT' => array( __( 'Bangladeshi Taka', 'wbw-car-ownership-cost' ), '৳', 'before', 'indian', 0 ),
				'INR' => array( __( 'Indian Rupee', 'wbw-car-ownership-cost' ), '₹', 'before', 'indian', 0 ),
				'PKR' => array( __( 'Pakistani Rupee', 'wbw-car-ownership-cost' ), 'Rs ', 'before', 'indian', 0 ),
				'NPR' => array( __( 'Nepalese Rupee', 'wbw-car-ownership-cost' ), 'Rs ', 'before', 'indian', 0 ),
				'LKR' => array( __( 'Sri Lankan Rupee', 'wbw-car-ownership-cost' ), 'Rs ', 'before', 'western', 0 ),
				'AED' => array( __( 'UAE Dirham', 'wbw-car-ownership-cost' ), 'AED ', 'before', 'western', 2 ),
				'SAR' => array( __( 'Saudi Riyal', 'wbw-car-ownership-cost' ), 'SAR ', 'before', 'western', 2 ),
				'QAR' => array( __( 'Qatari Riyal', 'wbw-car-ownership-cost' ), 'QAR ', 'before', 'western', 2 ),
				'KWD' => array( __( 'Kuwaiti Dinar', 'wbw-car-ownership-cost' ), 'KWD ', 'before', 'western', 3 ),
				'OMR' => array( __( 'Omani Rial', 'wbw-car-ownership-cost' ), 'OMR ', 'before', 'western', 3 ),
				'CAD' => array( __( 'Canadian Dollar', 'wbw-car-ownership-cost' ), 'C$', 'before', 'western', 2 ),
				'AUD' => array( __( 'Australian Dollar', 'wbw-car-ownership-cost' ), 'A$', 'before', 'western', 2 ),
				'NZD' => array( __( 'New Zealand Dollar', 'wbw-car-ownership-cost' ), 'NZ$', 'before', 'western', 2 ),
				'SGD' => array( __( 'Singapore Dollar', 'wbw-car-ownership-cost' ), 'S$', 'before', 'western', 2 ),
				'MYR' => array( __( 'Malaysian Ringgit', 'wbw-car-ownership-cost' ), 'RM ', 'before', 'western', 2 ),
				'IDR' => array( __( 'Indonesian Rupiah', 'wbw-car-ownership-cost' ), 'Rp ', 'before', 'western', 0 ),
				'PHP' => array( __( 'Philippine Peso', 'wbw-car-ownership-cost' ), '₱', 'before', 'western', 2 ),
				'THB' => array( __( 'Thai Baht', 'wbw-car-ownership-cost' ), '฿', 'before', 'western', 2 ),
				'JPY' => array( __( 'Japanese Yen', 'wbw-car-ownership-cost' ), '¥', 'before', 'western', 0 ),
				'CNY' => array( __( 'Chinese Yuan', 'wbw-car-ownership-cost' ), 'CN¥', 'before', 'western', 2 ),
				'KRW' => array( __( 'South Korean Won', 'wbw-car-ownership-cost' ), '₩', 'before', 'western', 0 ),
				'CHF' => array( __( 'Swiss Franc', 'wbw-car-ownership-cost' ), 'CHF ', 'before', 'western', 2 ),
				'SEK' => array( __( 'Swedish Krona', 'wbw-car-ownership-cost' ), ' kr', 'after', 'western', 2 ),
				'TRY' => array( __( 'Turkish Lira', 'wbw-car-ownership-cost' ), '₺', 'before', 'western', 2 ),
				'ZAR' => array( __( 'South African Rand', 'wbw-car-ownership-cost' ), 'R ', 'before', 'western', 2 ),
				'NGN' => array( __( 'Nigerian Naira', 'wbw-car-ownership-cost' ), '₦', 'before', 'western', 2 ),
				'BRL' => array( __( 'Brazilian Real', 'wbw-car-ownership-cost' ), 'R$ ', 'before', 'western', 2 ),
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
		load_plugin_textdomain( 'wbw-car-ownership-cost', false, dirname( plugin_basename( WBWOC_FILE ) ) . '/languages' );

		wp_register_style( 'wbwoc', WBWOC_URL . 'assets/calculator.css', array(), WBWOC_VERSION );
		wp_register_script( 'wbwoc', WBWOC_URL . 'assets/calculator.js', array(), WBWOC_VERSION, true );
		wp_localize_script(
			'wbwoc',
			'WBWOC_I18N',
			array(
				'price'    => __( 'Enter a price above zero.', 'wbw-car-ownership-cost' ),
				'resale'   => __( 'Enter a value from 0 up to the purchase price.', 'wbw-car-ownership-cost' ),
				'years'    => __( 'Enter whole years, from 1 to 30.', 'wbw-car-ownership-cost' ),
				'distance' => __( 'Enter a distance above zero, or leave it empty.', 'wbw-car-ownership-cost' ),
				'down'     => __( 'Enter an amount from 0 up to the purchase price.', 'wbw-car-ownership-cost' ),
				'rate'     => __( 'Enter a rate from 0 to 100.', 'wbw-car-ownership-cost' ),
				'term'     => __( 'Enter a loan term up to 30 years.', 'wbw-car-ownership-cost' ),
				'payment'  => __( 'Enter a payment above zero.', 'wbw-car-ownership-cost' ),
				/* translators: %1$s: amount */
				'covers'   => __( 'This payment is too low to pay back the loan. It must be at least %1$s a month.', 'wbw-car-ownership-cost' ),
				'cost'     => __( 'Enter 0 or more, or switch this cost off.', 'wbw-car-ownership-cost' ),
				'fix'      => __( 'Check the highlighted fields to see your result.', 'wbw-car-ownership-cost' ),
				'none'     => __( 'Switch on at least one cost to see your result.', 'wbw-car-ownership-cost' ),
				/* translators: %1$s: time, for example 5 years */
				'net'      => __( 'Net cost over %1$s, after resale', 'wbw-car-ownership-cost' ),
				/* translators: %1$s: time, for example 5 years */
				'running'  => __( 'Running costs over %1$s', 'wbw-car-ownership-cost' ),
				/* translators: %1$s: amount */
				'monthly'  => __( 'That is about %1$s a month.', 'wbw-car-ownership-cost' ),
				/* translators: %1$s: amount */
				'left'     => __( 'The loan runs longer than you keep the car. About %1$s of the loan is still to be paid when you sell it; this is included.', 'wbw-car-ownership-cost' ),
				'perKm'    => __( 'Cost per km', 'wbw-car-ownership-cost' ),
				'perMile'  => __( 'Cost per mile', 'wbw-car-ownership-cost' ),
				/* translators: %1$s: number */
				'year1'    => __( '%1$s year', 'wbw-car-ownership-cost' ),
				/* translators: %1$s: number */
				'yearN'    => __( '%1$s years', 'wbw-car-ownership-cost' ),
				'inputs'   => __( 'Your numbers', 'wbw-car-ownership-cost' ),
				'items'    => array(
					'loss'     => __( 'Loss in value', 'wbw-car-ownership-cost' ),
					'interest' => __( 'Loan interest', 'wbw-car-ownership-cost' ),
				) + self::costs(),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwoc-block', WBWOC_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWOC_VERSION, true );
		wp_set_script_translations( 'wbwoc-block', 'wbw-car-ownership-cost' );
		$text = array(
			'type'    => 'string',
			'default' => '',
		);
		register_block_type(
			'wbw/car-ownership-cost',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Total Car Ownership Cost Calculator', 'wbw-car-ownership-cost' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwoc-block',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'title'    => $text,
					'price'    => $text,
					'resale'   => $text,
					'years'    => $text,
					'distance' => $text,
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
			)
		);
	}

	public static function render_block( $attributes ) {
		return '<div ' . get_block_wrapper_attributes() . '>' . self::shortcode( array_intersect_key( (array) $attributes, array_flip( array( 'title', 'price', 'resale', 'years', 'distance' ) ) ) ) . '</div>';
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

	/** Shortcode cost: "1200" (a year), "120/month", "1200/year" or "off". */
	private static function cost( $text, $o, $key ) {
		$own = array( (float) $o[ $key ], $o[ $key . '_per' ], (bool) $o[ $key . '_on' ] );
		$t   = strtolower( preg_replace( '/\s+/', '', (string) $text ) );
		if ( in_array( $t, array( 'off', 'no' ), true ) ) {
			return array( $own[0], $own[1], false );
		}
		if ( preg_match( '#^(\d+(?:\.\d+)?)(?:/(month|year))?$#', $t, $m ) && $m[1] <= 1e12 ) {
			return array( (float) $m[1], isset( $m[2] ) ? $m[2] : 'year', true );
		}
		return $own;
	}

	/**
	 * [wbw_car_ownership_cost price="25000" resale="11000" years="5" pay="cash|loan|payment" down_payment="5000"
	 *  loan_rate="7" loan_payment="400" loan_years="5" insurance="1200" fuel="120/month" maintenance="500" repairs="off"
	 *  registration="250" parking="30/month" buying="yes|no" distance="15000" distance_unit="km|mi" currency="USD"
	 *  title="none" switcher="yes|no" chart="yes|no" table="yes|no" print="yes|no"]
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array_fill_keys( array_merge( array( 'title', 'price', 'resale', 'years', 'buying', 'pay', 'down_payment', 'loan_rate', 'loan_payment', 'loan_years', 'distance', 'distance_unit', 'currency', 'switcher', 'chart', 'table', 'print' ), array_keys( self::costs() ) ), '' ),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		wp_enqueue_style( 'wbwoc' );
		wp_enqueue_script( 'wbwoc' );

		$all      = self::currencies();
		$currency = self::choice( strtoupper( (string) $a['currency'] ), $all, $o['currency'] );
		$codes    = self::flag( $a['switcher'], $o['switcher'] ) ? array_unique( array_merge( array( $currency ), (array) $o['currencies'] ) ) : array( $currency );
		$offered  = array_intersect_key( $all, array_flip( $codes ) );
		$title    = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title    = 'none' === $title ? '' : $title;

		// Another price without its own resale value, down payment or loan payment: they keep their share of the price.
		$price = self::number( $a['price'], 0.01, 1e12, (float) $o['price'] );
		$share = $price / $o['price'];
		$pay   = self::choice( strtolower( (string) $a['pay'] ), self::pay_modes(), '' );
		if ( '' === $pay ) {
			$pay = is_numeric( $a['loan_payment'] ) ? 'payment' : ( is_numeric( $a['loan_rate'] ) ? 'loan' : $o['pay'] );
		}
		$costs = array();
		foreach ( self::costs() as $key => $label ) {
			$costs[ $key ] = self::cost( $a[ $key ], $o, $key );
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
				'price'   => $price,
				'resale'  => self::number( $a['resale'], 0, $price, min( $price, round( $o['resale'] * $share, 2 ) ) ),
				'years'   => (int) self::number( $a['years'], 1, self::MAX_YEARS, $o['years'] ),
				'down'    => self::number( $a['down_payment'], 0, $price, min( $price, round( $o['down'] * $share, 2 ) ) ),
				'rate'    => self::number( $a['loan_rate'], 0, 100, (float) $o['rate'] ),
				'term'    => self::number( $a['loan_years'], 0.1, self::MAX_YEARS, (float) $o['term'] ),
				'payment' => self::number( $a['loan_payment'], 0.01, 1e12, max( 0.01, round( $o['payment'] * $share, 2 ) ) ),
			),
			'costs'      => $costs,
			'buying'     => self::flag( 'off' === $a['buying'] ? 'no' : $a['buying'], $o['buying'] ),
			'choices'    => array(
				'currency' => $currency,
				'pay'      => $pay,
			),
		);

		++self::$count;
		$id    = 'wbwoc-' . self::$count;
		$style = sprintf( '--wbwoc-a:%1$s;--wbwoc-ai:%2$s;--wbwoc-bg:%3$s;--wbwoc-t:%4$s', $o['accent'], self::ink( $o['accent'] ), $o['background'], $o['text'] );
		$names = array();
		foreach ( $offered as $code => $c ) {
			$names[ $code ] = $code . ' – ' . $c[0];
		}

		ob_start();
		?>
		<div class="wbwoc" data-wbwoc="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwoc-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Car ownership cost calculator', 'wbw-car-ownership-cost' ) ); ?>">
				<?php if ( $title || count( $offered ) > 1 ) : ?>
				<header class="wbwoc-head">
					<?php if ( $title ) : ?><h3 class="wbwoc-title"><?php echo esc_html( $title ); ?></h3><?php endif; ?>
					<?php if ( count( $offered ) > 1 ) : ?>
					<div class="wbwoc-currency">
						<label for="<?php echo esc_attr( $id ); ?>-cur"><?php esc_html_e( 'Currency', 'wbw-car-ownership-cost' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-cur" data-k="currency" title="<?php esc_attr_e( 'Changes the currency symbol only. Amounts are not converted.', 'wbw-car-ownership-cost' ); ?>"><?php self::choices( $names, $currency ); ?></select>
					</div>
					<?php endif; ?>
				</header>
				<?php endif; ?>
				<?php if ( count( $offered ) < 2 ) : ?><input type="hidden" data-k="currency" value="<?php echo esc_attr( $currency ); ?>"><?php endif; ?>

				<noscript><p class="wbwoc-warn"><?php esc_html_e( 'Please turn on JavaScript to use this calculator.', 'wbw-car-ownership-cost' ); ?></p></noscript>

				<div class="wbwoc-grid">
					<form class="wbwoc-form" novalidate>
						<div class="wbwoc-two">
							<?php
							self::field( $id, 'years', __( 'Years you keep the car', 'wbw-car-ownership-cost' ), __( 'years', 'wbw-car-ownership-cost' ) );
							self::field( $id, 'distance', __( 'Distance per year', 'wbw-car-ownership-cost' ), '', self::distance_units() );
							?>
						</div>
						<fieldset>
							<legend><?php esc_html_e( 'Buying the car', 'wbw-car-ownership-cost' ); ?></legend>
							<label class="wbwoc-check"><input type="checkbox" data-k="buying"><span><?php esc_html_e( 'Include the price, loan and resale', 'wbw-car-ownership-cost' ); ?></span></label>
							<div data-o="buy">
								<div class="wbwoc-two">
									<?php
									self::field( $id, 'price', __( 'Purchase price', 'wbw-car-ownership-cost' ), '', array(), true );
									self::field( $id, 'resale', __( 'Resale value at the end', 'wbw-car-ownership-cost' ), '', array(), true );
									?>
								</div>
								<?php self::pick( $id, 'pay', __( 'How do you pay?', 'wbw-car-ownership-cost' ), self::pay_modes() ); ?>
								<div class="wbwoc-two" data-o="loan">
									<?php
									self::field( $id, 'down', __( 'Down payment', 'wbw-car-ownership-cost' ), '', array(), true );
									self::field( $id, 'term', __( 'Loan term', 'wbw-car-ownership-cost' ), __( 'years', 'wbw-car-ownership-cost' ) );
									self::field( $id, 'rate', __( 'Interest rate per year', 'wbw-car-ownership-cost' ), '%' );
									self::field( $id, 'payment', __( 'Loan payment per month', 'wbw-car-ownership-cost' ), '', array(), true );
									?>
								</div>
							</div>
						</fieldset>
						<fieldset>
							<legend><?php esc_html_e( 'Running costs', 'wbw-car-ownership-cost' ); ?></legend>
							<p class="wbwoc-sub"><?php esc_html_e( 'Untick a cost to leave it out.', 'wbw-car-ownership-cost' ); ?></p>
							<div class="wbwoc-two">
								<?php
								foreach ( self::costs() as $key => $label ) {
									self::cost_field( $id, $key, $label );
								}
								?>
							</div>
						</fieldset>
						<div class="wbwoc-actions">
							<button type="submit" class="wbwoc-btn"><?php esc_html_e( 'Calculate', 'wbw-car-ownership-cost' ); ?></button>
							<button type="button" class="wbwoc-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-car-ownership-cost' ); ?></button>
						</div>
					</form>

					<div class="wbwoc-side">
					<div class="wbwoc-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Your result', 'wbw-car-ownership-cost' ); ?>">
						<div class="wbwoc-main-cost">
							<span data-o="label"></span>
							<strong data-o="total">—</strong>
						</div>
						<p class="wbwoc-warn" data-o="note" hidden></p>
						<p class="wbwoc-session" data-o="verdict" hidden></p>
						<div class="wbwoc-table">
							<table data-o="summary">
								<tbody>
									<?php
									$rows = array(
										'gross'   => __( 'Total cost before resale', 'wbw-car-ownership-cost' ),
										'resale'  => __( 'Resale value', 'wbw-car-ownership-cost' ),
										'net'     => __( 'Net cost after resale', 'wbw-car-ownership-cost' ),
										'yearly'  => __( 'Cost per year', 'wbw-car-ownership-cost' ),
										'monthly' => __( 'Cost per month', 'wbw-car-ownership-cost' ),
										'each'    => __( 'Cost per km', 'wbw-car-ownership-cost' ),
										'payment' => __( 'Loan payment per month', 'wbw-car-ownership-cost' ),
									);
									foreach ( $rows as $key => $label ) :
										?>
									<tr data-row="<?php echo esc_attr( $key ); ?>"><th scope="row"><?php echo esc_html( $label ); ?></th><td>—</td></tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
						<p class="wbwoc-sub" data-o="average"><?php esc_html_e( 'The cost per year, month and distance is after resale.', 'wbw-car-ownership-cost' ); ?></p>
						<p class="wbwoc-sr" role="status" data-o="live"></p>
					</div>
					<?php if ( self::flag( $a['chart'], $o['chart'] ) ) : ?>
					<div class="wbwoc-chart">
						<h4><?php esc_html_e( 'Where the money goes', 'wbw-car-ownership-cost' ); ?></h4>
						<ul class="wbwoc-bars" data-o="bars" role="list"></ul>
					</div>
					<?php endif; ?>
					</div>
				</div>

				<?php if ( self::flag( $a['table'], $o['table'] ) ) : ?>
				<div class="wbwoc-more">
					<h4><?php esc_html_e( 'Cost breakdown', 'wbw-car-ownership-cost' ); ?></h4>
					<div class="wbwoc-table">
						<table data-o="items">
							<thead><tr><th scope="col"><?php esc_html_e( 'Cost', 'wbw-car-ownership-cost' ); ?></th><th scope="col"><?php esc_html_e( 'Per month', 'wbw-car-ownership-cost' ); ?></th><th scope="col" class="is-wide"><?php esc_html_e( 'Per year', 'wbw-car-ownership-cost' ); ?></th><th scope="col"><?php esc_html_e( 'Total', 'wbw-car-ownership-cost' ); ?></th><th scope="col"><?php esc_html_e( 'Share', 'wbw-car-ownership-cost' ); ?></th></tr></thead>
							<tbody></tbody>
							<tfoot><tr><th scope="row"><?php esc_html_e( 'Net cost', 'wbw-car-ownership-cost' ); ?></th><td></td><td class="is-wide"></td><td></td><td></td></tr></tfoot>
						</table>
					</div>
				</div>
				<?php endif; ?>

				<?php if ( self::flag( $a['print'], $o['print'] ) ) : ?>
				<div class="wbwoc-tools"><button type="button" class="wbwoc-btn is-quiet" data-act="print"><?php esc_html_e( 'Print results', 'wbw-car-ownership-cost' ); ?></button></div>
				<?php endif; ?>
				<?php if ( $o['disclaimer'] ) : ?><p class="wbwoc-note" data-o="disclaimer"><?php echo esc_html( $o['disclaimer'] ); ?></p><?php endif; ?>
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
		<div class="wbwoc-field">
			<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wbwoc-input">
				<?php if ( $money ) : ?><span class="wbwoc-unit" data-symbol aria-hidden="true"></span><?php endif; ?>
				<input id="<?php echo esc_attr( $fid ); ?>" type="text" inputmode="decimal" autocomplete="off" data-k="<?php echo esc_attr( $key ); ?>" aria-describedby="<?php echo esc_attr( $fid ); ?>-e">
				<?php if ( $unit ) : ?><span class="wbwoc-unit"><?php echo esc_html( $unit ); ?></span><?php endif; ?>
				<?php if ( $units ) : ?><select data-k="<?php echo esc_attr( $key ); ?>Unit" aria-label="<?php /* translators: %s: field name */ echo esc_attr( sprintf( __( 'Unit: %s', 'wbw-car-ownership-cost' ), $label ) ); ?>"><?php self::choices( $units, '' ); ?></select><?php endif; ?>
			</div>
			<p class="wbwoc-err" id="<?php echo esc_attr( $fid ); ?>-e" data-e="<?php echo esc_attr( $key ); ?>" hidden></p>
		</div>
		<?php
	}

	/** One labelled drop-down. */
	private static function pick( $id, $key, $label, $options ) {
		?>
		<div class="wbwoc-field">
			<label for="<?php echo esc_attr( $id . '-' . $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wbwoc-input is-pick"><select id="<?php echo esc_attr( $id . '-' . $key ); ?>" data-k="<?php echo esc_attr( $key ); ?>"><?php self::choices( $options, '' ); ?></select></div>
		</div>
		<?php
	}

	/** One running cost: a tick box as its label, an amount and "/ month" or "/ year". */
	private static function cost_field( $id, $key, $label ) {
		$fid = $id . '-' . $key;
		?>
		<div class="wbwoc-field" data-cost="<?php echo esc_attr( $key ); ?>">
			<label class="wbwoc-check"><input type="checkbox" data-k="<?php echo esc_attr( $key ); ?>On"><span id="<?php echo esc_attr( $fid ); ?>-l"><?php echo esc_html( $label ); ?></span></label>
			<div class="wbwoc-input">
				<span class="wbwoc-unit" data-symbol aria-hidden="true"></span>
				<input id="<?php echo esc_attr( $fid ); ?>" type="text" inputmode="decimal" autocomplete="off" data-k="<?php echo esc_attr( $key ); ?>" aria-labelledby="<?php echo esc_attr( $fid ); ?>-l" aria-describedby="<?php echo esc_attr( $fid ); ?>-e">
				<select data-k="<?php echo esc_attr( $key ); ?>Per" aria-label="<?php /* translators: %s: cost name */ echo esc_attr( sprintf( __( 'Per month or per year: %s', 'wbw-car-ownership-cost' ), $label ) ); ?>"><?php self::choices( self::periods(), '' ); ?></select>
			</div>
			<p class="wbwoc-err" id="<?php echo esc_attr( $fid ); ?>-e" data-e="<?php echo esc_attr( $key ); ?>" hidden></p>
		</div>
		<?php
	}
}
