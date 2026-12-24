<?php
/**
 * Investment calculator: shortcode, block, property box and the calculator on property pages.
 *
 * @package WBWInvestmentCalculator
 */

defined( 'ABSPATH' ) || exit;

class WBWIC_Core {

	const OPTION = 'wbwic_settings';

	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_filter( 'wbw_pd_html', array( __CLASS__, 'details' ), 14, 2 );
		add_filter( 'the_content', array( __CLASS__, 'basic_single' ), 34 );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post_wbw_property', array( __CLASS__, 'save_box' ), 10, 2 );
	}

	/* ------------------------------------------------------------ settings */

	public static function defaults() {
		return array(
			'title'      => __( 'Investment Calculator', 'wbw-investment-calculator' ),
			'price'      => 8000000,
			'down'       => 30,
			'closing'    => 3,
			'loan'       => 0,
			'rate'       => 9,
			'years'      => 20,
			'rent_pct'   => 0.45,
			'vacancy'    => 5,
			'opex_pct'   => 0.6,
			'maint'      => 5,
			'mgmt'       => 8,
			'appr'       => 4,
			'rentg'      => 3,
			'hold'       => 10,
			'currency'   => '',
			'cur_pos'    => '',
			'grouping'   => 'auto',
			'advanced'   => 1,
			'table'      => 1,
			'print'      => 1,
			'on_details' => 1,
			'cta_text'   => '',
			'cta_url'    => '',
			'disclaimer' => __( 'Results are estimates for planning only, not financial advice. Real rent, costs, rates, taxes and property values can be different. Talk to a qualified advisor before you invest.', 'wbw-investment-calculator' ),
			'accent'     => '',
			'second_c'   => '#f59e0b',
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	/** Currency, position and digit grouping – from WBW Property Manager unless set here. */
	public static function money() {
		$o   = self::options();
		$pm  = function_exists( 'wbw_pm_options' ) ? wbw_pm_options() : array();
		$cur = '' !== $o['currency'] ? $o['currency'] : ( $pm['currency'] ?? '$' );
		$pos = '' !== $o['cur_pos'] ? $o['cur_pos'] : ( $pm['currency_pos'] ?? 'before' );
		$grp = $o['grouping'];
		if ( 'auto' === $grp ) {
			$grp = in_array( $cur, array( '৳', '₹', 'Tk', 'BDT', 'Rs', 'INR', '₨' ), true ) ? 'indian' : 'western';
		}
		return array(
			'cur' => $cur,
			'pos' => 'after' === $pos ? 'after' : 'before',
			'grp' => $grp,
			'sep' => isset( $pm['thousand_sep'] ) && '' !== $pm['thousand_sep'] ? $pm['thousand_sep'] : ',',
		);
	}

	public static function accent() {
		$o = self::options();
		if ( $o['accent'] ) {
			return $o['accent'];
		}
		return function_exists( 'wbw_pm_options' ) ? (string) wbw_pm_options()['accent'] : '#0e7c66';
	}

	/* ------------------------------------------------------------ assets */

	public static function register_assets() {
		$o = self::options();
		wp_register_style( 'wbwic', WBWIC_URL . 'assets/calculator.css', array(), WBWIC_VERSION );
		wp_add_inline_style( 'wbwic', ':root{--wbwic-accent:' . esc_attr( self::accent() ) . ';--wbwic-2:' . esc_attr( $o['second_c'] ) . '}' );
		wp_register_script( 'wbwic', WBWIC_URL . 'assets/calculator.js', array(), WBWIC_VERSION, true );
		wp_localize_script(
			'wbwic',
			'WBWIC',
			array(
				'money' => self::money(),
				'i18n'  => array(
					'year'      => __( 'Year', 'wbw-investment-calculator' ),
					'yrs'       => __( 'years', 'wbw-investment-calculator' ),
					'never'     => __( 'Not within 30 years', 'wbw-investment-calculator' ),
					'show'      => __( 'Show year-by-year table', 'wbw-investment-calculator' ),
					'hide'      => __( 'Hide year-by-year table', 'wbw-investment-calculator' ),
					'lakh'      => __( 'Lakh', 'wbw-investment-calculator' ),
					'crore'     => __( 'Crore', 'wbw-investment-calculator' ),
					'million'   => __( 'Million', 'wbw-investment-calculator' ),
					'value'     => __( 'Property value', 'wbw-investment-calculator' ),
					'equity'    => __( 'Your equity', 'wbw-investment-calculator' ),
					'cash'      => __( 'Total cash flow', 'wbw-investment-calculator' ),
					'positive'  => __( 'Positive cash flow', 'wbw-investment-calculator' ),
					'negative'  => __( 'Negative cash flow – you add money each month', 'wbw-investment-calculator' ),
					'noRent'    => __( 'Add the expected monthly rent to see the results.', 'wbw-investment-calculator' ),
					'vacancy'   => __( 'Empty months', 'wbw-investment-calculator' ),
					'opex'      => __( 'Running costs', 'wbw-investment-calculator' ),
					'maint'     => __( 'Maintenance', 'wbw-investment-calculator' ),
					'mgmt'      => __( 'Management', 'wbw-investment-calculator' ),
					'loanPay'   => __( 'Loan payments', 'wbw-investment-calculator' ),
					'cashflow'  => __( 'Cash flow to you', 'wbw-investment-calculator' ),
					'chartAria' => __( 'Property value, equity and total cash flow by year', 'wbw-investment-calculator' ),
					'reportFor' => __( 'Investment report', 'wbw-investment-calculator' ),
				),
			)
		);
	}

	public static function enqueue() {
		if ( ! wp_script_is( 'wbwic', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_style( 'wbwic' );
		wp_enqueue_script( 'wbwic' );
	}

	/* ------------------------------------------------------------ shortcode */

	public static function register() {
		add_shortcode( 'wbw_property_investment_calculator', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'wbw_investment_calculator', array( __CLASS__, 'shortcode' ) );
		wp_register_script( 'wbwic-block', WBWIC_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWIC_VERSION, true );
		$attrs = array();
		foreach ( array( 'title', 'price', 'down', 'rent', 'rate', 'property' ) as $k ) {
			$attrs[ $k ] = array( 'type' => 'string', 'default' => '' );
		}
		$attrs['compact'] = array( 'type' => 'boolean', 'default' => false );
		register_block_type(
			'wbw/investment-calculator',
			array(
				'api_version'     => 2,
				'editor_script'   => 'wbwic-block',
				'attributes'      => $attrs,
				'render_callback' => static function ( $a ) {
					$a['compact'] = ! empty( $a['compact'] ) ? 'yes' : '';
					return self::shortcode( array_filter( $a, 'strlen' ) );
				},
			)
		);
	}

	private static function f( $v ) {
		return is_numeric( $v ) ? 0 + $v : null;
	}

	/** Monthly rent and yearly running costs saved on a property (or guessed from the price). */
	public static function property_numbers( $id ) {
		$o     = self::options();
		$price = (float) get_post_meta( $id, '_wbw_price', true );
		$rent  = (float) get_post_meta( $id, '_wbwic_rent', true );
		$opex  = get_post_meta( $id, '_wbwic_opex', true );
		return array(
			'price' => $price,
			'rent'  => $rent > 0 ? $rent : round( $price * (float) $o['rent_pct'] / 100 ),
			'opex'  => '' !== $opex ? (float) $opex : round( $price * (float) $o['opex_pct'] / 100 ),
			'own'   => $rent > 0,
		);
	}

	/**
	 * [wbw_property_investment_calculator price="" down="30" rent="" rate="9" years="20" loan="yes|no" property="ID" title="" compact="yes" table="yes|no" print="yes|no"]
	 * down: percent of the price. rent: per month.
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array(
				'price'    => '',
				'down'     => '',
				'rent'     => '',
				'rate'     => '',
				'years'    => '',
				'loan'     => '',
				'property' => 0,
				'title'    => '',
				'compact'  => '',
				'table'    => '',
				'print'    => '',
			),
			is_array( $atts ) ? $atts : array(),
			'wbw_property_investment_calculator'
		);
		self::enqueue();
		self::$count++;
		$prop  = absint( $a['property'] );
		$pn    = $prop ? self::property_numbers( $prop ) : null;
		$price = self::f( $a['price'] );
		if ( null === $price && $pn && $pn['price'] > 0 ) {
			$price = $pn['price'];
		}
		$price = null !== $price && $price > 0 ? $price : (float) $o['price'];
		$rent  = self::f( $a['rent'] );
		if ( null === $rent ) {
			$rent = $pn ? $pn['rent'] : round( $price * (float) $o['rent_pct'] / 100 );
		}
		$opex  = $pn ? $pn['opex'] : round( $price * (float) $o['opex_pct'] / 100 );
		$down  = null !== self::f( $a['down'] ) ? self::f( $a['down'] ) : (float) $o['down'];
		$rate  = null !== self::f( $a['rate'] ) ? self::f( $a['rate'] ) : (float) $o['rate'];
		$years = null !== self::f( $a['years'] ) ? (int) $a['years'] : (int) $o['years'];
		$loan  = '' !== $a['loan'] ? 'no' !== $a['loan'] : (bool) $o['loan'];
		$table = '' !== $a['table'] ? 'yes' === $a['table'] : (bool) $o['table'];
		$print = '' !== $a['print'] ? 'yes' === $a['print'] : (bool) $o['print'];
		$title = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title = 'none' === $title ? '' : $title;
		$m     = self::money();
		$u     = 'wbwic-' . self::$count;
		$after = 'after' === $m['pos'] ? ' is-after' : '';
		$cur   = '<span class="wbwic-u" aria-hidden="true">' . esc_html( $m['cur'] ) . '</span>';
		$cls   = 'wbwic' . ( 'yes' === $a['compact'] ? ' wbwic-compact' : '' );
		$name  = $prop ? get_the_title( $prop ) : '';

		$money_in = static function ( $k, $label, $val, $help = '' ) use ( $u, $after, $cur ) {
			echo '<div class="wbwic-field"><label for="' . esc_attr( $u . '-' . $k ) . '">' . esc_html( $label ) . '</label><div class="wbwic-in' . esc_attr( $after ) . '">' . $cur . '<input id="' . esc_attr( $u . '-' . $k ) . '" type="text" inputmode="decimal" data-k="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $val ) . '" autocomplete="off"></div>' . ( $help ? '<small>' . esc_html( $help ) . '</small>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		};
		$pct_in = static function ( $k, $label, $val, $max, $step = 0.5, $help = '', $unit = '%' ) use ( $u ) {
			echo '<div class="wbwic-field"><label for="' . esc_attr( $u . '-' . $k ) . '">' . esc_html( $label ) . '</label><div class="wbwic-row"><div class="wbwic-in wbwic-sm is-suffix"><input id="' . esc_attr( $u . '-' . $k ) . '" type="number" min="0" max="' . esc_attr( (string) $max ) . '" step="' . esc_attr( (string) $step ) . '" data-k="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $val ) . '"><span class="wbwic-u" aria-hidden="true">' . esc_html( $unit ) . '</span></div><input type="range" min="0" max="' . esc_attr( (string) $max ) . '" step="' . esc_attr( (string) $step ) . '" data-k="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $val ) . '" aria-label="' . esc_attr( $label ) . '"></div>' . ( $help ? '<small>' . esc_html( $help ) . '</small>' : '' ) . '</div>';
		};

		ob_start();
		?>
		<section class="<?php echo esc_attr( $cls ); ?>" data-wbwic data-name="<?php echo esc_attr( $name ); ?>" aria-labelledby="<?php echo esc_attr( $u ); ?>-t">
			<?php if ( $title ) : ?><h3 class="wbwic-title" id="<?php echo esc_attr( $u ); ?>-t"><?php echo esc_html( $title ); ?></h3><?php else : ?><h3 class="screen-reader-text" id="<?php echo esc_attr( $u ); ?>-t"><?php esc_html_e( 'Investment calculator', 'wbw-investment-calculator' ); ?></h3><?php endif; ?>
			<p class="wbwic-printhead" aria-hidden="true"></p>
			<div class="wbwic-grid">
				<form class="wbwic-form" onsubmit="return false" novalidate>
					<fieldset><legend><?php esc_html_e( 'Purchase', 'wbw-investment-calculator' ); ?></legend>
						<?php $money_in( 'price', __( 'Purchase price', 'wbw-investment-calculator' ), $price ); ?>
						<label class="wbwic-check"><input type="checkbox" data-k="loan" <?php checked( $loan ); ?>> <?php esc_html_e( 'I take a loan (mortgage)', 'wbw-investment-calculator' ); ?></label>
						<div data-loan>
							<?php $pct_in( 'down', __( 'Down payment', 'wbw-investment-calculator' ), $down, 100, 1 ); ?>
							<div class="wbwic-two">
								<?php $pct_in( 'rate', __( 'Loan interest (per year)', 'wbw-investment-calculator' ), $rate, 25, 0.05 ); ?>
								<?php $pct_in( 'years', __( 'Loan term', 'wbw-investment-calculator' ), $years, 35, 1, '', __( 'yrs', 'wbw-investment-calculator' ) ); ?>
							</div>
						</div>
						<?php $pct_in( 'closing', __( 'Buying costs (registration, fees)', 'wbw-investment-calculator' ), $o['closing'], 15, 0.5, __( 'Percent of the price, paid once.', 'wbw-investment-calculator' ) ); ?>
					</fieldset>
					<fieldset><legend><?php esc_html_e( 'Income', 'wbw-investment-calculator' ); ?></legend>
						<?php $money_in( 'rent', __( 'Monthly rent', 'wbw-investment-calculator' ), $rent ); ?>
						<?php $pct_in( 'vacancy', __( 'Vacancy (empty time)', 'wbw-investment-calculator' ), $o['vacancy'], 50, 1, __( '5% is about 18 days a year without a tenant.', 'wbw-investment-calculator' ) ); ?>
					</fieldset>
					<fieldset><legend><?php esc_html_e( 'Expenses', 'wbw-investment-calculator' ); ?></legend>
						<?php $money_in( 'opex', __( 'Yearly running costs', 'wbw-investment-calculator' ), $opex, __( 'Property tax, insurance, service charge, utilities you pay.', 'wbw-investment-calculator' ) ); ?>
						<div class="wbwic-two">
							<?php $pct_in( 'maint', __( 'Maintenance', 'wbw-investment-calculator' ), $o['maint'], 30, 0.5, __( '% of rent', 'wbw-investment-calculator' ) ); ?>
							<?php $pct_in( 'mgmt', __( 'Management fee', 'wbw-investment-calculator' ), $o['mgmt'], 30, 0.5, __( '% of rent collected', 'wbw-investment-calculator' ) ); ?>
						</div>
					</fieldset>
					<?php if ( $o['advanced'] ) : ?>
					<details class="wbwic-adv" open>
						<summary><?php esc_html_e( 'Growth assumptions', 'wbw-investment-calculator' ); ?></summary>
						<div class="wbwic-two">
							<?php $pct_in( 'appr', __( 'Value growth per year', 'wbw-investment-calculator' ), $o['appr'], 20, 0.5 ); ?>
							<?php $pct_in( 'rentg', __( 'Rent growth per year', 'wbw-investment-calculator' ), $o['rentg'], 20, 0.5 ); ?>
						</div>
						<?php $pct_in( 'hold', __( 'Years you keep it', 'wbw-investment-calculator' ), $o['hold'], 30, 1, '', __( 'yrs', 'wbw-investment-calculator' ) ); ?>
					</details>
					<?php else : ?>
						<input type="hidden" data-k="appr" value="<?php echo esc_attr( (string) $o['appr'] ); ?>"><input type="hidden" data-k="rentg" value="<?php echo esc_attr( (string) $o['rentg'] ); ?>"><input type="hidden" data-k="hold" value="<?php echo esc_attr( (string) $o['hold'] ); ?>">
					<?php endif; ?>
				</form>
				<div class="wbwic-out" aria-live="polite" aria-atomic="false">
					<div class="wbwic-hero">
						<div><p><?php esc_html_e( 'Monthly cash flow', 'wbw-investment-calculator' ); ?></p><strong data-o="cfm">—</strong><span class="wbwic-flag" data-o="flag"></span></div>
						<div><p><?php esc_html_e( 'Cash-on-cash return', 'wbw-investment-calculator' ); ?></p><strong data-o="coc">—</strong><span class="wbwic-sub"><?php esc_html_e( 'per year on the cash you put in', 'wbw-investment-calculator' ); ?></span></div>
					</div>
					<p class="wbwic-warn" data-o="warn" hidden></p>
					<dl class="wbwic-kpi">
						<div><dt><?php esc_html_e( 'Gross yield', 'wbw-investment-calculator' ); ?></dt><dd data-o="gy">—</dd></div>
						<div><dt><?php esc_html_e( 'Net yield (cap rate)', 'wbw-investment-calculator' ); ?></dt><dd data-o="ny">—</dd></div>
						<div><dt><?php esc_html_e( 'Yearly rent', 'wbw-investment-calculator' ); ?></dt><dd data-o="gross">—</dd></div>
						<div><dt><?php esc_html_e( 'Net operating income', 'wbw-investment-calculator' ); ?></dt><dd data-o="noi">—</dd></div>
						<div><dt><?php esc_html_e( 'Yearly expenses', 'wbw-investment-calculator' ); ?></dt><dd data-o="exp">—</dd></div>
						<div><dt><?php esc_html_e( 'Loan payment / month', 'wbw-investment-calculator' ); ?></dt><dd data-o="emi">—</dd></div>
						<div><dt><?php esc_html_e( 'Cash you put in', 'wbw-investment-calculator' ); ?></dt><dd data-o="cash">—</dd></div>
						<div><dt><?php esc_html_e( 'Break-even occupancy', 'wbw-investment-calculator' ); ?></dt><dd data-o="beo">—</dd></div>
						<div><dt><?php esc_html_e( 'Cash back from rent in', 'wbw-investment-calculator' ); ?></dt><dd data-o="payback">—</dd></div>
						<div><dt data-o="holdL"><?php esc_html_e( 'Value after 10 years', 'wbw-investment-calculator' ); ?></dt><dd data-o="fv">—</dd></div>
						<div><dt data-o="roiL"><?php esc_html_e( 'Total return after 10 years', 'wbw-investment-calculator' ); ?></dt><dd data-o="roi">—</dd></div>
						<div><dt><?php esc_html_e( 'Average return per year', 'wbw-investment-calculator' ); ?></dt><dd data-o="irr">—</dd></div>
					</dl>
					<?php if ( $o['cta_text'] && $o['cta_url'] ) : ?><a class="wbwic-cta" href="<?php echo esc_url( $o['cta_url'] ); ?>"><?php echo esc_html( $o['cta_text'] ); ?></a><?php endif; ?>
				</div>
			</div>
			<div class="wbwic-charts">
				<figure class="wbwic-fig">
					<figcaption><?php esc_html_e( 'Where the rent goes', 'wbw-investment-calculator' ); ?></figcaption>
					<div class="wbwic-split">
						<div class="wbwic-donut" data-o="donut" role="img" aria-label="<?php esc_attr_e( 'Where the rent goes', 'wbw-investment-calculator' ); ?>"></div>
						<ul class="wbwic-legend" data-o="legend"></ul>
					</div>
				</figure>
				<figure class="wbwic-fig wbwic-fig-wide">
					<figcaption><?php esc_html_e( 'Growth while you keep it', 'wbw-investment-calculator' ); ?></figcaption>
					<div class="wbwic-chart" data-o="chart"></div>
					<ul class="wbwic-keys"><li><i class="k1"></i><?php esc_html_e( 'Property value', 'wbw-investment-calculator' ); ?></li><li><i class="k2"></i><?php esc_html_e( 'Your equity', 'wbw-investment-calculator' ); ?></li><li><i class="k3"></i><?php esc_html_e( 'Total cash flow', 'wbw-investment-calculator' ); ?></li></ul>
				</figure>
			</div>
			<div class="wbwic-actions">
				<?php if ( $table ) : ?><button type="button" class="wbwic-btn" aria-expanded="false" data-table><?php esc_html_e( 'Show year-by-year table', 'wbw-investment-calculator' ); ?></button><?php endif; ?>
				<?php if ( $print ) : ?><button type="button" class="wbwic-btn" data-print><?php esc_html_e( 'Print or save as PDF', 'wbw-investment-calculator' ); ?></button><?php endif; ?>
			</div>
			<?php if ( $table ) : ?>
			<div class="wbwic-tbl" hidden>
				<div class="wbwic-tbl-wrap" tabindex="0"><table><thead><tr><th scope="col"><?php esc_html_e( 'Year', 'wbw-investment-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Rent', 'wbw-investment-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Expenses', 'wbw-investment-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Loan payments', 'wbw-investment-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Cash flow', 'wbw-investment-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Value', 'wbw-investment-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Loan left', 'wbw-investment-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Equity', 'wbw-investment-calculator' ); ?></th></tr></thead><tbody data-o="rows"></tbody></table></div>
			</div>
			<?php endif; ?>
			<?php if ( $o['disclaimer'] ) : ?><p class="wbwic-note"><?php echo esc_html( $o['disclaimer'] ); ?></p><?php endif; ?>
		</section>
		<?php
		return ob_get_clean();
	}

	/* ------------------------------------------------------------ property box */

	public static function meta_box() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_meta_box( 'wbwic-numbers', __( 'Investment calculator', 'wbw-investment-calculator' ), array( __CLASS__, 'box' ), 'wbw_property', 'side' );
		}
	}

	public static function box( $post ) {
		wp_nonce_field( 'wbwic_box', 'wbwic_nonce' );
		$m = self::money();
		echo '<p><label for="wbwic_rent"><strong>' . esc_html__( 'Expected monthly rent', 'wbw-investment-calculator' ) . '</strong> (' . esc_html( $m['cur'] ) . ')</label><input type="number" min="0" step="any" class="widefat" id="wbwic_rent" name="wbwic_rent" value="' . esc_attr( (string) get_post_meta( $post->ID, '_wbwic_rent', true ) ) . '"></p>';
		echo '<p><label for="wbwic_opex"><strong>' . esc_html__( 'Yearly running costs', 'wbw-investment-calculator' ) . '</strong> (' . esc_html( $m['cur'] ) . ')</label><input type="number" min="0" step="any" class="widefat" id="wbwic_opex" name="wbwic_opex" value="' . esc_attr( (string) get_post_meta( $post->ID, '_wbwic_opex', true ) ) . '"></p>';
		echo '<p class="description">' . esc_html__( 'Used by the investment calculator on this property page. Empty = a guess from the price (set in Properties → Investment Calculator).', 'wbw-investment-calculator' ) . '</p>';
	}

	public static function save_box( $id, $post ) {
		if ( ! isset( $_POST['wbwic_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwic_nonce'] ), 'wbwic_box' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) ) {
			return;
		}
		foreach ( array( 'rent', 'opex' ) as $k ) {
			$v = isset( $_POST[ 'wbwic_' . $k ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ 'wbwic_' . $k ] ) ) ) : '';
			if ( '' === $v || ! is_numeric( $v ) ) {
				delete_post_meta( $id, '_wbwic_' . $k );
			} else {
				update_post_meta( $id, '_wbwic_' . $k, max( 0, (float) $v ) );
			}
		}
	}

	/* ------------------------------------------------------------ property pages */

	private static function show_on( $id ) {
		$o = self::options();
		if ( ! $o['on_details'] || (float) get_post_meta( $id, '_wbw_price', true ) <= 0 || '' !== (string) get_post_meta( $id, '_wbw_price_label', true ) ) {
			return false;
		}
		$purpose = get_the_terms( $id, 'wbw_property_purpose' );
		if ( $purpose && ! is_wp_error( $purpose ) ) {
			foreach ( $purpose as $t ) {
				if ( in_array( $t->slug, array( 'for-rent', 'for-lease', 'rent', 'lease' ), true ) ) {
					return false;
				}
			}
		}
		return (bool) apply_filters( 'wbwic_show_on_property', true, $id );
	}

	/** WBW Property Details Pro: add the calculator at the end of the main column. */
	public static function details( $html, $id ) {
		if ( ! self::show_on( $id ) ) {
			return $html;
		}
		$box = '<section class="wbw-pd-box wbwic-in-details" id="wbw-pd-investment"><h3 class="wbw-pd-h">' . esc_html( self::options()['title'] ) . '</h3>' . self::shortcode( array( 'property' => $id, 'compact' => 'yes', 'title' => 'none' ) ) . '</section>';
		if ( preg_match( '#</div>\s*<aside class="wbw-pd-side">#', $html ) ) {
			return preg_replace( '#</div>(\s*)<aside class="wbw-pd-side">#', addcslashes( $box, '\\$' ) . '</div>$1<aside class="wbw-pd-side">', $html, 1 );
		}
		if ( false !== strpos( $html, '<div class="wbw-pd-bottom">' ) ) {
			return preg_replace( '#<div class="wbw-pd-bottom">#', addcslashes( $box, '\\$' ) . '<div class="wbw-pd-bottom">', $html, 1 );
		}
		return $html . $box;
	}

	/** Without Details Pro: the calculator under the property description. */
	public static function basic_single( $content ) {
		if ( defined( 'WBWPD_VERSION' ) || ! is_singular( 'wbw_property' ) || ! in_the_loop() || ! is_main_query() || ! self::show_on( get_the_ID() ) ) {
			return $content;
		}
		return $content . self::shortcode( array( 'property' => get_the_ID(), 'compact' => 'yes' ) );
	}
}
