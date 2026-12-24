<?php
/**
 * Settings → Automotive Unit Converter: starting conversion, display, colours, data and How to Use.
 *
 * @package WBWAutoUnits
 */

defined( 'ABSPATH' ) || exit;

class WBWUC_Settings {

	const PAGE = 'wbw-auto-unit-converter';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwuc_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWUC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Automotive Unit Converter', 'wbw-auto-unit-converter' ), __( 'Automotive Unit Converter', 'wbw-auto-unit-converter' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-auto-unit-converter' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwuc_group',
			WBWUC_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in   = is_array( $in ) ? $in : array();
		$d    = WBWUC_Core::defaults();
		$text = static function ( $key ) use ( $in, $d ) {
			return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : $d[ $key ];
		};
		$now  = WBWUC_Core::options();
		$list = isset( $in['categories'] ) && is_array( $in['categories'] ) ? WBWUC_Core::only( array_filter( $in['categories'], 'is_string' ) ) : array();
		$pair = WBWUC_Core::pair( ...array_pad( explode( '>', $text( 'pair' ), 2 ), 2, '' ) );
		$pair = $pair ? $pair : WBWUC_Core::pair( ...explode( '>', $now['pair'] ) );
		$n    = WBWUC_Core::value( $text( 'value' ), $pair[1] );
		$dec  = $text( 'decimals' );
		$out  = array(
			'title'      => $text( 'title' ),
			'note'       => $text( 'note' ),
			'pair'       => $pair[1] . '>' . $pair[2],
			'value'      => null === $n ? $now['value'] : $n,
			'decimals'   => preg_match( '/^[0-6]$/D', $dec ) ? (int) $dec : $now['decimals'],
			'categories' => $list ? $list : $d['categories'],
		);
		if ( function_exists( 'add_settings_error' ) ) {
			if ( null === $n ) {
				add_settings_error( WBWUC_Core::OPTION, 'number', __( 'The value could not be used, so the earlier one was kept. Enter a number from 0 to 1,000,000,000. Only temperatures can be negative.', 'wbw-auto-unit-converter' ) );
			}
			if ( ! $list ) {
				add_settings_error( WBWUC_Core::OPTION, 'categories', __( 'No category was chosen, so all of them are shown.', 'wbw-auto-unit-converter' ) );
			} elseif ( ! in_array( $pair[0], $list, true ) ) {
				add_settings_error( WBWUC_Core::OPTION, 'pair', __( 'The starting conversion belongs to a category that is switched off. Visitors see the first category that is on.', 'wbw-auto-unit-converter' ), 'warning' );
			}
		}
		foreach ( array( 'precision', 'table', 'delete_data' ) as $key ) {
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
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-auto-unit-converter' ), 403 );
		}
		check_admin_referer( 'wbwuc_reset' );
		delete_option( WBWUC_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwuc_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwuc' );
		wp_enqueue_script( 'wbwuc' );
		wp_enqueue_style( 'wbwuc-admin', WBWUC_URL . 'assets/admin.css', array(), WBWUC_VERSION );
		wp_enqueue_script( 'wbwuc-admin', WBWUC_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWUC_VERSION, true );
		wp_localize_script(
			'wbwuc-admin',
			'WBWUC_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-auto-unit-converter' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWUC_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwuc_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwuc_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwuc_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Workshop Copper', 'wbw-auto-unit-converter' ) => array( '#b45309', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-auto-unit-converter' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Eco Green', 'wbw-auto-unit-converter' )     => array( '#047857', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-auto-unit-converter' )   => array( '#22d3ee', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-auto-unit-converter' )       => array( '#1f2937', '#f8fafc', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = WBWUC_Core::options();
		$tabs = array(
			'start'   => __( 'Starting conversion', 'wbw-auto-unit-converter' ),
			'display' => __( 'Display', 'wbw-auto-unit-converter' ),
			'colours' => __( 'Colours', 'wbw-auto-unit-converter' ),
			'data'    => __( 'Reset and data', 'wbw-auto-unit-converter' ),
			'how-to'  => __( 'How to Use', 'wbw-auto-unit-converter' ),
		);
		?>
		<div class="wrap wbwuc-admin">
			<hr class="wp-header-end">
			<div class="wbwuc-hero">
				<div class="wbwuc-logo">WBW</div>
				<div class="wbwuc-hero-t">
					<h1><?php esc_html_e( 'WBW Automotive Unit Converter', 'wbw-auto-unit-converter' ); ?> <span class="wbwuc-ver">v<?php echo esc_html( WBWUC_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Pressure, torque, power, distance, volume, weight, length and temperature.', 'wbw-auto-unit-converter' ); ?></p>
				</div>
				<a class="wbwuc-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-auto-unit-converter' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwuc_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-auto-unit-converter' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwuc-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-auto-unit-converter' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwuc-body">
				<div class="wbwuc-main">
				<form method="post" action="options.php" id="wbwuc-form">
					<?php settings_fields( 'wbwuc_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change it.', 'wbw-auto-unit-converter' ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'value', __( 'Value', 'wbw-auto-unit-converter' ) );
							self::input( $o, 'value', '', '' );
							echo '</td></tr>';
							self::row( 'pair', __( 'Conversion', 'wbw-auto-unit-converter' ) );
							printf( '<select id="wbwuc_pair" name="%s">', esc_attr( self::name( 'pair' ) ) );
							foreach ( WBWUC_Core::pairs() as $group => $pairs ) {
								printf( '<optgroup label="%s">', esc_attr( $group ) );
								foreach ( $pairs as $value => $label ) {
									printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o['pair'], $value, false ), esc_html( $label ) );
								}
								echo '</optgroup>';
							}
							echo '</select></td></tr>';
							self::row( 'decimals', __( 'Decimals', 'wbw-auto-unit-converter' ) );
							self::select( $o, 'decimals', range( 0, WBWUC_Core::MAX_DECIMALS ) );
							echo '<p class="description">' . esc_html__( 'Results are rounded to this many decimals. Zeros at the end are left out.', 'wbw-auto-unit-converter' ) . '</p></td></tr>';
							self::row( '', __( 'Categories', 'wbw-auto-unit-converter' ) );
							foreach ( WBWUC_Core::categories() as $cat => $c ) {
								printf( '<label><input type="checkbox" name="%1$s[]" value="%2$s" %3$s> %4$s <span class="description">(%5$s)</span></label><br>', esc_attr( self::name( 'categories' ) ), esc_attr( $cat ), checked( in_array( $cat, $o['categories'], true ), true, false ), esc_html( $c['label'] ), esc_html( implode( ', ', array_column( $c['units'], 1 ) ) ) );
							}
							echo '</td></tr>';
							?>
						</table>
					</section>

					<section data-panel="display">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'title', __( 'Title', 'wbw-auto-unit-converter' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-auto-unit-converter' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-auto-unit-converter' ) );
							self::check( $o, 'precision', __( 'Let visitors choose the decimals', 'wbw-auto-unit-converter' ) );
							self::check( $o, 'table', __( 'List of common values', 'wbw-auto-unit-converter' ) );
							echo '</td></tr>';
							self::row( 'note', __( 'Note under the converter', 'wbw-auto-unit-converter' ) );
							printf( '<textarea id="wbwuc_note" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'note' ) ), esc_textarea( $o['note'] ) );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-auto-unit-converter' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwuc-presets"><strong><?php esc_html_e( 'Presets', 'wbw-auto-unit-converter' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-auto-unit-converter' ), '--wbwuc-a' ),
								'background' => array( __( 'Background', 'wbw-auto-unit-converter' ), '--wbwuc-bg' ),
								'text'       => array( __( 'Text', 'wbw-auto-unit-converter' ), '--wbwuc-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwuc-color" id="wbwuc_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWUC_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwuc-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-auto-unit-converter' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-auto-unit-converter' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-auto-unit-converter' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The converter never stores what visitors type.', 'wbw-auto-unit-converter' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-auto-unit-converter' ); ?></h2>
						<p><button type="submit" form="wbwuc-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-auto-unit-converter' ); ?></button></p>
					</section>

					<div class="wbwuc-save"><?php submit_button( __( 'Save changes', 'wbw-auto-unit-converter' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwuc-reset">
					<input type="hidden" name="action" value="wbwuc_reset">
					<?php wp_nonce_field( 'wbwuc_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwuc-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-auto-unit-converter' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-auto-unit-converter' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-auto-unit-converter' ); ?></p>
					<?php echo WBWUC_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set the starting conversion', 'wbw-auto-unit-converter' ), __( 'Choose the units and the value visitors see first, the decimals, and which categories you need.', 'wbw-auto-unit-converter' ) ),
			array( __( 'Choose what to show', 'wbw-auto-unit-converter' ), __( 'Turn the decimals field and the list of common values on or off on the Display tab.', 'wbw-auto-unit-converter' ) ),
			array( __( 'Add it to a page', 'wbw-auto-unit-converter' ), __( 'Gutenberg: add the “WBW Automotive Unit Converter” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-auto-unit-converter' ) ),
			array( __( 'Renew your key', 'wbw-auto-unit-converter' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the converter is switched off; your settings are kept.', 'wbw-auto-unit-converter' ) ),
		);
		$units = array();
		foreach ( WBWUC_Core::categories() as $c ) {
			$units = array_merge( $units, array_keys( $c['units'] ) );
		}
		$atts = array(
			'from, to'         => implode( ', ', $units ),
			'value'            => __( 'The number shown first, for example 2.4', 'wbw-auto-unit-converter' ),
			'decimals'         => __( '0 to 6', 'wbw-auto-unit-converter' ),
			'categories'       => implode( ', ', array_keys( WBWUC_Core::categories() ) ),
			'title'            => __( 'Your own title, or none to hide it', 'wbw-auto-unit-converter' ),
			'precision, table' => __( 'yes or no: the decimals field and the list of common values', 'wbw-auto-unit-converter' ),
		);
		echo '<ol class="wbwuc-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-auto-unit-converter' ) . '</h2>';
		echo '<pre>[wbw_auto_unit_converter]</pre>';
		echo '<pre>[wbw_auto_unit_converter from="bar" to="psi" value="2.4" decimals="1"]</pre>';
		echo '<pre>[wbw_auto_unit_converter categories="torque,power" from="nm" to="lb-ft" title="none"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-auto-unit-converter' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-auto-unit-converter' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the results are worked out', 'wbw-auto-unit-converter' ) . '</h2>';
		echo '<p>' . esc_html__( '1 in = 25.4 mm. 1 mi = 1.609344 km. 1 lb = 0.45359237 kg. 1 US gal = 3.785411784 L. 1 UK gal = 4.54609 L. 1 lb-ft = 1.355818 Nm. 1 hp = 0.7457 kW. 1 PS = 0.73549875 kW. 1 PSI = 6.894757 kPa. 1 bar = 100 kPa. °F = °C × 1.8 + 32.', 'wbw-auto-unit-converter' ) . '</p>';
		echo '<p>' . esc_html__( 'Horsepower (hp) is the mechanical horsepower used in the USA and the UK. Many European and Asian car makers state metric horsepower (PS), which is about 1.4% less.', 'wbw-auto-unit-converter' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-automotive-unit-converter-plugin/">' . esc_html__( 'Full tutorial', 'wbw-auto-unit-converter' ) . '</a></p>';
	}
}
