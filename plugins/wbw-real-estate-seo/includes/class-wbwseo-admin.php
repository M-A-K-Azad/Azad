<?php
/**
 * Properties → SEO settings, the SEO box on properties, agents and agencies, term fields, and the SEO check.
 *
 * @package WBWSEO
 */

defined( 'ABSPATH' ) || exit;

class WBWSEO_Admin {

	const PAGE = 'wbwseo';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 27 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save_item' ), 10, 2 );
		foreach ( self::taxonomies() as $tax ) {
			add_action( $tax . '_edit_form_fields', array( __CLASS__, 'term_fields' ), 20, 2 );
			add_action( 'edited_' . $tax, array( __CLASS__, 'save_term' ) );
		}
		add_filter( 'plugin_action_links_' . plugin_basename( WBWSEO_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	public static function taxonomies() {
		return array( 'wbw_property_location', 'wbw_property_type', 'wbw_property_purpose' );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE ) . ( $tab ? '#' . $tab : '' );
	}

	public static function menu() {
		$t = __( 'WBW Real Estate SEO', 'wbw-real-estate-seo' );
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', $t, __( 'SEO', 'wbw-real-estate-seo' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $t, __( 'Real Estate SEO', 'wbw-real-estate-seo' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-real-estate-seo' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		$ours   = false !== strpos( $hook, self::PAGE );
		$edit   = $screen && ( in_array( $screen->post_type, array( 'wbw_property', 'wbw_agent', 'wbw_agency' ), true ) && in_array( $screen->base, array( 'post' ), true ) );
		$term   = $screen && 'term' === $screen->base && in_array( $screen->taxonomy, self::taxonomies(), true );
		if ( ! $ours && ! $edit && ! $term ) {
			return;
		}
		wp_enqueue_media();
		if ( $ours ) {
			wp_enqueue_style( 'wbwre-admin', WBWSEO_URL . 'assets/wbwre-admin.css', array(), WBWSEO_VERSION );
			wp_enqueue_script( 'wbwre-tabs', WBWSEO_URL . 'assets/wbwre-tabs.js', array( 'jquery' ), WBWSEO_VERSION, true );
		}
		wp_enqueue_style( 'wbwseo-admin', WBWSEO_URL . 'assets/seo-admin.css', array(), WBWSEO_VERSION );
		wp_enqueue_script( 'wbwseo-admin', WBWSEO_URL . 'assets/seo-admin.js', array( 'jquery' ), WBWSEO_VERSION, true );
		wp_localize_script(
			'wbwseo-admin',
			'wbwseoAdmin',
			array(
				'choose' => __( 'Choose image', 'wbw-real-estate-seo' ),
				'use'    => __( 'Use this image', 'wbw-real-estate-seo' ),
			)
		);
	}

	public static function notice() {
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( (string) $screen->id, self::PAGE ) ) {
			return;
		}
		$other = WBWSEO_Core::other_plugin();
		if ( $other ) {
			/* translators: %s: SEO plugin name */
			echo '<div class="notice notice-info"><p>' . esc_html( sprintf( __( '%s is active. It keeps printing the title, description, social and robots tags, and its own organisation and breadcrumb schema. WBW Real Estate SEO adds property and agent schema, sitemap rules and URLs, and hands your property titles and descriptions to it (see "Working with other SEO plugins").', 'wbw-real-estate-seo' ), $other ) ) . '</p></div>';
		}
	}

	/* ------------------------------------------------------------ settings */

	public static function register() {
		register_setting( 'wbwseo_group', WBWSEO_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$def = WBWSEO_Core::defaults();
		$out = array();
		foreach ( $def as $k => $v ) {
			if ( is_array( $v ) ) {
				$out[ $k ] = array_values( array_filter( array_map( 'sanitize_title', (array) ( $in[ $k ] ?? array() ) ) ) );
			} elseif ( is_int( $v ) ) {
				$out[ $k ] = isset( $in[ $k ] ) ? absint( $in[ $k ] ) : 0;
			} elseif ( 'org_social' === $k ) {
				$out[ $k ] = implode( "\n", array_filter( array_map( 'esc_url_raw', array_map( 'trim', preg_split( '/\s+/', (string) ( $in[ $k ] ?? '' ) ) ) ) ) );
			} else {
				$out[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( wp_unslash( $in[ $k ] ) ) : $v;
			}
		}
		foreach ( array( 't_property', 'd_property', 't_location', 'd_location', 't_term', 'd_term', 't_agent', 'd_agent', 't_archive', 'd_archive', 'sep', 'crumbs_home', 'crumbs_sep' ) as $k ) {
			$out[ $k ] = self::tpl( wp_unslash( $in[ $k ] ?? '' ) );
			if ( '' === $out[ $k ] ) {
				$out[ $k ] = $def[ $k ];
			}
		}
		$out['url_structure'] = in_array( $out['url_structure'], array( 'base', 'location', 'purpose', 'type' ), true ) ? $out['url_structure'] : 'base';
		$out['integrate']     = in_array( $out['integrate'], array( 'custom', 'templates', 'off' ), true ) ? $out['integrate'] : 'custom';
		$out['twitter']       = in_array( $out['twitter'], array( '', 'summary', 'summary_large_image' ), true ) ? $out['twitter'] : 'summary_large_image';
		$out['org_type']      = in_array( $out['org_type'], array( 'RealEstateAgent', 'Organization', 'LocalBusiness' ), true ) ? $out['org_type'] : 'RealEstateAgent';
		$out['currency_code'] = strtoupper( preg_replace( '/[^A-Za-z]/', '', $out['currency_code'] ) );
		$out['org_email']     = sanitize_email( $out['org_email'] );
		WBWSEO_Core::clear_cache();
		return $out;
	}

	/** Like sanitize_text_field, but keeps %variables% (sanitize_text_field removes "%ba", "%be"…). */
	public static function tpl( $v ) {
		$v = wp_check_invalid_utf8( (string) $v );
		$v = wp_strip_all_tags( $v );
		return trim( preg_replace( '/\s+/u', ' ', $v ) );
	}

	private static function hero() {
		$title = __( 'WBW Real Estate SEO', 'wbw-real-estate-seo' );
		$tag   = __( 'Titles, descriptions, schema, breadcrumbs, sitemaps and URLs made for property websites.', 'wbw-real-estate-seo' );
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( $title, $tag, WBWSEO_VERSION, WBWSEO_SLUG, wbwseo_licensed() );
			return;
		}
		echo '<hr class="wp-header-end"><div class="wbwre-hero"><div class="wbwre-logo">WBW</div><div class="wbwre-hero-t"><h1>' . esc_html( $title ) . ' <span class="wbwre-ver">v' . esc_html( WBWSEO_VERSION ) . '</span></h1><p>' . esc_html( $tag ) . '</p></div></div>';
	}

	private static function field( $key, $label, $help = '', $type = 'text', $attrs = '' ) {
		$o = WBWSEO_Core::options();
		$n = WBWSEO_Core::OPTION . '[' . $key . ']';
		echo '<tr><th><label for="wbwseo_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'textarea' === $type ) {
			echo '<textarea id="wbwseo_' . esc_attr( $key ) . '" class="large-text" rows="2" name="' . esc_attr( $n ) . '" ' . $attrs . '>' . esc_textarea( $o[ $key ] ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( 'check' === $type ) {
			echo '<label><input type="checkbox" id="wbwseo_' . esc_attr( $key ) . '" name="' . esc_attr( $n ) . '" value="1" ' . checked( $o[ $key ], 1, false ) . '> ' . esc_html( $help ) . '</label>';
			$help = '';
		} elseif ( 'image' === $type ) {
			$src = $o[ $key ] ? wp_get_attachment_image_url( (int) $o[ $key ], 'medium' ) : '';
			echo '<div class="wbwseo-img" data-img><input type="hidden" name="' . esc_attr( $n ) . '" value="' . (int) $o[ $key ] . '"><img src="' . esc_url( $src ) . '" alt="" ' . ( $src ? '' : 'hidden' ) . '><button type="button" class="button" data-img-pick>' . esc_html__( 'Choose image', 'wbw-real-estate-seo' ) . '</button> <button type="button" class="button-link" data-img-clear>' . esc_html__( 'Remove', 'wbw-real-estate-seo' ) . '</button></div>';
		} else {
			echo '<input type="' . esc_attr( $type ) . '" id="wbwseo_' . esc_attr( $key ) . '" class="' . ( 'text' === $type ? 'large-text' : 'regular-text' ) . '" name="' . esc_attr( $n ) . '" value="' . esc_attr( $o[ $key ] ) . '" ' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( $help ) {
			echo '<p class="description">' . wp_kses_post( $help ) . '</p>';
		}
		echo '</td></tr>';
	}

	private static function example( $type ) {
		$args = array( 'post_type' => 'wbw_property', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids' );
		if ( 'property' === $type ) {
			$ids = get_posts( $args );
			return $ids ? array( 'type' => 'property', 'id' => $ids[0] ) : null;
		}
		if ( 'location' === $type ) {
			$t = get_terms( array( 'taxonomy' => 'wbw_property_location', 'number' => 1, 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
			return $t && ! is_wp_error( $t ) ? array( 'type' => 'location', 'id' => $t[0]->term_id ) : null;
		}
		if ( 'agent' === $type && post_type_exists( 'wbw_agent' ) ) {
			$ids = get_posts( array( 'post_type' => 'wbw_agent', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids' ) );
			return $ids ? array( 'type' => 'agent', 'id' => $ids[0] ) : null;
		}
		return null;
	}

	private static function preview( $c ) {
		if ( ! $c ) {
			return;
		}
		$t   = WBWSEO_Core::title( $c );
		$d   = WBWSEO_Core::description( $c );
		$url = WBWSEO_Core::canonical( $c );
		echo '<div class="wbwseo-serp"><small>' . esc_html__( 'Example from your site', 'wbw-real-estate-seo' ) . '</small><cite>' . esc_html( preg_replace( '#^https?://#', '', (string) $url ) ) . '</cite><strong>' . esc_html( $t ) . '</strong><p>' . esc_html( $d ) . '</p></div>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = WBWSEO_Core::options();
		$n = WBWSEO_Core::OPTION;
		echo '<div class="wrap wbwre-admin">';
		self::hero();
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#titles" class="is-active"><?php esc_html_e( 'Titles and descriptions', 'wbw-real-estate-seo' ); ?></a>
			<a href="#social"><?php esc_html_e( 'Social sharing', 'wbw-real-estate-seo' ); ?></a>
			<a href="#schema"><?php esc_html_e( 'Schema', 'wbw-real-estate-seo' ); ?></a>
			<a href="#urls"><?php esc_html_e( 'URLs and breadcrumbs', 'wbw-real-estate-seo' ); ?></a>
			<a href="#indexing"><?php esc_html_e( 'Indexing and sitemaps', 'wbw-real-estate-seo' ); ?></a>
			<a href="#check"><?php esc_html_e( 'SEO check', 'wbw-real-estate-seo' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-real-estate-seo' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwseo_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="titles">
				<p><?php echo wp_kses_post( __( 'Use the variables below. Text in <code>[square brackets]</code> is shown only when every variable inside it has a value, so a property without a price never shows "– ".', 'wbw-real-estate-seo' ) ); ?></p>
				<p class="wbwseo-vars"><code>%title%</code> <code>%price%</code> <code>%location%</code> <code>%city%</code> <code>%type%</code> <code>%purpose%</code> <code>%status%</code> <code>%beds%</code> <code>%baths%</code> <code>%size%</code> <code>%code%</code> <code>%excerpt%</code> <code>%term%</code> <code>%parent%</code> <code>%count%</code> <code>%term_desc%</code> <code>%agent_title%</code> <code>%agency%</code> <code>%site%</code> <code>%tagline%</code> <code>%sep%</code></p>
				<table class="form-table" role="presentation">
					<?php self::field( 'sep', __( 'Separator', 'wbw-real-estate-seo' ), __( 'Used for %sep%, for example – | · or »', 'wbw-real-estate-seo' ), 'text', 'style="max-width:80px"' ); ?>
					<tr><th colspan="2"><h3><?php esc_html_e( 'Properties', 'wbw-real-estate-seo' ); ?></h3></th></tr>
					<?php self::field( 't_property', __( 'SEO title', 'wbw-real-estate-seo' ) ); ?>
					<?php self::field( 'd_property', __( 'Meta description', 'wbw-real-estate-seo' ), '', 'textarea' ); ?>
					<tr><th></th><td><?php self::preview( self::example( 'property' ) ); ?></td></tr>
					<tr><th colspan="2"><h3><?php esc_html_e( 'Location pages', 'wbw-real-estate-seo' ); ?></h3></th></tr>
					<?php self::field( 't_location', __( 'SEO title', 'wbw-real-estate-seo' ) ); ?>
					<?php self::field( 'd_location', __( 'Meta description', 'wbw-real-estate-seo' ), __( 'Each location can have its own title, description, share image and introduction: Properties → Locations → edit a location.', 'wbw-real-estate-seo' ), 'textarea' ); ?>
					<tr><th></th><td><?php self::preview( self::example( 'location' ) ); ?></td></tr>
					<tr><th colspan="2"><h3><?php esc_html_e( 'Type and purpose pages', 'wbw-real-estate-seo' ); ?></h3></th></tr>
					<?php self::field( 't_term', __( 'SEO title', 'wbw-real-estate-seo' ) ); ?>
					<?php self::field( 'd_term', __( 'Meta description', 'wbw-real-estate-seo' ), '', 'textarea' ); ?>
					<tr><th colspan="2"><h3><?php esc_html_e( 'Agents and agencies', 'wbw-real-estate-seo' ); ?></h3></th></tr>
					<?php self::field( 't_agent', __( 'SEO title', 'wbw-real-estate-seo' ) ); ?>
					<?php self::field( 'd_agent', __( 'Meta description', 'wbw-real-estate-seo' ), '', 'textarea' ); ?>
					<tr><th></th><td><?php self::preview( self::example( 'agent' ) ); ?></td></tr>
					<tr><th colspan="2"><h3><?php esc_html_e( 'All properties page', 'wbw-real-estate-seo' ); ?></h3></th></tr>
					<?php self::field( 't_archive', __( 'SEO title', 'wbw-real-estate-seo' ) ); ?>
					<?php self::field( 'd_archive', __( 'Meta description', 'wbw-real-estate-seo' ), '', 'textarea' ); ?>
					<tr><th colspan="2"><h3><?php esc_html_e( 'Working with other SEO plugins', 'wbw-real-estate-seo' ); ?></h3></th></tr>
					<tr><th><label for="wbwseo_int"><?php esc_html_e( 'When Yoast, Rank Math or another SEO plugin is active', 'wbw-real-estate-seo' ); ?></label></th><td>
						<select id="wbwseo_int" name="<?php echo esc_attr( $n ); ?>[integrate]">
							<option value="custom" <?php selected( $o['integrate'], 'custom' ); ?>><?php esc_html_e( 'Send only titles and descriptions typed in the WBW SEO box', 'wbw-real-estate-seo' ); ?></option>
							<option value="templates" <?php selected( $o['integrate'], 'templates' ); ?>><?php esc_html_e( 'Send WBW templates too (they replace the other plugin\'s defaults)', 'wbw-real-estate-seo' ); ?></option>
							<option value="off" <?php selected( $o['integrate'], 'off' ); ?>><?php esc_html_e( 'Send nothing – the other plugin decides', 'wbw-real-estate-seo' ); ?></option>
						</select>
						<p class="description"><?php echo esc_html( WBWSEO_Core::other_plugin() ? sprintf( /* translators: %s: plugin */ __( 'Now active: %s.', 'wbw-real-estate-seo' ), WBWSEO_Core::other_plugin() ) : __( 'No other SEO plugin is active, so WBW Real Estate SEO prints all tags itself.', 'wbw-real-estate-seo' ) ); ?></p>
					</td></tr>
				</table>
			</section>

			<section class="wbwre-panel" data-panel="social">
				<table class="form-table" role="presentation">
					<?php self::field( 'og', __( 'Open Graph', 'wbw-real-estate-seo' ), __( 'Add title, description and image tags for Facebook, WhatsApp, LinkedIn and Telegram previews', 'wbw-real-estate-seo' ), 'check' ); ?>
					<tr><th><label for="wbwseo_tw"><?php esc_html_e( 'X (Twitter) card', 'wbw-real-estate-seo' ); ?></label></th><td><select id="wbwseo_tw" name="<?php echo esc_attr( $n ); ?>[twitter]">
						<option value="summary_large_image" <?php selected( $o['twitter'], 'summary_large_image' ); ?>><?php esc_html_e( 'Large image', 'wbw-real-estate-seo' ); ?></option>
						<option value="summary" <?php selected( $o['twitter'], 'summary' ); ?>><?php esc_html_e( 'Small image', 'wbw-real-estate-seo' ); ?></option>
						<option value="" <?php selected( $o['twitter'], '' ); ?>><?php esc_html_e( 'None', 'wbw-real-estate-seo' ); ?></option>
					</select></td></tr>
					<?php self::field( 'twitter_site', __( 'X username', 'wbw-real-estate-seo' ), __( 'Without @, optional.', 'wbw-real-estate-seo' ), 'text', 'style="max-width:240px"' ); ?>
					<?php self::field( 'default_image', __( 'Default share image', 'wbw-real-estate-seo' ), __( 'Used when a property, agent or location has no image. 1200 × 630 pixels is best.', 'wbw-real-estate-seo' ), 'image' ); ?>
				</table>
				<p class="description"><?php esc_html_e( 'Share image of a property: the image chosen in its SEO box, otherwise its featured image.', 'wbw-real-estate-seo' ); ?></p>
			</section>

			<section class="wbwre-panel" data-panel="schema">
				<table class="form-table" role="presentation">
					<?php self::field( 'schema_listing', __( 'Properties', 'wbw-real-estate-seo' ), __( 'RealEstateListing with price, address, map position, bedrooms, bathrooms, size and agent', 'wbw-real-estate-seo' ), 'check' ); ?>
					<?php self::field( 'schema_agent', __( 'Agents and agencies', 'wbw-real-estate-seo' ), __( 'RealEstateAgent with phone, email, languages, service areas and agency', 'wbw-real-estate-seo' ), 'check' ); ?>
					<?php self::field( 'schema_org', __( 'Your business', 'wbw-real-estate-seo' ), __( 'Organization schema on every property page (skipped when another SEO plugin already adds one)', 'wbw-real-estate-seo' ), 'check' ); ?>
					<?php self::field( 'schema_crumbs', __( 'Breadcrumbs', 'wbw-real-estate-seo' ), __( 'BreadcrumbList schema (skipped when another SEO plugin already adds one)', 'wbw-real-estate-seo' ), 'check' ); ?>
					<?php self::field( 'currency_code', __( 'Currency code', 'wbw-real-estate-seo' ), sprintf( /* translators: %s: code */ __( 'Three letters, for example BDT, USD, AED. Empty = guessed from your currency symbol (now: %s).', 'wbw-real-estate-seo' ), WBWSEO_Schema::currency() ), 'text', 'style="max-width:90px"' ); ?>
					<tr><th colspan="2"><h3><?php esc_html_e( 'Your business', 'wbw-real-estate-seo' ); ?></h3></th></tr>
					<tr><th><label for="wbwseo_ot"><?php esc_html_e( 'Type', 'wbw-real-estate-seo' ); ?></label></th><td><select id="wbwseo_ot" name="<?php echo esc_attr( $n ); ?>[org_type]">
						<?php foreach ( array( 'RealEstateAgent' => __( 'Real estate agency', 'wbw-real-estate-seo' ), 'LocalBusiness' => __( 'Local business', 'wbw-real-estate-seo' ), 'Organization' => __( 'Organisation (property portal)', 'wbw-real-estate-seo' ) ) as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $o['org_type'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?>
					</select></td></tr>
					<?php self::field( 'org_name', __( 'Name', 'wbw-real-estate-seo' ), __( 'Empty = your site title.', 'wbw-real-estate-seo' ) ); ?>
					<?php self::field( 'org_logo', __( 'Logo', 'wbw-real-estate-seo' ), __( 'Empty = your theme logo.', 'wbw-real-estate-seo' ), 'image' ); ?>
					<?php self::field( 'org_phone', __( 'Phone', 'wbw-real-estate-seo' ), '', 'text', 'style="max-width:260px"' ); ?>
					<?php self::field( 'org_email', __( 'Email', 'wbw-real-estate-seo' ), '', 'email' ); ?>
					<?php self::field( 'org_address', __( 'Street address', 'wbw-real-estate-seo' ) ); ?>
					<?php self::field( 'org_city', __( 'City', 'wbw-real-estate-seo' ), '', 'text', 'style="max-width:260px"' ); ?>
					<?php self::field( 'org_country', __( 'Country', 'wbw-real-estate-seo' ), __( 'Name or two-letter code, for example BD.', 'wbw-real-estate-seo' ), 'text', 'style="max-width:260px"' ); ?>
					<?php self::field( 'org_social', __( 'Social profiles', 'wbw-real-estate-seo' ), __( 'One web address per line (Facebook page, LinkedIn, YouTube, Instagram…).', 'wbw-real-estate-seo' ), 'textarea' ); ?>
				</table>
				<p><?php esc_html_e( 'Test a property page with Google\'s Rich Results Test or the Schema.org validator after saving.', 'wbw-real-estate-seo' ); ?></p>
			</section>

			<section class="wbwre-panel" data-panel="urls">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Property web addresses', 'wbw-real-estate-seo' ); ?></th><td>
						<?php
						$base = function_exists( 'wbw_pm_options' ) ? ( wbw_pm_options()['slug'] ?? 'property' ) : 'property';
						$ex   = array(
							'base'     => array( __( 'Simple', 'wbw-real-estate-seo' ), $base . '/3-bed-flat-in-gulshan/' ),
							'location' => array( __( 'With location', 'wbw-real-estate-seo' ), $base . '/dhaka/gulshan/3-bed-flat-in-gulshan/' ),
							'purpose'  => array( __( 'With purpose', 'wbw-real-estate-seo' ), $base . '/for-sale/3-bed-flat-in-gulshan/' ),
							'type'     => array( __( 'With type', 'wbw-real-estate-seo' ), $base . '/apartment/3-bed-flat-in-gulshan/' ),
						);
						foreach ( $ex as $k => $e ) {
							echo '<label class="wbwseo-radio"><input type="radio" name="' . esc_attr( $n ) . '[url_structure]" value="' . esc_attr( $k ) . '" ' . checked( $o['url_structure'], $k, false ) . '> <strong>' . esc_html( $e[0] ) . '</strong> <code>' . esc_html( home_url( '/' ) . $e[1] ) . '</code></label>';
						}
						?>
						<p class="description"><?php esc_html_e( 'The first part ("property") is set in Properties → Settings of WBW Property Manager. Old addresses keep working and are sent to the new one with a permanent (301) redirect. Choose once and keep it: changing addresses often is bad for search rankings.', 'wbw-real-estate-seo' ); ?></p>
					</td></tr>
					<?php self::field( 'crumbs_auto', __( 'Breadcrumbs', 'wbw-real-estate-seo' ), __( 'Show breadcrumbs above property, agent and agency pages automatically', 'wbw-real-estate-seo' ), 'check' ); ?>
					<?php self::field( 'crumbs_home', __( 'First link', 'wbw-real-estate-seo' ), '', 'text', 'style="max-width:200px"' ); ?>
					<?php self::field( 'crumbs_sep', __( 'Between links', 'wbw-real-estate-seo' ), __( 'Or place [wbw_breadcrumbs] anywhere in your theme or page.', 'wbw-real-estate-seo' ), 'text', 'style="max-width:80px"' ); ?>
				</table>
			</section>

			<section class="wbwre-panel" data-panel="indexing">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Keep out of search results', 'wbw-real-estate-seo' ); ?></th><td>
						<p><?php esc_html_e( 'Properties with these statuses get "noindex" and leave the sitemap:', 'wbw-real-estate-seo' ); ?></p>
						<div class="wbwre-checks">
						<?php
						$st = taxonomy_exists( 'wbw_property_status' ) ? get_terms( array( 'taxonomy' => 'wbw_property_status', 'hide_empty' => false ) ) : array();
						if ( ! $st || is_wp_error( $st ) ) {
							$st = array( (object) array( 'slug' => 'sold', 'name' => 'Sold' ), (object) array( 'slug' => 'rented', 'name' => 'Rented' ) );
						}
						foreach ( $st as $t ) {
							echo '<label><input type="checkbox" name="' . esc_attr( $n ) . '[noindex_status][]" value="' . esc_attr( $t->slug ) . '" ' . checked( in_array( $t->slug, (array) $o['noindex_status'], true ), true, false ) . '> ' . esc_html( $t->name ) . '</label>';
						}
						?>
						</div>
						<p class="description"><?php esc_html_e( 'Expired listings become drafts in WBW Property Manager, so they are never in search results. Single properties, agents and locations can also be hidden in their SEO box.', 'wbw-real-estate-seo' ); ?></p>
					</td></tr>
					<?php self::field( 'noindex_empty', __( 'Empty locations', 'wbw-real-estate-seo' ), __( 'Keep location, type and purpose pages with no properties out of search results', 'wbw-real-estate-seo' ), 'check' ); ?>
					<?php self::field( 'noindex_filter', __( 'Filtered results', 'wbw-real-estate-seo' ), __( 'Keep search and filter result pages (addresses with ?price=…, ?beds=…) out of search results', 'wbw-real-estate-seo' ), 'check' ); ?>
				</table>
				<p>
					<?php
					if ( WBWSEO_Core::other_plugin() ) {
						/* translators: %s: plugin */
						echo esc_html( sprintf( __( 'Sitemap: %s makes the sitemap; hidden properties and agents are left out of it automatically.', 'wbw-real-estate-seo' ), WBWSEO_Core::other_plugin() ) );
					} else {
						echo esc_html__( 'Sitemap: WordPress\'s own sitemap includes properties, agents, agencies, locations, types and purposes; hidden items, empty terms, statuses and amenities are left out.', 'wbw-real-estate-seo' ) . ' <a href="' . esc_url( home_url( '/wp-sitemap.xml' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open sitemap', 'wbw-real-estate-seo' ) . '</a>';
					}
					?>
				</p>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-real-estate-seo' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="check"><?php self::check(); ?></section>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	/* ------------------------------------------------------------ SEO check */

	private static function check() {
		$ids = get_posts( array( 'post_type' => 'wbw_property', 'post_status' => 'publish', 'posts_per_page' => 400, 'fields' => 'ids', 'no_found_rows' => true ) );
		$by_t = array();
		$by_d = array();
		$rows = array();
		foreach ( $ids as $id ) {
			$c = array( 'type' => 'property', 'id' => $id );
			$t = WBWSEO_Core::title( $c );
			$d = WBWSEO_Core::description( $c );
			$by_t[ mb_strtolower( $t ) ][] = $id;
			$by_d[ mb_strtolower( $d ) ][] = $id;
			$rows[ $id ] = array( $t, $d, get_post_thumbnail_id( $id ), WBWSEO_Core::noindex_reason( $c ) );
		}
		$issues = array();
		foreach ( $rows as $id => $r ) {
			$list = array();
			if ( count( $by_t[ mb_strtolower( $r[0] ) ] ) > 1 ) {
				/* translators: %d: count */
				$list[] = array( 'bad', sprintf( __( 'Same SEO title as %d other properties', 'wbw-real-estate-seo' ), count( $by_t[ mb_strtolower( $r[0] ) ] ) - 1 ) );
			}
			if ( '' !== $r[1] && count( $by_d[ mb_strtolower( $r[1] ) ] ) > 1 ) {
				/* translators: %d: count */
				$list[] = array( 'bad', sprintf( __( 'Same meta description as %d other properties', 'wbw-real-estate-seo' ), count( $by_d[ mb_strtolower( $r[1] ) ] ) - 1 ) );
			}
			if ( mb_strlen( $r[0] ) > 65 ) {
				/* translators: %d: characters */
				$list[] = array( 'warn', sprintf( __( 'Title is long (%d characters) – Google may cut it', 'wbw-real-estate-seo' ), mb_strlen( $r[0] ) ) );
			}
			if ( mb_strlen( $r[1] ) < 70 ) {
				$list[] = array( 'warn', __( 'Description is short – write a longer property description or excerpt', 'wbw-real-estate-seo' ) );
			}
			if ( ! $r[2] ) {
				$list[] = array( 'warn', __( 'No featured image – shares and image search have nothing to show', 'wbw-real-estate-seo' ) );
			}
			if ( $r[3] ) {
				/* translators: %s: reason */
				$list[] = array( 'info', sprintf( __( 'Hidden from search results (%s)', 'wbw-real-estate-seo' ), $r[3] ) );
			}
			if ( $list ) {
				$issues[ $id ] = $list;
			}
		}
		$dupes = count(
			array_filter(
				$by_t,
				static function ( $v ) {
					return count( $v ) > 1;
				}
			)
		);
		/* translators: 1: properties, 2: with issues, 3: duplicate title groups */
		echo '<div class="wbwseo-score"><div><strong>' . count( $ids ) . '</strong><span>' . esc_html__( 'published properties checked', 'wbw-real-estate-seo' ) . '</span></div><div><strong>' . count( $issues ) . '</strong><span>' . esc_html__( 'with something to improve', 'wbw-real-estate-seo' ) . '</span></div><div class="' . ( $dupes ? 'bad' : '' ) . '"><strong>' . (int) $dupes . '</strong><span>' . esc_html__( 'groups of duplicate titles', 'wbw-real-estate-seo' ) . '</span></div></div>';
		if ( ! $issues ) {
			echo '<p class="wbwseo-ok">✓ ' . esc_html__( 'No problems found. Every published property has its own title and description.', 'wbw-real-estate-seo' ) . '</p>';
			return;
		}
		echo '<p class="description">' . esc_html__( 'Fix duplicates by adding something that makes each listing different (floor, road, size or code) to its title, or by typing a title in its SEO box. Adding %location% and %price% to the title template already helps a lot.', 'wbw-real-estate-seo' ) . '</p>';
		echo '<table class="widefat striped wbwseo-checklist"><thead><tr><th>' . esc_html__( 'Property', 'wbw-real-estate-seo' ) . '</th><th>' . esc_html__( 'SEO title', 'wbw-real-estate-seo' ) . '</th><th>' . esc_html__( 'Notes', 'wbw-real-estate-seo' ) . '</th></tr></thead><tbody>';
		foreach ( $issues as $id => $list ) {
			echo '<tr><td><a href="' . esc_url( get_edit_post_link( $id ) ) . '#wbwseo_box">' . esc_html( get_the_title( $id ) ) . '</a></td><td>' . esc_html( $rows[ $id ][0] ) . '</td><td>';
			foreach ( $list as $l ) {
				echo '<span class="wbwseo-flag ' . esc_attr( $l[0] ) . '">' . esc_html( $l[1] ) . '</span>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Check the templates', 'wbw-real-estate-seo' ); ?></h4><p><?php esc_html_e( 'Titles and descriptions are made for every property from its title, type, location and price. Look at the example and adjust the words.', 'wbw-real-estate-seo' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Add your business', 'wbw-real-estate-seo' ); ?></h4><p><?php esc_html_e( 'Schema tab: name, logo, phone and address. Social tab: a default share image.', 'wbw-real-estate-seo' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Fine-tune important pages', 'wbw-real-estate-seo' ); ?></h4><p><?php esc_html_e( 'Use the SEO box under a property or agent, or edit a location, to type your own title, description and share image.', 'wbw-real-estate-seo' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Run the SEO check', 'wbw-real-estate-seo' ); ?></h4><p><?php esc_html_e( 'It lists duplicate titles, short descriptions and missing images so every listing can rank on its own.', 'wbw-real-estate-seo' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'What is added to your pages', 'wbw-real-estate-seo' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'SEO title and meta description for properties, locations, types, purposes, agents and agencies', 'wbw-real-estate-seo' ); ?></li>
				<li><?php esc_html_e( 'Canonical address (your own one per item if you need it)', 'wbw-real-estate-seo' ); ?></li>
				<li><?php esc_html_e( 'Open Graph and X card with share image and price', 'wbw-real-estate-seo' ); ?></li>
				<li><?php esc_html_e( 'RealEstateListing, RealEstateAgent, Organization and BreadcrumbList schema', 'wbw-real-estate-seo' ); ?></li>
				<li><?php esc_html_e( 'Breadcrumbs: Home › Properties › Dhaka › Gulshan › Property', 'wbw-real-estate-seo' ); ?></li>
				<li><?php esc_html_e( 'noindex for sold or rented listings, empty locations and filtered results', 'wbw-real-estate-seo' ); ?></li>
				<li><?php esc_html_e( 'Sitemap rules for WordPress, Yoast, Rank Math, All in One SEO and SEOPress', 'wbw-real-estate-seo' ); ?></li>
				<li><?php esc_html_e( 'Property addresses with location, type or purpose, with redirects from old addresses', 'wbw-real-estate-seo' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'With Yoast SEO, Rank Math or another SEO plugin', 'wbw-real-estate-seo' ); ?></h3>
			<p><?php esc_html_e( 'Keep both. The other plugin keeps printing the meta tags, organisation and breadcrumb schema, so nothing appears twice. WBW Real Estate SEO adds the property and agent schema, which general SEO plugins do not make, and removes hidden listings from their sitemap. If the other plugin also adds a schema type to properties (for example Article), set it to "None" for Properties there.', 'wbw-real-estate-seo' ); ?></p>
			<h3><?php esc_html_e( 'Shortcode', 'wbw-real-estate-seo' ); ?></h3>
			<div class="wbwre-sc">[wbw_breadcrumbs]</div>
			<p><a href="https://webbuilderwordpress.com/wbw-real-estate-seo-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-real-estate-seo' ); ?></a></p>
		</div>
		<?php
	}

	/* ------------------------------------------------------------ SEO box */

	public static function boxes() {
		foreach ( array( 'wbw_property', 'wbw_agent', 'wbw_agency' ) as $pt ) {
			add_meta_box( 'wbwseo_box', __( 'SEO – search and sharing', 'wbw-real-estate-seo' ), array( __CLASS__, 'box' ), $pt, 'normal', 'low' );
		}
	}

	public static function box( $post ) {
		$m    = WBWSEO_Core::item( $post->ID );
		$type = 'wbw_property' === $post->post_type ? 'property' : ( 'wbw_agent' === $post->post_type ? 'agent' : 'agency' );
		$c    = array( 'type' => $type, 'id' => $post->ID );
		$auto_t = 'publish' === $post->post_status ? WBWSEO_Core::render( WBWSEO_Core::opt( 'property' === $type ? 't_property' : 't_agent' ), WBWSEO_Core::vars( $c ) ) : '';
		$auto_d = 'publish' === $post->post_status ? WBWSEO_Core::trim_desc( WBWSEO_Core::render( WBWSEO_Core::opt( 'property' === $type ? 'd_property' : 'd_agent' ), WBWSEO_Core::vars( $c ) ) ) : '';
		wp_nonce_field( 'wbwseo_item', 'wbwseo_nonce' );
		$src = $m['image'] ? wp_get_attachment_image_url( (int) $m['image'], 'medium' ) : '';
		?>
		<div class="wbwseo-box" data-seo-box>
			<div class="wbwseo-serp" data-serp><cite><?php echo esc_html( preg_replace( '#^https?://#', '', (string) get_permalink( $post ) ) ); ?></cite><strong data-serp-t><?php echo esc_html( $m['title'] ? WBWSEO_Core::title( $c ) : $auto_t ); ?></strong><p data-serp-d><?php echo esc_html( $m['desc'] ? WBWSEO_Core::description( $c ) : $auto_d ); ?></p></div>
			<p><label for="wbwseo_t"><strong><?php esc_html_e( 'SEO title', 'wbw-real-estate-seo' ); ?></strong> <span class="wbwseo-count" data-count="60"></span></label>
			<input id="wbwseo_t" class="large-text" type="text" name="wbwseo[title]" value="<?php echo esc_attr( $m['title'] ); ?>" placeholder="<?php echo esc_attr( $auto_t ? $auto_t : __( 'Made from the template after publishing', 'wbw-real-estate-seo' ) ); ?>" data-seo-t></p>
			<p><label for="wbwseo_d"><strong><?php esc_html_e( 'Meta description', 'wbw-real-estate-seo' ); ?></strong> <span class="wbwseo-count" data-count="158"></span></label>
			<textarea id="wbwseo_d" class="large-text" rows="2" name="wbwseo[desc]" placeholder="<?php echo esc_attr( $auto_d ); ?>" data-seo-d><?php echo esc_textarea( $m['desc'] ); ?></textarea>
			<span class="description"><?php esc_html_e( 'Leave empty to use the template. Variables such as %price% and %location% work here too.', 'wbw-real-estate-seo' ); ?></span></p>
			<div class="wbwseo-two">
				<div><strong><?php esc_html_e( 'Share image', 'wbw-real-estate-seo' ); ?></strong>
					<div class="wbwseo-img" data-img><input type="hidden" name="wbwseo[image]" value="<?php echo (int) $m['image']; ?>"><img src="<?php echo esc_url( $src ); ?>" alt="" <?php echo $src ? '' : 'hidden'; ?>><button type="button" class="button" data-img-pick><?php esc_html_e( 'Choose image', 'wbw-real-estate-seo' ); ?></button> <button type="button" class="button-link" data-img-clear><?php esc_html_e( 'Remove', 'wbw-real-estate-seo' ); ?></button></div>
					<span class="description"><?php esc_html_e( 'Empty = the featured image.', 'wbw-real-estate-seo' ); ?></span>
				</div>
				<div>
					<p><label for="wbwseo_c"><strong><?php esc_html_e( 'Canonical address', 'wbw-real-estate-seo' ); ?></strong></label><input id="wbwseo_c" class="large-text" type="url" name="wbwseo[canonical]" value="<?php echo esc_attr( $m['canonical'] ); ?>" placeholder="<?php echo esc_attr( get_permalink( $post ) ); ?>"><span class="description"><?php esc_html_e( 'Only if the same listing is published at another address that should rank instead.', 'wbw-real-estate-seo' ); ?></span></p>
					<p><label><input type="checkbox" name="wbwseo[noindex]" value="1" <?php checked( $m['noindex'], 1 ); ?>> <?php esc_html_e( 'Hide from search results (noindex) and the sitemap', 'wbw-real-estate-seo' ); ?></label><br>
					<label><input type="checkbox" name="wbwseo[nosnippet]" value="1" <?php checked( $m['nosnippet'], 1 ); ?>> <?php esc_html_e( 'No text snippet in search results', 'wbw-real-estate-seo' ); ?></label></p>
					<?php
					$why = 'publish' === $post->post_status ? WBWSEO_Core::noindex_reason( $c ) : '';
					if ( $why && ! $m['noindex'] ) {
						/* translators: %s: reason */
						echo '<p class="wbwseo-flag info">' . esc_html( sprintf( __( 'Hidden from search results now: %s.', 'wbw-real-estate-seo' ), $why ) ) . '</p>';
					}
					?>
				</div>
			</div>
		</div>
		<?php
	}

	public static function save_item( $post_id, $post ) {
		if ( ! in_array( $post->post_type, array( 'wbw_property', 'wbw_agent', 'wbw_agency' ), true ) || ! isset( $_POST['wbwseo_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwseo_nonce'] ) ), 'wbwseo_item' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in  = isset( $_POST['wbwseo'] ) && is_array( $_POST['wbwseo'] ) ? wp_unslash( $_POST['wbwseo'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$out = array(
			'title'     => self::tpl( $in['title'] ?? '' ),
			'desc'      => self::tpl( $in['desc'] ?? '' ),
			'canonical' => esc_url_raw( $in['canonical'] ?? '' ),
			'image'     => absint( $in['image'] ?? 0 ),
			'noindex'   => empty( $in['noindex'] ) ? 0 : 1,
			'nosnippet' => empty( $in['nosnippet'] ) ? 0 : 1,
		);
		if ( array_filter( $out ) ) {
			update_post_meta( $post_id, WBWSEO_Core::META, $out );
		} else {
			delete_post_meta( $post_id, WBWSEO_Core::META );
		}
		WBWSEO_Core::clear_cache();
	}

	/* ------------------------------------------------------------ terms */

	public static function term_fields( $term, $tax ) {
		$m   = WBWSEO_Core::term( $term->term_id );
		$src = $m['image'] ? wp_get_attachment_image_url( (int) $m['image'], 'medium' ) : '';
		wp_nonce_field( 'wbwseo_term', 'wbwseo_tnonce' );
		?>
		<tr class="form-field"><th colspan="2"><h2><?php esc_html_e( 'SEO – search and sharing', 'wbw-real-estate-seo' ); ?></h2></th></tr>
		<tr class="form-field"><th><label for="wbwseo_tt"><?php esc_html_e( 'SEO title', 'wbw-real-estate-seo' ); ?></label></th><td><input id="wbwseo_tt" type="text" name="wbwseo_term[title]" value="<?php echo esc_attr( $m['title'] ); ?>" placeholder="<?php echo esc_attr( WBWSEO_Core::render( WBWSEO_Core::opt( 'wbw_property_location' === $tax ? 't_location' : 't_term' ), WBWSEO_Core::vars( array( 'type' => 'wbw_property_location' === $tax ? 'location' : 'term', 'id' => $term->term_id ) ) ) ); ?>"></td></tr>
		<tr class="form-field"><th><label for="wbwseo_td"><?php esc_html_e( 'Meta description', 'wbw-real-estate-seo' ); ?></label></th><td><textarea id="wbwseo_td" rows="2" name="wbwseo_term[desc]"><?php echo esc_textarea( $m['desc'] ); ?></textarea><p class="description"><?php esc_html_e( 'Leave empty to use the template from Properties → SEO.', 'wbw-real-estate-seo' ); ?></p></td></tr>
		<tr class="form-field"><th><?php esc_html_e( 'Share image', 'wbw-real-estate-seo' ); ?></th><td><div class="wbwseo-img" data-img><input type="hidden" name="wbwseo_term[image]" value="<?php echo (int) $m['image']; ?>"><img src="<?php echo esc_url( $src ); ?>" alt="" <?php echo $src ? '' : 'hidden'; ?>><button type="button" class="button" data-img-pick><?php esc_html_e( 'Choose image', 'wbw-real-estate-seo' ); ?></button> <button type="button" class="button-link" data-img-clear><?php esc_html_e( 'Remove', 'wbw-real-estate-seo' ); ?></button></div></td></tr>
		<tr class="form-field"><th><?php esc_html_e( 'Search results', 'wbw-real-estate-seo' ); ?></th><td><label><input type="checkbox" name="wbwseo_term[noindex]" value="1" <?php checked( $m['noindex'], 1 ); ?> style="width:auto"> <?php esc_html_e( 'Hide this page from search results and the sitemap', 'wbw-real-estate-seo' ); ?></label></td></tr>
		<?php
	}

	public static function save_term( $term_id ) {
		if ( ! isset( $_POST['wbwseo_tnonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwseo_tnonce'] ) ), 'wbwseo_term' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$in  = isset( $_POST['wbwseo_term'] ) && is_array( $_POST['wbwseo_term'] ) ? wp_unslash( $_POST['wbwseo_term'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$out = array(
			'title'   => self::tpl( $in['title'] ?? '' ),
			'desc'    => self::tpl( $in['desc'] ?? '' ),
			'image'   => absint( $in['image'] ?? 0 ),
			'noindex' => empty( $in['noindex'] ) ? 0 : 1,
		);
		if ( array_filter( $out ) ) {
			update_term_meta( $term_id, WBWSEO_Core::META, $out );
		} else {
			delete_term_meta( $term_id, WBWSEO_Core::META );
		}
	}
}
