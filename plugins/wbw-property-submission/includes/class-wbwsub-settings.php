<?php
/**
 * Properties → Submission Settings: who can submit, review, photos, form fields,
 * emails, the two pages and How to Use.
 *
 * @package WBWPropertySubmission
 */

defined( 'ABSPATH' ) || exit;

class WBWSUB_Settings {

	const PAGE = 'wbwsub-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 26 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwsub_pages', array( __CLASS__, 'make_pages' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWSUB_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Property Submission', 'wbw-property-submission' ), __( 'Submission Settings', 'wbw-property-submission' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( __( 'WBW Property Submission', 'wbw-property-submission' ), __( 'Property Submission', 'wbw-property-submission' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-property-submission' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'wbwsub_group', WBWSUB_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$d     = WBWSUB_Core::defaults();
		$old   = WBWSUB_Core::options();
		$c     = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$mails = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) ( $in['admin_emails'] ?? '' ) ) ) ), 'is_email' );
		$text  = static function ( $key ) use ( $in, $d ) {
			$v = sanitize_text_field( (string) ( $in[ $key ] ?? '' ) );
			return '' !== $v ? $v : $d[ $key ];
		};
		$show  = array_map( 'sanitize_key', (array) ( $in['show'] ?? array() ) );
		$max   = max( 1, min( 40, (int) ( $in['max_photos'] ?? 10 ) ) );
		$limit = (int) floor( wp_max_upload_size() / MB_IN_BYTES );
		return array(
			'who'            => 'users' === ( $in['who'] ?? '' ) ? 'users' : 'anyone',
			'create_account' => empty( $in['create_account'] ) ? 0 : 1,
			'moderation'     => empty( $in['moderation'] ) ? 0 : 1,
			'reapprove'      => empty( $in['reapprove'] ) ? 0 : 1,
			'max_per_user'   => max( 0, min( 1000, (int) ( $in['max_per_user'] ?? 0 ) ) ),
			'max_photos'     => $max,
			'min_photos'     => max( 0, min( $max, (int) ( $in['min_photos'] ?? 1 ) ) ),
			'max_mb'         => max( 1, min( max( 1, $limit ), (int) ( $in['max_mb'] ?? 5 ) ) ),
			'hide'           => isset( $in['show'] ) || ! isset( $in['hide'] ) ? array_values( array_diff( array_keys( WBWSUB_Core::optional() ), $show ) ) : array_values( array_intersect( (array) $in['hide'], array_keys( WBWSUB_Core::optional() ) ) ),
			'consent'        => sanitize_text_field( (string) ( $in['consent'] ?? '' ) ),
			'form_title'     => $text( 'form_title' ),
			'button'         => $text( 'button' ),
			'accent'         => $c ? $c : $d['accent'],
			'notify_admin'   => empty( $in['notify_admin'] ) ? 0 : 1,
			'admin_emails'   => implode( ', ', $mails ),
			'notify_owner'   => empty( $in['notify_owner'] ) ? 0 : 1,
			'submit_page'    => absint( $in['submit_page'] ?? $old['submit_page'] ),
			'dash_page'      => absint( $in['dash_page'] ?? $old['dash_page'] ),
		);
	}

	/** "Create the pages for me". */
	public static function make_pages() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwsub_pages' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-submission' ) );
		}
		$o = WBWSUB_Core::options();
		foreach ( array(
			'submit_page' => array( __( 'List Your Property', 'wbw-property-submission' ), 'wbw/submit-property' ),
			'dash_page'   => array( __( 'My Properties', 'wbw-property-submission' ), 'wbw/my-properties' ),
		) as $key => $p ) {
			if ( $o[ $key ] && 'publish' === get_post_status( $o[ $key ] ) ) {
				continue;
			}
			$o[ $key ] = (int) wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $p[0],
					'post_content' => '<!-- wp:' . $p[1] . ' /-->',
				)
			);
		}
		update_option( WBWSUB_Core::OPTION, $o );
		wp_safe_redirect( add_query_arg( 'wbwsub_pages', 1, self::url( 'pages' ) ) );
		exit;
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWSUB_URL . 'assets/wbwre-admin.css', array(), WBWSUB_VERSION );
		wp_enqueue_style( 'wbwsub-admin', WBWSUB_URL . 'assets/admin.css', array(), WBWSUB_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWSUB_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWSUB_VERSION, true );
	}

	private static function page_select( $name, $sel ) {
		return wp_dropdown_pages(
			array(
				'name'              => $name,
				'selected'          => (int) $sel,
				'show_option_none'  => __( '— Choose a page —', 'wbw-property-submission' ),
				'option_none_value' => 0,
				'echo'              => 0,
			)
		);
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o       = WBWSUB_Core::options();
		$n       = WBWSUB_Core::OPTION;
		$pending = (int) ( wp_count_posts( WBWSUB_Core::CPT )->pending ?? 0 );
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Property Submission', 'wbw-property-submission' ), __( 'Owners and agents list properties from the front end. You approve them in one click.', 'wbw-property-submission' ), WBWSUB_VERSION, WBWSUB_SLUG, wbwsub_licensed() );
		}
		if ( isset( $_GET['wbwsub_pages'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Pages created. Add them to your menu in Appearance → Menus (or the site editor).', 'wbw-property-submission' ) . '</p></div>';
		}
		$missing = ! ( $o['submit_page'] && 'publish' === get_post_status( $o['submit_page'] ) ) || ! ( $o['dash_page'] && 'publish' === get_post_status( $o['dash_page'] ) );
		?>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'edit.php?post_status=pending&post_type=' . WBWSUB_Core::CPT ) ); ?>"><?php /* translators: %s: number */ echo esc_html( sprintf( __( 'Waiting for review (%s)', 'wbw-property-submission' ), number_format_i18n( $pending ) ) ); ?></a>
			<?php if ( $o['submit_page'] && 'publish' === get_post_status( $o['submit_page'] ) ) : ?>
				<a class="button" href="<?php echo esc_url( get_permalink( $o['submit_page'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open the form ↗', 'wbw-property-submission' ); ?></a>
			<?php endif; ?>
		</p>
		<?php if ( $missing ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Your site needs a "List Your Property" page and a "My Properties" page.', 'wbw-property-submission' ); ?>
			<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwsub_pages' ), 'wbwsub_pages' ) ); ?>"><?php esc_html_e( 'Create them for me', 'wbw-property-submission' ); ?></a></p></div>
		<?php endif; ?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#who" class="is-active"><?php esc_html_e( 'Who and review', 'wbw-property-submission' ); ?></a>
			<a href="#form"><?php esc_html_e( 'Form and photos', 'wbw-property-submission' ); ?></a>
			<a href="#emails"><?php esc_html_e( 'Emails', 'wbw-property-submission' ); ?></a>
			<a href="#pages"><?php esc_html_e( 'Pages', 'wbw-property-submission' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-submission' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwsub_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="who">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Who can list', 'wbw-property-submission' ); ?></th><td>
						<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[who]" value="anyone" <?php checked( $o['who'], 'anyone' ); ?>> <?php esc_html_e( 'Anyone (visitors without an account too)', 'wbw-property-submission' ); ?></label><br>
						<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[who]" value="users" <?php checked( $o['who'], 'users' ); ?>> <?php esc_html_e( 'Only logged-in users', 'wbw-property-submission' ); ?></label>
					</td></tr>
					<tr><th><?php esc_html_e( 'Visitors without an account', 'wbw-property-submission' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[create_account]" value="1" <?php checked( $o['create_account'], 1 ); ?>> <?php esc_html_e( 'Create a free account for them (they get an email to set a password)', 'wbw-property-submission' ); ?></label><p class="description"><?php esc_html_e( 'Recommended: without an account they cannot change or delete the listing later.', 'wbw-property-submission' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Review', 'wbw-property-submission' ); ?></th><td>
						<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[moderation]" value="1" <?php checked( $o['moderation'], 1 ); ?>> <?php esc_html_e( 'I check every new property before it goes live (recommended)', 'wbw-property-submission' ); ?></label><br>
						<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[moderation]" value="0" <?php checked( $o['moderation'], 0 ); ?>> <?php esc_html_e( 'Publish straight away', 'wbw-property-submission' ); ?></label>
						<p class="description"><?php esc_html_e( 'Editors and admins are always published straight away.', 'wbw-property-submission' ); ?></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Changes to live properties', 'wbw-property-submission' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[reapprove]" value="1" <?php checked( $o['reapprove'], 1 ); ?>> <?php esc_html_e( 'Check them again before they go live', 'wbw-property-submission' ); ?></label></td></tr>
					<tr><th><label for="wbwsub_max"><?php esc_html_e( 'Properties per user', 'wbw-property-submission' ); ?></label></th><td><input id="wbwsub_max" type="number" min="0" max="1000" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_per_user]" value="<?php echo esc_attr( $o['max_per_user'] ); ?>"> <span class="description"><?php esc_html_e( '0 = no limit', 'wbw-property-submission' ); ?></span></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="form">
				<table class="form-table" role="presentation">
					<tr><th><label for="wbwsub_ft"><?php esc_html_e( 'Heading', 'wbw-property-submission' ); ?></label></th><td><input id="wbwsub_ft" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[form_title]" value="<?php echo esc_attr( $o['form_title'] ); ?>"></td></tr>
					<tr><th><label for="wbwsub_bt"><?php esc_html_e( 'Button text', 'wbw-property-submission' ); ?></label></th><td><input id="wbwsub_bt" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[button]" value="<?php echo esc_attr( $o['button'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Show these fields', 'wbw-property-submission' ); ?></th><td><div class="wbwsub-cols">
						<?php foreach ( WBWSUB_Core::optional() as $k => $label ) : ?>
							<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[show][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( ! in_array( $k, $o['hide'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</div><p class="description"><?php esc_html_e( 'Always asked: type, sale or rent, title, price, description, area, address, photos, name, phone and email.', 'wbw-property-submission' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Photos', 'wbw-property-submission' ); ?></th><td>
						<label><?php esc_html_e( 'At least', 'wbw-property-submission' ); ?> <input type="number" min="0" max="40" class="small-text" name="<?php echo esc_attr( $n ); ?>[min_photos]" value="<?php echo esc_attr( $o['min_photos'] ); ?>"></label>
						&nbsp; <label><?php esc_html_e( 'at most', 'wbw-property-submission' ); ?> <input type="number" min="1" max="40" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_photos]" value="<?php echo esc_attr( $o['max_photos'] ); ?>"></label>
						&nbsp; <label><?php esc_html_e( 'up to', 'wbw-property-submission' ); ?> <input type="number" min="1" max="100" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_mb]" value="<?php echo esc_attr( $o['max_mb'] ); ?>"> <?php esc_html_e( 'MB each', 'wbw-property-submission' ); ?></label>
						<?php /* translators: %s: size like 64 MB */ ?>
						<p class="description"><?php echo esc_html( sprintf( __( 'JPG, PNG and WebP. Your server accepts up to %s in one upload, all photos together.', 'wbw-property-submission' ), size_format( wp_max_upload_size() ) ) ); ?></p>
					</td></tr>
					<tr><th><label for="wbwsub_cons"><?php esc_html_e( 'Confirmation checkbox', 'wbw-property-submission' ); ?></label></th><td><input id="wbwsub_cons" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[consent]" value="<?php echo esc_attr( $o['consent'] ); ?>"><p class="description"><?php esc_html_e( 'Empty = no checkbox.', 'wbw-property-submission' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Accent colour', 'wbw-property-submission' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="emails">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Email me', 'wbw-property-submission' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[notify_admin]" value="1" <?php checked( $o['notify_admin'], 1 ); ?>> <?php esc_html_e( 'When a property is listed or changed', 'wbw-property-submission' ); ?></label>
						<p><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[admin_emails]" value="<?php echo esc_attr( $o['admin_emails'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" aria-label="<?php esc_attr_e( 'Send to', 'wbw-property-submission' ); ?>"></p>
						<p class="description"><?php esc_html_e( 'Empty = the site admin email. Separate several addresses with commas.', 'wbw-property-submission' ); ?></p>
					</td></tr>
					<tr><th><?php esc_html_e( 'Email the owner', 'wbw-property-submission' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[notify_owner]" value="1" <?php checked( $o['notify_owner'], 1 ); ?>> <?php esc_html_e( 'When we receive the property, when it goes live and when you ask for changes', 'wbw-property-submission' ); ?></label></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="pages">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Form page', 'wbw-property-submission' ); ?></th><td><?php echo self::page_select( $n . '[submit_page]', $o['submit_page'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php esc_html_e( 'The page with [wbw_submit_property] or the "WBW Submit Property Form" block.', 'wbw-property-submission' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'My Properties page', 'wbw-property-submission' ); ?></th><td><?php echo self::page_select( $n . '[dash_page]', $o['dash_page'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php esc_html_e( 'The page with [wbw_my_properties] or the "WBW My Properties" block. Links in emails go here.', 'wbw-property-submission' ); ?></p></td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-property-submission' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Create the pages', 'wbw-property-submission' ); ?></h4><p><?php esc_html_e( 'Click "Create them for me" above. Add "List Your Property" and "My Properties" to your menu.', 'wbw-property-submission' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Owners list', 'wbw-property-submission' ); ?></h4><p><?php esc_html_e( 'Five short steps: basics, details, location, photos, contact. Works great on phones.', 'wbw-property-submission' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'You approve', 'wbw-property-submission' ); ?></h4><p><?php esc_html_e( 'Properties → Pending → Approve, or "Ask for changes" with a reason. The owner gets an email either way.', 'wbw-property-submission' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Owners manage', 'wbw-property-submission' ); ?></h4><p><?php esc_html_e( 'In My Properties they edit, mark as sold or rented, or delete their listings.', 'wbw-property-submission' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcodes', 'wbw-property-submission' ); ?></h3>
			<div class="wbwre-sc">[wbw_submit_property]
[wbw_my_properties]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-property-submission' ); ?></th><th><?php esc_html_e( 'What it does', 'wbw-property-submission' ); ?></th></tr>
				<tr><td><code>[wbw_submit_property]</code></td><td><?php esc_html_e( 'The step-by-step form. With ?edit=ID in the address it edits the owner\'s own property. Also the "WBW Submit Property Form" block.', 'wbw-property-submission' ); ?></td></tr>
				<tr><td><code>[wbw_my_properties]</code></td><td><?php esc_html_e( 'The owner\'s list with status, views and Edit / Mark as sold / Delete. Visitors who are not logged in see a login form. Also the "WBW My Properties" block.', 'wbw-property-submission' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Good to know', 'wbw-property-submission' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Listings get the same fields as properties you add yourself, so they work with every WBW real estate plugin: search, listings, map, details page, compare and favourites.', 'wbw-property-submission' ); ?></li>
				<li><?php esc_html_e( 'With WBW Agent and Agency Manager, a property listed by a user who is linked to an agent profile is assigned to that agent.', 'wbw-property-submission' ); ?></li>
				<li><?php esc_html_e( 'Spam protection: a hidden honeypot field, a time check and at most 3 listings an hour from visitors without an account.', 'wbw-property-submission' ); ?></li>
				<li><?php esc_html_e( 'Owners can only see, edit and delete their own properties.', 'wbw-property-submission' ); ?></li>
				<li><?php esc_html_e( 'If emails do not arrive, install an SMTP plugin so WordPress can send email reliably.', 'wbw-property-submission' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-property-submission-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-property-submission' ); ?></a></p>
		</div>
		<?php
	}
}
