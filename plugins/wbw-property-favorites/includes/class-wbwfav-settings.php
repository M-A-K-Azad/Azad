<?php
/**
 * Properties → Favorites: where hearts show, guest favorites, saved page, labels, colour and How to Use.
 *
 * @package WBWPropertyFavorites
 */

defined( 'ABSPATH' ) || exit;

class WBWFAV_Settings {

	const PAGE = 'wbwfav-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 21 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwfav_make_page', array( __CLASS__, 'make_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWFAV_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Property Favorites', 'wbw-property-favorites' ), __( 'Favorites', 'wbw-property-favorites' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( __( 'WBW Property Favorites', 'wbw-property-favorites' ), __( 'Property Favorites', 'wbw-property-favorites' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-property-favorites' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'wbwfav_group', WBWFAV_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in = is_array( $in ) ? $in : array();
		$d  = WBWFAV_Core::defaults();
		$c  = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		return array(
			'guest'       => empty( $in['guest'] ) ? 0 : 1,
			'page'        => absint( $in['page'] ?? 0 ),
			'on_cards'    => empty( $in['on_cards'] ) ? 0 : 1,
			'on_details'  => empty( $in['on_details'] ) ? 0 : 1,
			'show_count'  => empty( $in['show_count'] ) ? 0 : 1,
			'label_add'   => sanitize_text_field( $in['label_add'] ?? $d['label_add'] ),
			'label_saved' => sanitize_text_field( $in['label_saved'] ?? $d['label_saved'] ),
			'title'       => sanitize_text_field( $in['title'] ?? $d['title'] ),
			'empty_text'  => sanitize_text_field( $in['empty_text'] ?? $d['empty_text'] ),
			'columns'     => max( 1, min( 4, (int) ( $in['columns'] ?? 3 ) ) ),
			'accent'      => $c ? $c : $d['accent'],
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWFAV_URL . 'assets/wbwre-admin.css', array(), WBWFAV_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWFAV_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWFAV_VERSION, true );
	}

	/** One click: create a "Saved Properties" page with the shortcode and select it. */
	public static function make_page() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwfav_make_page' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-favorites' ) );
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Saved Properties', 'wbw-property-favorites' ),
				'post_content' => '<!-- wp:wbw/property-favorites /-->',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$o         = WBWFAV_Core::options();
			$o['page'] = (int) $id;
			update_option( WBWFAV_Core::OPTION, $o );
		}
		wp_safe_redirect( self::url( 'general' ) );
		exit;
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o   = WBWFAV_Core::options();
		$n   = WBWFAV_Core::OPTION;
		$lic = wbwfav_licensed();
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Property Favorites', 'wbw-property-favorites' ), __( 'Let visitors save the properties they like with one tap and come back to them later – on any device once they log in.', 'wbw-property-favorites' ), WBWFAV_VERSION, WBWFAV_SLUG, $lic );
		} else {
			echo '<h1>' . esc_html__( 'WBW Property Favorites', 'wbw-property-favorites' ) . '</h1><div class="notice notice-error inline"><p>' . esc_html__( 'Please install and activate the free WBW Property Manager plugin. Visitors save the properties you add there.', 'wbw-property-favorites' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-favorites' ) . '</a></p></div>';
		}
		$pages = get_pages( array( 'sort_column' => 'post_title' ) );
		$top   = get_posts(
			array(
				'post_type'      => 'wbw_property',
				'posts_per_page' => 5,
				'meta_key'       => WBWFAV_Core::COUNT, // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'        => 'meta_value_num',
				'order'          => 'DESC',
			)
		);
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#general" class="is-active"><?php esc_html_e( 'General', 'wbw-property-favorites' ); ?></a>
			<a href="#texts"><?php esc_html_e( 'Texts & Colour', 'wbw-property-favorites' ); ?></a>
			<a href="#stats"><?php esc_html_e( 'Most saved', 'wbw-property-favorites' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-favorites' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwfav_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="general">
				<table class="form-table" role="presentation">
					<tr><th><label for="wbwfav_page"><?php esc_html_e( 'Saved properties page', 'wbw-property-favorites' ); ?></label></th><td>
						<select id="wbwfav_page" name="<?php echo esc_attr( $n ); ?>[page]"><option value="0"><?php esc_html_e( '— Choose a page —', 'wbw-property-favorites' ); ?></option><?php foreach ( $pages as $p ) { echo '<option value="' . (int) $p->ID . '" ' . selected( (int) $o['page'], $p->ID, false ) . '>' . esc_html( $p->post_title ) . '</option>'; } ?></select>
						<?php if ( ! $o['page'] ) : ?>
							<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwfav_make_page' ), 'wbwfav_make_page' ) ); ?>"><?php esc_html_e( 'Create it for me', 'wbw-property-favorites' ); ?></a>
						<?php else : ?>
							<a class="button" href="<?php echo esc_url( get_permalink( (int) $o['page'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View page', 'wbw-property-favorites' ); ?></a>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'A page with the "WBW Saved Properties" block or [wbw_favorites]. The "View saved" link in messages and the header counter open it.', 'wbw-property-favorites' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Where hearts show', 'wbw-property-favorites' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[on_cards]" value="1" <?php checked( $o['on_cards'], 1 ); ?>> <?php esc_html_e( 'On property cards (WBW Property Listings, Search results)', 'wbw-property-favorites' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[on_details]" value="1" <?php checked( $o['on_details'], 1 ); ?>> <?php esc_html_e( 'On the property details page', 'wbw-property-favorites' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[show_count]" value="1" <?php checked( $o['show_count'], 1 ); ?>> <?php esc_html_e( 'Show "12 people saved this" on the details page', 'wbw-property-favorites' ); ?></label>
					</td></tr>
					<tr><th><?php esc_html_e( 'Visitors who are not logged in', 'wbw-property-favorites' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[guest]" value="1" <?php checked( $o['guest'], 1 ); ?>> <?php esc_html_e( 'Let them save properties in their own browser', 'wbw-property-favorites' ); ?></label>
						<p class="description"><?php esc_html_e( 'Guest favorites stay only in the visitor\'s browser (local storage) – nothing is sent to your server or stored about them. When they log in, the list moves to their account. Untick to ask visitors to log in first.', 'wbw-property-favorites' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Saved page columns', 'wbw-property-favorites' ); ?></th><td><input type="number" min="1" max="4" class="small-text" name="<?php echo esc_attr( $n ); ?>[columns]" value="<?php echo esc_attr( $o['columns'] ); ?>"> <span class="description"><?php esc_html_e( 'On phones the cards always show in one or two columns.', 'wbw-property-favorites' ); ?></span></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="texts">
				<table class="form-table" role="presentation">
					<tr><th><label for="wbwfav_add"><?php esc_html_e( 'Button text', 'wbw-property-favorites' ); ?></label></th><td><input id="wbwfav_add" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[label_add]" value="<?php echo esc_attr( $o['label_add'] ); ?>"> <input type="text" class="regular-text" aria-label="<?php esc_attr_e( 'Button text when saved', 'wbw-property-favorites' ); ?>" name="<?php echo esc_attr( $n ); ?>[label_saved]" value="<?php echo esc_attr( $o['label_saved'] ); ?>"><p class="description"><?php esc_html_e( 'Before and after saving. Shown on the details page; cards show only the heart.', 'wbw-property-favorites' ); ?></p></td></tr>
					<tr><th><label for="wbwfav_title"><?php esc_html_e( 'Saved page heading', 'wbw-property-favorites' ); ?></label></th><td><input id="wbwfav_title" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[title]" value="<?php echo esc_attr( $o['title'] ); ?>"></td></tr>
					<tr><th><label for="wbwfav_empty"><?php esc_html_e( 'Empty list message', 'wbw-property-favorites' ); ?></label></th><td><input id="wbwfav_empty" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[empty_text]" value="<?php echo esc_attr( $o['empty_text'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Heart colour', 'wbw-property-favorites' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-property-favorites' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="stats">
			<p><?php esc_html_e( 'Properties saved most often by logged-in visitors. The Properties list also has a ♥ column.', 'wbw-property-favorites' ); ?></p>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Property', 'wbw-property-favorites' ); ?></th><th><?php esc_html_e( 'Saved', 'wbw-property-favorites' ); ?></th></tr>
				<?php if ( ! $top ) : ?><tr><td colspan="2"><?php esc_html_e( 'No saves yet.', 'wbw-property-favorites' ); ?></td></tr><?php endif; ?>
				<?php foreach ( $top as $p ) : ?><tr><td><a href="<?php echo esc_url( get_edit_post_link( $p->ID ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a></td><td><?php echo (int) WBWFAV_Core::count( $p->ID ); ?></td></tr><?php endforeach; ?>
			</table>
		</section>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Make the saved page', 'wbw-property-favorites' ); ?></h4><p><?php esc_html_e( 'General tab: click "Create it for me", or add the "WBW Saved Properties" block to any page and pick it.', 'wbw-property-favorites' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Hearts appear by themselves', 'wbw-property-favorites' ); ?></h4><p><?php esc_html_e( 'Property cards and detail pages get a heart button automatically.', 'wbw-property-favorites' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Add a header counter', 'wbw-property-favorites' ); ?></h4><p><?php esc_html_e( 'Appearance → Editor → Header: add a Shortcode block with [wbw_favorites_count].', 'wbw-property-favorites' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcodes', 'wbw-property-favorites' ); ?></h3>
			<div class="wbwre-sc">[wbw_favorites]
[wbw_favorites columns="2" title="My shortlist"]
[wbw_favorite_button]
[wbw_favorite_button id="123" style="icon"]
[wbw_favorites_count label="Saved"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-property-favorites' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-property-favorites' ); ?></th></tr>
				<tr><td><code>[wbw_favorites]</code></td><td><?php esc_html_e( 'The saved properties page: cards, Remove all, Share list (and Compare saved with WBW Property Comparison). Options: columns 1–4, title.', 'wbw-property-favorites' ); ?></td></tr>
				<tr><td><code>[wbw_favorite_button]</code></td><td><?php esc_html_e( 'A save button for the current property, or any property with id="123". style = text or icon.', 'wbw-property-favorites' ); ?></td></tr>
				<tr><td><code>[wbw_favorites_count]</code></td><td><?php esc_html_e( 'A heart with the number of saved properties that links to the saved page – ideal for the header.', 'wbw-property-favorites' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Privacy', 'wbw-property-favorites' ); ?></h3>
			<p><?php esc_html_e( 'Guests: the list is kept only in their browser. Logged-in users: the list is saved in their account (user meta). Saved counts only add up logged-in saves and contain no personal data. Deleting the plugin removes all of it.', 'wbw-property-favorites' ); ?></p>
			<h3><?php esc_html_e( 'What you get', 'wbw-property-favorites' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Heart buttons on cards and detail pages with a little animation', 'wbw-property-favorites' ); ?></li>
				<li><?php esc_html_e( 'Saved properties page with Remove all and a shareable list link', 'wbw-property-favorites' ); ?></li>
				<li><?php esc_html_e( 'Guest wishlist in the browser, moved to the account at login', 'wbw-property-favorites' ); ?></li>
				<li><?php esc_html_e( 'Header counter that updates instantly', 'wbw-property-favorites' ); ?></li>
				<li><?php esc_html_e( '"People saved this" count and a Most saved report', 'wbw-property-favorites' ); ?></li>
				<li><?php esc_html_e( 'Keyboard and screen reader friendly (aria-pressed buttons, live messages)', 'wbw-property-favorites' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-property-favorites-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-property-favorites' ); ?></a></p>
		</div>
		<?php
	}
}
