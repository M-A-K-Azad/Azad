<?php
/**
 * Adding and editing vehicles, and the list of vehicles in the dashboard.
 *
 * @package WBWVehicleSpecs
 */

defined( 'ABSPATH' ) || exit;

class WBWVS_Admin {

	/** True when a vehicle without make, model or year was kept back as a draft. */
	private static $held = false;

	public static function init() {
		$type = WBWVS_Data::TYPE;
		add_action( 'add_meta_boxes_' . $type, array( __CLASS__, 'boxes' ) );
		add_action( 'edit_form_after_title', array( __CLASS__, 'heading' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'post_data' ), 10, 2 );
		add_action( 'save_post_' . $type, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'manage_edit-' . $type . '_sortable_columns', array( __CLASS__, 'sortable' ) );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'make_filter' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'list_query' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'bulk_actions-edit-' . $type, array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-' . $type, array( __CLASS__, 'bulk' ), 10, 3 );
		add_action( 'admin_post_wbwvs_feature', array( __CLASS__, 'feature' ) );
		add_action( 'admin_post_wbwvs_duplicate', array( __CLASS__, 'duplicate' ) );
	}

	public static function list_url( $args = array() ) {
		return add_query_arg( $args, admin_url( 'edit.php?post_type=' . WBWVS_Data::TYPE ) );
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || WBWVS_Data::TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'wbwvs-admin', WBWVS_URL . 'assets/admin.css', array(), WBWVS_VERSION );
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'wbwvs-edit', WBWVS_URL . 'assets/edit.js', array( 'jquery', 'jquery-ui-sortable' ), WBWVS_VERSION, true );
			wp_localize_script(
				'wbwvs-edit',
				'WBWVS_EDIT',
				array(
					'choose' => __( 'Choose pictures', 'wbw-vehicle-specification-database' ),
					'use'    => __( 'Add to gallery', 'wbw-vehicle-specification-database' ),
					'remove' => __( 'Remove picture', 'wbw-vehicle-specification-database' ),
					'left'   => __( 'Move left', 'wbw-vehicle-specification-database' ),
				)
			);
		}
	}

	/* ------------------------------------------------------------ edit screen */

	public static function boxes() {
		add_meta_box( 'wbwvs-specs', __( 'Specifications', 'wbw-vehicle-specification-database' ), array( __CLASS__, 'fields_box' ), WBWVS_Data::TYPE, 'normal', 'high' );
		add_meta_box( 'wbwvs-gallery', __( 'More pictures', 'wbw-vehicle-specification-database' ), array( __CLASS__, 'gallery_box' ), WBWVS_Data::TYPE, 'normal', 'high' );
		add_meta_box( 'wbwvs-side', __( 'Featured vehicle', 'wbw-vehicle-specification-database' ), array( __CLASS__, 'side_box' ), WBWVS_Data::TYPE, 'side', 'high' );
	}

	/** The title is made from year, make, model and trim. */
	public static function heading( $post ) {
		if ( WBWVS_Data::TYPE !== $post->post_type ) {
			return;
		}
		$title = 'auto-draft' === $post->post_status ? '' : $post->post_title;
		echo '<p class="wbwvs-name">' . esc_html( $title ? $title : __( 'The name is made from the year, make, model and trim.', 'wbw-vehicle-specification-database' ) ) . '</p>';
		if ( 'publish' === $post->post_status ) {
			echo '<p class="wbwvs-link">' . esc_html__( 'Address:', 'wbw-vehicle-specification-database' ) . ' <a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( urldecode( get_permalink( $post ) ) ) . '</a></p>';
		}
		echo '<h2 class="wbwvs-desc">' . esc_html__( 'Description (optional)', 'wbw-vehicle-specification-database' ) . '</h2>';
	}

	public static function fields_box( $post ) {
		wp_nonce_field( 'wbwvs_save', 'wbwvs_nonce' );
		echo '<p>' . esc_html__( 'Only make, model and year are needed. Empty fields are not shown to visitors. Take the numbers from the maker or another source you trust.', 'wbw-vehicle-specification-database' ) . '</p>';
		foreach ( WBWVS_Data::groups() as $group => $label ) {
			echo '<fieldset class="wbwvs-set"><legend>' . esc_html( $label ) . '</legend><div class="wbwvs-grid">';
			foreach ( WBWVS_Data::fields() as $key => $f ) {
				if ( $group === $f['group'] ) {
					self::field( $post->ID, $key, $f );
				}
			}
			echo '</div></fieldset>';
		}
	}

	private static function field( $id, $key, $f ) {
		$value = WBWVS_Data::editable( $id, $key );
		$name  = 'wbwvs[' . $key . ']';
		$dom   = 'wbwvs_' . $key;
		$unit  = WBWVS_Data::field_unit( $f );
		$long  = in_array( $f['type'], array( 'lines', 'pairs' ), true );
		$help  = isset( $f['help'] ) ? ' aria-describedby="' . esc_attr( $dom ) . '_help"' : '';
		echo '<div class="wbwvs-f' . ( $long ? ' wbwvs-long' : '' ) . '"><label for="' . esc_attr( $dom ) . '">' . esc_html( $f['label'] );
		if ( $unit ) {
			echo ' <span>(' . esc_html( $unit[1] ) . ')</span>';
		}
		if ( ! empty( $f['required'] ) ) {
			echo ' <span class="wbwvs-need">' . esc_html__( 'required', 'wbw-vehicle-specification-database' ) . '</span>';
		}
		echo '</label>';
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $help is escaped above.
		if ( $long ) {
			echo '<textarea id="' . esc_attr( $dom ) . '" name="' . esc_attr( $name ) . '" rows="6"' . $help . '>' . esc_textarea( $value ) . '</textarea>';
		} elseif ( 'choice' === $f['type'] ) {
			echo '<select id="' . esc_attr( $dom ) . '" name="' . esc_attr( $name ) . '"><option value="">' . esc_html__( 'Not set', 'wbw-vehicle-specification-database' ) . '</option>';
			foreach ( $f['options'] as $v => $o ) {
				echo '<option value="' . esc_attr( $v ) . '" ' . selected( $value, (string) $v, false ) . '>' . esc_html( $o[0] ) . '</option>';
			}
			echo '</select>';
		} else {
			$list = 'make' === $key ? WBWVS_Data::makes() : ( empty( $f['suggest'] ) ? array() : self::used( $key ) );
			echo '<input type="text" id="' . esc_attr( $dom ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" autocomplete="off"' . ( in_array( $f['type'], array( 'number', 'whole' ), true ) ? ' inputmode="decimal"' : ' maxlength="200"' ) . ( $list ? ' list="' . esc_attr( $dom ) . '_list"' : '' ) . $help . '>';
			if ( $list ) {
				echo '<datalist id="' . esc_attr( $dom ) . '_list">';
				foreach ( $list as $v ) {
					echo '<option value="' . esc_attr( $v ) . '"></option>';
				}
				echo '</datalist>';
			}
		}
		// phpcs:enable
		if ( isset( $f['help'] ) ) {
			echo '<p class="description" id="' . esc_attr( $dom ) . '_help">' . esc_html( $f['help'] ) . '</p>';
		}
		echo '</div>';
	}

	/** Texts used before, so that "Automatic" is not typed in three ways. */
	private static function used( $key ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one small query on the edit screen.
		return $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s ORDER BY meta_value LIMIT 100", '_wbwvs_' . $key ) );
	}

	public static function gallery_box( $post ) {
		$ids = array_filter( wp_parse_id_list( get_post_meta( $post->ID, '_wbwvs_gallery', true ) ), 'wp_attachment_is_image' );
		echo '<p>' . esc_html__( 'Choose the main picture on the right. The pictures here follow it on the vehicle page. Drag them, or use the arrows, to change the order.', 'wbw-vehicle-specification-database' ) . '</p>';
		echo '<input type="hidden" name="wbwvs_gallery" value="' . esc_attr( implode( ',', $ids ) ) . '"><ul class="wbwvs-thumbs">';
		foreach ( $ids as $id ) {
			echo '<li data-id="' . esc_attr( $id ) . '">' . wp_get_attachment_image( $id, 'thumbnail', false, array( 'alt' => trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) ) ) . '</li>';
		}
		echo '</ul><p><button type="button" class="button wbwvs-pick">' . esc_html__( 'Add pictures', 'wbw-vehicle-specification-database' ) . '</button></p>';
	}

	public static function side_box( $post ) {
		echo '<label><input type="checkbox" name="wbwvs_featured" value="1" ' . checked( (bool) get_post_meta( $post->ID, '_wbwvs_featured', true ), true, false ) . '> ' . esc_html__( 'Show as featured', 'wbw-vehicle-specification-database' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'Featured vehicles get a label and come first.', 'wbw-vehicle-specification-database' ) . '</p>';
		if ( 'publish' === $post->post_status ) {
			echo '<p><label for="wbwvs-code">' . esc_html__( 'Shortcode for another page', 'wbw-vehicle-specification-database' ) . '</label><input type="text" id="wbwvs-code" class="widefat code" readonly value="' . esc_attr( '[wbw_vehicle_specs id="' . $post->ID . '"]' ) . '"></p>';
		}
	}

	/* ------------------------------------------------------------ saving */

	/** What was typed on the edit screen, or null when this is another kind of save. */
	private static function typed( $id ) {
		if ( ! isset( $_POST['wbwvs_nonce'], $_POST['wbwvs'], $_POST['post_ID'] ) || (int) $_POST['post_ID'] !== (int) $id || ! is_array( $_POST['wbwvs'] ) ) {
			return null;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wbwvs_nonce'] ) ), 'wbwvs_save' ) || ! current_user_can( 'edit_post', $id ) || wp_doing_ajax() ) {
			return null;
		}
		return wp_unslash( $_POST['wbwvs'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WBWVS_Data::clean() checks every field.
	}

	/** The title and the web address, before WordPress stores the post. */
	public static function post_data( $data, $post ) {
		$id = isset( $post['ID'] ) ? (int) $post['ID'] : 0;
		if ( WBWVS_Data::TYPE !== $data['post_type'] || ! $id || WBWVS_Data::busy() ) {
			return $data;
		}
		$in = self::typed( $id );
		if ( null === $in ) {
			return $data;
		}
		$part = array();
		foreach ( array( 'year', 'make', 'model', 'trim' ) as $key ) {
			$v      = isset( $in[ $key ] ) ? WBWVS_Data::clean( $key, $in[ $key ] ) : '';
			$part[] = (string) $v;
		}
		$title              = trim( preg_replace( '/\s+/', ' ', implode( ' ', $part ) ) );
		$data['post_title'] = wp_slash( $title );
		$old                = get_post( $id );
		$own                = isset( $_POST['post_name'] ) ? sanitize_title( wp_unslash( $_POST['post_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in typed().
		$new                = ! $own && $old && '' === $old->post_name;
		// The stored values count when a field has a value that cannot be used.
		foreach ( array( 'make', 'model', 'year' ) as $key ) {
			if ( ( ! isset( $in[ $key ] ) || ! WBWVS_Data::clean( $key, $in[ $key ] ) ) && '' === WBWVS_Data::value( $id, $key ) && in_array( $data['post_status'], array( 'publish', 'future', 'private', 'pending' ), true ) ) {
				$data['post_status'] = 'draft';
				$data['post_name']   = $new ? '' : $data['post_name'];
				self::$held          = true;
			}
		}
		if ( $title && $new && ! in_array( $data['post_status'], array( 'draft', 'pending', 'auto-draft', 'trash' ), true ) ) {
			$data['post_name'] = wp_unique_post_slug( sanitize_title( $title ), $id, $data['post_status'], $data['post_type'], 0 );
		}
		return $data;
	}

	public static function save( $id, $post ) {
		if ( WBWVS_Data::busy() || wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) || in_array( $post->post_status, array( 'auto-draft', 'trash' ), true ) ) {
			return;
		}
		$notes = array();
		$in    = self::typed( $id );
		if ( null !== $in ) {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in typed().
			$gallery = isset( $_POST['wbwvs_gallery'] ) && is_string( $_POST['wbwvs_gallery'] ) ? wp_parse_id_list( sanitize_text_field( wp_unslash( $_POST['wbwvs_gallery'] ) ) ) : array();
			$gallery = array_slice( array_filter( $gallery, 'wp_attachment_is_image' ), 0, 50 );
			if ( $gallery ) {
				update_post_meta( $id, '_wbwvs_gallery', implode( ',', $gallery ) );
			} else {
				delete_post_meta( $id, '_wbwvs_gallery' );
			}
			WBWVS_Data::set_featured( $id, ! empty( $_POST['wbwvs_featured'] ) );
			// phpcs:enable
			$notes['bad']   = WBWVS_Data::store( $id, $in );
			$notes['draft'] = self::$held ? 1 : 0;
		}
		if ( in_array( $post->post_status, array( 'publish', 'future', 'private', 'pending' ), true ) && ! WBWVS_Data::complete( $id ) ) {
			WBWVS_Data::set_status( $id, 'draft' );
			$notes['draft'] = 1;
		}
		if ( array_filter( $notes ) ) {
			set_transient( 'wbwvs_notes_' . get_current_user_id(), $notes, 5 * MINUTE_IN_SECONDS );
		}
	}

	public static function notices() {
		$screen = get_current_screen();
		if ( ! $screen || WBWVS_Data::TYPE !== $screen->post_type ) {
			return;
		}
		$key   = 'wbwvs_notes_' . get_current_user_id();
		$notes = get_transient( $key );
		if ( is_array( $notes ) ) {
			delete_transient( $key );
			if ( ! empty( $notes['draft'] ) ) {
				echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Saved as a draft.', 'wbw-vehicle-specification-database' ) . '</strong> ' . esc_html__( 'A vehicle needs a make, a model and a year before it can be published.', 'wbw-vehicle-specification-database' ) . '</p></div>';
			}
			if ( ! empty( $notes['bad'] ) ) {
				/* translators: %s: names of fields */
				echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( __( 'These values could not be used, so nothing was changed there: %s. Enter only the number, without the unit.', 'wbw-vehicle-specification-database' ), implode( ', ', $notes['bad'] ) ) ) . '</p></div>';
			}
		}
		if ( isset( $_GET['wbwvs_done'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$n = absint( $_GET['wbwvs_done'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			/* translators: %s: number of vehicles */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%s vehicle updated.', '%s vehicles updated.', $n, 'wbw-vehicle-specification-database' ), number_format_i18n( $n ) ) ) . '</p></div>';
		}
	}

	public static function messages( $messages ) {
		$id   = get_the_ID();
		$view = 'publish' === get_post_status( $id ) ? ' <a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html__( 'View vehicle', 'wbw-vehicle-specification-database' ) . '</a>' : '';
		$messages[ WBWVS_Data::TYPE ] = array(
			1  => esc_html__( 'Vehicle updated.', 'wbw-vehicle-specification-database' ) . $view,
			4  => esc_html__( 'Vehicle updated.', 'wbw-vehicle-specification-database' ),
			// When something was missing it is a draft again, and the notice says so.
			6  => $view ? esc_html__( 'Vehicle published.', 'wbw-vehicle-specification-database' ) . $view : esc_html__( 'Vehicle saved.', 'wbw-vehicle-specification-database' ),
			7  => esc_html__( 'Vehicle saved.', 'wbw-vehicle-specification-database' ),
			8  => esc_html__( 'Vehicle submitted.', 'wbw-vehicle-specification-database' ),
			9  => esc_html__( 'Vehicle scheduled.', 'wbw-vehicle-specification-database' ),
			10 => esc_html__( 'Draft updated.', 'wbw-vehicle-specification-database' ),
		);
		return $messages;
	}

	/* ------------------------------------------------------------ list */

	public static function columns( $columns ) {
		return array(
			'cb'             => isset( $columns['cb'] ) ? $columns['cb'] : '',
			'wbwvs_picture'  => __( 'Picture', 'wbw-vehicle-specification-database' ),
			'title'          => __( 'Vehicle', 'wbw-vehicle-specification-database' ),
			'wbwvs_make'     => __( 'Make', 'wbw-vehicle-specification-database' ),
			'wbwvs_year'     => __( 'Year', 'wbw-vehicle-specification-database' ),
			'wbwvs_featured' => __( 'Featured', 'wbw-vehicle-specification-database' ),
			'wbwvs_code'     => __( 'Shortcode', 'wbw-vehicle-specification-database' ),
			'date'           => isset( $columns['date'] ) ? $columns['date'] : __( 'Date', 'wbw-vehicle-specification-database' ),
		);
	}

	public static function column( $column, $id ) {
		if ( 'wbwvs_picture' === $column ) {
			$images = WBWVS_Data::images( $id );
			echo $images ? wp_get_attachment_image( $images[0], array( 80, 60 ), false, array( 'alt' => '' ) ) : '<span class="dashicons dashicons-car" aria-hidden="true"></span>';
		} elseif ( 'wbwvs_make' === $column || 'wbwvs_year' === $column ) {
			$v = WBWVS_Data::value( $id, substr( $column, 6 ) );
			echo esc_html( '' !== $v ? $v : '—' );
		} elseif ( 'wbwvs_code' === $column ) {
			echo '<code>[wbw_vehicle_specs id="' . (int) $id . '"]</code>';
		} elseif ( 'wbwvs_featured' === $column ) {
			$on   = (bool) get_post_meta( $id, '_wbwvs_featured', true );
			$icon = '<span class="dashicons dashicons-star-' . ( $on ? 'filled' : 'empty' ) . '" aria-hidden="true"></span>';
			if ( current_user_can( 'edit_post', $id ) ) {
				$url = wp_nonce_url( admin_url( 'admin-post.php?action=wbwvs_feature&post=' . $id ), 'wbwvs_feature_' . $id );
				/* translators: %s: vehicle */
				$label = sprintf( $on ? __( 'Remove %s from the featured vehicles', 'wbw-vehicle-specification-database' ) : __( 'Make %s a featured vehicle', 'wbw-vehicle-specification-database' ), get_the_title( $id ) );
				echo '<a class="wbwvs-star' . ( $on ? ' is-on' : '' ) . '" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '">' . $icon . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}
	}

	public static function sortable( $columns ) {
		$columns['wbwvs_year'] = 'wbwvs_year';
		return $columns;
	}

	public static function make_filter( $type ) {
		if ( WBWVS_Data::TYPE !== $type ) {
			return;
		}
		$now = isset( $_GET['wbwvs_make_id'] ) ? absint( $_GET['wbwvs_make_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<label class="screen-reader-text" for="wbwvs-make-id">' . esc_html__( 'Filter by make', 'wbw-vehicle-specification-database' ) . '</label><select id="wbwvs-make-id" name="wbwvs_make_id"><option value="0">' . esc_html__( 'All makes', 'wbw-vehicle-specification-database' ) . '</option>';
		foreach ( WBWVS_Data::makes() as $id => $name ) {
			echo '<option value="' . esc_attr( $id ) . '" ' . selected( $now, $id, false ) . '>' . esc_html( $name ) . '</option>';
		}
		echo '</select>';
	}

	public static function list_query( $q ) {
		if ( ! $q->is_main_query() || WBWVS_Data::TYPE !== $q->get( 'post_type' ) ) {
			return;
		}
		$make = isset( $_GET['wbwvs_make_id'] ) ? absint( $_GET['wbwvs_make_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $make ) {
			$q->set( 'tax_query', array( array( 'taxonomy' => WBWVS_Data::MAKE, 'terms' => $make ) ) );
		}
		if ( 'wbwvs_year' === $q->get( 'orderby' ) ) {
			// Drafts without a year stay in the list.
			$q->set( 'meta_query', array( 'relation' => 'OR', 'wbwvs_y' => array( 'key' => '_wbwvs_year', 'type' => 'NUMERIC', 'compare' => 'EXISTS' ), array( 'key' => '_wbwvs_year', 'compare' => 'NOT EXISTS' ) ) );
			$q->set( 'orderby', 'wbwvs_y' );
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( WBWVS_Data::TYPE === $post->post_type && 'trash' !== $post->post_status && current_user_can( 'edit_post', $post->ID ) ) {
			$actions['wbwvs_duplicate'] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wbwvs_duplicate&post=' . $post->ID ), 'wbwvs_duplicate_' . $post->ID ) ) . '">' . esc_html__( 'Duplicate', 'wbw-vehicle-specification-database' ) . '</a>';
		}
		return $actions;
	}

	public static function bulk_actions( $actions ) {
		$actions['wbwvs_on']  = __( 'Make featured', 'wbw-vehicle-specification-database' );
		$actions['wbwvs_off'] = __( 'Remove from featured', 'wbw-vehicle-specification-database' );
		return $actions;
	}

	/** WordPress checks the nonce of the list before this runs. */
	public static function bulk( $url, $action, $ids ) {
		if ( 'wbwvs_on' !== $action && 'wbwvs_off' !== $action ) {
			return $url;
		}
		$n = 0;
		foreach ( (array) $ids as $id ) {
			if ( WBWVS_Data::TYPE === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
				WBWVS_Data::set_featured( (int) $id, 'wbwvs_on' === $action );
				++$n;
			}
		}
		return add_query_arg( 'wbwvs_done', $n, $url );
	}

	/** The vehicle of a link in the list, when this person may change it. */
	private static function asked( $action ) {
		$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( $action . '_' . $id );
		if ( WBWVS_Data::TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'wbw-vehicle-specification-database' ), 403 );
		}
		return $id;
	}

	public static function feature() {
		$id = self::asked( 'wbwvs_feature' );
		WBWVS_Data::set_featured( $id, ! get_post_meta( $id, '_wbwvs_featured', true ) );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? remove_query_arg( 'wbwvs_done', $back ) : self::list_url() );
		exit;
	}

	/** A draft copy, for the next trim of the same vehicle. */
	public static function duplicate() {
		$id   = self::asked( 'wbwvs_duplicate' );
		$post = get_post( $id );
		$new  = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => WBWVS_Data::TYPE,
					'post_status'  => 'draft',
					'post_title'   => $post->post_title,
					'post_content' => $post->post_content,
				)
			)
		);
		if ( ! $new || is_wp_error( $new ) ) {
			wp_die( esc_html__( 'The vehicle could not be copied.', 'wbw-vehicle-specification-database' ) );
		}
		foreach ( get_post_meta( $id ) as $key => $values ) {
			if ( ( 0 === strpos( $key, '_wbwvs_' ) && '_wbwvs_featured' !== $key ) || '_thumbnail_id' === $key ) {
				update_post_meta( $new, $key, wp_slash( $values[0] ) );
			}
		}
		wp_set_object_terms( $new, wp_get_object_terms( $id, WBWVS_Data::MAKE, array( 'fields' => 'ids' ) ), WBWVS_Data::MAKE );
		WBWVS_Data::index( $new );
		wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $new ) );
		exit;
	}
}
