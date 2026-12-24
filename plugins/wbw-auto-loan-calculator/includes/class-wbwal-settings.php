<?php
/**
 * Settings → Auto Loan Calculator: starting values, currency, display, colours, data and How to Use.
 *
 * @package WBWAutoLoan
 */

defined( 'ABSPATH' ) || exit;

class WBWAL_Settings {

	const PAGE = 'wbw-auto-loan-calculator';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwal_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWAL_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Auto Loan and EMI Calculator', 'wbw-auto-loan-calculator' ), __( 'Auto Loan Calculator', 'wbw-auto-loan-calculator' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-auto-loan-calculator' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwal_group',
			WBWAL_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWAL_Core::defaults();
		$all = WBWAL_Core::currencies();
		$num = static function ( $key, $min, $max ) use ( $in, $d ) {
			$v = isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? str_replace( array( ',', ' ' ), '', (string) $in[ $key ] ) : '';
			return is_numeric( $v ) ? min( $max, max( $min, round( (float) $v, 4 ) ) ) : $d[ $key ];
		};
		$pick = static function ( $key, $allowed ) use ( $in, $d ) {
			return isset( $in[ $key ] ) && in_array( $in[ $key ], $allowed, true ) ? $in[ $key ] : $d[ $key ];
		};
		$text = static function ( $key ) use ( $in, $d ) {
			return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : $d[ $key ];
		};

		$out               = array(
			'title'      => $text( 'title' ),
			'disclaimer' => $text( 'disclaimer' ),
			'max_years'  => (int) $num( 'max_years', 1, WBWAL_Core::TERM_LIMIT ),
			'max_rate'   => $num( 'max_rate', 1, 100 ),
			'price'      => $num( 'price', 1, 1e12 ),
			'fees'       => $num( 'fees', 0, 1e12 ),
			'down_type'  => $pick( 'down_type', array( 'percent', 'amount' ) ),
			'term_unit'  => $pick( 'term_unit', array( 'years', 'months' ) ),
			'currency'   => $pick( 'currency', array_keys( $all ) ),
			'currencies' => array_values( array_intersect( array_keys( $all ), isset( $in['currencies'] ) ? (array) $in['currencies'] : array() ) ),
		);
		$out['rate'] = $num( 'rate', 0, $out['max_rate'] );
		$out['down'] = $num( 'down', 0, 'percent' === $out['down_type'] ? 100 : $out['price'] );
		$out['term'] = $num( 'term', 'years' === $out['term_unit'] ? 0.5 : 1, 'years' === $out['term_unit'] ? $out['max_years'] : 12 * $out['max_years'] );
		if ( 'months' === $out['term_unit'] ) {
			$out['term'] = round( $out['term'] );
		}
		foreach ( array( 'switcher', 'fees_loan', 'show_fees', 'schedule', 'print', 'delete_data' ) as $key ) {
			$out[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
		}
		foreach ( array( 'accent', 'interest', 'background', 'text' ) as $key ) {
			$c           = isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
			$out[ $key ] = $c ? $c : $d[ $key ];
		}
		return $out;
	}

	/** Back to the original settings. */
	public static function reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-auto-loan-calculator' ), 403 );
		}
		check_admin_referer( 'wbwal_reset' );
		delete_option( WBWAL_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwal_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwal' );
		wp_enqueue_script( 'wbwal' );
		wp_enqueue_style( 'wbwal-admin', WBWAL_URL . 'assets/admin.css', array(), WBWAL_VERSION );
		wp_enqueue_script( 'wbwal-admin', WBWAL_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWAL_VERSION, true );
		wp_localize_script(
			'wbwal-admin',
			'WBWAL_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-auto-loan-calculator' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWAL_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwal_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwal_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwal_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: accent, interest, background, text. */
	private static function presets() {
		return array(
			__( 'Showroom Blue', 'wbw-auto-loan-calculator' )  => array( '#1d4ed8', '#f59e0b', '#ffffff', '#111827' ),
			__( 'Rally Red', 'wbw-auto-loan-calculator' )      => array( '#c81e1e', '#374151', '#ffffff', '#1f1414' ),
			__( 'Electric Green', 'wbw-auto-loan-calculator' ) => array( '#047857', '#84cc16', '#ffffff', '#0f1f1a' ),
			__( 'Night Drive', 'wbw-auto-loan-calculator' )    => array( '#38bdf8', '#fb923c', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-auto-loan-calculator' )        => array( '#1f2937', '#eab308', '#f8fafc', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o     = WBWAL_Core::options();
		$all   = WBWAL_Core::currencies();
		$names = array();
		foreach ( $all as $code => $c ) {
			$names[ $code ] = $code . ' – ' . $c[0] . ' (' . trim( $c[1] ) . ')';
		}
		$tabs = array(
			'start'    => __( 'Starting values', 'wbw-auto-loan-calculator' ),
			'currency' => __( 'Currency', 'wbw-auto-loan-calculator' ),
			'display'  => __( 'Display', 'wbw-auto-loan-calculator' ),
			'colours'  => __( 'Colours', 'wbw-auto-loan-calculator' ),
			'data'     => __( 'Reset and data', 'wbw-auto-loan-calculator' ),
			'how-to'   => __( 'How to Use', 'wbw-auto-loan-calculator' ),
		);
		?>
		<div class="wrap wbwal-admin">
			<hr class="wp-header-end">
			<div class="wbwal-hero">
				<div class="wbwal-logo">WBW</div>
				<div class="wbwal-hero-t">
					<h1><?php esc_html_e( 'WBW Auto Loan and EMI Calculator', 'wbw-auto-loan-calculator' ); ?> <span class="wbwal-ver">v<?php echo esc_html( WBWAL_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Show car buyers their monthly installment, total interest and full cost before they call you.', 'wbw-auto-loan-calculator' ); ?></p>
				</div>
				<a class="wbwal-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-auto-loan-calculator' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwal_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-auto-loan-calculator' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwal-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-auto-loan-calculator' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwal-body">
				<div class="wbwal-main">
				<form method="post" action="options.php" id="wbwal-form">
					<?php settings_fields( 'wbwal_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change every value.', 'wbw-auto-loan-calculator' ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'price', __( 'Vehicle price', 'wbw-auto-loan-calculator' ) );
							self::input( $o, 'price', '', 'regular-text' );
							echo '</td></tr>';
							self::row( 'down', __( 'Down payment', 'wbw-auto-loan-calculator' ) );
							self::input( $o, 'down' );
							self::select(
								$o,
								'down_type',
								array(
									'percent' => __( '% of the price', 'wbw-auto-loan-calculator' ),
									'amount'  => __( 'Amount', 'wbw-auto-loan-calculator' ),
								),
								__( 'Down payment as', 'wbw-auto-loan-calculator' )
							);
							echo '</td></tr>';
							self::row( 'rate', __( 'Interest rate per year', 'wbw-auto-loan-calculator' ) );
							self::input( $o, 'rate', '%' );
							echo '</td></tr>';
							self::row( 'term', __( 'Loan term', 'wbw-auto-loan-calculator' ) );
							self::input( $o, 'term' );
							self::select(
								$o,
								'term_unit',
								array(
									'years'  => __( 'Years', 'wbw-auto-loan-calculator' ),
									'months' => __( 'Months', 'wbw-auto-loan-calculator' ),
								),
								__( 'Loan term in', 'wbw-auto-loan-calculator' )
							);
							echo '</td></tr>';
							self::row( 'fees', __( 'Taxes and extra fees', 'wbw-auto-loan-calculator' ) );
							self::input( $o, 'fees', '', 'regular-text' );
							echo '<br><br>';
							self::check( $o, 'fees_loan', __( 'Add the fees to the loan (otherwise they are paid at the start)', 'wbw-auto-loan-calculator' ) );
							echo '</td></tr>';
							self::row( 'max_years', __( 'Longest loan', 'wbw-auto-loan-calculator' ) );
							/* translators: %d: highest number of years */
							self::input( $o, 'max_years', sprintf( __( 'years (up to %d)', 'wbw-auto-loan-calculator' ), WBWAL_Core::TERM_LIMIT ) );
							echo '</td></tr>';
							self::row( 'max_rate', __( 'Highest interest rate', 'wbw-auto-loan-calculator' ) );
							self::input( $o, 'max_rate', '%' );
							echo '</td></tr>';
							?>
						</table>
					</section>

					<section data-panel="currency">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'currency', __( 'Default currency', 'wbw-auto-loan-calculator' ) );
							self::select( $o, 'currency', $names );
							echo '<p class="description">' . esc_html__( 'BDT, INR, PKR and NPR use lakh / crore commas (12,50,000).', 'wbw-auto-loan-calculator' ) . '</p></td></tr>';
							self::row( '', __( 'Visitor choice', 'wbw-auto-loan-calculator' ) );
							self::check( $o, 'switcher', __( 'Let visitors pick a currency', 'wbw-auto-loan-calculator' ) );
							echo '<p class="description">' . esc_html__( 'Only the symbol and number format change. Amounts are never converted.', 'wbw-auto-loan-calculator' ) . '</p></td></tr>';
							self::row( '', __( 'Currencies to offer', 'wbw-auto-loan-calculator' ) );
							echo '<fieldset class="wbwal-checks"><legend class="screen-reader-text">' . esc_html__( 'Currencies to offer', 'wbw-auto-loan-calculator' ) . '</legend>';
							foreach ( $names as $code => $label ) {
								printf( '<label><input type="checkbox" name="%1$s[]" value="%2$s" %3$s> %4$s</label>', esc_attr( self::name( 'currencies' ) ), esc_attr( $code ), checked( in_array( $code, (array) $o['currencies'], true ), true, false ), esc_html( $label ) );
							}
							echo '</fieldset></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="display">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'title', __( 'Title', 'wbw-auto-loan-calculator' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-auto-loan-calculator' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-auto-loan-calculator' ) );
							self::check( $o, 'show_fees', __( 'Taxes and extra fees', 'wbw-auto-loan-calculator' ) );
							self::check( $o, 'schedule', __( 'Monthly schedule (principal, interest and balance)', 'wbw-auto-loan-calculator' ) );
							self::check( $o, 'print', __( 'Print button', 'wbw-auto-loan-calculator' ) );
							echo '</td></tr>';
							self::row( 'disclaimer', __( 'Note under the results', 'wbw-auto-loan-calculator' ) );
							printf( '<textarea id="wbwal_disclaimer" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'disclaimer' ) ), esc_textarea( $o['disclaimer'] ) );
							echo '<p class="description">' . esc_html__( 'Keep a note that results are estimates and the lender decides the final terms.', 'wbw-auto-loan-calculator' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwal-presets"><strong><?php esc_html_e( 'Presets', 'wbw-auto-loan-calculator' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%)"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-auto-loan-calculator' ), '--wbwal-a' ),
								'interest'   => array( __( 'Interest', 'wbw-auto-loan-calculator' ), '--wbwal-i' ),
								'background' => array( __( 'Background', 'wbw-auto-loan-calculator' ), '--wbwal-bg' ),
								'text'       => array( __( 'Text', 'wbw-auto-loan-calculator' ), '--wbwal-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwal-color" id="wbwal_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWAL_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwal-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-auto-loan-calculator' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-auto-loan-calculator' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-auto-loan-calculator' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The calculator never stores what visitors type.', 'wbw-auto-loan-calculator' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-auto-loan-calculator' ); ?></h2>
						<p><button type="submit" form="wbwal-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-auto-loan-calculator' ); ?></button></p>
					</section>

					<div class="wbwal-save"><?php submit_button( __( 'Save changes', 'wbw-auto-loan-calculator' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwal-reset">
					<input type="hidden" name="action" value="wbwal_reset">
					<?php wp_nonce_field( 'wbwal_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwal-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-auto-loan-calculator' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-auto-loan-calculator' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-auto-loan-calculator' ); ?></p>
					<?php echo WBWAL_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set your values', 'wbw-auto-loan-calculator' ), __( 'Choose your currency, usual interest rate and loan term, then save.', 'wbw-auto-loan-calculator' ) ),
			array( __( 'Add it to a page', 'wbw-auto-loan-calculator' ), __( 'Gutenberg: add the “WBW Auto Loan Calculator” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-auto-loan-calculator' ) ),
			array( __( 'Use it on vehicle pages', 'wbw-auto-loan-calculator' ), __( 'Give each vehicle its own price in the shortcode, for example price="32000".', 'wbw-auto-loan-calculator' ) ),
			array( __( 'Renew your key', 'wbw-auto-loan-calculator' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the calculator is switched off; your settings are kept.', 'wbw-auto-loan-calculator' ) ),
		);
		$atts  = array(
			'price'                                => __( 'Vehicle price', 'wbw-auto-loan-calculator' ),
			'down, down_type'                      => __( 'Down payment, as percent or amount', 'wbw-auto-loan-calculator' ),
			'rate'                                 => __( 'Interest rate per year', 'wbw-auto-loan-calculator' ),
			'term, term_unit'                      => __( 'Loan term, in years or months', 'wbw-auto-loan-calculator' ),
			'fees'                                 => __( 'Taxes and extra fees', 'wbw-auto-loan-calculator' ),
			'currency'                             => __( 'Currency code, for example BDT', 'wbw-auto-loan-calculator' ),
			'title'                                => __( 'Your own title, or none to hide it', 'wbw-auto-loan-calculator' ),
			'switcher, show_fees, schedule, print' => __( 'yes or no', 'wbw-auto-loan-calculator' ),
		);
		echo '<ol class="wbwal-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-auto-loan-calculator' ) . '</h2>';
		echo '<pre>[wbw_auto_loan_calculator]</pre>';
		echo '<pre>[wbw_auto_loan_calculator price="32000" down="15" rate="6.9" term="60" term_unit="months"]</pre>';
		echo '<pre>[wbw_auto_loan_calculator price="3500000" down="1000000" down_type="amount" currency="BDT" switcher="no"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-auto-loan-calculator' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-auto-loan-calculator' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the installment is worked out', 'wbw-auto-loan-calculator' ) . '</h2>';
		echo '<p>' . esc_html__( 'EMI = P × r × (1 + r)^n ÷ ((1 + r)^n − 1), where P is the loan, r the monthly interest rate and n the number of months. This is the standard formula for loans with equal monthly payments.', 'wbw-auto-loan-calculator' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-auto-loan-calculator-plugin/">' . esc_html__( 'Full tutorial', 'wbw-auto-loan-calculator' ) . '</a></p>';
	}
}
