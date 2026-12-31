<?php
/**
 * Admin: approve / reject submitted properties (row actions, a reject page with
 * a reason, a side box in the editor), a "Submitted" view and a menu counter.
 *
 * @package WBWPropertySubmission
 */

defined( 'ABSPATH' ) || exit;

class WBWSUB_Admin {

	const REJECT = 'wbwsub-reject';

	public static function init() {
		$cpt = WBWSUB_Core::CPT;
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( "manage_{$cpt}_posts_columns", array( __CLASS__, 'columns' ), 20 );
		add_action( "manage_{$cpt}_posts_custom_column", array( __CLASS__, 'column' ), 10, 2 );
		add_filter( "views_edit-{$cpt}", array( __CLASS__, 'views' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'query' ) );
		add_action( 'admin_post_wbwsub_approve', array( __CLASS__, 'do_approve' ) );
		add_action( 'admin_post_wbwsub_reject', array( __CLASS__, 'do_reject' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
		add_action( 'add_meta_boxes_' . $cpt, array( __CLASS__, 'box' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'states' ), 10, 2 );
	}

	public static function assets() {
		$s = get_current_screen();
		if ( $s && ( WBWSUB_Core::CPT === $s->post_type || false !== strpos( $s->id, self::REJECT ) ) ) {
			wp_enqueue_style( 'wbwsub-admin', WBWSUB_URL . 'assets/admin.css', array(), WBWSUB_VERSION );
		}
	}

	private static function approve_url( $id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wbwsub_approve&id=' . $id ), 'wbwsub_approve_' . $id );
	}

	private static function reject_url( $id ) {
		return admin_url( 'edit.php?post_type=' . WBWSUB_Core::CPT . '&page=' . self::REJECT . '&id=' . $id );
	}

	public static function row_actions( $actions, $post ) {
		if ( WBWSUB_Core::CPT !== $post->post_type || ! WBWSUB_Core::is_submitted( $post->ID ) || ! current_user_can( 'publish_posts' ) ) {
			return $actions;
		}
		$new = array();
		if ( 'publish' !== $post->post_status ) {
			$new['wbwsub_approve'] = '<a href="' . esc_url( self::approve_url( $post->ID ) ) . '"><strong>' . esc_html__( 'Approve', 'wbw-property-submission' ) . '</strong></a>';
		}
		$new['wbwsub_reject'] = '<a class="wbwsub-red" href="' . esc_url( self::reject_url( $post->ID ) ) . '">' . esc_html__( 'Ask for changes', 'wbw-property-submission' ) . '</a>';
		return array_merge( $new, $actions );
	}

	public static function states( $states, $post ) {
		if ( WBWSUB_Core::CPT === $post->post_type && 'draft' === $post->post_status && get_post_meta( $post->ID, WBWSUB_Core::P . 'rejected', true ) ) {
			$states['wbwsub'] = __( 'Changes asked', 'wbw-property-submission' );
		}
		return $states;
	}

	public static function columns( $cols ) {
		$out = array();
		foreach ( $cols as $k => $v ) {
			if ( 'date' === $k ) {
				$out['wbwsub_by'] = __( 'Listed by', 'wbw-property-submission' );
			}
			$out[ $k ] = $v;
		}
		return $out;
	}

	public static function column( $col, $id ) {
		if ( 'wbwsub_by' !== $col ) {
			return;
		}
		if ( ! WBWSUB_Core::is_submitted( $id ) ) {
			echo '<span class="wbwsub-dim">' . esc_html__( 'Admin', 'wbw-property-submission' ) . '</span>';
			return;
		}
		$e = (string) get_post_meta( $id, WBWSUB_Core::P . 'email', true );
		echo '<span class="wbwsub-tag" title="' . esc_attr( $e ) . '">' . esc_html__( 'Front end', 'wbw-property-submission' ) . '</span><br>' . esc_html( (string) get_post_meta( $id, '_wbw_agent_name', true ) );
	}

	public static function views( $views ) {
		$n = count( get_posts( array( 'post_type' => WBWSUB_Core::CPT, 'post_status' => array( 'publish', 'pending', 'draft' ), 'numberposts' => 500, 'fields' => 'ids', 'meta_key' => WBWSUB_Core::P . 'submitted' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( ! $n ) {
			return $views;
		}
		$cur = isset( $_GET['wbwsub'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$views['wbwsub'] = '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . WBWSUB_Core::CPT . '&wbwsub=1' ) ) . '"' . ( $cur ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html__( 'From the front end', 'wbw-property-submission' ) . ' <span class="count">(' . number_format_i18n( $n ) . ')</span></a>';
		return $views;
	}

	public static function query( $q ) {
		if ( is_admin() && $q->is_main_query() && WBWSUB_Core::CPT === $q->get( 'post_type' ) && isset( $_GET['wbwsub'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$q->set( 'meta_key', WBWSUB_Core::P . 'submitted' );
		}
	}

	private static function pending() {
		return (int) ( wp_count_posts( WBWSUB_Core::CPT )->pending ?? 0 );
	}

	public static function menu() {
		add_submenu_page( '', __( 'Ask for changes', 'wbw-property-submission' ), '', 'publish_posts', self::REJECT, array( __CLASS__, 'reject_page' ) );
		global $menu, $submenu;
		$n = self::pending();
		if ( ! $n ) {
			return;
		}
		$slug   = 'edit.php?post_type=' . WBWSUB_Core::CPT;
		$bubble = ' <span class="awaiting-mod count-' . $n . '"><span class="pending-count">' . number_format_i18n( $n ) . '</span></span>';
		foreach ( (array) $menu as $k => $item ) {
			if ( isset( $item[2] ) && $slug === $item[2] ) {
				$menu[ $k ][0] .= $bubble; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
		foreach ( (array) ( $submenu[ $slug ] ?? array() ) as $k => $item ) {
			if ( isset( $item[2] ) && $slug === $item[2] ) {
				$submenu[ $slug ][ $k ][0] .= $bubble; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	}

	public static function do_approve() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( ! $id || ! check_admin_referer( 'wbwsub_approve_' . $id ) || ! current_user_can( 'publish_posts' ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-submission' ) );
		}
		WBWSUB_Core::approve( $id );
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . WBWSUB_Core::CPT . '&wbwsub_done=approved' ) );
		exit;
	}

	public static function do_reject() {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! $id || ! check_admin_referer( 'wbwsub_reject_' . $id ) || ! current_user_can( 'publish_posts' ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-submission' ) );
		}
		WBWSUB_Core::reject( $id, isset( $_POST['reason'] ) ? wp_unslash( $_POST['reason'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized in reject().
		wp_safe_redirect( admin_url( 'edit.php?post_type=' . WBWSUB_Core::CPT . '&wbwsub_done=rejected' ) );
		exit;
	}

	public static function reject_page() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $id || WBWSUB_Core::CPT !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			echo '<div class="wrap"><p>' . esc_html__( 'Property not found.', 'wbw-property-submission' ) . '</p></div>';
			return;
		}
		$quick = array(
			__( 'Please add clearer photos (bright, in focus, no watermarks).', 'wbw-property-submission' ),
			__( 'Please add the price.', 'wbw-property-submission' ),
			__( 'Please write a longer description: rooms, condition and what is nearby.', 'wbw-property-submission' ),
			__( 'Please check the address and the area.', 'wbw-property-submission' ),
			__( 'This property is already listed on our website.', 'wbw-property-submission' ),
		);
		?>
		<div class="wrap wbwsub-rej">
			<h1><?php esc_html_e( 'Ask for changes', 'wbw-property-submission' ); ?></h1>
			<div class="wbwsub-rej-prop">
				<?php echo get_the_post_thumbnail( $id, 'thumbnail' ); ?>
				<div><strong><?php echo esc_html( get_the_title( $id ) ); ?></strong><br><?php echo esc_html( WBWPM_Data::format_price( $id ) . ' · ' . get_post_meta( $id, '_wbw_address', true ) ); ?><br>
				<a href="<?php echo esc_url( get_preview_post_link( $id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview ↗', 'wbw-property-submission' ); ?></a></div>
			</div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="wbwsub_reject"><input type="hidden" name="id" value="<?php echo (int) $id; ?>">
				<?php wp_nonce_field( 'wbwsub_reject_' . $id ); ?>
				<p><label for="wbwsub-reason"><strong><?php esc_html_e( 'What should the owner change?', 'wbw-property-submission' ); ?></strong></label></p>
				<p class="wbwsub-quick">
					<?php foreach ( $quick as $q ) : ?>
						<button type="button" class="button" data-text="<?php echo esc_attr( $q ); ?>">+ <?php echo esc_html( $q ); ?></button>
					<?php endforeach; ?>
				</p>
				<textarea id="wbwsub-reason" name="reason" rows="6" class="large-text"><?php echo esc_textarea( (string) get_post_meta( $id, WBWSUB_Core::P . 'rejected', true ) ); ?></textarea>
				<p class="description"><?php esc_html_e( 'The property goes back to draft and the owner gets this text by email, with a link to edit the listing. It is also shown in their My Properties page.', 'wbw-property-submission' ); ?></p>
				<p><?php submit_button( __( 'Send to the owner', 'wbw-property-submission' ), 'primary large', 'submit', false ); ?> <a class="button button-large" href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . WBWSUB_Core::CPT ) ); ?>"><?php esc_html_e( 'Cancel', 'wbw-property-submission' ); ?></a></p>
			</form>
		</div>
		<script>
		document.querySelectorAll('.wbwsub-quick [data-text]').forEach(function (b) {
			b.addEventListener('click', function () { var t = document.getElementById('wbwsub-reason'); t.value = (t.value.trim() ? t.value.trim() + '\n' : '') + b.dataset.text; t.focus(); });
		});
		</script>
		<?php
	}

	public static function box( $post ) {
		if ( ! WBWSUB_Core::is_submitted( $post->ID ) ) {
			return;
		}
		add_meta_box( 'wbwsub_box', __( 'Front-end submission', 'wbw-property-submission' ), array( __CLASS__, 'box_html' ), WBWSUB_Core::CPT, 'side', 'high' );
	}

	public static function box_html( $post ) {
		$when = (int) get_post_meta( $post->ID, WBWSUB_Core::P . 'submitted', true );
		$rej  = (string) get_post_meta( $post->ID, WBWSUB_Core::P . 'rejected', true );
		echo '<p>' . esc_html( (string) get_post_meta( $post->ID, '_wbw_agent_name', true ) ) . '<br>' . esc_html( (string) get_post_meta( $post->ID, WBWSUB_Core::P . 'email', true ) ) . '<br><small>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $when ) ) . '</small></p>';
		if ( $rej ) {
			echo '<p class="wbwsub-box-rej"><strong>' . esc_html__( 'Changes asked:', 'wbw-property-submission' ) . '</strong><br>' . nl2br( esc_html( $rej ) ) . '</p>';
		}
		if ( current_user_can( 'publish_posts' ) ) {
			echo '<p>';
			if ( 'publish' !== $post->post_status ) {
				echo '<a class="button button-primary" href="' . esc_url( self::approve_url( $post->ID ) ) . '">' . esc_html__( 'Approve', 'wbw-property-submission' ) . '</a> ';
			}
			echo '<a class="button" href="' . esc_url( self::reject_url( $post->ID ) ) . '">' . esc_html__( 'Ask for changes', 'wbw-property-submission' ) . '</a></p>';
			echo '<p class="description">' . esc_html__( 'Save your own edits first. Approve publishes the property and emails the owner.', 'wbw-property-submission' ) . '</p>';
		}
	}

	public static function notice() {
		$s = get_current_screen();
		if ( ! $s || 'edit-' . WBWSUB_Core::CPT !== $s->id ) {
			return;
		}
		$done = isset( $_GET['wbwsub_done'] ) ? sanitize_key( $_GET['wbwsub_done'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'approved' === $done ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Property approved and published. The owner has been emailed.', 'wbw-property-submission' ) . '</p></div>';
		} elseif ( 'rejected' === $done ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'The owner has been emailed what to change. The property is a draft until they send it again.', 'wbw-property-submission' ) . '</p></div>';
		}
		$n = self::pending();
		if ( $n && ! isset( $_GET['post_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			/* translators: %s: number */
			echo '<div class="notice notice-info"><p>' . esc_html( sprintf( _n( '%s property is waiting for your review.', '%s properties are waiting for your review.', $n, 'wbw-property-submission' ), number_format_i18n( $n ) ) ) . ' <a href="' . esc_url( admin_url( 'edit.php?post_status=pending&post_type=' . WBWSUB_Core::CPT ) ) . '">' . esc_html__( 'Review now', 'wbw-property-submission' ) . '</a></p></div>';
		}
	}
}
