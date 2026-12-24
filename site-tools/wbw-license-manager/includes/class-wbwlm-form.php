<?php
/**
 * [wbw_license_form] – the "Get your license key" form with a searchable
 * theme / template / plugin picker.
 *
 * @package WBWLicenseManager
 */

defined( 'ABSPATH' ) || exit;

class WBWLM_Form {

	/** @var array|WP_Error|null Result of a submission on this request. */
	private static $result = null;

	public static function init() {
		// The old WBW License Server uses the same shortcode name; register late so this form wins.
		add_action( 'init', array( __CLASS__, 'register_shortcode' ), 999 );
		add_action( 'template_redirect', array( __CLASS__, 'handle' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function register_shortcode() {
		remove_shortcode( 'wbw_license_form' );
		add_shortcode( 'wbw_license_form', array( __CLASS__, 'shortcode' ) );
	}

	public static function assets() {
		wp_register_style( 'wbwlm-form', WBWLM_URL . 'assets/form.css', array(), WBWLM_VERSION );
		wp_register_script( 'wbwlm-form', WBWLM_URL . 'assets/form.js', array(), WBWLM_VERSION, true );
	}

	public static function handle() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || empty( $_POST['wbwlm_action'] ) ) { // phpcs:ignore WordPress.Security
			return;
		}
		if ( ! isset( $_POST['wbwlm_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wbwlm_nonce'] ) ), 'wbwlm_issue' ) ) {
			self::$result = new WP_Error( 'nonce', __( 'Your session expired. Please reload the page and try again.', 'wbw-license-manager' ) );
			return;
		}
		if ( ! empty( $_POST['wbwlm_website'] ) ) { // Honeypot.
			self::$result = new WP_Error( 'spam', __( 'Please try again.', 'wbw-license-manager' ) );
			return;
		}
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$tkey  = 'wbwlm_rl_' . md5( $ip );
		$count = (int) get_transient( $tkey );
		if ( $count >= (int) WBWLM_Store::settings()['rate_limit'] ) {
			self::$result = new WP_Error( 'rate', __( 'Too many requests from your connection. Please try again in an hour.', 'wbw-license-manager' ) );
			return;
		}
		set_transient( $tkey, $count + 1, HOUR_IN_SECONDS );

		$product = isset( $_POST['product'] ) ? sanitize_key( wp_unslash( $_POST['product'] ) ) : '';
		$site    = isset( $_POST['site_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['site_url'] ) ) ) : '';
		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$consent = ! empty( $_POST['consent'] );
		$renew   = isset( $_POST['wbw_renew'] ) ? sanitize_text_field( wp_unslash( $_POST['wbw_renew'] ) ) : '';

		$products = WBWLM_Store::products( true );
		if ( ! isset( $products[ $product ] ) ) {
			self::$result = new WP_Error( 'product', __( 'Please choose a theme, template or plugin.', 'wbw-license-manager' ) );
			return;
		}
		if ( ! $site || ! wp_parse_url( $site, PHP_URL_HOST ) ) {
			self::$result = new WP_Error( 'site', __( 'Please enter your full website address, for example https://example.com', 'wbw-license-manager' ) );
			return;
		}
		if ( ! is_email( $email ) ) {
			self::$result = new WP_Error( 'email', __( 'Please enter a valid email address.', 'wbw-license-manager' ) );
			return;
		}
		$row = WBWLM_Store::issue( $product, $site, $email, $consent, $renew );
		if ( ! is_wp_error( $row ) ) {
			WBWLM_Mailer::send_key( $row );
		}
		self::$result = $row;
	}

	public static function shortcode() {
		wp_enqueue_style( 'wbwlm-form' );
		wp_enqueue_script( 'wbwlm-form' );
		$products = WBWLM_Store::products( true );
		$types    = WBWLM_Store::types();
		$selected = isset( $_REQUEST['product'] ) ? sanitize_key( wp_unslash( $_REQUEST['product'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$renew    = isset( $_REQUEST['wbw_renew'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['wbw_renew'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$site     = isset( $_POST['site_url'] ) ? esc_url( wp_unslash( $_POST['site_url'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $renew && ! $site ) {
			$row = WBWLM_Store::get_by_key( $renew );
			if ( $row ) {
				$site     = $row['site_url'] ? $row['site_url'] : 'https://' . $row['site'];
				$email    = $row['email'];
				$selected = $selected ? $selected : $row['product'];
			}
		}

		ob_start();
		echo '<div class="wbwlm">';

		if ( is_wp_error( self::$result ) ) {
			echo '<div class="wbwlm-msg wbwlm-msg--error" role="alert">' . esc_html( self::$result->get_error_message() ) . '</div>';
		} elseif ( is_array( self::$result ) ) {
			$r    = self::$result;
			$p    = WBWLM_Store::product( $r['product'] );
			$date = date_i18n( get_option( 'date_format' ), strtotime( $r['expires_at'] . ' UTC' ) );
			echo '<div class="wbwlm-msg wbwlm-msg--ok" role="status">';
			echo '<p class="wbwlm-ok-title">' . esc_html( $r['_renewed'] ? __( 'Your key is renewed!', 'wbw-license-manager' ) : __( 'Here is your license key', 'wbw-license-manager' ) ) . '</p>';
			echo '<div class="wbwlm-key"><code id="wbwlm-key">' . esc_html( $r['license_key'] ) . '</code><button type="button" class="wbwlm-copy" data-copy="wbwlm-key">' . esc_html__( 'Copy', 'wbw-license-manager' ) . '</button></div>';
			/* translators: 1: product, 2: date */
			echo '<p>' . esc_html( sprintf( __( '%1$s · valid until %2$s', 'wbw-license-manager' ), $p ? $p['name'] : $r['product'], $date ) ) . '</p>';
			if ( $r['_renewed'] ) {
				echo '<p>' . esc_html__( 'The key itself has not changed. In WordPress, open Settings → WBW Licenses and click Save & check to update the date.', 'wbw-license-manager' ) . '</p>';
			} else {
				echo '<p>' . esc_html__( 'Paste it in your WordPress dashboard under Settings → WBW Licenses, then click Save & check. We have emailed you a copy.', 'wbw-license-manager' ) . '</p>';
			}
			if ( $p && $p['tutorial'] ) {
				echo '<p><a href="' . esc_url( $p['tutorial'] ) . '">' . esc_html__( 'Open the step-by-step tutorial →', 'wbw-license-manager' ) . '</a></p>';
			}
			echo '</div>';
		}

		echo '<form method="post" class="wbwlm-form">';
		wp_nonce_field( 'wbwlm_issue', 'wbwlm_nonce' );
		echo '<input type="hidden" name="wbwlm_action" value="issue">';
		echo '<input type="hidden" name="wbw_renew" value="' . esc_attr( $renew ) . '">';
		echo '<input type="text" name="wbwlm_website" class="wbwlm-hp" tabindex="-1" autocomplete="off" aria-hidden="true">';

		echo '<label for="wbwlm-product">' . esc_html__( 'Theme, template or plugin', 'wbw-license-manager' ) . '</label>';
		echo '<div class="wbwlm-picker" data-count="' . count( $products ) . '">';
		echo '<input type="search" class="wbwlm-search" id="wbwlm-search" placeholder="' . esc_attr__( 'Search themes, templates and plugins…', 'wbw-license-manager' ) . '" autocomplete="off" aria-controls="wbwlm-product" hidden>';
		echo '<select id="wbwlm-product" name="product" required>';
		echo '<option value="">' . esc_html__( '— Choose —', 'wbw-license-manager' ) . '</option>';
		foreach ( $types as $type => $label ) {
			$group = array_filter(
				$products,
				static function ( $p ) use ( $type ) {
					return $type === $p['type'];
				}
			);
			if ( ! $group ) {
				continue;
			}
			echo '<optgroup label="' . esc_attr( $label . 's' ) . '">';
			foreach ( $group as $slug => $p ) {
				printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $slug ), selected( $selected, $slug, false ), esc_html( $p['name'] ) );
			}
			echo '</optgroup>';
		}
		echo '</select>';
		echo '<p class="wbwlm-noresults" hidden>' . esc_html__( 'No match. Try another word.', 'wbw-license-manager' ) . '</p>';
		echo '</div>';

		echo '<label for="wbwlm-site">' . esc_html__( 'Your website address', 'wbw-license-manager' ) . '</label>';
		echo '<input id="wbwlm-site" type="url" name="site_url" value="' . esc_attr( $site ) . '" placeholder="https://example.com" required>';
		echo '<label for="wbwlm-email">' . esc_html__( 'Your email', 'wbw-license-manager' ) . '</label>';
		echo '<input id="wbwlm-email" type="email" name="email" value="' . esc_attr( $email ) . '" required>';
		$s = WBWLM_Store::settings();
		/* translators: %d: days */
		echo '<label class="wbwlm-check"><input type="checkbox" name="consent" value="1" checked> ' . esc_html( sprintf( __( 'Email me a reminder %d days before my key expires.', 'wbw-license-manager' ), (int) $s['reminder_days'] ) ) . '</label>';
		echo '<button type="submit">' . esc_html( $renew ? __( 'Renew my key', 'wbw-license-manager' ) : __( 'Generate my key', 'wbw-license-manager' ) ) . '</button>';
		echo '</form>';
		/* translators: %d: days */
		echo '<p class="wbwlm-small">' . esc_html( sprintf( __( 'Same website + same email = your existing key is renewed (the key stays the same). Keys are valid for %d days unless the product page says otherwise. We store your email and website address only to manage your license.', 'wbw-license-manager' ), (int) $s['duration'] ) ) . ' <a href="' . esc_url( home_url( '/privacy-policy/' ) ) . '">' . esc_html__( 'Privacy Policy', 'wbw-license-manager' ) . '</a></p>';
		echo '</div>';
		return ob_get_clean();
	}
}
