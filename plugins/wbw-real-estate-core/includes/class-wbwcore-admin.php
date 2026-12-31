<?php
/**
 * WBW Real Estate menu: Dashboard, Integrations, Design, Notifications, Roles & access,
 * System status, Developers and How to Use.
 *
 * @package WBWCore
 */

defined( 'ABSPATH' ) || exit;

class WBWCORE_Admin {

	const PAGE = 'wbw-real-estate';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 9 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwcore_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_wbwcore_test', array( __CLASS__, 'handle_test' ) );
		add_action( 'admin_post_wbwcore_clear_log', array( __CLASS__, 'handle_clear_log' ) );
		add_filter( 'user_has_cap', array( __CLASS__, 'grant_admins' ), 10, 3 );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWCORE_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'widget' ) );
	}

	/** Administrators can always open the dashboard, even before the role is set up. */
	public static function grant_admins( $allcaps, $caps, $args ) {
		if ( in_array( WBWCORE_Services::CAP, (array) $caps, true ) && ! empty( $allcaps['manage_options'] ) ) {
			$allcaps[ WBWCORE_Services::CAP ] = true;
		}
		return $allcaps;
	}

	public static function url( $tab = '', $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::PAGE ) ) . ( $tab ? '#' . $tab : '' );
	}

	public static function menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M10 1.5 1 8.2V18h6.5v-5.5h5V18H19V8.2z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
		add_menu_page( __( 'WBW Real Estate', 'wbw-real-estate-core' ), __( 'WBW Real Estate', 'wbw-real-estate-core' ), WBWCORE_Services::CAP, self::PAGE, array( __CLASS__, 'page' ), $icon, 25 );
		add_submenu_page( self::PAGE, __( 'Dashboard', 'wbw-real-estate-core' ), __( 'Dashboard', 'wbw-real-estate-core' ), WBWCORE_Services::CAP, self::PAGE, array( __CLASS__, 'page' ) );
		$links = array(
			'integrations'  => __( 'Integrations', 'wbw-real-estate-core' ),
			'design'        => __( 'Design', 'wbw-real-estate-core' ),
			'notifications' => __( 'Notifications', 'wbw-real-estate-core' ),
			'status'        => __( 'System status', 'wbw-real-estate-core' ),
		);
		foreach ( $links as $tab => $label ) {
			add_submenu_page( self::PAGE, $label, $label, 'integrations' === $tab || 'design' === $tab ? 'manage_options' : WBWCORE_Services::CAP, self::PAGE . '&tab=' . $tab, '__return_null' );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Dashboard', 'wbw-real-estate-core' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWCORE_URL . 'assets/wbwre-admin.css', array(), WBWCORE_VERSION );
		wp_enqueue_style( 'wbwcore-admin', WBWCORE_URL . 'assets/admin.css', array( 'wbwre-admin' ), WBWCORE_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWCORE_URL . 'assets/wbwre-tabs.js', array( 'jquery', 'wp-color-picker' ), WBWCORE_VERSION, true );
		wp_enqueue_script( 'wbwcore-admin', WBWCORE_URL . 'assets/admin.js', array( 'jquery' ), WBWCORE_VERSION, true );
	}

	/* ------------------------------------------------------------ dashboard widget */

	public static function widget() {
		if ( ! WBWCORE_Services::can_view() ) {
			return;
		}
		wp_add_dashboard_widget(
			'wbwcore_widget',
			__( 'WBW Real Estate', 'wbw-real-estate-core' ),
			static function () {
				$rows   = WBWCORE_Suite::status();
				$active = count( array_filter( wp_list_pluck( $rows, 'active' ) ) );
				$probs  = WBWCORE_Suite::problems( $rows );
				/* translators: 1: active, 2: total */
				echo '<p><strong>' . esc_html( sprintf( __( '%1$d of %2$d real estate plugins active', 'wbw-real-estate-core' ), $active, count( $rows ) ) ) . '</strong></p>';
				if ( $probs ) {
					echo '<ul style="margin:0 0 8px 18px;list-style:disc">';
					foreach ( array_slice( $probs, 0, 4 ) as $p ) {
						echo '<li>' . esc_html( $p[1] ) . '</li>';
					}
					echo '</ul>';
				} else {
					echo '<p>' . esc_html__( 'Everything looks good.', 'wbw-real-estate-core' ) . '</p>';
				}
				echo '<p><a class="button" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Open the dashboard', 'wbw-real-estate-core' ) . '</a></p>';
			}
		);
	}

	/* ------------------------------------------------------------ actions */

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwcore_save' ) ) {
			wp_die( esc_html__( 'Not allowed', 'wbw-real-estate-core' ) );
		}
		$in      = isset( $_POST['wbwcore'] ) && is_array( $_POST['wbwcore'] ) ? wp_unslash( $_POST['wbwcore'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$secrets = isset( $_POST['wbwcore_secret'] ) && is_array( $_POST['wbwcore_secret'] ) ? wp_unslash( $_POST['wbwcore_secret'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$clear   = isset( $_POST['wbwcore_clear'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['wbwcore_clear'] ) ) : array();
		WBWCORE_Settings::save( $in, $secrets, $clear );
		$tab = sanitize_key( $in['_tab'] ?? '' );
		wp_safe_redirect( self::url( $tab, array( 'wbwcore_msg' => 'saved' ) ) );
		exit;
	}

	public static function handle_test() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwcore_test' ) ) {
			wp_die( esc_html__( 'Not allowed', 'wbw-real-estate-core' ) );
		}
		$what = isset( $_POST['what'] ) ? sanitize_key( wp_unslash( $_POST['what'] ) ) : '';
		$to   = isset( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '';
		if ( ! wbwcore_licensed() ) {
			$r = new WP_Error( 'x', __( 'Add a valid key for WBW Real Estate Core first.', 'wbw-real-estate-core' ) );
		} elseif ( 'sms' === $what ) {
			$r = wbw_re_send_sms( $to, sprintf( /* translators: %s: site */ __( 'Test SMS from %s. Your SMS settings work.', 'wbw-real-estate-core' ), get_bloginfo( 'name' ) ) );
		} else {
			$res = WBWCORE_Services::notify(
				array(
					'to'      => is_email( $to ) ? $to : '',
					/* translators: %s: site */
					'subject' => sprintf( __( 'Test email from %s', 'wbw-real-estate-core' ), get_bloginfo( 'name' ) ),
					'message' => __( 'Your WBW Real Estate email settings work. Inquiries, bookings and alerts from all WBW plugins are sent the same way.', 'wbw-real-estate-core' ),
					'event'   => 'test',
				)
			);
			$r = $res['email'] ?? new WP_Error( 'x', __( 'No email address.', 'wbw-real-estate-core' ) );
		}
		set_transient( 'wbwcore_test_' . get_current_user_id(), true === $r ? 'ok' : ( is_wp_error( $r ) ? $r->get_error_message() : 'error' ), 120 );
		wp_safe_redirect( self::url( 'sms' === $what ? 'integrations' : 'notifications', array( 'wbwcore_msg' => 'test' ) ) );
		exit;
	}

	public static function handle_clear_log() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwcore_clear_log' ) ) {
			wp_die( esc_html__( 'Not allowed', 'wbw-real-estate-core' ) );
		}
		delete_option( WBWCORE_Services::LOG );
		wp_safe_redirect( self::url( 'notifications' ) );
		exit;
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! WBWCORE_Services::can_view() ) {
			return;
		}
		$admin = current_user_can( 'manage_options' );
		$tabs  = array( 'dashboard' => __( 'Dashboard', 'wbw-real-estate-core' ) );
		if ( $admin ) {
			$tabs['integrations'] = __( 'Integrations', 'wbw-real-estate-core' );
			$tabs['design']       = __( 'Design', 'wbw-real-estate-core' );
		}
		$tabs['notifications'] = __( 'Notifications', 'wbw-real-estate-core' );
		if ( $admin ) {
			$tabs['access'] = __( 'Roles & access', 'wbw-real-estate-core' );
		}
		$tabs['status']     = __( 'System status', 'wbw-real-estate-core' );
		$tabs['developers'] = __( 'Developers', 'wbw-real-estate-core' );
		$tabs['how-to']     = __( 'How to Use', 'wbw-real-estate-core' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$start = isset( $_GET['tab'] ) && isset( $tabs[ sanitize_key( $_GET['tab'] ) ] ) ? sanitize_key( $_GET['tab'] ) : 'dashboard';

		echo '<div class="wrap wbwre-admin wbwcore-admin">';
		self::hero();
		self::messages();
		echo '<nav class="wbwre-tabs" role="tablist">';
		foreach ( $tabs as $k => $label ) {
			echo '<a href="#' . esc_attr( $k ) . '"' . ( $k === $start ? ' class="is-active"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav><div class="wbwre-form">';
		foreach ( $tabs as $k => $label ) {
			echo '<section class="wbwre-panel' . ( $k === $start ? ' is-active' : '' ) . '" data-panel="' . esc_attr( $k ) . '">';
			$m = 'tab_' . str_replace( '-', '_', $k );
			self::$m();
			echo '</section>';
		}
		echo '</div></div>';
	}

	private static function hero() {
		$t   = __( 'WBW Real Estate Core and Integrations', 'wbw-real-estate-core' );
		$tag = __( 'One dashboard for the whole real estate suite: plugins, keys, integrations, notifications and design.', 'wbw-real-estate-core' );
		if ( class_exists( 'WBWPM_Settings' ) && method_exists( 'WBWPM_Settings', 'hero' ) ) {
			WBWPM_Settings::hero( $t, $tag, WBWCORE_VERSION, WBWCORE_SLUG, wbwcore_licensed() );
			return;
		}
		echo '<hr class="wp-header-end"><div class="wbwre-hero"><div class="wbwre-logo">WBW</div><div class="wbwre-hero-t"><h1>' . esc_html( $t ) . ' <span class="wbwre-ver">v' . esc_html( WBWCORE_VERSION ) . '</span></h1><p>' . esc_html( $tag ) . '</p></div><div class="wbwre-hero-l">';
		if ( wbwcore_licensed() ) {
			echo '<span class="wbwre-pill">● ' . esc_html__( 'Free key active', 'wbw-real-estate-core' ) . '</span>';
		} else {
			echo '<span class="wbwre-pill">● ' . esc_html__( 'Not activated', 'wbw-real-estate-core' ) . '</span> <a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( WBW_License_Client::renew_url( WBWCORE_SLUG ) ) . '">' . esc_html__( 'Get free key →', 'wbw-real-estate-core' ) . '</a> <a class="button" href="' . esc_url( admin_url( 'options-general.php?page=wbw-licenses' ) ) . '">' . esc_html__( 'Enter key', 'wbw-real-estate-core' ) . '</a>';
		}
		echo '</div></div>';
	}

	private static function messages() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$msg = isset( $_GET['wbwcore_msg'] ) ? sanitize_key( $_GET['wbwcore_msg'] ) : '';
		if ( 'saved' === $msg ) {
			echo '<div class="notice notice-success inline is-dismissible"><p>' . esc_html__( 'Settings saved.', 'wbw-real-estate-core' ) . '</p></div>';
		} elseif ( 'test' === $msg ) {
			$r = get_transient( 'wbwcore_test_' . get_current_user_id() );
			delete_transient( 'wbwcore_test_' . get_current_user_id() );
			if ( $r ) {
				echo '<div class="notice ' . ( 'ok' === $r ? 'notice-success' : 'notice-error' ) . ' inline is-dismissible"><p>' . esc_html( 'ok' === $r ? __( 'Test sent. Check that it arrived.', 'wbw-real-estate-core' ) : $r ) . '</p></div>';
			}
		}
		if ( ! wbwcore_licensed() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The dashboard and system status work without a key. Add the free key to switch on the integrations: email sender and SMTP, SMS, WhatsApp, analytics, the brand colour and duplicate library clean-up.', 'wbw-real-estate-core' ) . '</p></div>';
		}
	}

	private static function form_open( $tab ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" autocomplete="off"><input type="hidden" name="action" value="wbwcore_save"><input type="hidden" name="wbwcore[_tab]" value="' . esc_attr( $tab ) . '">';
		wp_nonce_field( 'wbwcore_save' );
	}

	private static function form_close() {
		echo '<div class="wbwre-save">';
		submit_button( __( 'Save settings', 'wbw-real-estate-core' ), 'primary', 'submit', false );
		echo '</div></form>';
	}

	private static function text( $key, $label, $help = '', $type = 'text', $attrs = '' ) {
		$v = WBWCORE_Settings::get( $key );
		echo '<tr><th><label for="wbwcore-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><input class="regular-text" type="' . esc_attr( $type ) . '" id="wbwcore-' . esc_attr( $key ) . '" name="wbwcore[' . esc_attr( $key ) . ']" value="' . esc_attr( $v ) . '" ' . $attrs . '>' . ( $help ? '<p class="description">' . wp_kses( $help, array( 'code' => array(), 'a' => array( 'href' => array(), 'target' => array() ) ) ) . '</p>' : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	private static function secret( $key, $help = '' ) {
		$label = WBWCORE_Settings::secret_fields()[ $key ];
		$have  = WBWCORE_Settings::secret( $key );
		echo '<tr><th><label for="wbwcore-s-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><input class="regular-text" type="password" id="wbwcore-s-' . esc_attr( $key ) . '" name="wbwcore_secret[' . esc_attr( $key ) . ']" value="" placeholder="' . esc_attr( $have ? WBWCORE_Settings::mask( $have ) : __( 'Not set', 'wbw-real-estate-core' ) ) . '" autocomplete="new-password">';
		if ( $have ) {
			echo ' <label class="wbwcore-clear"><input type="checkbox" name="wbwcore_clear[]" value="' . esc_attr( $key ) . '"> ' . esc_html__( 'Remove', 'wbw-real-estate-core' ) . '</label>';
		}
		echo '<p class="description">' . esc_html( $have ? __( 'Saved. Leave empty to keep it.', 'wbw-real-estate-core' ) : '' ) . ' ' . wp_kses( $help, array( 'a' => array( 'href' => array(), 'target' => array() ) ) ) . '</p></td></tr>';
	}

	private static function select( $key, $label, $choices, $help = '' ) {
		$v = WBWCORE_Settings::get( $key );
		echo '<tr><th><label for="wbwcore-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td><select id="wbwcore-' . esc_attr( $key ) . '" name="wbwcore[' . esc_attr( $key ) . ']" data-toggle="' . esc_attr( $key ) . '">';
		foreach ( $choices as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( (string) $v, (string) $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>' . ( $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' ) . '</td></tr>';
	}

	private static function check( $key, $label, $help = '' ) {
		echo '<tr><th>' . esc_html( $label ) . '</th><td><label><input type="checkbox" name="wbwcore[' . esc_attr( $key ) . ']" value="1" ' . checked( (bool) WBWCORE_Settings::get( $key ), true, false ) . '> ' . esc_html( $help ) . '</label></td></tr>';
	}

	/* ------------------------------------------------------------ tabs */

	private static function tab_dashboard() {
		$rows   = WBWCORE_Suite::status();
		$total  = count( $rows );
		$active = count( array_filter( wp_list_pluck( $rows, 'active' ) ) );
		$lic    = count( array_filter( wp_list_pluck( $rows, 'licensed' ) ) );
		$probs  = WBWCORE_Suite::problems( $rows );
		$props  = post_type_exists( 'wbw_property' ) ? (int) wp_count_posts( 'wbw_property' )->publish : 0;
		?>
		<div class="wbwcore-tiles">
			<div><strong><?php echo (int) $active; ?><small>/<?php echo (int) $total; ?></small></strong><span><?php esc_html_e( 'Plugins active', 'wbw-real-estate-core' ); ?></span><i style="--p:<?php echo (int) round( 100 * $active / max( 1, $total ) ); ?>%"></i></div>
			<div><strong><?php echo (int) $lic; ?></strong><span><?php esc_html_e( 'With a valid key', 'wbw-real-estate-core' ); ?></span></div>
			<div><strong><?php echo (int) $props; ?></strong><span><?php esc_html_e( 'Published properties', 'wbw-real-estate-core' ); ?></span></div>
			<div class="<?php echo $probs ? 'is-warn' : 'is-ok'; ?>"><strong><?php echo count( $probs ); ?></strong><span><?php echo esc_html( $probs ? __( 'Things to fix', 'wbw-real-estate-core' ) : __( 'All good', 'wbw-real-estate-core' ) ); ?></span></div>
		</div>
		<?php
		if ( $probs ) {
			echo '<ul class="wbwcore-problems">';
			foreach ( $probs as $p ) {
				echo '<li class="is-' . esc_attr( $p[0] ) . '"><span>' . esc_html( $p[1] ) . '</span>' . ( $p[2] ? ' <a href="' . esc_url( $p[2] ) . '">' . esc_html__( 'Fix', 'wbw-real-estate-core' ) . ' →</a>' : '' ) . '</li>';
			}
			echo '</ul>';
		}
		echo '<p class="wbwcore-filter"><input type="search" id="wbwcore-q" placeholder="' . esc_attr__( 'Find a plugin…', 'wbw-real-estate-core' ) . '"> <label><input type="checkbox" id="wbwcore-missing"> ' . esc_html__( 'Only plugins I do not have', 'wbw-real-estate-core' ) . '</label></p>';
		foreach ( WBWCORE_Suite::groups() as $g => $gname ) {
			$in = array_filter( $rows, static function ( $r ) use ( $g ) { return $r['group'] === $g; } );
			if ( ! $in ) {
				continue;
			}
			echo '<h3 class="wbwcore-group">' . esc_html( $gname ) . '</h3><div class="wbwcore-grid">';
			foreach ( $in as $r ) {
				if ( $r['active'] && $r['licensed'] ) {
					$state = array( 'on', __( 'Active', 'wbw-real-estate-core' ) );
				} elseif ( $r['active'] ) {
					$state = array( 'nokey', __( 'Needs a key', 'wbw-real-estate-core' ) );
				} elseif ( $r['installed'] ) {
					$state = array( 'off', __( 'Installed, not active', 'wbw-real-estate-core' ) );
				} else {
					$state = array( 'none', __( 'Not installed', 'wbw-real-estate-core' ) );
				}
				echo '<div class="wbwcore-card is-' . esc_attr( $state[0] ) . '" data-name="' . esc_attr( strtolower( $r['name'] . ' ' . $r['what'] ) ) . '" data-have="' . ( $r['installed'] || $r['active'] ? 1 : 0 ) . '">';
				echo '<div class="wbwcore-card-h"><strong>' . esc_html( $r['name'] ) . '</strong><span class="wbwcore-state">' . esc_html( $state[1] ) . '</span></div>';
				echo '<p>' . esc_html( $r['what'] ) . '</p><div class="wbwcore-meta">';
				if ( $r['version'] ) {
					echo '<span>v' . esc_html( $r['version'] ) . '</span>';
				}
				if ( $r['licensed'] && null !== $r['days_left'] ) {
					/* translators: %d: days */
					echo '<span class="' . ( $r['days_left'] <= 5 ? 'is-soon' : '' ) . '">' . esc_html( sprintf( _n( 'Key: %d day left', 'Key: %d days left', max( 0, $r['days_left'] ), 'wbw-real-estate-core' ), max( 0, $r['days_left'] ) ) ) . '</span>';
				}
				if ( count( $r['copies'] ) > 1 ) {
					/* translators: %d: copies */
					echo '<span class="is-soon">' . esc_html( sprintf( __( '%d copies installed', 'wbw-real-estate-core' ), count( $r['copies'] ) ) ) . '</span>';
				}
				echo '</div><div class="wbwcore-links"><a href="' . esc_url( $r['tutorial'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Tutorial', 'wbw-real-estate-core' ) . '</a>';
				if ( 'none' === $state[0] ) {
					echo '<a href="' . esc_url( $r['download'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Free download', 'wbw-real-estate-core' ) . '</a>';
				} elseif ( 'off' === $state[0] ) {
					echo '<a href="' . esc_url( admin_url( 'plugins.php?s=' . rawurlencode( $r['name'] ) ) ) . '">' . esc_html__( 'Activate', 'wbw-real-estate-core' ) . '</a>';
				} elseif ( 'nokey' === $state[0] || ( null !== $r['days_left'] && $r['days_left'] <= 5 ) ) {
					echo '<a href="' . esc_url( WBW_License_Client::renew_url( $r['slug'] ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Get free key', 'wbw-real-estate-core' ) . '</a>';
				}
				echo '</div></div>';
			}
			echo '</div>';
		}
		$ext = wbw_re_extensions();
		if ( $ext ) {
			echo '<h3 class="wbwcore-group">' . esc_html__( 'Add-ons', 'wbw-real-estate-core' ) . '</h3><div class="wbwcore-grid">';
			foreach ( $ext as $e ) {
				echo '<div class="wbwcore-card is-on"><div class="wbwcore-card-h"><strong>' . esc_html( $e['name'] ) . '</strong><span class="wbwcore-state">' . esc_html( $e['version'] ? 'v' . $e['version'] : '' ) . '</span></div><p>' . esc_html( $e['what'] ) . '</p><div class="wbwcore-links">' . ( $e['settings'] ? '<a href="' . esc_url( $e['settings'] ) . '">' . esc_html__( 'Settings', 'wbw-real-estate-core' ) . '</a>' : '' ) . ( $e['url'] ? '<a href="' . esc_url( $e['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Website', 'wbw-real-estate-core' ) . '</a>' : '' ) . '</div></div>';
			}
			echo '</div>';
		}
	}

	private static function tab_integrations() {
		self::form_open( 'integrations' );
		echo '<p class="wbwcore-lead">' . esc_html__( 'Enter each key once. Keys are stored apart from other settings, are never shown again, and are only given to plugins on the server, never to visitors.', 'wbw-real-estate-core' ) . '</p>';

		echo '<h3>' . esc_html__( 'Maps', 'wbw-real-estate-core' ) . '</h3><table class="form-table">';
		self::select( 'map_provider', __( 'Map provider', 'wbw-real-estate-core' ), array( 'osm' => __( 'OpenStreetMap (free, no key)', 'wbw-real-estate-core' ), 'google' => 'Google Maps', 'mapbox' => 'Mapbox' ) );
		self::secret( 'google_maps_key', '<a href="https://console.cloud.google.com/google/maps-apis/credentials" target="_blank">' . esc_html__( 'Create a key', 'wbw-real-estate-core' ) . '</a>' );
		self::secret( 'mapbox_token', '<a href="https://account.mapbox.com/access-tokens/" target="_blank">' . esc_html__( 'Create a token', 'wbw-real-estate-core' ) . '</a>' );
		self::text( 'map_lat', __( 'Default map centre (latitude)', 'wbw-real-estate-core' ) );
		self::text( 'map_lng', __( 'Default map centre (longitude)', 'wbw-real-estate-core' ) );
		self::text( 'map_zoom', __( 'Default zoom', 'wbw-real-estate-core' ), '', 'number', 'min="2" max="19" class="small-text"' );
		echo '</table>';

		echo '<h3>' . esc_html__( 'Email', 'wbw-real-estate-core' ) . '</h3><p class="description">' . esc_html__( 'Used by every email the site sends: inquiries, bookings, alerts, messages and accounts.', 'wbw-real-estate-core' ) . '</p><table class="form-table">';
		self::text( 'from_name', __( 'Sender name', 'wbw-real-estate-core' ), '', 'text', 'placeholder="' . esc_attr( get_bloginfo( 'name' ) ) . '"' );
		self::text( 'from_email', __( 'Sender email', 'wbw-real-estate-core' ), esc_html__( 'Use an address of your own domain, for example hello@yourdomain.com, so emails do not land in spam.', 'wbw-real-estate-core' ), 'email' );
		self::check( 'smtp_on', __( 'SMTP', 'wbw-real-estate-core' ), __( 'Send email through an SMTP server (Gmail, Outlook, Zoho, your host…)', 'wbw-real-estate-core' ) );
		self::text( 'smtp_host', __( 'SMTP host', 'wbw-real-estate-core' ), '', 'text', 'placeholder="smtp.gmail.com"' );
		self::text( 'smtp_port', __( 'SMTP port', 'wbw-real-estate-core' ), '', 'number', 'class="small-text"' );
		self::select( 'smtp_secure', __( 'Encryption', 'wbw-real-estate-core' ), array( 'tls' => 'TLS (587)', 'ssl' => 'SSL (465)', 'none' => __( 'None', 'wbw-real-estate-core' ) ) );
		self::text( 'smtp_user', __( 'SMTP user name', 'wbw-real-estate-core' ) );
		self::secret( 'smtp_pass', esc_html__( 'For Gmail, use an app password, not your normal password.', 'wbw-real-estate-core' ) );
		echo '</table>';

		echo '<h3>' . esc_html__( 'SMS', 'wbw-real-estate-core' ) . '</h3><table class="form-table">';
		self::select( 'sms_provider', __( 'SMS provider', 'wbw-real-estate-core' ), array( 'none' => __( 'None', 'wbw-real-estate-core' ), 'twilio' => 'Twilio', 'http' => __( 'Any SMS gateway with a web address (most local providers)', 'wbw-real-estate-core' ) ) );
		self::text( 'sms_country', __( 'Default country code', 'wbw-real-estate-core' ), esc_html__( 'Added to numbers written without one, e.g. 01712345678 becomes +8801712345678.', 'wbw-real-estate-core' ) );
		self::text( 'twilio_sid', __( 'Twilio account SID', 'wbw-real-estate-core' ) );
		self::secret( 'twilio_token' );
		self::text( 'twilio_from', __( 'Twilio sender number', 'wbw-real-estate-core' ) );
		self::text( 'sms_url', __( 'Gateway web address', 'wbw-real-estate-core' ), esc_html__( 'Paste the address from your SMS provider with {to} and {message} where the number and the text go, e.g.', 'wbw-real-estate-core' ) . ' <code>https://sms.example.com/send?api_key=KEY&amp;to={to}&amp;msg={message}</code>', 'url', 'class="large-text"' );
		self::select( 'sms_method', __( 'Gateway method', 'wbw-real-estate-core' ), array( 'GET' => 'GET', 'POST' => 'POST' ) );
		echo '</table>';

		echo '<h3>' . esc_html__( 'WhatsApp', 'wbw-real-estate-core' ) . '</h3><table class="form-table">';
		self::text( 'wa_number', __( 'WhatsApp number', 'wbw-real-estate-core' ), esc_html__( 'With country code. Used by [wbw_whatsapp_link] and by plugins that ask Core for it.', 'wbw-real-estate-core' ) );
		echo '<tr><th><label for="wbwcore-wa_message">' . esc_html__( 'Default message', 'wbw-real-estate-core' ) . '</label></th><td><textarea class="large-text" rows="2" id="wbwcore-wa_message" name="wbwcore[wa_message]">' . esc_textarea( WBWCORE_Settings::get( 'wa_message' ) ) . '</textarea></td></tr>';
		self::check( 'wa_cloud', __( 'WhatsApp Cloud API', 'wbw-real-estate-core' ), __( 'Send WhatsApp notifications through Meta (needs an approved WhatsApp Business account)', 'wbw-real-estate-core' ) );
		self::text( 'wa_phone_id', __( 'Phone number ID', 'wbw-real-estate-core' ) );
		self::secret( 'wa_token' );
		echo '</table>';

		echo '<h3>' . esc_html__( 'Payments', 'wbw-real-estate-core' ) . '</h3><table class="form-table">';
		self::text( 'currency', __( 'Currency code', 'wbw-real-estate-core' ), '', 'text', 'class="small-text" maxlength="3"' );
		self::text( 'currency_sym', __( 'Currency symbol', 'wbw-real-estate-core' ), '', 'text', 'class="small-text"' );
		self::text( 'pay_link', __( 'Payment link', 'wbw-real-estate-core' ), esc_html__( 'A payment page of bKash, Nagad, SSLCommerz, Stripe or PayPal. WBW Real Estate Payments handles full checkouts.', 'wbw-real-estate-core' ), 'url', 'class="large-text"' );
		echo '<tr><th><label for="wbwcore-pay_note">' . esc_html__( 'Payment instructions', 'wbw-real-estate-core' ) . '</label></th><td><textarea class="large-text" rows="2" id="wbwcore-pay_note" name="wbwcore[pay_note]">' . esc_textarea( WBWCORE_Settings::get( 'pay_note' ) ) . '</textarea></td></tr>';
		echo '</table>';

		echo '<h3>' . esc_html__( 'Analytics', 'wbw-real-estate-core' ) . '</h3><table class="form-table">';
		self::text( 'ga4', __( 'Google Analytics 4 ID', 'wbw-real-estate-core' ), '', 'text', 'placeholder="G-XXXXXXXXXX"' );
		self::text( 'pixel', __( 'Meta Pixel ID', 'wbw-real-estate-core' ), '', 'text', 'placeholder="123456789012345"' );
		self::check( 'track_leads', __( 'Lead events', 'wbw-real-estate-core' ), __( 'Count inquiry, booking, alert and call-back forms as leads, and phone, email and WhatsApp clicks as contacts', 'wbw-real-estate-core' ) );
		echo '</table><p class="description">' . esc_html__( 'Administrators are not tracked. Add a cookie notice if your visitors need one.', 'wbw-real-estate-core' ) . '</p>';

		echo '<h3>' . esc_html__( 'AI', 'wbw-real-estate-core' ) . '</h3><table class="form-table">';
		self::select( 'ai_provider', __( 'AI provider', 'wbw-real-estate-core' ), array( 'anthropic' => 'Anthropic (Claude)', 'openai' => 'OpenAI', 'gemini' => 'Google Gemini' ) );
		self::text( 'ai_model', __( 'Model', 'wbw-real-estate-core' ), esc_html__( 'Leave empty for the provider\'s recommended model.', 'wbw-real-estate-core' ) );
		self::secret( 'ai_key', esc_html__( 'A shared key for add-ons that ask Core for it. WBW AI Property Assistant keeps its own key in its settings.', 'wbw-real-estate-core' ) );
		echo '</table>';
		self::form_close();
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbwcore-test">
			<input type="hidden" name="action" value="wbwcore_test"><input type="hidden" name="what" value="sms"><?php wp_nonce_field( 'wbwcore_test' ); ?>
			<strong><?php esc_html_e( 'Send a test SMS', 'wbw-real-estate-core' ); ?></strong> <input type="tel" name="to" placeholder="+8801…" required> <button class="button"><?php esc_html_e( 'Send test', 'wbw-real-estate-core' ); ?></button>
		</form>
		<?php
	}

	private static function tab_design() {
		$o = WBWCORE_Settings::all();
		self::form_open( 'design' );
		?>
		<p class="wbwcore-lead"><?php esc_html_e( 'Every WBW plugin has its own colour setting. Switch on the brand colour to give all of them one colour, roundness and font from here.', 'wbw-real-estate-core' ); ?></p>
		<table class="form-table">
			<?php self::check( 'brand_on', __( 'One brand colour', 'wbw-real-estate-core' ), __( 'Use this colour in all WBW real estate plugins (it replaces their own colour settings)', 'wbw-real-estate-core' ) ); ?>
			<tr><th><label for="wbwcore-brand_color"><?php esc_html_e( 'Brand colour', 'wbw-real-estate-core' ); ?></label></th><td><input type="text" class="wbwre-color" id="wbwcore-brand_color" name="wbwcore[brand_color]" value="<?php echo esc_attr( $o['brand_color'] ); ?>"></td></tr>
			<?php self::text( 'brand_radius', __( 'Corner roundness (px)', 'wbw-real-estate-core' ), esc_html__( 'Available to themes and add-ons as var(--wbwre-radius).', 'wbw-real-estate-core' ), 'number', 'min="0" max="32" class="small-text"' ); ?>
			<?php self::text( 'brand_font', __( 'Font', 'wbw-real-estate-core' ), esc_html__( 'Empty: the theme\'s font. Example: "Poppins", sans-serif (the font must be loaded by your theme).', 'wbw-real-estate-core' ) ); ?>
		</table>
		<div class="wbwcore-preview" style="--c:<?php echo esc_attr( $o['brand_color'] ); ?>;--r:<?php echo (int) $o['brand_radius']; ?>px">
			<span><?php esc_html_e( 'Preview', 'wbw-real-estate-core' ); ?></span>
			<div class="wbwcore-pcard"><div class="wbwcore-pimg"></div><b>৳ 1,85,00,000</b><em><?php esc_html_e( 'Luxury Duplex in Gulshan', 'wbw-real-estate-core' ); ?></em><button type="button"><?php esc_html_e( 'View details', 'wbw-real-estate-core' ); ?></button></div>
		</div>
		<p class="description"><?php esc_html_e( 'CSS variables for themes: --wbwre-primary, --wbwre-radius, --wbwre-font.', 'wbw-real-estate-core' ); ?></p>
		<?php
		self::form_close();
	}

	private static function tab_notifications() {
		$log = get_option( WBWCORE_Services::LOG, array() );
		if ( current_user_can( 'manage_options' ) ) {
			self::form_open( 'notifications' );
			echo '<table class="form-table">';
			self::text( 'notify_email', __( 'Send notifications to', 'wbw-real-estate-core' ), esc_html__( 'Empty: the site\'s admin email.', 'wbw-real-estate-core' ) . ' (' . esc_html( get_option( 'admin_email' ) ) . ')', 'email' );
			self::text( 'notify_sms_to', __( 'SMS notifications to', 'wbw-real-estate-core' ), esc_html__( 'Your mobile number, for plugins that send an SMS to the site owner.', 'wbw-real-estate-core' ) );
			$on = (array) WBWCORE_Settings::get( 'sms_events', array() );
			echo '<tr><th>' . esc_html__( 'Text me (SMS) for', 'wbw-real-estate-core' ) . '</th><td>';
			foreach ( WBWCORE_Services::sms_events() as $k => $e ) {
				echo '<label style="display:block;margin:0 0 4px"><input type="checkbox" name="wbwcore[sms_events][]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, $on, true ), true, false ) . '> ' . esc_html( $e['label'] ) . ' <span class="description">(' . esc_html( $e['plugin'] ) . ')</span></label>';
			}
			echo '<p class="description">' . esc_html__( 'Needs an SMS provider (Integrations) and your number above. The emails of those plugins keep working as before.', 'wbw-real-estate-core' ) . '</p></td></tr>';
			self::check( 'log_on', __( 'Log', 'wbw-real-estate-core' ), __( 'Keep a list of the last 50 notifications (no message text is kept)', 'wbw-real-estate-core' ) );
			echo '</table>';
			self::form_close();
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbwcore-test">
				<input type="hidden" name="action" value="wbwcore_test"><input type="hidden" name="what" value="email"><?php wp_nonce_field( 'wbwcore_test' ); ?>
				<strong><?php esc_html_e( 'Send a test email', 'wbw-real-estate-core' ); ?></strong> <input type="email" name="to" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"> <button class="button"><?php esc_html_e( 'Send test', 'wbw-real-estate-core' ); ?></button>
			</form>
			<?php
		}
		echo '<h3>' . esc_html__( 'Recent notifications', 'wbw-real-estate-core' ) . '</h3>';
		if ( ! $log ) {
			echo '<p class="description">' . esc_html__( 'Nothing yet. Emails that fail from any plugin and notifications sent through Core appear here.', 'wbw-real-estate-core' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped wbwre-table"><thead><tr><th>' . esc_html__( 'When', 'wbw-real-estate-core' ) . '</th><th>' . esc_html__( 'Event', 'wbw-real-estate-core' ) . '</th><th>' . esc_html__( 'To', 'wbw-real-estate-core' ) . '</th><th>' . esc_html__( 'Subject', 'wbw-real-estate-core' ) . '</th><th>' . esc_html__( 'Channel', 'wbw-real-estate-core' ) . '</th><th>' . esc_html__( 'Result', 'wbw-real-estate-core' ) . '</th></tr></thead><tbody>';
		foreach ( $log as $l ) {
			/* translators: %s: time ago */
			echo '<tr><td>' . esc_html( sprintf( __( '%s ago', 'wbw-real-estate-core' ), human_time_diff( $l['time'] ) ) ) . '</td><td>' . esc_html( $l['event'] ) . '</td><td>' . esc_html( $l['to'] ) . '</td><td>' . esc_html( $l['subject'] ) . '</td><td>' . esc_html( $l['channel'] ) . '</td><td>' . ( $l['ok'] ? '<span class="wbwcore-ok">' . esc_html__( 'Sent', 'wbw-real-estate-core' ) . '</span>' : '<span class="wbwcore-fail">' . esc_html__( 'Failed', 'wbw-real-estate-core' ) . '</span>' ) . '</td></tr>';
		}
		echo '</tbody></table>';
		if ( current_user_can( 'manage_options' ) ) {
			echo '<p><a class="button-link-delete" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwcore_clear_log' ), 'wbwcore_clear_log' ) ) . '">' . esc_html__( 'Clear the log', 'wbw-real-estate-core' ) . '</a></p>';
		}
	}

	private static function tab_access() {
		$managers = get_users( array( 'role' => WBWCORE_Services::ROLE, 'fields' => array( 'display_name' ), 'number' => 50 ) );
		self::form_open( 'access' );
		echo '<table class="form-table">';
		self::check( 'role_on', __( 'Real Estate Manager role', 'wbw-real-estate-core' ), __( 'A role for staff who manage properties, locations, leads and reviews, without access to plugins, themes or settings', 'wbw-real-estate-core' ) );
		self::check( 'dedupe', __( 'Load shared libraries once', 'wbw-real-estate-core' ), __( 'When two plugins load the same map, 360° or chart library, load it only once', 'wbw-real-estate-core' ) );
		echo '</table>';
		self::form_close();
		/* translators: %s: names */
		echo '<p>' . esc_html( $managers ? sprintf( __( 'Real Estate Managers: %s', 'wbw-real-estate-core' ), implode( ', ', wp_list_pluck( $managers, 'display_name' ) ) ) : __( 'No user has the Real Estate Manager role yet. Give it under Users → edit user → Role.', 'wbw-real-estate-core' ) ) . '</p>';
		$merged = (array) get_transient( 'wbwcore_dedupe' );
		$merged = array_filter( $merged );
		echo '<h3>' . esc_html__( 'Libraries loaded once', 'wbw-real-estate-core' ) . '</h3><p class="description">' . esc_html( $merged ? implode( ' · ', $merged ) : __( 'No duplicate library found on the pages visited this week.', 'wbw-real-estate-core' ) ) . '</p>';
	}

	public static function report() {
		global $wp_version;
		$lines = array( '### WBW Real Estate system status ###', '' );
		$lines[] = 'Site: ' . home_url();
		$lines[] = 'WordPress: ' . $wp_version . ( is_multisite() ? ' (multisite)' : '' );
		$lines[] = 'PHP: ' . PHP_VERSION . ' · memory limit ' . ini_get( 'memory_limit' ) . ' · max execution ' . ini_get( 'max_execution_time' ) . 's · upload ' . size_format( wp_max_upload_size() );
		$lines[] = 'Theme: ' . wp_get_theme()->get( 'Name' ) . ' ' . wp_get_theme()->get( 'Version' ) . ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ? ' (block theme)' : '' );
		$lines[] = 'Permalinks: ' . ( get_option( 'permalink_structure' ) ? get_option( 'permalink_structure' ) : 'plain (change to "Post name")' );
		$lines[] = 'Language: ' . get_locale() . ' · Time zone: ' . wp_timezone_string();
		$lines[] = 'WP cron: ' . ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? 'disabled' : 'on' );
		$lines[] = 'SMTP: ' . ( WBWCORE_Settings::get( 'smtp_on' ) ? 'on' : 'off' ) . ' · SMS: ' . WBWCORE_Settings::get( 'sms_provider' );
		$lines[] = '';
		$lines[] = '## WBW Real Estate plugins';
		foreach ( WBWCORE_Suite::status() as $r ) {
			if ( ! $r['installed'] && ! $r['active'] ) {
				continue;
			}
			$lines[] = $r['name'] . ' ' . $r['version'] . ' · ' . ( $r['active'] ? 'active' : 'inactive' ) . ' · ' . ( $r['licensed'] ? 'key valid' . ( null !== $r['days_left'] ? ' (' . $r['days_left'] . ' days)' : '' ) : 'no valid key' ) . ( count( $r['copies'] ) > 1 ? ' · ' . count( $r['copies'] ) . ' copies' : '' );
		}
		$lines[] = '';
		$lines[] = '## Other active plugins';
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$suite = array_keys( WBWCORE_Suite::catalogue() );
		foreach ( get_plugins() as $file => $d ) {
			if ( is_plugin_active( $file ) && ! in_array( dirname( $file ), $suite, true ) ) {
				$lines[] = $d['Name'] . ' ' . $d['Version'];
			}
		}
		return implode( "\n", $lines );
	}

	private static function tab_status() {
		echo '<table class="widefat striped wbwre-table"><thead><tr><th>' . esc_html__( 'Check', 'wbw-real-estate-core' ) . '</th><th>' . esc_html__( 'You have', 'wbw-real-estate-core' ) . '</th><th>' . esc_html__( 'Needed', 'wbw-real-estate-core' ) . '</th><th></th></tr></thead><tbody>';
		$checks   = WBWCORE_Suite::compat();
		$checks[] = array( 'label' => __( 'Pretty permalinks', 'wbw-real-estate-core' ), 'have' => get_option( 'permalink_structure' ) ? get_option( 'permalink_structure' ) : __( 'Plain', 'wbw-real-estate-core' ), 'need' => __( 'Post name, for property and location pages', 'wbw-real-estate-core' ), 'ok' => (bool) get_option( 'permalink_structure' ) );
		$mem      = wp_convert_hr_to_bytes( ini_get( 'memory_limit' ) );
		$checks[] = array( 'label' => __( 'PHP memory', 'wbw-real-estate-core' ), 'have' => ini_get( 'memory_limit' ), 'need' => '128M', 'ok' => $mem < 0 || $mem >= 128 * MB_IN_BYTES );
		$checks[] = array( 'label' => __( 'Scheduled tasks (WP cron)', 'wbw-real-estate-core' ), 'have' => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? __( 'Off (needs a server cron job)', 'wbw-real-estate-core' ) : __( 'On', 'wbw-real-estate-core' ), 'need' => __( 'For key checks, alerts and listing expiry', 'wbw-real-estate-core' ), 'ok' => true );
		$checks[] = array( 'label' => __( 'Outgoing connections', 'wbw-real-estate-core' ), 'have' => defined( 'WP_HTTP_BLOCK_EXTERNAL' ) && WP_HTTP_BLOCK_EXTERNAL ? __( 'Blocked', 'wbw-real-estate-core' ) : __( 'Allowed', 'wbw-real-estate-core' ), 'need' => __( 'To check keys on webbuilderwordpress.com', 'wbw-real-estate-core' ), 'ok' => ! ( defined( 'WP_HTTP_BLOCK_EXTERNAL' ) && WP_HTTP_BLOCK_EXTERNAL ) );
		foreach ( $checks as $c ) {
			echo '<tr><td><strong>' . esc_html( $c['label'] ) . '</strong></td><td>' . esc_html( $c['have'] ) . '</td><td>' . esc_html( $c['need'] ) . '</td><td>' . ( $c['ok'] ? '<span class="wbwcore-ok">✓</span>' : '<span class="wbwcore-fail">✕</span>' ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<h3>' . esc_html__( 'Report for support', 'wbw-real-estate-core' ) . '</h3><p class="description">' . esc_html__( 'Copy this and paste it when you ask for help. It holds no keys or passwords.', 'wbw-real-estate-core' ) . '</p>';
		echo '<textarea id="wbwcore-report" class="large-text code" rows="14" readonly>' . esc_textarea( self::report() ) . '</textarea><p><button type="button" class="button" data-copy="#wbwcore-report">' . esc_html__( 'Copy report', 'wbw-real-estate-core' ) . '</button></p>';
	}

	private static function tab_developers() {
		?>
		<p class="wbwcore-lead"><?php esc_html_e( 'Build on the suite with these functions and hooks. Check function_exists( \'wbw_re_version\' ) first. Full reference: DEVELOPERS.md in the plugin folder.', 'wbw-real-estate-core' ); ?></p>
		<table class="wbwre-table">
			<tr><td><code>wbw_re_is_active( $slug, $licensed = false )</code></td><td><?php esc_html_e( 'Is a suite plugin active (and licensed)?', 'wbw-real-estate-core' ); ?></td></tr>
			<tr><td><code>wbw_re_version( $slug )</code></td><td><?php esc_html_e( 'Version of an active suite plugin.', 'wbw-real-estate-core' ); ?></td></tr>
			<tr><td><code>wbw_re_get_property( $id )</code></td><td><?php esc_html_e( 'All data of a property, filtered by wbw_re_property_data.', 'wbw-real-estate-core' ); ?></td></tr>
			<tr><td><code>wbw_re_query_properties( $filters )</code></td><td><?php esc_html_e( 'Matching properties: items, total, pages.', 'wbw-real-estate-core' ); ?></td></tr>
			<tr><td><code>wbw_re_send_notification( $args )</code></td><td><?php esc_html_e( 'Email, SMS and WhatsApp in one call, logged.', 'wbw-real-estate-core' ); ?></td></tr>
			<tr><td><code>wbw_re_send_sms( $to, $message )</code></td><td><?php esc_html_e( 'One SMS with the chosen provider.', 'wbw-real-estate-core' ); ?></td></tr>
			<tr><td><code>wbw_re_whatsapp_url( $message )</code></td><td><?php esc_html_e( 'wa.me link to the site\'s number.', 'wbw-real-estate-core' ); ?></td></tr>
			<tr><td><code>wbw_re_integration( $name )</code></td><td><?php esc_html_e( 'Settings and keys of maps, google_maps, mapbox, email, sms, whatsapp, payments, analytics, ai (server side only).', 'wbw-real-estate-core' ); ?></td></tr>
			<tr><td><code>wbw_re_setting( $key )</code></td><td><?php esc_html_e( 'One Core setting, e.g. currency_sym.', 'wbw-real-estate-core' ); ?></td></tr>
			<tr><td><code>wbw_re_user_can( $user_id )</code></td><td><?php esc_html_e( 'Administrator or Real Estate Manager?', 'wbw-real-estate-core' ); ?></td></tr>
			<tr><td><code>wbw_re_register_extension( $slug, $args )</code></td><td><?php esc_html_e( 'Show your add-on on this dashboard.', 'wbw-real-estate-core' ); ?></td></tr>
		</table>
		<h3><?php esc_html_e( 'Hooks', 'wbw-real-estate-core' ); ?></h3>
		<div class="wbwre-sc">do_action( 'wbw_re_core_loaded', $licensed );
do_action( 'wbw_re_notification_sent', $args, $result );
apply_filters( 'wbw_re_property_data', $data, $id );
apply_filters( 'wbw_re_notification', $args );
apply_filters( 'wbw_re_send_sms', null, $to, $message, $provider );   // your own SMS provider
apply_filters( 'wbw_re_integrations', $all );
apply_filters( 'wbw_re_extensions', $list );
apply_filters( 'wbw_re_suite_catalogue', $plugins );
apply_filters( 'wbw_re_accent_vars', $css_variables );
apply_filters( 'wbw_re_dedupe_files', $file_names );
apply_filters( 'wbw_re_problems', $problems, $rows );
apply_filters( 'wbw_re_sms_events', $events );   // more events that can text the owner</div>
		<h3><?php esc_html_e( 'Example: SMS the owner when an inquiry arrives', 'wbw-real-estate-core' ); ?></h3>
		<div class="wbwre-sc">add_action( 'wbwiq_created', function ( $inquiry_id ) {
	if ( function_exists( 'wbw_re_send_notification' ) ) {
		wbw_re_send_notification( array(
			'subject' => 'New inquiry #' . $inquiry_id,
			'message' => 'Open WordPress → Inquiries to reply.',
			'sms'     => 'admin',
			'event'   => 'inquiry',
		) );
	}
} );</div>
		<?php
	}

	private static function tab_how_to() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'See your suite', 'wbw-real-estate-core' ); ?></h4><p><?php esc_html_e( 'Dashboard shows all 30 plugins: active, keys, versions, tutorials and what to fix first.', 'wbw-real-estate-core' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Connect once', 'wbw-real-estate-core' ); ?></h4><p><?php esc_html_e( 'Integrations: sender email and SMTP, SMS, WhatsApp, maps keys, payments, Google Analytics, Meta Pixel and AI.', 'wbw-real-estate-core' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'One look', 'wbw-real-estate-core' ); ?></h4><p><?php esc_html_e( 'Design: one brand colour, roundness and font for every WBW plugin.', 'wbw-real-estate-core' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Stay in control', 'wbw-real-estate-core' ); ?></h4><p><?php esc_html_e( 'Test email and SMS, read the notification log, give staff the Real Estate Manager role and copy the system report for support.', 'wbw-real-estate-core' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Features', 'wbw-real-estate-core' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Suite dashboard with search, groups, versions, key days left, duplicate copies and missing WBW Property Manager warnings', 'wbw-real-estate-core' ); ?></li>
				<li><?php esc_html_e( 'Sender name and address and SMTP for every email of every plugin, with a test email', 'wbw-real-estate-core' ); ?></li>
				<li><?php esc_html_e( 'SMS with Twilio or any local gateway that has a web address, with a test SMS', 'wbw-real-estate-core' ); ?></li>
				<li><?php esc_html_e( 'WhatsApp number and message, [wbw_whatsapp_link] and optional WhatsApp Cloud API', 'wbw-real-estate-core' ); ?></li>
				<li><?php esc_html_e( 'Google Analytics 4 and Meta Pixel with lead and contact events from WBW forms and buttons', 'wbw-real-estate-core' ); ?></li>
				<li><?php esc_html_e( 'Keys stored apart and masked; never sent to the browser', 'wbw-real-estate-core' ); ?></li>
				<li><?php esc_html_e( 'One brand colour for all WBW plugins', 'wbw-real-estate-core' ); ?></li>
				<li><?php esc_html_e( 'Notification log of the last 50 messages, including failed emails from any plugin', 'wbw-real-estate-core' ); ?></li>
				<li><?php esc_html_e( 'Real Estate Manager role', 'wbw-real-estate-core' ); ?></li>
				<li><?php esc_html_e( 'Map, 360° and chart libraries loaded once when two plugins bring the same file', 'wbw-real-estate-core' ); ?></li>
				<li><?php esc_html_e( 'System status with a support report, and a dashboard widget', 'wbw-real-estate-core' ); ?></li>
				<li><?php esc_html_e( 'Developer API and hooks, and an add-on registry', 'wbw-real-estate-core' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Shortcode', 'wbw-real-estate-core' ); ?></h3>
			<table class="wbwre-table"><tr><td><code>[wbw_whatsapp_link text="Chat on WhatsApp" message=""]</code></td><td><?php esc_html_e( 'A link that opens WhatsApp with your number and message.', 'wbw-real-estate-core' ); ?></td></tr></table>
		</div>
		<?php
	}
}
