<?php
/**
 * The floating button and panel, the sticky bar on phones, the greeting bubble,
 * the [wbw_contact_buttons] shortcode and its block.
 *
 * @package WBWContactButtons
 */

defined( 'ABSPATH' ) || exit;

class WBWCB_Front {

	private static $done = false;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'widget' ), 5 );
		add_shortcode( 'wbw_contact_buttons', array( __CLASS__, 'shortcode' ) );
	}

	public static function register() {
		wp_register_style( 'wbwcb', WBWCB_URL . 'assets/buttons.css', array(), WBWCB_VERSION );
		wp_register_script( 'wbwcb', WBWCB_URL . 'assets/buttons.js', array(), WBWCB_VERSION, true );
		wp_localize_script(
			'wbwcb',
			'WBWCB',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wbwcb' ),
				'track'   => (int) WBWCB_Core::options()['track'],
				'sending' => __( 'Sending…', 'wbw-contact-buttons' ),
				'failed'  => __( 'Something went wrong. Please try again or call us.', 'wbw-contact-buttons' ),
			)
		);
		wp_register_script( 'wbwcb-block', WBWCB_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWCB_VERSION, true );
		register_block_type(
			'wbw/contact-buttons',
			array(
				'editor_script'   => 'wbwcb-block',
				'editor_style'    => 'wbwcb',
				'attributes'      => array(
					'channels' => array( 'type' => 'string', 'default' => '' ),
					'property' => array( 'type' => 'number', 'default' => 0 ),
					'style'    => array( 'type' => 'string', 'default' => 'buttons' ),
				),
				'render_callback' => static function ( $a ) {
					return self::shortcode( $a );
				},
			)
		);
	}

	public static function enqueue() {
		if ( WBWCB_Core::show_here() ) {
			wp_enqueue_style( 'wbwcb' );
			wp_enqueue_script( 'wbwcb' );
		}
	}

	public static function icon( $k, $size = 22 ) {
		$p = array(
			'whatsapp'  => '<path fill="currentColor" stroke="none" d="M12.04 2a9.9 9.9 0 0 0-8.5 15l-1.4 5 5.2-1.4A9.9 9.9 0 1 0 12.04 2zm0 18.1a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3.1.8.8-3-.2-.3a8.2 8.2 0 1 1 7 3.9zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.8-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 2.9 2.9 0 0 0-.9 2.2 5.1 5.1 0 0 0 1.1 2.7 11.6 11.6 0 0 0 4.4 3.9c1.6.7 2.3.8 3.1.6a2.6 2.6 0 0 0 1.7-1.2 2.1 2.1 0 0 0 .2-1.2c-.1-.1-.3-.2-.5-.3z"/>',
			'call'      => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
			'sms'       => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 10h.01M12 10h.01M16 10h.01"/>',
			'email'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
			'messenger' => '<path fill="currentColor" stroke="none" d="M12 2C6.4 2 2 6.1 2 11.6c0 2.9 1.2 5.4 3.2 7.1V22l3-1.7c.9.3 1.8.4 2.8.4 5.6 0 10-4.1 10-9.6S17.6 2 12 2zm1 12.9-2.5-2.7-5 2.7 5.5-5.8 2.6 2.7 4.9-2.7z"/>',
			'telegram'  => '<path fill="currentColor" stroke="none" d="M21.9 4.3 18.7 19.5c-.2 1.1-.9 1.3-1.8.8l-4.9-3.6-2.4 2.3c-.3.3-.5.5-1 .5l.3-5 9.2-8.3c.4-.4-.1-.6-.6-.2L6.2 13.2l-4.9-1.5c-1.1-.3-1.1-1.1.2-1.6L20.6 2.8c.9-.3 1.7.2 1.3 1.5z"/>',
			'callback'  => '<path d="M16 2v6h6M23 1l-7 7"/><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
			'chat'      => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 21l1.9-5.4A8 8 0 1 1 21 12z"/><path d="M8 12h.01M12 12h.01M16 12h.01"/>',
			'close'     => '<path d="M18 6L6 18M6 6l12 12"/>',
		);
		return '<svg viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( $p[ $k ] ?? $p['chat'] ) . '</svg>';
	}

	/** Mail links keep their robot-proof encoding; the rest are checked as URLs. */
	private static function href( $href ) {
		return 0 === strpos( $href, 'mailto:' ) ? esc_attr( $href ) : esc_url( $href, array( 'http', 'https', 'tel', 'sms' ) );
	}

	private static function external( $href ) {
		return 0 === strpos( $href, 'http' ) ? ' target="_blank" rel="noopener"' : '';
	}

	/** The "Call me back" form (used in the panel and by the shortcode). */
	public static function callback_form( $pid ) {
		$id = 'wbwcb-cb-' . wp_unique_id();
		$h  = '<form class="wbwcb-cb" hidden novalidate><p class="wbwcb-cb-h">' . esc_html__( 'We will call you back', 'wbw-contact-buttons' ) . '</p>';
		$h .= '<label for="' . esc_attr( $id ) . '-n">' . esc_html__( 'Your name', 'wbw-contact-buttons' ) . '</label><input id="' . esc_attr( $id ) . '-n" name="name" required autocomplete="name">';
		$h .= '<label for="' . esc_attr( $id ) . '-p">' . esc_html__( 'Phone number', 'wbw-contact-buttons' ) . '</label><input id="' . esc_attr( $id ) . '-p" name="phone" type="tel" required autocomplete="tel" inputmode="tel">';
		$h .= '<label for="' . esc_attr( $id ) . '-w">' . esc_html__( 'Best time to call', 'wbw-contact-buttons' ) . '</label><select id="' . esc_attr( $id ) . '-w" name="when">';
		foreach ( array( __( 'As soon as possible', 'wbw-contact-buttons' ), __( 'Morning', 'wbw-contact-buttons' ), __( 'Afternoon', 'wbw-contact-buttons' ), __( 'Evening', 'wbw-contact-buttons' ) ) as $w ) {
			$h .= '<option>' . esc_html( $w ) . '</option>';
		}
		$h .= '</select><input type="text" name="website" class="wbwcb-hp" tabindex="-1" autocomplete="off" aria-hidden="true"><input type="hidden" name="t" value="' . time() . '"><input type="hidden" name="property" value="' . (int) $pid . '">';
		$h .= '<button type="submit" class="wbwcb-submit">' . esc_html__( 'Call me back', 'wbw-contact-buttons' ) . '</button><p class="wbwcb-status" role="status" aria-live="polite"></p></form>';
		return $h;
	}

	private static function style() {
		$o = WBWCB_Core::options();
		return '--wbwcb-accent:' . esc_attr( $o['accent'] ) . ';--wbwcb-size:' . (int) $o['size'] . 'px;--wbwcb-offset:' . (int) $o['offset'] . 'px';
	}

	public static function widget() {
		if ( self::$done || ! WBWCB_Core::show_here() ) {
			return;
		}
		$o     = WBWCB_Core::options();
		$c     = WBWCB_Core::context();
		$links = WBWCB_Core::links( $c );
		if ( ! $links ) {
			return;
		}
		self::$done = true;
		$open       = WBWCB_Core::is_open();
		$title      = $c['agent'] ? $c['name'] : $o['title'];
		$sub        = $open ? ( $c['agent'] ? __( 'Agent for this property', 'wbw-contact-buttons' ) : $o['subtitle'] ) : $o['closed_note'];
		$photo      = $c['photo'] ? '<img src="' . esc_url( $c['photo'] ) . '" alt="" width="46" height="46">' : '<span>' . esc_html( mb_strtoupper( mb_substr( $title, 0, 1 ) ) ) . '</span>';
		$classes    = 'wbwcb wbwcb-pos-' . ( 'left' === $o['position'] ? 'left' : 'right' ) . ' wbwcb-m-' . esc_attr( $o['mobile'] ) . ( $o['pulse'] ? ' has-pulse' : '' ) . ( $open ? '' : ' is-closed' );
		$h          = '<div class="' . $classes . '" style="' . self::style() . '" data-property="' . (int) $c['property'] . '" data-greet="' . (int) $o['greet_after'] . '">';
		if ( '' !== trim( $o['greeting'] ) && (int) $o['greet_after'] > 0 ) {
			$h .= '<div class="wbwcb-greet" hidden><button type="button" class="wbwcb-greet-x" aria-label="' . esc_attr__( 'Close', 'wbw-contact-buttons' ) . '">' . self::icon( 'close', 14 ) . '</button><button type="button" class="wbwcb-greet-b" data-wbwcb-toggle>' . esc_html( $o['greeting'] ) . '</button></div>';
		}
		$h .= '<div class="wbwcb-panel" id="wbwcb-panel" role="dialog" aria-modal="false" aria-labelledby="wbwcb-title" hidden>';
		$h .= '<div class="wbwcb-head"><span class="wbwcb-photo">' . $photo . '<i class="' . ( $open ? 'is-on' : 'is-off' ) . '"></i></span><div><strong id="wbwcb-title">' . esc_html( $title ) . '</strong><span>' . esc_html( $sub ) . '</span></div><button type="button" class="wbwcb-x" data-wbwcb-toggle aria-label="' . esc_attr__( 'Close', 'wbw-contact-buttons' ) . '">' . self::icon( 'close', 18 ) . '</button></div>';
		if ( $c['property'] && $c['title'] ) {
			$h .= '<p class="wbwcb-about">' . esc_html__( 'About:', 'wbw-contact-buttons' ) . ' <strong>' . esc_html( $c['title'] ) . '</strong>' . ( $c['code'] ? ' · ' . esc_html( $c['code'] ) : '' ) . '</p>';
		}
		$h .= '<div class="wbwcb-list">';
		foreach ( $links as $k => $l ) {
			$h .= '<a class="wbwcb-item" href="' . self::href( $l[1] ) . '" data-ch="' . esc_attr( $k ) . '"' . self::external( $l[1] ) . ' style="--wbwcb-c:' . esc_attr( $l[2] ) . '"><span class="wbwcb-ic">' . self::icon( $k ) . '</span><span class="wbwcb-tx"><strong>' . esc_html( $l[0] ) . '</strong><small>' . esc_html( $l[3] ) . '</small></span></a>';
		}
		$h .= '</div>' . ( isset( $links['callback'] ) ? self::callback_form( $c['property'] ) : '' ) . '</div>';
		$h .= '<button type="button" class="wbwcb-launch" data-wbwcb-toggle aria-expanded="false" aria-controls="wbwcb-panel" aria-label="' . esc_attr( $o['title'] ) . '"><span class="wbwcb-l-open">' . self::icon( isset( $links['whatsapp'] ) && 1 === count( $links ) ? 'whatsapp' : 'chat', 28 ) . '</span><span class="wbwcb-l-close">' . self::icon( 'close', 26 ) . '</span></button>';
		if ( 'bar' === $o['mobile'] ) {
			$bar = '';
			foreach ( array_slice( array_values( array_intersect( (array) $o['bar_items'], array_keys( $links ) ) ), 0, 4 ) as $k ) {
				$l    = $links[ $k ];
				$bar .= '<a class="wbwcb-bar-i" href="' . self::href( $l[1] ) . '" data-ch="' . esc_attr( $k ) . '"' . self::external( $l[1] ) . ' style="--wbwcb-c:' . esc_attr( $l[2] ) . '">' . self::icon( $k, 20 ) . '<span>' . esc_html( 'callback' === $k ? __( 'Call back', 'wbw-contact-buttons' ) : $l[0] ) . '</span></a>';
			}
			$h .= $bar ? '<nav class="wbwcb-bar" aria-label="' . esc_attr__( 'Contact us', 'wbw-contact-buttons' ) . '">' . $bar . '<button type="button" class="wbwcb-bar-i is-more" data-wbwcb-toggle aria-label="' . esc_attr__( 'All ways to contact us', 'wbw-contact-buttons' ) . '">' . self::icon( 'chat', 20 ) . '<span>' . esc_html__( 'More', 'wbw-contact-buttons' ) . '</span></button></nav>' : '';
		}
		echo $h . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
	}

	/** [wbw_contact_buttons channels="whatsapp,call,email" property="" style="buttons|icons"] */
	public static function shortcode( $atts = array() ) {
		$atts = shortcode_atts( array( 'channels' => '', 'property' => 0, 'style' => 'buttons' ), (array) $atts, 'wbw_contact_buttons' );
		$pid  = absint( $atts['property'] );
		if ( ! $pid && 'wbw_property' === get_post_type() && in_the_loop() ) {
			$pid = get_the_ID();
		}
		$links = WBWCB_Core::links( WBWCB_Core::context( $pid ) );
		$only  = array_filter( array_map( 'sanitize_key', explode( ',', (string) $atts['channels'] ) ) );
		if ( $only ) {
			$links = array_intersect_key( $links, array_flip( $only ) );
		}
		if ( ! $links ) {
			return '';
		}
		wp_enqueue_style( 'wbwcb' );
		wp_enqueue_script( 'wbwcb' );
		$icons = 'icons' === $atts['style'];
		$h     = '<div class="wbwcb-inline' . ( $icons ? ' is-icons' : '' ) . '" style="' . self::style() . '" data-property="' . (int) $pid . '"><div class="wbwcb-row">';
		foreach ( $links as $k => $l ) {
			$h .= '<a class="wbwcb-chip" href="' . self::href( $l[1] ) . '" data-ch="' . esc_attr( $k ) . '"' . self::external( $l[1] ) . ' style="--wbwcb-c:' . esc_attr( $l[2] ) . '"' . ( $icons ? ' aria-label="' . esc_attr( $l[0] ) . '" title="' . esc_attr( $l[0] ) . '"' : '' ) . '>' . self::icon( $k, 20 ) . ( $icons ? '' : '<span>' . esc_html( $l[0] ) . '</span>' ) . '</a>';
		}
		$h .= '</div>' . ( isset( $links['callback'] ) ? self::callback_form( $pid ) : '' ) . '</div>';
		return $h;
	}
}
