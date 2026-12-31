<?php
/**
 * The settings screen: tabs, colours with a preview, reset, data and How to Use.
 *
 * @package WBWQM
 */

defined( 'ABSPATH' ) || exit;

class WBWQM_Settings {

	const PAGE = 'wbwqm-settings';

	private static $hook = '';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwqm_reset', array( __CLASS__, 'reset' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWQM_FILE ), array( __CLASS__, 'action_links' ) );
	}

	private static function parent() {
		return method_exists( 'WBWQM_Plugin', 'types' ) && WBWQM_Plugin::types() ? 'edit.php?post_type=' . key( WBWQM_Plugin::types() ) : '';
	}

	public static function url( $args = array() ) {
		$base = self::parent();
		return add_query_arg( array( 'page' => self::PAGE ) + $args, admin_url( $base ? $base : 'admin.php' ) );
	}

	public static function menu() {
		$base = self::parent();
		if ( $base ) {
			self::$hook = add_submenu_page( $base, 'WBW Restaurant QR Code Menu', __( 'Settings', 'wbw-restaurant-qr-code-menu' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			self::$hook = add_menu_page( 'WBW Restaurant QR Code Menu', WBWQM_Plugin::menu(), 'manage_options', self::PAGE, array( __CLASS__, 'page' ), WBWQM_Plugin::icon(), 58 );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-restaurant-qr-code-menu' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwqm_group',
			WBWQM_Kit::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$now = WBWQM_Kit::options();
		$out = array( 'delete_data' => empty( $in['delete_data'] ) ? 0 : 1 );
		foreach ( WBWQM_Kit::setting_fields() as $key => $f ) {
			$raw = isset( $in[ $key ] ) ? $in[ $key ] : '';
			$v   = WBWQM_Kit::clean( $f, $raw );
			if ( ! empty( $f['emails'] ) && ! is_wp_error( $v ) && '' !== $v ) {
				$list = array_map( 'trim', explode( ',', $v ) );
				$v    = count( array_filter( $list, 'is_email' ) ) === count( $list ) ? implode( ', ', $list ) : new WP_Error( 'wbwqm', __( 'Enter complete e-mail addresses.', 'wbw-restaurant-qr-code-menu' ) );
			}
			// A number or a choice cannot be empty: the original value comes back.
			if ( '' === $v && empty( $f['blank'] ) && in_array( $f['type'], array( 'number', 'whole', 'money', 'choice', 'time' ), true ) && isset( $f['default'] ) ) {
				$v = $f['default'];
			}
			if ( is_wp_error( $v ) ) {
				if ( function_exists( 'add_settings_error' ) ) {
					/* translators: 1: name of the setting, 2: what is wrong */
					add_settings_error( WBWQM_Kit::OPTION, 'wbwqm_' . $key, sprintf( __( '%1$s: %2$s The earlier value was kept.', 'wbw-restaurant-qr-code-menu' ), $f['label'], $v->get_error_message() ) );
				}
				$v = $now[ $key ];
			}
			$out[ $key ] = 'whole' === $f['type'] && '' !== $v ? (int) $v : $v;
		}
		foreach ( array( 'accent', 'background', 'text' ) as $key ) {
			$c           = isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? sanitize_hex_color( $in[ $key ] ) : '';
			$out[ $key ] = $c ? $c : $now[ $key ];
		}
		if ( method_exists( 'WBWQM_Plugin', 'check_settings' ) ) {
			$out = WBWQM_Plugin::check_settings( $out, $now );
		}
		if ( method_exists( 'WBWQM_Plugin', 'types' ) ) {
			delete_option( 'wbwqm_rules' );
		}
		return $out;
	}

	/** Back to the original settings. Entries stay. */
	public static function reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-restaurant-qr-code-menu' ), 403 );
		}
		check_admin_referer( 'wbwqm_reset' );
		delete_option( WBWQM_Kit::OPTION );
		delete_option( 'wbwqm_rules' );
		wp_safe_redirect( self::url( array( 'wbwqm_reset' => 1 ) ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wbwqm-admin', WBWQM_URL . 'assets/admin.css', array(), WBWQM_VERSION );
		wp_enqueue_script( 'wbwqm-admin', WBWQM_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), WBWQM_VERSION, true );
		wp_localize_script( 'wbwqm-admin', 'WBWQM_ADMIN', array( 'reset' => __( 'Put every setting back to its original value? Your entries and your license key are kept.', 'wbw-restaurant-qr-code-menu' ) ) );
	}

	/** Colour presets: main colour, background, text. */
	private static function presets() {
		$c = WBWQM_Plugin::colours();
		if ( method_exists( 'WBWQM_Plugin', 'presets' ) ) {
			return array( $c[1] => array( $c[0], '#ffffff', '#111827' ) ) + WBWQM_Plugin::presets();
		}
		return array(
			$c[1]                                  => array( $c[0], '#ffffff', '#111827' ),
			__( 'Showroom Blue', 'wbw-restaurant-qr-code-menu' )   => array( '#1d4ed8', '#ffffff', '#111827' ),
			__( 'Racing Red', 'wbw-restaurant-qr-code-menu' )      => array( '#b91c1c', '#ffffff', '#111827' ),
			__( 'Night Drive', 'wbw-restaurant-qr-code-menu' )     => array( '#22d3ee', '#0f172a', '#f1f5f9' ),
			__( 'Asphalt', 'wbw-restaurant-qr-code-menu' )         => array( '#1f2937', '#f8fafc', '#111827' ),
		);
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = WBWQM_Kit::options();
		$tabs = WBWQM_Plugin::settings();
		?>
		<div class="wrap wbwqm-admin">
			<hr class="wp-header-end">
			<div class="wbwqm-hero">
				<div class="wbwqm-logo">WBW</div>
				<div class="wbwqm-hero-t">
					<h1>WBW Restaurant QR Code Menu <span class="wbwqm-ver">v<?php echo esc_html( WBWQM_VERSION ); ?></span></h1>
					<p><?php echo esc_html( WBWQM_Plugin::about() ); ?></p>
				</div>
				<a class="wbwqm-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-restaurant-qr-code-menu' ); ?></a>
			</div>
			<?php settings_errors(); ?>
			<?php if ( isset( $_GET['wbwqm_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success inline"><p><?php esc_html_e( 'All settings are back to their original values.', 'wbw-restaurant-qr-code-menu' ); ?></p></div>
			<?php endif; ?>

			<nav class="wbwqm-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'wbw-restaurant-qr-code-menu' ); ?>">
				<?php foreach ( $tabs as $tab => $t ) : ?>
				<a href="#<?php echo esc_attr( $tab ); ?>"><?php echo esc_html( $t['label'] ); ?></a>
				<?php endforeach; ?>
				<a href="#colours"><?php esc_html_e( 'Colours', 'wbw-restaurant-qr-code-menu' ); ?></a>
				<a href="#data"><?php esc_html_e( 'Reset and data', 'wbw-restaurant-qr-code-menu' ); ?></a>
				<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-restaurant-qr-code-menu' ); ?></a>
			</nav>

			<div class="wbwqm-body">
				<div class="wbwqm-col">
				<form method="post" action="options.php" id="wbwqm-form">
					<?php settings_fields( 'wbwqm_group' ); ?>
					<?php foreach ( $tabs as $tab => $t ) : ?>
					<section data-panel="<?php echo esc_attr( $tab ); ?>">
						<?php echo empty( $t['intro'] ) ? '' : '<p>' . esc_html( $t['intro'] ) . '</p>'; ?>
						<table class="form-table" role="presentation">
							<?php
							foreach ( $t['fields'] as $key => $f ) {
								self::row( $key, $f, $o[ $key ] );
							}
							?>
						</table>
					</section>
					<?php endforeach; ?>

					<section data-panel="colours">
						<p class="wbwqm-presets"><strong><?php esc_html_e( 'Presets', 'wbw-restaurant-qr-code-menu' ); ?></strong>
							<?php foreach ( self::presets() as $label => $colours ) : ?>
							<button type="button" class="button" data-preset="<?php echo esc_attr( implode( ',', $colours ) ); ?>"><i style="background:linear-gradient(90deg,<?php echo esc_attr( $colours[0] ); ?> 60%,<?php echo esc_attr( $colours[1] ); ?> 60%);box-shadow:0 0 0 1px #c3c4c7"></i><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</p>
						<table class="form-table" role="presentation">
							<?php
							$colours = array(
								'accent'     => array( __( 'Main colour', 'wbw-restaurant-qr-code-menu' ), '--wbwqm-a' ),
								'background' => array( __( 'Background', 'wbw-restaurant-qr-code-menu' ), '--wbwqm-bg' ),
								'text'       => array( __( 'Text', 'wbw-restaurant-qr-code-menu' ), '--wbwqm-t' ),
							);
							foreach ( $colours as $key => $c ) {
								printf( '<tr><th scope="row"><label for="wbwqm_%1$s">%6$s</label></th><td><input type="text" class="wbwqm-color" id="wbwqm_%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" data-var="%5$s"></td></tr>', esc_attr( $key ), esc_attr( WBWQM_Kit::OPTION . '[' . $key . ']' ), esc_attr( $o[ $key ] ), esc_attr( WBWQM_Kit::defaults()[ $key ] ), esc_attr( $c[1] ), esc_html( $c[0] ) );
							}
							?>
						</table>
						<p class="wbwqm-contrast notice notice-warning inline" hidden><?php esc_html_e( 'The text and background colours are too similar to read easily. Choose a darker or lighter text colour.', 'wbw-restaurant-qr-code-menu' ); ?></p>
					</section>

					<section data-panel="data">
						<h2><?php esc_html_e( 'When the plugin is deleted', 'wbw-restaurant-qr-code-menu' ); ?></h2>
						<label><input type="checkbox" name="<?php echo esc_attr( WBWQM_Kit::OPTION ); ?>[delete_data]" value="1" <?php checked( ! empty( $o['delete_data'] ) ); ?>> <?php esc_html_e( 'Also delete everything this plugin saved, the settings and the license key', 'wbw-restaurant-qr-code-menu' ); ?></label>
						<p class="description"><?php esc_html_e( 'Off: everything is kept, so you can install the plugin again and carry on. Pictures always stay in your Media Library.', 'wbw-restaurant-qr-code-menu' ); ?></p>
						<h2><?php esc_html_e( 'Reset', 'wbw-restaurant-qr-code-menu' ); ?></h2>
						<p><button type="submit" form="wbwqm-reset" class="button"><?php esc_html_e( 'Reset all settings', 'wbw-restaurant-qr-code-menu' ); ?></button></p>
						<p class="description"><?php esc_html_e( 'Only the settings change. Your entries stay.', 'wbw-restaurant-qr-code-menu' ); ?></p>
					</section>

					<div class="wbwqm-save"><?php submit_button( __( 'Save changes', 'wbw-restaurant-qr-code-menu' ), 'primary large', 'submit', false ); ?></div>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wbwqm-reset">
					<input type="hidden" name="action" value="wbwqm_reset">
					<?php wp_nonce_field( 'wbwqm_reset' ); ?>
				</form>
				<section data-panel="how-to"><?php self::how_to(); ?></section>
				</div>

				<aside class="wbwqm-preview" aria-label="<?php esc_attr_e( 'Preview', 'wbw-restaurant-qr-code-menu' ); ?>">
					<h2><?php esc_html_e( 'Preview', 'wbw-restaurant-qr-code-menu' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Colours change at once. Save to see other changes.', 'wbw-restaurant-qr-code-menu' ); ?></p>
					<?php echo WBWQM_Plugin::preview(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made. ?>
				</aside>
			</div>
		</div>
		<?php
	}

	private static function row( $key, $f, $value ) {
		$id   = 'wbwqm_' . $key;
		$name = WBWQM_Kit::OPTION . '[' . $key . ']';
		$solo = in_array( $f['type'], array( 'check', 'checks' ), true );
		echo '<tr><th scope="row">' . ( $solo ? esc_html( $f['label'] ) : '<label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . '</label>' ) . '</th><td>';
		switch ( $f['type'] ) {
			case 'check':
				printf( '<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label>', esc_attr( $id ), esc_attr( $name ), checked( ! empty( $value ), true, false ), esc_html( $f['text'] ) );
				break;
			case 'checks':
				foreach ( $f['options'] as $v => $text ) {
					printf( '<label><input type="checkbox" name="%1$s[]" value="%2$s" %3$s> %4$s</label><br>', esc_attr( $name ), esc_attr( $v ), checked( in_array( (string) $v, array_map( 'strval', (array) $value ), true ), true, false ), esc_html( $text ) );
				}
				break;
			case 'choice':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $f['options'] as $v => $text ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $v ), selected( (string) $value, (string) $v, false ), esc_html( $text ) );
				}
				echo '</select>';
				break;
			case 'page':
				wp_dropdown_pages(
					array(
						'name'              => esc_attr( $name ),
						'id'                => esc_attr( $id ),
						'selected'          => (int) $value,
						'show_option_none'  => esc_html__( 'None', 'wbw-restaurant-qr-code-menu' ),
						'option_none_value' => '',
					)
				);
				break;
			case 'area':
			case 'lines':
				printf( '<textarea id="%1$s" class="large-text" rows="%4$d" name="%2$s">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ), (int) ( isset( $f['rows'] ) ? $f['rows'] : 3 ) );
				break;
			default:
				$small = in_array( $f['type'], array( 'number', 'whole', 'money', 'time' ), true );
				printf( '<input type="%5$s" id="%1$s" class="%4$s" name="%2$s" value="%3$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), esc_attr( isset( $f['class'] ) ? $f['class'] : ( $small ? 'small-text' : 'regular-text' ) ), 'time' === $f['type'] ? 'time' : ( empty( $f['secret'] ) ? 'text' : 'password' ) );
				echo 'money' === $f['type'] ? ' ' . esc_html( WBWQM_Kit::opt( 'currency' ) ) : ( empty( $f['unit'] ) ? '' : ' ' . esc_html( $f['unit'] ) );
		}
		echo ( empty( $f['help'] ) ? '' : '<p class="description">' . esc_html( $f['help'] ) . '</p>' ) . '</td></tr>';
	}

	private static function how_to() {
		$steps   = WBWQM_Plugin::steps();
		$steps[] = array( __( 'Renew your key', 'wbw-restaurant-qr-code-menu' ), __( 'Your dashboard reminds you 5 days before the key ends. Without a new key the plugin is switched off on your pages; everything you saved is kept.', 'wbw-restaurant-qr-code-menu' ) );
		echo '<ol class="wbwqm-steps">';
		foreach ( $steps as $s ) {
			echo '<li><h3>' . esc_html( $s[0] ) . '</h3><p>' . esc_html( $s[1] ) . '</p></li>';
		}
		echo '</ol>';
		foreach ( WBWQM_Plugin::shortcodes() as $tag => $s ) {
			echo '<h2>' . esc_html( $s['title'] ) . '</h2><p>' . esc_html( $s['about'] ) . '</p><pre>[' . esc_html( $tag ) . ']</pre>';
			foreach ( isset( $s['examples'] ) ? $s['examples'] : array() as $code ) {
				echo '<pre>' . esc_html( $code ) . '</pre>';
			}
			if ( $s['atts'] ) {
				echo '<table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'Option', 'wbw-restaurant-qr-code-menu' ) . '</th><th scope="col">' . esc_html__( 'What it sets', 'wbw-restaurant-qr-code-menu' ) . '</th></tr></thead><tbody>';
				foreach ( $s['atts'] as $key => $a ) {
					$more = isset( $a[2] ) ? ' (' . implode( ', ', array_keys( $a[2] ) ) . ')' : '';
					echo '<tr><td><code>' . esc_html( $key ) . '</code></td><td>' . esc_html( $a[0] . ( $a[1] ? '. ' . $a[1] : '' ) . $more ) . '</td></tr>';
				}
				echo '</tbody></table>';
			}
		}
		echo '<p>' . esc_html__( 'In Elementor and other builders, paste the shortcode into a Shortcode widget. In the block editor, search for “WBW”.', 'wbw-restaurant-qr-code-menu' ) . '</p>';
		echo '<p><a class="button" target="_blank" rel="noopener" href="https://webbuilderwordpress.com/wbw-restaurant-qr-code-menu-plugin/">' . esc_html__( 'Full tutorial', 'wbw-restaurant-qr-code-menu' ) . '</a></p>';
	}
}
