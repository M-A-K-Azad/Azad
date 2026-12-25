<?php
/**
 * Properties → Verification: review queue, review screen, settings and How to Use.
 *
 * @package WBWVerification
 */

defined( 'ABSPATH' ) || exit;

class WBWPV_Admin {

	const PAGE = 'wbwpv';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 28 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwpv_decide', array( __CLASS__, 'handle_decide' ) );
		add_action( 'admin_post_wbwpv_admin_deldoc', array( __CLASS__, 'handle_deldoc' ) );
		add_action( 'admin_post_wbwpv_delete_app', array( __CLASS__, 'handle_delete_app' ) );
		add_action( 'admin_post_wbwpv_make_page', array( __CLASS__, 'handle_make_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWPV_FILE ), array( __CLASS__, 'action_links' ) );
	}

	private static function base() {
		return post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'options-general.php?page=';
	}

	public static function url( $args = array(), $tab = '' ) {
		return add_query_arg( $args, admin_url( self::base() . self::PAGE ) ) . ( $tab ? '#' . $tab : '' );
	}

	public static function review_url( $id ) {
		return self::url( array( 'view' => (int) $id ) );
	}

	public static function menu() {
		$n     = WBWPV_Core::count( 'pending' );
		$label = __( 'Verification', 'wbw-property-verification' ) . ( $n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : '' );
		$t     = __( 'WBW Property Verification', 'wbw-property-verification' );
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', $t, $label, WBWPV_Core::CAP, self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_options_page( $t, $label, WBWPV_Core::CAP, self::PAGE, array( __CLASS__, 'page' ) );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Review queue', 'wbw-property-verification' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWPV_URL . 'assets/wbwre-admin.css', array(), WBWPV_VERSION );
		wp_enqueue_style( 'wbwpv-admin', WBWPV_URL . 'assets/admin.css', array( 'wbwre-admin' ), WBWPV_VERSION );
		wp_enqueue_script( 'wbwre-tabs', WBWPV_URL . 'assets/wbwre-tabs.js', array( 'jquery' ), WBWPV_VERSION, true );
	}

	/* ------------------------------------------------------------ settings */

	public static function register() {
		register_setting( 'wbwpv_group', WBWPV_Core::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in     = is_array( $in ) ? $in : array();
		$def    = WBWPV_Core::defaults();
		$checks = array();
		foreach ( array_keys( WBWPV_Core::types() ) as $t ) {
			$lines        = array_filter( array_map( 'sanitize_text_field', explode( "\n", (string) ( $in['checks'][ $t ] ?? '' ) ) ) );
			$checks[ $t ] = $lines ? implode( "\n", $lines ) : $def['checks'][ $t ];
		}
		return array(
			'types'      => array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['types'] ?? array() ) ), array_keys( WBWPV_Core::types() ) ) ),
			'checks'     => $checks,
			'months'     => max( 0, min( 120, (int) ( $in['months'] ?? 12 ) ) ),
			'remind'     => max( 0, min( 180, (int) ( $in['remind'] ?? 30 ) ) ),
			'max_mb'     => max( 1, min( 50, (int) ( $in['max_mb'] ?? 5 ) ) ),
			'max_files'  => max( 1, min( 20, (int) ( $in['max_files'] ?? 6 ) ) ),
			'purge_days' => max( 0, min( 3650, (int) ( $in['purge_days'] ?? 30 ) ) ),
			'roles'      => array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['roles'] ?? array() ) ), array_keys( wp_roles()->get_names() ) ) ),
			'show_box'   => empty( $in['show_box'] ) ? 0 : 1,
			'disclaimer' => sanitize_textarea_field( $in['disclaimer'] ?? '' ) ? sanitize_textarea_field( $in['disclaimer'] ) : $def['disclaimer'],
			'notify'     => sanitize_email( $in['notify'] ?? '' ),
			'form_page'  => absint( $in['form_page'] ?? 0 ),
		);
	}

	private static function hero() {
		$title = __( 'WBW Property Verification', 'wbw-property-verification' );
		$tag   = __( 'Review owners, agents, agencies and property documents – and show exactly what was checked.', 'wbw-property-verification' );
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( $title, $tag, WBWPV_VERSION, WBWPV_SLUG, wbwpv_licensed() );
			return;
		}
		echo '<hr class="wp-header-end"><div class="wbwre-hero"><div class="wbwre-logo">WBW</div><div class="wbwre-hero-t"><h1>' . esc_html( $title ) . ' <span class="wbwre-ver">v' . esc_html( WBWPV_VERSION ) . '</span></h1><p>' . esc_html( $tag ) . '</p></div></div>';
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( WBWPV_Core::CAP ) ) {
			return;
		}
		echo '<div class="wrap wbwre-admin wbwpv-admin">';
		self::hero();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0;
		if ( $view ) {
			self::review( $view );
			echo '</div>';
			return;
		}
		self::flash();
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#queue" class="is-active"><?php esc_html_e( 'Review queue', 'wbw-property-verification' ); ?></a>
			<a href="#all"><?php esc_html_e( 'All requests', 'wbw-property-verification' ); ?></a>
			<?php if ( current_user_can( 'manage_options' ) ) : ?><a href="#settings"><?php esc_html_e( 'Settings', 'wbw-property-verification' ); ?></a><?php endif; ?>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-property-verification' ); ?></a>
		</nav>
		<div class="wbwre-form">
			<section class="wbwre-panel is-active" data-panel="queue">
				<div class="wbwpv-tiles">
					<?php
					foreach ( array( 'pending', 'more', 'approved', 'rejected', 'expired' ) as $s ) {
						echo '<div class="s-' . esc_attr( $s ) . '"><strong>' . (int) WBWPV_Core::count( $s ) . '</strong><span>' . esc_html( WBWPV_Core::statuses()[ $s ] ) . '</span></div>';
					}
					?>
				</div>
				<h3><?php esc_html_e( 'Waiting for review', 'wbw-property-verification' ); ?></h3>
				<?php self::table( WBWPV_Core::query( array( 'status' => 'pending', 'number' => 200 ) ), __( 'Nothing to review. 🎉', 'wbw-property-verification' ) ); ?>
				<h3><?php esc_html_e( 'Waiting for the applicant', 'wbw-property-verification' ); ?></h3>
				<?php self::table( WBWPV_Core::query( array( 'status' => 'more', 'number' => 200 ) ), __( 'No requests are waiting for more documents.', 'wbw-property-verification' ) ); ?>
				<h3><?php esc_html_e( 'Ending in the next 30 days', 'wbw-property-verification' ); ?></h3>
				<?php
				$soon = array_filter(
					WBWPV_Core::query( array( 'status' => 'approved', 'number' => 500 ) ),
					static function ( $id ) {
						$e = (int) get_post_meta( $id, '_wbwpv_expires', true );
						return $e && $e < time() + 30 * DAY_IN_SECONDS;
					}
				);
				self::table( $soon, __( 'No verification ends soon.', 'wbw-property-verification' ) );
				?>
			</section>
			<section class="wbwre-panel" data-panel="all">
				<?php self::table( WBWPV_Core::query( array( 'number' => 300 ) ), __( 'No requests yet. Put [wbw_verification] on a page, or turn on the Verification tab of WBW User Accounts.', 'wbw-property-verification' ), true ); ?>
			</section>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<section class="wbwre-panel" data-panel="settings"><?php self::settings(); ?></section>
			<?php endif; ?>
			<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div>
		</div>
		<?php
	}

	private static function flash() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$k    = isset( $_GET['wbwpv_msg'] ) ? sanitize_key( wp_unslash( $_GET['wbwpv_msg'] ) ) : '';
		$msgs = array(
			'approved' => __( 'Approved. The verified badge is now shown.', 'wbw-property-verification' ),
			'rejected' => __( 'Marked as not approved. The applicant was emailed.', 'wbw-property-verification' ),
			'more'     => __( 'The applicant was asked for more documents.', 'wbw-property-verification' ),
			'revoked'  => __( 'Verification withdrawn. The badge was removed.', 'wbw-property-verification' ),
			'deldoc'   => __( 'Document deleted securely.', 'wbw-property-verification' ),
			'deleted'  => __( 'Request and documents deleted.', 'wbw-property-verification' ),
			'nocheck'  => __( 'Tick at least one check that you really did before approving.', 'wbw-property-verification' ),
			'page'     => __( 'Page created.', 'wbw-property-verification' ),
		);
		if ( isset( $msgs[ $k ] ) ) {
			echo '<div class="notice notice-' . ( 'nocheck' === $k ? 'error' : 'success' ) . ' is-dismissible"><p>' . esc_html( $msgs[ $k ] ) . '</p></div>';
		}
	}

	private static function chip( $s ) {
		return '<span class="wbwpv-chip s-' . esc_attr( $s ) . '">' . esc_html( WBWPV_Core::statuses()[ $s ] ?? $s ) . '</span>';
	}

	private static function table( $ids, $empty, $status_col = false ) {
		if ( ! $ids ) {
			echo '<p class="wbwpv-muted">' . esc_html( $empty ) . '</p>';
			return;
		}
		$types = WBWPV_Core::types();
		echo '<table class="widefat striped wbwpv-table"><thead><tr><th>' . esc_html__( 'Request', 'wbw-property-verification' ) . '</th><th>' . esc_html__( 'Applicant', 'wbw-property-verification' ) . '</th><th>' . esc_html__( 'Documents', 'wbw-property-verification' ) . '</th><th>' . esc_html__( 'Sent', 'wbw-property-verification' ) . '</th><th>' . esc_html__( 'Status', 'wbw-property-verification' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $ids as $id ) {
			$a = WBWPV_Core::get( $id );
			$u = get_userdata( $a['user'] );
			echo '<tr><td><strong>' . esc_html( $types[ $a['type'] ][0] ?? $a['type'] ) . '</strong><br>' . esc_html( WBWPV_Core::subject_name( $a ) ) . '</td><td>' . esc_html( $u ? $u->display_name : '—' ) . ( $u ? '<br><small>' . esc_html( $u->user_email ) . '</small>' : '' ) . '</td><td>' . count( $a['docs'] ) . '</td><td>' . esc_html( human_time_diff( $a['created'] ) ) . '</td><td>' . self::chip( $a['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput
			if ( 'approved' === $a['status'] && $a['expires'] ) {
				/* translators: %s: date */
				echo '<br><small>' . esc_html( sprintf( __( 'until %s', 'wbw-property-verification' ), date_i18n( get_option( 'date_format' ), $a['expires'] ) ) ) . '</small>';
			}
			echo '</td><td><a class="button button-primary" href="' . esc_url( self::review_url( $id ) ) . '">' . esc_html( in_array( $a['status'], array( 'pending', 'more' ), true ) ? __( 'Review', 'wbw-property-verification' ) : __( 'Open', 'wbw-property-verification' ) ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
	}

	/* ------------------------------------------------------------ review */

	private static function review( $id ) {
		$a = WBWPV_Core::get( $id );
		echo '<p><a href="' . esc_url( self::url() ) . '">← ' . esc_html__( 'Back to the review queue', 'wbw-property-verification' ) . '</a></p>';
		self::flash();
		if ( ! $a ) {
			echo '<p>' . esc_html__( 'This request does not exist.', 'wbw-property-verification' ) . '</p>';
			return;
		}
		$types  = WBWPV_Core::types();
		$u      = get_userdata( $a['user'] );
		$f      = $a['fields'];
		$docs   = self::doc_types();
		$o      = WBWPV_Core::options();
		$link   = WBWPV_Core::subject_link( $a );
		$open   = in_array( $a['status'], array( 'pending', 'more' ), true );
		$months = (int) $o['months'];
		?>
		<div class="wbwpv-review">
			<div class="wbwpv-main">
				<div class="wbwpv-card">
					<div class="wbwpv-head"><h2><?php echo esc_html( ( $types[ $a['type'] ][0] ?? $a['type'] ) . ': ' . WBWPV_Core::subject_name( $a ) ); ?></h2><?php echo self::chip( $a['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<table class="wbwpv-facts">
						<tr><th><?php esc_html_e( 'Applicant', 'wbw-property-verification' ); ?></th><td><?php echo $u ? '<a href="' . esc_url( get_edit_user_link( $u->ID ) ) . '">' . esc_html( $u->display_name ) . '</a> · ' . esc_html( $u->user_email ) . ' · ' . esc_html( sprintf( /* translators: %s: date */ __( 'member since %s', 'wbw-property-verification' ), date_i18n( get_option( 'date_format' ), strtotime( $u->user_registered ) ) ) ) : '—'; ?></td></tr>
						<tr><th><?php esc_html_e( 'About', 'wbw-property-verification' ); ?></th><td><?php echo $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( WBWPV_Core::subject_name( $a ) ) . '</a>' : esc_html( WBWPV_Core::subject_name( $a ) ); ?></td></tr>
						<tr><th><?php esc_html_e( 'Name on documents', 'wbw-property-verification' ); ?></th><td><?php echo esc_html( $f['full_name'] ?? '' ); ?></td></tr>
						<tr><th><?php esc_html_e( 'Phone', 'wbw-property-verification' ); ?></th><td><?php echo esc_html( $f['phone'] ?? '' ); ?></td></tr>
						<tr><th><?php esc_html_e( 'Main document', 'wbw-property-verification' ); ?></th><td><?php echo esc_html( ( $docs[ $f['doc_type'] ?? '' ] ?? '' ) . ( ! empty( $f['doc_ref'] ) ? ' · …' . $f['doc_ref'] : '' ) ); ?></td></tr>
						<?php if ( ! empty( $f['note'] ) ) : ?><tr><th><?php esc_html_e( 'Note', 'wbw-property-verification' ); ?></th><td><?php echo nl2br( esc_html( $f['note'] ) ); ?></td></tr><?php endif; ?>
						<tr><th><?php esc_html_e( 'Consent', 'wbw-property-verification' ); ?></th><td><?php echo ! empty( $f['consent'] ) ? esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $f['consent'] ) ) : '—'; ?></td></tr>
					</table>
				</div>
				<div class="wbwpv-card">
					<h3><?php esc_html_e( 'Documents', 'wbw-property-verification' ); ?></h3>
					<?php if ( ! $a['docs'] ) : ?>
						<p class="wbwpv-muted"><?php esc_html_e( 'No documents (they may have been deleted after the decision).', 'wbw-property-verification' ); ?></p>
					<?php else : ?>
						<div class="wbwpv-docs">
						<?php
						foreach ( $a['docs'] as $key => $d ) {
							$src = WBWPV_Files::link( $id, $key );
							echo '<figure>';
							if ( 0 === strpos( $d['mime'], 'image/' ) ) {
								echo '<a href="' . esc_url( $src ) . '" target="_blank" rel="noopener noreferrer"><img src="' . esc_url( $src ) . '" alt="" loading="lazy" referrerpolicy="no-referrer"></a>';
							} else {
								echo '<a class="wbwpv-pdf" href="' . esc_url( $src ) . '" target="_blank" rel="noopener noreferrer">PDF</a>';
							}
							echo '<figcaption><b>' . esc_html( $d['name'] ) . '</b><small>' . esc_html( WBWPV_Files::size( $d['size'] ) . ' · ' . wp_date( get_option( 'date_format' ), (int) $d['time'] ) ) . '</small>';
							echo '<span><a href="' . esc_url( WBWPV_Files::link( $id, $key, true ) ) . '">' . esc_html__( 'Download', 'wbw-property-verification' ) . '</a> · ';
							echo '<a class="wbwpv-del" href="' . esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'wbwpv_admin_deldoc', 'app' => $id, 'doc' => $key ), admin_url( 'admin-post.php' ) ), 'wbwpv_admin_' . $id ) ) . '" onclick="return confirm(\'' . esc_js( __( 'Delete this document for good?', 'wbw-property-verification' ) ) . '\')">' . esc_html__( 'Delete', 'wbw-property-verification' ) . '</a></span></figcaption></figure>';
						}
						?>
						</div>
						<p class="description"><?php esc_html_e( 'Documents open only for reviewers and the applicant. Every time a reviewer opens one, it is written in the history.', 'wbw-property-verification' ); ?></p>
					<?php endif; ?>
				</div>
				<div class="wbwpv-card">
					<h3><?php esc_html_e( 'History', 'wbw-property-verification' ); ?></h3>
					<ol class="wbwpv-history">
					<?php
					$labels = array(
						'submitted'      => __( 'Request sent', 'wbw-property-verification' ),
						'files_added'    => __( 'Documents added', 'wbw-property-verification' ),
						'file_opened'    => __( 'Document opened', 'wbw-property-verification' ),
						'file_deleted'   => __( 'Document deleted', 'wbw-property-verification' ),
						'files_deleted'  => __( 'Documents deleted', 'wbw-property-verification' ),
						'applicant_note' => __( 'Note from applicant', 'wbw-property-verification' ),
						'replaced'       => __( 'Replaced by a newer approval', 'wbw-property-verification' ),
						'withdrawn'      => __( 'Cancelled by the applicant', 'wbw-property-verification' ),
					);
					$labels += WBWPV_Core::statuses();
					foreach ( array_reverse( $a['history'] ) as $h ) {
						$by = $h['by'] ? get_userdata( $h['by'] ) : null;
						echo '<li><time>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $h['t'] ) ) . '</time> <b>' . esc_html( $labels[ $h['what'] ] ?? $h['what'] ) . '</b>' . ( $by ? ' · ' . esc_html( $by->display_name ) : ' · ' . esc_html__( 'automatic', 'wbw-property-verification' ) ) . ( $h['note'] ? '<p>' . esc_html( $h['note'] ) . '</p>' : '' ) . '</li>';
					}
					?>
					</ol>
				</div>
			</div>
			<aside class="wbwpv-side">
				<form class="wbwpv-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wbwpv_decide"><input type="hidden" name="app" value="<?php echo (int) $id; ?>">
					<?php wp_nonce_field( 'wbwpv_decide_' . $id ); ?>
					<h3><?php echo esc_html( $open ? __( 'Your decision', 'wbw-property-verification' ) : __( 'Change the decision', 'wbw-property-verification' ) ); ?></h3>
					<p><b><?php esc_html_e( 'What did you check?', 'wbw-property-verification' ); ?></b><br><small><?php esc_html_e( 'Tick only what you really checked. Exactly these lines are shown on the badge.', 'wbw-property-verification' ); ?></small></p>
					<?php foreach ( WBWPV_Core::checks( $a['type'] ) as $i => $c ) : ?>
						<label class="wbwpv-check"><input type="checkbox" name="checks[]" value="<?php echo esc_attr( $c ); ?>" <?php checked( in_array( $c, $a['checks'], true ) ); ?>> <?php echo esc_html( $c ); ?></label>
					<?php endforeach; ?>
					<p><label><b><?php esc_html_e( 'Valid until', 'wbw-property-verification' ); ?></b><br><input type="date" name="expires" value="<?php echo esc_attr( $a['expires'] ? wp_date( 'Y-m-d', $a['expires'] ) : ( $months ? wp_date( 'Y-m-d', strtotime( '+' . $months . ' months' ) ) : '' ) ); ?>"></label><br><small><?php esc_html_e( 'Empty = no end date. The badge is removed automatically when it ends and the applicant is asked to verify again.', 'wbw-property-verification' ); ?></small></p>
					<p><label><b><?php esc_html_e( 'Message to the applicant', 'wbw-property-verification' ); ?></b><textarea name="message" rows="4" class="widefat" placeholder="<?php esc_attr_e( 'Required when you ask for more documents or do not approve.', 'wbw-property-verification' ); ?>"></textarea></label></p>
					<div class="wbwpv-actions">
						<button class="button button-primary" name="do" value="approve"><?php esc_html_e( 'Approve', 'wbw-property-verification' ); ?></button>
						<?php if ( $open ) : ?>
							<button class="button" name="do" value="more"><?php esc_html_e( 'Ask for more documents', 'wbw-property-verification' ); ?></button>
							<button class="button wbwpv-red" name="do" value="reject"><?php esc_html_e( 'Do not approve', 'wbw-property-verification' ); ?></button>
						<?php elseif ( 'approved' === $a['status'] ) : ?>
							<button class="button wbwpv-red" name="do" value="revoke" onclick="return confirm('<?php echo esc_js( __( 'Remove the verified badge?', 'wbw-property-verification' ) ); ?>')"><?php esc_html_e( 'Withdraw verification', 'wbw-property-verification' ); ?></button>
						<?php endif; ?>
					</div>
					<p class="wbwpv-muted"><?php esc_html_e( 'Never approve "property documents" as proof of legal title. Approving means only that your team reviewed the ticked items.', 'wbw-property-verification' ); ?></p>
				</form>
				<p><a class="wbwpv-red-link" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'wbwpv_delete_app', 'app' => $id ), admin_url( 'admin-post.php' ) ), 'wbwpv_admin_' . $id ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this request, its history and its documents for good?', 'wbw-property-verification' ) ); ?>')"><?php esc_html_e( 'Delete request and documents', 'wbw-property-verification' ); ?></a></p>
			</aside>
		</div>
		<?php
	}

	private static function doc_types() {
		return WBWPV_Front::doc_types();
	}

	/* ------------------------------------------------------------ handlers */

	public static function handle_decide() {
		$id = isset( $_POST['app'] ) ? absint( $_POST['app'] ) : 0;
		if ( ! current_user_can( WBWPV_Core::CAP ) || ! $id || ! check_admin_referer( 'wbwpv_decide_' . $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-verification' ), 403 );
		}
		$do      = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$checks  = isset( $_POST['checks'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['checks'] ) ) : array();
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$exp     = isset( $_POST['expires'] ) ? sanitize_text_field( wp_unslash( $_POST['expires'] ) ) : '';
		$expires = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $exp ) ? (int) strtotime( $exp . ' 23:59:59 ' . wp_timezone_string() ) : 0;
		if ( 'approve' === $do && ! $checks ) {
			wp_safe_redirect( add_query_arg( 'wbwpv_msg', 'nocheck', self::review_url( $id ) ) );
			exit;
		}
		if ( in_array( $do, array( 'more', 'reject' ), true ) && '' === trim( $message ) ) {
			$message = 'more' === $do ? __( 'Please send clearer or additional documents.', 'wbw-property-verification' ) : __( 'We could not confirm the details with the documents you sent.', 'wbw-property-verification' );
		}
		WBWPV_Core::decide( $id, $do, $message, $checks, $expires );
		$map = array( 'approve' => 'approved', 'reject' => 'rejected', 'more' => 'more', 'revoke' => 'revoked' );
		wp_safe_redirect( add_query_arg( 'wbwpv_msg', $map[ $do ] ?? '', self::review_url( $id ) ) );
		exit;
	}

	public static function handle_deldoc() {
		$id  = isset( $_GET['app'] ) ? absint( $_GET['app'] ) : 0;
		$key = isset( $_GET['doc'] ) ? sanitize_key( wp_unslash( $_GET['doc'] ) ) : '';
		if ( ! current_user_can( WBWPV_Core::CAP ) || ! $id || ! check_admin_referer( 'wbwpv_admin_' . $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-verification' ), 403 );
		}
		WBWPV_Files::delete( $id, $key );
		wp_safe_redirect( add_query_arg( 'wbwpv_msg', 'deldoc', self::review_url( $id ) ) );
		exit;
	}

	public static function handle_delete_app() {
		$id = isset( $_GET['app'] ) ? absint( $_GET['app'] ) : 0;
		if ( ! current_user_can( WBWPV_Core::CAP ) || ! $id || ! check_admin_referer( 'wbwpv_admin_' . $id ) || WBWPV_Core::CPT !== get_post_type( $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-verification' ), 403 );
		}
		wp_delete_post( $id, true );
		wp_safe_redirect( add_query_arg( 'wbwpv_msg', 'deleted', self::url() ) );
		exit;
	}

	public static function handle_make_page() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wbwpv_make_page' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-verification' ), 403 );
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Get verified', 'wbw-property-verification' ),
				'post_content' => '<!-- wp:shortcode -->[wbw_verification]<!-- /wp:shortcode -->',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$o              = WBWPV_Core::options();
			$o['form_page'] = (int) $id;
			update_option( WBWPV_Core::OPTION, $o );
		}
		wp_safe_redirect( add_query_arg( 'wbwpv_msg', 'page', self::url( array(), 'settings' ) ) );
		exit;
	}

	/* ------------------------------------------------------------ settings tab */

	private static function settings() {
		$o = WBWPV_Core::options();
		$n = WBWPV_Core::OPTION;
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'wbwpv_group' ); ?>
			<table class="form-table" role="presentation">
				<tr><th><?php esc_html_e( 'Form page', 'wbw-property-verification' ); ?></th><td>
					<?php
					wp_dropdown_pages(
						array(
							'name'              => esc_attr( $n ) . '[form_page]',
							'selected'          => (int) $o['form_page'],
							'show_option_none'  => esc_html__( '— Choose —', 'wbw-property-verification' ),
							'option_none_value' => 0,
						)
					);
					?>
					<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwpv_make_page' ), 'wbwpv_make_page' ) ); ?>"><?php esc_html_e( 'Create the page for me', 'wbw-property-verification' ); ?></a>
					<p class="description"><?php esc_html_e( 'The page with [wbw_verification]. Emails link to it. With WBW User Accounts, applicants also get a "Verification" tab.', 'wbw-property-verification' ); ?></p>
				</td></tr>
				<tr><th><?php esc_html_e( 'Verification types', 'wbw-property-verification' ); ?></th><td>
					<?php foreach ( WBWPV_Core::types() as $k => $t ) : ?>
						<label class="wbwpv-type-set"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[types][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $o['types'], true ) ); ?>> <b><?php echo esc_html( $t[0] ); ?></b> – <?php echo esc_html( $t[1] ); ?></label>
					<?php endforeach; ?>
				</td></tr>
				<tr><th><?php esc_html_e( 'Checks your team can tick', 'wbw-property-verification' ); ?></th><td>
					<p class="description"><?php esc_html_e( 'One check per line. Reviewers tick the checks they did; exactly those lines appear on the badge. Write what you check, not what it proves – for example "Ownership documents reviewed by our team", never "Legal title confirmed".', 'wbw-property-verification' ); ?></p>
					<div class="wbwpv-check-grid">
					<?php foreach ( WBWPV_Core::types() as $k => $t ) : ?>
						<label><b><?php echo esc_html( $t[0] ); ?></b><textarea rows="5" class="large-text" name="<?php echo esc_attr( $n ); ?>[checks][<?php echo esc_attr( $k ); ?>]"><?php echo esc_textarea( $o['checks'][ $k ] ); ?></textarea></label>
					<?php endforeach; ?>
					</div>
				</td></tr>
				<tr><th><label for="wbwpv_m"><?php esc_html_e( 'Verification lasts', 'wbw-property-verification' ); ?></label></th><td><input id="wbwpv_m" type="number" min="0" max="120" class="small-text" name="<?php echo esc_attr( $n ); ?>[months]" value="<?php echo (int) $o['months']; ?>"> <?php esc_html_e( 'months (0 = no end date). Reviewers can change it per request.', 'wbw-property-verification' ); ?></td></tr>
				<tr><th><label for="wbwpv_r"><?php esc_html_e( 'Reminder', 'wbw-property-verification' ); ?></label></th><td><input id="wbwpv_r" type="number" min="0" max="180" class="small-text" name="<?php echo esc_attr( $n ); ?>[remind]" value="<?php echo (int) $o['remind']; ?>"> <?php esc_html_e( 'days before the end, email the applicant to verify again', 'wbw-property-verification' ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Uploads', 'wbw-property-verification' ); ?></th><td><input type="number" min="1" max="20" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_files]" value="<?php echo (int) $o['max_files']; ?>"> <?php esc_html_e( 'files at a time,', 'wbw-property-verification' ); ?> <input type="number" min="1" max="50" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_mb]" value="<?php echo (int) $o['max_mb']; ?>"> <?php esc_html_e( 'MB each. Only real JPG, PNG, WebP and PDF files are accepted (checked by their content, not their name).', 'wbw-property-verification' ); ?></td></tr>
				<tr><th><label for="wbwpv_p"><?php esc_html_e( 'Delete documents', 'wbw-property-verification' ); ?></label></th><td><input id="wbwpv_p" type="number" min="0" max="3650" class="small-text" name="<?php echo esc_attr( $n ); ?>[purge_days]" value="<?php echo (int) $o['purge_days']; ?>"> <?php esc_html_e( 'days after the decision (0 = keep). The result and the list of checks stay; the files are overwritten and removed.', 'wbw-property-verification' ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Reviewers', 'wbw-property-verification' ); ?></th><td><div class="wbwre-checks">
					<?php foreach ( wp_roles()->get_names() as $k => $l ) : if ( 'administrator' === $k ) { continue; } ?>
						<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[roles][]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, (array) $o['roles'], true ) ); ?>> <?php echo esc_html( translate_user_role( $l ) ); ?></label>
					<?php endforeach; ?>
				</div><p class="description"><?php esc_html_e( 'Administrators can always review. Reviewers can open the documents, so choose only people you trust.', 'wbw-property-verification' ); ?></p></td></tr>
				<tr><th><label for="wbwpv_n"><?php esc_html_e( 'Notify', 'wbw-property-verification' ); ?></label></th><td><input id="wbwpv_n" type="email" class="regular-text" name="<?php echo esc_attr( $n ); ?>[notify]" value="<?php echo esc_attr( $o['notify'] ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>"><p class="description"><?php esc_html_e( 'Email for new requests and new documents. Documents are never attached to emails.', 'wbw-property-verification' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'On property and agent pages', 'wbw-property-verification' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[show_box]" value="1" <?php checked( $o['show_box'], 1 ); ?>> <?php esc_html_e( 'Show a "What was verified" box with the checks, the date and the note below', 'wbw-property-verification' ); ?></label></td></tr>
				<tr><th><label for="wbwpv_d"><?php esc_html_e( 'Note under badges', 'wbw-property-verification' ); ?></label></th><td><textarea id="wbwpv_d" class="large-text" rows="3" name="<?php echo esc_attr( $n ); ?>[disclaimer]"><?php echo esc_textarea( $o['disclaimer'] ); ?></textarea></td></tr>
			</table>
			<div class="wbwre-save"><?php submit_button( __( 'Save changes', 'wbw-property-verification' ), 'primary large', 'submit', false ); ?></div>
		</form>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Make the form page', 'wbw-property-verification' ); ?></h4><p><?php esc_html_e( 'Settings → "Create the page for me", or put [wbw_verification] on any page. With WBW User Accounts there is also a Verification tab.', 'wbw-property-verification' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Applicants send documents', 'wbw-property-verification' ); ?></h4><p><?php esc_html_e( 'Owners, agents and agencies choose what to verify, upload documents and agree to how they are used.', 'wbw-property-verification' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Your team reviews', 'wbw-property-verification' ); ?></h4><p><?php esc_html_e( 'Open the request, look at the documents, tick exactly what you checked, then approve, ask for more or do not approve.', 'wbw-property-verification' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Badges appear', 'wbw-property-verification' ); ?></h4><p><?php esc_html_e( 'Approved listings, agents and agencies get the verified badge, with a box that lists the checks and the date. It ends automatically.', 'wbw-property-verification' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'What each type changes', 'wbw-property-verification' ); ?></h3>
			<table class="wbwre-table">
				<tr><th><?php esc_html_e( 'Type', 'wbw-property-verification' ); ?></th><th><?php esc_html_e( 'Who can ask', 'wbw-property-verification' ); ?></th><th><?php esc_html_e( 'When approved', 'wbw-property-verification' ); ?></th></tr>
				<tr><td><?php esc_html_e( 'Owner identity', 'wbw-property-verification' ); ?></td><td><?php esc_html_e( 'Any logged-in user', 'wbw-property-verification' ); ?></td><td><?php esc_html_e( '"Owner identity" shows in the box on all their properties', 'wbw-property-verification' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Agent', 'wbw-property-verification' ); ?></td><td><?php esc_html_e( 'Users linked to an agent profile (WBW Agent and Agency Manager)', 'wbw-property-verification' ); ?></td><td><?php esc_html_e( 'Ticks "Verified agent" on the profile', 'wbw-property-verification' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Agency', 'wbw-property-verification' ); ?></td><td><?php esc_html_e( 'Agents of that agency', 'wbw-property-verification' ); ?></td><td><?php esc_html_e( 'Ticks "Verified agency"', 'wbw-property-verification' ); ?></td></tr>
				<tr><td><?php esc_html_e( 'Property documents / Listing details', 'wbw-property-verification' ); ?></td><td><?php esc_html_e( 'The owner of the listing or its agent', 'wbw-property-verification' ); ?></td><td><?php esc_html_e( 'Ticks "Verified" on the property (badge on cards and the details page)', 'wbw-property-verification' ); ?></td></tr>
			</table>
			<h3><?php esc_html_e( 'Privacy and security', 'wbw-property-verification' ); ?></h3>
			<ul class="wbwre-feat">
				<li><?php esc_html_e( 'Documents are stored in a private folder with a random name, without their file names or extensions, and blocked from direct access', 'wbw-property-verification' ); ?></li>
				<li><?php esc_html_e( 'Only reviewers and the applicant can open them, through signed links; every reviewer view is recorded', 'wbw-property-verification' ); ?></li>
				<li><?php esc_html_e( 'Files are checked by their content: only real images and PDFs, with size and count limits', 'wbw-property-verification' ); ?></li>
				<li><?php esc_html_e( 'Deleting overwrites the file before removing it; documents can be deleted automatically after the decision', 'wbw-property-verification' ); ?></li>
				<li><?php esc_html_e( 'Applicants share only the last 4 characters of document numbers', 'wbw-property-verification' ); ?></li>
				<li><?php esc_html_e( 'On Nginx servers, .htaccess is ignored: the random folder name keeps files hidden, but you can also block /wp-content/uploads/wbwpv-private-* in your server settings', 'wbw-property-verification' ); ?></li>
			</ul>
			<h3><?php esc_html_e( 'Shortcodes', 'wbw-property-verification' ); ?></h3>
			<table class="wbwre-table">
				<tr><td><code>[wbw_verification]</code></td><td><?php esc_html_e( 'Application form and the applicant\'s requests', 'wbw-property-verification' ); ?></td></tr>
				<tr><td><code>[wbw_verified_badge]</code></td><td><?php esc_html_e( 'Verified badge of the current property, agent or agency. type="user" id="5" for an owner.', 'wbw-property-verification' ); ?></td></tr>
				<tr><td><code>[wbw_verification_details]</code></td><td><?php esc_html_e( 'The "What was verified" box', 'wbw-property-verification' ); ?></td></tr>
			</table>
			<p><a href="https://webbuilderwordpress.com/wbw-property-verification-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-property-verification' ); ?></a></p>
		</div>
		<?php
	}
}
