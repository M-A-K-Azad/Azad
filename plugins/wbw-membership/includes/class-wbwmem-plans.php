<?php
/**
 * Membership plans and settings.
 *
 * @package WBWMembership
 */

defined( 'ABSPATH' ) || exit;

class WBWMEM_Plans {

	const OPTION   = 'wbwmem_plans';
	const SETTINGS = 'wbwmem_settings';

	/** The fields of a plan with their defaults. */
	public static function blank() {
		return array(
			'id'        => '',
			'name'      => '',
			'tagline'   => '',
			'price'     => 0,
			'period'    => 'month',
			'days'      => 30,
			'listings'  => 1,
			'featured'  => 0,
			'duration'  => 30,
			'photos'    => 5,
			'agents'    => 1,
			'verified'  => 0,
			'instant'   => 0,
			'highlight' => 0,
			'active'    => 1,
			'color'     => '',
			'features'  => '',
			'cta_url'   => '',
		);
	}

	public static function defaults() {
		$b = self::blank();
		return array(
			'free'    => array_merge( $b, array( 'id' => 'free', 'name' => __( 'Free', 'wbw-membership' ), 'tagline' => __( 'Try it with one home', 'wbw-membership' ), 'price' => 0, 'listings' => 1, 'featured' => 0, 'duration' => 30, 'photos' => 5, 'agents' => 1 ) ),
			'basic'   => array_merge( $b, array( 'id' => 'basic', 'name' => __( 'Basic', 'wbw-membership' ), 'tagline' => __( 'For owners with a few homes', 'wbw-membership' ), 'price' => 999, 'listings' => 5, 'featured' => 1, 'duration' => 60, 'photos' => 12, 'agents' => 1 ) ),
			'pro'     => array_merge( $b, array( 'id' => 'pro', 'name' => __( 'Professional', 'wbw-membership' ), 'tagline' => __( 'For busy agents', 'wbw-membership' ), 'price' => 2499, 'listings' => 25, 'featured' => 5, 'duration' => 90, 'photos' => 25, 'agents' => 5, 'verified' => 1, 'highlight' => 1 ) ),
			'premium' => array_merge( $b, array( 'id' => 'premium', 'name' => __( 'Premium', 'wbw-membership' ), 'tagline' => __( 'For agencies and developers', 'wbw-membership' ), 'price' => 4999, 'listings' => 0, 'featured' => 15, 'duration' => 0, 'photos' => 40, 'agents' => 25, 'verified' => 1, 'instant' => 1 ) ),
			'custom'  => array_merge( $b, array( 'id' => 'custom', 'name' => __( 'Custom', 'wbw-membership' ), 'tagline' => __( 'Big portfolio? Let us talk', 'wbw-membership' ), 'price' => -1, 'listings' => 0, 'featured' => 0, 'duration' => 0, 'photos' => 40, 'agents' => 0, 'verified' => 1, 'instant' => 1, 'features' => __( "Your own limits and price\nHelp moving your listings", 'wbw-membership' ) ) ),
		);
	}

	/** @return array[] Plans by id, in the saved order. */
	public static function all( $only_active = false ) {
		$p = get_option( self::OPTION, null );
		if ( ! is_array( $p ) || ! $p ) {
			$p = self::defaults();
		}
		$out = array();
		foreach ( $p as $id => $plan ) {
			$plan = wp_parse_args( (array) $plan, self::blank() );
			if ( $only_active && ! $plan['active'] ) {
				continue;
			}
			$plan['id']  = $id;
			$out[ $id ] = $plan;
		}
		return $out;
	}

	public static function get( $id ) {
		$all = self::all();
		return $all[ $id ] ?? null;
	}

	/** The plan members are on when they have no paid plan (or null). */
	public static function base() {
		$s = self::settings();
		$p = $s['base_plan'] ? self::get( $s['base_plan'] ) : null;
		return $p && $p['active'] ? $p : null;
	}

	public static function is_paid( $p ) {
		return $p && (float) $p['price'] > 0;
	}

	/** Length of one plan period in seconds (0 = lifetime). */
	public static function seconds( $p ) {
		switch ( $p['period'] ) {
			case 'year':
				return YEAR_IN_SECONDS;
			case 'days':
				return max( 1, (int) $p['days'] ) * DAY_IN_SECONDS;
			case 'lifetime':
				return 0;
			default:
				return 30 * DAY_IN_SECONDS;
		}
	}

	public static function periods() {
		return array(
			'month'    => __( 'per month', 'wbw-membership' ),
			'year'     => __( 'per year', 'wbw-membership' ),
			'days'     => __( 'for a number of days', 'wbw-membership' ),
			'lifetime' => __( 'one time, never ends', 'wbw-membership' ),
		);
	}

	public static function period_label( $p ) {
		switch ( $p['period'] ) {
			case 'year':
				return __( '/ year', 'wbw-membership' );
			case 'days':
				/* translators: %d: days */
				return sprintf( _n( '/ %d day', '/ %d days', (int) $p['days'], 'wbw-membership' ), (int) $p['days'] );
			case 'lifetime':
				return __( 'one time', 'wbw-membership' );
			default:
				return __( '/ month', 'wbw-membership' );
		}
	}

	public static function money( $v ) {
		if ( class_exists( 'WBWPAY_Core' ) ) {
			return WBWPAY_Core::money( $v );
		}
		$pm = function_exists( 'wbw_pm_options' ) ? wbw_pm_options() : array();
		$c  = $pm['currency'] ?? '৳';
		return 'after' === ( $pm['currency_pos'] ?? 'before' ) ? number_format_i18n( $v ) . ' ' . $c : $c . ' ' . number_format_i18n( $v );
	}

	public static function price_html( $p ) {
		if ( (float) $p['price'] < 0 ) {
			return '<span class="wbwmem-price is-talk">' . esc_html__( 'Let\'s talk', 'wbw-membership' ) . '</span>';
		}
		if ( (float) $p['price'] <= 0 ) {
			return '<span class="wbwmem-price">' . esc_html__( 'Free', 'wbw-membership' ) . '</span>';
		}
		return '<span class="wbwmem-price">' . esc_html( self::money( $p['price'] ) ) . '</span> <span class="wbwmem-per">' . esc_html( self::period_label( $p ) ) . '</span>';
	}

	/** The lines shown on a plan card. */
	public static function lines( $p ) {
		$l   = array();
		$l[] = $p['listings'] ? sprintf( /* translators: %d: number */ _n( '%d property listing', '%d property listings', (int) $p['listings'], 'wbw-membership' ), (int) $p['listings'] ) : __( 'Unlimited property listings', 'wbw-membership' );
		if ( (int) $p['featured'] > 0 ) {
			/* translators: %d: number */
			$l[] = sprintf( _n( '%d featured listing each period', '%d featured listings each period', (int) $p['featured'], 'wbw-membership' ), (int) $p['featured'] );
		}
		/* translators: %d: days */
		$l[] = (int) $p['duration'] ? sprintf( __( 'Listings stay live %d days', 'wbw-membership' ), (int) $p['duration'] ) : __( 'Listings never expire', 'wbw-membership' );
		if ( (int) $p['photos'] ) {
			/* translators: %d: number */
			$l[] = sprintf( __( 'Up to %d photos per home', 'wbw-membership' ), (int) $p['photos'] );
		}
		if ( (int) $p['agents'] > 1 ) {
			/* translators: %d: number */
			$l[] = sprintf( __( 'Up to %d agents in your agency', 'wbw-membership' ), (int) $p['agents'] );
		} elseif ( 0 === (int) $p['agents'] ) {
			$l[] = __( 'Any number of agents', 'wbw-membership' );
		}
		if ( $p['verified'] ) {
			$l[] = __( '"Verified" badge on your listings', 'wbw-membership' );
		}
		if ( $p['instant'] ) {
			$l[] = __( 'Listings go live without waiting for review', 'wbw-membership' );
		}
		foreach ( array_filter( array_map( 'trim', explode( "\n", (string) $p['features'] ) ) ) as $x ) {
			$l[] = $x;
		}
		return $l;
	}

	/* ------------------------------------------------------------ settings */

	public static function settings_defaults() {
		return array(
			'base_plan'     => 'free',
			'page'          => 0,
			'reminder_days' => 5,
			'pause_extra'   => 1,
			'credit'        => 1,
			'mail'          => 1,
			'accent'        => '',
			'columns'       => 4,
		);
	}

	public static function settings() {
		$s = get_option( self::SETTINGS, array() );
		return wp_parse_args( is_array( $s ) ? $s : array(), self::settings_defaults() );
	}

	public static function accent() {
		$s = self::settings();
		if ( $s['accent'] ) {
			return $s['accent'];
		}
		return function_exists( 'wbw_pm_options' ) ? (string) wbw_pm_options()['accent'] : '#0e7c66';
	}

	public static function page_url( $args = array() ) {
		$s   = self::settings();
		$url = $s['page'] && 'publish' === get_post_status( $s['page'] ) ? get_permalink( $s['page'] ) : '';
		if ( ! $url && class_exists( 'WBWUA_Dashboard' ) ) {
			$url = WBWUA_Dashboard::url( 'membership' );
		}
		$url = $url ? $url : home_url( '/' );
		return $args ? add_query_arg( $args, $url ) : $url;
	}
}
