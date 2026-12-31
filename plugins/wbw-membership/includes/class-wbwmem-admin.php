<?php
/**
 * Properties → Membership: members, plans, settings and How to Use.
 *
 * @package WBWMembership
 */

defined( 'ABSPATH' ) || exit;

class WBWMEM_Admin {

	const PAGE = 'wbwmem';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 27 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwmem_admin', array( __CLASS__, 'action' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWMEM_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'manage_users_columns', array( __CLASS__, 'user_column' ) );
		add_filter( 'manage_users_custom_column', array( __CLASS__, 'user_cell' ), 10, 3 );
	}

	public static function url( $args = array(), $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return add_query_arg( $args, admin_url( $base . self::PAGE ) ) . ( $tab ? '#' . $tab : '' );
	}

	public static function menu() {
		$t = __( 'WBW Real Estate Membership', 'wbw-membership' );
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', $t, __( 'Membership', 'wbw-membership' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $t, __( 'Membership', 'wbw-membership' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( array(), 'plans' ) ) . '">' . esc_html__( 'Plans', 'wbw-membership' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWMEM_URL . 'assets/wbwre-admin.css', array(), WBWMEM_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWMEM_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWMEM_VERSION, true );
		wp_add_inline_style( 'wbwre-admin', '.wbwmem-stat{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;margin:14px 0 18px}.wbwmem-stat div{padding:14px 16px;border:1px solid #dcdcde;border-radius:12px;background:#fff}.wbwmem-stat strong{display:block;font-size:22px}.wbwmem-stat span{color:#50575e}.wbwmem-pl{margin:0 0 16px;padding:14px 18px;border:1px solid #dcdfe8;border-radius:14px;background:#fbfdfc}.wbwmem-pl h3{display:flex;gap:10px;align-items:center;margin:0 0 8px}.wbwmem-pl .wbwmem-grid2{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:10px 16px}.wbwmem-pl label{display:block;font-weight:600;font-size:12.5px;color:#3c434a}.wbwmem-pl label input[type=text],.wbwmem-pl label input[type=number],.wbwmem-pl label input[type=url],.wbwmem-pl label select{display:block;width:100%;margin-top:3px;font-weight:400}.wbwmem-pl .wbwmem-checks label{display:inline-block;margin-right:18px;font-weight:400}.wbwmem-pl.is-new{border-style:dashed}.wbwmem-st{display:inline-block;padding:2px 9px;border-radius:99px;font-size:12px;font-weight:600;background:#f0f0f1}.wbwmem-st.is-active{background:#dcfce7;color:#166534}.wbwmem-st.is-scheduled{background:#e0f2fe;color:#075985}.wbwmem-st.is-pending{background:#fef3c7;color:#92400e}' );
	}

	public static function register() {
		register_setting( 'wbwmem_group', WBWMEM_Plans::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize_plans' ) ) );
		register_setting( 'wbwmem_group', WBWMEM_Plans::SETTINGS, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ) ) );
	}

	public static function sanitize_plans( $in ) {
		if ( ! is_array( $in ) ) {
			return WBWMEM_Plans::all();
		}
		$out = array();
		$b   = WBWMEM_Plans::blank();
		foreach ( $in as $key => $p ) {
			$p    = (array) $p;
			$name = sanitize_text_field( (string) ( $p['name'] ?? '' ) );
			if ( ! empty( $p['delete'] ) || '' === $name ) {
				continue;
			}
			$id = '__new' === $key ? sanitize_key( remove_accents( $name ) ) : sanitize_key( $key );
			if ( '' === $id || isset( $out[ $id ] ) ) {
				$id = 'plan' . wp_rand( 100, 999 );
			}
			$price = trim( (string) ( $p['price'] ?? '0' ) );
			$col   = sanitize_hex_color( (string) ( $p['color'] ?? '' ) );
			$out[ $id ] = array(
				'name'      => $name,
				'tagline'   => sanitize_text_field( (string) ( $p['tagline'] ?? '' ) ),
				'price'     => '-1' === $price || ! empty( $p['contact'] ) ? -1 : max( 0, round( (float) $price, 2 ) ),
				'period'    => array_key_exists( $p['period'] ?? '', WBWMEM_Plans::periods() ) ? $p['period'] : 'month',
				'days'      => max( 1, min( 3650, (int) ( $p['days'] ?? 30 ) ) ),
				'listings'  => max( 0, (int) ( $p['listings'] ?? 0 ) ),
				'featured'  => max( 0, (int) ( $p['featured'] ?? 0 ) ),
				'duration'  => max( 0, (int) ( $p['duration'] ?? 0 ) ),
				'photos'    => max( 0, min( 40, (int) ( $p['photos'] ?? 0 ) ) ),
				'agents'    => max( 0, (int) ( $p['agents'] ?? 0 ) ),
				'verified'  => empty( $p['verified'] ) ? 0 : 1,
				'instant'   => empty( $p['instant'] ) ? 0 : 1,
				'highlight' => empty( $p['highlight'] ) ? 0 : 1,
				'active'    => empty( $p['active'] ) ? 0 : 1,
				'color'     => $col ? $col : '',
				'features'  => sanitize_textarea_field( (string) ( $p['features'] ?? '' ) ),
				'cta_url'   => esc_url_raw( (string) ( $p['cta_url'] ?? '' ) ),
			) + $b;
		}
		return $out ? $out : WBWMEM_Plans::all();
	}

	public static function sanitize_settings( $in ) {
		$in = is_array( $in ) ? $in : array();
		$c  = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		return array(
			'base_plan'     => sanitize_key( (string) ( $in['base_plan'] ?? '' ) ),
			'page'          => absint( $in['page'] ?? 0 ),
			'reminder_days' => max( 1, min( 30, (int) ( $in['reminder_days'] ?? 5 ) ) ),
			'pause_extra'   => empty( $in['pause_extra'] ) ? 0 : 1,
			'credit'        => empty( $in['credit'] ) ? 0 : 1,
			'mail'          => empty( $in['mail'] ) ? 0 : 1,
			'accent'        => $c ? $c : '',
			'columns'       => max( 1, min( 5, (int) ( $in['columns'] ?? 4 ) ) ),
		);
	}

	public static function user_column( $cols ) {
		$cols['wbwmem'] = __( 'Plan', 'wbw-membership' );
		return $cols;
	}

	public static function user_cell( $out, $col, $uid ) {
		if ( 'wbwmem' !== $col ) {
			return $out;
		}
		$s = WBWMEM_Subs::current( $uid );
		return $s ? esc_html( $s['plan_name'] ) . ( $s['expires'] ? '<br><small>' . esc_html( wp_date( 'j M Y', strtotime( $s['expires'] . ' UTC' ) ) ) . '</small>' : '' ) : '<span class="description">' . esc_html( WBWMEM_Plans::base() ? WBWMEM_Plans::base()['name'] : '—' ) . '</span>';
	}

	/* ------------------------------------------------------------ actions */

	public static function action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-membership' ) );
		}
		check_admin_referer( 'wbwmem_admin' );
		$do  = isset( $_REQUEST['do'] ) ? sanitize_key( $_REQUEST['do'] ) : '';
		$msg = 'done';
		if ( 'assign' === $do ) {
			$who  = isset( $_POST['user'] ) ? sanitize_text_field( wp_unslash( $_POST['user'] ) ) : '';
			$user = is_numeric( $who ) ? get_user_by( 'id', (int) $who ) : ( is_email( $who ) ? get_user_by( 'email', $who ) : get_user_by( 'login', $who ) );
			$ok   = $user && WBWMEM_Subs::assign( $user->ID, isset( $_POST['plan'] ) ? sanitize_key( $_POST['plan'] ) : '', isset( $_POST['days'] ) ? absint( $_POST['days'] ) : 0, isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '' );
			$msg  = $user ? ( $ok ? 'assigned' : 'error' ) : 'nouser';
		} elseif ( 'cancel' === $do ) {
			$msg = WBWMEM_Subs::cancel( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0, __( 'Cancelled by an admin', 'wbw-membership' ) ) ? 'cancelled' : 'error';
		} elseif ( 'extend' === $do ) {
			$msg = WBWMEM_Subs::extend( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0, 30 ) ? 'extended' : 'error';
		} elseif ( 'run' === $do ) {
			WBWMEM_Subs::tick();
		} elseif ( 'page' === $do ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Membership', 'wbw-membership' ),
					'post_content' => '<!-- wp:shortcode -->[wbw_membership]<!-- /wp:shortcode -->',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				$s         = WBWMEM_Plans::settings();
				$s['page'] = (int) $id;
				update_option( WBWMEM_Plans::SETTINGS, $s );
			}
		}
		wp_safe_redirect( self::url( array( 'wbwmem_msg' => $msg ) ) );
		exit;
	}

	private static function act( $do, $id, $label, $confirm = '' ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=wbwmem_admin&do=' . $do . '&id=' . (int) $id ), 'wbwmem_admin' );
		return '<a class="button button-small" href="' . esc_url( $url ) . '"' . ( $confirm ? ' onclick="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s   = WBWMEM_Plans::settings();
		$msg = isset( $_GET['wbwmem_msg'] ) ? sanitize_key( $_GET['wbwmem_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="wrap wbwre-admin">';
		$title = __( 'WBW Real Estate Membership', 'wbw-membership' );
		$tag   = __( 'Plans for agents and owners: listing limits, featured listings, listing duration, verified badge – with renewals, upgrades and reminders.', 'wbw-membership' );
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( $title, $tag, WBWMEM_VERSION, WBWMEM_SLUG, wbwmem_licensed() );
		} else {
			echo '<h1>' . esc_html( $title ) . '</h1>';
		}
		$notes = array(
			'assigned'  => __( 'Plan given to the member.', 'wbw-membership' ),
			'cancelled' => __( 'Membership cancelled. The member is back on the free plan.', 'wbw-membership' ),
			'extended'  => __( 'Added 30 days.', 'wbw-membership' ),
			'done'      => __( 'Done.', 'wbw-membership' ),
			'nouser'    => __( 'No user found with that username, email or ID.', 'wbw-membership' ),
			'error'     => __( 'That did not work. Check the plan and try again.', 'wbw-membership' ),
		);
		if ( isset( $notes[ $msg ] ) ) {
			echo '<div class="notice notice-' . ( in_array( $msg, array( 'nouser', 'error' ), true ) ? 'error' : 'success' ) . ' is-dismissible"><p>' . esc_html( $notes[ $msg ] ) . '</p></div>';
		}
		if ( ! function_exists( 'wbw_payments_ready' ) ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Paid plans need the free WBW Real Estate Payments plugin to take payments. Until then, members see the plans and you can give plans by hand in the Members tab.', 'wbw-membership' ) . '</p></div>';
		} elseif ( ! wbw_payments_ready() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'WBW Real Estate Payments has no payment method switched on yet, so members cannot pay for plans.', 'wbw-membership' ) . ' <a href="' . esc_url( WBWPAY_Admin::url( array(), 'methods' ) ) . '">' . esc_html__( 'Set up payment methods', 'wbw-membership' ) . '</a></p></div>';
		}
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#members" class="is-active"><?php esc_html_e( 'Members', 'wbw-membership' ); ?></a>
			<a href="#plans"><?php esc_html_e( 'Plans', 'wbw-membership' ); ?></a>
			<a href="#settings"><?php esc_html_e( 'Settings', 'wbw-membership' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-membership' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<section class="wbwre-panel is-active" data-panel="members"><?php self::members(); ?></section>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwmem_group' ); ?>
			<section class="wbwre-panel" data-panel="plans"><?php self::plans(); ?></section>
			<section class="wbwre-panel" data-panel="settings"><?php self::settings( $s ); ?></section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-membership' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function members() {
		global $wpdb;
		$t      = WBWMEM_Subs::table();
		$counts = $wpdb->get_results( "SELECT plan_name, COUNT(*) n FROM {$t} WHERE status = 'active' GROUP BY plan_name", ARRAY_A ); // phpcs:ignore
		$soon   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE status = 'active' AND expires IS NOT NULL AND expires <= %s", gmdate( 'Y-m-d H:i:s', time() + 7 * DAY_IN_SECONDS ) ) ); // phpcs:ignore
		$income = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(price) FROM {$t} WHERE txn_id > 0 AND status IN ('active','expired','replaced','scheduled') AND created >= %s", gmdate( 'Y-m-01 00:00:00' ) ) ); // phpcs:ignore
		echo '<div class="wbwmem-stat"><div><strong>' . (int) array_sum( wp_list_pluck( $counts, 'n' ) ) . '</strong><span>' . esc_html__( 'Members on a paid plan', 'wbw-membership' ) . '</span></div>';
		foreach ( $counts as $c ) {
			echo '<div><strong>' . (int) $c['n'] . '</strong><span>' . esc_html( $c['plan_name'] ) . '</span></div>';
		}
		echo '<div><strong>' . (int) $soon . '</strong><span>' . esc_html__( 'Ending in the next 7 days', 'wbw-membership' ) . '</span></div>';
		echo '<div><strong>' . esc_html( WBWMEM_Plans::money( $income ) ) . '</strong><span>' . esc_html__( 'Plans sold this month', 'wbw-membership' ) . '</span></div></div>';

		$rows = $wpdb->get_results( "SELECT * FROM {$t} WHERE status IN ('active','scheduled','pending') ORDER BY FIELD(status,'active','scheduled','pending'), expires ASC LIMIT 200", ARRAY_A ); // phpcs:ignore
		$st   = WBWMEM_Subs::statuses();
		if ( $rows ) {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Member', 'wbw-membership' ) . '</th><th>' . esc_html__( 'Plan', 'wbw-membership' ) . '</th><th>' . esc_html__( 'From', 'wbw-membership' ) . '</th><th>' . esc_html__( 'Until', 'wbw-membership' ) . '</th><th>' . esc_html__( 'Listings', 'wbw-membership' ) . '</th><th>' . esc_html__( 'Status', 'wbw-membership' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $rows as $r ) {
				$u    = get_userdata( $r['user_id'] );
				$plan = WBWMEM_Plans::get( $r['plan'] );
				$live = count( WBWMEM_Limits::live_ids( $r['user_id'] ) );
				echo '<tr><td>' . ( $u ? '<a href="' . esc_url( get_edit_user_link( $u->ID ) ) . '"><strong>' . esc_html( $u->display_name ) . '</strong></a><br><small>' . esc_html( $u->user_email ) . '</small>' : '#' . (int) $r['user_id'] ) . '</td>';
				echo '<td>' . esc_html( $r['plan_name'] ) . ( 'admin' === $r['kind'] ? ' <small class="description">(' . esc_html__( 'given by you', 'wbw-membership' ) . ')</small>' : '' ) . ( $r['note'] ? '<br><small>' . esc_html( $r['note'] ) . '</small>' : '' ) . '</td>';
				echo '<td>' . esc_html( $r['starts'] ? wp_date( 'j M Y', strtotime( $r['starts'] . ' UTC' ) ) : '—' ) . '</td><td>' . esc_html( $r['expires'] ? wp_date( 'j M Y', strtotime( $r['expires'] . ' UTC' ) ) : ( 'active' === $r['status'] ? __( 'Never', 'wbw-membership' ) : '—' ) ) . '</td>';
				echo '<td>' . (int) $live . ' / ' . esc_html( $plan && $plan['listings'] ? (string) $plan['listings'] : '∞' ) . '</td>';
				echo '<td><span class="wbwmem-st is-' . esc_attr( $r['status'] ) . '">' . esc_html( $st[ $r['status'] ] ?? $r['status'] ) . '</span></td><td>';
				if ( 'active' === $r['status'] && $r['expires'] ) {
					echo self::act( 'extend', $r['id'], __( '+30 days', 'wbw-membership' ) ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo self::act( 'cancel', $r['id'], __( 'Cancel', 'wbw-membership' ), __( 'End this membership now? The member goes back to the free plan.', 'wbw-membership' ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</tbody></table>';
		} else {
			echo '<p>' . esc_html__( 'No members on a paid plan yet. Members buy plans on your membership page, or you give one below.', 'wbw-membership' ) . '</p>';
		}
		?>
		<h3><?php esc_html_e( 'Give a plan by hand', 'wbw-membership' ); ?></h3>
		<p class="description"><?php esc_html_e( 'For members who paid you another way, partners or a free trial. No payment is taken.', 'wbw-membership' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbwmem-assign">
			<input type="hidden" name="action" value="wbwmem_admin"><input type="hidden" name="do" value="assign"><?php wp_nonce_field( 'wbwmem_admin' ); ?>
			<input type="text" name="user" required placeholder="<?php esc_attr_e( 'Username, email or user ID', 'wbw-membership' ); ?>" class="regular-text">
			<select name="plan"><?php foreach ( WBWMEM_Plans::all() as $p ) : ?><option value="<?php echo esc_attr( $p['id'] ); ?>"><?php echo esc_html( $p['name'] ); ?></option><?php endforeach; ?></select>
			<input type="number" name="days" min="0" class="small-text" placeholder="<?php esc_attr_e( 'Days', 'wbw-membership' ); ?>" title="<?php esc_attr_e( 'Empty = the plan\'s normal length', 'wbw-membership' ); ?>">
			<input type="text" name="note" placeholder="<?php esc_attr_e( 'Note (optional)', 'wbw-membership' ); ?>">
			<button class="button button-primary"><?php esc_html_e( 'Give plan', 'wbw-membership' ); ?></button>
		</form>
		<p><?php echo self::act( 'run', 0, __( 'Check endings and reminders now', 'wbw-membership' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <span class="description"><?php esc_html_e( 'This also runs by itself every hour.', 'wbw-membership' ); ?></span></p>
		<?php
	}

	private static function plan_box( $id, $p, $n ) {
		$f   = $n . '[' . $id . ']';
		$new = '__new' === $id;
		echo '<div class="wbwmem-pl' . ( $new ? ' is-new' : '' ) . '"><h3>' . ( $new ? esc_html__( 'Add a plan', 'wbw-membership' ) : esc_html( $p['name'] ) . ' <code>' . esc_html( $id ) . '</code>' ) . '</h3><div class="wbwmem-grid2">';
		$text = static function ( $k, $label, $type = 'text', $extra = '' ) use ( $f, $p ) {
			echo '<label>' . esc_html( $label ) . '<input type="' . esc_attr( $type ) . '" name="' . esc_attr( $f . '[' . $k . ']' ) . '" value="' . esc_attr( (string) $p[ $k ] ) . '" ' . $extra . '></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		};
		$text( 'name', __( 'Name', 'wbw-membership' ) );
		$text( 'tagline', __( 'Short line', 'wbw-membership' ) );
		$text( 'price', __( 'Price (0 = free, -1 = contact us)', 'wbw-membership' ), 'number', 'step="0.01" min="-1"' );
		echo '<label>' . esc_html__( 'Billing', 'wbw-membership' ) . '<select name="' . esc_attr( $f . '[period]' ) . '">';
		foreach ( WBWMEM_Plans::periods() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $p['period'], $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></label>';
		$text( 'days', __( 'Number of days (for "days")', 'wbw-membership' ), 'number', 'min="1"' );
		$text( 'listings', __( 'Property listings (0 = no limit)', 'wbw-membership' ), 'number', 'min="0"' );
		$text( 'featured', __( 'Featured listings each period', 'wbw-membership' ), 'number', 'min="0"' );
		$text( 'duration', __( 'Listing stays live, days (0 = always)', 'wbw-membership' ), 'number', 'min="0"' );
		$text( 'photos', __( 'Photos per home (0 = site setting)', 'wbw-membership' ), 'number', 'min="0" max="40"' );
		$text( 'agents', __( 'Agents per agency (0 = no limit)', 'wbw-membership' ), 'number', 'min="0"' );
		$text( 'color', __( 'Card colour (empty = site colour)', 'wbw-membership' ), 'text', 'placeholder="#0e7c66"' );
		$text( 'cta_url', __( 'Contact link (for "contact us" plans)', 'wbw-membership' ), 'url' );
		echo '</div><label style="margin-top:10px">' . esc_html__( 'Extra lines on the card (one per line)', 'wbw-membership' ) . '<textarea class="large-text" rows="2" name="' . esc_attr( $f . '[features]' ) . '">' . esc_textarea( $p['features'] ) . '</textarea></label><p class="wbwmem-checks">';
		foreach ( array( 'active' => __( 'Show this plan', 'wbw-membership' ), 'verified' => __( '"Verified" badge on listings', 'wbw-membership' ), 'instant' => __( 'Publish without review', 'wbw-membership' ), 'highlight' => __( '"Most popular" ribbon', 'wbw-membership' ) ) as $k => $l ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $f . '[' . $k . ']' ) . '" value="1" ' . checked( (int) $p[ $k ], 1, false ) . '> ' . esc_html( $l ) . '</label>';
		}
		if ( ! $new ) {
			echo '<label style="color:#b32d2e"><input type="checkbox" name="' . esc_attr( $f . '[delete]' ) . '" value="1"> ' . esc_html__( 'Delete this plan', 'wbw-membership' ) . '</label>';
		}
		echo '</p></div>';
	}

	private static function plans() {
		echo '<p>' . esc_html__( 'Each plan sets what a member can do. Changes apply to members on the plan straight away; prices apply to the next payment.', 'wbw-membership' ) . ' <code>[wbw_membership_plans]</code></p>';
		foreach ( WBWMEM_Plans::all() as $id => $p ) {
			self::plan_box( $id, $p, WBWMEM_Plans::OPTION );
		}
		self::plan_box( '__new', array_merge( WBWMEM_Plans::blank(), array( 'active' => 1 ) ), WBWMEM_Plans::OPTION );
	}

	private static function settings( $s ) {
		$n = WBWMEM_Plans::SETTINGS;
		?>
		<table class="form-table" role="presentation">
			<tr><th><label for="wbwmem_base"><?php esc_html_e( 'Plan for everyone else', 'wbw-membership' ); ?></label></th><td><select id="wbwmem_base" name="<?php echo esc_attr( $n ); ?>[base_plan]"><option value=""><?php esc_html_e( '— None: members must choose a plan to list —', 'wbw-membership' ); ?></option><?php foreach ( WBWMEM_Plans::all() as $p ) : ?><option value="<?php echo esc_attr( $p['id'] ); ?>" <?php selected( $s['base_plan'], $p['id'] ); ?>><?php echo esc_html( $p['name'] ); ?></option><?php endforeach; ?></select><p class="description"><?php esc_html_e( 'Members without a paid plan, and members whose plan ended, are on this plan.', 'wbw-membership' ); ?></p></td></tr>
			<tr><th><label for="wbwmem_page"><?php esc_html_e( 'Membership page', 'wbw-membership' ); ?></label></th><td><?php wp_dropdown_pages( array( 'id' => 'wbwmem_page', 'name' => esc_attr( $n ) . '[page]', 'selected' => (int) $s['page'], 'show_option_none' => esc_html__( '— My Account tab / none —', 'wbw-membership' ), 'option_none_value' => 0 ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo $s['page'] ? '' : self::act( 'page', 0, __( 'Create the page', 'wbw-membership' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php esc_html_e( 'The page with [wbw_membership]. Emails and upgrade links point here. With WBW User Accounts, members also get a "Membership" tab.', 'wbw-membership' ); ?></p></td></tr>
			<tr><th><label for="wbwmem_rem"><?php esc_html_e( 'Reminder', 'wbw-membership' ); ?></label></th><td><input id="wbwmem_rem" type="number" min="1" max="30" class="small-text" name="<?php echo esc_attr( $n ); ?>[reminder_days]" value="<?php echo (int) $s['reminder_days']; ?>"> <?php esc_html_e( 'days before a paid plan ends', 'wbw-membership' ); ?></td></tr>
			<tr><th><?php esc_html_e( 'When a plan ends', 'wbw-membership' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[pause_extra]" value="1" <?php checked( $s['pause_extra'], 1 ); ?>> <?php esc_html_e( 'Pause the newest listings above the new limit (they come back when the member renews or upgrades)', 'wbw-membership' ); ?></label></td></tr>
			<tr><th><?php esc_html_e( 'Upgrades', 'wbw-membership' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[credit]" value="1" <?php checked( $s['credit'], 1 ); ?>> <?php esc_html_e( 'Turn the unused part of the old plan into extra days on the new plan', 'wbw-membership' ); ?></label><p class="description"><?php esc_html_e( 'Renewals add time on top of the current end date. Downgrades start when the current plan ends.', 'wbw-membership' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Emails', 'wbw-membership' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[mail]" value="1" <?php checked( $s['mail'], 1 ); ?>> <?php esc_html_e( 'Email members when a plan starts, before it ends and when it ended', 'wbw-membership' ); ?></label></td></tr>
			<tr><th><label for="wbwmem_cols"><?php esc_html_e( 'Plan cards', 'wbw-membership' ); ?></label></th><td><input id="wbwmem_cols" type="number" min="1" max="5" class="small-text" name="<?php echo esc_attr( $n ); ?>[columns]" value="<?php echo (int) $s['columns']; ?>"> <?php esc_html_e( 'per row on computers (2 on phones)', 'wbw-membership' ); ?> &nbsp; <input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $s['accent'] ); ?>"></td></tr>
		</table>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Set your plans', 'wbw-membership' ); ?></h4><p><?php esc_html_e( 'Plans tab: name, price, listings, featured listings, how long listings stay live, photos and agents.', 'wbw-membership' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Turn on payments', 'wbw-membership' ); ?></h4><p><?php esc_html_e( 'Install WBW Real Estate Payments and switch on bKash, bank transfer, SSLCommerz, Stripe or PayPal.', 'wbw-membership' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Publish the page', 'wbw-membership' ); ?></h4><p><?php esc_html_e( 'Settings → "Create the page", or add [wbw_membership] to any page. Add [wbw_membership_plans] to your pricing page.', 'wbw-membership' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Members list', 'wbw-membership' ); ?></h4><p><?php esc_html_e( 'WBW Property Submission checks the plan on every new listing: over the limit, the member is asked to upgrade.', 'wbw-membership' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'What each plan controls', 'wbw-membership' ); ?></h3>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Setting', 'wbw-membership' ); ?></th><th><?php esc_html_e( 'What happens', 'wbw-membership' ); ?></th></tr>
				<tr><td><?php esc_html_e( 'Property listings', 'wbw-membership' ); ?></td><td><?php esc_html_e( 'Live, waiting and scheduled listings count. At the limit, the submission form shows an upgrade message.', 'wbw-membership' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Featured listings', 'wbw-membership' ); ?></td><td><?php esc_html_e( 'Used by WBW Featured Property Manager: members feature listings for free up to this number each period.', 'wbw-membership' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Listing stays live', 'wbw-membership' ); ?></td><td><?php esc_html_e( 'New listings get an end date; WBW Property Manager takes them offline when it passes.', 'wbw-membership' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Photos per home', 'wbw-membership' ); ?></td><td><?php esc_html_e( 'The most photos the submission form takes.', 'wbw-membership' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Agents per agency', 'wbw-membership' ); ?></td><td><?php esc_html_e( 'With WBW Agent and Agency Manager: agency owners cannot link more agents than this.', 'wbw-membership' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Verified badge / publish without review', 'wbw-membership' ); ?></td><td><?php esc_html_e( 'Listings show the verified badge, and go live straight away without waiting for you.', 'wbw-membership' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Renew, upgrade, downgrade', 'wbw-membership' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Renew: the new period is added to the current end date', 'wbw-membership' ); ?></li>
				<li><?php esc_html_e( 'Upgrade: starts now; unused days of the old plan become extra days', 'wbw-membership' ); ?></li>
				<li><?php esc_html_e( 'Downgrade: starts when the current plan ends', 'wbw-membership' ); ?></li>
				<li><?php esc_html_e( 'Reminder email before the end; when a plan ends, listings above the new limit are paused and come back on renewal', 'wbw-membership' ); ?></li>
				<li><?php esc_html_e( 'A plan switches on only after WBW Real Estate Payments confirms the payment; a refund ends the plan', 'wbw-membership' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Shortcodes', 'wbw-membership' ); ?></h3>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-membership' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-membership' ); ?></th></tr>
				<tr><td><code>[wbw_membership]</code></td><td><?php esc_html_e( 'The member\'s plan, end date, usage bars, plans with Renew / Upgrade buttons and history.', 'wbw-membership' ); ?></td></tr>
				<tr><td><code>[wbw_membership_plans columns="4" plans="basic,pro" title="Plans"]</code></td><td><?php esc_html_e( 'Plan cards. Also a block: "WBW Membership Plans".', 'wbw-membership' ); ?></td></tr>
			</table>
			<p><a href="https://webbuilderwordpress.com/wbw-membership-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-membership' ); ?></a></p>
		</div>
		<?php
	}
}
