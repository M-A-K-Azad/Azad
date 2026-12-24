<?php
/**
 * Properties → Account Settings: the My Account page, sign-up, security, emails, look and How to Use.
 *
 * @package WBWUserAccounts
 */

defined( 'ABSPATH' ) || exit;

class WBWUA_Settings {

	const PAGE = 'wbwua-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 26 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwua_make_page', array( __CLASS__, 'make_page' ) );
		add_action( 'admin_post_wbwua_open_registration', array( __CLASS__, 'open_registration' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWUA_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'post_state' ), 10, 2 );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'users.php?page=';
		return admin_url( $base . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Real Estate User Accounts', 'wbw-user-accounts' ), __( 'Account Settings', 'wbw-user-accounts' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_users_page( __( 'WBW Real Estate User Accounts', 'wbw-user-accounts' ), __( 'Account Settings', 'wbw-user-accounts' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-user-accounts' ) . '</a>' );
		return $links;
	}

	public static function post_state( $states, $post ) {
		if ( (int) WBWUA_Core::options()['account_page'] === (int) $post->ID ) {
			$states['wbwua'] = __( 'My Account page', 'wbw-user-accounts' );
		}
		return $states;
	}

	public static function register() {
		register_setting( 'wbwua_group', WBWUA_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$d     = WBWUA_Core::defaults();
		$old   = WBWUA_Core::options();
		$types = array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['types'] ?? array() ) ), array_keys( WBWUA_Core::types() ) ) );
		$c     = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$text  = static function ( $key ) use ( $in, $d ) {
			$v = sanitize_text_field( (string) ( $in[ $key ] ?? '' ) );
			return '' !== $v ? $v : $d[ $key ];
		};
		$bool = static function ( $key ) use ( $in ) {
			return empty( $in[ $key ] ) ? 0 : 1;
		};
		$locs = get_registered_nav_menus();
		return array(
			'account_page'   => absint( $in['account_page'] ?? $old['account_page'] ),
			'types'          => $types ? $types : array( 'buyer' ),
			'default_type'   => in_array( sanitize_key( $in['default_type'] ?? '' ), $types, true ) ? sanitize_key( $in['default_type'] ) : ( $types ? $types[0] : 'buyer' ),
			'verify'         => $bool( 'verify' ),
			'phone'          => in_array( $in['phone'] ?? '', array( 'optional', 'required', 'hidden' ), true ) ? $in['phone'] : 'optional',
			'consent'        => wp_kses( (string) ( $in['consent'] ?? '' ), array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) ) ),
			'agent_review'   => $bool( 'agent_review' ),
			'agent_profile'  => $bool( 'agent_profile' ),
			'take_over'      => $bool( 'take_over' ),
			'wp_login'       => $bool( 'wp_login' ),
			'hide_bar'       => $bool( 'hide_bar' ),
			'block_admin'    => $bool( 'block_admin' ),
			'allow_delete'   => $bool( 'allow_delete' ),
			'menu_location'  => isset( $locs[ $in['menu_location'] ?? '' ] ) ? sanitize_key( $in['menu_location'] ) : '',
			'notify_admin'   => $bool( 'notify_admin' ),
			'welcome'        => $bool( 'welcome' ),
			'accent'         => $c ? $c : $d['accent'],
			'title_login'    => $text( 'title_login' ),
			'title_register' => $text( 'title_register' ),
			'intro'          => $text( 'intro' ),
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWUA_URL . 'assets/wbwre-admin.css', array(), WBWUA_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWUA_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWUA_VERSION, true );
	}

	/** One click: a "My Account" page with [wbw_account]. */
	public static function make_page() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwua_make_page' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-user-accounts' ) );
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'My Account', 'wbw-user-accounts' ),
				'post_name'    => 'my-account',
				'post_content' => '<!-- wp:wbw/account /-->',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$o                 = WBWUA_Core::options();
			$o['account_page'] = (int) $id;
			update_option( WBWUA_Core::OPTION, $o );
		}
		wp_safe_redirect( self::url( 'pages' ) );
		exit;
	}

	public static function open_registration() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwua_open_registration' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-user-accounts' ) );
		}
		update_option( 'users_can_register', 1 );
		wp_safe_redirect( self::url( 'signup' ) );
		exit;
	}

	private static function counts() {
		$out = array();
		$all = count_users();
		foreach ( WBWUA_Core::types() as $k => $t ) {
			$out[ $k ] = (int) ( $all['avail_roles'][ $t[0] ] ?? 0 );
		}
		return $out;
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o   = WBWUA_Core::options();
		$n   = WBWUA_Core::OPTION;
		$lic = wbwua_licensed();
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Real Estate User Accounts', 'wbw-user-accounts' ), __( 'Front-end login and sign-up, buyer, tenant, owner and agent accounts, and one My Account dashboard.', 'wbw-user-accounts' ), WBWUA_VERSION, WBWUA_SLUG, $lic );
		} else {
			echo '<h1>' . esc_html__( 'WBW Real Estate User Accounts', 'wbw-user-accounts' ) . '</h1><div class="notice notice-error inline"><p>' . esc_html__( 'Please install and activate the free WBW Property Manager plugin.', 'wbw-user-accounts' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-user-accounts' ) . '</a></p></div>';
		}
		if ( ! get_option( 'users_can_register' ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Visitors cannot create accounts yet, because "Anyone can register" is off in Settings → General.', 'wbw-user-accounts' ) . ' <a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwua_open_registration' ), 'wbwua_open_registration' ) ) . '">' . esc_html__( 'Allow sign-ups', 'wbw-user-accounts' ) . '</a></p></div>';
		}
		$counts = self::counts();
		echo '<p class="wbwua-quick">';
		foreach ( WBWUA_Core::types() as $k => $t ) {
			echo '<a class="button" href="' . esc_url( admin_url( 'users.php?role=' . $t[0] ) ) . '">' . esc_html( $t[1] ) . ' (' . esc_html( number_format_i18n( $counts[ $k ] ) ) . ')</a> ';
		}
		echo '</p>';
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#pages" class="is-active"><?php esc_html_e( 'Account page', 'wbw-user-accounts' ); ?></a>
			<a href="#signup"><?php esc_html_e( 'Sign-up', 'wbw-user-accounts' ); ?></a>
			<a href="#security"><?php esc_html_e( 'Login and security', 'wbw-user-accounts' ); ?></a>
			<a href="#look"><?php esc_html_e( 'Look and emails', 'wbw-user-accounts' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-user-accounts' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwua_group' ); ?>
			<input type="hidden" name="<?php echo esc_attr( $n ); ?>[account_page]" value="<?php echo (int) $o['account_page']; ?>">
			<section class="wbwre-panel is-active" data-panel="pages">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'My Account page', 'wbw-user-accounts' ); ?></th><td>
						<?php if ( WBWUA_Core::page_url() ) : ?>
							<a class="button" href="<?php echo esc_url( WBWUA_Core::page_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View page', 'wbw-user-accounts' ); ?></a>
							<a class="button" href="<?php echo esc_url( get_edit_post_link( (int) $o['account_page'] ) ); ?>"><?php esc_html_e( 'Edit page', 'wbw-user-accounts' ); ?></a>
						<?php else : ?>
							<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwua_make_page' ), 'wbwua_make_page' ) ); ?>"><?php esc_html_e( 'Create it for me', 'wbw-user-accounts' ); ?></a>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'One page does everything: log in, sign up, forgot password and, once logged in, the dashboard. It holds the "WBW My Account" block or [wbw_account].', 'wbw-user-accounts' ); ?></p>
					</td></tr>
					<tr><th><label for="wbwua_menu"><?php esc_html_e( 'Menu link', 'wbw-user-accounts' ); ?></label></th><td>
						<select id="wbwua_menu" name="<?php echo esc_attr( $n ); ?>[menu_location]">
							<option value=""><?php esc_html_e( 'Do not add', 'wbw-user-accounts' ); ?></option>
							<?php foreach ( get_registered_nav_menus() as $loc => $label ) : ?>
								<option value="<?php echo esc_attr( $loc ); ?>" <?php selected( $o['menu_location'], $loc ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Adds "Log in" (or "My account") at the end of this menu. In block themes, add the "WBW Account Link" block to your header instead, or [wbw_account_link].', 'wbw-user-accounts' ); ?></p>
					</td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="signup">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Account types', 'wbw-user-accounts' ); ?></th><td>
						<?php foreach ( WBWUA_Core::types() as $k => $t ) : ?>
							<label style="display:block;margin-bottom:6px"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[types][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $o['types'], true ) ); ?>> <strong><?php echo esc_html( $t[1] ); ?></strong> – <?php echo esc_html( $t[2] ); ?></label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'The choices visitors see on the sign-up form. Each one is a WordPress role, so you can filter Users by it.', 'wbw-user-accounts' ); ?></p>
					</td></tr>
					<tr><th><label for="wbwua_dt"><?php esc_html_e( 'Selected at the start', 'wbw-user-accounts' ); ?></label></th><td><select id="wbwua_dt" name="<?php echo esc_attr( $n ); ?>[default_type]"><?php foreach ( WBWUA_Core::types() as $k => $t ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $o['default_type'], $k ); ?>><?php echo esc_html( $t[1] ); ?></option><?php endforeach; ?></select></td></tr>
					<tr><th><?php esc_html_e( 'Email check', 'wbw-user-accounts' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[verify]" value="1" <?php checked( $o['verify'], 1 ); ?>> <?php esc_html_e( 'New accounts confirm their email address before they can log in', 'wbw-user-accounts' ); ?></label><p class="description"><?php esc_html_e( 'Recommended: it stops fake accounts. In Users you can confirm an address by hand or send the link again.', 'wbw-user-accounts' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Phone number', 'wbw-user-accounts' ); ?></th><td>
						<?php foreach ( array( 'optional' => __( 'Ask, optional', 'wbw-user-accounts' ), 'required' => __( 'Ask, required', 'wbw-user-accounts' ), 'hidden' => __( 'Do not ask', 'wbw-user-accounts' ) ) as $k => $l ) : ?>
							<label style="margin-right:14px"><input type="radio" name="<?php echo esc_attr( $n ); ?>[phone]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $o['phone'], $k ); ?>> <?php echo esc_html( $l ); ?></label>
						<?php endforeach; ?>
					</td></tr>
					<tr><th><label for="wbwua_cs"><?php esc_html_e( 'Consent checkbox', 'wbw-user-accounts' ); ?></label></th><td><input id="wbwua_cs" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[consent]" value="<?php echo esc_attr( $o['consent'] ); ?>" placeholder="<?php esc_attr_e( 'I agree to the terms and the privacy policy.', 'wbw-user-accounts' ); ?>"><p class="description"><?php esc_html_e( 'Empty = no checkbox. Links are allowed, for example <a href="/privacy-policy/">privacy policy</a>.', 'wbw-user-accounts' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Agents', 'wbw-user-accounts' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[agent_review]" value="1" <?php checked( $o['agent_review'], 1 ); ?>> <?php esc_html_e( 'I check new agent accounts first ("Approve agent" in Users)', 'wbw-user-accounts' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[agent_profile]" value="1" <?php checked( $o['agent_profile'], 1 ); ?>> <?php esc_html_e( 'Make a draft agent profile from the account (WBW Agent and Agency Manager)', 'wbw-user-accounts' ); ?></label>
						<p class="description"><?php esc_html_e( 'The profile gets the name, photo, phone and email, and is linked to the account, so the agent\'s own listings are assigned to them. You publish it.', 'wbw-user-accounts' ); ?></p>
					</td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="security">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Login links', 'wbw-user-accounts' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[take_over]" value="1" <?php checked( $o['take_over'], 1 ); ?>> <?php esc_html_e( 'Use the My Account page for every "Log in", "Register" and "Forgot password" link', 'wbw-user-accounts' ); ?></label>
						<p class="description"><?php esc_html_e( 'All WBW plugins (favourites, submission, booking ...) and your theme then send visitors to your own page. wp-admin keeps the normal WordPress login, so you can always get in.', 'wbw-user-accounts' ); ?></p>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[wp_login]" value="1" <?php checked( $o['wp_login'], 1 ); ?>> <?php esc_html_e( 'Also send visitors who open wp-login.php to the My Account page', 'wbw-user-accounts' ); ?></label>
						<p class="description"><?php esc_html_e( 'Logging in to wp-admin (wp-admin or wp-login.php?wbwua_wp=1) still shows the WordPress screen.', 'wbw-user-accounts' ); ?></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Keep members out of wp-admin', 'wbw-user-accounts' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[block_admin]" value="1" <?php checked( $o['block_admin'], 1 ); ?>> <?php esc_html_e( 'Send buyers, tenants, owners and agents to My Account instead of wp-admin', 'wbw-user-accounts' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[hide_bar]" value="1" <?php checked( $o['hide_bar'], 1 ); ?>> <?php esc_html_e( 'Hide the black WordPress toolbar for them', 'wbw-user-accounts' ); ?></label>
						<p class="description"><?php esc_html_e( 'Only accounts that cannot write posts. Your staff (Authors, Editors, Administrators) are not affected.', 'wbw-user-accounts' ); ?></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Delete account', 'wbw-user-accounts' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[allow_delete]" value="1" <?php checked( $o['allow_delete'], 1 ); ?>> <?php esc_html_e( 'Members can delete their own account in Account settings', 'wbw-user-accounts' ); ?></label><p class="description"><?php esc_html_e( 'Needed in many countries for privacy laws. Their listed properties move to the first administrator.', 'wbw-user-accounts' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Built-in protection', 'wbw-user-accounts' ); ?></th><td><p class="description" style="margin-top:0"><?php esc_html_e( 'Always on: at most 8 wrong passwords per 15 minutes from one connection, 5 new accounts per hour, a hidden spam field and a time check on the sign-up form, and the same answer on "Forgot password" whether or not an email has an account.', 'wbw-user-accounts' ); ?></p></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="look">
				<table class="form-table" role="presentation">
					<tr><th><label for="wbwua_tl"><?php esc_html_e( 'Login heading', 'wbw-user-accounts' ); ?></label></th><td><input id="wbwua_tl" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[title_login]" value="<?php echo esc_attr( $o['title_login'] ); ?>"></td></tr>
					<tr><th><label for="wbwua_tr"><?php esc_html_e( 'Sign-up heading', 'wbw-user-accounts' ); ?></label></th><td><input id="wbwua_tr" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[title_register]" value="<?php echo esc_attr( $o['title_register'] ); ?>"></td></tr>
					<tr><th><label for="wbwua_in"><?php esc_html_e( 'Side text', 'wbw-user-accounts' ); ?></label></th><td><input id="wbwua_in" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[intro]" value="<?php echo esc_attr( $o['intro'] ); ?>"><p class="description"><?php esc_html_e( 'Shown beside the forms on wide screens, above a list of what members get.', 'wbw-user-accounts' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Accent colour', 'wbw-user-accounts' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Emails', 'wbw-user-accounts' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[welcome]" value="1" <?php checked( $o['welcome'], 1 ); ?>> <?php esc_html_e( 'Send new members a welcome email', 'wbw-user-accounts' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[notify_admin]" value="1" <?php checked( $o['notify_admin'], 1 ); ?>> <?php esc_html_e( 'Email me when someone creates an account', 'wbw-user-accounts' ); ?></label>
						<p class="description"><?php esc_html_e( 'Emails go out once the address is confirmed. Install an SMTP plugin if emails do not arrive.', 'wbw-user-accounts' ); ?></p>
					</td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-user-accounts' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Make the page', 'wbw-user-accounts' ); ?></h4><p><?php esc_html_e( 'Account page tab: "Create it for me". Then click "Allow sign-ups" if WordPress registration is off.', 'wbw-user-accounts' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Add a link', 'wbw-user-accounts' ); ?></h4><p><?php esc_html_e( 'Choose a menu for the "Log in / My account" link, or add the "WBW Account Link" block to your header.', 'wbw-user-accounts' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Choose who can join', 'wbw-user-accounts' ); ?></h4><p><?php esc_html_e( 'Sign-up tab: buyer, tenant, owner and agent accounts, the email check and the phone field.', 'wbw-user-accounts' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Approve agents', 'wbw-user-accounts' ); ?></h4><p><?php esc_html_e( 'Users → hover a new agent → "Approve agent". A draft agent profile is made for you to publish.', 'wbw-user-accounts' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'What members see in My Account', 'wbw-user-accounts' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Overview with counts and recently viewed properties', 'wbw-user-accounts' ); ?></li>
				<li><?php esc_html_e( 'My profile: photo, name, phone, city and a short bio', 'wbw-user-accounts' ); ?></li>
				<li><?php esc_html_e( 'Saved properties (WBW Property Favorites)', 'wbw-user-accounts' ); ?></li>
				<li><?php esc_html_e( 'My properties with "List a property" (WBW Property Submission)', 'wbw-user-accounts' ); ?></li>
				<li><?php esc_html_e( 'My enquiries and their progress (WBW Property Inquiry Manager)', 'wbw-user-accounts' ); ?></li>
				<li><?php esc_html_e( 'My viewings with "Change or cancel" (WBW Property Appointment Booking)', 'wbw-user-accounts' ); ?></li>
				<li><?php esc_html_e( 'Messages (WBW Real Estate Messaging) and Alerts (WBW Property Alerts)', 'wbw-user-accounts' ); ?></li>
				<li><?php esc_html_e( 'Account settings: change email or password, delete the account', 'wbw-user-accounts' ); ?></li>
			</ul>
			<p><?php esc_html_e( 'Sections only appear when the plugin behind them is active.', 'wbw-user-accounts' ); ?></p>
			<h3><?php esc_html_e( 'Shortcodes and blocks', 'wbw-user-accounts' ); ?></h3>
			<div class="wbwre-sc">[wbw_account]
[wbw_login]
[wbw_register]
[wbw_account_link]
[wbw_account_link register="false"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode / block', 'wbw-user-accounts' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-user-accounts' ); ?></th></tr>
				<tr><td><code>[wbw_account]</code> · WBW My Account</td><td><?php esc_html_e( 'Log in, sign up and forgot password, or the dashboard when logged in.', 'wbw-user-accounts' ); ?></td></tr>
				<tr><td><code>[wbw_login]</code></td><td><?php esc_html_e( 'Only the login form, for a sidebar or another page.', 'wbw-user-accounts' ); ?></td></tr>
				<tr><td><code>[wbw_register]</code></td><td><?php esc_html_e( 'Only the sign-up form. Add ?type=owner to the page link to pre-select a type.', 'wbw-user-accounts' ); ?></td></tr>
				<tr><td><code>[wbw_account_link]</code> · WBW Account Link</td><td><?php esc_html_e( '"Log in · Register" for visitors, the photo and first name for members, with a badge for unread messages.', 'wbw-user-accounts' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Good to know', 'wbw-user-accounts' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Buyer, Tenant, Owner / Seller and Agent are WordPress roles that can only read. Change a role in Users at any time.', 'wbw-user-accounts' ); ?></li>
				<li><?php esc_html_e( 'Members can switch between buyer, tenant and owner in their profile. Becoming an agent needs you.', 'wbw-user-accounts' ); ?></li>
				<li><?php esc_html_e( 'Enquiries and viewings are matched by email address, so ones sent before signing up appear too.', 'wbw-user-accounts' ); ?></li>
				<li><?php esc_html_e( 'If the key runs out, the plugin switches off and WordPress\'s own login pages are used again. Accounts are never deleted.', 'wbw-user-accounts' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-user-accounts-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-user-accounts' ); ?></a></p>
		</div>
		<?php
	}
}
