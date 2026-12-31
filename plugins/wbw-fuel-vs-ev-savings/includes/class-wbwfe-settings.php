<?php
/**
 * Settings → Fuel vs EV Savings Calculator: starting values, currency, display, colours, data and How to Use.
 *
 * @package WBWFuelVsEV
 */

defined( 'ABSPATH' ) || exit;

class WBWFE_Settings {

	const PAGE = 'wbw-fuel-vs-ev-savings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwfe_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWFE_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Fuel vs EV Savings Calculator', 'wbw-fuel-vs-ev-savings' ), __( 'Fuel vs EV Savings', 'wbw-fuel-vs-ev-savings' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-fuel-vs-ev-savings' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwfe_group',
			WBWFE_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWFE_Core::defaults();
		$all = WBWFE_Core::currencies();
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
			'title'             => $text( 'title' ),
			'disclaimer'        => $text( 'disclaimer' ),
			'distance'          => $num( 'distance', 1, 1e7 ),
			'distance_unit'     => $pick( 'distance_unit', array_keys( WBWFE_Core::distance_units() ) ),
			'years'             => (int) $num( 'years', 1, WBWFE_Core::MAX_YEARS ),
			'economy'           => $num( 'economy', 0.01, 1e4 ),
			'economy_unit'      => $pick( 'economy_unit', array_keys( WBWFE_Core::economy_units() ) ),
			'fuel_price'        => $num( 'fuel_price', 0, 1e9 ),
			'price_unit'        => $pick( 'price_unit', array_keys( WBWFE_Core::price_units() ) ),
			'fuel_maintenance'  => $num( 'fuel_maintenance', 0, 1e9 ),
			'consumption'       => $num( 'consumption', 0.01, 1e4 ),
			'consumption_unit'  => $pick( 'consumption_unit', array_keys( WBWFE_Core::consumption_units() ) ),
			'electricity_price' => $num( 'electricity_price', 0, 1e9 ),
			'ev_maintenance'    => $num( 'ev_maintenance', 0, 1e9 ),
			'price_difference'  => $num( 'price_difference', -1e12, 1e12 ),
			'currency'          => $pick( 'currency', array_keys( $all ) ),
			'currencies'        => array_values( array_intersect( array_keys( $all ), isset( $in['currencies'] ) ? (array) $in['currencies'] : array() ) ),
		);
		foreach ( array( 'switcher', 'chart', 'table', 'print', 'delete_data' ) as $key ) {
			$out[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
		}
		foreach ( array( 'accent', 'fuel', 'background', 'text' ) as $key ) {
			$c           = isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
			$out[ $key ] = $c ? $c : $d[ $key ];
		}
		return $out;
	}

	/** Back to the original settings. */
	public static function reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-fuel-vs-ev-savings' ), 403 );
		}
		check_admin_referer( 'wbwfe_reset' );
		delete_option( WBWFE_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwfe_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwfe' );
		wp_enqueue_script( 'wbwfe' );
		wp_enqueue_style( 'wbwfe-admin', WBWFE_URL . 'assets/admin.css', array(), WBWFE_VERSION );
		wp_enqueue_script( 'wbwfe-admin', WBWFE_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWFE_VERSION, true );
		wp_localize_script(
			'wbwfe-admin',
			'WBWFE_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-fuel-vs-ev-savings' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWFE_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwfe_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwfe_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwfe_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: EV and main colour, fuel car, background, text. The first two stay apart for colour-blind visitors. */
	private static function presets() {
		return array(
			__( 'Volt Violet', 'wbw-fuel-vs-ev-savings' )   => array( '#6d28d9', '#d97706', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-fuel-vs-ev-savings' ) => array( '#1d4ed8', '#d97706', '#ffffff', '#111827' ),
			__( 'Eco Green', 'wbw-fuel-vs-ev-savings' )     => array( '#047857', '#7c3aed', '#ffffff', '#111827' ),
			__( 'Berry', 'wbw-fuel-vs-ev-savings' )         => array( '#be185d', '#0284c7', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-fuel-vs-ev-savings' )   => array( '#0891b2', '#d97706', '#0f172a', '#f1f5f9' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o     = WBWFE_Core::options();
		$all   = WBWFE_Core::currencies();
		$names = array();
		foreach ( $all as $code => $c ) {
			$names[ $code ] = $code . ' – ' . $c[0] . ' (' . trim( $c[1] ) . ')';
		}
		$tabs = array(
			'start'    => __( 'Starting values', 'wbw-fuel-vs-ev-savings' ),
			'currency' => __( 'Currency', 'wbw-fuel-vs-ev-savings' ),
			'display'  => __( 'Display', 'wbw-fuel-vs-ev-savings' ),
			'colours'  => __( 'Colours', 'wbw-fuel-vs-ev-savings' ),
			'data'     => __( 'Reset and data', 'wbw-fuel-vs-ev-savings' ),
			'how-to'   => __( 'How to Use', 'wbw-fuel-vs-ev-savings' ),
		);
		?>
		<div class="wrap wbwfe-admin">
			<hr class="wp-header-end">
			<div class="wbwfe-hero">
				<div class="wbwfe-logo">WBW</div>
				<div class="wbwfe-hero-t">
					<h1><?php esc_html_e( 'WBW Fuel vs EV Savings Calculator', 'wbw-fuel-vs-ev-savings' ); ?> <span class="wbwfe-ver">v<?php echo esc_html( WBWFE_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Let visitors compare a petrol or diesel car with an electric car.', 'wbw-fuel-vs-ev-savings' ); ?></p>
				</div>
				<a class="wbwfe-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-fuel-vs-ev-savings' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwfe_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-fuel-vs-ev-savings' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwfe-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-fuel-vs-ev-savings' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwfe-body">
				<div class="wbwfe-main">
				<form method="post" action="options.php" id="wbwfe-form">
					<?php settings_fields( 'wbwfe_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change every value.', 'wbw-fuel-vs-ev-savings' ); ?></p>
						<p><strong><?php esc_html_e( 'The prices included are examples. Enter the prices in your area.', 'wbw-fuel-vs-ev-savings' ); ?></strong></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'distance', __( 'Distance per year', 'wbw-fuel-vs-ev-savings' ) );
							self::input( $o, 'distance' );
							self::select( $o, 'distance_unit', WBWFE_Core::distance_units(), __( 'Distance unit', 'wbw-fuel-vs-ev-savings' ) );
							echo '</td></tr>';
							self::row( 'years', __( 'Compare over', 'wbw-fuel-vs-ev-savings' ) );
							self::input( $o, 'years', __( 'years (1 to 30)', 'wbw-fuel-vs-ev-savings' ) );
							echo '</td></tr>';
							self::row( 'economy', __( 'Fuel car: fuel economy', 'wbw-fuel-vs-ev-savings' ) );
							self::input( $o, 'economy' );
							self::select( $o, 'economy_unit', WBWFE_Core::economy_units(), __( 'Fuel economy unit', 'wbw-fuel-vs-ev-savings' ) );
							echo '</td></tr>';
							self::row( 'fuel_price', __( 'Fuel car: fuel price', 'wbw-fuel-vs-ev-savings' ) );
							self::input( $o, 'fuel_price' );
							self::select( $o, 'price_unit', WBWFE_Core::price_units(), __( 'Fuel price unit', 'wbw-fuel-vs-ev-savings' ) );
							echo '</td></tr>';
							self::row( 'fuel_maintenance', __( 'Fuel car: maintenance per year', 'wbw-fuel-vs-ev-savings' ) );
							self::input( $o, 'fuel_maintenance' );
							echo '</td></tr>';
							self::row( 'consumption', __( 'EV: energy use', 'wbw-fuel-vs-ev-savings' ) );
							self::input( $o, 'consumption' );
							self::select( $o, 'consumption_unit', WBWFE_Core::consumption_units(), __( 'Energy use unit', 'wbw-fuel-vs-ev-savings' ) );
							echo '<p class="description">' . esc_html__( 'Add about 10% to the car’s own reading to include charging losses.', 'wbw-fuel-vs-ev-savings' ) . '</p></td></tr>';
							self::row( 'electricity_price', __( 'EV: electricity price per kWh', 'wbw-fuel-vs-ev-savings' ) );
							self::input( $o, 'electricity_price' );
							echo '</td></tr>';
							self::row( 'ev_maintenance', __( 'EV: maintenance per year', 'wbw-fuel-vs-ev-savings' ) );
							self::input( $o, 'ev_maintenance' );
							echo '</td></tr>';
							self::row( 'price_difference', __( 'EV price minus fuel car price', 'wbw-fuel-vs-ev-savings' ) );
							self::input( $o, 'price_difference' );
							echo '<p class="description">' . esc_html__( 'Below zero when the EV costs less, for example -2000.', 'wbw-fuel-vs-ev-savings' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="currency">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'currency', __( 'Default currency', 'wbw-fuel-vs-ev-savings' ) );
							self::select( $o, 'currency', $names );
							echo '<p class="description">' . esc_html__( 'BDT, INR, PKR and NPR use lakh / crore commas (12,50,000).', 'wbw-fuel-vs-ev-savings' ) . '</p></td></tr>';
							self::row( '', __( 'Visitor choice', 'wbw-fuel-vs-ev-savings' ) );
							self::check( $o, 'switcher', __( 'Let visitors pick a currency', 'wbw-fuel-vs-ev-savings' ) );
							echo '<p class="description">' . esc_html__( 'Only the symbol and number format change. Amounts are never converted.', 'wbw-fuel-vs-ev-savings' ) . '</p></td></tr>';
							self::row( '', __( 'Currencies to offer', 'wbw-fuel-vs-ev-savings' ) );
							echo '<fieldset class="wbwfe-checks"><legend class="screen-reader-text">' . esc_html__( 'Currencies to offer', 'wbw-fuel-vs-ev-savings' ) . '</legend>';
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
							self::row( 'title', __( 'Title', 'wbw-fuel-vs-ev-savings' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-fuel-vs-ev-savings' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-fuel-vs-ev-savings' ) );
							self::check( $o, 'chart', __( 'Chart of the total cost over time', 'wbw-fuel-vs-ev-savings' ) );
							self::check( $o, 'table', __( 'Savings table, year by year', 'wbw-fuel-vs-ev-savings' ) );
							self::check( $o, 'print', __( 'Print button', 'wbw-fuel-vs-ev-savings' ) );
							echo '</td></tr>';
							self::row( 'disclaimer', __( 'Note under the results', 'wbw-fuel-vs-ev-savings' ) );
							printf( '<textarea id="wbwfe_disclaimer" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'disclaimer' ) ), esc_textarea( $o['disclaimer'] ) );
							echo '<p class="description">' . esc_html__( 'Keep a note that results are estimates and say what they leave out.', 'wbw-fuel-vs-ev-savings' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwfe-presets"><strong><?php esc_html_e( 'Presets', 'wbw-fuel-vs-ev-savings' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'EV and main colour', 'wbw-fuel-vs-ev-savings' ), '--wbwfe-a' ),
								'fuel'       => array( __( 'Fuel car', 'wbw-fuel-vs-ev-savings' ), '--wbwfe-f' ),
								'background' => array( __( 'Background', 'wbw-fuel-vs-ev-savings' ), '--wbwfe-bg' ),
								'text'       => array( __( 'Text', 'wbw-fuel-vs-ev-savings' ), '--wbwfe-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwfe-color" id="wbwfe_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWFE_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwfe-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-fuel-vs-ev-savings' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-fuel-vs-ev-savings' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-fuel-vs-ev-savings' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The calculator never stores what visitors type.', 'wbw-fuel-vs-ev-savings' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-fuel-vs-ev-savings' ); ?></h2>
						<p><button type="submit" form="wbwfe-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-fuel-vs-ev-savings' ); ?></button></p>
					</section>

					<div class="wbwfe-save"><?php submit_button( __( 'Save changes', 'wbw-fuel-vs-ev-savings' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwfe-reset">
					<input type="hidden" name="action" value="wbwfe_reset">
					<?php wp_nonce_field( 'wbwfe_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwfe-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-fuel-vs-ev-savings' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-fuel-vs-ev-savings' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-fuel-vs-ev-savings' ); ?></p>
					<?php echo WBWFE_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set the starting values', 'wbw-fuel-vs-ev-savings' ), __( 'Enter typical cars and the fuel and electricity prices in your area. Visitors can change every value.', 'wbw-fuel-vs-ev-savings' ) ),
			array( __( 'Choose currency and colours', 'wbw-fuel-vs-ev-savings' ), __( 'Pick your currency, and one colour for each car. Both colours are used in the chart, so keep them easy to tell apart.', 'wbw-fuel-vs-ev-savings' ) ),
			array( __( 'Add it to a page', 'wbw-fuel-vs-ev-savings' ), __( 'Gutenberg: add the “WBW Fuel vs EV Savings Calculator” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-fuel-vs-ev-savings' ) ),
			array( __( 'Renew your key', 'wbw-fuel-vs-ev-savings' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the calculator is switched off; your settings are kept.', 'wbw-fuel-vs-ev-savings' ) ),
		);
		$atts  = array(
			'distance, distance_unit'          => __( 'Distance per year, in km or mi', 'wbw-fuel-vs-ev-savings' ),
			'years'                            => __( 'Years to compare, 1 to 30', 'wbw-fuel-vs-ev-savings' ),
			'economy, economy_unit'            => __( 'Fuel economy, in kml, l100, mpg_us or mpg_uk', 'wbw-fuel-vs-ev-savings' ),
			'fuel_price, price_unit'           => __( 'Fuel price per l, gal_us or gal_uk', 'wbw-fuel-vs-ev-savings' ),
			'consumption, consumption_unit'    => __( 'The EV’s energy use, in kwh100km, kmkwh, kwh100mi or mikwh', 'wbw-fuel-vs-ev-savings' ),
			'electricity_price'                => __( 'Electricity price per kWh', 'wbw-fuel-vs-ev-savings' ),
			'fuel_maintenance, ev_maintenance' => __( 'Maintenance per year for each car', 'wbw-fuel-vs-ev-savings' ),
			'price_difference'                 => __( 'EV price minus fuel car price; below zero when the EV costs less', 'wbw-fuel-vs-ev-savings' ),
			'currency'                         => __( 'Currency code, for example BDT', 'wbw-fuel-vs-ev-savings' ),
			'title'                            => __( 'Your own title, or none to hide it', 'wbw-fuel-vs-ev-savings' ),
			'switcher, chart, table, print'    => __( 'yes or no', 'wbw-fuel-vs-ev-savings' ),
		);
		echo '<ol class="wbwfe-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-fuel-vs-ev-savings' ) . '</h2>';
		echo '<pre>[wbw_fuel_vs_ev_savings]</pre>';
		echo '<pre>[wbw_fuel_vs_ev_savings distance="12000" distance_unit="mi" economy="32" economy_unit="mpg_us" fuel_price="3.4" price_unit="gal_us" consumption="3.5" consumption_unit="mikwh" price_difference="6000" years="10"]</pre>';
		echo '<pre>[wbw_fuel_vs_ev_savings distance="18000" economy="12" fuel_price="125" electricity_price="12" fuel_maintenance="40000" ev_maintenance="25000" price_difference="800000" currency="BDT" switcher="no"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-fuel-vs-ev-savings' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-fuel-vs-ev-savings' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the results are worked out', 'wbw-fuel-vs-ev-savings' ) . '</h2>';
		echo '<p>' . esc_html__( 'Fuel per year = distance ÷ fuel economy × fuel price. Electricity per year = distance × energy use × price per kWh. Running cost = energy + maintenance. Break-even = price difference ÷ running cost saved per year. Prices stay the same for the whole period.', 'wbw-fuel-vs-ev-savings' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-fuel-vs-ev-savings-plugin/">' . esc_html__( 'Full tutorial', 'wbw-fuel-vs-ev-savings' ) . '</a></p>';
	}
}
