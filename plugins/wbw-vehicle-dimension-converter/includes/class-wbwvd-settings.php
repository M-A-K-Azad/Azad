<?php
/**
 * Settings → Vehicle Dimension Converter: starting sizes, display, colours, data and How to Use.
 *
 * @package WBWVehicleDimensions
 */

defined( 'ABSPATH' ) || exit;

class WBWVD_Settings {

	const PAGE = 'wbw-vehicle-dimension-converter';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwvd_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWVD_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Vehicle Dimension Converter', 'wbw-vehicle-dimension-converter' ), __( 'Vehicle Dimension Converter', 'wbw-vehicle-dimension-converter' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-vehicle-dimension-converter' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwvd_group',
			WBWVD_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in   = is_array( $in ) ? $in : array();
		$d    = WBWVD_Core::defaults();
		$text = static function ( $key ) use ( $in, $d ) {
			return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : $d[ $key ];
		};
		$now   = WBWVD_Core::options();
		$units = WBWVD_Core::units();
		$list  = isset( $in['fields'] ) && is_array( $in['fields'] ) ? WBWVD_Core::only( array_filter( $in['fields'], 'is_string' ) ) : array();
		$out   = array(
			'title'   => $text( 'title' ),
			'note'    => $text( 'note' ),
			'name_a'  => mb_substr( $text( 'name_a' ), 0, 40 ),
			'name_b'  => mb_substr( $text( 'name_b' ), 0, 40 ),
			'unit'    => isset( $units['length'][ $text( 'unit' ) ] ) ? $text( 'unit' ) : $now['unit'],
			'volume'  => isset( $units['volume'][ $text( 'volume' ) ] ) ? $text( 'volume' ) : $now['volume'],
			'compare' => isset( WBWVD_Core::compare_modes()[ $text( 'compare' ) ] ) ? $text( 'compare' ) : $now['compare'],
			'fields'  => $list ? $list : $d['fields'],
		);
		foreach ( array( 'name_a', 'name_b' ) as $key ) {
			$out[ $key ] = '' === $out[ $key ] ? $d[ $key ] : $out[ $key ];
		}
		$bad = false;
		foreach ( array( 'a', 'b' ) as $v ) {
			foreach ( WBWVD_Core::fields() as $key => $field ) {
				$kind = $field[1];
				$slot = 'length' === $kind ? 'unit' : 'volume';
				$old  = $now[ $v ][ $key ];
				$raw  = isset( $in[ $v ][ $key ] ) && is_scalar( $in[ $v ][ $key ] ) ? trim( (string) $in[ $v ][ $key ] ) : '';
				$n    = WBWVD_Core::size( $raw, $kind, $out[ $slot ] );
				$keep = null === $n && '' !== $raw;
				if ( $keep || ( '' !== $raw && $raw === (string) $old ) ) {
					// Not edited, or not usable: the stored size, in the unit chosen now.
					$bad = $bad || $raw !== (string) $old;
					$n   = WBWVD_Core::size( $old, $kind, $now[ $slot ] );
					$n   = null === $n ? null : WBWVD_Core::convert( $n, $kind, $now[ $slot ], $out[ $slot ] );
				}
				$out[ $v ][ $key ] = null === $n ? '' : $n;
			}
		}
		if ( function_exists( 'add_settings_error' ) ) {
			if ( $bad ) {
				add_settings_error( WBWVD_Core::OPTION, 'number', __( 'Some sizes could not be used, so the earlier ones were kept. Enter numbers above 0: up to 100 meters, and up to 1,000,000 liters.', 'wbw-vehicle-dimension-converter' ) );
			}
			if ( ! $list ) {
				add_settings_error( WBWVD_Core::OPTION, 'fields', __( 'No measurement was chosen, so all of them are shown.', 'wbw-vehicle-dimension-converter' ) );
			}
		}
		foreach ( array( 'guide', 'delete_data' ) as $key ) {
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
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-vehicle-dimension-converter' ), 403 );
		}
		check_admin_referer( 'wbwvd_reset' );
		delete_option( WBWVD_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwvd_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwvd' );
		wp_enqueue_script( 'wbwvd' );
		wp_enqueue_style( 'wbwvd-admin', WBWVD_URL . 'assets/admin.css', array(), WBWVD_VERSION );
		wp_enqueue_script( 'wbwvd-admin', WBWVD_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWVD_VERSION, true );
		wp_localize_script(
			'wbwvd-admin',
			'WBWVD_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-vehicle-dimension-converter' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWVD_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwvd_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwvd_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwvd_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Trail Green', 'wbw-vehicle-dimension-converter' ) => array( '#4d7c0f', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-vehicle-dimension-converter' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Eco Green', 'wbw-vehicle-dimension-converter' )     => array( '#047857', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-vehicle-dimension-converter' )   => array( '#22d3ee', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-vehicle-dimension-converter' )       => array( '#1f2937', '#f8fafc', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = WBWVD_Core::options();
		$tabs = array(
			'start'   => __( 'Starting sizes', 'wbw-vehicle-dimension-converter' ),
			'display' => __( 'Display', 'wbw-vehicle-dimension-converter' ),
			'colours' => __( 'Colours', 'wbw-vehicle-dimension-converter' ),
			'data'    => __( 'Reset and data', 'wbw-vehicle-dimension-converter' ),
			'how-to'  => __( 'How to Use', 'wbw-vehicle-dimension-converter' ),
		);
		?>
		<div class="wrap wbwvd-admin">
			<hr class="wp-header-end">
			<div class="wbwvd-hero">
				<div class="wbwvd-logo">WBW</div>
				<div class="wbwvd-hero-t">
					<h1><?php esc_html_e( 'WBW Vehicle Dimension Converter', 'wbw-vehicle-dimension-converter' ); ?> <span class="wbwvd-ver">v<?php echo esc_html( WBWVD_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Convert the size of a vehicle into every common unit, and compare two vehicles.', 'wbw-vehicle-dimension-converter' ); ?></p>
				</div>
				<a class="wbwvd-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-vehicle-dimension-converter' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwvd_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-vehicle-dimension-converter' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwvd-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-vehicle-dimension-converter' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwvd-body">
				<div class="wbwvd-main">
				<form method="post" action="options.php" id="wbwvd-form">
					<?php settings_fields( 'wbwvd_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change it. Leave a size empty to show an empty field.', 'wbw-vehicle-dimension-converter' ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'unit', __( 'Sizes in', 'wbw-vehicle-dimension-converter' ) );
							self::select( $o, 'unit', WBWVD_Core::unit_names( 'length' ) );
							echo '</td></tr>';
							self::row( 'volume', __( 'Cargo volume in', 'wbw-vehicle-dimension-converter' ) );
							self::select( $o, 'volume', WBWVD_Core::unit_names( 'volume' ) );
							echo '<p class="description">' . esc_html__( 'When you change a unit, the sizes you did not edit are converted as you save.', 'wbw-vehicle-dimension-converter' ) . '</p></td></tr>';
							?>
						</table>
						<table class="widefat striped wbwvd-start">
							<thead><tr>
								<th scope="col"><?php esc_html_e( 'Measurement', 'wbw-vehicle-dimension-converter' ); ?></th>
								<th scope="col"><?php esc_html_e( 'First vehicle', 'wbw-vehicle-dimension-converter' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Second vehicle', 'wbw-vehicle-dimension-converter' ); ?></th>
							</tr></thead>
							<tbody>
								<tr><th scope="row"><?php esc_html_e( 'Name', 'wbw-vehicle-dimension-converter' ); ?></th>
								<?php foreach ( array( 'a' => __( 'Name of the first vehicle', 'wbw-vehicle-dimension-converter' ), 'b' => __( 'Name of the second vehicle', 'wbw-vehicle-dimension-converter' ) ) as $v => $label ) : ?>
									<td><input type="text" maxlength="40" id="wbwvd_name_<?php echo esc_attr( $v ); ?>" name="<?php echo esc_attr( self::name( 'name_' . $v ) ); ?>" value="<?php echo esc_attr( $o[ 'name_' . $v ] ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"></td>
								<?php endforeach; ?>
								</tr>
								<?php foreach ( WBWVD_Core::fields() as $key => $field ) : ?>
								<tr><th scope="row"><?php echo esc_html( $field[0] ); ?></th>
									<?php foreach ( array( 'a', 'b' ) as $v ) : ?>
									<td><input type="text" inputmode="decimal" id="wbwvd_<?php echo esc_attr( $v . '_' . $key ); ?>" name="<?php echo esc_attr( self::name( $v ) . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (string) $o[ $v ][ $key ] ); ?>" aria-label="<?php echo esc_attr( $field[0] . ' – ' . $o[ 'name_' . $v ] ); ?>"></td>
									<?php endforeach; ?>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</section>

					<section data-panel="display">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'title', __( 'Title', 'wbw-vehicle-dimension-converter' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-vehicle-dimension-converter' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-vehicle-dimension-converter' ) );
							self::check( $o, 'guide', __( 'Drawing that explains what is measured', 'wbw-vehicle-dimension-converter' ) );
							echo '</td></tr>';
							self::row( 'compare', __( 'Comparison with a second vehicle', 'wbw-vehicle-dimension-converter' ) );
							self::select( $o, 'compare', WBWVD_Core::compare_modes() );
							echo '</td></tr>';
							self::row( '', __( 'Measurements', 'wbw-vehicle-dimension-converter' ) );
							foreach ( WBWVD_Core::fields() as $key => $field ) {
								printf( '<label><input type="checkbox" name="%1$s[]" value="%2$s" %3$s> %4$s</label><br>', esc_attr( self::name( 'fields' ) ), esc_attr( $key ), checked( in_array( $key, $o['fields'], true ), true, false ), esc_html( $field[0] ) );
							}
							echo '</td></tr>';
							self::row( 'note', __( 'Note under the converter', 'wbw-vehicle-dimension-converter' ) );
							printf( '<textarea id="wbwvd_note" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'note' ) ), esc_textarea( $o['note'] ) );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-vehicle-dimension-converter' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwvd-presets"><strong><?php esc_html_e( 'Presets', 'wbw-vehicle-dimension-converter' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-vehicle-dimension-converter' ), '--wbwvd-a' ),
								'background' => array( __( 'Background', 'wbw-vehicle-dimension-converter' ), '--wbwvd-bg' ),
								'text'       => array( __( 'Text', 'wbw-vehicle-dimension-converter' ), '--wbwvd-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwvd-color" id="wbwvd_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWVD_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwvd-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-vehicle-dimension-converter' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-vehicle-dimension-converter' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-vehicle-dimension-converter' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The converter never stores what visitors type.', 'wbw-vehicle-dimension-converter' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-vehicle-dimension-converter' ); ?></h2>
						<p><button type="submit" form="wbwvd-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-vehicle-dimension-converter' ); ?></button></p>
					</section>

					<div class="wbwvd-save"><?php submit_button( __( 'Save changes', 'wbw-vehicle-dimension-converter' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwvd-reset">
					<input type="hidden" name="action" value="wbwvd_reset">
					<?php wp_nonce_field( 'wbwvd_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwvd-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-vehicle-dimension-converter' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-vehicle-dimension-converter' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-vehicle-dimension-converter' ); ?></p>
					<?php echo WBWVD_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set the starting sizes', 'wbw-vehicle-dimension-converter' ), __( 'Choose the units and the sizes visitors see first, for one or two vehicles.', 'wbw-vehicle-dimension-converter' ) ),
			array( __( 'Choose what to show', 'wbw-vehicle-dimension-converter' ), __( 'On the Display tab, pick the measurements, the drawing and the comparison with a second vehicle.', 'wbw-vehicle-dimension-converter' ) ),
			array( __( 'Add it to a page', 'wbw-vehicle-dimension-converter' ), __( 'Gutenberg: add the “WBW Vehicle Dimension Converter” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-vehicle-dimension-converter' ) ),
			array( __( 'Renew your key', 'wbw-vehicle-dimension-converter' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the converter is switched off; your settings are kept.', 'wbw-vehicle-dimension-converter' ) ),
		);
		$keys = implode( ', ', array_keys( WBWVD_Core::fields() ) );
		$atts = array(
			$keys              => __( 'Sizes of the first vehicle. As soon as you give one size, no example sizes are filled in', 'wbw-vehicle-dimension-converter' ),
			'length2, width2 …' => __( 'Sizes of the second vehicle: the same names with a 2', 'wbw-vehicle-dimension-converter' ),
			'name, name2'      => __( 'Names of the vehicles', 'wbw-vehicle-dimension-converter' ),
			'unit'             => 'mm, cm, m, in, ft',
			'volume'           => __( 'l (liters) or ft3 (cubic feet)', 'wbw-vehicle-dimension-converter' ),
			'compare'          => __( 'yes: comparison open, no: visitors can open it, never: not offered', 'wbw-vehicle-dimension-converter' ),
			'fields'           => __( 'The measurements to show, for example length,width,height', 'wbw-vehicle-dimension-converter' ),
			'title'            => __( 'Your own title, or none to hide it', 'wbw-vehicle-dimension-converter' ),
			'guide'            => __( 'yes or no: the drawing', 'wbw-vehicle-dimension-converter' ),
		);
		echo '<ol class="wbwvd-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-vehicle-dimension-converter' ) . '</h2>';
		echo '<pre>[wbw_vehicle_dimension_converter]</pre>';
		echo '<pre>[wbw_vehicle_dimension_converter name="My van" length="5000" width="1900" height="1950" cargo="6000"]</pre>';
		echo '<pre>[wbw_vehicle_dimension_converter unit="in" volume="ft3" compare="yes" fields="length,width,height"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-vehicle-dimension-converter' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-vehicle-dimension-converter' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the results are worked out', 'wbw-vehicle-dimension-converter' ) . '</h2>';
		echo '<p>' . esc_html__( '1 cm = 10 mm. 1 m = 1000 mm. 1 in = 25.4 mm. 1 ft = 12 in = 304.8 mm. 1 cubic foot = 28.316846592 liters.', 'wbw-vehicle-dimension-converter' ) . '</p>';
		echo '<p>' . esc_html__( 'Results are rounded: millimeters and liters to 1 decimal, centimeters, inches, feet and cubic feet to 2, meters to 3. The difference is the second vehicle minus the first, in the units of the first.', 'wbw-vehicle-dimension-converter' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-vehicle-dimension-converter-plugin/">' . esc_html__( 'Full tutorial', 'wbw-vehicle-dimension-converter' ) . '</a></p>';
	}
}
