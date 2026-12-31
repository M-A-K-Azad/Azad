<?php
/**
 * Settings → Fuel Cost Calculator: starting values, fuels, currency, display, colours, data and How to Use.
 *
 * @package WBWFuelCost
 */

defined( 'ABSPATH' ) || exit;

class WBWFC_Settings {

	const PAGE = 'wbw-fuel-cost-calculator';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwfc_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWFC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Fuel Cost Calculator', 'wbw-fuel-cost-calculator' ), __( 'Fuel Cost Calculator', 'wbw-fuel-cost-calculator' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-fuel-cost-calculator' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwfc_group',
			WBWFC_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWFC_Core::defaults();
		$all = WBWFC_Core::currencies();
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
			'distance'      => $num( 'distance', 0.1, 1e6 ),
			'period'        => $pick( 'period', array_keys( WBWFC_Core::periods() ) ),
			'distance_unit' => $pick( 'distance_unit', array( 'km', 'mi' ) ),
			'days'          => (int) $num( 'days', 1, 7 ),
			'economy_unit'  => $pick( 'economy_unit', array_keys( WBWFC_Core::economy_units() ) ),
			'price_unit'    => $pick( 'price_unit', array_keys( WBWFC_Core::price_units() ) ),
			'currency'      => $pick( 'currency', array_keys( $all ) ),
			'currencies'    => array_values( array_intersect( array_keys( $all ), isset( $in['currencies'] ) ? (array) $in['currencies'] : array() ) ),
			'fuels'         => self::sanitize_fuels( isset( $in['fuels'] ) ? $in['fuels'] : array() ),
		);
		foreach ( array( 'switcher', 'table', 'print', 'delete_data' ) as $key ) {
			$out[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
		}
		foreach ( array( 'accent', 'background', 'text' ) as $key ) {
			$c           = isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
			$out[ $key ] = $c ? $c : $d[ $key ];
		}
		return $out;
	}

	/** Rows without a name, price or economy are left out. No usable row: the original fuels. */
	private static function sanitize_fuels( $rows ) {
		$out = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( ! is_array( $row ) || count( $out ) >= WBWFC_Core::MAX_FUELS ) {
				continue;
			}
			$get     = static function ( $key ) use ( $row ) {
				return isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? (string) $row[ $key ] : '';
			};
			$name    = sanitize_text_field( $get( 'name' ) );
			$price   = str_replace( array( ',', ' ' ), '', $get( 'price' ) );
			$economy = str_replace( array( ',', ' ' ), '', $get( 'economy' ) );
			if ( '' === $name || ! is_numeric( $price ) || ! is_numeric( $economy ) || $price <= 0 || $economy <= 0 ) {
				continue;
			}
			$out[] = array(
				'name'    => $name,
				'kind'    => array_key_exists( $get( 'kind' ), WBWFC_Core::kinds() ) ? $get( 'kind' ) : 'liquid',
				'price'   => min( 1e9, max( 0.0001, round( (float) $price, 4 ) ) ),
				'economy' => min( 1e6, max( 0.01, round( (float) $economy, 4 ) ) ),
			);
		}
		return $out ? $out : WBWFC_Core::defaults()['fuels'];
	}

	/** Back to the original settings. */
	public static function reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-fuel-cost-calculator' ), 403 );
		}
		check_admin_referer( 'wbwfc_reset' );
		delete_option( WBWFC_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwfc_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwfc' );
		wp_enqueue_script( 'wbwfc' );
		wp_enqueue_style( 'wbwfc-admin', WBWFC_URL . 'assets/admin.css', array(), WBWFC_VERSION );
		wp_enqueue_script( 'wbwfc-admin', WBWFC_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWFC_VERSION, true );
		wp_localize_script(
			'wbwfc-admin',
			'WBWFC_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-fuel-cost-calculator' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWFC_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwfc_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwfc_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwfc_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Eco Green', 'wbw-fuel-cost-calculator' )     => array( '#047857', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-fuel-cost-calculator' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Pump Red', 'wbw-fuel-cost-calculator' )      => array( '#b91c1c', '#ffffff', '#1f1414' ),
			__( 'Night Drive', 'wbw-fuel-cost-calculator' )   => array( '#fbbf24', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-fuel-cost-calculator' )       => array( '#1f2937', '#f8fafc', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o     = WBWFC_Core::options();
		$all   = WBWFC_Core::currencies();
		$names = array();
		foreach ( $all as $code => $c ) {
			$names[ $code ] = $code . ' – ' . $c[0] . ' (' . trim( $c[1] ) . ')';
		}
		$tabs = array(
			'start'    => __( 'Starting values', 'wbw-fuel-cost-calculator' ),
			'fuels'    => __( 'Fuel types', 'wbw-fuel-cost-calculator' ),
			'currency' => __( 'Currency', 'wbw-fuel-cost-calculator' ),
			'display'  => __( 'Display', 'wbw-fuel-cost-calculator' ),
			'colours'  => __( 'Colours', 'wbw-fuel-cost-calculator' ),
			'data'     => __( 'Reset and data', 'wbw-fuel-cost-calculator' ),
			'how-to'   => __( 'How to Use', 'wbw-fuel-cost-calculator' ),
		);
		?>
		<div class="wrap wbwfc-admin">
			<hr class="wp-header-end">
			<div class="wbwfc-hero">
				<div class="wbwfc-logo">WBW</div>
				<div class="wbwfc-hero-t">
					<h1><?php esc_html_e( 'WBW Fuel Cost Calculator', 'wbw-fuel-cost-calculator' ); ?> <span class="wbwfc-ver">v<?php echo esc_html( WBWFC_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Show drivers what their fuel costs each day, week, month and year.', 'wbw-fuel-cost-calculator' ); ?></p>
				</div>
				<a class="wbwfc-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-fuel-cost-calculator' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwfc_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-fuel-cost-calculator' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwfc-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-fuel-cost-calculator' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwfc-body">
				<div class="wbwfc-main">
				<form method="post" action="options.php" id="wbwfc-form">
					<?php settings_fields( 'wbwfc_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change every value.', 'wbw-fuel-cost-calculator' ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'distance', __( 'Driving distance', 'wbw-fuel-cost-calculator' ) );
							self::input( $o, 'distance' );
							self::select(
								$o,
								'distance_unit',
								array(
									'km' => __( 'km', 'wbw-fuel-cost-calculator' ),
									'mi' => __( 'miles', 'wbw-fuel-cost-calculator' ),
								),
								__( 'Distance unit', 'wbw-fuel-cost-calculator' )
							);
							echo ' ';
							self::select( $o, 'period', WBWFC_Core::periods(), __( 'This distance is', 'wbw-fuel-cost-calculator' ) );
							echo '</td></tr>';
							self::row( 'days', __( 'Driving days a week', 'wbw-fuel-cost-calculator' ) );
							self::select( $o, 'days', array_combine( range( 1, 7 ), range( 1, 7 ) ) );
							echo '</td></tr>';
							self::row( 'economy_unit', __( 'Fuel economy unit', 'wbw-fuel-cost-calculator' ) );
							self::select( $o, 'economy_unit', WBWFC_Core::economy_units() );
							echo '</td></tr>';
							self::row( 'price_unit', __( 'Liquid fuel is priced per', 'wbw-fuel-cost-calculator' ) );
							self::select( $o, 'price_unit', WBWFC_Core::price_units() );
							echo '<p class="description">' . esc_html__( 'If you change a unit, also check the prices and economy on the Fuel types tab.', 'wbw-fuel-cost-calculator' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="fuels">
						<p><strong><?php esc_html_e( 'These are example prices. Enter the prices in your area.', 'wbw-fuel-cost-calculator' ); ?></strong>
						<?php
						$e_units = WBWFC_Core::economy_units();
						$p_units = WBWFC_Core::price_units();
						/* translators: 1: price unit, 2: fuel economy unit */
						printf( esc_html__( 'Liquid fuels: price per %1$s, economy in %2$s.', 'wbw-fuel-cost-calculator' ), esc_html( $p_units[ $o['price_unit'] ] ), esc_html( $e_units[ $o['economy_unit'] ] ) );
						$gas = array(
							'kml'  => __( 'km per kg or m³', 'wbw-fuel-cost-calculator' ),
							'l100' => __( 'kg or m³ per 100 km', 'wbw-fuel-cost-calculator' ),
						);
						/* translators: %s: gas economy unit, for example km per kg or m³ */
						echo ' ' . esc_html( sprintf( __( 'Gas fuels such as CNG: price per kg or m³, economy in %s.', 'wbw-fuel-cost-calculator' ), isset( $gas[ $o['economy_unit'] ] ) ? $gas[ $o['economy_unit'] ] : __( 'miles per kg or m³', 'wbw-fuel-cost-calculator' ) ) );
						?>
						</p>
						<table class="widefat striped wbwfc-fuels">
							<thead><tr><th scope="col"><?php esc_html_e( 'Name', 'wbw-fuel-cost-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Sold by', 'wbw-fuel-cost-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Price', 'wbw-fuel-cost-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Typical economy', 'wbw-fuel-cost-calculator' ); ?></th></tr></thead>
							<tbody>
							<?php
							$fuels = array_values( $o['fuels'] );
							for ( $i = 0; $i < WBWFC_Core::MAX_FUELS; $i++ ) {
								$fuel = isset( $fuels[ $i ] ) ? $fuels[ $i ] : array_fill_keys( array( 'name', 'kind', 'price', 'economy' ), '' );
								$cell = static function ( $key, $label ) use ( $i, $fuel ) {
									printf( '<td><input type="text" name="%1$s[%2$d][%3$s]" value="%4$s" aria-label="%5$s"></td>', esc_attr( self::name( 'fuels' ) ), (int) $i, esc_attr( $key ), esc_attr( (string) $fuel[ $key ] ), esc_attr( $label . ' ' . ( $i + 1 ) ) );
								};
								echo '<tr>';
								$cell( 'name', __( 'Name', 'wbw-fuel-cost-calculator' ) );
								printf( '<td><select name="%1$s[%2$d][kind]" aria-label="%3$s">', esc_attr( self::name( 'fuels' ) ), (int) $i, esc_attr( __( 'Sold by', 'wbw-fuel-cost-calculator' ) . ' ' . ( $i + 1 ) ) );
								foreach ( WBWFC_Core::kinds() as $kind => $label ) {
									printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $kind ), selected( $fuel['kind'], $kind, false ), esc_html( $label ) );
								}
								echo '</select></td>';
								$cell( 'price', __( 'Price', 'wbw-fuel-cost-calculator' ) );
								$cell( 'economy', __( 'Typical economy', 'wbw-fuel-cost-calculator' ) );
								echo '</tr>';
							}
							?>
							</tbody>
						</table>
						<p class="description"><?php esc_html_e( 'The first fuel is shown first. Clear a name to remove that fuel.', 'wbw-fuel-cost-calculator' ); ?></p>
					</section>

					<section data-panel="currency">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'currency', __( 'Default currency', 'wbw-fuel-cost-calculator' ) );
							self::select( $o, 'currency', $names );
							echo '<p class="description">' . esc_html__( 'BDT, INR, PKR and NPR use lakh / crore commas (12,50,000).', 'wbw-fuel-cost-calculator' ) . '</p></td></tr>';
							self::row( '', __( 'Visitor choice', 'wbw-fuel-cost-calculator' ) );
							self::check( $o, 'switcher', __( 'Let visitors pick a currency', 'wbw-fuel-cost-calculator' ) );
							echo '<p class="description">' . esc_html__( 'Only the symbol and number format change. Amounts are never converted.', 'wbw-fuel-cost-calculator' ) . '</p></td></tr>';
							self::row( '', __( 'Currencies to offer', 'wbw-fuel-cost-calculator' ) );
							echo '<fieldset class="wbwfc-checks"><legend class="screen-reader-text">' . esc_html__( 'Currencies to offer', 'wbw-fuel-cost-calculator' ) . '</legend>';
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
							self::row( 'title', __( 'Title', 'wbw-fuel-cost-calculator' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-fuel-cost-calculator' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-fuel-cost-calculator' ) );
							self::check( $o, 'table', __( 'Table with distance, fuel and cost per day, week, month and year', 'wbw-fuel-cost-calculator' ) );
							self::check( $o, 'print', __( 'Print button', 'wbw-fuel-cost-calculator' ) );
							echo '</td></tr>';
							self::row( 'disclaimer', __( 'Note under the results', 'wbw-fuel-cost-calculator' ) );
							printf( '<textarea id="wbwfc_disclaimer" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'disclaimer' ) ), esc_textarea( $o['disclaimer'] ) );
							echo '<p class="description">' . esc_html__( 'Keep a note that results are estimates.', 'wbw-fuel-cost-calculator' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwfc-presets"><strong><?php esc_html_e( 'Presets', 'wbw-fuel-cost-calculator' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-fuel-cost-calculator' ), '--wbwfc-a' ),
								'background' => array( __( 'Background', 'wbw-fuel-cost-calculator' ), '--wbwfc-bg' ),
								'text'       => array( __( 'Text', 'wbw-fuel-cost-calculator' ), '--wbwfc-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwfc-color" id="wbwfc_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWFC_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwfc-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-fuel-cost-calculator' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-fuel-cost-calculator' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-fuel-cost-calculator' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The calculator never stores what visitors type.', 'wbw-fuel-cost-calculator' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-fuel-cost-calculator' ); ?></h2>
						<p><button type="submit" form="wbwfc-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-fuel-cost-calculator' ); ?></button></p>
					</section>

					<div class="wbwfc-save"><?php submit_button( __( 'Save changes', 'wbw-fuel-cost-calculator' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwfc-reset">
					<input type="hidden" name="action" value="wbwfc_reset">
					<?php wp_nonce_field( 'wbwfc_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwfc-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-fuel-cost-calculator' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-fuel-cost-calculator' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-fuel-cost-calculator' ); ?></p>
					<?php echo WBWFC_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set your fuels', 'wbw-fuel-cost-calculator' ), __( 'Enter the fuel prices in your area on the Fuel types tab. Add your own fuels, such as premium petrol.', 'wbw-fuel-cost-calculator' ) ),
			array( __( 'Choose units and currency', 'wbw-fuel-cost-calculator' ), __( 'km or miles, km/L, L/100 km or MPG, litres or gallons. Visitors can change the units.', 'wbw-fuel-cost-calculator' ) ),
			array( __( 'Add it to a page', 'wbw-fuel-cost-calculator' ), __( 'Gutenberg: add the “WBW Fuel Cost Calculator” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-fuel-cost-calculator' ) ),
			array( __( 'Renew your key', 'wbw-fuel-cost-calculator' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the calculator is switched off; your settings are kept.', 'wbw-fuel-cost-calculator' ) ),
		);
		$atts  = array(
			'distance, distance_unit' => __( 'Driving distance, in km or mi', 'wbw-fuel-cost-calculator' ),
			'period, days'            => __( 'day, week or month, and driving days a week (1 to 7)', 'wbw-fuel-cost-calculator' ),
			'fuel'                    => __( 'Name of one of your fuel types, for example Diesel', 'wbw-fuel-cost-calculator' ),
			'economy, economy_unit'   => __( 'Fuel economy, in kml, l100, mpg_us or mpg_uk', 'wbw-fuel-cost-calculator' ),
			'price, price_unit'       => __( 'Fuel price, per l, gal_us or gal_uk', 'wbw-fuel-cost-calculator' ),
			'currency'                => __( 'Currency code, for example BDT', 'wbw-fuel-cost-calculator' ),
			'title'                   => __( 'Your own title, or none to hide it', 'wbw-fuel-cost-calculator' ),
			'switcher, table, print'  => __( 'yes or no', 'wbw-fuel-cost-calculator' ),
		);
		echo '<ol class="wbwfc-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-fuel-cost-calculator' ) . '</h2>';
		echo '<pre>[wbw_fuel_cost_calculator]</pre>';
		echo '<pre>[wbw_fuel_cost_calculator distance="30" distance_unit="mi" economy="32" economy_unit="mpg_us" price="3.4" price_unit="gal_us"]</pre>';
		echo '<pre>[wbw_fuel_cost_calculator distance="1200" period="month" fuel="Diesel" economy="14" price="105" currency="BDT" switcher="no"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-fuel-cost-calculator' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-fuel-cost-calculator' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the cost is worked out', 'wbw-fuel-cost-calculator' ) . '</h2>';
		echo '<p>' . esc_html__( 'Fuel used = distance ÷ fuel economy. Cost = fuel used × fuel price. A year is 52 weeks or 12 months, and a month is one twelfth of a year.', 'wbw-fuel-cost-calculator' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-fuel-cost-calculator-plugin/">' . esc_html__( 'Full tutorial', 'wbw-fuel-cost-calculator' ) . '</a></p>';
	}
}
