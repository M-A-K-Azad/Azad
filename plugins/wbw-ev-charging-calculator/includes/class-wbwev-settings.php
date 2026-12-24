<?php
/**
 * Settings → EV Charging Cost Calculator: starting values, chargers, currency, display, colours, data and How to Use.
 *
 * @package WBWEVCharging
 */

defined( 'ABSPATH' ) || exit;

class WBWEV_Settings {

	const PAGE = 'wbw-ev-charging-calculator';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwev_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWEV_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW EV Charging Cost Calculator', 'wbw-ev-charging-calculator' ), __( 'EV Charging Calculator', 'wbw-ev-charging-calculator' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-ev-charging-calculator' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwev_group',
			WBWEV_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWEV_Core::defaults();
		$all = WBWEV_Core::currencies();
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
			'title'           => $text( 'title' ),
			'disclaimer'      => $text( 'disclaimer' ),
			'battery'          => $num( 'battery', 0.1, 1e5 ),
			'from'             => $num( 'from', 0, 99 ),
			'to'               => $num( 'to', 1, 100 ),
			'consumption'      => $num( 'consumption', 0.01, 1e4 ),
			'consumption_unit' => $pick( 'consumption_unit', array_keys( WBWEV_Core::consumption_units() ) ),
			'charger'          => (int) $num( 'charger', 1, WBWEV_Core::MAX_CHARGERS ),
			'currency'        => $pick( 'currency', array_keys( $all ) ),
			'currencies'      => array_values( array_intersect( array_keys( $all ), isset( $in['currencies'] ) ? (array) $in['currencies'] : array() ) ),
			'chargers'         => self::sanitize_chargers( isset( $in['chargers'] ) ? $in['chargers'] : array() ),
		);
		if ( $out['to'] <= $out['from'] ) {
			$out['from'] = $d['from'];
			$out['to']   = $d['to'];
		}
		$out['charger'] = min( count( $out['chargers'] ), $out['charger'] );
		foreach ( array( 'switcher', 'details', 'print', 'delete_data' ) as $key ) {
			$out[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
		}
		foreach ( array( 'accent', 'background', 'text' ) as $key ) {
			$c           = isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
			$out[ $key ] = $c ? $c : $d[ $key ];
		}
		return $out;
	}

	/** Rows without a name, price or efficiency are left out. Power is optional (0). No usable row: the original presets. */
	private static function sanitize_chargers( $rows ) {
		$out = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			if ( ! is_array( $row ) || count( $out ) >= WBWEV_Core::MAX_CHARGERS ) {
				continue;
			}
			$get  = static function ( $key ) use ( $row ) {
				return isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? (string) $row[ $key ] : '';
			};
			$num  = static function ( $key ) use ( $get ) {
				$v = str_replace( array( ',', ' ' ), '', $get( $key ) );
				return is_numeric( $v ) ? round( (float) $v, 4 ) : -1;
			};
			$name = sanitize_text_field( $get( 'name' ) );
			if ( '' === $name || $num( 'price' ) < 0 || $num( 'efficiency' ) <= 0 ) {
				continue;
			}
			$out[] = array(
				'name'       => $name,
				'price'      => min( 1e9, $num( 'price' ) ),
				'power'      => min( 1e5, max( 0, $num( 'power' ) ) ),
				'efficiency' => min( 100, max( 1, $num( 'efficiency' ) ) ),
			);
		}
		return $out ? $out : WBWEV_Core::defaults()['chargers'];
	}

	/** Back to the original settings. */
	public static function reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-ev-charging-calculator' ), 403 );
		}
		check_admin_referer( 'wbwev_reset' );
		delete_option( WBWEV_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwev_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwev' );
		wp_enqueue_script( 'wbwev' );
		wp_enqueue_style( 'wbwev-admin', WBWEV_URL . 'assets/admin.css', array(), WBWEV_VERSION );
		wp_enqueue_script( 'wbwev-admin', WBWEV_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWEV_VERSION, true );
		wp_localize_script(
			'wbwev-admin',
			'WBWEV_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-ev-charging-calculator' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWEV_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwev_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwev_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwev_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Electric Teal', 'wbw-ev-charging-calculator' ) => array( '#0e7490', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-ev-charging-calculator' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Eco Green', 'wbw-ev-charging-calculator' )     => array( '#047857', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-ev-charging-calculator' )   => array( '#22d3ee', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-ev-charging-calculator' )       => array( '#1f2937', '#f8fafc', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o     = WBWEV_Core::options();
		$all   = WBWEV_Core::currencies();
		$names = array();
		foreach ( $all as $code => $c ) {
			$names[ $code ] = $code . ' – ' . $c[0] . ' (' . trim( $c[1] ) . ')';
		}
		$tabs = array(
			'start'    => __( 'Starting values', 'wbw-ev-charging-calculator' ),
			'chargers' => __( 'Chargers and prices', 'wbw-ev-charging-calculator' ),
			'currency' => __( 'Currency', 'wbw-ev-charging-calculator' ),
			'display'  => __( 'Display', 'wbw-ev-charging-calculator' ),
			'colours'  => __( 'Colours', 'wbw-ev-charging-calculator' ),
			'data'     => __( 'Reset and data', 'wbw-ev-charging-calculator' ),
			'how-to'   => __( 'How to Use', 'wbw-ev-charging-calculator' ),
		);
		?>
		<div class="wrap wbwev-admin">
			<hr class="wp-header-end">
			<div class="wbwev-hero">
				<div class="wbwev-logo">WBW</div>
				<div class="wbwev-hero-t">
					<h1><?php esc_html_e( 'WBW EV Charging Cost Calculator', 'wbw-ev-charging-calculator' ); ?> <span class="wbwev-ver">v<?php echo esc_html( WBWEV_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Show EV drivers what a charge costs and how long it takes.', 'wbw-ev-charging-calculator' ); ?></p>
				</div>
				<a class="wbwev-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-ev-charging-calculator' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwev_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-ev-charging-calculator' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwev-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-ev-charging-calculator' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwev-body">
				<div class="wbwev-main">
				<form method="post" action="options.php" id="wbwev-form">
					<?php settings_fields( 'wbwev_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change every value.', 'wbw-ev-charging-calculator' ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'battery', __( 'Battery size', 'wbw-ev-charging-calculator' ) );
							self::input( $o, 'battery', 'kWh' );
							echo '</td></tr>';
							self::row( 'from', __( 'Battery now', 'wbw-ev-charging-calculator' ) );
							self::input( $o, 'from', '%' );
							echo '</td></tr>';
							self::row( 'to', __( 'Charge to', 'wbw-ev-charging-calculator' ) );
							self::input( $o, 'to', '%' );
							echo '</td></tr>';
							self::row( 'charger', __( 'Charger', 'wbw-ev-charging-calculator' ) );
							$chargers = array();
							foreach ( $o['chargers'] as $i => $charger ) {
								$chargers[ $i + 1 ] = $charger['name'];
							}
							self::select( $o, 'charger', $chargers );
							echo '</td></tr>';
							self::row( 'consumption', __( 'Car’s energy use', 'wbw-ev-charging-calculator' ) );
							self::input( $o, 'consumption' );
							self::select( $o, 'consumption_unit', WBWEV_Core::consumption_units(), __( 'Energy use unit', 'wbw-ev-charging-calculator' ) );
							echo '<p class="description">' . esc_html__( 'Used for the range added and the cost per 100 km or 100 miles. The unit decides between km and miles.', 'wbw-ev-charging-calculator' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="chargers">
						<p><strong><?php esc_html_e( 'These are example prices. Enter the prices in your area.', 'wbw-ev-charging-calculator' ); ?></strong> <?php esc_html_e( 'Visitors pick a charger and can still change its values.', 'wbw-ev-charging-calculator' ); ?></p>
						<table class="widefat striped wbwev-chargers">
							<thead><tr><th scope="col"><?php esc_html_e( 'Name', 'wbw-ev-charging-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Price per kWh', 'wbw-ev-charging-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Power (kW)', 'wbw-ev-charging-calculator' ); ?></th><th scope="col"><?php esc_html_e( 'Efficiency (%)', 'wbw-ev-charging-calculator' ); ?></th></tr></thead>
							<tbody>
							<?php
							$columns = array(
								'name'       => __( 'Name', 'wbw-ev-charging-calculator' ),
								'price'      => __( 'Price per kWh', 'wbw-ev-charging-calculator' ),
								'power'      => __( 'Power (kW)', 'wbw-ev-charging-calculator' ),
								'efficiency' => __( 'Efficiency (%)', 'wbw-ev-charging-calculator' ),
							);
							for ( $i = 0; $i < WBWEV_Core::MAX_CHARGERS; $i++ ) {
								echo '<tr>';
								foreach ( $columns as $key => $label ) {
									$value = isset( $o['chargers'][ $i ] ) ? $o['chargers'][ $i ][ $key ] : '';
									$value = 'power' === $key && ! $value ? '' : $value;
									printf( '<td><input type="text" name="%1$s[%2$d][%3$s]" value="%4$s" aria-label="%5$s"></td>', esc_attr( self::name( 'chargers' ) ), (int) $i, esc_attr( $key ), esc_attr( (string) $value ), esc_attr( $label . ' ' . ( $i + 1 ) ) );
								}
								echo '</tr>';
							}
							?>
							</tbody>
						</table>
						<p class="description"><?php esc_html_e( 'Clear a name to remove that charger. Price 0 means free charging. Without a power, no charging time is shown.', 'wbw-ev-charging-calculator' ); ?></p>
						<p class="description"><?php esc_html_e( 'Efficiency is the share of the electricity that reaches the battery, usually 85 to 95%.', 'wbw-ev-charging-calculator' ); ?></p>
					</section>

					<section data-panel="currency">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'currency', __( 'Default currency', 'wbw-ev-charging-calculator' ) );
							self::select( $o, 'currency', $names );
							echo '<p class="description">' . esc_html__( 'BDT, INR, PKR and NPR use lakh / crore commas (12,50,000).', 'wbw-ev-charging-calculator' ) . '</p></td></tr>';
							self::row( '', __( 'Visitor choice', 'wbw-ev-charging-calculator' ) );
							self::check( $o, 'switcher', __( 'Let visitors pick a currency', 'wbw-ev-charging-calculator' ) );
							echo '<p class="description">' . esc_html__( 'Only the symbol and number format change. Amounts are never converted.', 'wbw-ev-charging-calculator' ) . '</p></td></tr>';
							self::row( '', __( 'Currencies to offer', 'wbw-ev-charging-calculator' ) );
							echo '<fieldset class="wbwev-checks"><legend class="screen-reader-text">' . esc_html__( 'Currencies to offer', 'wbw-ev-charging-calculator' ) . '</legend>';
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
							self::row( 'title', __( 'Title', 'wbw-ev-charging-calculator' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-ev-charging-calculator' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-ev-charging-calculator' ) );
							self::check( $o, 'details', __( 'Details: energy needed, grid use, losses and charging time', 'wbw-ev-charging-calculator' ) );
							self::check( $o, 'print', __( 'Print button', 'wbw-ev-charging-calculator' ) );
							echo '</td></tr>';
							self::row( 'disclaimer', __( 'Note under the results', 'wbw-ev-charging-calculator' ) );
							printf( '<textarea id="wbwev_disclaimer" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'disclaimer' ) ), esc_textarea( $o['disclaimer'] ) );
							echo '<p class="description">' . esc_html__( 'Keep a note that losses, temperature and the vehicle change the result.', 'wbw-ev-charging-calculator' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwev-presets"><strong><?php esc_html_e( 'Presets', 'wbw-ev-charging-calculator' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-ev-charging-calculator' ), '--wbwev-a' ),
								'background' => array( __( 'Background', 'wbw-ev-charging-calculator' ), '--wbwev-bg' ),
								'text'       => array( __( 'Text', 'wbw-ev-charging-calculator' ), '--wbwev-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwev-color" id="wbwev_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWEV_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwev-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-ev-charging-calculator' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-ev-charging-calculator' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-ev-charging-calculator' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The calculator never stores what visitors type.', 'wbw-ev-charging-calculator' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-ev-charging-calculator' ); ?></h2>
						<p><button type="submit" form="wbwev-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-ev-charging-calculator' ); ?></button></p>
					</section>

					<div class="wbwev-save"><?php submit_button( __( 'Save changes', 'wbw-ev-charging-calculator' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwev-reset">
					<input type="hidden" name="action" value="wbwev_reset">
					<?php wp_nonce_field( 'wbwev_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwev-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-ev-charging-calculator' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-ev-charging-calculator' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-ev-charging-calculator' ); ?></p>
					<?php echo WBWEV_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set your chargers', 'wbw-ev-charging-calculator' ), __( 'Enter the electricity prices in your area on the Chargers and prices tab: home charging, public charging, or your own station.', 'wbw-ev-charging-calculator' ) ),
			array( __( 'Set the car and currency', 'wbw-ev-charging-calculator' ), __( 'Battery size, charge levels and energy use are what visitors see first. They can change every value.', 'wbw-ev-charging-calculator' ) ),
			array( __( 'Add it to a page', 'wbw-ev-charging-calculator' ), __( 'Gutenberg: add the “WBW EV Charging Cost Calculator” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-ev-charging-calculator' ) ),
			array( __( 'Renew your key', 'wbw-ev-charging-calculator' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the calculator is switched off; your settings are kept.', 'wbw-ev-charging-calculator' ) ),
		);
		$atts  = array(
			'battery'                       => __( 'Battery size in kWh', 'wbw-ev-charging-calculator' ),
			'from, to'                      => __( 'Battery level now and after charging, in percent', 'wbw-ev-charging-calculator' ),
			'charger'                       => __( 'Name of one of your chargers, for example Home wallbox', 'wbw-ev-charging-calculator' ),
			'price, power, efficiency'      => __( 'Price per kWh, power in kW and efficiency in percent, instead of the charger’s own', 'wbw-ev-charging-calculator' ),
			'duration'                      => __( 'Time available, in hours, for example 0.5', 'wbw-ev-charging-calculator' ),
			'consumption, consumption_unit' => __( 'The car’s energy use, in kwh100km, kmkwh, kwh100mi or mikwh', 'wbw-ev-charging-calculator' ),
			'currency'                      => __( 'Currency code, for example BDT', 'wbw-ev-charging-calculator' ),
			'title'                         => __( 'Your own title, or none to hide it', 'wbw-ev-charging-calculator' ),
			'switcher, details, print'      => __( 'yes or no', 'wbw-ev-charging-calculator' ),
		);
		echo '<ol class="wbwev-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-ev-charging-calculator' ) . '</h2>';
		echo '<pre>[wbw_ev_charging_calculator]</pre>';
		echo '<pre>[wbw_ev_charging_calculator battery="75" from="10" to="80" charger="Public fast charger (DC)" consumption="3.5" consumption_unit="mikwh"]</pre>';
		echo '<pre>[wbw_ev_charging_calculator battery="50" price="12" power="7" currency="BDT" switcher="no"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-ev-charging-calculator' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-ev-charging-calculator' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the results are worked out', 'wbw-ev-charging-calculator' ) . '</h2>';
		echo '<p>' . esc_html__( 'Energy needed = battery size × (charge to − battery now). Grid electricity = energy needed ÷ charging efficiency. Cost = grid electricity × price per kWh. Time = grid electricity ÷ charging power. The cost per 100 km or miles includes the charging losses.', 'wbw-ev-charging-calculator' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-ev-charging-calculator-plugin/">' . esc_html__( 'Full tutorial', 'wbw-ev-charging-calculator' ) . '</a></p>';
	}
}
