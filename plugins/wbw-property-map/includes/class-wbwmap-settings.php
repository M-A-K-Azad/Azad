<?php
/**
 * Properties → Map: map style, start position, markers, near me, property page map and How to Use.
 *
 * @package WBWPropertyMap
 */

defined( 'ABSPATH' ) || exit;

class WBWMAP_Settings {

	const PAGE = 'wbwmap-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 23 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWMAP_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Property Map', 'wbw-property-map' ), __( 'Map', 'wbw-property-map' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( __( 'WBW Property Map', 'wbw-property-map' ), __( 'Property Map', 'wbw-property-map' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-property-map' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'wbwmap_group', WBWMAP_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWMAP_Core::defaults();
		$c   = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$lat = (float) ( $in['lat'] ?? $d['lat'] );
		$lng = (float) ( $in['lng'] ?? $d['lng'] );
		return array(
			'tiles'         => in_array( $in['tiles'] ?? '', array( 'voyager', 'light', 'osm', 'mapbox' ), true ) ? $in['tiles'] : 'osm',
			'mapbox_token'  => preg_replace( '/[^A-Za-z0-9._\-]/', '', (string) ( $in['mapbox_token'] ?? '' ) ),
			'mapbox_style'  => preg_replace( '#[^A-Za-z0-9_\-/]#', '', (string) ( $in['mapbox_style'] ?? $d['mapbox_style'] ) ),
			'lat'           => (string) ( abs( $lat ) <= 90 ? $lat : $d['lat'] ),
			'lng'           => (string) ( abs( $lng ) <= 180 ? $lng : $d['lng'] ),
			'zoom'          => max( 2, min( 18, (int) ( $in['zoom'] ?? 12 ) ) ),
			'height'        => max( 260, min( 1000, (int) ( $in['height'] ?? 560 ) ) ),
			'layout'        => in_array( $in['layout'] ?? '', array( 'split', 'map' ), true ) ? $in['layout'] : 'split',
			'marker'        => in_array( $in['marker'] ?? '', array( 'price', 'pin' ), true ) ? $in['marker'] : 'price',
			'cluster'       => empty( $in['cluster'] ) ? 0 : 1,
			'max'           => max( 10, min( 1000, (int) ( $in['max'] ?? 300 ) ) ),
			'search_area'   => empty( $in['search_area'] ) ? 0 : 1,
			'near_me'       => empty( $in['near_me'] ) ? 0 : 1,
			'radius'        => max( 1, min( 50, (int) ( $in['radius'] ?? 5 ) ) ),
			'scroll_zoom'   => empty( $in['scroll_zoom'] ) ? 0 : 1,
			'on_details'    => empty( $in['on_details'] ) ? 0 : 1,
			'nearby_radius' => max( 1, min( 50, (int) ( $in['nearby_radius'] ?? 3 ) ) ),
			'nearby_count'  => max( 1, min( 50, (int) ( $in['nearby_count'] ?? 12 ) ) ),
			'accent'        => $c ? $c : '',
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWMAP_URL . 'assets/wbwre-admin.css', array(), WBWMAP_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWMAP_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWMAP_VERSION, true );
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o   = WBWMAP_Core::options();
		$n   = WBWMAP_Core::OPTION;
		$lic = wbwmap_licensed();
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Property Map', 'wbw-property-map' ), __( 'Show your properties on an interactive map with prices on the markers, a map + list view and "near me" search.', 'wbw-property-map' ), WBWMAP_VERSION, WBWMAP_SLUG, $lic );
		} else {
			echo '<h1>' . esc_html__( 'WBW Property Map', 'wbw-property-map' ) . '</h1><div class="notice notice-error inline"><p>' . esc_html__( 'Please install and activate the free WBW Property Manager plugin. The map shows the properties you add there.', 'wbw-property-map' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-map' ) . '</a></p></div>';
		}
		global $wpdb;
		$total   = (int) ( wp_count_posts( 'wbw_property' )->publish ?? 0 );
		$located = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s AND m.meta_value <> '' WHERE p.post_type = %s AND p.post_status = 'publish'", '_wbw_lat', 'wbw_property' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $total && $located < $total ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html( sprintf( /* translators: 1: located, 2: total */ __( '%1$d of %2$d published properties have a map location. Add latitude and longitude in each property\'s Location tab so it appears on the map.', 'wbw-property-map' ), $located, $total ) ) . '</p></div>';
		}
		$sel = static function ( $name, $value, $options ) use ( $n ) {
			$h = '<select name="' . esc_attr( $n . '[' . $name . ']' ) . '">';
			foreach ( $options as $k => $l ) {
				$h .= '<option value="' . esc_attr( $k ) . '" ' . selected( (string) $value, (string) $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
			return $h . '</select>';
		};
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#map" class="is-active"><?php esc_html_e( 'Map', 'wbw-property-map' ); ?></a>
			<a href="#features"><?php esc_html_e( 'Markers & Search', 'wbw-property-map' ); ?></a>
			<a href="#property"><?php esc_html_e( 'Property page', 'wbw-property-map' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-map' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwmap_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="map">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Map style', 'wbw-property-map' ); ?></th><td><?php echo $sel( 'tiles', $o['tiles'], array( 'osm' => __( 'OpenStreetMap standard – free', 'wbw-property-map' ), 'voyager' => __( 'Colourful (CARTO Voyager) – free for non-commercial sites', 'wbw-property-map' ), 'light' => __( 'Light grey (CARTO Positron) – free for non-commercial sites', 'wbw-property-map' ), 'mapbox' => __( 'Mapbox (needs your access token)', 'wbw-property-map' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<p class="description"><?php esc_html_e( 'OpenStreetMap needs no account or API key and suits normal website traffic. CARTO styles are free for non-commercial sites; for a busy business site, use Mapbox (it has a free monthly allowance). Map data © OpenStreetMap contributors is credited on the map.', 'wbw-property-map' ); ?></p></td></tr>
					<tr><th><label for="wbwmap_tok"><?php esc_html_e( 'Mapbox access token', 'wbw-property-map' ); ?></label></th><td><input id="wbwmap_tok" type="text" class="large-text code" name="<?php echo esc_attr( $n ); ?>[mapbox_token]" value="<?php echo esc_attr( $o['mapbox_token'] ); ?>" autocomplete="off"><p class="description"><?php esc_html_e( 'Only for the Mapbox style. Use a public token (starts with pk.) limited to your website address in your Mapbox account.', 'wbw-property-map' ); ?></p></td></tr>
					<tr><th><label for="wbwmap_sty"><?php esc_html_e( 'Mapbox style', 'wbw-property-map' ); ?></label></th><td><input id="wbwmap_sty" type="text" class="regular-text code" name="<?php echo esc_attr( $n ); ?>[mapbox_style]" value="<?php echo esc_attr( $o['mapbox_style'] ); ?>"><p class="description">mapbox/streets-v12, mapbox/light-v11, mapbox/satellite-streets-v12 …</p></td></tr>
					<tr><th><?php esc_html_e( 'Start position', 'wbw-property-map' ); ?></th><td>
						<label><?php esc_html_e( 'Latitude', 'wbw-property-map' ); ?> <input type="text" class="small-text" style="width:110px" name="<?php echo esc_attr( $n ); ?>[lat]" value="<?php echo esc_attr( $o['lat'] ); ?>"></label>
						<label><?php esc_html_e( 'Longitude', 'wbw-property-map' ); ?> <input type="text" class="small-text" style="width:110px" name="<?php echo esc_attr( $n ); ?>[lng]" value="<?php echo esc_attr( $o['lng'] ); ?>"></label>
						<label><?php esc_html_e( 'Zoom', 'wbw-property-map' ); ?> <input type="number" min="2" max="18" class="small-text" name="<?php echo esc_attr( $n ); ?>[zoom]" value="<?php echo esc_attr( $o['zoom'] ); ?>"></label>
						<p class="description"><?php esc_html_e( 'Used when no property has a location yet. Otherwise the map zooms to fit your properties.', 'wbw-property-map' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Default layout', 'wbw-property-map' ); ?></th><td><?php echo $sel( 'layout', $o['layout'], array( 'split' => __( 'List + map side by side (Map / List switch on phones)', 'wbw-property-map' ), 'map' => __( 'Map only', 'wbw-property-map' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
					<tr><th><?php esc_html_e( 'Height', 'wbw-property-map' ); ?></th><td><input type="number" min="260" max="1000" class="small-text" name="<?php echo esc_attr( $n ); ?>[height]" value="<?php echo esc_attr( $o['height'] ); ?>"> px</td></tr>
					<tr><th><?php esc_html_e( 'Mouse wheel', 'wbw-property-map' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[scroll_zoom]" value="1" <?php checked( $o['scroll_zoom'], 1 ); ?>> <?php esc_html_e( 'Zoom with the mouse wheel straight away (otherwise after the first click, so the page scrolls normally)', 'wbw-property-map' ); ?></label></td></tr>
					<tr><th><?php esc_html_e( 'Accent colour', 'wbw-property-map' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"><p class="description"><?php esc_html_e( 'Featured markers, clusters and prices. Empty = the accent colour from Properties → Settings.', 'wbw-property-map' ); ?></p></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="features">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Markers', 'wbw-property-map' ); ?></th><td><?php echo $sel( 'marker', $o['marker'], array( 'price' => __( 'Price tags (e.g. ৳1.2 Cr, 45 L, $250K)', 'wbw-property-map' ), 'pin' => __( 'Coloured pins', 'wbw-property-map' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php esc_html_e( 'Featured properties get the accent colour.', 'wbw-property-map' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Options', 'wbw-property-map' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[cluster]" value="1" <?php checked( $o['cluster'], 1 ); ?>> <?php esc_html_e( 'Group nearby markers into numbered circles', 'wbw-property-map' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[search_area]" value="1" <?php checked( $o['search_area'], 1 ); ?>> <?php esc_html_e( 'Show a "Search this area" button after visitors move the map', 'wbw-property-map' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[near_me]" value="1" <?php checked( $o['near_me'], 1 ); ?>> <?php esc_html_e( 'Show a "Near me" button (uses the visitor\'s location only in their browser, after they allow it)', 'wbw-property-map' ); ?></label>
					</td></tr>
					<tr><th><?php esc_html_e( '"Near me" distance', 'wbw-property-map' ); ?></th><td><input type="number" min="1" max="50" class="small-text" name="<?php echo esc_attr( $n ); ?>[radius]" value="<?php echo esc_attr( $o['radius'] ); ?>"> km</td></tr>
					<tr><th><?php esc_html_e( 'Most markers at once', 'wbw-property-map' ); ?></th><td><input type="number" min="10" max="1000" class="small-text" name="<?php echo esc_attr( $n ); ?>[max]" value="<?php echo esc_attr( $o['max'] ); ?>"><p class="description"><?php esc_html_e( 'Keeps the map fast. Visitors zoom in and use "Search this area" to see the rest.', 'wbw-property-map' ); ?></p></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="property">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Nearby map', 'wbw-property-map' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[on_details]" value="1" <?php checked( $o['on_details'], 1 ); ?>> <?php esc_html_e( 'On each property page, show an interactive map with this property and the properties around it', 'wbw-property-map' ); ?></label><p class="description"><?php esc_html_e( 'With WBW Property Details Pro it replaces the small location map in the Location section.', 'wbw-property-map' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Nearby within', 'wbw-property-map' ); ?></th><td><input type="number" min="1" max="50" class="small-text" name="<?php echo esc_attr( $n ); ?>[nearby_radius]" value="<?php echo esc_attr( $o['nearby_radius'] ); ?>"> km &nbsp; <label><?php esc_html_e( 'show up to', 'wbw-property-map' ); ?> <input type="number" min="1" max="50" class="small-text" name="<?php echo esc_attr( $n ); ?>[nearby_count]" value="<?php echo esc_attr( $o['nearby_count'] ); ?>"> <?php esc_html_e( 'properties', 'wbw-property-map' ); ?></label></td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-property-map' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Add locations', 'wbw-property-map' ); ?></h4><p><?php esc_html_e( 'Edit a property → Location tab: fill Latitude and Longitude (right-click a spot in Google Maps to copy them).', 'wbw-property-map' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Add the map', 'wbw-property-map' ); ?></h4><p><?php esc_html_e( 'Pages → Add New → add the "WBW Property Map" block, or paste [wbw_property_map].', 'wbw-property-map' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Combine with Search', 'wbw-property-map' ); ?></h4><p><?php esc_html_e( 'Put the map on your search results page: it follows the filters visitors choose.', 'wbw-property-map' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcode examples', 'wbw-property-map' ); ?></h3>
			<div class="wbwre-sc">[wbw_property_map]
[wbw_property_map layout="map" height="420"]
[wbw_property_map purpose="for-rent" location="gulshan"]
[wbw_property_map featured="yes" near_me="no" title="Featured homes on the map"]
[wbw_property_map near="123" radius="2"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Option', 'wbw-property-map' ); ?></th><th><?php esc_html_e( 'Values', 'wbw-property-map' ); ?></th></tr>
				<tr><td><code>layout</code></td><td><?php esc_html_e( 'split (list + map) or map', 'wbw-property-map' ); ?></td></tr>
				<tr><td><code>height</code></td><td><?php esc_html_e( 'Map height in pixels', 'wbw-property-map' ); ?></td></tr>
				<tr><td><code>purpose</code>, <code>type</code>, <code>status</code>, <code>location</code></td><td><?php esc_html_e( 'Term slugs, e.g. for-sale, apartment, available, gulshan', 'wbw-property-map' ); ?></td></tr>
				<tr><td><code>featured</code>, <code>verified</code></td><td><?php esc_html_e( 'yes = only featured / verified properties', 'wbw-property-map' ); ?></td></tr>
				<tr><td><code>near</code>, <code>radius</code></td><td><?php esc_html_e( 'A property ID and km: show the properties around it', 'wbw-property-map' ); ?></td></tr>
				<tr><td><code>lat</code>, <code>lng</code>, <code>zoom</code></td><td><?php esc_html_e( 'Start position for this map', 'wbw-property-map' ); ?></td></tr>
				<tr><td><code>near_me</code>, <code>search_area</code></td><td><?php esc_html_e( 'yes or no – override the settings for this map', 'wbw-property-map' ); ?></td></tr>
				<tr><td><code>filters</code></td><td><?php esc_html_e( 'url (default) = follow search filters in the page address, none = ignore them', 'wbw-property-map' ); ?></td></tr>
				<tr><td><code>title</code></td><td><?php esc_html_e( 'A heading above the map', 'wbw-property-map' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'What you get', 'wbw-property-map' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Price tags on the map, featured properties highlighted', 'wbw-property-map' ); ?></li>
				<li><?php esc_html_e( 'Numbered clusters for busy areas', 'wbw-property-map' ); ?></li>
				<li><?php esc_html_e( 'List + map view; hover a card to find its marker', 'wbw-property-map' ); ?></li>
				<li><?php esc_html_e( '"Search this area" after moving the map', 'wbw-property-map' ); ?></li>
				<li><?php esc_html_e( '"Near me" with distance in km', 'wbw-property-map' ); ?></li>
				<li><?php esc_html_e( 'Nearby properties map on every property page', 'wbw-property-map' ); ?></li>
				<li><?php esc_html_e( 'Follows WBW Property Search filters', 'wbw-property-map' ); ?></li>
				<li><?php esc_html_e( 'Free OpenStreetMap / CARTO maps – no API key – or Mapbox', 'wbw-property-map' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-property-map-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-property-map' ); ?></a></p>
		</div>
		<?php
	}
}
