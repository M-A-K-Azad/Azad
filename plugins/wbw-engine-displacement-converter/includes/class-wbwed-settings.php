<?php
/**
 * Settings → Engine Displacement Converter: starting values, display, colours, data and How to Use.
 *
 * @package WBWEngineDisplacement
 */

defined( 'ABSPATH' ) || exit;

class WBWED_Settings {

	const PAGE = 'wbw-engine-displacement-converter';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwed_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWED_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Engine Displacement Converter', 'wbw-engine-displacement-converter' ), __( 'Engine Displacement Converter', 'wbw-engine-displacement-converter' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-engine-displacement-converter' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwed_group',
			WBWED_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in   = is_array( $in ) ? $in : array();
		$d    = WBWED_Core::defaults();
		$text = static function ( $key ) use ( $in, $d ) {
			return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : $d[ $key ];
		};
		$now   = WBWED_Core::options();
		$units = WBWED_Core::units();
		$out   = array(
			'title'      => $text( 'title' ),
			'note'       => $text( 'note' ),
			'calculator' => isset( WBWED_Core::calculator_modes()[ $text( 'calculator' ) ] ) ? $text( 'calculator' ) : $now['calculator'],
			'start'      => isset( WBWED_Core::start_modes()[ $text( 'start' ) ] ) ? $text( 'start' ) : $now['start'],
		);
		$list  = WBWED_Core::capacities( $text( 'capacities' ) );

		$out['capacities'] = $list ? implode( ', ', $list ) : $d['capacities'];

		// A number belongs to its unit, so both are taken or both stay as they were.
		$unit  = isset( $units['volume'][ $text( 'unit' ) ] ) ? $text( 'unit' ) : $now['unit'];
		$value = WBWED_Core::size( $text( 'value' ), 'volume', $unit );
		$ok    = null !== $value;
		$out  += array(
			'value' => $ok ? $value : $now['value'],
			'unit'  => $ok ? $unit : $now['unit'],
		);

		$unit   = isset( $units['length'][ $text( 'size_unit' ) ] ) ? $text( 'size_unit' ) : $now['size_unit'];
		$bore   = WBWED_Core::size( $text( 'bore' ), 'length', $unit );
		$stroke = WBWED_Core::size( $text( 'stroke' ), 'length', $unit );
		$sizes  = null !== $bore && null !== $stroke;
		$out   += array(
			'bore'      => $sizes ? $bore : $now['bore'],
			'stroke'    => $sizes ? $stroke : $now['stroke'],
			'size_unit' => $sizes ? $unit : $now['size_unit'],
		);

		$cylinders        = WBWED_Core::cylinders( $text( 'cylinders' ) );
		$out['cylinders'] = null === $cylinders ? $now['cylinders'] : $cylinders;

		if ( function_exists( 'add_settings_error' ) ) {
			if ( ! $ok ) {
				add_settings_error( WBWED_Core::OPTION, 'value', __( 'The displacement could not be used, so the earlier one was kept. Enter a number above 0, up to 1,000 liters.', 'wbw-engine-displacement-converter' ) );
			}
			if ( ! $sizes || null === $cylinders ) {
				add_settings_error( WBWED_Core::OPTION, 'sizes', __( 'The bore, stroke or number of cylinders could not be used, so the earlier ones were kept. Enter sizes above 0, up to 1,000 mm, and 1 to 32 cylinders.', 'wbw-engine-displacement-converter' ) );
			}
			if ( ! $list ) {
				add_settings_error( WBWED_Core::OPTION, 'capacities', __( 'The table had no usable capacity, so the original list is back.', 'wbw-engine-displacement-converter' ) );
			}
		}
		foreach ( array( 'table', 'delete_data' ) as $key ) {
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
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-engine-displacement-converter' ), 403 );
		}
		check_admin_referer( 'wbwed_reset' );
		delete_option( WBWED_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwed_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwed' );
		wp_enqueue_script( 'wbwed' );
		wp_enqueue_style( 'wbwed-admin', WBWED_URL . 'assets/admin.css', array(), WBWED_VERSION );
		wp_enqueue_script( 'wbwed-admin', WBWED_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWED_VERSION, true );
		wp_localize_script(
			'wbwed-admin',
			'WBWED_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-engine-displacement-converter' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWED_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwed_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwed_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwed_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Rust Brown', 'wbw-engine-displacement-converter' ) => array( '#7c2d12', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-engine-displacement-converter' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Eco Green', 'wbw-engine-displacement-converter' )     => array( '#047857', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-engine-displacement-converter' )   => array( '#22d3ee', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-engine-displacement-converter' )       => array( '#1f2937', '#f8fafc', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = WBWED_Core::options();
		$tabs = array(
			'start'   => __( 'Starting values', 'wbw-engine-displacement-converter' ),
			'display' => __( 'Display', 'wbw-engine-displacement-converter' ),
			'colours' => __( 'Colours', 'wbw-engine-displacement-converter' ),
			'data'    => __( 'Reset and data', 'wbw-engine-displacement-converter' ),
			'how-to'  => __( 'How to Use', 'wbw-engine-displacement-converter' ),
		);
		?>
		<div class="wrap wbwed-admin">
			<hr class="wp-header-end">
			<div class="wbwed-hero">
				<div class="wbwed-logo">WBW</div>
				<div class="wbwed-hero-t">
					<h1><?php esc_html_e( 'WBW Engine Displacement Converter', 'wbw-engine-displacement-converter' ); ?> <span class="wbwed-ver">v<?php echo esc_html( WBWED_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Convert between cc, liters and cubic inches, or calculate the displacement from bore and stroke.', 'wbw-engine-displacement-converter' ); ?></p>
				</div>
				<a class="wbwed-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-engine-displacement-converter' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwed_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-engine-displacement-converter' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwed-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-engine-displacement-converter' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwed-body">
				<div class="wbwed-main">
				<form method="post" action="options.php" id="wbwed-form">
					<?php settings_fields( 'wbwed_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change it.', 'wbw-engine-displacement-converter' ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'value', __( 'Engine displacement', 'wbw-engine-displacement-converter' ) );
							self::input( $o, 'value' );
							self::select( $o, 'unit', WBWED_Core::unit_names( 'volume' ), __( 'Unit of the displacement', 'wbw-engine-displacement-converter' ) );
							echo '</td></tr>';
							self::row( 'size_unit', __( 'Bore and stroke in', 'wbw-engine-displacement-converter' ) );
							self::select( $o, 'size_unit', WBWED_Core::unit_names( 'length' ) );
							echo '</td></tr>';
							foreach ( array( 'bore' => __( 'Bore', 'wbw-engine-displacement-converter' ), 'stroke' => __( 'Stroke', 'wbw-engine-displacement-converter' ), 'cylinders' => __( 'Cylinders', 'wbw-engine-displacement-converter' ) ) as $key => $label ) {
								self::row( $key, $label );
								self::input( $o, $key );
								echo '</td></tr>';
							}
							?>
						</table>
					</section>

					<section data-panel="display">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'title', __( 'Title', 'wbw-engine-displacement-converter' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-engine-displacement-converter' ) . '</p></td></tr>';
							self::row( 'calculator', __( 'Offer', 'wbw-engine-displacement-converter' ) );
							self::select( $o, 'calculator', WBWED_Core::calculator_modes() );
							echo '</td></tr>';
							self::row( 'start', __( 'Open first', 'wbw-engine-displacement-converter' ) );
							self::select( $o, 'start', WBWED_Core::start_modes() );
							echo '<p class="description">' . esc_html__( 'Used when both are offered.', 'wbw-engine-displacement-converter' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-engine-displacement-converter' ) );
							self::check( $o, 'table', __( 'Table of common engine capacities', 'wbw-engine-displacement-converter' ) );
							echo '</td></tr>';
							self::row( 'capacities', __( 'Capacities in the table', 'wbw-engine-displacement-converter' ) );
							self::input( $o, 'capacities', '', 'large-text' );
							echo '<p class="description">' . esc_html__( 'In liters, separated by commas, with a point for decimals: 1.6, 2.0, 3.5. Up to 40.', 'wbw-engine-displacement-converter' ) . '</p></td></tr>';
							self::row( 'note', __( 'Note under the converter', 'wbw-engine-displacement-converter' ) );
							printf( '<textarea id="wbwed_note" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'note' ) ), esc_textarea( $o['note'] ) );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-engine-displacement-converter' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwed-presets"><strong><?php esc_html_e( 'Presets', 'wbw-engine-displacement-converter' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-engine-displacement-converter' ), '--wbwed-a' ),
								'background' => array( __( 'Background', 'wbw-engine-displacement-converter' ), '--wbwed-bg' ),
								'text'       => array( __( 'Text', 'wbw-engine-displacement-converter' ), '--wbwed-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwed-color" id="wbwed_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWED_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwed-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-engine-displacement-converter' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-engine-displacement-converter' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-engine-displacement-converter' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The converter never stores what visitors type.', 'wbw-engine-displacement-converter' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-engine-displacement-converter' ); ?></h2>
						<p><button type="submit" form="wbwed-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-engine-displacement-converter' ); ?></button></p>
					</section>

					<div class="wbwed-save"><?php submit_button( __( 'Save changes', 'wbw-engine-displacement-converter' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwed-reset">
					<input type="hidden" name="action" value="wbwed_reset">
					<?php wp_nonce_field( 'wbwed_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwed-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-engine-displacement-converter' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-engine-displacement-converter' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-engine-displacement-converter' ); ?></p>
					<?php echo WBWED_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set the starting values', 'wbw-engine-displacement-converter' ), __( 'Choose the displacement, bore, stroke and cylinders visitors see first.', 'wbw-engine-displacement-converter' ) ),
			array( __( 'Choose what to show', 'wbw-engine-displacement-converter' ), __( 'On the Display tab, pick the converter, the bore and stroke calculator or both, and edit the table of common capacities.', 'wbw-engine-displacement-converter' ) ),
			array( __( 'Add it to a page', 'wbw-engine-displacement-converter' ), __( 'Gutenberg: add the “WBW Engine Displacement Converter” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-engine-displacement-converter' ) ),
			array( __( 'Renew your key', 'wbw-engine-displacement-converter' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the converter is switched off; your settings are kept.', 'wbw-engine-displacement-converter' ) ),
		);
		$atts = array(
			'value'        => __( 'The displacement shown first', 'wbw-engine-displacement-converter' ),
			'unit'         => __( 'cc, l (liters) or cuin (cubic inches)', 'wbw-engine-displacement-converter' ),
			'bore, stroke' => __( 'The sizes of a cylinder. The calculator then opens first', 'wbw-engine-displacement-converter' ),
			'size_unit'    => __( 'mm or in', 'wbw-engine-displacement-converter' ),
			'cylinders'    => __( '1 to 32', 'wbw-engine-displacement-converter' ),
			'calculator'   => __( 'yes: converter and calculator, no: only the converter, only: only the calculator', 'wbw-engine-displacement-converter' ),
			'start'        => __( 'convert or bore: what opens first', 'wbw-engine-displacement-converter' ),
			'table'        => __( 'yes or no: the table of common capacities', 'wbw-engine-displacement-converter' ),
			'capacities'   => __( 'The capacities in the table, for example 1.6, 2.0, 3.0', 'wbw-engine-displacement-converter' ),
			'title'        => __( 'Your own title, or none to hide it', 'wbw-engine-displacement-converter' ),
		);
		echo '<ol class="wbwed-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-engine-displacement-converter' ) . '</h2>';
		echo '<pre>[wbw_engine_displacement_converter]</pre>';
		echo '<pre>[wbw_engine_displacement_converter value="350" unit="cuin"]</pre>';
		echo '<pre>[wbw_engine_displacement_converter bore="81" stroke="77.4" cylinders="4"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-engine-displacement-converter' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-engine-displacement-converter' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the results are worked out', 'wbw-engine-displacement-converter' ) . '</h2>';
		echo '<p>' . esc_html__( '1 liter = 1,000 cc. 1 cubic inch = 16.387064 cc.', 'wbw-engine-displacement-converter' ) . '</p>';
		echo '<p>' . esc_html__( 'Displacement = π ÷ 4 × bore × bore × stroke × number of cylinders.', 'wbw-engine-displacement-converter' ) . '</p>';
		echo '<p>' . esc_html__( 'Rounded engine capacity: to the nearest 0.1 liter, so 1,950 to 2,049 cc is 2.0 L. Engines below 950 cc are rounded to whole cc.', 'wbw-engine-displacement-converter' ) . '</p>';
		echo '<p>' . esc_html__( 'A calculated displacement is not the maker’s rated figure. The converter always says which of the two visitors are looking at.', 'wbw-engine-displacement-converter' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-engine-displacement-converter-plugin/">' . esc_html__( 'Full tutorial', 'wbw-engine-displacement-converter' ) . '</a></p>';
	}
}
