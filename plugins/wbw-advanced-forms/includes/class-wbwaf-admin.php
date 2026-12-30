<?php
/**
 * Forms: switches, ready-made templates, settings and help.
 *
 * @package WBWAdvancedForms
 */

defined( 'ABSPATH' ) || exit;

class WBWAF_Admin {

	const PAGE = 'wbwaf';
	const CAP  = 'manage_options';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWAF_FILE ), array( __CLASS__, 'links' ) );
		WBWAF_Screens::init();
		foreach ( array( 'widgets', 'settings', 'make' ) as $a ) {
			add_action( 'admin_post_wbwaf_' . $a, array( __CLASS__, 'post_' . $a ) );
		}
	}

	public static function menu() {
		add_menu_page( __( 'Forms', 'wbw-advanced-forms' ), __( 'Forms', 'wbw-advanced-forms' ), self::CAP, self::PAGE, array( __CLASS__, 'page' ), 'dashicons-feedback', 58 );
	}

	public static function links( $links ) {
		if ( current_user_can( self::CAP ) ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'wbw-advanced-forms' ) . '</a>' );
		}
		return $links;
	}

	public static function assets() {
		if ( ! isset( $_GET['page'] ) || self::PAGE !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_enqueue_style( 'wbwaf-admin', WBWAF_URL . 'assets/admin.css', array(), WBWAF_VERSION );
		wp_enqueue_script( 'wbwaf-admin', WBWAF_URL . 'assets/admin.js', array(), WBWAF_VERSION, true );
	}

	public static function check( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-advanced-forms' ), 403 );
		}
		check_admin_referer( 'wbwaf_' . $action );
	}

	public static function back( $note, $tab ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&wbwaf_note=' . $note . '#' . $tab ) );
		exit;
	}

	public static function post_widgets() {
		self::check( 'widgets' );
		$on = isset( $_POST['on'] ) ? array_map( 'sanitize_key', array_filter( (array) wp_unslash( $_POST['on'] ), 'is_string' ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		WBWAF_Options::save( array( 'off' => array_diff( WBWAF_Options::keys(), $on ) ) );
		self::back( 'saved', 'widgets' );
	}

	public static function post_settings() {
		self::check( 'settings' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- checked above, cleaned in WBWAF_Options::clean().
		WBWAF_Options::save( array( 'main' => isset( $_POST['main'] ) ? wp_unslash( $_POST['main'] ) : '', 'delete_data' => ! empty( $_POST['delete_data'] ) ) + WBWAF_Screens::settings_in() );
		if ( ! empty( $_POST['wbwaf_test'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			self::back( WBWAF_Screens::send_test() ? 'tested' : 'mailbad', 'settings' );
		}
		self::back( 'saved', 'settings' );
	}

	public static function post_make() {
		self::check( 'make' );
		$key = isset( $_POST['design'] ) && is_string( $_POST['design'] ) ? sanitize_key( $_POST['design'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$id  = WBWAF_Designs::create( $key );
		if ( ! $id ) {
			self::back( 'failed', 'templates' );
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=elementor' ) );
		exit;
	}

	/* ------------------------------------------------------------ screens */

	private static function notes() {
		$note = isset( $_GET['wbwaf_note'] ) ? sanitize_key( $_GET['wbwaf_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'saved' === $note ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Saved.', 'wbw-advanced-forms' ) . '</p></div>';
		} elseif ( 'tested' === $note ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Saved. The test e-mail was handed over for sending. If it does not arrive, look into your spam folder or use an SMTP plugin.', 'wbw-advanced-forms' ) . '</p></div>';
		} elseif ( 'mailbad' === $note ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Saved, but your website could not send the test e-mail. Ask your host or use an SMTP plugin.', 'wbw-advanced-forms' ) . '</p></div>';
		} elseif ( 'failed' === $note ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The template could not be made. Try again.', 'wbw-advanced-forms' ) . '</p></div>';
		}
		if ( ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The ready-made designs are made of containers. Turn on “Container” under Elementor > Settings > Features to change them. The widgets work without it.', 'wbw-advanced-forms' ) . '</p></div>';
		}
	}

	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$own  = WBWAF_Screens::tabs();
		$tabs = $own + array( 'widgets' => __( 'Widgets', 'wbw-advanced-forms' ), 'templates' => __( 'Templates', 'wbw-advanced-forms' ), 'settings' => __( 'Settings', 'wbw-advanced-forms' ), 'how-to' => __( 'How to use', 'wbw-advanced-forms' ) );
		?>
		<div class="wrap wbwaf-admin" data-sure="<?php esc_attr_e( 'Delete for good? This cannot be undone.', 'wbw-advanced-forms' ); ?>">
		<hr class="wp-header-end">
		<div class="wbwaf-hero">
			<div class="wbwaf-logo">WBW</div>
			<div class="wbwaf-hero-t">
				<h1><?php esc_html_e( 'WBW Advanced Forms', 'wbw-advanced-forms' ); ?> <span class="wbwaf-ver">v<?php echo esc_html( WBWAF_VERSION ); ?></span></h1>
				<p><?php esc_html_e( 'Forms with steps, conditions, uploads and saved submissions.', 'wbw-advanced-forms' ); ?></p>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a class="wbwaf-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-advanced-forms' ); ?></a>
			<?php endif; ?>
		</div>
		<?php
		self::notes();
		echo '<nav class="wbwaf-navtabs" aria-label="' . esc_attr__( 'Sections', 'wbw-advanced-forms' ) . '">';
		foreach ( $tabs as $key => $label ) {
			echo '<a href="#' . esc_attr( $key ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav><div class="wbwaf-adbody">';
		foreach ( array_keys( $tabs ) as $i => $key ) {
			echo '<section data-panel="' . esc_attr( $key ) . '"' . ( $i ? ' hidden' : '' ) . '>';
			call_user_func( array( isset( $own[ $key ] ) ? 'WBWAF_Screens' : __CLASS__, 'tab_' . str_replace( '-', '_', $key ) ) );
			echo '</section>';
		}
		echo '</div></div>';
	}

	public static function form( $action, $class = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $class ) . '"><input type="hidden" name="action" value="wbwaf_' . esc_attr( $action ) . '">';
		wp_nonce_field( 'wbwaf_' . $action, '_wpnonce', false );
	}

	public static function save() {
		echo '<p class="wbwaf-savebar"><button class="button button-primary button-large">' . esc_html__( 'Save', 'wbw-advanced-forms' ) . '</button></p></form>';
	}

	private static function tab_widgets() {
		$off = WBWAF_Options::get( 'off' );
		self::form( 'widgets' );
		echo '<div class="wbwaf-bar2"><p>' . esc_html__( 'In Elementor you find the widgets in the section “WBW Advanced Forms”. Turn off what you do not need. A widget that is off is also no longer shown on pages that use it, until you turn it on again.', 'wbw-advanced-forms' ) . '</p><p class="wbwaf-allnone"><button type="button" class="button" data-all="1">' . esc_html__( 'All on', 'wbw-advanced-forms' ) . '</button> <button type="button" class="button" data-all="">' . esc_html__( 'All off', 'wbw-advanced-forms' ) . '</button></p></div>';
		foreach ( WBWAF_Options::widgets() as $g ) {
			echo '<h2>' . esc_html( $g['title'] ) . '</h2><ul class="wbwaf-switches">';
			foreach ( $g['items'] as $k => $w ) {
				echo '<li><label><input type="checkbox" name="on[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $off, true ), false, false ) . '><i aria-hidden="true"></i><span><b>' . esc_html( $w[0] ) . '</b>' . esc_html( $w[1] ) . '</span></label></li>';
			}
			echo '</ul>';
		}
		self::save();
	}

	private static function tab_templates() {
		$kinds = WBWAF_Screens::kinds();
		self::form( 'make', 'wbwaf-new' );
		echo '<p>' . esc_html__( 'Choose a design. It is copied and opened in Elementor, where you can change everything.', 'wbw-advanced-forms' ) . '</p>';
		foreach ( $kinds as $kind => $k ) {
			echo '<h2>' . esc_html( $k[0] ) . '</h2><p>' . esc_html( $k[1] ) . '</p><div class="wbwaf-grid">';
			foreach ( WBWAF_Designs::all() as $key => $d ) {
				if ( $kind === $d[0] ) {
					echo '<button name="design" value="' . esc_attr( $key ) . '"><img src="' . esc_url( WBWAF_URL . 'assets/designs/' . $key . '.webp' ) . '" alt="" loading="lazy" width="560" height="380"><span>' . esc_html( $d[1] ) . '</span></button>';
				}
			}
			echo '</div>';
		}
		echo '</form>';
	}

	private static function tab_settings() {
		$o = WBWAF_Options::get();
		self::form( 'settings' );
		echo '<h2>' . esc_html__( 'Main colour', 'wbw-advanced-forms' ) . '</h2><p><label><input type="color" name="main" value="' . esc_attr( $o['main'] ) . '"> ' . esc_html__( 'For buttons and marked parts of all widgets. Each widget can have its own colours in Elementor.', 'wbw-advanced-forms' ) . '</label></p>';
		echo '<h2>' . esc_html__( 'When the plugin is deleted', 'wbw-advanced-forms' ) . '</h2><p><label><input type="checkbox" name="delete_data" value="1"' . checked( $o['delete_data'], 1, false ) . '> ' . esc_html__( 'Also delete all submissions with their files, the settings and the license key. Your Elementor templates and pages stay.', 'wbw-advanced-forms' ) . '</label></p>';
		WBWAF_Screens::settings_out();
		self::save();
	}

	private static function tab_how_to() {
		$parts = WBWAF_Screens::steps();
		foreach ( $parts as $p ) {
			echo '<h2>' . esc_html( $p[0] ) . '</h2><ol class="wbwaf-steps">';
			foreach ( $p[1] as $t ) {
				echo '<li>' . esc_html( $t ) . '</li>';
			}
			echo '</ol>';
		}
		echo '<h2>' . esc_html__( 'Script for Google Sheets', 'wbw-advanced-forms' ) . '</h2><textarea class="wbwaf-script code" rows="14" readonly aria-label="' . esc_attr__( 'Script for Google Sheets', 'wbw-advanced-forms' ) . '">' . esc_textarea( WBWAF_Connect::sheet_script() ) . '</textarea>';
	}
}
