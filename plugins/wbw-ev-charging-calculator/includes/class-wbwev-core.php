<?php
/**
 * EV charging cost calculator: options, units, currencies, shortcode and block.
 *
 * @package WBWEVCharging
 */

defined( 'ABSPATH' ) || exit;

class WBWEV_Core {

	const OPTION    = 'wbwev_settings';
	const SHORTCODE = 'wbw_ev_charging_calculator';

	/** Most charging presets the owner can set. */
	const MAX_CHARGERS = 8;

	const KM_PER_MILE = 1.609344;

	/** @var int Calculators printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'            => __( 'EV Charging Cost Calculator', 'wbw-ev-charging-calculator' ),
			'battery'          => 60,
			'from'             => 20,
			'to'               => 80,
			'consumption'      => 16,
			'consumption_unit' => 'kwh100km',
			// Example prices per kWh. The owner sets local values. Power is in kW, efficiency in percent.
			'chargers'         => array(
				array(
					'name'       => __( 'Home socket', 'wbw-ev-charging-calculator' ),
					'price'      => 0.17,
					'power'      => 2.3,
					'efficiency' => 88,
				),
				array(
					'name'       => __( 'Home wallbox', 'wbw-ev-charging-calculator' ),
					'price'      => 0.17,
					'power'      => 7.4,
					'efficiency' => 90,
				),
				array(
					'name'       => __( 'Public charger (AC)', 'wbw-ev-charging-calculator' ),
					'price'      => 0.35,
					'power'      => 11,
					'efficiency' => 90,
				),
				array(
					'name'       => __( 'Public fast charger (DC)', 'wbw-ev-charging-calculator' ),
					'price'      => 0.5,
					'power'      => 50,
					'efficiency' => 93,
				),
			),
			'charger'          => 2,
			'currency'         => 'USD',
			'switcher'         => 1,
			'currencies'       => array( 'USD', 'EUR', 'GBP', 'BDT', 'INR', 'AED' ),
			'details'          => 1,
			'print'            => 1,
			'disclaimer'       => __( 'These results are estimates. Real cost and time depend on charging losses, temperature and the vehicle. Many cars limit the charging power, and fast charging slows down above about 80%.', 'wbw-ev-charging-calculator' ),
			'accent'           => '#0e7490',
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
		if ( ! is_array( $o['chargers'] ) || ! $o['chargers'] ) {
			$o['chargers'] = self::defaults()['chargers'];
		}
		$o['chargers'] = array_values( $o['chargers'] );
		$o['charger']  = min( count( $o['chargers'] ), max( 1, (int) $o['charger'] ) );
		return $o;
	}

	/* ------------------------------------------------------------ units */

	public static function consumption_units() {
		return array(
			'kwh100km' => 'kWh/100 km',
			'kmkwh'    => 'km/kWh',
			'kwh100mi' => __( 'kWh/100 miles', 'wbw-ev-charging-calculator' ),
			'mikwh'    => __( 'miles/kWh', 'wbw-ev-charging-calculator' ),
		);
	}

	/** Vehicle consumption as kWh per 100 km. */
	public static function kwh_per_100km( $value, $unit ) {
		switch ( $unit ) {
			case 'kmkwh':
				return 100 / $value;
			case 'kwh100mi':
				return $value / self::KM_PER_MILE;
			case 'mikwh':
				return 100 / ( $value * self::KM_PER_MILE );
		}
		return $value;
	}

	/**
	 * Currencies: code => [ name, symbol, position, digit grouping, decimals ].
	 * Amounts are only formatted, never converted.
	 */
	public static function currencies() {
		static $list = null;
		if ( null === $list ) {
			$list = array(
				'USD' => array( __( 'US Dollar', 'wbw-ev-charging-calculator' ), '$', 'before', 'western', 2 ),
				'EUR' => array( __( 'Euro', 'wbw-ev-charging-calculator' ), '€', 'before', 'western', 2 ),
				'GBP' => array( __( 'British Pound', 'wbw-ev-charging-calculator' ), '£', 'before', 'western', 2 ),
				'BDT' => array( __( 'Bangladeshi Taka', 'wbw-ev-charging-calculator' ), '৳', 'before', 'indian', 0 ),
				'INR' => array( __( 'Indian Rupee', 'wbw-ev-charging-calculator' ), '₹', 'before', 'indian', 0 ),
				'PKR' => array( __( 'Pakistani Rupee', 'wbw-ev-charging-calculator' ), 'Rs ', 'before', 'indian', 0 ),
				'NPR' => array( __( 'Nepalese Rupee', 'wbw-ev-charging-calculator' ), 'Rs ', 'before', 'indian', 0 ),
				'LKR' => array( __( 'Sri Lankan Rupee', 'wbw-ev-charging-calculator' ), 'Rs ', 'before', 'western', 0 ),
				'AED' => array( __( 'UAE Dirham', 'wbw-ev-charging-calculator' ), 'AED ', 'before', 'western', 2 ),
				'SAR' => array( __( 'Saudi Riyal', 'wbw-ev-charging-calculator' ), 'SAR ', 'before', 'western', 2 ),
				'QAR' => array( __( 'Qatari Riyal', 'wbw-ev-charging-calculator' ), 'QAR ', 'before', 'western', 2 ),
				'KWD' => array( __( 'Kuwaiti Dinar', 'wbw-ev-charging-calculator' ), 'KWD ', 'before', 'western', 3 ),
				'OMR' => array( __( 'Omani Rial', 'wbw-ev-charging-calculator' ), 'OMR ', 'before', 'western', 3 ),
				'CAD' => array( __( 'Canadian Dollar', 'wbw-ev-charging-calculator' ), 'C$', 'before', 'western', 2 ),
				'AUD' => array( __( 'Australian Dollar', 'wbw-ev-charging-calculator' ), 'A$', 'before', 'western', 2 ),
				'NZD' => array( __( 'New Zealand Dollar', 'wbw-ev-charging-calculator' ), 'NZ$', 'before', 'western', 2 ),
				'SGD' => array( __( 'Singapore Dollar', 'wbw-ev-charging-calculator' ), 'S$', 'before', 'western', 2 ),
				'MYR' => array( __( 'Malaysian Ringgit', 'wbw-ev-charging-calculator' ), 'RM ', 'before', 'western', 2 ),
				'IDR' => array( __( 'Indonesian Rupiah', 'wbw-ev-charging-calculator' ), 'Rp ', 'before', 'western', 0 ),
				'PHP' => array( __( 'Philippine Peso', 'wbw-ev-charging-calculator' ), '₱', 'before', 'western', 2 ),
				'THB' => array( __( 'Thai Baht', 'wbw-ev-charging-calculator' ), '฿', 'before', 'western', 2 ),
				'JPY' => array( __( 'Japanese Yen', 'wbw-ev-charging-calculator' ), '¥', 'before', 'western', 0 ),
				'CNY' => array( __( 'Chinese Yuan', 'wbw-ev-charging-calculator' ), 'CN¥', 'before', 'western', 2 ),
				'KRW' => array( __( 'South Korean Won', 'wbw-ev-charging-calculator' ), '₩', 'before', 'western', 0 ),
				'CHF' => array( __( 'Swiss Franc', 'wbw-ev-charging-calculator' ), 'CHF ', 'before', 'western', 2 ),
				'SEK' => array( __( 'Swedish Krona', 'wbw-ev-charging-calculator' ), ' kr', 'after', 'western', 2 ),
				'TRY' => array( __( 'Turkish Lira', 'wbw-ev-charging-calculator' ), '₺', 'before', 'western', 2 ),
				'ZAR' => array( __( 'South African Rand', 'wbw-ev-charging-calculator' ), 'R ', 'before', 'western', 2 ),
				'NGN' => array( __( 'Nigerian Naira', 'wbw-ev-charging-calculator' ), '₦', 'before', 'western', 2 ),
				'BRL' => array( __( 'Brazilian Real', 'wbw-ev-charging-calculator' ), 'R$ ', 'before', 'western', 2 ),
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
		load_plugin_textdomain( 'wbw-ev-charging-calculator', false, dirname( plugin_basename( WBWEV_FILE ) ) . '/languages' );

		wp_register_style( 'wbwev', WBWEV_URL . 'assets/calculator.css', array(), WBWEV_VERSION );
		wp_register_script( 'wbwev', WBWEV_URL . 'assets/calculator.js', array(), WBWEV_VERSION, true );
		wp_localize_script(
			'wbwev',
			'WBWEV_I18N',
			array(
				'battery'     => __( 'Enter a battery size above zero.', 'wbw-ev-charging-calculator' ),
				'from'        => __( 'Enter a level from 0 to 100.', 'wbw-ev-charging-calculator' ),
				'to'          => __( 'Enter a level above the current one, up to 100.', 'wbw-ev-charging-calculator' ),
				'price'       => __( 'Enter a price, or 0 for free charging.', 'wbw-ev-charging-calculator' ),
				'efficiency'  => __( 'Enter an efficiency above 0, up to 100.', 'wbw-ev-charging-calculator' ),
				'power'       => __( 'Enter a power above zero, or leave it empty.', 'wbw-ev-charging-calculator' ),
				'duration'    => __( 'Enter a time above zero, or leave it empty.', 'wbw-ev-charging-calculator' ),
				'consumption' => __( 'Enter a consumption above zero.', 'wbw-ev-charging-calculator' ),
				'fix'         => __( 'Check the highlighted fields to see your result.', 'wbw-ev-charging-calculator' ),
				'cost'        => __( 'Charging cost', 'wbw-ev-charging-calculator' ),
				/* translators: 1: time, for example 5 h 24 min, 2: power, for example 7.4 kW */
				'about'       => __( 'about %1$s at %2$s', 'wbw-ev-charging-calculator' ),
				'noPower'     => __( 'Add the charging power to see the time.', 'wbw-ev-charging-calculator' ),
				'hour'        => __( 'h', 'wbw-ev-charging-calculator' ),
				'minute'      => __( 'min', 'wbw-ev-charging-calculator' ),
				/* translators: 1: time, 2: battery level in percent, 3: amount of money */
				'short'       => __( 'In %1$s you reach about %2$s for %3$s.', 'wbw-ev-charging-calculator' ),
				/* translators: 1: time, 2: battery level in percent */
				'enough'      => __( '%1$s is enough to reach %2$s.', 'wbw-ev-charging-calculator' ),
				/* translators: 1: power, 2: battery level in percent, 3: time */
				'need'        => __( 'You need at least %1$s to reach %2$s in %3$s.', 'wbw-ev-charging-calculator' ),
				'per100km'    => __( 'Cost per 100 km', 'wbw-ev-charging-calculator' ),
				'per100mi'    => __( 'Cost per 100 miles', 'wbw-ev-charging-calculator' ),
				'miles'       => __( 'miles', 'wbw-ev-charging-calculator' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwev-block', WBWEV_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWEV_VERSION, true );
		wp_set_script_translations( 'wbwev-block', 'wbw-ev-charging-calculator' );
		$text = array(
			'type'    => 'string',
			'default' => '',
		);
		register_block_type(
			'wbw/ev-charging-calculator',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW EV Charging Cost Calculator', 'wbw-ev-charging-calculator' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwev-block',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'title'   => $text,
					'battery' => $text,
					'from'    => $text,
					'to'      => $text,
					'price'   => $text,
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
			)
		);
	}

	public static function render_block( $attributes ) {
		return '<div ' . get_block_wrapper_attributes() . '>' . self::shortcode( array_intersect_key( (array) $attributes, array_flip( array( 'title', 'battery', 'from', 'to', 'price' ) ) ) ) . '</div>';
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
	 * [wbw_ev_charging_calculator battery="60" from="20" to="80" charger="Home wallbox" price="0.17" power="7.4"
	 *  efficiency="90" duration="3" consumption="16" consumption_unit="kwh100km|kmkwh|kwh100mi|mikwh"
	 *  currency="USD" title="none" switcher="yes|no" details="yes|no" print="yes|no"]
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array_fill_keys( array( 'title', 'battery', 'from', 'to', 'charger', 'price', 'power', 'efficiency', 'duration', 'consumption', 'consumption_unit', 'currency', 'switcher', 'details', 'print' ), '' ),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		wp_enqueue_style( 'wbwev' );
		wp_enqueue_script( 'wbwev' );

		$all      = self::currencies();
		$currency = self::choice( strtoupper( (string) $a['currency'] ), $all, $o['currency'] );
		$codes    = self::flag( $a['switcher'], $o['switcher'] ) ? array_unique( array_merge( array( $currency ), (array) $o['currencies'] ) ) : array( $currency );
		$offered  = array_intersect_key( $all, array_flip( $codes ) );
		$unit     = self::choice( $a['consumption_unit'], self::consumption_units(), $o['consumption_unit'] );
		$title    = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title    = 'none' === $title ? '' : $title;

		$chosen = $o['charger'] - 1;
		foreach ( $o['chargers'] as $i => $charger ) {
			if ( '' !== $a['charger'] && 0 === strcasecmp( trim( $a['charger'] ), $charger['name'] ) ) {
				$chosen = $i;
			}
		}
		$charger = $o['chargers'][ $chosen ];
		$from    = self::number( $a['from'], 0, 99, $o['from'] );
		$to      = self::number( $a['to'], 1, 100, $o['to'] );
		$own     = self::number( $a['consumption'], 0.0001, 1e6, 0 );

		$config = array(
			'currencies' => array_map(
				static function ( $c ) {
					return array_slice( $c, 1 );
				},
				$offered
			),
			'chargers'   => $o['chargers'],
			'start'      => array(
				'charger'         => (string) $chosen,
				'battery'         => self::number( $a['battery'], 0.0001, 1e6, $o['battery'] ),
				'from'            => $from,
				'to'              => $to > $from ? $to : 100,
				'price'           => self::number( $a['price'], 0, 1e9, $charger['price'] ),
				'power'           => self::number( $a['power'], 0.0001, 1e6, $charger['power'] ),
				'efficiency'      => self::number( $a['efficiency'], 1, 100, $charger['efficiency'] ),
				'duration'        => self::number( $a['duration'], 0.0001, 1e4, 0 ),
				'consumption'     => $own ? self::kwh_per_100km( $own, $unit ) : self::kwh_per_100km( $o['consumption'], $o['consumption_unit'] ),
				'consumptionUnit' => $unit,
				'currency'        => $currency,
			),
		);

		++self::$count;
		$id    = 'wbwev-' . self::$count;
		$style = sprintf( '--wbwev-a:%1$s;--wbwev-ai:%2$s;--wbwev-bg:%3$s;--wbwev-t:%4$s', $o['accent'], self::ink( $o['accent'] ), $o['background'], $o['text'] );
		$names = array();
		foreach ( $offered as $code => $c ) {
			$names[ $code ] = $code . ' – ' . $c[0];
		}

		ob_start();
		?>
		<div class="wbwev" data-wbwev="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwev-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'EV charging cost calculator', 'wbw-ev-charging-calculator' ) ); ?>">
				<?php if ( $title || count( $offered ) > 1 ) : ?>
				<header class="wbwev-head">
					<?php if ( $title ) : ?><h3 class="wbwev-title"><?php echo esc_html( $title ); ?></h3><?php endif; ?>
					<?php if ( count( $offered ) > 1 ) : ?>
					<div class="wbwev-currency">
						<label for="<?php echo esc_attr( $id ); ?>-cur"><?php esc_html_e( 'Currency', 'wbw-ev-charging-calculator' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-cur" data-k="currency" title="<?php esc_attr_e( 'Changes the currency symbol only. Amounts are not converted.', 'wbw-ev-charging-calculator' ); ?>"><?php self::choices( $names, $currency ); ?></select>
					</div>
					<?php endif; ?>
				</header>
				<?php endif; ?>
				<?php if ( count( $offered ) < 2 ) : ?><input type="hidden" data-k="currency" value="<?php echo esc_attr( $currency ); ?>"><?php endif; ?>

				<noscript><p class="wbwev-warn"><?php esc_html_e( 'Please turn on JavaScript to use this calculator.', 'wbw-ev-charging-calculator' ); ?></p></noscript>

				<div class="wbwev-grid">
					<form class="wbwev-form" novalidate>
						<div class="wbwev-field">
							<label for="<?php echo esc_attr( $id ); ?>-charger"><?php esc_html_e( 'Where do you charge?', 'wbw-ev-charging-calculator' ); ?></label>
							<div class="wbwev-input is-pick"><select id="<?php echo esc_attr( $id ); ?>-charger" data-k="charger"><?php self::choices( wp_list_pluck( $o['chargers'], 'name' ), $chosen ); ?></select></div>
						</div>
						<?php self::field( $id, 'battery', __( 'Battery size', 'wbw-ev-charging-calculator' ), 'kWh' ); ?>
						<div class="wbwev-two is-short">
							<?php
							self::field( $id, 'from', __( 'Battery now', 'wbw-ev-charging-calculator' ), '%' );
							self::field( $id, 'to', __( 'Charge to', 'wbw-ev-charging-calculator' ), '%' );
							?>
						</div>
						<div class="wbwev-two">
							<?php
							self::field( $id, 'price', __( 'Price per kWh', 'wbw-ev-charging-calculator' ), '', array(), true );
							self::field( $id, 'efficiency', __( 'Charging efficiency', 'wbw-ev-charging-calculator' ), '%' );
							self::field( $id, 'power', __( 'Charging power', 'wbw-ev-charging-calculator' ), 'kW', array(), false, true );
							self::field(
								$id,
								'duration',
								__( 'Time you have', 'wbw-ev-charging-calculator' ),
								'',
								array(
									'h'   => __( 'hours', 'wbw-ev-charging-calculator' ),
									'min' => __( 'minutes', 'wbw-ev-charging-calculator' ),
								),
								false,
								true
							);
							?>
						</div>
						<?php self::field( $id, 'consumption', __( 'Car’s energy use', 'wbw-ev-charging-calculator' ), '', self::consumption_units() ); ?>
						<div class="wbwev-actions">
							<button type="submit" class="wbwev-btn"><?php esc_html_e( 'Calculate', 'wbw-ev-charging-calculator' ); ?></button>
							<button type="button" class="wbwev-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-ev-charging-calculator' ); ?></button>
						</div>
					</form>

					<div class="wbwev-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Your result', 'wbw-ev-charging-calculator' ); ?>">
						<div class="wbwev-main-cost">
							<span><?php esc_html_e( 'Charging cost', 'wbw-ev-charging-calculator' ); ?></span>
							<strong data-o="cost">—</strong>
							<span data-o="about"></span>
						</div>
						<div class="wbwev-battery" aria-hidden="true"><div><i data-o="barFrom"></i><i data-o="barTo"></i></div><p data-o="levels"></p></div>
						<p class="wbwev-warn" data-o="note" hidden></p>
						<p class="wbwev-session" data-o="session" hidden></p>
						<dl class="wbwev-tiles">
							<div><dt data-o="per100Label"></dt><dd data-o="per100">—</dd></div>
							<div><dt><?php esc_html_e( 'Range added', 'wbw-ev-charging-calculator' ); ?></dt><dd data-o="range">—</dd></div>
						</dl>
						<?php if ( self::flag( $a['details'], $o['details'] ) ) : ?>
						<dl class="wbwev-sum">
							<?php
							$rows = array(
								'need' => __( 'Energy into the battery', 'wbw-ev-charging-calculator' ),
								'grid' => __( 'Electricity from the grid', 'wbw-ev-charging-calculator' ),
								'lost' => __( 'Lost while charging', 'wbw-ev-charging-calculator' ),
								'time' => __( 'Charging time', 'wbw-ev-charging-calculator' ),
							);
							foreach ( $rows as $key => $label ) :
								?>
							<div><dt><?php echo esc_html( $label ); ?></dt><dd data-o="<?php echo esc_attr( $key ); ?>">—</dd></div>
							<?php endforeach; ?>
						</dl>
						<?php endif; ?>
						<p class="wbwev-sr" role="status" data-o="live"></p>
					</div>
				</div>

				<?php if ( self::flag( $a['print'], $o['print'] ) ) : ?>
				<div class="wbwev-tools"><button type="button" class="wbwev-btn is-quiet" data-act="print"><?php esc_html_e( 'Print results', 'wbw-ev-charging-calculator' ); ?></button></div>
				<?php endif; ?>
				<?php if ( $o['disclaimer'] ) : ?><p class="wbwev-note" data-o="disclaimer"><?php echo esc_html( $o['disclaimer'] ); ?></p><?php endif; ?>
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
	private static function field( $id, $key, $label, $unit, $units = array(), $money = false, $optional = false ) {
		$fid = $id . '-' . $key;
		?>
		<div class="wbwev-field">
			<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $label ); ?><?php if ( $optional ) : ?> <small><?php esc_html_e( '(optional)', 'wbw-ev-charging-calculator' ); ?></small><?php endif; ?></label>
			<div class="wbwev-input">
				<?php if ( $money ) : ?><span class="wbwev-unit" data-symbol aria-hidden="true"></span><?php endif; ?>
				<input id="<?php echo esc_attr( $fid ); ?>" type="text" inputmode="decimal" autocomplete="off" data-k="<?php echo esc_attr( $key ); ?>" aria-describedby="<?php echo esc_attr( $fid ); ?>-e">
				<?php if ( $unit ) : ?><span class="wbwev-unit"><?php echo esc_html( $unit ); ?></span><?php endif; ?>
				<?php if ( $units ) : ?><select data-k="<?php echo esc_attr( $key ); ?>Unit" aria-label="<?php /* translators: %s: field name */ echo esc_attr( sprintf( __( 'Unit: %s', 'wbw-ev-charging-calculator' ), $label ) ); ?>"><?php self::choices( $units, '' ); ?></select><?php endif; ?>
			</div>
			<p class="wbwev-err" id="<?php echo esc_attr( $fid ); ?>-e" data-e="<?php echo esc_attr( $key ); ?>" hidden></p>
		</div>
		<?php
	}
}
