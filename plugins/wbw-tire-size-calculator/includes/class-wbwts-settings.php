<?php
/**
 * Settings → Tire Size Calculator: starting size, display, colours, data and How to Use.
 *
 * @package WBWTireSize
 */

defined( 'ABSPATH' ) || exit;

class WBWTS_Settings {

	const PAGE = 'wbw-tire-size-calculator';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwts_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWTS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Tire Size Calculator', 'wbw-tire-size-calculator' ), __( 'Tire Size Calculator', 'wbw-tire-size-calculator' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-tire-size-calculator' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwts_group',
			WBWTS_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in   = is_array( $in ) ? $in : array();
		$d    = WBWTS_Core::defaults();
		$text = static function ( $key ) use ( $in, $d ) {
			return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : $d[ $key ];
		};
		$size = WBWTS_Core::parse_size( $text( 'size' ) );
		if ( ! $size && function_exists( 'add_settings_error' ) ) {
			add_settings_error( WBWTS_Core::OPTION, 'size', __( 'That tire size could not be read, so the starting size was kept. Enter it like 225/45R17.', 'wbw-tire-size-calculator' ) );
		}
		$out = array(
			'title'      => $text( 'title' ),
			'disclaimer' => $text( 'disclaimer' ),
			'size'       => $size ? WBWTS_Core::notation( $size ) : WBWTS_Core::options()['size'],
			'unit'       => isset( $in['unit'] ) && is_string( $in['unit'] ) && isset( WBWTS_Core::units()[ $in['unit'] ] ) ? $in['unit'] : $d['unit'],
		);
		foreach ( array( 'drawing', 'explain', 'print', 'delete_data' ) as $key ) {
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
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-tire-size-calculator' ), 403 );
		}
		check_admin_referer( 'wbwts_reset' );
		delete_option( WBWTS_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwts_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwts' );
		wp_enqueue_script( 'wbwts' );
		wp_enqueue_style( 'wbwts-admin', WBWTS_URL . 'assets/admin.css', array(), WBWTS_VERSION );
		wp_enqueue_script( 'wbwts-admin', WBWTS_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWTS_VERSION, true );
		wp_localize_script(
			'wbwts-admin',
			'WBWTS_ADMIN',
			array(
				'reset' => __( 'Put every setting back to its original value? Your license key is kept.', 'wbw-tire-size-calculator' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWTS_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwts_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwts_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwts_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Rim Gold', 'wbw-tire-size-calculator' ) => array( '#a16207', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-tire-size-calculator' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Eco Green', 'wbw-tire-size-calculator' )     => array( '#047857', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-tire-size-calculator' )   => array( '#22d3ee', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-tire-size-calculator' )       => array( '#1f2937', '#f8fafc', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = WBWTS_Core::options();
		$tabs = array(
			'start'   => __( 'Starting size', 'wbw-tire-size-calculator' ),
			'display' => __( 'Display', 'wbw-tire-size-calculator' ),
			'colours' => __( 'Colours', 'wbw-tire-size-calculator' ),
			'data'    => __( 'Reset and data', 'wbw-tire-size-calculator' ),
			'how-to'  => __( 'How to Use', 'wbw-tire-size-calculator' ),
		);
		?>
		<div class="wrap wbwts-admin">
			<hr class="wp-header-end">
			<div class="wbwts-hero">
				<div class="wbwts-logo">WBW</div>
				<div class="wbwts-hero-t">
					<h1><?php esc_html_e( 'WBW Tire Size Calculator', 'wbw-tire-size-calculator' ); ?> <span class="wbwts-ver">v<?php echo esc_html( WBWTS_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Explain any tire size: diameter, sidewall, circumference and revolutions.', 'wbw-tire-size-calculator' ); ?></p>
				</div>
				<a class="wbwts-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-tire-size-calculator' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwts_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-tire-size-calculator' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwts-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-tire-size-calculator' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwts-body">
				<div class="wbwts-main">
				<form method="post" action="options.php" id="wbwts-form">
					<?php settings_fields( 'wbwts_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change it.', 'wbw-tire-size-calculator' ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'size', __( 'Tire size', 'wbw-tire-size-calculator' ) );
							self::input( $o, 'size', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'As printed on the tire, for example 225/45R17.', 'wbw-tire-size-calculator' ) . '</p></td></tr>';
							self::row( 'unit', __( 'Show results in', 'wbw-tire-size-calculator' ) );
							self::select( $o, 'unit', WBWTS_Core::units() );
							echo '<p class="description">' . esc_html__( 'The other unit is shown in small text next to it.', 'wbw-tire-size-calculator' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="display">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'title', __( 'Title', 'wbw-tire-size-calculator' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-tire-size-calculator' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-tire-size-calculator' ) );
							self::check( $o, 'drawing', __( 'Drawing of the tire, to scale', 'wbw-tire-size-calculator' ) );
							self::check( $o, 'explain', __( 'What each measurement means', 'wbw-tire-size-calculator' ) );
							self::check( $o, 'print', __( 'Print button', 'wbw-tire-size-calculator' ) );
							echo '</td></tr>';
							self::row( 'disclaimer', __( 'Note under the results', 'wbw-tire-size-calculator' ) );
							printf( '<textarea id="wbwts_disclaimer" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'disclaimer' ) ), esc_textarea( $o['disclaimer'] ) );
							echo '<p class="description">' . esc_html__( 'Keep a note that visitors must check the sizes approved for their vehicle.', 'wbw-tire-size-calculator' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwts-presets"><strong><?php esc_html_e( 'Presets', 'wbw-tire-size-calculator' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-tire-size-calculator' ), '--wbwts-a' ),
								'background' => array( __( 'Background', 'wbw-tire-size-calculator' ), '--wbwts-bg' ),
								'text'       => array( __( 'Text', 'wbw-tire-size-calculator' ), '--wbwts-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwts-color" id="wbwts_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWTS_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwts-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-tire-size-calculator' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-tire-size-calculator' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings and license key', 'wbw-tire-size-calculator' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The calculator never stores what visitors type.', 'wbw-tire-size-calculator' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-tire-size-calculator' ); ?></h2>
						<p><button type="submit" form="wbwts-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-tire-size-calculator' ); ?></button></p>
					</section>

					<div class="wbwts-save"><?php submit_button( __( 'Save changes', 'wbw-tire-size-calculator' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwts-reset">
					<input type="hidden" name="action" value="wbwts_reset">
					<?php wp_nonce_field( 'wbwts_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwts-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-tire-size-calculator' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-tire-size-calculator' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-tire-size-calculator' ); ?></p>
					<?php echo WBWTS_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Set the starting size', 'wbw-tire-size-calculator' ), __( 'Enter a tire size your visitors often use, and choose millimeters or inches.', 'wbw-tire-size-calculator' ) ),
			array( __( 'Choose what to show', 'wbw-tire-size-calculator' ), __( 'Turn the drawing, the explanations and the print button on or off on the Display tab.', 'wbw-tire-size-calculator' ) ),
			array( __( 'Add it to a page', 'wbw-tire-size-calculator' ), __( 'Gutenberg: add the “WBW Tire Size Calculator” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-tire-size-calculator' ) ),
			array( __( 'Renew your key', 'wbw-tire-size-calculator' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the calculator is switched off; your settings are kept.', 'wbw-tire-size-calculator' ) ),
		);
		$atts  = array(
			'size'                    => __( 'Starting tire size, for example 225/45R17', 'wbw-tire-size-calculator' ),
			'width, ratio, rim'       => __( 'The same three numbers one by one: mm, percent and inches', 'wbw-tire-size-calculator' ),
			'unit'                    => __( 'mm or in', 'wbw-tire-size-calculator' ),
			'title'                   => __( 'Your own title, or none to hide it', 'wbw-tire-size-calculator' ),
			'drawing, explain, print' => __( 'yes or no', 'wbw-tire-size-calculator' ),
		);
		echo '<ol class="wbwts-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-tire-size-calculator' ) . '</h2>';
		echo '<pre>[wbw_tire_size_calculator]</pre>';
		echo '<pre>[wbw_tire_size_calculator size="205/55R16" unit="in"]</pre>';
		echo '<pre>[wbw_tire_size_calculator width="265" ratio="70" rim="17" title="none" explain="no"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-tire-size-calculator' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-tire-size-calculator' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the results are worked out', 'wbw-tire-size-calculator' ) . '</h2>';
		echo '<p>' . esc_html__( 'Sidewall height = width × aspect ratio ÷ 100. Overall diameter = rim diameter × 25.4 + 2 × sidewall height. Circumference = diameter × 3.1416. Revolutions per km = 1,000,000 ÷ circumference in mm; per mile = 1,609,344 ÷ circumference in mm.', 'wbw-tire-size-calculator' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-tire-size-calculator-plugin/">' . esc_html__( 'Full tutorial', 'wbw-tire-size-calculator' ) . '</a></p>';
	}
}
