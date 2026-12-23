<?php
/**
 * Properties → Messages (all conversations, for checking reports) and Message Settings.
 *
 * @package WBWMessaging
 */

defined( 'ABSPATH' ) || exit;

class WBWMSG_Admin {

	const PAGE     = 'wbwmsg';
	const SETTINGS = 'wbwmsg-settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 27 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwmsg_admin', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_wbwmsg_make_page', array( __CLASS__, 'make_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWMSG_FILE ), array( __CLASS__, 'action_links' ) );
	}

	private static function parent() {
		return post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property' : 'tools.php';
	}

	public static function url( $page = self::PAGE, $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( self::parent() ) );
	}

	public static function menu() {
		$reported = WBWMSG_Store::counts()['reported'];
		add_submenu_page( self::parent(), __( 'Messages', 'wbw-messaging' ), __( 'Messages', 'wbw-messaging' ) . ( $reported ? ' <span class="awaiting-mod">' . (int) $reported . '</span>' : '' ), 'manage_options', self::PAGE, array( __CLASS__, 'list_page' ) );
		add_submenu_page( self::parent(), __( 'WBW Real Estate Messaging', 'wbw-messaging' ), __( 'Message Settings', 'wbw-messaging' ), 'manage_options', self::SETTINGS, array( __CLASS__, 'settings_page' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( self::SETTINGS ) ) . '">' . esc_html__( 'Settings', 'wbw-messaging' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWMSG_URL . 'assets/wbwre-admin.css', array(), WBWMSG_VERSION );
		wp_enqueue_style( 'wbwmsg', WBWMSG_URL . 'assets/messages.css', array(), WBWMSG_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWMSG_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWMSG_VERSION, true );
	}

	private static function hero( $title, $tag ) {
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( $title, $tag, WBWMSG_VERSION, WBWMSG_SLUG, wbwmsg_licensed() );
		} else {
			echo '<h1>' . esc_html( $title ) . '</h1>';
		}
	}

	/* ------------------------------------------------------------ conversations */

	public static function handle() {
		$tid = isset( $_GET['thread'] ) ? absint( $_GET['thread'] ) : 0;
		$do  = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwmsg_admin_' . $tid ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-messaging' ) );
		}
		switch ( $do ) {
			case 'delete':
				WBWMSG_Store::delete_thread( $tid );
				wp_safe_redirect( self::url( self::PAGE, array( 'done' => 'deleted' ) ) );
				exit;
			case 'close':
				WBWMSG_Store::update_thread( $tid, array( 'status' => 'closed' ) );
				break;
			case 'open':
				WBWMSG_Store::update_thread( $tid, array( 'status' => 'open' ) );
				break;
			case 'clear':
				WBWMSG_Store::update_thread( $tid, array( 'reported' => 0 ) );
				break;
		}
		wp_safe_redirect( self::url( self::PAGE, array( 'thread' => $tid ) ) );
		exit;
	}

	private static function action( $tid, $do, $label, $class = 'button', $confirm = '' ) {
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwmsg_admin&do=' . $do . '&thread=' . (int) $tid ), 'wbwmsg_admin_' . (int) $tid ) ) . '"' . ( $confirm ? ' onclick="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}

	private static function person( $uid ) {
		$u = get_userdata( $uid );
		return $u ? '<a href="' . esc_url( get_edit_user_link( $uid ) ) . '">' . esc_html( WBWMSG_Core::name( $uid ) ) . '</a>' : esc_html__( 'Deleted account', 'wbw-messaging' );
	}

	public static function list_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tid = isset( $_GET['thread'] ) ? absint( $_GET['thread'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="wrap wbwre-admin">';
		self::hero( __( 'Messages', 'wbw-messaging' ), __( 'Every conversation between visitors and your agents or owners. Check reported ones and close or delete them.', 'wbw-messaging' ) );
		if ( $tid && ( $t = WBWMSG_Store::thread( $tid ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			self::view( $t );
			echo '</div>';
			return;
		}
		$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		$c      = WBWMSG_Store::counts();
		list( $rows, $total ) = WBWMSG_Store::all_threads( array( 'status' => $status, 'search' => $search, 'page' => $paged ) );
		if ( isset( $_GET['done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'The conversation was deleted.', 'wbw-messaging' ) . '</p></div>';
		}
		echo '<div class="wbwmsg-stats">';
		foreach ( array( 'all' => __( 'Conversations', 'wbw-messaging' ), 'open' => __( 'Open', 'wbw-messaging' ), 'reported' => __( 'Reported', 'wbw-messaging' ), 'messages' => __( 'Messages sent', 'wbw-messaging' ) ) as $k => $l ) {
			echo '<div' . ( 'reported' === $k && $c[ $k ] ? ' class="is-warn"' : '' ) . '><strong>' . esc_html( number_format_i18n( $c[ $k ] ) ) . '</strong><span>' . esc_html( $l ) . '</span></div>';
		}
		echo '</div><ul class="subsubsub">';
		$links = array( '' => array( __( 'All', 'wbw-messaging' ), $c['all'] ), 'open' => array( __( 'Open', 'wbw-messaging' ), $c['open'] ), 'closed' => array( __( 'Closed', 'wbw-messaging' ), $c['closed'] ), 'reported' => array( __( 'Reported', 'wbw-messaging' ), $c['reported'] ) );
		$i     = 0;
		foreach ( $links as $k => $l ) {
			echo '<li>' . ( $i++ ? ' | ' : '' ) . '<a href="' . esc_url( self::url( self::PAGE, $k ? array( 'status' => $k ) : array() ) ) . '"' . ( $status === $k ? ' class="current"' : '' ) . '>' . esc_html( $l[0] ) . ' <span class="count">(' . (int) $l[1] . ')</span></a></li>';
		}
		echo '</ul><form method="get" class="search-box" style="margin:8px 0"><input type="hidden" name="post_type" value="wbw_property"><input type="hidden" name="page" value="' . esc_attr( self::PAGE ) . '"><input type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Search conversations', 'wbw-messaging' ) . '"> <button class="button">' . esc_html__( 'Search', 'wbw-messaging' ) . '</button></form>';
		echo '<table class="widefat striped wbwmsg-table"><thead><tr><th>' . esc_html__( 'Property / subject', 'wbw-messaging' ) . '</th><th>' . esc_html__( 'From', 'wbw-messaging' ) . '</th><th>' . esc_html__( 'To', 'wbw-messaging' ) . '</th><th>' . esc_html__( 'Last message', 'wbw-messaging' ) . '</th><th>' . esc_html__( 'Messages', 'wbw-messaging' ) . '</th><th>' . esc_html__( 'Updated', 'wbw-messaging' ) . '</th></tr></thead><tbody>';
		if ( ! $rows ) {
			echo '<tr><td colspan="6">' . esc_html__( 'No conversations yet. They appear here when visitors click "Message the agent" on a property.', 'wbw-messaging' ) . '</td></tr>';
		}
		foreach ( $rows as $t ) {
			$flags = ( $t['reported'] ? ' <span class="wbwmsg-flag">' . esc_html__( 'Reported', 'wbw-messaging' ) . '</span>' : '' ) . ( 'open' !== $t['status'] ? ' <span class="wbwmsg-flag is-grey">' . esc_html__( 'Closed', 'wbw-messaging' ) . '</span>' : '' );
			echo '<tr><td><strong><a href="' . esc_url( self::url( self::PAGE, array( 'thread' => (int) $t['id'] ) ) ) . '">' . esc_html( $t['subject'] ) . '</a></strong>' . $flags . '</td><td>' . self::person( (int) $t['buyer_id'] ) . '</td><td>' . self::person( (int) $t['owner_id'] ) . ( $t['agent_id'] && get_the_title( $t['agent_id'] ) !== WBWMSG_Core::name( (int) $t['owner_id'] ) ? '<br><small>' . esc_html( get_the_title( $t['agent_id'] ) ) . '</small>' : '' ) . '</td><td>' . esc_html( wp_trim_words( $t['last_text'], 12 ) ) . '</td><td>' . (int) WBWMSG_Store::message_count( $t['id'] ) . '</td><td>' . esc_html( WBWMSG_Front::time( $t['updated'] ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table>';
		$pages = (int) ceil( $total / 20 );
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">' . paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => $pages ) ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<p><a href="' . esc_url( self::url( self::SETTINGS ) ) . '">' . esc_html__( 'Message settings →', 'wbw-messaging' ) . '</a></p></div>';
	}

	private static function view( $t ) {
		echo '<p><a href="' . esc_url( self::url() ) . '">← ' . esc_html__( 'All conversations', 'wbw-messaging' ) . '</a></p>';
		echo '<div class="wbwmsg-admin-view"><div class="wbwmsg-admin-head"><h2>' . esc_html( $t['subject'] ) . '</h2><p>' . self::person( (int) $t['buyer_id'] ) . ' → ' . self::person( (int) $t['owner_id'] ) . ( $t['property_id'] ? ' · <a href="' . esc_url( get_permalink( $t['property_id'] ) ) . '" target="_blank">' . esc_html__( 'View property', 'wbw-messaging' ) . '</a>' : '' ) . '</p><p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo 'open' === $t['status'] ? self::action( $t['id'], 'close', __( 'Close conversation', 'wbw-messaging' ) ) : self::action( $t['id'], 'open', __( 'Open again', 'wbw-messaging' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo $t['reported'] ? ' ' . self::action( $t['id'], 'clear', __( 'Mark report as checked', 'wbw-messaging' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput
		echo ' ' . self::action( $t['id'], 'delete', __( 'Delete', 'wbw-messaging' ), 'button button-link-delete', __( 'Delete this conversation and its files for good?', 'wbw-messaging' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</p></div><div class="wbwmsg wbwmsg-admin-msgs"><div class="wbwmsg-msgs">';
		foreach ( WBWMSG_Store::messages( $t['id'] ) as $m ) {
			echo '<div class="wbwmsg-from">' . esc_html( WBWMSG_Core::name( $m['sender_id'] ) ) . '</div>' . WBWMSG_Front::bubble( $m, (int) $t['owner_id'] ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div></div></div>';
	}

	/* ------------------------------------------------------------ settings */

	public static function register() {
		register_setting( 'wbwmsg_group', WBWMSG_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$d   = WBWMSG_Core::defaults();
		$c   = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$int = static function ( $k, $min, $max ) use ( $in, $d ) {
			return isset( $in[ $k ] ) ? min( $max, max( $min, (int) $in[ $k ] ) ) : $d[ $k ];
		};
		$txt = static function ( $k ) use ( $in, $d ) {
			$v = sanitize_text_field( (string) ( $in[ $k ] ?? '' ) );
			return '' !== $v ? $v : $d[ $k ];
		};
		return array(
			'inbox_page'   => absint( $in['inbox_page'] ?? 0 ),
			'button'       => $txt( 'button' ),
			'prefill'      => sanitize_textarea_field( (string) ( $in['prefill'] ?? '' ) ),
			'on_property'  => empty( $in['on_property'] ) ? 0 : 1,
			'to'           => in_array( $in['to'] ?? '', array( 'agent', 'admin' ), true ) ? $in['to'] : 'agent',
			'files'        => empty( $in['files'] ) ? 0 : 1,
			'max_mb'       => $int( 'max_mb', 1, max( 1, (int) floor( wp_max_upload_size() / MB_IN_BYTES ) ) ),
			'email'        => empty( $in['email'] ) ? 0 : 1,
			'email_gap'    => $int( 'email_gap', 0, 1440 ),
			'lead'         => empty( $in['lead'] ) ? 0 : 1,
			'poll'         => $int( 'poll', 5, 300 ),
			'per_10min'    => $int( 'per_10min', 3, 500 ),
			'new_per_day'  => $int( 'new_per_day', 1, 500 ),
			'hide_contact' => empty( $in['hide_contact'] ) ? 0 : 1,
			'accent'       => $c ? $c : $d['accent'],
		);
	}

	public static function make_page() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwmsg_make_page' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-messaging' ) );
		}
		$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => __( 'Messages', 'wbw-messaging' ), 'post_name' => 'messages', 'post_content' => '<!-- wp:wbw/messages /-->' ) );
		if ( $id && ! is_wp_error( $id ) ) {
			$o               = WBWMSG_Core::options();
			$o['inbox_page'] = (int) $id;
			update_option( WBWMSG_Core::OPTION, $o );
		}
		wp_safe_redirect( self::url( self::SETTINGS ) );
		exit;
	}

	public static function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o  = WBWMSG_Core::options();
		$n  = WBWMSG_Core::OPTION;
		$ua = class_exists( 'WBWUA_Core' ) && function_exists( 'wbwua_licensed' ) && wbwua_licensed() && WBWUA_Core::page_url();
		echo '<div class="wrap wbwre-admin">';
		self::hero( __( 'WBW Real Estate Messaging', 'wbw-messaging' ), __( 'Private conversations between home seekers and your agents or owners, right on your website.', 'wbw-messaging' ) );
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#inbox" class="is-active"><?php esc_html_e( 'Inbox', 'wbw-messaging' ); ?></a>
			<a href="#button"><?php esc_html_e( 'Button', 'wbw-messaging' ); ?></a>
			<a href="#safety"><?php esc_html_e( 'Emails and safety', 'wbw-messaging' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-messaging' ); ?></a>
		</nav>
		<div class="wbwre-form"><form method="post" action="options.php">
			<?php settings_fields( 'wbwmsg_group' ); ?>
			<input type="hidden" name="<?php echo esc_attr( $n ); ?>[inbox_page]" value="<?php echo (int) $o['inbox_page']; ?>">
			<section class="wbwre-panel is-active" data-panel="inbox"><table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Inbox page', 'wbw-messaging' ); ?></th><td>
					<?php if ( $ua ) : ?>
						<p><?php esc_html_e( 'Members read their messages in My Account → Messages (WBW Real Estate User Accounts). Nothing else to set up.', 'wbw-messaging' ); ?> <a href="<?php echo esc_url( WBWUA_Core::page_url( 'messages' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open it', 'wbw-messaging' ); ?></a></p>
					<?php elseif ( WBWMSG_Core::inbox_url() ) : ?>
						<a class="button" href="<?php echo esc_url( WBWMSG_Core::inbox_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View page', 'wbw-messaging' ); ?></a>
					<?php else : ?>
						<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwmsg_make_page' ), 'wbwmsg_make_page' ) ); ?>"><?php esc_html_e( 'Create it for me', 'wbw-messaging' ); ?></a>
						<p class="description"><?php esc_html_e( 'A "Messages" page with the "WBW Messages" block or [wbw_messages]. With WBW Real Estate User Accounts, My Account is used instead.', 'wbw-messaging' ); ?></p>
					<?php endif; ?>
				</td></tr>
				<tr><th><?php esc_html_e( 'Messages go to', 'wbw-messaging' ); ?></th><td>
					<label style="display:block;margin-bottom:6px"><input type="radio" name="<?php echo esc_attr( $n ); ?>[to]" value="agent" <?php checked( $o['to'], 'agent' ); ?>> <?php esc_html_e( 'The property\'s agent (their account), else the person who listed it, else you', 'wbw-messaging' ); ?></label>
					<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[to]" value="admin" <?php checked( $o['to'], 'admin' ); ?>> <?php esc_html_e( 'Always me (the first administrator)', 'wbw-messaging' ); ?></label>
					<p class="description"><?php esc_html_e( 'An agent gets messages when their agent profile is linked to a user account (Agents → edit → "WordPress user").', 'wbw-messaging' ); ?></p>
				</td></tr>
				<tr><th><?php esc_html_e( 'Files', 'wbw-messaging' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[files]" value="1" <?php checked( $o['files'], 1 ); ?>> <?php esc_html_e( 'Allow photos (JPG, PNG, WebP) and PDF files', 'wbw-messaging' ); ?></label><br><label><?php esc_html_e( 'Largest file', 'wbw-messaging' ); ?> <input type="number" min="1" max="100" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_mb]" value="<?php echo (int) $o['max_mb']; ?>"> MB</label><p class="description"><?php esc_html_e( 'Files are private: only the two people in the conversation (and you) can open them.', 'wbw-messaging' ); ?></p></td></tr>
				<tr><th><label for="wbwmsg_poll"><?php esc_html_e( 'Check for new messages every', 'wbw-messaging' ); ?></label></th><td><input id="wbwmsg_poll" type="number" min="5" max="300" class="small-text" name="<?php echo esc_attr( $n ); ?>[poll]" value="<?php echo (int) $o['poll']; ?>"> <?php esc_html_e( 'seconds while the inbox is open', 'wbw-messaging' ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Accent colour', 'wbw-messaging' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
			</table></section>
			<section class="wbwre-panel" data-panel="button"><table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Property pages', 'wbw-messaging' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[on_property]" value="1" <?php checked( $o['on_property'], 1 ); ?>> <?php esc_html_e( 'Show the button on every property page', 'wbw-messaging' ); ?></label><p class="description"><?php esc_html_e( 'With WBW Property Details Pro it sits with the agent\'s buttons. It is hidden on sold or rented properties and on a member\'s own listings.', 'wbw-messaging' ); ?></p></td></tr>
				<tr><th><label for="wbwmsg_btn"><?php esc_html_e( 'Button text', 'wbw-messaging' ); ?></label></th><td><input id="wbwmsg_btn" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[button]" value="<?php echo esc_attr( $o['button'] ); ?>"></td></tr>
				<tr><th><label for="wbwmsg_pre"><?php esc_html_e( 'First message, ready to send', 'wbw-messaging' ); ?></label></th><td><textarea id="wbwmsg_pre" class="large-text" rows="3" name="<?php echo esc_attr( $n ); ?>[prefill]"><?php echo esc_textarea( $o['prefill'] ); ?></textarea><p class="description"><?php esc_html_e( '{title} = property title, {code} = property ID. Visitors can change it before sending.', 'wbw-messaging' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Leads', 'wbw-messaging' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[lead]" value="1" <?php checked( $o['lead'], 1 ); ?>> <?php esc_html_e( 'A new conversation also becomes a lead in Inquiries (WBW Property Inquiry Manager)', 'wbw-messaging' ); ?></label></td></tr>
			</table></section>
			<section class="wbwre-panel" data-panel="safety"><table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Email alerts', 'wbw-messaging' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[email]" value="1" <?php checked( $o['email'], 1 ); ?>> <?php esc_html_e( 'Email people when they get a new message', 'wbw-messaging' ); ?></label><br><label><?php esc_html_e( 'At most one email per conversation every', 'wbw-messaging' ); ?> <input type="number" min="0" max="1440" class="small-text" name="<?php echo esc_attr( $n ); ?>[email_gap]" value="<?php echo (int) $o['email_gap']; ?>"> <?php esc_html_e( 'minutes', 'wbw-messaging' ); ?></label><p class="description"><?php esc_html_e( 'So a quick back-and-forth chat does not send ten emails.', 'wbw-messaging' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Limits per person', 'wbw-messaging' ); ?></th><td><label><input type="number" min="3" max="500" class="small-text" name="<?php echo esc_attr( $n ); ?>[per_10min]" value="<?php echo (int) $o['per_10min']; ?>"> <?php esc_html_e( 'messages in 10 minutes', 'wbw-messaging' ); ?></label><br><label><input type="number" min="1" max="500" class="small-text" name="<?php echo esc_attr( $n ); ?>[new_per_day]" value="<?php echo (int) $o['new_per_day']; ?>"> <?php esc_html_e( 'new conversations a day', 'wbw-messaging' ); ?></label><p class="description"><?php esc_html_e( 'Stops spam. Administrators have no limit.', 'wbw-messaging' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Keep deals on your site', 'wbw-messaging' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[hide_contact]" value="1" <?php checked( $o['hide_contact'], 1 ); ?>> <?php esc_html_e( 'Hide phone numbers and email addresses that members type in messages', 'wbw-messaging' ); ?></label><p class="description"><?php esc_html_e( 'Your staff (Authors and up) are not affected.', 'wbw-messaging' ); ?></p></td></tr>
			</table></section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-messaging' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Visitors need an account', 'wbw-messaging' ); ?></h4><p><?php esc_html_e( 'Turn on sign-ups (best with WBW Real Estate User Accounts). Guests who click the button are asked to log in first, then come back.', 'wbw-messaging' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Link agents', 'wbw-messaging' ); ?></h4><p><?php esc_html_e( 'Agents → edit an agent → choose their WordPress user. Their properties\' messages then go to them.', 'wbw-messaging' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'The button appears', 'wbw-messaging' ); ?></h4><p><?php esc_html_e( '"Message the agent" shows on every property page. Visitors write, press Send and the agent gets an email.', 'wbw-messaging' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Reply in the inbox', 'wbw-messaging' ); ?></h4><p><?php esc_html_e( 'Both sides chat in My Account → Messages (or your Messages page), with photos and PDFs.', 'wbw-messaging' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Features', 'wbw-messaging' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'One conversation per property and person, with the property shown on top', 'wbw-messaging' ); ?></li>
				<li><?php esc_html_e( 'New messages appear without reloading the page', 'wbw-messaging' ); ?></li>
				<li><?php esc_html_e( 'Unread counts in the inbox, in My Account and on the header account link', 'wbw-messaging' ); ?></li>
				<li><?php esc_html_e( 'Private photo and PDF attachments', 'wbw-messaging' ); ?></li>
				<li><?php esc_html_e( 'Email alerts without flooding, with a "Read and reply" button', 'wbw-messaging' ); ?></li>
				<li><?php esc_html_e( 'Members can report a conversation; you see reports in Properties → Messages', 'wbw-messaging' ); ?></li>
				<li><?php esc_html_e( 'Agents and owners can close a conversation; anybody can move one out of their inbox', 'wbw-messaging' ); ?></li>
				<li><?php esc_html_e( 'Works on phones: list and chat on separate screens', 'wbw-messaging' ); ?></li>
				<li><?php esc_html_e( 'Personal data export and erase tools of WordPress include messages', 'wbw-messaging' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Shortcodes and blocks', 'wbw-messaging' ); ?></h3>
			<div class="wbwre-sc">[wbw_messages]
[wbw_message_button]
[wbw_message_button property="123" label="Ask the owner"]</div>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode / block', 'wbw-messaging' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-messaging' ); ?></th></tr>
				<tr><td><code>[wbw_messages]</code> · WBW Messages</td><td><?php esc_html_e( 'The inbox: conversations on the left, the chat on the right.', 'wbw-messaging' ); ?></td></tr>
				<tr><td><code>[wbw_message_button]</code> · WBW Message Button</td><td><?php esc_html_e( 'The "Message the agent" button. On a property page it needs no ID; elsewhere add property="ID".', 'wbw-messaging' ); ?></td></tr>
			</table>
			<p><a href="https://webbuilderwordpress.com/wbw-messaging-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-messaging' ); ?></a></p>
		</div>
		<?php
	}
}
