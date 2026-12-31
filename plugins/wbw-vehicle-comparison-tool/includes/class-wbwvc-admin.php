<?php
/**
 * The plugin's own list of vehicles in the dashboard.
 *
 * @package WBWVehicleComparison
 */

defined( 'ABSPATH' ) || exit;

class WBWVC_Admin {

	/** True when a vehicle without make, model or year was kept back as a draft. */
	private static $held = false;

	public static function init() {
		$type = WBWVC_Data::TYPE;
		add_action( 'add_meta_boxes_' . $type, array( __CLASS__, 'boxes' ) );
		add_action( 'edit_form_after_title', array( __CLASS__, 'heading' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'post_data' ), 10, 2 );
		add_action( 'save_post_' . $type, array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_post_wbwvc_duplicate', array( __CLASS__, 'duplicate' ) );
	}

	public static function list_url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'edit.php?post_type=' . WBWVC_Data::TYPE ) );
	}

	public static function assets() {
		$screen = get_current_screen();
		if ( $screen && WBWVC_Data::TYPE === $screen->post_type ) {
			wp_enqueue_style( 'wbwvc-admin', WBWVC_URL . 'assets/admin.css', array(), WBWVC_VERSION );
		}
	}

	/* ------------------------------------------------------------ edit screen */

	public static function boxes() {
		add_meta_box( 'wbwvc-specs', __( 'Specifications', 'wbw-vehicle-comparison-tool' ), array( __CLASS__, 'fields_box' ), WBWVC_Data::TYPE, 'normal', 'high' );
	}

	/** The title is made from year, make, model and trim. */
	public static function heading( $post ) {
		if ( WBWVC_Data::TYPE === $post->post_type ) {
			$title = 'auto-draft' === $post->post_status ? '' : $post->post_title;
			echo '<p class="wbwvc-name">' . esc_html( $title ? html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) : __( 'The name is made from the year, make, model and trim.', 'wbw-vehicle-comparison-tool' ) ) . '</p>';
		}
	}

	public static function fields_box( $post ) {
		wp_nonce_field( 'wbwvc_save', 'wbwvc_nonce' );
		echo '<p>' . esc_html__( 'Only make, model and year are needed. Write numbers with their unit, and use the same unit for every vehicle: then the highest or lowest value can be marked. Take the numbers from the maker or another source you trust.', 'wbw-vehicle-comparison-tool' ) . '</p>';
		foreach ( WBWVC_Data::groups_own() as $group => $label ) {
			echo '<fieldset class="wbwvc-set"><legend>' . esc_html( $label ) . '</legend><div class="wbwvc-grid">';
			foreach ( WBWVC_Data::own_fields() as $key => $f ) {
				if ( $group === $f['group'] ) {
					self::field( $post->ID, $key, $f );
				}
			}
			if ( 'more' === $group ) {
				self::field( $post->ID, 'link', array( 'label' => __( 'Link to a page about this vehicle', 'wbw-vehicle-comparison-tool' ), 'type' => 'text', 'example' => 'https://' ) );
			}
			echo '</div></fieldset>';
		}
	}

	private static function field( $id, $key, $f ) {
		$value = WBWVC_Data::value( $id, $key );
		$dom   = 'wbwvc_' . $key;
		$long  = 'text' !== $f['type'];
		echo '<div class="wbwvc-f' . ( $long || 'link' === $key ? ' wbwvc-long' : '' ) . '"><label for="' . esc_attr( $dom ) . '">' . esc_html( $f['label'] );
		if ( in_array( $key, array( 'make', 'model', 'year' ), true ) ) {
			echo ' <span class="wbwvc-need">' . esc_html__( 'required', 'wbw-vehicle-comparison-tool' ) . '</span>';
		}
		echo '</label>';
		if ( $long ) {
			echo '<textarea id="' . esc_attr( $dom ) . '" name="wbwvc[' . esc_attr( $key ) . ']" rows="6" aria-describedby="' . esc_attr( $dom ) . '_help">' . esc_textarea( $value ) . '</textarea><p class="description" id="' . esc_attr( $dom ) . '_help">' . esc_html( $f['example'] ) . '</p>';
		} else {
			$list = array();
			if ( 'make' === $key ) {
				$list = array_unique( array_column( WBWVC_Data::own_facets(), 1 ) );
			}
			echo '<input type="text" id="' . esc_attr( $dom ) . '" name="wbwvc[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $f['example'] ) . '" autocomplete="off" maxlength="' . ( 'link' === $key ? 500 : 200 ) . '"' . ( $list ? ' list="wbwvc_makes"' : '' ) . '>';
			if ( $list ) {
				echo '<datalist id="wbwvc_makes">';
				foreach ( $list as $v ) {
					echo '<option value="' . esc_attr( $v ) . '"></option>';
				}
				echo '</datalist>';
			}
		}
		echo '</div>';
	}

	/* ------------------------------------------------------------ saving */

	/** What was typed on the edit screen, or null when this is another kind of save. */
	private static function typed( $id ) {
		if ( ! isset( $_POST['wbwvc_nonce'], $_POST['wbwvc'], $_POST['post_ID'] ) || (int) $_POST['post_ID'] !== (int) $id || ! is_array( $_POST['wbwvc'] ) || wp_doing_ajax() ) {
			return null;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwvc_nonce'] ) ), 'wbwvc_save' ) || ! current_user_can( 'edit_post', $id ) ) {
			return null;
		}
		return wp_unslash( $_POST['wbwvc'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WBWVC_Data::clean() checks every field.
	}

	/** The name of the vehicle. Without make, model or year it stays a draft. */
	public static function post_data( $data, $post ) {
		$id = isset( $post['ID'] ) ? (int) $post['ID'] : 0;
		if ( WBWVC_Data::TYPE !== $data['post_type'] || ! $id || in_array( $data['post_status'], array( 'auto-draft', 'trash' ), true ) ) {
			return $data;
		}
		$in   = self::typed( $id );
		$part = array();
		foreach ( array( 'year', 'make', 'model', 'trim' ) as $key ) {
			$v = null !== $in && isset( $in[ $key ] ) ? WBWVC_Data::clean( $key, $in[ $key ] ) : null;
			// A value that cannot be used, or an empty required field, leaves the earlier one.
			$part[ $key ] = null === $v || ( '' === $v && 'trim' !== $key ) ? WBWVC_Data::value( $id, $key ) : $v;
		}
		$data['post_title'] = wp_slash( trim( preg_replace( '/\s+/u', ' ', implode( ' ', $part ) ) ) );
		if ( in_array( $data['post_status'], array( 'publish', 'future', 'private', 'pending' ), true ) && ( '' === $part['year'] || '' === $part['make'] || '' === $part['model'] ) ) {
			$data['post_status'] = 'draft';
			self::$held          = true;
		}
		return $data;
	}

	public static function save( $id ) {
		$in = self::typed( $id );
		if ( null === $in || wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) ) {
			return;
		}
		$bad = array();
		foreach ( WBWVC_Data::own_fields() + array( 'link' => array( 'label' => __( 'Link', 'wbw-vehicle-comparison-tool' ) ) ) as $key => $f ) {
			if ( ! array_key_exists( $key, $in ) ) {
				continue;
			}
			$v = WBWVC_Data::clean( $key, $in[ $key ] );
			if ( null === $v || ( '' === $v && in_array( $key, array( 'make', 'model', 'year' ), true ) ) || ( 'link' === $key && '' === $v && '' !== trim( (string) $in[ $key ] ) ) ) {
				$bad[] = $f['label'];
			} elseif ( '' === $v ) {
				delete_post_meta( $id, '_wbwvc_' . $key );
			} else {
				update_post_meta( $id, '_wbwvc_' . $key, wp_slash( $v ) );
			}
		}
		WBWVC_Data::index( $id );
		if ( $bad || self::$held ) {
			set_transient( 'wbwvc_notes_' . get_current_user_id(), array( 'bad' => $bad, 'draft' => self::$held ), 5 * MINUTE_IN_SECONDS );
		}
	}

	public static function notices() {
		$screen = get_current_screen();
		if ( ! $screen || WBWVC_Data::TYPE !== $screen->post_type ) {
			return;
		}
		$key   = 'wbwvc_notes_' . get_current_user_id();
		$notes = get_transient( $key );
		if ( is_array( $notes ) ) {
			delete_transient( $key );
			if ( $notes['draft'] ) {
				echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Saved as a draft.', 'wbw-vehicle-comparison-tool' ) . '</strong> ' . esc_html__( 'A vehicle needs a make, a model and a year before it can be published.', 'wbw-vehicle-comparison-tool' ) . '</p></div>';
			}
			if ( $notes['bad'] ) {
				/* translators: %s: names of fields */
				echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( __( 'These values are missing or could not be used, so nothing was changed there: %s.', 'wbw-vehicle-comparison-tool' ), implode( ', ', $notes['bad'] ) ) ) . '</p></div>';
			}
		}
		if ( WBWVC_Data::uses_database() && in_array( $screen->base, array( 'edit', 'post' ), true ) ) {
			echo '<div class="notice notice-info"><p>' . esc_html__( 'Your comparison uses the vehicles of the WBW Vehicle Specification Database. The vehicles in this list are not shown to visitors.', 'wbw-vehicle-comparison-tool' ) . ' <a href="' . esc_url( admin_url( 'edit.php?post_type=' . WBWVS_Data::TYPE ) ) . '">' . esc_html__( 'Open Vehicle Specs', 'wbw-vehicle-comparison-tool' ) . '</a> · <a href="' . esc_url( WBWVC_Settings::url() ) . '">' . esc_html__( 'Change this in the settings', 'wbw-vehicle-comparison-tool' ) . '</a></p></div>';
		}
	}

	public static function messages( $messages ) {
		$saved                        = esc_html__( 'Vehicle saved.', 'wbw-vehicle-comparison-tool' );
		$messages[ WBWVC_Data::TYPE ] = array_fill( 1, 10, $saved );
		if ( 'publish' === get_post_status() ) {
			$messages[ WBWVC_Data::TYPE ][6] = esc_html__( 'Vehicle published. Visitors can compare it now.', 'wbw-vehicle-comparison-tool' );
		}
		return $messages;
	}

	/* ------------------------------------------------------------ list */

	public static function columns( $columns ) {
		return array(
			'cb'            => isset( $columns['cb'] ) ? $columns['cb'] : '',
			'wbwvc_picture' => __( 'Picture', 'wbw-vehicle-comparison-tool' ),
			'title'         => __( 'Vehicle', 'wbw-vehicle-comparison-tool' ),
			'wbwvc_make'    => __( 'Make', 'wbw-vehicle-comparison-tool' ),
			'wbwvc_year'    => __( 'Year', 'wbw-vehicle-comparison-tool' ),
			'wbwvc_id'      => __( 'Number', 'wbw-vehicle-comparison-tool' ),
			'date'          => isset( $columns['date'] ) ? $columns['date'] : __( 'Date', 'wbw-vehicle-comparison-tool' ),
		);
	}

	public static function column( $column, $id ) {
		if ( 'wbwvc_picture' === $column ) {
			$image = (int) get_post_thumbnail_id( $id );
			echo $image && wp_attachment_is_image( $image ) ? wp_get_attachment_image( $image, array( 80, 60 ), false, array( 'alt' => '' ) ) : '<span class="dashicons dashicons-car" aria-hidden="true"></span>';
		} elseif ( 'wbwvc_id' === $column ) {
			echo '<code>' . (int) $id . '</code>';
		} elseif ( 'wbwvc_make' === $column || 'wbwvc_year' === $column ) {
			$v = WBWVC_Data::value( $id, substr( $column, 6 ) );
			echo esc_html( '' !== $v ? $v : '—' );
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( WBWVC_Data::TYPE === $post->post_type && 'trash' !== $post->post_status && current_user_can( 'edit_post', $post->ID ) ) {
			unset( $actions['inline hide-if-no-js'] );
			$actions['wbwvc_duplicate'] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwvc_duplicate&post=' . $post->ID ), 'wbwvc_duplicate_' . $post->ID ) ) . '">' . esc_html__( 'Duplicate', 'wbw-vehicle-comparison-tool' ) . '</a>';
		}
		return $actions;
	}

	/** A draft copy, for the next trim of the same vehicle. */
	public static function duplicate() {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'wbwvc_duplicate_' . $id );
		if ( WBWVC_Data::TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-vehicle-comparison-tool' ), 403 );
		}
		$new = wp_insert_post( array( 'post_type' => WBWVC_Data::TYPE, 'post_status' => 'draft', 'post_title' => wp_slash( get_post( $id )->post_title ) ) );
		if ( ! $new || is_wp_error( $new ) ) {
			wp_die( esc_html__( 'The vehicle could not be copied.', 'wbw-vehicle-comparison-tool' ) );
		}
		foreach ( get_post_meta( $id ) as $key => $values ) {
			if ( 0 === strpos( $key, '_wbwvc_' ) || '_thumbnail_id' === $key ) {
				update_post_meta( $new, $key, wp_slash( $values[0] ) );
			}
		}
		// Now that the values are there, the name can be made again.
		wp_update_post( array( 'ID' => $new ) );
		wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $new ) );
		exit;
	}
}
