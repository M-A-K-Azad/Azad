<?php
/**
 * Posts > Post Grid Widgets: switches, ready-made templates, post pages, settings and help.
 *
 * @package WBWPostGrid
 */

defined( 'ABSPATH' ) || exit;

class WBWBW_Admin {

	const PAGE = 'wbwbw';
	const CAP  = 'manage_options';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWBW_FILE ), array( __CLASS__, 'links' ) );
		foreach ( array( 'widgets', 'pages', 'settings', 'make' ) as $a ) {
			add_action( 'admin_post_wbwbw_' . $a, array( __CLASS__, 'post_' . $a ) );
		}
	}

	public static function menu() {
		add_submenu_page( 'edit.php', __( 'Post Grid Widgets', 'wbw-post-grid' ), __( 'Post Grid Widgets', 'wbw-post-grid' ), self::CAP, self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function links( $links ) {
		if ( current_user_can( self::CAP ) ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'edit.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'wbw-post-grid' ) . '</a>' );
		}
		return $links;
	}

	public static function assets() {
		if ( ! isset( $_GET['page'] ) || self::PAGE !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_enqueue_style( 'wbwbw-admin', WBWBW_URL . 'assets/admin.css', array(), WBWBW_VERSION );
		wp_enqueue_script( 'wbwbw-admin', WBWBW_URL . 'assets/admin.js', array(), WBWBW_VERSION, true );
	}

	private static function check( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-post-grid' ), 403 );
		}
		check_admin_referer( 'wbwbw_' . $action );
	}

	private static function back( $note, $tab ) {
		wp_safe_redirect( admin_url( 'edit.php?page=' . self::PAGE . '&wbwbw_note=' . $note . '#' . $tab ) );
		exit;
	}

	public static function post_widgets() {
		self::check( 'widgets' );
		$on = isset( $_POST['on'] ) ? array_map( 'sanitize_key', array_filter( (array) wp_unslash( $_POST['on'] ), 'is_string' ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		WBWBW_Options::save( array( 'off' => array_diff( WBWBW_Options::keys(), $on ) ) );
		self::back( 'saved', 'widgets' );
	}

	public static function post_pages() {
		self::check( 'pages' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked above, cleaned in WBWBW_Options::clean().
		WBWBW_Options::save( array( 'pages' => isset( $_POST['pages'] ) ? wp_unslash( $_POST['pages'] ) : array() ) );
		self::back( 'saved', 'pages' );
	}

	public static function post_settings() {
		self::check( 'settings' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- checked above, cleaned in WBWBW_Options::clean().
		WBWBW_Options::save( array( 'main' => isset( $_POST['main'] ) ? wp_unslash( $_POST['main'] ) : '', 'delete_data' => ! empty( $_POST['delete_data'] ) ) );
		self::back( 'saved', 'settings' );
	}

	public static function post_make() {
		self::check( 'make' );
		$key = isset( $_POST['design'] ) && is_string( $_POST['design'] ) ? sanitize_key( $_POST['design'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$id  = WBWBW_Designs::create( $key );
		if ( ! $id ) {
			self::back( 'failed', 'templates' );
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=elementor' ) );
		exit;
	}

	/* ------------------------------------------------------------ screens */

	private static function notes() {
		$note = isset( $_GET['wbwbw_note'] ) ? sanitize_key( $_GET['wbwbw_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'saved' === $note ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Saved.', 'wbw-post-grid' ) . '</p></div>';
		} elseif ( 'failed' === $note ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The template could not be made. Try again.', 'wbw-post-grid' ) . '</p></div>';
		}
		if ( ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The ready-made designs are made of containers. Turn on “Container” under Elementor > Settings > Features to change them. The widgets work without it.', 'wbw-post-grid' ) . '</p></div>';
		}
	}

	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$tabs = array( 'widgets' => __( 'Widgets', 'wbw-post-grid' ), 'templates' => __( 'Templates', 'wbw-post-grid' ), 'pages' => __( 'Post pages', 'wbw-post-grid' ), 'settings' => __( 'Settings', 'wbw-post-grid' ), 'how-to' => __( 'How to use', 'wbw-post-grid' ) );
		?>
		<div class="wrap wbwbw-admin">
		<hr class="wp-header-end">
		<div class="wbwbw-hero">
			<div class="wbwbw-logo">WBW</div>
			<div class="wbwbw-hero-t">
				<h1><?php esc_html_e( 'WBW Post Grid', 'wbw-post-grid' ); ?> <span class="wbwbw-ver">v<?php echo esc_html( WBWBW_VERSION ); ?></span></h1>
				<p><?php esc_html_e( 'Post grids, magazines, filters and post pages for Elementor’s free version.', 'wbw-post-grid' ); ?></p>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a class="wbwbw-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-post-grid' ); ?></a>
			<?php endif; ?>
		</div>
		<?php
		self::notes();
		echo '<nav class="wbwbw-navtabs" aria-label="' . esc_attr__( 'Sections', 'wbw-post-grid' ) . '">';
		foreach ( $tabs as $key => $label ) {
			echo '<a href="#' . esc_attr( $key ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav><div class="wbwbw-adbody">';
		foreach ( array_keys( $tabs ) as $i => $key ) {
			echo '<section data-panel="' . esc_attr( $key ) . '"' . ( $i ? ' hidden' : '' ) . '>';
			call_user_func( array( __CLASS__, 'tab_' . str_replace( '-', '_', $key ) ) );
			echo '</section>';
		}
		echo '</div></div>';
	}

	private static function form( $action, $class = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $class ) . '"><input type="hidden" name="action" value="wbwbw_' . esc_attr( $action ) . '">';
		wp_nonce_field( 'wbwbw_' . $action, '_wpnonce', false );
	}

	private static function save() {
		echo '<p class="wbwbw-savebar"><button class="button button-primary button-large">' . esc_html__( 'Save', 'wbw-post-grid' ) . '</button></p></form>';
	}

	private static function tab_widgets() {
		$off = WBWBW_Options::get( 'off' );
		self::form( 'widgets' );
		echo '<div class="wbwbw-bar2"><p>' . esc_html__( 'In Elementor you find the widgets in the section “WBW Blog”. Turn off what you do not need. A widget that is off is also no longer shown on pages that use it, until you turn it on again.', 'wbw-post-grid' ) . '</p><p class="wbwbw-allnone"><button type="button" class="button" data-all="1">' . esc_html__( 'All on', 'wbw-post-grid' ) . '</button> <button type="button" class="button" data-all="">' . esc_html__( 'All off', 'wbw-post-grid' ) . '</button></p></div>';
		foreach ( WBWBW_Options::widgets() as $g ) {
			echo '<h2>' . esc_html( $g['title'] ) . '</h2><ul class="wbwbw-switches">';
			foreach ( $g['items'] as $k => $w ) {
				echo '<li><label><input type="checkbox" name="on[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $off, true ), false, false ) . '><i aria-hidden="true"></i><span><b>' . esc_html( $w[0] ) . '</b>' . esc_html( $w[1] ) . '</span></label></li>';
			}
			echo '</ul>';
		}
		self::save();
	}

	private static function tab_templates() {
		$kinds = array(
			'card'   => array( __( 'Post cards', 'wbw-post-grid' ), __( 'Your own card for every list. In a list widget, choose Card > My Elementor template.', 'wbw-post-grid' ) ),
			'single' => array( __( 'Post pages', 'wbw-post-grid' ), __( 'Change it in Elementor, then turn it on in the tab “Post pages”.', 'wbw-post-grid' ) ),
			'page'   => array( __( 'Pages', 'wbw-post-grid' ), __( 'Added as a draft. Visitors see it when you publish it.', 'wbw-post-grid' ) ),
		);
		self::form( 'make', 'wbwbw-new' );
		echo '<p>' . esc_html__( 'Choose a design. It is copied and opened in Elementor, where you can change everything.', 'wbw-post-grid' ) . '</p>';
		foreach ( $kinds as $kind => $k ) {
			echo '<h2>' . esc_html( $k[0] ) . '</h2><p>' . esc_html( $k[1] ) . '</p><div class="wbwbw-grid">';
			foreach ( WBWBW_Designs::all() as $key => $d ) {
				if ( $kind === $d[0] ) {
					echo '<button name="design" value="' . esc_attr( $key ) . '"><img src="' . esc_url( WBWBW_URL . 'assets/designs/' . $key . '.webp' ) . '" alt="" loading="lazy" width="560" height="380"><span>' . esc_html( $d[1] ) . '</span></button>';
				}
			}
			echo '</div>';
		}
		echo '</form>';
	}

	private static function page_row( $i, $r, $tpls ) {
		static $cats = null;
		$cats = null === $cats ? get_categories( array( 'hide_empty' => false, 'number' => 500 ) ) : $cats;
		echo '<li><label><span>' . esc_html__( 'Template', 'wbw-post-grid' ) . '</span><select name="pages[' . esc_attr( $i ) . '][tpl]"><option value="">' . esc_html__( 'Choose…', 'wbw-post-grid' ) . '</option>';
		foreach ( $tpls as $p ) {
			echo '<option value="' . (int) $p->ID . '"' . selected( $r['tpl'], $p->ID, false ) . '>' . esc_html( $p->post_title . ' (#' . $p->ID . ')' ) . '</option>';
		}
		echo '</select></label><label><span>' . esc_html__( 'For', 'wbw-post-grid' ) . '</span><select name="pages[' . esc_attr( $i ) . '][type]" data-type>';
		foreach ( WBWBW_Data::page_types() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $r['type'], $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></label><fieldset class="wbwbw-cats"' . ( 'post' === $r['type'] ? '' : ' hidden' ) . '><legend>' . esc_html__( 'Only in these categories (none: all posts)', 'wbw-post-grid' ) . '</legend><div>';
		foreach ( $cats as $c ) {
			echo '<label><input type="checkbox" name="pages[' . esc_attr( $i ) . '][cats][]" value="' . (int) $c->term_id . '"' . checked( in_array( $c->term_id, $r['cats'], true ), true, false ) . '> ' . esc_html( html_entity_decode( $c->name, ENT_QUOTES, 'UTF-8' ) ) . '</label>';
		}
		echo '</div></fieldset><span class="wbwbw-rowact">' . ( $r['tpl'] && get_post( $r['tpl'] ) ? '<a class="button" href="' . esc_url( admin_url( 'post.php?post=' . (int) $r['tpl'] . '&action=elementor' ) ) . '">' . esc_html__( 'Edit in Elementor', 'wbw-post-grid' ) . '</a>' : '' ) . '<button type="button" class="button-link is-del" data-del>' . esc_html__( 'Remove', 'wbw-post-grid' ) . '</button></span></li>';
	}

	private static function tab_pages() {
		$tpls = get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
		$rows = WBWBW_Options::get( 'pages' );
		echo '<h2>' . esc_html__( 'Post pages designed in Elementor', 'wbw-post-grid' ) . '</h2><p>' . esc_html__( 'Without a line here, your theme shows the posts. A line with categories goes before a line for all posts. A category includes its subcategories.', 'wbw-post-grid' ) . '</p>';
		if ( ! $tpls ) {
			echo '<p><a class="button" href="#templates">' . esc_html__( 'Begin with a ready-made post page', 'wbw-post-grid' ) . '</a></p>';
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			echo '<p>' . esc_html__( 'Elementor Pro is active. For posts that fit a line here, this page is used instead of the one from Elementor Pro.', 'wbw-post-grid' ) . '</p>';
		}
		self::form( 'pages' );
		echo '<ul class="wbwbw-rows">';
		foreach ( $rows as $i => $r ) {
			self::page_row( $i, $r, $tpls );
		}
		echo '</ul><template id="wbwbw-row">';
		self::page_row( '__i__', array( 'tpl' => 0, 'type' => 'post', 'cats' => array() ), $tpls );
		echo '</template><p><button type="button" class="button" id="wbwbw-add">' . esc_html__( 'Add a line', 'wbw-post-grid' ) . '</button></p>';
		self::save();
	}

	private static function tab_settings() {
		$o = WBWBW_Options::get();
		self::form( 'settings' );
		echo '<h2>' . esc_html__( 'Main colour', 'wbw-post-grid' ) . '</h2><p><label><input type="color" name="main" value="' . esc_attr( $o['main'] ) . '"> ' . esc_html__( 'For buttons and marked parts of all widgets. Each widget can have its own colours in Elementor.', 'wbw-post-grid' ) . '</label></p>';
		echo '<h2>' . esc_html__( 'When the plugin is deleted', 'wbw-post-grid' ) . '</h2><p><label><input type="checkbox" name="delete_data" value="1"' . checked( $o['delete_data'], 1, false ) . '> ' . esc_html__( 'Also delete the settings and the license key. Your Elementor templates and pages stay.', 'wbw-post-grid' ) . '</label></p>';
		self::save();
	}

	private static function tab_how_to() {
		$parts = array(
			array( __( 'Posts on a page', 'wbw-post-grid' ), array( __( 'Open a page in Elementor and look for “WBW”.', 'wbw-post-grid' ), __( 'Drag “WBW Post Grid” or “WBW Magazine Layout” onto the page.', 'wbw-post-grid' ), __( 'Choose which posts it shows, and how, on the left.', 'wbw-post-grid' ) ) ),
			array( __( 'A blog with filters', 'wbw-post-grid' ), array( __( 'Under Templates, choose “Blog with category buttons”.', 'wbw-post-grid' ), __( 'Or put “WBW Category Filter” and “WBW Post Grid” on the same page.', 'wbw-post-grid' ), __( 'In the grid, “Changed by the filters” must be on. It is on from the start.', 'wbw-post-grid' ) ) ),
			array( __( 'Your own post card', 'wbw-post-grid' ), array( __( 'Under Templates, choose a card and change it.', 'wbw-post-grid' ), __( 'In a list widget, set Card to “My Elementor template” and choose it.', 'wbw-post-grid' ), __( 'A change of the card changes every list that uses it.', 'wbw-post-grid' ) ) ),
			array( __( 'Your own post page', 'wbw-post-grid' ), array( __( 'Under Templates, choose a post page and change it.', 'wbw-post-grid' ), __( 'While you design, your newest post is the example.', 'wbw-post-grid' ), __( 'Under Post pages, add a line with this template and save.', 'wbw-post-grid' ) ) ),
			array( __( 'Events, projects and other post types', 'wbw-post-grid' ), array( __( 'In a list widget, choose the post type under “Which posts”.', 'wbw-post-grid' ), __( 'Add custom fields as parts of the card, such as a date or a price.', 'wbw-post-grid' ), __( 'For coming events: under More conditions, add your date field, “at least”, “today”, compare as date.', 'wbw-post-grid' ) ) ),
		);
		foreach ( $parts as $p ) {
			echo '<h2>' . esc_html( $p[0] ) . '</h2><ol class="wbwbw-steps">';
			foreach ( $p[1] as $t ) {
				echo '<li>' . esc_html( $t ) . '</li>';
			}
			echo '</ol>';
		}
	}
}
