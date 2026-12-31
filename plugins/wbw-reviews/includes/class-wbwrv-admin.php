<?php
/**
 * Properties → Reviews: moderation list, edit screen, "Ask for a review" invitations and settings.
 *
 * @package WBWReviews
 */

defined( 'ABSPATH' ) || exit;

class WBWRV_Admin {

	const PAGE = 'wbwrv';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 33 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wbwrv_admin_action', array( __CLASS__, 'row_action' ) );
		add_action( 'admin_post_wbwrv_admin_bulk', array( __CLASS__, 'bulk_action' ) );
		add_action( 'admin_post_wbwrv_admin_save', array( __CLASS__, 'save_review' ) );
		add_action( 'admin_post_wbwrv_invite', array( __CLASS__, 'send_invite' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WBWRV_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function url( $args = array(), $hash = '' ) {
		$base = post_type_exists( 'wbw_property' ) ? 'edit.php?post_type=wbw_property&page=' : 'admin.php?page=';
		return add_query_arg( $args, admin_url( $base . self::PAGE ) ) . ( $hash ? '#' . $hash : '' );
	}

	public static function menu() {
		$pending = WBWRV_DB::counts()['pending'] ?? 0;
		$bubble  = $pending ? ' <span class="awaiting-mod">' . (int) $pending . '</span>' : '';
		if ( post_type_exists( 'wbw_property' ) ) {
			add_submenu_page( 'edit.php?post_type=wbw_property', __( 'WBW Real Estate Reviews', 'wbw-reviews' ), __( 'Reviews', 'wbw-reviews' ) . $bubble, 'moderate_comments', self::PAGE, array( __CLASS__, 'page' ) );
		} else {
			add_menu_page( __( 'WBW Real Estate Reviews', 'wbw-reviews' ), __( 'Reviews', 'wbw-reviews' ) . $bubble, 'moderate_comments', self::PAGE, array( __CLASS__, 'page' ), 'dashicons-star-filled', 26 );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( array(), 'settings' ) ) . '">' . esc_html__( 'Settings', 'wbw-reviews' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, self::PAGE ) ) {
			return;
		}
		wp_enqueue_style( 'wbwre-admin', WBWRV_URL . 'assets/wbwre-admin.css', array(), WBWRV_VERSION );
		wp_enqueue_style( 'wbwrv', WBWRV_URL . 'assets/reviews.css', array(), WBWRV_VERSION );
		wp_enqueue_style( 'wp-color-picker' );
		if ( empty( $_GET['edit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- the edit screen has no tabs.
			wp_enqueue_script( 'wbwre-tabs', WBWRV_URL . 'assets/wbwre-tabs.js', array( 'wp-color-picker', 'jquery' ), WBWRV_VERSION, true );
		}
		wp_add_inline_style( 'wbwre-admin', '.wbwrv-t{width:100%;border-collapse:collapse;background:#fff;border:1px solid #dcdcde;border-radius:10px;overflow:hidden}.wbwrv-t th,.wbwrv-t td{padding:10px;border-bottom:1px solid #f0f0f1;text-align:left;vertical-align:top}.wbwrv-t thead th{background:#f6f7f7;font-size:12px;text-transform:uppercase;letter-spacing:.03em;color:#50575e}.wbwrv-t .wbwrv-stars{font-size:15px}.wbwrv-t td.is-body{max-width:420px}.wbwrv-t td.is-body p{margin:4px 0;color:#3c434a}.wbwrv-ra{font-size:12px;margin-top:6px}.wbwrv-ra a{margin-right:8px}.wbwrv-ra .is-bad{color:#b32d2e}.wbwrv-st{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600;background:#f0f0f1}.wbwrv-st.is-pending{background:#fcf0d1;color:#7a5b00}.wbwrv-st.is-approved{background:#dcfce7;color:#166534}.wbwrv-st.is-hidden,.wbwrv-st.is-spam{background:#fde2e1;color:#8a1f1d}.wbwrv-filters{display:flex;flex-wrap:wrap;gap:8px 18px;align-items:center;margin:0 0 12px}.wbwrv-filters a.is-on{font-weight:700;color:#1d2327;text-decoration:none}.wbwrv-tools{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:10px 0}.wbwrv-flag{color:#b32d2e;font-size:12px;font-weight:600}.wbwrv-adm-form label{display:block;font-weight:600;margin:12px 0 4px}.wbwrv-adm-form input[type=text],.wbwrv-adm-form input[type=email],.wbwrv-adm-form textarea,.wbwrv-adm-form select{width:100%;max-width:640px}.wbwrv-done{background:#dcfce7;border-left:4px solid #16a34a;padding:10px 14px;margin:0 0 14px}' );
	}

	/* ------------------------------------------------------------ settings */

	public static function register() {
		register_setting( 'wbwrv_group', WBWRV_DB::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$in = is_array( $in ) ? $in : array();
		$d  = WBWRV_DB::defaults();
		$c  = sanitize_hex_color( (string) ( $in['accent'] ?? '' ) );
		$o  = array(
			'who'         => in_array( $in['who'] ?? '', array( 'anyone', 'logged_in', 'verified' ), true ) ? $in['who'] : $d['who'],
			'moderation'  => in_array( $in['moderation'] ?? '', array( 'all', 'verified', 'none' ), true ) ? $in['moderation'] : $d['moderation'],
			'min_length'  => min( 500, max( 0, (int) ( $in['min_length'] ?? 20 ) ) ),
			'per_page'    => min( 50, max( 1, (int) ( $in['per_page'] ?? 5 ) ) ),
			'sort'        => in_array( $in['sort'] ?? '', array( 'newest', 'oldest', 'highest', 'lowest' ), true ) ? $in['sort'] : 'newest',
			'report_hide' => min( 50, max( 0, (int) ( $in['report_hide'] ?? 3 ) ) ),
			'accent'      => $c ? $c : $d['accent'],
			'privacy'     => sanitize_text_field( $in['privacy'] ?? '' ),
			'site_page'   => absint( $in['site_page'] ?? 0 ),
		);
		foreach ( array( 'title', 'edit', 'replies', 'profiles', 'cards', 'schema', 'site', 'short_name', 'notify_admin', 'notify_agent' ) as $k ) {
			$o[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		return $o;
	}

	private static function check( $key, $o, $label ) {
		return '<label style="display:block;margin-bottom:6px"><input type="checkbox" name="' . esc_attr( WBWRV_DB::OPTION ) . '[' . esc_attr( $key ) . ']" value="1" ' . checked( $o[ $key ], 1, false ) . '> ' . esc_html( $label ) . '</label>';
	}

	private static function radio( $key, $o, $choices ) {
		$h = '';
		foreach ( $choices as $v => $l ) {
			$h .= '<label style="display:block;margin-bottom:6px"><input type="radio" name="' . esc_attr( WBWRV_DB::OPTION ) . '[' . esc_attr( $key ) . ']" value="' . esc_attr( $v ) . '" ' . checked( $o[ $key ], $v, false ) . '> ' . esc_html( $l ) . '</label>';
		}
		return $h;
	}

	/* ------------------------------------------------------------ page */

	public static function page() {
		if ( ! current_user_can( 'moderate_comments' ) ) {
			return;
		}
		echo '<div class="wrap wbwre-admin">';
		if ( class_exists( 'WBWPM_Settings' ) ) {
			WBWPM_Settings::hero( __( 'WBW Real Estate Reviews', 'wbw-reviews' ), __( 'Star ratings and reviews for your agents and agencies, with verified clients, approval, replies and testimonials.', 'wbw-reviews' ), WBWRV_VERSION, WBWRV_SLUG, wbwrv_licensed() );
		} else {
			echo '<h1>' . esc_html__( 'WBW Real Estate Reviews', 'wbw-reviews' ) . '</h1>';
		}
		$edit = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $edit && ( $r = WBWRV_DB::get( $edit ) ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			self::edit_screen( $r );
			echo '</div>';
			return;
		}
		$done = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$msgs = array(
			'saved'   => __( 'Review saved.', 'wbw-reviews' ),
			'done'    => __( 'Done.', 'wbw-reviews' ),
			'invited' => __( 'Invitation sent. The link works once and for 30 days.', 'wbw-reviews' ),
			'bad'     => __( 'Please fill in a name, a valid e-mail and who to review.', 'wbw-reviews' ),
		);
		if ( isset( $msgs[ $done ] ) ) {
			echo '<p class="wbwrv-done">' . esc_html( $msgs[ $done ] ) . '</p>';
		}
		settings_errors();
		?>
		<nav class="wbwre-tabs" role="tablist">
			<a href="#reviews" class="is-active"><?php esc_html_e( 'Reviews', 'wbw-reviews' ); ?></a>
			<a href="#invite"><?php esc_html_e( 'Ask for a review', 'wbw-reviews' ); ?></a>
			<a href="#settings"><?php esc_html_e( 'Settings', 'wbw-reviews' ); ?></a>
			<a href="#how-to"><?php esc_html_e( 'How to Use', 'wbw-reviews' ); ?></a>
		</nav>
		<div class="wbwre-form">
			<section class="wbwre-panel is-active" data-panel="reviews"><?php self::list_screen(); ?></section>
			<section class="wbwre-panel" data-panel="invite"><?php self::invite_screen(); ?></section>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<form method="post" action="options.php"><?php settings_fields( 'wbwrv_group' ); ?>
					<section class="wbwre-panel" data-panel="settings"><?php self::settings_screen(); ?>
					<div class="wbwre-save" data-save><?php submit_button( __( 'Save changes', 'wbw-reviews' ), 'primary large', 'submit', false ); ?></div></section>
				</form>
			<?php else : ?>
				<section class="wbwre-panel" data-panel="settings"><p><?php esc_html_e( 'Only administrators can change the settings.', 'wbw-reviews' ); ?></p></section>
			<?php endif; ?>
			<section class="wbwre-panel" data-panel="how-to"><?php self::howto(); ?></section>
		</div></div>
		<?php
	}

	private static function action_url( $do, $id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wbwrv_admin_action&do=' . $do . '&id=' . (int) $id ), 'wbwrv_admin_' . $do . '_' . $id );
	}

	private static function list_screen() {
		global $wpdb;
		// phpcs:disable WordPress.Security.NonceVerification
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$type   = isset( $_GET['rtype'] ) ? sanitize_key( wp_unslash( $_GET['rtype'] ) ) : '';
		$s      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$counts = WBWRV_DB::counts();
		$where  = array( '1=1' );
		$args   = array();
		if ( isset( WBWRV_DB::statuses()[ $status ] ) ) {
			$where[] = 'status = %s';
			$args[]  = $status;
		}
		if ( isset( WBWRV_DB::types()[ $type ] ) ) {
			$where[] = 'target_type = %s';
			$args[]  = $type;
		}
		if ( '' !== $s ) {
			$like    = '%' . $wpdb->esc_like( $s ) . '%';
			$where[] = '(name LIKE %s OR email LIKE %s OR title LIKE %s OR body LIKE %s)';
			array_push( $args, $like, $like, $like, $like );
		}
		$per   = 20;
		$t     = WBWRV_DB::table();
		$w     = implode( ' AND ', $where );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL,WordPress.DB.PreparedSQLPlaceholders
		$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$w}", $args ) ) : $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE {$w} ORDER BY (status = 'pending') DESC, (status = 'hidden') DESC, created_at DESC LIMIT %d OFFSET %d", array_merge( $args, array( $per, ( $paged - 1 ) * $per ) ) ), ARRAY_A );
		// phpcs:enable
		echo '<div class="wbwrv-filters"><a href="' . esc_url( self::url() ) . '" class="' . ( '' === $status ? 'is-on' : '' ) . '">' . esc_html__( 'All', 'wbw-reviews' ) . ' (' . (int) array_sum( $counts ) . ')</a>';
		foreach ( WBWRV_DB::statuses() as $k => $l ) {
			echo '<a href="' . esc_url( self::url( array( 'status' => $k ) ) ) . '" class="' . ( $status === $k ? 'is-on' : '' ) . '">' . esc_html( $l ) . ' (' . (int) $counts[ $k ] . ')</a>';
		}
		echo '</div>';
		?>
		<form method="get" class="wbwrv-tools">
			<?php if ( post_type_exists( 'wbw_property' ) ) : ?><input type="hidden" name="post_type" value="wbw_property"><?php endif; ?>
			<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>"><input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>">
			<select name="rtype"><option value=""><?php esc_html_e( 'Agents, agencies and company', 'wbw-reviews' ); ?></option><?php foreach ( WBWRV_DB::types() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $type, $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
			<input type="search" name="s" value="<?php echo esc_attr( $s ); ?>" placeholder="<?php esc_attr_e( 'Search name, e-mail or text', 'wbw-reviews' ); ?>">
			<button class="button"><?php esc_html_e( 'Filter', 'wbw-reviews' ); ?></button>
		</form>
		<?php
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No reviews here yet. Reviews appear on agent and agency profiles; you can also use "Ask for a review" to invite a client.', 'wbw-reviews' ) . '</p>';
			return;
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbwrv_admin_bulk">';
		wp_nonce_field( 'wbwrv_admin_bulk' );
		echo '<div class="wbwrv-tools"><select name="do"><option value="">' . esc_html__( 'Bulk actions', 'wbw-reviews' ) . '</option><option value="approve">' . esc_html__( 'Approve', 'wbw-reviews' ) . '</option><option value="unapprove">' . esc_html__( 'Unapprove', 'wbw-reviews' ) . '</option><option value="verify">' . esc_html__( 'Mark as verified', 'wbw-reviews' ) . '</option><option value="spam">' . esc_html__( 'Mark as spam', 'wbw-reviews' ) . '</option><option value="delete">' . esc_html__( 'Delete', 'wbw-reviews' ) . '</option></select> <button class="button">' . esc_html__( 'Apply', 'wbw-reviews' ) . '</button></div>';
		echo '<table class="wbwrv wbwrv-t"><thead><tr><th style="width:24px"><input type="checkbox" onclick="var c=this.checked;this.closest(\'table\').querySelectorAll(\'tbody input[type=checkbox]\').forEach(function(x){x.checked=c})" aria-label="' . esc_attr__( 'Select all', 'wbw-reviews' ) . '"></th><th>' . esc_html__( 'Rating', 'wbw-reviews' ) . '</th><th>' . esc_html__( 'Review', 'wbw-reviews' ) . '</th><th>' . esc_html__( 'By', 'wbw-reviews' ) . '</th><th>' . esc_html__( 'About', 'wbw-reviews' ) . '</th><th>' . esc_html__( 'Status', 'wbw-reviews' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$acts = array();
			if ( 'approved' !== $r['status'] ) {
				$acts[] = '<a href="' . esc_url( self::action_url( 'approve', $r['id'] ) ) . '">' . esc_html__( 'Approve', 'wbw-reviews' ) . '</a>';
			} else {
				$acts[] = '<a href="' . esc_url( self::action_url( 'unapprove', $r['id'] ) ) . '">' . esc_html__( 'Unapprove', 'wbw-reviews' ) . '</a>';
			}
			$acts[] = '<a href="' . esc_url( self::url( array( 'edit' => $r['id'] ) ) ) . '">' . esc_html( $r['reply'] ? __( 'Edit / reply', 'wbw-reviews' ) : __( 'Edit / reply', 'wbw-reviews' ) ) . '</a>';
			$acts[] = $r['verified'] ? '<a href="' . esc_url( self::action_url( 'unverify', $r['id'] ) ) . '">' . esc_html__( 'Unverify', 'wbw-reviews' ) . '</a>' : '<a href="' . esc_url( self::action_url( 'verify', $r['id'] ) ) . '">' . esc_html__( 'Verify', 'wbw-reviews' ) . '</a>';
			if ( 'spam' !== $r['status'] ) {
				$acts[] = '<a class="is-bad" href="' . esc_url( self::action_url( 'spam', $r['id'] ) ) . '">' . esc_html__( 'Spam', 'wbw-reviews' ) . '</a>';
			}
			$acts[] = '<a class="is-bad" href="' . esc_url( self::action_url( 'delete', $r['id'] ) ) . '" onclick="return confirm(\'' . esc_js( __( 'Delete this review for good?', 'wbw-reviews' ) ) . '\')">' . esc_html__( 'Delete', 'wbw-reviews' ) . '</a>';
			echo '<tr><td><input type="checkbox" name="ids[]" value="' . (int) $r['id'] . '"></td>';
			echo '<td>' . WBWRV_Front::stars( $r['rating'] ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<td class="is-body"><strong>' . esc_html( $r['title'] ? $r['title'] : wp_trim_words( $r['body'], 8 ) ) . '</strong><p>' . esc_html( wp_trim_words( $r['body'], 40 ) ) . '</p>' . ( $r['reply'] ? '<p><em>↳ ' . esc_html__( 'Replied', 'wbw-reviews' ) . '</em></p>' : '' ) . ( $r['reports'] ? '<span class="wbwrv-flag">⚑ ' . esc_html( sprintf( /* translators: %d: number */ _n( 'Reported %d time', 'Reported %d times', (int) $r['reports'], 'wbw-reviews' ), (int) $r['reports'] ) ) . '</span>' : '' ) . '<div class="wbwrv-ra">' . implode( '', $acts ) . '</div></td>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<td>' . esc_html( $r['name'] ) . '<br><a href="mailto:' . esc_attr( $r['email'] ) . '">' . esc_html( $r['email'] ) . '</a>' . ( $r['verified'] ? '<br><span class="wbwrv-st is-approved">✓ ' . esc_html( self::verified_label( $r['verified_by'] ) ) . '</span>' : '' ) . '<br><small>' . esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), get_date_from_gmt( $r['created_at'] ) ) ) . '</small></td>';
			echo '<td>' . esc_html( WBWRV_DB::types()[ $r['target_type'] ] ?? '' ) . '<br><a href="' . esc_url( WBWRV_DB::target_url( $r['target_type'], $r['target_id'] ) ) . '" target="_blank">' . esc_html( WBWRV_DB::target_name( $r['target_type'], $r['target_id'] ) ) . '</a></td>';
			echo '<td><span class="wbwrv-st is-' . esc_attr( $r['status'] ) . '">' . esc_html( WBWRV_DB::statuses()[ $r['status'] ] ?? $r['status'] ) . '</span></td></tr>';
		}
		echo '</tbody></table></form>';
		$pages = (int) ceil( $total / $per );
		if ( $pages > 1 ) {
			echo '<p class="wbwrv-tools">' . paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => $pages ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public static function verified_label( $by ) {
		$l = array(
			'inquiry' => __( 'Sent an inquiry', 'wbw-reviews' ),
			'viewing' => __( 'Booked a viewing', 'wbw-reviews' ),
			'invite'  => __( 'Invited', 'wbw-reviews' ),
			'admin'   => __( 'Verified by you', 'wbw-reviews' ),
		);
		return $l[ $by ] ?? __( 'Verified', 'wbw-reviews' );
	}

	private static function targets_select( $name, $type, $id ) {
		$h = '<select name="' . esc_attr( $name ) . '" required>';
		if ( WBWRV_DB::options()['site'] ) {
			$h .= '<option value="site-0"' . selected( 'site' === $type, true, false ) . '>' . esc_html( sprintf( /* translators: %s: site name */ __( 'Our company (%s)', 'wbw-reviews' ), get_bloginfo( 'name' ) ) ) . '</option>';
		}
		foreach ( array( 'agent' => array( 'wbw_agent', __( 'Agents', 'wbw-reviews' ) ), 'agency' => array( 'wbw_agency', __( 'Agencies', 'wbw-reviews' ) ) ) as $k => $pt ) {
			if ( ! post_type_exists( $pt[0] ) ) {
				continue;
			}
			$posts = get_posts( array( 'post_type' => $pt[0], 'post_status' => 'publish', 'numberposts' => 300, 'orderby' => 'title', 'order' => 'ASC' ) );
			if ( $posts ) {
				$h .= '<optgroup label="' . esc_attr( $pt[1] ) . '">';
				foreach ( $posts as $p ) {
					$h .= '<option value="' . esc_attr( $k . '-' . $p->ID ) . '"' . selected( $type === $k && (int) $id === $p->ID, true, false ) . '>' . esc_html( $p->post_title ) . '</option>';
				}
				$h .= '</optgroup>';
			}
		}
		return $h . '</select>';
	}

	private static function edit_screen( $r ) {
		echo '<p><a href="' . esc_url( self::url() ) . '">← ' . esc_html__( 'All reviews', 'wbw-reviews' ) . '</a></p>';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbwre-form wbwrv-adm-form" style="padding:20px 24px">
			<input type="hidden" name="action" value="wbwrv_admin_save"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
			<?php wp_nonce_field( 'wbwrv_admin_save_' . $r['id'] ); ?>
			<h2 style="margin-top:0"><?php esc_html_e( 'Edit review', 'wbw-reviews' ); ?></h2>
			<label><?php esc_html_e( 'About', 'wbw-reviews' ); ?></label><?php echo self::targets_select( 'target', $r['target_type'], $r['target_id'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<label for="wbwrv-a-rating"><?php esc_html_e( 'Stars', 'wbw-reviews' ); ?></label><select id="wbwrv-a-rating" name="rating" style="max-width:120px"><?php for ( $i = 5; $i >= 1; $i-- ) : ?><option value="<?php echo (int) $i; ?>" <?php selected( (int) $r['rating'], $i ); ?>><?php echo esc_html( str_repeat( '★', $i ) ); ?></option><?php endfor; ?></select>
			<label for="wbwrv-a-title"><?php esc_html_e( 'Title', 'wbw-reviews' ); ?></label><input type="text" id="wbwrv-a-title" name="title" value="<?php echo esc_attr( $r['title'] ); ?>">
			<label for="wbwrv-a-body"><?php esc_html_e( 'Review', 'wbw-reviews' ); ?></label><textarea id="wbwrv-a-body" name="body" rows="6"><?php echo esc_textarea( $r['body'] ); ?></textarea>
			<label for="wbwrv-a-name"><?php esc_html_e( 'Name', 'wbw-reviews' ); ?></label><input type="text" id="wbwrv-a-name" name="name" value="<?php echo esc_attr( $r['name'] ); ?>">
			<label for="wbwrv-a-email"><?php esc_html_e( 'E-mail', 'wbw-reviews' ); ?></label><input type="email" id="wbwrv-a-email" name="email" value="<?php echo esc_attr( $r['email'] ); ?>">
			<label for="wbwrv-a-status"><?php esc_html_e( 'Status', 'wbw-reviews' ); ?></label><select id="wbwrv-a-status" name="status" style="max-width:260px"><?php foreach ( WBWRV_DB::statuses() as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $r['status'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select>
			<label><input type="checkbox" name="verified" value="1" <?php checked( (int) $r['verified'], 1 ); ?>> <?php esc_html_e( 'Verified client', 'wbw-reviews' ); ?><?php echo $r['verified'] ? ' (' . esc_html( self::verified_label( $r['verified_by'] ) ) . ')' : ''; ?></label>
			<label for="wbwrv-a-reply"><?php esc_html_e( 'Public reply', 'wbw-reviews' ); ?></label><textarea id="wbwrv-a-reply" name="reply" rows="4" placeholder="<?php esc_attr_e( 'Thank you for your kind words…', 'wbw-reviews' ); ?>"><?php echo esc_textarea( (string) $r['reply'] ); ?></textarea>
			<?php if ( $r['reports'] ) : ?><p class="wbwrv-flag">⚑ <?php echo esc_html( sprintf( /* translators: %d: number */ _n( 'Reported %d time', 'Reported %d times', (int) $r['reports'], 'wbw-reviews' ), (int) $r['reports'] ) ); ?> <label style="display:inline;font-weight:400"><input type="checkbox" name="clear_reports" value="1"> <?php esc_html_e( 'Clear reports', 'wbw-reviews' ); ?></label></p><?php endif; ?>
			<p style="margin-top:18px"><?php submit_button( __( 'Save review', 'wbw-reviews' ), 'primary', 'submit', false ); ?></p>
		</form>
		<?php
	}

	private static function invite_screen() {
		?>
		<div style="padding:8px 4px;max-width:760px">
			<p><?php esc_html_e( 'Send a client a personal link to review an agent, an agency or your company. Their review is marked "Verified client" and the link works once.', 'wbw-reviews' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wbwrv-adm-form">
				<input type="hidden" name="action" value="wbwrv_invite"><?php wp_nonce_field( 'wbwrv_invite' ); ?>
				<label><?php esc_html_e( 'Review of', 'wbw-reviews' ); ?></label><?php echo self::targets_select( 'target', 'agent', 0 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<label for="wbwrv-i-name"><?php esc_html_e( 'Client name', 'wbw-reviews' ); ?></label><input type="text" id="wbwrv-i-name" name="name" required>
				<label for="wbwrv-i-email"><?php esc_html_e( 'Client e-mail', 'wbw-reviews' ); ?></label><input type="email" id="wbwrv-i-email" name="email" required>
				<label for="wbwrv-i-msg"><?php esc_html_e( 'Personal note (optional)', 'wbw-reviews' ); ?></label><textarea id="wbwrv-i-msg" name="note" rows="3" placeholder="<?php esc_attr_e( 'It was a pleasure helping you find your new home!', 'wbw-reviews' ); ?>"></textarea>
				<p style="margin-top:14px"><?php submit_button( __( 'Send invitation', 'wbw-reviews' ), 'primary', 'submit', false ); ?></p>
			</form>
			<?php if ( ! (int) WBWRV_DB::options()['site_page'] ) : ?><p class="description"><?php esc_html_e( 'For company reviews, choose the page that has [wbw_review_form type="site"] in Settings, so the link opens the right form.', 'wbw-reviews' ); ?></p><?php endif; ?>
		</div>
		<?php
	}

	private static function settings_screen() {
		$o = WBWRV_DB::options();
		$n = WBWRV_DB::OPTION;
		?>
		<table class="form-table" role="presentation">
			<tr><th><?php esc_html_e( 'Who can write reviews', 'wbw-reviews' ); ?></th><td><?php echo self::radio( 'who', $o, array( 'anyone' => __( 'Anyone (name and e-mail needed)', 'wbw-reviews' ), 'logged_in' => __( 'Only logged-in visitors', 'wbw-reviews' ), 'verified' => __( 'Only verified clients (sent an inquiry or booked a viewing with that e-mail, or got an invitation)', 'wbw-reviews' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
			<tr><th><?php esc_html_e( 'Approval', 'wbw-reviews' ); ?></th><td><?php echo self::radio( 'moderation', $o, array( 'all' => __( 'I approve every review before it shows (recommended)', 'wbw-reviews' ), 'verified' => __( 'Reviews by verified clients show at once; I approve the others', 'wbw-reviews' ), 'none' => __( 'All reviews show at once', 'wbw-reviews' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description"><?php esc_html_e( 'Reviews with more than two links always go to Spam.', 'wbw-reviews' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'Form', 'wbw-reviews' ); ?></th><td><label><?php esc_html_e( 'Shortest review', 'wbw-reviews' ); ?> <input type="number" min="0" max="500" class="small-text" name="<?php echo esc_attr( $n ); ?>[min_length]" value="<?php echo (int) $o['min_length']; ?>"> <?php esc_html_e( 'characters', 'wbw-reviews' ); ?></label><br><br><?php echo self::check( 'title', $o, __( 'Ask for a title', 'wbw-reviews' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<label for="wbwrv-privacy"><?php esc_html_e( 'Agreement text next to the checkbox', 'wbw-reviews' ); ?></label><br><input id="wbwrv-privacy" type="text" class="large-text" name="<?php echo esc_attr( $n ); ?>[privacy]" value="<?php echo esc_attr( $o['privacy'] ); ?>" placeholder="<?php esc_attr_e( 'My review is honest and about my own experience. The site may check it before showing it.', 'wbw-reviews' ); ?>"></td></tr>
			<tr><th><?php esc_html_e( 'Reviewers and agents', 'wbw-reviews' ); ?></th><td><?php echo self::check( 'edit', $o, __( 'Logged-in reviewers can edit and delete their own review', 'wbw-reviews' ) ) . self::check( 'replies', $o, __( 'Agents can reply on their profile (an agent linked to a user account in Agent Manager)', 'wbw-reviews' ) ) . self::check( 'short_name', $o, __( 'Show short names (Sara K.)', 'wbw-reviews' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<label><?php esc_html_e( 'Hide a review after', 'wbw-reviews' ); ?> <input type="number" min="0" max="50" class="small-text" name="<?php echo esc_attr( $n ); ?>[report_hide]" value="<?php echo (int) $o['report_hide']; ?>"> <?php esc_html_e( 'reports until you check it (0 = never hide)', 'wbw-reviews' ); ?></label></td></tr>
			<tr><th><?php esc_html_e( 'Showing reviews', 'wbw-reviews' ); ?></th><td><?php echo self::check( 'profiles', $o, __( 'Add reviews and the form to agent and agency profiles', 'wbw-reviews' ) ) . self::check( 'cards', $o, __( 'Show stars on agent and agency cards', 'wbw-reviews' ) ) . self::check( 'schema', $o, __( 'Add review data for Google (schema.org AggregateRating)', 'wbw-reviews' ) ) . self::check( 'site', $o, __( 'Allow reviews of the whole company (for testimonials)', 'wbw-reviews' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<label><?php esc_html_e( 'Reviews per page', 'wbw-reviews' ); ?> <input type="number" min="1" max="50" class="small-text" name="<?php echo esc_attr( $n ); ?>[per_page]" value="<?php echo (int) $o['per_page']; ?>"></label> &nbsp;
				<label><?php esc_html_e( 'Order', 'wbw-reviews' ); ?> <select name="<?php echo esc_attr( $n ); ?>[sort]"><?php foreach ( array( 'newest' => __( 'Newest first', 'wbw-reviews' ), 'oldest' => __( 'Oldest first', 'wbw-reviews' ), 'highest' => __( 'Highest rating', 'wbw-reviews' ), 'lowest' => __( 'Lowest rating', 'wbw-reviews' ) ) as $k => $l ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $o['sort'], $k ); ?>><?php echo esc_html( $l ); ?></option><?php endforeach; ?></select></label></td></tr>
			<tr><th><label for="wbwrv-site-page"><?php esc_html_e( 'Company review page', 'wbw-reviews' ); ?></label></th><td><?php wp_dropdown_pages( array( 'name' => esc_attr( $n ) . '[site_page]', 'id' => 'wbwrv-site-page', 'selected' => (int) $o['site_page'], 'show_option_none' => __( '— Choose —', 'wbw-reviews' ), 'option_none_value' => 0 ) ); ?><p class="description"><?php esc_html_e( 'The page with [wbw_review_form type="site"], used for company review invitations.', 'wbw-reviews' ); ?></p></td></tr>
			<tr><th><?php esc_html_e( 'E-mails', 'wbw-reviews' ); ?></th><td><?php echo self::check( 'notify_admin', $o, __( 'E-mail me about new and reported reviews', 'wbw-reviews' ) ) . self::check( 'notify_agent', $o, __( 'E-mail the agent when a review of them goes live', 'wbw-reviews' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
			<tr><th><?php esc_html_e( 'Star colour', 'wbw-reviews' ); ?></th><td><input type="text" class="wbwre-color" name="<?php echo esc_attr( $n ); ?>[accent]" value="<?php echo esc_attr( $o['accent'] ); ?>"></td></tr>
		</table>
		<?php
	}

	private static function howto() {
		?>
		<div class="wbwre-howto">
			<div class="wbwre-steps">
				<div class="wbwre-step"><b>1</b><h4><?php esc_html_e( 'Choose the rules', 'wbw-reviews' ); ?></h4><p><?php esc_html_e( 'In Settings, pick who can write reviews and whether you approve them first.', 'wbw-reviews' ); ?></p></div>
				<div class="wbwre-step"><b>2</b><h4><?php esc_html_e( 'Reviews on profiles', 'wbw-reviews' ); ?></h4><p><?php esc_html_e( 'With WBW Agent and Agency Manager, every agent and agency profile gets stars, the reviews and a "Write a review" form by itself.', 'wbw-reviews' ); ?></p></div>
				<div class="wbwre-step"><b>3</b><h4><?php esc_html_e( 'Approve and reply', 'wbw-reviews' ); ?></h4><p><?php esc_html_e( 'New reviews wait on the Reviews tab. Approve them, mark spam, verify clients and write a public reply.', 'wbw-reviews' ); ?></p></div>
				<div class="wbwre-step"><b>4</b><h4><?php esc_html_e( 'Ask happy clients', 'wbw-reviews' ); ?></h4><p><?php esc_html_e( 'After a sale or rental, use "Ask for a review" to e-mail a personal link. Their review shows "Verified client".', 'wbw-reviews' ); ?></p></div>
			</div>
			<h3><?php esc_html_e( 'Shortcodes and block', 'wbw-reviews' ); ?></h3>
			<table class="wbwre-table"><tr><th><?php esc_html_e( 'Shortcode', 'wbw-reviews' ); ?></th><th><?php esc_html_e( 'What it shows', 'wbw-reviews' ); ?></th></tr>
				<tr><td><code>[wbw_agent_reviews]</code></td><td><?php esc_html_e( 'Rating summary, reviews and the form for the agent of the page (agent profile or a property page). Add id="12" for a chosen agent.', 'wbw-reviews' ); ?></td></tr>
				<tr><td><code>[wbw_agency_reviews id="7" layout="carousel"]</code></td><td><?php esc_html_e( 'Reviews of an agency. layout: list, carousel or grid. Also per_page, sort (newest, oldest, highest, lowest), summary="0", form="0".', 'wbw-reviews' ); ?></td></tr>
				<tr><td><code>[wbw_review_form type="agent" id="12"]</code></td><td><?php esc_html_e( 'Only the form. type="site" lets clients review your whole company.', 'wbw-reviews' ); ?></td></tr>
				<tr><td><code>[wbw_testimonials min="4" limit="6"]</code></td><td><?php esc_html_e( 'A carousel of your best reviews for the home page. layout="grid" shows them side by side; type and id limit them to one agent or agency.', 'wbw-reviews' ); ?></td></tr>
			</table>
			<p><?php esc_html_e( 'Protection against spam: a hidden trap field, a time check, at most three reviews per hour from one connection, one review per e-mail for each agent, and the Spam status for reviews full of links.', 'wbw-reviews' ); ?></p>
			<p><a href="https://webbuilderwordpress.com/wbw-reviews-plugin/" target="_blank" rel="noopener"><?php esc_html_e( 'Full tutorial with screenshots →', 'wbw-reviews' ); ?></a></p>
		</div>
		<?php
	}

	/* ------------------------------------------------------------ actions */

	private static function apply( $do, $id ) {
		$r = WBWRV_DB::get( $id );
		if ( ! $r ) {
			return;
		}
		switch ( $do ) {
			case 'approve':
				WBWRV_DB::update( $id, array( 'status' => 'approved' ) );
				break;
			case 'unapprove':
				WBWRV_DB::update( $id, array( 'status' => 'pending' ) );
				break;
			case 'spam':
				WBWRV_DB::update( $id, array( 'status' => 'spam' ) );
				break;
			case 'verify':
				WBWRV_DB::update( $id, array( 'verified' => 1, 'verified_by' => $r['verified_by'] ? $r['verified_by'] : 'admin' ) );
				break;
			case 'unverify':
				WBWRV_DB::update( $id, array( 'verified' => 0, 'verified_by' => '' ) );
				break;
			case 'delete':
				WBWRV_DB::delete( $id );
				break;
		}
	}

	public static function row_action() {
		$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( ! current_user_can( 'moderate_comments' ) || ! check_admin_referer( 'wbwrv_admin_' . $do . '_' . $id ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wbw-reviews' ) );
		}
		self::apply( $do, $id );
		wp_safe_redirect( add_query_arg( 'done', 'done', wp_get_referer() ? remove_query_arg( 'done', wp_get_referer() ) : self::url() ) );
		exit;
	}

	public static function bulk_action() {
		if ( ! current_user_can( 'moderate_comments' ) || ! check_admin_referer( 'wbwrv_admin_bulk' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wbw-reviews' ) );
		}
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		foreach ( isset( $_POST['ids'] ) ? array_map( 'absint', (array) $_POST['ids'] ) : array() as $id ) {
			self::apply( $do, $id );
		}
		wp_safe_redirect( add_query_arg( 'done', 'done', wp_get_referer() ? remove_query_arg( 'done', wp_get_referer() ) : self::url() ) );
		exit;
	}

	private static function parse_target( $v ) {
		$p    = explode( '-', sanitize_text_field( (string) $v ), 2 );
		$type = $p[0] ?? '';
		$id   = absint( $p[1] ?? 0 );
		return ( isset( WBWRV_DB::types()[ $type ] ) && WBWRV_DB::valid_target( $type, $id ) ) ? array( $type, 'site' === $type ? 0 : $id ) : null;
	}

	public static function save_review() {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! current_user_can( 'moderate_comments' ) || ! check_admin_referer( 'wbwrv_admin_save_' . $id ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wbw-reviews' ) );
		}
		$r = WBWRV_DB::get( $id );
		if ( ! $r ) {
			wp_safe_redirect( self::url() );
			exit;
		}
		$target = self::parse_target( wp_unslash( $_POST['target'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$reply  = isset( $_POST['reply'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reply'] ) ) : '';
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : $r['status'];
		$data   = array(
			'rating'   => max( 1, min( 5, isset( $_POST['rating'] ) ? absint( $_POST['rating'] ) : 5 ) ),
			'title'    => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
			'body'     => isset( $_POST['body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['body'] ) ) : '',
			'name'     => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'email'    => isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '',
			'status'   => isset( WBWRV_DB::statuses()[ $status ] ) ? $status : $r['status'],
			'verified' => empty( $_POST['verified'] ) ? 0 : 1,
			'reply'    => $reply,
		);
		$data['verified_by'] = $data['verified'] ? ( $r['verified_by'] ? $r['verified_by'] : 'admin' ) : '';
		if ( $reply !== (string) $r['reply'] ) {
			$data['reply_by'] = '' === $reply ? 0 : get_current_user_id();
			$data['reply_at'] = '' === $reply ? null : current_time( 'mysql', true );
		}
		if ( ! empty( $_POST['clear_reports'] ) ) {
			$data['reports']   = 0;
			$data['reporters'] = '';
		}
		if ( $target && ( $target[0] !== $r['target_type'] || $target[1] !== (int) $r['target_id'] ) ) {
			$data['target_type'] = $target[0];
			$data['target_id']   = $target[1];
		}
		WBWRV_DB::update( $id, $data );
		if ( isset( $data['target_type'] ) ) {
			WBWRV_DB::recount( $data['target_type'], $data['target_id'] );
		}
		wp_safe_redirect( self::url( array( 'done' => 'saved' ) ) );
		exit;
	}

	public static function send_invite() {
		if ( ! current_user_can( 'moderate_comments' ) || ! check_admin_referer( 'wbwrv_invite' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wbw-reviews' ) );
		}
		$target = self::parse_target( wp_unslash( $_POST['target'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$name   = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$email  = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$note   = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		if ( ! $target || '' === $name || ! is_email( $email ) ) {
			wp_safe_redirect( self::url( array( 'done' => 'bad' ), 'invite' ) );
			exit;
		}
		$token = WBWRV_DB::invite( $target[0], $target[1], $email, $name );
		$link  = add_query_arg( 'wbwrv_invite', $token, WBWRV_DB::target_url( $target[0], $target[1] ) ) . '#wbwrv-form-' . $target[0] . '-' . $target[1];
		$who   = WBWRV_DB::target_name( $target[0], $target[1] );
		/* translators: %s: agent, agency or company */
		$subject = sprintf( __( 'How was your experience with %s?', 'wbw-reviews' ), $who );
		$body    = sprintf( /* translators: %s: client name */ __( 'Hello %s,', 'wbw-reviews' ), $name ) . "\n\n" . ( '' !== $note ? $note . "\n\n" : '' )
			/* translators: %s: agent, agency or company */
			. sprintf( __( 'Would you take a minute to review %s? Your honest opinion helps other home buyers and renters.', 'wbw-reviews' ), $who ) . "\n\n" . $link . "\n\n"
			. __( 'This personal link works once and for 30 days.', 'wbw-reviews' ) . "\n\n" . get_bloginfo( 'name' );
		wp_mail( $email, $subject, $body );
		wp_safe_redirect( self::url( array( 'done' => 'invited' ), 'invite' ) );
		exit;
	}
}
