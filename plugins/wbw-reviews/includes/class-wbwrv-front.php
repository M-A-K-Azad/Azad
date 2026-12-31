<?php
/**
 * Review forms, review lists, summaries, carousels, testimonials, and the actions behind them
 * (send, edit, delete, reply, report). Also adds ratings to WBW Agent and Agency Manager.
 *
 * @package WBWReviews
 */

defined( 'ABSPATH' ) || exit;

class WBWRV_Front {

	private static $n      = 0;
	private static $schema = array();

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		foreach ( array( 'submit', 'report' ) as $a ) {
			add_action( 'admin_post_wbwrv_' . $a, array( __CLASS__, 'handle_' . $a ) );
			add_action( 'admin_post_nopriv_wbwrv_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}
		foreach ( array( 'edit', 'delete', 'reply' ) as $a ) {
			add_action( 'admin_post_wbwrv_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}
		add_filter( 'wbwag_card_extra', array( __CLASS__, 'card_extra' ), 10, 3 );
		add_filter( 'wbwag_head_extra', array( __CLASS__, 'head_extra' ), 10, 3 );
		add_filter( 'wbwag_profile_sections', array( __CLASS__, 'profile_section' ), 10, 3 );
		add_action( 'wbwrv_review_approved', array( __CLASS__, 'notify_agent' ) );
		add_action( 'wp_footer', array( __CLASS__, 'print_schema' ) );
	}

	public static function register() {
		wp_register_style( 'wbwrv', WBWRV_URL . 'assets/reviews.css', array(), WBWRV_VERSION );
		wp_register_script( 'wbwrv', WBWRV_URL . 'assets/reviews.js', array(), WBWRV_VERSION, true );
		add_shortcode( 'wbw_agent_reviews', array( __CLASS__, 'sc_agent' ) );
		add_shortcode( 'wbw_agency_reviews', array( __CLASS__, 'sc_agency' ) );
		add_shortcode( 'wbw_review_form', array( __CLASS__, 'sc_form' ) );
		add_shortcode( 'wbw_testimonials', array( __CLASS__, 'sc_testimonials' ) );
		wp_register_script( 'wbwrv-block', WBWRV_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWRV_VERSION, true );
		register_block_type(
			'wbw/reviews',
			array(
				'editor_script'   => 'wbwrv-block',
				'editor_style'    => 'wbwrv',
				'attributes'      => array(
					'show'   => array( 'type' => 'string', 'default' => 'reviews' ),
					'type'   => array( 'type' => 'string', 'default' => 'agent' ),
					'target' => array( 'type' => 'number', 'default' => 0 ),
					'layout' => array( 'type' => 'string', 'default' => 'list' ),
				),
				'render_callback' => static function ( $a ) {
					$atts = array( 'id' => $a['target'] ? $a['target'] : '', 'layout' => $a['layout'], 'type' => $a['type'] );
					if ( 'form' === $a['show'] ) {
						return self::sc_form( $atts );
					}
					if ( 'testimonials' === $a['show'] ) {
						$atts['layout'] = 'grid' === $a['layout'] ? 'grid' : 'carousel';
						return self::sc_testimonials( $atts );
					}
					return self::reviews_block( $a['type'], $atts );
				},
			)
		);
	}

	public static function enqueue() {
		wp_enqueue_style( 'wbwrv' );
		wp_enqueue_script( 'wbwrv' );
		$o = WBWRV_DB::options();
		wp_add_inline_style( 'wbwrv', '.wbwrv{--wbwrv-star:' . ( sanitize_hex_color( $o['accent'] ) ? $o['accent'] : '#f59e0b' ) . '}' );
		wp_localize_script(
			'wbwrv',
			'WBWRV',
			array(
				'i18n' => array(
					'report' => __( 'Report this review to the site owner as false, rude or spam?', 'wbw-reviews' ),
					'delete' => __( 'Delete your review? This cannot be undone.', 'wbw-reviews' ),
					'stars'  => array( '', __( 'Terrible', 'wbw-reviews' ), __( 'Poor', 'wbw-reviews' ), __( 'Average', 'wbw-reviews' ), __( 'Very good', 'wbw-reviews' ), __( 'Excellent', 'wbw-reviews' ) ),
				),
			)
		);
	}

	/* ------------------------------------------------------------ helpers */

	/** The agent or agency a shortcode is about: its id attribute, the page it is on, or the agent of the property. */
	public static function current_target( $type, $id ) {
		$id = absint( $id );
		if ( $id || 'site' === $type ) {
			return $id;
		}
		$pid = get_the_ID();
		$pt  = $pid ? get_post_type( $pid ) : '';
		if ( 'agent' === $type && 'wbw_agent' === $pt ) {
			return $pid;
		}
		if ( 'agency' === $type && 'wbw_agency' === $pt ) {
			return $pid;
		}
		if ( 'wbw_property' === $pt ) {
			$agent = (int) get_post_meta( $pid, '_wbw_agent_id', true );
			if ( 'agent' === $type ) {
				return $agent;
			}
			return $agent ? (int) get_post_meta( $agent, '_wbwag_agency', true ) : 0;
		}
		if ( 'agency' === $type && 'wbw_agent' === $pt ) {
			return (int) get_post_meta( $pid, '_wbwag_agency', true );
		}
		return 0;
	}

	public static function stars( $rating, $label = true ) {
		$rating = max( 0, min( 5, (float) $rating ) );
		$pct    = $rating / 5 * 100;
		$star   = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3 6.1 20.6l1.3-6.6L2.5 9.4l6.6-.8z"/></svg>';
		$row    = str_repeat( $star, 5 );
		/* translators: %s: rating such as 4.5 */
		$aria = $label ? ' role="img" aria-label="' . esc_attr( sprintf( __( 'Rated %s out of 5', 'wbw-reviews' ), number_format_i18n( $rating, 1 ) ) ) . '"' : ' aria-hidden="true"';
		return '<span class="wbwrv-stars"' . $aria . '><span class="wbwrv-stars-bg">' . $row . '</span><span class="wbwrv-stars-fg" style="width:' . esc_attr( round( $pct, 1 ) ) . '%">' . $row . '</span></span>';
	}

	public static function display_name( $r ) {
		$name = trim( (string) $r['name'] );
		if ( '' === $name ) {
			return __( 'Anonymous', 'wbw-reviews' );
		}
		if ( ! WBWRV_DB::options()['short_name'] ) {
			return $name;
		}
		$parts = preg_split( '/\s+/u', $name );
		return count( $parts ) > 1 ? $parts[0] . ' ' . mb_substr( end( $parts ), 0, 1 ) . '.' : $name;
	}

	public static function ip_hash() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	}

	private static function time_token() {
		$t = time();
		return $t . '.' . substr( hash_hmac( 'sha256', (string) $t, wp_salt( 'nonce' ) ), 0, 20 );
	}

	private static function time_ok( $token ) {
		$p = explode( '.', (string) $token );
		if ( 2 !== count( $p ) || ! hash_equals( substr( hash_hmac( 'sha256', $p[0], wp_salt( 'nonce' ) ), 0, 20 ), $p[1] ) ) {
			return false;
		}
		$age = time() - (int) $p[0];
		return $age >= 4 && $age < DAY_IN_SECONDS;
	}

	/** Can the current user reply to reviews of this target? Admins, and the agent linked to their account (or an agent of the agency). */
	public static function can_reply( $r ) {
		if ( ! is_user_logged_in() || ! WBWRV_DB::options()['replies'] ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		if ( 'site' === $r['target_type'] || ! class_exists( 'WBWAG_Core' ) ) {
			return false;
		}
		$agent = WBWAG_Core::agent_for_user( get_current_user_id() );
		if ( ! $agent ) {
			return false;
		}
		return 'agent' === $r['target_type'] ? (int) $r['target_id'] === $agent : (int) get_post_meta( $agent, '_wbwag_agency', true ) === (int) $r['target_id'];
	}

	public static function is_author( $r ) {
		return is_user_logged_in() && (int) $r['user_id'] && (int) $r['user_id'] === get_current_user_id();
	}

	private static function back( $args, $anchor = 'wbwrv-form' ) {
		$url = wp_get_referer();
		$url = $url ? $url : home_url( '/' );
		$url = remove_query_arg( array( 'wbwrv_msg', 'wbwrv_f' ), $url );
		$url = preg_replace( '/#.*$/', '', $url );
		wp_safe_redirect( add_query_arg( $args, $url ) . '#' . $anchor );
		exit;
	}

	/* ------------------------------------------------------------ shortcodes */

	/** [wbw_agent_reviews id layout="list|carousel|grid" per_page sort summary="1" form="1" title] */
	public static function sc_agent( $atts ) {
		return self::reviews_block( 'agent', $atts );
	}

	/** [wbw_agency_reviews id layout per_page sort summary form title] */
	public static function sc_agency( $atts ) {
		return self::reviews_block( 'agency', $atts );
	}

	public static function reviews_block( $type, $atts ) {
		$a  = shortcode_atts(
			array(
				'id'       => '',
				'type'     => $type,
				'layout'   => 'list',
				'per_page' => '',
				'sort'     => '',
				'summary'  => '1',
				'form'     => '1',
				'title'    => '',
			),
			(array) $atts
		);
		$type = isset( WBWRV_DB::types()[ $a['type'] ] ) ? $a['type'] : $type;
		$id   = self::current_target( $type, $a['id'] );
		if ( ! WBWRV_DB::valid_target( $type, $id ) ) {
			return current_user_can( 'edit_posts' ) ? '<p class="wbwrv-note">' . esc_html__( 'WBW Reviews: add id="…" with the ID of an agent or agency, or place this on an agent, agency or property page.', 'wbw-reviews' ) . '</p>' : '';
		}
		self::enqueue();
		$h = '<div class="wbwrv wbwrv-block" id="wbwrv-' . esc_attr( $type . '-' . $id ) . '">';
		if ( '' !== $a['title'] ) {
			$h .= '<h2 class="wbwrv-h">' . esc_html( $a['title'] ) . '</h2>';
		}
		$stats = WBWRV_DB::stats( $type, $id );
		if ( '1' === (string) $a['summary'] ) {
			$h .= self::summary( $stats, $type, $id, '1' === (string) $a['form'] );
		}
		$h .= 'list' === $a['layout'] ? self::list_html( $type, $id, $a ) : self::slider_html( $type, $id, $a['layout'], (int) ( $a['per_page'] ? $a['per_page'] : 9 ), 0 );
		if ( '1' === (string) $a['form'] ) {
			$h .= self::form( $type, $id );
		}
		self::add_schema( $type, $id, $stats );
		return $h . '</div>';
	}

	/** [wbw_review_form type="agent|agency|site" id] */
	public static function sc_form( $atts ) {
		$a    = shortcode_atts( array( 'type' => 'agent', 'id' => '' ), (array) $atts, 'wbw_review_form' );
		$type = isset( WBWRV_DB::types()[ $a['type'] ] ) ? $a['type'] : 'agent';
		$id   = self::current_target( $type, $a['id'] );
		if ( ! WBWRV_DB::valid_target( $type, $id ) ) {
			return current_user_can( 'edit_posts' ) ? '<p class="wbwrv-note">' . esc_html__( 'WBW Reviews: this form needs type="agent" or type="agency" with id="…", or type="site".', 'wbw-reviews' ) . '</p>' : '';
		}
		self::enqueue();
		return '<div class="wbwrv">' . self::form( $type, $id, true ) . '</div>';
	}

	/** [wbw_testimonials type="site|agent|agency|all" id min="4" limit="6" layout="carousel|grid" title] */
	public static function sc_testimonials( $atts ) {
		$a    = shortcode_atts( array( 'type' => 'all', 'id' => '', 'min' => 4, 'limit' => 6, 'layout' => 'carousel', 'title' => '' ), (array) $atts, 'wbw_testimonials' );
		$type = isset( WBWRV_DB::types()[ $a['type'] ] ) ? $a['type'] : '';
		$id   = $type ? self::current_target( $type, $a['id'] ) : 0;
		self::enqueue();
		$out = self::slider_html( $type, $id, 'grid' === $a['layout'] ? 'testimonials-grid' : 'testimonials', max( 1, min( 30, (int) $a['limit'] ) ), max( 1, min( 5, (int) $a['min'] ) ) );
		if ( '' === $out ) {
			return '';
		}
		return '<div class="wbwrv">' . ( '' !== $a['title'] ? '<h2 class="wbwrv-h">' . esc_html( $a['title'] ) . '</h2>' : '' ) . $out . '</div>';
	}

	/* ------------------------------------------------------------ parts */

	public static function summary( $s, $type, $id, $with_button = true ) {
		$h = '<div class="wbwrv-summary"><div class="wbwrv-score"><b>' . esc_html( $s['count'] ? number_format_i18n( $s['avg'], 1 ) : '–' ) . '</b>' . self::stars( $s['avg'] ) . '<span>' . esc_html( sprintf( /* translators: %s: number of reviews */ _n( '%s review', '%s reviews', $s['count'], 'wbw-reviews' ), number_format_i18n( $s['count'] ) ) ) . '</span></div>';
		$h .= '<ul class="wbwrv-bars">';
		foreach ( $s['bars'] as $k => $n ) {
			$pct = $s['count'] ? round( $n / $s['count'] * 100 ) : 0;
			/* translators: 1: stars, 2: percent */
			$h .= '<li aria-label="' . esc_attr( sprintf( __( '%1$d stars: %2$d%%', 'wbw-reviews' ), $k, $pct ) ) . '"><span>' . (int) $k . ' ★</span><i><em style="width:' . (int) $pct . '%"></em></i><span>' . (int) $n . '</span></li>';
		}
		$h .= '</ul>';
		if ( $with_button ) {
			$h .= '<a class="wbwrv-btn" href="#wbwrv-form-' . esc_attr( $type . '-' . $id ) . '">' . esc_html__( 'Write a review', 'wbw-reviews' ) . '</a>';
		}
		return $h . '</div>';
	}

	private static function list_html( $type, $id, $a ) {
		$o    = WBWRV_DB::options();
		$key  = $type . $id;
		$sort = isset( $_GET[ 'rvs' . $key ] ) ? sanitize_key( wp_unslash( $_GET[ 'rvs' . $key ] ) ) : ( $a['sort'] ? $a['sort'] : $o['sort'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$page = isset( $_GET[ 'rvp' . $key ] ) ? max( 1, absint( $_GET[ 'rvp' . $key ] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		$per  = $a['per_page'] ? (int) $a['per_page'] : (int) $o['per_page'];
		$res  = WBWRV_DB::query( array( 'type' => $type, 'id' => $id, 'sort' => $sort, 'page' => $page, 'per_page' => $per ) );
		$h    = '<div class="wbwrv-list" id="wbwrv-list-' . esc_attr( $key ) . '">';
		if ( ! $res['total'] ) {
			return $h . '<p class="wbwrv-empty">' . esc_html__( 'No reviews yet. Be the first to share your experience.', 'wbw-reviews' ) . '</p></div>';
		}
		$sorts = array(
			'newest'  => __( 'Newest first', 'wbw-reviews' ),
			'oldest'  => __( 'Oldest first', 'wbw-reviews' ),
			'highest' => __( 'Highest rating', 'wbw-reviews' ),
			'lowest'  => __( 'Lowest rating', 'wbw-reviews' ),
		);
		$h .= '<form class="wbwrv-sort" method="get" action="#wbwrv-list-' . esc_attr( $key ) . '">';
		foreach ( $_GET as $k => $v ) { // phpcs:ignore WordPress.Security.NonceVerification
			if ( is_string( $v ) && ! in_array( $k, array( 'rvs' . $key, 'rvp' . $key ), true ) ) {
				$h .= '<input type="hidden" name="' . esc_attr( sanitize_key( $k ) ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $v ) ) ) . '">';
			}
		}
		$h .= '<label>' . esc_html__( 'Sort by', 'wbw-reviews' ) . ' <select name="rvs' . esc_attr( $key ) . '" class="wbwrv-sort-select">';
		foreach ( $sorts as $k => $l ) {
			$h .= '<option value="' . esc_attr( $k ) . '"' . selected( $sort, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		$h .= '</select></label><noscript><button type="submit">' . esc_html__( 'Sort', 'wbw-reviews' ) . '</button></noscript></form>';
		foreach ( $res['items'] as $r ) {
			$h .= self::card( $r );
		}
		$pages = (int) ceil( $res['total'] / $per );
		if ( $pages > 1 ) {
			$h .= '<nav class="wbwrv-pages" aria-label="' . esc_attr__( 'More reviews', 'wbw-reviews' ) . '">';
			for ( $i = 1; $i <= $pages; $i++ ) {
				$url = add_query_arg( array( 'rvp' . $key => $i, 'rvs' . $key => $sort ) ) . '#wbwrv-list-' . $key;
				$h  .= $i === $page ? '<span aria-current="page">' . (int) $i . '</span>' : '<a href="' . esc_url( $url ) . '">' . (int) $i . '</a>';
			}
			$h .= '</nav>';
		}
		return $h . '</div>';
	}

	/** Carousel or grid of review cards; "testimonials" layouts show big quotes. */
	private static function slider_html( $type, $id, $layout, $limit, $min ) {
		$res = WBWRV_DB::query( array( 'type' => $type, 'id' => $id, 'sort' => $min ? 'highest' : 'newest', 'per_page' => $limit, 'min' => $min ) );
		if ( ! $res['items'] ) {
			return '' === $type || $min ? '' : '<p class="wbwrv-empty">' . esc_html__( 'No reviews yet.', 'wbw-reviews' ) . '</p>';
		}
		$quote = 0 === strpos( $layout, 'testimonials' );
		$grid  = 'grid' === $layout || 'testimonials-grid' === $layout;
		$h     = '<div class="wbwrv-slider' . ( $grid ? ' is-grid' : '' ) . ( $quote ? ' is-quotes' : '' ) . '"><div class="wbwrv-track" tabindex="0">';
		foreach ( $res['items'] as $r ) {
			$h .= $quote ? self::quote( $r ) : self::card( $r, true );
		}
		$h .= '</div>';
		if ( ! $grid && count( $res['items'] ) > 1 ) {
			$h .= '<button type="button" class="wbwrv-nav is-prev" aria-label="' . esc_attr__( 'Previous reviews', 'wbw-reviews' ) . '">‹</button><button type="button" class="wbwrv-nav is-next" aria-label="' . esc_attr__( 'Next reviews', 'wbw-reviews' ) . '">›</button>';
		}
		return $h . '</div>';
	}

	private static function avatar( $r ) {
		$name    = self::display_name( $r );
		$initial = mb_strtoupper( mb_substr( $name, 0, 1 ) );
		$hue     = hexdec( substr( md5( $name ), 0, 2 ) ) * 360 / 255;
		return '<span class="wbwrv-avatar" style="background:hsl(' . (int) $hue . ',45%,42%)" aria-hidden="true">' . esc_html( $initial ) . '</span>';
	}

	private static function verified_badge( $r ) {
		return $r['verified'] ? '<span class="wbwrv-verified" title="' . esc_attr__( 'This reviewer contacted or visited with this agent through our website.', 'wbw-reviews' ) . '"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="currentColor" d="M12 2l2.4 2.2 3.2-.4.9 3.1 2.9 1.5-1 3.1 1 3.1-2.9 1.5-.9 3.1-3.2-.4L12 22l-2.4-2.2-3.2.4-.9-3.1-2.9-1.5 1-3.1-1-3.1 2.9-1.5.9-3.1 3.2.4z"/><path d="M8 12.5l2.6 2.5L16 9.5" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>' . esc_html__( 'Verified client', 'wbw-reviews' ) . '</span>' : '';
	}

	public static function card( $r, $compact = false ) {
		$o    = WBWRV_DB::options();
		$date = mysql2date( get_option( 'date_format' ), get_date_from_gmt( $r['created_at'] ) );
		$h    = '<article class="wbwrv-card" id="review-' . (int) $r['id'] . '">';
		$h   .= '<header>' . self::avatar( $r ) . '<div class="wbwrv-who"><b>' . esc_html( self::display_name( $r ) ) . '</b>' . self::verified_badge( $r ) . '<time datetime="' . esc_attr( mysql2date( 'c', $r['created_at'] ) ) . '">' . esc_html( $date ) . '</time></div>' . self::stars( $r['rating'] ) . '</header>';
		if ( '' !== $r['title'] ) {
			$h .= '<h3 class="wbwrv-title">' . esc_html( $r['title'] ) . '</h3>';
		}
		$body = $compact ? wp_trim_words( $r['body'], 40 ) : $r['body'];
		$h   .= '<div class="wbwrv-body">' . wpautop( esc_html( $body ) ) . '</div>';
		if ( 'site' !== $r['target_type'] && $compact ) {
			$h .= '<p class="wbwrv-about">' . esc_html( sprintf( /* translators: %s: agent or agency */ __( 'About %s', 'wbw-reviews' ), WBWRV_DB::target_name( $r['target_type'], $r['target_id'] ) ) ) . '</p>';
		}
		if ( ! empty( $r['reply'] ) ) {
			$by = $r['reply_by'] ? get_the_author_meta( 'display_name', (int) $r['reply_by'] ) : '';
			$h .= '<div class="wbwrv-reply"><b>' . esc_html( $by ? sprintf( /* translators: %s: name */ __( 'Reply from %s', 'wbw-reviews' ), $by ) : __( 'Reply', 'wbw-reviews' ) ) . '</b>' . wpautop( esc_html( $r['reply'] ) ) . '</div>';
		}
		if ( ! $compact ) {
			$h .= '<footer class="wbwrv-actions">' . self::actions( $r, $o ) . '</footer>';
		}
		return $h . '</article>';
	}

	private static function quote( $r ) {
		$name = self::display_name( $r );
		$h    = '<figure class="wbwrv-quote">' . self::stars( $r['rating'] ) . '<blockquote>' . wpautop( esc_html( wp_trim_words( $r['body'], 55 ) ) ) . '</blockquote><figcaption>' . self::avatar( $r ) . '<span><b>' . esc_html( $name ) . '</b>' . self::verified_badge( $r );
		if ( 'site' !== $r['target_type'] ) {
			$h .= '<small>' . esc_html( sprintf( /* translators: %s: agent or agency */ __( 'about %s', 'wbw-reviews' ), WBWRV_DB::target_name( $r['target_type'], $r['target_id'] ) ) ) . '</small>';
		}
		return $h . '</span></figcaption></figure>';
	}

	private static function actions( $r, $o ) {
		$post = esc_url( admin_url( 'admin-post.php' ) );
		$h    = '';
		if ( self::can_reply( $r ) ) {
			$h .= '<details class="wbwrv-more"><summary>' . esc_html( $r['reply'] ? __( 'Edit reply', 'wbw-reviews' ) : __( 'Reply', 'wbw-reviews' ) ) . '</summary><form method="post" action="' . $post . '"><input type="hidden" name="action" value="wbwrv_reply"><input type="hidden" name="id" value="' . (int) $r['id'] . '">' . wp_nonce_field( 'wbwrv_reply_' . $r['id'], '_wpnonce', true, false ) . '<label class="screen-reader-text" for="wbwrv-rp-' . (int) $r['id'] . '">' . esc_html__( 'Your reply', 'wbw-reviews' ) . '</label><textarea id="wbwrv-rp-' . (int) $r['id'] . '" name="reply" rows="3" maxlength="2000">' . esc_textarea( (string) $r['reply'] ) . '</textarea><button type="submit" class="wbwrv-btn is-small">' . esc_html__( 'Publish reply', 'wbw-reviews' ) . '</button></form></details>';
		}
		if ( $o['edit'] && self::is_author( $r ) ) {
			$h .= '<details class="wbwrv-more"><summary>' . esc_html__( 'Edit', 'wbw-reviews' ) . '</summary><form method="post" action="' . $post . '" class="wbwrv-edit"><input type="hidden" name="action" value="wbwrv_edit"><input type="hidden" name="id" value="' . (int) $r['id'] . '">' . wp_nonce_field( 'wbwrv_edit_' . $r['id'], '_wpnonce', true, false ) . self::star_input( (int) $r['rating'], 'e' . $r['id'] ) . '<input type="text" name="title" value="' . esc_attr( $r['title'] ) . '" maxlength="120" aria-label="' . esc_attr__( 'Title', 'wbw-reviews' ) . '"><textarea name="body" rows="4" maxlength="3000" aria-label="' . esc_attr__( 'Your review', 'wbw-reviews' ) . '">' . esc_textarea( $r['body'] ) . '</textarea><button type="submit" class="wbwrv-btn is-small">' . esc_html__( 'Save changes', 'wbw-reviews' ) . '</button></form></details>';
			$h .= '<form method="post" action="' . $post . '" class="wbwrv-inline wbwrv-del"><input type="hidden" name="action" value="wbwrv_delete"><input type="hidden" name="id" value="' . (int) $r['id'] . '">' . wp_nonce_field( 'wbwrv_delete_' . $r['id'], '_wpnonce', true, false ) . '<button type="submit" class="wbwrv-link">' . esc_html__( 'Delete', 'wbw-reviews' ) . '</button></form>';
		}
		if ( ! self::is_author( $r ) ) {
			$h .= '<form method="post" action="' . $post . '" class="wbwrv-inline wbwrv-report"><input type="hidden" name="action" value="wbwrv_report"><input type="hidden" name="id" value="' . (int) $r['id'] . '"><input type="hidden" name="t" value="' . esc_attr( self::time_token() ) . '"><button type="submit" class="wbwrv-link">' . esc_html__( 'Report', 'wbw-reviews' ) . '</button></form>';
		}
		return $h;
	}

	private static function star_input( $value, $uid ) {
		$h = '<fieldset class="wbwrv-rate"><legend>' . esc_html__( 'Your rating', 'wbw-reviews' ) . ' <span class="wbwrv-req" aria-hidden="true">*</span></legend><span class="wbwrv-rate-stars">';
		for ( $i = 5; $i >= 1; $i-- ) {
			/* translators: %d: number of stars */
			$h .= '<input type="radio" id="wbwrv-' . esc_attr( $uid ) . '-' . $i . '" name="rating" value="' . $i . '"' . checked( $value, $i, false ) . ' required><label for="wbwrv-' . esc_attr( $uid ) . '-' . $i . '" title="' . esc_attr( sprintf( _n( '%d star', '%d stars', $i, 'wbw-reviews' ), $i ) ) . '"><span class="screen-reader-text">' . esc_html( sprintf( _n( '%d star', '%d stars', $i, 'wbw-reviews' ), $i ) ) . '</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3 6.1 20.6l1.3-6.6L2.5 9.4l6.6-.8z"/></svg></label>';
		}
		return $h . '</span><output class="wbwrv-rate-word" aria-live="polite"></output></fieldset>';
	}

	/** The "Write a review" form, with the message after sending. */
	public static function form( $type, $id, $standalone = false ) {
		$o      = WBWRV_DB::options();
		$fid    = 'wbwrv-form-' . $type . '-' . $id;
		$name   = WBWRV_DB::target_name( $type, $id );
		$msg    = isset( $_GET['wbwrv_msg'] ) ? sanitize_key( wp_unslash( $_GET['wbwrv_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$fk     = isset( $_GET['wbwrv_f'] ) ? sanitize_key( wp_unslash( $_GET['wbwrv_f'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$old    = $fk ? get_transient( 'wbwrv_f_' . $fk ) : false;
		$old    = is_array( $old ) && $old['target'] === $type . '-' . $id ? $old : array();
		$invite = isset( $_GET['wbwrv_invite'] ) ? WBWRV_DB::invite_get( sanitize_text_field( wp_unslash( $_GET['wbwrv_invite'] ) ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification
		$invite = ( $invite && $invite['type'] === $type && (int) $invite['id'] === (int) $id ) ? $invite : null;
		$user   = wp_get_current_user();
		$title  = 'site' === $type ? __( 'Review our service', 'wbw-reviews' ) : sprintf( /* translators: %s: agent or agency */ __( 'Review %s', 'wbw-reviews' ), $name );
		$h      = '<section class="wbwrv-form-wrap' . ( $standalone ? ' is-standalone' : '' ) . '" id="' . esc_attr( $fid ) . '"><h3>' . esc_html( $title ) . '</h3>';
		$notes  = array(
			'sent'    => array( 'ok', __( 'Thank you! Your review is now live.', 'wbw-reviews' ) ),
			'pending' => array( 'ok', __( 'Thank you! Your review will appear after a quick check.', 'wbw-reviews' ) ),
			'saved'   => array( 'ok', __( 'Your changes are saved.', 'wbw-reviews' ) ),
			'deleted' => array( 'ok', __( 'Your review was deleted.', 'wbw-reviews' ) ),
			'replied' => array( 'ok', __( 'Your reply is published.', 'wbw-reviews' ) ),
			'reported' => array( 'ok', __( 'Thank you. The site owner will look at this review.', 'wbw-reviews' ) ),
		);
		$errs   = array(
			'rating'   => __( 'Please choose 1 to 5 stars.', 'wbw-reviews' ),
			/* translators: %d: number of characters */
			'short'    => sprintf( __( 'Please write at least %d characters about your experience.', 'wbw-reviews' ), (int) $o['min_length'] ),
			'name'     => __( 'Please enter your name.', 'wbw-reviews' ),
			'email'    => __( 'Please enter a valid e-mail address. It is never shown.', 'wbw-reviews' ),
			'consent'  => __( 'Please agree to the review terms.', 'wbw-reviews' ),
			'twice'    => __( 'You have already reviewed this agent. You can edit your review instead.', 'wbw-reviews' ),
			'fast'     => __( 'That was very quick. Please wait a few seconds and send again.', 'wbw-reviews' ),
			'limit'    => __( 'Too many reviews from your connection. Please try again later.', 'wbw-reviews' ),
			'login'    => __( 'Please log in to write a review.', 'wbw-reviews' ),
			'verified' => __( 'Only clients who contacted this agent through our website can write a review.', 'wbw-reviews' ),
			'error'    => __( 'Sorry, something went wrong. Please try again.', 'wbw-reviews' ),
		);
		if ( isset( $notes[ $msg ] ) && ( ! $old || in_array( $msg, array( 'sent', 'pending' ), true ) ) ) {
			$h .= '<p class="wbwrv-notice is-ok" role="status">' . esc_html( $notes[ $msg ][1] ) . '</p>';
		} elseif ( $old && isset( $errs[ $old['error'] ] ) ) {
			$h .= '<p class="wbwrv-notice is-error" role="alert">' . esc_html( $errs[ $old['error'] ] ) . '</p>';
		} elseif ( 'error' === $msg ) {
			$h .= '<p class="wbwrv-notice is-error" role="alert">' . esc_html( $errs['error'] ) . '</p>';
		}
		if ( 'logged_in' === $o['who'] && ! is_user_logged_in() ) {
			return $h . '<p>' . esc_html__( 'Please log in to write a review.', 'wbw-reviews' ) . ' <a class="wbwrv-btn is-small" href="' . esc_url( wp_login_url( get_permalink() . '#' . $fid ) ) . '">' . esc_html__( 'Log in', 'wbw-reviews' ) . '</a></p></section>';
		}
		if ( 'verified' === $o['who'] ) {
			$h .= '<p class="wbwrv-hint">' . esc_html__( 'Reviews are open to clients who contacted us through this website. Use the same e-mail address.', 'wbw-reviews' ) . '</p>';
		}
		$v = static function ( $k, $d = '' ) use ( $old ) {
			return isset( $old[ $k ] ) ? $old[ $k ] : $d;
		};
		$h .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbwrv-form" novalidate>';
		$h .= '<input type="hidden" name="action" value="wbwrv_submit"><input type="hidden" name="type" value="' . esc_attr( $type ) . '"><input type="hidden" name="id" value="' . (int) $id . '"><input type="hidden" name="t" value="' . esc_attr( self::time_token() ) . '">';
		if ( $invite ) {
			$h .= '<input type="hidden" name="invite" value="' . esc_attr( sanitize_text_field( wp_unslash( $_GET['wbwrv_invite'] ) ) ) . '">'; // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput
		}
		$h .= '<p class="wbwrv-hp" aria-hidden="true"><label>' . esc_html__( 'Leave this empty', 'wbw-reviews' ) . '<input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>';
		$h .= self::star_input( (int) $v( 'rating', 0 ), $type . $id );
		if ( $o['title'] ) {
			$h .= '<p><label for="' . esc_attr( $fid ) . '-title">' . esc_html__( 'Title', 'wbw-reviews' ) . '</label><input type="text" id="' . esc_attr( $fid ) . '-title" name="title" maxlength="120" value="' . esc_attr( $v( 'title' ) ) . '" placeholder="' . esc_attr__( 'Sold our flat in three weeks', 'wbw-reviews' ) . '"></p>';
		}
		$h .= '<p><label for="' . esc_attr( $fid ) . '-body">' . esc_html__( 'Your review', 'wbw-reviews' ) . ' <span class="wbwrv-req" aria-hidden="true">*</span></label><textarea id="' . esc_attr( $fid ) . '-body" name="body" rows="5" maxlength="3000" required minlength="' . (int) $o['min_length'] . '" placeholder="' . esc_attr__( 'How did they help you? What went well? What could be better?', 'wbw-reviews' ) . '">' . esc_textarea( $v( 'body' ) ) . '</textarea></p>';
		if ( ! is_user_logged_in() ) {
			$h .= '<div class="wbwrv-row"><p><label for="' . esc_attr( $fid ) . '-name">' . esc_html__( 'Your name', 'wbw-reviews' ) . ' <span class="wbwrv-req" aria-hidden="true">*</span></label><input type="text" id="' . esc_attr( $fid ) . '-name" name="name" maxlength="80" required autocomplete="name" value="' . esc_attr( $v( 'name', $invite ? $invite['name'] : '' ) ) . '"></p>';
			$h .= '<p><label for="' . esc_attr( $fid ) . '-email">' . esc_html__( 'E-mail (never shown)', 'wbw-reviews' ) . ' <span class="wbwrv-req" aria-hidden="true">*</span></label><input type="email" id="' . esc_attr( $fid ) . '-email" name="email" maxlength="190" required autocomplete="email" value="' . esc_attr( $v( 'email', $invite ? $invite['email'] : '' ) ) . '"></p></div>';
		} else {
			$h .= '<p class="wbwrv-hint">' . esc_html( sprintf( /* translators: %s: name */ __( 'Posting as %s.', 'wbw-reviews' ), $user->display_name ) ) . '</p>';
		}
		$terms = '' !== trim( $o['privacy'] ) ? $o['privacy'] : __( 'My review is honest and about my own experience. The site may check it before showing it.', 'wbw-reviews' );
		$h    .= '<p class="wbwrv-consent"><label><input type="checkbox" name="consent" value="1" required' . checked( $v( 'consent' ), '1', false ) . '> ' . esc_html( $terms ) . '</label></p>';
		$h    .= '<p><button type="submit" class="wbwrv-btn">' . esc_html__( 'Send review', 'wbw-reviews' ) . '</button></p></form></section>';
		return $h;
	}

	/* ------------------------------------------------------------ actions */

	public static function handle_submit() {
		$o    = WBWRV_DB::options();
		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- public form, protected by a signed time token, a honeypot and a rate limit.
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( WBWRV_DB::types()[ $type ] ) || ! WBWRV_DB::valid_target( $type, $id ) ) {
			self::back( array( 'wbwrv_msg' => 'error' ) );
		}
		if ( 'site' === $type ) {
			$id = 0;
		}
		// phpcs:disable WordPress.Security.NonceVerification
		$data = array(
			'rating'  => isset( $_POST['rating'] ) ? absint( $_POST['rating'] ) : 0,
			'title'   => isset( $_POST['title'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['title'] ) ), 0, 120 ) : '',
			'body'    => isset( $_POST['body'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['body'] ) ), 0, 3000 ) : '',
			'name'    => isset( $_POST['name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['name'] ) ), 0, 80 ) : '',
			'email'   => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
			'consent' => empty( $_POST['consent'] ) ? '' : '1',
		);
		$trap  = ! empty( $_POST['website'] );
		$time  = isset( $_POST['t'] ) ? sanitize_text_field( wp_unslash( $_POST['t'] ) ) : '';
		$token = isset( $_POST['invite'] ) ? sanitize_text_field( wp_unslash( $_POST['invite'] ) ) : '';
		// phpcs:enable
		$fail = static function ( $code ) use ( $data, $type, $id ) {
			$key = strtolower( wp_generate_password( 12, false, false ) );
			set_transient( 'wbwrv_f_' . $key, array_merge( $data, array( 'error' => $code, 'target' => $type . '-' . $id ) ), 15 * MINUTE_IN_SECONDS );
			self::back( array( 'wbwrv_f' => $key ), 'wbwrv-form-' . $type . '-' . $id );
		};
		if ( $trap ) {
			self::back( array( 'wbwrv_msg' => 'pending' ), 'wbwrv-form-' . $type . '-' . $id ); // Robots get a normal answer and nothing is saved.
		}
		if ( ! self::time_ok( $time ) ) {
			$fail( 'fast' );
		}
		$user = wp_get_current_user();
		if ( $user->ID ) {
			$data['name']  = $user->display_name;
			$data['email'] = $user->user_email;
		} elseif ( 'logged_in' === $o['who'] ) {
			$fail( 'login' );
		}
		if ( $data['rating'] < 1 || $data['rating'] > 5 ) {
			$fail( 'rating' );
		}
		if ( mb_strlen( $data['body'] ) < (int) $o['min_length'] ) {
			$fail( 'short' );
		}
		if ( '' === $data['name'] ) {
			$fail( 'name' );
		}
		if ( ! is_email( $data['email'] ) ) {
			$fail( 'email' );
		}
		if ( '1' !== $data['consent'] ) {
			$fail( 'consent' );
		}
		if ( WBWRV_DB::by_email( $type, $id, $data['email'] ) ) {
			$fail( 'twice' );
		}
		$ip = self::ip_hash();
		$rl = (int) get_transient( 'wbwrv_rl_' . $ip );
		if ( $rl >= 3 && ! current_user_can( 'moderate_comments' ) ) {
			$fail( 'limit' );
		}
		set_transient( 'wbwrv_rl_' . $ip, $rl + 1, HOUR_IN_SECONDS );

		$verified = '';
		$invite   = $token ? WBWRV_DB::invite_get( $token ) : null;
		if ( $invite && $invite['type'] === $type && (int) $invite['id'] === $id && strtolower( $invite['email'] ) === strtolower( $data['email'] ) ) {
			$verified = 'invite';
		} else {
			$invite   = null;
			$verified = WBWRV_DB::is_client( $type, $id, $data['email'] );
		}
		if ( 'verified' === $o['who'] && ! $verified ) {
			$fail( 'verified' );
		}
		$links  = preg_match_all( '~https?://|www\.~i', $data['body'] . ' ' . $data['title'] );
		$status = 'pending';
		if ( $links > 2 ) {
			$status = 'spam';
		} elseif ( 'none' === $o['moderation'] || ( 'verified' === $o['moderation'] && $verified ) ) {
			$status = 'approved';
		}
		$rid = WBWRV_DB::insert(
			array(
				'target_type' => $type,
				'target_id'   => $id,
				'user_id'     => (int) $user->ID,
				'name'        => $data['name'],
				'email'       => $data['email'],
				'rating'      => $data['rating'],
				'title'       => $data['title'],
				'body'        => $data['body'],
				'status'      => $status,
				'verified'    => $verified ? 1 : 0,
				'verified_by' => $verified,
				'ip_hash'     => $ip,
			)
		);
		if ( $invite ) {
			WBWRV_DB::invite_use( $token );
		}
		if ( 'approved' === $status ) {
			do_action( 'wbwrv_review_approved', WBWRV_DB::get( $rid ) );
		}
		if ( $o['notify_admin'] && 'spam' !== $status ) {
			$r = WBWRV_DB::get( $rid );
			/* translators: 1: stars, 2: agent or agency */
			wp_mail( get_option( 'admin_email' ), sprintf( __( 'New %1$d-star review for %2$s', 'wbw-reviews' ), $r['rating'], WBWRV_DB::target_name( $type, $id ) ), self::mail_body( $r ) . "\n\n" . ( 'pending' === $status ? __( 'It is waiting for your approval:', 'wbw-reviews' ) : __( 'It is already live. Manage reviews:', 'wbw-reviews' ) ) . "\n" . WBWRV_Admin::url() );
		}
		self::back( array( 'wbwrv_msg' => 'approved' === $status ? 'sent' : 'pending' ), 'wbwrv-form-' . $type . '-' . $id );
	}

	public static function mail_body( $r ) {
		return sprintf( "%s ★ %d/5\n%s\n\n%s\n\n— %s", WBWRV_DB::target_name( $r['target_type'], $r['target_id'] ), $r['rating'], $r['title'], $r['body'], $r['name'] );
	}

	public static function notify_agent( $r ) {
		if ( ! $r || ! WBWRV_DB::options()['notify_agent'] ) {
			return;
		}
		$to = WBWRV_DB::target_email( $r['target_type'], $r['target_id'] );
		if ( ! $to ) {
			return;
		}
		/* translators: %d: stars */
		wp_mail( $to, sprintf( __( 'You have a new %d-star review', 'wbw-reviews' ), $r['rating'] ), self::mail_body( $r ) . "\n\n" . __( 'See it and reply here:', 'wbw-reviews' ) . "\n" . WBWRV_DB::target_url( $r['target_type'], $r['target_id'] ) . '#review-' . $r['id'] );
	}

	private static function own_review() {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked by the caller.
		$r  = $id ? WBWRV_DB::get( $id ) : null;
		return $r;
	}

	public static function handle_edit() {
		$r = self::own_review();
		if ( ! $r || ! check_admin_referer( 'wbwrv_edit_' . $r['id'] ) || ! self::is_author( $r ) || ! WBWRV_DB::options()['edit'] ) {
			self::back( array( 'wbwrv_msg' => 'error' ) );
		}
		$o      = WBWRV_DB::options();
		$rating = isset( $_POST['rating'] ) ? absint( $_POST['rating'] ) : 0;
		$body   = isset( $_POST['body'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['body'] ) ), 0, 3000 ) : '';
		if ( $rating < 1 || $rating > 5 || mb_strlen( $body ) < (int) $o['min_length'] ) {
			self::back( array( 'wbwrv_msg' => 'error' ), 'review-' . $r['id'] );
		}
		$status = ( 'none' === $o['moderation'] || ( 'verified' === $o['moderation'] && $r['verified'] ) ) ? $r['status'] : 'pending';
		WBWRV_DB::update(
			$r['id'],
			array(
				'rating' => $rating,
				'title'  => isset( $_POST['title'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['title'] ) ), 0, 120 ) : '',
				'body'   => $body,
				'status' => 'spam' === $r['status'] ? 'spam' : $status,
			)
		);
		self::back( array( 'wbwrv_msg' => 'pending' === $status ? 'pending' : 'saved' ), 'wbwrv-form-' . $r['target_type'] . '-' . $r['target_id'] );
	}

	public static function handle_delete() {
		$r = self::own_review();
		if ( ! $r || ! check_admin_referer( 'wbwrv_delete_' . $r['id'] ) || ! self::is_author( $r ) || ! WBWRV_DB::options()['edit'] ) {
			self::back( array( 'wbwrv_msg' => 'error' ) );
		}
		WBWRV_DB::delete( $r['id'] );
		self::back( array( 'wbwrv_msg' => 'deleted' ), 'wbwrv-form-' . $r['target_type'] . '-' . $r['target_id'] );
	}

	public static function handle_reply() {
		$r = self::own_review();
		if ( ! $r || ! check_admin_referer( 'wbwrv_reply_' . $r['id'] ) || ! self::can_reply( $r ) ) {
			self::back( array( 'wbwrv_msg' => 'error' ) );
		}
		$reply = isset( $_POST['reply'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['reply'] ) ), 0, 2000 ) : '';
		WBWRV_DB::update(
			$r['id'],
			array(
				'reply'    => $reply,
				'reply_by' => '' === $reply ? 0 : get_current_user_id(),
				'reply_at' => '' === $reply ? null : current_time( 'mysql', true ),
			)
		);
		if ( '' !== $reply && empty( $r['reply'] ) && is_email( $r['email'] ) ) {
			/* translators: %s: agent or agency */
			wp_mail( $r['email'], sprintf( __( '%s replied to your review', 'wbw-reviews' ), WBWRV_DB::target_name( $r['target_type'], $r['target_id'] ) ), $reply . "\n\n" . WBWRV_DB::target_url( $r['target_type'], $r['target_id'] ) . '#review-' . $r['id'] );
		}
		self::back( array( 'wbwrv_msg' => 'replied' ), 'review-' . $r['id'] );
	}

	public static function handle_report() {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- public button, protected by a signed time token and one report per visitor.
		$t  = isset( $_POST['t'] ) ? sanitize_text_field( wp_unslash( $_POST['t'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$r  = $id ? WBWRV_DB::get( $id ) : null;
		if ( ! $r || 'approved' !== $r['status'] || ! self::time_ok( $t ) ) {
			self::back( array( 'wbwrv_msg' => 'reported' ), 'review-' . $id );
		}
		$who  = is_user_logged_in() ? 'u' . get_current_user_id() : substr( self::ip_hash(), 0, 16 );
		$list = array_filter( explode( ',', (string) $r['reporters'] ) );
		if ( ! in_array( $who, $list, true ) ) {
			$list[]  = $who;
			$reports = (int) $r['reports'] + 1;
			$limit   = (int) WBWRV_DB::options()['report_hide'];
			$data    = array( 'reports' => $reports, 'reporters' => implode( ',', array_slice( $list, -200 ) ) );
			if ( $limit && $reports >= $limit ) {
				$data['status'] = 'hidden';
			}
			WBWRV_DB::update( $r['id'], $data );
			/* translators: %s: agent or agency */
			wp_mail( get_option( 'admin_email' ), sprintf( __( 'A review of %s was reported', 'wbw-reviews' ), WBWRV_DB::target_name( $r['target_type'], $r['target_id'] ) ), self::mail_body( $r ) . "\n\n" . sprintf( /* translators: %d: number */ __( 'Reports so far: %d', 'wbw-reviews' ), $reports ) . ( isset( $data['status'] ) ? "\n" . __( 'The review is now hidden until you check it.', 'wbw-reviews' ) : '' ) . "\n" . WBWRV_Admin::url() );
		}
		self::back( array( 'wbwrv_msg' => 'reported' ), 'wbwrv-form-' . $r['target_type'] . '-' . $r['target_id'] );
	}

	/* ------------------------------------------------------------ WBW Agent and Agency Manager */

	private static function mini( $type, $id, $class ) {
		$count = (int) get_post_meta( $id, '_wbwrv_count', true );
		if ( ! $count ) {
			return '';
		}
		self::enqueue();
		$avg = (float) get_post_meta( $id, '_wbwrv_avg', true );
		/* translators: %s: number of reviews */
		return '<span class="wbwrv wbwrv-mini ' . esc_attr( $class ) . '">' . self::stars( $avg ) . '<b>' . esc_html( number_format_i18n( $avg, 1 ) ) . '</b><span>(' . esc_html( sprintf( _n( '%s review', '%s reviews', $count, 'wbw-reviews' ), number_format_i18n( $count ) ) ) . ')</span></span>';
	}

	public static function card_extra( $html, $a, $type ) {
		return WBWRV_DB::options()['cards'] ? $html . self::mini( $type, $a['id'], 'is-card' ) : $html;
	}

	public static function head_extra( $html, $a, $type ) {
		if ( ! WBWRV_DB::options()['profiles'] ) {
			return $html;
		}
		$m = self::mini( $type, $a['id'], 'is-head' );
		return $html . ( $m ? '<a class="wbwrv-jump" href="#reviews">' . $m . '</a>' : '' );
	}

	public static function profile_section( $html, $a, $type ) {
		if ( ! WBWRV_DB::options()['profiles'] ) {
			return $html;
		}
		/* translators: %s: agent or agency name */
		$title = sprintf( __( 'Reviews of %s', 'wbw-reviews' ), $a['name'] );
		return $html . '<section class="wbwag-reviews" id="reviews"><h2>' . esc_html( $title ) . '</h2>' . self::reviews_block( $type, array( 'id' => $a['id'] ) ) . '</section>';
	}

	/* ------------------------------------------------------------ structured data */

	private static function add_schema( $type, $id, $stats ) {
		if ( ! WBWRV_DB::options()['schema'] || ! $stats['count'] || isset( self::$schema[ $type . $id ] ) ) {
			return;
		}
		$top     = WBWRV_DB::query( array( 'type' => $type, 'id' => $id, 'sort' => 'newest', 'per_page' => 5 ) );
		$reviews = array();
		foreach ( $top['items'] as $r ) {
			$reviews[] = array(
				'@type'         => 'Review',
				'author'        => array( '@type' => 'Person', 'name' => self::display_name( $r ) ),
				'datePublished' => mysql2date( 'Y-m-d', $r['created_at'] ),
				'name'          => $r['title'],
				'reviewBody'    => wp_trim_words( $r['body'], 60 ),
				'reviewRating'  => array( '@type' => 'Rating', 'ratingValue' => (int) $r['rating'], 'bestRating' => 5, 'worstRating' => 1 ),
			);
		}
		self::$schema[ $type . $id ] = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'agent' === $type ? 'RealEstateAgent' : ( 'agency' === $type ? 'RealEstateAgent' : 'Organization' ),
			'name'            => WBWRV_DB::target_name( $type, $id ),
			'url'             => WBWRV_DB::target_url( $type, $id ),
			'aggregateRating' => array( '@type' => 'AggregateRating', 'ratingValue' => $stats['avg'], 'reviewCount' => $stats['count'], 'bestRating' => 5, 'worstRating' => 1 ),
			'review'          => $reviews,
		);
	}

	public static function print_schema() {
		foreach ( self::$schema as $s ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n";
		}
	}
}
