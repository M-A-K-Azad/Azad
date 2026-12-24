<?php
/**
 * Properties → Payments: dashboard, transactions, payment methods, settings, logs and How to Use.
 *
 * @package WBWPayments
 */

defined( 'ABSPATH' ) || exit;

class WBWPAY_Admin {

	const PAGE = 'wbwpay';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 26 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwpay_admin', array( __CLASS__, 'action' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWPAY_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $args = array(), $tab = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
		return add_query_arg( $args, admin_url( $base . self::PAGE ) ) . ( $tab ? '#' . $tab : '' );
	}

	public static function menu() {
		$t     = __( 'WBW Real Estate Payments', 'wbw-payments' );
		$s     = WBWPAY_Store::stats( '1970-01-01 00:00:00' );
		$badge = $s['waiting'] ? ' <span class="awaiting-mod">' . (int) $s['waiting'] . '</span>' : '';
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', $t, __( 'Payments', 'wbw-payments' ) . $badge, 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $t, __( 'Payments', 'wbw-payments' ) . $badge, 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( array(), 'methods' ) ) . '">' . esc_html__( 'Settings', 'wbw-payments' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWPAY_URL . 'assets/wbwre-admin.css', array(), WBWPAY_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wbwre-tabs', WBWPAY_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWPAY_VERSION, true );
		wp_add_inline_style( 'wbwre-admin', '.wbwpay-stat{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px;margin:14px 0 18px}.wbwpay-stat div{padding:14px 16px;border:1px solid #dcdcde;border-radius:12px;background:#fff}.wbwpay-stat strong{display:block;font-size:22px;line-height:1.3}.wbwpay-stat span{color:#50575e}.wbwpay-st{display:inline-block;padding:2px 9px;border-radius:99px;font-size:12px;font-weight:600;background:#f0f0f1;color:#50575e}.wbwpay-st.is-paid{background:#dcfce7;color:#166534}.wbwpay-st.is-pending{background:#fef3c7;color:#92400e}.wbwpay-st.is-failed{background:#fee4e2;color:#b42318}.wbwpay-st.is-refunded{background:#e0f2fe;color:#075985}.wbwpay-mode{display:inline-block;margin-left:6px;padding:1px 7px;border-radius:6px;font-size:11px;font-weight:700;background:#fef3c7;color:#92400e}.wbwpay-bars{display:flex;align-items:flex-end;gap:4px;height:120px;padding:10px 12px 0;border:1px solid #dcdcde;border-radius:12px;background:#fff;max-width:900px}.wbwpay-bars i{flex:1;min-height:2px;border-radius:4px 4px 0 0;background:linear-gradient(#36b37e,#0e7c66)}.wbwpay-filters{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:8px 0}.wbwpay-gw{margin:0 0 16px;padding:16px 18px;border:1px solid #dcdfe8;border-radius:14px;background:#fbfdfc}.wbwpay-gw h3{display:flex;align-items:center;gap:10px;margin:0 0 6px}.wbwpay-gw .form-table{margin-top:6px}.wbwpay-gw .form-table th{width:220px;padding:10px 10px 10px 0}.wbwpay-gw .form-table td{padding:8px 10px}.wbwpay-ok{color:#166534;font-weight:600}.wbwpay-no{color:#b42318;font-weight:600}.wbwpay-detail{margin:12px 0 18px;padding:18px 22px;border:1px solid #dcdfe8;border-radius:14px;background:#fff}.wbwpay-detail table td{vertical-align:top}.wbwpay-log td{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12px}.wbwpay-log .is-error td{background:#fef3f2}.wbwpay-log .is-warning td{background:#fffaeb}' );
	}

	public static function register() {
		register_setting( 'wbwpay_group', WBWPAY_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in  = is_array( $in ) ? $in : array();
		$old = WBWPAY_Core::options();
		$d   = WBWPAY_Core::defaults();
		$c   = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$cur = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) ( $in['currency'] ?? 'BDT' ) ) );
		$gws = array();
		foreach ( WBWPAY_Gateways::all() as $id => $g ) {
			$src         = (array) ( $in['gateways'][ $id ] ?? array() );
			$prev        = (array) ( $old['gateways'][ $id ] ?? array() );
			$gws[ $id ]  = array( 'enabled' => empty( $src['enabled'] ) ? 0 : 1 );
			foreach ( $g->fields() as $k => $f ) {
				$v = $src[ $k ] ?? '';
				if ( 'checkbox' === $f[1] ) {
					$gws[ $id ][ $k ] = empty( $v ) ? 0 : 1;
				} elseif ( 'textarea' === $f[1] ) {
					$gws[ $id ][ $k ] = sanitize_textarea_field( (string) $v );
				} elseif ( 'password' === $f[1] ) {
					// An empty password box keeps the saved key; "-" removes it.
					$v                = trim( (string) $v );
					$gws[ $id ][ $k ] = '-' === $v ? '' : ( '' === $v ? (string) ( $prev[ $k ] ?? '' ) : sanitize_text_field( $v ) );
				} else {
					$gws[ $id ][ $k ] = sanitize_text_field( (string) $v );
				}
			}
		}
		return array(
			'mode'          => 'live' === ( $in['mode'] ?? '' ) ? 'live' : 'test',
			'currency'      => 3 === strlen( $cur ) ? $cur : 'BDT',
			'symbol'        => mb_substr( sanitize_text_field( (string) ( $in['symbol'] ?? '' ) ), 0, 6 ),
			'cur_pos'       => in_array( $in['cur_pos'] ?? '', array( 'before', 'after' ), true ) ? $in['cur_pos'] : '',
			'decimals'      => min( 2, max( 0, (int) ( $in['decimals'] ?? 0 ) ) ),
			'tax_rate'      => min( 50, max( 0, (float) ( $in['tax_rate'] ?? 0 ) ) ),
			'tax_label'     => sanitize_text_field( (string) ( $in['tax_label'] ?? $d['tax_label'] ) ),
			'tax_inclusive' => empty( $in['tax_inclusive'] ) ? 0 : 1,
			'checkout_page' => absint( $in['checkout_page'] ?? 0 ),
			'history_page'  => absint( $in['history_page'] ?? 0 ),
			'business'      => sanitize_text_field( (string) ( $in['business'] ?? '' ) ),
			'address'       => sanitize_textarea_field( (string) ( $in['address'] ?? '' ) ),
			'tax_id'        => sanitize_text_field( (string) ( $in['tax_id'] ?? '' ) ),
			'inv_prefix'    => mb_substr( sanitize_text_field( (string) ( $in['inv_prefix'] ?? 'INV-' ) ), 0, 12 ),
			'inv_note'      => sanitize_textarea_field( (string) ( $in['inv_note'] ?? '' ) ),
			'accent'        => $c ? $c : $d['accent'],
			'mail_customer' => empty( $in['mail_customer'] ) ? 0 : 1,
			'mail_admin'    => empty( $in['mail_admin'] ) ? 0 : 1,
			'admin_email'   => sanitize_email( (string) ( $in['admin_email'] ?? '' ) ),
			'expire_hours'  => min( 720, max( 1, (int) ( $in['expire_hours'] ?? 48 ) ) ),
			'gateways'      => $gws,
		);
	}

	/* ------------------------------------------------------------ actions */

	private static function act( $do, $id, $label, $class = 'button button-small', $confirm = '' ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=wbwpay_admin&do=' . $do . '&id=' . (int) $id ), 'wbwpay_admin' );
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . ( $confirm ? ' onclick="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' ) . '>' . esc_html( $label ) . '</a>';
	}

	public static function action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-payments' ) );
		}
		check_admin_referer( 'wbwpay_admin' );
		$do  = isset( $_REQUEST['do'] ) ? sanitize_key( $_REQUEST['do'] ) : '';
		$id  = isset( $_REQUEST['id'] ) ? absint( $_REQUEST['id'] ) : 0;
		$txn = $id ? WBWPAY_Store::get( $id ) : null;
		$msg = 'done';
		$arg = $id ? array( 'view' => $id ) : array();
		if ( 'test' === $do ) {
			$t = WBWPAY_Core::create(
				array(
					'item_type'   => 'test',
					'description' => __( 'Test payment', 'wbw-payments' ),
					'amount'      => 'JPY' === WBWPAY_Core::currency() ? 100 : 10,
					'return_url'  => self::url(),
				)
			);
			if ( ! is_wp_error( $t ) ) {
				wp_safe_redirect( $t['checkout_url'] );
				exit;
			}
			$msg = 'error';
		} elseif ( 'clear_log' === $do ) {
			delete_option( WBWPAY_Store::LOG );
		} elseif ( $txn ) {
			switch ( $do ) {
				case 'approve':
					$msg = WBWPAY_Core::complete( $id, $txn['gateway'] ? $txn['gateway'] : 'manual', (string) ( $txn['meta']['reference'] ?? 'admin' ), null, '', 'admin' ) ? 'approved' : 'nochange';
					break;
				case 'fail':
					$msg = WBWPAY_Core::fail( $id, 'Rejected by an admin', $txn['gateway'] ) ? 'failed' : 'nochange';
					break;
				case 'cancel':
					$msg = WBWPAY_Core::cancel( $id, 'Cancelled by an admin' ) ? 'done' : 'nochange';
					break;
				case 'refund':
				case 'refund_record':
					$r   = WBWPAY_Core::refund( $id, 'By an admin', 'refund' === $do );
					$msg = is_wp_error( $r ) ? 'refund_error' : 'refunded';
					break;
				case 'resend':
					WBWPAY_Core::mail_paid( $txn );
					$msg = 'resent';
					break;
			}
		}
		wp_safe_redirect( self::url( array_merge( $arg, array( 'wbwpay_msg' => $msg ) ) ) );
		exit;
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o   = WBWPAY_Core::options();
		$n   = WBWPAY_Core::OPTION;
		$msg = isset( $_GET['wbwpay_msg'] ) ? sanitize_key( $_GET['wbwpay_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="wrap wbwre-admin">';
		$title = __( 'WBW Real Estate Payments', 'wbw-payments' );
		$tag   = __( 'Take payments for membership plans, featured listings and listing fees – with verified confirmations, invoices and a clear history.', 'wbw-payments' );
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( $title, $tag, WBWPAY_VERSION, WBWPAY_SLUG, wbwpay_licensed() );
		} else {
			echo '<hr class="wp-header-end"><div class="wbwre-hero"><div class="wbwre-logo">WBW</div><div class="wbwre-hero-t"><h1>' . esc_html( $title ) . ' <span class="wbwre-ver">v' . esc_html( WBWPAY_VERSION ) . '</span></h1><p>' . esc_html( $tag ) . '</p></div><div class="wbwre-hero-l"><span class="wbwre-pill">● ' . esc_html__( 'Free key active', 'wbw-payments' ) . '</span></div></div>';
		}
		$notes = array(
			'done'         => array( 'success', __( 'Done.', 'wbw-payments' ) ),
			'approved'     => array( 'success', __( 'Approved – the payment is marked paid and the customer got the receipt.', 'wbw-payments' ) ),
			'failed'       => array( 'success', __( 'Marked as failed.', 'wbw-payments' ) ),
			'refunded'     => array( 'success', __( 'Refunded.', 'wbw-payments' ) ),
			'refund_error' => array( 'error', __( 'The refund did not go through at the payment provider. See the log below for the reason, or use "Record refund only" after refunding in the provider\'s dashboard.', 'wbw-payments' ) ),
			'resent'       => array( 'success', __( 'Receipt sent again.', 'wbw-payments' ) ),
			'nochange'     => array( 'warning', __( 'Nothing changed – the payment\'s status had already changed.', 'wbw-payments' ) ),
			'error'        => array( 'error', __( 'Something went wrong. See the log.', 'wbw-payments' ) ),
		);
		if ( isset( $notes[ $msg ] ) ) {
			echo '<div class="notice notice-' . esc_attr( $notes[ $msg ][0] ) . ' is-dismissible"><p>' . esc_html( $notes[ $msg ][1] ) . '</p></div>';
		}
		if ( WBWPAY_Core::test_mode() ) {
			echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Test mode is on.', 'wbw-payments' ) . '</strong> ' . esc_html__( 'Payments use the sandbox / test keys and no real money is taken. Switch to live mode in Settings when you are ready.', 'wbw-payments' ) . '</p></div>';
		}
		$view = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $view ) {
			self::detail( $view );
		}
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#dashboard" class="is-active"><?php esc_html_e( 'Dashboard', 'wbw-payments' ); ?></a>
			<a href="#transactions"><?php esc_html_e( 'Transactions', 'wbw-payments' ); ?></a>
			<a href="#methods"><?php esc_html_e( 'Payment methods', 'wbw-payments' ); ?></a>
			<a href="#settings"><?php esc_html_e( 'Settings', 'wbw-payments' ); ?></a>
			<a href="#invoice"><?php esc_html_e( 'Invoices', 'wbw-payments' ); ?></a>
			<a href="#logs"><?php esc_html_e( 'Logs', 'wbw-payments' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-payments' ); ?></a>
		</nav>
		<div class="wbwre-form">
		<section class="wbwre-panel is-active" data-panel="dashboard"><?php self::dashboard(); ?></section>
		<section class="wbwre-panel" data-panel="transactions"><?php self::transactions(); ?></section>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwpay_group' ); ?>
			<section class="wbwre-panel" data-panel="methods"><?php self::methods( $o, $n ); ?></section>
			<section class="wbwre-panel" data-panel="settings"><?php self::settings( $o, $n ); ?></section>
			<section class="wbwre-panel" data-panel="invoice"><?php self::invoice_settings( $o, $n ); ?></section>
			<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-payments' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<section class="wbwre-panel" data-panel="logs"><?php self::logs(); ?></section>
		<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function status( $s ) {
		return '<span class="wbwpay-st is-' . esc_attr( $s ) . '">' . esc_html( WBWPAY_Core::statuses()[ $s ] ?? $s ) . '</span>';
	}

	private static function dashboard() {
		$month = gmdate( 'Y-m-01 00:00:00' );
		$s     = WBWPAY_Store::stats( $month );
		$all   = WBWPAY_Store::stats( '1970-01-01 00:00:00' );
		$gws   = WBWPAY_Gateways::available();
		echo '<div class="wbwpay-stat">';
		echo '<div><strong>' . esc_html( WBWPAY_Core::money( $s['revenue'] ) ) . '</strong><span>' . esc_html__( 'Taken this month', 'wbw-payments' ) . '</span></div>';
		echo '<div><strong>' . (int) $s['paid'] . '</strong><span>' . esc_html__( 'Paid this month', 'wbw-payments' ) . '</span></div>';
		echo '<div><strong>' . (int) $all['waiting'] . '</strong><span>' . esc_html__( 'Manual payments to check', 'wbw-payments' ) . '</span></div>';
		echo '<div><strong>' . (int) $s['pending'] . '</strong><span>' . esc_html__( 'Waiting for payment', 'wbw-payments' ) . '</span></div>';
		echo '<div><strong>' . (int) $s['failed'] . '</strong><span>' . esc_html__( 'Failed this month', 'wbw-payments' ) . '</span></div>';
		echo '<div><strong>' . esc_html( WBWPAY_Core::money( $s['refunds'] ) ) . '</strong><span>' . esc_html__( 'Refunded this month', 'wbw-payments' ) . '</span></div>';
		echo '</div>';
		$days = WBWPAY_Store::daily( 30 );
		$max  = max( 1, max( $days ) );
		echo '<h3>' . esc_html( WBWPAY_Core::test_mode() ? __( 'Money taken – last 30 days (test payments)', 'wbw-payments' ) : __( 'Money taken – last 30 days', 'wbw-payments' ) ) . '</h3><div class="wbwpay-bars" role="img" aria-label="' . esc_attr__( 'Money taken per day', 'wbw-payments' ) . '">';
		foreach ( $days as $d => $v ) {
			echo '<i style="height:' . esc_attr( (string) round( $v / $max * 100, 1 ) ) . '%" title="' . esc_attr( wp_date( 'j M', strtotime( $d ) ) . ': ' . WBWPAY_Core::money( $v ) ) . '"></i>';
		}
		echo '</div>';
		echo '<h3>' . esc_html__( 'Status', 'wbw-payments' ) . '</h3><table class="wbwre-table">';
		echo '<tr><th>' . esc_html__( 'Mode', 'wbw-payments' ) . '</th><td>' . ( WBWPAY_Core::test_mode() ? '<span class="wbwpay-mode">TEST</span> ' . esc_html__( 'No real money is taken.', 'wbw-payments' ) : '<span class="wbwpay-ok">' . esc_html__( 'Live – real payments', 'wbw-payments' ) . '</span>' ) . '</td></tr>';
		echo '<tr><th>' . esc_html__( 'Currency', 'wbw-payments' ) . '</th><td>' . esc_html( WBWPAY_Core::currency() . ' (' . WBWPAY_Core::money( 1250 ) . ')' ) . '</td></tr>';
		foreach ( WBWPAY_Gateways::all() as $id => $g ) {
			if ( ! $g->enabled() ) {
				$st = '<span class="description">' . esc_html__( 'Off', 'wbw-payments' ) . '</span>';
			} elseif ( ! $g->configured() ) {
				$st = '<span class="wbwpay-no">' . esc_html__( 'On, but keys or details are missing', 'wbw-payments' ) . '</span>';
			} elseif ( ! $g->supports( WBWPAY_Core::currency() ) ) {
				/* translators: %s: currency code */
				$st = '<span class="wbwpay-no">' . esc_html( sprintf( __( 'Does not take %s – hidden at checkout', 'wbw-payments' ), WBWPAY_Core::currency() ) ) . '</span>';
			} else {
				$st = '<span class="wbwpay-ok">✓ ' . esc_html__( 'Ready', 'wbw-payments' ) . '</span>';
			}
			echo '<tr><th>' . esc_html( $g->title() ) . '</th><td>' . $st . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</table>';
		echo '<p>' . ( $gws ? self::act( 'test', 0, __( 'Make a test payment', 'wbw-payments' ), 'button button-primary' ) . ' <span class="description">' . esc_html__( 'Opens the checkout with a small test amount, so you can see what customers see.', 'wbw-payments' ) . '</span>' : '<em>' . esc_html__( 'Switch on at least one payment method in "Payment methods" to take payments.', 'wbw-payments' ) . '</em>' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		list( $recent ) = WBWPAY_Store::query( array( 'per_page' => 6 ) );
		if ( $recent ) {
			echo '<h3>' . esc_html__( 'Latest payments', 'wbw-payments' ) . '</h3>';
			self::table( $recent );
		}
	}

	private static function table( $rows ) {
		$types = WBWPAY_Core::item_types();
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Payment', 'wbw-payments' ) . '</th><th>' . esc_html__( 'Customer', 'wbw-payments' ) . '</th><th>' . esc_html__( 'For', 'wbw-payments' ) . '</th><th>' . esc_html__( 'Total', 'wbw-payments' ) . '</th><th>' . esc_html__( 'Method', 'wbw-payments' ) . '</th><th>' . esc_html__( 'Status', 'wbw-payments' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$g   = WBWPAY_Gateways::get( $r['gateway'] );
			$act = '<a class="button button-small" href="' . esc_url( self::url( array( 'view' => $r['id'] ) ) ) . '">' . esc_html__( 'View', 'wbw-payments' ) . '</a>';
			if ( 'pending' === $r['status'] && 'manual' === $r['gateway'] && ! empty( $r['meta']['reference'] ) ) {
				$act .= ' ' . self::act( 'approve', $r['id'], __( 'Approve', 'wbw-payments' ), 'button button-small button-primary', __( 'Did the money arrive in your account? Approve this payment?', 'wbw-payments' ) );
			}
			echo '<tr><td><strong>' . esc_html( $r['invoice_no'] ? $r['invoice_no'] : '#' . $r['id'] ) . '</strong>' . ( 'test' === $r['mode'] ? '<span class="wbwpay-mode">TEST</span>' : '' ) . '<br><small>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $r['created'] . ' UTC' ) ) ) . '</small></td>';
			echo '<td>' . ( $r['user_id'] ? '<a href="' . esc_url( get_edit_user_link( $r['user_id'] ) ) . '">' . esc_html( $r['name'] ) . '</a>' : esc_html( $r['name'] ) ) . '<br><small>' . esc_html( $r['email'] ) . '</small></td>';
			echo '<td>' . esc_html( $r['description'] ) . '<br><small>' . esc_html( $types[ $r['item_type'] ] ?? $r['item_type'] ) . '</small></td>';
			echo '<td><strong>' . esc_html( WBWPAY_Core::money( $r['total'], $r['currency'] ) ) . '</strong></td>';
			echo '<td>' . esc_html( $g ? $g->label() : '—' ) . ( ! empty( $r['meta']['reference'] ) ? '<br><small>' . esc_html__( 'Ref:', 'wbw-payments' ) . ' ' . esc_html( $r['meta']['reference'] ) . '</small>' : '' ) . '</td>';
			echo '<td>' . self::status( $r['status'] ) . '</td><td>' . $act . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table>';
	}

	private static function transactions() {
		$args = array(
			'status'    => isset( $_GET['st'] ) ? sanitize_key( $_GET['st'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'gateway'   => isset( $_GET['gw'] ) ? sanitize_key( $_GET['gw'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'item_type' => isset( $_GET['it'] ) ? sanitize_key( $_GET['it'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			's'         => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification
			'paged'     => isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1, // phpcs:ignore WordPress.Security.NonceVerification
			'per_page'  => 25,
		);
		echo '<form method="get" class="wbwpay-filters">';
		foreach ( array( 'post_type' => post_type_exists( 'wbw_property' ) ? 'wbw_property' : '', 'page' => self::PAGE ) as $k => $v ) {
			echo $v ? '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">' : ''; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '<input type="search" name="s" value="' . esc_attr( $args['s'] ) . '" placeholder="' . esc_attr__( 'Name, email, invoice or reference', 'wbw-payments' ) . '">';
		$sel = static function ( $name, $cur, $all, $any ) {
			echo '<select name="' . esc_attr( $name ) . '"><option value="">' . esc_html( $any ) . '</option>';
			foreach ( $all as $k => $l ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
			echo '</select>';
		};
		$sel( 'st', $args['status'], WBWPAY_Core::statuses(), __( 'Any status', 'wbw-payments' ) );
		$sel( 'gw', $args['gateway'], array_map( static function ( $g ) { return $g->label(); }, WBWPAY_Gateways::all() ), __( 'Any method', 'wbw-payments' ) );
		$sel( 'it', $args['item_type'], WBWPAY_Core::item_types(), __( 'Anything', 'wbw-payments' ) );
		echo '<button class="button">' . esc_html__( 'Filter', 'wbw-payments' ) . '</button></form>';
		list( $rows, $total, $pages ) = WBWPAY_Store::query( $args );
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No payments yet. When someone buys a plan or a featured listing, it appears here.', 'wbw-payments' ) . '</p>';
			return;
		}
		/* translators: %d: number */
		echo '<p class="description">' . esc_html( sprintf( _n( '%d payment', '%d payments', $total, 'wbw-payments' ), $total ) ) . '</p>';
		self::table( $rows );
		if ( $pages > 1 ) {
			echo '<p>' . paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ) . '#transactions', 'current' => $args['paged'], 'total' => $pages ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	private static function detail( $id ) {
		$t = WBWPAY_Store::get( $id );
		if ( ! $t ) {
			return;
		}
		$g = WBWPAY_Gateways::get( $t['gateway'] );
		echo '<div class="wbwpay-detail"><h2 style="margin-top:0">' . esc_html( $t['invoice_no'] ? $t['invoice_no'] : __( 'Payment', 'wbw-payments' ) . ' #' . $t['id'] ) . ' ' . self::status( $t['status'] ) . ( 'test' === $t['mode'] ? '<span class="wbwpay-mode">TEST</span>' : '' ) . '</h2><table class="wbwre-table">'; // phpcs:ignore WordPress.Security.EscapeOutput
		$rows = array(
			__( 'For', 'wbw-payments' )            => esc_html( $t['description'] ) . ( $t['property_id'] && get_post( $t['property_id'] ) ? ' – <a href="' . esc_url( get_edit_post_link( $t['property_id'] ) ) . '">' . esc_html( get_the_title( $t['property_id'] ) ) . '</a>' : '' ),
			__( 'Customer', 'wbw-payments' )       => esc_html( $t['name'] . ' <' . $t['email'] . '>' ),
			__( 'Amount', 'wbw-payments' )         => esc_html( WBWPAY_Core::money( $t['amount'], $t['currency'] ) . ( $t['tax'] > 0 ? ' + ' . WBWPAY_Core::money( $t['tax'], $t['currency'] ) . ' ' . WBWPAY_Core::options()['tax_label'] : '' ) . ' = ' . WBWPAY_Core::money( $t['total'], $t['currency'] ) ),
			__( 'Method', 'wbw-payments' )         => esc_html( $g ? $g->title() : '—' ),
			__( 'Provider reference', 'wbw-payments' ) => esc_html( $t['gateway_ref'] ? $t['gateway_ref'] : '—' ),
			__( 'Created', 'wbw-payments' )        => esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $t['created'] . ' UTC' ) ) ),
			__( 'Paid', 'wbw-payments' )           => $t['paid'] ? esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $t['paid'] . ' UTC' ) ) ) : '—',
		);
		if ( ! empty( $t['meta']['reference'] ) ) {
			$rows[ __( 'Customer\'s reference', 'wbw-payments' ) ] = '<code>' . esc_html( $t['meta']['reference'] ) . '</code>' . ( ! empty( $t['meta']['sender'] ) ? ' ' . esc_html__( 'from', 'wbw-payments' ) . ' ' . esc_html( $t['meta']['sender'] ) : '' ) . ' · ' . esc_html__( 'code', 'wbw-payments' ) . ' <code>' . esc_html( strtoupper( substr( $t['uuid'], 0, 8 ) ) ) . '</code>';
		}
		if ( ! empty( $t['meta']['risk'] ) ) {
			$rows[ __( 'Risk', 'wbw-payments' ) ] = '<span class="wbwpay-no">' . esc_html( $t['meta']['risk'] ) . '</span>';
		}
		foreach ( $rows as $k => $v ) {
			echo '<tr><th>' . esc_html( $k ) . '</th><td>' . $v . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</table><p>';
		echo '<a class="button" target="_blank" href="' . esc_url( WBWPAY_Core::invoice_url( $t ) ) . '">' . esc_html__( 'Invoice / receipt', 'wbw-payments' ) . '</a> ';
		if ( 'pending' === $t['status'] || 'failed' === $t['status'] ) {
			echo self::act( 'approve', $id, __( 'Mark as paid', 'wbw-payments' ), 'button button-primary', __( 'Only do this when the money is really in your account. Mark as paid?', 'wbw-payments' ) ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput
			echo 'pending' === $t['status'] ? self::act( 'fail', $id, __( 'Reject (not received)', 'wbw-payments' ), 'button' ) . ' ' : ''; // phpcs:ignore WordPress.Security.EscapeOutput
			echo self::act( 'cancel', $id, __( 'Cancel', 'wbw-payments' ), 'button' ); // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( 'paid' === $t['status'] ) {
			if ( $g && in_array( $t['gateway'], array( 'stripe', 'paypal', 'woocommerce' ), true ) ) {
				/* translators: %s: provider */
				echo self::act( 'refund', $id, sprintf( __( 'Refund through %s', 'wbw-payments' ), $g->label() ), 'button', __( 'Send the money back to the customer now?', 'wbw-payments' ) ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo self::act( 'refund_record', $id, __( 'Record refund only', 'wbw-payments' ), 'button', __( 'Use this after you sent the money back yourself. Record the refund?', 'wbw-payments' ) ) . ' '; // phpcs:ignore WordPress.Security.EscapeOutput
			echo self::act( 'resend', $id, __( 'Email receipt again', 'wbw-payments' ), 'button' ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo ' <a class="button-link" href="' . esc_url( self::url() ) . '">' . esc_html__( 'Close', 'wbw-payments' ) . '</a></p>';
		$log = WBWPAY_Store::logs( $id );
		if ( $log ) {
			echo '<h4>' . esc_html__( 'History', 'wbw-payments' ) . '</h4><ul>';
			foreach ( array_reverse( $log ) as $l ) {
				echo '<li><small>' . esc_html( wp_date( 'j M H:i', $l[0] ) ) . '</small> ' . esc_html( $l[4] ) . '</li>';
			}
			echo '</ul>';
		}
		echo '</div>';
	}

	private static function field( $name, $value, $f ) {
		list( $label, $type, $help ) = $f;
		$id = 'wbwpay_' . md5( $name );
		echo '<tr><th><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'checkbox' === $type ) {
			echo '<label><input id="' . esc_attr( $id ) . '" type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( $value, 1, false ) . '> ' . esc_html( $help ) . '</label>';
			$help = '';
		} elseif ( 'textarea' === $type ) {
			echo '<textarea id="' . esc_attr( $id ) . '" class="large-text" rows="4" name="' . esc_attr( $name ) . '">' . esc_textarea( (string) $value ) . '</textarea>';
		} elseif ( 'password' === $type ) {
			echo '<input id="' . esc_attr( $id ) . '" type="password" class="regular-text" autocomplete="new-password" name="' . esc_attr( $name ) . '" value="" placeholder="' . esc_attr( $value ? __( '•••••• saved – leave empty to keep', 'wbw-payments' ) : $help ) . '">';
			$help = $value ? __( 'Type "-" to remove the saved key.', 'wbw-payments' ) : '';
		} else {
			echo '<input id="' . esc_attr( $id ) . '" type="text" class="regular-text" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '">';
		}
		echo $help ? '<p class="description">' . esc_html( $help ) . '</p>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</td></tr>';
	}

	private static function methods( $o, $n ) {
		echo '<p>' . esc_html__( 'Switch on the ways customers can pay. Only methods that are switched on, set up and able to take your currency appear at checkout.', 'wbw-payments' ) . '</p>';
		foreach ( WBWPAY_Gateways::all() as $id => $g ) {
			$v = (array) ( $o['gateways'][ $id ] ?? array() );
			echo '<div class="wbwpay-gw"><h3><label><input type="checkbox" name="' . esc_attr( $n . '[gateways][' . $id . '][enabled]' ) . '" value="1" ' . checked( ! empty( $v['enabled'] ), true, false ) . '> ' . esc_html( $g->title() ) . '</label>' . ( $g->ready() ? ( $g->supports( WBWPAY_Core::currency() ) ? ' <span class="wbwpay-ok">✓</span>' : ' <span class="wbwpay-no">' . esc_html( WBWPAY_Core::currency() ) . ' ✗</span>' ) : '' ) . '</h3><p class="description">' . esc_html( $g->about() ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( $g->fields() ) {
				echo '<table class="form-table" role="presentation">';
				foreach ( $g->fields() as $k => $f ) {
					self::field( $n . '[gateways][' . $id . '][' . $k . ']', $v[ $k ] ?? ( 'ask_ref' === $k ? 1 : '' ), $f );
				}
				if ( in_array( $id, array( 'stripe', 'paypal', 'sslcommerz' ), true ) ) {
					echo '<tr><th>' . esc_html( 'sslcommerz' === $id ? __( 'IPN URL', 'wbw-payments' ) : __( 'Webhook URL', 'wbw-payments' ) ) . '</th><td><code>' . esc_html( WBWPAY_Gateways::webhook_url( $id ) ) . '</code></td></tr>';
				}
				echo '</table>';
			}
			echo '</div>';
		}
	}

	private static function settings( $o, $n ) {
		?>
		<table class="form-table" role="presentation">
			<tr><th><?php esc_html_e( 'Mode', 'wbw-payments' ); ?></th><td><label><input type="radio" name="<?php echo esc_attr( $n ); ?>[mode]" value="test" <?php checked( 'live' !== $o['mode'] ); ?>> <?php esc_html_e( 'Test – sandbox keys, no real money', 'wbw-payments' ); ?></label><br><label><input type="radio" name="<?php echo esc_attr( $n ); ?>[mode]" value="live" <?php checked( 'live' === $o['mode'] ); ?>> <?php esc_html_e( 'Live – real payments', 'wbw-payments' ); ?></label></td></tr>
			<tr><th><label for="wbwpay_cur"><?php esc_html_e( 'Currency', 'wbw-payments' ); ?></label></th><td><input id="wbwpay_cur" type="text" class="small-text" maxlength="3" name="<?php echo esc_attr( $n ); ?>[currency]" value="<?php echo esc_attr( $o['currency'] ); ?>" style="text-transform:uppercase"> <span class="description"><?php esc_html_e( 'Three-letter code: BDT, USD, EUR, GBP, INR…', 'wbw-payments' ); ?></span>
				<p><label><?php esc_html_e( 'Symbol', 'wbw-payments' ); ?> <input type="text" class="small-text" name="<?php echo esc_attr( $n ); ?>[symbol]" value="<?php echo esc_attr( $o['symbol'] ); ?>" placeholder="<?php echo esc_attr( WBWPAY_Core::symbols()[ WBWPAY_Core::currency() ] ?? '' ); ?>"></label> &nbsp; <label><select name="<?php echo esc_attr( $n ); ?>[cur_pos]"><option value=""><?php esc_html_e( 'Position like Property Manager', 'wbw-payments' ); ?></option><option value="before" <?php selected( $o['cur_pos'], 'before' ); ?>><?php esc_html_e( 'Before (৳ 500)', 'wbw-payments' ); ?></option><option value="after" <?php selected( $o['cur_pos'], 'after' ); ?>><?php esc_html_e( 'After (500 €)', 'wbw-payments' ); ?></option></select></label> &nbsp; <label><?php esc_html_e( 'Decimals', 'wbw-payments' ); ?> <select name="<?php echo esc_attr( $n ); ?>[decimals]"><?php foreach ( array( 0, 2 ) as $d ) : ?><option value="<?php echo (int) $d; ?>" <?php selected( (int) $o['decimals'], $d ); ?>><?php echo (int) $d; ?></option><?php endforeach; ?></select></label></p></td></tr>
			<tr><th><label for="wbwpay_tax"><?php esc_html_e( 'Tax', 'wbw-payments' ); ?></label></th><td><input id="wbwpay_tax" type="number" min="0" max="50" step="0.01" class="small-text" name="<?php echo esc_attr( $n ); ?>[tax_rate]" value="<?php echo esc_attr( (string) $o['tax_rate'] ); ?>"> % &nbsp; <label><?php esc_html_e( 'called', 'wbw-payments' ); ?> <input type="text" class="small-text" name="<?php echo esc_attr( $n ); ?>[tax_label]" value="<?php echo esc_attr( $o['tax_label'] ); ?>"></label>
				<p><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[tax_inclusive]" value="1" <?php checked( $o['tax_inclusive'], 1 ); ?>> <?php esc_html_e( 'Prices already include the tax (the invoice shows the tax part)', 'wbw-payments' ); ?></label></p><p class="description"><?php esc_html_e( '0 = no tax line. Otherwise the tax is added to plan and promotion prices at checkout.', 'wbw-payments' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Pages', 'wbw-payments' ); ?></th><td>
				<p><label><?php esc_html_e( 'Checkout', 'wbw-payments' ); ?> <?php wp_dropdown_pages( array( 'name' => esc_attr( $n ) . '[checkout_page]', 'selected' => (int) $o['checkout_page'], 'show_option_none' => esc_html__( '— Home page —', 'wbw-payments' ), 'option_none_value' => 0 ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></label></p>
				<p><label><?php esc_html_e( 'My payments', 'wbw-payments' ); ?> <?php wp_dropdown_pages( array( 'name' => esc_attr( $n ) . '[history_page]', 'selected' => (int) $o['history_page'], 'show_option_none' => esc_html__( '— None —', 'wbw-payments' ), 'option_none_value' => 0 ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></label></p>
				<p class="description"><?php esc_html_e( 'Made for you on the first run, with [wbw_checkout] and [wbw_payment_history]. With WBW User Accounts, members also see a "Payments" tab in My Account.', 'wbw-payments' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Emails', 'wbw-payments' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[mail_customer]" value="1" <?php checked( $o['mail_customer'], 1 ); ?>> <?php esc_html_e( 'Send the customer a receipt with the invoice link', 'wbw-payments' ); ?></label><br><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[mail_admin]" value="1" <?php checked( $o['mail_admin'], 1 ); ?>> <?php esc_html_e( 'Email me about new payments and manual payments to check', 'wbw-payments' ); ?></label>
				<p><input type="email" class="regular-text" name="<?php echo esc_attr( $n ); ?>[admin_email]" value="<?php echo esc_attr( $o['admin_email'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"></p></td></tr>
			<tr><th><label for="wbwpay_exp"><?php esc_html_e( 'Unpaid payments', 'wbw-payments' ); ?></label></th><td><?php esc_html_e( 'Cancel after', 'wbw-payments' ); ?> <input id="wbwpay_exp" type="number" min="1" max="720" class="small-text" name="<?php echo esc_attr( $n ); ?>[expire_hours]" value="<?php echo (int) $o['expire_hours']; ?>"> <?php esc_html_e( 'hours', 'wbw-payments' ); ?><p class="description"><?php esc_html_e( 'Manual payments with a reference are never cancelled automatically.', 'wbw-payments' ); ?></p></td></tr>
		</table>
		<?php
	}

	private static function invoice_settings( $o, $n ) {
		?>
		<p><?php esc_html_e( 'Every payment has a printable invoice (before paying) and receipt (after). Customers get the link by email and in their payment history.', 'wbw-payments' ); ?></p>
		<table class="form-table" role="presentation">
			<tr><th><label for="wbwpay_biz"><?php esc_html_e( 'Business name', 'wbw-payments' ); ?></label></th><td><input id="wbwpay_biz" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[business]" value="<?php echo esc_attr( $o['business'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></td></tr>
			<tr><th><label for="wbwpay_addr"><?php esc_html_e( 'Address', 'wbw-payments' ); ?></label></th><td><textarea id="wbwpay_addr" class="large-text" rows="3" name="<?php echo esc_attr( $n ); ?>[address]"><?php echo esc_textarea( $o['address'] ); ?></textarea></td></tr>
			<tr><th><label for="wbwpay_tid"><?php esc_html_e( 'VAT / tax number', 'wbw-payments' ); ?></label></th><td><input id="wbwpay_tid" type="text" class="regular-text" name="<?php echo esc_attr( $n ); ?>[tax_id]" value="<?php echo esc_attr( $o['tax_id'] ); ?>"></td></tr>
			<tr><th><label for="wbwpay_pre"><?php esc_html_e( 'Invoice number starts with', 'wbw-payments' ); ?></label></th><td><input id="wbwpay_pre" type="text" class="small-text" name="<?php echo esc_attr( $n ); ?>[inv_prefix]" value="<?php echo esc_attr( $o['inv_prefix'] ); ?>"> <span class="description"><?php echo esc_html( sprintf( /* translators: %s: example */ __( 'Example: %s', 'wbw-payments' ), WBWPAY_Core::invoice_no( 7 ) ) ); ?></span></td></tr>
			<tr><th><label for="wbwpay_note"><?php esc_html_e( 'Note at the bottom', 'wbw-payments' ); ?></label></th><td><textarea id="wbwpay_note" class="large-text" rows="2" name="<?php echo esc_attr( $n ); ?>[inv_note]"><?php echo esc_textarea( $o['inv_note'] ); ?></textarea></td></tr>
			<tr><th><?php esc_html_e( 'Colour', 'wbw-payments' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"><p class="description"><?php esc_html_e( 'Used on the invoice and the checkout buttons. The logo comes from Appearance → Site logo (or the site icon).', 'wbw-payments' ); ?></p></td></tr>
		</table>
		<?php
	}

	private static function logs() {
		$log = WBWPAY_Store::logs();
		echo '<p>' . esc_html__( 'Every step of every payment: started, confirmed, webhooks, refunds and errors. Keys and card details are never written here.', 'wbw-payments' ) . ' ' . ( $log ? self::act( 'clear_log', 0, __( 'Clear the log', 'wbw-payments' ), 'button button-small', __( 'Clear the whole log?', 'wbw-payments' ) ) : '' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( ! $log ) {
			echo '<p><em>' . esc_html__( 'Nothing logged yet.', 'wbw-payments' ) . '</em></p>';
			return;
		}
		echo '<table class="widefat wbwpay-log"><thead><tr><th>' . esc_html__( 'Time', 'wbw-payments' ) . '</th><th>' . esc_html__( 'Level', 'wbw-payments' ) . '</th><th>' . esc_html__( 'Payment', 'wbw-payments' ) . '</th><th>' . esc_html__( 'Method', 'wbw-payments' ) . '</th><th>' . esc_html__( 'Message', 'wbw-payments' ) . '</th></tr></thead><tbody>';
		foreach ( array_slice( $log, 0, 150 ) as $l ) {
			echo '<tr class="is-' . esc_attr( $l[1] ) . '"><td>' . esc_html( wp_date( 'Y-m-d H:i:s', $l[0] ) ) . '</td><td>' . esc_html( $l[1] ) . '</td><td>' . ( $l[2] ? '<a href="' . esc_url( self::url( array( 'view' => $l[2] ) ) ) . '">#' . (int) $l[2] . '</a>' : '' ) . '</td><td>' . esc_html( $l[3] ) . '</td><td>' . esc_html( $l[4] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Choose payment methods', 'wbw-payments' ); ?></h4><p><?php esc_html_e( 'Payment methods tab: switch on bKash / bank transfer (no setup), SSLCommerz, Stripe, PayPal or WooCommerce and paste the test keys.', 'wbw-payments' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Set currency and tax', 'wbw-payments' ); ?></h4><p><?php esc_html_e( 'Settings tab: currency code, VAT if you charge it, and your business details for invoices.', 'wbw-payments' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Make a test payment', 'wbw-payments' ); ?></h4><p><?php esc_html_e( 'Dashboard → "Make a test payment". Pay with a test card or sandbox account and watch it turn Paid.', 'wbw-payments' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Go live', 'wbw-payments' ); ?></h4><p><?php esc_html_e( 'Paste the live keys, add the webhook URLs in Stripe / PayPal, then switch Mode to Live.', 'wbw-payments' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'What customers pay for', 'wbw-payments' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Membership plans – WBW Real Estate Membership sends buyers here and switches the plan on when the payment is confirmed', 'wbw-payments' ); ?></li>
				<li><?php esc_html_e( 'Featured listings – WBW Featured Property Manager sells 7, 15 or 30 days on top', 'wbw-payments' ); ?></li>
				<li><?php esc_html_e( 'Your own code: wbw_payments_create( array( \'amount\' => 500, \'description\' => \'…\', \'item_type\' => \'listing\' ) ) gives a checkout URL; listen to the wbwpay_payment_completed action', 'wbw-payments' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Safe by design', 'wbw-payments' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'A payment counts as paid only when the provider confirms it to this server: signed Stripe webhooks or a Stripe lookup, PayPal capture on the server, the SSLCommerz validation API, WooCommerce\'s own order status, or your Approve click', 'wbw-payments' ); ?></li>
				<li><?php esc_html_e( 'The paid amount and currency are checked against the order before anything is switched on', 'wbw-payments' ); ?></li>
				<li><?php esc_html_e( 'Each payment is processed once, even when the provider sends the same webhook several times', 'wbw-payments' ); ?></li>
				<li><?php esc_html_e( 'Card and wallet details are entered on the provider\'s secure page, never on your site', 'wbw-payments' ); ?></li>
				<li><?php esc_html_e( 'Secret keys are not shown again after saving and are never written to the log', 'wbw-payments' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Shortcodes', 'wbw-payments' ); ?></h3>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-payments' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-payments' ); ?></th></tr>
				<tr><td><code>[wbw_checkout]</code></td><td><?php esc_html_e( 'The checkout: order summary, payment methods, manual payment form and the result. Put it on one page only.', 'wbw-payments' ); ?></td></tr>
				<tr><td><code>[wbw_payment_history]</code></td><td><?php esc_html_e( 'The logged-in member\'s payments with receipts and "Pay now" links.', 'wbw-payments' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Test cards and accounts', 'wbw-payments' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Stripe: card 4242 4242 4242 4242, any future date, any CVC', 'wbw-payments' ); ?></li>
				<li><?php esc_html_e( 'PayPal: a personal sandbox account from developer.paypal.com → Sandbox accounts', 'wbw-payments' ); ?></li>
				<li><?php esc_html_e( 'SSLCommerz sandbox: pick any test method on their page and follow the shown test details', 'wbw-payments' ); ?></li>
			</ul>
			<p><a href="https://webbuilderwordpress.com/wbw-payments-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-payments' ); ?></a></p>
		</div>
		<?php
	}
}
