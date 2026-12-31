<?php
/**
 * The parts of the dashboard that only this plugin has: the menu manager and the places of the menu.
 *
 * @package WBWMegaMenu
 */

defined( 'ABSPATH' ) || exit;

class WBWMM_Screens {

	public static function init() {
		add_action( 'wp_ajax_wbwmm_item', array( __CLASS__, 'save_item' ) );
		add_action( 'admin_post_wbwmm_places', array( __CLASS__, 'save_places' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
	}

	public static function tabs() {
		return array( 'menus' => __( 'Menus', 'wbw-mega-menu' ), 'places' => __( 'Show the menu', 'wbw-mega-menu' ) );
	}

	public static function kinds() {
		return array(
			'mega' => array( __( 'Mega menus', 'wbw-mega-menu' ), __( 'Change it in Elementor, then choose it for a menu item in the tab “Menus”: Drop-down > My Elementor template.', 'wbw-mega-menu' ) ),
			'bar'  => array( __( 'Rows with a menu', 'wbw-mega-menu' ), __( 'Logo and menu in one row. Choose it in the tab “Show the menu” to have it on every page.', 'wbw-mega-menu' ) ),
		);
	}

	public static function steps() {
		return array(
			array( __( 'A menu with a mega menu', 'wbw-mega-menu' ), array( __( 'Make a menu under Appearance > Menus, as always.', 'wbw-mega-menu' ), __( 'In the tab “Menus” click an item of the first level and choose its drop-down: columns, products, categories or an Elementor template.', 'wbw-mega-menu' ), __( 'Put the widget “WBW Mega Menu” on a page in Elementor, or use the tab “Show the menu”.', 'wbw-mega-menu' ) ) ),
			array( __( 'Columns from your submenu items', 'wbw-mega-menu' ), array( __( 'In Appearance > Menus, put items below an item of the first level. They become the headings of the columns.', 'wbw-mega-menu' ), __( 'Put items below these. They become the links in the columns.', 'wbw-mega-menu' ), __( 'In the tab “Menus” choose the drop-down “Columns from the submenu”.', 'wbw-mega-menu' ) ) ),
			array( __( 'Your own design', 'wbw-mega-menu' ), array( __( 'Under Templates, choose a mega menu and change it in Elementor.', 'wbw-mega-menu' ), __( 'In the tab “Menus” click an item, choose “My Elementor template” and the template.', 'wbw-mega-menu' ), __( 'For phones you can choose another template, the simple submenu or no drop-down.', 'wbw-mega-menu' ) ) ),
			array( __( 'On every page', 'wbw-mega-menu' ), array( __( 'Under Templates, choose a row with logo and menu.', 'wbw-mega-menu' ), __( 'In the tab “Show the menu” choose it for the top of all pages or in place of a menu of your theme.', 'wbw-mega-menu' ), __( 'With our free WBW Header Footer Builder you can also put the widget into your own header.', 'wbw-mega-menu' ) ) ),
		);
	}

	public static function settings_in() {
		return array();
	}

	public static function settings_out() {}

	private static function templates() {
		return get_posts( array( 'post_type' => 'elementor_library', 'post_status' => 'publish', 'numberposts' => 300, 'orderby' => 'title', 'order' => 'ASC' ) );
	}

	public static function assets() {
		if ( ! isset( $_GET['page'] ) || 'wbwmm' !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'wbwmm-menus', WBWMM_URL . 'assets/menus.js', array( 'wbwmm-admin' ), WBWMM_VERSION, true );
		wp_localize_script( 'wbwmm-menus', 'wbwmmMenus', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'wbwmm_item' ), 'items' => self::items(), 'std' => WBWMM_Menu::defaults(), 'icons' => WBWMM_Icons::all(), 'saved' => __( 'Saved.', 'wbw-mega-menu' ), 'failed' => __( 'Not saved. Load the page again and try once more.', 'wbw-mega-menu' ), 'limited' => __( 'Not for everybody', 'wbw-mega-menu' ), 'pick' => __( 'Choose a picture', 'wbw-mega-menu' ), 'types' => self::types(), 'one' => isset( $_GET['item'] ) ? absint( $_GET['item'] ) : 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	private static function types() {
		return array( 'sub' => __( 'Simple submenu', 'wbw-mega-menu' ), 'cols' => __( 'Columns from the submenu', 'wbw-mega-menu' ), 'tpl' => __( 'My Elementor template', 'wbw-mega-menu' ), 'products' => __( 'Products', 'wbw-mega-menu' ), 'cats' => __( 'Categories with pictures', 'wbw-mega-menu' ) );
	}

	/** The menu that is shown in the manager. */
	private static function menu() {
		$one = isset( $_GET['item'] ) ? absint( $_GET['item'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $one ) {
			$t = get_the_terms( $one, 'nav_menu' );
			if ( is_array( $t ) && $t ) {
				return $t[0];
			}
		}
		$m = isset( $_GET['menu'] ) ? wp_get_nav_menu_object( absint( $_GET['menu'] ) ) : false; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return $m ? $m : WBWMM_Menu::guess();
	}

	private static function list_of( $menu ) {
		$list = $menu ? wp_get_nav_menu_items( $menu->term_id, array( 'update_post_term_cache' => false ) ) : array();
		return is_array( $list ) ? $list : array();
	}

	private static function items() {
		$out = array();
		foreach ( self::list_of( self::menu() ) as $i ) {
			$m = WBWMM_Menu::item( $i->ID );
			foreach ( array( 'img', 'bg' ) as $k ) {
				$m[ $k . '_url' ] = $m[ $k ] ? (string) wp_get_attachment_image_url( $m[ $k ], 'thumbnail' ) : '';
			}
			$out[ $i->ID ] = $m;
		}
		return $out;
	}

	public static function save_item() {
		check_ajax_referer( 'wbwmm_item' );
		$id = isset( $_POST['item'] ) ? absint( $_POST['item'] ) : 0;
		if ( ! current_user_can( 'manage_options' ) || 'nav_menu_item' !== get_post_type( $id ) ) {
			wp_send_json_error( null, 403 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in WBWMM_Menu::clean().
		WBWMM_Menu::save( $id, isset( $_POST['m'] ) && is_array( $_POST['m'] ) ? wp_unslash( $_POST['m'] ) : array() );
		wp_send_json_success( WBWMM_Menu::item( $id ) );
	}

	public static function save_places() {
		WBWMM_Admin::check( 'places' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- checked above, cleaned in WBWMM_Options::clean().
		$p = wp_unslash( $_POST );
		WBWMM_Options::save( array( 'places' => $p['places'] ?? array(), 'bar' => $p['bar'] ?? 0, 'bar_for' => $p['bar_for'] ?? 'all' ) );
		WBWMM_Admin::back( 'saved', 'places' );
	}

	/* ------------------------------------------------------------ tabs */

	public static function tab_menus() {
		$all  = wp_get_nav_menus();
		$menu = self::menu();
		if ( ! $menu ) {
			echo '<h2>' . esc_html__( 'You have no menu yet', 'wbw-mega-menu' ) . '</h2><p>' . esc_html__( 'Make one in WordPress first. Then you can give its items icons, badges and mega menus here.', 'wbw-mega-menu' ) . '</p><p><a class="button button-primary" href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">' . esc_html__( 'Make a menu', 'wbw-mega-menu' ) . '</a></p>';
			return;
		}
		echo '<div class="wbwmm-bar2"><form method="get" action="' . esc_url( admin_url( 'themes.php' ) ) . '#menus"><input type="hidden" name="page" value="wbwmm"><label>' . esc_html__( 'Menu', 'wbw-mega-menu' ) . ' <select name="menu" onchange="this.form.submit()">';
		foreach ( $all as $m ) {
			echo '<option value="' . (int) $m->term_id . '"' . selected( $m->term_id, $menu->term_id, false ) . '>' . esc_html( $m->name ) . '</option>';
		}
		echo '</select></label></form><a href="' . esc_url( admin_url( 'nav-menus.php?action=edit&menu=' . $menu->term_id ) ) . '">' . esc_html__( 'Add, remove or move items', 'wbw-mega-menu' ) . '</a></div><div class="wbwmm-man"><ul class="wbwmm-items">';
		$list  = self::list_of( $menu );
		$level = array();
		foreach ( $list as $i ) {
			$d               = isset( $level[ (int) $i->menu_item_parent ] ) ? $level[ (int) $i->menu_item_parent ] + 1 : 0;
			$level[ $i->ID ] = $d;
			echo '<li style="--d:' . (int) $d . '"><button type="button" data-item="' . (int) $i->ID . '" data-level="' . (int) $d . '"><b>' . esc_html( wp_strip_all_tags( $i->title ) ) . '</b><span></span></button></li>';
		}
		echo $list ? '</ul>' : '<li>' . esc_html__( 'This menu is empty.', 'wbw-mega-menu' ) . '</li></ul>';
		self::editor();
		echo '</div>';
	}

	private static function field( $label, $html, $if = '', $class = '' ) {
		echo '<div class="wbwmm-f ' . esc_attr( $class ) . '"' . ( $if ? ' data-if="' . esc_attr( $if ) . '"' : '' ) . '><label><span>' . esc_html( $label ) . '</span>' . $html . '</label></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the callers below.
	}

	private static function choose( $name, $options ) {
		$h = '<select name="' . esc_attr( $name ) . '">';
		foreach ( $options as $k => $l ) {
			$h .= '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>';
		}
		return $h . '</select>';
	}

	private static function editor() {
		$tpl = array( 0 => __( 'Choose…', 'wbw-mega-menu' ) );
		foreach ( self::templates() as $p ) {
			$tpl[ $p->ID ] = $p->post_title . ' (#' . $p->ID . ')';
		}
		$cats = array( 0 => __( 'All', 'wbw-mega-menu' ) );
		$shop = taxonomy_exists( 'product_cat' );
		$list = get_terms( array( 'taxonomy' => $shop ? 'product_cat' : 'category', 'hide_empty' => false, 'number' => 400, 'fields' => 'id=>name' ) );
		$cats = $cats + ( is_array( $list ) ? $list : array() );
		$pic  = static function ( $n ) {
			return '<span class="wbwmm-media" data-media="' . $n . '"><img alt="" hidden><button type="button" class="button">' . esc_html__( 'Choose', 'wbw-mega-menu' ) . '</button> <button type="button" class="button-link is-del" hidden>' . esc_html__( 'Remove', 'wbw-mega-menu' ) . '</button><input type="hidden" name="' . $n . '"></span>';
		};
		$num   = static function ( $n, $min, $max ) {
			return '<input type="number" name="' . $n . '" min="' . $min . '" max="' . $max . '">';
		};
		$types = self::types();
		if ( ! $shop ) {
			unset( $types['products'] );
		}
		echo '<form class="wbwmm-edit" hidden><h2 tabindex="-1"></h2><p class="wbwmm-msg" role="status"></p>';
		echo '<h3>' . esc_html__( 'Item', 'wbw-mega-menu' ) . '</h3><div class="wbwmm-fs">';
		echo '<div class="wbwmm-f is-wide"><span class="wbwmm-lab">' . esc_html__( 'Icon', 'wbw-mega-menu' ) . '</span><input type="hidden" name="icon"><button type="button" class="button wbwmm-ibtn" aria-expanded="false"></button><div class="wbwmm-icons" hidden></div></div>';
		self::field( __( 'Picture instead of the icon', 'wbw-mega-menu' ), $pic( 'img' ) );
		self::field( __( 'Badge, for example New', 'wbw-mega-menu' ), '<span class="wbwmm-two"><input type="text" name="badge" maxlength="30"><input type="color" name="color" aria-label="' . esc_attr__( 'Colour of the badge', 'wbw-mega-menu' ) . '"></span>' );
		self::field( __( 'Short description', 'wbw-mega-menu' ), '<input type="text" name="desc" maxlength="200">', '', 'is-wide' );
		echo '<div class="wbwmm-f is-wide"><label class="is-check"><input type="checkbox" name="notext" value="1"> ' . esc_html__( 'Show only the icon or picture. Screen readers still read the name.', 'wbw-mega-menu' ) . '</label></div></div>';

		echo '<div data-top><h3>' . esc_html__( 'Drop-down', 'wbw-mega-menu' ) . '</h3><div class="wbwmm-fs">';
		self::field( __( 'Content', 'wbw-mega-menu' ), self::choose( 'type', $types ) );
		self::field( __( 'Template', 'wbw-mega-menu' ), self::choose( 'tpl', $tpl ), 'type=tpl' );
		self::field( __( 'Products', 'wbw-mega-menu' ), self::choose( 'src', array( 'new' => __( 'Newest', 'wbw-mega-menu' ), 'featured' => __( 'Featured', 'wbw-mega-menu' ), 'sale' => __( 'On sale', 'wbw-mega-menu' ), 'best' => __( 'Best-selling', 'wbw-mega-menu' ) ) ), 'type=products' );
		self::field( __( 'Category', 'wbw-mega-menu' ), self::choose( 'cat', $cats ), 'type=products,cats' );
		self::field( __( 'How many', 'wbw-mega-menu' ), $num( 'n', 1, 12 ), 'type=products,cats' );
		self::field( __( 'Columns', 'wbw-mega-menu' ), $num( 'cols', 1, 6 ), 'type=cols,products,cats' );
		self::field( __( 'Width', 'wbw-mega-menu' ), self::choose( 'width', array( 'box' => __( 'Like the row of the menu', 'wbw-mega-menu' ), 'full' => __( 'Whole screen', 'wbw-mega-menu' ), 'half' => __( 'Half of the row', 'wbw-mega-menu' ), 'own' => __( 'My own width', 'wbw-mega-menu' ) ) ), 'type=cols,tpl,products,cats' );
		self::field( __( 'Width in px', 'wbw-mega-menu' ), $num( 'px', 200, 1600 ), 'width=own' );
		self::field( __( 'Background picture', 'wbw-mega-menu' ), $pic( 'bg' ), 'type=cols,tpl,products,cats' );
		self::field( __( 'On phones', 'wbw-mega-menu' ), self::choose( 'phone', array( 'same' => __( 'The same', 'wbw-mega-menu' ), 'sub' => __( 'Simple submenu', 'wbw-mega-menu' ), 'tpl' => __( 'Another template', 'wbw-mega-menu' ), 'none' => __( 'No drop-down', 'wbw-mega-menu' ) ) ), 'type=cols,tpl,products,cats' );
		self::field( __( 'Template for phones', 'wbw-mega-menu' ), self::choose( 'ptpl', $tpl ), 'phone=tpl' );
		echo '</div></div>';

		echo '<h3>' . esc_html__( 'Who sees this item', 'wbw-mega-menu' ) . '</h3><div class="wbwmm-fs">';
		self::field( __( 'Visitors', 'wbw-mega-menu' ), self::choose( 'who', array( 'all' => __( 'Everybody', 'wbw-mega-menu' ), 'in' => __( 'Logged-in users', 'wbw-mega-menu' ), 'out' => __( 'Visitors who are not logged in', 'wbw-mega-menu' ), 'roles' => __( 'Certain user roles', 'wbw-mega-menu' ) ) ) );
		self::field( __( 'Where', 'wbw-mega-menu' ), self::choose( 'dev', array( 'all' => __( 'Everywhere', 'wbw-mega-menu' ), 'menu' => __( 'Not in the phone menu', 'wbw-mega-menu' ), 'panel' => __( 'Only in the phone menu', 'wbw-mega-menu' ) ) ) );
		echo '<fieldset class="wbwmm-f is-wide" data-if="who=roles"><legend>' . esc_html__( 'User roles', 'wbw-mega-menu' ) . '</legend>';
		foreach ( wp_roles()->get_names() as $k => $n ) {
			echo '<label class="is-check"><input type="checkbox" name="roles[]" value="' . esc_attr( $k ) . '"> ' . esc_html( translate_user_role( $n ) ) . '</label> ';
		}
		echo '</fieldset>';
		self::field( __( 'From (date)', 'wbw-mega-menu' ), '<input type="date" name="from">' );
		self::field( __( 'Until (date)', 'wbw-mega-menu' ), '<input type="date" name="to">' );
		echo '</div><p class="description">' . esc_html__( 'If you use a cache plugin, let it keep separate pages for logged-in users.', 'wbw-mega-menu' ) . '</p><p class="wbwmm-savebar"><button class="button button-primary button-large">' . esc_html__( 'Save this item', 'wbw-mega-menu' ) . '</button></p></form><p class="wbwmm-empty">' . esc_html__( 'Click an item to give it an icon, a badge or a mega menu.', 'wbw-mega-menu' ) . '</p>';
	}

	public static function tab_places() {
		$o   = WBWMM_Options::get();
		$tpl = array( 0 => __( 'No', 'wbw-mega-menu' ) );
		foreach ( self::templates() as $p ) {
			$tpl[ $p->ID ] = $p->post_title . ' (#' . $p->ID . ')';
		}
		$row = static function ( $name, $value ) use ( $tpl ) {
			$h = '<select name="' . esc_attr( $name ) . '">';
			foreach ( $tpl as $k => $l ) {
				$h .= '<option value="' . (int) $k . '"' . selected( (int) $value, (int) $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
			return $h . '</select>';
		};
		WBWMM_Admin::form( 'places' );
		echo '<p>' . esc_html__( 'You can put the menu on single pages with Elementor. Here you show an Elementor template with your menu on the whole website. Begin with a row under Templates.', 'wbw-mega-menu' ) . '</p>';
		echo '<h2>' . esc_html__( 'At the top of the pages', 'wbw-mega-menu' ) . '</h2><p><label>' . esc_html__( 'Template', 'wbw-mega-menu' ) . ' ' . $row( 'bar', $o['bar'] ) . '</label> <label>' . esc_html__( 'on', 'wbw-mega-menu' ) . ' <select name="bar_for"><option value="all">' . esc_html__( 'all pages', 'wbw-mega-menu' ) . '</option><option value="home"' . selected( $o['bar_for'], 'home', false ) . '>' . esc_html__( 'the home page only', 'wbw-mega-menu' ) . '</option></select></label></p><p class="description">' . esc_html__( 'It is shown above the header of your theme. If you no longer need that header, turn it off in your theme.', 'wbw-mega-menu' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$locs = get_registered_nav_menus();
		echo '<h2>' . esc_html__( 'In place of a menu of your theme', 'wbw-mega-menu' ) . '</h2>';
		if ( ! $locs ) {
			echo '<p>' . esc_html__( 'Your theme is a block theme without fixed menu places. Use the row at the top of the pages, or put the shortcode below into the header in the site editor.', 'wbw-mega-menu' ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'Choose a template that holds only the menu, because the theme keeps its logo and its own header around it.', 'wbw-mega-menu' ) . '</p><table class="wbwmm-locs">';
			foreach ( $locs as $k => $l ) {
				echo '<tr><th scope="row">' . esc_html( $l ) . '</th><td>' . $row( 'places[' . $k . ']', $o['places'][ $k ] ?? 0 ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</table>';
		}
		echo '<h2>' . esc_html__( 'Anywhere else', 'wbw-mega-menu' ) . '</h2><p>' . esc_html__( 'Use this shortcode with the number of your template:', 'wbw-mega-menu' ) . ' <code>[wbw_mega_menu template="123"]</code></p>';
		WBWMM_Admin::save();
	}
}
