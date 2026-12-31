<?php
/**
 * Properties → Compare: compare page, how many, rows, buttons, colour and How to Use.
 *
 * @package WBWPropertyComparison
 */

defined( 'ABSPATH' ) || exit;

class WBWCMP_Settings {

	const PAGE = 'wbwcmp-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 22 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwcmp_make_page', array( __CLASS__, 'make_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWCMP_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Property Comparison', 'wbw-property-comparison' ), __( 'Compare', 'wbw-property-comparison' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( __( 'WBW Property Comparison', 'wbw-property-comparison' ), __( 'Property Comparison', 'wbw-property-comparison' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-property-comparison' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'wbwcmp_group', WBWCMP_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in = is_array( $in ) ? $in : array();
		$d  = WBWCMP_Core::defaults();
		$c  = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		return array(
			'max'        => max( 2, min( 4, (int) ( $in['max'] ?? 4 ) ) ),
			'page'       => absint( $in['page'] ?? 0 ),
			'browse'     => absint( $in['browse'] ?? 0 ),
			'rows'       => array_values( array_intersect( array_keys( WBWCMP_Core::rows() ), array_map( 'sanitize_key', (array) ( $in['rows'] ?? array() ) ) ) ),
			'on_cards'   => empty( $in['on_cards'] ) ? 0 : 1,
			'on_details' => empty( $in['on_details'] ) ? 0 : 1,
			'bar'        => empty( $in['bar'] ) ? 0 : 1,
			'highlight'  => empty( $in['highlight'] ) ? 0 : 1,
			'label'      => sanitize_text_field( $in['label'] ?? $d['label'] ),
			'accent'     => $c ? $c : $d['accent'],
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWCMP_URL . 'assets/wbwre-admin.css', array(), WBWCMP_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWCMP_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWCMP_VERSION, true );
	}

	public static function make_page() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwcmp_make_page' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-comparison' ) );
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Compare Properties', 'wbw-property-comparison' ),
				'post_content' => '<!-- wp:wbw/property-compare /-->',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$o         = WBWCMP_Core::options();
			$o['page'] = (int) $id;
			update_option( WBWCMP_Core::OPTION, $o );
		}
		wp_safe_redirect( self::url( 'general' ) );
		exit;
	}

	private static function page_select( $name, $value, $id ) {
		$h = '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="0">' . esc_html__( '— Choose a page —', 'wbw-property-comparison' ) . '</option>';
		foreach ( get_pages( array( 'sort_column' => 'post_title' ) ) as $p ) {
			$h .= '<option value="' . (int) $p->ID . '" ' . selected( (int) $value, $p->ID, false ) . '>' . esc_html( $p->post_title ) . '</option>';
		}
		return $h . '</select>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o   = WBWCMP_Core::options();
		$n   = WBWCMP_Core::OPTION;
		$lic = wbwcmp_licensed();
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Property Comparison', 'wbw-property-comparison' ), __( 'Help buyers decide: compare 2 to 4 properties side by side with the best values highlighted.', 'wbw-property-comparison' ), WBWCMP_VERSION, WBWCMP_SLUG, $lic );
		} else {
			echo '<h1>' . esc_html__( 'WBW Property Comparison', 'wbw-property-comparison' ) . '</h1><div class="notice notice-error inline"><p>' . esc_html__( 'Please install and activate the free WBW Property Manager plugin. Visitors compare the properties you add there.', 'wbw-property-comparison' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-comparison' ) . '</a></p></div>';
		}
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#general" class="is-active"><?php esc_html_e( 'General', 'wbw-property-comparison' ); ?></a>
			<a href="#rows"><?php esc_html_e( 'Table rows', 'wbw-property-comparison' ); ?></a>
			<a href="#design"><?php esc_html_e( 'Text & Colour', 'wbw-property-comparison' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-comparison' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwcmp_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="general">
				<table class="form-table" role="presentation">
					<tr><th><label for="wbwcmp_page"><?php esc_html_e( 'Compare page', 'wbw-property-comparison' ); ?></label></th><td>
						<?php echo self::page_select( $n . '[page]', $o['page'], 'wbwcmp_page' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php if ( ! $o['page'] ) : ?>
							<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwcmp_make_page' ), 'wbwcmp_make_page' ) ); ?>"><?php esc_html_e( 'Create it for me', 'wbw-property-comparison' ); ?></a>
						<?php else : ?>
							<a class="button" href="<?php echo esc_url( get_permalink( (int) $o['page'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View page', 'wbw-property-comparison' ); ?></a>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'A page with the "WBW Property Compare" block or [wbw_property_compare]. "Compare now" opens it.', 'wbw-property-comparison' ); ?></p></td></tr>
					<tr><th><label for="wbwcmp_max"><?php esc_html_e( 'Compare up to', 'wbw-property-comparison' ); ?></label></th><td><select id="wbwcmp_max" name="<?php echo esc_attr( $n ); ?>[max]"><?php foreach ( array( 2, 3, 4 ) as $m ) { echo '<option value="' . (int) $m . '" ' . selected( (int) $o['max'], $m, false ) . '>' . (int) $m . ' ' . esc_html__( 'properties', 'wbw-property-comparison' ) . '</option>'; } ?></select></td></tr>
					<tr><th><label for="wbwcmp_browse"><?php esc_html_e( '"Add property" link', 'wbw-property-comparison' ); ?></label></th><td><?php echo self::page_select( $n . '[browse]', $o['browse'], 'wbwcmp_browse' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php esc_html_e( 'Where visitors go to pick more properties – your listings or search page. Empty = the properties archive.', 'wbw-property-comparison' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Show', 'wbw-property-comparison' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[on_cards]" value="1" <?php checked( $o['on_cards'], 1 ); ?>> <?php esc_html_e( 'Compare button on property cards', 'wbw-property-comparison' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[on_details]" value="1" <?php checked( $o['on_details'], 1 ); ?>> <?php esc_html_e( 'Compare button on the property details page', 'wbw-property-comparison' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[bar]" value="1" <?php checked( $o['bar'], 1 ); ?>> <?php esc_html_e( 'Floating compare bar at the bottom of the screen', 'wbw-property-comparison' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[highlight]" value="1" <?php checked( $o['highlight'], 1 ); ?>> <?php esc_html_e( 'Highlight the best values (lowest price, most space and rooms)', 'wbw-property-comparison' ); ?></label>
					</td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="rows">
				<p><?php esc_html_e( 'Tick the rows to show in the compare table. Rows no compared property has are hidden automatically.', 'wbw-property-comparison' ); ?></p>
				<div class="wbwre-checks">
					<?php foreach ( WBWCMP_Core::rows() as $k => $label ) : ?>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[rows][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $o['rows'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</div>
			</section>
			<section class="wbwre-panel" data-panel="design">
				<table class="form-table" role="presentation">
					<tr><th><label for="wbwcmp_label"><?php esc_html_e( 'Button text', 'wbw-property-comparison' ); ?></label></th><td><input id="wbwcmp_label" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[label]" value="<?php echo esc_attr( $o['label'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Accent colour', 'wbw-property-comparison' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-property-comparison' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Make the compare page', 'wbw-property-comparison' ); ?></h4><p><?php esc_html_e( 'General tab: click "Create it for me", or add the "WBW Property Compare" block to a page and pick it.', 'wbw-property-comparison' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Visitors tap Compare', 'wbw-property-comparison' ); ?></h4><p><?php esc_html_e( 'Compare buttons appear on cards and detail pages; the floating bar collects up to 4 properties.', 'wbw-property-comparison' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Compare now', 'wbw-property-comparison' ); ?></h4><p><?php esc_html_e( 'The page shows them side by side. The address can be shared or bookmarked.', 'wbw-property-comparison' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcodes', 'wbw-property-comparison' ); ?></h3>
			<div class="wbwre-sc">[wbw_property_compare]
[wbw_property_compare ids="12,15,18"]
[wbw_compare_button]
[wbw_compare_button id="123" style="icon"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-property-comparison' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-property-comparison' ); ?></th></tr>
				<tr><td><code>[wbw_property_compare]</code></td><td><?php esc_html_e( 'The compare table for the properties the visitor picked (or ids="..." for a fixed comparison, e.g. in a blog post).', 'wbw-property-comparison' ); ?></td></tr>
				<tr><td><code>[wbw_compare_button]</code></td><td><?php esc_html_e( 'A compare button for the current property or id="123". style = text or icon.', 'wbw-property-comparison' ); ?></td></tr>
			</table>
			<p><?php esc_html_e( 'Shareable link: /compare-properties/?compare=12,15,18', 'wbw-property-comparison' ); ?></p>
			<h3><?php esc_html_e( 'What you get', 'wbw-property-comparison' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Compare 2, 3 or 4 properties side by side', 'wbw-property-comparison' ); ?></li>
				<li><?php esc_html_e( 'Price, price per unit, size, rooms, floors, year, parking, furnishing, facing and more', 'wbw-property-comparison' ); ?></li>
				<li><?php esc_html_e( 'Amenity checklist – see at a glance which property has the pool or the generator', 'wbw-property-comparison' ); ?></li>
				<li><?php esc_html_e( '"Best" badges and "Show only differences"', 'wbw-property-comparison' ); ?></li>
				<li><?php esc_html_e( 'Floating compare bar with thumbnails', 'wbw-property-comparison' ); ?></li>
				<li><?php esc_html_e( 'Mobile friendly: swipe sideways, the row names stay in view', 'wbw-property-comparison' ); ?></li>
				<li><?php esc_html_e( 'Share and print the comparison', 'wbw-property-comparison' ); ?></li>
				<li><?php esc_html_e( 'Works with WBW Property Favorites: compare saved properties in one click', 'wbw-property-comparison' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-property-comparison-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-property-comparison' ); ?></a></p>
		</div>
		<?php
	}
}
