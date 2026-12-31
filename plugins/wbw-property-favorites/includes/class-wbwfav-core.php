<?php
/**
 * Favorites: heart buttons, saved list (account or browser), counts, REST API and shortcodes.
 *
 * @package WBWPropertyFavorites
 */

defined( 'ABSPATH' ) || exit;

class WBWFAV_Core {

	const OPTION    = 'wbwfav_settings';
	const USER_META = 'wbw_favorites';
	const COUNT     = '_wbw_fav_count';
	const MAX       = 200;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_action( 'wbw_pl_card_actions', array( __CLASS__, 'card_button' ), 5, 2 );
		add_filter( 'wbw_pd_html', array( __CLASS__, 'details_button' ), 10, 2 );
		add_filter( 'the_content', array( __CLASS__, 'basic_single' ), 30 );
		add_action( 'before_delete_post', array( __CLASS__, 'forget_post' ) );
		add_filter( 'manage_wbw_property_posts_columns', array( __CLASS__, 'column' ) );
		add_action( 'manage_wbw_property_posts_custom_column', array( __CLASS__, 'column_value' ), 10, 2 );
	}

	/* ------------------------------------------------------------ settings */

	public static function defaults() {
		return array(
			'guest'       => 1,
			'page'        => 0,
			'on_cards'    => 1,
			'on_details'  => 1,
			'show_count'  => 1,
			'label_add'   => __( 'Save', 'wbw-property-favorites' ),
			'label_saved' => __( 'Saved', 'wbw-property-favorites' ),
			'title'       => __( 'My saved properties', 'wbw-property-favorites' ),
			'empty_text'  => __( 'You have not saved any properties yet. Tap the heart on a property to keep it here.', 'wbw-property-favorites' ),
			'columns'     => 3,
			'accent'      => '#e11d48',
		);
	}

	public static function options() {
		$o = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $o ) ? $o : array(), self::defaults() );
	}

	/* ------------------------------------------------------------ data */

	/** Saved property IDs of a user (published properties only). */
	public static function user_ids( $user_id = 0 ) {
		$user_id = $user_id ? $user_id : get_current_user_id();
		if ( ! $user_id ) {
			return array();
		}
		$ids = get_user_meta( $user_id, self::USER_META, true );
		return array_values( array_unique( array_filter( array_map( 'absint', is_array( $ids ) ? $ids : array() ) ) ) );
	}

	private static function save_user_ids( $user_id, $ids ) {
		update_user_meta( $user_id, self::USER_META, array_slice( array_values( array_unique( array_map( 'absint', $ids ) ) ), -self::MAX ) );
	}

	public static function is_property( $id ) {
		return $id && 'wbw_property' === get_post_type( $id ) && 'publish' === get_post_status( $id );
	}

	public static function count( $id ) {
		return (int) get_post_meta( $id, self::COUNT, true );
	}

	private static function bump( $id, $by ) {
		update_post_meta( $id, self::COUNT, max( 0, self::count( $id ) + $by ) );
	}

	public static function forget_post( $post_id ) {
		if ( 'wbw_property' !== get_post_type( $post_id ) ) {
			return;
		}
		delete_post_meta( $post_id, self::COUNT );
	}

	/* ------------------------------------------------------------ assets */

	public static function register_assets() {
		$o = self::options();
		wp_register_style( 'wbwfav', WBWFAV_URL . 'assets/favorites.css', array(), WBWFAV_VERSION );
		wp_add_inline_style( 'wbwfav', ':root{--wbwfav-accent:' . esc_attr( $o['accent'] ? $o['accent'] : '#e11d48' ) . '}' );
		wp_register_script( 'wbwfav', WBWFAV_URL . 'assets/favorites.js', array(), WBWFAV_VERSION, true );
		wp_localize_script(
			'wbwfav',
			'WBWFAV',
			array(
				'rest'     => esc_url_raw( rest_url( 'wbw-fav/v1/' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'logged'   => is_user_logged_in(),
				'ids'      => self::user_ids(),
				'guest'    => (bool) $o['guest'],
				'max'      => self::MAX,
				'login'    => wp_login_url( (string) ( is_singular() ? get_permalink() : home_url( '/' ) ) ),
				'page'     => $o['page'] ? get_permalink( (int) $o['page'] ) : '',
				'i18n'     => array(
					'add'     => $o['label_add'],
					'saved'   => $o['label_saved'],
					'addA11y' => __( 'Save this property', 'wbw-property-favorites' ),
					'remA11y' => __( 'Remove from saved properties', 'wbw-property-favorites' ),
					'added'   => __( 'Saved to your favorites', 'wbw-property-favorites' ),
					'removed' => __( 'Removed from your favorites', 'wbw-property-favorites' ),
					'view'    => __( 'View saved', 'wbw-property-favorites' ),
					'login'   => __( 'Please log in to save properties.', 'wbw-property-favorites' ),
					'loginBtn' => __( 'Log in', 'wbw-property-favorites' ),
					'error'   => __( 'Sorry, that did not work. Please try again.', 'wbw-property-favorites' ),
					'empty'   => $o['empty_text'],
					'cleared' => __( 'Your saved list is empty now.', 'wbw-property-favorites' ),
					'confirm' => __( 'Remove all saved properties?', 'wbw-property-favorites' ),
				),
			)
		);
	}

	public static function enqueue() {
		if ( ! wp_script_is( 'wbwfav', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_style( 'wbwfav' );
		wp_enqueue_script( 'wbwfav' );
	}

	/* ------------------------------------------------------------ buttons */

	private static function heart() {
		return '<svg class="wbwfav-i" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M12 20.5s-7.5-4.6-9.3-9.4C1.4 7.6 3.6 4 7.2 4c2 0 3.5 1.1 4.8 2.8C13.3 5.1 14.8 4 16.8 4c3.6 0 5.8 3.6 4.5 7.1-1.8 4.8-9.3 9.4-9.3 9.4z"/></svg>';
	}

	/**
	 * One favorite button. $style: icon (round icon) or text (icon + label).
	 */
	public static function button( $id, $style = 'icon', $extra_class = '' ) {
		$id = absint( $id );
		if ( ! self::is_property( $id ) ) {
			return '';
		}
		self::enqueue();
		$o     = self::options();
		$saved = in_array( $id, self::user_ids(), true );
		$cls   = trim( 'wbwfav-btn wbwfav-' . ( 'text' === $style ? 'text' : 'icon' ) . ( $saved ? ' is-saved' : '' ) . ' ' . $extra_class );
		$label = $saved ? __( 'Remove from saved properties', 'wbw-property-favorites' ) : __( 'Save this property', 'wbw-property-favorites' );
		$h     = '<button type="button" class="' . esc_attr( $cls ) . '" data-wbwfav="' . $id . '" aria-pressed="' . ( $saved ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '">' . self::heart();
		if ( 'text' === $style ) {
			$h .= '<span class="wbwfav-label">' . esc_html( $saved ? $o['label_saved'] : $o['label_add'] ) . '</span>';
		}
		return $h . '</button>';
	}

	/** Heart in WBW Property Listings cards. */
	public static function card_button( $id ) {
		if ( self::options()['on_cards'] ) {
			echo self::button( $id, 'icon', 'wbw-pl-ic' ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	private static function count_html( $id ) {
		$n = self::count( $id );
		if ( ! self::options()['show_count'] || $n < 1 ) {
			return '';
		}
		/* translators: %s: number of people */
		return '<span class="wbwfav-saved-count">' . esc_html( sprintf( _n( '%s person saved this', '%s people saved this', $n, 'wbw-property-favorites' ), number_format_i18n( $n ) ) ) . '</span>';
	}

	/** Save button in the WBW Property Details Pro tool row. */
	public static function details_button( $html, $id ) {
		if ( ! self::options()['on_details'] ) {
			return $html;
		}
		$btn = self::button( $id, 'text', 'wbw-pd-tool' );
		if ( ! $btn ) {
			return $html;
		}
		$add = $btn . self::count_html( $id );
		if ( false !== strpos( $html, '<div class="wbw-pd-tools">' ) ) {
			return preg_replace( '/<div class="wbw-pd-tools">/', '<div class="wbw-pd-tools">' . addcslashes( $add, '\\$' ), $html, 1 );
		}
		if ( false !== strpos( $html, '<p class="wbw-pd-meta">' ) ) {
			return preg_replace( '/<p class="wbw-pd-meta">/', '<div class="wbw-pd-tools">' . addcslashes( $add, '\\$' ) . '</div><p class="wbw-pd-meta">', $html, 1 );
		}
		return $html;
	}

	/** Without Details Pro: a save button above the property description. */
	public static function basic_single( $content ) {
		if ( defined( 'WBWPD_VERSION' ) || ! self::options()['on_details'] || ! is_singular( 'wbw_property' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		return '<div class="wbwfav-single">' . self::button( get_the_ID(), 'text' ) . self::count_html( get_the_ID() ) . '</div>' . $content;
	}

	/* ------------------------------------------------------------ shortcodes */

	public static function register() {
		add_shortcode( 'wbw_favorites', array( __CLASS__, 'sc_list' ) );
		add_shortcode( 'wbw_favorite_button', array( __CLASS__, 'sc_button' ) );
		add_shortcode( 'wbw_favorites_count', array( __CLASS__, 'sc_count' ) );
		wp_register_script( 'wbwfav-block', WBWFAV_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWFAV_VERSION, true );
		register_block_type(
			'wbw/property-favorites',
			array(
				'api_version'     => 2,
				'editor_script'   => 'wbwfav-block',
				'render_callback' => static function ( $a ) {
					return self::sc_list(
						array(
							'columns' => $a['columns'] ?? 3,
							'title'   => $a['title'] ?? '',
						)
					);
				},
				'attributes'      => array(
					'columns' => array( 'type' => 'number', 'default' => 3 ),
					'title'   => array( 'type' => 'string', 'default' => '' ),
				),
			)
		);
	}

	public static function sc_button( $atts ) {
		$a = shortcode_atts(
			array(
				'id'    => 0,
				'style' => 'text',
			),
			$atts,
			'wbw_favorite_button'
		);
		$id = $a['id'] ? absint( $a['id'] ) : get_the_ID();
		return self::button( $id, $a['style'] );
	}

	public static function sc_count( $atts ) {
		$a = shortcode_atts( array( 'label' => __( 'Saved', 'wbw-property-favorites' ) ), $atts, 'wbw_favorites_count' );
		self::enqueue();
		$o    = self::options();
		$url  = $o['page'] ? get_permalink( (int) $o['page'] ) : '';
		$n    = count( self::user_ids() );
		$tag  = $url ? 'a' : 'span';
		$href = $url ? ' href="' . esc_url( $url ) . '"' : '';
		return '<' . $tag . ' class="wbwfav-counter"' . $href . '>' . self::heart() . '<span class="wbwfav-counter-l">' . esc_html( $a['label'] ) . '</span><span class="wbwfav-counter-n" data-wbwfav-count>' . (int) $n . '</span></' . $tag . '>';
	}

	public static function sc_list( $atts ) {
		$o = self::options();
		$a = shortcode_atts(
			array(
				'columns' => $o['columns'],
				'title'   => $o['title'],
			),
			$atts,
			'wbw_favorites'
		);
		self::enqueue();
		if ( class_exists( 'WBWPL_Render' ) ) {
			WBWPL_Render::enqueue();
		} elseif ( wp_style_is( 'wbwpm-front', 'registered' ) ) {
			wp_enqueue_style( 'wbwpm-front' );
		}
		$cols = max( 1, min( 4, (int) $a['columns'] ) );
		$h    = '<section class="wbwfav-list alignwide" data-wbwfav-list style="--wbwfav-cols:' . $cols . '">';
		$h   .= '<header class="wbwfav-list-head">';
		if ( $a['title'] ) {
			$h .= '<h2 class="wbwfav-list-title">' . esc_html( $a['title'] ) . ' <span class="wbwfav-pill" data-wbwfav-count>' . (int) count( self::user_ids() ) . '</span></h2>';
		}
		$h .= '<div class="wbwfav-list-acts">';
		if ( class_exists( 'WBWCMP_Core' ) ) {
			$h .= '<button type="button" class="wbwfav-link" data-wbwfav-compare hidden>' . esc_html__( 'Compare saved', 'wbw-property-favorites' ) . '</button>';
		}
		$h .= '<button type="button" class="wbwfav-link" data-wbwfav-share hidden>' . esc_html__( 'Share list', 'wbw-property-favorites' ) . '</button>';
		$h .= '<button type="button" class="wbwfav-link is-danger" data-wbwfav-clear hidden>' . esc_html__( 'Remove all', 'wbw-property-favorites' ) . '</button></div></header>';
		if ( ! is_user_logged_in() && ! $o['guest'] ) {
			$h .= '<p class="wbwfav-note">' . esc_html__( 'Log in to see and keep your saved properties.', 'wbw-property-favorites' ) . ' <a href="' . esc_url( wp_login_url( (string) get_permalink() ) ) . '">' . esc_html__( 'Log in', 'wbw-property-favorites' ) . '</a></p>';
		} elseif ( ! is_user_logged_in() ) {
			$h .= '<p class="wbwfav-note">' . esc_html__( 'Your list is kept privately in this browser. Log in to keep it on every device.', 'wbw-property-favorites' ) . '</p>';
		}
		// Shared list link: ?saved=1,2,3 shows those properties read-only.
		$shared = isset( $_GET['saved'] ) ? self::parse_ids( sanitize_text_field( wp_unslash( $_GET['saved'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $shared ) {
			$h .= '<div class="wbwfav-items" data-wbwfav-shared>' . self::cards_html( $shared, false ) . '</div>';
		} else {
			$ids = self::user_ids();
			$h  .= '<div class="wbwfav-items" data-wbwfav-items aria-live="polite">' . ( $ids ? self::cards_html( $ids, true ) : '' ) . '</div>';
		}
		$h .= '<p class="wbwfav-empty" data-wbwfav-empty hidden>' . esc_html( $o['empty_text'] ) . '</p>';
		return $h . '</section>';
	}

	private static function parse_ids( $value ) {
		return array_slice( array_values( array_unique( array_filter( array_map( 'absint', explode( ',', (string) $value ) ) ) ) ), 0, self::MAX );
	}

	/** Cards for the saved page. Newest saved first. */
	public static function cards_html( $ids, $removable = true ) {
		$ids = array_values( array_filter( array_reverse( $ids ), array( __CLASS__, 'is_property' ) ) );
		if ( ! $ids ) {
			return '';
		}
		remove_action( 'wbw_pl_card_actions', array( __CLASS__, 'card_button' ), 5 );
		$listings = class_exists( 'WBWPL_Render' );
		$h        = $listings ? '<div class="wbw-pl wbw-pl-layout-grid wbw-pl-hover-lift wbwfav-grid"><div class="wbw-pl-items">' : '<div class="wbwpm-grid wbwfav-grid">';
		foreach ( $ids as $id ) {
			$card = $listings ? WBWPL_Render::card( $id, array( 'layout' => 'grid' ) ) : ( class_exists( 'WBWPM_Frontend' ) ? WBWPM_Frontend::card( $id ) : '' );
			if ( ! $card ) {
				continue;
			}
			$h .= '<div class="wbwfav-item" data-id="' . (int) $id . '">' . $card;
			if ( $removable ) {
				$h .= self::button( $id, 'icon', 'wbwfav-over is-saved' );
			}
			$h .= '</div>';
		}
		add_action( 'wbw_pl_card_actions', array( __CLASS__, 'card_button' ), 5, 2 );
		return $h . ( $listings ? '</div></div>' : '</div>' );
	}

	/* ------------------------------------------------------------ REST */

	public static function rest() {
		$logged = static function () {
			return is_user_logged_in();
		};
		register_rest_route(
			'wbw-fav/v1',
			'/toggle',
			array(
				'methods'             => 'POST',
				'permission_callback' => $logged,
				'callback'            => array( __CLASS__, 'rest_toggle' ),
				'args'                => array( 'id' => array( 'type' => 'integer', 'required' => true, 'sanitize_callback' => 'absint' ) ),
			)
		);
		register_rest_route(
			'wbw-fav/v1',
			'/merge',
			array(
				'methods'             => 'POST',
				'permission_callback' => $logged,
				'callback'            => array( __CLASS__, 'rest_merge' ),
			)
		);
		register_rest_route(
			'wbw-fav/v1',
			'/clear',
			array(
				'methods'             => 'POST',
				'permission_callback' => $logged,
				'callback'            => array( __CLASS__, 'rest_clear' ),
			)
		);
		register_rest_route(
			'wbw-fav/v1',
			'/cards',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_cards' ),
				'args'                => array( 'ids' => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ) ),
			)
		);
	}

	public static function rest_toggle( WP_REST_Request $r ) {
		$id = (int) $r['id'];
		if ( ! self::is_property( $id ) ) {
			return new WP_Error( 'wbwfav_not_found', __( 'Property not found.', 'wbw-property-favorites' ), array( 'status' => 404 ) );
		}
		$user = get_current_user_id();
		$ids  = self::user_ids( $user );
		if ( in_array( $id, $ids, true ) ) {
			$ids   = array_values( array_diff( $ids, array( $id ) ) );
			$saved = false;
			self::bump( $id, -1 );
		} else {
			$ids[] = $id;
			$saved = true;
			self::bump( $id, 1 );
		}
		self::save_user_ids( $user, $ids );
		do_action( 'wbw_fav_toggled', $id, $saved, $user );
		return array(
			'saved' => $saved,
			'ids'   => self::user_ids( $user ),
			'count' => self::count( $id ),
		);
	}

	public static function rest_merge( WP_REST_Request $r ) {
		$user  = get_current_user_id();
		$ids   = self::user_ids( $user );
		$guest = self::parse_ids( implode( ',', array_map( 'absint', (array) $r->get_param( 'ids' ) ) ) );
		foreach ( $guest as $id ) {
			if ( self::is_property( $id ) && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
				self::bump( $id, 1 );
			}
		}
		self::save_user_ids( $user, $ids );
		return array( 'ids' => self::user_ids( $user ) );
	}

	public static function rest_clear() {
		$user = get_current_user_id();
		foreach ( self::user_ids( $user ) as $id ) {
			self::bump( $id, -1 );
		}
		delete_user_meta( $user, self::USER_META );
		return array( 'ids' => array() );
	}

	public static function rest_cards( WP_REST_Request $r ) {
		$ids = self::parse_ids( (string) $r['ids'] );
		return array(
			'html' => self::cards_html( $ids, true ),
			'ids'  => array_values( array_filter( $ids, array( __CLASS__, 'is_property' ) ) ),
		);
	}

	/* ------------------------------------------------------------ admin column */

	public static function column( $cols ) {
		$cols['wbwfav'] = '<span class="dashicons dashicons-heart" title="' . esc_attr__( 'Saved by visitors', 'wbw-property-favorites' ) . '"></span><span class="screen-reader-text">' . esc_html__( 'Saved', 'wbw-property-favorites' ) . '</span>';
		return $cols;
	}

	public static function column_value( $col, $id ) {
		if ( 'wbwfav' === $col ) {
			echo (int) self::count( $id );
		}
	}
}
