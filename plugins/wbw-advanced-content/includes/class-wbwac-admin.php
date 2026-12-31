<?php
/**
 * Advanced Content: switches, ready-made templates, settings and help.
 *
 * @package WBWAdvancedContent
 */

defined( 'ABSPATH' ) || exit;

class WBWAC_Admin {

	const PAGE = 'wbwac';
	const CAP  = 'manage_options';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWAC_FILE ), array( __CLASS__, 'links' ) );
		WBWAC_Screens::init();
		foreach ( array( 'widgets', 'settings', 'make' ) as $a ) {
			add_action( 'admin_post_wbwac_' . $a, array( __CLASS__, 'post_' . $a ) );
		}
	}

	public static function menu() {
		add_menu_page( __( 'Advanced Content', 'wbw-advanced-content' ), __( 'Advanced Content', 'wbw-advanced-content' ), self::CAP, self::PAGE, array( __CLASS__, 'page' ), 'dashicons-welcome-widgets-menus', 58 );
	}

	public static function links( $links ) {
		if ( current_user_can( self::CAP ) ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'wbw-advanced-content' ) . '</a>' );
		}
		return $links;
	}

	public static function assets() {
		if ( ! isset( $_GET['page'] ) || self::PAGE !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_enqueue_style( 'wbwac-admin', WBWAC_URL . 'assets/admin.css', array(), WBWAC_VERSION );
		wp_enqueue_script( 'wbwac-admin', WBWAC_URL . 'assets/admin.js', array(), WBWAC_VERSION, true );
	}

	public static function check( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-advanced-content' ), 403 );
		}
		check_admin_referer( 'wbwac_' . $action );
	}

	public static function back( $note, $tab ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&wbwac_note=' . $note . '#' . $tab ) );
		exit;
	}

	public static function post_widgets() {
		self::check( 'widgets' );
		$on = isset( $_POST['on'] ) ? array_map( 'sanitize_key', array_filter( (array) wp_unslash( $_POST['on'] ), 'is_string' ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		WBWAC_Options::save( array( 'off' => array_diff( WBWAC_Options::keys(), $on ) ) );
		self::back( 'saved', 'widgets' );
	}

	public static function post_settings() {
		self::check( 'settings' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- checked above, cleaned in WBWAC_Options::clean().
		WBWAC_Options::save( array( 'main' => isset( $_POST['main'] ) ? wp_unslash( $_POST['main'] ) : '', 'delete_data' => ! empty( $_POST['delete_data'] ) ) + WBWAC_Screens::settings_in() );
		self::back( 'saved', 'settings' );
	}

	public static function post_make() {
		self::check( 'make' );
		$key = isset( $_POST['design'] ) && is_string( $_POST['design'] ) ? sanitize_key( $_POST['design'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$id  = WBWAC_Designs::create( $key );
		if ( ! $id ) {
			self::back( 'failed', 'templates' );
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=elementor' ) );
		exit;
	}

	/* ------------------------------------------------------------ screens */

	private static function notes() {
		$note = isset( $_GET['wbwac_note'] ) ? sanitize_key( $_GET['wbwac_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'saved' === $note ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Saved.', 'wbw-advanced-content' ) . '</p></div>';
		} elseif ( 'failed' === $note ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The template could not be made. Try again.', 'wbw-advanced-content' ) . '</p></div>';
		}
		if ( ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The ready-made designs are made of containers. Turn on “Container” under Elementor > Settings > Features to change them. The widgets work without it.', 'wbw-advanced-content' ) . '</p></div>';
		}
	}

	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$own  = WBWAC_Screens::tabs();
		$tabs = $own + array( 'widgets' => __( 'Widgets', 'wbw-advanced-content' ), 'templates' => __( 'Templates', 'wbw-advanced-content' ), 'settings' => __( 'Settings', 'wbw-advanced-content' ), 'how-to' => __( 'How to use', 'wbw-advanced-content' ) );
		?>
		<div class="wrap wbwac-admin">
		<hr class="wp-header-end">
		<div class="wbwac-hero">
			<div class="wbwac-logo">WBW</div>
			<div class="wbwac-hero-t">
				<h1><?php esc_html_e( 'WBW Advanced Content', 'wbw-advanced-content' ); ?> <span class="wbwac-ver">v<?php echo esc_html( WBWAC_VERSION ); ?></span></h1>
				<p><?php esc_html_e( 'Accordions, tabs, boxes, counters, timelines and more for Elementor’s free version.', 'wbw-advanced-content' ); ?></p>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a class="wbwac-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-advanced-content' ); ?></a>
			<?php endif; ?>
		</div>
		<?php
		self::notes();
		echo '<nav class="wbwac-navtabs" aria-label="' . esc_attr__( 'Sections', 'wbw-advanced-content' ) . '">';
		foreach ( $tabs as $key => $label ) {
			echo '<a href="#' . esc_attr( $key ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav><div class="wbwac-adbody">';
		foreach ( array_keys( $tabs ) as $i => $key ) {
			echo '<section data-panel="' . esc_attr( $key ) . '"' . ( $i ? ' hidden' : '' ) . '>';
			call_user_func( array( isset( $own[ $key ] ) ? 'WBWAC_Screens' : __CLASS__, 'tab_' . str_replace( '-', '_', $key ) ) );
			echo '</section>';
		}
		echo '</div></div>';
	}

	public static function form( $action, $class = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $class ) . '"><input type="hidden" name="action" value="wbwac_' . esc_attr( $action ) . '">';
		wp_nonce_field( 'wbwac_' . $action, '_wpnonce', false );
	}

	public static function save() {
		echo '<p class="wbwac-savebar"><button class="button button-primary button-large">' . esc_html__( 'Save', 'wbw-advanced-content' ) . '</button></p></form>';
	}

	private static function tab_widgets() {
		$off = WBWAC_Options::get( 'off' );
		self::form( 'widgets' );
		echo '<div class="wbwac-bar2"><p>' . esc_html__( 'In Elementor you find the widgets in the section “WBW Advanced Content”. Turn off what you do not need. A widget that is off is also no longer shown on pages that use it, until you turn it on again.', 'wbw-advanced-content' ) . '</p><p class="wbwac-allnone"><button type="button" class="button" data-all="1">' . esc_html__( 'All on', 'wbw-advanced-content' ) . '</button> <button type="button" class="button" data-all="">' . esc_html__( 'All off', 'wbw-advanced-content' ) . '</button></p></div>';
		foreach ( WBWAC_Options::widgets() as $g ) {
			echo '<h2>' . esc_html( $g['title'] ) . '</h2><ul class="wbwac-switches">';
			foreach ( $g['items'] as $k => $w ) {
				echo '<li><label><input type="checkbox" name="on[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $off, true ), false, false ) . '><i aria-hidden="true"></i><span><b>' . esc_html( $w[0] ) . '</b>' . esc_html( $w[1] ) . '</span></label></li>';
			}
			echo '</ul>';
		}
		self::save();
	}

	private static function tab_templates() {
		$kinds = WBWAC_Screens::kinds();
		self::form( 'make', 'wbwac-new' );
		echo '<p>' . esc_html__( 'Choose a design. It is copied and opened in Elementor, where you can change everything.', 'wbw-advanced-content' ) . '</p>';
		foreach ( $kinds as $kind => $k ) {
			echo '<h2>' . esc_html( $k[0] ) . '</h2><p>' . esc_html( $k[1] ) . '</p><div class="wbwac-grid">';
			foreach ( WBWAC_Designs::all() as $key => $d ) {
				if ( $kind === $d[0] ) {
					echo '<button name="design" value="' . esc_attr( $key ) . '"><img src="' . esc_url( WBWAC_URL . 'assets/designs/' . $key . '.webp' ) . '" alt="" loading="lazy" width="560" height="380"><span>' . esc_html( $d[1] ) . '</span></button>';
				}
			}
			echo '</div>';
		}
		echo '</form>';
	}

	private static function tab_settings() {
		$o = WBWAC_Options::get();
		self::form( 'settings' );
		echo '<h2>' . esc_html__( 'Main colour', 'wbw-advanced-content' ) . '</h2><p><label><input type="color" name="main" value="' . esc_attr( $o['main'] ) . '"> ' . esc_html__( 'For buttons and marked parts of all widgets. Each widget can have its own colours in Elementor.', 'wbw-advanced-content' ) . '</label></p>';
		echo '<h2>' . esc_html__( 'When the plugin is deleted', 'wbw-advanced-content' ) . '</h2><p><label><input type="checkbox" name="delete_data" value="1"' . checked( $o['delete_data'], 1, false ) . '> ' . esc_html__( 'Also delete the settings and the license key. Your Elementor templates and pages stay.', 'wbw-advanced-content' ) . '</label></p>';
		WBWAC_Screens::settings_out();
		self::save();
	}

	private static function tab_how_to() {
		$parts = WBWAC_Screens::steps();
		foreach ( $parts as $p ) {
			echo '<h2>' . esc_html( $p[0] ) . '</h2><ol class="wbwac-steps">';
			foreach ( $p[1] as $t ) {
				echo '<li>' . esc_html( $t ) . '</li>';
			}
			echo '</ol>';
		}
	}
}
