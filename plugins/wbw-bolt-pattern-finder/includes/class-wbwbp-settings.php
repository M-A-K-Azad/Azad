<?php
/**
 * Settings → Bolt Pattern Finder: starting pattern, reference list, display, colours, data and How to Use.
 *
 * @package WBWBoltPattern
 */

defined( 'ABSPATH' ) || exit;

class WBWBP_Settings {

	const PAGE = 'wbw-bolt-pattern-finder';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwbp_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWBP_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	public static function menu() {
		add_options_page( __( 'WBW Bolt Pattern Finder', 'wbw-bolt-pattern-finder' ), __( 'Bolt Pattern Finder', 'wbw-bolt-pattern-finder' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-bolt-pattern-finder' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwbp_group',
			WBWBP_Core::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
		register_setting(
			'wbwbp_group',
			WBWBP_Core::PATTERNS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_patterns' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in   = is_array( $in ) ? $in : array();
		$d    = WBWBP_Core::defaults();
		$text = static function ( $key ) use ( $in, $d ) {
			return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : $d[ $key ];
		};
		$out  = array(
			'title'      => $text( 'title' ),
			'disclaimer' => $text( 'disclaimer' ),
			'pattern'    => $text( 'pattern' ),
			'unit'       => isset( WBWBP_Core::units()[ $text( 'unit' ) ] ) ? $text( 'unit' ) : $d['unit'],
		);
		$p    = WBWBP_Core::parse( $out['pattern'] );
		if ( ! $p && function_exists( 'add_settings_error' ) ) {
			add_settings_error( WBWBP_Core::OPTION, 'pattern', __( 'The starting pattern could not be used, so the earlier one was kept. Write it like 5x114.3, with 3, 4, 5, 6 or 8 bolts and 50 to 400 mm.', 'wbw-bolt-pattern-finder' ) );
		}
		$out['pattern'] = $p ? $p[0] . 'x' . WBWBP_Core::short( $p[1] ) : WBWBP_Core::options()['pattern'];
		foreach ( array( 'drawing', 'guide', 'reference', 'print', 'delete_data' ) as $key ) {
			$out[ $key ] = empty( $in[ $key ] ) ? 0 : 1;
		}
		foreach ( array( 'accent', 'background', 'text' ) as $key ) {
			$c           = isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
			$out[ $key ] = $c ? $c : $d[ $key ];
		}
		return $out;
	}

	/** The reference list arrives as CSV text. WordPress can run this twice, so a clean list passes unchanged. */
	public static function sanitize_patterns( $in ) {
		$rows = is_array( $in ) ? $in : self::from_csv( is_string( $in ) ? $in : '' );
		$good = array();
		$bad  = array();
		foreach ( $rows as $row ) {
			$entry = WBWBP_Core::entry( $row );
			if ( $entry ) {
				$good[] = $entry;
			} else {
				$bad[] = implode( ', ', array_filter( array_map( 'sanitize_text_field', (array) $row ), 'strlen' ) );
			}
		}
		if ( function_exists( 'add_settings_error' ) ) {
			if ( $bad ) {
				/* translators: 1: number of entries, 2: the first entries */
				add_settings_error( WBWBP_Core::PATTERNS, 'entries', sprintf( __( '%1$d entries of the reference list were left out because the pattern or the hub bore could not be read: %2$s', 'wbw-bolt-pattern-finder' ), count( $bad ), esc_html( implode( ' | ', array_slice( $bad, 0, 5 ) ) ) ) );
			}
			if ( count( $good ) > WBWBP_Core::MAX_ROWS ) {
				/* translators: %d: number of entries */
				add_settings_error( WBWBP_Core::PATTERNS, 'max', sprintf( __( 'The reference list holds %d entries. The rest was left out.', 'wbw-bolt-pattern-finder' ), WBWBP_Core::MAX_ROWS ) );
			}
		}
		return WBWBP_Core::tidy( $good );
	}

	/** CSV text (comma, semicolon or tab) as rows, without the heading and empty lines. */
	private static function from_csv( $text ) {
		$lines = array_values( array_filter( preg_split( '/\r\n|\r|\n/', $text ), 'trim' ) );
		if ( ! $lines ) {
			return array();
		}
		$cut = false !== strpos( $lines[0], ';' ) ? ';' : ( false !== strpos( $lines[0], "\t" ) ? "\t" : ',' );
		if ( ! preg_match( '/\d/', $lines[0] ) ) {
			array_shift( $lines );
		}
		return array_map(
			static function ( $line ) use ( $cut ) {
				return str_getcsv( $line, $cut, '"', '' );
			},
			$lines
		);
	}

	private static function to_csv( $rows ) {
		$lines = array();
		foreach ( array_merge( array( WBWBP_Core::columns() ), $rows ) as $row ) {
			$lines[] = implode(
				',',
				array_map(
					static function ( $cell ) {
						return preg_match( '/[",;\t]/', $cell ) ? '"' . str_replace( '"', '""', $cell ) . '"' : $cell;
					},
					$row
				)
			);
		}
		return implode( "\n", $lines );
	}

	/** Back to the original settings. The reference list is the owner's own work, so it stays. */
	public static function reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-bolt-pattern-finder' ), 403 );
		}
		check_admin_referer( 'wbwbp_reset' );
		delete_option( WBWBP_Core::OPTION );
		wp_safe_redirect( add_query_arg( 'wbwbp_reset', 1, self::url() ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwbp' );
		wp_enqueue_script( 'wbwbp' );
		wp_enqueue_style( 'wbwbp-admin', WBWBP_URL . 'assets/admin.css', array(), WBWBP_VERSION );
		wp_enqueue_script( 'wbwbp-admin', WBWBP_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker', 'wbwbp' ), WBWBP_VERSION, true );
		wp_localize_script(
			'wbwbp-admin',
			'WBWBP_ADMIN',
			array(
				'reset'   => __( 'Put every setting back to its original value? Your reference list and license key are kept.', 'wbw-bolt-pattern-finder' ),
				'columns' => WBWBP_Core::columns(),
				'common'  => WBWBP_Core::common(),
				'max'     => WBWBP_Core::MAX_ROWS,
				'delete'  => __( 'Delete', 'wbw-bolt-pattern-finder' ),
				/* translators: %s: bolt pattern */
				'remove'  => __( 'Delete %s', 'wbw-bolt-pattern-finder' ),
				/* translators: 1: entries shown, 2: all entries */
				'count'   => __( '%1$s of %2$s entries', 'wbw-bolt-pattern-finder' ),
				/* translators: 1: entries added, 2: entries left out */
				'added'   => __( '%1$s entries added, %2$s left out (already in the list, or not readable). Save to keep them.', 'wbw-bolt-pattern-finder' ),
				'bad'     => __( 'Check the red fields. Write the pattern like 5x114.3 and the hub bore in mm, from 10 to 300.', 'wbw-bolt-pattern-finder' ),
				'full'    => __( 'The list is full.', 'wbw-bolt-pattern-finder' ),
			)
		);
	}

	/* ------------------------------------------------------------ fields */

	private static function name( $key ) {
		return WBWBP_Core::OPTION . '[' . $key . ']';
	}

	private static function input( $o, $key, $suffix = '', $class = 'small-text' ) {
		printf(
			'<input type="text" id="wbwbp_%1$s" class="%2$s" name="%3$s" value="%4$s"> %5$s',
			esc_attr( $key ),
			esc_attr( $class ),
			esc_attr( self::name( $key ) ),
			esc_attr( (string) $o[ $key ] ),
			esc_html( $suffix )
		);
	}

	private static function select( $o, $key, $options, $label = '' ) {
		printf( '<select id="wbwbp_%1$s" name="%2$s"%3$s>', esc_attr( $key ), esc_attr( self::name( $key ) ), $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' );
		foreach ( $options as $value => $text ) {
			printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $o[ $key ], $value, false ), esc_html( $text ) );
		}
		echo '</select>';
	}

	private static function check( $o, $key, $label ) {
		printf( '<label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label><br>', esc_attr( self::name( $key ) ), checked( ! empty( $o[ $key ] ), true, false ), esc_html( $label ) );
	}

	private static function row( $key, $label ) {
		echo '<tr><th scope="row">' . ( $key ? '<label for="wbwbp_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>' : esc_html( $label ) ) . '</th><td>';
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		return array(
			__( 'Race Violet', 'wbw-bolt-pattern-finder' ) => array( '#6d28d9', '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-bolt-pattern-finder' ) => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Eco Green', 'wbw-bolt-pattern-finder' )     => array( '#047857', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-bolt-pattern-finder' )   => array( '#22d3ee', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-bolt-pattern-finder' )       => array( '#1f2937', '#f8fafc', '#111827' ),
		);
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = WBWBP_Core::options();
		$tabs = array(
			'start'   => __( 'Starting pattern', 'wbw-bolt-pattern-finder' ),
			'list'    => __( 'Reference list', 'wbw-bolt-pattern-finder' ),
			'display' => __( 'Display', 'wbw-bolt-pattern-finder' ),
			'colours' => __( 'Colours', 'wbw-bolt-pattern-finder' ),
			'data'    => __( 'Reset and data', 'wbw-bolt-pattern-finder' ),
			'how-to'  => __( 'How to Use', 'wbw-bolt-pattern-finder' ),
		);
		?>
		<div class="wrap wbwbp-admin">
			<hr class="wp-header-end">
			<div class="wbwbp-hero">
				<div class="wbwbp-logo">WBW</div>
				<div class="wbwbp-hero-t">
					<h1><?php esc_html_e( 'WBW Bolt Pattern Finder', 'wbw-bolt-pattern-finder' ); ?> <span class="wbwbp-ver">v<?php echo esc_html( WBWBP_VERSION ); ?></span></h1>
					<p><?php esc_html_e( 'Explain and look up wheel bolt patterns, with your own reference list.', 'wbw-bolt-pattern-finder' ); ?></p>
				</div>
				<a class="wbwbp-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-bolt-pattern-finder' ); ?></a>
			</div>
			<?php if ( isset( $_GET['wbwbp_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values. Your reference list is unchanged.', 'wbw-bolt-pattern-finder' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwbp-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-bolt-pattern-finder' ); ?>">
				<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="wbwbp-body">
				<div class="wbwbp-main">
				<form method="post" action="options.php" id="wbwbp-form">
					<?php settings_fields( 'wbwbp_group' ); ?>

					<section data-panel="start">
						<p><?php esc_html_e( 'What visitors see first. They can change it.', 'wbw-bolt-pattern-finder' ); ?></p>
						<table class="form-table" role="presentation">
							<?php
							self::row( 'pattern', __( 'Bolt pattern', 'wbw-bolt-pattern-finder' ) );
							self::input( $o, 'pattern', '', '' );
							echo '<p class="description">' . esc_html__( 'Bolt count x bolt circle diameter, for example 5x114.3 or 5x4.5.', 'wbw-bolt-pattern-finder' ) . '</p></td></tr>';
							self::row( 'unit', __( 'Unit', 'wbw-bolt-pattern-finder' ) );
							self::select( $o, 'unit', WBWBP_Core::units() );
							echo '</td></tr>';
							?>
						</table>
					</section>

					<section data-panel="list">
						<p><?php esc_html_e( 'Visitors can search this list. It starts with sizes in common use. Add your own vehicles or wheels, and check each entry with the vehicle maker’s data.', 'wbw-bolt-pattern-finder' ); ?></p>
						<div id="wbwbp-editor" hidden>
							<div class="wbwbp-bar">
								<input type="search" id="wbwbp-filter" aria-label="<?php esc_attr_e( 'Search the entries', 'wbw-bolt-pattern-finder' ); ?>" placeholder="<?php esc_attr_e( 'Search the entries', 'wbw-bolt-pattern-finder' ); ?>">
								<button type="button" class="button button-primary" data-do="add"><?php esc_html_e( 'Add entry', 'wbw-bolt-pattern-finder' ); ?></button>
								<button type="button" class="button" data-do="common"><?php esc_html_e( 'Add missing common sizes', 'wbw-bolt-pattern-finder' ); ?></button>
								<button type="button" class="button" data-do="import"><?php esc_html_e( 'Import CSV', 'wbw-bolt-pattern-finder' ); ?></button>
								<button type="button" class="button" data-do="export"><?php esc_html_e( 'Export CSV', 'wbw-bolt-pattern-finder' ); ?></button>
								<input type="file" id="wbwbp-file" accept=".csv,.txt,text/csv" aria-label="<?php esc_attr_e( 'CSV file', 'wbw-bolt-pattern-finder' ); ?>" hidden>
							</div>
							<p class="wbwbp-count" role="status"></p>
							<div class="wbwbp-scroll"><table class="widefat striped"><thead><tr>
								<?php foreach ( WBWBP_Core::columns() as $label ) : ?>
								<th scope="col"><?php echo esc_html( $label ); ?></th>
								<?php endforeach; ?>
								<td></td></tr></thead><tbody></tbody></table></div>
						</div>
						<div id="wbwbp-text">
							<label for="wbwbp_patterns"><?php esc_html_e( 'One entry per line: pattern, vehicle or use, hub bore in mm, thread, note', 'wbw-bolt-pattern-finder' ); ?></label>
							<textarea id="wbwbp_patterns" class="large-text code" rows="16" name="<?php echo esc_attr( WBWBP_Core::PATTERNS ); ?>"><?php echo esc_textarea( self::to_csv( WBWBP_Core::patterns() ) ); ?></textarea>
						</div>
					</section>

					<section data-panel="display">
						<table class="form-table" role="presentation">
							<?php
							self::row( 'title', __( 'Title', 'wbw-bolt-pattern-finder' ) );
							self::input( $o, 'title', '', 'regular-text' );
							echo '<p class="description">' . esc_html__( 'Leave empty to hide it.', 'wbw-bolt-pattern-finder' ) . '</p></td></tr>';
							self::row( '', __( 'Show', 'wbw-bolt-pattern-finder' ) );
							self::check( $o, 'drawing', __( 'Drawing of the bolt circle', 'wbw-bolt-pattern-finder' ) );
							self::check( $o, 'guide', __( 'How to read and measure a bolt pattern', 'wbw-bolt-pattern-finder' ) );
							self::check( $o, 'reference', __( 'Searchable reference list', 'wbw-bolt-pattern-finder' ) );
							self::check( $o, 'print', __( 'Print button', 'wbw-bolt-pattern-finder' ) );
							echo '</td></tr>';
							self::row( 'disclaimer', __( 'Note under the results', 'wbw-bolt-pattern-finder' ) );
							printf( '<textarea id="wbwbp_disclaimer" class="large-text" rows="3" name="%1$s">%2$s</textarea>', esc_attr( self::name( 'disclaimer' ) ), esc_textarea( $o['disclaimer'] ) );
							echo '<p class="description">' . esc_html__( 'Keep a note that the bolt pattern alone does not show that a wheel fits.', 'wbw-bolt-pattern-finder' ) . '</p></td></tr>';
							?>
						</table>
					</section>

					<section data-panel="colours">
						<p class="wbwbp-presets"><strong><?php esc_html_e( 'Presets', 'wbw-bolt-pattern-finder' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-bolt-pattern-finder' ), '--wbwbp-a' ),
								'background' => array( __( 'Background', 'wbw-bolt-pattern-finder' ), '--wbwbp-bg' ),
								'text'       => array( __( 'Text', 'wbw-bolt-pattern-finder' ), '--wbwbp-t' ),
							);
							foreach ( $colours as $key => $c ) {
								self::row( $key, $c[0] );
								printf( '<input type="text" class="wbwbp-color" id="wbwbp_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( self::name( $key ) ), esc_attr( $o[ $key ] ), esc_attr( WBWBP_Core::defaults()[ $key ] ), esc_attr( $c[1] ) );
							}
							?>
						</table>
						<p class="wbwbp-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-bolt-pattern-finder' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-bolt-pattern-finder' ); ?></h2>
						<?php self::check( $o, 'delete_data', __( 'Also delete its settings, reference list and license key', 'wbw-bolt-pattern-finder' ) ); ?>
						<p class="description"><?php esc_html_e( 'Off: they are kept, so you can install the plugin again and carry on. The finder never stores what visitors type.', 'wbw-bolt-pattern-finder' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-bolt-pattern-finder' ); ?></h2>
						<p><button type="submit" form="wbwbp-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-bolt-pattern-finder' ); ?></button></p>
					</section>

					<div class="wbwbp-save"><?php submit_button( __( 'Save changes', 'wbw-bolt-pattern-finder' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwbp-reset">
					<input type="hidden" name="action" value="wbwbp_reset">
					<?php wp_nonce_field( 'wbwbp_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwbp-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-bolt-pattern-finder' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-bolt-pattern-finder' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-bolt-pattern-finder' ); ?></p>
					<?php echo WBWBP_Core::shortcode( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in shortcode(). ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function how_to() {
		$steps = array(
			array( __( 'Fill the reference list', 'wbw-bolt-pattern-finder' ), __( 'Add your vehicles or wheels one by one, or import a CSV file with these columns: pattern, vehicle or use, hub bore, thread, note.', 'wbw-bolt-pattern-finder' ) ),
			array( __( 'Choose what to show', 'wbw-bolt-pattern-finder' ), __( 'Turn the drawing, the measuring guide, the reference list and the print button on or off on the Display tab.', 'wbw-bolt-pattern-finder' ) ),
			array( __( 'Add it to a page', 'wbw-bolt-pattern-finder' ), __( 'Gutenberg: add the “WBW Bolt Pattern Finder” block. Elementor or any other builder: paste the shortcode into a Shortcode widget.', 'wbw-bolt-pattern-finder' ) ),
			array( __( 'Renew your key', 'wbw-bolt-pattern-finder' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the finder is switched off; your settings and your list are kept.', 'wbw-bolt-pattern-finder' ) ),
		);
		$atts  = array(
			'pattern'                          => __( 'The bolt pattern shown first, for example 5x112 or 5x4.5', 'wbw-bolt-pattern-finder' ),
			'unit'                             => __( 'mm or in', 'wbw-bolt-pattern-finder' ),
			'title'                            => __( 'Your own title, or none to hide it', 'wbw-bolt-pattern-finder' ),
			'drawing, guide, reference, print' => __( 'yes or no', 'wbw-bolt-pattern-finder' ),
		);
		echo '<ol class="wbwbp-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol><h2>' . esc_html__( 'Shortcode', 'wbw-bolt-pattern-finder' ) . '</h2>';
		echo '<pre>[wbw_bolt_pattern_finder]</pre>';
		echo '<pre>[wbw_bolt_pattern_finder pattern="5x112"]</pre>';
		echo '<pre>[wbw_bolt_pattern_finder pattern="6x5.5" unit="in" title="none" reference="no"]</pre>';
		echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-bolt-pattern-finder' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-bolt-pattern-finder' ) . '</th></tr></thead><tbody>';
		foreach ( $atts as $a => $text ) {
			echo '<tr><td><code>' . esc_html( $a ) . '</code></td><td>' . esc_html( $text ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'How the results are worked out', 'wbw-bolt-pattern-finder' ) . '</h2>';
		echo '<p>' . esc_html__( 'The bolts are spread evenly on the bolt circle. Distance between two bolts next to each other = bolt circle diameter × sin(180° ÷ number of bolts). With 4, 6 or 8 bolts, two opposite bolts are one bolt circle diameter apart. 1 inch = 25.4 mm.', 'wbw-bolt-pattern-finder' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-bolt-pattern-finder-plugin/">' . esc_html__( 'Full tutorial', 'wbw-bolt-pattern-finder' ) . '</a></p>';
	}
}
