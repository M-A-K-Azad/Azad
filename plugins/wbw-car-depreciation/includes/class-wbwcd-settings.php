<?php
/**
 * Settings → Car Depreciation: starting values, currency, display, colours, data and How to Use.
 *
 * @package WBWCarDepreciation
 */

defined( 'ABSPATH' ) || exit;

class WBWCD_Settings {

	const PAGE = 'wbw-car-depreciation';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwcd_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWCD_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Car Depreciation Calculator', 'wbw-car-depreciation' ), __( 'Car Depreciation', 'wbw-car-depreciation' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-car-depreciation' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwcd_group',
			WBWCD_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWCD_Core::defaults();
		$all = WBWCD_Core::currencies();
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
			'price'         => $num( 'price', 0.01, 1e12 ),
			'age'           => $num( 'age', 0, WBWCD_Core::MAX_AGE ),
			'years'         => (int) $num( 'years', 1, WBWCD_Core::MAX_YEARS ),
			'method'        => $pick( 'method', array_keys( WBWCD_Core::methods() ) ),
			'rate_mode'     => $pick( 'rate_mode', array_keys( WBWCD_Core::rate_modes() ) ),
			'rate'          => $num( 'rate', 0, 100 ),
			'distance'      => $num( 'distance', 0, 1e7 ),
			'distance_unit' => $pick( 'distance_unit', array_keys( WBWCD_Core::distance_units() ) ),
			'currency'      => $pick( 'currency', array_keys( $all ) ),
			'currencies'    => array_values( array_intersect( array_keys( $all ), isset( $in['currencies'] ) ? (array) $in['currencies'] : array() ) ),
		);
		for ( $i = 1; $i <= WBWCD_Core::RATES; $i++ ) {
			$out[ 'rate_' . $i ] = $num( 'rate_' . $i, 0, 100 );
		}
		foreach ( array( 'switcher', 'chart', 'table', 'print', 'delete_data' ) as $key ) {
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
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-car-depreciation' ), 403 );
		}
		check_admin_referer( 'wbwcd_reset' );
		delete_option( WBWCD_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwcd_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwcd' );
		wp_enqueue_script( 'wbwcd' );
		wp_enqueue_style( 'wbwcd-admin', WBWCD_URL . 'assets/admin.css', array(), WBWCD_VERSION );
		wp_enqueue_script( 'wbwcd-admin', WBWCD_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWCD_VERSION, true );
		wp_localize_script(
			'wbwcd-admin',
			'WBWCD_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-car-depreciation' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWCD_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwcd_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwcd_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwcd_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Burnt Orange', 'wbw-car-depreciation' )  => array( '#c2410c', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-car-depreciation' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Eco Green', 'wbw-car-depreciation' )     => array( '#047857', '#ffffff', '#111827' ),
			__( 'Berry', 'wbw-car-depreciation' )         => array( '#be185d', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-car-depreciation' )   => array( '#fb923c', '#0f172a', '#f1f5f9' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o     = WBWCD_Core::options();
		$all   = WBWCD_Core::currencies();
		$names = array();
		foreach ( $all as $code => $c ) {
			$names[ $code ] = $code . ' – ' . $c[0] . ' (' . trim( $c[1] ) . ')';
		}
		$tabs = array(
			'start'    => __( 'Starting values', 'wbw-car-depreciation' ),
			'currency' => __( 'Currency', 'wbw-car-depreciation' ),
			'display'  => __( 'Display', 'wbw-car-depreciation' ),
			'colours'  => __( 'Colours', 'wbw-car-depreciation' ),
			'data'     => __( 'Reset and data', 'wbw-car-depreciation' ),
			'how-to'   => __( 'How to Use', 'wbw-car-depreciation' ),
		);
		?>
		<div class="wrap wbwcd-admin">
			<hr class="wp-header-end">
			<div class="wbwcd-hero">
				<div class="wbwcd-logo">WBW</div>
				<div class="wbwcd-hero-t">
					<h1><?php esc_html_e( 'WBW Car Depreciation Calculator', 'wbw-car-depreciation' ); ?> <span class="wbwcd-ver">v<?php echo esc_html( WBWCD_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Show visitors how much value a car loses each year.', 'wbw-car-depreciation' ); ?></p>
				</div>
				<a class="wbwcd-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-car-depreciation' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwcd_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-car-depreciation' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwcd-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-car-depreciation' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwcd-body">
				<div class="wbwcd-main">
				<form method="post" action="options.php" id="wbwcd-form">
					<?php settings_fields( 'wbwcd_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change every value.', 'wbw-car-depreciation' ); ?></p>
						<p><strong><?php esc_html_e( 'The price and rates included are examples. Enter values that fit the cars in your area.', 'wbw-car-depreciation' ); ?></strong></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'price', __( 'Purchase price when new', 'wbw-car-depreciation' ) );
							self::input( $o, 'price' );
							echo '</td></tr>';
							self::row( 'age', __( 'Age of the car', 'wbw-car-depreciation' ) );
							self::input( $o, 'age', __( 'years', 'wbw-car-depreciation' ) );
							echo '</td></tr>';
							self::row( 'years', __( 'Years to keep it', 'wbw-car-depreciation' ) );
							self::input( $o, 'years', __( 'years (1 to 30)', 'wbw-car-depreciation' ) );
							echo '</td></tr>';
							self::row( 'method', __( 'Method', 'wbw-car-depreciation' ) );
							self::select( $o, 'method', WBWCD_Core::methods() );
							echo '</td></tr>';
							self::row( 'rate_mode', __( 'Depreciation rate', 'wbw-car-depreciation' ) );
							self::select( $o, 'rate_mode', WBWCD_Core::rate_modes() );
							echo '</td></tr>';
							self::row( 'rate', __( 'One rate', 'wbw-car-depreciation' ) );
							self::input( $o, 'rate', __( '% per year', 'wbw-car-depreciation' ) );
							echo '</td></tr>';
							self::row( '', __( 'Rate for each year', 'wbw-car-depreciation' ) );
							echo '<fieldset class="wbwcd-rate-list"><legend class="screen-reader-text">' . esc_html__( 'Rate for each year', 'wbw-car-depreciation' ) . '</legend>';
							for ( $i = 1; $i <= WBWCD_Core::RATES; $i++ ) {
								/* translators: %d: year number */
								echo '<label for="wbwcd_rate_' . (int) $i . '"><span>' . esc_html( $i < WBWCD_Core::RATES ? sprintf( __( 'Year %d', 'wbw-car-depreciation' ), $i ) : __( 'Later years', 'wbw-car-depreciation' ) ) . '</span>';
								self::input( $o, 'rate_' . $i, '%' );
								echo '</label>';
							}
							echo '</fieldset></td></tr>';
							self::row( 'distance', __( 'Distance per year', 'wbw-car-depreciation' ) );
							self::input( $o, 'distance' );
							self::select( $o, 'distance_unit', WBWCD_Core::distance_units(), __( 'Distance unit', 'wbw-car-depreciation' ) );
							echo '<p class="description">' . esc_html__( 'Used only for the value lost per km or mile. Enter 0 to start with an empty field.', 'wbw-car-depreciation' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="currency">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'currency', __( 'Default currency', 'wbw-car-depreciation' ) );
							self::select( $o, 'currency', $names );
							echo '<p class="description">' . esc_html__( 'BDT, INR, PKR and NPR use lakh / crore commas (12,50,000).', 'wbw-car-depreciation' ) . '</p></td></tr>';
							self::row( '', __( 'Visitor choice', 'wbw-car-depreciation' ) );
							self::check( $o, 'switcher', __( 'Let visitors pick a currency', 'wbw-car-depreciation' ) );
							echo '<p class="description">' . esc_html__( 'Only the symbol and number format change. Amounts are never converted.', 'wbw-car-depreciation' ) . '</p></td></tr>';
							self::row( '', __( 'Currencies to offer', 'wbw-car-depreciation' ) );
							echo '<fieldset class="wbwcd-checks"><legend class="screen-reader-text">' . esc_html__( 'Currencies to offer', 'wbw-car-depreciation' ) . '</legend>';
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
							self::row( 'title', __( 'Title', 'wbw-car-depreciation' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-car-depreciation' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-car-depreciation' ) );
							self::check( $o, 'chart', __( 'Chart of the value over time', 'wbw-car-depreciation' ) );
							self::check( $o, 'table', __( 'Value table, year by year', 'wbw-car-depreciation' ) );
							self::check( $o, 'print', __( 'Print button', 'wbw-car-depreciation' ) );
							echo '</td></tr>';
							self::row( 'disclaimer', __( 'Note under the results', 'wbw-car-depreciation' ) );
							printf( '<textarea id="wbwcd_disclaimer" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'disclaimer' ) ), esc_textarea( $o['disclaimer'] ) );
							echo '<p class="description">' . esc_html__( 'Keep a note that results are estimates, not market valuations.', 'wbw-car-depreciation' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwcd-presets"><strong><?php esc_html_e( 'Presets', 'wbw-car-depreciation' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-car-depreciation' ), '--wbwcd-a' ),
								'background' => array( __( 'Background', 'wbw-car-depreciation' ), '--wbwcd-bg' ),
								'text'       => array( __( 'Text', 'wbw-car-depreciation' ), '--wbwcd-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwcd-color" id="wbwcd_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWCD_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwcd-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-car-depreciation' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-car-depreciation' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-car-depreciation' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The calculator never stores what visitors type.', 'wbw-car-depreciation' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-car-depreciation' ); ?></h2>
						<p><button type="submit" form="wbwcd-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-car-depreciation' ); ?></button></p>
					</section>

					<div class="wbwcd-save"><?php submit_button( __( 'Save changes', 'wbw-car-depreciation' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwcd-reset">
					<input type="hidden" name="action" value="wbwcd_reset">
					<?php wp_nonce_field( 'wbwcd_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwcd-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-car-depreciation' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-car-depreciation' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-car-depreciation' ); ?></p>
					<?php echo WBWCD_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set the starting values', 'wbw-car-depreciation' ), __( 'Enter a typical car and the depreciation rates you want to show. Visitors can change every value.', 'wbw-car-depreciation' ) ),
			array( __( 'Choose currency and colours', 'wbw-car-depreciation' ), __( 'Pick your currency and a colour that matches your brand.', 'wbw-car-depreciation' ) ),
			array( __( 'Add it to a page', 'wbw-car-depreciation' ), __( 'Gutenberg: add the “WBW Car Depreciation Calculator” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-car-depreciation' ) ),
			array( __( 'Renew your key', 'wbw-car-depreciation' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the calculator is switched off; your settings are kept.', 'wbw-car-depreciation' ) ),
		);
		$atts  = array(
			'price'                         => __( 'Purchase price when new', 'wbw-car-depreciation' ),
			'age'                           => __( 'Age of the car in years, 0 to 60', 'wbw-car-depreciation' ),
			'current_value'                 => __( 'Current value, if known. The forecast starts from it.', 'wbw-car-depreciation' ),
			'years'                         => __( 'Years to keep the car, 1 to 30', 'wbw-car-depreciation' ),
			'method'                        => __( 'declining or straight', 'wbw-car-depreciation' ),
			'rate'                          => __( 'One rate for every year, in %', 'wbw-car-depreciation' ),
			'rates'                         => __( 'A rate for each year, for example 20,15,15,10. The last one is used for all later years.', 'wbw-car-depreciation' ),
			'distance, distance_unit'       => __( 'Distance per year, in km or mi', 'wbw-car-depreciation' ),
			'currency'                      => __( 'Currency code, for example BDT', 'wbw-car-depreciation' ),
			'title'                         => __( 'Your own title, or none to hide it', 'wbw-car-depreciation' ),
			'switcher, chart, table, print' => __( 'yes or no', 'wbw-car-depreciation' ),
		);
		echo '<ol class="wbwcd-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-car-depreciation' ) . '</h2>';
		echo '<pre>[wbw_car_depreciation]</pre>';
		echo '<pre>[wbw_car_depreciation price="32000" age="2" current_value="24500" years="4" rate="14"]</pre>';
		echo '<pre>[wbw_car_depreciation price="3500000" age="1" rates="18,14,12,10,10,8" distance="12000" currency="BDT" switcher="no"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-car-depreciation' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-car-depreciation' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the results are worked out', 'wbw-car-depreciation' ) . '</h2>';
		echo '<p>' . esc_html__( 'Declining balance: each year the car loses a percentage of its value at the start of that year. Straight line: each year it loses the same percentage of the purchase price, until the value reaches zero. A part of a year counts in proportion. If a current value is entered, the forecast starts from that value.', 'wbw-car-depreciation' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-car-depreciation-plugin/">' . esc_html__( 'Full tutorial', 'wbw-car-depreciation' ) . '</a></p>';
	}
}
