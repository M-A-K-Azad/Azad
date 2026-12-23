<?php
/**
 * Front end: agent and agency profile pages, the agent directory, agency list and cards.
 *
 * @package WBWAgentManager
 */

defined( 'ABSPATH' ) || exit;

class WBWAG_Front {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'shortcodes' ) );
		add_action( 'init', array( __CLASS__, 'blocks' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_filter( 'the_content', array( __CLASS__, 'profile' ), 20 );
	}

	public static function shortcodes() {
		add_shortcode( 'wbw_agents', array( __CLASS__, 'agents_shortcode' ) );
		add_shortcode( 'wbw_agencies', array( __CLASS__, 'agencies_shortcode' ) );
		add_shortcode( 'wbw_agent_card', array( __CLASS__, 'agent_card_shortcode' ) );
	}

	public static function blocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script( 'wbwag-block', WBWAG_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWAG_VERSION, true );
		register_block_type(
			'wbw/agents',
			array(
				'editor_script'   => 'wbwag-block',
				'render_callback' => array( __CLASS__, 'agents_shortcode' ),
				'attributes'      => array(
					'columns'  => array( 'type' => 'number', 'default' => 0 ),
					'per_page' => array( 'type' => 'number', 'default' => 0 ),
					'agency'   => array( 'type' => 'string', 'default' => '' ),
					'verified' => array( 'type' => 'boolean', 'default' => false ),
					'search'   => array( 'type' => 'boolean', 'default' => true ),
				),
			)
		);
		register_block_type(
			'wbw/agencies',
			array(
				'editor_script'   => 'wbwag-block',
				'render_callback' => array( __CLASS__, 'agencies_shortcode' ),
				'attributes'      => array(
					'columns'  => array( 'type' => 'number', 'default' => 0 ),
					'per_page' => array( 'type' => 'number', 'default' => 0 ),
				),
			)
		);
	}

	public static function register_assets() {
		wp_register_style( 'wbwag', WBWAG_URL . 'assets/agents.css', array(), WBWAG_VERSION );
		$o = WBWAG_Core::options();
		wp_add_inline_style( 'wbwag', '.wbwag{--wbwag-accent:' . sanitize_hex_color( $o['accent'] ) . '}' );
	}

	public static function enqueue() {
		if ( ! wp_style_is( 'wbwag', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_style( 'wbwag' );
	}

	/* ------------------------------------------------------------ helpers */

	private static function icon( $name ) {
		$p = array(
			'phone' => 'M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1z',
			'wa'    => 'M12 2a10 10 0 0 0-8.6 15l-1.3 4.9 5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .1-3.2-.8-2.7-1.1-4.4-3.9-4.6-4.1-.1-.2-1.1-1.4-1.1-2.7s.7-1.9.9-2.2c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 1.9c.1.2.1.3 0 .5l-.3.5-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.6-.1 1.2z',
			'mail'  => 'M3 5h18c.6 0 1 .4 1 1v12c0 .6-.4 1-1 1H3c-.6 0-1-.4-1-1V6c0-.6.4-1 1-1zm9 7.2L4 7.3V17h16V7.3l-8 4.9z',
			'web'   => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm6.9 6h-3a15.7 15.7 0 0 0-1.3-3.6A8 8 0 0 1 18.9 8zM12 4c.8 1.2 1.5 2.5 1.9 4h-3.8c.4-1.5 1.1-2.8 1.9-4zM4.3 14a8.2 8.2 0 0 1 0-4h3.4a16.5 16.5 0 0 0 0 4H4.3zm.8 2h3c.3 1.3.8 2.5 1.3 3.6A8 8 0 0 1 5.1 16zm3-8h-3a8 8 0 0 1 4.3-3.6C8.9 5.5 8.4 6.7 8.1 8zM12 20c-.8-1.2-1.5-2.5-1.9-4h3.8c-.4 1.5-1.1 2.8-1.9 4zm2.3-6H9.7a14.7 14.7 0 0 1 0-4h4.6a14.7 14.7 0 0 1 0 4zm.3 5.6c.5-1.1 1-2.3 1.3-3.6h3a8 8 0 0 1-4.3 3.6zm1.7-5.6a16.5 16.5 0 0 0 0-4h3.4a8.2 8.2 0 0 1 0 4h-3.4z',
			'pin'   => 'M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z',
			'check' => 'M12 2l2.4 2 3.1-.3.8 3 2.7 1.6-1.2 2.9 1.2 2.9-2.7 1.6-.8 3-3.1-.3L12 22l-2.4-2-3.1.3-.8-3L3 15.7l1.2-2.9L3 9.9l2.7-1.6.8-3 3.1.3L12 2zm-1.2 13.2l5.7-5.7-1.4-1.4-4.3 4.3-2.1-2.1-1.4 1.4 3.5 3.5z',
		);
		return '<svg class="wbwag-i" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="' . esc_attr( $p[ $name ] ) . '"/></svg>';
	}

	public static function digits( $n ) {
		return preg_replace( '/[^0-9+]/', '', (string) $n );
	}

	public static function badge() {
		$label = WBWAG_Core::options()['verified_label'];
		return '<span class="wbwag-verified" title="' . esc_attr( $label ) . '">' . self::icon( 'check' ) . '<span>' . esc_html( $label ) . '</span></span>';
	}

	private static function contact_buttons( $a, $big = false ) {
		$h  = '';
		$wa = self::digits( $a['whatsapp'] ? $a['whatsapp'] : $a['phone'] );
		if ( $a['phone'] ) {
			$h .= '<a class="wbwag-btn is-call" href="' . esc_url( 'tel:' . self::digits( $a['phone'] ) ) . '" title="' . esc_attr( $a['phone'] ) . '">' . self::icon( 'phone' ) . '<span>' . esc_html( $big ? $a['phone'] : __( 'Call', 'wbw-agent-manager' ) ) . '</span></a>';
		}
		if ( $wa ) {
			$h .= '<a class="wbwag-btn is-wa" href="' . esc_url( 'https://wa.me/' . ltrim( $wa, '+' ) ) . '" target="_blank" rel="noopener" title="WhatsApp">' . self::icon( 'wa' ) . '<span>' . esc_html__( 'WhatsApp', 'wbw-agent-manager' ) . '</span></a>';
		}
		if ( $big && $a['email'] ) {
			$h .= '<a class="wbwag-btn is-mail" href="' . esc_attr( 'mailto:' . antispambot( $a['email'] ) ) . '">' . self::icon( 'mail' ) . '<span>' . esc_html__( 'Email', 'wbw-agent-manager' ) . '</span></a>';
		}
		if ( $big && ! empty( $a['website'] ) ) {
			$h .= '<a class="wbwag-btn is-web" href="' . esc_url( $a['website'] ) . '" target="_blank" rel="noopener">' . self::icon( 'web' ) . '<span>' . esc_html__( 'Website', 'wbw-agent-manager' ) . '</span></a>';
		}
		return $h;
	}

	private static function avatar( $image_id, $name, $class, $size = 'medium' ) {
		if ( $image_id ) {
			return wp_get_attachment_image( $image_id, $size, false, array( 'class' => $class, 'alt' => $name, 'loading' => 'lazy' ) );
		}
		return '<span class="' . esc_attr( $class ) . ' is-letter" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $name, 0, 1 ) ) ) . '</span>';
	}

	/* ------------------------------------------------------------ cards */

	/** One agent card for the directory. */
	public static function agent_card( $id ) {
		$a = WBWAG_Core::agent( $id );
		if ( ! $a || ! $a['live'] ) {
			return '';
		}
		$o = WBWAG_Core::options();
		$h  = '<article class="wbwag-card">';
		$h .= '<a class="wbwag-card-photo" href="' . esc_url( $a['url'] ) . '" tabindex="-1" aria-hidden="true">' . self::avatar( $a['photo'], $a['name'], 'wbwag-photo', 'medium_large' ) . '</a>';
		$h .= '<div class="wbwag-card-body">';
		$h .= '<h3 class="wbwag-card-name"><a href="' . esc_url( $a['url'] ) . '">' . esc_html( $a['name'] ) . '</a>' . ( $a['verified'] ? self::badge() : '' ) . '</h3>';
		$h .= (string) apply_filters( 'wbwag_card_extra', '', $a, 'agent' );
		$sub = array_filter( array( $a['title'], $a['agency_name'] ) );
		if ( $sub ) {
			$h .= '<p class="wbwag-card-sub">' . esc_html( implode( ' · ', $sub ) ) . '</p>';
		}
		if ( $o['show_count'] ) {
			/* translators: %s: number of properties */
			$h .= '<p class="wbwag-card-count">' . esc_html( sprintf( _n( '%s property', '%s properties', $a['count'], 'wbw-agent-manager' ), number_format_i18n( $a['count'] ) ) ) . '</p>';
		}
		$h .= '<div class="wbwag-card-btns">' . self::contact_buttons( $a ) . '<a class="wbwag-btn is-ghost" href="' . esc_url( $a['url'] ) . '">' . esc_html__( 'View profile', 'wbw-agent-manager' ) . '</a></div>';
		return $h . '</div></article>';
	}

	public static function agency_card( $id ) {
		$a = WBWAG_Core::agency( $id );
		if ( ! $a || ! $a['live'] ) {
			return '';
		}
		$props = count( WBWAG_Core::agent_property_ids( $a['agents'] ) );
		$h     = '<article class="wbwag-card is-agency">';
		$h    .= '<a class="wbwag-card-logo" href="' . esc_url( $a['url'] ) . '" tabindex="-1" aria-hidden="true">' . self::avatar( $a['logo'], $a['name'], 'wbwag-logo', 'medium' ) . '</a>';
		$h    .= '<div class="wbwag-card-body">';
		$h    .= '<h3 class="wbwag-card-name"><a href="' . esc_url( $a['url'] ) . '">' . esc_html( $a['name'] ) . '</a>' . ( $a['verified'] ? self::badge() : '' ) . '</h3>';
		$h    .= (string) apply_filters( 'wbwag_card_extra', '', $a, 'agency' );
		if ( $a['address'] ) {
			$h .= '<p class="wbwag-card-sub">' . esc_html( $a['address'] ) . '</p>';
		}
		/* translators: 1: number of agents 2: number of properties */
		$h .= '<p class="wbwag-card-count">' . esc_html( sprintf( __( '%1$s agents · %2$s properties', 'wbw-agent-manager' ), number_format_i18n( count( $a['agents'] ) ), number_format_i18n( $props ) ) ) . '</p>';
		$h .= '<div class="wbwag-card-btns">' . self::contact_buttons( $a ) . '<a class="wbwag-btn is-ghost" href="' . esc_url( $a['url'] ) . '">' . esc_html__( 'View agency', 'wbw-agent-manager' ) . '</a></div>';
		return $h . '</div></article>';
	}

	/* ------------------------------------------------------------ properties grid */

	private static function properties_grid( $ids, $columns = 3 ) {
		if ( ! $ids ) {
			return '<p class="wbwag-empty">' . esc_html__( 'No properties listed right now.', 'wbw-agent-manager' ) . '</p>';
		}
		$listings = class_exists( 'WBWPL_Render' );
		if ( $listings ) {
			WBWPL_Render::enqueue();
		} elseif ( wp_style_is( 'wbwpm', 'registered' ) ) {
			wp_enqueue_style( 'wbwpm' );
		}
		$h = '<div class="wbwag-props" style="--wbwag-pcols:' . (int) $columns . '">';
		foreach ( $ids as $pid ) {
			$h .= $listings ? WBWPL_Render::card( $pid, array( 'layout' => 'grid' ) ) : ( class_exists( 'WBWPM_Frontend' ) ? WBWPM_Frontend::card( $pid ) : '' );
		}
		return $h . '</div>';
	}

	/* ------------------------------------------------------------ profile pages */

	public static function profile( $content ) {
		if ( ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		if ( is_singular( WBWAG_Core::AGENT ) ) {
			return self::agent_profile( get_the_ID(), $content );
		}
		if ( is_singular( WBWAG_Core::AGENCY ) ) {
			return self::agency_profile( get_the_ID(), $content );
		}
		return $content;
	}

	private static function facts( $rows ) {
		$rows = array_filter( $rows, static function ( $v ) {
			return '' !== (string) $v;
		} );
		if ( ! $rows ) {
			return '';
		}
		$h = '<dl class="wbwag-facts">';
		foreach ( $rows as $label => $value ) {
			$h .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . wp_kses_post( $value ) . '</dd></div>';
		}
		return $h . '</dl>';
	}

	private static function social( $a ) {
		$h = '';
		foreach ( array( 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn' ) as $k => $label ) {
			if ( ! empty( $a[ $k ] ) ) {
				$h .= '<a href="' . esc_url( $a[ $k ] ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
			}
		}
		return $h ? '<p class="wbwag-social">' . $h . '</p>' : '';
	}

	public static function agent_profile( $id, $content ) {
		$a = WBWAG_Core::agent( $id );
		if ( ! $a ) {
			return $content;
		}
		self::enqueue();
		$o     = WBWAG_Core::options();
		$ids   = WBWAG_Core::agent_property_ids( $id, max( 1, (int) $o['profile_props'] ) );
		$agency = $a['agency_name'] ? '<a href="' . esc_url( $a['agency_url'] ) . '">' . esc_html( $a['agency_name'] ) . '</a>' : '';
		$h  = '<div class="wbwag wbwag-profile">';
		$h .= '<section class="wbwag-head">';
		$h .= self::avatar( $a['photo'], $a['name'], 'wbwag-head-photo', 'medium_large' );
		$h .= '<div class="wbwag-head-t">';
		$h .= '<p class="wbwag-head-name">' . esc_html( $a['name'] ) . ( $a['verified'] ? self::badge() : '' ) . '</p>';
		$h .= (string) apply_filters( 'wbwag_head_extra', '', $a, 'agent' );
		if ( $a['title'] || $agency ) {
			$h .= '<p class="wbwag-head-sub">' . esc_html( $a['title'] ) . ( $a['title'] && $agency ? ' · ' : '' ) . $agency . '</p>';
		}
		$h .= '<div class="wbwag-card-btns">' . self::contact_buttons( $a, true ) . '</div>';
		$h .= self::social( $a );
		$h .= '</div></section>';
		$h .= self::facts(
			array(
				__( 'Properties', 'wbw-agent-manager' )      => number_format_i18n( $a['count'] ),
				__( 'Experience', 'wbw-agent-manager' )      => '' !== (string) $a['experience'] ? sprintf( /* translators: %s: years */ _n( '%s year', '%s years', (int) $a['experience'], 'wbw-agent-manager' ), number_format_i18n( (int) $a['experience'] ) ) : '',
				__( 'Languages', 'wbw-agent-manager' )       => esc_html( $a['languages'] ),
				__( 'Service areas', 'wbw-agent-manager' )   => esc_html( $a['areas'] ),
				__( 'Licence no.', 'wbw-agent-manager' )     => esc_html( $a['license'] ),
			)
		);
		if ( trim( wp_strip_all_tags( $content ) ) ) {
			/* translators: %s: agent name */
			$h .= '<section class="wbwag-bio"><h2>' . esc_html( sprintf( __( 'About %s', 'wbw-agent-manager' ), $a['name'] ) ) . '</h2>' . $content . '</section>';
		}
		/* translators: %s: agent name */
		$h .= '<section class="wbwag-listings"><h2>' . esc_html( sprintf( __( 'Properties by %s', 'wbw-agent-manager' ), $a['name'] ) ) . '</h2>' . self::properties_grid( $ids ) . '</section>';
		// Extra sections at the end of the profile, for example reviews from WBW Real Estate Reviews.
		$h .= (string) apply_filters( 'wbwag_profile_sections', '', $a, 'agent' );
		return $h . '</div>';
	}

	public static function agency_profile( $id, $content ) {
		$a = WBWAG_Core::agency( $id );
		if ( ! $a ) {
			return $content;
		}
		self::enqueue();
		$o   = WBWAG_Core::options();
		$ids = WBWAG_Core::agent_property_ids( $a['agents'], max( 1, (int) $o['profile_props'] ) );
		$h   = '<div class="wbwag wbwag-profile is-agency">';
		$h  .= '<section class="wbwag-head">';
		$h  .= self::avatar( $a['logo'], $a['name'], 'wbwag-head-logo', 'medium' );
		$h  .= '<div class="wbwag-head-t">';
		$h  .= '<p class="wbwag-head-name">' . esc_html( $a['name'] ) . ( $a['verified'] ? self::badge() : '' ) . '</p>';
		$h  .= (string) apply_filters( 'wbwag_head_extra', '', $a, 'agency' );
		if ( $a['address'] ) {
			$h .= '<p class="wbwag-head-sub">' . self::icon( 'pin' ) . esc_html( $a['address'] ) . '</p>';
		}
		$h .= '<div class="wbwag-card-btns">' . self::contact_buttons( $a, true ) . '</div>';
		$h .= self::social( $a );
		$h .= '</div></section>';
		$h .= self::facts(
			array(
				__( 'Agents', 'wbw-agent-manager' )      => number_format_i18n( count( $a['agents'] ) ),
				__( 'Properties', 'wbw-agent-manager' )  => number_format_i18n( count( WBWAG_Core::agent_property_ids( $a['agents'] ) ) ),
				__( 'Founded', 'wbw-agent-manager' )     => esc_html( $a['founded'] ),
				__( 'Licence no.', 'wbw-agent-manager' ) => esc_html( $a['license'] ),
			)
		);
		if ( trim( wp_strip_all_tags( $content ) ) ) {
			/* translators: %s: agency name */
			$h .= '<section class="wbwag-bio"><h2>' . esc_html( sprintf( __( 'About %s', 'wbw-agent-manager' ), $a['name'] ) ) . '</h2>' . $content . '</section>';
		}
		if ( $a['agents'] ) {
			$h .= '<section class="wbwag-team"><h2>' . esc_html__( 'Our agents', 'wbw-agent-manager' ) . '</h2><div class="wbwag-grid" style="--wbwag-cols:' . (int) $o['columns'] . '">';
			foreach ( $a['agents'] as $agent_id ) {
				$h .= self::agent_card( $agent_id );
			}
			$h .= '</div></section>';
		}
		$h .= '<section class="wbwag-listings"><h2>' . esc_html__( 'Properties', 'wbw-agent-manager' ) . '</h2>' . self::properties_grid( $ids ) . '</section>';
		$h .= (string) apply_filters( 'wbwag_profile_sections', '', $a, 'agency' );
		return $h . '</div>';
	}

	/* ------------------------------------------------------------ directory */

	private static function bool_att( $v ) {
		return in_array( strtolower( (string) $v ), array( '1', 'true', 'yes', 'on' ), true );
	}

	/**
	 * [wbw_agents columns="4" per_page="12" agency="" verified="0" search="1"]
	 * Visitors search by name / area and filter by agency. Works without JavaScript.
	 */
	public static function agents_shortcode( $atts ) {
		$o    = WBWAG_Core::options();
		$atts = shortcode_atts(
			array(
				'columns'  => 0,
				'per_page' => 0,
				'agency'   => '',
				'verified' => false,
				'search'   => $o['search'],
			),
			(array) $atts,
			'wbw_agents'
		);
		self::enqueue();
		$cols   = max( 1, min( 4, (int) ( $atts['columns'] ? $atts['columns'] : $o['columns'] ) ) );
		$per    = max( 1, min( 60, (int) ( $atts['per_page'] ? $atts['per_page'] : $o['per_page'] ) ) );
		$page   = isset( $_GET['wbwag_page'] ) ? max( 1, absint( $_GET['wbwag_page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		$q      = isset( $_GET['wbwag_q'] ) ? sanitize_text_field( wp_unslash( $_GET['wbwag_q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$agency = isset( $_GET['wbwag_agency'] ) ? absint( $_GET['wbwag_agency'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( '' !== (string) $atts['agency'] ) {
			$fixed  = is_numeric( $atts['agency'] ) ? (int) $atts['agency'] : ( ( $p = get_page_by_path( sanitize_title( $atts['agency'] ), OBJECT, WBWAG_Core::AGENCY ) ) ? $p->ID : -1 ); // phpcs:ignore Squiz.PHP.DisallowMultipleAssignments
			$agency = $fixed;
		}
		$args = array(
			'post_type'      => WBWAG_Core::AGENT,
			'post_status'    => 'publish',
			'posts_per_page' => $per,
			'paged'          => $page,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_query'     => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		if ( $agency ) {
			$args['meta_query'][] = array( 'key' => '_wbwag_agency', 'value' => $agency, 'type' => 'NUMERIC' );
		}
		if ( self::bool_att( $atts['verified'] ) ) {
			$args['meta_query'][] = array( 'key' => '_wbwag_verified', 'value' => '1' );
		}
		if ( '' !== $q ) {
			$args['wbwag_search'] = $q;
			add_filter( 'posts_where', array( __CLASS__, 'search_where' ), 10, 2 );
		}
		$query = new WP_Query( $args );
		remove_filter( 'posts_where', array( __CLASS__, 'search_where' ), 10 );

		$h = '<div class="wbwag wbwag-dir">';
		if ( self::bool_att( $atts['search'] ) ) {
			$h .= self::search_form( $q, '' === (string) $atts['agency'] ? $agency : -1 );
		}
		if ( ! $query->have_posts() ) {
			$h .= '<p class="wbwag-empty">' . esc_html__( 'No agents found. Try another name or area.', 'wbw-agent-manager' ) . '</p>';
		} else {
			$h .= '<div class="wbwag-grid" style="--wbwag-cols:' . $cols . '">';
			foreach ( $query->posts as $p ) {
				$h .= self::agent_card( $p->ID );
			}
			$h .= '</div>' . self::pager( $page, (int) $query->max_num_pages );
		}
		return $h . '</div>';
	}

	/** Name, designation, service areas and languages are searched. */
	public static function search_where( $where, $query ) {
		global $wpdb;
		$term = $query->get( 'wbwag_search' );
		if ( '' === (string) $term ) {
			return $where;
		}
		$like   = '%' . $wpdb->esc_like( $term ) . '%';
		$where .= $wpdb->prepare(
			" AND ( {$wpdb->posts}.post_title LIKE %s OR EXISTS ( SELECT 1 FROM {$wpdb->postmeta} wbwag_m WHERE wbwag_m.post_id = {$wpdb->posts}.ID AND wbwag_m.meta_key IN ( '_wbwag_title', '_wbwag_areas', '_wbwag_languages' ) AND wbwag_m.meta_value LIKE %s ) )",
			$like,
			$like
		);
		return $where;
	}

	private static function search_form( $q, $agency ) {
		$uid      = 'wbwag-s' . wp_unique_id();
		$agencies = -1 === $agency ? array() : get_posts( array( 'post_type' => WBWAG_Core::AGENCY, 'post_status' => 'publish', 'posts_per_page' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
		$h  = '<form class="wbwag-search" method="get" role="search">';
		foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification
			if ( is_string( $v ) && ! in_array( $k, array( 'wbwag_q', 'wbwag_agency', 'wbwag_page' ), true ) ) {
				$h .= '<input type="hidden" name="' . esc_attr( sanitize_key( $k ) ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $v ) ) ) . '">';
			}
		}
		$h .= '<label class="screen-reader-text" for="' . esc_attr( $uid ) . '">' . esc_html__( 'Search agents', 'wbw-agent-manager' ) . '</label>';
		$h .= '<input id="' . esc_attr( $uid ) . '" type="search" name="wbwag_q" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr__( 'Agent name or area', 'wbw-agent-manager' ) . '">';
		if ( $agencies ) {
			$h .= '<label class="screen-reader-text" for="' . esc_attr( $uid ) . 'a">' . esc_html__( 'Agency', 'wbw-agent-manager' ) . '</label>';
			$h .= '<select id="' . esc_attr( $uid ) . 'a" name="wbwag_agency"><option value="0">' . esc_html__( 'All agencies', 'wbw-agent-manager' ) . '</option>';
			foreach ( $agencies as $p ) {
				$h .= '<option value="' . (int) $p->ID . '"' . selected( $agency, $p->ID, false ) . '>' . esc_html( get_the_title( $p ) ) . '</option>';
			}
			$h .= '</select>';
		}
		$h .= '<button type="submit" class="wbwag-btn is-primary">' . esc_html__( 'Find agents', 'wbw-agent-manager' ) . '</button>';
		return $h . '</form>';
	}

	private static function pager( $page, $max ) {
		if ( $max < 2 ) {
			return '';
		}
		$h = '<nav class="wbwag-pager" aria-label="' . esc_attr__( 'More agents', 'wbw-agent-manager' ) . '">';
		for ( $i = 1; $i <= $max; $i++ ) {
			$url = esc_url( add_query_arg( 'wbwag_page', $i ) );
			$h  .= $i === $page ? '<span aria-current="page">' . (int) $i . '</span>' : '<a href="' . $url . '">' . (int) $i . '</a>';
		}
		return $h . '</nav>';
	}

	/** [wbw_agencies columns="4" per_page="12"] */
	public static function agencies_shortcode( $atts ) {
		$o    = WBWAG_Core::options();
		$atts = shortcode_atts( array( 'columns' => 0, 'per_page' => 0 ), (array) $atts, 'wbw_agencies' );
		self::enqueue();
		$cols  = max( 1, min( 4, (int) ( $atts['columns'] ? $atts['columns'] : $o['columns'] ) ) );
		$per   = max( 1, min( 60, (int) ( $atts['per_page'] ? $atts['per_page'] : $o['per_page'] ) ) );
		$page  = isset( $_GET['wbwag_page'] ) ? max( 1, absint( $_GET['wbwag_page'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		$query = new WP_Query( array( 'post_type' => WBWAG_Core::AGENCY, 'post_status' => 'publish', 'posts_per_page' => $per, 'paged' => $page, 'orderby' => 'title', 'order' => 'ASC' ) );
		if ( ! $query->have_posts() ) {
			return '<div class="wbwag"><p class="wbwag-empty">' . esc_html__( 'No agencies yet.', 'wbw-agent-manager' ) . '</p></div>';
		}
		$h = '<div class="wbwag wbwag-dir"><div class="wbwag-grid" style="--wbwag-cols:' . $cols . '">';
		foreach ( $query->posts as $p ) {
			$h .= self::agency_card( $p->ID );
		}
		return $h . '</div>' . self::pager( $page, (int) $query->max_num_pages ) . '</div>';
	}

	/** [wbw_agent_card id="12"] – one agent card anywhere. */
	public static function agent_card_shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), (array) $atts, 'wbw_agent_card' );
		$id   = absint( $atts['id'] );
		if ( ! $id && is_singular( 'wbw_property' ) ) {
			$id = WBWAG_Core::property_agent( get_the_ID() );
		}
		self::enqueue();
		$card = self::agent_card( $id );
		return $card ? '<div class="wbwag wbwag-single-card">' . $card . '</div>' : '';
	}
}
