<?php
/**
 * WBW License Client — bundled inside every free WebBuilderWordPress theme/plugin.
 *
 * - Settings → WBW Licenses: paste the free key.
 * - Checks the key against webbuilderwordpress.com twice a day.
 * - Shows dashboard notices, an admin-bar counter and a dashboard widget with a
 *   clickable "Renew free" link before (and after) the monthly key expires.
 * - Every product works for the key's validity period (set by the site owner on
 *   webbuilderwordpress.com, one month by default). Users are reminded five days
 *   before the key expires. When it expires and is not renewed with a new key,
 *   the product is disabled automatically (after the grace period the server
 *   sends, 0 days by default). Content is never deleted: adding a new key
 *   switches the product straight back on.
 * - lock_down() registers placeholder shortcodes for a disabled product so
 *   visitors never see raw [shortcode] text.
 *
 * Privacy: sends the license key, product slug and site URL to
 * webbuilderwordpress.com. Nothing else.
 *
 * Usage:
 *   require_once __DIR__ . '/inc/class-wbw-license-client.php';
 *   WBW_License_Client::register( array( 'slug' => 'wbw-smart-toc', 'name' => 'WBW Smart TOC', 'type' => 'plugin' ) );
 *   if ( WBW_License_Client::is_active( 'wbw-smart-toc' ) ) { ... }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WBW_License_Client' ) ) :

	class WBW_License_Client {

		const VERSION    = '1.1.0';
		const WARN_DAYS  = 5;
		const SERVER     = 'https://webbuilderwordpress.com';
		const RENEW_PAGE = 'https://webbuilderwordpress.com/get-license-key/';
		const CRON_HOOK  = 'wbw_license_client_check';

		/** @var array slug => args */
		private static $products = array();
		private static $booted   = false;

		public static function register( $args ) {
			$args = wp_parse_args(
				$args,
				array(
					'slug' => '',
					'name' => '',
					'type' => 'plugin',
				)
			);
			if ( ! $args['slug'] ) {
				return;
			}
			self::$products[ $args['slug'] ] = $args;
			self::boot();
		}

		private static function boot() {
			if ( self::$booted ) {
				return;
			}
			self::$booted = true;
			add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
			add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
			add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 100 );
			add_action( 'wp_dashboard_setup', array( __CLASS__, 'dashboard_widget' ) );
			add_action( 'admin_post_wbw_license_save', array( __CLASS__, 'handle_save' ) );
			add_action( 'admin_post_wbw_license_dismiss', array( __CLASS__, 'handle_dismiss' ) );
			add_action( 'admin_init', array( __CLASS__, 'maybe_check' ) );
			add_action( self::CRON_HOOK, array( __CLASS__, 'check_all' ) );
			add_action( 'init', array( __CLASS__, 'schedule' ) );
		}

		/** Server base URL (filterable, e.g. for a staging server). */
		public static function server() {
			return untrailingslashit( apply_filters( 'wbw_license_server_url', self::SERVER ) );
		}

		public static function renew_page() {
			return apply_filters( 'wbw_license_renew_page', self::server() . '/get-license-key/' );
		}

		public static function schedule() {
			if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
				wp_schedule_event( time() + 300, 'twicedaily', self::CRON_HOOK );
			}
		}

		/* ---------------------------------------------------------------- data */

		private static function data( $slug ) {
			return wp_parse_args(
				get_option( 'wbw_license_' . $slug, array() ),
				array(
					'key'        => '',
					'status'     => 'missing',
					'expires_at' => '',
					'days_left'  => 0,
					'grace_days' => 0,
					'renew_url'  => '',
					'tutorial'   => '',
					'message'    => '',
					'checked_at' => 0,
				)
			);
		}

		private static function save_data( $slug, $data ) {
			update_option( 'wbw_license_' . $slug, $data, false );
		}

		public static function renew_url( $slug ) {
			$d = self::data( $slug );
			if ( $d['renew_url'] ) {
				return $d['renew_url'];
			}
			$args = array( 'product' => $slug );
			if ( $d['key'] ) {
				$args['wbw_renew'] = $d['key'];
			}
			return add_query_arg( $args, self::renew_page() );
		}

		/**
		 * Seconds until features pause (negative = paused). null = no key.
		 */
		private static function seconds_left( $slug ) {
			$d = self::data( $slug );
			if ( ! $d['key'] || ! $d['expires_at'] ) {
				return null;
			}
			return strtotime( $d['expires_at'] ) - time();
		}

		/**
		 * True while the key is valid (or inside the grace period the server allows).
		 * False = the product is disabled.
		 */
		public static function is_active( $slug ) {
			$d = self::data( $slug );
			if ( ! $d['key'] || in_array( $d['status'], array( 'invalid', 'revoked', 'site_mismatch', 'missing' ), true ) ) {
				return false;
			}
			$left = self::seconds_left( $slug );
			if ( null === $left ) {
				return false;
			}
			return $left > -1 * DAY_IN_SECONDS * max( 0, (int) $d['grace_days'] );
		}

		/* ---------------------------------------------------------------- remote */

		public static function check( $slug ) {
			$d = self::data( $slug );
			if ( ! $d['key'] ) {
				$d['status'] = 'missing';
				self::save_data( $slug, $d );
				return $d;
			}
			$response = wp_remote_post(
				self::server() . '/wp-json/wbw/v1/check',
				array(
					'timeout' => 8,
					'body'    => array(
						'license_key' => $d['key'],
						'product'     => $slug,
						'site_url'    => home_url(),
					),
				)
			);
			$d['checked_at'] = time();
			if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				// Server unreachable: keep the last known state (site keeps working offline).
				self::save_data( $slug, $d );
				return $d;
			}
			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( is_array( $body ) && isset( $body['status'] ) ) {
				$d['status']     = sanitize_key( $body['status'] );
				$d['expires_at'] = isset( $body['expires_at'] ) ? sanitize_text_field( (string) $body['expires_at'] ) : '';
				$d['days_left']  = isset( $body['days_left'] ) ? (int) $body['days_left'] : 0;
				$d['grace_days'] = isset( $body['grace_days'] ) ? max( 0, (int) $body['grace_days'] ) : 0;
				$d['renew_url']  = isset( $body['renew_url'] ) ? esc_url_raw( $body['renew_url'] ) : '';
				$d['tutorial']   = isset( $body['tutorial'] ) ? esc_url_raw( $body['tutorial'] ) : '';
				$d['message']    = isset( $body['message'] ) ? sanitize_text_field( $body['message'] ) : '';
			}
			self::save_data( $slug, $d );
			return $d;
		}

		public static function check_all() {
			foreach ( array_keys( self::$products ) as $slug ) {
				self::check( $slug );
			}
		}

		public static function maybe_check() {
			if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
				return;
			}
			foreach ( array_keys( self::$products ) as $slug ) {
				$d = self::data( $slug );
				if ( $d['key'] && time() - (int) $d['checked_at'] > 12 * HOUR_IN_SECONDS ) {
					self::check( $slug );
					return; // At most one remote call per page load.
				}
			}
		}

		/* ---------------------------------------------------------------- UI */

		public static function menu() {
			add_options_page( 'WBW Licenses', 'WBW Licenses', 'manage_options', 'wbw-licenses', array( __CLASS__, 'page' ) );
		}

		private static function state( $slug ) {
			$d    = self::data( $slug );
			$left = self::seconds_left( $slug );
			if ( ! $d['key'] ) {
				return 'missing';
			}
			if ( in_array( $d['status'], array( 'invalid', 'revoked', 'site_mismatch' ), true ) ) {
				return 'invalid';
			}
			if ( null === $left ) {
				return 'unknown';
			}
			if ( $left < 0 ) {
				return self::is_active( $slug ) ? 'grace' : 'paused';
			}
			if ( $left < self::WARN_DAYS * DAY_IN_SECONDS ) {
				return 'expiring';
			}
			return 'active';
		}

		private static function label( $slug ) {
			$d     = self::data( $slug );
			$name  = self::$products[ $slug ]['name'];
			$date  = $d['expires_at'] ? date_i18n( get_option( 'date_format' ), strtotime( $d['expires_at'] ) ) : '';
			$pause = $d['expires_at'] ? date_i18n( get_option( 'date_format' ), strtotime( $d['expires_at'] ) + DAY_IN_SECONDS * (int) $d['grace_days'] ) : '';
			switch ( self::state( $slug ) ) {
				case 'missing':
					return sprintf( '%s is disabled until you add a license key from webbuilderwordpress.com. It takes 30 seconds.', $name );
				case 'invalid':
					return sprintf( '%s is disabled: %s', $name, $d['message'] ? $d['message'] : 'the license key is not valid for this site.' );
				case 'expiring':
					$days = max( 0, (int) ceil( self::seconds_left( $slug ) / DAY_IN_SECONDS ) );
					return sprintf( 'Your %1$s key expires on %2$s (%3$s left). Get a new key before then, or %1$s will be disabled automatically.', $name, $date, sprintf( _n( '%d day', '%d days', $days ), $days ) );
				case 'grace':
					return sprintf( 'Your %s key expired on %s. It will be disabled on %s unless you get a new key.', $name, $date, $pause );
				case 'paused':
					return sprintf( '%s is disabled because its license key expired%s. Get a new key from webbuilderwordpress.com to switch it back on. Your content is safe.', $name, $date ? ' on ' . $date : '' );
				case 'unknown':
					return sprintf( '%s: we could not verify your key yet.', $name );
			}
			return sprintf( '%s is active until %s.', $name, $date );
		}

		public static function notices() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			$dismissed = (array) get_user_meta( get_current_user_id(), 'wbw_license_dismissed', true );
			foreach ( array_keys( self::$products ) as $slug ) {
				$state = self::state( $slug );
				if ( 'active' === $state ) {
					continue;
				}
				if ( isset( $dismissed[ $slug ] ) && $dismissed[ $slug ] > time() && in_array( $state, array( 'missing', 'expiring' ), true ) ) {
					continue;
				}
				$class   = in_array( $state, array( 'paused', 'invalid', 'grace', 'missing' ), true ) ? 'notice-error' : ( 'expiring' === $state ? 'notice-warning' : 'notice-info' );
				$button  = 'missing' === $state || 'invalid' === $state ? 'Get a key' : 'Get a new key';
				$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=wbw_license_dismiss&slug=' . rawurlencode( $slug ) ), 'wbw_license_dismiss' );
				printf(
					'<div class="notice %1$s"><p><strong>%2$s</strong></p><p><a class="button button-primary" href="%3$s" target="_blank" rel="noopener">%4$s →</a> <a class="button" href="%5$s">Enter key</a> <a href="%6$s" style="margin-left:8px">Remind me tomorrow</a></p></div>',
					esc_attr( $class ),
					esc_html( self::label( $slug ) ),
					esc_url( self::renew_url( $slug ) ),
					esc_html( $button ),
					esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ),
					esc_url( $dismiss )
				);
			}
		}

		public static function handle_dismiss() {
			if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbw_license_dismiss' ) ) {
				wp_die( 'Not allowed' );
			}
			$slug              = isset( $_GET['slug'] ) ? sanitize_key( wp_unslash( $_GET['slug'] ) ) : '';
			$dismissed         = (array) get_user_meta( get_current_user_id(), 'wbw_license_dismissed', true );
			$dismissed[ $slug ] = time() + DAY_IN_SECONDS;
			update_user_meta( get_current_user_id(), 'wbw_license_dismissed', $dismissed );
			wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
			exit;
		}

		public static function admin_bar( $bar ) {
			if ( ! current_user_can( 'manage_options' ) || ! is_admin_bar_showing() ) {
				return;
			}
			$worst = null;
			foreach ( array_keys( self::$products ) as $slug ) {
				$state = self::state( $slug );
				if ( 'active' !== $state ) {
					$worst = $slug;
					break;
				}
			}
			if ( ! $worst ) {
				return;
			}
			$bar->add_node(
				array(
					'id'    => 'wbw-license',
					'title' => '<span style="color:#ffb900">● WBW key: renew</span>',
					'href'  => self::renew_url( $worst ),
					'meta'  => array( 'target' => '_blank' ),
				)
			);
		}

		public static function dashboard_widget() {
			if ( current_user_can( 'manage_options' ) ) {
				wp_add_dashboard_widget( 'wbw_license_widget', 'WebBuilderWordPress — Free Licenses', array( __CLASS__, 'render_widget' ) );
			}
		}

		public static function render_widget() {
			echo '<ul>';
			foreach ( array_keys( self::$products ) as $slug ) {
				$d = self::data( $slug );
				echo '<li><strong>' . esc_html( self::label( $slug ) ) . '</strong><br>';
				echo '<a href="' . esc_url( self::renew_url( $slug ) ) . '" target="_blank" rel="noopener">' . ( $d['key'] ? 'Get a new key' : 'Get a key' ) . '</a>';
				$tutorial = $d['tutorial'] ? $d['tutorial'] : self::server() . '/';
				echo ' · <a href="' . esc_url( $tutorial ) . '" target="_blank" rel="noopener">Tutorial &amp; tips</a></li>';
			}
			echo '</ul><p><a href="' . esc_url( self::server() . '/blog/' ) . '" target="_blank" rel="noopener">Latest WordPress tutorials on webbuilderwordpress.com →</a></p>';
		}

		public static function page() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			echo '<div class="wrap"><h1>WBW Licenses</h1>';
			echo '<p>Every WebBuilderWordPress theme and plugin works with a license key from <a href="' . esc_url( self::renew_page() ) . '" target="_blank" rel="noopener">webbuilderwordpress.com</a>. A key is valid for a set period (usually one month). You are reminded ' . (int) self::WARN_DAYS . ' days before it expires; if you do not get a new key in time, the product is disabled automatically until you add one. Your content is never deleted.</p>';
			if ( isset( $_GET['wbw_saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				echo '<div class="notice notice-success"><p>Saved and checked.</p></div>';
			}
			foreach ( self::$products as $slug => $p ) {
				$d = self::data( $slug );
				echo '<div class="card" style="max-width:720px"><h2>' . esc_html( $p['name'] ) . ' <small>(' . esc_html( $p['type'] ) . ')</small></h2>';
				echo '<p>' . esc_html( self::label( $slug ) ) . '</p>';
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
				wp_nonce_field( 'wbw_license_save' );
				echo '<input type="hidden" name="action" value="wbw_license_save"><input type="hidden" name="slug" value="' . esc_attr( $slug ) . '">';
				echo '<input type="text" class="regular-text code" name="key" value="' . esc_attr( $d['key'] ) . '" placeholder="WBW-XXXX-XXXX-XXXX-XXXX-XXXX"> ';
				submit_button( 'Save & check', 'primary', 'submit', false );
				echo ' <a class="button" href="' . esc_url( self::renew_url( $slug ) ) . '" target="_blank" rel="noopener">' . ( $d['key'] ? 'Get a new key' : 'Get a key' ) . '</a>';
				if ( $d['expires_at'] && $d['key'] ) {
					echo '<p class="description">Valid until: <strong>' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $d['expires_at'] ) ) ) . '</strong></p>';
				}
				echo '</form>';
				if ( $d['checked_at'] ) {
					echo '<p class="description">Last checked: ' . esc_html( human_time_diff( (int) $d['checked_at'] ) ) . ' ago.</p>';
				}
				echo '</div>';
			}
			echo '</div>';
		}

		/**
		 * Disabled-product placeholders. Call instead of loading the product's
		 * features when is_active() is false.
		 *
		 * @param string $slug Product slug.
		 * @param array  $args shortcodes => string[] tags to neutralise; reason => optional admin notice.
		 */
		public static function lock_down( $slug, $args = array() ) {
			$args = wp_parse_args(
				$args,
				array(
					'shortcodes' => array(),
					'reason'     => '',
				)
			);
			foreach ( (array) $args['shortcodes'] as $tag ) {
				add_shortcode(
					$tag,
					static function () use ( $slug, $args ) {
						if ( ! current_user_can( 'manage_options' ) ) {
							return '';
						}
						$name = isset( self::$products[ $slug ] ) ? self::$products[ $slug ]['name'] : $slug;
						$text = $args['reason'] ? $args['reason'] : sprintf( '%s is disabled until a valid license key is added.', $name );
						return '<div style="border:1px dashed #d63638;padding:12px 16px;border-radius:8px;font:14px/1.5 sans-serif;color:#50575e;background:#fff">' . esc_html( $text ) . ' <a href="' . esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ) . '">Add a key</a> <small>(only administrators see this message)</small></div>';
					}
				);
			}
			if ( $args['reason'] ) {
				add_action(
					'admin_notices',
					static function () use ( $args ) {
						if ( current_user_can( 'manage_options' ) ) {
							echo '<div class="notice notice-error"><p><strong>' . esc_html( $args['reason'] ) . '</strong></p></div>';
						}
					}
				);
			}
		}
		
		public static function handle_save() {
			if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbw_license_save' ) ) {
				wp_die( 'Not allowed' );
			}
			$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
			if ( isset( self::$products[ $slug ] ) ) {
				$d              = self::data( $slug );
				$d['key']       = isset( $_POST['key'] ) ? strtoupper( trim( sanitize_text_field( wp_unslash( $_POST['key'] ) ) ) ) : '';
				$d['renew_url'] = '';
				self::save_data( $slug, $d );
				self::check( $slug );
			}
			wp_safe_redirect( admin_url( 'options-general.php?page=wbw-licenses&wbw_saved=1' ) );
			exit;
		}
	}

endif;
