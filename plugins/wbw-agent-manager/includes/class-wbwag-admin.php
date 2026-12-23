<?php
/**
 * Dashboard: profile boxes for agents and agencies, the "Agent" box on properties,
 * list columns and the agent filter in Properties.
 *
 * @package WBWAgentManager
 */

defined( 'ABSPATH' ) || exit;

class WBWAG_Admin {

	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ) );
		add_action( 'save_post_' . WBWAG_Core::AGENT, array( __CLASS__, 'save_agent' ), 10, 2 );
		add_action( 'save_post_' . WBWAG_Core::AGENCY, array( __CLASS__, 'save_agency' ), 10, 2 );
		add_action( 'save_post_wbw_property', array( __CLASS__, 'save_property' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );

		add_filter( 'manage_' . WBWAG_Core::AGENT . '_posts_columns', array( __CLASS__, 'agent_columns' ) );
		add_action( 'manage_' . WBWAG_Core::AGENT . '_posts_custom_column', array( __CLASS__, 'agent_column' ), 10, 2 );
		add_filter( 'manage_' . WBWAG_Core::AGENCY . '_posts_columns', array( __CLASS__, 'agency_columns' ) );
		add_action( 'manage_' . WBWAG_Core::AGENCY . '_posts_custom_column', array( __CLASS__, 'agency_column' ), 10, 2 );
		add_filter( 'manage_wbw_property_posts_columns', array( __CLASS__, 'property_columns' ), 20 );
		add_action( 'manage_wbw_property_posts_custom_column', array( __CLASS__, 'property_column' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'agent_filter' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_query' ) );
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, array( WBWAG_Core::AGENT, WBWAG_Core::AGENCY, 'wbw_property' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'wbwag-admin', WBWAG_URL . 'assets/admin.css', array(), WBWAG_VERSION );
	}

	public static function title_placeholder( $text, $post ) {
		if ( WBWAG_Core::AGENT === $post->post_type ) {
			return __( 'Agent\'s full name', 'wbw-agent-manager' );
		}
		if ( WBWAG_Core::AGENCY === $post->post_type ) {
			return __( 'Agency name', 'wbw-agent-manager' );
		}
		return $text;
	}

	/* ------------------------------------------------------------ boxes */

	public static function boxes() {
		add_meta_box( 'wbwag-agent', __( 'Agent profile', 'wbw-agent-manager' ), array( __CLASS__, 'agent_box' ), WBWAG_Core::AGENT, 'normal', 'high' );
		add_meta_box( 'wbwag-agent-props', __( 'Assigned properties', 'wbw-agent-manager' ), array( __CLASS__, 'agent_props_box' ), WBWAG_Core::AGENT, 'side' );
		add_meta_box( 'wbwag-agency', __( 'Agency profile', 'wbw-agent-manager' ), array( __CLASS__, 'agency_box' ), WBWAG_Core::AGENCY, 'normal', 'high' );
		add_meta_box( 'wbwag-agency-team', __( 'Agents of this agency', 'wbw-agent-manager' ), array( __CLASS__, 'agency_team_box' ), WBWAG_Core::AGENCY, 'side' );
		add_meta_box( 'wbwag-property', __( 'Agent', 'wbw-agent-manager' ), array( __CLASS__, 'property_box' ), 'wbw_property', 'side', 'high' );
	}

	private static function field( $prefix, $key, $f, $value ) {
		$id   = 'wbwag_' . $key;
		$name = 'wbwag[' . $key . ']';
		echo '<div class="wbwag-field wbwag-f-' . esc_attr( $f['type'] ) . '"><label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . '</label>';
		switch ( $f['type'] ) {
			case 'bool':
				$locked = ! current_user_can( 'manage_options' );
				echo '<label class="wbwag-switch"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( (bool) $value, true, false ) . disabled( $locked, true, false ) . '> ' . esc_html__( 'Yes', 'wbw-agent-manager' ) . '</label>';
				break;
			case 'agency':
				$agencies = get_posts( array( 'post_type' => WBWAG_Core::AGENCY, 'post_status' => array( 'publish', 'draft', 'pending' ), 'posts_per_page' => 300, 'orderby' => 'title', 'order' => 'ASC' ) );
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="0">' . esc_html__( '— Independent agent —', 'wbw-agent-manager' ) . '</option>';
				foreach ( $agencies as $p ) {
					echo '<option value="' . (int) $p->ID . '" ' . selected( (int) $value, $p->ID, false ) . '>' . esc_html( get_the_title( $p ) ) . '</option>';
				}
				echo '</select> <a href="' . esc_url( admin_url( 'post-new.php?post_type=' . WBWAG_Core::AGENCY ) ) . '">' . esc_html__( 'Add agency', 'wbw-agent-manager' ) . '</a>';
				break;
			case 'user':
				wp_dropdown_users(
					array(
						'name'              => $name,
						'id'                => $id,
						'selected'          => (int) $value,
						'show_option_none'  => __( '— None —', 'wbw-agent-manager' ),
						'option_none_value' => 0,
						'show'              => 'display_name_with_login',
					)
				);
				break;
			default:
				$type = in_array( $f['type'], array( 'email', 'url', 'number' ), true ) ? $f['type'] : 'text';
				echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="widefat"' . ( 'number' === $type ? ' min="0"' : '' ) . '>';
		}
		if ( ! empty( $f['help'] ) ) {
			echo '<p class="description">' . esc_html( $f['help'] ) . '</p>';
		}
		echo '</div>';
	}

	public static function agent_box( $post ) {
		wp_nonce_field( 'wbwag_save', 'wbwag_nonce' );
		echo '<p class="wbwag-intro">' . esc_html__( 'Write the agent\'s bio in the editor above and set their photo with "Set agent photo" on the right.', 'wbw-agent-manager' ) . '</p><div class="wbwag-fields">';
		foreach ( WBWAG_Core::agent_fields() as $key => $f ) {
			self::field( 'agent', $key, $f, WBWAG_Core::meta( $post->ID, $key ) );
		}
		echo '</div>';
	}

	public static function agency_box( $post ) {
		wp_nonce_field( 'wbwag_save', 'wbwag_nonce' );
		echo '<p class="wbwag-intro">' . esc_html__( 'Describe the agency in the editor above and set its logo with "Set agency logo" on the right.', 'wbw-agent-manager' ) . '</p><div class="wbwag-fields">';
		foreach ( WBWAG_Core::agency_fields() as $key => $f ) {
			self::field( 'agency', $key, $f, WBWAG_Core::meta( $post->ID, $key ) );
		}
		echo '</div>';
	}

	public static function agent_props_box( $post ) {
		$ids = get_posts(
			array(
				'post_type'      => 'wbw_property',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 20,
				'fields'         => 'ids',
				'meta_query'     => array( array( 'key' => WBWAG_Core::PROP_KEY, 'value' => (int) $post->ID, 'type' => 'NUMERIC' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( ! $ids ) {
			echo '<p>' . esc_html__( 'No properties yet. Open a property and choose this agent in its "Agent" box.', 'wbw-agent-manager' ) . '</p>';
			return;
		}
		echo '<ul class="wbwag-mini-list">';
		foreach ( $ids as $id ) {
			echo '<li><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a> <span>' . esc_html( get_post_status_object( get_post_status( $id ) )->label ) . '</span></li>';
		}
		echo '</ul><p><a href="' . esc_url( admin_url( 'edit.php?post_type=wbw_property&wbwag_agent=' . (int) $post->ID ) ) . '">' . esc_html__( 'See all in Properties →', 'wbw-agent-manager' ) . '</a></p>';
	}

	public static function agency_team_box( $post ) {
		$ids = WBWAG_Core::agency_agents( $post->ID );
		if ( ! $ids ) {
			echo '<p>' . esc_html__( 'No agents yet. Open an agent and choose this agency.', 'wbw-agent-manager' ) . '</p>';
			return;
		}
		echo '<ul class="wbwag-mini-list">';
		foreach ( $ids as $id ) {
			echo '<li><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a> <span>' . (int) WBWAG_Core::property_count( $id ) . '</span></li>';
		}
		echo '</ul>';
	}

	public static function property_box( $post ) {
		wp_nonce_field( 'wbwag_prop', 'wbwag_prop_nonce' );
		$current = WBWAG_Core::property_agent( $post->ID );
		$agents  = get_posts( array( 'post_type' => WBWAG_Core::AGENT, 'post_status' => 'publish', 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC' ) );
		if ( ! $agents ) {
			echo '<p>' . esc_html__( 'No agents yet.', 'wbw-agent-manager' ) . ' <a href="' . esc_url( admin_url( 'post-new.php?post_type=' . WBWAG_Core::AGENT ) ) . '">' . esc_html__( 'Add your first agent', 'wbw-agent-manager' ) . '</a></p>';
			return;
		}
		echo '<label class="screen-reader-text" for="wbwag_agent_id">' . esc_html__( 'Agent', 'wbw-agent-manager' ) . '</label><select id="wbwag_agent_id" name="wbwag_agent_id" class="widefat"><option value="0">' . esc_html__( '— Use the contact details below —', 'wbw-agent-manager' ) . '</option>';
		foreach ( $agents as $a ) {
			$agency = (int) WBWAG_Core::meta( $a->ID, 'agency' );
			$label  = get_the_title( $a ) . ( $agency ? ' (' . get_the_title( $agency ) . ')' : '' );
			echo '<option value="' . (int) $a->ID . '" ' . selected( $current, $a->ID, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select><p class="description">' . esc_html__( 'The agent\'s photo, phone, WhatsApp and email are shown on this property\'s page and cards.', 'wbw-agent-manager' ) . '</p>';
	}

	/* ------------------------------------------------------------ save */

	private static function can_save( $post_id, $nonce_field, $action ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return false;
		}
		if ( ! isset( $_POST[ $nonce_field ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $nonce_field ] ) ), $action ) ) {
			return false;
		}
		return current_user_can( 'edit_post', $post_id );
	}

	private static function save_fields( $post_id, $fields ) {
		$in = isset( $_POST['wbwag'] ) && is_array( $_POST['wbwag'] ) ? wp_unslash( $_POST['wbwag'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification
		foreach ( $fields as $key => $f ) {
			if ( 'bool' === $f['type'] && ! current_user_can( 'manage_options' ) ) {
				continue; // Only administrators verify agents and agencies.
			}
			$raw = isset( $in[ $key ] ) ? $in[ $key ] : '';
			switch ( $f['type'] ) {
				case 'bool':
					$v = empty( $raw ) ? '' : '1';
					break;
				case 'email':
					$v = sanitize_email( $raw );
					break;
				case 'url':
					$v = esc_url_raw( trim( (string) $raw ) );
					break;
				case 'number':
				case 'agency':
				case 'user':
					$v = '' === (string) $raw ? '' : absint( $raw );
					break;
				default:
					$v = sanitize_text_field( $raw );
			}
			if ( '' === $v || 0 === $v ) {
				delete_post_meta( $post_id, '_wbwag_' . $key );
			} else {
				update_post_meta( $post_id, '_wbwag_' . $key, $v );
			}
		}
	}

	public static function save_agent( $post_id ) {
		if ( self::can_save( $post_id, 'wbwag_nonce', 'wbwag_save' ) ) {
			self::save_fields( $post_id, WBWAG_Core::agent_fields() );
			wp_cache_delete( 'wbwag_count_' . $post_id, 'wbwag' );
		}
	}

	public static function save_agency( $post_id ) {
		if ( self::can_save( $post_id, 'wbwag_nonce', 'wbwag_save' ) ) {
			self::save_fields( $post_id, WBWAG_Core::agency_fields() );
		}
	}

	public static function save_property( $post_id ) {
		if ( ! self::can_save( $post_id, 'wbwag_prop_nonce', 'wbwag_prop' ) ) {
			return;
		}
		$old   = WBWAG_Core::property_agent( $post_id );
		$agent = isset( $_POST['wbwag_agent_id'] ) ? absint( $_POST['wbwag_agent_id'] ) : 0;
		if ( $agent && WBWAG_Core::AGENT === get_post_type( $agent ) ) {
			update_post_meta( $post_id, WBWAG_Core::PROP_KEY, $agent );
		} else {
			delete_post_meta( $post_id, WBWAG_Core::PROP_KEY );
		}
		wp_cache_delete( 'wbwag_count_' . $old, 'wbwag' );
		wp_cache_delete( 'wbwag_count_' . $agent, 'wbwag' );
	}

	/* ------------------------------------------------------------ columns */

	public static function agent_columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			if ( 'title' === $k ) {
				$new['wbwag_photo'] = '<span class="screen-reader-text">' . esc_html__( 'Photo', 'wbw-agent-manager' ) . '</span>';
			}
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['wbwag_agency'] = __( 'Agency', 'wbw-agent-manager' );
				$new['wbwag_phone']  = __( 'Phone', 'wbw-agent-manager' );
				$new['wbwag_props']  = __( 'Properties', 'wbw-agent-manager' );
				$new['wbwag_ver']    = __( 'Verified', 'wbw-agent-manager' );
			}
		}
		return $new;
	}

	public static function agent_column( $col, $id ) {
		switch ( $col ) {
			case 'wbwag_photo':
				echo has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, array( 44, 44 ), array( 'class' => 'wbwag-col-photo' ) ) : '<span class="wbwag-col-photo is-letter">' . esc_html( mb_substr( get_the_title( $id ), 0, 1 ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'wbwag_agency':
				$a = (int) WBWAG_Core::meta( $id, 'agency' );
				echo $a ? '<a href="' . esc_url( get_edit_post_link( $a ) ) . '">' . esc_html( get_the_title( $a ) ) . '</a>' : '—';
				break;
			case 'wbwag_phone':
				echo esc_html( WBWAG_Core::meta( $id, 'phone' ) ? WBWAG_Core::meta( $id, 'phone' ) : '—' );
				break;
			case 'wbwag_props':
				echo '<a href="' . esc_url( admin_url( 'edit.php?post_type=wbw_property&wbwag_agent=' . (int) $id ) ) . '">' . (int) WBWAG_Core::property_count( $id ) . '</a>';
				break;
			case 'wbwag_ver':
				echo WBWAG_Core::meta( $id, 'verified' ) ? '<span class="wbwag-yes">✓</span>' : '—';
				break;
		}
	}

	public static function agency_columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['wbwag_agents'] = __( 'Agents', 'wbw-agent-manager' );
				$new['wbwag_phone']  = __( 'Phone', 'wbw-agent-manager' );
				$new['wbwag_ver']    = __( 'Verified', 'wbw-agent-manager' );
			}
		}
		return $new;
	}

	public static function agency_column( $col, $id ) {
		if ( 'wbwag_agents' === $col ) {
			echo (int) count( WBWAG_Core::agency_agents( $id ) );
		} elseif ( 'wbwag_phone' === $col ) {
			echo esc_html( WBWAG_Core::meta( $id, 'phone' ) ? WBWAG_Core::meta( $id, 'phone' ) : '—' );
		} elseif ( 'wbwag_ver' === $col ) {
			echo WBWAG_Core::meta( $id, 'verified' ) ? '<span class="wbwag-yes">✓</span>' : '—';
		}
	}

	public static function property_columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['wbwag_agent'] = __( 'Agent', 'wbw-agent-manager' );
			}
		}
		if ( ! isset( $new['wbwag_agent'] ) ) {
			$new['wbwag_agent'] = __( 'Agent', 'wbw-agent-manager' );
		}
		return $new;
	}

	public static function property_column( $col, $id ) {
		if ( 'wbwag_agent' !== $col ) {
			return;
		}
		$a = WBWAG_Core::property_agent( $id );
		echo $a && get_post( $a ) ? '<a href="' . esc_url( admin_url( 'edit.php?post_type=wbw_property&wbwag_agent=' . (int) $a ) ) . '">' . esc_html( get_the_title( $a ) ) . '</a>' : '<span class="wbwag-muted">—</span>';
	}

	public static function agent_filter( $post_type ) {
		if ( 'wbw_property' !== $post_type ) {
			return;
		}
		$agents = get_posts( array( 'post_type' => WBWAG_Core::AGENT, 'post_status' => 'publish', 'posts_per_page' => 500, 'orderby' => 'title', 'order' => 'ASC' ) );
		if ( ! $agents ) {
			return;
		}
		$cur = isset( $_GET['wbwag_agent'] ) ? absint( $_GET['wbwag_agent'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<label class="screen-reader-text" for="wbwag_agent_f">' . esc_html__( 'Filter by agent', 'wbw-agent-manager' ) . '</label><select id="wbwag_agent_f" name="wbwag_agent"><option value="0">' . esc_html__( 'All agents', 'wbw-agent-manager' ) . '</option>';
		foreach ( $agents as $a ) {
			echo '<option value="' . (int) $a->ID . '" ' . selected( $cur, $a->ID, false ) . '>' . esc_html( get_the_title( $a ) ) . '</option>';
		}
		echo '</select>';
	}

	public static function filter_query( $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'wbw_property' !== $q->get( 'post_type' ) || empty( $_GET['wbwag_agent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$mq   = (array) $q->get( 'meta_query' );
		$mq[] = array( 'key' => WBWAG_Core::PROP_KEY, 'value' => absint( $_GET['wbwag_agent'] ), 'type' => 'NUMERIC' ); // phpcs:ignore WordPress.Security.NonceVerification
		$q->set( 'meta_query', $mq );
	}
}
