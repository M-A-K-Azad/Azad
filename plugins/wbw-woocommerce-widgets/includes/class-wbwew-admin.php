<?php
/**
 * WooCommerce > Elementor Widgets: switches, ready-made templates, product pages, settings and help.
 *
 * @package WBWWooCommerceWidgets
 */

defined( 'ABSPATH' ) || exit;

class WBWEW_Admin {

	const PAGE = 'wbwew';
	const CAP  = 'manage_woocommerce';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWEW_FILE ), array( __CLASS__, 'links' ) );
		foreach ( array( 'widgets', 'pages', 'settings', 'make' ) as $a ) {
			add_action( 'admin_post_wbwew_' . $a, array( __CLASS__, 'post_' . $a ) );
		}
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', __( 'Elementor Widgets', 'wbw-woocommerce-widgets' ), __( 'Elementor Widgets', 'wbw-woocommerce-widgets' ), self::CAP, self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function links( $links ) {
		if ( current_user_can( self::CAP ) ) {
			array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'wbw-woocommerce-widgets' ) . '</a>' );
		}
		return $links;
	}

	public static function assets() {
		if ( ! isset( $_GET['page'] ) || self::PAGE !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_style( 'wbwew-admin', WBWEW_URL . 'assets/admin.css', array(), WBWEW_VERSION );
		wp_enqueue_script( 'wbwew-admin', WBWEW_URL . 'assets/admin.js', array( 'jquery', 'wc-enhanced-select' ), WBWEW_VERSION, true );
	}

	private static function check( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-woocommerce-widgets' ), 403 );
		}
		check_admin_referer( 'wbwew_' . $action );
	}

	private static function back( $note, $tab ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&wbwew_note=' . $note . '#' . $tab ) );
		exit;
	}

	public static function post_widgets() {
		self::check( 'widgets' );
		$on = isset( $_POST['on'] ) ? array_map( 'sanitize_key', array_filter( (array) wp_unslash( $_POST['on'] ), 'is_string' ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		WBWEW_Options::save( array( 'off' => array_diff( WBWEW_Options::keys(), $on ) ) );
		self::back( 'saved', 'widgets' );
	}

	public static function post_pages() {
		self::check( 'pages' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked above, cleaned in WBWEW_Options::clean().
		WBWEW_Options::save( array( 'pages' => isset( $_POST['pages'] ) ? wp_unslash( $_POST['pages'] ) : array() ) );
		self::back( 'saved', 'pages' );
	}

	public static function post_settings() {
		self::check( 'settings' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- checked above, cleaned in WBWEW_Options::clean().
		WBWEW_Options::save( array( 'main' => isset( $_POST['main'] ) ? wp_unslash( $_POST['main'] ) : '', 'delete_data' => ! empty( $_POST['delete_data'] ) ) );
		self::back( 'saved', 'settings' );
	}

	public static function post_make() {
		self::check( 'make' );
		$key = isset( $_POST['design'] ) && is_string( $_POST['design'] ) ? sanitize_key( $_POST['design'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$id  = WBWEW_Designs::create( $key );
		if ( ! $id ) {
			self::back( 'failed', 'templates' );
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . $id . '&action=elementor' ) );
		exit;
	}

	/* ------------------------------------------------------------ screens */

	private static function notes() {
		$note = isset( $_GET['wbwew_note'] ) ? sanitize_key( $_GET['wbwew_note'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'saved' === $note ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Saved.', 'wbw-woocommerce-widgets' ) . '</p></div>';
		} elseif ( 'failed' === $note ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The template could not be made. Try again.', 'wbw-woocommerce-widgets' ) . '</p></div>';
		}
		if ( ! \Elementor\Plugin::$instance->experiments->is_feature_active( 'container' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The ready-made designs are made of containers. Turn on “Container” under Elementor > Settings > Features to change them. The widgets work without it.', 'wbw-woocommerce-widgets' ) . '</p></div>';
		}
	}

	public static function page() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$tabs = array( 'widgets' => __( 'Widgets', 'wbw-woocommerce-widgets' ), 'templates' => __( 'Templates', 'wbw-woocommerce-widgets' ), 'pages' => __( 'Product pages', 'wbw-woocommerce-widgets' ), 'settings' => __( 'Settings', 'wbw-woocommerce-widgets' ), 'how-to' => __( 'How to use', 'wbw-woocommerce-widgets' ) );
		?>
		<div class="wrap wbwew-admin">
		<hr class="wp-header-end">
		<div class="wbwew-hero">
			<div class="wbwew-logo">WBW</div>
			<div class="wbwew-hero-t">
				<h1><?php esc_html_e( 'WBW WooCommerce Widgets', 'wbw-woocommerce-widgets' ); ?> <span class="wbwew-ver">v<?php echo esc_html( WBWEW_VERSION ); ?></span></h1>
				<p><?php esc_html_e( 'Products, filters and product pages for Elementor’s free version.', 'wbw-woocommerce-widgets' ); ?></p>
			</div>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<a class="wbwew-pill" href="<?php echo esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ); ?>"><?php esc_html_e( 'License key active', 'wbw-woocommerce-widgets' ); ?></a>
			<?php endif; ?>
		</div>
		<?php
		self::notes();
		echo '<nav class="wbwew-navtabs" aria-label="' . esc_attr__( 'Sections', 'wbw-woocommerce-widgets' ) . '">';
		foreach ( $tabs as $key => $label ) {
			echo '<a href="#' . esc_attr( $key ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</nav><div class="wbwew-adbody">';
		foreach ( array_keys( $tabs ) as $i => $key ) {
			echo '<section data-panel="' . esc_attr( $key ) . '"' . ( $i ? ' hidden' : '' ) . '>';
			call_user_func( array( __CLASS__, 'tab_' . str_replace( '-', '_', $key ) ) );
			echo '</section>';
		}
		echo '</div></div>';
	}

	private static function form( $action, $class = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $class ) . '"><input type="hidden" name="action" value="wbwew_' . esc_attr( $action ) . '">';
		wp_nonce_field( 'wbwew_' . $action, '_wpnonce', false );
	}

	private static function save() {
		echo '<p class="wbwew-savebar"><button class="button button-primary button-large">' . esc_html__( 'Save', 'wbw-woocommerce-widgets' ) . '</button></p></form>';
	}

	private static function tab_widgets() {
		$off = WBWEW_Options::get( 'off' );
		self::form( 'widgets' );
		echo '<div class="wbwew-bar2"><p>' . esc_html__( 'In Elementor you find the widgets in the section “WBW WooCommerce”. Turn off what you do not need. A widget that is off is also no longer shown on pages that use it, until you turn it on again.', 'wbw-woocommerce-widgets' ) . '</p><p class="wbwew-allnone"><button type="button" class="button" data-all="1">' . esc_html__( 'All on', 'wbw-woocommerce-widgets' ) . '</button> <button type="button" class="button" data-all="">' . esc_html__( 'All off', 'wbw-woocommerce-widgets' ) . '</button></p></div>';
		foreach ( WBWEW_Options::widgets() as $g ) {
			echo '<h2>' . esc_html( $g['title'] ) . '</h2><ul class="wbwew-switches">';
			foreach ( $g['items'] as $k => $w ) {
				echo '<li><label><input type="checkbox" name="on[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $off, true ), false, false ) . '><i aria-hidden="true"></i><span><b>' . esc_html( $w[0] ) . '</b>' . esc_html( $w[1] ) . '</span></label></li>';
			}
			echo '</ul>';
		}
		self::save();
	}

	private static function tab_templates() {
		$kinds = array(
			'card'   => array( __( 'Product cards', 'wbw-woocommerce-widgets' ), __( 'Your own card for every list. In a list widget, choose Card > My Elementor template.', 'wbw-woocommerce-widgets' ) ),
			'single' => array( __( 'Product pages', 'wbw-woocommerce-widgets' ), __( 'Change it in Elementor, then turn it on in the tab “Product pages”.', 'wbw-woocommerce-widgets' ) ),
			'page'   => array( __( 'Pages', 'wbw-woocommerce-widgets' ), __( 'Added as a draft. Visitors see it when you publish it.', 'wbw-woocommerce-widgets' ) ),
		);
		self::form( 'make', 'wbwew-new' );
		echo '<p>' . esc_html__( 'Choose a design. It is copied and opened in Elementor, where you can change everything.', 'wbw-woocommerce-widgets' ) . '</p>';
		foreach ( $kinds as $kind => $k ) {
			echo '<h2>' . esc_html( $k[0] ) . '</h2><p>' . esc_html( $k[1] ) . '</p><div class="wbwew-grid">';
			foreach ( WBWEW_Designs::all() as $key => $d ) {
				if ( $kind === $d[0] ) {
					echo '<button name="design" value="' . esc_attr( $key ) . '"><img src="' . esc_url( WBWEW_URL . 'assets/designs/' . $key . '.webp' ) . '" alt="" loading="lazy" width="560" height="380"><span>' . esc_html( $d[1] ) . '</span></button>';
				}
			}
			echo '</div>';
		}
		echo '</form>';
	}

	private static function page_row( $i, $r, $tpls ) {
		echo '<li><label><span>' . esc_html__( 'Template', 'wbw-woocommerce-widgets' ) . '</span><select name="pages[' . esc_attr( $i ) . '][tpl]"><option value="">' . esc_html__( 'Choose…', 'wbw-woocommerce-widgets' ) . '</option>';
		foreach ( $tpls as $p ) {
			echo '<option value="' . (int) $p->ID . '"' . selected( $r['tpl'], $p->ID, false ) . '>' . esc_html( $p->post_title . ' (#' . $p->ID . ')' ) . '</option>';
		}
		echo '</select></label><label class="is-wide"><span>' . esc_html__( 'For products in', 'wbw-woocommerce-widgets' ) . '</span><select class="wc-category-search" multiple data-return_id="id" data-placeholder="' . esc_attr__( 'All products', 'wbw-woocommerce-widgets' ) . '" name="pages[' . esc_attr( $i ) . '][cats][]">';
		foreach ( $r['cats'] as $c ) {
			$t = get_term( $c, 'product_cat' );
			if ( $t instanceof WP_Term ) {
				echo '<option value="' . (int) $c . '" selected>' . esc_html( html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ) ) . '</option>';
			}
		}
		echo '</select></label><span class="wbwew-rowact">' . ( $r['tpl'] && get_post( $r['tpl'] ) ? '<a class="button" href="' . esc_url( admin_url( 'post.php?post=' . (int) $r['tpl'] . '&action=elementor' ) ) . '">' . esc_html__( 'Edit in Elementor', 'wbw-woocommerce-widgets' ) . '</a>' : '' ) . '<button type="button" class="button-link is-del" data-del>' . esc_html__( 'Remove', 'wbw-woocommerce-widgets' ) . '</button></span></li>';
	}

	private static function tab_pages() {
		$tpls = get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
		$rows = WBWEW_Options::get( 'pages' );
		echo '<h2>' . esc_html__( 'Product pages designed in Elementor', 'wbw-woocommerce-widgets' ) . '</h2><p>' . esc_html__( 'Without a line here, your theme shows the product pages. A line with categories goes before a line for all products. A category includes its subcategories.', 'wbw-woocommerce-widgets' ) . '</p>';
		if ( ! $tpls ) {
			echo '<p><a class="button" href="#templates">' . esc_html__( 'Begin with a ready-made product page', 'wbw-woocommerce-widgets' ) . '</a></p>';
		}
		if ( defined( 'ELEMENTOR_PRO_VERSION' ) ) {
			echo '<p>' . esc_html__( 'Elementor Pro is active. For products that fit a line here, this page is used instead of the one from Elementor Pro.', 'wbw-woocommerce-widgets' ) . '</p>';
		}
		self::form( 'pages' );
		echo '<ul class="wbwew-rows">';
		foreach ( $rows as $i => $r ) {
			self::page_row( $i, $r, $tpls );
		}
		echo '</ul><template id="wbwew-row">';
		self::page_row( '__i__', array( 'tpl' => 0, 'cats' => array() ), $tpls );
		echo '</template><p><button type="button" class="button" id="wbwew-add">' . esc_html__( 'Add a line', 'wbw-woocommerce-widgets' ) . '</button></p>';
		self::save();
	}

	private static function tab_settings() {
		$o = WBWEW_Options::get();
		self::form( 'settings' );
		echo '<h2>' . esc_html__( 'Main colour', 'wbw-woocommerce-widgets' ) . '</h2><p><label><input type="color" name="main" value="' . esc_attr( $o['main'] ) . '"> ' . esc_html__( 'For buttons and marked parts of all widgets. Each widget can have its own colours in Elementor.', 'wbw-woocommerce-widgets' ) . '</label></p>';
		echo '<h2>' . esc_html__( 'Free plugins that work together with this one', 'wbw-woocommerce-widgets' ) . '</h2><p>' . esc_html__( 'With them, their buttons also appear on your product cards.', 'wbw-woocommerce-widgets' ) . '</p><ul class="wbwew-sisters">';
		$what = array( 'quick' => __( 'Quick view', 'wbw-woocommerce-widgets' ), 'wish' => __( 'Wishlist', 'wbw-woocommerce-widgets' ), 'compare' => __( 'Compare', 'wbw-woocommerce-widgets' ), 'swatches' => __( 'Variation swatches', 'wbw-woocommerce-widgets' ), 'badges' => __( 'Badges by rules', 'wbw-woocommerce-widgets' ) );
		foreach ( $what as $k => $l ) {
			$x = WBWEW_Parts::sister( $k );
			echo '<li><b>' . esc_html( $l ) . '</b><span>' . esc_html( $x['name'] ) . '</span>' . ( $x['on'] ? '<em>' . esc_html__( 'Active', 'wbw-woocommerce-widgets' ) . '</em>' : '<a href="' . esc_url( $x['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get it', 'wbw-woocommerce-widgets' ) . '</a>' ) . '</li>';
		}
		echo '</ul><h2>' . esc_html__( 'When the plugin is deleted', 'wbw-woocommerce-widgets' ) . '</h2><p><label><input type="checkbox" name="delete_data" value="1"' . checked( $o['delete_data'], 1, false ) . '> ' . esc_html__( 'Also delete the settings and the license key. Your Elementor templates and pages stay.', 'wbw-woocommerce-widgets' ) . '</label></p>';
		self::save();
	}

	private static function tab_how_to() {
		$parts = array(
			array( __( 'Products on a page', 'wbw-woocommerce-widgets' ), array( __( 'Open a page in Elementor and look for “WBW”.', 'wbw-woocommerce-widgets' ), __( 'Drag “WBW Products Grid” onto the page.', 'wbw-woocommerce-widgets' ), __( 'Choose which products it shows, and how, on the left.', 'wbw-woocommerce-widgets' ) ) ),
			array( __( 'A store with filters', 'wbw-woocommerce-widgets' ), array( __( 'Under Templates, choose “Store with filter at the side”.', 'wbw-woocommerce-widgets' ), __( 'Or put “WBW Product Filter” and “WBW Products Grid” on the same page.', 'wbw-woocommerce-widgets' ), __( 'In the grid, “Changed by the Product Filter” must be on. It is on from the start.', 'wbw-woocommerce-widgets' ) ) ),
			array( __( 'Your own product card', 'wbw-woocommerce-widgets' ), array( __( 'Under Templates, choose a card and change it.', 'wbw-woocommerce-widgets' ), __( 'In a list widget, set Card to “My Elementor template” and choose it.', 'wbw-woocommerce-widgets' ), __( 'A change of the card changes every list that uses it.', 'wbw-woocommerce-widgets' ) ) ),
			array( __( 'Your own product page', 'wbw-woocommerce-widgets' ), array( __( 'Under Templates, choose a product page and change it.', 'wbw-woocommerce-widgets' ), __( 'While you design, your newest product is the example.', 'wbw-woocommerce-widgets' ), __( 'Under Product pages, add a line with this template and save.', 'wbw-woocommerce-widgets' ) ) ),
			array( __( 'A countdown', 'wbw-woocommerce-widgets' ), array( __( 'Open a product and click “Schedule” beside the sale price.', 'wbw-woocommerce-widgets' ), __( 'Set the last day of the sale.', 'wbw-woocommerce-widgets' ), __( 'The countdown appears by itself and disappears after the sale.', 'wbw-woocommerce-widgets' ) ) ),
		);
		foreach ( $parts as $p ) {
			echo '<h2>' . esc_html( $p[0] ) . '</h2><ol class="wbwew-steps">';
			foreach ( $p[1] as $t ) {
				echo '<li>' . esc_html( $t ) . '</li>';
			}
			echo '</ol>';
		}
	}
}
