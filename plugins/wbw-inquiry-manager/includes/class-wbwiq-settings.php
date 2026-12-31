<?php
/**
 * Properties → Inquiry Settings: notifications, form, auto-reply and How to Use.
 *
 * @package WBWInquiryManager
 */

defined( 'ABSPATH' ) || exit;

class WBWIQ_Settings {

	const PAGE = 'wbwiq-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 23 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwiq_make_page', array( __CLASS__, 'make_page' ) );
		add_action( 'admin_post_wbwiq_test', array( __CLASS__, 'test' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWIQ_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Property Inquiry Manager', 'wbw-inquiry-manager' ), __( 'Inquiry Settings', 'wbw-inquiry-manager' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( __( 'WBW Property Inquiry Manager', 'wbw-inquiry-manager' ), __( 'Inquiries', 'wbw-inquiry-manager' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-inquiry-manager' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'wbwiq_group', WBWIQ_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$d     = WBWIQ_Core::defaults();
		$c     = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$mails = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) ( $in['admin_emails'] ?? '' ) ) ) ), 'is_email' );
		$types = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['form_types'] ?? array() ) ), array_keys( WBWIQ_Core::form_types() ) ) );
		$text  = static function ( $key ) use ( $in, $d ) {
			$v = sanitize_text_field( (string) ( $in[ $key ] ?? '' ) );
			return '' !== $v ? $v : $d[ $key ];
		};
		$old = WBWIQ_Core::options();
		return array(
			'notify_admin'   => empty( $in['notify_admin'] ) ? 0 : 1,
			'admin_emails'   => implode( ', ', $mails ),
			'notify_agent'   => empty( $in['notify_agent'] ) ? 0 : 1,
			'notify_details' => empty( $in['notify_details'] ) ? 0 : 1,
			'autoreply'      => empty( $in['autoreply'] ) ? 0 : 1,
			'ar_subject'     => $text( 'ar_subject' ),
			'ar_body'        => '' !== trim( (string) ( $in['ar_body'] ?? '' ) ) ? sanitize_textarea_field( $in['ar_body'] ) : $d['ar_body'],
			'form_title'     => sanitize_text_field( (string) ( $in['form_title'] ?? '' ) ),
			'form_types'     => $types ? $types : $d['form_types'],
			'show_budget'    => empty( $in['show_budget'] ) ? 0 : 1,
			'show_location'  => empty( $in['show_location'] ) ? 0 : 1,
			'consent'        => wp_kses( (string) ( $in['consent'] ?? '' ), array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) ) ),
			'button'         => $text( 'button' ),
			'success'        => $text( 'success' ),
			'accent'         => $c ? $c : $d['accent'],
			'property_form'  => empty( $in['property_form'] ) ? 0 : 1,
			'contact_page'   => absint( $in['contact_page'] ?? $old['contact_page'] ),
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWIQ_URL . 'assets/wbwre-admin.css', array(), WBWIQ_VERSION );
		wp_enqueue_style( 'wbwiq-admin', WBWIQ_URL . 'assets/admin.css', array(), WBWIQ_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWIQ_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWIQ_VERSION, true );
	}

	/** One click: a "Contact an Agent" page with the inquiry form. */
	public static function make_page() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwiq_make_page' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-inquiry-manager' ) );
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Contact an Agent', 'wbw-inquiry-manager' ),
				'post_content' => "<!-- wp:paragraph -->\n<p>" . esc_html__( 'Looking to buy, rent or sell? Tell us what you need and one of our agents will get back to you.', 'wbw-inquiry-manager' ) . "</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:wbw/inquiry-form /-->",
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$o                 = WBWIQ_Core::options();
			$o['contact_page'] = (int) $id;
			update_option( WBWIQ_Core::OPTION, $o );
		}
		wp_safe_redirect( self::url( 'form' ) );
		exit;
	}

	/** Sends a test notification to the admin address(es). */
	public static function test() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwiq_test' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-inquiry-manager' ) );
		}
		$o  = WBWIQ_Core::options();
		$to = array_filter( array_map( 'trim', explode( ',', (string) $o['admin_emails'] ) ), 'is_email' );
		$to = $to ? $to : array( get_option( 'admin_email' ) );
		$ok = wp_mail( $to, __( 'Test: WBW Property Inquiry Manager', 'wbw-inquiry-manager' ), __( 'This is a test. New inquiry alerts will arrive at this address.', 'wbw-inquiry-manager' ) );
		wp_safe_redirect( add_query_arg( 'wbwiq_test', $ok ? 'ok' : 'fail', self::url( 'general' ) ) );
		exit;
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o      = WBWIQ_Core::options();
		$n      = WBWIQ_Core::OPTION;
		$lic    = wbwiq_licensed();
		$counts = WBWIQ_Core::counts();
		$list   = admin_url( 'edit.php?post_type=' . WBWIQ_Core::CPT );
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Property Inquiry Manager', 'wbw-inquiry-manager' ), __( 'Every enquiry in one list: statuses, agents, notes, email alerts and auto-reply.', 'wbw-inquiry-manager' ), WBWIQ_VERSION, WBWIQ_SLUG, $lic );
		} else {
			echo '<h1>' . esc_html__( 'WBW Property Inquiry Manager', 'wbw-inquiry-manager' ) . '</h1><div class="notice notice-error inline"><p>' . esc_html__( 'Please install and activate the free WBW Property Manager plugin.', 'wbw-inquiry-manager' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-inquiry-manager' ) . '</a></p></div>';
		}
		if ( isset( $_GET['wbwiq_test'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$ok = 'ok' === $_GET['wbwiq_test']; // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice ' . ( $ok ? 'notice-success' : 'notice-error' ) . ' is-dismissible"><p>' . esc_html( $ok ? __( 'Test email sent. Check your inbox (and spam folder).', 'wbw-inquiry-manager' ) : __( 'WordPress could not send the email. Ask your host to set up email, or install an SMTP plugin.', 'wbw-inquiry-manager' ) ) . '</p></div>';
		}
		?>
		<p class="wbwiq-quick">
			<a class="button button-primary" href="<?php echo esc_url( $list ); ?>"><?php /* translators: %s: number */ echo esc_html( sprintf( __( 'Inquiries (%s)', 'wbw-inquiry-manager' ), number_format_i18n( array_sum( $counts ) ) ) ); ?></a>
			<a class="button" href="<?php echo esc_url( add_query_arg( 'post_status', 'wbwiq_new', $list ) ); ?>"><?php /* translators: %s: number */ echo esc_html( sprintf( __( 'New (%s)', 'wbw-inquiry-manager' ), number_format_i18n( $counts['wbwiq_new'] ) ) ); ?></a>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwiq_export' ), 'wbwiq_export' ) ); ?>"><?php esc_html_e( 'Export CSV', 'wbw-inquiry-manager' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . WBWIQ_Core::CPT ) ); ?>"><?php esc_html_e( '+ Add by hand', 'wbw-inquiry-manager' ); ?></a>
		</p>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#general" class="is-active"><?php esc_html_e( 'Notifications', 'wbw-inquiry-manager' ); ?></a>
			<a href="#form"><?php esc_html_e( 'Inquiry form', 'wbw-inquiry-manager' ); ?></a>
			<a href="#reply"><?php esc_html_e( 'Auto-reply', 'wbw-inquiry-manager' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-inquiry-manager' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwiq_group' ); ?>
			<input type="hidden" name="<?php echo esc_attr( $n ); ?>[contact_page]" value="<?php echo (int) $o['contact_page']; ?>">
			<section class="wbwre-panel is-active" data-panel="general">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Email me', 'wbw-inquiry-manager' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[notify_admin]" value="1" <?php checked( $o['notify_admin'], 1 ); ?>> <?php esc_html_e( 'Send me an email for every new inquiry', 'wbw-inquiry-manager' ); ?></label>
						<p><label for="wbwiq_ae"><?php esc_html_e( 'Send to', 'wbw-inquiry-manager' ); ?></label><br><input id="wbwiq_ae" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[admin_emails]" value="<?php echo esc_attr( $o['admin_emails'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"></p>
						<p class="description"><?php esc_html_e( 'Empty = the site admin email. Separate several addresses with commas.', 'wbw-inquiry-manager' ); ?> <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwiq_test' ), 'wbwiq_test' ) ); ?>"><?php esc_html_e( 'Send a test email', 'wbw-inquiry-manager' ); ?></a></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Email the agent', 'wbw-inquiry-manager' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[notify_agent]" value="1" <?php checked( $o['notify_agent'], 1 ); ?>> <?php esc_html_e( 'Also email the property\'s agent', 'wbw-inquiry-manager' ); ?></label>
						<p class="description"><?php esc_html_e( 'The agent from WBW Agent and Agency Manager, or the agent email saved on the property.', 'wbw-inquiry-manager' ); ?></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Property page forms', 'wbw-inquiry-manager' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[notify_details]" value="1" <?php checked( $o['notify_details'], 1 ); ?>> <?php esc_html_e( 'Send alerts for WBW Property Details Pro enquiries too', 'wbw-inquiry-manager' ); ?></label>
						<p class="description"><?php esc_html_e( 'Details Pro already emails these, so this is off to avoid double emails. They are always saved in the list.', 'wbw-inquiry-manager' ); ?></p>
					</td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="form">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Contact page', 'wbw-inquiry-manager' ); ?></th><td>
						<?php if ( $o['contact_page'] && get_post( $o['contact_page'] ) ) : ?>
							<a class="button" href="<?php echo esc_url( get_permalink( $o['contact_page'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View page', 'wbw-inquiry-manager' ); ?></a>
						<?php else : ?>
							<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwiq_make_page' ), 'wbwiq_make_page' ) ); ?>"><?php esc_html_e( 'Create it for me', 'wbw-inquiry-manager' ); ?></a>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'A "Contact an Agent" page with the inquiry form. Or add the "WBW Inquiry Form" block or [wbw_inquiry_form] to any page.', 'wbw-inquiry-manager' ); ?></p>
					</td></tr>
					<tr><th><label for="wbwiq_ft"><?php esc_html_e( 'Heading', 'wbw-inquiry-manager' ); ?></label></th><td><input id="wbwiq_ft" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[form_title]" value="<?php echo esc_attr( $o['form_title'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Choices', 'wbw-inquiry-manager' ); ?></th><td>
						<?php foreach ( WBWIQ_Core::form_types() as $k => $label ) : ?>
							<label style="margin-right:14px"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[form_types][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $o['form_types'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'The "I want to" buttons at the top of the form. On a property page the right one is picked for you.', 'wbw-inquiry-manager' ); ?></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Fields', 'wbw-inquiry-manager' ); ?></th><td>
						<p class="description" style="margin-top:0"><?php esc_html_e( 'Name and phone are always asked; email and message are optional for the visitor.', 'wbw-inquiry-manager' ); ?></p>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[show_location]" value="1" <?php checked( $o['show_location'], 1 ); ?>> <?php esc_html_e( 'Preferred area', 'wbw-inquiry-manager' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[show_budget]" value="1" <?php checked( $o['show_budget'], 1 ); ?>> <?php esc_html_e( 'Budget / asking price', 'wbw-inquiry-manager' ); ?></label>
					</td></tr>
					<tr><th><label for="wbwiq_cs"><?php esc_html_e( 'Consent checkbox', 'wbw-inquiry-manager' ); ?></label></th><td><input id="wbwiq_cs" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[consent]" value="<?php echo esc_attr( $o['consent'] ); ?>" placeholder="<?php esc_attr_e( 'I agree to the privacy policy.', 'wbw-inquiry-manager' ); ?>"><p class="description"><?php esc_html_e( 'Empty = no checkbox. A link is allowed: <a href="/privacy-policy/">privacy policy</a>', 'wbw-inquiry-manager' ); ?></p></td></tr>
					<tr><th><label for="wbwiq_bt"><?php esc_html_e( 'Button text', 'wbw-inquiry-manager' ); ?></label></th><td><input id="wbwiq_bt" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[button]" value="<?php echo esc_attr( $o['button'] ); ?>"></td></tr>
					<tr><th><label for="wbwiq_sc"><?php esc_html_e( 'Thank-you message', 'wbw-inquiry-manager' ); ?></label></th><td><input id="wbwiq_sc" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[success]" value="<?php echo esc_attr( $o['success'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Accent colour', 'wbw-inquiry-manager' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Under property pages', 'wbw-inquiry-manager' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[property_form]" value="1" <?php checked( $o['property_form'], 1 ); ?>> <?php esc_html_e( 'Show the form under every property', 'wbw-inquiry-manager' ); ?></label>
						<p class="description"><?php esc_html_e( 'Only when WBW Property Details Pro is not active – Details Pro has its own enquiry form, and its enquiries are saved here too.', 'wbw-inquiry-manager' ); ?></p>
					</td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="reply">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Auto-reply', 'wbw-inquiry-manager' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[autoreply]" value="1" <?php checked( $o['autoreply'], 1 ); ?>> <?php esc_html_e( 'Email visitors a thank-you when they leave an email address', 'wbw-inquiry-manager' ); ?></label></td></tr>
					<tr><th><label for="wbwiq_as"><?php esc_html_e( 'Subject', 'wbw-inquiry-manager' ); ?></label></th><td><input id="wbwiq_as" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[ar_subject]" value="<?php echo esc_attr( $o['ar_subject'] ); ?>"></td></tr>
					<tr><th><label for="wbwiq_ab"><?php esc_html_e( 'Message', 'wbw-inquiry-manager' ); ?></label></th><td><textarea id="wbwiq_ab" class="large-text" rows="9" name="<?php echo esc_attr( $n ); ?>[ar_body]"><?php echo esc_textarea( $o['ar_body'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'You can use: {name} {site} {property} {property_url} {property_line} {phone}. Replies go to the agent when there is one.', 'wbw-inquiry-manager' ); ?></p></td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-inquiry-manager' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Check your alerts', 'wbw-inquiry-manager' ); ?></h4><p><?php esc_html_e( 'Notifications tab: enter where new-inquiry emails go and click "Send a test email".', 'wbw-inquiry-manager' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Add the form', 'wbw-inquiry-manager' ); ?></h4><p><?php esc_html_e( 'Inquiry form tab: "Create it for me" makes a Contact an Agent page. Property pages already have a form.', 'wbw-inquiry-manager' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Work through your leads', 'wbw-inquiry-manager' ); ?></h4><p><?php esc_html_e( 'Properties → Inquiries: open one, Call or WhatsApp from the Reply box, add a note and set the status.', 'wbw-inquiry-manager' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Hand leads to agents', 'wbw-inquiry-manager' ); ?></h4><p><?php esc_html_e( 'Choose an agent in "Status and agent". They get an email, and agents with an Author login see only their own leads.', 'wbw-inquiry-manager' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'The statuses', 'wbw-inquiry-manager' ); ?></h3>
			<p><?php echo self::badges(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in badge(). ?></p>
			<p><?php esc_html_e( 'New → Contacted → Viewing → Negotiating → Won or Lost. Each status has its own tab in the list, and you can change many at once with Bulk actions.', 'wbw-inquiry-manager' ); ?></p>
			<h3><?php esc_html_e( 'Shortcode', 'wbw-inquiry-manager' ); ?></h3>
			<div class="wbwre-sc">[wbw_inquiry_form]
[wbw_inquiry_form type="sell" title="Sell your property with us"]
[wbw_inquiry_form types="buy,rent"]
[wbw_inquiry_form property="123"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Option', 'wbw-inquiry-manager' ); ?></th><th><?php esc_html_e( 'What it does', 'wbw-inquiry-manager' ); ?></th></tr>
				<tr><td><code>type</code></td><td><?php esc_html_e( 'The choice selected at the start: buy, rent, sell or other.', 'wbw-inquiry-manager' ); ?></td></tr>
				<tr><td><code>types</code></td><td><?php esc_html_e( 'Only show these choices, e.g. "sell" for a "List your property" page.', 'wbw-inquiry-manager' ); ?></td></tr>
				<tr><td><code>title</code></td><td><?php esc_html_e( 'The heading above the form.', 'wbw-inquiry-manager' ); ?></td></tr>
				<tr><td><code>property</code></td><td><?php esc_html_e( 'A property ID, so the inquiry is linked to it and its agent.', 'wbw-inquiry-manager' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Where inquiries come from', 'wbw-inquiry-manager' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'The inquiry form (block or shortcode)', 'wbw-inquiry-manager' ); ?></li>
				<li><?php esc_html_e( 'The enquiry form on WBW Property Details Pro pages', 'wbw-inquiry-manager' ); ?></li>
				<li><?php esc_html_e( 'Viewings booked with WBW Property Appointment Booking', 'wbw-inquiry-manager' ); ?></li>
				<li><?php esc_html_e( 'Phone calls and walk-ins you add by hand', 'wbw-inquiry-manager' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'What you get', 'wbw-inquiry-manager' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Buy, rent, sell and general inquiry forms with spam protection', 'wbw-inquiry-manager' ); ?></li>
				<li><?php esc_html_e( 'One list of all leads with status tabs, search and filters', 'wbw-inquiry-manager' ); ?></li>
				<li><?php esc_html_e( 'Automatic agent assignment from the property', 'wbw-inquiry-manager' ); ?></li>
				<li><?php esc_html_e( 'Notes and a dated history on every lead', 'wbw-inquiry-manager' ); ?></li>
				<li><?php esc_html_e( 'Email alerts for you and the agent, and an auto-reply for the visitor', 'wbw-inquiry-manager' ); ?></li>
				<li><?php esc_html_e( 'Call, WhatsApp and email buttons to reply in one click', 'wbw-inquiry-manager' ); ?></li>
				<li><?php esc_html_e( 'CSV export for Excel or Google Sheets, and a dashboard widget', 'wbw-inquiry-manager' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-inquiry-manager-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-inquiry-manager' ); ?></a></p>
		</div>
		<?php
	}

	private static function badges() {
		$out = '';
		foreach ( array_keys( WBWIQ_Core::statuses() ) as $s ) {
			$out .= WBWIQ_Admin::badge( $s ) . ' ';
		}
		return $out;
	}
}
