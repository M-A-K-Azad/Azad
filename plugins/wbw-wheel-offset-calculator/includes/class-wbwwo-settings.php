<?php
/**
 * Settings → Wheel Offset Calculator: starting sizes, display, colours, data and How to Use.
 *
 * @package WBWWheelOffset
 */

defined( 'ABSPATH' ) || exit;

class WBWWO_Settings {

	const PAGE = 'wbw-wheel-offset-calculator';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwwo_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWWO_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Wheel Offset Calculator', 'wbw-wheel-offset-calculator' ), __( 'Wheel Offset Calculator', 'wbw-wheel-offset-calculator' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-wheel-offset-calculator' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwwo_group',
			WBWWO_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in   = is_array( $in ) ? $in : array();
		$d    = WBWWO_Core::defaults();
		$text = static function ( $key ) use ( $in, $d ) {
			return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : $d[ $key ];
		};
		$now  = WBWWO_Core::options();
		$out  = array(
			'title'      => $text( 'title' ),
			'disclaimer' => $text( 'disclaimer' ),
			'unit'       => isset( WBWWO_Core::units()[ $text( 'unit' ) ] ) ? $text( 'unit' ) : $d['unit'],
		);
		$bad  = false;
		foreach ( WBWWO_Core::NUMBERS as $key => $limit ) {
			$n           = WBWWO_Core::number( $text( $key ), WBWWO_Core::LIMITS[ $limit ], null );
			$bad         = $bad || null === $n;
			$out[ $key ] = null === $n ? $now[ $key ] : $n;
		}
		if ( $bad && function_exists( 'add_settings_error' ) ) {
			add_settings_error( WBWWO_Core::OPTION, 'number', __( 'A number could not be used, so the earlier one was kept. Width: 3 to 20 inches. Offset: -150 to 150 mm. Rim: 4 to 30 inches.', 'wbw-wheel-offset-calculator' ) );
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
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-wheel-offset-calculator' ), 403 );
		}
		check_admin_referer( 'wbwwo_reset' );
		delete_option( WBWWO_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwwo_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwwo' );
		wp_enqueue_script( 'wbwwo' );
		wp_enqueue_style( 'wbwwo-admin', WBWWO_URL . 'assets/admin.css', array(), WBWWO_VERSION );
		wp_enqueue_script( 'wbwwo-admin', WBWWO_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWWO_VERSION, true );
		wp_localize_script(
			'wbwwo-admin',
			'WBWWO_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-wheel-offset-calculator' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWWO_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwwo_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwwo_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwwo_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Alloy Teal', 'wbw-wheel-offset-calculator' ) => array( '#0e7490', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-wheel-offset-calculator' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Eco Green', 'wbw-wheel-offset-calculator' )     => array( '#047857', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-wheel-offset-calculator' )   => array( '#22d3ee', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-wheel-offset-calculator' )       => array( '#1f2937', '#f8fafc', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = WBWWO_Core::options();
		$tabs = array(
			'start'   => __( 'Starting wheels', 'wbw-wheel-offset-calculator' ),
			'display' => __( 'Display', 'wbw-wheel-offset-calculator' ),
			'colours' => __( 'Colours', 'wbw-wheel-offset-calculator' ),
			'data'    => __( 'Reset and data', 'wbw-wheel-offset-calculator' ),
			'how-to'  => __( 'How to Use', 'wbw-wheel-offset-calculator' ),
		);
		?>
		<div class="wrap wbwwo-admin">
			<hr class="wp-header-end">
			<div class="wbwwo-hero">
				<div class="wbwwo-logo">WBW</div>
				<div class="wbwwo-hero-t">
					<h1><?php esc_html_e( 'WBW Wheel Offset Calculator', 'wbw-wheel-offset-calculator' ); ?> <span class="wbwwo-ver">v<?php echo esc_html( WBWWO_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Compare the width and offset of two wheels: outer edge, inner clearance and wheel position.', 'wbw-wheel-offset-calculator' ); ?></p>
				</div>
				<a class="wbwwo-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-wheel-offset-calculator' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwwo_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-wheel-offset-calculator' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwwo-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-wheel-offset-calculator' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwwo-body">
				<div class="wbwwo-main">
				<form method="post" action="options.php" id="wbwwo-form">
					<?php settings_fields( 'wbwwo_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change every number.', 'wbw-wheel-offset-calculator' ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'original_width', __( 'Original wheel: width', 'wbw-wheel-offset-calculator' ) );
							self::input( $o, 'original_width', __( 'inches', 'wbw-wheel-offset-calculator' ) );
							echo '</td></tr>';
							self::row( 'original_offset', __( 'Original wheel: offset (ET)', 'wbw-wheel-offset-calculator' ) );
							self::input( $o, 'original_offset', 'mm' );
							echo '<p class="description">' . esc_html__( 'Stamped on the wheel, for example ET45. It can be negative.', 'wbw-wheel-offset-calculator' ) . '</p></td></tr>';
							self::row( 'new_width', __( 'New wheel: width', 'wbw-wheel-offset-calculator' ) );
							self::input( $o, 'new_width', __( 'inches', 'wbw-wheel-offset-calculator' ) );
							echo '</td></tr>';
							self::row( 'new_offset', __( 'New wheel: offset (ET)', 'wbw-wheel-offset-calculator' ) );
							self::input( $o, 'new_offset', 'mm' );
							echo '</td></tr>';
							self::row( 'rim', __( 'Rim diameter', 'wbw-wheel-offset-calculator' ) );
							self::input( $o, 'rim', __( 'inches', 'wbw-wheel-offset-calculator' ) );
							echo '<p class="description">' . esc_html__( 'Used for the drawing only.', 'wbw-wheel-offset-calculator' ) . '</p></td></tr>';
							self::row( 'unit', __( 'Show results in', 'wbw-wheel-offset-calculator' ) );
							self::select( $o, 'unit', WBWWO_Core::units() );
							echo '</td></tr>';
							?>
						</table>
					</section>

					<section data-panel="display">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'title', __( 'Title', 'wbw-wheel-offset-calculator' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-wheel-offset-calculator' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-wheel-offset-calculator' ) );
							self::check( $o, 'drawing', __( 'Drawing of both wheels, to scale', 'wbw-wheel-offset-calculator' ) );
							self::check( $o, 'print', __( 'Print button', 'wbw-wheel-offset-calculator' ) );
							echo '</td></tr>';
							self::row( 'disclaimer', __( 'Note under the results', 'wbw-wheel-offset-calculator' ) );
							printf( '<textarea id="wbwwo_disclaimer" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'disclaimer' ) ), esc_textarea( $o['disclaimer'] ) );
							echo '<p class="description">' . esc_html__( 'Keep a note that real clearance depends on the suspension, brakes, body and tires.', 'wbw-wheel-offset-calculator' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwwo-presets"><strong><?php esc_html_e( 'Presets', 'wbw-wheel-offset-calculator' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-wheel-offset-calculator' ), '--wbwwo-a' ),
								'background' => array( __( 'Background', 'wbw-wheel-offset-calculator' ), '--wbwwo-bg' ),
								'text'       => array( __( 'Text', 'wbw-wheel-offset-calculator' ), '--wbwwo-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwwo-color" id="wbwwo_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWWO_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwwo-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-wheel-offset-calculator' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-wheel-offset-calculator' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-wheel-offset-calculator' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The calculator never stores what visitors type.', 'wbw-wheel-offset-calculator' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-wheel-offset-calculator' ); ?></h2>
						<p><button type="submit" form="wbwwo-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-wheel-offset-calculator' ); ?></button></p>
					</section>

					<div class="wbwwo-save"><?php submit_button( __( 'Save changes', 'wbw-wheel-offset-calculator' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwwo-reset">
					<input type="hidden" name="action" value="wbwwo_reset">
					<?php wp_nonce_field( 'wbwwo_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwwo-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-wheel-offset-calculator' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-wheel-offset-calculator' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-wheel-offset-calculator' ); ?></p>
					<?php echo WBWWO_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set the starting wheels', 'wbw-wheel-offset-calculator' ), __( 'Enter the width and offset of two wheels your visitors often compare.', 'wbw-wheel-offset-calculator' ) ),
			array( __( 'Choose what to show', 'wbw-wheel-offset-calculator' ), __( 'Turn the drawing and the print button on or off on the Display tab.', 'wbw-wheel-offset-calculator' ) ),
			array( __( 'Add it to a page', 'wbw-wheel-offset-calculator' ), __( 'Gutenberg: add the “WBW Wheel Offset Calculator” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-wheel-offset-calculator' ) ),
			array( __( 'Renew your key', 'wbw-wheel-offset-calculator' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the calculator is switched off; your settings are kept.', 'wbw-wheel-offset-calculator' ) ),
		);
		$atts  = array(
			'original_width, new_width'   => __( 'Wheel width in inches, for example 7.5', 'wbw-wheel-offset-calculator' ),
			'original_offset, new_offset' => __( 'Offset (ET) in mm, for example 45 or -12', 'wbw-wheel-offset-calculator' ),
			'rim'                         => __( 'Rim diameter in inches, for the drawing', 'wbw-wheel-offset-calculator' ),
			'unit'                        => __( 'mm or in', 'wbw-wheel-offset-calculator' ),
			'title'                       => __( 'Your own title, or none to hide it', 'wbw-wheel-offset-calculator' ),
			'drawing, print'              => __( 'yes or no', 'wbw-wheel-offset-calculator' ),
		);
		echo '<ol class="wbwwo-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-wheel-offset-calculator' ) . '</h2>';
		echo '<pre>[wbw_wheel_offset_calculator]</pre>';
		echo '<pre>[wbw_wheel_offset_calculator original_width="7" original_offset="40" new_width="8" new_offset="30" rim="17"]</pre>';
		echo '<pre>[wbw_wheel_offset_calculator new_width="9" new_offset="-12" unit="in" title="none"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-wheel-offset-calculator' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-wheel-offset-calculator' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the results are worked out', 'wbw-wheel-offset-calculator' ) . '</h2>';
		echo '<p>' . esc_html__( 'Mounting face to inner edge = width × 25.4 ÷ 2 + offset. Mounting face to outer edge = width × 25.4 ÷ 2 − offset. The outer edge, the inner clearance and the wheel position are the differences between the two wheels. The width is the nominal width between the tire beads, so the lips of the rim are not included.', 'wbw-wheel-offset-calculator' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-wheel-offset-calculator-plugin/">' . esc_html__( 'Full tutorial', 'wbw-wheel-offset-calculator' ) . '</a></p>';
	}
}
