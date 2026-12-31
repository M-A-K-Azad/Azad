<?php
/**
 * Admin: extra fields on Properties → Locations, list columns, and Properties → Location Pages
 * (overview, add many, settings, How to Use).
 *
 * @package WBWLocations
 */

defined( 'ABSPATH' ) || exit;

class WBWLOC_Admin {

	const PAGE = 'wbwloc';

	public static function init() {
		$tax = WBWLOC_Core::TAX;
		add_action( $tax . '_add_form_fields', array( __CLASS__, 'add_fields' ) );
		add_action( $tax . '_edit_form_fields', array( __CLASS__, 'edit_fields' ), 10, 2 );
		add_action( 'created_' . $tax, array( __CLASS__, 'save_term' ) );
		add_action( 'edited_' . $tax, array( __CLASS__, 'save_term' ) );
		add_filter( 'manage_edit-' . $tax . '_columns', array( __CLASS__, 'columns' ) );
		add_filter( 'manage_' . $tax . '_custom_column', array( __CLASS__, 'column' ), 10, 3 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 27 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwloc_import', array( __CLASS__, 'handle_import' ) );
		add_action( 'admin_post_wbwloc_make_page', array( __CLASS__, 'handle_make_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWLOC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	private static function base() {
		return post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
	}

	public static function url( $args = array(), $tab = '' ) {
		return add_query_arg( $args, admin_url( self::base() . self::PAGE ) ) . ( $tab ? '#' . $tab : '' );
	}

	public static function menu() {
		$t = __( 'WBW Property Locations', 'wbw-property-locations' );
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', $t, __( 'Location Pages', 'wbw-property-locations' ), 'manage_categories', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $t, __( 'Location Pages', 'wbw-property-locations' ), 'manage_categories', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Location Pages', 'wbw-property-locations' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$on_tax = $screen && WBWLOC_Core::TAX === $screen->taxonomy;
		if ( ! $on_tax && false === strpos( (string) $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWLOC_URL . 'assets/wbwre-admin.css', array(), WBWLOC_VERSION );
		wp_enqueue_style( 'wbwloc-admin', WBWLOC_URL . 'assets/admin.css', array( 'wbwre-admin' ), WBWLOC_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWLOC_URL . 'assets/wbwre-tabs.js', array( 'jquery', 'wp-color-picker' ), WBWLOC_VERSION, true );
		if ( $on_tax ) {
			wp_enqueue_media();
		}
		wp_enqueue_script( 'wbwloc-admin', WBWLOC_URL . 'assets/admin.js', array( 'jquery' ), WBWLOC_VERSION, true );
		wp_localize_script(
			'wbwloc-admin',
			'wbwlocAdmin',
			array(
				'choose'  => __( 'Choose a location photo', 'wbw-property-locations' ),
				'use'     => __( 'Use this photo', 'wbw-property-locations' ),
				'presets' => wp_list_pluck( WBWLOC_Core::presets(), 'labels' ),
				'imports' => wp_list_pluck( WBWLOC_Core::import_presets(), 'text' ),
			)
		);
	}

	/* ------------------------------------------------------------ term fields */

	private static function level_select( $current ) {
		$html = '<select name="wbwloc[level]" id="wbwloc-level"><option value="">' . esc_html__( 'Automatic (from its parent)', 'wbw-property-locations' ) . '</option>';
		for ( $i = 0; $i < 5; $i++ ) {
			$html .= '<option value="' . $i . '" ' . selected( (string) $current, (string) $i, false ) . '>' . esc_html( WBWLOC_Core::level_label( $i ) ) . '</option>';
		}
		return $html . '</select>';
	}

	private static function image_field( $id ) {
		$src = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		return '<div class="wbwloc-imgfield"><input type="hidden" name="wbwloc[image]" value="' . (int) $id . '"><span class="wbwloc-imgprev">' . ( $src ? '<img src="' . esc_url( $src ) . '" alt="">' : '' ) . '</span><button type="button" class="button wbwloc-pick">' . esc_html__( 'Choose photo', 'wbw-property-locations' ) . '</button> <button type="button" class="button-link wbwloc-unpick"' . ( $id ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'wbw-property-locations' ) . '</button></div>';
	}

	private static function seo_ours() {
		return ! defined( 'WBWSEO_VERSION' );
	}

	public static function add_fields() {
		wp_nonce_field( 'wbwloc_term', 'wbwloc_nonce' );
		?>
		<div class="form-field"><label><?php esc_html_e( 'Location photo', 'wbw-property-locations' ); ?></label><?php echo self::image_field( 0 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p><?php esc_html_e( 'Shown on location cards and at the top of the location page. Without one, a photo of a property in this location is used.', 'wbw-property-locations' ); ?></p></div>
		<div class="form-field"><label for="wbwloc-tagline"><?php esc_html_e( 'Short tagline', 'wbw-property-locations' ); ?></label><input type="text" id="wbwloc-tagline" name="wbwloc[tagline]" maxlength="160"><p><?php esc_html_e( 'One line under the name, for example "Leafy streets, embassies and the best restaurants in town".', 'wbw-property-locations' ); ?></p></div>
		<div class="form-field"><label for="wbwloc-level"><?php esc_html_e( 'Level', 'wbw-property-locations' ); ?></label><?php echo self::level_select( '' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="form-field wbwloc-ll"><label><?php esc_html_e( 'Map position', 'wbw-property-locations' ); ?></label><input type="text" name="wbwloc[lat]" placeholder="<?php esc_attr_e( 'Latitude, e.g. 23.7925', 'wbw-property-locations' ); ?>"> <input type="text" name="wbwloc[lng]" placeholder="<?php esc_attr_e( 'Longitude, e.g. 90.4078', 'wbw-property-locations' ); ?>"></div>
		<div class="form-field"><label><input type="checkbox" name="wbwloc[popular]" value="1"> <?php esc_html_e( 'Show in popular locations', 'wbw-property-locations' ); ?></label></div>
		<?php
	}

	public static function edit_fields( $term ) {
		$m = static function ( $k ) use ( $term ) {
			return get_term_meta( $term->term_id, $k, true );
		};
		wp_nonce_field( 'wbwloc_term', 'wbwloc_nonce' );
		$auto = min( 4, (int) WBWLOC_Core::opt( 'start' ) + count( get_ancestors( $term->term_id, WBWLOC_Core::TAX, 'taxonomy' ) ) );
		?>
		<tr class="form-field wbwloc-sep"><th colspan="2"><h2><?php esc_html_e( 'Location page', 'wbw-property-locations' ); ?></h2>
			<?php /* translators: %s: number of properties */ ?>
			<p><?php echo esc_html( sprintf( __( '%s, counting its sub-areas.', 'wbw-property-locations' ), WBWLOC_Front::count_text( WBWLOC_Core::count( $term->term_id ) ) ) ); ?> <a href="<?php echo esc_url( get_term_link( $term ) ); ?>" target="_blank"><?php esc_html_e( 'View the location page →', 'wbw-property-locations' ); ?></a></p></th></tr>
		<tr class="form-field"><th><?php esc_html_e( 'Location photo', 'wbw-property-locations' ); ?></th><td><?php echo self::image_field( (int) $m( 'wbwloc_image' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php esc_html_e( 'A wide photo works best (at least 1600 × 900). Without one, a photo of a property in this location is used.', 'wbw-property-locations' ); ?></p></td></tr>
		<tr class="form-field"><th><label for="wbwloc-tagline"><?php esc_html_e( 'Short tagline', 'wbw-property-locations' ); ?></label></th><td><input type="text" id="wbwloc-tagline" name="wbwloc[tagline]" maxlength="160" value="<?php echo esc_attr( $m( 'wbwloc_tagline' ) ); ?>"><p class="description"><?php esc_html_e( 'The Description above is shown as the "About" text of the location page.', 'wbw-property-locations' ); ?></p></td></tr>
		<?php /* translators: %s: level name */ ?>
		<tr class="form-field"><th><label for="wbwloc-level"><?php esc_html_e( 'Level', 'wbw-property-locations' ); ?></label></th><td><?php echo self::level_select( $m( 'wbwloc_level' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php echo esc_html( sprintf( __( 'Automatic for this location: %s.', 'wbw-property-locations' ), WBWLOC_Core::level_label( $auto ) ) ); ?></p></td></tr>
		<tr class="form-field wbwloc-ll"><th><?php esc_html_e( 'Map position', 'wbw-property-locations' ); ?></th><td><input type="text" name="wbwloc[lat]" value="<?php echo esc_attr( $m( 'wbwloc_lat' ) ); ?>" placeholder="<?php esc_attr_e( 'Latitude', 'wbw-property-locations' ); ?>"> <input type="text" name="wbwloc[lng]" value="<?php echo esc_attr( $m( 'wbwloc_lng' ) ); ?>" placeholder="<?php esc_attr_e( 'Longitude', 'wbw-property-locations' ); ?>"> <input type="number" min="3" max="19" name="wbwloc[zoom]" value="<?php echo esc_attr( $m( 'wbwloc_zoom' ) ); ?>" placeholder="<?php esc_attr_e( 'Zoom', 'wbw-property-locations' ); ?>" class="small-text"><p class="description"><?php esc_html_e( 'Right-click the place on Google Maps or OpenStreetMap to copy its position. Zoom: 11 for a city, 14 for an area, 16 for a street.', 'wbw-property-locations' ); ?></p></td></tr>
		<tr class="form-field"><th><?php esc_html_e( 'Popular and order', 'wbw-property-locations' ); ?></th><td><label><input type="checkbox" name="wbwloc[popular]" value="1" <?php checked( (bool) $m( 'wbwloc_popular' ) ); ?>> <?php esc_html_e( 'Show in popular locations', 'wbw-property-locations' ); ?></label> &nbsp; <label><?php esc_html_e( 'Order', 'wbw-property-locations' ); ?> <input type="number" min="0" name="wbwloc[order]" value="<?php echo esc_attr( $m( 'wbwloc_order' ) ); ?>" class="small-text"></label><p class="description"><?php esc_html_e( 'Lower numbers come first; empty means alphabetical.', 'wbw-property-locations' ); ?></p></td></tr>
		<?php if ( self::seo_ours() ) : ?>
		<tr class="form-field"><th><label for="wbwloc-seo-title"><?php esc_html_e( 'SEO title', 'wbw-property-locations' ); ?></label></th><td><input type="text" id="wbwloc-seo-title" name="wbwloc[seo_title]" maxlength="120" value="<?php echo esc_attr( $m( 'wbwloc_seo_title' ) ); ?>"><?php /* translators: %s: example title */ ?><p class="description"><?php echo esc_html( sprintf( __( 'Empty: "%s".', 'wbw-property-locations' ), sprintf( /* translators: %s: location */ __( 'Properties in %s', 'wbw-property-locations' ), WBWLOC_Core::full_name( $term->term_id ) ) ) ); ?></p></td></tr>
		<tr class="form-field"><th><label for="wbwloc-seo-desc"><?php esc_html_e( 'SEO description', 'wbw-property-locations' ); ?></label></th><td><textarea id="wbwloc-seo-desc" name="wbwloc[seo_desc]" rows="2" maxlength="320"><?php echo esc_textarea( $m( 'wbwloc_seo_desc' ) ); ?></textarea><p class="description"><?php esc_html_e( 'About 150 characters for Google. With WBW Real Estate SEO, use its SEO box instead.', 'wbw-property-locations' ); ?></p></td></tr>
		<?php endif; ?>
		<?php
	}

	public static function save_term( $term_id ) {
		if ( empty( $_POST['wbwloc_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwloc_nonce'] ) ), 'wbwloc_term' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$in = isset( $_POST['wbwloc'] ) && is_array( $_POST['wbwloc'] ) ? wp_unslash( $_POST['wbwloc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$set = static function ( $k, $v ) use ( $term_id ) {
			if ( '' === $v || null === $v || 0 === $v || false === $v ) {
				delete_term_meta( $term_id, $k );
			} else {
				update_term_meta( $term_id, $k, $v );
			}
		};
		$set( 'wbwloc_image', absint( $in['image'] ?? 0 ) );
		$set( 'wbwloc_tagline', sanitize_text_field( $in['tagline'] ?? '' ) );
		$lvl = (string) ( $in['level'] ?? '' );
		$set( 'wbwloc_level', in_array( $lvl, array( '0', '1', '2', '3', '4' ), true ) ? $lvl : '' );
		$lat = trim( (string) ( $in['lat'] ?? '' ) );
		$lng = trim( (string) ( $in['lng'] ?? '' ) );
		$ok  = is_numeric( $lat ) && is_numeric( $lng ) && abs( (float) $lat ) <= 90 && abs( (float) $lng ) <= 180;
		$set( 'wbwloc_lat', $ok ? (string) round( (float) $lat, 6 ) : '' );
		$set( 'wbwloc_lng', $ok ? (string) round( (float) $lng, 6 ) : '' );
		if ( array_key_exists( 'zoom', $in ) ) {
			$z = (int) $in['zoom'];
			$set( 'wbwloc_zoom', $z >= 3 && $z <= 19 ? $z : 0 );
		}
		$set( 'wbwloc_popular', empty( $in['popular'] ) ? 0 : 1 );
		if ( array_key_exists( 'order', $in ) ) {
			$set( 'wbwloc_order', absint( $in['order'] ) );
		}
		if ( self::seo_ours() && array_key_exists( 'seo_title', $in ) ) {
			$set( 'wbwloc_seo_title', sanitize_text_field( $in['seo_title'] ) );
			$set( 'wbwloc_seo_desc', sanitize_textarea_field( $in['seo_desc'] ?? '' ) );
		}
		WBWLOC_Core::flush();
	}

	public static function columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			if ( 'name' === $k ) {
				$new['wbwloc_img'] = '<span class="screen-reader-text">' . esc_html__( 'Photo', 'wbw-property-locations' ) . '</span>';
			}
			if ( 'posts' === $k ) {
				$new['wbwloc_level'] = esc_html__( 'Level', 'wbw-property-locations' );
				$new['wbwloc_total'] = esc_html__( 'With sub-areas', 'wbw-property-locations' );
			}
			$new[ $k ] = $v;
		}
		return $new;
	}

	public static function column( $out, $col, $term_id ) {
		if ( 'wbwloc_img' === $col ) {
			$u = WBWLOC_Core::image_url( $term_id, 'thumbnail' );
			return $u ? '<img class="wbwloc-thumb" src="' . esc_url( $u ) . '" alt="">' : '<span class="wbwloc-thumb none"></span>';
		}
		if ( 'wbwloc_level' === $col ) {
			$ll = get_term_meta( $term_id, 'wbwloc_lat', true ) ? ' <span class="dashicons dashicons-location" title="' . esc_attr__( 'Has a map position', 'wbw-property-locations' ) . '"></span>' : '';
			return esc_html( WBWLOC_Core::level_label( WBWLOC_Core::level( $term_id ) ) ) . $ll . ( get_term_meta( $term_id, 'wbwloc_popular', true ) ? ' <span title="' . esc_attr__( 'Popular', 'wbw-property-locations' ) . '">★</span>' : '' );
		}
		if ( 'wbwloc_total' === $col ) {
			return (string) WBWLOC_Core::count( $term_id );
		}
		return $out;
	}

	/* ------------------------------------------------------------ settings */

	public static function register() {
		register_setting( 'wbwloc_group', WBWLOC_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$def = WBWLOC_Core::defaults();
		$labels = array();
		for ( $i = 0; $i < 5; $i++ ) {
			$labels[] = sanitize_text_field( $in['labels'][ $i ] ?? '' );
		}
		$out = array(
			'preset'     => isset( WBWLOC_Core::presets()[ $in['preset'] ?? '' ] ) ? $in['preset'] : 'generic',
			'labels'     => $labels,
			'start'      => max( 0, min( 4, (int) ( $in['start'] ?? 2 ) ) ),
			'landing'    => in_array( $in['landing'] ?? '', array( 'plugin', 'theme' ), true ) ? $in['landing'] : 'plugin',
			'sections'   => array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['sections'] ?? array() ) ), array_keys( self::sections() ) ) ),
			'per_page'   => max( 3, min( 48, (int) ( $in['per_page'] ?? 12 ) ) ),
			'columns'    => max( 2, min( 6, (int) ( $in['columns'] ?? 4 ) ) ),
			'card'       => in_array( $in['card'] ?? '', array( 'image', 'overlay', 'minimal' ), true ) ? $in['card'] : 'image',
			'show_count' => empty( $in['show_count'] ) ? 0 : 1,
			'hide_empty' => empty( $in['hide_empty'] ) ? 0 : 1,
			'fallback'   => empty( $in['fallback'] ) ? 0 : 1,
			'seo'        => empty( $in['seo'] ) ? 0 : 1,
			'accent'     => sanitize_hex_color( $in['accent'] ?? '' ) ? sanitize_hex_color( $in['accent'] ) : $def['accent'],
		);
		WBWLOC_Core::flush();
		return $out;
	}

	public static function sections() {
		return array(
			'stats'      => __( 'Numbers: properties, for sale, for rent, starting price, sub-areas', 'wbw-property-locations' ),
			'children'   => __( 'Sub-areas as cards', 'wbw-property-locations' ),
			'properties' => __( 'Properties in the location', 'wbw-property-locations' ),
			'map'        => __( 'Map (WBW Property Map, or OpenStreetMap from the map position)', 'wbw-property-locations' ),
			'nearby'     => __( 'Nearby locations (same parent)', 'wbw-property-locations' ),
		);
	}

	/* ------------------------------------------------------------ actions */

	public static function handle_import() {
		if ( ! current_user_can( 'manage_categories' ) || ! check_admin_referer( 'wbwloc_import' ) ) {
			wp_die( esc_html__( 'Not allowed', 'wbw-property-locations' ) );
		}
		$text = isset( $_POST['lines'] ) ? sanitize_textarea_field( wp_unslash( $_POST['lines'] ) ) : '';
		$r    = WBWLOC_Core::import( $text );
		set_transient( 'wbwloc_report_' . get_current_user_id(), $r, 300 );
		wp_safe_redirect( self::url( array( 'wbwloc_done' => 1 ), 'import' ) );
		exit;
	}

	public static function handle_make_page() {
		if ( ! current_user_can( 'publish_pages' ) || ! check_admin_referer( 'wbwloc_make_page' ) ) {
			wp_die( esc_html__( 'Not allowed', 'wbw-property-locations' ) );
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Locations', 'wbw-property-locations' ),
				'post_content' => "<!-- wp:shortcode -->\n[wbw_popular_locations title=\"" . esc_attr__( 'Popular locations', 'wbw-property-locations' ) . "\" style=\"overlay\"]\n<!-- /wp:shortcode -->\n\n<!-- wp:shortcode -->\n[wbw_property_locations title=\"" . esc_attr__( 'All locations', 'wbw-property-locations' ) . "\"]\n<!-- /wp:shortcode -->",
			)
		);
		wp_safe_redirect( $id && ! is_wp_error( $id ) ? get_permalink( $id ) : self::url() );
		exit;
	}

	/* ------------------------------------------------------------ page */

	private static function hero() {
		$title = __( 'WBW Property Locations', 'wbw-property-locations' );
		$tag   = __( 'Location pages, directories and area guides for every country, city, area and neighbourhood.', 'wbw-property-locations' );
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( $title, $tag, WBWLOC_VERSION, WBWLOC_SLUG, wbwloc_licensed() );
			return;
		}
		echo '<hr class="wp-header-end"><div class="wbwre-hero"><div class="wbwre-logo">WBW</div><div class="wbwre-hero-t"><h1>' . esc_html( $title ) . ' <span class="wbwre-ver">v' . esc_html( WBWLOC_VERSION ) . '</span></h1><p>' . esc_html( $tag ) . '</p></div></div>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		echo '<div class="wrap wbwre-admin wbwloc-admin">';
		self::hero();
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#overview" class="is-active"><?php esc_html_e( 'Overview', 'wbw-property-locations' ); ?></a>
			<a href="#import"><?php esc_html_e( 'Add many', 'wbw-property-locations' ); ?></a>
			<?php if ( current_user_can( 'manage_options' ) ) : ?><a href="#settings"><?php esc_html_e( 'Settings', 'wbw-property-locations' ); ?></a><?php endif; ?>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-locations' ); ?></a>
		</nav>
		<div class="wbwre-form">
			<section class="wbwre-panel is-active" data-panel="overview"><?php self::overview(); ?></section>
			<section class="wbwre-panel" data-panel="import"><?php self::import_tab(); ?></section>
			<?php if ( current_user_can( 'manage_options' ) ) : ?><section class="wbwre-panel" data-panel="settings"><?php self::settings(); ?></section><?php endif; ?>
			<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div>
		</div>
		<?php
	}

	private static function overview() {
		$all = get_terms( array( 'taxonomy' => WBWLOC_Core::TAX, 'hide_empty' => false ) );
		$all = is_wp_error( $all ) ? array() : $all;
		$no_img = 0;
		$no_ll  = 0;
		$no_txt = 0;
		foreach ( $all as $t ) {
			$no_img += get_term_meta( $t->term_id, 'wbwloc_image', true ) ? 0 : 1;
			$no_ll  += get_term_meta( $t->term_id, 'wbwloc_lat', true ) ? 0 : 1;
			$no_txt += trim( $t->description ) ? 0 : 1;
		}
		$with = count( array_filter( WBWLOC_Core::counts() ) );
		?>
		<div class="wbwloc-tiles">
			<div><strong><?php echo count( $all ); ?></strong><span><?php esc_html_e( 'Locations', 'wbw-property-locations' ); ?></span></div>
			<div><strong><?php echo (int) $with; ?></strong><span><?php esc_html_e( 'With properties', 'wbw-property-locations' ); ?></span></div>
			<div class="warn-<?php echo $no_img ? 1 : 0; ?>"><strong><?php echo (int) $no_img; ?></strong><span><?php esc_html_e( 'Without their own photo', 'wbw-property-locations' ); ?></span></div>
			<div class="warn-<?php echo $no_ll ? 1 : 0; ?>"><strong><?php echo (int) $no_ll; ?></strong><span><?php esc_html_e( 'Without a map position', 'wbw-property-locations' ); ?></span></div>
			<div class="warn-<?php echo $no_txt ? 1 : 0; ?>"><strong><?php echo (int) $no_txt; ?></strong><span><?php esc_html_e( 'Without a description', 'wbw-property-locations' ); ?></span></div>
		</div>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=' . WBWLOC_Core::TAX . '&post_type=wbw_property' ) ); ?>"><?php esc_html_e( 'Add or edit locations', 'wbw-property-locations' ); ?></a>
			<?php if ( current_user_can( 'publish_pages' ) ) : ?>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwloc_make_page' ), 'wbwloc_make_page' ) ); ?>"><?php esc_html_e( 'Create a "Locations" page for me', 'wbw-property-locations' ); ?></a>
			<?php endif; ?>
		</p>
		<?php if ( ! $all ) : ?>
			<p><?php esc_html_e( 'You have no locations yet. Use "Add many" to add a whole country or city in one go.', 'wbw-property-locations' ); ?></p>
			<?php
			return;
		endif;
		echo '<table class="widefat striped wbwloc-tree-t"><thead><tr><th>' . esc_html__( 'Location', 'wbw-property-locations' ) . '</th><th>' . esc_html__( 'Level', 'wbw-property-locations' ) . '</th><th>' . esc_html__( 'Properties', 'wbw-property-locations' ) . '</th><th>' . esc_html__( 'Photo', 'wbw-property-locations' ) . '</th><th>' . esc_html__( 'Map', 'wbw-property-locations' ) . '</th><th>' . esc_html__( 'About text', 'wbw-property-locations' ) . '</th><th></th></tr></thead><tbody>';
		self::rows( 0, 0, $all );
		echo '</tbody></table>';
	}

	private static function rows( $parent, $depth, $all ) {
		$kids = array_filter(
			$all,
			static function ( $t ) use ( $parent ) {
				return (int) $t->parent === (int) $parent;
			}
		);
		usort(
			$kids,
			static function ( $a, $b ) {
				return strcasecmp( $a->name, $b->name );
			}
		);
		foreach ( $kids as $t ) {
			if ( $depth > 8 ) {
				return;
			}
			$yes = '<span class="wbwloc-yes">✓</span>';
			$no  = '<span class="wbwloc-no">—</span>';
			echo '<tr><td style="padding-left:' . (int) ( 10 + 22 * $depth ) . 'px">' . ( $depth ? '<span class="wbwloc-branch">└</span> ' : '' ) . '<a href="' . esc_url( get_edit_term_link( $t->term_id, WBWLOC_Core::TAX, 'wbw_property' ) ) . '"><strong>' . esc_html( $t->name ) . '</strong></a></td>';
			echo '<td>' . esc_html( WBWLOC_Core::level_label( WBWLOC_Core::level( $t ) ) ) . '</td><td>' . (int) WBWLOC_Core::count( $t->term_id ) . '</td>';
			echo '<td>' . ( get_term_meta( $t->term_id, 'wbwloc_image', true ) ? $yes : $no ) . '</td><td>' . ( get_term_meta( $t->term_id, 'wbwloc_lat', true ) ? $yes : $no ) . '</td><td>' . ( trim( $t->description ) ? $yes : $no ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<td><a href="' . esc_url( get_term_link( $t ) ) . '" target="_blank">' . esc_html__( 'View', 'wbw-property-locations' ) . '</a></td></tr>';
			self::rows( $t->term_id, $depth + 1, $all );
		}
	}

	private static function import_tab() {
		$report = get_transient( 'wbwloc_report_' . get_current_user_id() );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $report && ! empty( $_GET['wbwloc_done'] ) ) {
			delete_transient( 'wbwloc_report_' . get_current_user_id() );
			/* translators: 1: created, 2: already there */
			echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( __( '%1$d locations created, %2$d were already there.', 'wbw-property-locations' ), count( $report['created'] ), (int) $report['existing'] ) ) . '</p>';
			if ( $report['created'] ) {
				echo '<details><summary>' . esc_html__( 'Show what was created', 'wbw-property-locations' ) . '</summary><ul class="wbwloc-created">';
				foreach ( array_slice( $report['created'], 0, 300 ) as $c ) {
					echo '<li>' . esc_html( $c ) . '</li>';
				}
				echo '</ul></details>';
			}
			foreach ( $report['errors'] as $e ) {
				echo '<p class="wbwloc-err">' . esc_html( $e ) . '</p>';
			}
			echo '</div>';
		}
		?>
		<p><?php esc_html_e( 'Write one location per line, with its parents first, separated by ">". Add "| latitude, longitude" for the map position. Existing locations are reused, never duplicated.', 'wbw-property-locations' ); ?></p>
		<div class="wbwre-sc">Bangladesh > Dhaka Division > Dhaka
Dhaka > Gulshan | 23.7925, 90.4078
Dhaka > Gulshan > Gulshan 1
Dhaka > Gulshan > Gulshan 2</div>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wbwloc_import">
			<?php wp_nonce_field( 'wbwloc_import' ); ?>
			<p><strong><?php esc_html_e( 'Start from a ready-made list:', 'wbw-property-locations' ); ?></strong>
			<?php foreach ( WBWLOC_Core::import_presets() as $k => $p ) : ?>
				<button type="button" class="button wbwloc-preset" data-preset="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $p['name'] ); ?></button>
			<?php endforeach; ?></p>
			<textarea name="lines" rows="14" class="large-text code" id="wbwloc-lines" placeholder="<?php esc_attr_e( 'Country > State > City > Area', 'wbw-property-locations' ); ?>"></textarea>
			<p><button class="button button-primary"><?php esc_html_e( 'Add these locations', 'wbw-property-locations' ); ?></button></p>
		</form>
		<?php
	}

	private static function settings() {
		$o = WBWLOC_Core::options();
		$n = WBWLOC_Core::OPTION;
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwloc_group' ); ?>
			<h3><?php esc_html_e( 'Your location levels', 'wbw-property-locations' ); ?></h3>
			<table class="form-table">
				<tr><th><label for="wbwloc-preset"><?php esc_html_e( 'Country words', 'wbw-property-locations' ); ?></label></th><td>
					<select id="wbwloc-preset" name="<?php echo esc_attr( $n ); ?>[preset]">
						<?php foreach ( WBWLOC_Core::presets() as $k => $p ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $o['preset'], $k ); ?>><?php echo esc_html( $p['name'] ); ?></option><?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Fills in the names of the five levels below. Change any of them to the words your visitors use.', 'wbw-property-locations' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Level names', 'wbw-property-locations' ); ?></th><td class="wbwloc-labels">
					<?php for ( $i = 0; $i < 5; $i++ ) : ?>
						<label><span><?php echo (int) ( $i + 1 ); ?></span><input type="text" name="<?php echo esc_attr( $n ); ?>[labels][<?php echo (int) $i; ?>]" value="<?php echo esc_attr( $o['labels'][ $i ] ); ?>" data-level="<?php echo (int) $i; ?>"></label>
					<?php endfor; ?>
				</td></tr>
				<tr><th><label for="wbwloc-start"><?php esc_html_e( 'Your top-level locations are', 'wbw-property-locations' ); ?></label></th><td>
					<select id="wbwloc-start" name="<?php echo esc_attr( $n ); ?>[start]">
						<?php for ( $i = 0; $i < 5; $i++ ) : ?><option value="<?php echo (int) $i; ?>" <?php selected( (int) $o['start'], $i ); ?>><?php echo esc_html( WBWLOC_Core::level_label( $i ) ); ?></option><?php endfor; ?>
					</select>
					<p class="description"><?php esc_html_e( 'For a site about one city, choose the city level: then "Dhaka › Gulshan" is a city with an area. A single location can also choose its own level.', 'wbw-property-locations' ); ?></p></td></tr>
			</table>
			<h3><?php esc_html_e( 'Location pages', 'wbw-property-locations' ); ?></h3>
			<table class="form-table">
				<tr><th><?php esc_html_e( 'Page for each location', 'wbw-property-locations' ); ?></th><td>
					<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[landing]" value="plugin" <?php checked( $o['landing'], 'plugin' ); ?>> <?php esc_html_e( 'The location page of this plugin (photo, numbers, sub-areas, properties and map)', 'wbw-property-locations' ); ?></label><br>
					<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[landing]" value="theme" <?php checked( $o['landing'], 'theme' ); ?>> <?php esc_html_e( 'My theme\'s archive page (use [wbw_location_page] where you like)', 'wbw-property-locations' ); ?></label></td></tr>
				<tr><th><?php esc_html_e( 'Sections', 'wbw-property-locations' ); ?></th><td class="wbwre-checks" style="display:block">
					<?php foreach ( self::sections() as $k => $label ) : ?>
						<label style="display:flex"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[sections][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $o['sections'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?></td></tr>
				<tr><th><label for="wbwloc-pp"><?php esc_html_e( 'Properties per page', 'wbw-property-locations' ); ?></label></th><td><input id="wbwloc-pp" type="number" min="3" max="48" class="small-text" name="<?php echo esc_attr( $n ); ?>[per_page]" value="<?php echo (int) $o['per_page']; ?>"></td></tr>
				<tr><th><?php esc_html_e( 'SEO', 'wbw-property-locations' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[seo]" value="1" <?php checked( $o['seo'] ); ?>> <?php esc_html_e( 'Add a title, description and sharing image to location pages', 'wbw-property-locations' ); ?></label><p class="description"><?php esc_html_e( 'Turned off automatically when WBW Real Estate SEO, Yoast SEO or Rank Math is active: they handle location pages.', 'wbw-property-locations' ); ?></p></td></tr>
			</table>
			<h3><?php esc_html_e( 'Location cards', 'wbw-property-locations' ); ?></h3>
			<table class="form-table">
				<tr><th><?php esc_html_e( 'Card style', 'wbw-property-locations' ); ?></th><td>
					<?php foreach ( array( 'image' => __( 'Photo with text below', 'wbw-property-locations' ), 'overlay' => __( 'Text on the photo', 'wbw-property-locations' ), 'minimal' => __( 'Compact, without photo', 'wbw-property-locations' ) ) as $k => $label ) : ?>
						<label style="margin-right:16px"><input type="radio" name="<?php echo esc_attr( $n ); ?>[card]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $o['card'], $k ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?></td></tr>
				<tr><th><label for="wbwloc-cols"><?php esc_html_e( 'Columns on computers', 'wbw-property-locations' ); ?></label></th><td><input id="wbwloc-cols" type="number" min="2" max="6" class="small-text" name="<?php echo esc_attr( $n ); ?>[columns]" value="<?php echo (int) $o['columns']; ?>"> <span class="description"><?php esc_html_e( 'Phones always show 2 columns.', 'wbw-property-locations' ); ?></span></td></tr>
				<tr><th><?php esc_html_e( 'Show', 'wbw-property-locations' ); ?></th><td>
					<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[show_count]" value="1" <?php checked( $o['show_count'] ); ?>> <?php esc_html_e( 'Number of properties', 'wbw-property-locations' ); ?></label><br>
					<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[hide_empty]" value="1" <?php checked( $o['hide_empty'] ); ?>> <?php esc_html_e( 'Hide locations without properties', 'wbw-property-locations' ); ?></label><br>
					<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[fallback]" value="1" <?php checked( $o['fallback'] ); ?>> <?php esc_html_e( 'Without a location photo, use a photo of one of its properties', 'wbw-property-locations' ); ?></label></td></tr>
				<tr><th><label for="wbwloc-accent"><?php esc_html_e( 'Accent colour', 'wbw-property-locations' ); ?></label></th><td><input id="wbwloc-accent" class="wbwre-color" type="text" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
			</table>
			<div class="wbwre-save"><?php submit_button( __( 'Save settings', 'wbw-property-locations' ), 'primary', 'submit', false ); ?></div>
		</form>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Add your locations', 'wbw-property-locations' ); ?></h4><p><?php esc_html_e( 'Properties → Locations, one by one, or "Add many" for a whole country or city. Your existing locations are already here.', 'wbw-property-locations' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Give them a photo and text', 'wbw-property-locations' ); ?></h4><p><?php esc_html_e( 'Edit a location: photo, tagline, description, map position and "popular". The Overview tab shows what is missing.', 'wbw-property-locations' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Show them', 'wbw-property-locations' ); ?></h4><p><?php esc_html_e( '"Create a Locations page for me", or put the shortcodes below on any page, such as your home page.', 'wbw-property-locations' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Every location has a page', 'wbw-property-locations' ); ?></h4><p><?php esc_html_e( 'Clicking a location card, or a location on a property, opens its page with numbers, sub-areas, properties and a map.', 'wbw-property-locations' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcodes', 'wbw-property-locations' ); ?></h3>
			<table class="wbwre-table">
				<tr><td><code>[wbw_property_locations]</code></td><td><?php esc_html_e( 'Location directory with search. parent="dhaka" shows the areas of Dhaka; level="area" shows every area; style="image|overlay|minimal|tree"; columns="4"; hide_empty="yes"; limit="8"; orderby="order|name|count".', 'wbw-property-locations' ); ?></td></tr>
				<tr><td><code>[wbw_popular_locations]</code></td><td><?php esc_html_e( 'Locations with the most properties, or by="popular" for the ones you ticked. limit="8" columns="4" style="overlay" level="".', 'wbw-property-locations' ); ?></td></tr>
				<tr><td><code>[wbw_location_properties location="gulshan"]</code></td><td><?php esc_html_e( 'Properties in a location and its sub-areas, with the look of WBW Property Listings when it is active. per_page, columns, purpose="for-rent", type="apartment".', 'wbw-property-locations' ); ?></td></tr>
				<tr><td><code>[wbw_location_search]</code></td><td><?php esc_html_e( 'A search box that suggests locations as you type.', 'wbw-property-locations' ); ?></td></tr>
				<tr><td><code>[wbw_location_page location="gulshan"]</code></td><td><?php esc_html_e( 'The whole location page inside any page or page builder.', 'wbw-property-locations' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Works together with', 'wbw-property-locations' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'WBW Property Manager: uses its Locations, so every property already has its location', 'wbw-property-locations' ); ?></li>
				<li><?php esc_html_e( 'WBW Property Search and Filter: "For sale" and "For rent" buttons open your search results for that location', 'wbw-property-locations' ); ?></li>
				<li><?php esc_html_e( 'WBW Property Listings: property lists use your chosen card design', 'wbw-property-locations' ); ?></li>
				<li><?php esc_html_e( 'WBW Property Map: location pages show the properties on the map', 'wbw-property-locations' ); ?></li>
				<li><?php esc_html_e( 'WBW Real Estate SEO: uses the location photo for sharing and handles titles and schema', 'wbw-property-locations' ); ?></li>
				<li><?php esc_html_e( 'Your theme: copy templates/location.php to yourtheme/wbw/location.php to change the page', 'wbw-property-locations' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'For developers', 'wbw-property-locations' ); ?></h3>
			<div class="wbwre-sc">wbw_location( 'gulshan' );            // name, level, path, photo, map position, count…
wbw_location_count( $term_id );       // properties, counting sub-areas
GET /wp-json/wbwloc/v1/search?q=gul  // location suggestions
add_filter( 'wbwloc_location', fn( $data, $term ) => $data, 10, 2 );
add_action( 'wbwloc_after_landing', fn( $data ) => print '…' );</div>
		</div>
		<?php
	}
}
