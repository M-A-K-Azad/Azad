<?php
/**
 * Vehicle Specs → Settings: directory, units, colours, data and How to Use.
 *
 * @package WBWVehicleSpecs
 */

defined( 'ABSPATH' ) || exit;

class WBWVS_Settings {

	const PAGE = 'wbwvs-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 11 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwvs_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWVS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return WBWVS_Admin::list_url( array( 'page' => self::PAGE ) );
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . WBWVS_Data::TYPE, __( 'WBW Vehicle Specification Database', 'wbw-vehicle-specification-database' ), __( 'Settings', 'wbw-vehicle-specification-database' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-vehicle-specification-database' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwvs_group',
			WBWVS_Data::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	private static function choices( $key ) {
		$lists = array(
			'units'   => array(
				'metric' => __( 'Metric: mm, kg, L, Nm, L/100 km', 'wbw-vehicle-specification-database' ),
				'us'     => __( 'US: in, lb, cu ft, lb-ft, US MPG', 'wbw-vehicle-specification-database' ),
				'uk'     => __( 'UK: mm, kg, L, lb-ft, UK MPG', 'wbw-vehicle-specification-database' ),
			),
			'power'   => array(
				'hp' => __( 'hp (horsepower)', 'wbw-vehicle-specification-database' ),
				'ps' => __( 'PS (metric horsepower)', 'wbw-vehicle-specification-database' ),
				'kw' => __( 'kW (kilowatt)', 'wbw-vehicle-specification-database' ),
			),
			'economy' => array(
				'auto'   => __( 'The same as the units above', 'wbw-vehicle-specification-database' ),
				'kml'    => __( 'km/L', 'wbw-vehicle-specification-database' ),
				'l100km' => __( 'L/100 km', 'wbw-vehicle-specification-database' ),
				'usmpg'  => __( 'US MPG', 'wbw-vehicle-specification-database' ),
				'ukmpg'  => __( 'UK MPG', 'wbw-vehicle-specification-database' ),
			),
			'columns' => array( 1 => '1', 2 => '2', 3 => '3', 4 => '4' ),
			'sort'    => WBWVS_Data::sorts(),
		);
		return $lists[ $key ];
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWVS_Data::defaults();
		$now = WBWVS_Data::options();
		$out = array();
		foreach ( array( 'title', 'note' ) as $key ) {
			$out[ $key ] = isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : $d[ $key ];
		}
		foreach ( array( 'units', 'power', 'economy', 'sort', 'columns' ) as $key ) {
			$out[ $key ] = isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) && isset( self::choices( $key )[ $in[ $key ] ] ) ? $in[ $key ] : $now[ $key ];
		}
		$out['columns'] = (int) $out['columns'];
		$n              = isset( $in['per_page'] ) ? WBWVS_Data::number( $in['per_page'] ) : null;
		if ( $n >= 1 && $n <= 100 ) {
			$out['per_page'] = (int) $n;
		} else {
			$out['per_page'] = $now['per_page'];
			if ( function_exists( 'add_settings_error' ) ) {
				add_settings_error( WBWVS_Data::OPTION, 'per_page', __( 'Vehicles per page must be from 1 to 100. The earlier number was kept.', 'wbw-vehicle-specification-database' ) );
			}
		}
		$out['filters'] = array_values( array_intersect( array( 'make', 'model', 'year' ), isset( $in['filters'] ) ? (array) $in['filters'] : array() ) );
		$base           = isset( $in['base'] ) && is_scalar( $in['base'] ) ? sanitize_title( $in['base'] ) : '';
		$out['base']    = $base ? $base : $d['base'];
		$out['page']    = isset( $in['page'] ) && 'page' === get_post_type( absint( $in['page'] ) ) ? absint( $in['page'] ) : 0;
		foreach ( array( 'both', 'search', 'facts', 'source', 'delete_data' ) as $key ) {
			$out[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
		}
		foreach ( array( 'accent', 'background', 'text' ) as $key ) {
			$c           = isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
			$out[ $key ] = $c ? $c : $d[ $key ];
		}
		return $out;
	}

	/** Back to the original settings. Vehicles stay. */
	public static function reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-vehicle-specification-database' ), 403 );
		}
		check_admin_referer( 'wbwvs_reset' );
		delete_option( WBWVS_Data::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwvs_reset', 1, self::url() ) );
		exit;
	}

	public static function assets() {
		$screen = get_current_screen();
		if ( ! $screen || WBWVS_Data::TYPE . '_page_' . self::PAGE !== $screen->id ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwvs-admin', WBWVS_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWVS_VERSION, true );
		wp_localize_script( 'wbwvs-admin', 'WBWVS_ADMIN', array( 'reset' => __( 'Put every setting back to its original value? Your vehicles and your license key are kept.', 'wbw-vehicle-specification-database' ) ) );
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWVS_Data::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $class = 'small-text' ) {
		printf( '<input type="text" id="wbwvs_%1$s" class="%2$s" name="%3$s" value="%4$s">', esc_attr( $key ), esc_attr( $class ), esc_attr( self::name( $key ) ), esc_attr( (string) $o[ $key ] ) );
	}

	private static function select( $o, $key ) {
		printf( '<select id="wbwvs_%1$s" name="%2$s">', esc_attr( $key ), esc_attr( self::name( $key ) ) );
		foreach ( self::choices( $key ) as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( (string) $o[ $key ], (string) $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwvs_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Pit Lane Teal', 'wbw-vehicle-specification-database' ) => array( '#0f766e', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-vehicle-specification-database' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Racing Red', 'wbw-vehicle-specification-database' )    => array( '#b91c1c', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-vehicle-specification-database' )   => array( '#22d3ee', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-vehicle-specification-database' )       => array( '#1f2937', '#f8fafc', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = WBWVS_Data::options();
		$tabs = array(
			'directory' => __( 'Directory', 'wbw-vehicle-specification-database' ),
			'vehicle'   => __( 'Vehicle pages', 'wbw-vehicle-specification-database' ),
			'units'     => __( 'Units', 'wbw-vehicle-specification-database' ),
			'colours'   => __( 'Colours', 'wbw-vehicle-specification-database' ),
			'data'      => __( 'Reset and data', 'wbw-vehicle-specification-database' ),
			'how-to'    => __( 'How to Use', 'wbw-vehicle-specification-database' ),
		);
		?>
		<div class="wrap wbwvs-admin">
			<hr class="wp-header-end">
			<div class="wbwvs-hero">
				<div class="wbwvs-logo">WBW</div>
				<div class="wbwvs-hero-t">
					<h1><?php esc_html_e( 'WBW Vehicle Specification Database', 'wbw-vehicle-specification-database' ); ?> <span class="wbwvs-ver">v<?php echo esc_html( WBWVS_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Your vehicles, a searchable directory and a page for each vehicle.', 'wbw-vehicle-specification-database' ); ?></p>
				</div>
				<a class="wbwvs-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-vehicle-specification-database' ); ?></a>
			</div>
			<?php settings_errors(); ?>
			<?php if ( isset( $_GET['wbwvs_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-vehicle-specification-database' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwvs-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-vehicle-specification-database' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwvs-body">
				<div class="wbwvs-col">
				<form method="post" action="options.php" id="wbwvs-form">
					<?php settings_fields( 'wbwvs_group' ); ?>

					<section data-panel="directory">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'title', __( 'Title', 'wbw-vehicle-specification-database' ) );
							self::input( $o, 'title', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-vehicle-specification-database' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-vehicle-specification-database' ) );
							self::check( $o, 'search', __( 'Search box', 'wbw-vehicle-specification-database' ) );
							foreach ( array( 'make' => __( 'Filter by make', 'wbw-vehicle-specification-database' ), 'model' => __( 'Filter by model', 'wbw-vehicle-specification-database' ), 'year' => __( 'Filter by year', 'wbw-vehicle-specification-database' ) ) as $key => $label ) {
								printf( '<label><input type="checkbox" name="%1$s[]" value="%2$s" %3$s> %4$s</label><br>', esc_attr( self::name( 'filters' ) ), esc_attr( $key ), checked( in_array( $key, $o['filters'], true ), true, false ), esc_html( $label ) );
							}
							echo '</td></tr>';
							self::row( 'sort', __( 'Order', 'wbw-vehicle-specification-database' ) );
							self::select( $o, 'sort' );
							echo '</td></tr>';
							self::row( 'per_page', __( 'Vehicles per page', 'wbw-vehicle-specification-database' ) );
							self::input( $o, 'per_page' );
							echo '</td></tr>';
							self::row( 'columns', __( 'Columns on a wide screen', 'wbw-vehicle-specification-database' ) );
							self::select( $o, 'columns' );
							echo '</td></tr>';
							?>
						</table>
					</section>

					<section data-panel="vehicle">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'base', __( 'Address of vehicle pages', 'wbw-vehicle-specification-database' ) );
							echo '<code>' . esc_html( home_url( '/' ) ) . '</code>';
							self::input( $o, 'base', 'regular-text' );
							echo '<code>/…/</code><p class="description">' . esc_html__( 'Change it before you share links: old addresses stop working.', 'wbw-vehicle-specification-database' ) . '</p></td></tr>';
							self::row( 'page', __( 'Page with your directory', 'wbw-vehicle-specification-database' ) );
							wp_dropdown_pages(
								array(
									'name'              => esc_attr( self::name( 'page' ) ),
									'id'                => 'wbwvs_page',
									'selected'          => (int) $o['page'],
									'show_option_none'  => esc_html__( 'None', 'wbw-vehicle-specification-database' ),
									'option_none_value' => '0',
								)
							);
							echo '<p class="description">' . esc_html__( 'Each vehicle page then gets a link back to all vehicles.', 'wbw-vehicle-specification-database' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-vehicle-specification-database' ) );
							self::check( $o, 'facts', __( 'Key facts at the top', 'wbw-vehicle-specification-database' ) );
							self::check( $o, 'source', __( 'Source of the data', 'wbw-vehicle-specification-database' ) );
							echo '</td></tr>';
							self::row( 'note', __( 'Note under the tables', 'wbw-vehicle-specification-database' ) );
							printf( '<textarea id="wbwvs_note" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'note' ) ), esc_textarea( $o['note'] ) );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-vehicle-specification-database' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="units">
						<p><?php esc_html_e( 'You type and visitors see numbers in these units. When you change them, saved numbers are converted, not lost.', 'wbw-vehicle-specification-database' ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'units', __( 'Units', 'wbw-vehicle-specification-database' ) );
							self::select( $o, 'units' );
							echo '</td></tr>';
							self::row( 'power', __( 'Horsepower in', 'wbw-vehicle-specification-database' ) );
							self::select( $o, 'power' );
							echo '</td></tr>';
							self::row( 'economy', __( 'Fuel economy in', 'wbw-vehicle-specification-database' ) );
							self::select( $o, 'economy' );
							echo '</td></tr>';
							self::row( '', __( 'Second unit', 'wbw-vehicle-specification-database' ) );
							self::check( $o, 'both', __( 'Also show the other unit, for example 1,000 mm (39.4 in)', 'wbw-vehicle-specification-database' ) );
							echo '</td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwvs-presets"><strong><?php esc_html_e( 'Presets', 'wbw-vehicle-specification-database' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-vehicle-specification-database' ), '--wbwvs-a' ),
								'background' => array( __( 'Background', 'wbw-vehicle-specification-database' ), '--wbwvs-bg' ),
								'text'       => array( __( 'Text', 'wbw-vehicle-specification-database' ), '--wbwvs-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwvs-color" id="wbwvs_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWVS_Data::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwvs-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-vehicle-specification-database' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-vehicle-specification-database' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete all vehicles, the settings and the license key', 'wbw-vehicle-specification-database' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. On: export your vehicles first. Pictures always stay in your Media Library.', 'wbw-vehicle-specification-database' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-vehicle-specification-database' ); ?></h2>
						<p><button type="submit" form="wbwvs-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-vehicle-specification-database' ); ?></button></p>
						<p class="description"><?php esc_html_e( 'Your vehicles are not changed.', 'wbw-vehicle-specification-database' ); ?></p>
					</section>

					<div class="wbwvs-save"><?php submit_button( __( 'Save changes', 'wbw-vehicle-specification-database' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwvs-reset">
					<input type="hidden" name="action" value="wbwvs_reset">
					<?php wp_nonce_field( 'wbwvs_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwvs-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-vehicle-specification-database' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-vehicle-specification-database' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-vehicle-specification-database' ); ?></p>
					<?php echo WBWVS_Front::directory( array( 'per_page' => 2 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in directory(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Choose your units', 'wbw-vehicle-specification-database' ), __( 'On the Units tab, choose metric, US or UK units before you type the first numbers.', 'wbw-vehicle-specification-database' ) ),
			array( __( 'Add vehicles', 'wbw-vehicle-specification-database' ), __( 'Vehicle Specs → Add vehicle. Or fill in the CSV template and upload it under Import / Export.', 'wbw-vehicle-specification-database' ) ),
			array( __( 'Show the directory', 'wbw-vehicle-specification-database' ), __( 'Add the “WBW Vehicle Directory” block to a page, or paste the shortcode into a Shortcode widget of Elementor or another builder.', 'wbw-vehicle-specification-database' ) ),
			array( __( 'Choose that page', 'wbw-vehicle-specification-database' ), __( 'On the Vehicle pages tab, choose the page with your directory. Each vehicle page then links back to it.', 'wbw-vehicle-specification-database' ) ),
			array( __( 'Feature vehicles', 'wbw-vehicle-specification-database' ), __( 'Click the star in the list of vehicles. Featured vehicles come first and can have their own list.', 'wbw-vehicle-specification-database' ) ),
			array( __( 'Renew your key', 'wbw-vehicle-specification-database' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the directory and the vehicle pages are switched off; your vehicles are kept.', 'wbw-vehicle-specification-database' ) ),
		);
		$atts  = array(
			'make, model, year' => __( 'Only these vehicles, for example make="Your make"', 'wbw-vehicle-specification-database' ),
			'featured'          => __( 'yes: only featured vehicles, without the search', 'wbw-vehicle-specification-database' ),
			'search'            => __( 'yes or no: the search box and the filters', 'wbw-vehicle-specification-database' ),
			'sort'              => __( 'featured, newest, oldest or name', 'wbw-vehicle-specification-database' ),
			'per_page'          => __( 'Vehicles per page, 1 to 100', 'wbw-vehicle-specification-database' ),
			'columns'           => __( 'Columns on a wide screen, 1 to 4', 'wbw-vehicle-specification-database' ),
			'title'             => __( 'Your own title, or none to hide it', 'wbw-vehicle-specification-database' ),
		);
		$one   = array(
			'id'     => __( 'The number of the vehicle, from the Shortcode column of the list', 'wbw-vehicle-specification-database' ),
			'title'  => __( 'Your own title, or none to hide it', 'wbw-vehicle-specification-database' ),
			'images' => __( 'yes or no: the pictures', 'wbw-vehicle-specification-database' ),
		);
		echo '<ol class="wbwvs-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol>';
		self::options_table( __( 'Directory', 'wbw-vehicle-specification-database' ), array( '[wbw_vehicle_database]', '[wbw_vehicle_database featured="yes" columns="4" per_page="4"]' ), $atts );
		self::options_table( __( 'One vehicle', 'wbw-vehicle-specification-database' ), array( '[wbw_vehicle_specs id="123"]' ), $one );
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-vehicle-specification-database-plugin/">' . esc_html__( 'Full tutorial', 'wbw-vehicle-specification-database' ) . '</a></p>';
	}

	private static function options_table( $title, $codes, $atts ) {
		echo '<h2>' . esc_html( $title ) . '</h2>';
		foreach ( $codes as $code ) {
			echo '<pre>' . esc_html( $code ) . '</pre>';
		}
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-vehicle-specification-database' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-vehicle-specification-database' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
