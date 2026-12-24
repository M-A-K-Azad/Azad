<?php
/**
 * Settings → Tire and Wheel Comparison: starting sizes, display, colours, data and How to Use.
 *
 * @package WBWTireComparison
 */

defined( 'ABSPATH' ) || exit;

class WBWTC_Settings {

	const PAGE = 'wbw-tire-wheel-comparison';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwtc_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWTC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Tire and Wheel Comparison Calculator', 'wbw-tire-wheel-comparison' ), __( 'Tire and Wheel Comparison', 'wbw-tire-wheel-comparison' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-tire-wheel-comparison' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwtc_group',
			WBWTC_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in   = is_array( $in ) ? $in : array();
		$d    = WBWTC_Core::defaults();
		$text = static function ( $key ) use ( $in, $d ) {
			return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : $d[ $key ];
		};
		$now  = WBWTC_Core::options();
		$out  = array(
			'title'      => $text( 'title' ),
			'disclaimer' => $text( 'disclaimer' ),
			'unit'       => isset( WBWTC_Core::units()[ $text( 'unit' ) ] ) ? $text( 'unit' ) : $d['unit'],
			'speed_unit' => isset( WBWTC_Core::speed_units()[ $text( 'speed_unit' ) ] ) ? $text( 'speed_unit' ) : $d['speed_unit'],
			'speed'      => WBWTC_Core::number( str_replace( ',', '.', $text( 'speed' ) ), WBWTC_Core::SPEED, $now['speed'] ),
			'limit'      => WBWTC_Core::number( str_replace( ',', '.', $text( 'limit' ) ), WBWTC_Core::LIMIT, $now['limit'] ),
		);
		foreach ( array( 'original', 'new' ) as $key ) {
			$size        = WBWTC_Core::parse_size( $text( $key ) );
			$out[ $key ] = $size ? WBWTC_Core::notation( $size ) : $now[ $key ];
			if ( ! $size && function_exists( 'add_settings_error' ) ) {
				add_settings_error( WBWTC_Core::OPTION, $key, __( 'A tire size could not be read, so the earlier size was kept. Enter it like 225/45R17.', 'wbw-tire-wheel-comparison' ) );
			}
		}
		foreach ( array( 'drawing', 'print', 'delete_data' ) as $key ) {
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
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-tire-wheel-comparison' ), 403 );
		}
		check_admin_referer( 'wbwtc_reset' );
		delete_option( WBWTC_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwtc_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwtc' );
		wp_enqueue_script( 'wbwtc' );
		wp_enqueue_style( 'wbwtc-admin', WBWTC_URL . 'assets/admin.css', array(), WBWTC_VERSION );
		wp_enqueue_script( 'wbwtc-admin', WBWTC_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWTC_VERSION, true );
		wp_localize_script(
			'wbwtc-admin',
			'WBWTC_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-tire-wheel-comparison' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWTC_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwtc_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwtc_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwtc_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Track Indigo', 'wbw-tire-wheel-comparison' ) => array( '#4338ca', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-tire-wheel-comparison' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Eco Green', 'wbw-tire-wheel-comparison' )     => array( '#047857', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-tire-wheel-comparison' )   => array( '#22d3ee', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-tire-wheel-comparison' )       => array( '#1f2937', '#f8fafc', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = WBWTC_Core::options();
		$tabs = array(
			'start'   => __( 'Starting sizes and limit', 'wbw-tire-wheel-comparison' ),
			'display' => __( 'Display', 'wbw-tire-wheel-comparison' ),
			'colours' => __( 'Colours', 'wbw-tire-wheel-comparison' ),
			'data'    => __( 'Reset and data', 'wbw-tire-wheel-comparison' ),
			'how-to'  => __( 'How to Use', 'wbw-tire-wheel-comparison' ),
		);
		?>
		<div class="wrap wbwtc-admin">
			<hr class="wp-header-end">
			<div class="wbwtc-hero">
				<div class="wbwtc-logo">WBW</div>
				<div class="wbwtc-hero-t">
					<h1><?php esc_html_e( 'WBW Tire and Wheel Comparison Calculator', 'wbw-tire-wheel-comparison' ); ?> <span class="wbwtc-ver">v<?php echo esc_html( WBWTC_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Compare two tire and wheel sizes: diameter, speedometer and ground clearance.', 'wbw-tire-wheel-comparison' ); ?></p>
				</div>
				<a class="wbwtc-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-tire-wheel-comparison' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwtc_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-tire-wheel-comparison' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwtc-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-tire-wheel-comparison' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwtc-body">
				<div class="wbwtc-main">
				<form method="post" action="options.php" id="wbwtc-form">
					<?php settings_fields( 'wbwtc_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change the sizes and the speed, but not the warning limit.', 'wbw-tire-wheel-comparison' ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'original', __( 'Original size', 'wbw-tire-wheel-comparison' ) );
							self::input( $o, 'original', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'As printed on the tire, for example 225/45R17.', 'wbw-tire-wheel-comparison' ) . '</p></td></tr>';
							self::row( 'new', __( 'New size', 'wbw-tire-wheel-comparison' ) );
							self::input( $o, 'new', '', 'regular-text' );
							echo '</td></tr>';
							self::row( 'limit', __( 'Warning limit', 'wbw-tire-wheel-comparison' ) );
							self::input( $o, 'limit', '%' );
							echo '<p class="description">' . esc_html__( 'Visitors see a warning when the overall diameter differs by more than this. 3% is a common rule of thumb; rules differ by country and vehicle.', 'wbw-tire-wheel-comparison' ) . '</p></td></tr>';
							self::row( 'speed', __( 'Speed on the speedometer', 'wbw-tire-wheel-comparison' ) );
							self::input( $o, 'speed' );
							self::select( $o, 'speed_unit', WBWTC_Core::speed_units(), __( 'Speed unit', 'wbw-tire-wheel-comparison' ) );
							echo '</td></tr>';
							self::row( 'unit', __( 'Show results in', 'wbw-tire-wheel-comparison' ) );
							self::select( $o, 'unit', WBWTC_Core::units() );
							echo '</td></tr>';
							?>
						</table>
					</section>

					<section data-panel="display">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'title', __( 'Title', 'wbw-tire-wheel-comparison' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-tire-wheel-comparison' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-tire-wheel-comparison' ) );
							self::check( $o, 'drawing', __( 'Drawing of both tires, to scale', 'wbw-tire-wheel-comparison' ) );
							self::check( $o, 'print', __( 'Print button', 'wbw-tire-wheel-comparison' ) );
							echo '</td></tr>';
							self::row( 'disclaimer', __( 'Note under the results', 'wbw-tire-wheel-comparison' ) );
							printf( '<textarea id="wbwtc_disclaimer" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'disclaimer' ) ), esc_textarea( $o['disclaimer'] ) );
							echo '<p class="description">' . esc_html__( 'Keep a note that the comparison is not an approval for a vehicle.', 'wbw-tire-wheel-comparison' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwtc-presets"><strong><?php esc_html_e( 'Presets', 'wbw-tire-wheel-comparison' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-tire-wheel-comparison' ), '--wbwtc-a' ),
								'background' => array( __( 'Background', 'wbw-tire-wheel-comparison' ), '--wbwtc-bg' ),
								'text'       => array( __( 'Text', 'wbw-tire-wheel-comparison' ), '--wbwtc-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwtc-color" id="wbwtc_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWTC_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwtc-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-tire-wheel-comparison' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-tire-wheel-comparison' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-tire-wheel-comparison' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The calculator never stores what visitors type.', 'wbw-tire-wheel-comparison' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-tire-wheel-comparison' ); ?></h2>
						<p><button type="submit" form="wbwtc-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-tire-wheel-comparison' ); ?></button></p>
					</section>

					<div class="wbwtc-save"><?php submit_button( __( 'Save changes', 'wbw-tire-wheel-comparison' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwtc-reset">
					<input type="hidden" name="action" value="wbwtc_reset">
					<?php wp_nonce_field( 'wbwtc_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwtc-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-tire-wheel-comparison' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-tire-wheel-comparison' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-tire-wheel-comparison' ); ?></p>
					<?php echo WBWTC_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set the sizes and the limit', 'wbw-tire-wheel-comparison' ), __( 'Enter two tire sizes your visitors often compare, and the difference in percent that shows a warning.', 'wbw-tire-wheel-comparison' ) ),
			array( __( 'Choose what to show', 'wbw-tire-wheel-comparison' ), __( 'Turn the drawing and the print button on or off on the Display tab.', 'wbw-tire-wheel-comparison' ) ),
			array( __( 'Add it to a page', 'wbw-tire-wheel-comparison' ), __( 'Gutenberg: add the “WBW Tire and Wheel Comparison Calculator” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-tire-wheel-comparison' ) ),
			array( __( 'Renew your key', 'wbw-tire-wheel-comparison' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the calculator is switched off; your settings are kept.', 'wbw-tire-wheel-comparison' ) ),
		);
		$atts  = array(
			'original, new'     => __( 'The two tire sizes, for example 225/45R17', 'wbw-tire-wheel-comparison' ),
			'limit'             => __( 'Warning limit in percent, instead of the one in your settings', 'wbw-tire-wheel-comparison' ),
			'speed, speed_unit' => __( 'Speed on the speedometer, in kmh or mph', 'wbw-tire-wheel-comparison' ),
			'unit'              => __( 'mm or in', 'wbw-tire-wheel-comparison' ),
			'title'             => __( 'Your own title, or none to hide it', 'wbw-tire-wheel-comparison' ),
			'drawing, print'    => __( 'yes or no', 'wbw-tire-wheel-comparison' ),
		);
		echo '<ol class="wbwtc-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-tire-wheel-comparison' ) . '</h2>';
		echo '<pre>[wbw_tire_wheel_comparison]</pre>';
		echo '<pre>[wbw_tire_wheel_comparison original="205/55R16" new="225/45R17"]</pre>';
		echo '<pre>[wbw_tire_wheel_comparison original="265/70R17" new="285/70R17" unit="in" speed="60" speed_unit="mph" limit="2"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-tire-wheel-comparison' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-tire-wheel-comparison' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the results are worked out', 'wbw-tire-wheel-comparison' ) . '</h2>';
		echo '<p>' . esc_html__( 'Overall diameter = rim diameter × 25.4 + 2 × width × aspect ratio ÷ 100. Circumference = diameter × 3.1416. Real speed = speed shown × new diameter ÷ original diameter, if the speedometer is exact with the original tire. Ground clearance changes by half the diameter difference.', 'wbw-tire-wheel-comparison' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-tire-wheel-comparison-plugin/">' . esc_html__( 'Full tutorial', 'wbw-tire-wheel-comparison' ) . '</a></p>';
	}
}
