<?php
/**
 * Front end: featured grids and carousels, the owner "Promote" page and the My Account tab.
 *
 * @package WBWFeatured
 */

defined( 'ABSPATH' ) || exit;

class WBWFT_Front {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwft_buy', array( __CLASS__, 'buy' ) );
		add_filter( 'wbwua_tabs', array( __CLASS__, 'ua_tab' ), 26, 2 );
	}

	public static function register() {
		add_shortcode( 'wbw_featured_properties', array( __CLASS__, 'featured' ) );
		add_shortcode( 'wbw_featured_carousel', array( __CLASS__, 'carousel' ) );
		add_shortcode( 'wbw_feature_property', array( __CLASS__, 'promote' ) );
		if ( function_exists( 'register_block_type' ) ) {
			wp_register_script( 'wbwft-block', WBWFT_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-server-side-render', 'wp-block-editor', 'wp-i18n' ), WBWFT_VERSION, true );
			register_block_type(
				'wbw/featured-properties',
				array(
					'editor_script'   => 'wbwft-block',
					'attributes'      => array(
						'layout'  => array( 'type' => 'string', 'default' => 'carousel' ),
						'count'   => array( 'type' => 'number', 'default' => 8 ),
						'columns' => array( 'type' => 'number', 'default' => 4 ),
						'title'   => array( 'type' => 'string', 'default' => '' ),
					),
					'render_callback' => static function ( $a ) {
						return self::featured( $a );
					},
				)
			);
		}
	}

	public static function assets() {
		$o = WBWFT_Core::options();
		wp_register_style( 'wbwft', WBWFT_URL . 'assets/featured.css', array(), WBWFT_VERSION );
		wp_add_inline_style( 'wbwft', '.wbwft{--fc:' . esc_attr( $o['color'] ) . ';--a:' . esc_attr( function_exists( 'wbw_pm_options' ) ? (string) wbw_pm_options()['accent'] : '#0e7c66' ) . '}' );
		if ( $o['highlight'] ) {
			wp_register_style( 'wbwft-hl', false, array(), WBWFT_VERSION );
			wp_enqueue_style( 'wbwft-hl' );
			wp_add_inline_style( 'wbwft-hl', '.wbw-pl-card.is-featured{box-shadow:0 0 0 2px ' . esc_attr( $o['color'] ) . ',0 10px 28px -14px ' . esc_attr( $o['color'] ) . '}.wbw-pl-card.is-featured .wbw-pl-b-feat{background:' . esc_attr( $o['color'] ) . '}' );
		}
	}

	private static function enqueue() {
		if ( ! wp_style_is( 'wbwft', 'registered' ) ) {
			self::assets();
		}
		wp_enqueue_style( 'wbwft' );
	}

	public static function page_url( $args = array() ) {
		$o   = WBWFT_Core::options();
		$url = $o['page'] && 'publish' === get_post_status( $o['page'] ) ? get_permalink( $o['page'] ) : '';
		if ( ! $url && class_exists( 'WBWUA_Dashboard' ) ) {
			$url = WBWUA_Dashboard::url( 'promote' );
		}
		$url = $url ? $url : home_url( '/' );
		return $args ? add_query_arg( $args, $url ) : $url;
	}

	/* ------------------------------------------------------------ lists */

	/** [wbw_featured_properties layout="grid|carousel|featured|list" count="8" columns="4" title="" purpose="" type="" location=""] */
	public static function featured( $atts ) {
		$a   = shortcode_atts( array( 'layout' => 'grid', 'count' => 8, 'columns' => 4, 'title' => '', 'purpose' => '', 'type' => '', 'location' => '', 'empty' => '' ), $atts, 'wbw_featured_properties' );
		$ids = WBWFT_Core::live_ids();
		if ( $a['purpose'] || $a['type'] || $a['location'] ) {
			$tax = array();
			foreach ( array( 'purpose', 'type', 'location' ) as $k ) {
				if ( $a[ $k ] ) {
					$tax[] = array( 'taxonomy' => 'wbw_property_' . $k, 'field' => 'slug', 'terms' => array_map( 'sanitize_title', explode( ',', $a[ $k ] ) ) );
				}
			}
			$ids = $ids ? get_posts( array( 'post_type' => WBWFT_Core::CPT, 'post__in' => $ids, 'posts_per_page' => 500, 'fields' => 'ids', 'tax_query' => $tax ) ) : array(); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		if ( WBWFT_Core::options()['rotate'] ) {
			shuffle( $ids );
		}
		$ids = array_slice( $ids, 0, max( 1, min( 24, (int) $a['count'] ) ) );
		if ( ! $ids ) {
			return $a['empty'] ? '<p class="wbwft-empty">' . esc_html( $a['empty'] ) . '</p>' : '';
		}
		WBWFT_Core::impressions( $ids );
		if ( shortcode_exists( 'wbw_property_list' ) ) {
			$layout = in_array( $a['layout'], array( 'grid', 'carousel', 'featured', 'list', 'masonry', 'compact' ), true ) ? $a['layout'] : 'grid';
			return do_shortcode( sprintf( '[wbw_property_list ids="%s" layout="%s" columns="%d" per_page="%d" pagination="none" sorting="no" orderby="%s" title="%s"]', implode( ',', $ids ), $layout, max( 1, min( 4, (int) $a['columns'] ) ), count( $ids ), WBWFT_Core::options()['rotate'] ? 'rand' : 'newest', esc_attr( $a['title'] ) ) );
		}
		return self::cards( $ids, $a );
	}

	/** [wbw_featured_carousel] – the same, as a sliding row. */
	public static function carousel( $atts ) {
		$atts           = (array) $atts;
		$atts['layout'] = 'carousel';
		return self::featured( $atts );
	}

	/** Own cards when WBW Property Listings is not active. */
	private static function cards( $ids, $a ) {
		self::enqueue();
		$car = 'carousel' === $a['layout'];
		$h   = '<div class="wbwft wbwft-list' . ( $car ? ' is-carousel' : '' ) . '" style="--cols:' . max( 1, min( 4, (int) $a['columns'] ) ) . '">';
		$h  .= $a['title'] ? '<h3 class="wbwft-title">' . esc_html( $a['title'] ) . '</h3>' : '';
		$h  .= '<div class="wbwft-grid">';
		foreach ( $ids as $id ) {
			$d = class_exists( 'WBWPM_Data' ) ? WBWPM_Data::get( $id ) : null;
			if ( ! $d ) {
				continue;
			}
			$img = $d['image_id'] ? wp_get_attachment_image( $d['image_id'], 'medium_large', false, array( 'loading' => 'lazy', 'alt' => esc_attr( $d['title'] ) ) ) : '<span class="wbwft-noimg"></span>';
			$h  .= '<a class="wbwft-card" href="' . esc_url( $d['url'] ) . '"><span class="wbwft-img">' . $img . '<span class="wbwft-badge">★ ' . esc_html__( 'Featured', 'wbw-featured-properties' ) . '</span></span><span class="wbwft-body"><span class="wbwft-price">' . wp_kses_post( $d['price_html'] ) . '</span><strong>' . esc_html( $d['title'] ) . '</strong><span class="wbwft-loc">' . esc_html( $d['location'] ) . '</span></span></a>';
		}
		return $h . '</div></div>';
	}

	/* ------------------------------------------------------------ owner page */

	public static function buy() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( self::page_url() ) );
			exit;
		}
		check_admin_referer( 'wbwft_buy' );
		$uid  = get_current_user_id();
		$pid  = isset( $_POST['property'] ) ? absint( $_POST['property'] ) : 0;
		$how  = isset( $_POST['how'] ) ? sanitize_key( $_POST['how'] ) : '';
		$days = isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 0;
		$p    = get_post( $pid );
		if ( ! $p || WBWFT_Core::CPT !== $p->post_type || ( (int) $p->post_author !== $uid && ! current_user_can( 'edit_others_posts' ) ) || 'publish' !== $p->post_status ) {
			wp_safe_redirect( self::page_url( array( 'wbwft_msg' => 'owner' ) ) );
			exit;
		}
		if ( 'plan' === $how ) {
			$r = WBWFT_Core::use_plan( $uid, $pid );
			if ( is_wp_error( $r ) ) {
				set_transient( 'wbwft_err_' . $uid, $r->get_error_message(), 300 );
				wp_safe_redirect( self::page_url( array( 'wbwft_msg' => 'error' ) ) );
			} else {
				wp_safe_redirect( self::page_url( array( 'wbwft_msg' => 'plan' ) ) );
			}
			exit;
		}
		$url = WBWFT_Core::buy( $uid, $pid, $days );
		if ( is_wp_error( $url ) ) {
			set_transient( 'wbwft_err_' . $uid, $url->get_error_message(), 300 );
			wp_safe_redirect( self::page_url( array( 'wbwft_msg' => 'error' ) ) );
			exit;
		}
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect -- the checkout page of this site.
		exit;
	}

	private static function when( $mysql ) {
		return wp_date( get_option( 'date_format' ), strtotime( $mysql . ' UTC' ) );
	}

	/** [wbw_feature_property] – owners feature their own listings. */
	public static function promote( $atts = array() ) {
		self::enqueue();
		if ( ! is_user_logged_in() ) {
			return '<div class="wbwft"><p class="wbwft-note">' . esc_html__( 'Log in to feature your properties.', 'wbw-featured-properties' ) . ' <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Log in', 'wbw-featured-properties' ) . '</a></p></div>';
		}
		$uid  = get_current_user_id();
		$o    = WBWFT_Core::options();
		$pkgs = $o['paid'] && function_exists( 'wbw_payments_ready' ) && wbw_payments_ready() ? WBWFT_Core::packages() : array();
		$left = $o['plan'] && class_exists( 'WBWMEM_Subs' ) && function_exists( 'wbwmem_licensed' ) && wbwmem_licensed() ? WBWMEM_Subs::featured_left( $uid ) : null;
		$msg  = isset( $_GET['wbwft_msg'] ) ? sanitize_key( $_GET['wbwft_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$ids  = get_posts( array( 'post_type' => WBWFT_Core::CPT, 'post_status' => 'publish', 'author' => $uid, 'posts_per_page' => 100, 'fields' => 'ids' ) );
		$h    = '<div class="wbwft wbwft-promote">';
		$m    = array(
			'thanks' => array( 'ok', __( 'Thank you! Your property is featured as soon as the payment is confirmed.', 'wbw-featured-properties' ) ),
			'plan'   => array( 'ok', __( 'Done – your property is featured.', 'wbw-featured-properties' ) ),
			'owner'  => array( 'bad', __( 'You can only feature your own published properties.', 'wbw-featured-properties' ) ),
			'error'  => array( 'bad', (string) get_transient( 'wbwft_err_' . $uid ) ),
		);
		if ( isset( $m[ $msg ] ) && $m[ $msg ][1] ) {
			$h .= '<p class="wbwft-alert is-' . esc_attr( $m[ $msg ][0] ) . '">' . esc_html( $m[ $msg ][1] ) . '</p>';
		}
		$h .= '<div class="wbwft-intro"><div><h3>' . esc_html__( 'Put your property on top', 'wbw-featured-properties' ) . '</h3><p>' . esc_html__( 'Featured properties are shown first in search results and listings, in the featured sections of the home page, and with a "Featured" badge.', 'wbw-featured-properties' ) . '</p></div>';
		if ( null !== $left ) {
			/* translators: %d: number */
			$h .= '<div class="wbwft-left"><b>' . (int) $left . '</b><span>' . esc_html( _n( 'free featured listing left in your plan', 'free featured listings left in your plan', (int) $left, 'wbw-featured-properties' ) ) . '</span></div>';
		}
		$h .= '</div>';
		$max  = (int) $o['max'];
		$next = WBWFT_Core::next_free();
		if ( $max && $next > time() + 60 ) {
			/* translators: %s: date */
			$h .= '<p class="wbwft-note">' . esc_html( sprintf( __( 'All featured spots are taken right now. If you feature a property today, it starts on %s – your days are not lost.', 'wbw-featured-properties' ), wp_date( get_option( 'date_format' ), $next ) ) ) . '</p>';
		}
		if ( ! $ids ) {
			return $h . '<p class="wbwft-note">' . esc_html__( 'You have no published properties yet.', 'wbw-featured-properties' ) . ( class_exists( 'WBWSUB_Core' ) ? ' <a href="' . esc_url( WBWSUB_Core::page_url( 'submit' ) ) . '">' . esc_html__( 'Add a property', 'wbw-featured-properties' ) . '</a>' : '' ) . '</p></div>';
		}
		$h .= '<div class="wbwft-rows">';
		foreach ( $ids as $id ) {
			$live  = WBWFT_Core::live( $id );
			$sched = WBWFT_Core::scheduled( $id );
			$thumb = get_the_post_thumbnail( $id, 'thumbnail', array( 'loading' => 'lazy' ) );
			$h    .= '<div class="wbwft-row"><a class="wbwft-thumb" href="' . esc_url( get_permalink( $id ) ) . '">' . ( $thumb ? $thumb : '<span class="wbwft-noimg"></span>' ) . '</a><div class="wbwft-info"><strong>' . esc_html( get_the_title( $id ) ) . '</strong>';
			if ( $live ) {
				/* translators: %s: date */
				$h .= '<span class="wbwft-state is-on">★ ' . esc_html( $live['ends'] ? sprintf( __( 'Featured until %s', 'wbw-featured-properties' ), self::when( $live['ends'] ) ) : __( 'Featured', 'wbw-featured-properties' ) ) . '</span>';
				/* translators: 1: impressions, 2: views */
				$h .= '<span class="wbwft-stats">' . esc_html( sprintf( __( 'Shown %1$d times · opened %2$d times', 'wbw-featured-properties' ), $live['impressions'], $live['views'] ) ) . '</span>';
			} elseif ( $sched ) {
				/* translators: %s: date */
				$h .= '<span class="wbwft-state is-wait">' . esc_html( sprintf( __( 'Starts on %s', 'wbw-featured-properties' ), self::when( $sched['starts'] ) ) ) . '</span>';
			} else {
				$h .= '<span class="wbwft-state">' . esc_html__( 'Not featured', 'wbw-featured-properties' ) . '</span>';
			}
			$h .= '</div><div class="wbwft-actions">';
			$form = static function ( $how, $days, $label, $cls = '' ) use ( $id ) {
				return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbwft_buy"><input type="hidden" name="property" value="' . (int) $id . '"><input type="hidden" name="how" value="' . esc_attr( $how ) . '"><input type="hidden" name="days" value="' . (int) $days . '">' . wp_nonce_field( 'wbwft_buy', '_wpnonce', true, false ) . '<button class="wbwft-btn ' . esc_attr( $cls ) . '">' . wp_kses_post( $label ) . '</button></form>';
			};
			if ( null !== $left && $left > 0 && ! $live && ! $sched ) {
				/* translators: %d: days */
				$h .= $form( 'plan', 0, esc_html( sprintf( __( 'Use my plan · %d days', 'wbw-featured-properties' ), (int) $o['plan_days'] ) ), 'is-plan' );
			}
			if ( $live && ! $live['ends'] ) {
				$h .= '<span class="wbwft-muted">' . esc_html__( 'Featured with no end date.', 'wbw-featured-properties' ) . '</span>';
			}
			foreach ( ( $live && ! $live['ends'] ) ? array() : $pkgs as $d => $price ) {
				/* translators: %d: days */
				$lbl = esc_html( sprintf( _n( '%d day', '%d days', $d, 'wbw-featured-properties' ), $d ) ) . ' · <b>' . esc_html( class_exists( 'WBWPAY_Core' ) ? WBWPAY_Core::money( $price ) : (string) $price ) . '</b>';
				$h  .= $form( 'pay', $d, ( $live ? '+ ' : '' ) . $lbl );
			}
			if ( ! $pkgs && ( null === $left || ! $left ) && ! $live ) {
				$h .= '<span class="wbwft-muted">' . esc_html__( 'Contact us to feature this property.', 'wbw-featured-properties' ) . '</span>';
			}
			$h .= '</div></div>';
		}
		$h   .= '</div>';
		$hist = array_filter(
			WBWFT_Core::of_user( $uid ),
			static function ( $e ) {
				return in_array( $e['status'], array( 'ended', 'cancelled' ), true );
			}
		);
		if ( $hist ) {
			$h .= '<h3 class="wbwft-title">' . esc_html__( 'Earlier featured periods', 'wbw-featured-properties' ) . '</h3><div class="wbwft-table"><table><thead><tr><th>' . esc_html__( 'Property', 'wbw-featured-properties' ) . '</th><th>' . esc_html__( 'From', 'wbw-featured-properties' ) . '</th><th>' . esc_html__( 'Until', 'wbw-featured-properties' ) . '</th><th>' . esc_html__( 'Shown', 'wbw-featured-properties' ) . '</th><th>' . esc_html__( 'Opened', 'wbw-featured-properties' ) . '</th></tr></thead><tbody>';
			foreach ( array_slice( $hist, 0, 10 ) as $e ) {
				$h .= '<tr><td>' . esc_html( get_the_title( $e['property_id'] ) ) . '</td><td>' . esc_html( self::when( $e['starts'] ) ) . '</td><td>' . esc_html( $e['ends'] ? self::when( $e['ends'] ) : '—' ) . '</td><td>' . (int) $e['impressions'] . '</td><td>' . (int) $e['views'] . '</td></tr>';
			}
			$h .= '</tbody></table></div>';
		}
		return $h . '</div>';
	}

	public static function ua_tab( $tabs, $user = null ) {
		$uid = $user instanceof WP_User ? $user->ID : get_current_user_id();
		if ( ! $uid || ! get_posts( array( 'post_type' => WBWFT_Core::CPT, 'post_status' => 'publish', 'author' => $uid, 'posts_per_page' => 1, 'fields' => 'ids' ) ) ) {
			return $tabs;
		}
		$tabs['promote'] = array(
			__( 'Promote', 'wbw-featured-properties' ),
			'star',
			static function () {
				return self::promote();
			},
			null,
		);
		return $tabs;
	}
}
