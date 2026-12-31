<?php
/**
 * Vehicle Compare → Settings: comparison, rows, colours, data and How to Use.
 *
 * @package WBWVehicleComparison
 */

defined( 'ABSPATH' ) || exit;

class WBWVC_Settings {

	const PAGE = 'wbwvc-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 11 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwvc_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWVC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return WBWVC_Admin::list_url( array( 'page' => self::PAGE ) );
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . WBWVC_Data::TYPE, __( 'WBW Vehicle Comparison Tool', 'wbw-vehicle-comparison-tool' ), __( 'Settings', 'wbw-vehicle-comparison-tool' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-vehicle-comparison-tool' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwvc_group',
			WBWVC_Data::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	private static function choices( $key ) {
		$lists = array(
			'source' => array(
				'auto' => __( 'WBW Vehicle Specification Database when it is active, else my own list', 'wbw-vehicle-comparison-tool' ),
				'own'  => __( 'Always my own list', 'wbw-vehicle-comparison-tool' ),
			),
			'max'    => array( 2 => '2', 3 => '3', 4 => '4' ),
		);
		return $lists[ $key ];
	}

	/** Every field that a row can have, from both sources. */
	private static function all_rows() {
		return WBWVC_Data::rows() + array_diff_key( WBWVC_Data::own_fields(), array_flip( array( 'make', 'model', 'year', 'trim' ) ) );
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWVC_Data::defaults();
		$now = WBWVC_Data::options();
		$out = array();
		foreach ( array( 'title', 'note' ) as $key ) {
			$out[ $key ] = isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : $d[ $key ];
		}
		foreach ( array( 'source', 'max' ) as $key ) {
			$out[ $key ] = isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) && isset( self::choices( $key )[ $in[ $key ] ] ) ? $in[ $key ] : $now[ $key ];
		}
		$out['max']  = (int) $out['max'];
		$out['page'] = isset( $in['page'] ) && is_scalar( $in['page'] ) && 'page' === get_post_type( absint( $in['page'] ) ) ? absint( $in['page'] ) : 0;
		foreach ( array( 'pictures', 'differences', 'print', 'share', 'delete_data' ) as $key ) {
			$out[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
		}
		// Rows that were on the form. Others, such as fields of a plugin that is off now, keep their choice.
		$out['hidden'] = (array) $now['hidden'];
		$out['best']   = (array) $now['best'];
		$show          = isset( $in['show'] ) ? (array) $in['show'] : array();
		if ( isset( $in['listed'] ) ) {
			foreach ( array_intersect( array_keys( self::all_rows() ), is_string( $in['listed'] ) ? explode( ',', $in['listed'] ) : array() ) as $key ) {
				$out['hidden'] = array_diff( $out['hidden'], array( $key ) );
				if ( ! in_array( $key, $show, true ) ) {
					$out['hidden'][] = $key;
				}
				if ( isset( $in['best'][ $key ] ) ) {
					$out['best'][ $key ] = in_array( $in['best'][ $key ], array( 'high', 'low' ), true ) ? $in['best'][ $key ] : '';
				}
			}
		} else {
			// Saved again by WordPress or an import: only keep what is valid.
			$out['hidden'] = isset( $in['hidden'] ) ? array_map( 'sanitize_key', (array) $in['hidden'] ) : $out['hidden'];
			if ( isset( $in['best'] ) ) {
				$out['best'] = array();
				foreach ( (array) $in['best'] as $key => $v ) {
					$out['best'][ sanitize_key( $key ) ] = in_array( $v, array( 'high', 'low' ), true ) ? $v : '';
				}
			}
		}
		$out['hidden'] = array_values( array_unique( $out['hidden'] ) );
		foreach ( array( 'accent', 'background', 'text' ) as $key ) {
			$c           = isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
			$out[ $key ] = $c ? $c : $d[ $key ];
		}
		return $out;
	}

	/** Back to the original settings. Vehicles stay. */
	public static function reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-vehicle-comparison-tool' ), 403 );
		}
		check_admin_referer( 'wbwvc_reset' );
		delete_option( WBWVC_Data::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwvc_reset', 1, self::url() ) );
		exit;
	}

	public static function assets() {
		$screen = get_current_screen();
		if ( ! $screen || WBWVC_Data::TYPE . '_page_' . self::PAGE !== $screen->id ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwvc-admin', WBWVC_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWVC_VERSION, true );
		wp_localize_script( 'wbwvc-admin', 'WBWVC_ADMIN', array( 'reset' => __( 'Put every setting back to its original value? Your vehicles and your license key are kept.', 'wbw-vehicle-comparison-tool' ) ) );
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWVC_Data::OPTION . '[' . $key . ']';
	}

	private static function select( $o, $key ) {
		printf( '<select id="wbwvc_%1$s" name="%2$s">', esc_attr( $key ), esc_attr( self::name( $key ) ) );
		foreach ( self::choices( $key ) as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( (string) $o[ $key ], (string) $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwvc_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Grid Violet', 'wbw-vehicle-comparison-tool' )   => array( '#86198f', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-vehicle-comparison-tool' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Racing Red', 'wbw-vehicle-comparison-tool' )    => array( '#b91c1c', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-vehicle-comparison-tool' )   => array( '#22d3ee', '#0f172a', '#f1f5f9' ),
			__( 'Pit Lane Teal', 'wbw-vehicle-comparison-tool' ) => array( '#0f766e', '#ffffff', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o     = WBWVC_Data::options();
		$tabs  = array(
			'compare' => __( 'Comparison', 'wbw-vehicle-comparison-tool' ),
			'rows'    => __( 'Rows', 'wbw-vehicle-comparison-tool' ),
			'colours' => __( 'Colours', 'wbw-vehicle-comparison-tool' ),
			'data'    => __( 'Reset and data', 'wbw-vehicle-comparison-tool' ),
			'how-to'  => __( 'How to Use', 'wbw-vehicle-comparison-tool' ),
		);
		$total = WBWVC_Data::total();
		?>
		<div class="wrap wbwvc-admin">
			<hr class="wp-header-end">
			<div class="wbwvc-hero">
				<div class="wbwvc-logo">WBW</div>
				<div class="wbwvc-hero-t">
					<h1><?php esc_html_e( 'WBW Vehicle Comparison Tool', 'wbw-vehicle-comparison-tool' ); ?> <span class="wbwvc-ver">v<?php echo esc_html( WBWVC_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Two to four vehicles, side by side.', 'wbw-vehicle-comparison-tool' ); ?></p>
				</div>
				<a class="wbwvc-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-vehicle-comparison-tool' ); ?></a>
			</div>
			<?php settings_errors(); ?>
			<?php if ( isset( $_GET['wbwvc_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-vehicle-comparison-tool' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwvc-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-vehicle-comparison-tool' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwvc-body">
				<div class="wbwvc-col">
				<form method="post" action="options.php" id="wbwvc-form">
					<?php settings_fields( 'wbwvc_group' ); ?>

					<section data-panel="compare">
						<p class="wbwvc-source"><strong>
							<?php
							/* translators: %s: number of vehicles */
							$count = sprintf( _n( '%s published vehicle', '%s published vehicles', $total, 'wbw-vehicle-comparison-tool' ), number_format_i18n( $total ) );
							echo esc_html( ( WBWVC_Data::uses_database() ? __( 'In use now: WBW Vehicle Specification Database', 'wbw-vehicle-comparison-tool' ) : __( 'In use now: your own list', 'wbw-vehicle-comparison-tool' ) ) . ' (' . $count . ').' );
							?>
							</strong>
							<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . ( WBWVC_Data::uses_database() ? WBWVS_Data::TYPE : WBWVC_Data::TYPE ) ) ); ?>"><?php esc_html_e( 'Open the list', 'wbw-vehicle-comparison-tool' ); ?></a>
							<?php if ( ! WBWVC_Data::has_database() ) : ?>
							<br><?php esc_html_e( 'For a searchable directory, a page for each vehicle and CSV import, add the free database plugin.', 'wbw-vehicle-comparison-tool' ); ?> <a target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-vehicle-specification-database-plugin/"><?php esc_html_e( 'WBW Vehicle Specification Database', 'wbw-vehicle-comparison-tool' ); ?></a>
							<?php endif; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'source', __( 'Vehicles from', 'wbw-vehicle-comparison-tool' ) );
							self::select( $o, 'source' );
							echo '</td></tr>';
							self::row( 'title', __( 'Title', 'wbw-vehicle-comparison-tool' ) );
							printf( '<input type="text" id="wbwvc_title" class="regular-text" name="%1$s" value="%2$s">', esc_attr( self::name( 'title' ) ), esc_attr( $o['title'] ) );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-vehicle-comparison-tool' ) . '</p></td></tr>';
							self::row( 'max', __( 'Highest number of vehicles', 'wbw-vehicle-comparison-tool' ) );
							self::select( $o, 'max' );
							echo '</td></tr>';
							self::row( '', __( 'Show', 'wbw-vehicle-comparison-tool' ) );
							self::check( $o, 'pictures', __( 'Pictures', 'wbw-vehicle-comparison-tool' ) );
							self::check( $o, 'print', __( 'Print button', 'wbw-vehicle-comparison-tool' ) );
							self::check( $o, 'share', __( 'Copy link and Share buttons', 'wbw-vehicle-comparison-tool' ) );
							self::check( $o, 'differences', __( 'Start with only the differences', 'wbw-vehicle-comparison-tool' ) );
							echo '</td></tr>';
							self::row( 'page', __( 'Page with your comparison', 'wbw-vehicle-comparison-tool' ) );
							wp_dropdown_pages(
								array(
									'name'              => esc_attr( self::name( 'page' ) ),
									'id'                => 'wbwvc_page',
									'selected'          => (int) $o['page'],
									'show_option_none'  => esc_html__( 'None', 'wbw-vehicle-comparison-tool' ),
									'option_none_value' => '0',
								)
							);
							echo '<p class="description">' . esc_html__( 'Each vehicle page of the WBW Vehicle Specification Database then gets a “Compare with other vehicles” button.', 'wbw-vehicle-comparison-tool' ) . '</p></td></tr>';
							self::row( 'note', __( 'Note under the table', 'wbw-vehicle-comparison-tool' ) );
							printf( '<textarea id="wbwvc_note" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'note' ) ), esc_textarea( $o['note'] ) );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-vehicle-comparison-tool' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="rows"><?php self::rows_table( $o ); ?></section>

					<section data-panel="colours">
						<p class="wbwvc-presets"><strong><?php esc_html_e( 'Presets', 'wbw-vehicle-comparison-tool' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-vehicle-comparison-tool' ), '--wbwvc-a' ),
								'background' => array( __( 'Background', 'wbw-vehicle-comparison-tool' ), '--wbwvc-bg' ),
								'text'       => array( __( 'Text', 'wbw-vehicle-comparison-tool' ), '--wbwvc-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwvc-color" id="wbwvc_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWVC_Data::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwvc-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-vehicle-comparison-tool' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-vehicle-comparison-tool' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete my own list of vehicles, the settings and the license key', 'wbw-vehicle-comparison-tool' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. Pictures and the vehicles of the WBW Vehicle Specification Database always stay.', 'wbw-vehicle-comparison-tool' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-vehicle-comparison-tool' ); ?></h2>
						<p><button type="submit" form="wbwvc-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-vehicle-comparison-tool' ); ?></button></p>
						<p class="description"><?php esc_html_e( 'Your vehicles are not changed.', 'wbw-vehicle-comparison-tool' ); ?></p>
					</section>

					<div class="wbwvc-save"><?php submit_button( __( 'Save changes', 'wbw-vehicle-comparison-tool' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwvc-reset">
					<input type="hidden" name="action" value="wbwvc_reset">
					<?php wp_nonce_field( 'wbwvc_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwvc-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-vehicle-comparison-tool' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-vehicle-comparison-tool' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-vehicle-comparison-tool' ); ?></p>
					<?php
					$two = wp_list_pluck( WBWVC_Data::query( array( 's' => '', 'make' => '', 'model' => '', 'year' => '', 'page' => 1, 'per_page' => 2 ) )->posts, 'ID' );
					if ( count( $two ) < 2 ) {
						echo '<div class="wbwvc"></div><p>' . esc_html__( 'Publish two vehicles to see them compared here.', 'wbw-vehicle-comparison-tool' ) . '</p>';
					} else {
						echo WBWVC_Front::comparison( array( 'ids' => implode( ',', $two ), 'picker' => 'no' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in comparison().
					}
					?>
				</aside>
			</div>
		</div>
		<?php
	}

	/** Which rows are shown, and which number is marked. */
	private static function rows_table( $o ) {
		$rows   = WBWVC_Data::rows();
		$groups = WBWVC_Data::groups();
		echo '<p>' . esc_html__( 'Choose the rows of the table, and where the highest or lowest number is marked. A row without a value for any chosen vehicle is left out by itself.', 'wbw-vehicle-comparison-tool' ) . '</p>';
		echo '<input type="hidden" name="' . esc_attr( self::name( 'listed' ) ) . '" value="' . esc_attr( implode( ',', array_keys( $rows ) ) ) . '">';
		echo '<table class="widefat wbwvc-rows"><thead><tr><th scope="col">' . esc_html__( 'Row', 'wbw-vehicle-comparison-tool' ) . '</th><th scope="col">' . esc_html__( 'Mark', 'wbw-vehicle-comparison-tool' ) . '</th></tr></thead><tbody>';
		foreach ( $groups as $group => $label ) {
			$html = '';
			foreach ( $rows as $key => $f ) {
				if ( $group !== $f['group'] ) {
					continue;
				}
				$html .= '<tr><td><label><input type="checkbox" name="' . esc_attr( self::name( 'show' ) ) . '[]" value="' . esc_attr( $key ) . '" ' . checked( in_array( $key, $o['hidden'], true ), false, false ) . '> ' . esc_html( $f['label'] ) . '</label></td><td>';
				if ( ! in_array( $f['type'], array( 'lines', 'pairs', 'choice' ), true ) && ! in_array( $key, array( 'body', 'engine', 'transmission', 'drivetrain', 'fuel' ), true ) ) {
					$now   = isset( $o['best'][ $key ] ) ? $o['best'][ $key ] : '';
					$marks = WBWVC_Data::is_economy( $key ) ? array( '' => __( 'Nothing', 'wbw-vehicle-comparison-tool' ), 'high' => __( 'Most economical', 'wbw-vehicle-comparison-tool' ) ) : array( '' => __( 'Nothing', 'wbw-vehicle-comparison-tool' ), 'high' => __( 'Highest number', 'wbw-vehicle-comparison-tool' ), 'low' => __( 'Lowest number', 'wbw-vehicle-comparison-tool' ) );
					/* translators: %s: name of a row */
					$html .= '<select name="' . esc_attr( self::name( 'best' ) . '[' . $key . ']' ) . '" aria-label="' . esc_attr( sprintf( __( 'Mark in the row %s', 'wbw-vehicle-comparison-tool' ), $f['label'] ) ) . '">';
					foreach ( $marks as $v => $text ) {
						$html .= '<option value="' . esc_attr( $v ) . '" ' . selected( $now, $v, false ) . '>' . esc_html( $text ) . '</option>';
					}
					$html .= '</select>';
				}
				$html .= '</td></tr>';
			}
			if ( $html ) {
				echo '<tr class="wbwvc-gr"><th scope="colgroup" colspan="2">' . esc_html( $label ) . '</th></tr>' . $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			}
		}
		echo '</tbody></table>';
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Add vehicles', 'wbw-vehicle-comparison-tool' ), __( 'With the WBW Vehicle Specification Database, your vehicles are ready. Without it, use Vehicle Compare → Add vehicle.', 'wbw-vehicle-comparison-tool' ) ),
			array( __( 'Show the comparison', 'wbw-vehicle-comparison-tool' ), __( 'Add the “WBW Vehicle Comparison” block to a page, or paste the shortcode into a Shortcode widget of Elementor or another builder.', 'wbw-vehicle-comparison-tool' ) ),
			array( __( 'Choose that page', 'wbw-vehicle-comparison-tool' ), __( 'On the Comparison tab. Each vehicle page of the database then gets a button that opens the comparison.', 'wbw-vehicle-comparison-tool' ) ),
			array( __( 'Check the rows', 'wbw-vehicle-comparison-tool' ), __( 'On the Rows tab, hide rows you do not need and choose which numbers are marked.', 'wbw-vehicle-comparison-tool' ) ),
			array( __( 'Share a comparison', 'wbw-vehicle-comparison-tool' ), __( 'Choose vehicles on your page and click Copy link. The link opens the same vehicles.', 'wbw-vehicle-comparison-tool' ) ),
			array( __( 'Renew your key', 'wbw-vehicle-comparison-tool' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the comparison is switched off; your vehicles are kept.', 'wbw-vehicle-comparison-tool' ) ),
		);
		$atts  = array(
			'ids'    => __( 'Vehicles that are shown first, for example ids="12,34". The numbers are in your list of vehicles', 'wbw-vehicle-comparison-tool' ),
			'picker' => __( 'no: visitors cannot change the vehicles. Good for an article about two cars', 'wbw-vehicle-comparison-tool' ),
			'max'    => __( 'Highest number of vehicles, 2 to 4', 'wbw-vehicle-comparison-tool' ),
			'title'  => __( 'Your own title, or none to hide it', 'wbw-vehicle-comparison-tool' ),
		);
		echo '<ol class="wbwvc-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-vehicle-comparison-tool' ) . '</h2>';
		foreach ( array( '[wbw_vehicle_comparison]', '[wbw_vehicle_comparison ids="12,34" picker="no" title="none"]' ) as $code ) {
			echo '<pre>' . esc_html( $code ) . '</pre>';
		}
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-vehicle-comparison-tool' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-vehicle-comparison-tool' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table><p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-vehicle-comparison-tool-plugin/">' . esc_html__( 'Full tutorial', 'wbw-vehicle-comparison-tool' ) . '</a></p>';
	}
}
