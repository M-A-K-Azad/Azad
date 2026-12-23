<?php
/**
 * Front end: the booking widget ([wbw_booking] / block), the "Book a viewing"
 * button and pop-up on property pages, the manage page and the REST endpoints.
 *
 * @package WBWPropertyBooking
 */

defined( 'ABSPATH' ) || exit;

class WBWBK_Front {

	private static $n      = 0;
	private static $dialog = false;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_shortcode( 'wbw_booking', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'wbw_booking_manage', array( __CLASS__, 'manage' ) );
		add_filter( 'wbw_pd_agent_buttons', array( __CLASS__, 'details_button' ), 10, 2 );
		add_filter( 'the_content', array( __CLASS__, 'property_button' ), 45 );
		add_filter( 'wbw_pd_html', array( __CLASS__, 'details_fallback' ), 10, 2 );
		add_action( 'wp_footer', array( __CLASS__, 'dialog' ) );
	}

	public static function register() {
		$o = WBWBK_Core::options();
		wp_register_style( 'wbwbk', WBWBK_URL . 'assets/booking.css', array(), WBWBK_VERSION );
		wp_add_inline_style( 'wbwbk', '.wbwbk,.wbwbk-open{--wbwbk-accent:' . sanitize_hex_color( $o['accent'] ) . '}' );
		wp_register_script( 'wbwbk', WBWBK_URL . 'assets/booking.js', array(), WBWBK_VERSION, true );
		wp_localize_script(
			'wbwbk',
			'WBWBK',
			array(
				'rest'    => esc_url_raw( rest_url( 'wbw-bk/v1/' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'none'    => __( 'No free times left on this day. Please choose another day.', 'wbw-property-booking' ),
				'loading' => __( 'Loading free times…', 'wbw-property-booking' ),
				'err'     => __( 'Sorry, something went wrong. Please try again or call us.', 'wbw-property-booking' ),
				'wait'    => __( 'Booking…', 'wbw-property-booking' ),
				'sure'    => __( 'Cancel this viewing?', 'wbw-property-booking' ),
			)
		);
		if ( function_exists( 'register_block_type' ) ) {
			wp_register_script( 'wbwbk-block', WBWBK_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ), WBWBK_VERSION, true );
			register_block_type(
				'wbw/booking',
				array(
					'editor_script'   => 'wbwbk-block',
					'render_callback' => array( __CLASS__, 'shortcode' ),
					'attributes'      => array(
						'property' => array( 'type' => 'number', 'default' => 0 ),
						'title'    => array( 'type' => 'string', 'default' => '' ),
					),
				)
			);
		}
	}

	private static function enqueue() {
		wp_enqueue_style( 'wbwbk' );
		wp_enqueue_script( 'wbwbk' );
	}

	private static function icon() {
		return '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 2a1 1 0 0 1 1 1v1h8V3a1 1 0 1 1 2 0v1h1a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3V7a3 3 0 0 1 3-3h1V3a1 1 0 0 1 1-1zm13 8H4v9a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-9zM8 13h3v3H8v-3z"/></svg>';
	}

	/* ------------------------------------------------------------ property pages */

	/** Adds "Book a viewing" next to Call / WhatsApp on WBW Property Details Pro pages. */
	public static function details_button( $btns, $d ) {
		$o = WBWBK_Core::options();
		if ( empty( $o['on_property'] ) || empty( $d['id'] ) ) {
			return $btns;
		}
		self::$dialog = (int) $d['id'];
		self::enqueue();
		return '<button type="button" class="wbw-pd-btn is-book wbwbk-open" data-wbwbk-open>' . self::icon() . esc_html( $o['button'] ) . '</button>' . $btns;
	}

	/** Details Pro page without an agent box: put the button at the end of the page. */
	public static function details_fallback( $html, $id ) {
		$o = WBWBK_Core::options();
		if ( self::$dialog || empty( $o['on_property'] ) || ! $id ) {
			return $html;
		}
		self::$dialog = (int) $id;
		self::enqueue();
		return $html . '<p class="wbwbk-cta"><button type="button" class="wbwbk-open wbwbk-btn" data-wbwbk-open>' . self::icon() . esc_html( $o['button'] ) . '</button></p>';
	}

	/** Without Details Pro: a "Book a viewing" button under the property. */
	public static function property_button( $content ) {
		if ( defined( 'WBWPD_VERSION' ) || ! is_singular( 'wbw_property' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$o = WBWBK_Core::options();
		if ( empty( $o['on_property'] ) ) {
			return $content;
		}
		self::$dialog = get_the_ID();
		self::enqueue();
		return $content . '<p class="wbwbk-cta"><button type="button" class="wbwbk-open wbwbk-btn" data-wbwbk-open>' . self::icon() . esc_html( $o['button'] ) . '</button></p>';
	}

	/** The pop-up with the booking widget, printed once on property pages. */
	public static function dialog() {
		if ( ! self::$dialog ) {
			return;
		}
		echo '<dialog class="wbwbk-dialog" id="wbwbk-dialog" aria-label="' . esc_attr( WBWBK_Core::options()['title'] ) . '"><button type="button" class="wbwbk-x" data-wbwbk-close aria-label="' . esc_attr__( 'Close', 'wbw-property-booking' ) . '">&times;</button>';
		echo self::shortcode( array( 'property' => self::$dialog ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
		echo '</dialog>';
	}

	/* ------------------------------------------------------------ widget */

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'property' => 0, 'title' => '' ), (array) $atts, 'wbw_booking' );
		$pid  = absint( $atts['property'] );
		if ( ! $pid && is_singular( 'wbw_property' ) ) {
			$pid = get_the_ID();
		}
		if ( ! $pid || 'wbw_property' !== get_post_type( $pid ) || 'publish' !== get_post_status( $pid ) ) {
			return current_user_can( 'edit_posts' ) ? '<p class="wbwbk-note">' . esc_html__( 'WBW Booking: add property="ID" or put the block on a property page.', 'wbw-property-booking' ) . '</p>' : '';
		}
		$o     = WBWBK_Core::options();
		$title = '' !== $atts['title'] ? $atts['title'] : $o['title'];
		self::enqueue();
		return self::widget( $pid, $title, '' );
	}

	/**
	 * The day / time / details widget. $token is set when an existing booking is being moved.
	 */
	private static function widget( $pid, $title, $token ) {
		$o    = WBWBK_Core::options();
		$uid  = 'wbwbk-' . ( ++self::$n );
		$days = WBWBK_Core::days( $pid );
		$u    = wp_get_current_user();
		$agent = WBWBK_Core::property_agent( $pid );
		ob_start();
		?>
		<div class="wbwbk" id="<?php echo esc_attr( $uid ); ?>" data-property="<?php echo (int) $pid; ?>" data-token="<?php echo esc_attr( $token ); ?>">
			<?php if ( $title ) : ?>
				<h3 class="wbwbk-title"><?php echo esc_html( $title ); ?></h3>
			<?php endif; ?>
			<p class="wbwbk-prop"><?php echo esc_html( get_the_title( $pid ) ); ?><?php if ( $agent ) : ?> · <?php /* translators: %s: agent name */ echo esc_html( sprintf( __( 'with %s', 'wbw-property-booking' ), get_the_title( $agent ) ) ); ?><?php endif; ?></p>
			<div class="wbwbk-body">
				<p class="wbwbk-step"><span>1</span> <?php esc_html_e( 'Choose a day', 'wbw-property-booking' ); ?></p>
				<div class="wbwbk-days" role="group" aria-label="<?php esc_attr_e( 'Days', 'wbw-property-booking' ); ?>">
					<?php foreach ( $days as $d ) : ?>
						<button type="button" class="wbwbk-day" data-date="<?php echo esc_attr( $d['date'] ); ?>" aria-pressed="false" <?php disabled( ! $d['open'] ); ?>>
							<small><?php echo esc_html( $d['dow'] ); ?></small><b><?php echo esc_html( $d['day'] ); ?></b><small><?php echo esc_html( $d['month'] ); ?></small>
						</button>
					<?php endforeach; ?>
				</div>
				<div class="wbwbk-timewrap" hidden>
					<p class="wbwbk-step"><span>2</span> <?php esc_html_e( 'Choose a time', 'wbw-property-booking' ); ?></p>
					<div class="wbwbk-times" role="group" aria-label="<?php esc_attr_e( 'Times', 'wbw-property-booking' ); ?>" aria-live="polite"></div>
				</div>
				<form class="wbwbk-form" hidden novalidate>
					<p class="wbwbk-step"><span>3</span> <?php echo esc_html( $token ? __( 'Confirm the new time', 'wbw-property-booking' ) : __( 'Your details', 'wbw-property-booking' ) ); ?></p>
					<p class="wbwbk-sum" aria-live="polite"></p>
					<?php if ( ! $token ) : ?>
						<div class="wbwbk-grid">
							<p class="wbwbk-f"><label for="<?php echo esc_attr( $uid ); ?>-n"><?php esc_html_e( 'Your name', 'wbw-property-booking' ); ?> *</label><input id="<?php echo esc_attr( $uid ); ?>-n" name="name" required maxlength="100" autocomplete="name" value="<?php echo esc_attr( $u->exists() ? $u->display_name : '' ); ?>"></p>
							<p class="wbwbk-f"><label for="<?php echo esc_attr( $uid ); ?>-p"><?php esc_html_e( 'Phone / WhatsApp', 'wbw-property-booking' ); ?> *</label><input id="<?php echo esc_attr( $uid ); ?>-p" name="phone" type="tel" required maxlength="40" autocomplete="tel"></p>
							<?php if ( $o['ask_email'] ) : ?>
								<p class="wbwbk-f is-wide"><label for="<?php echo esc_attr( $uid ); ?>-e"><?php esc_html_e( 'Email (for your confirmation)', 'wbw-property-booking' ); ?> *</label><input id="<?php echo esc_attr( $uid ); ?>-e" name="email" type="email" required maxlength="120" autocomplete="email" value="<?php echo esc_attr( $u->exists() ? $u->user_email : '' ); ?>"></p>
							<?php endif; ?>
							<p class="wbwbk-f is-wide"><label for="<?php echo esc_attr( $uid ); ?>-m"><?php esc_html_e( 'Anything we should know? (optional)', 'wbw-property-booking' ); ?></label><textarea id="<?php echo esc_attr( $uid ); ?>-m" name="note" rows="2" maxlength="1000"></textarea></p>
						</div>
						<p class="wbwbk-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></p>
						<input type="hidden" name="t" value="<?php echo esc_attr( (string) time() ); ?>">
					<?php endif; ?>
					<input type="hidden" name="date"><input type="hidden" name="time">
					<button type="submit" class="wbwbk-btn"><?php echo esc_html( $token ? __( 'Move my viewing', 'wbw-property-booking' ) : $o['button'] ); ?></button>
				</form>
			</div>
			<div class="wbwbk-msg" role="status" aria-live="polite"></div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/* ------------------------------------------------------------ manage page */

	public static function manage() {
		self::enqueue();
		$token = isset( $_GET['booking'] ) ? sanitize_text_field( wp_unslash( $_GET['booking'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- the secret token is the check.
		$id    = WBWBK_Core::by_token( $token );
		if ( ! $id ) {
			return '<div class="wbwbk wbwbk-manage"><p>' . esc_html__( 'Open the link in your booking email to see, move or cancel your viewing.', 'wbw-property-booking' ) . '</p></div>';
		}
		$b      = WBWBK_Core::get( $id );
		$future = $b['start'] > time();
		$active = in_array( $b['status'], array( 'wbwbk_pending', 'wbwbk_confirmed' ), true );
		ob_start();
		?>
		<div class="wbwbk wbwbk-manage" data-token="<?php echo esc_attr( $b['token'] ); ?>">
			<span class="wbwbk-badge is-<?php echo esc_attr( substr( $b['status'], 6 ) ); ?>"><?php echo esc_html( WBWBK_Core::statuses()[ $b['status'] ] ); ?></span>
			<h3 class="wbwbk-title"><?php echo esc_html( $b['when'] ); ?></h3>
			<dl class="wbwbk-dl">
				<dt><?php esc_html_e( 'Property', 'wbw-property-booking' ); ?></dt><dd><a href="<?php echo esc_url( $b['property_url'] ); ?>"><?php echo esc_html( $b['property_title'] ); ?></a></dd>
				<?php if ( $b['address'] ) : ?>
					<dt><?php esc_html_e( 'Address', 'wbw-property-booking' ); ?></dt><dd><?php echo esc_html( $b['address'] ); ?></dd>
				<?php endif; ?>
				<?php if ( $b['agent_name'] ) : ?>
					<dt><?php esc_html_e( 'Agent', 'wbw-property-booking' ); ?></dt><dd><?php echo esc_html( $b['agent_name'] ); ?><?php if ( $b['agent_phone'] ) : ?> · <a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $b['agent_phone'] ) ); ?>"><?php echo esc_html( $b['agent_phone'] ); ?></a><?php endif; ?></dd>
				<?php endif; ?>
				<dt><?php esc_html_e( 'Name', 'wbw-property-booking' ); ?></dt><dd><?php echo esc_html( $b['name'] ); ?></dd>
			</dl>
			<?php if ( $active && $future ) : ?>
				<p class="wbwbk-actions">
					<button type="button" class="wbwbk-btn" data-wbwbk-move><?php esc_html_e( 'Change the time', 'wbw-property-booking' ); ?></button>
					<button type="button" class="wbwbk-btn is-ghost" data-wbwbk-cancel><?php esc_html_e( 'Cancel viewing', 'wbw-property-booking' ); ?></button>
				</p>
				<div class="wbwbk-move" hidden><?php echo self::widget( $b['property_id'], '', $b['token'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?></div>
			<?php endif; ?>
			<div class="wbwbk-msg" role="status" aria-live="polite"></div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/* ------------------------------------------------------------ REST */

	public static function rest() {
		register_rest_route(
			'wbw-bk/v1',
			'/slots',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_slots' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			'wbw-bk/v1',
			'/book',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_book' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			'wbw-bk/v1',
			'/manage',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_manage' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	public static function rest_slots( WP_REST_Request $r ) {
		$pid     = absint( $r['property'] );
		$exclude = $r['token'] ? WBWBK_Core::by_token( (string) $r['token'] ) : 0;
		if ( 'wbw_property' !== get_post_type( $pid ) || 'publish' !== get_post_status( $pid ) ) {
			return new WP_Error( 'wbwbk_property', __( 'Property not found.', 'wbw-property-booking' ), array( 'status' => 404 ) );
		}
		$date  = (string) $r['date'];
		$times = WBWBK_Core::slots( $pid, $date, $exclude );
		$out   = array();
		foreach ( $times as $t ) {
			$out[] = array(
				'time'  => $t,
				'label' => wp_date( get_option( 'time_format' ), WBWBK_Core::ts( $date, $t ) ),
			);
		}
		$ts = WBWBK_Core::ts( $date, '12:00' );
		return rest_ensure_response(
			array(
				'times' => $out,
				'day'   => $ts ? wp_date( 'l, ' . get_option( 'date_format' ), $ts ) : '',
			)
		);
	}

	private static function rate_limited() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'wbwbk_rl_' . md5( $ip );
		$cnt = (int) get_transient( $key );
		if ( $cnt >= 6 ) {
			return true;
		}
		set_transient( $key, $cnt + 1, 10 * MINUTE_IN_SECONDS );
		return false;
	}

	public static function rest_book( WP_REST_Request $r ) {
		$o = WBWBK_Core::options();
		if ( '' !== trim( (string) $r['website'] ) || ( absint( $r['t'] ) && time() - absint( $r['t'] ) < 3 ) ) {
			return rest_ensure_response( array( 'ok' => true, 'message' => $o['success'] ) ); // A bot: pretend it worked.
		}
		$name  = sanitize_text_field( (string) $r['name'] );
		$phone = sanitize_text_field( (string) $r['phone'] );
		$email = sanitize_email( (string) $r['email'] );
		if ( '' === $name || '' === $phone || mb_strlen( $name ) > 100 || mb_strlen( $phone ) > 40 ) {
			return new WP_Error( 'wbwbk_fields', __( 'Please enter your name and phone number.', 'wbw-property-booking' ), array( 'status' => 400 ) );
		}
		if ( ( $o['ask_email'] && ! is_email( $email ) ) || ( '' !== (string) $r['email'] && ! is_email( $email ) ) ) {
			return new WP_Error( 'wbwbk_email', __( 'Please enter a valid email address for your confirmation.', 'wbw-property-booking' ), array( 'status' => 400 ) );
		}
		if ( self::rate_limited() ) {
			return new WP_Error( 'wbwbk_rate', __( 'Too many bookings. Please wait a few minutes or call us.', 'wbw-property-booking' ), array( 'status' => 429 ) );
		}
		$id = WBWBK_Core::create(
			array(
				'property_id' => absint( $r['property'] ),
				'date'        => (string) $r['date'],
				'time'        => (string) $r['time'],
				'name'        => $name,
				'phone'       => $phone,
				'email'       => $email,
				'note'        => mb_substr( sanitize_textarea_field( (string) $r['note'] ), 0, 1000 ),
			)
		);
		if ( is_wp_error( $id ) ) {
			return new WP_Error( $id->get_error_code(), $id->get_error_message(), array( 'status' => 409 ) );
		}
		$b = WBWBK_Core::get( $id );
		return rest_ensure_response(
			array(
				'ok'      => true,
				'message' => $o['success'],
				'when'    => $b['when'],
				'status'  => WBWBK_Core::statuses()[ $b['status'] ],
			)
		);
	}

	public static function rest_manage( WP_REST_Request $r ) {
		$id = WBWBK_Core::by_token( (string) $r['token'] );
		if ( ! $id ) {
			return new WP_Error( 'wbwbk_missing', __( 'Booking not found.', 'wbw-property-booking' ), array( 'status' => 404 ) );
		}
		$b = WBWBK_Core::get( $id );
		if ( ! in_array( $b['status'], array( 'wbwbk_pending', 'wbwbk_confirmed' ), true ) || $b['start'] < time() ) {
			return new WP_Error( 'wbwbk_closed', __( 'This viewing can no longer be changed. Please call us.', 'wbw-property-booking' ), array( 'status' => 400 ) );
		}
		if ( self::rate_limited() ) {
			return new WP_Error( 'wbwbk_rate', __( 'Too many changes. Please wait a few minutes or call us.', 'wbw-property-booking' ), array( 'status' => 429 ) );
		}
		if ( 'cancel' === $r['do'] ) {
			WBWBK_Core::set_status( $id, 'wbwbk_cancelled', 'customer' );
			return rest_ensure_response( array( 'ok' => true, 'message' => __( 'Your viewing has been cancelled. We have emailed you a confirmation.', 'wbw-property-booking' ) ) );
		}
		$res = WBWBK_Core::reschedule( $id, (string) $r['date'], (string) $r['time'], 'customer' );
		if ( is_wp_error( $res ) ) {
			return new WP_Error( $res->get_error_code(), $res->get_error_message(), array( 'status' => 409 ) );
		}
		$b = WBWBK_Core::get( $id );
		/* translators: %s: date and time */
		return rest_ensure_response( array( 'ok' => true, 'message' => sprintf( __( 'Done! Your viewing is now on %s. We have emailed you the details.', 'wbw-property-booking' ), $b['when'] ) ) );
	}
}
