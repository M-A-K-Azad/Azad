<?php
/**
 * Front end: the [wbw_inquiry_form] shortcode / block, its REST endpoint, and the
 * form under property pages when WBW Property Details Pro is not active.
 *
 * @package WBWInquiryManager
 */

defined( 'ABSPATH' ) || exit;

class WBWIQ_Front {

	private static $n = 0;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_shortcode( 'wbw_inquiry_form', array( __CLASS__, 'shortcode' ) );
		add_filter( 'the_content', array( __CLASS__, 'property_form' ), 40 );
	}

	public static function register() {
		$o = WBWIQ_Core::options();
		wp_register_style( 'wbwiq', WBWIQ_URL . 'assets/inquiry.css', array(), WBWIQ_VERSION );
		wp_add_inline_style( 'wbwiq', '.wbwiq{--wbwiq-accent:' . sanitize_hex_color( $o['accent'] ) . '}' );
		wp_register_script( 'wbwiq', WBWIQ_URL . 'assets/inquiry.js', array(), WBWIQ_VERSION, true );
		wp_localize_script(
			'wbwiq',
			'WBWIQ',
			array(
				'rest'  => esc_url_raw( rest_url( 'wbw-iq/v1/send' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'err'   => __( 'Sorry, something went wrong. Please try again or call us.', 'wbw-inquiry-manager' ),
				'wait'  => __( 'Sending…', 'wbw-inquiry-manager' ),
			)
		);
		if ( function_exists( 'register_block_type' ) ) {
			wp_register_script( 'wbwiq-block', WBWIQ_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWIQ_VERSION, true );
			register_block_type(
				'wbw/inquiry-form',
				array(
					'editor_script'   => 'wbwiq-block',
					'render_callback' => array( __CLASS__, 'shortcode' ),
					'attributes'      => array(
						'title'    => array( 'type' => 'string', 'default' => '' ),
						'type'     => array( 'type' => 'string', 'default' => '' ),
						'property' => array( 'type' => 'number', 'default' => 0 ),
					),
				)
			);
		}
	}

	public static function rest() {
		register_rest_route(
			'wbw-iq/v1',
			'/send',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'send' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/** Shows the form under a property when Details Pro (which has its own form) is not active. */
	public static function property_form( $content ) {
		if ( defined( 'WBWPD_VERSION' ) || ! is_singular( 'wbw_property' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$o = WBWIQ_Core::options();
		if ( empty( $o['property_form'] ) ) {
			return $content;
		}
		return $content . self::shortcode(
			array(
				'property' => get_the_ID(),
				'title'    => __( 'Interested in this property?', 'wbw-inquiry-manager' ),
			)
		);
	}

	public static function shortcode( $atts ) {
		$o    = WBWIQ_Core::options();
		$atts = shortcode_atts(
			array(
				'title'    => '',
				'type'     => '',
				'types'    => '',
				'property' => 0,
			),
			(array) $atts,
			'wbw_inquiry_form'
		);
		$pid = absint( $atts['property'] );
		if ( ! $pid && is_singular( 'wbw_property' ) ) {
			$pid = get_the_ID();
		}
		if ( $pid && ( 'wbw_property' !== get_post_type( $pid ) || 'publish' !== get_post_status( $pid ) ) ) {
			$pid = 0;
		}
		$all   = WBWIQ_Core::form_types();
		$types = $atts['types'] ? array_intersect( array_map( 'trim', explode( ',', $atts['types'] ) ), array_keys( $all ) ) : $o['form_types'];
		$types = $types ? array_values( $types ) : array_keys( $all );
		$pick  = in_array( $atts['type'], $types, true ) ? $atts['type'] : '';
		if ( ! $pick && $pid ) {
			$purpose = wp_get_post_terms( $pid, 'wbw_property_purpose', array( 'fields' => 'slugs' ) );
			$purpose = is_array( $purpose ) ? implode( ' ', $purpose ) : '';
			$pick    = false !== strpos( $purpose, 'rent' ) ? 'rent' : 'buy';
			$pick    = in_array( $pick, $types, true ) ? $pick : '';
		}
		$pick  = $pick ? $pick : $types[0];
		$title = '' !== $atts['title'] ? $atts['title'] : $o['form_title'];
		$uid   = 'wbwiq-' . ( ++self::$n );

		wp_enqueue_style( 'wbwiq' );
		wp_enqueue_script( 'wbwiq' );

		$u = wp_get_current_user();
		ob_start();
		?>
		<form class="wbwiq" id="<?php echo esc_attr( $uid ); ?>" novalidate>
			<?php if ( $title ) : ?>
				<h3 class="wbwiq-title"><?php echo esc_html( $title ); ?></h3>
			<?php endif; ?>
			<?php if ( $pid ) : ?>
				<p class="wbwiq-prop"><?php /* translators: %s: property title */ echo esc_html( sprintf( __( 'About: %s', 'wbw-inquiry-manager' ), get_the_title( $pid ) ) ); ?></p>
				<input type="hidden" name="property_id" value="<?php echo (int) $pid; ?>">
			<?php endif; ?>
			<?php if ( count( $types ) > 1 ) : ?>
				<fieldset class="wbwiq-types">
					<legend><?php esc_html_e( 'I want to', 'wbw-inquiry-manager' ); ?></legend>
					<?php foreach ( $types as $t ) : ?>
						<label class="wbwiq-pill"><input type="radio" name="type" value="<?php echo esc_attr( $t ); ?>" <?php checked( $pick, $t ); ?>><span><?php echo esc_html( $all[ $t ] ); ?></span></label>
					<?php endforeach; ?>
				</fieldset>
			<?php else : ?>
				<input type="hidden" name="type" value="<?php echo esc_attr( $types[0] ); ?>">
			<?php endif; ?>
			<div class="wbwiq-grid">
				<p class="wbwiq-f"><label for="<?php echo esc_attr( $uid ); ?>-name"><?php esc_html_e( 'Your name', 'wbw-inquiry-manager' ); ?> <abbr title="<?php esc_attr_e( 'required', 'wbw-inquiry-manager' ); ?>">*</abbr></label><input id="<?php echo esc_attr( $uid ); ?>-name" name="name" type="text" required maxlength="100" autocomplete="name" value="<?php echo esc_attr( $u->exists() ? $u->display_name : '' ); ?>"></p>
				<p class="wbwiq-f"><label for="<?php echo esc_attr( $uid ); ?>-phone"><?php esc_html_e( 'Phone / WhatsApp', 'wbw-inquiry-manager' ); ?> <abbr title="<?php esc_attr_e( 'required', 'wbw-inquiry-manager' ); ?>">*</abbr></label><input id="<?php echo esc_attr( $uid ); ?>-phone" name="phone" type="tel" required maxlength="40" autocomplete="tel"></p>
				<p class="wbwiq-f"><label for="<?php echo esc_attr( $uid ); ?>-email"><?php esc_html_e( 'Email', 'wbw-inquiry-manager' ); ?></label><input id="<?php echo esc_attr( $uid ); ?>-email" name="email" type="email" maxlength="120" autocomplete="email" value="<?php echo esc_attr( $u->exists() ? $u->user_email : '' ); ?>"></p>
				<?php if ( $o['show_location'] ) : ?>
					<p class="wbwiq-f"><label for="<?php echo esc_attr( $uid ); ?>-loc"><?php esc_html_e( 'Preferred area', 'wbw-inquiry-manager' ); ?></label><input id="<?php echo esc_attr( $uid ); ?>-loc" name="location" type="text" maxlength="120"></p>
				<?php endif; ?>
				<?php if ( $o['show_budget'] ) : ?>
					<p class="wbwiq-f"><label for="<?php echo esc_attr( $uid ); ?>-budget"><?php esc_html_e( 'Budget / asking price', 'wbw-inquiry-manager' ); ?></label><input id="<?php echo esc_attr( $uid ); ?>-budget" name="budget" type="text" maxlength="60"></p>
				<?php endif; ?>
			</div>
			<p class="wbwiq-f"><label for="<?php echo esc_attr( $uid ); ?>-msg"><?php esc_html_e( 'Message', 'wbw-inquiry-manager' ); ?></label><textarea id="<?php echo esc_attr( $uid ); ?>-msg" name="message" rows="4" maxlength="3000"></textarea></p>
			<p class="wbwiq-hp" aria-hidden="true"><label><?php esc_html_e( 'Leave this empty', 'wbw-inquiry-manager' ); ?><input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
			<?php if ( $o['consent'] ) : ?>
				<p class="wbwiq-consent"><label><input type="checkbox" name="consent" value="1" required> <?php echo wp_kses( $o['consent'], array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) ) ); ?></label></p>
			<?php endif; ?>
			<input type="hidden" name="t" value="<?php echo esc_attr( (string) time() ); ?>">
			<p class="wbwiq-actions"><button type="submit" class="wbwiq-btn"><?php echo esc_html( $o['button'] ); ?></button></p>
			<div class="wbwiq-msg" role="status" aria-live="polite"></div>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/** REST: store a lead from the form. */
	public static function send( WP_REST_Request $r ) {
		$o = WBWIQ_Core::options();
		if ( '' !== trim( (string) $r['website'] ) ) {
			return rest_ensure_response( array( 'ok' => true, 'message' => $o['success'] ) ); // Honeypot: pretend it worked.
		}
		$t = absint( $r['t'] );
		if ( $t && time() - $t < 3 ) {
			return rest_ensure_response( array( 'ok' => true, 'message' => $o['success'] ) ); // Sent by a bot faster than a human can type.
		}
		$name    = sanitize_text_field( (string) $r['name'] );
		$phone   = sanitize_text_field( (string) $r['phone'] );
		$email   = sanitize_email( (string) $r['email'] );
		$message = sanitize_textarea_field( (string) $r['message'] );
		if ( '' === $name || '' === $phone || mb_strlen( $name ) > 100 || mb_strlen( $phone ) > 40 || mb_strlen( $message ) > 3000 ) {
			return new WP_Error( 'wbwiq_fields', __( 'Please enter your name and phone number.', 'wbw-inquiry-manager' ), array( 'status' => 400 ) );
		}
		if ( '' !== (string) $r['email'] && ! is_email( $email ) ) {
			return new WP_Error( 'wbwiq_email', __( 'Please check your email address.', 'wbw-inquiry-manager' ), array( 'status' => 400 ) );
		}
		if ( $o['consent'] && empty( $r['consent'] ) ) {
			return new WP_Error( 'wbwiq_consent', __( 'Please tick the consent box.', 'wbw-inquiry-manager' ), array( 'status' => 400 ) );
		}
		$type = (string) $r['type'];
		if ( ! isset( WBWIQ_Core::form_types()[ $type ] ) ) {
			$type = 'other';
		}
		$pid = absint( $r['property_id'] );
		if ( $pid && ( 'wbw_property' !== get_post_type( $pid ) || 'publish' !== get_post_status( $pid ) ) ) {
			$pid = 0;
		}
		// Flood protection: 5 inquiries per visitor per 10 minutes.
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'wbwiq_rl_' . md5( $ip );
		$cnt = (int) get_transient( $key );
		if ( $cnt >= 5 ) {
			return new WP_Error( 'wbwiq_rate', __( 'Too many messages. Please wait a few minutes or call us.', 'wbw-inquiry-manager' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $cnt + 1, 10 * MINUTE_IN_SECONDS );

		$id = WBWIQ_Core::create(
			array(
				'name'        => $name,
				'phone'       => $phone,
				'email'       => $email,
				'message'     => $message,
				'type'        => $type,
				'budget'      => sanitize_text_field( (string) $r['budget'] ),
				'location'    => sanitize_text_field( (string) $r['location'] ),
				'property_id' => $pid,
				'source'      => 'form',
			)
		);
		if ( ! $id ) {
			return new WP_Error( 'wbwiq_save', __( 'Sorry, your enquiry could not be saved. Please call us instead.', 'wbw-inquiry-manager' ), array( 'status' => 500 ) );
		}
		return rest_ensure_response( array( 'ok' => true, 'message' => $o['success'] ) );
	}
}
