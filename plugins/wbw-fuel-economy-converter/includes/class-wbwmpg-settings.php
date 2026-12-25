<?php
/**
 * Settings → Fuel Economy Converter: starting values, display, colours, data and How to Use.
 *
 * @package WBWFuelEconomy
 */

defined( 'ABSPATH' ) || exit;

class WBWMPG_Settings {

	const PAGE = 'wbw-fuel-economy-converter';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwmpg_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWMPG_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Fuel Economy Converter', 'wbw-fuel-economy-converter' ), __( 'Fuel Economy Converter', 'wbw-fuel-economy-converter' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-fuel-economy-converter' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwmpg_group',
			WBWMPG_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in   = is_array( $in ) ? $in : array();
		$d    = WBWMPG_Core::defaults();
		$text = static function ( $key ) use ( $in, $d ) {
			return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : $d[ $key ];
		};
		$now   = WBWMPG_Core::options();
		$from  = WBWMPG_Core::unit( $text( 'from' ) );
		$to    = WBWMPG_Core::unit( $text( 'to' ) );
		$pair  = $from && $to && $from !== $to;
		$value = $pair ? WBWMPG_Core::size( $text( 'value' ), $from ) : null;
		// A number belongs to its unit, so all three are taken or all stay as they were.
		$ok   = null !== $value;
		$unit = WBWMPG_Core::unit( $text( 'examples_unit' ) );
		$unit = $unit ? $unit : $now['examples_unit'];
		$list = WBWMPG_Core::examples( $text( 'examples' ), $unit );
		$out  = array(
			'title'         => $text( 'title' ),
			'note'          => $text( 'note' ),
			'value'         => $ok ? $value : $now['value'],
			'from'          => $ok ? $from : $now['from'],
			'to'            => $ok ? $to : $now['to'],
			'examples'      => $list ? implode( ', ', $list ) : $now['examples'],
			'examples_unit' => $list ? $unit : $now['examples_unit'],
		);
		if ( function_exists( 'add_settings_error' ) ) {
			if ( ! $pair ) {
				add_settings_error( WBWMPG_Core::OPTION, 'units', __( 'Choose two different units. The earlier value and units were kept.', 'wbw-fuel-economy-converter' ) );
			} elseif ( ! $ok ) {
				add_settings_error( WBWMPG_Core::OPTION, 'value', __( 'The fuel economy could not be used, so the earlier value and units were kept. Enter a number above 0 that a vehicle can have, such as 30.', 'wbw-fuel-economy-converter' ) );
			}
			if ( ! $list ) {
				add_settings_error( WBWMPG_Core::OPTION, 'examples', __( 'The examples had no usable number, so the earlier ones were kept.', 'wbw-fuel-economy-converter' ) );
			}
		}
		foreach ( array( 'table', 'gallons', 'delete_data' ) as $key ) {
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
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-fuel-economy-converter' ), 403 );
		}
		check_admin_referer( 'wbwmpg_reset' );
		delete_option( WBWMPG_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwmpg_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwmpg' );
		wp_enqueue_script( 'wbwmpg' );
		wp_enqueue_style( 'wbwmpg-admin', WBWMPG_URL . 'assets/admin.css', array(), WBWMPG_VERSION );
		wp_enqueue_script( 'wbwmpg-admin', WBWMPG_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWMPG_VERSION, true );
		wp_localize_script(
			'wbwmpg-admin',
			'WBWMPG_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-fuel-economy-converter' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWMPG_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwmpg_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwmpg_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwmpg_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Highway Navy', 'wbw-fuel-economy-converter' ) => array( '#1e3a8a', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-fuel-economy-converter' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Eco Green', 'wbw-fuel-economy-converter' )     => array( '#047857', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-fuel-economy-converter' )   => array( '#22d3ee', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-fuel-economy-converter' )       => array( '#1f2937', '#f8fafc', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = WBWMPG_Core::options();
		$tabs = array(
			'start'   => __( 'Starting values', 'wbw-fuel-economy-converter' ),
			'display' => __( 'Display', 'wbw-fuel-economy-converter' ),
			'colours' => __( 'Colours', 'wbw-fuel-economy-converter' ),
			'data'    => __( 'Reset and data', 'wbw-fuel-economy-converter' ),
			'how-to'  => __( 'How to Use', 'wbw-fuel-economy-converter' ),
		);
		?>
		<div class="wrap wbwmpg-admin">
			<hr class="wp-header-end">
			<div class="wbwmpg-hero">
				<div class="wbwmpg-logo">WBW</div>
				<div class="wbwmpg-hero-t">
					<h1><?php esc_html_e( 'WBW Fuel Economy Converter', 'wbw-fuel-economy-converter' ); ?> <span class="wbwmpg-ver">v<?php echo esc_html( WBWMPG_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Convert between km/L, L/100 km, US MPG and UK MPG.', 'wbw-fuel-economy-converter' ); ?></p>
				</div>
				<a class="wbwmpg-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-fuel-economy-converter' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwmpg_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-fuel-economy-converter' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwmpg-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-fuel-economy-converter' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwmpg-body">
				<div class="wbwmpg-main">
				<form method="post" action="options.php" id="wbwmpg-form">
					<?php settings_fields( 'wbwmpg_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change it.', 'wbw-fuel-economy-converter' ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'value', __( 'Fuel economy', 'wbw-fuel-economy-converter' ) );
							self::input( $o, 'value' );
							echo '</td></tr>';
							self::row( 'from', __( 'From', 'wbw-fuel-economy-converter' ) );
							self::select( $o, 'from', WBWMPG_Core::unit_names() );
							echo '</td></tr>';
							self::row( 'to', __( 'To', 'wbw-fuel-economy-converter' ) );
							self::select( $o, 'to', WBWMPG_Core::unit_names() );
							echo '</td></tr>';
							?>
						</table>
					</section>

					<section data-panel="display">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'title', __( 'Title', 'wbw-fuel-economy-converter' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-fuel-economy-converter' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-fuel-economy-converter' ) );
							self::check( $o, 'table', __( 'Conversion examples', 'wbw-fuel-economy-converter' ) );
							self::check( $o, 'gallons', __( 'Difference between US and UK gallons', 'wbw-fuel-economy-converter' ) );
							echo '</td></tr>';
							self::row( 'examples', __( 'Examples', 'wbw-fuel-economy-converter' ) );
							self::input( $o, 'examples', '', 'large-text' );
							echo '<p class="description">' . esc_html__( 'Separated by commas, with a point for decimals: 5, 7.5, 10. Up to 30.', 'wbw-fuel-economy-converter' ) . '</p></td></tr>';
							self::row( 'examples_unit', __( 'Examples are in', 'wbw-fuel-economy-converter' ) );
							self::select( $o, 'examples_unit', WBWMPG_Core::unit_names() );
							echo '<p class="description">' . esc_html__( 'This unit is the first column. The other three are worked out.', 'wbw-fuel-economy-converter' ) . '</p></td></tr>';
							self::row( 'note', __( 'Note under the converter', 'wbw-fuel-economy-converter' ) );
							printf( '<textarea id="wbwmpg_note" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'note' ) ), esc_textarea( $o['note'] ) );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-fuel-economy-converter' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwmpg-presets"><strong><?php esc_html_e( 'Presets', 'wbw-fuel-economy-converter' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-fuel-economy-converter' ), '--wbwmpg-a' ),
								'background' => array( __( 'Background', 'wbw-fuel-economy-converter' ), '--wbwmpg-bg' ),
								'text'       => array( __( 'Text', 'wbw-fuel-economy-converter' ), '--wbwmpg-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwmpg-color" id="wbwmpg_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWMPG_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwmpg-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-fuel-economy-converter' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-fuel-economy-converter' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-fuel-economy-converter' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The converter never stores what visitors type.', 'wbw-fuel-economy-converter' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-fuel-economy-converter' ); ?></h2>
						<p><button type="submit" form="wbwmpg-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-fuel-economy-converter' ); ?></button></p>
					</section>

					<div class="wbwmpg-save"><?php submit_button( __( 'Save changes', 'wbw-fuel-economy-converter' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwmpg-reset">
					<input type="hidden" name="action" value="wbwmpg_reset">
					<?php wp_nonce_field( 'wbwmpg_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwmpg-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-fuel-economy-converter' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-fuel-economy-converter' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-fuel-economy-converter' ); ?></p>
					<?php echo WBWMPG_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set the starting values', 'wbw-fuel-economy-converter' ), __( 'Choose the number and the two units visitors see first.', 'wbw-fuel-economy-converter' ) ),
			array( __( 'Choose what to show', 'wbw-fuel-economy-converter' ), __( 'On the Display tab, edit the conversion examples and turn the explanation of US and UK gallons on or off.', 'wbw-fuel-economy-converter' ) ),
			array( __( 'Add it to a page', 'wbw-fuel-economy-converter' ), __( 'Gutenberg: add the “WBW Fuel Economy Converter” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-fuel-economy-converter' ) ),
			array( __( 'Renew your key', 'wbw-fuel-economy-converter' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the converter is switched off; your settings are kept.', 'wbw-fuel-economy-converter' ) ),
		);
		$atts = array(
			'value'         => __( 'The number shown first', 'wbw-fuel-economy-converter' ),
			'from, to'      => __( 'kml (km/L), l100km (L/100 km), usmpg (US MPG) or ukmpg (UK MPG)', 'wbw-fuel-economy-converter' ),
			'table'         => __( 'yes or no: the conversion examples', 'wbw-fuel-economy-converter' ),
			'examples'      => __( 'The example values, for example 5, 7.5, 10', 'wbw-fuel-economy-converter' ),
			'examples_unit' => __( 'The unit of the examples', 'wbw-fuel-economy-converter' ),
			'gallons'       => __( 'yes or no: the difference between US and UK gallons', 'wbw-fuel-economy-converter' ),
			'title'         => __( 'Your own title, or none to hide it', 'wbw-fuel-economy-converter' ),
		);
		echo '<ol class="wbwmpg-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-fuel-economy-converter' ) . '</h2>';
		echo '<pre>[wbw_fuel_economy_converter]</pre>';
		echo '<pre>[wbw_fuel_economy_converter value="15" from="kml" to="ukmpg"]</pre>';
		echo '<pre>[wbw_fuel_economy_converter examples="20, 30, 40, 50" examples_unit="usmpg"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-fuel-economy-converter' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-fuel-economy-converter' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the results are worked out', 'wbw-fuel-economy-converter' ) . '</h2>';
		echo '<p>' . esc_html__( '1 mile = 1.609344 km. 1 US gallon = 3.785411784 liters. 1 UK gallon = 4.54609 liters. These are the exact definitions.', 'wbw-fuel-economy-converter' ) . '</p>';
		echo '<p>' . esc_html__( 'L/100 km = 100 ÷ km/L. US MPG = km/L × 3.785411784 ÷ 1.609344. UK MPG = km/L × 4.54609 ÷ 1.609344.', 'wbw-fuel-economy-converter' ) . '</p>';
		echo '<p>' . esc_html__( 'Results are rounded to 2 decimals, the examples to 1. Swapping uses the exact result, so nothing is lost to rounding.', 'wbw-fuel-economy-converter' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-fuel-economy-converter-plugin/">' . esc_html__( 'Full tutorial', 'wbw-fuel-economy-converter' ) . '</a></p>';
	}
}
