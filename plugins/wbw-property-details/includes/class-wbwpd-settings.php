<?php
/**
 * Properties → Details Page: layout, sections (drag to reorder), contact form, colours and How to Use.
 *
 * @package WBWPropertyDetails
 */

defined( 'ABSPATH' ) || exit;

class WBWPD_Settings {

	const PAGE = 'wbwpd-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWPD_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Property Details Pro', 'wbw-property-details' ), __( 'Details Page', 'wbw-property-details' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( __( 'WBW Property Details Pro', 'wbw-property-details' ), __( 'Property Details', 'wbw-property-details' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-property-details' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'wbwpd_group', WBWPD_Render::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$d     = WBWPD_Render::defaults();
		$keys  = array_keys( WBWPD_Render::sections() );
		$order = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['order'] ?? array() ) ), $keys ) );
		$hex   = static function ( $v, $def ) {
			$c = sanitize_hex_color( (string) $v );
			return $c ? $c : $def;
		};
		return array(
			'layout'        => isset( WBWPD_Render::layouts()[ $in['layout'] ?? '' ] ) ? $in['layout'] : 'two-column',
			'order'         => $order ? array_values( array_unique( array_merge( $order, $keys ) ) ) : $d['order'],
			'enabled'       => array_values( array_intersect( $keys, (array) ( $in['enabled'] ?? array() ) ) ),
			'show_title'    => empty( $in['show_title'] ) ? 0 : 1,
			'sticky'        => empty( $in['sticky'] ) ? 0 : 1,
			'form'          => empty( $in['form'] ) ? 0 : 1,
			'form_to'       => in_array( $in['form_to'] ?? '', array( 'agent', 'admin', 'both' ), true ) ? $in['form_to'] : 'agent',
			'form_success'  => sanitize_text_field( $in['form_success'] ?? $d['form_success'] ),
			'share'         => empty( $in['share'] ) ? 0 : 1,
			'print'         => empty( $in['print'] ) ? 0 : 1,
			'similar_by'    => in_array( $in['similar_by'] ?? '', array( 'type', 'location' ), true ) ? $in['similar_by'] : 'type',
			'similar_num'   => max( 1, min( 8, (int) ( $in['similar_num'] ?? 3 ) ) ),
			'map_zoom'      => max( 10, min( 18, (int) ( $in['map_zoom'] ?? 15 ) ) ),
			'desc_collapse' => empty( $in['desc_collapse'] ) ? 0 : 1,
			'accent'        => $hex( $in['accent'] ?? '', '' ),
			'heading_color' => $hex( $in['heading_color'] ?? '', '#102a43' ),
			'radius'        => max( 0, min( 30, (int) ( $in['radius'] ?? 14 ) ) ),
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWPD_URL . 'assets/wbwre-admin.css', array(), WBWPD_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWPD_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery', 'jquery-ui-sortable' ), WBWPD_VERSION, true );
	}

	private static function sample_url() {
		$ids = get_posts( array( 'post_type' => 'wbw_property', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );
		return $ids ? get_permalink( $ids[0] ) : '';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = WBWPD_Render::options();
		$n    = WBWPD_Render::OPTION;
		$lic  = wbwpd_licensed();
		$secs = WBWPD_Render::sections();
		$lock = '<span class="wbwre-lock">' . esc_html__( 'free key', 'wbw-property-details' ) . '</span>';
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Property Details Pro', 'wbw-property-details' ), __( 'A complete property page: photo gallery with lightbox, key facts, details, amenities, video, 360° tour, floor plans, map, agent card with enquiry form and similar properties.', 'wbw-property-details' ), WBWPD_VERSION, WBWPD_SLUG, $lic );
		} else {
			echo '<h1>' . esc_html__( 'WBW Property Details Pro', 'wbw-property-details' ) . '</h1><div class="notice notice-error inline"><p>' . esc_html__( 'Please install and activate the free WBW Property Manager plugin. Details Pro designs the pages of the properties you add there.', 'wbw-property-details' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-details' ) . '</a></p></div>';
		}
		if ( ! $lic ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Without the free key your property pages use the Minimal layout with photo, key facts, description, details, amenities, map and call / WhatsApp buttons. Activate the key for all 5 layouts, the photo lightbox, video, 360° tour, floor plans, nearby places, the enquiry form and similar properties.', 'wbw-property-details' ) . '</p></div>';
		}
		$sample = self::sample_url();
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#layout" class="is-active"><?php esc_html_e( 'Layout', 'wbw-property-details' ); ?></a>
			<a href="#sections"><?php esc_html_e( 'Sections', 'wbw-property-details' ); ?></a>
			<a href="#contact"><?php esc_html_e( 'Contact & Tools', 'wbw-property-details' ); ?></a>
			<a href="#design"><?php esc_html_e( 'Colours', 'wbw-property-details' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-details' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwpd_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="layout">
				<div class="wbwpd-layouts">
					<?php foreach ( WBWPD_Render::layouts() as $k => $l ) : ?>
						<label class="wbwpd-layout">
							<input type="radio" name="<?php echo esc_attr( $n ); ?>[layout]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $o['layout'], $k ); ?>>
							<span class="wbwpd-thumb wbwpd-t-<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
							<b><?php echo esc_html( $l ); ?></b>
							<?php echo 'minimal' !== $k && ! $lic ? $lock : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</label>
					<?php endforeach; ?>
				</div>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Options', 'wbw-property-details' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[sticky]" value="1" <?php checked( $o['sticky'], 1 ); ?>> <?php esc_html_e( 'Keep the agent card in view while scrolling (two-column layouts)', 'wbw-property-details' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[show_title]" value="1" <?php checked( $o['show_title'], 1 ); ?>> <?php esc_html_e( 'Show the property title again above the price (tick if your theme hides page titles)', 'wbw-property-details' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[desc_collapse]" value="1" <?php checked( $o['desc_collapse'], 1 ); ?>> <?php esc_html_e( 'Shorten long descriptions with a "Read more" button', 'wbw-property-details' ); ?></label>
					</td></tr>
				</table>
				<?php if ( $sample ) : ?><p><a class="button" href="<?php echo esc_url( $sample ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View a property page →', 'wbw-property-details' ); ?></a></p><?php endif; ?>
			</section>
			<section class="wbwre-panel" data-panel="sections">
				<p><?php esc_html_e( 'Tick the sections to show and drag them into the order you like. A section only shows when the property has that information.', 'wbw-property-details' ); ?></p>
				<ul class="wbwre-sortable">
					<?php foreach ( $o['order'] as $k ) : if ( ! isset( $secs[ $k ] ) ) { continue; } ?>
						<li><span class="dashicons dashicons-menu" aria-hidden="true"></span><input type="hidden" name="<?php echo esc_attr( $n ); ?>[order][]" value="<?php echo esc_attr( $k ); ?>">
							<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[enabled][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $o['enabled'], true ) ); ?>> <?php echo esc_html( $secs[ $k ][0] ); ?></label>
							<?php echo $secs[ $k ][1] && ! $lic ? $lock : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						</li>
					<?php endforeach; ?>
				</ul>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Similar properties', 'wbw-property-details' ); ?></th><td>
						<select name="<?php echo esc_attr( $n ); ?>[similar_by]"><option value="type" <?php selected( $o['similar_by'], 'type' ); ?>><?php esc_html_e( 'Same type', 'wbw-property-details' ); ?></option><option value="location" <?php selected( $o['similar_by'], 'location' ); ?>><?php esc_html_e( 'Same location', 'wbw-property-details' ); ?></option></select>
						<label><?php esc_html_e( 'How many', 'wbw-property-details' ); ?> <input type="number" min="1" max="8" class="small-text" name="<?php echo esc_attr( $n ); ?>[similar_num]" value="<?php echo esc_attr( $o['similar_num'] ); ?>"></label></td></tr>
					<tr><th><?php esc_html_e( 'Map zoom', 'wbw-property-details' ); ?></th><td><input type="number" min="10" max="18" class="small-text" name="<?php echo esc_attr( $n ); ?>[map_zoom]" value="<?php echo esc_attr( $o['map_zoom'] ); ?>"> <span class="description"><?php esc_html_e( '10 = whole city, 18 = street. The map uses OpenStreetMap – no API key needed. Add latitude and longitude in each property\'s Location tab.', 'wbw-property-details' ); ?></span></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="contact">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Enquiry form', 'wbw-property-details' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[form]" value="1" <?php checked( $o['form'], 1 ); ?>> <?php esc_html_e( 'Show a "Send a message" form in the agent card', 'wbw-property-details' ); ?></label> <?php echo $lic ? '' : $lock; // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<p class="description"><?php esc_html_e( 'Visitors leave their name, phone and message. Spam protection is built in. Call and WhatsApp buttons always show when the property has a phone number.', 'wbw-property-details' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Send messages to', 'wbw-property-details' ); ?></th><td><select name="<?php echo esc_attr( $n ); ?>[form_to]">
						<option value="agent" <?php selected( $o['form_to'], 'agent' ); ?>><?php esc_html_e( 'The property\'s agent email (site email if empty)', 'wbw-property-details' ); ?></option>
						<option value="admin" <?php selected( $o['form_to'], 'admin' ); ?>><?php echo esc_html( sprintf( /* translators: %s: email */ __( 'Site email (%s)', 'wbw-property-details' ), get_option( 'admin_email' ) ) ); ?></option>
						<option value="both" <?php selected( $o['form_to'], 'both' ); ?>><?php esc_html_e( 'Both', 'wbw-property-details' ); ?></option>
					</select></td></tr>
					<tr><th><label for="wbwpd_ok"><?php esc_html_e( 'Thank-you message', 'wbw-property-details' ); ?></label></th><td><input id="wbwpd_ok" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[form_success]" value="<?php echo esc_attr( $o['form_success'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Buttons', 'wbw-property-details' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[share]" value="1" <?php checked( $o['share'], 1 ); ?>> <?php esc_html_e( 'Share button', 'wbw-property-details' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[print]" value="1" <?php checked( $o['print'], 1 ); ?>> <?php esc_html_e( 'Print button (prints a clean property sheet)', 'wbw-property-details' ); ?></label>
						<p class="description"><?php esc_html_e( 'A Brochure button shows when the property has a PDF brochure.', 'wbw-property-details' ); ?></p></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="design">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Accent colour', 'wbw-property-details' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"><p class="description"><?php esc_html_e( 'Price, icons and call button. Empty = the accent colour from Properties → Settings.', 'wbw-property-details' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Heading colour', 'wbw-property-details' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[heading_color]" value="<?php echo esc_attr( $o['heading_color'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Corners', 'wbw-property-details' ); ?></th><td><input type="number" min="0" max="30" class="small-text" name="<?php echo esc_attr( $n ); ?>[radius]" value="<?php echo esc_attr( $o['radius'] ); ?>"> px</td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-property-details' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<style>
			.wbwpd-layouts{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:14px;margin:6px 0 10px}
			.wbwpd-layout{position:relative;display:flex;flex-direction:column;gap:8px;padding:12px;border:2px solid #e3e7ec;border-radius:14px;background:#fff;cursor:pointer}
			.wbwpd-layout:has(input:checked){border-color:#0e7c66;box-shadow:0 0 0 3px rgba(14,124,102,.15)}
			.wbwpd-layout input{position:absolute;opacity:0}
			.wbwpd-thumb{display:grid;gap:4px;height:90px;padding:6px;border-radius:8px;background:#f2f5f7}
			.wbwpd-thumb i{display:block;border-radius:4px;background:#c9d4dd}
			.wbwpd-t-two-column{grid-template-columns:2fr 1fr;grid-template-rows:1.3fr 1fr}.wbwpd-t-two-column i:first-child{grid-column:1/3;background:#9fb3c2}.wbwpd-t-two-column i:nth-child(3){background:#0e7c66;opacity:.7}.wbwpd-t-two-column i:nth-child(4){display:none}
			.wbwpd-t-gallery-first{grid-template-columns:repeat(4,1fr);grid-template-rows:2fr .6fr 1fr}.wbwpd-t-gallery-first i:first-child{grid-column:1/5;background:#9fb3c2}.wbwpd-t-gallery-first i:nth-child(2),.wbwpd-t-gallery-first i:nth-child(3){grid-column:span 2}.wbwpd-t-gallery-first i:nth-child(4){grid-column:1/5}
			.wbwpd-t-luxury{grid-template-rows:2fr 1fr;background:#1b1b1b}.wbwpd-t-luxury i:first-child{background:linear-gradient(#6b7a86,#222)}.wbwpd-t-luxury i{background:#444}.wbwpd-t-luxury i:nth-child(n+3){display:none}
			.wbwpd-t-full{grid-template-rows:1.5fr .7fr .7fr .7fr}.wbwpd-t-full i:first-child{background:#9fb3c2}
			.wbwpd-t-minimal{grid-template-rows:1.4fr .5fr .5fr;padding:6px 26px}.wbwpd-t-minimal i:first-child{background:#9fb3c2}.wbwpd-t-minimal i:nth-child(4){display:none}
		</style>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Pick a layout', 'wbw-property-details' ); ?></h4><p><?php esc_html_e( 'Layout tab: choose one of 5 designs. Every property page changes at once.', 'wbw-property-details' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Fill in the property', 'wbw-property-details' ); ?></h4><p><?php esc_html_e( 'Add photos, floor plans, a YouTube link, a 360° tour, latitude / longitude, nearby places and the agent\'s phone in Properties → Edit.', 'wbw-property-details' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Get enquiries', 'wbw-property-details' ); ?></h4><p><?php esc_html_e( 'Visitors call, WhatsApp or send a message from the agent card. Messages arrive by email.', 'wbw-property-details' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcode', 'wbw-property-details' ); ?></h3>
			<p><?php esc_html_e( 'Property pages are designed automatically. To show a property\'s full details on any other page, use:', 'wbw-property-details' ); ?></p>
			<div class="wbwre-sc">[wbw_property_details id="123"]</div>
			<h3><?php esc_html_e( 'Tips', 'wbw-property-details' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Nearby places: one per line, like "Gulshan Lake Park | 0.4 km".', 'wbw-property-details' ); ?></li>
				<li><?php esc_html_e( 'Floor plans: the image caption becomes the plan name (e.g. "3rd floor – 1,850 sq ft").', 'wbw-property-details' ); ?></li>
				<li><?php esc_html_e( 'Coordinates: in Google Maps, right-click the building and click the numbers to copy them.', 'wbw-property-details' ); ?></li>
				<li><?php esc_html_e( 'Enquiry emails not arriving? Install an SMTP plugin – many hosts block PHP mail.', 'wbw-property-details' ); ?></li>
				<li><?php esc_html_e( 'On phones a bar with the price, Call and WhatsApp stays at the bottom of the screen.', 'wbw-property-details' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'What you get', 'wbw-property-details' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( '5 layouts: two columns, photo slider first, luxury, full width and minimal', 'wbw-property-details' ); ?></li>
				<li><?php esc_html_e( 'Photo mosaic or slider with a full-screen lightbox (keyboard, swipe and zoom)', 'wbw-property-details' ); ?></li>
				<li><?php esc_html_e( 'Key facts, details table, amenities, video, 360° tour, floor plans, map and nearby places', 'wbw-property-details' ); ?></li>
				<li><?php esc_html_e( 'Agent card with photo, call, WhatsApp and an enquiry form', 'wbw-property-details' ); ?></li>
				<li><?php esc_html_e( 'Share, print and brochure download buttons', 'wbw-property-details' ); ?></li>
				<li><?php esc_html_e( 'Similar properties by type or location', 'wbw-property-details' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-property-details-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-property-details' ); ?></a></p>
		</div>
		<?php
	}
}
