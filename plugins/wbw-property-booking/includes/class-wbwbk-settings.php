<?php
/**
 * Properties → Viewing Settings: opening hours, booking options, emails and How to Use.
 *
 * @package WBWPropertyBooking
 */

defined( 'ABSPATH' ) || exit;

class WBWBK_Settings {

	const PAGE = 'wbwbk-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 24 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWBK_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Property Appointment Booking', 'wbw-property-booking' ), __( 'Viewing Settings', 'wbw-property-booking' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( __( 'WBW Property Appointment Booking', 'wbw-property-booking' ), __( 'Viewings', 'wbw-property-booking' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-property-booking' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'wbwbk_group', WBWBK_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$d     = WBWBK_Core::defaults();
		$old   = WBWBK_Core::options();
		$c     = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$mails = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) ( $in['admin_emails'] ?? '' ) ) ) ), 'is_email' );
		$text  = static function ( $key ) use ( $in, $d ) {
			$v = sanitize_text_field( (string) ( $in[ $key ] ?? '' ) );
			return '' !== $v ? $v : $d[ $key ];
		};
		$start = WBWBK_Core::clean_time( substr( (string) ( $in['start'] ?? '' ), 0, 5 ), $d['start'] );
		$end   = WBWBK_Core::clean_time( substr( (string) ( $in['end'] ?? '' ), 0, 5 ), $d['end'] );
		if ( $end <= $start ) {
			$end = $d['end'] > $start ? $d['end'] : '23:59';
		}
		return array(
			'days'         => array_values( array_intersect( array_map( 'intval', (array) ( $in['days'] ?? array() ) ), range( 0, 6 ) ) ),
			'start'        => $start,
			'end'          => $end,
			'slot'         => max( 10, min( 240, (int) ( $in['slot'] ?? 30 ) ) ),
			'buffer'       => max( 0, min( 120, (int) ( $in['buffer'] ?? 0 ) ) ),
			'notice'       => max( 0, min( 168, (float) ( $in['notice'] ?? 3 ) ) ),
			'window'       => max( 1, min( 180, (int) ( $in['window'] ?? 30 ) ) ),
			'per_slot'     => max( 1, min( 20, (int) ( $in['per_slot'] ?? 1 ) ) ),
			'holidays'     => sanitize_textarea_field( (string) ( $in['holidays'] ?? '' ) ),
			'auto_confirm' => empty( $in['auto_confirm'] ) ? 0 : 1,
			'button'       => $text( 'button' ),
			'title'        => $text( 'title' ),
			'success'      => $text( 'success' ),
			'on_property'  => empty( $in['on_property'] ) ? 0 : 1,
			'ask_email'    => empty( $in['ask_email'] ) ? 0 : 1,
			'accent'       => $c ? $c : $d['accent'],
			'notify_admin' => empty( $in['notify_admin'] ) ? 0 : 1,
			'admin_emails' => implode( ', ', $mails ),
			'notify_agent' => empty( $in['notify_agent'] ) ? 0 : 1,
			'reminder'     => max( 0, min( 72, (int) ( $in['reminder'] ?? 24 ) ) ),
			'manage_page'  => (int) $old['manage_page'],
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWBK_URL . 'assets/wbwre-admin.css', array(), WBWBK_VERSION );
		wp_enqueue_style( 'wbwbk-admin', WBWBK_URL . 'assets/admin.css', array(), WBWBK_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWBK_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWBK_VERSION, true );
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o      = WBWBK_Core::options();
		$n      = WBWBK_Core::OPTION;
		$counts = WBWBK_Core::counts();
		$list   = admin_url( 'edit.php?post_type=' . WBWBK_Core::CPT );
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Property Appointment Booking', 'wbw-property-booking' ), __( 'Visitors book a viewing in a few taps. You confirm it in one click.', 'wbw-property-booking' ), WBWBK_VERSION, WBWBK_SLUG, wbwbk_licensed() );
		} else {
			echo '<h1>' . esc_html__( 'WBW Property Appointment Booking', 'wbw-property-booking' ) . '</h1><div class="notice notice-error inline"><p>' . esc_html__( 'Please install and activate the free WBW Property Manager plugin.', 'wbw-property-booking' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-property-booking' ) . '</a></p></div>';
		}
		?>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( add_query_arg( 'wbwbk_when', 'upcoming', $list ) ); ?>"><?php esc_html_e( 'Upcoming viewings', 'wbw-property-booking' ); ?></a>
			<a class="button" href="<?php echo esc_url( add_query_arg( 'post_status', 'wbwbk_pending', $list ) ); ?>"><?php /* translators: %s: number */ echo esc_html( sprintf( __( 'To confirm (%s)', 'wbw-property-booking' ), number_format_i18n( $counts['wbwbk_pending'] ) ) ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . WBWBK_Core::CPT ) ); ?>"><?php esc_html_e( '+ Add by hand', 'wbw-property-booking' ); ?></a>
		</p>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#hours" class="is-active"><?php esc_html_e( 'Opening hours', 'wbw-property-booking' ); ?></a>
			<a href="#booking"><?php esc_html_e( 'Booking', 'wbw-property-booking' ); ?></a>
			<a href="#emails"><?php esc_html_e( 'Emails', 'wbw-property-booking' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-booking' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwbk_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="hours">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Viewing days', 'wbw-property-booking' ); ?></th><td><div class="wbwbk-week">
						<?php foreach ( WBWBK_Core::day_names() as $i => $name ) : ?>
							<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[days][]" value="<?php echo (int) $i; ?>" <?php checked( in_array( $i, $o['days'], true ) ); ?>> <?php echo esc_html( $name ); ?></label>
						<?php endforeach; ?>
					</div></td></tr>
					<tr><th><?php esc_html_e( 'Hours', 'wbw-property-booking' ); ?></th><td>
						<label><?php esc_html_e( 'From', 'wbw-property-booking' ); ?> <input type="time" name="<?php echo esc_attr( $n ); ?>[start]" value="<?php echo esc_attr( $o['start'] ); ?>"></label>
						<label><?php esc_html_e( 'to', 'wbw-property-booking' ); ?> <input type="time" name="<?php echo esc_attr( $n ); ?>[end]" value="<?php echo esc_attr( $o['end'] ); ?>"></label>
						<p class="description"><?php esc_html_e( 'Agents can have their own days and hours: Properties → Agents → open an agent → Viewing hours.', 'wbw-property-booking' ); ?></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Each viewing', 'wbw-property-booking' ); ?></th><td>
						<label><?php esc_html_e( 'Length', 'wbw-property-booking' ); ?> <input type="number" min="10" max="240" step="5" class="small-text" name="<?php echo esc_attr( $n ); ?>[slot]" value="<?php echo esc_attr( $o['slot'] ); ?>"> <?php esc_html_e( 'minutes', 'wbw-property-booking' ); ?></label>
						&nbsp; <label><?php esc_html_e( 'Break after it', 'wbw-property-booking' ); ?> <input type="number" min="0" max="120" step="5" class="small-text" name="<?php echo esc_attr( $n ); ?>[buffer]" value="<?php echo esc_attr( $o['buffer'] ); ?>"> <?php esc_html_e( 'minutes', 'wbw-property-booking' ); ?></label>
						<p class="description"><?php esc_html_e( 'A break gives the agent time to travel to the next property.', 'wbw-property-booking' ); ?></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Booking window', 'wbw-property-booking' ); ?></th><td>
						<label><?php esc_html_e( 'At least', 'wbw-property-booking' ); ?> <input type="number" min="0" max="168" class="small-text" name="<?php echo esc_attr( $n ); ?>[notice]" value="<?php echo esc_attr( $o['notice'] ); ?>"> <?php esc_html_e( 'hours ahead', 'wbw-property-booking' ); ?></label>
						&nbsp; <label><?php esc_html_e( 'up to', 'wbw-property-booking' ); ?> <input type="number" min="1" max="180" class="small-text" name="<?php echo esc_attr( $n ); ?>[window]" value="<?php echo esc_attr( $o['window'] ); ?>"> <?php esc_html_e( 'days ahead', 'wbw-property-booking' ); ?></label>
					</td></tr>
					<tr><th><label for="wbwbk_ps"><?php esc_html_e( 'Visitors per time', 'wbw-property-booking' ); ?></label></th><td><input id="wbwbk_ps" type="number" min="1" max="20" class="small-text" name="<?php echo esc_attr( $n ); ?>[per_slot]" value="<?php echo esc_attr( $o['per_slot'] ); ?>"><p class="description"><?php esc_html_e( '1 = a time disappears once it is booked. More for open-house viewings. Counted per agent (or per property without an agent).', 'wbw-property-booking' ); ?></p></td></tr>
					<tr><th><label for="wbwbk_hol"><?php esc_html_e( 'Closed on', 'wbw-property-booking' ); ?></label></th><td><textarea id="wbwbk_hol" class="large-text" rows="3" name="<?php echo esc_attr( $n ); ?>[holidays]" placeholder="2026-12-25&#10;2027-01-01"><?php echo esc_textarea( $o['holidays'] ); ?></textarea><p class="description"><?php esc_html_e( 'Public holidays and office closures: one date per line, YYYY-MM-DD.', 'wbw-property-booking' ); ?></p></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="booking">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Confirmation', 'wbw-property-booking' ); ?></th><td>
						<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[auto_confirm]" value="0" <?php checked( $o['auto_confirm'], 0 ); ?>> <?php esc_html_e( 'I confirm each viewing (recommended)', 'wbw-property-booking' ); ?></label><br>
						<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[auto_confirm]" value="1" <?php checked( $o['auto_confirm'], 1 ); ?>> <?php esc_html_e( 'Confirm automatically', 'wbw-property-booking' ); ?></label>
					</td></tr>
					<tr><th><?php esc_html_e( 'Property pages', 'wbw-property-booking' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[on_property]" value="1" <?php checked( $o['on_property'], 1 ); ?>> <?php esc_html_e( 'Show a "Book a viewing" button on every property', 'wbw-property-booking' ); ?></label><p class="description"><?php esc_html_e( 'With WBW Property Details Pro it sits next to Call and WhatsApp. The button opens the booking pop-up.', 'wbw-property-booking' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Email address', 'wbw-property-booking' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[ask_email]" value="1" <?php checked( $o['ask_email'], 1 ); ?>> <?php esc_html_e( 'Ask for it (needed for confirmations, reminders and the change / cancel link)', 'wbw-property-booking' ); ?></label></td></tr>
					<tr><th><label for="wbwbk_bt"><?php esc_html_e( 'Button text', 'wbw-property-booking' ); ?></label></th><td><input id="wbwbk_bt" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[button]" value="<?php echo esc_attr( $o['button'] ); ?>"></td></tr>
					<tr><th><label for="wbwbk_ti"><?php esc_html_e( 'Heading', 'wbw-property-booking' ); ?></label></th><td><input id="wbwbk_ti" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[title]" value="<?php echo esc_attr( $o['title'] ); ?>"></td></tr>
					<tr><th><label for="wbwbk_su"><?php esc_html_e( 'Thank-you message', 'wbw-property-booking' ); ?></label></th><td><input id="wbwbk_su" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[success]" value="<?php echo esc_attr( $o['success'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Accent colour', 'wbw-property-booking' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Visitor\'s booking page', 'wbw-property-booking' ); ?></th><td>
						<?php if ( $o['manage_page'] && 'publish' === get_post_status( $o['manage_page'] ) ) : ?>
							<a href="<?php echo esc_url( get_edit_post_link( $o['manage_page'] ) ); ?>"><?php echo esc_html( get_the_title( $o['manage_page'] ) ); ?></a>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'Made for you with the first booking. Visitors open it from their email to move or cancel the viewing.', 'wbw-property-booking' ); ?></p>
					</td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="emails">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Email me', 'wbw-property-booking' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[notify_admin]" value="1" <?php checked( $o['notify_admin'], 1 ); ?>> <?php esc_html_e( 'New, moved and cancelled viewings', 'wbw-property-booking' ); ?></label>
						<p><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[admin_emails]" value="<?php echo esc_attr( $o['admin_emails'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" aria-label="<?php esc_attr_e( 'Send to', 'wbw-property-booking' ); ?>"></p>
						<p class="description"><?php esc_html_e( 'Empty = the site admin email. Separate several addresses with commas.', 'wbw-property-booking' ); ?></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Email the agent', 'wbw-property-booking' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[notify_agent]" value="1" <?php checked( $o['notify_agent'], 1 ); ?>> <?php esc_html_e( 'Also email the property\'s agent', 'wbw-property-booking' ); ?></label></td></tr>
					<tr><th><label for="wbwbk_rem"><?php esc_html_e( 'Reminder', 'wbw-property-booking' ); ?></label></th><td><input id="wbwbk_rem" type="number" min="0" max="72" class="small-text" name="<?php echo esc_attr( $n ); ?>[reminder]" value="<?php echo esc_attr( $o['reminder'] ); ?>"> <?php esc_html_e( 'hours before a confirmed viewing (0 = no reminders)', 'wbw-property-booking' ); ?><p class="description"><?php esc_html_e( 'Sent to the visitor and the agent.', 'wbw-property-booking' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Visitors always get', 'wbw-property-booking' ); ?></th><td><p class="description" style="margin-top:0"><?php esc_html_e( 'An email when they book, when you confirm, move or cancel, and the reminder – each with a link to change or cancel.', 'wbw-property-booking' ); ?></p></td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-property-booking' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Set your hours', 'wbw-property-booking' ); ?></h4><p><?php esc_html_e( 'Opening hours tab: viewing days, hours, length of a viewing and the days you are closed.', 'wbw-property-booking' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Visitors book', 'wbw-property-booking' ); ?></h4><p><?php esc_html_e( 'Every property gets a "Book a viewing" button: pick a day, a time, enter name and phone – done.', 'wbw-property-booking' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'You confirm', 'wbw-property-booking' ); ?></h4><p><?php esc_html_e( 'Properties → Viewings → Confirm. The visitor gets an email, and a reminder before the viewing.', 'wbw-property-booking' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'They can change it', 'wbw-property-booking' ); ?></h4><p><?php esc_html_e( 'Every email has a link where the visitor can move or cancel the viewing. You are told straight away.', 'wbw-property-booking' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcodes', 'wbw-property-booking' ); ?></h3>
			<div class="wbwre-sc">[wbw_booking]
[wbw_booking property="123" title="Book a free viewing"]
[wbw_booking_manage]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-property-booking' ); ?></th><th><?php esc_html_e( 'What it does', 'wbw-property-booking' ); ?></th></tr>
				<tr><td><code>[wbw_booking]</code></td><td><?php esc_html_e( 'The day and time picker, shown on the page itself. On a property page it books that property; elsewhere add property="ID". Also the "WBW Book a Viewing" block.', 'wbw-property-booking' ); ?></td></tr>
				<tr><td><code>[wbw_booking_manage]</code></td><td><?php esc_html_e( 'The visitor\'s booking page (made for you automatically).', 'wbw-property-booking' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Works with', 'wbw-property-booking' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'WBW Agent and Agency Manager: each agent\'s own hours and days off; bookings go to the property\'s agent; agents with an Author login see only their own viewings', 'wbw-property-booking' ); ?></li>
				<li><?php esc_html_e( 'WBW Property Inquiry Manager: every booking is also saved as a "Viewing request" lead', 'wbw-property-booking' ); ?></li>
				<li><?php esc_html_e( 'WBW Property Details Pro: the button sits next to Call and WhatsApp', 'wbw-property-booking' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Good to know', 'wbw-property-booking' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Times use your site\'s time zone (Settings → General).', 'wbw-property-booking' ); ?></li>
				<li><?php esc_html_e( 'Reminders use WordPress\'s scheduler, which runs when your site has visitors. On very quiet sites ask your host for a "real cron job".', 'wbw-property-booking' ); ?></li>
				<li><?php esc_html_e( 'If emails do not arrive, install an SMTP plugin so WordPress can send email reliably.', 'wbw-property-booking' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-property-booking-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-property-booking' ); ?></a></p>
		</div>
		<?php
	}
}
