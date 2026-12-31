<?php
/**
 * Properties → Listings: layout defaults, card elements, colours and How to Use, with a live card preview.
 *
 * @package WBWPropertyListings
 */

defined( 'ABSPATH' ) || exit;

class WBWPL_Settings {

	const PAGE = 'wbwpl-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWPL_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		return post_type_exists( 'wbw_property' ) ? admin_url( 'edit.php?post_type=wbw_property&page=' . self::PAGE . ( $tab ? '#' . $tab : '' ) ) : admin_url( 'options-general.php?page=' . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Property Listings', 'wbw-property-listings' ), __( 'Listings', 'wbw-property-listings' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( __( 'WBW Property Listings', 'wbw-property-listings' ), __( 'Property Listings', 'wbw-property-listings' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-property-listings' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'wbwpl_group', WBWPL_Render::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWPL_Render::defaults();
		$hex = static function ( $v, $def ) {
			$c = sanitize_hex_color( (string) $v );
			return $c ? $c : $def;
		};
		return array(
			'layout'         => isset( WBWPL_Render::layouts()[ $in['layout'] ?? '' ] ) ? $in['layout'] : 'grid',
			'columns'        => max( 1, min( 4, (int) ( $in['columns'] ?? 3 ) ) ),
			'per_page'       => max( 1, min( 48, (int) ( $in['per_page'] ?? 9 ) ) ),
			'pagination'     => in_array( $in['pagination'] ?? '', array( 'numbers', 'loadmore', 'none' ), true ) ? $in['pagination'] : 'numbers',
			'sorting'        => empty( $in['sorting'] ) ? 0 : 1,
			'featured_first' => empty( $in['featured_first'] ) ? 0 : 1,
			'empty'          => sanitize_text_field( $in['empty'] ?? $d['empty'] ),
			'details_text'   => sanitize_text_field( $in['details_text'] ?? $d['details_text'] ),
			'elements'       => array_values( array_intersect( array_keys( WBWPL_Render::elements() ), (array) ( $in['elements'] ?? array() ) ) ),
			'accent'         => $hex( $in['accent'] ?? '', '' ),
			'price_color'    => $hex( $in['price_color'] ?? '', '' ),
			'card_bg'        => $hex( $in['card_bg'] ?? '', '#ffffff' ),
			'text_color'     => $hex( $in['text_color'] ?? '', '#1f2933' ),
			'btn_bg'         => $hex( $in['btn_bg'] ?? '', '' ),
			'btn_text'       => $hex( $in['btn_text'] ?? '', '#ffffff' ),
			'badge_bg'       => $hex( $in['badge_bg'] ?? '', '#f0b429' ),
			'radius'         => max( 0, min( 32, (int) ( $in['radius'] ?? 14 ) ) ),
			'ratio'          => in_array( $in['ratio'] ?? '', array( '4/3', '3/2', '16/9', '1/1', '3/4' ), true ) ? $in['ratio'] : '4/3',
			'hover'          => in_array( $in['hover'] ?? '', array( 'lift', 'zoom', 'none' ), true ) ? $in['hover'] : 'lift',
			'shadow'         => in_array( $in['shadow'] ?? '', array( 'none', 'soft', 'strong' ), true ) ? $in['shadow'] : 'soft',
			'gap'            => max( 0, min( 60, (int) ( $in['gap'] ?? 24 ) ) ),
			'title_size'     => max( 12, min( 30, (int) ( $in['title_size'] ?? 17 ) ) ),
			'new_days'       => max( 0, min( 90, (int) ( $in['new_days'] ?? 14 ) ) ),
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWPL_URL . 'assets/wbwre-admin.css', array(), WBWPL_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		WBWPL_Render::register_assets();
		wp_enqueue_style( 'wbwpl' );
		wp_enqueue_script( 'wbwre-tabs', WBWPL_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWPL_VERSION, true );
		wp_enqueue_script( 'wbwpl-admin', WBWPL_URL . 'assets/admin.js', array( 'jquery', 'wbwre-tabs' ), WBWPL_VERSION, true );
	}

	private static function color( $key, $label, $o, $help = '' ) {
		echo '<tr><th><label>' . esc_html( $label ) . '</label></th><td><input type="text" class="wbwre-color" data-var="' . esc_attr( $key ) . '" name="' . esc_attr( WBWPL_Render::OPTION ) . '[' . esc_attr( $key ) . ']" value="' . esc_attr( $o[ $key ] ) . '">';
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o   = WBWPL_Render::options();
		$n   = WBWPL_Render::OPTION;
		$lic = wbwpl_licensed();
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Property Listings', 'wbw-property-listings' ), __( 'Beautiful property cards in grid, list, masonry, carousel, featured and compact layouts – with quick view and AJAX load more.', 'wbw-property-listings' ), WBWPL_VERSION, WBWPL_SLUG, $lic );
		} else {
			echo '<h1>' . esc_html__( 'WBW Property Listings', 'wbw-property-listings' ) . '</h1><div class="notice notice-error inline"><p>' . esc_html__( 'Please install and activate the free WBW Property Manager plugin. WBW Property Listings shows the properties you add there.', 'wbw-property-listings' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-listings' ) . '</a></p></div>';
		}
		if ( ! $lic ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Without the free key your properties show in the Grid layout with page numbers. Activate the key to switch on the List, Masonry, Carousel, Featured and Compact layouts, quick view, AJAX load more and instant sorting.', 'wbw-property-listings' ) . '</p></div>';
		}
		$lock = $lic ? '' : '<span class="wbwre-lock">' . esc_html__( 'free key', 'wbw-property-listings' ) . '</span>';
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#layout" class="is-active"><?php esc_html_e( 'Layout', 'wbw-property-listings' ); ?></a>
			<a href="#card"><?php esc_html_e( 'Card', 'wbw-property-listings' ); ?></a>
			<a href="#design"><?php esc_html_e( 'Colours & Style', 'wbw-property-listings' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-listings' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<div class="wbwre-cols">
		<form method="post" action="options.php" id="wbwpl-form">
			<?php settings_fields( 'wbwpl_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="layout">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Default layout', 'wbw-property-listings' ); ?></th><td>
						<select name="<?php echo esc_attr( $n ); ?>[layout]"><?php foreach ( WBWPL_Render::layouts() as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '" ' . selected( $o['layout'], $k, false ) . '>' . esc_html( $l ) . ( 'grid' !== $k && ! $lic ? ' 🔒' : '' ) . '</option>'; } ?></select> <?php echo $lock; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<p class="description"><?php esc_html_e( 'Any shortcode or block can choose its own layout, e.g. [wbw_property_list layout="carousel"].', 'wbw-property-listings' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Columns & count', 'wbw-property-listings' ); ?></th><td>
						<label><?php esc_html_e( 'Columns', 'wbw-property-listings' ); ?> <input type="number" min="1" max="4" class="small-text" name="<?php echo esc_attr( $n ); ?>[columns]" value="<?php echo esc_attr( $o['columns'] ); ?>"></label> &nbsp;
						<label><?php esc_html_e( 'Per page', 'wbw-property-listings' ); ?> <input type="number" min="1" max="48" class="small-text" name="<?php echo esc_attr( $n ); ?>[per_page]" value="<?php echo esc_attr( $o['per_page'] ); ?>"></label></td></tr>
					<tr><th><?php esc_html_e( 'Pagination', 'wbw-property-listings' ); ?></th><td>
						<select name="<?php echo esc_attr( $n ); ?>[pagination]"><option value="numbers" <?php selected( $o['pagination'], 'numbers' ); ?>><?php esc_html_e( 'Page numbers', 'wbw-property-listings' ); ?></option><option value="loadmore" <?php selected( $o['pagination'], 'loadmore' ); ?>><?php echo esc_html__( 'Load more button', 'wbw-property-listings' ) . ( $lic ? '' : ' 🔒' ); ?></option><option value="none" <?php selected( $o['pagination'], 'none' ); ?>><?php esc_html_e( 'None', 'wbw-property-listings' ); ?></option></select></td></tr>
					<tr><th><?php esc_html_e( 'Sorting', 'wbw-property-listings' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[sorting]" value="1" <?php checked( $o['sorting'], 1 ); ?>> <?php esc_html_e( 'Show the result count and "Sort by" menu above the properties', 'wbw-property-listings' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[featured_first]" value="1" <?php checked( $o['featured_first'], 1 ); ?>> <?php esc_html_e( 'Show featured properties first', 'wbw-property-listings' ); ?></label></td></tr>
					<tr><th><label for="wbwpl_empty"><?php esc_html_e( 'No results message', 'wbw-property-listings' ); ?></label></th><td><input id="wbwpl_empty" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[empty]" value="<?php echo esc_attr( $o['empty'] ); ?>"></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="card">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Show on each card', 'wbw-property-listings' ); ?></th><td><div class="wbwre-checks">
						<?php foreach ( WBWPL_Render::elements() as $k => $l ) : ?>
							<label><input type="checkbox" class="wbwpl-el" data-el="<?php echo esc_attr( $k ); ?>" name="<?php echo esc_attr( $n ); ?>[elements][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $o['elements'], true ) ); ?>> <?php echo esc_html( $l ); ?><?php echo 'quickview' === $k && ! $lic ? ' 🔒' : ''; ?></label>
						<?php endforeach; ?>
					</div><p class="description"><?php esc_html_e( 'WhatsApp, call and agent use the contact details of each property (Agent / Contact tab).', 'wbw-property-listings' ); ?></p></td></tr>
					<tr><th><label for="wbwpl_dt"><?php esc_html_e( 'Button text', 'wbw-property-listings' ); ?></label></th><td><input id="wbwpl_dt" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[details_text]" value="<?php echo esc_attr( $o['details_text'] ); ?>"></td></tr>
					<tr><th><label for="wbwpl_new"><?php esc_html_e( '"New" badge', 'wbw-property-listings' ); ?></label></th><td><input id="wbwpl_new" type="number" min="0" max="90" class="small-text" name="<?php echo esc_attr( $n ); ?>[new_days]" value="<?php echo esc_attr( $o['new_days'] ); ?>"> <?php esc_html_e( 'days after publishing (0 = never)', 'wbw-property-listings' ); ?></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="design">
				<table class="form-table" role="presentation">
					<?php
					self::color( 'accent', __( 'Accent colour', 'wbw-property-listings' ), $o, __( 'Empty = the accent colour from Properties → Settings.', 'wbw-property-listings' ) );
					self::color( 'price_color', __( 'Price colour', 'wbw-property-listings' ), $o );
					self::color( 'btn_bg', __( 'Button colour', 'wbw-property-listings' ), $o );
					self::color( 'btn_text', __( 'Button text colour', 'wbw-property-listings' ), $o );
					self::color( 'badge_bg', __( 'Featured badge colour', 'wbw-property-listings' ), $o );
					self::color( 'card_bg', __( 'Card background', 'wbw-property-listings' ), $o );
					self::color( 'text_color', __( 'Text colour', 'wbw-property-listings' ), $o );
					?>
					<tr><th><?php esc_html_e( 'Corners', 'wbw-property-listings' ); ?></th><td><input type="range" min="0" max="32" data-var="radius" name="<?php echo esc_attr( $n ); ?>[radius]" value="<?php echo esc_attr( $o['radius'] ); ?>"> <output><?php echo (int) $o['radius']; ?></output>px</td></tr>
					<tr><th><?php esc_html_e( 'Space between cards', 'wbw-property-listings' ); ?></th><td><input type="range" min="0" max="60" data-var="gap" name="<?php echo esc_attr( $n ); ?>[gap]" value="<?php echo esc_attr( $o['gap'] ); ?>"> <output><?php echo (int) $o['gap']; ?></output>px</td></tr>
					<tr><th><?php esc_html_e( 'Title size', 'wbw-property-listings' ); ?></th><td><input type="range" min="12" max="30" data-var="title_size" name="<?php echo esc_attr( $n ); ?>[title_size]" value="<?php echo esc_attr( $o['title_size'] ); ?>"> <output><?php echo (int) $o['title_size']; ?></output>px</td></tr>
					<tr><th><?php esc_html_e( 'Image shape', 'wbw-property-listings' ); ?></th><td><select data-var="ratio" name="<?php echo esc_attr( $n ); ?>[ratio]"><?php foreach ( array( '4/3' => '4:3', '3/2' => '3:2', '16/9' => '16:9 (wide)', '1/1' => '1:1 (square)', '3/4' => '3:4 (tall)' ) as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '" ' . selected( $o['ratio'], $k, false ) . '>' . esc_html( $l ) . '</option>'; } ?></select></td></tr>
					<tr><th><?php esc_html_e( 'Shadow', 'wbw-property-listings' ); ?></th><td><select data-var="shadow" name="<?php echo esc_attr( $n ); ?>[shadow]"><option value="none" <?php selected( $o['shadow'], 'none' ); ?>><?php esc_html_e( 'None', 'wbw-property-listings' ); ?></option><option value="soft" <?php selected( $o['shadow'], 'soft' ); ?>><?php esc_html_e( 'Soft', 'wbw-property-listings' ); ?></option><option value="strong" <?php selected( $o['shadow'], 'strong' ); ?>><?php esc_html_e( 'Strong', 'wbw-property-listings' ); ?></option></select></td></tr>
					<tr><th><?php esc_html_e( 'Hover effect', 'wbw-property-listings' ); ?></th><td><select data-var="hover" name="<?php echo esc_attr( $n ); ?>[hover]"><option value="lift" <?php selected( $o['hover'], 'lift' ); ?>><?php esc_html_e( 'Lift + image zoom', 'wbw-property-listings' ); ?></option><option value="zoom" <?php selected( $o['hover'], 'zoom' ); ?>><?php esc_html_e( 'Image zoom', 'wbw-property-listings' ); ?></option><option value="none" <?php selected( $o['hover'], 'none' ); ?>><?php esc_html_e( 'None', 'wbw-property-listings' ); ?></option></select></td></tr>
				</table>
				<p><button type="button" class="button" id="wbwpl-reset-colors"><?php esc_html_e( 'Reset colours', 'wbw-property-listings' ); ?></button></p>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-property-listings' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<aside class="wbwre-preview" data-preview>
			<h3><?php esc_html_e( 'Live preview', 'wbw-property-listings' ); ?></h3>
			<?php echo self::preview(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</aside>
		</div>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function preview() {
		if ( ! function_exists( 'wbw_pm_get_property' ) ) {
			return '<p>' . esc_html__( 'Activate WBW Property Manager to see a preview.', 'wbw-property-listings' ) . '</p>';
		}
		$ids = get_posts( array( 'post_type' => 'wbw_property', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_thumbnail_id' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( ! $ids ) {
			$ids = get_posts( array( 'post_type' => 'wbw_property', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );
		}
		if ( ! $ids ) {
			return '<p>' . esc_html__( 'Publish a property to see your card here.', 'wbw-property-listings' ) . '</p>';
		}
		$o = WBWPL_Render::options();
		WBWPL_Render::$force_all = true;
		$card = WBWPL_Render::card( $ids[0], array( 'layout' => 'grid' ) );
		WBWPL_Render::$force_all = false;
		return '<div class="wbw-pl wbw-pl-layout-grid wbw-pl-hover-' . esc_attr( $o['hover'] ) . '" id="wbwpl-live" style="--wbw-pl-cols:1;max-width:380px" data-elements="' . esc_attr( implode( ',', $o['elements'] ) ) . '"><div class="wbw-pl-items">' . $card . '</div></div>';
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Add properties', 'wbw-property-listings' ); ?></h4><p><?php esc_html_e( 'Add them in Properties → Add Property (WBW Property Manager).', 'wbw-property-listings' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Design your card', 'wbw-property-listings' ); ?></h4><p><?php esc_html_e( 'Card and Colours tabs – the live preview updates as you click.', 'wbw-property-listings' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Place the listings', 'wbw-property-listings' ); ?></h4><p><?php esc_html_e( 'Add the "WBW Property List" block, or paste a shortcode on any page.', 'wbw-property-listings' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcode examples', 'wbw-property-listings' ); ?></h3>
			<div class="wbwre-sc">[wbw_property_list]
[wbw_property_list layout="grid" columns="3"]
[wbw_property_list layout="list" per_page="5"]
[wbw_property_list featured="yes" layout="carousel" columns="3" title="Featured properties"]
[wbw_property_list layout="featured" purpose="for-sale" location="gulshan"]
[wbw_property_list layout="compact" per_page="6" pagination="none" orderby="newest"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Option', 'wbw-property-listings' ); ?></th><th><?php esc_html_e( 'Values', 'wbw-property-listings' ); ?></th></tr>
				<tr><td><code>layout</code></td><td>grid, list, masonry, carousel, featured, compact</td></tr>
				<tr><td><code>columns</code> / <code>per_page</code></td><td>1–4 / 1–48</td></tr>
				<tr><td><code>pagination</code></td><td>numbers, loadmore, none</td></tr>
				<tr><td><code>sorting</code></td><td>yes, no</td></tr>
				<tr><td><code>orderby</code></td><td>featured, newest, oldest, price_asc, price_desc, size, popular, rand</td></tr>
				<tr><td><code>type</code>, <code>purpose</code>, <code>status</code>, <code>location</code>, <code>amenities</code></td><td><?php esc_html_e( 'Slugs, comma separated (e.g. purpose="for-rent")', 'wbw-property-listings' ); ?></td></tr>
				<tr><td><code>featured</code>, <code>verified</code></td><td>yes</td></tr>
				<tr><td><code>ids</code>, <code>exclude</code>, <code>title</code></td><td><?php esc_html_e( 'Exact IDs to show / hide, and a heading', 'wbw-property-listings' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'What you get', 'wbw-property-listings' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( '6 layouts: grid, list, masonry, carousel, featured and compact', 'wbw-property-listings' ); ?></li>
				<li><?php esc_html_e( 'Cards with price, location, beds, baths, area, type and Property ID', 'wbw-property-listings' ); ?></li>
				<li><?php esc_html_e( 'Featured, Verified and New badges; Sold / Rented overlay; photo count', 'wbw-property-listings' ); ?></li>
				<li><?php esc_html_e( 'WhatsApp, call and share buttons on every card', 'wbw-property-listings' ); ?></li>
				<li><?php esc_html_e( 'Quick view popup with photos and key facts', 'wbw-property-listings' ); ?></li>
				<li><?php esc_html_e( 'AJAX page numbers, load more button and instant sorting', 'wbw-property-listings' ); ?></li>
				<li><?php esc_html_e( 'Your colours, corners, shadow, image shape and hover effect', 'wbw-property-listings' ); ?></li>
				<li><?php esc_html_e( 'Lazy-loaded images, responsive on every screen, keyboard accessible', 'wbw-property-listings' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-property-listings-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-property-listings' ); ?></a></p>
		</div>
		<?php
	}
}
