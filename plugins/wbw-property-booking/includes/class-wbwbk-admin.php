<?php
/**
 * Admin: the viewings list (status tabs, upcoming / past, agent filter, quick
 * Confirm / Cancel), the viewing screen, agent viewing hours and the dashboard widget.
 *
 * @package WBWPropertyBooking
 */

defined( 'ABSPATH' ) || exit;

class WBWBK_Admin {

	public static function init() {
		$cpt = WBWBK_Core::CPT;
		add_filter( "manage_{$cpt}_posts_columns", array( __CLASS__, 'columns' ) );
		add_action( "manage_{$cpt}_posts_custom_column", array( __CLASS__, 'column' ), 10, 2 );
		add_filter( "manage_edit-{$cpt}_sortable_columns", array( __CLASS__, 'sortable' ) );
		add_filter( "bulk_actions-edit-{$cpt}", array( __CLASS__, 'bulk_actions' ) );
		add_filter( "handle_bulk_actions-edit-{$cpt}", array( __CLASS__, 'handle_bulk' ), 10, 3 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'display_post_states', array( __CLASS__, 'no_states' ), 10, 2 );
		add_filter( "views_edit-{$cpt}", array( __CLASS__, 'views' ) );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'filters' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'query' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ), 10, 2 );
		add_action( 'save_post_' . $cpt, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'save_post_wbw_agent', array( __CLASS__, 'save_agent' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'keep_status' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_menu', array( __CLASS__, 'bubble' ), 99 );
		add_action( 'admin_post_wbwbk_quick', array( __CLASS__, 'quick' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'dashboard' ) );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_filter( 'disable_months_dropdown', array( __CLASS__, 'no_months' ), 10, 2 );
	}

	public static function no_months( $off, $post_type ) {
		return WBWBK_Core::CPT === $post_type ? true : $off;
	}

	public static function assets() {
		$s = get_current_screen();
		if ( $s && ( WBWBK_Core::CPT === $s->post_type || 'wbw_agent' === $s->post_type || 'dashboard' === $s->id ) ) {
			wp_enqueue_style( 'wbwbk-admin', WBWBK_URL . 'assets/admin.css', array(), WBWBK_VERSION );
		}
	}

	/* ------------------------------------------------------------ list */

	public static function columns( $cols ) {
		return array(
			'cb'            => $cols['cb'],
			'wbwbk_when'    => __( 'When', 'wbw-property-booking' ),
			'title'         => __( 'Visitor', 'wbw-property-booking' ),
			'wbwbk_status'  => __( 'Status', 'wbw-property-booking' ),
			'wbwbk_contact' => __( 'Contact', 'wbw-property-booking' ),
			'wbwbk_prop'    => __( 'Property', 'wbw-property-booking' ),
			'wbwbk_agent'   => __( 'Agent', 'wbw-property-booking' ),
		);
	}

	public static function sortable( $cols ) {
		$cols['wbwbk_when'] = array( 'wbwbk_when', false );
		return $cols;
	}

	public static function badge( $status ) {
		$key = isset( WBWBK_Core::statuses()[ $status ] ) ? $status : 'wbwbk_pending';
		return '<span class="wbwbk-badge is-' . esc_attr( substr( $key, 6 ) ) . '">' . esc_html( WBWBK_Core::short_status( $key ) ) . '</span>';
	}

	public static function column( $col, $id ) {
		$b = WBWBK_Core::get( $id );
		if ( ! $b ) {
			return;
		}
		switch ( $col ) {
			case 'wbwbk_when':
				if ( $b['start'] ) {
					echo '<strong class="wbwbk-when' . ( $b['start'] < time() ? ' is-past' : '' ) . '">' . esc_html( wp_date( 'D j M', $b['start'] ) ) . '<br>' . esc_html( wp_date( get_option( 'time_format' ), $b['start'] ) ) . '</strong>';
					if ( $b['start'] > time() && $b['start'] - time() < DAY_IN_SECONDS * 2 ) {
						echo '<br><small class="wbwbk-soon">' . esc_html( sprintf( /* translators: %s: time, e.g. 5 hours */ __( 'in %s', 'wbw-property-booking' ), human_time_diff( $b['start'] ) ) ) . '</small>';
					}
				}
				break;
			case 'wbwbk_status':
				echo self::badge( $b['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in badge().
				break;
			case 'wbwbk_contact':
				if ( $b['phone'] ) {
					echo '<a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $b['phone'] ) ) . '">' . esc_html( $b['phone'] ) . '</a><br>';
				}
				if ( $b['email'] ) {
					echo '<a href="' . esc_url( 'mailto:' . $b['email'] ) . '">' . esc_html( $b['email'] ) . '</a>';
				}
				break;
			case 'wbwbk_prop':
				if ( $b['property_id'] ) {
					echo '<a href="' . esc_url( $b['property_url'] ) . '" target="_blank" rel="noopener">' . esc_html( $b['property_title'] ) . '</a>';
					if ( $b['property_code'] ) {
						echo '<br><code>' . esc_html( $b['property_code'] ) . '</code>';
					}
				}
				break;
			case 'wbwbk_agent':
				echo $b['agent_name'] ? esc_html( $b['agent_name'] ) : '—';
				break;
		}
	}

	public static function no_states( $states, $post ) {
		return WBWBK_Core::CPT === $post->post_type ? array() : $states;
	}

	private static function quick_url( $id, $status ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wbwbk_quick&id=' . $id . '&to=' . $status ), 'wbwbk_quick_' . $id );
	}

	public static function row_actions( $actions, $post ) {
		if ( WBWBK_Core::CPT !== $post->post_type ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'], $actions['view'] );
		$new = array();
		if ( 'wbwbk_pending' === $post->post_status ) {
			$new['wbwbk_confirm'] = '<a href="' . esc_url( self::quick_url( $post->ID, 'wbwbk_confirmed' ) ) . '"><strong>' . esc_html__( 'Confirm', 'wbw-property-booking' ) . '</strong></a>';
		}
		if ( in_array( $post->post_status, array( 'wbwbk_pending', 'wbwbk_confirmed' ), true ) ) {
			$new['wbwbk_cancel'] = '<a class="wbwbk-red" href="' . esc_url( self::quick_url( $post->ID, 'wbwbk_cancelled' ) ) . '">' . esc_html__( 'Cancel', 'wbw-property-booking' ) . '</a>';
		}
		if ( 'wbwbk_confirmed' === $post->post_status ) {
			$new['wbwbk_done'] = '<a href="' . esc_url( self::quick_url( $post->ID, 'wbwbk_completed' ) ) . '">' . esc_html__( 'Mark as completed', 'wbw-property-booking' ) . '</a>';
		}
		return array_merge( $new, $actions );
	}

	public static function quick() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$to = isset( $_GET['to'] ) ? sanitize_key( $_GET['to'] ) : '';
		if ( ! $id || ! check_admin_referer( 'wbwbk_quick_' . $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-property-booking' ) );
		}
		WBWBK_Core::set_status( $id, $to );
		wp_safe_redirect( add_query_arg( 'wbwbk_done', 1, wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=' . WBWBK_Core::CPT ) ) );
		exit;
	}

	public static function bulk_actions( $actions ) {
		unset( $actions['edit'] );
		$actions['wbwbk_set_wbwbk_confirmed'] = __( 'Confirm (emails the visitor)', 'wbw-property-booking' );
		$actions['wbwbk_set_wbwbk_completed'] = __( 'Mark as completed', 'wbw-property-booking' );
		$actions['wbwbk_set_wbwbk_cancelled'] = __( 'Cancel (emails the visitor)', 'wbw-property-booking' );
		return $actions;
	}

	public static function handle_bulk( $redirect, $action, $ids ) {
		if ( 0 !== strpos( $action, 'wbwbk_set_' ) ) {
			return $redirect;
		}
		$done = 0;
		foreach ( (array) $ids as $id ) {
			if ( current_user_can( 'edit_post', $id ) && WBWBK_Core::set_status( (int) $id, substr( $action, 10 ) ) ) {
				++$done;
			}
		}
		return add_query_arg( 'wbwbk_done', $done, $redirect );
	}

	public static function notice() {
		$s = get_current_screen();
		if ( ! $s || WBWBK_Core::CPT !== $s->post_type || ! isset( $_GET['wbwbk_done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Viewings updated. The visitors have been emailed.', 'wbw-property-booking' ) . '</p></div>';
	}

	/** Adds "Upcoming" first in the status tabs. */
	public static function views( $views ) {
		$base  = admin_url( 'edit.php?post_type=' . WBWBK_Core::CPT );
		$cur   = isset( $_GET['wbwbk_when'] ) && 'upcoming' === $_GET['wbwbk_when']; // phpcs:ignore WordPress.Security.NonceVerification
		$count = count( self::upcoming_ids( 500 ) );
		$link  = '<a href="' . esc_url( add_query_arg( 'wbwbk_when', 'upcoming', $base ) ) . '"' . ( $cur ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html__( 'Upcoming', 'wbw-property-booking' ) . ' <span class="count">(' . number_format_i18n( $count ) . ')</span></a>';
		if ( $cur && isset( $views['all'] ) ) {
			$views['all'] = str_replace( array( ' class="current"', ' aria-current="page"' ), '', $views['all'] );
		}
		return array( 'wbwbk_upcoming' => $link ) + $views;
	}

	public static function upcoming_ids( $limit = 10, $author = 0 ) {
		$args = array(
			'post_type'   => WBWBK_Core::CPT,
			'post_status' => array( 'wbwbk_pending', 'wbwbk_confirmed' ),
			'numberposts' => $limit,
			'fields'      => 'ids',
			'meta_key'    => WBWBK_Core::P . 'start', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'     => 'meta_value_num',
			'order'       => 'ASC',
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'key'     => WBWBK_Core::P . 'start',
					'value'   => time() - HOUR_IN_SECONDS,
					'compare' => '>=',
					'type'    => 'NUMERIC',
				),
			),
		);
		if ( $author ) {
			$args['author'] = $author;
		}
		return get_posts( $args );
	}

	public static function filters( $post_type ) {
		if ( WBWBK_Core::CPT !== $post_type || ! post_type_exists( 'wbw_agent' ) || ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}
		$sel    = isset( $_GET['wbwbk_agent'] ) ? absint( $_GET['wbwbk_agent'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$agents = get_posts( array( 'post_type' => 'wbw_agent', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
		if ( ! $agents ) {
			return;
		}
		echo '<select name="wbwbk_agent"><option value="0">' . esc_html__( 'All agents', 'wbw-property-booking' ) . '</option>';
		foreach ( $agents as $a ) {
			echo '<option value="' . (int) $a->ID . '" ' . selected( $sel, $a->ID, false ) . '>' . esc_html( $a->post_title ) . '</option>';
		}
		echo '</select>';
		if ( isset( $_GET['wbwbk_when'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<input type="hidden" name="wbwbk_when" value="upcoming">';
		}
	}

	public static function query( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || WBWBK_Core::CPT !== $q->get( 'post_type' ) ) {
			return;
		}
		$meta  = array();
		$agent = isset( $_GET['wbwbk_agent'] ) ? absint( $_GET['wbwbk_agent'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $agent ) {
			$meta[] = array( 'key' => WBWBK_Core::P . 'agent_id', 'value' => $agent );
		}
		if ( isset( $_GET['wbwbk_when'] ) && 'upcoming' === $_GET['wbwbk_when'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			$meta[] = array( 'key' => WBWBK_Core::P . 'start', 'value' => time() - HOUR_IN_SECONDS, 'compare' => '>=', 'type' => 'NUMERIC' );
			$q->set( 'post_status', array( 'wbwbk_pending', 'wbwbk_confirmed' ) );
			$q->set( 'meta_key', WBWBK_Core::P . 'start' );
			$q->set( 'orderby', 'meta_value_num' );
			$q->set( 'order', 'ASC' );
		} elseif ( ! $q->get( 'orderby' ) || 'wbwbk_when' === $q->get( 'orderby' ) ) {
			$q->set( 'meta_key', WBWBK_Core::P . 'start' );
			$q->set( 'orderby', 'meta_value_num' );
			$q->set( 'order', 'asc' === strtolower( (string) $q->get( 'order' ) ) ? 'ASC' : 'DESC' );
		}
		if ( $meta ) {
			$q->set( 'meta_query', $meta );
		}
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			$q->set( 'author', get_current_user_id() );
		}
	}

	public static function bubble() {
		global $submenu;
		$n = WBWBK_Core::counts()['wbwbk_pending'];
		if ( ! $n ) {
			return;
		}
		$link = 'edit.php?post_type=' . WBWBK_Core::CPT;
		foreach ( (array) $submenu as $parent => $items ) {
			foreach ( $items as $k => $item ) {
				if ( isset( $item[2] ) && $link === $item[2] ) {
					$submenu[ $parent ][ $k ][0] .= ' <span class="awaiting-mod count-' . (int) $n . '"><span class="pending-count">' . number_format_i18n( $n ) . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
				}
			}
		}
	}

	/* ------------------------------------------------------------ viewing screen */

	public static function messages( $m ) {
		$m[ WBWBK_Core::CPT ]    = array_fill( 0, 11, __( 'Viewing saved.', 'wbw-property-booking' ) );
		$m[ WBWBK_Core::CPT ][0] = '';
		return $m;
	}

	public static function boxes( $post_type, $post ) {
		if ( 'wbw_agent' === $post_type ) {
			add_meta_box( 'wbwbk_hours', __( 'Viewing hours', 'wbw-property-booking' ), array( __CLASS__, 'agent_box' ), 'wbw_agent', 'normal', 'default' );
			return;
		}
		if ( WBWBK_Core::CPT !== $post_type ) {
			return;
		}
		remove_meta_box( 'submitdiv', WBWBK_Core::CPT, 'side' );
		remove_meta_box( 'slugdiv', WBWBK_Core::CPT, 'normal' );
		add_meta_box( 'wbwbk_details', __( 'Viewing details', 'wbw-property-booking' ), array( __CLASS__, 'box_details' ), WBWBK_Core::CPT, 'normal', 'high' );
		add_meta_box( 'wbwbk_notes', __( 'Notes and history', 'wbw-property-booking' ), array( __CLASS__, 'box_notes' ), WBWBK_Core::CPT, 'normal', 'default' );
		add_meta_box( 'wbwbk_status', __( 'Status', 'wbw-property-booking' ), array( __CLASS__, 'box_status' ), WBWBK_Core::CPT, 'side', 'high' );
	}

	private static function current( $post ) {
		$b = 'auto-draft' !== $post->post_status ? WBWBK_Core::get( $post->ID ) : null;
		if ( $b ) {
			return $b;
		}
		$pid = isset( $_GET['property'] ) ? absint( $_GET['property'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		return array( 'id' => 0, 'name' => '', 'note' => '', 'status' => 'wbwbk_confirmed', 'phone' => '', 'email' => '', 'date' => WBWBK_Core::today(), 'time' => '11:00', 'start' => 0, 'property_id' => $pid, 'agent_id' => 0, 'when' => '', 'property_url' => '', 'agent_name' => '', 'token' => '' );
	}

	public static function box_details( $post ) {
		$b     = self::current( $post );
		$props = get_posts( array( 'post_type' => 'wbw_property', 'numberposts' => 300, 'orderby' => 'title', 'order' => 'ASC' ) );
		wp_nonce_field( 'wbwbk_save', 'wbwbk_nonce' );
		?>
		<div class="wbwbk-fields">
			<p><label for="wbwbk_date"><?php esc_html_e( 'Date', 'wbw-property-booking' ); ?></label><input type="date" id="wbwbk_date" name="wbwbk[date]" value="<?php echo esc_attr( $b['date'] ); ?>" required></p>
			<p><label for="wbwbk_time"><?php esc_html_e( 'Time', 'wbw-property-booking' ); ?></label><input type="time" id="wbwbk_time" name="wbwbk[time]" value="<?php echo esc_attr( $b['time'] ); ?>" required></p>
			<p class="is-wide"><label for="wbwbk_prop"><?php esc_html_e( 'Property', 'wbw-property-booking' ); ?></label><select id="wbwbk_prop" name="wbwbk[property_id]">
				<?php foreach ( $props as $p ) : ?>
					<option value="<?php echo (int) $p->ID; ?>" <?php selected( $b['property_id'], $p->ID ); ?>><?php echo esc_html( $p->post_title ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( $b['property_url'] ) : ?>
				<a href="<?php echo esc_url( $b['property_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View property ↗', 'wbw-property-booking' ); ?></a>
			<?php endif; ?></p>
			<p><label for="wbwbk_phone"><?php esc_html_e( 'Phone / WhatsApp', 'wbw-property-booking' ); ?></label><input type="tel" id="wbwbk_phone" name="wbwbk[phone]" value="<?php echo esc_attr( $b['phone'] ); ?>"></p>
			<p><label for="wbwbk_email"><?php esc_html_e( 'Email', 'wbw-property-booking' ); ?></label><input type="email" id="wbwbk_email" name="wbwbk[email]" value="<?php echo esc_attr( $b['email'] ); ?>"></p>
			<p class="is-wide"><label for="wbwbk_note"><?php esc_html_e( 'Visitor\'s message', 'wbw-property-booking' ); ?></label><textarea id="wbwbk_note" name="wbwbk[note]" rows="3"><?php echo esc_textarea( $b['note'] ); ?></textarea></p>
		</div>
		<p class="description"><?php esc_html_e( 'Changing the date or time emails the visitor the new time. You can choose any time here, also outside the opening hours.', 'wbw-property-booking' ); ?></p>
		<?php if ( $b['phone'] || $b['email'] ) : ?>
			<p class="wbwbk-reply">
				<?php if ( $b['phone'] ) : ?>
					<a class="button" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $b['phone'] ) ); ?>"><?php esc_html_e( 'Call', 'wbw-property-booking' ); ?></a>
					<a class="button wbwbk-wa" href="<?php echo esc_url( 'https://wa.me/' . preg_replace( '/[^0-9]/', '', $b['phone'] ) . '?text=' . rawurlencode( sprintf( /* translators: 1: name 2: date and time */ __( 'Hi %1$s, about your viewing on %2$s: ', 'wbw-property-booking' ), $b['name'], $b['when'] ) ) ); ?>" target="_blank" rel="noopener">WhatsApp</a>
				<?php endif; ?>
				<?php if ( $b['email'] ) : ?>
					<a class="button" href="<?php echo esc_url( 'mailto:' . $b['email'] ); ?>"><?php esc_html_e( 'Email', 'wbw-property-booking' ); ?></a>
				<?php endif; ?>
				<?php if ( $b['token'] ) : ?>
					<a class="button-link" href="<?php echo esc_url( WBWBK_Core::manage_url( $b ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Visitor\'s booking page ↗', 'wbw-property-booking' ); ?></a>
				<?php endif; ?>
			</p>
		<?php endif; ?>
		<?php
	}

	public static function box_status( $post ) {
		$b = self::current( $post );
		?>
		<?php if ( $b['when'] ) : ?>
			<p class="wbwbk-big"><?php echo esc_html( $b['when'] ); ?></p>
		<?php endif; ?>
		<p><label for="wbwbk_st"><strong><?php esc_html_e( 'Status', 'wbw-property-booking' ); ?></strong></label><br>
			<select id="wbwbk_st" name="wbwbk_status" class="widefat">
				<?php foreach ( WBWBK_Core::statuses() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $b['status'], $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select></p>
		<p class="description"><?php esc_html_e( 'Confirmed and Cancelled email the visitor.', 'wbw-property-booking' ); ?></p>
		<?php if ( $b['agent_name'] ) : ?>
			<p><?php /* translators: %s: agent name */ echo esc_html( sprintf( __( 'Agent: %s', 'wbw-property-booking' ), $b['agent_name'] ) ); ?></p>
		<?php endif; ?>
		<div class="wbwbk-save">
			<?php if ( 'auto-draft' !== $post->post_status && current_user_can( 'delete_post', $post->ID ) ) : ?>
				<a class="submitdelete" href="<?php echo esc_url( get_delete_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Move to trash', 'wbw-property-booking' ); ?></a>
			<?php endif; ?>
			<?php submit_button( 'auto-draft' === $post->post_status ? __( 'Add viewing', 'wbw-property-booking' ) : __( 'Save', 'wbw-property-booking' ), 'primary large', 'publish', false ); ?>
		</div>
		<?php
	}

	public static function box_notes( $post ) {
		echo '<p><label for="wbwbk_addnote" class="screen-reader-text">' . esc_html__( 'Add a note', 'wbw-property-booking' ) . '</label><textarea id="wbwbk_addnote" name="wbwbk_note" rows="2" class="widefat" placeholder="' . esc_attr__( 'Add a note: feedback after the viewing, next step…', 'wbw-property-booking' ) . '"></textarea></p>';
		$notes = array_reverse( WBWBK_Core::notes( $post->ID ) );
		if ( ! $notes ) {
			return;
		}
		echo '<ol class="wbwbk-notes">';
		foreach ( $notes as $n ) {
			$u = ! empty( $n['u'] ) ? get_userdata( (int) $n['u'] ) : null;
			echo '<li><div>' . nl2br( esc_html( $n['text'] ) ) . '</div><small>' . esc_html( ( $u ? $u->display_name : __( 'System', 'wbw-property-booking' ) ) . ' · ' . wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $n['t'] ) ) . '</small></li>';
		}
		echo '</ol>';
	}

	public static function keep_status( $data, $postarr ) {
		if ( WBWBK_Core::CPT !== $data['post_type'] || in_array( $data['post_status'], array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
			return $data;
		}
		if ( isset( WBWBK_Core::statuses()[ $data['post_status'] ] ) ) {
			return $data;
		}
		$old                 = ! empty( $postarr['ID'] ) ? get_post_status( $postarr['ID'] ) : '';
		$data['post_status'] = isset( WBWBK_Core::statuses()[ $old ] ) ? $old : 'wbwbk_confirmed';
		return $data;
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['wbwbk_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwbk_nonce'] ), 'wbwbk_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		remove_action( 'save_post_' . WBWBK_Core::CPT, array( __CLASS__, 'save' ), 10 );
		$in   = isset( $_POST['wbwbk'] ) ? wp_unslash( (array) $_POST['wbwbk'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field.
		$p    = WBWBK_Core::P;
		$new  = '' === (string) get_post_meta( $post_id, $p . 'token', true );
		$date = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $in['date'] ?? '' ) ) ? $in['date'] : WBWBK_Core::today();
		$time = WBWBK_Core::clean_time( substr( (string) ( $in['time'] ?? '' ), 0, 5 ), '11:00' );
		$pid  = absint( $in['property_id'] ?? 0 );
		$pid  = 'wbw_property' === get_post_type( $pid ) ? $pid : 0;
		$old  = WBWBK_Core::get( $post_id );
		$moved = ! $new && ( $old['date'] !== $date || $old['time'] !== $time );

		update_post_meta( $post_id, $p . 'phone', sanitize_text_field( $in['phone'] ?? '' ) );
		update_post_meta( $post_id, $p . 'email', sanitize_email( $in['email'] ?? '' ) );
		update_post_meta( $post_id, $p . 'property_id', $pid );
		update_post_meta( $post_id, $p . 'agent_id', $pid ? WBWBK_Core::property_agent( $pid ) : 0 );
		update_post_meta( $post_id, $p . 'date', $date );
		update_post_meta( $post_id, $p . 'time', $time );
		update_post_meta( $post_id, $p . 'start', WBWBK_Core::ts( $date, $time ) );
		if ( $new ) {
			update_post_meta( $post_id, $p . 'token', wp_generate_password( 32, false, false ) );
			update_post_meta( $post_id, $p . 'duration', max( 5, (int) WBWBK_Core::options()['slot'] ) );
			WBWBK_Core::add_note( $post_id, __( 'Added by hand', 'wbw-property-booking' ) );
		}
		wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => sanitize_textarea_field( $in['note'] ?? '' ),
			)
		);
		if ( $moved ) {
			delete_post_meta( $post_id, $p . 'reminded' );
			$b = WBWBK_Core::get( $post_id );
			/* translators: 1: old date and time 2: new date and time */
			WBWBK_Core::add_note( $post_id, sprintf( __( 'Moved from %1$s to %2$s', 'wbw-property-booking' ), $old['when'], $b['when'] ) );
			WBWBK_Core::mail_customer( $b, 'rescheduled' );
		}
		$status = isset( $_POST['wbwbk_status'] ) ? sanitize_key( $_POST['wbwbk_status'] ) : '';
		if ( $status && ( $new || $status !== $post->post_status ) ) {
			if ( $new ) {
				wp_update_post( array( 'ID' => $post_id, 'post_status' => $status ) );
				if ( 'wbwbk_confirmed' === $status ) {
					WBWBK_Core::mail_customer( WBWBK_Core::get( $post_id ), 'confirmed' );
				}
			} else {
				WBWBK_Core::set_status( $post_id, $status );
			}
		}
		$note = isset( $_POST['wbwbk_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wbwbk_note'] ) ) : '';
		if ( '' !== $note ) {
			WBWBK_Core::add_note( $post_id, $note );
		}
		add_action( 'save_post_' . WBWBK_Core::CPT, array( __CLASS__, 'save' ), 10, 2 );
	}

	/* ------------------------------------------------------------ agent hours */

	public static function agent_box( $post ) {
		$p     = WBWBK_Core::P;
		$own   = (bool) get_post_meta( $post->ID, $p . 'own', true );
		$o     = WBWBK_Core::options();
		$days  = get_post_meta( $post->ID, $p . 'days', true );
		$days  = is_array( $days ) ? array_map( 'intval', $days ) : $o['days'];
		$start = WBWBK_Core::clean_time( get_post_meta( $post->ID, $p . 'start', true ), $o['start'] );
		$end   = WBWBK_Core::clean_time( get_post_meta( $post->ID, $p . 'end', true ), $o['end'] );
		wp_nonce_field( 'wbwbk_agent', 'wbwbk_agent_nonce' );
		?>
		<p><label><input type="checkbox" name="wbwbk_agent[own]" value="1" <?php checked( $own ); ?>> <?php esc_html_e( 'This agent has their own viewing hours', 'wbw-property-booking' ); ?></label><br>
		<span class="description"><?php esc_html_e( 'Untick to use the opening hours in Viewing Settings.', 'wbw-property-booking' ); ?></span></p>
		<p class="wbwbk-days-pick">
			<?php foreach ( WBWBK_Core::day_names() as $i => $name ) : ?>
				<label><input type="checkbox" name="wbwbk_agent[days][]" value="<?php echo (int) $i; ?>" <?php checked( in_array( $i, $days, true ) ); ?>> <?php echo esc_html( $name ); ?></label>
			<?php endforeach; ?>
		</p>
		<p><label><?php esc_html_e( 'From', 'wbw-property-booking' ); ?> <input type="time" name="wbwbk_agent[start]" value="<?php echo esc_attr( $start ); ?>"></label>
		<label><?php esc_html_e( 'to', 'wbw-property-booking' ); ?> <input type="time" name="wbwbk_agent[end]" value="<?php echo esc_attr( $end ); ?>"></label></p>
		<p><label for="wbwbk_off"><strong><?php esc_html_e( 'Days off', 'wbw-property-booking' ); ?></strong></label><br>
		<textarea id="wbwbk_off" name="wbwbk_agent[off]" rows="2" class="large-text" placeholder="2026-12-31&#10;2027-01-01"><?php echo esc_textarea( (string) get_post_meta( $post->ID, $p . 'off', true ) ); ?></textarea>
		<span class="description"><?php esc_html_e( 'One date per line (YYYY-MM-DD): holidays, leave, training. These always apply, also without own hours.', 'wbw-property-booking' ); ?></span></p>
		<?php
	}

	public static function save_agent( $post_id ) {
		if ( ! isset( $_POST['wbwbk_agent_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwbk_agent_nonce'] ), 'wbwbk_agent' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = isset( $_POST['wbwbk_agent'] ) ? wp_unslash( (array) $_POST['wbwbk_agent'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field.
		$p  = WBWBK_Core::P;
		update_post_meta( $post_id, $p . 'own', empty( $in['own'] ) ? 0 : 1 );
		update_post_meta( $post_id, $p . 'days', array_values( array_intersect( array_map( 'intval', (array) ( $in['days'] ?? array() ) ), range( 0, 6 ) ) ) );
		update_post_meta( $post_id, $p . 'start', WBWBK_Core::clean_time( substr( (string) ( $in['start'] ?? '' ), 0, 5 ), '10:00' ) );
		update_post_meta( $post_id, $p . 'end', WBWBK_Core::clean_time( substr( (string) ( $in['end'] ?? '' ), 0, 5 ), '18:00' ) );
		update_post_meta( $post_id, $p . 'off', sanitize_textarea_field( $in['off'] ?? '' ) );
	}

	/* ------------------------------------------------------------ dashboard */

	public static function dashboard() {
		if ( current_user_can( 'edit_posts' ) ) {
			wp_add_dashboard_widget( 'wbwbk_dash', __( 'Upcoming viewings', 'wbw-property-booking' ), array( __CLASS__, 'widget' ) );
		}
	}

	public static function widget() {
		$ids = self::upcoming_ids( 6, current_user_can( 'edit_others_posts' ) ? 0 : get_current_user_id() );
		if ( ! $ids ) {
			echo '<p>' . esc_html__( 'No viewings booked yet.', 'wbw-property-booking' ) . '</p>';
		} else {
			echo '<ul class="wbwbk-dash">';
			foreach ( $ids as $id ) {
				$b = WBWBK_Core::get( $id );
				echo '<li><span class="wbwbk-dash-d"><b>' . esc_html( wp_date( 'j', $b['start'] ) ) . '</b>' . esc_html( wp_date( 'M', $b['start'] ) ) . '</span><span><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( wp_date( 'D ' . get_option( 'time_format' ), $b['start'] ) . ' · ' . $b['name'] ) . '</a><br><small>' . esc_html( $b['property_title'] ) . '</small></span>' . self::badge( $b['status'] ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput -- badge() escapes.
			}
			echo '</ul>';
		}
		echo '<p><a class="button button-primary" href="' . esc_url( admin_url( 'edit.php?post_type=' . WBWBK_Core::CPT . '&wbwbk_when=upcoming' ) ) . '">' . esc_html__( 'All upcoming viewings', 'wbw-property-booking' ) . '</a></p>';
	}
}
