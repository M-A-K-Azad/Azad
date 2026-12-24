<?php
/**
 * Auto loan / EMI calculator: options, currencies, shortcode and block.
 *
 * @package WBWAutoLoan
 */

defined( 'ABSPATH' ) || exit;

class WBWAL_Core {

	const OPTION    = 'wbwal_settings';
	const SHORTCODE = 'wbw_auto_loan_calculator';

	/** Longest loan the owner can allow, in years. */
	const TERM_LIMIT = 15;

	/** @var int Calculators printed on this page (keeps field IDs unique). */
	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/* ------------------------------------------------------------ options */

	public static function defaults() {
		return array(
			'title'       => __( 'Car Loan / EMI Calculator', 'wbw-auto-loan-calculator' ),
			'price'       => 25000,
			'down_type'   => 'percent',
			'down'        => 20,
			'rate'        => 7.5,
			'term'        => 5,
			'term_unit'   => 'years',
			'fees'        => 0,
			'fees_loan'   => 0,
			'max_years'   => 8,
			'max_rate'    => 40,
			'currency'    => 'USD',
			'switcher'    => 1,
			'currencies'  => array( 'USD', 'EUR', 'GBP', 'BDT', 'INR', 'AED' ),
			'show_fees'   => 1,
			'schedule'    => 1,
			'print'       => 1,
			'disclaimer'  => __( 'These results are estimates. The actual loan amount, interest rate, fees and terms depend on your lender.', 'wbw-auto-loan-calculator' ),
			'accent'      => '#1d4ed8',
			'interest'    => '#f59e0b',
			'background'  => '#ffffff',
			'text'        => '#111827',
			'delete_data' => 0,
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

	/**
	 * Currencies: code => [ name, symbol, position, digit grouping, decimals ].
	 * Amounts are only formatted, never converted.
	 */
	public static function currencies() {
		static $list = null;
		if ( null === $list ) {
			$list = array(
				'USD' => array( __( 'US Dollar', 'wbw-auto-loan-calculator' ), '$', 'before', 'western', 2 ),
				'EUR' => array( __( 'Euro', 'wbw-auto-loan-calculator' ), '€', 'before', 'western', 2 ),
				'GBP' => array( __( 'British Pound', 'wbw-auto-loan-calculator' ), '£', 'before', 'western', 2 ),
				'BDT' => array( __( 'Bangladeshi Taka', 'wbw-auto-loan-calculator' ), '৳', 'before', 'indian', 0 ),
				'INR' => array( __( 'Indian Rupee', 'wbw-auto-loan-calculator' ), '₹', 'before', 'indian', 0 ),
				'PKR' => array( __( 'Pakistani Rupee', 'wbw-auto-loan-calculator' ), 'Rs ', 'before', 'indian', 0 ),
				'NPR' => array( __( 'Nepalese Rupee', 'wbw-auto-loan-calculator' ), 'Rs ', 'before', 'indian', 0 ),
				'LKR' => array( __( 'Sri Lankan Rupee', 'wbw-auto-loan-calculator' ), 'Rs ', 'before', 'western', 0 ),
				'AED' => array( __( 'UAE Dirham', 'wbw-auto-loan-calculator' ), 'AED ', 'before', 'western', 2 ),
				'SAR' => array( __( 'Saudi Riyal', 'wbw-auto-loan-calculator' ), 'SAR ', 'before', 'western', 2 ),
				'QAR' => array( __( 'Qatari Riyal', 'wbw-auto-loan-calculator' ), 'QAR ', 'before', 'western', 2 ),
				'KWD' => array( __( 'Kuwaiti Dinar', 'wbw-auto-loan-calculator' ), 'KWD ', 'before', 'western', 3 ),
				'OMR' => array( __( 'Omani Rial', 'wbw-auto-loan-calculator' ), 'OMR ', 'before', 'western', 3 ),
				'CAD' => array( __( 'Canadian Dollar', 'wbw-auto-loan-calculator' ), 'C$', 'before', 'western', 2 ),
				'AUD' => array( __( 'Australian Dollar', 'wbw-auto-loan-calculator' ), 'A$', 'before', 'western', 2 ),
				'NZD' => array( __( 'New Zealand Dollar', 'wbw-auto-loan-calculator' ), 'NZ$', 'before', 'western', 2 ),
				'SGD' => array( __( 'Singapore Dollar', 'wbw-auto-loan-calculator' ), 'S$', 'before', 'western', 2 ),
				'MYR' => array( __( 'Malaysian Ringgit', 'wbw-auto-loan-calculator' ), 'RM ', 'before', 'western', 2 ),
				'IDR' => array( __( 'Indonesian Rupiah', 'wbw-auto-loan-calculator' ), 'Rp ', 'before', 'western', 0 ),
				'PHP' => array( __( 'Philippine Peso', 'wbw-auto-loan-calculator' ), '₱', 'before', 'western', 2 ),
				'THB' => array( __( 'Thai Baht', 'wbw-auto-loan-calculator' ), '฿', 'before', 'western', 2 ),
				'JPY' => array( __( 'Japanese Yen', 'wbw-auto-loan-calculator' ), '¥', 'before', 'western', 0 ),
				'CNY' => array( __( 'Chinese Yuan', 'wbw-auto-loan-calculator' ), 'CN¥', 'before', 'western', 2 ),
				'KRW' => array( __( 'South Korean Won', 'wbw-auto-loan-calculator' ), '₩', 'before', 'western', 0 ),
				'CHF' => array( __( 'Swiss Franc', 'wbw-auto-loan-calculator' ), 'CHF ', 'before', 'western', 2 ),
				'SEK' => array( __( 'Swedish Krona', 'wbw-auto-loan-calculator' ), ' kr', 'after', 'western', 2 ),
				'TRY' => array( __( 'Turkish Lira', 'wbw-auto-loan-calculator' ), '₺', 'before', 'western', 2 ),
				'ZAR' => array( __( 'South African Rand', 'wbw-auto-loan-calculator' ), 'R ', 'before', 'western', 2 ),
				'NGN' => array( __( 'Nigerian Naira', 'wbw-auto-loan-calculator' ), '₦', 'before', 'western', 2 ),
				'BRL' => array( __( 'Brazilian Real', 'wbw-auto-loan-calculator' ), 'R$ ', 'before', 'western', 2 ),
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
		load_plugin_textdomain( 'wbw-auto-loan-calculator', false, dirname( plugin_basename( WBWAL_FILE ) ) . '/languages' );

		wp_register_style( 'wbwal', WBWAL_URL . 'assets/calculator.css', array(), WBWAL_VERSION );
		wp_register_script( 'wbwal', WBWAL_URL . 'assets/calculator.js', array(), WBWAL_VERSION, true );
		wp_localize_script(
			'wbwal',
			'WBWAL_I18N',
			array(
				'price'     => __( 'Enter a vehicle price above zero.', 'wbw-auto-loan-calculator' ),
				'down'      => __( 'Enter a down payment of zero or more.', 'wbw-auto-loan-calculator' ),
				'downHigh'  => __( 'The down payment cannot be more than the vehicle price.', 'wbw-auto-loan-calculator' ),
				/* translators: %s: highest interest rate */
				'rate'      => __( 'Enter an interest rate from 0 to %s%.', 'wbw-auto-loan-calculator' ),
				/* translators: %s: longest loan in months */
				'months'    => __( 'Enter a whole number of months from 1 to %s.', 'wbw-auto-loan-calculator' ),
				/* translators: %s: longest loan in years */
				'years'     => __( 'Enter a loan term of up to %s years.', 'wbw-auto-loan-calculator' ),
				'fees'      => __( 'Enter fees of zero or more.', 'wbw-auto-loan-calculator' ),
				'fix'       => __( 'Check the highlighted fields to see your result.', 'wbw-auto-loan-calculator' ),
				'noLoan'    => __( 'The down payment covers the full price, so there is no loan to repay.', 'wbw-auto-loan-calculator' ),
				/* translators: %s: number of months */
				'forMonths' => __( 'for %s months', 'wbw-auto-loan-calculator' ),
				/* translators: %s: percentage */
				'share'     => __( '%s% of your repayments is interest', 'wbw-auto-loan-calculator' ),
				'show'      => __( 'Show monthly schedule', 'wbw-auto-loan-calculator' ),
				'hide'      => __( 'Hide monthly schedule', 'wbw-auto-loan-calculator' ),
				'schedule'  => __( 'Monthly schedule', 'wbw-auto-loan-calculator' ),
				'emi'       => __( 'Monthly installment (EMI)', 'wbw-auto-loan-calculator' ),
			)
		);

		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );

		wp_register_script( 'wbwal-block', WBWAL_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-i18n' ), WBWAL_VERSION, true );
		wp_set_script_translations( 'wbwal-block', 'wbw-auto-loan-calculator' );
		$text = array(
			'type'    => 'string',
			'default' => '',
		);
		register_block_type(
			'wbw/auto-loan-calculator',
			array(
				'api_version'     => 3,
				'title'           => __( 'WBW Auto Loan Calculator', 'wbw-auto-loan-calculator' ),
				'category'        => 'widgets',
				'editor_script'   => 'wbwal-block',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'title' => $text,
					'price' => $text,
					'rate'  => $text,
				),
				'supports'        => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
			)
		);
	}

	public static function render_block( $attributes ) {
		return '<div ' . get_block_wrapper_attributes() . '>' . self::shortcode( array_intersect_key( (array) $attributes, array_flip( array( 'title', 'price', 'rate' ) ) ) ) . '</div>';
	}

	/** Shortcode number: the given value when it is a number of zero or more, else the setting. */
	private static function number( $value, $fallback ) {
		return is_numeric( $value ) && $value >= 0 ? (float) $value : (float) $fallback;
	}

	private static function flag( $value, $fallback ) {
		if ( '' === $value ) {
			return (bool) $fallback;
		}
		return in_array( strtolower( (string) $value ), array( 'yes', '1', 'true', 'on' ), true );
	}

	/**
	 * [wbw_auto_loan_calculator price="25000" down="20" down_type="percent|amount" rate="7.5" term="5" term_unit="years|months"
	 *  fees="500" currency="USD" title="none" switcher="yes|no" show_fees="yes|no" schedule="yes|no" print="yes|no"]
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array_fill_keys( array( 'title', 'price', 'down', 'down_type', 'rate', 'term', 'term_unit', 'fees', 'currency', 'switcher', 'show_fees', 'schedule', 'print' ), '' ),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		wp_enqueue_style( 'wbwal' );
		wp_enqueue_script( 'wbwal' );

		$all       = self::currencies();
		$currency  = strtoupper( (string) $a['currency'] );
		$currency  = isset( $all[ $currency ] ) ? $currency : $o['currency'];
		$switcher  = self::flag( $a['switcher'], $o['switcher'] );
		$codes     = $switcher ? array_unique( array_merge( array( $currency ), (array) $o['currencies'] ) ) : array( $currency );
		$offered   = array_intersect_key( $all, array_flip( $codes ) );
		$down_type = in_array( $a['down_type'], array( 'percent', 'amount' ), true ) ? $a['down_type'] : $o['down_type'];
		$term_unit = in_array( $a['term_unit'], array( 'years', 'months' ), true ) ? $a['term_unit'] : $o['term_unit'];
		$show_fees = self::flag( $a['show_fees'], $o['show_fees'] );
		$title     = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title     = 'none' === $title ? '' : $title;
		$values    = array(
			'price' => self::number( $a['price'], $o['price'] ),
			'down'  => self::number( $a['down'], $o['down'] ),
			'rate'  => self::number( $a['rate'], $o['rate'] ),
			'term'  => self::number( $a['term'], $o['term'] ),
			'fees'  => self::number( $a['fees'], $o['fees'] ),
		);
		$config    = array(
			'maxRate'    => (float) $o['max_rate'],
			'maxMonths'  => 12 * (int) $o['max_years'],
			'currencies' => array_map(
				static function ( $c ) {
					return array_slice( $c, 1 );
				},
				$offered
			),
		);

		++self::$count;
		$id    = 'wbwal-' . self::$count;
		$style = sprintf( '--wbwal-a:%1$s;--wbwal-ai:%2$s;--wbwal-i:%3$s;--wbwal-bg:%4$s;--wbwal-t:%5$s', $o['accent'], self::ink( $o['accent'] ), $o['interest'], $o['background'], $o['text'] );

		ob_start();
		?>
		<div class="wbwal" data-wbwal="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<section class="wbwal-card" aria-label="<?php echo esc_attr( $title ? $title : __( 'Car loan calculator', 'wbw-auto-loan-calculator' ) ); ?>">
				<?php if ( $title || count( $offered ) > 1 ) : ?>
				<header class="wbwal-head">
					<?php if ( $title ) : ?><h3 class="wbwal-title"><?php echo esc_html( $title ); ?></h3><?php endif; ?>
					<?php if ( count( $offered ) > 1 ) : ?>
					<div class="wbwal-currency">
						<label for="<?php echo esc_attr( $id ); ?>-cur"><?php esc_html_e( 'Currency', 'wbw-auto-loan-calculator' ); ?></label>
						<select id="<?php echo esc_attr( $id ); ?>-cur" data-k="currency" title="<?php esc_attr_e( 'Changes the currency symbol only. Amounts are not converted.', 'wbw-auto-loan-calculator' ); ?>">
							<?php foreach ( $offered as $code => $c ) : ?>
							<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $code, $currency ); ?>><?php echo esc_html( $code . ' – ' . $c[0] ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<?php endif; ?>
				</header>
				<?php endif; ?>
				<?php if ( count( $offered ) < 2 ) : ?><input type="hidden" data-k="currency" value="<?php echo esc_attr( $currency ); ?>"><?php endif; ?>

				<noscript><p class="wbwal-warn"><?php esc_html_e( 'Please turn on JavaScript to use this calculator.', 'wbw-auto-loan-calculator' ); ?></p></noscript>

				<div class="wbwal-grid">
					<form class="wbwal-form" novalidate>
						<?php
						self::field( $id, 'price', __( 'Vehicle price', 'wbw-auto-loan-calculator' ), $values['price'], 'money' );
						self::field(
							$id,
							'down',
							__( 'Down payment', 'wbw-auto-loan-calculator' ),
							$values['down'],
							array(
								'key'     => 'downType',
								'label'   => __( 'Down payment as', 'wbw-auto-loan-calculator' ),
								'value'   => $down_type,
								'options' => array(
									'percent' => '%',
									'amount'  => __( 'Amount', 'wbw-auto-loan-calculator' ),
								),
							)
						);
						self::field( $id, 'rate', __( 'Interest rate per year', 'wbw-auto-loan-calculator' ), $values['rate'], 'percent' );
						self::field(
							$id,
							'term',
							__( 'Loan term', 'wbw-auto-loan-calculator' ),
							$values['term'],
							array(
								'key'     => 'termUnit',
								'label'   => __( 'Loan term in', 'wbw-auto-loan-calculator' ),
								'value'   => $term_unit,
								'options' => array(
									'years'  => __( 'Years', 'wbw-auto-loan-calculator' ),
									'months' => __( 'Months', 'wbw-auto-loan-calculator' ),
								),
							)
						);
						if ( $show_fees ) {
							self::field( $id, 'fees', __( 'Taxes and extra fees (optional)', 'wbw-auto-loan-calculator' ), $values['fees'], 'money' );
							?>
							<label class="wbwal-check"><input type="checkbox" data-k="feesLoan" <?php checked( (bool) $o['fees_loan'] ); ?>> <?php esc_html_e( 'Add the fees to the loan', 'wbw-auto-loan-calculator' ); ?></label>
							<?php
						}
						?>
						<div class="wbwal-actions">
							<button type="submit" class="wbwal-btn"><?php esc_html_e( 'Calculate', 'wbw-auto-loan-calculator' ); ?></button>
							<button type="button" class="wbwal-btn is-quiet" data-act="reset"><?php esc_html_e( 'Reset', 'wbw-auto-loan-calculator' ); ?></button>
						</div>
					</form>

					<div class="wbwal-out" data-o="out" tabindex="-1" role="group" aria-label="<?php esc_attr_e( 'Your result', 'wbw-auto-loan-calculator' ); ?>">
						<div class="wbwal-dial">
							<svg viewBox="0 0 200 108" aria-hidden="true" focusable="false">
								<path class="wbwal-arc-p" d="M14 100a86 86 0 0 1 172 0" pathLength="100"/>
								<path class="wbwal-arc-i" d="M14 100a86 86 0 0 1 172 0" pathLength="100" data-o="arc" stroke-dasharray="0 200"/>
							</svg>
							<div class="wbwal-emi">
								<span><?php esc_html_e( 'Monthly installment (EMI)', 'wbw-auto-loan-calculator' ); ?></span>
								<strong data-o="emi">—</strong>
								<span data-o="months"></span>
							</div>
						</div>
						<p class="wbwal-share" data-o="share"></p>
						<p class="wbwal-warn" data-o="note" hidden></p>
						<dl class="wbwal-sum">
							<div><dt><i class="is-p"></i><?php esc_html_e( 'Loan amount', 'wbw-auto-loan-calculator' ); ?></dt><dd data-o="principal">—</dd></div>
							<div><dt><i class="is-i"></i><?php esc_html_e( 'Total interest', 'wbw-auto-loan-calculator' ); ?></dt><dd data-o="interest">—</dd></div>
							<div><dt><?php esc_html_e( 'Total loan repayment', 'wbw-auto-loan-calculator' ); ?></dt><dd data-o="repay">—</dd></div>
							<div><dt><?php esc_html_e( 'Down payment', 'wbw-auto-loan-calculator' ); ?></dt><dd data-o="downAmt">—</dd></div>
							<?php if ( $show_fees ) : ?><div><dt><?php esc_html_e( 'Taxes and extra fees', 'wbw-auto-loan-calculator' ); ?></dt><dd data-o="feesAmt">—</dd></div><?php endif; ?>
							<div class="is-total"><dt><?php esc_html_e( 'Total cost of the vehicle', 'wbw-auto-loan-calculator' ); ?></dt><dd data-o="cost">—</dd></div>
						</dl>
						<p class="wbwal-sr" role="status" data-o="live"></p>
					</div>
				</div>

				<?php
				$has_schedule = self::flag( $a['schedule'], $o['schedule'] );
				$has_print    = self::flag( $a['print'], $o['print'] );
				if ( $has_schedule || $has_print ) :
					?>
				<div class="wbwal-tools">
					<?php if ( $has_schedule ) : ?><button type="button" class="wbwal-btn is-quiet" data-act="schedule" aria-expanded="false" aria-controls="<?php echo esc_attr( $id ); ?>-sched"><?php esc_html_e( 'Show monthly schedule', 'wbw-auto-loan-calculator' ); ?></button><?php endif; ?>
					<?php if ( $has_print ) : ?><button type="button" class="wbwal-btn is-quiet" data-act="print"><?php esc_html_e( 'Print results', 'wbw-auto-loan-calculator' ); ?></button><?php endif; ?>
				</div>
				<?php endif; ?>
				<?php if ( $has_schedule ) : ?>
				<div class="wbwal-sched" id="<?php echo esc_attr( $id ); ?>-sched" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Monthly schedule', 'wbw-auto-loan-calculator' ); ?>" hidden>
					<table>
						<thead><tr>
							<th scope="col"><?php esc_html_e( 'Month', 'wbw-auto-loan-calculator' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Principal', 'wbw-auto-loan-calculator' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Interest', 'wbw-auto-loan-calculator' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Balance left', 'wbw-auto-loan-calculator' ); ?></th>
						</tr></thead>
						<tbody data-o="rows"></tbody>
					</table>
				</div>
				<?php endif; ?>
				<?php if ( $o['disclaimer'] ) : ?><p class="wbwal-note" data-o="disclaimer"><?php echo esc_html( $o['disclaimer'] ); ?></p><?php endif; ?>
			</section>
		</div>
		<?php
		// One line: wpautop must not add <p> or <br> inside the calculator.
		return trim( preg_replace( '/>\s+</', '><', ob_get_clean() ) );
	}

	/**
	 * One labelled number field.
	 *
	 * @param string       $id    Calculator ID.
	 * @param string       $key   Field key.
	 * @param string       $label Visible label.
	 * @param float        $value Starting value.
	 * @param string|array $unit  'money', 'percent' or a unit switch (key, label, value, options).
	 */
	private static function field( $id, $key, $label, $value, $unit ) {
		$fid = $id . '-' . $key;
		?>
		<div class="wbwal-field">
			<label for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $label ); ?></label>
			<div class="wbwal-input">
				<?php if ( 'money' === $unit ) : ?><span class="wbwal-unit" data-symbol aria-hidden="true"></span><?php endif; ?>
				<input id="<?php echo esc_attr( $fid ); ?>" type="text" inputmode="decimal" autocomplete="off" data-k="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( (string) $value ); ?>" aria-describedby="<?php echo esc_attr( $fid ); ?>-e">
				<?php if ( 'percent' === $unit ) : ?><span class="wbwal-unit" aria-hidden="true">%</span><?php endif; ?>
				<?php if ( is_array( $unit ) ) : ?>
				<select data-k="<?php echo esc_attr( $unit['key'] ); ?>" aria-label="<?php echo esc_attr( $unit['label'] ); ?>">
					<?php foreach ( $unit['options'] as $v => $text ) : ?>
					<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $v, $unit['value'] ); ?>><?php echo esc_html( $text ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php endif; ?>
			</div>
			<p class="wbwal-err" id="<?php echo esc_attr( $fid ); ?>-e" data-e="<?php echo esc_attr( $key ); ?>" hidden></p>
		</div>
		<?php
	}
}
