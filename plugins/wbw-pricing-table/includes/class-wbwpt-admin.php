<?php
/**
 * Pricing Tables: switches, ready-made templates, settings and help.
 *
 * @package WBWPricingTable
 */

defined( 'ABSPATH' ) || exit;

class WBWPT_Admin {

	const PAGE = 'wbwpt';
	const CAP  = 'manage_options';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWPT_FILE ), array( __CLASS__, 'links' ) );
		WBWPT_Screens::init();
		foreach ( array( 'widgets', 'settings', 'make' ) as $a ) {
			add_action( 'admin_post_wbwpt_' . $a, array( __CLASS__, 'post_' . $a ) );
		}
	}

	public static function menu() {
		add_menu_page( __( 'Pricing Tables', 'wbw-pricing-table' ), __( 'Pricing Tables', 'wbw-pricing-table' ), self::CAP, self::PAGE, array( __CLASS__, 'page' ), 'dashicons-money-alt', 58 );
	}

	public static function links( $links ) {
		if ( current_user_can( self::CAP ) ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'wbw-pricing-table' ) . '</a>' );
		}
		return $links;
	}

	public static function assets() {
		if ( ! isset( $_GET['page'] ) || self::PAGE !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_enqueue_style( 'wbwpt-admin', WBWPT_URL . 'assets/admin.css', array(), WBWPT_VERSION );
		wp_enqueue_script( 'wbwpt-admin', WBWPT_URL . 'assets/admin.js', array(), WBWPT_VERSION, true );
	}

	public static function check( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-pricing-table' ), 403 );
		}
		check_admin_referer( 'wbwpt_' . $action );
	}

	public static function back( $note, $tab ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&wbwpt_note=' . $note . '#' . $tab ) );
		exit;
	}

	public static function post_widgets() {
		self::check( 'widgets' );
		$on = isset( $_POST['on'] ) ? array_map( 'sanitize_key', array_filter( (array) wp_unslash( $_POST['on'] ), 'is_string' ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		WBWPT_Options::save( array( 'off' => array_diff( WBWPT_Options::keys(), $on ) ) );
		self::back( 'saved', 'widgets' );
	}

	public static function post_settings() {
		self::check( 'settings' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- checked above, cleaned in WBWPT_Options::clean().
		WBWPT_Options::save( array( 'main' => isset( $_POST['main'] ) ? wp_unslash( $_POST['main'] ) : '', 'delete_data' => ! empty( $_POST['delete_data'] ) ) + WBWPT_Screens::settings_in() );
		self::back( 'saved', 'settings' );
	}

	public static function post_make() {
		self::check( 'make' );
		$key = isset( $_POST['design'] ) && is_string( $_POST['design'] ) ? sanitize_key( $_POST['design'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$id  = WBWPT_Designs::create( $key );
		if ( ! $id ) {
			self::back( 'failed', 'templates' );
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=elementor' ) );
		exit;
	}

	/* ------------------------------------------------------------ screens */

	private static function notes() {
		$note = isset( $_GET['wbwpt_note'] ) ? sanitize_key( $_GET['wbwpt_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'saved' === $note ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Saved.', 'wbw-pricing-table' ) . '</p></div>';
		} elseif ( 'failed' === $note ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The template could not be made. Try again.', 'wbw-pricing-table' ) . '</p></div>';
		}
		if ( ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The ready-made designs are made of containers. Turn on “Container” under Elementor > Settings > Features to change them. The widgets work without it.', 'wbw-pricing-table' ) . '</p></div>';
		}
	}

	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$own  = WBWPT_Screens::tabs();
		$tabs = $own + array( 'widgets' => __( 'Widgets', 'wbw-pricing-table' ), 'templates' => __( 'Templates', 'wbw-pricing-table' ), 'settings' => __( 'Settings', 'wbw-pricing-table' ), 'how-to' => __( 'How to use', 'wbw-pricing-table' ) );
		?>
		<div class="wrap wbwpt-admin">
		<hr class="wp-header-end">
		<div class="wbwpt-hero">
			<div class="wbwpt-logo">WBW</div>
			<div class="wbwpt-hero-t">
				<h1><?php esc_html_e( 'WBW Pricing Table', 'wbw-pricing-table' ); ?> <span class="wbwpt-ver">v<?php echo esc_html( WBWPT_VERSION ); ?></span></h1>
				<p><?php esc_html_e( 'Pricing tables, comparison tables and price lists.', 'wbw-pricing-table' ); ?></p>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a class="wbwpt-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-pricing-table' ); ?></a>
			<?php endif; ?>
		</div>
		<?php
		self::notes();
		echo '<nav class="wbwpt-navtabs" aria-label="' . esc_attr__( 'Sections', 'wbw-pricing-table' ) . '">';
		foreach ( $tabs as $key => $label ) {
			echo '<a href="#' . esc_attr( $key ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav><div class="wbwpt-adbody">';
		foreach ( array_keys( $tabs ) as $i => $key ) {
			echo '<section data-panel="' . esc_attr( $key ) . '"' . ( $i ? ' hidden' : '' ) . '>';
			call_user_func( array( isset( $own[ $key ] ) ? 'WBWPT_Screens' : __CLASS__, 'tab_' . str_replace( '-', '_', $key ) ) );
			echo '</section>';
		}
		echo '</div></div>';
	}

	public static function form( $action, $class = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $class ) . '"><input type="hidden" name="action" value="wbwpt_' . esc_attr( $action ) . '">';
		wp_nonce_field( 'wbwpt_' . $action, '_wpnonce', false );
	}

	public static function save() {
		echo '<p class="wbwpt-savebar"><button class="button button-primary button-large">' . esc_html__( 'Save', 'wbw-pricing-table' ) . '</button></p></form>';
	}

	private static function tab_widgets() {
		$off = WBWPT_Options::get( 'off' );
		self::form( 'widgets' );
		echo '<div class="wbwpt-bar2"><p>' . esc_html__( 'In Elementor you find the widgets in the section “WBW Pricing Table”. Turn off what you do not need. A widget that is off is also no longer shown on pages that use it, until you turn it on again.', 'wbw-pricing-table' ) . '</p><p class="wbwpt-allnone"><button type="button" class="button" data-all="1">' . esc_html__( 'All on', 'wbw-pricing-table' ) . '</button> <button type="button" class="button" data-all="">' . esc_html__( 'All off', 'wbw-pricing-table' ) . '</button></p></div>';
		foreach ( WBWPT_Options::widgets() as $g ) {
			echo '<h2>' . esc_html( $g['title'] ) . '</h2><ul class="wbwpt-switches">';
			foreach ( $g['items'] as $k => $w ) {
				echo '<li><label><input type="checkbox" name="on[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $off, true ), false, false ) . '><i aria-hidden="true"></i><span><b>' . esc_html( $w[0] ) . '</b>' . esc_html( $w[1] ) . '</span></label></li>';
			}
			echo '</ul>';
		}
		self::save();
	}

	private static function tab_templates() {
		$kinds = WBWPT_Screens::kinds();
		self::form( 'make', 'wbwpt-new' );
		echo '<p>' . esc_html__( 'Choose a design. It is copied and opened in Elementor, where you can change everything.', 'wbw-pricing-table' ) . '</p>';
		foreach ( $kinds as $kind => $k ) {
			echo '<h2>' . esc_html( $k[0] ) . '</h2><p>' . esc_html( $k[1] ) . '</p><div class="wbwpt-grid">';
			foreach ( WBWPT_Designs::all() as $key => $d ) {
				if ( $kind === $d[0] ) {
					echo '<button name="design" value="' . esc_attr( $key ) . '"><img src="' . esc_url( WBWPT_URL . 'assets/designs/' . $key . '.webp' ) . '" alt="" loading="lazy" width="560" height="380"><span>' . esc_html( $d[1] ) . '</span></button>';
				}
			}
			echo '</div>';
		}
		echo '</form>';
	}

	private static function tab_settings() {
		$o = WBWPT_Options::get();
		self::form( 'settings' );
		echo '<h2>' . esc_html__( 'Main colour', 'wbw-pricing-table' ) . '</h2><p><label><input type="color" name="main" value="' . esc_attr( $o['main'] ) . '"> ' . esc_html__( 'For buttons and marked parts of all widgets. Each widget can have its own colours in Elementor.', 'wbw-pricing-table' ) . '</label></p>';
		echo '<h2>' . esc_html__( 'When the plugin is deleted', 'wbw-pricing-table' ) . '</h2><p><label><input type="checkbox" name="delete_data" value="1"' . checked( $o['delete_data'], 1, false ) . '> ' . esc_html__( 'Also delete the settings and the license key. Your Elementor templates and pages stay.', 'wbw-pricing-table' ) . '</label></p>';
		WBWPT_Screens::settings_out();
		self::save();
	}

	private static function tab_how_to() {
		$parts = WBWPT_Screens::steps();
		foreach ( $parts as $p ) {
			echo '<h2>' . esc_html( $p[0] ) . '</h2><ol class="wbwpt-steps">';
			foreach ( $p[1] as $t ) {
				echo '<li>' . esc_html( $t ) . '</li>';
			}
			echo '</ol>';
		}
	}
}
