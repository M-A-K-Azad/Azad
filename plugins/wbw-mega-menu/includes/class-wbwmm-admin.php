<?php
/**
 * Appearance > Mega Menu: switches, ready-made templates, settings and help.
 *
 * @package WBWMegaMenu
 */

defined( 'ABSPATH' ) || exit;

class WBWMM_Admin {

	const PAGE = 'wbwmm';
	const CAP  = 'manage_options';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWMM_FILE ), array( __CLASS__, 'links' ) );
		WBWMM_Screens::init();
		foreach ( array( 'widgets', 'settings', 'make' ) as $a ) {
			add_action( 'admin_post_wbwmm_' . $a, array( __CLASS__, 'post_' . $a ) );
		}
	}

	public static function menu() {
		add_submenu_page( 'themes.php', __( 'Mega Menu', 'wbw-mega-menu' ), __( 'Mega Menu', 'wbw-mega-menu' ), self::CAP, self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function links( $links ) {
		if ( current_user_can( self::CAP ) ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'themes.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'wbw-mega-menu' ) . '</a>' );
		}
		return $links;
	}

	public static function assets() {
		if ( ! isset( $_GET['page'] ) || self::PAGE !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_enqueue_style( 'wbwmm-admin', WBWMM_URL . 'assets/admin.css', array(), WBWMM_VERSION );
		wp_enqueue_script( 'wbwmm-admin', WBWMM_URL . 'assets/admin.js', array(), WBWMM_VERSION, true );
	}

	public static function check( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-mega-menu' ), 403 );
		}
		check_admin_referer( 'wbwmm_' . $action );
	}

	public static function back( $note, $tab ) {
		wp_safe_redirect( admin_url( 'themes.php?page=' . self::PAGE . '&wbwmm_note=' . $note . '#' . $tab ) );
		exit;
	}

	public static function post_widgets() {
		self::check( 'widgets' );
		$on = isset( $_POST['on'] ) ? array_map( 'sanitize_key', array_filter( (array) wp_unslash( $_POST['on'] ), 'is_string' ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		WBWMM_Options::save( array( 'off' => array_diff( WBWMM_Options::keys(), $on ) ) );
		self::back( 'saved', 'widgets' );
	}

	public static function post_settings() {
		self::check( 'settings' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- checked above, cleaned in WBWMM_Options::clean().
		WBWMM_Options::save( array( 'main' => isset( $_POST['main'] ) ? wp_unslash( $_POST['main'] ) : '', 'delete_data' => ! empty( $_POST['delete_data'] ) ) + WBWMM_Screens::settings_in() );
		self::back( 'saved', 'settings' );
	}

	public static function post_make() {
		self::check( 'make' );
		$key = isset( $_POST['design'] ) && is_string( $_POST['design'] ) ? sanitize_key( $_POST['design'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$id  = WBWMM_Designs::create( $key );
		if ( ! $id ) {
			self::back( 'failed', 'templates' );
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=elementor' ) );
		exit;
	}

	/* ------------------------------------------------------------ screens */

	private static function notes() {
		$note = isset( $_GET['wbwmm_note'] ) ? sanitize_key( $_GET['wbwmm_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'saved' === $note ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Saved.', 'wbw-mega-menu' ) . '</p></div>';
		} elseif ( 'failed' === $note ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The template could not be made. Try again.', 'wbw-mega-menu' ) . '</p></div>';
		}
		if ( ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The ready-made designs are made of containers. Turn on “Container” under Elementor > Settings > Features to change them. The widgets work without it.', 'wbw-mega-menu' ) . '</p></div>';
		}
	}

	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$own  = WBWMM_Screens::tabs();
		$tabs = $own + array( 'widgets' => __( 'Widgets', 'wbw-mega-menu' ), 'templates' => __( 'Templates', 'wbw-mega-menu' ), 'settings' => __( 'Settings', 'wbw-mega-menu' ), 'how-to' => __( 'How to use', 'wbw-mega-menu' ) );
		?>
		<div class="wrap wbwmm-admin">
		<hr class="wp-header-end">
		<div class="wbwmm-hero">
			<div class="wbwmm-logo">WBW</div>
			<div class="wbwmm-hero-t">
				<h1><?php esc_html_e( 'WBW Mega Menu', 'wbw-mega-menu' ); ?> <span class="wbwmm-ver">v<?php echo esc_html( WBWMM_VERSION ); ?></span></h1>
				<p><?php esc_html_e( 'Menus with columns, pictures, products and your own Elementor designs.', 'wbw-mega-menu' ); ?></p>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a class="wbwmm-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-mega-menu' ); ?></a>
			<?php endif; ?>
		</div>
		<?php
		self::notes();
		echo '<nav class="wbwmm-navtabs" aria-label="' . esc_attr__( 'Sections', 'wbw-mega-menu' ) . '">';
		foreach ( $tabs as $key => $label ) {
			echo '<a href="#' . esc_attr( $key ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav><div class="wbwmm-adbody">';
		foreach ( array_keys( $tabs ) as $i => $key ) {
			echo '<section data-panel="' . esc_attr( $key ) . '"' . ( $i ? ' hidden' : '' ) . '>';
			call_user_func( array( isset( $own[ $key ] ) ? 'WBWMM_Screens' : __CLASS__, 'tab_' . str_replace( '-', '_', $key ) ) );
			echo '</section>';
		}
		echo '</div></div>';
	}

	public static function form( $action, $class = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $class ) . '"><input type="hidden" name="action" value="wbwmm_' . esc_attr( $action ) . '">';
		wp_nonce_field( 'wbwmm_' . $action, '_wpnonce', false );
	}

	public static function save() {
		echo '<p class="wbwmm-savebar"><button class="button button-primary button-large">' . esc_html__( 'Save', 'wbw-mega-menu' ) . '</button></p></form>';
	}

	private static function tab_widgets() {
		$off = WBWMM_Options::get( 'off' );
		self::form( 'widgets' );
		echo '<div class="wbwmm-bar2"><p>' . esc_html__( 'In Elementor you find the widgets in the section “WBW Mega Menu”. Turn off what you do not need. A widget that is off is also no longer shown on pages that use it, until you turn it on again.', 'wbw-mega-menu' ) . '</p><p class="wbwmm-allnone"><button type="button" class="button" data-all="1">' . esc_html__( 'All on', 'wbw-mega-menu' ) . '</button> <button type="button" class="button" data-all="">' . esc_html__( 'All off', 'wbw-mega-menu' ) . '</button></p></div>';
		foreach ( WBWMM_Options::widgets() as $g ) {
			echo '<h2>' . esc_html( $g['title'] ) . '</h2><ul class="wbwmm-switches">';
			foreach ( $g['items'] as $k => $w ) {
				echo '<li><label><input type="checkbox" name="on[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $off, true ), false, false ) . '><i aria-hidden="true"></i><span><b>' . esc_html( $w[0] ) . '</b>' . esc_html( $w[1] ) . '</span></label></li>';
			}
			echo '</ul>';
		}
		self::save();
	}

	private static function tab_templates() {
		$kinds = WBWMM_Screens::kinds();
		self::form( 'make', 'wbwmm-new' );
		echo '<p>' . esc_html__( 'Choose a design. It is copied and opened in Elementor, where you can change everything.', 'wbw-mega-menu' ) . '</p>';
		foreach ( $kinds as $kind => $k ) {
			echo '<h2>' . esc_html( $k[0] ) . '</h2><p>' . esc_html( $k[1] ) . '</p><div class="wbwmm-grid">';
			foreach ( WBWMM_Designs::all() as $key => $d ) {
				if ( $kind === $d[0] ) {
					echo '<button name="design" value="' . esc_attr( $key ) . '"><img src="' . esc_url( WBWMM_URL . 'assets/designs/' . $key . '.webp' ) . '" alt="" loading="lazy" width="560" height="380"><span>' . esc_html( $d[1] ) . '</span></button>';
				}
			}
			echo '</div>';
		}
		echo '</form>';
	}

	private static function tab_settings() {
		$o = WBWMM_Options::get();
		self::form( 'settings' );
		echo '<h2>' . esc_html__( 'Main colour', 'wbw-mega-menu' ) . '</h2><p><label><input type="color" name="main" value="' . esc_attr( $o['main'] ) . '"> ' . esc_html__( 'For buttons and marked parts of all widgets. Each widget can have its own colours in Elementor.', 'wbw-mega-menu' ) . '</label></p>';
		echo '<h2>' . esc_html__( 'When the plugin is deleted', 'wbw-mega-menu' ) . '</h2><p><label><input type="checkbox" name="delete_data" value="1"' . checked( $o['delete_data'], 1, false ) . '> ' . esc_html__( 'Also delete the settings and the license key. Your Elementor templates and pages stay.', 'wbw-mega-menu' ) . '</label></p>';
		WBWMM_Screens::settings_out();
		self::save();
	}

	private static function tab_how_to() {
		$parts = WBWMM_Screens::steps();
		foreach ( $parts as $p ) {
			echo '<h2>' . esc_html( $p[0] ) . '</h2><ol class="wbwmm-steps">';
			foreach ( $p[1] as $t ) {
				echo '<li>' . esc_html( $t ) . '</li>';
			}
			echo '</ol>';
		}
	}
}
