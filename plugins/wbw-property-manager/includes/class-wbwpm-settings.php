<?php
/**
 * Properties → Settings: currency, units, Property IDs, URLs, expiry,
 * display defaults, CSV import / export and the How to Use guide.
 *
 * @package WBWPropertyManager
 */

defined( 'ABSPATH' ) || exit;

class WBWPM_Settings {

	const PAGE = 'wbwpm-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwpm_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_wbwpm_import', array( __CLASS__, 'import' ) );
		add_action( 'update_option_' . WBWPM_Data::OPTION, array( __CLASS__, 'maybe_flush' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWPM_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		return admin_url( 'edit.php?post_type=' . WBWPM_Data::POST_TYPE . '&page=' . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . WBWPM_Data::POST_TYPE, __( 'WBW Property Manager', 'wbw-property-manager' ), __( 'Settings', 'wbw-property-manager' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-property-manager' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting(
			'wbwpm_group',
			WBWPM_Data::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$old = WBWPM_Data::options();
		$d   = WBWPM_Data::defaults();
		$units = WBWPM_Data::area_units();
		$out = array(
			'currency'       => sanitize_text_field( $in['currency'] ?? $d['currency'] ),
			'currency_pos'   => in_array( $in['currency_pos'] ?? '', array( 'before', 'after' ), true ) ? $in['currency_pos'] : 'before',
			'decimals'       => max( 0, min( 2, (int) ( $in['decimals'] ?? 0 ) ) ),
			'thousand_sep'   => in_array( $in['thousand_sep'] ?? ',', array( ',', '.', ' ', '' ), true ) ? $in['thousand_sep'] : ',',
			'area_unit'      => isset( $units[ $in['area_unit'] ?? '' ] ) ? $in['area_unit'] : 'sq ft',
			'land_unit'      => isset( $units[ $in['land_unit'] ?? '' ] ) ? $in['land_unit'] : 'katha',
			'code_prefix'    => sanitize_text_field( $in['code_prefix'] ?? 'WBW-' ),
			'code_next'      => max( 1, (int) ( $in['code_next'] ?? $old['code_next'] ) ),
			'slug'           => sanitize_title( $in['slug'] ?? 'property' ) ? sanitize_title( $in['slug'] ) : 'property',
			'archive_slug'   => sanitize_title( $in['archive_slug'] ?? 'properties' ) ? sanitize_title( $in['archive_slug'] ) : 'properties',
			'expire_days'    => max( 0, (int) ( $in['expire_days'] ?? 0 ) ),
			'accent'         => sanitize_hex_color( $in['accent'] ?? '' ) ? sanitize_hex_color( $in['accent'] ) : $d['accent'],
			'per_page'       => max( 1, min( 60, (int) ( $in['per_page'] ?? 9 ) ) ),
			'columns'        => max( 1, min( 4, (int) ( $in['columns'] ?? 3 ) ) ),
			'single_details' => empty( $in['single_details'] ) ? 0 : 1,
		);
		return $out;
	}

	public static function maybe_flush( $old, $new ) {
		if ( ( $old['slug'] ?? '' ) !== ( $new['slug'] ?? '' ) || ( $old['archive_slug'] ?? '' ) !== ( $new['archive_slug'] ?? '' ) ) {
			update_option( 'wbwpm_flush', 1 );
		}
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWPM_URL . 'assets/wbwre-admin.css', array(), WBWPM_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWPM_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWPM_VERSION, true );
	}

	/* ------------------------------------------------------------ shared header */

	public static function hero( $title, $tagline, $version, $slug, $licensed ) {
		echo '<hr class="wp-header-end"><div class="wbwre-hero"><div class="wbwre-logo">WBW</div><div class="wbwre-hero-t">';
		echo '<h1>' . esc_html( $title ) . ' <span class="wbwre-ver">v' . esc_html( $version ) . '</span></h1><p>' . esc_html( $tagline ) . '</p></div><div class="wbwre-hero-l">';
		if ( $licensed ) {
			echo '<span class="wbwre-pill">● ' . esc_html__( 'Free key active', 'wbw-property-manager' ) . '</span>';
		} else {
			echo '<span class="wbwre-pill">● ' . esc_html__( 'Not activated', 'wbw-property-manager' ) . '</span> ';
			echo '<a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( WBW_License_Client::renew_url( $slug ) ) . '">' . esc_html__( 'Get free key →', 'wbw-property-manager' ) . '</a> ';
			echo '<a class="button" href="' . esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ) . '">' . esc_html__( 'Enter key', 'wbw-property-manager' ) . '</a>';
		}
		echo '</div></div><div class="wbwre-suite">';
		foreach ( wbw_re_suite() as $name => $on ) {
			echo '<span class="' . ( $on ? '' : 'off' ) . '">' . ( $on ? '✓ ' : '+ ' ) . esc_html( $name ) . '</span>';
		}
		echo '</div>';
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o     = WBWPM_Data::options();
		$n     = WBWPM_Data::OPTION;
		$units = WBWPM_Data::area_units();
		echo '<div class="wrap wbwre-admin">';
		self::hero( __( 'WBW Property Manager', 'wbw-property-manager' ), __( 'Add, organise and manage property listings – the foundation of the WBW Real Estate suite.', 'wbw-property-manager' ), WBWPM_VERSION, WBWPM_SLUG, wbwpm_licensed() );
		if ( ! wbwpm_licensed() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Your properties, fields and listings always work. Activate the free key to switch on duplicating, CSV import / export and automatic listing expiry.', 'wbw-property-manager' ) . '</p></div>';
		}
		if ( isset( $_GET['wbwpm_imported'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( /* translators: %d: number */ __( 'Imported %d properties.', 'wbw-property-manager' ), absint( $_GET['wbwpm_imported'] ) ) ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
		}
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#general" class="is-active"><?php esc_html_e( 'General', 'wbw-property-manager' ); ?></a>
			<a href="#display"><?php esc_html_e( 'Display', 'wbw-property-manager' ); ?></a>
			<a href="#taxonomies"><?php esc_html_e( 'Types & Locations', 'wbw-property-manager' ); ?></a>
			<a href="#import"><?php esc_html_e( 'Import / Export', 'wbw-property-manager' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-manager' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwpm_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="general">
				<table class="form-table" role="presentation">
					<tr><th><label for="wbwpm_currency"><?php esc_html_e( 'Currency symbol', 'wbw-property-manager' ); ?></label></th>
						<td><input id="wbwpm_currency" type="text" class="small-text" name="<?php echo esc_attr( $n ); ?>[currency]" value="<?php echo esc_attr( $o['currency'] ); ?>">
						<select name="<?php echo esc_attr( $n ); ?>[currency_pos]"><option value="before" <?php selected( $o['currency_pos'], 'before' ); ?>><?php esc_html_e( 'Before the price (৳ 50,000)', 'wbw-property-manager' ); ?></option><option value="after" <?php selected( $o['currency_pos'], 'after' ); ?>><?php esc_html_e( 'After the price (50,000 BDT)', 'wbw-property-manager' ); ?></option></select>
						<p class="description"><?php esc_html_e( 'Examples: ৳, Tk, BDT, $, €, £, ₹, AED.', 'wbw-property-manager' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Number format', 'wbw-property-manager' ); ?></th>
						<td><label><?php esc_html_e( 'Thousand separator', 'wbw-property-manager' ); ?> <select name="<?php echo esc_attr( $n ); ?>[thousand_sep]"><?php foreach ( array( ',' => '1,000,000', '.' => '1.000.000', ' ' => '1 000 000', '' => '1000000' ) as $v => $l ) { echo '<option value="' . esc_attr( $v ) . '" ' . selected( $o['thousand_sep'], $v, false ) . '>' . esc_html( $l ) . '</option>'; } ?></select></label>
						&nbsp; <label><?php esc_html_e( 'Decimals', 'wbw-property-manager' ); ?> <input type="number" min="0" max="2" class="small-text" name="<?php echo esc_attr( $n ); ?>[decimals]" value="<?php echo esc_attr( $o['decimals'] ); ?>"></label></td></tr>
					<tr><th><?php esc_html_e( 'Default units', 'wbw-property-manager' ); ?></th>
						<td><label><?php esc_html_e( 'Property size', 'wbw-property-manager' ); ?> <select name="<?php echo esc_attr( $n ); ?>[area_unit]"><?php foreach ( $units as $v => $l ) { echo '<option value="' . esc_attr( $v ) . '" ' . selected( $o['area_unit'], $v, false ) . '>' . esc_html( $l ) . '</option>'; } ?></select></label>
						&nbsp; <label><?php esc_html_e( 'Land size', 'wbw-property-manager' ); ?> <select name="<?php echo esc_attr( $n ); ?>[land_unit]"><?php foreach ( $units as $v => $l ) { echo '<option value="' . esc_attr( $v ) . '" ' . selected( $o['land_unit'], $v, false ) . '>' . esc_html( $l ) . '</option>'; } ?></select></label>
						<p class="description"><?php esc_html_e( 'Each property can still use its own unit (sq ft, sq m, katha, decimal, bigha, acre ...).', 'wbw-property-manager' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Property IDs', 'wbw-property-manager' ); ?></th>
						<td><label><?php esc_html_e( 'Prefix', 'wbw-property-manager' ); ?> <input type="text" class="small-text" name="<?php echo esc_attr( $n ); ?>[code_prefix]" value="<?php echo esc_attr( $o['code_prefix'] ); ?>"></label>
						&nbsp; <label><?php esc_html_e( 'Next number', 'wbw-property-manager' ); ?> <input type="number" min="1" class="small-text" style="width:90px" name="<?php echo esc_attr( $n ); ?>[code_next]" value="<?php echo esc_attr( $o['code_next'] ); ?>"></label>
						<p class="description"><?php echo esc_html( sprintf( /* translators: %s: example ID */ __( 'The next new property gets the ID %s. Visitors can search by this ID.', 'wbw-property-manager' ), $o['code_prefix'] . $o['code_next'] ) ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Web addresses', 'wbw-property-manager' ); ?></th>
						<td><code><?php echo esc_html( home_url( '/' ) ); ?></code><input type="text" class="regular-text" style="width:140px" name="<?php echo esc_attr( $n ); ?>[slug]" value="<?php echo esc_attr( $o['slug'] ); ?>"><code>/3-bed-apartment/</code><br>
						<code><?php echo esc_html( home_url( '/' ) ); ?></code><input type="text" class="regular-text" style="width:140px;margin-top:6px" name="<?php echo esc_attr( $n ); ?>[archive_slug]" value="<?php echo esc_attr( $o['archive_slug'] ); ?>"><code>/</code> <span class="description"><?php esc_html_e( '(all properties)', 'wbw-property-manager' ); ?></span></td></tr>
					<tr><th><label for="wbwpm_exp"><?php esc_html_e( 'Listing expiry', 'wbw-property-manager' ); ?></label><?php if ( ! wbwpm_licensed() ) { echo '<span class="wbwre-lock">' . esc_html__( 'free key', 'wbw-property-manager' ) . '</span>'; } ?></th>
						<td><input id="wbwpm_exp" type="number" min="0" class="small-text" name="<?php echo esc_attr( $n ); ?>[expire_days]" value="<?php echo esc_attr( $o['expire_days'] ); ?>"> <?php esc_html_e( 'days', 'wbw-property-manager' ); ?>
						<p class="description"><?php esc_html_e( 'New listings expire after this many days and go back to draft. 0 = never. You can also set a date on each property.', 'wbw-property-manager' ); ?></p></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="display">
				<table class="form-table" role="presentation">
					<tr><th><label for="wbwpm_accent"><?php esc_html_e( 'Accent colour', 'wbw-property-manager' ); ?></label></th>
						<td><input id="wbwpm_accent" type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"><p class="description"><?php esc_html_e( 'Prices, buttons and badges. WBW Property Listings and Details Pro use it too unless you choose their own colours.', 'wbw-property-manager' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Default grid', 'wbw-property-manager' ); ?></th>
						<td><label><?php esc_html_e( 'Columns', 'wbw-property-manager' ); ?> <input type="number" min="1" max="4" class="small-text" name="<?php echo esc_attr( $n ); ?>[columns]" value="<?php echo esc_attr( $o['columns'] ); ?>"></label>
						&nbsp; <label><?php esc_html_e( 'Properties per page', 'wbw-property-manager' ); ?> <input type="number" min="1" max="60" class="small-text" name="<?php echo esc_attr( $n ); ?>[per_page]" value="<?php echo esc_attr( $o['per_page'] ); ?>"></label></td></tr>
					<tr><th><?php esc_html_e( 'Single property page', 'wbw-property-manager' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[single_details]" value="1" <?php checked( $o['single_details'], 1 ); ?>> <?php esc_html_e( 'Add a gallery and a details table under the description', 'wbw-property-manager' ); ?></label>
						<p class="description"><?php esc_html_e( 'WBW Property Details Pro replaces this with full single-property layouts when it is active.', 'wbw-property-manager' ); ?></p></td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-property-manager' ), 'primary large', 'submit', false ); ?></div>
		</form>
			<section class="wbwre-panel" data-panel="taxonomies">
				<p><?php esc_html_e( 'Property types, purposes, statuses, locations and amenities are ordinary WordPress categories, so you can rename, add or remove them freely.', 'wbw-property-manager' ); ?></p>
				<table class="wbwre-table"><tr><th><?php esc_html_e( 'List', 'wbw-property-manager' ); ?></th><th><?php esc_html_e( 'Items', 'wbw-property-manager' ); ?></th><th></th></tr>
				<?php foreach ( WBWPM_Data::taxonomies() as $tax => $l ) : $terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'number' => 12 ) ); ?>
					<tr><td><strong><?php echo esc_html( $l[0] ); ?></strong></td>
						<td><?php echo is_wp_error( $terms ) || ! $terms ? '—' : esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) ) . ( count( $terms ) >= 12 ? ' …' : '' ); ?></td>
						<td><a class="button" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . $tax . '&post_type=' . WBWPM_Data::POST_TYPE ) ); ?>"><?php esc_html_e( 'Manage', 'wbw-property-manager' ); ?></a></td></tr>
				<?php endforeach; ?>
				</table>
				<p class="description"><?php esc_html_e( 'Tip for locations: add the Division first (Dhaka), then its Districts and Areas with "Parent Location" set, e.g. Dhaka → Gulshan → Gulshan 2.', 'wbw-property-manager' ); ?></p>
				<p class="description"><?php esc_html_e( 'Developers can add or change property fields with the wbw_pm_fields filter.', 'wbw-property-manager' ); ?></p>
			</section>
			<section class="wbwre-panel" data-panel="import">
				<h2><?php esc_html_e( 'Export properties', 'wbw-property-manager' ); ?><?php if ( ! wbwpm_licensed() ) { echo '<span class="wbwre-lock">' . esc_html__( 'free key', 'wbw-property-manager' ) . '</span>'; } ?></h2>
				<p><?php esc_html_e( 'Download every property with all its fields, types, locations and amenities as a CSV file that opens in Excel or Google Sheets.', 'wbw-property-manager' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'wbwpm_export' ); ?><input type="hidden" name="action" value="wbwpm_export"><?php submit_button( __( 'Download CSV', 'wbw-property-manager' ), 'secondary', 'submit', false, wbwpm_licensed() ? array() : array( 'disabled' => 'disabled' ) ); ?></form>
				<hr>
				<h2><?php esc_html_e( 'Import properties', 'wbw-property-manager' ); ?><?php if ( ! wbwpm_licensed() ) { echo '<span class="wbwre-lock">' . esc_html__( 'free key', 'wbw-property-manager' ) . '</span>'; } ?></h2>
				<p><?php esc_html_e( 'Upload a CSV in the same format as the export. Rows with a Property ID that already exists update that property; other rows create new drafts or published properties. Locations use "Dhaka > Gulshan", amenities use "Parking|Gym". An image_url column downloads the featured image.', 'wbw-property-manager' ); ?></p>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'wbwpm_import' ); ?><input type="hidden" name="action" value="wbwpm_import"><input type="file" name="csv" accept=".csv,text/csv" <?php disabled( ! wbwpm_licensed() ); ?>> <?php submit_button( __( 'Import CSV', 'wbw-property-manager' ), 'primary', 'submit', false, wbwpm_licensed() ? array() : array( 'disabled' => 'disabled' ) ); ?></form>
				<p class="description"><?php echo esc_html__( 'Columns:', 'wbw-property-manager' ) . ' ' . esc_html( implode( ', ', self::csv_columns() ) ); ?></p>
			</section>
			<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Activate the free key', 'wbw-property-manager' ); ?></h4><p><?php esc_html_e( 'Get it on webbuilderwordpress.com and paste it in Settings → WBW Licenses.', 'wbw-property-manager' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Set currency & units', 'wbw-property-manager' ); ?></h4><p><?php esc_html_e( 'General tab: currency symbol, sq ft / katha, Property ID prefix.', 'wbw-property-manager' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Add locations', 'wbw-property-manager' ); ?></h4><p><?php esc_html_e( 'Properties → Locations: add Dhaka, then Gulshan with Dhaka as its parent.', 'wbw-property-manager' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Add a property', 'wbw-property-manager' ); ?></h4><p><?php esc_html_e( 'Properties → Add Property: title, description, the Details tabs and the boxes on the right.', 'wbw-property-manager' ); ?></p></div>
				<div class="wbwre-step"><b>5</b><h4><?php esc_html_e( 'Show them', 'wbw-property-manager' ); ?></h4><p><?php esc_html_e( 'Put [wbw_property_list] on any page, or add the "WBW Property List" block.', 'wbw-property-manager' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcode', 'wbw-property-manager' ); ?></h3>
			<div class="wbwre-sc">[wbw_property_list]
[wbw_property_list columns="3" per_page="6" purpose="for-rent" location="gulshan"]
[wbw_property_list type="apartment,duplex" featured="yes" orderby="price_asc"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Option', 'wbw-property-manager' ); ?></th><th><?php esc_html_e( 'What it does', 'wbw-property-manager' ); ?></th></tr>
				<tr><td><code>columns</code>, <code>per_page</code></td><td><?php esc_html_e( 'Grid columns (1–4) and how many properties per page.', 'wbw-property-manager' ); ?></td></tr>
				<tr><td><code>type</code>, <code>purpose</code>, <code>status</code>, <code>location</code></td><td><?php esc_html_e( 'Only show these (use the slug from Properties → Property Types etc., comma separated).', 'wbw-property-manager' ); ?></td></tr>
				<tr><td><code>featured</code>, <code>verified</code></td><td><?php esc_html_e( '"yes" shows only featured / verified properties.', 'wbw-property-manager' ); ?></td></tr>
				<tr><td><code>orderby</code></td><td>newest, oldest, price_asc, price_desc, size, popular, featured, rand</td></tr>
				<tr><td><code>ids</code></td><td><?php esc_html_e( 'Exact property post IDs, e.g. ids="12,15".', 'wbw-property-manager' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'What you get', 'wbw-property-manager' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Property post type with types, purposes (Sale / Rent / Lease), statuses, locations and amenities', 'wbw-property-manager' ); ?></li>
				<li><?php esc_html_e( 'Price, bedrooms, bathrooms, size, land, floors, year built, parking, furnishing, facing, ownership', 'wbw-property-manager' ); ?></li>
				<li><?php esc_html_e( 'Gallery, floor plans, video, virtual tour and PDF brochure', 'wbw-property-manager' ); ?></li>
				<li><?php esc_html_e( 'Agent / owner contact with phone, WhatsApp and email', 'wbw-property-manager' ); ?></li>
				<li><?php esc_html_e( 'Automatic Property IDs (WBW-1001) that visitors can search', 'wbw-property-manager' ); ?></li>
				<li><?php esc_html_e( 'Featured and verified flags with a one-click star in the list', 'wbw-property-manager' ); ?></li>
				<li><?php esc_html_e( 'Bangladesh-ready: ৳ currency, katha / decimal / bigha units, Division → District → Area locations', 'wbw-property-manager' ); ?></li>
				<li><?php esc_html_e( 'Free key: duplicate, CSV import / export, automatic listing expiry', 'wbw-property-manager' ); ?></li>
				<li><?php esc_html_e( 'Developer API: wbw_pm_get_property(), wbw_pm_build_query() and filters for themes and add-ons', 'wbw-property-manager' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Works better with', 'wbw-property-manager' ); ?></h3>
			<p><?php esc_html_e( 'WBW Property Search and Filter (AJAX search), WBW Property Listings (grid, list, carousel, quick view) and WBW Property Details Pro (single-property layouts). All free on webbuilderwordpress.com.', 'wbw-property-manager' ); ?> <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial →', 'wbw-property-manager' ); ?></a></p>
		</div>
		<?php
	}

	/* ------------------------------------------------------------ CSV */

	public static function csv_columns() {
		$cols = array( 'title', 'description', 'excerpt', 'post_status', 'type', 'purpose', 'status', 'location', 'amenities', 'image_url' );
		foreach ( WBWPM_Data::fields() as $key => $f ) {
			if ( in_array( $f['type'], array( 'ids', 'media' ), true ) || 'views' === $key ) {
				continue;
			}
			$cols[] = $key;
		}
		return $cols;
	}

	private static function term_path( $term ) {
		$names = array( $term->name );
		foreach ( get_ancestors( $term->term_id, $term->taxonomy ) as $a ) {
			$t = get_term( $a, $term->taxonomy );
			if ( $t && ! is_wp_error( $t ) ) {
				array_unshift( $names, $t->name );
			}
		}
		return implode( ' > ', $names );
	}

	public static function export() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwpm_export' ) ) {
			wp_die( esc_html__( 'Not allowed', 'wbw-property-manager' ) );
		}
		if ( ! wbwpm_licensed() ) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=' . WBWPM_Data::POST_TYPE . '&wbwpm_msg=locked' ) );
			exit;
		}
		$cols = self::csv_columns();
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=properties-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- UTF-8 BOM so Excel reads ৳.
		fputcsv( $out, $cols );
		$ids = get_posts( array( 'post_type' => WBWPM_Data::POST_TYPE, 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'numberposts' => -1, 'fields' => 'ids' ) );
		foreach ( $ids as $id ) {
			$p   = get_post( $id );
			$row = array();
			foreach ( $cols as $c ) {
				switch ( $c ) {
					case 'title':
						$row[] = $p->post_title;
						break;
					case 'description':
						$row[] = $p->post_content;
						break;
					case 'excerpt':
						$row[] = $p->post_excerpt;
						break;
					case 'post_status':
						$row[] = $p->post_status;
						break;
					case 'type':
					case 'purpose':
					case 'status':
					case 'location':
					case 'amenities':
						$tax   = 'amenities' === $c ? 'wbw_property_amenity' : 'wbw_property_' . $c;
						$terms = get_the_terms( $id, $tax );
						$row[] = $terms && ! is_wp_error( $terms ) ? implode( '|', array_map( array( __CLASS__, 'term_path' ), $terms ) ) : '';
						break;
					case 'image_url':
						$row[] = (string) get_the_post_thumbnail_url( $id, 'full' );
						break;
					default:
						$row[] = get_post_meta( $id, '_wbw_' . $c, true );
				}
			}
			fputcsv( $out, $row );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	private static function terms_from_path( $value, $tax ) {
		$ids = array();
		foreach ( array_filter( array_map( 'trim', explode( '|', (string) $value ) ) ) as $path ) {
			$parent = 0;
			foreach ( array_filter( array_map( 'trim', explode( '>', $path ) ) ) as $name ) {
				$found = term_exists( $name, $tax, $parent );
				if ( ! $found ) {
					$found = wp_insert_term( $name, $tax, array( 'parent' => $parent ) );
				}
				if ( is_wp_error( $found ) ) {
					break;
				}
				$parent = (int) ( is_array( $found ) ? $found['term_id'] : $found );
			}
			if ( $parent ) {
				$ids[] = $parent;
			}
		}
		return $ids;
	}

	public static function import() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwpm_import' ) ) {
			wp_die( esc_html__( 'Not allowed', 'wbw-property-manager' ) );
		}
		if ( ! wbwpm_licensed() ) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=' . WBWPM_Data::POST_TYPE . '&wbwpm_msg=locked' ) );
			exit;
		}
		if ( empty( $_FILES['csv']['tmp_name'] ) || ! is_uploaded_file( $_FILES['csv']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_die( esc_html__( 'Please choose a CSV file.', 'wbw-property-manager' ) );
		}
		$name = sanitize_file_name( wp_unslash( $_FILES['csv']['name'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( 'csv' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
			wp_die( esc_html__( 'Only .csv files can be imported.', 'wbw-property-manager' ) );
		}
		$count = self::import_file( $_FILES['csv']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		wp_safe_redirect( add_query_arg( 'wbwpm_imported', $count, self::url( 'import' ) ) );
		exit;
	}

	/** Import a CSV file path. Returns the number of rows saved. */
	public static function import_file( $path ) {
		$fh = fopen( $path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! $fh ) {
			return 0;
		}
		$head = fgetcsv( $fh );
		if ( ! $head ) {
			return 0;
		}
		$head   = array_map( static function ( $h ) { return sanitize_key( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $h ) ); }, $head );
		$fields = WBWPM_Data::fields();
		$count  = 0;
		while ( ( $line = fgetcsv( $fh ) ) !== false ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
			if ( count( $line ) < 2 ) {
				continue;
			}
			$r     = array_combine( $head, array_pad( array_slice( $line, 0, count( $head ) ), count( $head ), '' ) );
			$title = sanitize_text_field( $r['title'] ?? '' );
			if ( '' === $title ) {
				continue;
			}
			$existing = 0;
			if ( ! empty( $r['code'] ) ) {
				$found    = get_posts( array( 'post_type' => WBWPM_Data::POST_TYPE, 'post_status' => 'any', 'fields' => 'ids', 'numberposts' => 1, 'meta_key' => '_wbw_code', 'meta_value' => sanitize_text_field( $r['code'] ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
				$existing = $found ? (int) $found[0] : 0;
			}
			$status = in_array( $r['post_status'] ?? '', array( 'publish', 'draft', 'pending', 'private' ), true ) ? $r['post_status'] : 'publish';
			$postarr = array(
				'post_type'    => WBWPM_Data::POST_TYPE,
				'post_title'   => $title,
				'post_content' => wp_kses_post( $r['description'] ?? '' ),
				'post_excerpt' => sanitize_textarea_field( $r['excerpt'] ?? '' ),
				'post_status'  => $status,
			);
			if ( $existing ) {
				$postarr['ID'] = $existing;
			}
			$id = $existing ? wp_update_post( $postarr ) : wp_insert_post( $postarr );
			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}
			foreach ( $fields as $key => $f ) {
				if ( isset( $r[ $key ] ) && ! in_array( $f['type'], array( 'ids', 'media' ), true ) ) {
					$v = WBWPM_Admin::sanitize( $r[ $key ], $f );
					if ( '' === $v ) {
						delete_post_meta( $id, '_wbw_' . $key );
					} else {
						update_post_meta( $id, '_wbw_' . $key, $v );
					}
				}
			}
			foreach ( array( 'type', 'purpose', 'status', 'location', 'amenities' ) as $c ) {
				if ( isset( $r[ $c ] ) && '' !== $r[ $c ] ) {
					$tax = 'amenities' === $c ? 'wbw_property_amenity' : 'wbw_property_' . $c;
					wp_set_object_terms( $id, self::terms_from_path( $r[ $c ], $tax ), $tax );
				}
			}
			if ( ! empty( $r['image_url'] ) && ! has_post_thumbnail( $id ) && wp_http_validate_url( $r['image_url'] ) ) {
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$att = media_sideload_image( esc_url_raw( $r['image_url'] ), $id, $title, 'id' );
				if ( ! is_wp_error( $att ) ) {
					set_post_thumbnail( $id, $att );
				}
			}
			WBWPM_Data::assign_code( $id, get_post( $id ) );
			++$count;
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return $count;
	}
}
