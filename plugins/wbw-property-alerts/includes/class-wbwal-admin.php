<?php
/**
 * Properties → Property Alerts: the list of saved searches, settings, an email preview and How to Use.
 *
 * @package WBWPropertyAlerts
 */

defined( 'ABSPATH' ) || exit;

class WBWAL_Admin {

	const PAGE = 'wbwal';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 29 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwal_admin', array( __CLASS__, 'action' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWAL_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $args = array(), $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return add_query_arg( $args, admin_url( $base . self::PAGE ) ) . ( $tab ? '#' . $tab : '' );
	}

	public static function menu() {
		$title = __( 'WBW Property Alerts', 'wbw-property-alerts' );
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', $title, __( 'Property Alerts', 'wbw-property-alerts' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $title, __( 'Property Alerts', 'wbw-property-alerts' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( array(), 'settings' ) ) . '">' . esc_html__( 'Settings', 'wbw-property-alerts' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWAL_URL . 'assets/wbwre-admin.css', array(), WBWAL_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWAL_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWAL_VERSION, true );
		wp_add_inline_style( 'wbwre-admin', '.wbwal-stat{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;margin:12px 0 18px}.wbwal-stat div{padding:14px;border:1px solid #dcdcde;border-radius:12px;background:#fff}.wbwal-stat strong{display:block;font-size:24px}.wbwal-st{display:inline-block;padding:2px 8px;border-radius:99px;font-size:12px;font-weight:600}.wbwal-st.on{background:#dcfce7;color:#166534}.wbwal-st.off{background:#f0f0f1;color:#50575e}.wbwal-st.wait{background:#fef3c7;color:#92400e}.wbwal-preview{width:100%;max-width:700px;height:760px;border:1px solid #dcdcde;border-radius:12px;background:#f1f5f9}.wbwal-filters{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:8px 0}' );
	}

	public static function register() {
		register_setting( 'wbwal_group', WBWAL_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in    = is_array( $in ) ? $in : array();
		$d     = WBWAL_Core::defaults();
		$freqs = array_values( array_intersect( array_keys( WBWAL_Core::frequencies() ), (array) ( $in['frequencies'] ?? array() ) ) );
		$freqs = $freqs ? $freqs : array( 'daily' );
		$c     = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$text  = static function ( $k ) use ( $in, $d ) {
			$v = sanitize_text_field( (string) ( $in[ $k ] ?? '' ) );
			return '' === $v ? $d[ $k ] : $v;
		};
		return array(
			'manage_page'   => absint( $in['manage_page'] ?? 0 ),
			'button'        => $text( 'button' ),
			'auto_button'   => empty( $in['auto_button'] ) ? 0 : 1,
			'frequencies'   => $freqs,
			'default_freq'  => in_array( $in['default_freq'] ?? '', $freqs, true ) ? $in['default_freq'] : $freqs[0],
			'send_hour'     => min( 23, max( 0, (int) ( $in['send_hour'] ?? 8 ) ) ),
			'weekly_day'    => min( 6, max( 0, (int) ( $in['weekly_day'] ?? 1 ) ) ),
			'guests'        => empty( $in['guests'] ) ? 0 : 1,
			'max_per_user'  => min( 50, max( 1, (int) ( $in['max_per_user'] ?? 10 ) ) ),
			'max_cards'     => min( 20, max( 1, (int) ( $in['max_cards'] ?? 8 ) ) ),
			'fav_alerts'    => empty( $in['fav_alerts'] ) ? 0 : 1,
			'drop_min'      => min( 50, max( 0, (float) ( $in['drop_min'] ?? 1 ) ) ),
			'closed_alerts' => empty( $in['closed_alerts'] ) ? 0 : 1,
			'subject'       => $text( 'subject' ),
			'intro'         => $text( 'intro' ),
			'accent'        => $c ? $c : $d['accent'],
			'from_name'     => sanitize_text_field( (string) ( $in['from_name'] ?? '' ) ),
		);
	}

	public static function action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-alerts' ) );
		}
		check_admin_referer( 'wbwal_admin' );
		$do  = isset( $_REQUEST['do'] ) ? sanitize_key( $_REQUEST['do'] ) : '';
		$id  = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;
		$msg = 'done';
		$tab = 'alerts';
		if ( 'make_page' === $do ) {
			WBWAL_Front::make_page();
			$tab = 'settings';
		} elseif ( 'test' === $do ) {
			$me  = wp_get_current_user();
			$ids = get_posts( array( 'post_type' => 'wbw_property', 'post_status' => 'publish', 'numberposts' => 3, 'fields' => 'ids' ) );
			$s   = self::sample();
			$s['email'] = $me->user_email;
			$msg = $ids && WBWAL_Mail::send( $me->user_email, WBWAL_Mail::subject( $s, count( $ids ) ), WBWAL_Mail::matches_html( $s, $ids, count( $ids ) ) ) ? 'test' : 'testfail';
			$tab = 'preview';
		} elseif ( 'run' === $do ) {
			WBWAL_Core::tick();
			$msg = 'ran';
		} elseif ( $id && ( $s = WBWAL_Store::get( $id ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			if ( 'delete' === $do ) {
				WBWAL_Store::delete( $id );
			} elseif ( 'pause' === $do || 'resume' === $do ) {
				WBWAL_Store::update( $id, array( 'active' => 'resume' === $do ? 1 : 0 ) );
			} elseif ( 'confirm' === $do ) {
				WBWAL_Store::update( $id, array( 'confirmed' => 1 ) );
			} elseif ( 'send' === $do ) {
				// Send what is new since the last check now (or the newest matches, for a first test).
				$msg = WBWAL_Core::run_one( $s ) ? 'sent' : 'nothing';
			}
		}
		wp_safe_redirect( self::url( array( 'wbwal_msg' => $msg ), $tab ) );
		exit;
	}

	private static function act( $do, $id = 0, $label = '', $class = 'button button-small' ) {
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwal_admin&do=' . $do . '&id=' . (int) $id ), 'wbwal_admin' ) ) . '"' . ( 'delete' === $do ? ' onclick="return confirm(\'' . esc_js( __( 'Delete this alert?', 'wbw-property-alerts' ) ) . '\')"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}

	/** A pretend alert for the preview and the test email. */
	private static function sample() {
		$f = array();
		$t = get_terms( array( 'taxonomy' => 'wbw_property_type', 'number' => 1, 'hide_empty' => true ) );
		if ( $t && ! is_wp_error( $t ) ) {
			$f['type'] = $t[0]->slug;
		}
		return array( 'id' => 0, 'user_id' => 0, 'email' => '', 'name' => WBWAL_Core::describe( $f ), 'filters' => $f, 'frequency' => WBWAL_Core::options()['default_freq'], 'token' => str_repeat( '0', 32 ), 'page_url' => '' );
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o   = WBWAL_Core::options();
		$n   = WBWAL_Core::OPTION;
		$msg = isset( $_GET['wbwal_msg'] ) ? sanitize_key( $_GET['wbwal_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Property Alerts', 'wbw-property-alerts' ), __( 'Visitors save a search and get new matching homes by email. Price-drop and "sold" emails for saved homes.', 'wbw-property-alerts' ), WBWAL_VERSION, WBWAL_SLUG, wbwal_licensed() );
		} else {
			echo '<h1>' . esc_html__( 'WBW Property Alerts', 'wbw-property-alerts' ) . '</h1>';
		}
		$notes = array(
			'done'     => __( 'Done.', 'wbw-property-alerts' ),
			'ran'      => __( 'The check ran: all due alert emails were sent.', 'wbw-property-alerts' ),
			'sent'     => __( 'Email sent with the new homes.', 'wbw-property-alerts' ),
			'nothing'  => __( 'Nothing new for this alert since the last email, so nothing was sent.', 'wbw-property-alerts' ),
			'test'     => __( 'Test email sent to you.', 'wbw-property-alerts' ),
			'testfail' => __( 'The test email could not be sent. Add a property first, and check that your site can send email.', 'wbw-property-alerts' ),
		);
		if ( isset( $notes[ $msg ] ) ) {
			echo '<div class="notice notice-' . ( 'testfail' === $msg ? 'error' : 'success' ) . ' is-dismissible"><p>' . esc_html( $notes[ $msg ] ) . '</p></div>';
		}
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#alerts" class="is-active"><?php esc_html_e( 'Alerts', 'wbw-property-alerts' ); ?></a>
			<a href="#settings"><?php esc_html_e( 'Settings', 'wbw-property-alerts' ); ?></a>
			<a href="#preview"><?php esc_html_e( 'Email preview', 'wbw-property-alerts' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-alerts' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<section class="wbwre-panel is-active" data-panel="alerts"><?php self::alerts(); ?></section>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwal_group' ); ?>
			<section class="wbwre-panel" data-panel="settings"><table class="form-table" role="presentation">
				<tr><th><label for="wbwal_mp"><?php esc_html_e( '"My alerts" page', 'wbw-property-alerts' ); ?></label></th><td>
					<?php wp_dropdown_pages( array( 'name' => esc_attr( $n ) . '[manage_page]', 'id' => 'wbwal_mp', 'selected' => (int) $o['manage_page'], 'show_option_none' => esc_html__( '— None —', 'wbw-property-alerts' ), 'option_none_value' => 0 ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php echo $o['manage_page'] ? ' <a href="' . esc_url( get_permalink( (int) $o['manage_page'] ) ) . '" target="_blank">' . esc_html__( 'View', 'wbw-property-alerts' ) . '</a>' : ' ' . self::act( 'make_page', 0, __( 'Create the page for me', 'wbw-property-alerts' ), 'button' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<p class="description"><?php esc_html_e( 'Where visitors see, pause and delete their alerts. Links in every email open it. With WBW User Accounts, members also find an "Alerts" tab in My Account.', 'wbw-property-alerts' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( '"Save this search" button', 'wbw-property-alerts' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[auto_button]" value="1" <?php checked( $o['auto_button'], 1 ); ?>> <?php esc_html_e( 'Show it above the results of WBW Property Search, next to "Sort by"', 'wbw-property-alerts' ); ?></label><p><input type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[button]" value="<?php echo esc_attr( $o['button'] ); ?>" aria-label="<?php esc_attr_e( 'Button text', 'wbw-property-alerts' ); ?>"></p></td></tr>
				<tr><th><?php esc_html_e( 'How often visitors can choose', 'wbw-property-alerts' ); ?></th><td>
					<?php foreach ( WBWAL_Core::frequencies() as $k => $l ) : ?>
						<label style="margin-right:14px"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[frequencies][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $o['frequencies'], true ) ); ?>> <?php echo esc_html( $l ); ?></label>
					<?php endforeach; ?>
					<p><label><?php esc_html_e( 'Ticked at first:', 'wbw-property-alerts' ); ?> <select name="<?php echo esc_attr( $n ); ?>[default_freq]"><?php foreach ( WBWAL_Core::frequencies() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $o['default_freq'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label></p>
					<p class="description"><?php esc_html_e( '"Right away" alerts are checked every hour, and a few minutes after you publish a property.', 'wbw-property-alerts' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Sending time', 'wbw-property-alerts' ); ?></th><td><label><?php esc_html_e( 'Daily and weekly emails at', 'wbw-property-alerts' ); ?> <select name="<?php echo esc_attr( $n ); ?>[send_hour]"><?php for ( $h = 0; $h < 24; $h++ ) : ?><option value="<?php echo (int) $h; ?>" <?php selected( (int) $o['send_hour'], $h ); ?>><?php echo esc_html( wp_date( get_option( 'time_format' ), mktime( $h, 0, 0 ), new DateTimeZone( 'UTC' ) ) ); ?></option><?php endfor; ?></select></label> &nbsp; <label><?php esc_html_e( 'Weekly on', 'wbw-property-alerts' ); ?> <select name="<?php echo esc_attr( $n ); ?>[weekly_day]"><?php for ( $d = 0; $d < 7; $d++ ) : ?><option value="<?php echo (int) $d; ?>" <?php selected( (int) $o['weekly_day'], $d ); ?>><?php echo esc_html( $GLOBALS['wp_locale']->get_weekday( $d ) ); ?></option><?php endfor; ?></select></label><p class="description"><?php esc_html_e( 'Your site\'s time zone (Settings → General).', 'wbw-property-alerts' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Visitors without an account', 'wbw-property-alerts' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[guests]" value="1" <?php checked( $o['guests'], 1 ); ?>> <?php esc_html_e( 'Can save searches with their email (they confirm it with a link first)', 'wbw-property-alerts' ); ?></label></td></tr>
				<tr><th><?php esc_html_e( 'Limits', 'wbw-property-alerts' ); ?></th><td><label><?php esc_html_e( 'Alerts per person', 'wbw-property-alerts' ); ?> <input type="number" min="1" max="50" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_per_user]" value="<?php echo (int) $o['max_per_user']; ?>"></label> &nbsp; <label><?php esc_html_e( 'Homes shown in one email', 'wbw-property-alerts' ); ?> <input type="number" min="1" max="20" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_cards]" value="<?php echo (int) $o['max_cards']; ?>"></label></td></tr>
				<tr><th><?php esc_html_e( 'Saved homes', 'wbw-property-alerts' ); ?></th><td>
					<label style="display:block;margin-bottom:6px"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[fav_alerts]" value="1" <?php checked( $o['fav_alerts'], 1 ); ?>> <?php esc_html_e( 'Email people when a home they saved gets cheaper', 'wbw-property-alerts' ); ?></label>
					<label style="display:block;margin-bottom:6px"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[closed_alerts]" value="1" <?php checked( $o['closed_alerts'], 1 ); ?>> <?php esc_html_e( '…and when it is sold, rented or taken off the site', 'wbw-property-alerts' ); ?></label>
					<label><?php esc_html_e( 'Only for price drops of at least', 'wbw-property-alerts' ); ?> <input type="number" min="0" max="50" step="0.5" class="small-text" name="<?php echo esc_attr( $n ); ?>[drop_min]" value="<?php echo esc_attr( $o['drop_min'] ); ?>"> %</label>
					<p class="description"><?php esc_html_e( 'Needs WBW Property Favorites (the heart button). Each person can switch these emails off.', 'wbw-property-alerts' ); ?></p></td></tr>
				<tr><th><label for="wbwal_sub"><?php esc_html_e( 'Email subject', 'wbw-property-alerts' ); ?></label></th><td><input id="wbwal_sub" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[subject]" value="<?php echo esc_attr( $o['subject'] ); ?>"><p class="description"><?php esc_html_e( '{count} = number of new homes, {search} = name of the alert, {site} = site name.', 'wbw-property-alerts' ); ?></p></td></tr>
				<tr><th><label for="wbwal_in"><?php esc_html_e( 'First line of the email', 'wbw-property-alerts' ); ?></label></th><td><input id="wbwal_in" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[intro]" value="<?php echo esc_attr( $o['intro'] ); ?>"></td></tr>
				<tr><th><label for="wbwal_from"><?php esc_html_e( 'Sender name', 'wbw-property-alerts' ); ?></label></th><td><input id="wbwal_from" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[from_name]" value="<?php echo esc_attr( $o['from_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></td></tr>
				<tr><th><?php esc_html_e( 'Colour', 'wbw-property-alerts' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
			</table></section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-property-alerts' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="preview"><?php self::preview(); ?></section>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function alerts() {
		$c    = WBWAL_Store::counts();
		$next = wp_next_scheduled( WBWAL_Core::HOOK );
		echo '<div class="wbwal-stat"><div><strong>' . (int) $c['live'] . '</strong>' . esc_html__( 'Alerts on', 'wbw-property-alerts' ) . '</div><div><strong>' . (int) $c['pending'] . '</strong>' . esc_html__( 'Waiting for email confirmation', 'wbw-property-alerts' ) . '</div><div><strong>' . (int) $c['people'] . '</strong>' . esc_html__( 'People', 'wbw-property-alerts' ) . '</div><div><strong>' . (int) get_option( 'wbwal_sent', 0 ) . '</strong>' . esc_html__( 'Emails sent', 'wbw-property-alerts' ) . '</div></div>';
		/* translators: %s: time */
		echo '<p>' . ( $next ? esc_html( sprintf( __( 'Next check: %s.', 'wbw-property-alerts' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next ) ) ) . ' ' : '' ) . self::act( 'run', 0, __( 'Check and send now', 'wbw-property-alerts' ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		$args = array(
			's'         => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'frequency' => isset( $_GET['freq'] ) ? sanitize_key( $_GET['freq'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'state'     => isset( $_GET['state'] ) ? sanitize_key( $_GET['state'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'paged'     => isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1, // phpcs:ignore WordPress.Security.NonceVerification
		);
		$fr = WBWAL_Core::frequencies();
		echo '<form method="get" class="wbwal-filters">';
		foreach ( array( 'post_type' => post_type_exists( 'wbw_property' ) ? 'wbw_property' : '', 'page' => self::PAGE ) as $k => $v ) {
			echo $v ? '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">' : ''; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<input type="search" name="s" value="' . esc_attr( $args['s'] ) . '" placeholder="' . esc_attr__( 'Email or name', 'wbw-property-alerts' ) . '"><select name="freq"><option value="">' . esc_html__( 'Any frequency', 'wbw-property-alerts' ) . '</option>';
		foreach ( $fr as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $args['frequency'], $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select><select name="state"><option value="">' . esc_html__( 'Any status', 'wbw-property-alerts' ) . '</option>';
		foreach ( array( 'on' => __( 'On', 'wbw-property-alerts' ), 'paused' => __( 'Paused', 'wbw-property-alerts' ), 'pending' => __( 'Not confirmed', 'wbw-property-alerts' ) ) as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $args['state'], $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select><button class="button">' . esc_html__( 'Filter', 'wbw-property-alerts' ) . '</button></form>';
		list( $rows, $total, $pages ) = WBWAL_Store::query( $args );
		$rows                         = WBWAL_Front::visible( $rows );
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No saved searches yet. When visitors click "Save this search" on your property search page, they appear here.', 'wbw-property-alerts' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Person', 'wbw-property-alerts' ) . '</th><th>' . esc_html__( 'Alert', 'wbw-property-alerts' ) . '</th><th>' . esc_html__( 'How often', 'wbw-property-alerts' ) . '</th><th>' . esc_html__( 'Status', 'wbw-property-alerts' ) . '</th><th>' . esc_html__( 'Emails', 'wbw-property-alerts' ) . '</th><th>' . esc_html__( 'Created', 'wbw-property-alerts' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $s ) {
			$st  = ! $s['confirmed'] ? array( 'wait', __( 'Not confirmed', 'wbw-property-alerts' ) ) : ( $s['active'] ? array( 'on', __( 'On', 'wbw-property-alerts' ) ) : array( 'off', __( 'Paused', 'wbw-property-alerts' ) ) );
			$who = $s['user_id'] && get_userdata( $s['user_id'] ) ? '<a href="' . esc_url( get_edit_user_link( $s['user_id'] ) ) . '">' . esc_html( get_userdata( $s['user_id'] )->display_name ) . '</a><br>' : '';
			echo '<tr><td>' . $who . esc_html( $s['email'] ) . '</td><td><strong>' . esc_html( $s['name'] ) . '</strong><br><small>' . esc_html( WBWAL_Core::describe( $s['filters'] ) ) . '</small> <a href="' . esc_url( WBWAL_Core::search_url( $s ) ) . '" target="_blank">' . esc_html__( 'See homes', 'wbw-property-alerts' ) . '</a></td><td>' . esc_html( $fr[ $s['frequency'] ] ?? $s['frequency'] ) . '</td><td><span class="wbwal-st ' . esc_attr( $st[0] ) . '">' . esc_html( $st[1] ) . '</span></td><td>' . (int) $s['sent_total'] . ( $s['last_sent'] ? '<br><small>' . esc_html( wp_date( get_option( 'date_format' ), strtotime( $s['last_sent'] . ' UTC' ) ) ) . '</small>' : '' ) . '</td><td>' . esc_html( wp_date( get_option( 'date_format' ), strtotime( $s['created'] . ' UTC' ) ) ) . '</td><td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo $s['confirmed'] ? self::act( $s['active'] ? 'pause' : 'resume', $s['id'], $s['active'] ? __( 'Pause', 'wbw-property-alerts' ) : __( 'Turn on', 'wbw-property-alerts' ) ) . ' ' . self::act( 'send', $s['id'], __( 'Send now', 'wbw-property-alerts' ) ) : self::act( 'confirm', $s['id'], __( 'Confirm', 'wbw-property-alerts' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo ' ' . self::act( 'delete', $s['id'], __( 'Delete', 'wbw-property-alerts' ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table>';
		if ( $pages > 1 ) {
			echo '<p>' . paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'current' => $args['paged'], 'total' => $pages ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	private static function preview() {
		$ids = get_posts( array( 'post_type' => 'wbw_property', 'post_status' => 'publish', 'numberposts' => 3, 'fields' => 'ids' ) );
		echo '<h2>' . esc_html__( 'What visitors receive', 'wbw-property-alerts' ) . '</h2>';
		if ( ! $ids ) {
			echo '<p>' . esc_html__( 'Add a property to see a preview.', 'wbw-property-alerts' ) . '</p>';
			return;
		}
		echo '<p>' . esc_html__( 'Your newest properties, as they look in an alert email. Change the subject, first line, sender name and colour in Settings.', 'wbw-property-alerts' ) . ' ' . self::act( 'test', 0, __( 'Send me a test email', 'wbw-property-alerts' ), 'button' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		$s = self::sample();
		echo '<p><strong>' . esc_html__( 'Subject:', 'wbw-property-alerts' ) . '</strong> ' . esc_html( WBWAL_Mail::subject( $s, count( $ids ) ) ) . '</p>';
		echo '<iframe class="wbwal-preview" title="' . esc_attr__( 'Email preview', 'wbw-property-alerts' ) . '" sandbox srcdoc="' . esc_attr( WBWAL_Mail::matches_html( $s, $ids, count( $ids ) ) ) . '"></iframe>';
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Nothing to set up', 'wbw-property-alerts' ); ?></h4><p><?php esc_html_e( 'The "My Property Alerts" page is made for you, and the "Save this search" button appears above your search results by itself.', 'wbw-property-alerts' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Visitors save a search', 'wbw-property-alerts' ); ?></h4><p><?php esc_html_e( 'They search, click "Save this search", pick how often and (without an account) type their email and confirm it.', 'wbw-property-alerts' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'You add homes as usual', 'wbw-property-alerts' ); ?></h4><p><?php esc_html_e( 'New matching homes go out by email right away, daily or weekly, with photo, price and a button back to your site.', 'wbw-property-alerts' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Lower a price', 'wbw-property-alerts' ); ?></h4><p><?php esc_html_e( 'Everyone who saved that home with the heart button gets a price-drop email. Sold or rented homes are reported too.', 'wbw-property-alerts' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Good to know', 'wbw-property-alerts' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Every email has "Manage my alerts", "Stop this alert" and "Stop all" links; mail apps also show their own Unsubscribe button', 'wbw-property-alerts' ); ?></li>
				<li><?php esc_html_e( 'Guests must click the link in a confirmation email first, so nobody can sign up someone else. Unconfirmed requests are deleted after 7 days', 'wbw-property-alerts' ); ?></li>
				<li><?php esc_html_e( 'Members of WBW User Accounts find their alerts in My Account → Alerts', 'wbw-property-alerts' ); ?></li>
				<li><?php esc_html_e( 'Emails are sent by WordPress. For reliable delivery use an SMTP plugin, as for any site email', 'wbw-property-alerts' ); ?></li>
				<li><?php esc_html_e( 'The checks run with WordPress cron: on very quiet sites they run when someone visits. "Check and send now" runs them at once', 'wbw-property-alerts' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Shortcodes and blocks', 'wbw-property-alerts' ); ?></h3>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-property-alerts' ); ?></th><th><?php esc_html_e( 'Block', 'wbw-property-alerts' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-property-alerts' ); ?></th></tr>
				<tr><td><code>[wbw_save_search]</code></td><td><?php esc_html_e( 'WBW Save Search Button', 'wbw-property-alerts' ); ?></td><td><?php esc_html_e( 'The "Save this search" button anywhere on the search page. label="Email me new homes" changes the text.', 'wbw-property-alerts' ); ?></td></tr>
				<tr><td><code>[wbw_property_alerts]</code></td><td><?php esc_html_e( 'WBW My Property Alerts', 'wbw-property-alerts' ); ?></td><td><?php esc_html_e( 'The visitor\'s alerts: how often, pause, delete, and the saved-homes emails switch.', 'wbw-property-alerts' ); ?></td></tr>
			</table>
			<p><a href="https://webbuilderwordpress.com/wbw-property-alerts-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-property-alerts' ); ?></a></p>
		</div>
		<?php
	}
}
