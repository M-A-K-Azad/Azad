<?php
/**
 * Properties → Agent Settings: directory pages, profile pages, look and How to Use.
 *
 * @package WBWAgentManager
 */

defined( 'ABSPATH' ) || exit;

class WBWAG_Settings {

	const PAGE = 'wbwag-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 22 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwag_make_page', array( __CLASS__, 'make_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWAG_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return admin_url( $base . self::PAGE . ( $tab ? '#' . $tab : '' ) );
	}

	public static function menu() {
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Agent and Agency Manager', 'wbw-agent-manager' ), __( 'Agent Settings', 'wbw-agent-manager' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( __( 'WBW Agent and Agency Manager', 'wbw-agent-manager' ), __( 'Agents', 'wbw-agent-manager' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'wbw-agent-manager' ) . '</a>' );
		return $links;
	}

	public static function register() {
		register_setting( 'wbwag_group', WBWAG_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in = is_array( $in ) ? $in : array();
		$d  = WBWAG_Core::defaults();
		$c  = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		return array(
			'agents_page'    => absint( $in['agents_page'] ?? 0 ),
			'agencies_page'  => absint( $in['agencies_page'] ?? 0 ),
			'columns'        => max( 1, min( 4, (int) ( $in['columns'] ?? 4 ) ) ),
			'per_page'       => max( 1, min( 60, (int) ( $in['per_page'] ?? 12 ) ) ),
			'profile_props'  => max( 1, min( 48, (int) ( $in['profile_props'] ?? 6 ) ) ),
			'use_profile'    => empty( $in['use_profile'] ) ? 0 : 1,
			'search'         => empty( $in['search'] ) ? 0 : 1,
			'show_count'     => empty( $in['show_count'] ) ? 0 : 1,
			'agent_slug'     => sanitize_title( $in['agent_slug'] ?? '' ) ? sanitize_title( $in['agent_slug'] ) : $d['agent_slug'],
			'agency_slug'    => sanitize_title( $in['agency_slug'] ?? '' ) ? sanitize_title( $in['agency_slug'] ) : $d['agency_slug'],
			'accent'         => $c ? $c : $d['accent'],
			'verified_label' => sanitize_text_field( $in['verified_label'] ?? '' ) ? sanitize_text_field( $in['verified_label'] ) : $d['verified_label'],
		);
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWAG_URL . 'assets/wbwre-admin.css', array(), WBWAG_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWAG_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWAG_VERSION, true );
	}

	/** One click: an "Our Agents" or "Agencies" page with the block, selected in the settings. */
	public static function make_page() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwag_make_page' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-agent-manager' ) );
		}
		$which = isset( $_GET['which'] ) && 'agencies' === $_GET['which'] ? 'agencies' : 'agents';
		$id    = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'agencies' === $which ? __( 'Agencies', 'wbw-agent-manager' ) : __( 'Our Agents', 'wbw-agent-manager' ),
				'post_content' => 'agencies' === $which ? '<!-- wp:wbw/agencies /-->' : '<!-- wp:wbw/agents /-->',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$o                      = WBWAG_Core::options();
			$o[ $which . '_page' ] = (int) $id;
			update_option( WBWAG_Core::OPTION, $o );
		}
		wp_safe_redirect( self::url( 'general' ) );
		exit;
	}

	private static function page_row( $o, $key, $label, $which, $help ) {
		$n     = WBWAG_Core::OPTION;
		$pages = get_pages( array( 'sort_column' => 'post_title' ) );
		echo '<tr><th><label for="wbwag_' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><select id="wbwag_' . esc_attr( $key ) . '" name="' . esc_attr( $n ) . '[' . esc_attr( $key ) . ']"><option value="0">' . esc_html__( '— Choose a page —', 'wbw-agent-manager' ) . '</option>';
		foreach ( $pages as $p ) {
			echo '<option value="' . (int) $p->ID . '" ' . selected( (int) $o[ $key ], $p->ID, false ) . '>' . esc_html( $p->post_title ) . '</option>';
		}
		echo '</select> ';
		if ( ! $o[ $key ] ) {
			echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwag_make_page&which=' . $which ), 'wbwag_make_page' ) ) . '">' . esc_html__( 'Create it for me', 'wbw-agent-manager' ) . '</a>';
		} else {
			echo '<a class="button" href="' . esc_url( get_permalink( (int) $o[ $key ] ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View page', 'wbw-agent-manager' ) . '</a>';
		}
		echo '<p class="description">' . esc_html( $help ) . '</p></td></tr>';
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o   = WBWAG_Core::options();
		$n   = WBWAG_Core::OPTION;
		$lic = wbwag_licensed();
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Agent and Agency Manager', 'wbw-agent-manager' ), __( 'Profiles for your agents and agencies, an agent directory, and the right contact on every property.', 'wbw-agent-manager' ), WBWAG_VERSION, WBWAG_SLUG, $lic );
		} else {
			echo '<h1>' . esc_html__( 'WBW Agent and Agency Manager', 'wbw-agent-manager' ) . '</h1><div class="notice notice-error inline"><p>' . esc_html__( 'Please install and activate the free WBW Property Manager plugin.', 'wbw-agent-manager' ) . ' <a href="https://webbuilderwordpress.com/wbw-property-manager-plugin/" target="_blank" rel="noopener">' . esc_html__( 'Download it free →', 'wbw-agent-manager' ) . '</a></p></div>';
		}
		$agents   = wp_count_posts( WBWAG_Core::AGENT );
		$agencies = wp_count_posts( WBWAG_Core::AGENCY );
		?>
		<p class="wbwag-quick">
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . WBWAG_Core::AGENT ) ); ?>"><?php esc_html_e( '+ Add agent', 'wbw-agent-manager' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . WBWAG_Core::AGENCY ) ); ?>"><?php esc_html_e( '+ Add agency', 'wbw-agent-manager' ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . WBWAG_Core::AGENT ) ); ?>"><?php /* translators: %s: number */ echo esc_html( sprintf( __( 'Agents (%s)', 'wbw-agent-manager' ), number_format_i18n( (int) $agents->publish ) ) ); ?></a>
			<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . WBWAG_Core::AGENCY ) ); ?>"><?php /* translators: %s: number */ echo esc_html( sprintf( __( 'Agencies (%s)', 'wbw-agent-manager' ), number_format_i18n( (int) $agencies->publish ) ) ); ?></a>
		</p>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#general" class="is-active"><?php esc_html_e( 'General', 'wbw-agent-manager' ); ?></a>
			<a href="#profiles"><?php esc_html_e( 'Profile pages', 'wbw-agent-manager' ); ?></a>
			<a href="#look"><?php esc_html_e( 'Texts & Colour', 'wbw-agent-manager' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-agent-manager' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwag_group' ); ?>
			<section class="wbwre-panel is-active" data-panel="general">
				<table class="form-table" role="presentation">
					<?php
					self::page_row( $o, 'agents_page', __( 'Agent directory page', 'wbw-agent-manager' ), 'agents', __( 'A page with the "WBW Agents" block or [wbw_agents]. Visitors search agents by name or area.', 'wbw-agent-manager' ) );
					self::page_row( $o, 'agencies_page', __( 'Agencies page', 'wbw-agent-manager' ), 'agencies', __( 'A page with the "WBW Agencies" block or [wbw_agencies].', 'wbw-agent-manager' ) );
					?>
					<tr><th><?php esc_html_e( 'Directory', 'wbw-agent-manager' ); ?></th><td>
						<label><?php esc_html_e( 'Columns', 'wbw-agent-manager' ); ?> <input type="number" min="1" max="4" class="small-text" name="<?php echo esc_attr( $n ); ?>[columns]" value="<?php echo esc_attr( $o['columns'] ); ?>"></label>
						&nbsp; <label><?php esc_html_e( 'Agents per page', 'wbw-agent-manager' ); ?> <input type="number" min="1" max="60" class="small-text" name="<?php echo esc_attr( $n ); ?>[per_page]" value="<?php echo esc_attr( $o['per_page'] ); ?>"></label>
						<p class="description"><?php esc_html_e( 'Phones always show 2 columns.', 'wbw-agent-manager' ); ?></p>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[search]" value="1" <?php checked( $o['search'], 1 ); ?>> <?php esc_html_e( 'Show the search box and agency filter', 'wbw-agent-manager' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[show_count]" value="1" <?php checked( $o['show_count'], 1 ); ?>> <?php esc_html_e( 'Show how many properties each agent has', 'wbw-agent-manager' ); ?></label>
					</td></tr>
					<tr><th><?php esc_html_e( 'Property pages', 'wbw-agent-manager' ); ?></th><td>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[use_profile]" value="1" <?php checked( $o['use_profile'], 1 ); ?>> <?php esc_html_e( 'Use the assigned agent\'s photo, phone, WhatsApp and email', 'wbw-agent-manager' ); ?></label>
						<p class="description"><?php esc_html_e( 'Property pages, cards, enquiry emails and viewing bookings then reach the agent. Untick to keep each property\'s own contact details.', 'wbw-agent-manager' ); ?></p>
					</td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="profiles">
				<table class="form-table" role="presentation">
					<tr><th><label for="wbwag_pp"><?php esc_html_e( 'Properties on a profile', 'wbw-agent-manager' ); ?></label></th><td><input id="wbwag_pp" type="number" min="1" max="48" class="small-text" name="<?php echo esc_attr( $n ); ?>[profile_props]" value="<?php echo esc_attr( $o['profile_props'] ); ?>"><p class="description"><?php esc_html_e( 'Newest first, on agent and agency pages.', 'wbw-agent-manager' ); ?></p></td></tr>
					<tr><th><label for="wbwag_as"><?php esc_html_e( 'Agent address', 'wbw-agent-manager' ); ?></label></th><td><code><?php echo esc_html( home_url( '/' ) ); ?></code><input id="wbwag_as" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[agent_slug]" value="<?php echo esc_attr( $o['agent_slug'] ); ?>"><code>/agent-name/</code></td></tr>
					<tr><th><label for="wbwag_cs"><?php esc_html_e( 'Agency address', 'wbw-agent-manager' ); ?></label></th><td><code><?php echo esc_html( home_url( '/' ) ); ?></code><input id="wbwag_cs" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[agency_slug]" value="<?php echo esc_attr( $o['agency_slug'] ); ?>"><code>/agency-name/</code></td></tr>
				</table>
			</section>
			<section class="wbwre-panel" data-panel="look">
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Accent colour', 'wbw-agent-manager' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"><p class="description"><?php esc_html_e( 'Buttons, links and the verified badge.', 'wbw-agent-manager' ); ?></p></td></tr>
					<tr><th><label for="wbwag_vl"><?php esc_html_e( 'Verified badge text', 'wbw-agent-manager' ); ?></label></th><td><input id="wbwag_vl" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[verified_label]" value="<?php echo esc_attr( $o['verified_label'] ); ?>"></td></tr>
				</table>
			</section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-agent-manager' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Add agencies (optional)', 'wbw-agent-manager' ); ?></h4><p><?php esc_html_e( 'Properties → Agencies → Add Agency: name, logo, office address and contact details.', 'wbw-agent-manager' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Add your agents', 'wbw-agent-manager' ); ?></h4><p><?php esc_html_e( 'Properties → Agents → Add Agent: name, photo, bio, phone, WhatsApp, email and agency. Tick Verified once checked.', 'wbw-agent-manager' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Assign properties', 'wbw-agent-manager' ); ?></h4><p><?php esc_html_e( 'Open a property and pick the agent in the "Agent" box. Its page and cards now show that agent.', 'wbw-agent-manager' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Publish the directory', 'wbw-agent-manager' ); ?></h4><p><?php esc_html_e( 'General tab: "Create it for me" makes an Our Agents page with search.', 'wbw-agent-manager' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcodes', 'wbw-agent-manager' ); ?></h3>
			<div class="wbwre-sc">[wbw_agents]
[wbw_agents columns="3" per_page="9" verified="1"]
[wbw_agents agency="dream-homes" search="0"]
[wbw_agencies columns="4"]
[wbw_agent_card id="12"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-agent-manager' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-agent-manager' ); ?></th></tr>
				<tr><td><code>[wbw_agents]</code></td><td><?php esc_html_e( 'Agent directory with search. Options: columns 1–4, per_page, agency (ID or slug), verified="1" for verified agents only, search="0" to hide the search box.', 'wbw-agent-manager' ); ?></td></tr>
				<tr><td><code>[wbw_agencies]</code></td><td><?php esc_html_e( 'All agencies with logo, address, number of agents and properties. Options: columns, per_page.', 'wbw-agent-manager' ); ?></td></tr>
				<tr><td><code>[wbw_agent_card]</code></td><td><?php esc_html_e( 'One agent card. id = the agent\'s post ID; on a property page it shows that property\'s agent.', 'wbw-agent-manager' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Agents who add their own properties', 'wbw-agent-manager' ); ?></h3>
			<p><?php esc_html_e( 'Link an agent to a WordPress user in the "WordPress user" field. Every property that user adds – in the dashboard or with WBW Property Submission – is assigned to the agent automatically.', 'wbw-agent-manager' ); ?></p>
			<h3><?php esc_html_e( 'What you get', 'wbw-agent-manager' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Agent profiles: photo, bio, designation, experience, languages, service areas, licence', 'wbw-agent-manager' ); ?></li>
				<li><?php esc_html_e( 'Agency profiles with logo, office, team and all their properties', 'wbw-agent-manager' ); ?></li>
				<li><?php esc_html_e( 'Call, WhatsApp and email buttons on every profile', 'wbw-agent-manager' ); ?></li>
				<li><?php esc_html_e( 'Verified badge that only administrators can give', 'wbw-agent-manager' ); ?></li>
				<li><?php esc_html_e( 'Agent directory with search and agency filter, 4 columns on computers and 2 on phones', 'wbw-agent-manager' ); ?></li>
				<li><?php esc_html_e( 'Agent column and agent filter in the Properties list', 'wbw-agent-manager' ); ?></li>
				<li><?php esc_html_e( 'Property pages, cards and enquiries use the assigned agent automatically', 'wbw-agent-manager' ); ?></li>
				<li><?php esc_html_e( 'Works with Property Details Pro, Listings, Inquiry Manager and Appointment Booking', 'wbw-agent-manager' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-agent-manager-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-agent-manager' ); ?></a></p>
		</div>
		<?php
	}
}
