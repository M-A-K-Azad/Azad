<?php
/**
 * Admin: inquiries list (columns, status tabs, filters, bulk status), the inquiry
 * screen (details, status, assignment, notes, reply buttons), CSV export and the
 * dashboard widget.
 *
 * @package WBWInquiryManager
 */

defined( 'ABSPATH' ) || exit;

class WBWIQ_Admin {

	public static function init() {
		$cpt = WBWIQ_Core::CPT;
		add_filter( "manage_{$cpt}_posts_columns", array( __CLASS__, 'columns' ) );
		add_action( "manage_{$cpt}_posts_custom_column", array( __CLASS__, 'column' ), 10, 2 );
		add_filter( "manage_edit-{$cpt}_sortable_columns", array( __CLASS__, 'sortable' ) );
		add_filter( "bulk_actions-edit-{$cpt}", array( __CLASS__, 'bulk_actions' ) );
		add_filter( "handle_bulk_actions-edit-{$cpt}", array( __CLASS__, 'handle_bulk' ), 10, 3 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'filters' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'query' ) );
		add_action( 'add_meta_boxes_' . $cpt, array( __CLASS__, 'boxes' ) );
		add_action( 'save_post_' . $cpt, array( __CLASS__, 'save' ), 10, 2 );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'keep_status' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_menu', array( __CLASS__, 'bubble' ), 99 );
		add_action( 'admin_post_wbwiq_export', array( __CLASS__, 'export' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'dashboard' ) );
		add_action( 'admin_notices', array( __CLASS__, 'bulk_notice' ) );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_filter( 'display_post_states', array( __CLASS__, 'no_states' ), 10, 2 );
	}

	private static function screen_is_ours() {
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $s && WBWIQ_Core::CPT === $s->post_type;
	}

	public static function assets() {
		if ( self::screen_is_ours() || 'dashboard' === ( get_current_screen()->id ?? '' ) ) {
			wp_enqueue_style( 'wbwiq-admin', WBWIQ_URL . 'assets/admin.css', array(), WBWIQ_VERSION );
		}
	}

	/* ------------------------------------------------------------ list */

	public static function columns( $cols ) {
		return array(
			'cb'           => $cols['cb'],
			'title'        => __( 'Name', 'wbw-inquiry-manager' ),
			'wbwiq_status' => __( 'Status', 'wbw-inquiry-manager' ),
			'wbwiq_type'   => __( 'Looking to', 'wbw-inquiry-manager' ),
			'wbwiq_contact' => __( 'Contact', 'wbw-inquiry-manager' ),
			'wbwiq_prop'   => __( 'Property', 'wbw-inquiry-manager' ),
			'wbwiq_agent'  => __( 'Assigned to', 'wbw-inquiry-manager' ),
			'wbwiq_date'   => __( 'Received', 'wbw-inquiry-manager' ),
		);
	}

	public static function sortable( $cols ) {
		$cols['wbwiq_date'] = array( 'date', true );
		return $cols;
	}

	public static function badge( $status ) {
		$labels = WBWIQ_Core::statuses();
		$key    = isset( $labels[ $status ] ) ? $status : 'wbwiq_new';
		return '<span class="wbwiq-badge is-' . esc_attr( substr( $key, 6 ) ) . '">' . esc_html( $labels[ $key ] ) . '</span>';
	}

	public static function column( $col, $id ) {
		$i = WBWIQ_Core::get( $id );
		if ( ! $i ) {
			return;
		}
		switch ( $col ) {
			case 'wbwiq_status':
				echo self::badge( $i['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in badge().
				break;
			case 'wbwiq_type':
				echo esc_html( WBWIQ_Core::types()[ $i['type'] ] ?? '—' );
				if ( $i['budget'] ) {
					echo '<br><small>' . esc_html( $i['budget'] ) . '</small>';
				}
				break;
			case 'wbwiq_contact':
				if ( $i['phone'] ) {
					echo '<a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $i['phone'] ) ) . '">' . esc_html( $i['phone'] ) . '</a><br>';
				}
				if ( $i['email'] ) {
					echo '<a href="' . esc_url( 'mailto:' . $i['email'] ) . '">' . esc_html( $i['email'] ) . '</a>';
				}
				break;
			case 'wbwiq_prop':
				if ( $i['property_id'] ) {
					echo '<a href="' . esc_url( get_edit_post_link( $i['property_id'] ) ) . '">' . esc_html( $i['property_title'] ) . '</a>';
					if ( $i['property_code'] ) {
						echo '<br><code>' . esc_html( $i['property_code'] ) . '</code>';
					}
				} else {
					echo esc_html( $i['location'] ? $i['location'] : '—' );
				}
				break;
			case 'wbwiq_date':
				$t = get_post_time( 'U', true, $id );
				echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $t ) ) . '<br><small class="wbwiq-mute">' . esc_html( sprintf( /* translators: %s: time, e.g. 2 hours */ __( '%s ago', 'wbw-inquiry-manager' ), human_time_diff( $t ) ) ) . '</small>';
				break;
			case 'wbwiq_agent':
				$who = self::assignee_label( $i );
				echo $who ? esc_html( $who ) : '<span class="wbwiq-mute">' . esc_html__( 'Not assigned', 'wbw-inquiry-manager' ) . '</span>';
				break;
		}
	}

	private static function assignee_label( $i ) {
		if ( $i['agent_name'] ) {
			return $i['agent_name'];
		}
		if ( $i['user_id'] ) {
			$u = get_userdata( $i['user_id'] );
			return $u ? $u->display_name : '';
		}
		return '';
	}

	/** The custom statuses are already shown as tabs, so hide WordPress's own "— Status" suffix. */
	public static function no_states( $states, $post ) {
		return WBWIQ_Core::CPT === $post->post_type ? array() : $states;
	}

	public static function row_actions( $actions, $post ) {
		if ( WBWIQ_Core::CPT !== $post->post_type ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'], $actions['view'] );
		$i     = WBWIQ_Core::get( $post->ID );
		$extra = array();
		if ( $i['phone'] ) {
			$wa                = preg_replace( '/[^0-9]/', '', $i['phone'] );
			$extra['wbwiq_wa'] = '<a href="' . esc_url( 'https://wa.me/' . $wa ) . '" target="_blank" rel="noopener">WhatsApp</a>';
		}
		if ( $i['email'] ) {
			$extra['wbwiq_mail'] = '<a href="' . esc_url( 'mailto:' . $i['email'] ) . '">' . esc_html__( 'Email', 'wbw-inquiry-manager' ) . '</a>';
		}
		return array_merge( $actions, $extra );
	}

	public static function bulk_actions( $actions ) {
		unset( $actions['edit'] );
		foreach ( WBWIQ_Core::statuses() as $k => $label ) {
			/* translators: %s: status name */
			$actions[ 'wbwiq_set_' . $k ] = sprintf( __( 'Mark as %s', 'wbw-inquiry-manager' ), $label );
		}
		return $actions;
	}

	public static function handle_bulk( $redirect, $action, $ids ) {
		if ( 0 !== strpos( $action, 'wbwiq_set_' ) ) {
			return $redirect;
		}
		$status = substr( $action, 10 );
		$done   = 0;
		foreach ( (array) $ids as $id ) {
			if ( current_user_can( 'edit_post', $id ) && WBWIQ_Core::set_status( (int) $id, $status ) ) {
				++$done;
			}
		}
		return add_query_arg( 'wbwiq_done', $done, $redirect );
	}

	public static function bulk_notice() {
		if ( ! self::screen_is_ours() || ! isset( $_GET['wbwiq_done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$n = absint( $_GET['wbwiq_done'] ); // phpcs:ignore WordPress.Security.NonceVerification
		/* translators: %s: number of inquiries */
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%s inquiry updated.', '%s inquiries updated.', $n, 'wbw-inquiry-manager' ), number_format_i18n( $n ) ) ) . '</p></div>';
	}

	public static function filters( $post_type ) {
		if ( WBWIQ_Core::CPT !== $post_type ) {
			return;
		}
		$type = isset( $_GET['wbwiq_type'] ) ? sanitize_key( $_GET['wbwiq_type'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<select name="wbwiq_type"><option value="">' . esc_html__( 'All kinds', 'wbw-inquiry-manager' ) . '</option>';
		foreach ( WBWIQ_Core::types() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $type, $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		$agents = post_type_exists( 'wbw_agent' ) ? get_posts( array( 'post_type' => 'wbw_agent', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC', 'post_status' => array( 'publish', 'draft', 'private' ) ) ) : array();
		if ( $agents && current_user_can( 'edit_others_posts' ) ) {
			$sel = isset( $_GET['wbwiq_agent'] ) ? absint( $_GET['wbwiq_agent'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
			echo '<select name="wbwiq_agent"><option value="0">' . esc_html__( 'All agents', 'wbw-inquiry-manager' ) . '</option>';
			foreach ( $agents as $a ) {
				echo '<option value="' . (int) $a->ID . '" ' . selected( $sel, $a->ID, false ) . '>' . esc_html( $a->post_title ) . '</option>';
			}
			echo '</select>';
		}
		$args = array( 'action' => 'wbwiq_export' );
		if ( isset( $_GET['post_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$args['status'] = sanitize_key( $_GET['post_status'] ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( current_user_can( 'edit_others_posts' ) ) {
			echo '<a class="button" style="margin-left:6px" href="' . esc_url( wp_nonce_url( add_query_arg( $args, admin_url( 'admin-post.php' ) ), 'wbwiq_export' ) ) . '">' . esc_html__( 'Export CSV', 'wbw-inquiry-manager' ) . '</a>';
		}
	}

	public static function query( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || WBWIQ_Core::CPT !== $q->get( 'post_type' ) ) {
			return;
		}
		$meta = array();
		$type = isset( $_GET['wbwiq_type'] ) ? sanitize_key( $_GET['wbwiq_type'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $type ) {
			$meta[] = array( 'key' => WBWIQ_Core::P . 'type', 'value' => $type );
		}
		$agent = isset( $_GET['wbwiq_agent'] ) ? absint( $_GET['wbwiq_agent'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $agent ) {
			$meta[] = array( 'key' => WBWIQ_Core::P . 'agent_id', 'value' => $agent );
		}
		if ( $meta ) {
			$q->set( 'meta_query', $meta );
		}
		// Agents (users who cannot edit other people's posts) only see the leads assigned to them.
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			$q->set( 'author', get_current_user_id() );
		}
		if ( ! $q->get( 'orderby' ) ) {
			$q->set( 'orderby', 'date' );
			$q->set( 'order', 'DESC' );
		}
	}

	/** Pending-style bubble with the number of new inquiries next to the menu item. */
	public static function bubble() {
		global $submenu;
		$new = WBWIQ_Core::counts()['wbwiq_new'];
		if ( ! $new ) {
			return;
		}
		$link = 'edit.php?post_type=' . WBWIQ_Core::CPT;
		foreach ( (array) $submenu as $parent => $items ) {
			foreach ( $items as $k => $item ) {
				if ( isset( $item[2] ) && $link === $item[2] ) {
					$submenu[ $parent ][ $k ][0] .= ' <span class="awaiting-mod count-' . (int) $new . '"><span class="pending-count">' . number_format_i18n( $new ) . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
				}
			}
		}
	}

	/* ------------------------------------------------------------ edit screen */

	public static function messages( $m ) {
		$m[ WBWIQ_Core::CPT ] = array_fill( 0, 11, __( 'Inquiry saved.', 'wbw-inquiry-manager' ) );
		$m[ WBWIQ_Core::CPT ][0] = '';
		return $m;
	}

	public static function boxes( $post ) {
		remove_meta_box( 'submitdiv', WBWIQ_Core::CPT, 'side' );
		remove_meta_box( 'slugdiv', WBWIQ_Core::CPT, 'normal' );
		add_meta_box( 'wbwiq_details', __( 'Inquiry details', 'wbw-inquiry-manager' ), array( __CLASS__, 'box_details' ), WBWIQ_Core::CPT, 'normal', 'high' );
		add_meta_box( 'wbwiq_notes', __( 'Notes and history', 'wbw-inquiry-manager' ), array( __CLASS__, 'box_notes' ), WBWIQ_Core::CPT, 'normal', 'default' );
		add_meta_box( 'wbwiq_status', __( 'Status and agent', 'wbw-inquiry-manager' ), array( __CLASS__, 'box_status' ), WBWIQ_Core::CPT, 'side', 'high' );
		if ( 'auto-draft' !== $post->post_status ) {
			add_meta_box( 'wbwiq_reply', __( 'Reply', 'wbw-inquiry-manager' ), array( __CLASS__, 'box_reply' ), WBWIQ_Core::CPT, 'side', 'default' );
		}
	}

	private static function blank() {
		return array( 'id' => 0, 'name' => '', 'message' => '', 'status' => 'wbwiq_new', 'user_id' => 0, 'phone' => '', 'email' => '', 'type' => 'buy', 'budget' => '', 'location' => '', 'source' => 'manual', 'property_id' => 0, 'agent_id' => 0, 'extra' => '', 'property_title' => '', 'property_url' => '', 'property_code' => '', 'agent_name' => '' );
	}

	public static function box_details( $post ) {
		$i = WBWIQ_Core::get( $post->ID );
		$i = ( $i && 'auto-draft' !== $post->post_status ) ? $i : self::blank();
		wp_nonce_field( 'wbwiq_save', 'wbwiq_nonce' );
		$props = get_posts( array( 'post_type' => 'wbw_property', 'numberposts' => 300, 'orderby' => 'title', 'order' => 'ASC', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ) ) );
		?>
		<div class="wbwiq-fields">
			<p><label for="wbwiq_phone"><?php esc_html_e( 'Phone / WhatsApp', 'wbw-inquiry-manager' ); ?></label><input type="tel" id="wbwiq_phone" name="wbwiq[phone]" value="<?php echo esc_attr( $i['phone'] ); ?>"></p>
			<p><label for="wbwiq_email"><?php esc_html_e( 'Email', 'wbw-inquiry-manager' ); ?></label><input type="email" id="wbwiq_email" name="wbwiq[email]" value="<?php echo esc_attr( $i['email'] ); ?>"></p>
			<p><label for="wbwiq_type"><?php esc_html_e( 'Looking to', 'wbw-inquiry-manager' ); ?></label><select id="wbwiq_type" name="wbwiq[type]">
				<?php foreach ( WBWIQ_Core::types() as $k => $label ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $i['type'], $k ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select></p>
			<p><label for="wbwiq_prop"><?php esc_html_e( 'Property', 'wbw-inquiry-manager' ); ?></label><select id="wbwiq_prop" name="wbwiq[property_id]"><option value="0"><?php esc_html_e( '— None —', 'wbw-inquiry-manager' ); ?></option>
				<?php foreach ( $props as $p ) : ?>
					<option value="<?php echo (int) $p->ID; ?>" <?php selected( $i['property_id'], $p->ID ); ?>><?php echo esc_html( $p->post_title . ( get_post_meta( $p->ID, '_wbw_code', true ) ? ' (' . get_post_meta( $p->ID, '_wbw_code', true ) . ')' : '' ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php if ( $i['property_url'] ) : ?>
				<a href="<?php echo esc_url( $i['property_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View property ↗', 'wbw-inquiry-manager' ); ?></a>
			<?php endif; ?></p>
			<p><label for="wbwiq_loc"><?php esc_html_e( 'Preferred area', 'wbw-inquiry-manager' ); ?></label><input type="text" id="wbwiq_loc" name="wbwiq[location]" value="<?php echo esc_attr( $i['location'] ); ?>"></p>
			<p><label for="wbwiq_budget"><?php esc_html_e( 'Budget / asking price', 'wbw-inquiry-manager' ); ?></label><input type="text" id="wbwiq_budget" name="wbwiq[budget]" value="<?php echo esc_attr( $i['budget'] ); ?>"></p>
			<p class="is-wide"><label for="wbwiq_msg"><?php esc_html_e( 'Message', 'wbw-inquiry-manager' ); ?></label><textarea id="wbwiq_msg" name="wbwiq[message]" rows="5"><?php echo esc_textarea( $i['message'] ); ?></textarea></p>
			<?php if ( $i['extra'] ) : ?>
				<p class="is-wide"><strong><?php esc_html_e( 'More details', 'wbw-inquiry-manager' ); ?></strong><br><?php echo nl2br( esc_html( $i['extra'] ) ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $i['id'] ) : ?>
			<p class="wbwiq-mute"><?php /* translators: 1: date 2: source */ echo esc_html( sprintf( __( 'Received %1$s · %2$s', 'wbw-inquiry-manager' ), get_the_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post ), WBWIQ_Core::sources()[ $i['source'] ] ?? '' ) ); ?></p>
		<?php endif; ?>
		<?php
	}

	public static function box_status( $post ) {
		$i      = WBWIQ_Core::get( $post->ID );
		$i      = ( $i && 'auto-draft' !== $post->post_status ) ? $i : self::blank();
		$agents = post_type_exists( 'wbw_agent' ) ? get_posts( array( 'post_type' => 'wbw_agent', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) ) : array();
		$boss   = current_user_can( 'edit_others_posts' );
		?>
		<p><label for="wbwiq_st"><strong><?php esc_html_e( 'Status', 'wbw-inquiry-manager' ); ?></strong></label><br>
		<select id="wbwiq_st" name="wbwiq_status" class="widefat">
			<?php foreach ( WBWIQ_Core::statuses() as $k => $label ) : ?>
				<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $i['status'], $k ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select></p>
		<?php if ( $boss ) : ?>
			<?php if ( $agents ) : ?>
				<p><label for="wbwiq_ag"><strong><?php esc_html_e( 'Agent', 'wbw-inquiry-manager' ); ?></strong></label><br>
				<select id="wbwiq_ag" name="wbwiq[agent_id]" class="widefat"><option value="0"><?php esc_html_e( '— Not assigned —', 'wbw-inquiry-manager' ); ?></option>
					<?php foreach ( $agents as $a ) : ?>
						<option value="<?php echo (int) $a->ID; ?>" <?php selected( $i['agent_id'], $a->ID ); ?>><?php echo esc_html( $a->post_title ); ?></option>
					<?php endforeach; ?>
				</select></p>
			<?php endif; ?>
			<p><label for="wbwiq_us"><strong><?php echo esc_html( $agents ? __( 'Or a team member', 'wbw-inquiry-manager' ) : __( 'Assigned to', 'wbw-inquiry-manager' ) ); ?></strong></label><br>
			<?php
			wp_dropdown_users(
				array(
					'name'             => 'wbwiq[user_id]',
					'id'               => 'wbwiq_us',
					'class'            => 'widefat',
					'selected'         => $i['agent_id'] ? 0 : $i['user_id'],
					'show_option_none' => __( '— Nobody —', 'wbw-inquiry-manager' ),
					'option_none_value' => 0,
					'capability'       => array( 'edit_posts' ),
				)
			);
			?>
			</p>
			<p><label><input type="checkbox" name="wbwiq[tell]" value="1" checked> <?php esc_html_e( 'Email the agent when I assign this inquiry', 'wbw-inquiry-manager' ); ?></label></p>
		<?php else : ?>
			<p><?php esc_html_e( 'Assigned to you.', 'wbw-inquiry-manager' ); ?></p>
		<?php endif; ?>
		<div class="wbwiq-save">
			<?php if ( 'auto-draft' !== $post->post_status && current_user_can( 'delete_post', $post->ID ) ) : ?>
				<a class="submitdelete" href="<?php echo esc_url( get_delete_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Move to trash', 'wbw-inquiry-manager' ); ?></a>
			<?php endif; ?>
			<?php submit_button( 'auto-draft' === $post->post_status ? __( 'Add inquiry', 'wbw-inquiry-manager' ) : __( 'Save', 'wbw-inquiry-manager' ), 'primary large', 'publish', false ); ?>
		</div>
		<?php
	}

	public static function box_reply( $post ) {
		$i = WBWIQ_Core::get( $post->ID );
		if ( ! $i ) {
			return;
		}
		$site    = get_bloginfo( 'name' );
		$subject = $i['property_title'] ? sprintf( /* translators: %s: property title */ __( 'Re: %s', 'wbw-inquiry-manager' ), $i['property_title'] ) : sprintf( /* translators: %s: site name */ __( 'Your enquiry to %s', 'wbw-inquiry-manager' ), $site );
		/* translators: %s: visitor name */
		$hello = sprintf( __( 'Hi %s, thanks for your enquiry', 'wbw-inquiry-manager' ), $i['name'] ) . ( $i['property_title'] ? ' ' . sprintf( /* translators: %s: property title */ __( 'about %s', 'wbw-inquiry-manager' ), $i['property_title'] ) : '' ) . '. ';
		echo '<div class="wbwiq-reply">';
		if ( $i['phone'] ) {
			$num = preg_replace( '/[^0-9+]/', '', $i['phone'] );
			echo '<a class="button button-primary" href="' . esc_url( 'tel:' . $num ) . '">' . esc_html__( 'Call', 'wbw-inquiry-manager' ) . ' ' . esc_html( $i['phone'] ) . '</a>';
			echo '<a class="button wbwiq-wa" href="' . esc_url( 'https://wa.me/' . ltrim( $num, '+' ) . '?text=' . rawurlencode( $hello ) ) . '" target="_blank" rel="noopener">WhatsApp</a>';
		}
		if ( $i['email'] ) {
			echo '<a class="button" href="' . esc_url( 'mailto:' . $i['email'] . '?subject=' . rawurlencode( $subject ) . '&body=' . rawurlencode( $hello ) ) . '">' . esc_html__( 'Email', 'wbw-inquiry-manager' ) . '</a>';
		}
		echo '</div><p class="description">' . esc_html__( 'After you reply, set the status to Contacted.', 'wbw-inquiry-manager' ) . '</p>';
	}

	public static function box_notes( $post ) {
		$notes = array_reverse( WBWIQ_Core::notes( $post->ID ) );
		echo '<p><label for="wbwiq_note" class="screen-reader-text">' . esc_html__( 'Add a note', 'wbw-inquiry-manager' ) . '</label><textarea id="wbwiq_note" name="wbwiq_note" rows="3" class="widefat" placeholder="' . esc_attr__( 'Add a note: what was said, next step, viewing date…', 'wbw-inquiry-manager' ) . '"></textarea></p>';
		if ( ! $notes ) {
			echo '<p class="wbwiq-mute">' . esc_html__( 'No notes yet.', 'wbw-inquiry-manager' ) . '</p>';
			return;
		}
		echo '<ol class="wbwiq-notes">';
		foreach ( $notes as $n ) {
			$u   = ! empty( $n['u'] ) ? get_userdata( (int) $n['u'] ) : null;
			$who = $u ? $u->display_name : __( 'System', 'wbw-inquiry-manager' );
			echo '<li><div>' . nl2br( esc_html( $n['text'] ) ) . '</div><small>' . esc_html( $who . ' · ' . wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $n['t'] ) ) . '</small></li>';
		}
		echo '</ol>';
	}

	/** Keeps our own statuses when the edit form is saved (WordPress would set "publish"). */
	public static function keep_status( $data, $postarr ) {
		if ( WBWIQ_Core::CPT !== $data['post_type'] || in_array( $data['post_status'], array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
			return $data;
		}
		$labels = WBWIQ_Core::statuses();
		if ( isset( $labels[ $data['post_status'] ] ) ) {
			return $data;
		}
		$old = ! empty( $postarr['ID'] ) ? get_post_status( $postarr['ID'] ) : '';
		$data['post_status'] = isset( $labels[ $old ] ) ? $old : 'wbwiq_new';
		return $data;
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['wbwiq_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['wbwiq_nonce'] ), 'wbwiq_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		remove_action( 'save_post_' . WBWIQ_Core::CPT, array( __CLASS__, 'save' ), 10 );
		$in  = isset( $_POST['wbwiq'] ) ? wp_unslash( (array) $_POST['wbwiq'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below.
		$was = (string) get_post_meta( $post_id, WBWIQ_Core::P . 'source', true );
		$new = '' === $was;
		$p   = WBWIQ_Core::P;
		update_post_meta( $post_id, $p . 'phone', sanitize_text_field( $in['phone'] ?? '' ) );
		update_post_meta( $post_id, $p . 'email', sanitize_email( $in['email'] ?? '' ) );
		update_post_meta( $post_id, $p . 'type', isset( WBWIQ_Core::types()[ $in['type'] ?? '' ] ) ? $in['type'] : 'other' );
		update_post_meta( $post_id, $p . 'location', sanitize_text_field( $in['location'] ?? '' ) );
		update_post_meta( $post_id, $p . 'budget', sanitize_text_field( $in['budget'] ?? '' ) );
		$pid = absint( $in['property_id'] ?? 0 );
		update_post_meta( $post_id, $p . 'property_id', 'wbw_property' === get_post_type( $pid ) ? $pid : 0 );
		if ( $new ) {
			update_post_meta( $post_id, $p . 'source', 'manual' );
			WBWIQ_Core::add_note( $post_id, __( 'Added by hand', 'wbw-inquiry-manager' ) );
		}

		$update = array(
			'ID'           => $post_id,
			'post_content' => sanitize_textarea_field( $in['message'] ?? '' ),
		);
		$status = isset( $_POST['wbwiq_status'] ) ? sanitize_key( $_POST['wbwiq_status'] ) : '';
		$old_st = $post->post_status;

		if ( current_user_can( 'edit_others_posts' ) ) {
			$old_agent = absint( get_post_meta( $post_id, $p . 'agent_id', true ) );
			$old_user  = (int) $post->post_author;
			$agent     = absint( $in['agent_id'] ?? 0 );
			$agent     = 'wbw_agent' === get_post_type( $agent ) ? $agent : 0;
			$user      = $agent ? WBWIQ_Core::agent_user( $agent ) : absint( $in['user_id'] ?? 0 );
			update_post_meta( $post_id, $p . 'agent_id', $agent );
			$update['post_author'] = $user;
			if ( $agent !== $old_agent || $user !== $old_user ) {
				$label = $agent ? get_the_title( $agent ) : ( $user && get_userdata( $user ) ? get_userdata( $user )->display_name : __( 'nobody', 'wbw-inquiry-manager' ) );
				/* translators: %s: agent name */
				WBWIQ_Core::add_note( $post_id, sprintf( __( 'Assigned to %s', 'wbw-inquiry-manager' ), $label ) );
				$tell_agent = ( $agent || $user ) && ! empty( $in['tell'] );
			}
		}
		wp_update_post( $update );
		if ( $status && $status !== $old_st ) {
			WBWIQ_Core::set_status( $post_id, $status );
		}
		$note = isset( $_POST['wbwiq_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wbwiq_note'] ) ) : '';
		if ( '' !== $note ) {
			WBWIQ_Core::add_note( $post_id, $note );
		}
		if ( ! empty( $tell_agent ) ) {
			WBWIQ_Core::notify_assigned( WBWIQ_Core::get( $post_id ) );
		}
		add_action( 'save_post_' . WBWIQ_Core::CPT, array( __CLASS__, 'save' ), 10, 2 );
	}

	/* ------------------------------------------------------------ CSV + dashboard */

	public static function export() {
		if ( ! current_user_can( 'edit_others_posts' ) || ! check_admin_referer( 'wbwiq_export' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'wbw-inquiry-manager' ) );
		}
		$statuses = array_keys( WBWIQ_Core::statuses() );
		$want     = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
		$ids      = get_posts(
			array(
				'post_type'   => WBWIQ_Core::CPT,
				'post_status' => in_array( $want, $statuses, true ) ? $want : $statuses,
				'numberposts' => -1,
				'fields'      => 'ids',
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=inquiries-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- UTF-8 BOM so Excel shows Bangla, Arabic etc.
		fputcsv( $out, array( 'ID', 'Date', 'Status', 'Name', 'Phone', 'Email', 'Looking to', 'Property', 'Property ID', 'Area', 'Budget', 'Agent', 'Source', 'Message' ) );
		$types   = WBWIQ_Core::types();
		$labels  = WBWIQ_Core::statuses();
		$sources = WBWIQ_Core::sources();
		foreach ( $ids as $id ) {
			$i = WBWIQ_Core::get( $id );
			$row = array( $i['id'], $i['date'], $labels[ $i['status'] ] ?? '', $i['name'], $i['phone'], $i['email'], $types[ $i['type'] ] ?? '', $i['property_title'], $i['property_code'], $i['location'], $i['budget'], self::assignee_label( $i ), $sources[ $i['source'] ] ?? '', $i['message'] );
			// Stop spreadsheet formulas sneaking in through a form field.
			$row = array_map(
				static function ( $v ) {
					$v = (string) $v;
					return ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@' ), true ) && ! preg_match( '/^[+-]?[0-9 ()-]+$/', $v ) ) ? "'" . $v : $v;
				},
				$row
			);
			fputcsv( $out, $row );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	public static function dashboard() {
		if ( current_user_can( 'edit_posts' ) ) {
			wp_add_dashboard_widget( 'wbwiq_dash', __( 'Property inquiries', 'wbw-inquiry-manager' ), array( __CLASS__, 'widget' ) );
		}
	}

	public static function widget() {
		$counts = WBWIQ_Core::counts();
		$base   = admin_url( 'edit.php?post_type=' . WBWIQ_Core::CPT );
		echo '<ul class="wbwiq-dash">';
		foreach ( WBWIQ_Core::statuses() as $k => $label ) {
			echo '<li><a href="' . esc_url( add_query_arg( 'post_status', $k, $base ) ) . '"><b>' . esc_html( number_format_i18n( $counts[ $k ] ) ) . '</b>' . esc_html( $label ) . '</a></li>';
		}
		echo '</ul>';
		$args = array( 'post_type' => WBWIQ_Core::CPT, 'post_status' => 'wbwiq_new', 'numberposts' => 5 );
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			$args['author'] = get_current_user_id();
		}
		$latest = get_posts( $args );
		if ( $latest ) {
			echo '<h3>' . esc_html__( 'Waiting for a reply', 'wbw-inquiry-manager' ) . '</h3><ul class="wbwiq-dash-list">';
			foreach ( $latest as $p ) {
				$i = WBWIQ_Core::get( $p->ID );
				echo '<li><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( $i['name'] ) . '</a> <span>' . esc_html( WBWIQ_Core::types()[ $i['type'] ] ?? '' ) . ( $i['property_title'] ? ' · ' . esc_html( $i['property_title'] ) : '' ) . ' · ' . esc_html( human_time_diff( get_post_time( 'U', true, $p ) ) ) . '</span></li>';
			}
			echo '</ul>';
		}
		echo '<p><a class="button button-primary" href="' . esc_url( $base ) . '">' . esc_html__( 'All inquiries', 'wbw-inquiry-manager' ) . '</a></p>';
	}
}
