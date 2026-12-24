<?php
/**
 * Settings → Car Ownership Cost: starting values, currency, display, colours, data and How to Use.
 *
 * @package WBWCarOwnershipCost
 */

defined( 'ABSPATH' ) || exit;

class WBWOC_Settings {

	const PAGE = 'wbw-car-ownership-cost';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwoc_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWOC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Total Car Ownership Cost Calculator', 'wbw-car-ownership-cost' ), __( 'Car Ownership Cost', 'wbw-car-ownership-cost' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-car-ownership-cost' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwoc_group',
			WBWOC_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWOC_Core::defaults();
		$all = WBWOC_Core::currencies();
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

		$out = array(
			'title'         => $text( 'title' ),
			'disclaimer'    => $text( 'disclaimer' ),
			'years'         => (int) $num( 'years', 1, WBWOC_Core::MAX_YEARS ),
			'distance'      => $num( 'distance', 0, 1e7 ),
			'distance_unit' => $pick( 'distance_unit', array_keys( WBWOC_Core::distance_units() ) ),
			'price'         => $num( 'price', 0.01, 1e12 ),
			'resale'        => $num( 'resale', 0, 1e12 ),
			'pay'           => $pick( 'pay', array_keys( WBWOC_Core::pay_modes() ) ),
			'down'          => $num( 'down', 0, 1e12 ),
			'rate'          => $num( 'rate', 0, 100 ),
			'term'          => $num( 'term', 0.1, WBWOC_Core::MAX_YEARS ),
			'payment'       => $num( 'payment', 0.01, 1e12 ),
			'currency'      => $pick( 'currency', array_keys( $all ) ),
			'currencies'    => array_values( array_intersect( array_keys( $all ), isset( $in['currencies'] ) ? (array) $in['currencies'] : array() ) ),
		);
		// Both are part of the price, so they cannot be higher.
		$out['resale'] = min( $out['resale'], $out['price'] );
		$out['down']   = min( $out['down'], $out['price'] );
		foreach ( array_keys( WBWOC_Core::costs() ) as $key ) {
			$out[ $key ]          = $num( $key, 0, 1e12 );
			$out[ $key . '_per' ] = $pick( $key . '_per', array_keys( WBWOC_Core::periods() ) );
			$out[ $key . '_on' ]  = empty( $in[ $key . '_on' ] ) ? 0 : 1;
		}
		foreach ( array( 'buying', 'switcher', 'chart', 'table', 'print', 'delete_data' ) as $key ) {
			$out[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
		}
		foreach ( array( 'accent', 'background', 'text' ) as $key ) {
			$c           = isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
			$out[ $key ] = $c ? $c : $d[ $key ];
		}
		return $out;
	}

	/** Back to the original settings. */
	public static function reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-car-ownership-cost' ), 403 );
		}
		check_admin_referer( 'wbwoc_reset' );
		delete_option( WBWOC_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwoc_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwoc' );
		wp_enqueue_script( 'wbwoc' );
		wp_enqueue_style( 'wbwoc-admin', WBWOC_URL . 'assets/admin.css', array(), WBWOC_VERSION );
		wp_enqueue_script( 'wbwoc-admin', WBWOC_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWOC_VERSION, true );
		wp_localize_script(
			'wbwoc-admin',
			'WBWOC_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-car-ownership-cost' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWOC_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwoc_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwoc_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwoc_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Berry', 'wbw-car-ownership-cost' )         => array( '#be185d', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-car-ownership-cost' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Eco Green', 'wbw-car-ownership-cost' )     => array( '#047857', '#ffffff', '#111827' ),
			__( 'Burnt Orange', 'wbw-car-ownership-cost' )  => array( '#c2410c', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-car-ownership-cost' )   => array( '#f472b6', '#0f172a', '#f1f5f9' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o     = WBWOC_Core::options();
		$all   = WBWOC_Core::currencies();
		$names = array();
		foreach ( $all as $code => $c ) {
			$names[ $code ] = $code . ' – ' . $c[0] . ' (' . trim( $c[1] ) . ')';
		}
		$tabs = array(
			'start'    => __( 'Starting values', 'wbw-car-ownership-cost' ),
			'currency' => __( 'Currency', 'wbw-car-ownership-cost' ),
			'display'  => __( 'Display', 'wbw-car-ownership-cost' ),
			'colours'  => __( 'Colours', 'wbw-car-ownership-cost' ),
			'data'     => __( 'Reset and data', 'wbw-car-ownership-cost' ),
			'how-to'   => __( 'How to Use', 'wbw-car-ownership-cost' ),
		);
		?>
		<div class="wrap wbwoc-admin">
			<hr class="wp-header-end">
			<div class="wbwoc-hero">
				<div class="wbwoc-logo">WBW</div>
				<div class="wbwoc-hero-t">
					<h1><?php esc_html_e( 'WBW Total Car Ownership Cost Calculator', 'wbw-car-ownership-cost' ); ?> <span class="wbwoc-ver">v<?php echo esc_html( WBWOC_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Show visitors what a car really costs per month, per year and per km or mile.', 'wbw-car-ownership-cost' ); ?></p>
				</div>
				<a class="wbwoc-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-car-ownership-cost' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwoc_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-car-ownership-cost' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwoc-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-car-ownership-cost' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwoc-body">
				<div class="wbwoc-main">
				<form method="post" action="options.php" id="wbwoc-form">
					<?php settings_fields( 'wbwoc_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change every value.', 'wbw-car-ownership-cost' ); ?></p>
						<p><strong><?php esc_html_e( 'The numbers included are examples. Enter typical costs in your area.', 'wbw-car-ownership-cost' ); ?></strong></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'years', __( 'Years to keep the car', 'wbw-car-ownership-cost' ) );
							self::input( $o, 'years', __( 'years (1 to 30)', 'wbw-car-ownership-cost' ) );
							echo '</td></tr>';
							self::row( 'distance', __( 'Distance per year', 'wbw-car-ownership-cost' ) );
							self::input( $o, 'distance' );
							self::select( $o, 'distance_unit', WBWOC_Core::distance_units(), __( 'Distance unit', 'wbw-car-ownership-cost' ) );
							echo '<p class="description">' . esc_html__( 'Used only for the cost per km or mile. Enter 0 to start with an empty field.', 'wbw-car-ownership-cost' ) . '</p></td></tr>';
							self::row( '', __( 'Buying the car', 'wbw-car-ownership-cost' ) );
							self::check( $o, 'buying', __( 'Include the price, loan and resale', 'wbw-car-ownership-cost' ) );
							echo '</td></tr>';
							self::row( 'price', __( 'Purchase price', 'wbw-car-ownership-cost' ) );
							self::input( $o, 'price' );
							echo '</td></tr>';
							self::row( 'resale', __( 'Resale value at the end', 'wbw-car-ownership-cost' ) );
							self::input( $o, 'resale' );
							echo '</td></tr>';
							self::row( 'pay', __( 'Way to pay', 'wbw-car-ownership-cost' ) );
							self::select( $o, 'pay', WBWOC_Core::pay_modes() );
							echo '</td></tr>';
							self::row( 'down', __( 'Down payment', 'wbw-car-ownership-cost' ) );
							self::input( $o, 'down' );
							echo '</td></tr>';
							self::row( 'term', __( 'Loan term', 'wbw-car-ownership-cost' ) );
							self::input( $o, 'term', __( 'years', 'wbw-car-ownership-cost' ) );
							echo '</td></tr>';
							self::row( 'rate', __( 'Loan interest rate', 'wbw-car-ownership-cost' ) );
							self::input( $o, 'rate', __( '% per year', 'wbw-car-ownership-cost' ) );
							echo '</td></tr>';
							self::row( 'payment', __( 'Loan payment', 'wbw-car-ownership-cost' ) );
							self::input( $o, 'payment', __( 'per month', 'wbw-car-ownership-cost' ) );
							echo '<p class="description">' . esc_html__( 'Used only with “Loan: I know the payment”.', 'wbw-car-ownership-cost' ) . '</p></td></tr>';
							foreach ( WBWOC_Core::costs() as $key => $label ) {
								self::row( $key, $label );
								self::input( $o, $key );
								self::select( $o, $key . '_per', WBWOC_Core::periods(), $label );
								echo ' &nbsp; ';
								self::check( $o, $key . '_on', __( 'On at the start', 'wbw-car-ownership-cost' ) );
								echo '</td></tr>';
							}
							?>
						</table>
					</section>

					<section data-panel="currency">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'currency', __( 'Default currency', 'wbw-car-ownership-cost' ) );
							self::select( $o, 'currency', $names );
							echo '<p class="description">' . esc_html__( 'BDT, INR, PKR and NPR use lakh / crore commas (12,50,000).', 'wbw-car-ownership-cost' ) . '</p></td></tr>';
							self::row( '', __( 'Visitor choice', 'wbw-car-ownership-cost' ) );
							self::check( $o, 'switcher', __( 'Let visitors pick a currency', 'wbw-car-ownership-cost' ) );
							echo '<p class="description">' . esc_html__( 'Only the symbol and number format change. Amounts are never converted.', 'wbw-car-ownership-cost' ) . '</p></td></tr>';
							self::row( '', __( 'Currencies to offer', 'wbw-car-ownership-cost' ) );
							echo '<fieldset class="wbwoc-checks"><legend class="screen-reader-text">' . esc_html__( 'Currencies to offer', 'wbw-car-ownership-cost' ) . '</legend>';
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
							self::row( 'title', __( 'Title', 'wbw-car-ownership-cost' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-car-ownership-cost' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-car-ownership-cost' ) );
							self::check( $o, 'chart', __( 'Chart of the costs', 'wbw-car-ownership-cost' ) );
							self::check( $o, 'table', __( 'Cost breakdown table', 'wbw-car-ownership-cost' ) );
							self::check( $o, 'print', __( 'Print button', 'wbw-car-ownership-cost' ) );
							echo '</td></tr>';
							self::row( 'disclaimer', __( 'Note under the results', 'wbw-car-ownership-cost' ) );
							printf( '<textarea id="wbwoc_disclaimer" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'disclaimer' ) ), esc_textarea( $o['disclaimer'] ) );
							echo '<p class="description">' . esc_html__( 'Keep a note that results are estimates.', 'wbw-car-ownership-cost' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwoc-presets"><strong><?php esc_html_e( 'Presets', 'wbw-car-ownership-cost' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-car-ownership-cost' ), '--wbwoc-a' ),
								'background' => array( __( 'Background', 'wbw-car-ownership-cost' ), '--wbwoc-bg' ),
								'text'       => array( __( 'Text', 'wbw-car-ownership-cost' ), '--wbwoc-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwoc-color" id="wbwoc_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWOC_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwoc-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-car-ownership-cost' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-car-ownership-cost' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-car-ownership-cost' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The calculator never stores what visitors type.', 'wbw-car-ownership-cost' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-car-ownership-cost' ); ?></h2>
						<p><button type="submit" form="wbwoc-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-car-ownership-cost' ); ?></button></p>
					</section>

					<div class="wbwoc-save"><?php submit_button( __( 'Save changes', 'wbw-car-ownership-cost' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwoc-reset">
					<input type="hidden" name="action" value="wbwoc_reset">
					<?php wp_nonce_field( 'wbwoc_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwoc-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-car-ownership-cost' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-car-ownership-cost' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-car-ownership-cost' ); ?></p>
					<?php echo WBWOC_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set the starting values', 'wbw-car-ownership-cost' ), __( 'Enter a typical car and typical costs in your area. Visitors can change every value and switch costs on or off.', 'wbw-car-ownership-cost' ) ),
			array( __( 'Choose currency and colours', 'wbw-car-ownership-cost' ), __( 'Pick your currency and a colour that matches your brand.', 'wbw-car-ownership-cost' ) ),
			array( __( 'Add it to a page', 'wbw-car-ownership-cost' ), __( 'Gutenberg: add the “WBW Total Car Ownership Cost Calculator” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-car-ownership-cost' ) ),
			array( __( 'Renew your key', 'wbw-car-ownership-cost' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the calculator is switched off; your settings are kept.', 'wbw-car-ownership-cost' ) ),
		);
		$atts  = array(
			'price, resale'                         => __( 'Purchase price, and the value when the car is sold', 'wbw-car-ownership-cost' ),
			'years'                                 => __( 'Years to keep the car, 1 to 30', 'wbw-car-ownership-cost' ),
			'pay'                                   => __( 'cash, loan (known rate) or payment (known monthly payment)', 'wbw-car-ownership-cost' ),
			'down_payment, loan_years'              => __( 'Down payment, and the loan term in years', 'wbw-car-ownership-cost' ),
			'loan_rate'                             => __( 'Interest rate per year in %, for pay="loan"', 'wbw-car-ownership-cost' ),
			'loan_payment'                          => __( 'Payment per month, for pay="payment"', 'wbw-car-ownership-cost' ),
			'insurance, fuel, maintenance, repairs, registration, parking' => __( 'An amount per year, for example 1200. Write 100/month for an amount per month, or off to switch the cost off at the start.', 'wbw-car-ownership-cost' ),
			'buying'                                => __( 'no: start with running costs only', 'wbw-car-ownership-cost' ),
			'distance, distance_unit'               => __( 'Distance per year, in km or mi', 'wbw-car-ownership-cost' ),
			'currency'                              => __( 'Currency code, for example BDT', 'wbw-car-ownership-cost' ),
			'title'                                 => __( 'Your own title, or none to hide it', 'wbw-car-ownership-cost' ),
			'switcher, chart, table, print'         => __( 'yes or no', 'wbw-car-ownership-cost' ),
		);
		echo '<ol class="wbwoc-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-car-ownership-cost' ) . '</h2>';
		echo '<pre>[wbw_car_ownership_cost]</pre>';
		echo '<pre>[wbw_car_ownership_cost price="32000" resale="15000" years="6" down_payment="8000" loan_rate="6.5" loan_years="5" fuel="140/month"]</pre>';
		echo '<pre>[wbw_car_ownership_cost price="3500000" resale="2200000" pay="cash" insurance="45000" fuel="12000/month" maintenance="40000" repairs="off" registration="30000" parking="3000/month" distance="12000" currency="BDT" switcher="no"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-car-ownership-cost' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-car-ownership-cost' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the results are worked out', 'wbw-car-ownership-cost' ) . '</h2>';
		echo '<p>' . esc_html__( 'Total cost = purchase price + loan interest + running costs for the years you keep the car. Net cost = total cost − resale value. The cost per year, per month and per km or mile is worked out from the net cost. If the loan runs longer than you keep the car, the rest of the loan is paid off when the car is sold, and only the interest up to that day is counted.', 'wbw-car-ownership-cost' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-car-ownership-cost-plugin/">' . esc_html__( 'Full tutorial', 'wbw-car-ownership-cost' ) . '</a></p>';
	}
}
