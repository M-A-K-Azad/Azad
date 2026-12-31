<?php
/**
 * Mortgage / EMI calculator: shortcode, block and the calculator on property pages.
 *
 * @package WBWMortgageCalculator
 */

defined( 'ABSPATH' ) || exit;

class WBWMC_Core {

	const OPTION = 'wbwmc_settings';

	private static $count = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_filter( 'wbw_pd_html', array( __CLASS__, 'details' ), 13, 2 );
		add_filter( 'the_content', array( __CLASS__, 'basic_single' ), 33 );
	}

	/* ------------------------------------------------------------ settings */

	public static function defaults() {
		return array(
			'title'      => __( 'Mortgage / EMI Calculator', 'wbw-mortgage-calculator' ),
			'price'      => 5000000,
			'down'       => 20,
			'rate'       => 9,
			'years'      => 20,
			'max_years'  => 35,
			'max_rate'   => 20,
			'currency'   => '',
			'cur_pos'    => '',
			'grouping'   => 'auto',
			'extras'     => 1,
			'schedule'   => 1,
			'on_details' => 1,
			'rent_too'   => 0,
			'cta_text'   => '',
			'cta_url'    => '',
			'disclaimer' => __( 'This is an estimate. The final installment depends on your bank\'s rate, fees and approval.', 'wbw-mortgage-calculator' ),
			'accent'     => '',
			'interest_c' => '#f59e0b',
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
		wp_register_style( 'wbwmc', WBWMC_URL . 'assets/calculator.css', array(), WBWMC_VERSION );
		wp_add_inline_style( 'wbwmc', ':root{--wbwmc-accent:' . esc_attr( self::accent() ) . ';--wbwmc-int:' . esc_attr( $o['interest_c'] ) . '}' );
		wp_register_script( 'wbwmc', WBWMC_URL . 'assets/calculator.js', array(), WBWMC_VERSION, true );
		wp_localize_script(
			'wbwmc',
			'WBWMC',
			array(
				'money' => self::money(),
				'i18n'  => array(
					'year'     => __( 'Year', 'wbw-mortgage-calculator' ),
					'tooBig'   => __( 'The down payment is as large as the price – there is no loan to pay.', 'wbw-mortgage-calculator' ),
					'yr'       => __( 'yr', 'wbw-mortgage-calculator' ),
					'yrs'      => __( 'yrs', 'wbw-mortgage-calculator' ),
					'show'     => __( 'Show yearly schedule', 'wbw-mortgage-calculator' ),
					'hide'     => __( 'Hide yearly schedule', 'wbw-mortgage-calculator' ),
					'copied'   => __( 'Copied', 'wbw-mortgage-calculator' ),
					'lakh'     => __( 'Lakh', 'wbw-mortgage-calculator' ),
					'crore'    => __( 'Crore', 'wbw-mortgage-calculator' ),
					'million'  => __( 'Million', 'wbw-mortgage-calculator' ),
				),
			)
		);
	}

	public static function enqueue() {
		if ( ! wp_script_is( 'wbwmc', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_style( 'wbwmc' );
		wp_enqueue_script( 'wbwmc' );
	}

	/* ------------------------------------------------------------ shortcode */

	public static function register() {
		add_shortcode( 'wbw_mortgage_calculator', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'wbw_emi_calculator', array( __CLASS__, 'shortcode' ) );
		wp_register_script( 'wbwmc-block', WBWMC_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWMC_VERSION, true );
		register_block_type(
			'wbw/mortgage-calculator',
			array(
				'api_version'     => 2,
				'editor_script'   => 'wbwmc-block',
				'render_callback' => static function ( $a ) {
					return self::shortcode(
						array(
							'title'   => $a['title'] ?? '',
							'price'   => $a['price'] ?? '',
							'down'    => $a['down'] ?? '',
							'rate'    => $a['rate'] ?? '',
							'years'   => $a['years'] ?? '',
							'compact' => ! empty( $a['compact'] ) ? 'yes' : '',
						)
					);
				},
				'attributes'      => array(
					'title'   => array( 'type' => 'string', 'default' => '' ),
					'price'   => array( 'type' => 'string', 'default' => '' ),
					'down'    => array( 'type' => 'string', 'default' => '' ),
					'rate'    => array( 'type' => 'string', 'default' => '' ),
					'years'   => array( 'type' => 'string', 'default' => '' ),
					'compact' => array( 'type' => 'boolean', 'default' => false ),
				),
			)
		);
	}

	private static function f( $v ) {
		return is_numeric( $v ) ? 0 + $v : null;
	}

	/**
	 * [wbw_mortgage_calculator price="" down="20" rate="9" years="20" property="ID" title="" compact="yes" extras="yes|no" schedule="yes|no"]
	 * down: percent of the price.
	 */
	public static function shortcode( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array(
				'price'    => '',
				'down'     => '',
				'rate'     => '',
				'years'    => '',
				'property' => 0,
				'title'    => '',
				'compact'  => '',
				'extras'   => '',
				'schedule' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'wbw_mortgage_calculator'
		);
		self::enqueue();
		self::$count++;
		$price = self::f( $a['price'] );
		$prop  = absint( $a['property'] );
		if ( null === $price && $prop ) {
			$price = self::f( get_post_meta( $prop, '_wbw_price', true ) );
		}
		$price    = null !== $price && $price > 0 ? $price : (float) $o['price'];
		$down     = null !== self::f( $a['down'] ) ? self::f( $a['down'] ) : (float) $o['down'];
		$rate     = null !== self::f( $a['rate'] ) ? self::f( $a['rate'] ) : (float) $o['rate'];
		$years    = null !== self::f( $a['years'] ) ? (int) $a['years'] : (int) $o['years'];
		$max_y    = max( 5, min( 40, (int) $o['max_years'] ) );
		$max_r    = max( 5, min( 40, (float) $o['max_rate'] ) );
		$extras   = '' !== $a['extras'] ? 'yes' === $a['extras'] : (bool) $o['extras'];
		$schedule = '' !== $a['schedule'] ? 'yes' === $a['schedule'] : (bool) $o['schedule'];
		$title    = '' !== $a['title'] ? $a['title'] : $o['title'];
		$title    = 'none' === $title ? '' : $title;
		$m        = self::money();
		$u        = 'wbwmc-' . self::$count;
		$cur      = '<span class="wbwmc-cur" aria-hidden="true">' . esc_html( $m['cur'] ) . '</span>';
		$cls      = 'wbwmc' . ( 'yes' === $a['compact'] ? ' wbwmc-compact' : '' );

		ob_start();
		?>
		<section class="<?php echo esc_attr( $cls ); ?>" data-wbwmc aria-labelledby="<?php echo esc_attr( $u ); ?>-t">
			<?php if ( $title ) : ?><h3 class="wbwmc-title" id="<?php echo esc_attr( $u ); ?>-t"><?php echo esc_html( $title ); ?></h3><?php else : ?><h3 class="screen-reader-text" id="<?php echo esc_attr( $u ); ?>-t"><?php esc_html_e( 'Mortgage calculator', 'wbw-mortgage-calculator' ); ?></h3><?php endif; ?>
			<div class="wbwmc-grid">
				<form class="wbwmc-form" onsubmit="return false" novalidate>
					<div class="wbwmc-field">
						<label for="<?php echo esc_attr( $u ); ?>-price"><?php esc_html_e( 'Property price', 'wbw-mortgage-calculator' ); ?></label>
						<div class="wbwmc-input<?php echo 'after' === $m['pos'] ? ' is-after' : ''; ?>"><?php echo $cur; // phpcs:ignore WordPress.Security.EscapeOutput ?><input id="<?php echo esc_attr( $u ); ?>-price" type="text" inputmode="decimal" data-k="price" value="<?php echo esc_attr( (string) $price ); ?>" autocomplete="off"></div>
						<span class="wbwmc-words" data-words="price" aria-hidden="true"></span>
					</div>
					<div class="wbwmc-field">
						<label for="<?php echo esc_attr( $u ); ?>-down"><?php esc_html_e( 'Down payment', 'wbw-mortgage-calculator' ); ?></label>
						<div class="wbwmc-pair">
							<div class="wbwmc-input<?php echo 'after' === $m['pos'] ? ' is-after' : ''; ?>"><?php echo $cur; // phpcs:ignore WordPress.Security.EscapeOutput ?><input id="<?php echo esc_attr( $u ); ?>-down" type="text" inputmode="decimal" data-k="downAmt" autocomplete="off"></div>
							<div class="wbwmc-input wbwmc-pct is-suffix"><input type="number" min="0" max="100" step="0.5" data-k="down" value="<?php echo esc_attr( (string) $down ); ?>" aria-label="<?php esc_attr_e( 'Down payment percent', 'wbw-mortgage-calculator' ); ?>"><span class="wbwmc-cur" aria-hidden="true">%</span></div>
						</div>
						<input type="range" min="0" max="90" step="1" data-k="down" value="<?php echo esc_attr( (string) $down ); ?>" aria-label="<?php esc_attr_e( 'Down payment percent', 'wbw-mortgage-calculator' ); ?>">
					</div>
					<div class="wbwmc-field">
						<label for="<?php echo esc_attr( $u ); ?>-rate"><?php esc_html_e( 'Interest rate (per year)', 'wbw-mortgage-calculator' ); ?></label>
						<div class="wbwmc-input wbwmc-small is-suffix"><input id="<?php echo esc_attr( $u ); ?>-rate" type="number" min="0" max="<?php echo esc_attr( (string) $max_r ); ?>" step="0.05" data-k="rate" value="<?php echo esc_attr( (string) $rate ); ?>"><span class="wbwmc-cur" aria-hidden="true">%</span></div>
						<input type="range" min="0" max="<?php echo esc_attr( (string) $max_r ); ?>" step="0.05" data-k="rate" value="<?php echo esc_attr( (string) $rate ); ?>" aria-label="<?php esc_attr_e( 'Interest rate', 'wbw-mortgage-calculator' ); ?>">
					</div>
					<div class="wbwmc-field">
						<label for="<?php echo esc_attr( $u ); ?>-years"><?php esc_html_e( 'Loan term', 'wbw-mortgage-calculator' ); ?></label>
						<div class="wbwmc-input wbwmc-small is-suffix"><input id="<?php echo esc_attr( $u ); ?>-years" type="number" min="1" max="<?php echo (int) $max_y; ?>" step="1" data-k="years" value="<?php echo (int) $years; ?>"><span class="wbwmc-cur" aria-hidden="true"><?php esc_html_e( 'years', 'wbw-mortgage-calculator' ); ?></span></div>
						<input type="range" min="1" max="<?php echo (int) $max_y; ?>" step="1" data-k="years" value="<?php echo (int) $years; ?>" aria-label="<?php esc_attr_e( 'Loan term in years', 'wbw-mortgage-calculator' ); ?>">
					</div>
					<?php if ( $extras ) : ?>
					<details class="wbwmc-extras">
						<summary><?php esc_html_e( 'Add taxes, insurance and fees (optional)', 'wbw-mortgage-calculator' ); ?></summary>
						<div class="wbwmc-field"><label for="<?php echo esc_attr( $u ); ?>-tax"><?php esc_html_e( 'Property tax per year', 'wbw-mortgage-calculator' ); ?></label><div class="wbwmc-input<?php echo 'after' === $m['pos'] ? ' is-after' : ''; ?>"><?php echo $cur; // phpcs:ignore WordPress.Security.EscapeOutput ?><input id="<?php echo esc_attr( $u ); ?>-tax" type="text" inputmode="decimal" data-k="tax" value="0"></div></div>
						<div class="wbwmc-field"><label for="<?php echo esc_attr( $u ); ?>-ins"><?php esc_html_e( 'Home insurance per year', 'wbw-mortgage-calculator' ); ?></label><div class="wbwmc-input<?php echo 'after' === $m['pos'] ? ' is-after' : ''; ?>"><?php echo $cur; // phpcs:ignore WordPress.Security.EscapeOutput ?><input id="<?php echo esc_attr( $u ); ?>-ins" type="text" inputmode="decimal" data-k="ins" value="0"></div></div>
						<div class="wbwmc-field"><label for="<?php echo esc_attr( $u ); ?>-fee"><?php esc_html_e( 'Service charge / HOA per month', 'wbw-mortgage-calculator' ); ?></label><div class="wbwmc-input<?php echo 'after' === $m['pos'] ? ' is-after' : ''; ?>"><?php echo $cur; // phpcs:ignore WordPress.Security.EscapeOutput ?><input id="<?php echo esc_attr( $u ); ?>-fee" type="text" inputmode="decimal" data-k="fee" value="0"></div></div>
					</details>
					<?php endif; ?>
				</form>
				<div class="wbwmc-out" aria-live="polite" aria-atomic="true">
					<p class="wbwmc-emi-l"><?php esc_html_e( 'Monthly installment (EMI)', 'wbw-mortgage-calculator' ); ?></p>
					<p class="wbwmc-emi" data-o="monthly">—</p>
					<p class="wbwmc-warn" data-o="warn" hidden></p>
					<div class="wbwmc-chart">
						<div class="wbwmc-donut" data-o="donut" role="img" aria-label="<?php esc_attr_e( 'Principal and interest share', 'wbw-mortgage-calculator' ); ?>"><span data-o="pctInt"></span></div>
						<ul class="wbwmc-legend">
							<li><i class="is-p"></i><?php esc_html_e( 'Loan amount', 'wbw-mortgage-calculator' ); ?> <b data-o="loan">—</b></li>
							<li><i class="is-i"></i><?php esc_html_e( 'Total interest', 'wbw-mortgage-calculator' ); ?> <b data-o="interest">—</b></li>
							<li class="wbwmc-x" data-o="extrasRow" hidden><i class="is-x"></i><?php esc_html_e( 'Taxes, insurance & fees', 'wbw-mortgage-calculator' ); ?> <b data-o="extras">—</b></li>
						</ul>
					</div>
					<dl class="wbwmc-sum">
						<div><dt><?php esc_html_e( 'Down payment', 'wbw-mortgage-calculator' ); ?></dt><dd data-o="downAmt">—</dd></div>
						<div><dt><?php esc_html_e( 'Loan amount', 'wbw-mortgage-calculator' ); ?></dt><dd data-o="loan2">—</dd></div>
						<div><dt><?php esc_html_e( 'Total interest', 'wbw-mortgage-calculator' ); ?></dt><dd data-o="interest2">—</dd></div>
						<div><dt><?php esc_html_e( 'Total of all payments', 'wbw-mortgage-calculator' ); ?></dt><dd data-o="total">—</dd></div>
						<div><dt><?php esc_html_e( 'Total cost incl. down payment', 'wbw-mortgage-calculator' ); ?></dt><dd data-o="cost">—</dd></div>
						<div><dt><?php esc_html_e( 'Loan paid off', 'wbw-mortgage-calculator' ); ?></dt><dd data-o="payoff">—</dd></div>
					</dl>
					<?php if ( $o['cta_text'] && $o['cta_url'] ) : ?><a class="wbwmc-cta" href="<?php echo esc_url( $o['cta_url'] ); ?>"><?php echo esc_html( $o['cta_text'] ); ?></a><?php endif; ?>
				</div>
			</div>
			<?php if ( $schedule ) : ?>
			<div class="wbwmc-sched">
				<button type="button" class="wbwmc-sched-btn" aria-expanded="false" data-sched><?php esc_html_e( 'Show yearly schedule', 'wbw-mortgage-calculator' ); ?></button>
				<div class="wbwmc-sched-box" hidden>
					<div class="wbwmc-table-wrap" tabindex="0"><table class="wbwmc-table"><thead><tr><th scope="col"><?php esc_html_e( 'Year', 'wbw-mortgage-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Principal paid', 'wbw-mortgage-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Interest paid', 'wbw-mortgage-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Balance left', 'wbw-mortgage-calculator' ); ?></th><th scope="col" class="wbwmc-bar-h"><span class="screen-reader-text"><?php esc_html_e( 'Share', 'wbw-mortgage-calculator' ); ?></span></th></tr></thead><tbody data-o="rows"></tbody></table></div>
				</div>
			</div>
			<?php endif; ?>
			<?php if ( $o['disclaimer'] ) : ?><p class="wbwmc-note"><?php echo esc_html( $o['disclaimer'] ); ?></p><?php endif; ?>
		</section>
		<?php
		return ob_get_clean();
	}

	/* ------------------------------------------------------------ property pages */

	private static function show_on( $id ) {
		$o = self::options();
		if ( ! $o['on_details'] || (float) get_post_meta( $id, '_wbw_price', true ) <= 0 || '' !== (string) get_post_meta( $id, '_wbw_price_label', true ) ) {
			return false;
		}
		if ( $o['rent_too'] ) {
			return true;
		}
		$purpose = get_the_terms( $id, 'wbw_property_purpose' );
		if ( $purpose && ! is_wp_error( $purpose ) ) {
			foreach ( $purpose as $t ) {
				if ( in_array( $t->slug, array( 'for-rent', 'for-lease', 'rent', 'lease' ), true ) ) {
					return false;
				}
			}
		}
		return true;
	}

	/** WBW Property Details Pro: add the calculator at the end of the main column. */
	public static function details( $html, $id ) {
		if ( ! self::show_on( $id ) ) {
			return $html;
		}
		$box = '<section class="wbw-pd-box wbwmc-in-details" id="wbw-pd-mortgage"><h3 class="wbw-pd-h">' . esc_html( self::options()['title'] ) . '</h3>' . self::shortcode( array( 'property' => $id, 'compact' => 'yes', 'title' => 'none' ) ) . '</section>';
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
