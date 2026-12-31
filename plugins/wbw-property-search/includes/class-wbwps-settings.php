<?php
/**
 * Properties → Search: fields (drag to reorder), labels, prices, results page, colours and How to Use.
 *
 * @package WBWPropertySearch
 */

defined( 'ABSPATH' ) || exit;

class WBWPS_Settings {

	const PAGE = 'wbwps-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWPS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Property Search', 'wbw-property-search' ), __( 'Search & Filter', 'wbw-property-search' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( __( 'WBW Property Search', 'wbw-property-search' ), __( 'Property Search', 'wbw-property-search' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-property-search' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'wbwps_group', WBWPS_Search::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	private static function number_list( $v ) {
		$nums = array_filter( array_map( 'absint', preg_split( '/[\s,]+/', (string) $v ) ) );
		sort( $nums );
		return implode( ',', array_unique( $nums ) );
	}

	public static function sanitize( $in ) {
		$in     = is_array( $in ) ? $in : array();
		$d      = WBWPS_Search::defaults();
		$fields = array_keys( WBWPS_Search::fields() );
		$order  = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['order'] ?? array() ) ), $fields ) );
		$hex    = static function ( $v, $def ) {
			$c = sanitize_hex_color( (string) $v );
			return $c ? $c : $def;
		};
		$layouts = class_exists( 'WBWPL_Render' ) ? array_keys( WBWPL_Render::layouts() ) : array( 'grid' );
		return array(
			'layout'         => in_array( $in['layout'] ?? '', array( 'horizontal', 'sidebar', 'compact' ), true ) ? $in['layout'] : 'horizontal',
			'order'          => $order ? array_values( array_unique( array_merge( $order, $fields ) ) ) : $d['order'],
			'enabled'        => array_values( array_intersect( $fields, (array) ( $in['enabled'] ?? array() ) ) ),
			'purpose_tabs'   => empty( $in['purpose_tabs'] ) ? 0 : 1,
			'instant'        => empty( $in['instant'] ) ? 0 : 1,
			'button'         => sanitize_text_field( $in['button'] ?? $d['button'] ),
			'placeholder'    => sanitize_text_field( $in['placeholder'] ?? $d['placeholder'] ),
			'prices'         => self::number_list( $in['prices'] ?? $d['prices'] ),
			'rent_prices'    => self::number_list( $in['rent_prices'] ?? $d['rent_prices'] ),
			'results_page'   => absint( $in['results_page'] ?? 0 ),
			'per_page'       => max( 1, min( 48, (int) ( $in['per_page'] ?? 9 ) ) ),
			'columns'        => max( 1, min( 4, (int) ( $in['columns'] ?? 3 ) ) ),
			'results_layout' => in_array( $in['results_layout'] ?? '', $layouts, true ) ? $in['results_layout'] : 'grid',
			'accent'         => $hex( $in['accent'] ?? '', '' ),
			'form_bg'        => $hex( $in['form_bg'] ?? '', '#ffffff' ),
			'radius'         => max( 0, min( 30, (int) ( $in['radius'] ?? 14 ) ) ),
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWPS_URL . 'assets/wbwre-admin.css', array(), WBWPS_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWPS_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery', 'jquery-ui-sortable' ), WBWPS_VERSION, true );
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o      = WBWPS_Search::options();
		$n      = WBWPS_Search::OPTION;
		$lic    = wbwps_licensed();
		$fields = WBWPS_Search::fields();
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Property Search and Filter', 'wbw-property-search' ), __( 'Let visitors find the right property fast: keyword, Buy / Rent, type, location, price, bedrooms and more – with instant AJAX results.', 'wbw-property-search' ), WBWPS_VERSION, WBWPS_SLUG, $lic );
		} else {
			echo '<h1>' . esc_html__( 'WBW Property Search and Filter', 'wbw-property-search' ) . '</h1><div class="notice notice-error inline"><p>' . esc_html__( 'Please install and activate the free WBW Property Manager plugin. Search finds the properties you add there.', 'wbw-property-search' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-search' ) . '</a></p></div>';
		}
		if ( ! $lic ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Without the free key the search form works with keyword, Buy / Rent, type, location, price and bedrooms, and results load with a page reload. Activate the key for instant AJAX results and the advanced filters: bathrooms, size, status, furnishing, amenities, parking and verified.', 'wbw-property-search' ) . '</p></div>';
		}
		$pages = get_pages( array( 'sort_column' => 'post_title' ) );
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#fields" class="is-active"><?php esc_html_e( 'Fields', 'wbw-property-search' ); ?></a>
			<a href="#form"><?php esc_html_e( 'Form & Prices', 'wbw-property-search' ); ?></a>
			<a href="#results"><?php esc_html_e( 'Results', 'wbw-property-search' ); ?></a>
			<a href="#design"><?php esc_html_e( 'Colours', 'wbw-property-search' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-search' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwps_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="fields">
				<p><?php esc_html_e( 'Tick the filters to show and drag them into the order you like. The first fields show in the main bar; the rest open under "More filters".', 'wbw-property-search' ); ?></p>
				<ul class="wbwre-sortable">
					<?php foreach ( $o['order'] as $k ) : if ( ! isset( $fields[ $k ] ) ) { continue; } ?>
						<li><span class="dashicons dashicons-menu" aria-hidden="true"></span><input type="hidden" name="<?php echo esc_attr( $n ); ?>[order][]" value="<?php echo esc_attr( $k ); ?>">
							<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[enabled][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $o['enabled'], true ) ); ?>> <?php echo esc_html( $fields[ $k ][0] ); ?></label>
							<?php if ( $fields[ $k ][1] && ! $lic ) : ?><span class="wbwre-lock"><?php esc_html_e( 'free key', 'wbw-property-search' ); ?></span><?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
			<section class="wbwre-panel" data-panel="form">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Default layout', 'wbw-property-search' ); ?></th><td><select name="<?php echo esc_attr( $n ); ?>[layout]">
						<option value="horizontal" <?php selected( $o['layout'], 'horizontal' ); ?>><?php esc_html_e( 'Horizontal bar (homepage hero)', 'wbw-property-search' ); ?></option>
						<option value="sidebar" <?php selected( $o['layout'], 'sidebar' ); ?>><?php esc_html_e( 'Sidebar filters + results (mobile drawer)', 'wbw-property-search' ); ?></option>
						<option value="compact" <?php selected( $o['layout'], 'compact' ); ?>><?php esc_html_e( 'Compact one-line bar', 'wbw-property-search' ); ?></option>
					</select></td></tr>
					<tr><th><?php esc_html_e( 'Options', 'wbw-property-search' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[purpose_tabs]" value="1" <?php checked( $o['purpose_tabs'], 1 ); ?>> <?php esc_html_e( 'Show Buy / Rent as tabs above the form', 'wbw-property-search' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[instant]" value="1" <?php checked( $o['instant'], 1 ); ?>> <?php esc_html_e( 'Update results instantly when a filter changes (no button needed)', 'wbw-property-search' ); ?></label><?php echo $lic ? '' : ' <span class="wbwre-lock">' . esc_html__( 'free key', 'wbw-property-search' ) . '</span>'; ?>
					</td></tr>
					<tr><th><label for="wbwps_btn"><?php esc_html_e( 'Button text', 'wbw-property-search' ); ?></label></th><td><input id="wbwps_btn" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[button]" value="<?php echo esc_attr( $o['button'] ); ?>"></td></tr>
					<tr><th><label for="wbwps_ph"><?php esc_html_e( 'Keyword placeholder', 'wbw-property-search' ); ?></label></th><td><input id="wbwps_ph" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[placeholder]" value="<?php echo esc_attr( $o['placeholder'] ); ?>"></td></tr>
					<tr><th><label for="wbwps_pr"><?php esc_html_e( 'Sale price steps', 'wbw-property-search' ); ?></label></th><td><input id="wbwps_pr" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[prices]" value="<?php echo esc_attr( $o['prices'] ); ?>"><p class="description"><?php esc_html_e( 'Numbers separated by commas, shown in the min / max price menus (e.g. 5000000 shows as 50 Lakh).', 'wbw-property-search' ); ?></p></td></tr>
					<tr><th><label for="wbwps_rp"><?php esc_html_e( 'Rent price steps', 'wbw-property-search' ); ?></label></th><td><input id="wbwps_rp" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[rent_prices]" value="<?php echo esc_attr( $o['rent_prices'] ); ?>"><p class="description"><?php esc_html_e( 'Used when a visitor picks Rent – monthly amounts.', 'wbw-property-search' ); ?></p></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="results">
				<table class="form-table" role="presentation">
					<tr><th><label for="wbwps_page"><?php esc_html_e( 'Results page', 'wbw-property-search' ); ?></label></th><td><select id="wbwps_page" name="<?php echo esc_attr( $n ); ?>[results_page]"><option value="0"><?php esc_html_e( '— Same page as the form —', 'wbw-property-search' ); ?></option><?php foreach ( $pages as $p ) { echo '<option value="' . (int) $p->ID . '" ' . selected( (int) $o['results_page'], $p->ID, false ) . '>' . esc_html( $p->post_title ) . '</option>'; } ?></select>
						<p class="description"><?php esc_html_e( 'Pick a page that holds [wbw_property_search layout="sidebar"] or [wbw_property_search_results]. A form on any other page (e.g. the homepage hero) then sends visitors there.', 'wbw-property-search' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Results layout', 'wbw-property-search' ); ?></th><td><select name="<?php echo esc_attr( $n ); ?>[results_layout]">
						<?php
						$layouts = class_exists( 'WBWPL_Render' ) ? WBWPL_Render::layouts() : array( 'grid' => __( 'Grid', 'wbw-property-search' ) );
						foreach ( $layouts as $k => $l ) {
							echo '<option value="' . esc_attr( $k ) . '" ' . selected( $o['results_layout'], $k, false ) . '>' . esc_html( $l ) . '</option>';
						}
						?>
					</select><?php if ( ! class_exists( 'WBWPL_Render' ) ) : ?><p class="description"><?php esc_html_e( 'Install WBW Property Listings for list, masonry and compact result cards.', 'wbw-property-search' ); ?></p><?php endif; ?></td></tr>
					<tr><th><?php esc_html_e( 'Columns & count', 'wbw-property-search' ); ?></th><td>
						<label><?php esc_html_e( 'Columns', 'wbw-property-search' ); ?> <input type="number" min="1" max="4" class="small-text" name="<?php echo esc_attr( $n ); ?>[columns]" value="<?php echo esc_attr( $o['columns'] ); ?>"></label> &nbsp;
						<label><?php esc_html_e( 'Per page', 'wbw-property-search' ); ?> <input type="number" min="1" max="48" class="small-text" name="<?php echo esc_attr( $n ); ?>[per_page]" value="<?php echo esc_attr( $o['per_page'] ); ?>"></label></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="design">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Accent colour', 'wbw-property-search' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"><p class="description"><?php esc_html_e( 'Buttons, active tabs and chips. Empty = the accent colour from Properties → Settings.', 'wbw-property-search' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Form background', 'wbw-property-search' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[form_bg]" value="<?php echo esc_attr( $o['form_bg'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Corners', 'wbw-property-search' ); ?></th><td><input type="number" min="0" max="30" class="small-text" name="<?php echo esc_attr( $n ); ?>[radius]" value="<?php echo esc_attr( $o['radius'] ); ?>"> px</td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-property-search' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Choose your filters', 'wbw-property-search' ); ?></h4><p><?php esc_html_e( 'Fields tab: tick the filters and drag them into order.', 'wbw-property-search' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Make a search page', 'wbw-property-search' ); ?></h4><p><?php esc_html_e( 'Pages → Add New, add the "WBW Property Search" block with the Sidebar layout, publish, then pick it as the Results page.', 'wbw-property-search' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Add a hero search', 'wbw-property-search' ); ?></h4><p><?php esc_html_e( 'Put [wbw_property_search results="no"] on your homepage – visitors land on the results page.', 'wbw-property-search' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcode examples', 'wbw-property-search' ); ?></h3>
			<div class="wbwre-sc">[wbw_property_search]
[wbw_property_search layout="sidebar"]
[wbw_property_search layout="horizontal" results="no" title="Find your dream home"]
[wbw_property_search layout="compact" results="no"]
[wbw_property_search_results columns="2" results_layout="list"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Option', 'wbw-property-search' ); ?></th><th><?php esc_html_e( 'Values', 'wbw-property-search' ); ?></th></tr>
				<tr><td><code>layout</code></td><td>horizontal, sidebar, compact</td></tr>
				<tr><td><code>results</code></td><td><?php esc_html_e( 'yes = show results under the form, no = send visitors to the Results page', 'wbw-property-search' ); ?></td></tr>
				<tr><td><code>action</code></td><td><?php esc_html_e( 'Any page address to send the search to', 'wbw-property-search' ); ?></td></tr>
				<tr><td><code>results_layout</code>, <code>columns</code>, <code>per_page</code></td><td><?php esc_html_e( 'Card layout (with WBW Property Listings), 1–4, 1–48', 'wbw-property-search' ); ?></td></tr>
				<tr><td><code>title</code></td><td><?php esc_html_e( 'A heading above the form', 'wbw-property-search' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Shareable search links', 'wbw-property-search' ); ?></h3>
			<p><?php esc_html_e( 'Every search updates the page address, so you can share or bookmark it – for example:', 'wbw-property-search' ); ?> <code>/search/?purpose=for-rent&amp;location=gulshan&amp;beds=3</code></p>
			<h3><?php esc_html_e( 'What you get', 'wbw-property-search' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Keyword search that also finds exact Property IDs (WBW-1001)', 'wbw-property-search' ); ?></li>
				<li><?php esc_html_e( 'Buy / Rent tabs that switch the price menus between sale and monthly rent', 'wbw-property-search' ); ?></li>
				<li><?php esc_html_e( 'Type, location with sub-areas, price, bedrooms, bathrooms, size, status, furnishing, amenities, parking and verified filters', 'wbw-property-search' ); ?></li>
				<li><?php esc_html_e( 'Instant AJAX results, sorting and page numbers without reloading', 'wbw-property-search' ); ?></li>
				<li><?php esc_html_e( 'Active filter chips you can remove one by one, and "Clear all"', 'wbw-property-search' ); ?></li>
				<li><?php esc_html_e( 'Horizontal hero bar, sidebar with mobile filter drawer, and compact bar', 'wbw-property-search' ); ?></li>
				<li><?php esc_html_e( 'Works with WBW Property Listings card layouts', 'wbw-property-search' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-property-search-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-property-search' ); ?></a></p>
		</div>
		<?php
	}
}
