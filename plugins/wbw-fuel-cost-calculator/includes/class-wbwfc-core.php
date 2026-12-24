<?php
/**
 * Fuel cost calculator: options, units, currencies, shortcode and block.
 *
 * @package WBWFuelCost
 */

defined( 'ABSPATH' ) || exit;

class WBWFC_Core {

	const OPTION    = 'wbwfc_settings';
	const SHORTCODE = 'wbw_fuel_cost_calculator';

	/** Most fuel types the owner can set. */
	const MAX_FUELS = 8;

	const KM_PER_MILE = 1.609344;

	/** Litres in one unit of liquid fuel. */
	const LITRES = array(
		'l'      => 1,
		'gal_us' => 3.785411784,
		'gal_uk' => 4.54609,
	);

	/** @var int Calculators printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'         => __( 'Fuel Cost Calculator', 'wbw-fuel-cost-calculator' ),
			'distance'      => 40,
			'period'        => 'day',
			'distance_unit' => 'km',
			'days'          => 5,
			'economy_unit'  => 'kml',
			'price_unit'    => 'l',
			// Example prices per unit and economy in the units above. The owner sets local values.
			'fuels'         => array(
				array(
					'name'    => __( 'Petrol', 'wbw-fuel-cost-calculator' ),
					'kind'    => 'liquid',
					'price'   => 1.2,
					'economy' => 15,
				),
				array(
					'name'    => __( 'Diesel', 'wbw-fuel-cost-calculator' ),
					'kind'    => 'liquid',
					'price'   => 1.1,
					'economy' => 18,
				),
				array(
					'name'    => __( 'CNG', 'wbw-fuel-cost-calculator' ),
					'kind'    => 'kg',
					'price'   => 1,
					'economy' => 22,
				),
				array(
					'name'    => __( 'LPG (Autogas)', 'wbw-fuel-cost-calculator' ),
					'kind'    => 'liquid',
					'price'   => 0.7,
					'economy' => 12,
				),
			),
			'currency'      => 'USD',
			'switcher'      => 1,
			'currencies'    => array( 'USD', 'EUR', 'GBP', 'BDT', 'INR', 'AED' ),
			'table'         => 1,
			'print'         => 1,
			'disclaimer'    => __( 'These results are estimates. Enter your local fuel price. Real fuel use depends on traffic, driving style, load and the condition of the vehicle.', 'wbw-fuel-cost-calculator' ),
			'accent'        => '#047857',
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
		if ( ! is_array( $o['fuels'] ) || ! $o['fuels'] ) {
			$o['fuels'] = self::defaults()['fuels'];
		}
		return $o;
	}

	/* ------------------------------------------------------------ units */

	public static function periods() {
		return array(
			'day'   => __( 'Per driving day', 'wbw-fuel-cost-calculator' ),
			'week'  => __( 'Per week', 'wbw-fuel-cost-calculator' ),
			'month' => __( 'Per month', 'wbw-fuel-cost-calculator' ),
		);
	}

	private static function rows() {
		return array(
			'day'   => __( 'Driving day', 'wbw-fuel-cost-calculator' ),
			'week'  => __( 'Week', 'wbw-fuel-cost-calculator' ),
			'month' => __( 'Month', 'wbw-fuel-cost-calculator' ),
			'year'  => __( 'Year', 'wbw-fuel-cost-calculator' ),
		);
	}

	public static function price_units() {
		return array(
			'l'      => __( 'litre', 'wbw-fuel-cost-calculator' ),
			'gal_us' => __( 'gallon (US)', 'wbw-fuel-cost-calculator' ),
			'gal_uk' => __( 'gallon (UK)', 'wbw-fuel-cost-calculator' ),
		);
	}

	/** Fuel economy units for liquid fuel. */
	public static function economy_units() {
		return array(
			'kml'    => 'km/L',
			'l100'   => 'L/100 km',
			'mpg_us' => __( 'MPG (US)', 'wbw-fuel-cost-calculator' ),
			'mpg_uk' => __( 'MPG (UK)', 'wbw-fuel-cost-calculator' ),
		);
	}

	/** How a fuel is sold. */
	public static function kinds() {
		return array(
			'liquid' => __( 'Litre / gallon', 'wbw-fuel-cost-calculator' ),
			'kg'     => __( 'Kilogram (kg)', 'wbw-fuel-cost-calculator' ),
			'm3'     => __( 'Cubic metre (m³)', 'wbw-fuel-cost-calculator' ),
		);
	}

	/**
	 * Fuel economy as km per base unit (litre, kg or m³).
	 * Gas has no gallons, so an MPG unit means miles per kg / m³ there.
	 */
	public static function km_per_unit( $value, $unit, $kind ) {
		if ( $value <= 0 ) {
			return 0;
		}
		if ( 'l100' === $unit ) {
			return 100 / $value;
		}
		if ( 'kml' === $unit ) {
			return $value;
		}
		$litres = 'liquid' === $kind ? self::LITRES[ 'mpg_us' === $unit ? 'gal_us' : 'gal_uk' ] : 1;
		return $value * self::KM_PER_MILE / $litres;
	}

	/**
	 * Currencies: code => [ name, symbol, position, digit grouping, decimals ].
	 * Amounts are only formatted, never converted.
	 */
	public static function currencies() {
		static $list = null;
		if ( null === $list ) {
			$list = array(
				'USD' => array( __( 'US Dollar', 'wbw-fuel-cost-calculator' ), '$', 'before', 'western', 2 ),
				'EUR' => array( __( 'Euro', 'wbw-fuel-cost-calculator' ), '€', 'before', 'western', 2 ),
				'GBP' => array( __( 'British Pound', 'wbw-fuel-cost-calculator' ), '£', 'before', 'western', 2 ),
				'BDT' => array( __( 'Bangladeshi Taka', 'wbw-fuel-cost-calculator' ), '৳', 'before', 'indian', 0 ),
				'INR' => array( __( 'Indian Rupee', 'wbw-fuel-cost-calculator' ), '₹', 'before', 'indian', 0 ),
				'PKR' => array( __( 'Pakistani Rupee', 'wbw-fuel-cost-calculator' ), 'Rs ', 'before', 'indian', 0 ),
				'NPR' => array( __( 'Nepalese Rupee', 'wbw-fuel-cost-calculator' ), 'Rs ', 'before', 'indian', 0 ),
				'LKR' => array( __( 'Sri Lankan Rupee', 'wbw-fuel-cost-calculator' ), 'Rs ', 'before', 'western', 0 ),
				'AED' => array( __( 'UAE Dirham', 'wbw-fuel-cost-calculator' ), 'AED ', 'before', 'western', 2 ),
				'SAR' => array( __( 'Saudi Riyal', 'wbw-fuel-cost-calculator' ), 'SAR ', 'before', 'western', 2 ),
				'QAR' => array( __( 'Qatari Riyal', 'wbw-fuel-cost-calculator' ), 'QAR ', 'before', 'western', 2 ),
				'KWD' => array( __( 'Kuwaiti Dinar', 'wbw-fuel-cost-calculator' ), 'KWD ', 'before', 'western', 3 ),
				'OMR' => array( __( 'Omani Rial', 'wbw-fuel-cost-calculator' ), 'OMR ', 'before', 'western', 3 ),
				'CAD' => array( __( 'Canadian Dollar', 'wbw-fuel-cost-calculator' ), 'C$', 'before', 'western', 2 ),
				'AUD' => array( __( 'Australian Dollar', 'wbw-fuel-cost-calculator' ), 'A$', 'before', 'western', 2 ),
				'NZD' => array( __( 'New Zealand Dollar', 'wbw-fuel-cost-calculator' ), 'NZ$', 'before', 'western', 2 ),
				'SGD' => array( __( 'Singapore Dollar', 'wbw-fuel-cost-calculator' ), 'S$', 'before', 'western', 2 ),
				'MYR' => array( __( 'Malaysian Ringgit', 'wbw-fuel-cost-calculator' ), 'RM ', 'before', 'western', 2 ),
				'IDR' => array( __( 'Indonesian Rupiah', 'wbw-fuel-cost-calculator' ), 'Rp ', 'before', 'western', 0 ),
				'PHP' => array( __( 'Philippine Peso', 'wbw-fuel-cost-calculator' ), '₱', 'before', 'western', 2 ),
				'THB' => array( __( 'Thai Baht', 'wbw-fuel-cost-calculator' ), '฿', 'before', 'western', 2 ),
				'JPY' => array( __( 'Japanese Yen', 'wbw-fuel-cost-calculator' ), '¥', 'before', 'western', 0 ),
				'CNY' => array( __( 'Chinese Yuan', 'wbw-fuel-cost-calculator' ), 'CN¥', 'before', 'western', 2 ),
				'KRW' => array( __( 'South Korean Won', 'wbw-fuel-cost-calculator' ), '₩', 'before', 'western', 0 ),
				'CHF' => array( __( 'Swiss Franc', 'wbw-fuel-cost-calculator' ), 'CHF ', 'before', 'western', 2 ),
				'SEK' => array( __( 'Swedish Krona', 'wbw-fuel-cost-calculator' ), ' kr', 'after', 'western', 2 ),
				'TRY' => array( __( 'Turkish Lira', 'wbw-fuel-cost-calculator' ), '₺', 'before', 'western', 2 ),
				'ZAR' => array( __( 'South African Rand', 'wbw-fuel-cost-calculator' ), 'R ', 'before', 'western', 2 ),
				'NGN' => array( __( 'Nigerian Naira', 'wbw-fuel-cost-calculator' ), '₦', 'before', 'western', 2 ),
				'BRL' => array( __( 'Brazilian Real', 'wbw-fuel-cost-calculator' ), 'R$ ', 'before', 'western', 2 ),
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
		load_plugin_textdomain( 'wbw-fuel-cost-calculator', false, dirname( plugin_basename( WBWFC_FILE ) ) . '/languages' );

		wp_register_style( 'wbwfc', WBWFC_URL . 'assets/calculator.css', array(), WBWFC_VERSION );
		wp_register_script( 'wbwfc', WBWFC_URL . 'assets/calculator.js', array(), WBWFC_VERSION, true );
		wp_localize_script(
			'wbwfc',
			'WBWFC_I18N',
			array(
				'distance'  => __( 'Enter a distance above zero.', 'wbw-fuel-cost-calculator' ),
				'economy'   => __( 'Enter a fuel economy above zero.', 'wbw-fuel-cost-calculator' ),
				'price'     => __( 'Enter a fuel price above zero.', 'wbw-fuel-cost-calculator' ),
				'fix'       => __( 'Check the highlighted fields to see your result.', 'wbw-fuel-cost-calculator' ),
				'monthly'   => __( 'Monthly fuel cost', 'wbw-fuel-cost-calculator' ),
				/* translators: %s: amount of money */
				'yearly'    => __( '%s a year', 'wbw-fuel-cost-calculator' ),
				'perKm'     => __( 'Cost per km', 'wbw-fuel-cost-calculator' ),
				'perMile'   => __( 'Cost per mile', 'wbw-fuel-cost-calculator' ),
				'per100km'  => __( 'Cost per 100 km', 'wbw-fuel-cost-calculator' ),
				'per100mi'  => __( 'Cost per 100 miles', 'wbw-fuel-cost-calculator' ),
				/* translators: %s: unit, for example litre */
				'per'       => __( 'per %s', 'wbw-fuel-cost-calculator' ),
				'breakdown' => __( 'Distance, fuel and cost', 'wbw-fuel-cost-calculator' ),
				'rows'      => array_values( self::rows() ),
				'units'     => self::price_units(),
				'mpgUs'     => __( 'MPG (US)', 'wbw-fuel-cost-calculator' ),
				'mpgUk'     => __( 'MPG (UK)', 'wbw-fuel-cost-calculator' ),
				'gal'       => __( 'gal', 'wbw-fuel-cost-calculator' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwfc-block', WBWFC_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWFC_VERSION, true );
		wp_set_script_translations( 'wbwfc-block', 'wbw-fuel-cost-calculator' );
		$text = array(
			'type'    => 'string',
			'default' => '',
		);
		register_block_type(
			'wbw/fuel-cost-calculator',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Fuel Cost Calculator', 'wbw-fuel-cost-calculator' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwfc-block',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'title'    => $text,
					'distance' => $text,
					'economy'  => $text,
					'price'    => $text,
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
			)
		);
	}

	public static function render_block( $attributes ) {
		return '<div ' . get_block_wrapper_attributes() . '>' . self::shortcode( array_intersect_key( (array) $attributes, array_flip( array( 'title', 'distance', 'economy', 'price' ) ) ) ) . '</div>';
	}

	/** Shortcode number: the given value when it is above zero, else the fallback. */
	private static function number( $value, $fallback ) {
		return is_numeric( $value ) && $value > 0 ? (float) $value : (float) $fallback;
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
	 * [wbw_fuel_cost_calculator distance="40" period="day|week|month" distance_unit="km|mi" days="5" fuel="Diesel"
	 *  economy="15" economy_unit="kml|l100|mpg_us|mpg_uk" price="1.2" price_unit="l|gal_us|gal_uk"
	 *  currency="USD" title="none" switcher="yes|no" table="yes|no" print="yes|no"]
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array_fill_keys( array( 'title', 'distance', 'period', 'distance_unit', 'days', 'fuel', 'economy', 'economy_unit', 'price', 'price_unit', 'currency', 'switcher', 'table', 'print' ), '' ),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		wp_enqueue_style( 'wbwfc' );
		wp_enqueue_script( 'wbwfc' );

		$all          = self::currencies();
		$currency     = self::choice( strtoupper( (string) $a['currency'] ), $all, $o['currency'] );
		$codes        = self::flag( $a['switcher'], $o['switcher'] ) ? array_unique( array_merge( array( $currency ), (array) $o['currencies'] ) ) : array( $currency );
		$offered      = array_intersect_key( $all, array_flip( $codes ) );
		$price_unit   = self::choice( $a['price_unit'], self::price_units(), $o['price_unit'] );
		$economy_unit = self::choice( $a['economy_unit'], self::economy_units(), $o['economy_unit'] );
		$title        = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title        = 'none' === $title ? '' : $title;

		// Every fuel in base units: price per litre / kg / m³ and km per litre / kg / m³.
		$fuels  = array();
		$chosen = 0;
		foreach ( array_values( $o['fuels'] ) as $i => $fuel ) {
			$fuels[] = array(
				'name'  => $fuel['name'],
				'kind'  => $fuel['kind'],
				'price' => $fuel['price'] / ( 'liquid' === $fuel['kind'] ? self::LITRES[ $o['price_unit'] ] : 1 ),
				'km'    => self::km_per_unit( $fuel['economy'], $o['economy_unit'], $fuel['kind'] ),
			);
			if ( '' !== $a['fuel'] && 0 === strcasecmp( trim( $a['fuel'] ), $fuel['name'] ) ) {
				$chosen = $i;
			}
		}
		$kind  = $fuels[ $chosen ]['kind'];
		$price = self::number( $a['price'], 0 );
		$econ  = self::number( $a['economy'], 0 );
		$days  = (int) self::number( $a['days'], $o['days'] );

		$config = array(
			'currencies' => array_map(
				static function ( $c ) {
					return array_slice( $c, 1 );
				},
				$offered
			),
			'fuels'      => $fuels,
			'start'      => array(
				'fuel'         => (string) $chosen,
				'distance'     => self::number( $a['distance'], $o['distance'] ),
				'distanceUnit' => self::choice( $a['distance_unit'], array_flip( array( 'km', 'mi' ) ), $o['distance_unit'] ),
				'period'       => self::choice( $a['period'], self::periods(), $o['period'] ),
				'days'         => (string) min( 7, max( 1, $days ) ),
				'economyUnit'  => $economy_unit,
				'priceUnit'    => $price_unit,
				'km'           => $econ ? self::km_per_unit( $econ, $economy_unit, $kind ) : $fuels[ $chosen ]['km'],
				'price'        => $price ? $price / ( 'liquid' === $kind ? self::LITRES[ $price_unit ] : 1 ) : $fuels[ $chosen ]['price'],
				'currency'     => $currency,
			),
		);

		++self::$count;
		$id    = 'wbwfc-' . self::$count;
		$style = sprintf( '--wbwfc-a:%1$s;--wbwfc-ai:%2$s;--wbwfc-bg:%3$s;--wbwfc-t:%4$s', $o['accent'], self::ink( $o['accent'] ), $o['background'], $o['text'] );
		$names = array();
		foreach ( $offered as $code => $c ) {
			$names[ $code ] = $code . ' – ' . $c[0];
		}

		ob_start();
		?>
		<div class="wbwfc" data-wbwfc="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwfc-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Fuel cost calculator', 'wbw-fuel-cost-calculator' ) ); ?>">
				<?php if ( $title || count( $offered ) > 1 ) : ?>
				<header class="wbwfc-head">
					<?php if ( $title ) : ?><h3 class="wbwfc-title"><?php echo esc_html( $title ); ?></h3><?php endif; ?>
					<?php if ( count( $offered ) > 1 ) : ?>
					<div class="wbwfc-currency">
						<label for="<?php echo esc_attr( $id ); ?>-cur"><?php esc_html_e( 'Currency', 'wbw-fuel-cost-calculator' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-cur" data-k="currency" title="<?php esc_attr_e( 'Changes the currency symbol only. Amounts are not converted.', 'wbw-fuel-cost-calculator' ); ?>"><?php self::choices( $names, $currency ); ?></select>
					</div>
					<?php endif; ?>
				</header>
				<?php endif; ?>
				<?php if ( count( $offered ) < 2 ) : ?><input type="hidden" data-k="currency" value="<?php echo esc_attr( $currency ); ?>"><?php endif; ?>

				<noscript><p class="wbwfc-warn"><?php esc_html_e( 'Please turn on JavaScript to use this calculator.', 'wbw-fuel-cost-calculator' ); ?></p></noscript>

				<div class="wbwfc-grid">
					<form class="wbwfc-form" novalidate>
						<?php
						self::pick( $id, 'fuel', __( 'Fuel type', 'wbw-fuel-cost-calculator' ), wp_list_pluck( $fuels, 'name' ), $chosen );
						self::field(
							$id,
							'distance',
							__( 'Driving distance', 'wbw-fuel-cost-calculator' ),
							'distanceUnit',
							__( 'Distance unit', 'wbw-fuel-cost-calculator' ),
							array(
								'km' => __( 'km', 'wbw-fuel-cost-calculator' ),
								'mi' => __( 'miles', 'wbw-fuel-cost-calculator' ),
							)
						);
						?>
						<div class="wbwfc-two">
							<?php
							self::pick( $id, 'period', __( 'This distance is', 'wbw-fuel-cost-calculator' ), self::periods(), $config['start']['period'] );
							self::pick( $id, 'days', __( 'Driving days a week', 'wbw-fuel-cost-calculator' ), array_combine( range( 1, 7 ), range( 1, 7 ) ), $config['start']['days'] );
							?>
						</div>
						<?php
						// The unit lists of these two depend on the fuel, so calculator.js fills them.
						self::field( $id, 'economy', __( 'Fuel economy', 'wbw-fuel-cost-calculator' ), 'economyUnit', __( 'Fuel economy unit', 'wbw-fuel-cost-calculator' ), array() );
						self::field( $id, 'price', __( 'Fuel price', 'wbw-fuel-cost-calculator' ), 'priceUnit', __( 'Fuel price per', 'wbw-fuel-cost-calculator' ), array(), true );
						?>
						<div class="wbwfc-actions">
							<button type="submit" class="wbwfc-btn"><?php esc_html_e( 'Calculate', 'wbw-fuel-cost-calculator' ); ?></button>
							<button type="button" class="wbwfc-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-fuel-cost-calculator' ); ?></button>
						</div>
					</form>

					<div class="wbwfc-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Your result', 'wbw-fuel-cost-calculator' ); ?>">
						<div class="wbwfc-main-cost">
							<span><?php esc_html_e( 'Monthly fuel cost', 'wbw-fuel-cost-calculator' ); ?></span>
							<strong data-o="month">—</strong>
							<span data-o="year"></span>
						</div>
						<p class="wbwfc-warn" data-o="note" hidden></p>
						<dl class="wbwfc-tiles">
							<div><dt data-o="perLabel"></dt><dd data-o="per">—</dd></div>
							<div><dt data-o="per100Label"></dt><dd data-o="per100">—</dd></div>
						</dl>
						<?php if ( self::flag( $a['table'], $o['table'] ) ) : ?>
						<div class="wbwfc-table">
							<table>
								<caption class="wbwfc-sr"><?php esc_html_e( 'Distance, fuel and cost', 'wbw-fuel-cost-calculator' ); ?></caption>
								<thead><tr>
									<td></td>
									<th scope="col"><?php esc_html_e( 'Distance', 'wbw-fuel-cost-calculator' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Fuel', 'wbw-fuel-cost-calculator' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Cost', 'wbw-fuel-cost-calculator' ); ?></th>
								</tr></thead>
								<tbody>
								<?php
								foreach ( self::rows() as $key => $label ) :
									?>
									<tr data-row="<?php echo esc_attr( $key ); ?>"><th scope="row"><?php echo esc_html( $label ); ?></th><td>—</td><td>—</td><td>—</td></tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						</div>
						<?php endif; ?>
						<p class="wbwfc-sr" role="status" data-o="live"></p>
					</div>
				</div>

				<?php if ( self::flag( $a['print'], $o['print'] ) ) : ?>
				<div class="wbwfc-tools"><button type="button" class="wbwfc-btn is-quiet" data-act="print"><?php esc_html_e( 'Print results', 'wbw-fuel-cost-calculator' ); ?></button></div>
				<?php endif; ?>
				<?php if ( $o['disclaimer'] ) : ?><p class="wbwfc-note" data-o="disclaimer"><?php echo esc_html( $o['disclaimer'] ); ?></p><?php endif; ?>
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

	/** One labelled drop-down. */
	private static function pick( $id, $key, $label, $options, $value ) {
		$fid = $id . '-' . $key;
		?>
		<div class="wbwfc-field">
			<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wbwfc-input is-pick"><select id="<?php echo esc_attr( $fid ); ?>" data-k="<?php echo esc_attr( $key ); ?>"><?php self::choices( $options, $value ); ?></select></div>
		</div>
		<?php
	}

	/** One labelled number field with a unit drop-down. calculator.js fills in the starting value. */
	private static function field( $id, $key, $label, $unit_key, $unit_label, $units, $money = false ) {
		$fid = $id . '-' . $key;
		?>
		<div class="wbwfc-field">
			<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wbwfc-input">
				<?php if ( $money ) : ?><span class="wbwfc-unit" data-symbol aria-hidden="true"></span><?php endif; ?>
				<input id="<?php echo esc_attr( $fid ); ?>" type="text" inputmode="decimal" autocomplete="off" data-k="<?php echo esc_attr( $key ); ?>" aria-describedby="<?php echo esc_attr( $fid ); ?>-e">
				<select data-k="<?php echo esc_attr( $unit_key ); ?>" aria-label="<?php echo esc_attr( $unit_label ); ?>"><?php self::choices( $units, '' ); ?></select>
			</div>
			<p class="wbwfc-err" id="<?php echo esc_attr( $fid ); ?>-e" data-e="<?php echo esc_attr( $key ); ?>" hidden></p>
		</div>
		<?php
	}
}
