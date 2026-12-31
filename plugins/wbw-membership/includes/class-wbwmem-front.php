<?php
/**
 * Front end: plan cards, member dashboard and the My Account tab.
 *
 * @package WBWMembership
 */

defined( 'ABSPATH' ) || exit;

class WBWMEM_Front {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwmem_buy', array( __CLASS__, 'buy' ) );
		add_action( 'admin_post_nopriv_wbwmem_buy', array( __CLASS__, 'buy' ) );
		add_filter( 'wbwua_tabs', array( __CLASS__, 'ua_tab' ), 25, 2 );
	}

	public static function register() {
		add_shortcode( 'wbw_membership', array( __CLASS__, 'dashboard' ) );
		add_shortcode( 'wbw_membership_plans', array( __CLASS__, 'plans' ) );
		if ( function_exists( 'register_block_type' ) ) {
			wp_register_script( 'wbwmem-block', WBWMEM_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor' ), WBWMEM_VERSION, true );
			register_block_type(
				'wbw/membership-plans',
				array(
					'editor_script'   => 'wbwmem-block',
					'render_callback' => static function () {
						return self::plans( array() );
					},
				)
			);
		}
	}

	public static function assets() {
		wp_register_style( 'wbwmem', WBWMEM_URL . 'assets/membership.css', array(), WBWMEM_VERSION );
		wp_add_inline_style( 'wbwmem', '.wbwmem{--a:' . esc_attr( WBWMEM_Plans::accent() ) . '}' );
	}

	private static function enqueue() {
		if ( ! wp_style_is( 'wbwmem', 'registered' ) ) {
			self::assets();
		}
		wp_enqueue_style( 'wbwmem' );
	}

	/** Buy a plan: create the payment and go to the checkout. */
	public static function buy() {
		$plan = isset( $_POST['plan'] ) ? sanitize_key( $_POST['plan'] ) : '';
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( WBWMEM_Plans::page_url( array( 'wbwmem_pick' => $plan ) ) ) );
			exit;
		}
		check_admin_referer( 'wbwmem_buy' );
		$url = WBWMEM_Subs::buy( get_current_user_id(), $plan );
		if ( is_wp_error( $url ) ) {
			set_transient( 'wbwmem_err_' . get_current_user_id(), $url->get_error_message(), 300 );
			wp_safe_redirect( WBWMEM_Plans::page_url( array( 'wbwmem_msg' => 'error' ) ) );
			exit;
		}
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect -- the checkout page of this site.
		exit;
	}

	private static function date( $mysql ) {
		return $mysql ? wp_date( get_option( 'date_format' ), strtotime( $mysql . ' UTC' ) ) : __( 'Never ends', 'wbw-membership' );
	}

	private static function button( $p, $current ) {
		$is_cur = $current && $current['id'] === $p['id'];
		if ( (float) $p['price'] < 0 ) {
			$url = $p['cta_url'] ? $p['cta_url'] : ( get_page_by_path( 'contact' ) ? get_permalink( get_page_by_path( 'contact' ) ) : home_url( '/' ) );
			return '<a class="wbwmem-btn is-ghost" href="' . esc_url( $url ) . '">' . esc_html__( 'Contact us', 'wbw-membership' ) . '</a>';
		}
		if ( ! WBWMEM_Plans::is_paid( $p ) ) {
			return $is_cur ? '<span class="wbwmem-btn is-current">' . esc_html__( 'Your plan', 'wbw-membership' ) . '</span>' : ( is_user_logged_in() ? '<span class="wbwmem-btn is-ghost is-static">' . esc_html__( 'Included', 'wbw-membership' ) . '</span>' : '<a class="wbwmem-btn is-ghost" href="' . esc_url( wp_registration_url() ) . '">' . esc_html__( 'Sign up free', 'wbw-membership' ) . '</a>' );
		}
		if ( $is_cur && $current['sub'] ) {
			$label = __( 'Renew', 'wbw-membership' );
		} elseif ( $current && $current['sub'] && (float) $p['price'] < (float) $current['price'] ) {
			$label = __( 'Switch when my plan ends', 'wbw-membership' );
		} elseif ( $current && $current['sub'] ) {
			$label = __( 'Upgrade', 'wbw-membership' );
		} else {
			$label = __( 'Choose plan', 'wbw-membership' );
		}
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbwmem_buy"><input type="hidden" name="plan" value="' . esc_attr( $p['id'] ) . '">' . wp_nonce_field( 'wbwmem_buy', '_wpnonce', true, false ) . '<button type="submit" class="wbwmem-btn">' . esc_html( $label ) . '</button></form>';
	}

	/** [wbw_membership_plans columns="4" highlight="pro"] */
	public static function plans( $atts ) {
		$a     = shortcode_atts( array( 'columns' => WBWMEM_Plans::settings()['columns'], 'plans' => '', 'title' => '' ), $atts, 'wbw_membership_plans' );
		$plans = WBWMEM_Plans::all( true );
		if ( $a['plans'] ) {
			$want  = array_map( 'sanitize_key', explode( ',', $a['plans'] ) );
			$plans = array_intersect_key( $plans, array_flip( $want ) );
		}
		if ( ! $plans ) {
			return '';
		}
		self::enqueue();
		$current = is_user_logged_in() ? WBWMEM_Subs::plan_of( get_current_user_id() ) : null;
		$cols    = max( 1, min( 5, (int) $a['columns'] ) );
		$h       = '<div class="wbwmem wbwmem-plans" style="--cols:' . (int) $cols . '">';
		$h      .= $a['title'] ? '<h3 class="wbwmem-title">' . esc_html( $a['title'] ) . '</h3>' : '';
		$h      .= '<div class="wbwmem-grid">';
		foreach ( $plans as $p ) {
			$cls = 'wbwmem-plan' . ( $p['highlight'] ? ' is-hot' : '' ) . ( $current && $current['id'] === $p['id'] ? ' is-mine' : '' );
			$h  .= '<div class="' . esc_attr( $cls ) . '"' . ( $p['color'] ? ' style="--pc:' . esc_attr( $p['color'] ) . '"' : '' ) . '>';
			$h  .= $p['highlight'] ? '<span class="wbwmem-ribbon">' . esc_html__( 'Most popular', 'wbw-membership' ) . '</span>' : '';
			$h  .= '<h4>' . esc_html( $p['name'] ) . '</h4>' . ( $p['tagline'] ? '<p class="wbwmem-tag">' . esc_html( $p['tagline'] ) . '</p>' : '' );
			$h  .= '<div class="wbwmem-cost">' . WBWMEM_Plans::price_html( $p ) . '</div><ul>';
			foreach ( WBWMEM_Plans::lines( $p ) as $l ) {
				$h .= '<li>' . esc_html( $l ) . '</li>';
			}
			$h .= '</ul>' . self::button( $p, $current ) . '</div>';
		}
		return $h . '</div></div>';
	}

	private static function bar( $label, $used, $max, $unit = '' ) {
		$pct = $max ? min( 100, round( $used / $max * 100 ) ) : 0;
		$txt = $max ? sprintf( '%d / %d', $used, $max ) : sprintf( /* translators: %d: number */ __( '%d · no limit', 'wbw-membership' ), $used );
		return '<div class="wbwmem-use"><div class="wbwmem-use-h"><span>' . esc_html( $label ) . '</span><b>' . esc_html( $txt . $unit ) . '</b></div><div class="wbwmem-use-b' . ( $max && $pct >= 100 ? ' is-full' : '' ) . '"><i style="width:' . ( $max ? (int) $pct : 6 ) . '%"></i></div></div>';
	}

	/** [wbw_membership] – the member's plan, usage, plans and history. */
	public static function dashboard( $atts = array() ) {
		self::enqueue();
		if ( ! is_user_logged_in() ) {
			return '<div class="wbwmem"><p class="wbwmem-note">' . esc_html__( 'Log in to see your membership.', 'wbw-membership' ) . ' <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Log in', 'wbw-membership' ) . '</a></p></div>' . self::plans( array() );
		}
		$uid  = get_current_user_id();
		$plan = WBWMEM_Subs::plan_of( $uid );
		$sub  = $plan ? $plan['sub'] : null;
		$u    = WBWMEM_Limits::usage( $uid );
		$msg  = isset( $_GET['wbwmem_msg'] ) ? sanitize_key( $_GET['wbwmem_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$h    = '<div class="wbwmem wbwmem-dash">';
		if ( 'thanks' === $msg ) {
			$pend = WBWMEM_Subs::of_user( $uid, array( 'pending' ) );
			$h   .= $pend && ! $sub ? '<p class="wbwmem-alert">' . esc_html__( 'Thank you! Your plan switches on as soon as the payment is confirmed.', 'wbw-membership' ) . '</p>' : '<p class="wbwmem-alert is-ok">' . esc_html__( 'Thank you! Your membership is updated.', 'wbw-membership' ) . '</p>';
		} elseif ( 'error' === $msg ) {
			$err = get_transient( 'wbwmem_err_' . $uid );
			$h  .= '<p class="wbwmem-alert is-bad">' . esc_html( $err ? $err : __( 'Something went wrong. Please try again.', 'wbw-membership' ) ) . '</p>';
		}
		if ( WBWMEM_Limits::exempt( $uid ) ) {
			$h .= '<p class="wbwmem-note">' . esc_html__( 'You manage this site, so plan limits do not apply to you. This is what members see:', 'wbw-membership' ) . '</p>';
		}
		$h .= '<div class="wbwmem-current"><div><span class="wbwmem-kicker">' . esc_html__( 'Your plan', 'wbw-membership' ) . '</span><h3>' . esc_html( $plan ? $plan['name'] : __( 'No plan', 'wbw-membership' ) ) . '</h3>';
		if ( $sub ) {
			$left = $sub['expires'] ? (int) ceil( ( strtotime( $sub['expires'] . ' UTC' ) - time() ) / DAY_IN_SECONDS ) : 0;
			/* translators: %s: date */
			$h .= '<p>' . esc_html( $sub['expires'] ? sprintf( __( 'Renews or ends on %s', 'wbw-membership' ), self::date( $sub['expires'] ) ) : __( 'Never ends', 'wbw-membership' ) ) . ( $sub['expires'] && $left <= (int) WBWMEM_Plans::settings()['reminder_days'] ? ' <span class="wbwmem-soon">' . esc_html( sprintf( /* translators: %d: days */ _n( '%d day left', '%d days left', $left, 'wbw-membership' ), max( 0, $left ) ) ) . '</span>' : '' ) . '</p>';
		} elseif ( $plan ) {
			$h .= '<p>' . esc_html__( 'The free plan. Upgrade any time for more listings and featured spots.', 'wbw-membership' ) . '</p>';
		}
		$h .= '</div>' . ( $plan && WBWMEM_Plans::is_paid( $plan ) && $sub && $sub['expires'] ? self::button( $plan, $plan ) : '' ) . '</div>';
		foreach ( WBWMEM_Subs::of_user( $uid, array( 'scheduled' ) ) as $s ) {
			/* translators: 1: plan, 2: date */
			$h .= '<p class="wbwmem-note">' . esc_html( sprintf( __( 'Next: %1$s starts on %2$s.', 'wbw-membership' ), $s['plan_name'], self::date( $s['starts'] ) ) ) . '</p>';
		}
		if ( $plan ) {
			$h .= '<div class="wbwmem-usage">';
			$h .= self::bar( __( 'Property listings', 'wbw-membership' ), $u['listings'], $u['listings_max'] );
			if ( $u['featured_max'] ) {
				$h .= self::bar( __( 'Featured listings used', 'wbw-membership' ), $u['featured_max'] - (int) $u['featured_left'], $u['featured_max'] );
			}
			if ( $u['agents'] || $u['agents_max'] > 1 ) {
				$h .= self::bar( __( 'Agents in your agency', 'wbw-membership' ), $u['agents'], $u['agents_max'] );
			}
			$h .= '</div><ul class="wbwmem-facts">';
			foreach ( WBWMEM_Plans::lines( $plan ) as $l ) {
				$h .= '<li>' . esc_html( $l ) . '</li>';
			}
			$h .= '</ul>';
			if ( $u['paused'] ) {
				/* translators: %d: number */
				$h .= '<p class="wbwmem-alert">' . esc_html( sprintf( _n( '%d listing is paused because it is above your plan\'s limit. Upgrade or renew and it comes back automatically.', '%d listings are paused because they are above your plan\'s limit. Upgrade or renew and they come back automatically.', $u['paused'], 'wbw-membership' ), $u['paused'] ) ) . '</p>';
			}
		}
		$h .= '<h3 class="wbwmem-title">' . esc_html__( 'Plans', 'wbw-membership' ) . '</h3>' . self::plans( array() );
		$hist = WBWMEM_Subs::of_user( $uid, array( 'active', 'scheduled', 'expired', 'replaced', 'cancelled' ) );
		if ( $hist ) {
			$st = WBWMEM_Subs::statuses();
			$h .= '<h3 class="wbwmem-title">' . esc_html__( 'History', 'wbw-membership' ) . '</h3><div class="wbwmem-table"><table><thead><tr><th>' . esc_html__( 'Plan', 'wbw-membership' ) . '</th><th>' . esc_html__( 'From', 'wbw-membership' ) . '</th><th>' . esc_html__( 'Until', 'wbw-membership' ) . '</th><th>' . esc_html__( 'Price', 'wbw-membership' ) . '</th><th>' . esc_html__( 'Status', 'wbw-membership' ) . '</th></tr></thead><tbody>';
			foreach ( array_slice( $hist, 0, 12 ) as $s ) {
				$h .= '<tr><td data-l="' . esc_attr__( 'Plan', 'wbw-membership' ) . '">' . esc_html( $s['plan_name'] ) . '</td><td data-l="' . esc_attr__( 'From', 'wbw-membership' ) . '">' . esc_html( self::date( $s['starts'] ) ) . '</td><td data-l="' . esc_attr__( 'Until', 'wbw-membership' ) . '">' . esc_html( self::date( $s['expires'] ) ) . '</td><td data-l="' . esc_attr__( 'Price', 'wbw-membership' ) . '">' . esc_html( $s['price'] > 0 ? WBWMEM_Plans::money( $s['price'] ) : '—' ) . '</td><td data-l="' . esc_attr__( 'Status', 'wbw-membership' ) . '"><span class="wbwmem-st is-' . esc_attr( $s['status'] ) . '">' . esc_html( $st[ $s['status'] ] ?? $s['status'] ) . '</span></td></tr>';
			}
			$h .= '</tbody></table></div>';
			if ( class_exists( 'WBWPAY_Front' ) ) {
				$h .= '<p><a href="' . esc_url( WBWPAY_Front::history_url() ) . '">' . esc_html__( 'Payments and receipts →', 'wbw-membership' ) . '</a></p>';
			}
		}
		return $h . '</div>';
	}

	public static function ua_tab( $tabs, $user = null ) {
		$tabs['membership'] = array(
			__( 'Membership', 'wbw-membership' ),
			'card',
			static function () {
				return self::dashboard();
			},
			null,
		);
		return $tabs;
	}
}
